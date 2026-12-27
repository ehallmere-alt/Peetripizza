<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.91 — Robinsoni OS, pack 28 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы»).
 *  1 Pitseeriad, opened pizzeria: icons by the parts and on the buttons.   2 Kuu aruanne on the screen: photos of the pizzas, logos, icons (not on paper).
 *  3 Hinnad: parts of the page one tap away, photos of the drinks.   4 Teekond, Eksam, Üleandmine: the way in four or five pictures.
 *  5 Standardite raamat: icons by what is still missing.   6 Tervis: icons on the last list and on Proovitšekk.
 * Nothing is stored or sent here.
 */
const PP209100_ICO=[
    'kook'=>'<path d="M7 11a4 4 0 0 1-.500-7.900A5 5 0 0 1 12 2.500a5 5 0 0 1 5.500.600A4 4 0 0 1 17 11v6H7zM7 20.500h10"/>','tahvel'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 16h4"/>',
    'loeb'=>'<path d="M7 18a4 4 0 0 1-.500-8A6 6 0 0 1 18 9.500a4.300 4.300 0 0 1-.500 8.500"/><path d="M12 11v8M9 16.500l3 3 3-3"/>','lulitid'=>'<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'varskenda'=>'<path d="M19.500 12a7.500 7.500 0 1 1-2.200-5.300L20 9.500M20 4.500v5h-5"/>','tsekk'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9.500 8h5M9.500 12h5"/>',
    'valja'=>'<path d="M14 4H6v16h8M11 12h10M17.500 8.500 21 12l-3.500 3.500"/>','seadmed'=>'<rect x="3" y="4" width="12" height="10" rx="1.500"/><rect x="13" y="9" width="8" height="12" rx="1.500"/>',
    'qr'=>'<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2"/>','ooteaeg'=>'<circle cx="12" cy="13" r="8"/><path d="M12 8.500V13l3 2M9.500 2.500h5"/>',
    'k'=>'<path d="M5 9h14l-1 11H6zM9 9V7a3 3 0 0 1 6 0v2"/>','d'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.500" r="1.700"/><circle cx="17" cy="17.500" r="1.700"/>','h'=>'<circle cx="12" cy="12" r="5.500"/><path d="M3 5v5M3 10v9M21 5c-1.500 1-2 3-2 6h2v8"/>',
    'avaldus'=>'<path d="M6 3h9l3 3v15H6z"/><path d="M9 10h6M9 14h6"/>','kohtumine'=>'<circle cx="8" cy="9" r="3"/><circle cx="16" cy="9" r="3"/><path d="M2.500 19c.500-3 2.500-4.500 5.500-4.500s4 1 4 1 1-1 4-1 5 1.500 5.500 4.500"/>',
    'leping'=>'<path d="M6 3h12v18H6z"/><path d="M9 8h6M9 11.500h6M9 17c1.500-2 2.500-2 3 0 .800-1.500 1.800-1.500 3-.500"/>','koolitus'=>'<path d="M2.500 9.500 12 5l9.500 4.500L12 14z"/><path d="M6.500 11.500V16c3 2.500 8 2.500 11 0v-4.500"/>','avamine'=>'<path d="M4 10h16l-1.500-5h-13zM5.500 10v10h13V10M10 20v-6h4v6"/>',
    'loe'=>'<path d="M12 6c-2-1.500-5-2-8-1.500V18c3-.500 6 0 8 1.500 2-1.500 5-2 8-1.500V4.500C17 4 14 4.500 12 6zM12 6v13.500"/>','vasta'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.500h6V4M8.500 13l2.500 2.500 4.500-5"/>','tunnistus'=>'<circle cx="12" cy="9" r="5.500"/><path d="M8.500 13.500 7 21l5-2.500 5 2.500-1.500-7.500"/>',
    'votmed'=>'<circle cx="8" cy="8" r="4.500"/><path d="M11.500 11.500 20 20M16 16l2.500-2.500"/>','lukk'=>'<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>','kontroll'=>'<circle cx="12" cy="12" r="9"/><path d="M8 12.500l3 3 5.500-6"/>',
    'grammid'=>'<path d="M5 9h14l1.500 11h-17zM8 9a4 4 0 0 1 8 0M12 13v3"/>','riided'=>'<path d="M8 4 3 7l2 4 2-1v10h10V10l2 1 2-4-5-3c-1 2-7 2-8 0z"/>','reeglid'=>'<path d="M9 6h11M9 12h11M9 18h11M4 6l1 1 1.500-2M4 12l1 1 1.500-2M4 18l1 1 1.500-2"/>',
    'bolt'=>'<path d="M13 2.500 5 13.500h6l-1 8 8-11h-6z"/>','server'=>'<rect x="4" y="4" width="16" height="7" rx="1.500"/><rect x="4" y="13" width="16" height="7" rx="1.500"/><path d="M7.500 7.500h.1M7.500 16.500h.1"/>','failid'=>'<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M13.500 5l-3 14"/>',
    'andmed'=>'<ellipse cx="12" cy="6" rx="7.500" ry="3"/><path d="M4.500 6v12c0 1.600 3.300 3 7.500 3s7.500-1.400 7.500-3V6M4.500 12c0 1.600 3.300 3 7.500 3s7.500-1.400 7.500-3"/>',
];
function pp209100_ico(string $k): string {
    return isset(PP209100_ICO[$k])?'<svg class="s91" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.PP209100_ICO[$k].'</svg>':'';
}
/** (4) What happens, in order: [[icon, word], …]. */
function pp209100_steps(array $L): string {
    $o='<ol class="st91">';foreach($L as [$k,$t])$o.='<li><i class="ic76" aria-hidden="true">'.pp209100_ico($k).'</i><span>'.$t.'</span></li>';return $o.'</ol>';
}
/** (3) A drink or a dish: its own photo or nothing. */
function pp209100_photo(string $name,string $brand): string {$p=pp207000_pic($name,[$brand]);return str_contains($p,'<img')?$p:'';}
/** (5) Icon by the link of ppfr_book_missing(). */
function pp209100_book(string $l): string {
    foreach(['v=grammid'=>'grammid','s=koolitus'=>'koolitus','#r43-valimus'=>'avamine','#r43-riided'=>'riided','#r43-vorm'=>'riided'] as $x=>$k)if(str_contains($l,$x))return pp209100_ico($k);
    return pp209100_ico('reeglid');
}
