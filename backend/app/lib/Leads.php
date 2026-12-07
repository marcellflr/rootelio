<?php
declare(strict_types=1);

/**
 * Akquise: Betriebe, die du von dir aus ansprichst – vom Website-Check über die Demo bis zum Gespräch.
 * Wer abwinkt, landet auf der Sperrliste (nur Prüfwerte von E-Mail und Domain, keine Klartextdaten).
 */
final class Leads
{
    public const STAGES = [
        'idea'        => 'Idee',
        'checked'     => 'Geprüft',
        'demo_wip'    => 'Demo in Arbeit',
        'demo_online' => 'Demo online',
        'contacted'   => 'Angeschrieben',
        'followup'    => 'Nachfassen',
        'talk'        => 'Gespräch',
        'dropped'     => 'Kein Interesse',
    ];
    public const BOARD = ['idea', 'checked', 'demo_wip', 'demo_online', 'contacted', 'followup', 'talk'];
    public const SALUTATIONS = ['' => '–', 'Herr' => 'Herr', 'Frau' => 'Frau'];
    public const FOOTER = "—\nSie möchten keine weiteren Nachrichten von mir? Eine kurze Antwort genügt, dann melde ich mich nicht wieder.";

    public static function followupDays(): int { return max(2, (int)Settings::get('lead_followup_days', '7')); }
    public static function demoDays(): int { return max(7, (int)Settings::get('lead_demo_days', '30')); }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM leads WHERE id = ?', [$id]);
    }

    /** @return array{0:?array,1:array<string,string>} [Lead, Fehler] */
    public static function save(?array $lead, array $in, int $userId): array
    {
        $d = [
            'company'      => mb_substr(trim((string)($in['company'] ?? '')), 0, 150),
            'contact_name' => mb_substr(trim((string)($in['contact_name'] ?? '')), 0, 150),
            'salutation'   => isset(self::SALUTATIONS[(string)($in['salutation'] ?? '')]) ? (string)($in['salutation'] ?? '') : '',
            'trade'        => mb_substr(trim((string)($in['trade'] ?? '')), 0, 80),
            'city'         => mb_substr(trim((string)($in['city'] ?? '')), 0, 80),
            'website'      => mb_substr(trim((string)($in['website'] ?? '')), 0, 190),
            'email'        => mb_strtolower(mb_substr(trim((string)($in['email'] ?? '')), 0, 190)),
            'phone'        => mb_substr(trim((string)($in['phone'] ?? '')), 0, 60),
            'reason'       => mb_substr(trim((string)($in['reason'] ?? '')), 0, 2000),
            'notes'        => mb_substr(trim((string)($in['notes'] ?? '')), 0, 10000),
        ];
        $err = [];
        if ($d['company'] === '') $err['company'] = 'Wie heißt der Betrieb?';
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Die E-Mail-Adresse sieht nicht gültig aus.';
        if ($d['website'] !== '') {
            $n = LeadCheck::normalizeUrl($d['website']);
            if ($n === '') $err['website'] = 'Die Website-Adresse sieht nicht gültig aus (z. B. beispiel.de).';
            else $d['website'] = rtrim($n, '/');
        }
        if ($err) return [null, $err];
        $d['blocked'] = self::isBlocked($d['email'], $d['website']) ? 1 : 0;
        $d['updated_at'] = now();
        if ($lead) {
            Db::update('leads', $d, (int)$lead['id']);
            $changed = array_keys(array_filter($d, fn($v, $k) => !in_array($k, ['updated_at', 'blocked'], true) && (string)$lead[$k] !== (string)$v, ARRAY_FILTER_USE_BOTH));
            if ($changed) self::touch((int)$lead['id']);
            return [self::find((int)$lead['id']), []];
        }
        for ($try = 0; ; $try++) {
            try {
                $id = Db::insert('leads', $d + ['ref' => Tickets::nextRef('LD', 'leads', 4), 'stage' => 'idea', 'created_by' => $userId,
                    'created_at' => now(), 'last_activity_at' => now()]);
                break;
            } catch (PDOException $ex) {
                if ($try >= 3) throw $ex;
            }
        }
        self::event($id, 'system', 'Angelegt', $userId);
        Activity::log('lead', 'lead', $id, 'Angelegt: ' . $d['company']);
        return [self::find($id), []];
    }

    public static function event(int $leadId, string $type, string $body = '', ?int $userId = null): void
    {
        Db::insert('lead_events', ['lead_id' => $leadId, 'user_id' => $userId, 'type' => $type, 'body' => $body, 'created_at' => now()]);
        self::touch($leadId);
    }

    private static function touch(int $id): void
    {
        Db::run('UPDATE leads SET last_activity_at = ?, updated_at = ? WHERE id = ?', [now(), now(), $id]);
    }

    public static function events(int $leadId): array
    {
        return Db::all('SELECT e.*, u.name AS user_name FROM lead_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.lead_id = ? ORDER BY e.created_at DESC, e.id DESC', [$leadId]);
    }

    public static function setStage(array $lead, string $stage, int $userId, string $why = ''): void
    {
        if (!isset(self::STAGES[$stage]) || $lead['stage'] === $stage) return;
        $d = ['stage' => $stage, 'updated_at' => now()];
        if ($stage === 'demo_online' && !$lead['demo_online_at']) $d['demo_online_at'] = now();
        if ($stage === 'contacted' && !$lead['contacted_at']) $d['contacted_at'] = now();
        Db::update('leads', $d, (int)$lead['id']);
        self::event((int)$lead['id'], 'stage', self::STAGES[$lead['stage']] . ' → ' . self::STAGES[$stage] . ($why !== '' ? " ($why)" : ''), $userId);
    }

    /* ─────────── Website-Check ─────────── */

    public static function runCheck(array $lead, int $userId): array
    {
        $res = LeadCheck::run((string)$lead['website'], (string)$lead['city']);
        $sel = $res['ok'] ? LeadCheck::suggested($res['findings']) : [];
        Db::update('leads', ['check_json' => json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'checked_at' => now(),
            'findings_selected' => implode(',', $sel), 'updated_at' => now()], (int)$lead['id']);
        $bad = count(array_filter($res['findings'], fn($f) => in_array($f['level'], ['bad', 'warn'], true)));
        self::event((int)$lead['id'], 'check', $res['ok'] ? "Website geprüft: $bad Auffälligkeiten" : 'Website-Check: ' . $res['error'], $userId);
        $lead = self::find((int)$lead['id']);
        if ($lead['stage'] === 'idea') self::setStage($lead, 'checked', $userId);
        return $res;
    }

    public static function check(array $lead): ?array
    {
        $c = $lead['check_json'] ? json_decode((string)$lead['check_json'], true) : null;
        return is_array($c) ? $c : null;
    }

    /** @return list<array> ausgewählte Befunde in Reihenfolge des Checks */
    public static function selectedFindings(array $lead): array
    {
        $c = self::check($lead);
        if (!$c) return [];
        $keys = array_filter(explode(',', (string)$lead['findings_selected']));
        return array_values(array_filter($c['findings'], fn($f) => in_array($f['key'], $keys, true)));
    }

    /* ─────────── Demo ─────────── */

    public static function saveDemo(array $lead, string $url, string $state, int $userId): void
    {
        $url = trim($url);
        if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
        $d = ['demo_url' => mb_substr($url, 0, 255), 'updated_at' => now()];
        if ($state === 'online' && !$lead['demo_online_at']) $d['demo_online_at'] = now();
        if ($state === 'deleted') { $d['demo_deleted_at'] = now(); }
        if ($state === 'online') $d['demo_deleted_at'] = null;
        if ($state === 'wip' || $state === 'none') { $d['demo_online_at'] = null; $d['demo_deleted_at'] = null; }
        Db::update('leads', $d, (int)$lead['id']);
        $label = ['none' => 'keine Demo', 'wip' => 'Demo in Arbeit', 'online' => 'Demo online', 'deleted' => 'Demo gelöscht'][$state] ?? '';
        if ($label !== '' && $state !== self::demoState($lead)) self::event((int)$lead['id'], 'demo', $label . ($url !== '' && $state === 'online' ? ": $url" : ''), $userId);
        $lead = self::find((int)$lead['id']);
        $early = ['idea', 'checked', 'demo_wip'];
        if ($state === 'wip' && in_array($lead['stage'], ['idea', 'checked'], true)) self::setStage($lead, 'demo_wip', $userId);
        if ($state === 'online' && in_array($lead['stage'], $early, true)) self::setStage($lead, 'demo_online', $userId);
    }

    public static function demoState(array $l): string
    {
        if ($l['demo_deleted_at']) return 'deleted';
        if ($l['demo_online_at']) return 'online';
        if (in_array($l['stage'], ['demo_wip'], true) || $l['demo_url'] !== '') return 'wip';
        return 'none';
    }

    /* ─────────── Fällig („Heute dran“) ─────────── */

    /** @return list<array{lead:array, why:string, kind:string}> */
    public static function due(): array
    {
        $out = [];
        $f = date('Y-m-d H:i:s', time() - self::followupDays() * 86400);
        $answered = "EXISTS (SELECT 1 FROM tickets t WHERE l.email <> '' AND t.email = l.email AND t.created_at >= l.contacted_at)";
        foreach (Db::all("SELECT l.* FROM leads l WHERE l.stage = 'contacted' AND l.contacted_at IS NOT NULL AND l.contacted_at <= ? AND NOT $answered ORDER BY l.contacted_at", [$f]) as $l) {
            $out[] = ['lead' => $l, 'kind' => 'followup', 'why' => 'Nachfassen – angeschrieben ' . ago($l['contacted_at'])];
        }
        foreach (Db::all("SELECT l.* FROM leads l WHERE l.stage IN ('contacted','followup') AND l.contacted_at IS NOT NULL AND $answered") as $l) {
            $out[] = ['lead' => $l, 'kind' => 'answer', 'why' => 'Antwort eingegangen – als Gespräch übernehmen?'];
        }
        $dd = date('Y-m-d H:i:s', time() - self::demoDays() * 86400);
        foreach (Db::all("SELECT * FROM leads WHERE demo_online_at IS NOT NULL AND demo_deleted_at IS NULL AND ticket_id IS NULL
            AND (stage = 'dropped' OR (demo_online_at <= ? AND stage <> 'talk')) ORDER BY demo_online_at", [$dd]) as $l) {
            $out[] = ['lead' => $l, 'kind' => 'demo', 'why' => $l['stage'] === 'dropped' ? 'Demo löschen – kein Interesse' : 'Demo löschen – seit ' . ago($l['demo_online_at']) . ' online, kein Gespräch'];
        }
        return $out;
    }

    /** Hat jemand mit dieser Adresse inzwischen geschrieben? (neuestes Ticket seit dem Anschreiben) */
    public static function answerTicket(array $l): ?array
    {
        if ($l['email'] === '') return null;
        return Db::one('SELECT * FROM tickets WHERE email = ? AND created_at >= ? ORDER BY id DESC LIMIT 1', [$l['email'], $l['contacted_at'] ?: $l['created_at']]);
    }

    /* ─────────── Mails ─────────── */

    public static function templates(): array
    {
        return [
            'first' => [
                'label'   => 'Erstmail',
                'subject' => Settings::get('lead_tpl_first_subject', self::DEFAULT_FIRST_SUBJECT),
                'body'    => Settings::get('lead_tpl_first_body', self::DEFAULT_FIRST),
            ],
            'followup' => [
                'label'   => 'Nachfassen',
                'subject' => Settings::get('lead_tpl_followup_subject', self::DEFAULT_FOLLOWUP_SUBJECT),
                'body'    => Settings::get('lead_tpl_followup_body', self::DEFAULT_FOLLOWUP),
            ],
        ];
    }

    public const PLACEHOLDERS = [
        '{anrede}' => 'Guten Tag Herr/Frau Nachname, (oder „Guten Tag,“)',
        '{betrieb}' => 'Name des Betriebs',
        '{ansprechpartner}' => 'Vor- und Nachname',
        '{ort}' => 'Ort',
        '{bezug}' => 'dein Feld „Bezug“',
        '{befunde}' => 'die angehakten Befunde als Liste',
        '{demo_link}' => 'Link zur Demo',
        '{ich}' => 'dein Name',
    ];

    public const DEFAULT_FIRST_SUBJECT = 'Ein Vorschlag für {betrieb}';
    public const DEFAULT_FOLLOWUP_SUBJECT = 'Kurz nachgefragt: Ihr Vorschlag von ROOTELIO';
    public const DEFAULT_FIRST = "{anrede}\n\nmein Name ist {ich}. Mit ROOTELIO entwickle ich in Dillenburg Websites und digitale Werkzeuge für Betriebe aus der Region.\n\n{bezug}\n\nBeim Blick auf Ihre Website sind mir ein paar Dinge aufgefallen, die Sie Anfragen kosten können:\n{befunde}\n\nIch habe Ihnen dazu einen konkreten Vorschlag als klickbare Demo gebaut:\n{demo_link}\nDie Demo ist kostenlos und unverbindlich. Sie ist nicht bei Google auffindbar und wird gelöscht, wenn Sie kein Interesse haben.\n\nWenn Sie der Vorschlag anspricht, freue ich mich über ein kurzes Gespräch – gern bei Ihnen vor Ort oder am Telefon.\n\nViele Grüße aus Dillenburg\n{ich}\nROOTELIO – Erst verstehen. Dann entwickeln.\nrootelio.de";
    public const DEFAULT_FOLLOWUP = "{anrede}\n\nvor ein paar Tagen habe ich Ihnen einen Vorschlag für {betrieb} geschickt. Falls er im Alltag untergegangen ist – hier noch einmal der Link zur Demo:\n{demo_link}\n\nHaben Sie schon kurz hineingeschaut? Ich freue mich über eine kurze Rückmeldung – auch wenn es gerade nicht passt.\n\nViele Grüße\n{ich}\nROOTELIO · rootelio.de";

    /** Platzhalter füllen. Ein Absatz, dessen Platzhalter leer bleibt, fällt ganz weg. */
    public static function fill(string $tpl, array $l, string $me): string
    {
        $parts = preg_split('/\s+/u', trim((string)$l['contact_name'])) ?: [];
        $last = (string)end($parts);
        $anrede = $l['salutation'] !== '' && $last !== '' ? "Guten Tag {$l['salutation']} $last," : 'Guten Tag,';
        $findings = array_map(fn($f) => '– ' . $f['text'], self::selectedFindings($l));
        $map = [
            '{anrede}' => $anrede, '{betrieb}' => (string)$l['company'], '{ansprechpartner}' => (string)$l['contact_name'],
            '{ort}' => (string)$l['city'], '{bezug}' => (string)$l['reason'], '{befunde}' => implode("\n", $findings),
            '{demo_link}' => $l['demo_deleted_at'] ? '' : (string)$l['demo_url'], '{ich}' => $me,
        ];
        $paras = preg_split("/\n\s*\n/u", str_replace("\r\n", "\n", $tpl)) ?: [];
        $keep = [];
        foreach ($paras as $p) {
            $empty = false;
            foreach ($map as $k => $v) if (str_contains($p, $k) && trim($v) === '') $empty = true;
            if (!$empty) $keep[] = strtr($p, $map);
        }
        return trim(implode("\n\n", $keep));
    }

    public static function send(array $lead, string $account, string $kind, string $subject, string $body, array $u): void
    {
        if ($lead['blocked'] || self::isBlocked($lead['email'], $lead['website'])) throw new RuntimeException('Dieser Betrieb steht auf der Sperrliste und wird nicht angeschrieben.');
        if ($lead['email'] === '') throw new RuntimeException('Für diesen Betrieb ist keine E-Mail-Adresse hinterlegt.');
        if (!in_array($account, Perm::sendableAccounts($u), true)) throw new RuntimeException('Aus diesem Postfach darfst du nicht senden.');
        $subject = trim($subject);
        $body = rtrim(str_replace("\r\n", "\n", $body));
        if ($subject === '' || $body === '') throw new RuntimeException('Betreff und Text dürfen nicht leer sein.');
        if (preg_match('/\{[a-z_]+\}/', $subject . $body, $m)) throw new RuntimeException("Der Platzhalter $m[0] ist noch nicht ersetzt.");
        $full = $body . "\n\n" . self::FOOTER;
        if (!Mailer::send($account, $lead['email'], $subject, $full)) throw new RuntimeException('Senden fehlgeschlagen: ' . Mailer::$lastError);
        self::event((int)$lead['id'], 'mail', "Betreff: $subject\nAn: {$lead['email']}\n\n$full", (int)$u['id']);
        Activity::log('lead', 'lead', (int)$lead['id'], ($kind === 'followup' ? 'Nachfass-Mail' : 'Mail') . ' an ' . $lead['company']);
        $lead = self::find((int)$lead['id']);
        if ($kind === 'followup') {
            Db::update('leads', ['followup_at' => now()], (int)$lead['id']);
            self::setStage($lead, 'followup', (int)$u['id']);
        } else {
            Db::update('leads', ['contacted_at' => now()], (int)$lead['id']);
            if (!in_array($lead['stage'], ['contacted', 'followup', 'talk'], true)) self::setStage(self::find((int)$lead['id']), 'contacted', (int)$u['id']);
        }
    }

    /* ─────────── Ticket & Absage ─────────── */

    public static function toTicket(array $lead, array $u): array
    {
        if ($lead['ticket_id'] && ($t = Db::one('SELECT * FROM tickets WHERE id = ?', [$lead['ticket_id']]))) return $t;
        $t = self::answerTicket($lead);
        $linked = (bool)$t;
        if (!$t) {
            $acc = (Perm::mailboxes($u) ?: [MailAccounts::intakeKey()])[0];
            $t = Tickets::create(['account' => $acc, 'source' => 'other', 'subject' => 'Akquise: ' . $lead['company'],
                'name' => $lead['contact_name'], 'email' => $lead['email'], 'phone' => $lead['phone'], 'company' => $lead['company'], 'assignee_id' => (int)$u['id']]);
            Db::update('tickets', ['unread' => 0], (int)$t['id']);
        }
        $note = "Aus der Akquise ({$lead['ref']})"
            . ($lead['trade'] || $lead['city'] ? "\nBranche/Ort: " . trim($lead['trade'] . ' · ' . $lead['city'], ' ·') : '')
            . ($lead['website'] ? "\nWebsite: {$lead['website']}" : '')
            . ($lead['demo_url'] ? "\nDemo: {$lead['demo_url']}" : '')
            . ($lead['reason'] ? "\nBezug: {$lead['reason']}" : '')
            . (($fs = self::selectedFindings($lead)) ? "\nBefunde:\n" . implode("\n", array_map(fn($f) => '– ' . $f['text'], $fs)) : '')
            . ($lead['notes'] ? "\nNotizen: {$lead['notes']}" : '');
        Tickets::event((int)$t['id'], 'note', $note, (int)$u['id']);
        if (in_array($t['status'], ['new'], true)) Tickets::setStatus($t, 'open', $u);
        Db::update('leads', ['ticket_id' => (int)$t['id'], 'updated_at' => now()], (int)$lead['id']);
        self::event((int)$lead['id'], 'system', ($linked ? 'Mit Ticket verknüpft: ' : 'Ticket angelegt: ') . $t['ref'], (int)$u['id']);
        self::setStage(self::find((int)$lead['id']), 'talk', (int)$u['id']);
        return Db::one('SELECT * FROM tickets WHERE id = ?', [$t['id']]);
    }

    public static function drop(array $lead, bool $block, string $why, int $userId): void
    {
        self::setStage($lead, 'dropped', $userId, $why);
        if ($block) {
            self::block($lead['email'], $lead['website']);
            Db::update('leads', ['blocked' => 1], (int)$lead['id']);
            self::event((int)$lead['id'], 'system', 'Auf die Sperrliste gesetzt – wird nicht mehr angeschrieben', $userId);
        }
    }

    /* ─────────── Sperrliste (nur Prüfwerte) ─────────── */

    private static function hashes(string $email, string $website): array
    {
        $h = [];
        $email = mb_strtolower(trim($email));
        if ($email !== '') $h[] = hash('sha256', 'mail:' . $email);
        $dom = $website !== '' ? LeadCheck::domain($website) : '';
        if ($dom === '' && str_contains($email, '@')) {
            $mdom = substr($email, strrpos($email, '@') + 1);
            if (!preg_match('/^(gmail|googlemail|web|gmx|t-online|outlook|hotmail|yahoo|icloud|me|aol|freenet|posteo|mail|online|arcor|live)\./', $mdom)) $dom = $mdom;
        }
        if ($dom !== '') $h[] = hash('sha256', 'domain:' . $dom);
        return $h;
    }

    public static function block(string $email, string $website): int
    {
        $n = 0;
        foreach (self::hashes($email, $website) as $h) {
            if (!Db::value('SELECT 1 FROM lead_blocklist WHERE hash = ?', [$h])) { Db::insert('lead_blocklist', ['hash' => $h, 'created_at' => now()]); $n++; }
        }
        if ($n) self::rescanBlocked();
        return $n;
    }

    public static function unblock(string $email, string $website): int
    {
        $n = 0;
        foreach (self::hashes($email, $website) as $h) $n += Db::run('DELETE FROM lead_blocklist WHERE hash = ?', [$h])->rowCount();
        if ($n) self::rescanBlocked();
        return $n;
    }

    public static function isBlocked(string $email, string $website): bool
    {
        $h = self::hashes($email, $website);
        if (!$h) return false;
        return (bool)Db::value('SELECT COUNT(*) FROM lead_blocklist WHERE hash IN (' . implode(',', array_fill(0, count($h), '?')) . ')', $h);
    }

    /** Sperr-Kennzeichen aller Leads neu setzen (kleine Tabelle). */
    private static function rescanBlocked(): void
    {
        foreach (Db::all('SELECT id, email, website, blocked FROM leads') as $l) {
            $b = self::isBlocked($l['email'], $l['website']) ? 1 : 0;
            if ($b !== (int)$l['blocked']) Db::update('leads', ['blocked' => $b], (int)$l['id']);
        }
    }

    /* ─────────── Datenschutz ─────────── */

    /** Leads ohne Gespräch werden nach der eingestellten Frist (Standard 12 Monate ohne Aktivität) gelöscht. Die Sperrliste bleibt. */
    public static function purgeOld(): int
    {
        $months = max(3, (int)Settings::get('anonymize_months', '12'));
        $before = date('Y-m-d H:i:s', strtotime("-$months months"));
        $ids = array_map('intval', array_column(Db::all('SELECT id FROM leads WHERE ticket_id IS NULL AND last_activity_at < ?', [$before]), 'id'));
        foreach ($ids as $id) {
            Db::run('DELETE FROM lead_events WHERE lead_id = ?', [$id]);
            Db::run('DELETE FROM leads WHERE id = ?', [$id]);
        }
        return count($ids);
    }

    public static function delete(array $lead): void
    {
        Db::run('DELETE FROM lead_events WHERE lead_id = ?', [$lead['id']]);
        Db::run('DELETE FROM leads WHERE id = ?', [$lead['id']]);
    }
}
