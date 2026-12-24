<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v19.24 — «Запрет на выключение состояния точки, и в статистике показывать эффективность точки» (owner 17.12,
 * picked 1, 4, 5: the kitchen no longer has the «Pitseeria kodulehel» switch, a journal of closings, «Tõhusus» in Aruanne).
 *
 * Journal of closings. The kitchen tablet reads its pizzeria from peetripizza.ee about once a minute (api/site-status.php →
 * pp1881_siteoff_sample, which calls pp19240_sample with «closed inside the site's own opening hours»). Here we only add WHO:
 *   'omanik'  = Robinsoni OS «Pane kinni 30 min / 1 tund / täna» is running (auth/os-remote-v1970.php),
 *   'ajakava' = our own Lahtiolekuaeg says closed now (auth/schedule-v1898.php),
 *   'ise'     = anything else: the pizzeria closed itself (since 19.24 only possible in Peetri's own panel peetripizza.ee/app).
 * A closing that the OS started and that stays closed > 3 min after the OS wants it open again becomes 'ise' from there.
 * File private_data/closures-v19240-<id>.json {"open":{"a":ms,"by":"ise","last":ms,"own":ms}|null,"list":[[a,b,"ise"],…]}
 * 70 days kept. Same gap rule as v18.81: no tablet reading the site for > 10 min ends an open closing at the last time seen.
 * Delivery (owner 17.12 «да», they also switch delivery off): "d":{"open":ms|null,"last":ms,"seen":ms,"list":[[a,b],…]} — delivery_available
 * false inside opening hours, only where delivery was on at least once in the last 14 days (a pizzeria without own delivery is never «off»).
 * Ava ise 15 min pärast (switch 'reopen', OFF by default): pp19240_reopen() from the tablet's minute tick (api/schedule-v1898.php) opens the
 * pizzeria again with PUT /api/pizzeria {"is_temporarily_closed":false} when a closing by 'ise' is 15 min old. At most one try per 5 min.
 * No customer data.
 */

const PP19240_KEEP_MS=70*86400000;
const PP19240_GAP_MS=600000;
const PP19240_GRACE_MS=180000;
const PP19240_BY=['ise'=>'Pitseeria ise','omanik'=>'Robinsoni OS','ajakava'=>'Lahtiolekuaeg','kuller'=>'Kuller väljas'];
const PP19240_REOPEN_MS=15*60000;  // owner 17.12: «автооткрытие через 15 минут»
const PP19240_DSEEN_MS=14*86400000; // delivery counts only where the site had delivery on in the last 14 days

function pp19240_file(int $id): string {return dirname(__DIR__).'/private_data/closures-v19240-'.$id.'.json';}
function pp19240_read(int $id): array {
    $f=pp19240_file($id);if(!is_file($f)||@filesize($f)>2000000)return [];
    $j=json_decode((string)@file_get_contents($f),true);return is_array($j)?$j:[];
}

/** Who wants the pizzeria closed right now from our side: 'omanik' | 'ajakava' | null. */
function pp19240_ours(int $id,DateTimeImmutable $now): ?string {
    try {
        if(!function_exists('pp1970_want'))require_once __DIR__.'/os-remote-v1970.php';
        if(pp1970_want(pp1970_get($id),$now->getTimestamp())==='closed')return 'omanik';
        if(!function_exists('pp1898_want'))require_once __DIR__.'/schedule-v1898.php';
        if(pp19320_want($id,$now)==='closed')return 'ajakava'; // v19.32: incl. N min before closing
    } catch (Throwable) {}
    return null;
}

/** One reading: $closed = closed on the site inside its opening hours. Never throws. */
function pp19240_sample(int $id,bool $closed,?int $nowMs=null,?string $ours=null,bool $oursKnown=false): void {
    try {
        if($id<1)return;
        $tz=new DateTimeZone('Europe/Tallinn');
        $nowMs=$nowMs??(int)floor(microtime(true)*1000);
        $nowT=(new DateTimeImmutable('@'.intdiv($nowMs,1000)))->setTimezone($tz);
        $f=pp19240_file($id);$dir=dirname($f);if(!is_dir($dir)&&!@mkdir($dir,0700,true))return;
        $h=@fopen($f,'c+');if(!$h)return;
        if(!flock($h,LOCK_EX)){fclose($h);return;}
        $j=json_decode((string)stream_get_contents($h),true);$j=is_array($j)?$j:[];
        $open=is_array($j['open']??null)?$j['open']:null;$list=is_array($j['list']??null)?$j['list']:[];
        $before=json_encode([$open,$list]);
        // gap: nobody read the site → the closing ends where we last saw it
        if($open&&$nowMs-(int)$open['last']>PP19240_GAP_MS){if((int)$open['last']>(int)$open['a'])$list[]=[(int)$open['a'],(int)$open['last'],(string)$open['by']];$open=null;}
        if(!$closed){
            if($open){if($nowMs>(int)$open['a'])$list[]=[(int)$open['a'],$nowMs,(string)$open['by']];$open=null;}
        }else{
            $o=$oursKnown?$ours:pp19240_ours($id,$nowT);
            if($o!==null)$by=$o;
            elseif($open&&$open['by']!=='ise'&&$nowMs-(int)($open['own']??0)<PP19240_GRACE_MS)$by=(string)$open['by']; // the tablet needs a minute to reopen
            else $by='ise';
            if($open&&$open['by']!==$by){if($nowMs>(int)$open['a'])$list[]=[(int)$open['a'],$nowMs,(string)$open['by']];$open=null;}
            if(!$open)$open=['a'=>$nowMs,'by'=>$by,'last'=>$nowMs,'own'=>0];
            $open['last']=$nowMs;if($o!==null)$open['own']=$nowMs;
        }
        $cut=$nowMs-PP19240_KEEP_MS;
        $list=array_values(array_filter($list,static fn($r)=>is_array($r)&&count($r)>=3&&(int)$r[1]>=$cut));
        if(count($list)>5000)$list=array_slice($list,-5000);
        $j['open']=$open;$j['list']=$list;$j['at']=$nowMs; // keeps 'd' (delivery)
        if(json_encode([$open,$list])!==$before||$open){rewind($h);ftruncate($h,0);fwrite($h,(string)json_encode($j));fflush($h);}
        flock($h,LOCK_UN);fclose($h);@chmod($f,0600);
    } catch (Throwable) {}
}

/** Closings that touch [fromMs,toMs), cut to it: [[a,b,by],…] oldest first. The open one runs to now (or to the last reading). */
function pp19240_spans(int $id,int $fromMs,int $toMs,?int $nowMs=null): array {
    $j=pp19240_read($id);$nowMs=$nowMs??(int)floor(microtime(true)*1000);
    $list=is_array($j['list']??null)?$j['list']:[];
    $o=is_array($j['open']??null)?$j['open']:null;
    if($o)$list[]=[(int)$o['a'],$nowMs-(int)$o['last']<=PP19240_GAP_MS?$nowMs:(int)$o['last'],(string)$o['by'],true];
    $out=[];
    foreach($list as $r){if(!is_array($r)||count($r)<3)continue;
        $a=max((int)$r[0],$fromMs);$b=min((int)$r[1],$toMs);if($b-$a<60000)continue; // shorter than a minute = noise
        $out[]=[$a,$b,isset(PP19240_BY[(string)$r[2]])?(string)$r[2]:'ise',!empty($r[3])];}
    usort($out,static fn($x,$y)=>$x[0]<=>$y[0]);
    return $out;
}

/** Minutes the site's own opening hours were open in [from,to) (Y-m-d), today only up to now. */
function pp19240_hours_min(array $hours,string $from,string $to,DateTimeImmutable $now,?int &$days=null): float {
    $days=0;if(!$hours)return 0.0;
    $tz=new DateTimeZone('Europe/Tallinn');$sum=0.0;$nowTs=$now->getTimestamp();
    for($d=new DateTimeImmutable($from.' 00:00',$tz);$d->format('Y-m-d')<$to&&$d->getTimestamp()<$nowTs;$d=$d->modify('+1 day')){
        $dow=(int)$d->format('N');
        foreach($hours as $row){
            if(!is_array($row)||!in_array($dow,array_map('intval',(array)($row['days']??[])),true))continue;
            if(($row['mode']??'')!=='range')break;
            $f=(int)($row['fromHour']??0);$t=(int)($row['toHour']??0);if($t<=$f)$t+=24;
            $a=$d->getTimestamp()+$f*3600;$b=min($d->getTimestamp()+$t*3600,$nowTs);
            if($b>$a){$sum+=($b-$a)/60;$days++;} // v19.36: open days, for «h päevas»
            break;
        }
    }
    return $sum;
}

/**
 * «Tõhusus» of one pizzeria in [from,to): ['open'=>scheduled minutes, 'ise'=>minutes it closed itself, 'n_ise'=>times,
 * 'own'=>minutes closed by OS / Lahtiolekuaeg, 'work'=>open−own (minutes it should have been open), 'pct'=>ise/work %,
 * 'n'=>orders, 'm'=>cents, 'nh'=>orders per working hour, 'mh'=>cents per working hour, 'seen'=>bool (a tablet read the site)].
 */
function pp19240_point(int $id,array $hours,array $sum,string $from,string $to,DateTimeImmutable $now): array {
    $tz=new DateTimeZone('Europe/Tallinn');
    $fromMs=(new DateTimeImmutable($from.' 00:00',$tz))->getTimestamp()*1000;$toMs=(new DateTimeImmutable($to.' 00:00',$tz))->getTimestamp()*1000;
    $nowMs=$now->getTimestamp()*1000;
    $sp=pp19240_spans($id,$fromMs,min($toMs,$nowMs),$nowMs);
    $ise=0.0;$own=0.0;$nIse=0;
    foreach($sp as [$a,$b,$by]){$m=($b-$a)/60000;if($by==='ise'){$ise+=$m;$nIse++;}else $own+=$m;}
    $kul=0.0;foreach(pp19240_dspans($id,$fromMs,min($toMs,$nowMs),$nowMs) as [$a,$b])$kul+=($b-$a)/60000;
    $open=pp19240_hours_min($hours,$from,$to,$now,$oDays);
    $work=max(0.0,$open-$own);
    $n=(int)($sum['n']??0);$mc=(int)($sum['m']??0);
    $j=pp19240_read($id);
    return ['open'=>$open,'ise'=>$ise,'n_ise'=>$nIse,'own'=>$own,'work'=>$work,'pct'=>$work>0?min(100.0,$ise*100/$work):null,
        'days'=>$oDays,'hpd'=>$oDays>0?$work/60/$oDays:null,'kuller'=>$kul,'n'=>$n,'m'=>$mc,'nh'=>$work>=60?$n/($work/60):null,'mh'=>$work>=60?$mc/($work/60):null,'seen'=>$j!==[]];
}

/** Latest closings of these pizzerias in [from,to), newest first: [['id'=>,'a'=>ms,'b'=>ms,'by'=>,'now'=>bool],…]. */
function pp19240_latest(array $ids,string $from,string $to,DateTimeImmutable $now,int $limit=15): array {
    $tz=new DateTimeZone('Europe/Tallinn');
    $fromMs=(new DateTimeImmutable($from.' 00:00',$tz))->getTimestamp()*1000;$toMs=(new DateTimeImmutable($to.' 00:00',$tz))->getTimestamp()*1000;
    $nowMs=$now->getTimestamp()*1000;$o=[];
    foreach($ids as $id)foreach([...pp19240_spans((int)$id,$fromMs,min($toMs,$nowMs),$nowMs),...pp19240_dspans((int)$id,$fromMs,min($toMs,$nowMs),$nowMs)] as [$a,$b,$by,$isNow])$o[]=['id'=>(int)$id,'a'=>$a,'b'=>$b,'by'=>$by,'now'=>$isNow&&$b>=$nowMs-PP19240_GAP_MS];
    usort($o,static fn($x,$y)=>$y['a']<=>$x['a']);
    return array_slice($o,0,$limit);
}

function pp19240_min(float $m): string {$m=(int)round($m);if($m<60)return $m.' min';return intdiv($m,60).' h'.($m%60?' '.($m%60).' min':'');}

/** One reading of delivery_available ($on) while the site's opening hours are open ($inHours). Never throws. */
function pp19240_dsample(int $id,bool $on,bool $inHours,?int $nowMs=null): void {
    try {
        if($id<1)return;$nowMs=$nowMs??(int)floor(microtime(true)*1000);
        $f=pp19240_file($id);$dir=dirname($f);if(!is_dir($dir)&&!@mkdir($dir,0700,true))return;
        $h=@fopen($f,'c+');if(!$h)return;
        if(!flock($h,LOCK_EX)){fclose($h);return;}
        $j=json_decode((string)stream_get_contents($h),true);$j=is_array($j)?$j:[];
        $d=is_array($j['d']??null)?$j['d']:[];$open=isset($d['open'])?(int)$d['open']:0;$last=(int)($d['last']??0);$list=is_array($d['list']??null)?$d['list']:[];
        if($open&&$nowMs-$last>PP19240_GAP_MS){if($last>$open)$list[]=[$open,$last];$open=0;}
        if($on)$d['seen']=$nowMs;
        $off=!$on&&$inHours&&$nowMs-(int)($d['seen']??0)<=PP19240_DSEEN_MS;
        if(!$off&&$open){if($nowMs>$open)$list[]=[$open,$nowMs];$open=0;}
        if($off&&!$open)$open=$nowMs;
        $cut=$nowMs-PP19240_KEEP_MS;$list=array_values(array_filter($list,static fn($r)=>is_array($r)&&count($r)>=2&&(int)$r[1]>=$cut));
        if(count($list)>5000)$list=array_slice($list,-5000);
        $d['open']=$open?:null;$d['last']=$nowMs;$d['list']=$list;$j['d']=$d;
        rewind($h);ftruncate($h,0);fwrite($h,(string)json_encode($j));fflush($h);
        flock($h,LOCK_UN);fclose($h);@chmod($f,0600);
    } catch (Throwable) {}
}

/** Delivery-off spans cut to [fromMs,toMs): [[a,b,'kuller',isNow],…]. */
function pp19240_dspans(int $id,int $fromMs,int $toMs,?int $nowMs=null): array {
    $j=pp19240_read($id);$d=is_array($j['d']??null)?$j['d']:[];$nowMs=$nowMs??(int)floor(microtime(true)*1000);
    $list=is_array($d['list']??null)?$d['list']:[];
    if(!empty($d['open'])){$last=(int)($d['last']??0);$list[]=[(int)$d['open'],$nowMs-$last<=PP19240_GAP_MS?$nowMs:$last,true];}
    $o=[];foreach($list as $r){if(!is_array($r)||count($r)<2)continue;$a=max((int)$r[0],$fromMs);$b=min((int)$r[1],$toMs);if($b-$a<60000)continue;$o[]=[$a,$b,'kuller',!empty($r[2])];}
    return $o;
}

/**
 * «Ava ise 15 min pärast»: the tablet's minute tick. Opens the pizzeria on the site when it has been closed by itself ('ise')
 * for 15 minutes inside opening hours. Only with the 'reopen' switch ON. Returns what it did (for the tick's answer).
 */
function pp19240_reopen(int $id,string $token,?int $nowMs=null): string {
    try {
        if(!function_exists('pp1843_switches'))require_once __DIR__.'/official-v1843.php';
        if($id<1||!pp1843_switches($id)['reopen'])return 'off';
        $nowMs=$nowMs??(int)floor(microtime(true)*1000);
        $o=pp19240_read($id)['open']??null;
        if(!is_array($o)||($o['by']??'')!=='ise')return 'none';
        if($nowMs-(int)$o['a']<PP19240_REOPEN_MS)return 'wait';
        if($nowMs-(int)$o['last']>PP19240_GRACE_MS)return 'stale'; // nobody read the site lately: do not act on old news
        $dir=dirname(pp19240_file($id));$sf=$dir.'/reopen-v19240-'.$id.'.json';
        $h=@fopen($sf,'c+');if(!$h)return 'storage';
        if(!flock($h,LOCK_EX|LOCK_NB)){fclose($h);return 'busy';}
        $st=json_decode((string)stream_get_contents($h),true);$st=is_array($st)?$st:[];
        $done=static function(array $s)use($h,$sf):void{rewind($h);ftruncate($h,0);fwrite($h,(string)json_encode($s));fflush($h);flock($h,LOCK_UN);fclose($h);@chmod($sf,0600);};
        if($nowMs-(int)($st['try']??0)<300000){$done($st);return 'later';}
        $st['try']=$nowMs;
        if($token===''){$st['res']='kitchen_session_required';$done($st);return 'kitchen_session_required';}
        $call=static function(string $m,?array $body)use($token,$id):array{
            if(!function_exists('curl_init'))return [0,null,-1];
            $c=curl_init(pp19900_site_url($id).'/api/pizzeria');$hd=['Accept: application/json','X-Session-Id: '.$token];
            $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchen/19.24'];
            if($m!=='GET'){$opt[CURLOPT_CUSTOMREQUEST]=$m;$hd[]='Content-Type: application/json';$opt[CURLOPT_POSTFIELDS]=json_encode($body);}
            $opt[CURLOPT_HTTPHEADER]=$hd;curl_setopt_array($c,$opt);
            $raw=curl_exec($c);$code=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);$err=curl_errno($c);curl_close($c);
            $j=(!$err&&is_string($raw)&&$raw!==''&&strlen($raw)<3000000)?json_decode($raw,true):null;return [$code,is_array($j)?$j:null,$err];};
        [$code,$p]=$call('GET',null);
        if($code!==200||!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id)){$st['res']=$code===401?'kitchen_session_required':'site_unavailable';$done($st);return $st['res'];}
        if(empty($p['is_temporarily_closed'])){$st['res']='already_open';$done($st);return 'already_open';}
        [$c2,,$e2]=$call('PUT',['is_temporarily_closed'=>false]);
        $ok=!$e2&&$c2>=200&&$c2<300;$res=$ok?'sent':($c2===401?'kitchen_session_required':($e2?'official_action_unavailable':'rejected'));
        $st['res']=$res;if($ok)$st['done']=$nowMs;$done($st);
        // site journal (same file and shape as the other site writes) + Muudatused
        $file=$dir.'/official-dryrun-'.$id.'.jsonl';
        $line=json_encode(['at'=>date('c',intdiv($nowMs,1000)),'action'=>'reopen','number'=>'','wait'=>null,'request'=>'PUT /api/pizzeria {"is_temporarily_closed":false} (Ava ise 15 min)',
            'site_status'=>null,'serving'=>null,'http'=>$c2?:null,'result'=>$res,'proposed'=>null],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(is_string($line)&&($fh=@fopen($file,'c+'))){if(flock($fh,LOCK_EX)){$old=stream_get_contents($fh);$ls=is_string($old)&&$old!==''?explode("\n",trim($old)):[];$ls[]=$line;$ls=array_slice($ls,-300);
            rewind($fh);ftruncate($fh,0);fwrite($fh,implode("\n",$ls)."\n");fflush($fh);flock($fh,LOCK_UN);}fclose($fh);@chmod($file,0600);}
        if($ok){
            foreach(['site-control-'.$id.'.json','site-status-'.$id.'.json','owner-site-v1847.json'] as $n)if(is_file($dir.'/'.$n))@unlink($dir.'/'.$n);
            if(!function_exists('pp19100_log'))require_once __DIR__.'/os-log-v19100.php';
            pp19100_log($id,'reopen');
        }
        return $res;
    } catch (Throwable) {return 'error';}
}

