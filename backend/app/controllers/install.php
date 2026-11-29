<?php
declare(strict_types=1);

/**
 * Einrichtungsassistent – läuft nur, solange es keine app/config.php gibt.
 * Geschützt durch einen Setup-Code aus app/install-secrets.php (steht auch in der LIESMICH-Datei des Pakets).
 */
function install_wizard(): void
{
    header('Cache-Control: no-store');
    $secretsFile = APP_ROOT . '/install-secrets.php';
    $secrets = is_file($secretsFile) ? (require $secretsFile) : null;
    $errors = [];
    $warnings = [];
    $done = null;

    $checks = [
        'PHP 8.1 oder neuer' => version_compare(PHP_VERSION, '8.1', '>='),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'OpenSSL' => extension_loaded('openssl'),
        'mbstring' => extension_loaded('mbstring'),
        'Ordner „app“ beschreibbar' => is_writable(APP_ROOT),
        'Ordner „storage“ beschreibbar' => is_dir(STORAGE_ROOT) ? is_writable(STORAGE_ROOT) : is_writable(dirname(STORAGE_ROOT)),
    ];

    if (!is_array($secrets) || empty($secrets['setup_code'])) {
        render('install', ['title' => 'Einrichtung', 'wide' => true, 'blocked' => true, 'checks' => $checks, 'errors' => [], 'warnings' => [], 'done' => null], 'layout_bare');
        return;
    }

    $f = fn(string $k, string $d = '') => is_post() ? trim((string)($_POST[$k] ?? '')) : $d;

    if (is_post()) {
        Csrf::check();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $f('setup_code')) ?? '');
        $expected = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$secrets['setup_code']) ?? '');
        if (!hash_equals($expected, $code)) $errors[] = 'Der Setup-Code stimmt nicht. Er steht in der Datei LIESMICH.txt im Paket.';
        foreach ($checks as $name => $ok) if (!$ok) $errors[] = "Voraussetzung fehlt: $name.";

        // Datenbank
        $dsn = 'mysql:host=' . ($f('db_host') ?: 'localhost') . ';dbname=' . $f('db_name') . ';charset=utf8mb4';
        $existingUsers = 0; // Neuinstallation über eine bestehende Datenbank: Zugänge und Daten bleiben erhalten
        if (!$errors) {
            if ($f('db_name') === '' || $f('db_user') === '') {
                $errors[] = 'Bitte Datenbank-Name und -Benutzer eintragen (KAS → Datenbanken).';
            } else {
                try {
                    $test = new PDO($dsn, $f('db_user'), (string)($_POST['db_pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
                    try {
                        $existingUsers = (int)$test->query('SELECT COUNT(*) FROM users')->fetchColumn();
                    } catch (PDOException) {
                        $existingUsers = 0;
                    }
                } catch (PDOException $ex) {
                    $m = $ex->getMessage();
                    $errors[] = 'Datenbank: ' . (str_contains($m, 'Access denied') ? 'Benutzer oder Passwort falsch.'
                        : (str_contains($m, 'Unknown database') ? 'Diese Datenbank gibt es nicht – Namen im KAS prüfen.' : $m));
                }
            }
        }

        // Inhaber-Zugang
        if (!$errors && !$existingUsers) {
            if ($f('owner_name') === '' || !filter_var($f('owner_email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'Bitte deinen Namen und eine gültige Login-E-Mail angeben.';
            elseif ($p = Auth::passwordProblem((string)($_POST['owner_pass'] ?? ''))) $errors[] = $p;
            elseif (($_POST['owner_pass'] ?? '') !== ($_POST['owner_pass2'] ?? '')) $errors[] = 'Die beiden Passwörter stimmen nicht überein.';
        }

        // Postfächer
        $server = $f('mail_server');
        $accounts = [];
        $boxes = [
            'info'   => ['label' => 'info@', 'address' => mb_strtolower($f('info_address')), 'pass' => (string)($_POST['info_pass'] ?? ''), 'name' => 'ROOTELIO', 'system' => true, 'intake' => true],
            'marcel' => ['label' => 'marcel@', 'address' => mb_strtolower($f('marcel_address')), 'pass' => (string)($_POST['marcel_pass'] ?? ''), 'name' => trim($f('owner_name') . ' · ROOTELIO')],
        ];
        if (!$errors) {
            if ($server === '' || str_contains(strtoupper($server), 'XXXX')) $errors[] = 'Bitte den Mail-Server aus dem KAS eintragen (Muster: w01a2b3c.kasserver.com).';
            foreach ($boxes as $k => $b) {
                if (!filter_var($b['address'], FILTER_VALIDATE_EMAIL)) { $errors[] = "Adresse für {$b['label']} fehlt oder ist ungültig."; continue; }
                $b['label'] = explode('@', $b['address'])[0] . '@';
                $acc = ['label' => $b['label'], 'address' => $b['address'], 'name' => $b['name']] + ConfigFile::mailServer($server, $b['address'], $b['pass']);
                if (!empty($b['system'])) $acc['system'] = true;
                if (!empty($b['intake'])) $acc['intake'] = true;
                $accounts[$k] = $acc;
                if ($b['pass'] === '') { $warnings[] = "{$b['address']}: kein Passwort – Postfach wird nicht abgeglichen (später unter „Postfächer“ nachtragen)."; continue; }
                if (!$errors && !post('skip_mailcheck')) {
                    try {
                        $accounts[$k]['imap'] = MailAccounts::testLogin($acc['imap']);
                        if ($accounts[$k]['smtp']['password'] !== '') $accounts[$k]['smtp']['password'] = $accounts[$k]['imap']['password'];
                    } catch (Throwable $ex) {
                        $errors[] = "{$b['address']}: " . MailAccounts::explain($ex->getMessage()) . ' (Zum Überspringen unten „Postfach-Prüfung überspringen“ anhaken.)';
                    }
                }
            }
            if ($boxes['info']['pass'] === '') $errors[] = 'Das Passwort für ' . ($boxes['info']['address'] ?: 'info@') . ' wird gebraucht – darüber gehen Benachrichtigungen raus.';
        }

        if (!$errors) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $cfg = [
                'base_url'      => ($https ? 'https://' : 'http://') . $host,
                'env'           => 'production',
                'db'            => ['dsn' => $dsn, 'user' => $f('db_user'), 'password' => (string)($_POST['db_pass'] ?? '')],
                'mail_accounts' => $accounts,
                'setup_token'   => '',
                'cron_token'    => ConfigFile::random(16),
                'intake_token'  => (string)($secrets['intake_token'] ?? ConfigFile::random(24)),
                'app_secret'    => ConfigFile::random(32),
            ];
            try {
                ConfigFile::write($cfg);
                Schema::migrate();
                if ((int)Db::value('SELECT COUNT(*) FROM users') === 0) {
                    $uid = Auth::createUser($f('owner_name'), $f('owner_email'), (string)$_POST['owner_pass'], 'owner', array_keys($accounts));
                    Activity::log('user_create', 'user', $uid, 'Einrichtung', $uid);
                } else {
                    // Neuer app_secret → alte 2FA-Schlüssel sind nicht mehr lesbar: alle richten 2FA beim nächsten Login neu ein
                    Db::run("UPDATE users SET totp_secret = '', totp_enabled = 0, totp_last_step = 0");
                    Activity::log('mfa_reset', 'user', null, 'Neuinstallation – 2FA für alle zurückgesetzt', null);
                }
                @unlink($secretsFile);
                $done = ['cron' => $cfg['base_url'] . '/cron/' . $cfg['cron_token'], 'login' => $cfg['base_url'] . '/login', 'existing' => $existingUsers];
            } catch (Throwable $ex) {
                @unlink(ConfigFile::path()); // halbe Einrichtung nicht stehen lassen
                $errors[] = 'Einrichtung fehlgeschlagen: ' . $ex->getMessage();
            }
        }
    }

    render('install', ['title' => 'Einrichtung', 'wide' => true, 'blocked' => false, 'checks' => $checks, 'errors' => $errors,
        'warnings' => $warnings, 'done' => $done, 'f' => $f], 'layout_bare');
}
