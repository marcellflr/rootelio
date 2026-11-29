<section class="section"><div class="wrap contact">
  <div class="contact__intro"><p class="eyebrow">Kontakt</p><h1 class="h1"><?= $r->e($p['title']) ?></h1><p class="lead" style="margin-top:20px"><?= $r->e($p['lead']) ?></p>
    <div class="contact__booking" id="termin" data-booking-wrap hidden>
      <h2 class="h3">Such dir gleich einen Termin aus.</h2>
      <p class="note">Kostenloses Erstgespräch, etwa 30 Minuten – am Telefon, per Video oder vor Ort. Lieber erst schreiben? Das Formular ist <span class="only-wide">rechts</span><span class="only-narrow">unten</span>.</p>
      <?php $bookingOptional = true; require __DIR__ . '/_booking.php'; ?>
    </div>
    <div class="person"><?php if ($g['portrait']['src']): ?><?= $r->img($g['portrait']) ?><?php else: ?><div class="cta__initials" aria-hidden="true"><?= $r->e($r->initials()) ?></div><?php endif ?>
      <div><p style="font-weight:600"><?= $r->e($g['owner']) ?></p><a href="mailto:<?= $r->e($g['email']) ?>"><?= $r->e($g['email']) ?></a><?php if ($g['phone']): ?><br><a href="tel:<?= $r->e(preg_replace('/[^\d+]/', '', $g['phone'])) ?>"><?= $r->e($g['phone']) ?></a><?php endif ?></div></div></div>
  <form class="form" id="nachricht" method="post" action="/api/kontakt.php" novalidate data-contact data-mail="<?= $r->e($g['email']) ?>">
    <div class="alert" role="alert" hidden data-status></div>
    <div class="field"><label for="f-name">Dein Name</label><input id="f-name" name="name" type="text" autocomplete="name" required maxlength="120" aria-describedby="e-name"><p class="err" id="e-name" data-error="name"></p></div>
    <div class="field"><label for="f-company">Unternehmen <span class="opt">(optional)</span></label><input id="f-company" name="company" type="text" autocomplete="organization" maxlength="160"></div>
    <div class="field"><label for="f-email">E-Mail-Adresse</label><input id="f-email" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="200" aria-describedby="e-email"><p class="err" id="e-email" data-error="email"></p></div>
    <div class="field"><label for="f-phone">Telefonnummer <span class="opt">(optional – falls du lieber telefonierst)</span></label><input id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="40" aria-describedby="e-phone"><p class="err" id="e-phone" data-error="phone"></p></div>
    <fieldset class="field"><legend>Worum geht’s ungefähr? <span class="opt">(optional)</span></legend>
      <div class="choices"><?php foreach ($p['topics'] as $t): ?><label class="choice"><input type="radio" name="topic" value="<?= $r->e($t) ?>"><span><?= $r->e($t) ?></span></label><?php endforeach ?></div></fieldset>
    <div class="field"><label for="f-message">Was beschäftigt dich?</label><textarea id="f-message" name="message" rows="6" required minlength="10" maxlength="5000" aria-describedby="e-message" placeholder="<?= $r->e($p['message_placeholder']) ?>"></textarea><p class="err" id="e-message" data-error="message"></p></div>
    <div class="hp" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="started" value="" data-started>
    <div class="stack-s"><button class="btn" type="submit" data-submit>Nachricht senden</button>
      <p class="note">Ich nutze deine Angaben nur, um deine Anfrage zu beantworten. Mehr dazu in der <a href="<?= $r->e($r->link('/datenschutz')) ?>">Datenschutzerklärung</a>.</p></div>
  </form>
</div></section>
