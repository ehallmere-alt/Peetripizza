<?php
declare(strict_types=1);
// v19.29: customer status page from the «kinnitatud» SMS link (auth/notify-v1875.php pp1929_make_link).
// v20.35 (owner 25.12, item 50): the look of the new ordering site, address of the pizzeria, way there and phone.
// Token = unguessable 24-hour capability. No name, no phone: number, time, status only. Reads api/track-status.php.
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: default-src \'none\'; script-src \'self\'; style-src \'self\'; connect-src \'self\'; img-src \'self\'; base-uri \'none\'; frame-ancestors \'none\'; form-action \'none\'');
$token=$_GET['t']??'';
$valid=is_string($token)&&preg_match('/^([1-9][0-9]{0,6})\.[A-HJ-NP-Za-km-z2-9]{12}$/D',$token,$m);
$pappa=false;
if($valid){try{require_once __DIR__.'/auth/owner-v1847.php';$pappa=pp1848_brand((int)$m[1])==='pappa';}catch(Throwable $e){}}
$name=$pappa?'Pappa Pizza':'Peetri Pizza';$logo=$pappa?'assets/pappa-logo-96-v1848.png':'assets/peetri-logo-square-v185.png';
?><!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= $pappa?'#c8102e':'#00824a' ?>"><title>Tellimus — <?= $name ?></title><link rel="stylesheet" href="assets/tellimus-v1929.css?v=20.35.0"></head>
<body class="b-<?= $pappa?'pappa':'peetri' ?>"><main class="t29">
<header><img src="<?= $logo ?>" alt="" width="44" height="44"><strong><?= $name ?></strong></header>
<section class="card" id="t29" data-state="load" aria-live="polite">
 <p class="num" id="t29-num"></p>
 <h1 id="t29-title">Hetk…</h1>
 <p class="sub" id="t29-sub"></p>
 <ol class="steps" aria-hidden="true"><li>Kinnitatud</li><li>Valmistamisel</li><li>Valmis</li><li>Käes</li></ol>
</section>
<section class="koht" id="t29-koht" hidden>
 <p><b id="t29-nimi"></b><span id="t29-aadress"></span></p>
 <div class="nupud"><a class="tee" id="t29-tee" target="_blank" rel="noopener noreferrer" hidden>Näita teed</a><a id="t29-tel" hidden>Helista</a></div>
</section>
<p class="foot" id="t29-foot"></p>
</main><script src="assets/tellimus-v1929.js?v=20.35.0" data-token="<?= $valid?htmlspecialchars($token,ENT_QUOTES,'UTF-8'):'' ?>" defer></script></body></html>
