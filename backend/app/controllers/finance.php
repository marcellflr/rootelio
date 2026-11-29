<?php
declare(strict_types=1);

/* ═════════════ Angebote ═════════════ */

function offer_or_404(array $u, int $id): array
{
    $o = Offers::find($id);
    if (!$o) abort(404, 'Dieses Angebot gibt es nicht.');
    if ($o['project_id']) project_or_404($u, (int)$o['project_id']);
    return $o;
}

function offer_badge(string $s): string
{
    $cls = ['draft' => 'open', 'sent' => 'offer', 'accepted' => 'won', 'declined' => 'lost', 'expired' => 'lost'][$s] ?? 'open';
    return '<span class="badge b-' . $cls . '">' . e(Offers::STATUSES[$s] ?? $s) . '</span>';
}

function invoice_badge(string $s): string
{
    $cls = ['draft' => 'open', 'open' => 'offer', 'partial' => 'meeting', 'overdue' => 'lost', 'paid' => 'won', 'cancelled' => 'archived', 'credit' => 'archived'][$s] ?? 'open';
    return '<span class="badge b-' . $cls . '">' . e(Invoices::STATES[$s] ?? $s) . '</span>';
}

function default_account(array $u, ?int $ticketId = null): string
{
    $sendable = Perm::sendableAccounts($u);
    if ($ticketId && ($acc = Db::value('SELECT account FROM tickets WHERE id = ?', [$ticketId])) && in_array($acc, $sendable, true)) return (string)$acc;
    return $sendable[0] ?? MailAccounts::systemKey();
}

function offers_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'offers.manage');
    [$scope, $params] = Perm::projectScope($u);
    $rows = array_map([Offers::class, 'hydrate'], Db::all("SELECT o.*, p.title AS project_title, c.company AS c_company, c.name AS c_name
        FROM offers o LEFT JOIN projects p ON p.id = o.project_id LEFT JOIN customers c ON c.id = o.customer_id
        WHERE (o.project_id IS NULL OR $scope) ORDER BY o.updated_at DESC", $params));
    $open = array_sum(array_map(fn($o) => $o['status'] === 'sent' ? (float)$o['gross_total'] : 0, $rows));
    render('finance/offers', ['title' => 'Angebote', 'u' => $u, 'rows' => $rows, 'openSum' => $open]);
}

function offers_create(string $projectId): void
{
    $u = Auth::require();
    Perm::require($u, 'offers.manage');
    Csrf::check();
    $p = project_or_404($u, (int)$projectId);
    $t = !empty($p['ticket_id']) ? Db::one('SELECT * FROM tickets WHERE id = ?', [$p['ticket_id']]) : null;
    redirect('angebote/' . Offers::create($p, $t, $u));
}

function offers_edit(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'offers.manage');
    $o = offer_or_404($u, (int)$id);
    if (is_post()) {
        Csrf::check();
        $do = post('do');
        try {
            if ($do === 'save' || $do === 'send') {
                if ($o['status'] === 'draft') Offers::save((int)$o['id'], $_POST);
                if ($do === 'send') {
                    $acc = in_array(post('account'), Perm::sendableAccounts($u), true) ? post('account') : default_account($u, $o['ticket_id'] ? (int)$o['ticket_id'] : null);
                    Offers::send((int)$o['id'], $u, $acc, (string)($_POST['mail_body'] ?? ''));
                    flash('Angebot verschickt. Der Kunde kann es jetzt online annehmen.');
                } else {
                    flash('Gespeichert.');
                }
            } elseif ($do === 'package' && $o['status'] === 'draft') {
                Offers::save((int)$o['id'], $_POST);
                $pk = (SiteContent::page('leistungen')['packages'] ?? [])[(int)post('package')] ?? null;
                if ($pk) {
                    $o = Offers::find((int)$o['id']);
                    $items = array_values(array_filter($o['items'], fn($it) => trim((string)$it['title']) !== '' || (float)$it['price'] > 0));
                    $items[] = ['title' => (string)$pk['name'], 'text' => implode("\n", array_map(fn($x) => '• ' . $x, (array)($pk['items'] ?? []))),
                        'qty' => 1, 'unit' => mb_stripos((string)$pk['name'], 'betreuung') !== false ? 'Monat' : 'pauschal', 'price' => round(Docs::num($pk['offer_price'] ?? 0), 2)];
                    Db::update('offers', ['items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'updated_at' => now()] + Docs::totals($items, $o['tax_mode']), (int)$o['id']);
                    flash('Paket „' . $pk['name'] . '“ eingefügt' . (Docs::num($pk['offer_price'] ?? 0) > 0 ? '.' : ' – bitte noch den Preis eintragen.'));
                }
            } elseif ($do === 'customer' && $o['status'] === 'draft') {
                Db::update('offers', ['customer_id' => int_or_null(post('customer_id')), 'updated_at' => now()], (int)$o['id']);
            } elseif ($do === 'accept_manual' && in_array($o['status'], ['sent', 'expired', 'draft'], true)) {
                Db::update('offers', ['status' => 'sent'], (int)$o['id']);
                Offers::accept(array_merge($o, ['status' => 'sent']), trim(post('name')) ?: 'mündlich/schriftlich (manuell erfasst)');
                flash('Als angenommen markiert.');
            } elseif ($do === 'reopen' && in_array($o['status'], ['sent', 'expired', 'declined'], true)) {
                Db::update('offers', ['status' => 'draft', 'updated_at' => now()], (int)$o['id']);
                flash('Wieder als Entwurf geöffnet. Der bisherige Link bleibt gültig, zeigt aber erst nach erneutem Senden die neue Fassung zur Annahme.');
            } elseif ($do === 'copy') {
                $p = $o['project_id'] ? Db::one('SELECT * FROM projects WHERE id = ?', [$o['project_id']]) : null;
                $nid = Offers::create($p, null, $u);
                Db::update('offers', ['customer_id' => $o['customer_id'], 'ticket_id' => $o['ticket_id'], 'title' => $o['title'], 'intro' => $o['intro'], 'terms' => $o['terms'],
                    'items' => json_encode($o['items'], JSON_UNESCAPED_UNICODE), 'tax_mode' => $o['tax_mode']] + Docs::totals($o['items'], $o['tax_mode']), $nid);
                flash('Kopie angelegt.');
                redirect('angebote/' . $nid);
            } elseif ($do === 'contract' && $o['status'] === 'accepted' && $o['project_id']) {
                Perm::require($u, 'contracts.manage');
                $p = Db::one('SELECT * FROM projects WHERE id = ?', [$o['project_id']]);
                flash('Vertrag mit den Positionen aus dem Angebot angelegt.');
                redirect('vertraege/' . Contracts::fromOffer($o, $p, $u));
            } elseif ($do === 'invoice' && $o['status'] === 'accepted') {
                Perm::require($u, 'invoices.manage');
                flash('Rechnungsentwurf aus dem Angebot angelegt.');
                redirect('rechnungen/' . Invoices::fromOffer($o, $u));
            } elseif ($do === 'delete' && $o['status'] === 'draft') {
                Db::delete('offers', (int)$o['id']);
                flash('Entwurf gelöscht.');
                redirect($o['project_id'] ? 'projekte/' . $o['project_id'] : 'angebote');
            }
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('angebote/' . $o['id']);
    }
    $o = Offers::find((int)$o['id']);
    $customer = $o['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$o['customer_id']]) : null;
    $project = $o['project_id'] ? Db::one('SELECT * FROM projects WHERE id = ?', [$o['project_id']]) : null;
    $first = $customer ? (explode(' ', trim((string)$customer['name']))[0] ?: 'zusammen') : 'zusammen';
    $mail = "Hallo $first,\n\nanbei findest du mein Angebot „{$o['title']}“ als PDF.\n\nDu kannst es dir auch online ansehen und dort mit einem Klick annehmen:\n"
        . Offers::publicUrl($o) . "\n\nDas Angebot gilt bis " . format_date($o['valid_until']) . ". Bei Fragen melde dich gern jederzeit.\n\nViele Grüße\n" . Docs::company()['company_owner'];
    render('finance/offer', ['title' => $o['ref'], 'u' => $u, 'o' => $o, 'customer' => $customer, 'project' => $project, 'mail' => $mail,
        'missing' => Offers::missing($o), 'sendable' => Perm::sendableAccounts($u), 'account' => default_account($u, $o['ticket_id'] ? (int)$o['ticket_id'] : null),
        'customers' => Db::all('SELECT id, ref, name, company FROM customers ORDER BY company, name'),
        'packages' => SiteContent::page('leistungen')['packages'] ?? []]);
}

function send_pdf(string $pdf, string $name): never
{
    header('Content-Type: application/pdf');
    header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($name));
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $pdf;
    exit;
}

function offers_pdf(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'offers.manage');
    $o = offer_or_404($u, (int)$id);
    send_pdf(Offers::pdf($o), "Angebot {$o['ref']}" . ($o['status'] === 'draft' ? ' (Entwurf)' : '') . '.pdf');
}

/** Öffentliche Angebotsseite für den Kunden – ohne Login, nur mit dem geheimen Link */
function offer_public(string $token): void
{
    header('X-Robots-Tag: noindex, nofollow');
    $o = Offers::byToken($token);
    if (!$o || $o['status'] === 'draft') {
        http_response_code(404);
        render('finance/public_offer', ['title' => 'Angebot', 'o' => null], 'layout_public');
        return;
    }
    $error = '';
    if (is_post()) {
        Csrf::check();
        $limited = RateLimit::tooMany('offer', 10, 3600);
        RateLimit::hit('offer');
        if ($limited) {
            $error = 'Zu viele Versuche. Bitte später nochmal.';
        } elseif (post('do') === 'accept') {
            $name = mb_substr(trim(post('name')), 0, 150);
            if (mb_strlen($name) < 3 || !post('agree')) $error = 'Bitte deinen vollständigen Namen eintragen und das Häkchen setzen.';
            else {
                try { Offers::accept($o, $name); redirect('angebot/' . $token); } catch (RuntimeException $ex) { $error = $ex->getMessage(); }
            }
        } elseif (post('do') === 'decline') {
            try { Offers::decline($o, mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 1000)); redirect('angebot/' . $token); } catch (RuntimeException $ex) { $error = $ex->getMessage(); }
        }
    }
    if (get('pdf') === '1') send_pdf(Offers::pdf($o), "Angebot {$o['ref']}.pdf");
    render('finance/public_offer', ['title' => 'Angebot ' . $o['ref'], 'o' => $o, 'error' => $error, 'co' => Docs::company()], 'layout_public');
}

/* ═════════════ Rechnungen ═════════════ */

function invoice_or_404(int $id): array
{
    $i = Invoices::find($id);
    if (!$i) abort(404, 'Diese Rechnung gibt es nicht.');
    return $i;
}

function invoices_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    $rows = array_map([Invoices::class, 'hydrate'], Db::all('SELECT i.*, p.title AS project_title, c.company AS c_company, c.name AS c_name
        FROM invoices i LEFT JOIN projects p ON p.id = i.project_id LEFT JOIN customers c ON c.id = i.customer_id ORDER BY (i.number IS NULL) DESC, i.invoice_date DESC, i.id DESC'));
    $f = get('status');
    $sum = ['open' => 0.0, 'overdue' => 0.0, 'year' => 0.0];
    foreach ($rows as $r) {
        if (in_array($r['state'], ['open', 'partial', 'overdue'], true)) $sum['open'] += $r['open'];
        if ($r['state'] === 'overdue') $sum['overdue'] += $r['open'];
        if ($r['invoice_date'] && substr($r['invoice_date'], 0, 4) === date('Y') && $r['status'] !== 'draft') $sum['year'] += (float)$r['net_total'];
    }
    if ($f === 'offen') $rows = array_values(array_filter($rows, fn($r) => in_array($r['state'], ['open', 'partial', 'overdue'], true)));
    elseif (isset(Invoices::STATES[$f])) $rows = array_values(array_filter($rows, fn($r) => $r['state'] === $f));
    render('finance/invoices', ['title' => 'Rechnungen', 'u' => $u, 'rows' => $rows, 'sum' => $sum, 'filter' => $f]);
}

function invoices_create(string $projectId): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    Csrf::check();
    $p = project_or_404($u, (int)$projectId);
    try {
        if (post('from') === 'time') {
            $id = TimeEntries::invoiceOpen($p, $u);
            flash('Rechnungsentwurf aus den offenen Stunden angelegt. Die Stunden sind jetzt dieser Rechnung zugeordnet.');
        } else {
            $id = Invoices::create(['customer_id' => $p['customer_id'], 'project_id' => $p['id'], 'title' => $p['title'],
                'items' => [['title' => '', 'text' => '', 'qty' => 1, 'unit' => 'pauschal', 'price' => 0]]], $u);
        }
        redirect('rechnungen/' . $id);
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
        redirect('projekte/' . $p['id'] . '#finanzen');
    }
}

function invoices_from_contract(string $contractId): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    Csrf::check();
    $c = contract_or_404($u, (int)$contractId);
    try {
        if (!in_array($c['status'], ['final', 'signed'], true)) throw new RuntimeException('Bitte den Vertrag zuerst festschreiben.');
        if (Db::value("SELECT COUNT(*) FROM invoices WHERE contract_id = ? AND status <> 'cancelled' AND type <> 'cancel'", [$c['id']])) {
            throw new RuntimeException('Zu diesem Vertrag gibt es schon Rechnungen.');
        }
        $ids = Invoices::fromContract($c, $u);
        flash(count($ids) . ' Rechnungsentwürfe aus dem Zahlungsplan angelegt. Festschreiben und senden, sobald die jeweilige Rate fällig ist.');
        redirect('rechnungen/' . $ids[0]);
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
        redirect('vertraege/' . $c['id']);
    }
}

function invoices_edit(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    $i = invoice_or_404((int)$id);
    if (is_post()) {
        Csrf::check();
        $do = post('do');
        try {
            switch ($do) {
                case 'save':
                    Invoices::save((int)$i['id'], $_POST);
                    flash('Gespeichert.');
                    break;
                case 'customer':
                    if ($i['status'] !== 'draft') break;
                    Db::update('invoices', ['customer_id' => int_or_null(post('customer_id')), 'updated_at' => now()], (int)$i['id']);
                    break;
                case 'finalize':
                    Invoices::save((int)$i['id'], $_POST);
                    $f = Invoices::finalize((int)$i['id'], post('invoice_date'));
                    flash('Festgeschrieben als ' . $f['number'] . '. Ab jetzt unveränderbar – Korrekturen nur per Storno.');
                    break;
                case 'send':
                case 'remind':
                    $acc = in_array(post('account'), Perm::sendableAccounts($u), true) ? post('account') : default_account($u);
                    Invoices::send((int)$i['id'], $u, $acc, (string)($_POST['mail_body'] ?? ''), $do === 'remind' ? 'reminder' : 'invoice');
                    flash($do === 'remind' ? 'Zahlungserinnerung verschickt.' : 'Rechnung verschickt.');
                    break;
                case 'payment':
                    Invoices::addPayment((int)$i['id'], Docs::num(post('amount')), post('method'), post('paid_on'), post('note'));
                    flash('Zahlung erfasst.');
                    break;
                case 'payment_cancel':
                    if (Db::value('SELECT invoice_id FROM invoice_payments WHERE id = ?', [(int)post('payment_id')]) == $i['id']) Invoices::cancelPayment((int)post('payment_id'));
                    break;
                case 'storno':
                    $sid = Invoices::cancel((int)$i['id'], trim(post('reason')), $u);
                    flash('Storniert. Die Stornorechnung wurde festgeschrieben.');
                    redirect('rechnungen/' . $sid);
                case 'reminders':
                    Db::update('invoices', ['reminders_off' => $i['reminders_off'] ? 0 : 1], (int)$i['id']);
                    break;
                case 'delete':
                    if ($i['status'] !== 'draft') throw new RuntimeException('Festgeschriebene Rechnungen lassen sich nicht löschen – nur stornieren.');
                    Db::run('UPDATE time_entries SET invoice_id = NULL WHERE invoice_id = ?', [$i['id']]);
                    Db::run('DELETE FROM invoice_log WHERE invoice_id = ?', [$i['id']]);
                    Db::delete('invoices', (int)$i['id']);
                    flash('Entwurf gelöscht.');
                    redirect($i['project_id'] ? 'projekte/' . $i['project_id'] . '#finanzen' : 'rechnungen');
            }
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('rechnungen/' . $i['id']);
    }
    $i = Invoices::find((int)$i['id']);
    $customer = $i['customer_id'] ? Db::one('SELECT * FROM customers WHERE id = ?', [$i['customer_id']]) : null;
    if ($i['type'] === 'final' && $i['status'] === 'draft') {
        $i['deductions'] = Invoices::depositDeductions($i);
        $i = array_merge($i, Invoices::amounts($i['items'], $i['tax_mode'], $i['deductions']));
    }
    render('finance/invoice', ['title' => $i['number'] ?: 'Rechnungsentwurf', 'u' => $u, 'i' => $i, 'customer' => $customer,
        'project' => $i['project_id'] ? Db::one('SELECT * FROM projects WHERE id = ?', [$i['project_id']]) : null,
        'payments' => Db::all('SELECT * FROM invoice_payments WHERE invoice_id = ? ORDER BY paid_on, id', [$i['id']]),
        'log' => Db::all('SELECT l.*, u.name AS user_name FROM invoice_log l LEFT JOIN users u ON u.id = l.user_id WHERE l.invoice_id = ? ORDER BY l.id DESC', [$i['id']]),
        'related' => Db::all('SELECT id, number, type, status FROM invoices WHERE (ref_invoice_id = ? OR id = ?) AND id <> ?', [$i['id'], (int)$i['ref_invoice_id'], $i['id']]),
        'missing' => $i['status'] === 'draft' ? Invoices::missing($i) : [], 'sendable' => Perm::sendableAccounts($u), 'account' => default_account($u),
        'customers' => Db::all('SELECT id, ref, name, company FROM customers ORDER BY company, name')]);
}

function invoices_pdf(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    $i = invoice_or_404((int)$id);
    if ($i['status'] === 'draft' && $i['type'] === 'final') {
        $i['deductions'] = Invoices::depositDeductions($i);
        $i = array_merge($i, Invoices::amounts($i['items'], $i['tax_mode'], $i['deductions']));
    }
    send_pdf(Invoices::storedPdf($i) ?? Invoices::pdf($i), ($i['number'] ?: 'Rechnungsentwurf') . '.pdf');
}

function invoices_export(): void
{
    $u = Auth::require();
    Perm::require($u, 'invoices.manage');
    $ym = get('monat') ?: date('Y-m', strtotime('first day of last month'));
    try {
        $zip = Invoices::exportMonth($ym);
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
        redirect('rechnungen');
    }
    Activity::log('invoice', '', null, "Export $ym");
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="ROOTELIO_Rechnungen_' . $ym . '.zip"');
    header('Cache-Control: private, no-store');
    echo $zip;
}

/* ═════════════ Zeiten ═════════════ */

function time_timer(): void
{
    $u = Auth::require();
    Perm::require($u, 'time.track');
    Csrf::check();
    if (post('do') === 'stop') {
        $pid = TimeEntries::stop((int)$u['id']);
        flash('Uhr gestoppt.');
    } else {
        $p = project_or_404($u, (int)post('project_id'));
        TimeEntries::start((int)$p['id'], (int)$u['id'], post('note'), (bool)post('free'));
        flash('Uhr läuft für ' . $p['ref'] . '.');
    }
    back();
}

function time_project(string $projectId): void
{
    $u = Auth::require();
    Perm::require($u, 'time.track');
    Csrf::check();
    $p = project_or_404($u, (int)$projectId);
    try {
        if (post('do') === 'add') {
            TimeEntries::add((int)$p['id'], (int)$u['id'], post('date') ?: date('Y-m-d'), TimeEntries::parseDuration(post('duration')), post('note'), (bool)post('free'));
            flash('Zeit erfasst.');
        } elseif (post('do') === 'delete') {
            $t = Db::one('SELECT * FROM time_entries WHERE id = ? AND project_id = ?', [(int)post('entry_id'), $p['id']]);
            if ($t && $t['invoice_id']) throw new RuntimeException('Diese Zeit ist schon abgerechnet.');
            if ($t && ((int)$t['user_id'] === (int)$u['id'] || Perm::can($u, 'time.all'))) Db::delete('time_entries', (int)$t['id']);
        } elseif (post('do') === 'toggle_free') {
            $t = Db::one('SELECT * FROM time_entries WHERE id = ? AND project_id = ? AND invoice_id IS NULL', [(int)post('entry_id'), $p['id']]);
            if ($t && ((int)$t['user_id'] === (int)$u['id'] || Perm::can($u, 'time.all'))) Db::update('time_entries', ['free' => $t['free'] ? 0 : 1], (int)$t['id']);
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
    }
    header('Location: ' . url('projekte/' . $p['id']) . '#zeiten', true, 303);
    exit;
}

function time_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'time.track');
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('von')) ? get('von') : date('Y-m-01');
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('bis')) ? get('bis') : date('Y-m-d');
    $where = ['t.started_at >= ?', 't.started_at <= ?'];
    $params = ["$from 00:00:00", "$to 23:59:59"];
    if (!Perm::can($u, 'time.all')) { $where[] = 't.user_id = ?'; $params[] = (int)$u['id']; }
    $rows = Db::all('SELECT t.*, p.ref AS project_ref, p.title AS project_title, us.name AS user_name FROM time_entries t
        JOIN projects p ON p.id = t.project_id LEFT JOIN users us ON us.id = t.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY t.started_at DESC', $params);
    if (get('csv') === '1') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="Zeiten_' . $from . '_' . $to . '.csv"');
        echo "\xEF\xBB\xBF" . "Datum;Projekt;Person;Minuten;Stunden;Kostenlos;Abgerechnet;Notiz\r\n";
        foreach ($rows as $r) {
            echo implode(';', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', [format_date($r['started_at']), $r['project_ref'] . ' ' . $r['project_title'],
                $r['user_name'], $r['minutes'], number_format($r['minutes'] / 60, 2, ',', ''), $r['free'] ? 'ja' : 'nein', $r['invoice_id'] ? 'ja' : 'nein', $r['note']])) . "\r\n";
        }
        exit;
    }
    [$scope, $sp] = Perm::projectScope($u);
    $projects = Db::all("SELECT p.id, p.ref, p.title FROM projects p WHERE $scope AND p.phase <> 'done' ORDER BY p.updated_at DESC", $sp);
    render('finance/time', ['title' => 'Zeiten', 'u' => $u, 'rows' => $rows, 'from' => $from, 'to' => $to, 'projects' => $projects,
        'running' => TimeEntries::running((int)$u['id'])]);
}

/* ═════════════ Firmendaten & Finanz-Einstellungen ═════════════ */

function finance_settings(): void
{
    $u = Auth::require();
    Perm::require($u, 'finance.settings');
    if (is_post()) {
        Csrf::check();
        foreach (array_keys(Docs::COMPANY_FIELDS) as $k) Settings::set($k, mb_substr(trim(post($k)), 0, 200));
        Settings::set('company_tax_mode', post('company_tax_mode') === 'regular' ? 'regular' : 'small');
        $txt = fn($k) => mb_substr(trim(str_replace("\r\n", "\n", (string)($_POST[$k] ?? ''))), 0, 3000);
        foreach (['offer_intro', 'offer_terms', 'invoice_intro'] as $k) if ($txt($k) !== '') Settings::set($k, $txt($k));
        Settings::set('offer_valid_days', (string)max(7, min(180, (int)post('offer_valid_days'))));
        Settings::set('invoice_days', (string)max(0, min(90, (int)post('invoice_days'))));
        Settings::set('default_rate', (string)Docs::num(post('default_rate')));
        Settings::set('invoice_reminders', post('invoice_reminders') ? '1' : '0');
        Settings::set('invoice_reminder_days', (string)max(1, min(60, (int)post('invoice_reminder_days'))));
        $prefix = preg_replace('/[^A-Za-z0-9\-\/_]/', '', post('invoice_prefix'));
        if ($prefix !== '' && !Db::value('SELECT COUNT(*) FROM invoices WHERE number IS NOT NULL')) {
            Settings::set('invoice_prefix', $prefix);
            Settings::set('invoice_next', (string)max(1, (int)post('invoice_next')));
        } elseif ($prefix !== '' && $prefix !== Settings::get('invoice_prefix', 'RE-' . date('Y') . '-')) {
            Settings::set('invoice_prefix', $prefix); // neuer Nummernkreis (z. B. neues Jahr) – Zähler beginnt wieder bei 1, Altnummern bleiben eindeutig
            Settings::set('invoice_next', '1');
        }
        Activity::log('settings', '', null, 'Finanzen');
        flash('Gespeichert.');
        redirect('finanzen/einstellungen');
    }
    render('finance/settings', ['title' => 'Firmendaten & Belege', 'u' => $u, 'co' => Docs::company(),
        'hasInvoices' => (bool)Db::value('SELECT COUNT(*) FROM invoices WHERE number IS NOT NULL'), 'next' => Invoices::nextNumber()]);
}
