<?php
/** @var array $d @var array $c @var array $img @var string $v */
$k = $c['concept'];
$title = 'Vorschlag · ' . $d['company'] . ' (Entwurf)';
$body = 'concept';
require __DIR__ . '/_head.php';
$findings = DemoKit::lines($d['findings']);
$good = DemoKit::lines($d['good']);
$questions = DemoKit::lines($d['questions']);
$legal = (bool)preg_match('/impressum|datenschutz|tmg|ddg|cookie/i', $d['findings']);
$labels = array_map(fn($t) => $t['label'], array_filter($c['types'], fn($t, $key) => $key !== $c['urgent'], ARRAY_FILTER_USE_BOTH));
$sender = $d['sender'] ?? ['name' => 'Marcel Löffler', 'email' => 'marcel@rootelio.de'];
?>
<header class="c-hero">
  <div class="c-wrap">
    <p class="c-eyebrow">Vorschlag für <?= e(trim(($d['owner'] !== '' ? $d['owner'] . ' · ' : '') . $d['company'] . ($d['tagline'] !== '' ? ', ' . $d['tagline'] : ''))) ?></p>
    <h1><?= e($d['headline']) ?></h1>
    <p class="c-lead"><?= e($d['intro']) ?></p>
    <div class="c-actions"><a class="btn" href="website.html">Website-Entwurf ansehen</a><a class="btn btn--ghost" href="./">Anfrage ausprobieren</a></div>
  </div>
</header>

<main class="c-wrap">
  <section class="c-sec" aria-labelledby="kurz">
    <h2 id="kurz">Kurz gesagt</h2>
    <div class="c-three">
      <?php foreach ($k['cards'] as [$b, $t]): ?><div class="c-card"><b><?= e($b) ?></b><p><?= e($t) ?></p></div><?php endforeach ?>
    </div>
  </section>

  <?php if ($findings || $good): ?>
  <section class="c-sec<?= isset($img['today']) ? ' c-split' : '' ?>" aria-labelledby="heute">
    <div>
      <h2 id="heute">Ausgangslage</h2>
      <p>Ich habe mir <?= $d['domain'] !== '' ? 'Ihre Seite ' . e($d['domain']) : 'Ihre Website' ?> in Ruhe angesehen.<?= $good ? ' Vieles ist schon gut:' : '' ?></p>
      <?php if ($good): ?><ul class="c-list c-good"><?php foreach ($good as $g): ?><li><?= e($g) ?></li><?php endforeach ?></ul><?php endif ?>
      <?php if ($findings): ?>
        <p><?= $good ? 'Ein paar Dinge kosten Sie aber Anfragen:' : 'Dabei sind mir ein paar Dinge aufgefallen, die Sie Anfragen kosten:' ?></p>
        <ul class="c-list"><?php foreach ($findings as $f): ?><li><?= e($f) ?></li><?php endforeach ?></ul>
      <?php endif ?>
      <?php if ($legal): ?><p class="c-note">Hinweise zu Impressum und Datenschutz sind Beobachtungen, keine Rechtsberatung.</p><?php endif ?>
    </div>
    <?php if (isset($img['today'])): ?><figure class="c-phone"><img src="<?= e($img['today']['src']) ?>" alt="Die heutige Website auf dem Handy" width="<?= $img['today']['w'] ?>" height="<?= $img['today']['h'] ?>" loading="lazy"><figcaption>Ihre Website heute auf dem Handy</figcaption></figure><?php endif ?>
  </section>
  <?php endif ?>

  <section class="c-sec" aria-labelledby="vorschlag">
    <h2 id="vorschlag">Mein Vorschlag in drei Bausteinen</h2>
    <div class="c-blocks">
      <article class="c-block">
        <span class="c-num">A</span>
        <h3>Website überarbeiten</h3>
        <p>Ihr Auftritt bleibt erkennbar – dazu kommt, was heute fehlt. Schnell, fürs Handy gebaut, ohne Cookie-Banner.</p>
        <ul class="c-list c-list--tight">
          <li><b>Start:</b> Anfrage ganz oben, Telefon direkt antippbar</li>
          <li><b>Leistungen:</b> je mit eigener Seite</li>
          <li><b>Referenzen:</b> Fotos Ihrer Arbeit</li>
          <li><b>Einsatzgebiet:</b> Ihre Orte, damit Google Sie dort findet</li>
          <li><b>Kontakt</b>, Impressum, Datenschutz</li>
        </ul>
        <p><a href="website.html">So könnte sie aussehen</a></p>
      </article>
      <article class="c-block c-block--main">
        <span class="c-num">B</span>
        <h3><?= e($k['block_b'][0]) ?></h3>
        <p><?= e($k['block_b'][1]) ?></p>
        <ul class="c-list c-list--tight">
          <?php if ($c['urgent']): ?><li><b><?= e($c['types'][$c['urgent']]['title']) ?>:</b> <?= e(implode(', ', array_column($c['types'][$c['urgent']]['q'], 'k'))) ?></li><?php endif ?>
          <?php foreach (array_slice($labels, 0, 4) as $lab): ?><li><b><?= e($lab) ?></b></li><?php endforeach ?>
          <li><?= e($k['block_b'][2]) ?></li>
        </ul>
        <p><a href="./">So sieht das für Ihre Kunden aus</a> · <a href="buero.html">So kommt es bei Ihnen an</a></p>
      </article>
      <article class="c-block">
        <span class="c-num">C</span>
        <h3>Später, wenn Sie möchten</h3>
        <ul class="c-list c-list--tight"><?php foreach ($c['p']['later'] as $l): ?><li><?= e($l) ?></li><?php endforeach ?></ul>
      </article>
    </div>
  </section>

  <section class="c-sec" aria-labelledby="alltag">
    <h2 id="alltag">So läuft es im Alltag</h2>
    <ol class="c-flow"><?php foreach ($k['flow'] as [$b, $s]): ?><li><b><?= e($b) ?></b><span><?= e($s) ?></span></li><?php endforeach ?></ol>
  </section>

  <section class="c-sec c-two" aria-labelledby="bleibt">
    <div>
      <h2 id="bleibt">Was bleibt, wie es ist</h2>
      <ul class="c-list"><?php foreach ($c['p']['stays'] as [$b, $s]): ?><li><b><?= e($b) ?></b> <?= e($s) ?></li><?php endforeach ?></ul>
    </div>
    <?php if ($questions): ?>
    <div>
      <h2>Was ich von Ihnen wissen möchte</h2>
      <ol class="c-list c-list--num"><?php foreach ($questions as $q): ?><li><?= e($q) ?></li><?php endforeach ?></ol>
    </div>
    <?php endif ?>
  </section>

  <section class="c-sec" id="ablauf" aria-labelledby="weiter">
    <h2 id="weiter">Wie es weitergeht</h2>
    <ol class="c-steps"><?php foreach ($c['p']['steps_after'] as $i => [$b, $s]): ?><li><span><?= $i + 1 ?></span><b><?= e($b) ?></b><p><?= e($s) ?></p></li><?php endforeach ?></ol>
  </section>

  <section class="c-contact" aria-labelledby="kontakt">
    <h2 id="kontakt">Ich freue mich auf das Gespräch.</h2>
    <p><?= e($sender['name']) ?> · ROOTELIO<br><a href="mailto:<?= e($sender['email']) ?>"><?= e($sender['email']) ?></a> · <a href="https://rootelio.de">rootelio.de</a></p>
    <p class="c-note">Dieser Entwurf zeigt Beispielinhalte<?= $img ? ' sowie Bilder von Ihrer heutigen Website' : '' ?>. Texte, Leistungen und Abläufe stimme ich mit Ihnen ab, bevor etwas veröffentlicht wird.</p>
  </section>
</main>
</body>
</html>
