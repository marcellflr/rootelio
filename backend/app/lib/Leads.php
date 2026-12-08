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
            'street'       => mb_substr(trim((string)($in['street'] ?? '')), 0, 150),
            'zip'          => mb_substr(trim((string)($in['zip'] ?? '')), 0, 10),
            'source'       => mb_substr(trim((string)($in['source'] ?? '')), 0, 190),
            'website'      => mb_substr(trim((string)($in['website'] ?? '')), 0, 190),
            'email'        => mb_strtolower(mb_substr(trim((string)($in['email'] ?? '')), 0, 190)),
            'phone'        => mb_substr(trim((string)($in['phone'] ?? '')), 0, 60),
            'reason'       => mb_substr(trim((string)($in['reason'] ?? '')), 0, 2000),
            'notes'        => mb_substr(trim((string)($in['notes'] ?? '')), 0, 10000),
        ];
        $err = [];
        if ($d['company'] === '') $err['company'] = 'Wie heißt der Betrieb?';
        if ($d['zip'] !== '' && !preg_match('/^\d{5}$/', $d['zip'])) $err['zip'] = 'Die Postleitzahl hat fünf Ziffern.';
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
            $out[] = ['lead' => $l, 'kind' => 'followup', 'why' => ($l['channel'] === 'letter' ? 'Nachfassen – Brief verschickt ' : 'Nachfassen – angeschrieben ') . ago($l['contacted_at'])];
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
        $out = [];
        foreach (self::TEMPLATE_LABELS as $k => [$label, $channel]) {
            $def = 'DEFAULT_' . strtoupper($k);
            $out[$k] = ['label' => $label, 'channel' => $channel,
                'subject' => Settings::get("lead_tpl_{$k}_subject", constant(self::class . "::{$def}_SUBJECT")),
                'body' => Settings::get("lead_tpl_{$k}_body", constant(self::class . "::$def"))];
        }
        return $out;
    }

    /** Vorlagen eines Kanals ('letter' oder 'mail'), Schlüssel ohne Präfix: first / followup */
    public static function channelTemplates(string $channel): array
    {
        $out = [];
        foreach (self::templates() as $k => $t) if ($t['channel'] === $channel) $out[str_replace('letter_', '', $k)] = $t;
        return $out;
    }

    public const TEMPLATE_LABELS = [
        'letter_first' => ['Erstbrief', 'letter'],
        'letter_followup' => ['Nachfass-Brief', 'letter'],
        'first' => ['Erstmail', 'mail'],
        'followup' => ['Nachfass-Mail', 'mail'],
    ];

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
    public const DEFAULT_LETTER_FIRST_SUBJECT = 'Ein Vorschlag für {betrieb}';
    public const DEFAULT_LETTER_FOLLOWUP_SUBJECT = 'Noch einmal: Ihr Vorschlag von ROOTELIO';
    public const DEFAULT_LETTER_FIRST = "{anrede}\n\nmein Name ist {ich}. Mit ROOTELIO entwickle ich in Dillenburg Websites und digitale Werkzeuge für Betriebe aus der Region.\n\n{bezug}\n\nBeim Blick auf Ihre Website sind mir ein paar Dinge aufgefallen, die Sie Anfragen kosten können:\n{befunde}\n\nIch habe Ihnen dazu einen konkreten Vorschlag als klickbare Demo gebaut. Scannen Sie einfach den Code mit der Handy-Kamera:\n{demo_link}\n\nDie Demo ist kostenlos und unverbindlich. Sie ist nicht bei Google auffindbar und wird gelöscht, wenn Sie kein Interesse haben.\n\nWenn Sie der Vorschlag anspricht, freue ich mich über einen Anruf oder eine kurze Mail – gern komme ich auch bei Ihnen vorbei.\n\nViele Grüße aus Dillenburg\n\n{ich}";
    public const DEFAULT_LETTER_FOLLOWUP = "{anrede}\n\nvor ein paar Tagen habe ich Ihnen einen Vorschlag für {betrieb} geschickt. Falls der Brief im Alltag untergegangen ist – hier noch einmal der Code zur Demo:\n{demo_link}\n\nIch freue mich über eine kurze Rückmeldung per Telefon oder Mail – auch wenn es gerade nicht passt. Dann melde ich mich nicht wieder.\n\nViele Grüße aus Dillenburg\n\n{ich}";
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
        self::contacted($lead, $kind, 'mail', (int)$u['id']);
    }

    private static function contacted(array $lead, string $kind, string $channel, int $uid): void
    {
        $lead = self::find((int)$lead['id']);
        if ($kind === 'followup') {
            Db::update('leads', ['followup_at' => now(), 'channel' => $channel], (int)$lead['id']);
            self::setStage($lead, 'followup', $uid);
        } else {
            Db::update('leads', ['contacted_at' => now(), 'channel' => $channel], (int)$lead['id']);
            if (!in_array($lead['stage'], ['contacted', 'followup', 'talk'], true)) self::setStage(self::find((int)$lead['id']), 'contacted', $uid);
        }
    }

    /* ─────────── Briefe ─────────── */

    public const OBJECTION = 'Kein Interesse? Ein kurzer Anruf oder eine Mail genügt – dann lösche ich Ihre Daten und melde mich nicht wieder (Widerspruch nach Art. 21 DSGVO).';

    /** Anschrift fürs Fenster: Betrieb, Ansprechpartner, Straße, PLZ Ort */
    public static function address(array $l): array
    {
        $who = '';
        if (trim((string)$l['contact_name']) !== '') $who = ($l['salutation'] === 'Herr' ? 'Herrn ' : ($l['salutation'] === 'Frau' ? 'Frau ' : '')) . trim((string)$l['contact_name']);
        return array_values(array_filter([(string)$l['company'], $who, (string)$l['street'], trim($l['zip'] . ' ' . $l['city'])], fn($x) => trim($x) !== ''));
    }

    public static function missingAddress(array $l): bool
    {
        return trim((string)$l['company']) === '' || trim((string)$l['street']) === '' || !preg_match('/^\d{5}$/', (string)$l['zip']) || trim((string)$l['city']) === '';
    }

    /** Herkunft der Daten für den Hinweis nach Art. 14 DSGVO */
    public static function sourceText(array $l): string
    {
        if (trim((string)$l['source']) !== '') return trim((string)$l['source']);
        return $l['website'] !== '' ? 'dem Impressum Ihrer Website ' . LeadCheck::domain((string)$l['website']) : 'öffentlich zugänglichen Branchenverzeichnissen';
    }

    /** Informationen nach Art. 14 DSGVO (klein unter dem Brief) */
    public static function privacyNote(array $l, array $co): string
    {
        $months = (int)Settings::get('anonymize_months', '12');
        $who = trim($co['company_owner'] . ($co['company_owner'] ? ', ' : '') . $co['company_name']);
        return "Datenschutz: Verantwortlich ist $who (Kontakt unten). Ihre Geschäftsdaten (Firma, Ansprechpartner, Anschrift) stammen aus " . self::sourceText($l)
            . '. Zweck: Vorstellung meiner Leistungen; Rechtsgrundlage: berechtigtes Interesse (Art. 6 Abs. 1 lit. f DSGVO). '
            . "Kommt kein Gespräch zustande, lösche ich die Daten spätestens nach $months Monaten. Ihre Rechte: Auskunft, Berichtigung, Löschung, Einschränkung, "
            . 'Widerspruch und Beschwerde bei einer Datenschutz-Aufsichtsbehörde. Details: '
            . preg_replace('#^https?://#', '', rtrim(SiteRenderer::siteUrl(), '/')) . '/datenschutz';
    }

    private static function checkLetter(array $lead, string $subject, string $body): void
    {
        if ($lead['blocked'] || self::isBlocked($lead['email'], $lead['website'])) throw new RuntimeException('Dieser Betrieb steht auf der Sperrliste und wird nicht angeschrieben.');
        if (self::missingAddress($lead)) throw new RuntimeException('Für den Brief fehlt die Anschrift: Straße, fünfstellige PLZ und Ort (unten bei den Angaben).');
        if (trim($subject) === '' || trim($body) === '') throw new RuntimeException('Betreff und Text dürfen nicht leer sein.');
        if (preg_match('/\{[a-z_]+\}/', $subject . $body, $m)) throw new RuntimeException("Der Platzhalter $m[0] ist noch nicht ersetzt.");
    }

    /** Brief als PDF (DIN 5008, Form B – passt in Fensterumschläge DIN lang) */
    public static function letterPdf(array $lead, string $subject, string $body): string
    {
        $subject = trim($subject);
        $body = trim(str_replace("\r\n", "\n", $body));
        self::checkLetter($lead, $subject, $body);
        $co = Docs::company();
        $pdf = new Pdf();
        $pdf->title = $subject;
        $ink = [29, 29, 31]; $grey = [110, 110, 115]; $accent = [42, 102, 87]; $soft = [240, 244, 242];
        $L = 25.0; $R = 190.0; $W = $R - $L; $bottom = 267.0; $lh = 4.6;
        $demo = $lead['demo_deleted_at'] ? '' : trim((string)$lead['demo_url']);
        $y = 0.0;

        $page = function () use ($pdf, $co, $grey, $L, $R, &$y) {
            if ($y > 0) $pdf->addPage();
            foreach ([105.0, 210.0] as $m) $pdf->line(4, $m, 8, $m, [180, 180, 185]);
            $pdf->line(4, 148.5, 10, 148.5, [180, 180, 185]);
            $pdf->line($L, 271, $R, 271, [225, 225, 230]);
            $pdf->font(false, 7.5); $pdf->color($grey);
            $c1 = array_filter([$co['company_name'] . ($co['company_owner'] ? ' · Inh. ' . $co['company_owner'] : ''), $co['company_street'], $co['company_city']]);
            $c2 = array_filter([$co['company_phone'] ? 'Telefon ' . $co['company_phone'] : '', $co['company_email'], $co['company_web']]);
            foreach ([[$L, $c1], [$L + 70, $c2]] as [$x, $lines]) {
                $yy = 275.0;
                foreach ($lines as $l) { $pdf->text($x, $yy, $l); $yy += 3.4; }
            }
            $y = 25.0;
        };
        $need = function (float $h) use (&$y, $bottom, $page) { if ($y + $h > $bottom) $page(); };
        $page();

        // Briefkopf
        $pdf->font(true, 13); $pdf->color($accent);
        $pdf->text($L, 22, strtoupper($co['company_name']));
        // Rücksendeangabe + Anschrift
        $pdf->font(false, 7); $pdf->color($grey);
        $pdf->text($L, 50, implode(' · ', array_filter([$co['company_name'], $co['company_street'], $co['company_city']])));
        $yy = 57.0;
        foreach (self::address($lead) as $i => $l) { $pdf->font($i === 0, 10); $pdf->color($ink); $pdf->text($L, $yy, $l); $yy += 4.8; }
        // Infoblock rechts
        $months = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        $rows = array_filter(['Datum' => date('j') . '. ' . $months[(int)date('n')] . ' ' . date('Y'), 'Ansprechpartner' => $co['company_owner'],
            'Telefon' => $co['company_phone'], 'E-Mail' => $co['company_email']], fn($v) => $v !== '');
        $yy = 57.0;
        foreach ($rows as $label => $value) {
            $pdf->font(false, 8.5); $pdf->color($grey); $pdf->text(125, $yy, $label);
            $pdf->font(false, 8.5); $pdf->color($ink); $pdf->textRight($R, $yy, $value);
            $yy += 4.8;
        }
        // Betreff
        $pdf->font(true, 11); $pdf->color($ink);
        $y = 95.0;
        foreach ($pdf->wrap($subject, $W) as $l) { $pdf->text($L, $y, $l); $y += 5.5; }
        $y += 4;

        // Text
        $paras = preg_split("/\n\s*\n/u", $body) ?: [];
        $last = count($paras) - 1;
        foreach ($paras as $pi => $para) {
            if ($pi === $last && $pi > 0) $y += 7; // Platz für die Unterschrift
            foreach (explode("\n", $para) as $line) {
                $line = rtrim($line);
                if ($demo !== '' && trim($line) === $demo) {
                    $need(30);
                    $pdf->rect($L, $y - 1, $W, 27, $soft);
                    $pdf->rect($L + 3, $y + 2, 21, 21, [255, 255, 255]);
                    Qr::draw($pdf, $demo, $L + 4, $y + 3, 19, $ink);
                    $pdf->font(true, 10.5); $pdf->color($ink); $pdf->text($L + 30, $y + 8, 'Ihre Demo ansehen');
                    $pdf->font(false, 9); $pdf->color($grey); $pdf->text($L + 30, $y + 13.5, 'Code mit der Handy-Kamera scannen oder im Browser eingeben:');
                    $pdf->font(true, 9.5); $pdf->color($accent);
                    $yy = $y + 19;
                    foreach ($pdf->wrap(preg_replace('#^https?://#', '', $demo), $W - 34) as $l) { $pdf->text($L + 30, $yy, $l); $yy += 4.5; }
                    $y += 30;
                    continue;
                }
                $pdf->font(false, 10); $pdf->color($ink);
                if (preg_match('/^[–•-]\s+(.*)$/u', $line, $mm)) {
                    foreach ($pdf->wrap($mm[1], $W - 5) as $i => $l) {
                        $need($lh);
                        if ($i === 0) $pdf->text($L + 1, $y, '–');
                        $pdf->text($L + 5, $y, $l);
                        $y += $lh;
                    }
                    continue;
                }
                foreach ($pdf->wrap($line, $W) as $l) { $need($lh); $pdf->text($L, $y, $l); $y += $lh; }
            }
            $y += 2.0;
        }

        // Widerspruch (hervorgehoben) + Hinweise nach Art. 14 DSGVO
        $pdf->font(false, 7);
        $note = $pdf->wrap(self::privacyNote($lead, $co), $W);
        $pdf->font(true, 8.5);
        $obj = $pdf->wrap(self::OBJECTION, $W - 6);
        $need(5 + count($obj) * 4 + 4.5 + count($note) * 3);
        $y += 5;
        $pdf->rect($L, $y - 1, 1.2, count($obj) * 4 + 1.5, $accent);
        foreach ($obj as $l) { $pdf->font(true, 8.5); $pdf->color($ink); $pdf->text($L + 4, $y + 2.6, $l); $y += 4; }
        $y += 4.5;
        $pdf->font(false, 7); $pdf->color($grey);
        foreach ($note as $l) { $pdf->text($L, $y, $l); $y += 3; }
        return $pdf->output();
    }

    /** Brief ist in der Post: Verlauf, Spalte und Nachfass-Erinnerung wie bei einer Mail */
    public static function markLetter(array $lead, string $kind, string $subject, string $body, array $u): void
    {
        $subject = trim($subject);
        $body = trim(str_replace("\r\n", "\n", $body));
        self::checkLetter($lead, $subject, $body);
        $to = implode(', ', self::address($lead));
        self::event((int)$lead['id'], 'letter', "Betreff: $subject\nPer Post an: $to\n\n$body", (int)$u['id']);
        Activity::log('lead', 'lead', (int)$lead['id'], ($kind === 'followup' ? 'Nachfass-Brief' : 'Brief') . ' an ' . $lead['company']);
        self::contacted($lead, $kind, 'letter', (int)$u['id']);
    }

    /** Abschnitt für die eigene Datenschutzerklärung (zum Einfügen im CMS) */
    public static function privacySection(): string
    {
        $m = (int)Settings::get('anonymize_months', '12');
        $d = self::demoDays();
        return "## Wenn ich Betriebe von mir aus anschreibe\n"
            . "Ich stelle meine Leistungen gelegentlich Betrieben aus der Region per Brief vor. Dafür verarbeite ich geschäftliche Kontaktdaten aus öffentlich zugänglichen Quellen (z. B. dem Impressum einer Website oder Branchenverzeichnissen): Firmenname, Ansprechpartner, Anschrift, Telefonnummer, E-Mail-Adresse und Website. "
            . "Außerdem sehe ich mir die öffentlich erreichbare Website an (u. a. Ladezeit, Verschlüsselung, Kontaktmöglichkeiten, Pflichtangaben), um einen passenden Vorschlag zu machen, und baue dazu gegebenenfalls eine Demo, die nicht in Suchmaschinen auffindbar ist.\n\n"
            . "Rechtsgrundlage ist mein berechtigtes Interesse an der Vorstellung meiner Leistungen (Art. 6 Abs. 1 lit. f DSGVO). Kommt kein Gespräch zustande, lösche ich die Daten spätestens nach $m Monaten, Demos spätestens nach $d Tagen ohne Rückmeldung.\n\n"
            . "Du kannst dieser Nutzung jederzeit widersprechen (Art. 21 Abs. 2 DSGVO): ein kurzer Anruf oder eine Mail genügt. Dann lösche ich deine Daten und speichere nur einen nicht lesbaren Prüfwert deiner E-Mail-Adresse bzw. Domain, damit du nicht erneut angeschrieben wirst.";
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
