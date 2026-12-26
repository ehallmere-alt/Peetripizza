<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.78 — Robinsoni OS, pack 22: long lists become short (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»).
 *  1 Grammid: a pizza is one row with its photo and the sizes already filled, only the first empty one is open.
 *  2 Omahind: pizzas with a cost first, those that wait for a price under one tap; how many pizzas the three most used prices finish.
 *  3 Allergeenid: photos, questions first, confirmed ones under one tap.   4 Retseptid: a photo or a pizza, never an empty sheet; no «0 sammu».
 *  5 Ekraanid: «Valmis kavad» and «Kava seaded» under one tap.   6 Tainas: the day of the last order once when it is the same for all.
 * Nothing is stored or sent here.
 */

/** (1) What is filled for this recipe, on its closed row. */
function pp207800_sizes(array $r): string {
    $s=pp19251_used_sizes($r);
    return $s?'<small>'.pp203000_e(implode(' · ',array_map(static fn($i)=>PP19251_SIZES[$i],$s))).'</small>':'<small class="w78">grammid puudu</small>';
}
/** Brands to look the photo in: that of the recipe, «koik» = both. */
function pp207800_brands(array $r): array {return in_array($r['brand']??'',['peetri','pappa'],true)?[$r['brand']]:[];}

/** (2) How many recipes get at least one full cost when the three most used missing prices are written. $miss as for pp202800_first(). */
function pp207800_gain(array $recipes,array $miss,array $conf): int {
    uasort($miss,static fn($a,$b)=>[$b['u'],$a['n']]<=>[$a['u'],$b['n']]); // the order of pp202800_first()
    $c2=$conf;foreach(array_slice(array_keys($miss),0,3) as $k)$c2['p'][$k]=0;$n=0;
    $has=static function(array $r,array $c):bool{foreach(array_keys(PP19251_SIZES) as $s){$x=pp19962_cost($r,$s,$c);if($x&&!$x['miss'])return true;}return false;};
    foreach($recipes as $r)if(!$has($r,$conf)&&$has($r,$c2))$n++;
    return $n;
}

/** (4) Second line of a recipe in the list. */
function pp207800_meta(array $r): string {
    $i=count($r['rows']);$s=count($r['steps']);$o=[];
    if($i)$o[]=$i===1?'1 koostisosa':$i.' koostisosa';
    if($s)$o[]=$s===1?'1 samm':$s.' sammu';
    if($i&&!pp19251_used_sizes($r))$o[]='grammid puudu';
    return $o?implode(' · ',$o):'Täitmata';
}

/** (6) The day all of them ordered last, '' when the days differ or there is one pizzeria. $rows: id → ['d'=>Y-m-d]. */
function pp207800_same_day(array $rows): string {
    $d=array_unique(array_column($rows,'d'));return count($rows)>1&&count($d)===1?(string)reset($d):'';
}
