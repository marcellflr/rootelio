<div class="head">
  <div><p class="ref"><?= e(date('d.m.Y')) ?></p><h1>Moin, <?= e(explode(' ', $u['name'])[0]) ?>.</h1></div>
  <div class="inline">
    <?php if (Perm::can($u, 'tickets.create')): ?><a class="btn btn--ghost" href="/tickets/neu">Anruf erfassen</a><?php endif ?>
    <?php if (Perm::can($u, 'projects.create')): ?><a class="btn btn--ghost" href="/projekte/neu">Neues Projekt</a><?php endif ?>
  </div>
</div>

<?php foreach ($mailErrors as $k => $err): ?>
  <div class="flash flash--warn"><b><?= e(MailAccounts::label($k)) ?>:</b> <?= e($err) ?> <a href="/postfaecher">Postfächer prüfen</a></div>
<?php endforeach ?>

<div class="grid-cards">
  <?php if ($appointments): ?>
  <section class="card">
    <h2>Nächste Termine <small><a href="/termine">alle</a></small></h2>
    <ul class="list"><?php foreach ($appointments as $b): ?>
      <li><a href="/tickets/<?= (int)$b['ticket_id'] ?>"><span class="t"><?= e(Bookings::label($b['starts_at'])) ?></span></a>
        <div class="m"><?= e($b['name']) ?><?= $b['company'] ? ' · ' . e($b['company']) : '' ?> · <?= e(Bookings::FORMS[$b['form']] ?? '') ?></div></li>
    <?php endforeach ?></ul>
  </section>
  <?php endif ?>
  <?php if ($leadDue): ?>
  <section class="card">
    <h2>Akquise: heute dran <small><a href="/akquise">Board</a></small></h2>
    <ul class="list"><?php foreach ($leadDue as $d): ?>
      <li><a href="/akquise/<?= (int)$d['lead']['id'] ?>"><span class="t"><?= e($d['lead']['company']) ?></span></a>
        <div class="m"><?= e($d['why']) ?></div></li>
    <?php endforeach ?></ul>
  </section>
  <?php endif ?>
  <section class="card">
    <h2>Mir zugewiesen <small><?= count($mine) ?></small></h2>
    <?php if (!$mine): ?><p class="empty">Nichts offen. Gönn dir einen Kaffee.</p><?php else: ?>
    <ul class="list"><?php foreach ($mine as $t) partial('tickets/_item', ['t' => $t]) ?></ul><?php endif ?>
  </section>

  <?php if ($u['role'] !== 'support'): ?>
  <section class="card">
    <h2>Neu & noch niemandem zugewiesen <small><?= count($unassigned) ?></small></h2>
    <?php if (!$unassigned): ?><p class="empty">Alles verteilt.</p><?php else: ?>
    <ul class="list"><?php foreach ($unassigned as $t) partial('tickets/_item', ['t' => $t]) ?></ul><?php endif ?>
  </section>
  <?php endif ?>

  <?php if ($due): ?>
  <section class="card">
    <h2>Wiedervorlage fällig <small><?= count($due) ?></small></h2>
    <ul class="list"><?php foreach ($due as $t) partial('tickets/_item', ['t' => $t, 'showSnooze' => true]) ?></ul>
  </section>
  <?php endif ?>

  <section class="card">
    <h2>Meine Aufgaben <small><?= count($tasks) ?></small></h2>
    <?php if (!$tasks): ?><p class="empty">Keine offenen Aufgaben.</p><?php else: ?>
    <ul class="list"><?php foreach ($tasks as $k): ?>
      <li><a href="/projekte/<?= (int)$k['project_id'] ?>#aufgaben"><span class="t"><?= e($k['title']) ?></span></a>
        <div class="m"><?= e($k['project_ref']) ?> · <?= e($k['project_title']) ?><?= $k['due_date'] ? ' · fällig ' . e(format_date($k['due_date'])) : '' ?></div></li>
    <?php endforeach ?></ul><?php endif ?>
  </section>

  <section class="card">
    <h2>Aktive Projekte <small><a href="/projekte">alle</a></small></h2>
    <?php if (!$projects): ?><p class="empty">Noch keine Projekte. Aus einem Ticket wird mit einem Klick eins.</p><?php else: ?>
    <ul class="list"><?php foreach ($projects as $p): ?>
      <li><a href="/projekte/<?= (int)$p['id'] ?>"><span class="t"><?= e($p['title']) ?></span></a>
        <div class="m"><?= e($p['ref']) ?> · <?= e(PROJECT_PHASES[$p['phase']]) ?><?= $p['open_tasks'] ? ' · ' . (int)$p['open_tasks'] . ' offene Aufgaben' : '' ?></div></li>
    <?php endforeach ?></ul><?php endif ?>
  </section>
</div>
