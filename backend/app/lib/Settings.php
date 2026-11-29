<?php
declare(strict_types=1);

/** Key-Value-Einstellungen (nicht geheim). */
final class Settings
{
    private static ?array $cache = null;

    public const DEFAULTS = [
        'notify_new_ticket'   => '1',
        'notify_reply'        => '1',
        'anonymize_months'    => '12',
        'ignore_senders'      => "noreply\nno-reply\nmailer-daemon\nnotifications@github.com",
        'backup_keep'         => '14',
        'backup_mail'         => '0',
        'backup_mail_to'      => '',
    ];

    public static function get(string $name, ?string $default = null): string
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::all('SELECT name, value FROM settings') as $r) {
                self::$cache[$r['name']] = (string)$r['value'];
            }
        }
        return self::$cache[$name] ?? $default ?? (self::DEFAULTS[$name] ?? '');
    }

    public static function set(string $name, string $value): void
    {
        $exists = Db::value('SELECT COUNT(*) FROM settings WHERE name = ?', [$name]);
        if ($exists) {
            Db::run('UPDATE settings SET value = ? WHERE name = ?', [$value, $name]);
        } else {
            Db::run('INSERT INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
        }
        if (self::$cache !== null) self::$cache[$name] = $value;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
