<?php
declare(strict_types=1);
/*
 * Peetri Pizza v17.6 — what the customer website shows for THIS pizzeria (read-only).
 * Wait time, "temporarily closed", today's opening hours and products/toppings marked as missing.
 * GET only. Never writes to peetripizza.ee. websocket_key and other secrets are never passed on.
 * Cached per pizzeria: status 60 s, product names 1 h (private_data, not web-accessible);
 * v19.35: names read again at once (max every 5 min) when a missing id has no name yet.
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp176_reply(int $code,array $body): never {http_response_code($code);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp176_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
pp_start();
$loc=$_SESSION['pp_pizzeria']??null;$token=$_SESSION['pp_upstream_session']??null;
$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp176_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$token=is_string($token)&&strlen($token)>=12?$token:'';
session_write_close();
if(!function_exists('curl_init'))pp176_reply(503,['ok'=>false,'error'=>'curl_unavailable']);
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp176_reply(503,['ok'=>false,'error'=>'storage_unavailable']);

function pp176_get(string $path,string $token): ?array {
    $h=curl_init(pp19900_site_url(pp19910_session_id()).'/api/'.$path);
    $headers=['Accept: application/json'];
    if($token!=='')$headers[]='x-session-id: '.$token;
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,
        CURLOPT_HTTPHEADER=>$headers,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchenReadOnly/17.6']);
    $body=curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    if($err||$code!==200||!is_string($body)||strlen($body)>3000000)return null;
    $j=json_decode($body,true);
    return is_array($j)?$j:null;
}
function pp176_list(array $j): array {
    foreach(['data','items','toppings','products','simple_products','simpleProducts'] as $k)if(isset($j[$k])&&is_array($j[$k])){$j=$j[$k];break;}
    return array_is_list($j)?$j:array_values($j);
}
function pp176_name(array $row): string {
    foreach(['name_et','nameEt','name','title','label'] as $k){
        $v=$row[$k]??null;
        if(is_array($v))$v=$v['et']??$v['ee']??$v['en']??reset($v);
        if(is_string($v)&&trim($v)!=='')return function_exists('mb_substr')?mb_substr(trim($v),0,80,'UTF-8'):substr(trim($v),0,80);
    }
    return '';
}
function pp176_cache(string $file,int $ttl,callable $fetch): array {
    $old=null;
    if(is_file($file)){$old=json_decode((string)@file_get_contents($file),true);if(is_array($old)&&time()-(int)($old['_at']??0)<$ttl)return $old;}
    // v21.0.48: a silent site is asked once in 45 s, not by every request (each waited 14–28 s)
    $quiet=pp214700_silent($file);$new=$quiet?null:$fetch();if(!$quiet)pp214700_silence($file,!is_array($new));
    if(is_array($new)){$new['_at']=time();$tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';if(@file_put_contents($tmp,json_encode($new,JSON_UNESCAPED_UNICODE))!==false){@rename($tmp,$file);@chmod($file,0600);}return $new;}
    if(is_array($old)){$old['_stale']=true;return $old;}
    return ['_error'=>true];
}

// 1) This pizzeria: own endpoint first, public list as a fallback.
$status=pp176_cache($dir.'/site-status-'.$id.'.json',60,static function()use($id,$token):?array{
    $p=$token!==''?pp176_get('pizzeria',$token):null;
    if(!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id)){
        $all=pp176_get('pizzeria-list',$token);$p=null;
        if(is_array($all))foreach(pp176_list($all) as $row)if(is_array($row)&&(int)($row['id']??0)===pp19900_site_id($id)){$p=$row;break;}
    }
    if(!is_array($p))return null;
    $ints=static fn($v)=>is_array($v)?array_values(array_filter(array_map('intval',$v),static fn($x)=>$x>0)):[];
    // v18.81: Robinsoni OS counts how long the pizzeria / a product was off on the site. Never breaks this view.
    try { require_once dirname(__DIR__).'/auth/owner-v1881.php'; pp1881_siteoff_sample($id,!empty($p['is_temporarily_closed']),$ints($p['missingToppingIds']??null),$ints($p['missingSimpleProductIds']??null),is_array($p['opening_hours']??null)?$p['opening_hours']:[]); } catch (Throwable $e) {}
    // v19.32: remember the site's opening hours for «Lõpeta tellimine N min enne sulgemist» (api/schedule-v1898.php)
    try { if(is_array($p['opening_hours']??null)){require_once dirname(__DIR__).'/auth/schedule-v1898.php';pp19320_hours_save($id,$p['opening_hours']);} } catch (Throwable $e) {}
    // v19.24: delivery switched off inside opening hours (Robinsoni OS → Aruanne → Tõhusus). Never breaks this view.
    try { if(array_key_exists('delivery_available',$p)){require_once dirname(__DIR__).'/auth/os-tohusus-v19240.php';
        pp19240_dsample($id,!empty($p['delivery_available']),pp1881_open_now(is_array($p['opening_hours']??null)?$p['opening_hours']:[],new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))!==false);} } catch (Throwable $e) {}
    return ['wait'=>isset($p['wait_time_minutes'])?(int)$p['wait_time_minutes']:null,'closed'=>!empty($p['is_temporarily_closed']),
        'hours'=>is_array($p['opening_hours']??null)?$p['opening_hours']:[],'toppings'=>$ints($p['missingToppingIds']??null),'products'=>$ints($p['missingSimpleProductIds']??null),
        'name'=>is_string($p['name']??null)?substr($p['name'],0,80):''];
});
// 200 + ok:false: the website being unreachable is normal for this read-only view, not a tablet error.
if(!empty($status['_error']))pp176_reply(200,['ok'=>false,'error'=>'site_unavailable']);

// 2) Names for missing ids (catalog shared by all pizzerias, cached 1 h).
// v17.40: the catalog may be nested (categories → items) — every object with an id and a name is collected, at any depth.
// A catalog without any names is kept only 5 min, so a bad answer does not hide names for an hour.
function pp1740_collect(mixed $v,array &$out,int $depth=0): void {
    if(!is_array($v)||$depth>6)return;
    $container=false;foreach($v as $child)if(is_array($child)&&array_is_list($child)&&$child!==[]&&is_array($child[0]??null)){$container=true;break;}
    if(!$container&&!array_is_list($v)&&isset($v['id'])&&is_numeric($v['id'])){$n=pp176_name($v);$rid=(int)$v['id'];if($rid>0&&$n!==''&&!isset($out[(string)$rid]))$out[(string)$rid]=$n;}
    // v18.42: the site sends toppings as a plain map {"<id>":"Pepperoni"} → id + name (only values with letters)
    if(!array_is_list($v))foreach($v as $k=>$x)if(is_string($x)&&(is_int($k)||ctype_digit((string)$k))&&(int)$k>0&&preg_match('/\p{L}/u',$x)&&!isset($out[(string)$k]))$out[(string)$k]=function_exists('mb_substr')?mb_substr(trim($x),0,80,'UTF-8'):substr(trim($x),0,80);
    foreach($v as $child)if(is_array($child))pp1740_collect($child,$out,$depth+1);
}
$catFile=pp19910_catalog_file($id); // v19.91: one catalog per site. v18.42: new file, so the old catalog without topping names is not used for another hour
if(is_file($catFile)){$c=json_decode((string)@file_get_contents($catFile),true);if(is_array($c)&&empty($c['toppings'])&&empty($c['products'])&&time()-(int)($c['_at']??0)>300)@unlink($catFile);}
$pp19350_fetch=static function()use($token):?array{
    $out=['toppings'=>[],'products'=>[],'_shape'=>[]];$any=false;
    foreach(['toppings'=>'toppings','products'=>'simple-products'] as $key=>$path){
        $j=pp176_get($path,$token);if(!is_array($j)){$out['_shape'][$key]='no answer';continue;}$any=true;
        $out['_shape'][$key]=array_is_list($j)?('list '.count($j)):('keys '.implode(',',array_slice(array_map('strval',array_keys($j)),0,8)));
        $names=[];pp1740_collect($j,$names);$out[$key]=$names;
    }
    return $any?$out:null;
};
$catalog=pp176_cache($catFile,3600,$pp19350_fetch);
// v19.35 owner «проверь все отключённые начинки, чтобы их было видно»: a topping/product switched off on the site
// whose name is not in the catalog yet (added after the last read) is not hidden for up to an hour any more —
// the catalog is read again at once, at most once every 5 minutes (shared file, all pizzerias).
$pp19350_unknown=false;
foreach(['toppings','products'] as $pp19350_k)foreach(($status[$pp19350_k]??[]) as $pp19350_i)if(($catalog[$pp19350_k][(string)$pp19350_i]??'')===''){$pp19350_unknown=true;break 2;}
$pp19350_try=$catFile.'.try'; // a failed read must not be retried on every request either
if($pp19350_unknown&&time()-(int)($catalog['_at']??0)>=300&&time()-(int)@filemtime($pp19350_try)>=300){@touch($pp19350_try);$catalog=pp176_cache($catFile,0,$pp19350_fetch);}
if(($_GET['debug']??'')==='names'){ // logged-in kitchen only: shape of the catalog answers, no secrets
    pp176_reply(200,['ok'=>true,'shape'=>$catalog['_shape']??null,'toppings'=>count($catalog['toppings']??[]),'products'=>count($catalog['products']??[]),'stale'=>!empty($catalog['_stale'])]);
}
$named=static function(array $ids,string $key)use($catalog):array{
    $out=[];foreach($ids as $i){$n=$catalog[$key][(string)$i]??'';if($n==='')continue;$out[]=['id'=>$i,'name'=>$n];} // v18.42 owner: "добавки под номерами" → an item without a name is not shown
    usort($out,static fn($a,$b)=>strcmp($a['name'],$b['name']));return $out;
};
$pp1881_mt=$named($status['toppings']??[],'toppings');$pp1881_mp=$named($status['products']??[],'products');
try { if($pp1881_mt||$pp1881_mp){require_once dirname(__DIR__).'/auth/owner-v1881.php'; pp1881_siteoff_names($id,$pp1881_mt,$pp1881_mp);} } catch (Throwable $e) {}
// Today's opening hours (1 = Monday ... 7 = Sunday, as the site uses).
$dow=(int)(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('N');$today=null;
foreach(($status['hours']??[]) as $h){if(is_array($h)&&in_array($dow,array_map('intval',(array)($h['days']??[])),true)){
    $today=($h['mode']??'')==='range'?sprintf('%02d:00–%02d:00',(int)($h['fromHour']??0),(int)($h['toHour']??0)):'suletud';break;}}
pp176_reply(200,['ok'=>true,'read_only'=>true,'stale'=>!empty($status['_stale']),'checked_at'=>(int)($status['_at']??time()),
    'wait_time_minutes'=>$status['wait']??null,'temporarily_closed'=>!empty($status['closed']),'today_hours'=>$today,
    'missing_toppings'=>$pp1881_mt,'missing_products'=>$pp1881_mp,
    'missing_nameless'=>max(0,count($status['toppings']??[])+count($status['products']??[])-count($pp1881_mt)-count($pp1881_mp))]);
