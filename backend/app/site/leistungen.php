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
<?= $r->cta() ?>
