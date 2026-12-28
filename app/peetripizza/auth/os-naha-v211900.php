<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.19 — Robinsoni OS, pack 41: «0 €» only where it is a real zero.
 * OS keeps a day only when it has orders, so a pizzeria nobody read yesterday looked the same as one without a single order («eile 0 €»).
 * Now the last good read (the kitchen tablet's LIVE or OS itself) decides:
 *   read after the day was over → the number is right, also 0; not read, no orders → «–»; read last in the middle of the day → «≥ 44 €».
 * Read only.
 */
const PP211900_END=22; // a read after this hour has seen (nearly) the whole day

/** When the orders of this pizzeria were last read, by its tablet or by OS. 0 = never or forgotten. $p = pp1847_point(). */
function pp211900_seen(int $id,array $p): int {
    if(!function_exists('pp1901_state')&&is_file(__DIR__.'/os-feed-v1901.php'))require_once __DIR__.'/os-feed-v1901.php';
    return max((int)($p['live_at']??0),function_exists('pp1901_state')?(int)pp1901_state($id)['at']:0);
}
/** Nothing is known about today: no order and no read since midnight. */
function pp211900_blind(int $id,array $p,DateTimeImmutable $now): bool {
    return (int)($p['today_orders']??0)===0&&pp211900_seen($id,$p)<$now->setTime(0,0)->getTimestamp();
}
/** «198 €», «–» or «≥ 44 €» for yesterday. */
function pp211900_eile(int $id,array $p,DateTimeImmutable $now): string {
    $y=$now->modify('-1 day');$x=$p['days'][$y->format('Y-m-d')]??null;$n=(int)($x['n']??0);$m=pp1881_eur0((float)($x['m']??0));
    if(pp211900_seen($id,$p)>=$y->setTime(PP211900_END,0)->getTimestamp())return $m;
    return $n>0?'≥ '.$m:'–';
}
