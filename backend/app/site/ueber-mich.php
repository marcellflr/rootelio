<section class="page-head"><div class="wrap about">
  <div class="stack-m"><p class="eyebrow">Über mich</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['lead']) ?></p><div class="prose muted"><?= $r->md($p['text']) ?></div></div>
  <div><?php if ($g['portrait']['src']): ?><?= $r->img($g['portrait'], 'portrait', false) ?><?php else: ?><div class="portrait portrait--empty" role="img" aria-label="Platzhalter für ein Foto von <?= $r->e($g['owner']) ?>"><?= $r->e($r->initials()) ?></div><?php endif ?></div>
</div></section>
<section class="section section--alt center"><div class="wrap wrap--narrow"><h2 class="h2 reveal"><?= $r->e($p['attitude_title']) ?></h2><div class="lead prose reveal" style="margin-top:20px"><?= $r->md($p['attitude_text']) ?></div></div></section>
<section class="section"><div class="wrap wrap--narrow"><h2 class="h2 reveal"><?= $r->e($p['principles_title']) ?></h2>
  <ul class="rows"><?php foreach ($p['principles'] as $x): ?><li class="reveal"><?= $r->e($x) ?></li><?php endforeach ?></ul></div></section>
<?= $r->cta() ?>
