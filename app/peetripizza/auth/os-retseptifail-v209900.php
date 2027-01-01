<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.99 — Robinsoni OS: recipes from a file (owner 27.12 sent photos of the recipe sheets of the kitchen).
 * The repository is public and the recipes are internal, so they never come with a release: the owner loads a JSON file in Retseptid.
 * First only a preview is made (draft in private_data), nothing changes until «Lisa retseptid».
 *  - a recipe without grams, oven and steps gets the rows of the file in the order of the sheet; toppings only the OS knows stay, last;
 *  - a recipe somebody has written: only empty cells and missing rows are filled. A different number is shown and stays, unless ticked.
 *  - allergens are never confirmed here; a new ingredient with a new allergen takes an old confirmation away, as in the recipe form (20.30).
 * «Muud retseptid» = sauces, salads, bruschettas: kept apart, so that they never get to the pizza menus, posters and prices.
 * File: {"peetri_retseptid":1,"list":[{"name","brand","rows":[{"i","g":[6 sizes],"v":[old names]}],"steps":[],"bake":""}],"muu":[{"name","rows":[[ingredient,amount]],"steps":[]}]}
 */
const PP209900_DRAFT='os-retseptifail-v209900.json';
const PP209900_MUU='os-muud-retseptid-v209900.json';
const PP209900_MUU_MAX=60;

/** @return list<string> cleaned texts */
function pp209900_texts(mixed $a,int $n,int $len): array {
    $o=[];foreach(array_slice(is_array($a)?$a:[],0,$n) as $x){$x=is_string($x)?pp19251_clean($x,$len):'';if($x!=='')$o[]=$x;}
    return $o;
}
/** Recipes of the file, checked and cleaned; null = not our file. */
function pp209900_parse(string $raw): ?array {
    $j=json_decode((string)preg_replace('/^\xEF\xBB\xBF/','',$raw),true,12);
    if(!is_array($j)||($j['peetri_retseptid']??null)!==1)return null;
    $L=[];foreach(array_slice(is_array($j['list']??null)?$j['list']:[],0,PP19251_MAX) as $r){
        if(!is_array($r)||!is_string($r['name']??null)||($name=pp19251_clean($r['name'],60))==='')continue;
        $rows=[];foreach(array_slice(is_array($r['rows']??null)?$r['rows']:[],0,PP19251_ROWS) as $x){
            if(!is_array($x)||!is_string($x['i']??null)||($i=pp19251_clean($x['i'],50))==='')continue;
            $g=[];foreach(array_keys(PP19251_SIZES) as $s){$v=$x['g'][$s]??'';$g[$s]=is_string($v)||is_int($v)||is_float($v)?pp19251_clean((string)$v,12):'';}
            $rows[]=['i'=>$i,'g'=>$g,'v'=>pp209900_texts($x['v']??null,10,50)];}
        $steps=pp209900_texts($r['steps']??null,PP19251_STEPS,300);if(!$rows&&!$steps)continue;
        $b=$r['brand']??'';$L[]=['name'=>$name,'brand'=>is_string($b)&&isset(PP19251_BRANDS[$b])?$b:'koik','rows'=>$rows,'steps'=>$steps,'bake'=>is_string($r['bake']??null)?pp19251_clean($r['bake'],80):''];
    }
    $M=pp209900_muu_clean($j['muu']??null);
    return $L||$M?['list'=>$L,'muu'=>$M]:null;
}
function pp209900_muu_clean(mixed $a): array {
    $o=[];foreach(array_slice(is_array($a)?$a:[],0,PP209900_MUU_MAX) as $r){
        if(!is_array($r)||!is_string($r['name']??null)||($name=pp19251_clean($r['name'],60))==='')continue;
        $rows=[];foreach(array_slice(is_array($r['rows']??null)?$r['rows']:[],0,PP19251_ROWS) as $x)if(is_array($x)&&is_string($x[0]??null)&&($i=pp19251_clean($x[0],50))!=='')$rows[]=[$i,is_string($x[1]??null)?pp19251_clean($x[1],30):''];
        $steps=pp209900_texts($r['steps']??null,PP19251_STEPS,300);if($rows||$steps)$o[]=['name'=>$name,'rows'=>$rows,'steps'=>$steps];}
    return $o;
}
/** Sauces, salads and other things that are not pizzas. */
function pp209900_muu(): array {return pp209900_muu_clean(pp1881m_read(PP209900_MUU)['l']??null);}

/** Recipe of the same name and brand; a recipe of both brands counts too. */
function pp209900_find(array $all,array $n): ?string {
    $k=pp203000_key($n['name']);$both=null;
    foreach($all as $id=>$r)if(pp203000_key($r['name'])===$k){if($r['brand']===$n['brand'])return (string)$id;if($r['brand']==='koik')$both=(string)$id;}
    return $both;
}
/** What the file does to one recipe: ['r' the new recipe, 'new' nobody has written it, 'add' filled cells and rows, 'diff' [[what, now, file], …], 'own' ingredients only the OS has]. */
function pp209900_merge(?array $old,array $n,bool $force=false): array {
    $empty=!$old||!empty($old['demo'])||(!pp19251_used_sizes($old)&&!$old['steps']&&$old['bake']==='');
    $r=$old??['name'=>$n['name'],'brand'=>$n['brand'],'rows'=>[],'bake'=>'','steps'=>[],'photo'=>'','at'=>0];
    $low=static fn(string $s):string=>pp19450_low($s);$add=0;$diff=[];$own=[];
    if($empty){
        $have=[];$rows=[];foreach($n['rows'] as $x){$have[$low($x['i'])]=true;foreach($x['v'] as $v)$have[$low($v)]=true;$rows[]=['i'=>$x['i'],'g'=>$x['g']];$add++;}
        if(empty($r['demo']))foreach($r['rows'] as $x)if(!isset($have[$low($x['i'])])&&count($rows)<PP19251_ROWS){$rows[]=$x;$own[]=$x['i'];}
        $r['rows']=$rows;$r['steps']=$n['steps'];$r['bake']=$n['bake'];
    }else{
        foreach($n['rows'] as $x){
            $at=null;foreach(array_merge([$x['i']],$x['v']) as $name)foreach($r['rows'] as $k=>$y)if($at===null&&$low($y['i'])===$low($name))$at=$k;
            if($at===null){if(count($r['rows'])<PP19251_ROWS){$r['rows'][]=['i'=>$x['i'],'g'=>$x['g']];$add++;}continue;}
            foreach($x['g'] as $s=>$v){$now=$r['rows'][$at]['g'][$s];if($v===''||$v===$now)continue;
                if($now==='')$add++;else{$diff[]=[$r['rows'][$at]['i'].', '.PP19251_SIZES[$s],$now,$v];if(!$force)continue;}
                $r['rows'][$at]['g'][$s]=$v;}
        }
        foreach(['steps'=>'Kuidas teha','bake'=>'Ahi'] as $f=>$t){if(!$n[$f]||$n[$f]===$r[$f])continue;
            if(!$r[$f]){$r[$f]=$n[$f];$add++;}else{$s=static fn($v)=>is_array($v)?implode(' ',$v):$v;$diff[]=[$t,$s($r[$f]),$s($n[$f])];if($force)$r[$f]=$n[$f];}}
    }
    if($old&&!empty($old['alok'])&&array_diff(pp203200_by_rows($r['rows']),pp203200_by_rows($old['rows']),$old['al']??[]))unset($r['alok']);
    unset($r['demo']);
    return ['r'=>$r,'new'=>$empty,'add'=>$add,'diff'=>$diff,'own'=>$own];
}

/** Buttons of this page. Returns the address to go to. */
function pp209900_post(array $p,?array $file): string {return (string)pp214700_locked(pp19251_file(),static fn()=>pp209900_post0($p,$file),'v=retseptid#fail99');} // v21.0.48
function pp209900_post0(array $p,?array $file): string {
    $a=(string)($p['action']??'');$at='v=retseptid#fail99';
    if($a==='rc-fail'){
        $tmp=(string)($file['tmp_name']??'');$d=null;
        if((int)($file['error']??1)===UPLOAD_ERR_OK&&is_uploaded_file($tmp)&&(int)filesize($tmp)<=524288)$d=pp209900_parse((string)file_get_contents($tmp));
        if($d===null){pp206500_say(false,'See ei ole retseptide fail. Midagi ei muudetud.');return $at;}
        if(!pp1881m_write(PP209900_DRAFT,$d+['at'=>time()])){pp206500_say(false);return $at;}
        pp206500_say(true,'Fail loetud. Vaata üle ja kinnita.');return $at;
    }
    if($a==='rc-fail-muu'){ // delete one of «Muud retseptid»
        $n=is_string($p['n']??null)?$p['n']:'';$l=pp209900_muu();$k=array_values(array_filter($l,static fn($r)=>$r['name']!==$n));
        $ok=!empty($p['sure'])&&count($k)<count($l)&&pp1881m_write(PP209900_MUU,['l'=>$k]);pp206500_say($ok,$ok?'Kustutatud.':(empty($p['sure'])?'Märgi enne linnuke.':''));return 'v=retseptid#muud99';
    }
    if(($p['w']??'')!=='jah'){pp1881m_write(PP209900_DRAFT,[]);pp206500_say(true,'Faili ei kasutatud.');return 'v=retseptid';}
    $d=pp1881m_read(PP209900_DRAFT);if(empty($d['list'])&&empty($d['muu'])){pp206500_say(false,'Vali fail uuesti.');return $at;}
    if((string)($p['at']??'')!==(string)($d['at']??0)){pp206500_say(false,'Vahepeal loeti teine fail. Vaata uuesti üle.');return $at;}
    $force=[];foreach(is_array($p['uus']??null)?$p['uus']:[] as $k)if(is_string($k))$force[$k]=true;
    $all=pp19251_all();$n=0;
    foreach((array)$d['list'] as $k=>$x){
        $id=pp209900_find($all,$x);$m=pp209900_merge($id===null?null:$all[$id],$x,isset($force[(string)$k]));
        if($id!==null&&$m['r']==$all[$id])continue;
        if($id===null){if(count($all)>=PP19251_MAX)continue;do{$id=bin2hex(random_bytes(4));}while(isset($all[$id]));}
        $m['r']['at']=time();$all[$id]=$m['r'];$n++;
    }
    $ok=!$n||pp19251_save_all($all);
    if($ok&&!empty($d['muu'])){$have=pp209900_muu();$nm=array_column($have,'name');foreach((array)$d['muu'] as $x)if(!in_array($x['name'],$nm,true)&&count($have)<PP209900_MUU_MAX){$have[]=$x;$n++;}$ok=pp1881m_write(PP209900_MUU,['l'=>$have]);}
    if($ok)pp1881m_write(PP209900_DRAFT,[]);
    pp206500_say($ok,$ok?($n?'Lisatud või täiendatud retsepte: '.$n.'.':'Kõik oli juba olemas.'):'');
    return 'v=retseptid';
}

/** Part of Retseptid (owner only): the file, its preview and «Muud retseptid». */
function pp209900_box(array $all,string $csrf): string {
    $e='pp203000_e';$d=pp1881m_read(PP209900_DRAFT);$hid='<input type="hidden" name="csrf" value="'.$e($csrf).'">';$o='';
    if(!empty($d['list'])||!empty($d['muu'])){
        $o.='<section class="panel wide f99" id="fail99"><header><h2>Retseptid failist</h2></header><p class="hint30">Midagi pole veel muudetud. Sinu kirjutatud numbrid jäävad alles, kui sa linnukest ei pane.</p><form method="post">'.$hid.'<input type="hidden" name="action" value="rc-fail-ok"><input type="hidden" name="at" value="'.(int)($d['at']??0).'"><ul>';
        foreach((array)$d['list'] as $k=>$x){
            $id=pp209900_find($all,$x);$m=pp209900_merge($id===null?null:$all[$id],$x);$f=$m['r'];
            $st=$id===null?'uus retsept':($m['new']?'grammid lisanduvad':($m['add']?$m['add'].' tühja kohta täitub':'juba olemas'));
            $o.='<li><details'.($m['diff']?' open':'').'><summary><b>'.$e($x['name']).'</b><span'.($m['diff']?' class="w99"':'').'>'.$st.($m['diff']?' · '.count($m['diff']).' erinevust':'').'</span></summary>'.pp209900_table($f);
            if($f['steps']){$o.='<ol>';foreach($f['steps'] as $s)$o.='<li>'.$e($s).'</li>';$o.='</ol>';}
            if($m['own'])$o.='<p>Failis pole, jääb alles ilma grammideta: '.$e(implode(', ',$m['own'])).'</p>';
            if($m['diff']){$o.='<p class="w99">Erineb:</p><ul class="d99">';foreach($m['diff'] as [$t,$a,$b])$o.='<li><b>'.$e($t).'</b> praegu '.$e($a).', failis '.$e($b).'</li>';$o.='</ul><label class="chk"><input type="checkbox" name="uus[]" value="'.$k.'"> Võta failist</label>';}
            $o.='</details></li>';
        }
        $have=array_column(pp209900_muu(),'name');
        foreach((array)($d['muu']??[]) as $x)$o.='<li><details><summary><b>'.$e($x['name']).'</b><span>'.(in_array($x['name'],$have,true)?'juba olemas':'muu retsept').'</span></summary>'.pp209900_muu_html($x).'</details></li>';
        return $o.'</ul><p class="b99"><button type="submit" name="w" value="jah" class="btn30">Lisa retseptid</button><button type="submit" name="w" value="ei" class="sec32">Loobu</button></p></form></section>'.pp209900_muu_box($csrf);
    }
    return pp209900_muu_box($csrf);
}
/** v21.0.74: the file goes into the same card as «Uus retsept»; while a file waits to be checked there is nothing to add. */
function pp217400_file(string $csrf): string {
    $d=pp1881m_read(PP209900_DRAFT);if(!empty($d['list'])||!empty($d['muu']))return '';
    return '<details class="m13 f99" id="fail99"><summary>Lisa failist</summary><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.pp203000_e($csrf).'">'.'<input type="hidden" name="action" value="rc-fail"><label>Retseptide fail (.json)<input type="file" name="fail" accept=".json,application/json" required></label><button type="submit" class="btn30">Vaata üle</button></form></details>';
}
function pp209900_table(array $r): string {
    $e='pp203000_e';$sz=pp19251_used_sizes($r);if(!$r['rows'])return '';
    $o='<table><tbody><tr class="h99"><th>Koostis, g</th>'; /* no thead: with it a phone turns the table into cards (20.71), here it fits */foreach($sz as $s)$o.='<th>'.PP19251_SIZES[$s].'</th>';$o.='</tr>';
    foreach($r['rows'] as $x){$o.='<tr><th>'.$e($x['i']).'</th>';foreach($sz as $s)$o.='<td>'.(($x['g'][$s]??'')===''?'–':$e($x['g'][$s])).'</td>';$o.='</tr>';}
    return $o.'</tbody></table>';
}
function pp209900_muu_html(array $r): string {
    $e='pp203000_e';$o='';if($r['rows']){$o='<table><tbody>';foreach($r['rows'] as [$i,$v])$o.='<tr><th>'.$e($i).'</th><td>'.$e($v).'</td></tr>';$o.='</tbody></table>';}
    if($r['steps']){$o.='<ol>';foreach($r['steps'] as $s)$o.='<li>'.$e($s).'</li>';$o.='</ol>';}
    return $o;
}
function pp209900_muu_box(string $csrf): string {
    $l=pp209900_muu();if(!$l)return '';$e='pp203000_e';
    $o='<section class="panel wide f99" id="muud99"><header><h2>Muud retseptid</h2></header><p class="hint30">Köök näeb neid: ☰ → Retseptid.</p><ul>';
    foreach($l as $r)$o.='<li><details><summary><b>'.$e($r['name']).'</b></summary>'.pp209900_muu_html($r).'<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="rc-fail-muu"><input type="hidden" name="n" value="'.$e($r['name']).'"><label class="chk"><input type="checkbox" name="sure" value="1" required> Jah, kustuta</label><button type="submit" class="sec32">Kustuta</button></form></details></li>';
    return $o.'</ul></section>';
}
/** The same for the kitchen (api/retseptid-v203100.php): the amount stands in the name, there are no sizes. */
function pp209900_kitchen(): array {
    $g=array_fill(0,count(PP19251_SIZES),'');$o=[];
    foreach(pp209900_muu() as $r)$o[]=['n'=>$r['name'],'p'=>'','f'=>1,'r'=>array_map(static fn($x)=>[$x[0].($x[1]!==''?' · '.$x[1]:''),$g],$r['rows']),'b'=>'','s'=>$r['steps'],'a'=>null];
    return $o;
}
