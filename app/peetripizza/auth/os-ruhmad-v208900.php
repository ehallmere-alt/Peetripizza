<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.89 — Robinsoni OS, pack 27 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы»).
 *  1 Allergeenid: three groups, what is the same for many pizzas is said once in the heading.   2 Grammid on the phone: the size stands in the empty cell.
 *  3 Kirjad: an icon by every letter, drafts and confirmed under two headings; Uue pitseeria pakk: pictures of what is in it.
 *  4 Frantsiis: the suppliers are «Tarnijad»; logos by the pizzerias of a partner.
 *  5 Päeva pilt, Aasta pilt: even buttons with icons, a way back.   6 Tellimus trükikojale: a small poster by every campaign.
 * Nothing is stored or sent here.
 */
const PP208900_ICO=[
    // letters of PPFA_LET
    'tere'=>'<path d="M4 11 12 4l8 7"/><path d="M6 10v10h12V10"/><path d="M12 17.500c-2-1.300-3-2.300-3-3.500a1.500 1.500 0 0 1 3-.4 1.500 1.500 0 0 1 3 .4c0 1.200-1 2.200-3 3.500z"/>',
    'arve'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9.500 8h5M9.500 12h5"/>',
    'kontroll'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.500h6V4M8.500 13l2.500 2.500 4.500-5"/>',
    'kampaania'=>'<path d="M4 4h8l8 8-8 8-8-8z"/><circle cx="8.500" cy="8.500" r="1.300"/>',
    'hind'=>'<circle cx="12" cy="12" r="9"/><path d="M15.500 8.500a4.500 4.500 0 1 0 0 7M7.500 11h5M7.500 13.500h5"/>',
    'onnitlus'=>'<path d="M4 9h16v4H4zM6 13v8h12v-8M12 9v12M12 9C9 9 7 7.500 7.500 5.500S11 4 12 9c1-5 4-5.500 4.500-3.500S15 9 12 9z"/>',
    // buttons
    'salvesta'=>'<path d="M12 4v11M7.500 11l4.500 4.500 4.500-4.500M5 20h14"/>','jaga'=>'<path d="M12 15V4M8 7.500 12 4l4 3.500M6 11H5v9h14v-9h-1"/>',
    'post'=>'<rect x="6" y="3" width="12" height="18" rx="2"/>','lai'=>'<rect x="3" y="6" width="18" height="12" rx="2"/>',
];
function pp208900_svg(string $k): string {return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.PP208900_ICO[$k].'</svg>';}
/** (1, 3) A list under a heading with its number; '' for an empty one. */
function pp208900_group(string $title,int $n,string $li,string $cl='',string $why=''): string {
    return $n?'<h3 class="sp89'.($cl!==''?' '.$cl:'').'">'.$title.' <span>'.$n.'</span></h3>'.($why!==''?'<p class="sw89">'.$why.'</p>':'').'<ul>'.$li.'</ul>':'';
}
/** (6) The poster of a campaign: the colour of the brand and its pizza. */
function pp208900_poster(string $brand,string $pic): string {
    return '<i class="im64 mp89 '.($brand==='pappa'?'pappa':'peetri').'"><span>'.($pic!==''&&isset(PP1883_PIZZAS[$pic])?'<img src="../assets/reel-v1883/'.$pic.'.webp" alt="" loading="lazy" decoding="async">':'<img class="lo89" src="../assets/brand-'.($brand==='pappa'?'pappa':'peetri').'-v1895.png" alt="">').'</span></i>';
}
