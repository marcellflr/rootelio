<?php $qs = $p['questions'] ?: ['']; $pi = $c['pure-ice-24']; ?>
<section class="hero">
  <div class="wrap">
    <p class="eyebrow">ROOTELIO · Digitalstudio</p>
    <h1 class="sr-only"><?= $r->e($qs[0]) ?> <?= $r->e($p['intro']) ?></h1>
    <p class="hero__q" aria-hidden="true" data-rotate><?php foreach ($qs as $i => $q): ?><span class="<?= $i === 0 ? 'is-on' : '' ?>"><?= $r->question($q) ?></span><?php endforeach ?></p>
    <p class="lead hero__intro"><?= $r->e($p['intro']) ?> <span class="claim"><?= $r->e($g['claim']) ?></span></p>
    <div class="actions"><a class="btn" href="<?= $r->e($r->link('/kontakt')) ?>"><?= $r->e($g['cta_label']) ?></a><a class="more" href="<?= $r->e($r->link('/arbeitsweise')) ?>">Wie ich arbeite</a></div>
    <p class="note"><?= $r->e($g['cta_note']) ?></p>
  </div>
</section>

<section class="section section--alt center">
  <div class="wrap wrap--narrow">
    <h2 class="h2 reveal"><?= $r->e($p['approach_title']) ?></h2>
    <div class="lead prose reveal" style="margin-top:24px"><?= $r->md($p['approach_text']) ?></div>
  </div>
</section>

<section class="section">
  <div class="wrap wrap--narrow">
    <h2 class="h2 reveal"><?= $r->e($p['pains_title']) ?></h2>
    <ul class="rows"><?php foreach ($p['pains'] as $x): ?><li class="reveal"><?= $r->e($x) ?></li><?php endforeach ?></ul>
    <p class="lead" style="margin-top:32px"><?= $r->e($p['pains_close']) ?></p>
  </div>
</section>

<section class="section section--alt">
  <div class="wrap">
    <div class="center"><h2 class="h2 reveal"><?= $r->e($p['services_title']) ?></h2><p class="lead reveal" style="margin-top:20px"><?= $r->e($p['services_intro']) ?></p></div>
    <div class="tiles tiles--3">
      <?php foreach ($r->services() as $s): ?>
        <article class="tile reveal"><p class="eyebrow" style="margin:0"><?= $r->e($s['name']) ?></p><h3 class="h3"><?= $r->e($s['tagline']) ?></h3><p><?= $r->e($s['short']) ?></p>
          <a class="more" href="<?= $r->e($r->link($s['href'])) ?>">Mehr zu <?= $r->e($s['name']) ?></a></article>
      <?php endforeach ?>
    </div>
    <p class="muted center" style="margin-top:40px"><?= $r->e($p['after']) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <h2 class="h2 reveal"><?= $r->e($p['process_title']) ?></h2>
    <ol class="steps"><?php foreach ($g['steps'] as $s): ?><li class="step reveal"><h3><?= $r->e($s['title']) ?></h3><p><?= $r->e($s['short']) ?></p></li><?php endforeach ?></ol>
    <p style="margin-top:32px"><a class="more" href="<?= $r->e($r->link('/arbeitsweise')) ?>">Mehr zur Arbeitsweise</a></p>
  </div>
</section>

<section class="section band">
  <div class="wrap project">
    <div class="stack-m reveal">
      <div><p class="eyebrow">Projekt</p><h2 class="h2"><?= $r->e($pi['title']) ?></h2></div>
      <p class="lead"><?= $r->e($pi['teaser']) ?></p>
      <ul class="chips" aria-label="Umfang"><?php foreach ($pi['chips'] as $x): ?><li><?= $r->e($x) ?></li><?php endforeach ?></ul>
      <div class="actions"><a class="btn btn--light" href="<?= $r->e($r->link('/projekte/pure-ice-24')) ?>">Zum Projekt</a></div>
    </div>
    <div class="reveal"><?php if ($pi['image']['src']): ?><div class="<?= $r->shotClass($pi['image']) ?>"><?= $r->img($pi['image']) ?></div><?php else: require __DIR__ . '/_mock.php'; endif ?></div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <h2 class="h2 reveal"><?= $r->e($p['reasons_title']) ?></h2>
    <div class="reasons"><?php foreach ($p['reasons'] as $x): ?><div class="reveal"><h3><?= $r->e($x['title']) ?></h3><p><?= $r->e($x['text']) ?></p></div><?php endforeach ?></div>
  </div>
</section>
<?= $r->cta() ?>
