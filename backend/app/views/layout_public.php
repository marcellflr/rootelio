<?php $flash = flash(); ?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'ROOTELIO') ?> · ROOTELIO</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('assets/admin.css') ?>">
</head>
<body class="public">
<main class="pub">
  <header class="pub__brand"><img src="/favicon.svg" alt=""><b>ROOTELIO</b><span>Erst verstehen. Dann entwickeln.</span></header>
  <?php if ($flash): ?><div class="flash<?= $flash['type'] === 'error' ? ' flash--error' : '' ?>" role="status"><?= e($flash['msg']) ?></div><?php endif ?>
  <?= $content ?>
</main>
<script src="<?= asset('assets/admin.js') ?>" defer></script>
</body>
</html>
