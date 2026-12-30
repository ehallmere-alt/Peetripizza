<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Robinsoni OS v19.4.1 (owner 15.12 «не видно кто сколько теста заказал»).
 * Kitchens order dough in the official Peetri panel, so our own dough-<id>.json is mostly empty.
 * Here the OS reads GET https://peetripizza.ee/api/internal-orders/todays-orders (read only, the same request the
 * kitchen dough page already makes in api/dough-site.php) with the pizzeria's remembered login (os-feed v19.1),
 * at most once per 5 minutes per pizzeria on the Tainas tab, twice an hour on the other pages (v20.95). Never writes to peetripizza.ee.
 * Every answer is also kept per day (dough-site-days-<id>.json, 120 days) so periods work.
 */

const PP1941_DOUGH_EVERY=300;

function pp1941_dir(): string {return dirname(__DIR__).'/private_data';}

/** Same parsing as api/dough-site.php: [['time'=>'13:46','items'=>[['product'=>..,'qty'=>..]]]] */
function pp1941_parse(array $j): array {
    if(isset($j['data'])&&is_array($j['data']))$j=$j['data'];
    $orders=[];
    foreach((array_is_list($j)?$j:[]) as $row){
        if(!is_array($row))continue;
        $t=is_string($row['date']??null)&&preg_match('/(\d{1,2}):(\d{2})/',$row['date'],$m)?sprintf('%02d:%s',(int)$m[1],$m[2]):'';
        $items=[];
        foreach((is_array($row['items']??null)?$row['items']:[]) as $it){
            if(!is_array($it))continue;
            $p=$it['product_id']??$it['product']??$it['name']??'';$q=$it['quantity']??$it['qty']??0;
            if(!is_scalar($p)||!is_numeric($q))continue;
            $p=substr(preg_replace('/[^\p{L}\p{N} _.-]/u','',(string)$p)??'',0,40);if($p==='')continue;
            $items[]=['product'=>$p,'qty'=>(int)$q];
        }
        if($items)$orders[]=['time'=>$t,'items'=>$items];
        if(count($orders)>=20)break;
    }
    return $orders;
}

/** Keep today's site orders per day (the site only answers for today). Called by the kitchen endpoint too. */
function pp1941_days_save(int $id,string $day,array $orders): void {
    if($id<1||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))return;
    $f=pp1941_dir().'/dough-site-days-'.$id.'.json';
    $sum=[];$last='';
    foreach($orders as $o){if(!is_array($o))continue;if(($o['time']??'')>$last)$last=(string)$o['time'];
        foreach((array)($o['items']??[]) as $it)if(is_array($it)&&($it['product']??'')!=='')$sum[(string)$it['product']]=($sum[(string)$it['product']]??0)+(int)($it['qty']??0);}
    if(!$sum)return; // v20.92: an empty answer never wipes an order already seen that day (before: it did)
    pp214700_locked($f,static function()use($f,$day,$sum,$orders,$last):void{ // v21.0.48: the tablet and the OS read the site at the same time
    if(!pp214700_aside($f))return;
    $j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$j=is_array($j)?$j:[];
    $j[$day]=['i'=>$sum,'n'=>count($orders),'t'=>$last];
    ksort($j);$j=array_slice($j,-120,null,true);
    $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($j,JSON_UNESCAPED_UNICODE),LOCK_EX)!==false){@chmod($tmp,0600);@rename($tmp,$f);}else @unlink($tmp);
    });
}

/** v20.88: until what time each of the last days was read from the site ([day => 'HH:MM'], kept in dough-site-<id>.json as
 *  'seen'), so the kitchen can tell «nothing was ordered» from «nobody looked». $old: the file before this read. */
function pp208800_seen(mixed $old,string $day,string $hm=''): array {
    $s=is_array($old)&&is_array($old['seen']??null)?$old['seen']:[];
    if($hm!=='')$s[$day]=$hm;
    ksort($s);return array_slice($s,-7,null,true);
}

/** [day => ['i'=>[product=>qty],'n'=>orders,'t'=>'HH:MM']] for $from <= day < $to */
function pp1941_days(int $id,string $from,string $to): array {
    $f=pp1941_dir().'/dough-site-days-'.$id.'.json';
    $j=is_file($f)&&@filesize($f)<2000000?json_decode((string)@file_get_contents($f),true):null;$o=[];
    foreach((is_array($j)?$j:[]) as $d=>$v)if(is_array($v)&&$d>=$from&&$d<$to)$o[(string)$d]=$v;
    return $o;
}
/** Total qty (all products) for a period. */
function pp1941_total(int $id,string $from,string $to): int {
    $n=0;foreach(pp1941_days($id,$from,$to) as $v)foreach((array)($v['i']??[]) as $q)$n+=(int)$q;return $n;
}

/** Read today's dough orders for pizzerias with a remembered login. Never throws, never blocks more than ~8 s. */
function pp1941_dough_poll(array $ids,int $every=PP1941_DOUGH_EVERY): void {
    if(!function_exists('curl_multi_init')||!function_exists('pp1901_read'))return;
    $tz=new DateTimeZone('Europe/Tallinn');$today=(new DateTimeImmutable('now',$tz))->format('Y-m-d');$now=time();$due=[];
    foreach($ids as $id){$id=(int)$id;if($id<1)continue;
        $r=pp1901_read($id);$t=$r['t']??null;if(!is_string($t)||strlen($t)<12||!empty($r['dead']))continue;
        $f=pp1941_dir().'/dough-site-'.$id.'.json';$old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
        if(is_array($old)&&($old['day']??'')===$today&&$now-(int)($old['_at']??0)<$every)continue;
        $due[$id]=$t;
    }
    if(!$due)return;
    $lock=@fopen(pp1901_dir().'/dough.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return;}
    $mh=curl_multi_init();$hs=[];
    foreach(array_slice($due,0,30,true) as $id=>$t){
        $h=curl_init(pp19900_site_url((int)$id).'/api/internal-orders/todays-orders');
        curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,
            CURLOPT_HTTPHEADER=>['Accept: application/json','x-session-id: '.$t],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_MAXREDIRS=>0,CURLOPT_USERAGENT=>'RobinsoniOSReadOnly/1.0']);
        curl_multi_add_handle($mh,$h);$hs[$id]=$h;
    }
    do{$st=curl_multi_exec($mh,$running);if($running)curl_multi_select($mh,1.0);}while($running&&$st===CURLM_OK);
    foreach($hs as $id=>$h){
        $body=curl_multi_getcontent($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);
        curl_multi_remove_handle($mh,$h);curl_close($h);
        $f=pp1941_dir().'/dough-site-'.$id.'.json';
        $j=(!$err&&$code===200&&is_string($body)&&strlen($body)<500000)?json_decode($body,true):null;
        if(!is_array($j)){ // try again in 5 min, keep what we had
            $old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
            $keep=is_array($old)&&($old['day']??'')===$today?$old:['day'=>$today,'orders'=>[],'failed'=>true];$keep['_at']=$now;$keep['seen']=pp208800_seen($old,$today);
            @file_put_contents($f,json_encode($keep,JSON_UNESCAPED_UNICODE),LOCK_EX);@chmod($f,0600);continue;}
        try{$orders=pp1941_parse($j);$old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
            $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
            if(@file_put_contents($tmp,json_encode(['day'=>$today,'orders'=>$orders,'_at'=>$now,'seen'=>pp208800_seen($old,$today,(new DateTimeImmutable('now',$tz))->format('H:i'))],JSON_UNESCAPED_UNICODE))!==false){@chmod($tmp,0600);@rename($tmp,$f);}
            pp1941_days_save((int)$id,$today,$orders);
        }catch(Throwable $e){error_log('[Robinsoni OS dough v19.4.1] '.get_class($e));}
    }
    curl_multi_close($mh);flock($lock,LOCK_UN);fclose($lock);
}
