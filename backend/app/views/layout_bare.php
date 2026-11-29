<?php $flash = flash(); ?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Werkbank') ?> · ROOTELIO Werkbank</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
</head>
<body>
<main class="bare">
  <div class="bare__box<?= !empty($wide) ? ' bare__box--wide' : '' ?>">
    <div class="bare__brand"><img src="/favicon.svg" alt=""><div class="bare__word"><b>ROOTELIO</b><span>Werkbank</span></div></div>
    <?php if ($flash): ?><div class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif ?>
    <?= $content ?>
  </div>
</main>
</body>
</html>
