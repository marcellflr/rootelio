<div class="head">
  <div><h1>Website</h1>
    <p class="sub"><?= $dirty ? 'Es gibt Änderungen, die noch nicht live sind.' : 'Alles ist veröffentlicht.' ?><?= $publishedAt ? ' Zuletzt veröffentlicht ' . e(ago($publishedAt)) . '.' : '' ?></p></div>
  <div class="toolbar">
    <a class="btn btn--ghost" href="/website/vorschau" target="_blank" rel="noopener">Vorschau</a>
    <form method="post" action="/website/veroeffentlichen"><?= Csrf::field() ?><button class="btn" type="submit"<?= $site ? '' : ' disabled' ?>>Veröffentlichen</button></form>
  </div>
</div>
<?php if ($site && !$publishedAt): ?><div class="flash flash--warn"><b>Die neue Website ist noch nicht live.</b> Einmal auf „Veröffentlichen“ klicken – dann erscheint rootelio.de im neuen Design mit den Inhalten von hier.</div><?php endif ?>
<?php if (!$site): ?><div class="flash flash--error">Der Ordner der Website wurde nicht gefunden. Er muss neben dem Ordner „werkbank“ liegen und „rootelio.de“ heißen.</div><?php endif ?>

<div class="grid2">
  <div class="stack">
    <?php foreach ($groups as $group => $pages): ?>
    <section class="group">
      <h2 class="group__title"><?= e($group) ?></h2>
      <ul class="navrows">
        <?php foreach ($pages as $key => $p): ?>
        <li><a class="navrow" href="/website/seite/<?= e($key) ?>">
          <span class="navrow__main"><span class="navrow__title"><?= e($p['title']) ?></span>
            <span class="navrow__sub"><?= $p['url'] ? e($p['url']) : 'gilt für alle Seiten' ?><?= $p['edited'] ? ' · geändert ' . e(ago($p['edited']['updated_at'])) . ($p['edited']['name'] ? ' von ' . e($p['edited']['name']) : '') : '' ?></span></span>
          <span class="navrow__chev" aria-hidden="true">›</span></a></li>
        <?php endforeach ?>
      </ul>
    </section>
    <?php endforeach ?>
  </div>
  <aside class="stack">
    <section class="card"><h2>So funktioniert’s</h2><div class="card__body">
      <p><b>1.</b> Seite öffnen, Texte oder Bilder ändern, <b>Speichern</b>.</p>
      <p><b>2.</b> Mit <b>Vorschau</b> prüfen – die Seite ist noch nicht live.</p>
      <p><b>3.</b> <b>Veröffentlichen</b> – jetzt sieht es jeder auf <?= e(preg_replace('#^https?://#', '', $siteUrl)) ?>.</p>
      <p class="hint">Deine Inhalte bleiben bei Updates erhalten.</p></div></section>
    <a class="card card--link" href="/website/medien"><h2>Bilder <span aria-hidden="true">›</span></h2><div class="card__body"><p class="muted">Fotos und Screenshots hochladen und verwalten.</p></div></a>
    <a class="card card--link" href="<?= e($siteUrl) ?>" target="_blank" rel="noopener"><h2>Live-Website öffnen <span aria-hidden="true">↗</span></h2></a>
  </aside>
</div>
