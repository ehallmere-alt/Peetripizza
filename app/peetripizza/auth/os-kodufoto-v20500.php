<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.5 — owner 24.12 «Добавь все фото с сайта и пиццы по меню и напитки также».
 * Every pizza of peetripizza.ee and pappapizza.ee is in Retseptid with its website photo and toppings (no grams: the site does not
 * have them, the owner writes them). Food and drinks are in Menüü with photo and size.
 * The photos and the list came with the release (assets/menuu-v20500/, auth/os-kodufoto-andmed-v20500.php): nothing is asked from the sites.
 * An own photo, own ingredients and a deleted recipe are never touched. private_data/recipes-site-v20500.json remembers what was added.
 */
const PP20500_COMMON=3; // a product of at least this many pizzerias is on the menu, the rest is folded
// v20.9 owner 24.12 «Да, только в некоторых точках»: pizzas of single pizzerias that are on the menu anyway, with the pizzerias under them
const PP20900_ONLY=['peetri|4-juustu pizza'=>[47=>'Kolde Selver',63=>'Telliskivi'],'peetri|caesari pizza'=>[47=>'Kolde Selver',63=>'Telliskivi']];

function pp20500_data(): array {static $d=null;return $d??=require __DIR__.'/os-kodufoto-andmed-v20500.php';}
function pp20500_url(string $file): string {return '../assets/menuu-v20500/'.rawurlencode($file).'.webp';}
/** v20.41 (104): the same photo 200 px wide for lists on the phone, when there is one (assets/menuu-v20500/v/, only photos over 12 KB have it). */
function pp204100_small(string $src): string {
    if(str_starts_with($src,'?v=rc-img'))return $src.'&amp;s=1'; // an uploaded photo is made smaller by omanik.php
    return (string)preg_replace_callback('~(assets/menuu-v20500/)([^/"]+\.webp)$~',static fn($m)=>is_file(dirname(__DIR__).'/assets/menuu-v20500/v/'.rawurldecode($m[2]))?$m[1].'v/'.$m[2]:$m[0],$src);
}
/** Address of a recipe photo: from the website or an uploaded one. */
function pp20500_src(string $id,array $r): string {
    return !empty($r['site'])?pp20500_url($r['site']):'?v=rc-img&amp;r='.htmlspecialchars($id,ENT_QUOTES).'&amp;h='.htmlspecialchars((string)$r['photo'],ENT_QUOTES);
}
/** A written recipe: grams, oven or steps. */
function pp20500_filled(array $r): bool {
    if($r['steps']||$r['bake']!=='')return true;
    foreach($r['rows'] as $x)foreach($x['g'] as $v)if($v!=='')return true;
    return empty($r['site'])&&(bool)$r['rows'];
}
/** In how many pizzerias of the brand the website has this pizza; null = not on the website. */
function pp20500_count(array $r,string $brand): ?int {
    static $k=null;
    if($k===null){$k=[];foreach(pp20500_data()['pizzas'] as $p)$k[$p[0].'|'.pp19450_low($p[1])]=$p[4];}
    return $k[$brand.'|'.pp19450_low((string)$r['name'])]??null;
}
/** A special of one or two pizzerias. */
function pp20500_rare(array $r,string $brand): bool {return !pp20900_only($r,$brand)&&(pp20500_count($r,$brand)??PP20500_COMMON)<PP20500_COMMON;}
/** [our pizzeria id => name] when the pizza is on the menu but sold only there; [] = no such limit. */
function pp20900_only(array $r,string $brand): array {return PP20900_ONLY[$brand.'|'.pp19450_low((string)$r['name'])]??[];}
/** Own names first, then the pizzas most pizzerias have; the same count stays in ABC order. */
function pp20500_sort(array $list,string $brand): array {
    uasort($list,static fn($a,$b)=>!empty($a['demo'])<=>!empty($b['demo'])?:(pp20500_count($b,$brand)??999)<=>(pp20500_count($a,$brand)??999));
    return $list;
}
/** A new recipe from the website: toppings without grams. */
function pp20500_recipe(array $p): array {
    $g=array_fill(0,count(PP19251_SIZES),'');
    return ['name'=>$p[1],'brand'=>$p[0],'rows'=>array_map(static fn($t)=>['i'=>$t,'g'=>$g],$p[2]),'bake'=>'','steps'=>[],'photo'=>$p[3]!==''?'site':'','at'=>time()]+($p[3]!==''?['site'=>$p[3]]:[]);
}

/** Adds the website pizzas once per release of the list. Called when the owner opens Retseptid, Menüü or Frantsiis. */
function pp20500_seed(): void {
    $f=pp1847_dir().'/recipes-site-v20500.json';$d=pp20500_data();
    if((pp1847_json($f)['v']??'')===$d['v'])return;
    $l=@fopen($f.'.lock','c');if(!$l)return;
    try{
        if(!flock($l,LOCK_EX))return;
        $j=pp1847_json($f);if(($j['v']??'')===$d['v'])return; // another tab was first
        $seen=array_fill_keys(array_map('strval',(array)($j['seen']??[])),true);$list=pp19251_all();
        $by=[];foreach($list as $id=>$r)$by[pp19450_low($r['name'])][$r['brand']]=(string)$id;
        foreach($d['pizzas'] as $p){
            $k=pp19450_low($p[1]);$sk=$p[0].'|'.$k;if(isset($seen[$sk]))continue;
            $id=$by[$k][$p[0]]??$by[$k]['koik']??null;
            if($id===null){
                if(count($list)>=PP19251_MAX)break;
                do{$id=bin2hex(random_bytes(4));}while(isset($list[$id]));
                $list[$id]=pp20500_recipe($p);$by[$k][$p[0]]=$id;$seen[$sk]=true;continue;
            }
            $seen[$sk]=true;$r=$list[$id];if(!empty($r['site']))continue;
            $demo=!empty($r['demo']);$empty=!$r['rows']&&!$r['steps']&&$r['bake']==='';
            if($p[3]!==''&&($r['photo']===''||$demo)){$r['photo']='site';$r['site']=$p[3];}
            if($empty)$r['rows']=pp20500_recipe($p)['rows'];
            if($r['brand']==='koik'&&($demo||$empty)){unset($by[$k]['koik']);$r['brand']=$p[0];$by[$k][$p[0]]=$id;} // Peetri and Pappa each get their own
            $list[$id]=$r;
        }
        if(pp19251_save_all($list)){@file_put_contents($f,(string)json_encode(['v'=>$d['v'],'seen'=>array_map('strval',array_keys($seen))],JSON_UNESCAPED_UNICODE),LOCK_EX);@chmod($f,0600);}
    }finally{flock($l,LOCK_UN);fclose($l);}
}
/** «Eemalda näidised» deletes example recipes; a pizza of the website stays, only without the example grams. */
function pp20500_undemo(array $r): ?array {
    if(empty($r['site']))return null;
    foreach(pp20500_data()['pizzas'] as $p)if($p[3]===$r['site'])return pp20500_recipe($p);
    return null;
}

/* ---------- Retseptid ---------- */
/** Peetri Pizza | Pappa Pizza above the list. */
function pp20500_nav(array $all,string $brand): string {
    $o='<nav class="mn450-seg nav205" aria-label="Bränd">';
    foreach(PP19450_BRANDS as $b=>[$n])$o.='<a href="?v=retseptid&amp;b='.$b.'"'.($b===$brand?' aria-current="page"':'').'>'.pp19450_e($n).' <small>'.count(pp19251_for_brands($all,[$b])).'</small></a>';
    return $o.'</nav>';
}

