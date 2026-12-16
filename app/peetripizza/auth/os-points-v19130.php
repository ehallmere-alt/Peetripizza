<?php
declare(strict_types=1);
/**
 * v19.13 Robinsoni OS → Täna, pizzeria rows (owner 16.12 «красиво … маленькие графики у каждой точки»):
 *  - pp19130_bars(): money of the last 7 days as 7 small bars, today in the brand colour, the rest light.
 * Reads only the analytics days already loaded for the row; writes nothing. Plain SVG attributes (page CSP: no style="").
 */
function pp19130_bars(array $days,DateTimeImmutable $today,string $brand): string {
    $v=[];$max=0;
    for($i=6;$i>=0;$i--){$k=$today->modify('-'.$i.' days')->format('Y-m-d');$m=is_array($days[$k]??null)?max(0,(int)($days[$k]['m']??0)):0;$v[]=$m;$max=max($max,$m);}
    if($max<=0)return '<i class="sp02"></i>'; // nothing in 7 days: empty cell keeps the row in line
    $W=70;$H=30;$bw=7;$gap=($W-7*$bw)/6;$o='';
    foreach($v as $i=>$m){
        $h=$m>0?max(2.0,round($m*($H-1)/$max,1)):1.0;$x=round($i*($bw+$gap),1);
        $o.='<rect'.($i===6?' class="t"':'').' x="'.$x.'" y="'.round($H-$h,1).'" width="'.$bw.'" height="'.$h.'" rx="1.5"/>';
    }
    return '<svg class="bars13 '.($brand==='pappa'?'pappa':'peetri').'" viewBox="0 0 '.$W.' '.$H.'" aria-hidden="true">'.$o.'</svg>';
}
