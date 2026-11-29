<div class="head"><div><h1>Einstellungen</h1></div></div>
<div class="grid-cards">
  <form method="post" class="card">
    <h2>Allgemein</h2>
    <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="settings">
      <label class="check"><input type="checkbox" name="notify_new_ticket" value="1"<?= Settings::get('notify_new_ticket') === '1' ? ' checked' : '' ?>> Mail bei neuem Ticket</label>
      <label class="check"><input type="checkbox" name="notify_reply" value="1"<?= Settings::get('notify_reply') === '1' ? ' checked' : '' ?>> Mail bei neuer Kundenantwort</label>
      <p class="hint">Geht an die zuständige Person – sonst an alle Inhaber/Mitarbeiter mit Zugriff auf das Postfach. Nie an die abgeglichenen Postfächer selbst.</p>
      <div><label for="anonymize_months">Abgesagte Tickets anonymisieren nach (Monaten)</label><input id="anonymize_months" name="anonymize_months" type="number" min="3" max="60" value="<?= e(Settings::get('anonymize_months')) ?>">
        <p class="hint">Gilt nur für „Abgesagt“ und „Kein Bedarf“ ohne Projekt. Gehört so in die Datenschutzerklärung.</p></div>
      <div><label for="ignore_senders">Immer unter „Sonstiges“ einsortieren</label><textarea id="ignore_senders" name="ignore_senders" rows="5" class="code"><?= e(Settings::get('ignore_senders')) ?></textarea>
        <p class="hint">Eine Zeile pro Absender oder Teil davon, z. B. „all-inkl.com“ oder „newsletter@“.</p></div>
      <label class="check"><input type="checkbox" name="backup_mail" value="1"<?= Settings::get('backup_mail') === '1' ? ' checked' : '' ?>> Montags die neueste Sicherung per Mail schicken</label>
      <div><label for="backup_mail_to">an</label><input id="backup_mail_to" name="backup_mail_to" type="email" value="<?= e(Settings::get('backup_mail_to')) ?>" placeholder="Adresse außerhalb dieses Servers"></div>
      <button class="btn btn--sm" type="submit">Speichern</button>
    </div>
  </form>

  <section class="card">
    <h2>Textbausteine <small>Platzhalter: {vorname} {name} {firma} {ref} {ich}</small></h2>
    <?php foreach ($snippets as $s): ?>
      <details class="note"><summary class="note__head"><h3><?= e($s['title']) ?></h3></summary>
        <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="snippet_save"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <div class="row"><div><label>Titel</label><input name="title" type="text" value="<?= e($s['title']) ?>"></div><div><label>Reihenfolge</label><input name="sort" type="number" value="<?= (int)$s['sort'] ?>"></div></div>
          <textarea name="body" rows="8" aria-label="Text"><?= e($s['body']) ?></textarea>
          <div class="inline"><button class="btn btn--sm" type="submit">Speichern</button></div></form>
        <form method="post" class="card__body" data-confirm="Textbaustein löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="snippet_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="linkbtn" type="submit">löschen</button></form>
      </details>
    <?php endforeach ?>
    <details class="note"><summary class="note__head"><h3>+ Neuer Textbaustein</h3></summary>
      <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="snippet_save"><input type="hidden" name="id" value="0">
        <div class="row"><div><label>Titel</label><input name="title" type="text" required></div><div><label>Reihenfolge</label><input name="sort" type="number" value="<?= count($snippets) ?>"></div></div>
        <textarea name="body" rows="8" aria-label="Text" required></textarea><button class="btn btn--sm" type="submit">Anlegen</button></form>
    </details>
  </section>
</div>
