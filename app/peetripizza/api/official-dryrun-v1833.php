<?php
/**
 * v18.33 — read the dry-run journal of this pizzeria: what "Võta vastu" / "Valmis" WOULD send to peetripizza.ee.
 * Read only. Nothing is sent to peetripizza.ee (PP1768_OFFICIAL_WRITES stays false in official-status-gateway-v1768.php).
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1833_reply(int $http,array $data): never {http_response_code($http);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp1833_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$loc=$_SESSION['pp_pizzeria']??null;
$pid=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$pid||$pid<1)pp1833_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$file=dirname(__DIR__).'/private_data/official-dryrun-'.$pid.'.jsonl';
$rows=[];
if(is_file($file)){
 $raw=@file_get_contents($file);
 foreach(is_string($raw)?array_reverse(explode("\n",trim($raw))):[] as $l){
  $j=json_decode($l,true);if(!is_array($j))continue;
  $rows[]=['at'=>(string)($j['at']??''),'action'=>(string)($j['action']??''),'number'=>(string)($j['number']??''),'wait'=>is_int($j['wait']??null)?$j['wait']:null,
   'request'=>(string)($j['request']??''),'site_status'=>isset($j['site_status'])?(string)$j['site_status']:null,'serving'=>isset($j['serving'])?(string)$j['serving']:null,
   'result'=>(string)($j['result']??''),'http'=>is_int($j['http']??null)?$j['http']:null,'proposed'=>isset($j['proposed'])?(string)$j['proposed']:null];
 }
}
$today=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');
$sum=['total'=>count($rows),'would_send'=>0,'problems'=>0,'today'=>0,'today_ok'=>0,'today_bad'=>0]; // 21.0.50: today is counted apart, the page mixed it with all days
foreach($rows as $r){
 if($r['result']==='would_send'||$r['result']==='sent')$sum['would_send']++;else $sum['problems']++;
 try{if((new DateTimeImmutable($r['at']))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('Y-m-d')===$today){$sum['today']++;$sum[in_array($r['result'],['would_send','sent'],true)?'today_ok':'today_bad']++;}}catch(Throwable $e){}
}
pp1833_reply(200,['ok'=>true,'writes_enabled'=>false,'pizzeria'=>(string)($loc['name']??''),'summary'=>$sum,'rows'=>array_slice($rows,0,60)]);
