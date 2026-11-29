<div class="head">
  <div><h1>Tickets</h1><p class="sub">Alles, was per Formular, an <?= e(implode(' und ', array_map(fn($a) => $a['label'], $accounts)) ?: 'die Postfächer') ?> oder telefonisch reinkommt.</p></div>
  <?php if (Perm::can($u, 'tickets.create')): ?><a class="btn" href="/tickets/neu">Anruf / Ticket erfassen</a><?php endif ?>
</div>

<nav class="tabs" aria-label="Ansichten">
  <?php foreach (['offen' => 'Offen', 'unbeantwortet' => 'Unbeantwortet', 'mir' => 'Mir zugewiesen', 'wiedervorlage' => 'Wiedervorlage', 'abgeschlossen' => 'Abgeschlossen', 'alle' => 'Alle'] as $k => $l): ?>
    <a href="?ansicht=<?= $k ?>"<?= $view === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a>
  <?php endforeach ?>
</nav>

<form class="filters" method="get">
  <input type="hidden" name="ansicht" value="<?= e($view) ?>">
  <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Suche: Name, Firma, RT-…, Betreff" aria-label="Suche">
  <?php if (count($accounts) > 1): ?>
  <select name="postfach" data-autosubmit aria-label="Postfach">
    <option value="">Alle Postfächer</option>
    <?php foreach ($accounts as $k => $a): ?><option value="<?= e($k) ?>"<?= get('postfach') === $k ? ' selected' : '' ?>><?= e($a['label']) ?></option><?php endforeach ?>
  </select>
  <?php endif ?>
  <select name="status" data-autosubmit aria-label="Status">
    <option value="">Jeder Status</option>
    <?php foreach (TICKET_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= get('status') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?>
  </select>
  <button class="btn btn--ghost btn--sm" type="submit">Filtern</button>
</form>

<div class="card table-wrap">
<?php if (!$tickets): ?><p class="empty">Keine Tickets in dieser Ansicht.</p><?php else: ?>
<table class="table">
  <thead><tr><th>Von</th><th>Betreff</th><th>Status</th><th>Postfach</th><th>Zuständig</th><th>Aktivität</th></tr></thead>
  <tbody>
  <?php foreach ($tickets as $t): ?>
    <tr class="<?= (int)$t['unread'] ? 'unread' : '' ?>">
      <td><a class="rowlink" href="/tickets/<?= (int)$t['id'] ?>"><?= e($t['name'] ?: $t['email'] ?: 'Unbekannt') ?></a>
        <?php if ($t['company']): ?><div class="muted"><?= e($t['company']) ?></div><?php endif ?></td>
      <td><span class="ref"><?= e($t['ref']) ?></span><br><?= e(mb_strimwidth($t['subject'], 0, 80, '…')) ?>
        <?php if ($t['snooze_until'] && $t['snooze_until'] > date('Y-m-d')): ?><div class="muted">Wiedervorlage <?= e(format_date($t['snooze_until'])) ?></div><?php endif ?></td>
      <td><?= status_badge($t['status']) ?></td>
      <td><?= account_badge($t['account']) ?><div class="muted"><?= e(TICKET_SOURCES[$t['source']] ?? '') ?></div></td>
      <td><?= $t['assignee_name'] ? e($t['assignee_name']) : '<span class="muted">–</span>' ?></td>
      <td class="muted"><?= e(ago($t['last_activity_at'])) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
</div>
