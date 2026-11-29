<section class="page-head"><div class="wrap"><p class="eyebrow">Arbeitsweise</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['lead']) ?></p></div></section>
<section class="section" style="padding-top:0"><div class="wrap">
  <ol class="steps steps--long" style="margin-top:0"><?php foreach ($g['steps'] as $s): ?><li class="step reveal"><h2 class="h3" style="font-size:1.5rem"><?= $r->e($s['title']) ?></h2><p><?= $r->e($s['long']) ?></p></li><?php endforeach ?></ol>
</div></section>
<section class="section section--alt"><div class="wrap wrap--narrow">
  <h2 class="h2 reveal"><?= $r->e($p['meeting_title']) ?></h2><p class="lead" style="margin-top:20px"><?= $r->e($p['meeting_text']) ?></p>
  <dl class="facts"><?php foreach ($p['facts'] as $f): ?><div><dt><?= $r->e($f['label']) ?></dt><dd><?= $r->e($f['value']) ?></dd></div><?php endforeach ?></dl>
</div></section>
<section class="section"><div class="wrap wrap--narrow">
  <h2 class="h2 reveal">Häufige Fragen</h2>
  <div class="faq"><?php foreach ($p['faq'] as $f): ?><details><summary><?= $r->e($f['q']) ?></summary><p><?= $r->e($f['a']) ?></p></details><?php endforeach ?></div>
</div></section>
<?= $r->cta() ?>
