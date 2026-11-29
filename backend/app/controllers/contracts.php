<?php
declare(strict_types=1);

function contract_or_404(array $u, int $id): array
{
    $c = Db::one('SELECT * FROM contracts WHERE id = ?', [$id]);
    if (!$c) abort(404, 'Diesen Vertrag gibt es nicht.');
    project_or_404($u, (int)$c['project_id']);
    return $c;
}

function contracts_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'contracts.manage');
    [$scope, $params] = Perm::projectScope($u);
    $rows = Db::all("SELECT k.*, p.title AS project_title, p.ref AS project_ref FROM contracts k JOIN projects p ON p.id = k.project_id
        WHERE $scope ORDER BY k.updated_at DESC", $params);
    render('contracts/index', ['title' => 'Verträge', 'u' => $u, 'rows' => $rows]);
}

function contracts_create(string $projectId): void
{
    $u = Auth::require();
    Perm::require($u, 'contracts.manage');
    Csrf::check();
    $p = project_or_404($u, (int)$projectId);
    $type = isset(ContractDefaults::TYPES[post('type')]) ? post('type') : 'project';
    $id = Contracts::create($p, $type, $u);
    redirect('vertraege/' . $id);
}

function contracts_edit(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'contracts.manage');
    $c = contract_or_404($u, (int)$id);
    $locked = $c['status'] !== 'draft';

    if (is_post()) {
        Csrf::check();
        $do = post('do');
        if ($do === 'save' || $do === 'finalize') {
            if ($locked) { flash('Der Vertrag ist festgeschrieben. Für Änderungen eine Kopie anlegen.', 'error'); redirect('vertraege/' . $c['id']); }
            $in = (array)($_POST['v'] ?? []);
            $d = Contracts::data($c);
            $s = fn($k, $max = 300) => mb_substr(trim(str_replace("\r\n", "\n", (string)($in[$k] ?? ''))), 0, $max);
            foreach (['title', 'rate', 'estimate', 'payment_days', 'start_date', 'due_date', 'feedback_days', 'rounds', 'acceptance_days',
                'care_start', 'care_price', 'care_hours', 'care_reaction', 'care_min', 'care_notice', 'place'] as $k) $d[$k] = $s($k);
            $d['note'] = $s('note', 5000);
            $d['b2b'] = !empty($in['b2b']) ? 1 : 0;
            $d['pricing'] = ($in['pricing'] ?? '') === 'hourly' ? 'hourly' : 'fixed';
            $d['rights'] = ($in['rights'] ?? '') === 'ausschliessliches' ? 'ausschliessliches' : 'einfaches';
            $d['source_code'] = ($in['source_code'] ?? '') === 'no' ? 'no' : 'yes';
            $d['warranty'] = ($in['warranty'] ?? '') === 'legal' ? 'legal' : 'b2b12';
            $d['hosting'] = ($in['hosting'] ?? '') === 'provider' ? 'provider' : 'client';
            foreach (['company', 'name', 'email'] as $k) $d['client'][$k] = mb_substr(trim((string)($in['client'][$k] ?? '')), 0, 200);
            $d['client']['address'] = mb_substr(trim(str_replace("\r\n", "\n", (string)($in['client']['address'] ?? ''))), 0, 500);
            $rows = fn(string $key, array $fields) => array_values(array_filter(array_map(
                fn($r) => array_combine($fields, array_map(fn($f) => mb_substr(trim((string)($r[$f] ?? '')), 0, 1000), $fields)),
                array_filter((array)($in[$key] ?? []), fn($r) => is_array($r) && empty($r['_delete']))
            ), fn($r) => implode('', $r) !== ''));
            $d['items'] = $rows('items', ['title', 'text', 'price']);
            $d['payments'] = $rows('payments', ['label', 'percent']);
            $d['clauses'] = [];
            foreach (Contracts::library() as $cl) $d['clauses'][$cl['ckey']] = !empty($in['clauses'][$cl['ckey']]) ? 1 : 0;
            $d['overrides'] = [];
            foreach ((array)($in['overrides'] ?? []) as $k => $txt) {
                $txt = trim(str_replace("\r\n", "\n", (string)$txt));
                $lib = Db::value('SELECT body FROM contract_clauses WHERE ckey = ?', [$k]);
                if ($lib !== null && $txt !== '' && $txt !== trim((string)$lib)) $d['overrides'][$k] = mb_substr($txt, 0, 20000);
            }
            Db::update('contracts', ['data' => json_encode($d, JSON_UNESCAPED_UNICODE), 'updated_at' => now()], (int)$c['id']);
            if ($do === 'finalize') {
                Contracts::finalize(Db::one('SELECT * FROM contracts WHERE id = ?', [$c['id']]), $u);
                flash('Festgeschrieben. Das PDF liegt in den Projektdateien und kann von dort aus einem Ticket per Mail verschickt werden.');
            } else {
                flash('Gespeichert.');
            }
        } elseif ($do === 'signed' && $c['status'] === 'final') {
            Db::update('contracts', ['status' => 'signed', 'signed_at' => now(), 'updated_at' => now()], (int)$c['id']);
            Activity::log('contract', 'project', (int)$c['project_id'], $c['ref'] . ' unterschrieben');
            flash('Als unterschrieben markiert.');
        } elseif ($do === 'cancel' && $c['status'] !== 'cancelled') {
            Db::update('contracts', ['status' => 'cancelled', 'updated_at' => now()], (int)$c['id']);
            Activity::log('contract', 'project', (int)$c['project_id'], $c['ref'] . ' storniert');
        } elseif ($do === 'copy') {
            $ref = Tickets::nextRef('V', 'contracts', 3);
            $nid = Db::insert('contracts', ['ref' => $ref, 'project_id' => $c['project_id'], 'type' => $c['type'], 'status' => 'draft',
                'data' => $c['data'], 'created_by' => (int)$u['id'], 'created_at' => now(), 'updated_at' => now()]);
            Activity::log('contract', 'project', (int)$c['project_id'], "$ref als Kopie von {$c['ref']}");
            flash("Kopie $ref angelegt – hier kannst du Änderungen vornehmen.");
            redirect('vertraege/' . $nid);
        } elseif ($do === 'delete' && $c['status'] === 'draft') {
            Db::delete('contracts', (int)$c['id']);
            flash('Entwurf gelöscht.');
            redirect('projekte/' . $c['project_id']);
        }
        redirect('vertraege/' . $c['id']);
    }

    $project = Db::one('SELECT * FROM projects WHERE id = ?', [$c['project_id']]);
    render('contracts/edit', ['title' => $c['ref'], 'u' => $u, 'c' => $c, 'd' => Contracts::data($c), 'doc' => Contracts::compose($c),
        'library' => Contracts::library(), 'project' => $project, 'locked' => $locked]);
}

function contracts_pdf(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'contracts.manage');
    $c = contract_or_404($u, (int)$id);
    $doc = Contracts::compose($c);
    $pdf = Contracts::pdf($doc);
    header('Content-Type: application/pdf');
    header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($c['ref'] . ($c['status'] === 'draft' ? ' (Entwurf)' : '') . '.pdf'));
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $pdf;
}

function contracts_clauses(): void
{
    $u = Auth::require();
    Perm::require($u, 'clauses.manage');
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'tax') {
            Settings::set('company_tax_mode', post('tax_mode') === 'regular' ? 'regular' : 'small');
            flash('Gespeichert.');
            redirect('vertraege/bausteine');
        }
        $cl = Db::one('SELECT * FROM contract_clauses WHERE id = ?', [(int)post('id')]);
        if ($cl) {
            if (post('do') === 'restore') {
                foreach (ContractDefaults::clauses() as $def) {
                    if ($def['key'] === $cl['ckey']) Db::update('contract_clauses', ['title' => $def['title'], 'body' => $def['body'], 'updated_at' => now()], (int)$cl['id']);
                }
                flash('Standardtext wiederhergestellt.');
            } else {
                $types = array_values(array_intersect(array_keys(ContractDefaults::TYPES), (array)($_POST['types'] ?? [])));
                Db::update('contract_clauses', ['title' => mb_substr(post('title') ?: $cl['title'], 0, 150),
                    'body' => trim(str_replace("\r\n", "\n", (string)($_POST['body'] ?? ''))) ?: $cl['body'],
                    'types' => implode(',', $types) ?: $cl['types'], 'default_on' => post('default_on') ? 1 : 0,
                    'sort' => (int)post('sort'), 'updated_at' => now()], (int)$cl['id']);
                flash('Baustein gespeichert. Gilt für alle Vertragsentwürfe; festgeschriebene Verträge bleiben unverändert.');
            }
            Activity::log('contract', '', null, 'Baustein ' . $cl['title']);
        }
        header('Location: ' . url('vertraege/bausteine') . '#b-' . (int)post('id'), true, 303);
        exit;
    }
    render('contracts/clauses', ['title' => 'Vertragsbausteine', 'u' => $u, 'library' => Contracts::library()]);
}
