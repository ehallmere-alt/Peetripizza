<?php
declare(strict_types=1);
// v21.0.92 (301): the 3D file of one pizza for the camera of the phone (auth/menu-laud-v219200.php). Public on purpose: a photo of the menu and a size,
// nothing else; no cookie, nothing is counted or kept.
header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');header('Referrer-Policy: no-referrer');
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$b='';$type='';
try{
    foreach(['bootstrap','owner-v1847','owner-v1861','owner-more-v1881','os-recipes-v19250','os-retsept-v203000','menu-laud-v219200'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    $f=pp219200_file($s('p'));$R=in_array($s('s'),['v','s','m'],true)?pp219200_radii($s('s'),pp219200_cm()):[];
    if($f!==''&&$R){$j=(string)file_get_contents($f);
        if($s('f')==='pitsa.usdz'){$b=pp219200_usdz($R,$j);$type='model/vnd.usdz+zip';}elseif($s('f')==='pitsa.glb'){$b=pp219200_glb($R,$j);$type='model/gltf-binary';}}
}catch(Throwable $x){$b='';error_log('[Peetri laud.php] '.get_class($x));}
if($b===''){http_response_code(404);header('Content-Type: text/plain; charset=utf-8');header('Cache-Control: no-store');exit('404');}
header('Content-Type: '.$type);header('Content-Length: '.strlen($b));header('Content-Disposition: inline; filename="'.$s('f').'"');header('Cache-Control: public, max-age=86400');
if(($_SERVER['REQUEST_METHOD']??'')!=='HEAD')echo $b;
