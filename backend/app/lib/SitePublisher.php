<?php
declare(strict_types=1);

/** Schreibt die Website als statische HTML-Dateien in den Ordner der Website. */
final class SitePublisher
{
    /** @return array{pages:int, dir:string} */
    public static function publish(?string $dir = null, ?array $content = null, string $siteUrl = ''): array
    {
        $dir = $dir ?? Updater::websiteRoot() ?? throw new RuntimeException('Der Ordner der Website wurde nicht gefunden.');
        $r = new SiteRenderer($content ?? SiteContent::all(), false, $siteUrl ?: SiteRenderer::siteUrl());
        $written = 0;
        foreach (SiteRenderer::files() as $key => $file) {
            self::write("$dir/$file", $r->render((string)$key));
            $written++;
        }
        // Sitemap + robots
        $urls = [];
        foreach (array_keys(SiteSchema::pages()) as $k) {
            $p = SiteRenderer::pathOf($k);
            if ($p !== null) $urls[] = '<url><loc>' . htmlspecialchars($r->siteUrl . ($p === '/' ? '/' : $p)) . '</loc><lastmod>' . date('Y-m-d') . '</lastmod></url>';
        }
        self::write("$dir/sitemap.xml", "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n" . implode("\n", $urls) . "\n</urlset>\n");
        self::write("$dir/robots.txt", "User-agent: *\nAllow: /\nDisallow: /kontakt/danke\nDisallow: /demo/\n\nSitemap: {$r->siteUrl}/sitemap.xml\n");
        // Auswahl „Worum geht’s?“ für die Prüfung im Kontaktformular
        $topics = ($content ?? SiteContent::all())['kontakt']['topics'] ?? [];
        self::write("$dir/api/kontakt.topics.php", "<?php\n// Erzeugt von der Werkbank beim Veröffentlichen.\nreturn " . var_export(array_values($topics), true) . ";\n");
        // Verbindung Kontaktformular → Werkbank immer passend zur aktuellen Konfiguration schreiben
        $token = (string)config('intake_token', '');
        $base = rtrim((string)config('base_url', ''), '/');
        if ($content === null && strlen($token) >= 32 && $base !== '') {
            self::write("$dir/api/kontakt.config.php", "<?php\n// Erzeugt von der Werkbank beim Veröffentlichen – nicht von Hand ändern.\nreturn " . var_export(['intake_url' => $base . '/api/anfrage', 'intake_token' => $token], true) . ";\n");
        }
        // Reste der früheren Astro-Website entfernen
        foreach (['sitemap-index.xml', 'sitemap-0.xml'] as $old) @unlink("$dir/$old");
        if ($content === null) {
            try {
                Settings::set('cms_dirty', '0');
                Settings::set('cms_published_at', now());
            } catch (Throwable) {
            }
        }
        return ['pages' => $written, 'dir' => $dir];
    }

    private static function write(string $file, string $data): void
    {
        $d = dirname($file);
        if (!is_dir($d) && !mkdir($d, 0755, true) && !is_dir($d)) throw new RuntimeException("Ordner fehlt: $d");
        $tmp = "$file.tmp-publish";
        if (file_put_contents($tmp, $data) === false) throw new RuntimeException('Keine Schreibrechte für ' . basename($file));
        @chmod($tmp, 0644);
        if (!@rename($tmp, $file)) { @copy($tmp, $file); @unlink($tmp); }
    }
}
