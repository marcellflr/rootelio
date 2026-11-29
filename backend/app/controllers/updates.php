<?php
declare(strict_types=1);

function system_updates(): void
{
    $u = Auth::require();
    Perm::require($u, 'updates.manage');
    $pending = Updater::pendingPath();

    if (is_post()) {
        Csrf::check();
        $action = post('action');
        try {
            if ($action === 'upload') {
                $f = $_FILES['package'] ?? null;
                if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Bitte eine ZIP-Datei auswählen.');
                if ($f['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException('Upload fehlgeschlagen' . (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                        ? ' – die Datei ist größer als erlaubt (' . ini_get('upload_max_filesize') . '). Leg sie stattdessen per FTP in den Ordner „werkbank/update“.' : '.'));
                }
                if (!move_uploaded_file($f['tmp_name'], $pending)) throw new RuntimeException('Die Datei konnte nicht gespeichert werden (Schreibrechte für storage/ prüfen).');
            } elseif ($action === 'ftp') {
                $name = basename(post('file'));
                $src = Updater::root() . '/update/' . $name;
                if (!preg_match('/\.zip$/i', $name) || !is_file($src) || !rename($src, $pending)) throw new RuntimeException('Die Datei im Ordner „update“ wurde nicht gefunden.');
            } elseif ($action === 'install') {
                if (!is_file($pending)) throw new RuntimeException('Kein Update-Paket vorhanden.');
                $r = Updater::install($pending);
                @unlink($pending);
                Updater::pruneBackups();
                Activity::log('update', '', null, 'Version ' . $r['version'] . ' (' . $r['files'] . ' Dateien)');
                flash("Version {$r['version']} installiert: {$r['files']} Dateien" . ($r['site'] ? ", davon {$r['site']} für die Website" : '')
                    . '. Ein Backup der alten Version liegt bereit.');
                redirect('updates');
            } elseif ($action === 'discard') {
                @unlink($pending);
                flash('Update-Paket verworfen.');
            } elseif ($action === 'rollback') {
                $v = Updater::rollback(post('backup'));
                Activity::log('update', '', null, 'Zurückgesetzt auf ' . $v);
                flash("Version $v wiederhergestellt.");
            }
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('updates');
    }

    render('system/updates', [
        'title'     => 'Updates',
        'u'         => $u,
        'current'   => Updater::current(),
        'check'     => is_file($pending) ? Updater::inspect($pending) : null,
        'drops'     => Updater::ftpDrops(),
        'backups'   => Updater::backups(),
        'history'   => Updater::history(),
        'site'      => Updater::websiteRoot(),
        'maxUpload' => ini_get('upload_max_filesize'),
        'zipOk'     => class_exists('ZipArchive'),
    ]);
}
