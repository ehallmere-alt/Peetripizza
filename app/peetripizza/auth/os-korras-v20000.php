<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.0 — Robinsoni OS, pack 1 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Täna: a pizzeria = one even line on the computer, two short lines on the phone (CSS only).
 *  2 Täna chart: even steps on the left (0 50 100 …, was 63 125 188).
 *  3 Pizzeria page: no second list of the same 7 days, reviews short (low marks named), two columns on the computer.
 *  4 Pitseeriad: a dot by the name, words only when something is wrong; the opened row without holes.
 *  5 Tainas: «Kui palju tellida» first and readable on the phone.
 *  6 Page names, «Mida müüme» was blank without a product list, Kaebused with nothing yet, «Valmis 6.01?» shows what is missing.
 * Reads only our own files. Nothing goes to peetripizza.ee. No customer data beyond the review name already shown.
 */

/** (4) Pitseeriad row: only the parts that need a look and are not already written under the name ($why). '' = all fine. */
function pp20000_health_line(int $id,array $point,DateTimeImmutable $nowT,bool $why): string {
    try{$r=pp19440_row($id,$point,$nowT);}catch(Throwable $e){return '';}
    if($r['idle'])return '';
    $o='';
    foreach(['tahvel'=>'Tahvel','printer'=>'Printer','sait'=>'Koduleht'] as $k=>$lbl){
        $x=$r['parts'][$k]??null;if(!$x||$x[0]!=='warn'||($why&&$k!=='sait'))continue;
        $o.='<li class="warn"><i aria-hidden="true"></i>'.$lbl.': '.pp1861_e($x[1]).'</li>';}
    return $o===''?'':'<ul class="hl67" aria-label="Tervis">'.$o.'</ul>';
}

/** (3) One review in one or two lines: mark, name, order, date; the comment; only the marks under 4. */
function pp20000_review(array $rv,DateTimeZone $tz): string {
    $e='pp1861_e';$avg=(float)$rv['avg'];$dt=new DateTimeImmutable($rv['d'].' 12:00',$tz);
    $low=[];foreach(['t'=>'Maitse','s'=>'Teenindus','p'=>'Tellimine'] as $k=>$l)if($rv[$k]!==null&&(float)$rv[$k]<4)$low[]=$l.' '.number_format((float)$rv[$k],1,',','');
    return '<li class="'.($avg<4?'lo20':'').'"><b class="m20">'.$e(number_format($avg,1,',','')).'<i aria-hidden="true">★</i></b><div><p><b>'.$e(($rv['w']??'')!==''?$rv['w']:'Klient').'</b><small>'.($rv['n']!==''?'#'.$e($rv['n']).', ':'').$e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n')).'</small></p>'
        .($rv['c']!==''?'<q>'.$e($rv['c']).'</q>':'').($low?'<em>'.$e(implode(', ',$low)).'</em>':'').'</div></li>';
}

/** (3) The list: three newest, the rest behind one line. */
function pp20000_reviews(array $list,DateTimeZone $tz): string {
    $show=array_slice($list,0,3);$rest=array_slice($list,3);
    $o='<ul class="rv20">';foreach($show as $rv)$o.=pp20000_review($rv,$tz);$o.='</ul>';
    if($rest){$o.='<details class="rm20" id="hinded20"><summary>Veel '.count($rest).'</summary><ul class="rv20">';foreach($rest as $rv)$o.=pp20000_review($rv,$tz);$o.='</ul></details>';}
    return $o;
}
