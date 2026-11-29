<?php
$field = function (string $name, array $f, $value, string $id) use (&$field, $media, $siteUrl) {
    $label = '<label for="' . e($id) . '">' . e($f['label']) . '</label>';
    $hint = !empty($f['hint']) ? '<p class="hint">' . e($f['hint']) . '</p>' : '';
    switch ($f['type']) {
        case 'text':
            return '<div class="field">' . $label . '<input id="' . e($id) . '" name="' . e($name) . '" type="text" value="' . e($value) . '">' . $hint . '</div>';
        case 'textarea':
            return '<div class="field">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="3" data-autogrow>' . e($value) . '</textarea>' . $hint . '</div>';
        case 'markup':
            return '<div class="field">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="' . (int)($f['rows'] ?? 6) . '" data-autogrow>' . e($value) . '</textarea>'
                . '<p class="hint">Leerzeile = neuer Absatz · <code>## Überschrift</code> · <code>- Aufzählung</code> · Links und E-Mail-Adressen werden automatisch verlinkt.</p>' . $hint . '</div>';
        case 'list':
            return '<div class="field">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="' . max(3, count((array)$value) + 1) . '" data-autogrow>' . e(implode("\n", (array)$value)) . '</textarea><p class="hint">Eine Zeile pro Eintrag.</p>' . $hint . '</div>';
        case 'image':
            $src = (string)($value['src'] ?? '');
            $h = '<fieldset class="field imgfield"><legend>' . e($f['label']) . '</legend>' . $hint . '<div class="imgpick" role="radiogroup">';
            $h .= '<label class="imgpick__item imgpick__none"><input type="radio" name="' . e($name) . '[src]" value=""' . ($src === '' ? ' checked' : '') . '><span>Kein Bild</span></label>';
            // Mitgelieferte Referenzbilder (Website-Ordner) zusätzlich anbieten – sonst gingen sie beim Speichern verloren
            static $bundled = null;
            if ($bundled === null) {
                $bundled = [];
                $root = Updater::websiteRoot();
                foreach ($root ? (glob($root . '/assets/referenzen/*.{webp,jpg,jpeg,png}', GLOB_BRACE) ?: []) : [] as $fp) $bundled[] = '/assets/referenzen/' . basename($fp);
            }
            $opts = $bundled;
            if ($src !== '' && !str_starts_with($src, '/media/') && !in_array($src, $opts, true)) $opts[] = $src;
            foreach ($opts as $v) {
                $h .= '<label class="imgpick__item"><input type="radio" name="' . e($name) . '[src]" value="' . e($v) . '"' . ($src === $v ? ' checked' : '') . '><img src="' . e($siteUrl . $v) . '" alt="" loading="lazy"><span class="sr-only">' . e(basename($v)) . '</span></label>';
            }
            foreach ($media as $m) {
                $v = '/media/' . $m['file'];
                $h .= '<label class="imgpick__item"><input type="radio" name="' . e($name) . '[src]" value="' . e($v) . '"' . ($src === $v ? ' checked' : '') . '><img src="' . e($siteUrl . $v) . '" alt="" loading="lazy"><span class="sr-only">' . e($m['file']) . '</span></label>';
            }
            $h .= '</div><p class="hint">Neues Bild? Erst unter <a href="/website/medien" target="_blank">Bilder</a> hochladen, dann diese Seite neu laden.</p>';
            $h .= '<div class="field"><label for="' . e($id) . '-alt">Bildbeschreibung (für Screenreader und Google)</label><input id="' . e($id) . '-alt" name="' . e($name) . '[alt]" type="text" value="' . e($value['alt'] ?? '') . '"></div></fieldset>';
            return $h;
        case 'repeat':
            $h = '<fieldset class="field repeat" data-repeat><legend>' . e($f['label']) . '</legend>' . $hint . '<div class="repeat__items" data-items>';
            $items = (array)$value;
            foreach ($items as $i => $item) {
                $h .= '<div class="repeat__item"><div class="repeat__head"><b>' . e($f['item'] ?? 'Eintrag') . ' ' . ($i + 1) . '</b>'
                    . '<label class="check"><input type="checkbox" name="' . e("{$name}[$i][_delete]") . '" value="1"> entfernen</label></div>';
                foreach ($f['fields'] as $sk => $sf) $h .= $field("{$name}[$i][$sk]", $sf, $item[$sk] ?? '', "$id-$i-$sk");
                $h .= '</div>';
            }
            $tpl = '<div class="repeat__item"><div class="repeat__head"><b>Neu: ' . e($f['item'] ?? 'Eintrag') . '</b></div>';
            foreach ($f['fields'] as $sk => $sf) $tpl .= $field("{$name}[__i__][$sk]", $sf, $sf['type'] === 'list' ? [] : '', "$id-__i__-$sk");
            $tpl .= '</div>';
            $h .= '</div><template data-template>' . $tpl . '</template><button class="btn btn--ghost btn--sm" type="button" data-add>+ ' . e($f['item'] ?? 'Eintrag') . ' hinzufügen</button></fieldset>';
            return $h;
    }
    return '';
};
$seoKeys = ['seo_title', 'seo_description'];
?>
<div class="head">
  <div><p class="ref"><a href="/website">Website</a> › <?= e($schema['group']) ?></p><h1><?= e($schema['title']) ?></h1>
    <?php if ($path): ?><p class="sub"><a href="<?= e($siteUrl . ($path === '/' ? '/' : $path)) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://#', '', $siteUrl) . ($path === '/' ? '' : $path)) ?> ↗</a></p><?php else: ?><p class="sub">Diese Angaben erscheinen auf allen Seiten.</p><?php endif ?></div>
  <div class="toolbar"><?php if ($path): ?><a class="btn btn--ghost" href="/website/vorschau?seite=<?= e($key) ?>" target="_blank" rel="noopener">Vorschau</a><?php endif ?></div>
</div>

<form method="post" class="editor" data-guard>
  <?= Csrf::field() ?>
  <section class="card"><div class="card__body stack-form">
    <?php foreach ($schema['fields'] as $k => $f) if (!in_array($k, $seoKeys, true)) echo $field("f[$k]", $f, $content[$k] ?? '', "f-$k"); ?>
  </div></section>
  <?php if (isset($schema['fields']['seo_title'])): ?>
  <details class="card disclosure"><summary>Google & Teilen <span class="muted">· Titel und Beschreibung in Suchergebnissen</span></summary>
    <div class="card__body stack-form"><?php foreach ($seoKeys as $k) echo $field("f[$k]", $schema['fields'][$k], $content[$k] ?? '', "f-$k"); ?></div></details>
  <?php endif ?>
  <div class="savebar">
    <button class="btn btn--ghost" type="submit" name="do" value="save">Speichern</button>
    <button class="btn" type="submit" name="do" value="publish">Speichern & veröffentlichen</button>
    <span class="hint">Strg/⌘ + S speichert</span>
  </div>
</form>
<form method="post" class="reset" data-confirm="Alle Änderungen an „<?= e($schema['title']) ?>“ verwerfen und den Startinhalt wiederherstellen?"><?= Csrf::field() ?><input type="hidden" name="do" value="reset"><button class="linkbtn" type="submit">Auf Startinhalt zurücksetzen</button></form>
