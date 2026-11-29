<?php if ($setup): ?>
<h1>Zwei-Faktor einrichten</h1>
<p class="muted gap-b">Einmalig: Damit niemand mit deinem Passwort allein an Kundendaten kommt.</p>
<div class="card card__body gap-b">
  <p><b>1.</b> Öffne eine Authenticator-App (z. B. Aegis, Google Authenticator, Bitwarden, 1Password).</p>
  <p><b>2.</b> „Konto hinzufügen“ → „Schlüssel manuell eingeben“ und diesen Schlüssel eintragen:</p>
  <p class="secret"><?= e(trim(chunk_split($secret, 4, ' '))) ?></p>
  <p class="hint">Name: ROOTELIO Werkbank · Typ: zeitbasiert. Am Handy kannst du auch <a href="<?= e($uri) ?>">diesen Link</a> antippen.</p>
  <p><b>3.</b> Den 6-stelligen Code aus der App hier eingeben:</p>
</div>
<?php else: ?>
<h1>Code eingeben</h1>
<p class="muted gap-b">Der 6-stellige Code aus deiner Authenticator-App.</p>
<?php endif ?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" class="card card__body">
  <?= Csrf::field() ?>
  <div class="field"><label for="code">Code</label>
    <input id="code" name="code" type="text" class="codeinput" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus></div>
  <div class="field"><button class="btn" type="submit"><?= $setup ? 'Einrichten & anmelden' : 'Anmelden' ?></button></div>
</form>
<p class="hint gap-t">Handy verloren? Ein Inhaber kann deine 2FA unter „Team & Rechte“ zurücksetzen.</p>
