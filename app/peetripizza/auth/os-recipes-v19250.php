<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.25 — Robinsoni OS «Retseptid» (owner 17.12 after the franchise meeting: «рецепты, как делать пиццы»).
 * The owner writes the recipes himself in the OS: name, brand, ingredients in grams per size, oven, steps («Kuidas teha»), one photo.
 * A Juhataja (franchisee) reads them and confirms (auth/os-brand-v19250.php, document 'retseptid').
 * Stored in private_data/recipes-v19250.json, photos in private_data/recipes-v19250/<id>.jpg (re-encoded, max 1400 px),
 * shown only after login through ?v=rc-img. Nothing is sent to peetripizza.ee, the kitchen tablet is untouched.
 */

require_once __DIR__.'/os-retsept-v203000.php'; // v20.30: allergens, sizes, wall sheet
const PP19251_SIZES=['VÕ','SÕ','VP','SP','Pere Õ','Pere P'];
const PP19251_BRANDS=['koik'=>'Mõlemad','peetri'=>'Peetri Pizza','pappa'=>'Pappa Pizza'];
const PP19251_MAX=300;      // recipes
const PP19251_ROWS=30;      // ingredient rows per recipe
const PP19251_STEPS=20;
const PP19251_TAB_ICON='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h10l3 3v15H6z"/><path d="M9 9h7M9 13h7M9 17h4"/></svg>';

function pp19251_file(): string {return pp1847_dir().'/recipes-v19250.json';}
function pp19251_img_dir(): string {return pp1847_dir().'/recipes-v19250';}
function pp19251_img(string $id): string {return pp19251_img_dir().'/'.$id.'.jpg';}
function pp19251_id_ok(string $id): bool {return (bool)preg_match('/^[a-f0-9]{8}$/',$id);}
function pp19251_clean(string $s,int $max): string {
    $s=trim(preg_replace('/[\x00-\x1F\x7F]+/u',' ',$s)??'');$s=trim(preg_replace('/\s+/u',' ',$s)??'');
    return mb_substr($s,0,$max,'UTF-8');
}

/** @return array<string,array{name:string,brand:string,rows:array,bake:string,steps:string[],photo:string,at:int}> sorted by name */
function pp19251_all(): array {
    $j=pp1847_json(pp19251_file());$out=[];
    foreach((array)($j['list']??[]) as $id=>$r){
        $id=(string)$id;if(!is_array($r)||!pp19251_id_ok($id))continue;
        $rows=[];foreach(array_slice((array)($r['rows']??[]),0,PP19251_ROWS) as $x){if(!is_array($x))continue;
            $g=[];foreach(array_keys(PP19251_SIZES) as $i)$g[$i]=(string)($x['g'][$i]??'');
            $rows[]=['i'=>(string)($x['i']??''),'g'=>$g];}
        $b=(string)($r['brand']??'koik');
        $out[$id]=['name'=>(string)($r['name']??''),'brand'=>isset(PP19251_BRANDS[$b])?$b:'koik','rows'=>$rows,'bake'=>(string)($r['bake']??''),
            'steps'=>array_values(array_map('strval',array_slice((array)($r['steps']??[]),0,PP19251_STEPS))),'photo'=>(string)($r['photo']??''),'at'=>(int)($r['at']??0)]+(!empty($r['demo'])?['demo'=>1]:[])+(trim((string)($r['desc']??''))!==''?['desc'=>(string)$r['desc']]:[])+(preg_match('/^[a-z0-9-]{3,60}$/D',(string)($r['site']??''))?['site'=>(string)$r['site']]:[])+pp203000_al_fields($r); // v20.5: 'site' = photo from the website (assets/menuu-v20500); // v19.29: demo flag (Näidis); v19.45: «Kirjeldus» only when set (Juhataja confirmations stay)
    }
    uasort($out,static fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    return $out;
}
function pp19251_save_all(array $list): bool {
    $f=pp19251_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,(string)json_encode(['list'=>$list],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);if(@rename($tmp,$f))return true;@unlink($tmp);return false;
}
/** What a Juhataja confirms: everything they read (photo by its hash, not the time of the last save). */
function pp19251_fingerprint(): string {
    $x=[];foreach(pp19251_all() as $id=>$r){
        if(!empty($r['site'])){if(!pp20500_filled($r))continue;unset($r['site'],$r['photo']);} // v20.5: a website photo or a pizza without grams is nothing to confirm
        unset($r['at']);$x[$id]=$r;}
    return (string)json_encode($x,JSON_UNESCAPED_UNICODE);
}
/** Recipes a pizzeria of this brand uses ('' = all recipes, for the owner and an all-pizzerias Juhataja). */
function pp19251_for_brands(array $all,array $brands): array {
    if(!$brands)return $all;
    return array_filter($all,static fn($r)=>$r['brand']==='koik'||in_array($r['brand'],$brands,true));
}

/** New recipe with only a name. Returns its id, or '' . */
function pp19251_add(string $name): string {return (string)pp214700_locked(pp19251_file(),static fn()=>pp214700_aside(pp19251_file())?pp19251_add0($name):'','');} // v21.0.48
function pp19251_add0(string $name): string {
    $name=pp19251_clean($name,60);if($name==='')return '';
    $list=pp19251_all();if(count($list)>=PP19251_MAX)return '';
    $id=bin2hex(random_bytes(4));
    $list[$id]=['name'=>$name,'brand'=>'koik','rows'=>[],'bake'=>'','steps'=>[],'photo'=>'','at'=>time()];
    return pp19251_save_all($list)?$id:'';
}

/** Save the edit form. $file = $_FILES['photo'] or null. Returns '' on success, or an error code. */
function pp19251_save(string $id,array $p,?array $file): string {return (string)pp214700_locked(pp19251_file(),static fn()=>pp19251_save0($id,$p,$file),'rcbad');} // v21.0.48
function pp19251_save0(string $id,array $p,?array $file): string {
    $list=pp19251_all();if(!pp19251_id_ok($id)||!isset($list[$id]))return 'rcnone';
    $r=$list[$id];
    $name=pp19251_clean((string)($p['name']??''),60);if($name!=='')$r['name']=$name;
    $b=(string)($p['brand']??'koik');$r['brand']=isset(PP19251_BRANDS[$b])?$b:'koik';
    $dsc=pp19251_clean((string)($p['desc']??''),120);if($dsc!=='')$r['desc']=$dsc;else unset($r['desc']); // v19.45: menu line
    $rows=[];$ing=(array)($p['ing']??[]);$gr=(array)($p['g']??[]);
    foreach(array_slice($ing,0,PP19251_ROWS,true) as $k=>$i){
        $i=pp19251_clean((string)$i,50);$g=[];$any=false;
        foreach(array_keys(PP19251_SIZES) as $s){$v=pp19251_clean((string)($gr[$k][$s]??''),12);$g[$s]=$v;if($v!=='')$any=true;}
        if($i==='')continue;$rows[]=['i'=>$i,'g'=>$g];
    }
    $r['rows']=$rows;$r=pp203000_al_save($r,$list[$id],$p);pp203000_dia_save($p); // v20.30 (15)(14)
    $r['bake']=pp19251_clean((string)($p['bake']??''),80);
    $st=[];foreach(preg_split('/\R/u',(string)($p['steps']??''))?:[] as $line){$line=pp19251_clean(preg_replace('/^\s*\d+[.)]\s*/u','',$line)??'',300);if($line!=='')$st[]=$line;}
    $r['steps']=array_slice($st,0,PP19251_STEPS);
    $err='';$del=false;
    if(!empty($p['photo_del'])){$del=true;$r['photo']='';unset($r['site']);}
    if($file&&(int)($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
        $h=pp19251_photo($id,$file);
        if($h==='')$err='rcphoto';else{$r['photo']=$h;unset($r['site']);}
    }elseif(function_exists('pp204500_f_ok')&&pp204500_f_ok($p['foto43']??'')){ // v20.45 (126): from the owner's folder
        $h=pp19251_photo_put($id,pp204500_f_path((string)$p['foto43']));
        if($h==='')$err='rcphoto';else{$r['photo']=$h;unset($r['site']);}
    }
    unset($r['demo']); // v19.29: an edited example becomes a real recipe
    $r['at']=time();$list[$id]=$r;
    if(!pp19251_save_all($list))return 'rcbad';
    if($del&&$r['photo']==='')@unlink(pp19251_img($id)); // v21.0.54: the picture goes only when the recipe is saved without it
    return $err;
}

/** Re-encode an uploaded picture to JPEG (max 1400 px). Returns the short hash of the stored file, or ''. */
function pp19251_photo(string $id,array $file): string {
    if((int)($file['error']??1)!==UPLOAD_ERR_OK)return '';
    $tmp=(string)($file['tmp_name']??'');
    if($tmp===''||!is_uploaded_file($tmp))return '';
    return pp19251_photo_put($id,$tmp);
}
function pp19251_photo_put(string $id,string $tmp): string {
    $size=(int)@filesize($tmp);if($size<=0||$size>12*1024*1024)return '';
    if(!function_exists('imagecreatefromstring'))return '';
    $info=@getimagesize($tmp);if(!$info||!in_array((int)$info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))return '';
    if((int)$info[0]*(int)$info[1]>40000000)return '';
    $src=@imagecreatefromstring((string)file_get_contents($tmp));if(!$src)return '';
    $w=imagesx($src);$h=imagesy($src);$k=min(1,1400/max($w,$h));$nw=max(1,(int)round($w*$k));$nh=max(1,(int)round($h*$k));
    $dst=imagecreatetruecolor($nw,$nh);imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
    imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$w,$h);
    $d=pp19251_img_dir();if(!is_dir($d)&&!@mkdir($d,0700,true))return '';
    $out=pp19251_img($id);$new=$out.'.'.bin2hex(random_bytes(4)).'.tmp';$ok=imagejpeg($dst,$new,82);
    imagedestroy($src);imagedestroy($dst);
    if(!$ok||!@rename($new,$out)){@unlink($new);return '';}
    @chmod($out,0600);
    return substr((string)hash_file('sha256',$out),0,10);
}

function pp19251_delete(string $id): bool {return pp214700_locked(pp19251_file(),static fn()=>pp19251_delete0($id));} // v21.0.48
function pp19251_delete0(string $id): bool {
    $list=pp19251_all();if(!pp19251_id_ok($id)||!isset($list[$id]))return false;
    unset($list[$id]);if(!pp19251_save_all($list))return false;
    @unlink(pp19251_img($id));return true;
}

/** Send the photo (logged-in OS only, checked by the caller). */
function pp19251_send_img(string $id,bool $small=false): void {
    $f=pp19251_img($id);
    if(!pp19251_id_ok($id)||!is_file($f)){http_response_code(404);exit;}
    header('Content-Type: image/jpeg');header('Cache-Control: private, max-age=86400');header('X-Content-Type-Options: nosniff');
    // v20.41 (104): 200 px for the list. Nothing is stored; without GD or with a strange file the whole photo goes as before.
    if($small&&function_exists('imagecreatefromjpeg')&&($z=@getimagesize($f))&&$z[2]===IMAGETYPE_JPEG&&$z[0]>240&&$z[0]*$z[1]<=9000000&&($im=@imagecreatefromjpeg($f))&&($t=imagescale($im,200))){imagejpeg($t,null,78);exit;}
    header('Content-Length: '.(string)filesize($f));
    while(ob_get_level()>0)ob_end_clean();readfile($f);exit;
}

/** Sizes that have at least one gram value in this recipe (indexes). */
function pp19251_used_sizes(array $r): array {
    $u=[];foreach($r['rows'] as $x)foreach($x['g'] as $i=>$v)if($v!=='')$u[$i]=true;
    ksort($u);return array_keys($u);
}

function pp19251_brand_tag(string $b): string {
    if($b==='koik')return '';
    return '<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.PP19251_BRANDS[$b].'" title="'.PP19251_BRANDS[$b].'" width="20" height="20">';
}

/** «Retseptid» list. $suggest = pizza names sold lately (owner only, for «Lisa retsept»). $names = every recipe name; $nav = brand switch (v20.5). */
function pp19251_list(array $list,bool $boss,string $csrf,array $suggest,?array $names=null,string $nav='',string $file=''): string {
    $full=array_filter($list,'pp20500_filled'); // v20.5: only written recipes are printed
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    // v21.0.69: print and the printed menu stand under the recipes
    $o='<section class="rc251" aria-label="Retseptid"><h2 class="sr">Retseptid</h2>';
    $out='<p class="pr69">'.($full?'<button type="button" class="bb99-print" data-bb99-print><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Prindi kõik</button>':'').'<a class="ln61" href="?v=trykised&amp;osa=menuu#valik64">Menüü trükkimiseks: Trükised<i class="ar52" aria-hidden="true"></i></a></p>';
    $add='';
    if($boss){
        $have=[];foreach($names??array_column($list,'name') as $hn)$have[mb_strtolower((string)$hn,'UTF-8')]=true;
        $sug=array_values(array_filter($suggest,static fn($n)=>!isset($have[mb_strtolower($n,'UTF-8')])));
        $add.='<div class="rc251-add"><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="rc-add">'
            .'<label for="rc251-n">Uus retsept</label><div class="row"><input id="rc251-n" name="name" maxlength="60" required placeholder="Pitsa nimi" list="rc251-sug" autocomplete="off">'
            .'<button type="submit" class="primary">Lisa</button></div>';
        if($sug){$add.='<datalist id="rc251-sug">';foreach(array_slice($sug,0,40) as $n)$add.='<option value="'.$e($n).'">';$add.='</datalist>';}
        $add.='</form>'.$file.'</div>'; // v21.0.74: by name or from a file, one card
    }
    if(!$list){
        $o.=$add.'<div class="rc251-empty"><b>Retsepte veel pole.</b><span>'.($boss?'Kirjuta üles pitsa nimi ja vajuta „Lisa”. Grammid, ahi, sammud ja foto lisad järgmisel lehel.':'Omanik pole siia veel midagi lisanud.').'</span></div>';
        return $o.'</section>';
    }
    $tag93=$nav===''&&count(array_unique(array_column($list,'brand')))>1; // v21.0.93: the same logo on every row says nothing
    // v21.0.96: «Grammid lisamata» on 60 rows = said once, those pizzas after the written ones
    $nog=static fn(array $r):bool=>!empty($r['site'])&&!pp20500_filled($r);$L96=array_filter($list,$nog);$grp96=count($L96)>8;
    if($grp96)$list=array_diff_key($list,$L96)+$L96;$h96='<h3 class="sp89 gm96">Grammid lisamata <span>'.count($L96).'</span></h3>';$open96=false;
    $o.=$nav.($grp96&&count($L96)===count($list)?'':'<ul class="rc251-grid">');
    foreach($list as $id=>$r){
        if($grp96&&!$open96&&isset($L96[$id])){$open96=true;$o.=(count($L96)===count($list)?'':'</ul>').$h96.'<ul class="rc251-grid">';}
        $pic=$r['photo']!==''?'<img src="'.pp204100_small(pp20500_src((string)$id,$r)).'" alt="" loading="lazy">':pp207000_pic((string)$r['name'],pp207800_brands($r)); // v20.78 (4)
        $nIng=count($r['rows']);$nSt=count($r['steps']);
        $meta=!empty($r['site'])&&!pp20500_filled($r)?'Grammid lisamata':pp207800_meta($r);
        $o.='<li><a href="?v=retsept&amp;r='.$e($id).'"><span class="pic">'.$pic.'</span><span class="t">'.($tag93?pp19251_brand_tag($r['brand']):'').'<b>'.$e($r['name']).'</b>'.(!empty($r['demo'])?'<em class="demo290">Näidis</em>':'').'</span><small'.(($nIng||$nSt)&&$meta!=='Grammid lisamata'?'':' class="empty"').'>'.($grp96&&$meta==='Grammid lisamata'?'':$e($meta)).'</small></a></li>';
    }
    $o.='</ul>'.$out.$add; // v20.27 (3): the recipes first
    // print: every recipe on its own page
    $o.='<div class="rc251-printall">';foreach($full as $id=>$r)$o.=pp19251_card((string)$id,$r,false,false) /* v19.72: an id of digits only is an int key */;$o.='</div>';
    return $o.'</section>';
}

/** One recipe. $acts: «Prindi» (+ «Muuda» for the owner); off for the print copies. */
function pp19251_card(string $id,array $r,bool $boss,bool $acts=true): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $sz=pp19251_used_sizes($r);
    $o='<article class="rc251-card">';
    $o.='<header><div class="t">'.pp19251_brand_tag($r['brand']).'<h2>'.$e($r['name']).'</h2>'.(!empty($r['demo'])?'<em class="demo290">Näidis</em>':'').'</div>';
    if($acts)$o.='<span class="rc251-acts"><button type="button" class="rc251-btn" data-bb99-print>Prindi</button><a class="rc251-btn" href="?v=retsept&amp;r='.$e($id).'&amp;sein=1">Seinale A4</a>'.($boss?'<a class="rc251-btn" href="?v=retsept&amp;r='.$e($id).'&amp;muuda=1">Muuda</a>'.(function_exists('pp19360_btn')?pp19360_btn('rc-photo',['r'=>$id]):''):'').'</span>'; // v19.36 Pildista
    $o.='</header>';
    $o.='<div class="body">';
    if($r['photo']!=='')$o.='<figure class="ph"><img src="'.pp20500_src($id,$r).'" alt="'.$e($r['name']).'">'.($boss&&function_exists('pp19360_hint')?pp19360_hint($r):'').'</figure>';
    $o.='<div class="info">';
    if($r['rows']){
        $o.='<table class="ing"><thead><tr><th>Koostis</th>';foreach($sz as $s)$o.='<th>'.$e(PP19251_SIZES[$s]).'</th>';$o.='</tr></thead><tbody>';
        foreach($r['rows'] as $x){$o.='<tr><th>'.$e($x['i']).'</th>';foreach($sz as $s){$v=$x['g'][$s]??'';$o.='<td>'.($v===''?'—':$e($v).(preg_match('/^\d+([.,]\d+)?$/',$v)?'<i class="gu11"> g</i>':'')).'</td>';}$o.='</tr>';}
        $o.='</tbody></table>';
    }
    if($r['bake']!=='')$o.='<p class="bake"><b>Ahi</b> '.$e($r['bake']).'</p>';
    $o.=pp203000_al_html($r); // v20.30 (15)
    $o.='</div></div>';
    if($r['steps']){$o.='<h3>Kuidas teha</h3><ol class="steps">';foreach($r['steps'] as $s)$o.='<li>'.$e($s).'</li>';$o.='</ol>';}
    if(!$r['rows']&&!$r['steps']&&$r['bake']==='')$o.='<p class="rc251-none">Retsept on veel täitmata.</p>'.($boss&&$acts?pp203000_next('?v=retsept&r='.$id.'&muuda=1','Täida retsept'):'');
    elseif($boss&&$acts&&!$sz)$o.=pp203000_next('?v=retsept&r='.$id.'&muuda=1','Lisa grammid'); // v20.30 (4)
    return $o.'</article>';
}

/** Edit form (owner). */
function pp19251_form(string $id,array $r,string $csrf,string $err): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $msg=['rcphoto'=>'Foto ei salvestunud. Kasuta JPG, PNG või WebP pilti.','rcbad'=>'Ei salvestunud. Proovi uuesti.'][$err]??'';
    $o='<form method="post" enctype="multipart/form-data" class="rc251-form"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="rc-save"><input type="hidden" name="r" value="'.$e($id).'">';
    if($msg!=='')$o.='<div class="msg bad" role="alert">'.$e($msg).'</div>';
    $o.='<div class="two"><label>Nimi<input name="name" value="'.$e($r['name']).'" maxlength="60" required></label>'
        .'<label>Bränd<select name="brand">';foreach(PP19251_BRANDS as $k=>$v)$o.='<option value="'.$k.'"'.($r['brand']===$k?' selected':'').'>'.$e($v).'</option>';$o.='</select></label></div>';
    $o.='<label>Kirjeldus menüüs <small>tühi = koostisosad</small><input name="desc" value="'.$e($r['desc']??'').'" maxlength="120" placeholder="nt Kreemine, kana ja pesto"></label>'; // v19.45
    $o.='<fieldset><legend>Koostis grammides</legend><p class="hint">Tühjaks jäetud suurust ei näidata. Rida ilma nimeta kustub.</p><div class="ingt"><div class="hd"><span>Koostisosa</span>';
    foreach(PP19251_SIZES as $s)$o.='<span>'.$e($s).'</span>';$o.='</div>';
    $rows=$r['rows'];$n=min(PP19251_ROWS,max(count($rows)+4,8));
    for($k=0;$k<$n;$k++){$x=$rows[$k]??['i'=>'','g'=>[]];
        $o.='<div class="rw"><input name="ing['.$k.']" value="'.$e($x['i']).'" maxlength="50" placeholder="nt Mozzarella" aria-label="Koostisosa '.($k+1).'">';
        foreach(PP19251_SIZES as $s=>$sn)$o.='<input name="g['.$k.']['.$s.']" value="'.$e($x['g'][$s]??'').'" maxlength="12" inputmode="decimal" aria-label="'.$e($sn).'">';
        $o.='</div>';}
    $o.='</div>'.pp203000_dia_form().'</fieldset>'.pp203000_al_form($r); // v20.30 (14)(15)
    $o.='<label>Ahi<input name="bake" value="'.$e($r['bake']).'" maxlength="80" placeholder="nt 300 °C · 4 min"></label>';
    $o.='<label>Kuidas teha <small>üks samm reale</small><textarea name="steps" rows="8" placeholder="Venita tainas 30 cm&#10;Kaste: 1 kulp, ringiga&#10;Juust ühtlaselt kuni servani">'.$e(implode("\n",$r['steps'])).'</textarea></label>';
    $o.='<fieldset class="ph"><legend>Foto</legend>';
    if($r['photo']!=='')$o.='<img src="'.pp20500_src($id,$r).'" alt=""><label class="chk"><input type="checkbox" name="photo_del" value="1"> Kustuta foto</label>';
    $o.='<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-rc251-photo>'.(function_exists('pp204500_f_recipe')?pp204500_f_recipe():'').'</fieldset>';
    $o.='<div class="rc251-acts"><button type="submit" class="primary">Salvesta</button><a class="rc251-btn" href="?v=retsept&amp;r='.$e($id).'">Tühista</a></div></form>';
    $o.='<form method="post" class="rc251-del"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="rc-del"><input type="hidden" name="r" value="'.$e($id).'">'
        .'<label class="chk"><input type="checkbox" name="sure" value="1" required> Jah, kustuta see retsept</label><button type="submit" class="rc251-btn danger">Kustuta</button></form>';
    return $o;
}
