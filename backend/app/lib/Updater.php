<?php
declare(strict_types=1);

/**
 * Installiert Update-Pakete (ZIP mit update.json) direkt aus der Werkbank. Übernommen aus Pure Ice und erweitert:
 * Ein Paket kann zusätzlich die Website aktualisieren (Dateien unter „site/“ → Ordner der Website).
 * - überschreibt nie app/config.php, storage/ oder die Zugangsdaten des Kontaktformulars
 * - legt vor jeder Installation ein Datei-Backup und eine Datenbank-Sicherung an; Zurücksetzen per Klick
 * - prüft jede PHP-Datei auf Syntaxfehler und verweigert Pakete, die die Update-Funktion entfernen würden
 */
final class Updater
{
    public const APP_ID = 'rootelio-werkbank';
    /** Werkbank: Dateien/Ordner, die ein Update anfassen darf */
    private const ALLOWED = ['#^app/#', '#^public/#', '#^update/\.htaccess$#', '#^update/LIESMICH\.txt$#', '#^\.htaccess$#', '#^README\.md$#', '#^site/#', '#^tools/#'];
    /** …und die es niemals anfassen darf */
    private const PROTECTED = ['#^app/config\.php$#', '#^app/install-secrets\.php$#', '#^storage/#', '#^site/api/kontakt\.config\.php$#'];

    public static function root(): string
    {
        return dirname(APP_ROOT);
    }

    /** Ordner der Website (rootelio.de) – aus der Konfiguration oder automatisch neben der Werkbank gesucht */
    public static function websiteRoot(): ?string
    {
        $candidates = array_filter([(string)config('website_root', ''), dirname(self::root()) . '/rootelio.de']);
        foreach ($candidates as $c) {
            $c = rtrim($c, '/');
            if (is_dir($c) && is_file("$c/index.html")) return $c;
        }
        return null;
    }

    public static function dir(string $sub): string
    {
        $d = STORAGE_ROOT . '/' . $sub;
        if (!is_dir($d)) @mkdir($d, 0750, true);
        return $d;
    }

    public static function current(): array
    {
        return require APP_ROOT . '/version.php';
    }

    public static function pendingPath(): string
    {
        return self::dir('updates') . '/pending.zip';
    }

    /** Per FTP in den Ordner update/ gelegte ZIP-Dateien */
    public static function ftpDrops(): array
    {
        $files = glob(self::root() . '/update/*.zip') ?: [];
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        return $files;
    }

    /** Zielpfad auf dem Server für einen Pfad im Paket */
    private static function target(string $path): ?string
    {
        if (str_starts_with($path, 'site/')) {
            $site = self::websiteRoot();
            return $site ? $site . '/' . substr($path, 5) : null;
        }
        return self::root() . '/' . $path;
    }

    /**
     * Prüft ein Paket.
     * @return array{ok:bool, errors:list<string>, warnings:list<string>, manifest:array, files:list<array{zip:string,path:string,size:int}>, skipped:list<string>, site:int}
     */
    public static function inspect(string $zipPath): array
    {
        $res = ['ok' => false, 'errors' => [], 'warnings' => [], 'manifest' => [], 'files' => [], 'skipped' => [], 'site' => 0];
        if (!class_exists('ZipArchive')) {
            $res['errors'][] = 'Die PHP-Erweiterung „zip“ fehlt auf dem Server.';
            return $res;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $res['errors'][] = 'Die Datei ist kein gültiges ZIP-Archiv.';
            return $res;
        }
        $prefix = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if (preg_match('#^((?:[^/]+/){0,3})update\.json$#', $name, $m) && ($prefix === null || strlen($m[1]) < strlen($prefix))) $prefix = $m[1];
        }
        if ($prefix === null) {
            $res['errors'][] = 'Das ist kein Werkbank-Update (update.json fehlt). Bitte die ZIP-Datei unverändert hochladen.';
            $zip->close();
            return $res;
        }
        $manifest = json_decode((string)$zip->getFromName($prefix . 'update.json'), true);
        if (!is_array($manifest) || ($manifest['app'] ?? '') !== self::APP_ID || empty($manifest['version'])) {
            $res['errors'][] = 'update.json ist ungültig oder gehört nicht zur ROOTELIO Werkbank.';
            $zip->close();
            return $res;
        }
        $res['manifest'] = $manifest;
        $site = self::websiteRoot();

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = (string)$stat['name'];
            if (str_ends_with($name, '/') || !str_starts_with($name, $prefix)) continue;
            $path = substr($name, strlen($prefix));
            if ($path === 'update.json' || str_starts_with($path, '__MACOSX/') || basename($path) === '.DS_Store') continue;
            if (!preg_match('#^[A-Za-z0-9._\-/]+$#', $path) || str_contains($path, '..') || str_starts_with($path, '/')) {
                $res['errors'][] = "Unzulässiger Dateipfad im Paket: $path";
                continue;
            }
            if (self::matches($path, self::PROTECTED) || !self::matches($path, self::ALLOWED)) {
                $res['skipped'][] = $path;
                continue;
            }
            if (str_starts_with($path, 'site/')) {
                if (!$site) { $res['skipped'][] = $path; continue; }
                $res['site']++;
            }
            $res['files'][] = ['zip' => $name, 'path' => $path, 'size' => (int)$stat['size']];
        }
        $zip->close();

        $paths = array_column($res['files'], 'path');
        foreach (['public/index.php', 'app/bootstrap.php', 'app/version.php'] as $must) {
            if (!in_array($must, $paths, true)) $res['errors'][] = "Pflichtdatei fehlt im Paket: $must";
        }
        if (!$site && array_filter($res['skipped'], fn($p) => str_starts_with($p, 'site/'))) {
            $res['warnings'][] = 'Der Ordner der Website wurde nicht gefunden – die Website-Dateien im Paket werden übersprungen. In app/config.php „website_root“ setzen.';
        }

        if (!$res['errors']) {
            $zip = new ZipArchive();
            $zip->open($zipPath);
            foreach ($res['files'] as $f) {
                if (!str_ends_with($f['path'], '.php')) continue;
                try {
                    token_get_all((string)$zip->getFromName($f['zip']), TOKEN_PARSE);
                } catch (ParseError $ex) {
                    $res['errors'][] = "Fehler in {$f['path']} (Zeile {$ex->getLine()}): {$ex->getMessage()}";
                }
            }
            foreach ($res['files'] as $f) {
                if (preg_match('#^app/lib/([A-Za-z0-9_]+)\.php$#', $f['path'], $mm) && $mm[1] !== 'helpers'
                    && class_exists($mm[1], false) && (new ReflectionClass($mm[1]))->isInternal()) {
                    $res['errors'][] = "Die Klasse „{$mm[1]}“ ist auf diesem Server schon durch eine PHP-Erweiterung belegt.";
                }
            }
            $index = (string)$zip->getFromName($prefix . 'public/index.php');
            if (!str_contains($index, "'system_updates'") || $zip->getFromName($prefix . 'app/controllers/updates.php') === false
                || $zip->getFromName($prefix . 'app/lib/Updater.php') === false) {
                $res['errors'][] = 'Dieses Paket würde die Update-Funktion entfernen und wird deshalb nicht installiert.';
            }
            $zip->close();
        }
        if (version_compare(PHP_VERSION, (string)($manifest['min_php'] ?? '8.1'), '<')) {
            $res['errors'][] = 'Dieses Update braucht PHP ' . $manifest['min_php'] . ' oder neuer (Server: ' . PHP_VERSION . ').';
        }
        $notWritable = [];
        foreach ($res['files'] as $f) {
            $target = (string)self::target($f['path']);
            $check = is_file($target) ? $target : self::existingParent(dirname($target));
            if (!is_writable($check)) $notWritable[dirname($f['path'])] = true;
        }
        if ($notWritable) {
            $res['errors'][] = 'Keine Schreibrechte für: ' . implode(', ', array_slice(array_keys($notWritable), 0, 5)) . ' (Rechte auf 755 setzen).';
        }
        $res['ok'] = !$res['errors'];
        return $res;
    }

    /** @return array{version:string, files:int, site:int, backup:string} */
    public static function install(string $zipPath): array
    {
        $check = self::inspect($zipPath);
        if (!$check['ok']) throw new RuntimeException(implode(' ', $check['errors']));
        $old = self::current();

        // 0) Datenbank sichern (falls das neue Schema etwas ändert)
        try {
            Backup::create('vor Update auf ' . $check['manifest']['version']);
        } catch (Throwable $ex) {
            error_log('[Updater] DB-Backup: ' . $ex->getMessage());
        }

        // 1) Backup aller Dateien, die überschrieben werden, plus Liste der neu angelegten
        $backupFile = self::dir('backups') . '/backup-' . date('Ymd-His') . '-v' . preg_replace('/[^0-9.]/', '', (string)$old['version']) . '.zip';
        $backup = new ZipArchive();
        if ($backup->open($backupFile, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Backup konnte nicht angelegt werden (Schreibrechte für storage/ prüfen).');
        }
        $created = [];
        foreach ($check['files'] as $f) {
            $target = (string)self::target($f['path']);
            if (is_file($target)) $backup->addFile($target, $f['path']);
            else $created[] = $f['path'];
        }
        $backup->addFromString('backup.json', json_encode([
            'version' => $old['version'], 'created_at' => date('c'), 'new_files' => $created, 'replaced_by' => $check['manifest']['version'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $backup->close();

        // 2) Alles erst als .tmp schreiben, dann in einem Rutsch umbenennen
        $zip = new ZipArchive();
        $zip->open($zipPath);
        $staged = [];
        try {
            foreach ($check['files'] as $f) {
                $target = (string)self::target($f['path']);
                $dir = dirname($target);
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException("Ordner konnte nicht angelegt werden: {$f['path']}");
                $data = $zip->getFromName($f['zip']);
                if ($data === false) throw new RuntimeException("Datei im Paket nicht lesbar: {$f['path']}");
                $tmp = $target . '.tmp-update';
                if (file_put_contents($tmp, $data) === false) throw new RuntimeException("Datei konnte nicht geschrieben werden: {$f['path']}");
                $staged[$tmp] = $target;
            }
        } catch (Throwable $ex) {
            foreach (array_keys($staged) as $tmp) @unlink($tmp);
            $zip->close();
            throw $ex;
        }
        $zip->close();
        foreach ($staged as $tmp => $target) {
            if (!@rename($tmp, $target)) {
                @copy($tmp, $target);
                @unlink($tmp);
            }
        }
        self::afterChange();
        if ($check['site'] > 0) {
            try {
                Schema::migrate();
                SitePublisher::publish();
            } catch (Throwable $ex) {
                error_log('[Updater] Website neu erzeugen: ' . $ex->getMessage());
            }
        }
        self::log(['action' => 'install', 'from' => $old['version'], 'to' => $check['manifest']['version'], 'files' => count($staged), 'site' => $check['site'], 'backup' => basename($backupFile)]);
        return ['version' => (string)$check['manifest']['version'], 'files' => count($staged), 'site' => $check['site'], 'backup' => basename($backupFile)];
    }

    /** Spielt ein Datei-Backup zurück (überschriebene Dateien wiederherstellen, neu angelegte entfernen) */
    public static function rollback(string $backupName): string
    {
        $file = self::dir('backups') . '/' . basename($backupName);
        if (!preg_match('/^backup-[\d-]+-v[\d.]+\.zip$/', basename($backupName)) || !is_file($file)) throw new RuntimeException('Backup nicht gefunden.');
        $zip = new ZipArchive();
        if ($zip->open($file) !== true) throw new RuntimeException('Backup ist beschädigt.');
        $meta = json_decode((string)$zip->getFromName('backup.json'), true) ?: [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $path = (string)$zip->getNameIndex($i);
            if ($path === 'backup.json' || str_contains($path, '..') || self::matches($path, self::PROTECTED) || !self::matches($path, self::ALLOWED)) continue;
            $target = self::target($path);
            $data = $zip->getFromIndex($i);
            if ($target === null || $data === false) continue;
            file_put_contents("$target.tmp-update", $data);
            if (!@rename("$target.tmp-update", $target)) {
                @copy("$target.tmp-update", $target);
                @unlink("$target.tmp-update");
            }
        }
        $zip->close();
        foreach ((array)($meta['new_files'] ?? []) as $path) {
            if (is_string($path) && !str_contains($path, '..') && self::matches($path, self::ALLOWED) && !self::matches($path, self::PROTECTED)) {
                $t = self::target($path);
                if ($t) @unlink($t);
            }
        }
        self::afterChange();
        try {
            SitePublisher::publish();
        } catch (Throwable $ex) {
            error_log('[Updater] Website neu erzeugen: ' . $ex->getMessage());
        }
        self::log(['action' => 'rollback', 'to' => $meta['version'] ?? '?', 'backup' => basename($file)]);
        return (string)($meta['version'] ?? '?');
    }

    public static function backups(): array
    {
        $files = glob(self::dir('backups') . '/backup-*.zip') ?: [];
        rsort($files);
        return array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f),
            'version' => preg_match('/-v([\d.]+)\.zip$/', $f, $m) ? $m[1] : '?'], $files);
    }

    public static function history(): array
    {
        $f = self::dir('updates') . '/history.json';
        return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    }

    public static function pruneBackups(int $keep = 5): void
    {
        foreach (array_slice(self::backups(), $keep) as $b) @unlink(self::dir('backups') . '/' . $b['name']);
    }

    private static function log(array $entry): void
    {
        $f = self::dir('updates') . '/history.json';
        $h = self::history();
        array_unshift($h, $entry + ['at' => date('c'), 'user' => Auth::user()['name'] ?? '']);
        file_put_contents($f, json_encode(array_slice($h, 0, 30), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private static function afterChange(): void
    {
        if (function_exists('opcache_reset')) @opcache_reset();
        clearstatcache();
    }

    private static function matches(string $path, array $patterns): bool
    {
        foreach ($patterns as $p) if (preg_match($p, $path)) return true;
        return false;
    }

    private static function existingParent(string $dir): string
    {
        while (!is_dir($dir) && $dir !== dirname($dir)) $dir = dirname($dir);
        return $dir;
    }
}
