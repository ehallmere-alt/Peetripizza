<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.32 (38)(40) — grams of all pizzas in one table, and grams of the extra toppings for the kitchen window.
 * ~60 pizzas × ingredients × 6 sizes is more than PHP takes from a form (max_input_vars 1000), so the cells have no names:
 * assets/os-grammid-v203200.js sends only the changed ones as JSON in the field «c»: [[recipe id, ingredient, size index, value], …].
 * Two people can fill different pizzas at the same time, nothing else is overwritten.
 * Grams are only typed or copied by a person. OS never makes them up.
 */
require_once __DIR__.'/os-lisandid-v203200.php';

/** Pizzas of the list that have no gram value yet. */
function pp203200_g_left(array $list): int {return count(array_filter($list,static fn($r)=>!pp19251_used_sizes($r)));}

/** Strip on top of the pages of this pack: Retseptid → Grammid · Allergeenid. */
function pp203200_nav(string $view,array $all,string $b): string {
    $o='<nav class="seg32 nav32" aria-label="Bränd">';
    foreach(PP19450_BRANDS as $k=>[$n])$o.='<a href="?v='.$view.'&amp;b='.$k.'"'.($k===$b?' aria-current="page"':'').'>'.pp203000_e($n).'</a>';
    if($view==='grammid')$o.='<a href="?v=grammid&amp;b=lisandid"'.($b==='lisandid'?' aria-current="page"':'').'>Lisandid</a>';
    return $o.'</nav>';
}
/** Two rows above the recipe list: what is still missing. */
function pp203200_box(array $list,string $b): string {
    if(!$list)return '';$list=pp215500_real($list); // v21.0.79: an example asks for nothing
    $g=pp203200_g_left($list);$a=pp203200_al_left($list);$n=count($list);
    $row=static fn(string $v,string $t,int $left,string $done):string=>'<a href="?v='.$v.'&amp;b='.$b.'">'.pp207000_ico($v).'<b>'.$t.'</b><span'.($left?' class="w32"':'').'>'.($left?$left.' / '.$n.' puudu':($n?$done:'ainult näidised')).'</span></a>';
    return '<nav class="box32" aria-label="Retseptide täitmine">'.$row('grammid','Grammid',$g,'kõik olemas').$row('allergeenid','Allergeenid',$a,'kõik kinnitatud').'</nav>';
}

/** Changed cells from the page. Returns the number of saved cells, -1 = not saved. */
function pp203200_g_post(array $p): int {return (int)pp214700_locked(pp19251_file(),static fn()=>pp203200_g_post0($p),-1);} // v21.0.48
function pp203200_g_post0(array $p): int {
    $c=json_decode(is_string($p['c']??null)?$p['c']:'',true);if(!is_array($c)||count($c)>12000)return -1;
    if(($p['b']??'')==='lisandid')return pp203200_x_save($c);
    pp203000_dia_save($p);
    $list=pp19251_all();$old=$list;$n=0;$hit=[];
    foreach($c as $x){
        if(!is_array($x)||!is_string($x[0]??null)||!isset($list[$x[0]])||!is_string($x[1]??null)||!is_int($x[2]??null)||!isset(PP19251_SIZES[$x[2]])||!is_string($x[3]??null))continue;
        [$id,$i,$s]=$x;$i=pp19251_clean($i,50);$v=pp19251_clean($x[3],12);if($i==='')continue;
        $at=null;foreach($list[$id]['rows'] as $k=>$r)if(pp19450_low($r['i'])===pp19450_low($i)){$at=$k;break;}
        if($at===null){if($v===''||count($list[$id]['rows'])>=PP19251_ROWS)continue;$at=count($list[$id]['rows']);$list[$id]['rows'][]=['i'=>$i,'g'=>array_fill(0,count(PP19251_SIZES),'')];}
        if($list[$id]['rows'][$at]['g'][$s]===$v)continue;
        $list[$id]['rows'][$at]['g'][$s]=$v;$hit[$id]=true;$n++;
    }
    foreach(array_keys($hit) as $id){
        unset($list[$id]['demo']);$list[$id]['at']=time();
        // a new ingredient that brings an allergen nobody ticked takes the confirmation away, as in the recipe form (20.30)
        if(!empty($old[$id]['alok'])&&array_diff(pp203200_by_rows($list[$id]['rows']),pp203200_by_rows($old[$id]['rows']),$old[$id]['al']))unset($list[$id]['alok']);
    }
    return !$n||pp19251_save_all($list)?$n:-1;
}

function pp203200_g_page(array $all,string $b,string $csrf,string $ok,array $sold): string {
    $e='pp203000_e';$x=$b==='lisandid';$list=$x?[]:pp20500_sort(pp19251_for_brands($all,[$b]),$b);
    $o='<p class="st19-backlink">'.pp19980_back('?v=retseptid'.($x?'':'&b='.$b),'Retseptid').'</p>'.pp203200_nav('grammid',$all,$b);
    if(!$x&&!$list)return $o.'<section class="panel wide"><p class="none40">Selle brändi retsepte veel pole. Lisa pitsa lehel Retseptid.</p></section>';
    $left=$x?0:pp203200_g_left($list);
    $o.='<section class="panel wide gr32"><header><h2>'.pp1895_ico('table').($x?'Lisandite grammid':'Grammid').'</h2></header>'.($x?'':'<p class="kes32">'.($left?$left.' / '.count($list).' pitsat täitmata':'Kõik täidetud').'</p>');
    if($ok!=='')$o.=$ok==='-1'?'<div class="msg bad" role="alert">Ei salvestunud. Proovi uuesti.</div>':'<div class="msg ok" role="status">'.($ok==='0'?'Midagi polnud muuta.':'Salvestatud: '.(int)$ok.' lahtrit.').'</div>';
    $o.='<p class="hint30">'.($x?'Ühe portsjoni grammid. Kui klient tellib lisandi, näeb köök retsepti aknas selle gramme.':'Täida üks pitsa, siis „Võta pitsalt” kopeerib samade koostisosade grammid teisele. Kollane lahter on kopeeritud või arvutatud: vaata üle.').'</p><noscript><p class="msg bad">Tabel vajab JavaScripti. Ühe pitsa grammid saad lisada selle retsepti lehel.</p></noscript>';
    $o.='<form method="post" class="rc251-form g32" data-g32><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="g-save"><input type="hidden" name="b" value="'.$b.'"><input type="hidden" name="c" value="">';
    if($left&&$left<count($list))$o.='<p class="tools32"><label class="chk"><input type="checkbox" data-puudu32> Näita ainult täitmata</label></p>';
    $hd='<div class="hd"><span>'.($x?'Lisand':'Koostisosa').'</span>';foreach(PP19251_SIZES as $s)$hd.='<span>'.$e($s).'</span>';$hd.='</div>';
    $row=static function(string $i,array $g,string $who)use($e):string{
        $h='<div class="rw"><input type="text" class="nm32" value="'.$e($i).'" readonly tabindex="-1" aria-hidden="true">';
        foreach(PP19251_SIZES as $s=>$sn)$h.='<input data-s="'.$s.'" value="'.$e($g[$s]??'').'" maxlength="12" inputmode="decimal" autocomplete="off" placeholder="'.$e($sn).'" aria-label="'.$e($who.$i.', '.$sn).'">';
        return $h.'</div>';};
    if($x){
        $G=pp203200_x_all();$have=[];foreach($G as $n=>$g)$have[pp203000_key($n)]=[$n,$g];
        $names=[];foreach($sold as $n=>$q)$names[pp203000_key($n)]=$n;
        $rest=[];foreach($G as $n=>$_)$rest[pp203000_key($n)]=$n;foreach($all as $r)foreach($r['rows'] as $w)if(trim($w['i'])!=='')$rest[pp203000_key($w['i'])]??=$w['i'];
        $rest=array_diff_key($rest,$names);uasort($rest,'strcoll');
        $top=array_slice($names,0,20,true);$rest=array_slice($names,20,null,true)+$rest;
        $o.='<fieldset class="pz32" data-id=""><legend>'.($top?'Enim tellitud':'Koostisosad').'</legend><div class="ingt">'.$hd;
        foreach($top?:$rest as $k=>$n)$o.=$row($n,$have[$k][1]??[],'');
        $o.='</div></fieldset>';
        if($top&&$rest){$o.='<details class="m13"><summary>Veel '.count($rest).'</summary><fieldset class="pz32" data-id=""><legend>Ülejäänud</legend><div class="ingt">'.$hd;foreach($rest as $k=>$n)$o.=$row($n,$have[$k][1]??[],'');$o.='</div></fieldset></details>';}
    }else{
        $c100=array_count_values(array_map('pp207800_sizes',array_filter($list,'pp19251_used_sizes')));arsort($c100);$eq100=(int)reset($c100)>3?(string)key($c100):''; // v21.1.0: sizes that most pizzas have are not repeated, a different set is
        $op78=false;foreach($list as $id=>$r){$id=(string)$id;$full=(bool)pp19251_used_sizes($r);$now78=!$full&&!$op78;if($now78)$op78=true; // v20.78 (1): a row per pizza, the first empty one open
            $o.='<fieldset class="pz32" data-id="'.$id.'"'.($full?' data-full':'').'><legend class="sr">'.$e($r['name']).'</legend><details class="fo78 pz78"'.($now78?' open':'').'><summary>'.pp217900_pic((string)$id,$r,[$b]).'<span>'.$e($r['name']).(pp207800_sizes($r)===$eq100?'':pp207800_sizes($r)).'</span></summary><div class="in78"><div class="top32"><label>Võta pitsalt<select data-vota32><option value="">vali…</option></select></label><a href="?v=retsept&amp;r='.$id.'&amp;muuda=1">Terve retsept</a></div><div class="ingt">'.$hd;
            foreach($r['rows'] as $w)$o.=$row($w['i'],$w['g'],$r['name'].', ');
            $o.='</div><button type="button" class="sec32" data-rida32>Lisa koostisosa</button></div></details></fieldset>';}
        $o.=pp203000_dia_form();
    }
    return $o.'<div class="save32"><button type="submit" class="btn30">Salvesta</button><span role="status" data-muut32></span></div></form></section>';
}
