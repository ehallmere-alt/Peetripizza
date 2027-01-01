<?php
declare(strict_types=1);
/**
 * Peetri Pizza v21.0.87 — Robinsoni OS: Köögile with many pizzerias.
 * With 18 kitchens every task was a wall of «… ootab». Now one line: how many have done it and who is still missing; all names open below.
 */

/** $R = [[name, text of the mark or ''], …]; $done / $wait = the two words. Up to four kitchens stay as they were, all in sight. */
function pp218700_who(array $R,string $done,string $wait): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $no=array_values(array_filter($R,static fn($r)=>$r[1]===''));$ok=array_values(array_filter($R,static fn($r)=>$r[1]!==''));$n=count($R);
    $ul='<ul class="who81">';foreach([...$no,...$ok] as [$name,$m])$ul.='<li class="'.($m!==''?'on':'').'">'.$e($name).'<small>'.$e($m!==''?$m:$wait).'</small></li>';$ul.='</ul>';
    if($n<5)return $ul;
    $say=!$no?'kõik':(count($no)<=3?$wait.': '.implode(', ',array_column($no,0)):'');
    return '<details class="who87"><summary><span><b>'.count($ok).' / '.$n.'</b> '.$done.($say!==''?' <small>'.$e($say).'</small>':'').'</span></summary>'.$ul.'</details>';
}
/** Tasks: the nearest date first, without a date after them, done by everyone last. $all = the kitchens of a task «to all». */
function pp218700_sort(array $T,array $all): array {
    $full=static function(array $x)use($all):bool{foreach(array_map('intval',(array)($x['to']??[]))?:$all as $i)if(!isset($x['done'][(string)$i]))return false;return true;};
    $k=static fn(array $x):array=>[$full($x)?1:0,($x['due']??'')!==''?$x['due']:'9999',-(int)($x['at']??0)];
    uasort($T,static fn($a,$b)=>$k($a)<=>$k($b));return $T;
}
/** «Boonused väljas: A, B»: up to four names in the line, all of them = one word, more = a number and the names below. */
function pp218700_names(string $say,array $names,int $all): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$n=count($names);
    if($n>1&&$n===$all)return '<p class="zero360">'.$say.' kõigis pitseeriates.</p>';
    if($n<5)return '<p class="zero360">'.$say.': '.$e(implode(', ',$names)).'</p>';
    return '<details class="who87"><summary><span>'.$say.' <b>'.$n.' pitseerias</b></span></summary><p class="zero360">'.$e(implode(', ',$names)).'</p></details>';
}
