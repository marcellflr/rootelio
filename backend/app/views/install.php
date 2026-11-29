<?php if ($done): ?>
<h1>Fertig eingerichtet 🎉</h1>
<div class="card card__body gap-b">
  <p><b>Noch ein Schritt im KAS:</b> Tools → Cronjobs → neuer Cronjob, alle 10 Minuten, mit dieser Adresse:</p>
  <p class="secret"><?= e($done['cron']) ?></p>
  <p class="hint">Damit werden die Postfächer auch dann abgeglichen, wenn niemand die Werkbank geöffnet hat, und nachts Backups erstellt. Die Adresse ist geheim – nicht weitergeben.</p>
</div>
<?php if (!empty($done['existing'])): ?>
<div class="flash flash--warn">Die Datenbank war schon eingerichtet: Alle Tickets, Projekte und Zugänge sind erhalten. Melde dich mit deinem <b>bisherigen Passwort</b> an und richte die Zwei-Faktor-App einmal neu ein (den alten Eintrag in der App kannst du löschen). Den alten Cronjob im KAS durch die neue Adresse ersetzen.</div>
<?php else: ?>
<p class="gap-b">Jetzt anmelden. Beim ersten Login richtest du die Zwei-Faktor-App ein.</p>
<?php endif ?>
<p><a class="btn" href="<?= e($done['login']) ?>">Zur Anmeldung</a></p>
<?php elseif ($blocked): ?>
<h1>Einrichtung gesperrt</h1>
<div class="flash flash--error">Die Datei <code>app/install-secrets.php</code> fehlt. Sie ist im Installationspaket enthalten – bitte den Ordner „werkbank“ vollständig hochladen.</div>
<?php else: ?>
<h1>Werkbank einrichten</h1>
<p class="muted gap-b">Einmalig. Alle Angaben findest du im All-Inkl-KAS. Danach wird diese Seite automatisch gesperrt.</p>

<?php foreach ($errors as $err): ?><div class="flash flash--error" role="alert"><?= e($err) ?></div><?php endforeach ?>
<?php foreach ($warnings as $w): ?><div class="flash flash--warn"><?= e($w) ?></div><?php endforeach ?>

<?php $missing = array_keys(array_filter($checks, fn($ok) => !$ok)); if ($missing): ?>
  <div class="flash flash--error">Auf dem Server fehlt: <?= e(implode(', ', $missing)) ?>. Im KAS die PHP-Version auf 8.1 oder neuer stellen.</div>
<?php endif ?>

<form method="post" class="stack" autocomplete="off">
  <?= Csrf::field() ?>
  <section class="card"><h2>1 · Setup-Code</h2><div class="card__body">
    <div><label for="setup_code">Setup-Code</label><input id="setup_code" name="setup_code" type="text" value="<?= e($f('setup_code')) ?>" required autofocus placeholder="XXXX-XXXX-XXXX">
      <p class="hint">Steht in der Datei <b>LIESMICH.txt</b> im Paket.</p></div>
  </div></section>

  <section class="card"><h2>2 · Datenbank <small>KAS → Datenbanken</small></h2><div class="card__body">
    <div class="row"><div><label for="db_name">Datenbank-Name</label><input id="db_name" name="db_name" type="text" value="<?= e($f('db_name')) ?>" placeholder="d0xxxxxx" required></div>
      <div><label for="db_user">Benutzer</label><input id="db_user" name="db_user" type="text" value="<?= e($f('db_user')) ?>" placeholder="d0xxxxxx" required></div></div>
    <div class="row"><div><label for="db_pass">Passwort</label><input id="db_pass" name="db_pass" type="password" autocomplete="new-password"></div>
      <div><label for="db_host">Server</label><input id="db_host" name="db_host" type="text" value="<?= e($f('db_host', 'localhost')) ?>"></div></div>
  </div></section>

  <section class="card"><h2>3 · Postfächer <small>KAS → E-Mail</small></h2><div class="card__body">
    <div><label for="mail_server">Mail-Server</label><input id="mail_server" name="mail_server" type="text" value="<?= e($f('mail_server')) ?>" placeholder="w01a2b3c.kasserver.com" required>
      <p class="hint">Steht im KAS beim Postfach unter „Server“. Für beide Postfächer gleich.</p></div>
    <div class="row"><div><label for="info_address">Allgemeines Postfach</label><input id="info_address" name="info_address" type="email" value="<?= e($f('info_address', 'info@rootelio.de')) ?>" required></div>
      <div><label for="info_pass">Passwort</label><input id="info_pass" name="info_pass" type="password" autocomplete="new-password"></div></div>
    <div class="row"><div><label for="marcel_address">Persönliches Postfach</label><input id="marcel_address" name="marcel_address" type="email" value="<?= e($f('marcel_address', 'marcel@rootelio.de')) ?>" required></div>
      <div><label for="marcel_pass">Passwort <span class="muted">(optional)</span></label><input id="marcel_pass" name="marcel_pass" type="password" autocomplete="new-password"></div></div>
    <p class="hint">Die Werkbank liest die Postfächer nur und löscht nie etwas. Antworten gehen über das jeweilige Postfach raus.</p>
    <label class="check"><input type="checkbox" name="skip_mailcheck" value="1"<?= post('skip_mailcheck') ? ' checked' : '' ?>> Postfach-Prüfung überspringen (nur wenn die Postfächer noch nicht angelegt sind)</label>
  </div></section>

  <section class="card"><h2>4 · Dein Zugang <small>Rolle: Inhaber</small></h2><div class="card__body">
    <p class="hint">Neu einrichten über eine bestehende Datenbank? Dann bleiben deine Zugänge erhalten – diese Felder werden ignoriert, und du meldest dich mit deinem bisherigen Passwort an.</p>
    <div class="row"><div><label for="owner_name">Name</label><input id="owner_name" name="owner_name" type="text" value="<?= e($f('owner_name', 'Marcel Löffler')) ?>" required></div>
      <div><label for="owner_email">Login-E-Mail</label><input id="owner_email" name="owner_email" type="email" value="<?= e($f('owner_email', 'marcel@rootelio.de')) ?>" required></div></div>
    <div class="row"><div><label for="owner_pass">Passwort</label><input id="owner_pass" name="owner_pass" type="password" autocomplete="new-password"></div>
      <div><label for="owner_pass2">Passwort wiederholen</label><input id="owner_pass2" name="owner_pass2" type="password" autocomplete="new-password"></div></div>
    <p class="hint">Mindestens 12 Zeichen. Nach der Einrichtung kommt noch die Zwei-Faktor-App dazu.</p>
  </div></section>

  <p><button class="btn" type="submit">Einrichten</button></p>
</form>
<?php endif ?>
