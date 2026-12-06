<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
pp_require_login(false); // 18.28: expired session → login page, not JSON
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; base-uri 'none'");
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Halduskeskus · Peetri Pizza</title>
<link rel="stylesheet" href="assets/settings-pro-v1795.css">
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
</head>
<body>
<header>
  <div class="top">
    <a class="back pp1828-back" href="dashboard.php">← Tellimused</a>
    <span class="brand">PEETRI PIZZA <b>OS</b></span>
  </div>
</header>

<main>
  <div class="eyebrow">PEETRI PIZZA</div>
  <h1>Halduskeskus</h1>
  <p class="intro">Tahvlid, serveri olek, statistika ja side Peetri Pizza saidiga.</p>


  <div class="cards">

    <a class="card" href="devices-v1795.php">
      <span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/></svg></span>
      <span class="body">
        <strong>Seadmed</strong>
        <small>Millised tahvlid ja arvutid on praegu ühenduses</small>
      </span>
      <span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>

    <a class="card" href="health-v1795.php">
      <span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l2-5 4 10 2-5h6"/></svg></span>
      <span class="body">
        <strong>Süsteemi tervis</strong>
        <small>Kas server ja failid on korras</small>
      </span>
      <span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>

    <a class="card" href="analytics-pro-v1795.php">
      <span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V12M10 20V4M16 20v-9M22 20v-5"/></svg></span>
      <span class="body">
        <strong>Statistika</strong>
        <small>Tellimused ja müük päevade ja tundide kaupa</small>
      </span>
      <span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>

    <a class="card" href="omanik.php">
      <span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/></svg></span>
      <span class="body">
        <strong>Omaniku keskus</strong>
        <small>Kõik pitseeriad ühel lehel, päeva ja nädala aruanne, pitseeriate nimekiri (omaniku parool)</small>
      </span>
      <span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>

    <a class="card" href="site-sync-v1833.php">
      <span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h14l-3-3M20 16H6l3 3"/></svg></span>
      <span class="body">
        <strong>Peetri Pizza sait</strong>
        <small>Mida „Võta vastu” ja „Valmis” saidile saadaks (proovirežiim)</small>
      </span>
      <span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>

  </div>

  <p class="note">
    Siin ei saa midagi katki teha: see leht ei muuda tellimusi ega seadeid.
  </p>
</main>
</body>
</html>
