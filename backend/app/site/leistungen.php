<section class="page-head"><div class="wrap"><p class="eyebrow">Leistungen</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['lead']) ?></p></div></section>
<section class="section section--alt" style="padding-top:var(--section)">
  <div class="wrap">
    <div class="tile reveal" style="max-width:var(--narrow)"><h2 class="h3"><?= $r->e($p['start_title']) ?></h2><p><?= $r->e($p['start_text']) ?></p></div>
    <div class="tiles tiles--3">
      <?php foreach ($r->services() as $s): ?>
        <article class="tile reveal"><p class="eyebrow" style="margin:0"><?= $r->e($s['name']) ?></p><h2 class="h3"><?= $r->e($s['tagline']) ?></h2><p><?= $r->e($s['short']) ?></p>
          <a class="more" href="<?= $r->e($r->link($s['href'])) ?>">Mehr zu <?= $r->e($s['name']) ?></a></article>
      <?php endforeach ?>
    </div>
    <div class="tile reveal" style="max-width:var(--narrow);margin-top:20px"><h2 class="h3"><?= $r->e($p['care_title']) ?></h2><p><?= $r->e($p['care_text']) ?></p></div>
  </div>
</section>
<?php if ($p['packages']): ?>
<section class="section" id="pakete" aria-labelledby="pakete-h">
  <div class="wrap">
    <p class="eyebrow">Pakete</p><h2 id="pakete-h" class="h2 reveal"><?= $r->e($p['packages_title']) ?></h2>
    <?php if ($p['packages_lead']): ?><p class="lead reveal" style="max-width:var(--narrow)"><?= $r->e($p['packages_lead']) ?></p><?php endif ?>
    <div class="tiles tiles--<?= count($p['packages']) >= 3 ? '3' : '2' ?> packages">
      <?php foreach ($p['packages'] as $pk): ?>
      <article class="tile package reveal">
        <h3 class="h3"><?= $r->e($pk['name']) ?></h3>
        <?php if (($pk['for_whom'] ?? '') !== ''): ?><p><?= $r->e($pk['for_whom']) ?></p><?php endif ?>
        <?php if ($pk['items'] ?? []): ?><ul class="checks"><?php foreach ($pk['items'] as $it): ?><li><?= $r->e($it) ?></li><?php endforeach ?></ul><?php endif ?>
        <?php if (($pk['price'] ?? '') !== ''): ?><p class="package__price"><?= $r->e($pk['price']) ?></p><?php endif ?>
        <a class="more" href="<?= $r->e($r->ctaHref()) ?>" data-cta data-cta-on="<?= $r->e($r->link('/kontakt')) ?>#termin" data-cta-off="<?= $r->e($r->link('/kontakt')) ?>" data-label-on="Erstgespräch buchen" data-label-off="Darüber sprechen"><?= $r->booking() ? 'Erstgespräch buchen' : 'Darüber sprechen' ?></a>
      </article>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>
<?= $r->cta() ?>
