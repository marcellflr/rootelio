<?php
declare(strict_types=1);

/**
 * Demo-Generator: baut aus einem Lead und einer Branchen-Vorlage eine Pitch-Demo
 * (Konzept, Website-Entwurf, Kundenansicht, Büro) und legt sie unter rootelio.de/demo/<name>/ ab.
 */
final class DemoKit
{
    public const IMAGES = [
        'logo' => ['Logo', 400],
        'hero' => ['Titelbild der Website', 1600],
        'owner' => ['Foto Inhaber/in', 800],
        'today' => ['Screenshot der heutigen Seite (Handy)', 900],
    ];
    private const MARKER = '.rootelio-demo';
    private const ICONS = [
        'alert' => '<path d="M2.5 11 12 4l9.5 7"/><path d="M12 9v5M12 17.5h.01"/>',
        'roof' => '<path d="M2.5 12 12 4.5l9.5 7.5"/><path d="M5 10.5V20h14v-9.5M10 20v-5h4v5"/>',
        'gutter' => '<path d="M3 6h14a2 2 0 0 1 2 2v12"/><path d="M3 6v3h13v11"/>',
        'facade' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M4 9h16M4 15h16M10 3v6M14 9v6M10 15v6"/>',
        'tool' => '<path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L3.5 17.5l3 3 5.7-5.7a4 4 0 0 0 5.3-5.3l-2.6 2.6-2.5-.5-.5-2.5z"/>',
        'scaffold' => '<path d="M5 3v18M19 3v18M5 8h14M5 14h14M5 8l14 6"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'flame' => '<path d="M12 3c1 4 5 5.5 5 10a5 5 0 0 1-10 0c0-2.5 1.5-4 2.5-5 .5 2 1.5 3 2.5 3 0-3-1-5 0-8z"/>',
        'energy' => '<path d="M2.5 12 12 4.5l9.5 7.5"/><path d="M5 10.5V20h14v-9.5"/><path d="m12.5 11-2.5 4h4l-2.5 4"/>',
        'chat' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'home' => '<path d="M2.5 12 12 4.5l9.5 7.5"/><path d="M5 10.5V20h14v-9.5"/>',
        'ruler' => '<path d="M3 17 17 3l4 4L7 21z"/><path d="m7 13 2 2M10 10l2 2M13 7l2 2"/>',
    ];
    private const HANDWERK_ICONS = ['tool', 'home', 'calendar', 'chat', 'ruler', 'facade'];

    private static ?array $presets = null;

    public static function presets(): array
    {
        return self::$presets ??= require APP_ROOT . '/demokit/presets.php';
    }

    public static function labels(): array
    {
        return array_map(fn($p) => $p['label'], self::presets());
    }

    /** Vorlage aus dem Gewerk des Leads raten */
    public static function guessPreset(string $trade): string
    {
        $t = mb_strtolower($trade);
        if (preg_match('/schornstein|kamin|energieberat/u', $t)) return 'schornstein';
        if (preg_match('/dach|spengler|klempner/u', $t)) return 'dach';
        if (preg_match('/gerüst|geruest/u', $t)) return 'geruest';
        return 'handwerk';
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM demos WHERE id = ?', [$id]);
    }

    public static function forLead(int $leadId): ?array
    {
        return Db::one('SELECT * FROM demos WHERE lead_id = ? ORDER BY id DESC LIMIT 1', [$leadId]);
    }

    public static function data(array $demo): array
    {
        return json_decode((string)$demo['data'], true) ?: [];
    }

    /* ─────────── Vorbelegung aus Lead + Vorlage ─────────── */

    public static function defaults(string $preset, array $lead, array $user): array
    {
        $p = self::presets()[$preset] ?? self::presets()['handwerk'];
        $check = Leads::check($lead);
        $findings = $check['findings'] ?? [];
        $selected = array_filter(explode(',', (string)$lead['findings_selected']));
        if (!$selected) $selected = array_column(LeadCheck::suggested($findings), 'key');
        $bad = array_values(array_filter($findings, fn($f) => $f['level'] !== 'good' && $f['level'] !== 'info'));
        $bad = array_merge(array_filter($bad, fn($f) => in_array($f['key'], $selected, true)), array_filter($bad, fn($f) => !in_array($f['key'], $selected, true)));
        $good = array_values(array_filter($findings, fn($f) => $f['level'] === 'good'));
        $owner = trim((string)$lead['contact_name']);
        return [
            'preset' => $preset,
            'company' => (string)$lead['company'],
            'tagline' => (string)($lead['trade'] ?: $p['trade']),
            'city' => (string)$lead['city'],
            'phone' => (string)$lead['phone'],
            'email' => (string)$lead['email'],
            'address' => '',
            'owner' => $owner,
            'signoff' => ($owner !== '' ? $owner . "\n" : 'Ihr Team von ') . $lead['company'],
            'colors' => $p['colors'],
            'type_lines' => $p['type_lines'] ?? '',
            'urgent' => $p['urgent'] !== null,
            'headline' => $p['concept']['headline'],
            'intro' => $p['concept']['intro'],
            'good' => implode("\n", array_column(array_slice($good, 0, 4), 'text')),
            'findings' => implode("\n", array_column(array_slice(array_values($bad), 0, 6), 'text')),
            'questions' => $p['concept']['questions'],
            'hero_title' => $p['website']['hero_title'],
            'hero_lead' => $p['website']['hero_lead'],
            'services' => $p['website']['services'] ?: self::servicesFromTypes((string)($p['type_lines'] ?? '')),
            'review' => '',
            'review_name' => '',
            'about' => 'Hier erzählen Sie in drei, vier Sätzen, wer Sie sind, seit wann es ' . $lead['company'] . ' gibt und was Ihr Team ausmacht.',
            'domain' => LeadCheck::domain((string)$lead['website']),
            'sender' => ['name' => (string)$user['name'], 'email' => (string)($user['email'] ?? '')],
        ];
    }

    private static function servicesFromTypes(string $lines): string
    {
        $out = [];
        foreach (self::lines($lines) as $l) {
            [$t, $h] = array_map('trim', explode('|', $l, 2) + [1 => '']);
            $out[] = $t . ' | ' . ($h !== '' ? $h . '.' : '');
        }
        return implode("\n", $out);
    }

    /** Formulardaten übernehmen und prüfen */
    public static function fromInput(array $in, array $base): array
    {
        $s = fn(string $k, int $max = 300) => mb_substr(trim(str_replace("\r\n", "\n", (string)($in[$k] ?? ''))), 0, $max);
        $d = $base;
        foreach (['company' => 120, 'tagline' => 120, 'city' => 80, 'phone' => 40, 'email' => 160, 'address' => 200, 'owner' => 120, 'domain' => 120,
                  'review_name' => 80, 'hero_title' => 160] as $k => $max) $d[$k] = $s($k, $max);
        foreach (['signoff' => 300, 'type_lines' => 2000, 'headline' => 200, 'intro' => 1200, 'good' => 3000, 'findings' => 4000, 'questions' => 2000,
                  'hero_lead' => 600, 'services' => 3000, 'review' => 1200, 'about' => 1500] as $k => $max) $d[$k] = $s($k, $max);
        if (isset($in['preset']) && isset(self::presets()[$in['preset']])) $d['preset'] = (string)$in['preset'];
        $d['urgent'] = !empty($in['urgent']);
        $colors = (array)($in['colors'] ?? []);
        foreach ([0, 1, 2] as $i) {
            $c = (string)($colors[$i] ?? '');
            if (preg_match('/^#[0-9a-f]{6}$/i', $c)) $d['colors'][$i] = strtolower($c);
        }
        return $d;
    }

    public static function slug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', '&' => '-']);
        $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
        $s = preg_replace('/-(gmbh|ug|gbr|ohg|kg|e-k|ek|inh.*)$/', '', $s) ?? $s;
        return substr(trim($s, '-'), 0, 40) ?: 'demo';
    }

    public static function uniqueSlug(string $slug, int $exceptId = 0): string
    {
        $base = self::slug($slug);
        for ($i = 1; ; $i++) {
            $try = $i === 1 ? $base : "$base-$i";
            if (!Db::value('SELECT COUNT(*) FROM demos WHERE slug = ? AND id <> ?', [$try, $exceptId])) return $try;
        }
    }

    /** Neue Demo für einen Lead (noch nicht online) */
    public static function create(array $lead, string $preset, array $user): array
    {
        $preset = isset(self::presets()[$preset]) ? $preset : self::guessPreset((string)$lead['trade']);
        $id = Db::insert('demos', [
            'lead_id' => (int)$lead['id'], 'slug' => self::uniqueSlug((string)$lead['company']), 'preset' => $preset,
            'data' => json_encode(self::defaults($preset, $lead, $user), JSON_UNESCAPED_UNICODE),
            'status' => 'draft', 'created_by' => (int)$user['id'], 'created_at' => now(), 'updated_at' => now(),
        ]);
        Leads::event((int)$lead['id'], 'demo', 'Demo angelegt (Vorlage: ' . self::labels()[$preset] . ')', (int)$user['id']);
        if (in_array($lead['stage'], ['idea', 'checked'], true)) Leads::setStage($lead, 'demo_wip', (int)$user['id']);
        return self::find($id);
    }

    public static function update(array $demo, array $data, string $slug): array
    {
        $slug = self::slug($slug);
        if ($slug !== $demo['slug']) {
            if ($demo['status'] === 'online') throw new RuntimeException('Den Ordnernamen kannst du erst ändern, wenn die Demo offline ist.');
            $slug = self::uniqueSlug($slug, (int)$demo['id']);
        }
        Db::update('demos', ['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'preset' => $data['preset'], 'slug' => $slug, 'updated_at' => now()], (int)$demo['id']);
        return self::find((int)$demo['id']);
    }

    /* ─────────── Bilder ─────────── */

    public static function images(int $demoId): array
    {
        $out = [];
        foreach (Db::all("SELECT id, name, mime, size FROM files WHERE owner_type = 'demo' AND owner_id = ? ORDER BY id", [$demoId]) as $f) {
            $role = pathinfo($f['name'], PATHINFO_FILENAME);
            if (isset(self::IMAGES[$role])) $out[$role] = $f;
        }
        return $out;
    }

    public static function storeImage(int $demoId, string $role, array $f, int $uid): void
    {
        if (!isset(self::IMAGES[$role])) throw new RuntimeException('Unbekannte Bildart.');
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Upload fehlgeschlagen.');
        if ($f['size'] > Files::MAX_UPLOAD) throw new RuntimeException('Das Bild ist größer als 15 MB.');
        [$bin, $ext, $mime] = self::shrink((string)$f['tmp_name'], self::IMAGES[$role][1]);
        self::removeImage($demoId, $role);
        Files::store('demo', $demoId, "$role.$ext", $mime, $bin, $uid);
    }

    public static function removeImage(int $demoId, string $role): void
    {
        foreach (Db::all("SELECT id, name FROM files WHERE owner_type = 'demo' AND owner_id = ?", [$demoId]) as $f) {
            if (pathinfo($f['name'], PATHINFO_FILENAME) === $role) Db::run('DELETE FROM files WHERE id = ?', [$f['id']]);
        }
    }

    /** Bild prüfen, verkleinern und Metadaten entfernen → [bytes, ext, mime] */
    public static function shrink(string $path, int $maxEdge): array
    {
        $info = @getimagesize($path);
        $mime = $info['mime'] ?? '';
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$info || !isset($map[$mime])) throw new RuntimeException('Bitte ein Bild als JPG, PNG oder WebP hochladen.');
        if (extension_loaded('gd')) {
            $img = match ($mime) { 'image/jpeg' => @imagecreatefromjpeg($path), 'image/png' => @imagecreatefrompng($path), 'image/webp' => @imagecreatefromwebp($path) };
            if ($img) {
                if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                    $rot = [3 => 180, 6 => -90, 8 => 90][(int)(@exif_read_data($path)['Orientation'] ?? 1)] ?? 0;
                    if ($rot) $img = imagerotate($img, $rot, 0) ?: $img;
                }
                [$w, $h] = [imagesx($img), imagesy($img)];
                $scale = min(1, $maxEdge / max($w, $h));
                if ($scale < 1) {
                    $nw = (int)round($w * $scale); $nh = (int)round($h * $scale);
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagealphablending($dst, false); imagesavealpha($dst, true);
                    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    $img = $dst;
                }
                ob_start();
                $png = $mime === 'image/png';
                $png ? imagepng($img, null, 8) : imagejpeg($img, null, 84);
                return [(string)ob_get_clean(), $png ? 'png' : 'jpg', $png ? 'image/png' : 'image/jpeg'];
            }
        }
        return [(string)file_get_contents($path), $map[$mime], $mime];
    }

    /* ─────────── Aufbereiten ─────────── */

    public static function lines(string $s): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", $s))), fn($l) => $l !== ''));
    }

    /** "Titel | Text" je Zeile → [[Titel, Text], …] */
    public static function pairs(string $s): array
    {
        return array_map(fn($l) => array_map('trim', explode('|', $l, 2) + [1 => '']), self::lines($s));
    }

    public static function tel(string $phone): string
    {
        $n = preg_replace('/[^\d+]/', '', $phone) ?? '';
        if (str_starts_with($n, '00')) $n = '+' . substr($n, 2);
        elseif (str_starts_with($n, '0')) $n = '+49' . substr($n, 1);
        return $n;
    }

    /** Fertige Konfiguration (Vorlage + Eingaben, Platzhalter ersetzt) */
    public static function config(array $d): array
    {
        $p = self::presets()[$d['preset']] ?? self::presets()['handwerk'];
        $city = $d['city'] !== '' ? $d['city'] : 'Ihrer Region';
        $rep = ['{company}' => $d['company'], '{city}' => $city, '{phone}' => $d['phone'], '{trade}' => $d['tagline'], '{object}' => $p['visit']['object']];
        $types = $p['types'];
        $urgent = $p['urgent'];
        if ($d['preset'] === 'handwerk') {
            $types = [];
            if ($d['urgent']) { $types['notfall'] = $p['urgent_type']; $urgent = 'notfall'; }
            $i = 0;
            foreach (self::pairs($d['type_lines'] ?: $p['type_lines']) as [$label, $hint]) {
                $key = substr(self::slug($label), 0, 20);
                while (isset($types[$key])) $key .= 'x';
                $types[$key] = ['label' => mb_substr($label, 0, 40), 'title' => mb_substr($label, 0, 60), 'hint' => mb_substr($hint, 0, 80),
                    'icon' => self::HANDWERK_ICONS[$i++ % count(self::HANDWERK_ICONS)], 'q' => $p['generic_q']];
                if ($i >= 6) break;
            }
            $seeds = [];
            $names = [['Jana Weber', '0171 5550 231', 'nachmittags'], ['Thomas Klein', '0160 5550 870', 'vormittags'], ['Sabine Hof', '', 'egal']];
            $keys = array_values(array_filter(array_keys($types), fn($k) => $k !== 'notfall'));
            if ($urgent) $seeds[] = ['type' => 'notfall', 'ago' => 1500, 'name' => 'Familie Roth', 'phone' => '0171 5550 144', 'wann' => '',
                'details' => ['Was ist passiert' => 'Es ist etwas kaputtgegangen und muss schnell gesichert werden.', 'Dringlichkeit' => 'heute noch']];
            foreach (array_slice($keys, 0, 3) as $n => $k) {
                $seeds[] = ['type' => $k, 'ago' => [5400, 86400, 172800][$n], 'name' => $names[$n][0], 'phone' => $names[$n][1], 'email' => $names[$n][1] === '' ? 'sabine.hof@example.com' : '',
                    'rueckruf' => $names[$n][2], 'wann' => ['in den nächsten Wochen', 'flexibel', 'in den nächsten Wochen'][$n], 'status' => $n === 2 ? 'angebot' : 'neu',
                    'details' => ['Worum geht es' => 'Anfrage zu „' . $types[$k]['label'] . '“ – Details im Gespräch.', 'Objekt' => ['Einfamilienhaus', 'Wohnung', 'Mehrfamilienhaus'][$n], 'Umfang' => ['mittel', 'klein (Reparatur)', 'groß (Projekt)'][$n]]];
            }
        } else {
            $seeds = $p['seeds'];
        }
        foreach ($seeds as &$s) $s['ort'] = $s['ort'] ?? ($d['city'] !== '' ? $d['city'] : 'Musterstadt');
        unset($s);
        $r = fn($v) => is_string($v) ? strtr($v, $rep) : (is_array($v) ? array_map(fn($x) => is_string($x) ? strtr($x, $rep) : $x, $v) : $v);
        return [
            'p' => $p, 'urgent' => $urgent, 'types' => $types, 'seeds' => $seeds,
            'replies' => array_map($r, $p['replies']), 'texts' => $p['texts'], 'visit' => $p['visit'],
            'concept' => array_map(fn($v) => is_array($v) ? array_map($r, $v) : $r($v), $p['concept']),
            'website' => $p['website'], 'rep' => $rep,
        ];
    }

    public static function icon(string $name): string
    {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . (self::ICONS[$name] ?? self::ICONS['tool']) . '</svg>';
    }

    /** Hellere / weichere Varianten einer Farbe für Flächen */
    public static function mix(string $hex, string $with, float $amount): string
    {
        $a = sscanf($hex, '#%02x%02x%02x');
        $b = sscanf($with, '#%02x%02x%02x');
        return sprintf('#%02x%02x%02x', ...array_map(fn($i) => (int)round($a[$i] + ($b[$i] - $a[$i]) * $amount), [0, 1, 2]));
    }

    public static function themeCss(array $colors): string
    {
        [$main, $accent, $cta] = $colors;
        return ":root {\n  --t-main: $main;\n  --t-accent: $accent;\n  --t-cta: $cta;\n  --t-soft: " . self::mix($accent, '#ffffff', 0.86)
            . ";\n  --t-pale: " . self::mix($accent, '#ffffff', 0.7) . ";\n  --t-light: " . self::mix($accent, '#ffffff', 0.55) . ";\n}\n"
            . ".ws--arh { --w-coal: $main; --w-brass: $accent; --w-soft: " . self::mix($accent, '#ffffff', 0.86) . "; --w-lime: $cta; }\n";
    }

    /** Alle Dateien der Demo: Pfad → Inhalt */
    public static function build(array $demo): array
    {
        $d = self::data($demo);
        $c = self::config($d);
        $files = [];
        $imgs = [];
        foreach (self::images((int)$demo['id']) as $role => $f) {
            $row = Db::one('SELECT data FROM files WHERE id = ?', [$f['id']]);
            $name = 'img/' . $f['name'];
            $files[$name] = (string)$row['data'];
            $size = @getimagesizefromstring($files[$name]) ?: [0, 0];
            $imgs[$role] = ['src' => $name, 'w' => (int)$size[0], 'h' => (int)$size[1]];
        }
        $v = substr(md5((string)$demo['updated_at'] . $demo['id']), 0, 8);
        $config = [
            'key' => 'demo-' . $demo['slug'], 'company' => $d['company'], 'phone' => $d['phone'], 'signoff' => $d['signoff'] ?: $d['company'],
            'urgent' => $c['urgent'], 'visit' => $c['visit'], 'firstId' => 2031, 'texts' => $c['texts'], 'replies' => $c['replies'],
            'types' => array_map(fn($t) => ['label' => $t['label'], 'title' => $t['title'], 'q' => $t['q']], $c['types']),
            'seeds' => $c['seeds'],
        ];
        $files['demo-config.js'] = '/* Erzeugt von der ROOTELIO-Werkbank */' . "\nwindow.DEMO = "
            . json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ";\n";
        $files['data/demo.json'] = json_encode(['types' => array_keys($c['types']), 'seeds' => $c['seeds'], 'firstId' => 2031], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $files['theme.css'] = self::themeCss($d['colors']);
        $vars = ['d' => $d, 'c' => $c, 'img' => $imgs, 'v' => $v];
        foreach (['index' => 'index.html', 'buero' => 'buero.html', 'konzept' => 'konzept.html', 'website' => 'website.html'] as $tpl => $out) {
            $files[$out] = self::renderTpl($tpl, $vars + ['page' => $tpl]);
        }
        foreach (['demo.css', 'qrcode.js', 'store.js', 'kunde.js', 'buero.js', 'website.js'] as $f) {
            $files[$f] = (string)file_get_contents(APP_ROOT . '/demokit/static/' . $f);
        }
        $files['api.php'] = (string)file_get_contents(APP_ROOT . '/demokit/api.php');
        $files['.htaccess'] = "# Demo – nicht in Suchmaschinen\n<IfModule mod_headers.c>\n  Header set X-Robots-Tag \"noindex, nofollow\"\n</IfModule>\nOptions -Indexes\nDirectorySlash On\nDirectoryIndex index.html\n";
        $files['data/.htaccess'] = "Require all denied\n";
        $files['robots.txt'] = "User-agent: *\nDisallow: /\n";
        $files[self::MARKER] = (string)$demo['id'];
        return $files;
    }

    public static function renderTpl(string $tpl, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/demokit/tpl/' . $tpl . '.php';
        return (string)ob_get_clean();
    }

    /* ─────────── Veröffentlichen / Löschen ─────────── */

    public static function dir(): ?string
    {
        $root = Updater::websiteRoot();
        return $root === null ? null : $root . '/demo';
    }

    public static function url(array $demo, string $page = 'konzept.html'): string
    {
        return SiteRenderer::siteUrl() . '/demo/' . $demo['slug'] . '/' . $page;
    }

    public static function deploy(array $demo, int $uid): string
    {
        $base = self::dir() ?? throw new RuntimeException('Der Ordner der Website wurde nicht gefunden – in app/config.php „website_root“ setzen.');
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', (string)$demo['slug'])) throw new RuntimeException('Ungültiger Ordnername.');
        if (!is_dir($base) && !@mkdir($base, 0755, true)) throw new RuntimeException('Der Ordner /demo konnte nicht angelegt werden.');
        // Eigene Regeln für /demo: Schrägstrich am Ordner behalten, Regeln der Website nicht anwenden, nie in Suchmaschinen
        @file_put_contents("$base/.htaccess", "# Von der ROOTELIO-Werkbank verwaltet\nOptions -Indexes\nDirectorySlash On\nDirectoryIndex index.html\n"
            . "<IfModule mod_rewrite.c>\n  RewriteEngine On\n  RewriteCond %{HTTPS} !=on\n  RewriteCond %{HTTP_HOST} !^(localhost|127\\.0\\.0\\.1)(:\\d+)?$\n  RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]\n</IfModule>\n"
            . "<IfModule mod_headers.c>\n  Header always set X-Robots-Tag \"noindex, nofollow\"\n  <FilesMatch \"\\.(js|css|html|json)$\">\n    Header set Cache-Control \"no-cache\"\n  </FilesMatch>\n</IfModule>\n");
        if (!is_file("$base/index.html")) @file_put_contents("$base/index.html", "<!doctype html><meta charset=\"utf-8\"><meta name=\"robots\" content=\"noindex\"><title>Demo</title>\n");
        $dir = "$base/{$demo['slug']}";
        if (is_dir($dir)) {
            $marker = @file_get_contents("$dir/" . self::MARKER);
            if ($marker !== (string)$demo['id']) throw new RuntimeException("Der Ordner /demo/{$demo['slug']} gehört nicht zu dieser Demo. Bitte einen anderen Ordnernamen wählen.");
            foreach (['img', ''] as $sub) foreach (glob("$dir/$sub/*.{jpg,png,webp}", GLOB_BRACE) ?: [] as $old) @unlink($old);
        }
        foreach (self::build($demo) as $rel => $content) {
            $path = "$dir/$rel";
            if (!is_dir(dirname($path))) @mkdir(dirname($path), 0755, true);
            if (@file_put_contents($path, $content, LOCK_EX) === false) throw new RuntimeException("Konnte $rel nicht schreiben.");
        }
        @unlink("$dir/data/anfragen.json"); // Beispielanfragen passend zur neuen Fassung
        $first = $demo['status'] !== 'online';
        Db::update('demos', ['status' => 'online', 'deployed_at' => now(), 'deleted_at' => null, 'updated_at' => now()], (int)$demo['id']);
        $url = self::url($demo);
        if ($demo['lead_id'] && ($lead = Leads::find((int)$demo['lead_id']))) {
            Leads::saveDemo($lead, $url, 'online', $uid);
            if (!$first) Leads::event((int)$lead['id'], 'demo', 'Demo aktualisiert', $uid);
        }
        Activity::log('demo', 'lead', (int)$demo['lead_id'], ($first ? 'Demo veröffentlicht: ' : 'Demo aktualisiert: ') . $url);
        return $url;
    }

    /** Ordner löschen – nur wenn die Markierungsdatei zu dieser Demo gehört */
    public static function remove(array $demo, int $uid): bool
    {
        $base = self::dir();
        $removed = false;
        if ($base && preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', (string)$demo['slug'])) {
            $dir = "$base/{$demo['slug']}";
            if (is_dir($dir) && @file_get_contents("$dir/" . self::MARKER) === (string)$demo['id']) {
                self::rmrf($dir);
                $removed = !is_dir($dir);
            }
        }
        Db::update('demos', ['status' => 'deleted', 'deleted_at' => now(), 'updated_at' => now()], (int)$demo['id']);
        if ($demo['lead_id'] && ($lead = Leads::find((int)$demo['lead_id']))) Leads::saveDemo($lead, (string)$lead['demo_url'], 'deleted', $uid);
        Activity::log('demo', 'lead', (int)$demo['lead_id'], 'Demo gelöscht: /demo/' . $demo['slug']);
        return $removed;
    }

    /** Demo samt Bildern ganz entfernen (z. B. wenn der Lead gelöscht wird) */
    public static function purge(array $demo, int $uid): void
    {
        if ($demo['status'] === 'online') self::remove($demo, $uid);
        Db::run("DELETE FROM files WHERE owner_type = 'demo' AND owner_id = ?", [$demo['id']]);
        Db::run('DELETE FROM demos WHERE id = ?', [$demo['id']]);
    }

    private static function rmrf(string $dir): void
    {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            if ($f->isLink() || $f->isFile()) @unlink($f->getPathname());
            elseif ($f->isDir()) @rmdir($f->getPathname());
        }
        @rmdir($dir);
    }
}
