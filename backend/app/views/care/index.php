<?php /** @var array $sites @var array $candidates @var array $reports */ ?>
<div class="head">
  <div>
    <h1>Betreuung</h1>
    <p class="sub">Websites deiner Kunden im Blick: erreichbar, SSL, Ladezeit, Formular. Monatsberichte entstehen am Monatsanfang als Entwurf.</p>
  </div>
</div>

<div class="grid2">
  <div class="stack">
    <section class="card" aria-labelledby="sites-h">
      <h2 id="sites-h">Websites <small><?= count($sites) ?></small></h2>
      <?php if (!$sites): ?><p class="card__body empty">Noch keine Website in der Überwachung. Unten eine auswählen – oder im Projekt unter „Betreuung“ einschalten.</p><?php endif ?>
      <ul class="list">
        <?php foreach ($sites as $s): $last = $s['last']; $alerts = array_filter(explode(',', (string)$s['monitor_alert'])); ?>
        <li class="care-site">
          <div>
            <a href="/projekte/<?= (int)$s['id'] ?>"><span class="t"><?= e(LeadCheck::domain($s['live_url'])) ?></span></a>
            <?php if ($alerts): ?><?php foreach ($alerts as $a): ?><span class="badge b-alert"><?= e(Care::ALERTS[$a] ?? $a) ?></span> <?php endforeach ?>
            <?php elseif ($last): ?><span class="badge <?= $last['ok'] ? 'b-won' : 'b-open' ?>"><?= $last['ok'] ? 'läuft' : 'Fehler – wird nachgeprüft' ?></span><?php endif ?>
            <div class="m"><?= e($s['ref'] . ' · ' . ($s['c_company'] ?: $s['c_name'] ?: $s['title'])) ?></div>
            <?php if ($last): ?><div class="m">Zuletzt <?= e(ago($last['checked_at'])) ?><?= $last['ok'] ? ' · ' . e(number_format($last['ms'] / 1000, 1, ',', '')) . ' s' : ' · ' . e($last['error']) ?>
              <?= $last['ssl_days'] !== null ? ' · SSL noch ' . (int)$last['ssl_days'] . ' Tage' : '' ?>
              <?= $s['month']['uptime'] !== null ? ' · diesen Monat ' . e(number_format((float)$s['month']['uptime'], 1, ',', '')) . ' % erreichbar' : '' ?></div><?php endif ?>
          </div>
          <div class="inline">
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="project_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="do" value="check"><button class="btn btn--ghost btn--sm" type="submit">Jetzt prüfen</button></form>
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="project_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="do" value="report"><input type="hidden" name="month" value="<?= e(date('Y-m', strtotime(date('Y-m-01') . ' -1 month'))) ?>"><button class="linkbtn" type="submit">Bericht <?= e(Care::monthLabel(date('Y-m', strtotime(date('Y-m-01') . ' -1 month')))) ?></button></form>
            <form method="post" data-confirm="Überwachung für <?= e(LeadCheck::domain($s['live_url'])) ?> beenden?"><?= Csrf::field() ?><input type="hidden" name="project_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="do" value="stop"><button class="linkbtn" type="submit">beenden</button></form>
          </div>
        </li>
        <?php endforeach ?>
      </ul>
      <?php if ($candidates): ?>
      <form method="post" class="card__body inline"><?= Csrf::field() ?><input type="hidden" name="do" value="add">
        <label class="sr-only" for="add-p">Projekt</label>
        <select id="add-p" name="project_id"><?php foreach ($candidates as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['ref'] . ' · ' . LeadCheck::domain($c['live_url'])) ?></option><?php endforeach ?></select>
        <button class="btn btn--sm" type="submit">Überwachen</button>
      </form>
      <?php endif ?>
      <p class="card__body hint">Geprüft wird alle 3 Stunden über den Cron, nach einem Fehler schon nach 10 Minuten nochmal. Eine Mail kommt erst, wenn die Seite zweimal hintereinander nicht erreichbar ist, das SSL-Zertifikat in weniger als <?= Care::SSL_WARN_DAYS ?> Tagen abläuft oder das Formular verschwindet.</p>
    </section>
  </div>

  <div class="stack">
    <section class="card" aria-labelledby="rep-h">
      <h2 id="rep-h">Monatsberichte</h2>
      <?php if (!$reports): ?><p class="card__body empty">Noch keine Berichte. Am Monatsanfang lege ich für jede überwachte Website einen Entwurf an.</p><?php endif ?>
      <ul class="list">
        <?php foreach ($reports as $r): ?>
        <li><a href="/betreuung/bericht/<?= (int)$r['id'] ?>"><span class="t"><?= e(Care::monthLabel($r['month'])) ?> · <?= e(LeadCheck::domain($r['live_url'])) ?></span></a>
          <span class="badge <?= $r['status'] === 'sent' ? 'b-won' : 'b-open' ?>"><?= $r['status'] === 'sent' ? 'gesendet' : 'Entwurf' ?></span>
          <div class="m"><?= e($r['ref'] . ' · ' . $r['title']) ?><?= $r['sent_at'] ? ' · ' . e(format_date($r['sent_at'])) . ' an ' . e($r['sent_to']) : '' ?></div></li>
        <?php endforeach ?>
      </ul>
    </section>
  </div>
</div>
