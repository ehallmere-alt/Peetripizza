<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.39 — Robinsoni OS → Pitseeriad on the phone (owner 18.12 «Раздел pitseriad улучшим», «Все»).
 * (2) The pill on each pizzeria tells the truth by the clock: «Lahti kuni 21:30», «Kinni · avab 10:00», «Kinni · homme 11:00».
 * Hours = the site's own opening hours; with the «Pitseeria kodulehel sisse/välja» switch ON also our own Lahtiolekuaeg
 * (auth/schedule-v1898.php) and «Lõpeta tellimine N min enne sulgemist» (auth/stop-v19320.php), because only then do they act.
 * Read only: nothing is written anywhere, no customer data.
 */

/** One weekday: null = unknown, [] = closed all day, ['f'=>min,'t'=>min] (t may be > 1440 = after midnight). */
function pp19390_day(array $siteHours,array $own,bool $useOwn,int $stop,int $dow): ?array {
    $r=null;
    foreach($siteHours as $row){
        if(!is_array($row)||!in_array($dow,array_map('intval',(array)($row['days']??[])),true))continue;
        if(($row['mode']??'')==='range'){$f=(int)($row['fromHour']??0)*60;$t=(int)($row['toHour']??0)*60;if($t<=$f)$t+=1440;$r=['f'=>$f,'t'=>$t];}
        else $r=[];
        break;
    }
    if($r===null)return null;
    if($r&&$useOwn){
        $o=$own[$dow]??null;
        if(is_array($o)&&!empty($o['k']))return [];
        if(is_array($o)&&isset($o['f'],$o['t'])){$of=pp1898_hm((string)$o['f']);$ot=pp1898_hm((string)$o['t']);
            if($of!==null&&$ot!==null){$r['f']=max($r['f'],$of);$r['t']=min($r['t'],$ot);}}
        if($stop>0)$r['t']-=$stop;
        if($r['t']<=$r['f'])return [];
    }
    return $r;
}

/** Open or closed by the clock now: ['open'=>bool,'at'=>'HH:MM','day'=>''|'homme'|'R'] or null when the hours are unknown. */
function pp19390_now(array $siteHours,array $own,bool $useOwn,int $stop,DateTimeImmutable $now): ?array {
    if(!$siteHours)return null;
    $hm=static fn(int $m):string=>sprintf('%02d:%02d',intdiv($m%1440,60),$m%60);
    $m=(int)$now->format('G')*60+(int)$now->format('i');$dow=(int)$now->format('N');
    $y=pp19390_day($siteHours,$own,$useOwn,$stop,$dow===1?7:$dow-1);
    if($y&&$y['t']>1440&&$m+1440>=$y['f']&&$m+1440<$y['t'])return ['open'=>true,'at'=>$hm($y['t']),'day'=>''];
    $d=pp19390_day($siteHours,$own,$useOwn,$stop,$dow);
    if($d===null)return null;
    if($d&&$m>=$d['f']&&$m<$d['t'])return ['open'=>true,'at'=>$hm($d['t']),'day'=>''];
    if($d&&$m<$d['f'])return ['open'=>false,'at'=>$hm($d['f']),'day'=>''];
    for($i=1;$i<=7;$i++){
        $nd=($dow-1+$i)%7+1;$x=pp19390_day($siteHours,$own,$useOwn,$stop,$nd);
        if($x)return ['open'=>false,'at'=>$hm($x['f']),'day'=>$i===1?'homme':(PP1861_WD[$nd]??'')];
    }
    return ['open'=>false,'at'=>'','day'=>''];
}

/** The pill text for the clock state. */
function pp19390_text(array $s): string {
    if($s['open'])return 'Lahti kuni '.$s['at'];
    if($s['at']==='')return 'Kinni';
    return 'Kinni · '.($s['day']===''?'avab ':$s['day'].' ').$s['at'];
}
