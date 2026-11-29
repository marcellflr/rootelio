<?php
declare(strict_types=1);

function project_or_404(array $u, int $id): array
{
    $p = Db::one('SELECT * FROM projects WHERE id = ?', [$id]);
    if (!$p || !Perm::canSeeProject($u, $p)) abort(404, 'Dieses Projekt gibt es nicht – oder es ist für dich nicht freigegeben.');
    return $p;
}

function projects_index(): void
{
    $u = Auth::require();
    [$scope, $params] = Perm::projectScope($u);
    $phase = get('phase');
    $where = [$scope];
    if ($phase === '') $where[] = "p.phase <> 'done'";
    elseif (isset(PROJECT_PHASES[$phase])) { $where[] = 'p.phase = ?'; $params[] = $phase; }
    if (($q = get('q')) !== '') {
        $where[] = '(p.ref LIKE ? OR p.title LIKE ? OR c.company LIKE ? OR c.name LIKE ?)';
        array_push($params, ...array_fill(0, 4, '%' . $q . '%'));
    }
    $projects = Db::all("SELECT p.*, c.company AS c_company, c.name AS c_name, o.name AS owner_name,
        (SELECT COUNT(*) FROM project_tasks k WHERE k.project_id = p.id AND k.done = 0) AS open_tasks
        FROM projects p LEFT JOIN customers c ON c.id = p.customer_id LEFT JOIN users o ON o.id = p.owner_id
        WHERE " . implode(' AND ', $where) . ' ORDER BY p.updated_at DESC', $params);
    render('projects/index', ['title' => 'Projekte', 'u' => $u, 'projects' => $projects, 'phase' => $phase]);
}

function projects_new(): void
{
    $u = Auth::require();
    Perm::require($u, 'projects.create');
    $error = '';
    if (is_post()) {
        Csrf::check();
        if (post('title') === '') {
            $error = 'Bitte einen Projekttitel angeben.';
        } else {
            $cid = int_or_null(post('customer_id'));
            $pid = Projects::create(['title' => post('title'), 'customer_id' => $cid], $u);
            redirect('projekte/' . $pid);
        }
    }
    $customers = Db::all('SELECT id, ref, name, company FROM customers ORDER BY company, name');
    render('projects/new', ['title' => 'Neues Projekt', 'u' => $u, 'customers' => $customers, 'error' => $error,
        'preselect' => (int)get('kunde')]);
}

function projects_show(string $id): void
{
    $u = Auth::require();
    $p = project_or_404($u, (int)$id);
    $customer = $p['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$p['customer_id']]) : null;
    $notes = Db::all('SELECT n.*, u.name AS user_name FROM project_notes n LEFT JOIN users u ON u.id = n.user_id WHERE n.project_id = ?
        ORDER BY CASE n.type WHEN \'meeting\' THEN 0 ELSE 1 END, n.updated_at DESC', [$p['id']]);
    $tasks = Db::all('SELECT k.*, u.name AS assignee_name FROM project_tasks k LEFT JOIN users u ON u.id = k.assignee_id
        WHERE k.project_id = ? ORDER BY k.done, (k.due_date IS NULL), k.due_date, k.id', [$p['id']]);
    $files = Db::all("SELECT id, name, size, created_at FROM files WHERE owner_type = 'project' AND owner_id = ? ORDER BY id DESC", [$p['id']]);
    $users = Db::all('SELECT id, name, role FROM users WHERE active = 1 ORDER BY name');
    $members = array_map('intval', array_column(Db::all('SELECT user_id FROM project_members WHERE project_id = ?', [$p['id']]), 'user_id'));
    $tickets = Db::all('SELECT * FROM tickets WHERE project_id = ? OR (customer_id IS NOT NULL AND customer_id = ?) ORDER BY id DESC LIMIT 20', [$p['id'], (int)$p['customer_id']]);
    $tickets = array_values(array_filter($tickets, fn($t) => Perm::canSeeTicket($u, $t)));
    $editNote = (int)get('notiz');
    $contracts = Perm::can($u, 'contracts.manage') ? Db::all('SELECT * FROM contracts WHERE project_id = ? ORDER BY id DESC', [$p['id']]) : [];
    $offers = Perm::can($u, 'offers.manage') ? array_map([Offers::class, 'hydrate'], Db::all('SELECT * FROM offers WHERE project_id = ? ORDER BY id DESC', [$p['id']])) : [];
    $invoices = Perm::can($u, 'invoices.manage') ? array_map([Invoices::class, 'hydrate'], Db::all('SELECT * FROM invoices WHERE project_id = ? ORDER BY id DESC', [$p['id']])) : [];
    $times = Db::all('SELECT t.*, us.name AS user_name FROM time_entries t LEFT JOIN users us ON us.id = t.user_id WHERE t.project_id = ?'
        . (Perm::can($u, 'time.all') ? '' : ' AND t.user_id = ' . (int)$u['id']) . ' ORDER BY t.started_at DESC LIMIT 50', [$p['id']]);
    $timeSum = TimeEntries::summary((int)$p['id']);
    $running = TimeEntries::running((int)$u['id']);
    $estimate = '';
    foreach ($contracts ?: Db::all('SELECT * FROM contracts WHERE project_id = ? ORDER BY id DESC', [$p['id']]) as $k) {
        if ($k['status'] === 'cancelled') continue;
        $estimate = (string)(Contracts::data($k)['estimate'] ?? '');
        if ($estimate !== '') break;
    }
    render('projects/show', compact('u', 'p', 'customer', 'notes', 'tasks', 'files', 'users', 'members', 'tickets', 'editNote', 'contracts',
        'offers', 'invoices', 'times', 'timeSum', 'running', 'estimate') + [
        'title' => $p['ref'] . ' · ' . $p['title'],
    ]);
}

function projects_action(string $id): void
{
    $u = Auth::require();
    Csrf::check();
    $p = project_or_404($u, (int)$id);
    $pid = (int)$p['id'];
    $anchor = '';
    switch (post('do')) {
        case 'details':
            $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? $v : null;
            $data = [
                'title' => post('title') ?: $p['title'], 'summary' => post('summary'),
                'start_date' => $date(post('start_date')), 'due_date' => $date(post('due_date')),
                'live_url' => post('live_url'), 'repo_url' => post('repo_url'), 'vault_ref' => post('vault_ref'),
                'updated_at' => now(),
            ];
            if (Perm::can($u, 'projects.all')) {
                $data['owner_id'] = int_or_null(post('owner_id'));
                $data['customer_id'] = int_or_null(post('customer_id'));
            }
            Db::update('projects', $data, $pid);
            Activity::log('project_update', 'project', $pid, $p['ref']);
            flash('Gespeichert.');
            break;
        case 'phase':
            if (isset(PROJECT_PHASES[post('phase')])) {
                Db::update('projects', ['phase' => post('phase'), 'updated_at' => now()], $pid);
                Activity::log('project_update', 'project', $pid, $p['ref'] . ': ' . PROJECT_PHASES[post('phase')]);
            }
            break;
        case 'members':
            Perm::require($u, 'projects.all');
            Db::run('DELETE FROM project_members WHERE project_id = ?', [$pid]);
            foreach (array_unique(array_map('intval', (array)($_POST['members'] ?? []))) as $mid) {
                if (Db::value('SELECT COUNT(*) FROM users WHERE id = ?', [$mid])) Db::insert('project_members', ['project_id' => $pid, 'user_id' => $mid]);
            }
            Activity::log('project_update', 'project', $pid, $p['ref'] . ': Mitglieder');
            break;
        case 'note_add':
            $nid = Projects::addNote($pid, post('type'), post('title') ?: NOTE_TYPES[post('type')] ?? 'Notiz', (string)($_POST['body'] ?? ''), $u);
            $anchor = '#notiz-' . $nid;
            break;
        case 'note_save':
            $n = Db::one('SELECT * FROM project_notes WHERE id = ? AND project_id = ?', [(int)post('note_id'), $pid]);
            if ($n) {
                Db::update('project_notes', ['title' => post('title') ?: $n['title'], 'body' => (string)($_POST['body'] ?? ''),
                    'type' => isset(NOTE_TYPES[post('type')]) ? post('type') : $n['type'], 'updated_at' => now()], (int)$n['id']);
                Projects::touch($pid);
                $anchor = '#notiz-' . $n['id'];
            }
            break;
        case 'note_delete':
            Db::run('DELETE FROM project_notes WHERE id = ? AND project_id = ?', [(int)post('note_id'), $pid]);
            break;
        case 'task_add':
            if (post('task') !== '') {
                Db::insert('project_tasks', ['project_id' => $pid, 'title' => mb_substr(post('task'), 0, 255),
                    'assignee_id' => int_or_null(post('assignee_id')),
                    'due_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', post('due_date')) ? post('due_date') : null, 'created_at' => now()]);
                Projects::touch($pid);
            }
            $anchor = '#aufgaben';
            break;
        case 'task_toggle':
            $k = Db::one('SELECT * FROM project_tasks WHERE id = ? AND project_id = ?', [(int)post('task_id'), $pid]);
            if ($k) Db::update('project_tasks', ['done' => $k['done'] ? 0 : 1, 'done_at' => $k['done'] ? null : now()], (int)$k['id']);
            $anchor = '#aufgaben';
            break;
        case 'task_delete':
            Db::run('DELETE FROM project_tasks WHERE id = ? AND project_id = ?', [(int)post('task_id'), $pid]);
            $anchor = '#aufgaben';
            break;
        case 'upload':
            if ($err = Files::fromUpload($_FILES['file'] ?? [], 'project', $pid, (int)$u['id'])) flash($err, 'error');
            else Projects::touch($pid);
            $anchor = '#dateien';
            break;
        case 'file_delete':
            $f = Db::one("SELECT id, name FROM files WHERE id = ? AND owner_type = 'project' AND owner_id = ?", [(int)post('file_id'), $pid]);
            if ($f) {
                Db::delete('files', (int)$f['id']);
                Activity::log('file_delete', 'project', $pid, $f['name']);
            }
            $anchor = '#dateien';
            break;
        case 'delete':
            Perm::require($u, 'delete');
            if (post('confirm') !== $p['ref']) { flash('Zum Löschen die Projektnummer eintippen.', 'error'); break; }
            Db::run("DELETE FROM files WHERE owner_type = 'project' AND owner_id = ?", [$pid]);
            Db::run('UPDATE tickets SET project_id = NULL WHERE project_id = ?', [$pid]);
            Db::delete('projects', $pid);
            Activity::log('project_update', 'project', $pid, $p['ref'] . ' gelöscht');
            flash('Projekt gelöscht.');
            redirect('projekte');
    }
    header('Location: ' . url('projekte/' . $pid) . $anchor, true, 303);
    exit;
}

/* ───────────── Kunden ───────────── */

function customers_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'customers.view');
    $params = [];
    $where = '1=1';
    if (($q = get('q')) !== '') {
        $where = '(c.ref LIKE ? OR c.name LIKE ? OR c.company LIKE ? OR c.email LIKE ?)';
        $params = array_fill(0, 4, '%' . $q . '%');
    }
    $customers = Db::all("SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.customer_id = c.id) AS projects,
        (SELECT COUNT(*) FROM tickets t WHERE t.customer_id = c.id) AS tickets FROM customers c WHERE $where ORDER BY c.updated_at DESC LIMIT 300", $params);
    render('customers/index', ['title' => 'Kunden', 'u' => $u, 'customers' => $customers]);
}

function customers_new(): void
{
    $u = Auth::require();
    Perm::require($u, 'customers.edit');
    if (is_post()) {
        Csrf::check();
        if (post('name') === '' && post('company') === '') {
            flash('Bitte Name oder Firma angeben.', 'error');
        } else {
            $id = Db::insert('customers', ['ref' => Customers::nextRef(), 'name' => post('name'), 'company' => post('company'),
                'email' => mb_strtolower(post('email')), 'phone' => post('phone'), 'address' => post('address'),
                'website' => post('website'), 'notes' => post('notes'), 'created_at' => now(), 'updated_at' => now()]);
            Activity::log('customer_update', 'customer', $id, 'angelegt');
            redirect('kunden/' . $id);
        }
    }
    render('customers/show', ['title' => 'Neuer Kunde', 'u' => $u, 'c' => null, 'projects' => [], 'tickets' => []]);
}

function customers_show(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'customers.view');
    $c = Db::one('SELECT * FROM customers WHERE id = ?', [(int)$id]);
    if (!$c) abort(404);
    if (is_post()) {
        Csrf::check();
        Perm::require($u, 'customers.edit');
        if (post('do') === 'delete') {
            Perm::require($u, 'delete');
            Db::run('UPDATE tickets SET customer_id = NULL WHERE customer_id = ?', [$c['id']]);
            Db::run('UPDATE projects SET customer_id = NULL WHERE customer_id = ?', [$c['id']]);
            Db::delete('customers', (int)$c['id']);
            Activity::log('customer_delete', 'customer', (int)$c['id'], $c['ref']);
            flash('Kunde gelöscht.');
            redirect('kunden');
        }
        Db::update('customers', ['name' => post('name'), 'company' => post('company'), 'email' => mb_strtolower(post('email')),
            'phone' => post('phone'), 'address' => post('address'), 'website' => post('website'), 'notes' => post('notes'),
            'updated_at' => now()], (int)$c['id']);
        Activity::log('customer_update', 'customer', (int)$c['id'], $c['ref']);
        flash('Gespeichert.');
        redirect('kunden/' . $c['id']);
    }
    $projects = Db::all('SELECT * FROM projects WHERE customer_id = ? ORDER BY id DESC', [$c['id']]);
    $tickets = array_values(array_filter(Db::all('SELECT * FROM tickets WHERE customer_id = ? ORDER BY id DESC', [$c['id']]), fn($t) => Perm::canSeeTicket($u, $t)));
    render('customers/show', ['title' => Customers::label($c), 'u' => $u, 'c' => $c, 'projects' => $projects, 'tickets' => $tickets]);
}
