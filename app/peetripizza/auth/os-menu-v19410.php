<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.41 — «Menüü» (owner 18.12 «Го все»: карточка меню с фото пицц для франшизы).
 *  1 «Pildista neid» on Retseptid (owner): the pizzas sold most that have no own photo yet, each with a camera button;
 *    a pizza without a recipe gets one by the same tap («mn-snap»).
 *  3 «Menüü» page in Robinsoni OS: photo, name, «Kirjeldus» or the toppings from the recipe, sizes. Peetri or Pappa look.
 *  4 Print A4 / A3 (os-menu-v19410.css, os-menu-a3-v19410.css).
 *  6 A Juhataja sees the menu of his pizzerias' brands, read only. Only own photos go to the menu (no «Näidis», no empty).
 * Prices are not shown (they are on peetripizza.ee and can differ by pizzeria).
 */

const PP19410_TOP=20;          // «Pildista neid»: this many best sellers
const PP19410_DESC=120;        // «Kirjeldus» length
const PP19410_ICON='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 3l9 9-9 9"/><circle cx="10" cy="9" r="1"/><circle cx="8" cy="14" r="1"/><circle cx="13" cy="15" r="1"/></svg>';
const PP19410_BRANDS=['peetri'=>['Peetri Pizza','peetri-logo-square-v185.png'],'pappa'=>['Pappa Pizza','pappa-logo-v1848.png']];

function pp19410_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp19410_low(string $s): string {return mb_strtolower(trim($s),'UTF-8');}
/** An own photo: not empty and not the example one. */
function pp19410_own(array $r): bool {return ($r['photo']??'')!==''&&empty($r['demo']);}

/** Recipe id by name (case does not matter), or ''. */
function pp19410_find(array $all,string $name): string {
    $l=pp19410_low($name);if($l==='')return '';
    foreach($all as $id=>$r)if(pp19410_low((string)$r['name'])===$l)return (string)$id;
    return '';
}

/** Best sellers without an own photo. Returns ['done'=>n,'all'=>n,'list'=>[[name,id,why]]]. */
function pp19410_todo(array $all,array $sold): array {
    $done=0;$list=[];$seen=[];
    foreach(array_slice(array_values($sold),0,PP19410_TOP) as $n){
        $n=(string)$n;$l=pp19410_low($n);if($l===''||isset($seen[$l]))continue;$seen[$l]=true;
        $id=pp19410_find($all,$n);
        if($id!==''&&pp19410_own($all[$id])){$done++;continue;}
        $why=$id===''?'Retsepti pole':(!empty($all[$id]['demo'])&&$all[$id]['photo']!==''?'Näidisfoto':'Foto puudub');
        $list[]=[$id!==''?(string)$all[$id]['name']:$n,$id,$why];
    }
    return ['done'=>$done,'all'=>count($seen),'list'=>$list];
}

/** Point 1: the box on Retseptid (owner only). $sold = pizza names, best first. */
function pp19410_snap_box(array $all,array $sold,string $ok=''): string {
    if(!$sold||!function_exists('pp19360_btn'))return '';
    $t=pp19410_todo($all,$sold);if(!$t['all'])return '';
    $e='pp19410_e';
    $o='<section class="mn410-snap'.($t['list']?'':' ok').'" id="mn410" aria-label="Pildista neid"><header><div><b>'.($t['list']?'Pildista neid':'Kõik pitsad on pildistatud').'</b>'
        .'<small>'.$t['done'].' / '.$t['all'].' pildistatud · enim müüdud pitsad</small></div>'
        .'<progress max="'.$t['all'].'" value="'.$t['done'].'">'.$t['done'].' / '.$t['all'].'</progress></header>';
    if($ok==='1')$o.='<p class="mn410-saved" role="status">Foto salvestatud.</p>';
    elseif($ok!=='')$o.='<p class="mn410-saved bad" role="alert">Foto ei salvestunud. Proovi uuesti.</p>';
    if($t['list']){
        $o.='<p class="mn410-hint">Ülevalt, päevavalguses, pitsa keset kaadrit. Foto lõigatakse ise ruuduks.</p><ul>';
        foreach($t['list'] as [$n,$id,$why]){
            $btn=$id!==''?pp19360_btn('rc-photo',['r'=>$id,'back'=>'list']):pp19360_btn('mn-snap',['name'=>$n]);
            $o.='<li><span><b>'.$e($n).'</b><small>'.$e($why).'</small></span>'.$btn.'</li>';
        }
        $o.='</ul>';
    }else $o.='<p class="mn410-hint"><a href="?v=menuu">Vaata menüüd →</a></p>';
    return $o.'</section>';
}

/** «mn-snap»: a best seller without a recipe → new recipe with this name + the photo. Returns [recipe id, error]. */
function pp19410_snap_new(string $name,?array $file): array {
    $name=pp19251_clean($name,60);if($name===''||!$file)return ['','rcphoto'];
    $id=pp19410_find(pp19251_all(),$name);
    if($id==='')$id=pp19251_add($name);
    if($id==='')return ['','rcbad'];
    return [$id,pp19360_rc_photo($id,$file)];
}

/** What the menu says under the name: «Kirjeldus», else the toppings from the recipe (no dough, no grams). */
function pp19410_line(array $r): string {
    $d=trim((string)($r['desc']??''));if($d!=='')return $d;
    $n=[];$seen=[];
    foreach($r['rows'] as $x){$i=trim((string)$x['i']);$l=pp19410_low($i);
        if($i===''||isset($seen[$l])||preg_match('/tainas|taigen|põhi|jahu|^õli|oliiviõli|^sool|^vesi/u',$l))continue;
        $seen[$l]=true;$n[]=$l;if(count($n)>=8)break;}
    if(!$n)return '';
    $s=implode(', ',$n);
    return mb_strtoupper(mb_substr($s,0,1,'UTF-8'),'UTF-8').mb_substr($s,1,null,'UTF-8');
}

/** Brands this person may see the menu of: the owner both, a Juhataja those of his pizzerias. */
function pp19410_brands(bool $boss,array $ids): array {
    if($boss)return array_keys(PP19410_BRANDS);
    $b=[];foreach($ids as $id)$b[function_exists('pp1848_brand')&&pp1848_brand((int)$id)==='pappa'?'pappa':'peetri']=true;
    return array_values(array_filter(array_keys(PP19410_BRANDS),static fn($k)=>isset($b[$k])))?:['peetri'];
}

/** Points 3, 4, 6: the menu page. $all = every recipe; $brand from pp19410_brands(); $a3 = A3 poster. */
function pp19410_menu(array $all,string $brand,array $brands,bool $boss,bool $a3): string {
    $e='pp19410_e';[$bName,$logo]=PP19410_BRANDS[$brand];
    $mine=pp19251_for_brands($all,[$brand]);
    $show=array_filter($mine,'pp19410_own');$wait=count($mine)-count($show);
    $q=static fn(string $b,bool $big):string=>'?v=menuu&amp;b='.$b.($big?'&amp;paber=a3':'');
    $o=function_exists('pp19280_crumb')?pp19280_crumb():'';
    $o.='<section class="mn410 mn410-'.$brand.($a3?' a3':'').'" aria-label="Menüü"><div class="mn410-bar">';
    if(count($brands)>1){$o.='<nav class="mn410-seg" aria-label="Bränd">';foreach($brands as $b)$o.='<a href="'.$q($b,$a3).'"'.($b===$brand?' aria-current="page"':'').'>'.$e(PP19410_BRANDS[$b][0]).'</a>';$o.='</nav>';}
    $o.='<nav class="mn410-seg" aria-label="Paber"><a href="'.$q($brand,false).'"'.($a3?'':' aria-current="page"').'>A4</a><a href="'.$q($brand,true).'"'.($a3?' aria-current="page"':'').'>A3</a></nav>';
    if($show)$o.='<button type="button" class="mn410-print" data-bb99-print><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Prindi '.($a3?'A3':'A4').'</button>';
    $o.='</div>';
    if($boss&&$wait>0)$o.='<p class="mn410-wait"><b>'.$wait.' '.($wait===1?'pitsa ootab':'pitsat ootavad').' fotot</b> · menüüs on ainult oma fotoga pitsad. <a href="?v=retseptid#mn410">Pildista →</a></p>';
    $o.='<div class="mn410-sheet"><header class="mn410-top"><img src="../assets/'.$logo.'" alt="" width="72" height="72"><div><span>'.$e($bName).'</span><h2>Menüü</h2></div></header>';
    if(!$show){
        $o.='<p class="mn410-empty">'.($boss?'Siin on pitsad, millel on oma foto. Pildista neid lehel <a href="?v=retseptid#mn410">Retseptid</a>.':'Menüü on veel tegemisel.').'</p>';
        return $o.'</div></section>';
    }
    $o.='<ul class="mn410-grid">';
    foreach($show as $id=>$r){
        $sz=[];foreach(pp19251_used_sizes($r) as $s)$sz[]=PP19251_SIZES[$s];
        $line=pp19410_line($r);
        $o.='<li><figure><img src="?v=rc-img&amp;r='.$e($id).'&amp;h='.$e($r['photo']).'" alt="'.$e($r['name']).'" loading="lazy"></figure>'
            .'<b>'.$e($r['name']).'</b>'.($line!==''?'<p>'.$e($line).'</p>':'').($sz?'<small>'.$e(implode(' · ',$sz)).'</small>':'').'</li>';
    }
    return $o.'</ul></div></section>';
}
