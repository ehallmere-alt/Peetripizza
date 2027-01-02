<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.69 — Robinsoni Restoranid OS (omanik.php), owner 11.12 picked 1, 2, 4, 5, 6:
 *  1 pizzerias side by side in one table (today or 7 days, or the Aruanne period), the weakest value per column marked;
 *  2 every number in «Täna» with an arrow and % against the same weekday last week, up to the same hour;
 *  4 low customer ratings (under 4) as a list with the order number and the pizzeria;
 *  5 one health row per pizzeria: tablet, printer, app version, last order (green / red, no details);
 *  6 month report on one A4 page for print or PDF.
 * Lateness is not shown anywhere any more (owner 11.12: «опоздания уберем вообще везде»).
 * Helpers only. Reads our own private_data files; nothing is sent to peetripizza.ee. No customer data.
 */

/** Arrow + percent vs before. Green = better, red = worse. Empty when there is nothing to compare with. */
function pp1869_delta(float $now,float $before,bool $lowerIsBetter=false): string {
    if($before<=0||$now<=0)return ''; // v19.2.1: 0 today = no data yet, not «▼100%»
    $d=(int)round(($now-$before)*100/$before);
    if($d===0)return '<span class="d69 flat" title="Sama kui eelmisel nädalal">= 0%</span>';
    $good=$lowerIsBetter?$d<0:$d>0;
    return '<span class="d69 '.($good?'up':'down').'">'.($d>0?'▲ ':'▼ ').abs($d).'%</span>';
}

/**
 * Same weekday last week, only up to this hour (orders are counted per hour; money and the rest are scaled by
 * the share of that day's orders that had come in by now, so an afternoon is not compared with a whole day).
 */
function pp1869_lastweek_sofar(array $B,DateTimeImmutable|int $at,bool $few=false): array {
    // v21.0.30: with the time, the hour that is still going counts only by its minutes (same rule as pp201800_fair); at 18:05 the whole 18–19 made a false ▼
    $hNow=is_int($at)?$at:(int)$at->format('G');$part=is_int($at)?1.0:pp213000_part($at);
    $so=0.0;for($h=0;$h<=$hNow;$h++)$so+=(int)($B['h'][$h]??0)*($h===$hNow?$part:1);
    if(!is_int($at)&&!$few&&$so<3)$so=0.0; // the first minutes of the day: 2 orders against 0,3 is not «▲ 567%»
    $k=$B['n']>0?$so/$B['n']:0.0;
    return ['n'=>is_int($at)?(int)$so:$so,'m'=>$B['m']*$k,'mn'=>$B['mn']*$k,'p'=>$B['p']*$k,'ps'=>$B['ps'],'pn'=>$B['pn']];
}

/** v21.0.30: how much of the hour of $now is gone, 0…1. */
function pp213000_part(DateTimeImmutable $now): float {return (int)$now->format('i')/60;}




/** Ratings under 4 (average of taste/service/process) in [from,to), newest first, with the pizzeria id. */
function pp1869_low_ratings(array $byPoint,string $from,string $to,int $max=100): array {
    $o=[];foreach($byPoint as $id=>$R)foreach(pp1861_reviews($R,$from,$to,5000) as $rv)if($rv['avg']<4){$rv['id']=(int)$id;$o[]=$rv;}
    usort($o,static fn($a,$b)=>[$b['d'],$b['at']]<=>[$a['d'],$a['at']]);
    return array_slice($o,0,$max);
}

/** Months (Y-m) that have any order in the daily totals, newest first, always including this month. */
function pp1869_months(array $pts,DateTimeImmutable $now): array {
    $m=[$now->format('Y-m')=>true];
    foreach($pts as $p)foreach(array_keys($p['days']) as $d)if(is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)&&(int)(($p['days'][$d]['n'])??0)>0)$m[substr($d,0,7)]=true;
    $k=array_keys($m);rsort($k);return $k;
}
/** v21.0.9: the month to open. Nothing chosen on the 1st–3rd = the month that just ended, the new one is still empty. */
function pp1869_month(string $want,array $list,DateTimeImmutable $now): string {
    if(in_array($want,$list,true))return $want;
    return (int)$now->format('j')<=3&&($list[1]??'')===$now->modify('first day of last month')->format('Y-m')?$list[1]:$list[0];
}
