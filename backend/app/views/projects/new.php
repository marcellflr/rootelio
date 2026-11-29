<div class="head"><div><h1>Neues Projekt</h1><p class="sub">Meist entsteht ein Projekt direkt aus einem Ticket. Hier geht's auch ohne.</p></div></div>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" class="card card__body">
  <?= Csrf::field() ?>
  <div class="field"><label for="title">Titel</label><input id="title" name="title" type="text" value="<?= e(post('title')) ?>" required autofocus placeholder="z. B. Schreinerei Müller – Website & Anfrageformular"></div>
  <div class="field"><label for="customer_id">Kunde</label><select id="customer_id" name="customer_id"><option value="">– ohne / später –</option>
    <?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $preselect === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['ref']) ?> · <?= e(Customers::label($c)) ?></option><?php endforeach ?></select>
    <p class="hint">Kunde fehlt? <a href="/kunden/neu">Erst anlegen</a>.</p></div>
  <div class="field"><button class="btn" type="submit">Projekt anlegen</button> <a class="btn btn--ghost" href="/projekte">Abbrechen</a></div>
</form>
