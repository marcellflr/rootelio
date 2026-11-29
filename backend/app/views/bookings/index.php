<?php $calErr = Settings::get('caldav_error', ''); ?>
<div class="head"><div><h1>Termine</h1>
  <p class="sub"><?php if (!Bookings::enabled()): ?><span class="badge b-offer">Online-Buchung aus</span> · <a href="/termine/einstellungen">einschalten</a>
    <?php else: ?><?= $publicCount ?> <?= $publicCount === 1 ? 'Termin ist' : 'Termine sind' ?> gerade auf <a href="<?= e(SiteRenderer::siteUrl()) ?>/termin" target="_blank" rel="noopener">rootelio.de/termin</a> buchbar<?php endif ?></p></div>
  <div class="toolbar">
    <?php if (CalDav::configured()): ?><form method="post"><?= Csrf::field() ?><button class="btn btn--ghost" name="do" value="refresh">Kalender abgleichen</button></form><?php endif ?>
    <?php if (Perm::can($u, 'settings.manage')): ?><a class="btn btn--ghost" href="/termine/einstellungen">Einstellungen</a><?php endif ?>
  </div></div>
<?php if ($calErr): ?><div class="flash flash--warn"><b>iCloud-Abgleich:</b> <?= e($calErr) ?></div><?php endif ?>

<div class="grid2">
  <div class="stack">
    <?php if (!$days): ?><section class="card"><p class="empty">Noch keine freien Termine. Rechts Zeiten freigeben – zum Beispiel jeden Dienstag 18:00 und 18:30 für die nächsten 4 Wochen.</p></section><?php endif ?>
    <?php foreach ($days as $day => $slots): $ts = strtotime($day); ?>
    <section class="card">
      <h2><?= e(Bookings::DAYS_LONG[(int)date('w', $ts)]) ?>, <?= e(date('d.m.Y', $ts)) ?> <small><?= count(array_filter($slots, fn($s) => $s['status'] === 'booked')) ?> gebucht</small></h2>
      <ul class="list slots">
        <?php foreach ($slots as $s): ?>
        <li class="slot slot--<?= $s['status'] === 'booked' ? 'booked' : ($s['private_busy'] ? 'busy' : 'free') ?><?= $s['past'] ? ' slot--past' : '' ?>">
          <span class="slot__time"><?= e(date('H:i', strtotime($s['starts_at']))) ?></span>
          <?php if ($s['status'] === 'booked'): ?>
            <span class="slot__what"><a href="/tickets/<?= (int)$s['b_ticket'] ?>"><b><?= e($s['b_name']) ?></b><?= $s['b_company'] ? ' · ' . e($s['b_company']) : '' ?></a> <span class="badge"><?= e(Bookings::FORMS[$s['b_form']] ?? '') ?></span></span>
            <?php if (!$s['past']): ?><span class="inline">
              <form method="post" action="/tickets/<?= (int)$s['b_ticket'] ?>/gespraech"><?= Csrf::field() ?><button class="btn btn--sm">Gespräch führen</button></form>
              <details class="more"><summary>absagen</summary><form method="post" class="slot__cancel"><?= Csrf::field() ?><input type="hidden" name="booking_id" value="<?= (int)$s['b_id'] ?>">
                <label for="r-<?= (int)$s['b_id'] ?>">Nachricht an den Kunden (optional)</label><textarea id="r-<?= (int)$s['b_id'] ?>" name="reason" rows="2" placeholder="z. B. Mir ist leider etwas dazwischengekommen. Magst du einen neuen Termin buchen?"></textarea>
                <button class="btn btn--danger btn--sm gap-t" name="do" value="cancel" data-confirm-click="Termin absagen? Der Kunde bekommt eine Mail.">Termin absagen</button></form></details></span><?php endif ?>
          <?php elseif ($s['private_busy']): ?>
            <span class="slot__what muted">privat belegt (iCloud) – online nicht sichtbar</span>
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>"><button class="linkbtn" name="do" value="delete">entfernen</button></form>
          <?php else: ?>
            <span class="slot__what muted">frei</span>
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>"><button class="linkbtn" name="do" value="delete">entfernen</button></form>
          <?php endif ?>
        </li>
        <?php endforeach ?>
      </ul>
    </section>
    <?php endforeach ?>
  </div>

  <aside class="stack">
    <form method="post" class="card"><?= Csrf::field() ?><input type="hidden" name="do" value="add">
      <h2>Zeiten freigeben</h2>
      <div class="card__body">
        <div class="field"><label for="s-date">Datum</label><input id="s-date" name="date" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
        <div class="field"><label for="s-times">Uhrzeiten</label><input id="s-times" name="times" type="text" placeholder="18:00, 18:30, 19:00" required>
          <p class="hint">Jeweils <?= Bookings::duration() ?> Minuten. Mehrere Zeiten mit Komma trennen.</p></div>
        <div class="field"><label for="s-weeks">Wöchentlich wiederholen</label><select id="s-weeks" name="weeks">
          <?php foreach ([1 => 'nur dieser Tag', 2 => '2 Wochen', 4 => '4 Wochen', 8 => '8 Wochen', 12 => '12 Wochen'] as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach ?></select></div>
        <button class="btn gap-t" type="submit">Freigeben</button>
      </div>
    </form>
    <section class="card"><h2>Auf dem iPhone</h2><div class="card__body">
      <p>Gebuchte Termine als Kalender abonnieren: <b>Einstellungen › Apps › Kalender › Kalenderaccounts › Account hinzufügen › Andere › Kalenderabo hinzufügen</b> und diese Adresse einfügen:</p>
      <input type="text" readonly value="<?= e($feedUrl) ?>" aria-label="Kalender-Adresse" class="code gap-t" data-select-all>
      <p class="hint">Geheim halten – wer die Adresse kennt, sieht Namen und Zeiten.</p>
    </div></section>
  </aside>
</div>
