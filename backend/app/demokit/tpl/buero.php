<?php
/** @var array $d @var array $c @var string $v */
$title = 'Anfragen · Büro (Demo)';
$body = 'theme-buero';
require __DIR__ . '/_head.php';
?>
<div class="mode mode--buero" role="note"><span class="mode__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg></span><p><b>Ihre Büro-Ansicht</b><span>Nur für Sie – im echten System mit Passwort geschützt. Läuft auch auf dem Handy, z. B. unterwegs.</span></p><a class="mode__switch" href="./">Zur Kundenansicht wechseln <span aria-hidden="true">→</span></a></div>
<div class="office">
  <aside class="office__list">
    <div class="office__head">
      <h1>Anfragen</h1>
      <p><span class="dot" aria-hidden="true"></span><span data-live>Live – neue Anfragen erscheinen automatisch</span></p>
      <div class="kpis">
        <div class="kpi"><b data-k-neu>0</b><span>neu</span></div>
        <div class="kpi"><b data-k-bes>0</b><span><?= e($c['visit']['kpi']) ?></span></div>
        <div class="kpi"><b data-k-foto>0</b><span><?= $c['urgent'] ? 'Notfälle' : 'mit Fotos' ?></span></div>
      </div>
    </div>
    <div class="filters" role="group" aria-label="Filter">
      <button type="button" data-f="alle" aria-pressed="true">Alle</button>
      <button type="button" data-f="neu" aria-pressed="false">Neu</button>
      <?php foreach (array_slice($c['types'], 0, 4, true) as $key => $t): ?><button type="button" data-f="<?= e($key) ?>" aria-pressed="false"><?= e($t['label']) ?></button><?php endforeach ?>
    </div>
    <ul class="items" data-items aria-label="Anfragen"></ul>
  </aside>
  <main class="office__detail" data-detail><p class="office__empty">Wählen Sie links eine Anfrage.</p></main>
</div>
<div class="toast" role="status" aria-live="polite" data-toast hidden><span class="toast__dot" aria-hidden="true"></span><div><b data-toast-title></b><span data-toast-text></span></div></div>
<script src="demo-config.js?v=<?= e($v) ?>"></script>
<script src="qrcode.js?v=<?= e($v) ?>"></script>
<script src="store.js?v=<?= e($v) ?>"></script>
<script src="buero.js?v=<?= e($v) ?>"></script>
</body>
</html>
