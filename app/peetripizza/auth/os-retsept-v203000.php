<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.30 — Retseptid (owner 25.12 picked 14, 15, 17 of the six packs).
 * 14 Grams for the other sizes: the owner writes one size, the form fills the empty fields by the area of the pizza (assets/os-menuuleht-v203000.js).
 *    The diameters are the owner's own numbers (private_data/os-suurused-v203000.json); we never guess them.
 * 15 Allergens: OS suggests them from the ingredients, a person confirms. Until then they are shown only in the edit form.
 *    Recipe fields: 'al' = list of keys, 'alok' = 1 when confirmed.
 * 17 «Seinale A4»: one recipe on one sheet for the kitchen wall (?v=retsept&r=…&sein=1).
 */
const PP203000_DIA='os-suurused-v203000.json';
/** key => [Estonian name, SVG path]. The 14 allergens of EU regulation 1169/2011, annex II. */
const PP203000_AL=[
 'gluteen'=>['Gluteen','<path d="M12 21V9M12 9c-3 0-4-2-4-4 3 0 4 2 4 4zM12 9c3 0 4-2 4-4-3 0-4 2-4 4zM12 14c-3 0-5-2-5-4 3 0 5 2 5 4zM12 14c3 0 5-2 5-4-3 0-5 2-5 4zM12 19c-3 0-5-2-5-4 3 0 5 2 5 4zM12 19c3 0 5-2 5-4-3 0-5 2-5 4z"/>'],
 'piim'=>['Piim (laktoos)','<path d="M9 3h6v4l2 4v10H7V11l2-4z"/><path d="M7 14h10"/>'],
 'muna'=>['Muna','<path d="M12 3c4 0 6.5 6 6.5 10a6.5 6.5 0 0 1-13 0C5.5 9 8 3 12 3z"/>'],
 'kala'=>['Kala','<path d="M3 12c4-6 11-6 14 0-3 6-10 6-14 0zM17 12l4-4v8z"/><path d="M7.5 11.5v.01"/>'],
 'koorik'=>['Koorikloomad','<path d="M18 5c-8-1-13 4-12 9 1 4 6 5 9 3-3 0-5-1-5-4s3-5 8-5zM18 5l3-2M18 8l3 1M8 18l-2 3M12 19v2"/>'],
 'mollusk'=>['Molluskid','<path d="M12 20C6 18 3 13 4 8c3-3 13-3 16 0 1 5-2 10-8 12z"/><path d="M12 20V6M12 20 8 6.5M12 20l4-13.5"/>'],
 'pahkel'=>['Pähklid','<path d="M5 10h14c0 6-3 10-7 11-4-1-7-5-7-11z"/><path d="M4 10c0-4 4-6 8-6s8 2 8 6zM12 4V2"/>'],
 'maapahkel'=>['Maapähkel','<path d="M12 3c3 0 4 2 4 4s-1.5 3-1.5 5 2 3 2 5-1.5 4-4.5 4-4.5-2-4.5-4 2-3 2-5S8 9 8 7s1-4 4-4z"/><path d="M12 7v.01M12 17v.01"/>'],
 'soja'=>['Soja','<path d="M5 19C4 11 10 4 19 5c1 8-5 15-14 14z"/><circle cx="9.5" cy="14.5" r="1.6"/><circle cx="14" cy="10" r="1.6"/>'],
 'seller'=>['Seller','<path d="M9 21c0-6 0-9-2-13M12 21V8M15 21c0-6 0-9 2-13"/><path d="M7 8c-2-1-2-4 0-5 1 1 2 1 2 3M12 8c-2-1-2-4 0-5 2 1 2 4 0 5zM17 8c2-1 2-4 0-5-1 1-2 1-2 3"/>'],
 'sinep'=>['Sinep','<path d="M8 9h8v12H8zM10 9V6h4v3M12 6V3"/><path d="M8 13h8M8 17h8"/>'],
 'seesam'=>['Seesam','<path d="M8 5c2 2 2 4 0 6-2-2-2-4 0-6zM16 5c2 2 2 4 0 6-2-2-2-4 0-6zM12 13c2 2 2 4 0 6-2-2-2-4 0-6z"/>'],
 'sulfit'=>['Sulfitid','<path d="M8 3h8v5a4 4 0 0 1-8 0zM12 12v7M9 21h6"/><path d="M8 6h8"/>'],
 'lupiin'=>['Lupiin','<path d="M12 21V10"/><circle cx="12" cy="4.5" r="1.6"/><circle cx="9" cy="8" r="1.6"/><circle cx="15" cy="8" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><path d="M12 18c-3 0-4-1-5-3M12 18c3 0 4-1 5-3"/>'],
];
/** What an ingredient usually contains. Only a suggestion: the label of the real product decides. */
const PP203000_AL_RULES=[
 'gluteen'=>'/tainas|taigen|põhi|jahu|nagits|krutoon|leib|sai\b|lihapall|riivsai|kebab/u',
 'piim'=>'/juust|mozzarella|parmesan|gouda|edam|tilsit|forte|cheddar|feta|manchego|kreemjuust|creme bonjour|koor|jogurt|alfredo|valge kaste|pesto|c[ae]e?sari?|basiilikukaste|trühvlipasta/u',
 'muna'=>'/muna|majonees|c[ae]e?sari?|burgeri kaste|küüslaugukaste/u',
 'kala'=>'/tuunikala|lõhe|anšoovis|kala(?!mata)|c[ae]e?sari?/u',
 'koorik'=>'/krevet|krabi|vähi/u','mollusk'=>'/rannakar|kalmaar|austr|mereann/u',
 'pahkel'=>'/(?<!maa)pähk|pesto|mandel|pistaatsia/u','maapahkel'=>'/maapähk/u','soja'=>'/soja|tofu|teriyaki/u',
 'seller'=>'/seller/u','sinep'=>'/sinep|burgeri kaste/u','seesam'=>'/seesam|tahini/u','sulfit'=>'/vein|balsamico/u','lupiin'=>'/lupiin/u',
];

/** The same name in recipes, on the site and in orders: lower case, without the word «pizza» at the end. */
function pp203000_key(string $n): string {return (string)preg_replace('/\s+(?:pizza|pitsa)$/u','',pp19450_low($n));}
/** (15) Allergen keys the ingredients suggest, in the order of the list. A pizza stands on dough, so gluten is always asked. */
function pp203000_al_suggest(array $rows): array {
    $o=[];$gf=false;
    foreach($rows as $x){$i=pp19450_low((string)($x['i']??''));if($i==='')continue;
        if(str_contains($i,'gluteeniva')){$gf=true;continue;}
        foreach(PP203000_AL_RULES as $k=>$re)if(preg_match($re,$i)&&!($k==='piim'&&str_contains($i,'vegan')))$o[$k]=true;}
    if($rows&&!$gf)$o['gluteen']=true;
    return array_values(array_filter(array_keys(PP203000_AL),static fn($k)=>isset($o[$k])));
}
/** What the form ticks before a person has saved anything. v20.32: also the table of the website (auth/os-allergeenid-v203200.php). */
function pp203000_al_start(array $r): array {return function_exists('pp203200_al_state')?pp203200_al_state($r)['on']:pp203000_al_suggest($r['rows']);}
/** Stored fields of a recipe, cleaned: ['al'=>…,'alok'=>1] or [] (then nothing new is written and old confirmations stay valid). */
function pp203000_al_fields(array $r): array {
    if(!is_array($r['al']??null))return [];
    $al=array_values(array_filter(array_keys(PP203000_AL),static fn($k)=>in_array($k,$r['al'],true)));
    return ['al'=>$al]+(!empty($r['alok'])?['alok'=>1]:[]);
}
/** From the form. A new ingredient that brings an allergen nobody ticked takes the old confirmation away. */
function pp203000_al_save(array $r,array $old,array $p): array {
    unset($r['al'],$r['alok']);if(empty($p['al_form']))return $r+pp203000_al_fields($old);
    $al=[];foreach((array)($p['al']??[]) as $k)if(is_string($k)&&isset(PP203000_AL[$k]))$al[]=$k;
    $ok=!empty($p['alok']);
    if($ok&&!empty($old['alok'])){$new=array_diff(pp203000_al_suggest($r['rows']),pp203000_al_suggest($old['rows']),$al);if($new)$ok=false;}
    if(!$ok&&!isset($old['al'])&&$al===pp203000_al_start($old))return $r; // only our own suggestion, not confirmed: nothing to keep
    return $r+pp203000_al_fields(['al'=>$al,'alok'=>$ok]);
}
function pp203000_al_ico(string $k): string {return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.PP203000_AL[$k][1].'</svg>';}
/** Confirmed allergens as icons with words; '' when nobody has confirmed them. */
function pp203000_al_html(array $r): string {
    $f=pp203000_al_fields($r);if(empty($f['alok']))return '';
    if(!$f['al'])return '<p class="al30 no30">Allergeene pole.</p>';
    $o='<ul class="al30" aria-label="Allergeenid">';foreach($f['al'] as $k)$o.='<li>'.pp203000_al_ico($k).'<span>'.PP203000_AL[$k][0].'</span></li>';
    return $o.'</ul>';
}
/** Part of the edit form. */
function pp203000_al_form(array $r): string {
    $f=pp203000_al_fields($r);$on=$f['al']??pp203000_al_start($r);$ok=!empty($f['alok']);
    $o='<fieldset class="alf30" id="allergeenid"><legend>Allergeenid</legend><p class="hint">'.($ok?'Kinnitatud. ':'').'OS pakub koostisosade järgi, õige vastus on toote pakendil. Kuni sa pole kinnitanud, ei näita OS neid kusagil.</p><input type="hidden" name="al_form" value="1"><div class="alg30">';
    foreach(PP203000_AL as $k=>[$n])$o.='<label><input type="checkbox" name="al[]" value="'.$k.'"'.(in_array($k,$on,true)?' checked':'').'><span>'.pp203000_al_ico($k).$n.'</span></label>';
    return $o.'</div><label class="chk"><input type="checkbox" name="alok" value="1"'.($ok?' checked':'').'> Kontrollisin pakenditelt ja kinnitan</label></fieldset>';
}

/** (14) Diameters in cm by size index; only the ones the owner wrote. */
function pp203000_dia(): array {
    $o=[];foreach((array)(pp1881m_read(PP203000_DIA)['d']??[]) as $s=>$v)if(isset(PP19251_SIZES[(int)$s])&&is_numeric($v)&&$v>=10&&$v<=80)$o[(int)$s]=(float)$v;
    return $o;
}
function pp203000_dia_save(array $p): void {
    if(!is_array($p['dia']??null))return;
    require_once __DIR__.'/kirjuta-v214200.php';$f=pp1881m_file(PP203000_DIA);
    pp214700_locked($f,static function()use($p,$f):void{ // v21.0.54: a wrong number (3 or 320 cm) keeps the one that was there; only an empty field takes it away
        $old=pp203000_dia();$d=[];
        foreach(array_keys(PP19251_SIZES) as $s){$x=$p['dia'][$s]??null;$v=str_replace(',','.',trim(is_string($x)?$x:''));
            if(is_numeric($v)&&$v>=10&&$v<=80)$d[$s]=(float)$v;elseif(isset($old[$s])&&(!is_string($x)||$v!==''))$d[$s]=$old[$s];}
        if($d!=$old&&pp214700_aside($f))pp1881m_write(PP203000_DIA,['d'=>(object)$d]);
    });
}
/** The strip under the ingredient table. The numbers are filled in the browser and saved only with «Salvesta». */
function pp203000_dia_form(): string {
    $d=pp203000_dia();$o='<div class="dia30" data-dia30><b>Teised suurused</b><p class="hint">Kirjuta pitsa läbimõõt. Siis täida ühe suuruse grammid ja vajuta „Arvuta”: tühjad lahtrid täituvad pinna järgi. Kirjutatut see ei muuda.</p><div class="dg30">';
    foreach(PP19251_SIZES as $s=>$n)$o.='<label><span>'.$n.', cm</span><input name="dia['.$s.']" inputmode="decimal" maxlength="4" value="'.(isset($d[$s])?str_replace('.',',',(string)$d[$s]):'').'"></label>';
    return $o.'</div><button type="button" class="rc251-btn" data-arvuta30>Arvuta tühjad lahtrid</button><p class="hint" role="status" data-say30></p></div>';
}

/** (17) The wall sheet. */
function pp203000_wall(string $id,array $r): string {
    $e='pp203000_e';$sz=pp19251_used_sizes($r);$n=count($r['rows']);
    $o='<div class="noprint bar30">'.pp19980_back('?v=retsept&r='.$id,'Retsept').'<button type="button" class="btn30" data-pp1869-print>Prindi A4</button></div>';
    if(!$sz)$o.='<p class="noprint hint30">Grammid on lisamata. Kaart on kasulik siis, kui need on olemas.</p>';
    $o.='<article class="sein30'.($n>9?' many30':'').($r['brand']==='pappa'?' pappa30':'').'"><header>'.($r['photo']!==''?'<img src="'.pp20500_src($id,$r).'" alt="">':'').'<h2>'.$e($r['name']).'</h2></header>';
    if($r['rows']){
        $o.='<table><thead><tr><th></th>';foreach($sz as $s)$o.='<th>'.PP19251_SIZES[$s].'</th>';$o.='</tr></thead><tbody>';
        foreach($r['rows'] as $x){$o.='<tr><th>'.$e($x['i']).'</th>';foreach($sz as $s)$o.='<td>'.(($x['g'][$s]??'')===''?'—':$e($x['g'][$s])).'</td>';$o.='</tr>';}
        $o.='</tbody></table>'.($sz?'<p class="un30">Kogused grammides, kui pole teisiti kirjas.</p>':'');
    }
    if($r['bake']!=='')$o.='<p class="ah30"><b>Ahi</b> '.$e($r['bake']).'</p>';
    if($r['steps']){$o.='<ol>';foreach($r['steps'] as $s)$o.='<li>'.$e($s).'</li>';$o.='</ol>';}
    $al=pp203000_al_html($r);
    return $o.($al!==''?'<footer>'.$al.'</footer>':'').'</article>';
}
