<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.43 — Robinsoni OS checked before 6.01 (owner 18.12 «Да», all six). Read only: our own files, nothing goes to peetripizza.ee.
 *  3 Frantsiisitasu: «Lepinguta: …» (turnover, no contract — the fee was silently missing), «2 lepingut korraga», which «Tasu» cannot be counted;
 *  5 «Valmis 6.01?» on the Frantsiis hub (owner): per pizzeria Juhataja, Leping, Tahvel, Kinnitatud + a line while Näidised are in.
 * No customer data. Names of pizzerias only.
 */

const PP19430_START='2027-01-06';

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

/** The Frantsiis hub block for the owner: is every pizzeria ready? $c = the hub context of pp19280_hub(). */
function pp19430_ready(array $c): string {
    $e='pp19430_e';$ids=array_map('intval',$c['ids']);if(!$ids)return '';
    $today=(string)$c['today'];$nameOf=$c['nameOf'];
    $mgrs=function_exists('pp1894_managers')?pp1894_managers():[];
    $vB=pp19250_version('brand');$rB=pp19250_rows('brand');
    $hasRc=(bool)pp215500_real((array)($c['rc']??[]));$vR=$hasRc?pp19250_version('retseptid'):'';$rR=$hasRc?pp19250_rows('retseptid'):[];
    $rows=[];$ready=0;
    foreach($ids as $id){
        $mine=[];foreach($mgrs as $k=>$m)if(in_array($id,$m['ids'],true))$mine[(string)$k]=$m;
        $mgr=(bool)$mine;
        $ok=false;foreach($mine as $k=>$m)if(($rB[$k]['v']??'')===$vB&&(!$hasRc||($rR[$k]['v']??'')===$vR)){$ok=true;break;}
        $lep=false;foreach(pp19430_contracts($id,$today,'9999-12-31') as $x)if(empty($x['demo'])){$lep=true;break;}
        $hb=pp1847_json(pp1847_dir().'/heartbeat-'.$id.'.json')??[];$tab=count(array_filter($hb,'is_array'))>0;
        $all=$mgr&&$lep&&$tab&&$ok;if($all)$ready++;
        $rows[]=[$id,$mgr,$lep,$tab,$ok,$all];
    }
    usort($rows,static fn($a,$b)=>[$a[5],mb_strtolower($nameOf($a[0]),'UTF-8')]<=>[$b[5],mb_strtolower($nameOf($b[0]),'UTF-8')]);
    $n=count($ids);$title=$today<=PP19430_START?'Valmis 6.01?':'Valmis alustamiseks?';
    $o='<details class="rdy430" id="valmis"'.($ready<$n?' open':'').'><summary><b>'.$e($title).'</b><span class="'.($ready===$n?'ok':'').'">'.$ready.' / '.$n.' valmis</span></summary>';
    $mark=static function(bool $y,string $txt,string $href) use($e):string{
        return $y?'<em class="y">✓ '.$e($txt).'</em>':'<a class="n" href="'.$e($href).'">✗ '.$e($txt).'</a>';};
    $all=function_exists('pp20100_common')?pp20100_common($rows):[]; // v20.1 (6): missing everywhere = said once
    if($all)$o.='<p class="all201"><span>Kõigil puudu:</span>'.(isset($all[1])?'<a href="?v=pitseeriad#juhatajad">Juhataja</a>':'').(isset($all[2])?'<a href="?v=fr&amp;s=lepingud&amp;id=uus">Leping</a>':'').(isset($all[4])?'<a href="?v=brand#kinnitus">Kinnitatud</a>':'').'</p>';
    if($all)$rows=array_filter($rows,static fn($r)=>!$r[3]||(!isset($all[1])&&!$r[1])||(!isset($all[2])&&!$r[2])||(!isset($all[4])&&!$r[4]));
    if($rows)$o.='<ul>';
    foreach($rows as [$id,$mgr,$lep,$tab,$ok]){
        $o.='<li><b>'.$e($nameOf($id)).'</b><span class="m">'
          .(isset($all[1])?'':$mark($mgr,'Juhataja','?v=pitseeriad#juhatajad'))
          .(isset($all[2])?'':$mark($lep,'Leping','?v=fr&s=lepingud&id=uus'))
          .$mark($tab,'Tahvel','?v=kohad&open='.$id)
          .(isset($all[4])?'':$mark($ok,'Kinnitatud','?v=brand#kinnitus')).'</span></li>';
    }
    if($rows)$o.='</ul>';
    if(function_exists('pp19280_has_demo')&&pp19280_has_demo())$o.='<p class="demo">Näidised on veel sees. Enne alustamist eemalda need: <a href="?v=pitseeriad#andmed">Seaded, Andmed</a>.</p>';
    return $o.'</details>';
}
