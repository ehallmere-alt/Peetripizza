<?php
declare(strict_types=1);
/**
 * v18.96 Robinsoni OS (owner 14.12 picked chart «C»): Täna chart = orders growing through the day,
 * last same weekday as a grey line, and a dashed forecast to closing time.
 * Forecast = today so far + the rest of last week's curve, scaled by today / last week so far.
 */

/** Forecast of today's total orders, or null when there is nothing to base it on. */
function pp1896_forecast(array $today,array $before,int $nowHour,float $part=1.0): ?int { // v21.0.30: $part = how much of $nowHour is gone
    $a=0;$b=0;$bAll=0;
    for($h=0;$h<24;$h++){$bAll+=(int)($before[$h]??0);if($h<=$nowHour){$a+=(int)($today[$h]??0);$b+=(int)($before[$h]??0)*($h===$nowHour?$part:1);}}
    if($bAll<=0||$b>=$bAll)return null; // no curve left to follow
    if($a===0&&$b>=5)return null; // v21.0.56: not one order yet: «~182 õhtuks» was only the floor of the formula
    $k=$b>=($part<1?5:0.01)?max(0.3,min(3.0,$a/$b)):1.0;
    return (int)round($a+($bAll-$b)*$k);
}

function pp1896_cum_svg(array $today,array $before,int $nowHour,string $beforeLabel,float $part=1.0,bool $fc=true): string { // v21.0.55: $fc=false on a holiday: the text said «no forecast», the line was drawn
    $from=10;$to=23;
    for($h=0;$h<24;$h++)if(($today[$h]??0)+($before[$h]??0)>0){$from=min($from,$h);$to=max($to,$h+1);}
    $to=min(24,$to);
    $cum=static function(array $a,int $from,int $to):array{$o=[];$s=0;for($h=0;$h<$from;$h++)$s+=(int)($a[$h]??0);$o[$from]=$s;for($h=$from;$h<$to;$h++){$s+=(int)($a[$h]??0);$o[$h+1]=$s;}return $o;};
    $A=$cum($today,$from,$to);$B=$cum($before,$from,$to);
    $endToday=min($to,max($from,$nowHour+1));
    $aNow=(int)($A[$endToday]??0);$bNow=(float)($B[$endToday]??0);
    if($endToday!==$nowHour+1)$part=1.0;$xe=$endToday-1+$part;$bNow-=(int)($before[$nowHour]??0)*(1-$part); // the dot stands at the minute, not at the end of the hour
    $k=$bNow>=($part<1?5:0.01)?max(0.3,min(3.0,$aNow/$bNow)):1.0;
    $F=[];if($fc&&($aNow>0||$bNow<5)&&$endToday<$to&&$B[$to]>$bNow)for($h=$endToday;$h<=$to;$h++)$F[$h]=$aNow+($B[$h]-$bNow)*$k;
    $fEnd=$F?(int)round($F[$to]):null;
    [$step,$max]=pp19800_axis((float)max(4,max($B),$aNow,$fEnd??0)); // v20.0: even steps (was max/4: 63, 125, 188)
    $W=640;$H=220;$l=34;$r=112;$t=14;$b=28;$pw=$W-$l-$r;$ph=$H-$t-$b;
    $x=static fn(float $h)=>$l+($h-$from)*$pw/max(1,$to-$from);$y=static fn(float $v)=>$t+$ph-$v*$ph/$max;
    $o='<svg class="race cum96" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Tellimusi täna kella kaupa'.($F?', prognoos':'').' ja '.pp1861_e($beforeLabel).'">';
    for($v=0;$v<=$max+1e-9;$v+=$step){$yy=round($y($v),1);$o.='<line class="grid" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$yy.'" y2="'.$yy.'"/><text class="tick" x="'.($l-8).'" y="'.($yy+4).'" text-anchor="end">'.(int)round($v).'</text>';}
    for($h=$from;$h<=$to;$h+=2)$o.='<text class="tick" x="'.round($x($h),1).'" y="'.($H-8).'" text-anchor="middle">'.sprintf('%02d',$h%24).'</text>';
    $path=static function(array $C)use($x,$y):string{$p='';foreach($C as $h=>$v)$p.=($p===''?'M':'L').round($x($h),1).' '.round($y($v),1).' ';return trim($p);};
    $o.='<path class="before" d="'.$path($B).'"/>';
    // labels at the right edge, kept apart
    $lab=[];$lab[]=['before-l',$beforeLabel.' '.$B[$to],$y($B[$to])+4];
    $Aup=[];foreach($A as $h=>$v)if($h<$endToday)$Aup[$h]=$v;$tail=' L'.round($x($xe),1).' '.round($y($aNow),1);
    if($endToday>$from){
        $o.='<path class="area" d="'.$path($Aup).$tail.' L'.round($x($xe),1).' '.round($y(0),1).' L'.round($x($from),1).' '.round($y(0),1).' Z"/>';
        $o.='<path class="today" d="'.$path($Aup).$tail.'"/>';
    }
    if($F)$o.='<path class="fc96" d="M'.round($x($xe),1).' '.round($y($aNow),1).' '.str_replace('M','L',$path($F)).'"/>'; // v19.74 (5): «~N õhtuks» is written once, in the chart title (was also at the line end)
    elseif($endToday>=$to)$lab[]=['today-l','Täna '.$aNow,$y($aNow)+4];
    if(count($lab)===2&&abs($lab[0][2]-$lab[1][2])<24){$mid=($lab[0][2]+$lab[1][2])/2;$up=$lab[1][2]<$lab[0][2];$lab[1][2]=$mid+($up?-12:12);$lab[0][2]=$mid+($up?12:-12);}
    foreach($lab as [$c,$tx,$yy])$o.='<text class="lbl '.$c.'" x="'.($W-$r+8).'" y="'.round($yy,1).'">'.pp1861_e($tx).'</text>';
    $cx=round($x($xe),1);$cy=round($y($aNow),1);
    if($nowHour>=0)$o.='<circle class="dot" cx="'.$cx.'" cy="'.$cy.'" r="5"/>';
    // 19.73: no room above the dot (it is at the top of the chart) -> the number goes left of the dot, not over it
    if($endToday<$to&&$aNow>0)$o.= // v19.74 (5): no «0» over the dot before the first order
($cy-12<$t+12)?'<text class="lbl now96" x="'.round($cx-10,1).'" y="'.round($cy+4,1).'" text-anchor="end">'.$aNow.'</text>':'<text class="lbl now96" x="'.$cx.'" y="'.round($cy-12,1).'" text-anchor="middle">'.$aNow.'</text>';
    for($h=$from;$h<$to;$h++){$x0=round($x($h),1);$w=round($pw/max(1,$to-$from),1);
        $tip=sprintf('%02d–%02d',$h%24,($h+1)%24).': täna '.(int)($today[$h]??0).', '.$beforeLabel.' '.(int)($before[$h]??0);
        $o.='<rect class="hit" x="'.$x0.'" y="'.$t.'" width="'.$w.'" height="'.$ph.'" data-tip="'.pp1861_e($tip).'"/>';}
    return $o.'</svg>';
}
