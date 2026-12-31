<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.55 — Robinsoni OS: what a Juhataja of one pizzeria and an empty system see.
 * The green card on Täna and the header said «0 €» when nobody had read the orders of the day yet; the pizzeria itself said «–».
 * Read only.
 */

/** Nobody has read a single order of today in any of these pizzerias, so «0 €» would be a guess. $pts = id => pp1847_point(). */
function pp215500_blind(array $ids,array $pts,DateTimeImmutable $now): bool {
    if(!$ids||!function_exists('pp211900_blind'))return false;
    foreach($ids as $id)if(!isset($pts[$id])||!pp211900_blind((int)$id,$pts[$id],$now))return false;
    return true;
}
/** «219 €», «–» or «≥ 219 €» for yesterday, all pizzerias together. One that sold nothing for a week does not count as unread. */
function pp215500_eile(array $ids,array $pts,DateTimeImmutable $now): string {
    $y=$now->modify('-1 day');$k=$y->format('Y-m-d');$from=$now->modify('-7 days')->format('Y-m-d');$end=$y->setTime(PP211900_END,0)->getTimestamp();
    $m=0.0;$n=0;$full=true;$any=false; // $any = somebody did read yesterday to the end
    foreach($ids as $id){$p=$pts[$id]??null;if(!$p)continue;$x=$p['days'][$k]??null;$m+=(float)($x['m']??0);$n+=(int)($x['n']??0);
        $used=false;foreach((array)$p['days'] as $d=>$v)if($d>=$from&&(int)($v['n']??0)>0){$used=true;break;}
        $ok=pp211900_seen((int)$id,$p)>=$end;$any=$any||$ok;if($used&&!$ok)$full=false;}
    return $full&&($any||$n>0)?pp1881_eur0($m):($n>0?'≥ '.pp1881_eur0($m):'–');
}
/** Recipes the owner wrote; the examples («Näidis») are nothing to confirm. */
function pp215500_real(array $rc): array {return array_filter($rc,static fn($r)=>is_array($r)&&empty($r['demo']));}
/** «Pitseeria pole veel alustanud» for a person with one pizzeria. */
function pp215500_none(int $n): string {return ($n===1?'Pitseeria':'Ükski pitseeria').' pole veel alustanud';}
