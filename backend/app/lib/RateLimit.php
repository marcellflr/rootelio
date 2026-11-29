<?php
declare(strict_types=1);

/** Einfaches IP-basiertes Rate-Limit (IP wird nur gehasht gespeichert). */
final class RateLimit
{
    public static function tooMany(string $bucket, int $max, int $windowSeconds): bool
    {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        $count = (int)Db::value(
            'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ip_hash = ? AND created_at > ?',
            [$bucket, client_ip_hash(), $since]
        );
        return $count >= $max;
    }

    public static function hit(string $bucket): void
    {
        Db::insert('rate_limits', ['bucket' => $bucket, 'ip_hash' => client_ip_hash(), 'created_at' => now()]);
        // Aufräumen: Einträge älter als 2 Tage
        if (random_int(1, 50) === 1) {
            Db::run('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 172800)]);
        }
    }

    public static function clear(string $bucket): void
    {
        Db::run('DELETE FROM rate_limits WHERE bucket = ? AND ip_hash = ?', [$bucket, client_ip_hash()]);
    }
}
