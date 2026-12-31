<?php
declare(strict_types=1);
/**
 * v19.80 Robinsoni OS (owner 23.12 «График можно сделать информативнее, с переключателями и чтобы было видно все»,
 * «Делаем все»): the day chart on one pizzeria's page (?v=koht) with four switches, all plain links (no JS needed):
 *   kv = k (Kokku, orders adding up) | t (Tunnid, bars per hour)
 *   ku = n (tellimused) | e (€)
 *   kd = t (täna) | e (eile) | 7 (average day of the last 7 full days)
 *   kc = n (same weekday a week before) | e (the day before) | 4 (average of the 4 same weekdays before)
 * Numbers per hour under the chart, tap on an hour for both days, one summary row (peak hour, first order, forecast),
 * even axis steps (0/2/4/6…), no wall under «now». Reads only our own private_data (analytics-days-<id>.json,
 * analytics-<id>.json for the first/last order time). Nothing goes to peetripizza.ee. No customer data.
 */

/** The switches from the query, always valid. */
function pp19800_opts(array $q): array {
    $pick=static fn(string $k,array $ok,string $def)=>in_array((string)($q[$k]??''),$ok,true)?(string)$q[$k]:$def;
    $o=['kv'=>$pick('kv',['k','t'],'k'),'ku'=>$pick('ku',['n','e'],'n'),'kd'=>$pick('kd',['t','e','7'],'t'),'kc'=>$pick('kc',['n','e','4'],'n')];
    return $o;
}

/** 24 hourly values of one day: orders (h) or cents (hm). Old days without hm: the day's money spread like its orders. */
function pp19800_hours(array $days,string $d,bool $eur): array {
    $x=is_array($days[$d]??null)?$days[$d]:[];$o=array_fill(0,24,0.0);
    $h=(array)($x['h']??[]);
    if(!$eur){foreach($h as $k=>$v){$k=(int)$k;if($k>=0&&$k<24)$o[$k]=(float)$v;}return $o;}
    if(is_array($x['hm']??null)){foreach($x['hm'] as $k=>$v){$k=(int)$k;if($k>=0&&$k<24)$o[$k]=(float)$v;}return $o;}
    $n=0;foreach($h as $v)$n+=(int)$v;$m=(float)($x['m']??0);
    if($n>0&&$m>0)foreach($h as $k=>$v){$k=(int)$k;if($k>=0&&$k<24)$o[$k]=$m*(int)$v/$n;}
    return $o;
}
/** Average of several days, hour by hour. */
function pp19800_avg(array $days,array $list,bool $eur): array {
    $o=array_fill(0,24,0.0);if(!$list)return $o;
    foreach($list as $d){$x=pp19800_hours($days,$d,$eur);for($h=0;$h<24;$h++)$o[$h]+=$x[$h];}
    for($h=0;$h<24;$h++)$o[$h]/=count($list);
    return $o;
}

/** First and last order time (H:i) of a day, from the order list (kept 35 days). */
function pp19800_first_last(int $id,string $day): ?array {
    $f=dirname(__DIR__).'/private_data/analytics-'.$id.'.json';
    if(!is_file($f)||@filesize($f)>3000000)return null;
    $j=json_decode((string)@file_get_contents($f),true);
    if(!is_array($j)||!is_array($j['orders']??null))return null;
    $tz=new DateTimeZone('Europe/Tallinn');$min=null;$max=null;
    foreach($j['orders'] as $r){if(!is_array($r))continue;$c=(int)($r['c']??$r['a']??0);if($c<=0)continue;
        $t=(new DateTimeImmutable('@'.intdiv($c,1000)))->setTimezone($tz);if($t->format('Y-m-d')!==$day)continue;
        if($min===null||$c<$min[0])$min=[$c,$t->format('H:i')];if($max===null||$c>$max[0])$max=[$c,$t->format('H:i')];}
    return $min?[$min[1],$max[1]]:null;
}

/** Even axis: a step of 1/2/5×10^k with at most 5 lines, top = a whole number of steps. */
function pp19800_axis(float $max): array {
    $max=max($max,1.0);
    foreach([1,2,5,10,20,25,50,100,200,250,500,1000,2000,2500,5000,10000,20000,50000] as $s)if($max/$s<=5)return [$s,$s*ceil($max/$s-1e-9)];
    $s=10**ceil(log10($max/5));return [$s,$s*ceil($max/$s)];
}

/** Number as people read it: whole when whole, one decimal for averages. Money in whole euros. */
function pp19800_num(float $v,bool $eur): string {
    if($eur)return number_format(round($v/100),0,',',' ').' €';
    $r=round($v,1);return abs($r-round($r))<0.05?(string)(int)round($r):number_format($r,1,',','');
}

/**
 * The chart. $A main day, $B compare day (24 values each), $endA = last hour drawn for the main day (23 = whole day).
 * $bars = Tunnid. $fc = draw the forecast (today, Kokku). Returns [svg, forecast total or null].
 */
function pp19800_svg(array $A,array $B,int $endA,string $aLabel,string $bLabel,bool $bars,bool $eur,bool $fc,bool $narrow=false,float $part=1.0): array { // v21.0.30: $part = how much of hour $endA is gone
    $from=10;$to=23;
    for($h=0;$h<24;$h++)if($A[$h]+$B[$h]>0){$from=min($from,$h);$to=max($to,$h+1);}
    $to=min(24,$to);$endH=$endA;$endA=max($from-1,min($to-1,$endA));
    $cum=static function(array $a)use($from,$to):array{$o=[];$s=0.0;for($h=0;$h<$from;$h++)$s+=$a[$h];$o[$from]=$s;for($h=$from;$h<$to;$h++){$s+=$a[$h];$o[$h+1]=$s;}return $o;};
    $CA=$cum($A);$CB=$cum($B);$endX=$endA+1;$aNow=$CA[$endX]??0.0;$bNow=$CB[$endX]??0.0;
    if($endA!==$endH)$part=1.0;$xe=$endA+$part;if($endA>=0)$bNow-=$B[$endA]*(1-$part); // the dot stands at the minute, not at the end of the hour
    $F=[];$fEnd=null;
    if($fc&&$endX<$to&&$CB[$to]>$bNow&&($aNow>0||$bNow<($eur?9000:5))){$k=$bNow>=($part<1?($eur?9000:5):0.01)?max(0.3,min(3.0,$aNow/$bNow)):1.0;for($h=$endX;$h<=$to;$h++)$F[$h]=$aNow+($CB[$h]-$bNow)*$k;$fEnd=$F[$to];}
    if($bars){$top=0.0;for($h=$from;$h<$to;$h++)$top=max($top,$A[$h],$B[$h]);}
    else $top=max($CB[$to],$aNow,$fEnd??0.0);
    if($eur)$top/=100;[$step,$max]=pp19800_axis($bars?max($top,2):max($top,4));
    // narrow = the phone copy (shown by CSS under 640 px): same data, own size, no names at the line ends
    $W=$narrow?380:680;$H=$narrow?250:260;$l=$eur?($narrow?40:52):($narrow?26:34);$r=$bars||$narrow?12:($eur?160:124);$t=22;$b=50;$pw=$W-$l-$r;$ph=$H-$t-$b;
    $n=max(1,$to-$from);$cw=$pw/$n;
    $x=static fn(float $h)=>$l+($h-$from)*$cw;$y=static fn(float $v)=>$t+$ph-($eur?$v/100:$v)*$ph/$max;
    $f1=static fn(float $v)=>round($v,1);
    $o='<svg class="race cum96 ch800'.($bars?' bars800':'').($narrow?' n800':' w800').'" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="'.pp1861_e($aLabel.' ja '.$bLabel.' kella kaupa').'">';
    for($v=0;$v<=$max+1e-9;$v+=$step){$yy=$f1($t+$ph-$v*$ph/$max);
        $o.='<line class="grid" x1="'.$l.'" x2="'.($W-$r).'" y1="'.$yy.'" y2="'.$yy.'"/><text class="tick" x="'.($l-8).'" y="'.($yy+4).'" text-anchor="end">'.($eur?number_format($v,0,',',' '):(int)$v).'</text>';}
    for($h=$from;$h<=$to;$h+=2)$o.='<text class="tick" x="'.$f1($x($h)).'" y="'.($H-6).'" text-anchor="middle">'.sprintf('%02d',$h%24).'</text>';
    $path=static function(array $C)use($x,$y,$f1):string{$p='';foreach($C as $h=>$v)$p.=($p===''?'M':'L').$f1($x($h)).' '.$f1($y($v)).' ';return trim($p);};
    if($bars){
        for($h=$from;$h<$to;$h++){$x0=$x($h);$bw=$cw*0.36;
            if($B[$h]>0)$o.='<rect class="bc800" x="'.$f1($x0+$cw*0.1).'" y="'.$f1($y($B[$h])).'" width="'.$f1($bw).'" height="'.$f1($y(0)-$y($B[$h])).'" rx="2"/>';
            if($h<=$endA&&$A[$h]>0){$ya=$y($A[$h]);$o.='<rect class="ba800" x="'.$f1($x0+$cw*0.48).'" y="'.$f1($ya).'" width="'.$f1($cw*0.42).'" height="'.$f1($y(0)-$ya).'" rx="2"/>';
                if(!$eur||$cw>=($narrow?26:40))$o.='<text class="lbl v800" x="'.$f1($x0+$cw*0.69).'" y="'.$f1($ya-6).'" text-anchor="middle">'.pp1861_e($eur?(string)(int)round($A[$h]/100):pp19800_num($A[$h],false)).'</text>';}
        }
    } else {
        $o.='<path class="before" d="'.$path($CB).'"/>';
        $Aup=[];foreach($CA as $h=>$v)if($h<$endX)$Aup[$h]=$v;$tail=' L'.$f1($x($xe)).' '.$f1($y($aNow));
        if($endX>$from){
            $o.='<path class="area a800" d="'.$path($Aup).$tail.' L'.$f1($x($xe)).' '.$f1($y(0)).' L'.$f1($x($from)).' '.$f1($y(0)).' Z"/>';
            $o.='<path class="today" d="'.$path($Aup).$tail.'"/>';
        }
        if($F)$o.='<path class="fc96" d="M'.$f1($x($xe)).' '.$f1($y($aNow)).' '.str_replace('M','L',$path($F)).'"/>';
        $lab=[['before-l',$bLabel.' '.pp19800_num($CB[$to],$eur),$y($CB[$to])+4]];
        if($endX>=$to)$lab[]=['today-l',$aLabel.' '.pp19800_num($aNow,$eur),$y($aNow)+4];
        if(count($lab)===2&&abs($lab[0][2]-$lab[1][2])<24){$mid=($lab[0][2]+$lab[1][2])/2;$up=$lab[1][2]<=$lab[0][2];$lab[1][2]=$mid+($up?-12:12);$lab[0][2]=$mid+($up?12:-12);}
        if(!$narrow)foreach($lab as [$c,$tx,$yy])$o.='<text class="lbl '.$c.'" x="'.($W-$r+8).'" y="'.$f1($yy).'">'.pp1861_e($tx).'</text>';
        if($endX<$to&&$endX>$from){$cx=$f1($x($xe));$cy=$f1($y($aNow));$o.='<circle class="dot" cx="'.$cx.'" cy="'.$cy.'" r="5"/>';
            if($aNow>0)$o.=($cy-12<$t+6)?'<text class="lbl now96" x="'.$f1($cx-10).'" y="'.$f1($cy+4).'" text-anchor="end">'.pp1861_e(pp19800_num($aNow,$eur)).'</text>':'<text class="lbl now96" x="'.$cx.'" y="'.$f1($cy-12).'" text-anchor="middle">'.pp1861_e(pp19800_num($aNow,$eur)).'</text>';}
        // (4) what came in each hour, under the chart
        if(!$narrow||!$eur||$cw>=26)for($h=$from;$h<$to&&$h<=$endA;$h++)if($A[$h]>0)$o.='<text class="hv800" x="'.$f1($x($h)+$cw/2).'" y="'.($H-26).'" text-anchor="middle">'.pp1861_e($eur?(string)(int)round($A[$h]/100):pp19800_num($A[$h],false)).'</text>';
    }
    for($h=$from;$h<$to;$h++){
        $tip=sprintf('%02d–%02d',$h%24,($h+1)%24).' · '.$aLabel.' '.($h<=$endA?pp19800_num($A[$h],$eur):'—').' · '.$bLabel.' '.pp19800_num($B[$h],$eur);
        $o.='<rect class="hit" x="'.$f1($x($h)).'" y="'.$t.'" width="'.$f1($cw).'" height="'.$ph.'" data-tip="'.pp1861_e($tip).'"/>';}
    return [$o.'</svg>',$fEnd];
}

/** Whole panel for ?v=koht: switches, chart, legend, summary row. */
function pp19800_panel(int $id,array $days,array $q,DateTimeImmutable $now,bool $blind=false): string {
    $e='pp1861_e';$o=pp19800_opts($q);$eur=$o['ku']==='e';
    $day=static fn(int $back)=>$now->modify('-'.$back.' days')->format('Y-m-d');
    $wdS=static fn(string $d)=>PP1861_WD[(int)(new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn')))->format('N')];
    $hNow=(int)$now->format('G');
    if($o['kd']==='7'){
        $main=[];$prev=[];for($i=1;$i<=7;$i++)$main[]=$day($i);for($i=8;$i<=14;$i++)$prev[]=$day($i);
        $A=pp19800_avg($days,$main,$eur);$B=pp19800_avg($days,$prev,$eur);$end=23;
        $aL='7 p keskmine';$bL='Eelmised 7 p';$single=null;
    } else {
        $back=$o['kd']==='e'?1:0;$d0=$day($back);$blind=$blind&&!$back;$single=$d0;$cb=$day($back+($o['kc']==='e'?1:7));
        $A=pp19800_hours($days,$d0,$eur);$end=$back?23:($blind?-1:$hNow);$aL=$back?'Eile':'Täna';
        if($o['kc']==='e'){$B=pp19800_hours($days,$day($back+1),$eur);$bL=$back?'Üleeile':'Eile';}
        elseif($o['kc']==='4'){$B4=array_keys(pp212700_usual(array_flip([$day($back+7),$day($back+14),$day($back+21),$day($back+28)])));$B=pp19800_avg($days,$B4,$eur);$bL=count($B4).' '.$wdS($d0).' keskm.';}
        else{$B=pp19800_hours($days,$day($back+7),$eur);$bL='Eelmine '.$wdS($d0);}
    }
    $sumA=array_sum($A);$sumB=array_sum($B);$part=$o['kd']==='t'?pp213000_part($now):1.0;
    $phd=$single===null?pp212700_period($day(7),$day(0),$day(14),$day(7)):pp212700_day($single,$cb,$o['kd']==='e'?'Eile':'Täna',$o['kc']==='4'?'':$bL); // v21.0.27: holidays are not usual days
    $blind=$blind&&$o['kd']==='t';$fcOk=$phd===''&&!$blind; // v21.0.55: nobody read today yet
    $sw=static function(string $key,array $opts,string $aria,string $cls='sw800')use($o,$q,$e):string{
        $h='<nav class="'.$cls.'" aria-label="'.$e($aria).'">';
        foreach($opts as $v=>$txt){$v=(string)$v;$p=$o;$p[$key]=$v;$href='?v=koht&amp;id='.(int)($q['id']??0);foreach($p as $k=>$pv)$href.='&amp;'.$k.'='.rawurlencode($pv);
            $h.='<a href="'.$href.'#graafik"'.($o[$key]===$v?' aria-current="true"':'').'>'.$e($txt).'</a>';}
        return $h.'</nav>';};
    $out='<div class="sws800">'.$sw('kd',['t'=>'Täna','e'=>'Eile','7'=>'7 päeva'],'Päev').$sw('kv',['k'=>'Kokku','t'=>'Tunnid'],'Vaade');
    if($o['kd']!=='7'){$wd=$wdS($day($o['kd']==='e'?1:0));$kc=['n'=>'Eelmine '.$wd,'e'=>$o['kd']==='e'?'Üleeile':'Eile','4'=>'4 nädala keskm.'];
        // v19.98 owner 24.12 «компактнее»: the compare choice is one button that opens a short list (no JS; the id keeps it open over the 20 s refresh)
        $out.='<details class="cmp98" id="vordle98"><summary><small>Võrdle</small><b>'.$e($kc[$o['kc']]).'</b></summary>'.$sw('kc',$kc,'Võrdle','cl98').'</details>';}
    else $out.='<span class="cmp98 off98"><small>Võrdlus</small><b>'.$e($bL).'</b></span>';
    $out.=$sw('ku',['n'=>'Tellimused','e'=>'€'],'Ühik').'</div>';
    if($sumA<=0&&$sumB<=0)return $out.'<p class="empty22"><svg viewBox="0 0 24 24" aria-hidden="true" class="i95"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>'.($o['kd']==='t'?($blind?'Tänaseid tellimusi pole veel loetud.':'Täna pole siin veel tellimusi olnud.'):'Selle päeva kohta andmeid pole.').'</span></p>';
    [$svg,$fEnd]=pp19800_svg($A,$B,$end,$aL,$bL,$o['kv']==='t',$eur,$fcOk&&$o['kv']==='k'&&$o['kd']==='t',false,$part);
    $svg.=pp19800_svg($A,$B,$end,$aL,$bL,$o['kv']==='t',$eur,$fcOk&&$o['kv']==='k'&&$o['kd']==='t',true,$part)[0];
    if($fcOk&&$fEnd===null&&$o['kd']==='t'){ // forecast also in Tunnid: same rule as the line
        $a=0.0;$b=0.0;$bAll=array_sum($B);for($h=0;$h<=$hNow;$h++){$a+=$A[$h];$b+=$B[$h]*($h===$hNow?$part:1);}
        if($bAll>$b){$k=$b>=($part<1?($eur?9000:5):0.01)?max(0.3,min(3.0,$a/$b)):1.0;$fEnd=$a+($bAll-$b)*$k;}}
    $out.='<figure class="chart chart90 k22c ch800f">'.$svg;
    $out.='<ul class="leg96 leg800"><li class="t"><i></i>'.$e($aL).'</li><li class="b"><i></i>'.$e($bL).'</li>'.($fEnd!==null&&$o['kv']==='k'?'<li class="f"><i></i>Prognoos</li>':'').'</ul>'.pp212700_html($phd.($phd!==''&&$o['kd']==='t'?' Prognoosi täna pole.':'')).'</figure>';
    // (4) summary row
    $peak=null;for($h=0;$h<24;$h++)if($A[$h]>0&&($peak===null||$A[$h]>$A[$peak]))$peak=$h;
    $bSo=0.0;for($h=0;$h<=$end;$h++)$bSo+=$B[$h]*($h===$end?$part:1);
    $facts=[];
    // v21.0.29: today against the same weekday is already on the green tile, the sum is not written twice
    if($o['kd']!=='t'||$o['kc']!=='n'||$sumA<=0)$facts[]=[$o['kd']==='7'?'Keskmine päev':'Kokku',$blind?'–':pp19800_num($sumA,$eur).($eur?'':' tellimust'),pp1869_delta($sumA,$bSo)];
    if($peak!==null)$facts[]=['Tipptund',sprintf('%02d–%02d',$peak,($peak+1)%24).' · '.pp19800_num($A[$peak],$eur),''];
    if($single!==null&&($fl=pp19800_first_last($id,$single)))$facts[]=['Esimene · viimane',$fl[0].' · '.$fl[1],''];
    if($fEnd!==null)$facts[]=['Prognoos õhtuks','~'.pp19800_num($eur?$fEnd:round($fEnd),$eur),''];
    if(!$facts)return $out;
    $out.='<ul class="sum800">';foreach($facts as [$k,$v,$d])$out.='<li><span>'.str_replace(' õhtuks','<i class="w208"> õhtuks</i>',$e($k)).'</span><b>'.str_replace(' tellimust','<i class="w208"> tellimust</i>',$e($v)).'</b>'.$d.'</li>'; // v20.8 (3): .w208 is computer only
    return $out.'</ul>';
}
