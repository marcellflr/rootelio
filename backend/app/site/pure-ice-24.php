<section class="page-head"><div class="wrap"><p class="eyebrow"><a href="<?= $r->e($r->link('/projekte')) ?>">Projekte</a> · <?= $r->e($p['services']) ?></p>
  <h1 class="h1"><?= $r->e($p['title']) ?></h1>
  <dl class="meta"><div><dt>Kunde</dt><dd><?= $r->e($p['client']) ?></dd></div><div><dt>Leistungen</dt><dd><?= $r->e($p['services']) ?></dd></div>
    <?php if ($p['live_url']): ?><div><dt>Live</dt><dd><a href="<?= $r->e($p['live_url']) ?>" rel="noopener"><?= $r->e(preg_replace('#^https?://#', '', $p['live_url'])) ?> ↗</a></dd></div><?php endif ?></dl></div></section>
<section class="section section--alt"><div class="wrap" style="max-width:1000px">
  <?php if ($p['image']['src']): ?><div class="<?= $r->shotClass($p['image']) ?>"><?= $r->img($p['image'], '', false) ?></div><?php else: require __DIR__ . '/_mock.php'; ?><p class="note center" style="margin-top:16px">Schematische Darstellung mit Beispieldaten.</p><?php endif ?>
</div></section>
<section class="section"><div class="wrap">
  <?php foreach ($p['sections'] as $i => $s): ?>
    <div class="story reveal"><p class="eyebrow"><?= $r->e($s['eyebrow']) ?></p><div class="stack-s"><h2 class="h3" style="font-size:var(--t-h2)"><?= $r->e($s['heading']) ?></h2><div class="lead prose"><?= $r->md($s['text'], 3) ?></div>
      <?php if ($i === count($p['sections']) - 1 && ($p['surface'] || $p['below'])): ?>
        <div class="layers"><div class="tile"><h3>Was Besucher sehen</h3><ul class="ticks"><?php foreach ($p['surface'] as $x): ?><li><?= $r->e($x) ?></li><?php endforeach ?></ul></div>
          <div class="tile layer--dark"><h3>Was im Hintergrund läuft</h3><ul class="ticks"><?php foreach ($p['below'] as $x): ?><li><?= $r->e($x) ?></li><?php endforeach ?></ul></div></div>
      <?php endif ?></div></div>
  <?php endforeach ?>
  <div class="story reveal"><p class="eyebrow">Ergebnis</p><div class="stack-s"><h2 class="h3" style="font-size:var(--t-h2)"><?= $r->e($p['result_title']) ?></h2><div class="lead prose"><?= $r->md($p['result_text'], 3) ?></div>
    <?php if ($p['live_url']): ?><p><a class="more" href="<?= $r->e($p['live_url']) ?>" rel="noopener">Website ansehen</a></p><?php endif ?></div></div>
</div></section>
<?php $gal = array_values(array_filter($p['gallery'] ?? [], fn($x) => ($x['image']['src'] ?? '') !== '')); if ($gal): ?>
<section class="section section--alt" aria-labelledby="einblicke-h"><div class="wrap">
  <h2 id="einblicke-h" class="h2 reveal"><?= $r->e($p['gallery_title']) ?></h2>
  <div class="gallery">
    <?php foreach ($gal as $x): ?><figure class="gallery__item reveal"><div class="<?= $r->shotClass($x['image']) ?>"><?= $r->img($x['image']) ?></div><?php if (($x['caption'] ?? '') !== ''): ?><figcaption><?= $r->e($x['caption']) ?></figcaption><?php endif ?></figure><?php endforeach ?>
  </div>
  <?php if (($p['gallery_note'] ?? '') !== ''): ?><p class="note center gallery__note"><?= $r->e($p['gallery_note']) ?></p><?php endif ?>
</div></section>
<?php endif ?>
<?php $g2 = $g; ?>
<?= $r->cta() ?>
