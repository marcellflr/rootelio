<div class="head"><div><h1>Sonstige Mails</h1>
  <p class="sub">Newsletter, Systemmails, Abwesenheitsnotizen und interne Mails. Sie bleiben im Postfach – hier nur zur Kontrolle. Ist doch eine Anfrage dabei: „Zum Ticket machen“.</p></div></div>
<div class="card table-wrap">
<?php if (!$rows): ?><p class="empty">Nichts einsortiert.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Von</th><th>Betreff</th><th>Grund</th><th>Postfach</th><th>Eingang</th><th></th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['from_name'] ?: $r['from_email']) ?><div class="muted"><?= e($r['from_email']) ?></div></td>
      <td><?= e(mb_strimwidth($r['subject'], 0, 90, '…')) ?></td>
      <td><span class="badge"><?= e($r['reason']) ?></span></td>
      <td><?= account_badge($r['account']) ?></td>
      <td class="muted"><?= e(ago($r['received_at'])) ?></td>
      <td class="inline">
        <form method="post" action="/sonstiges/<?= (int)$r['id'] ?>"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" type="submit">Zum Ticket machen</button></form>
        <?php if (Perm::can($u, 'settings.manage') && $r['reason'] !== 'ignoriert'): ?>
        <form method="post" action="/sonstiges/<?= (int)$r['id'] ?>"><?= Csrf::field() ?><input type="hidden" name="do" value="ignore_sender"><button class="linkbtn" type="submit" title="Absender immer hier einsortieren">Absender ignorieren</button></form>
        <?php endif ?>
      </td>
    </tr>
  <?php endforeach ?></tbody>
</table>
<?php endif ?>
</div>
