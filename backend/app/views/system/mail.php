<div class="head"><div><h1>Postfächer</h1><p class="sub">Zugangsdaten stehen in <code>app/config.php</code> (nicht in der Datenbank).</p></div>
  <form method="post"><?= Csrf::field() ?><button class="btn" type="submit">Jetzt abgleichen</button></form></div>
<?php if ($result !== null): ?>
  <div class="flash"><b>Abgleich:</b> <?php foreach ($result as $k => $r): ?><?= e(MailAccounts::label($k)) ?>: <?= e(is_array($r) ? "{$r['neu']} neu, {$r['angehaengt']} zugeordnet, {$r['sonstiges']} sonstige, {$r['gesendet']} aus Gesendet" : $r) ?> &nbsp; <?php endforeach ?></div>
<?php endif ?>
<div class="grid-cards">
<?php foreach ($accounts as $k => $a): ?>
  <section class="card"><h2><?= e($a['address']) ?> <small><?= !empty($a['system']) ? 'System · ' : '' ?><?= !empty($a['intake']) ? 'Formular' : '' ?></small></h2>
    <div class="card__body">
      <dl class="dl">
        <dt>Status</dt><dd><?= !$a['configured'] ? '<span class="error">nicht eingerichtet</span>' : ($a['error'] ? '<span class="error">' . e($a['error']) . '</span>' : '✓ verbunden') ?></dd>
        <dt>Server</dt><dd><?= e($a['imap']['host'] ?? '–') ?></dd>
        <dt>Tickets</dt><dd><?= (int)$a['tickets'] ?></dd>
      </dl>
    </div></section>
<?php endforeach ?>
</div>
<p class="hint gap-t">Letzter Abgleich: <?= $lastSync ? e(ago(date('Y-m-d H:i:s', $lastSync))) : 'noch nie' ?> · Letzter Cronjob: <?= $cronLast ? e(ago($cronLast)) : '<b>noch nie – Cronjob im KAS einrichten</b>' ?></p>
