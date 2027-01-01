<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.10 — Robinsoni OS, pack 9 of owner 24.12 («Продолжаем улучшать»): what helps the owner to decide, and a screen to show.
 *  1 Suur ekraan (?v=ekraan): today's numbers for a TV or a projector, follows live, can be shown without money.
 *  2 Täna → «Päeva kokkuvõte»: a ready text to copy or share. Before 10:00 it is about yesterday. Nothing is sent by us.
 *  3 «Miks käive muutus» was here until 21.0.9 (owner 27.12: «уберем»).
 *  4 Omahind → «Mis siis, kui hind muutub»: € per pizza → money in 28 days and how much sales may fall.
 *  5 Pizzeria page → «Mitu inimest köögis»: pizzas an hour of the last 28 full days divided by what one person makes.
 *  6 Pitseeriad → «Pühad»: Estonian holidays of the next 14 days with the hours the site shows and the dough order days.
 * Reads only our own totals (auth/owner-v1861.php). Stores nothing, sends nothing. No customer data.
 */
require_once __DIR__.'/os-pyhad-v212700.php'; // v21.0.27
function pp201000_e($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp201000_n(int|float $n): string {return number_format((float)$n,0,',',' ');}
/** «+120 €» / «−120 €», whole euros. */
function pp201000_d(float $cents): string {$v=(int)round($cents/100);return ($v>0?'+':($v<0?'−':'')).number_format(abs($v),0,',',' ').' €';}
function pp201000_day(DateTimeImmutable $d): string {return PP1861_WD[(int)$d->format('N')].' '.$d->format('j.n');}

/* ---------- 1 Suur ekraan ---------- */
function pp201000_screen(array $c): string {
    $e='pp201000_e';$now=$c['now'];$raha=($_GET['raha']??'')!=='0';
    $day=$now->format('Y-m-d');$next=$now->modify('+1 day')->format('Y-m-d');$b0=$now->modify('-7 days')->format('Y-m-d');$b1=$now->modify('-6 days')->format('Y-m-d');
    $T=pp1861_empty();$B=pp1861_empty();$R=[];
    foreach($c['ids'] as $id){$t=pp1861_sum($c['pts'][$id]['days'],$day,$next);$T=pp1861_merge($T,$t);$B=pp1861_merge($B,pp1861_sum($c['pts'][$id]['days'],$b0,$b1));if($t['n']>0)$R[$id]=$raha?$t['m']:$t['n'];}
    // v21.0.13: before the first order of the day the lists show yesterday, and say so
    $eile=false;if($T['n']<=0){$Y=pp1861_empty();$RY=[];$y0=$now->modify('-1 day')->format('Y-m-d');foreach($c['ids'] as $id){$t=pp1861_sum($c['pts'][$id]['days'],$y0,$day);$Y=pp1861_merge($Y,$t);if($t['n']>0)$RY[$id]=$raha?$t['m']:$t['n'];}
        if($Y['n']>0){$eile=true;$R=$RY;}}
    arsort($R);$h=(int)$now->format('G');$mx=$R?max(1,max($R)):1;$Z=$eile?pp1922_pizzas($Y['z'],5):($T['n']>0?pp1922_pizzas($T['z'],5):[]);
    $o='<section class="ek10'.($raha?'':' ilma10').'"><header><img src="../assets/os-icon-192-v1894.png" alt="" width="56" height="56"><h1 class="sr">Suur ekraan</h1><h2>Robinsoni Restoranid</h2><p>'.$e(ucfirst(PP1861_WD_LONG[(int)$now->format('N')]).' '.$now->format('j.n.Y')).'<b>'.$now->format('H:i').'</b></p></header>';
    $bl55=$T['n']<=0&&pp215500_blind($c['ids'],$c['pts'],$now); // v21.0.55: nobody read today yet: «–», not «0 €»
    $o.='<div class="nr10">';
    if($raha)$o.='<div><span>Käive täna</span><b>'.($bl55?'–':$e(pp1881_eur0($T['m']))).'</b></div>';
    $o.='<div><span>Tellimusi</span><b>'.($bl55?'–':pp201000_n($T['n'])).'</b></div><div><span>Pitsasid</span><b>'.($bl55?'–':pp201000_n($T['p'])).'</b></div>';
    if(!$raha)$o.='<div><span>Pitseeriaid</span><b>'.count($c['ids']).'</b></div>';
    $o.='</div><div class="in10"><figure><figcaption>Tellimused päeva jooksul</figcaption>'.pp1896_cum_svg($T['h'],$B['h'],$bl55?-1:$h,'Eelmine '.PP1861_WD[(int)$now->format('N')],pp213000_part($now),!$bl55&&pp212700_day($day,$b0,'Täna','Eelmine')==='').'</figure>';
    $o.='<div class="rk10"><h3>'.($eile?'Pitseeriad eile':'Pitseeriad').'</h3>';
    if($R){$o.='<ol>';foreach(array_slice($R,0,8,true) as $id=>$v)$o.='<li>'.($c['brandChip'])($id).'<span>'.$e(($c['nameOf'])($id)).'</span>'.pp1861_hbar($v*100/$mx).'<b>'.($raha?$e(pp1881_eur0($v)):pp201000_n($v)).'</b></li>';$o.='</ol>';
        if(count($R)>8)$o.='<p class="vl10">ja veel '.(count($R)-8).'</p>';}
    else $o.='<p class="vl10">Täna veel tellimusi pole.</p>';
    $o.='</div><div class="pz10"><h3>'.($eile?'Eile enim tellitud':'Täna enim tellitud').'</h3>';
    if($Z){$o.='<ol>';foreach($Z as $n=>$q)$o.='<li>'.pp207000_pic((string)$n).'<span>'.$e($n).'</span><b>'.pp201000_n($q).'</b></li>';$o.='</ol>';}else $o.='<p class="vl10">Siia tulevad tänased pitsad.</p>';
    return $o.'</div></div><nav aria-label="Ekraan"><a href="?v=punktid">Sulge</a><a href="?v=ekraan&amp;kuva=kaart">Kaart</a><a href="?v=ekraan'.($raha?'&amp;raha=0':'').'">'.($raha?'Peida raha':'Näita raha').'</a></nav></section>';
}

/* ---------- 2 Päeva kokkuvõte ---------- */
function pp201000_brief_text(array $c): string {
    $now=$c['now'];$y=(int)$now->format('G')<10;$D=$y?$now->modify('-1 day'):$now;
    $f=$D->format('Y-m-d');$t=$D->modify('+1 day')->format('Y-m-d');$p0=$D->modify('-7 days')->format('Y-m-d');$p1=$D->modify('-6 days')->format('Y-m-d');
    $T=pp1861_empty();$B=pp1861_empty();$R=[];
    foreach($c['ids'] as $id){$x=pp1861_sum($c['pts'][$id]['days'],$f,$t);$T=pp1861_merge($T,$x);$B=pp1861_merge($B,pp1861_sum($c['pts'][$id]['days'],$p0,$p1));if($x['n']>0)$R[$id]=$x['m'];}
    if($T['n']<=0)return '';
    if(!$y)$B=pp1869_lastweek_sofar($B,$now);
    arsort($R);$pc=$B['m']>0?(int)round(($T['m']-$B['m'])*100/$B['m']):null;
    $L=[($y?'Eile, ':'').pp201000_day($D).($y?'':' kell '.$now->format('H:i'))];
    $L[]='Käive '.pp1881_eur0($T['m']).($pc!==null?' ('.($pc>0?'+':($pc<0?'−':'')).abs($pc).'% võrreldes eelmise nädalaga)':'');
    $ph=pp212700_day($f,$p0,$y?'Eile':'Täna',$pc!==null?'Nädal varem':'');if($ph!=='')$L[]=$ph; // v21.0.27
    $L[]='Tellimusi '.pp201000_n($T['n']).', pitsasid '.pp201000_n($T['p']);
    if(count($c['ids'])>1){$L[]='';foreach($R as $id=>$m)$L[]=($c['nameOf'])($id).': '.pp1881_eur0($m);}
    $Z=pp1922_pizzas($T['z'],3);if($Z){$L[]='';$L[]='Enim telliti: '.implode(', ',array_map(static fn($n,$q)=>$n.' '.$q,array_keys($Z),$Z));}
    return implode("\n",$L);
}
function pp201000_brief(array $c): string {
    $t=pp201000_brief_text($c);if($t==='')return '';
    return '<details class="panel wide br10 fd10" id="kokku10"><summary><h2>'.pp1895_ico('chat').((int)$c['now']->format('G')<10?'Eilne kokkuvõte':'Päeva kokkuvõte').'</h2><span>saada tiimile</span></summary>'
        .'<pre id="kokku10t">'.pp201000_e($t).'</pre><div class="ac10"><button type="button" class="primary" data-o10-copy="kokku10t">Kopeeri</button><button type="button" data-o10-share="kokku10t" hidden>Jaga</button></div></details>';
}

/* ---------- 4 Mis siis, kui hind muutub ---------- */
function pp201000_price(array $c): string {
    $e='pp201000_e';$now=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz']);$f=$now->modify('-28 days')->format('Y-m-d');$t=$now->format('Y-m-d');$S=pp1861_empty();
    foreach($c['ids'] as $id)$S=pp1861_merge($S,pp1861_sum($c['pts'][$id]['days'],$f,$t));
    if($S['p']<=0||$S['m']<=0)return '';
    $raw=is_string($_GET['hind']??null)?trim($_GET['hind']):'0,50';$bad=!preg_match('/^\d{1,2}(?:[.,]\d{1,2})?$/D',$raw);
    $x=$bad?50:(int)round((float)str_replace(',','.',$raw)*100);if($x<5||$x>1000){$bad=true;$x=50;}
    $vat=(float)(pp19962_conf()['vat']??24);$sum=$S['p']*$x;$per=$S['m']/$S['p'];$fall=$x/($per+$x)*100;
    $o='<section class="panel wide hp10" id="hind10"><header><h2>Mis siis, kui hind tõuseb</h2></header><form method="get" action="./"><input type="hidden" name="v" value="kampaaniad"><input type="hidden" name="osa" value="omahind">'
        .'<label for="hind10i">Iga pitsa kallimaks, €</label><div><input id="hind10i" name="hind" inputmode="decimal" maxlength="5" value="'.$e($bad?'0,50':$raw).'"><button type="submit" class="primary">Arvuta</button></div></form>';
    if($bad)$o.='<p class="er10" role="alert">Kirjuta summa 0,05 kuni 10,00. Praegu on arvutatud 0,50 €.</p>';
    return $o.'<dl><div><dt>28 päevas juurde</dt><dd>'.$e(pp1881_eur0($sum)).'</dd><small>'.$e(pp1881_eur0($sum/(1+$vat/100))).' ilma käibemaksuta</small></div>'
        .'<div><dt>Müük võib langeda</dt><dd>'.$e(number_format($fall,1,',','')).'%</dd><small>siis on käive sama kui praegu</small></div></dl>'
        .'<p class="nt10">Viimase 28 päevaga müüdi '.pp201000_n($S['p']).' pitsat. Arvutus eeldab, et müük jääb samaks. Hinda siin ei muudeta.</p></section>';
}

/* ---------- 5 Mitu inimest köögis ---------- */
const PP201000_SLOTS=[[10,12],[12,14],[14,17],[17,20],[20,24]];
const PP201000_RATE=[8,12,16,20];
/** Busiest hour of the slot (average pizzas) divided by the rate, rounded up. [weekday][slot] => people | null (no orders). */
function pp201000_staff_data(array $days,DateTimeImmutable $now,int $rate): ?array {
    $S=pp1861_sum(pp212700_usual($days),$now->modify('-28 days')->format('Y-m-d'),$now->format('Y-m-d'));if($S['n']<=0||$S['p']<=0)return null;
    $act=[];foreach($S['days'] as $d=>$x)if($x['n']>0){$k=(int)(new DateTimeImmutable($d.' 12:00',$now->getTimezone()))->format('N');$act[$k]=($act[$k]??0)+1;}
    if(array_sum($act)<14)return null;$per=$S['p']/$S['n'];$o=[];
    for($w=1;$w<=7;$w++)foreach(PP201000_SLOTS as $i=>[$a,$b]){$m=0.0;for($h=$a;$h<$b;$h++)$m=max($m,($S['wh'][$w][$h]??0)*$per/max(1,$act[$w]??1));
        $o[$w][$i]=$m>0?max(1,(int)ceil($m/$rate-0.0001)):null;}
    return $o;
}
function pp201000_staff(int $id,array $days,DateTimeImmutable $now): string {
    $rate=(int)($_GET['pt']??12);if(!in_array($rate,PP201000_RATE,true))$rate=12;$D=pp201000_staff_data($days,$now,$rate);if(!$D)return '';
    $use=[];foreach($D as $r)foreach($r as $i=>$v)if($v!==null)$use[$i]=true;ksort($use);$tw=(int)$now->format('N');
    $o='<details class="panel wide st10 fd10" id="inimesed10"'.(isset($_GET['pt'])?' open':'').'><summary><h2>'.pp1895_ico('clock').'Mitu inimest köögis</h2><span>päeva ja kella järgi</span></summary><div class="sw10"><span>Üks inimene teeb tunnis</span><nav aria-label="Pitsasid tunnis">';
    foreach(PP201000_RATE as $r)$o.='<a href="?v=koht&amp;id='.$id.'&amp;pt='.$r.'#inimesed10"'.($r===$rate?' aria-current="true"':'').'>'.$r.'</a>';
    $o.='</nav><span>pitsat</span></div><table><thead><tr><td class="k10"></td>';foreach(array_keys($use) as $i)$o.='<th scope="col">'.PP201000_SLOTS[$i][0].'–'.PP201000_SLOTS[$i][1].'</th>';
    $o.='</tr></thead><tbody>';
    foreach($D as $w=>$r){$o.='<tr'.($w===$tw?' class="tn10"':'').'><th scope="row">'.PP1861_WD[$w].'</th>';foreach(array_keys($use) as $i)$o.='<td class="'.($r[$i]===null?'n0':'n'.min(5,$r[$i])).'">'.($r[$i]??'–').'</td>';$o.='</tr>';}
    return $o.'</tbody></table><p class="nt10">Viimase 28 päeva kõige kiirem tund igas vahemikus, pühadeta. Ainult pitsad, ilma telefoni ja koristamiseta.</p></details>';
}

/* ---------- 6 Pühad ---------- */
/** [Y-m-d => [name, day off]] of one year. */
function pp201000_holidays(int $y): array {
    $o=["$y-01-01"=>['uusaasta',true],"$y-02-24"=>['iseseisvuspäev',true],"$y-05-01"=>['kevadpüha',true],"$y-06-23"=>['võidupüha',true],"$y-06-24"=>['jaanipäev',true],"$y-08-20"=>['taasiseseisvumispäev',true],
        "$y-12-24"=>['jõululaupäev',true],"$y-12-25"=>['esimene jõulupüha',true],"$y-12-26"=>['teine jõulupüha',true],"$y-12-31"=>['vana-aasta õhtu',false]];
    $ea=new DateTimeImmutable(pp19530_easter($y));$o[$ea->modify('-2 days')->format('Y-m-d')]=['suur reede',true];$o[$ea->format('Y-m-d')]=['ülestõusmispühade 1. püha',true];$o[$ea->modify('+49 days')->format('Y-m-d')]=['nelipühade 1. püha',true];
    ksort($o);return $o;
}
/** v21.0.53: the time the owner wrote for this day in Trükised → Lahtiolekuajad: «10:00–16:00», «kinni» or ''. */
function pp215300_special(int $id,string $day): string {return function_exists('pp203900_special')?(string)(pp203900_special($id)[$day]??''):'';}
/** «10–16» and «10:00–16:00» are the same time. */
function pp215300_span(string $s): string {return (string)preg_replace(['/(?<![:\d])0(\d)/','/:00/','/–0$/u'],['$1','','–24'],$s);}
function pp201000_holiday_html(array $ids,DateTimeImmutable $now,array $names=[]): string {
    $y=(int)$now->format('Y');$from=$now->format('Y-m-d');$to=$now->modify('+14 days')->format('Y-m-d');
    $H=array_filter(pp201000_holidays($y)+pp201000_holidays($y+1),static fn($k)=>$k>=$from&&$k<=$to,ARRAY_FILTER_USE_KEY);if(!$H)return '';ksort($H);
    try{$rows=pp1847_site_rows()['rows']??[];}catch(Throwable $x){$rows=[];}
    $W=[];foreach($ids as $id)if(!empty($rows[(string)$id]['hours']))$W[$id]=pp1881m_week_hours((array)$rows[(string)$id]['hours']);
    $o='<section class="panel wide ph10" id="puhad10"><header><h2>'.pp1895_ico('clock').'Pühad</h2></header><ul>';$dough=false;
    foreach($H as $k=>[$name,$off]){$d=new DateTimeImmutable($k.' 12:00',$now->getTimezone());$w=(int)$d->format('N');$op=0;$cl=0;$df=[];foreach($ids as $id){$s53=$W[$id][$w]??null;$x53=pp215300_special((int)$id,$k);if($x53!==''&&$s53!==null&&pp215300_span($x53)!==pp215300_span($s53))$df[]=($names[$id]??'').': '.$x53.', kodulehel '.$s53;$h53=$x53!==''?$x53:$s53;if($h53===null)continue;if($h53==='kinni')$cl++;else $op++;} // v21.0.53: our own time of the holiday first
        $s=$op+$cl===0?'':($cl===0?($op===1?'lahti':'kõik lahti'):($op===0?($cl===1?'kinni':'kõik kinni'):$op.' lahti, '.$cl.' kinni'));$dg=$off&&in_array($w,[1,3,5],true);$dough=$dough||$dg;
        $any53=($any53??false)||$df;$o.='<li'.($k===$from?' class="tn10"':'').'><b>'.pp201000_e(pp201000_day($d)).'</b><span>'.pp201000_e($name).($k===$from?'<small class="tn28">täna</small>':'').($dg?'<small>tainapäev</small>':'').($df?'<small class="df53">'.pp201000_e(count($df)>2?count($df).' pitseerial on kodulehel teine aeg':implode('; ',$df)).'</small>':'').'</span><em>'.$s.'</em></li>';}
    return $o.'</ul><p class="nt10">'.($W?'Lahti ja kinni on kodulehe tavalise nädala järgi, lisatud pühade aeg on ees. ':'').(!empty($any53)?'<b>Klient näeb trükisel ja kodulehel eri aega: muuda aeg ka kodulehel.</b>':'Kontrolli, kas pühade aeg on kodulehel õige.').($dough?' Tainapäeval küsi enne, kas tainas tuleb.':'').'</p></section>';
}
