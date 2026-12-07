<?php /** @var array $r @var array $p @var string $subject @var string $body @var string $to @var array $accounts @var string $defaultAccount */
$sent = $r['status'] === 'sent';
$s = json_decode((string)$r['stats'], true) ?: [];
?>
<div class="head">
  <div>
    <p class="ref"><a href="/betreuung">Betreuung</a> · <a href="/projekte/<?= (int)$p['id'] ?>"><?= e($p['ref'] . ' · ' . $p['title']) ?></a></p>
    <h1>Monatsbericht <?= e(Care::monthLabel($r['month'])) ?></h1>
    <p class="sub"><?= e(LeadCheck::domain($p['live_url'])) ?> · <?= (int)($s['checks'] ?? 0) ?> Prüfungen<?= $sent ? ' · gesendet ' . e(format_date((string)$r['sent_at'])) . ' an ' . e($r['sent_to']) : '' ?></p>
  </div>
</div>

<div class="grid2">
  <form method="post" class="card"><?= Csrf::field() ?>
    <h2><?= $sent ? 'Inhalt' : 'Ergänzen und senden' ?></h2>
    <div class="card__body stack-form">
      <div class="field"><label for="done_text">Was ich erledigt habe – eine Zeile pro Punkt</label>
        <textarea id="done_text" name="done_text" rows="6" data-autogrow<?= $sent ? ' readonly' : '' ?> placeholder="- Plugins und PHP aktualisiert&#10;- Öffnungszeiten für die Feiertage angepasst"><?= e($r['done_text']) ?></textarea>
        <p class="hint">Vorausgefüllt aus Zeiteinträgen und erledigten Aufgaben im Projekt. Leer lassen, wenn nichts zu tun war.</p></div>
      <div class="field"><label for="note">Persönliche Notiz <small>(optional)</small></label><textarea id="note" name="note" rows="3" data-autogrow<?= $sent ? ' readonly' : '' ?> placeholder="z. B. Hinweis auf eine Idee für nächsten Monat"><?= e($r['note']) ?></textarea></div>
      <?php if (!$sent): ?>
      <div class="row">
        <div><label for="to">An</label><input id="to" name="to" type="email" value="<?= e($to) ?>" required></div>
        <div><label for="account">Von</label><select id="account" name="account"><?php foreach ($accounts as $a): ?><option value="<?= e($a) ?>"<?= $a === $defaultAccount ? ' selected' : '' ?>><?= e(MailAccounts::label($a)) ?></option><?php endforeach ?></select></div>
      </div>
      <div class="inline">
        <button class="btn" type="submit" name="do" value="send" data-confirm-click="Bericht jetzt an den Kunden senden?">Senden</button>
        <button class="btn btn--ghost" type="submit" name="do" value="save">Speichern &amp; Vorschau</button>
        <button class="linkbtn" type="submit" name="do" value="refresh">Zahlen neu berechnen</button>
      </div>
      <?php endif ?>
    </div>
  </form>

  <section class="card" aria-labelledby="prev-h">
    <h2 id="prev-h">Vorschau</h2>
    <div class="card__body">
      <p><b><?= e($subject) ?></b></p>
      <pre class="mail-preview"><?= e($body) ?></pre>
    </div>
  </section>
</div>
