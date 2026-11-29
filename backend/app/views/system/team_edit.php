<div class="head"><div><p class="ref"><a href="/team">Team & Rechte</a></p><h1><?= $edit ? e($edit['name']) : 'Neuer Zugang' ?></h1></div></div>
<?php if ($tempPassword): ?>
  <div class="flash flash--warn"><p><b>Einmal-Passwort für <?= e($edit['email'] ?? '') ?>:</b></p><p class="temp-pw"><?= e($tempPassword) ?></p>
    <p>Persönlich oder per Telefon weitergeben, nicht per Mail. Es wird nur jetzt angezeigt. Bei der ersten Anmeldung richtet die Person die Zwei-Faktor-App ein und sollte das Passwort unter „Mein Konto“ ändern.</p></div>
<?php endif ?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<div class="grid2">
  <form method="post" class="card">
    <h2>Zugang</h2>
    <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="save">
      <div class="row"><div><label for="name">Name</label><input id="name" name="name" type="text" value="<?= e(post('name', $edit['name'] ?? '')) ?>" required></div>
        <div><label for="email">E-Mail (Login)</label><input id="email" name="email" type="email" value="<?= e(post('email', $edit['email'] ?? '')) ?>" required></div></div>
      <fieldset><legend><b>Rolle</b></legend>
        <?php foreach (Perm::ROLES as $k => $l): ?>
          <label class="check"><input type="radio" name="role" value="<?= $k ?>"<?= ($edit['role'] ?? 'support') === $k ? ' checked' : '' ?>> <b><?= e($l) ?></b></label>
          <p class="hint"><?= e(Perm::ROLE_HINTS[$k]) ?></p>
        <?php endforeach ?>
      </fieldset>
      <fieldset><legend><b>Postfächer</b></legend>
        <?php $mine = array_filter(explode(',', (string)($edit['mailboxes'] ?? ''))); foreach (MailAccounts::all() as $k => $a): ?>
          <label class="check"><input type="checkbox" name="mailboxes[]" value="<?= e($k) ?>"<?= in_array($k, $mine, true) ? ' checked' : '' ?>> <?= e($a['address']) ?></label>
        <?php endforeach ?>
        <p class="hint">Mitarbeiter sehen alle Tickets dieser Postfächer und dürfen aus ihnen antworten. Unterstützer dürfen nur aus freigegebenen Postfächern antworten, sehen aber trotzdem nur ihre zugewiesenen Tickets. Inhaber haben immer alle.</p>
      </fieldset>
      <?php if ($edit): ?><label class="check"><input type="checkbox" name="active" value="1"<?= $edit['active'] ? ' checked' : '' ?>> Zugang aktiv</label><?php else: ?><input type="hidden" name="active" value="1"><?php endif ?>
      <div><button class="btn" type="submit"><?= $edit ? 'Speichern' : 'Zugang anlegen' ?></button></div>
      <?php if (!$edit): ?><p class="hint">Nach dem Anlegen siehst du einmalig ein Start-Passwort.</p><?php endif ?>
    </div>
  </form>
  <?php if ($edit && (int)$edit['id'] !== (int)$u['id']): ?>
  <aside class="stack">
    <form method="post" class="card" data-confirm="Neues Einmal-Passwort erzeugen? Das alte gilt dann nicht mehr."><h2>Passwort</h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="reset_password"><p>Erzeugt ein neues Einmal-Passwort.</p><button class="btn btn--ghost btn--sm" type="submit">Passwort zurücksetzen</button></div></form>
    <form method="post" class="card" data-confirm="Zwei-Faktor zurücksetzen? Die Person muss sie bei der nächsten Anmeldung neu einrichten."><h2>Zwei-Faktor</h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="reset_2fa"><p><?= $edit['totp_enabled'] ? 'Eingerichtet.' : 'Noch nicht eingerichtet.' ?> Zurücksetzen, wenn das Handy weg ist.</p><button class="btn btn--ghost btn--sm" type="submit">2FA zurücksetzen</button></div></form>
  </aside>
  <?php endif ?>
</div>
