<?php
declare(strict_types=1);
// v19.9: a remembered kitchen tablet that could not log in this very second sees this instead of the password form.
// It tries again by itself every 8 seconds. Included from index.php only.
if(!function_exists('pp1846_pid')){http_response_code(404);exit;}
$pp1990_wpid=pp1846_pid();
$pp1990_pappa=$pp1990_wpid>0&&function_exists('pp1848_brand')&&pp1848_brand($pp1990_wpid)==='pappa';
header('Cache-Control: no-store, private');
?><!doctype html>
<html lang="et"<?= $pp1990_pappa?' class="pp1990-pappa"':'' ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta http-equiv="refresh" content="8;url=/peetripizza/">
<title>Peetri Pizza — Ühendan…</title>
<link rel="stylesheet" href="assets/relogin-v1990.css?v=19.9.0">
</head><body class="pp1990-wait">
<main class="pp1990-card" role="status">
 <img class="pp1990-logo" src="<?= $pp1990_pappa?'assets/pappa-logo-96-v1848.png':'assets/pp-logo-square.png' ?>" alt="" width="72" height="72">
 <h1>Ühendan…</h1>
 <p>Köögi töölaud avaneb ise.</p>
 <a class="pp1990-pass" href="/peetripizza/?parool=1">Logi sisse parooliga</a>
</main>
</body></html>
