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
?>
<!doctype html>
<html lang="et"<?= pp1890_html_class() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Peetri Pizza koduleht · Halduskeskus</title>
<meta name="pp-csrf" content="<?= htmlspecialchars(pp_csrf(), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="assets/health-v1795.css">
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/site-sync-v1833.css?v=18.52.0">
<script src="assets/fetch-limit-v213800.js?v=21.0.40" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/site-sync-v1833.js?v=20.73.0" defer></script>
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/admin-v1890.css?v=21.0.41">
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
</head>
<body>
<header><a class="pp1828-back bk99" href="settings-pro-v1795.php"><?= pp19990_back('Halduskeskus') ?></a></header>
<main>
<div class="eyebrow"><?= pp1890_eyebrow('HALDUSKESKUS') ?></div>
<h1>Peetri Pizza koduleht</h1>
<p class="sub">Siin on näha, mida rakendus saadab või saadaks peetripizza.ee lehele. Iga asi on eraldi lülitiga, algselt VÄLJAS.</p>
<section class="pp1852-wait" aria-labelledby="pp1853-title">
<div>
<small>TELLIMUSED KODULEHELE</small>
<h2 id="pp1853-title">Laen…</h2>
<p>Kui see on sees, läheb „Võta vastu” (koos ooteajaga), „Valmis” ja „Üle antud” ka peetripizza.ee lehele. Kulleriga tellimusel lähevad „Valmis” ja „Üle antud” (kullerile); „Võta vastu” läheb Wolt Drive'iga, kui allolev Wolt lüliti on sees, muidu tee see Peetri paneelis.</p>
</div>
<button type="button" id="pp1853-toggle" disabled>…</button>
</section>
<section class="pp1852-wait" aria-labelledby="pp1857-title">
<div>
<small>KULLER · WOLT DRIVE</small>
<h2 id="pp1857-title">Laen…</h2>
<p>Kui see on sees, tellib kulleriga tellimuse „Võta vastu” Wolt Drive'i kulleri nagu Peetri paneel (valmistusaeg kuni 60 min). Töötab ainult koos „Tellimused kodulehele”.</p>
</div>
<button type="button" id="pp1857-toggle" disabled>…</button>
</section>
<section class="pp1852-wait" aria-labelledby="pp1852-title">
<div>
<small>OOTEAEG KODULEHELE</small>
<h2 id="pp1852-title">Laen…</h2>
<p id="pp1852-why">Kui see on sees, muudab Ooteaeg köögi päises ka aega peetripizza.ee lehel. Köögi valikud 15–60 min on kõik ka kodulehel olemas.</p>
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
<p class="footnote">Lülita sisse koos omanikuga ja kontrolli esimest tellimust Peetri paneelis.</p>
</main>
</body>
</html>
