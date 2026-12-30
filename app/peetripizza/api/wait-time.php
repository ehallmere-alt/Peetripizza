<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function out(int $code, array $data): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
$loc=$_SESSION['pp_pizzeria']??null;
$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)out(403,['ok'=>false,'error'=>'pizzeria_required']);
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))out(503,['ok'=>false,'error'=>'storage_unavailable']);
$lock=@fopen($dir.'/wait-'.$id.'.lock','c');
if(!$lock||!flock($lock,LOCK_EX))out(503,['ok'=>false,'error'=>'storage_unavailable']);
$file=$dir.'/wait-'.$id.'.json';
$record=['minutes'=>20,'updated_at'=>null,'auto'=>false];
if(is_file($file)){
 $json=json_decode((string)@file_get_contents($file),true);
 if(is_array($json)&&in_array($json['minutes']??null,[15,20,30,40,50,60],true))$record=$json;
}
if($_SERVER['REQUEST_METHOD']==='GET'){ // v21.0.51: an Ooteaeg that did not reach the site is sent again, after the tablet has its answer
 flock($lock,LOCK_UN);require_once __DIR__.'/official-wait-v1852.php';
 $m=(int)$record['minutes'];$late=pp215100_wait_late($id,$m);$tok=$_SESSION['pp_upstream_session']??null;session_write_close();
 http_response_code(200);echo json_encode(['ok'=>true]+$record+($late?['site_late'=>true]:[]),JSON_UNESCAPED_UNICODE);
 if($late){if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();try{pp215100_retry($id,$m,is_string($tok)?$tok:null);}catch(Throwable $e){}}
 exit;
}
if($_SERVER['REQUEST_METHOD']!=='POST')out(405,['ok'=>false,'error'=>'method_not_allowed']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))out(403,['ok'=>false,'error'=>'invalid_csrf']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>1024)out(413,['ok'=>false,'error'=>'too_large']);
$input=json_decode((string)file_get_contents('php://input'),true);
// v18.84 owner «Ooteaeg сам по загрузке»: 'auto' = the kitchen picks Ooteaeg from the pizzas in work (assets/site-v1884.js).
//   {auto:true|false}               → only switches auto on/off, Ooteaeg stays
//   {minutes:N, auto:true}          → a step chosen by auto; refused when auto is off; the same value changes nothing
//   {minutes:N}                     → chosen by hand: auto goes off (a person decided)
$record['auto']=!empty($record['auto']);
if(is_array($input)&&is_bool($input['auto']??null)&&!array_key_exists('minutes',$input)){
 $record['auto']=$input['auto'];$record['auto_at']=date(DATE_ATOM);
 $minutes=null;
}else{
 $minutes=is_array($input)?($input['minutes']??null):null;
 if(!is_int($minutes)||!in_array($minutes,[15,20,30,40,50,60],true))out(422,['ok'=>false,'error'=>'invalid_minutes']);
 $byAuto=is_array($input)&&($input['auto']??null)===true;
 if($byAuto&&!$record['auto']){flock($lock,LOCK_UN);out(409,['ok'=>false,'error'=>'auto_off']+$record);}
 if($byAuto&&(int)($record['minutes']??0)===$minutes){flock($lock,LOCK_UN);out(200,['ok'=>true,'unchanged'=>true]+$record);}
 $record=['minutes'=>$minutes,'updated_at'=>date(DATE_ATOM),'auto'=>$byAuto]+($byAuto?['auto_at'=>date(DATE_ATOM)]:[]);
}
$tmp=@tempnam($dir,'wait-tmp-');
if(!$tmp||@file_put_contents($tmp,json_encode($record,JSON_UNESCAPED_UNICODE))===false||!@rename($tmp,$file)){
 if($tmp)@unlink($tmp);out(503,['ok'=>false,'error'=>'storage_unavailable']);
}
@chmod($file,0600);
flock($lock,LOCK_UN);
if($minutes===null)out(200,['ok'=>true]+$record);
// v18.52: Ooteaeg → peetripizza.ee. Sent only when the pizzeria's 'wait' switch is ON (Halduskeskus → Peetri Pizza koduleht), else dry-run journal.
require_once __DIR__.'/official-wait-v1852.php';
$pp1852_token=$_SESSION['pp_upstream_session']??null;
session_write_close();
$record['site']=pp1852_push_wait($id,$minutes,is_string($pp1852_token)?$pp1852_token:null);
out(200,['ok'=>true]+$record);
