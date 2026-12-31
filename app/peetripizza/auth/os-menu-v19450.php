<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.45 — «Menüü» (owner 18.12 «Го все»: карточка меню с фото пицц для франшизы).
 *  1 «Pildista neid» on Retseptid (owner): the pizzas sold most that have no own photo yet, each with a camera button;
 *    a pizza without a recipe gets one by the same tap («mn-snap»).
 *  3 «Menüü» page in Robinsoni OS: photo, name, «Kirjeldus» or the toppings from the recipe, sizes. Peetri or Pappa look.
 *  4 The menu page itself is gone (v20.99.9): the printed menu with prices is in Reklaam → Trükised.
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
    }else $o.='<p class="mn450-hint"><a href="?v=trykised&amp;osa=menuu#valik64">Vaata menüüd<i class="ar52" aria-hidden="true"></i></a></p>';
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

/** Brands this person may see the menu of: the owner both, a Juhataja those of his pizzerias. */
function pp19450_brands(bool $boss,array $ids): array {
    if($boss)return array_keys(PP19450_BRANDS);
    $b=[];foreach($ids as $id)$b[function_exists('pp1848_brand')&&pp1848_brand((int)$id)==='pappa'?'pappa':'peetri']=true;
    return array_values(array_filter(array_keys(PP19450_BRANDS),static fn($k)=>isset($b[$k])))?:['peetri'];
}

