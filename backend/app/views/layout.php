<?php
$me = Auth::user();
[$scope, $params] = Perm::ticketScope($me);
$newCount = (int)Db::value("SELECT COUNT(*) FROM tickets t WHERE $scope AND t.unread = 1 AND t.status IN ('new','open','meeting','offer')", $params);
$flash = flash();
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Werkbank') ?> · ROOTELIO Werkbank</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
<script src="<?= asset('assets/admin.js') ?>" defer></script>
</head>
<body>
<div class="topbar"><b>ROOTELIO Werkbank</b><button type="button" data-nav-toggle aria-label="Menü">Menü</button></div>
<div class="app">
  <aside class="side">
    <a class="side__brand" href="/"><img src="/favicon.svg" alt=""><b>ROOTELIO<span>Werkbank</span></b></a>
    <nav aria-label="Hauptnavigation">
      <ul class="nav">
        <?= nav_link('/', 'Übersicht') ?>
        <?= nav_link('/tickets', 'Tickets', $newCount) ?>
        <?= nav_link('/projekte', 'Projekte') ?>
        <?php if (Perm::can($me, 'customers.view')): ?><?= nav_link('/kunden', 'Kunden') ?><?php endif ?>
        <?php if (Perm::can($me, 'mail_other.view')): ?><?= nav_link('/sonstiges', 'Sonstige Mails') ?><?php endif ?>
      </ul>
      <?php if (Perm::can($me, 'team.manage')): ?>
      <p class="nav__label">System</p>
      <ul class="nav">
        <?= nav_link('/team', 'Team & Rechte') ?>
        <?= nav_link('/postfaecher', 'Postfächer') ?>
        <?= nav_link('/einstellungen', 'Einstellungen') ?>
        <?= nav_link('/backups', 'Backups') ?>
        <?= nav_link('/protokoll', 'Protokoll') ?>
        <?= nav_link('/updates', 'Updates') ?>
      </ul>
      <?php endif ?>
    </nav>
    <div class="side__user">
      <div><?= e($me['name']) ?> <span class="role">· <?= e(Perm::ROLES[$me['role']] ?? '') ?></span></div>
      <p><a href="/konto">Mein Konto</a>
        <form method="post" action="/logout"><?= Csrf::field() ?><button type="submit">Abmelden</button></form></p>
    </div>
  </aside>
  <main class="main" id="inhalt">
    <?php if ($flash): ?><div class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif ?>
    <?= $content ?>
  </main>
</div>
</body>
</html>
