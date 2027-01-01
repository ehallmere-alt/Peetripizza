<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.42 — Robinsoni OS statistics (owner 18.12 «Го все», item 5 «сравнение недели с прошлой и топ пицц по точкам»):
 *  1 Aruanne → «See nädal ja eelmine»: käive, tellimusi, pitsasid with ▲▼ (no «Keskmine tšekk»: removed from OS in 19.17). Calendar week from Monday;
 *    last week counts only up to the same weekday and hour (pp1869_lastweek_sofar), so Monday morning is not «−90%».
 *  2 the same block: E–P bars, this week next to last week.
 *  3 the same block: one line per pizzeria — this week, last week, ▲▼.
 *  4 Aruanne → «Pitsad pitseeriate kaupa»: top 5 pizzas of every pizzeria for the chosen period, top 10 on a tap.
 *  5 ▲▼ in pieces next to every pizza vs the previous period, «uus» when it was not sold then.
 *  6 pizzeria page: the week block for one pizzeria and ▲▼ next to its pizzas.
 * Only reads analytics days we already keep. Nothing is written, nothing is sent anywhere.
 */

function pp19420_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** Calendar week of $now (Monday …) and the fair part of last week. $days = analytics days of one pizzeria. */
function pp19420_week(array $days,DateTimeImmutable $now): array {
    $tz=new DateTimeZone('Europe/Tallinn');$now=$now->setTimezone($tz);$f='Y-m-d';
    $mon=$now->setTime(0,0)->modify('monday this week');$wd=(int)$now->format('N');$h=(int)$now->format('G');
    $tom=$now->setTime(0,0)->modify('+1 day');
    $cur=pp1861_sum($days,$mon->format($f),$tom->format($f));
    $pMon=$mon->modify('-7 days');$pSame=$pMon->modify('+'.($wd-1).' days');
    $full=pp1861_sum($days,$pMon->format($f),$pSame->format($f));
    $same=pp1861_sum($days,$pSame->format($f),$pSame->modify('+1 day')->format($f));
    $so=pp1869_lastweek_sofar($same,$now,$wd>1);
    $prev=['n'=>$full['n']+$so['n'],'m'=>$full['m']+$so['m'],'mn'=>$full['mn']+$so['mn'],'p'=>$full['p']+$so['p']];
    $bars=[];
    for($i=0;$i<7;$i++){$d=$mon->modify('+'.$i.' days')->format($f);$pd=$pMon->modify('+'.$i.' days')->format($f);
        $bars[$i+1]=['c'=>$i<$wd?(int)($cur['days'][$d]['m']??0):null,'p'=>(int)(pp1861_sum($days,$pd,$pMon->modify('+'.($i+1).' days')->format($f))['m'])];}
    return ['cur'=>['n'=>(int)$cur['n'],'m'=>(int)$cur['m'],'mn'=>(int)$cur['mn'],'p'=>(int)$cur['p']],'prev'=>$prev,'bars'=>$bars,'wd'=>$wd,'mon'=>$mon];
}

/** Sum of several pizzerias' weeks. */
function pp19420_merge(array $W): array {
    $o=null;
    foreach($W as $w){if($o===null){$o=$w;continue;}
        foreach(['cur','prev'] as $k)foreach(['n','m','mn','p'] as $q)$o[$k][$q]+=$w[$k][$q];
        foreach($w['bars'] as $i=>$b){$o['bars'][$i]['p']+=$b['p'];if($b['c']!==null)$o['bars'][$i]['c']=(int)$o['bars'][$i]['c']+$b['c'];}}
    return $o??[];
}

/** Paired bars E–P: last week grey, this week green; days still to come only grey. */
function pp19420_bars_svg(array $bars,int $wd): string {
    $W=700;$H=150;$top=10;$bot=2;$mx=1;foreach($bars as $b)$mx=max($mx,(int)$b['p'],(int)$b['c']);
    $col=$W/7;$bw=min(30,$col*0.3);$ch=$H-$top-$bot;
    $o='<svg class="wk41s" viewBox="0 0 '.$W.' '.$H.'" preserveAspectRatio="none" role="img" aria-label="Käive päevade kaupa: see nädal ja eelmine nädal">';
    $o.='<line class="ax41" x1="0" y1="'.($H-$bot).'" x2="'.$W.'" y2="'.($H-$bot).'"/>';
    foreach($bars as $i=>$b){$cx=($i-0.5)*$col;
        $hp=$b['p']*$ch/$mx;$o.='<rect class="bp41" x="'.round($cx-$bw-1,1).'" y="'.round($H-$bot-$hp,1).'" width="'.round($bw,1).'" height="'.round(max(1.5,$hp),1).'" rx="4"><title>'.pp19420_e('Eelmine '.PP1861_WD[$i].': '.pp1881_eur0($b['p'])).'</title></rect>';
        if($b['c']!==null){$hc=$b['c']*$ch/$mx;$o.='<rect class="bc41'.($i===$wd?' now':'').'" x="'.round($cx+1,1).'" y="'.round($H-$bot-$hc,1).'" width="'.round($bw,1).'" height="'.round(max(1.5,$hc),1).'" rx="4"><title>'.pp19420_e(PP1861_WD[$i].': '.pp1881_eur0($b['c'])).'</title></rect>';}
    }
    // day letters as HTML under the chart: SVG text gets too small on a phone
    $o.='</svg><ol class="wd41" aria-hidden="true">';foreach($bars as $i=>$_)$o.='<li'.($i===$wd?' class="now"':'').'>'.PP1861_WD[$i].'</li>';
    return $o.'</ol>';
}

/** ▲▼ in pieces for one pizza; «uus» when the previous period had orders but not this pizza. */
function pp19420_pz(int $q,?array $prevZ,string $name): string {
    if($prevZ===null)return '';
    $p=(int)($prevZ[$name]??0);
    if($p===0)return $q>0?'<span class="pz41 new">uus</span>':'';
    $d=$q-$p;if($d===0)return '';
    return '<span class="pz41 '.($d>0?'up':'down').'" title="'.pp19420_e('Enne: '.$p.' tk').'">'.($d>0?'▲ ':'▼ ').abs($d).'</span>';
}

/** Numbered list of pizzas with bar and ▲▼ (same look as «Populaarsemad pitsad»). */
function pp19420_pz_list(array $pz,?array $prevZ,int $from=1,array $brands=[]): string {
    if(!$pz)return '';$mx=max(1,max($pz));$o='<ol class="pop21l pz41l" start="'.$from.'">';$i=$from-1;
    foreach($pz as $n=>$q){$i++;$o.='<li><span class="n21">'.$i.'</span><span class="nm21">'.pp207000_pic((string)$n,$brands).pp203000_a((string)$n).'</span>'.pp1861_hbar($q*100/$mx).'<b>'.(int)$q.' tk'.(pp19420_pz((int)$q,$prevZ,(string)$n)?:($prevZ!==null?'<span class="pz41 eq11">=</span>':'')).'</b></li>';}
    return $o.'</ol>';
}

/**
 * (1)(2)(3)(6) «See nädal ja eelmine». $ids — pizzerias to show; $pts[id]['days']; one pizzeria → no per-pizzeria lines.
 * $link — per-pizzeria lines open the pizzeria page.
 */
function pp19420_week_html(array $ids,array $pts,callable $nameOf,callable $brandChip,DateTimeImmutable $now): string {
    $e='pp19420_e';$W=[];foreach($ids as $id)if(isset($pts[$id]))$W[$id]=pp19420_week((array)($pts[$id]['days']??[]),$now);
    if(!$W)return '';$T=pp19420_merge($W);$c=$T['cur'];$p=$T['prev'];
    if($c['n']<=0&&$p['n']<=0)return '';
    $wd=$T['wd'];$h=$now->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('H:i');
    $sub=$wd===1?'Täna kuni '.$h.' · eelmine esmaspäev sama ajani':'E–'.PP1861_WD[$wd].' kuni '.$h.' · eelmine nädal sama ajani';
    $tiles=[['Käive',pp1881_eur0($c['m']),pp1869_delta((float)$c['m'],(float)$p['m']),pp1881_eur0((int)round($p['m']))],
            ['Tellimusi',(string)$c['n'],pp1869_delta((float)$c['n'],(float)$p['n']),(string)round($p['n'])],
            ['Pitsasid',(string)$c['p'],pp1869_delta((float)$c['p'],(float)$p['p']),(string)round($p['p'])]];
    $title='See nädal ja eelmine';$was='eelmine';$ph='';$bars=$T['bars'];$leg=['See nädal','Eelmine nädal'];$mark=$wd;
    // v21.0.29: on Monday this week is only today, the same numbers as on the green tile: the page of one pizzeria shows the whole last week instead
    if(count($ids)===1&&$wd===1&&($L=pp212900_lastweek((array)($pts[$ids[0]]['days']??[]),$T['mon']))){['title'=>$title,'sub'=>$sub,'tiles'=>$tiles,'was'=>$was,'ph'=>$ph,'bars'=>$bars,'leg'=>$leg]=$L;$mark=0;}
    $o='<section class="panel wide wk41" id="nadal41"><header><h2>'.pp1895_ico('chart').$title.'</h2></header><p class="sub41">'.$e($sub).'</p><ul class="wk41t">';
    foreach($tiles as [$l,$v,$d,$pv])$o.='<li><span class="l41">'.$e($l).'</span><b>'.$e($v).'</b>'.$d.($pv===''?'':'<small>'.$was.' '.str_replace(' ',"\u{a0}",$e($pv)).'</small>').'</li>';
    $o.='</ul>'.$ph.'<figure class="wk41f">'.pp19420_bars_svg($bars,$mark).'<ul class="leg41"><li class="lc41"><i></i>'.$leg[0].'</li><li class="lp41"><i></i>'.$leg[1].'</li></ul></figure>';
    if(count($W)>1){
        $rows=array_filter($W,static fn($w)=>$w['cur']['n']>0||$w['prev']['n']>0);
        uasort($rows,static fn($a,$b)=>$b['cur']['m']<=>$a['cur']['m']);
        if($rows){$o.='<ol class="wk41p">';
            foreach($rows as $id=>$w)$o.='<li><a href="?v=koht&amp;id='.(int)$id.'"><span class="w41">'.$brandChip((int)$id).'<b>'.$e($nameOf((int)$id)).'</b></span>'
                .'<span class="v41"><b>'.$e(pp1881_eur0($w['cur']['m'])).'</b>'.pp1869_delta((float)$w['cur']['m'],(float)$w['prev']['m']).'<small>eelmine '.$e(pp1881_eur0((int)round($w['prev']['m']))).'</small></span></a></li>';
            $o.='</ol>';}
    }
    return $o.'</section>';
}

/** v21.0.29: the whole week before $mon (Monday) against the week before it; null while that week has no orders. */
function pp212900_lastweek(array $days,DateTimeImmutable $mon): ?array {
    $f='Y-m-d';$a=$mon->modify('-7 days');$b=$mon->modify('-14 days');
    $x=pp1861_sum($days,$a->format($f),$mon->format($f));if($x['n']<=0)return null;
    $y=pp1861_sum($days,$b->format($f),$a->format($f));$has=$y['n']>0;
    $r=static fn(DateTimeImmutable $d)=>$d->format('d.m').'–'.$d->modify('+6 days')->format('d.m');
    $t=[];foreach([['Käive','m'],['Tellimusi','n'],['Pitsasid','p']] as [$l,$k])
        $t[]=[$l,$k==='m'?pp1881_eur0((int)$x['m']):(string)(int)$x[$k],$has?pp1869_delta((float)$x[$k],(float)$y[$k]):'',$has?($k==='m'?pp1881_eur0((int)$y['m']):(string)(int)$y[$k]):''];
    $bars=[];for($i=0;$i<7;$i++){$s='+'.$i.' days';$bars[$i+1]=['c'=>(int)($days[$a->modify($s)->format($f)]['m']??0),'p'=>(int)($days[$b->modify($s)->format($f)]['m']??0)];}
    return ['title'=>'Eelmine nädal','bars'=>$bars,'leg'=>['Eelmine nädal','Nädal enne seda'],'sub'=>$r($a).($has?' · võrdlus '.$r($b):''),'tiles'=>$t,'was'=>'enne',
        'ph'=>$has&&function_exists('pp212700_period')?pp212700_html(pp212700_period($a->format($f),$mon->format($f),$b->format($f),$a->format($f))):''];
}

/** (4)(5) «Pitsad pitseeriate kaupa» for the Aruanne period. $perPt[id] = [period sum, previous period sum]. */
function pp19420_points_pz_html(array $perPt,callable $nameOf,callable $brandChip,string $plabel,bool $compare): string {
    $e='pp19420_e';$C=[];
    foreach($perPt as $id=>[$x,$y]){$all=pp1922_pizzas((array)$x['z'],1000);if(!$all)continue;$pz=array_slice($all,0,10,true);$C[$id]=['pz'=>$pz,'sum'=>array_sum($all),'prev'=>$compare&&(int)($y['n']??0)>0?(array)$y['z']:null];}
    if(count($perPt)<2||!$C)return ''; // one pizzeria: «Populaarsemad pitsad» already is its list
    uasort($C,static fn($a,$b)=>$b['sum']<=>$a['sum']);
    $o='<section class="panel wide ppz41" id="pitsad41"><header><h2>'.pp1895_ico('pizza').'Pitsad pitseeriate kaupa</h2><p>'.$e($plabel).($compare?'. ▲▼ tükkides võrreldes eelmise perioodiga.':'.').'</p></header><div class="ppz41g">';
    foreach($C as $id=>$r){$top=array_slice($r['pz'],0,5,true);$more=array_slice($r['pz'],5,null,true);
        $o.='<article class="ppz41c"><h3><a href="?v=koht&amp;id='.(int)$id.'">'.$brandChip((int)$id).'<span>'.$e($nameOf((int)$id)).'</span></a></h3>'.pp19420_pz_list($top,$r['prev'],1);
        if($more)$o.='<details class="ppz41m" id="ppz41-'.(int)$id.'"><summary>Veel '.count($more).'</summary>'.pp19420_pz_list($more,$r['prev'],6).'</details>';
        $o.='</article>';}
    return $o.'</div></section>';
}
