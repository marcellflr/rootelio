<?php $qs = $p['questions'] ?: ['']; $pi = $c['pure-ice-24']; ?>
<div class="home" data-home>
<div class="progress" aria-hidden="true"></div>
<section class="hero hero--split" data-hero>
  <div class="hero__fx" aria-hidden="true"><i class="hero__blob hero__blob--1"></i><i class="hero__blob hero__blob--2"></i><i class="hero__blob hero__blob--3"></i><i class="hero__grid-lines"></i><i class="hero__spot"></i></div>
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="eyebrow">ROOTELIO · Digitalstudio aus Dillenburg</p>
      <h1 class="sr-only"><?= $r->e($qs[0]) ?> <?= $r->e($p['intro']) ?></h1>
      <p class="hero__q" aria-hidden="true" data-rotate><?php foreach ($qs as $i => $q): ?><span class="<?= $i === 0 ? 'is-on' : '' ?>"><?= $r->question($q) ?></span><?php endforeach ?></p>
      <p class="lead hero__intro"><?= $r->e($p['intro']) ?> <span class="claim"><?= $r->e($g['claim']) ?></span></p>
      <div class="actions"><a class="btn btn--glow" data-magnetic href="<?= $r->e($r->link('/kontakt')) ?>"><?= $r->e($g['cta_label']) ?></a><a class="more" href="#demos">Beispiele ansehen</a></div>
      <p class="note"><?= $r->e($g['cta_note']) ?></p>
    </div>
    <figure class="flow" data-flow>
      <span class="flow__packet" data-flow-packet aria-hidden="true"></span>
      <div class="flow__phone" aria-hidden="true">
        <div class="flow__notch"></div>
        <p class="flow__label">Anfrage</p>
        <p class="flow__title" data-flow-title>Dachschaden melden</p>
        <ul class="flow__chips" data-flow-chips><li>Ziegel abgedeckt</li><li>heute noch</li><li>2 Fotos</li></ul>
        <span class="flow__send" data-flow-send>Absenden</span>
      </div>
      <div class="flow__desk" aria-hidden="true">
        <div class="flow__bar"><i></i><i></i><i></i><span>Ihre Anfragen</span><b class="flow__live">Live</b></div>
        <ul class="flow__list" data-flow-list>
          <li><span class="flow__tag">Termin</span><b>Kehrtermin</b><small>Herborn · vor 2 Std.</small></li>
          <li><span class="flow__tag">Angebot raus</span><b>Fassadengerüst · 342 m²</b><small>Haiger · gestern</small></li>
          <li><span class="flow__tag">Erledigt</span><b>Dachrinne · Zink</b><small>Dillenburg · Mo</small></li>
        </ul>
      </div>
      <figcaption class="note flow__cap">So kommt eine Anfrage bei dir an: sortiert, mit Fotos, ohne Abtippen.</figcaption>
    </figure>
  </div>
  <a class="hero__cue" href="#ansatz" aria-label="Weiter nach unten"><i></i></a>
</section>

<?php $tick = array_merge(array_column($r->services(), 'name'), [$g['claim'], 'Demos statt Folien', 'Aus Dillenburg']); ?>
<div class="ticker" aria-hidden="true"><?php for ($k = 0; $k < 2; $k++): ?><div class="ticker__row"><?php foreach ($tick as $x): ?><span><?= $r->e($x) ?></span><i>✦</i><?php endforeach ?></div><?php endfor ?></div>

<section class="section section--alt center approach" id="ansatz">
  <div class="wrap wrap--narrow">
    <h2 class="h2 scrub" data-scrub><?= $r->e($p['approach_title']) ?></h2>
    <div class="lead prose reveal" style="margin-top:24px"><?= $r->md($p['approach_text']) ?></div>
  </div>
</section>

<section class="section">
  <div class="wrap wrap--narrow">
    <h2 class="h2 reveal"><?= $r->e($p['pains_title']) ?></h2>
    <ul class="rows" data-pains><?php foreach ($p['pains'] as $x): ?><li class="reveal"><?= $r->e($x) ?></li><?php endforeach ?></ul>
    <p class="pains__count note" data-pains-count aria-live="polite" hidden></p>
    <p class="lead" style="margin-top:32px"><?= $r->e($p['pains_close']) ?></p>
  </div>
</section>

<?php if (!empty($p['demos'])): ?>
<section class="section section--alt" id="demos">
  <div class="wrap">
    <div class="center"><p class="eyebrow reveal">Demos statt Folien</p><h2 class="h2 reveal"><?= $r->e($p['demos_title']) ?></h2><p class="lead reveal" style="margin-top:20px"><?= $r->e($p['demos_intro']) ?></p></div>
    <div class="tiles tiles--3 demos">
      <?php foreach ($p['demos'] as $i => $d): ?>
        <article class="tile demo reveal" data-glow style="--d:<?= (int)$i ?>">
          <p class="demo__trade"><span class="demo__dot" aria-hidden="true"></span><?= $r->e($d['trade']) ?></p>
          <h3 class="h3"><?= $r->e($d['title']) ?></h3>
          <p><?= $r->e($d['text']) ?></p>
          <?php if (!empty($d['points'])): ?><ul class="demo__points"><?php foreach ($d['points'] as $x): ?><li><?= $r->e($x) ?></li><?php endforeach ?></ul><?php endif ?>
        </article>
      <?php endforeach ?>
    </div>
    <p class="note center" style="margin-top:32px"><?= $r->e($p['demos_note']) ?></p>
  </div>
</section>
<?php endif ?>

<section class="section">
  <div class="wrap">
    <div class="center"><h2 class="h2 reveal"><?= $r->e($p['services_title']) ?></h2><p class="lead reveal" style="margin-top:20px"><?= $r->e($p['services_intro']) ?></p></div>
    <div class="tiles tiles--3">
      <?php foreach ($r->services() as $s): ?>
        <article class="tile reveal" data-glow><p class="eyebrow" style="margin:0"><?= $r->e($s['name']) ?></p><h3 class="h3"><?= $r->e($s['tagline']) ?></h3><p><?= $r->e($s['short']) ?></p>
          <a class="more" href="<?= $r->e($r->link($s['href'])) ?>">Mehr zu <?= $r->e($s['name']) ?></a></article>
      <?php endforeach ?>
    </div>
    <p class="muted center" style="margin-top:40px"><?= $r->e($p['after']) ?></p>
  </div>
</section>

<section class="section section--alt">
  <div class="wrap">
    <h2 class="h2 reveal"><?= $r->e($p['process_title']) ?></h2>
    <ol class="steps steps--draw"><?php foreach ($g['steps'] as $i => $s): ?><li class="step reveal" style="--d:<?= (int)$i ?>"><h3><?= $r->e($s['title']) ?></h3><p><?= $r->e($s['short']) ?></p></li><?php endforeach ?></ol>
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
    <div class="reveal project__media" data-parallax><?php if ($pi['image']['src']): ?><div class="<?= $r->shotClass($pi['image']) ?>"><?= $r->img($pi['image']) ?></div><?php else: require __DIR__ . '/_mock.php'; endif ?></div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <h2 class="h2 reveal"><?= $r->e($p['reasons_title']) ?></h2>
    <div class="reasons"><?php foreach ($p['reasons'] as $i => $x): ?><div class="reveal" style="--d:<?= (int)$i ?>"><h3><?= $r->e($x['title']) ?></h3><p><?= $r->e($x['text']) ?></p></div><?php endforeach ?></div>
  </div>
</section>
<?= $r->cta() ?>
</div>
