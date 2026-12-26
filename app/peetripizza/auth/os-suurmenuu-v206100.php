<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.61 (owner 26.12, item 246) — «Suur menüü A3» in Kampaaniad → Trükised: a sheet for the hall, big letters, little text,
 * prices that can be read from afar. Only the pizzas and their prices from the site of this pizzeria (the toppings are behind the QR).
 * One sheet or two (every letter bigger). The size of the letters is chosen by the length of the menu. Nothing is saved, nothing is sent.
 */
const PP206100_H=316; // mm for the list on one A3
/** [columns, row height, letter height, letters of a name that fit into one line], mm. The biggest letters that hold the menu. */
function pp206100_fit(array $names,int $n): array { // $n = pizzas on the fullest sheet, $names = of all sheets: two sheets side by side get the same letters
    $m=max(1,count($names));$len=array_map(static fn($x)=>mb_strlen((string)$x,'UTF-8'),$names)?:[1];sort($len);$most=max(8,$len[(int)floor(($m-1)*.8)]);$best=null;
    foreach([[1,265],[2,127]] as [$c,$w]){$r=min(34,floor(PP206100_H/(int)ceil($n/$c)*2)/2);$f=floor(min($r*.6,$w/($most*.61+4.4))*2)/2; // 4.4 = the price and the space before it, in letters
        if(!$best||$f>$best[2])$best=[$c,$r,$f,(int)floor(($w/$f-4.4)/.61)];}
    return $best;
}
function pp206100_big(array $P,int $sheets,DateTimeZone $tz): string {
    $e='pp203400_e';$L=array_values((array)($P['d']['pizzas']??[]));if(!$L)return '';$o='';$n=count($L);$sheets=$n<8?1:$sheets;$parts=array_chunk($L,(int)ceil($n/$sheets));
    [$c,$r,$f,$fit]=pp206100_fit(array_column($L,'n'),count($parts[0]));$day=(new DateTimeImmutable('@'.$P['at']))->setTimezone($tz)->format('j.m.Y');
    foreach($parts as $i=>$p){
        $o.='<article class="sh34 su61 '.$P['br'].'34"><div class="sw61"><header>'.pp204500_logo($P['br']).'<div><h2>Pitsad</h2><p>Väikseima suuruse hind</p></div></header><div class="cs61 c'.$c.' r'.(int)($r*2).' f'.(int)($f*2).'">';
        foreach(array_chunk($p,(int)ceil(count($parts[0])/$c)) as $C){$o.='<ul>';foreach($C as $x)$o.='<li><b'.(mb_strlen((string)$x['n'],'UTF-8')>$fit?' class="l61"':'').'>'.$e((string)$x['n']).'</b><strong>'.pp203400_eur($x['c']).'</strong></li>';$o.='</ul>';}
        $o.='</div><footer><div><b>'.$e($P['name']).'</b><small>Hinnad seisuga '.$day.', võivad muutuda. Allergeenide kohta küsi meilt.'.(count($parts)>1?' Leht '.($i+1).' / '.count($parts).'.':'').'</small></div><p>Koostis ja<br>kogu menüü</p><span class="q61">'.pp1865_qr_svg($P['url'],'QR: '.$P['site']).'</span></footer></div></article>';}
    return $o;
}
