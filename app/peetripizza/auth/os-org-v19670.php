<?php
/* Peetri Pizza v19.67 — Robinsoni OS in order (owner 20.12 «Организуем админку», «чтоб не стыдно было», «Все»).
   1 menu of five: Täna · Aruanne · Pitseeriad · Kaebused · Seaded; Tooted, Tainas, Tervis live under Pitseeriad, Frantsiis
     under Seaded, each group has one small row of sub-tabs. Old links (?v=tooted, ?v=tervis, ?v=veel …) keep working.
   2 Täna: money and pizzerias first, Meelespea under them; the «Veel» folds moved to their own tabs.
   3 Aruanne: one period, one comparison (the previous period of the same length).
   4 Pitseeriad: Tahvel · Printer · Sait of every pizzeria in its row, opening hours under the list.
   Nothing is deleted: the old blocks stay in omanik.php behind $org67 === false. */

/** Menu group of a view (the tab that is lit). */
function pp19670_group(string $view,bool $mgr): string {
    static $G=['punktid'=>['punktid','koht','ekraan','kalender','paevapilt'],'aruanne'=>['aruanne','kuu','excel','aasta'],
        'tooted'=>['tooted','toode','retseptid','retsept','rc-img','kampaaniad','plakat','trykised','ekraanid','kkk','hinnad','grammid','allergeenid','ost'],'kohad'=>['kohad','koduleht','tainas','tervis','muuk','uus'],'kaebused'=>['kaebused','kaebus'],
        'pitseeriad'=>['pitseeriad','video','frantsiis','fr','fr-file','brand','menuu','esitlus','veel','arved','kontroll','teekond','eksam','raamat','kaart','yleandmine','votjad']];
    foreach($G as $k=>$vs)if(in_array($view,$vs,true))return $mgr&&$k==='pitseeriad'?'frantsiis':$k;
    return 'punktid';
}

/** The five main tabs (v20.30: Täna, Aruanne, Menüü, Pitseeriad, Seaded; a Juhataja has no Seaded: his fifth tab is Frantsiis). Labels come from omanik.php ($tabs). */
function pp19670_tabs(array $tabs,bool $mgr): array {
    $o=[];foreach(['punktid','aruanne','tooted','kohad'] as $k)if(isset($tabs[$k]))$o[$k]=$tabs[$k];
    if(isset($o['tooted']))$o['tooted']='Menüü'; // v20.30 (1): Tooted, Retseptid, Kampaaniad, Hinnad; Kaebused opens from the bell
    if($mgr)$o['frantsiis']='Frantsiis';elseif(isset($tabs['pitseeriad']))$o['pitseeriad']=$tabs['pitseeriad'];
    return $o;
}

function pp19670_icon(string $k): string {
    if($k==='kaebused')return PP19530_TAB_ICON;
    if($k==='frantsiis')return PP19280_TAB_ICON;
    if($k==='kohad')return pp202800_sub_ico('kohad'); // v20.30 (3): a shop, not a monitor
    return PP1881_TAB_ICONS[$k]??PP1894_TAB_ICONS[$k]??'';
}

/** Main menu: same markup as before (nav.tabs > a > svg + span), new class names so the old «hide on the phone» rules
 *  (tab-kaebused, tab-frantsiis, tab-tainas …) can not touch it. */
function pp19670_nav(array $tabs,string $view,bool $mgr): string {
    $g=pp19670_group($view,$mgr);
    $o='<nav class="tabs tabs67" aria-label="Vaated">';
    foreach($tabs as $k=>$label)$o.='<a href="?v='.$k.'" class="t67 t67-'.$k.'"'.($k===$g?' aria-current="page"':'').'>'.pp19670_icon($k).'<span>'.$label.'</span></a>';
    return $o.'</nav>';
}

/** Small sub-tabs under the header for the groups that hold more than one page. '' for the rest. */
function pp19670_subnav(string $view,bool $mgr): string {
    $g=pp19670_group($view,$mgr);
    // v19.74 (2)(3): Tervis is inside the Pitseeriad rows (?v=tervis still opens, lit as Pitseeriad); the first Seaded sub-tab is «Üldine»
    if($g==='kohad')$S=['kohad'=>['Pitseeriad',['kohad','muuk','tervis','uus']],'koduleht'=>['Koduleht',['koduleht']],'tainas'=>['Tainas',['tainas']]];
    elseif($g==='tooted')$S=['tooted'=>['Tooted',['tooted','toode','ost']],'retseptid'=>['Retseptid',['retseptid','retsept','grammid','allergeenid']],'kampaaniad'=>['Kampaaniad',['kampaaniad','plakat','trykised','ekraanid','kkk']],'hinnad'=>['Hinnad',['hinnad']]]; // v20.30
    elseif($g==='pitseeriad'&&!$mgr)$S=['pitseeriad'=>['Üldine',['pitseeriad','video','veel','kontroll']],'frantsiis'=>['Frantsiis',['frantsiis','fr','brand','menuu','esitlus','arved','teekond','eksam','raamat','kaart','yleandmine','votjad']]];
    else return '';
    $o='<nav class="sub67"'.(count($S)>3?' data-five95':'').' aria-label="Alamvaated">';
    foreach($S as $k=>[$label,$vs])$o.='<a href="?v='.$k.'"'.(in_array($view,$vs,true)?' aria-current="page"':'').'>'.pp202800_sub_ico($k).'<span>'.$label.'</span></a>';
    return $o.'</nav>';
}

/** v19.67 (4): Tahvel · Printer · Sait in one line for a Pitseeriad row (same words as Tervis). */
function pp19670_health_line(int $id,array $point,DateTimeImmutable $nowT): string {
    try{$r=pp19440_row($id,$point,$nowT);}catch(Throwable $e){return '';}
    if($r['idle'])return '';
    $L=['tahvel'=>'Tahvel','printer'=>'Printer','sait'=>'Sait'];
    $o='<ul class="hl67" aria-label="Tervis">';
    foreach($L as $k=>$lbl){$x=$r['parts'][$k]??null;if(!$x)continue;
        $o.='<li class="'.htmlspecialchars($x[0],ENT_QUOTES).'" title="'.htmlspecialchars($x[1],ENT_QUOTES).'"><i aria-hidden="true"></i>'.$lbl.'<span class="sr">: '.htmlspecialchars($x[1],ENT_QUOTES).'</span></li>';}
    return $o.'</ul>';
}

/** v19.67 (4): opening hours of every pizzeria (was the «Lahtiolekuajad» fold on Täna), for the bottom of Pitseeriad. */
function pp19670_hours(array $ids,callable $nameOf,callable $brandChip,DateTimeImmutable $nowT): string {
    try{$rows=pp1847_site_rows()['rows']??[];}catch(Throwable $e){return '';}
    $todayN=(int)$nowT->format('N');$H=[];
    foreach($ids as $id){$r=$rows[(string)$id]??null;if($r)$H[$id]=['w'=>pp1881m_week_hours((array)$r['hours']),'closed'=>!empty($r['closed'])];}
    if(!$H)return '';
    $closed=0;foreach($H as $h)if($h['closed']||($h['w'][$todayN]??null)==='kinni')$closed++;
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES);
    $o='<details class="panel wide daystable fold81 aj67" id="ajad81"><summary><h2>'.pp1895_ico('clock').'Lahtiolekuajad</h2><span>'.($closed?'<b class="no71">täna '.$closed.' kinni</b>':'').'</span></summary>';
    $o.='<div class="tablewrap"><table class="report hrs81"><thead><tr><th>Pitseeria</th>';
    for($d=1;$d<=7;$d++)$o.='<th class="'.($d===$todayN?'today81':'').'">'.PP1861_WD[$d].'</th>';
    $o.='</tr></thead><tbody>';
    foreach($H as $id=>$h){$o.='<tr><th>'.$brandChip($id).$e($nameOf($id)).($h['closed']?' <b class="no71">ajutiselt suletud</b>':'').'</th>';
        for($d=1;$d<=7;$d++){$v=$h['w'][$d];$o98=pp1898_label(pp1898_point($id)[$d]??null);
            $o.='<td data-l="'.PP1861_WD[$d].'" class="'.($d===$todayN?'today81':'').($v==='kinni'||$o98==='kinni'?' off81h':'').'">'.($v===null?'—':$e($v)).($o98!==null?'<small class="os98">OS '.$e($o98).'</small>':'').'</td>';}
        $o.='</tr>';}
    return $o.'</tbody></table></div></details>';
}
