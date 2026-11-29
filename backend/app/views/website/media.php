<div class="head"><div><p class="ref"><a href="/website">Website</a></p><h1>Bilder</h1><p class="sub">JPG, PNG, WebP oder GIF bis 15 MB. Große Fotos werden automatisch verkleinert, Standortdaten entfernt.</p></div></div>
<?php if (!$dirOk): ?><div class="flash flash--error">Der Ordner der Website ist nicht beschreibbar.</div><?php endif ?>
<form method="post" enctype="multipart/form-data" class="card dropzone" data-dropzone>
  <?= Csrf::field() ?><input type="hidden" name="do" value="upload">
  <div class="card__body"><label for="images" class="dropzone__label"><b>Bilder auswählen</b> oder hierher ziehen</label>
    <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-autosubmit-files></div>
  <noscript><button class="btn" type="submit">Hochladen</button></noscript>
</form>
<?php if (!$media): ?><p class="empty">Noch keine Bilder.</p><?php else: ?>
<ul class="media">
  <?php foreach ($media as $m): ?>
  <li class="media__item">
    <img src="<?= e($siteUrl . '/media/' . $m['file']) ?>" alt="" loading="lazy">
    <div class="media__meta"><span class="media__name" title="<?= e($m['file']) ?>"><?= e($m['file']) ?></span>
      <span class="muted"><?= (int)$m['width'] ?> × <?= (int)$m['height'] ?> · <?= e(Files::human((int)$m['size'])) ?></span>
      <span class="muted"><?= $m['used'] ? 'verwendet: ' . e(implode(', ', $m['used'])) : 'nicht verwendet' ?></span>
      <?php if (!$m['used']): ?><form method="post" data-confirm="Bild löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="linkbtn linkbtn--danger" type="submit">Löschen</button></form><?php endif ?></div>
  </li>
  <?php endforeach ?>
</ul>
<?php endif ?>
