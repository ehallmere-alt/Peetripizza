<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.2 — Robinsoni OS, pack 3 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Login: one calm green page, «Näita» shows the typed password (os-login-v20200.js).
 *  2 Seaded → Andmed on the phone: one block per line of the table, nothing cut off (CSS only).
 *  3 Seaded → Lülitid on the phone: one row per switch «6 / 6», names only where it is not the same everywhere.
 *  4 Seaded → SMS: no counters and no empty «Viimased» before the account is set up.
 *  5 Frantsiis pages: the header names the page (Lepingud, Koolitus …), the green block no longer repeats it.
 *  6 Retseptid: recipes first, «Pildista neid» after; Bränd: one line instead of «Juhatajat pole» for every pizzeria.
 * Reads only our own files. Nothing goes to peetripizza.ee.
 */

/** (3) One row per switch; a name opens that pizzeria's settings. Shown on the phone, the computer keeps the table. */
function pp20200_switch_list(array $ids,callable $nameOf): string {
    if(!$ids)return '';
    $sw=[];foreach($ids as $id)$sw[(int)$id]=pp1843_switches((int)$id);
    $n=count($sw);$o='<ul class="sl202">';
    foreach(PP19100_SW as $k=>$label){
        $on=array_keys(array_filter($sw,static fn($s)=>!empty($s[$k])));$c=count($on);$n=count(array_filter(array_keys($sw),static fn($i)=>pp217300_sw((int)$i,$k,$sw[$i])));if(!$n)continue; // v21.0.73
        $o.='<li class="'.($c===$n?'all':($c?'some':'no')).'"><b>'.pp1861_e($label).'</b><span>'.($c===0?'väljas':($c===$n?($n>1?'kõigis sees':'sees'):$c.' / '.$n.' sees')).'</span>';
        if($c&&$c<$n){$o.='<p>';foreach($on as $id)$o.='<a href="?v=kohad&amp;open='.$id.'#s70'.$id.'">'.pp1861_e($nameOf($id)).'</a>';$o.='</p>';}
        $o.='</li>';
    }
    return $o.'</ul><p class="sl202h">Muuda: <a href="?v=kohad">Pitseeriad</a>, vali pitseeria, siis Seaded.</p>';
}

/** (5) Header name of a Frantsiis section page, '' = keep the usual one. */
function pp20200_fr_title(string $view,string $sec): string {
    return $view==='fr'&&isset(PP19280_SECTIONS[$sec])?(string)PP19280_SECTIONS[$sec]['t']:'';
}
