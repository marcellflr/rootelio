<section class="section section--alt cta" aria-labelledby="cta-h">
  <div class="wrap wrap--narrow">
    <?php if ($g['portrait']['src']): ?><?= $r->img($g['portrait'], 'cta__photo') ?><?php else: ?><div class="cta__initials" aria-hidden="true"><?= $r->e($r->initials()) ?></div><?php endif ?>
    <h2 id="cta-h" class="h2 reveal"><?= $r->e($g['cta_heading']) ?></h2>
    <p class="lead reveal"><?= $r->e($g['cta_text']) ?></p>
    <div class="actions"><a class="btn" href="<?= $r->e($r->ctaHref()) ?>" data-cta data-cta-on="<?= $r->e($r->link('/kontakt')) ?>#termin" data-cta-off="<?= $r->e($r->link('/kontakt')) ?>" data-label-on="Termin buchen" data-label-off="<?= $r->e($g['cta_label']) ?>"><?= $r->e($r->booking() ? 'Termin buchen' : $g['cta_label']) ?></a>
      <a class="btn btn--ghost" href="<?= $r->e($r->link('/kontakt')) ?>#nachricht" data-booking-only<?= $r->booking() ? '' : ' hidden' ?>>Lieber schreiben</a></div>
    <p class="note" style="margin-top:12px"><?= $r->e($g['cta_note']) ?></p>
    <p class="cta__who"><?= $r->e($g['owner']) ?> · <a href="mailto:<?= $r->e($g['email']) ?>"><?= $r->e($g['email']) ?></a></p>
  </div>
</section>
