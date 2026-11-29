<div class="head"><div><h1>Ticket erfassen</h1><p class="sub">Für Anfragen per Telefon, im Gespräch oder auf anderem Weg.</p></div></div>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" class="card card__body">
  <?= Csrf::field() ?>
  <div class="row">
    <div><label for="name">Name</label><input id="name" name="name" type="text" value="<?= e(post('name')) ?>" autofocus></div>
    <div><label for="company">Firma</label><input id="company" name="company" type="text" value="<?= e(post('company')) ?>"></div>
  </div>
  <div class="row">
    <div><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= e(post('email')) ?>"></div>
    <div><label for="phone">Telefon</label><input id="phone" name="phone" type="tel" value="<?= e(post('phone')) ?>"></div>
  </div>
  <div class="row">
    <div><label for="subject">Worum geht's?</label><input id="subject" name="subject" type="text" value="<?= e(post('subject')) ?>" placeholder="z. B. Neue Website für Schreinerei"></div>
    <div><label for="source">Quelle</label><select id="source" name="source"><option value="phone">Telefon</option><option value="other">Sonstiges (persönlich, Messe …)</option></select></div>
    <?php if (count($accounts) > 1): ?>
    <div><label for="account">Postfach für Antworten</label><select id="account" name="account">
      <?php foreach ($accounts as $k): ?><option value="<?= e($k) ?>"><?= e(MailAccounts::label($k)) ?></option><?php endforeach ?></select></div>
    <?php endif ?>
  </div>
  <div class="field"><label for="note">Notiz zum Gespräch</label><textarea id="note" name="note" rows="6"><?= e(post('note')) ?></textarea></div>
  <div class="field"><button class="btn" type="submit">Ticket anlegen</button> <a class="btn btn--ghost" href="/tickets">Abbrechen</a></div>
</form>
