<?php
declare(strict_types=1);
// v19.96: the QR code of a campaign poster (auth/os-qr-v19960.php). Counts one opening and sends the phone on to the pizza site.
// Public on purpose, starts no session, keeps nothing about the visitor. Only peetripizza.ee / pappapizza.ee can be the target.
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$c=$_GET['c']??'';$c=is_string($c)?$c:'';
$url=preg_match('/^[a-f0-9]{8}-r/',$c)?'https://pappapizza.ee':'https://peetripizza.ee';
try{
    if(in_array($_SERVER['REQUEST_METHOD']??'',['GET','HEAD'],true)){
        require_once __DIR__.'/auth/owner-more-v1881.php';require_once __DIR__.'/auth/os-kampaania-v19950.php';
        $ua=($_SERVER['REQUEST_METHOD']??'')==='GET'?substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,400):'';
        $url=pp19961_open($c,$ua,(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d'));
    }
}catch(Throwable $e){error_log('[Peetri q.php] '.get_class($e));}
header('Location: '.$url,true,302);
