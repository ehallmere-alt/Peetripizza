<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/admin-v1890.php';require_once __DIR__.'/auth/back-v19990.php'; // v18.90: brand + one look
pp_require_login(false); // 18.28: expired session → login page, not JSON
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'");
?>
<!doctype html>
<html lang="et"<?= pp1890_html_class() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Süsteemi tervis · <?= pp1890_brand_title() ?></title>
<link rel="stylesheet" href="assets/health-v1795.css">
<script src="assets/fetch-limit-v213800.js?v=21.0.57" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/health-v1795.js?v=21.0.57" defer></script>
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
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
<h1>Süsteemi tervis</h1>
<p class="sub">Kas server ja failid on korras. Kontroll käib iga minut ise.</p>
<section class="hero">
<div>
<small>OLEK</small>
<h2 id="overall">Kontrollin süsteemi…</h2>
<p id="pp1828-why"></p>
<p id="updated">Andmeid laaditakse</p>
</div>
<button type="button" id="refresh">Kontrolli kohe</button>
</section>
<details class="pp1828-tech"><summary>Tehniline info</summary>
<div class="metrics">
<article><small>Korras</small><strong id="okCount">—</strong></article>
<article><small>Hoiatused</small><strong id="warnCount">—</strong></article>
<article><small>Vead</small><strong id="errorCount">—</strong></article>
</div>
<div id="checks" class="checks"></div>
</details>
<p id="problem" role="alert"></p>
<p class="footnote">See leht ainult vaatab, midagi ei muuda.</p>
</main>
</body>
</html>
