<?php
declare(strict_types=1);

/**
 * Betreuungs-Monitor: prüft die Websites betreuter Kunden regelmäßig (erreichbar, SSL, Ladezeit, Formular),
 * meldet Probleme an das Team und erstellt am Monatsanfang einen Bericht-Entwurf für den Kunden.
 */
final class Care
{
    public const INTERVAL = 3 * 3600;      // reguläre Prüfung
    public const RETRY = 600;              // nach einem Fehler schneller nachprüfen
    public const SSL_WARN_DAYS = 14;
    public const ALERTS = ['down' => 'nicht erreichbar', 'ssl' => 'SSL läuft ab', 'form' => 'Formular fehlt'];
    private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function projects(): array
    {
        return Db::all("SELECT p.*, c.name AS c_name, c.company AS c_company, c.email AS c_email FROM projects p
            LEFT JOIN customers c ON c.id = p.customer_id WHERE p.monitor = 1 AND p.live_url <> '' ORDER BY p.title");
    }

    public static function latest(int $pid): ?array
    {
        return Db::one('SELECT * FROM site_checks WHERE project_id = ? ORDER BY checked_at DESC, id DESC LIMIT 1', [$pid]);
    }

    public static function monthLabel(string $month): string
    {
        [$y, $m] = array_map('intval', explode('-', $month));
        return self::MONTHS[$m] . ' ' . $y;
    }

    public static function hasForm(string $html): bool
    {
        return (bool)preg_match('/<form\b/i', $html) && (bool)preg_match('/<textarea\b|type\s*=\s*["\']?email/i', $html);
    }

    /** Fällige Websites prüfen (für den Cron) – höchstens $max pro Lauf */
    public static function runDue(int $max = 8): int
    {
        $n = 0;
        foreach (self::projects() as $p) {
            if ($n >= $max) break;
            $last = self::latest((int)$p['id']);
            $age = $last ? time() - strtotime($last['checked_at']) : PHP_INT_MAX;
            if ($age < ($last && !$last['ok'] ? self::RETRY : self::INTERVAL)) continue;
            self::check($p);
            $n++;
        }
        return $n;
    }

    /** Eine Website prüfen, speichern, ggf. benachrichtigen */
    public static function check(array $p): array
    {
        $url = LeadCheck::normalizeUrl((string)$p['live_url']);
        $r = $url === '' ? ['ok' => false, 'error' => 'Keine gültige Adresse.', 'status' => 0, 'seconds' => 0.0, 'cert_expires' => null, 'body' => '']
            : LeadCheck::fetch($url, false, true);
        $row = [
            'project_id' => (int)$p['id'], 'checked_at' => now(), 'ok' => $r['ok'] ? 1 : 0, 'status' => (int)$r['status'],
            'ms' => (int)round($r['seconds'] * 1000),
            'ssl_days' => $r['cert_expires'] ? (int)floor(($r['cert_expires'] - time()) / 86400) : null,
            'form' => $r['ok'] ? (self::hasForm((string)$r['body']) ? 1 : 0) : null,
            'error' => mb_substr((string)$r['error'], 0, 255),
        ];
        $prev = self::latest((int)$p['id']);
        $row['id'] = Db::insert('site_checks', $row);
        $ev = self::evaluate((string)$p['monitor_alert'], $row, $prev);
        if ($ev['alert'] !== (string)$p['monitor_alert']) Db::update('projects', ['monitor_alert' => $ev['alert']], (int)$p['id']);
        if ($ev['messages']) {
            $domain = LeadCheck::domain((string)$p['live_url']);
            Notify::team("[Betreuung] $domain: " . $ev['messages'][0], implode("\n", $ev['messages']) . "\n\nProjekt: {$p['ref']} · {$p['title']}\n"
                . "Adresse: {$p['live_url']}\n\nIn der Werkbank öffnen:\n" . abs_url('betreuung') . "\n");
            foreach ($ev['messages'] as $m) Activity::log('care', 'project', (int)$p['id'], $m);
        }
        return $row;
    }

    /**
     * Reine Auswertung (testbar): welcher Warnzustand gilt jetzt, und was muss gemeldet werden?
     * „down“ erst nach zwei Fehlern hintereinander; „form“ bleibt stehen, bis das Formular wieder da ist.
     * @return array{alert:string, messages:list<string>}
     */
    public static function evaluate(string $prevAlert, array $now, ?array $prev): array
    {
        $was = array_filter(explode(',', $prevAlert));
        $is = [];
        if (!$now['ok'] && $prev && !$prev['ok']) $is[] = 'down';
        elseif (!$now['ok'] && in_array('down', $was, true)) $is[] = 'down';
        if ($now['ssl_days'] !== null && $now['ssl_days'] < self::SSL_WARN_DAYS) $is[] = 'ssl';
        elseif ($now['ssl_days'] === null && !$now['ok'] && in_array('ssl', $was, true)) $is[] = 'ssl';
        if ($now['ok'] && (int)$now['form'] === 0 && (($prev && (int)($prev['form'] ?? -1) === 1) || in_array('form', $was, true))) $is[] = 'form';
        elseif (!$now['ok'] && in_array('form', $was, true)) $is[] = 'form';
        $msg = [];
        foreach (array_diff($is, $was) as $k) {
            $msg[] = match ($k) {
                'down' => 'Die Website ist nicht erreichbar' . ($now['error'] ? " ({$now['error']})" : '') . '.',
                'ssl' => $now['ssl_days'] < 0 ? 'Das SSL-Zertifikat ist abgelaufen.' : "Das SSL-Zertifikat läuft in {$now['ssl_days']} Tagen ab.",
                'form' => 'Das Anfrageformular ist auf der Startseite nicht mehr zu finden.',
            };
        }
        foreach (array_diff($was, $is) as $k) {
            $msg[] = match ($k) {
                'down' => 'Die Website ist wieder erreichbar.',
                'ssl' => 'Das SSL-Zertifikat ist erneuert.',
                'form' => 'Das Anfrageformular ist wieder da.',
                default => '',
            };
        }
        return ['alert' => implode(',', $is), 'messages' => array_values(array_filter($msg))];
    }

    /** Kennzahlen eines Monats (YYYY-MM) */
    public static function stats(int $pid, string $month): array
    {
        $from = "$month-01 00:00:00";
        $to = date('Y-m-d 00:00:00', strtotime("$month-01 +1 month"));
        $rows = Db::all('SELECT * FROM site_checks WHERE project_id = ? AND checked_at >= ? AND checked_at < ? ORDER BY checked_at, id', [$pid, $from, $to]);
        $ok = array_filter($rows, fn($r) => (int)$r['ok'] === 1);
        $incidents = 0;
        $prevOk = true;
        foreach ($rows as $r) {
            if (!$r['ok'] && $prevOk) $incidents++;
            $prevOk = (bool)$r['ok'];
        }
        $last = $rows ? end($rows) : null;
        $ssl = null;
        foreach (array_reverse($rows) as $r) if ($r['ssl_days'] !== null) { $ssl = ['days' => (int)$r['ssl_days'], 'until' => date('Y-m-d', strtotime($r['checked_at']) + (int)$r['ssl_days'] * 86400)]; break; }
        return [
            'checks' => count($rows),
            'uptime' => $rows ? round(count($ok) / count($rows) * 100, 1) : null,
            'avg_ms' => $ok ? (int)round(array_sum(array_column($ok, 'ms')) / count($ok)) : null,
            'incidents' => $incidents,
            'ssl' => $ssl,
            'form' => $last ? ($last['form'] === null ? null : (int)$last['form']) : null,
        ];
    }

    /** „Was ich erledigt habe“ vorbelegen: Zeiteinträge und erledigte Aufgaben des Monats */
    public static function doneSuggestion(int $pid, string $month): string
    {
        $from = "$month-01 00:00:00";
        $to = date('Y-m-d 00:00:00', strtotime("$month-01 +1 month"));
        $lines = [];
        foreach (Db::all("SELECT note FROM time_entries WHERE project_id = ? AND started_at >= ? AND started_at < ? AND note <> '' ORDER BY started_at", [$pid, $from, $to]) as $t) $lines[] = trim($t['note']);
        foreach (Db::all('SELECT title FROM project_tasks WHERE project_id = ? AND done = 1 AND done_at >= ? AND done_at < ? ORDER BY done_at', [$pid, $from, $to]) as $t) $lines[] = trim($t['title']);
        $lines = array_values(array_unique(array_filter($lines)));
        return implode("\n", array_map(fn($l) => '- ' . ltrim($l, '-• '), $lines));
    }

    public static function createReport(array $p, string $month): int
    {
        $exists = Db::value('SELECT id FROM care_reports WHERE project_id = ? AND month = ?', [$p['id'], $month]);
        if ($exists) return (int)$exists;
        return Db::insert('care_reports', [
            'project_id' => (int)$p['id'], 'month' => $month, 'status' => 'draft',
            'stats' => json_encode(self::stats((int)$p['id'], $month)), 'done_text' => self::doneSuggestion((int)$p['id'], $month),
            'note' => '', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Am Monatsanfang Entwürfe für den Vormonat anlegen (nur wenn es Prüfungen gab) */
    public static function ensureReports(?string $month = null): int
    {
        $month ??= date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
        $n = 0;
        foreach (self::projects() as $p) {
            if (Db::value('SELECT id FROM care_reports WHERE project_id = ? AND month = ?', [$p['id'], $month])) continue;
            if (!Db::value('SELECT COUNT(*) FROM site_checks WHERE project_id = ? AND checked_at >= ? AND checked_at < ?',
                [$p['id'], "$month-01 00:00:00", date('Y-m-d 00:00:00', strtotime("$month-01 +1 month"))])) continue;
            self::createReport($p, $month);
            $n++;
        }
        if ($n) Notify::team("[Betreuung] $n Monatsbericht" . ($n === 1 ? '' : 'e') . ' für ' . self::monthLabel($month) . ' bereit',
            "Die Entwürfe liegen in der Werkbank. Ergänze kurz, was du erledigt hast, und schick sie mit einem Klick ab.\n\n" . abs_url('betreuung') . "\n");
        return $n;
    }

    public static function recipient(array $p): string
    {
        if ((string)($p['report_email'] ?? '') !== '') return (string)$p['report_email'];
        return (string)Db::value('SELECT email FROM customers WHERE id = ?', [(int)$p['customer_id']]);
    }

    /** Betreff und Text der Mail an den Kunden */
    public static function compose(array $r, array $p, string $senderName): array
    {
        $s = json_decode((string)$r['stats'], true) ?: [];
        $domain = LeadCheck::domain((string)$p['live_url']);
        $c = $p['customer_id'] ? Db::one('SELECT name, company FROM customers WHERE id = ?', [$p['customer_id']]) : null;
        $name = trim((string)($c['name'] ?? ''));
        $de = fn(float $v, int $d = 1) => number_format($v, $d, ',', '.');
        $facts = [];
        if (($s['uptime'] ?? null) !== null) $facts[] = 'Erreichbar: ' . $de((float)$s['uptime']) . ' % der Zeit (' . (int)$s['checks'] . ' Prüfungen'
            . (($s['incidents'] ?? 0) ? ', ' . (int)$s['incidents'] . ' kurze' . ($s['incidents'] == 1 ? 'r Ausfall' : ' Ausfälle') : '') . ')';
        if (($s['avg_ms'] ?? null) !== null) $facts[] = 'Ladezeit: im Schnitt ' . $de($s['avg_ms'] / 1000) . ' Sekunden';
        if (!empty($s['ssl'])) $facts[] = 'SSL-Verschlüsselung: aktiv, Zertifikat gültig bis ' . date('d.m.Y', strtotime($s['ssl']['until']));
        if (($s['form'] ?? null) === 1) $facts[] = 'Anfrageformular: auf der Startseite vorhanden';
        $done = array_values(array_filter(array_map(fn($l) => trim(ltrim(trim($l), '-•*')), explode("\n", (string)$r['done_text']))));
        $body = ($name !== '' ? "Guten Tag $name," : 'Guten Tag,') . "\n\n"
            . "hier ist Ihr Monatsbericht für $domain – " . self::monthLabel((string)$r['month']) . ".\n\n";
        if ($facts) $body .= "So lief Ihre Website:\n" . implode("\n", array_map(fn($f) => "• $f", $facts)) . "\n\n";
        $body .= $done ? "Das habe ich für Sie erledigt:\n" . implode("\n", array_map(fn($f) => "• $f", $done)) . "\n\n"
            : "In diesem Monat waren keine Änderungen nötig – ich habe die Seite im Blick behalten.\n\n";
        if (trim((string)$r['note']) !== '') $body .= trim((string)$r['note']) . "\n\n";
        $body .= "Wenn Sie Fragen haben oder etwas ändern möchten, antworten Sie einfach auf diese Mail.\n\nViele Grüße\n$senderName\nROOTELIO";
        return ['Monatsbericht ' . self::monthLabel((string)$r['month']) . " · $domain", $body];
    }

    public static function send(array $r, string $account, string $to, array $u): void
    {
        if ($r['status'] === 'sent') throw new RuntimeException('Dieser Bericht wurde schon gesendet.');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Bitte eine gültige Empfänger-Adresse angeben.');
        if (!in_array($account, Perm::sendableAccounts($u), true)) throw new RuntimeException('Von diesem Postfach darfst du nicht senden.');
        $p = Db::one('SELECT * FROM projects WHERE id = ?', [$r['project_id']]);
        [$subject, $body] = self::compose($r, $p, (string)$u['name']);
        if (!Mailer::send($account, $to, $subject, $body)) throw new RuntimeException('Senden fehlgeschlagen: ' . Mailer::$lastError);
        Db::update('care_reports', ['status' => 'sent', 'sent_at' => now(), 'sent_to' => $to, 'updated_at' => now()], (int)$r['id']);
        Projects::addNote((int)$p['id'], 'general', $subject . ' – gesendet an ' . $to, $body, $u);
        Activity::log('care', 'project', (int)$p['id'], "Monatsbericht {$r['month']} gesendet an $to");
    }

    /** Für die Übersicht: offene Warnungen und Entwürfe */
    public static function attention(): array
    {
        return [
            'alerts' => Db::all("SELECT id, ref, title, live_url, monitor_alert FROM projects WHERE monitor = 1 AND monitor_alert <> '' ORDER BY title"),
            'drafts' => (int)Db::value("SELECT COUNT(*) FROM care_reports WHERE status = 'draft'"),
        ];
    }
}
