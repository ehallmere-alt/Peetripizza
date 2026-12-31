<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.15 — Robinsoni OS, pack 12 of owner 24.12 «Го дальше» (before the showing on 06.01).
 *  1 Esitlus partnerile as slides on the whole screen: arrows, a clicker, a tap or a swipe (assets/os-naita-v201500.js).
 *  2 Esitlus on the phone is shorter: concepts, offer and steps are rows, not cards (CSS).
 *  3 Koolitus / Lepingud / Partnerid / Pakkumised: one quiet line with the button instead of the dark block.
 *  4 Lepingud: how many end soon, the fee in the row, pizzerias without a contract with a link to a prefilled form.
 *  5 Koolitus: lessons done by pizzeria, a tap says which are missing.
 *  6 Pizzeria page: «Täna otsas» and «Tahvlid ja printer» are one line while nothing is wrong.
 * Reads only our own files, stores and sends nothing.
 */
function pp201500_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** (4) Above the list of contracts (owner only). $list = visible contracts. */
function pp201500_contracts(array $list,array $c): string {
    if(!$c['boss']||!$list)return '';$list=array_filter($list,static fn($r)=>empty($r['demo'])); // v21.0.56: an example is not a valid contract
    $e='pp201500_e';$soon=0;$over=0;$has=[];
    foreach($list as $r){$d=pp19280_days($r['end'],$c['today']);if($d!==null&&$d<0){$over++;continue;}$has[(int)$r['pid']]=1;if($d!==null&&$d<=PP19280_SOON)$soon++;}
    $no=array_values(array_filter(array_map('intval',$c['ids']),static fn($id)=>!isset($has[$id])));
    $o='<div class="ct15"><p><b>'.count($has).' / '.count($c['ids']).'</b> pitseerial on kehtiv leping'.($soon?' · <b class="w15">'.$soon.' lõpeb '.PP19280_SOON.' päeva jooksul</b>':'').($over?' · <b class="w15">'.$over.' on lõppenud</b>':'').'</p>';
    if($no){$f53=count($no)>5;$o.=($f53?'<details class="fo78 lp53"><summary><span>Lisa leping <small>'.count($no).' pitseerial veel pole</small></span></summary>':'').'<p class="no15">'.($f53?'':'<span>Lisa leping:</span>');foreach($no as $id)$o.='<a href="?v=fr&amp;s=lepingud&amp;id=uus&amp;pid='.$id.'">'.$e(($c['nameOf'])($id)).'</a>';$o.='</p>'.($f53?'</details>':'');}
    return $o.'</div>';
}
/** (4) A new contract opens with the pizzeria chosen, only one of $ids. */
function pp201500_prefill(string $sec,array $ids): array {
    $p=$_GET['pid']??'';$p=is_string($p)?(int)$p:0;
    return $sec==='lepingud'&&in_array($p,array_map('intval',$ids),true)?['pid'=>$p]:[];
}

/** (5) Lessons done by pizzeria. A lesson counts for a pizzeria when at least one of its workers passed it. */
function pp201500_training(array $list,array $done,array $c): string {
    $n=count($list);if($n<2)return '';
    $e='pp201500_e';$R=[];
    foreach(array_map('intval',$c['ids']) as $id){$ok=[];$who=[];foreach($list as $lid=>$l)foreach($done[$lid]??[] as $x)if($x['p']===$id){$ok[$lid]=1;$who[mb_strtolower($x['n'],'UTF-8')]=1;}
        $R[$id]=[$ok,count($who)];}
    if(!array_filter($R,static fn($r)=>$r[0]))return '';
    uasort($R,static fn($a,$b)=>count($b[0])<=>count($a[0]));
    $o='<section class="tr15"><h3>Pitseeriate kaupa</h3>';
    foreach($R as $id=>[$ok,$w]){$k=count($ok);$miss=[];foreach($list as $lid=>$l)if(!isset($ok[$lid]))$miss[]=$l['title'];
        $row='<span class="n15">'.($c['chip'])($id).'<b>'.$e(($c['nameOf'])($id)).'</b></span><svg viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true"><rect width="100" height="6" class="bg"/>'.($k?'<rect width="'.round($k*100/$n,1).'" height="6" class="fg"/>':'').'</svg><span class="k15"><b>'.$k.' / '.$n.'</b>'.($w?'<small>'.$w.' '.($w===1?'töötaja':'töötajat').'</small>':'').'</span>';
        $o.=$miss?'<details><summary>'.$row.'</summary><p>Puudu: '.$e(implode(', ',$miss)).'</p></details>':'<div class="all15">'.$row.'</div>';}
    return $o.'</section>';
}

/** (6) One line while everything works, '' = show the two blocks. $dv = pp1894_devices(), $otsas = html of the products line. */
function pp201500_calm(array $dv,string $otsas): string {
    if(!str_contains($otsas,'all580')||empty($dv['tabs'])||!empty($dv['waiting']))return '';
    foreach($dv['tabs'] as $t)if($t['ago']>180)return '';
    $p=$dv['printer']??null;if($p&&($p['ago']>60||$p['err']!==''))return '';
    $n=count($dv['tabs']);
    return '<p class="calm15"><span>Kodulehel saab kõike tellida</span><span>'.($n===1?'Tahvel võrgus':$n.' tahvlit võrgus').'</span>'.($p?'<span>Printer korras</span>':'').'</p>';
}
