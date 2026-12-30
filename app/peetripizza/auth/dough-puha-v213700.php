<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.37 — the kitchen knows when a dough order day (Mon, Wed, Fri) is a public holiday, the first one is Fri 1.1.2027.
 * Where the order day moves is not known here, so the kitchen is only told to ask. Nothing is blocked, stored or requested.
 * The holidays come only from pp201000_holidays() through pp212800_dough(), the same as in Robinsoni OS.
 */
require_once __DIR__.'/os-kaebused-v19530.php'; // pp19530_easter()
require_once __DIR__.'/os-otsus-v201000.php';

/** Name of the holiday when $day is an order day, otherwise ''. */
function pp213700_name(string $day): string {return pp212800_dough($day);}

/** Today or the next order day after today: ['day'=>'2027-01-01','name'=>'uusaasta','today'=>bool,'order_today'=>bool] or null. */
function pp213700_next(DateTimeImmutable $now): ?array {
    $today=$now->format('Y-m-d');$order=in_array((int)$now->format('N'),[1,3,5],true);
    if(($n=pp213700_name($today))!=='')return ['day'=>$today,'name'=>$n,'today'=>true,'order_today'=>true];
    for($i=1;$i<=3;$i++){
        $d=$now->modify('+'.$i.' days');if(!in_array((int)$d->format('N'),[1,3,5],true))continue;
        $n=pp213700_name($d->format('Y-m-d'));
        return $n!==''?['day'=>$d->format('Y-m-d'),'name'=>$n,'today'=>false,'order_today'=>$order]:null;
    }
    return null;
}
