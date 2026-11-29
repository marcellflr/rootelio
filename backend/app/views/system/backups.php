<div class="head"><div><h1>Backups</h1><p class="sub">Jede Nacht automatisch per Cronjob, die letzten <?= e(Settings::get('backup_keep')) ?> bleiben. Enthält alle Daten inkl. Dateien.</p></div>
  <form method="post"><?= Csrf::field() ?><button class="btn" type="submit">Jetzt sichern</button></form></div>
<div class="card table-wrap">
<?php if (!$backups): ?><p class="empty">Noch keine Sicherung.</p><?php else: ?>
<table class="table"><thead><tr><th>Datei</th><th>Größe</th><th></th></tr></thead><tbody>
  <?php foreach ($backups as $b): ?><tr><td><?= e($b['name']) ?></td><td><?= e(Backup::humanSize((int)$b['size'])) ?></td><td><a class="btn btn--ghost btn--sm" href="/backups/download?datei=<?= e(urlencode($b['name'])) ?>">Herunterladen</a></td></tr><?php endforeach ?>
</tbody></table>
<?php endif ?>
</div>
<p class="hint">Sicherungen enthalten Kundendaten – heruntergeladene Dateien bitte verschlüsselt aufbewahren.</p>
