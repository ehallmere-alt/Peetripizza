<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.38 — Robinsoni OS → Kampaaniad → «Ekraanid» (owner 25.12 picked 97, 98 and «в пиццериях есть экраны, тут реклама,
 * ей будем управлять тоже из OS»). A screen is any browser that has tv.php open.
 *   kava  = a programme: an ordered list of parts (menu, hits, kombos, text, picture, video) with seconds and «when»
 *   ekraan = one screen: a pizzeria, a name and a kava. Prices and pizzas always come from the page of ITS pizzeria.
 * private_data/os-ekraanid-v203800.json {'k':{kid:{n,c,l:[…]}},'s':{sid:{c,id,n,k}},'m':{mid:{n,x,b,at}},'p':{number:{t,at,c?}}}
 * private_data/os-ekraanid-seis-v203800.json {sid:[seen,width,height]}   private_data/ekraanid-v203800/<mid>.<ext> = uploaded files
 * tv.php is public: whoever has the long code sees only what the screen on the wall shows. No customer data, no orders.
 */
if(is_file(__DIR__.'/os-reklaam-v203700.php'))require_once __DIR__.'/os-reklaam-v203700.php'; // ads made in Kampaaniad → Reklaam
require_once __DIR__.'/os-ekraanid2-v204200.php'; // v20.44: ready programmes, campaigns by themselves, side by side, silent screens
const PP203800_FILE='os-ekraanid-v203800.json';
const PP203800_SEEN='os-ekraanid-seis-v203800.json';
const PP203800_LIVE=600;            // a screen reports every minute, written every 5 minutes; older than this = off
const PP203800_PAIR=1800;           // the four digits on a new screen are good for half an hour
const PP203800_IMG=8*1048576;const PP203800_VID=80*1048576;const PP203800_ALL=500*1048576;
const PP203800_EXT=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','mp4'=>'video/mp4'];
const PP203800_SEC=[6,8,10,12,15,20,30,60];
const PP203800_T=['pitsad'=>['Kõik pitsad','Fotod, koostis ja hinnad, 8 pitsat korraga',12],'hitid'=>['Hitid','6 enim müüdud pitsat suurelt',10],'top3'=>['Meie top 3','Eelmise kuu lemmikud selles pitseerias',12],'kombod'=>['Kombod','Kodulehe kombod ja hinnad',12],
    'lisad'=>['Joogid ja muu','Kõik peale pitsade, ilma alkoholita',12],'boonus'=>['Boonused','10 lõiku = 1 pitsa, ainult Peetri Pizza',10],'tekst'=>['Oma tekst','Suur tekst ja hind',10],'reklaam'=>['Reklaam','Osast Reklaam',10],'fail'=>['Pilt või video','Sinu fail',10],'puha'=>['Püha','Järgmise püha reklaam',10]];
const PP203800_ICO='<svg class="i95" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>';
const PP203800_DAYS=['all'=>'Iga päev','er'=>'E–R','lp'=>'L ja P'];

function pp203800_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp203800_dir(): string {return dirname(__DIR__).'/private_data/ekraanid-v203800';}
function pp203800_read(): array {$j=pp1881m_read(PP203800_FILE);return ['k'=>(array)($j['k']??[]),'s'=>(array)($j['s']??[]),'m'=>(array)($j['m']??[]),'p'=>(array)($j['p']??[])];}
function pp203800_new(int $n): string {return bin2hex(random_bytes($n));}
function pp203800_item(string $t,string $x=''): array {return ['i'=>pp203800_new(3),'t'=>$t,'s'=>PP203800_T[$t][2],'a'=>'','b'=>'','d'=>'all','to'=>'','x'=>$x];}
/** The first programme is made by itself, so a new screen shows the menu at once. */
function pp203800_first(array $j): array {
    if(!$j['k'])$j['k'][pp203800_new(4)]=['n'=>'Põhikava','c'=>'v'.pp203800_new(8),'l'=>[pp203800_item('hitid'),pp203800_item('pitsad'),pp203800_item('kombod')]];
    return $j;
}
function pp203800_save(callable $fn): bool {
    return pp19950_update(PP203800_FILE,static function(array $j)use($fn):?array{return $fn(pp203800_first(['k'=>(array)($j['k']??[]),'s'=>(array)($j['s']??[]),'m'=>(array)($j['m']??[]),'p'=>(array)($j['p']??[])]));});
}

/* ---------------- files ---------------- */

/** Extension by the bytes, '' = not a file a screen can show. 'mov' / 'hevc' = a phone video most screens can not play. v20.86: a .mov with
 *  H.264 inside (what an iPhone gives to a web page) is taken as mp4. */
function pp203800_kind(string $path): string {
    $h=(string)@file_get_contents($path,false,null,0,64);
    if(str_starts_with($h,"\xFF\xD8\xFF"))$x='jpg';elseif(str_starts_with($h,"\x89PNG\r\n\x1a\n"))$x='png';elseif(str_starts_with($h,'RIFF')&&substr($h,8,4)==='WEBP')$x='webp';
    elseif(substr($h,4,4)==='ftyp'){
        $f=@fopen($path,'rb');if(!$f)return '';$tail='';$avc=false;$hevc=false;
        while(!feof($f)){$b=$tail.(string)fread($f,1048576);if(str_contains($b,'hvc1')||str_contains($b,'hev1'))$hevc=true;if(str_contains($b,'avc1')||str_contains($b,'avc3'))$avc=true;$tail=substr($b,-8);}
        fclose($f);return $avc?'mp4':($hevc?'hevc':(substr($h,8,4)==='qt  '?'mov':''));
    }else return '';
    $s=@getimagesize($path);return $s&&$s[0]>=200&&$s[1]>=200&&$s[0]<=8000&&$s[1]<=8000?$x:'';
}
/** One piece of an upload. Returns what the page shows: ['ok'=>1] | ['done'=>mid] | ['err'=>text]. */
function pp203800_upload(array $p,array $file,string $kid): array {
    $bad=static fn(string $t):array=>['err'=>$t];
    $u=(string)($p['u']??'');$off=(int)($p['off']??-1);$size=(int)($p['size']??0);$tmp=(string)($file['tmp_name']??'');
    if(!preg_match('/^[a-f0-9]{12}$/D',$u)||$off<0||$size<1||(int)($file['error']??1)!==0||$tmp===''||!is_uploaded_file($tmp))return $bad('Fail ei jõudnud kohale. Proovi uuesti.');
    if($size>PP203800_VID)return $bad('Video on liiga suur. Kuni '.(PP203800_VID>>20).' MB.');
    $J=pp203800_read();if(!isset($J['k'][$kid]))return $bad('Kava ei leitud. Laadi leht uuesti.');
    $d=pp203800_dir();if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))return $bad('Ei salvestunud. Proovi uuesti.');
    if($off===0){foreach(glob($d.'/*.part')?:[] as $f)if(time()-(int)@filemtime($f)>86400)@unlink($f);
        $sum=0;foreach($J['m'] as $m)$sum+=(int)($m['b']??0);if($sum+$size>PP203800_ALL||count($J['m'])>=80)return $bad('Ruum sai täis. Kustuta vanu faile.');}
    $part=$d.'/'.$u.'.part';$have=is_file($part)?(int)filesize($part):0;
    if($off!==$have)return $bad('Üleslaadimine katkes. Proovi uuesti.');
    $in=@fopen($tmp,'rb');$out=@fopen($part,'ab');if(!$in||!$out)return $bad('Ei salvestunud. Proovi uuesti.');
    $n=stream_copy_to_stream($in,$out);fclose($in);fclose($out);clearstatcache(true,$part);@chmod($part,0600);
    if($n===false||(int)filesize($part)!==$have+(int)filesize($tmp)||(int)filesize($part)>$size){@unlink($part);return $bad('Ei salvestunud. Proovi uuesti.');}
    if((int)filesize($part)<$size)return ['ok'=>1];
    $x=pp203800_kind($part);
    if(!isset(PP203800_EXT[$x])||($x!=='mp4'&&$size>PP203800_IMG)){@unlink($part);
        return $bad($x==='hevc'||$x==='mov'?'Seda videot ekraanid ei mängi. Vaja on MP4 (H.264). iPhone’is: videot valides vajuta „Options” ja vali „Most Compatible”.':($x!==''?'Pilt on liiga suur. Kuni '.(PP203800_IMG>>20).' MB.':'Sobib JPG, PNG, WebP või MP4 (H.264).'));}
    if($x==='mp4'&&@file_get_contents($part,false,null,8,4)==='qt  '&&($q=@fopen($part,'r+b'))){fseek($q,8);fwrite($q,'mp42');fclose($q);} // the same boxes, only the name of the wrapper
    if(!@rename($part,$d.'/'.$u.'.'.$x)){@unlink($part);return $bad('Ei salvestunud. Proovi uuesti.');}
    $name=pp1881m_text((string)($p['name']??''),60)?:'Fail';
    $sid=(string)($p['s']??'');$only=$sid!==''&&!empty($p['ainult']);
    $ok=pp203800_save(static function(array $j)use($u,$x,$size,$name,&$kid,$sid,$only):?array{if($only&&!pp207900_own($j,$sid,$kid))return null;if(!isset($j['k'][$kid])||count((array)$j['k'][$kid]['l'])>=40)return null;
        $j['m'][$u]=['n'=>$name,'x'=>$x,'b'=>$size,'at'=>time()];$j['k'][$kid]['l'][]=pp203800_item('fail',$u);return $j;});
    if(!$ok){@unlink($d.'/'.$u.'.'.$x);return $bad('Ei salvestunud. Kavas võib olla kuni 40 osa.');}
    return ['done'=>$u,'k'=>$kid];
}
/** v20.86 (Eddyk 26.12 «добавлять что хочу, любое видео или фото»): the screen shows only the owner's files. One programme per screen, made
 *  with the first file and found again later; the menu programme it showed before stays in the list. */
function pp207900_own(array &$j,string $sid,string &$kid): bool {
    if(!isset($j['s'][$sid]))return false;$k='';
    foreach($j['k'] as $x=>$v)if(($v['oma']??'')===$sid)$k=(string)$x;
    if($k===''){if(count($j['k'])>=30)return false;$k=pp203800_new(4);$j['k'][$k]=['n'=>mb_substr('Oma: '.$j['s'][$sid]['n'],0,40),'c'=>'v'.pp203800_new(8),'l'=>[],'ak'=>0,'oma'=>$sid];}
    $j['s'][$sid]['k']=$k;$kid=$k;return true;
}
/** Sends one uploaded file, also in pieces: a screen asks a video by ranges. */
function pp203800_send(string $mid): never {
    $m=preg_match('/^[a-f0-9]{12}$/D',$mid)?(pp203800_read()['m'][$mid]??null):null;$x=(string)($m['x']??'');
    $f=pp203800_dir().'/'.$mid.'.'.$x;if(!$m||!isset(PP203800_EXT[$x])||!is_file($f)){http_response_code(404);exit;}
    $n=(int)filesize($f);$a=0;$b=$n-1;
    header_remove('Pragma');header_remove('Expires');header('Content-Type: '.PP203800_EXT[$x]);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=31536000, immutable');header('Accept-Ranges: bytes');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    if(preg_match('/^bytes=(\d*)-(\d*)$/D',trim((string)($_SERVER['HTTP_RANGE']??'')),$r)&&($r[1]!==''||$r[2]!=='')){
        if($r[1]===''){$a=max(0,$n-(int)$r[2]);}else{$a=(int)$r[1];if($r[2]!=='')$b=min($b,(int)$r[2]);}
        if($a>$b||$a>=$n){http_response_code(416);header('Content-Range: bytes */'.$n);exit;}
        http_response_code(206);header("Content-Range: bytes $a-$b/$n");
    }
    header('Content-Length: '.($b-$a+1));if(($_SERVER['REQUEST_METHOD']??'')==='HEAD')exit;
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();while(ob_get_level()>0)ob_end_clean();
    $h=fopen($f,'rb');fseek($h,$a);$left=$b-$a+1;while($left>0&&!feof($h)&&!connection_aborted()){$c=(string)fread($h,min(262144,$left));if($c==='')break;echo $c;flush();$left-=strlen($c);}
    fclose($h);exit;
}

/* ---------------- what a screen shows ---------------- */

/** Menu of the pizzeria for a screen: the saved copy; it is refreshed at most once an hour and never twice at once (pp19880_cached). */
function pp203800_menu(int $id,int $now): array {
    $names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];foreach(pp_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
    foreach(pp1847_overrides()['names'] as $i=>$n)$names[(int)$i]=(string)$n;
    return pp203400_place_data($id,static fn(int $i):string=>$names[$i]??('Pitseeria '.$i),$now);
}
function pp203800_pic(string $src): string {return str_replace('../assets/','assets/',$src);}
/** Photo of a pizza of this brand only: Bolognese and Carbonara are a pasta too, with a photo of their own. */
function pp203800_photo(string $name,string $brand): string {
    $k=pp203000_key($name);foreach(pp20500_data()['pizzas'] as $p)if($p[0]===$brand&&$p[3]!==''&&pp203000_key((string)$p[1])===$k)return pp20500_url($p[3]);
    return '';
}
/** v20.86: the same pizza cut out, only for the screens: it lies on the yellow or red ground without a white square. No cut-out: the photo of
 *  the site. The menu behind the QR and the sheets keep pp203800_photo(), which has small copies for a phone. */
function pp207500_photo(string $name,string $brand): string {
    $s=pp203800_photo($name,$brand);$f='assets/reklaam-v203700/'.basename($s);
    return $s!==''&&is_file(dirname(__DIR__).'/'.$f)?'../'.$f:$s;
}
/** v20.86: the pizzas a combo names («2× Rustica»), up to five photos. */
function pp207500_pics(array $lines,string $brand): string {
    $o='';$n=0;foreach($lines as $t){$s=$n<5?pp207500_photo((string)preg_replace('/^\s*\d+\s*[×x]\s*/u','',(string)$t),$brand):'';if($s!==''){$n++;$o.='<img src="'.pp203800_e(pp203800_pic($s)).'" alt="">';}}
    return $o===''?'':'<div class="ph">'.$o.'</div>';
}
/** [key of the pizza => sold here in 30 days], best first; $by = [key => …] of the menu of today. */
function pp203800_sold(int $id,array $by,DateTimeImmutable $now): array {
    $z=[];
    try{foreach(pp1861_sum((array)(pp1847_point($id)['days']??[]),$now->modify('-30 days')->format('Y-m-d'),$now->modify('+1 day')->format('Y-m-d'))['z'] as $n=>$q){$k=pp203000_key((string)$n);if(isset($by[$k]))$z[$k]=($z[$k]??0)+(int)$q;}}catch(Throwable){}
    arsort($z);return $z;
}
/** The pizzas ($max, usually six) this pizzeria sold most in 30 days, by the menu of today; the menu order fills the rest. */
function pp203800_hits(int $id,array $pizzas,string $brand,DateTimeImmutable $now,int $max=6): array {
    $by=[];foreach($pizzas as $p)if(empty($p['hh'])&&$p['c']!==null)$by[pp203000_key((string)$p['n'])]=$p;$z=pp203800_sold($id,$by,$now);
    $o=[];foreach([array_keys($z),array_keys($by)] as $K)foreach($K as $k)if(count($o)<$max&&!isset($o[$k])&&pp203800_photo((string)$by[$k]['n'],$brand)!=='')$o[$k]=$by[$k];
    return array_values($o);
}
const PP203800_BIG=['pepperoni'=>'pepperoni','margherita'=>'margherita','peetri'=>'peetri','mafioso'=>'mafioso','cananas'=>'cananas','primavera verde'=>'primavera','bolognese'=>'bolognese'];
/** One part → ready pictures of the screen, as HTML. [] = nothing to show (then the screen goes on to the next part). */
function pp203800_slides(array $it,array $P,int $id,DateTimeImmutable $now): array {
    $e='pp203800_e';$eur='pp203400_eur';$d=$P['d'];$br=$P['br'];$o=[];
    $head=static fn(string $t):string=>'<header><img src="'.pp203800_pic($P['logo']).'" alt=""><h1>'.$t.'</h1></header>';
    $pz=static function(array $p,bool $big)use($br,$e,$eur):string{$s=pp207500_photo((string)$p['n'],$br);$k=pp203000_key((string)$p['n']);
        if($big&&$br==='peetri'&&isset(PP203800_BIG[$k])&&is_file(dirname(__DIR__).'/assets/reel-v1883/'.PP203800_BIG[$k].'.webp'))$s='assets/reel-v1883/'.PP203800_BIG[$k].'.webp';
        return '<li>'.($s!==''?'<img src="'.$e(pp203800_pic($s)).'" alt="">':'').'<b>'.$e($p['n']).'</b><p>'.$e(implode(', ',(array)$p['t'])).'</p><strong>'.$eur($p['c']).'</strong></li>';};
    switch($it['t']){
        case 'pitsad':if(!$d)return [];$L=array_values(array_filter($d['pizzas'],static fn($p)=>$p['c']!==null&&empty($p['hh'])));if(preg_match('~^([12])/2$~D',(string)$it['x'],$h))$L=array_slice($L,$h[1]==='1'?0:(int)ceil(count($L)/2),(int)ceil(count($L)/2));$n=max(1,(int)ceil(count($L)/8));
            foreach(array_chunk($L,8) as $i=>$c)$o[]='<section class="pz'.(count($c)<5?' n4':'').'">'.$head('Pitsad').'<ul>'.implode('',array_map(static fn($p)=>$pz($p,false),$c)).'</ul><footer>Hind on väikseima suuruse hind<span>'.($n>1?($i+1).' / '.$n:'').'</span></footer></section>';
            return $o;
        case 'hitid':if(!$d)return [];foreach(array_chunk(pp203800_hits($id,$d['pizzas'],$br,$now),3) as $c)if(count($c)===3)$o[]='<section class="ht">'.$head('Meie hitid').'<ul>'.implode('',array_map(static fn($p)=>$pz($p,true),$c)).'</ul><footer>Hind on väikseima suuruse hind<span></span></footer></section>';
            return $o;
        case 'top3':$x=pp204900_top_slide($P,$id,$now);return $x===''?[]:[$x]; // v20.49 (159)
        case 'kombod':$L=array_values(array_filter((array)($d['combos']??[]),static fn($c)=>$c['c']!==null&&!pp203400_alcohol((string)$c['n'].' '.implode(' ',(array)$c['t']))));
            foreach(array_chunk($L,3) as $c)$o[]='<section class="kb n'.count($c).'">'.$head('Kombod').'<ul>'.implode('',array_map(static fn($x)=>'<li>'.pp207500_pics((array)$x['t'],$br).'<b>'.$e($x['n']).'</b><p>'.implode('<br>',array_map($e,array_slice((array)$x['t'],0,7))).'</p><strong>'.($x['was']!==null&&$x['was']>$x['c']?'<s>'.$eur($x['was']).'</s> ':'').$eur($x['c']).'</strong></li>',$c)).'</ul></section>';
            return $o;
        case 'lisad':$C=[[]];$row=static fn($x):string=>'<li><b>'.$e($x['n']).'</b><strong>'.$eur($x['c']).'</strong></li>'; // columns of 9 lines, a group goes on in the next one
            foreach((array)($d['groups']??[]) as $g){$L=array_values(array_filter($g['items'],static fn($x)=>$x['c']!==null&&!pp203400_alcohol((string)$x['n'],(string)$g['n'])));
                while($L){$k=array_key_last($C);$free=9-count($C[$k]);if($free<min(4,count($L)+1)){$C[]=[];continue;}
                    $C[$k][]='<li class="h">'.$e($g['n']).'</li>';foreach(array_splice($L,0,$free-1) as $x)$C[$k][]=$row($x);}}
            $pic=pp207500_photo('Pepperoni',$br); // v20.86: a pizza next to a single column
            foreach(array_chunk(array_filter($C),2) as $c){$one=count($c)<2&&$pic!=='';$o[]='<section class="ls'.($one?' n1':'').'">'.$head('Joogid ja muu').'<div>'.implode('',array_map(static fn($r)=>'<ul>'.implode('',$r).'</ul>',$c)).($one?'<img src="'.$e(pp203800_pic($pic)).'" alt="">':'').'</div></section>';}
            return $o;
        case 'boonus':if($br!=='peetri')return [];
            return ['<section class="bn"><div><h1>10 lõiku = 1 pitsa tasuta</h1><p>Liitu lehel peetripizza.ee ja näita kassas oma QR-koodi.</p><p>Suur pitsa annab 1 lõigu, väike pool lõiku.</p><div class="qr">'.pp1865_qr_svg('https://peetripizza.ee','QR: peetripizza.ee').'</div></div>'.str_replace('../assets/','assets/',pp203400_pizza()).'</section>'];
        case 'tekst':[$a,$b,$c]=array_pad(explode("\n",(string)$it['x'],3),3,'');if($a==='')return [];
            return ['<section class="tx"><img src="'.pp203800_pic($P['logo']).'" alt=""><h1'.((static function(string $a):string{$w=max(array_map(static fn($x)=>mb_strlen($x,'UTF-8'),explode(' ',$a)));return $w>16?' class="s"':($w>10||mb_strlen($a,'UTF-8')>28?' class="l"':'');})($a)).'>'.$e($a).'</h1>'.($b!==''?'<p>'.$e($b).'</p>':'').($c!==''?'<strong>'.$e($c).'</strong>':'').'</section>'];
    }
    return [];
}
/** Everything tv.js needs. $l = parts of a programme. The times are checked on the screen, by our clock. */
function pp203800_feed(array $l,int $id,string $code,DateTimeImmutable $now,array $kv=[],bool $all=false): array {
    $P=pp203800_menu($id,$now->getTimestamp());$M=pp203800_read()['m'];$S=[];$ads=function_exists('pp203700_items')?pp203700_items():[];$today=$now->format('Y-m-d');
    $ad=static function(array $r) use($code):array{$x=json_decode(str_replace('..\/assets\/','assets\/',(string)json_encode(pp203700_data($r))),true);
        if(($x['foto']??'')!=='')$x['foto']='tv.php?c='.$code.'&f='.$r['foto'];return $x;}; // v20.45 (126): the owner's photo by the code of the screen
    foreach($l as $it){
        if(($it['to']??'')!==''&&$it['to']<$today)continue;
        $w=['s'=>max(4,(int)$it['s']),'a'=>(string)$it['a'],'b'=>(string)$it['b'],'d'=>(string)$it['d'],'to'=>(string)$it['to']];
        if($it['t']==='fail'){$m=$M[$it['x']]??null;if($m)$S[]=$w+['v'=>$m['x']==='mp4'?1:0,'u'=>'tv.php?c='.$code.'&m='.$it['x']];}
        elseif($it['t']==='reklaam'){$r=$ads[$it['x']]['o']??null;if($r)$S[]=$w+['r'=>$ad($r)];}
        elseif($it['t']==='puha'){$r=pp204200_puha($id,$P['br'],(array)($P['d']['pizzas']??[]),$now,$all);if($r)$S[]=$w+['r'=>$ad($r)];}
        else foreach(pp203800_slides($it,$P,$id,$now) as $h)$S[]=$w+['h'=>$h];
    }
    // v20.44 (116): running campaigns after the first picture, on screens side by side at the end
    if($kv['ak']??1){$K=[];foreach(pp204200_campaigns($id,$now) as $x){$w=['s'=>10,'a'=>$x['a'],'b'=>$x['b'],'d'=>'all','to'=>$x['to']];
            if(isset($x['r']))$K[]=$w+['r'=>$ad($x['r'])];else foreach(pp203800_slides(['t'=>'tekst','x'=>$x['x']],$P,$id,$now) as $h)$K[]=$w+['h'=>$h];}
        if($K)array_splice($S,empty($kv['y'])?min(1,count($S)):count($S),0,$K);}
    $o=['br'=>$P['br'],'logo'=>pp203800_pic($P['logo']),'l'=>$S,'y'=>(int)($kv['y']??0)];
    return ['v'=>substr(hash('sha256',(string)json_encode($o)),0,12),'now'=>round(microtime(true)+$now->getOffset(),3)]+$o; // the clock at the end of the work: screens side by side follow it
}
/** [parts, pizzeria, screen id or '', programme] of a code; null = unknown. A preview code of a programme takes any pizzeria. */
function pp203800_by_code(string $code,int $pid): ?array {
    if(!preg_match('/^[ev][a-f0-9]{16}$/D',$code))return null;$j=pp203800_read();
    foreach($j['s'] as $sid=>$s)if(hash_equals((string)$s['c'],$code))return [(array)($j['k'][$s['k']]['l']??[]),(int)$s['id'],(string)$sid,(array)($j['k'][$s['k']]??[])];
    foreach($j['k'] as $k)if(hash_equals((string)$k['c'],$code))return [(array)$k['l'],$pid,'',$k];
    return null;
}
function pp203800_seen(string $sid,int $w,int $h,int $now): void {
    $o=(array)(pp1881m_read(PP203800_SEEN)[$sid]??[0,0,0]);if($now-(int)$o[0]<300&&(int)$o[1]===$w&&(int)$o[2]===$h)return;
    $keep=pp203800_read()['s'];pp19950_update(PP203800_SEEN,static function(array $j)use($sid,$w,$h,$now,$keep):array{$j=array_intersect_key($j,$keep);$j[$sid]=[$now,$w,$h];return $j;});
}
/** A new screen asks for four digits; the owner types them in OS. */
function pp203800_pair_new(int $now): ?array {
    $r=null;pp203800_save(static function(array $j)use(&$r,$now):?array{
        foreach($j['p'] as $n=>$x)if($now-(int)$x['at']>PP203800_PAIR)unset($j['p'][$n]);
        if(count($j['p'])>=300)return null;
        do{$n=(string)random_int(1000,9999);}while(isset($j['p'][$n]));
        $t=pp203800_new(8);$j['p'][$n]=['t'=>$t,'at'=>$now];$r=['n'=>$n,'t'=>$t];return $j;});
    return $r;
}
function pp203800_pair_ask(string $n,string $t,int $now): array {
    $x=pp203800_read()['p'][$n]??null;if(!$x||!hash_equals((string)$x['t'],$t)||$now-(int)$x['at']>PP203800_PAIR)return ['new'=>1];
    return empty($x['c'])?['wait'=>1]:['c'=>(string)$x['c']];
}

/* ---------------- the page in OS ---------------- */

/** Every change of the page. Returns the address to open next. */
function pp203800_post(array $p,array $scope): string {
    $w=(string)($p['what']??'');$k=(string)($p['k']??'');$s=(string)($p['s']??'');$i=(string)($p['i']??'');$err='';$to='';
    $name=pp1881m_text((string)($p['n']??''),40);$id=(int)($p['id']??0);
    $ok=pp203800_save(static function(array $j)use($p,$w,&$k,$s,$i,$name,$id,$scope,&$err,&$to):?array{
        $L=(array)($j['k'][$k]['l']??[]);$at=null;foreach($L as $x=>$it)if($it['i']===$i)$at=$x;
        switch($w){
            case 'pair':$n=preg_replace('/\D/','',(string)($p['num']??''));$x=$j['p'][$n]??null;
                if(!$x||time()-(int)$x['at']>PP203800_PAIR||!empty($x['c'])){$err='num';return null;}
                if(!in_array($id,$scope,true)||count($j['s'])>=200){$err='fail';return null;}
                if(!isset($j['k'][$k]))$k=(string)array_key_first($j['k']);
                $c='e'.pp203800_new(8);$j['s'][pp203800_new(4)]=['c'=>$c,'id'=>$id,'n'=>$name?:'Ekraan','k'=>$k];$j['p'][$n]['c']=$c;return $j;
            case 'scr':if(!isset($j['s'][$s],$j['k'][$k])||!in_array($id,$scope,true)){$err='fail';return null;}$j['s'][$s]=['n'=>$name?:'Ekraan','k'=>$k,'id'=>$id]+$j['s'][$s];return $j;
            case 'scr-del':if(empty($p['sure']))return null;unset($j['s'][$s]);return $j;
            case 'kava':if($name===''||count($j['k'])>=30){$err='fail';return null;}$src=(string)($p['from']??'');$k=pp203800_new(4);$l=(array)($j['k'][$src]['l']??[pp203800_item('pitsad')]);
                foreach($l as &$it)$it['i']=pp203800_new(3);unset($it);$j['k'][$k]=['n'=>$name,'c'=>'v'.pp203800_new(8),'l'=>$l];return $j;
            case 'kava-n':if(!isset($j['k'][$k])||$name==='')return null;$j['k'][$k]['n']=$name;return $j;
            case 'kava-del':if(empty($p['sure'])||!isset($j['k'][$k]))return null;foreach($j['s'] as $x)if($x['k']===$k){$err='used';return null;}
                if(count($j['k'])<2){$err='used';return null;}unset($j['k'][$k]);$k='';break;
            case 'add':$t=(string)($p['t']??'');if(!isset($j['k'][$k],PP203800_T[$t])||count($L)>=40){$err='fail';return null;}$x='';
                if($t==='tekst'){$x=implode("\n",[pp1881m_text((string)($p['x1']??''),60),pp1881m_text((string)($p['x2']??''),140),pp1881m_text((string)($p['x3']??''),20)]);if(str_starts_with($x,"\n")){$err='text';return null;}}
                if($t==='reklaam'){$x=(string)($p['x']??'');if(!function_exists('pp203700_items')||!isset(pp203700_items()[$x])){$err='fail';return null;}}
                if($t==='fail'&&pp204500_f_ok($p['f']??'')){$x=pp203800_new(6);if(!isset(pp204500_fotod()[$p['f']])||count($j['m'])>=80||(!is_dir(pp203800_dir())&&!@mkdir(pp203800_dir(),0700,true))||!@copy(pp204500_f_path($p['f']),pp203800_dir().'/'.$x.'.jpg')){$err='fail';return null;} // v20.45 (126): a copy, so the folder can be cleaned
                    @chmod(pp203800_dir().'/'.$x.'.jpg',0600);$f43=pp204500_fotod()[$p['f']];$j['m'][$x]=['n'=>$f43['n'],'x'=>'jpg','b'=>$f43['b'],'at'=>time()];$p['x']=$x;}
                if($t==='fail'){$x=(string)($p['x']??'');if(!isset($j['m'][$x])){$err='fail';return null;}}
                $j['k'][$k]['l'][]=pp203800_item($t,$x);return $j;
            case 'up':case 'down':$b=$at===null?null:$at+($w==='up'?-1:1);if($b===null||!isset($L[$b]))return null;[$L[$at],$L[$b]]=[$L[$b],$L[$at]];$j['k'][$k]['l']=$L;$to='#o'.$i;return $j;
            case 'item':if($at===null)return null;$t=static fn(string $x):string=>is_string($p[$x]??null)&&preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$p[$x])?$p[$x]:'';$L[$at]['a']=$t('a');$L[$at]['b']=$t('b');
                if(in_array((int)($p['sec']??0),PP203800_SEC,true))$L[$at]['s']=(int)$p['sec'];$L[$at]['d']=isset(PP203800_DAYS[$p['d']??''])?(string)$p['d']:'all';
                $L[$at]['to']=is_string($p['to']??null)&&pp19950_date_ok($p['to'])?$p['to']:'';
                if($L[$at]['t']==='tekst'){$x=implode("\n",[pp1881m_text((string)($p['x1']??''),60),pp1881m_text((string)($p['x2']??''),140),pp1881m_text((string)($p['x3']??''),20)]);if(!str_starts_with($x,"\n"))$L[$at]['x']=$x;}
                $j['k'][$k]['l']=$L;$to='#o'.$i;return $j;
            case 'item-del':if($at===null)return null;unset($L[$at]);$j['k'][$k]['l']=array_values($L);break;
            case 'mall':case 'rida':case 'seade':return pp204200_change($w,$p,$j,$k,$err); // v20.44
            default:return null;
        }
        return $j;});
    // a file no programme uses is deleted with its last part
    if($ok&&in_array($w,['item-del','kava-del'],true)){$gone=[];pp203800_save(static function(array $j)use(&$gone):?array{$use=[];foreach($j['k'] as $x)foreach((array)$x['l'] as $it)if($it['t']==='fail')$use[$it['x']]=1;
            $gone=array_diff_key($j['m'],$use);if(!$gone)return null;$j['m']=array_intersect_key($j['m'],$use);return $j;});
        foreach($gone as $m=>$x)@unlink(pp203800_dir().'/'.$m.'.'.$x['x']);}
    return 'v=ekraanid'.($k!==''?'&k='.rawurlencode($k):'').'&ok38='.($err!==''?$err:($ok?$w:'')).($to!==''?$to:'');
}
function pp203800_when(array $it): string {
    $o=[];if($it['a']!==''||$it['b']!=='')$o[]=($it['a']?:'00:00').'–'.($it['b']?:'24:00');if($it['d']!=='all')$o[]=PP203800_DAYS[$it['d']];
    if($it['to']!=='')$o[]='kuni '.(new DateTimeImmutable($it['to']))->format('d.m');return $o?implode(', ',$o):'Kogu aeg';
}
function pp203800_label(array $it,array $M,array $ads): array {
    if($it['t']==='fail')return [(string)($M[$it['x']]['n']??'Fail puudub'),($M[$it['x']]['x']??'')==='mp4'?'Video':'Pilt'];
    if($it['t']==='tekst')return [explode("\n",$it['x'])[0],'Oma tekst'];
    if($it['t']==='reklaam')return [(string)(($ads[$it['x']]['o']['t']??'')?:implode(', ',(array)($ads[$it['x']]['o']['p']??[]))?:'Reklaam on kustutatud'),'Reklaam'];
    if($it['t']==='pitsad'&&$it['x']!=='')return ['Pitsad, '.$it['x'][0].'. pool',PP203800_T['pitsad'][1]];
    return [PP203800_T[$it['t']][0],PP203800_T[$it['t']][1]];
}
const PP203800_MSG=['pair'=>'Ekraan on lisatud. Pilt ilmub mõne sekundi pärast.','scr'=>'Salvestatud. Ekraan vahetab pilti ühe minuti jooksul.','scr-del'=>'Ekraan on eemaldatud.','kava'=>'Uus kava on valmis.','kava-n'=>'Salvestatud.','kava-del'=>'Kava on kustutatud.',
    'add'=>'Lisatud kava lõppu.','item'=>'Salvestatud.','item-del'=>'Osa on eemaldatud.','mall'=>'Kava on valmis. Vaata üle ja vali see ekraanile.','rida'=>'Kavad on valmis. Vali igale ekraanile oma kava: vasak, keskmine või parem.','seade'=>'Salvestatud.','fail-up'=>'Fail on kavas.'];
const PP203800_ERR=['num'=>'Sellist numbrit pole. Vaata, mis number on praegu ekraanil.','used'=>'Kava on mõnel ekraanil kasutusel või ainus. Vali ekraanile enne teine kava.','text'=>'Kirjuta suur tekst.','fail'=>'Ei salvestunud. Proovi uuesti.'];
/** v20.86: own picture or video straight from the card of a screen. $n = how many screens show the same programme. */
function pp207900_box(string $sid,array $s,array $kv,int $n,string $csrf): string {
    $e='pp203800_e';$own=($kv['oma']??'')===$sid;
    return '<form class="up38 om79" data-ek38="'.$e($s['k']).'" data-s="'.$sid.'" data-csrf="'.$e($csrf).'"><h3>Oma pilt või video</h3>'
        .($own?'<input type="hidden" name="ainult" value="1">':'<label class="ck38"><input type="radio" name="ainult" value="" checked>Lisa menüü vahele</label><label class="ck38"><input type="radio" name="ainult" value="1">Näita ainult minu faile</label>')
        .'<label class="btn30">Vali failid<input type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime"></label><p role="status" aria-live="polite">'.($n>1&&!$own?'Sama kava näitab '.$n.' ekraani: menüü vahele lisatud fail tuleb kõigile. ':'').'Pilt või video, kuni '.(PP203800_VID>>20).' MB. Heli ei mängi.</p><progress max="100" value="0" hidden></progress></form>'
        .'<p class="ln38"><a href="?v=ekraanid&amp;k='.$e($s['k']).'#kava">Muuda järjekorda, aega või kustuta</a></p>';
}
/** $c: ids, nameOf, brandChip, boss, csrf, now (DateTimeImmutable), get */
function pp203800_page(array $c): string {
    $e='pp203800_e';$g=(array)$c['get'];$ids=array_map('intval',$c['ids']);$boss=(bool)$c['boss'];$now=$c['now'];$ts=$now->getTimestamp();
    if($boss&&!pp203800_read()['k'])pp203800_save(static fn(array $j):array=>$j);
    $j=pp203800_read();$K=$j['k'];$seen=pp1881m_read(PP203800_SEEN);$ads=function_exists('pp203700_items')?pp203700_items():[];
    $S=array_filter($j['s'],static fn($s)=>in_array((int)$s['id'],$ids,true));uasort($S,static fn($a,$b)=>[($c['nameOf'])((int)$a['id']),$a['n']]<=>[($c['nameOf'])((int)$b['id']),$b['n']]);
    $o=pp19950_tabs('ekraanid',$boss);$ok=is_string($g['ok38']??null)?$g['ok38']:'';
    if(isset(PP203800_MSG[$ok]))$o.='<p class="msg" role="status">'.PP203800_MSG[$ok].'</p>';elseif(isset(PP203800_ERR[$ok]))$o.='<p class="msg bad" role="alert">'.PP203800_ERR[$ok].'</p>';
    $hid='<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="ek-save">';
    $opt=static function(array $L,string $on)use($e):string{$o='';foreach($L as $v=>$n)$o.='<option value="'.$e($v).'"'.((string)$v===$on?' selected':'').'>'.$e($n).'</option>';return $o;};
    $kn=array_map(static fn($k)=>(string)$k['n'],$K);$pn=[];foreach($ids as $i)$pn[$i]=($c['nameOf'])($i);asort($pn);
    $url=pp1929_base_url().'/tv.php';
    // screens
    $o.='<section class="panel wide ek38"><header><h2>'.PP203800_ICO.'Ekraanid</h2></header>';
    if(!$S)$o.='<p class="empty">Ühtegi ekraani pole veel lisatud.</p>';else{
        // v21.0.93: trouble is a screen that is silent while its pizzeria is open; many screens = trouble first, the rest under one tap
        $bad=array_flip(array_column(pp204200_silent($ids,$now),3));$R=['<ul class="sc38">','<ul class="sc38">'];$q=[0,0,0];$many=count($S)>6;
        foreach($S as $sid=>$s){$at=(int)($seen[$sid][0]??0);$on=$ts-$at<PP203800_LIVE;$when=$at?($now->setTimestamp($at)->format('Y-m-d')===$now->format('Y-m-d')?'kell ':$now->setTimestamp($at)->format('d.m').' ').$now->setTimestamp($at)->format('H:i'):'';
            $x93=isset($bad[$sid])||!$at?0:1;$q[$x93?($on?1:2):0]++;$w93=$many?$x93:0;$R[$w93].='<li><div class="hd38">'.($c['brandChip'])((int)$s['id']).'<b>'.$e(($c['nameOf'])((int)$s['id'])).'</b><span>'.$e($s['n']).'</span><em class="'.($on?'on':($x93?'zz93':'off')).'">'.($on?'Töötab':($at?($x93?'Väljas alates ':'Ei vasta alates ').$when:'Pole veel avatud')).'</em></div>';
            if($boss)$R[$w93].='<details><summary>'.$e($kn[$s['k']]??'Kava puudub').'</summary>'.(isset($K[$s['k']])?pp207900_box((string)$sid,$s,$K[$s['k']],count(array_filter($j['s'],static fn($x)=>$x['k']===$s['k'])),(string)$c['csrf']):'').'<form method="post">'.$hid.'<input type="hidden" name="what" value="scr"><input type="hidden" name="s" value="'.$sid.'"><label>Kava<select name="k">'.$opt($kn,(string)$s['k']).'</select></label><label>Pitseeria<select name="id">'.$opt($pn,(string)$s['id']).'</select></label><label>Nimi<input name="n" maxlength="40" value="'.$e($s['n']).'"></label><button type="submit" class="btn30">Salvesta</button></form>'
                .'<p class="ln38"><a href="'.$e($url.'?c='.$s['c'].'&eel=1').'" target="_blank" rel="noopener">Vaata, mida ekraan näitab</a></p><form method="post">'.$hid.'<input type="hidden" name="what" value="scr-del"><input type="hidden" name="s" value="'.$sid.'"><label class="ck38"><input type="checkbox" name="sure" value="1" required>Eemalda see ekraan</label><button type="submit">Eemalda</button></form></details>';
            else $R[$w93].='<p class="kv38">'.$e($kn[$s['k']]??'').'</p>';
            $R[$w93].='</li>';}
        if($q[0]||!$many)$o.=$R[0].'</ul>';
        if($many&&$q[1]+$q[2])$o.='<details class="fo78 ek93"><summary>'.implode(' · ',array_filter([$q[1]?'Töötab '.$q[1]:'',$q[2]?'Väljas '.$q[2]:''])).' <small>'.($q[1]+$q[2]===1?'ekraan':'ekraani').'</small></summary>'.$R[1].'</ul></details>';}
    if(!$boss)return $o.'</section>';
    $o.='<details class="nw38"'.(!$S||$ok==='num'?' open':'').'><summary>+ Lisa ekraan</summary><ol><li>Ava ekraani brauseris aadress <b>'.$e(preg_replace('~^https?://~','',$url)).'</b></li><li>Kirjuta siia neli numbrit, mis ekraanile ilmuvad.</li></ol>'
        .'<form method="post">'.$hid.'<input type="hidden" name="what" value="pair"><label>Neli numbrit<input name="num" inputmode="numeric" autocomplete="off" maxlength="6" required></label><label>Pitseeria<select name="id">'.$opt($pn,'47').'</select></label><label>Nimi<input name="n" maxlength="40" placeholder="Näiteks: kassa kohal"></label><label>Kava<select name="k">'.$opt($kn,'').'</select></label><button type="submit" class="btn30">Lisa ekraan</button></form></details></section>';
    // programmes
    $k=is_string($g['k']??null)&&isset($K[$g['k']])?$g['k']:(string)array_key_first($K);$kv=$K[$k];$L=(array)$kv['l'];$used=array_filter($j['s'],static fn($s)=>$s['k']===$k);
    $o.='<section class="panel wide kv38p" id="kava"><header><h2>'.pp1895_ico('table').'Kavad</h2></header>';
    if(count($K)>1){$o.='<nav class="seg34" aria-label="Kavad">';foreach($kn as $x=>$n)$o.='<a href="?v=ekraanid&amp;k='.$x.'#kava"'.($x===$k?' aria-current="page"':'').'>'.$e($n).'</a>';$o.='</nav>';}
    $first=$used?(int)reset($used)['id']:(in_array(47,$ids,true)?47:(int)($ids[0]??0));$pid=is_string($g['p']??null)&&in_array((int)$g['p'],$ids,true)?(int)$g['p']:$first;$tall=($g['pysti']??'')==='1';
    $lnk=static fn(array $x):string=>'?'.$e(http_build_query(array_filter($x+['v'=>'ekraanid','k'=>$k,'p'=>$pid,'pysti'=>$tall?'1':''],static fn($v)=>$v!==''))).'#kava';
    $o.='<div class="two38"><div><ol class="it38">';
    if(!$L)$o.='<li class="empty">Kava on tühi. Lisa allpool esimene osa.</li>';
    foreach($L as $x=>$it){[$n,$sub]=pp203800_label($it,$j['m'],$ads);$fh=$hid.'<input type="hidden" name="k" value="'.$k.'"><input type="hidden" name="i" value="'.$it['i'].'">';$m=$j['m'][$it['x']]??null;
        $o.='<li id="o'.$it['i'].'">'.($it['t']==='fail'&&$m&&$m['x']!=='mp4'?'<img src="?v=ek-fail&amp;m='.$it['x'].'" alt="" loading="lazy">':'<i class="ic38 t-'.$it['t'].'" aria-hidden="true">'.($x+1).'</i>').'<div><b>'.$e($n).'</b><span>'.$e(pp203800_when($it)).($it['t']==='fail'&&($m['x']??'')==='mp4'?', video lõpuni':', '.(int)$it['s']."\u{a0}s").'</span></div>'
            .'<form method="post" class="mv38">'.$fh.'<button type="submit" name="what" value="up" aria-label="Üles: '.$e($n).'"'.($x?'':' disabled').'>↑</button><button type="submit" name="what" value="down" aria-label="Alla: '.$e($n).'"'.($x<count($L)-1?'':' disabled').'>↓</button></form>'
            .'<details><summary>Millal ja kui kaua</summary><form method="post">'.$fh.'<input type="hidden" name="what" value="item">';
        if($it['t']==='tekst'){[$x1,$x2,$x3]=array_pad(explode("\n",$it['x'],3),3,'');$o.='<label class="w38">Suur tekst<input name="x1" maxlength="60" required value="'.$e($x1).'"></label><label class="w38">Väike tekst<input name="x2" maxlength="140" value="'.$e($x2).'"></label><label>Hind<input name="x3" maxlength="20" value="'.$e($x3).'"></label>';}
        $o.='<label>Alates<input type="time" name="a" value="'.$e($it['a']).'"></label><label>Kuni<input type="time" name="b" value="'.$e($it['b']).'"></label><label>Päevad<select name="d">'.$opt(PP203800_DAYS,(string)$it['d']).'</select></label>'
            .(($m['x']??'')==='mp4'?'':'<label>Sekundeid<select name="sec">'.$opt(array_combine(PP203800_SEC,PP203800_SEC),(string)$it['s']).'</select></label>').'<label>Viimane päev<input type="date" name="to" value="'.$e($it['to']).'"></label><button type="submit" class="btn30">Salvesta</button></form>'
            .'<form method="post">'.$fh.'<button type="submit" name="what" value="item-del">Eemalda kavast</button></form></details></li>';}
    $o.='</ol><h3>Lisa kavasse</h3><div class="ad38">';
    foreach(['hitid','top3','pitsad','kombod','lisad','boonus'] as $t)$o.='<form method="post">'.$hid.'<input type="hidden" name="what" value="add"><input type="hidden" name="k" value="'.$k.'"><button type="submit" name="t" value="'.$t.'">'.pp207000_screen($t).'<b>'.PP203800_T[$t][0].'</b><small>'.PP203800_T[$t][1].'</small></button></form>';
    $o.='</div><form class="up38" data-ek38="'.$k.'" data-csrf="'.$e($c['csrf']).'"><label class="btn30">Laadi pilt või video<input type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime"></label><p role="status" aria-live="polite">Pilt või video, kuni '.(PP203800_VID>>20).' MB. Heli ei mängi.</p><progress max="100" value="0" hidden></progress></form>';
    $o.='<details class="tx38"><summary>+ Oma tekst</summary><form method="post">'.$hid.'<input type="hidden" name="what" value="add"><input type="hidden" name="t" value="tekst"><input type="hidden" name="k" value="'.$k.'"><label class="w38">Suur tekst<input name="x1" maxlength="60" required placeholder="Näiteks: Lõuna E–R"></label><label class="w38">Väike tekst<input name="x2" maxlength="140"></label><label>Hind<input name="x3" maxlength="20"></label><button type="submit" class="btn30">Lisa</button></form></details>';
    if($boss&&($f43=pp204500_f_options())!=='')$o.='<details class="tx38"><summary>+ Foto minu kaustast</summary><form method="post">'.$hid.'<input type="hidden" name="what" value="add"><input type="hidden" name="t" value="fail"><input type="hidden" name="k" value="'.$k.'"><label class="w38">Foto<select name="f">'.$f43.'</select></label><button type="submit" class="btn30">Lisa</button></form></details>'; // v20.45 (126)
    if($ads){$al=[];foreach($ads as $x=>$r)$al[$x]=($r['o']['t']??'')?:implode(', ',(array)($r['o']['p']??[]));$o.='<details class="tx38"><summary>+ Reklaam</summary><form method="post">'.$hid.'<input type="hidden" name="what" value="add"><input type="hidden" name="t" value="reklaam"><input type="hidden" name="k" value="'.$k.'"><label class="w38">Reklaam<select name="x">'.$opt($al,'').'</select></label><button type="submit" class="btn30">Lisa</button></form></details>';}
    $o.=pp204200_box($k,$kv,$hid,pp204200_campaigns($pid,$now)); // v20.44
    $row=($kv['g']??'')!==''?array_filter($K,static fn($x)=>($x['g']??'')===$kv['g']):[$k=>$kv]; // screens side by side: the whole row in the preview
    $o.='</div><aside><div class="rw42 r'.count($row).'">';foreach($row as $x)$o.='<div class="fr38'.($tall?' tall':'').'"><iframe src="'.$e('../tv.php?c='.$x['c'].'&id='.$pid.'&eel=2').'" title="Eelvaade: '.$e($x['n']).'" loading="lazy"></iframe></div>';$o.='</div><p class="hint30">Vajuta pildile, et näha järgmist. Eelvaade näitab kõiki osi, ka neid, mille aeg pole praegu.</p><nav class="seg34" aria-label="Ekraani asend"><a href="'.$lnk(['pysti'=>'']).'"'.($tall?'':' aria-current="true"').'>Lai</a><a href="'.$lnk(['pysti'=>'1']).'"'.($tall?' aria-current="true"':'').'>Püsti</a></nav>'
        .'<form method="get" class="pv38"><input type="hidden" name="v" value="ekraanid"><input type="hidden" name="k" value="'.$k.'">'.($tall?'<input type="hidden" name="pysti" value="1">':'').'<label>Eelvaate pitseeria<select name="p">'.$opt($pn,(string)$pid).'</select></label><button type="submit">Näita</button></form><a class="btn30 fl38" href="'.$e('../tv.php?'.http_build_query(['c'=>$kv['c'],'id'=>$pid,'eel'=>'2','failid'=>'1']+($tall?['pysti'=>'1']:[]))).'" target="_blank" rel="noopener">'.($tall?'Tee pildid alla laadimiseks':'Video USB-pulgale ja pildid').'</a><p class="hint30">Kui teler veebilehte ei ava: '.($tall?'':'kogu kava ühe videona USB-pulgal või ').'kava osad piltidena '.($tall?'1080 × 1920':'1920 × 1080').'.</p><p class="hint30">Hinnad ja pitsad tulevad iga ekraani oma pitseeria kodulehelt. '.($used?'Seda kava näitab '.count($used).(count($used)===1?' ekraan.':' ekraani.'):'Seda kava ei näita veel ükski ekraan.').'</p></aside></div>';
    $o.='<details class="mo38"><summary>Uus kava või muuda nime</summary><form method="post">'.$hid.'<input type="hidden" name="what" value="kava"><input type="hidden" name="from" value="'.$k.'"><label>Uue kava nimi<input name="n" maxlength="40" required></label><button type="submit">Tee koopia sellest kavast</button></form>'
        .'<form method="post">'.$hid.'<input type="hidden" name="what" value="kava-n"><input type="hidden" name="k" value="'.$k.'"><label>Selle kava nimi<input name="n" maxlength="40" required value="'.$e($kv['n']).'"></label><button type="submit">Muuda nime</button></form>'
        .(count($K)>1?'<form method="post">'.$hid.'<input type="hidden" name="what" value="kava-del"><input type="hidden" name="k" value="'.$k.'"><label class="ck38"><input type="checkbox" name="sure" value="1" required>Kustuta see kava</label><button type="submit">Kustuta</button></form>':'').'</details></section>';
    return $o;
}
