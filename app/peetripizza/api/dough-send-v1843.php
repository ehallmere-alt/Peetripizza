<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.45 — safely send a saved dough order to Peetri Pizza (the same request the official kitchen app makes):
 *   POST https://peetripizza.ee/api/internal-orders  {"items":[{"product_id":"kylmutatud","quantity":2}]}
 * GET                      → {ok, enabled}
 * The switch itself is only in Robinsoni OS (v20.14.0, owner 24.12): {action:"switch"} from the kitchen is refused.
 * POST {action:"send",id}   → send our saved order <id> once (only when ON, only a new order, never twice)
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
require_once dirname(__DIR__).'/auth/hoia-v214100.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp1843d_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function pp1843d_save_rows(string $file,array $rows): bool {
    $json=json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_PRETTY_PRINT);
    if(!is_string($json))return false;
    $tmp=$file.'.'.bin2hex(random_bytes(8)).'.tmp';
    $n=@file_put_contents($tmp,$json,LOCK_EX);
    if($n!==strlen($json)||!@rename($tmp,$file)){@unlink($tmp);return false;}
    @chmod($file,0600);return true;
}

$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1843d_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='GET')pp1843d_reply(200,['ok'=>true,'enabled'=>pp1843_switches($id)['dough'],'order_day'=>in_array((int)(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('N'),[1,3,5],true),'order_days'=>'E, K, R']);
if($method!=='POST')pp1843d_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)pp1843d_reply(413,['ok'=>false,'error'=>'too_large']);
if(!preg_match('~^application/json(?:\\s*;|\\s*$)~i',(string)($_SERVER['CONTENT_TYPE']??'')))pp1843d_reply(415,['ok'=>false,'error'=>'json_required']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1843d_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
$in=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($in))pp1843d_reply(422,['ok'=>false,'error'=>'invalid_request']);
$action=$in['action']??'';

if($action==='switch'){
    pp1843d_reply(403,['ok'=>false,'error'=>'only_in_os']);
}
if($action!=='send')pp1843d_reply(422,['ok'=>false,'error'=>'invalid_action']);
if(!pp1843_switches($id)['dough'])pp1843d_reply(409,['ok'=>false,'error'=>'sending_off']);
$oid=$in['id']??'';
if(!is_string($oid)||!preg_match('/^[a-f0-9]{16}$/D',$oid))pp1843d_reply(422,['ok'=>false,'error'=>'invalid_id']);
$token=$_SESSION['pp_upstream_session']??'';
session_write_close();
if(!is_string($token)||strlen($token)<12)pp1843d_reply(409,['ok'=>false,'error'=>'site_login_needed']);

// our product keys (api/dough.php) → the official product ids
$map=['chilled'=>'jahutatud','frozen'=>'kylmutatud','whole20'=>'taistera-20','whole28'=>'taistera-28','flour'=>'puistejahu','go'=>'go-pitsapohjad-6','glutenfree'=>'gluteenivaba30','focaccia'=>'focaccia'];

$dir=pp1843_dir();$file=$dir.'/dough-'.$id.'.json';
$lock=@fopen($dir.'/dough-'.$id.'.lock','c');
if(!$lock||!flock($lock,LOCK_EX))pp1843d_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
try{$rows=pp214200_file($dir,'dough',$id,static fn(array $j):bool=>array_is_list($j));} // v21.0.48: a damaged file comes back from the copy
catch(RuntimeException $e){pp1843d_reply(503,['ok'=>false,'error'=>'storage_unavailable']);}
if(!$rows)pp1843d_reply(404,['ok'=>false,'error'=>'not_found']);
$idx=null;foreach($rows as $i=>$r){if(is_array($r)&&($r['id']??'')===$oid){$idx=$i;break;}}
if($idx===null)pp1843d_reply(404,['ok'=>false,'error'=>'not_found']);
$row=$rows[$idx];
if(!empty($row['site_sent_at'])||($row['site_status']??'')==='sent')pp1843d_reply(409,['ok'=>false,'error'=>'already_sent','site_sent_at'=>$row['site_sent_at']??null]);
if(in_array(($row['site_status']??''),['sending','unknown'],true))pp1843d_reply(409,['ok'=>false,'error'=>'result_unknown','state'=>$row['site_status']]);
if(!in_array((string)($row['status']??''),['Tellitud','Salvestatud'],true))pp1843d_reply(409,['ok'=>false,'error'=>'order_not_sendable']);
$tz=new DateTimeZone('Europe/Tallinn');$now=new DateTimeImmutable('now',$tz);
$testMode=PHP_SAPI==='cli-server'&&getenv('PP1843_TEST_MODE')==='1'&&in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true);
try{$created=(new DateTimeImmutable((string)($row['created_at']??'')))->setTimezone($tz);}catch(Throwable $e){$created=null;}
if(!$testMode&&!in_array((int)$now->format('N'),[1,3,5],true))pp1843d_reply(409,['ok'=>false,'error'=>'not_order_day']);
$age=$created?$now->getTimestamp()-$created->getTimestamp():null;
if(!$created||$age<0||(!$testMode&&$age>900))pp1843d_reply(409,['ok'=>false,'error'=>'too_old']);
$items=[];
foreach((array)($row['items']??[]) as $it){
    if(!is_array($it))continue;$k=(string)($it['key']??'');$q=(int)($it['packages']??0);
    if(!isset($map[$k])||$q<1||$q>200)continue;
    if(!$testMode&&$k==='chilled'&&$now->format('H:i')>='15:05')pp1843d_reply(422,['ok'=>false,'error'=>'after_cutoff_chilled']);
    $items[]=['product_id'=>$map[$k],'quantity'=>$q];
}
if(!$items)pp1843d_reply(422,['ok'=>false,'error'=>'nothing_to_send']);

// Persist the attempt before the external POST. A crash or timeout must never make this order retryable.
$rows[$idx]['site_status']='sending';
$rows[$idx]['site_attempt_started_at']=$now->format(DATE_ATOM);
$rows[$idx]['site_tries']=(int)($rows[$idx]['site_tries']??0)+1;
unset($rows[$idx]['site_error']);
if(!pp1843d_save_rows($file,$rows)){flock($lock,LOCK_UN);fclose($lock);pp1843d_reply(503,['ok'=>false,'error'=>'storage_write_failed']);}

[$code,$j,$err]=pp1843_call('POST','/api/internal-orders',['x-session-id: '.$token],['items'=>$items]);
if(!$err&&$code===401){ // v21.0.51: the login had run out, so nothing was ordered: this tablet logs in again by itself and sends once more
    $fresh=pp1846_refresh_upstream($token);
    if(is_string($fresh)&&$fresh!==''&&$fresh!==$token)[$code,$j,$err]=pp1843_call('POST','/api/internal-orders',['x-session-id: '.$fresh],['items'=>$items]);
    if(!$err&&$code===401){
        unset($rows[$idx]['site_status'],$rows[$idx]['site_attempt_started_at']);$rows[$idx]['site_error']='http_401';
        pp1843d_save_rows($file,$rows);flock($lock,LOCK_UN);fclose($lock);
        pp1843d_reply(409,['ok'=>false,'error'=>'site_login_needed']);
    }
}
$completed=new DateTimeImmutable('now',$tz);
$ok=!$err&&$code>=200&&$code<300;
if($ok){
    $rows[$idx]['site_status']='sent';
    $rows[$idx]['site_sent_at']=$completed->format(DATE_ATOM);
    unset($rows[$idx]['site_error']);
    $ev=is_array($rows[$idx]['history']??null)?$rows[$idx]['history']:[];
    $ev[]=['at'=>$completed->format(DATE_ATOM),'action'=>'site_sent'];
    $rows[$idx]['history']=array_slice($ev,-30);
}else{
    // A non-2xx response or transport error can still follow an upstream commit. Never retry automatically.
    $rows[$idx]['site_status']='unknown';
    $rows[$idx]['site_error']=$err?'network':('http_'.$code);
}
$saved=pp1843d_save_rows($file,$rows);
flock($lock,LOCK_UN);fclose($lock);
if(!$saved)pp1843d_reply(502,['ok'=>false,'error'=>'result_unknown','state'=>'sending']);
@unlink($dir.'/dough-site-'.$id.'.json');
if($ok)pp1843d_reply(200,['ok'=>true,'sent'=>$items,'site_sent_at'=>$completed->format(DATE_ATOM)]);
pp1843d_reply(502,['ok'=>false,'error'=>'result_unknown','state'=>'unknown','http'=>$code]);