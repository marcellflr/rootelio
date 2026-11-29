<?php if (!$o): ?>
  <section class="card card__body"><h1 class="pub__h1">Angebot nicht gefunden</h1><p class="muted">Der Link ist ungültig oder das Angebot wurde zurückgezogen. Melde dich gern direkt per Mail.</p></section>
<?php return; endif;
$c = $o['customer_id'] ? Db::one('SELECT name FROM customers WHERE id = ?', [$o['customer_id']]) : null; ?>
<section class="card pub__doc">
  <div class="card__body">
    <p class="ref">Angebot <?= e($o['ref']) ?> · <?= e(format_date($o['sent_at'])) ?></p>
    <h1 class="pub__h1"><?= e($o['title']) ?></h1>
    <?php if ($o['recipient']): ?><p class="muted">für <?= e(implode(', ', array_slice($o['recipient'], 0, 2))) ?></p><?php endif ?>
    <?php if (trim((string)$o['intro']) !== ''): ?><p class="gap-t"><?= text_html($o['intro']) ?></p><?php endif ?>
  </div>
  <div class="table-wrap"><table class="table pub__items"><thead><tr><th>Leistung</th><th class="num">Menge</th><th class="num">Einzelpreis</th><th class="num">Gesamt</th></tr></thead><tbody>
    <?php foreach ($o['items'] as $it): ?><tr><td><b><?= e($it['title']) ?></b><span class="pub__m"><?= e(Docs::qty((float)$it['qty']) . ' ' . $it['unit'] . ' × ' . Docs::money((float)$it['price'])) ?></span><?= trim((string)$it['text']) !== '' ? '<br><span class="muted">' . text_html($it['text']) . '</span>' : '' ?></td>
      <td class="num"><?= e(Docs::qty((float)$it['qty']) . ' ' . $it['unit']) ?></td><td class="num"><?= e(Docs::money((float)$it['price'])) ?></td><td class="num"><?= e(Docs::money(Docs::lineCents($it) / 100)) ?></td></tr><?php endforeach ?>
  </tbody></table></div>
  <div class="card__body"><?php partial('finance/_totals', ['doc' => $o, 'public' => true]) ?>
    <?php if (trim((string)$o['terms']) !== ''): ?><p class="gap-t muted"><?= text_html($o['terms']) ?></p><?php endif ?>
    <p class="gap-t"><a href="?pdf=1">Als PDF herunterladen</a></p>
  </div>
</section>

<?php if ($error): ?><div class="flash flash--error" role="alert"><?= e($error) ?></div><?php endif ?>

<?php if ($o['status'] === 'accepted'): ?>
  <section class="card card__body pub__done"><h2>Danke, das Angebot ist angenommen ✓</h2>
    <p>Angenommen am <?= e(format_date($o['accepted_at'], 'd.m.Y \u\m H:i')) ?> Uhr von <?= e($o['accepted_name']) ?>. Ich melde mich in Kürze mit den nächsten Schritten.</p></section>
<?php elseif ($o['status'] === 'declined'): ?>
  <section class="card card__body"><h2>Angebot abgelehnt</h2><p class="muted">Schade – danke für deine Rückmeldung. Wenn sich etwas ändert, melde dich jederzeit.</p></section>
<?php elseif ($o['status'] === 'expired'): ?>
  <section class="card card__body"><h2>Angebot abgelaufen</h2><p class="muted">Das Angebot galt bis <?= e(format_date($o['valid_until'])) ?>. Schreib mir kurz an <?= e($co['company_email']) ?>, dann schicke ich dir eine aktuelle Fassung.</p></section>
<?php else: ?>
  <section class="card"><h2>Angebot annehmen</h2>
    <form method="post" class="card__body stack-form"><?= Csrf::field() ?><input type="hidden" name="do" value="accept">
      <div class="field"><label for="p-name">Dein vollständiger Name</label><input id="p-name" name="name" type="text" autocomplete="name" required value="<?= e($c['name'] ?? '') ?>"></div>
      <label class="check"><input type="checkbox" name="agree" value="1" required> Ich nehme das Angebot <?= e($o['ref']) ?> über <?= e(Docs::money((float)$o['gross_total'])) ?> verbindlich an.</label>
      <button class="btn" type="submit">Verbindlich annehmen</button>
      <p class="hint">Gültig bis <?= e(format_date($o['valid_until'])) ?>. Gespeichert werden Name, Zeitpunkt und ein anonymisierter Hinweis auf dein Netzwerk – als Nachweis der Annahme.</p>
    </form>
  </section>
  <details class="more pub__decline"><summary>Nicht das Richtige? Angebot ablehnen</summary>
    <form method="post" class="card card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="decline">
      <label for="p-reason">Magst du kurz sagen, warum? <span class="muted">(optional, hilft mir sehr)</span></label><textarea id="p-reason" name="reason" rows="3"></textarea>
      <button class="btn btn--ghost btn--sm gap-t" type="submit">Ablehnen</button></form></details>
<?php endif ?>
<p class="pub__foot muted"><?= e(implode(' · ', array_filter([$co['company_name'], $co['company_owner'], $co['company_street'], $co['company_city'], $co['company_email']]))) ?></p>
