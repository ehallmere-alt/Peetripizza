<?php
declare(strict_types=1);
// v20.39 (99): the menu behind the QR on a table, in three languages (auth/os-trykis2-v203900.php). Public on purpose: no login, no cookie,
// nothing about the visitor (one small script only shares the link, v20.58); one number per day is counted. Prices come from the saved copy of the public page, refreshed once an hour.
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; script-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
$T=['et'=>['Menüü','Lahti','Allergeenid','Hind on väikseima suuruse hind.','Allergeenide kohta küsi meilt.','Menüüd ei saa praegu näidata. Vaata kodulehte.','Seda koodi me ei tunne.','Koduleht','Kinni','alates'],
    'ru'=>['Меню','Открыто','Аллергены','Цена указана за самый маленький размер.','Об аллергенах спроси у нас.','Сейчас меню показать не получается. Посмотри на сайте.','Мы не знаем этот код.','Сайт','Закрыто','от'],
    'en'=>['Menu','Open','Allergens','The price is for the smallest size.','Ask us about allergens.','The menu can not be shown right now. Please see the website.','We do not know this code.','Website','Closed','from']];
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$l=$s('l');$pick=isset($T[$l]);if(!$pick){$l='et';foreach(explode(',',strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??''))) as $x){$x=substr(trim($x),0,2);if(isset($T[$x])){$l=$x;break;}}}
$c=$s('c');$id=0;$kid=false;$P=null;$A=null;$kk='';$N='';$K='';$sp=[];$tag=[];$lk=[];$lp='';
try{
    foreach(['bootstrap','pizzeria-list-v1815','owner-v1847','owner-v1861','owner-more-v1881','owner-video-v1883','stop-v19320','qr-v1865','notify-v1875','os-menu-v19450','os-recipes-v19250','os-kodufoto-v20500','os-partner-v201000','os-tapp-v202800','os-kampaania-v19950','os-menuuleht-v203000','menu-help-v205000','menu-kolm-v206800','menu-laps-v214500','menu-rida-v218600','os-retsept-v203000','menu-laud-v219200','os-kkk-v205500','os-praegu-v205800'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    $id=pp203900_place($c);
    if($id>0){$now=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));$P=pp203900_menu($id,$l,$now->getTimestamp());
        if(!$pick&&$s('eel')===''&&($_SERVER['REQUEST_METHOD']??'')==='GET')pp203900_open($id,substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,400),$now->format('Y-m-d'));}
    if($P&&!empty($P['d']['pizzas']))$A=pp205000_answers($s('v')); // v20.50 (158): three questions, null = the menu
    $kid=$A===null&&$P&&$s('v')==='laps'&&pp214500_rows($P)!==[[],[]]; // v21.0.45 (279)
    if($P&&$A===null&&!$kid&&!empty($P['d']['pizzas'])){$lk=pp219200_all($P['d']['pizzas'],(string)$P['br']);if($s('v')==='laud'&&in_array($s('p'),$lk,true))$lp=$s('p');} // v21.0.92 (301): a pizza on the guest's table
    if($A===null&&!$kid&&$lp===''&&$P&&!empty($P['d']['pizzas']))$K=pp206800_html($id,$P,$l,$now); // v20.77 (278)
    if($P){if($A===null&&!$kid&&$lp==='')$N=pp205800_strip(pp205800_now($id,$now),$l);$sp=pp205800_special($id,$now);} // v20.58 (223)(226)
    if($P&&!empty($P['d']['pizzas'])){$top=pp218600_top($id,$P['d']['pizzas'],$now);$tag=pp218600_tags($P['d']['pizzas'],$top,$l);$P['s'][0][1]=pp218600_sort($P['s'][0][1],$top);} // v21.0.86 (296)(298)
    if($P&&pp205500_public((string)$P['br']))$kk=PP205500_T[$l][0]; // v20.55 (195): only when the owner has confirmed an answer
}catch(Throwable $x){error_log('[Peetri m.php] '.get_class($x));}
if($id<1)http_response_code(404);$t=$T[$l];$pp=($P['br']??'')==='pappa';
$url=static fn(string $v,string $x=''):string=>'m.php?c='.rawurlencode($c).'&l='.($x?:$l).($v!==''?'&v='.$v:'');
$lu=static fn(string $k,string $z):string=>$k===''?$url(''):$url('laud').'&p='.$k.($z!==''?'&s='.$z:'');
$row=static fn(array $r):string=>'<li'.($r[3]===''?' class="np"':'').'>'.($r[3]!==''?(isset($lk[$r[0]])?'<a class="la92" href="'.$e($lu($lk[$r[0]],'')).'" aria-label="'.$e($r[0].'. '.PP219200_T[$l][0]).'">':'').'<img src="'.$e($r[3]).'" alt="" width="96" height="96" loading="lazy">'.(isset($lk[$r[0]])?'</a>':''):'').'<div><h3>'.$e($r[0]).'</h3>'
    .(isset($tag[$r[0]])?'<p class="ma86">'.implode('',array_map(static fn($x)=>'<span class="'.$x[0].'">'.$e($x[1]).'</span>',$tag[$r[0]])).'</p>':'')
    .($r[1]!==''?'<p>'.$e($r[1]).'</p>':'').($r[4]?'<p class="al">'.$e($t[2].': '.implode(', ',$r[4])).'</p>':'').'</div><strong>'.(is_array($r[2])?implode('',array_map(static fn($x)=>'<small>'.$e($x[0]).'</small> '.$e(pp203400_eur($x[1])).'<br>',$r[2])):$e(pp203400_eur($r[2]))).'</strong></li>';
?><!doctype html>
<html lang="<?= $l ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($t[0].($P?' · '.$P['name']:'')) ?></title><link rel="stylesheet" href="assets/lauamenuu-v203900.css?v=21.1.5"></head>
<body class="<?= $pp?'pappa':'peetri' ?><?= $P&&$P['s']?' on86':'' ?>"><header id="top"><img src="assets/<?= $pp?'logo-pappa-v204100.webp':'logo-peetri-v204100.webp' ?>" alt="<?= $pp?'Pappa Pizza':'Peetri Pizza' ?>"><h1><?= $e($P?$P['name']:$t[0]) ?></h1>
<?php if($id): ?><nav class="lg" aria-label="Keel, язык, language"><?php foreach(['et'=>'Eesti','ru'=>'Русский','en'=>'English'] as $k=>$n): ?><a lang="<?= $k ?>" href="<?= $e($lp!==''?'m.php?c='.rawurlencode($c).'&l='.$k.'&v=laud&p='.$lp.(in_array($s('s'),['v','s'],true)?'&s='.$s('s'):''):$url($A===null&&!$kid?'':$s('v'),$k)) ?>"<?= $k===$l?' aria-current="true"':'' ?>><?= $n ?></a><?php endforeach; ?></nav><?php endif; ?><?= $N ?></header>
<?php if($A===null&&!$kid&&$lp===''&&$P&&$P['s']): ?><nav class="gr"><?php foreach($P['s'] as $i=>[$n,$_]): ?><a href="#g<?= $i ?>"><?= $e($n) ?></a><?php endforeach; ?></nav><?php endif; ?><main>
<?php if(!$id||!$P): ?><div class="no"><p><?= $e($id?$t[5]:$t[6]) ?></p><?php if(!$id): ?><p><a class="nu50" href="https://peetripizza.ee">peetripizza.ee</a> <a class="nu50 li" href="https://pappapizza.ee">pappapizza.ee</a></p><?php endif; ?></div>
<?php elseif(!$P['s']): ?><div class="no"><p><?= $e($t[5]) ?></p><p><a class="nu50" href="<?= $e($P['url']) ?>"><?= $e($t[7]) ?></a><?php if($P['phone']!==''): ?> <a class="nu50 li" href="tel:+372<?= $e(preg_replace('/\D/','',$P['phone'])) ?>"><?= $e($P['phone']) ?></a><?php endif; ?></p></div>
<?php elseif($A!==null): ?><?= pp205000_html($P,$l,$A,$url) ?>
<?php elseif($kid): ?><?= pp214500_html($P,$l,$row,$url('')) ?>
<?php elseif($lp!==''): foreach($P['s'][0][1] as $r)if(($lk[$r[0]]??'')===$lp){echo pp219200_html($r,$lp,$s('s')?:'m',$l,$lu);break;} ?>
<?php elseif(!empty($P['d']['pizzas'])): ?><div class="ab86"><a class="ei50" href="<?= $e($url('0')) ?>"><b><?= $e(PP205000_T[$l]['go']) ?></b></a><?= pp214500_button($P,$l,$url('laps')) ?></div><?= $K ?>
<?php endif;foreach($A===null&&!$kid&&$lp===''?($P['s']??[]):[] as $i=>[$n,$L]): ?><section id="g<?= $i ?>"><h2><?= $e($n) ?></h2><?= $i===0&&$lk?'<p class="vi92">'.$e(PP219200_T[$l][8]).'</p>':'' ?><ul><?php foreach($i===0?$L:pp218600_pair($L,$l) as $r): ?><?= $row($r) ?><?php endforeach; ?></ul></section>
<?php endforeach;if($P): ?><footer><?php if($P['s']&&$A===null&&!$kid&&$lp===''): ?><?= pp205800_share($c,$l,$P['brand'].', '.$P['name']) ?><?php endif; ?><?php if($kk!==''): ?><p><a class="kk53" href="kkk.php?c=<?= $e(rawurlencode($c)) ?>&amp;l=<?= $l ?>"><?= $e($kk) ?></a></p><?php endif;if($P['s']): ?><p><?= $e($t[3].' '.$t[4]) ?></p><?php endif; ?>
<?php if($P['h']||$sp): ?><h2><?= $e($t[1]) ?></h2><dl><?php foreach($P['h'] as [$a,$b,$h]): ?><div><dt><?= $e(pp203900_days($a,$b,$l)) ?></dt><dd><?= $e($h==='kinni'?$t[8]:$h) ?></dd></div><?php endforeach;foreach($sp as [$a,$h]): ?><div class="sp58"><dt><?= $e($a) ?></dt><dd><?= $e($h==='kinni'?$t[8]:$h) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
<p><?= $e($P['addr']) ?><?php if($P['phone']!==''): ?><br><a href="tel:+372<?= $e(preg_replace('/\D/','',$P['phone'])) ?>"><?= $e($P['phone']) ?></a><?php endif; ?></p><p><a class="st" href="<?= $e($P['url']) ?>"><?= $e($P['site']) ?></a></p></footer><?php endif; ?></main><?php if($P&&$P['s']): ?><p class="va86" role="status"><?= $e(PP218600_T[$l][6]) ?></p><div class="ba86"><a class="te-86" href="<?= $e($P['url']) ?>"><?= $e(PP218600_T[$l][5]) ?></a></div><?php endif;if($P&&$P['s']&&$A===null&&!$kid&&$lp===''): ?><script src="assets/lauamenuu-v205800.js?v=21.0.86" defer></script><?php endif;if($lp!==''): ?><script src="assets/laud-v219200.js?v=21.1.5" defer></script><?php endif; ?></body></html>
