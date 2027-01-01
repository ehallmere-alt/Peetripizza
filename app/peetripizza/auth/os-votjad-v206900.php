<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.69 (291–293, owner 26.12) — three tools inside Frantsiis → partners, ?v=votjad (auth/os-votjad-v205900.php):
 *  kysimus: one question to all partners, answered «jah» or «ei» by a personal link (vastus.php); who answered and who did not yet;
 *  kirjad:  six ready letters. The texts in the code are DRAFTS: a letter can be filled in and copied only after the owner has confirmed its text;
 *  pakk:    everything for a new pizzeria in one ZIP (book, logos, wall sheets, recipes), put together in the owner's browser.
 * OS sends nothing by itself: the owner copies the text or opens it in the mail program. Owner only, except vastus.php.
 * Data: os-kysimus-v206900.json (question, key of the links, answers), os-kirjad-v206900.json (confirmed texts).
 */
const PPFA_ASK='os-kysimus-v206900.json';
const PPFA_ASK_MAX=50;
const PPFA_MAIL='os-kirjad-v206900.json';
const PPFA_OSA=['kysimus'=>'Küsimus partneritele','kirjad'=>'Kirjad','pakk'=>'Uue pitseeria pakk'];
const PPFA_OK=['kysitud'=>'Küsimus on valmis. Saada igaühele tema link.','tyhi'=>'Kirjuta küsimus.','kinni'=>'Küsimus on suletud.','lahti'=>'Küsimus on jälle avatud.','del'=>'Küsimus kustutatud.','kinnitatud'=>'Tekst on kinnitatud. Kirja saab nüüd kasutada.','mustand'=>'Mustand salvestatud. Kirja saab kasutada, kui kinnitad teksti.',
    'koht'=>'Tekstis on tundmatu koht loogelistes sulgudes. Kasuta ainult neid, mis on lehel kirjas.','kiri'=>'Kirjuta pealkiri ja tekst.','fail'=>'Ei saanud salvestada. Proovi uuesti.'];
const PPFA_BAD=['tyhi','koht','kiri','fail'];
/** Every letter knows {nimi}, {ettevote}, {pitseeriad}; key => [name, subject, text, own places: key => [label, type]] */
const PPFA_ALL=['nimi'=>'kontaktisik või ettevõte','ettevote'=>'ettevõte','pitseeriad'=>'tema pitseeriad'];
const PPFA_LET=[
 'tere'=>['Tervitus','Tere tulemast Robinsoni Restoranidesse',"Tere, {nimi}!\n\nMeil on hea meel, et alustame koos. Sinu pitseeria: {pitseeriad}.\n\nSaadan kirjaga kaasa paki: standardite raamat, logod, seinalehed ja retseptid. Loe raamat enne avamist läbi ja küsi julgelt, kui midagi jääb arusaamatuks.\n\nTervitades\nRobinsoni Restoranid",[]],
 'arve'=>['Arve','Arve {arve}, {kuu}',"Tere, {nimi}!\n\nSaadan arve {arve} ({kuu}). Summa on {summa}, maksetähtaeg {tahtaeg}.\n\nKui arves on midagi valesti, kirjuta mulle kohe.\n\nTervitades\nRobinsoni Restoranid",['arve'=>['Arve number','arve'],'kuu'=>['Arve kuu','arve'],'summa'=>['Arve summa','arve'],'tahtaeg'=>['Maksetähtaeg','arve']]],
 'kontroll'=>['Külastus ja kontroll','Tulen pitseeriasse {paev}',"Tere, {nimi}!\n\nTulen pitseeriasse {paev} kell {kell}. Vaatame koos üle puhtuse, toidu säilitamise, retseptid ja töö tellimustega.\n\nPalun ole ise kohal. Kui aeg ei sobi, paku teine.\n\nTervitades\nRobinsoni Restoranid",['paev'=>['Päev','date'],'kell'=>['Kellaaeg','time']]],
 'kampaania'=>['Uus kampaania','Uus kampaania: {kampaania}',"Tere, {nimi}!\n\nTulemas on uus kampaania: {kampaania}. See kestab {ajad}.\n\nPalun räägi sellest köögile ja pane plakat enne algust üles.\n\nTervitades\nRobinsoni Restoranid",['kampaania'=>['Kampaania nimi','kampaania'],'ajad'=>['Kampaania päevad','kampaania']]],
 'hind'=>['Hinna muutus','Hinnad muutuvad {alates}',"Tere, {nimi}!\n\nAlates {alates} muutuvad hinnad: {muutus}.\n\nPalun vaheta selleks päevaks välja menüüd ja plakatid, kus on vana hind.\n\nTervitades\nRobinsoni Restoranid",['alates'=>['Alates','date'],'muutus'=>['Mis muutub','text']]],
 'onnitlus'=>['Õnnitlus','Palju õnne!',"Tere, {nimi}!\n\nPalju õnne {puhul}! Aitäh, et teed seda tööd koos meiega.\n\nTervitades\nRobinsoni Restoranid",['puhul'=>['Mille puhul (nt „sünnipäeva puhul”)','text']]],
];
/** Sheets of the pack: key => [name, class of the sheet, file name, size, only Peetri]. Pages are those of Trükised. */
const PPFA_PACK=['menuu'=>['Menüü A4','menuu','menuu-a4',false],'laud'=>['Menüü lauale A6','laud','menuu-lauale-a6',false],'ajad'=>['Lahtiolekuajad','ajad','lahtiolekuajad-a4',false],'boonus'=>['Boonused','boonus','boonused-a4',true],
    'kleebis'=>['Küsitluse kleebis','kleebis','kleebis-karbile',false],'pitser'=>['Pitser karbile','pitser','pitser-karbile',false],'retseptid'=>['Retseptid kööki A3','retseptid','retseptid-a3',false]];

/* ---------- the question ---------- */
/** id => ['t','at','end','s' key of the links,'a' => partner => ['v' jah|ei,'at']], newest first */
function ppfa_asks(): array {
    $o=[];foreach((array)(pp1881m_read(PPFA_ASK)['q']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id)||!is_string($r['s']??null))continue;$a=[];
        foreach((array)($r['a']??[]) as $f=>$x)if(is_array($x)&&in_array($x['v']??'',['jah','ei'],true))$a[(string)$f]=['v'=>$x['v'],'at'=>(int)($x['at']??0)];
        $o[(string)$id]=['t'=>(string)($r['t']??''),'at'=>(int)($r['at']??0),'end'=>(int)($r['end']??0),'s'=>$r['s'],'a'=>$a];}
    uasort($o,static fn($a,$b)=>$b['at']<=>$a['at']);return $o;
}
/** The personal key: question, partner and a signature, nothing has to be stored for a new partner. */
function ppfa_key(string $q,string $f,string $sealed): string {$s=pp19710_open($sealed);return $s===''?'':$q.$f.substr(hash_hmac('sha256',$q.'|'.$f,$s),0,24);}
/** [question id, question, partner id, partner] of a key, null when it is not ours. */
function ppfa_open(string $k): ?array {
    if(!preg_match('/^([a-f0-9]{8})([a-f0-9]{8})[a-f0-9]{24}$/D',$k,$m))return null;
    $q=ppfa_asks()[$m[1]]??null;$f=ppfk_all()[$m[2]]??null;if(!$q||!$f)return null;
    $r=ppfa_key($m[1],$m[2],$q['s']);return $r!==''&&hash_equals($r,$k)?[$m[1],$q,$m[2],$f]:null;
}
/** From vastus.php. The last answer counts, until the owner closes the question. */
function ppfa_answer(string $k,string $v): bool {
    $x=ppfa_open($k);if(!$x||$x[1]['end']||!in_array($v,['jah','ei'],true))return false;[$q,,$f]=$x;
    return pp19950_update(PPFA_ASK,static function(array $j)use($q,$f,$v):?array{if(!isset($j['q'][$q])||!empty($j['q'][$q]['end']))return null;$j['q'][$q]['a']=(array)($j['q'][$q]['a']??[]);$j['q'][$q]['a'][$f]=['v'=>$v,'at'=>time()];return $j;});
}

/* ---------- the letters ---------- */
/** ['s' subject,'b' text,'ok' time of confirmation or 0] */
function ppfa_letter(string $k): array {
    $r=pp1881m_read(PPFA_MAIL)[$k]??null;$d=PPFA_LET[$k];
    return is_array($r)&&is_string($r['s']??null)&&is_string($r['b']??null)?['s'=>$r['s'],'b'=>$r['b'],'ok'=>(int)($r['ok']??0)]:['s'=>$d[1],'b'=>$d[2],'ok'=>0];
}
function ppfa_places(string $k): array {return PPFA_ALL+array_map(static fn($x)=>mb_strtolower($x[0],'UTF-8'),PPFA_LET[$k][3]);}
/** Newest live invoice of a partner: [number, invoice] or null */
function ppfa_invoice(array $f): ?array {foreach(ppfk_invoices($f,pp19965_data()['a']) as $n=>$a)if(($a['st']??'')==='ok')return [(string)$n,$a];return null;}

/** Owner's buttons, returns the query of the next page. */
function ppfa_post(array $p): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';$w=$g('what');$q=$g('q');$Q='v=votjad&osa=kysimus';
    if($w==='ask'){
        $t=pp19950_text($g('t'),300);if($t==='')return $Q.'&ok69=tyhi';$id=bin2hex(random_bytes(4));$s=pp19710_seal(bin2hex(random_bytes(16)));
        return $Q.'&ok69='.(pp19950_update(PPFA_ASK,static function(array $j)use($id,$t,$s):array{$j['q']=[$id=>['t'=>$t,'at'=>time(),'end'=>0,'s'=>$s,'a'=>[]]]+(array)($j['q']??[]);$j['q']=array_slice($j['q'],0,PPFA_ASK_MAX,true);return $j;})?'kysitud':'fail');}
    if($w==='end'||$w==='del'){
        if(!isset(ppfa_asks()[$q])||($w==='del'&&empty($p['sure'])))return $Q;$c='';
        $ok=pp19950_update(PPFA_ASK,static function(array $j)use($q,$w,&$c):?array{if(!isset($j['q'][$q]))return null;if($w==='del'){unset($j['q'][$q]);$c='del';}else{$j['q'][$q]['end']=empty($j['q'][$q]['end'])?time():0;$c=$j['q'][$q]['end']?'kinni':'lahti';}return $j;});
        return $Q.'&ok69='.($ok?$c:'fail');}
    if($w==='text'){
        $k=$g('k');if(!isset(PPFA_LET[$k]))return 'v=votjad&osa=kirjad';$L='v=votjad&osa=kirjad&k='.$k;
        $s=pp19950_text($g('s'),150);$b=pp19280_clean($g('b'),3000,true);if($s===''||$b==='')return $L.'&ok69=kiri';
        preg_match_all('/\{([^{}]*)\}/u',$s.' '.$b,$m);if(array_diff($m[1],array_keys(ppfa_places($k))))return $L.'&ok69=koht';
        $ok=$g('kinnita')==='1'?time():0;
        return $L.'&ok69='.(pp19950_update(PPFA_MAIL,static function(array $j)use($k,$s,$b,$ok):array{$j[$k]=['s'=>$s,'b'=>$b,'ok'=>$ok];return $j;})?($ok?'kinnitatud':'mustand'):'fail');}
    return 'v=votjad';
}

/* ---------- the book as one file ---------- */
/** Standardite raamat with its pictures and styles inside: opens without internet, prints as A4. */
function ppfa_book_file(string $b): string {
    $h=ppfr_book_page(['boss'=>false,'csrf'=>'','brands'=>[$b],'get'=>['b'=>$b]]);$h=(string)substr($h,(int)strpos($h,'<article class="bk43'));$A=dirname(__DIR__).'/assets';
    $h=(string)preg_replace_callback('/<img([^>]*?) src="([^"]+)"([^>]*)>/',static function(array $m)use($A):string{
        $u=html_entity_decode($m[2],ENT_QUOTES);$f='';
        if(preg_match('~^\.\./assets/([^?]+)~',$u,$x)){$r=realpath($A.'/'.rawurldecode($x[1]));if($r!==false&&str_starts_with($r,realpath($A).'/'))$f=$r;}
        else{parse_str(ltrim($u,'?'),$q);$v=$q['v']??'';
            if($v==='raamat'&&isset(PPFR_BOOK_PARTS[$q['foto']??'']))$f=ppfr_book_photo((string)$q['foto']);
            elseif($v==='fr-file'&&pp19280_id_ok((string)($q['id']??'')))$f=pp19280_path('koolitus',(string)$q['id'],'photo');
            elseif($v==='rc-img'){$i=(string)($q['r']??'');if(pp19251_id_ok($i))$f=pp19251_img($i);}}
        if($f===''||!is_file($f)||(int)filesize($f)>4000000)return '';
        $t=(string)(@getimagesize($f)['mime']??'');if(!str_starts_with($t,'image/'))return '';
        return '<img'.$m[1].' src="data:'.$t.';base64,'.base64_encode((string)file_get_contents($f)).'"'.$m[3].'>';},$h);
    $css=(string)file_get_contents($A.'/os-raamat-v204400.css');
    return '<!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Standardite raamat · '.pp204100_brand_name($b).'</title><style>body{margin:0;background:#eef2ee;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}'."\n".$css.'</style></head><body class="os93 v-raamat">'.$h.'</body></html>';
}
function ppfa_book_send(string $b): never {
    $f=ppfa_book_file($b==='pappa'?'pappa':'peetri');header('Content-Type: text/html; charset=utf-8');header('Content-Disposition: attachment; filename="standardite-raamat.html"');header('Content-Length: '.strlen($f));echo $f;exit;
}

/* ---------- pages ---------- */
/** Links to the three tools, under the list of partners (v21.0.74: like the rows on every other page). */
function ppfa_nav(string $on=''): string {
    $n=0;$all=ppfk_all();foreach(ppfa_asks() as $q)if(!$q['end'])$n+=count(array_diff_key($all,$q['a']));
    $o='<nav class="sec67 to69 noprint" aria-label="Tööriistad">';foreach(PPFA_OSA as $k=>$t)$o.='<a href="?v=votjad&amp;osa='.$k.'"'.($k===$on?' aria-current="page"':'').'>'.pp207000_ico('votjad&osa='.$k).'<span>'.$t.($k==='kysimus'&&$n?' <em>'.$n.' vastamata</em>':'').'</span></a>';return $o.'</nav>';
}
/** $c as in ppfk_page */
function ppfa_page(string $osa,array $c): string {
    $m=is_string($c['get']['ok69']??null)?$c['get']['ok69']:'';$k=is_string($c['get']['k']??null)&&isset(PPFA_LET[$c['get']['k']])&&$osa==='kirjad';
    return '<p class="rc251-back fr280-crumb">'.pp19980_back($k?'?v=votjad&osa=kirjad':'?v=votjad',$k?'Kirjad':'Partnerid').'</p>'.(isset(PPFA_OK[$m])?'<p class="msg86'.(in_array($m,PPFA_BAD,true)?'':' ok').'" role="status">'.pp19950_e(PPFA_OK[$m]).'</p>':'')
        .match($osa){'kysimus'=>ppfa_ask_page($c),'kirjad'=>$k?ppfa_letter_page($c['get']['k'],$c):ppfa_letters_page(),default=>ppfa_pack_page($c)};
}
function ppfa_hid(string $csrf,string $w,array $x=[]): string {$o='';foreach(['csrf'=>$csrf,'action'=>'fa69','what'=>$w]+$x as $k=>$v)$o.='<input type="hidden" name="'.$k.'" value="'.pp19950_e($v).'">';return $o;}
function ppfa_mailto(string $to,string $s,string $b): string {return 'mailto:'.rawurlencode($to).'?subject='.rawurlencode($s).'&body='.rawurlencode(str_replace("\n","\r\n",$b));}

function ppfa_ask_page(array $c): string {
    $e='pp19950_e';$all=ppfk_all();$Q=ppfa_asks();$base=pp1929_base_url();
    $o='<section class="panel wide k95 fa69"><header><h2>Küsimus partneritele</h2></header>';
    if(!$all)return $o.'<p>Lisa enne partnerid. Igaüks saab oma lingi ja vastab ühe vajutusega „jah” või „ei”.</p><div class="act95"><a class="btn95 primary" href="?v=votjad">Partnerid</a></div></section>';
    $o.='<p>Üks küsimus, vastus „jah” või „ei”. Igaüks saab oma lingi, parooli pole vaja.</p><form method="post" class="f95">'.ppfa_hid($c['csrf'],'ask').'<label class="w95">Küsimus<textarea name="t" rows="2" maxlength="300" required placeholder="Nt: Kas teeme jaanuaris sama kampaania?"></textarea></label><div class="w95 act95"><button type="submit" class="primary">Tee küsimus</button></div></form></section>';
    $card=static function(string $id,array $q)use($e,$all,$base,$c):string{
        $J=[];$E=[];$N=[];foreach($all as $f=>$r){$v=$q['a'][$f]['v']??'';if($v==='jah')$J[$f]=$r;elseif($v==='ei')$E[$f]=$r;else $N[$f]=$r;}
        $o='<h3>'.$e($q['t']).'</h3><p class="cnt69"><b class="j69">Jah '.count($J).'</b><b class="e69">Ei '.count($E).'</b><span>Vastamata '.count($N).'</span></p><ul class="wh69">';
        foreach([[$N,'',''],[$J,'Jah','j69'],[$E,'Ei','e69']] as [$L,$t,$cl])foreach($L as $f=>$r){
            $o.='<li><span class="n95"><b>'.$e($r['n']).'</b>'.($t!==''?'<small>'.ppfr_exam_date($q['a'][$f]['at']).'</small>':'').'</span>';
            if($t!=='')$o.='<b class="'.$cl.'">'.$t.'</b>';
            elseif(!$q['end']){$u=$base.'/vastus.php?k='.ppfa_key($id,(string)$f,$q['s']);$x='Tere, '.($r['c']!==''?$r['c']:$r['n'])."!\n\n".$q['t']."\n\nVasta siin ühe vajutusega: ".$u."\n\nRobinsoni Restoranid";
                $o.='<div class="act95"><textarea class="hd69" id="t69-'.$id.$f.'" readonly tabindex="-1" aria-hidden="true">'.$e($x).'</textarea><button type="button" data-copy95="t69-'.$id.$f.'" aria-label="Kopeeri sõnum: '.$e($r['n']).'">Kopeeri sõnum</button>'.($r['e']!==''?'<a class="btn95" href="'.$e(ppfa_mailto($r['e'],'Küsimus: '.mb_substr($q['t'],0,80,'UTF-8'),$x)).'">E-post</a>':'').'</div>';}
            else $o.='<span class="no69">ei vastanud</span>';
            $o.='</li>';}
        return $o.'</ul><div class="act95 ed69"><form method="post">'.ppfa_hid($c['csrf'],'end',['q'=>$id]).'<button type="submit">'.($q['end']?'Ava uuesti':'Sulge küsimus').'</button></form><details class="act danger"><summary>Kustuta</summary><form method="post">'.ppfa_hid($c['csrf'],'del',['q'=>$id,'sure'=>'1']).'<p>Kaovad ka vastused.</p><button type="submit" class="danger">Jah, kustuta</button></form></details></div>';};
    $old='';foreach($Q as $id=>$q)if(!$q['end'])$o.='<section class="panel wide k95 fa69">'.$card((string)$id,$q).'</section>';else $old.='<details class="act"><summary>'.$e($q['t']).' · '.ppfr_exam_date($q['at']).'</summary>'.$card((string)$id,$q).'</details>';
    return $o.($old!==''?'<section class="panel wide k95 fa69"><header><h2>Varasemad küsimused</h2></header>'.$old.'</section>':'');
}

function ppfa_letters_page(): string {
    $o='<section class="panel wide k95 fa69"><header><h2>Kirjad</h2></header><p>Loe iga tekst üks kord läbi ja kinnita. Edasi paneb OS nime, summad ja kuupäevad ise sisse, kirja saadad sina.</p><div class="ki89">';$H=['',''];$N=[0,0];
    foreach(PPFA_LET as $k=>[$t]){$L=ppfa_letter($k);$i=$L['ok']?1:0;$N[$i]++;$H[$i].='<li><a href="?v=votjad&amp;osa=kirjad&amp;k='.$k.'"><i class="ic76" aria-hidden="true">'.pp208900_svg($k).'</i><span class="n95"><b>'.$t.'</b><small>'.pp19950_e((string)preg_replace_callback('/\{([^}]*)\}/',static fn($x)=>'('.mb_strtolower(trim((string)preg_replace('/\(.*$/u','',(string)(PPFA_LET[$k][3][$x[1]][0]??$x[1]))),'UTF-8').')',$L['s'])).'</small></span><strong aria-hidden="true">›</strong></a></li>';}
    return $o.str_replace('<ul>','<ul class="ls95 av95">',pp208900_group('Mustand, loe läbi ja kinnita',$N[0],$H[0],'w89').pp208900_group('Kinnitatud',$N[1],$H[1])).'</div></section>';
}
function ppfa_letter_page(string $k,array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$s=static fn(string $x):string=>is_string($g[$x]??null)?$g[$x]:'';[$t,,,$F]=PPFA_LET[$k];$L=ppfa_letter($k);$all=ppfk_all();$fid=$s('f');$f=$all[$fid]??null;
    $edit='<form method="post" class="f95">'.ppfa_hid($c['csrf'],'text',['k'=>$k]).'<label class="w95">Pealkiri<input name="s" maxlength="150" required value="'.$e($L['s']).'"></label><label class="w95">Tekst<textarea name="b" rows="12" maxlength="3000" required>'.$e($L['b']).'</textarea></label><div class="w95 pl69"><p>OS paneb ise asemele:</p><ul>';
    foreach(ppfa_places($k) as $p=>$w)$edit.='<li><code>{'.$p.'}</code> '.$e($w).'</li>';
    $edit.='</ul></div><div class="w95 act95"><button type="submit" class="primary" name="kinnita" value="1">Kinnita tekst</button><button type="submit" name="kinnita" value="0">Salvesta mustand</button></div></form>';
    $o='<section class="panel wide k95 fa69"><header><h2>'.$t.'</h2><span class="cn95">'.($L['ok']?'kinnitatud '.ppfr_exam_date($L['ok']):'mustand').'</span></header>';
    if(!$L['ok'])return $o.'<p>Loe läbi, paranda ja kinnita. Enne seda kirja kasutada ei saa.</p>'.$edit.'</section>';
    if(!$all)$o.='<p>Lisa enne <a href="?v=votjad">partnerid</a>.</p>';
    else{
        $K=[];if($k==='kampaania')foreach(pp19950_all() as $id=>$r)if(empty($r['dr'])&&$r['to']>=$c['today'])$K[(string)$id]=$r;
        $o.='<form method="get" class="f95"><input type="hidden" name="v" value="votjad"><input type="hidden" name="osa" value="kirjad"><input type="hidden" name="k" value="'.$k.'"><label>Kellele<select name="f" required><option value="">Vali…</option>';
        foreach($all as $id=>$r)$o.='<option value="'.$id.'"'.((string)$id===$fid?' selected':'').'>'.$e($r['n']).'</option>';$o.='</select></label>';
        foreach($F as $x=>[$l,$ty])if(!in_array($ty,['arve','kampaania'],true))$o.='<label'.($ty==='text'?' class="w95"':'').'>'.$e($l).'<input type="'.$ty.'" name="'.$x.'" required maxlength="200" value="'.$e($s($x)).'"></label>';
        if($k==='kampaania'){$o.='<label>Kampaania<select name="kp" required><option value="">Vali…</option>';foreach($K as $id=>$r)$o.='<option value="'.$id.'"'.($id===$s('kp')?' selected':'').'>'.$e($r['t']).'</option>';$o.='</select></label>';}
        $o.='<div class="w95 act95"><button type="submit" class="primary">Koosta kiri</button></div></form>';if($k==='kampaania'&&!$K)$o.='<p class="hint95">Tulevasi kampaaniaid pole. <a href="?v=kampaaniad">Lisa kampaania</a></p>';
        if($f){
            $n=array_map(static fn($p)=>(string)($c['nameOf'])($p),$f['pids']);$V=['nimi'=>$f['c']!==''?$f['c']:$f['n'],'ettevote'=>$f['n'],'pitseeriad'=>implode(', ',$n)];$why='';$pdf='';
            foreach($F as $x=>[$l,$ty]){$v=pp19950_text($s($x),200);if($ty==='date')$v=pp19950_date_ok($v)?ppfr_day($v):'';if($ty==='time')$v=preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v)?$v:'';if(in_array($ty,['date','time','text'],true)){$V[$x]=$v;if($v==='')$why='Täida kõik väljad.';}}
            if($k==='arve'){$i=ppfa_invoice($f);if(!$i)$why='Sellel partneril arvet veel pole.';else{[$no,$a]=$i;$V+=['arve'=>$no,'kuu'=>pp19965_month_name((string)$a['m']),'summa'=>str_replace("\u{a0}",' ',pp1861_eur((int)$a['sum'])),'tahtaeg'=>ppfr_day((string)$a['due'])];$pdf='<a class="btn95" href="?v=arved&amp;pdf='.$e($no).'">Laadi arve PDF</a>';}}
            if($k==='kampaania'){$r=$K[$s('kp')]??null;if(!$r)$why='Vali kampaania.';else $V+=['kampaania'=>$r['t'].($r['p']!==''?' '.$r['p']:''),'ajad'=>pp19950_range($r['from'],$r['to'])];}
            if($why!=='')$o.='<p class="say96" role="status">'.$why.($k==='arve'?' <a href="?v=arved">Arved</a>':'').'</p>';
            else{$R=[];foreach($V as $x=>$v)$R['{'.$x.'}']=$v;$S=strtr($L['s'],$R);$B=strtr($L['b'],$R);
                $o.='<div class="f95 ki69" id="ki69"><label class="w95">Pealkiri<input id="ks69" maxlength="200" value="'.$e($S).'"></label><label class="w95">Kiri<textarea id="kb69" rows="13">'.$e($B).'</textarea></label></div><div class="act95"><button type="button" class="primary" data-copy95="kb69">Kopeeri tekst</button><a class="btn95" id="km69" data-to="'.$e($f['e']).'" href="'.$e(ppfa_mailto($f['e'],$S,$B)).'">Ava e-postis</a>'.$pdf.'</div><p class="hint95">'.($f['e']===''?'E-posti pole kirjas, kirjuta see ise. ':'').'OS ise midagi ei saada.'.($pdf!==''?' Lisa arve PDF kirjale.':'').'</p>';}
        }
    }
    return $o.'</section><section class="panel wide k95 fa69"><details class="act"><summary>Muuda teksti</summary>'.$edit.'</details></section>';
}

function ppfa_pack_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$ids=array_map('intval',$c['ids']);$id=is_string($g['id']??null)&&in_array((int)$g['id'],$ids,true)?(int)$g['id']:0;
    $o='<section class="panel wide k95 fa69"><header><h2>Uue pitseeria pakk</h2></header><p>Standardite raamat, logod, seinalehed ja retseptid ühes ZIP-failis.</p><form method="get" class="f95"><input type="hidden" name="v" value="votjad"><input type="hidden" name="osa" value="pakk"><label>Pitseeria<select name="id" required><option value="">Vali…</option>';
    $n=[];foreach($ids as $i)$n[$i]=(string)($c['nameOf'])($i);uasort($n,'strcasecmp');foreach($n as $i=>$x)$o.='<option value="'.$i.'"'.($i===$id?' selected':'').'>'.$e($x).'</option>';
    $o.='</select></label><div class="act95 go69"><button type="submit"'.($id?'':' class="primary"').'>Vali</button></div></form>';
    if(!$id){$o.='<h3>Mis pakis on</h3><ul class="pi89">';foreach(PPFA_PACK as $k=>$x)$o.='<li><i class="im64">'.pp204000_pic('peetri',$k).'</i><span>'.$x[0].($x[3]?'<small>ainult Peetri</small>':'').'</span></li>';return $o.'</ul><p class="hint95">Lisaks standardite raamat, logod, värvid, kiri ja pitsade fotod.</p></section>';} // v20.89 (3)
    $b=pp1848_brand($id)==='pappa'?'pappa':'peetri';$F=[];foreach(pp203900_bk_files($b) as $L)foreach($L as [$f,$x])$F[]=['../assets/'.$f,substr($x,strpos($x,'/')+1)];
    $C='';foreach(PP203900_BK_COLOR[$b] as [$x,$h])$C.=$x.' '.$h."\n";
    $o.='<h3>Mis on pakis</h3><ul class="pk69" id="pk69" data-id="'.$id.'" data-b="'.$b.'" data-n="'.$e($n[$id]).'" data-c="'.$e($C).'" data-f="'.$e((string)json_encode($F,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'">';
    foreach(['raamat'=>['Standardite raamat'],'logod'=>['Logod, värvid, kiri ja pitsade fotod']]+PPFA_PACK as $k=>$x)if($b!=='pappa'||empty($x[3]))
        $o.='<li><label><input type="checkbox" checked value="'.$k.'"'.(isset($x[1])?' data-c="'.$x[1].'" data-f="'.$x[2].'"':'').'><span>'.$x[0].'</span></label><em></em></li>';
    $o.='</ul>';$M=ppfr_book_missing($b);
    if($M){$o.='<h3>Raamatus on veel puudu</h3><ul class="ms43">';foreach($M as [$t,$l])$o.='<li><a href="'.$e($l).'">'.pp209100_book($l).'<span>'.$e($t).'</span><i aria-hidden="true">→</i></a></li>';$o.='</ul>';}
    return $o.'<div class="act95"><button type="button" class="primary" id="go69">Tee pakk</button></div><p class="hint95" id="sa69" role="status">Võtab umbes minuti. Kõige kindlam on arvutis Chrome’iga.</p><noscript><p class="empty">Selleks on vaja JavaScripti.</p></noscript></section><div id="tm69" class="tm53" aria-hidden="true"></div>';
}
