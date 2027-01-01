<?php
declare(strict_types=1);
/**
 * v19.83 Robinsoni OS, Täna (owner 23.12, iPhone photo of the green block on «Kuu»: «Этот график тоже сделай
 * информативнее и выровняй все»). The money-by-day chart of the hero: euro amounts on the left with even steps,
 * a dashed average line, the value on the best day and on today, the last date always written, today's bar marked
 * as unfinished; a separate phone copy so the numbers stay readable. Plus: ▲▼ % only when the period before had
 * enough data to compare (before the pizzerias were connected it gave «▲ 856%»).
 * Reads only our own analytics files. Nothing goes to peetripizza.ee. No customer data.
 */

/**
 * Is the period before comparable? Counts «pizzeria-days with orders» in both periods; when the one before has less
 * than 60 % of now (pizzerias not connected yet, a new point, a gap in data) a percent would only mislead.
 * $cur/$prev = [[id => list of [day => ['n'=>..]]]] built by the caller from pp1861_sum()['days'].
 */
function pp19830_comparable(int $curPD,int $prevPD): bool {
    return $curPD>0&&$prevPD>0&&$prevPD>=0.6*$curPD;
}
/** Days with orders in a pp1861_sum() result. */
function pp19830_active_days(array $S): int {
    $c=0;foreach((array)($S['days']??[]) as $x)if((int)($x['n']??0)>0)$c++;return $c;
}

/** v20.26 (1): average of the days (weeks) with sales. The unfinished one ($today) counts only while it is the only one. */
function pp202600_avg(array $tot,string $today): float {
    $a=array_filter($tot,static fn($v)=>$v>0);if(count($a)>1)unset($a[$today]);
    return $a?array_sum($a)/count($a):0.0;
}

/** Short money for the narrow axis: 2500 → «2,5k», 800 → «800». Euros, not cents. */
function pp19830_k(float $eur): string {
    if($eur>=1000){$k=$eur/1000;return (abs($k-round($k))<0.05?(string)(int)round($k):number_format($k,1,',','')).'k';}
    return (string)(int)round($eur);
}

/**
 * Stacked columns of money per day (or week). Same series keys/classes as pp1861_days_svg (bar p0…/bp/bq), so the
 * brand colours stay. $cal (v19.87, Aruanne): Saturdays and Sundays lighter behind the columns, dates on Mondays, amounts
 * written above the average line instead of under it. $today = the key of the unfinished day/week (drawn lighter), '' for none.
 */
function pp19830_days_svg(array $daysList,array $series,array $names,array $notes,string $today,bool $week,bool $narrow,bool $cal=false,array $gap=[]): string { // $gap: days nobody has read (v21.0.59)
    $n=count($daysList);if(!$n)return '';
    $tz=new DateTimeZone('Europe/Tallinn');
    $tot=[];foreach($daysList as $d){$s=0;foreach($series as $v)$s+=(int)($v[$d]??0);$tot[$d]=$s;}
    $act=array_filter($tot,static fn($v)=>$v>0);$avg=pp202600_avg($tot,$today); // v20.26 (1)
    [$step,$max]=pp19800_axis(max(1.0,max($tot)/100));
    $W=$narrow?380:900;$H=$narrow?240:300;$l=$narrow?38:($max>=10000?84:66);$r=$narrow?6:10;$t=28;$b=30;$pw=$W-$l-$r;$ph=$H-$t-$b;
    $slot=$pw/$n; /* v21.0.51: «20 000 €» needs a wider edge, its first figure was cut off */ $bw=min($narrow?30:56,max(3,$slot*.64));
    $y=static fn(float $cents)=>$t+$ph-($cents/100)*$ph/$max;$f=static fn(float $v)=>round($v,1);
    $o='<svg class="cols c830 '.($narrow?'n830':'w830').'" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Käive '.($week?'nädalate':'päevade').' kaupa">';
    for($v=0;$v<=$max+1e-9;$v+=$step){$yy=$f($t+$ph-$v*$ph/$max);
        $o.='<line class="grid" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$yy.'" y2="'.$yy.'"/><text class="tick" x="'.($l-6).'" y="'.($yy+4).'" text-anchor="end">'.pp1861_e($narrow?pp19830_k($v):number_format($v,0,',',' ').' €').'</text>';}
    // which dates get a label: always the last one, then every $ds-th going back
    $ds=$n<=8?1:max(1,(int)ceil($n/($narrow?5:8)));
    $best=$act?array_search(max($act),$tot,true):null;$last=$daysList[$n-1];
    $bi=$best===null?-99:(int)array_search($best,$daysList,true);if($n-1-$bi<=($narrow?3:2))$last=$best; // the two numbers would overlap: only the best one
    $wdOf=static fn(string $d):int=>(int)(new DateTimeImmutable($d.' 12:00',$tz))->format('N');
    $ya=$avg>0?$y($avg):-99.0; // v20.99.8: a value the dashed average line would cross stands above the line
    $mon=[];$txt='';$hits='';$days=$cal&&!$week;
    if($days)foreach($daysList as $i=>$d){$wd=$wdOf($d);
        if($wd>=6)$o.='<rect class="we870" x="'.$f($l+$slot*$i).'" y="'.$t.'" width="'.$f($slot).'" height="'.$ph.'"/>';
        if($wd===1)$mon[]=$i;}
    // every Monday, or every 2nd/3rd one when they would not fit; short periods keep a date under every column
    if($days&&$n>8&&count($mon)>1){$ms=(int)ceil(count($mon)/($narrow?5:10));$mon=array_values(array_filter($mon,static fn($k)=>$k%$ms===0,ARRAY_FILTER_USE_KEY));}else $mon=[];
    foreach($daysList as $i=>$d){
        $cx=$l+$slot*$i+$slot/2;$x0=$f($cx-$bw/2);$acc=0;$keys=array_keys($series);$top=null;
        foreach($keys as $k)if((int)($series[$k][$d]??0)>0)$top=$k;
        foreach($keys as $k){$v=(int)($series[$k][$d]??0);if($v<=0)continue;
            $y1=$y($acc+$v);$y0=$y($acc);$h=max(1.0,$y0-$y1-($acc>0?1.5:0));
            $o.='<rect class="bar '.$k.($d===$today?' now830':'').'" x="'.$x0.'" y="'.$f($y1).'" width="'.$f($bw).'" height="'.$f($h).'"'.($k===$top?' rx="'.($narrow?2:4).'"':'').'/>';
            $acc+=$v;}
        $dt=new DateTimeImmutable($d.' 12:00',$tz);
        if($mon){if(in_array($i,$mon,true)){$half=$narrow?22:30;$an=$cx+$half>$W?'end':'middle';
            $o.='<text class="tick" x="'.$f($an==='end'?$W-1:$cx).'" y="'.($H-8).'" text-anchor="'.$an.'">E '.$dt->format('j.n').'</text>';}}
        elseif(!$week&&$narrow&&$n<=8)$o.='<text class="tick" x="'.$f($cx).'" y="'.($H-8).'" text-anchor="middle">'.PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j').'</text>';
        elseif(($n-1-$i)%$ds===0)$o.='<text class="tick" x="'.$f($cx).'" y="'.($H-8).'" text-anchor="'.($i===$n-1&&$n>8?'end':($i===0&&$n>8?'start':'middle')).'">'.($n<=8&&!$week?PP1861_WD[(int)$dt->format('N')].' ':'').$dt->format('j.n').'</text>';
        // value on top: every column when there are few, else the best one and the last one
        $show=$tot[$d]>0&&($n<=($narrow?7:10)||$d===$best||$d===$last);
        $ly=$y($tot[$d])-6;if($ya>$ly-($narrow?13:16)&&$ya<$ly+5)$ly=$ya-6;
        if($show)$txt.='<text class="lbl'.($d===$best?' best830':'').'" x="'.$f($i===$n-1&&$n>8?$cx+$bw/2:$cx).'" y="'.$f($ly).'" text-anchor="'.($i===$n-1&&$n>8?'end':'middle').'">'.pp1861_e($narrow?pp19830_k($tot[$d]/100):pp1861_eur($tot[$d],true)).'</text>';
        if($tot[$d]<=0&&isset($gap[$d]))$txt.='<text class="lbl" x="'.$f($cx).'" y="'.$f($t+$ph-6).'" text-anchor="middle">–</text>';
        $tip=($week?'Nädal alates ':PP1861_WD_LONG[(int)$dt->format('N')].' ').$dt->format('j.n').': '.($tot[$d]<=0&&isset($gap[$d])?'lugemata':pp1861_eur($tot[$d])).($d===$today?' (pooleli)':'');
        if(isset($notes[$d])&&$notes[$d]!==''){$o.='<path class="note81" d="M'.$f($cx-5).' '.($t-16).' h10 l-5 7 z"/>';$tip.=' · „'.$notes[$d].'”';}
        if(count($series)>1)foreach($series as $k=>$v)$tip.=', '.($names[$k]??$k).' '.pp1861_eur((int)($v[$d]??0));
        $hit='<rect class="hit" x="'.$f($l+$slot*$i).'" y="'.$t.'" width="'.$f($slot).'" height="'.$ph.'" data-tip="'.pp1861_e($tip).'"/>';
        if($cal)$hits.=$hit;else $o.=$hit;
    }
    // average as a dashed line only; its amount is the «Keskm.» tile under the chart (same dashed mark there)
    if($avg>0){$ya=$f($ya);$o.='<line class="avg830" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$ya.'" y2="'.$ya.'"/>';}
    return $o.$txt.$hits.'</svg>';
}
