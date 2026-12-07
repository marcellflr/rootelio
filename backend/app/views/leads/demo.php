<?php
/** @var array $l @var ?array $demo @var ?array $d @var array $images @var string $guess @var bool $dirOk */
$lid = (int)$l['id'];
$presets = DemoKit::labels();
$val = fn(string $k) => e($d[$k] ?? '');
?>
<div class="head">
  <div>
    <p class="ref"><a href="/akquise/<?= $lid ?>"><?= e($l['ref']) ?> · <?= e($l['company']) ?></a></p>
    <h1>Demo-Generator</h1>
    <p class="sub">Konzept, Website-Entwurf, Kundenansicht und Büro – aus einer Vorlage, unter <?= e(preg_replace('#^https?://#', '', SiteRenderer::siteUrl())) ?>/demo/…</p>
  </div>
  <?php if ($demo && $demo['status'] === 'online'): ?><a class="btn btn--sage" href="<?= e(DemoKit::url($demo)) ?>" target="_blank" rel="noopener">Demo öffnen ↗</a><?php endif ?>
</div>

<?php if (!$dirOk): ?><div class="flash flash--error">Der Ordner der Website wurde nicht gefunden – Veröffentlichen geht erst, wenn in app/config.php „website_root“ stimmt.</div><?php endif ?>

<?php if (!$demo): ?>
<form method="post" class="card">
  <h2>Vorlage wählen</h2>
  <div class="card__body stack-form"><?= Csrf::field() ?><input type="hidden" name="do" value="create">
    <div class="tabs tabs--radio" role="radiogroup" aria-label="Vorlage">
      <?php foreach ($presets as $k => $lab): ?><label><input type="radio" name="preset" value="<?= e($k) ?>"<?= $k === $guess ? ' checked' : '' ?>><?= e($lab) ?></label><?php endforeach ?>
    </div>
    <p class="hint">Betriebsdaten und Website-Check übernehme ich aus dem Lead. Alles lässt sich danach anpassen.</p>
    <div><button class="btn" type="submit">Demo anlegen</button></div>
  </div>
</form>
<?php else:
  $online = $demo['status'] === 'online';
  $isHandwerk = $d['preset'] === 'handwerk';
  $cfg = DemoKit::config($d);
?>
<div class="flash<?= $online ? '' : ' flash--warn' ?>" role="status">
  <?php if ($online): ?>Online seit <?= e(format_date((string)$demo['deployed_at'])) ?> · <a href="<?= e(DemoKit::url($demo)) ?>" target="_blank" rel="noopener"><?= e(DemoKit::url($demo)) ?></a><?= strtotime((string)$demo['updated_at']) > strtotime((string)$demo['deployed_at']) + 2 ? ' · <b>Änderungen noch nicht veröffentlicht</b>' : '' ?>
  <?php elseif ($demo['status'] === 'deleted'): ?>Gelöscht am <?= e(format_date((string)$demo['deleted_at'])) ?>. Mit „Veröffentlichen“ kommt sie wieder online.
  <?php else: ?>Noch nicht veröffentlicht.<?php endif ?>
</div>

<form method="post" class="card" aria-labelledby="preset-h">
  <h2 id="preset-h">Vorlage <small><?= e($presets[$d['preset']]) ?></small></h2>
  <div class="card__body inline"><?= Csrf::field() ?><input type="hidden" name="do" value="preset">
    <label class="sr-only" for="preset">Vorlage wechseln</label>
    <select id="preset" name="preset"><?php foreach ($presets as $k => $lab): ?><option value="<?= e($k) ?>"<?= $k === $d['preset'] ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach ?></select>
    <button class="btn btn--ghost btn--sm" type="submit" data-confirm-click="Vorlage wechseln? Überschriften, Texte, Fragen und Farben werden durch die der neuen Vorlage ersetzt.">Vorlage wechseln</button>
  </div>
</form>

<form method="post" enctype="multipart/form-data" class="stack gap-t"><?= Csrf::field() ?><input type="hidden" name="do" value="save">
<div class="grid2">
  <div class="stack">
    <section class="card" aria-labelledby="betrieb-h">
      <h2 id="betrieb-h">Betrieb</h2>
      <div class="card__body stack-form">
        <div class="row">
          <div><label for="company">Name *</label><input id="company" name="company" type="text" value="<?= $val('company') ?>" required></div>
          <div><label for="tagline">Zusatz</label><input id="tagline" name="tagline" type="text" value="<?= $val('tagline') ?>" placeholder="z. B. Dachdeckermeisterbetrieb"></div>
        </div>
        <div class="row">
          <div><label for="city">Ort</label><input id="city" name="city" type="text" value="<?= $val('city') ?>"></div>
          <div><label for="phone">Telefon</label><input id="phone" name="phone" type="tel" value="<?= $val('phone') ?>"></div>
          <div><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= $val('email') ?>"></div>
        </div>
        <div class="row">
          <div><label for="address">Adresse <small>(für die Fußzeile)</small></label><input id="address" name="address" type="text" value="<?= $val('address') ?>" placeholder="Straße 1, 12345 Ort"></div>
          <div><label for="owner">Inhaber/in</label><input id="owner" name="owner" type="text" value="<?= $val('owner') ?>"></div>
        </div>
        <div class="field"><label for="signoff">Gruß unter Antworten im Büro</label><textarea id="signoff" name="signoff" rows="2"><?= $val('signoff') ?></textarea></div>
        <fieldset class="field"><legend>Farben</legend>
          <div class="row demo-colors">
            <?php foreach (['Hauptfarbe (dunkel)', 'Akzent', 'Knöpfe'] as $i => $lab): ?>
              <label><input type="color" name="colors[]" value="<?= e($d['colors'][$i]) ?>"> <?= e($lab) ?></label>
            <?php endforeach ?>
          </div>
          <p class="hint">Am besten aus dem Logo oder der heutigen Website übernehmen.</p>
        </fieldset>
      </div>
    </section>

    <section class="card" aria-labelledby="img-h">
      <h2 id="img-h">Bilder <small>optional</small></h2>
      <div class="card__body stack-form">
        <?php foreach (DemoKit::IMAGES as $role => [$lab]): $img = $images[$role] ?? null; ?>
          <div class="demo-img">
            <?php if ($img): ?><img src="/dateien/<?= (int)$img['id'] ?>" alt="" width="64" height="64"><?php else: ?><span class="demo-img__none" aria-hidden="true">–</span><?php endif ?>
            <div>
              <label for="img_<?= $role ?>"><?= e($lab) ?></label>
              <input id="img_<?= $role ?>" name="img_<?= $role ?>" type="file" accept="image/jpeg,image/png,image/webp">
              <?php if ($img): ?><label class="check"><input type="checkbox" name="remove_img[]" value="<?= $role ?>"> entfernen</label><?php endif ?>
            </div>
          </div>
        <?php endforeach ?>
        <p class="hint">Nur Bilder verwenden, die du zeigen darfst – z. B. von der heutigen Website des Betriebs. Ohne Titelbild zeigt der Entwurf einen Platzhalter.</p>
      </div>
    </section>

    <section class="card" aria-labelledby="types-h">
      <h2 id="types-h">Anfragearten</h2>
      <div class="card__body stack-form">
        <?php if ($isHandwerk): ?>
          <div class="field"><label for="type_lines">Eine pro Zeile: Titel | kurze Beschreibung (max. 6)</label><textarea id="type_lines" name="type_lines" rows="5" data-autogrow><?= $val('type_lines') ?></textarea></div>
          <label class="check"><input type="checkbox" name="urgent" value="1"<?= !empty($d['urgent']) ? ' checked' : '' ?>> Notfall-Meldung anbieten (steht dann ganz oben)</label>
        <?php else: ?><input type="hidden" name="urgent" value="<?= !empty($d['urgent']) ? '1' : '' ?>"><?php endif ?>
        <ul class="list">
          <?php foreach ($cfg['types'] as $k => $t): ?><li><span class="t"><?= e($t['title']) ?><?= $k === $cfg['urgent'] ? ' · Notfall' : '' ?></span><div class="m"><?= e(implode(' · ', array_column($t['q'], 'k'))) ?></div></li><?php endforeach ?>
        </ul>
        <?php if (!$isHandwerk): ?><p class="hint">Fragen und Anfragearten kommen aus der Vorlage „<?= e($presets[$d['preset']]) ?>“.</p><?php endif ?>
      </div>
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="konzept-h">
      <h2 id="konzept-h">Konzept</h2>
      <div class="card__body stack-form">
        <div class="field"><label for="headline">Überschrift</label><input id="headline" name="headline" type="text" value="<?= $val('headline') ?>"></div>
        <div class="field"><label for="intro">Einleitung</label><textarea id="intro" name="intro" rows="3" data-autogrow><?= $val('intro') ?></textarea></div>
        <div class="field"><label for="good">Was schon gut ist – eine Zeile pro Punkt</label><textarea id="good" name="good" rows="3" data-autogrow><?= $val('good') ?></textarea></div>
        <div class="field"><label for="findings">Was Anfragen kostet – eine Zeile pro Punkt</label><textarea id="findings" name="findings" rows="5" data-autogrow><?= $val('findings') ?></textarea>
          <p class="hint">Vorausgefüllt aus dem Website-Check<?= $l['checked_at'] ? ' vom ' . e(format_date($l['checked_at'])) : ' (noch keiner gelaufen)' ?>. Konkret und freundlich formulieren – das liest der Inhaber.</p></div>
        <div class="field"><label for="questions">Fragen an den Betrieb – eine pro Zeile</label><textarea id="questions" name="questions" rows="4" data-autogrow><?= $val('questions') ?></textarea></div>
      </div>
    </section>

    <section class="card" aria-labelledby="ws-h">
      <h2 id="ws-h">Website-Entwurf</h2>
      <div class="card__body stack-form">
        <div class="field"><label for="domain">Adresse in der Browserleiste</label><input id="domain" name="domain" type="text" value="<?= $val('domain') ?>" placeholder="beispiel.de"></div>
        <div class="field"><label for="hero_title">Große Überschrift</label><input id="hero_title" name="hero_title" type="text" value="<?= $val('hero_title') ?>"></div>
        <div class="field"><label for="hero_lead">Text darunter</label><textarea id="hero_lead" name="hero_lead" rows="2" data-autogrow><?= $val('hero_lead') ?></textarea></div>
        <div class="field"><label for="services">Leistungen – eine pro Zeile: Titel | Text</label><textarea id="services" name="services" rows="5" data-autogrow><?= $val('services') ?></textarea></div>
        <div class="field"><label for="review">Echte Bewertung <small>(optional, nur wörtlich übernehmen)</small></label><textarea id="review" name="review" rows="2" data-autogrow><?= $val('review') ?></textarea></div>
        <div class="field"><label for="review_name">Name unter der Bewertung</label><input id="review_name" name="review_name" type="text" value="<?= $val('review_name') ?>"></div>
        <div class="field"><label for="about">Über uns</label><textarea id="about" name="about" rows="3" data-autogrow><?= $val('about') ?></textarea></div>
      </div>
    </section>

    <section class="card" aria-labelledby="pub-h">
      <h2 id="pub-h">Veröffentlichen</h2>
      <div class="card__body stack-form">
        <div class="field"><label for="slug">Ordnername</label>
          <div class="unit-input"><span><?= e(preg_replace('#^https?://#', '', SiteRenderer::siteUrl())) ?>/demo/</span><input id="slug" name="slug" type="text" value="<?= e($demo['slug']) ?>" pattern="[a-z0-9\-]+"<?= $online ? ' readonly' : '' ?>></div>
          <p class="hint">Nicht in Suchmaschinen (noindex). <?= $online ? 'Zum Umbenennen erst offline nehmen.' : '' ?></p></div>
        <div class="inline">
          <button class="btn" type="submit" name="go" value="deploy"<?= $dirOk ? '' : ' disabled' ?>><?= $online ? 'Speichern & neu veröffentlichen' : 'Speichern & veröffentlichen' ?></button>
          <button class="btn btn--ghost" type="submit" name="go" value="save">Nur speichern</button>
        </div>
        <p class="hint">Beim Veröffentlichen werden die Beispielanfragen im Büro zurückgesetzt.</p>
      </div>
    </section>
  </div>
</div>
</form>

<?php if ($online): ?>
<form method="post" class="card card__body inline gap-t" data-confirm="Demo-Ordner jetzt vom Webspace löschen? Die Einstellungen bleiben hier gespeichert."><?= Csrf::field() ?><input type="hidden" name="do" value="remove">
  <span>Kein Interesse oder Gespräch vorbei?</span> <button class="btn btn--danger btn--sm" type="submit">Demo-Ordner löschen</button>
</form>
<?php endif ?>
<?php endif ?>
