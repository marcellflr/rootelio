<?php
declare(strict_types=1);

/* ═════════════ Akquise: Leads sammeln, Website prüfen, Demo planen, anschreiben ═════════════ */

function lead_or_404(int $id): array
{
    $l = Leads::find($id);
    if (!$l) abort(404, 'Diesen Lead gibt es nicht (mehr).');
    return $l;
}

function leads_board(): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    $q = trim(get('q'));
    $where = '1 = 1';
    $params = [];
    if ($q !== '') {
        $where = '(company LIKE ? OR contact_name LIKE ? OR city LIKE ? OR trade LIKE ? OR ref LIKE ? OR website LIKE ?)';
        $params = array_fill(0, 6, '%' . $q . '%');
    }
    $leads = Db::all("SELECT * FROM leads WHERE $where ORDER BY last_activity_at DESC", $params);
    $cols = array_fill_keys(Leads::BOARD, []);
    $dropped = [];
    foreach ($leads as $l) {
        if ($l['stage'] === 'dropped') $dropped[] = $l;
        elseif (isset($cols[$l['stage']])) $cols[$l['stage']][] = $l;
    }
    $due = [];
    foreach (Leads::due() as $d) $due[(int)$d['lead']['id']][] = $d;
    render('leads/board', ['title' => 'Akquise', 'u' => $u, 'cols' => $cols, 'dropped' => $dropped, 'due' => $due, 'dueList' => Leads::due(), 'q' => $q,
        'showDropped' => get('ablage') === '1']);
}

function leads_new(): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    $errors = [];
    if (is_post()) {
        Csrf::check();
        [$lead, $errors] = Leads::save(null, $_POST, (int)$u['id']);
        if ($lead) {
            if (post('check') === '1' && $lead['website'] !== '') {
                $res = Leads::runCheck($lead, (int)$u['id']);
                flash($res['ok'] ? 'Lead angelegt und Website geprüft.' : 'Lead angelegt. Website-Check: ' . $res['error'], $res['ok'] ? 'ok' : 'error');
            } else {
                flash('Lead angelegt.');
            }
            if ($lead['blocked']) flash('Achtung: Dieser Betrieb steht auf der Sperrliste und wird nicht angeschrieben.', 'error');
            redirect('akquise/' . $lead['id']);
        }
    }
    render('leads/new', ['title' => 'Neuer Lead', 'u' => $u, 'errors' => $errors]);
}

function leads_show(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    $l = lead_or_404((int)$id);
    $tpls = Leads::channelTemplates('mail');
    $letters = Leads::channelTemplates('letter');
    $kind = get('mail') === 'followup' || in_array($l['stage'], ['contacted', 'followup'], true) && get('mail') !== 'first' ? 'followup' : 'first';
    $lkind = get('brief') === 'followup' || in_array($l['stage'], ['contacted', 'followup'], true) && get('brief') !== 'first' ? 'followup' : 'first';
    $via = get('via') === 'mail' || get('mail') !== '' ? 'mail' : 'letter';
    $accounts = Perm::sendableAccounts($u);
    $default = in_array('marcel', $accounts, true) ? 'marcel' : ($accounts[0] ?? '');
    render('leads/show', [
        'title' => $l['company'], 'u' => $u, 'l' => $l, 'check' => Leads::check($l), 'events' => Leads::events((int)$l['id']),
        'selected' => array_filter(explode(',', (string)$l['findings_selected'])), 'tpls' => $tpls, 'kind' => $kind,
        'subject' => Leads::fill($tpls[$kind]['subject'], $l, $u['name']), 'body' => Leads::fill($tpls[$kind]['body'], $l, $u['name']),
        'letters' => $letters, 'lkind' => $lkind, 'via' => $via,
        'lsubject' => Leads::fill($letters[$lkind]['subject'], $l, $u['name']), 'lbody' => Leads::fill($letters[$lkind]['body'], $l, $u['name']),
        'accounts' => $accounts, 'defaultAccount' => $default, 'answer' => $l['contacted_at'] ? Leads::answerTicket($l) : null,
        'ticket' => $l['ticket_id'] ? Db::one('SELECT id, ref, status FROM tickets WHERE id = ?', [$l['ticket_id']]) : null,
        'due' => array_values(array_filter(Leads::due(), fn($d) => (int)$d['lead']['id'] === (int)$l['id'])),
    ]);
}

function leads_action(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    Csrf::check();
    $l = lead_or_404((int)$id);
    $uid = (int)$u['id'];
    $back = 'akquise/' . $l['id'];
    try {
        switch (post('do')) {
            case 'save':
                [$saved, $errors] = Leads::save($l, $_POST, $uid);
                if ($errors) { flash(implode(' ', $errors), 'error'); break; }
                flash('Gespeichert.');
                if ($saved['blocked'] && !$l['blocked']) flash('Gespeichert – achtung: Dieser Betrieb steht auf der Sperrliste.', 'error');
                break;
            case 'stage':
                $stage = (string)post('stage');
                if ($stage === 'talk' && !$l['ticket_id']) {
                    $t = Leads::toTicket($l, $u);
                    flash("Gespräch angelegt: Ticket {$t['ref']}.");
                } elseif ($stage === 'dropped') {
                    Leads::drop($l, true, '', $uid);
                    flash('Als „Kein Interesse“ abgelegt und auf die Sperrliste gesetzt.');
                } else {
                    Leads::setStage($l, $stage, $uid);
                }
                if (post('from') === 'board') redirect('akquise' . (post('q') !== '' ? '?q=' . rawurlencode(post('q')) : ''));
                break;
            case 'check':
                if ($l['website'] === '') { flash('Bitte zuerst eine Website eintragen.', 'error'); break; }
                $res = Leads::runCheck($l, $uid);
                flash($res['ok'] ? 'Website geprüft.' : 'Website-Check: ' . $res['error'], $res['ok'] ? 'ok' : 'error');
                break;
            case 'findings':
                $keys = array_map('strval', (array)($_POST['f'] ?? []));
                $valid = array_column(Leads::check($l)['findings'] ?? [], 'key');
                Db::update('leads', ['findings_selected' => implode(',', array_intersect($keys, $valid)), 'updated_at' => now()], (int)$l['id']);
                flash('Auswahl gespeichert.');
                redirect($back . '#mail');
            case 'demo':
                Leads::saveDemo($l, (string)post('demo_url'), (string)post('demo_state'), $uid);
                flash('Demo gespeichert.');
                break;
            case 'note':
                if (trim((string)post('note')) === '') break;
                Leads::event((int)$l['id'], 'note', trim((string)post('note')), $uid);
                flash('Notiz gespeichert.');
                break;
            case 'send':
                $kind = post('kind') === 'followup' ? 'followup' : 'first';
                Leads::send($l, (string)post('account'), $kind, (string)post('subject'), (string)post('body'), $u);
                flash($kind === 'followup' ? 'Nachfass-Mail gesendet.' : 'Mail gesendet. Ich erinnere dich in ' . Leads::followupDays() . ' Tagen ans Nachfassen.');
                break;
            case 'letter_pdf':
                $pdf = Leads::letterPdf($l, (string)post('subject'), (string)post('body'));
                Activity::log('lead', 'lead', (int)$l['id'], 'Brief-PDF erzeugt: ' . $l['company']);
                send_pdf($pdf, 'Brief ' . $l['ref'] . ' ' . DemoKit::slug((string)$l['company']) . '.pdf');
            case 'letter_sent':
                $kind = post('kind') === 'followup' ? 'followup' : 'first';
                Leads::markLetter($l, $kind, (string)post('subject'), (string)post('body'), $u);
                flash($kind === 'followup' ? 'Nachfass-Brief vermerkt.' : 'Brief vermerkt. Ich erinnere dich in ' . Leads::followupDays() . ' Tagen ans Nachfassen.');
                break;
            case 'ticket':
                $t = Leads::toTicket($l, $u);
                flash("Übernommen als Ticket {$t['ref']}.");
                redirect('tickets/' . $t['id']);
            case 'drop':
                Leads::drop($l, post('block') === '1', trim((string)post('why')), $uid);
                flash(post('block') === '1' ? 'Abgelegt und auf die Sperrliste gesetzt.' : 'Als „Kein Interesse“ abgelegt.');
                break;
            case 'revive':
                Leads::setStage($l, $l['contacted_at'] ? 'contacted' : 'checked', $uid, 'reaktiviert');
                flash('Wieder auf dem Board. Hinweis: Die Sperrliste bleibt bestehen, bis du den Eintrag unter „Vorlagen & Einstellungen“ entfernst.');
                break;
            case 'delete':
                Perm::require($u, 'delete');
                if ($demo = DemoKit::forLead((int)$l['id'])) DemoKit::purge($demo, $uid);
                Leads::delete($l);
                Activity::log('lead', 'lead', (int)$l['id'], 'Gelöscht: ' . $l['company']);
                flash('Lead gelöscht.');
                redirect('akquise');
            default:
                abort(400, 'Unbekannte Aktion.');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect($back);
}

function leads_templates(): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'unblock') {
            $n = Leads::unblock((string)post('email'), (string)post('website'));
            flash($n ? 'Von der Sperrliste entfernt.' : 'Dazu gab es keinen Eintrag auf der Sperrliste.', $n ? 'ok' : 'error');
        } elseif (post('do') === 'block') {
            if (post('email') === '' && post('website') === '') flash('Bitte E-Mail oder Website angeben.', 'error');
            else { Leads::block((string)post('email'), (string)post('website')); flash('Auf die Sperrliste gesetzt.'); }
        } else {
            foreach (array_keys(Leads::TEMPLATE_LABELS) as $k) {
                foreach (['subject', 'body'] as $f) {
                    $v = trim(str_replace("\r\n", "\n", (string)post("{$k}_$f")));
                    $def = constant('Leads::DEFAULT_' . strtoupper($k) . ($f === 'subject' ? '_SUBJECT' : ''));
                    Settings::set("lead_tpl_{$k}_$f", $v !== '' ? $v : $def);
                }
            }
            Settings::set('lead_followup_days', (string)max(2, min(60, (int)post('followup_days'))));
            Settings::set('lead_demo_days', (string)max(7, min(180, (int)post('demo_days'))));
            Activity::log('lead', '', null, 'Vorlagen & Einstellungen geändert');
            flash('Gespeichert.');
        }
        redirect('akquise/vorlagen');
    }
    render('leads/templates', ['title' => 'Akquise: Vorlagen', 'u' => $u, 'tpls' => Leads::templates(),
        'blocked' => (int)Db::value('SELECT COUNT(*) FROM lead_blocklist')]);
}

/* ═════════════ Demo-Generator ═════════════ */

function leads_demo(string $id): void
{
    $u = Auth::require();
    Perm::require($u, 'leads.manage');
    $l = lead_or_404((int)$id);
    $uid = (int)$u['id'];
    $back = 'akquise/' . $l['id'] . '/demo';
    $demo = DemoKit::forLead((int)$l['id']);
    if (is_post()) {
        Csrf::check();
        try {
            switch (post('do')) {
                case 'create':
                    if (!$demo) DemoKit::create($l, (string)post('preset'), $u);
                    flash('Demo angelegt – Texte sind vorausgefüllt. Prüfen, Bilder ergänzen, veröffentlichen.');
                    break;
                case 'preset':
                    if (!$demo) break;
                    $preset = (string)post('preset');
                    if (!isset(DemoKit::presets()[$preset])) break;
                    $old = DemoKit::data($demo);
                    $fresh = DemoKit::defaults($preset, $l, $u);
                    // Betriebsdaten behalten, Texte der neuen Vorlage übernehmen
                    foreach (['company', 'tagline', 'city', 'phone', 'email', 'address', 'owner', 'signoff', 'good', 'findings', 'review', 'review_name', 'about', 'domain'] as $k) $fresh[$k] = $old[$k] ?? $fresh[$k];
                    DemoKit::update($demo, $fresh, $demo['slug']);
                    flash('Vorlage gewechselt: ' . DemoKit::labels()[$preset] . '. Texte und Farben der Vorlage wurden übernommen.');
                    break;
                case 'save':
                    if (!$demo) break;
                    $data = DemoKit::fromInput($_POST, DemoKit::data($demo));
                    if ($data['company'] === '') throw new RuntimeException('Bitte den Namen des Betriebs angeben.');
                    $demo = DemoKit::update($demo, $data, (string)post('slug'));
                    foreach (array_keys(DemoKit::IMAGES) as $role) {
                        if (in_array($role, (array)($_POST['remove_img'] ?? []), true)) DemoKit::removeImage((int)$demo['id'], $role);
                        $f = $_FILES['img_' . $role] ?? null;
                        if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) DemoKit::storeImage((int)$demo['id'], $role, $f, $uid);
                    }
                    Db::update('demos', ['updated_at' => now()], (int)$demo['id']);
                    if (post('go') === 'deploy') {
                        $url = DemoKit::deploy(DemoKit::find((int)$demo['id']), $uid);
                        flash('Demo ist online: ' . $url);
                    } else {
                        flash($demo['status'] === 'online' ? 'Gespeichert. Mit „Veröffentlichen“ landet die neue Fassung online.' : 'Gespeichert.');
                    }
                    break;
                case 'deploy':
                    if (!$demo) break;
                    flash('Demo ist online: ' . DemoKit::deploy($demo, $uid));
                    break;
                case 'remove':
                    if (!$demo) break;
                    $ok = DemoKit::remove($demo, $uid);
                    flash($ok ? 'Demo-Ordner gelöscht. Die Einstellungen bleiben hier gespeichert.' : 'Als gelöscht markiert – einen Ordner auf dem Webspace gab es nicht (mehr).');
                    break;
                default:
                    abort(400, 'Unbekannte Aktion.');
            }
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect($back);
    }
    render('leads/demo', [
        'title' => 'Demo · ' . $l['company'], 'u' => $u, 'l' => $l, 'demo' => $demo,
        'd' => $demo ? DemoKit::data($demo) : null, 'images' => $demo ? DemoKit::images((int)$demo['id']) : [],
        'guess' => DemoKit::guessPreset((string)$l['trade']), 'dirOk' => DemoKit::dir() !== null,
    ]);
}
