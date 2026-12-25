<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.26 — Robinsoni OS, pack 16 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 «Keskm. päevas / nädalas» counts finished days (weeks) only: pp202600_avg() in os-hero-v19830.php.
 *  2 Täna: under Nädal, Kuu and Kogu aeg the pizzeria list shows money and orders of that period, today small.
 *  3 Täna: the total and the brand sums are written once.  4 Amounts above the columns are not crossed by the average line.
 *  5 Pitseeriad and Tervis count «vajab pilku» the same way.
 *  6 Tainas: a holiday on a dough day → how much to order before it if no dough comes that day.
 * Nothing goes to peetripizza.ee or to a customer, nothing is stored.
 */

/** (2) One pizzeria in the period: x = the period, d = ▲▼ up to the same time of day ('' when there is nothing fair to compare with). */
function pp202600_row(array $days,string $pk,string $from,string $prev,string $to,DateTimeImmutable $now): array {
    $x=pp1861_sum($days,$from,$to);if($pk==='all'||$x['m']<=0)return ['x'=>$x,'d'=>''];
    $y=pp1861_sum(pp201800_fair($days,$pk,$from,$now),$prev,$from);
    $ok=pp19830_comparable(pp19830_active_days($x),pp19830_active_days(pp1861_sum($days,$prev,$from)));
    return ['x'=>$x,'d'=>$ok?pp1869_delta($x['m'],$y['m']):''];
}

/** (5) */
function pp202600_look(int $n): string {return $n.($n===1?' vajab pilku':' vajavad pilku');}
function pp202600_warn_count(array $ids,array $pts,DateTimeImmutable $now): int {
    $n=0;foreach($ids as $id){$r=pp19440_row((int)$id,$pts[$id],$now);if(!$r['idle']&&$r['warn'])$n++;}return $n;
}

/** (6) Days one order must last when no dough comes on the holiday: from the day after it up to and including the next working dough day. */
function pp202600_holiday_cover(array $h): array {
    $c=[];$d=$h['order'];
    do{$d=$d->modify('+1 day');$c[]=$d->format('Y-m-d');$off=!empty(pp201000_holidays((int)$d->format('Y'))[$d->format('Y-m-d')][1]);}
    while((!in_array((int)$d->format('N'),[1,3,5],true)||$off)&&count($c)<14);
    return $c;
}
/** $O = the order days shown in the table; the line is there only while the order before the holiday is one of them. */
function pp202600_holiday_html(array $ids,array $pts,callable $nameOf,array $O,DateTimeImmutable $now): string {
    $h=pp202100_holiday($now);if(!$h||!in_array($h['order']->format('Y-m-d'),array_column($O,'day'),true))return '';
    $c=pp202600_holiday_cover($h);$r=[];
    foreach($ids as $id){$x=pp19963_need((array)($pts[$id]['days']??[]),$c,$now->format('Y-m-d'));if($x)$r[$id]=$x;}
    if(!$r)return '';uasort($r,static fn($a,$b)=>$b['v']<=>$a['v']);
    $o='<div class="hd26"><p><b>'.pp202100_e(pp201000_day($h['day']).' on '.$h['name']).'.</b> Kui siis taigent ei tule, telli '.pp202100_e(pp201000_day($h['order']).' nii palju, et jätkub kuni '.pp201000_day(new DateTimeImmutable(end($c).' 12:00',$now->getTimezone()))).':</p><ul>';
    foreach($r as $id=>$x)$o.='<li><span>'.pp202100_e($nameOf($id)).'</span> <b>'.pp202100_e(pp19180_vanni($x['v'])).'</b></li>';
    return $o.'</ul></div>';
}
