<?php
$c = $m['contact'];
$who = trim(($c['name'] ?: 'Kunde') . ($c['company'] ? ' · ' . $c['company'] : ''));
$back = $t ? '/tickets/' . (int)$t['id'] : '/projekte/' . (int)$p['id'];
$backLabel = $t ? $t['ref'] : $p['ref'];
$booking = $t ? Bookings::forTicket((int)$t['id']) : null;
$jitsi = $booking ? Bookings::jitsi($booking) : 'https://meet.jit.si/rootelio-' . substr(hash_hmac('sha256', 'meet' . $m['id'], (string)config('app_secret')), 0, 12);
$done = $m['status'] === 'done';
$asked = fn(array $s) => [count(array_filter($s['items'], fn($i) => $i['key'] !== '' && !empty($m['answers'][$i['key']]))), count(array_filter($s['items'], fn($i) => $i['key'] !== ''))];
?>
<div class="head">
  <div><p class="ref"><a href="<?= $back ?>"><?= e($backLabel) ?></a> › Erstgespräch</p>
    <h1><?= e($who) ?></h1>
    <p class="sub"><?= $done ? 'Abgeschlossen am ' . e(format_date($m['finished_at'], 'd.m.Y H:i')) . ' · ' . (int)$m['minutes'] . ' Min.' : 'Antworten werden automatisch gespeichert.' ?>
      <?php if (!$done): ?><span class="autosave" data-autosave-status aria-live="polite"></span><?php endif ?></p></div>
  <?php if (!$done): ?>
  <div class="toolbar">
    <?php if ($m['started_at']): ?><span class="meet-timer" title="Gesprächsdauer">⏱ <b data-since="<?= e(date('c', strtotime($m['started_at']))) ?>" data-since-min>läuft</b> <span class="muted">/ 30 Min.</span></span>
    <?php else: ?><button class="btn" form="gespraech" name="do" value="begin">▶ Gespräch beginnt</button><?php endif ?>
  </div>
  <?php endif ?>
</div>

<?php if ($done): ?>
  <section class="card"><h2>Gesprächsnotiz</h2><div class="card__body note"><?= note_html(Meetings::noteText($m)) ?></div></section>
<?php return; endif ?>

<form method="post" id="gespraech" class="meet" data-autosave><?= Csrf::field() ?>
  <div class="stack">
    <div class="tabs tabs--radio" role="radiogroup" aria-label="Gesprächsform">
      <?php foreach (Meetings::FORMS as $k => $l): ?><label><input type="radio" name="form" value="<?= $k ?>"<?= $m['form'] === $k ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach ?>
    </div>
    <div class="meet__tools muted">
      <span data-show-form="phone"<?= $m['form'] !== 'phone' ? ' hidden' : '' ?>><?= $c['phone'] ? 'Anrufen: <a href="tel:' . e(preg_replace('/[^\d+]/', '', $c['phone'])) . '">' . e($c['phone']) . '</a>' : 'Keine Telefonnummer hinterlegt – rechts unter Kontaktdaten eintragen.' ?></span>
      <span data-show-form="video"<?= $m['form'] !== 'video' ? ' hidden' : '' ?>>Video-Raum: <a href="<?= e($jitsi) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https://#', '', $jitsi)) ?></a> <?= $booking ? '– hat der Kunde mit der Terminbestätigung bekommen.' : '– Link an den Kunden schicken, kein Konto nötig.' ?></span>
      <span data-show-form="onsite"<?= $m['form'] !== 'onsite' ? ' hidden' : '' ?>><?= $c['address'] ? 'Adresse: ' . e(str_replace("\n", ', ', $c['address'])) : 'Adresse rechts unter Kontaktdaten eintragen.' ?></span>
    </div>

    <?php foreach ($m['sections'] as $n => $s): [$a, $total] = $asked($s); ?>
    <section class="card meet__sec" id="abschnitt-<?= $n ?>">
      <h2><?= e($s['title']) ?> <small><?= e($s['time']) ?></small></h2>
      <div class="card__body">
        <?php foreach ($s['items'] as $it): ?>
          <?php if ($it['type'] === 'say'): ?><p class="say"><?= e($it['text']) ?></p>
          <?php elseif ($it['type'] === 'check'): ?><label class="check"><input type="hidden" name="a[<?= $it['key'] ?>]" value="0"><input type="checkbox" name="a[<?= $it['key'] ?>]" value="1"<?= !empty($m['answers'][$it['key']]) ? ' checked' : '' ?>> <?= e($it['text']) ?></label>
          <?php else: ?><div class="field"><label for="<?= $it['key'] ?>"><?= e($it['text']) ?></label>
            <textarea id="<?= $it['key'] ?>" name="a[<?= $it['key'] ?>]" rows="1" data-autogrow placeholder="<?= e($it['hint']) ?>"><?= e((string)($m['answers'][$it['key']] ?? '')) ?></textarea></div>
          <?php endif ?>
        <?php endforeach ?>
      </div>
    </section>
    <?php endforeach ?>

    <section class="card meet__result" id="ergebnis"><h2>Ergebnis <small>nach dem Gespräch</small></h2><div class="card__body">
      <fieldset class="field"><legend>Nächster Schritt</legend>
        <?php foreach (Meetings::NEXT as $k => $l): ?><label class="check"><input type="radio" name="next_step" value="<?= $k ?>"<?= $m['next_step'] === $k ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach ?></fieldset>
      <div class="field"><label for="m-demo">Was genau? <span class="muted">(bei Mini-Demo: was soll sie zeigen?)</span></label><textarea id="m-demo" name="demo_what" rows="2" data-autogrow><?= e((string)$m['demo_what']) ?></textarea></div>
      <div class="field"><label for="m-follow">Wiedervorlage</label>
        <div class="inline"><input id="m-follow" name="followup_date" type="date" value="<?= e((string)$m['followup_date']) ?>">
          <?php foreach ([3 => 'in 3 Tagen', 7 => 'in 1 Woche', 14 => 'in 2 Wochen'] as $d => $l): ?><button class="btn btn--ghost btn--sm" type="button" data-set-date="#m-follow" data-days="<?= $d ?>"><?= e($l) ?></button><?php endforeach ?></div></div>
      <?php if (!$p && $t && !$t['project_id'] && Perm::can($u, 'projects.create')): ?>
        <label class="check"><input type="checkbox" name="create_project" value="1" checked> Projekt anlegen (Gesprächsnotiz, kostenlose Zeit und ggf. Aufgabe „Mini-Demo bauen“ landen dort)</label>
      <?php endif ?>
    </div></section>

    <div class="savebar">
      <button class="btn" name="do" value="finish">Gespräch abschließen & speichern</button>
      <button class="linkbtn linkbtn--danger" name="do" value="delete" data-confirm-click="Gesprächsentwurf mit allen Antworten verwerfen?">Verwerfen</button>
    </div>
  </div>

  <aside class="meet__side">
    <nav class="card" aria-label="Abschnitte"><ul class="list meet__nav">
      <?php foreach ($m['sections'] as $n => $s): [$a, $total] = $asked($s); ?>
        <li><a href="#abschnitt-<?= $n ?>"><span><?= e($s['title']) ?></span> <small class="muted" data-progress="abschnitt-<?= $n ?>"><?= $total ? "$a/$total" : '' ?></small></a></li>
      <?php endforeach ?>
      <li><a href="#ergebnis"><span>Ergebnis</span></a></li>
    </ul></nav>
    <section class="card"><h2>Kontaktdaten <small>für Angebot & Rechnung</small></h2><div class="card__body">
      <div class="field"><label for="c-name">Name</label><input id="c-name" name="contact[name]" type="text" value="<?= e($c['name'] ?? '') ?>"></div>
      <div class="field"><label for="c-company">Firma</label><input id="c-company" name="contact[company]" type="text" value="<?= e($c['company'] ?? '') ?>"></div>
      <div class="field"><label for="c-phone">Telefon</label><input id="c-phone" name="contact[phone]" type="tel" value="<?= e($c['phone'] ?? '') ?>"></div>
      <div class="field"><label for="c-email">E-Mail</label><input id="c-email" name="contact[email]" type="email" value="<?= e($c['email'] ?? '') ?>"></div>
      <div class="field"><label for="c-address">Anschrift</label><textarea id="c-address" name="contact[address]" rows="2" data-autogrow placeholder="Straße Nr.&#10;PLZ Ort"><?= e($c['address'] ?? '') ?></textarea></div>
      <p class="hint">Wird beim Abschließen in die Kundenakte übernommen.</p>
    </div></section>
    <?php if (trim($request) !== ''): ?><details class="card meet__req"><summary>Ursprüngliche Anfrage</summary><div class="card__body"><?= text_html(mb_strimwidth($request, 0, 1500, '…')) ?></div></details><?php endif ?>
  </aside>
</form>
