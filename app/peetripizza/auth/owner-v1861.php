<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.61 — Omaniku keskus «вау» (owner 07.12: больше настроек, больше информации, дизайн).
 * Helpers only: period totals from analytics-days-<id>.json, customer stars kept from LIVE, last dough order,
 * and small server-drawn SVG charts (no chart library, nothing loaded from outside, works with the page CSP).
 * Reads only our own private_data files. Nothing is sent to peetripizza.ee.
 */

/* ---------- customer stars (peetripizza.ee feedback) ----------
 * LIVE (api/live.php) already gets {taste,service,process} 1–5 on finished orders (v18.59). We keep only the numbers per
 * order id and the day: private_data/ratings-<id>.json = {"r":{"live-…":{"d":"2026-12-07","t":5,"s":4,"p":5}}}.
 * No text, no name, no phone. Kept 120 days, max 5000 rows. Written only when something new arrived. */
/** First word of the customer's name only (owner 14.12 «не видно кто написал»), max 20 letters. Never phone/address/email. */
function pp1895_first_name(string $full): string {
    $full=trim(preg_replace('/\s+/u',' ',$full)??'');if($full===''||str_contains($full,'@')||preg_match('/\d{3}/',$full))return '';
    $w=explode(' ',$full)[0];return mb_substr(preg_replace('/[^\p{L}\-\']/u','',$w)??'',0,20,'UTF-8');
}
function pp1861_ratings_file(int $id): string {return dirname(__DIR__).'/private_data/ratings-'.$id.'.json';}
function pp1861_ratings(int $id): array {
    $f=pp1861_ratings_file($id);
    if(!is_file($f)||@filesize($f)>8000000)return []; // v21.0.46: 5000 rows with comments are over 2 MB
    $j=json_decode((string)@file_get_contents($f),true);
    return is_array($j)&&is_array($j['r']??null)?$j['r']:[];
}
function pp1861_ratings_capture(int $id,array $orders): void {
    if($id<1)return;
    $tz=new DateTimeZone('Europe/Tallinn');$new=[];
    foreach($orders as $o){
        if(!is_array($o)||!is_array($o['rating']??null))continue;
        $oid=(string)($o['id']??'');if(!preg_match('/^live-[a-f0-9]{24}$/D',$oid))continue;
        $row=['d'=>(new DateTimeImmutable('@'.intdiv((int)($o['created']??time()*1000),1000)))->setTimezone($tz)->format('Y-m-d'),'at'=>(int)($o['created']??0),'n'=>substr((string)($o['number']??''),0,24)];
        $txt=trim((string)($o['ratingText']??''));if($txt!=='')$row['c']=mb_substr($txt,0,400,'UTF-8');
        // v18.95 (owner «не видно кто написал»): first name only, nothing else about the customer
        $w=pp1895_first_name((string)($o['customerName']??''));if($w!=='')$row['w']=$w;
        foreach(['taste'=>'t','service'=>'s','process'=>'p'] as $k=>$s){$v=$o['rating'][$k]??null;if(is_numeric($v)&&$v>=1&&$v<=5)$row[$s]=round((float)$v,1);}
        if(!function_exists('pp203200_names'))require_once __DIR__.'/os-nimed-v203200.php';$i=pp203200_names((array)($o['items']??[]));if($i)$row['i']=$i; // v20.32 (41): what was in the order, for the product page
        if(isset($row['t'])||isset($row['s'])||isset($row['p']))$new[$oid]=$row;
    }
    if(!$new)return;
    // v21.0.46: one writer at a time (tablet, OS), and a damaged file is put aside instead of being written over
    require_once __DIR__.'/hoia-v214100.php';$lk=@fopen(dirname(pp1861_ratings_file($id)).'/ratings-'.$id.'.lock','c');if(!$lk||!flock($lk,LOCK_EX))return;
    $have=pp214100_json(dirname(pp1861_ratings_file($id)),'ratings',$id,'r');$changed=false;
    foreach($new as $k=>$r)if(($have[$k]??null)!=$r){$have[$k]=$r;$changed=true;}
    if(!$changed)return;
    $cut=(new DateTimeImmutable('now',$tz))->modify('-120 days')->format('Y-m-d');
    $have=array_filter($have,static fn($r)=>is_array($r)&&(string)($r['d']??'')>=$cut);
    if(count($have)>5000){uasort($have,static fn($a,$b)=>strcmp((string)$a['d'],(string)$b['d']));$have=array_slice($have,-5000,null,true);}
    $dir=dirname(__DIR__).'/private_data';if(!is_dir($dir)&&!@mkdir($dir,0700,true))return;
    $f=pp1861_ratings_file($id);$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    $js=json_encode(['r'=>$have],JSON_INVALID_UTF8_SUBSTITUTE);if(!is_string($js)||@file_put_contents($tmp,$js,LOCK_EX)!==strlen($js)){@unlink($tmp);return;}
    @chmod($tmp,0600);if(!@rename($tmp,$f))@unlink($tmp);
}
/** Average stars for days in [from,to). Returns null when no stars. */
function pp1861_stars(array $ratings,string $from,string $to): ?array {
    $S=['t'=>[0,0],'s'=>[0,0],'p'=>[0,0]];$n=0;$all=[0,0];$dist=[1=>0,2=>0,3=>0,4=>0,5=>0];
    foreach($ratings as $r){$d=(string)($r['d']??'');if($d<$from||$d>=$to)continue;$n++;$sum=0;$c=0;
        foreach($S as $k=>$_)if(isset($r[$k])){$S[$k][0]+=$r[$k];$S[$k][1]++;$sum+=$r[$k];$c++;}
        if($c){$avg=$sum/$c;$all[0]+=$avg;$all[1]++;$dist[max(1,min(5,(int)round($avg)))]++;}}
    if(!$n||!$all[1])return null;
    $o=['n'=>$n,'avg'=>round($all[0]/$all[1],1),'dist'=>$dist];
    foreach(['t'=>'taste','s'=>'service','p'=>'process'] as $k=>$name)$o[$name]=$S[$k][1]?round($S[$k][0]/$S[$k][1],1):null;
    return $o;
}

/* ---------- periods and totals ---------- */
const PP1861_PERIODS=['7'=>'7 päeva','30'=>'30 päeva','kuu'=>'See kuu','eelmine'=>'Eelmine kuu','koik'=>'Kogu aeg'];
/** [from Y-m-d, to Y-m-d exclusive, prevFrom, prevTo, label] in Tallinn days. */
function pp1861_period(string $p): array {
    if(function_exists('pp205700_period')&&($own=pp205700_period($p)))return $own; // v20.57 (247): «20261201-20261224»
    $tz=new DateTimeZone('Europe/Tallinn');$t=(new DateTimeImmutable('now',$tz))->setTime(0,0);$f='Y-m-d';
    switch($p){
        case '30': $a=$t->modify('-29 days');$b=$t->modify('+1 day');$pa=$a->modify('-30 days');$pb=$a;break;
        case 'kuu': $a=$t->modify('first day of this month');$b=$t->modify('+1 day');$len=(int)$a->diff($b)->days;$pa=$a->modify('first day of last month');$pb=$pa->modify('+'.$len.' days');break;
        case 'eelmine': $a=$t->modify('first day of last month');$b=$t->modify('first day of this month');$pa=$a->modify('first day of last month');$pb=$a;break;
        case 'koik': $a=$t->modify('-729 days');$b=$t->modify('+1 day');$pa=$a;$pb=$a;break; // v18.93: from the first day with data (omanik.php narrows it), nothing to compare with
        default: $p='7';$a=$t->modify('-6 days');$b=$t->modify('+1 day');$pa=$a->modify('-7 days');$pb=$a;
    }
    return [$a->format($f),$b->format($f),$pa->format($f),$pb->format($f),PP1861_PERIODS[$p],$p];
}
/** Sum of analytics days in [from,to). Keeps hours (h), service split (s), products (z) and the per-day list. */
function pp1861_sum(array $days,string $from,string $to): array {
    $T=['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'late'=>0,'dl'=>0,'ps'=>0,'pn'=>0,'h'=>array_fill(0,24,0),'s'=>['k'=>0,'d'=>0,'h'=>0],'z'=>[],'x'=>[],'days'=>[],'wh'=>[]];
    foreach($days as $d=>$x){
        if(!is_array($x)||!is_string($d)||$d<$from||$d>=$to)continue;
        foreach(['n','m','mn','p','late','dl','ps','pn'] as $k)$T[$k]+=(float)($x[$k]??0);
        $wd=(int)(new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn')))->format('N');
        foreach((array)($x['h']??[]) as $h=>$c){$h=(int)$h;if($h<0||$h>23)continue;$T['h'][$h]+=(int)$c;$T['wh'][$wd][$h]=($T['wh'][$wd][$h]??0)+(int)$c;}
        foreach(['k','d','h'] as $k)$T['s'][$k]+=(int)($x['s'][$k]??0);
        foreach((array)($x['z']??[]) as $nm=>$q)if(is_string($nm))$T['z'][$nm]=($T['z'][$nm]??0)+(int)$q;
        foreach((array)($x['x']??[]) as $nm=>$q)if(is_string($nm))$T['x'][$nm]=($T['x'][$nm]??0)+(int)$q; // v19.32 Lisandid
        $T['days'][$d]=['n'=>(int)($x['n']??0),'m'=>(int)($x['m']??0)];
    }
    if(function_exists('pp202800_names'))$T['z']=pp202800_names($T['z']); // v20.28 (4)
    arsort($T['z']);arsort($T['x']);
    return $T;
}
function pp1861_merge(array $a,array $b): array {
    foreach(['n','m','mn','p','late','dl','ps','pn'] as $k)$a[$k]+=$b[$k];
    for($h=0;$h<24;$h++)$a['h'][$h]+=$b['h'][$h];
    foreach(['k','d','h'] as $k)$a['s'][$k]+=$b['s'][$k];
    foreach($b['z'] as $nm=>$q)$a['z'][$nm]=($a['z'][$nm]??0)+$q;arsort($a['z']);
    $a['x']=$a['x']??[];foreach((array)($b['x']??[]) as $nm=>$q)$a['x'][$nm]=($a['x'][$nm]??0)+$q;arsort($a['x']);
    foreach($b['days'] as $d=>$x){$a['days'][$d]['n']=($a['days'][$d]['n']??0)+$x['n'];$a['days'][$d]['m']=($a['days'][$d]['m']??0)+$x['m'];}
    foreach($b['wh'] as $wd=>$hs)foreach($hs as $h=>$c)$a['wh'][$wd][$h]=($a['wh'][$wd][$h]??0)+$c;
    return $a;
}
function pp1861_empty(): array {return pp1861_sum([],'1','0');}

/** Last dough order of a pizzeria (internal list, dough-<id>.json). */
function pp1861_dough_last(int $id): ?array {
    $f=dirname(__DIR__).'/private_data/dough-'.$id.'.json';
    if(!is_file($f)||@filesize($f)>2500000)return null;
    $j=json_decode((string)@file_get_contents($f),true);
    if(!is_array($j)||!$j)return null;
    $r=end($j);if(!is_array($r))return null;
    return ['delivery'=>(string)($r['delivery_date']??''),'status'=>(string)($r['status']??''),'packages'=>(int)($r['total_packages']??0),'created'=>(string)($r['created_at']??'')];
}

/* ---------- formatting ---------- */
function pp1861_eur(int|float $cents,bool $short=false): string {
    $v=$cents/100;
    if($short&&$v>=10000)return number_format($v/1000,1,',',' ').' k€';
    return number_format($v,$short?0:2,',',' ').' €';
}
function pp1861_delta(float $now,float $before,bool $lowerIsBetter=false): string {
    if($before<=0)return '';
    $d=(int)round(($now-$before)*100/$before);if($d===0)return '<span class="dl flat">sama kui enne</span>';
    $good=$lowerIsBetter?$d<0:$d>0;
    return '<span class="dl '.($good?'up':'down').'">'.($d>0?'+':'−').abs($d).'%</span>';
}
const PP1861_WD=[1=>'E',2=>'T',3=>'K',4=>'N',5=>'R',6=>'L',7=>'P'];
const PP1861_WD_LONG=[1=>'esmaspäev',2=>'teisipäev',3=>'kolmapäev',4=>'neljapäev',5=>'reede',6=>'laupäev',7=>'pühapäev'];

/* ---------- charts (inline SVG, drawn on the server) ---------- */
function pp1861_e(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
/** Nice round top for an axis. */
function pp1861_nice(float $max): float {
    if($max<=0)return 1;$p=10**floor(log10($max));
    foreach([1,2,2.5,5,10] as $m)if($m*$p>=$max)return $m*$p;
    return 10*$p;
}
/**
 * Today vs the same weekday a week ago: orders added up hour by hour (the owner's «are we ahead?»).
 * $today and $before are 24 hourly counts. Only hours up to now are drawn for today.
 */
function pp1861_race_svg(array $today,array $before,int $nowHour,string $beforeLabel): string {
    $from=10;$to=23; // the kitchen day; widened if orders came earlier/later
    for($h=0;$h<24;$h++)if(($today[$h]??0)+($before[$h]??0)>0){$from=min($from,$h);$to=max($to,$h+1);}
    $to=min(24,$to);
    $cum=static function(array $a,int $from,int $to):array{$o=[];$s=0;for($h=0;$h<$from;$h++)$s+=(int)($a[$h]??0);$o[$from]=$s;for($h=$from;$h<$to;$h++){$s+=(int)($a[$h]??0);$o[$h+1]=$s;}return $o;};
    $A=$cum($today,$from,$to);$B=$cum($before,$from,$to);
    $endToday=min($to,max($from,$nowHour+1));
    $max=pp1861_nice(max(4,max($B),$A[$endToday]??0));
    $W=640;$H=220;$l=34;$r=104;$t=14;$b=28;$pw=$W-$l-$r;$ph=$H-$t-$b;
    $x=static fn(int $h)=>$l+($h-$from)*$pw/max(1,$to-$from);$y=static fn(float $v)=>$t+$ph-$v*$ph/$max;
    $o='<svg class="race" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Tellimusi täna kella kaupa võrreldes '.pp1861_e($beforeLabel).'">';
    for($i=0;$i<=4;$i++){$v=$max*$i/4;$yy=round($y($v),1);$o.='<line class="grid" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$yy.'" y2="'.$yy.'"/><text class="tick" x="'.($l-8).'" y="'.($yy+4).'" text-anchor="end">'.(int)round($v).'</text>';}
    for($h=$from;$h<=$to;$h+=2)$o.='<text class="tick" x="'.round($x($h),1).'" y="'.($H-8).'" text-anchor="middle">'.sprintf('%02d',$h%24).'</text>';
    $path=static function(array $C,int $upto)use($x,$y,$from):string{$p='';foreach($C as $h=>$v){if($h>$upto)break;$p.=($p===''?'M':'L').round($x($h),1).' '.round($y($v),1).' ';}return trim($p);};
    $o.='<path class="before" d="'.$path($B,$to).'"/>';
    $bEnd=$B[$to];$yB=$y($bEnd)+4;
    $area=$path($A,$endToday);$yT=null;
    if($area!==''){$v=$A[$endToday];$cx=round($x($endToday),1);$cy=round($y($v),1);$yT=$cy+4;
        if($endToday>=$to&&abs($yT-$yB)<18){$mid=($yT+$yB)/2;if($v>=$bEnd){$yT=$mid-9;$yB=$mid+9;}else{$yT=$mid+9;$yB=$mid-9;}}}
    $o.='<text class="lbl before-l" x="'.($W-$r+8).'" y="'.round($yB,1).'">'.pp1861_e($beforeLabel).' '.$bEnd.'</text>';
    if($area!==''){
        $o.='<path class="area" d="'.$area.' L'.round($x($endToday),1).' '.round($y(0),1).' L'.round($x($from),1).' '.round($y(0),1).' Z"/>';
        $o.='<path class="today" d="'.$area.'"/>';
        $o.='<circle class="dot" cx="'.$cx.'" cy="'.$cy.'" r="5"/>';
        if($endToday>$from)$o.='<text class="lbl today-l" x="'.($endToday>=$to?$W-$r+8:$cx+10).'" y="'.round($yT,1).'">Täna '.$v.'</text>';
    }
    // invisible hour columns with a tooltip (tap or hover)
    for($h=$from;$h<$to;$h++){$x0=round($x($h),1);$w=round($pw/max(1,$to-$from),1);
        $tip=sprintf('%02d–%02d',$h%24,($h+1)%24).': täna '.(int)($today[$h]??0).', '.$beforeLabel.' '.(int)($before[$h]??0);
        $o.='<rect class="hit" x="'.$x0.'" y="'.$t.'" width="'.$w.'" height="'.$ph.'" data-tip="'.pp1861_e($tip).'"/>';}
    return $o.'</svg>';
}
/**
 * Revenue per day as columns. $series = ['peetri'=>[day=>cents], 'pappa'=>[...]] stacked in fixed order with a 2px gap.
 */
/** v18.81: $notes = [Y-m-d => owner's day note] → a small marker over that day and the note in the tooltip. */
function pp1861_days_svg(array $daysList,array $series,array $names,array $notes=[],int $H=300,string $cls=''): string { // v19.74 (5): $H, $cls for a taller phone copy
    $n=count($daysList);if(!$n)return '';
    $tot=[];foreach($daysList as $d){$s=0;foreach($series as $v)$s+=(int)($v[$d]??0);$tot[$d]=$s;}
    $max=pp1861_nice(max(1,max($tot))/100)*100;
    $W=900;$l=70;$r=10;$t=26;$b=34;$pw=$W-$l-$r;$ph=$H-$t-$b;$slot=$pw/$n;$bw=min(64,max(4,$slot*.62)); // v18.95: wider columns when there are few days
    $y=static fn(float $v)=>$t+$ph-$v*$ph/$max;
    $o='<svg class="cols'.($cls!==''?' '.$cls:'').'" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Käive päevade kaupa">';
    for($i=0;$i<=4;$i++){$v=$max*$i/4;$yy=round($y($v),1);$o.='<line class="grid" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$yy.'" y2="'.$yy.'"/><text class="tick" x="'.($l-8).'" y="'.($yy+4).'" text-anchor="end">'.pp1861_e(pp1861_eur($v,true)).'</text>';}
    $best=$tot?array_search(max($tot),$tot,true):null;$step=max(1,(int)ceil($n/7)); // v18.92: fewer date labels, they overlapped on the phone
    foreach($daysList as $i=>$d){
        $cx=$l+$slot*$i+$slot/2;$x0=round($cx-$bw/2,1);$base=$y(0);$acc=0;$keys=array_keys($series);$lastK=null;
        foreach($keys as $k)if((int)($series[$k][$d]??0)>0)$lastK=$k;
        foreach($keys as $k){$v=(int)($series[$k][$d]??0);if($v<=0)continue;
            $y1=$y($acc+$v);$y0=$y($acc);$h=max(1,$y0-$y1-($acc>0?2:0));
            $o.=$k===$lastK?'<path class="bar '.$k.'" d="M'.$x0.' '.round($y1+$h,1).' V'.round($y1+4,1).' Q'.$x0.' '.round($y1,1).' '.round($x0+4,1).' '.round($y1,1).' H'.round($x0+$bw-4,1).' Q'.round($x0+$bw,1).' '.round($y1,1).' '.round($x0+$bw,1).' '.round($y1+4,1).' V'.round($y1+$h,1).' Z"/>'
                :'<rect class="bar '.$k.'" x="'.$x0.'" y="'.round($y1,1).'" width="'.round($bw,1).'" height="'.round($h,1).'"/>';
            $acc+=$v;}
        $dt=new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn'));
        if($i%$step===0||($i===$n-1&&($n-1)%$step>=(int)ceil($step*0.8)))$o.='<text class="tick" x="'.round($cx,1).'" y="'.($H-8).'" text-anchor="'.($i===$n-1&&$n>8?'end':'middle').'">'.($n<=8?PP1861_WD[(int)$dt->format('N')].' ':'').$dt->format('j.n').'</text>';
        if($d===$best&&$tot[$d]>0)$o.='<text class="lbl" x="'.round($cx,1).'" y="'.round($y($tot[$d])-6,1).'" text-anchor="middle">'.pp1861_e(pp1861_eur($tot[$d],true)).'</text>';
        $tip=PP1861_WD_LONG[(int)$dt->format('N')].' '.$dt->format('j.n').': '.pp1861_eur($tot[$d]);
        if(isset($notes[$d])&&$notes[$d]!==''){$o.='<path class="note81" d="M'.round($cx-6,1).' '.($t-14).' h12 l-6 8 z"/>';$tip.=' · „'.$notes[$d].'”';}
        if(count($series)>1)foreach($series as $k=>$v)$tip.=', '.($names[$k]??$k).' '.pp1861_eur((int)($v[$d]??0));
        $o.='<rect class="hit" x="'.round($l+$slot*$i,1).'" y="'.$t.'" width="'.round($slot,1).'" height="'.$ph.'" data-tip="'.pp1861_e($tip).'"/>';
    }
    return $o.'</svg>';
}
/** Weekday × hour: average orders per hour (sequential green, light → dark). */
function pp1861_heat_html(array $wh,array $dayCountByWd): string {
    $from=24;$to=0;$max=0;$avg=[];
    foreach($wh as $wd=>$hs)foreach($hs as $h=>$c){if($c<=0)continue;$from=min($from,(int)$h);$to=max($to,(int)$h+1);
        $a=$c/max(1,$dayCountByWd[$wd]??1);$avg[$wd][$h]=$a;$max=max($max,$a);}
    if($max<=0)return '';
    $from=min($from,11);$to=max($to,22);
    $o='<div class="heat" role="table" aria-label="Keskmiselt tellimusi tunnis"><div class="hr" role="row"><span role="columnheader" class="wd"><span class="sr">Päev</span></span>';
    for($h=$from;$h<$to;$h++)$o.='<span role="columnheader" class="hh">'.($h%2===0?sprintf('%02d',$h):'<i class="sr">'.sprintf('%02d',$h).'</i>').'</span>';
    $o.='</div>';
    foreach(PP1861_WD as $wd=>$s){
        $o.='<div class="hr" role="row"><span role="rowheader" class="wd">'.$s.'</span>';
        for($h=$from;$h<$to;$h++){$a=$avg[$wd][$h]??0;$lvl=$a<=0?0:max(1,min(6,(int)ceil($a/$max*6)));
            $tip=ucfirst(PP1861_WD_LONG[$wd]).' '.sprintf('%02d–%02d',$h,($h+1)%24).': keskmiselt '.number_format($a,1,',','').' tellimust';
            $o.='<span role="cell" class="c l'.$lvl.'" data-tip="'.pp1861_e($tip).'"></span>';}
        $o.='</div>';
    }
    return $o.'<div class="heatkey" aria-hidden="true"><span>vähem</span><i class="c l1"></i><i class="c l2"></i><i class="c l3"></i><i class="c l4"></i><i class="c l5"></i><i class="c l6"></i><span>rohkem</span></div></div>';
}
/** A horizontal bar as tiny SVG (the page CSP allows no inline style attributes). $pct 0–100. */
function pp1861_hbar(float $pct,string $class=''): string {
    $w=max(0.0,min(100.0,$pct));
    return '<svg class="hb '.$class.'" viewBox="0 0 100 12" preserveAspectRatio="none" aria-hidden="true"><rect class="tr" width="100" height="12" rx="2" ry="6"/>'.($w>0?'<rect class="fl" width="'.round(max(1.2,$w),1).'" height="12" rx="2" ry="6"/>':'').'</svg>';
}
/** 100% split bar (kaasa / kuller / kohapeal) as SVG with a 2px gap. $parts = [class=>[count,label]]. */
function pp1861_split_svg(array $parts): string {
    $tot=0;foreach($parts as [$n])$tot+=$n;if($tot<=0)return '';
    $W=600;$gap=2;$k=count(array_filter($parts,static fn($p)=>$p[0]>0));$avail=$W-$gap*max(0,$k-1);$x=0;
    $o='<svg class="split" viewBox="0 0 '.$W.' 22" preserveAspectRatio="none" aria-hidden="true">';
    foreach($parts as $c=>[$n,$lab]){if($n<=0)continue;$w=$avail*$n/$tot;
        $o.='<rect class="'.$c.'" x="'.round($x,1).'" width="'.round($w,1).'" height="22" data-tip="'.pp1861_e($lab.': '.$n.' tellimust').'"/>';$x+=$w+$gap;}
    return $o.'</svg>';
}
/** Newest reviews in [from,to): [{d,at,n,avg,t,s,p,c}], those with words first in time order. */
function pp1861_reviews(array $ratings,string $from,string $to,int $max=10): array {
    $o=[];foreach($ratings as $r){$d=(string)($r['d']??'');if($d<$from||$d>=$to)continue;$v=[];foreach(['t','s','p'] as $k)if(isset($r[$k]))$v[]=(float)$r[$k];if(!$v)continue;
        $o[]=['d'=>$d,'at'=>(int)($r['at']??0),'n'=>(string)($r['n']??''),'avg'=>round(array_sum($v)/count($v),1),'t'=>$r['t']??null,'s'=>$r['s']??null,'p'=>$r['p']??null,'c'=>(string)($r['c']??''),'w'=>(string)($r['w']??'')];}
    usort($o,static fn($a,$b)=>[$b['d'],$b['at']]<=>[$a['d'],$a['at']]);
    return array_slice($o,0,$max);
}
