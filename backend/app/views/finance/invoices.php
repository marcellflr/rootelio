<?php $tabs = ['' => 'Alle', 'offen' => 'Offen', 'overdue' => 'Überfällig', 'draft' => 'Entwürfe', 'paid' => 'Bezahlt']; ?>
<div class="head"><div><h1>Rechnungen</h1><p class="sub">Neue Rechnungen entstehen im Projekt, aus einem Vertrag oder aus einem angenommenen Angebot.</p></div>
  <div class="toolbar">
    <form method="get" action="/rechnungen/export" class="inline"><label for="m" class="sr-only">Monat</label><input id="m" type="month" name="monat" value="<?= e(date('Y-m', strtotime('first day of last month'))) ?>"><button class="btn btn--ghost" type="submit">Export für Steuerberater</button></form>
    <a class="btn btn--ghost" href="/finanzen/einstellungen">Firmendaten</a>
  </div></div>

<div class="kpis">
  <div class="kpi"><span>Offen</span><b><?= e(Docs::money($sum['open'])) ?></b></div>
  <div class="kpi<?= $sum['overdue'] > 0 ? ' kpi--warn' : '' ?>"><span>davon überfällig</span><b><?= e(Docs::money($sum['overdue'])) ?></b></div>
  <div class="kpi"><span>Umsatz <?= date('Y') ?> (netto, festgeschrieben)</span><b><?= e(Docs::money($sum['year'])) ?></b></div>
</div>

<nav class="tabs" aria-label="Filter"><?php foreach ($tabs as $k => $l): ?><a href="/rechnungen<?= $k !== '' ? '?status=' . $k : '' ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach ?></nav>
<div class="card table-wrap">
<?php if (!$rows): ?><p class="empty">Keine Rechnungen<?= $filter !== '' ? ' in dieser Ansicht' : '' ?>.</p><?php else: ?>
<table class="table"><thead><tr><th>Rechnung</th><th>Kunde</th><th>Status</th><th class="num">Betrag</th><th class="num">Offen</th><th>Fällig</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><span class="muted"><?= e($r['number'] ?: 'Entwurf') ?> · <?= e(Invoices::TYPES[$r['type']]) ?></span><br><a class="rowlink" href="/rechnungen/<?= (int)$r['id'] ?>"><?= e($r['title'] ?: 'Rechnung') ?></a></td>
    <td><?= e($r['c_company'] ?: ($r['c_name'] ?: '–')) ?></td>
    <td><?= invoice_badge($r['state']) ?></td>
    <td class="num"><?= e(Docs::money((float)$r['amount_due'])) ?></td>
    <td class="num"><?= in_array($r['state'], ['open', 'partial', 'overdue'], true) ? e(Docs::money($r['open'])) : '<span class="muted">–</span>' ?></td>
    <td class="muted"><?= e(format_date($r['due_date'])) ?></td></tr>
<?php endforeach ?></tbody></table><?php endif ?>
</div>
