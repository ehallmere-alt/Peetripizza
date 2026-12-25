<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (3) — owner 24.12 «Го все»: how much dough to order on Monday, Wednesday and Friday.
 * Pizzas of the same weekdays in the last 4 weeks → what the days until the next order day need. An order covers the day after it up to
 * and including the next order day (Mon → Tue, Wed; Wed → Thu, Fri; Fri → Sat, Sun, Mon). One pizza = one ball. Owner 24.12:
 * chilled = tub (vann) of 15 balls, frozen = crate (kast) of 60 balls, same packs as in api/dough.php. 10 % on top, rounded up. Advice only: nothing is ordered, sent or changed; what is in the fridge is not known here.
 */
const PP19963_BALLS=15;
const PP19963_FROZEN=60;
const PP19963_SPARE=1.10;

/** The next order days: ['day'=>Y-m-d,'cover'=>[Y-m-d…]]. Today counts until 15:05. */
function pp19963_orders(DateTimeImmutable $now,int $count=2): array {
    $o=[];$d=$now->setTime(12,0);if($now->format('H:i')>='15:05')$d=$d->modify('+1 day');
    for($i=0;$i<14&&count($o)<$count;$i++,$d=$d->modify('+1 day')){
        if(!in_array((int)$d->format('N'),[1,3,5],true))continue;
        $c=[];$x=$d;do{$x=$x->modify('+1 day');$c[]=$x->format('Y-m-d');}while(!in_array((int)$x->format('N'),[1,3,5],true));
        $o[]=['day'=>$d->format('Y-m-d'),'cover'=>$c];}
    return $o;
}
/** Usual number of pizzas on a weekday: mean of the last 4 such days with sales, today left out; null when fewer than 2. */
function pp19963_usual(array $days,string $day,string $today): ?float {
    $n=[];$d=(new DateTimeImmutable($day.' 12:00'));
    for($i=0;$i<9&&count($n)<4;$i++){$d=$d->modify('-7 days');$k=$d->format('Y-m-d');if($k>=$today)continue;
        if($d<(new DateTimeImmutable($today.' 12:00'))->modify('-28 days'))break;
        if((int)($days[$k]['n']??0)>0)$n[]=(int)($days[$k]['p']??0);}
    return count($n)>=2&&array_sum($n)>0?array_sum($n)/count($n):null;
}
/** ['p'=>pizzas,'v'=>chilled tubs,'f'=>frozen crates that hold the same need] or null when a day of the span has too little history. */
function pp19963_need(array $days,array $cover,string $today): ?array {
    $s=0.0;foreach($cover as $d){$u=pp19963_usual($days,$d,$today);if($u===null)return null;$s+=$u;}
    return ['p'=>(int)round($s),'v'=>(int)ceil(round($s*PP19963_SPARE/PP19963_BALLS,4)),'f'=>(int)ceil(round($s*PP19963_SPARE/PP19963_FROZEN,4))];
}
/** $c: ids, pts, nameOf, brandChip, now (DateTimeImmutable, Tallinn) */
function pp19963_html(array $c): string {
    $e='pp19950_e';$now=$c['now'];$today=$now->format('Y-m-d');$O=pp19963_orders($now);$rows=[];$few=[];
    foreach($c['ids'] as $id){$r=[];foreach($O as $i=>$x)$r[$i]=pp19963_need((array)($c['pts'][$id]['days']??[]),$x['cover'],$today);
        if(array_filter($r))$rows[$id]=$r;else $few[]=($c['nameOf'])($id);}
    if(!$O||(!$rows&&!$few))return '';
    $wd=static function(string $d):string{$x=new DateTimeImmutable($d.' 12:00');return PP1861_WD[(int)$x->format('N')].' '.$x->format('j.n');};
    $o='<section class="panel wide k95 dp96" id="prognoos96"><header><h2>'.pp1895_ico('dough').'Kui palju tellida</h2></header>';
    if($rows){
        uasort($rows,static fn($a,$b)=>($b[0]['v']??0)<=>($a[0]['v']??0));
        $o.='<div class="tw96"><table class="oh96"><thead><tr><th>Pitseeria</th>';
        foreach($O as $x){$l=end($x['cover']);$o.='<th>Telli '.$e($wd($x['day'])).($x['day']===$today?' · täna':'').'<small><i>päevadeks </i>'.$e($wd($x['cover'][0]).'–'.$wd($l)).'</small></th>';}
        $o.='</tr></thead><tbody>';
        foreach($rows as $id=>$r){$o.='<tr><th scope="row">'.($c['brandChip'])($id).$e(($c['nameOf'])($id)).'</th>';
            foreach($r as $x)$o.='<td>'.($x?'<b>'.$e(pp19180_vanni($x['v'])).'</b><small>või '.($x['f']===1?'1 kast':$x['f'].' kasti').'<i> külmutatud</i></small><small class="pz20">u '.$x['p'].' pitsat</small>':'—').'</td>';$o.='</tr>';}
        $o.='</tbody></table></div>';
    }
    if($few)$o.='<p class="hint95">Vähe müügiandmeid: '.$e(implode(', ',$few)).'.</p>';
    if($rows)$o.=pp202600_holiday_html(array_keys($rows),$c['pts'],$c['nameOf'],$O,$now); // v20.26 (6)
    // campaigns in these days change the numbers, say so
    $a=$O[0]['cover'][0];$l=end($O);$b=end($l['cover']);$k=[];
    foreach(pp19950_visible($c['ids']) as $x)if($x['from']<=$b&&$x['to']>=$a)$k[]=$x['t'];
    if($k)$o.='<p class="say96">Neil päevadel käib kampaania: '.$e(implode(', ',array_slice(array_values(array_unique($k)),0,4))).'. Vaja võib minna rohkem.</p>';
    return $o.'<details class="how207"><summary>Kuidas arvutatakse</summary><p class="hint95">Samade nädalapäevade keskmine viimasest 4 nädalast, 10% varuga, jahutatud vannis 15 palli, külmutatud kastis 60. Telli üks või teine, mitte mõlemad. Lahuta see, mis külmkapis alles on. Püha müüki see ei arvesta ja midagi ei tellita ise.</p></details></section>';
}
