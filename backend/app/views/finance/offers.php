<div class="head"><div><h1>Angebote</h1><p class="sub">Neue Angebote entstehen im Projekt. Offen (versendet): <b><?= e(Docs::money($openSum)) ?></b></p></div></div>
<div class="card table-wrap">
<?php if (!$rows): ?><p class="empty">Noch keine Angebote. Öffne ein Projekt und klicke dort unter „Finanzen“ auf „Angebot erstellen“.</p><?php else: ?>
<table class="table"><thead><tr><th>Angebot</th><th>Kunde</th><th>Status</th><th class="num">Betrag</th><th>Gültig bis</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?>
  <tr><td><span class="muted"><?= e($o['ref']) ?></span><br><a class="rowlink" href="/angebote/<?= (int)$o['id'] ?>"><?= e($o['title'] ?: 'Angebot') ?></a></td>
    <td><?= e($o['c_company'] ?: ($o['c_name'] ?: '–')) ?><?= $o['project_title'] ? '<br><span class="muted">' . e($o['project_title']) . '</span>' : '' ?></td>
    <td><?= offer_badge($o['status']) ?></td>
    <td class="num"><?= e(Docs::money((float)$o['gross_total'])) ?></td>
    <td class="muted"><?= e(format_date($o['valid_until'])) ?></td></tr>
<?php endforeach ?></tbody></table><?php endif ?>
</div>
