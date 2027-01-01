<?php
/* Peetri Pizza v20.60 — Robinsoni OS: one map of the menu (owner 26.12 «надо подумать как организовать меню, а то они в разных местах»).
   Five tabs for everybody: Täna · Aruanne · Menüü · Reklaam · Pitseeriad. Seaded opens from the header (the owner only).
   Every page has one place: a new page gets one line in pp206000_map(), then the lit tab, the sub-tabs and «Kõik lehed»
   (?v=veel) know about it. Only links, nothing is stored. */

/** group => [tab name, [sub-tab => [name, href, pages]]]; a page = [address, name, 1 = the owner only].
 *  A page address is «view» or «view&osa=…»; the sub-tab with no name is a group without a strip. */
function pp206000_map(): array {
    static $m=null;
    return $m??=[
    'punktid'=>['Täna',[''=>['','?v=punktid',[['punktid','Täna'],['kaebused','Kaebused'],['kalender','Kalender'],['hommik','Hommik minutiga'],['ekraan','Suur ekraan'],['ekraan&kuva=kaart','Kaart ekraanil']]]]],
    'aruanne'=>['Aruanne',[''=>['','?v=aruanne',[['aruanne','Aruanne'],['kuu','Kuu aruanne'],['aasta','Aasta']]]]],
    'tooted'=>['Menüü',[
        'tooted'=>['Tooted','?v=tooted',[['tooted','Tooted']]],
        'retseptid'=>['Retseptid','?v=retseptid',[['retseptid','Retseptid']]],
        'hinnad'=>['Hinnad','?v=hinnad',[['hinnad','Hinnad'],['kampaaniad&osa=omahind','Omahind',1]]]]], // v21.0.45 (260): one tab, one table
    'kampaaniad'=>['Reklaam',[
        'kampaaniad'=>['Kampaaniad','?v=kampaaniad',[['kampaaniad','Kampaaniad'],['kampaaniad&osa=kuupitsa','Kuu pitsa'],['kampaaniad&osa=uuspitsa','Uus pitsa',1],['kampaaniad&osa=tulemused','Tulemused']]],
        'postitused'=>['Postitused','?v=kampaaniad&osa=reklaam',[['kampaaniad&osa=reklaam','Postitused'],['video','Kampaania video',1],['paevapilt','Päeva pilt'],['aastapilt','Aasta pilt']]],
        'trykised'=>['Trükised','?v=trykised',[['trykised','Trükised'],['trykised&osa=tellimus','Tellimus trükikojale',1]]],
        'ekraanid'=>['Ekraanid','?v=ekraanid',[['ekraanid','Ekraanid']]],
        'kkk'=>['Küsimused','?v=kkk',[['kkk','Klientide küsimused',1]]]]],
    'kohad'=>['Pitseeriad',[
        'kohad'=>['Pitseeriad','?v=kohad',[['kohad','Pitseeriad'],['toob','Kes toob',1],['tervis','Tervis'],['uus','Uus pitseeria',1]]],
        'koduleht'=>['Koduleht','?v=koduleht',[['koduleht','Koduleht',1]]], // v21.0.33
        'tainas'=>['Tainas ja ost','?v=tainas',[['tainas','Tainas'],['karbid','Karbid'],['ost','Ostunimekiri'],['fr&s=partnerid','Tarnijad'],['fr&s=pakkumised','Tarnijate pakkumised']]], // v21.0.67: everything we buy in one place
        'frantsiis'=>['Frantsiis','?v=frantsiis',[['frantsiis','Frantsiis'],['votjad','Partnerid',1],['teekond','Partneri teekond',1],['votjad&osa=kysimus','Küsimus partneritele',1],['votjad&osa=kirjad','Kirjad partneritele',1],['votjad&osa=pakk','Uue pitseeria pakk',1],['esitlus','Esitlus partnerile',1],['kaart','Kaart',1],
            ['fr&s=lepingud','Lepingud'],['arved','Arved',1],['yleandmine','Üleandmine',1],['brand','Bränd'],['raamat','Standardite raamat'],['fr&s=koolitus','Koolitus'],['eksam','Eksam']]]]],
    'pitseeriad'=>['Seaded',[''=>['','?v=pitseeriad',[['pitseeriad#koogile','Köögile',1],['pitseeriad#kontaktid','Kontaktid',1],['raske','Raske olukord',1],['pitseeriad#sms','SMS kliendile',1],['pitseeriad#google','Google’i hinne',1],['pitseeriad#juhatajad','Juhatajad',1],['pitseeriad#seadmed','Seadmed',1],['pitseeriad#lulitid','Lülitid',1],['kontroll','Lülitite kontroll',1],['pitseeriad#andmed','Andmed',1],['pitseeriad#kiri','Esmaspäeva kiri',1]]]]],
    ];
}
/** Views that are opened from another page and are not on the map: view => the page they belong to. */
const PP206000_CHILD=['koht'=>'punktid','kaebus'=>'kaebused','excel'=>'aruanne','toode'=>'tooted','retsept'=>'retseptid','rc-img'=>'retseptid','grammid'=>'retseptid','allergeenid'=>'retseptid','plakat'=>'kampaaniad&osa=reklaam','muuk'=>'kohad','fr'=>'frantsiis','fr-file'=>'frantsiis','sait'=>'koduleht','veel'=>'pitseeriad'];

/** v21.0.67: Frantsiis is long, so its pages stand in parts: first page of a part => its name. */
const PP216700_PARTS=['votjad'=>'Inimesed ja kohad','fr&s=lepingud'=>'Lepingud ja raha','brand'=>'Õpe ja standard','pitseeriad#koogile'=>'Köök','pitseeriad#sms'=>'Kliendile','pitseeriad#juhatajad'=>'Sissepääs','pitseeriad#lulitid'=>'Robinsoni OS'];

/** [group, sub-tab] of a page. */
function pp206000_place(string $view,string $osa=''): array {
    $v=$osa!==''?$view.'&osa='.$osa:$view;$try=[$v,$view];if(($view==='fr'||$view==='fr-file')&&is_string($_GET['s']??null))array_unshift($try,'fr&s='.$_GET['s']); // v21.0.67: Tarnijad are not under Frantsiis any more
    if(isset(PP206000_CHILD[$view]))$try[]=PP206000_CHILD[$view];
    foreach($try as $t)foreach(pp206000_map() as $g=>[,$S])foreach($S as $k=>[,,$P])foreach($P as $p)if(explode('#',$p[0])[0]===$t)return [$g,$k];
    return ['punktid',''];
}
function pp206000_osa(): string {return is_string($_GET['osa']??null)?$_GET['osa']:'';}

/** The five tabs. */
function pp206000_tabs(): array {
    $o=[];foreach(pp206000_map() as $g=>[$n])if($g!=='pitseeriad')$o[$g]=$n;return $o;
}
/** Sub-tabs of the lit tab, '' when it has only one page. */
function pp206000_subnav(string $view,bool $mgr): string {
    [$g,$on]=pp206000_place($view,pp206000_osa());$S=pp206000_map()[$g][1];if(isset($S['']))return '';
    if($mgr)$S=array_filter($S,static fn($s)=>empty($s[2][0][2]));
    $S=array_filter($S,static fn($s,$k)=>$k===$on||!in_array($s[2][0][0],[...pp206400_hidden(),...pp211500_empty()],true),ARRAY_FILTER_USE_BOTH); // v20.73 (262)
    $o='<nav class="sub67"'.(count($S)>3||isset($S['trykised'])?' data-five95':'').' data-n60="'.count($S).'" aria-label="Alamvaated">';
    foreach($S as $k=>[$n,$h])$o.='<a href="'.htmlspecialchars($h,ENT_QUOTES).'"'.($k===$on?' aria-current="page"':'').'>'.pp202800_sub_ico($k).'<span>'.$n.($k==='trykised'?pp206000_old():'').'</span></a>';
    return $o.'</nav>';
}
/** Printed sheets with an old price (v20.45): the number on Trükised. */
function pp206000_old(): string {
    $n=function_exists('pp204500_old_count')&&isset($GLOBALS['pp204500_ids'])?pp204500_old_count($GLOBALS['pp204500_ids'],time()):0;
    return $n?' <em class="n43" title="Vana hinnaga trükised">'.$n.'</em>':'';
}
/** Frantsiis tiles by what they are for; a tile that is not named here goes to the last list. $tiles as in pp19280_hub(). */
function pp206000_tiles(array $tiles,callable $li): string {
    $G=['Inimesed ja kohad'=>['?v=votjad','?v=teekond','?v=kaart'],'Lepingud ja raha'=>['?v=fr&s=lepingud','?v=arved','?v=yleandmine'],
        'Õpe ja standard'=>['?v=brand','?v=raamat','?v=fr&s=koolitus','?v=eksam'],'Veel'=>[]];
    $skip=['?v=retseptid','?v=fr&s=partnerid','?v=fr&s=pakkumised',...array_map(static fn($k)=>'?v='.$k,[...pp206400_hidden(),...pp211500_empty()])]; // these live in Menüü → Retseptid and Tainas ja ost; v20.73 (262)
    $by=[];foreach($tiles as $t)if(!in_array($t[1],$skip,true)){$to='Veel';foreach($G as $g=>$h)if(in_array($t[1],$h,true))$to=$g;$by[$to][]=$li($t);}
    $o='';foreach($G as $g=>$h)if(!empty($by[$g]))$o.='<section><h3 class="fg60">'.$g.'</h3><ul class="fr280-tiles">'.implode('',$by[$g]).'</ul></section>';
    return $o===''?'':'<div class="fgs105">'.$o.'</div>'; // v21.0.5: four cards on a computer
}
/** «Kõik lehed»: every page by its tab, for the one who can not find something. */
function pp206000_all(bool $mgr,DateTimeImmutable $now,string $csrf): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES);$off=[...pp206400_hidden(),...pp211500_empty()];$o='<div class="koik60">'.pp206400_top($mgr,$now,$csrf).pp206400_often($mgr,$off); // v20.73 (262)
    foreach(pp206000_map() as $g=>[$n,$S]){$C=[];
        foreach($S as $k=>[$sn,,$P]){$h='';foreach($P as $p){$h=PP216700_PARTS[$p[0]]??$h;if((!$mgr||empty($p[2]))&&!in_array($p[0],$off,true))$C[in_array($k,['frantsiis','tainas'],true)?$sn:$n][]=[...array_pad($p,3,0),(string)$k,$h];}} // v21.0.68: the heading stays when the first page of the part is hidden
        foreach($C as $t=>$P){$h='';$o.='<section class="panel k60"><h2>'.$t.'</h2><ul>';
            foreach($P as $p){if($p[4]!==$h){$h=$p[4];$o.='</ul><h3 class="pt67">'.$h.'</h3><ul>';}$o.='<li><a href="?v='.$e($p[0]).'">'.pp207000_ico($p[0],$p[3]).'<span>'.$p[1].'</span></a></li>';} // v20.70 (1)
            $o.='</ul></section>';}}
    return $o.pp206400_bottom($mgr,$csrf).'</div>';
}
/** v21.0.67: the other pages of the same part, in one place at the end of every page. Pages that already list them are left out. */
const PP216700_OWN=['kaebused','kalender','tervis','uus','aruanne','kampaaniad','kohad','trykised','frantsiis','votjad','esitlus','kaart','ekraan','veel'];
function pp216700_row(string $view,bool $mgr): string {
    $s=is_string($_GET['s']??null)?$_GET['s']:'';$osa=pp206000_osa();if(isset($_GET['id'])||isset($_GET['muuda'])||isset($_GET['k']))return '';
    $me=$osa!==''?$view.'&osa='.$osa:($view==='fr'&&$s!==''?$view.'&s='.$s:$view);if(in_array($me,PP216700_OWN,true))return '';
    [$g,$k]=pp206000_place($view,$osa);if($g==='pitseeriad')return '';
    $part='';$L=[];$mine=null;$S=pp206000_map()[$g][1][$k][2];if($view==='grammid'||$view==='allergeenid')$S=[['retseptid','Retseptid'],['grammid','Grammid',1],['allergeenid','Allergeenid',1]]; // v21.0.69: not in Kõik lehed (20.73), but they lead to each other
    $top=$S[0][0]; // the first page is behind «‹» or the tab
    foreach($S as $p){if(isset(PP216700_PARTS[$p[0]]))$part=$p[0];$L[$part][]=$p;if($p[0]===$me)$mine=$part;}
    if($mine===null)return '';
    $off=[...pp206400_hidden(),...pp211500_empty()];$o='';
    foreach($L[$mine] as $p)if($p[0]!==$me&&$p[0]!==$top&&!($view==='votjad'&&$osa!==''&&$p[0]==='votjad')/* v21.0.74: «‹ Partnerid» is on top */&&!($mgr&&!empty($p[2]))&&!in_array($p[0],$off,true))
        $o.='<a href="?v='.htmlspecialchars($p[0],ENT_QUOTES).'">'.pp207000_ico($p[0],$k).'<span>'.$p[1].'</span></a>';
    return $o===''?'':'<nav class="sec67 noprint" aria-label="Samas osas">'.$o.'</nav>';
}
/** Header: Seaded instead of the lock (the lock is the last line of Seaded). */
function pp206000_gear(string $view): string {
    return '<input type="hidden" name="csrf" value="'.pp_csrf().'"><a class="h58-ico gear60" href="?v=pitseeriad" aria-label="Seaded" title="Seaded"'.($view!=='veel'&&pp206000_place($view)[0]==='pitseeriad'?' aria-current="page"':'').'>'
        .'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/></svg><span>Seaded</span></a>';
}
function pp206000_ico(string $k): string {
    return $k==='koik'?'<svg class="i19" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11M4.5 6h.1M4.5 12h.1M4.5 18h.1"/></svg>':'';
}
/** Page name in the header: the sub-tab, when one view shows several of them. */
function pp206000_title(string $view): string {
    return ['kampaaniad&osa=omahind'=>'Omahind','kampaaniad&osa=reklaam'=>'Postitused','kampaaniad&osa=tulemused'=>'Tulemused','kampaaniad&osa=kuupitsa'=>'Kuu pitsa','kampaaniad&osa=uuspitsa'=>'Uus pitsa','votjad&osa=kysimus'=>'Küsimus partneritele','votjad&osa=kirjad'=>'Kirjad partneritele','votjad&osa=pakk'=>'Uue pitseeria pakk','trykised&osa=tellimus'=>'Tellimus trükikojale'][$view.'&osa='.pp206000_osa()]??pp19590_title($view);
}
