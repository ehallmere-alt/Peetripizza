<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.74 — Robinsoni OS in order (owner 23.12 «Улучшим дизайн os, организуем все», «Го все»).
 *  1 Täna: a pizzeria row = name, status dot, the problem, money (no medal, no 7-day bars, brand logo only for Pappa) — CSS.
 *  2 Tervis lives inside Pitseeriad: an opened row shows Tahvel · Printer · Peetri sait (· Wolt) in words;
 *    the server lines (free space, program files, data folder) are in Seaded → Andmed. ?v=tervis still opens.
 *  3 Names: the first Seaded sub-tab is «Üldine»; «Lülitid kõrvuti» and «Muudatused» are a Seaded section («Lülitid»).
 *  4 One look: white cards, one fold style, small status dots (CSS).
 *  5 Numbers without repeats: the forecast is written once (header), no «0» over an empty dot; Aruanne tiles in one row on the phone.
 *  6 Calm empty screens: «Kaebusi pole» in one line; the «Lisa näidised» buttons are together in Seaded → Andmed.
 * Nothing is deleted: the old blocks stay behind $org67 === false or are only hidden by CSS.
 */

/** (2) The Tervis lines of one pizzeria for its opened row in Pitseeriad (same words as the Tervis page). '' when idle. */
function pp19740_health(int $id,array $point,DateTimeImmutable $nowT): string {
    try{$r=pp19440_row($id,$point,$nowT);}catch(Throwable $e){return '';}
    if($r['idle'])return '';
    $L=['tahvel'=>'Tahvel','printer'=>'Printer','sait'=>'Peetri sait','wolt'=>'Wolt'];$h='htmlspecialchars';
    $o='<ul class="tv74" aria-label="Tervis">';
    foreach($r['parts'] as $k=>$x){if($k==='wolt'&&$x[0]==='off')continue;
        $o.='<li class="'.$h($x[0],ENT_QUOTES).'"><i aria-hidden="true"></i><b>'.$L[$k].'</b><span>'.$h($x[1],ENT_QUOTES).'</span></li>';}
    if($r['errors'])$o.='<li class="'.($r['errors']>=20?'warn':'off').'"><i aria-hidden="true"></i><b>Vead</b><span>Köögi tahvli vead (24 h): '.(int)$r['errors'].'</span></li>';
    return $o.'</ul>';
}

/** (2) Server lines for Seaded → Andmed (were at the bottom of Tervis). Owner only. */
function pp19740_server_html(): string {
    try{$S=pp19440_server(time());}catch(Throwable $e){return '';}
    $gb=static fn(int $b):string=>number_format($b/1073741824,1,',','').' GB';
    $rows=[
        [$S['free']!==null&&$S['free']<200*1048576?'warn':'ok','Server',$S['free']!==null?'Vaba ruumi '.$gb($S['free']):'Vaba ruumi ei õnnestunud lugeda'],
        [$S['files_bad']?'warn':'ok','Programmi failid',$S['files_ok']===null?'Kontrollfail puudub':($S['files_bad']?$S['files_bad'].' faili ei klapi: uuenda serverit uuesti':'Kõik korras')],
        [!$S['writable']||$S['near']?'warn':'ok','Andmekaust',!$S['writable']?'Andmekausta ei saa kirjutada':($S['near']?'Mõni andmefail on mahupiiri lähedal':'Korras')],
    ];
    $o='<h3 class="h3 h74">Server</h3><ul class="tv74 srv74">';
    foreach($rows as [$c,$b,$t])$o.='<li class="'.$c.'"><i aria-hidden="true"></i><b>'.$b.'</b><span>'.htmlspecialchars($t,ENT_QUOTES).'</span></li>';
    return $o.'</ul>';
}

/** (6) Example data for a demo, in one place (Seaded → Andmed). The same forms the Kaebused and Frantsiis pages had. */
function pp19740_demo_html(string $csrf): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES);
    $kb=false;try{foreach(pp19530_all() as $t)if(!empty($t['demo'])){$kb=true;break;}}catch(Throwable $x){}
    $fr=false;try{$fr=pp19280_has_demo();}catch(Throwable $x){}
    $o='<h3 class="h3 h74">Näidised</h3><p class="muted74">Näitamiseks: näidised on märgitud «Näidis» ja neid saab ühe nupuga eemaldada.</p><ul class="demo74">'.pp20600_row($csrf);
    $o.='<li><span><b>Kaebused</b><small>'.($kb?'3 näidiskaebust on sees':'3 näidiskaebust').'</small></span><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="'.($kb?'kb-demo-del':'kb-demo-add').'"><button type="submit">'.($kb?'Eemalda':'Lisa').'</button></form></li>';
    $o.='<li><span><b>Frantsiis ja retseptid</b><small>'.($fr?'Näidised on sees':'Bränd, retseptid, koolitus, lepingud').'</small></span><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="'.($fr?'fr-demo-del':'fr-demo-add').'">'.($fr?'<input type="hidden" name="sure" value="1">':'').'<button type="submit">'.($fr?'Eemalda':'Lisa').'</button></form></li>';
    return $o.'</ul>';
}

/** (3) Seaded → Lülitid: every switch of every pizzeria side by side + who changed what (was under the Pitseeriad list).
 *  Same markup and ids (#lulitid, #muudatused) as 19.10, opened by default inside its own section. */
function pp19740_switches_html(array $ids,callable $nameOf,DateTimeZone $tz): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES);
    $hm=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('j.n H:i');
    $o='<div class="t19100 t74"><details class="lt19100" id="lulitid" open><summary>Lülitid kõrvuti</summary><div class="sc19100"><table><thead><tr><th scope="col">Pitseeria</th>';
    foreach(PP19100_SW as $v)$o.='<th scope="col">'.$e($v).'</th>';
    $o.='</tr></thead><tbody>';
    foreach($ids as $id){$id=(int)$id;$sw=pp1843_switches($id);
        $o.='<tr><th scope="row"><a href="?v=kohad&amp;open='.$id.'#s70'.$id.'">'.$e($nameOf($id)).'</a></th>';
        foreach(PP19100_SW as $k=>$v)$o.='<td data-l="'.$e($v).'" class="'.($sw[$k]?'y19100':'n19100').'"><span aria-hidden="true">'.($sw[$k]?'●':'·').'</span><span class="sr">'.($sw[$k]?'sees':'väljas').'</span></td>';
        $o.='</tr>';}
    $o.='</tbody></table></div>'.(function_exists('pp20200_switch_list')?pp20200_switch_list($ids,$nameOf):'').'</details><details class="mu19100" id="muudatused" open><summary>Muudatused</summary>';
    $mu=pp19100_read(null,40);
    if($mu){$o.='<ul>';foreach($mu as $r)$o.='<li><span class="t">'.$e($hm((int)$r['t'])).'</span><span>'.($r['id']?'<b>'.$e($nameOf((int)$r['id'])).'</b> · ':'').$e(pp19100_text($r)).'</span><small>'.($r['by']==='köök'?'köök':'omanik').'</small></li>';$o.='</ul>';}
    else $o.='<p class="muted70">30 päeva jooksul muudatusi pole.</p>';
    return $o.'</details></div>';
}

/** (3) «N / M sees» for the Lülitid line in the Seaded menu. */
function pp19740_switch_count(array $ids): string {
    $on=0;$all=0;foreach($ids as $id){$sw=pp1843_switches((int)$id);foreach(PP19100_SW as $k=>$_){$all++;if(!empty($sw[$k]))$on++;}}
    return $all?$on.' / '.$all.' sees':'pitseeriaid pole';
}
