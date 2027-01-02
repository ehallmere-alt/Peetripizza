<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.95 — Robinsoni OS → Pitseeriad → Kampaaniad (owner 24.12 «В админку добавь акции, реклама, создание новых точек»).
 *  Kampaaniad: what is offered, at which pizzerias, from–to; one tap sends it to the kitchens as a task (Köögile → Ülesanded);
 *    result = the same pizzerias on the same weekdays just before.
 *  Reklaam: from one campaign a ready post per brand, an A4 poster with a QR code to the site, and the filled-in «Video».
 * NOTHING is sent to peetripizza.ee / pappapizza.ee: the price on the site is changed only by Peetri Pizza, and the page says so.
 * Only the owner writes; a Juhataja sees the campaigns of his own pizzerias, without the ad cost. No customer data.
 * Data: private_data/os-kampaaniad-v19950.json. New pizzerias: auth/os-avamine-v19950.php.
 */
require_once __DIR__.'/os-menuu-v19880.php';require_once __DIR__.'/os-aktsioon-v203000.php';
require_once __DIR__.'/os-qr-v19960.php';require_once __DIR__.'/os-omahind-v19960.php'; // v19.96: QR openings, Omahind
require_once __DIR__.'/os-valmis-v205300.php';require_once __DIR__.'/os-tellimus-v205300.php'; // v20.53: is it ready (206), order for a print shop (208)
require_once __DIR__.'/os-reklaam-v203700.php'; // v20.37: Tee reklaam, Plaan, Pühad
const PP19950_MAX=200;
const PP19950_OK=['saved'=>'Kampaania salvestatud.','nosend'=>'Kampaania salvestatud, aga köökidele saatmine ei õnnestunud. Vajuta „Muuda” ja saada uuesti.','old'=>'Kampaania salvestatud. Köökides on veel vana tekst: vajuta „Muuda” ja märgi „Saada köökidele uuesti”.','draft'=>'Mustand salvestatud. Seda näed ainult sina.','sent'=>'Kampaania salvestatud. Köögid näevad seda ülesandena 2 minuti jooksul.','del'=>'Kampaania kustutatud.',
    'bad'=>'Kirjuta nimi ja mida pakume, vali kuupäevad ja vähemalt üks pitseeria.','dates'=>'Lõpp ei saa olla enne algust.','long'=>'Kampaania võib kesta kuni 92 päeva.','hours'=>'Kirjuta mõlemad kellaajad ja „kuni” hiljem kui „alates”. Kampaaniat ei salvestatud.','wdays'=>'Valitud nädalapäevi selles vahemikus ei ole. Muuda päevi või kuupäevi.','fail'=>'Ei saanud salvestada (private_data).',
    'oh'=>'Hinnad salvestatud.','ohbad'=>'Salvestatud, aga mõni number oli vigane ja jäi endiseks. Kirjuta näiteks 8,45.'];

function pp19950_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp19950_date_ok(string $d): bool {return (bool)preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$d,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]);}
function pp19950_text(mixed $v,int $max,bool $lines=false): string {
    if(!is_string($v))return '';
    if(!$lines)return pp1881m_text($v,$max);
    $o=[];foreach(preg_split('/\R/u',$v)?:[] as $l){$l=pp1881m_text($l,$max);if($l!=='')$o[]=$l;}
    return mb_substr(implode("\n",array_slice($o,0,6)),0,$max,'UTF-8');
}
/** Read, change and write one of our JSON files under a lock. $fn(array): ?array, null = leave as it is. */
function pp19950_update(string $name,callable $fn): bool {
    $f=pp1881m_file($name);$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $l=@fopen($f.'.lock','c');if(!$l||!flock($l,LOCK_EX))return false;
    require_once __DIR__.'/kirjuta-v214200.php';
    try{if(!pp214700_aside($f)||(is_file($f)&&(int)@filesize($f)>8000000))return false; // v21.0.53: a damaged file is put aside, a file too big to read is never replaced by an empty one
        $j=$fn(pp1881m_read($name));return $j!==null&&pp1881m_write($name,$j);}finally{flock($l,LOCK_UN);fclose($l);}
}

/** All campaigns, newest start first: id => ['t','d','p','was','from','to','ids','pic','cost','task','at'] */
function pp19950_all(): array {
    $o=[];
    foreach((array)(pp1881m_read('os-kampaaniad-v19950.json')['k']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id)||!pp19950_date_ok((string)($r['from']??''))||!pp19950_date_ok((string)($r['to']??'')))continue;
        $o[(string)$id]=['t'=>(string)($r['t']??''),'d'=>(string)($r['d']??''),'p'=>(string)($r['p']??''),'was'=>(string)($r['was']??''),'from'=>$r['from'],'to'=>$r['to'],
            'ids'=>array_values(array_map('intval',(array)($r['ids']??[]))),'pic'=>(string)($r['pic']??''),'cost'=>max(0,(int)($r['cost']??0)),'task'=>(string)($r['task']??''),'at'=>(int)($r['at']??0),'rc'=>(string)($r['rc']??'')]+pp203000_k_fields($r); // v20.30: days, hours, draft, product
    }
    uasort($o,static fn($a,$b)=>[$b['from'],$b['at']]<=>[$a['from'],$a['at']]);
    return $o;
}
/** Only the pizzerias this login sees; a campaign with none of them is left out. */
function pp19950_visible(array $scope,bool $drafts=false): array {
    $scope=array_map('intval',$scope);$o=[];
    foreach(pp19950_all() as $id=>$r){if(!$drafts&&!empty($r['dr']))continue; // v20.30 (8): a draft is only for the owner
        $r['ids']=array_values(array_intersect($r['ids'],$scope));if($r['ids'])$o[(string)$id]=$r;}
    return $o;
}
function pp19950_state(array $r,string $today): string {if(!empty($r['dr']))return 'mustand';return $today<$r['from']?'tulemas':($today>$r['to']?'labi':'kaib');}
/** «6,50» / «6.5 €» → «6,50 €»; other words («2 ühe hinnaga») stay. */
function pp19950_price(string $s): string {
    $s=pp1881m_text($s,24);
    return preg_match('/^(\d{1,4})(?:[.,](\d{1,2}))?\s*€?$/u',$s,$m)?$m[1].','.str_pad($m[2]??'',2,'0').' €':$s;
}
function pp19950_range(string $a,string $b): string {
    $f=static fn(string $d,bool $y):string=>(int)substr($d,8,2).'.'.substr($d,5,2).($y?'.'.substr($d,0,4):'');
    return $a===$b?$f($a,true):$f($a,substr($a,0,4)!==substr($b,0,4)).'–'.$f($b,true);
}

/** The campaign as a task of its kitchens. Returns the id of the task or ''. */
function pp19950_send(array $r): string {
    $before=pp1881m_tasks();$txt='Kampaania '.pp203000_range($r).': '.$r['t'].($r['p']!==''?' '.$r['p']:'').($r['d']!==''?'. '.str_replace("\n",' ',$r['d']):'');
    return pp1881m_task_add($txt,$r['from'],$r['ids'])?(string)(array_key_first(array_diff_key(pp1881m_tasks(),$before))??''):'';
}
/** Owner's buttons. Returns the query of the page to show next. $scope = pizzerias that may be chosen. */
function pp19950_post(array $p,array $scope): string {
    $id=(string)($p['k']??'');$all=pp19950_all();$old=$all[$id]??null;$f='os-kampaaniad-v19950.json';
    if(($p['what']??'')==='del'){
        if(!$old||empty($p['sure']))return 'v=kampaaniad';
        $ok=pp19950_update($f,static function(array $j)use($id):array{unset($j['k'][$id]);return $j;});
        if($ok&&$old['task']!=='')pp1881m_task_del($old['task']); // the kitchens must not keep a cancelled offer
        return 'v=kampaaniad&ok95='.($ok?'del':'fail');
    }
    if($id!==''&&!$old)return 'v=kampaaniad';
    $r=['t'=>pp19950_text($p['t']??'',50),'d'=>pp19950_text($p['d']??'',240,true),'p'=>pp19950_price((string)($p['p']??'')),'was'=>pp19950_price((string)($p['was']??'')),
        'from'=>(string)($p['from']??''),'to'=>(string)($p['to']??''),'ids'=>pp19860_targets($p,$scope),
        'pic'=>isset(PP1883_PIZZAS[$p['pic']??''])?(string)$p['pic']:'','cost'=>min(100000000,(int)round(100*(float)str_replace([' ',',','€'],['','.',''],(string)($p['cost']??'')))),
        'task'=>$old['task']??'','at'=>$old['at']??time(),'rc'=>is_string($p['rc']??null)&&pp19962_pick($p['rc'])?$p['rc']:'']+pp203000_k_fields($p); // v20.30
    $r['cost']=max(0,$r['cost']);
    $back='v=kampaaniad&uus=1'.($id!==''?'&k='.$id:'');
    if($r['t']===''||($r['d']===''&&$r['p']==='')||!pp19950_date_ok($r['from'])||!pp19950_date_ok($r['to'])||!$r['ids'])return $back.'&ok95=bad';
    if($r['to']<$r['from'])return $back.'&ok95=dates';
    if((new DateTimeImmutable($r['from']))->diff(new DateTimeImmutable($r['to']))->days>91)return $back.'&ok95=long';
    if(($w53=pp215300_when_bad($p,$r))!=='')return $back.'&ok95='.$w53;
    if($id==='')$id=bin2hex(random_bytes(4));
    $sent=false;$gone='';
    if(!empty($r['dr'])){$gone=$r['task'];$r['task']='';} // v20.30: back to a draft = the kitchens must not keep it
    elseif(!empty($p['kitchen'])){
        $gone=$r['task'];$t52=pp19950_send($r);$sent=$t52!=='';if($sent)$r['task']=$t52;else $gone=''; // v21.0.52: the old one goes only when the new one is there and saved
    }
    $ok=pp19950_update($f,static function(array $j)use($id,$r):?array{
        $j['k']=(array)($j['k']??[]);if(!isset($j['k'][$id])&&count($j['k'])>=PP19950_MAX)return null;$j['k'][$id]=$r;return $j;});
    if(!$ok&&$sent&&$r['task']!=='')pp1881m_task_del($r['task']);
    if($ok&&$gone!=='')pp1881m_task_del($gone);
    $txt52=static fn(array $x):string=>pp203000_range($x).'|'.$x['t'].'|'.$x['p'].'|'.$x['d'].'|'.implode(',',$x['ids']);
    $code=$sent?'sent':(!empty($r['dr'])?'draft':(!empty($p['kitchen'])?'nosend':($old&&$r['task']!==''&&isset(pp1881m_tasks()[$r['task']])&&$txt52($old)!==$txt52($r)?'old':'saved')));
    return $ok?'v=kampaaniad&k='.$id.'&ok95='.$code:$back.'&ok95=fail';
}

/**
 * Result: every finished day of the campaign against the same weekday before it, pizzeria by pizzeria. The days are moved back by
 * whole weeks, far enough not to touch the campaign itself. A day counts only when BOTH days have orders, so a pizzeria that
 * joined later or was closed does not bend the numbers. null = nothing to compare yet.
 */
function pp19950_result(array $r,array $pts,string $today): ?array {
    $a=new DateTimeImmutable($r['from'].' 12:00');$b=new DateTimeImmutable($r['to'].' 12:00');
    $shift=7*(int)ceil(((int)$a->diff($b)->days+1)/7);
    $o=['n'=>0,'m'=>0,'pn'=>0,'pm'=>0,'p'=>0,'pp'=>0,'pz'=>true,'days'=>0,'ids'=>[]];$seen=[];
    for($d=$a;$d<=$b&&$d->format('Y-m-d')<$today;$d=$d->modify('+1 day')){
        if(!pp203000_day_ok($r,$d))continue; // v20.30: only the days of the offer
        $k=$d->format('Y-m-d');$pk=$d->modify('-'.$shift.' days')->format('Y-m-d');
        foreach($r['ids'] as $id){$x=$pts[$id]['days'][$k]??null;$y=$pts[$id]['days'][$pk]??null;
            if(!is_array($x)||!is_array($y)||(int)($x['n']??0)<1||(int)($y['n']??0)<1)continue;
            $o['n']+=(int)$x['n'];$o['m']+=(int)($x['m']??0);$o['pn']+=(int)$y['n'];$o['pm']+=(int)($y['m']??0);
            $o['p']+=(int)($x['p']??0);$o['pp']+=(int)($y['p']??0);if(!isset($x['p'],$y['p']))$o['pz']=false; // v19.96: pizzas, for the profit
            $o['ids'][$id]=true;$seen[$k]=true;}
    }
    $o['days']=count($seen);$o['ids']=count($o['ids']);
    return $o['days']?$o:null;
}
function pp19950_result_html(array $r,array $pts,string $today,bool $boss): string {
    $x=pp19950_result($r,$pts,$today);
    if(!$x)return '<p class="empty">'.($today<=$r['from']?'Tulemus tuleb päev pärast algust.':'Võrdluseks pole veel piisavalt andmeid.').'</p>';
    $diff=$x['m']-$x['pm'];$sg=$diff>=0?'+':'−';
    $nb11=static fn(int $v):string=>str_replace(' ',"\u{a0}",pp208000_eur($v)); // v21.1.2: a sum is never broken in two lines
    $o='<dl class="res95"><div><dt>Käive</dt><dd>'.$nb11($x['m']).' '.pp1861_delta($x['m'],$x['pm']).'</dd><small>enne '.$nb11($x['pm']).'</small></div>'
        .'<div><dt>Tellimusi</dt><dd>'.pp203000_n((int)$x['n']).' '.pp1861_delta($x['n'],$x['pn']).'</dd><small>enne '.pp203000_n((int)$x['pn']).'</small></div>'
        .'<div><dt>Käibe muutus</dt><dd>'.$sg.$nb11(abs($diff)).'</dd>'.($boss&&$r['cost']?'<small>reklaam maksis '.pp1861_eur($r['cost']).'</small>':'').'</div></dl>';
    return $o.'<p class="hint95">Võrreldud samade nädalapäevadega enne kampaaniat: '.$x['days'].' '.($x['days']===1?'päev':'päeva').', '.$x['ids'].' '.($x['ids']===1?'pitseeria':'pitseeriat').'. Ilm ja pühad mõjutavad ka.</p>';
}

/* ---------------- Reklaam ---------------- */

/** Pizzerias of the campaign by the SITE they are ordered from: ['peetri'=>[ids],'pappa'=>[ids]] (empty ones left out). */
function pp19950_brands(array $ids): array {$o=['peetri'=>[],'pappa'=>[]];foreach($ids as $id)$o[pp1848_brand((int)$id)][]=(int)$id;return array_filter($o);}
/** [address to show, address of the link]: one pizzeria → its own page on the site when we know it, else the front page. */
function pp19950_url(array $ids,callable $nameOf,int $now): array {
    $id=(int)($ids[0]??0);$site=pp19900_site_brand($id);$base=pp19900_site_url($id);$url=$base;
    if(count($ids)===1){try{$slug=pp19880_match([$nameOf($id)],pp19880_list($site,$now),$site==='pappa');if($slug!==null)$url=$base.'/pizzeria/'.$slug;}catch(Throwable $e){}}
    return [$site==='pappa'?'pappapizza.ee':'peetripizza.ee',$url];
}
function pp19950_post_text(array $r,string $brand,array $ids,callable $nameOf,string $url): string {
    $c=pp1883_site_contacts();$L=['🍕 '.$r['t']];
    if($r['d']!=='')$L[]=$r['d'];
    if($r['p']!=='')$L[]="\nHind: ".$r['p'].($r['was']!==''?' (tavaliselt '.$r['was'].')':'');
    $L[]=($r['p']===''?"\n":'').'📅 '.pp203000_range($r)."\n";
    foreach($ids as $id){$x=$c[(string)$id]??[];$ad=pp1883_address((string)($x['address']??''));require_once __DIR__.'/hoia-v214100.php';$ph=pp214100_phone((int)$id,(string)($x['phone']??''));
        $L[]='📍 '.$nameOf($id).($ad!==''?', '.$ad:'').($ph!==''?', tel '.$ph:'');}
    $L[]="\nTelli: ".$url;$L[]=$brand==='pappa'?'#PappaPizza #pakkumine':'#PeetriPizza #pakkumine';
    return implode("\n",$L);
}
/** Offers for assets/reel-v1883.js (same fields as its own form). */
function pp19950_reel(array $r,array $ids): array {
    $pt=[];foreach(pp1883_points() as $p)$pt[(int)$p['id']]=$p;$o=[];
    foreach(array_slice($ids,0,10) as $id){$p=$pt[$id]??null;if(!$p)continue;
        $o[]=['pid'=>$id,'time'=>pp203000_range($r),'title'=>mb_strtoupper($r['t'],'UTF-8'),'desc'=>$r['d'],'p1l'=>'','p1v'=>$r['p'],'p2l'=>'','p2v'=>'','note'=>'','pizza'=>$r['pic']];}
    return ['head'=>'paev','offers'=>$o];
}

/** The A4 poster (?v=plakat&k=…&br=…). */
function pp19950_poster(array $c): string {
    $e='pp19950_e';$k=(string)($c['get']['k']??'');$r=pp19950_visible($c['ids'],!empty($c['boss']))[$k]??null;$a3=($c['get']['paber']??'')==='a3';
    if(!$r)return '<section class="panel wide"><p class="empty">Kampaaniat ei leitud.</p><p>'.pp19980_back('?v=kampaaniad','Kampaaniad').'</p></section>';
    $B=pp19950_brands($r['ids']);$br=isset($B[$c['get']['br']??''])?(string)$c['get']['br']:(string)array_key_first($B);$ids=$B[$br];
    $one=(int)($c['get']['p']??0);if(in_array($one,$ids,true))$ids=[$one];else $one=0;
    [$site,$url]=pp19950_url($ids,$c['nameOf'],(int)$c['now']);$con=pp1883_site_contacts();
    $o='<div class="bar95 noprint">'.pp19980_back('?v=kampaaniad&osa=reklaam&k='.$k,'Reklaam');
    if(count($B[$br])>1){$o.='<form method="get"><input type="hidden" name="v" value="plakat"><input type="hidden" name="k" value="'.$k.'"><input type="hidden" name="br" value="'.$br.'">'.($a3?'<input type="hidden" name="paber" value="a3">':'').'<label for="pp95">Pitseeria</label><select id="pp95" name="p"><option value="0">Kõik koos</option>';
        foreach($B[$br] as $id)$o.='<option value="'.$id.'"'.($id===$one?' selected':'').'>'.$e(($c['nameOf'])($id)).'</option>';$o.='</select><button type="submit">Näita</button></form>';}
    $q30='?v=plakat&amp;k='.$k.'&amp;br='.$br.($one?'&amp;p='.$one:'');
    $o.='<nav class="pa30" aria-label="Paber"><a href="'.$q30.'"'.($a3?'':' aria-current="true"').'>A4</a><a href="'.$q30.'&amp;paber=a3"'.($a3?' aria-current="true"':'').'>A3</a></nav>'; // v20.30 (10)
    $o.='<button type="button" class="primary" data-pp1869-print>Prindi või salvesta PDF</button></div>';
    $len=mb_strlen($r['t'],'UTF-8');$w30=max(array_map(static fn($w)=>mb_strlen($w,'UTF-8'),preg_split('/[\s\-]+/u',$r['t'])?:['']));$w30=$w30>18?' w30 x30':($w30>12?' w30':''); // v20.30: a long word is made smaller, not broken
    $o.='<article class="pl95 '.$br.'95"><img class="lg95" src="../assets/reel-v1883/'.($br==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png').'" alt="'.($br==='pappa'?'Pappa Pizza':'Peetri Pizza').'">';
    $o.='<h2 class="'.($len>30?'s95':($len>16?'m95':'')).$w30.'">'.$e($r['t']).'</h2>';
    if($r['pic']!=='')$o.='<img class="pz95" src="../assets/reel-v1883/'.$r['pic'].'.webp" alt="">';
    if($r['d']!=='')$o.='<p class="d95">'.nl2br($e($r['d']),false).'</p>';
    if($r['p']!=='')$o.='<p class="pr95'.(mb_strlen($r['p'],'UTF-8')>10?' long95':'').'"><b>'.$e($r['p']).'</b>'.($r['was']!==''?'<s>'.$e($r['was']).'</s>':'').'</p>';
    $o.='<p class="dt95">'.$e(pp203000_range($r)).'</p><footer><div class="ad95">';
    if(count($ids)<=6)foreach($ids as $id){$x=$con[(string)$id]??[];$ad=pp1883_address((string)($x['address']??''));require_once __DIR__.'/hoia-v214100.php';$ph=pp214100_phone((int)$id,(string)($x['phone']??''));
        $o.='<p><b>'.$e(($c['nameOf'])($id)).'</b>'.$e(implode(' · ',array_filter([$ad,$ph]))).'</p>';}
    else $o.='<p class="many95"><b>'.$e(implode(', ',array_map($c['nameOf'],$ids))).'</b></p>';
    return $o.'</div><div class="qr95">'.pp1865_qr_svg(pp19961_link($k,$br,$one,$url),'QR: '.$site).'<b>'.$site.'</b></div></footer></article>';
}

/* ---------------- the page ---------------- */

/** Kampaaniad | Reklaam | Trükised (v20.34) | Omahind (owner only). */
function pp19950_tabs(string $on,bool $boss): string {
    return ''; // v20.60: these pages are the sub-tabs of Reklaam (pp206000_map), one strip instead of two
}

/** $c: ids, nameOf, brandChip, boss, csrf, now, tz, twoBrands, pts, get */
function pp19950_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$boss=(bool)$c['boss'];$now=(int)$c['now'];$nameOf=$c['nameOf'];
    $today=(new DateTimeImmutable('@'.$now))->setTimezone($c['tz'])->format('Y-m-d');
    $K=pp19950_visible($c['ids'],$boss);$k=(string)($g['k']??'');$r=$K[$k]??null;if(!$r)$k='';$ad=($g['osa']??'')==='reklaam';$oh=$boss&&($g['osa']??'')==='omahind';
    $hid='<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="k95">';
    $ST=['kaib'=>'Käib','mustand'=>'Mustand','tulemas'=>'Tulemas','labi'=>'Lõppenud'];
    $o=pp19950_tabs($ad?'reklaam':($oh?'omahind':''),$boss);
    $m=(string)($g['ok95']??'');if(isset(PP19950_OK[$m]))$o.='<p class="msg86'.(in_array($m,['draft','saved','sent','del','oh'],true)?' ok':'').'" role="status">'.$e(PP19950_OK[$m]).'</p>';
    if(($p41=pp204100_page($c,(string)(is_string($g['osa']??null)?$g['osa']:'')))!=='')return pp19950_tabs(($g['osa']??'')==='tulemused'?'tulemused':'',$boss).$p41; // v20.41 (109–111)
    if($oh)return pp19980_back('?v=hinnad','Hinnad').$o.pp19962_page($c).pp201000_price($c); // v20.10 (4)
    if($ad){[$h37,$only37]=pp203700_page($c,$K,$k);return $o.$h37.($only37?'':pp19950_ads($c,$K,$k,$today));} // v20.37 (85–89)

    if($boss&&!empty($g['uus'])){ // the form
        $ml=$r?'':(string)(is_string($g['mall']??null)?$g['mall']:'');
        $v=$r??pp203000_mall($ml,$today)??['t'=>'','d'=>'','p'=>'','was'=>'','from'=>$today,'to'=>(new DateTimeImmutable($today))->modify('+6 days')->format('Y-m-d'),'ids'=>[],'pic'=>'pepperoni','cost'=>0,'task'=>'','rc'=>''];
        $who=pp19860_who_html('k95',$c['ids'],$nameOf,$c['brandChip'],static fn(int $id):bool=>true,(bool)$c['twoBrands']);
        $who=str_replace('<legend>Kellele</legend>','<legend>Pitseeriad</legend>',$who);
        if($r){$who=str_replace([' value="all" checked',' value="valitud"'],[' value="all"',' value="valitud" checked'],$who);foreach($v['ids'] as $i)$who=str_replace('name="ids[]" value="'.$i.'"','name="ids[]" value="'.$i.'" checked',$who);}
        $o.='<p class="st19-backlink">'.pp19980_back('?v=kampaaniad'.($r?'&k='.$k:''),$r?(string)$r['t']:'Kampaaniad').'</p><section class="panel wide k95"><header><h2>'.($r?'Muuda kampaaniat':'Uus kampaania').'</h2></header>'.($r?'':pp203000_mall_nav($ml)).'<form method="post" class="f95">'.$hid.'<input type="hidden" name="what" value="save"><input type="hidden" name="k" value="'.$k.'">'
            .pp203000_step(1,'Mida').'<label class="w95">Nimi<input name="t" maxlength="50" required value="'.$e($v['t']).'" placeholder="Nt: Jaanuari suur pitsa"></label>'
            .'<label class="w95">Mida pakume<textarea name="d" maxlength="240" rows="3" placeholder="Nt: kõik suured õhukesed pitsad E–R 11–15">'.$e($v['d']).'</textarea></label>'.pp203000_product_form($v,$c)
            .pp203000_step(2,'Hind').'<label class="w95 pr203">Hind<input name="p" maxlength="24" value="'.$e($v['p']).'" placeholder="Nt: 7,90"></label>'
            .pp203000_step(3,'Millal').'<label>Algus<input type="date" name="from" required value="'.$e($v['from']).'"></label><label>Lõpp<input type="date" name="to" required value="'.$e($v['to']).'"></label>'.pp203000_when_form($v)
            .pp203000_step(4,'Kus').'<div class="w95">'.$who.'</div>'
            .pp20300_more_open($v,(bool)$r).'<label>Tavahind<input name="was" maxlength="24" value="'.$e($v['was']).'" placeholder="Nt: 9,90"></label>'
            .'<label>Pilt plakatil ja videos<select name="pic"><option value="">Ilma pildita</option>';
        foreach(PP1883_PIZZAS as $pk=>$pn)$o.='<option value="'.$pk.'"'.($pk===$v['pic']?' selected':'').'>'.$e($pn).'</option>';
        $o.='</select></label><label>Reklaami kulu, €<input name="cost" inputmode="decimal" maxlength="10" value="'.($v['cost']?$e(number_format($v['cost']/100,2,',','')):'').'" placeholder="võib lisada hiljem"></label>'
            .'<label>Kasumi arvutus: pitsa<select name="rc">'.pp19962_options($v['rc']).'</select></label></div></details>'
            .'<label class="chk95 w95"><input type="checkbox" name="kitchen" value="1"> '.($v['task']!==''?'Saada köökidele uuesti':'Saada köökidele ülesandena').'</label>'
            .'<p class="hint95 w95">Kodulehe hinda see ei muuda. Selle paneb paika Peetri Pizza.</p>'
            .'<div class="w95 act95"><button type="submit" class="primary">Salvesta</button><button type="submit" name="dr" value="1">Salvesta mustandina</button><a href="?v=kampaaniad'.($k!==''?'&amp;k='.$k:'').'">Loobu</a></div></form></section>';
        return $o;
    }
    if($r){ // one campaign
        $st=pp19950_state($r,$today);
        $o.='<p class="st19-backlink">'.pp19980_back('?v=kampaaniad','Kõik kampaaniad').'</p><section class="panel wide k95"><header><h2>'.$e($r['t']).'</h2><span class="s95 '.$st.'95">'.$ST[$st].'</span></header>'
            .'<p class="off95">'.($r['p']!==''?'<b>'.$e($r['p']).'</b>'.($r['was']!==''?' <s>'.$e($r['was']).'</s>':'').' · ':'').$e(pp203000_range($r)).'</p>'.($r['d']!==''?'<p>'.nl2br($e($r['d']),false).'</p>':'')
            .'<ul class="pt95">';foreach($r['ids'] as $id)$o.='<li>'.($c['brandChip'])($id).$e($nameOf($id)).'</li>';$o.='</ul>';
        if(($n94=count($r['ids']))>6){$p94=(int)strrpos($o,'<ul class="pt95">');$o=substr($o,0,$p94).'<details class="fo78 pt94"><summary>'.(array_diff(array_map('intval',$c['ids']),array_map('intval',$r['ids']))?$n94.' pitseeriat':'Kõik '.$n94.' pitseeriat').'</summary>'.substr($o,$p94).'</details>';} // v21.0.94: 18 names filled the phone, the result was two screens below
        $o.='<div class="act95 top204"><a class="btn95'.($st==='labi'?'':' primary').'" href="?v=kampaaniad&amp;osa=reklaam&amp;k='.$k.'">Tee reklaam</a>'.($boss?'<a class="btn95" href="?v=kampaaniad&amp;uus=1&amp;k='.$k.'">Muuda</a>':'').'</div>'; // v20.4 (2): the buttons first, they were under everything
        if($st==='tulemas'||$st==='kaib')$o.=pp205300_box($k,$r,$c); // v20.53 (206)
        $o.='<h3>Tulemus</h3>'.($st==='mustand'?'<p class="empty">Mustand. Köök ja juhatajad seda ei näe. Kui kõik on õige, vajuta „Muuda” ja „Salvesta”.</p>':pp19950_result_html($r,$c['pts'],$today,$boss)).(empty($r['tn'])?'':pp203000_pieces_html($r,$c,$today)); // v20.30 (8)(11)
        $qr80=!pp19961_stats($k,$c['ids'])['codes'];$rc80=$r['rc']===''; // v20.80 (3): no heading over an empty place
        $o.='<div class="rs204">'.($boss&&!$rc80?'<div><h3>Kasum</h3>'.pp19962_campaign_html($r,pp19950_result($r,$c['pts'],$today)).'</div>':'')
            .($qr80?'':'<div><h3>Plakat</h3>'.pp19961_html($k,$c['ids'],$nameOf).'</div>').'</div>'.pp208000_hint($boss&&empty($r['tn']),$boss&&$rc80,$qr80&&$st!=='labi');
        if($boss){$t=$r['task']!==''?(pp1881m_tasks()[$r['task']]??null):null;
            $o.=(in_array($st,['tulemas','kaib'],true)?'':'<p class="hint95">'.($t?'Köök: '.count((array)($t['done']??[])).' / '.count($r['ids']).' vajutas „Tehtud”.':'Köökidele pole saadetud.').'</p>') // v20.53: the box above says it
              .'<details class="act danger"><summary>Kustuta kampaania</summary><form method="post">'.$hid.'<input type="hidden" name="what" value="del"><input type="hidden" name="k" value="'.$k.'"><input type="hidden" name="sure" value="1"><button type="submit" class="danger">Jah, kustuta</button></form></details>';}
        return $o.'</section>';
    }
    $o.=pp207400_start($c,$K,$today); // v20.74 (261): the tab starts with a question
    $o.='<section class="panel wide k95"><header><h2>'.str_replace('<svg ','<svg class="i95" ',pp202800_sub_ico('kampaaniad')).'Kampaaniad</h2>'.'</header>';
    $ideas=pp202800_ideas($c); // v20.28 (9)
    if(!$K)$o.='<p class="empty">Kampaaniaid pole veel.'.($boss?' Lisa esimene: tekst, kuupäevad ja pitseeriad.':'').'</p>'.($ideas===''?pp20600_stub('kampaania'):'');
    foreach(['kaib','mustand','tulemas','labi'] as $s){$li='';$n85=0;
        $S85=array_filter($K,static fn($x)=>pp19950_state($x,$today)===$s);uasort($S85,static fn($x,$y)=>$s==='labi'?$y['to']<=>$x['to']:($s==='kaib'?$x['to']<=>$y['to']:$x['from']<=>$y['from'])); // v21.0.85: what ends or starts first stands first
        foreach($S85 as $id=>$x){if($s==='labi'&&++$n85===4&&count($S85)>4)$li.='</ul><details class="fo78"><summary>Varasemad <small>'.(count($S85)-3).'</small></summary><ul class="ls95">';$res=in_array($s,['tulemas','mustand'],true)?null:pp19950_result($x,$c['pts'],$today);
            $li.='<li><a href="?v=kampaaniad&amp;k='.$id.'"><span class="n95"><b>'.$e($x['t']).'</b><small>'.$e(pp203000_range($x)).' · '.count($x['ids']).' '.(count($x['ids'])===1?'pitseeria':'pitseeriat').pp202500_left($x,$s,$today).'</small>'.(in_array($s,['kaib','tulemas'],true)?pp205300_chip((string)$id,$x,$c):'').'</span><strong>'.$e($x['p']).'</strong><span class="df95">'.($res?'käive '.(pp1861_delta($res['m'],$res['pm'])?:'—'):'').'</span></a></li>';}
        if($li!=='')$o.='<h3>'.$ST[$s].'</h3><ul class="ls95">'.$li.'</ul>'.($s==='labi'&&count($S85)>4?'</details>':'');}
    return $o.'<p class="hint95">Kodulehe praegused kampaaniad: <a href="?v=hinnad">Hinnad</a>.</p></section>'.pp204100_entry($c).$ideas;
}

/** v20.25 (6): « · lõpeb 6 päeva pärast», « · algab homme». */
function pp202500_left(array $x,string $state,string $today): string {
    if($state==='labi'||$state==='mustand')return '';$to=$state==='kaib'?$x['to']:$x['from'];
    $n=(int)(new DateTimeImmutable($today.' 12:00'))->diff(new DateTimeImmutable($to.' 12:00'))->days;
    return ' · '.($state==='kaib'?'lõpeb ':'algab ').($n===0?'täna':($n===1?'homme':$n.' päeva pärast'));
}
function pp19950_ads(array $c,array $K,string $k,string $today): string {
    $e='pp19950_e';$boss=(bool)$c['boss'];
    $L=array_filter($K,static fn($r)=>$r['to']>=$today&&empty($r['dr']));uasort($L,static fn($x,$y)=>$x['from']<=>$y['from']);if($k!==''&&!isset($L[$k]))$L=[$k=>$K[$k]]+$L;
    if(!$L)return '<section class="panel wide k95"><header><h2>Kampaania postitus ja plakat</h2></header><p class="empty">Kampaaniat praegu pole. Siia tuleb selle tekst ja plakat QR-koodiga.</p>'.($boss?'<div class="act95"><a class="btn95 primary" href="?v=kampaaniad&amp;uus=1">+ Uus kampaania</a></div>':'').'<details class="fo78"><summary>Näidis</summary>'.pp20600_stub('reklaam').'</details></section>';
    if($k===''){$k=(string)array_key_first($L);foreach($L as $id=>$x)if(pp19950_state($x,$today)==='kaib'){$k=(string)$id;break;}}
    $r=$L[$k];
    $o='<section class="panel wide k95"><header><h2>Kampaania: '.$e($r['t']).'</h2></header>';
    if(count($L)>1){$o.='<nav class="pk95" aria-label="Kampaania">';foreach($L as $id=>$x)$o.='<a href="?v=kampaaniad&amp;osa=reklaam&amp;k='.$id.'"'.((string)$id===$k?' aria-current="page"':'').'>'.$e($x['t']).'</a>';$o.='</nav>';}
    $B=pp19950_brands($r['ids']);$o.='<div class="ads204'.(count($B)>1?' two':'').'">';
    foreach($B as $br=>$ids){
        [$site,$url]=pp19950_url($ids,$c['nameOf'],(int)$c['now']);$n=$br==='pappa'?'Pappa Pizza':'Peetri Pizza';
        $o.='<div class="ad95b"><h3>'.$n.' <small>'.count($ids).' '.(count($ids)===1?'pitseeria':'pitseeriat').'</small></h3><label for="tx95'.$br.'">Postitus Facebooki või Instagrami</label><textarea id="tx95'.$br.'" class="tx95" rows="10">'.$e(pp19950_post_text($r,$br,$ids,$c['nameOf'],$url)).'</textarea>'
            .'<div class="act95"><button type="button" class="primary" data-copy95="tx95'.$br.'">Kopeeri tekst</button><a class="btn95" href="?v=plakat&amp;k='.$k.'&amp;br='.$br.'">Plakat + QR</a>'.($boss?'<a class="btn95" href="?v=video&amp;k='.$k.'&amp;br='.$br.'">Video</a>':'').'</div></div>'; // v20.37: one picture and the new video are made above
    }
    return $o.'</div><p class="hint95">Midagi ei postitata ise. Kopeeri tekst ja lisa see Facebookis või Instagramis koos video või plakatiga.</p></section>';
}
