<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.64 — Robinsoni OS, Trükised: a small picture of every sheet (owner 26.12 «Добавь или иконки или эскизы а то не понятно что где»).
 * The pictures are the real sheets made small, one set per brand, in assets/trykis-pisi-v204000/<brand>-<kind>.webp (longest side 220 px,
 * example data; a label and a table card = one piece of the sheet). A new kind without a picture gets a plain sheet drawn as SVG.
 */
function pp204000_pic(string $br,string $k): string {
    $f='trykis-pisi-v204000/'.($br==='pappa'&&$k!=='boonus'?'pappa':'peetri').'-'.$k.'.webp';$z=preg_match('/^[a-z0-9]+$/',$k)&&is_file(__DIR__.'/../assets/'.$f)?@getimagesize(__DIR__.'/../assets/'.$f):false;
    return $z?'<img src="../assets/'.$f.'" width="'.$z[0].'" height="'.$z[1].'" alt="" decoding="async">':'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 2.5h13v19h-13z"/><path d="M8.5 7h7M8.5 11h7M8.5 15h4"/></svg>';
}
/** The groups of Trükised as pictures. $url: kind => address (escaped). A tap opens the sheet and stops at its name, not at the top. */
function pp204000_pick(string $osa,string $br,callable $url): string {
    $o='<nav class="pk64" aria-label="Trükis">';
    foreach(PP204500_GRUPP as $h=>$G){
        if(pp211700_only()==='pappa')$G=array_values(array_diff($G,['boonus'])); // v21.0.17: the bonus is only at Peetri Pizza
        $A=array_map(static fn(string $k):array=>[$url($k),$k,str_replace('olekuajad','oleku&shy;ajad',PP203400_OSA[$k]),$k===$osa],$G);
        if($h==='Muu')$A[]=['?v=kampaaniad&amp;osa=reklaam&amp;tab=stend','stend','Stend ja bänner',false];
        $o.='<div class="n'.count($A).'"><b>'.$h.'</b>';
        foreach($A as [$u,$k,$n,$on])$o.='<a href="'.$u.'"'.($on?' aria-current="page"':'').'><i>'.pp204000_pic($br,$k).'</i><span>'.$n.'</span></a>';
        $o.='</div>';}
    return $o.'</nav><h3 class="on64" id="valik64">'.PP203400_OSA[$osa].'</h3>';
}
