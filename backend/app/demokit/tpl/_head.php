<?php /** @var array $d @var string $v @var string $title @var string $body */ ?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="<?= e($d['colors'][0]) ?>">
<title><?= e($title) ?></title>
<link rel="stylesheet" href="demo.css?v=<?= e($v) ?>">
<link rel="stylesheet" href="theme.css?v=<?= e($v) ?>">
</head>
<body class="<?= e($body) ?>">
<nav class="demo-nav" aria-label="Demo-Ablauf"><a class="demo-nav__brand" href="konzept.html">Demo von <b>ROOTELIO</b></a><ol>
<?php $n = 0; foreach ([
    'konzept' => ['konzept.html', '', 'Konzept', '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>'],
    'website' => ['website.html', '', 'Neue Website', '<rect x="3" y="4.5" width="18" height="15" rx="2.5"/><path d="M3 9h18M6.5 6.8h.01M9 6.8h.01"/>'],
    'index' => ['./', 'is-kunde', 'Kunde', '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/>'],
    'buero' => ['buero.html', 'is-buero', 'Büro', '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'],
] as $navKey => [$href, $cls, $lab, $svg]): $n++; ?>
<li><a href="<?= $href ?>" class="<?= $cls ?>"<?= $page === $navKey ? ' aria-current="page"' : '' ?>><span class="demo-nav__n"><?= $n ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $svg ?></svg><span class="demo-nav__l"><?= $lab ?></span></a></li>
<?php endforeach ?>
</ol></nav>
