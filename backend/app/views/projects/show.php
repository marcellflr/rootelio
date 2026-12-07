<?php $phaseKeys = array_keys(PROJECT_PHASES); $cur = array_search($p['phase'], $phaseKeys, true); $all = Perm::can($u, 'projects.all'); ?>
<?php $draftMeet = Db::value("SELECT id FROM meetings WHERE (project_id = ? OR (ticket_id IS NOT NULL AND ticket_id = ?)) AND status = 'draft' AND user_id = ?", [$p['id'], (int)$p['ticket_id'], (int)$u['id']]); ?>
<div class="head">
  <div>
    <p class="ref"><?= e($p['ref']) ?><?= $customer ? ' · ' . e($customer['ref']) : '' ?> · seit <?= e(format_date($p['created_at'])) ?></p>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($customer): ?><p class="sub"><a href="<?= Perm::can($u, 'customers.view') ? '/kunden/' . (int)$customer['id'] : '#' ?>"><?= e(Customers::label($customer)) ?></a><?= $customer['email'] ? ' · ' . e($customer['email']) : '' ?></p><?php endif ?>
  </div>
  <form method="post" action="/projekte/<?= (int)$p['id'] ?>/gespraech"><?= Csrf::field() ?><button class="btn btn--ghost" type="submit"><?= $draftMeet ? 'Gespräch fortsetzen' : 'Gespräch führen' ?></button></form>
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


    <section class="card" id="zeiten">
      <h2>Zeiten <small><?= e(TimeEntries::hours($timeSum['total'])) ?> gesamt<?= $estimate !== '' ? ' · geschätzt ' . e($estimate) : '' ?></small></h2>
      <div class="card__body">
        <div class="kpis kpis--sm">
          <div class="kpi"><span>kostenlos</span><b><?= e(TimeEntries::hours($timeSum['free'])) ?></b></div>
          <div class="kpi"><span>offen, abrechenbar</span><b><?= e(TimeEntries::hours($timeSum['open'])) ?></b></div>
          <?php if (Perm::can($u, 'invoices.manage')): ?><div class="kpi"><span>effektiver Stundensatz</span><b><?= $timeSum['effective'] !== null ? e(Docs::money($timeSum['effective'])) : '–' ?></b></div><?php endif ?>
        </div>
        <?php if (Perm::can($u, 'invoices.manage')): ?><p class="hint">Effektiv = festgeschriebener Netto-Umsatz des Projekts ÷ alle erfassten Stunden (auch kostenlose). So siehst du ehrlich, was ein Projekt pro Stunde gebracht hat.</p><?php endif ?>
        <?php if ($running && (int)$running['project_id'] === (int)$p['id']): ?>
          <form method="post" action="/zeiten/uhr" class="inline gap-t"><?= Csrf::field() ?><input type="hidden" name="do" value="stop">
            <span>Uhr läuft seit <b data-since="<?= e(date('c', strtotime($running['started_at']))) ?>"><?= e(format_date($running['started_at'], 'H:i')) ?> Uhr</b></span><button class="btn btn--sm" type="submit">Stoppen</button></form>
        <?php else: ?>
          <form method="post" action="/zeiten/uhr" class="inline gap-t"><?= Csrf::field() ?><input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">
            <input name="note" type="text" placeholder="Woran arbeitest du?" aria-label="Notiz zur Uhr">
            <label class="check"><input type="checkbox" name="free" value="1"> kostenlos</label>
            <button class="btn btn--sm" type="submit">▶ Uhr starten</button></form>
        <?php endif ?>
        <details class="more gap-t"><summary>+ Zeit nachtragen</summary>
          <form method="post" action="/projekte/<?= (int)$p['id'] ?>/zeiten" class="inline"><?= Csrf::field() ?><input type="hidden" name="do" value="add">
            <input name="date" type="date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Datum">
            <input name="duration" type="text" placeholder="1:30 oder 1,5" size="8" required aria-label="Dauer">
            <input name="note" type="text" placeholder="Notiz" aria-label="Notiz">
            <label class="check"><input type="checkbox" name="free" value="1"> kostenlos (z. B. Mini-Demo)</label>
            <button class="btn btn--ghost btn--sm" type="submit">Erfassen</button></form></details>
      </div>
      <?php if ($times): ?><ul class="list"><?php foreach ($times as $t): ?>
        <li><span class="t"><?= $t['ended_at'] ? e(TimeEntries::hours((int)$t['minutes'])) : 'läuft' ?></span> <span class="muted">· <?= e(format_date($t['started_at'])) ?><?= Perm::can($u, 'time.all') ? ' · ' . e($t['user_name']) : '' ?></span>
          <?= $t['free'] ? ' <span class="badge">kostenlos</span>' : ($t['invoice_id'] ? ' <span class="badge b-won">abgerechnet</span>' : '') ?>
          <?php if ($t['note']): ?><div class="m"><?= e($t['note']) ?></div><?php endif ?>
          <?php if (!$t['invoice_id'] && $t['ended_at']): ?><div class="inline">
            <form method="post" action="/projekte/<?= (int)$p['id'] ?>/zeiten"><?= Csrf::field() ?><input type="hidden" name="entry_id" value="<?= (int)$t['id'] ?>"><button class="linkbtn" name="do" value="toggle_free"><?= $t['free'] ? 'abrechenbar machen' : 'als kostenlos markieren' ?></button></form>
            <form method="post" action="/projekte/<?= (int)$p['id'] ?>/zeiten" data-confirm="Eintrag löschen?"><?= Csrf::field() ?><input type="hidden" name="entry_id" value="<?= (int)$t['id'] ?>"><button class="linkbtn linkbtn--danger" name="do" value="delete">löschen</button></form></div><?php endif ?></li>
      <?php endforeach ?></ul><?php endif ?>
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

    <section class="card" id="inhalte">
      <h2>Inhalte vom Kunden<?php if ($content): $pg = Content::progress($contentItems, $contentFiles); ?> <small><?= (int)$pg['done'] ?>/<?= (int)$pg['total'] ?> erledigt<?= !empty($content['fresh']) ? ' · neu seit deinem letzten Blick' : '' ?></small><?php endif ?></h2>
      <?php if (!$content): ?>
      <form method="post" class="card__body stack-form"><?= Csrf::field() ?><input type="hidden" name="do" value="content_create">
        <p class="hint">Dein Kunde bekommt einen Link ohne Anmeldung und legt dort Logo, Fotos und Texte ab – Punkt für Punkt.</p>
        <fieldset class="field"><legend>Checkliste</legend>
          <?php foreach (Content::DEFAULTS as $k => [$lab, $hint]): ?><label class="check"><input type="checkbox" name="items[]" value="<?= e($k) ?>"<?= in_array($k, Content::PRESELECTED, true) ? ' checked' : '' ?>> <?= e($lab) ?></label><?php endforeach ?>
        </fieldset>
        <div class="field"><label for="c-custom">Weitere Punkte <small>(eine Zeile pro Punkt, optional „| Hinweis“)</small></label><textarea id="c-custom" name="custom" rows="2" data-autogrow placeholder="Team-Fotos | Gern alle einzeln, vor neutralem Hintergrund"></textarea></div>
        <div class="field"><label for="c-intro">Begrüßung auf der Seite <small>(optional)</small></label><textarea id="c-intro" name="intro" rows="2" data-autogrow></textarea></div>
        <div><button class="btn btn--sm" type="submit">Link erstellen</button></div>
      </form>
      <?php else: $link = Content::url($content); ?>
      <div class="card__body stack-form">
        <div class="progress progress--<?= (int)$pg['percent'] ?>" aria-hidden="true"><span></span></div>
        <div class="field"><label for="c-link">Link für deinen Kunden<?= $content['closed_at'] ? ' (abgeschlossen)' : '' ?></label><input id="c-link" type="text" value="<?= e($link) ?>" readonly></div>
        <div class="inline">
          <a class="linkbtn" href="<?= e($link) ?>" target="_blank" rel="noopener">Öffnen ↗</a>
          <?php if ($customer && $customer['email']): ?><a class="linkbtn" href="mailto:<?= e($customer['email']) ?>?subject=<?= rawurlencode('Inhalte für Ihre Website') ?>&amp;body=<?= rawurlencode("Guten Tag" . ($customer['name'] ? ' ' . $customer['name'] : '') . ",\n\nunter diesem Link können Sie Logo, Fotos und Texte für Ihre Website ablegen – in Ruhe und nach und nach:\n$link\n\nViele Grüße\n" . $u['name']) ?>">Per Mail schicken</a><?php endif ?>
          <?php if ($content['customer_at']): ?><span class="muted">Zuletzt vom Kunden: <?= e(ago($content['customer_at'])) ?></span><?php endif ?>
        </div>
      </div>
      <ul class="list">
        <?php foreach ($contentItems as $ci): $cf = $contentFiles[(int)$ci['id']] ?? []; $some = trim((string)$ci['text']) !== '' || $cf; ?>
        <li class="content-item">
          <span class="content-item__state<?= $ci['done'] ? ' content-item__state--done' : ($some ? ' content-item__state--some' : '') ?>" aria-label="<?= $ci['done'] ? 'erledigt' : ($some ? 'angefangen' : 'offen') ?>"><?= $ci['done'] ? '✓' : '' ?></span>
          <div>
            <span class="t"><?= e($ci['label']) ?></span>
            <form method="post" class="inline" data-confirm="„<?= e($ci['label']) ?>“ samt Inhalten entfernen?"><?= Csrf::field() ?><input type="hidden" name="do" value="content_remove"><input type="hidden" name="item_id" value="<?= (int)$ci['id'] ?>"><button class="linkbtn" type="submit">entfernen</button></form>
            <?php if (trim((string)$ci['text']) !== ''): ?><pre><?= e($ci['text']) ?></pre><?php endif ?>
            <?php foreach ($cf as $f): ?><div><a class="file" href="/dateien/<?= (int)$f['id'] ?>">📎 <?= e($f['name']) ?></a> <span class="muted"><?= e(Files::human((int)$f['size'])) ?></span></div><?php endforeach ?>
          </div>
        </li>
        <?php endforeach ?>
      </ul>
      <details class="card__body"><summary>Punkt ergänzen, abschließen …</summary>
        <form method="post" class="stack-form gap-t"><?= Csrf::field() ?><input type="hidden" name="do" value="content_add">
          <div class="row"><div><label for="ci-label">Bezeichnung</label><input id="ci-label" name="label" type="text" required></div>
            <div><label for="ci-kind">Art</label><select id="ci-kind" name="kind"><?php foreach (Content::KINDS as $k => $lab): ?><option value="<?= e($k) ?>"><?= e($lab) ?></option><?php endforeach ?></select></div></div>
          <div class="field"><label for="ci-hint">Hinweis für den Kunden</label><input id="ci-hint" name="hint" type="text"></div>
          <div><button class="btn btn--ghost btn--sm" type="submit">Ergänzen</button></div>
        </form>
        <div class="inline gap-t">
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="content_close"><input type="hidden" name="open" value="<?= $content['closed_at'] ? '1' : '' ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= $content['closed_at'] ? 'Wieder öffnen' : 'Abschließen (nur noch lesen)' ?></button></form>
          <form method="post" data-confirm="Link samt allen hochgeladenen Dateien löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="content_delete"><button class="btn btn--danger btn--sm" type="submit">Löschen</button></form>
        </div>
      </details>
      <?php endif ?>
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

    <?php if (Perm::can($u, 'care.manage')): ?>
    <form method="post" class="card" id="betreuung">
      <h2>Betreuung<?php if ($care && $care['last']): ?> <small><?= $care['last']['ok'] ? 'läuft' : 'Fehler' ?> · geprüft <?= e(ago($care['last']['checked_at'])) ?></small><?php endif ?></h2>
      <div class="card__body stack-form"><?= Csrf::field() ?><input type="hidden" name="do" value="monitor">
        <label class="check"><input type="checkbox" name="monitor" value="1"<?= $p['monitor'] ? ' checked' : '' ?>> Website überwachen &amp; Monatsbericht</label>
        <?php if ($p['monitor_alert']): ?><p class="flash flash--error"><?= e(implode(', ', array_map(fn($a) => Care::ALERTS[$a] ?? $a, explode(',', $p['monitor_alert'])))) ?></p><?php endif ?>
        <div><label for="report_email">Bericht an <small>(leer = E-Mail des Kunden)</small></label><input id="report_email" name="report_email" type="email" value="<?= e($p['report_email']) ?>" placeholder="<?= e($customer['email'] ?? '') ?>"></div>
        <?php if ($care && $care['reports']): ?><p class="hint">Berichte: <?php foreach ($care['reports'] as $i => $cr): ?><?= $i ? ' · ' : '' ?><a href="/betreuung/bericht/<?= (int)$cr['id'] ?>"><?= e(Care::monthLabel($cr['month'])) ?></a><?= $cr['status'] === 'draft' ? ' (Entwurf)' : '' ?><?php endforeach ?></p><?php endif ?>
        <div class="inline"><button class="btn btn--ghost btn--sm" type="submit">Speichern</button><a class="linkbtn" href="/betreuung">Zur Übersicht</a></div>
      </div>
    </form>
    <?php endif ?>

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

    <?php if (Perm::can($u, 'offers.manage') || Perm::can($u, 'invoices.manage')): ?>
    <section class="card" id="finanzen"><h2>Finanzen</h2>
      <?php if ($offers || $invoices): ?><ul class="list">
        <?php foreach ($offers as $o): ?><li><a href="/angebote/<?= (int)$o['id'] ?>"><span class="t"><?= e($o['ref']) ?></span></a> <?= offer_badge($o['status']) ?><div class="m">Angebot · <?= e(Docs::money((float)$o['gross_total'])) ?></div></li><?php endforeach ?>
        <?php foreach ($invoices as $iv): ?><li><a href="/rechnungen/<?= (int)$iv['id'] ?>"><span class="t"><?= e($iv['number'] ?: 'Entwurf') ?></span></a> <?= invoice_badge($iv['state']) ?><div class="m"><?= e(Invoices::TYPES[$iv['type']]) ?> · <?= e(Docs::money((float)$iv['amount_due'])) ?></div></li><?php endforeach ?>
      </ul><?php endif ?>
      <div class="card__body stack-sm">
        <?php if (Perm::can($u, 'offers.manage')): ?><form method="post" action="/projekte/<?= (int)$p['id'] ?>/angebot"><?= Csrf::field() ?><button class="btn btn--sm" type="submit">Angebot erstellen</button></form><?php endif ?>
        <?php if (Perm::can($u, 'invoices.manage')): ?>
          <?php if ($timeSum['open'] > 0): ?><form method="post" action="/projekte/<?= (int)$p['id'] ?>/rechnung"><?= Csrf::field() ?><input type="hidden" name="from" value="time"><button class="btn btn--ghost btn--sm" type="submit">Offene Stunden abrechnen (<?= e(TimeEntries::hours($timeSum['open'])) ?>)</button></form><?php endif ?>
          <form method="post" action="/projekte/<?= (int)$p['id'] ?>/rechnung"><?= Csrf::field() ?><button class="linkbtn" type="submit">Leere Rechnung anlegen</button></form>
        <?php endif ?>
      </div>
    </section>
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
