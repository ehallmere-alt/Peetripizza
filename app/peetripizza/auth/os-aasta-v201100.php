<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.11 — Robinsoni OS, pack 10 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп» («Го дальше»).
 *  1 Tooted and every pizza list: a product is a pizza, a drink or something else by the menu of the website, not by a guess
 *    (Mirinda and 7 UP were in the pizza list, the pizza Bolognese was counted as pasta too).
 *  2 Tainas: «Kes kui palju tellis» shows tubs, not tubs + crates + bags in one number; the tables are short on the phone.
 *  3 Aruanne «See kuu»: how the month will end when the days stay as usual.
 *  4 Aruanne: reviews and the way of ordering, pizzeria by pizzeria.
 *  5 Aasta kokkuvõte (?v=aasta): the year on one A4 page, with or without the money.
 *  6 Päevapakkumise video: short form (assets/reel-v1883.js).
 * Reads only our own files. Nothing is stored, nothing goes to peetripizza.ee.
 */

/* ---------- 1 What is a pizza ---------- */
/** «UUS! Vegan Pizza» and «Vegan» are the same product. */
function pp201100_key($s): string {return trim((string)preg_replace('/^uus!\s*|\s*\b(?:pizza|pitsa)\b/u','',mb_strtolower(trim((string)$s),'UTF-8')));}
/** Names on the website menu that are never a pizza (drinks, sweets, salads, snacks …), lower case. A name that is also a pizza is not here. */
function pp201100_other(): array {
    static $o=null;if($o!==null)return $o;$o=[];if(!function_exists('pp20500_data'))return $o;
    $k='pp201100_key';$D=pp20500_data();$pz=[];
    foreach((array)($D['pizzas']??[]) as $p)$pz[$k($p[1])]=true;
    foreach((array)($D['food']??[]) as $f)if(!in_array((string)$f[1],['Focaccia','Kebab','Laste'],true)&&!isset($pz[$k($f[2])]))$o[$k($f[2])]=(string)$f[1];
    return $o;
}
/** Not a pizza: on the menu under something else, or a drink by its name. $l = lower case name. */
function pp201100_not_pizza(string $l): bool {return !pp201100_is_pizza($l)&&(isset(pp201100_other()[pp201100_key($l)])||preg_match(PP19360_DRINK,$l)===1||preg_match('/\bsalat|\bburger\b/u',$l)===1);}
/** On the menu as a pizza («Fantaasia» of Pappa is not a Fanta). */
function pp201100_is_pizza(string $l): bool {
    static $p=null;if($p===null){$p=[];if(function_exists('pp20500_data'))foreach((array)(pp20500_data()['pizzas']??[]) as $x)$p[pp201100_key($x[1])]=true;}
    return isset($p[pp201100_key($l)]);
}

/* ---------- 3 Kuu lõpuni ---------- */
/** Usual turnover of a weekday in cents: mean of the last 4 such days with sales (today left out); null when fewer than 2. */
function pp201100_usual(array $days,DateTimeImmutable $day,DateTimeImmutable $now): ?float {
    $n=[];$t=$now->format('Y-m-d');$min=$now->modify('-28 days')->format('Y-m-d');
    for($d=$day->modify('-7 days');($k=$d->format('Y-m-d'))>=$min;$d=$d->modify('-7 days'))if($k<$t&&(int)($days[$k]['n']??0)>0)$n[]=(int)($days[$k]['m']??0);
    return count($n)>=2?array_sum($n)/count($n):null;
}
/** ['sum'=>cents expected,'have'=>so far,'left'=>days after today,'skip'=>pizzerias without enough history] or null. */
function pp201100_month_data(array $c): ?array {
    $now=$c['now'];$t=$now->format('Y-m-d');$end=$now->modify('last day of this month')->format('Y-m-d');if($t===$end)return null;
    $from=$now->format('Y-m-01');$sum=0.0;$have=0;$skip=0;$ok=0;
    foreach($c['ids'] as $id){$days=(array)($c['pts'][$id]['days']??[]);$got=0;foreach($days as $d=>$x)if(is_string($d)&&is_array($x)&&$d>=$from&&$d<$t)$got+=(int)($x['m']??0);
        $td=(int)($days[$t]['m']??0);$more=0.0;$few=false;
        for($d=$now;$d->format('Y-m-d')<=$end;$d=$d->modify('+1 day')){$u=pp201100_usual($days,$d,$now);if($u===null){$few=true;continue;}$more+=$d->format('Y-m-d')===$t?max($u,(float)$td):$u;}
        if(!$got&&!$td&&$more<=0)continue; // not working yet
        $have+=$got+$td;$sum+=$got+max($more,(float)$td);if($few)$skip++;else $ok++;}
    return $ok&&$have>0?['sum'=>$sum,'have'=>$have,'left'=>(int)$now->format('t')-(int)$now->format('j'),'skip'=>$skip]:null;
}
function pp201100_month(array $c,string $pk): string {
    if($pk!=='kuu')return '';$m=pp201100_month_data($c);if(!$m)return '';
    $a=$c['now']->modify('first day of last month');$b=$c['now']->modify('first day of this month');$prev=0;
    foreach($c['ids'] as $id)$prev+=(int)pp1861_sum($c['pts'][$id]['days'],$a->format('Y-m-d'),$b->format('Y-m-d'))['m'];
    $r=(int)round($m['sum']/10000)*10000; // to the nearest 100 €: it is an estimate
    return '<section class="panel wide ml11" id="kuu11"><header><h2>'.pp1895_ico('chart').'Kuu lõpuks</h2><b>umbes '.pp201000_e(pp1881_eur0($r)).'</b></header>'
        .'<ul><li><span>Seni</span><b>'.pp201000_e(pp1881_eur0($m['have'])).'</b></li><li><span>Eelmine kuu</span><b>'.($prev>0?pp201000_e(pp1881_eur0($prev)):'—').'</b></li><li><span>Päevi jäänud</span><b>'.$m['left'].'</b></li></ul>'
        .'<p class="nt10">Kui ülejäänud päevad on nagu samad nädalapäevad viimasel 4 nädalal. Pühad ja kinni päevad võivad seda muuta.'.($m['skip']?' '.$m['skip'].' '.'pitseerial'.' on andmeid vähe.':'').'</p></section>';
}

/* ---------- 4 Pitseeriate kaupa ---------- */
/** Reviews by pizzeria: taste, service, ordering. $R = [id => ratings]. Weakest first; below 4 is marked. */
function pp201100_stars(array $R,string $from,string $to,callable $nameOf,callable $chip): string {
    $L=[];$no=[];foreach($R as $id=>$r){$s=pp1861_stars((array)$r,$from,$to);if($s)$L[$id]=$s;else $no[]=$nameOf($id);}
    if(!$L)return '';uasort($L,static fn($a,$b)=>[$a['avg'],-$a['n']]<=>[$b['avg'],-$b['n']]);$e='pp201000_e';
    $v=static fn(?float $x):string=>'<td'.($x!==null&&$x<4?' class="lo11"':'').'>'.($x===null?'—':number_format($x,1,',','')).'</td>';
    $o='<table class="rk11"><thead><tr><th>Pitseeria</th><th>Maitse</th><th><abbr title="Teenindus">Teenin.</abbr></th><th><abbr title="Tellimine">Tellim.</abbr></th><th>Kokku</th></tr></thead><tbody>';
    foreach($L as $id=>$s)$o.='<tr><th scope="row">'.$chip($id).'<span class="n">'.$e($nameOf($id)).'<small>'.$s['n'].' '.($s['n']===1?'hinne':'hinnet').'</small></span></th>'.$v($s['taste']).$v($s['service']).$v($s['process']).'<td class="al11'.($s['avg']<4?' lo11':'').'"><b>'.number_format((float)$s['avg'],1,',','').'</b></td></tr>';
    return $o.'</tbody></table>'.($no?'<p class="nt10">Hindeid pole: '.$e(implode(', ',$no)).'.</p>':'');
}
/** Kaasa / kuller / kohapeal by pizzeria. $S = [id => ['k'=>n,'d'=>n,'h'=>n]]. */
function pp201100_service(array $S,callable $nameOf,callable $chip): string {
    $S=array_filter($S,static fn($s)=>array_sum($s)>0);if(count($S)<2)return '';
    uasort($S,static fn($a,$b)=>$b['d']/array_sum($b)<=>$a['d']/array_sum($a));$e='pp201000_e';$o='<ul class="sv11">';
    foreach($S as $id=>$s){$t=array_sum($s);$x=0.0;$g='';
        foreach(['k','d','h'] as $k){$w=$s[$k]*100/$t;if($w<=0)continue;$g.='<rect class="s-'.$k.'" x="'.round($x,2).'" width="'.round(max(0.5,$w-($x+$w<99.9?0.8:0)),2).'" height="10"/>';$x+=$w;}
        $o.='<li><span class="n">'.$chip($id).$e($nameOf($id)).'</span><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">'.$g.'</svg><b>'.(int)round($s['d']*100/$t).'%</b></li>';}
    return $o.'</ul><p class="nt10">Protsent näitab kulleri osa.</p>';
}

/* ---------- 5 Aasta kokkuvõte ---------- */
/** Years with orders, newest first. */
function pp201100_years(array $pts): array {
    $y=[];foreach($pts as $p)foreach((array)($p['days']??[]) as $d=>$x)if(is_string($d)&&is_array($x)&&(int)($x['n']??0)>0&&preg_match('/^(\d{4})-\d{2}-\d{2}$/D',$d,$m))$y[(int)$m[1]]=true;
    $y=array_keys($y);rsort($y);return $y;
}
/** v21.0.30: the year to open. Nothing chosen in January = the year that just ended, the new one is only days old. */
function pp213000_year($want,array $Y,DateTimeImmutable $now): int {
    if(is_string($want)&&ctype_digit($want)&&in_array((int)$want,$Y,true))return (int)$want;
    $c=(int)$now->format('Y');return (int)$now->format('n')===1&&$Y[0]===$c&&($Y[1]??0)===$c-1?$Y[1]:$Y[0];
}
/** $c: ids, pts, nameOf, now (DateTimeImmutable), months (1 => 'jaanuar' …) */
function pp201100_year(array $c): string {
    $e='pp201000_e';$n='pp201000_n';$Y=pp201100_years($c['pts']);$money=($_GET['raha']??'')!=='0';
    $o='<div class="kuubar69 noprint">'.pp19980_back('?v=aruanne','Aruanne','kback69');
    if(!$Y)return $o.'</div><section class="panel wide"><p class="empty">Siin pole veel midagi näidata. See täitub, kui köök saab tellimusi.</p></section>';
    $y=pp213000_year($_GET['y']??'',$Y,$c['now']);$q=static fn(int $a,bool $m):string=>'?v=aasta&amp;y='.$a.($m?'':'&amp;raha=0');
    if(count($Y)>1){$o.='<nav class="kmonths69" aria-label="Aasta">';foreach(array_reverse($Y) as $a)$o.=$a===$y?'<b>'.$a.'</b>':'<a href="'.$q($a,$money).'">'.$a.'</a>';$o.='</nav>';}
    $o.='<a class="xlbtn81" href="?v=aastapilt&amp;y='.$y.'">'.pp207000_ico('aastapilt').'Aasta pilt</a>'; // v20.74 (289)
    $o.='<a class="xlbtn81" href="'.$q($y,!$money).'">'.pp208700_eye($money).($money?'Peida raha':'Näita raha').'</a><button type="button" class="primary" data-pp1869-print>Prindi või salvesta PDF</button></div>';
    $from=$y.'-01-01';$to=($y+1).'-01-01';$S=pp1861_empty();$P=[];$Rall=[];$st=[];$H=array_fill(0,24,0);$M=[];
    foreach($c['ids'] as $id){$x=pp1861_sum($c['pts'][$id]['days'],$from,$to);if((int)$x['n']<=0)continue;$S=pp1861_merge($S,$x);$P[$id]=$x;
        $r=array_values(pp1861_ratings((int)$id));$st[$id]=pp1861_stars($r,$from,$to);$Rall=array_merge($Rall,$r);
        foreach((array)$x['h'] as $h=>$v)$H[(int)$h]+=(int)$v;}
    $days=array_filter($S['days'],static fn($d)=>(int)($d['n']??0)>0);ksort($days);
    $first=(string)array_key_first($days);$last=(string)array_key_last($days);$dt=static fn(string $d):string=>(new DateTimeImmutable($d.' 12:00'))->format('j.n.Y');
    foreach($days as $d=>$x){$k=(int)substr((string)$d,5,2);$M[$k]??=['n'=>0,'m'=>0];$M[$k]['n']+=(int)$x['n'];$M[$k]['m']+=(int)$x['m'];}
    $best=null;foreach($days as $d=>$x)if($best===null||(int)$x['n']>(int)$days[$best]['n'])$best=(string)$d;
    arsort($H);$hr=(int)array_key_first($H);$Z=pp1922_pizzas((array)$S['z'],10);$star=pp1861_stars($Rall,$from,$to);
    $kpi=static fn(string $k,string $v,string $s=''):string=>$v==='—'?'':'<div><span>'.$k.'</span><b>'.$v.'</b>'.($s!==''?'<small>'.$s.'</small>':'').'</div>';
    $o.='<article class="a4 yr11" aria-label="Aasta kokkuvõte '.$y.'"><header class="a4h"><div><h2>'.(count($c['ids'])===1?$e((string)($c['nameOf'])((int)array_values($c['ids'])[0])):'Robinsoni Restoranid').'</h2><p>Aasta kokkuvõte · <b>'.$y.'</b></p></div><p class="a4when">Andmed '.$dt($first).'–'.$dt($last).'</p></header><section class="a4kpis">'
        .($money?$kpi('Käive',$e(pp1881_eur0($S['m']))):$kpi('Pitseeriaid',(string)count($P)))
        .$kpi('Tellimusi',$n($S['n']),'keskm. '.$n($S['n']/max(1,count($days))).' päevas').$kpi('Pitsasid',$n($S['p']))
        .$kpi('Klientide hinne',$star?'★ '.number_format((float)$star['avg'],1,',',''):'—',$star?$n($star['n']).((int)$star['n']===1?' hinne':' hinnet'):'').'</section><section class="a4kpis k11">'
        .$kpi('Kõige kiirem päev',$best!==null?$e(pp201000_day(new DateTimeImmutable($best.' 12:00'))):'—',$best!==null?$n($days[$best]['n']).' tellimust':'')
        .$kpi('Kõige kiirem tund',$H[$hr]>0?$hr.'–'.($hr+1):'—',$H[$hr]>0?(int)round($H[$hr]*100/max(1,array_sum($H))).'% tellimustest':'')
        .$kpi('Lemmikpitsa',$Z?$e((string)array_key_first($Z)):'—',$Z?$n(reset($Z)).' tk':'')
        .$kpi('Kulleriga',($sv=array_sum($S['s']))>0?(int)round($S['s']['d']*100/$sv).'%':'—',$sv>0?$n($S['s']['d']).' tellimust':'').'</section>';
    $mx=max(1,...array_map(static fn($v)=>$v[$money?'m':'n'],array_values($M)));
    $o.='<h3>Kuude kaupa</h3><table class="a4t mo11"><tbody>';foreach($M as $k=>$v)$o.='<tr><th>'.$e(ucfirst($c['months'][$k])).'</th><td class="bar11">'.pp1861_hbar($v[$money?'m':'n']*100/$mx).'</td>'.($money?'<td>'.$e(pp1881_eur0($v['m'])).'</td>':'').'<td>'.$n($v['n']).' tell.</td></tr>';
    $o.='</tbody></table><div class="a4cols">'.(count($c['ids'])===1?'<!--77-->':'').'<section><h3>Pitseeriad</h3><table class="a4t'.(array_filter($st)?'':' nr215').'"><thead><tr><th>Pitseeria</th>'.($money?'<th>Käive</th>':'').'<th>Tell.</th><th>Hinne</th></tr></thead><tbody>';
    uasort($P,static fn($a,$b)=>$b[$money?'m':'n']<=>$a[$money?'m':'n']);
    foreach($P as $id=>$x)$o.='<tr><th>'.$e(($c['nameOf'])($id)).(pp1848_brand((int)$id)==='pappa'&&stripos((string)($c['nameOf'])($id),'pappa')===false?' <small>Pappa</small>':'').'</th>'.($money?'<td>'.$e(pp1881_eur0($x['m'])).'</td>':'').'<td>'.$n($x['n']).'</td><td>'.($st[$id]?number_format((float)$st[$id]['avg'],1,',',''):'—').'</td></tr>';
    $o.='</tbody></table></section>';if(count($c['ids'])===1)$o=(string)preg_replace('~<!--77-->.*$~s','',$o); // v21.0.77: a table of one row says nothing
    $o.='<section><h3>Enim telliti</h3><table class="a4t pi87"><tbody>';foreach($Z as $k=>$v)$o.='<tr><th>'.pp207000_pic((string)$k).$e($k).'</th><td>'.$n($v).'</td></tr>';
    return $o.'</tbody></table></section></div><footer class="a4f">Ainult meie köögirakenduse andmed alates '.$dt($first).'.'.($money?' Käive = kodulehe tellimuste summa, mitte kassa.':'').(function_exists('pp215900_lost_line')&&($l59=pp215900_lost_line($c['pts'],$from))!==''&&$y<=2026?' '.$e($l59):'').'</footer></article>';
}
