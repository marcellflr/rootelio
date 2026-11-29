<?php
$ro = $locked ? ' disabled' : '';
$v = fn($k) => e((string)($d[$k] ?? ''));
$sel = fn($k, $val) => (($d[$k] ?? '') === $val) ? ' checked' : '';
$isCare = in_array($c['type'], ['care', 'combo'], true);
$isProject = in_array($c['type'], ['project', 'combo'], true);
$repeat = function (string $key, array $rows, array $fields, string $item) use ($ro) {
    $row = function ($i, $r) use ($key, $fields, $ro) {
        $h = '<div class="repeat__item repeat__item--row">';
        foreach ($fields as $f => [$label, $type, $ph]) {
            $name = "v[$key][$i][$f]";
            $h .= '<div class="field"><label>' . e($label) . '</label>' . ($type === 'textarea'
                ? '<textarea name="' . e($name) . '" rows="2" data-autogrow placeholder="' . e($ph) . '"' . $ro . '>' . e($r[$f] ?? '') . '</textarea>'
                : '<input type="text" name="' . e($name) . '" value="' . e($r[$f] ?? '') . '" placeholder="' . e($ph) . '"' . $ro . ($type === 'num' ? ' inputmode="decimal"' : '') . '>') . '</div>';
        }
        if (!$ro) $h .= '<label class="check"><input type="checkbox" name="' . e("v[$key][$i][_delete]") . '" value="1"> entfernen</label>';
        return $h . '</div>';
    };
    $out = '<div class="repeat" data-repeat><div class="repeat__items" data-items>';
    foreach ($rows as $i => $r) $out .= $row($i, $r);
    $out .= '</div>';
    if (!$ro) $out .= '<template data-template>' . $row('__i__', []) . '</template><button class="btn btn--ghost btn--sm" type="button" data-add>+ ' . e($item) . '</button>';
    return $out . '</div>';
};
$badge = ['draft' => 'open', 'final' => 'offer', 'signed' => 'won', 'cancelled' => 'lost'][$c['status']];
?>
<div class="head">
  <div><p class="ref"><a href="/projekte/<?= (int)$project['id'] ?>"><?= e($project['ref']) ?> · <?= e($project['title']) ?></a> › <?= e($c['ref']) ?></p>
    <h1><?= e($doc['title']) ?></h1>
    <p class="sub"><?= e(ContractDefaults::TYPES[$c['type']]['label']) ?> · <span class="badge b-<?= $badge ?>"><?= e(Contracts::STATUSES[$c['status']]) ?></span>
      <?= $c['finalized_at'] ? ' · festgeschrieben ' . e(format_date($c['finalized_at'])) : '' ?><?= $c['signed_at'] ? ' · unterschrieben ' . e(format_date($c['signed_at'])) : '' ?></p></div>
  <div class="toolbar">
    <a class="btn btn--ghost" href="/vertraege/<?= (int)$c['id'] ?>/pdf" target="_blank" rel="noopener"><?= $locked ? 'PDF öffnen' : 'PDF-Vorschau' ?></a>
    <?php if (in_array($c['status'], ['final', 'signed'], true) && Perm::can($u, 'invoices.manage') && (Contracts::data($c)['pricing'] ?? '') === 'fixed'): ?><form method="post" action="/vertraege/<?= (int)$c['id'] ?>/rechnungen" data-confirm="Rechnungsentwürfe für alle Raten des Zahlungsplans anlegen?"><?= Csrf::field() ?><button class="btn btn--ghost">Rechnungen aus Zahlungsplan</button></form><?php endif ?>
    <?php if ($c['status'] === 'final'): ?><form method="post" data-confirm="Als unterschrieben markieren?"><?= Csrf::field() ?><button class="btn" name="do" value="signed">Als unterschrieben markieren</button></form><?php endif ?>
  </div>
</div>

<div class="flash flash--warn">Vorlage, keine Rechtsberatung. Lass die Bausteine einmal anwaltlich prüfen, bevor du den ersten Vertrag verschickst.</div>

<div class="contract">
  <form method="post" class="stack contract__form" data-guard id="vertrag">
    <?= Csrf::field() ?>
    <section class="card"><h2>Grunddaten</h2><div class="card__body">
      <div class="field"><label for="v-title">Titel des Vertrags</label><input id="v-title" name="v[title]" type="text" value="<?= $v('title') ?>"<?= $ro ?>></div>
      <label class="check"><input type="checkbox" name="v[b2b]" value="1"<?= !empty($d['b2b']) ? ' checked' : '' ?><?= $ro ?>> Der Kunde ist Unternehmer (B2B)</label>
      <p class="hint">Die Bausteine sind für Verträge mit Unternehmern gedacht. Bei Verbrauchern gelten andere Regeln (z. B. Widerrufsrecht).</p>
    </div></section>

    <section class="card"><h2>Auftraggeber</h2><div class="card__body">
      <div class="row"><div class="field"><label>Firma</label><input name="v[client][company]" type="text" value="<?= e($d['client']['company']) ?>"<?= $ro ?>></div>
        <div class="field"><label>Ansprechpartner</label><input name="v[client][name]" type="text" value="<?= e($d['client']['name']) ?>"<?= $ro ?>></div></div>
      <div class="row"><div class="field"><label>Anschrift</label><textarea name="v[client][address]" rows="2" data-autogrow placeholder="Straße Nr.&#10;PLZ Ort"<?= $ro ?>><?= e($d['client']['address']) ?></textarea></div>
        <div class="field"><label>E-Mail</label><input name="v[client][email]" type="email" value="<?= e($d['client']['email']) ?>"<?= $ro ?>></div></div>
      <p class="hint">Übernommen aus der Kundenakte. Änderungen hier gelten nur für diesen Vertrag.</p>
    </div></section>

    <?php if ($isProject): ?>
    <section class="card"><h2>Leistungen & Vergütung</h2><div class="card__body">
      <div class="tabs tabs--radio" role="radiogroup" aria-label="Abrechnung">
        <label><input type="radio" name="v[pricing]" value="fixed"<?= $sel('pricing', 'fixed') ?><?= $ro ?>> Festpreis</label>
        <label><input type="radio" name="v[pricing]" value="hourly"<?= $sel('pricing', 'hourly') ?><?= $ro ?>> Nach Aufwand</label>
      </div>
      <?= $repeat('items', $d['items'], ['title' => ['Leistung', 'text', 'z. B. Design und Umsetzung'], 'text' => ['Beschreibung', 'textarea', 'Was genau ist enthalten?'], 'price' => ['Preis (€, bei Festpreis)', 'num', '0,00']], 'Leistung hinzufügen') ?>
      <p class="muted">Summe: <b><?= e(Contracts::money(Contracts::itemsTotal($d))) ?></b> (nach dem Speichern aktualisiert)</p>
      <div class="row"><div class="field"><label>Stundensatz (€)</label><input name="v[rate]" type="text" inputmode="decimal" value="<?= $v('rate') ?>"<?= $ro ?>></div>
        <div class="field"><label>Geschätzter Aufwand (bei Aufwand)</label><input name="v[estimate]" type="text" value="<?= $v('estimate') ?>" placeholder="z. B. 30–40 Stunden"<?= $ro ?>></div></div>
    </div></section>

    <section class="card"><h2>Zahlungsplan</h2><div class="card__body">
      <?= $repeat('payments', $d['payments'], ['label' => ['Fällig', 'text', 'z. B. Nach Freigabe des Designs'], 'percent' => ['Anteil in %', 'num', '50']], 'Rate hinzufügen') ?>
      <div class="field"><label>Zahlungsziel (Tage)</label><input name="v[payment_days]" type="number" min="0" max="90" value="<?= $v('payment_days') ?>"<?= $ro ?>></div>
    </div></section>

    <section class="card"><h2>Termine & Fristen</h2><div class="card__body">
      <div class="row"><div class="field"><label>Projektstart</label><input name="v[start_date]" type="date" value="<?= $v('start_date') ?>"<?= $ro ?>></div>
        <div class="field"><label>Fertigstellung (geplant)</label><input name="v[due_date]" type="date" value="<?= $v('due_date') ?>"<?= $ro ?>></div></div>
      <div class="row"><div class="field"><label>Rückmeldung des Kunden (Werktage)</label><input name="v[feedback_days]" type="number" min="1" max="30" value="<?= $v('feedback_days') ?>"<?= $ro ?>></div>
        <div class="field"><label>Korrekturschleifen inklusive</label><input name="v[rounds]" type="number" min="0" max="5" value="<?= $v('rounds') ?>"<?= $ro ?>></div>
        <div class="field"><label>Prüffrist zur Abnahme (Werktage)</label><input name="v[acceptance_days]" type="number" min="3" max="30" value="<?= $v('acceptance_days') ?>"<?= $ro ?>></div></div>
    </div></section>

    <section class="card"><h2>Rechte & Gewährleistung</h2><div class="card__body">
      <fieldset class="field"><legend>Nutzungsrecht nach Zahlung</legend>
        <label class="check"><input type="radio" name="v[rights]" value="einfaches"<?= $sel('rights', 'einfaches') ?><?= $ro ?>> einfaches Nutzungsrecht (üblich)</label>
        <label class="check"><input type="radio" name="v[rights]" value="ausschliessliches"<?= $sel('rights', 'ausschliessliches') ?><?= $ro ?>> ausschließliches Nutzungsrecht</label></fieldset>
      <fieldset class="field"><legend>Quellcode</legend>
        <label class="check"><input type="radio" name="v[source_code]" value="yes"<?= $sel('source_code', 'yes') ?><?= $ro ?>> auf Wunsch übergeben</label>
        <label class="check"><input type="radio" name="v[source_code]" value="no"<?= $sel('source_code', 'no') ?><?= $ro ?>> nicht geschuldet</label></fieldset>
      <fieldset class="field"><legend>Gewährleistung</legend>
        <label class="check"><input type="radio" name="v[warranty]" value="b2b12"<?= $sel('warranty', 'b2b12') ?><?= $ro ?>> 12 Monate ab Abnahme (nur zwischen Unternehmern)</label>
        <label class="check"><input type="radio" name="v[warranty]" value="legal"<?= $sel('warranty', 'legal') ?><?= $ro ?>> gesetzliche Fristen</label></fieldset>
      <fieldset class="field"><legend>Hosting</legend>
        <label class="check"><input type="radio" name="v[hosting]" value="client"<?= $sel('hosting', 'client') ?><?= $ro ?>> beim Kunden / dessen Anbieter</label>
        <label class="check"><input type="radio" name="v[hosting]" value="provider"<?= $sel('hosting', 'provider') ?><?= $ro ?>> stelle ich bereit</label></fieldset>
    </div></section>
    <?php endif ?>

    <?php if ($isCare): ?>
    <section class="card"><h2>Betreuung</h2><div class="card__body">
      <div class="row"><div class="field"><label>Monatliche Pauschale (€)</label><input name="v[care_price]" type="text" inputmode="decimal" value="<?= $v('care_price') ?>"<?= $ro ?>></div>
        <div class="field"><label>Inklusivstunden pro Monat</label><input name="v[care_hours]" type="text" inputmode="decimal" value="<?= $v('care_hours') ?>"<?= $ro ?>></div>
        <div class="field"><label>Beginn ab</label><input name="v[care_start]" type="text" value="<?= $v('care_start') ?>" placeholder="der Abnahme / 01.03.2027"<?= $ro ?>></div></div>
      <div class="row"><div class="field"><label>Reaktionszeit</label><input name="v[care_reaction]" type="text" value="<?= $v('care_reaction') ?>"<?= $ro ?>></div>
        <div class="field"><label>Mindestlaufzeit</label><input name="v[care_min]" type="text" value="<?= $v('care_min') ?>"<?= $ro ?>></div>
        <div class="field"><label>Kündigungsfrist</label><input name="v[care_notice]" type="text" value="<?= $v('care_notice') ?>"<?= $ro ?>></div></div>
      <?php if (!$isProject): ?><div class="field"><label>Stundensatz für Zusatzleistungen (€)</label><input name="v[rate]" type="text" inputmode="decimal" value="<?= $v('rate') ?>"<?= $ro ?>></div><?php endif ?>
    </div></section>
    <?php endif ?>

    <section class="card"><h2>Bausteine <small>an- und abwählen, bei Bedarf nur für diesen Vertrag anpassen</small></h2><div class="card__body">
      <?php foreach ($library as $cl): if (!in_array($c['type'], explode(',', $cl['types']), true) && empty($d['clauses'][$cl['ckey']])) continue; $ov = $d['overrides'][$cl['ckey']] ?? ''; ?>
        <div class="clause">
          <label class="check"><input type="checkbox" name="v[clauses][<?= e($cl['ckey']) ?>]" value="1"<?= !empty($d['clauses'][$cl['ckey']]) ? ' checked' : '' ?><?= $ro ?>> <b><?= e($cl['title']) ?></b><?= $ov !== '' ? ' <span class="badge b-offer">angepasst</span>' : '' ?></label>
          <?php if (!$locked): ?><details class="more"><summary>Text nur für diesen Vertrag anpassen</summary>
            <textarea name="v[overrides][<?= e($cl['ckey']) ?>]" rows="6" class="code" data-autogrow><?= e($ov !== '' ? $ov : $cl['body']) ?></textarea>
            <p class="hint">Platzhalter in {geschweiften Klammern} werden automatisch ersetzt. Unverändert lassen = Standardtext.</p></details><?php endif ?>
        </div>
      <?php endforeach ?>
    </div></section>

    <section class="card"><h2>Ergänzende Vereinbarungen <small>optional</small></h2><div class="card__body">
      <div class="row"><div class="field"><label>Ort (Unterschrift, Gerichtsstand)</label><input name="v[place]" type="text" value="<?= $v('place') ?>"<?= $ro ?>></div></div>
      <div class="field"><label for="v-note">Freier Text am Ende des Vertrags</label><textarea id="v-note" name="v[note]" rows="3" data-autogrow<?= $ro ?>><?= $v('note') ?></textarea></div>
    </div></section>

    <?php if (!$locked): ?>
    <div class="savebar">
      <button class="btn btn--ghost" type="submit" name="do" value="save">Speichern</button>
      <button class="btn" type="submit" name="do" value="finalize" data-confirm-click="Vertrag festschreiben? Danach ist er nicht mehr änderbar; das PDF wird in den Projektdateien abgelegt.">Festschreiben & PDF ablegen</button>
      <span class="hint">Strg/⌘ + S speichert</span>
    </div>
    <?php endif ?>
  </form>

  <aside class="contract__preview">
    <?php if ($doc['warnings'] ?? []): ?><div class="card"><h2>Noch offen</h2><ul class="list"><?php foreach ($doc['warnings'] as $w): ?><li><?= e($w) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <article class="card doc" aria-label="Vorschau des Vertrags">
      <div class="doc__page">
        <p class="doc__brand">ROOTELIO <span><?= e($doc['ref']) ?></span></p>
        <h2 class="doc__title"><?= e($doc['title']) ?></h2>
        <div class="doc__parties"><div><?php foreach ($doc['parties']['client'] as $i => $l): ?><?= $i === 0 ? '<b>' . e($l) . '</b>' : e($l) ?><br><?php endforeach ?><small>– Auftraggeber –</small></div>
          <div><?php foreach ($doc['parties']['contractor'] as $i => $l): ?><?= $i === 0 ? '<b>' . e($l) . '</b>' : e($l) ?><br><?php endforeach ?><small>– Auftragnehmer –</small></div></div>
        <?php foreach ($doc['sections'] as $s): ?>
          <h3>§ <?= (int)$s['no'] ?> <?= e($s['title']) ?></h3>
          <?php foreach (preg_split('/\n\s*\n/', trim($s['body'])) ?: [] as $para): $lines = preg_split('/\R/', trim($para)) ?: [];
            if (str_starts_with(trim($lines[0] ?? ''), '- ')): ?><ul><?php foreach ($lines as $l): ?><li><?= e(ltrim(trim($l), '- ')) ?></li><?php endforeach ?></ul>
          <?php else: ?><p><?= nl2br(e($para)) ?></p><?php endif; endforeach ?>
        <?php endforeach ?>
        <?php if ($doc['note'] !== ''): ?><h3>Ergänzende Vereinbarungen</h3><p><?= nl2br(e($doc['note'])) ?></p><?php endif ?>
        <div class="doc__sign"><div><?= e($doc['place']) ?>, den ________<br><span></span>Unterschrift Auftraggeber</div><div><?= e($doc['place']) ?>, den ________<br><span></span>Unterschrift Auftragnehmer</div></div>
      </div>
    </article>
    <div class="toolbar">
      <?php if ($c['status'] !== 'draft'): ?><form method="post"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" name="do" value="copy">Kopie zum Bearbeiten anlegen</button></form><?php endif ?>
      <?php if (in_array($c['status'], ['draft', 'final'], true)): ?><form method="post" data-confirm="Vertrag stornieren?"><?= Csrf::field() ?><button class="linkbtn linkbtn--danger" name="do" value="cancel">Stornieren</button></form><?php endif ?>
      <?php if ($c['status'] === 'draft'): ?><form method="post" data-confirm="Entwurf löschen?"><?= Csrf::field() ?><button class="linkbtn linkbtn--danger" name="do" value="delete">Entwurf löschen</button></form><?php endif ?>
    </div>
  </aside>
</div>
