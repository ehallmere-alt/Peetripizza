<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.59 — days nobody has read are not days without sales.
 *  pp215900_gaps(): days of a period with no orders after the last read of the pizzeria, when the same weekday a week before had some.
 *  Aruanne compared such a week with a whole one (false ▼) and drew nothing for the day.
 *  pp215900_lost(): until which day the history was worn down before v21.0.58 (one or two orders left of a whole day).
 * Reads only what the page already has. Nothing is stored or sent.
 */
/** @return array<string,bool> */
function pp215900_gaps(int $id,array $p,string $from,string $to,DateTimeImmutable $now): array {
    $days=(array)($p['days']??[]);$today=$now->format('Y-m-d');$seen=pp211900_seen($id,$p);
    if($seen<=0){$l=array_keys(array_filter($days,static fn($x)=>is_array($x)&&(int)($x['n']??0)>0));if(!$l)return [];$seen=(new DateTimeImmutable(max($l).' 12:00',$now->getTimezone()))->getTimestamp();} // never noted: the last day with orders
    $s=(new DateTimeImmutable('@'.$seen))->setTimezone($now->getTimezone())->modify('+1 day')->format('Y-m-d');
    $o=[];$d=new DateTimeImmutable(max($from,$s).' 12:00',$now->getTimezone());
    for($i=0;$i<400&&($k=$d->format('Y-m-d'))<$to&&$k<$today;$i++,$d=$d->modify('+1 day'))
        if((int)($days[$k]['n']??0)===0&&(int)($days[$d->modify('-7 days')->format('Y-m-d')]['n']??0)>0)$o[$k]=true;
    return $o;
}
/** Last worn-down day («2026-11-20») or ''. Only days the old count could reach, and only three or more of them: one quiet day is just quiet. */
function pp215900_lost(array $days): string {
    $n=[];$w=[];foreach($days as $d=>$x)if(is_array($x)&&(int)($x['n']??0)>0){if($d>='2026-11-28')$n[]=(int)$x['n'];else $w[$d]=(int)$x['n'];}
    if(count($n)<7)return '';$avg=array_sum(array_slice($n,0,60))/min(60,count($n));if($avg<10)return '';
    $bad=array_filter($w,static fn($v)=>$v<=2);return count($bad)>=3?(string)max(array_keys($bad)):'';
}
/** One line for a report that reaches into those days; '' when everything is whole. $pts: id => point. */
function pp215900_lost_line(array $pts,string $from): string {
    $l='';$c=0;foreach($pts as $p){$x=pp215900_lost((array)($p['days']??[]));if($x!==''&&$x>=$from){$c++;$l=max($l,$x);}}
    return $c?'Kuni '.(new DateTimeImmutable($l))->format('j.n.Y').' on osa päevade andmed puudulikud'.(count($pts)>1?' ('.$c.' '.($c===1?'pitseeria':'pitseeriat').')':'').': tegelik müük oli suurem.':'';
}
/** v21.0.61 Tervis → «Müügiajalugu»: since when every day is whole, and the last copy. [state, text]. */
function pp216100_history(array $pts,array $copies,DateTimeImmutable $now): array {
    $d=static fn(string $k,int $add=0):string=>(new DateTimeImmutable($k.' 12:00'))->modify('+'.$add.' days')->format('j.n.Y');
    $from='';$lost='';foreach($pts as $p){$D=(array)($p['days']??[]);if(!$D)continue;$k=(string)min(array_keys($D));$from=$from===''?$k:min($from,$k);$lost=max($lost,pp215900_lost($D));}
    if($from==='')return ['off','Päevi pole veel kogutud'];
    [$at,$n,$m]=$copies;$t=$at>0?(new DateTimeImmutable('@'.$at))->setTimezone($now->getTimezone()):null;
    $fresh=$t!==null&&$now->getTimestamp()-$at<3*86400;
    return [$fresh?'ok':'warn',($lost!==''?'Terve alates '.$d($lost,1):'Alates '.$d($from)).'. '.($t===null?'Koopiat pole veel tehtud':'Viimane koopia '.$t->format('j.n').' kell '.$t->format('H:i').($m>0?', kuukoopiaid '.$m:''))];
}
