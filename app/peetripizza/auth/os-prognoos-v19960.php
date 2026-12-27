<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (3) — the dough order days Monday, Wednesday and Friday and the days one order must last: the day after it up to and
 * including the next order day (Mon → Tue, Wed; Wed → Thu, Fri; Fri → Sat, Sun, Mon). Owner 24.12: chilled = tub (vann) of 15 balls,
 * frozen = crate (kast) of 60 balls, same packs as in api/dough.php.
 * v20.95: the advice «Kui palju tellida» counted from the pizzas of the kitchen app is gone, it was several times too small (auth/os-tellitud-v209500.php).
 */
const PP19963_BALLS=15;
const PP19963_FROZEN=60;

/** The next order days: ['day'=>Y-m-d,'cover'=>[Y-m-d…]]. Today counts until 15:05. */
function pp19963_orders(DateTimeImmutable $now,int $count=2): array {
    $o=[];$d=$now->setTime(12,0);if($now->format('H:i')>='15:05')$d=$d->modify('+1 day');
    for($i=0;$i<14&&count($o)<$count;$i++,$d=$d->modify('+1 day')){
        if(!in_array((int)$d->format('N'),[1,3,5],true))continue;
        $c=[];$x=$d;do{$x=$x->modify('+1 day');$c[]=$x->format('Y-m-d');}while(!in_array((int)$x->format('N'),[1,3,5],true));
        $o[]=['day'=>$d->format('Y-m-d'),'cover'=>$c];}
    return $o;
}
