<section class="page-head"><div class="wrap"><p class="eyebrow">Erstgespräch</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead"><?= $r->e($p['lead']) ?></p></div></section>
<section class="section section--alt book-sec"><div class="wrap">
  <div class="book" data-booking data-contact-url="<?= $r->e($r->link('/kontakt')) ?>" data-mail="<?= $r->e($g['email']) ?>">
    <noscript><p class="lead">Für die Online-Buchung brauchst du JavaScript. Schreib mir alternativ über das <a href="<?= $r->e($r->link('/kontakt')) ?>">Kontaktformular</a>.</p></noscript>

    <div class="book__loading" data-step="loading"><p class="note">Freie Termine werden geladen …</p></div>

    <div class="book__empty tile" data-step="empty" hidden><p><?= $r->e($p['empty_text']) ?></p><p><a class="btn" href="<?= $r->e($r->link('/kontakt')) ?>">Zum Kontaktformular</a></p></div>

    <div data-step="pick" hidden>
      <p class="alert" role="alert" data-pick-status hidden></p>
      <h2 class="h3 book__h">1. Wähle einen Tag</h2>
      <div class="book__days" role="tablist" aria-label="Tage mit freien Terminen" data-days></div>
      <h2 class="h3 book__h">2. Wähle eine Uhrzeit</h2>
      <div class="book__times" data-times aria-live="polite"></div>
    </div>

    <form class="form tile book__form" data-step="form" hidden novalidate>
      <div class="book__chosen"><div><p class="note">Dein Termin</p><p class="book__when" data-chosen></p></div><button class="book__change" type="button" data-change>Ändern</button></div>
      <div class="alert" role="alert" hidden data-status></div>
      <fieldset class="field"><legend>Wie wollen wir sprechen?</legend><div class="choices" data-forms></div><p class="err" data-error="form"></p></fieldset>
      <div class="field"><label for="b-name">Dein Name</label><input id="b-name" name="name" type="text" autocomplete="name" required maxlength="120"><p class="err" data-error="name"></p></div>
      <div class="field"><label for="b-company">Unternehmen <span class="opt">(optional)</span></label><input id="b-company" name="company" type="text" autocomplete="organization" maxlength="150"></div>
      <div class="field"><label for="b-email">E-Mail-Adresse <span class="opt">(für die Bestätigung)</span></label><input id="b-email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="190"><p class="err" data-error="email"></p></div>
      <div class="field" data-for-form="phone"><label for="b-phone">Telefonnummer <span class="opt" data-phone-opt>(optional)</span></label><input id="b-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="40"><p class="err" data-error="phone"></p></div>
      <div class="field" data-for-form="onsite" hidden><label for="b-address">Wo soll ich hinkommen?</label><textarea id="b-address" name="address" rows="2" autocomplete="street-address" maxlength="300" placeholder="Straße Nr., PLZ Ort"></textarea><p class="err" data-error="address"></p></div>
      <div class="field"><label for="b-message">Worum geht es? <span class="opt">(optional)</span></label><textarea id="b-message" name="message" rows="4" maxlength="3000" placeholder="<?= $r->e($p['message_placeholder']) ?>"></textarea></div>
      <div class="hp" aria-hidden="true"><label for="b-website">Website</label><input id="b-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <div class="stack-s"><button class="btn" type="submit" data-submit>Termin verbindlich buchen</button>
        <p class="note">Kostenlos und unverbindlich. Ich nutze deine Angaben nur für dieses Gespräch und ein mögliches Projekt. Mehr dazu in der <a href="<?= $r->e($r->link('/datenschutz')) ?>">Datenschutzerklärung</a>.</p></div>
    </form>

    <div class="tile book__done" data-step="done" hidden tabindex="-1">
      <h2 class="h3"><?= $r->e($p['success_title']) ?></h2>
      <p class="book__when" data-done-when></p>
      <p data-done-how></p>
      <p><?= $r->e($p['success_text']) ?></p>
      <p><a class="btn btn--ghost" href="#" data-ics download="termin-rootelio.ics">In meinen Kalender eintragen</a></p>
    </div>

    <div class="tile book__cancel" data-step="cancel" hidden>
      <h2 class="h3" data-cancel-title>Termin absagen</h2>
      <p class="book__when" data-cancel-when></p>
      <form class="form" data-cancel-form novalidate>
        <div class="field"><label for="b-reason">Magst du kurz sagen, warum? <span class="opt">(optional)</span></label><textarea id="b-reason" name="reason" rows="3" maxlength="1000"></textarea></div>
        <div class="actions"><button class="btn" type="submit">Termin absagen</button><a class="more" href="<?= $r->e($r->link('/termin')) ?>">Doch nicht – neuen Termin suchen</a></div>
      </form>
      <p data-cancel-msg hidden></p>
    </div>
  </div>
</div></section>
