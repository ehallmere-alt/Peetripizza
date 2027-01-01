<?php
/**
 * v18.22 print hub: a tablet sends a ticket, the kitchen computer (Chrome with --kiosk-printing) prints it.
 * One queue per pizzeria (session pizzeria id). Only logged-in kitchen devices can use it.
 * A job keeps the ticket data only until it is printed or 30 minutes old; then only id/number/state stay for 10 minutes.
 * The customer phone is part of the ticket (kitchen only) and is never written to logs. Nothing is sent to peetripizza.ee.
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
 if((int)($_SERVER['CONTENT_LENGTH']??0)>131072)pp1822_reply(413,['ok'=>false,'error'=>'too_large']);
 if(!preg_match('~^application/json(?:\s*;|\s*$)~i',(string)($_SERVER['CONTENT_TYPE']??'')))pp1822_reply(415,['ok'=>false,'error'=>'json_required']);
}
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1822_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$file=$dir.'/print-queue-'.$pid.'.json';
$lock=@fopen($dir.'/print-queue-'.$pid.'.lock','c');
if(!$lock||!flock($lock,LOCK_EX))pp1822_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$state=['jobs'=>[],'station'=>null,'agent'=>null]; // v18.62: 'agent' = the Windows print agent (api/print-agent-v1862.php)
if(is_file($file)){
 $raw=@file_get_contents($file);
 $json=is_string($raw)&&strlen($raw)<8000000?json_decode($raw,true):null;
 if(is_array($json)){foreach(['jobs','station','agent'] as $k)if(is_array($json[$k]??null))$state[$k]=$json[$k];}
}
$now=time();
// Forget ticket data after 30 min, forget the job after 40 min, printed jobs lose their data at once.
$jobs=[];
foreach($state['jobs'] as $j){
 if(!is_array($j)||!is_string($j['id']??null))continue;
 $age=$now-(int)($j['at']??0);
 if(in_array($j['state']??'',['queued','sent'],true)&&$age>1800)$j['state']='expired';
 // v21.0.39: a ticket nobody printed in 30 min stays known for 3 h (id, order, number only), so the card can say it.
 if($age>2400&&!(($j['state']??'')==='expired'&&$age<=10800))continue;
 if($age>1800||in_array($j['state']??'',['printed','failed'],true))unset($j['details'],$j['html']);
 $jobs[]=$j;
}
$state['jobs']=array_slice($jobs,-60);
function pp1822_save(string $file,array $state): void {
 $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
 $data=json_encode($state,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 if(!is_string($data)||file_put_contents($tmp,$data,LOCK_EX)===false||!rename($tmp,$file)){@unlink($tmp);error_log('[Peetri print-queue v18.22] save_failure');pp1822_reply(503,['ok'=>false,'error'=>'storage_write_failed']);}
 @chmod($file,0600);
}
function pp1822_age(?array $st,int $now): ?int {return is_array($st)&&isset($st['seen'])?max(0,$now-(int)$st['seen']):null;}
// v18.62: "the kitchen computer answers" = the Chrome kitchen page or the Windows print agent, whichever was seen last.
function pp1822_station_age(?array $st,int $now): ?int {global $state;$a=pp1822_age($st,$now);$b=pp1822_age(is_array($state['agent']??null)?$state['agent']:null,$now);return $a===null?$b:($b===null?$a:min($a,$b));}
function pp1822_agent_alive(array $state,int $now): bool {$a=pp1822_age(is_array($state['agent']??null)?$state['agent']:null,$now);return $a!==null&&$a<=20;}
function pp1822_waiting(array $jobs): int {return count(array_filter($jobs,static fn($j)=>in_array($j['state']??'',['queued','sent'],true)));}
function pp1822_str($v,int $max,string $re='/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u'): string {
 if(!is_string($v)&&!is_int($v)&&!is_float($v))return '';
 $s=trim((string)$v);
 if(!preg_match($re,$s))return '';
 return mb_substr($s,0,$max);
}
// v19.10: an order ticket that has waited over 60 s (nobody printed it yet) → the card shows «Tšekk ootab · Prindi uuesti».
// Only job id, order id and number: no customer data.
function pp19100_stuck(array $jobs,int $now): array {
 $out=[];$wait=max(1,(int)(getenv('PP19100_WAIT_S')?:60)); // the env value is for the dev test server only
 foreach($jobs as $j){
  if(!in_array($j['state']??'',['queued','sent'],true)||!isset($j['details']))continue;
  if(!in_array($j['kind']??'',['auto','manual','copy','retry'],true))continue;
  if($now-max((int)($j['at']??0),(int)($j['again_at']??0))<$wait)continue;
  $out[]=['job'=>(string)$j['id'],'order'=>(string)($j['order']??''),'number'=>(string)($j['number']??'')];
 }
 return array_slice($out,-30);
}
// v21.0.39: order tickets that were never printed: 30 min passed or the kitchen computer could not print. A newer ticket of the same order
// (or one already in the queue) takes the order off this list. Only order id and number.
function pp213900_lost(array $jobs,int $now): array {
 $last=[];
 foreach($jobs as $j){
  $o=(string)($j['order']??'');
  if($o===''||!in_array($j['kind']??'',['auto','manual','copy','retry'],true))continue;
  if(!in_array($j['kind'],['auto','manual'],true)&&!isset($last[$o])&&($j['state']??'')!=='printed')continue; // a second copy that did not come out is not a missing ticket
  if(($last[$o]['state']??'')==='printed')continue;
  $last[$o]=$j;
 }
 $out=[];foreach($last as $o=>$j)if(in_array($j['state']??'',['expired','failed'],true))$out[]=['order'=>(string)$o,'number'=>(string)($j['number']??'')];
 return array_slice($out,-30);
}
if($method==='GET'){
 $ag=is_array($state['agent'])?$state['agent']:null;
 pp1822_reply(200,['ok'=>true,'waiting'=>pp1822_waiting($state['jobs']),'stuck'=>pp19100_stuck($state['jobs'],$now),'lost'=>pp213900_lost($state['jobs'],$now),'station_seen_ago'=>pp1822_station_age($state['station'],$now),'station'=>is_array($state['station'])?(string)($state['station']['name']??''):'',
  'agent_seen_ago'=>pp1822_age($ag,$now),'agent_printer'=>$ag?(string)($ag['printer']??''):'','agent_error'=>$ag?(string)($ag['error']??''):'','agent_version'=>$ag?(string)($ag['ver']??''):'']);
}
$in=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($in))pp1822_reply(422,['ok'=>false,'error'=>'invalid_json']);
$action=$in['action']??'';
if($action==='enqueue'){
 $d=$in['details']??null;$kind=$in['kind']??'manual';
 if(!is_array($d))pp1822_reply(422,['ok'=>false,'error'=>'invalid_details']);
 if(!in_array($kind,['manual','copy','retry','test','auto','summary'],true))pp1822_reply(422,['ok'=>false,'error'=>'invalid_kind']);
 $oid=$d['id']??'';
 if($kind==='summary'){
  // v18.47: day summary (Statistika → Prindi päeva kokkuvõte) printed on the kitchen computer. Numbers only, no customer data.
  if(!is_string($oid)||!preg_match('/^sum-\d{8}$/D',$oid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_order']);
  $s=is_array($d['summary']??null)?$d['summary']:[];
  $int=static fn($v,int $max):int=>is_numeric($v)?max(0,min($max,(int)$v)):0;
  $one=static fn($v):?float=>is_numeric($v)?round(max(0,min(999,(float)$v)),1):null;
  $date=is_string($s['date']??null)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s['date'])?$s['date']:'';
  $clean=['id'=>$oid,'number'=>'Päev','summary'=>['date'=>$date,'label'=>pp1822_str($s['label']??'',60),
   'orders'=>$int($s['orders']??0,100000),'pizzas'=>$int($s['pizzas']??0,100000),'amount_cents'=>$int($s['amount_cents']??0,1000000000),
   'avg_check_cents'=>isset($s['avg_check_cents'])&&is_numeric($s['avg_check_cents'])?$int($s['avg_check_cents'],100000000):null,
   'prep_avg'=>$one($s['prep_avg']??null),'late'=>$int($s['late']??0,100000),'with_deadline'=>$int($s['with_deadline']??0,100000),
   'k'=>$int($s['k']??0,100000),'d'=>$int($s['d']??0,100000),'h'=>$int($s['h']??0,100000),'items'=>[],
   'brand'=>($s['brand']??'')==='pappa'?'pappa':'peetri']];
  // v18.50: what was sold today, product name → count (no customer data)
  foreach(array_slice(is_array($s['items']??null)?$s['items']:[],0,40) as $it){
   if(!is_array($it))continue;$nm=pp1822_str($it[0]??'',60);$q=$int($it[1]??0,100000);
   if($nm!==''&&$q>0)$clean['summary']['items'][]=[$nm,$q];
  }
 }else{
 if(!is_string($oid)||!preg_match('/^(?:live-[a-f0-9]{24}|demo-[a-z0-9-]{1,24})$/D',$oid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_order']);
 $items=[];
 foreach(array_slice(is_array($d['items']??null)?$d['items']:[],0,80) as $it){
  if(!is_array($it))continue;$name=pp1822_str($it[0]??'',1000);$q=filter_var($it[1]??1,FILTER_VALIDATE_INT);
  if($name==='')continue;$items[]=[$name,max(1,min(999,$q===false?1:$q))];
 }
 if(!$items)pp1822_reply(422,['ok'=>false,'error'=>'no_items']);
 $clean=['id'=>$oid,'number'=>pp1822_str($d['number']??'',24),'items'=>$items,
  'customerName'=>pp1822_str($d['customerName']??($d['customer']??''),80),
  'customerPhone'=>pp1822_str($d['customerPhone']??'',30,'/^[0-9+ ()-]*$/'),
  'customerAddress'=>pp1822_str($d['customerAddress']??'',140),'addressNote'=>pp1822_str($d['addressNote']??'',200), // v21.0.61: courier ticket; gone with the details after printing
  'dineIn'=>!empty($d['dineIn']),'serving'=>pp1822_str($d['serving']??'',20,'/^[A-Za-z_-]*$/'),
  'payment'=>pp1822_str($d['payment']??'',40),'note'=>pp1822_str($d['note']??'',1000,'/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]*$/u'),
  'created'=>max(0,(int)($d['created']??0)),'deadline'=>max(0,(int)($d['deadline']??0)),
  'preorder'=>!empty($d['preorder']),'startAt'=>max(0,(int)($d['startAt']??0))]; // v18.55.1
 }
 // v21.0.39: the tablet did not hear our answer and sends the same ticket again (same key): one ticket, not two.
 $key=$in['key']??'';$key=is_string($key)&&preg_match('/^[a-f0-9]{16}$/D',$key)?$key:'';
 $h=$in['html']??null;$h=is_string($h)&&strlen($h)<=100000&&preg_match('/^<!doctype html>/i',$h)&&mb_check_encoding($h,'UTF-8')?$h:null;
 $agent=$h!==null&&pp1822_agent_alive($state,$now); // the Windows agent prints it: the tablet writes it into the print log
 if($key!=='')foreach($state['jobs'] as $j)if(($j['key']??'')===$key&&($j['order']??'')===$oid)pp1822_reply(200,['ok'=>true,'job'=>$j['id'],'duplicate'=>true,'again'=>true,'agent'=>$agent,'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);
 $active=array_filter($state['jobs'],static fn($j)=>in_array($j['state']??'',['queued','sent'],true));
 if(count($active)>=30)pp1822_reply(429,['ok'=>false,'error'=>'queue_full']);
 // v18.33: the "Võta vastu" ticket ('auto') goes to the queue once per order, ever (while the job is remembered).
 if($kind==='auto'){foreach($state['jobs'] as $j){if(($j['order']??'')===$oid&&($j['kind']??'')==='auto')pp1822_reply(200,['ok'=>true,'job'=>$j['id'],'duplicate'=>true,'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);}}
 // The same order sent twice within 5 s is one press, not two tickets.
 foreach($active as $j){if(($j['order']??'')===$oid&&($j['kind']??'')===$kind&&$now-(int)($j['at']??0)<5)pp1822_reply(200,['ok'=>true,'job'=>$j['id'],'duplicate'=>true,'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);}
 $id=bin2hex(random_bytes(8));
 $job=['id'=>$id,'order'=>$oid,'number'=>$clean['number'],'kind'=>$kind,'at'=>$now,'state'=>'queued','tries'=>0,'details'=>$clean]+($key!==''?['key'=>$key]:[]);
 // v18.62: the finished ticket (same HTML Chrome prints) for the Windows print agent. Kept only as long as the details.
 if($h!==null)$job['html']=$h;
 $state['jobs'][]=$job;
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true,'job'=>$id,'agent'=>$agent,'waiting'=>pp1822_waiting($state['jobs']),'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);
}
if($action==='next'){
 $name=pp1822_str($in['station']??'',24,'/^[A-Za-z0-9 ._-]*$/');
 $state['station']=['seen'=>$now,'name'=>$name];
 $pick=null;$agentOn=pp1822_agent_alive($state,$now);
 foreach($state['jobs'] as $i=>$j){
  $st=$j['state']??'';
  if(!isset($j['details']))continue;
  // v18.62: while the Windows print agent answers, it prints the tickets that have HTML; Chrome takes the rest (fallback).
  if($agentOn&&isset($j['html'])&&empty($j['agent_failed']))continue;
  // A job handed out but not reported back in 90 s goes out again (at most 3 times).
  if($st==='queued'||($st==='sent'&&$now-(int)($j['sent_at']??0)>90&&(int)($j['tries']??0)<3)){$pick=$i;break;}
 }
 $out=null;
 if($pick!==null){
  $state['jobs'][$pick]['state']='sent';$state['jobs'][$pick]['sent_at']=$now;$state['jobs'][$pick]['tries']=(int)($state['jobs'][$pick]['tries']??0)+1;
  $j=$state['jobs'][$pick];$out=['id'=>$j['id'],'kind'=>$j['kind'],'details'=>$j['details'],'agent_failed'=>!empty($j['agent_failed'])];
 }
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true,'job'=>$out,'waiting'=>pp1822_waiting($state['jobs'])]);
}
// v18.65: the kitchen page made the HTML for a ticket that came without it (old tablet page) → back to the queue for the agent.
if($action==='attach'){
 $jid=$in['job']??'';$h=$in['html']??null;
 if(!is_string($jid)||!preg_match('/^[a-f0-9]{16}$/D',$jid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_job']);
 if(!is_string($h)||strlen($h)>100000||!preg_match('/^<!doctype html>/i',$h)||!mb_check_encoding($h,'UTF-8'))pp1822_reply(422,['ok'=>false,'error'=>'invalid_html']);
 foreach($state['jobs'] as $i=>$j){
  if(($j['id']??'')!==$jid)continue;
  if(!isset($j['details']))pp1822_reply(409,['ok'=>false,'error'=>'gone']);
  $state['jobs'][$i]['html']=$h;$state['jobs'][$i]['state']='queued';unset($state['jobs'][$i]['sent_at']);
  $state['jobs'][$i]['tries']=max(0,(int)($j['tries']??1)-1);
  pp1822_save($file,$state);pp1822_reply(200,['ok'=>true]);
 }
 pp1822_reply(404,['ok'=>false,'error'=>'not_found']);
}
// v19.10: «Prindi uuesti» on a waiting ticket: the same job goes back to the queue with fresh tries (no second ticket).
// A job the Windows agent failed on stays for the Chrome kitchen page, as before.
if($action==='again'){
 $ids=$in['jobs']??null;
 if(!is_array($ids)||!$ids||count($ids)>10)pp1822_reply(422,['ok'=>false,'error'=>'invalid_job']);
 foreach($ids as $jid)if(!is_string($jid)||!preg_match('/^[a-f0-9]{16}$/D',$jid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_job']);
 $n=0;
 foreach($state['jobs'] as $i=>$j){
  if(!in_array($j['id']??'',$ids,true)||!in_array($j['state']??'',['queued','sent'],true)||!isset($j['details']))continue;
  $state['jobs'][$i]['state']='queued';$state['jobs'][$i]['tries']=0;$state['jobs'][$i]['again_at']=$now;unset($state['jobs'][$i]['sent_at']);$n++;
 }
 if($n)pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true,'again'=>$n,'station_seen_ago'=>pp1822_station_age($state['station'],$now)]);
}
if($action==='done'){
 $jid=$in['job']??'';
 if(!is_string($jid)||!preg_match('/^[a-f0-9]{16}$/D',$jid))pp1822_reply(422,['ok'=>false,'error'=>'invalid_job']);
 $found=false;
 foreach($state['jobs'] as $i=>$j){if(($j['id']??'')===$jid){$state['jobs'][$i]['state']=!empty($in['printed'])?'printed':'failed';$state['jobs'][$i]['done_at']=$now;unset($state['jobs'][$i]['details'],$state['jobs'][$i]['html']);$found=true;break;}}
 if(!$found)pp1822_reply(404,['ok'=>false,'error'=>'not_found']);
 pp1822_save($file,$state);
 pp1822_reply(200,['ok'=>true]);
}
pp1822_reply(422,['ok'=>false,'error'=>'invalid_action']);
