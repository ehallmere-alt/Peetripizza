<?php
declare(strict_types=1);
/* Peetri Pizza v17.49 — owner's check page: are the kitchen tablets alive, is LIVE coming, which version. Read-only. */
require_once __DIR__.'/auth/bootstrap.php';require_once __DIR__.'/auth/back-v19990.php';
pp_require_login(false);
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
$loc=$_SESSION['pp_pizzeria']??null;
$name=htmlspecialchars((string)(is_array($loc)?($loc['name']??''):''),ENT_QUOTES,'UTF-8');
// v19.48: brand logo in the header (Pappa point sees its own)
$pp19480_pappa=is_array($loc)&&function_exists('pp1848_brand')&&pp1848_brand((int)($loc['id']??0))==='pappa';
?><!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#00824a"><title>Köögi kontroll — Peetri Pizza</title><link rel="stylesheet" href="assets/check-v1749.css?v=17.49.0"><link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0"><link rel="icon" type="image/png" sizes="192x192" href="assets/icon30-peetri-192-v1851.png"><link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0"></head>
<body><main class="pp1749-check">
<header class="pp19480-check"><a href="dashboard.php" class="pp1749-back bk99<?= $pp19480_pappa?' bkp':'' ?>"><?= pp19990_back('Tellimused') ?></a><div><small>Peetri Pizza · <?= $name ?></small><h1>Köögi kontroll</h1></div><?php if($pp19480_pappa): ?><img class="pp19480-logo pp19480-tile" src="assets/pappa-logo-96-v1848.png" alt="Pappa Pizza" width="44" height="44"><?php else: ?><img class="pp19480-logo" src="assets/peetri-logo-green-160-v19480.png" alt="Peetri Pizza" width="53" height="44"><?php endif; ?></header>
<section class="pp1749-sum" id="sum" aria-live="polite"><p>Laen…</p></section>
<section><h2>Tahvlid</h2><div id="list" class="pp1749-list"></div></section>
<p class="pp1749-note">Tahvel annab endast märku iga minut, kui töölaud on lahti. Siin pole tellimusi ega kliendi andmeid. Leht uueneb ise iga 30 sekundi järel.</p>
</main><script src="assets/fetch-limit-v213800.js?v=21.0.40" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/check-v1749.js?v=21.0.56"></script></body></html>
