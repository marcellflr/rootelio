<div class="head"><div><p class="ref"><a href="/vertraege">Verträge</a></p><h1>Vertragsbausteine</h1>
  <p class="sub">Gelten für alle Entwürfe. Festgeschriebene Verträge bleiben unverändert.</p></div></div>
<div class="flash flash--warn">Diese Texte sind Vorlagen und keine Rechtsberatung. Lass sie einmal von einer Anwältin oder einem Anwalt prüfen – danach kannst du sie hier anpassen.</div>
<form method="post" class="card gap-b"><h2>Umsatzsteuer</h2><div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="tax">
  <label class="check"><input type="radio" name="tax_mode" value="small"<?= Settings::get('company_tax_mode', 'small') === 'small' ? ' checked' : '' ?>> Kleinunternehmer (§ 19 UStG) – keine Umsatzsteuer</label>
  <label class="check"><input type="radio" name="tax_mode" value="regular"<?= Settings::get('company_tax_mode', 'small') === 'regular' ? ' checked' : '' ?>> Preise zuzüglich Umsatzsteuer</label>
  <button class="btn btn--sm" type="submit">Speichern</button></div></form>
<p class="hint gap-b">Platzhalter: {auftraggeber} {auftragnehmer} {projekt} {leistungen} {verguetung} {zahlungsplan} {zahlungsziel} {startdatum} {zieldatum} {feedbackfrist} {freigaberunden} {abnahmefrist} {nutzungsrecht} {quellcode} {gewaehrleistung} {stundensatz} {hosting} {betreuung} {monatspreis} {stunden_inklusive} {reaktionszeit} {mindestlaufzeit} {kuendigungsfrist} {gerichtsstand} {umsatzsteuer} · Verweis auf anderen Paragrafen: {§schlüssel}, z. B. {§aenderungen}</p>
<div class="stack">
<?php foreach ($library as $cl): $types = explode(',', $cl['types']); ?>
  <details class="card disclosure" id="b-<?= (int)$cl['id'] ?>"><summary><?= e($cl['title']) ?> <span class="muted">· <?= e(implode(', ', array_map(fn($t) => ContractDefaults::TYPES[$t]['label'] ?? $t, $types))) ?><?= $cl['default_on'] ? '' : ' · standardmäßig aus' ?></span></summary>
    <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int)$cl['id'] ?>">
      <div class="row"><div class="field"><label>Titel</label><input name="title" type="text" value="<?= e($cl['title']) ?>"></div><div class="field"><label>Reihenfolge</label><input name="sort" type="number" value="<?= (int)$cl['sort'] ?>"></div></div>
      <div class="field"><label>Text</label><textarea name="body" rows="10" class="code" data-autogrow><?= e($cl['body']) ?></textarea></div>
      <fieldset class="field"><legend>Verwenden in</legend><div class="inline">
        <?php foreach (ContractDefaults::TYPES as $tk => $t): ?><label class="check"><input type="checkbox" name="types[]" value="<?= $tk ?>"<?= in_array($tk, $types, true) ? ' checked' : '' ?>> <?= e($t['label']) ?></label><?php endforeach ?></div></fieldset>
      <label class="check"><input type="checkbox" name="default_on" value="1"<?= $cl['default_on'] ? ' checked' : '' ?>> in neuen Verträgen automatisch aktiv</label>
      <div class="inline"><button class="btn btn--sm" type="submit" name="do" value="save">Speichern</button>
        <button class="linkbtn" type="submit" name="do" value="restore" data-confirm-click="Standardtext wiederherstellen? Deine Änderungen an diesem Baustein gehen verloren.">Standardtext wiederherstellen</button></div>
    </form></details>
<?php endforeach ?>
</div>
