<div class="head">
  <div><h1>Projekte</h1><p class="sub">Verstehen → Durchdenken → Entwickeln → Betreuung</p></div>
  <?php if (Perm::can($u, 'projects.create')): ?><a class="btn" href="/projekte/neu">Neues Projekt</a><?php endif ?>
</div>
<nav class="tabs" aria-label="Phasen">
  <a href="/projekte"<?= $phase === '' ? ' aria-current="page"' : '' ?>>Aktiv</a>
  <?php foreach (PROJECT_PHASES as $k => $l): ?><a href="?phase=<?= $k ?>"<?= $phase === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach ?>
</nav>
<form class="filters" method="get"><?php if ($phase): ?><input type="hidden" name="phase" value="<?= e($phase) ?>"><?php endif ?>
  <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Suche: Titel, Kunde, P-…" aria-label="Suche"><button class="btn btn--ghost btn--sm" type="submit">Suchen</button></form>
<div class="card table-wrap">
<?php if (!$projects): ?><p class="empty">Keine Projekte in dieser Ansicht.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Projekt</th><th>Kunde</th><th>Phase</th><th>Verantwortlich</th><th>Aufgaben</th><th>Geändert</th></tr></thead>
  <tbody><?php foreach ($projects as $p): ?>
    <tr>
      <td><span class="ref"><?= e($p['ref']) ?></span><br><a class="rowlink" href="/projekte/<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td>
      <td><?= e($p['c_company'] ?: $p['c_name'] ?: '–') ?></td>
      <td><?= phase_badge($p['phase']) ?></td>
      <td><?= e($p['owner_name'] ?: '–') ?></td>
      <td><?= (int)$p['open_tasks'] ? (int)$p['open_tasks'] . ' offen' : '<span class="muted">–</span>' ?></td>
      <td class="muted"><?= e(ago($p['updated_at'])) ?></td>
    </tr>
  <?php endforeach ?></tbody>
</table>
<?php endif ?>
</div>
