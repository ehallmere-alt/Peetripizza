<?php
declare(strict_types=1);
// v20.38 (97)(98): the page a pizzeria screen keeps open. Public on purpose: no login, no cookie; the long code in the address decides what
// is shown (auth/os-ekraanid-v203800.php). Only the menu, prices and the owner's own pictures: no orders, no customer data.
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:".(($_GET['failid']??'')==='1'?' blob:':'')."; media-src 'self'".(($_GET['failid']??'')==='1'?' blob:':'')."; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$json=static function(array $j,int $code=200):never{http_response_code($code);header('Content-Type: application/json; charset=utf-8');echo json_encode($j,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;};
$c=$s('c');$eel=in_array($s('eel'),['1','2'],true)?$s('eel'):'';$pappa=false;$known=false;$id=0;$ads=is_file(__DIR__.'/assets/reklaam-v203700.js');
try{
    foreach(['bootstrap','pizzeria-list-v1815','owner-v1847','owner-v1861','owner-more-v1881','owner-video-v1883','qr-v1865','notify-v1875','os-menu-v19450','os-kodufoto-v20500','os-partner-v201000','os-tapp-v202800','os-kampaania-v19950','os-menuuleht-v203000','os-praegu-v205800'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));$t=$now->getTimestamp();
    if($s('nr')!==''){
        if(($_SERVER['REQUEST_METHOD']??'')!=='POST')$json(['err'=>1],405);
        if($s('nr')==='uus'){$r=pp203800_pair_new($t);$json($r??['err'=>1],$r?200:503);}
        $json(pp203800_pair_ask($s('nr'),$s('t'),$t));
    }
    if($c!==''){
        $places=array_map(static fn($l)=>(int)$l['id'],pp_locations());$pid=(int)$s('id');if(!in_array($pid,$places,true))$pid=in_array(47,$places,true)?47:(int)($places[0]??0);
        $K=pp203800_by_code($c,$pid);
        if($K){[$list,$id,$sid,$kava]=$K;$known=true;$pappa=pp1848_brand($id)==='pappa';
            if($s('m')!==''){$has=false;foreach($list as $it)if($it['t']==='fail'&&$it['x']===$s('m'))$has=true;if(!$has){http_response_code(404);exit;}pp203800_send($s('m'));}
            if($s('f')!==''){$has=false;$A=pp203700_items();foreach($list as $it)if($it['t']==='reklaam'&&($A[$it['x']]['o']['foto']??'')===$s('f'))$has=true;if(!$has){http_response_code(404);exit;}pp204500_f_send($s('f'),false);} // v20.45 (126): only a photo of an ad of this programme
            if($s('j')==='1'){if($sid!==''&&$eel==='')pp203800_seen($sid,min(9999,max(0,(int)$s('w'))),min(9999,max(0,(int)$s('h'))),$t);$json(pp203800_feed($list,$id,$c,$now,$kava,$eel==='2')+['o'=>$sid!==''||$eel!==''?pp205800_screen($id,$now):null]);}
        }elseif($s('j')==='1'||$s('m')!==''||$s('f')!=='')$json(['err'=>'kood'],404);
    }
}catch(Throwable $x){error_log('[Peetri tv.php] '.get_class($x));if($s('j')!==''||$s('nr')!==''||$s('m')!==''||$s('f')!=='')$json(['err'=>1],500);}
// the same parts as ready pictures, for a screen system that only takes files
if($known&&$s('failid')==='1'){$nm='';foreach(pp_locations() as $l)if((int)$l['id']===$id)$nm=(string)$l['name'];$file=trim((string)preg_replace('/[^a-z0-9]+/','-',strtr(mb_strtolower($nm,'UTF-8'),['õ'=>'o','ä'=>'a','ö'=>'o','ü'=>'u','š'=>'s','ž'=>'z'])),'-')?:'pitseeria';
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pildid ekraanile: <?= $e($nm) ?></title><link rel="stylesheet" href="assets/ekraan-failid-v203800.css?v=21.0.49"></head>
<body<?= $s('pysti')==='1'?' class="pysti"':'' ?> data-c="<?= $e($c) ?>" data-id="<?= $id ?>" data-nimi="<?= $e($file) ?>" data-paev="<?= $now->format('Y-m-d') ?>"><main><h1>Pildid ekraanile: <?= $e($nm) ?></h1>
<?php if($s('pysti')!=='1'): ?><section class="usb"><h2>Video USB-pulgale</h2><p>Vanale telerile, mis internetti ei ava. Kogu kava ühes failis.</p><ol><li>Vajuta „Tee video” ja laadi fail alla.</li><li>Kopeeri see tühjale USB-pulgale (FAT32).</li><li>Pane pulk telerisse, ava video ja lülita teleris sisse kordamine (Repeat).</li></ol>
<div class="nupud"><button type="button" id="tee" disabled>Tee video</button><p id="vseis" role="status"></p></div><div id="valmis" hidden><video controls muted playsinline preload="metadata"></video><a class="nupp">Laadi video alla</a></div><p>Hinnad videos ise ei muutu. Kui hind või kampaania muutub, tee uus video.</p></section><?php endif; ?>
<h2>Pildid ühekaupa</h2><p>Laadi failid alla ja lisa need ekraanide süsteemi esitusloendisse samas järjekorras. Hinnad on seisuga <?= $now->format('d.m.Y') ?>. Kui hind muutub, tee uued pildid.</p>
<div class="nupud"><button type="button" id="koik" disabled>Laadi kõik alla</button><p id="seis" role="status">Teen pilte…</p></div><ul id="failid"></ul></main>
<?php if($ads): ?><script src="assets/reklaam-v203700.js?v=20.45.0"></script><?php endif; ?><script src="assets/ekraan-failid-v203800.js?v=21.0.49"></script></body></html>
<?php exit;}
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $pappa?'Pappa Pizza':'Peetri Pizza' ?></title><link rel="stylesheet" href="assets/ekraan-v203800.css?v=20.86.0"></head>
<body class="<?= $pappa?'pappa':'peetri' ?>" data-c="<?= $e($known?$c:'') ?>" data-vale="<?= $c!==''&&!$known?'1':'' ?>" data-id="<?= $id ?>" data-eel="<?= $e($eel) ?>"><div id="lava"><section class="lg"><img src="assets/reel-v1883/<?= $pappa?'pappa-logo.jpg':'peetri-logo-green.png' ?>" alt=""></section></div>
<?php if($ads): ?><script src="assets/reklaam-v203700.js?v=20.45.0"></script><?php endif; ?><script src="assets/ekraan-v203800.js?v=21.0.48"></script></body></html>
