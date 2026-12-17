<?php
declare(strict_types=1);
// v19.29: which ready orders got the «valmis» SMS (kitchen mark «✓ SMS» on the Valmis cards). Kitchen order ids only:
// no phone, no name. {"on":false} when the pizzeria has SMS off, so the tablet does nothing.
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$id||$id<1){echo json_encode(['ok'=>true,'on'=>false]);exit;}
try{
    require_once dirname(__DIR__).'/auth/official-v1843.php';
    require_once dirname(__DIR__).'/auth/notify-v1875.php';
    if(!(pp1843_switches((int)$id)['notify']??false)){echo json_encode(['ok'=>true,'on'=>false]);exit;}
    $out=[];foreach(pp1929_marks((int)$id) as $oid=>$r)if($r['r']==='sent'||$r['r']==='fail')$out[$oid]=$r['r'];
    echo json_encode(['ok'=>true,'on'=>true,'ready'=>$out]);
}catch(Throwable $e){http_response_code(503);echo json_encode(['ok'=>false]);}
