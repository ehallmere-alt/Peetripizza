<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.47 (148) — Frantsiis → «Standardite raamat» (owner 26.12): one PDF for a partner, put together from what OS already has:
 * logo, colours and rules (Bränd), the work with orders (Köögi juhend), lessons (Koolitus, no examples) and recipes (Retseptid).
 * How a pizzeria and the uniform look OS did not know: the owner writes that here, with a photo. An empty part is left out of the book.
 * Grams are never invented: a pizza without them says so. Allergens only when a person has confirmed them.
 * The owner writes, a Juhataja reads the book of own brands. Data: private_data/os-raamat-v204400.json + two photos.
 */
const PPFR_BOOK='os-raamat-v204400.json';
/** key => [title, hint, may have a photo] */
const PPFR_BOOK_PARTS=['valimus'=>['Pitseeria välimus','Nt: silt, lett, menüü sein, valgus, puhtus',true],'vorm'=>['Töörõivad','Nt: särk, põll, müts, jalanõud, nimesilt',true],'reeglid'=>['Reeglid','Üks reegel reale',false]];
const PPFR_BOOK_OK=['1'=>'Salvestatud.','foto'=>'Tekst on salvestatud. Foto ei sobinud: kasuta JPG, PNG või WebP pilti.','0'=>'Ei saanud salvestada. Proovi uuesti.'];
function ppfr_book_photo(string $k): string {return pp19280_path('raamat',$k,'photo');}
function ppfr_book_get(): array {$j=pp1881m_read(PPFR_BOOK);$o=[];foreach(PPFR_BOOK_PARTS as $k=>$_)$o[$k]=['t'=>is_string($j[$k]['t']??null)?$j[$k]['t']:'','h'=>is_string($j[$k]['h']??null)&&is_file(ppfr_book_photo($k))?$j[$k]['h']:''];return $o;}
function ppfr_book_post(array $p,array $files): string {
    $n=ppfr_book_get();$bad=false;$gone=[];
    foreach(PPFR_BOOK_PARTS as $k=>[$_,$__,$ph]){$n[$k]['t']=pp19280_clean(is_string($p[$k]??null)?$p[$k]:'',4000,true);if(!$ph)continue;
        if(!empty($p[$k.'_del'])){$gone[$k]=1;$n[$k]['h']='';}
        $f=$files[$k.'_foto']??null;if(is_array($f)&&is_int($f['error']??null)&&$f['error']!==UPLOAD_ERR_NO_FILE){$h=pp19280_store('raamat',$k,'photo',$f);if($h===''||$h==='big')$bad=true;else{$n[$k]['h']=$h;unset($gone[$k]);}}}
    $ok=pp19950_update(PPFR_BOOK,static fn(array $j):array=>$n);if($ok)foreach($gone as $k=>$_)@unlink(ppfr_book_photo($k)); // v21.0.54: the file goes only when the book is saved
    return 'v=raamat&muuda=1&ok43='.(!$ok?'0':($bad?'foto':'1'));
}
/** The photo of a part, for a logged-in owner or Juhataja (the caller has checked it). */
function ppfr_book_send(string $k): void {
    $f=isset(PPFR_BOOK_PARTS[$k])?ppfr_book_photo($k):'';if($f===''||!is_file($f)){http_response_code(404);exit;}
    header('Content-Type: image/jpeg');header('Cache-Control: private, max-age=3600');header('X-Content-Type-Options: nosniff');header('Content-Length: '.(string)filesize($f));while(ob_get_level()>0)ob_end_clean();readfile($f);exit;
}
/** Recipes of the brand, no examples: [filled with grams, without] */
function ppfr_book_recipes(string $b): array {
    $A=[];$B=[];foreach(pp20500_sort(pp19251_for_brands(pp19251_all(),[$b]),$b) as $id=>$r){if(!empty($r['demo']))continue;if(pp19251_used_sizes($r))$A[(string)$id]=$r;else $B[(string)$id]=$r;}
    return [$A,$B];
}
/** What the owner still has to give: [text, link] */
function ppfr_book_missing(string $b): array {
    $M=[];[$A,$B]=ppfr_book_recipes($b);$T=ppfr_book_get();
    if($B)$M[]=['Grammid puudu: '.count($B).' / '.(count($A)+count($B)).' pitsal','?v=grammid&b='.$b];
    foreach(PPFR_BOOK_PARTS as $k=>[$t])if($T[$k]['t']===''&&$T[$k]['h']==='')$M[]=[$t,'?v=raamat&muuda=1#r43-'.$k];
    if(!array_filter(pp19280_all('koolitus'),static fn($l)=>empty($l['demo'])))$M[]=['Oma õppetunnid','?v=fr&s=koolitus'];
    return $M;
}
function ppfr_book_text(string $s): string {
    $o='';foreach(preg_split('/\n{2,}/',$s)?:[] as $p)if(trim($p)!=='')$o.='<p>'.nl2br(pp19950_e(trim($p)),false).'</p>';return $o;
}

/** $c: boss, csrf, brands (of this login), get */
function ppfr_book_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$boss=(bool)$c['boss'];$T=ppfr_book_get();$m=is_string($g['ok43']??null)?$g['ok43']:'';
    $note=isset(PPFR_BOOK_OK[$m])?'<p class="msg86'.($m==='1'?' ok':'').' noprint" role="status">'.$e(PPFR_BOOK_OK[$m]).'</p>':'';
    if($boss&&!empty($g['muuda'])){
        $o='<p class="rc251-back fr280-crumb">'.pp19980_back('?v=raamat','Standardite raamat').'</p>'.$note.'<section class="panel wide k95 rf43"><header><h2>Raamatu tekstid</h2></header><p>Tühja osa raamatus ei ole. Ülejäänu tuleb ise: bränd, töö tellimustega, õppetunnid ja retseptid.</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="rm43">';
        foreach(PPFR_BOOK_PARTS as $k=>[$t,$h,$ph]){$o.='<fieldset id="r43-'.$k.'"><legend>'.$t.'</legend><label>Tekst<textarea name="'.$k.'" rows="6" maxlength="4000" placeholder="'.$e($h).'">'.$e($T[$k]['t']).'</textarea></label>';
            if($ph)$o.=($T[$k]['h']!==''?'<img src="?v=raamat&amp;foto='.$k.'&amp;h='.$e($T[$k]['h']).'" alt=""><label class="chk95"><input type="checkbox" name="'.$k.'_del" value="1"> Eemalda foto</label>':'').'<label>Foto<input type="file" name="'.$k.'_foto" accept="image/jpeg,image/png,image/webp"></label>';
            $o.='</fieldset>';}
        return $o.'<div class="act95"><button type="submit" class="primary">Salvesta</button></div></form></section>';
    }
    $B=$c['brands'];$b=($g['b']??'')==='pappa'?'pappa':'peetri';if(!in_array($b,$B,true))$b=$B[0]??'peetri';$name=pp204100_brand_name($b);
    $o='<p class="rc251-back fr280-crumb noprint">'.pp19980_back('?v=frantsiis','Frantsiis').'</p><section class="panel wide k95 noprint rb43"><header><h2>Standardite raamat</h2></header>';
    if(count($B)>1){$o.='<nav class="seg43" aria-label="Bränd">';foreach($B as $x)$o.='<a href="?v=raamat&amp;b='.$x.'"'.($x===$b?' aria-current="true"':'').'>'.pp204100_brand_name($x).'</a>';$o.='</nav>';}
    $M=$boss?ppfr_book_missing($b):[];
    if($M){$o.='<h3>Raamatus on veel puudu</h3><ul class="ms43">';foreach($M as [$t,$l])$o.='<li><a href="'.$e($l).'">'.pp209100_book($l).'<span>'.$e($t).'</span><i class="ar52" aria-hidden="true"></i></a></li>';$o.='</ul>';}
    $o.='<div class="act95"><button type="button" class="primary" data-bb99-print>Salvesta PDF</button>'.($boss?'<a class="btn95" href="?v=raamat&amp;muuda=1">Muuda tekste</a>':'').'</div></section>';

    $S=[]; // [title, html]
    $h='<ul class="lo43">';foreach(array_slice(PP203900_BK_LOGO[$b],0,3) as [$f,$n])$h.='<li><img src="../assets/'.$e($f).'" alt="'.$e($name.', '.$n).'"><span>'.$e($n).'</span></li>';
    $h.='</ul><ul class="co43">';foreach(PP203900_BK_COLOR[$b] as [$n,$x])$h.='<li><svg viewBox="0 0 10 10" preserveAspectRatio="none" aria-hidden="true"><rect width="10" height="10" fill="'.$x.'"/></svg><b>'.$n.'</b><code>'.$x.'</code></li>';
    $S[]=['Bränd',$h.'</ul><ul class="li43"><li>Logo ümber jäta alati vaba ruumi.</li><li>Ära venita, ära keera ega värvi logo ümber.</li><li>Peetri ja Pappa värve ei segata.</li><li>Pealkirjad ja hinnad on kirjas Montserrat.</li></ul>'];
    foreach(['valimus','vorm'] as $k)if($T[$k]['t'].$T[$k]['h']!=='')$S[]=[PPFR_BOOK_PARTS[$k][0],($T[$k]['h']!==''?'<img class="fo43" src="?v=raamat&amp;foto='.$k.'&amp;h='.$e($T[$k]['h']).'" alt="">':'').ppfr_book_text($T[$k]['t'])];
    if($T['reeglid']['t']!==''){$h='<ol class="li43">';foreach(explode("\n",$T['reeglid']['t']) as $l)if(trim($l)!=='')$h.='<li>'.$e(trim($l)).'</li>';$S[]=['Reeglid',$h.'</ol>'];}
    $J=(require dirname(__DIR__).'/juhend-text-v1846.php')['et'];$sw=$b==='pappa'?(require dirname(__DIR__).'/juhend-pappa-v1862.php')['et']['swap']:[];$t=static fn(string $x):string=>strtr($x,$sw); // fixed texts of the kitchen sheet
    $h='<ol class="li43"><li>'.$t($J['n1']).'</li><li>'.$t($J['n2']).'</li><li>'.$t($J['n3']).'</li></ol><dl class="sp43">';foreach($J['special'] as [$a,$x])$h.='<div><dt>'.$t($a).'</dt><dd>'.$t($x).'</dd></div>';
    $S[]=['Töö tellimustega',$h.'</dl>'];
    $h='';foreach(pp19280_all('koolitus') as $id=>$l)if(empty($l['demo']))$h.='<section class="ls43"><h4>'.$e($l['title']).'</h4>'.($l['photo']!==''?'<img class="fo43" src="?v=fr-file&amp;s=koolitus&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($l['photo']).'" alt="">':'').ppfr_book_text($l['text']).'</section>';
    if($h!=='')$S[]=['Koolitus',$h];
    [$F,$N]=ppfr_book_recipes($b);$h='';
    foreach($F+$N as $id=>$r){$sz=pp19251_used_sizes($r);$src=$r['photo']!==''?pp204100_small(pp20500_src((string)$id,$r)):'';
        $nv97=($nv97??'').'<li><a href="#r97-'.$e((string)$id).'">'.$e($r['name']).'</a></li>';$h.='<article class="rc43" id="r97-'.$e((string)$id).'"><header>'.($src!==''?'<img src="'.$src.'" alt="" loading="eager">':'').'<h4>'.$e($r['name']).'</h4></header>';
        if($sz){$h.='<table><thead><tr><th>Koostis, g</th>';foreach($sz as $s)$h.='<th>'.$e(PP19251_SIZES[$s]).'</th>';$h.='</tr></thead><tbody>';
            foreach($r['rows'] as $x){$h.='<tr><th>'.$e($x['i']).'</th>';foreach($sz as $s){$v=$x['g'][$s]??'';$h.='<td>'.($v===''?'–':$e($v)).'</td>';}$h.='</tr>';}$h.='</tbody></table>';}
        else $h.='<p>'.$e(implode(', ',array_column($r['rows'],'i'))).'</p><p class="no43">Grammid lisanduvad.</p>';
        if($r['bake']!=='')$h.='<p><b>Ahi:</b> '.$e($r['bake']).'</p>';
        if($r['steps']){$h.='<ol>';foreach($r['steps'] as $x)$h.='<li>'.$e($x).'</li>';$h.='</ol>';}
        $h.=pp203000_al_html($r).'</article>';}
    if($h!=='')$S[]=['Retseptid',(count($F+$N)>5?'<ul class="nv97 noprint" aria-label="Pitsad">'.$nv97.'</ul>':'').'<div class="rs43b">'.$h.'</div>'];

    $o.='<article class="bk43 '.$b.'43"><header class="cv43"><img src="../assets/reel-v1883/'.($b==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png').'" alt="'.$name.'"><h2>Standardite raamat</h2><p>'.$name.'</p><small>'.(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('j.m.Y').'</small></header><nav class="toc43" aria-label="Sisukord"><h3>Sisukord</h3><ol>';
    foreach($S as $i=>[$x])$o.='<li><a href="#o43-'.$i.'">'.$x.'</a></li>';$o.='</ol></nav>';
    foreach($S as $i=>[$x,$h])$o.='<section class="ch43'.(in_array($x,['Bränd','Koolitus','Retseptid'],true)?' np43':'').'" id="o43-'.$i.'"><h3>'.$x.'</h3>'.$h.'</section>';
    return $o.'</article>';
}
