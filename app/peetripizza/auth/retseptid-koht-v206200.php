<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.70.1 — owner 26.12 «На кухне в рецептах чтобы были только товары именно этой точки».
 * Which recipes belong to one pizzeria: the pizzas on its own page of the website, from the copies of auth/os-menuu-v19880.php
 * (public page, read only, a new copy at most once an hour). A recipe of the owner that no website menu knows (a sauce, the dough) stays.
 * No copy of the menu → null, and the kitchen shows all recipes of the brand as before.
 */
require_once __DIR__.'/pizzeria-list-v1815.php';
require_once __DIR__.'/os-menuu-v19880.php';

/** name key => true of the pizzas on the website page of the pizzeria, or null. $ask = an old or missing copy may be refreshed. */
function pp206200_menu(int $id,string $name,int $now,bool $ask): ?array {
    $o=[];foreach((array)(pp206200_copy($id,$name,$now,$ask)['d']['pizzas']??[]) as $p)$o[pp203000_key((string)($p['n']??''))]=true;
    return $o?:null;
}
/** The kept copy of the website page of the pizzeria itself: ['at'=>…,'d'=>…] or null. */
function pp206200_copy(int $id,string $name,int $now,bool $ask): ?array {
    $br=pp1848_brand($id);$site='';foreach(pp1815_upstream_list() as $l)if(is_array($l)&&(int)($l['id']??0)===$id)$site=(string)($l['name']??'');
    $list=$ask?pp19880_list($br,$now):(array)(pp19880_read($br.'-list')['d']??[]);
    $slug=pp19880_match([$site,$name],$list,$br==='pappa');if($slug===null)return null;
    return $ask?pp19880_menu($br,$slug,$now):pp19880_read($br.'-m-'.$slug);
}
/** name key => true of every pizza the website of the brand has in any pizzeria: the list of the release and the kept menus. */
function pp206200_known(string $br): array {
    $o=[];foreach(pp20500_data()['pizzas'] as $p)if($p[0]===$br)$o[pp203000_key((string)$p[1])]=true;
    foreach(glob(pp19880_dir().'/'.$br.'-m-*.json')?:[] as $f)foreach((array)(pp19880_read(basename($f,'.json'))['d']['pizzas']??[]) as $p)$o[pp203000_key((string)($p['n']??''))]=true;
    return $o;
}
/** recipe id => true of the recipes to hide in ☰ → Retseptid of this pizzeria. */
function pp206200_hide(array $recipes,?array $menu,string $br): array {
    if($menu===null)return [];$known=pp206200_known($br);$o=[];$on=0;
    foreach($recipes as $id=>$r){$k=pp203000_key((string)$r['name']);if(isset($menu[$k]))$on++;elseif(isset($known[$k]))$o[(string)$id]=true;}
    return $on?$o:[]; // not one pizza of the menu has a recipe: the names do not fit, better all than nothing
}
