<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.99.9 — Robinsoni OS, pack 32 (owner 27.12 «проверь чтобы все работало, дубли удалим и организуй все»).
 * Uus pitseeria is the only place where a pizzeria is added; «Lisa pitseeriad» in Seaded was the same list a second time.
 */

/** Uus pitseeria → «Pitseeria juba töötab»: several at once (action add-many, 18.71) and the hidden ones. $conf: id => location in the OS. $ok: code of the last save. */
function pp209990_add(array $conf,string $csrf,string $ok): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$low=static fn(string $s):string=>mb_strtolower($s,'UTF-8');
    $hidden=array_map('intval',(array)pp1847_overrides()['hidden']);$free=[];$names=[];
    foreach(pp1815_upstream_list() as $u){if(!is_array($u))continue;$id=(int)$u['id'];$names[$id]=(string)$u['name'];
        if($id>0&&!isset($conf[$id]))$free[]=['id'=>$id,'name'=>(string)$u['name'],'region'=>(string)($u['region']??'')];}
    usort($free,static fn($a,$b)=>[$low($a['region']),$low($a['name'])]<=>[$low($b['region']),$low($b['name'])]);
    $in='<input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="';$o='';
    if($free){
        $o.='<details class="act add71" id="lisa"'.($ok==='many0'?' open':'').'><summary>Lisa mitu korraga</summary><form method="post" class="many71">'.$in.'add-many">'
            .'<div class="mtop71"><label class="all71"><input type="checkbox" data-pp1871-all> Vali kõik ('.count($free).')</label><span class="cnt71" data-pp1871-count>0 valitud</span></div><ul class="mlist71">';
        $last=null;
        foreach($free as $f){
            if($f['region']!==$last){$last=$f['region'];$o.='<li class="reg71">'.$e($last!==''?$last:'Muu').'</li>';}
            $pappa=pp1921_pappa_guess($f['name']);$seg='';
            foreach(PP1848_BRANDS as $k=>$n)$seg.='<label class="'.$k.'"><input type="radio" name="brand['.$f['id'].']" value="'.$k.'"'.(($k==='pappa')===$pappa?' checked':'').'><span>'.($k==='pappa'?'Pappa':'Peetri').'</span></label>';
            $o.='<li><label class="pick71"><input type="checkbox" name="ids[]" value="'.$f['id'].'"><span>'.$e($f['name']).(in_array($f['id'],$hidden,true)?' <small>(peidetud)</small>':'').'</span></label>'
                .'<span class="seg seg71" role="radiogroup" aria-label="Bränd: '.$e($f['name']).'">'.$seg.'</span></li>';
        }
        $o.='</ul><p class="mbtn71"><button type="submit" class="primary">Lisa valitud</button></p></form></details>';
    }
    if($hidden){
        $o.='<details class="act hid99"'.($ok==='show'?' open':'').'><summary>Peidetud '.count($hidden).'</summary><ul class="hiddenlist">';
        foreach($hidden as $id)$o.='<li><span>'.$e($names[$id]??'Pitseeria '.$id).'</span><form method="post">'.$in.'show"><input type="hidden" name="id" value="'.$id.'"><button type="submit">Näita jälle</button></form></li>';
        $o.='</ul></details>';
    }
    return $o;
}
