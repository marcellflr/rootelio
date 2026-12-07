<div class="head">
  <div><h1>Akquise</h1><p class="sub">Betriebe, die du von dir aus ansprichst – vom Website-Check bis zum Gespräch.</p></div>
  <div class="inline"><a class="btn btn--ghost" href="/akquise/vorlagen">Vorlagen &amp; Sperrliste</a><a class="btn" href="/akquise/neu">Lead anlegen</a></div>
</div>

<?php if ($dueList): ?>
<section class="card lead-due" aria-labelledby="due-h">
  <h2 id="due-h">Heute dran <small><?= count($dueList) ?></small></h2>
  <ul class="list"><?php foreach ($dueList as $d): ?>
    <li><a href="/akquise/<?= (int)$d['lead']['id'] ?>"><span class="t"><?= e($d['lead']['company']) ?></span></a>
      <div class="m"><span class="lead-flag lead-flag--<?= e($d['kind']) ?>"><?= e($d['why']) ?></span></div></li>
  <?php endforeach ?></ul>
</section>
<?php endif ?>

<form class="filters" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Suche: Betrieb, Ort, Branche, LD-…" aria-label="Suche">
  <button class="btn btn--ghost btn--sm" type="submit">Suchen</button>
  <?php if ($q !== ''): ?><a class="btn btn--ghost btn--sm" href="/akquise">Zurücksetzen</a><?php endif ?>
</form>

<div class="board" data-board>
  <?php foreach ($cols as $stage => $items): ?>
  <section class="board__col" data-stage="<?= e($stage) ?>" aria-label="<?= e(Leads::STAGES[$stage]) ?>">
    <h2 class="board__head"><?= e(Leads::STAGES[$stage]) ?> <small><?= count($items) ?></small></h2>
    <div class="board__cards">
      <?php foreach ($items as $l): $flags = $due[(int)$l['id']] ?? []; ?>
      <article class="lead-card" draggable="true" data-lead="<?= (int)$l['id'] ?>">
        <a class="lead-card__title" href="/akquise/<?= (int)$l['id'] ?>"><?= e($l['company']) ?></a>
        <p class="lead-card__meta"><?= e(trim($l['trade'] . ' · ' . $l['city'], ' ·') ?: $l['ref']) ?></p>
        <?php if ($flags || $l['blocked'] || ($l['demo_online_at'] && !$l['demo_deleted_at'])): ?><p class="lead-card__flags">
          <?php foreach ($flags as $f): ?><span class="lead-flag lead-flag--<?= e($f['kind']) ?>"><?= e(['followup' => 'Nachfassen', 'answer' => 'Antwort da', 'demo' => 'Demo löschen'][$f['kind']]) ?></span><?php endforeach ?>
          <?php if ($l['demo_online_at'] && !$l['demo_deleted_at']): ?><span class="lead-flag">Demo online</span><?php endif ?>
          <?php if ($l['blocked']): ?><span class="lead-flag lead-flag--block">Sperrliste</span><?php endif ?>
        </p><?php endif ?>
        <form method="post" action="/akquise/<?= (int)$l['id'] ?>" class="lead-card__move">
          <?= Csrf::field() ?><input type="hidden" name="do" value="stage"><input type="hidden" name="from" value="board"><input type="hidden" name="q" value="<?= e($q) ?>">
          <label class="sr-only" for="st<?= (int)$l['id'] ?>">Spalte für <?= e($l['company']) ?></label>
          <select id="st<?= (int)$l['id'] ?>" name="stage" data-autosubmit data-stage-select>
            <?php foreach (Leads::STAGES as $k => $lab): ?><option value="<?= e($k) ?>"<?= $k === $l['stage'] ? ' selected' : '' ?>><?= e($lab) ?></option><?php endforeach ?>
          </select>
          <noscript><button class="btn btn--ghost btn--sm" type="submit">Verschieben</button></noscript>
        </form>
      </article>
      <?php endforeach ?>
      <?php if (!$items): ?><p class="board__empty">–</p><?php endif ?>
    </div>
  </section>
  <?php endforeach ?>
</div>
<p class="hint">Karten per Ziehen verschieben oder über das Auswahlfeld. „Gespräch“ legt automatisch ein Ticket an, „Kein Interesse“ setzt den Betrieb auf die Sperrliste.</p>

<details class="card gap-t"<?= $showDropped ? ' open' : '' ?>>
  <summary class="card__head">Ablage: Kein Interesse <small><?= count($dropped) ?></small></summary>
  <?php if (!$dropped): ?><p class="empty">Noch nichts abgelegt.</p><?php else: ?>
  <ul class="list"><?php foreach ($dropped as $l): ?>
    <li><a href="/akquise/<?= (int)$l['id'] ?>"><span class="t"><?= e($l['company']) ?></span></a>
      <div class="m"><?= e(trim($l['trade'] . ' · ' . $l['city'], ' ·')) ?> · zuletzt <?= e(ago($l['last_activity_at'])) ?><?= $l['blocked'] ? ' · Sperrliste' : '' ?></div></li>
  <?php endforeach ?></ul><?php endif ?>
</details>
