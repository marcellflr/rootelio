<?php
declare(strict_types=1);

function robots(): void
{
    header('Content-Type: text/plain');
    echo "User-agent: *\nDisallow: /\n";
}

/** Erstinstallation: Tabellen anlegen und ersten Inhaber-Zugang erstellen (nur mit setup_token) */
function auth_setup(): void
{
    $token = (string)config('setup_token', '');
    $error = '';
    $hasUsers = false;
    try {
        $hasUsers = (int)Db::value('SELECT COUNT(*) FROM users') > 0;
    } catch (PDOException) {
    }
    if ($hasUsers) abort(404, 'Die Einrichtung ist bereits abgeschlossen.');
    if (strlen($token) < 12) abort(403, 'Setup ist gesperrt: In app/config.php einen setup_token (mind. 12 Zeichen) setzen.');

    if (is_post()) {
        Csrf::check();
        $pw = (string)($_POST['password'] ?? '');
        if (!hash_equals($token, (string)post('token'))) {
            $error = 'Der Setup-Token stimmt nicht.';
        } elseif (post('name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
            $error = 'Bitte Name und eine gültige E-Mail-Adresse angeben.';
        } elseif ($p = Auth::passwordProblem($pw)) {
            $error = $p;
        } else {
            Schema::migrate();
            $id = Auth::createUser(post('name'), post('email'), $pw, 'owner', array_keys(MailAccounts::all()));
            Activity::log('user_create', 'user', $id, 'Erstinstallation', $id);
            flash('Fertig! Melde dich jetzt an und richte die Zwei-Faktor-Anmeldung ein. Danach den setup_token in app/config.php leeren.');
            redirect('login');
        }
    }
    render('auth/setup', ['title' => 'Einrichtung', 'error' => $error], 'layout_bare');
}

function auth_login(): void
{
    if (Auth::user()) redirect('');
    $error = '';
    if (is_post()) {
        Csrf::check();
        if (RateLimit::tooMany('login', 6, 900)) {
            $error = 'Zu viele Versuche. Bitte warte 15 Minuten.';
        } elseif (Auth::attemptPassword(post('email'), (string)($_POST['password'] ?? ''))) {
            RateLimit::clear('login');
            redirect('login/2fa');
        } else {
            RateLimit::hit('login');
            $error = 'E-Mail oder Passwort ist falsch.';
        }
    }
    render('auth/login', ['title' => 'Anmelden', 'error' => $error, 'email' => post('email')], 'layout_bare');
}

function auth_2fa(): void
{
    $u = Auth::pendingUser();
    if (!$u) redirect('login');
    $setup = !(int)$u['totp_enabled'];
    if ($setup && empty($_SESSION['new_totp'])) $_SESSION['new_totp'] = Totp::newSecret();
    $error = '';
    if (is_post()) {
        Csrf::check();
        if (RateLimit::tooMany('mfa', 6, 900)) {
            $error = 'Zu viele Versuche. Bitte warte 15 Minuten.';
        } elseif (Auth::attemptCode($u, post('code'), $setup ? $_SESSION['new_totp'] : null)) {
            RateLimit::clear('mfa');
            if ($setup) flash('Zwei-Faktor-Anmeldung ist eingerichtet. Ab jetzt brauchst du bei jeder Anmeldung einen Code aus der App.');
            redirect('');
        } else {
            RateLimit::hit('mfa');
            $error = 'Der Code stimmt nicht. Achte darauf, dass die Uhrzeit auf deinem Handy stimmt.';
        }
    }
    $secret = $setup ? (string)$_SESSION['new_totp'] : '';
    render('auth/2fa', [
        'title' => 'Zwei-Faktor-Anmeldung', 'error' => $error, 'setup' => $setup, 'user' => $u,
        'secret' => $secret, 'uri' => $setup ? Totp::uri($secret, $u['email']) : '',
    ], 'layout_bare');
}

function auth_logout(): void
{
    Csrf::check();
    Auth::logout();
    redirect('login');
}

function auth_account(): void
{
    $u = Auth::require();
    $error = '';
    if (is_post() && post('do') === 'reset_2fa') {
        Csrf::check();
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) {
            flash('Das Passwort stimmt nicht – Zwei-Faktor wurde nicht zurückgesetzt.', 'error');
            redirect('konto');
        }
        Db::update('users', ['totp_secret' => '', 'totp_enabled' => 0, 'totp_last_step' => 0], (int)$u['id']);
        Activity::log('mfa_reset', 'user', (int)$u['id'], 'Selbst neu eingerichtet');
        Auth::logout();
        flash('Melde dich jetzt an – danach richtest du die Zwei-Faktor-App neu ein.');
        redirect('login');
    }
    if (is_post()) {
        Csrf::check();
        $current = (string)($_POST['current'] ?? '');
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify($current, $u['password_hash'])) {
            $error = 'Das aktuelle Passwort stimmt nicht.';
        } elseif ($p = Auth::passwordProblem($new)) {
            $error = $p;
        } elseif ($new !== (string)($_POST['repeat'] ?? '')) {
            $error = 'Die beiden neuen Passwörter stimmen nicht überein.';
        } else {
            Db::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], (int)$u['id']);
            Activity::log('user_update', 'user', (int)$u['id'], 'Eigenes Passwort geändert');
            flash('Passwort geändert.');
            redirect('konto');
        }
    }
    render('auth/account', ['title' => 'Mein Konto', 'u' => $u, 'error' => $error]);
}
