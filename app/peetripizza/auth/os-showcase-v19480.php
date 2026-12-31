<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.48 — Robinsoni OS «Esitlus partnerile» (owner 18.12: «Добавь инфы и лого в франшизу, а то там мало,
 * что мне показывать?» → plan of six → «Го все»):
 *  1 one clean page to show a future partner (?v=esitlus): no internal counters, no «Valmis 6.01?», no examples box,
 *    no contract warnings; «Salvesta PDF» prints it;
 *  2 «Meist»: big logo, the owner's own text, founded, brands, where the pizzerias are;
 *  3 numbers counted by themselves from the daily totals (pizzerias, orders and pizzas in 30 days, average check) —
 *    totals only, no customer data; the owner can turn them off;
 *  4 «Mida partner saab» and 5 «Kuidas avada»: lists the owner edits (a true default from what the system gives);
 *  6 a strip of own pizza photos from Menüü.
 * Texts the code cannot know (story, price, contact) start empty and are simply not shown until the owner fills them.
 * Owner only (reads and writes). Data: private_data/frantsiis-esitlus-v19480.json. Nothing goes to peetripizza.ee,
 * the kitchen is untouched.
 */

const PP19480_FIELDS=[ // key => [label, max length, rows (0 = one line), hint]
 'tag'=>['Lühike lause logo all',140,0,'nt Pitsa, mida tellitakse uuesti.'],
 'about'=>['Meist',1500,6,'Kes me oleme, kust alustasime, mis teeb meid eriliseks.'],
 'facts'=>['Suured numbrid (üks rida = „number — silt”)',400,5,''],
 'concepts'=>['Kontseptsioonid (üks rida = „Nimi — selgitus”; logo nime järgi)',800,4,''],
 'offer'=>['Mida partner saab (üks rida = üks punkt)',1500,8,''],
 'steps'=>['Kuidas avada (üks rida = üks samm; „Pealkiri — selgitus”)',1500,8,''],
 'value'=>['Lõpusõna',800,4,''],
 'price'=>['Investeering ja tasu',1000,4,'nt Alginvesteering alates … €. Frantsiisitasu 5% käibest.'],
 'cname'=>['Kontakt: nimi',60,0,''],
 'cphone'=>['Kontakt: telefon',40,0,'+372 …'],
 'cmail'=>['Kontakt: e-post',80,0,''],
 'cweb'=>['Kontakt: koduleht',80,0,'nt www.frantsiis24.ee'],
];
// Defaults = the official page peetripizza.ee/frantsiis (owner 18.12: «Все можешь брать с оффициального»). «Kuidas avada» is not
// on that page: a plain draft for the owner to correct. Price is not on it either: empty and hidden.
const PP19480_DEFAULT=[
 'tag'=>'Eesti esimene ja vanim pitsakett. Valmis ärimudel tugeva ja tuntud kaubamärgi toel.',
 'facts'=>"1990 — asutatud\n37+ — aastat kogemust\n102 — restorani\n2 mln+ — pitsat aastas\n3 — kontseptsiooni",
 'about'=>"Peetri Pizza on Eesti esimene ja vanim pitsakett, mis sai alguse 1990. aastal. Aastate jooksul on Peetri Pizza olnud paljude uute tulijate teerajajaks ning aidanud kujundada Eesti pitsakultuuri. Meie restoranides müüakse aastas üle 2 miljoni pitsa.\n\nPeetri Pizza 2.0. 2020. aastal toodi turule uus kontseptsioon: uuendatud ja laiendatud menüü, kaasaegne koduleht, äpp ja tellimisplatvorm, uus teenindusstandard, Peetri Pizza Akadeemia ja oma kullerisüsteem. Menüüd ja uusi tooteid arendab tootearendusmeeskond.",
 'concepts'=>"Peetri Pizza — Eesti üks tuntumaid ja pikaajalisema kogemusega pitsabrände\nPappa Pizza — Restorani elamusega armastatud pitsakett\nPeetri Pizza GO — Kaasaegne ja paindlik kontseptsioon, mis keskendub kiirele toiduelamusele",
 'offer'=>"Tugev ja tuntud bränd — Eesti turul alates 1990. aastast\nÜle 37 aasta kogemust — teadmised Eesti toitlustusturust\n102 restoranist koosnev võrgustik — tugev ja kasvav\nKaasaegne kontseptsioon — Peetri Pizza 2.0: tänapäevane interjöör ja kliendikogemus\nPidevalt arenev menüü — uued tooted, maitsed ja trendid\nTugev turundustugi — turundust ei pea nullist üles ehitama\nKaasaegsed digilahendused — oma tellimisplatvorm ja pitseeria töölaud\nKullerteenuse lahendused — „Sõidan ise kullerit” ja oma kullerisüsteem\nPeetri Pizza Akadeemia — süsteemne väljaõpe pitsameistritele ja töötajatele\nFrantsiisipakett — brändiraamat, tööprotsessid, tootearendus ja meeskonna tugi",
 'steps'=>"Tutvumine — Kohtume ja räägime plaanist\nLeping — Tingimused ja tasu kirja\nKoht — Ruum, sisustus ja ahi\nKoolitus — Peetri Pizza Akadeemia\nKöögisüsteem — Tahvel, printer, Robinsoni OS\nAvamine — Esimesed tellimused",
 'value'=>"Peetri Pizza frantsiisi suurim väärtus on valmis ärimudel: sina juhid ja kasvatad oma restorani, brändi, tootearenduse, turunduse, koolituse ja süsteemide eest seisab kogenud meeskond. Tule Peetri Pizza edulugu koos meiega edasi kirjutama!",
 'cname'=>'Robinsoni Restoranid',
 'cmail'=>'marko@peetripizza.ee',
 'cweb'=>'www.frantsiis24.ee',
];

function pp19480_file(): string {return pp1847_dir().'/frantsiis-esitlus-v19480.json';}
function pp19480_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp19480_get(): array {
    $f=pp19480_file();$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$j=is_array($j)?$j:[];
    $o=[];foreach(PP19480_FIELDS as $k=>$_)$o[$k]=is_string($j[$k]??null)?$j[$k]:(string)(PP19480_DEFAULT[$k]??'');
    $o['nums']=(bool)($j['nums']??false); // 30-day numbers: only the pizzerias with our tablet, so off unless the owner wants them
    return $o;
}
function pp19480_clean(string $s,int $max,bool $lines): string {
    if(function_exists('pp19280_clean'))return pp19280_clean($s,$max,$lines);
    return mb_substr(trim($s),0,$max,'UTF-8');
}
function pp19480_save(array $post): bool {
    $o=[];foreach(PP19480_FIELDS as $k=>[$l,$max,$rows])$o[$k]=pp19480_clean((string)($post[$k]??''),$max,$rows>0);
    if($o['cmail']!==''&&!filter_var($o['cmail'],FILTER_VALIDATE_EMAIL)){$o['cmail']=pp19480_get()['cmail'];$GLOBALS['pp215300_mail']=true;} // v21.0.53: the old one stays, and it is said
    $o['nums']=!empty($post['nums']);$o['at']=time();
    $f=pp19480_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';$data=json_encode($o,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
    if(!is_string($data)||@file_put_contents($tmp,$data,LOCK_EX)===false)return false;
    @chmod($tmp,0600);return @rename($tmp,$f);
}
/** Non-empty lines; «A — B» splits into title and text. */
function pp19480_lines(string $s,bool $cap=true): array {
    $out=[];foreach(preg_split('/\n/',$s)?:[] as $l){$l=trim($l);if($l==='')continue;
        $p=preg_split('/\s+[—–-]\s+/u',$l,2)?:[$l];$b=trim($p[1]??'');$out[]=[trim($p[0]),$b!==''&&$cap?mb_strtoupper(mb_substr($b,0,1,'UTF-8'),'UTF-8').mb_substr($b,1,null,'UTF-8'):$b];}
    return $out;
}
/** Totals of the last 30 days over all pizzerias (orders, pizzas, average check) from analytics-days-<id>.json. */
function pp19480_numbers(array $ids): array {
    $tz=new DateTimeZone('Europe/Tallinn');$to=(new DateTimeImmutable('now',$tz))->format('Y-m-d');
    $from=(new DateTimeImmutable('now',$tz))->modify('-29 days')->format('Y-m-d');
    $T=['n'=>0,'p'=>0,'m'=>0,'mn'=>0];
    foreach($ids as $id){
        foreach(pp1847_days((int)$id) as $d=>$x){if(!is_array($x)||!is_string($d)||$d<$from||$d>$to)continue;
            foreach($T as $k=>$_)$T[$k]+=(int)($x[$k]??0);}}
    return $T;
}
/** Own pizza photos (no examples), Peetri first, at most $max. */
function pp19480_photos(int $max=8): array {
    if(!function_exists('pp19251_all')||!function_exists('pp19450_own'))return [];
    $all=pp19251_all();$out=[];
    foreach(['peetri','pappa'] as $b)$out[$b]=array_filter(pp19251_for_brands($all,[$b]),'pp19450_own');
    return pp209400_menu(array_filter($out),$max); // v20.94: different ones, the common ones first
}
function pp19480_eur(int $cents): string {return function_exists('pp1861_eur')?pp1861_eur($cents):number_format($cents/100,2,',',' ').' €';}

/** The block on the Frantsiis hub (owner only). */
function pp19480_hub_box(): string {
    $c=pp19480_get();$miss=pp19480_missing($c);
    return '<div class="es480-box"><div><b>Esitlus partnerile</b><span>Üks puhas leht näitamiseks: meist, numbrid, menüü, mida partner saab ja kuidas avada.'
        .($miss?' <em>Täitmata: '.pp19480_e(implode(', ',$miss)).'.</em>':'').'</span></div>'
        .'<a class="es480-go" href="?v=esitlus">Näita partnerile<i class="ar52" aria-hidden="true"></i></a><a class="rc251-btn" href="?v=esitlus&amp;muuda=1">Muuda tekste</a></div>';
}
function pp19480_missing(array $c): array {
    $m=[];foreach(['about'=>'Meist','price'=>'Investeering ja tasu'] as $k=>$l)if(trim($c[$k])==='')$m[]=$l;
    if(trim($c['cname'].$c['cphone'].$c['cmail'].$c['cweb'])==='')$m[]='Kontakt';
    return $m;
}

/** The presentation page. */
function pp19480_page(array $ids,callable $nameOf,string $okMsg=''): string {
    $e='pp19480_e';$c=pp19480_get();
    $miss=pp19480_missing($c);
    $o='<div class="es480-bar">'.pp19980_back('?v=frantsiis','Frantsiis').'<a class="rc251-btn" href="?v=esitlus&amp;muuda=1">Muuda</a>'
        .'<button type="button" class="es15-go" data-sl15 hidden>Näita slaididena</button>' // v20.15 (1)
        .'<button type="button" class="es480-print" data-bb99-print><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Salvesta PDF</button></div>';
    if($okMsg!=='')$o.='<p class="es480-note ok">'.$e($okMsg).'</p>';
    if($miss)$o.='<p class="es480-note">Täitmata ja seepärast peidetud: '.$e(implode(', ',$miss)).'. <a href="?v=esitlus&amp;muuda=1">Täida<i class="ar52" aria-hidden="true"></i></a></p>';
    $o.='<h1 class="sr">Esitlus partnerile</h1><article class="es480" aria-label="Esitlus partnerile">';
    // 1-2 hero
    $o.='<header class="es480-hero"><img class="es480-logo" src="../assets/peetri-pizza-logo.png" alt="Peetri Pizza"><div><span class="es480-eye">Peetri Pizza · Pappa Pizza · Peetri Pizza GO</span>'
        .'<h2>Ava oma Peetri Pizza</h2>'.($c['tag']!==''?'<p>'.$e($c['tag']).'</p>':'').'</div></header>';
    // 3 numbers: the owner's «Suured numbrid» + (if ticked) 30 days from the kitchens with our tablet
    $nums=pp19480_lines($c['facts'],false);
    if($c['nums']){$t=pp19480_numbers($ids);
        if($t['n']>0)$nums[]=[number_format($t['n'],0,',',' '),'tellimust 30 päevaga'];
        if($t['p']>0)$nums[]=[number_format($t['p'],0,',',' '),'pitsat 30 päevaga'];
        if($t['mn']>0)$nums[]=[pp19480_eur((int)round($t['m']/$t['mn'])),'keskmine tšekk'];}
    if($nums){$o.='<ul class="es480-nums">';foreach($nums as [$v,$l])$o.='<li><b>'.$e($v).'</b><span>'.$e($l).'</span></li>';$o.='</ul>';}
    // 2 Meist
    if(trim($c['about'])!==''){
        $o.='<section class="es480-sec"><h3>Meist</h3>';
        foreach(preg_split('/\n{2,}/',trim($c['about']))?:[] as $p)if(trim($p)!=='')$o.='<p>'.nl2br($e(trim($p)),false).'</p>';
        $o.='</section>';
    }
    // v19.48 owner 18.12 «Добавим еще papa pizza и go»: the three concepts with their logos
    $cs=pp19480_lines($c['concepts']);
    if($cs){$o.='<section class="es480-sec"><h3>'.(count($cs)===3?'Kolm kontseptsiooni':'Kontseptsioonid').'</h3><ul class="es480-brands">';
        foreach($cs as [$a,$b]){$lo=mb_strtolower($a,'UTF-8');$k=str_contains($lo,'pappa')||str_contains($lo,'papa')?'pappa':(preg_match('/\bgo\b/u',$lo)?'go':'peetri');
            $img=$k==='pappa'?'pappa-logo-v1848.png':'peetri-pizza-logo.png';
            $o.='<li class="es480-b-'.$k.'"><figure><img src="../assets/'.$img.'" alt="">'.($k==='go'?'<em>GO</em>':'').'</figure><b>'.$e($a).'</b>'.($b!==''?'<small>'.$e($b).'</small>':'').'</li>';}
        $o.='</ul><p class="es480-more">Rohkem infot: <a href="https://www.frantsiis24.ee" target="_blank" rel="noopener">www.frantsiis24.ee</a></p></section>';}
    // 6 menu strip
    $ph=pp19480_photos();
    if($ph){$o.='<section class="es480-sec"><h3>Menüü</h3><ul class="es480-menu">';
        foreach($ph as $id=>$r)$o.='<li><img src="'.pp20500_src((string)$id,$r).'" alt="" loading="lazy"><b>'.$e($r['name']).'</b></li>';
        $o.='</ul><p class="es480-more"><a href="?v=trykised&amp;osa=menuu#valik64">Kogu menüü<i class="ar52" aria-hidden="true"></i></a></p></section>';}
    // 4 offer
    $of=pp19480_lines($c['offer']);
    if($of){$o.='<section class="es480-sec"><h3>Mida partner saab</h3><ul class="es480-offer">';
        foreach($of as [$a,$b])$o.='<li><i aria-hidden="true">'.pp209400_word($a).'</i><span><b>'.$e($a).'</b>'.($b!==''?'<small>'.$e($b).'</small>':'').'</span></li>';
        $o.='</ul></section>';}
    // 5 steps
    $st=pp19480_lines($c['steps']);
    if($st){$o.='<section class="es480-sec"><h3>Kuidas avada</h3><ol class="es480-steps">';
        foreach($st as $i=>[$a,$b])$o.='<li><i aria-hidden="true">'.pp209400_word($a).'<em>'.($i+1).'</em></i><span><b>'.$e($a).'</b>'.($b!==''?'<small>'.$e($b).'</small>':'').'</span></li>';
        $o.='</ol></section>';}
    if(trim($c['value'])!=='')$o.='<section class="es480-sec es480-value"><p>'.nl2br($e(trim($c['value'])),false).'</p></section>';
    if(trim($c['price'])!==''){$o.='<section class="es480-sec"><h3>Investeering ja tasu</h3>';
        foreach(preg_split('/\n{2,}/',trim($c['price']))?:[] as $p)if(trim($p)!=='')$o.='<p>'.nl2br($e(trim($p)),false).'</p>';$o.='</section>';}
    if(trim($c['cname'].$c['cphone'].$c['cmail'].$c['cweb'])!==''){
        $o.='<footer class="es480-contact"><div><span>Võta ühendust</span>'.($c['cname']!==''?'<b>'.$e($c['cname']).'</b>':'').'</div><p>';
        if($c['cphone']!=='')$o.='<a href="tel:'.$e(preg_replace('/[^0-9+]/','',$c['cphone'])).'">'.$e($c['cphone']).'</a>';
        if($c['cmail']!=='')$o.='<a href="mailto:'.$e($c['cmail']).'">'.$e($c['cmail']).'</a>';
        if($c['cweb']!==''){$w=preg_replace('~^https?://~i','',$c['cweb']);$o.='<a href="https://'.$e($w).'" target="_blank" rel="noopener">'.$e($w).'</a>';}
        $o.='</p></footer>';}
    return $o.'</article>';
}

/** The owner's form. */
function pp19480_form(string $csrf,bool $bad=false): string {
    $e='pp19480_e';$c=pp19480_get();
    $o='<p class="rc251-back fr280-crumb">'.pp19980_back('?v=frantsiis','Frantsiis').' <span>/</span> <a href="?v=esitlus">Esitlus</a></p>'
        .'<form method="post" class="rc251-form fr280-form es480-form"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="es-save">'
        .'<h2>Esitlus: muuda</h2><p class="es480-hint">Tühja välja lehel ei näidata. Tekstid on võetud lehelt peetripizza.ee/frantsiis.</p>';
    if($bad)$o.='<div class="msg bad" role="alert">'.(($_GET['err']??'')==='2'?'Salvestatud, aga e-post oli vigane ja jäi endiseks.':'Ei salvestunud. Proovi uuesti.').'</div>';
    foreach(PP19480_FIELDS as $k=>[$l,$max,$rows,$ph]){
        $p=$ph!==''?' placeholder="'.$e($ph).'"':'';
        $o.=$rows>0?'<label>'.$e($l).'<textarea name="'.$k.'" rows="'.$rows.'" maxlength="'.$max.'"'.$p.'>'.$e($c[$k]).'</textarea></label>'
            :'<label>'.$e($l).'<input type="'.($k==='cmail'?'email':'text').'" name="'.$k.'" value="'.$e($c[$k]).'" maxlength="'.$max.'"'.$p.'></label>';
    }
    $o.='<label class="chk"><input type="checkbox" name="nums" value="1"'.($c['nums']?' checked':'').'> Lisa numbrid 30 päeva kohta (ainult pitseeriad, kus on meie köögi tahvel)</label>';
    return $o.'<div class="rc251-acts"><button type="submit" class="primary">Salvesta</button><a class="rc251-btn" href="?v=esitlus">Tühista</a></div></form>';
}
