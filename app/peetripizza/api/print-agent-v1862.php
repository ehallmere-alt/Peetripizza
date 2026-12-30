<?php
/**
 * v18.62 print agent: the kitchen Windows PC prints tickets on the POS-58 with no Chrome and no print dialog.
 * Owner: Chrome restarted after an update without --kiosk-printing and the print dialog came back.
 *
 * - The tablet (or the PC page) still puts the ticket into the same queue (print-queue-v1822.php). It now also sends the
 *   finished ticket HTML (the same one Chrome prints), so the agent prints exactly the same ticket.
 * - A small PowerShell agent on the PC (print-agent/agent.ps1) asks this endpoint for the next ticket every 2 s with its
 *   own token, draws the HTML with the browser that is already on the PC (Edge / Chrome, headless, hidden), and sends the
 *   picture to the Windows printer. No dialog. No extra software.
 * - The Chrome kitchen page ("See arvuti on köögi printer") stays as the fallback: while the agent answers, Chrome only
 *   prints what the agent cannot (old tickets without HTML, or a ticket the agent failed on); if the agent is silent
 *   for 20 s, Chrome prints everything as before.
 *
 * Token: one per pizzeria, made in Seaded → Printer by a logged-in kitchen ("Paigalda"). Only its SHA-256 is stored
 * (private_data/print-agents.json). Making a new one switches the old one off. Nothing is sent to peetripizza.ee.
 * The ticket HTML contains the customer name/phone (kitchen only, as before) and is never written to logs.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
const PP1862_AGENT_VERSION='18.67.0';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1862_reply(int $http,array $data): never {
 http_response_code($http);
 header('Content-Type: application/json; charset=utf-8');
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 exit;
}
$method=$_SERVER['REQUEST_METHOD']??'GET';
$appDir=dirname(__DIR__);

/* 1. The agent's own files (no secrets inside): GET ?file=setup | agent */
if($method==='GET'&&isset($_GET['file'])){
 $f=['setup'=>'setup.ps1','agent'=>'agent.ps1'][(string)$_GET['file']]??null;
 $p=$f?$appDir.'/print-agent/'.$f:'';
 if(!$f||!is_file($p)){http_response_code(404);header('Content-Type: text/plain; charset=utf-8');echo 'not found';exit;}
 header('Content-Type: text/plain; charset=utf-8');
 readfile($p);exit;
}

$dir=$appDir.'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1862_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$tokFile=$dir.'/print-agents.json';
function pp1862_tokens(string $file): array {
 if(!is_file($file))return [];
 $j=json_decode((string)@file_get_contents($file),true);
 return is_array($j)?$j:[];
}
function pp1862_write(string $file,array $data): void {
 $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
 $raw=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 if(!is_string($raw)||file_put_contents($tmp,$raw,LOCK_EX)===false||!rename($tmp,$file)){@unlink($tmp);error_log('[Peetri print-agent v18.62] save_failure');pp1862_reply(503,['ok'=>false,'error'=>'storage_write_failed']);}
 @chmod($file,0600);
}
function pp1862_str($v,int $max): string {
 if(!is_string($v)&&!is_int($v))return '';
 $s=preg_replace('/[\x00-\x1F\x7F]+/u',' ',trim((string)$v));
 return is_string($s)?mb_substr($s,0,$max):'';
}

/* 2. The agent (no login, token in the X-Peetri-Agent header) */
$token=(string)($_SERVER['HTTP_X_PEETRI_AGENT']??'');
if($token!==''){
 if($method!=='POST')pp1862_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
 if(!preg_match('/^[a-f0-9]{64}$/D',$token))pp1862_reply(401,['ok'=>false,'error'=>'bad_token']);
 if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)pp1862_reply(413,['ok'=>false,'error'=>'too_large']);
 $hash=hash('sha256',$token);$pid=0;$label='';
 foreach(pp1862_tokens($tokFile) as $k=>$t){if(is_array($t)&&is_string($t['hash']??null)&&hash_equals($t['hash'],$hash)){$pid=(int)$k;$label=(string)($t['label']??'');break;}}
 if($pid<1)pp1862_reply(401,['ok'=>false,'error'=>'bad_token']);
 $in=json_decode((string)file_get_contents('php://input'),true);
 if(!is_array($in))$in=[];
 $action=(string)($in['action']??'');
 if($action==='hello')pp1862_reply(200,['ok'=>true,'pizzeria'=>$label,'agent_version'=>PP1862_AGENT_VERSION]);
 if(!in_array($action,['next','done'],true))pp1862_reply(422,['ok'=>false,'error'=>'invalid_action']);
 $file=$dir.'/print-queue-'.$pid.'.json';
 $lock=@fopen($dir.'/print-queue-'.$pid.'.lock','c');
 if(!$lock||!flock($lock,LOCK_EX))pp1862_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
 $state=['jobs'=>[],'station'=>null,'agent'=>null];
 if(is_file($file)){
  $raw=@file_get_contents($file);
  $json=is_string($raw)&&strlen($raw)<8000000?json_decode($raw,true):null;
  if(is_array($json)){foreach(['jobs','station','agent'] as $k)if(is_array($json[$k]??null))$state[$k]=$json[$k];}
 }
 $now=time();
 $before=is_array($state['agent'])?$state['agent']:[];
 $prevErr=is_array($state['agent'])?(string)($state['agent']['error']??''):'';
 $state['agent']=['seen'=>$now,'printer'=>pp1862_str($in['printer']??'',60),'ver'=>pp1862_str($in['ver']??'',20),'error'=>$prevErr];
 if($action==='next'){
  if(array_key_exists('error',$in))$state['agent']['error']=pp1862_str($in['error'],160);
  $pick=null;
  foreach($state['jobs'] as $i=>$j){
   if(!is_array($j)||!isset($j['details'])||!is_string($j['html']??null)||!empty($j['agent_failed']))continue;
   if($now-(int)($j['at']??0)>1800)continue;
   $st=$j['state']??'';
   if($st==='queued'||($st==='sent'&&$now-(int)($j['sent_at']??0)>90&&(int)($j['tries']??0)<3)){$pick=$i;break;}
  }
  $out=null;
  if($pick!==null){
   $state['jobs'][$pick]['state']='sent';$state['jobs'][$pick]['sent_at']=$now;$state['jobs'][$pick]['by']='agent';
   $state['jobs'][$pick]['tries']=(int)($state['jobs'][$pick]['tries']??0)+1;
   $j=$state['jobs'][$pick];$out=['id'=>$j['id'],'kind'=>(string)($j['kind']??''),'number'=>(string)($j['number']??''),'html'=>$j['html']];
  }
  // v21.0.51: nothing to print and nothing new to say: the whole queue is not written again every 2 s («seen» may be 6 s old, silent means 20 s)
  $a=$state['agent'];unset($a['seen']);$b=$before;unset($b['seen']);
  if($out!==null||$a!=$b||$now-(int)($before['seen']??0)>=6)pp1862_write($file,$state);
  pp1862_reply(200,['ok'=>true,'job'=>$out,'agent_version'=>PP1862_AGENT_VERSION]);
 }
 // done
 $jid=$in['job']??'';
 if(!is_string($jid)||!preg_match('/^[a-f0-9]{16}$/D',$jid))pp1862_reply(422,['ok'=>false,'error'=>'invalid_job']);
 $found=false;
 foreach($state['jobs'] as $i=>$j){
  if(($j['id']??'')!==$jid)continue;$found=true;
  if(!empty($in['printed'])){
   $state['jobs'][$i]['state']='printed';$state['jobs'][$i]['done_at']=$now;unset($state['jobs'][$i]['details'],$state['jobs'][$i]['html']);
   $state['agent']['error']='';
  }else{
   // The agent could not print it: back to the queue for the Chrome kitchen page (fallback), the agent leaves it alone.
   $state['jobs'][$i]['state']='queued';$state['jobs'][$i]['agent_failed']=1;unset($state['jobs'][$i]['sent_at']);
   $state['agent']['error']=pp1862_str($in['error']??'print_failed',160);
  }
  break;
 }
 if(!$found)pp1862_reply(404,['ok'=>false,'error'=>'not_found']);
 pp1862_write($file,$state);
 pp1862_reply(200,['ok'=>true]);
}

/* 3. Seaded → Printer (logged-in kitchen): make or switch off the agent token */
pp_require_login();
$loc=$_SESSION['pp_pizzeria']??null;
$pid=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$pid||$pid<1)pp1862_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
if($method!=='POST')pp1862_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1862_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
$in=json_decode((string)file_get_contents('php://input'),true);
$action=is_array($in)?(string)($in['action']??''):'';
$lock=@fopen($dir.'/print-agents.lock','c');
if(!$lock||!flock($lock,LOCK_EX))pp1862_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
if($action!=='status'&&!pp214700_aside($tokFile))pp1862_reply(503,['ok'=>false,'error'=>'storage_unavailable']); // v21.0.48
$all=pp1862_tokens($tokFile);
if($action==='create'){
 $t=bin2hex(random_bytes(32));
 $all[(string)$pid]=['hash'=>hash('sha256',$t),'created'=>time(),'label'=>pp1862_str((string)($loc['name']??''),60)];
 pp1862_write($tokFile,$all);
 pp1862_reply(200,['ok'=>true,'token'=>$t]);
}
if($action==='revoke'){
 unset($all[(string)$pid]);
 pp1862_write($tokFile,$all);
 pp1862_reply(200,['ok'=>true]);
}
if($action==='status')pp1862_reply(200,['ok'=>true,'installed'=>isset($all[(string)$pid]),'created'=>(int)($all[(string)$pid]['created']??0)]);
pp1862_reply(422,['ok'=>false,'error'=>'invalid_action']);
