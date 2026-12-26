<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.57 (247, 248) — Robinsoni OS.
 *  247 Aruanne and Tooted: any days from–to, compared with any other days. The whole choice is one key in «p»:
 *      20261201-20261224 (compared with the same number of days before) or 20261201-20261224-20251201-20251224.
 *  248 Pitseeriad → «Pühad»: how the same holiday went last time; without such data the last holiday we have data for.
 * Reads only analytics-days-<id>.json. Stores and sends nothing.
 */
function pp205700_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp205700_dt(string $d): DateTimeImmutable {return new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn'));}
/** Number of days in [from, to). */
function pp205700_len(string $from,string $to): int {return (int)pp205700_dt($from)->diff(pp205700_dt($to))->days;}
/** «1.12–24.12», with the year when it is not this year. $b is the last day itself. */
function pp205700_span(string $a,string $b): string {
    $y=pp205700_dt('now')->format('Y');$f=substr($a,0,4)===$y&&substr($b,0,4)===$y?'j.n':'j.n.Y';
    return pp205700_dt($a)->format($f).($a===$b?'':'–'.pp205700_dt($b)->format($f));
}

/* ---------------- 247 ---------------- */
function pp205700_day(mixed $v): string {
    return is_string($v)&&preg_match('/^(20\d\d)-(\d\d)-(\d\d)$/D',$v,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1])?$v:'';
}
/** Two days in the right order, never later than today; null when one is not a date. */
function pp205700_pair(mixed $a,mixed $b): ?array {
    $a=pp205700_day($a);$b=pp205700_day($b);if($a===''||$b==='')return null;$t=pp205700_dt('now')->format('Y-m-d');
    $a=min($a,$t);$b=min($b,$t);return $a<=$b?[$a,$b]:[$b,$a];
}
/** @return ?array{0:string,1:string,2:string,3:string,4:bool} a, b, c, d (last days included), and whether c–d were chosen */
function pp205700_parse(string $p): ?array {
    if(!preg_match('/^\d{8}-\d{8}(-\d{8}-\d{8})?$/D',$p))return null;
    $x=array_map(static fn($s)=>substr($s,0,4).'-'.substr($s,4,2).'-'.substr($s,6),explode('-',$p));
    $A=pp205700_pair($x[0],$x[1]);if(!$A)return null;
    if(isset($x[2])){$C=pp205700_pair($x[2],$x[3]);return $C?[...$A,...$C,true]:null;}
    $n=pp205700_dt($A[0])->diff(pp205700_dt($A[1]))->days+1;$f=pp205700_dt($A[0]);
    return [$A[0],$A[1],$f->modify('-'.$n.' days')->format('Y-m-d'),$f->modify('-1 day')->format('Y-m-d'),false];
}
/** The period key of a request: the form with a, b (and what to compare with) or the usual «p». */
function pp205700_key(array $g): string {
    $A=pp205700_pair($g['a']??null,$g['b']??null);if(!$A)return is_string($g['p']??null)?$g['p']:'7';
    $C=null;$vs=$g['vs']??'';
    if($vs==='aasta')$C=[pp205700_year($A[0]),pp205700_year($A[1])];
    elseif($vs==='oma')$C=pp205700_pair($g['c']??null,$g['d']??null);
    return str_replace('-','',$A[0]).'-'.str_replace('-','',$A[1]).($C?'-'.str_replace('-','',$C[0]).'-'.str_replace('-','',$C[1]):'');
}
/** The same date a year before; 29 February becomes 28. */
function pp205700_year(string $d): string {
    $y=(int)substr($d,0,4)-1;return $y.(substr($d,5)==='02-29'?'-02-28':substr($d,4));
}
/** Same shape as pp1861_period(), null when the key is not a pair of dates. */
function pp205700_period(string $p): ?array {
    $x=pp205700_parse($p);if(!$x)return null;$n=static fn(string $d)=>pp205700_dt($d)->modify('+1 day')->format('Y-m-d');
    return [$x[0],$n($x[1]),$x[2],$n($x[3]),pp205700_span($x[0],$x[1]),$p];
}
/** A key a form may send back: a named period or a pair of dates, otherwise 7 days. */
function pp205700_ok(string $p): string {return isset(PP1861_PERIODS[$p])||pp205700_parse($p)?$p:'7';}
/** ▲▼ of totals are fair only when both parts have the same number of days. */
function pp205700_same(string $pk): bool {
    $x=pp205700_period($pk);return !$x||pp205700_len($x[0],$x[1])===pp205700_len($x[2],$x[3]);
}
/** For pp201800_fair(): our own dates end today and are compared with as many days. */
function pp205700_fair(string $pk,DateTimeImmutable $now): bool {
    $x=pp205700_parse($pk);return $x&&$x[1]===$now->format('Y-m-d')&&pp205700_same($pk);
}
/** «Vali kuupäevad»: opens by itself while our own dates are shown. */
function pp205700_picker(string $view,string $pk,DateTimeImmutable $now): string {
    $e='pp205700_e';$x=pp205700_parse($pk);$t=$now->format('Y-m-d');$vs='enne';
    if($x&&$x[4])$vs=[$x[2],$x[3]]===[pp205700_year($x[0]),pp205700_year($x[1])]?'aasta':'oma';
    $v=$x?:[$now->format('Y-m-01'),$t,'','',false];$own=$vs==='oma';
    $in=static fn(string $n,string $l,string $val)=>'<label>'.$l.'<input type="date" name="'.$n.'" value="'.$e($val).'" max="'.$t.'"'.($n==='a'||$n==='b'?' required':'').'></label>';
    $o='<details class="dt57"'.($x?' data-on="1"':'').'><summary><span>'.($x?'<b>'.$e(pp205700_span($x[0],$x[1])).'</b> <small>võrdlus '.$e(pp205700_span($x[2],$x[3])).'</small>':'Vali kuupäevad').'</span><i>'.($x?'Muuda':'').'</i></summary>'
        .'<form method="get" action="./"><input type="hidden" name="v" value="'.$e($view).'"><div class="ab57">'.$in('a','Alates',$v[0]).$in('b','Kuni',$v[1]).'</div><fieldset><legend>Võrdle</legend>';
    foreach(['enne'=>'Sama palju eelnevaid päevi','aasta'=>'Samad kuupäevad aasta varem','oma'=>'Valin ise'] as $k=>$n)$o.='<label class="r57"><input type="radio" name="vs" value="'.$k.'"'.($k===$vs?' checked':'').'>'.$n.'</label>';
    return $o.'<div class="ab57 cd57">'.$in('c','Alates',$own?$v[2]:'').$in('d','Kuni',$own?$v[3]:'').'</div></fieldset><button type="submit">Näita</button></form></details>';
}
/**
 * Both parts side by side. The same number of days: totals, today's hours are cut from the other part too.
 * Different: an average day, today is left out because it is not over.
 */
function pp205700_compare(array $ids,array $pts,string $pk,DateTimeImmutable $now): string {
    $p=pp205700_period($pk);if(!$p)return '';[$a,$b,$c,$d]=$p;$e='pp205700_e';$t=$now->format('Y-m-d');$same=pp205700_same($pk);$open=$b>$t;
    $cut=!$same&&$open&&pp205700_len($a,$b)>1;$X=pp1861_empty();$Y=pp1861_empty();$one=0;$first='';
    foreach($ids as $id){$days=(array)($pts[$id]['days']??[]);
        foreach($days as $k=>$q)if(is_array($q)&&(int)($q['n']??0)>0&&($first===''||(string)$k<$first))$first=(string)$k;
        $x=pp1861_sum($days,$a,$cut?$t:$b);$y=pp1861_sum(pp201800_fair($days,$pk,$d,$now),$c,$d);
        if(($x['n']>0)!==($y['n']>0))$one++;$X=pp1861_merge($X,$x);$Y=pp1861_merge($Y,$y);}
    $act=static fn(array $s):int=>count(array_filter($s['days'],static fn($q)=>$q['n']>0));$nx=$act($X);$ny=$act($Y);
    if(!$nx)return ''; // the page says itself that there are no orders
    $L1=pp205700_span($a,pp205700_dt($b)->modify('-1 day')->format('Y-m-d'));$L2=pp205700_span($c,pp205700_dt($d)->modify('-1 day')->format('Y-m-d'));
    $o='<section class="panel wide vs57" id="vordlus57"><header><h2>'.pp1895_ico('chart').'Võrdlus</h2></header>';
    if(!$ny)return $o.'<p class="nt57">'.$e($L2).': tellimusi ei ole või andmeid ei koguta veel.'.($first!==''?' Andmed on alates '.pp205700_dt($first)->format('j.n.Y').'.':'').'</p></section>';
    $kx=$same?1:$nx;$ky=$same?1:$ny;$n=static fn(float $v)=>pp202800_n(round($v));
    $R=[['Käive',$X['m']/$kx,$Y['m']/$ky,static fn(float $v)=>pp1881_eur0((int)round($v))],['Tellimusi',$X['n']/$kx,$Y['n']/$ky,$n],['Pitsasid',$X['p']/$kx,$Y['p']/$ky,$n]];
    if($X['mn']>0&&$Y['mn']>0)$R[]=['Keskmine tellimus',$X['m']/$X['mn'],$Y['m']/$Y['mn'],static fn(float $v)=>number_format($v/100,2,',',' ').' €'];
    $o.='<table><thead><tr><th>'.($same?'Kokku':'Keskmiselt päevas').'</th><th>'.$e($L1).'</th><th>'.$e($L2).'</th><th><span class="vh57">Muutus</span></th></tr></thead><tbody>';
    foreach($R as [$l,$v,$w,$f])$o.='<tr><th scope="row">'.$l.'</th><td><b>'.$e($f((float)$v)).'</b></td><td>'.$e($f((float)$w)).'</td><td>'.str_replace(' title="Sama kui eelmisel nädalal"','',pp1869_delta((float)$v,(float)$w)).'</td></tr>';
    $T=[];
    if($same&&$open)$T[]='Tänane päev kestab veel, seega on teise perioodi viimane päev arvestatud sama kellaajani.';
    if($cut)$T[]='Tänane päev on välja jäetud, sest see kestab veel.';
    if(!$same)$T[]='Päevi on erinev arv, seepärast on siin keskmine müügipäev: '.$nx.' ja '.$ny.' päeva.';
    elseif($nx!==$ny)$T[]='Müügipäevi: '.$nx.' ja '.$ny.'.';
    if($one)$T[]=$one===1?'1 pitseerial on tellimusi ainult ühel neist aegadest.':$one.' pitseerial on tellimusi ainult ühel neist aegadest.';
    if($first>$c)$T[]='Andmed on alates '.pp205700_dt($first)->format('j.n.Y').'.';
    return $o.'</tbody></table>'.($T?'<p class="nt57">'.$e(implode(' ',$T)).'</p>':'').'</section>';
}

/* ---------------- 248 ---------------- */
/** @return array<int,array> days of the pizzerias as they are on disk */
function pp205700_days(array $ids): array {
    $o=[];foreach($ids as $id)$o[(int)$id]=(array)(pp1847_json(pp1847_dir().'/analytics-days-'.(int)$id.'.json')['days']??[]);return $o;
}
/** One day over all pizzerias; null when nobody had an order. $usual: orders of the same weekday in the 4 weeks before, without holidays. */
function pp205700_one(array $D,string $day): ?array {
    $r=['n'=>0,'m'=>0,'p'=>0,'h'=>array_fill(0,24,0),'P'=>[],'none'=>[],'cn'=>0,'cu'=>0.0];$dt=pp205700_dt($day);
    foreach($D as $id=>$days){$x=is_array($days[$day]??null)?$days[$day]:[];$n=(int)($x['n']??0);$u=[];
        for($i=1;$i<=4;$i++){$w=$dt->modify('-'.(7*$i).' days');$k=$w->format('Y-m-d');$q=(int)($days[$k]['n']??0);if($q>0&&!isset(pp201000_holidays((int)$w->format('Y'))[$k]))$u[]=$q;}
        if($n<=0){if($u)$r['none'][]=$id;continue;}
        foreach(['n','m','p'] as $k)$r[$k]+=(int)($x[$k]??0);foreach((array)($x['h']??[]) as $h=>$q)if((int)$h>=0&&(int)$h<24)$r['h'][(int)$h]+=(int)$q;
        if(count($u)>=2){$r['cn']+=$n;$r['cu']+=array_sum($u)/count($u);}
        $r['P'][$id]=['n'=>$n,'m'=>(int)($x['m']??0)];}
    return $r['n']>0?$r:null;
}
/** The last day before $before with the same name (or any holiday when $name is '') that has orders: [day, name, data]. */
function pp205700_before(array $D,string $before,string $name,string $today): ?array {
    $first='';foreach($D as $days)foreach($days as $k=>$x)if(is_array($x)&&(int)($x['n']??0)>0&&($first===''||(string)$k<$first))$first=(string)$k;
    if($first==='')return null;
    for($y=(int)substr($before,0,4);$y>=(int)substr($first,0,4);$y--){$H=pp201000_holidays($y);krsort($H);
        foreach($H as $k=>[$n])if($k<$before&&$k<$today&&$k>=$first&&($name===''||$n===$name)&&($r=pp205700_one($D,$k)))return [$k,$n,$r];}
    return null;
}
/** One closed line; a tap shows orders, hours and dough of that day. */
function pp205700_card(string $lead,string $day,array $r,array $names): string {
    $e='pp205700_e';$n='pp202800_n';$dt=pp205700_dt($day);$H=array_filter($r['h']);
    $o='<details class="pr57"><summary><span>'.$e($lead).' <b>'.$n($r['n']).' '.($r['n']===1?'tellimus':'tellimust').'</b></span></summary><dl>';
    $row=static function(string $k,string $v)use(&$o):void{$o.='<div><dt>'.$k.'</dt><dd>'.$v.'</dd></div>';};
    if($r['cu']>0){$d=(int)round(($r['cn']/$r['cu']-1)*100);$wd=PP1861_WD_LONG[(int)$dt->format('N')];
        $row('Võrreldes tavalise päevaga ('.$e($wd).')',$d===0?'sama palju':($d>0?'+':'−').abs($d).'%');}
    $row('Käive',$e(pp1881_eur0($r['m'])));
    if($H){$m=max($H);$k=(int)array_search($m,$H,true);$row('Kõige kiirem tund',sprintf('%02d–%02d',$k,($k+1)%24).' · '.$n($m).' tell.');
        $row('Tellimusi tuli',sprintf('%02d–%02d',min(array_keys($H)),(max(array_keys($H))+1)%24));}
    if($r['p']>0){$v=(int)ceil($r['p']/PP19963_BALLS);$row('Pitsasid',$n($r['p']));$row('Tainast kulus umbes',$e(pp19180_vanni($v)));}
    $o.='</dl>';
    if(count($r['P'])>1){uasort($r['P'],static fn($a,$b)=>$b['n']<=>$a['n']);$o.='<ul>';
        foreach($r['P'] as $id=>$x)$o.='<li><span>'.$e($names[$id]??('Pitseeria '.$id)).'</span><b>'.$n($x['n']).' tell. · '.$e(pp1881_eur0($x['m'])).'</b></li>';$o.='</ul>';}
    if($r['none'])$o.='<p>Tellimusi polnud: '.$e(implode(', ',array_map(static fn($id)=>$names[$id]??('Pitseeria '.$id),$r['none']))).'.</p>';
    return $o.($r['p']>0?'<p>Tainas on arvutatud pitsade järgi: 1 vann on '.PP19963_BALLS.' pitsat.</p>':'').'</details>';
}
/** Adds the last time to every holiday of the «Pühad» panel ($html of pp202800_holidays). */
function pp205700_holidays(string $html,array $ids,DateTimeImmutable $now,array $names): string {
    if($html==='')return '';$D=pp205700_days($ids);$t=$now->format('Y-m-d');$to=$now->modify('+14 days')->format('Y-m-d');$y=(int)$now->format('Y');$none=0;$i=0;
    $H=array_filter(pp201000_holidays($y)+pp201000_holidays($y+1),static fn($k)=>$k>=$t&&$k<=$to,ARRAY_FILTER_USE_KEY);ksort($H);$H=array_map(null,array_keys($H),array_column($H,0));
    $html=(string)preg_replace_callback('~</em></li>~',static function()use(&$i,&$none,$H,$D,$t,$names):string{
        [$k,$n]=$H[$i++]??['',''];$b=$k!==''?pp205700_before($D,$k,$n,$t):null;if(!$b){$none++;return '</em></li>';}
        return '</em>'.pp205700_card('Viimati '.pp205700_dt($b[0])->format('j.n.Y').':',$b[0],$b[2],$names).'</li>';
    },$html);
    if(!$none)return $html;$b=pp205700_before($D,$t,'',$t);
    $x='<div class="la57"><p>'.($none<$i?'Kui real pole eelmist korda, siis selle päeva kohta andmeid veel pole.':'Eelmise korra kohta andmeid veel pole.').'</p>'
        .($b?pp205700_card('Viimane püha andmetega, '.$b[1].' '.pp205700_dt($b[0])->format('j.n').':',$b[0],$b[2],$names):'').'</div>';
    return (string)preg_replace('~</ul><p class="nt10">~','</ul>'.str_replace(['\\','$'],['\\\\','\\$'],$x).'<p class="nt10">',$html,1);
}
