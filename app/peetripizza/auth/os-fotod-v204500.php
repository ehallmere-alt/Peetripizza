<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.45 (126) — owner 26.12: one folder for the owner's own photos. Loaded once, then used in posts, posters, stands
 * (Kampaaniad → Reklaam), on the screens of the pizzerias (Ekraanid), in recipes and in the pictures for Wolt and Bolt.
 * private_data/os-fotod-v204500.json {'f':{id:{'n':name,'w','h','b','at','z':'peetri|Mafioso'|''}}}, files private_data/fotod-v204500/<id>.jpg, <id>-s.jpg.
 * Every photo is written anew as JPEG: the place and the camera inside the file do not stay. Seen only after login; a pizzeria screen
 * gets a photo only when its own programme uses it. Nothing is published.
 */
const PP204500_FOTO='os-fotod-v204500.json';
const PP204500_FOTO_MAX=200;
function pp204500_f_ok(mixed $id): bool {return is_string($id)&&preg_match('/^[a-f][a-f0-9]{11}$/D',$id)===1;}
function pp204500_f_dir(): string {return pp1847_dir().'/fotod-v204500';}
function pp204500_f_path(string $id,bool $small=false): string {return pp204500_f_dir().'/'.$id.($small?'-s':'').'.jpg';}
/** id => photo, the newest first. */
function pp204500_fotod(): array {
    $o=[];foreach((array)(pp1881m_read(PP204500_FOTO)['f']??[]) as $id=>$f)if(pp204500_f_ok((string)$id)&&is_array($f))$o[(string)$id]=['n'=>(string)($f['n']??''),'w'=>(int)($f['w']??0),'h'=>(int)($f['h']??0),'b'=>(int)($f['b']??0),'at'=>(int)($f['at']??0),'z'=>(string)($f['z']??'')];
    uasort($o,static fn($a,$b)=>$b['at']<=>$a['at']);return $o;
}
function pp204500_f_url(string $id,bool $small=false): string {return '?v=ft-img&f='.$id.($small?'&s=1':'');}
/** «peetri|Mafioso» of a real pizza, or ''. */
function pp204500_f_pizza(mixed $z): string {
    if(!is_string($z)||!str_contains($z,'|'))return '';[$b,$n]=explode('|',$z,2);return in_array($b,['peetri','pappa'],true)&&isset(pp203700_pizzas($b)[$n])?$b.'|'.$n:'';
}
/** One uploaded photo (the browser has made it at most 3000 px). ['done'=>id] or ['err'=>text]. */
function pp204500_f_upload(array $p,array $file): array {
    $bad=static fn(string $t):array=>['err'=>$t];$tmp=(string)($file['tmp_name']??'');
    if((int)($file['error']??1)!==UPLOAD_ERR_OK||$tmp===''||!is_uploaded_file($tmp))return $bad('Foto ei jõudnud kohale. Proovi uuesti.');
    $i=@getimagesize($tmp);if(!$i||!in_array((int)$i[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||!function_exists('imagecreatefromstring'))return $bad('Sobib JPG, PNG või WebP.');
    if($i[0]*$i[1]>16000000)return $bad('Foto on liiga suur.');
    if(count(pp204500_fotod())>=PP204500_FOTO_MAX)return $bad('Kaust on täis. Kustuta vanu fotosid.');
    $s=@imagecreatefromstring((string)file_get_contents($tmp));if(!$s)return $bad('Fotot ei saanud lugeda.');
    $d=pp204500_f_dir();if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))return $bad('Ei salvestunud. Proovi uuesti.');
    $id=chr(random_int(97,102)).substr(bin2hex(random_bytes(6)),1);$w=imagesx($s);$h=imagesy($s);$ok=true;
    foreach([[$id,3000,86],[$id.'-s',480,80]] as [$n,$max,$q]){$k=min(1,$max/max($w,$h));$a=max(1,(int)round($w*$k));$b=max(1,(int)round($h*$k));
        $t=imagecreatetruecolor($a,$b);imagefill($t,0,0,imagecolorallocate($t,255,255,255));imagecopyresampled($t,$s,0,0,0,0,$a,$b,$w,$h);
        $f=$d.'/'.$n.'.jpg';$ok=$ok&&imagejpeg($t,$f,$q);@chmod($f,0600);if($n===$id)[$W,$H]=[$a,$b];$t=null;}
    $s=null;$name=pp1881m_text((string)preg_replace('/\.[a-z0-9]{2,5}$/i','',(string)($p['n']??'')),40)?:'Foto';
    $ok=$ok&&pp19950_update(PP204500_FOTO,static function(array $j)use($id,$name,$W,$H):?array{if(count((array)($j['f']??[]))>=PP204500_FOTO_MAX)return null;$j['f'][$id]=['n'=>$name,'w'=>$W,'h'=>$H,'b'=>(int)@filesize(pp204500_f_path($id)),'at'=>time(),'z'=>''];return $j;});
    if(!$ok){@unlink(pp204500_f_path($id));@unlink(pp204500_f_path($id,true));return $bad('Ei salvestunud. Proovi uuesti.');}
    return ['done'=>$id];
}
/** Name, pizza, delete. Returns the query of the next page. */
function pp204500_f_post(array $p): string {
    $id=$p['f']??'';$b='v=kampaaniad&osa=reklaam&leht=fotod&ok43=';if(!pp204500_f_ok($id)||!isset(pp204500_fotod()[$id]))return $b.'viga';
    if(($p['what']??'')==='del'){if(empty($p['sure']))return $b.'viga';
        if(!pp19950_update(PP204500_FOTO,static function(array $j)use($id):array{unset($j['f'][$id]);return $j;}))return $b.'viga';@unlink(pp204500_f_path($id));@unlink(pp204500_f_path($id,true));return $b.'del';}
    $n=pp1881m_text((string)($p['n']??''),40);$z=pp204500_f_pizza($p['z']??'');
    return $b.(pp19950_update(PP204500_FOTO,static function(array $j)use($id,$n,$z):?array{if(!isset($j['f'][$id]))return null;if($n!=='')$j['f'][$id]['n']=$n;$j['f'][$id]['z']=$z;return $j;})?'1':'viga').'#f'.$id;
}
function pp204500_f_send(mixed $id,bool $small,bool $public=false): never {
    if(!pp204500_f_ok($id)||!is_file($f=pp204500_f_path($id,$small))){http_response_code(404);exit;}
    header_remove('Pragma');header_remove('Expires');header('Content-Type: image/jpeg');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=31536000, immutable');header('Content-Length: '.(int)filesize($f));
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();while(ob_get_level()>0)ob_end_clean();readfile($f);exit;
}
/** <option>s: id => name. */
function pp204500_f_options(string $on=''): string {
    $o='';foreach(pp204500_fotod() as $id=>$f)$o.='<option value="'.$id.'"'.($id===$on?' selected':'').'>'.pp19950_e($f['n']).'</option>';return $o;
}
/** In the recipe form: take a photo from the folder. '' while the folder is empty. */
function pp204500_f_recipe(): string {$x=pp204500_f_options();return $x===''?'':'<label>Võta oma fotode kaustast<select name="foto43"><option value="">Ei võta</option>'.$x.'</select></label>';}

/** Reklaam → Fotod. */
function pp204500_f_page(array $c): string {
    $e='pp19950_e';$boss=(bool)$c['boss'];$F=pp204500_fotod();$ok=is_string($c['get']['ok43']??null)?$c['get']['ok43']:'';
    $m=['1'=>'Salvestatud.','uus'=>'Foto on kaustas.','del'=>'Foto on kustutatud.','viga'=>'Ei salvestunud. Proovi uuesti.'][$ok]??'';
    $hid='<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="ft-save">';
    $o=($m!==''?'<p class="msg86'.($ok==='viga'?'':' ok').'" role="status">'.$m.'</p>':'').'<section class="panel wide k95 ft43"><header><h2>Minu fotod</h2></header><p class="hint95">'.($boss?'Laadi foto üles üks kord. Siis saad selle võtta postitusse, plakatile, stendile, ekraanile, retsepti ning Wolti ja Bolti piltidele.':'Omaniku fotod, mida saad võtta oma postitusse, plakatile ja stendile.').'</p>';
    if($boss)$o.='<div class="act95"><label class="up43 btn95">Lisa fotod<input type="file" id="up43" accept="image/*" multiple data-csrf="'.$e($c['csrf']).'"></label></div><p class="hint95" id="us43" role="status"></p>';
    if(!$F)return $o.'<p class="empty">Kaust on tühi.'.($boss?' Hea foto on tehtud päevavalges ja pitsa on üleni pildil.':'').'</p></section>';
    $B=array_keys(pp19950_brands($c['ids']));$o.='<ul class="fl43">';
    foreach($F as $id=>$f){[$zb,$zn]=array_pad(explode('|',$f['z'],2),2,'');
        $o.='<li id="f'.$id.'"><img src="'.$e(pp204500_f_url($id,true)).'" alt="'.$e($f['n']).'" loading="lazy"><div><b>'.$e($f['n']).'</b><small>'.($zn!==''?$e($zn).' · ':'').$f['w'].' × '.$f['h'].(min($f['w'],$f['h'])<1000?' · väike foto':'').'</small></div><div class="act95"><a class="btn95" href="?v=kampaaniad&amp;osa=reklaam&amp;foto='.$id.($zn!==''?'&amp;br='.$zb.'&amp;p='.$e(rawurlencode($zn)):'').'">Tee reklaam</a></div>';
        if($boss){$o.='<details><summary>Muuda</summary><form method="post">'.$hid.'<input type="hidden" name="f" value="'.$id.'"><label>Nimi<input name="n" maxlength="40" required value="'.$e($f['n']).'"></label><label>Mis pitsa see on<select name="z"><option value="">Pole pitsa</option>';
            foreach($B as $b){$N=array_keys(pp203700_pizzas($b));sort($N);$o.='<optgroup label="'.PP203700_BR[$b][0].'">';foreach($N as $n)$o.='<option value="'.$e($b.'|'.$n).'"'.($f['z']===$b.'|'.$n?' selected':'').'>'.$e($n).'</option>';$o.='</optgroup>';}
            $o.='</select></label><button type="submit">Salvesta</button></form><form method="post">'.$hid.'<input type="hidden" name="what" value="del"><input type="hidden" name="f" value="'.$id.'"><label class="chk95"><input type="checkbox" name="sure" value="1" required> Kustuta see foto</label><button type="submit" class="danger">Kustuta</button></form></details>';}
        $o.='</li>';}
    return $o.'</ul><p class="hint95">Kui märgid, mis pitsa fotol on, läheb see foto ise Wolti ja Bolti piltidele.</p></section>';
}
