<?php $ro = $o['status'] !== 'draft'; $roA = $ro ? ' disabled' : ''; ?>
<div class="head">
  <div><p class="ref"><?php if ($project): ?><a href="/projekte/<?= (int)$project['id'] ?>#finanzen"><?= e($project['ref']) ?> · <?= e($project['title']) ?></a> › <?php else: ?><a href="/angebote">Angebote</a> › <?php endif ?><?= e($o['ref']) ?></p>
    <h1><?= e($o['title'] ?: 'Angebot') ?></h1>
    <p class="sub"><?= offer_badge($o['status']) ?> · <?= e(Docs::money((float)$o['gross_total'])) ?>
      <?= $o['sent_at'] ? ' · versendet ' . e(format_date($o['sent_at'])) : '' ?>
      <?= $o['accepted_at'] ? ' · angenommen ' . e(format_date($o['accepted_at'], 'd.m.Y H:i')) . ' von ' . e($o['accepted_name']) : '' ?>
      <?= $o['declined_at'] ? ' · abgelehnt ' . e(format_date($o['declined_at'])) : '' ?></p></div>
  <div class="toolbar">
    <a class="btn btn--ghost" href="/angebote/<?= (int)$o['id'] ?>/pdf" target="_blank" rel="noopener">PDF-Vorschau</a>
    <?php if ($o['status'] !== 'draft'): ?><a class="btn btn--ghost" href="<?= e(Offers::publicUrl($o)) ?>" target="_blank" rel="noopener">Kundenansicht</a><?php endif ?>
  </div>
</div>

<?php if ($o['status'] === 'accepted'): ?>
<div class="card card__body nextstep">
  <p><b>Angenommen – wie geht's weiter?</b> Übernimm die Positionen direkt in einen Vertrag oder eine Rechnung.</p>
  <div class="toolbar">
    <?php if ($o['project_id'] && Perm::can($u, 'contracts.manage')): ?><form method="post"><?= Csrf::field() ?><button class="btn" name="do" value="contract">Vertrag daraus erstellen</button></form><?php endif ?>
    <?php if (Perm::can($u, 'invoices.manage')): ?><form method="post"><?= Csrf::field() ?><button class="btn btn--ghost" name="do" value="invoice">Rechnung daraus erstellen</button></form><?php endif ?>
  </div>
</div>
<?php endif ?>
<?php if ($o['status'] === 'declined' && $o['decline_reason']): ?><div class="flash flash--warn"><b>Begründung des Kunden:</b> <?= e($o['decline_reason']) ?></div><?php endif ?>

<div class="grid2">
  <form method="post" class="stack" data-guard id="angebot"><?= Csrf::field() ?>
    <section class="card"><h2>Inhalt</h2><div class="card__body">
      <div class="field"><label for="o-title">Titel</label><input id="o-title" name="title" type="text" value="<?= e($o['title']) ?>"<?= $roA ?>></div>
      <div class="field"><label for="o-intro">Einleitung <span class="muted">(„Hallo Vorname,“ wird automatisch davor gesetzt)</span></label><textarea id="o-intro" name="intro" rows="3" data-autogrow<?= $roA ?>><?= e($o['intro']) ?></textarea></div>
    </div></section>
    <section class="card"><h2>Positionen</h2><div class="card__body">
      <?php partial('finance/_items', ['items' => $o['items'], 'ro' => $ro]) ?>
      <?php if (!$ro && $packages): ?><div class="inline gap-t"><label for="o-pkg" class="muted">Aus Paket:</label>
        <select id="o-pkg" name="package"><?php foreach ($packages as $n => $pk): ?><option value="<?= $n ?>"><?= e($pk['name']) ?></option><?php endforeach ?></select>
        <button class="btn btn--ghost btn--sm" type="submit" name="do" value="package">Paket einfügen</button></div><?php endif ?>
      <?php partial('finance/_totals', ['doc' => $o]) ?>
      <p class="hint">Summen werden beim Speichern neu berechnet.</p>
    </div></section>
    <section class="card"><h2>Bedingungen</h2><div class="card__body">
      <div class="row">
        <div class="field"><label for="o-valid">Gültig bis</label><input id="o-valid" name="valid_until" type="date" value="<?= e((string)$o['valid_until']) ?>"<?= $roA ?>></div>
        <div class="field"><label for="o-tax">Umsatzsteuer</label><select id="o-tax" name="tax_mode"<?= $roA ?>>
          <?php foreach (['small' => 'Kleinunternehmer (§ 19 UStG)', '19' => '19 %', '7' => '7 %'] as $k => $l): ?><option value="<?= $k ?>"<?= $o['tax_mode'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
      </div>
      <div class="field"><label for="o-terms">Hinweise am Ende</label><textarea id="o-terms" name="terms" rows="3" data-autogrow<?= $roA ?>><?= e($o['terms']) ?></textarea></div>
    </div></section>

    <?php if (in_array($o['status'], ['draft', 'sent', 'expired'], true)): ?>
    <section class="card" id="senden"><h2><?= $o['status'] === 'draft' ? 'Senden' : 'Erneut senden' ?></h2><div class="card__body">
      <?php if ($missing): ?><div class="flash flash--warn">Vor dem Senden fehlt noch: <?= e(implode(' · ', $missing)) ?></div><?php endif ?>
      <div class="field"><label for="o-account">Senden über</label><select id="o-account" name="account"><?php foreach ($sendable as $k): ?><option value="<?= e($k) ?>"<?= $k === $account ? ' selected' : '' ?>><?= e(MailAccounts::get($k)['address'] ?? $k) ?></option><?php endforeach ?></select></div>
      <div class="field"><label for="o-mail">Nachricht <span class="muted">an <?= e($customer['email'] ?? '–') ?>, PDF hängt automatisch an</span></label><textarea id="o-mail" name="mail_body" rows="9" data-autogrow><?= e($mail) ?></textarea></div>
      <p class="hint">Der Link führt zu einer Seite, auf der dein Kunde das Angebot ansehen, als PDF laden und verbindlich annehmen oder ablehnen kann. Du bekommst dann eine Mail.</p>
    </div></section>
    <?php endif ?>

    <div class="savebar">
      <?php if (!$ro): ?><button class="btn btn--ghost" type="submit" name="do" value="save">Speichern</button><?php endif ?>
      <?php if (in_array($o['status'], ['draft', 'sent', 'expired'], true)): ?><button class="btn" type="submit" name="do" value="send" data-confirm-click="Angebot jetzt per Mail verschicken?"><?= $o['status'] === 'draft' ? 'Speichern & senden' : 'Erneut senden' ?></button><?php endif ?>
      <?php if (!$ro): ?><span class="hint">Strg/⌘ + S speichert</span><?php endif ?>
    </div>
  </form>

  <aside class="stack">
    <section class="card"><h2>Kunde</h2><div class="card__body">
      <?php if ($customer): ?><p><b><?= e(Customers::label($customer)) ?></b><br><span class="muted"><?= nl2br(e((string)$customer['address'])) ?><?= $customer['email'] ? '<br>' . e($customer['email']) : '' ?></span></p>
        <?php if (Perm::can($u, 'customers.edit')): ?><p><a href="/kunden/<?= (int)$customer['id'] ?>">Kundenakte bearbeiten</a></p><?php endif ?><?php endif ?>
      <?php if (!$ro): ?><form method="post" class="inline"><?= Csrf::field() ?><input type="hidden" name="do" value="customer">
        <select name="customer_id" aria-label="Kunde"><option value="">– wählen –</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$o['customer_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['ref'] . ' · ' . Customers::label($c)) ?></option><?php endforeach ?></select>
        <button class="btn btn--ghost btn--sm" type="submit">Übernehmen</button></form><?php endif ?>
    </div></section>
    <section class="card"><h2>Weitere Aktionen</h2><div class="card__body stack-sm">
      <form method="post"><?= Csrf::field() ?><button class="linkbtn" name="do" value="copy">Als neues Angebot kopieren</button></form>
      <?php if (in_array($o['status'], ['sent', 'expired', 'declined'], true)): ?><form method="post" data-confirm="Wieder als Entwurf öffnen, um es zu ändern?"><?= Csrf::field() ?><button class="linkbtn" name="do" value="reopen">Zum Bearbeiten wieder öffnen</button></form><?php endif ?>
      <?php if (in_array($o['status'], ['draft', 'sent', 'expired'], true)): ?><details class="more"><summary>Annahme manuell erfassen</summary>
        <form method="post"><?= Csrf::field() ?><label for="o-acc-name">Angenommen von (z. B. per Telefon oder Mail)</label><input id="o-acc-name" name="name" type="text" value="<?= e($customer['name'] ?? '') ?>">
          <button class="btn btn--sm gap-t" name="do" value="accept_manual">Als angenommen markieren</button></form></details><?php endif ?>
      <?php if ($o['status'] === 'draft'): ?><form method="post" data-confirm="Entwurf löschen?"><?= Csrf::field() ?><button class="linkbtn linkbtn--danger" name="do" value="delete">Entwurf löschen</button></form><?php endif ?>
    </div></section>
  </aside>
</div>
