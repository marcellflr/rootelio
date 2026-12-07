<?php
$me = Auth::user();
[$scope, $params] = Perm::ticketScope($me);
$newCount = (int)Db::value("SELECT COUNT(*) FROM tickets t WHERE $scope AND t.unread = 1 AND t.status IN ('new','open','meeting','offer')", $params);
$flash = flash();
$timer = Perm::can($me, 'time.track') ? TimeEntries::running((int)$me['id']) : null;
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
<script src="<?= asset('assets/early.js') ?>"></script>
<div class="topbar"><b>Werkbank</b><button type="button" data-nav-toggle aria-label="Menü öffnen">Menü</button></div>
<div class="app">
  <aside class="side">
    <a class="side__brand" href="/"><img src="/favicon.svg" alt=""><b>ROOTELIO<span>Werkbank</span></b></a>
    <nav aria-label="Hauptnavigation">
      <ul class="nav">
        <?= nav_item('/', 'Übersicht', 'home') ?>
        <?= nav_item('/tickets', 'Tickets', 'tray', $newCount) ?>
        <?php if (Perm::can($me, 'bookings.manage')): ?><?= nav_item('/termine', 'Termine', 'calendar') ?><?php endif ?>
        <?= nav_item('/projekte', 'Projekte', 'folder') ?>
        <?php if (Perm::can($me, 'contracts.manage')): ?><?= nav_item('/vertraege', 'Verträge', 'doc') ?><?php endif ?>
        <?php if (Perm::can($me, 'customers.view')): ?><?= nav_item('/kunden', 'Kunden', 'person') ?><?php endif ?>
        <?php if (Perm::can($me, 'leads.manage')): ?><?= nav_item('/akquise', 'Akquise', 'target', count(Leads::due()) ?: null, 'fällig') ?><?php endif ?>
        <?php if (Perm::can($me, 'care.manage')): $careAtt = Care::attention(); ?><?= nav_item('/betreuung', 'Betreuung', 'pulse', (count($careAtt['alerts']) + $careAtt['drafts']) ?: null, 'offen') ?><?php endif ?>
        <?php if (Perm::can($me, 'mail_other.view')): ?><?= nav_item('/sonstiges', 'Sonstige Mails', 'envelope') ?><?php endif ?>
      </ul>
      <?php if (Perm::can($me, 'offers.manage') || Perm::can($me, 'time.track')): ?>
      <p class="nav__label">Finanzen</p>
      <ul class="nav">
        <?php if (Perm::can($me, 'offers.manage')): ?><?= nav_item('/angebote', 'Angebote', 'tag') ?><?php endif ?>
        <?php if (Perm::can($me, 'invoices.manage')): ?><?= nav_item('/rechnungen', 'Rechnungen', 'receipt') ?><?php endif ?>
        <?= nav_item('/zeiten', 'Zeiten', 'timer') ?>
        <?php if (Perm::can($me, 'finance.settings')): ?><?= nav_item('/finanzen/einstellungen', 'Firmendaten', 'building') ?><?php endif ?>
      </ul>
      <?php endif ?>
      <?php if (Perm::can($me, 'website.manage')): ?>
      <p class="nav__label">Website</p>
      <ul class="nav">
        <?= nav_item('/website', 'Seiten & Texte', 'globe') ?>
        <?= nav_item('/website/medien', 'Bilder', 'photo') ?>
      </ul>
      <?php endif ?>
      <?php if (Perm::can($me, 'team.manage')): ?>
      <p class="nav__label">System</p>
      <ul class="nav">
        <?= nav_item('/team', 'Team & Rechte', 'team') ?>
        <?= nav_item('/postfaecher', 'Postfächer', 'mailbox') ?>
        <?= nav_item('/einstellungen', 'Einstellungen', 'gear') ?>
        <?= nav_item('/gespraeche/leitfaden', 'Gesprächsleitfaden', 'chat') ?>
        <?= nav_item('/backups', 'Backups', 'archive') ?>
        <?= nav_item('/protokoll', 'Protokoll', 'clock') ?>
        <?= nav_item('/updates', 'Updates', 'arrow') ?>
      </ul>
      <?php endif ?>
    </nav>
    <?php if ($timer): ?>
    <form method="post" action="/zeiten/uhr" class="side__timer"><?= Csrf::field() ?><input type="hidden" name="do" value="stop">
      <a href="/projekte/<?= (int)$timer['project_id'] ?>#zeiten"><span class="side__dot" aria-hidden="true"></span><b data-since="<?= e(date('c', strtotime($timer['started_at']))) ?>"><?= e(format_date($timer['started_at'], 'H:i')) ?></b> <?= e($timer['project_ref']) ?></a>
      <button class="linkbtn" type="submit">Stopp</button></form>
    <?php endif ?>
    <div class="side__user">
      <div><?= e($me['name']) ?> <span class="role">· <?= e(Perm::ROLES[$me['role']] ?? '') ?></span></div>
      <p><a href="/konto">Mein Konto</a>
        <form method="post" action="/logout"><?= Csrf::field() ?><button type="submit">Abmelden</button></form></p>
    </div>
  </aside>
  <main class="main" id="inhalt">
    <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-label="Seitenleiste aus- oder einblenden" title="Seitenleiste (⌃⌘S)"><?= icon('sidebar') ?></button>
    <?php if ($flash): ?><div class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif ?>
    <?= $content ?>
  </main>
</div>
</body>
</html>
