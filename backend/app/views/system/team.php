<div class="head"><div><h1>Team & Rechte</h1><p class="sub">Wer darf was sehen. Rollen lassen sich jederzeit ändern.</p></div><a class="btn" href="/team/neu">Zugang anlegen</a></div>
<div class="grid2">
  <div class="card table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>Rolle</th><th>Postfächer</th><th>2FA</th><th>Letzte Anmeldung</th></tr></thead>
      <tbody><?php foreach ($users as $x): ?>
        <tr class="<?= $x['active'] ? '' : 'muted' ?>">
          <td><a class="rowlink" href="/team/<?= (int)$x['id'] ?>"><?= e($x['name']) ?></a><div class="muted"><?= e($x['email']) ?><?= $x['active'] ? '' : ' · deaktiviert' ?></div></td>
          <td><?= e(Perm::ROLES[$x['role']] ?? $x['role']) ?></td>
          <td><?php $b = Perm::mailboxes($x); echo $b ? implode(' ', array_map('account_badge', $b)) : '<span class="muted">keine</span>'; ?></td>
          <td><?= $x['totp_enabled'] ? '✓' : '<span class="muted">noch nicht</span>' ?></td>
          <td class="muted"><?= $x['last_login_at'] ? e(ago($x['last_login_at'])) : 'nie' ?></td>
        </tr>
      <?php endforeach ?></tbody>
    </table>
  </div>
  <aside class="card"><h2>Die Rollen</h2><div class="card__body">
    <?php foreach (Perm::ROLES as $k => $l): ?><p><b><?= e($l) ?>:</b> <?= e(Perm::ROLE_HINTS[$k]) ?></p><?php endforeach ?>
    <p class="hint">Für einen Unterstützer reicht meist „Unterstützung“ ohne Postfach: Er sieht nur, was du ihm zuweist.</p>
  </div></aside>
</div>
