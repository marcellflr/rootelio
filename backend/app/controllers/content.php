<?php
declare(strict_types=1);

/* ═════════════ Inhalte-Sammler: öffentliche Seite für Kunden (ohne Anmeldung) ═════════════ */

function content_public(string $token): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    $req = Content::byToken($token);
    if (!$req) {
        http_response_code(404);
        render('content/public', ['title' => 'Inhalte', 'req' => null], 'layout_public');
        return;
    }
    $closed = $req['closed_at'] !== null;
    if (is_post() && !$closed) {
        Csrf::check();
        $limited = RateLimit::tooMany('content', 150, 3600);
        RateLimit::hit('content');
        if ($limited) {
            flash('Zu viele Änderungen in kurzer Zeit. Bitte in einer Stunde nochmal.', 'error');
        } elseif (post('do') === 'delete_file') {
            flash(Content::deleteFile($req, (int)post('file_id')) ? 'Datei entfernt.' : 'Diese Datei gibt es nicht mehr.');
        } else {
            $item = Db::one('SELECT * FROM content_items WHERE id = ? AND request_id = ?', [(int)post('item_id'), $req['id']]);
            if ($item) {
                $errors = Content::saveItem($req, $item, (string)($_POST['text'] ?? ''), post('done') === '1', Content::uploadList($_FILES['files'] ?? null));
                flash($errors ? implode(' ', $errors) : '„' . $item['label'] . '“ gespeichert. Danke!', $errors ? 'error' : 'ok');
                redirect('inhalte/' . $token . '#punkt-' . $item['id']);
            }
        }
        redirect('inhalte/' . $token);
    }
    $p = Db::one('SELECT p.title, c.name AS c_name, c.company AS c_company FROM projects p LEFT JOIN customers c ON c.id = p.customer_id WHERE p.id = ?', [$req['project_id']]);
    $items = Content::items((int)$req['id']);
    $files = Content::files((int)$req['id']);
    render('content/public', ['title' => 'Inhalte für Ihre Website', 'req' => $req, 'p' => $p, 'items' => $items, 'files' => $files,
        'progress' => Content::progress($items, $files), 'closed' => $closed], 'layout_public');
}
