<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.4 — Robinsoni OS, pack 5 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Reklaam: Peetri and Pappa side by side on the computer, the whole text is visible, even buttons on the phone.
 *  2 One campaign: «Tee reklaam» and «Muuda» right under the offer, Kasum and Plakat side by side.
 *  3 Omahind: a pizza without prices says once which prices are missing, not «puudub» for every size.
 *  4 Frantsiis forms: two columns on the computer, dates side by side on the phone.
 *  5 Bränd: colour cards are not cut, logos and colours in even rows.
 *  6 Small: examples are removed in Seaded → Andmed (the text pointed to a button that is not there), «nobody yet» said once in
 *    Koolitus, even KINNI buttons on Koduleht, space under the complaint line on Täna.
 * Reads only our own files. Nothing goes to peetripizza.ee.
 */

/** (3) One table cell for a pizza where no size can be counted: names of the missing prices. */
function pp20400_missing(array $miss,int $sizes): string {
    $m=array_values(array_unique(array_map('strval',$miss)));$n=count($m);
    $show=implode(', ',array_slice($m,0,3)).($n>3?' ja veel '.($n-3):'');
    return '<td colspan="'.$sizes.'" class="ms204"><span class="no96" title="'.pp19950_e(implode(', ',$m)).'">puudub: '.pp19950_e($show).'</span></td>';
}

/** (6) True when several lessons are listed and nobody in these pizzerias has passed any of them. */
function pp20400_nobody(array $list,array $done,array $ids): bool {
    if(count($list)<2)return false;
    $ids=array_map('intval',$ids);
    foreach($list as $id=>$_)foreach($done[$id]??[] as $x)if(in_array($x['p'],$ids,true))return false;
    return true;
}
