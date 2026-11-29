<?php
declare(strict_types=1);

/**
 * Liest belegte Zeiten aus einem CalDAV-Kalender (iCloud: https://caldav.icloud.com, Apple-ID + App-spezifisches Passwort).
 * Es werden nur Beginn/Ende von Terminen ausgewertet – keine Titel, keine Inhalte werden gespeichert.
 */
final class CalDav
{
    public static string $lastError = '';

    public static function configured(): bool
    {
        return Settings::get('caldav_user', '') !== '' && Settings::get('caldav_pass', '') !== '';
    }

    /** Belegte Zeiten (gecacht, Standard 10 Minuten) als Liste [start, end] (Unix-Zeit) */
    public static function busy(bool $force = false): array
    {
        if (!self::configured()) return [];
        $cache = json_decode(Settings::get('caldav_busy', ''), true) ?: [];
        if (!$force && isset($cache['at']) && time() - (int)$cache['at'] < 600) return $cache['busy'] ?? [];
        try {
            $busy = self::fetchBusy(time() - 3600, time() + 70 * 86400);
            Settings::set('caldav_busy', json_encode(['at' => time(), 'busy' => $busy]));
            Settings::set('caldav_error', '');
            return $busy;
        } catch (Throwable $ex) {
            Settings::set('caldav_error', mb_substr($ex->getMessage(), 0, 300) . ' (' . date('d.m. H:i') . ')');
            return $cache['busy'] ?? [];
        }
    }

    public static function isBusy(int $start, int $end, ?array $busy = null): bool
    {
        foreach ($busy ?? self::busy() as [$s, $e]) if ($s < $end && $e > $start) return true;
        return false;
    }

    /** @return list<array{0:int,1:int}> */
    public static function fetchBusy(int $from, int $to): array
    {
        $base = rtrim(Settings::get('caldav_url', 'https://caldav.icloud.com'), '/') . '/';
        $user = Settings::get('caldav_user', '');
        $pass = Totp::open(Settings::get('caldav_pass', '')) ?? '';
        if ($user === '' || $pass === '') throw new RuntimeException('Kalender-Zugang fehlt.');
        $auth = [$user, $pass];

        // 1. Principal
        $x = self::request('PROPFIND', $base, $auth, '<?xml version="1.0"?><d:propfind xmlns:d="DAV:"><d:prop><d:current-user-principal/></d:prop></d:propfind>', 0);
        $principal = self::firstHref($x, 'current-user-principal') ?? throw new RuntimeException('Kalender: Anmeldung ok, aber kein Benutzerkonto gefunden.');
        $principal = self::abs($base, $principal);
        // 2. Kalender-Ordner
        $x = self::request('PROPFIND', $principal, $auth, '<?xml version="1.0"?><d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:prop><c:calendar-home-set/></d:prop></d:propfind>', 0);
        $home = self::abs($principal, self::firstHref($x, 'calendar-home-set') ?? throw new RuntimeException('Kalender: kein Kalenderordner gefunden.'));
        // 3. Kalender auflisten
        $x = self::request('PROPFIND', $home, $auth, '<?xml version="1.0"?><d:propfind xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:prop><d:resourcetype/><d:displayname/><c:supported-calendar-component-set/></d:prop></d:propfind>', 1);
        $only = array_filter(array_map('trim', explode(',', mb_strtolower(Settings::get('caldav_calendars', '')))));
        $cals = [];
        $names = [];
        foreach ($x->xpath('//d:response') ?: [] as $r) {
            $r->registerXPathNamespace('d', 'DAV:');
            $r->registerXPathNamespace('c', 'urn:ietf:params:xml:ns:caldav');
            if (!$r->xpath('.//d:resourcetype/c:calendar')) continue;
            $comps = array_map(fn($n) => (string)$n['name'], $r->xpath('.//c:supported-calendar-component-set/c:comp') ?: []);
            if ($comps && !in_array('VEVENT', $comps, true)) continue;
            $name = trim((string)($r->xpath('.//d:displayname')[0] ?? ''));
            $names[] = $name;
            if ($only && !in_array(mb_strtolower($name), $only, true)) continue;
            $cals[] = self::abs($home, trim((string)$r->xpath('./d:href')[0]));
        }
        Settings::set('caldav_names', implode(', ', array_filter($names)));
        // 4. Termine im Zeitraum (Serien vom Server aufgelöst)
        $range = '<c:time-range start="' . gmdate('Ymd\THis\Z', $from) . '" end="' . gmdate('Ymd\THis\Z', $to) . '"/>';
        $body = '<?xml version="1.0"?><c:calendar-query xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:prop><c:calendar-data><c:expand start="'
            . gmdate('Ymd\THis\Z', $from) . '" end="' . gmdate('Ymd\THis\Z', $to) . '"/></c:calendar-data></d:prop>'
            . '<c:filter><c:comp-filter name="VCALENDAR"><c:comp-filter name="VEVENT">' . $range . '</c:comp-filter></c:comp-filter></c:filter></c:calendar-query>';
        $busy = [];
        $allDay = Settings::get('caldav_allday', '0') === '1';
        foreach ($cals as $cal) {
            $x = self::request('REPORT', $cal, $auth, $body, 1);
            $x->registerXPathNamespace('c', 'urn:ietf:params:xml:ns:caldav');
            foreach ($x->xpath('//c:calendar-data') ?: [] as $data) {
                foreach (self::eventsFromIcs((string)$data, $allDay) as $ev) {
                    if ($ev[1] > $from && $ev[0] < $to) $busy[] = $ev;
                }
            }
        }
        usort($busy, fn($a, $b) => $a[0] <=> $b[0]);
        return $busy;
    }

    /** VEVENTs → [start, end]; abgesagte und „frei“ markierte Termine werden ignoriert */
    public static function eventsFromIcs(string $ics, bool $allDay = false): array
    {
        $ics = preg_replace("/\r?\n[ \t]/", '', str_replace("\r\n", "\n", $ics)) ?? ''; // Zeilenumbrüche entfalten
        $out = [];
        if (!preg_match_all('/BEGIN:VEVENT\n(.*?)END:VEVENT/s', $ics, $mm)) return [];
        foreach ($mm[1] as $ev) {
            if (preg_match('/^STATUS:CANCELLED/mi', $ev) || preg_match('/^TRANSP:TRANSPARENT/mi', $ev)) continue;
            $start = self::icsTime($ev, 'DTSTART');
            if (!$start) continue;
            [$s, $isDate] = $start;
            if ($isDate && !$allDay) continue;
            $end = self::icsTime($ev, 'DTEND');
            if ($end) $e = $end[0];
            elseif (preg_match('/^DURATION:(-)?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?/mi', $ev, $d)) {
                $e = $s + ((int)($d[2] ?? 0) * 7 * 86400) + ((int)($d[3] ?? 0) * 86400) + ((int)($d[4] ?? 0) * 3600) + ((int)($d[5] ?? 0) * 60) + (int)($d[6] ?? 0);
            } else $e = $isDate ? $s + 86400 : $s;
            if ($e > $s) $out[] = [$s, $e];
        }
        return $out;
    }

    /** @return array{0:int,1:bool}|null  [Unix-Zeit, ganztägig] */
    private static function icsTime(string $ev, string $prop): ?array
    {
        if (!preg_match('/^' . $prop . '((?:;[^:\n]*)?):([0-9TZ]+)\s*$/mi', $ev, $m)) return null;
        $params = strtoupper($m[1]);
        $v = $m[2];
        if (str_contains($params, 'VALUE=DATE') && !str_contains($params, 'DATE-TIME') || strlen($v) === 8) {
            $dt = DateTimeImmutable::createFromFormat('!Ymd', substr($v, 0, 8), new DateTimeZone(date_default_timezone_get()));
            return $dt ? [$dt->getTimestamp(), true] : null;
        }
        if (str_ends_with($v, 'Z')) {
            $dt = DateTimeImmutable::createFromFormat('Ymd\THis\Z', $v, new DateTimeZone('UTC'));
        } else {
            $tz = date_default_timezone_get();
            if (preg_match('/TZID=([^;:]+)/i', $m[1], $t)) {
                $cand = trim($t[1], '"');
                try { new DateTimeZone($cand); $tz = $cand; } catch (Throwable) { /* unbekannte Zone → lokale Zeit */ }
            }
            $dt = DateTimeImmutable::createFromFormat('Ymd\THis', $v, new DateTimeZone($tz));
        }
        return $dt ? [$dt->getTimestamp(), false] : null;
    }

    private static function abs(string $base, string $href): string
    {
        if (preg_match('#^https?://#', $href)) return $href;
        $p = parse_url($base);
        return $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . '/' . ltrim($href, '/');
    }

    private static function firstHref(SimpleXMLElement $x, string $prop): ?string
    {
        $x->registerXPathNamespace('c', 'urn:ietf:params:xml:ns:caldav');
        $n = $x->xpath('//*[local-name()="' . $prop . '"]/*[local-name()="href"]');
        return $n ? trim((string)$n[0]) : null;
    }

    private static function request(string $method, string $url, array $auth, string $body, int $depth): SimpleXMLElement
    {
        if (!preg_match('#^https://#', $url) && !(config('env') === 'development' && preg_match('#^http://(127\.0\.0\.1|localhost)[:/]#', $url))) {
            throw new RuntimeException('Kalender-Adresse muss mit https:// beginnen.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_USERPWD => $auth[0] . ':' . $auth[1], CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HTTPHEADER => ['Content-Type: application/xml; charset=utf-8', 'Depth: ' . $depth, 'User-Agent: ROOTELIO-Werkbank'],
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) throw new RuntimeException('Kalender nicht erreichbar: ' . $err);
        if ($code === 401 || $code === 403) throw new RuntimeException('Kalender: Anmeldung abgelehnt. Apple-ID und App-spezifisches Passwort prüfen.');
        if ($code !== 207 && $code !== 200) throw new RuntimeException("Kalender antwortet mit HTTP $code.");
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string((string)$res, SimpleXMLElement::class, LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if (!$x) throw new RuntimeException('Kalender: unerwartete Antwort.');
        $x->registerXPathNamespace('d', 'DAV:');
        return $x;
    }
}
