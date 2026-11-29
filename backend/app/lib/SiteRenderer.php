<?php
declare(strict_types=1);

/** Baut die HTML-Seiten der Website aus den Inhalten (für Vorschau und Veröffentlichung). */
final class SiteRenderer
{
    public function __construct(
        public readonly array $c,                 // alle Inhalte
        public readonly bool $preview = false,
        public readonly string $siteUrl = 'https://rootelio.de',
    ) {}

    public static function siteUrl(): string
    {
        $u = (string)config('website_url', '');
        if ($u === '') {
            $host = (string)parse_url((string)config('base_url', ''), PHP_URL_HOST);
            $u = 'https://' . (preg_replace('/^app\./', '', $host) ?: 'rootelio.de');
        }
        return rtrim($u, '/');
    }

    /** Seitenschlüssel → Pfad */
    public static function pathOf(string $key): ?string
    {
        if (in_array($key, ['websites', 'webanwendungen', 'automatisierung'], true)) return '/leistungen/' . $key;
        return SiteSchema::pages()[$key]['path'] ?? null;
    }

    /** Alle veröffentlichten Seiten: Schlüssel → Datei (relativ zum Website-Ordner) */
    public static function files(): array
    {
        $out = [];
        foreach (array_keys(SiteSchema::pages()) as $k) {
            $p = self::pathOf($k);
            if ($p === null) continue;
            $out[$k] = $p === '/' ? 'index.html' : ltrim($p, '/') . '.html';
        }
        return $out + ['danke' => 'kontakt/danke.html', '404' => '404.html'];
    }

    public function render(string $key): string
    {
        $tpl = match (true) {
            in_array($key, ['websites', 'webanwendungen', 'automatisierung'], true) => 'service',
            in_array($key, ['impressum', 'datenschutz'], true) => 'legal',
            default => $key,
        };
        $r = $this;
        $c = $this->c;
        $g = $this->c['global'];
        $p = $this->c[$key] ?? $this->c['kontakt'];
        ob_start();
        require APP_ROOT . "/site/$tpl.php";
        $body = (string)ob_get_clean();
        return $this->layout($key, $p, $body);
    }

    private function layout(string $key, array $p, string $body): string
    {
        $r = $this;
        $c = $this->c;
        $g = $this->c['global'];
        $path = self::pathOf($key) ?? ($key === 'danke' ? '/kontakt/danke' : '/404');
        $meta = [
            'title' => $p['seo_title'] ?? ($key === 'danke' ? 'Danke | ROOTELIO' : 'Seite nicht gefunden | ROOTELIO'),
            'description' => $p['seo_description'] ?? '',
            'canonical' => $this->siteUrl . ($path === '/' ? '/' : $path),
            'noindex' => in_array($key, ['danke', '404'], true),
        ];
        ob_start();
        require APP_ROOT . '/site/layout.php';
        return (string)ob_get_clean();
    }

    /* ───────── Helfer für die Vorlagen ───────── */

    public function e(mixed $v): string
    {
        return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Link auf eine Seite (in der Vorschau bleibt man in der Vorschau) */
    public function link(string $path): string
    {
        if (!$this->preview) return $path;
        foreach (array_keys(SiteSchema::pages()) as $k) {
            if (self::pathOf($k) === $path) return '/website/vorschau?seite=' . rawurlencode($k);
        }
        return $this->siteUrl . $path;
    }

    public function asset(string $file): string
    {
        $v = '';
        $site = Updater::websiteRoot();
        if ($site && is_file("$site/$file")) $v = '?v=' . substr((string)filemtime("$site/$file"), -6);
        return ($this->preview ? $this->siteUrl : '') . '/' . ltrim($file, '/') . $v;
    }

    public function media(string $src): string
    {
        return ($this->preview ? $this->siteUrl : '') . $src;
    }

    /** Bild mit Breite/Höhe (verhindert Layoutsprünge) und Alt-Text */
    public function img(array $img, string $class = '', bool $lazy = true): string
    {
        if (($img['src'] ?? '') === '') return '';
        $s = Media::size($img['src']);
        return '<img class="' . $this->e($class) . '" src="' . $this->e($this->media($img['src'])) . '" alt="' . $this->e($img['alt'] ?? '') . '"'
            . ($s ? ' width="' . $s['w'] . '" height="' . $s['h'] . '"' : '')
            . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
    }

    /** Text mit einfacher Auszeichnung: „## “ Überschrift, „- “ Liste, Leerzeile = Absatz, Links automatisch */
    public function md(string $text, int $hLevel = 2): string
    {
        $out = '';
        $para = [];
        $list = [];
        $flushP = function () use (&$para, &$out) {
            if ($para) $out .= '<p>' . implode('<br>', array_map(fn($l) => $this->inline($l), $para)) . '</p>';
            $para = [];
        };
        $flushL = function () use (&$list, &$out) {
            if ($list) $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . $this->inline($l) . '</li>', $list)) . '</ul>';
            $list = [];
        };
        foreach (preg_split('/\R/', trim($text)) ?: [] as $line) {
            $t = trim($line);
            if (preg_match('/^#{2,3}\s+(.+)$/', $t, $m)) { $flushP(); $flushL(); $out .= "<h$hLevel>" . $this->e($m[1]) . "</h$hLevel>"; }
            elseif (preg_match('/^[-•]\s+(.+)$/', $t, $m)) { $flushP(); $list[] = $m[1]; }
            elseif ($t === '') { $flushP(); $flushL(); }
            else { $flushL(); $para[] = $t; }
        }
        $flushP();
        $flushL();
        return $out;
    }

    private function inline(string $s): string
    {
        $h = $this->e($s);
        $h = preg_replace('#(https?://[^\s<]+[^\s<.,;:!?)])#', '<a href="$1">$1</a>', $h) ?? $h;
        return preg_replace('#(?<![\w/@.])([\w.+-]+@[\w-]+\.[\w.-]+[a-z])#i', '<a href="mailto:$1">$1</a>', $h) ?? $h;
    }

    /** Letztes „?“ einer Frage in Markenfarbe – das Erkennungsmerkmal der Seite */
    public function question(string $q): string
    {
        $h = $this->e($q);
        return str_ends_with($q, '?') ? substr($h, 0, -1) . '<b>?</b>' : $h;
    }

    public function logo(): string
    {
        $svg = (string)@file_get_contents(APP_ROOT . '/site/logo.svg');
        $svg = preg_replace('/fill="#[0-9A-Fa-f]{3,6}"/', 'fill="currentColor"', $svg) ?? $svg;
        return str_replace('<svg ', '<svg aria-hidden="true" focusable="false" ', $svg);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string)$this->c['global']['owner'])) ?: [];
        return mb_strtoupper(implode('', array_map(fn($x) => mb_substr($x, 0, 1), array_slice($parts, 0, 2))));
    }

    public function firstName(): string
    {
        return explode(' ', trim((string)$this->c['global']['owner']))[0] ?? '';
    }

    public function cta(): string
    {
        $r = $this;
        $g = $this->c['global'];
        ob_start();
        require APP_ROOT . '/site/_cta.php';
        return (string)ob_get_clean();
    }

    /** Rahmen für Screenshots: Mitgelieferte Referenzbilder haben ihr Browserfenster schon eingebaut */
    public function shotClass(array $img): string
    {
        return str_starts_with((string)($img['src'] ?? ''), '/assets/referenzen/') ? 'shot shot--bare' : 'shot';
    }

    /** Ist die Online-Terminbuchung eingeschaltet? (ohne Datenbank, z. B. im Installationspaket: nein) */
    public function booking(): bool
    {
        try { return Bookings::enabled(); } catch (Throwable) { return false; }
    }

    /** Ziel der Haupt-Buttons: immer die Kontaktseite (dort stehen Terminauswahl und Formular nebeneinander) */
    public function ctaHref(): string
    {
        return $this->link('/kontakt') . ($this->booking() ? '#termin' : '');
    }

    public function services(): array
    {
        $out = [];
        foreach (['websites', 'webanwendungen', 'automatisierung'] as $k) $out[$k] = $this->c[$k] + ['href' => self::pathOf($k)];
        return $out;
    }
}
