<?php $s = fn($k, $d = '') => e(Settings::get($k, $d)); ?>
<div class="head"><div><h1>Firmendaten & Belege</h1><p class="sub">Diese Angaben stehen auf Angeboten und Rechnungen.</p></div></div>
<form method="post" class="stack narrow" data-guard><?= Csrf::field() ?>
  <section class="card"><h2>Firmendaten</h2><div class="card__body">
    <div class="row"><?php foreach (Docs::COMPANY_FIELDS as $k => [$label]): ?>
      <div class="field"><label for="<?= $k ?>"><?= e($label) ?></label><input id="<?= $k ?>" name="<?= $k ?>" type="text" value="<?= e($co[$k]) ?>"<?= $k === 'company_iban' ? ' autocomplete="off" spellcheck="false"' : '' ?>></div>
    <?php endforeach ?></div>
    <p class="hint">Für Rechnungen Pflicht: Name, Anschrift, Steuernummer (vom Finanzamt) oder USt-IdNr. Leere Felder werden aus den Website-Angaben vorbelegt.</p>
    <fieldset class="field gap-t"><legend>Umsatzsteuer</legend>
      <label class="check"><input type="radio" name="company_tax_mode" value="small"<?= Settings::get('company_tax_mode', 'small') !== 'regular' ? ' checked' : '' ?>> Kleinunternehmer nach § 19 UStG (keine Umsatzsteuer)</label>
      <label class="check"><input type="radio" name="company_tax_mode" value="regular"<?= Settings::get('company_tax_mode', 'small') === 'regular' ? ' checked' : '' ?>> Regelbesteuerung (19 % USt.)</label></fieldset>
  </div></section>

  <section class="card"><h2>Angebote</h2><div class="card__body">
    <div class="field"><label for="ov">Gültigkeit (Tage)</label><input id="ov" name="offer_valid_days" type="number" min="7" max="180" value="<?= $s('offer_valid_days', '30') ?>"></div>
    <div class="field"><label for="oi">Standard-Einleitung</label><textarea id="oi" name="offer_intro" rows="2" data-autogrow><?= $s('offer_intro', 'vielen Dank für das gute Gespräch. Wie besprochen erhältst du hier mein Angebot:') ?></textarea></div>
    <div class="field"><label for="ot">Standard-Hinweise</label><textarea id="ot" name="offer_terms" rows="3" data-autogrow><?= $s('offer_terms', 'Das Angebot gilt bis zum angegebenen Datum. Mit der Annahme beauftragst du die genannten Leistungen; Einzelheiten regelt der Vertrag.') ?></textarea></div>
  </div></section>

  <section class="card"><h2>Rechnungen</h2><div class="card__body">
    <div class="row">
      <div class="field"><label for="ip">Nummernkreis (Präfix)</label><input id="ip" name="invoice_prefix" type="text" value="<?= $s('invoice_prefix', 'RE-' . date('Y') . '-') ?>"></div>
      <div class="field"><label for="in">Nächste laufende Nummer</label><input id="in" name="invoice_next" type="number" min="1" value="<?= $s('invoice_next', '1') ?>"<?= $hasInvoices ? ' disabled' : '' ?>></div>
      <div class="field"><label for="id">Zahlungsziel (Tage)</label><input id="id" name="invoice_days" type="number" min="0" max="90" value="<?= $s('invoice_days', '14') ?>"></div>
      <div class="field"><label for="dr">Stundensatz für Aufwand (€)</label><input id="dr" name="default_rate" type="text" inputmode="decimal" value="<?= e(str_replace('.', ',', Settings::get('default_rate', '80'))) ?>"></div>
    </div>
    <p class="hint">Nächste Rechnungsnummer: <b><?= e($next) ?></b>. Nummern werden lückenlos und fortlaufend vergeben. <?= $hasInvoices ? 'Ein neues Präfix (z. B. zum Jahreswechsel) startet einen neuen Nummernkreis bei 1.' : '' ?></p>
    <div class="field"><label for="ii">Standard-Einleitung</label><textarea id="ii" name="invoice_intro" rows="2" data-autogrow><?= $s('invoice_intro', 'vielen Dank für deinen Auftrag. Für die folgenden Leistungen stelle ich in Rechnung:') ?></textarea></div>
    <fieldset class="field gap-t"><legend>Zahlungserinnerung</legend>
      <label class="check"><input type="checkbox" name="invoice_reminders" value="1"<?= Settings::get('invoice_reminders', '0') === '1' ? ' checked' : '' ?>> Freundliche Erinnerung automatisch senden</label>
      <div class="inline"><label for="rd">frühestens</label><input id="rd" name="invoice_reminder_days" type="number" min="1" max="60" value="<?= $s('invoice_reminder_days', '7') ?>"><span>Tage nach Fälligkeit, höchstens zweimal, nur werktags-tagsüber über den Cronjob.</span></div></fieldset>
  </div></section>
  <div class="savebar"><button class="btn" type="submit">Speichern</button></div>
</form>
