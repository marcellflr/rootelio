<?php $v = fn(string $k) => e($l[$k] ?? post($k)); $err = $errors ?? []; ?>
<div class="row">
  <div><label for="company">Betrieb *</label><input id="company" name="company" type="text" value="<?= $v('company') ?>" required<?= empty($l) ? ' autofocus' : '' ?>><?php if (isset($err['company'])): ?><p class="error"><?= e($err['company']) ?></p><?php endif ?></div>
  <div><label for="trade">Branche</label><input id="trade" name="trade" type="text" value="<?= $v('trade') ?>" placeholder="z. B. Dachdecker" list="trades">
    <datalist id="trades"><?php foreach (['Dachdecker', 'Schornsteinfeger', 'Gerüstbau', 'Elektriker', 'Sanitär & Heizung', 'Maler', 'Schreiner', 'Zimmerei', 'Garten- & Landschaftsbau', 'Metallbau', 'Kfz-Werkstatt', 'Fliesenleger'] as $t): ?><option value="<?= e($t) ?>"><?php endforeach ?></datalist></div>
  <div><label for="city">Ort</label><input id="city" name="city" type="text" value="<?= $v('city') ?>" placeholder="z. B. Dillenburg"></div>
</div>
<div class="row">
  <div><label for="street">Straße und Hausnummer <small>(für Briefe)</small></label><input id="street" name="street" type="text" value="<?= $v('street') ?>" autocomplete="off"></div>
  <div class="lead-zip"><label for="zip">PLZ</label><input id="zip" name="zip" type="text" inputmode="numeric" maxlength="5" value="<?= $v('zip') ?>"><?php if (isset($err['zip'])): ?><p class="error"><?= e($err['zip']) ?></p><?php endif ?></div>
</div>
<div class="row">
  <div><label for="salutation">Anrede</label><select id="salutation" name="salutation"><?php foreach (Leads::SALUTATIONS as $k => $lab): ?><option value="<?= e($k) ?>"<?= ($l['salutation'] ?? post('salutation')) === $k ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach ?></select></div>
  <div><label for="contact_name">Ansprechpartner</label><input id="contact_name" name="contact_name" type="text" value="<?= $v('contact_name') ?>" placeholder="Vor- und Nachname"></div>
</div>
<div class="row">
  <div><label for="website">Website</label><input id="website" name="website" type="text" inputmode="url" value="<?= $v('website') ?>" placeholder="beispiel.de"><?php if (isset($err['website'])): ?><p class="error"><?= e($err['website']) ?></p><?php endif ?></div>
  <div><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= $v('email') ?>"><?php if (isset($err['email'])): ?><p class="error"><?= e($err['email']) ?></p><?php endif ?></div>
  <div><label for="phone">Telefon</label><input id="phone" name="phone" type="tel" value="<?= $v('phone') ?>"></div>
</div>
<div class="field"><label for="reason">Bezug – warum genau dieser Betrieb?</label>
  <textarea id="reason" name="reason" rows="2" placeholder="z. B. Bietet einen 24h-Notdienst, der online kaum sichtbar ist."><?= $v('reason') ?></textarea>
  <p class="hint">Dokumentiert, warum dein Angebot für den Betrieb relevant ist. Kann als {bezug} in Brief oder Mail.</p></div>
<div class="field"><label for="source">Woher stammen die Kontaktdaten?</label>
  <input id="source" name="source" type="text" value="<?= $v('source') ?>" placeholder="z. B. Impressum der Website, Google-Unternehmensprofil, Branchenbuch" list="sources">
  <datalist id="sources"><?php foreach (['dem Impressum Ihrer Website', 'Ihrem Google-Unternehmensprofil', 'dem Branchenverzeichnis der Handwerkskammer', 'den Gelben Seiten'] as $t): ?><option value="<?= e($t) ?>"><?php endforeach ?></datalist>
  <p class="hint">Steht im Brief beim Datenschutz-Hinweis („Ihre Kontaktdaten stammen aus …“). Bitte ehrlich eintragen.</p></div>
<div class="field"><label for="notes">Notizen</label><textarea id="notes" name="notes" rows="3"><?= $v('notes') ?></textarea></div>
