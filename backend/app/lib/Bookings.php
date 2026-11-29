<?php
declare(strict_types=1);

/**
 * Terminbuchung fürs Erstgespräch: Marcel pflegt freie Slots, Kunden buchen auf rootelio.de/termin.
 * Optional werden belegte Zeiten aus iCloud (CalDAV) ausgeblendet. Jede Buchung wird zum Ticket.
 */
final class Bookings
{
    public const FORMS = Meetings::FORMS;
    public const DAYS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
    public const DAYS_LONG = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];

    public static function enabled(): bool
    {
        return Settings::get('booking_enabled', '0') === '1';
    }

    public static function duration(): int
    {
        return max(15, min(120, (int)Settings::get('booking_minutes', '30')));
    }

    public static function forms(): array
    {
        $on = array_filter(explode(',', Settings::get('booking_forms', 'phone,video,onsite')));
        return array_intersect_key(self::FORMS, array_flip($on)) ?: ['phone' => 'Telefon'];
    }

    public static function label(string $dt, bool $long = false): string
    {
        $ts = strtotime($dt);
        return ($long ? self::DAYS_LONG[(int)date('w', $ts)] . ', ' . date('d.m.Y', $ts) : self::DAYS[(int)date('w', $ts)] . ', ' . date('d.m.', $ts)) . ' um ' . date('H:i', $ts) . ' Uhr';
    }

    /* ───────── Slots pflegen ───────── */

    /** Legt Slots an: Datum, Uhrzeiten („18:00, 18:30“), optional wöchentlich wiederholen */
    public static function addSlots(string $date, string $times, int $weeks = 1): int
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new RuntimeException('Bitte ein Datum wählen.');
        preg_match_all('/\b([01]?\d|2[0-3])[:.]([0-5]\d)\b/', $times, $mm, PREG_SET_ORDER);
        if (!$mm) throw new RuntimeException('Bitte Uhrzeiten angeben, z. B. „18:00, 18:30“.');
        $n = 0;
        for ($w = 0; $w < max(1, min(26, $weeks)); $w++) {
            $day = date('Y-m-d', strtotime("$date +$w weeks"));
            foreach ($mm as $m) {
                $start = sprintf('%s %02d:%02d:00', $day, $m[1], $m[2]);
                if (strtotime($start) < time()) continue;
                if (Db::value("SELECT COUNT(*) FROM booking_slots WHERE starts_at = ? AND status <> 'deleted'", [$start])) continue;
                Db::insert('booking_slots', ['starts_at' => $start, 'minutes' => self::duration(), 'status' => 'free', 'created_at' => now()]);
                $n++;
            }
        }
        return $n;
    }

    /** Slots für die Verwaltung (inkl. Buchung und iCloud-Belegung) */
    public static function upcoming(int $days = 60): array
    {
        $rows = Db::all("SELECT s.*, b.id AS b_id, b.name AS b_name, b.company AS b_company, b.form AS b_form, b.ticket_id AS b_ticket, b.token AS b_token
            FROM booking_slots s LEFT JOIN bookings b ON b.id = s.booking_id
            WHERE s.status <> 'deleted' AND s.starts_at >= ? AND s.starts_at <= ? ORDER BY s.starts_at", [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59', strtotime("+$days days"))]);
        $busy = CalDav::busy();
        foreach ($rows as &$r) {
            $s = strtotime($r['starts_at']);
            $r['private_busy'] = $r['status'] === 'free' && CalDav::isBusy($s, $s + (int)$r['minutes'] * 60, $busy);
            $r['past'] = $s < time();
        }
        return $rows;
    }

    /** Öffentlich buchbare Slots */
    public static function available(): array
    {
        if (!self::enabled()) return [];
        $lead = max(0, (int)Settings::get('booking_lead_hours', '24'));
        $weeks = max(1, (int)Settings::get('booking_weeks', '4'));
        $rows = Db::all("SELECT id, starts_at, minutes FROM booking_slots WHERE status = 'free' AND starts_at >= ? AND starts_at <= ? ORDER BY starts_at",
            [date('Y-m-d H:i:s', time() + $lead * 3600), date('Y-m-d 23:59:59', strtotime("+$weeks weeks"))]);
        $busy = CalDav::busy();
        $out = [];
        foreach ($rows as $r) {
            $s = strtotime($r['starts_at']);
            if (CalDav::isBusy($s, $s + (int)$r['minutes'] * 60, $busy)) continue;
            $out[] = ['id' => (int)$r['id'], 'date' => date('Y-m-d', $s), 'time' => date('H:i', $s),
                'day' => self::DAYS_LONG[(int)date('w', $s)] . ', ' . date('d.m.', $s), 'label' => self::label($r['starts_at'], true)];
        }
        return $out;
    }

    /* ───────── Buchen ───────── */

    /** @return array Buchung */
    public static function book(array $in): array
    {
        $s = fn($k, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in[$k] ?? '')) ?? ''), 0, $max);
        $d = ['name' => $s('name', 150), 'company' => $s('company', 150), 'email' => mb_strtolower($s('email', 190)), 'phone' => $s('phone', 60),
            'form' => (string)($in['form'] ?? ''), 'address' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['address'] ?? ''))), 0, 300),
            'message' => mb_substr(trim(str_replace("\r\n", "\n", (string)($in['message'] ?? ''))), 0, 3000)];
        $errors = [];
        if ($d['name'] === '') $errors['name'] = 'Wie darf ich dich ansprechen?';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Bitte gib eine gültige E-Mail-Adresse an.';
        if (!isset(self::forms()[$d['form']])) $errors['form'] = 'Bitte wähle, wie wir sprechen.';
        if ($d['form'] === 'phone' && !preg_match('/^[+0-9][0-9 ()\/.-]{4,}$/', $d['phone'])) $errors['phone'] = 'Für ein Telefongespräch brauche ich deine Nummer.';
        if ($d['form'] === 'onsite' && mb_strlen($d['address']) < 8) $errors['address'] = 'Wohin soll ich kommen? Bitte Straße und Ort angeben.';
        if ($errors) throw new BookingError($errors);

        $slot = Db::one("SELECT * FROM booking_slots WHERE id = ?", [(int)($in['slot'] ?? 0)]);
        $ok = $slot && $slot['status'] === 'free' && in_array((int)$slot['id'], array_column(self::available(), 'id'), true);
        if (!$ok) throw new BookingError(['slot' => 'Dieser Termin ist leider gerade vergeben worden. Bitte wähle einen anderen.']);
        // gegen Doppelbuchung: nur wenn der Slot in diesem Moment noch frei ist
        $claimed = Db::run("UPDATE booking_slots SET status = 'booked' WHERE id = ? AND status = 'free'", [$slot['id']])->rowCount();
        if ($claimed !== 1) throw new BookingError(['slot' => 'Dieser Termin ist leider gerade vergeben worden. Bitte wähle einen anderen.']);

        $token = bin2hex(random_bytes(16));
        $bid = Db::insert('bookings', $d + ['slot_id' => (int)$slot['id'], 'token' => $token, 'status' => 'booked', 'starts_at' => $slot['starts_at'],
            'minutes' => (int)$slot['minutes'], 'video_url' => $d['form'] === 'video' ? self::videoRoom('booking' . $token) : '', 'created_at' => now()]);
        Db::update('booking_slots', ['booking_id' => $bid], (int)$slot['id']);
        $b = self::find($bid);

        // Ticket: offenes Ticket derselben Adresse weiterführen, sonst neu
        $when = self::label($b['starts_at']);
        $t = Db::one("SELECT * FROM tickets WHERE email = ? AND status IN ('new','open','meeting','offer') ORDER BY id DESC LIMIT 1", [$d['email']]);
        if (!$t) {
            $t = Tickets::create(['account' => MailAccounts::intakeKey(), 'source' => 'form', 'subject' => 'Erstgespräch ' . $when,
                'topic' => 'Termin', 'name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'], 'company' => $d['company']]);
        }
        $tid = (int)$t['id'];
        Db::update('bookings', ['ticket_id' => $tid], $bid);
        Db::update('tickets', ['status' => 'meeting', 'unread' => 1, 'phone' => $d['phone'] ?: $t['phone'], 'company' => $d['company'] ?: $t['company'], 'updated_at' => now()], $tid);
        $info = "Erstgespräch gebucht: $when (" . self::FORMS[$d['form']] . ')'
            . ($d['form'] === 'phone' ? "\nTelefon: {$d['phone']}" : '') . ($d['form'] === 'video' ? "\nVideo-Raum: " . self::jitsi($b) : '')
            . ($d['form'] === 'onsite' ? "\nAdresse: " . str_replace("\n", ', ', $d['address']) : '');
        if ($d['message'] !== '') {
            Tickets::addMessage($tid, ['account' => $t['account'], 'direction' => 'in', 'from_name' => $d['name'], 'from_email' => $d['email'],
                'subject' => 'Terminbuchung: ' . $when, 'body' => $d['message'], 'message_id' => '<local-booking-' . $token . '>']);
        }
        Tickets::event($tid, 'system', $info);
        Activity::log('booking', 'ticket', $tid, 'Termin gebucht: ' . $when, null);
        $b = self::find($bid);
        self::mailCustomer($b, 'confirm');
        self::mailOwner($b, 'Neuer Termin: ' . $d['name'] . ' – ' . $when, "{$d['name']}" . ($d['company'] ? " ({$d['company']})" : '') . " hat ein Erstgespräch gebucht.\n\n$info"
            . ($d['message'] !== '' ? "\n\nNachricht:\n{$d['message']}" : '') . "\n\n" . abs_url('tickets/' . $tid));
        return $b;
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM bookings WHERE id = ?', [$id]);
    }

    public static function byToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
        return Db::one('SELECT * FROM bookings WHERE token = ?', [$token]);
    }

    public static function forTicket(int $ticketId): ?array
    {
        return Db::one("SELECT * FROM bookings WHERE ticket_id = ? AND status = 'booked' ORDER BY starts_at DESC LIMIT 1", [$ticketId]);
    }

    /** Vorgefertigte Video-Anbieter (Jitsi-Server) – frei erweiterbar über „eigene Adresse“ */
    public const VIDEO = [
        'https://meet.ffmuc.net' => ['Freifunk München (meet.ffmuc.net)', 'Server in Deutschland, ehrenamtlich betrieben, keine Anmeldung nötig.'],
        'https://meet.jit.si' => ['Jitsi Meet (meet.jit.si)', 'Betrieben von 8x8, Inc. (USA). Du als Gastgeber musst dich mit Google, GitHub oder Facebook anmelden.'],
    ];

    public static function videoBase(): string
    {
        $b = rtrim(Settings::get('video_base', 'https://meet.jit.si'), '/');
        return preg_match('#^https://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9._/-]*)?$#i', $b) ? $b : 'https://meet.jit.si';
    }

    /** Raum-Link aus dem eingestellten Anbieter und einem geheimen, nicht erratbaren Namen */
    public static function videoRoom(string $seed): string
    {
        return self::videoBase() . '/rootelio-' . substr(hash_hmac('sha256', $seed, (string)config('app_secret')), 0, 14);
    }

    /** Video-Link einer Buchung – bleibt gleich, auch wenn später der Anbieter gewechselt wird */
    public static function jitsi(array $b): string
    {
        return ($b['video_url'] ?? '') !== '' ? (string)$b['video_url'] : self::videoRoom('booking' . $b['token']);
    }

    public static function cancelUrl(array $b): string
    {
        return SiteRenderer::siteUrl() . '/termin?absagen=' . $b['token'];
    }

    /** Absage durch Kunde (über Link) oder durch Marcel */
    public static function cancel(array $b, string $by, string $reason = ''): void
    {
        if ($b['status'] !== 'booked') throw new RuntimeException('Dieser Termin ist bereits abgesagt.');
        if (strtotime($b['starts_at']) < time()) throw new RuntimeException('Dieser Termin liegt in der Vergangenheit.');
        Db::update('bookings', ['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $by, 'cancel_reason' => mb_substr($reason, 0, 1000)], (int)$b['id']);
        // Slot wieder freigeben (Kundenabsage) bzw. sperren (Absage durch mich – sonst bucht gleich der Nächste)
        Db::run("UPDATE booking_slots SET status = ?, booking_id = NULL WHERE id = ?", [$by === 'customer' ? 'free' : 'deleted', $b['slot_id']]);
        $when = self::label($b['starts_at']);
        if ($b['ticket_id']) {
            Tickets::event((int)$b['ticket_id'], 'system', "Termin $when abgesagt (" . ($by === 'customer' ? 'vom Kunden' : 'von uns') . ')' . ($reason !== '' ? ": $reason" : ''));
            $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$b['ticket_id']]);
            if ($t && $t['status'] === 'meeting') Db::update('tickets', ['status' => 'open', 'unread' => 1, 'updated_at' => now()], (int)$t['id']);
        }
        Activity::log('booking', 'ticket', $b['ticket_id'] ? (int)$b['ticket_id'] : null, "Termin $when abgesagt", null);
        $b = self::find((int)$b['id']);
        self::mailCustomer($b, 'cancel', $reason);
        if ($by === 'customer') self::mailOwner($b, "Termin abgesagt: {$b['name']} – $when", "{$b['name']} hat den Termin $when abgesagt." . ($reason !== '' ? "\n\nGrund: $reason" : '') . "\n\nDer Slot ist wieder frei.\n\n" . abs_url('tickets/' . $b['ticket_id']));
    }

    /* ───────── Mails & Kalender ───────── */

    public static function ics(array $b, string $method = 'PUBLISH', bool $forOwner = false): string
    {
        $co = Docs::company();
        $start = strtotime($b['starts_at']);
        $end = $start + (int)$b['minutes'] * 60;
        $where = match ($b['form']) { 'video' => self::jitsi($b), 'onsite' => str_replace("\n", ', ', (string)$b['address']), default => $forOwner ? 'Anruf: ' . $b['phone'] : 'Telefon – ich rufe dich an' };
        $summary = $forOwner ? 'Erstgespräch: ' . $b['name'] . ($b['company'] ? ' (' . $b['company'] . ')' : '') : 'Erstgespräch mit ' . ($co['company_owner'] ?: 'ROOTELIO');
        $desc = $forOwner ? self::FORMS[$b['form']] . ($b['phone'] ? ' · ' . $b['phone'] : '') . ($b['ticket_id'] ? "\n" . abs_url('tickets/' . $b['ticket_id']) : '')
            : self::FORMS[$b['form']] . ($b['form'] === 'video' ? "\nVideo-Raum: " . self::jitsi($b) : '') . "\nAbsagen: " . self::cancelUrl($b);
        $esc = fn(string $s) => str_replace(["\\", "\n", ',', ';'], ["\\\\", '\\n', '\\,', '\\;'], $s);
        $fold = fn(string $l) => rtrim(chunk_split($l, 73, "\r\n "), "\r\n ");
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ROOTELIO//Werkbank//DE', 'CALSCALE:GREGORIAN', 'METHOD:' . $method,
            'BEGIN:VEVENT', 'UID:' . $b['token'] . '@rootelio.de', 'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'DTSTART:' . gmdate('Ymd\THis\Z', $start), 'DTEND:' . gmdate('Ymd\THis\Z', $end),
            'SUMMARY:' . $esc($summary), 'LOCATION:' . $esc($where), 'DESCRIPTION:' . $esc($desc),
            'STATUS:' . ($b['status'] === 'cancelled' ? 'CANCELLED' : 'CONFIRMED'), 'SEQUENCE:' . ($b['status'] === 'cancelled' ? 1 : 0),
            'BEGIN:VALARM', 'TRIGGER:-PT30M', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc($summary), 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR'];
        return implode("\r\n", array_map($fold, $lines)) . "\r\n";
    }

    /** Abonnierbarer Kalender mit allen gebuchten Terminen (für iPhone/Mac) */
    public static function feed(): string
    {
        $events = [];
        foreach (Db::all("SELECT * FROM bookings WHERE starts_at >= ? ORDER BY starts_at", [date('Y-m-d', strtotime('-30 days'))]) as $b) {
            $one = self::ics($b, 'PUBLISH', true);
            if (preg_match('/BEGIN:VEVENT.*END:VEVENT/s', $one, $m)) $events[] = $m[0];
        }
        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//ROOTELIO//Werkbank//DE\r\nX-WR-CALNAME:ROOTELIO Erstgespräche\r\nX-PUBLISHED-TTL:PT15M\r\nREFRESH-INTERVAL;VALUE=DURATION:PT15M\r\n"
            . implode("\r\n", $events) . ($events ? "\r\n" : '') . "END:VCALENDAR\r\n";
    }

    public static function feedToken(): string
    {
        $t = Settings::get('booking_feed_token', '');
        if (strlen($t) < 32) { $t = bin2hex(random_bytes(20)); Settings::set('booking_feed_token', $t); }
        return $t;
    }

    public static function mailCustomer(array $b, string $kind, string $reason = ''): void
    {
        $co = Docs::company();
        $me = $co['company_owner'] ?: 'ROOTELIO';
        $first = trim(explode(' ', $b['name'])[0] ?? '') ?: 'zusammen';
        $when = self::label($b['starts_at'], true);
        $how = match ($b['form']) {
            'video' => "Wir sprechen per Video. Klick zum Termin einfach auf diesen Link – du brauchst kein Konto und nichts zu installieren:\n" . self::jitsi($b),
            'onsite' => "Ich komme zu dir: " . str_replace("\n", ', ', (string)$b['address']),
            default => "Ich rufe dich unter {$b['phone']} an.",
        };
        if ($kind === 'confirm') {
            $subject = "Dein Erstgespräch am " . date('d.m.', strtotime($b['starts_at'])) . ' um ' . date('H:i', strtotime($b['starts_at'])) . ' Uhr';
            $body = "Hallo $first,\n\ndanke für deine Buchung! Hier die Eckdaten:\n\n$when ({$b['minutes']} Minuten)\n$how\n\n"
                . "Vorbereiten musst du nichts. Wenn du magst, überleg dir vorher kurz, welcher Ablauf dich im Alltag am meisten Zeit kostet.\n\n"
                . "Den Termin findest du auch im Anhang für deinen Kalender.\nFalls etwas dazwischenkommt, sag ihn einfach hier ab:\n" . self::cancelUrl($b) . "\n\nBis bald!\n$me";
        } elseif ($kind === 'reminder') {
            $subject = 'Erinnerung: unser Erstgespräch morgen um ' . date('H:i', strtotime($b['starts_at'])) . ' Uhr';
            $body = "Hallo $first,\n\nkurze Erinnerung an unser Gespräch:\n\n$when\n$how\n\nFalls es doch nicht passt: " . self::cancelUrl($b) . "\n\nIch freu mich!\n$me";
        } else {
            $subject = 'Termin abgesagt: ' . self::label($b['starts_at']);
            $body = "Hallo $first,\n\n" . ($b['cancelled_by'] === 'customer' ? "dein Termin am $when ist abgesagt – danke für die Rückmeldung." : "leider muss ich unseren Termin am $when absagen." . ($reason !== '' ? "\n\n$reason" : ''))
                . "\n\nEinen neuen Termin kannst du jederzeit hier buchen:\n" . SiteRenderer::siteUrl() . "/termin\n\nViele Grüße\n$me";
        }
        $ok = Mailer::send(MailAccounts::intakeKey(), $b['email'], $subject, $body, ['attachments' => [['name' => 'termin.ics', 'type' => 'text/calendar',
            'data' => self::ics($b, $b['status'] === 'cancelled' ? 'CANCEL' : 'PUBLISH')]], 'save_sent' => true]);
        if (!$ok) error_log('[Termin] Mail an Kunde fehlgeschlagen: ' . Mailer::$lastError);
        if ($b['ticket_id'] && $ok) {
            $acc = MailAccounts::get(MailAccounts::intakeKey());
            Tickets::addMessage((int)$b['ticket_id'], ['account' => MailAccounts::intakeKey(), 'direction' => 'out', 'user_id' => null, 'from_name' => $acc['name'] ?? '',
                'from_email' => $acc['address'] ?? '', 'to_emails' => $b['email'], 'subject' => $subject, 'body' => $body . "\n\n[Anhang: termin.ics]", 'message_id' => Mailer::$lastMessageId]);
        }
    }

    private static function mailOwner(array $b, string $subject, string $text): void
    {
        $to = array_values(array_filter(array_column(Db::all("SELECT email FROM users WHERE role = 'owner' AND active = 1"), 'email'), fn($a) => !MailAccounts::isOwn($a)));
        if (!$to) $to = [MailAccounts::get(MailAccounts::intakeKey())['address'] ?? ''];
        Mailer::send(MailAccounts::systemKey(), $to, $subject, $text, ['save_sent' => false, 'auto' => true, 'from_name' => 'ROOTELIO Werkbank',
            'attachments' => [['name' => 'termin.ics', 'type' => 'text/calendar', 'data' => self::ics($b, $b['status'] === 'cancelled' ? 'CANCEL' : 'PUBLISH', true)]]]);
    }

    /** Cron: Erinnerung ca. 24 Stunden vorher */
    public static function runReminders(): int
    {
        if (Settings::get('booking_reminders', '1') !== '1') return 0;
        $n = 0;
        foreach (Db::all("SELECT * FROM bookings WHERE status = 'booked' AND reminded_at IS NULL AND starts_at > ? AND starts_at <= ? AND created_at <= ?",
            [date('Y-m-d H:i:s', time() + 2 * 3600), date('Y-m-d H:i:s', time() + 26 * 3600), date('Y-m-d H:i:s', time() - 6 * 3600)]) as $b) {
            Db::update('bookings', ['reminded_at' => now()], (int)$b['id']);
            self::mailCustomer($b, 'reminder');
            $n++;
        }
        return $n;
    }
}

/** Eingabefehler mit Feldbezug (für das Formular auf der Website) */
final class BookingError extends RuntimeException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
