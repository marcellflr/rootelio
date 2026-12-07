<?php
declare(strict_types=1);

/* ───────────── Team & Rechte ───────────── */

function team_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'team.manage');
    $users = Db::all('SELECT * FROM users ORDER BY active DESC, name');
    render('system/team', ['title' => 'Team & Rechte', 'u' => $u, 'users' => $users]);
}

function team_edit(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'team.manage');
    $edit = $id === 'neu' ? null : Db::one('SELECT * FROM users WHERE id = ?', [(int)$id]);
    if ($id !== 'neu' && !$edit) abort(404);
    $error = '';
    $tempPassword = $_SESSION['temp_pw'] ?? null;
    unset($_SESSION['temp_pw']);

    if (is_post()) {
        Csrf::check();
        $role = array_key_exists(post('role'), Perm::ROLES) ? post('role') : 'support';
        $boxes = array_values(array_intersect(array_keys(MailAccounts::all()), (array)($_POST['mailboxes'] ?? [])));
        $isSelf = $edit && (int)$edit['id'] === (int)$u['id'];
        $owners = (int)Db::value("SELECT COUNT(*) FROM users WHERE role = 'owner' AND active = 1");

        if (post('do') === 'reset_password' && $edit) {
            $pw = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
            Db::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], (int)$edit['id']);
            Activity::log('password_reset', 'user', (int)$edit['id'], $edit['email']);
            $_SESSION['temp_pw'] = $pw;
            redirect('team/' . $edit['id']);
        }
        if (post('do') === 'reset_2fa' && $edit) {
            Db::update('users', ['totp_secret' => '', 'totp_enabled' => 0, 'totp_last_step' => 0], (int)$edit['id']);
            Activity::log('mfa_reset', 'user', (int)$edit['id'], $edit['email']);
            flash('2FA zurückgesetzt. ' . $edit['name'] . ' richtet sie bei der nächsten Anmeldung neu ein.');
            redirect('team/' . $edit['id']);
        }

        if (post('name') === '' || !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
            $error = 'Bitte Name und gültige E-Mail angeben.';
        } elseif (Db::value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [mb_strtolower(post('email')), (int)($edit['id'] ?? 0)])) {
            $error = 'Diese E-Mail-Adresse hat schon einen Zugang.';
        } elseif ($isSelf && ($role !== 'owner' || !post('active'))) {
            $error = 'Du kannst dir nicht selbst die Inhaber-Rolle nehmen oder dich deaktivieren.';
        } elseif ($edit && $edit['role'] === 'owner' && $role !== 'owner' && $owners <= 1) {
            $error = 'Es muss mindestens einen aktiven Inhaber geben.';
        } elseif (!$edit) {
            $pw = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
            $nid = Auth::createUser(post('name'), post('email'), $pw, $role, $boxes);
            Activity::log('user_create', 'user', $nid, post('email') . ' (' . Perm::ROLES[$role] . ')');
            $_SESSION['temp_pw'] = $pw;
            redirect('team/' . $nid);
        } else {
            Db::update('users', ['name' => post('name'), 'email' => mb_strtolower(post('email')), 'role' => $role,
                'mailboxes' => implode(',', $boxes), 'active' => post('active') ? 1 : 0], (int)$edit['id']);
            Activity::log('user_update', 'user', (int)$edit['id'], post('email') . ' (' . Perm::ROLES[$role] . ')');
            flash('Gespeichert.');
            redirect('team');
        }
    }
    render('system/team_edit', ['title' => $edit ? $edit['name'] : 'Neuer Zugang', 'u' => $u, 'edit' => $edit,
        'error' => $error, 'tempPassword' => $tempPassword]);
}

/* ───────────── Einstellungen ───────────── */

function system_settings(): void
{
    $u = Auth::require();
    Perm::require($u, 'settings.manage');
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'settings') {
            Settings::set('notify_new_ticket', post('notify_new_ticket') ? '1' : '0');
            Settings::set('notify_reply', post('notify_reply') ? '1' : '0');
            Settings::set('anonymize_months', (string)max(3, min(60, (int)post('anonymize_months'))));
            Settings::set('ignore_senders', (string)post('ignore_senders'));
            Settings::set('backup_mail', post('backup_mail') ? '1' : '0');
            Settings::set('backup_mail_to', filter_var(post('backup_mail_to'), FILTER_VALIDATE_EMAIL) ? post('backup_mail_to') : '');
            Activity::log('settings', '', null, 'Allgemein');
        } elseif (post('do') === 'snippet_save') {
            $sid = (int)post('id');
            $data = ['title' => post('title'), 'body' => (string)($_POST['body'] ?? ''), 'sort' => (int)post('sort')];
            if ($data['title'] !== '' && trim($data['body']) !== '') {
                $sid ? Db::update('snippets', $data, $sid) : Db::insert('snippets', $data);
            }
            Activity::log('settings', '', null, 'Textbaustein ' . $data['title']);
        } elseif (post('do') === 'snippet_delete') {
            Db::delete('snippets', (int)post('id'));
        }
        flash('Gespeichert.');
        redirect('einstellungen');
    }
    render('system/settings', ['title' => 'Einstellungen', 'u' => $u, 'snippets' => Db::all('SELECT * FROM snippets ORDER BY sort, id')]);
}

function system_mail(): void
{
    $u = Auth::require();
    Perm::require($u, 'settings.manage');
    $result = null;
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'password') {
            $key = post('account');
            $cfg = $GLOBALS['config'];
            if (!isset($cfg['mail_accounts'][$key])) abort(404);
            $pw = (string)($_POST['password'] ?? '');
            $acc = $cfg['mail_accounts'][$key];
            $server = $acc['imap']['host'] . ((int)$acc['imap']['port'] !== 993 ? ':' . $acc['imap']['port'] : '');
            $login = post('login') ?: $acc['address'];
            $new = array_replace($acc, ConfigFile::mailServer(post('server') ?: $server, $login, $pw));
            try {
                $new['imap'] = MailAccounts::testLogin($new['imap']);
                if (($new['smtp']['password'] ?? '') !== '') $new['smtp']['password'] = $new['imap']['password'];
            } catch (Throwable $ex) {
                flash($acc['address'] . ': ' . MailAccounts::explain($ex->getMessage()), 'error');
                redirect('postfaecher');
            }
            $cfg['mail_accounts'][$key] = $new;
            ConfigFile::write($cfg);
            Settings::set("mail_error_$key", '');
            Settings::set("mail_paused_$key", '0');
            Activity::log('settings', '', null, 'Postfach-Zugang ' . $acc['address']);
            flash($acc['address'] . ' ist verbunden.');
            redirect('postfaecher');
        }
        Settings::set('mail_sync_at', '0');
        $result = MailSync::runAll(true);
    }
    $accounts = [];
    foreach (MailAccounts::all() as $k => $a) {
        $accounts[$k] = $a + [
            'configured' => MailAccounts::imapConfigured($k), 'error' => Settings::get("mail_error_$k"),
            'tickets' => (int)Db::value('SELECT COUNT(*) FROM tickets WHERE account = ?', [$k]),
        ];
    }
    render('system/mail', ['title' => 'Postfächer', 'u' => $u, 'accounts' => $accounts, 'result' => $result,
        'lastSync' => (int)Settings::get('mail_sync_at', '0'), 'cronLast' => Settings::get('cron_last')]);
}

function system_backups(): void
{
    $u = Auth::require();
    Perm::require($u, 'backups.manage');
    if (is_post()) {
        Csrf::check();
        try {
            $name = Backup::create('manuell');
            Activity::log('backup', '', null, $name);
            flash('Sicherung erstellt: ' . $name);
        } catch (Throwable $ex) {
            flash('Sicherung fehlgeschlagen: ' . $ex->getMessage(), 'error');
        }
        redirect('backups');
    }
    render('system/backups', ['title' => 'Backups', 'u' => $u, 'backups' => Backup::list()]);
}

function system_backup_download(): void
{
    $u = Auth::require();
    Perm::require($u, 'backups.manage');
    $p = Backup::path(get('datei'));
    if (!$p) abort(404);
    Activity::log('backup', '', null, 'Download ' . basename($p));
    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . basename($p) . '"');
    header('Content-Length: ' . filesize($p));
    readfile($p);
    exit;
}

function system_activity(): void
{
    $u = Auth::require();
    Perm::require($u, 'activity.view');
    $rows = Db::all('SELECT a.*, u.name AS user_name FROM activity a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300');
    render('system/activity', ['title' => 'Protokoll', 'u' => $u, 'rows' => $rows]);
}

/* ───────────── Schnittstellen ───────────── */

/** Website-Formular → Ticket. Authentifiziert über gemeinsamen Token (Header X-Intake-Token). */
function api_intake(): void
{
    header('Content-Type: application/json; charset=utf-8');
    $expected = (string)config('intake_token', '');
    $sent = (string)($_SERVER['HTTP_X_INTAKE_TOKEN'] ?? '');
    if (strlen($expected) < 32 || !hash_equals($expected, $sent)) {
        http_response_code(403);
        exit('{"ok":false,"error":"forbidden"}');
    }
    $d = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($d)) {
        http_response_code(400);
        exit('{"ok":false,"error":"bad_request"}');
    }
    $s = fn($k, $max) => mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)($d[$k] ?? ''))), 0, $max);
    $email = mb_strtolower($s('email', 190));
    $message = mb_substr(trim((string)($d['message'] ?? '')), 0, 5000);
    if ($s('name', 150) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        http_response_code(422);
        exit('{"ok":false,"error":"invalid"}');
    }
    $topic = $s('topic', 80);
    $t = Tickets::create(['account' => MailAccounts::intakeKey(), 'source' => 'form',
        'subject' => 'Anfrage über rootelio.de' . ($topic !== '' ? ' – ' . $topic : ''),
        'topic' => $topic, 'name' => $s('name', 150), 'email' => $email, 'phone' => $s('phone', 60), 'company' => $s('company', 150)]);
    Tickets::addMessage((int)$t['id'], ['account' => $t['account'], 'direction' => 'in', 'from_name' => $t['name'],
        'from_email' => $email, 'subject' => $t['subject'], 'body' => $message, 'message_id' => '<local-form-' . $t['ref'] . '>']);
    Tickets::event((int)$t['id'], 'system', 'Über das Kontaktformular der Website eingegangen');
    Activity::log('ticket_create', 'ticket', (int)$t['id'], $t['ref'] . ' (Formular)', null);
    Notify::newTicket($t);
    echo json_encode(['ok' => true, 'ref' => $t['ref']]);
}

/** Cronjob (KAS → Tools → Cronjobs, alle 10 Minuten) */
function cron_run(string $token): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    $expected = (string)config('cron_token', '');
    if (strlen($expected) < 16 || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit("forbidden\n");
    }
    @set_time_limit(240);
    $out = ['zeit' => date('c')];
    Settings::set('cron_last', now());
    $out['postfaecher'] = MailSync::runAll();
    try {
        if (date('H') === '03' || Settings::get('anonymize_day') !== date('Y-m-d')) {
            Settings::set('anonymize_day', date('Y-m-d'));
            $out['anonymisiert'] = Tickets::anonymizeOld();
            if ($n = Leads::purgeOld()) $out['akquise_geloescht'] = $n;
            if ($n = Care::ensureReports()) $out['monatsberichte'] = $n;
            Db::run('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 2 * 86400)]);
        }
        if ($b = Backup::maybeRun(true)) $out['backup'] = $b;
        if ($n = Invoices::runReminders()) $out['erinnerungen'] = $n;
        if ($n = Bookings::runReminders()) $out['termin_erinnerungen'] = $n;
        if ($n = Care::runDue()) $out['betreuung_geprueft'] = $n;
        if (CalDav::configured()) { CalDav::busy(true); $out['kalender'] = Settings::get('caldav_error', '') ?: 'ok'; }
    } catch (Throwable $ex) {
        $out['fehler'] = $ex->getMessage();
        http_response_code(500);
    }
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}
