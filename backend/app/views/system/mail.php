<div class="head"><div><h1>Postfächer</h1><p class="sub">Hast du ein Postfach-Passwort im KAS geändert? Hier beim Postfach auf „Passwort ändern“ – die Werkbank prüft die Verbindung, bevor sie speichert.</p></div>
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
      <details class="more"<?= (!$a['configured'] || $a['error']) ? ' open' : '' ?>><summary>🔑 <?= $a['configured'] ? 'Passwort ändern' : 'Zugang einrichten' ?></summary>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="password"><input type="hidden" name="account" value="<?= e($k) ?>">
          <div class="field"><label>Mail-Server</label><input name="server" type="text" value="<?= e(($a['imap']['host'] ?? '') . ((int)($a['imap']['port'] ?? 993) !== 993 ? ':' . (int)$a['imap']['port'] : '')) ?>" placeholder="w01a2b3c.kasserver.com"></div>
          <div class="field"><label>Postfach-Passwort</label><input name="password" type="password" autocomplete="new-password" required></div>
          <details class="more"><summary>Anmeldung klappt trotz richtigem Passwort nicht?</summary>
            <div class="field"><label>Benutzername</label><input name="login" type="text" value="<?= e(($a['imap']['user'] ?? '') !== $a['address'] ? $a['imap']['user'] : '') ?>" placeholder="<?= e($a['address']) ?>">
              <p class="hint">Leer lassen = Mail-Adresse. Bei All-Inkl geht alternativ der Postfachname aus dem KAS (Muster: m0123456).</p></div></details>
          <div class="field"><button class="btn btn--sm" type="submit">Prüfen & speichern</button></div>
        </form></details>
    </div></section>
<?php endforeach ?>
</div>
<p class="hint gap-t">Letzter Abgleich: <?= $lastSync ? e(ago(date('Y-m-d H:i:s', $lastSync))) : 'noch nie' ?> · Letzter Cronjob: <?= $cronLast ? e(ago($cronLast)) : '<b>noch nie – Cronjob im KAS einrichten</b>' ?></p>
