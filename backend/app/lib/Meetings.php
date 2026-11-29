<?php
declare(strict_types=1);

/**
 * Gesprächsleitfaden fürs Erstgespräch: Fragen Abschnitt für Abschnitt durchgehen, Antworten mittippen (Autosave),
 * am Ende Gesprächsnotiz in Ticket/Projekt, Kontaktdaten in die Kundenakte, Wiedervorlage und kostenlose Zeit.
 *
 * Leitfaden-Format (unter Einstellungen › Gesprächsleitfaden änderbar):
 *   ## Abschnitt | 5 Min
 *   > Sprechhilfe (wird nur angezeigt)
 *   - Frage :: Hinweis im Eingabefeld
 *   [ ] Abhakpunkt
 */
final class Meetings
{
    public const FORMS = ['phone' => 'Telefon', 'video' => 'Video', 'onsite' => 'Vor Ort'];
    public const NEXT = [
        'demo'     => 'Mini-Demo bauen',
        'offer'    => 'Angebot schreiben',
        'think'    => 'Kunde überlegt – nachfassen',
        'nofit'    => 'Passt nicht – freundlich absagen',
    ];

    public static function defaultGuide(): string
    {
        return <<<TXT
## Vorbereitung | vorher
[ ] Anfrage im Ticket gelesen
[ ] Website und Google-Profil des Betriebs angeschaut
[ ] Bei Video: Link verschickt und selbst getestet
- Was weiß ich schon über den Betrieb? :: Notizen aus der Recherche

## Einstieg | 2 Min
> Danke, dass du dir Zeit nimmst! Kurz zum Ablauf: Ich möchte vor allem zuhören und verstehen, wie es bei euch läuft. Wir haben etwa 30 Minuten, kostenlos und unverbindlich. Am Ende sage ich dir ehrlich, ob und wie ich helfen kann.
> Ist es okay, wenn ich mir Notizen mache?
- Wie bist du auf mich aufmerksam geworden?

## Der Betrieb | 5 Min
- Was macht ihr genau – und für wen?
- Wie viele Leute arbeiten bei euch, und wer davon im Büro?
- Wer entscheidet über so ein Vorhaben?
- Wie läuft es gerade – wachst ihr, ist viel los?

## Der Alltag | 7 Min
> Lass uns einmal einen typischen Auftrag von Anfang bis Ende durchgehen.
- Wie kommen Anfragen rein? :: Telefon, Mail, WhatsApp, Website, persönlich …
- Was passiert dann – bis zum Angebot?
- Und vom Auftrag bis zur Rechnung?
- Welche Programme und Hilfsmittel nutzt ihr? :: Excel, Papier, Outlook, Branchensoftware, Kalender …
- Wo arbeitet ihr – am PC im Büro oder unterwegs am Handy?

## Wo es hakt | 6 Min
- Was kostet euch am meisten Zeit?
- Erzähl mir vom letzten Mal, als etwas schiefgelaufen ist. :: Konkretes Beispiel: vergessene Anfrage, doppelter Termin, falsche Rechnung …
- Wie viele Stunden pro Woche gehen dafür ungefähr drauf?
- Was nervt dich persönlich am meisten?
- Was habt ihr schon versucht, um das zu lösen?

## Was bleiben soll | 2 Min
- Was läuft richtig gut und darf auf keinen Fall verloren gehen?

## Ziel | 3 Min
- Wenn wir in einem Jahr zurückblicken: Was ist dann anders?
- Woran würdest du merken, dass es sich gelohnt hat?

## Rahmen | 2 Min
> Damit ich dir nichts vorschlage, was nicht zu euch passt:
- Gibt es einen Zeitrahmen oder Anlass? :: Saisonstart, neue Mitarbeiter, Ärger mit dem alten System …
- Hast du eine grobe Budget-Vorstellung? :: Eine Spanne reicht völlig
- Was ist schon vorhanden? :: Domain, Website, Hosting, E-Mail-Postfächer, Zugänge

## Abschluss | 3 Min
> Danke, das war sehr aufschlussreich! Mein Vorschlag für den nächsten Schritt: …
- Hast du noch Fragen an mich?
[ ] Nächsten Schritt erklärt und Termin vereinbart
[ ] Gefragt, ob ich das Projekt später als Referenz zeigen darf
TXT;
    }

    public static function guideText(): string
    {
        $g = Settings::get('meeting_guide', '');
        return trim($g) !== '' ? $g : self::defaultGuide();
    }

    /** @return list<array{title:string,time:string,items:list<array{type:string,text:string,hint:string,key:string}>}> */
    public static function parseGuide(string $text): array
    {
        $sections = [];
        $cur = null;
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = rtrim($line);
            if (trim($line) === '') continue;
            if (preg_match('/^##\s+(.+?)(?:\s*\|\s*(.+))?$/u', $line, $m)) {
                if ($cur) $sections[] = $cur;
                $cur = ['title' => trim($m[1]), 'time' => trim($m[2] ?? ''), 'items' => []];
                continue;
            }
            $cur ??= ['title' => 'Fragen', 'time' => '', 'items' => []];
            if (preg_match('/^>\s?(.*)$/u', $line, $m)) $cur['items'][] = ['type' => 'say', 'text' => trim($m[1]), 'hint' => '', 'key' => ''];
            elseif (preg_match('/^\[\s?x?\s?\]\s*(.+)$/iu', $line, $m)) $cur['items'][] = ['type' => 'check', 'text' => trim($m[1]), 'hint' => '', 'key' => 'c' . substr(md5(trim($m[1])), 0, 10)];
            elseif (preg_match('/^[-*]\s*(.+)$/u', $line, $m)) {
                [$q, $h] = array_pad(array_map('trim', explode('::', $m[1], 2)), 2, '');
                $cur['items'][] = ['type' => 'ask', 'text' => $q, 'hint' => $h, 'key' => 'q' . substr(md5($q), 0, 10)];
            } else $cur['items'][] = ['type' => 'say', 'text' => trim($line), 'hint' => '', 'key' => ''];
        }
        if ($cur) $sections[] = $cur;
        return $sections;
    }

    public static function find(int $id): ?array
    {
        $m = Db::one('SELECT * FROM meetings WHERE id = ?', [$id]);
        if (!$m) return null;
        $m['answers'] = json_decode((string)$m['answers'], true) ?: [];
        $m['contact'] = json_decode((string)$m['contact'], true) ?: [];
        $m['sections'] = self::parseGuide((string)$m['guide']);
        return $m;
    }

    /** Offenen Entwurf fortsetzen oder neues Gespräch anlegen */
    public static function start(?array $ticket, ?array $project, array $u): int
    {
        $tid = $ticket['id'] ?? ($project['ticket_id'] ?? null);
        $pid = $project['id'] ?? ($ticket['project_id'] ?? null);
        $open = Db::value("SELECT id FROM meetings WHERE status = 'draft' AND user_id = ? AND " . ($tid ? 'ticket_id = ?' : 'project_id = ?') . ' ORDER BY id DESC LIMIT 1',
            [(int)$u['id'], (int)($tid ?: $pid)]);
        if ($open) return (int)$open;
        if (!$ticket && $tid) $ticket = Db::one('SELECT * FROM tickets WHERE id = ?', [$tid]);
        $cust = null;
        $cid = $ticket['customer_id'] ?? null;
        if (!$cid && $pid) $cid = Db::value('SELECT customer_id FROM projects WHERE id = ?', [$pid]);
        if ($cid) $cust = Db::one('SELECT * FROM customers WHERE id = ?', [$cid]);
        $contact = [
            'name' => (string)($cust['name'] ?? ($ticket['name'] ?? '')), 'company' => (string)($cust['company'] ?? ($ticket['company'] ?? '')),
            'phone' => (string)(($cust['phone'] ?? '') ?: ($ticket['phone'] ?? '')), 'email' => (string)(($cust['email'] ?? '') ?: ($ticket['email'] ?? '')),
            'address' => (string)($cust['address'] ?? ''),
        ];
        if ($tid && ($bk = Bookings::forTicket((int)$tid))) {
            if ($contact['address'] === '' && $bk['address'] !== '') $contact['address'] = $bk['address'];
            if ($contact['phone'] === '') $contact['phone'] = $bk['phone'];
        }
        return Db::insert('meetings', [
            'ticket_id' => $tid, 'project_id' => $pid, 'customer_id' => $cid, 'user_id' => (int)$u['id'], 'status' => 'draft',
            'form' => ($tid && ($bk = Bookings::forTicket((int)$tid))) ? $bk['form'] : 'phone', 'guide' => self::guideText(), 'answers' => '{}', 'contact' => json_encode($contact, JSON_UNESCAPED_UNICODE),
            'next_step' => '', 'demo_what' => '', 'followup_date' => null, 'started_at' => null, 'minutes' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Zwischenspeichern (Autosave) – nur Entwürfe */
    public static function saveDraft(int $id, array $in): void
    {
        $m = self::find($id);
        if (!$m || $m['status'] !== 'draft') throw new RuntimeException('Dieses Gespräch ist schon abgeschlossen.');
        $answers = [];
        $keys = [];
        foreach ($m['sections'] as $s) foreach ($s['items'] as $it) if ($it['key'] !== '') $keys[$it['key']] = $it['type'];
        foreach ((array)($in['a'] ?? []) as $k => $v) {
            if (!isset($keys[$k])) continue;
            $answers[$k] = $keys[$k] === 'check' ? ($v ? 1 : 0) : mb_substr(str_replace("\r\n", "\n", (string)$v), 0, 5000);
        }
        $contact = [];
        foreach (['name', 'company', 'phone', 'email', 'address'] as $k) $contact[$k] = mb_substr(trim(str_replace("\r\n", "\n", (string)($in['contact'][$k] ?? ''))), 0, 500);
        $started = $m['started_at'];
        if (!$started && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', (string)($in['started_at'] ?? ''))) $started = date('Y-m-d H:i:s', strtotime((string)$in['started_at']));
        Db::update('meetings', [
            'form' => isset(self::FORMS[$in['form'] ?? '']) ? $in['form'] : $m['form'],
            'answers' => json_encode($answers, JSON_UNESCAPED_UNICODE), 'contact' => json_encode($contact, JSON_UNESCAPED_UNICODE),
            'next_step' => isset(self::NEXT[$in['next_step'] ?? '']) ? $in['next_step'] : '',
            'demo_what' => mb_substr(trim((string)($in['demo_what'] ?? '')), 0, 2000),
            'followup_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['followup_date'] ?? '')) ? $in['followup_date'] : null,
            'started_at' => $started, 'updated_at' => now(),
        ], $id);
    }

    public static function minutes(array $m): int
    {
        if (!$m['started_at']) return 0;
        return max(1, min(240, (int)round((time() - strtotime($m['started_at'])) / 60)));
    }

    /** Gesprächsnotiz als Text (## Überschriften wie in den Projektnotizen) */
    public static function noteText(array $m): string
    {
        $out = [];
        $head = 'Erstgespräch am ' . format_date($m['started_at'] ?: $m['created_at'], 'd.m.Y') . ' · ' . (self::FORMS[$m['form']] ?? '')
            . ((int)$m['minutes'] ? ' · ' . (int)$m['minutes'] . ' Min.' : '');
        $out[] = $head;
        foreach ($m['sections'] as $s) {
            $lines = [];
            foreach ($s['items'] as $it) {
                if ($it['type'] === 'ask') {
                    $a = trim((string)($m['answers'][$it['key']] ?? ''));
                    if ($a !== '') $lines[] = $it['text'] . "\n→ " . str_replace("\n", "\n   ", $a);
                } elseif ($it['type'] === 'check' && !empty($m['answers'][$it['key']])) {
                    $lines[] = '✓ ' . $it['text'];
                }
            }
            if ($lines) $out[] = '## ' . $s['title'] . "\n" . implode("\n\n", $lines);
        }
        $res = [];
        if ($m['next_step']) $res[] = 'Nächster Schritt: ' . self::NEXT[$m['next_step']];
        if (trim((string)$m['demo_what']) !== '') $res[] = ($m['next_step'] === 'demo' ? 'Mini-Demo: ' : 'Notiz: ') . trim((string)$m['demo_what']);
        if ($m['followup_date']) $res[] = 'Wiedervorlage: ' . format_date($m['followup_date']);
        if ($res) $out[] = "## Ergebnis\n" . implode("\n", $res);
        return implode("\n\n", $out);
    }

    /** Abschließen: Notiz, Kontaktdaten, Wiedervorlage, Status, ggf. Projekt + kostenlose Zeit */
    public static function finish(int $id, array $u, bool $createProject): array
    {
        $m = self::find($id);
        if (!$m || $m['status'] !== 'draft') throw new RuntimeException('Dieses Gespräch ist schon abgeschlossen.');
        if (!$m['next_step']) throw new RuntimeException('Bitte unter „Ergebnis“ den nächsten Schritt wählen.');
        $minutes = self::minutes($m);
        $m['minutes'] = $minutes;
        $t = $m['ticket_id'] ? Db::one('SELECT * FROM tickets WHERE id = ?', [$m['ticket_id']]) : null;
        $c = $m['contact'];

        // Kontaktdaten zurückschreiben
        if ($t) {
            Db::update('tickets', ['name' => $c['name'] ?: $t['name'], 'company' => $c['company'], 'phone' => $c['phone'],
                'email' => $c['email'] !== '' ? mb_strtolower($c['email']) : $t['email'], 'updated_at' => now()], (int)$t['id']);
            $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$t['id']]);
        }
        $cid = $m['customer_id'] ?: ($t ? Customers::fromTicket($t) : null);
        if ($cid) {
            $cust = Db::one('SELECT * FROM customers WHERE id = ?', [$cid]);
            $upd = ['updated_at' => now()];
            foreach (['name', 'company', 'phone', 'email', 'address'] as $k) if (trim($c[$k] ?? '') !== '') $upd[$k] = $k === 'email' ? mb_strtolower($c[$k]) : $c[$k];
            Db::update('customers', $upd, (int)$cust['id']);
        }

        // Projekt
        $pid = $m['project_id'] ?: ($t['project_id'] ?? null);
        if (!$pid && $createProject && $t && $m['next_step'] !== 'nofit') {
            $pid = Projects::fromTicket(Db::one('SELECT * FROM tickets WHERE id = ?', [$t['id']]), $u);
        }
        Db::update('meetings', ['status' => 'done', 'minutes' => $minutes, 'finished_at' => now(), 'customer_id' => $cid, 'project_id' => $pid, 'updated_at' => now()], $id);
        $m = self::find($id);
        $note = self::noteText($m);

        if ($t) {
            Tickets::event((int)$t['id'], 'note', $note, (int)$u['id']);
            $status = ['demo' => 'open', 'offer' => 'open', 'think' => 'open', 'nofit' => 'no_need'][$m['next_step']];
            if (in_array($t['status'], ['new', 'open', 'meeting'], true)) Tickets::setStatus($t, $status, $u);
            if ($m['followup_date']) {
                Db::update('tickets', ['snooze_until' => $m['followup_date']], (int)$t['id']);
                Tickets::event((int)$t['id'], 'system', 'Wiedervorlage am ' . format_date($m['followup_date']), (int)$u['id']);
            }
        }
        if ($pid) {
            $tpl = Db::one("SELECT id FROM project_notes WHERE project_id = ? AND type = 'meeting' AND body = ? ORDER BY id LIMIT 1", [$pid, MEETING_TEMPLATE]);
            if ($tpl) Db::update('project_notes', ['body' => $note, 'title' => 'Erstgespräch', 'user_id' => $u['id'], 'updated_at' => now()], (int)$tpl['id']);
            else Projects::addNote((int)$pid, 'meeting', 'Erstgespräch ' . format_date($m['started_at'] ?: $m['created_at']), $note, $u);
            if ($minutes > 0) {
                Db::insert('time_entries', ['project_id' => $pid, 'user_id' => (int)$u['id'], 'started_at' => $m['started_at'] ?: now(), 'ended_at' => now(),
                    'minutes' => $minutes, 'note' => 'Erstgespräch (' . self::FORMS[$m['form']] . ')', 'free' => 1, 'created_at' => now()]);
            }
            if ($m['next_step'] === 'demo') {
                Db::insert('project_tasks', ['project_id' => $pid, 'title' => mb_substr('Mini-Demo bauen' . (trim($m['demo_what']) !== '' ? ': ' . trim($m['demo_what']) : ''), 0, 255),
                    'assignee_id' => (int)$u['id'], 'due_date' => $m['followup_date'], 'created_at' => now()]);
            }
            Projects::touch((int)$pid);
        }
        Activity::log('meeting', $pid ? 'project' : 'ticket', $pid ? (int)$pid : ($t ? (int)$t['id'] : null), 'Erstgespräch abgeschlossen (' . self::NEXT[$m['next_step']] . ')');
        return $m;
    }
}
