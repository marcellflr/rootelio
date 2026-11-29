<?php
declare(strict_types=1);

/** Gespeicherte Website-Inhalte (Entwurf) – fehlende Felder kommen aus den Startinhalten in SiteSchema. */
final class SiteContent
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) return self::$cache;
        $stored = [];
        try {
            foreach (Db::all('SELECT page, data FROM cms_pages') as $r) $stored[$r['page']] = json_decode((string)$r['data'], true) ?: [];
        } catch (PDOException) {
            // Tabelle fehlt (z. B. beim Erzeugen der Startseite ohne Datenbank) → Startinhalte
        }
        $out = [];
        foreach (array_keys(SiteSchema::pages()) as $page) {
            $out[$page] = array_replace(SiteSchema::defaults($page), array_intersect_key($stored[$page] ?? [], SiteSchema::defaults($page)));
        }
        return self::$cache = $out;
    }

    public static function page(string $page): array
    {
        return self::all()[$page] ?? [];
    }

    /** Übernimmt Formulardaten einer Seite – nur bekannte Felder, Typen werden bereinigt */
    public static function save(string $page, array $input, ?int $userId): void
    {
        $schema = SiteSchema::pages()[$page]['fields'] ?? null;
        if ($schema === null) throw new InvalidArgumentException('Unbekannte Seite');
        $data = [];
        foreach ($schema as $key => $f) $data[$key] = self::clean($f, $input[$key] ?? null);
        // Sicherheitsnetz: Ein komplett leeres Formular überschreibt keine Inhalte
        if (!array_filter($data, fn($x) => $x !== '' && $x !== [] && $x !== ['src' => '', 'alt' => ''])) {
            throw new RuntimeException('Nichts gespeichert: Das Formular kam leer an. Bitte die Seite neu laden und noch einmal versuchen.');
        }
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (Db::value('SELECT COUNT(*) FROM cms_pages WHERE page = ?', [$page])) {
            Db::run('UPDATE cms_pages SET data = ?, updated_at = ?, updated_by = ? WHERE page = ?', [$json, now(), $userId, $page]);
        } else {
            Db::run('INSERT INTO cms_pages (page, data, updated_at, updated_by) VALUES (?, ?, ?, ?)', [$page, $json, now(), $userId]);
        }
        Settings::set('cms_dirty', '1');
        self::$cache = null;
    }

    public static function reset(string $page): void
    {
        Db::run('DELETE FROM cms_pages WHERE page = ?', [$page]);
        Settings::set('cms_dirty', '1');
        self::$cache = null;
    }

    private static function clean(array $f, mixed $v): mixed
    {
        $str = fn($x) => trim(str_replace("\r\n", "\n", is_string($x) ? $x : ''));
        switch ($f['type']) {
            case 'list':
                $lines = is_array($v) ? $v : preg_split('/\n/', $str($v));
                return array_values(array_filter(array_map(fn($l) => trim((string)$l), $lines ?: []), fn($l) => $l !== ''));
            case 'image':
                $src = is_array($v) ? $str($v['src'] ?? '') : '';
                if ($src !== '' && !preg_match('#^/(media|assets/referenzen)/[A-Za-z0-9._-]+$#', $src)) $src = '';
                return ['src' => $src, 'alt' => is_array($v) ? mb_substr($str($v['alt'] ?? ''), 0, 200) : ''];
            case 'repeat':
                $items = [];
                foreach (is_array($v) ? $v : [] as $item) {
                    if (!is_array($item) || !empty($item['_delete'])) continue;
                    $row = [];
                    foreach ($f['fields'] as $k => $sub) $row[$k] = self::clean($sub, $item[$k] ?? null);
                    $nonEmpty = array_filter($row, fn($x) => $x !== '' && $x !== []);
                    if ($nonEmpty) $items[] = $row;
                }
                return $items;
            default:
                return mb_substr($str($v), 0, $f['type'] === 'text' ? 300 : 20000);
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
