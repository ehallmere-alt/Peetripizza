<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.29 — Robinsoni OS: is the pizzeria really open (owner 25.12 «Надо чтобы было видно реально открыта ли точка»).
 * Until now the green dot and «27/27 töötab» only said that OS can read the orders. Now they say open or not, by what we know:
 *   the site's public list (KINNI, opening hours; read at most every 5 minutes), our own hours where they act, today's orders, the tablet.
 * Green only when the site takes orders inside the opening hours AND the pizzeria shows a sign of life today (an order or a tablet that is on).
 * The site's hours do not know public holidays, so without a sign of life we say what we do not know instead of a green dot.
 * Read only. No customer data.
 */
const PP202900_FRESH=900; // a copy of the site's list older than this proves nothing

/**
 * $row = this pizzeria in pp1847_site_rows()['rows'] or null, $at = when the list was read, $p = pp1847_point().
 * k: o open · c closed by the clock · k KINNI on the site · m the site takes orders, no sign of life · q unknown.
 * @return array{k:string,t:string}
 */
function pp202900_state(int $id,?array $row,int $at,array $p,DateTimeImmutable $now): array {
    $ts=$now->getTimestamp();$hours=(array)($row['hours']??[]);if(!$hours)$hours=pp19320_hours($id);
    $clk=pp19390_now($hours,pp1898_point($id),!empty(pp1843_switches($id)['pause']),pp19320_stop($id),$now);
    if($clk&&!$clk['open'])return ['k'=>'c','t'=>pp19390_text($clk)];
    $fresh=$row!==null&&$ts-$at<=PP202900_FRESH;
    $until=(int)(pp1970_get($id)['close']['until']??0);
    if($fresh&&!empty($row['closed']))return ['k'=>'k','t'=>'Kodulehel kinni'.($until>$ts?' kuni '.$now->setTimestamp($until)->format('H:i'):'')];
    if(!$fresh)return ['k'=>'q','t'=>'Seis teadmata'];
    if((int)$p['today_orders']>0||(int)$p['devices_online']>0)return ['k'=>'o','t'=>$clk?pp19390_text($clk):'Lahti'];
    $off=pp201000_holidays((int)$now->format('Y'))[$now->format('Y-m-d')]??null;
    $feed=function_exists('pp1901_state')?(int)pp1901_state($id)['at']:0;
    if($ts-$feed>PP202900_FRESH)return ['k'=>'m','t'=>'Köögist infot pole'];
    return ['k'=>'m','t'=>($off?'Püha, tellimusi':'Tellimusi').' veel pole'];
}
/** [id => state] of these pizzerias. $pts = [id => pp1847_point()], read here when not given. */
function pp202900_all(array $ids,?array $pts,DateTimeImmutable $now): array {
    $s=pp1847_site_rows();$rows=(array)($s['rows']??[]);$o=[];
    foreach($ids as $id){$id=(int)$id;$o[$id]=pp202900_state($id,$rows[(string)$id]??null,(int)($s['at']??0),$pts[$id]??pp1847_point($id),$now);}
    return $o;
}
/** @return array{o:int,c:int,k:int,m:int,q:int} */
function pp202900_count(array $states): array {$n=['o'=>0,'c'=>0,'k'=>0,'m'=>0,'q'=>0];foreach($states as $s)$n[$s['k']]++;return $n;}

/** The line under the name on Täna. */
function pp202900_line(array $s): string {
    return '<span class="op29 o29-'.$s['k'].'"><i aria-hidden="true"></i>'.htmlspecialchars($s['t'],ENT_QUOTES,'UTF-8').'</span>';
}
/** «4 lahti · 1 kinni · 22 kinnitamata», the same on Täna and Pitseeriad. */
function pp202900_sum(array $n): string {
    $o='<b class="o29-o">'.$n['o'].' lahti</b>';
    if($n['c']+$n['k'])$o.='<b class="o29-'.($n['k']?'k':'c').'">'.($n['c']+$n['k']).' kinni</b>';
    if($n['m']+$n['q'])$o.='<b class="o29-m">'.($n['m']+$n['q']).' pole kindel</b>';
    return '<p class="sum29">'.$o.'</p>';
}
