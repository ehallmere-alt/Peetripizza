<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.87 — Robinsoni OS, pack 26 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»).
 *  1 Phone: the button at the bottom of the screen never belongs to a closed row, so nothing is confirmed unread (os-telefon-v206500.js).
 *    Küsimused, Raske olukord: what waits and what is shown under two headings, instead of «Kinnitamata» in every row.
 *  2 Omahind on the phone: photo, name, what is left, the prices of the sizes in one row.   3 Aasta: icons on the buttons, photos of the pizzas (not on paper).
 *  4 Retseptid: icons on what is still missing, no logo in every row of one brand.   5 Koduleht: the key only when there are marks.
 *  6 Tulemused: icons, a campaign is a row on the phone.
 * Nothing is stored or sent here.
 */

/** (1) $rows: [confirmed, ready html]. An empty group has no heading. */
function pp208700_split(array $rows,string $wait,string $done): string {
    $o='';foreach([[false,$wait,'w87'],[true,$done,'y87']] as [$ok,$t,$c]){
        $L=array_values(array_filter($rows,static fn($r)=>(bool)$r[0]===$ok));
        if($L)$o.='<h3 class="sp87 '.$c.'">'.$t.' <span>'.count($L).'</span></h3>'.implode('',array_column($L,1));}
    return $o;
}
/** (3) An eye, crossed out when the button hides. */
function pp208700_eye(bool $hide): string {
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>'.($hide?'<path d="M4 4l16 16"/>':'').'</svg>';
}
