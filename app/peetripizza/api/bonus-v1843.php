<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.43 — Boonused that work: the official bonus page's requests, through our server.
 *   GET  ?a=state                 → {enabled, connected}
 *   GET  ?a=customer&id=<secureId>→ {name, balance, pizzas}      (secureId = the customer's QR "pp-customer:<id>")
 *   GET  ?a=invoices              → till receipts: closed (to add slices) + open (to spend)
 *   POST {action:"login",password}→ open the bonus session again (password is NOT stored)
 *   POST {action:"switch",on}     → allow changes for this pizzeria (OFF by default)
 *   POST {action:"earn",id,invoice}         → POST /api/bonus/customers/<id>/slices/earn  {ccInvoiceNumber}
 *   POST {action:"spend",id,invoice,pizzas} → POST /api/bonus/customers/<id>/slices/spend {ccInvoiceNumber,pizzaCount}
 * Nothing about customers is logged or stored on our server.
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp1843b_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function pp1843b_str($v,int $max=80): string {if(!is_scalar($v))return '';$v=trim(preg_replace('/\s+/u',' ',(string)$v)??'');return function_exists('mb_substr')?mb_substr($v,0,$max,'UTF-8'):substr($v,0,$max);}

$loc=$_SESSION['pp_pizzeria']??null;$pid=is_array($loc)?(int)($loc['id']??0):0;
if($pid<1)pp1843b_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$sid=$_SESSION['pp_bonus_session']??'';$sid=is_string($sid)?$sid:'';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$in=[];
if($method==='POST'){
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1843b_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    $in=json_decode((string)file_get_contents('php://input'),true);
    if(!is_array($in))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_request']);
}elseif($method!=='GET')pp1843b_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$a=$method==='GET'?(string)($_GET['a']??'state'):(string)($in['action']??'');

if($a==='login'){
    $pw=$in['password']??'';
    if(!is_string($pw)||$pw===''||strlen($pw)>256)pp1843b_reply(422,['ok'=>false,'error'=>'password_required']);
    if(!pp_limit_attempts())pp1843b_reply(429,['ok'=>false,'error'=>'too_many_attempts']);
    $new=pp1843_bonus_login($pid,$pw);
    if($new===null)pp1843b_reply(401,['ok'=>false,'error'=>'wrong_password']);
    $_SESSION['pp_bonus_session']=$new;
    pp1843b_reply(200,['ok'=>true,'connected'=>true]);
}
if($a==='switch'){
    $on=($in['on']??null)===true;
    if(!pp1843_set_switch($pid,'bonus',$on))pp1843b_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
    pp1843b_reply(200,['ok'=>true,'enabled'=>$on]);
}
$enabled=pp1843_switches($pid)['bonus'];
session_write_close();
if($a==='state'){
    $connected=false;
    if($sid!==''){[$c,$j]=pp1843_call('GET','/api/bonus/session',['X-Session-Id: '.$sid]);$connected=$c===200&&is_array($j)&&($j['isLoggedIn']??false)===true;}
    pp1843b_reply(200,['ok'=>true,'enabled'=>$enabled,'connected'=>$connected]);
}
if($sid==='')pp1843b_reply(409,['ok'=>false,'error'=>'bonus_login_needed']);
$H=['X-Session-Id: '.$sid];
$fail=function(int $c,?array $j,int $err): never {
    if($c===401||$c===403)pp1843b_reply(409,['ok'=>false,'error'=>'bonus_login_needed']);
    if($c===404)pp1843b_reply(404,['ok'=>false,'error'=>'not_found']);
    pp1843b_reply(502,['ok'=>false,'error'=>$err?'site_unreachable':'site_refused','http'=>$c,'message'=>pp1843_site_message($j)]);
};
$secure=function($v): string {
    $v=is_string($v)?trim($v):'';
    if(str_starts_with($v,'pp-customer:'))$v=substr($v,12);
    if(!preg_match('/^[A-Za-z0-9_-]{4,128}$/D',$v))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_customer']);
    return $v;
};

if($a==='customer'){
    $id=$secure($_GET['id']??'');
    [$c,$j,$e]=pp1843_call('GET','/api/bonus/customers/'.rawurlencode($id),$H);
    if($c!==200||!is_array($j))$fail($c,$j,$e);
    $bal=is_numeric($j['sliceBalance']??null)?(int)$j['sliceBalance']:0;
    pp1843b_reply(200,['ok'=>true,'name'=>pp1843b_str($j['name']??''),'balance'=>$bal,'pizzas'=>intdiv(max(0,$bal),10),'per_pizza'=>10]);
}
if($a==='invoices'){
    $out=[];
    foreach(['closed','open'] as $kind){
        [$c,$j,$e]=pp1843_call('GET','/api/bonus/invoices/'.$kind,$H);
        if($c!==200||!is_array($j))$fail($c,$j,$e);
        $list=[];
        foreach((array_is_list($j)?$j:[]) as $inv){
            if(!is_array($inv)||!is_scalar($inv['number']??null))continue;
            $rows=[];$slices=0;
            foreach((is_array($inv['rows']??null)?$inv['rows']:[]) as $r){if(!is_array($r))continue;$s=is_numeric($r['totalSlices']??null)?(int)$r['totalSlices']:0;$slices+=$s;if(count($rows)<8)$rows[]=['text'=>pp1843b_str($r['description']??'',60),'qty'=>is_numeric($r['quantity']??null)?(float)$r['quantity']:0,'slices'=>$s];}
            $list[]=['number'=>$inv['number'],'total'=>is_numeric($inv['total']??null)?(float)$inv['total']:null,
                'opened'=>pp1843b_str($inv['timeOpened']??'',40),'closed'=>pp1843b_str($inv['timeClosed']??'',40),
                'rows'=>$rows,'slices'=>$slices,'earned'=>!empty($inv['slicesEarnedBy']),'spent'=>!empty($inv['slicesSpentBy'])];
            if(count($list)>=40)break;
        }
        $out[$kind]=$list;
    }
    pp1843b_reply(200,['ok'=>true]+$out);
}
if($a==='earn'||$a==='spend'){
    if(!$enabled)pp1843b_reply(409,['ok'=>false,'error'=>'changes_off']);
    $id=$secure($in['id']??'');
    $inv=$in['invoice']??null;
    if(!(is_int($inv)||(is_string($inv)&&preg_match('/^[A-Za-z0-9_-]{1,40}$/D',$inv))))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_invoice']);
    $body=['ccInvoiceNumber'=>$inv];
    if($a==='spend'){$n=$in['pizzas']??0;if(!is_int($n)||$n<1||$n>20)pp1843b_reply(422,['ok'=>false,'error'=>'invalid_pizzas']);$body['pizzaCount']=$n;}
    [$c,$j,$e]=pp1843_call('POST','/api/bonus/customers/'.rawurlencode($id).'/slices/'.$a,$H,$body);
    if($c<200||$c>=300)$fail($c,$j,$e);
    pp1843b_reply(200,['ok'=>true]);
}
pp1843b_reply(422,['ok'=>false,'error'=>'invalid_action']);
