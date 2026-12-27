<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.37 — Robinsoni OS → Kampaaniad → Reklaam (owner 25.12 picked 85–89 of the pack «Реклама»).
 *  85 Tee ise: choose 1–5 pizzas, write the price and the text; post, story, A3 poster and the screen of a pizzeria are ready at once.
 *  86 The same as a 13 second video with music.   87 Plaan: what to post on which day of the next four weeks.
 *  88 A text for the post in three languages and three tones.   89 Pühad: ready sets for five holidays.
 * The pictures are drawn in the browser: assets/reklaam-v203700.js (also used by the screens of the pizzerias), the form is
 * assets/os-reklaam-v203700.js. NOTHING is posted and nothing goes to the sites. No customer data.
 * An advert ("ad") = ['br','p'=>[names],'t','hind','was','d','silt','varv','kuju','puha','from','to','id'=>pizzeria or 0] + wd/h1/h2 as in a campaign.
 * Data: private_data/os-reklaam-v203700.json {"r":{id:{"o":ad,"date":"2027-01-05"|"","done":0|1}}}. The owner writes, a Juhataja only draws.
 */
require_once __DIR__.'/owner-v1847.php';require_once __DIR__.'/owner-v1861.php';require_once __DIR__.'/owner-more-v1881.php';require_once __DIR__.'/owner-video-v1883.php';
require_once __DIR__.'/qr-v1865.php';require_once __DIR__.'/os-kodufoto-v20500.php';require_once __DIR__.'/os-kampaania-v19950.php';
require_once __DIR__.'/os-fotod-v204500.php';require_once __DIR__.'/os-pildid-v204500.php'; // v20.45
const PP203700_FILE='os-reklaam-v203700.json';
const PP203700_MAX=300;
const PP203700_FEW=12; // pizzas shown before «Näita kõiki»
const PP203700_DAYS=28;
const PP203700_BR=['peetri'=>['Peetri Pizza','peetripizza.ee','../assets/peetri-logo-green-v19480.png'],'pappa'=>['Pappa Pizza','pappapizza.ee','../assets/reel-v1883/pappa-logo.jpg']];
const PP203700_VARV=['peetri'=>['kollane'=>'Kollane','roheline'=>'Roheline','punane'=>'Punane'],'pappa'=>['punane'=>'Punane','hele'=>'Hele','tume'=>'Tume']];
/** key => [name, headline, text] ; the days are in pp203700_puha_days() */
const PP203700_PUHA=['sober'=>['Sõbrapäev','Head sõbrapäeva!','Pitsa on parem kahekesi'],'lihavotted'=>['Lihavõtted','Häid pühi!','Pitsa pühadelauale'],'jaan'=>['Jaanipäev','Head jaanipäeva!','Pitsa lõkke äärde'],
    'halloween'=>['Halloween','Õudselt hea pitsa','Kes julgeb viimase viilu võtta?'],'joulud'=>['Jõulud','Häid jõule!','Täna ei pea keegi kokkama']];
const PP203700_FRI=['Reede on pitsapäev','Täna ei kokka','Kes tahab pitsat?','Kutsu sõbrad külla'];
const PP203700_OK=['added'=>'Lisatud plaani.','plan'=>'Plaan on valmis. Vaata üle, muuda või kustuta, mis ei sobi.','none'=>'Nendel päevadel on kõik juba plaanis.','moved'=>'Kuupäev muudetud.','done'=>'Märgitud.','del'=>'Kustutatud.',
    'bad'=>'Vali vähemalt üks pitsa ja kuupäev.','fail'=>'Ei saanud salvestada.'];

/** Pizzas with a photo: name => [name, toppings, file, in how many pizzerias]. */
function pp203700_pizzas(string $brand): array {
    static $o=null;
    if($o===null){$o=['peetri'=>[],'pappa'=>[]];foreach(pp20500_data()['pizzas'] as $p)if($p[3]!=='')$o[$p[0]][$p[1]]=[$p[1],$p[2],$p[3],(int)$p[4]];}
    return $o[$brand]??[];
}
/** «Juust, peekon ja oliivid»; the sauce is left out. */
function pp203700_tops(array $t): string {
    $t=array_values(array_slice(array_filter($t,static fn($x)=>!preg_match('/^(tomati)?kaste$/iu',$x)),0,5));if(!$t)return '';
    $t=array_map(static fn($x)=>mb_strtolower($x,'UTF-8'),$t);$l=array_pop($t);$s=$t?implode(', ',$t).' ja '.$l:$l;
    return mb_strtoupper(mb_substr($s,0,1,'UTF-8'),'UTF-8').mb_substr($s,1,null,'UTF-8');
}
/** Headline when nothing is written (the form does the same). */
function pp203700_title(array $p): string {return count($p)===1?(string)$p[0]:(count($p)===2?'Kumb võidab?':'Vali oma lemmik');}

/** Anything from a form, an address or a file → a correct ad. An ad without a pizza has p = []. */
function pp203700_clean(array $o): array {
    $s=static fn(string $k):string=>is_scalar($o[$k]??null)?(string)$o[$k]:'';
    $br=$s('br')==='pappa'?'pappa':'peetri';$P=[];foreach(pp203700_pizzas($br) as $n=>$x)$P[mb_strtolower((string)$n,'UTF-8')]=(string)$n;
    $p=[];foreach(is_array($o['p']??null)?$o['p']:[$s('p')] as $n)if(is_string($n)&&($k=$P[mb_strtolower(trim($n),'UTF-8')]??null)!==null&&!in_array($k,$p,true)&&count($p)<5)$p[]=$k;
    $d=static fn(string $v):string=>pp19950_date_ok($v)?$v:'';$a=$d($s('from'));$b=$d($s('to'));if($a!==''&&$b!==''&&$b<$a)$b=$a;
    $id=(int)$s('id');if($id<1||pp1848_brand($id)!==$br)$id=0;
    $w=pp203000_k_fields(['wd'=>$o['wd']??[],'h1'=>$o['h1']??'','h2'=>$o['h2']??'']);
    return ['br'=>$br,'p'=>$p,'t'=>pp19950_text($s('t'),40),'hind'=>pp19950_price($s('hind')),'was'=>pp19950_price($s('was')),'d'=>str_replace("\n",' ',pp19950_text($s('d'),120,true)),'silt'=>pp19950_text($s('silt'),16),
        'varv'=>isset(PP203700_VARV[$br][$s('varv')])?$s('varv'):(string)array_key_first(PP203700_VARV[$br]),'kuju'=>$s('kuju')==='viilud'?'viilud':'','puha'=>isset(PP203700_PUHA[$s('puha')])?$s('puha'):'','from'=>$a,'to'=>$b,'id'=>$id]+(pp204500_f_ok($s('foto'))&&isset(pp204500_fotod()[$s('foto')])?['foto'=>$s('foto')]:[])+$w; // v20.45 (126)
}
/** id => ['o'=>ad,'date'=>'YYYY-MM-DD'|'','done'=>0|1], by date; the ones without a date last. */
function pp203700_items(): array {
    $o=[];foreach((array)(pp1881m_read(PP203700_FILE)['r']??[]) as $id=>$r){
        if(!is_array($r)||!is_array($r['o']??null)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id))continue;
        $a=pp203700_clean($r['o']);if(!$a['p'])continue;$d=(string)($r['date']??'');
        $o[(string)$id]=['o'=>$a,'date'=>pp19950_date_ok($d)?$d:'','done'=>empty($r['done'])?0:1];}
    uasort($o,static fn($x,$y)=>[$x['date']===''?1:0,$x['date']]<=>[$y['date']===''?1:0,$y['date']]);
    return $o;
}
/** Saves one or many [[ad,date,id],…]; days older than 120 days go away. Returns the ids, [] = not saved. */
function pp203700_save_all(array $list): array {
    $ids=[];$old=(new DateTimeImmutable('-120 days'))->format('Y-m-d');
    $ok=pp19950_update(PP203700_FILE,static function(array $j)use($list,$old,&$ids):?array{
        $r=array_filter((array)($j['r']??[]),static fn($x)=>is_array($x)&&(($x['date']??'')===''||$x['date']>=$old));
        foreach($list as [$o,$date,$id]){
            $o=pp203700_clean($o);if(!$o['p'])return null;
            if($id===''||!isset($r[$id])){if(count($r)>=PP203700_MAX)return null;do{$id=bin2hex(random_bytes(4));}while(isset($r[$id])||ctype_digit($id));$done=0;}else $done=(int)!empty($r[$id]['done']); // digits only would become a number as a key
            $r[$id]=['o'=>$o,'date'=>pp19950_date_ok((string)$date)?(string)$date:'','done'=>$done];$ids[]=$id;}
        $j['r']=$r;return $j;});
    return $ok?$ids:[];
}
/** One ad, new or with its id. Returns the id, '' = not saved. */
function pp203700_save(array $o,string $date='',string $id=''): string {return (string)(pp203700_save_all([[$o,$date,$id]])[0]??'');}

/** Name, address, phone from the saved copy; the site is not asked. */
function pp203700_place(int $id,string $name=''): ?array {
    static $N=null,$S=null;if($id<1)return null;
    if($N===null){$N=[];foreach(pp_locations() as $l)$N[(int)$l['id']]=(string)$l['name'];foreach(pp1847_overrides()['names'] as $i=>$n)$N[(int)$i]=(string)$n;$S=(array)(pp1881m_read('owner-video-v1883.json')['rows']??[]);}
    $n=$name!==''?$name:($N[$id]??'');if($n==='')return null;$c=(array)($S[(string)$id]??[]);
    return ['name'=>$n,'addr'=>pp1883_address((string)($c['address']??'')),'phone'=>pp1883_phone((string)($c['phone']??''))];
}
/** «E–R 11–15 · 5.01–30.01.2027», «kuni 30.01.2027», ''. */
function pp203700_when(array $o): string {
    $d=$o['from']!==''&&$o['to']!==''?pp19950_range($o['from'],$o['to']):($o['from']!==''?'alates '.pp19950_range($o['from'],$o['from']):($o['to']!==''?'kuni '.pp19950_range($o['to'],$o['to']):''));
    return implode(' · ',array_filter([pp203000_when($o),$d],static fn($x)=>$x!==''));
}
function pp203700_qr(string $brand): string {
    static $q=[];return $q[$brand]??='data:image/svg+xml;base64,'.base64_encode(str_replace('<svg ','<svg width="600" height="600" ',pp1865_qr_svg('https://'.PP203700_BR[$brand][1],'QR')));
}
function pp203700_fonts(): array {return ['../assets/reklaam-v203700/reklaam-pealkiri.woff2','../assets/reklaam-v203700/reklaam-tekst.woff2'];}
/** Everything the drawing needs (PPReklaam in assets/reklaam-v203700.js). Every file starts with ../assets/. Never waits for the site. */
function pp203700_data(array $o): array {
    $o=pp203700_clean($o);$b=PP203700_BR[$o['br']];$P=pp203700_pizzas($o['br']);
    return ['brand'=>$o['br'],'t'=>$o['t']!==''?$o['t']:pp203700_title($o['p']),'d'=>$o['d'],'hind'=>$o['hind'],'was'=>$o['hind']!==''?$o['was']:'','silt'=>$o['silt'],'when'=>pp203700_when($o),'varv'=>$o['varv'],'kuju'=>$o['kuju'],'puha'=>$o['puha'],
        'site'=>$b[1],'logo'=>$b[2],'qr'=>pp203700_qr($o['br']),'foto'=>isset($o['foto'])?pp204500_f_url($o['foto']):'','fonts'=>pp203700_fonts(),'place'=>pp203700_place($o['id']),
        'pics'=>array_map(static fn($n)=>['n'=>$n,'src'=>'../assets/reklaam-v203700/'.$P[$n][2].'.webp'],$o['p'])];
}

/* ---------------- where an ad comes from ---------------- */

/** The brand's pizzas: best sold of the last 28 days first, then the ones most pizzerias have. */
function pp203700_order(array $c,string $brand): array {
    $P=pp203700_pizzas($brand);uasort($P,static fn($a,$b)=>$b[3]<=>$a[3]);$ids=pp19950_brands($c['ids'])[$brand]??[];$top=[];
    if($ids)foreach(array_keys(pp1922_pizzas(pp202800_past($c,$ids)['z'],30)) as $n)if(isset($P[$n]))$top[$n]=$P[$n];
    return $top+$P;
}
/** A campaign as an ad: its pizza by the counted product or the picture, its pizzeria when there is only one. */
function pp203700_from_campaign(array $r,string $brand,array $ids): array {
    $P=pp203700_pizzas($brand);$n=PP1883_PIZZAS[$r['pic']??'']??'';$n=isset($P[$r['tn']??''])?$r['tn']:(isset($P[$n])?$n:(string)array_key_first($P));
    return pp203700_clean(['br'=>$brand,'p'=>[$n],'t'=>$r['t'],'d'=>$r['d'],'hind'=>$r['p'],'was'=>$r['was'],'from'=>$r['from'],'to'=>$r['to'],'id'=>count($ids)===1?$ids[0]:0,'wd'=>$r['wd']??[],'h1'=>$r['h1']??'','h2'=>$r['h2']??'']);
}
/** The next day of every holiday: key => date, soonest first. A holiday stays until its last day. */
function pp203700_puha_days(string $today): array {
    $o=[];$y=(int)substr($today,0,4);
    foreach([$y,$y+1] as $n){$ea=pp19530_easter($n);
        foreach(['sober'=>["$n-02-14"],'lihavotted'=>[$ea,(new DateTimeImmutable($ea))->modify('+1 day')->format('Y-m-d')],'jaan'=>["$n-06-23","$n-06-24"],'halloween'=>["$n-10-31"],'joulud'=>["$n-12-24","$n-12-26"]] as $k=>$d)
            if(!isset($o[$k])&&end($d)>=$today)$o[$k]=$d[0];}
    asort($o);return $o;
}
function pp203700_kit(string $k,string $brand,string $pizza): array {[, $t,$d]=PP203700_PUHA[$k];return pp203700_clean(['br'=>$brand,'p'=>[$pizza],'t'=>$t,'d'=>$d,'puha'=>$k]);}

/** (87) What to post in the next four weeks: holidays, campaigns, then a pizza on Tuesdays and an evening on Fridays. No price or offer is made up. */
function pp203700_plan(array $c,string $brand,string $today,array $used): array {
    $o=[];$last=(new DateTimeImmutable($today))->modify('+'.PP203700_DAYS.' days')->format('Y-m-d');$used=array_fill_keys($used,true);
    $add=static function(string $d,array $a)use(&$o,&$used,$today,$last):void{if($d>$today&&$d<=$last&&!isset($used[$d])){$used[$d]=true;$o[]=[$a,$d,''];}};
    $names=array_map('strval',array_keys(pp203700_order($c,$brand)));if(!$names)return [];$P=pp203700_pizzas($brand);$i=0;
    foreach(pp203700_puha_days($today) as $k=>$d)$add((new DateTimeImmutable($d))->modify('-3 days')->format('Y-m-d'),pp203700_kit($k,$brand,$names[0]));
    foreach(pp19950_visible($c['ids']) as $r){$ids=pp19950_brands($r['ids'])[$brand]??[];if(!$ids)continue;$a=pp203700_from_campaign($r,$brand,$ids);
        $add($r['from'],$a);if($r['to']>$r['from'])$add($r['to'],['silt'=>'Viimane päev']+$a);}
    $V=array_keys(PP203700_VARV[$brand]);
    for($d=new DateTimeImmutable($today.' 12:00'),$f=0,$n=0;$n<PP203700_DAYS;$n++){$d=$d->modify('+1 day');$w=(int)$d->format('N');if($w!==2&&$w!==5)continue;
        $z=$names[$i++%count($names)];$a=['br'=>$brand,'p'=>[$z],'varv'=>$V[$i%count($V)]];
        $add($d->format('Y-m-d'),pp203700_clean($w===2?$a+['t'=>$z,'d'=>pp203700_tops($P[$z][1])]:$a+['t'=>PP203700_FRI[$f++%count(PP203700_FRI)],'kuju'=>$f%2?'viilud':'']));}
    return $o;
}

/** The owner's buttons. Returns the query of the next page. $c as for the page. */
function pp203700_post(array $p,array $c): string {
    $back='v=kampaaniad&osa=reklaam&leht=plaan&ok37=';$what=is_string($p['what']??null)?$p['what']:'';$id=is_string($p['r']??null)?$p['r']:'';$date=is_string($p['date']??null)&&pp19950_date_ok($p['date'])?$p['date']:'';
    if($what==='plan'){
        $br=($p['br']??'')==='pappa'?'pappa':'peetri';if(!isset(pp19950_brands($c['ids'])[$br]))return $back.'bad';
        $used=[];foreach(pp203700_items() as $x)if($x['o']['br']===$br&&$x['date']!=='')$used[]=$x['date'];
        $today=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz'])->format('Y-m-d');
        if(!isset($c['pts']))foreach($c['ids'] as $i)$c['pts'][$i]=pp1847_point($i); // for the best sellers
        $L=pp203700_plan($c,$br,$today,$used);if(!$L)return $back.'none';
        return $back.(pp203700_save_all($L)?'plan':'fail');
    }
    if($what==='save'){
        $o=pp203700_clean($p);if(!$o['p']||$date==='')return $back.'bad';if($o['id']&&!in_array($o['id'],$c['ids'],true))$o['id']=0;
        return $back.(($n=pp203700_save($o,$date,$id))!==''?'added&uus='.$n.'#r'.$n:'fail');
    }
    if(!isset(pp203700_items()[$id]))return 'v=kampaaniad&osa=reklaam&leht=plaan';
    if($what==='move'&&$date==='')return $back.'bad';
    if(!in_array($what,['done','move','del'],true))return 'v=kampaaniad&osa=reklaam&leht=plaan';
    $ok=pp19950_update(PP203700_FILE,static function(array $j)use($what,$id,$date):?array{
        if(!isset($j['r'][$id]))return null;if($what==='del')unset($j['r'][$id]);elseif($what==='move')$j['r'][$id]['date']=$date;else $j['r'][$id]['done']=empty($j['r'][$id]['done'])?1:0;return $j;});
    return $back.($ok?['done'=>'done','move'=>'moved','del'=>'del'][$what]:'fail').($what==='del'?'':'#r'.$id);
}

/* ---------------- pages ---------------- */

function pp203700_url(array $o,string $r=''): string {
    if($r!=='')return '?v=kampaaniad&amp;osa=reklaam&amp;r='.$r;
    return '?v=kampaaniad&amp;osa=reklaam&amp;'.pp19950_e(http_build_query(array_filter($o,static fn($x)=>$x!==''&&$x!==0&&$x!==[])));
}
function pp203700_nav(string $on,bool $boss): string {
    $o='<nav class="seg37 nav37" aria-label="Reklaam">';
    foreach([''=>'Tee ise','plaan'=>'Plaan','puhad'=>'Pühad','fotod'=>'Fotod','profiil'=>'Profiil','wolt'=>'Wolt ja Bolt'] as $k=>$n)if($k!=='plaan'||$boss)$o.='<a href="?v=kampaaniad&amp;osa=reklaam'.($k!==''?'&amp;leht='.$k:'').'"'.($k===$on?' aria-current="page"':'').'>'.pp207000_ico($k===''?'teeise':$k).'<span>'.$n.'</span></a>'; // v20.70 (6)
    return $o.'</nav>';
}
/** Names, files and texts for assets/os-reklaam-v203700.js. */
function pp203700_config(array $c): string {
    $B=[];foreach(PP203700_BR as $b=>[$n,$site,$logo]){$l=[];foreach(pp203700_pizzas($b) as $p)$l[$p[0]]=[$p[2],pp203700_tops($p[1])];$B[$b]=['n'=>$n,'site'=>$site,'logo'=>$logo,'qr'=>pp203700_qr($b),'p'=>$l];}
    $pl=[];foreach($c['ids'] as $id)if($x=pp203700_place((int)$id,(string)($c['nameOf'])((int)$id)))$pl[(int)$id]=$x;
    return pp19950_e((string)json_encode(['b'=>$B,'pl'=>(object)$pl,'fonts'=>pp203700_fonts(),'dir'=>'../assets/reklaam-v203700/','csrf'=>(string)$c['csrf']],JSON_UNESCAPED_UNICODE));
}
/** Top of Kampaaniad → Reklaam. $K = visible campaigns. Returns [html, true when nothing else belongs on the page]. */
function pp203700_page(array $c,array $K,string $k): array {
    $g=(array)$c['get'];$boss=(bool)$c['boss'];$c['ids']=array_map('intval',$c['ids']);$l=(string)(is_string($g['leht']??null)?$g['leht']:'');if($l==='plaan'&&!$boss)$l='';if(!in_array($l,['plaan','puhad','fotod','profiil','wolt'],true))$l='';
    if(!pp19950_brands($c['ids']))return ['',false];
    pp1883_site_contacts(); // refreshes the saved addresses at most every six hours, as the campaign texts below do
    $today=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz'])->format('Y-m-d');$o=pp203700_nav($l,$boss);
    $m=is_string($g['ok37']??null)?$g['ok37']:'';if(isset(PP203700_OK[$m]))$o.='<p class="msg86'.(in_array($m,['bad','fail'],true)?'':' ok').'" role="status">'.PP203700_OK[$m].'</p>';
    $h=$l==='plaan'?pp203700_plan_page($c,$today):match($l){'puhad'=>pp203700_puha_page($c,$today),'fotod'=>pp204500_f_page($c),'profiil'=>pp204500_profile($c),'wolt'=>pp204500_wolt($c),default=>pp203700_maker($c,$K,$k,$today)};
    return ['<div id="r37" data-c37="'.pp203700_config($c).'">'.$o.$h.'</div>',$l!==''];
}

/** (85)(86)(88) */
function pp203700_maker(array $c,array $K,string $k,string $today): string {
    $e='pp19950_e';$g=(array)$c['get'];$boss=(bool)$c['boss'];$B=pp19950_brands($c['ids']);$O=[];foreach($B as $b=>$x)$O[$b]=pp203700_order($c,$b);
    $r=$boss&&is_string($g['r']??null)?$g['r']:'';$it=$r!==''?(pp203700_items()[$r]??null):null;if(!$it)$r='';
    if($it)$v=$it['o'];
    elseif($k!==''&&isset($K[$k])){$X=pp19950_brands($K[$k]['ids']);$b=isset($X[$g['br']??''])?(string)$g['br']:(string)array_key_first($X);$v=pp203700_from_campaign($K[$k],$b,$X[$b]);}
    else{$v=pp203700_clean($g);if(!isset($B[$v['br']]))$v=pp203700_clean(['br'=>(string)array_key_first($B)]+$g);
        if(!$v['p']){$n=(string)array_key_first($O[$v['br']]);$v['p']=[$n];if($v['d']===''&&$v['puha']==='')$v['d']=pp203700_tops($O[$v['br']][$n][1]);}
        if($v['t']==='')$v['t']=$v['puha']!==''?PP203700_PUHA[$v['puha']][1]:pp203700_title($v['p']);}
    if($v['id']&&!in_array($v['id'],$c['ids'],true))$v['id']=0;
    $o='<section class="panel wide k95 mk37"><header><h2>'.($it?'Muuda reklaami':'Tee reklaam').'</h2></header>';
    $L=array_filter($K,static fn($x)=>$x['to']>=$today&&empty($x['dr']));
    if($L&&!$it){$o.='<nav class="ch37" aria-label="Võta kampaaniast"><span>Võta kampaaniast:</span>';foreach($L as $id=>$x)$o.='<a href="?v=kampaaniad&amp;osa=reklaam&amp;k='.$id.'"'.((string)$id===$k?' aria-current="true"':'').'>'.$e($x['t']).'</a>';$o.='</nav>';}
    $o.='<div class="w37"><div class="st37"><div class="tab37" role="group" aria-label="Kuhu">';
    foreach(['post'=>'Postitus','story'=>'Story','a3'=>'Plakat','ekraan'=>'Ekraan','stend'=>'Stend','film'=>'Video'] as $f=>$n)$o.='<button type="button" data-f37="'.$f.'" aria-pressed="'.($f==='post'?'true':'false').'"><canvas width="10" height="10" aria-hidden="true"></canvas><span>'.$n.'</span></button>';
    $o.='</div><div class="seg37 sub37" id="sub37" role="group" aria-label="Suurus" hidden></div>'
        .'<div class="cv37"><canvas id="cv37" width="540" height="675" role="img" aria-label="Eelvaade"></canvas></div><p class="hint95 sz37" id="sz37"></p>'
        .'<div class="act95"><button type="button" class="primary" id="dl37">Salvesta pilt</button><button type="button" id="tk37" hidden>Fail trükikojale</button><button type="button" id="pl37" hidden>Mängi</button><label class="chk95" id="mu37" hidden><input type="checkbox" checked> Muusikaga</label></div>'
        .'<p class="hint95" id="ms37" role="status"></p></div>';
    $o.='<form class="f95 fm37" id="fm37"'.($boss?' method="post"':'').'>'.($boss?'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="r37"><input type="hidden" name="what" value="save"><input type="hidden" name="r" value="'.$r.'">':'');
    if(count($B)>1){$o.='<div class="w95 seg37 rad37" role="radiogroup" aria-label="Bränd">';foreach(array_keys($B) as $b)$o.='<label><input type="radio" name="br" value="'.$b.'"'.($b===$v['br']?' checked':'').'><span>'.PP203700_BR[$b][0].'</span></label>';$o.='</div>';}
    else $o.='<input type="hidden" name="br" value="'.$v['br'].'">';
    foreach($O as $b=>$P){$on=$b===$v['br'];$n=0;
        $o.='<fieldset class="w95 pz37" data-b37="'.$b.'"'.($on?'':' hidden disabled').'><legend>Pitsa <small>1 kuni 5</small></legend><div class="tl37 few37">';
        foreach($P as $p)$o.='<label'.($n++>=PP203700_FEW?' class="x37"':'').'><input type="checkbox" name="p[]" value="'.$e($p[0]).'"'.($on&&in_array($p[0],$v['p'],true)?' checked':'').'><img src="'.pp20500_url($p[2]).'" alt="" width="96" height="96" loading="lazy"><span>'.$e($p[0]).'</span></label>';
        $o.='</div>'.($n>PP203700_FEW?'<button type="button" class="all37" data-all37>Näita kõiki '.$n.'</button>':'').'</fieldset>';}
    if($F=pp204500_fotod()){$on=$v['foto']??'';$o.='<fieldset class="w95 of43"><legend>Pilt</legend><div class="tl37"><label><input type="radio" name="foto" value=""'.($on===''?' checked':'').'><i aria-hidden="true">Pitsa</i><span>Pitsa pilt</span></label>'; // v20.45 (126)
        foreach(array_slice($F,0,40,true) as $x=>$f)$o.='<label><input type="radio" name="foto" value="'.$x.'"'.($x===$on?' checked':'').'><img src="'.$e(pp204500_f_url($x,true)).'" alt="" width="96" height="96" loading="lazy"><span>'.$e($f['n']).'</span></label>';$o.='</div></fieldset>';}
    elseif($boss)$o.='<p class="w95 hint95">Tahad oma fotot? <a href="?v=kampaaniad&amp;osa=reklaam&amp;leht=fotod">Lisa see kausta Fotod</a>.</p>';
    $o.='<label class="w95">Pealkiri<input name="t" maxlength="40" value="'.$e($v['t']).'" autocomplete="off"></label>'
        .'<label>Hind<input name="hind" maxlength="24" value="'.$e($v['hind']).'" placeholder="Nt: 7,90" autocomplete="off"></label><label>Tavahind<input name="was" maxlength="24" value="'.$e($v['was']).'" placeholder="Nt: 9,90" autocomplete="off"></label>'
        .'<label class="w95">Tekst<textarea name="d" maxlength="120" rows="2">'.$e($v['d']).'</textarea></label>';
    foreach($O as $b=>$x){$o.='<fieldset class="w95 vr37" data-b37="'.$b.'"'.($b===$v['br']?'':' hidden disabled').'><legend>Värv</legend><div>';foreach(PP203700_VARV[$b] as $q=>$n)$o.='<label><input type="radio" name="varv" value="'.$q.'"'.($b===$v['br']&&$q===$v['varv']?' checked':'').'><i class="'.$b.'-'.$q.'"></i><span>'.$n.'</span></label>';$o.='</div></fieldset>';}
    $open=$v['silt']!==''||$v['id']||$v['from']!==''||$v['to']!==''||$v['kuju']!==''||$v['puha']!=='';
    $o.='<details class="w95 mo37"'.($open?' open':'').'><summary>Silt, pitseeria, kuupäevad, pühad</summary><div class="f95">'
        .'<label>Silt<input name="silt" maxlength="16" value="'.$e($v['silt']).'" placeholder="Nt: Uus!" autocomplete="off"></label>'
        .'<label>Pitseeria<select name="id"><option value="0">Ilma aadressita</option>';
    foreach($B as $b=>$ids)foreach($ids as $id)if($x=pp203700_place($id,(string)($c['nameOf'])($id)))$o.='<option value="'.$id.'" data-b37="'.$b.'"'.($b===$v['br']?'':' hidden disabled').($id===$v['id']?' selected':'').'>'.$e($x['name']).'</option>';
    $o.='</select></label><label>Pitsa<select name="kuju"><option value="">Terve</option><option value="viilud"'.($v['kuju']!==''?' selected':'').'>Viiludeks lahti</option></select></label><label>Püha<select name="puha"><option value="">Ilma</option>';
    foreach(PP203700_PUHA as $q=>[$n])$o.='<option value="'.$q.'"'.($q===$v['puha']?' selected':'').'>'.$n.'</option>';
    $o.='</select></label><label>Algus<input type="date" name="from" value="'.$v['from'].'"></label><label>Lõpp<input type="date" name="to" value="'.$v['to'].'"></label>'.pp203000_when_form($v).'</div></details>';
    if($boss)$o.='<div class="w95 pn37"><label>Postita<input type="date" name="date" min="'.$today.'" value="'.($it&&$it['date']!==''?$it['date']:(new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d')).'"></label><button type="submit">'.($it?'Salvesta plaanis':'Lisa plaani').'</button></div>';
    return $o.'</form></div></section>'
        .'<section class="panel wide k95 tk37" id="kuhu96"><header><h2>Kuhu postitad?</h2></header><div class="seg37 ne96" role="group" aria-label="Kuhu postitad" id="ne96">' // v20.97
        .'<button type="button" data-n96="fb" aria-pressed="true">Facebook</button><button type="button" data-n96="ig" aria-pressed="false">Instagram</button><button type="button" data-n96="tt" aria-pressed="false">TikTok</button></div>'
        .'<ul class="tl96" id="tl96"></ul><p class="hint95" id="mg96" role="status"></p><h3 class="hd96">Tekst</h3><div class="se37"><div class="seg37" role="group" aria-label="Keel" id="ke37"><button type="button" data-v37="et" aria-pressed="true">Eesti</button><button type="button" data-v37="ru" aria-pressed="false">Vene</button><button type="button" data-v37="en" aria-pressed="false">Inglise</button></div>'
        .'<div class="seg37" role="group" aria-label="Toon" id="to37"><button type="button" data-v37="a" aria-pressed="true">Lühike</button><button type="button" data-v37="b" aria-pressed="false">Lõbus</button><button type="button" data-v37="c" aria-pressed="false">Ametlik</button></div></div>'
        .'<textarea id="tx37" class="tx95" rows="8" aria-label="Tekst postituse juurde"></textarea><p class="hint95" id="ow37" hidden>Sinu oma tekst on ainult eesti keeles. Vene ja inglise keelde lisa see ise.</p>'
        .'<div class="act95"><button type="button" class="primary" data-copy95="tx37">Kopeeri tekst</button><a class="btn95" id="go96" href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer">Ava Facebook</a></div><p class="hint95">Midagi ei postitata ise ja kodulehe hinda see ei muuda.</p></section>';
}

/** (87) */
function pp203700_plan_page(array $c,string $today): string {
    $e='pp19950_e';$hid='<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="r37">';$B=pp19950_brands($c['ids']);
    $I=array_filter(pp203700_items(),static fn($x)=>isset($B[$x['o']['br']]));$next=[];$old=[];foreach($I as $id=>$x)if($x['date']!==''&&$x['date']<$today)$old[$id]=$x;else $next[$id]=$x;$old=array_reverse($old,true);
    $o='<section class="panel wide k95 pl37"><header><h2>Mida millal postitada</h2><div class="mk7">';
    foreach(array_keys($B) as $b)$o.='<form method="post">'.$hid.'<input type="hidden" name="what" value="plan"><input type="hidden" name="br" value="'.$b.'"><button type="submit"'.(!$next&&$b===array_key_first($B)?' class="primary"':'').'>'.($next?'Täida':'Koosta').' 4 nädalat'.(count($B)>1?': '.PP203700_BR[$b][0]:'').'</button></form>';
    $o.='</div></header>';
    if(!$next)$o.='<p class="empty">Plaan on tühi. OS paneb kokku neli nädalat: pitsa teisipäeval, õhtu reedel, pühad ja sinu kampaaniad. Kõike saab muuta.</p>';
    $two=count($B)>1;
    $row=static function(string $id,array $x)use($e,$hid,$c,$today,$two):string{$a=$x['o'];$t=$a['t']!==''?$a['t']:pp203700_title($a['p']);$d=$x['date']!==''?new DateTimeImmutable($x['date'].' 12:00'):null;
        $u=($c['get']['uus']??'')===$id?' new37':'';
        return '<li id="r'.$id.'" class="'.($x['done']?'on37':'').$u.'"><time'.($d?' datetime="'.$x['date'].'"':'').'>'.($d?'<b>'.(int)$d->format('j').'.'.$d->format('m').'</b><small>'.($x['date']===$today?'täna':PP1861_WD_LONG[(int)$d->format('N')]).'</small>':'<small>ilma kuupäevata</small>').'</time>'
            .'<a class="th37" href="'.pp203700_url($a,$id).'" data-o37="'.$e((string)json_encode($a,JSON_UNESCAPED_UNICODE)).'"><canvas width="216" height="270" role="img" aria-label="'.$e($t).'"></canvas></a>'
            .'<div class="in37"><b>'.$e($t).'</b><small>'.$e(implode(' · ',array_filter([$two?PP203700_BR[$a['br']][0]:'',$a['p'][0]===$t?'':implode(', ',$a['p']),$a['hind'],$a['silt']]))).'</small>'
            .'<div class="act95"><button type="button" data-pic37>Salvesta pilt</button><button type="button" data-txt37>Kopeeri tekst</button><form method="post">'.$hid.'<input type="hidden" name="what" value="done"><input type="hidden" name="r" value="'.$id.'"><button type="submit" aria-pressed="'.($x['done']?'true':'false').'">'.($x['done']?'✓ Avaldatud':'Avaldatud').'</button></form></div>'
            .'<details class="mv37"><summary>Muuda</summary><div><a class="btn95" href="'.pp203700_url($a,$id).'">Ava ja muuda</a><form method="post">'.$hid.'<input type="hidden" name="what" value="move"><input type="hidden" name="r" value="'.$id.'"><label>Kuupäev<input type="date" name="date" required value="'.$x['date'].'"></label><button type="submit">Muuda päeva</button></form>'
            .'<form method="post">'.$hid.'<input type="hidden" name="what" value="del"><input type="hidden" name="r" value="'.$id.'"><button type="submit" class="danger">Kustuta</button></form></div></details></div></li>';};
    $list=static function(array $L)use($row):string{$s='<ul class="ls37">';foreach($L as $id=>$x)$s.=$row((string)$id,$x);return $s.'</ul>';};
    if($next)$o.=$list($next);if($old)$o.='<details class="old37"><summary>Möödunud <small>'.count($old).'</small></summary>'.$list($old).'</details>';
    return $o.'<p class="hint95">OS ei postita ise. Salvesta pilt, kopeeri tekst ja lisa need Facebookis või Instagramis.</p></section>';
}

/** (89) */
function pp203700_puha_page(array $c,string $today): string {
    $e='pp19950_e';$B=array_keys(pp19950_brands($c['ids']));$top=[];foreach($B as $b)$top[$b]=(string)array_key_first(pp203700_order($c,$b));
    $o='<section class="panel wide k95 ph37"><header><h2>Pühad</h2></header><div class="gr37">';
    foreach(pp203700_puha_days($today) as $k=>$d){$n=(int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($d))->format('%r%a');$dt=new DateTimeImmutable($d);
        $o.='<article><h3>'.PP203700_PUHA[$k][0].' <small>'.(int)$dt->format('j').'.'.$dt->format('m.Y').' · '.($n<=0?'praegu':($n===1?'homme':$n.' päeva pärast')).'</small></h3><div class="kt37'.(count($B)>1?' two37':'').'">';
        foreach($B as $b){$a=pp203700_kit($k,$b,$top[$b]);$o.='<a class="th37" href="'.pp203700_url($a).'" data-o37="'.$e((string)json_encode($a,JSON_UNESCAPED_UNICODE)).'"><canvas width="432" height="540" role="img" aria-label="'.$e(PP203700_BR[$b][0].': '.$a['t']).'"></canvas><span class="btn95">'.(count($B)>1?PP203700_BR[$b][0]:'Ava ja muuda').'</span></a>';}
        $o.='</div></article>';}
    return $o.'</div><p class="hint95">Vajuta pildile: saad vahetada pitsat, lisada hinna ja teha story, plakati, ekraanipildi või video.</p></section>';
}
