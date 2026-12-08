<?php
$lid = (int)$l['id'];
$demo = Leads::demoState($l);
$levels = ['bad' => 'Problem', 'warn' => 'Hinweis', 'good' => 'Gut', 'info' => 'Info'];
?>
<div class="head">
  <div>
    <p class="ref"><?= e($l['ref']) ?> · angelegt <?= e(format_date($l['created_at'])) ?><?= $l['contacted_at'] ? ' · angeschrieben ' . e(format_date($l['contacted_at'])) : '' ?></p>
    <h1><?= e($l['company']) ?></h1>
    <p class="sub"><?= e(trim($l['trade'] . ' · ' . $l['city'], ' ·') ?: 'Branche und Ort fehlen noch') ?><?php if ($l['website']): ?> · <a href="<?= e($l['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e(LeadCheck::domain($l['website'])) ?></a><?php endif ?></p>
  </div>
  <div class="inline">
    <form method="post" class="inline"><?= Csrf::field() ?><input type="hidden" name="do" value="stage">
      <label class="sr-only" for="stage">Spalte</label>
      <select id="stage" name="stage" data-autosubmit><?php foreach (Leads::STAGES as $k => $lab): ?><option value="<?= e($k) ?>"<?= $k === $l['stage'] ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach ?></select>
      <noscript><button class="btn btn--ghost btn--sm" type="submit">Setzen</button></noscript>
    </form>
    <?php if ($ticket): ?>
      <a class="btn btn--sage" href="/tickets/<?= (int)$ticket['id'] ?>">Zum Ticket <?= e($ticket['ref']) ?></a>
    <?php elseif ($l['stage'] !== 'dropped'): ?>
      <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="ticket"><button class="btn btn--sage" type="submit"><?= $answer ? 'Antwort als Gespräch übernehmen' : 'Wird Ticket' ?></button></form>
    <?php endif ?>
  </div>
</div>

<?php if ($l['blocked']): ?><div class="flash flash--error" role="alert"><b>Sperrliste:</b> Dieser Betrieb möchte nicht angeschrieben werden. Briefe und Mails sind gesperrt.</div><?php endif ?>
<?php if ($answer && !$ticket): ?><div class="flash flash--warn">Seit dem Anschreiben gibt es ein Ticket von <?= e($l['email']) ?>: <a href="/tickets/<?= (int)$answer['id'] ?>"><?= e($answer['ref']) ?> – <?= e($answer['subject']) ?></a>. Mit „Antwort als Gespräch übernehmen“ verknüpfst du beides.</div><?php endif ?>
<?php foreach ($due as $d): ?><div class="flash flash--warn"><?= e($d['why']) ?></div><?php endforeach ?>

<div class="grid2">
  <div class="stack">

    <section class="card" id="check" aria-labelledby="check-h">
      <h2 id="check-h">Website-Check <small><?= $l['checked_at'] ? 'geprüft ' . e(ago($l['checked_at'])) : 'noch nicht geprüft' ?></small></h2>
      <div class="card__body">
        <?php if (!$check): ?>
          <p class="empty"><?= $l['website'] ? 'Prüft Technik, Google-Sichtbarkeit, Anfrage-Weg und Pflichtangaben – nur über die öffentliche Seite.' : 'Trag unten eine Website ein, dann kann die Werkbank sie prüfen.' ?></p>
        <?php elseif (!$check['ok']): ?>
          <p class="flash flash--error"><?= e($check['error']) ?></p>
        <?php else: ?>
          <?php if ($check['stats']): ?><p class="muted lead-stats"><?php foreach ($check['stats'] as $k => $v): ?><span><?= e($k) ?>: <b><?= e($v) ?></b></span><?php endforeach ?> <span>Seite: <?= e($check['url']) ?></span></p><?php endif ?>
          <form method="post" class="lead-findings"><?= Csrf::field() ?><input type="hidden" name="do" value="findings">
            <?php foreach (LeadCheck::AREAS as $area => $areaLabel): $fs = array_filter($check['findings'], fn($f) => $f['area'] === $area); if (!$fs) continue; ?>
              <h3 class="group__title"><?= e($areaLabel) ?></h3>
              <ul class="findings">
                <?php foreach ($fs as $f): $mailable = in_array($f['level'], ['bad', 'warn'], true); ?>
                <li class="finding finding--<?= e($f['level']) ?>">
                  <?php if ($mailable): ?>
                    <label><input type="checkbox" name="f[]" value="<?= e($f['key']) ?>"<?= in_array($f['key'], $selected, true) ? ' checked' : '' ?>>
                      <span class="finding__lvl"><?= e($levels[$f['level']]) ?></span> <?= e($f['text']) ?></label>
                  <?php else: ?>
                    <span class="finding__lvl"><?= e($levels[$f['level']]) ?></span> <?= e($f['text']) ?>
                  <?php endif ?>
                </li>
                <?php endforeach ?>
              </ul>
            <?php endforeach ?>
            <p class="hint">Angehakte Punkte landen als {befunde} im Brief bzw. in der Mail. „Gut“-Punkte sind Gesprächsstoff für ein ehrliches Lob. Hinweise zu Pflichtangaben sind Beobachtungen, keine Rechtsberatung.</p>
            <div class="inline gap-t"><button class="btn btn--ghost btn--sm" type="submit">Auswahl speichern</button></div>
          </form>
        <?php endif ?>
        <?php if ($l['website']): ?>
          <form method="post" class="gap-t"><?= Csrf::field() ?><input type="hidden" name="do" value="check"><button class="btn<?= $check ? ' btn--ghost btn--sm' : '' ?>" type="submit"><?= $check ? 'Erneut prüfen' : 'Website jetzt prüfen' ?></button></form>
        <?php endif ?>
      </div>
    </section>

    <section class="card" id="mail" aria-labelledby="mail-h">
      <h2 id="mail-h">Anschreiben <small><a href="/akquise/vorlagen">Vorlagen bearbeiten</a></small></h2>
      <div class="card__body">
        <nav class="tabs" aria-label="Weg"><a href="?via=letter#mail"<?= $via === 'letter' ? ' aria-current="page"' : '' ?>>Brief</a><a href="?via=mail#mail"<?= $via === 'mail' ? ' aria-current="page"' : '' ?>>Mail</a></nav>
        <?php if ($l['blocked']): ?>
          <p class="empty gap-t">Gesperrt – dieser Betrieb steht auf der Sperrliste.</p>
        <?php elseif ($via === 'letter'): ?>
          <p class="hint gap-t">Ein Brief ist der saubere Weg für den ersten Kontakt. Meldet sich der Betrieb, schreibst du ganz normal per Mail weiter.</p>
          <nav class="tabs tabs--sub" aria-label="Brief-Vorlage"><?php foreach ($letters as $k => $t): ?><a href="?brief=<?= e($k) ?>#mail"<?= $lkind === $k ? ' aria-current="page"' : '' ?>><?= e($t['label']) ?></a><?php endforeach ?></nav>
          <form method="post" class="stack-form gap-t"><?= Csrf::field() ?><input type="hidden" name="kind" value="<?= e($lkind) ?>">
            <?php if (Leads::missingAddress($l)): ?>
              <p class="flash flash--warn">Für den Brief fehlt noch die Anschrift (Straße, PLZ, Ort) – unten bei den Angaben.</p>
            <?php else: ?>
              <div class="field"><label>An</label><p class="letter-to"><?= implode('<br>', array_map('e', Leads::address($l))) ?></p></div>
            <?php endif ?>
            <div class="field"><label for="l-subject">Betreff</label><input id="l-subject" name="subject" type="text" value="<?= e($lsubject) ?>" required></div>
            <div class="field"><label for="l-body">Text</label><textarea id="l-body" name="body" rows="18" required data-autogrow><?= e($lbody) ?></textarea>
              <p class="hint">Die Zeile mit dem Demo-Link wird im Brief zum QR-Code. Darunter stehen automatisch der Hinweis „<?= e(Leads::OBJECTION) ?>“ und die Datenschutz-Infos nach Art. 14 DSGVO – Herkunft der Daten: „<?= e(Leads::sourceText($l)) ?>“<?= trim((string)$l['source']) === '' ? ' (automatisch, bitte unten bei den Angaben prüfen)' : '' ?>.</p></div>
            <?php if (!$l['demo_url'] || $l['demo_deleted_at']): ?><p class="flash flash--warn">Noch kein Demo-Link – der Absatz mit {demo_link} fällt im Brief weg.</p><?php endif ?>
            <div class="inline">
              <button class="btn" type="submit" name="do" value="letter_pdf" formtarget="_blank">PDF zum Drucken</button>
              <button class="btn btn--ghost" type="submit" name="do" value="letter_sent" data-confirm-click="Brief als verschickt vermerken? Danach läuft die Nachfass-Erinnerung."><?= $lkind === 'followup' ? 'Nachfass-Brief ist raus' : 'Brief ist raus' ?></button>
            </div>
            <p class="hint">Fensterumschlag DIN lang, Faltmarken sind im PDF. Erst vermerken, wenn der Brief wirklich in der Post ist.</p>
          </form>
        <?php elseif ($l['email'] === ''): ?>
          <p class="empty gap-t">Für Mails fehlt noch die E-Mail-Adresse (unten bei den Angaben).</p>
        <?php elseif (!$accounts): ?>
          <p class="empty gap-t">Dir ist kein Postfach zum Senden freigegeben.</p>
        <?php else: ?>
          <p class="flash flash--warn gap-t">Werbung per Mail ist auch unter Firmen nur mit Einwilligung erlaubt (§ 7 UWG). Nutze die Mail, wenn der Betrieb sich gemeldet oder zugestimmt hat – für den ersten Kontakt ist der Brief der sichere Weg.</p>
          <nav class="tabs tabs--sub" aria-label="Mail-Vorlage"><?php foreach ($tpls as $k => $t): ?><a href="?mail=<?= e($k) ?>#mail"<?= $kind === $k ? ' aria-current="page"' : '' ?>><?= e($t['label']) ?></a><?php endforeach ?></nav>
          <form method="post" class="stack-form gap-t" data-confirm="Mail jetzt an <?= e($l['email']) ?> senden?"><?= Csrf::field() ?><input type="hidden" name="do" value="send"><input type="hidden" name="kind" value="<?= e($kind) ?>">
            <div class="row">
              <div><label>An</label><input type="text" value="<?= e($l['email']) ?>" readonly></div>
              <?php if (count($accounts) > 1): ?><div><label for="account">Von</label><select id="account" name="account"><?php foreach ($accounts as $a): ?><option value="<?= e($a) ?>"<?= $a === $defaultAccount ? ' selected' : '' ?>><?= e(MailAccounts::label($a)) ?></option><?php endforeach ?></select></div>
              <?php else: ?><input type="hidden" name="account" value="<?= e($accounts[0]) ?>"><?php endif ?>
            </div>
            <div class="field"><label for="subject">Betreff</label><input id="subject" name="subject" type="text" value="<?= e($subject) ?>" required></div>
            <div class="field"><label for="body">Text</label><textarea id="body" name="body" rows="18" required data-autogrow><?= e($body) ?></textarea>
              <p class="hint">Darunter wird automatisch angehängt: „<?= e(str_replace("\n", ' ', Leads::FOOTER)) ?>“</p></div>
            <?php if (!$l['demo_url'] || $l['demo_deleted_at']): ?><p class="flash flash--warn">Noch kein Demo-Link – der Absatz mit {demo_link} fällt in der Mail weg.</p><?php endif ?>
            <div class="inline"><button class="btn" type="submit"><?= $kind === 'followup' ? 'Nachfass-Mail senden' : 'Mail senden' ?></button><span class="muted">Der Text oben ist nur ein Entwurf – vor dem Senden anpassen.</span></div>
          </form>
        <?php endif ?>
      </div>
    </section>

    <section class="card" aria-labelledby="hist-h">
      <h2 id="hist-h">Verlauf</h2>
      <div class="card__body stack-sm">
        <form method="post" class="stack-sm"><?= Csrf::field() ?><input type="hidden" name="do" value="note">
          <label class="sr-only" for="note">Notiz</label><textarea id="note" name="note" rows="2" placeholder="Notiz, z. B. „Angerufen, Chef ab Montag zurück“" data-autogrow></textarea>
          <div><button class="btn btn--ghost btn--sm" type="submit">Notiz speichern</button></div></form>
        <div class="timeline">
          <?php foreach ($events as $ev): ?>
            <?php if (in_array($ev['type'], ['note', 'mail', 'letter'], true)): ?>
              <div class="event event--note<?= $ev['type'] !== 'note' ? ' event--mail' : '' ?>"><small><?= e($ev['user_name'] ?: 'System') ?> · <?= ['mail' => 'Mail gesendet', 'letter' => 'Brief verschickt', 'note' => 'Notiz'][$ev['type']] ?> · <?= e(format_date($ev['created_at'], 'd.m. H:i')) ?></small>
                <?php if ($ev['type'] !== 'note'): ?><details><summary><?= e(strtok((string)$ev['body'], "\n")) ?></summary><div><?= text_html($ev['body']) ?></div></details><?php else: ?><div><?= text_html($ev['body']) ?></div><?php endif ?></div>
            <?php else: ?>
              <div class="event"><?= e($ev['body']) ?> <small>· <?= e($ev['user_name'] ?: 'System') ?> · <?= e(format_date($ev['created_at'], 'd.m. H:i')) ?></small></div>
            <?php endif ?>
          <?php endforeach ?>
        </div>
      </div>
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="demo-h">
      <h2 id="demo-h">Demo</h2>
      <?php $gen = DemoKit::forLead($lid); ?>
      <div class="card__body inline">
        <a class="btn btn--sm" href="/akquise/<?= $lid ?>/demo"><?= $gen ? 'Demo-Generator öffnen' : 'Demo erzeugen' ?></a>
        <?php if ($gen && $gen['status'] === 'online'): ?><a class="linkbtn" href="<?= e(DemoKit::url($gen)) ?>" target="_blank" rel="noopener">Demo ansehen ↗</a><?php endif ?>
      </div>
      <?php if ($gen && $gen['status'] === 'online' && array_filter($due, fn($x) => $x['kind'] === 'demo')): ?>
      <form method="post" action="/akquise/<?= $lid ?>/demo" class="card__body" data-confirm="Demo-Ordner jetzt vom Webspace löschen?"><?= Csrf::field() ?><input type="hidden" name="do" value="remove"><button class="btn btn--danger btn--sm" type="submit">Demo jetzt löschen</button></form>
      <?php endif ?>
      <details class="card__body"><summary>Status und Link von Hand setzen</summary>
      <form method="post" class="stack-form gap-t"><?= Csrf::field() ?><input type="hidden" name="do" value="demo">
        <div class="tabs tabs--radio" role="radiogroup" aria-label="Stand der Demo">
          <?php foreach (['none' => 'Keine', 'wip' => 'In Arbeit', 'online' => 'Online', 'deleted' => 'Gelöscht'] as $k => $lab): ?>
            <label><input type="radio" name="demo_state" value="<?= e($k) ?>"<?= $demo === $k ? ' checked' : '' ?>><?= e($lab) ?></label>
          <?php endforeach ?>
        </div>
        <div class="field"><label for="demo_url">Link zur Demo</label><input id="demo_url" name="demo_url" type="text" inputmode="url" value="<?= e($l['demo_url']) ?>" placeholder="https://rootelio.de/demo/name/konzept.html"></div>
        <?php if ($l['demo_online_at']): ?><p class="hint">Online seit <?= e(format_date($l['demo_online_at'])) ?><?= $l['demo_deleted_at'] ? ', gelöscht am ' . e(format_date($l['demo_deleted_at'])) : ' – Erinnerung zum Löschen nach ' . Leads::demoDays() . ' Tagen ohne Gespräch' ?>.</p><?php endif ?>
        <?php if ($l['demo_url'] && $demo === 'online'): ?><p><a href="<?= e($l['demo_url']) ?>" target="_blank" rel="noopener noreferrer">Demo öffnen</a></p><?php endif ?>
        <div><button class="btn btn--ghost btn--sm" type="submit">Speichern</button></div>
      </form>
      </details>
    </section>

    <section class="card" aria-labelledby="data-h">
      <h2 id="data-h">Angaben</h2>
      <form method="post" class="card__body stack-form lead-data"><?= Csrf::field() ?><input type="hidden" name="do" value="save">
        <?php partial('leads/_fields', ['l' => $l]) ?>
        <div><button class="btn btn--ghost btn--sm" type="submit">Speichern</button></div>
      </form>
    </section>

    <section class="card" aria-labelledby="end-h">
      <h2 id="end-h">Abschluss</h2>
      <div class="card__body stack-sm">
        <?php if ($l['stage'] === 'dropped'): ?>
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="revive"><button class="btn btn--ghost btn--sm" type="submit">Wieder aufs Board holen</button></form>
        <?php else: ?>
          <form method="post" class="stack-sm"><?= Csrf::field() ?><input type="hidden" name="do" value="drop">
            <label for="why">Kein Interesse – kurz warum? (optional)</label><input id="why" name="why" type="text" placeholder="z. B. hat schon einen Dienstleister">
            <label class="check"><input type="checkbox" name="block" value="1" checked> Auf die Sperrliste – nie wieder anschreiben</label>
            <div><button class="btn btn--ghost btn--sm" type="submit">Als „Kein Interesse“ ablegen</button></div></form>
        <?php endif ?>
        <?php if (Perm::can($u, 'delete')): ?>
          <form method="post" data-confirm="Lead endgültig löschen? Verlauf und Check gehen verloren. (Die Sperrliste bleibt.)"><?= Csrf::field() ?><input type="hidden" name="do" value="delete"><button class="linkbtn linkbtn--danger" type="submit">Lead löschen</button></form>
        <?php endif ?>
        <p class="hint">Leads ohne Gespräch werden nach <?= (int)Settings::get('anonymize_months', '12') ?> Monaten ohne Aktivität automatisch gelöscht.</p>
      </div>
    </section>
  </div>
</div>
