<?php
declare(strict_types=1);
/* Peetri Pizza v20.32 (41) — names of the products of an order, kept with its rating (private_data/ratings-<id>.json). Own small file: api/live.php needs nothing else. */
/** (41) Product names of an order line list, for the rating row. */
function pp203200_names(array $items): array {
    $o=[];foreach($items as $it){if(!is_array($it))continue;$n=explode(' — ',trim((string)($it[0]??'')),2)[0];
        $n=mb_substr(trim((string)preg_replace('/\s*\((large|small|family|medium)\)\s*$/i','',$n)),0,60,'UTF-8');
        if(preg_match('/^kana[\s-]*pesto$/i',$n))$n='Fit Lap Kanaga'; // same as pp1901_facts()
        if($n!==''&&!in_array($n,$o,true))$o[]=$n;if(count($o)>=12)break;}
    return $o;
}
