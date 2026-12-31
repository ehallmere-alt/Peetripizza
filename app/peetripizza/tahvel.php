<?php
declare(strict_types=1);
/* Peetri Pizza v20.48 (167) — a new kitchen tablet opens this page from the QR code of Robinsoni OS. See auth/tahvel-qr-v204800.php. */
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/pizzeria-list-v1815.php';
require_once __DIR__.'/auth/official-v1843.php';
require_once __DIR__.'/auth/owner-v1847.php';
require_once __DIR__.'/auth/os-pass-v19750.php';
require_once __DIR__.'/auth/tahvel-qr-v204800.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
pp_start();
$k=$_POST['k']??$_GET['k']??'';$k=is_string($k)?$k:'';$err='';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if(!pp_csrf_valid(is_string($_POST['csrf']??null)?$_POST['csrf']:''))$err='csrf';
    elseif(!pp_limit_attempts()){http_response_code(429);$err='many';}
    else{$err=pp204800_qr_login($k);if($err===''){pp_limit_giveback();header('Location: /peetripizza/',true,303);exit;}}
}
$id=pp204800_qr_find($k);
$name='';if($id>0)foreach(pp1815_locations() as $l)if((int)$l['id']===$id)$name=(string)$l['name'];
if($name!=='')$name=(string)(pp1847_overrides()['names'][$id]??$name); // v21.0.54: the name given in OS
if($id>0&&$name==='')$id=0;
if($id<1&&$err==='')$err='code';
$T=['csrf'=>'Leht oli liiga kaua lahti. Vajuta uuesti.','many'=>'Liiga palju katseid. Proovi 15 minuti pärast.','code'=>'See kood enam ei kehti. Palu omanikul teha uus: Robinsoni OS, Pitseeriad, Tahvel.',
    'pass'=>'Koduleht ei võtnud salvestatud parooli vastu. Omanik peab parooli Robinsoni OS-is uuendama.','net'=>'Koduleht ei vastanud. Proovi mõne hetke pärast uuesti.'];
$pappa=$id>0&&pp1848_brand($id)==='pappa';$h=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?><!doctype html>
<html lang="et"<?= $pappa?' class="pappa"':'' ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="<?= $pappa?'#b5121b':'#00824a' ?>">
<title>Uus tahvel</title><link rel="stylesheet" href="assets/tahvel-v204800.css?v=21.0.54"></head><body><main>
<img src="assets/<?= $pappa?'pappa-logo-v1848.png':'pp-logo-square.png' ?>" alt="<?= $pappa?'Pappa Pizza':'Peetri Pizza' ?>" width="96" height="96">
<?php if($id>0): ?><h1><?= $h($name) ?></h1><p>See tahvel logib sisse selle pitseeria kööki ja jääb meelde.<span lang="ru">Планшет войдёт в кухню этой пиццерии и запомнит вход.</span><span lang="en">This tablet logs in to the kitchen of this pizzeria and stays logged in.</span></p>
<?php if($err!==''): ?><p class="err" role="alert"><?= $h($T[$err]) ?></p><?php endif; ?>
<form method="post" action="tahvel.php"><input type="hidden" name="csrf" value="<?= $h(pp_csrf()) ?>"><input type="hidden" name="k" value="<?= $h($k) ?>"><button type="submit">Logi sisse</button></form>
<?php else: ?><h1>Uus tahvel</h1><p class="err" role="alert"><?= $h($T[$err]) ?><?php if($err==='code'): ?><span lang="ru">Код больше не действует. Попроси у владельца новый.</span><span lang="en">This code no longer works. Ask the owner for a new one.</span><?php endif; ?></p><a href="/peetripizza/">Logi sisse parooliga</a><?php endif; ?>
</main></body></html>
