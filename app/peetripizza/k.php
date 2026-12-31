<?php
declare(strict_types=1);
// v20.34 (69): the QR code on the pizza box. One question, five buttons. Public on purpose: no session, no cookie, nothing about the
// person is kept, only a number per day (auth/os-trykis-v203400.php). Nothing goes to peetripizza.ee.
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$T=['et'=>['Kuidas maitses?','Üks puudutus ja valmis. Nime ega telefoni me ei küsi.',[5=>'Väga hea',4=>'Hea',3=>'Tavaline',2=>'Nii ja naa',1=>'Halb'],'Aitäh!','Meil on hea meel.','Meil on kahju. Kui midagi oli valesti, helista meile, siis teeme korda.','Praegu ei saanud vastust salvestada. Proovi hiljem uuesti.','Seda koodi me ei tunne.'],
    'ru'=>['Понравилась пицца?','Одно нажатие, и готово. Имя и телефон не спрашиваем.',[5=>'Очень вкусно',4=>'Вкусно',3=>'Обычно',2=>'Так себе',1=>'Плохо'],'Спасибо!','Мы рады.','Нам жаль. Если что-то было не так, позвони нам, и мы исправим.','Сейчас не удалось сохранить ответ. Попробуй позже.','Мы не знаем этот код.'],
    'en'=>['How was your pizza?','One tap and done. We ask no name or phone.',[5=>'Very good',4=>'Good',3=>'Okay',2=>'So-so',1=>'Bad'],'Thank you!','We are happy to hear that.','We are sorry. If something was wrong, call us and we will fix it.','We could not save your answer. Please try later.','We do not know this code.']];
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$l=$s('l');if(!isset($T[$l])){$l='et';foreach(explode(',',strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??''))) as $x){$x=substr(trim($x),0,2);if(isset($T[$x])){$l=$x;break;}}}
$c=$s('c');$ok=$s('ok');$id=0;$phone='';$pappa=false;$name='';
try{
    require_once __DIR__.'/auth/bootstrap.php';require_once __DIR__.'/auth/owner-v1847.php';require_once __DIR__.'/auth/owner-more-v1881.php';
    require_once __DIR__.'/auth/owner-video-v1883.php';require_once __DIR__.'/auth/os-kampaania-v19950.php';require_once __DIR__.'/auth/os-trykis-v203400.php';
    $id=pp203400_place($c);
    if($id>0&&($_SERVER['REQUEST_METHOD']??'')==='POST'){
        $n=is_string($_POST['n']??null)&&preg_match('/^[1-5]$/D',$_POST['n'])?(int)$_POST['n']:0;
        $done=pp203400_vote($c,$n,new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')));
        header('Location: k.php?c='.$c.'&l='.$l.'&ok='.($done?($n>=3?'1':'2'):'0'),true,303);exit;
    }
    if($id>0){
        $pappa=pp1848_brand($id)==='pappa';require_once __DIR__.'/auth/pizzeria-list-v1815.php';foreach([...pp1815_locations(),...pp_locations()] as $x)if((int)$x['id']===$id)$name=(string)$x['name'];$name=(string)(pp1847_overrides()['names'][$id]??$name); // v21.0.54: also a new pizzeria and the name given in OS
        // only the copy OS already has: a visitor must never make our server ask the site
        $j=json_decode((string)@file_get_contents(pp1847_dir().'/owner-video-v1883.json'),true);require_once __DIR__.'/auth/hoia-v214100.php';$phone=pp214100_phone($id,(string)($j['rows'][(string)$id]['phone']??''));
    }
}catch(Throwable $x){error_log('[Peetri k.php] '.get_class($x));$id=0;}
if($id<1)http_response_code(404);
[$q,$sub,$B,$thx,$good,$bad,$err,$unk]=$T[$l];
?><!doctype html>
<html lang="<?= $l ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($id?$q:$unk) ?></title><link rel="stylesheet" href="assets/kysitlus-v203400.css?v=20.34.0"></head>
<body<?= $pappa?' class="pappa"':'' ?>><main>
<img src="assets/reel-v1883/<?= $pappa?'pappa-logo.jpg':'peetri-logo-green.png' ?>" alt="<?= $pappa?'Pappa Pizza':'Peetri Pizza' ?>">
<?php if($name!==''): ?><p class="pl"><?= $e($name) ?></p><?php endif; ?>
<?php if(!$id): ?><h1><?= $e($unk) ?></h1><p><a class="tel" href="https://peetripizza.ee">peetripizza.ee</a></p><p><a class="tel" href="https://pappapizza.ee">pappapizza.ee</a></p>
<?php elseif($ok==='1'||$ok==='2'): ?><h1><?= $e($thx) ?></h1><p><?= $e($ok==='1'?$good:$bad) ?></p><?php if($ok==='2'&&$phone!==''): ?><p><a class="tel" href="tel:+372<?= $e(preg_replace('/\D/','',$phone)) ?>"><?= $e($phone) ?></a></p><?php endif; ?>
<?php elseif($ok==='0'): ?><h1><?= $e($err) ?></h1><p><a class="tel" href="k.php?c=<?= $e($c) ?>&amp;l=<?= $l ?>"><?= ['et'=>'Proovi uuesti','ru'=>'Попробовать ещё раз','en'=>'Try again'][$l] ?></a></p>
<?php else: ?><h1><?= $e($q) ?></h1><form method="post" action="k.php?c=<?= $e($c) ?>&amp;l=<?= $l ?>"><?php foreach($B as $n=>$t): ?><button type="submit" name="n" value="<?= $n ?>"><span aria-hidden="true"><?= str_repeat('★',$n) ?></span><?= $e($t) ?></button><?php endforeach; ?></form><p class="sub"><?= $e($sub) ?></p>
<nav><?php foreach(['et'=>'Eesti','ru'=>'Русский','en'=>'English'] as $k=>$t): ?><a href="k.php?c=<?= $e($c) ?>&amp;l=<?= $k ?>"<?= $k===$l?' aria-current="true"':'' ?>><?= $t ?></a><?php endforeach; ?></nav><?php endif; ?>
</main></body></html>
