<?php
declare(strict_types=1);

function meeting_or_404(array $u, int $id): array
{
    $m = Meetings::find($id);
    if (!$m) abort(404, 'Dieses Gespräch gibt es nicht.');
    if ($m['ticket_id']) ticket_or_404($u, (int)$m['ticket_id']);
    elseif ($m['project_id']) project_or_404($u, (int)$m['project_id']);
    return $m;
}

function meetings_from_ticket(string $id): void
{
    $u = Auth::require();
    Csrf::check();
    $t = ticket_or_404($u, (int)$id);
    redirect('gespraeche/' . Meetings::start($t, null, $u));
}

function meetings_from_project(string $id): void
{
    $u = Auth::require();
    Csrf::check();
    $p = project_or_404($u, (int)$id);
    redirect('gespraeche/' . Meetings::start(null, $p, $u));
}

function meetings_edit(string $id): void
{
    $u = Auth::require();
    $m = meeting_or_404($u, (int)$id);
    if (is_post()) {
        Csrf::check();
        $do = post('do');
        try {
            if ($m['status'] === 'draft' && $do !== 'delete') Meetings::saveDraft((int)$m['id'], $_POST);
            if ($do === 'autosave') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'at' => date('H:i:s')]);
                exit;
            }
            if ($do === 'begin' && !$m['started_at']) {
                Db::update('meetings', ['started_at' => now()], (int)$m['id']);
            } elseif ($do === 'finish') {
                $done = Meetings::finish((int)$m['id'], $u, (bool)post('create_project'));
                flash('Gespräch gespeichert – Notiz, Kontaktdaten' . ($done['project_id'] ? ', kostenlose Zeit' : '') . ($done['followup_date'] ? ' und Wiedervorlage' : '') . ' sind eingetragen.');
                redirect($done['project_id'] ? 'projekte/' . $done['project_id'] . '#notizen' : 'tickets/' . $done['ticket_id']);
            } elseif ($do === 'delete' && $m['status'] === 'draft') {
                Db::delete('meetings', (int)$m['id']);
                flash('Gesprächsentwurf verworfen.');
                redirect($m['ticket_id'] ? 'tickets/' . $m['ticket_id'] : 'projekte/' . $m['project_id']);
            }
        } catch (RuntimeException $ex) {
            if ($do === 'autosave') { http_response_code(409); header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => $ex->getMessage()]); exit; }
            flash($ex->getMessage(), 'error');
        }
        redirect('gespraeche/' . $m['id']);
    }
    $m = Meetings::find((int)$m['id']);
    $t = $m['ticket_id'] ? Db::one('SELECT * FROM tickets WHERE id = ?', [$m['ticket_id']]) : null;
    $p = $m['project_id'] ? Db::one('SELECT * FROM projects WHERE id = ?', [$m['project_id']]) : null;
    $firstMsg = $t ? Db::one("SELECT body FROM ticket_messages WHERE ticket_id = ? AND direction = 'in' ORDER BY id LIMIT 1", [$t['id']]) : null;
    render('meetings/edit', ['title' => 'Erstgespräch', 'u' => $u, 'm' => $m, 't' => $t, 'p' => $p, 'request' => $firstMsg['body'] ?? '']);
}

function meetings_guide(): void
{
    $u = Auth::require();
    Perm::require($u, 'settings.manage');
    $error = '';
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'reset') {
            Settings::set('meeting_guide', '');
            flash('Standard-Leitfaden wiederhergestellt.');
            redirect('gespraeche/leitfaden');
        }
        $txt = trim(str_replace("\r\n", "\n", (string)($_POST['guide'] ?? '')));
        $parsed = Meetings::parseGuide($txt);
        $asks = array_sum(array_map(fn($s) => count(array_filter($s['items'], fn($i) => $i['type'] !== 'say')), $parsed));
        if ($asks === 0) $error = 'Der Leitfaden braucht mindestens eine Frage („- Frage“) oder einen Abhakpunkt („[ ] Punkt“).';
        else {
            Settings::set('meeting_guide', mb_substr($txt, 0, 20000));
            Activity::log('settings', '', null, 'Gesprächsleitfaden');
            flash('Gespeichert. Gilt für alle neuen Gespräche; laufende Entwürfe behalten ihre Fassung.');
            redirect('gespraeche/leitfaden');
        }
    }
    $text = $error ? (string)($_POST['guide'] ?? '') : Meetings::guideText();
    render('meetings/guide', ['title' => 'Gesprächsleitfaden', 'u' => $u, 'text' => $text, 'error' => $error, 'sections' => Meetings::parseGuide($text)]);
}
