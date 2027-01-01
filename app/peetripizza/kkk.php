<?php
declare(strict_types=1);
// v20.55 (195): common questions in three languages (auth/os-kkk-v205500.php). Public on purpose: no login, no cookie, no script, nothing about the visitor.
// Only answers the owner has confirmed. ?c= the code of a table menu (then with the phone of that pizzeria) or ?b=peetri|pappa.
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; script-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$l=$s('l');if(!in_array($l,['et','ru','en'],true)){$l='et';foreach(explode(',',strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??''))) as $x){$x=substr(trim($x),0,2);if(in_array($x,['et','ru','en'],true)){$l=$x;break;}}}
$c=$s('c');$br=$s('b')==='pappa'?'pappa':'peetri';$id=0;$Q=[];$name='';$tel='';
try{
    foreach(['bootstrap','pizzeria-list-v1815','owner-v1847','owner-v1861','owner-more-v1881','owner-video-v1883','stop-v19320','qr-v1865','notify-v1875','os-menu-v19450','os-recipes-v19250','os-kodufoto-v20500','os-tapp-v202800','os-kampaania-v19950','os-menuuleht-v203000','os-kkk-v205500','os-toob-v217200','official-v1843'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    $id=pp203900_place($c);
    if($id>0){$br=pp1848_brand($id)==='pappa'?'pappa':'peetri';foreach([...pp1815_locations(),...pp_locations()] as $x)if((int)$x['id']===$id)$name=(string)$x['name'];
        $name=(string)(pp1847_overrides()['names'][$id]??$name);$tel=pp214100_phone($id,(string)(pp1883_site_contacts()[(string)$id]['phone']??''));}
    $Q=pp217200_kkk(pp205500_public($br),$id); // v21.0.72
}catch(Throwable $x){error_log('[Peetri kkk.php] '.get_class($x));}
$T=['et'=>['Korduvad küsimused'],'ru'=>['Частые вопросы'],'en'=>['Common questions']];$t=defined('PP205500_T')?PP205500_T[$l]:$T[$l]+['','','','',''];
if(!$Q)http_response_code(404);$pp=$br==='pappa';$site=$pp?'pappapizza.ee':'peetripizza.ee';$q=$id>0?'c='.rawurlencode($c):'b='.$br;
?><!doctype html>
<html lang="<?= $l ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($t[0].' · '.($pp?'Pappa Pizza':'Peetri Pizza')) ?></title><link rel="stylesheet" href="assets/lauamenuu-v203900.css?v=21.0.86"></head>
<body class="<?= $br ?>"><header id="top"><img src="assets/<?= $pp?'logo-pappa-v204100.webp':'logo-peetri-v204100.webp' ?>" alt="<?= $pp?'Pappa Pizza':'Peetri Pizza' ?>"><h1><?= $e($t[0]) ?></h1>
<nav class="lg"><?php foreach(['et'=>'Eesti','ru'=>'Русский','en'=>'English'] as $k=>$n): ?><a lang="<?= $k ?>" href="kkk.php?<?= $e($q.'&l='.$k) ?>"<?= $k===$l?' aria-current="true"':'' ?>><?= $n ?></a><?php endforeach; ?></nav></header><main class="kk53">
<?php if(!$Q): ?><div class="no"><p><?= $e($t[3]) ?></p><p><a class="nu50" href="https://<?= $site ?>"><?= $site ?></a><?php if($tel!==''): ?> <a class="nu50 li" href="tel:+372<?= $e(preg_replace('/\D/','',$tel)) ?>"><?= $e($tel) ?></a><?php endif; ?></p></div><?php endif;foreach($Q as $x): ?><details><summary><?= $e($x['q'][$l]) ?></summary><p><?= nl2br($e($x['a'][$l]),false) ?></p></details>
<?php endforeach; ?><footer><?php if($Q): if($tel!==''): ?><p><?= $e($t[1]) ?></p><p><?= $e($name) ?><br><a href="tel:+372<?= $e(preg_replace('/\D/','',$tel)) ?>"><?= $e($tel) ?></a></p><?php else: ?><p><?= $e($t[4]) ?></p><?php endif; ?>
<p><a href="https://<?= $site ?>"><?= $site ?></a></p><?php endif; if($id>0): ?><p><a href="m.php?c=<?= $e(rawurlencode($c)) ?>&amp;l=<?= $l ?>"><?= $e($t[2]) ?></a></p><?php endif; ?></footer></main></body></html>
