<div class="head"><div><h1>Verträge</h1><p class="sub">Neue Verträge entstehen im jeweiligen Projekt.</p></div>
  <?php if (Perm::can($u, 'clauses.manage')): ?><a class="btn btn--ghost" href="/vertraege/bausteine">Bausteine bearbeiten</a><?php endif ?></div>
<div class="card table-wrap">
<?php if (!$rows): ?><p class="empty">Noch keine Verträge. Öffne ein Projekt und klicke dort auf „Vertrag erstellen“.</p><?php else: ?>
<table class="table"><thead><tr><th>Vertrag</th><th>Projekt</th><th>Art</th><th>Status</th><th>Geändert</th></tr></thead><tbody>
<?php foreach ($rows as $r): $d = json_decode((string)$r['data'], true) ?: []; ?>
  <tr><td><span class="muted"><?= e($r['ref']) ?></span><br><a class="rowlink" href="/vertraege/<?= (int)$r['id'] ?>"><?= e($d['title'] ?? 'Vertrag') ?></a></td>
    <td><a href="/projekte/<?= (int)$r['project_id'] ?>"><?= e($r['project_title']) ?></a></td>
    <td><?= e(ContractDefaults::TYPES[$r['type']]['label'] ?? $r['type']) ?></td>
    <td><span class="badge b-<?= $r['status'] === 'signed' ? 'won' : ($r['status'] === 'final' ? 'offer' : ($r['status'] === 'cancelled' ? 'lost' : 'open')) ?>"><?= e(Contracts::STATUSES[$r['status']]) ?></span></td>
    <td class="muted"><?= e(ago($r['updated_at'])) ?></td></tr>
<?php endforeach ?></tbody></table><?php endif ?>
</div>
