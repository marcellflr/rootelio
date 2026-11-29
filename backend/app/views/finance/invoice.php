<?php
$ro = $i['status'] !== 'draft';
$roA = $ro ? ' disabled' : '';
$openish = in_array($i['state'], ['open', 'partial', 'overdue'], true);
?>
<div class="head">
  <div><p class="ref"><?php if ($project): ?><a href="/projekte/<?= (int)$project['id'] ?>#finanzen"><?= e($project['ref']) ?> · <?= e($project['title']) ?></a> › <?php else: ?><a href="/rechnungen">Rechnungen</a> › <?php endif ?><?= e(Invoices::TYPES[$i['type']]) ?></p>
    <h1><?= e($i['number'] ?: 'Rechnungsentwurf') ?></h1>
    <p class="sub"><?= invoice_badge($i['state']) ?> · <?= e(Docs::money((float)$i['amount_due'])) ?>
      <?= $i['invoice_date'] ? ' · vom ' . e(format_date($i['invoice_date'])) : '' ?><?= $i['due_date'] ? ' · fällig ' . e(format_date($i['due_date'])) : '' ?>
      <?= $i['sent_at'] ? ' · versendet ' . e(format_date($i['sent_at'])) : '' ?><?= $i['reminder_level'] ? ' · ' . (int)$i['reminder_level'] . '× erinnert' : '' ?></p></div>
  <div class="toolbar"><a class="btn btn--ghost" href="/rechnungen/<?= (int)$i['id'] ?>/pdf" target="_blank" rel="noopener"><?= $ro ? 'PDF öffnen' : 'PDF-Vorschau' ?></a></div>
</div>
<?php foreach ($related as $r): ?><div class="flash flash--warn"><?= $r['type'] === 'cancel' ? 'Storniert durch' : 'Storno zu' ?> <a href="/rechnungen/<?= (int)$r['id'] ?>"><?= e($r['number'] ?: 'Entwurf') ?></a></div><?php endforeach ?>

<div class="grid2">
  <div class="stack">
    <?php if (!$ro): ?>
    <form method="post" class="stack" data-guard id="rechnung"><?= Csrf::field() ?>
      <section class="card"><h2>Inhalt</h2><div class="card__body">
        <div class="field"><label for="i-title">Interner Titel</label><input id="i-title" name="title" type="text" value="<?= e($i['title']) ?>"></div>
        <div class="field"><label for="i-service">Leistungsdatum oder -zeitraum <span class="muted">(Pflichtangabe)</span></label><input id="i-service" name="service_date" type="text" value="<?= e($i['service_date']) ?>" placeholder="z. B. November 2026 oder 03.11.–28.11.2026"></div>
        <div class="field"><label for="i-intro">Einleitung</label><textarea id="i-intro" name="intro" rows="2" data-autogrow><?= e($i['intro']) ?></textarea></div>
      </div></section>
      <section class="card"><h2>Positionen</h2><div class="card__body">
        <?php partial('finance/_items', ['items' => $i['items'], 'ro' => false]) ?>
        <?php partial('finance/_totals', ['doc' => $i]) ?>
        <?php if ($i['type'] === 'final'): ?><p class="hint">Festgeschriebene Anzahlungsrechnungen dieses Projekts werden automatisch abgezogen.</p><?php endif ?>
      </div></section>
      <section class="card"><h2>Bedingungen</h2><div class="card__body">
        <div class="row">
          <div class="field"><label for="i-tax">Umsatzsteuer</label><select id="i-tax" name="tax_mode"><?php foreach (['small' => 'Kleinunternehmer (§ 19 UStG)', '19' => '19 %', '7' => '7 %'] as $k => $l): ?><option value="<?= $k ?>"<?= $i['tax_mode'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
          <div class="field"><label for="i-date">Rechnungsdatum beim Festschreiben</label><input id="i-date" name="invoice_date" type="date" value="<?= e(date('Y-m-d')) ?>"></div>
        </div>
        <div class="field"><label for="i-terms">Zahlungshinweis <span class="muted">(Bankverbindung wird automatisch ergänzt)</span></label><textarea id="i-terms" name="terms" rows="2" data-autogrow><?= e($i['terms']) ?></textarea></div>
      </div></section>
      <?php if ($missing): ?><div class="flash flash--warn"><b>Vor dem Festschreiben fehlt noch:</b><ul class="gap-t"><?php foreach ($missing as $m): ?><li><?= e($m) ?></li><?php endforeach ?></ul></div><?php endif ?>
      <div class="savebar">
        <button class="btn btn--ghost" type="submit" name="do" value="save">Speichern</button>
        <button class="btn" type="submit" name="do" value="finalize" data-confirm-click="Rechnung festschreiben? Sie bekommt dann die nächste Rechnungsnummer und ist danach nicht mehr änderbar (Korrektur nur per Storno).">Festschreiben</button>
        <span class="hint">Strg/⌘ + S speichert</span>
      </div>
    </form>
    <?php else: ?>
    <section class="card"><h2>Positionen</h2>
      <div class="table-wrap"><table class="table"><thead><tr><th>Leistung</th><th class="num">Menge</th><th class="num">Einzelpreis</th><th class="num">Gesamt</th></tr></thead><tbody>
      <?php foreach ($i['items'] as $it): ?><tr><td><b><?= e($it['title']) ?></b><?= trim((string)$it['text']) !== '' ? '<br><span class="muted">' . text_html($it['text']) . '</span>' : '' ?></td>
        <td class="num"><?= e(Docs::qty((float)$it['qty']) . ' ' . $it['unit']) ?></td><td class="num"><?= e(Docs::money((float)$it['price'])) ?></td><td class="num"><?= e(Docs::money(Docs::lineCents($it) / 100)) ?></td></tr><?php endforeach ?>
      </tbody></table></div>
      <div class="card__body"><?php partial('finance/_totals', ['doc' => $i]) ?>
        <p class="hint">Leistung: <?= e($i['service_date'] ?: '–') ?> · Archiviertes PDF, SHA-256 <code><?= e(substr($i['pdf_sha256'], 0, 16)) ?>…</code></p></div>
    </section>

    <?php if ($i['type'] !== 'cancel' && $i['status'] === 'final'): ?>
    <section class="card" id="senden"><h2><?= $i['state'] === 'overdue' ? 'Zahlungserinnerung senden' : ($i['sent_at'] ? 'Erneut senden' : 'Per Mail senden') ?></h2>
      <form method="post" class="card__body"><?= Csrf::field() ?>
        <?php $kind = $i['state'] === 'overdue' ? 'reminder' : 'invoice'; ?>
        <div class="field"><label for="i-account">Senden über</label><select id="i-account" name="account"><?php foreach ($sendable as $k): ?><option value="<?= e($k) ?>"<?= $k === $account ? ' selected' : '' ?>><?= e(MailAccounts::get($k)['address'] ?? $k) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="i-mail">Nachricht <span class="muted">an <?= e($i['recipient_email'] ?: '–') ?>, PDF hängt an</span></label><textarea id="i-mail" name="mail_body" rows="8" data-autogrow><?= e(Invoices::mailText($i, $kind)) ?></textarea></div>
        <button class="btn" name="do" value="<?= $kind === 'reminder' ? 'remind' : 'send' ?>" data-confirm-click="Jetzt verschicken?"><?= $kind === 'reminder' ? 'Erinnerung senden' : 'Senden' ?></button>
      </form>
    </section>
    <?php endif ?>
    <?php endif ?>
  </div>

  <aside class="stack">
    <section class="card"><h2>Kunde</h2><div class="card__body">
      <?php if ($ro && $i['recipient']): ?><p><?php foreach ($i['recipient'] as $n => $l): ?><?= $n === 0 ? '<b>' . e($l) . '</b>' : e($l) ?><br><?php endforeach ?></p>
      <?php elseif ($customer): ?><p><b><?= e(Customers::label($customer)) ?></b><br><span class="muted"><?= nl2br(e((string)$customer['address'])) ?></span></p>
        <p><a href="/kunden/<?= (int)$customer['id'] ?>">Anschrift in der Kundenakte ergänzen</a></p><?php endif ?>
      <?php if (!$ro): ?><form method="post" class="inline"><?= Csrf::field() ?><input type="hidden" name="do" value="customer">
        <select name="customer_id" aria-label="Kunde"><option value="">– wählen –</option><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$i['customer_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['ref'] . ' · ' . Customers::label($c)) ?></option><?php endforeach ?></select>
        <button class="btn btn--ghost btn--sm" type="submit">Übernehmen</button></form><?php endif ?>
    </div></section>

    <?php if ($ro && $i['type'] !== 'cancel'): ?>
    <section class="card" id="zahlungen"><h2>Zahlungen <small><?= e(Docs::money((float)$i['paid_total'])) ?> von <?= e(Docs::money((float)$i['amount_due'])) ?></small></h2>
      <?php if ($payments): ?><ul class="list"><?php foreach ($payments as $p): ?>
        <li class="<?= $p['cancelled_at'] ? 'is-cancelled' : '' ?>"><span class="t"><?= e(Docs::money((float)$p['amount'])) ?></span> · <?= e(format_date($p['paid_on'])) ?> · <?= e(Invoices::METHODS[$p['method']] ?? $p['method']) ?>
          <?php if ($p['note']): ?><div class="m"><?= e($p['note']) ?></div><?php endif ?>
          <?php if ($p['cancelled_at']): ?><div class="m">storniert</div><?php else: ?><form method="post" data-confirm="Zahlung stornieren?"><?= Csrf::field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="linkbtn" name="do" value="payment_cancel">stornieren</button></form><?php endif ?></li>
      <?php endforeach ?></ul><?php endif ?>
      <?php if ($openish && $i['status'] === 'final'): ?>
      <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="payment">
        <div class="row"><div class="field"><label for="pay-a">Betrag (€)</label><input id="pay-a" name="amount" type="text" inputmode="decimal" value="<?= e(number_format($i['open'], 2, ',', '')) ?>"></div>
          <div class="field"><label for="pay-d">Eingang am</label><input id="pay-d" name="paid_on" type="date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>"></div></div>
        <div class="field"><label for="pay-m">Zahlart</label><select id="pay-m" name="method"><?php foreach (Invoices::METHODS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="pay-n">Notiz</label><input id="pay-n" name="note" type="text" placeholder="optional"></div>
        <button class="btn btn--sm gap-t" type="submit">Zahlung erfassen</button>
      </form><?php endif ?>
    </section>
    <?php endif ?>

    <section class="card"><h2>Weitere Aktionen</h2><div class="card__body stack-sm">
      <?php if ($ro && $i['status'] === 'final' && $i['type'] !== 'cancel'): ?>
        <form method="post"><?= Csrf::field() ?><button class="linkbtn" name="do" value="reminders"><?= $i['reminders_off'] ? 'Automatische Erinnerungen wieder einschalten' : 'Keine automatischen Erinnerungen für diese Rechnung' ?></button></form>
        <?php if ((float)$i['paid_total'] <= 0): ?><details class="more"><summary>Stornieren</summary>
          <form method="post"><?= Csrf::field() ?><label for="st-r">Grund (erscheint auf der Stornorechnung)</label><input id="st-r" name="reason" type="text" placeholder="z. B. falscher Betrag">
            <button class="btn btn--danger btn--sm gap-t" name="do" value="storno" data-confirm-click="Rechnung stornieren? Es wird eine Stornorechnung mit eigener Nummer erzeugt.">Stornorechnung erzeugen</button></form></details><?php endif ?>
      <?php endif ?>
      <?php if (!$ro): ?><form method="post" data-confirm="Entwurf löschen?"><?= Csrf::field() ?><button class="linkbtn linkbtn--danger" name="do" value="delete">Entwurf löschen</button></form><?php endif ?>
    </div></section>

    <?php if ($log): ?><section class="card"><h2>Verlauf</h2><ul class="list">
      <?php foreach ($log as $l): ?><li><span class="t"><?= e(ucfirst($l['action'])) ?></span> <span class="muted">· <?= e(format_date($l['created_at'], 'd.m.Y H:i')) ?><?= $l['user_name'] ? ' · ' . e($l['user_name']) : '' ?></span><div class="m"><?= e($l['detail']) ?></div></li><?php endforeach ?>
    </ul></section><?php endif ?>
  </aside>
</div>
