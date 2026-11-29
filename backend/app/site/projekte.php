<?php $pi = $c['pure-ice-24']; ?>
<section class="page-head"><div class="wrap"><p class="eyebrow">Projekte</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['lead']) ?></p></div></section>
<section class="section band"><div class="wrap project">
  <div class="stack-m"><div><p class="eyebrow"><?= $r->e($pi['services']) ?></p><h2 class="h2"><?= $r->e($pi['name']) ?></h2></div><p class="lead"><?= $r->e($pi['teaser']) ?></p>
    <div class="actions"><a class="btn btn--light" href="<?= $r->e($r->link('/projekte/pure-ice-24')) ?>">Projekt ansehen</a></div></div>
  <div><?php if ($pi['image']['src']): ?><div class="<?= $r->shotClass($pi['image']) ?>"><?= $r->img($pi['image']) ?></div><?php else: require __DIR__ . '/_mock.php'; endif ?></div>
</div></section>
<section class="section" style="padding-block:40px"><div class="wrap"><p class="muted"><?= $r->e($p['more']) ?></p></div></section>
<?= $r->cta() ?>
