<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.52 — Robinsoni OS (owner 26.12, picked 188 and 189 of «36 идей, пункты 187–222»). Two rows in Aruanne → Veel aruandeid.
 *  188 «Millal koduleht oli kinni»: when the site took no orders inside the opening hours, who closed it, and how many orders usually
 *      come at that time. Closings are kept since 19.24 (closures-v19240-<id>.json), nothing new is stored. The list «Kinni panemised»
 *      moved here from «Käive tunnis».
 *  189 «Suured ja väikesed pitsad»: share of the sizes by pizzeria. Sizes are read since 20.30 («y» of the day counts), older days are not guessed.
 * Read only: the sites are not asked anything, no customer data.
 */
foreach(['os-kaebused-v19530','os-otsus-v201000'] as $f53)require_once __DIR__.'/'.$f53.'.php';unset($f53); // v21.0.53: the list of holidays
const PP205200_WEEKS=8;   // «usually» = the same weekday and hour of the 8 weeks before
const PP205200_MIN=30;    // fewer pizzas with a size than this say nothing about a pizzeria

function pp205200_e(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------- 188 Millal koduleht oli kinni ---------- */
/** Clock hours of [a,b): [[Y-m-d, weekday, hour, minutes], …]. */
function pp205200_hours(int $a,int $b): array {
    $tz=new DateTimeZone('Europe/Tallinn');$o=[];
    for($t=$a;$t<$b;){$T=(new DateTimeImmutable('@'.intdiv($t,1000)))->setTimezone($tz);$e=min($b,(intdiv(intdiv($t,1000),3600)+1)*3600000);
        $o[]=[$T->format('Y-m-d'),(int)$T->format('N'),(int)$T->format('G'),($e-$t)/60000];$t=$e;}
    return $o;
}
/**
 * Orders that usually come in these hours. A week counts when OS has that day and the site was open in that hour;
 * fewer than two such weeks for any hour = null, we do not guess.
 * $shut["Y-m-d G"] = minutes closed in that hour.
 */
function pp205200_usual(array $days,array $hours,array $shut): ?float {
    $tz=new DateTimeZone('Europe/Tallinn');$sum=0.0;
    foreach($hours as [$d,,$h,$min]){
        $D=new DateTimeImmutable($d.' 12:00',$tz);$n=0;$q=0;
        for($i=1;$i<=PP205200_WEEKS;$i++){$k=$D->modify('-'.(7*$i).' days')->format('Y-m-d');$x=$days[$k]??null;
            if(!is_array($x)||(int)($x['n']??0)<1||!is_array($x['h']??null)||($shut[$k.' '.$h]??0)>5||pp212700_name($k)!=='')continue;
            $n++;$q+=(int)($x['h'][$h]??0);}
        if($n<2)return null;
        $sum+=$q/$n*$min/60;
    }
    return $sum;
}
/**
 * [id => ['l'=>[[a,b,by,now,usual|null],…] newest first,'min'=>minutes closed,'n'=>times,'u'=>usual orders|null,'plan'=>minutes by our own opening hours]]
 * for the pizzerias that had a closing. Courier off («kuller») is in the list, not in the sums: the site still took orders.
 */
function pp205200_closed(array $ids,array $pts,string $from,string $to,DateTimeImmutable $now): array {
    $tz=new DateTimeZone('Europe/Tallinn');$ms=static fn(string $d):int=>(new DateTimeImmutable($d.' 00:00',$tz))->getTimestamp()*1000;
    $nowMs=$now->getTimestamp()*1000;$a0=$ms($from);$b0=min($ms($to),$nowMs);$o=[];
    foreach($ids as $id){$id=(int)$id;
        $sp=[...pp19240_spans($id,$a0,$b0,$nowMs),...pp19240_dspans($id,$a0,$b0,$nowMs)];if(!$sp)continue;
        $shut=[];foreach(pp19240_spans($id,$a0-PP205200_WEEKS*7*86400000,$b0,$nowMs) as [$a,$b])foreach(pp205200_hours($a,$b) as [$d,,$h,$m])$shut[$d.' '.$h]=($shut[$d.' '.$h]??0)+$m;
        $r=['l'=>[],'min'=>0.0,'n'=>0,'u'=>null,'q'=>0,'plan'=>0.0,'h'=>[]];$days=(array)($pts[$id]['days']??[]);
        foreach($sp as [$a,$b,$by,$open]){$m=($b-$a)/60000;$u=null;$isNow=$open&&$b>=$nowMs-PP19240_GAP_MS;
            if($by==='ajakava')$r['plan']+=$m;
            elseif($by!=='kuller'){$H=pp205200_hours($a,$b);$u=pp205200_usual($days,$H,$shut);$r['min']+=$m;$r['n']++;if($u!==null)$r['u']=($r['u']??0)+$u;else $r['q']++;
                foreach($H as [$d,,$h])$r['h'][$h][$d]=1;}
            if($by!=='ajakava')$r['l'][]=[$a,$b,$by,$isNow,$u];}
        if(!$r['l'])continue;
        usort($r['l'],static fn($x,$y)=>$y[0]<=>$x[0]);$o[$id]=$r;
    }
    uasort($o,static fn($x,$y)=>[$y['u']??0,$y['min']]<=>[$x['u']??0,$x['min']]);
    return $o;
}
/** The hour of the day that was closed on the most days, at least two: [hour, days] or null. */
function pp205200_worst(array $C): ?array {
    $W=[];foreach($C as $r)foreach($r['h'] as $h=>$D)foreach($D as $d=>$_)$W[$h][$d]=1;
    $b=null;foreach($W as $h=>$D)if(count($D)>1&&(!$b||count($D)>$b[1]))$b=[(int)$h,count($D)];
    return $b;
}
function pp205200_n(float $u,bool $more=false): string {if($more&&$u>=1)return 'vähemalt '.(int)round($u).' '.((int)round($u)===1?'tellimus':'tellimust'); // v21.0.53: a part of the closings could not be counted
    return $u<1?'alla 1 tellimuse':'umbes '.(int)round($u).' '.((int)round($u)===1?'tellimus':'tellimust');}
function pp205200_closed_hint(array $C): string {$m=array_sum(array_column($C,'min'));return $m>=1?pp19240_min($m):'';}
/** $seen = at least one tablet of these pizzerias has read the site: without it «nothing closed» would be a guess. */
function pp205200_closed_html(array $C,bool $seen,string $plabel,callable $nameOf,callable $chip): string {
    $e='pp205200_e';$tz=new DateTimeZone('Europe/Tallinn');
    $o='<section class="panel wide kc52" id="kinni52"><header><h2>'.pp1895_ico('clock').'Millal koduleht oli kinni</h2><p>'.$e($plabel).'. Ainult lahtiolekuajal.</p></header>';
    if(!$C)return $seen?$o.'<div class="ok52">Selles perioodis ei olnud koduleht lahtiolekuajal kordagi kinni.</div></section>':'';
    $m=array_sum(array_column($C,'min'));$n=array_sum(array_column($C,'n'));$us=array_filter(array_column($C,'u'),static fn($v)=>$v!==null);
    if($n){$o.='<p class="tw52"><b>'.$e(pp19240_min($m)).'</b> kinni, '.$n.' '.($n===1?'kord':'korda').($us?'. Sel ajal tuleb tavaliselt <b>'.pp205200_n(array_sum($us),array_sum(array_column($C,'q'))>0).'</b>':'').'.</p>';
        if($w=pp205200_worst($C))$o.='<p class="tw52">Kõige sagedamini <b>kell '.$w[0].'–'.($w[0]+1).'</b>, '.$w[1].' päeval.</p>';}
    $one=count($C)===1;$o.='<div class="kl52">';
    foreach($C as $id=>$r){
        $o.='<details'.($one?' open':'').'><summary><span class="n52">'.$chip((int)$id).$e($nameOf((int)$id)).'<small>'.($r['n']?$r['n'].'×'.($r['u']!==null?' · tavaliselt '.pp205200_n($r['u'],$r['q']>0):' · võrrelda pole veel millegagi'):'ainult kuller väljas').'</small></span><b>'.($r['n']?$e(pp19240_min($r['min'])):'—').'</b><span class="chev81" aria-hidden="true"></span></summary><ul>';
        foreach(array_slice($r['l'],0,20) as [$a,$b,$by,$isNow,$u]){$A=(new DateTimeImmutable('@'.intdiv($a,1000)))->setTimezone($tz);$B=(new DateTimeImmutable('@'.intdiv($b,1000)))->setTimezone($tz);
            $o.='<li class="by-'.$by.'"><span>'.$e(PP1861_WD[(int)$A->format('N')].' '.$A->format('j.n H:i').'–'.($isNow?'praegu':$B->format('H:i'))).'<small>'.$e(PP19240_BY[$by]).($u!==null?' · tavaliselt '.pp205200_n($u):'').'</small></span><b>'.$e(pp19240_min(($b-$a)/60000)).'</b></li>';}
        if(count($r['l'])>20)$o.='<li class="mo52">Näha on viimased 20.</li>';
        if($r['plan']>=1)$o.='<li class="mo52">Meie lahtiolekuaja järgi oli kinni veel '.$e(pp19240_min($r['plan'])).'. See on plaanitud ja ülal pole arvestatud.</li>';
        $o.='</ul></details>';}
    return $o.'</div><p class="hint">„Tavaliselt” on sama nädalapäeva ja kellaaja keskmine viimase '.PP205200_WEEKS.' nädala järgi, pühadeta. See on hinnang. Kinni panemist näeb OS siis, kui pitseeria tahvel on sees.</p></section>';
}

/* ---------- 189 Suured ja väikesed pitsad ---------- */
/** One pizzeria in [from,to): ['v'=>small,'s'=>large,'p'=>family,'o'=>thin base,'n'=>all]. */
function pp205200_sizes(array $days,string $from,string $to): array {
    $r=['v'=>0,'s'=>0,'p'=>0,'o'=>0,'n'=>0];
    foreach($days as $d=>$x){if(!is_array($x)||(string)$d<$from||(string)$d>=$to)continue;
        foreach((array)($x['y']??[]) as $k=>$q){$z=explode('|',(string)$k,2)[0];$q=(int)$q;if($q<1||!in_array($z,PP19251_SIZES,true))continue;
            $r[str_starts_with($z,'Pere')?'p':(str_starts_with($z,'S')?'s':'v')]+=$q;$r['n']+=$q;if(str_ends_with($z,'Õ'))$r['o']+=$q;}}
    return $r;
}
/** First day any of these pizzerias has sizes, '' = none yet. */
function pp205200_since(array $ids,array $pts): string {
    $f='';foreach($ids as $id)foreach((array)($pts[$id]['days']??[]) as $d=>$x)if(is_array($x)&&!empty($x['y'])&&($f===''||(string)$d<$f))$f=(string)$d;
    return $f;
}
/** @return array<int,array> pizzerias with enough pizzas, the largest share of large + family first. */
function pp205200_size_rows(array $ids,array $pts,string $from,string $to): array {
    $R=[];foreach($ids as $id){$r=pp205200_sizes((array)($pts[$id]['days']??[]),$from,$to);if($r['n']>=PP205200_MIN)$R[(int)$id]=$r;}
    uasort($R,static fn($a,$b)=>($b['s']+$b['p'])/$b['n']<=>($a['s']+$a['p'])/$a['n']);return $R;
}
function pp205200_total(array $R): array {$t=['v'=>0,'s'=>0,'p'=>0,'o'=>0,'n'=>0];foreach($R as $r)foreach($t as $k=>$_)$t[$k]+=$r[$k];return $t;}
/** Whole percents of small, large, family that add up to 100. @return array{v:int,s:int,p:int} */
function pp205200_pct(array $r): array {
    $x=[];$f=[];foreach(['v','s','p'] as $k){$q=$r[$k]*100/$r['n'];$x[$k]=(int)floor($q);$f[$k]=$q-$x[$k];}
    arsort($f);foreach(array_keys($f) as $k){if(array_sum($x)>=100)break;$x[$k]++;}
    return $x;
}
function pp205200_size_hint(array $R): string {if(!$R)return '';$t=pp205200_total($R);return 'suuri '.pp205200_pct($t)['s'].'%';}
function pp205200_size_html(array $R,string $since,string $from,string $plabel,callable $nameOf,callable $chip): string {
    if(!$R)return '';
    $e='pp205200_e';$t=pp205200_total($R);$T=pp205200_pct($t);$L=['v'=>'Väike','s'=>'Suur','p'=>'Pere'];$many=count($R)>1;$avg=($t['s']+$t['p'])/$t['n'];$low=false;
    $o='<section class="panel wide sz52" id="suurus52"><header><h2>'.pp1895_ico('pizza').'Suured ja väikesed pitsad</h2><p>'.$e($plabel).'</p></header>';
    $o.='<dl class="st52">';foreach($L as $k=>$n)$o.='<div class="z-'.$k.'"><dt>'.$n.'</dt><dd>'.$T[$k].'%</dd></div>';
    $o.='</dl>';
    if($many){$o.='<ul class="sr52">';
        foreach($R as $id=>$r){$p=pp205200_pct($r);$w=($r['s']+$r['p'])/$r['n']<$avg*.7;$low=$low||$w;$x=0;$s='';
            foreach($p as $k=>$v){if($v)$s.='<rect class="z-'.$k.'" x="'.$x.'" width="'.$v.'" height="10"/>';$x+=$v;}
            $o.='<li'.($w?' class="lo52"':'').'><span class="n52">'.$chip((int)$id).$e($nameOf((int)$id)).'</span><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true" focusable="false">'.$s.'</svg><small>väike '.$p['v'].'% · suur '.$p['s'].'% · pere '.$p['p'].'%</small></li>';}
        $o.='</ul>';}
    $o.='<p class="tw52">Õhuke põhi '.(int)round($t['o']*100/$t['n']).'%, paks põhi '.(100-(int)round($t['o']*100/$t['n'])).'%.'.($since>$from?' Suurust loeb OS alates '.(new DateTimeImmutable($since))->format('j.n.Y').'.':'').'</p>'; // the header is hidden inside «Veel aruandeid»
    return $o.($low?'<p class="hint">Kollane: suuri ja perepitsasid on alla 70% keskmisest. Seal tasub suuremat pitsat pakkuda.</p>':'').'</section>';
}
