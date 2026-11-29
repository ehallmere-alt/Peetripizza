<?php
/**
 * v18.22 print hub: a tablet sends a ticket, the kitchen computer (Chrome with --kiosk-printing) prints it.
 * One queue per pizzeria (session pizzeria id). Only logged-in kitchen devices can use it.
 * A job keeps ticket data only until its print submission is acknowledged, needs operator review, or 30 minutes elapse.
 * The customer phone is part of the ticket (kitchen only) and is never written to logs.
 * v18.23: no automatic retries after a job has been handed out; uncertain jobs become needs_review.
 * v18.24: one auto job per order per location with a 24-hour non-sensitive tombstone. Nothing is sent to peetripizza.ee.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1822_reply(int $http,array $data): never {
 http_response_code($http);
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 exit;
}
$loc=$_SESSION['pp_pizzeria']??null;
$pid=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$pid||$pid<1)pp1822_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true))pp1822_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if($method==='POST'){
 if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1822_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
 if((int)($_SERVER['CONTENT_LENGTH']??0)>32768)pp1822_reply(413,['ok'=>false,'error'=>'too_large']);
 if(!preg_match('~^application/json(?:\s*;|\s*$)~i',(string)($_SERVER['CONTENT_TYPE']??'')))pp1822_reply(415,['ok'=>false,'error'=>'json_required']);
}
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1822_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$file=$dir.'/print-queue-'.$pid.'.json';
$lock=@fopen($dir.'/print-queue-'.$pid.'.lock','c');
if(!$lock||!flock($lock,LOCK_EX))pp1822_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$state=['jobs'=>[],'station'=>null];
if(is_file($file)){
 $raw=@file_get_contents($file);
 $json=is_string($raw)&&strlen($raw)<3000000?json_decode($raw,true):null;
 if(is_array($json)){if(is_array($json['jobs']??null))$state['jobs']=$json['jobs'];if(is_array($json['station']??null))$state['station']=$json['station'];}
}
$now=time();
// Forget ticket data after 30 min, forget the job after 40 min, printed jobs lose their data at once.
$jobs=[];
foreach($state['jobs'] as $j){
 if(!is_array($j)||!is_string($j['id']??null))continue;
 $age=$now-(int)($j['at']??0);
 // Keep non-sensitive tombstones for accepted auto jobs for 24 h to prevent double printing across tablets.
 if($age>((($j['kind']??'')==='auto')?86400:2400))continue;
 if($age>1800||in_array($j['state']??'',['printed','submitted','failed','needs_review'],true))unset($j['details']);
 if(($j['state']??'')==='queued'&&$age>1800)$j['state']='expired';
 if(($j['state']??'')==='sent'&&$now-(int)($j['sent_at']??0)>90){$j['state']='needs_review';unset($j['details']);}
 $jobs[]=$j;
}
// Keep 24h auto-print tombstones across busy kitchen shifts; never discard an active claim.
$state['jobs']=$jobs;
function pp1822_save(string $file,array $state): void {
 $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
 $data=json_encode($state,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 if(!is_string($data)||file_put_contents($tmp,$data,LOCK_EX)===false||!rename($tmp,$file)){@unlink($tmp);error_log('[Peetri print-queue v18.22] save_failure');pp1822_reply(503,['ok'=>false,'error'=>'storage_write_failed']);}
 @chmod($file,0600);
}
function pp1822_station_age(?array $st,int $now): ?int {return is_array($st)&&isset($st['seen'])?max(0,$now-(int)$st['seen']):null;}
function pp1822_waiting(array $jobs): int {return count(array_filter($jobs,static fn($j)=>in_array($j['state']??'',['queued','sent'],true)));}
function pp1822_str($v,int $max,string $re='/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u'): string {
 if(!is_string($v)&&!is_int($v)&&!is_float($v))return '';
 $s=trim((string)$v);
 if(!preg_match($re,$s))return '';
 return mb_substr($s,0,$max);
}
if($method==='GET'){
 pp1822_reply(200,['ok'=>true,'waiting'=>pp1822_waiting($state['jobs']),'needs_review'=>count(array_filter($state['jobs'],static fn($j)=>($j['state']??'')==='needs_review')),'station_seen_ago'=>pp1822_station_age($state['station'],$now),'station'=>is_array($state['station'])?(string)($state['station']['name']??''):'']);
}
$in=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($in))pp1822_reply(422,['ok'=>false,'error'=>'invalid_json']);
$action=$in['action']??'';
if($action==='enqueue'){
 $d=$in['details']??null;$kind=$in['kind']??'manual';
 if(!is_array($d))pp1822_reply(422,['ok'=>false,'error'=>'invalid_details']);
 if(!in_array($kind,['manual','copy','retry','auto'],true))pp1822_reply(422,['ok'=>false,'error'=>'invalid_kind']);
 $oid=$d['id']??'';
 if(!is_string($oid)||!preg_match('/^(?:live-[a-f0-9]{24}|demo-[a-z0-9-]{1,24})$/D',$oid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_order']);
 $items=[];
 foreach(array_slice(is_array($d['items']??null)?$d['items']:[],0,80) as $it){
  if(!is_array($it))continue;$name=pp1822_str($it[0]??'',400);$q=filter_var($it[1]??1,FILTER_VALIDATE_INT);
  if($name==='')continue;$items[]=[$name,max(1,min(999,$q===false?1:$q))];
 }
 if(!$items)pp1822_reply(422,['ok'=>false,'error'=>'no_items']);
 $clean=['id'=>$oid,'number'=>pp1822_str($d['number']??'',24),'items'=>$items,
  'customerName'=>pp1822_str($d['customerName']??($d['customer']??''),80),
  'customerPhone'=>pp1822_str($d['customerPhone']??'',30,'/^[0-9+ ()-]*$/'),
  'dineIn'=>!empty($d['dineIn']),'serving'=>pp1822_str($d['serving']??'',20,'/^[A-Za-z_-]*$/'),
  'payment'=>pp1822_str($d['payment']??'',40),'note'=>pp1822_str($d['note']??'',500,'/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u'),
  'created'=>max(0,(int)($d['created']??0)),'deadline'=>max(0,(int)($d['deadline']??0))];
 // A previously accepted automatic job is a permanent no-repeat claim within the retention window.
 if($kind==='auto')foreach($state['jobs'] as $j){
  if(($j['order']??'')===$oid&&($j['kind']??'')==='auto')pp1822_reply(200,['ok'=>true,'job'=>$j['id'],'duplicate'=>true,'state'=>$j['state']??'unknown','station_seen_ago'=>pp1822_station_age($state['station'],$now)]);
 }
 $active=array_filter($state['jobs'],static fn($j)=>in_array($j['state']??'',['queued','sent'],true));
 if(count($active)>=30)pp1822_reply(429,['ok'=>false,'error'=>'queue_full']);
 // The same order sent twice within 5 s is one press, not two tickets.
 foreach($active as $j){if(($j['order']??'')===$oid&&($j['kind']??'')===$kind&&$now-(int)($j['at']??0)<5)pp1822_reply(200,['ok'=>true,'job'=>$j['id'],'duplicate'=>true,'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);}
 $id=bin2hex(random_bytes(8));
 $state['jobs'][]=['id'=>$id,'order'=>$oid,'number'=>$clean['number'],'kind'=>$kind,'at'=>$now,'state'=>'queued','tries'=>0,'details'=>$clean];
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true,'job'=>$id,'waiting'=>pp1822_waiting($state['jobs']),'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);
}
if($action==='next'){
 $name=pp1822_str($in['station']??'',24,'/^[A-Za-z0-9 ._-]*$/');
 $state['station']=['seen'=>$now,'name'=>$name];
 $pick=null;
 foreach($state['jobs'] as $i=>$j){
  $st=$j['state']??'';
  if(!isset($j['details']))continue;
  // v18.23: never auto-resubmit a job after it was handed to a device. The browser may have printed before losing the acknowledgement.
  if($st==='queued'){$pick=$i;break;}
 }
 $out=null;
 if($pick!==null){
  $state['jobs'][$pick]['state']='sent';$state['jobs'][$pick]['sent_at']=$now;$state['jobs'][$pick]['tries']=(int)($state['jobs'][$pick]['tries']??0)+1;
  $j=$state['jobs'][$pick];$out=['id'=>$j['id'],'kind'=>$j['kind'],'details'=>$j['details']];
 }
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true,'job'=>$out,'waiting'=>pp1822_waiting($state['jobs'])]);
}
if($action==='done'){
 $jid=$in['job']??'';
 if(!is_string($jid)||!preg_match('/^[a-f0-9]{16}$/D',$jid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_job']);
 $found=false;
 foreach($state['jobs'] as $i=>$j){if(($j['id']??'')===$jid&&in_array($j['state']??'',['sent','needs_review'],true)){$state['jobs'][$i]['state']=!empty($in['printed'])?'submitted':'failed';$state['jobs'][$i]['done_at']=$now;unset($state['jobs'][$i]['details']);$found=true;break;}}
 if(!$found)pp1822_reply(404,['ok'=>false,'error'=>'not_found']);
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true]);
}
pp1822_reply(422,['ok'=>false,'error'=>'invalid_action']);
