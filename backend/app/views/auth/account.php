<div class="head"><div><h1>Mein Konto</h1><p class="sub"><?= e($u['email']) ?> · <?= e(Perm::ROLES[$u['role']]) ?></p></div></div>
<div class="grid-cards">
  <form method="post" class="card">
    <h2>Passwort ändern</h2>
    <div class="card__body">
      <?= Csrf::field() ?>
      <?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
      <div class="field"><label for="current">Aktuelles Passwort</label><input id="current" name="current" type="password" autocomplete="current-password" required></div>
      <div class="field"><label for="new">Neues Passwort</label><input id="new" name="new" type="password" minlength="12" autocomplete="new-password" required><p class="hint">Mindestens 12 Zeichen.</p></div>
      <div class="field"><label for="repeat">Neues Passwort wiederholen</label><input id="repeat" name="repeat" type="password" minlength="12" autocomplete="new-password" required></div>
      <div class="field"><button class="btn" type="submit">Speichern</button></div>
    </div>
  </form>
  <div class="card">
    <h2>Zugriff</h2>
    <div class="card__body">
      <p><?= e(Perm::ROLE_HINTS[$u['role']]) ?></p>
      <p><b>Postfächer:</b> <?php $b = Perm::mailboxes($u); echo $b ? implode(' ', array_map('account_badge', $b)) : '<span class="muted">keine</span>'; ?></p>
      <p><b>Letzte Anmeldung:</b> <?= $u['last_login_at'] ? e(ago($u['last_login_at'])) : '–' ?></p>
    </div>
  </div>
  <form method="post" class="card" data-confirm="Zwei-Faktor neu einrichten? Du wirst abgemeldet und richtest die App beim nächsten Login neu ein.">
    <h2>Zwei-Faktor-Anmeldung <small><?= (int)$u['totp_enabled'] ? '✓ eingerichtet' : 'nicht eingerichtet' ?></small></h2>
    <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="reset_2fa">
      <p>Neues Handy oder andere App? Hier neu einrichten. Du wirst abgemeldet und bekommst beim nächsten Login einen neuen Schlüssel.</p>
      <div><label for="mfa_pw">Dein Passwort zur Bestätigung</label><input id="mfa_pw" name="current" type="password" autocomplete="current-password" required></div>
      <div><button class="btn btn--ghost" type="submit">Zwei-Faktor neu einrichten</button></div>
      <p class="hint">Handy verloren und kein Zugang mehr? Dann kann ein Inhaber deine Zwei-Faktor-Anmeldung unter „Team & Rechte“ zurücksetzen.</p>
    </div>
  </form>
</div>
