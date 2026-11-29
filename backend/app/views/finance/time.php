<?php $sum = array_sum(array_column($rows, 'minutes')); $free = array_sum(array_map(fn($r) => $r['free'] ? $r['minutes'] : 0, $rows)); ?>
<div class="head"><div><h1>Zeiten</h1><p class="sub"><?= Perm::can($u, 'time.all') ? 'Alle Personen' : 'Deine Zeiten' ?> · <?= e(format_date($from)) ?> – <?= e(format_date($to)) ?></p></div>
  <form method="get" class="inline"><label for="von" class="sr-only">Von</label><input id="von" type="date" name="von" value="<?= e($from) ?>"><label for="bis" class="sr-only">Bis</label><input id="bis" type="date" name="bis" value="<?= e($to) ?>">
    <button class="btn btn--ghost" type="submit">Anzeigen</button><a class="btn btn--ghost" href="/zeiten?von=<?= e($from) ?>&amp;bis=<?= e($to) ?>&amp;csv=1">CSV</a></form></div>

<div class="kpis">
  <div class="kpi"><span>Gesamt</span><b><?= e(TimeEntries::hours($sum)) ?></b></div>
  <div class="kpi"><span>davon kostenlos (Erstgespräch, Mini-Demo …)</span><b><?= e(TimeEntries::hours($free)) ?></b></div>
  <div class="kpi"><span>abrechenbar</span><b><?= e(TimeEntries::hours($sum - $free)) ?></b></div>
</div>

<section class="card gap-b"><h2>Uhr</h2><div class="card__body">
  <?php if ($running): ?>
    <form method="post" action="/zeiten/uhr" class="inline"><?= Csrf::field() ?><input type="hidden" name="do" value="stop">
      <span>Läuft seit <b data-since="<?= e(date('c', strtotime($running['started_at']))) ?>"><?= e(format_date($running['started_at'], 'H:i')) ?> Uhr</b> · <a href="/projekte/<?= (int)$running['project_id'] ?>#zeiten"><?= e($running['project_ref'] . ' ' . $running['project_title']) ?></a><?= $running['note'] ? ' · ' . e($running['note']) : '' ?></span>
      <button class="btn" type="submit">Stoppen</button></form>
  <?php elseif ($projects): ?>
    <form method="post" action="/zeiten/uhr" class="inline"><?= Csrf::field() ?>
      <select name="project_id" aria-label="Projekt"><?php foreach ($projects as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['ref'] . ' · ' . $p['title']) ?></option><?php endforeach ?></select>
      <input name="note" type="text" placeholder="Woran arbeitest du?" aria-label="Notiz">
      <label class="check"><input type="checkbox" name="free" value="1"> kostenlos</label>
      <button class="btn" type="submit">Starten</button></form>
  <?php else: ?><p class="muted">Noch kein aktives Projekt.</p><?php endif ?>
</div></section>

<div class="card table-wrap">
<?php if (!$rows): ?><p class="empty">Keine Zeiten im gewählten Zeitraum.</p><?php else: ?>
<table class="table"><thead><tr><th>Datum</th><th>Projekt</th><?php if (Perm::can($u, 'time.all')): ?><th>Person</th><?php endif ?><th>Notiz</th><th class="num">Dauer</th><th>Art</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td class="muted"><?= e(format_date($r['started_at'])) ?></td>
    <td><a href="/projekte/<?= (int)$r['project_id'] ?>#zeiten"><?= e($r['project_ref']) ?></a> <span class="muted"><?= e($r['project_title']) ?></span></td>
    <?php if (Perm::can($u, 'time.all')): ?><td><?= e($r['user_name']) ?></td><?php endif ?>
    <td><?= e($r['note']) ?></td>
    <td class="num"><?= $r['ended_at'] ? e(TimeEntries::hours((int)$r['minutes'])) : '<span class="badge b-offer">läuft</span>' ?></td>
    <td><?= $r['free'] ? '<span class="badge">kostenlos</span>' : ($r['invoice_id'] ? '<span class="badge b-won">abgerechnet</span>' : '<span class="muted">offen</span>') ?></td></tr>
<?php endforeach ?></tbody></table><?php endif ?>
</div>
