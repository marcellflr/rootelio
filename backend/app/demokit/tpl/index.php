<?php
/** @var array $d @var array $c @var string $v */
$p = $c['p'];
$title = 'Anfrage · ' . $d['company'] . ' (Demo)';
$body = 'theme-kunde';
require __DIR__ . '/_head.php';
$tel = DemoKit::tel($d['phone']);
$first = true;
?>
<div class="mode mode--kunde" role="note"><span class="mode__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg></span><p><b>Kundenansicht</b><span>So fragen Ihre Kunden an – auf dem Handy, mit Fotos, ohne Anmeldung.</span></p><a class="mode__switch" href="buero.html">Zum Büro wechseln <span aria-hidden="true">→</span></a></div>
<div class="stage">
<div class="device"><div class="device__notch" aria-hidden="true"></div><div class="device__screen">
<header class="top">
  <a class="brand" href="./"><b><?= e($d['company']) ?></b><small><?= e(trim($d['tagline'] . ($d['city'] !== '' ? ' · ' . $d['city'] : ''), ' ·')) ?></small></a>
  <?php if ($tel !== ''): ?><a class="call" href="tel:<?= e($tel) ?>" aria-label="Anrufen"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>Anrufen</a><?php endif ?>
</header>

<main id="app">
  <section data-view="start">
    <div class="hello">
      <h1><?= e($p['hello'][0]) ?></h1>
      <p><?= e($p['hello'][1]) ?></p>
    </div>
    <div class="tiles">
      <?php foreach ($c['types'] as $key => $t):
        $cls = $key === $c['urgent'] ? ' tile--urgent' : ($first ? ' tile--main' : '');
        if ($key !== $c['urgent']) $first = false; ?>
      <button class="tile<?= $cls ?>" type="button" data-type="<?= e($key) ?>">
        <span class="tile__icon"><?= DemoKit::icon($t['icon']) ?></span>
        <span><b><?= e($t['title']) ?></b><span><?= e($t['hint']) ?></span></span><span class="tile__go" aria-hidden="true">›</span>
      </button>
      <?php endforeach ?>
    </div>
    <?php if ($d['phone'] !== ''): ?><p class="info"><b><?= e($p['info']) ?></b> <a href="tel:<?= e($tel) ?>"><?= e($d['phone']) ?></a></p><?php endif ?>
  </section>

  <form class="flow" data-view="anfrage" hidden novalidate>
    <button class="back" type="button" data-back>‹ Zurück</button>
    <div class="steps" aria-hidden="true"><i class="on"></i><i data-s="2"></i><i data-s="3"></i><i data-s="4"></i></div>

    <div data-step="1">
      <h2 data-q-title></h2>
      <p class="sub">Ungefähre Angaben reichen – den Rest klären wir im Gespräch.</p>
      <div class="fields" data-questions></div>
      <button class="btn" type="button" data-next="2">Weiter</button>
    </div>

    <div data-step="2" hidden>
      <h2>Haben Sie Fotos?</h2>
      <p class="sub"><?= e($p['photo_hint']) ?></p>
      <div class="fields">
        <label class="upload upload--cam"><input type="file" accept="image/*" multiple data-photo-input><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="14" rx="2.5"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/></svg><b>Foto aufnehmen oder auswählen</b><span>bis zu 3 Bilder</span></label>
        <div class="photos" data-photos></div>
        <div class="field"><label for="a-note">Möchten Sie noch etwas ergänzen? <small>(optional)</small></label><textarea id="a-note" name="note" placeholder="<?= e($p['note_ph']) ?>"></textarea></div>
      </div>
      <button class="btn" type="button" data-next="3">Weiter</button>
      <p class="hint">Keine Fotos zur Hand? Einfach weiter.</p>
    </div>

    <div data-step="3" hidden>
      <h2>Wo und wann?</h2>
      <div class="fields">
        <div class="field"><label for="a-ort">PLZ und Ort</label><input id="a-ort" name="ort" type="text" autocomplete="postal-code" placeholder="z. B. <?= e($d['city'] !== '' ? $d['city'] : 'PLZ Ort') ?>"><p class="err" data-err="ort"></p></div>
        <fieldset class="field" data-wann><legend>Wann soll es losgehen?</legend><div class="chips">
          <label class="chip"><input type="radio" name="wann" value="so schnell wie möglich"><span>so schnell<br>wie möglich</span></label>
          <label class="chip"><input type="radio" name="wann" value="in den nächsten Wochen" checked><span>in den<br>nächsten Wochen</span></label>
          <label class="chip"><input type="radio" name="wann" value="flexibel"><span>flexibel</span></label>
        </div></fieldset>
        <label class="choice"><input type="checkbox" name="besichtigung" value="1" checked><span><b><?= e($c['visit']['label']) ?> gewünscht</b><small><?= e($c['visit']['hint']) ?></small></span></label>
      </div>
      <button class="btn" type="button" data-next="4">Weiter</button>
    </div>

    <div data-step="4" hidden>
      <h2>Wie erreichen wir Sie?</h2>
      <div class="summary" data-summary></div>
      <div class="fields">
        <div class="field"><label for="a-name">Name</label><input id="a-name" name="name" type="text" autocomplete="name"><p class="err" data-err="name"></p></div>
        <div class="field"><label for="a-phone">Telefon</label><input id="a-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel"><p class="err" data-err="phone"></p></div>
        <div class="field"><label for="a-mail">E-Mail <small>(optional)</small></label><input id="a-mail" name="email" type="email" autocomplete="email" inputmode="email"></div>
        <fieldset class="field"><legend>Wann können wir Sie am besten anrufen?</legend><div class="chips">
          <label class="chip"><input type="radio" name="rueckruf" value="egal" checked><span>egal</span></label>
          <label class="chip"><input type="radio" name="rueckruf" value="vormittags"><span>vormittags</span></label>
          <label class="chip"><input type="radio" name="rueckruf" value="nachmittags"><span>nachmittags</span></label>
          <label class="chip"><input type="radio" name="rueckruf" value="abends"><span>abends</span></label>
        </div></fieldset>
      </div>
      <button class="btn" type="submit">Anfrage absenden</button>
      <p class="hint">Demo: Bitte nur Beispieldaten und Testfotos verwenden.</p>
    </div>
  </form>

  <section class="flow done" data-view="done" hidden tabindex="-1">
    <div class="done__check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></div>
    <h2>Danke, Ihre Anfrage ist da!</h2>
    <p class="sub" data-done-text></p>
    <span class="ref" data-done-ref></span>
    <ul data-done-list></ul>
    <button class="btn btn--ghost" type="button" data-back>Neue Anfrage</button>
  </section>
</main>
<footer>Entwurf von ROOTELIO für <?= e($d['company']) ?> · Beispielinhalte, nicht abgestimmt · <a href="konzept.html">Zum Konzept</a></footer>
</div></div>
<aside class="stage__side" aria-label="Erklärung zur Kundenansicht">
  <p class="side__eyebrow">Kundenansicht</p>
  <h2><?= e($p['side'][0]) ?></h2>
  <ol class="side__steps">
    <?php foreach ($p['side'][1] as [$b, $s]): ?><li><b><?= e($b) ?></b><span><?= e($s) ?></span></li><?php endforeach ?>
  </ol>
  <div class="side__qr"><div data-qr-kunde></div><p><b>Auf dem eigenen Handy ausprobieren</b><span>Code scannen, Anfrage stellen, ein Foto machen – und rüber ins Büro schauen.</span></p></div>
  <a class="side__link" href="buero.html" target="_blank" rel="noopener">Büro-Ansicht in neuem Fenster öffnen <span aria-hidden="true">↗</span></a>
</aside>
</div>
<script src="demo-config.js?v=<?= e($v) ?>"></script>
<script src="qrcode.js?v=<?= e($v) ?>"></script>
<script src="store.js?v=<?= e($v) ?>"></script>
<script src="kunde.js?v=<?= e($v) ?>"></script>
</body>
</html>
