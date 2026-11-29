<?php $phaseKeys = array_keys(PROJECT_PHASES); $cur = array_search($p['phase'], $phaseKeys, true); $all = Perm::can($u, 'projects.all'); ?>
<div class="head">
  <div>
    <p class="ref"><?= e($p['ref']) ?><?= $customer ? ' · ' . e($customer['ref']) : '' ?> · seit <?= e(format_date($p['created_at'])) ?></p>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($customer): ?><p class="sub"><a href="<?= Perm::can($u, 'customers.view') ? '/kunden/' . (int)$customer['id'] : '#' ?>"><?= e(Customers::label($customer)) ?></a><?= $customer['email'] ? ' · ' . e($customer['email']) : '' ?></p><?php endif ?>
  </div>
</div>

<form method="post" class="phases" aria-label="Phase"><?= Csrf::field() ?><input type="hidden" name="do" value="phase">
  <?php foreach (PROJECT_PHASES as $k => $l): $i = array_search($k, $phaseKeys, true); ?>
    <button type="submit" name="phase" value="<?= $k ?>" aria-pressed="<?= $k === $p['phase'] ? 'true' : 'false' ?>" class="<?= $i < $cur ? 'past' : '' ?>"><?= e($l) ?></button>
  <?php endforeach ?>
</form>

<div class="grid2 gap-t">
  <div class="stack">
    <section class="card" id="notizen">
      <div class="card__head"><span>Projektwissen</span>
        <details class="more"><summary>+ Notiz</summary>
          <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="note_add">
            <div class="row"><div><label for="n_type">Art</label><select id="n_type" name="type"><?php foreach (NOTE_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'general' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
              <div><label for="n_title">Titel</label><input id="n_title" name="title" type="text"></div></div>
            <div><label for="n_body">Text</label><textarea id="n_body" name="body" rows="6" class="code" placeholder="„## Überschrift“ für Abschnitte"></textarea></div>
            <button class="btn btn--sm" type="submit">Speichern</button></form></details></div>
      <?php if (!$notes): ?><p class="empty">Noch keine Notizen.</p><?php endif ?>
      <?php foreach ($notes as $n): ?>
        <article class="note" id="notiz-<?= (int)$n['id'] ?>">
          <?php if ($editNote === (int)$n['id']): ?>
            <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="note_save"><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
              <div class="row"><div><label>Art</label><select name="type"><?php foreach (NOTE_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $k === $n['type'] ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select></div>
                <div><label>Titel</label><input name="title" type="text" value="<?= e($n['title']) ?>"></div></div>
              <textarea name="body" rows="16" class="code" aria-label="Text" autofocus><?= e($n['body']) ?></textarea>
              <div class="inline"><button class="btn btn--sm" type="submit">Speichern</button><a class="btn btn--ghost btn--sm" href="/projekte/<?= (int)$p['id'] ?>#notiz-<?= (int)$n['id'] ?>">Abbrechen</a></div></form>
          <?php else: ?>
            <div class="note__head"><h3><?= e($n['title']) ?><?php if ($n['title'] !== (NOTE_TYPES[$n['type']] ?? '')): ?> <span class="badge"><?= e(NOTE_TYPES[$n['type']] ?? '') ?></span><?php endif ?></h3>
              <span class="inline"><small class="muted"><?= e($n['user_name'] ?? '') ?> · <?= e(ago($n['updated_at'])) ?></small>
                <a class="linkbtn" href="?notiz=<?= (int)$n['id'] ?>#notiz-<?= (int)$n['id'] ?>">bearbeiten</a>
                <form method="post" data-confirm="Notiz „<?= e($n['title']) ?>“ löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="note_delete"><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>"><button class="linkbtn" type="submit">löschen</button></form></span></div>
            <div class="note__body"><?= note_html($n['body']) ?></div>
          <?php endif ?>
        </article>
      <?php endforeach ?>
    </section>

    <section class="card" id="aufgaben">
      <h2>Aufgaben <small><?= count(array_filter($tasks, fn($k) => !$k['done'])) ?> offen</small></h2>
      <ul class="tasks">
        <?php foreach ($tasks as $k): ?>
          <li class="<?= $k['done'] ? 'done' : '' ?>">
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="task_toggle"><input type="hidden" name="task_id" value="<?= (int)$k['id'] ?>"><button class="tick" type="submit" aria-label="<?= $k['done'] ? 'Als offen markieren' : 'Erledigt' ?>"><?= $k['done'] ? '✓' : '' ?></button></form>
            <span class="tt"><?= e($k['title']) ?><?php if ($k['assignee_name'] || $k['due_date']): ?><br><small class="muted"><?= e($k['assignee_name'] ?? '') ?><?= $k['due_date'] ? ' · bis ' . e(format_date($k['due_date'])) : '' ?></small><?php endif ?></span>
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="task_delete"><input type="hidden" name="task_id" value="<?= (int)$k['id'] ?>"><button class="linkbtn" type="submit" aria-label="Aufgabe löschen">×</button></form>
          </li>
        <?php endforeach ?>
      </ul>
      <form method="post" class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="task_add">
        <div class="inline"><input name="task" type="text" placeholder="Neue Aufgabe" aria-label="Neue Aufgabe" required>
          <select name="assignee_id" aria-label="Zuständig"><option value="">– wer? –</option><?php foreach ($users as $x): ?><option value="<?= (int)$x['id'] ?>"><?= e($x['name']) ?></option><?php endforeach ?></select>
          <input name="due_date" type="date" aria-label="Fällig am"><button class="btn btn--sm" type="submit">Hinzufügen</button></div></form>
    </section>

    <section class="card" id="dateien">
      <h2>Dateien <small><?= count($files) ?></small></h2>
      <div class="card__body">
        <?php foreach ($files as $f): ?>
          <div class="inline"><a class="file" href="/dateien/<?= (int)$f['id'] ?>">📎 <?= e($f['name']) ?></a><span class="muted"><?= e(Files::human((int)$f['size'])) ?> · <?= e(format_date($f['created_at'])) ?></span>
            <form method="post" data-confirm="Datei löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="file_delete"><input type="hidden" name="file_id" value="<?= (int)$f['id'] ?>"><button class="linkbtn" type="submit">löschen</button></form></div>
        <?php endforeach ?>
        <form method="post" enctype="multipart/form-data"><?= Csrf::field() ?><input type="hidden" name="do" value="upload">
          <input type="file" name="file" required aria-label="Datei"> <button class="btn btn--ghost btn--sm" type="submit">Hochladen</button><p class="hint">Max. 15 MB. Keine Passwörter hier ablegen – die gehören in den Passwort-Tresor.</p></form>
      </div>
    </section>
  </div>

  <aside class="stack">
    <form method="post" class="card">
      <h2>Eckdaten</h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="details">
        <div><label for="title">Titel</label><input id="title" name="title" type="text" value="<?= e($p['title']) ?>"></div>
        <div><label for="summary">Kurzbeschreibung</label><textarea id="summary" name="summary" rows="3"><?= e($p['summary']) ?></textarea></div>
        <?php if ($all): ?>
        <div><label for="owner_id">Verantwortlich</label><select id="owner_id" name="owner_id"><option value="">–</option><?php foreach ($users as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$p['owner_id'] === (int)$x['id'] ? ' selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach ?></select></div>
        <div><label for="customer_id">Kunde</label><select id="customer_id" name="customer_id"><option value="">–</option><?php foreach (Db::all('SELECT id, ref, name, company, email FROM customers ORDER BY company, name') as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$p['customer_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['ref'] . ' · ' . Customers::label($c)) ?></option><?php endforeach ?></select></div>
        <?php endif ?>
        <div class="row"><div><label for="start_date">Start</label><input id="start_date" name="start_date" type="date" value="<?= e((string)$p['start_date']) ?>"></div>
          <div><label for="due_date">Ziel</label><input id="due_date" name="due_date" type="date" value="<?= e((string)$p['due_date']) ?>"></div></div>
        <div><label for="live_url">Live-Adresse</label><input id="live_url" name="live_url" type="url" value="<?= e($p['live_url']) ?>" placeholder="https://"></div>
        <div><label for="repo_url">Repository</label><input id="repo_url" name="repo_url" type="url" value="<?= e($p['repo_url']) ?>" placeholder="https://github.com/…"></div>
        <div><label for="vault_ref">Zugangsdaten im Tresor</label><input id="vault_ref" name="vault_ref" type="text" value="<?= e($p['vault_ref']) ?>" placeholder="z. B. Bitwarden › Kunden › Müller"><p class="hint">Nur der Ort im Passwort-Tresor – nie das Passwort selbst.</p></div>
        <button class="btn btn--sm" type="submit">Speichern</button>
      </div>
    </form>

    <?php if ($all): ?>
    <form method="post" class="card">
      <h2>Mitglieder <small>für Rolle „Unterstützung“</small></h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="members">
        <?php foreach ($users as $x): if ($x['role'] === 'owner') continue; ?>
          <label class="check"><input type="checkbox" name="members[]" value="<?= (int)$x['id'] ?>"<?= in_array((int)$x['id'], $members, true) ? ' checked' : '' ?>> <?= e($x['name']) ?> <span class="muted">(<?= e(Perm::ROLES[$x['role']]) ?>)</span></label>
        <?php endforeach ?>
        <p class="hint">Mitglieder mit der Rolle „Unterstützung“ sehen nur Projekte, in denen sie eingetragen sind.</p>
        <button class="btn btn--ghost btn--sm" type="submit">Speichern</button>
      </div>
    </form>
    <?php endif ?>

    <?php if (Perm::can($u, 'contracts.manage')): ?>
    <section class="card" id="vertraege"><h2>Verträge</h2>
      <?php if ($contracts): ?><ul class="list"><?php foreach ($contracts as $k): $kd = json_decode((string)$k['data'], true) ?: []; ?>
        <li><a href="/vertraege/<?= (int)$k['id'] ?>"><span class="t"><?= e($k['ref']) ?></span></a> <span class="badge b-<?= ['draft' => 'open', 'final' => 'offer', 'signed' => 'won', 'cancelled' => 'lost'][$k['status']] ?>"><?= e(Contracts::STATUSES[$k['status']]) ?></span>
          <div class="m"><?= e($kd['title'] ?? '') ?></div></li><?php endforeach ?></ul><?php endif ?>
      <form method="post" action="/projekte/<?= (int)$p['id'] ?>/vertrag" class="card__body"><?= Csrf::field() ?>
        <label for="c-type">Neuen Vertrag erstellen</label>
        <select id="c-type" name="type"><?php foreach (ContractDefaults::TYPES as $tk => $t): ?><option value="<?= $tk ?>"><?= e($t['label']) ?> – <?= e($t['hint']) ?></option><?php endforeach ?></select>
        <button class="btn btn--sm" type="submit">Vertrag erstellen</button></form>
    </section>
    <?php endif ?>

    <?php if ($tickets): ?>
    <section class="card"><h2>Tickets</h2>
      <ul class="list"><?php foreach ($tickets as $t): ?><li><a href="/tickets/<?= (int)$t['id'] ?>"><span class="t"><?= e($t['ref']) ?></span></a> <?= status_badge($t['status']) ?><div class="m"><?= e(mb_strimwidth($t['subject'], 0, 50, '…')) ?></div></li><?php endforeach ?></ul>
    </section>
    <?php endif ?>

    <?php if (Perm::can($u, 'delete')): ?>
    <details class="more"><summary>Projekt löschen</summary>
      <form method="post" class="card card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="delete">
        <label for="confirm">Zum Bestätigen <b><?= e($p['ref']) ?></b> eintippen</label><input id="confirm" name="confirm" type="text" autocomplete="off">
        <button class="btn btn--danger btn--sm" type="submit">Endgültig löschen</button></form></details>
    <?php endif ?>
  </aside>
</div>
