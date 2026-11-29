<section class="page-head"><div class="wrap"><p class="eyebrow"><a href="<?= $r->e($r->link('/leistungen')) ?>">Leistungen</a> · <?= $r->e($p['name']) ?></p>
  <h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['for_whom']) ?></p>
  <?php if ($p['explainer_term']): ?><p class="explainer" style="margin-top:32px"><b>Kurz erklärt: <?= $r->e($p['explainer_term']) ?></b><?= $r->e($p['explainer_text']) ?></p><?php endif ?></div></section>
<section class="section" style="padding-top:0">
  <div class="wrap">
    <?php foreach ($p['blocks'] as $b): ?>
      <div class="block reveal"><h2 class="h3"><?= $r->e($b['heading']) ?></h2><ul class="ticks"><?php foreach ($b['items'] as $x): ?><li><?= $r->e($x) ?></li><?php endforeach ?></ul></div>
    <?php endforeach ?>
    <div class="block reveal"><h2 class="h3">Was du davon hast</h2><div class="stack-m"><p class="benefit"><?= $r->e($p['benefit']) ?></p>
      <?php if ($p['note']): ?><p class="muted"><?= $r->e($p['note']) ?></p><?php endif ?>
      <?php if ($p['proof']): ?><p><?= $r->e($p['proof']) ?> <a class="more" href="<?= $r->e($r->link('/projekte/pure-ice-24')) ?>"><?= $r->e($c['pure-ice-24']['name']) ?></a></p><?php endif ?></div></div>
  </div>
</section>
<section class="section section--alt" style="padding-block:48px"><div class="wrap actions">
  <span class="muted">Auch möglich:</span>
  <?php foreach ($r->services() as $k => $s): if ($s['name'] === $p['name']) continue; ?><a class="more" href="<?= $r->e($r->link($s['href'])) ?>"><?= $r->e($s['name']) ?></a><?php endforeach ?>
  <a class="more" href="<?= $r->e($r->link('/arbeitsweise')) ?>">Wie ich arbeite</a></div></section>
<?= $r->cta() ?>
