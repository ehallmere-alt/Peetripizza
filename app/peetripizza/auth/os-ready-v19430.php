<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.43 — Robinsoni OS checked before 6.01 (owner 18.12 «Да», all six). Read only: our own files, nothing goes to peetripizza.ee.
 *  3 Frantsiisitasu: «Lepinguta: …» (turnover, no contract — the fee was silently missing), «2 lepingut korraga», which «Tasu» cannot be counted;
 *  5 (removed in v21.0.59, owner 01.01.2027 «Это убрать») «Valmis 6.01?» on the Frantsiis hub (owner): per pizzeria Juhataja, Leping, Tahvel, Kinnitatud + a line while Näidised are in.
 * No customer data. Names of pizzerias only.
 */


function pp19430_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** Contracts of $pid valid in [from,to). */
function pp19430_contracts(int $pid,string $from,string $to): array {
    if(!function_exists('pp19280_all'))return [];
    $o=[];
    foreach(pp19280_all('lepingud') as $cid=>$c){
        if((int)$c['pid']!==$pid)continue;
        if($c['start']!==''&&$c['start']>=$to)continue;
        if($c['end']!==''&&$c['end']<$from)continue;
        $o[$cid]=$c;
    }
    return $o;
}

/** Notes under Frantsiisitasu. $turnover: id => cents of the period; $fees: pp19320_fees(). */
function pp19430_fee_notes(array $turnover,array $fees,string $from,string $to,callable $nameOf): string {
    $e='pp19430_e';$none=[];$two=[];$bad=[];
    foreach($turnover as $id=>$m){$id=(int)$id;
        $n=count(pp19430_contracts($id,$from,$to));
        if($n===0&&(int)$m>0)$none[]=$nameOf($id);
        if($n>1)$two[]=$nameOf($id);
    }
    foreach($fees as $id=>$f)if(($f['cents']??null)===null)$bad[]=$nameOf((int)$id).(trim((string)($f['pay']??''))!==''?' („'.$f['pay'].'”)':' (tasu puudub)');
    $o='';
    if($none)$o.='<p class="fee430">Lepinguta: '.$e(implode(', ',$none)).'. Nende tasu siin pole. <a href="?v=fr&amp;s=lepingud&amp;id=uus">Lisa leping<i class="ar52" aria-hidden="true"></i></a></p>';
    if($two)$o.='<p class="fee430">Mitu lepingut korraga: '.$e(implode(', ',$two)).'. Arvestan seda, mis kehtib kauem.</p>';
    if($bad)$o.='<p class="fee430">Tasu ei saa arvutada: '.$e(implode(', ',$bad)).'. Kirjuta lepingusse nt „5% käibest” või „300 € kuus”.</p>';
    return $o;
}
