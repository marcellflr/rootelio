<?php /** Summenblock. Erwartet $doc (net_total, tax_total, gross_total, tax_mode, ggf. deductions, amount_due) */ ?>
<dl class="totals">
  <?php if ($doc['tax_mode'] !== 'small'): ?>
    <dt>Summe netto</dt><dd><?= e(Docs::money((float)$doc['net_total'])) ?></dd>
    <dt>zzgl. <?= e($doc['tax_mode']) ?> % USt.</dt><dd><?= e(Docs::money((float)$doc['tax_total'])) ?></dd>
  <?php endif ?>
  <dt>Gesamtbetrag</dt><dd<?= empty($doc['deductions']) ? ' class="totals__main"' : '' ?>><?= e(Docs::money((float)$doc['gross_total'])) ?></dd>
  <?php foreach ($doc['deductions'] ?? [] as $x): ?><dt><?= e($x['label']) ?></dt><dd>– <?= e(Docs::money(abs((float)$x['amount']))) ?></dd><?php endforeach ?>
  <?php if (!empty($doc['deductions'])): ?><dt>Noch zu zahlen</dt><dd class="totals__main"><?= e(Docs::money((float)$doc['amount_due'])) ?></dd><?php endif ?>
</dl>
<?php if ($doc['tax_mode'] === 'small'): ?><p class="hint"><?= !empty($public) ? 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet (Kleinunternehmerregelung).' : 'Kleinunternehmer: Auf dem Beleg steht automatisch der Hinweis nach § 19 UStG.' ?></p><?php endif ?>
