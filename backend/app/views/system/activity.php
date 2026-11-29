<div class="head"><div><h1>Protokoll</h1><p class="sub">Die letzten 300 Änderungen.</p></div></div>
<div class="card table-wrap">
<table class="table"><thead><tr><th>Zeit</th><th>Wer</th><th>Was</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td class="muted"><?= e(format_date($r['created_at'], 'd.m.Y H:i')) ?></td><td><?= e($r['user_name'] ?? 'System') ?></td>
    <td><?= e(Activity::LABELS[$r['action']] ?? $r['action']) ?></td>
    <td><?php if ($r['entity'] === 'ticket' && $r['entity_id']): ?><a href="/tickets/<?= (int)$r['entity_id'] ?>"><?= e($r['details']) ?></a><?php elseif ($r['entity'] === 'project' && $r['entity_id']): ?><a href="/projekte/<?= (int)$r['entity_id'] ?>"><?= e($r['details']) ?></a><?php else: ?><?= e($r['details']) ?><?php endif ?></td></tr>
<?php endforeach ?>
</tbody></table>
</div>
