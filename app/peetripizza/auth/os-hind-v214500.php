<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.45 (item 260, k8n 30.12) — price and cost side by side.
 * Menüü → Hinnad, owner only: in the list of pizzas of the chosen pizzeria also what one costs us and what is left.
 * The price is what the site shows this customer (that of the cheapest size), the cost is of the small thin one (VÕ) from Retseptid and the
 * ingredient prices of Omahind (pp19962_cost). What can not be counted says «puudub», never 0. Nothing is stored or sent, the prices are not changed.
 */

/** Pizza of the site → recipe of the same name, that of its own brand first. null = no recipe. */
function pp214500_recipe(string $name,string $brand): ?array {
    static $m=null;
    if($m===null){$m=[];foreach(pp19251_all() as $id=>$r)$m[(string)($r['brand']??'')][pp19962_key((string)$r['name'])]??=['id'=>(string)$id]+$r;}
    $get=static fn(string $k)=>$m[$brand][$k]??$m['koik'][$k]??null;
    return $get(pp19962_key($name))??(($b=preg_replace('/^uus\s*!\s*/iu','',$name))!==$name?$get(pp19962_key((string)$b)):null); // v21.0.91: «UUS! Frutti di Mare» is the same recipe
}
/** Rows of the menu copy → [index => ['c'=>cost, 'l'=>left without VAT] | null when a number is missing | false for a pizza the customer puts together]. */
function pp214500_costs(array $pizzas,string $brand): array {
    $conf=pp19962_conf();$o=[];
    foreach($pizzas as $i=>$p){if(!empty($p['hh'])||!empty($p['free'])||preg_match('/^(pool|oma|fantaasia)\b/iu',(string)$p['n'])){$o[$i]=false;continue;}
        $r=pp214500_recipe((string)$p['n'],$brand);$x=$r?pp19962_cost($r,0,$conf):null;
        $o[$i]=$x&&!$x['miss']&&is_int($p['c']??null)&&$p['c']>0?['c'=>$x['c'],'l'=>(int)round($p['c']/(1+$conf['vat']/100))-$x['c']]:null;}
    return $o;
}
/** Line above the list: what the numbers are, or how to get them. */
function pp214500_intro(array $costs): string {
    $n=count(array_filter($costs));$miss=count(array_filter($costs,'is_null'));$a='<a class="btn95" href="?v=kampaaniad&amp;osa=omahind">'.($n?'Koostisosade hinnad':'Lisa koostisosade hinnad').'</a>';
    if(!$n)return '<div class="hi45"><p>Omahinda siin veel pole: selleks on vaja retseptide gramme ja koostisosade hindu.</p>'.$a.'</div>';
    return '<div class="hi45"><p>Väike õhuke pitsa (VÕ). Omahind ja jääb on ilma käibemaksuta, tööjõudu ja renti ei arvesta.'.($miss?' Omahind puudub: '.$miss.'.':'').'</p>'.$a.'</div>';
}
/** The three numbers of one row. */
function pp214500_cells(?int $price,array|false|null $x): string {
    $eur=static fn(int $c):string=>($c<0?'−':'').str_replace(' ',"\u{a0}",pp1861_eur(abs($c)));$no=$x===false?'—':'<i class="no45">puudub</i>';
    return '<dl class="c45"><div><dt>Hind alates</dt><dd>'.($price===null?'—':$eur($price)).'</dd></div><div><dt>Omahind</dt><dd>'.($x?$eur($x['c']):$no).'</dd></div>'
        .'<div class="l45'.($x&&$x['l']<=0?' neg45':'').'"><dt>Jääb</dt><dd>'.($x?$eur($x['l']):'—').'</dd></div></dl>';
}
