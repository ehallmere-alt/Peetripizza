<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.90 — Robinsoni OS → Pitseeriad → Koduleht → «Menüü ja hinnad»
 * (owner 24.12 «Все акции, меню и цены пока бери с сайта», «давай подключим papa pizza», «Я про админку»).
 *
 * READ ONLY. The server opens the same public pages a customer opens, without a login and without keeping cookies:
 *   /telli                 — the list of pizzerias (name → page address)          kept 24 h
 *   /pizzeria/<slug>       — menu, prices and kombos of that one pizzeria         kept 1 h
 *   /api/pizzeria-list    — Pappa Pizza only: open / KINNI, Ooteaeg, hours        kept 5 min
 *   /kampaania, /püsisoodustused — the text of the campaign and the discounts     kept 6 h
 * on peetripizza.ee and pappapizza.ee (the same platform, two brands). Nothing is ever sent, no cart is touched.
 * The menu itself is the JSON «window.initialReactState» inside the pizzeria page; what we do not know is left out.
 *
 * Live shops: a page is asked only when somebody looks at it and our copy is old. When a site does not answer, it is left
 * alone for 5 minutes and the last good copy is shown with its time. No customer data anywhere.
 */
require_once __DIR__.'/site-ids-v19900.php';
const PP19880_SITES=['peetri'=>'https://peetripizza.ee','pappa'=>'https://pappapizza.ee'];
const PP19880_TTL=['points'=>300,'list'=>86400,'menu'=>3600,'offers'=>21600];
const PP19880_DOWN=300;        // a site that did not answer is not asked again for this many seconds
const PP19880_KEEP=30*86400;   // a copy nobody refreshed is deleted after this

function pp19880_dir(): string {return dirname(__DIR__).'/private_data/site-menu-v19880';}
function pp19880_read(string $f): ?array {
    $p=pp19880_dir().'/'.$f.'.json';if(!is_file($p))return null;
    $j=json_decode((string)@file_get_contents($p),true);return is_array($j)?$j:null;
}
function pp19880_write(string $f,array $j): void {
    $d=pp19880_dir();if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))return;
    $s=json_encode($j,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);if(!is_string($s))return;
    $p=$d.'/'.$f.'.json';$t=$p.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($t,$s)!==false){@chmod($t,0600);if(!@rename($t,$p))@unlink($t);}
}

/** One public page as text, or null. $gone = the site answered, but there is no such page. */
function pp19880_get(string $brand,string $path,?bool &$gone=null): ?string {
    $gone=false;if(!function_exists('curl_init')||!isset(PP19880_SITES[$brand]))return null;
    $h=curl_init(PP19880_SITES[$brand].$path);
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>7,CURLOPT_ENCODING=>'',
        CURLOPT_HTTPHEADER=>['Accept: text/html, application/json','Accept-Language: et'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'RobinsoniOS/19.90 (read only)']);
    $b=curl_exec($h);$c=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    if(!$err&&($c===404||$c===410||($c>=300&&$c<400))){$gone=true;return null;}
    return !$err&&$c===200&&is_string($b)&&strlen($b)<4000000?$b:null;
}

/**
 * A kept copy or a fresh one: ['at'=>…,'d'=>…,'stale'=>bool] or null when there never was one.
 * $parse(html) returns the array to keep, or null when the page does not look as expected (then the old copy stays).
 */
function pp19880_cached(string $brand,string $key,string $kind,string $path,callable $parse,int $now): ?array {
    $f=$brand.'-'.$key;$old=pp19880_read($f);$has=is_array($old['d']??null);
    if($has&&$now-(int)($old['at']??0)<PP19880_TTL[$kind])return ['at'=>(int)$old['at'],'d'=>$old['d'],'stale'=>false];
    $keep=$has?['at'=>(int)$old['at'],'d'=>$old['d'],'stale'=>true]:null;
    if($now-(int)($old['tried']??0)<PP19880_DOWN)return $keep;                       // this page failed a moment ago
    $down=pp19880_read($brand.'-down');if($now-(int)($down['at']??0)<PP19880_DOWN)return $keep; // the whole site did
    $d=pp19880_dir();if(!is_dir($d))@mkdir($d,0700,true);
    $l=@fopen($d.'/'.$brand.'.lock','c');                                            // two open OS pages never ask twice
    if($l&&!flock($l,LOCK_EX|LOCK_NB)){fclose($l);return $keep;}
    try{
        $html=pp19880_get($brand,$path,$gone);
        if($html===null&&!$gone)pp19880_write($brand.'-down',['at'=>$now]);
        $new=$html!==null?$parse($html):null;
        if($new!==null){pp19880_write($f,['at'=>$now,'d'=>$new]);return ['at'=>$now,'d'=>$new,'stale'=>false];}
        pp19880_write($f,array_merge($has?$old:[],['tried'=>$now]));
        return $keep;
    }finally{if($l){flock($l,LOCK_UN);fclose($l);}}
}

/* ---------------- reading the pages ---------------- */

function pp19880_txt(mixed $v,int $max=120): string {
    if(!is_string($v)&&!is_numeric($v))return '';
    return mb_substr(trim(preg_replace('/\s+/u',' ',(string)$v)??''),0,$max,'UTF-8');
}
/** Euros of the site → cents, or null. */
function pp19880_cents(mixed $v): ?int {return is_int($v)||is_float($v)||(is_string($v)&&is_numeric($v))?((float)$v>=0&&(float)$v<10000?(int)round((float)$v*100):null):null;}

/** /telli → [slug=>['n'=>name,'r'=>town]] */
function pp19880_parse_list(string $html): ?array {
    if(!preg_match_all('~<a class="location\b[^"]*"\s+href="[^"]*/pizzeria/([a-z0-9-]{2,80})"[^>]*>(.*?)</a>~su',$html,$m,PREG_SET_ORDER))return null;
    $o=[];$t=static fn(string $s):string=>pp19880_txt(html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8'),100);
    foreach($m as $x){
        if(!preg_match('~class="location__title"[^>]*>(.*?)</div>~su',$x[2],$n))continue;
        $name=$t($n[1]);if($name==='')continue;
        $o[$x[1]]=['n'=>$name,'r'=>preg_match('~class="location__pretitle"[^>]*>(.*?)</span>~su',$x[2],$r)?$t($r[1]):''];
    }
    return $o?:null;
}

/** v20.48 (175): true/false = the site shows a real photo / its grey placeholder, null = the page does not say. */
function pp19880_has_img(array $p): ?bool {
    if(!array_key_exists('image',$p))return null;
    $s=is_array($p['image'])?(string)($p['image']['srcset']??''):(string)$p['image'];
    return $s!==''&&!str_contains($s,'placehold');
}

/** /pizzeria/<slug> → menu of that pizzeria */
function pp19880_parse_menu(string $html): ?array {
    $a=strpos($html,'window.initialReactState');if($a===false)return null;
    $a=strpos($html,'{',$a);$b=$a===false?false:strpos($html,'</script>',$a);if($b===false)return null;
    $j=json_decode(rtrim(rtrim(substr($html,$a,$b-$a)),';'),true);
    if(!is_array($j)||!is_array($j['productsData']['pizzas']??null))return null;
    $P=$j['productsData'];$o=['pizzas'=>[],'groups'=>[],'combos'=>[]];
    foreach(array_slice($P['pizzas'],0,200) as $p){
        if(!is_array($p)||($n=pp19880_txt($p['name']??null))==='')continue;
        $tp=[];$ti=[];foreach((array)($p['originalToppings']??[]) as $x)if(is_array($x)&&($s=pp19880_txt($x['name']??null,60))!==''){$tp[]=$s;$ti[]=(int)($x['id']??0);} // v20.98: ti = site ids of t, same order
        $lb=[];foreach((array)($p['labels']??[]) as $x)if(is_array($x)&&($s=pp19880_txt($x['name']??null,40))!=='')$lb[]=$s;
        $o['pizzas'][]=['n'=>$n,'c'=>pp19880_cents($p['minPrice']??null),'t'=>$tp,'ti'=>$ti,'l'=>$lb,'hh'=>!empty($p['isHalfAndHalf']),'free'=>(int)($p['freeCustomToppings']??0),'img'=>pp19880_has_img($p)];
    }
    if(!$o['pizzas'])return null;
    $cat=[];foreach((array)($j['productCategories']??[]) as $c)if(is_array($c)&&isset($c['id']))$cat[(int)$c['id']]=pp19880_txt($c['name']??null,60);
    $G=array_fill_keys(array_keys($cat),[]);
    foreach(array_slice((array)($P['simpleProducts']??[]),0,300) as $p){
        if(!is_array($p)||($n=pp19880_txt($p['name']??null))==='')continue;
        $k=(int)($p['categoryId']??0);if(!isset($cat[$k]))$cat[$k]=pp19880_txt($p['categoryName']??null,60)?:'Muu';
        $G[$k][]=['n'=>$n,'c'=>pp19880_cents($p['unitPrice']??null),'t'=>pp19880_txt($p['description']??null,240),'off'=>(int)round((float)($p['discountPercentage']??0)),'img'=>pp19880_has_img($p)];
    }
    foreach($G as $k=>$items)if($items)$o['groups'][]=['n'=>$cat[$k]?:'Muu','items'=>$items];
    foreach(array_slice((array)($P['combos']??[]),0,60) as $c){
        if(!is_array($c)||($n=pp19880_txt($c['name']??null))==='')continue;
        $ln=[];foreach((array)($c['contents']['lines']??[]) as $x)if(is_array($x)&&($s=pp19880_txt(($x['countLabel']??'').' '.($x['name']??'').' '.($x['detail']??''),120))!=='')$ln[]=$s;
        if(!$ln)foreach(preg_split('/\R/u',(string)($c['description']??''))?:[] as $x)if(($s=pp19880_txt($x))!=='')$ln[]=$s;
        $o['combos'][]=['n'=>$n,'t'=>array_slice($ln,0,20),'c'=>pp19880_cents($c['price']['discounted']??null),'was'=>pp19880_cents($c['price']['original']??null)];
    }
    $lv=[];foreach((array)($j['deliveryCostLevels']??[]) as $x)if(is_array($x)&&($s=pp19880_cents($x['cost']??null))!==null)$lv[]=['from'=>pp19880_cents($x['threshold']??0)??0,'c'=>$s];
    $o['delivery']=!empty($j['deliveryEnabled'])?$lv:[];if(is_bool($j['deliveryEnabled']??null))$o['del']=$j['deliveryEnabled']; /* v21.0.72 */$o['fee']=pp19880_cents($j['serviceFee']??null);
    return $o;
}

/** /kampaania, /püsisoodustused → [[isHeading,text],…] */
function pp19880_parse_text(string $html): ?array {
    $a=strpos($html,'<div class="page__main"');$b=$a===false?false:strpos($html,'<footer',$a);if($b===false)return null;
    $s=substr($html,$a,$b-$a);$s=preg_replace('~<(script|style|svg)\b.*?</\1>~su','',$s)??'';
    $s=preg_replace('~<h1\b.*?</h1>~su','',$s)??'';
    $s=preg_replace(['~<h[2-6]\b[^>]*>~u','~</h[2-6]>|</p>|</li>|</div>|<br\s*/?>~u'],["\n\x01","\n"],$s)??'';
    $s=html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8');$o=[];
    foreach(explode("\n",$s) as $l){
        $hd=str_contains($l,"\x01");$l=pp19880_txt(str_replace("\x01",'',$l),400);if($l==='')continue;
        $k=count($o)-1;if($hd&&$k>=0&&$o[$k][0]){$o[$k][1].=' '.$l;continue;} // one heading cut into several <h3>
        $o[]=[$hd,$l];
    }
    return array_slice($o,0,60); // empty = the page is there, nothing on it
}

/* ---------------- what the page needs ---------------- */

function pp19880_list(string $brand,int $now): array {$r=pp19880_cached($brand,'list','list','/telli','pp19880_parse_list',$now);return $r['d']??[];}
function pp19880_menu(string $brand,string $slug,int $now): ?array {return pp19880_cached($brand,'m-'.$slug,'menu','/pizzeria/'.$slug,'pp19880_parse_menu',$now);}
function pp19880_offers(string $brand,int $now): array {
    return ['now'=>pp19880_cached($brand,'kampaania','offers','/kampaania','pp19880_parse_text',$now),
            'always'=>pp19880_cached($brand,'pysi','offers','/p%C3%BCsisoodustused','pp19880_parse_text',$now)];
}
function pp19880_cleanup(int $now): void {foreach(glob(pp19880_dir().'/*.json')?:[] as $f)if($now-(int)@filemtime($f)>PP19880_KEEP)@unlink($f);}

/** Our pizzeria names → page on the site: the same name, or for Pappa one name inside the other. */
function pp19880_match(array $names,array $list,bool $loose): ?string {
    $k=static fn(string $s):string=>preg_replace('/[^\p{L}\p{N}]+/u','',mb_strtolower($s,'UTF-8'))??'';
    foreach($names as $n){$n=$k((string)$n);if($n==='')continue;foreach($list as $slug=>$r)if($k($r['n'])===$n)return (string)$slug;}
    if($loose)foreach($names as $n){
        $n=$k(preg_replace('/pappa|pizza/iu','',(string)$n)??'');if(mb_strlen($n,'UTF-8')<4)continue;
        foreach($list as $slug=>$r){$x=$k($r['n']);if(preg_match('/'.preg_quote($n,'/').'(?!\d)/u',$x)||preg_match('/'.preg_quote($x,'/').'(?!\d)/u',$n))return (string)$slug;}
    }
    return null;
}

/* ---------------- Pappa Pizza points (owner 24.12 «Не вижу в админке вообще папа пицц») ---------------- */
/*
 * pappapizza.ee is a separate site with its OWN pizzeria numbers: 2 is Nõmme there and Saaremaa on peetripizza.ee. Everything
 * in private_data/ is kept by number, so a Pappa number must NEVER get into pp_locations() / $ids as it is. Here the points
 * are only shown, from the public list, by name.
 */
/** /api/pizzeria-list → [['id' (ours),'n','r','closed','wait','hours'],…] */
function pp19900_parse_points(string $raw): ?array {
    $j=json_decode($raw,true);if(is_array($j['data']??null))$j=$j['data'];if(!is_array($j))return null;$o=[];
    foreach(array_slice($j,0,200) as $r){
        if(!is_array($r)||($n=pp19880_txt($r['name']??null,100))===''||(int)($r['id']??0)<1)continue;
        $o[]=['id'=>pp19900_our_id('pappa',(int)$r['id']),'n'=>$n,'r'=>pp19880_txt($r['region']['name']??null,60),'closed'=>!empty($r['is_temporarily_closed']),
            'wait'=>isset($r['wait_time_minutes'])?(int)$r['wait_time_minutes']:null,'hours'=>is_array($r['opening_hours']??null)?$r['opening_hours']:[]];
    }
    return $o?:null;
}
/** Today by the clock: [open now, «11–22» | «suletud» | «»] */
function pp19900_hours(array $hours,DateTimeImmutable $t): array {
    $d=(int)$t->format('N');$h=(int)$t->format('G')+(int)$t->format('i')/60;
    foreach($hours as $x){if(!is_array($x)||!in_array($d,array_map('intval',(array)($x['days']??[])),true))continue;
        if(($x['mode']??'')!=='range')return [false,'suletud'];
        $a=(float)($x['fromHour']??0);$b=(float)($x['toHour']??0);return [$h>=$a&&$h<$b,(int)$a.'–'.(int)$b];}
    return [false,''];
}
/** The Pappa points that are not in Robinsoni OS as pizzerias yet (owner only). */
function pp19900_points_html(array $ids,callable $nameOf,DateTimeZone $tz,int $now): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $r=pp19880_cached('pappa','points','points','/api/pizzeria-list','pp19900_parse_points',$now);$P=$r['d']??[];
    $as=[];foreach($P as $k=>$x)$as[$k]=['n'=>$x['n']];
    foreach($ids as $id)if(pp1848_brand((int)$id)==='pappa'&&($k=pp19880_match([$nameOf((int)$id)],$as,true))!==null)unset($P[(int)$k]);
    // v19.91: Pappa points are ordinary pizzerias of OS now; here only one OS does not show yet, never a hidden one
    foreach(pp1847_overrides()['hidden'] as $h)foreach($P as $k=>$x)if((int)$x['id']===(int)$h)unset($P[$k]);
    if($r&&!$P)return '';
    $o='<section class="panel wide pp90" id="pappa90"><header><h2><img class="bl95" src="../assets/brand-pappa-v1895.png" alt="" width="20" height="20">Pappa Pizza <small>'.count($P).'</small></h2></header>';
    if(!$r)return $o.'<p class="empty">Pappa Pizza koduleht ei vastanud. Proovime 5 minuti pärast uuesti.</p></section>';
    $list=pp19880_list('pappa',$now);$t=(new DateTimeImmutable('@'.$now))->setTimezone($tz);
    $o.='<p class="nt88">Seis kodulehelt pappapizza.ee'.($r['stale']?', '.$e((new DateTimeImmutable('@'.$r['at']))->setTimezone($tz)->format('d.m H:i')):'').'.</p><ul>';
    foreach($P as $x){[$open,$hr]=pp19900_hours($x['hours'],$t);
        $slug=pp19880_match([$x['n']],$list,false);
        $st=$x['closed']?'<b class="k90">KINNI</b>':($open?'<b class="l90">Lahti</b>':'<b class="s90">Suletud</b>');
        $o.='<li><span class="n90"><b>'.$e($x['n']).'</b>'.($x['r']!==''&&!str_contains($x['n'],$x['r'])?'<small>'.$e($x['r']).'</small>':'').'</span><span class="st90">'.$st.($hr!==''&&$hr!=='suletud'?'<small>täna '.$e($hr).'</small>':'').'</span>'
            .'<span class="w90">'.($x['wait']!==null?$x['wait'].' min':'—').'</span>'.($slug!==null?'<a href="?v=hinnad&amp;br=pappa&amp;p='.$e($slug).'">Menüü</a>':'<span></span>').'</li>';}
    return $o.'</ul></section>';
}

/* ---------------- the page ---------------- */

/** Juhtimine | Menüü ja hinnad (inside Koduleht). */
function pp19880_tabs(bool $menu): string {
    if(function_exists('pp203000_next'))return ''; // v20.30 (1): the menu of the site is Menüü → Hinnad
    return '<nav class="tabs88" aria-label="Koduleht"><a href="?v=koduleht"'.($menu?'':' aria-current="page"').'>Juhtimine</a><a href="?v=koduleht&amp;osa=menuu"'.($menu?' aria-current="page"':'').'>Menüü ja hinnad</a></nav>';
}
/** $c as in pp19860_page(). The owner may look at every pizzeria of both brands, a Juhataja only at his own. */
function pp19880_page(array $c): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $eur=static fn(?int $x):string=>$x===null?'—':number_format($x/100,2,',','').' €';
    $now=(int)$c['now'];$boss=(bool)$c['boss'];$g=(array)$c['get'];
    $when=static function(int $t)use($c,$now):string{$d=(new DateTimeImmutable('@'.$t))->setTimezone($c['tz']);return $d->format($d->format('Y-m-d')===(new DateTimeImmutable('@'.$now))->setTimezone($c['tz'])->format('Y-m-d')?'H:i':'d.m H:i');};
    pp19880_cleanup($now);
    $o=pp19880_tabs(true);
    $own=['peetri'=>[],'pappa'=>[]];foreach($c['ids'] as $id)$own[pp1848_brand((int)$id)][]=(int)$id;
    $brands=$boss?['peetri','pappa']:array_keys(array_filter($own));
    if(!$brands)return $o.'<section class="panel wide mn88"><p class="empty">Pitseeriaid pole.</p></section>';
    $br=is_string($g['br']??null)&&in_array($g['br'],$brands,true)?$g['br']:$brands[0];$bn=$br==='pappa'?'Pappa Pizza':'Peetri Pizza';
    $list=pp19880_list($br,$now);
    // which pages belong to our pizzerias (the site's own name of that id first, then the name in Robinsoni OS)
    $site=[];if(function_exists('pp1815_upstream_list'))foreach(pp1815_upstream_list() as $l)if(is_array($l))$site[(int)($l['id']??0)]=(string)($l['name']??'');
    $mine=[];foreach($own[$br] as $id){$s=pp19880_match([$site[$id]??'',($c['nameOf'])($id)],$list,$br==='pappa');if($s!==null)$mine[$s]=($c['nameOf'])($id);}
    $can=$boss?array_keys($list):array_keys($mine);
    $p=is_string($g['p']??null)&&in_array($g['p'],$can,true)?$g['p']:(string)(array_key_first($mine)??($can[0]??''));

    $o.='<section class="panel wide mn88" id="menuu88"><header><h2>'.pp1895_ico('pizza').'Menüü ja hinnad kodulehel</h2></header><p class="nt88">Nii näeb klient. Siit muuta ei saa.</p>';
    if(count($brands)>1){$o.='<nav class="br88" aria-label="Bränd">';foreach(['peetri'=>'Peetri Pizza','pappa'=>'Pappa Pizza'] as $k=>$v)$o.='<a class="'.$k.'88" href="?v=hinnad&amp;br='.$k.'"'.($k===$br?' aria-current="page"':'').'>'.$v.'</a>';$o.='</nav>';}
    if($p===''){
        $GLOBALS['pp215500_noprint']=true;
        $o.='<p class="empty">'.($list?'Selle pitseeria lehte kodulehelt ei leitud.':$bn.' koduleht ei vastanud. Proovime 5 minuti pärast uuesti.').'</p></section>';
        return $o;
    }
    if(count($can)>1){
        $opt=static function(array $slugs)use($list,$mine,$p,$e):string{$h='';foreach($slugs as $s)$h.='<option value="'.$e((string)$s).'"'.((string)$s===$p?' selected':'').'>'.$e($mine[$s]??$list[$s]['n']).'</option>';return $h;};
        $rest=array_values(array_diff($can,array_keys($mine)));
        $o.='<form method="get" class="pf88"><input type="hidden" name="v" value="hinnad"><input type="hidden" name="br" value="'.$br.'"><label for="p88">Pitseeria</label><select id="p88" name="p">'
            .($mine&&$rest?'<optgroup label="Minu pitseeriad">'.$opt(array_keys($mine)).'</optgroup><optgroup label="Teised">'.$opt($rest).'</optgroup>':$opt($mine?array_keys($mine):$rest)).'</select><button type="submit">Näita</button></form>';
    }
    $m=pp19880_menu($br,$p,$now);$url=PP19880_SITES[$br].'/pizzeria/'.$p;
    $o.='<div class="hd88"><h3>'.$e($mine[$p]??$list[$p]['n']).'</h3><p>'.($m?($m['stale']?'<b class="old88">Uut seisu ei saanud, siin on seis '.$e($when($m['at'])).'</b>':'Loetud '.$e($when($m['at']))).' · ':'').'<a href="'.$e($url).'" target="_blank" rel="noopener noreferrer">Ava kodulehel ↗</a></p></div>';

    // offers: kombos of this pizzeria + the campaign and discount pages of the brand
    $of=pp19880_offers($br,$now);$d=$m['d']??null;
    if(!empty($m['d'])&&function_exists('pp204800_menu_html'))$o.=pp204800_menu_html($m['d']); // v20.48 (175)
    $kn=($d&&$d['combos'])||!empty($of['now']['d'])||!empty($of['always']['d']); // v21.1.3: no campaign = one line, not a part of the page
    if($d){$o.='<nav class="to69 ju91" aria-label="Lehe osad">'.($kn?'<a class="btn95" href="#kamp91">Kampaaniad</a>':'').'<a class="btn95" href="#pits91">Pitsad <em>'.count($d['pizzas']).'</em></a>';if($d['groups'])$o.='<a class="btn95" href="#muu91">'.(count($d['groups'])===1?$e($d['groups'][0]['n']):'Joogid ja muu').' <em>'.array_sum(array_map(static fn($G)=>count($G['items']),$d['groups'])).'</em></a>';$o.='</nav>';} // v20.91 (3)
    $o.=$kn?'<h3 class="t88" id="kamp91">Kampaaniad</h3>':'<p class="nt88">Praegu kampaaniaid ei leitud.</p>';
    if($d&&$d['combos']){$o.='<ul class="cb88">';foreach($d['combos'] as $x){$save=$x['was']!==null&&$x['c']!==null?$x['was']-$x['c']:0;
        $o.='<li><b>'.$e($x['n']).'</b><p>'.implode('<br>',array_map($e,$x['t'])).'</p><div class="pr88"><strong>'.$e($eur($x['c'])).'</strong>'.($save>0?'<s>'.$e($eur($x['was'])).'</s><span>−'.$e($eur($save)).'</span>':'').'</div></li>';}
        $o.='</ul>';}
    $lines=static function(array $L)use($e):string{$h='';foreach($L as $x)$h.=$x[0]?'<h4>'.$e($x[1]).'</h4>':'<p>'.$e($x[1]).'</p>';return $h;};
    if(!empty($of['now']['d'])){$o.='<div class="kp88"><b>Kampaania</b>'.$lines($of['now']['d']).'</div>';}
    if(!empty($of['always']['d'])){$o.='<details class="ps88"><summary>Püsisoodustused</summary><div>'.$lines($of['always']['d']).'</div></details>';}

    if(!$d){return $o.'<p class="empty">Menüüd ei õnnestunud lugeda. Proovime 5 minuti pärast uuesti.</p></section>';}
    // pizzas
    $co45=$boss?pp214500_costs((array)$d['pizzas'],$br):[];$hk45=(bool)array_filter($co45); // v21.0.45 (260)
    $o.='<h3 class="t88" id="pits91">Pitsad <small>'.count($d['pizzas']).'</small></h3>'.($boss?pp214500_intro($co45):'').'<label class="ko80"><input type="checkbox"> Näita koostist</label><ul class="it88'.($hk45?' hk45':'').'">'.($hk45?'<li class="hd98" aria-hidden="true"><span>Hind</span><span>Omahind</span><span>Jääb</span></li>':'');
    foreach($d['pizzas'] as $i45=>$x){
        $t=$x['hh']?'Kaks pitsat, üks kummalegi poolele':implode(', ',$x['t']).($x['free']>0?($x['t']?', ':'').$x['free'].' lisandit kliendi valikul':'');
        $o.='<li>'.pp207000_pic((string)$x['n'],[$br]).'<div><b>'.$e($x['n']).'</b>'.($x['l']?'<span class="lb88">'.$e(implode(' · ',$x['l'])).'</span>':'').'<p>'.$e($t).'</p></div>'.($hk45?pp214500_cells($x['c'],$co45[$i45]):'<span class="c88"><small>alates</small> '.$e($eur($x['c'])).'</span>').'</li>';}
    $o.='</ul>';
    if($d['groups'])$o.='<div id="muu91">';
    foreach($d['groups'] as $i=>$G){
        $c91=array_filter(array_column($G['items'],'c'),'is_int'); // v21.0.91: a menu has up to 200 drinks and sweets, the pizzas stay open
        $o.='<details class="fo78 gr91" id="osa91-'.(int)$i.'"><summary>'.$e($G['n']).' <small>'.count($G['items']).($c91?' · '.$e(min($c91)===max($c91)?$eur(min($c91)):number_format(min($c91)/100,2,',','').'–'.$eur(max($c91))):'').'</small></summary><ul class="it88">';
        foreach($G['items'] as $x)$o.='<li>'.pp209100_photo((string)$x['n'],$br).'<div><b>'.$e($x['n']).'</b>'.($x['off']>0?'<span class="lb88">−'.$x['off'].'%</span>':'').($x['t']!==''?'<p>'.$e($x['t']).'</p>':'').'</div><span class="c88">'.$e($eur($x['c'])).'</span></li>';
        $o.='</ul></details>';
    }
    if($d['groups'])$o.='</div>';
    $f=[];foreach($d['delivery'] as $x)$f[]='kohaletoomine '.($x['from']>0?'alates '.$eur($x['from']).' tellimusest ':'').($x['c']>0?$eur($x['c']):'tasuta');
    if($d['fee'])$f[]='teenustasu '.$eur($d['fee']);
    if($f)$o.='<p class="fe88">'.$e(mb_strtoupper(mb_substr($f[0],0,1,'UTF-8'),'UTF-8').mb_substr(implode(' · ',$f),1,null,'UTF-8')).'</p>';
    return $o.'</section>';
}
