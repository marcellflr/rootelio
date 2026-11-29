<?php $tid = (int)$t['id']; $draft = $_SESSION['draft_' . $tid] ?? ''; ?>
<div class="head">
  <div>
    <p class="ref"><?= e($t['ref']) ?> · <?= e(TICKET_SOURCES[$t['source']] ?? '') ?> · <?= e(MailAccounts::label($t['account'])) ?> · seit <?= e(format_date($t['created_at'], 'd.m.Y H:i')) ?></p>
    <h1><?= e($t['subject']) ?></h1>
    <p class="sub"><?= e($t['name'] ?: 'Unbekannt') ?><?= $t['company'] ? ' · ' . e($t['company']) : '' ?></p>
  </div>
  <div class="inline">
    <?= status_badge($t['status']) ?>
    <?php $draftMeet = Db::value("SELECT id FROM meetings WHERE ticket_id = ? AND status = 'draft' AND user_id = ?", [$tid, (int)$u['id']]); ?>
    <?php if (!in_array($t['status'], ['lost', 'no_need'], true)): ?>
      <form method="post" action="/tickets/<?= $tid ?>/gespraech"><?= Csrf::field() ?><button class="btn btn--ghost" type="submit"><?= $draftMeet ? 'Erstgespräch fortsetzen' : 'Erstgespräch führen' ?></button></form>
    <?php endif ?>
    <?php if ($project): ?>
      <a class="btn btn--sage" href="/projekte/<?= (int)$project['id'] ?>">Zum Projekt <?= e($project['ref']) ?></a>
    <?php elseif (Perm::can($u, 'projects.create') && !in_array($t['status'], ['lost', 'no_need'], true)): ?>
      <form method="post" data-confirm="Aus diesem Ticket ein Projekt machen? Das Ticket wird auf „Gewonnen“ gesetzt."><?= Csrf::field() ?><input type="hidden" name="do" value="project"><button class="btn btn--sage" type="submit">Projekt daraus machen</button></form>
    <?php endif ?>
  </div>
</div>

<div class="grid2">
  <div class="stack">
    <div class="timeline">
      <?php foreach ($timeline as $i): ?>
        <?php if ($i['kind'] === 'message'): ?>
          <article class="msg msg--<?= e($i['direction']) ?>">
            <div class="msg__head">
              <span><b><?= e($i['direction'] === 'out' ? ($i['user_name'] ?: $i['from_name'] ?: 'Wir') : ($i['from_name'] ?: $i['from_email'])) ?></b>
                <?php if ($i['direction'] === 'in' && $i['from_email']): ?><span class="muted">&lt;<?= e($i['from_email']) ?>&gt;</span><?php endif ?>
                <?php if ($i['direction'] === 'out'): ?><span class="muted">an <?= e($i['to_emails']) ?> · über <?= e(MailAccounts::label($i['account'])) ?></span><?php endif ?></span>
              <span class="muted"><?= e(format_date($i['created_at'], 'd.m.Y H:i')) ?></span>
            </div>
            <div class="msg__body"><?= text_html($i['body']) ?></div>
            <?php if ($i['files']): ?><div class="msg__files"><?php foreach ($i['files'] as $f): ?><a class="file" href="/dateien/<?= (int)$f['id'] ?>">📎 <?= e($f['name']) ?> <span class="muted"><?= e(Files::human((int)$f['size'])) ?></span></a><?php endforeach ?></div><?php endif ?>
          </article>
        <?php elseif ($i['type'] === 'note'): ?>
          <div class="event event--note"><small><?= e($i['user_name'] ?: 'System') ?> · Notiz · <?= e(format_date($i['created_at'], 'd.m. H:i')) ?></small><div><?= text_html($i['body']) ?></div></div>
        <?php else: ?>
          <div class="event"><?= e($i['body']) ?> <small>· <?= e($i['user_name'] ?: 'System') ?> · <?= e(format_date($i['created_at'], 'd.m. H:i')) ?></small></div>
        <?php endif ?>
      <?php endforeach ?>
    </div>

    <?php if ($sendable && $t['email'] !== '' && !$t['anonymized_at']): ?>
    <form method="post" class="card" id="antworten" data-guard>
      <h2>Antworten <small>Strg + Enter sendet</small></h2>
      <div class="card__body">
        <?= Csrf::field() ?><input type="hidden" name="do" value="reply">
        <div class="row">
          <div><label for="to">An</label><input id="to" name="to" type="text" value="<?= e($t['email']) ?>"></div>
          <div><label for="account">Senden über</label><select id="account" name="account">
            <?php foreach ($sendable as $k): ?><option value="<?= e($k) ?>"<?= $k === $t['account'] ? ' selected' : '' ?>><?= e(MailAccounts::get($k)['address']) ?></option><?php endforeach ?></select></div>
        </div>
        <div><label for="subject">Betreff</label><input id="subject" name="subject" type="text" value="<?= e($replySubject) ?>"><p class="hint">Die Ticketnummer [<?= e($t['ref']) ?>] wird automatisch angehängt, damit Antworten hier landen.</p></div>
        <details class="more"><summary>CC hinzufügen</summary><input name="cc" type="text" placeholder="weitere@adresse.de" aria-label="CC"></details>
        <?php if ($snippets): ?>
        <div><label for="snippet">Textbaustein einfügen</label><select id="snippet" data-snippet>
          <option value="">– auswählen –</option>
          <?php foreach ($snippets as $s): ?><option value="<?= (int)$s['id'] ?>" data-body="<?= e(Tickets::fillSnippet($s['body'], $t, $u)) ?>"><?= e($s['title']) ?></option><?php endforeach ?></select></div>
        <?php endif ?>
        <div><label for="body">Nachricht</label><textarea id="body" name="body" rows="9" data-reply-body required><?= e($draft) ?></textarea></div>
        <?php if ($attachables): ?><details class="more"><summary>Dateien anhängen (<?= count($attachables) ?>)</summary>
          <?php foreach ($attachables as $f): ?><label class="check"><input type="checkbox" name="attach[]" value="<?= (int)$f['id'] ?>"> <?= e($f['name']) ?> <span class="muted"><?= e(Files::human((int)$f['size'])) ?><?= !empty($f['project']) ? ' · aus dem Projekt' : '' ?></span></label><?php endforeach ?></details><?php endif ?>
        <div class="inline">
          <button class="btn" type="submit">Senden</button>
          <label class="check">Wiedervorlage in <select name="snooze" aria-label="Wiedervorlage"><option value="">–</option><option value="3">3 Tagen</option><option value="7">7 Tagen</option><option value="14">14 Tagen</option></select></label>
        </div>
      </div>
    </form>
    <?php elseif (!$sendable): ?>
      <p class="muted">Du hast kein Postfach zum Antworten freigegeben – nutze interne Notizen.</p>
    <?php endif ?>

    <form method="post" class="card">
      <h2>Interne Notiz <small>sieht der Kunde nie</small></h2>
      <div class="card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="note">
        <textarea name="note" rows="3" placeholder="z. B. Angerufen, meldet sich nächste Woche." aria-label="Notiz"></textarea>
        <button class="btn btn--ghost btn--sm" type="submit">Notiz speichern</button></div>
    </form>
  </div>

  <aside class="stack">
    <section class="card">
      <h2>Bearbeitung</h2>
      <div class="card__body">
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="status">
          <label for="status">Status</label>
          <select id="status" name="status" data-autosubmit><?php foreach (TICKET_STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $t['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select>
          <noscript><button class="btn btn--sm" type="submit">OK</button></noscript></form>
        <?php if (Perm::can($u, 'tickets.assign')): ?>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="assign">
          <label for="assignee_id">Zuständig</label>
          <select id="assignee_id" name="assignee_id" data-autosubmit><option value="">– niemand –</option>
            <?php foreach ($users as $x): ?><option value="<?= (int)$x['id'] ?>"<?= (int)$t['assignee_id'] === (int)$x['id'] ? ' selected' : '' ?>><?= e($x['name']) ?> (<?= e(Perm::ROLES[$x['role']]) ?>)</option><?php endforeach ?></select>
          <noscript><button class="btn btn--sm" type="submit">OK</button></noscript></form>
        <?php endif ?>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="snooze">
          <label for="date">Wiedervorlage <?= $t['snooze_until'] ? '(' . e(format_date($t['snooze_until'])) . ')' : '' ?></label>
          <div class="inline"><input id="date" type="date" name="date" value="<?= e((string)$t['snooze_until']) ?>"><button class="btn btn--ghost btn--sm" type="submit">Setzen</button>
          <?php if ($t['snooze_until']): ?><button class="linkbtn" type="submit" name="date" value="">entfernen</button><?php endif ?></div>
        </form>
      </div>
    </section>

    <section class="card">
      <h2>Kontakt</h2>
      <div class="card__body">
        <dl class="dl">
          <dt>Name</dt><dd><?= e($t['name'] ?: '–') ?></dd>
          <dt>Firma</dt><dd><?= e($t['company'] ?: '–') ?></dd>
          <dt>E-Mail</dt><dd><?= $t['email'] ? '<a href="mailto:' . e($t['email']) . '">' . e($t['email']) . '</a>' : '–' ?></dd>
          <dt>Telefon</dt><dd><?= $t['phone'] ? '<a href="tel:' . e(preg_replace('/[^\d+]/', '', $t['phone'])) . '">' . e($t['phone']) . '</a>' : '–' ?></dd>
          <?php if ($t['topic']): ?><dt>Thema</dt><dd><?= e($t['topic']) ?></dd><?php endif ?>
          <dt>Kunde</dt><dd><?php if ($customer): ?><a href="/kunden/<?= (int)$customer['id'] ?>"><?= e($customer['ref']) ?> · <?= e(Customers::label($customer)) ?></a>
            <?php elseif (Perm::can($u, 'customers.edit')): ?><form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="customer"><button class="linkbtn" type="submit">Kundenakte anlegen</button></form>
            <?php else: ?>–<?php endif ?></dd>
        </dl>
        <details class="more"><summary>Kontaktdaten bearbeiten</summary>
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="contact">
            <div class="field"><label for="c_name">Name</label><input id="c_name" name="name" type="text" value="<?= e($t['name']) ?>"></div>
            <div class="field"><label for="c_company">Firma</label><input id="c_company" name="company" type="text" value="<?= e($t['company']) ?>"></div>
            <div class="field"><label for="c_email">E-Mail</label><input id="c_email" name="email" type="email" value="<?= e($t['email']) ?>"></div>
            <div class="field"><label for="c_phone">Telefon</label><input id="c_phone" name="phone" type="tel" value="<?= e($t['phone']) ?>"></div>
            <div class="field"><label for="c_subject">Betreff</label><input id="c_subject" name="subject" type="text" value="<?= e($t['subject']) ?>"></div>
            <div class="field"><button class="btn btn--sm" type="submit">Speichern</button></div>
          </form></details>
      </div>
    </section>

    <section class="card">
      <h2>Dateien <small><?= count($files) ?></small></h2>
      <div class="card__body">
        <?php foreach ($files as $f): ?><a class="file" href="/dateien/<?= (int)$f['id'] ?>">📎 <?= e($f['name']) ?></a> <?php endforeach ?>
        <form method="post" enctype="multipart/form-data"><?= Csrf::field() ?><input type="hidden" name="do" value="upload">
          <input type="file" name="file" required aria-label="Datei"> <button class="btn btn--ghost btn--sm" type="submit">Hochladen</button></form>
      </div>
    </section>

    <?php if ($others): ?>
    <section class="card">
      <h2>Weitere Tickets dieser Person</h2>
      <ul class="list"><?php foreach ($others as $o): ?><li><a href="/tickets/<?= (int)$o['id'] ?>"><span class="t"><?= e($o['ref']) ?></span></a> <?= status_badge($o['status']) ?><div class="m"><?= e(mb_strimwidth($o['subject'], 0, 50, '…')) ?></div></li><?php endforeach ?></ul>
    </section>
    <?php endif ?>

    <?php if (Perm::can($u, 'delete')): ?>
    <details class="more"><summary>Ticket löschen</summary>
      <form method="post" class="card card__body"><?= Csrf::field() ?><input type="hidden" name="do" value="delete">
        <label for="confirm">Zum Bestätigen <b><?= e($t['ref']) ?></b> eintippen</label><input id="confirm" name="confirm" type="text" autocomplete="off">
        <button class="btn btn--danger btn--sm" type="submit">Endgültig löschen</button>
        <p class="hint">Die Mails bleiben im Postfach. Nur der Eintrag in der Werkbank wird gelöscht.</p></form>
    </details>
    <?php endif ?>
  </aside>
</div>
