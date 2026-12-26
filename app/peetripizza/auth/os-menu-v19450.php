<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.45 — «Menüü» (owner 18.12 «Го все»: карточка меню с фото пицц для франшизы).
 *  1 «Pildista neid» on Retseptid (owner): the pizzas sold most that have no own photo yet, each with a camera button;
 *    a pizza without a recipe gets one by the same tap («mn-snap»).
 *  3 «Menüü» page in Robinsoni OS: photo, name, «Kirjeldus» or the toppings from the recipe, sizes. Peetri or Pappa look.
 *  4 Print A4 / A3 (os-menu-v19450.css, os-menu-a3-v19450.css).
 *  6 A Juhataja sees the menu of his pizzerias' brands, read only. Only own photos and (v20.5) photos from the website go to the menu (no «Näidis», no empty).
 * Prices are not shown (they are on peetripizza.ee and can differ by pizzeria).
 */

const PP19450_TOP=20;          // «Pildista neid»: this many best sellers
const PP19450_DESC=120;        // «Kirjeldus» length
const PP19450_ICON='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 3l9 9-9 9"/><circle cx="10" cy="9" r="1"/><circle cx="8" cy="14" r="1"/><circle cx="13" cy="15" r="1"/></svg>';
const PP19450_BRANDS=['peetri'=>['Peetri Pizza','peetri-logo-square-v185.png'],'pappa'=>['Pappa Pizza','pappa-logo-v1848.png']];

function pp19450_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp19450_low(string $s): string {return mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)??$s),'UTF-8');}
/** A photo for the menu: an own one or (v20.5) the one from the website, not the example one. */
function pp19450_own(array $r): bool {return ($r['photo']??'')!==''&&(empty($r['demo'])||!empty($r['site']));}

/** Recipe id by name (case does not matter), or ''. */
function pp19450_find(array $all,string $name): string {
    $l=pp19450_low($name);if($l==='')return '';
    foreach($all as $id=>$r)if(pp19450_low((string)$r['name'])===$l)return (string)$id;
    return '';
}

/** Best sellers without an own photo. Returns ['done'=>n,'all'=>n,'list'=>[[name,id,why]]]. */
function pp19450_todo(array $all,array $sold): array {
    $done=0;$list=[];$seen=[];
    foreach(array_slice(array_values($sold),0,PP19450_TOP) as $n){
        $n=(string)$n;$l=pp19450_low($n);if($l===''||isset($seen[$l]))continue;$seen[$l]=true;
        $id=pp19450_find($all,$n);
        if($id!==''&&pp19450_own($all[$id])){$done++;continue;}
        $why=$id===''?'Retsepti pole':(!empty($all[$id]['demo'])&&$all[$id]['photo']!==''?'Näidisfoto':'Foto puudub');
        $list[]=[$id!==''?(string)$all[$id]['name']:$n,$id,$why];
    }
    return ['done'=>$done,'all'=>count($seen),'list'=>$list];
}

/** Point 1: the box on Retseptid (owner only). $sold = pizza names, best first. */
function pp19450_snap_box(array $all,array $sold,string $ok=''): string {
    if(!$sold||!function_exists('pp19360_btn'))return '';
    $t=pp19450_todo($all,$sold);if(!$t['all'])return '';
    $e='pp19450_e';
    $o='<section class="mn450-snap'.($t['list']?'':' ok').'" id="mn450" aria-label="Pildista neid"><header><div><b>'.($t['list']?'Pildista neid':'Kõigil pitsadel on foto').'</b>'
        .'<small>'.$t['done'].' / '.$t['all'].' fotoga · enim müüdud pitsad</small></div>'
        .'<progress max="'.$t['all'].'" value="'.$t['done'].'">'.$t['done'].' / '.$t['all'].'</progress></header>';
    if($ok==='1')$o.='<p class="mn450-saved" role="status">Foto salvestatud.</p>';
    elseif($ok!=='')$o.='<p class="mn450-saved bad" role="alert">Foto ei salvestunud. Proovi uuesti.</p>';
    if($t['list']){
        $o.='<p class="mn450-hint">Ülevalt, päevavalguses, pitsa keset kaadrit. Foto lõigatakse ise ruuduks.</p><ul>';
        foreach($t['list'] as [$n,$id,$why]){
            $btn=$id!==''?pp19360_btn('rc-photo',['r'=>$id,'back'=>'list']):pp19360_btn('mn-snap',['name'=>$n]);
            $o.='<li><span><b>'.$e($n).'</b><small>'.$e($why).'</small></span>'.$btn.'</li>';
        }
        $o.='</ul>';
    }else $o.='<p class="mn450-hint"><a href="?v=menuu">Vaata menüüd →</a></p>';
    return $o.'</section>';
}

/** «mn-snap»: a best seller without a recipe → new recipe with this name + the photo. Returns [recipe id, error]. */
function pp19450_snap_new(string $name,?array $file): array {
    $name=pp19251_clean($name,60);if($name===''||!$file)return ['','rcphoto'];
    $id=pp19450_find(pp19251_all(),$name);
    if($id==='')$id=pp19251_add($name);
    if($id==='')return ['','rcbad'];
    return [$id,pp19360_rc_photo($id,$file)];
}

/** What the menu says under the name: «Kirjeldus», else the toppings from the recipe (no dough, no grams). */
function pp19450_line(array $r): string {
    $d=trim((string)($r['desc']??''));if($d!=='')return $d;
    $n=[];$seen=[];
    foreach($r['rows'] as $x){$i=trim((string)$x['i']);$l=pp19450_low($i);
        if($i===''||isset($seen[$l])||preg_match('/tainas|taigen|põhi|jahu|^õli|oliiviõli|^sool|^vesi/u',$l))continue;
        $seen[$l]=true;$n[]=$l;if(count($n)>=8)break;}
    if(!$n)return '';
    $s=implode(', ',$n);
    return mb_strtoupper(mb_substr($s,0,1,'UTF-8'),'UTF-8').mb_substr($s,1,null,'UTF-8');
}

/** Brands this person may see the menu of: the owner both, a Juhataja those of his pizzerias. */
function pp19450_brands(bool $boss,array $ids): array {
    if($boss)return array_keys(PP19450_BRANDS);
    $b=[];foreach($ids as $id)$b[function_exists('pp1848_brand')&&pp1848_brand((int)$id)==='pappa'?'pappa':'peetri']=true;
    return array_values(array_filter(array_keys(PP19450_BRANDS),static fn($k)=>isset($b[$k])))?:['peetri'];
}

/** Points 3, 4, 6: the menu page. $all = every recipe; $brand from pp19450_brands(); $a3 = A3 poster. */
function pp19450_menu(array $all,string $brand,array $brands,bool $boss,bool $a3,array $ids=[]): string {
    $e='pp19450_e';[$bName,$logo]=PP19450_BRANDS[$brand];
    $mine=pp20500_sort(pp19251_for_brands($all,[$brand]),$brand);
    if(!$boss)$mine=array_filter($mine,static fn($r)=>!($at=pp20900_only($r,$brand))||array_intersect(array_keys($at),array_map('intval',$ids))); // v20.9: a Juhataja sees them only when one of his pizzerias sells them
    $show=array_filter($mine,'pp19450_own');$wait=count($mine)-count($show);
    $q=static fn(string $b,bool $big):string=>'?v=menuu&amp;b='.$b.($big?'&amp;paber=a3':'');
    $o='<p class="rc251-back">'.pp19980_back('?v=retseptid','Retseptid').'</p>'; // v20.70: Menüükaart lives in Menüü → Retseptid since v20.60
    $o.='<section class="mn450 mn450-'.$brand.($a3?' a3':'').'" aria-label="Menüü"><div class="mn450-bar">';
    if(count($brands)>1){$o.='<nav class="mn450-seg" aria-label="Bränd">';foreach($brands as $b)$o.='<a href="'.$q($b,$a3).'"'.($b===$brand?' aria-current="page"':'').'>'.$e(PP19450_BRANDS[$b][0]).'</a>';$o.='</nav>';}
    $o.='<nav class="mn450-seg" aria-label="Paber"><a href="'.$q($brand,false).'"'.($a3?'':' aria-current="page"').'>A4</a><a href="'.$q($brand,true).'"'.($a3?' aria-current="page"':'').'>A3</a></nav>';
    if($show)$o.='<button type="button" class="mn450-print" data-bb99-print><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Prindi '.($a3?'A3':'A4').'</button>';
    $o.='</div>';
    if($boss&&$wait>0)$o.='<p class="mn450-wait"><b>'.$wait.' '.($wait===1?'pitsa ootab':'pitsat ootavad').' fotot</b> · menüüs on ainult fotoga pitsad. <a href="?v=retseptid#mn450">Pildista →</a></p>';
    $o.='<div class="mn450-sheet"><header class="mn450-top"><img src="../assets/'.$logo.'" alt="" width="72" height="72"><div><span>'.$e($bName).'</span><h2>Menüü</h2></div></header>';
    if(!$show){
        $o.='<p class="mn450-empty">'.($boss?'Siin on pitsad, millel on foto. Pildista neid lehel <a href="?v=retseptid#mn450">Retseptid</a>.':'Menüü on veel tegemisel.').'</p>';
        return $o.'</div></section>';
    }
    // v20.5: what most pizzerias sell is the menu (and the poster); specials of single pizzerias are folded below, not printed
    $main=$rare=[];foreach($show as $id=>$r){if(pp20500_rare($r,$brand))$rare[$id]=$r;else $main[$id]=$r;}
    if($main)$o.='<ul class="mn450-grid">'.pp20500_menu_items($main,$brand).'</ul>';
    return $o.pp20500_food($brand).'</div>'.pp20500_rest($brand,$rare).'</section>';
}
