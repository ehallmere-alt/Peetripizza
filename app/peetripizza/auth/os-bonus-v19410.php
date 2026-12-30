<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.41 — Boonused by day, per pizzeria (owner 18.12 «Бонусы клиентов: отчёт в OS — сколько начислено и потрачено по точкам»).
 * private_data/bonus-days-<id>.json = {"YYYY-MM-DD":{"e":receipts with slices,"sl":slices added,"s":spends,"pz":free pizzas}}.
 * Numbers only: no customer, QR id, name or receipt number. Kept forever (one small row a day).
 * Written by api/bonus-v1843.php after a successful earn / spend (under the per-pizzeria bonus lock).
 * Before 19.41 only today's numbers existed (bonus-day-<id>.json, replaced every day), so the report starts on the day of the update.
 * Requires auth/official-v1843.php (pp1843_dir, pp1843_switches).
 */
/** v19.72: slices can be halves (a small pizza = 0.5): 2.5 stays 2.5, 3.0 is 3. */
function pp19410_half(mixed $v): int|float {$v=is_numeric($v)?round(max(0,(float)$v),1):0;return $v==floor($v)?(int)$v:$v;}
function pp19410_n(int|float $v): string {return str_replace('.',',',(string)pp19410_half($v));}
function pp19410_days_file(int $pid): string {return pp1843_dir().'/bonus-days-'.$pid.'.json';}

/** All stored days of one pizzeria; today's numbers from the old per-day file fill in a missing today. */
function pp19410_days(int $pid): array {
    $f=pp19410_days_file($pid);$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$out=[];
    foreach((is_array($j)?$j:[]) as $d=>$x){
        if(!is_string($d)||!preg_match('/^\d{4}-\d\d-\d\d$/D',$d)||!is_array($x))continue;
        $out[$d]=['e'=>max(0,(int)($x['e']??0)),'sl'=>pp19410_half($x['sl']??0),'s'=>max(0,(int)($x['s']??0)),'pz'=>max(0,(int)($x['pz']??0))];
    }
    $old=pp1843_dir().'/bonus-day-'.$pid.'.json';$t=is_file($old)?json_decode((string)@file_get_contents($old),true):null;
    if(is_array($t)&&is_string($t['date']??null)&&preg_match('/^\d{4}-\d\d-\d\d$/D',$t['date'])&&!isset($out[$t['date']])){
        $r=['e'=>max(0,(int)($t['earn']??0)),'sl'=>pp19410_half($t['slices']??0),'s'=>max(0,(int)($t['spend']??0)),'pz'=>max(0,(int)($t['pizzas']??0))];
        if(array_sum($r)>0)$out[$t['date']]=$r;
    }
    ksort($out);return $out;
}

/** Store one day's totals (the full day record from bonus-day-<id>.json). The caller holds the pizzeria's bonus lock. */
function pp19410_days_put(int $pid,string $date,array $day): void {
    if(!preg_match('/^\d{4}-\d\d-\d\d$/D',$date))return;
    if(!pp214700_aside(pp19410_days_file($pid)))return; // v21.0.48
    $all=pp19410_days($pid);
    $all[$date]=['e'=>max(0,(int)($day['earn']??0)),'sl'=>pp19410_half($day['slices']??0),'s'=>max(0,(int)($day['spend']??0)),'pz'=>max(0,(int)($day['pizzas']??0))];
    ksort($all);
    $f=pp19410_days_file($pid);$tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';$json=json_encode($all);
    if(is_string($json)&&@file_put_contents($tmp,$json,LOCK_EX)===strlen($json)&&@rename($tmp,$f))@chmod($f,0600);else @unlink($tmp);
}

/** Sum of one pizzeria for [from, to). */
function pp19410_sum(int $pid,string $from,string $to): array {
    $T=['e'=>0,'sl'=>0,'s'=>0,'pz'=>0];
    foreach(pp19410_days($pid) as $d=>$x){if($d<$from||$d>=$to)continue;foreach($T as $k=>$_)$T[$k]+=$x[$k];}
    return $T;
}

/** Aruanne panel «Boonused»: one line per pizzeria, network total, short lines for pizzerias with nothing. */
function pp19410_aruanne_html(array $c): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $nameOf=$c['nameOf'];$rows=[];$none=[];$off=[];$T=['e'=>0,'sl'=>0,'s'=>0,'pz'=>0];
    foreach($c['ids'] as $id){$id=(int)$id;
        $x=pp19410_sum($id,$c['from'],$c['to']);foreach($T as $k=>$_)$T[$k]+=$x[$k];
        if($x['e']+$x['s']>0){$rows[$id]=$x;continue;}
        if((pp1843_switches($id)['bonus']??false)===true)$none[]=$nameOf($id);else $off[]=$nameOf($id);
    }
    uasort($rows,static fn($a,$b)=>[$b['sl'],$b['pz']]<=>[$a['sl'],$a['pz']]);
    $pz=static fn(int $n):string=>$n===1?'1 tasuta pitsa':$n.' tasuta pitsat';
    $kord=static fn(int $n):string=>$n===1?'1 kord':$n.' korda';
    $o='<section class="panel wide bon410" id="boonused410"><header><h2>'.pp1895_ico('star').'Boonused</h2><p>'.$e($c['plabel']).'. Köögi tahvlist: kliendi QR, lõiked tšeki eest ja tasuta pitsad.</p></header>';
    if(!$rows){
        $o.='<p class="empty">Selles perioodis boonuseid ei antud.</p>'.(pp20600_never('bonus',$c['ids'])?pp20600_stub('boonus'):'');
    }else{
        $o.='<p class="sum410"><span class="g410"><b>+'.pp19410_n($T['sl']).'</b> lõiku<small>'.$kord((int)$T['e']).'</small></span>'
           .'<span class="g410"><b class="pz410">'.(int)$T['pz'].'</b> '.($T['pz']===1?'tasuta pitsa':'tasuta pitsat').($T['s']>0?'<small>'.$kord((int)$T['s']).'</small>':'').'</span></p>';
        if(count($c['ids'])>1){
            $o.='<ul class="fee360 bon410l">';
            foreach($rows as $id=>$x)$o.='<li><span class="n"><b>'.$e($nameOf($id)).'</b><small>lõiked '.$kord((int)$x['e']).' · '.$e($pz((int)$x['pz'])).'</small></span><b class="s">+'.pp19410_n($x['sl']).' <small>lõiku</small></b></li>';
            $o.='</ul>';
        }
    }
    if($rows&&$none&&count($c['ids'])>1)$o.='<p class="zero360">Boonuseid pole: '.$e(implode(', ',$none)).'</p>';
    if($off)$o.='<p class="zero360">Boonused väljas: '.$e(implode(', ',$off)).'</p>';
    $first='';foreach($c['ids'] as $id){$d=array_key_first(pp19410_days((int)$id));if(is_string($d)&&($first===''||$d<$first))$first=$d;}
    $since=$first!==''?'Lugemine algas '.(new DateTimeImmutable($first.' 12:00'))->format('j.n.Y').'.':'Lugemine algab esimesest boonusest.';
    return $o.'<p class="hint">10 lõiku = 1 tasuta pitsa. '.$e($since).'</p></section>';
}
