<?php $s = fn($k, $d = '') => e(Settings::get($k, $d)); $forms = explode(',', Settings::get('booking_forms', 'phone,video,onsite')); ?>
<div class="head"><div><p class="ref"><a href="/termine">Termine</a> › Einstellungen</p><h1>Terminbuchung</h1><p class="sub">Kunden buchen ein kostenloses Erstgespräch direkt auf <?= e(preg_replace('#^https?://#', '', SiteRenderer::siteUrl())) ?>/termin.</p></div></div>
<form method="post" class="stack narrow" data-guard><?= Csrf::field() ?>
  <section class="card"><h2>Online-Buchung</h2><div class="card__body">
    <label class="check"><input type="checkbox" name="booking_enabled" value="1"<?= Bookings::enabled() ? ' checked' : '' ?>> Online-Buchung auf der Website anbieten</label>
    <p class="hint">Danach unter Website einmal „Veröffentlichen“, damit die Buttons „Termin buchen“ erscheinen.</p>
    <div class="row gap-t">
      <div class="field"><label for="bm">Dauer (Minuten)</label><input id="bm" name="booking_minutes" type="number" min="15" max="120" step="5" value="<?= $s('booking_minutes', '30') ?>"></div>
      <div class="field"><label for="bl">Frühestens buchbar (Stunden vorher)</label><input id="bl" name="booking_lead_hours" type="number" min="0" max="168" value="<?= $s('booking_lead_hours', '24') ?>"></div>
      <div class="field"><label for="bw">Wie weit im Voraus (Wochen)</label><input id="bw" name="booking_weeks" type="number" min="1" max="12" value="<?= $s('booking_weeks', '4') ?>"></div>
    </div>
    <fieldset class="field gap-t"><legend>Gesprächsformen zur Auswahl</legend>
      <?php foreach (Bookings::FORMS as $k => $l): ?><label class="check"><input type="checkbox" name="forms[]" value="<?= $k ?>"<?= in_array($k, $forms, true) ? ' checked' : '' ?>> <?= e($l) ?><?= $k === 'video' ? ' <span class="muted">(Jitsi-Link wird automatisch verschickt)</span>' : '' ?></label><?php endforeach ?></fieldset>
    <label class="check gap-t"><input type="checkbox" name="booking_reminders" value="1"<?= Settings::get('booking_reminders', '1') === '1' ? ' checked' : '' ?>> Kunden am Vortag per Mail erinnern</label>
  </div></section>

  <?php $vb = Bookings::videoBase(); $custom = !isset(Bookings::VIDEO[$vb]); ?>
  <section class="card" id="video"><h2>Video-Anbieter <small>für Gespräche per Video</small></h2><div class="card__body">
    <fieldset class="field"><legend class="sr-only">Video-Anbieter</legend>
      <?php foreach (Bookings::VIDEO as $url => [$label, $hint]): ?>
        <label class="check check--top"><input type="radio" name="video_base" value="<?= e($url) ?>"<?= $vb === $url ? ' checked' : '' ?>> <span><b><?= e($label) ?></b><br><span class="muted"><?= e($hint) ?></span></span></label>
      <?php endforeach ?>
      <label class="check check--top"><input type="radio" name="video_base" value="custom"<?= $custom ? ' checked' : '' ?>> <span><b>Eigener Jitsi-Server</b><br><span class="muted">Adresse eines anderen Jitsi-Servers, z. B. von deinem Hoster.</span></span></label>
      <div class="field"><label for="vc" class="sr-only">Adresse des eigenen Servers</label><input id="vc" name="video_custom" type="url" placeholder="https://meet.example.de" value="<?= $custom ? e($vb) : '' ?>"></div>
    </fieldset>
    <p class="hint">Jede Buchung bekommt einen eigenen, nicht erratbaren Raum, z. B. <code><?= e(Bookings::videoRoom('beispiel')) ?></code>. Ein Wechsel gilt nur für neue Buchungen – bereits verschickte Links bleiben gültig.<br>
      <b>Wichtig:</b> Der Anbieter muss in deiner Datenschutzerklärung stehen. Nach einem Wechsel bitte den Abschnitt „Gespräche per Video“ anpassen.</p>
  </div></section>

  <section class="card"><h2>iCloud-Kalender abgleichen <small>optional</small></h2><div class="card__body">
    <p>Termine, die in deinem iCloud-Kalender schon belegt sind, werden online automatisch ausgeblendet. Die Werkbank liest nur Beginn und Ende – keine Titel, keine Inhalte.</p>
    <ol class="steps gap-t">
      <li>Auf <b>account.apple.com</b> anmelden › Anmelden und Sicherheit › <b>App-spezifische Passwörter</b> › neues Passwort „Werkbank“ erstellen.</li>
      <li>Hier deine Apple-ID (E-Mail) und dieses Passwort eintragen. Dein normales Apple-Passwort funktioniert nicht – und gehört auch nicht hierher.</li>
    </ol>
    <div class="row gap-t">
      <div class="field"><label for="cu">Apple-ID</label><input id="cu" name="caldav_user" type="email" autocomplete="off" value="<?= $s('caldav_user') ?>"></div>
      <div class="field"><label for="cp">App-spezifisches Passwort</label><input id="cp" name="caldav_pass" type="password" autocomplete="new-password" placeholder="<?= Settings::get('caldav_pass', '') !== '' ? '•••• gespeichert – leer lassen' : 'xxxx-xxxx-xxxx-xxxx' ?>"></div>
    </div>
    <div class="field"><label for="cc">Nur diese Kalender prüfen <span class="muted">(optional, mit Komma getrennt)</span></label><input id="cc" name="caldav_calendars" type="text" value="<?= $s('caldav_calendars') ?>" placeholder="leer = alle, z. B. Privat, Arbeit">
      <?php if (Settings::get('caldav_names', '') !== ''): ?><p class="hint">Gefunden: <?= $s('caldav_names') ?></p><?php endif ?></div>
    <label class="check"><input type="checkbox" name="caldav_allday" value="1"<?= Settings::get('caldav_allday', '0') === '1' ? ' checked' : '' ?>> Ganztägige Termine blockieren den ganzen Tag <span class="muted">(sonst ignoriert, z. B. Geburtstage)</span></label>
    <details class="more gap-t"><summary>Anderer Kalender als iCloud?</summary><div class="field"><label for="cl">CalDAV-Adresse</label><input id="cl" name="caldav_url" type="url" value="<?= $s('caldav_url', 'https://caldav.icloud.com') ?>"></div></details>
    <?php if (CalDav::configured()): ?><label class="check gap-t"><input type="checkbox" name="caldav_remove" value="1"> Verbindung trennen und Zugangsdaten löschen</label><?php endif ?>
    <?php if ($err = Settings::get('caldav_error', '')): ?><div class="flash flash--warn gap-t"><?= e($err) ?></div><?php endif ?>
  </div></section>

  <section class="card"><h2>Gebuchte Termine aufs iPhone</h2><div class="card__body">
    <p>Diese Adresse als Kalenderabo hinzufügen (Einstellungen › Apps › Kalender › Kalenderaccounts › Account hinzufügen › Andere › Kalenderabo):</p>
    <input type="text" readonly value="<?= e($feedUrl) ?>" class="code gap-t" aria-label="Kalender-Adresse" data-select-all>
  </div></section>
  <div class="savebar"><button class="btn" type="submit">Speichern</button></div>
</form>
