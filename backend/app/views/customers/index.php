<div class="head"><div><h1>Kunden</h1><p class="sub">Kundenakten entstehen automatisch, sobald aus einem Ticket ein Projekt wird.</p></div>
  <?php if (Perm::can($u, 'customers.edit')): ?><a class="btn" href="/kunden/neu">Neuer Kunde</a><?php endif ?></div>
<form class="filters" method="get"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Suche: Name, Firma, E-Mail, K-…" aria-label="Suche"><button class="btn btn--ghost btn--sm" type="submit">Suchen</button></form>
<div class="card table-wrap">
<?php if (!$customers): ?><p class="empty">Noch keine Kunden.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Kunde</th><th>Kontakt</th><th>Projekte</th><th>Tickets</th></tr></thead>
  <tbody><?php foreach ($customers as $c): ?>
    <tr><td><span class="ref"><?= e($c['ref']) ?></span><br><a class="rowlink" href="/kunden/<?= (int)$c['id'] ?>"><?= e(Customers::label($c)) ?></a><?= $c['company'] && $c['name'] ? '<div class="muted">' . e($c['name']) . '</div>' : '' ?></td>
      <td><?= e($c['email']) ?><div class="muted"><?= e($c['phone']) ?></div></td>
      <td><?= (int)$c['projects'] ?></td><td><?= (int)$c['tickets'] ?></td></tr>
  <?php endforeach ?></tbody>
</table>
<?php endif ?>
</div>
