<?php
declare(strict_types=1);

function website_index(): void
{
    $u = Auth::require();
    Perm::require($u, 'website.manage');
    $edited = [];
    foreach (Db::all('SELECT p.page, p.updated_at, u.name FROM cms_pages p LEFT JOIN users u ON u.id = p.updated_by') as $r) $edited[$r['page']] = $r;
    $groups = [];
    foreach (SiteSchema::pages() as $key => $p) $groups[$p['group']][$key] = $p + ['edited' => $edited[$key] ?? null, 'url' => SiteRenderer::pathOf($key)];
    render('website/index', [
        'title' => 'Website', 'u' => $u, 'groups' => $groups,
        'dirty' => Settings::get('cms_dirty', '0') === '1', 'publishedAt' => Settings::get('cms_published_at'),
        'site' => Updater::websiteRoot(), 'siteUrl' => SiteRenderer::siteUrl(),
    ]);
}

function website_page(string $key): void
{
    $u = Auth::require();
    Perm::require($u, 'website.manage');
    $schema = SiteSchema::pages()[$key] ?? abort(404, 'Diese Seite gibt es nicht.');
    if (is_post()) {
        Csrf::check();
        if (post('do') === 'reset') {
            SiteContent::reset($key);
            Activity::log('website', 'page', null, $schema['title'] . ': auf Startinhalt zurückgesetzt');
            flash('Auf den Startinhalt zurückgesetzt. Noch nicht veröffentlicht.');
        } else {
            try {
                SiteContent::save($key, (array)($_POST['f'] ?? []), (int)$u['id']);
            } catch (RuntimeException $ex) {
                flash($ex->getMessage(), 'error');
                redirect('website/seite/' . $key);
            }
            Activity::log('website', 'page', null, $schema['title'] . ' gespeichert');
            if (post('do') === 'publish') {
                try {
                    $r = SitePublisher::publish();
                    Activity::log('website', '', null, 'Veröffentlicht (' . $r['pages'] . ' Seiten)');
                    flash('Gespeichert und veröffentlicht. Die Änderung ist jetzt live.');
                } catch (Throwable $ex) {
                    flash('Gespeichert, aber Veröffentlichen fehlgeschlagen: ' . $ex->getMessage(), 'error');
                }
            } else {
                flash('Gespeichert. Noch nicht live – oben auf „Veröffentlichen“ klicken.');
            }
        }
        redirect('website/seite/' . $key);
    }
    render('website/page', [
        'title' => $schema['title'], 'u' => $u, 'key' => $key, 'schema' => $schema, 'content' => SiteContent::page($key),
        'media' => Media::all(), 'siteUrl' => SiteRenderer::siteUrl(), 'path' => SiteRenderer::pathOf($key),
    ]);
}

function website_preview(): void
{
    $u = Auth::require();
    Perm::require($u, 'website.manage');
    $key = get('seite', 'home');
    if (!isset(SiteSchema::pages()[$key]) || (SiteRenderer::pathOf($key) === null)) $key = 'home';
    $site = SiteRenderer::siteUrl();
    // Vorschau lädt Stylesheet, Skript und Bilder von der Website
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: $site; style-src 'self' 'unsafe-inline' $site; script-src $site; "
        . "frame-ancestors 'self'; form-action 'none'; base-uri 'none'; object-src 'none'");
    header('X-Frame-Options: SAMEORIGIN');
    echo (new SiteRenderer(SiteContent::all(), true, $site))->render($key);
}

function website_publish(): void
{
    $u = Auth::require();
    Perm::require($u, 'website.manage');
    Csrf::check();
    try {
        $r = SitePublisher::publish();
        Activity::log('website', '', null, 'Veröffentlicht (' . $r['pages'] . ' Seiten)');
        flash("Veröffentlicht: {$r['pages']} Seiten sind jetzt live.");
    } catch (Throwable $ex) {
        flash('Veröffentlichen fehlgeschlagen: ' . $ex->getMessage(), 'error');
    }
    back('website');
}

function website_media(): void
{
    $u = Auth::require();
    Perm::require($u, 'website.manage');
    if (is_post()) {
        Csrf::check();
        try {
            if (post('do') === 'delete') {
                Media::delete((int)post('id'));
                flash('Bild gelöscht.');
            } else {
                $files = $_FILES['images'] ?? null;
                $count = 0;
                if ($files && is_array($files['name'])) {
                    foreach (array_keys($files['name']) as $i) {
                        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                        Media::upload(['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                            'error' => $files['error'][$i], 'size' => $files['size'][$i]], (int)$u['id']);
                        $count++;
                    }
                }
                flash($count ? "$count " . ($count === 1 ? 'Bild' : 'Bilder') . ' hochgeladen.' : 'Bitte ein Bild auswählen.', $count ? 'ok' : 'error');
            }
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
        back('website/medien');
    }
    $media = Media::all();
    foreach ($media as &$m) $m['used'] = Media::usedIn($m['file']);
    render('website/media', ['title' => 'Bilder', 'u' => $u, 'media' => $media, 'siteUrl' => SiteRenderer::siteUrl(), 'dirOk' => Media::dir() !== null]);
}
