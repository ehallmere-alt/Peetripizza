<?php
// Peetri Pizza 18.68 — owner 09.12: «там где заказы готовые — все заказы за месяц».
// Handed-over orders («Üle antud») are kept on OUR server for 31 days so the Valmis block can show a month,
// even after peetripizza.ee stops returning them (the site only returns the last ~65 orders).
// Only what the kitchen card needs: number, name, products, sum, serving, payment, times, stars.
// No phone, no address, no email. Nothing is sent to peetripizza.ee.
//   GET  ?days=1        → per-day counts and sums for the last 31 days
//   GET  ?day=YYYY-MM-DD → orders handed over that day (Tallinn), newest first
//   POST {key, order}    → remember one handed-over order (idempotent)
//   POST {key, remove:true} → forget it (Üle antud was undone)
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1868_reply(int $code,array $body): never {http_response_code($code);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$loc=$_SESSION['pp_pizzeria']??null;
$id=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$id||$id<1)pp1868_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true))pp1868_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if($method==='POST'&&!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1868_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
if($method==='POST'&&(int)($_SERVER['CONTENT_LENGTH']??0)>32768)pp1868_reply(413,['ok'=>false,'error'=>'body_too_large']);
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1868_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$file=$dir.'/handed-'.$id.'.json';
$lock=@fopen($dir.'/handed-'.$id.'.lock','c');
if(!$lock||!flock($lock,$method==='POST'?LOCK_EX:LOCK_SH))pp1868_reply(503,['ok'=>false,'error'=>'lock_unavailable']);
$records=[];
if(is_file($file)){
 $raw=@file_get_contents($file);$decoded=is_string($raw)?json_decode($raw,true):null;
 if(is_array($decoded))$records=$decoded;
 // v21.0.40: a file that can not be read right now is not an empty month; a damaged one is put aside, not written over
 elseif($raw===false)pp1868_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
 elseif($method==='POST'&&trim($raw)!==''&&!@rename($file,$file.'.vigane-'.date('Ymd-His')))pp1868_reply(503,['ok'=>false,'error'=>'storage_corrupt']);
}
$tz=new DateTimeZone('Europe/Tallinn');
$dayOf=static function(string $iso)use($tz):string{try{return (new DateTimeImmutable($iso))->setTimezone($tz)->format('Y-m-d');}catch(Throwable $e){return '';}};
$keep=(new DateTimeImmutable('now',$tz))->modify('-31 days')->format('Y-m-d');

if($method==='GET'){
 if(isset($_GET['days'])){
  $days=[];
  foreach($records as $key=>$r){
   if(!is_array($r))continue;$d=$dayOf((string)($r['handed_at']??''));if($d===''||$d<$keep)continue;
   $scope=str_starts_with((string)$key,'demo:')?'demo':'live';
   $days[$scope][$d]['count']=($days[$scope][$d]['count']??0)+1;
   $days[$scope][$d]['sum']=round(($days[$scope][$d]['sum']??0)+(float)($r['amount']??0),2);
  }
  $out=[];foreach(['live','demo'] as $s){$list=[];foreach(($days[$s]??[]) as $d=>$v)$list[]=['date'=>$d,'count'=>$v['count'],'sum'=>$v['sum']];usort($list,static fn($a,$b)=>strcmp($b['date'],$a['date']));$out[$s]=$list;}
  pp1868_reply(200,['ok'=>true,'days'=>$out,'keep_days'=>31,'scope'=>'local_server_only']);
 }
 $day=$_GET['day']??'';
 if(!is_string($day)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))pp1868_reply(422,['ok'=>false,'error'=>'invalid_day']);
 $rows=[];
 foreach($records as $key=>$r){if(is_array($r)&&$dayOf((string)($r['handed_at']??''))===$day)$rows[]=['key'=>(string)$key]+$r;}
 usort($rows,static fn($a,$b)=>strcmp((string)$b['handed_at'],(string)$a['handed_at']));
 pp1868_reply(200,['ok'=>true,'day'=>$day,'orders'=>array_slice($rows,0,600),'scope'=>'local_server_only']);
}

$payload=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($payload))pp1868_reply(422,['ok'=>false,'error'=>'invalid_json']);
$key=$payload['key']??null;
if(!is_string($key)||!preg_match('/^(?:live:live-[a-f0-9]{24}|demo:demo-[a-zA-Z0-9-]{1,80})$/D',$key))pp1868_reply(422,['ok'=>false,'error'=>'invalid_key']);
$known=isset($records[$key]);$before=$records[$key]??null;
if(($payload['remove']??false)===true){unset($records[$key]);}
else{
 $o=$payload['order']??null;if(!is_array($o))pp1868_reply(422,['ok'=>false,'error'=>'invalid_order']);
 $str=static fn($v,int $n):string=>mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u',' ',is_scalar($v)?(string)$v:'')??''),0,$n);
 $iso=static function($v):?string{if(!is_string($v)||strlen($v)>35)return null;try{return (new DateTimeImmutable($v))->format(DATE_ATOM);}catch(Throwable $e){return null;}};
 $handed=$iso($payload['handed_at']??null);if($handed===null)pp1868_reply(422,['ok'=>false,'error'=>'invalid_handed_at']);
 $items=[];foreach(array_slice(is_array($o['items']??null)?$o['items']:[],0,80) as $it){if(!is_array($it))continue;$name=$str($it[0]??'',1000);if($name==='')continue;$items[]=[$name,max(0,min(99,(int)($it[1]??1)))];}
 $rating=null;if(is_array($o['rating']??null)){foreach(['taste','service','process'] as $k){$v=$o['rating'][$k]??null;if(is_numeric($v)&&$v>=1&&$v<=5)$rating[$k]=(float)$v;}}
 $records[$key]=[
  'number'=>$str($o['number']??'',20),
  'name'=>$str($o['customerName']??'',90),
  'items'=>$items,
  'amount'=>round(max(0,min(100000,(float)($o['amount']??0))),2),
  'serving'=>($o['serving']??'')==='delivery'?'delivery':(!empty($o['dineIn'])?'dinein':'takeaway'),
  'payment'=>$str($o['payment']??'',20),
  'created_at'=>$iso($o['created_at']??null),
  'ready_at'=>$iso($o['ready_at']??null),
  'handed_at'=>$handed,
  'rating'=>$rating,
  // v19.81 owner 23.12: «клиент написал сообщение, сообщение тоже пиши» — the customer's note, as on the card in work and the ticket.
  // Kitchen data like the name (31 days). A phone-like number in it is not kept.
  'note'=>trim((string)preg_replace('/\+?\d[\d \-]{5,}\d/u','…',$str($o['note']??'',1000))),
 ];
}
if($known&&($records[$key]??null)==$before)pp1868_reply(200,['ok'=>true,'known'=>true,'scope'=>'local_server_only']); // v21.0.40: nothing new, no write
// keep 31 days, at most 9000 orders
foreach($records as $k=>$r){if(!is_array($r)||$dayOf((string)($r['handed_at']??''))<$keep)unset($records[$k]);}
if(count($records)>9000){uasort($records,static fn($a,$b)=>strcmp((string)$a['handed_at'],(string)$b['handed_at']));$records=array_slice($records,-9000,null,true);}
$json=json_encode($records,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
if($json===false)pp1868_reply(503,['ok'=>false,'error'=>'encode_failed']);
$tmp=$file.'.'.bin2hex(random_bytes(8)).'.tmp';
if(file_put_contents($tmp,$json,LOCK_EX)===false||!rename($tmp,$file)){@unlink($tmp);pp1868_reply(503,['ok'=>false,'error'=>'write_failed']);}
@chmod($file,0600);
pp1868_reply(200,['ok'=>true,'known'=>$known,'scope'=>'local_server_only']);
