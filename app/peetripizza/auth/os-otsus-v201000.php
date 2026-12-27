<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.10 — Robinsoni OS, pack 9 of owner 24.12 («Продолжаем улучшать»): what helps the owner to decide, and a screen to show.
 *  1 Suur ekraan (?v=ekraan): today's numbers for a TV or a projector, follows live, can be shown without money.
 *  2 Täna → «Päeva kokkuvõte»: a ready text to copy or share. Before 10:00 it is about yesterday. Nothing is sent by us.
 *  3 Aruanne → «Miks käive muutus»: 7 or 28 full days against the same number before: orders, order size, pizzeria, day.
 *  4 Omahind → «Mis siis, kui hind muutub»: € per pizza → money in 28 days and how much sales may fall.
 *  5 Pizzeria page → «Mitu inimest köögis»: pizzas an hour of the last 28 full days divided by what one person makes.
 *  6 Pitseeriad → «Pühad»: Estonian holidays of the next 14 days with the hours the site shows and the dough order days.
 * Reads only our own totals (auth/owner-v1861.php). Stores nothing, sends nothing. No customer data.
 */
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
    arsort($R);$h=(int)$now->format('G');$mx=$R?max(1,max($R)):1;$Z=$T['n']>0?pp1922_pizzas($T['z'],5):[];
    $o='<section class="ek10'.($raha?'':' ilma10').'"><header><img src="../assets/os-icon-192-v1894.png" alt="" width="56" height="56"><h2>Robinsoni Restoranid</h2><p>'.$e(ucfirst(PP1861_WD_LONG[(int)$now->format('N')]).' '.$now->format('j.n.Y')).'<b>'.$now->format('H:i').'</b></p></header>';
    $o.='<div class="nr10">';
    if($raha)$o.='<div><span>Käive täna</span><b>'.$e(pp1881_eur0($T['m'])).'</b></div>';
    $o.='<div><span>Tellimusi</span><b>'.pp201000_n($T['n']).'</b></div><div><span>Pitsasid</span><b>'.pp201000_n($T['p']).'</b></div>';
    if(!$raha)$o.='<div><span>Pitseeriaid</span><b>'.count($c['ids']).'</b></div>';
    $o.='</div><div class="in10"><figure><figcaption>Tellimused päeva jooksul</figcaption>'.pp1896_cum_svg($T['h'],$B['h'],$h,'Eelmine '.PP1861_WD[(int)$now->format('N')]).'</figure>';
    $o.='<div class="rk10"><h3>Pitseeriad</h3>';
    if($R){$o.='<ol>';foreach(array_slice($R,0,8,true) as $id=>$v)$o.='<li>'.($c['brandChip'])($id).'<span>'.$e(($c['nameOf'])($id)).'</span>'.pp1861_hbar($v*100/$mx).'<b>'.($raha?$e(pp1881_eur0($v)):pp201000_n($v)).'</b></li>';$o.='</ol>';
        if(count($R)>8)$o.='<p class="vl10">ja veel '.(count($R)-8).'</p>';}
    else $o.='<p class="vl10">Täna veel tellimusi pole.</p>';
    $o.='</div><div class="pz10"><h3>Täna enim tellitud</h3>';
    if($Z){$o.='<ol>';foreach($Z as $n=>$q)$o.='<li>'.pp207000_pic((string)$n).'<span>'.$e($n).'</span><b>'.pp201000_n($q).'</b></li>';$o.='</ol>';}else $o.='<p class="vl10">Siia tulevad tänased pitsad.</p>';
    return $o.'</div></div><nav aria-label="Ekraan"><a href="?v=punktid">Sulge</a><a href="?v=ekraan'.($raha?'&amp;raha=0':'').'">'.($raha?'Peida raha':'Näita raha').'</a></nav></section>';
}

/* ---------- 2 Päeva kokkuvõte ---------- */
function pp201000_brief_text(array $c): string {
    $now=$c['now'];$y=(int)$now->format('G')<10;$D=$y?$now->modify('-1 day'):$now;
    $f=$D->format('Y-m-d');$t=$D->modify('+1 day')->format('Y-m-d');$p0=$D->modify('-7 days')->format('Y-m-d');$p1=$D->modify('-6 days')->format('Y-m-d');
    $T=pp1861_empty();$B=pp1861_empty();$R=[];
    foreach($c['ids'] as $id){$x=pp1861_sum($c['pts'][$id]['days'],$f,$t);$T=pp1861_merge($T,$x);$B=pp1861_merge($B,pp1861_sum($c['pts'][$id]['days'],$p0,$p1));if($x['n']>0)$R[$id]=$x['m'];}
    if($T['n']<=0)return '';
    if(!$y)$B=pp1869_lastweek_sofar($B,(int)$now->format('G'));
    arsort($R);$pc=$B['m']>0?(int)round(($T['m']-$B['m'])*100/$B['m']):null;
    $L=[($y?'Eile, ':'').pp201000_day($D).($y?'':' kell '.$now->format('H:i'))];
    $L[]='Käive '.pp1881_eur0($T['m']).($pc!==null?' ('.($pc>0?'+':($pc<0?'−':'')).abs($pc).'% võrreldes eelmise nädalaga)':'');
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

/* ---------- 3 Miks käive muutus ---------- */
/** Same number of full days before today, whole weeks only, so every weekday is there equally often. */
function pp201000_why_data(array $c,int $n): ?array {
    $f=static fn(int $i)=>$c['now']->modify('-'.$i.' days')->format('Y-m-d');
    $a=$f($n);$b=$f(0);$pa=$f(2*$n);$X=pp1861_empty();$Y=pp1861_empty();$P=[];$skip=0;
    foreach($c['ids'] as $id){$x=pp1861_sum($c['pts'][$id]['days'],$a,$b);$y=pp1861_sum($c['pts'][$id]['days'],$pa,$a);
        if($x['n']<=0&&$y['n']<=0)continue;
        // joined or stopped in between = not a change of sales
        $act=static fn(array $s):int=>count(array_filter($s['days'],static fn($d)=>$d['n']>0));
        if($x['m']<=0||$y['m']<=0||abs($act($x)-$act($y))>max(1,(int)round($n/7))){$skip++;continue;}
        $X=pp1861_merge($X,$x);$Y=pp1861_merge($Y,$y);$P[$id]=$x['m']-$y['m'];}
    if($X['mn']<=0||$Y['mn']<=0)return null;
    $a0=$Y['m']/$Y['mn'];$a1=$X['m']/$X['mn'];$D=[];
    for($i=1;$i<=$n;$i++){$k=$f($i);$q=$f($i+$n);$w=$n===7?$k:(string)(int)$c['now']->modify('-'.$i.' days')->format('N');$D[$w]=($D[$w]??0)+(($X['days'][$k]['m']??0)-($Y['days'][$q]['m']??0));}
    return ['x'=>$X['m'],'y'=>$Y['m'],'n'=>($X['mn']-$Y['mn'])*$a0,'s'=>($a1-$a0)*$X['mn'],'P'=>$P,'D'=>$D,'skip'=>$skip];
}
function pp201000_why(array $c,string $pk): string {
    $n=['7'=>7,'30'=>28][$pk]??0;if(!$n)return '';$w=pp201000_why_data($c,$n);if(!$w)return '';
    $e='pp201000_e';$chip=static fn(int $id):string=>isset($c['chip'])?(string)($c['chip'])($id):'';$d=$w['x']-$w['y'];$up=$d>=0;$R=[];
    $row=static function(string $i,string $k,string $t,float $v)use(&$R):void{if(abs($v)>=50)$R[]='<li class="'.($v>0?'up':'down').'"><i aria-hidden="true">'.$i.'</i><span>'.$k.'</span><em>'.$t.'</em><b>'.pp201000_d($v).'</b></li>';};
    $row(pp209400_ico('tellimus'),'Tellimuste arv',$w['n']>0?'telliti rohkem kordi':'telliti vähem kordi',$w['n']);
    $row(pp209400_ico('raha'),'Ühe tellimuse summa',$w['s']>0?'osteti korraga rohkem':'osteti korraga vähem',$w['s']);
    $P=$w['P'];if(count($P)>1){asort($P);$lo=array_key_first($P);$hi=array_key_last($P);
        if($P[$lo]<0)$row($chip($lo),'Langes enim',$e(($c['nameOf'])($lo)),$P[$lo]);if($P[$hi]>0)$row($chip($hi),'Kasvas enim',$e(($c['nameOf'])($hi)),$P[$hi]);}
    $D=$w['D'];asort($D);$k=$up?array_key_last($D):array_key_first($D);
    if($k!==null&&($D[$k]>0)===$up)$row(pp209400_ico('paev'),$up?'Parim muutus':'Suurim langus',$e($n===7?pp201000_day(new DateTimeImmutable($k.' 12:00',$c['now']->getTimezone())):((int)$k===5?'reedeti':PP1861_WD_LONG[(int)$k].'iti')),$D[$k]);
    if(!$R)return '';
    return '<section class="panel wide wy10" id="miks10"><header><h2>'.pp1895_ico('chart').'Miks käive muutus</h2><b class="'.($up?'up':'down').'">'.pp201000_d($d).'</b></header><ul>'.implode('',$R).'</ul>'
        .'<p class="nt10">'.$n.' täispäeva enne tänast, võrreldes '.$n.' päevaga enne seda.'.($w['skip']?' Välja jäi '.$w['skip'].' '.($w['skip']===1?'pitseeria':'pitseeriat').', kus andmeid pole mõlema aja kohta.':'').'</p></section>';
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
    $S=pp1861_sum($days,$now->modify('-28 days')->format('Y-m-d'),$now->format('Y-m-d'));if($S['n']<=0||$S['p']<=0)return null;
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
    return $o.'</tbody></table><p class="nt10">Viimase 28 päeva kõige kiirem tund igas vahemikus. Ainult pitsad, ilma telefoni ja koristamiseta.</p></details>';
}

/* ---------- 6 Pühad ---------- */
/** [Y-m-d => [name, day off]] of one year. */
function pp201000_holidays(int $y): array {
    $o=["$y-01-01"=>['uusaasta',true],"$y-02-24"=>['iseseisvuspäev',true],"$y-05-01"=>['kevadpüha',true],"$y-06-23"=>['võidupüha',true],"$y-06-24"=>['jaanipäev',true],"$y-08-20"=>['taasiseseisvumispäev',true],
        "$y-12-24"=>['jõululaupäev',true],"$y-12-25"=>['esimene jõulupüha',true],"$y-12-26"=>['teine jõulupüha',true],"$y-12-31"=>['vana-aasta õhtu',false]];
    $ea=new DateTimeImmutable(pp19530_easter($y));$o[$ea->modify('-2 days')->format('Y-m-d')]=['suur reede',true];$o[$ea->format('Y-m-d')]=['ülestõusmispühade 1. püha',true];$o[$ea->modify('+49 days')->format('Y-m-d')]=['nelipühade 1. püha',true];
    ksort($o);return $o;
}
function pp201000_holiday_html(array $ids,DateTimeImmutable $now): string {
    $y=(int)$now->format('Y');$from=$now->format('Y-m-d');$to=$now->modify('+14 days')->format('Y-m-d');
    $H=array_filter(pp201000_holidays($y)+pp201000_holidays($y+1),static fn($k)=>$k>=$from&&$k<=$to,ARRAY_FILTER_USE_KEY);if(!$H)return '';ksort($H);
    try{$rows=pp1847_site_rows()['rows']??[];}catch(Throwable $x){$rows=[];}
    $W=[];foreach($ids as $id)if(!empty($rows[(string)$id]['hours']))$W[$id]=pp1881m_week_hours((array)$rows[(string)$id]['hours']);
    $o='<section class="panel wide ph10" id="puhad10"><header><h2>'.pp1895_ico('clock').'Pühad</h2></header><ul>';$dough=false;
    foreach($H as $k=>[$name,$off]){$d=new DateTimeImmutable($k.' 12:00',$now->getTimezone());$w=(int)$d->format('N');$op=0;$cl=0;foreach($W as $h){if($h[$w]===null)continue;if($h[$w]==='kinni')$cl++;else $op++;}
        $s=$op+$cl===0?'':($cl===0?'kõik lahti':($op===0?'kõik kinni':$op.' lahti, '.$cl.' kinni'));$dg=$off&&in_array($w,[1,3,5],true);$dough=$dough||$dg;
        $o.='<li'.($k===$from?' class="tn10"':'').'><b>'.pp201000_e(pp201000_day($d)).'</b><span>'.pp201000_e($name).($k===$from?'<small class="tn28">täna</small>':'').($dg?'<small>tainapäev</small>':'').'</span><em>'.$s.'</em></li>';}
    return $o.'</ul><p class="nt10">'.($W?'Lahti ja kinni on kodulehe tavalise nädala järgi. ':'').'Kontrolli, kas pühade aeg on kodulehel õige.'.($dough?' Tainapäeval küsi enne, kas taigen tuleb.':'').'</p></section>';
}
