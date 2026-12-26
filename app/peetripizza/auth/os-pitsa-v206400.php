<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.71 (259) — Robinsoni OS: everything about one pizza on one page (owner 26.12).
 * ?v=retsept&r=… and ?v=toode&n=… show the same page (pp203000_product): price on the site, what is left, pieces, recipe with grams,
 * allergens, where it is out, ratings, days, pizzerias. «Grammid» and «Allergeenid» left the menu; they open from Retseptid,
 * where many pizzas are filled at once. Nothing new is stored, the sites are not asked.
 */
/** Brands (of the ones this login sees) that have a recipe of their own for this name: brand => id. */
function pp206400_brands(string $name,array $brands): array {
    $o=[];foreach($brands as $b){$x=pp203000_recipe($name,[$b]);if($x&&$x[1]['brand']===$b)$o[$b]=$x[0];}
    return $o;
}
function pp206400_seg(array $two,string $id): string {
    $o='<nav class="seg32 br64" aria-label="Bränd">';
    foreach($two as $b=>$r)$o.='<a href="?v=retsept&amp;r='.pp206400_e($r).'"'.((string)$r===$id?' aria-current="page"':'').'>'.pp206400_e(PP19450_BRANDS[$b][0]).'</a>';
    return $o.'</nav>';
}
/** Pieces by day; the recipe and the site may write the name differently («Kebab» / «Kebab pizza»). */
function pp206400_days(array $days,string $key,string $from,string $to): array {
    $o=[];foreach($days as $d=>$x){if(!is_array($x)||$d<$from||$d>=$to)continue;
        $q=0;foreach(pp202800_names((array)($x['z']??[])) as $n=>$v)if(pp203000_key((string)$n)===$key)$q+=(int)$v;$o[$d]=$q;}
    return $o;
}
/** What is left of a small thin one, the same sum as in Omahind; no grams or prices = what is missing. */
function pp206400_left(array $r): string {
    $h=pp202700_left_html($r,pp19962_cost($r,0,pp19962_conf()),pp19962_conf());
    return preg_match('~<b( class="neg27")?>VÕ jääb (.*?)</b>~u',$h,$m)?'<div><dt>VÕ jääb</dt><dd'.$m[1].'><a href="?v=kampaaniad&amp;osa=omahind">'.$m[2].'</a></dd></div>':'';
}
/** One line of words: on the site or not, recipe, allergens. */
function pp206400_state(array $r,array $prices): string {
    $x=static fn(bool $ok,string $t):string=>'<li'.($ok?' class="ok"':'').'>'.$t.'</li>';
    $ok=!empty(pp203000_al_fields($r)['alok']);$g=(bool)pp19251_used_sizes($r);
    return '<ul class="st64">'.($prices?$x(true,'Kodulehel müügis'):'').$x($g,$g?'Grammid olemas':'Grammid puudu').$x($ok,$ok?'Allergeenid kinnitatud':'Allergeenid kinnitamata').'</ul>';
}
/** The recipe card without its own name and photo (they stand on top), and the way to the allergens while nobody has confirmed them. */
function pp206400_recipe(string $id,array $r,bool $boss): string {
    $c=pp19251_card($id,$r,$boss);
    $c=(string)preg_replace('~<h2>.*?</h2>~s','<h2><span class="nm64">'.str_replace(['\\','$'],['\\\\','\\$'],pp206400_e($r['name'])).'</span><span class="rt64">Retsept ja grammid</span></h2>',$c,1);
    if($boss&&empty(pp203000_al_fields($r)['alok']))$c=substr($c,0,-strlen('</article>')).'<p class="al64"><span>Allergeenid on kinnitamata, OS ei näita neid kusagil.</span><a class="btn30" href="?v=retsept&amp;r='.pp206400_e($id).'&amp;muuda=1#allergeenid">Kinnita allergeenid</a></p></article>';
    return $c;
}
