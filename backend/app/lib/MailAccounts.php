<?php
declare(strict_types=1);

/** Die Postfächer aus app/config.php (info@, marcel@, …) und ihre IMAP-Verbindungen. */
final class MailAccounts
{
    /** @var array<string, Imap> */
    private static array $conn = [];
    /** @var array<string, array> */
    private static array $folders = [];

    /** @return array<string, array> */
    public static function all(): array
    {
        $a = config('mail_accounts', []);
        return is_array($a) ? $a : [];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function label(string $key): string
    {
        return (string)(self::get($key)['label'] ?? $key);
    }

    /** Postfach für Benachrichtigungen und Backups */
    public static function systemKey(): string
    {
        foreach (self::all() as $k => $a) if (!empty($a['system'])) return $k;
        return (string)array_key_first(self::all());
    }

    /** Postfach, dem Formular-Anfragen zugeordnet werden */
    public static function intakeKey(): string
    {
        foreach (self::all() as $k => $a) if (!empty($a['intake'])) return $k;
        return self::systemKey();
    }

    public static function imapConfigured(string $key): bool
    {
        $i = self::get($key)['imap'] ?? [];
        return (string)($i['host'] ?? '') !== '' && !str_contains((string)$i['host'], 'XXXX') && (string)($i['password'] ?? '') !== '';
    }

    /** Eigene Adressen (für „von uns gesendet?“) */
    public static function ownAddresses(): array
    {
        $out = [];
        foreach (self::all() as $a) {
            $out[] = mb_strtolower((string)$a['address']);
            if (!empty($a['imap']['user'])) $out[] = mb_strtolower((string)$a['imap']['user']);
        }
        return array_values(array_unique($out));
    }

    public static function isOwn(string $email): bool
    {
        return in_array(mb_strtolower(trim($email)), self::ownAddresses(), true);
    }

    public static function conn(string $key): Imap
    {
        if (!isset(self::$conn[$key])) {
            self::$conn[$key] = new Imap(self::get($key)['imap'] ?? []);
        }
        return self::$conn[$key];
    }

    public static function folderFor(string $key, string $special): ?string
    {
        self::$folders[$key] ??= self::conn($key)->folders();
        foreach (self::$folders[$key] as $f) {
            if ($f['special'] === $special) return $f['name'];
        }
        return null;
    }

    public static function saveSent(string $key, string $raw): void
    {
        $sent = self::folderFor($key, 'sent');
        if ($sent === null) {
            self::conn($key)->command('CREATE "Sent"');
            unset(self::$folders[$key]);
            $sent = 'Sent';
        }
        self::conn($key)->append($sent, $raw, ['\\Seen']);
    }

    public static function explain(string $msg): string
    {
        $m = mb_strtolower($msg);
        return match (true) {
            str_contains($m, 'authentication failed') || str_contains($m, 'login failed') || str_contains($m, 'invalid credentials')
                => 'Benutzer oder Passwort ist falsch (Benutzer = komplette Mail-Adresse, Passwort = Postfach-Passwort).',
            str_contains($m, 'getaddrinfo') || str_contains($m, 'name or service not known')
                => 'Der Server-Name existiert nicht – im KAS beim Postfach nachsehen (Muster: w01a2b3c.kasserver.com).',
            str_contains($m, 'certificate') || str_contains($m, 'ssl operation failed')
                => 'SSL-Zertifikat passt nicht – genau den Server-Namen aus dem KAS verwenden (…kasserver.com).',
            str_contains($m, 'timed out') || str_contains($m, 'timeout') || str_contains($m, 'connection refused')
                => 'Server nicht erreichbar – Server-Name oder Port prüfen (all-inkl: 993 mit „ssl“).',
            default => $msg,
        };
    }
}
