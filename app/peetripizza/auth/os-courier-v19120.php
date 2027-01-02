<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.12 — Robinsoni OS «Kuller ootab» (owner 16.12, pick 3 of six): how long a ready pizza waits for the courier.
 * Read only. Uses what the kitchens already keep for 31 days: private_data/handed-<id>.json (ready_at, handed_at, serving)
 * and private_data/pickup-<id>.json (who pressed Üle antud). Nothing new is stored, nothing is sent to peetripizza.ee,
 * no customer data is read out (only times and the serving type).
 * Counted: LIVE orders with serving = delivery, wait = handed_at − ready_at between 0 and 120 minutes.
 * Left out: automatic handovers («Peetri paneel», «Automaatselt»): their time is the ready time, not a real handover.
 */

const PP19120_MAX_MIN=120;
const PP19120_LONG_MIN=15;

/** Courier wait for one pizzeria with handed_at in [$from,$to) (Y-m-d, Tallinn): ['n','med','long'] or null when no courier order. */
function pp19120_wait(int $id,string $from,string $to): ?array {
    $dir=dirname(__DIR__).'/private_data';
    $read=static function(string $f):array{if(!is_file($f))return [];$j=json_decode((string)@file_get_contents($f),true);return is_array($j)?$j:[];};
    $handed=$read($dir.'/handed-'.$id.'.json');if(!$handed)return null;
    $pickup=$read($dir.'/pickup-'.$id.'.json');
    $tz=new DateTimeZone('Europe/Tallinn');$w=[];
    foreach($handed as $key=>$r){
        if(!is_array($r)||!str_starts_with((string)$key,'live:')||($r['serving']??'')!=='delivery')continue;
        $actor=is_array($pickup[$key]??null)?(string)($pickup[$key]['actor']??''):'';
        if($actor==='Peetri paneel'||$actor==='Automaatselt')continue;
        if(!is_string($r['ready_at']??null)||!is_string($r['handed_at']??null)||$r['ready_at']===''||$r['handed_at']==='')continue;
        try{$h=new DateTimeImmutable($r['handed_at']);$ra=new DateTimeImmutable($r['ready_at']);}catch(Throwable){continue;}
        $d=$h->setTimezone($tz)->format('Y-m-d');if($d<$from||$d>=$to)continue;
        $m=($h->getTimestamp()-$ra->getTimestamp())/60;
        if($m<0||$m>PP19120_MAX_MIN)continue;
        $w[]=$m;
    }
    if(!$w)return null;
    sort($w);$n=count($w);$med=$n%2?$w[intdiv($n,2)]:($w[$n/2-1]+$w[$n/2])/2;
    return ['n'=>$n,'med'=>$med,'long'=>count(array_filter($w,static fn($m)=>$m>PP19120_LONG_MIN))];
}

/** v21.0.97: the number on its tile: «4 min», with more pizzerias «4–9 min». */
function pp19120_hint(array $ids,DateTimeImmutable $now): string {
    $m=[];foreach($ids as $id)if($x=pp19120_wait((int)$id,$now->modify('-6 days')->format('Y-m-d'),$now->modify('+1 day')->format('Y-m-d')))$m[]=(int)round($x['med']);
    return !$m?'':(min($m)===max($m)?'':min($m).'–').max($m).' min';
}
/** The «Kuller ootab» panel for the Täna view: last 7 days, one row per pizzeria with courier orders. '' when there is none. */
function pp19120_panel(array $ids,DateTimeImmutable $now,callable $nameOf,callable $brandChip): string {
    $from=$now->modify('-6 days')->format('Y-m-d');$to=$now->modify('+1 day')->format('Y-m-d');
    $rows=[];foreach($ids as $id){$x=pp19120_wait((int)$id,$from,$to);if($x)$rows[(int)$id]=$x;}
    if(!$rows)return '';
    uasort($rows,static fn($a,$b)=>$b['med']<=>$a['med']);
    $worst=count($rows)>1&&reset($rows)['med']>end($rows)['med']?array_key_first($rows):null;
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $min=static fn(float $m):string=>number_format(round($m),0,',','').' min';
    $o='<section class="panel wide cmpwrap69 kl97" id="kuller"><header><h2>'.(function_exists('pp1895_ico')?pp1895_ico('clock'):'').'Kuller ootab</h2><p>Viimased 7 päeva.</p></header>';
    $o.='<div class="tablewrap"><table class="report cmp69"><caption class="sr">Kuller ootab, 7 päeva</caption><thead><tr><th>Pitseeria</th><th>Kulleri tellimusi</th><th>Tavaliselt ootab</th><th>Üle '.PP19120_LONG_MIN.' min</th></tr></thead><tbody>';
    foreach($rows as $id=>$x){
        $o.='<tr><th>'.$brandChip($id).$e($nameOf($id)).'</th><td data-l="Kulleri tellimusi">'.(int)$x['n'].'&nbsp;tell.</td>';
        $o.='<td data-l="Tavaliselt ootab"'.($id===$worst?' class="w69"':'').'>'.str_replace(' ','&nbsp;',$e($min($x['med']))).'</td>';
        $o.='<td data-l="Üle '.PP19120_LONG_MIN.' min">'.(int)$x['long'].'&nbsp;üle&nbsp;'.PP19120_LONG_MIN.'&nbsp;min</td></tr>';
    }
    $o.='</tbody></table></div><p class="nt97">Viimased 7 päeva. Aeg nupust Valmis kuni Üle antud, ainult kulleri tellimused. Mida vähem, seda soojem pitsa.</p></section>';
    return $o;
}
