<h1>Anmelden</h1>
<p class="muted gap-b">Danach fragt die Werkbank nach dem Code aus deiner Authenticator-App.</p>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" class="card card__body">
  <?= Csrf::field() ?>
  <div class="field"><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></div>
  <div class="field"><label for="password">Passwort</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
  <div class="field"><button class="btn" type="submit">Weiter</button></div>
</form>
