<div class="head"><div><h1>Updates</h1>
  <p class="sub">Installiert: <b>Version <?= e($current['version']) ?></b><?= !empty($current['released']) ? ' vom ' . e(format_date($current['released'])) : '' ?>
    · Website: <?= $site ? '<span class="muted">' . e(basename($site)) . '/ gefunden</span>' : '<span class="error">Ordner nicht gefunden</span>' ?></p></div></div>

<?php if (!$zipOk): ?><div class="flash flash--error">Auf dem Server fehlt die PHP-Erweiterung „zip“. Updates sind so nicht möglich.</div><?php endif ?>

<div class="grid2">
  <div class="stack">
    <?php if ($check): $m = $check['manifest']; ?>
    <section class="card">
      <h2>Bereit zur Installation <small><?= e($m['version'] ?? '?') ?></small></h2>
      <div class="card__body">
        <?php foreach ($check['errors'] as $err): ?><div class="flash flash--error"><?= e($err) ?></div><?php endforeach ?>
        <?php foreach ($check['warnings'] as $w): ?><div class="flash flash--warn"><?= e($w) ?></div><?php endforeach ?>
        <?php if ($m): ?>
          <p><b>Version <?= e($m['version']) ?></b><?= !empty($m['released']) ? ' vom ' . e(format_date($m['released'])) : '' ?>
            <?php if (version_compare((string)$m['version'], (string)$current['version'], '<=')): ?><span class="badge">nicht neuer als die installierte</span><?php endif ?></p>
          <?php if (!empty($m['changes'])): ?><ul><?php foreach ((array)$m['changes'] as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul><?php endif ?>
          <p class="muted"><?= count($check['files']) ?> Dateien, davon <?= (int)$check['site'] ?> für die Website. Konfiguration, Daten und Zugangsdaten werden nicht angefasst.</p>
        <?php endif ?>
        <div class="inline">
          <?php if ($check['ok']): ?>
            <form method="post" data-confirm="Version <?= e($m['version']) ?> jetzt installieren? Vorher wird automatisch gesichert."><?= Csrf::field() ?><input type="hidden" name="action" value="install"><button class="btn" type="submit">Jetzt installieren</button></form>
          <?php endif ?>
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="discard"><button class="btn btn--ghost" type="submit">Verwerfen</button></form>
        </div>
      </div>
    </section>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data" class="card">
      <h2>Update hochladen</h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="action" value="upload">
        <p>Die Update-ZIP <b>unverändert</b> auswählen – nicht entpacken. Vor der Installation siehst du, was sich ändert.</p>
        <input type="file" name="package" accept=".zip,application/zip" required aria-label="Update-Paket">
        <p class="hint">Max. <?= e($maxUpload) ?>. Größere Pakete per FTP in den Ordner <code>werkbank/update/</code> legen.</p>
        <button class="btn" type="submit">Hochladen & prüfen</button>
      </div>
    </form>
    <?php if ($drops): ?>
    <section class="card"><h2>Per FTP abgelegt</h2>
      <ul class="list"><?php foreach ($drops as $d): ?><li class="inline"><span class="t"><?= e(basename($d)) ?></span>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="ftp"><input type="hidden" name="file" value="<?= e(basename($d)) ?>"><button class="btn btn--ghost btn--sm" type="submit">Prüfen</button></form></li><?php endforeach ?></ul>
    </section>
    <?php endif ?>
    <?php endif ?>

    <?php if ($history): ?>
    <section class="card"><h2>Verlauf</h2>
      <ul class="list"><?php foreach ($history as $h): ?>
        <li><span class="t"><?= $h['action'] === 'install' ? 'Update ' . e($h['from'] ?? '?') . ' → ' . e($h['to'] ?? '?') : 'Zurückgesetzt auf ' . e($h['to'] ?? '?') ?></span>
          <div class="m"><?= e(format_date($h['at'] ?? '', 'd.m.Y H:i')) ?> · <?= e($h['user'] ?? '') ?><?= isset($h['files']) ? ' · ' . (int)$h['files'] . ' Dateien' : '' ?></div></li>
      <?php endforeach ?></ul>
    </section>
    <?php endif ?>
  </div>

  <aside class="card"><h2>Zurücksetzen</h2>
    <?php if (!$backups): ?><p class="empty">Noch keine Sicherungen. Vor jedem Update wird automatisch eine angelegt.</p><?php else: ?>
    <ul class="list"><?php foreach ($backups as $b): ?>
      <li><span class="t">Version <?= e($b['version']) ?></span><div class="m"><?= e(date('d.m.Y H:i', (int)$b['time'])) ?> · <?= e(Files::human((int)$b['size'])) ?></div>
        <form method="post" data-confirm="Dateien auf Version <?= e($b['version']) ?> zurücksetzen?"><?= Csrf::field() ?><input type="hidden" name="action" value="rollback"><input type="hidden" name="backup" value="<?= e($b['name']) ?>"><button class="linkbtn" type="submit">auf diese Version zurück</button></form></li>
    <?php endforeach ?></ul>
    <p class="hint card__body">Setzt Werkbank- und Website-Dateien zurück. Die Datenbank bleibt, wie sie ist – eine Sicherung von vor dem Update liegt unter „Backups“.</p>
    <?php endif ?>
  </aside>
</div>
