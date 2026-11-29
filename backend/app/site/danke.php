<?php $k = $c['kontakt']; ?>
<section class="hero"><div class="wrap wrap--narrow"><p class="eyebrow">Nachricht gesendet</p>
  <h1 class="h1"><span data-name>Danke</span>, <?= $r->e(preg_replace('/^Danke,?\s*/u', '', $k['thanks_title'])) ?></h1>
  <p class="lead hero__intro"><?= $r->e($k['thanks_text']) ?></p>
  <div class="actions"><a class="btn" href="<?= $r->e($r->link('/')) ?>">Zur Startseite</a><a class="more" href="<?= $r->e($r->link('/projekte/pure-ice-24')) ?>">Projekt ansehen</a></div></div></section>
