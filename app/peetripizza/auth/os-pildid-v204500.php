<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.45 — owner 26.12, two pages in Kampaaniad → Reklaam:
 *  121 Profiil: Facebook cover, Google cover, avatar and opening hours of one pizzeria.   122 Wolt ja Bolt: the menu of one pizzeria as pictures of one look.
 * Drawn in the browser (assets/os-pildid-v204500.js). The owner uploads them; OS sends nothing to Facebook, Google, Wolt or Bolt.
 * v20.93 owner 27.12 «А тут как менять содержимое и текст?»: his own words, other pizzas or his own photo on them (pp209300_edit). The changes stay in this browser only.
 * Sizes, read 26.12.2026: Facebook cover 851 × 315, the middle 640 is seen on every phone (twice as large here); Google cover 16:9, post 4:3;
 * Wolt 16:9, at least 1000 × 563, no text, logo or border; Bolt Food at least 1200 px on both sides, white background, file at least 200 KB.
 */
function pp204500_pick(array $c,string $l): array {
    $ids=array_map('intval',$c['ids']);$g=$c['get'];$id=is_string($g['id']??null)&&in_array((int)$g['id'],$ids,true)?(int)$g['id']:(in_array(47,$ids,true)?47:(int)($ids[0]??0));
    $o='';if(count($ids)>1){$o='<form method="get" class="pk43"><input type="hidden" name="v" value="kampaaniad"><input type="hidden" name="osa" value="reklaam"><input type="hidden" name="leht" value="'.$l.'"><label>Pitseeria<select name="id">';
        foreach($ids as $i)$o.='<option value="'.$i.'"'.($i===$id?' selected':'').'>'.pp19950_e(($c['nameOf'])($i)).'</option>';$o.='</select></label><button type="submit">Näita</button></form>';}
    return [$id,$o];
}
/** Opening hours as on the sheet for the door: [[Estonian days, «11–22» or ''], …]. */
function pp204500_hours(int $id): array {
    try{$h=(array)(pp1847_site_rows()['rows'][(string)$id]['hours']??[]);}catch(Throwable){$h=[];}if(!$h)$h=pp19320_hours($id);
    $o=[];foreach(pp203900_week(pp1881m_week_hours($h)) as [$a,$b,$x])$o[]=[pp203900_days($a,$b,'et'),$x==='kinni'?'':(string)$x];return $o;
}
function pp204500_slugify(string $s): string {return trim((string)preg_replace('/[^a-z0-9]+/','-',strtr(mb_strtolower($s,'UTF-8'),['õ'=>'o','ä'=>'a','ö'=>'o','ü'=>'u','š'=>'s','ž'=>'z'])),'-')?:'pilt';}
/** v20.93: words, pizzas and a photo of the covers. $O = the pizzas of the brand, the best sold first. Filled and used by the script. */
function pp209300_edit(array $O,bool $hours,bool $boss): string {
    $e='pp19950_e';$F=array_slice(pp204500_fotod(),0,40,true);
    $o='<div class="ed93" id="ed93" role="group" aria-label="Muuda"><label>Suur tekst<input data-t93="n" maxlength="40" autocomplete="off"></label><label>Väike tekst<input data-t93="a" maxlength="80" autocomplete="off"></label>'
        .($hours?'<label>Lahtiolekuaegade pealkiri<input data-t93="h" maxlength="30" autocomplete="off"></label>':'')
        .'<div class="pc93"><b>Pildid kaantel</b><div class="sl93">';
    for($i=0;$i<3;$i++)$o.='<button type="button" data-sl93="'.$i.'" aria-expanded="false" aria-label="Vaheta '.($i+1).'. pitsa"><img alt="" width="72" height="72"></button>';
    if($F||$boss)$o.='<button type="button" class="fo93" data-sl93="f" aria-expanded="false"><img alt="" width="72" height="72" hidden><span>Oma foto</span></button>';
    $o.='</div></div><div class="ls93" id="pz93" hidden><p class="hint95">Vali pitsa</p><div class="tl37">';
    foreach($O as $p)$o.='<button type="button" data-pz93="'.$e($p[0]).'" data-src="../assets/reklaam-v203700/'.$e($p[2]).'.webp"><img src="'.$e(pp20500_url($p[2])).'" alt="" width="96" height="96" loading="lazy"><span>'.$e($p[0]).'</span></button>';
    $o.='</div></div>';
    if($F||$boss){$o.='<div class="ls93" id="ft93" hidden>'.($boss?'<label class="up43 btn95">Lisa foto<input type="file" id="up93" accept="image/*"></label><p class="hint95" id="us93" role="status"></p>':'').'<div class="tl37"><button type="button" data-ft93=""><i aria-hidden="true">Pitsad</i><span>Ilma fotota</span></button>';
        foreach($F as $x=>$f)$o.='<button type="button" data-ft93="'.$x.'"><img src="'.$e(pp204500_f_url($x,true)).'" alt="" width="96" height="96" loading="lazy"><span>'.$e($f['n']).'</span></button>';$o.='</div></div>';}
    return $o.'<button type="button" class="re93" id="re93" hidden>Taasta algne</button></div>';
}
/** (121) */
function pp204500_profile(array $c): string {
    $e='pp19950_e';[$id,$pick]=pp204500_pick($c,'profiil');if($id<1)return '';$br=pp1848_brand($id);$n=($c['nameOf'])($id);$H=pp204500_hours($id);
    $d=['brand'=>$br,'site'=>PP203700_BR[$br][1],'logo'=>PP203700_BR[$br][2],'qr'=>'','fonts'=>pp203700_fonts(),'t'=>'','varv'=>(string)array_key_first(PP203700_VARV[$br]),'puha'=>'','place'=>pp203700_place($id,$n),'h'=>$H,'fn'=>pp204500_slugify($n),
        'pics'=>array_map(static fn($x)=>['n'=>$x[0],'src'=>'../assets/reklaam-v203700/'.$x[2].'.webp'],array_slice(array_values($O=pp203700_order($c,$br)),0,3)),'id'=>$id,'csrf'=>!empty($c['boss'])?(string)$c['csrf']:''];
    $o='<section class="panel wide k95 pf43" id="pf43" data-c43="'.$e((string)json_encode($d,JSON_UNESCAPED_UNICODE)).'"><header><h2>Pildid Facebooki ja Google’i lehele</h2></header>'.$pick.'<div class="seg37 vs43" role="group" aria-label="Värv">';
    foreach(PP203700_VARV[$br] as $k=>$x)$o.='<button type="button" data-varv43="'.$k.'" aria-pressed="'.($k===$d['varv']?'true':'false').'">'.$x.'</button>';
    $o.='</div><div class="wr93">'.pp209300_edit($O,(bool)$H,!empty($c['boss'])).'<ul class="pl43">';
    foreach(['fb'=>['Facebooki kaanepilt','1702 × 630. Tähtis on keskel, telefon lõikab ääred ära.'],'google'=>['Google’i kaanepilt','1920 × 1080'],'avatar'=>['Profiilipilt','1080 × 1080. Sobib ka ringi sisse.'],'ajad'=>['Lahtiolekuajad, postitus','1080 × 1350'],'ajadg'=>['Lahtiolekuajad, Google','1200 × 900']] as $k=>[$t,$s])
        if($H||!str_starts_with($k,'ajad'))$o.='<li class="'.$k.'43"><canvas data-p43="'.$k.'" width="10" height="10" role="img" aria-label="'.$e($t).'"></canvas><div><b>'.$e($t).'</b><small>'.$s.'</small></div><button type="button" data-sv43="'.$k.'">Salvesta</button></li>';
    return $o.'</ul></div>'.($H?'':'<p class="empty">Selle pitseeria lahtiolekuaegu ei saanud kodulehelt lugeda.</p>').'<div class="act95"><button type="button" class="primary" id="all43">Salvesta kõik</button></div><p class="hint95" id="ms43" role="status"></p><p class="hint95">Ajad tulevad kodulehelt. Kui need muutuvad, tee uus pilt. Sinu muudatused jäävad meelde selles seadmes. OS ei pane ise midagi üles.</p></section>';
}
/** (122) Products of the pizzeria: [name, file name, address of the photo, own photo?] and the ones without a photo. */
function pp204500_wolt_items(int $id,callable $nameOf,int $now): ?array {
    $P=pp203400_place_data($id,$nameOf,$now);if(!$P['d'])return null;$br=$P['br'];$own=[];foreach(array_reverse(pp204500_fotod(),true) as $f=>$x)if(str_starts_with($x['z'],$br.'|'))$own[pp203000_key(explode('|',$x['z'],2)[1])]=$f;
    $cut=[];foreach(pp203700_pizzas($br) as $p)$cut[pp203000_key($p[0])]=$p[2];$L=[];$no=[];$seen=[];
    $add=static function(string $n,string $src,bool $o)use(&$L,&$no,&$seen):void{$k=pp203000_key($n);if(isset($seen[$k]))return;$seen[$k]=true;if($src==='')$no[]=$n;else $L[]=[$n,pp204500_slugify($n),$src,$o?1:0];};
    foreach($P['d']['pizzas'] as $p){if(!empty($p['hh']))continue;$k=pp203000_key((string)$p['n']);$add((string)$p['n'],isset($own[$k])?pp204500_f_url($own[$k]):(isset($cut[$k])?'../assets/reklaam-v203700/'.$cut[$k].'.webp':''),isset($own[$k]));}
    foreach((array)$P['d']['groups'] as $g)foreach((array)$g['items'] as $x)if(!pp203400_alcohol((string)$x['n'],(string)$g['n']))$add((string)$x['n'],pp203000_photo((string)$x['n'],[$br]),false);
    return [$L,$no];
}
function pp204500_wolt(array $c): string {
    $e='pp19950_e';[$id,$pick]=pp204500_pick($c,'wolt');if($id<1)return '';$o='<section class="panel wide k95 wo43"><header><h2>Fotod Wolti ja Bolti</h2></header>'.$pick;
    $w72=pp217200_may($id,'w');$b72=pp217200_may($id,'b'); // v21.0.72
    if(!$w72&&!$b72)return $o.'<p class="empty">Siit ei too Wolt ega Bolt. <a href="?v=toob#t'.$id.'">Muuda: Kes toob</a></p></section>';
    $X=pp204500_wolt_items($id,$c['nameOf'],(int)$c['now']);
    if(!$X||!$X[0])return $o.'<p class="empty">Selle pitseeria menüüd ei saanud kodulehelt lugeda. Proovi 5 minuti pärast uuesti.</p></section>';[$L,$no]=$X;
    $o.='<div id="wo43" data-fn="'.pp204500_slugify(($c['nameOf'])($id)).'"><div class="seg37" role="group" aria-label="Kuhu">'.($w72?'<button type="button" data-w43="wolt" aria-pressed="true">Wolt</button>':'').($b72?'<button type="button" data-w43="bolt" aria-pressed="'.($w72?'false':'true').'">Bolt</button>':'').'</div>'
        .'<div class="act95"><button type="button" class="primary" id="zip43">Salvesta kõik ('.count($L).')</button></div><p class="hint95" id="ms43" role="status"></p><p class="hint95" id="wi43"></p><ul class="wl43">';
    foreach($L as [$n,$f,$src,$own])$o.='<li><button type="button" data-src="'.$e($src).'" data-fn="'.$e($f).'" data-own="'.$own.'" aria-label="Salvesta: '.$e($n).'"><canvas width="16" height="9" aria-hidden="true"></canvas><b>'.$e($n).'</b><small></small></button></li>';
    $o.='</ul></div>';if($no)$o.='<details class="no43"><summary>Foto puudub <small>'.count($no).'</small></summary><p>'.$e(implode(', ',$no)).'</p></details>';
    return $o.'<p class="hint95">Vajuta pildile, et salvestada ainult see. Parema foto paned kausta <a href="?v=kampaaniad&amp;osa=reklaam&amp;leht=fotod">Fotod</a> ja märgid, mis pitsa see on. Alkoholi siin pole. Üles laadid pildid ise.</p></section>';
}
