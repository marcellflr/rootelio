<li>
  <a href="/tickets/<?= (int)$t['id'] ?>"><span class="t"><?= (int)$t['unread'] ? '● ' : '' ?><?= e($t['name'] ?: $t['email'] ?: 'Unbekannt') ?></span></a>
  <?= status_badge($t['status']) ?>
  <div class="m"><?= e($t['ref']) ?> · <?= e(mb_strimwidth($t['subject'], 0, 70, '…')) ?> · <?= e(ago($t['last_activity_at'])) ?><?= !empty($showSnooze) && $t['snooze_until'] ? ' · Wiedervorlage ' . e(format_date($t['snooze_until'])) : '' ?></div>
</li>
