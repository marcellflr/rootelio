<?php
/** Positions-Editor für Angebote und Rechnungen. Erwartet $items, $ro (bool), $taxMode */
$roA = $ro ? ' disabled' : '';
$row = function ($i, array $r) use ($roA, $ro) {
    $f = fn($k) => e((string)($r[$k] ?? ''));
    $num = fn($k, $def = '') => isset($r[$k]) ? e(str_replace('.', ',', (string)$r[$k])) : $def;
    $h = '<div class="repeat__item item-row">'
        . '<div class="field item-row__title"><label>Leistung</label><input type="text" name="items[' . $i . '][title]" value="' . $f('title') . '" placeholder="z. B. Website-Umsetzung"' . $roA . '></div>'
        . '<div class="field item-row__qty"><label>Menge</label><input type="text" inputmode="decimal" name="items[' . $i . '][qty]" value="' . $num('qty', '1') . '"' . $roA . '></div>'
        . '<div class="field item-row__unit"><label>Einheit</label><input type="text" list="units" name="items[' . $i . '][unit]" value="' . ($f('unit') ?: 'pauschal') . '"' . $roA . '></div>'
        . '<div class="field item-row__price"><label>Einzelpreis (€)</label><input type="text" inputmode="decimal" name="items[' . $i . '][price]" value="' . (isset($r['price']) ? e(number_format((float)$r['price'], 2, ',', '')) : '') . '" placeholder="0,00"' . $roA . '></div>'
        . '<div class="field item-row__text"><label>Beschreibung <span class="muted">(optional)</span></label><textarea name="items[' . $i . '][text]" rows="1" data-autogrow' . $roA . '>' . $f('text') . '</textarea></div>';
    if (!$ro) $h .= '<label class="check"><input type="checkbox" name="items[' . $i . '][_delete]" value="1"> entfernen</label>';
    return $h . '</div>';
};
?>
<datalist id="units"><?php foreach (Docs::UNITS as $un): ?><option value="<?= e($un) ?>"><?php endforeach ?></datalist>
<div class="repeat" data-repeat><div class="repeat__items" data-items>
  <?php foreach ($items as $n => $it) echo $row($n, $it) ?>
</div>
<?php if (!$ro): ?><template data-template><?= $row('__i__', []) ?></template><button class="btn btn--ghost btn--sm" type="button" data-add>+ Position</button><?php endif ?>
</div>
