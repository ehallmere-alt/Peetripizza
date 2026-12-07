<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
pp_require_login(false);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'none'");
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Peetri Pizza sait · Halduskeskus</title>
<meta name="pp-csrf" content="<?= htmlspecialchars(pp_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="assets/health-v1795.css">
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/site-sync-v1833.css?v=18.52.0">
<script src="assets/site-sync-v1833.js?v=18.52.0" defer></script>
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
</head>
<body>
<header><a class="pp1828-back" href="settings-pro-v1795.php">← Halduskeskus</a></header>
<main>
<div class="eyebrow">PEETRI PIZZA · HALDUSKESKUS</div>
<h1>Peetri Pizza sait</h1>
<p class="sub">Proovirežiim. „Võta vastu” ja „Valmis” ei muuda saidil midagi. Siin on näha, mida rakendus saadaks, kui saatmine oleks sees.</p>
<section class="pp1852-wait" aria-labelledby="pp1852-title">
<div>
<small>OOTEAEG SAIDILE</small>
<h2 id="pp1852-title">Laen…</h2>
<p id="pp1852-why">Kui see on sees, muudab Ooteaeg köögi päises ka aega peetripizza.ee lehel. Saidil on valikud 10, 15, 20, 30, 40, 50, 60 … 90 min; 45 min jääb ainult kööki.</p>
</div>
<button type="button" id="pp1852-toggle" disabled>…</button>
</section>
<section class="hero">
<div>
<small>OLEK</small>
<h2 id="pp1833-state">Laen…</h2>
<p id="pp1833-why"></p>
</div>
<button type="button" id="refresh">↻ Värskenda</button>
</section>
<div class="metrics">
<article><small>Täna proove</small><strong id="pp1833-today">—</strong></article>
<article><small>Saaks saata</small><strong id="pp1833-ok">—</strong></article>
<article><small>Ei sobiks</small><strong id="pp1833-bad">—</strong></article>
</div>
<div id="pp1833-list" class="pp1833-list" aria-live="polite"></div>
<p id="problem" role="alert"></p>
<p class="footnote">„Võta vastu” ja „Valmis” saatmine lülitatakse sisse ainult koos omanikuga, pärast ühte testtellimust. Ooteaja lülitit saab muuta siin.</p>
</main>
</body>
</html>
