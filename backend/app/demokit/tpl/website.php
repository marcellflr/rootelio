<?php
/** @var array $d @var array $c @var array $img @var string $v */
$w = $c['website'];
$rep = $c['rep'];
$title = 'Neue Website (Entwurf) · ' . $d['company'];
$body = 'theme-site';
require __DIR__ . '/_head.php';
$tel = DemoKit::tel($d['phone']);
$services = DemoKit::pairs($d['services']);
$band = $c['urgent'] && $w['band'] ? $w['band'] : null;
$typeKeys = array_values(array_filter(array_keys($c['types']), fn($k) => $k !== $c['urgent']));
$addr = DemoKit::lines(str_replace(',', "\n", $d['address']));
$notes = [];
if ($band && $w['note_urgent']) $notes[] = $w['note_urgent'];
$notes = array_merge($notes, $c['p']['notes_site']);
if (isset($img['owner'])) array_splice($notes, 1, 0, [['Ihr Gesicht bleibt.', 'Ein echtes Foto schafft Vertrauen – Kunden wissen, wer zu ihnen kommt.']]);
?>
<header class="c-hero c-hero--short">
  <div class="c-wrap">
    <p class="c-eyebrow">Entwurf · Neue Website</p>
    <h1>So könnte Ihre neue Website aussehen.</h1>
    <p class="c-lead">Ein erster Entwurf der Startseite – schnell, klar und fürs Handy gebaut. Texte sind Vorschläge, die wir gemeinsam anpassen.</p>
  </div>
</header>

<main class="c-wrap ws-page">
  <div class="ws-toolbar" role="group" aria-label="Ansicht wählen">
    <button type="button" data-viewport="desktop" aria-pressed="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>Laptop</button>
    <button type="button" data-viewport="phone" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>Handy</button>
  </div>

  <div class="ws-layout">
    <div class="browser" data-browser>
      <div class="browser__bar" aria-hidden="true"><i></i><i></i><i></i><span><?= e($d['domain'] !== '' ? $d['domain'] : DemoKit::slug($d['company']) . '.de') ?></span></div>
      <div class="browser__screen">
        <div class="ws ws--arh">
          <header class="ws-nav">
            <a class="ws-logo<?= isset($img['logo']) ? ' ws-logo--img' : '' ?>" href="#"><?php if (isset($img['logo'])): ?><img class="ws-logoimg" src="<?= e($img['logo']['src']) ?>" alt="" width="40" height="40"><span><?php endif ?><b><?= e($d['company']) ?></b><span><?= e($d['tagline']) ?></span><?= isset($img['logo']) ? '</span>' : '' ?></a>
            <nav class="ws-links" aria-label="Beispiel-Navigation"><a href="#ws-leistungen">Leistungen</a><a href="#ws-ueber">Über uns</a><a href="#ws-kontakt">Kontakt</a></nav>
            <a class="ws-btn ws-btn--sm ws-btn--lime" href="./">Anfrage stellen</a>
          </header>

          <section class="ws-hero">
            <div>
              <p class="ws-eyebrow"><?= e(trim($d['tagline'] . ($d['city'] !== '' ? ' · ' . $d['city'] . ' & Umgebung' : ''), ' ·')) ?></p>
              <h2><?= e(strtr($d['hero_title'], $rep)) ?></h2>
              <p class="ws-lead"><?= e(strtr($d['hero_lead'], $rep)) ?></p>
              <div class="ws-actions"><a class="ws-btn ws-btn--lime" href="./<?= $typeKeys ? '#' . e($typeKeys[0]) : '' ?>">Anfrage mit Fotos</a><?php if ($tel !== ''): ?><a class="ws-btn ws-btn--ghost" href="tel:<?= e($tel) ?>"><?= e($d['phone']) ?></a><?php endif ?></div>
            </div>
            <?php if (isset($img['hero'])): ?><img class="ws-heroimg" src="<?= e($img['hero']['src']) ?>" alt="<?= e($d['company']) ?>" width="<?= $img['hero']['w'] ?>" height="<?= $img['hero']['h'] ?>">
            <?php else: ?><div class="ws-heroimg ws-heroimg--none" aria-hidden="true">Hier: ein starkes Foto Ihrer Arbeit</div><?php endif ?>
          </section>

          <?php if ($band): ?>
          <section class="ws-band ws-band--red" aria-label="<?= e($band[0]) ?>">
            <div>
              <p class="ws-eyebrow"><?= e($band[0]) ?></p>
              <h3><?= e($band[1]) ?></h3>
              <p><?= e($band[2]) ?></p>
              <div class="ws-actions"><a class="ws-btn ws-btn--red" href="./#<?= e($c['urgent']) ?>"><?= e($band[3]) ?></a><?php if ($tel !== ''): ?><a class="ws-btn ws-btn--ghost" href="tel:<?= e($tel) ?>"><?= e($d['phone']) ?></a><?php endif ?></div>
            </div>
          </section>
          <?php endif ?>

          <section class="ws-quick" aria-label="Häufige Anfragen">
            <?php foreach (array_slice($typeKeys, 0, 4) as $key): $t = $c['types'][$key]; ?><a href="./#<?= e($key) ?>"><b><?= e($t['title']) ?></b><span><?= e($t['hint']) ?></span></a><?php endforeach ?>
          </section>

          <?php if ($services): ?>
          <section class="ws-sec" id="ws-leistungen">
            <h3>Unsere Leistungen</h3>
            <div class="ws-grid"><?php foreach ($services as [$t, $s]): ?><div class="ws-card"><b><?= e($t) ?></b><?php if ($s !== ''): ?><p><?= e($s) ?></p><?php endif ?></div><?php endforeach ?></div>
          </section>
          <?php endif ?>

          <?php if (trim($d['review']) !== ''): ?>
          <section class="ws-sec">
            <h3>Das sagen Kunden</h3>
            <blockquote class="ws-review"><p>★★★★★ „<?= e($d['review']) ?>“</p><?php if ($d['review_name'] !== ''): ?><footer><?= e($d['review_name']) ?></footer><?php endif ?></blockquote>
          </section>
          <?php endif ?>

          <section class="ws-sec">
            <h3>Häufige Fragen</h3>
            <?php foreach ($w['faq'] as [$q, $a]): ?><details class="ws-faq"><summary><?= e(strtr($q, $rep)) ?></summary><p><?= e(strtr($a, $rep)) ?></p></details><?php endforeach ?>
          </section>

          <section class="ws-sec ws-team<?= isset($img['owner']) ? '' : ' ws-team--noimg' ?>" id="ws-ueber">
            <?php if (isset($img['owner'])): ?><img class="ws-owner" src="<?= e($img['owner']['src']) ?>" alt="<?= e(trim($d['owner'] . ', ' . $d['company'], ', ')) ?>" width="<?= $img['owner']['w'] ?>" height="<?= $img['owner']['h'] ?>" loading="lazy"><?php endif ?>
            <div><h3><?= e($d['owner'] !== '' ? $d['owner'] : 'Über uns') ?></h3><?php if ($d['owner'] !== ''): ?><p><b><?= e($d['tagline'] !== '' ? $d['tagline'] : 'Inhaber') ?></b></p><?php endif ?><p><?= e($d['about']) ?></p><a class="ws-more" href="#ws-kontakt">Kontakt aufnehmen</a></div>
          </section>

          <footer class="ws-foot" id="ws-kontakt">
            <div><b><?= e($d['company']) ?></b><?php foreach ($addr ?: ($d['city'] !== '' ? [$d['city']] : []) as $line): ?><br><?= e($line) ?><?php endforeach ?></div>
            <div><?= $d['phone'] !== '' ? 'Telefon ' . e($d['phone']) . '<br>' : '' ?><?= e($d['email']) ?></div>
            <div class="ws-legal"><a href="#">Impressum</a> · <a href="#">Datenschutz</a><br><small>Verschlüsselt, ohne Cookie-Banner</small></div>
          </footer>
        </div>
      </div>
    </div>

    <aside class="ws-notes" aria-label="Warum die Seite so aufgebaut ist">
      <h2>Warum so?</h2>
      <ol><?php foreach ($notes as [$b, $s]): ?><li><b><?= e($b) ?></b> <?= e($s) ?></li><?php endforeach ?></ol>
      <p class="c-note">Entwurf. Texte, Bilder und Reihenfolge stimmen wir gemeinsam ab.</p>
    </aside>
  </div>
</main>
<script src="website.js?v=<?= e($v) ?>"></script>
</body>
</html>
