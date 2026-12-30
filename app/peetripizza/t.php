<?php
declare(strict_types=1);
// v19.29: customer status page from the «kinnitatud» SMS link (auth/notify-v1875.php pp1929_make_link).
// v20.37 (owner 25.12, item 50): the look of the new ordering site, address of the pizzeria, way there and phone.
// Token = unguessable 24-hour capability. No name, no phone: number, time, status only. Reads api/track-status.php.
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: default-src \'none\'; script-src \'self\'; style-src \'self\'; connect-src \'self\'; img-src \'self\'; base-uri \'none\'; frame-ancestors \'none\'; form-action \'none\'');
$token=$_GET['t']??'';
$valid=is_string($token)&&preg_match('/^([1-9][0-9]{0,6})\.[A-HJ-NP-Za-km-z2-9]{12}$/D',$token,$m);
$pappa=false;$kkk=false; // v20.55 (195): link only when an answer is confirmed
if($valid){try{require_once __DIR__.'/auth/owner-v1847.php';$pappa=pp1848_brand((int)$m[1])==='pappa';foreach(['owner-more-v1881','os-kkk-v205500'] as $f)require_once __DIR__.'/auth/'.$f.'.php';$kkk=(bool)pp205500_public($pappa?'pappa':'peetri');}catch(Throwable $e){}}
// v21.0.41: three languages, as on the menu and the questions: ?l=, else the language of the phone, else Estonian
$l=is_string($_GET['l']??null)?$_GET['l']:'';if(!in_array($l,['et','ru','en'],true)){$l='et';foreach(explode(',',strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??''))) as $x){$x=substr(trim($x),0,2);if(in_array($x,['et','ru','en'],true)){$l=$x;break;}}}
$T=['et'=>['Tellimus','Hetk…',['Kinnitatud','Valmistamisel','Valmis','Käes'],'Kuidas maitses?','tärni 5-st','Üks sõna','Näita teed','Helista','Korduvad küsimused'],
    'ru'=>['Заказ','Секунду…',['Принят','Готовится','Готов','Выдан'],'Понравилась пицца?','звёзд из 5','Одно слово','Маршрут','Позвонить','Частые вопросы'],
    'en'=>['Order','One moment…',['Confirmed','In the kitchen','Ready','Picked up'],'How was your pizza?','stars out of 5','One word','Directions','Call','Common questions']][$l];
$name=$pappa?'Pappa Pizza':'Peetri Pizza';$logo=$pappa?'assets/pappa-logo-96-v1848.png':'assets/peetri-logo-square-v185.png';
?><!doctype html><html lang="<?= $l ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= $pappa?'#c8102e':'#00824a' ?>"><title><?= $T[0] ?> — <?= $name ?></title><link rel="stylesheet" href="assets/tellimus-v1929.css?v=21.0.41"></head>
<body class="b-<?= $pappa?'pappa':'peetri' ?>"><main class="t29">
<header><img src="<?= $logo ?>" alt="" width="44" height="44"><strong><?= $name ?></strong><?php if($valid): ?><nav aria-label="Keel"><?php foreach(['et'=>'ET','ru'=>'RU','en'=>'EN'] as $k=>$n): ?><a lang="<?= $k ?>" href="t.php?t=<?= rawurlencode($token) ?>&amp;l=<?= $k ?>"<?= $k===$l?' aria-current="true"':'' ?>><?= $n ?></a><?php endforeach; ?></nav><?php endif; ?></header>
<section class="card" id="t29" data-state="load" aria-live="polite">
 <p class="num" id="t29-num"></p>
 <h1 id="t29-title"><?= $T[1] ?></h1>
 <p class="sub" id="t29-sub"></p>
 <ol class="steps" aria-hidden="true"><li><?= implode('</li><li>',$T[2]) ?></li></ol>
</section>
<section class="hinne" id="t29-hinne" aria-labelledby="t29-hk" hidden>
 <h2 id="t29-hk"><?= $T[3] ?></h2>
 <div class="tarnid" id="t29-tarnid" role="group" aria-labelledby="t29-hk"><?php for($i=1;$i<=5;$i++): ?><button type="button" data-n="<?= $i ?>" aria-pressed="false" aria-label="<?= $i.' '.$T[4] ?>">★</button><?php endfor; ?></div>
 <div class="sonad" id="t29-sonad" role="group" aria-label="<?= $T[5] ?>" hidden></div>
 <p id="t29-aitah" role="status"></p>
</section>
<section class="koht" id="t29-koht" hidden>
 <p><b id="t29-nimi"></b><span id="t29-aadress"></span></p>
 <div class="nupud"><a class="tee" id="t29-tee" target="_blank" rel="noopener noreferrer" hidden><?= $T[6] ?></a><a id="t29-tel" hidden><?= $T[7] ?></a></div>
</section>
<?php if($kkk): ?><p class="kk53"><a href="kkk.php?b=<?= $pappa?'pappa':'peetri' ?>&amp;l=<?= $l ?>"><?= $T[8] ?></a></p>
<?php endif; ?><p class="foot" id="t29-foot"></p>
</main><script src="assets/tellimus-v1929.js?v=21.0.41" data-token="<?= $valid?htmlspecialchars($token,ENT_QUOTES,'UTF-8'):'' ?>" defer></script></body></html>
