<?php
declare(strict_types=1);

/**
 * Anmeldung in zwei Schritten: Passwort, dann 2FA-Code.
 * Wer noch keine 2FA eingerichtet hat, wird nach dem Passwort direkt zur Einrichtung geschickt
 * und kommt vorher an nichts anderes heran.
 */
final class Auth
{
    private const IDLE_TIMEOUT = 8 * 3600;
    private static ?array $user = null;

    public static function user(): ?array
    {
        $id = $_SESSION['uid'] ?? null;
        if (!$id || empty($_SESSION['mfa'])) return null;
        if (time() - (int)($_SESSION['seen'] ?? 0) > self::IDLE_TIMEOUT) {
            self::logout();
            return null;
        }
        $_SESSION['seen'] = time();
        if (self::$user === null || (int)self::$user['id'] !== (int)$id) {
            self::$user = Db::one('SELECT * FROM users WHERE id = ? AND active = 1', [$id]);
            // 2FA zurückgesetzt (z. B. durch Inhaber oder Neuinstallation) → laufende Sitzung beenden
            if (self::$user && !(int)self::$user['totp_enabled']) self::$user = null;
            if (!self::$user) {
                self::logout();
                return null;
            }
        }
        return self::$user;
    }

    public static function require(): array
    {
        $u = self::user();
        if (!$u) {
            if (!empty($_SESSION['pending_uid'])) redirect('login/2fa');
            redirect('login');
        }
        return $u;
    }

    /** Schritt 1: Passwort. true = weiter zu 2FA (Prüfung oder Einrichtung). */
    public static function attemptPassword(string $email, string $password): bool
    {
        $u = Db::one('SELECT * FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))]);
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($password, $hash) || !$u) return false;
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Db::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], (int)$u['id']);
        }
        session_regenerate_id(true);
        $_SESSION = ['pending_uid' => (int)$u['id'], 'pending_at' => time()];
        return true;
    }

    public static function pendingUser(): ?array
    {
        $id = $_SESSION['pending_uid'] ?? null;
        if (!$id || time() - (int)($_SESSION['pending_at'] ?? 0) > 600) return null;
        return Db::one('SELECT * FROM users WHERE id = ? AND active = 1', [$id]);
    }

    /** Schritt 2: Code prüfen. Bei Einrichtung wird der Schlüssel aus der Sitzung übergeben. */
    public static function attemptCode(array $u, string $code, ?string $newSecret = null): bool
    {
        $secret = $newSecret ?? Totp::open((string)$u['totp_secret']);
        if ($secret === '') return false;
        $step = Totp::verify($secret, $code, $newSecret ? 0 : (int)$u['totp_last_step']);
        if ($step === null) return false;
        $data = ['totp_last_step' => $step, 'last_login_at' => now()];
        if ($newSecret) {
            $data['totp_secret'] = Totp::seal($newSecret);
            $data['totp_enabled'] = 1;
        }
        Db::update('users', $data, (int)$u['id']);
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int)$u['id'], 'mfa' => 1, 'seen' => time()];
        Activity::log($newSecret ? 'mfa_setup' : 'login', 'user', (int)$u['id'], '', (int)$u['id']);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        self::$user = null;
        if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    }

    public static function createUser(string $name, string $email, string $password, string $role, array $mailboxes): int
    {
        return Db::insert('users', [
            'name'          => $name,
            'email'         => mb_strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => array_key_exists($role, Perm::ROLES) ? $role : 'support',
            'mailboxes'     => implode(',', $mailboxes),
            'created_at'    => now(),
        ]);
    }

    /** Passwortregeln: lang statt kompliziert */
    public static function passwordProblem(string $pw): ?string
    {
        if (mb_strlen($pw) < 12) return 'Das Passwort braucht mindestens 12 Zeichen.';
        if (in_array(mb_strtolower($pw), ['passwort1234', 'password1234', '123456789012', 'rootelio1234'], true)) return 'Dieses Passwort ist zu leicht zu erraten.';
        return null;
    }
}
