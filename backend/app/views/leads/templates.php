<div class="head"><div><p class="ref"><a href="/akquise">Akquise</a></p><h1>Vorlagen &amp; Sperrliste</h1><p class="sub">Erstbrief, Nachfass-Brief und zwei Mails für Betriebe, die sich gemeldet haben. Platzhalter werden beim Lead ausgefüllt, du kannst den Text vorher immer noch anpassen.</p></div></div>

<form method="post" class="stack">
  <?= Csrf::field() ?><input type="hidden" name="do" value="save">
  <?php foreach ($tpls as $k => $t): ?>
  <section class="card">
    <h2><?= e($t['label']) ?><?php if ($t['channel'] === 'mail'): ?> <small>nur nach Antwort oder Einwilligung</small><?php endif ?></h2>
    <div class="card__body stack-form">
      <div class="field"><label for="<?= $k ?>_subject">Betreff</label><input id="<?= $k ?>_subject" name="<?= $k ?>_subject" type="text" value="<?= e($t['subject']) ?>"></div>
      <div class="field"><label for="<?= $k ?>_body">Text</label><textarea id="<?= $k ?>_body" name="<?= $k ?>_body" rows="16" data-autogrow><?= e($t['body']) ?></textarea></div>
    </div>
  </section>
  <?php endforeach ?>
  <section class="card">
    <h2>Platzhalter &amp; Regeln</h2>
    <div class="card__body">
      <dl class="dl"><?php foreach (Leads::PLACEHOLDERS as $k => $v): ?><dt><code><?= e($k) ?></code></dt><dd><?= e($v) ?></dd><?php endforeach ?></dl>
      <p class="hint gap-t">Bleibt ein Platzhalter leer (z. B. noch kein Demo-Link), fällt der ganze Absatz weg. Ein leeres Feld setzt den Standardtext zurück.</p>
      <p class="hint">Im Brief wird die Zeile mit {demo_link} zum QR-Code. Unter jedem Brief stehen automatisch der Widerspruchs-Hinweis und die Datenschutz-Infos nach Art. 14 DSGVO.</p>
      <p class="hint">Unter jeder Mail steht automatisch: „<?= e(str_replace("\n", ' ', Leads::FOOTER)) ?>“</p>
      <div class="row gap-t">
        <div><label for="followup_days">Nachfassen nach … Tagen</label><input id="followup_days" name="followup_days" type="number" min="2" max="60" value="<?= Leads::followupDays() ?>"></div>
        <div><label for="demo_days">Demo-Löschung erinnern nach … Tagen</label><input id="demo_days" name="demo_days" type="number" min="7" max="180" value="<?= Leads::demoDays() ?>"></div>
      </div>
    </div>
  </section>
  <div><button class="btn" type="submit">Speichern</button></div>
</form>

<section class="card gap-t" aria-labelledby="dse-h">
  <h2 id="dse-h">Für deine Datenschutzerklärung</h2>
  <div class="card__body stack-form">
    <p class="muted">Wer per Brief angeschrieben wird, soll in deiner Datenschutzerklärung nachlesen können, was mit seinen Daten passiert – der Brief verweist darauf. Kopiere den Abschnitt unter Website › Seiten &amp; Texte › Datenschutz ans Ende (Zahlen passen zu deinen Einstellungen). Formulierungshilfe, keine Rechtsberatung.</p>
    <label class="sr-only" for="dse-text">Abschnitt Akquise</label>
    <textarea id="dse-text" rows="12" readonly data-autogrow><?= e(Leads::privacySection()) ?></textarea>
  </div>
</section>

<section class="card gap-t">
  <h2>Sperrliste <small><?= $blocked ?> <?= $blocked === 1 ? 'Eintrag' : 'Einträge' ?></small></h2>
  <div class="card__body stack-form">
    <p class="muted">Wer abwinkt, wird hier vermerkt und nie wieder angeschrieben. Gespeichert werden nur Prüfwerte von E-Mail-Adresse und Domain – keine lesbaren Daten. Darum lässt sich die Liste nicht anzeigen, nur abfragen.</p>
    <form method="post" class="row"><?= Csrf::field() ?>
      <div><label for="bl_email">E-Mail</label><input id="bl_email" name="email" type="email"></div>
      <div><label for="bl_web">oder Website</label><input id="bl_web" name="website" type="text" placeholder="beispiel.de"></div>
      <div class="inline lead-endalign"><button class="btn btn--ghost btn--sm" name="do" value="block" type="submit">Sperren</button><button class="btn btn--ghost btn--sm" name="do" value="unblock" type="submit">Entsperren</button></div>
    </form>
  </div>
</section>
