<div class="head"><div><h1>Gesprächsleitfaden</h1><p class="sub">Die Fragen fürs Erstgespräch. Änderungen gelten für alle neuen Gespräche.</p></div></div>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<div class="grid2">
  <form method="post" class="card" data-guard><?= Csrf::field() ?>
    <h2>Leitfaden bearbeiten</h2>
    <div class="card__body">
      <label for="guide" class="sr-only">Leitfaden</label>
      <textarea id="guide" name="guide" rows="30" class="code" data-autogrow spellcheck="true"><?= e($text) ?></textarea>
      <div class="savebar"><button class="btn" type="submit">Speichern</button>
        <button class="linkbtn" name="do" value="reset" data-confirm-click="Eigene Änderungen verwerfen und Standard-Leitfaden wiederherstellen?">Standard wiederherstellen</button></div>
    </div>
  </form>
  <aside class="stack">
    <section class="card"><h2>So funktioniert's</h2><div class="card__body">
      <p><code>## Abschnitt | 5 Min</code><br><span class="muted">neuer Abschnitt mit Zeitbudget</span></p>
      <p class="gap-t"><code>- Frage :: Hinweis</code><br><span class="muted">Frage mit Eingabefeld, Hinweis erscheint grau im Feld</span></p>
      <p class="gap-t"><code>&gt; Sprechtext</code><br><span class="muted">Formulierungshilfe zum Vorlesen, ohne Eingabe</span></p>
      <p class="gap-t"><code>[ ] Punkt</code><br><span class="muted">zum Abhaken</span></p>
      <p class="hint gap-t">Kontaktdaten und „Ergebnis“ (nächster Schritt, Mini-Demo, Wiedervorlage) kommen immer automatisch dazu.</p>
    </div></section>
    <section class="card"><h2>Vorschau <small><?= count($sections) ?> Abschnitte</small></h2><ul class="list">
      <?php foreach ($sections as $s): $q = count(array_filter($s['items'], fn($i) => $i['type'] === 'ask')); ?>
        <li><span class="t"><?= e($s['title']) ?></span> <span class="muted"><?= e($s['time']) ?></span><div class="m"><?= $q ?> Fragen</div></li>
      <?php endforeach ?></ul></section>
  </aside>
</div>
