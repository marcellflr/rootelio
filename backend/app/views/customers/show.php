<?php $edit = Perm::can($u, 'customers.edit'); ?>
<div class="head"><div>
  <?php if ($c): ?><p class="ref"><?= e($c['ref']) ?> · seit <?= e(format_date($c['created_at'])) ?></p><?php endif ?>
  <h1><?= $c ? e(Customers::label($c)) : 'Neuer Kunde' ?></h1></div>
  <?php if ($c && Perm::can($u, 'projects.create')): ?><a class="btn btn--ghost" href="/projekte/neu?kunde=<?= (int)$c['id'] ?>">Projekt anlegen</a><?php endif ?>
</div>
<div class="grid2">
  <form method="post" class="card">
    <h2>Stammdaten</h2>
    <div class="card__body"><?= Csrf::field() ?>
      <fieldset <?= $edit ? '' : 'disabled' ?> class="stack">
        <div class="row"><div><label for="company">Firma</label><input id="company" name="company" type="text" value="<?= e($c['company'] ?? '') ?>"></div>
          <div><label for="name">Ansprechpartner</label><input id="name" name="name" type="text" value="<?= e($c['name'] ?? '') ?>"></div></div>
        <div class="row"><div><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= e($c['email'] ?? '') ?>"><p class="hint">Neue Tickets mit dieser Adresse werden automatisch zugeordnet.</p></div>
          <div><label for="phone">Telefon</label><input id="phone" name="phone" type="tel" value="<?= e($c['phone'] ?? '') ?>"></div></div>
        <div class="row"><div><label for="address">Anschrift</label><textarea id="address" name="address" rows="3"><?= e($c['address'] ?? '') ?></textarea></div>
          <div><label for="website">Website</label><input id="website" name="website" type="text" value="<?= e($c['website'] ?? '') ?>"></div></div>
        <div><label for="notes">Notizen</label><textarea id="notes" name="notes" rows="4"><?= e($c['notes'] ?? '') ?></textarea></div>
        <?php if ($edit): ?><div><button class="btn" type="submit">Speichern</button></div><?php endif ?>
      </fieldset>
    </div>
  </form>
  <?php if ($c): ?>
  <aside class="stack">
    <section class="card"><h2>Projekte <small><?= count($projects) ?></small></h2>
      <?php if (!$projects): ?><p class="empty">Noch keine.</p><?php else: ?><ul class="list"><?php foreach ($projects as $p): ?><li><a href="/projekte/<?= (int)$p['id'] ?>"><span class="t"><?= e($p['title']) ?></span></a><div class="m"><?= e($p['ref']) ?> · <?= e(PROJECT_PHASES[$p['phase']]) ?></div></li><?php endforeach ?></ul><?php endif ?></section>
    <section class="card"><h2>Tickets <small><?= count($tickets) ?></small></h2>
      <?php if (!$tickets): ?><p class="empty">Noch keine.</p><?php else: ?><ul class="list"><?php foreach ($tickets as $t): ?><li><a href="/tickets/<?= (int)$t['id'] ?>"><span class="t"><?= e($t['ref']) ?></span></a> <?= status_badge($t['status']) ?><div class="m"><?= e(mb_strimwidth($t['subject'], 0, 50, '…')) ?></div></li><?php endforeach ?></ul><?php endif ?></section>
    <?php if (Perm::can($u, 'delete')): ?>
      <form method="post" data-confirm="Kundenakte löschen? Tickets und Projekte bleiben erhalten."><?= Csrf::field() ?><input type="hidden" name="do" value="delete"><button class="btn btn--danger btn--sm" type="submit">Kundenakte löschen</button></form>
    <?php endif ?>
  </aside>
  <?php endif ?>
</div>
