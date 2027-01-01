<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/admin-v1890.php';require_once __DIR__.'/auth/back-v19990.php'; // v18.90: brand + one look
pp_require_login(false); // 18.28: expired session → login page, not JSON
// v21.0.61 owner 01.01: one Statistika in the kitchen. The old address (bookmark) opens it; the page below stays for ?vana=1.
if(!isset($_GET['vana'])){header('Cache-Control: no-store');header('Location: dashboard.php#statistika',true,302);exit;}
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
<title>Statistika · <?= pp1890_brand_title() ?></title>
<link rel="stylesheet" href="assets/analytics-pro-v1795.css?v=21.0.41">
<script src="assets/fetch-limit-v213800.js?v=21.0.63" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/analytics-pro-v1795.js?v=21.0.57" defer></script>
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/admin-v1890.css?v=21.0.41">
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="assets/korvallehed-v215000.css?v=21.0.50">
</head>
<body>
<header>
  <div class="top">
    <a class="pp1828-back bk99" href="settings-pro-v1795.php"><?= pp19990_back('Halduskeskus') ?></a>
    <strong class="pp19480-brand"><?= pp19480_logo() ?><span>OS</span></strong>
  </div>
</header>
<main>
  <div class="eyebrow"><?= pp1890_eyebrow('HALDUSKESKUS') ?></div>
  <h1>Statistika</h1>
  <p class="intro">Tellimused ja müük selles pitseerias</p>

  <nav class="periods" aria-label="Periood">
    <button type="button" data-period="today" class="selected">Täna</button>
    <button type="button" data-period="yesterday">Eile</button>
    <button type="button" data-period="7d">7 päeva</button>
    <button type="button" data-period="month">See kuu</button>
  </nav>

  <div id="message" role="status">Andmeid laaditakse…</div>

  <section class="metrics" aria-label="Põhinäitajad">
    <article><small>Tellimused</small><strong id="orders">—</strong><span id="comparison">—</span></article>
    <article><small>Käive</small><strong id="revenue">—</strong><span id="coverage">—</span></article>
    <article><small>Keskmine ost</small><strong id="average">—</strong></article>
    <article><small>Pitsad</small><strong id="pizzas">—</strong></article>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div><h2>Tellimused tundide lõikes</h2></div>
      <span id="peak">—</span>
    </div>
    <div class="chart" id="chart" aria-label="Tellimuste graafik"></div>
    <div class="axis"><span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span></div>
  </section>

  <p class="note">Siin on tellimused, mida see rakendus nägi. Kassa müük siia ei tule.</p>
</main>
</body>
</html>
