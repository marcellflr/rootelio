<?php
declare(strict_types=1);

/* ═════════════ Schnittstelle für rootelio.de/termin (über website/api/termine.php) ═════════════ */

function api_bookings(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $expected = (string)config('intake_token', '');
    if (strlen($expected) < 32 || !hash_equals($expected, (string)($_SERVER['HTTP_X_INTAKE_TOKEN'] ?? ''))) {
        http_response_code(403);
        exit('{"ok":false,"error":"forbidden"}');
    }
    // Die Website reicht die IP des Besuchers weiter (nur gehasht für das Rate-Limit genutzt)
    $fwd = (string)($_SERVER['HTTP_X_CLIENT_IP'] ?? '');
    if (filter_var($fwd, FILTER_VALIDATE_IP)) $_SERVER['REMOTE_ADDR'] = $fwd;
    $out = fn(array $d, int $code = 200) => (http_response_code($code) || true) && exit(json_encode($d, JSON_UNESCAPED_UNICODE));

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $out(['ok' => true, 'enabled' => Bookings::enabled(), 'minutes' => Bookings::duration(), 'forms' => Bookings::forms(), 'slots' => Bookings::available()]);
    }
    $d = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($d)) $out(['ok' => false, 'error' => 'bad_request'], 400);
    $action = (string)($d['action'] ?? '');
    if (in_array($action, ['book', 'cancel'], true)) {
        if (RateLimit::tooMany('booking', 8, 3600)) $out(['ok' => false, 'message' => 'Zu viele Versuche. Bitte versuch es später noch einmal oder schreib mir eine Mail.'], 429);
        RateLimit::hit('booking');
    }
    try {
        if ($action === 'book') {
            if (!Bookings::enabled()) $out(['ok' => false, 'message' => 'Die Online-Buchung ist gerade nicht aktiv.'], 409);
            $b = Bookings::book($d);
            $out(['ok' => true, 'label' => Bookings::label($b['starts_at'], true), 'form' => Bookings::FORMS[$b['form']], 'email' => $b['email'],
                'jitsi' => $b['form'] === 'video' ? Bookings::jitsi($b) : '', 'ics' => base64_encode(Bookings::ics($b))]);
        }
        $b = Bookings::byToken((string)($d['token'] ?? ''));
        if (!$b) $out(['ok' => false, 'message' => 'Diesen Termin gibt es nicht (mehr).'], 404);
        if ($action === 'info') {
            $out(['ok' => true, 'status' => $b['status'], 'label' => Bookings::label($b['starts_at'], true), 'form' => Bookings::FORMS[$b['form']],
                'name' => trim(explode(' ', $b['name'])[0] ?? ''), 'past' => strtotime($b['starts_at']) < time()]);
        }
        if ($action === 'cancel') {
            Bookings::cancel($b, 'customer', mb_substr(trim((string)($d['reason'] ?? '')), 0, 1000));
            $out(['ok' => true]);
        }
        $out(['ok' => false, 'error' => 'unknown_action'], 400);
    } catch (BookingError $ex) {
        $out(['ok' => false, 'errors' => $ex->errors, 'message' => $ex->getMessage()], 422);
    } catch (RuntimeException $ex) {
        $out(['ok' => false, 'message' => $ex->getMessage()], 409);
    }
}

/** Abonnierbarer Kalender (iPhone: Einstellungen › Kalender › Accounts › Kalenderabo hinzufügen) */
function bookings_feed(string $token): void
{
    if (!hash_equals(Bookings::feedToken(), $token)) { http_response_code(404); exit; }
    header('Content-Type: text/calendar; charset=utf-8');
    header('Cache-Control: private, max-age=300');
    echo Bookings::feed();
}

/* ═════════════ Verwaltung ═════════════ */

function bookings_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'bookings.manage');
    if (is_post()) {
        Csrf::check();
        try {
            switch (post('do')) {
                case 'add':
                    $n = Bookings::addSlots(post('date'), post('times'), (int)post('weeks') ?: 1);
                    flash($n ? "$n " . ($n === 1 ? 'Termin' : 'Termine') . ' freigegeben.' : 'Keine neuen Termine – die Zeiten gibt es schon oder sie liegen in der Vergangenheit.', $n ? 'ok' : 'error');
                    break;
                case 'delete':
                    $ids = array_map('intval', (array)($_POST['slots'] ?? [post('slot_id')]));
                    $in = implode(',', array_filter($ids)) ?: '0';
                    $n = Db::run("UPDATE booking_slots SET status = 'deleted' WHERE id IN ($in) AND status = 'free'")->rowCount();
                    flash("$n freie " . ($n === 1 ? 'Termin' : 'Termine') . ' entfernt.');
                    break;
                case 'cancel':
                    $b = Bookings::find((int)post('booking_id'));
                    if (!$b) throw new RuntimeException('Buchung nicht gefunden.');
                    Bookings::cancel($b, 'owner', trim((string)($_POST['reason'] ?? '')));
                    flash('Termin abgesagt, der Kunde hat eine Mail bekommen.');
                    break;
                case 'refresh':
                    CalDav::busy(true);
                    flash(Settings::get('caldav_error', '') ?: 'Kalender abgeglichen.', Settings::get('caldav_error', '') ? 'error' : 'ok');
                    break;
            }
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('termine');
    }
    $slots = Bookings::upcoming();
    $days = [];
    foreach ($slots as $s) $days[substr($s['starts_at'], 0, 10)][] = $s;
    render('bookings/index', ['title' => 'Termine', 'u' => $u, 'days' => $days,
        'publicCount' => count(Bookings::available()), 'feedUrl' => abs_url('kalender/' . Bookings::feedToken() . '.ics')]);
}

function bookings_settings(): void
{
    $u = Auth::require();
    Perm::require($u, 'settings.manage');
    if (is_post()) {
        Csrf::check();
        Settings::set('booking_enabled', post('booking_enabled') ? '1' : '0');
        Settings::set('booking_minutes', (string)max(15, min(120, (int)post('booking_minutes'))));
        Settings::set('booking_lead_hours', (string)max(0, min(168, (int)post('booking_lead_hours'))));
        Settings::set('booking_weeks', (string)max(1, min(12, (int)post('booking_weeks'))));
        Settings::set('booking_reminders', post('booking_reminders') ? '1' : '0');
        $forms = array_values(array_intersect(array_keys(Bookings::FORMS), (array)($_POST['forms'] ?? [])));
        Settings::set('booking_forms', implode(',', $forms ?: ['phone']));
        // Video-Anbieter
        $vb = post('video_base') === 'custom' ? rtrim(trim(post('video_custom')), '/') : post('video_base');
        if ($vb !== '' && preg_match('#^https://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9._/-]*)?$#i', $vb)) Settings::set('video_base', $vb);
        elseif (post('video_base') === 'custom') { flash('Die Adresse des Video-Servers muss mit https:// beginnen, z. B. https://meet.example.de', 'error'); redirect('termine/einstellungen#video'); }
        // Kalender (iCloud)
        if (post('caldav_remove')) {
            foreach (['caldav_user', 'caldav_pass', 'caldav_busy', 'caldav_error', 'caldav_names'] as $k) Settings::set($k, '');
        } else {
            $url = trim(post('caldav_url')) ?: 'https://caldav.icloud.com';
            if (!preg_match('#^https://#', $url) && config('env') !== 'development') { flash('Die Kalender-Adresse muss mit https:// beginnen.', 'error'); redirect('termine/einstellungen'); }
            Settings::set('caldav_url', $url);
            Settings::set('caldav_user', trim(post('caldav_user')));
            if (trim((string)($_POST['caldav_pass'] ?? '')) !== '') Settings::set('caldav_pass', Totp::seal(preg_replace('/\s+/', '', (string)$_POST['caldav_pass']) ?? ''));
            Settings::set('caldav_calendars', trim(post('caldav_calendars')));
            Settings::set('caldav_allday', post('caldav_allday') ? '1' : '0');
        }
        Activity::log('settings', '', null, 'Terminbuchung');
        if (CalDav::configured()) {
            CalDav::busy(true);
            $err = Settings::get('caldav_error', '');
            flash($err ? 'Gespeichert – aber der Kalender-Abgleich klappt noch nicht: ' . $err : 'Gespeichert. Kalender verbunden (' . (Settings::get('caldav_names', '') ?: 'keine Kalender gefunden') . ').', $err ? 'error' : 'ok');
        } else flash('Gespeichert.');
        if (post('booking_enabled') && Settings::get('cms_dirty', '0') !== '1') Settings::set('cms_dirty', '1');
        redirect('termine/einstellungen');
    }
    render('bookings/settings', ['title' => 'Terminbuchung', 'u' => $u, 'feedUrl' => abs_url('kalender/' . Bookings::feedToken() . '.ics')]);
}
