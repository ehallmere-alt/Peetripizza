<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.76 — Robinsoni OS, pack 21: the pages that were still only words (owner 26.12 «Добавь или иконки или эскизы а то не понятно что где»).
 *  1 Kalender on the phone: the month as a grid, a tap goes to the day in the list.  2 Photos in the lists of a pizzeria and on Suur ekraan.
 *  3 Lülitite kontroll: one short row with an icon per switch.  4 Frantsiis: rows on the phone, its own icons.
 *  5 Küsimused: an icon by every question.  6 Seaded: «Raske olukord» and the help have different icons.
 */
const PP207600_ICO=[
    // switches of PP203200_TEST
    'status'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.500h6V4M8.5 13l2.500 2.500 4.5-5"/>','wait'=>'<circle cx="12" cy="13" r="8"/><path d="M12 8.500V13l3 2M9.5 2.500h5"/>',
    'wolt'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17" cy="17.5" r="1.7"/>','pause'=>'<circle cx="12" cy="12" r="9"/><path d="M10 8.500v7M14 8.500v7"/>',
    'reopen'=>'<path d="M19.500 12a7.500 7.500 0 1 1-2.200-5.300L20 9.500M20 4.500v5h-5"/>','otsas'=>'<circle cx="12" cy="12" r="9"/><path d="M5.700 5.700l12.600 12.600"/>',
    'dough'=>'<ellipse cx="12" cy="13" rx="8.5" ry="6"/><path d="M8 12c1-1 2-1 3 0M13 14c1-1 2-1 3 0"/>','bonus'=>'<circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18M5.600 5.600l12.800 12.800M18.400 5.600 5.600 18.400"/>',
    'notify'=>'<path d="M4 5h16v11H10l-4 4v-4H4z"/><path d="M8 9h8M8 12h5"/>','ossend'=>'<path d="M7 18a4 4 0 0 1-.5-8A6 6 0 0 1 18 9.500a4.300 4.300 0 0 1-.5 8.500"/><path d="M12 20v-8M9 15l3-3 3 3"/>',
    // questions of PP205500_Q
    'gluteen'=>'<path d="M12 21V9M12 14c-3 0-4.500-1.500-4.500-4.500 3 0 4.500 1.500 4.500 4.500zM12 14c3 0 4.500-1.500 4.500-4.500-3 0-4.500 1.500-4.500 4.500zM12 9c-2-1.500-2-4 0-6 2 2 2 4.500 0 6z"/><path d="M4 4l16 16"/>','allergeen'=>'<path d="M12 4 21 20H3z"/><path d="M12 10v4.500M12 17v.1"/>',
    'boonus'=>'<path d="M4 9h16v4H4zM6 13v8h12v-8M12 9v12M12 9C9 9 7 7.500 7.500 5.500S11 4 12 9c1-5 4-5.500 4.500-3.500S15 9 12 9z"/>','makse'=>'<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10.500h18M7 15h4"/>',
    'kuller'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17" cy="17.5" r="1.7"/>','ette'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.500 2"/>',
    'muuda'=>'<path d="M4 20l1-4L16 5l3 3L8 19z"/><path d="M14 7l3 3"/>','soodus'=>'<path d="M6 18 18 6"/><circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>',
];
/** Icon in its square; '' for a key without a drawing. */
function pp207600_ico(string $k): string {
    return isset(PP207600_ICO[$k])?'<i class="ic76" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false">'.PP207600_ICO[$k].'</svg></i>':'';
}
/** The month for the phone. $G = events of the whole grid ($g0..$g1), $m = Y-m. A day of the month with a plan is a link to its line in the list. */
function pp207600_month(array $G,DateTimeImmutable $g0,DateTimeImmutable $g1,string $m,string $today): string {
    $o='<div class="mg76"><div class="wd76" aria-hidden="true">';for($i=1;$i<=7;$i++)$o.='<span>'.PP1861_WD[$i].'</span>';$o.='</div><ol>';
    for($d=$g0;$d<=$g1;$d=$d->modify('+1 day')){$k=$d->format('Y-m-d');$in=$d->format('Y-m')===$m;$K=[];$to='';
        if($in)foreach($G as $x)if($x['a']<=$k&&$x['b']>=$k){$K[$x['k']]=1;if($to==='')$to=max($x['a'],$m.'-01');} // a campaign stands in the list on its first day
        $c=trim(($in?'':'out76').($k===$today?' tn76':($in&&$k<$today?' old76':'')).($in&&pp204200_dough($k)?' dg76':''));
        $t='<time datetime="'.$k.'">'.(int)$d->format('j').'</time><span class="ds76">';foreach(array_slice(array_keys($K),0,3) as $q)$t.='<b class="k-'.$q.'"><i></i></b>';$t.='</span>';
        if($K)$t.='<span class="sr42">'.implode(', ',array_map(static fn($q)=>PP204200_KIND[$q],array_keys($K))).'</span>';
        $o.='<li'.($c!==''?' class="'.$c.'"':'').'>'.($to!==''?'<a href="#p-'.$to.'">'.$t.'</a>':'<span>'.$t.'</span>').'</li>';}
    return $o.'</ol></div>';
}
