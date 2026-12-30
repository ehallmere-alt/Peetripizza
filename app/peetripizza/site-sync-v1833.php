<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/admin-v1890.php';require_once __DIR__.'/auth/back-v19990.php'; // v18.90: brand + one look
pp_require_login(false);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'");
$site=pp1890_pappa()?'pappapizza.ee':'peetripizza.ee';$panel=pp1890_pappa()?'ametlikus paneelis':'Peetri paneelis';
?>
<!doctype html>
<html lang="et"<?= pp1890_html_class() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Koduleht · <?= pp1890_brand_title() ?></title>
<meta name="pp-csrf" content="<?= htmlspecialchars(pp_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="assets/health-v1795.css">
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/site-sync-v1833.css?v=18.52.0">
<script src="assets/fetch-limit-v213800.js?v=21.0.40" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/teade-v214000.js?v=21.0.40" defer></script><script src="assets/site-sync-v1833.js?v=21.0.50" data-panel="<?= $panel ?>" defer></script>
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/admin-v1890.css?v=21.0.41">
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="assets/korvallehed-v215000.css?v=21.0.50">
</head>
<body>
<header class="pp19480-head"><a class="pp1828-back bk99" href="settings-pro-v1795.php"><?= pp19990_back('Halduskeskus') ?></a><?= pp19480_logo() ?></header>
<main>
<div class="eyebrow"><?= pp1890_eyebrow('HALDUSKESKUS') ?></div>
<h1>Koduleht</h1>
<p class="sub">Mida köök saadab ise lehele <?= $site ?>. Lülita sisse koos omanikuga ja vaata esimest tellimust <?= $panel ?>.</p>
<?php foreach([
 ['pp1853','Tellimused','„Alusta valmistamist”, „Valmis” ja „Üle antud” lähevad ka kodulehele.'],
 ['pp1857','Wolti kuller','„Alusta valmistamist” kutsub kulleriga tellimusele Wolti kulleri. Töötab ainult koos lülitiga „Tellimused”. Kui väljas, kutsu kuller '.$panel.'.'],
 ['pp1852','Ooteaeg','Ooteaeg köögi päises muudab aega ka kodulehel.'],
] as [$k,$n,$p]): ?>
<section class="pp1852-wait" aria-labelledby="<?= $k ?>-title">
<div>
<h2><span id="<?= $k ?>-title"><?= $n ?></span> <span class="on50" id="<?= $k ?>-state">Laen…</span></h2>
<p><?= $p ?></p>
<p class="er50" id="<?= $k ?>-err" role="alert"></p>
</div>
<button type="button" id="<?= $k ?>-toggle" aria-describedby="<?= $k ?>-title" disabled>…</button>
</section>
<?php endforeach; ?>
<section class="hero">
<div>
<small>TÄNA</small>
<h2 id="pp1833-state">Laen…</h2>
<p id="pp1833-why"></p>
</div>
<button type="button" id="refresh">Värskenda</button>
</section>
<div class="metrics">
<article><small>Vajutusi täna</small><strong id="pp1833-today">—</strong></article>
<article><small>Korras</small><strong id="pp1833-ok">—</strong></article>
<article><small>Ei läinud läbi</small><strong id="pp1833-bad">—</strong></article>
</div>
<div id="pp1833-list" class="pp1833-list" aria-live="polite"></div>
<p id="problem" role="alert"></p>
</main>
</body>
</html>
