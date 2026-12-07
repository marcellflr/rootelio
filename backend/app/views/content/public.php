<?php /** @var ?array $req @var array $p @var array $items @var array $files @var array $progress @var bool $closed */ ?>
<?php if (!$req): ?>
  <section class="card"><div class="card__body"><h1>Link nicht gefunden</h1><p>Dieser Link ist nicht (mehr) gültig. Bitte melden Sie sich kurz bei uns – wir schicken Ihnen einen neuen.</p></div></section>
<?php return; endif ?>
<section class="card">
  <div class="card__body">
    <p class="ref"><?= e($p['c_company'] ?: $p['c_name'] ?: $p['title']) ?></p>
    <h1>Inhalte für Ihre Website</h1>
    <?php if (trim((string)$req['intro']) !== ''): ?><p><?= nl2br(e($req['intro'])) ?></p>
    <?php else: ?><p>Damit Ihre Website so wird, wie Sie sie sich vorstellen, brauche ich ein paar Dinge von Ihnen. Sie können alles nach und nach hier ablegen – der Link bleibt gültig, Sie müssen nichts auf einmal erledigen.</p><?php endif ?>
    <div class="progress progress--<?= (int)$progress['percent'] ?>" role="img" aria-label="<?= (int)$progress['done'] ?> von <?= (int)$progress['total'] ?> erledigt"><span></span></div>
    <p class="hint"><?= (int)$progress['done'] ?> von <?= (int)$progress['total'] ?> Punkten erledigt<?= $progress['some'] ? ' · ' . (int)$progress['some'] . ' angefangen' : '' ?>.</p>
    <?php if ($closed): ?><p class="flash">Vielen Dank – diese Sammlung ist abgeschlossen. Falls noch etwas fehlt, antworten Sie einfach auf meine letzte Mail.</p><?php endif ?>
  </div>
</section>

<div class="pub-items">
<?php foreach ($items as $i): $fs = $files[(int)$i['id']] ?? []; ?>
  <form method="post" enctype="multipart/form-data" class="pub-item<?= $i['done'] ? ' pub-item--done' : '' ?>" id="punkt-<?= (int)$i['id'] ?>"><?= Csrf::field() ?>
    <input type="hidden" name="item_id" value="<?= (int)$i['id'] ?>">
    <h2><span class="content-item__state<?= $i['done'] ? ' content-item__state--done' : '' ?>" aria-hidden="true"><?= $i['done'] ? '✓' : '' ?></span><?= e($i['label']) ?><?= $i['done'] ? ' <span class="sr-only">(erledigt)</span>' : '' ?></h2>
    <?php if ($i['hint'] !== ''): ?><p class="hint"><?= e($i['hint']) ?></p><?php endif ?>
    <div class="stack-form gap-t">
      <?php if ($i['kind'] !== 'file'): ?>
        <div class="field"><label for="t<?= (int)$i['id'] ?>">Ihr Text</label><textarea id="t<?= (int)$i['id'] ?>" name="text" rows="4" data-autogrow<?= $closed ? ' readonly' : '' ?>><?= e($i['text']) ?></textarea></div>
      <?php endif ?>
      <?php if ($i['kind'] !== 'text'): ?>
        <?php if ($fs): ?><ul class="pub-item__files"><?php foreach ($fs as $f): ?><li><span>📎 <?= e($f['name']) ?> <span class="muted">· <?= e(Files::human((int)$f['size'])) ?></span></span>
          <?php if (!$closed): ?><button class="linkbtn" type="submit" form="del-<?= (int)$f['id'] ?>">entfernen</button><?php endif ?></li><?php endforeach ?></ul><?php endif ?>
        <?php if (!$closed): ?><div class="field"><label for="f<?= (int)$i['id'] ?>">Dateien hinzufügen <small>(mehrere möglich, max. 15 MB pro Datei)</small></label><input id="f<?= (int)$i['id'] ?>" name="files[]" type="file" multiple></div><?php endif ?>
      <?php endif ?>
      <?php if (!$closed): ?>
        <label class="check"><input type="checkbox" name="done" value="1"<?= $i['done'] ? ' checked' : '' ?>> Das ist vollständig</label>
        <div><button class="btn btn--sm" type="submit">Speichern</button></div>
      <?php endif ?>
    </div>
  </form>
  <?php if (!$closed): foreach ($fs as $f): ?>
    <form method="post" id="del-<?= (int)$f['id'] ?>" data-confirm="„<?= e($f['name']) ?>“ entfernen?" hidden><?= Csrf::field() ?><input type="hidden" name="do" value="delete_file"><input type="hidden" name="file_id" value="<?= (int)$f['id'] ?>"></form>
  <?php endforeach; endif ?>
<?php endforeach ?>
</div>
<p class="hint">Ihre Dateien werden verschlüsselt übertragen, landen direkt bei ROOTELIO und werden nur für Ihr Projekt verwendet. Bitte keine Passwörter hier ablegen.</p>
