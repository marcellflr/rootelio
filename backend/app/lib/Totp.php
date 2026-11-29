<?php
declare(strict_types=1);

/** Zwei-Faktor per TOTP (RFC 6238) – kompatibel mit Google Authenticator, Aegis, 1Password, Bitwarden … */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        $s = '';
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $b) $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        foreach (str_split($bits, 5) as $chunk) $s .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        return $s; // 32 Zeichen
    }

    public static function base32Decode(string $s): string
    {
        $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s) ?? '');
        $bits = '';
        foreach (str_split($s) as $c) {
            $p = strpos(self::ALPHABET, $c);
            if ($p === false) continue;
            $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $out .= chr(bindec($byte));
        }
        return $out;
    }

    public static function code(string $secret, int $step): string
    {
        $key = self::base32Decode($secret);
        $msg = pack('N2', 0, $step);
        $h = hash_hmac('sha1', $msg, $key, true);
        $o = ord($h[19]) & 0x0f;
        $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
        return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Prüft den Code (±1 Zeitfenster). Gibt den genutzten Zeitschritt zurück oder null. */
    public static function verify(string $secret, string $code, int $lastStep = 0, ?int $time = null): ?int
    {
        $code = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($code) !== 6) return null;
        $now = intdiv($time ?? time(), 30);
        foreach ([0, -1, 1] as $d) {
            $step = $now + $d;
            if ($step <= $lastStep) continue; // Code nicht zweimal verwenden
            if (hash_equals(self::code($secret, $step), $code)) return $step;
        }
        return null;
    }

    public static function uri(string $secret, string $email): string
    {
        return 'otpauth://totp/' . rawurlencode('ROOTELIO Werkbank:' . $email)
            . '?secret=' . $secret . '&issuer=' . rawurlencode('ROOTELIO Werkbank') . '&digits=6&period=30';
    }

    /** Verschlüsselt den Schlüssel für die Datenbank (AES-256-GCM mit app_secret). */
    public static function seal(string $secret): string
    {
        $key = hash('sha256', 'totp|' . config('app_secret', ''), true);
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1:' . base64_encode($iv . $tag . $ct);
    }

    public static function open(string $sealed): string
    {
        if (!str_starts_with($sealed, 'v1:')) return '';
        $raw = base64_decode(substr($sealed, 3), true);
        if ($raw === false || strlen($raw) < 29) return '';
        $key = hash('sha256', 'totp|' . config('app_secret', ''), true);
        $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $pt === false ? '' : $pt;
    }
}
