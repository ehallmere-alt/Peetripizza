<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.34 — Robinsoni OS → Kampaaniad → «Trükised» (owner 25.12 picked 69, 70, 72 from «Ещё 36 идей»).
 *  72 Menüü A4 (both sides) and Voldik (A4 in three): names, toppings and prices of ONE pizzeria from the saved copy of its public page.
 *  70 Boonused: a poster for the door and a small leaflet for the box. Peetri only: the programme lives on peetripizza.ee.
 *  69 Kleebis: a sticker with a QR code for the box → k.php, one question, five buttons; the answers are counted here.
 * Kept: private_data/os-kysitlus-v203400.json {'c':{code:pizzeria},'d':{pizzeria:{day:[n1,…,n5]}},'w':{pizzeria:[slot,n]}}.
 * Numbers only: no name, phone, IP address, cookie or order. Nothing goes to peetripizza.ee.
 */
require_once __DIR__.'/os-trykis2-v203900.php'; // v20.39: hours, colouring, table cards
require_once __DIR__.'/os-trykis3-v204500.php';require_once __DIR__.'/os-hinnad-v204500.php'; // v20.45: seal, door sign, old prices
require_once __DIR__.'/os-trykis4-v204900.php';require_once __DIR__.'/os-trykis-pildid-v204000.php'; // v20.49: top 3, thank you, recipes on the wall
const PP203400_FILE='os-kysitlus-v203400.json';
const PP203400_OSA=['menuu'=>'Menüü A4','voldik'=>'Voldik','boonus'=>'Boonused','kleebis'=>'Kleebis karbile','laud'=>'Menüü lauale','ajad'=>'Lahtiolekuajad','varvi'=>'Raskaraamat','silt'=>'Uksesilt','pitser'=>'Pitser karbile','top3'=>'Meie top 3','aitah'=>'Aitäh!','retseptid'=>'Retseptid A3','suur'=>'Suur menüü A3','kalender'=>'Kalender A3'];
const PP203400_SLOT=30;   // answers of one pizzeria in 10 minutes and in a day: more is not customers
const PP203400_DAY=300;
const PP203400_FACE=[1=>'Halb',2=>'Nii ja naa',3=>'Tavaline',4=>'Hea',5=>'Väga hea'];

function pp203400_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------------- 69: the survey ---------------- */

/** The code in the QR of one pizzeria. Made once, stays the same: stickers are already printed. */
function pp203400_code(int $id): string {
    if($id<1)return '';
    $f=static fn(array $j):string=>(string)(array_search($id,array_map('intval',(array)($j['c']??[])),true)?:'');
    $c=$f(pp1881m_read(PP203400_FILE));if($c!=='')return $c;
    pp19950_update(PP203400_FILE,static function(array $j)use($id,$f):?array{if($f($j)!=='')return null;$j['c']['k'.bin2hex(random_bytes(5))]=$id;return $j;});
    return $f(pp1881m_read(PP203400_FILE));
}
function pp203400_place(string $code): int {return preg_match('/^k[a-f0-9]{10}$/D',$code)?(int)(pp1881m_read(PP203400_FILE)['c'][$code]??0):0;}
/** One answer. false = unknown code, wrong number or too many at once. */
function pp203400_vote(string $code,int $n,DateTimeImmutable $now): bool {
    $id=pp203400_place($code);if($id<1||$n<1||$n>5)return false;
    return pp19950_update(PP203400_FILE,static function(array $j)use($id,$n,$now):?array{
        $day=$now->format('Y-m-d');$slot=intdiv($now->getTimestamp(),600);
        $w=(array)($j['w'][$id]??[0,0]);if((int)$w[0]!==$slot)$w=[$slot,0];
        $D=(array)($j['d'][$id]??[]);$v=array_pad(array_map('intval',(array)($D[$day]??[])),5,0);
        if($w[1]>=PP203400_SLOT||array_sum($v)>=PP203400_DAY)return null;
        $w[1]++;$v[$n-1]++;$D[$day]=$v;ksort($D);$j['w'][$id]=$w;$j['d'][$id]=array_slice($D,-400,null,true);return $j;});
}
/** Answers of these pizzerias since $from: id => [n1,…,n5], only those that have any. */
function pp203400_votes(array $ids,string $from): array {
    $o=[];foreach((array)(pp1881m_read(PP203400_FILE)['d']??[]) as $id=>$D)if(in_array((int)$id,$ids,true)){
        $s=[0,0,0,0,0];foreach((array)$D as $d=>$v)if((string)$d>=$from)foreach([0,1,2,3,4] as $i)$s[$i]+=(int)($v[$i]??0);
        if(array_sum($s))$o[(int)$id]=$s;}
    uasort($o,static fn($a,$b)=>array_sum($b)<=>array_sum($a));return $o;
}
function pp203400_avg(array $s): float {$t=0;foreach($s as $i=>$n)$t+=($i+1)*$n;return $t/max(1,array_sum($s));}
/** One pizzeria: name, number of answers, average and the coloured bar. $small = plain text under it. */
function pp203400_bar(int $id,array $s,string $small,callable $nameOf,callable $chip): string {
    $n=array_sum($s);$o='<li><div class="n34">'.$chip($id).'<b>'.pp203400_e($nameOf($id)).'</b><span>'.($n===1?'1 vastus':$n.' vastust').'</span></div><strong>'.number_format(pp203400_avg($s),1,',','').'</strong>'
        .'<svg viewBox="0 0 100 8" preserveAspectRatio="none" role="img" aria-label="'.pp203400_e(implode(', ',array_map(static fn($i)=>PP203400_FACE[$i+1].' '.$s[$i],[4,3,2,1,0]))).'">';
    $x=0;foreach([4,3,2,1,0] as $i){$w=100*$s[$i]/$n;if($w>0)$o.='<rect class="v'.($i+1).'" x="'.round($x,2).'" y="0" width="'.round($w,2).'" height="8"/>';$x+=$w;}
    return $o.'</svg>'.($small!==''?'<small>'.pp203400_e($small).'</small>':'').'</li>';
}
/** The report: under the sticker and as a row in Aruanne. '' when nobody has answered and $empty is not asked for. */
function pp203400_report(array $ids,callable $nameOf,callable $chip,DateTimeImmutable $now,bool $empty): string {
    $R=pp203400_votes($ids,$now->modify('-29 days')->format('Y-m-d'));if(!$R&&!$empty)return '';
    $o='<section class="panel wide ky34 noprint" id="maitse34"><header><h2>'.pp1895_ico('star').'Kuidas maitses</h2><p>Karbi QR-kood, viimased 30 päeva</p></header>';
    if(!$R)return $o.'<p class="empty">Vastuseid pole veel. Need tulevad siia, kui kleebised on karpidel.</p></section>';
    $o.='<ul>';
    foreach($R as $id=>$s)$o.=pp203400_bar($id,$s,'Halb või nii ja naa: '.($s[0]+$s[1]),$nameOf,$chip);
    return $o.'</ul><p class="hint30">5 on väga hea, 1 on halb. Üks inimene võib vastata mitu korda.'.(max(array_map('array_sum',$R))<10?' Alla 10 vastuse põhjal järeldusi veel ära tee.':'').'</p></section>';
}

/* ---------------- 72: the menu ---------------- */

/** Beer, cider and wine stay out: a leaflet is advertising. By the word and by the mark in our list of the website. */
function pp203400_alcohol(string $name,string $group=''): bool {
    static $a=null;if($a===null){$a=[];foreach(pp20500_data()['food']??[] as $f)if(!empty($f[6]))$a[pp203000_key((string)$f[2])]=true;}
    return isset($a[pp203000_key($name)])||(bool)preg_match('/õlu|\bbeer\b|siider|cider|\bvein|\bwine\b|prosecco|\bgin\b|viin\b|long drink|alkohol(?!ivaba)|\ble coq (?:premium|pils)|\bsaku (?:originaal|kuld|rock)|heineken|corona/iu',$name.' '.$group);
}
function pp203400_eur(?int $c): string {return $c===null?'':number_format($c/100,2,',','').' €';}
/** Lines of the menu: ['h'|'p'|'x', name, text, cents, photo]. h = heading, p = pizza, x = the rest (one line). */
function pp203400_lines(array $d,string $brand,bool $extra): array {
    $L=[['h','Pitsad','',null,'']];
    foreach($d['pizzas'] as $p)$L[]=['p',(string)$p['n'],!empty($p['hh'])?'Kaks pitsat, üks kummalegi poolele':implode(', ',(array)$p['t']).((int)$p['free']>0?($p['t']?', ':'').(int)$p['free'].' lisandit sinu valikul':''),$p['c'],pp203000_photo((string)$p['n'],[$brand])];
    if($extra)foreach($d['groups'] as $g){$I=array_values(array_filter($g['items'],static fn($x)=>!pp203400_alcohol((string)$x['n'],(string)$g['n'])));
        if($I){$L[]=['h',(string)$g['n'],'',null,''];foreach($I as $x)$L[]=['x',(string)$x['n'],'',$x['c'],''];}}
    return $L;
}
const PP203400_U=['h'=>.8,'p'=>1.0,'x'=>.45];
/**
 * Fills $cols columns of $mm millimetres one after another, keeps the order. Returns [row height in half millimetres, columns] or
 * null when a row would be lower than $min. A heading never stays alone at the end of a column.
 */
function pp203400_pack(array $L,int $cols,float $mm,float $min,float $max): ?array {
    for($h=$max;$h>=$min-.01;$h-=.5)foreach([true,false] as $keep){ // $keep: a group that fits into one column is not cut
        $C=[[]];$y=0.0;$n=count($L);$ok=true;
        for($i=0;$i<$n;$i++){$u=PP203400_U[$L[$i][0]]*$h;$need=$u+($L[$i][0]==='h'&&$i+1<$n?PP203400_U[$L[$i+1][0]]*$h:0);
            if($keep&&$L[$i][0]==='h'){$g=$u;for($k=$i+1;$k<$n&&$L[$k][0]!=='h';$k++)$g+=PP203400_U[$L[$k][0]]*$h;if($g<=$mm)$need=$g;}
            if($y+$need>$mm&&$y>0){if(count($C)===$cols){$ok=false;break;}$C[]=[];$y=0.0;}
            $C[count($C)-1][]=$L[$i];$y+=$u;}
        if($ok)return [(int)round($h*2),array_pad($C,$cols,[])];
    }
    return null;
}
function pp203400_col(array $c,bool $photo): string {
    $e='pp203400_e';$o='<div class="c34">';
    foreach($c as $x){
        if($x[0]==='h')$o.='<h3>'.$e($x[1]).'</h3>';
        else $o.='<div class="'.$x[0].'34">'.($x[0]==='p'&&$photo?($x[4]!==''?'<img src="'.$e($x[4]).'" alt="">':'<i aria-hidden="true"></i>'):'').'<div><b>'.$e($x[1]).'</b>'.($x[2]!==''?'<p'.(mb_strlen($x[2],'UTF-8')>64?' class="l34"':'').'>'.$e($x[2]).'</p>':'').'</div><strong>'.pp203400_eur($x[3]).'</strong></div>';}
    return $o.'</div>';
}
/** What both menus need: name, address, phone, QR and the menu of the pizzeria; d = null when the site has not answered. */
function pp203400_place_data(int $id,callable $nameOf,int $now): array {
    $br=pp1848_brand($id);$list=pp19880_list($br,$now);$site='';if(function_exists('pp1815_upstream_list'))foreach(pp1815_upstream_list() as $l)if(is_array($l)&&(int)($l['id']??0)===$id)$site=(string)($l['name']??'');
    $slug=pp19880_match([$site,$nameOf($id)],$list,$br==='pappa');$m=$slug!==null?pp19880_menu($br,$slug,$now):null;$c=pp1883_site_contacts()[(string)$id]??[];require_once __DIR__.'/hoia-v214100.php';
    return ['br'=>$br,'brand'=>$br==='pappa'?'Pappa Pizza':'Peetri Pizza','name'=>$nameOf($id),'site'=>$br==='pappa'?'pappapizza.ee':'peetripizza.ee','url'=>PP19880_SITES[$br].($slug!==null?'/pizzeria/'.$slug:''),
        'logo'=>'../assets/reel-v1883/'.($br==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png'),'addr'=>pp1883_address((string)($c['address']??'')),'phone'=>pp214100_phone($id,(string)($c['phone']??'')),'d'=>$m['d']??null,'at'=>(int)($m['at']??0)];
}
function pp203400_foot(array $P,DateTimeZone $tz): string {
    return 'Hind on väikseima suuruse hind, seisuga '.(new DateTimeImmutable('@'.$P['at']))->setTimezone($tz)->format('j.m.Y').'. Valik ja hinnad võivad muutuda. Allergeenide kohta küsi meilt.';
}
function pp203400_menu(array $P,bool $extra,DateTimeZone $tz): string {
    $e='pp203400_e';$L=pp203400_lines($P['d'],$P['br'],$extra);$K=pp203400_pack($L,4,234,10,17);$cut=false;
    if(!$K&&$extra){$K=pp203400_pack(pp203400_lines($P['d'],$P['br'],false),4,234,8.5,17);$cut=true;}
    if(!$K)return '<p class="empty">Menüü ei mahu ühele lehele.</p>';
    [$h,$C]=$K;$o=$cut?'<p class="msg bad noprint">Joogid ja muu ei mahtunud lehele. Siin on ainult pitsad.</p>':'';
    foreach([[0,1],[2,3]] as $k=>[$a,$b]){
        if($k&&!$C[$a])break;
        $o.='<article class="sh34 mn34 '.$P['br'].'34 h34-'.$h.'"><header><img src="'.$P['logo'].'" alt="'.$P['brand'].'"><div><h2>Menüü</h2><p>'.$e($P['name']).'</p></div>'.($k?'':'<div class="q34">'.pp1865_qr_svg($P['url'],'QR: '.$P['site']).'</div>').'</header>'
            .'<div class="cs34">'.pp203400_col($C[$a],true).pp203400_col($C[$b],true).'</div><footer><b>'.$e(implode(' · ',array_filter([$P['addr'],$P['phone'],$P['site']]))).'</b><small>'.pp203400_foot($P,$tz).'</small></footer></article>';}
    return $o;
}
function pp203400_fold(array $P,bool $extra,DateTimeZone $tz): string {
    $e='pp203400_e';$K=pp203400_pack(pp203400_lines($P['d'],$P['br'],$extra),4,190,8.5,14);$cut=false;
    if(!$K&&$extra){$K=pp203400_pack(pp203400_lines($P['d'],$P['br'],false),4,190,7.5,14);$cut=true;}
    if(!$K)return '<p class="empty">Menüü ei mahu voldikule.</p>';
    [$h,$C]=$K;$pic='';foreach(['Pepperoni','Margherita'] as $n)if($pic===''&&function_exists('pp203700_pizzas')&&($x43=pp203700_pizzas($P['br'])[$n][2]??'')!=='')$pic='../assets/reklaam-v203700/'.$x43.'.webp'; // v20.45: cut out, no white square on the cover
    foreach(['Pepperoni','Margherita'] as $n)if($pic==='')$pic=pp203000_photo($n,[$P['br']]);
    if($pic==='')foreach($P['d']['pizzas'] as $p)if(($pic=pp203000_photo((string)$p['n'],[$P['br']]))!=='')break;
    $c=static fn(array $x):string=>'<div class="fp34">'.pp203400_col($x,false).'</div>';
    $o=$cut?'<p class="msg bad noprint">Joogid ja muu ei mahtunud voldikule. Siin on ainult pitsad.</p>':'';
    // outside, left to right: the flap that folds in (4th column of the menu), the back, the cover
    $o.='<article class="sh34 fo34 '.$P['br'].'34 h34-'.$h.'">'.$c($C[3])
        .'<div class="fp34 bk34"><img src="'.$P['logo'].'" alt="'.$P['brand'].'"><h3>'.$e($P['name']).'</h3><p>'.$e($P['addr']).'</p><p class="ph34">'.$e($P['phone']).'</p><div class="q34">'.pp1865_qr_svg($P['url'],'QR: '.$P['site']).'</div><b>'.$P['site'].'</b><small>'.pp203400_foot($P,$tz).'</small></div>'
        .'<div class="fp34 cv34"><img class="lg34" src="'.$P['logo'].'" alt="'.$P['brand'].'">'.($pic!==''?'<img class="pz34" src="'.$e($pic).'" alt="">':'').'<h2>Menüü</h2><p>'.$e($P['name']).'</p></div></article>';
    return $o.'<article class="sh34 fo34 '.$P['br'].'34 h34-'.$h.'">'.$c($C[0]).$c($C[1]).$c($C[2]).'</article>';
}

/* ---------------- 70: the bonus poster ---------------- */

/** A pizza cut into ten: nine slices there, the tenth is still to come. */
function pp203400_pizza(): string {
    $o='<svg class="ten34" viewBox="-105 -105 210 210" role="img" aria-label="10 lõiku on üks pitsa"><defs><clipPath id="c34"><circle r="100"/></clipPath></defs><circle r="103" fill="#fff"/><image href="../assets/bonus-pizza-v19620.webp" x="-105" y="-105" width="210" height="210" clip-path="url(#c34)" preserveAspectRatio="xMidYMid slice"/>';
    for($i=0;$i<10;$i++){$a=deg2rad($i*36-90);$o.='<path d="M0 0L'.round(104*cos($a),2).' '.round(104*sin($a),2).'" stroke="#fff" stroke-width="3"/>';}
    return $o.'</svg>';
}
function pp203400_bonus(bool $small): string {
    $one=static fn(string $cls):string=>'<div class="'.$cls.'"><img class="lg34" src="../assets/reel-v1883/peetri-logo-green.png" alt="Peetri Pizza"><h2>10 lõiku = 1 pitsa tasuta</h2>'.pp203400_pizza()
        .'<ol><li><b>Liitu</b> lehel peetripizza.ee</li><li><b>Näita</b> pitseerias oma QR-koodi</li><li><b>Kogu</b> 10 lõiku ja saad suure õhukese pitsa tasuta</li></ol>'
        .'<footer><p>Suur pitsa annab 1 lõigu, väike pool lõiku.</p><div class="q34">'.pp1865_qr_svg('https://peetripizza.ee','QR: peetripizza.ee').'</div></footer></div>';
    return $small?'<article class="sh34 bl34">'.str_repeat($one('bo34 sm34'),4).'</article>':'<article class="sh34 bp34">'.$one('bo34').'</article>';
}

/* ---------------- 69: stickers ---------------- */

/** 24 labels of 70 × 37 mm on one A4, the usual label sheet. */
function pp203400_labels(int $id): string {
    $c=pp203400_code($id);$base=pp1929_base_url();if($c===''||$base==='')return '<p class="empty">QR-koodi ei õnnestunud teha. Proovi uuesti.</p>';
    $x='<div class="lb34"><div class="q34">'.pp1865_qr_svg($base.'/k.php?c='.$c,'QR: küsitlus').'</div><p><b>Kuidas maitses?</b>Üks puudutus ja valmis.<small>Понравилось?<br>How was it?</small></p></div>';
    return '<article class="sh34 ls34 '.(pp1848_brand($id)==='pappa'?'pappa34':'peetri34').'">'.str_repeat($x,24).'</article>';
}

/* ---------------- the page ---------------- */

/** $c: ids, nameOf, brandChip, boss, now (DateTimeImmutable), tz, get */
function pp203400_page(array $c): string {
    if(($c['get']['osa']??'')==='tellimus'&&$c['boss'])return pp205300_order_page($c); // v20.53 (208)
    $e='pp203400_e';$g=$c['get'];$ids=array_map('intval',$c['ids']);$osa=is_string($g['osa']??null)&&isset(PP203400_OSA[$g['osa']])?$g['osa']:'menuu';
    if($osa==='boonus'&&pp211700_only($ids)==='pappa')$osa='menuu'; // v21.0.17: the bonus is only at Peetri Pizza
    $id=is_string($g['id']??null)&&in_array((int)$g['id'],$ids,true)?(int)$g['id']:(in_array(47,$ids,true)?47:(int)($ids[0]??0));
    $extra=($g['lisa']??'1')!=='0';$small=($g['suurus']??'')==='vaike';$now=$c['now']->getTimestamp();
    $q=static fn(array $x):string=>'?'.$e(http_build_query(array_filter(['v'=>'trykised']+$x+['osa'=>$osa,'id'=>$id],static fn($v)=>$v!==''))).'#valik64'; // v20.64: the page opens at the chosen sheet
    $o=pp19950_tabs('trykised',(bool)$c['boss']);
    $o.=pp204500_old_box($c); // v20.45 (125)
    $o.='<section class="panel wide tr34 noprint" id="tr34" data-osa="'.$osa.'" data-id="'.$id.'" data-lisa="'.($extra?'1':'0').'" data-csrf="'.$e($c['csrf']).'"><header><h2>'.pp1895_ico('pizza').'Trükised</h2>'.($c['boss']?'<a class="sec34 te53" href="?v=trykised&amp;osa=tellimus">Tellimus trükikojale</a>':'').'</header>';
    $o.=pp204000_pick($osa,$osa==='varvi'&&($g['brand']??'')==='pappa'?'pappa':($id>0?pp1848_brand($id):'peetri'),static fn(string $k):string=>$q(['osa'=>$k])); // v20.64: pictures instead of words
    if($id<1)return $o.'<p class="empty">Pitseeriaid pole.</p></section>';
    if($osa!=='boonus'&&$osa!=='varvi'&&count($ids)>1){
        $o.='<form method="get" action="#valik64"><input type="hidden" name="v" value="trykised"><input type="hidden" name="osa" value="'.$osa.'">'.($extra?'':'<input type="hidden" name="lisa" value="0">').'<label>Pitseeria<select name="id">';
        foreach($ids as $i)$o.='<option value="'.$i.'"'.($i===$id?' selected':'').'>'.$e(($c['nameOf'])($i)).'</option>';$o.='</select></label><button type="submit" class="sec34">Näita</button></form>';}
    $sheet='';$tip='';$ready=true;
    if($osa==='menuu'||$osa==='voldik'){
        $P=pp203400_place_data($id,$c['nameOf'],$now);
        $o.='<nav class="seg34 two34" aria-label="Sisu"><a href="'.$q([]).'"'.($extra?' aria-current="true"':'').'>Kogu menüü</a><a href="'.$q(['lisa'=>'0']).'"'.($extra?'':' aria-current="true"').'>Ainult pitsad</a></nav>';
        if(!$P['d']){$ready=false;$sheet='<section class="panel wide"><p class="empty">Selle pitseeria menüüd ei saanud kodulehelt lugeda. Proovi 5 minuti pärast uuesti.</p></section>';}
        else $sheet=$osa==='menuu'?pp203400_menu($P,$extra,$c['tz']):pp203400_fold($P,$extra,$c['tz']);
        $tip=($osa==='menuu'?'Prindi mõlemale poole, pööra pikast servast.':'Prindi mõlemale poole, pööra lühikesest servast ja murra kolmeks.').' Hinnad ja koostis tulevad selle pitseeria kodulehelt. Alkoholi trükisele ei panda.';
    }elseif($osa==='suur'){ // v20.61 (246)
        $P=pp203400_place_data($id,$c['nameOf'],$now);$two=($g['lehti']??'')==='2';
        $o.='<nav class="seg34 two34" aria-label="Lehti"><a href="'.$q([]).'"'.($two?'':' aria-current="true"').'>Üks leht</a><a href="'.$q(['lehti'=>'2']).'"'.($two?' aria-current="true"':'').'>Kaks lehte, suurem kiri</a></nav>';
        $sheet=$P['d']?pp206100_big($P,$two?2:1,$c['tz']):'';$ready=$sheet!=='';if(!$ready)$sheet='<section class="panel wide"><p class="empty">Selle pitseeria menüüd ei saanud kodulehelt lugeda. Proovi 5 minuti pärast uuesti.</p></section>';
        $tip='A3, saali seinale. Ainult pitsad ja hinnad selle pitseeria kodulehelt, koostis avaneb QR-ist.';
    }elseif($osa==='kalender'){ // v20.74 (290)
        $y71=pp207400_cal_year($g,$c['now']);$t71=(int)$c['now']->format('Y');$o.='<nav class="seg34 two34" aria-label="Aasta">';foreach([$t71,$t71+1] as $a)$o.='<a href="'.$q(['aasta'=>(string)$a]).'"'.($a===$y71?' aria-current="true"':'').'>'.$a.'</a>';$o.='</nav>';
        $sheet=pp207400_calendar($id,pp1848_brand($id),($c['nameOf'])($id),$y71,$c['now']);$tip='A3, köögi seinale: pühad, taigna tellimise päevad ja selle pitseeria kampaaniate algus. Uus kampaania tuleb lehele ise, prindi siis uuesti.';
    }elseif($osa==='boonus'){
        $o.='<nav class="seg34 two34" aria-label="Suurus"><a href="'.$q([]).'"'.($small?'':' aria-current="true"').'>Plakat A4</a><a href="'.$q(['suurus'=>'vaike']).'"'.($small?' aria-current="true"':'').'>Leht karpi (4 tk)</a></nav>';
        $sheet=pp203400_bonus($small);$tip='Ainult Peetri Pizza: programm on lehel peetripizza.ee. '.($small?'Lõika leht neljaks.':'Riputa uksele või kassa juurde.');
    }elseif($osa==='laud'){ // v20.39
        if($c['boss'])$o.=pp219200_form((string)$c['csrf'],$id,in_array($g['ok92']??'',['1','viga'],true)?(string)$g['ok92']:''); // v21.0.92 (301)
        $sheet=pp203900_cards($id);$n9=pp203900_opens($id,$c['now']->modify('-29 days')->format('Y-m-d'));$ready=$sheet!=='';
        $tip='Lõika leht neljaks (A6) ja pane laudadele. Menüü on eesti, vene ja inglise keeles, hinnad tulevad ise kodulehelt.'.($ready?' 30 päevaga avatud: '.$n9.'.</p><p class="hint30"><a href="../m.php?c='.pp203900_code($id).'&amp;eel=1" target="_blank" rel="noopener">Vaata, mida klient näeb</a>.':'');
    }elseif($osa==='ajad'){
        $P=pp203400_place_data($id,$c['nameOf'],$now);$sheet=pp203900_hours_sheet($id,$P,$c['now']);$ready=$sheet!=='';if(!$ready)$sheet='<section class="panel wide"><p class="empty">Selle pitseeria lahtiolekuaegu ei saanud kodulehelt lugeda. Proovi 5 minuti pärast uuesti.</p></section>';
        $ok9=(string)(is_string($g['ok39']??null)?$g['ok39']:'');$m9=['1'=>'Salvestatud.','aeg'=>'Salvestatud, aga ühel pühal oli kellaaeg poolik. Seal jäi nii, nagu enne oli.','viga'=>'Ei salvestunud. Proovi uuesti.'][$ok9]??'';
        if($m9!=='')$o.='<p class="msg'.($ok9==='1'?'':' bad').'" role="status">'.$m9.'</p>';if($c['boss'])$o.=pp203900_hours_form($id,(string)$c['csrf'],$c['now'],count($ids));
        $tip='Tavalised ajad tulevad kodulehelt. Pühade ajad paned siin.';
    }elseif($osa==='varvi'){
        $e9=$small;$br9=($g['brand']??'')==='pappa'?'pappa':'peetri';$o.='<nav class="seg34 two34" aria-label="Leht"><a href="'.$q(['brand'=>$br9]).'"'.($e9?'':' aria-current="true"').'>Värvi ja loe</a><a href="'.$q(['suurus'=>'vaike','brand'=>$br9]).'"'.($e9?' aria-current="true"':'').'>Oma pitsa</a></nav>'
            .'<nav class="seg34 two34" aria-label="Bränd"><a href="'.$q(['suurus'=>$e9?'vaike':'']).'"'.($br9==='pappa'?'':' aria-current="true"').'>Peetri Pizza</a><a href="'.$q(['suurus'=>$e9?'vaike':'','brand'=>'pappa']).'"'.($br9==='pappa'?' aria-current="true"':'').'>Pappa Pizza</a></nav>';
        $sheet=pp203900_colour($e9,$br9);$tip='Must-valge printer sobib. Vastused on lehe all tagurpidi.';
    }elseif($osa==='pitser'){ // v20.45 (128)
        $sheet=pp204500_seal($id);$tip='Kleebisepaber 70 × 37 mm, 24 tükki lehel. Pane kleebis üle karbi serva, pool kaanele ja pool küljele.';
    }elseif($osa==='silt'){ // v20.45 (132)
        $o.=pp204500_sign_form($id,$g);$sheet=pp204500_sign($id,$g);$tip='Kui jätad kellaaja tühjaks, jääb lehele joon ja aja saab kirjutada markeriga. Kodulehel ja köögis ei muutu midagi.';
    }elseif($osa==='top3'){ // v20.49 (159)
        $P=pp203400_place_data($id,$c['nameOf'],$now);$sheet=pp204900_top_sheet($P,pp204900_top3($id,$P['br'],(array)($P['d']['pizzas']??[]),$c['now']));$ready=$sheet!=='';
        if(!$ready)$sheet='<section class="panel wide"><p class="empty">Müüki on veel vähe. Plakat tuleb siia, kui pitseeria on töötanud vähemalt 7 päeva.</p></section>';
        $tip='Selle pitseeria eelmise kuu kolm enim müüdud pitsat. Uus plakat on valmis iga kuu 1. päeval. Ekraanile saad sama lisada osast Ekraanid.';
    }elseif($osa==='aitah'){ // v20.49 (162)
        $P=pp203400_place_data($id,$c['nameOf'],$now);$a49=pp204900_thanks_args($id,$g,$c['now']);$o.=pp204900_thanks_form($id,$a49);$sheet=pp204900_thanks_sheet($id,$P,$a49,$c['now']);$ready=$sheet!=='';
        if(!$ready)$sheet='<section class="panel wide"><p class="empty">Selle aja kohta OS-is andmeid pole. Kirjuta oma arv.</p></section>';
        $tip='OS loeb pitsad oma andmetest ja ümardab alla. Kui tead täpset arvu ka varasema aja kohta, kirjuta see lahtrisse „Oma arv”.';
    }elseif($osa==='retseptid'){ // v20.49 (165)
        $P=pp203400_place_data($id,$c['nameOf'],$now);[$x49,$sheet,$tip,$ready]=pp204900_wall_page($P,$g,(bool)$c['boss'],$q,$c['now']);$o.=$x49;
    }else{
        $sheet=pp203400_labels($id);$tip='Kleebisepaber 70 × 37 mm, 24 tükki lehel. Igal pitseerial on oma kood.';
    }
    $o.='<p class="hint30">'.$tip.' Prindi 100% suuruses, ilma veeristeta.</p>'.($ready?'<button type="button" class="btn30" data-pp1869-print>Prindi või salvesta PDF</button><button type="button" class="sec34 tk43b" id="tk43">Fail trükikojale</button><p class="hint30" id="ts43" role="status">Trükikoja fail on PDF, 3 mm varu ja lõikemärkidega.</p>':'').'</section>';
    if($osa==='kleebis')$o.=pp203400_report($ids,$c['nameOf'],$c['brandChip'],$c['now'],true);
    return $o.'<div class="pv34 '.$osa.'34">'.$sheet.'</div>';
}
