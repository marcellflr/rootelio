<?php
declare(strict_types=1);

/**
 * Datenbank-Sicherung im eigenen, portablen Format (gzip, eine JSON-Zeile pro Datensatz):
 * - funktioniert gleich auf MySQL und SQLite, unabhängig vom Hoster,
 * - lässt sich auch in eine neuere Version einspielen (fehlende Spalten bekommen Standardwerte).
 * Läuft nachts über den Cronjob, behält die letzten N Sicherungen. Hochgeladene Bilder sind nicht enthalten.
 */
final class Backup
{
    private const SKIP = ['rate_limits'];
    private const PREFIX = 'rootelio-db-';

    public static function dir(): string
    {
        $dir = STORAGE_ROOT . '/db-backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
            file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    public static function tables(): array
    {
        $names = Db::driver() === 'mysql'
            ? array_map(fn($r) => (string)array_values($r)[0], Db::all('SHOW TABLES'))
            : array_column(Db::all("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"), 'name');
        return array_values(array_diff($names, self::SKIP));
    }

    /** Erstellt eine Sicherung und gibt den Dateinamen zurück */
    public static function create(string $reason = 'manuell'): string
    {
        // Eindeutiger Name – eine Sicherung darf nie eine andere überschreiben (z. B. Sicherheits-Sicherung vor dem Einspielen)
        $base = self::PREFIX . date('Y-m-d-His');
        $name = $base . '.jsonl.gz';
        for ($i = 2; is_file(self::dir() . '/' . $name) || is_file(self::dir() . '/' . $name . '.part'); $i++) {
            $name = $base . '-' . $i . '.jsonl.gz';
        }
        $path = self::dir() . '/' . $name;
        $gz = gzopen($path . '.part', 'wb6');
        if (!$gz) throw new RuntimeException('Backup-Datei konnte nicht angelegt werden (Schreibrechte für storage/ prüfen).');
        $version = (require APP_ROOT . '/version.php')['version'];
        gzwrite($gz, json_encode(['rootelio_backup' => 1, 'version' => $version, 'schema' => (int)Settings::get('schema_version'),
            'driver' => Db::driver(), 'created' => date('c'), 'reason' => $reason]) . "\n");
        $rows = 0;
        foreach (self::tables() as $t) {
            $cols = Db::driver() === 'mysql'
                ? array_column(Db::all("SHOW COLUMNS FROM `$t`"), 'Field')
                : array_column(Db::all("PRAGMA table_info($t)"), 'name');
            gzwrite($gz, json_encode(['table' => $t, 'cols' => $cols], JSON_UNESCAPED_UNICODE) . "\n");
            $st = Db::pdo()->query("SELECT * FROM $t");
            while ($r = $st->fetch(PDO::FETCH_NUM)) {
                gzwrite($gz, json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                $rows++;
            }
        }
        gzwrite($gz, json_encode(['end' => true, 'rows' => $rows]) . "\n");
        gzclose($gz);
        rename($path . '.part', $path);
        Settings::set('backup_last', date('Y-m-d H:i:s'));
        self::prune();
        return $name;
    }

    /** @return list<array{name:string,size:int,time:int}> neueste zuerst */
    public static function list(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/' . self::PREFIX . '*.jsonl.gz') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'time' => (int)filemtime($f)];
        }
        usort($out, fn($a, $b) => strcmp($b['name'], $a['name']));
        return $out;
    }

    public static function path(string $name): ?string
    {
        if (!preg_match('/^' . preg_quote(self::PREFIX, '/') . '[0-9-]+\.jsonl\.gz$/', $name)) return null;
        $p = self::dir() . '/' . $name;
        return is_file($p) ? $p : null;
    }

    public static function prune(): void
    {
        $keep = max(3, (int)Settings::get('backup_keep', '14'));
        foreach (array_slice(self::list(), $keep) as $b) {
            @unlink(self::dir() . '/' . $b['name']);
        }
    }

    /** Liest Kopf und Zeilenzahl ohne einzuspielen */
    public static function inspect(string $path): array
    {
        $gz = gzopen($path, 'rb');
        if (!$gz) throw new RuntimeException('Backup-Datei nicht lesbar.');
        $head = json_decode((string)gzgets($gz, 1 << 20), true);
        $tables = [];
        $cur = null;
        $end = false;
        while (($line = gzgets($gz, 1 << 24)) !== false) {
            $j = json_decode($line, true);
            if (isset($j['table'])) { $cur = $j['table']; $tables[$cur] = 0; continue; }
            if (isset($j['end'])) { $end = true; break; }
            if ($cur !== null) $tables[$cur]++;
        }
        gzclose($gz);
        if (!is_array($head) || empty($head['rootelio_backup'])) throw new RuntimeException('Das ist keine ROOTELIO-Sicherung.');
        if (!$end) throw new RuntimeException('Die Sicherung ist unvollständig (abgebrochen?).');
        return $head + ['tables' => $tables];
    }

    /**
     * Spielt eine Sicherung ein. Vorher wird automatisch der aktuelle Stand gesichert.
     * Alle Tabellen aus der Sicherung werden geleert und neu befüllt; Spalten, die es nicht mehr gibt, werden übersprungen.
     */
    public static function restore(string $path): array
    {
        $info = self::inspect($path);
        if ((int)$info['schema'] > Schema::VERSION) {
            throw new RuntimeException('Die Sicherung stammt aus einer neueren Version (' . $info['version'] . '). Bitte erst das passende Update einspielen.');
        }
        $safety = self::create('vor Wiederherstellung');
        $mysql = Db::driver() === 'mysql';
        $pdo = Db::pdo();
        $existing = array_flip(self::tables());
        if ($mysql) $pdo->exec('SET FOREIGN_KEY_CHECKS = 0'); else $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->beginTransaction();
        $count = 0;
        try {
            $gz = gzopen($path, 'rb');
            gzgets($gz, 1 << 20);
            $table = null;
            $cols = [];
            $map = [];
            $stmt = null;
            while (($line = gzgets($gz, 1 << 24)) !== false) {
                $j = json_decode($line, true);
                if (isset($j['end'])) break;
                if (isset($j['table'])) {
                    $table = isset($existing[$j['table']]) ? $j['table'] : null;
                    if (!$table) continue;
                    $now = $mysql ? array_column(Db::all("SHOW COLUMNS FROM `$table`"), 'Field') : array_column(Db::all("PRAGMA table_info($table)"), 'name');
                    $cols = $j['cols'];
                    $map = array_keys(array_intersect($cols, $now)); // Positionen der Spalten, die es noch gibt
                    $use = array_map(fn($i) => $cols[$i], $map);
                    $pdo->exec("DELETE FROM $table");
                    $stmt = $pdo->prepare("INSERT INTO $table (" . implode(', ', $use) . ') VALUES (' . implode(', ', array_fill(0, count($use), '?')) . ')');
                    continue;
                }
                if (!$table || !is_array($j)) continue;
                $stmt->execute(array_map(fn($i) => $j[$i], $map));
                $count++;
            }
            gzclose($gz);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw new RuntimeException('Wiederherstellung abgebrochen, nichts wurde verändert: ' . $ex->getMessage());
        } finally {
            if ($mysql) $pdo->exec('SET FOREIGN_KEY_CHECKS = 1'); else $pdo->exec('PRAGMA foreign_keys = ON');
        }
        if (!$mysql) {
            // SQLite: Autoincrement-Zähler passen sich automatisch an; MySQL ebenso beim nächsten Insert
        }
        Settings::flush();
        Schema::migrate(); // ältere Sicherung → fehlende Tabellen/Spalten ergänzen
        return ['rows' => $count, 'safety' => $safety, 'info' => $info];
    }

    /** Nächtliche Sicherung über den Cronjob (ab 2 Uhr, einmal pro Tag) – oder nachholen, wenn die letzte zu alt ist */
    public static function maybeRun(bool $fromCron): ?string
    {
        $last = Settings::get('backup_last');
        $age = $last ? time() - strtotime($last) : PHP_INT_MAX;
        $due = $fromCron ? ((int)date('G') >= 2 && substr($last, 0, 10) !== date('Y-m-d')) : $age > 3 * 86400;
        if (!$due) return null;
        $name = self::create($fromCron ? 'nachts (Cronjob)' : 'automatisch beim Öffnen');
        if ($fromCron && Settings::get('backup_mail') === '1' && date('N') === '1' && Settings::get('backup_mail_week') !== date('o-W')) {
            Settings::set('backup_mail_week', date('o-W'));
            self::mail($name);
        }
        return $name;
    }

    public static function mail(string $name): bool
    {
        $to = Settings::get('backup_mail_to') ?: (string)config('notify_email', '');
        $p = self::path($name);
        if (!$to || !$p || filesize($p) > 15 * 1024 * 1024) return false;
        return Mailer::send(MailAccounts::systemKey(), $to, 'Wöchentliche Sicherung ROOTELIO Werkbank – ' . date('d.m.Y'),
            "Anbei die aktuelle Datenbank-Sicherung.\n\nBitte gut aufbewahren – sie enthält Kunden- und Geschäftsdaten.\n"
            . "Wiederherstellen: Werkbank → System → Backups.\n",
            ['attachments' => [['name' => $name, 'type' => 'application/gzip', 'data' => (string)file_get_contents($p)]], 'save_sent' => false]);
    }

    public static function humanSize(int $b): string
    {
        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
    }
}
