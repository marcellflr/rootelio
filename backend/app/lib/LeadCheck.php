<?php
declare(strict_types=1);

/**
 * Website-Check für die Akquise: ruft nur die öffentliche Seite eines Betriebs ab (ohne Fremddienste)
 * und macht daraus Befunde in Kundensprache – als Gesprächsstoff und für die Mail.
 * Befund: ['key','area' => tech|seo|lead|legal, 'level' => bad|warn|good, 'text', 'detail']
 */
final class LeadCheck
{
    public const AREAS = ['tech' => 'Technik', 'seo' => 'Google', 'lead' => 'Anfrage-Weg', 'legal' => 'Pflichtangaben & Datenschutz'];
    private const UA = 'Mozilla/5.0 (compatible; Website-Check)';
    private const MAX_HTML = 3_000_000;

    /** @return array{url:string, ok:bool, error:string, checked_at:string, stats:array, findings:list<array>} */
    public static function run(string $url, string $city = ''): array
    {
        $url = self::normalizeUrl($url);
        $res = ['url' => $url, 'ok' => false, 'error' => '', 'checked_at' => now(), 'stats' => [], 'findings' => []];
        if ($url === '') {
            $res['error'] = 'Bitte eine gültige Website-Adresse angeben.';
            return $res;
        }
        $page = self::fetch($url);
        $httpsInfo = null;
        if (!$page['ok'] && str_starts_with($url, 'https://') && $page['ssl_error']) {
            // Zertifikat ungültig: trotzdem ansehen, aber festhalten
            $httpsInfo = 'invalid';
            $page = self::fetch('http://' . substr($url, 8));
        }
        if (!$page['ok']) {
            $res['error'] = $page['error'] ?: 'Die Seite war nicht erreichbar.';
            $res['findings'][] = self::f('unreachable', 'tech', 'bad', 'Die Website war beim Test nicht erreichbar.', $res['error']);
            return $res;
        }
        if ($httpsInfo === null && str_starts_with($page['final_url'], 'http://')) {
            $probe = self::fetch('https://' . substr($page['final_url'], 7), true);
            $httpsInfo = $probe['ok'] ? 'available' : ($probe['ssl_error'] ? 'invalid' : 'none');
        }
        $extra = [
            'https'    => $httpsInfo ?? 'ok',
            'seconds'  => $page['seconds'],
            'html_kb'  => (int)round(strlen($page['body']) / 1024),
            'weight_kb' => self::weightKb($page['final_url'], $page['body']),
            'imprint'  => self::imprintText($page['final_url'], $page['body']),
        ];
        $res['ok'] = true;
        $res['url'] = $page['final_url'];
        $res['stats'] = ['Ladezeit' => number_format($page['seconds'], 1, ',', '') . ' s', 'Seitengröße' => self::kb($extra['weight_kb'] ?: $extra['html_kb'])];
        $res['findings'] = self::analyze($page['body'], $page['final_url'], $extra, $city);
        return $res;
    }

    /** Reine Auswertung (ohne Netz) – testbar. */
    public static function analyze(string $html, string $url, array $x, string $city = ''): array
    {
        $out = [];
        $lower = mb_strtolower($html);
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);
        $q = fn(string $path) => $xp->query($path) ?: new DOMNodeList();
        $attr = function (string $path, string $name) use ($q): string {
            $n = $q($path)->item(0);
            return $n instanceof DOMElement ? trim($n->getAttribute($name)) : '';
        };

        /* ── Technik ── */
        $https = $x['https'] ?? 'ok';
        if ($https === 'invalid') $out[] = self::f('ssl_invalid', 'tech', 'bad', 'Die Seite hat kein gültiges SSL-Zertifikat – Browser warnen Besucher mit „Nicht sicher“.');
        elseif ($https === 'none') $out[] = self::f('no_https', 'tech', 'bad', 'Die Seite ist nicht verschlüsselt (kein https) – Browser zeigen „Nicht sicher“ an.');
        elseif ($https === 'available') $out[] = self::f('no_https_redirect', 'tech', 'warn', 'Die Seite leitet nicht automatisch auf die verschlüsselte Adresse (https) um.');
        else $out[] = self::f('https_ok', 'tech', 'good', 'Die Seite ist verschlüsselt (https).');

        $sec = (float)($x['seconds'] ?? 0);
        if ($sec >= 4) $out[] = self::f('slow', 'tech', 'bad', 'Die Seite braucht lange zum Laden (im Test ' . number_format($sec, 1, ',', '') . ' Sekunden).');
        elseif ($sec >= 2) $out[] = self::f('slowish', 'tech', 'warn', 'Die Seite lädt eher langsam (im Test ' . number_format($sec, 1, ',', '') . ' Sekunden).');
        $kb = (int)($x['weight_kb'] ?? 0);
        if ($kb >= 3000) $out[] = self::f('heavy', 'tech', 'bad', 'Die Startseite ist mit rund ' . self::kb($kb) . ' sehr groß – auf dem Handy im Mobilfunk spürbar langsam.');
        elseif ($kb >= 1500) $out[] = self::f('heavyish', 'tech', 'warn', 'Die Startseite ist mit rund ' . self::kb($kb) . ' recht groß für das Handy.');

        $viewport = $attr('//meta[@name="viewport"]', 'content');
        if ($viewport === '') $out[] = self::f('no_viewport', 'tech', 'bad', 'Die Seite ist nicht für Handys eingerichtet – Besucher müssen zoomen und wischen.');
        else $out[] = self::f('viewport_ok', 'tech', 'good', 'Die Seite passt sich an Handy-Bildschirme an.');

        $gen = mb_strtolower($attr('//meta[@name="generator"]', 'content'));
        $system = match (true) {
            str_contains($gen, 'wordpress') || str_contains($lower, '/wp-content/') => 'WordPress',
            str_contains($lower, 'jimdo') => 'Jimdo',
            str_contains($lower, 'wixstatic.com') || str_contains($gen, 'wix') => 'Wix',
            str_contains($lower, 'squarespace') => 'Squarespace',
            str_contains($gen, 'joomla') => 'Joomla',
            str_contains($gen, 'typo3') => 'TYPO3',
            str_contains($lower, 'ionos') || str_contains($gen, 'mywebsite') => 'IONOS-Baukasten',
            str_contains($lower, 'webflow') => 'Webflow',
            default => '',
        };
        if ($system !== '') $out[] = self::f('system', 'tech', 'info', "Gebaut mit $system.");
        if (preg_match_all('/(?:©|&copy;|copyright)\s*(?:\d{4}\s*[-–]\s*)?(20\d{2})/iu', $html, $m)) {
            $year = max(array_map('intval', $m[1]));
            if ($year <= (int)date('Y') - 2) $out[] = self::f('old_year', 'tech', 'warn', "Im Fußbereich steht noch „© {$year}“ – das wirkt, als würde die Seite nicht mehr gepflegt.");
        }

        /* ── Google ── */
        $title = trim(preg_replace('/\s+/u', ' ', $q('//title')->item(0)?->textContent ?? '') ?? '');
        if ($title === '') $out[] = self::f('no_title', 'seo', 'bad', 'Die Seite hat keinen Seitentitel – Google muss raten, was es dort gibt.');
        else {
            $generic = preg_match('/^(start(seite)?|home|willkommen|index)\b/iu', $title) === 1;
            if ($generic) $out[] = self::f('title_generic', 'seo', 'bad', "Der Seitentitel lautet nur „" . mb_strimwidth($title, 0, 60, '…') . "“ – ohne Leistung und Ort.");
            elseif ($city !== '' && !str_contains(mb_strtolower($title), mb_strtolower($city))) $out[] = self::f('title_no_city', 'seo', 'warn', "Der Ort ($city) steht nicht im Seitentitel – bei Suchen wie „… {$city}“ hilft das deutlich.");
            elseif (mb_strlen($title) > 70) $out[] = self::f('title_long', 'seo', 'warn', 'Der Seitentitel ist so lang, dass Google ihn abschneidet.');
            else $out[] = self::f('title_ok', 'seo', 'good', 'Der Seitentitel ist sinnvoll gesetzt.');
        }
        $desc = $attr('//meta[@name="description"]', 'content');
        if ($desc === '') $out[] = self::f('no_desc', 'seo', 'warn', 'Es fehlt eine Beschreibung für die Google-Suchergebnisse – Google nimmt dann irgendeinen Text von der Seite.');
        $h1 = $q('//h1')->length;
        if ($h1 === 0) $out[] = self::f('no_h1', 'seo', 'warn', 'Die Seite hat keine Hauptüberschrift (H1) – ein wichtiges Signal für Google.');
        elseif ($h1 > 1) $out[] = self::f('many_h1', 'seo', 'warn', "Die Seite hat $h1 Hauptüberschriften statt einer.");
        $imgs = $q('//img');
        $noAlt = 0;
        foreach ($imgs as $img) if ($img instanceof DOMElement && trim($img->getAttribute('alt')) === '') $noAlt++;
        if ($noAlt >= 3) $out[] = self::f('img_alt', 'seo', 'warn', "$noAlt Bilder haben keine Beschreibung (Alt-Text) – Google und Screenreader wissen nicht, was darauf zu sehen ist.");
        $robots = mb_strtolower($attr('//meta[@name="robots"]', 'content'));
        if (str_contains($robots, 'noindex')) $out[] = self::f('noindex', 'seo', 'bad', 'Die Seite ist für Google gesperrt (noindex) – sie taucht in den Suchergebnissen nicht auf.');

        /* ── Anfrage-Weg ── */
        $hasForm = false;
        foreach ($q('//form') as $form) {
            $fx = new DOMXPath($doc);
            if (($fx->query('.//textarea', $form)?->length ?? 0) > 0 || ($fx->query('.//input[@type="email"]', $form)?->length ?? 0) > 0) { $hasForm = true; break; }
        }
        $tel = $q('//a[starts-with(translate(@href,"TEL","tel"),"tel:")]')->length > 0;
        $mailto = $q('//a[starts-with(translate(@href,"MAILTO","mailto"),"mailto:")]')->length > 0;
        $booking = (bool)preg_match('/calendly|etermin|termin\s*(online\s*)?buchen|online[- ]termin|doctolib|simplybook|timify|shore\.com/iu', $html);
        $contactLink = $q('//a[contains(translate(@href,"KONTAKT","kontakt"),"kontakt") or contains(translate(@href,"CONTACT","contact"),"contact")]')->length > 0;
        if ($hasForm) $out[] = self::f('form_ok', 'lead', 'good', 'Es gibt ein Kontaktformular.');
        elseif ($contactLink) $out[] = self::f('form_maybe', 'lead', 'warn', 'Auf der Startseite gibt es kein Anfrageformular – Kunden müssen erst die Kontaktseite suchen. (Bitte dort kurz nachsehen.)');
        else $out[] = self::f('no_form', 'lead', 'bad', 'Es gibt kein Anfrageformular – Kunden müssen anrufen oder selbst eine Mail formulieren.');
        if ($tel) $out[] = self::f('tel_ok', 'lead', 'good', 'Die Telefonnummer ist am Handy direkt antippbar.');
        else $out[] = self::f('no_tel', 'lead', 'warn', 'Die Telefonnummer ist am Handy nicht direkt antippbar.');
        if (!$mailto && !preg_match('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', strip_tags($html))) $out[] = self::f('no_mail', 'lead', 'warn', 'Auf der Startseite ist keine E-Mail-Adresse zu finden.');
        if ($booking) $out[] = self::f('booking_ok', 'lead', 'good', 'Termine lassen sich online buchen.');

        /* ── Pflichtangaben & Datenschutz (Beobachtungen, keine Rechtsberatung) ── */
        $impressum = $q('//a[contains(translate(@href,"IMPRESSUM","impressum"),"impressum") or contains(translate(normalize-space(.),"IMPRESSUM","impressum"),"impressum")]')->length > 0;
        $privacy = $q('//a[contains(translate(@href,"DATENSCHUTZ","datenschutz"),"datenschutz") or contains(translate(normalize-space(.),"DATENSCHUTZ","datenschutz"),"datenschutz") or contains(@href,"privacy")]')->length > 0;
        if (!$impressum) $out[] = self::f('no_imprint', 'legal', 'bad', 'Auf der Startseite ist kein Link zum Impressum zu finden.');
        if (!$privacy) $out[] = self::f('no_privacy', 'legal', 'bad', 'Auf der Startseite ist kein Link zur Datenschutzerklärung zu finden.');
        $imp = mb_strtolower((string)($x['imprint'] ?? ''));
        if ($imp !== '' && preg_match('/§\s*5\s*tmg|telemediengesetz/u', $imp)) $out[] = self::f('tmg', 'legal', 'warn', 'Das Impressum verweist noch auf das Telemediengesetz (TMG) – seit Mai 2024 gilt das Digitale-Dienste-Gesetz (DDG).');
        $google = [];
        if (str_contains($lower, 'fonts.googleapis.com') || str_contains($lower, 'fonts.gstatic.com')) $google[] = 'Google Fonts';
        if (preg_match('/googletagmanager\.com|google-analytics\.com|gtag\(/', $lower)) $google[] = 'Google Analytics/Tag Manager';
        if (str_contains($lower, 'maps.google') || str_contains($lower, 'google.com/maps/embed')) $google[] = 'Google Maps';
        if (preg_match('/youtube\.com\/embed|youtube-nocookie/', $lower)) $google[] = 'YouTube';
        if (str_contains($lower, 'connect.facebook.net')) $google[] = 'Facebook';
        $banner = (bool)preg_match('/cookiebot|borlabs|usercentrics|complianz|cookie-law-info|cookieyes|klaro|consentmanager|ccm19|real-cookie-banner|cookie-notice|onetrust|cmplz/', $lower);
        if ($google && !$banner) $out[] = self::f('third_party', 'legal', 'warn', 'Die Seite lädt ' . implode(', ', $google) . ' – ohne erkennbares Cookie-Banner. Dabei werden Besucherdaten an Google bzw. Dritte übertragen.');
        elseif ($google) $out[] = self::f('third_party_banner', 'legal', 'info', 'Die Seite nutzt ' . implode(', ', $google) . ' mit Cookie-Banner.');
        elseif (!$google) $out[] = self::f('no_third_party', 'legal', 'good', 'Keine Google-Dienste oder Tracker auf der Startseite gefunden.');
        return $out;
    }

    /** Befunde, die standardmäßig für die Mail vorgeschlagen werden (die wichtigsten Probleme, max. 4). */
    public static function suggested(array $findings): array
    {
        $rank = ['bad' => 0, 'warn' => 1];
        $areaRank = ['lead' => 0, 'tech' => 1, 'seo' => 2, 'legal' => 3];
        $p = array_values(array_filter($findings, fn($f) => isset($rank[$f['level']]) && $f['area'] !== 'legal' && !str_contains($f['text'], '(Bitte')));
        usort($p, fn($a, $b) => [$rank[$a['level']], $areaRank[$a['area']]] <=> [$rank[$b['level']], $areaRank[$b['area']]]);
        return array_map(fn($f) => $f['key'], array_slice($p, 0, 4));
    }

    public static function normalizeUrl(string $u): string
    {
        $u = trim($u);
        if ($u === '') return '';
        if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
        $p = parse_url($u);
        if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) return '';
        if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $p['host'])) return '';
        return strtolower($p['scheme']) . '://' . strtolower($p['host']) . ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
    }

    public static function domain(string $url): string
    {
        $h = strtolower((string)parse_url(self::normalizeUrl($url), PHP_URL_HOST));
        return preg_replace('/^www\./', '', $h) ?? '';
    }

    /** Nur öffentliche Adressen abrufen (kein Zugriff auf interne Netze). */
    public static function publicHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) $ips = [$host];
        else {
            if (getenv('WERKBANK_CHECK_ALLOW_PROXY_DNS')) return true; // Testumgebung ohne eigene Namensauflösung
            $ips = @gethostbynamel($host) ?: [];
        }
        if (!$ips) return false;
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
        }
        return true;
    }

    /** @return array{ok:bool, error:string, ssl_error:bool, final_url:string, body:string, seconds:float, status:int, cert_expires:?int} */
    public static function fetch(string $url, bool $headOnly = false, bool $cert = false): array
    {
        $r = ['ok' => false, 'error' => '', 'ssl_error' => false, 'final_url' => $url, 'body' => '', 'seconds' => 0.0, 'status' => 0, 'cert_expires' => null];
        if (!function_exists('curl_init')) { $r['error'] = 'cURL fehlt auf dem Server.'; return $r; }
        $start = microtime(true);
        for ($hop = 0; $hop < 6; $hop++) {
            $host = (string)parse_url($url, PHP_URL_HOST);
            if ($host === '' || !self::publicHost($host)) { $r['error'] = 'Die Adresse wurde nicht gefunden.'; return $r; }
            $ch = curl_init($url);
            $body = '';
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false, CURLOPT_HEADER => false, CURLOPT_NOBODY => $headOnly, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 15, CURLOPT_USERAGENT => self::UA, CURLOPT_ENCODING => '',
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: de-DE,de;q=0.9'],
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
                    $body .= $chunk;
                    return strlen($body) > self::MAX_HTML ? 0 : strlen($chunk);
                },
            ]);
            if (defined('CURLOPT_PROTOCOLS')) curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            if ($cert && str_starts_with($url, 'https://')) curl_setopt($ch, CURLOPT_CERTINFO, true);
            curl_exec($ch);
            $errno = curl_errno($ch);
            if ($cert && !$errno && str_starts_with($url, 'https://')) {
                $info = curl_getinfo($ch, CURLINFO_CERTINFO);
                $exp = is_array($info) && isset($info[0]['Expire date']) ? strtotime((string)$info[0]['Expire date']) : false;
                if ($exp) $r['cert_expires'] = $exp;
            }
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $loc = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            curl_close($ch);
            if ($errno && !($errno === CURLE_WRITE_ERROR && $body !== '')) {
                $r['ssl_error'] = in_array($errno, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true);
                $r['error'] = $r['ssl_error'] ? 'Das SSL-Zertifikat ist ungültig.' : ($errno === CURLE_OPERATION_TIMEDOUT ? 'Die Seite hat nicht rechtzeitig geantwortet.' : 'Die Seite war nicht erreichbar.');
                return $r;
            }
            if ($status >= 300 && $status < 400 && $loc !== '') { $url = $loc; continue; }
            $r['status'] = $status;
            $r['final_url'] = $url;
            $r['seconds'] = round(microtime(true) - $start, 2);
            $r['body'] = $body;
            $r['ok'] = $status >= 200 && $status < 400;
            if (!$r['ok']) $r['error'] = "Die Seite antwortet mit Fehler $status.";
            return $r;
        }
        $r['error'] = 'Zu viele Weiterleitungen.';
        return $r;
    }

    /** Ungefähres Gewicht der Startseite: HTML + Bilder, Skripte und Stylesheets (per HEAD, max. 40 Dateien). */
    private static function weightKb(string $base, string $html): int
    {
        if (!function_exists('curl_multi_init')) return 0;
        preg_match_all('/<(?:img|script|source)\b[^>]*\bsrc=["\']([^"\']+)["\']|<link\b[^>]*rel=["\']stylesheet["\'][^>]*href=["\']([^"\']+)["\']|<link\b[^>]*href=["\']([^"\']+)["\'][^>]*rel=["\']stylesheet["\']/i', $html, $m, PREG_SET_ORDER);
        $urls = [];
        foreach ($m as $x) {
            $u = self::absolute($base, html_entity_decode($x[1] ?: ($x[2] ?? '') ?: ($x[3] ?? '')));
            if ($u !== '') $urls[$u] = true;
            if (count($urls) >= 40) break;
        }
        $mh = curl_multi_init();
        $handles = [];
        foreach (array_keys($urls) as $u) {
            $host = (string)parse_url($u, PHP_URL_HOST);
            if (!self::publicHost($host)) continue;
            $ch = curl_init($u);
            curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 5,
                CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_USERAGENT => self::UA, CURLOPT_HTTPHEADER => ['Accept-Encoding: gzip, br']]);
            if (defined('CURLOPT_PROTOCOLS')) curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_multi_add_handle($mh, $ch);
            $handles[] = $ch;
        }
        $deadline = microtime(true) + 8;
        do {
            $st = curl_multi_exec($mh, $running);
            if ($running) curl_multi_select($mh, 0.5);
        } while ($running && $st === CURLM_OK && microtime(true) < $deadline);
        $bytes = strlen($html);
        foreach ($handles as $ch) {
            $len = (float)curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
            if ($len > 0) $bytes += (int)$len;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return (int)round($bytes / 1024);
    }

    private static function imprintText(string $base, string $html): string
    {
        if (!preg_match('/<a\b[^>]*href=["\']([^"\']*impressum[^"\']*)["\']/i', $html, $m)) return '';
        $u = self::absolute($base, html_entity_decode($m[1]));
        if ($u === '') return '';
        $p = self::fetch($u);
        return $p['ok'] ? mb_substr(strip_tags($p['body']), 0, 200_000) : '';
    }

    private static function absolute(string $base, string $u): string
    {
        $u = trim($u);
        if ($u === '' || str_starts_with($u, 'data:') || str_starts_with($u, 'javascript:') || str_starts_with($u, '#') || str_starts_with($u, 'mailto:')) return '';
        if (str_starts_with($u, '//')) return 'https:' . $u;
        if (preg_match('#^https?://#i', $u)) return $u;
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '');
        if (str_starts_with($u, '/')) return $origin . $u;
        $dir = preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/');
        return $origin . $dir . $u;
    }

    private static function f(string $key, string $area, string $level, string $text, string $detail = ''): array
    {
        return ['key' => $key, 'area' => $area, 'level' => $level, 'text' => $text, 'detail' => $detail];
    }

    private static function kb(int $kb): string
    {
        return $kb >= 1024 ? number_format($kb / 1024, 1, ',', '.') . ' MB' : $kb . ' KB';
    }
}
