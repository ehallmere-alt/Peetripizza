<?php
declare(strict_types=1);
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
 * Read only towards peetripizza.ee. No customer data.
 */

const PP19240_KEEP_MS=70*86400000;
const PP19240_GAP_MS=600000;
const PP19240_GRACE_MS=180000;
const PP19240_BY=['ise'=>'Pitseeria ise','omanik'=>'Robinsoni OS','ajakava'=>'Lahtiolekuaeg'];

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
        if(pp1898_want(pp1898_point($id),$now)==='closed')return 'ajakava';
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
        $j=['open'=>$open,'list'=>$list,'at'=>$nowMs];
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
function pp19240_hours_min(array $hours,string $from,string $to,DateTimeImmutable $now): float {
    if(!$hours)return 0.0;
    $tz=new DateTimeZone('Europe/Tallinn');$sum=0.0;$nowTs=$now->getTimestamp();
    for($d=new DateTimeImmutable($from.' 00:00',$tz);$d->format('Y-m-d')<$to&&$d->getTimestamp()<$nowTs;$d=$d->modify('+1 day')){
        $dow=(int)$d->format('N');
        foreach($hours as $row){
            if(!is_array($row)||!in_array($dow,array_map('intval',(array)($row['days']??[])),true))continue;
            if(($row['mode']??'')!=='range')break;
            $f=(int)($row['fromHour']??0);$t=(int)($row['toHour']??0);if($t<=$f)$t+=24;
            $a=$d->getTimestamp()+$f*3600;$b=min($d->getTimestamp()+$t*3600,$nowTs);
            if($b>$a)$sum+=($b-$a)/60;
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
    $open=pp19240_hours_min($hours,$from,$to,$now);
    $work=max(0.0,$open-$own);
    $n=(int)($sum['n']??0);$mc=(int)($sum['m']??0);
    $j=pp19240_read($id);
    return ['open'=>$open,'ise'=>$ise,'n_ise'=>$nIse,'own'=>$own,'work'=>$work,'pct'=>$work>0?min(100.0,$ise*100/$work):null,
        'n'=>$n,'m'=>$mc,'nh'=>$work>=60?$n/($work/60):null,'mh'=>$work>=60?$mc/($work/60):null,'seen'=>$j!==[]];
}

/** Latest closings of these pizzerias in [from,to), newest first: [['id'=>,'a'=>ms,'b'=>ms,'by'=>,'now'=>bool],…]. */
function pp19240_latest(array $ids,string $from,string $to,DateTimeImmutable $now,int $limit=15): array {
    $tz=new DateTimeZone('Europe/Tallinn');
    $fromMs=(new DateTimeImmutable($from.' 00:00',$tz))->getTimestamp()*1000;$toMs=(new DateTimeImmutable($to.' 00:00',$tz))->getTimestamp()*1000;
    $nowMs=$now->getTimestamp()*1000;$o=[];
    foreach($ids as $id)foreach(pp19240_spans((int)$id,$fromMs,min($toMs,$nowMs),$nowMs) as [$a,$b,$by,$isNow])$o[]=['id'=>(int)$id,'a'=>$a,'b'=>$b,'by'=>$by,'now'=>$isNow&&$b>=$nowMs-PP19240_GAP_MS];
    usort($o,static fn($x,$y)=>$y['a']<=>$x['a']);
    return array_slice($o,0,$limit);
}

function pp19240_min(float $m): string {$m=(int)round($m);if($m<60)return $m.' min';return intdiv($m,60).' h'.($m%60?' '.($m%60).' min':'');}
