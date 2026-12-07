<?php
declare(strict_types=1);

function dashboard(): void
{
    $u = Auth::require();
    try {
        MailSync::maybeRun();
    } catch (Throwable $ex) {
        error_log('[Sync] ' . $ex->getMessage());
    }
    try {
        Backup::maybeRun(false);
    } catch (Throwable $ex) {
        error_log('[Backup] ' . $ex->getMessage());
    }
    [$scope, $params] = Perm::ticketScope($u);
    $base = "SELECT t.*, u.name AS assignee_name FROM tickets t LEFT JOIN users u ON u.id = t.assignee_id WHERE $scope";
    $mine = Db::all("$base AND t.assignee_id = ? AND t.status IN ('new','open','meeting','offer') AND (t.snooze_until IS NULL OR t.snooze_until <= ?) ORDER BY t.unread DESC, t.last_activity_at DESC LIMIT 20", [...$params, $u['id'], date('Y-m-d')]);
    $unassigned = Db::all("$base AND t.assignee_id IS NULL AND t.status IN ('new','open','meeting','offer') ORDER BY t.last_activity_at DESC LIMIT 20", $params);
    $due = Db::all("$base AND t.snooze_until IS NOT NULL AND t.snooze_until <= ? AND t.status IN ('new','open','meeting','offer') ORDER BY t.snooze_until LIMIT 20", [...$params, date('Y-m-d')]);
    [$pscope, $pparams] = Perm::projectScope($u);
    $projects = Db::all("SELECT p.*, c.company AS c_company, c.name AS c_name,
        (SELECT COUNT(*) FROM project_tasks k WHERE k.project_id = p.id AND k.done = 0) AS open_tasks
        FROM projects p LEFT JOIN customers c ON c.id = p.customer_id WHERE $pscope AND p.phase <> 'done' ORDER BY p.updated_at DESC LIMIT 12", $pparams);
    $tasks = Db::all("SELECT k.*, p.title AS project_title, p.ref AS project_ref FROM project_tasks k JOIN projects p ON p.id = k.project_id
        WHERE k.assignee_id = ? AND k.done = 0 ORDER BY (k.due_date IS NULL), k.due_date LIMIT 15", [$u['id']]);
    $mailErrors = [];
    if (Perm::can($u, 'settings.manage')) {
        foreach (array_keys(MailAccounts::all()) as $k) {
            if ($err = Settings::get("mail_error_$k")) $mailErrors[$k] = $err;
            elseif (!MailAccounts::imapConfigured($k)) $mailErrors[$k] = 'Postfach ist noch nicht eingerichtet (app/config.php).';
        }
    }
    $appointments = Perm::can($u, 'bookings.manage') ? Db::all("SELECT * FROM bookings WHERE status = 'booked' AND starts_at >= ? ORDER BY starts_at LIMIT 6", [date('Y-m-d H:i:s', time() - 3600)]) : [];
    $leadDue = Perm::can($u, 'leads.manage') ? Leads::due() : [];
    render('dashboard', compact('u', 'mine', 'unassigned', 'due', 'projects', 'tasks', 'mailErrors', 'appointments', 'leadDue') + ['title' => 'Übersicht']);
}

function tickets_index(): void
{
    $u = Auth::require();
    MailSync::maybeRun();
    [$scope, $params] = Perm::ticketScope($u);
    $where = [$scope];
    $view = get('ansicht', 'offen');
    if ($view === 'offen') $where[] = "t.status IN ('new','open','meeting','offer') AND (t.snooze_until IS NULL OR t.snooze_until <= '" . date('Y-m-d') . "')";
    elseif ($view === 'wiedervorlage') $where[] = "t.snooze_until > '" . date('Y-m-d') . "' AND t.status IN ('new','open','meeting','offer')";
    elseif ($view === 'mir') { $where[] = "t.assignee_id = ? AND t.status IN ('new','open','meeting','offer')"; $params[] = $u['id']; }
    elseif ($view === 'unbeantwortet') $where[] = "t.status IN ('new','open','meeting','offer') AND (t.last_out_at IS NULL OR t.last_in_at > t.last_out_at)";
    elseif ($view === 'abgeschlossen') $where[] = "t.status IN ('won','lost','no_need')";
    if (($st = get('status')) !== '' && isset(TICKET_STATUSES[$st])) { $where[] = 't.status = ?'; $params[] = $st; }
    if (($acc = get('postfach')) !== '' && MailAccounts::get($acc)) { $where[] = 't.account = ?'; $params[] = $acc; }
    if (($q = get('q')) !== '') {
        $where[] = '(t.ref LIKE ? OR t.subject LIKE ? OR t.name LIKE ? OR t.email LIKE ? OR t.company LIKE ?)';
        array_push($params, ...array_fill(0, 5, '%' . $q . '%'));
    }
    $tickets = Db::all('SELECT t.*, u.name AS assignee_name FROM tickets t LEFT JOIN users u ON u.id = t.assignee_id WHERE '
        . implode(' AND ', $where) . ' ORDER BY t.unread DESC, t.last_activity_at DESC LIMIT 300', $params);
    render('tickets/index', ['title' => 'Tickets', 'u' => $u, 'tickets' => $tickets, 'view' => $view,
        'accounts' => array_intersect_key(MailAccounts::all(), array_flip(Perm::mailboxes($u)))]);
}

/** Ticket von Hand anlegen (z. B. nach einem Anruf) */
function tickets_new(): void
{
    $u = Auth::require();
    Perm::require($u, 'tickets.create');
    $accounts = Perm::mailboxes($u) ?: [MailAccounts::intakeKey()];
    $error = '';
    if (is_post()) {
        Csrf::check();
        $acc = in_array(post('account'), $accounts, true) ? post('account') : $accounts[0];
        if (post('name') === '' && post('email') === '') {
            $error = 'Bitte mindestens Name oder E-Mail angeben.';
        } elseif (post('email') !== '' && !filter_var(post('email'), FILTER_VALIDATE_EMAIL)) {
            $error = 'Die E-Mail-Adresse sieht nicht gültig aus.';
        } else {
            $t = Tickets::create(['account' => $acc, 'source' => post('source') === 'other' ? 'other' : 'phone',
                'subject' => post('subject') ?: 'Anruf', 'name' => post('name'), 'email' => post('email'),
                'phone' => post('phone'), 'company' => post('company'), 'assignee_id' => (int)$u['id']]);
            Db::update('tickets', ['unread' => 0], (int)$t['id']);
            if (post('note') !== '') Tickets::event((int)$t['id'], 'note', post('note'), (int)$u['id']);
            Tickets::event((int)$t['id'], 'system', 'Von Hand angelegt', (int)$u['id']);
            Activity::log('ticket_create', 'ticket', (int)$t['id'], $t['ref']);
            redirect('tickets/' . $t['id']);
        }
    }
    render('tickets/new', ['title' => 'Neues Ticket', 'u' => $u, 'accounts' => $accounts, 'error' => $error]);
}

function ticket_or_404(array $u, int $id): array
{
    $t = Db::one('SELECT * FROM tickets WHERE id = ?', [$id]);
    if (!$t || !Perm::canSeeTicket($u, $t)) abort(404, 'Dieses Ticket gibt es nicht – oder es ist für dich nicht freigegeben.');
    return $t;
}

function tickets_show(string $id): void
{
    $u = Auth::require();
    $t = ticket_or_404($u, (int)$id);
    if ((int)$t['unread'] === 1) Db::update('tickets', ['unread' => 0], (int)$t['id']);
    $timeline = Tickets::timeline((int)$t['id']);
    $files = Db::all("SELECT id, name, size, created_at FROM files WHERE owner_type = 'ticket' AND owner_id = ? ORDER BY id DESC", [$t['id']]);
    // Zum Anhängen: Dateien des Tickets und – falls verknüpft – des Projekts (z. B. festgeschriebene Verträge)
    $attachables = $files;
    if ($t['project_id']) {
        foreach (Db::all("SELECT id, name, size, created_at FROM files WHERE owner_type = 'project' AND owner_id = ? ORDER BY id DESC", [$t['project_id']]) as $pf) $attachables[] = $pf + ['project' => 1];
    }
    $users = Db::all('SELECT id, name, role FROM users WHERE active = 1 ORDER BY name');
    $customer = $t['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$t['customer_id']]) : null;
    $project = $t['project_id'] ? Db::one('SELECT id, ref, title FROM projects WHERE id = ?', [$t['project_id']]) : null;
    $others = $t['email'] !== '' ? Db::all('SELECT * FROM tickets WHERE email = ? AND id <> ? ORDER BY id DESC LIMIT 10', [$t['email'], $t['id']]) : [];
    $others = array_values(array_filter($others, fn($o) => Perm::canSeeTicket($u, $o)));
    $snippets = Db::all('SELECT * FROM snippets ORDER BY sort, id');
    $sendable = Perm::sendableAccounts($u);
    render('tickets/show', compact('u', 't', 'timeline', 'files', 'attachables', 'users', 'customer', 'project', 'others', 'snippets', 'sendable') + [
        'title' => $t['ref'] . ' · ' . $t['subject'],
        'replySubject' => (str_starts_with(mb_strtolower($t['subject']), 're:') ? $t['subject'] : 'Re: ' . $t['subject']),
    ]);
}

function tickets_action(string $id): void
{
    $u = Auth::require();
    Csrf::check();
    $t = ticket_or_404($u, (int)$id);
    $tid = (int)$t['id'];
    switch (post('do')) {
        case 'reply':
            $acc = post('account');
            if (!in_array($acc, Perm::sendableAccounts($u), true)) { flash('Aus diesem Postfach darfst du nicht senden.', 'error'); break; }
            $body = (string)($_POST['body'] ?? '');
            $to = post('to') ?: $t['email'];
            if (trim($body) === '' || !filter_var(Mailer::bareAddress($to), FILTER_VALIDATE_EMAIL)) { flash('Empfänger oder Text fehlt.', 'error'); break; }
            $subject = post('subject') ?: ('Re: ' . $t['subject']);
            if (!str_contains($subject, '[' . $t['ref'] . ']')) $subject .= ' [' . $t['ref'] . ']';
            $attachments = [];
            foreach (array_map('intval', (array)($_POST['attach'] ?? [])) as $fid) {
                $f = Db::one("SELECT name, mime, data FROM files WHERE id = ? AND ((owner_type = 'ticket' AND owner_id = ?) OR (owner_type = 'project' AND owner_id = ?))", [$fid, $tid, (int)$t['project_id']]);
                if ($f) $attachments[] = ['name' => $f['name'], 'type' => $f['mime'], 'data' => (string)$f['data']];
            }
            $ok = Mailer::send($acc, $to, $subject, $body, Tickets::threadHeaders($tid) + ['attachments' => $attachments, 'cc' => post('cc')]);
            if (!$ok) { flash('Senden fehlgeschlagen: ' . Mailer::$lastError, 'error'); $_SESSION['draft_' . $tid] = $body; break; }
            $acct = MailAccounts::get($acc);
            Tickets::addMessage($tid, ['account' => $acc, 'direction' => 'out', 'user_id' => $u['id'], 'from_name' => $acct['name'] ?? '',
                'from_email' => $acct['address'], 'to_emails' => $to . (post('cc') ? ', ' . post('cc') : ''), 'subject' => $subject,
                'body' => $body, 'message_id' => Mailer::$lastMessageId]);
            if ($t['status'] === 'new') Tickets::setStatus($t, 'open', $u);
            if (post('snooze') !== '') Db::update('tickets', ['snooze_until' => date('Y-m-d', strtotime('+' . max(1, (int)post('snooze')) . ' days'))], $tid);
            unset($_SESSION['draft_' . $tid]);
            Activity::log('ticket_reply', 'ticket', $tid, $t['ref']);
            flash('Antwort gesendet.');
            break;
        case 'note':
            if (post('note') !== '') {
                Tickets::event($tid, 'note', post('note'), (int)$u['id']);
                Activity::log('ticket_note', 'ticket', $tid, $t['ref']);
            }
            break;
        case 'status':
            Tickets::setStatus($t, post('status'), $u);
            break;
        case 'assign':
            Perm::require($u, 'tickets.assign');
            $aid = int_or_null(post('assignee_id'));
            $name = $aid ? (string)Db::value('SELECT name FROM users WHERE id = ? AND active = 1', [$aid]) : '';
            if ($aid && $name === '') break;
            Db::update('tickets', ['assignee_id' => $aid, 'updated_at' => now()], $tid);
            Tickets::event($tid, 'assign', $aid ? "Zugewiesen an $name" : 'Zuweisung entfernt', (int)$u['id']);
            Activity::log('ticket_assign', 'ticket', $tid, $t['ref'] . ' → ' . ($name ?: '–'));
            if ($aid && $aid !== (int)$u['id']) {
                $to = (string)Db::value('SELECT email FROM users WHERE id = ?', [$aid]);
                Mailer::send(MailAccounts::systemKey(), $to, "[{$t['ref']}] Dir zugewiesen: {$t['subject']}",
                    "{$u['name']} hat dir ein Ticket zugewiesen.\n\n" . abs_url('tickets/' . $tid) . "\n", ['save_sent' => false, 'auto' => true, 'from_name' => 'ROOTELIO Werkbank']);
            }
            break;
        case 'snooze':
            $days = (int)post('days');
            $date = post('date');
            $until = $days > 0 ? date('Y-m-d', strtotime("+$days days")) : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null);
            Db::update('tickets', ['snooze_until' => $until], $tid);
            Tickets::event($tid, 'system', $until ? 'Wiedervorlage am ' . format_date($until) : 'Wiedervorlage entfernt', (int)$u['id']);
            break;
        case 'contact':
            Db::update('tickets', ['name' => post('name'), 'email' => mb_strtolower(post('email')), 'phone' => post('phone'),
                'company' => post('company'), 'subject' => post('subject') ?: $t['subject'], 'updated_at' => now()], $tid);
            break;
        case 'customer':
            Perm::require($u, 'customers.edit');
            $cid = Customers::fromTicket($t);
            Db::update('tickets', ['customer_id' => $cid], $tid);
            Tickets::event($tid, 'system', 'Mit Kundenakte verknüpft', (int)$u['id']);
            break;
        case 'upload':
            if ($err = Files::fromUpload($_FILES['file'] ?? [], 'ticket', $tid, (int)$u['id'])) flash($err, 'error');
            break;
        case 'project':
            Perm::require($u, 'projects.create');
            if ($t['project_id']) redirect('projekte/' . $t['project_id']);
            $pid = Projects::fromTicket($t, $u);
            Tickets::setStatus($t, 'won', $u);
            redirect('projekte/' . $pid);
        case 'delete':
            Perm::require($u, 'delete');
            if (post('confirm') !== $t['ref']) { flash('Zum Löschen die Ticketnummer eintippen.', 'error'); break; }
            Db::run("DELETE FROM files WHERE owner_type = 'ticket' AND owner_id = ?", [$tid]);
            Db::delete('tickets', $tid);
            Activity::log('ticket_delete', 'ticket', $tid, $t['ref']);
            flash('Ticket gelöscht.');
            redirect('tickets');
    }
    redirect('tickets/' . $tid);
}

function files_download(string $id): void
{
    $u = Auth::require();
    $f = Db::one('SELECT * FROM files WHERE id = ?', [(int)$id]);
    if (!$f) abort(404);
    if ($f['owner_type'] === 'ticket') ticket_or_404($u, (int)$f['owner_id']);
    elseif ($f['owner_type'] === 'project') project_or_404($u, (int)$f['owner_id']);
    elseif ($f['owner_type'] === 'demo') Perm::require($u, 'leads.manage');
    elseif ($f['owner_type'] === 'content') { $r = Content::requestForItem((int)$f['owner_id']); if (!$r) abort(404); project_or_404($u, (int)$r['project_id']); }
    else abort(404);
    Files::send($f);
}

/** „Sonstiges“: Newsletter, Systemmails – mit einem Klick doch zum Ticket */
function other_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'mail_other.view');
    $boxes = Perm::mailboxes($u);
    if (!$boxes) $boxes = ['-'];
    $in = implode(',', array_fill(0, count($boxes), '?'));
    $rows = Db::all("SELECT * FROM mail_other WHERE account IN ($in) ORDER BY received_at DESC LIMIT 200", $boxes);
    render('tickets/other', ['title' => 'Sonstiges', 'u' => $u, 'rows' => $rows]);
}

function other_promote(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'mail_other.view');
    Csrf::check();
    $row = Db::one('SELECT * FROM mail_other WHERE id = ?', [(int)$id]);
    if (!$row || !in_array($row['account'], Perm::mailboxes($u), true)) abort(404);
    if (post('do') === 'ignore_sender' && Perm::can($u, 'settings.manage')) {
        Settings::set('ignore_senders', trim(Settings::get('ignore_senders') . "\n" . $row['from_email']));
        flash($row['from_email'] . ' wird künftig immer unter „Sonstiges“ einsortiert.');
        redirect('sonstiges');
    }
    try {
        $tid = MailSync::promote($row);
    } catch (Throwable $ex) {
        flash('Konnte die Mail nicht übernehmen: ' . MailAccounts::explain($ex->getMessage()), 'error');
        redirect('sonstiges');
    }
    Activity::log('mail_promote', 'ticket', $tid, $row['subject']);
    redirect('tickets/' . $tid);
}
