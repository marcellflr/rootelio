<?php
/** @var SiteRenderer $r */
$nav = ['/leistungen' => 'Leistungen', '/arbeitsweise' => 'Arbeitsweise', '/projekte' => 'Projekte', '/ueber-mich' => 'Über mich'];
$cur = fn($href) => $path === $href || str_starts_with($path, $href . '/');
$org = ['@context' => 'https://schema.org', '@type' => 'ProfessionalService', '@id' => $r->siteUrl . '/#studio', 'name' => 'ROOTELIO',
  'slogan' => $g['claim'], 'url' => $r->siteUrl, 'logo' => $r->siteUrl . '/logo.svg', 'image' => $r->siteUrl . '/og.png', 'email' => $g['email'],
  'founder' => ['@type' => 'Person', 'name' => $g['owner']],
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => $g['street'], 'postalCode' => trim(explode(' ', $g['city'])[0]), 'addressLocality' => trim(substr($g['city'], strpos($g['city'], ' ') ?: 0)), 'addressCountry' => 'DE'],
  'areaServed' => array_map(fn($n) => ['@type' => 'Place', 'name' => $n], ['Dillenburg', 'Haiger', 'Herborn', 'Eschenburg', 'Siegbach', 'Burbach', 'Sinn', 'Lahn-Dill-Kreis'])];
$ld = [$org];
if ($key === 'arbeitsweise') $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $c['arbeitsweise']['faq'] ?? [])];
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $r->e($meta['title']) ?></title>
<meta name="description" content="<?= $r->e($meta['description']) ?>">
<link rel="canonical" href="<?= $r->e($meta['canonical']) ?>">
<?php if ($meta['noindex'] || $r->preview): ?><meta name="robots" content="noindex, follow"><?php endif ?>
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
<link rel="icon" href="<?= $r->asset('favicon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= $r->asset('apple-touch-icon.png') ?>">
<meta property="og:type" content="website"><meta property="og:locale" content="de_DE"><meta property="og:site_name" content="ROOTELIO">
<meta property="og:title" content="<?= $r->e($meta['title']) ?>"><meta property="og:description" content="<?= $r->e($meta['description']) ?>">
<meta property="og:url" content="<?= $r->e($meta['canonical']) ?>"><meta property="og:image" content="<?= $r->e($r->siteUrl) ?>/og.png">
<meta name="twitter:card" content="summary_large_image">
<link rel="stylesheet" href="<?= $r->asset('assets/site.css') ?>">
<script src="<?= $r->asset('assets/site.js') ?>" defer></script>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<?php if ($r->preview): ?><div class="preview-bar">Vorschau – so sieht die Seite nach dem Veröffentlichen aus.</div><?php endif ?>
<a class="skip" href="#inhalt">Zum Inhalt springen</a>
<header class="nav">
  <div class="wrap nav__in">
    <a class="nav__logo" href="<?= $r->e($r->link('/')) ?>" aria-label="ROOTELIO – Startseite"><?= $r->logo() ?></a>
    <nav aria-label="Hauptnavigation"><ul class="nav__links">
      <?php foreach ($nav as $href => $label): ?><li><a href="<?= $r->e($r->link($href)) ?>"<?= $cur($href) ? ' aria-current="page"' : '' ?>><?= $r->e($label) ?></a></li><?php endforeach ?>
    </ul></nav>
    <a class="btn nav__cta" href="<?= $r->e($r->ctaHref()) ?>" data-cta data-cta-on="<?= $r->e($r->link('/termin')) ?>" data-cta-off="<?= $r->e($r->link('/kontakt')) ?>"><?= $r->e($g['cta_label']) ?></a>
    <button class="nav__toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="menu" aria-label="Menü öffnen"><span><i></i><i></i></span></button>
  </div>
  <div class="nav__panel" id="menu"><nav aria-label="Menü"><ul>
    <li><a href="<?= $r->e($r->link('/')) ?>">Start</a></li>
    <?php foreach ($nav as $href => $label): ?><li><a href="<?= $r->e($r->link($href)) ?>"><?= $r->e($label) ?></a></li><?php endforeach ?>
  </ul></nav><a class="btn" href="<?= $r->e($r->ctaHref()) ?>" data-cta data-cta-on="<?= $r->e($r->link('/termin')) ?>" data-cta-off="<?= $r->e($r->link('/kontakt')) ?>"><?= $r->e($g['cta_label']) ?></a><p class="note center" style="margin-top:10px"><?= $r->e($g['cta_note']) ?></p></div>
</header>
<main id="inhalt">
<?= $body ?>
</main>
<footer class="foot">
  <div class="wrap">
    <div class="foot__top">
      <div><a class="foot__logo" href="<?= $r->e($r->link('/')) ?>" aria-label="ROOTELIO – Startseite"><?= $r->logo() ?></a>
        <p class="foot__claim"><?= $r->e($g['claim']) ?></p><p><?= $r->e($g['footer_text']) ?></p></div>
      <nav aria-label="Seiten"><h2>Seiten</h2><ul>
        <?php foreach ($nav as $href => $label): ?><li><a href="<?= $r->e($r->link($href)) ?>"><?= $r->e($label) ?></a></li><?php endforeach ?>
        <li><a href="<?= $r->e($r->link('/kontakt')) ?>">Kontakt</a></li></ul></nav>
      <div><h2>Kontakt</h2><ul><li><?= $r->e($g['owner']) ?></li><li><a href="mailto:<?= $r->e($g['email']) ?>"><?= $r->e($g['email']) ?></a></li>
        <?php if ($g['phone']): ?><li><a href="tel:<?= $r->e(preg_replace('/[^\d+]/', '', $g['phone'])) ?>"><?= $r->e($g['phone']) ?></a></li><?php endif ?>
        <li><?= $r->e($g['city']) ?></li></ul></div>
    </div>
    <div class="foot__bottom"><p>© <?= date('Y') ?> ROOTELIO</p><ul><li><a href="<?= $r->e($r->link('/impressum')) ?>">Impressum</a></li><li><a href="<?= $r->e($r->link('/datenschutz')) ?>">Datenschutz</a></li></ul></div>
  </div>
</footer>
</body>
</html>
