<?php
declare(strict_types=1);

/** Zeiterfassung: Uhr (Start/Stopp) oder nachträglich, mit Kennzeichen „kostenlos“ (z. B. Mini-Demo). */
final class TimeEntries
{
    public static function running(int $userId): ?array
    {
        return Db::one('SELECT t.*, p.title AS project_title, p.ref AS project_ref FROM time_entries t JOIN projects p ON p.id = t.project_id
            WHERE t.user_id = ? AND t.ended_at IS NULL ORDER BY t.id DESC LIMIT 1', [$userId]);
    }

    public static function start(int $projectId, int $userId, string $note, bool $free): void
    {
        self::stop($userId); // immer nur eine laufende Uhr
        Db::insert('time_entries', ['project_id' => $projectId, 'user_id' => $userId, 'started_at' => now(), 'minutes' => 0,
            'note' => mb_substr($note, 0, 300), 'free' => $free ? 1 : 0, 'created_at' => now()]);
    }

    public static function stop(int $userId): ?int
    {
        $r = Db::one('SELECT * FROM time_entries WHERE user_id = ? AND ended_at IS NULL', [$userId]);
        if (!$r) return null;
        $min = max(1, (int)round((time() - strtotime($r['started_at'])) / 60));
        Db::update('time_entries', ['ended_at' => now(), 'minutes' => $min], (int)$r['id']);
        return (int)$r['project_id'];
    }

    /** „1:30“, „1,5“, „90m“, „45“ (Minuten) → Minuten */
    public static function parseDuration(string $s): int
    {
        $s = trim(mb_strtolower($s));
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $s, $m)) return (int)$m[1] * 60 + (int)$m[2];
        if (preg_match('/^(\d+)\s*m(in)?$/', $s, $m)) return (int)$m[1];
        if (preg_match('/^(\d+(?:[.,]\d+)?)\s*(h|std\.?)?$/', $s, $m)) {
            $v = (float)str_replace(',', '.', $m[1]);
            return isset($m[2]) || str_contains($m[1], ',') || str_contains($m[1], '.') || $v <= 12 ? (int)round($v * 60) : (int)$v;
        }
        return 0;
    }

    public static function add(int $projectId, int $userId, string $date, int $minutes, string $note, bool $free): void
    {
        if ($minutes <= 0 || $minutes > 24 * 60) throw new RuntimeException('Bitte eine Dauer zwischen 1 Minute und 24 Stunden angeben, z. B. „1:30“ oder „1,5“.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) throw new RuntimeException('Bitte ein gültiges Datum (nicht in der Zukunft) angeben.');
        Db::insert('time_entries', ['project_id' => $projectId, 'user_id' => $userId, 'started_at' => "$date 09:00:00", 'ended_at' => "$date 09:00:00",
            'minutes' => $minutes, 'note' => mb_substr($note, 0, 300), 'free' => $free ? 1 : 0, 'created_at' => now()]);
    }

    public static function hours(int $min): string
    {
        return intdiv($min, 60) . ':' . str_pad((string)($min % 60), 2, '0', STR_PAD_LEFT) . ' h';
    }

    /** Kennzahlen eines Projekts */
    public static function summary(int $projectId): array
    {
        $s = Db::one('SELECT COALESCE(SUM(minutes),0) AS total, COALESCE(SUM(CASE WHEN free = 1 THEN minutes ELSE 0 END),0) AS free_min,
            COALESCE(SUM(CASE WHEN free = 0 AND invoice_id IS NULL AND ended_at IS NOT NULL THEN minutes ELSE 0 END),0) AS open_min
            FROM time_entries WHERE project_id = ?', [$projectId]) ?? ['total' => 0, 'free_min' => 0, 'open_min' => 0];
        $revenue = (float)Db::value("SELECT COALESCE(SUM(net_total),0) FROM invoices WHERE project_id = ? AND status = 'final' AND type <> 'cancel'", [$projectId]);
        $total = (int)$s['total'];
        return ['total' => $total, 'free' => (int)$s['free_min'], 'open' => (int)$s['open_min'], 'revenue' => $revenue,
            'effective' => $total > 0 && $revenue > 0 ? round($revenue / ($total / 60), 2) : null];
    }

    /** Offene, abrechenbare Stunden als Rechnungsentwurf */
    public static function invoiceOpen(array $project, array $u): int
    {
        $rows = Db::all('SELECT * FROM time_entries WHERE project_id = ? AND free = 0 AND invoice_id IS NULL AND ended_at IS NOT NULL ORDER BY started_at', [$project['id']]);
        if (!$rows) throw new RuntimeException('Keine offenen, abrechenbaren Stunden.');
        $min = array_sum(array_column($rows, 'minutes'));
        $rate = Docs::num(Settings::get('default_rate', '80'));
        $c = Db::one("SELECT data FROM contracts WHERE project_id = ? AND status IN ('final','signed') ORDER BY id DESC LIMIT 1", [$project['id']]);
        if ($c) $rate = Docs::num((json_decode((string)$c['data'], true) ?: [])['rate'] ?? $rate) ?: $rate;
        $from = format_date($rows[0]['started_at']); $to = format_date(end($rows)['started_at']);
        $notes = array_values(array_unique(array_filter(array_map(fn($r) => trim((string)$r['note']), $rows))));
        $id = Invoices::create(['type' => 'invoice', 'customer_id' => $project['customer_id'], 'project_id' => $project['id'], 'title' => 'Leistungen nach Aufwand',
            'items' => [['title' => 'Leistungen nach Aufwand – ' . $project['title'], 'text' => $notes ? implode(' · ', array_slice($notes, 0, 12)) : '', 'qty' => round($min / 60, 2), 'unit' => 'Std.', 'price' => $rate]],
            'service_date' => $from === $to ? $from : "$from – $to"], $u);
        $in = implode(',', array_map('intval', array_column($rows, 'id')));
        Db::run("UPDATE time_entries SET invoice_id = ? WHERE id IN ($in)", [$id]);
        return $id;
    }
}
