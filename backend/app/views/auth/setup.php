<h1>Einrichtung</h1>
<p class="muted gap-b">Legt alle Tabellen an und erstellt den ersten Zugang (Inhaber). Danach den <code>setup_token</code> in <code>app/config.php</code> leeren.</p>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" class="card card__body">
  <?= Csrf::field() ?>
  <div class="field"><label for="token">Setup-Token (aus app/config.php)</label><input id="token" name="token" type="password" required></div>
  <div class="field"><label for="name">Dein Name</label><input id="name" name="name" type="text" value="<?= e(post('name')) ?>" required></div>
  <div class="field"><label for="email">Deine E-Mail (Login)</label><input id="email" name="email" type="email" value="<?= e(post('email')) ?>" required></div>
  <div class="field"><label for="password">Passwort</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
    <p class="hint">Mindestens 12 Zeichen. Ein Satz ist sicherer als „P@ssw0rt!“.</p></div>
  <div class="field"><button class="btn" type="submit">Einrichten</button></div>
</form>
