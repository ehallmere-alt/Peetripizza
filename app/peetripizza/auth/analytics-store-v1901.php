<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.1 — the analytics store of api/kitchen-analytics.php as one function, so that the kitchen tablet
 * (POST sync) and Robinsoni OS's own site reader (auth/os-feed-v1901.php) write exactly the same files the same way:
 * private_data/analytics-<id>.json (order id, number, times, sum, service, pizzas, product counts — no customer data)
 * and private_data/analytics-days-<id>.json (daily totals, kept forever). The code is moved here unchanged from
 * kitchen-analytics.php (v17.14 … v18.81); only the error replies became exceptions.
 * Same order id from the tablet and from the server = one order, never counted twice.
 *
 * @param ?array $sync orders [{id,number,created,deadline,m,s,p,z}] (max 200) or null (just merge kitchen status events)
 * @return array{orders:array,days:array}
 * @throws RuntimeException storage_unavailable | storage_write_failed
 */
function pp1901_analytics_apply(int $id,?array $sync): array {
 $dir=dirname(__DIR__).'/private_data';
 if(!is_dir($dir)&&!@mkdir($dir,0700,true))throw new RuntimeException('storage_unavailable');
 $file=$dir.'/analytics-'.$id.'.json';
 $lock=@fopen($dir.'/analytics-'.$id.'.lock','c');
 if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('storage_unavailable');
 // v21.0.41: a damaged or too big file is not an empty one (over 3 MB it was read as empty and 35 days were written over)
 require_once __DIR__.'/hoia-v214100.php';
 $orders=pp214100_json($dir,'analytics',$id,'orders');
 $changed=false;
 $nowMs=(int)round(microtime(true)*1000);
 $valid=static fn($v)=>is_int($v)&&$v>1600000000000&&$v<$nowMs+86400000*2;
 if($sync!==null){
  foreach($sync as $o){
   if(!is_array($o))continue;
   $oid=$o['id']??'';
   if(!is_string($oid)||!preg_match('/^live-[a-f0-9]{24}$/D',$oid))continue;
   $num=$o['number']??'';$num=is_string($num)&&preg_match('/^[A-Za-z0-9-]{1,20}$/D',$num)?$num:'';
   $r=is_array($orders[$oid]??null)?$orders[$oid]:[];
   $before=$r;
   if($num!=='')$r['n']=$num;
   if($valid($o['created']??null))$r['c']=$o['created'];
   if($valid($o['deadline']??null))$r['d']=$o['deadline'];
   if(is_int($o['m']??null)&&$o['m']>=0&&$o['m']<10000000)$r['m']=$o['m'];
   if(in_array($o['s']??null,['k','d','h'],true))$r['s']=$o['s'];
   if(is_int($o['p']??null)&&$o['p']>=0&&$o['p']<500)$r['p']=$o['p'];
   // v19.32: added (+) and removed (−) toppings per order, for «Lisandid» in Robinsoni OS. Only names and counts.
   if(is_array($o['x']??null)){$x=[];foreach(array_slice($o['x'],0,12,true) as $nm=>$q){$nm=is_string($nm)?trim(preg_replace('/[\x00-\x1f<>]+/u','',$nm)):'';if(preg_match('/^[+−] \S/u',$nm)&&is_int($q)&&$q>0&&$q<500)$x[mb_substr($nm,0,40)]=$q;}if($x)$r['x']=$x;}
   if(is_array($o['z']??null)){$z=[];foreach(array_slice($o['z'],0,30,true) as $nm=>$q){$nm=is_string($nm)?trim(preg_replace('/[\x00-\x1f<>]+/u','',$nm)):'';if($nm!==''&&is_int($q)&&$q>0&&$q<500)$z[mb_substr($nm,0,60)]=$q;}if($z)$r['z']=$z;}
   // v20.30: pizzas by size («SÕ|Margherita»), for «Tooraine kulu» in Robinsoni OS. Only size, name and count.
   if(is_array($o['y']??null)){$y=[];foreach(array_slice($o['y'],0,30,true) as $nm=>$q){$nm=is_string($nm)?trim(preg_replace('/[\x00-\x1f<>]+/u','',$nm)):'';if(preg_match('/^(?:VÕ|SÕ|VP|SP|Pere Õ|Pere P)\|\S/u',$nm)&&is_int($q)&&$q>0&&$q<500)$y[mb_substr($nm,0,68)]=$q;}if($y)$r['y']=$y;}
   if($r!==$before){$orders[$oid]=$r;$changed=true;}
  }
 }
 // Merge kitchen status events (Võta vastu = new→active, Valmis = →done). Keeps the first accept and the last ready.
 $events=[];
 $sf=$dir.'/internal-status-'.$id.'.json';
 if(is_file($sf)&&@filesize($sf)<1200000){
  $sj=json_decode((string)@file_get_contents($sf),true);
  if(is_array($sj)&&is_array($sj['events']??null))$events=$sj['events'];
 }
 foreach($events as $ev){
  if(!is_array($ev)||!is_string($ev['id']??null)||!preg_match('/^live-[a-f0-9]{24}$/D',$ev['id']))continue;
  $t=strtotime((string)($ev['at']??''));if(!$t)continue;$t*=1000;
  $r=is_array($orders[$ev['id']]??null)?$orders[$ev['id']]:[];$before=$r;
  $to=(string)($ev['to']??'');$from=(string)($ev['from']??'');
  if($to==='active'&&$from==='new'&&(!isset($r['a'])||$t<$r['a']))$r['a']=$t;
  if($to==='done'&&(!isset($r['f'])||$t>$r['f']))$r['f']=$t;
  if($to==='active'&&$from==='done'&&isset($r['f'])&&$t>=$r['f'])unset($r['f']); // Valmis was undone
  if($r!==$before){$orders[$ev['id']]=$r;$changed=true;}
 }
 if($changed){
  $cut=$nowMs-35*86400000;
  $orders=array_filter($orders,static fn($r)=>is_array($r)&&max((int)($r['c']??0),(int)($r['a']??0),(int)($r['f']??0),(int)($r['d']??0))>=$cut);
  if(count($orders)>6000){uasort($orders,static fn($a,$b)=>max($a['c']??0,$a['a']??0)<=>max($b['c']??0,$b['a']??0));$orders=array_slice($orders,-6000,null,true);}
  $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
  $data=json_encode(['orders'=>$orders],JSON_UNESCAPED_UNICODE);
  if(!is_string($data)||file_put_contents($tmp,$data,LOCK_EX)===false||!rename($tmp,$file)){@unlink($tmp);error_log('[Peetri analytics v17.14] save_failure');throw new RuntimeException('storage_write_failed');}
  @chmod($file,0600);
 }
 // v17.19: daily totals (Tallinn days) kept forever; days still covered by the order list are recomputed every time.
 $tz=new DateTimeZone('Europe/Tallinn');
 $dayOf=static fn(int $ms)=>(new DateTimeImmutable('@'.intdiv($ms,1000)))->setTimezone($tz)->format('Y-m-d');
 $fresh=[];
 // v18.81: orders cancelled on the site or refused by the kitchen are not sales (they were synced while still new).
 $pp1881_x=[];try{require_once dirname(__DIR__).'/auth/owner-v1881.php';$pp1881_x=pp1881_cancelled_ids($id);}catch(Throwable $e){$pp1881_x=[];}
 $pp209950=false;try{require_once __DIR__.'/os-karbid-v209950.php';$pp209950=true;}catch(Throwable $e){} // the kitchen goes on without it
 foreach($orders as $pp1881_oid=>$r){
  if(!is_array($r)||isset($pp1881_x[$pp1881_oid]))continue;$start=(int)($r['c']??$r['a']??0);if($start<=0)continue;
  $d=$dayOf($start);$x=$fresh[$d]??['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'late'=>0,'dl'=>0,'ps'=>0,'pn'=>0,'ts'=>0,'tn'=>0,'h'=>array_fill(0,24,0),'hm'=>array_fill(0,24,0),'s'=>['k'=>0,'d'=>0,'h'=>0],'z'=>[]];
  $hr=(int)(new DateTimeImmutable('@'.intdiv($start,1000)))->setTimezone($tz)->format('G');
  $x['n']++;$x['h'][$hr]++;
  if(isset($r['m'])){$x['m']+=(int)$r['m'];$x['mn']++;$x['hm'][$hr]+=(int)$r['m'];} // v19.80: money per hour (cents) for the € switch of the pizzeria chart
  $x['p']+=(int)($r['p']??0);
  if(isset($r['s']))$x['s'][$r['s']]++;
  foreach((array)($r['z']??[]) as $nm=>$q)$x['z'][$nm]=($x['z'][$nm]??0)+(int)$q;
  foreach((array)($r['x']??[]) as $nm=>$q){$x['x'][$nm]=($x['x'][$nm]??0)+(int)$q;} // v19.32
  foreach((array)($r['y']??[]) as $nm=>$q){$x['y'][$nm]=($x['y'][$nm]??0)+(int)$q;} // v20.30
  if($pp209950&&($bx=pp209950_order($r)))foreach($bx as $k=>$q)$x['b'][$k]=($x['b'][$k]??0)+$q; // v21.0.4: pizza boxes
  if(isset($r['a'],$r['f'])&&$r['f']>=$r['a']&&$r['f']-$r['a']<4*3600000){$x['ps']+=($r['f']-$r['a'])/60000;$x['pn']++;}
  if(isset($r['c'],$r['f'])&&$r['f']>$r['c']&&$r['f']-$r['c']<4*3600000){$x['ts']+=($r['f']-$r['c'])/60000;$x['tn']++;}
  if(isset($r['d'],$r['f'])){$x['dl']++;if($r['f']>$r['d']+60000)$x['late']++;}
  $fresh[$d]=$x;
 }
 foreach($fresh as $d=>$x){arsort($x['z']);$x['z']=array_slice($x['z'],0,40,true);if(!empty($x['x'])){arsort($x['x']);$x['x']=array_slice($x['x'],0,40,true);}if(!empty($x['y'])){arsort($x['y']);$x['y']=array_slice($x['y'],0,160,true);}$x['ps']=round($x['ps'],1);$x['ts']=round($x['ts'],1);$fresh[$d]=$x;}
 $dfile=$dir.'/analytics-days-'.$id.'.json';$dj=pp214200_file($dir,'analytics-days',$id,static fn(array $j):bool=>is_array($j['days']??null));$days=is_array($dj['days']??null)?$dj['days']:[]; // v21.0.41: the whole history of sales is in this file
 // v21.0.58: a day is counted again only while ALL its orders are still in the list. Before, on its 35th day a day lost its orders one
 // by one and was counted again each time, so the «kept forever» history ended up with one or two orders a day.
 $whole=$nowMs-35*86400000;if(count($orders)>=6000)$whole=max($whole,min(array_map(static fn($r)=>(int)($r['c']??$r['a']??PHP_INT_MAX),$orders)));
 $first=(new DateTimeImmutable('@'.intdiv($whole,1000)))->setTimezone($tz)->modify('+1 day')->format('Y-m-d');
 $fix=(int)($dj['fix']??0);if($fix<215800)$days=pp215800_recover($dir,$id,$days,$first);
 $oldest=$orders?min(array_map(static fn($r)=>(int)($r['c']??$r['a']??PHP_INT_MAX),$orders)):PHP_INT_MAX;
 $covered=$oldest<PHP_INT_MAX?$dayOf($oldest):'9999-99-99';
 $merged=$days;foreach($merged as $d=>$_)if($d>=$covered&&$d>=$first&&!isset($fresh[$d]))unset($merged[$d]);
 foreach($fresh as $d=>$x)if($d>=$first||!isset($merged[$d])||(int)($merged[$d]['n']??0)<$x['n'])$merged[$d]=$x;ksort($merged);
 if($merged!==$days||$fix<215800){$tmp=$dfile.'.'.bin2hex(random_bytes(6)).'.tmp';$data=json_encode(['days'=>$merged,'fix'=>215800],JSON_UNESCAPED_UNICODE);
  if(is_string($data)&&file_put_contents($tmp,$data,LOCK_EX)!==false&&rename($tmp,$dfile))@chmod($dfile,0600);else @unlink($tmp);}
 $dayTotals=$merged;
 return ['orders'=>$orders,'days'=>$dayTotals];
}
/** v21.0.58: days the old count had worn down come back from the daily copies of the kitchen (private_data/backups, 14 days). Only days older
 *  than the order list, only when the copy knows more orders of that day. Runs once: the days file is then marked with «fix». */
function pp215800_recover(string $dir,int $id,array $days,string $first): array {
 foreach(glob($dir.'/backups/'.$id.'/20??-??-??*/analytics-days.json')?:[] as $f){
  $j=json_decode((string)@file_get_contents($f),true);if(!is_array($j)||!is_array($j['days']??null))continue;
  foreach($j['days'] as $d=>$x)if(is_string($d)&&preg_match('/^\d{4}-\d\d-\d\d$/D',$d)&&$d<$first&&is_array($x)&&(int)($x['n']??0)>(int)($days[$d]['n']??0))$days[$d]=$x;
 }
 return $days;
}
