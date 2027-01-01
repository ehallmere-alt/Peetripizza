<?php
/**
 * v17.14 Kitchen Analytics: preparation time, load by hour and late orders.
 * Kept per pizzeria in private_data/analytics-<id>.json: order id, number and four times only
 * (created, deadline, accepted, ready). No customer data, no staff names, no ratings.
 * GET  ?period=today|yesterday|7d  -> merges the kitchen status events, returns the numbers.
 * POST {action:'sync', orders:[{id,number,created,deadline}]} -> stores times seen on the tablet (LIVE only).
 * v17.19: sync may also carry amount (m, cents), service (s: k=kaasa, d=kuller, h=kohapeal) and product counts (z: name->qty,
 * product names only, max 30). Daily totals go to private_data/analytics-days-<id>.json and are kept forever, so
 * ?period=month|lastmonth|all work after the 35-day order list is trimmed. Still no customer data.
 * Nothing is sent to peetripizza.ee.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1714a_reply(int $http,array $data): never {
 http_response_code($http);
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
 exit;
}
$loc=$_SESSION['pp_pizzeria']??null;
$id=is_array($loc)?filter_var($loc['id']??null,FILTER_VALIDATE_INT):false;
if(!$id||$id<1)pp1714a_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true))pp1714a_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if($method==='POST'){
 if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1714a_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
 if((int)($_SERVER['CONTENT_LENGTH']??0)>196608)pp1714a_reply(413,['ok'=>false,'error'=>'too_large']);
 if(!preg_match('~^application/json(?:\s*;|\s*$)~i',(string)($_SERVER['CONTENT_TYPE']??'')))pp1714a_reply(415,['ok'=>false,'error'=>'json_required']);
}
$period=$_GET['period']??'today';
if($method==='GET'&&!in_array($period,['today','yesterday','7d','month','lastmonth','all'],true))pp1714a_reply(422,['ok'=>false,'error'=>'invalid_period']);
// v19.1: the store (files, merge, daily totals) lives in auth/analytics-store-v1901.php; Robinsoni OS uses the same one.
require_once dirname(__DIR__).'/auth/analytics-store-v1901.php';
$sync=null;
if($method==='POST'){
 $in=json_decode((string)file_get_contents('php://input'),true);
 if(!is_array($in)||($in['action']??'')!=='sync'||!is_array($in['orders']??null)||count($in['orders'])>200)pp1714a_reply(422,['ok'=>false,'error'=>'invalid_request']);
 $sync=$in['orders'];
}
try{$pp1901=pp1901_analytics_apply((int)$id,$sync);}
catch(RuntimeException $e){pp1714a_reply(503,['ok'=>false,'error'=>$e->getMessage()==='storage_write_failed'?'storage_write_failed':'storage_unavailable']);}
$orders=$pp1901['orders'];$dayTotals=$pp1901['days'];$tz=new DateTimeZone('Europe/Tallinn');
if($method==='POST')pp1714a_reply(200,['ok'=>true,'stored'=>count($orders)]);
// Period in Tallinn time.
$today=(new DateTimeImmutable('now',$tz))->setTime(0,0);
$first=$dayTotals?new DateTimeImmutable(array_key_first($dayTotals).' 00:00',$tz):$today;
[$from,$to]=match($period){'yesterday'=>[$today->modify('-1 day'),$today],'7d'=>[$today->modify('-6 days'),$today->modify('+1 day')],
 'month'=>[$today->modify('first day of this month'),$today->modify('+1 day')],'lastmonth'=>[$today->modify('first day of last month'),$today->modify('first day of this month')],
 'all'=>[min($first,$today),$today->modify('+1 day')],default=>[$today,$today->modify('+1 day')]};
$fromMs=$from->getTimestamp()*1000;$toMs=$to->getTimestamp()*1000;
$hours=array_fill(0,24,0);$prep=[];$total=[];$late=[];$count=0;$withDeadline=0;$days=[];
foreach($orders as $oid=>$r){
 $start=(int)($r['c']??$r['a']??0);
 if($start<$fromMs||$start>=$toMs)continue;
 $count++;
 $h=(int)(new DateTimeImmutable('@'.intdiv($start,1000)))->setTimezone($tz)->format('G');$hours[$h]++;
 $day=(new DateTimeImmutable('@'.intdiv($start,1000)))->setTimezone($tz)->format('Y-m-d');$days[$day]=($days[$day]??0)+1;
 if(isset($r['a'],$r['f'])&&$r['f']>=$r['a']&&$r['f']-$r['a']<4*3600000)$prep[]=($r['f']-$r['a'])/60000;
 if(isset($r['c'],$r['f'])&&$r['f']>$r['c']&&$r['f']-$r['c']<4*3600000)$total[]=($r['f']-$r['c'])/60000;
 if(isset($r['d'],$r['f'])){$withDeadline++;if($r['f']>$r['d']+60000)$late[]=['number'=>(string)($r['n']??''),'late_min'=>(int)round(($r['f']-$r['d'])/60000),'ready'=>$r['f']];}
}
$avg=static fn(array $a)=>$a?round(array_sum($a)/count($a),1):null;
$median=static function(array $a){if(!$a)return null;sort($a);$n=count($a);return round($n%2?$a[intdiv($n,2)]:($a[$n/2-1]+$a[$n/2])/2,1);};
usort($late,static fn($a,$b)=>$b['ready']<=>$a['ready']);
$peak=max($hours);
ksort($days);
$fd=$from->format('Y-m-d');$td=$to->modify('-1 day')->format('Y-m-d');
$T=['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'late'=>0,'dl'=>0,'ps'=>0,'pn'=>0,'ts'=>0,'tn'=>0,'s'=>['k'=>0,'d'=>0,'h'=>0]];$Th=array_fill(0,24,0);$Tz=[];$Td=[];
foreach($dayTotals as $d=>$x){if($d<$fd||$d>$td||!is_array($x))continue;
 foreach(['n','m','mn','p','late','dl','ps','pn','ts','tn'] as $k)$T[$k]+=$x[$k]??0;
 foreach(['k','d','h'] as $k)$T['s'][$k]+=(int)($x['s'][$k]??0);
 foreach((array)($x['h']??[]) as $h=>$n)$Th[(int)$h]+=(int)$n;
 foreach((array)($x['z']??[]) as $nm=>$q)$Tz[$nm]=($Tz[$nm]??0)+(int)$q;
 $Td[$d]=['n'=>(int)($x['n']??0),'m'=>(int)($x['m']??0),'p'=>(int)($x['p']??0)];} // v17.51: pizzas per day for the CSV
arsort($Tz);
// v21.0.59: «Populaarsemad pitsad» had Coca-Cola and water on top. Pizza or not says the menu (same rule as in Robinsoni OS).
$Tp=$Tz;try{foreach(['sell-v19360','os-kodufoto-v20500','os-aasta-v201100'] as $f)require_once dirname(__DIR__).'/auth/'.$f.'.php';
 $Tp=array_filter($Tz,static fn($nm)=>!pp201100_not_pizza((string)$nm),ARRAY_FILTER_USE_KEY);}catch(Throwable $e){$Tp=$Tz;}
// v19.47 owner 18.12 «на кухне в статистике обозначь скоко кухня была закрыта»: KINNI on peetripizza.ee inside the site's own
// opening hours, from the journal of closings the tablets already keep (auth/os-tohusus-v19240.php). Read only; never breaks the report.
$closed=null;
try{
 require_once dirname(__DIR__).'/auth/os-tohusus-v19240.php';
 $cNow=(int)floor(microtime(true)*1000);$cSp=pp19240_spans((int)$id,$fromMs,min($toMs,$cNow),$cNow);
 $cBy=['ise'=>0.0,'omanik'=>0.0,'ajakava'=>0.0];$cMin=0.0;
 foreach($cSp as [$a,$b,$w]){$m=($b-$a)/60000;$cMin+=$m;$cBy[$w]=($cBy[$w]??0.0)+$m;}
 $closed=['seen'=>pp19240_read((int)$id)!==[],'min'=>(int)round($cMin),'n'=>count($cSp),'by'=>array_map(static fn($v)=>(int)round($v),$cBy),
  'list'=>in_array($period,['today','yesterday'],true)?array_map(static fn($r)=>['a'=>$r[0],'b'=>$r[1],'by'=>$r[2],'now'=>$r[3]&&$r[1]>=$cNow-PP19240_GAP_MS],array_slice($cSp,-12)):[]];
}catch(Throwable $e){$closed=null;}
$report=['orders'=>$T['n'],'amount_cents'=>$T['m'],'amount_orders'=>$T['mn'],'avg_check_cents'=>$T['mn']?(int)round($T['m']/$T['mn']):null,
 'pizzas'=>$T['p'],'prep_avg'=>$T['pn']?round($T['ps']/$T['pn'],1):null,'total_avg'=>$T['tn']?round($T['ts']/$T['tn'],1):null,
 'late'=>$T['late'],'with_deadline'=>$T['dl'],'service'=>$T['s'],'hours'=>$Th,'top'=>(object)array_slice($Tp,0,10,true),'items'=>(object)array_slice($Tz,0,40,true),'days'=>(object)$Td,'first_day'=>$dayTotals?array_key_first($dayTotals):null,'closed'=>$closed];
// v21.0.37: «today against yesterday» only up to the same minute; null when yesterday is not known order by order.
$sofar=null;
if($period==='today'){
 $yNow=(new DateTimeImmutable('now',$tz))->modify('-1 day');$yDay=$yNow->format('Y-m-d');$yA=$yNow->setTime(0,0)->getTimestamp()*1000;$yB=$yNow->getTimestamp()*1000;$all=0;$sofar=0;
 foreach($orders as $r){$c=(int)($r['c']??$r['a']??0);if($c<$yA||$c>=$fromMs)continue;$all++;if($c<=$yB)$sofar++;}
 if($all<1||$all<(int)($dayTotals[$yDay]['n']??0))$sofar=null;
}
pp1714a_reply(200,['ok'=>true,'period'=>$period,'report'=>$report,'yesterday_sofar'=>$sofar,'from'=>$from->format('Y-m-d'),'to'=>$to->modify('-1 day')->format('Y-m-d'),
 'orders'=>$count,'prep_avg'=>$avg($prep),'prep_median'=>$median($prep),'prep_count'=>count($prep),
 'total_avg'=>$avg($total),'total_count'=>count($total),
 'late'=>count($late),'with_deadline'=>$withDeadline,'late_list'=>array_slice($late,0,10),
 'hours'=>$hours,'peak_hour'=>$peak>0?array_search($peak,$hours,true):null,'days'=>$days,
 'scope'=>'internal_only']);
