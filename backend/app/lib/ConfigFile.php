<?php
declare(strict_types=1);

/** Schreibt app/config.php – genutzt vom Einrichtungsassistenten und beim Ändern von Postfach-Passwörtern. */
final class ConfigFile
{
    public static function path(): string
    {
        return getenv('WERKBANK_CONFIG') ?: APP_ROOT . '/config.php';
    }

    public static function write(array $cfg): void
    {
        $php = "<?php\n// ROOTELIO Werkbank – Konfiguration. Erstellt am " . date('d.m.Y H:i') . ".\n"
            . "// Enthält Passwörter: nicht weitergeben, nicht ins Git. app_secret NIE ändern (sonst ist jede 2FA ungültig).\n"
            . 'return ' . var_export($cfg, true) . ";\n";
        $tmp = self::path() . '.tmp';
        if (@file_put_contents($tmp, $php, LOCK_EX) === false) {
            throw new RuntimeException('app/config.php konnte nicht geschrieben werden – Schreibrechte für den Ordner „app“ prüfen.');
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, self::path())) {
            @unlink($tmp);
            throw new RuntimeException('app/config.php konnte nicht gespeichert werden.');
        }
        if (function_exists('opcache_invalidate')) @opcache_invalidate(self::path(), true);
        $GLOBALS['config'] = $cfg;
    }

    /** Server-Angabe „host“ oder „host:port“ → IMAP- und SMTP-Einstellungen */
    public static function mailServer(string $server, string $user, string $password): array
    {
        $host = $server;
        $port = null;
        if (preg_match('/^(.+):(\d+)$/', $server, $m)) {
            $host = $m[1];
            $port = (int)$m[2];
        }
        // Nur für lokale Tests: unverschlüsselter IMAP-Port auf localhost
        $plain = $port !== null && $port !== 993 && in_array($host, ['127.0.0.1', 'localhost'], true);
        return [
            'imap' => ['host' => $host, 'port' => $port ?? 993, 'encryption' => $plain ? 'none' : 'ssl', 'user' => $user, 'password' => $password],
            'smtp' => ['host' => $host, 'port' => 465, 'encryption' => 'ssl', 'user' => $user, 'password' => $plain ? '' : $password],
        ];
    }

    public static function random(int $bytes = 24): string
    {
        return bin2hex(random_bytes($bytes));
    }
}
