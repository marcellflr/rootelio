<?php $qs = $p['questions'] ?: ['']; $pi = $c['pure-ice-24']; ?>
<div class="home" data-home>
<section class="hero hero--split" data-hero>
  <div class="hero__fx" aria-hidden="true"><i class="hero__blob hero__blob--1"></i><i class="hero__blob hero__blob--2"></i><i class="hero__grid-lines"></i><i class="hero__spot"></i></div>
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="eyebrow">ROOTELIO · Digitalstudio aus Dillenburg</p>
      <h1 class="sr-only"><?= $r->e($qs[0]) ?> <?= $r->e($p['intro']) ?></h1>
      <p class="hero__q" aria-hidden="true" data-rotate><?php foreach ($qs as $i => $q): ?><span class="<?= $i === 0 ? 'is-on' : '' ?>"><?= $r->question($q) ?></span><?php endforeach ?></p>
      <p class="lead hero__intro"><?= $r->e($p['intro']) ?> <span class="claim"><?= $r->e($g['claim']) ?></span></p>
      <div class="actions"><a class="btn" href="<?= $r->e($r->link('/kontakt')) ?>"><?= $r->e($g['cta_label']) ?></a><a class="more" href="#ansatz">So gehe ich vor</a></div>
      <p class="note"><?= $r->e($g['cta_note']) ?></p>
    </div>
    <figure class="listen" data-listen>
      <div class="listen__card" aria-hidden="true">
        <div class="listen__bar"><span>Erstgespräch · Notizen</span><ol class="listen__steps"><li data-ls="1">Zuhören</li><li data-ls="2">Verstehen</li><li data-ls="3">Lösen</li></ol></div>
        <div class="listen__body">
          <p class="listen__k">Was du erzählst</p>
          <blockquote class="listen__quote" data-l-quote>„Angebote schreibe ich abends. Das dauert jedes Mal ewig.“</blockquote>
          <p class="listen__k" data-l="2">Was dahintersteckt</p>
          <ul class="listen__causes" data-l="2" data-l-causes><li>Preise stehen in drei verschiedenen Listen</li><li>Jedes Angebot fängt bei null an</li></ul>
          <p class="listen__k" data-l="3">Was wirklich hilft</p>
          <div class="listen__fix" data-l="3"><b data-l-fix>Angebot aus Vorlage und Preisliste – in fünf Minuten statt einer Stunde</b><span class="listen__tag" data-l-tag>Werkzeug</span></div>
        </div>
      </div>
      <figcaption class="note listen__cap">Erst zuhören, dann bauen. Manchmal wird daraus eine Website – manchmal ein Werkzeug, manchmal nur eine kleine Änderung.</figcaption>
    </figure>
  </div>
</section>

<section class="section section--alt">
  <div class="wrap wrap--narrow">
    <h2 class="h2 reveal"><?= $r->e($p['pains_title']) ?></h2>
    <ul class="rows" data-pains><?php foreach ($p['pains'] as $i => $x): ?><li class="reveal" style="--d:<?= (int)$i ?>"><?= $r->e($x) ?></li><?php endforeach ?></ul>
    <p class="pains__count note" data-pains-count aria-live="polite" hidden></p>
    <p class="lead" style="margin-top:32px"><?= $r->e($p['pains_close']) ?></p>
  </div>
</section>

<section class="section center approach" id="ansatz">
  <div class="wrap wrap--narrow">
    <p class="eyebrow reveal">Erst verstehen</p>
    <h2 class="h2 reveal"><?= $r->e($p['approach_title']) ?></h2>
    <div class="lead prose reveal" style="margin-top:24px"><?= $r->md($p['approach_text']) ?></div>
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
    <div class="reveal"><?php if ($pi['image']['src']): ?><div class="<?= $r->shotClass($pi['image']) ?>"><?= $r->img($pi['image']) ?></div><?php else: require __DIR__ . '/_mock.php'; endif ?></div>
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
