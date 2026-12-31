<?php
declare(strict_types=1);
/* Peetri Pizza v20.32 (40) — grams of one portion of an extra topping, by size. private_data/os-lisandid-v203200.json: {"l":{"Pepperoni":["20","30",…]}}.
 * Written in Robinsoni OS (?v=grammid&b=lisandid), read by the kitchen (api/retseptid-v203100.php). Numbers only from the owner. */
const PP203200_X='os-lisandid-v203200.json';

/** name => grams by size index (strings, '' = not written). */
function pp203200_x_all(): array {
    $o=[];foreach((array)(pp1881m_read(PP203200_X)['l']??[]) as $n=>$g){$n=trim((string)$n);if($n===''||!is_array($g))continue;
        $v=[];foreach(array_keys(PP19251_SIZES) as $s)$v[$s]=is_string($g[$s]??null)?$g[$s]:'';if(array_filter($v,static fn($w)=>$w!==''))$o[$n]=$v;}
    return $o;
}
/** Changed cells [['', name, size index, value], …]. Returns how many, -1 = not saved. */
function pp203200_x_save(array $c): int {$n=pp1881m_locked(PP203200_X,static fn()=>pp203200_x_save0($c));return is_int($n)?$n:-1;} // v21.0.54: two windows, one after the other
function pp203200_x_save0(array $c): int {
    $all=pp203200_x_all();$n=0;
    foreach($c as $x){
        if(!is_array($x)||!is_string($x[1]??null)||!is_int($x[2]??null)||!isset(PP19251_SIZES[$x[2]])||!is_string($x[3]??null))continue;
        $i=pp19251_clean($x[1],50);$v=pp19251_clean($x[3],12);if($i==='')continue;
        foreach(array_keys($all) as $k)if(pp203000_key((string)$k)===pp203000_key($i)){$i=(string)$k;break;}
        $all[$i]??=array_fill(0,count(PP19251_SIZES),'');if($all[$i][$x[2]]===$v)continue;
        if(count($all)>400)return -1;
        $all[$i][$x[2]]=$v;$n++;
    }
    return !$n||pp1881m_write(PP203200_X,['l'=>(object)$all])?$n:-1;
}
