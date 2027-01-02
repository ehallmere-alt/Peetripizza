<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.94 — Robinsoni OS, pack 29 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы»).
 *  1 Esitlus partnerile: every benefit and every step has its own icon (also on the slides and on paper).   2 Kalender: the kind of an event is an icon.
 *  3 Aruanne «Miks käive muutus»: icon of the reason, logo of the pizzeria.   4 Tarnijad: logos of the first three, one empty text instead of two.
 *  5 Bränd on the phone: logos as tiles, two in a row.   6 Tervis: icon of what is broken.
 * Nothing is stored or sent here.
 */
const PP209400_ICO=[
    'brand'=>'<path d="M12 3l2.700 5.600 6.100.900-4.400 4.300 1 6.100L12 17l-5.400 2.900 1-6.100L3.200 9.500l6.100-.900z"/>','kogemus'=>'<path d="M4.500 12a7.500 7.500 0 1 0 2.200-5.300L4 9.500M4 4.500v5h5M12 8v4.500l3 2"/>',
    'vork'=>'<circle cx="12" cy="5" r="2.500"/><circle cx="5" cy="18" r="2.500"/><circle cx="19" cy="18" r="2.500"/><path d="M11 7.500 6 15.700M13 7.500l5 8.200M7.500 18h9"/>',
    'saal'=>'<path d="M6 11V4M6 11h5v8M6 11v8M13 9h8M17 9v10M14.500 19h5"/>','menuu'=>'<path d="M12 21 4 6.500c5-3 11-3 16 0z"/><circle cx="10" cy="9.500" r="1.200"/><circle cx="14" cy="11" r="1.200"/><circle cx="12" cy="15" r="1"/>',
    'turundus'=>'<path d="M4 10v4h3l9 5V5L7 10zM19 9.500c1.300 1.300 1.300 3.700 0 5M8 14.500V20h3v-4"/>','pakett'=>'<path d="M4 8l8-4 8 4v9l-8 4-8-4zM4 8l8 4 8-4M12 12v9"/>','raha'=>'<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.500"/>',
    'koht'=>'<path d="M12 21c4.500-5 6.500-8.300 6.500-11.500a6.500 6.500 0 0 0-13 0C5.500 12.700 7.500 16 12 21z"/><circle cx="12" cy="9.500" r="2.300"/>','linnuke'=>'<path d="M5 12.500l4.500 4.500L19 7.500"/>',
    'kampaania'=>'<path d="M4 4h8l8 8-8 8-8-8z"/><circle cx="8.300" cy="8.300" r="1.300"/>','postitus'=>'<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M4.500 16.500 9 12l3 3 3-3 4.500 4.500"/><circle cx="14.500" cy="9" r="1.200"/>',
    'puha'=>'<path d="M4 6h16v14H4zM4 10h16M8 3.500V7M16 3.500V7M12 12.500v5M9.500 15h5"/>','tainas'=>'<ellipse cx="12" cy="14" rx="8" ry="5"/><path d="M8 13c1-1 2-1 3 0M13 15c1-1 2-1 3 0"/>',
    'tellimus'=>'<path d="M6 8h12l-1 12H7zM9 8a3 3 0 0 1 6 0"/>','paev'=>'<path d="M4 6h16v14H4zM4 10h16M8 3.500V7M16 3.500V7"/>','printer'=>'<path d="M7 9V3.500h10V9M7 17.500H4V9.500h16v8h-3M7.500 14h9v6.500h-9z"/>',
    'sait'=>'<circle cx="12" cy="12" r="8.500"/><path d="M3.500 12h17M12 3.500c5 5 5 12 0 17M12 3.500c-5 5-5 12 0 17"/>',
    'liha'=>'<path d="M14.500 4a5.500 5.500 0 0 1 4 9.500c-2 2-5 2-7 1.500L8 18.500M8 18.500a2 2 0 1 1-2.500 2 2 2 0 1 1-2-2.500 2 2 0 0 1 2.500-1.500l3.500-3.500c-.500-2-.500-5 1.500-7A5.500 5.500 0 0 1 14.500 4z"/>',
    'jook'=>'<path d="M10 2.500h4v4l2 3.500v11H8V10l2-3.500zM8 13h8M8 17h8"/>','karp'=>'<path d="M3 10h18v9H3zM3 10l3-5h12l3 5M9 14.500h6"/>',
];
/** Kind of a calendar event => icon. A new kind of pp204200_events() goes here too. */
const PP209400_KIND=['kampaania'=>'kampaania','postitus'=>'postitus','puha'=>'puha','uus'=>'menuu','leping'=>'leping','yleandmine'=>'votmed','avamine'=>'avamine','partner'=>'kohtumine','tainas'=>'tainas'];
/** Words of a benefit or a step => icon, first match wins. The owner writes these lines himself: no match = a tick. */
const PP209400_WORD=[
    'akadeemia|koolitus|väljaõp|õpe'=>'koolitus','kuller|tarne'=>'d','digi|tahvel|tarkvara|köögisüsteem|robinsoni os|äpp|tellimisplatvorm'=>'tahvel','turundus|reklaam'=>'turundus','menüü|pitsa(d|de)?$|toode|tooted'=>'menuu',
    'kogemus'=>'kogemus','võrgustik|restorani'=>'vork','kontseptsioon|interjöör|sisustus'=>'saal','pakett'=>'pakett','bränd|kaubamärk'=>'brand','tutvu|kohtu'=>'kohtumine','leping'=>'leping','koht|ruum|asukoht'=>'koht','avami|avame'=>'avamine','tasu|investeering|raha'=>'raha',
];
function pp209400_ico(string $k): string {
    $p=PP209400_ICO[$k]??PP209100_ICO[$k]??'';
    return $p===''?'':'<svg class="s94" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$p.'</svg>';
}
function pp209400_word(string $title): string {
    $t=mb_strtolower($title,'UTF-8');foreach(PP209400_WORD as $w=>$k)if(preg_match('/'.$w.'/u',$t))return pp209400_ico($k);
    return pp209400_ico('linnuke');
}
function pp209400_kind(string $k): string {return pp209400_ico(PP209400_KIND[$k]??'paev');}
/** The three suppliers of «Lisa need kolm», the same files as in Tooted → Tarnijatele. */
function pp209400_three(): string {
    $o='';foreach(['Nõo','Pepsi','Balbiino'] as $n)$o.=pp201000_logo('',['title'=>$n]);return '<span class="tr94" aria-hidden="true">'.$o.'</span>';
}
/** Esitlus: eight different pizzas, first those most pizzerias sell, half of each brand. Before it was the first eight of the ABC: four cheese pizzas. */
function pp209400_menu(array $byBrand,int $max): array {
    $key=static function(array $r):array{$o=[];foreach($r['rows'] as $x){$t=mb_strtolower(trim((string)$x['i']),'UTF-8');if($t!==''&&!preg_match('/^(pitsa)?(juust|kaste|tomatikaste)$/u',$t))$o[$t]=1;}return $o;};
    $out=[];$left=[];$K=[];$n=max(1,count($byBrand));$i=0;
    foreach($byBrand as $b=>$L){$i++;$lim=(int)round($max*$i/$n);
        foreach(pp20500_sort($L,(string)$b) as $id=>$r){
            if(isset($out[$id]))continue;$k=$key($r);$same=false;
            foreach($K as [$nm,$q])if($nm===mb_strtolower($r['name'],'UTF-8')||($k&&$q&&count(array_intersect_key($k,$q))/count($k+$q)>.4)){$same=true;break;}
            if($same||count($out)>=$lim){$left[$id]=$r;continue;}
            $out[$id]=$r;$K[]=[mb_strtolower($r['name'],'UTF-8'),$k];}}
    return array_slice($out+$left,0,$max,true);
}
