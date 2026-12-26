<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.27 — Robinsoni OS, pack 17 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Omahind: under a pizza its lowest price on the site and what is left of a small one after VAT and ingredients.
 *  2 Omahind → Hinnad: missing prices first, the ingredients of most recipes on top; prices already there under one tap.
 *  3 Retseptid: the recipes come first, «Uus retsept» after them.  4 Koduleht: the tick says what it confirms.
 *  5 Tervis: a way back to Pitseeriad.  6 «Kui midagi ei tööta» no longer promises five steps.
 * Prices are read from the copies «Menüü ja hinnad» keeps (site-menu-v19880); this page itself asks the sites nothing.
 */

/** (1) name key → lowest «minPrice» in cents of one brand over the kept menus. */
function pp202700_site_prices(string $brand): array {
    static $m=[];if(isset($m[$brand]))return $m[$brand];$o=[];
    if(!isset(PP19880_SITES[$brand]))return $m[$brand]=$o;
    foreach(glob(pp19880_dir().'/'.$brand.'-m-*.json')?:[] as $f){$j=pp19880_read(basename($f,'.json'));
        foreach((array)($j['d']['pizzas']??[]) as $p){$c=$p['c']??null;$k=pp19962_key((string)($p['n']??''));
            if($k!==''&&is_int($c)&&$c>0&&(!isset($o[$k])||$c<$o[$k]))$o[$k]=$c;}}
    return $m[$brand]=$o;
}
/** The site gives one price per pizza, that of the cheapest size, so only the small thin one (VÕ) is compared. */
function pp202700_left_html(array $r,?array $small,array $conf): string {
    $k=pp19962_key((string)$r['name']);$b=(string)($r['brand']??'');$c=$b!=='pappa'?(pp202700_site_prices('peetri')[$k]??null):null;
    if($c===null&&$b!=='peetri')$c=pp202700_site_prices('pappa')[$k]??null;
    if($c===null)return '';
    $o='kodulehel alates '.str_replace(' ',' ',pp1861_eur($c));
    if($small&&!$small['miss']){$l=(int)round($c/(1+$conf['vat']/100))-$small['c'];$o.='<b'.($l<=0?' class="neg27"':'').'>VÕ jääb '.($l<0?'−':'').pp1861_eur(abs($l)).'</b>';}
    return '<small class="lf27">'.$o.'</small>';
}

/** (2) $ing: key → ['n'=>name,'u'=>uses]; $prices: key → cents. */
function pp202700_price_fields(array $ing,array $prices): string {
    $miss=array_diff_key($ing,$prices);$have=array_intersect_key($ing,$prices);$i=0;
    uasort($miss,static fn($a,$b)=>[$b['u'],mb_strtolower($a['n'],'UTF-8')]<=>[$a['u'],mb_strtolower($b['n'],'UTF-8')]);
    $row=static function(string $k,array $x)use(&$i,$prices):string{
        $o='<label><span>'.pp19950_e($x['n']).'</span><input type="hidden" name="n['.$i.']" value="'.pp19950_e($k).'"><input name="c['.$i.']" inputmode="decimal" maxlength="9" value="'.pp19962_num($prices[$k]??null).'" placeholder="€/kg"></label>';$i++;return $o;};
    $o='';if($miss){$o.='<div class="pr96">';$top78=count($miss)>14?array_slice($miss,0,10,true):$miss;foreach($top78 as $k=>$x)$o.=$row((string)$k,$x);$o.='</div>'; // v20.78 (2): the ten most used first
        if($r78=array_diff_key($miss,$top78)){$o.='<details class="fo78"><summary>Veel '.count($r78).' koostisosa</summary><div class="pr96">';foreach($r78 as $k=>$x)$o.=$row((string)$k,$x);$o.='</div></details>';}}
    if($have){$o.='<details class="hv27"'.($miss?'':' open').'><summary>Hind olemas: '.count($have).'<i class="chev81" aria-hidden="true"></i></summary><div class="pr96">';foreach($have as $k=>$x)$o.=$row((string)$k,$x);$o.='</div></details>';}
    return $o;
}
