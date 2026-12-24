<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.7 — Robinsoni OS, pack 7 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Tainas, phone: «Viimased tellimused» is a table with one row per pizzeria (dates once on top, not in every row).
 *  2 Tainas: «Kes kui palju tellis» says the number once; how the forecast is counted opens on a tap.
 *  3 Tooted, computer: Tootegrupid and Partneritele share the right column; partners that sold nothing are one line.
 *  4 Kaebuste seaded: two columns on the computer, technical part folded, text in the switches centred.
 *  5 Uus pitseeria: the next step is said on top, groups in two columns on the computer, «Muuda» and «Kustuta» in one row.
 *  6 Aruanne, computer: average, best day and brands in one row; ten pizzas instead of five (the phone keeps five).
 * Reads only our own files. Nothing goes to peetripizza.ee.
 */

/** (3) Groups and partners in the right column, «Lisandid» below. $rest = pp19320_tooted_html(). */
function pp20700_tooted(string $groups,string $rest): string {
    $i=strpos($rest,'<section class="panel wide par320"');
    if($i===false)return $groups.$rest;
    return '<div class="rt207">'.$groups.substr($rest,$i).'</div>'.substr($rest,0,$i);
}

/** (5) First step that is not done yet, or ''. $S = pp19951_steps(). */
function pp20700_next(array $S): string {
    foreach($S as $s)if(!$s[4])return '<p class="nx207"><span>Järgmine</span><a href="#s95-'.pp19950_e((string)$s[1]).'">'.pp19950_e((string)$s[2]).'</a></p>';
    return '';
}
