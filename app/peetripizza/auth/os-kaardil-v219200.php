<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.92 (owner 01.01.2027, item 303 «Вся сеть на одном экране») — Suur ekraan → «Kaart» (?v=ekraan&kuva=kaart): Estonia for a TV or a
 * projector, every pizzeria is one dot, a new order lights its dot for a while (assets/os-kaardil-v219200.js compares two refreshes of the page, 20 s).
 * No money, no customer data, so it can be shown to a partner. Outline and towns: auth/os-kaart-v204400.php. Reads only, keeps nothing.
 * The owner sees every pizzeria of both sites; a Juhataja only their own.
 */
/** id => [x, y] around one point, so that pizzerias of the same town do not lie on each other. */
function pp219200_spread(array $ids,float $x,float $y,float $step): array {
    $o=[];$n=count($ids);foreach(array_values($ids) as $k=>$id){$r=$n===1?0.0:$step*sqrt($k+.35);$a=$k*2.39996;$o[$id]=[round($x+$r*cos($a),1),round($y+$r*sin($a),1)];}
    return $o;
}
/** Dots that lie on each other move apart, a little every round. */
function pp219200_apart(array $A,float $min): array {
    $K=array_keys($A);$n=count($K);
    for($g=0;$g<40;$g++){$moved=false;
        for($i=0;$i<$n;$i++)for($j=$i+1;$j<$n;$j++){[$p,$q]=[$A[$K[$i]],$A[$K[$j]]];$dx=$q[0]-$p[0];$dy=$q[1]-$p[1];$l=hypot($dx,$dy);if($l>=$min-.05)continue;
            if($l<.01){$dx=1.0;$dy=0.0;$l=1.0;$m=$min/2;}else $m=($min-$l)/2;
            $A[$K[$i]]=[$p[0]-$dx/$l*$m,$p[1]-$dy/$l*$m];$A[$K[$j]]=[$q[0]+$dx/$l*$m,$q[1]+$dy/$l*$m];$moved=true;}
        if(!$moved)break;}
    return array_map(static fn(array $a):array=>[round($a[0],1),round($a[1],1)],$A);
}
/** $c: ids, pts, nameOf, now, boss */
function pp219200_map(array $c): string {
    $e='pp201000_e';$now=$c['now'];$day=$now->format('Y-m-d');$next=$now->modify('+1 day')->format('Y-m-d');$yst=$now->modify('-1 day')->format('Y-m-d');
    $T=pp1861_empty();$Y=pp1861_empty();$N=[];$R=[];
    foreach($c['ids'] as $id){$t=pp1861_sum($c['pts'][$id]['days'],$day,$next);$T=pp1861_merge($T,$t);$Y=pp1861_merge($Y,pp1861_sum($c['pts'][$id]['days'],$yst,$day));$N[$id]=(int)$t['n'];if($t['p']>0)$R[$id]=(int)$t['p'];}
    $D=ppfr_map_data($c);if(!$c['boss'])$D=array_intersect_key($D,array_flip($c['ids']));
    $blind=$T['n']<=0&&pp215500_blind($c['ids'],$c['pts'],$now);$W=[];$lost=0;foreach($D as $id=>$p)if($p['t']==='')$lost++;else $W[$p['t']][]=$id;
    $near=array_filter($W,static fn($t)=>ppfr_map_km('Tallinn',$t)<=PPFR_MAP_CITY,ARRAY_FILTER_USE_KEY);$far=array_diff_key($W,$near);
    $dot=static function(int $id,array $at,float $r)use($D,$N,$e):string{$p=$D[$id];
        return '<g class="kp92 '.pp1848_brand($id).'92'.($p['s']['k']==='o'?'':' off92').'" data-id="'.$id.'" data-n="'.($N[$id]??0).'" data-nm="'.$e($p['n']).'"><title>'.$e($p['n'].(isset($N[$id])?': täna '.$N[$id].' tellimust':'')).'</title><circle class="hl92" cx="'.$at[0].'" cy="'.$at[1].'" r="'.($r*2.6).'"/><circle class="tp92" cx="'.$at[0].'" cy="'.$at[1].'" r="'.$r.'"/></g>';};
    // towns first, so that a dot is never under a name; the dots of neighbour towns are pushed apart, a name without free room is left out (the dot has a title)
    $draw=static function(array $M,callable $xy,float $r,float $step,array $big)use($dot,$e):string{$A=[];
        foreach($M as $town=>$ids){[$x,$y]=$xy($town);foreach(pp219200_spread($ids,$x,$y,$step) as $id=>$at)$A[$id]=$at;}
        $A=pp219200_apart($A,$r*2+($step>12?4:1.5));$t='';$d='';$box=[];foreach($A as $id=>$at){$d.=$dot($id,$at,$r);$box[]=[$at[0]-$r,$at[1]-$r,$at[0]+$r,$at[1]+$r];}
        uksort($M,static fn($a,$b)=>in_array($b,$big,true)<=>in_array($a,$big,true));
        foreach($M as $town=>$ids){$b=in_array($town,$big,true);$fs=$step>12?($b?27:22):($b?13:10);$P=array_intersect_key($A,array_flip($ids));$w=mb_strlen($town,'UTF-8')*$fs*.31;$cx=array_sum(array_column($P,0))/count($P);
            $T=[max(array_column($P,1))+$r+$fs*.95,min(array_column($P,1))-$r-$fs*.35];$at=null;
            foreach([[$cx,$T[0]],[$cx,$T[1]],[max(array_column($P,0))+$r+4+$w,$T[0]-$r-$fs*.6],[min(array_column($P,0))-$r-4-$w,$T[0]-$r-$fs*.6]] as [$x,$y]){$B=[$x-$w,$y-$fs*.8,$x+$w,$y+$fs*.2];$hit=false;
                foreach($box as $q)if($B[0]<$q[2]&&$B[2]>$q[0]&&$B[1]<$q[3]&&$B[3]>$q[1]){$hit=true;break;}
                if(!$hit){$at=[$x,$y];$box[]=$B;break;}}
            if($at)$t.='<text'.($b?' class="b92"':'').' x="'.round($at[0],1).'" y="'.round($at[1],1).'">'.$e($town).'</text>';}
        return $t.$d;};
    $z=4.4;$zxy=static function(string $t)use($z):array{[$x,$y]=ppfr_map_xy($t);return [($x-208)*$z,($y-20)*$z];};
    $open=pp202900_count(array_column($D,'s'))['o'];arsort($R);
    $o='<section class="ek10 ka92" data-kaart92><header><img src="../assets/os-icon-192-v1894.png" alt="" width="56" height="56"><h1 class="sr">Kaart</h1><h2>Robinsoni Restoranid</h2><p>'.$e(ucfirst(PP1861_WD_LONG[(int)$now->format('N')]).' '.$now->format('j.n.Y')).'<b>'.$now->format('H:i').'</b></p></header><div class="kg92"><div class="km92">';
    if(!$D)$o.='<p class="vl10">Pitseeriate nimekirja ei saanud kodulehelt lugeda. Proovin ise uuesti.</p>';
    else{$o.='<svg class="ee92" viewBox="-4 -8 640 492" role="img" aria-label="Eesti kaart, '.count($D).' pitseeriat"><path class="ma92" d="'.PPFR_MAP_LAND.'"/>'
            .($near&&$far?'<circle class="ymb92" cx="'.round(ppfr_map_xy('Tallinn')[0],1).'" cy="'.round(ppfr_map_xy('Tallinn')[1],1).'" r="30"/>':'').$draw($far?:$near,'ppfr_map_xy',5,9,['Tartu','Narva','Pärnu','Tallinn']).'</svg>';
        if($near&&$far)$o.='<figure class="tl92"><svg viewBox="0 0 600 366" role="img" aria-label="Tallinn ja ümbrus"><path class="ma92" transform="scale('.$z.') translate(-208 -20)" d="'.PPFR_MAP_LAND.'"/>'.$draw($near,$zxy,8,17,['Tallinn']).'</svg><figcaption>Tallinn ja ümbrus</figcaption></figure>';}
    $o.='</div><div class="kr92"><div class="su92k"><span>Pitsasid täna</span><b data-pitsad92="'.(int)$T['p'].'">'.($blind?'–':pp201000_n($T['p'])).'</b></div><dl><div><dt>Tellimusi</dt><dd>'.($blind?'–':pp201000_n($T['n'])).'</dd></div><div><dt>Online</dt><dd>'.$open.' / '.count($D).'</dd></div></dl><p class="uu92" role="status" data-uus92></p>';
    if($R){$o.='<h3>Täna enim pitsasid</h3><ol>';foreach(array_slice($R,0,6,true) as $id=>$v)$o.='<li data-rida92="'.$id.'">'.pp1895_brand((int)$id).'<span>'.$e(($c['nameOf'])((int)$id)).'</span><b>'.pp201000_n($v).'</b></li>';$o.='</ol>';}
    else $o.='<p class="vl10">'.($blind?'Tänaseid tellimusi pole veel loetud.':'Täna veel tellimusi pole.').($Y['p']>0?' Eile küpsetati '.pp201000_n($Y['p']).' pitsat.':'').'</p>';
    return $o.'</div></div><nav aria-label="Ekraan"><small>Uus tellimus süttib kuni minuti jooksul. Kaart: Natural Earth, GeoNames (CC BY 4.0).'.($lost?' Kaardil puudu '.$lost.'.':'').'</small><a href="?v=punktid">Sulge</a><a href="?v=ekraan">Numbrid</a></nav></section>';
}
