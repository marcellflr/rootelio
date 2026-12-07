<?php
declare(strict_types=1);

/* ═════════════ Betreuung: Websites im Blick, Monatsberichte ═════════════ */

function care_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'care.manage');
    if (is_post()) {
        Csrf::check();
        $p = Db::one('SELECT * FROM projects WHERE id = ?', [(int)post('project_id')]);
        if (!$p) abort(404);
        switch (post('do')) {
            case 'check':
                $r = Care::check($p);
                flash($r['ok'] ? 'Geprüft: erreichbar in ' . number_format($r['ms'] / 1000, 1, ',', '') . ' s.' : 'Geprüft: ' . ($r['error'] ?: 'nicht erreichbar') . '.', $r['ok'] ? 'ok' : 'error');
                break;
            case 'add':
                if ($p['live_url'] === '') { flash('Im Projekt fehlt noch die Live-Adresse.', 'error'); break; }
                Db::update('projects', ['monitor' => 1, 'updated_at' => now()], (int)$p['id']);
                Care::check(Db::one('SELECT * FROM projects WHERE id = ?', [$p['id']]));
                Activity::log('care', 'project', (int)$p['id'], 'Betreuungs-Monitor an');
                flash('Wird jetzt überwacht.');
                break;
            case 'stop':
                Db::update('projects', ['monitor' => 0, 'monitor_alert' => '', 'updated_at' => now()], (int)$p['id']);
                Activity::log('care', 'project', (int)$p['id'], 'Betreuungs-Monitor aus');
                flash('Überwachung beendet. Bisherige Prüfungen und Berichte bleiben erhalten.');
                break;
            case 'report':
                $month = preg_match('/^\d{4}-\d{2}$/', (string)post('month')) ? (string)post('month') : date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
                redirect('betreuung/bericht/' . Care::createReport($p, $month));
        }
        redirect('betreuung');
    }
    $sites = [];
    foreach (Care::projects() as $p) {
        $sites[] = $p + ['last' => Care::latest((int)$p['id']), 'month' => Care::stats((int)$p['id'], date('Y-m'))];
    }
    $candidates = Db::all("SELECT id, ref, title, live_url FROM projects WHERE monitor = 0 AND live_url <> '' ORDER BY title");
    $reports = Db::all('SELECT r.*, p.title, p.ref, p.live_url FROM care_reports r JOIN projects p ON p.id = r.project_id
        ORDER BY (r.status = \'draft\') DESC, r.month DESC, p.title LIMIT 40');
    render('care/index', ['title' => 'Betreuung', 'u' => $u, 'sites' => $sites, 'candidates' => $candidates, 'reports' => $reports]);
}

function care_report(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'care.manage');
    $r = Db::one('SELECT * FROM care_reports WHERE id = ?', [(int)$id]);
    if (!$r) abort(404, 'Diesen Bericht gibt es nicht.');
    $p = Db::one('SELECT * FROM projects WHERE id = ?', [$r['project_id']]);
    $accounts = Perm::sendableAccounts($u);
    if (is_post()) {
        Csrf::check();
        try {
            if ($r['status'] === 'sent') throw new RuntimeException('Dieser Bericht wurde schon gesendet.');
            $data = ['done_text' => mb_substr(str_replace("\r\n", "\n", (string)post('done_text')), 0, 5000),
                'note' => mb_substr(str_replace("\r\n", "\n", (string)post('note')), 0, 3000), 'updated_at' => now()];
            if (post('do') === 'refresh') $data['stats'] = json_encode(Care::stats((int)$p['id'], (string)$r['month']));
            Db::update('care_reports', $data, (int)$r['id']);
            if (trim((string)post('to')) !== '' && trim((string)post('to')) !== Care::recipient($p)) {
                Db::update('projects', ['report_email' => mb_substr(trim((string)post('to')), 0, 190)], (int)$p['id']);
            }
            if (post('do') === 'send') {
                Care::send(Db::one('SELECT * FROM care_reports WHERE id = ?', [$r['id']]), (string)post('account'), trim((string)post('to')), $u);
                flash('Bericht gesendet und im Projekt abgelegt.');
                redirect('betreuung');
            }
            flash(post('do') === 'refresh' ? 'Zahlen aktualisiert.' : 'Gespeichert – die Vorschau ist aktuell.');
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('betreuung/bericht/' . $r['id']);
    }
    [$subject, $body] = Care::compose($r, $p, (string)$u['name']);
    render('care/report', ['title' => 'Monatsbericht ' . Care::monthLabel((string)$r['month']), 'u' => $u, 'r' => $r, 'p' => $p,
        'subject' => $subject, 'body' => $body, 'to' => $r['sent_to'] ?: Care::recipient($p), 'accounts' => $accounts,
        'defaultAccount' => in_array('marcel', $accounts, true) ? 'marcel' : ($accounts[0] ?? '')]);
}
