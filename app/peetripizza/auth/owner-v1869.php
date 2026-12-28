<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.69 — Robinsoni Restoranid OS (omanik.php), owner 11.12 picked 1, 2, 4, 5, 6:
 *  1 pizzerias side by side in one table (today or 7 days, or the Aruanne period), the weakest value per column marked;
 *  2 every number in «Täna» with an arrow and % against the same weekday last week, up to the same hour;
 *  4 low customer ratings (under 4) as a list with the order number and the pizzeria;
 *  5 one health row per pizzeria: tablet, printer, app version, last order (green / red, no details);
 *  6 month report on one A4 page for print or PDF.
 * Lateness is not shown anywhere any more (owner 11.12: «опоздания уберем вообще везде»).
 * Helpers only. Reads our own private_data files; nothing is sent to peetripizza.ee. No customer data.
 */

/** Arrow + percent vs before. Green = better, red = worse. Empty when there is nothing to compare with. */
function pp1869_delta(float $now,float $before,bool $lowerIsBetter=false): string {
    if($before<=0||$now<=0)return ''; // v19.2.1: 0 today = no data yet, not «▼100%»
    $d=(int)round(($now-$before)*100/$before);
    if($d===0)return '<span class="d69 flat" title="Sama kui eelmisel nädalal">= 0%</span>';
    $good=$lowerIsBetter?$d<0:$d>0;
    return '<span class="d69 '.($good?'up':'down').'">'.($d>0?'▲ ':'▼ ').abs($d).'%</span>';
}

/**
 * Same weekday last week, only up to this hour (orders are counted per hour; money and the rest are scaled by
 * the share of that day's orders that had come in by now, so an afternoon is not compared with a whole day).
 */
function pp1869_lastweek_sofar(array $B,DateTimeImmutable|int $at,bool $few=false): array {
    // v21.0.30: with the time, the hour that is still going counts only by its minutes (same rule as pp201800_fair); at 18:05 the whole 18–19 made a false ▼
    $hNow=is_int($at)?$at:(int)$at->format('G');$part=is_int($at)?1.0:pp213000_part($at);
    $so=0.0;for($h=0;$h<=$hNow;$h++)$so+=(int)($B['h'][$h]??0)*($h===$hNow?$part:1);
    if(!is_int($at)&&!$few&&$so<3)$so=0.0; // the first minutes of the day: 2 orders against 0,3 is not «▲ 567%»
    $k=$B['n']>0?$so/$B['n']:0.0;
    return ['n'=>is_int($at)?(int)$so:$so,'m'=>$B['m']*$k,'mn'=>$B['mn']*$k,'p'=>$B['p']*$k,'ps'=>$B['ps'],'pn'=>$B['pn']];
}

/** v21.0.30: how much of the hour of $now is gone, 0…1. */
function pp213000_part(DateTimeImmutable $now): float {return (int)$now->format('i')/60;}

/** Time of the newest order the kitchen tablets saw (ms), from analytics-<id>.json. */
function pp1869_last_order(int $id): ?int {
    $f=dirname(__DIR__).'/private_data/analytics-'.$id.'.json';
    if(!is_file($f)||@filesize($f)>3000000)return null;
    $j=json_decode((string)@file_get_contents($f),true);
    if(!is_array($j)||!is_array($j['orders']??null))return null;
    $max=0;foreach($j['orders'] as $r)if(is_array($r))$max=max($max,(int)($r['c']??0),(int)($r['a']??0));
    return $max>0?$max:null;
}

/**
 * One health row per pizzeria. Each check is ok / bad / none (grey: not used there).
 * tablet: a tablet answered in the last 3 min; printer: the kitchen PC answered in the last minute (none when that
 * point never had one); version: every tablet on the server version; order: when the last order came.
 */
function pp1869_health(array $p,string $release,int $now): array {
    $tab=$p['devices']===0?'none':($p['devices_online']>0?'ok':'bad');
    $pr=$p['station_ago']===null&&!$p['print_waiting']?'none':($p['station_ago']!==null&&$p['station_ago']<=60&&$p['print_waiting']<3?'ok':'bad');
    $old=[];if($release!=='')foreach($p['versions'] as $v)if(version_compare((string)$v,$release,'<'))$old[]=$v;
    $ver=!$p['versions']?'none':($old?'bad':'ok');
    $vtext=!$p['versions']?'—':($old?implode(', ',$old):($release!==''?$release:implode(', ',$p['versions'])));
    $all=[$tab,$pr,$ver];
    return ['tablet'=>$tab,'printer'=>$pr,'version'=>$ver,'vtext'=>$vtext,'ok'=>!in_array('bad',$all,true)&&$tab!=='none'];
}

/**
 * Pizzerias side by side. $rows = [id => ['x'=>sum, 'y'=>sum before or null, 'st'=>stars or null]].
 * The weakest value in each column gets a red mark (only when at least two pizzerias had orders);
 * the pizzeria with the most marks is the weakest row.
 */
function pp1869_compare(array $rows,callable $nameOf,callable $brandChip,string $caption): string {
    $act=array_filter($rows,static fn($r)=>$r['x']['n']>0);
    $val=static function(array $r,string $c): ?float {
        $x=$r['x'];
        return match($c){'m'=>(float)$x['m'],'n'=>(float)$x['n'],'avg'=>$x['mn']?$x['m']/$x['mn']:null,'prep'=>$x['pn']?$x['ps']/$x['pn']:null,'st'=>$r['st']?(float)$r['st']['avg']:null};
    };
    $worse=['m'=>'min','n'=>'min','st'=>'min']; // v19.17 owner 17.12: «Keskmine tšekk» and «Valmistamine» columns removed
    $mark=[];$hits=[];
    if(count($act)>1)foreach($worse as $c=>$how){
        $vals=[];foreach($act as $id=>$r){$v=$val($r,$c);if($v!==null)$vals[$id]=$v;}
        if(count($vals)<2||max($vals)==min($vals))continue;
        $w=$how==='min'?min($vals):max($vals);
        foreach($vals as $id=>$v)if($v==$w){$mark[$id][$c]=true;$hits[$id]=($hits[$id]??0)+1;}
    }
    $weakest=null;if($hits){arsort($hits);$top=reset($hits);$cand=array_keys(array_filter($hits,static fn($h)=>$h===$top));
        usort($cand,static fn($a,$b)=>$rows[$a]['x']['m']<=>$rows[$b]['x']['m']);$weakest=$cand[0];}
    uasort($rows,static fn($a,$b)=>$b['x']['m']<=>$a['x']['m']);
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $td=static function(string $label,string $html,bool $bad): string {return '<td data-l="'.$label.'"'.($bad?' class="w69"':'').'>'.$html.'</td>';};
    $o='<div class="tablewrap"><table class="report cmp69"><caption class="sr">'.$e($caption).'</caption><thead><tr><th>Pitseeria</th><th>Käive</th><th>Tellimusi</th><th>Hinne</th></tr></thead><tbody>';
    foreach($rows as $id=>$r){$x=$r['x'];$y=$r['y'];$m=$mark[$id]??[];$avg=$val($r,'avg');$prep=$val($r,'prep');$st=$r['st'];
        $o.='<tr'.($id===$weakest?' class="weak69"':'').($x['n']?'':' class="empty"').'><th>'.$brandChip($id).$e($nameOf($id)).'</th>';
        $o.=$td('Käive',$e(pp1861_eur($x['m'])).($y?' '.pp1869_delta($x['m'],$y['m']):''),!empty($m['m']));
        $o.=$td('Tellimusi',(string)(int)$x['n'].($y?' '.pp1869_delta($x['n'],$y['n']):''),!empty($m['n']));
        $o.=$td('Hinne',$st?'<span class="star" aria-hidden="true">★</span> '.$e(number_format($st['avg'],1,',','')).' <small class="muted">('.(int)$st['n'].')</small>':'—',!empty($m['st']));
        $o.='</tr>';}
    $o.='</tbody></table></div>';
    if($mark)$o.='<p class="note">Punane = selles veerus kõige nõrgem.</p>';
    return $o;
}

/** Ratings under 4 (average of taste/service/process) in [from,to), newest first, with the pizzeria id. */
function pp1869_low_ratings(array $byPoint,string $from,string $to,int $max=100): array {
    $o=[];foreach($byPoint as $id=>$R)foreach(pp1861_reviews($R,$from,$to,5000) as $rv)if($rv['avg']<4){$rv['id']=(int)$id;$o[]=$rv;}
    usort($o,static fn($a,$b)=>[$b['d'],$b['at']]<=>[$a['d'],$a['at']]);
    return array_slice($o,0,$max);
}

/** Months (Y-m) that have any order in the daily totals, newest first, always including this month. */
function pp1869_months(array $pts,DateTimeImmutable $now): array {
    $m=[$now->format('Y-m')=>true];
    foreach($pts as $p)foreach(array_keys($p['days']) as $d)if(is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)&&(int)(($p['days'][$d]['n'])??0)>0)$m[substr($d,0,7)]=true;
    $k=array_keys($m);rsort($k);return $k;
}
/** v21.0.9: the month to open. Nothing chosen on the 1st–3rd = the month that just ended, the new one is still empty. */
function pp1869_month(string $want,array $list,DateTimeImmutable $now): string {
    if(in_array($want,$list,true))return $want;
    return (int)$now->format('j')<=3&&($list[1]??'')===$now->modify('first day of last month')->format('Y-m')?$list[1]:$list[0];
}
