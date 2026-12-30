<?php
declare(strict_types=1);
/* Peetri Pizza v18.39 — owner: "проверь добавки Kolde! У нас нету фанты, колы! У нас пепси!"
 * READ-ONLY: the logged-in pizzeria's own toppings and simple products (drinks, dips) from peetripizza.ee,
 * so Toodete saadavus shows what this pizzeria really sells. Names, ids and a kind only; nothing is written to the site.
 * ?view=html shows the list and the field names (for checking), no customer data exists in these lists. */
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1839_fail(int $code,string $err): never {http_response_code($code);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>$err]);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET')pp1839_fail(405,'method_not_allowed');
pp_start();
$loc=$_SESSION['pp_pizzeria']??null;$token=$_SESSION['pp_upstream_session']??null;
if(!is_array($loc)||(int)($loc['id']??0)<1||!is_string($token)||strlen($token)<12)pp1839_fail(401,'pizzeria_login_required');
session_write_close();
require_once __DIR__.'/upstream-read-v1768.php';
require_once __DIR__.'/live-normalize-v150.php';

$api=new PPUpstreamRead1768($token,(int)$loc['id']);
// v18.40: the site answered (no error) but not as a plain list → collect every object that has a name, at any depth
// (a list, a map by id, or groups by category); the group key is kept as the category.
function pp1839_list(mixed $data,string $group='',int $depth=0): array {
    if(!is_array($data)||$depth>4)return [];
    if(isset($data['name'])||isset($data['title'])){$x=$data;if($group!==''&&!isset($x['category']))$x['category']=$group;return [$x];}
    $out=[];
    foreach($data as $k=>$v){
        // v18.42: only a value with letters is a name (a list of ids like ["12","15"] is not a topping)
        // v18.41: toppings come as {"<id>":"Pepperoni", …} — a plain name with its id as the key
        if(is_string($v)&&preg_match('/\p{L}/u',$v)&&(is_int($k)||ctype_digit((string)$k))){$out[]=['id'=>(string)$k,'name'=>$v]+($group!==''?['category'=>$group]:[]);continue;}
        if(!is_array($v))continue;
        $g=is_string($k)&&!ctype_digit($k)&&!in_array($k,['data','items','list','toppings','products','simpleProducts','simple_products','result'],true)?$k:$group;
        foreach(pp1839_list($v,$g,$depth+1) as $x){$out[]=$x;if(count($out)>=400)return $out;}
    }
    return $out;
}
function pp1839_shape(mixed $v,int $depth=0): mixed {
    if(!is_array($v))return gettype($v);
    if($depth>=3)return array_is_list($v)?'list('.count($v).')':'object';
    if(array_is_list($v))return ['list('.count($v).')'=>$v?pp1839_shape($v[0],$depth+1):null];
    $o=[];foreach(array_slice($v,0,12,true) as $k=>$x){$kk=is_string($k)&&preg_match('/^[A-Za-z][A-Za-z0-9_ -]{0,48}$/D',$k)?$k:(is_int($k)||ctype_digit((string)$k)?'#id':'?');$o[$kk]=pp1839_shape($x,$depth+1);}
    return $o;
}
function pp1839_flag(array $x,array $keys): bool {foreach($keys as $k)if(isset($x[$k])&&in_array($x[$k],[true,1,'1','true'],true))return true;return false;}
function pp1839_text(array $x,array $keys): string {foreach($keys as $k){if(!isset($x[$k]))continue;$v=pp150_label($x[$k]);if($v!=='')return strtolower($v);}return '';}
const PP1839_DRINK='/pepsi|cola|fanta|sprite|7\s*up|mirinda|vesi|water|mahl|juice|jäätee|ice\s*tea|fuze|lipton|red\s*bull|limonaad|neptunas|kali|õlu|beer|\d+[.,]?\d*\s*l\b|0[.,]\d+\s*l|jook|drink/i';
const PP1839_SAUCE='/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i';

$out=['toppings'=>[],'products'=>[]];$shape=[];$fields=['toppings'=>[],'products'=>[]];$errors=[];
foreach(['toppings'=>'toppings','products'=>'products'] as $key=>$module){
    try{$raw=$api->get($module);$shape[$key]=pp1839_shape($raw);$list=pp1839_list($raw);}catch(Throwable $e){$errors[$key]=$e->getMessage();continue;}
    foreach(array_slice($list,0,300) as $x){
        if(!is_array($x))continue;
        if(!$fields[$key])$fields[$key]=array_values(array_filter(array_keys($x),fn($k)=>is_string($k)&&preg_match('/^[A-Za-z][A-Za-z0-9_]{0,48}$/D',$k)));
        $name=pp150_label($x['name']??$x['title']??$x['label']??null);if($name===''||!preg_match('/\p{L}/u',$name))continue;
        if(pp1839_flag($x,['deleted','is_deleted','isDeleted','hidden','is_hidden','isHidden','archived','disabled']))continue;
        if(isset($x['active'])&&in_array($x['active'],[false,0,'0','false'],true))continue;
        $id=is_scalar($x['id']??null)?(string)$x['id']:'';
        $cat=pp1839_text($x,['category','type','kind','group','category_name','categoryName','product_type','productType']);
        if($key==='toppings'){
            $kind=pp1839_flag($x,['isSauce','is_sauce'])?'sauce':'topping';
        }else{
            $kind=preg_match('/drink|jook|beverage/i',$cat)||preg_match(PP1839_DRINK,$name)?'drink':(preg_match('/sauce|kaste|dip/i',$cat)||preg_match(PP1839_SAUCE,$name)?'sauce':'other');
        }
        $out[$key][]=['id'=>substr($id,0,40),'name'=>$name,'kind'=>$kind];
    }
}
// v18.41: what this pizzeria has switched off on the site (missingToppingIds / missingSimpleProductIds),
// from its own endpoint, the public list as a fallback. Those are shown as Otsas.
function pp1839_get(string $path,string $token): ?array {
    $h=curl_init(pp19900_site_url(pp19910_session_id()).'/api/'.$path);
    $hd=['Accept: application/json'];if($token!=='')$hd[]='x-session-id: '.$token;
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>$hd,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchenReadOnly/18.41']);
    $b=curl_exec($h);$c=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$e=curl_errno($h);curl_close($h);
    if($e||$c!==200||!is_string($b)||strlen($b)>3000000)return null;$j=json_decode($b,true);return is_array($j)?$j:null;
}
$id=(int)$loc['id'];$p=pp1839_get('pizzeria',$token);
if(!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id)){$p=null;$all=pp1839_get('pizzeria-list','');if(is_array($all))foreach(pp1839_list($all) as $row)if((int)($row['id']??0)===pp19900_site_id($id)){$p=$row;break;}}
$ints=static fn($v)=>is_array($v)?array_map('strval',array_filter(array_map('intval',$v),static fn($x)=>$x>0)):[];
$miss=['toppings'=>$ints($p['missingToppingIds']??null),'products'=>$ints($p['missingSimpleProductIds']??null)];
// v18.84: what OUR kitchen switched off on the site (Tooted «Otsas» → site) stays in the list as Otsas, so it can be switched back on.
$pp1884_o=is_file(dirname(__DIR__).'/private_data/site-otsas-'.$id.'.json')?json_decode((string)@file_get_contents(dirname(__DIR__).'/private_data/site-otsas-'.$id.'.json'),true):null;
$pp1884_ours=['toppings'=>is_array($pp1884_o)?$ints($pp1884_o['toppings']??null):[],'products'=>is_array($pp1884_o)?$ints($pp1884_o['products']??null):[]];
foreach(['toppings','products'] as $k)foreach($out[$k] as &$it){$it['missing']=$it['id']!==''&&in_array($it['id'],$miss[$k],true);$it['ours']=$it['missing']&&in_array($it['id'],$pp1884_ours[$k],true);}unset($it);
// v19.36: what Robinsoni OS says this pizzeria does not sell («Ei müü») — gone from Tooted on every device.
// `sync`: ids the site should have off (or back on) because of it; the tablet asks api/site-control-v1884.php (switch `otsas`).
require_once dirname(__DIR__).'/auth/sell-v19360.php';
$pp19360_off=pp19360_get($id);$pp19360_pushed=pp19360_pushed($id);$pp19360_sync=false;
foreach(['toppings','products'] as $k){
    $offS=array_map('strval',$pp19360_off[$k]);
    foreach($out[$k] as &$it)$it['notsold']=$it['id']!==''&&in_array($it['id'],$offS,true);unset($it);
    foreach($pp19360_off[$k] as $x)if(!in_array((string)$x,$miss[$k],true))$pp19360_sync=true;
    foreach($pp19360_pushed[$k] as $x)if(!in_array($x,$pp19360_off[$k],true)&&in_array((string)$x,$miss[$k],true))$pp19360_sync=true;
}
// v18.41 owner: "и так понимаю пицц?" — try the site's pizza list (read-only GET; the path is guessed, nothing breaks if it is not there).
$pizzas=[];$pizzaFrom='';
foreach(['pizzas','pizza','menu'] as $path){
    $raw=pp1839_get($path,$token);if(!is_array($raw))continue;
    $shape['pizzas:'.$path]=pp1839_shape($raw);
    foreach(pp1839_list($raw) as $x){$n=pp150_label($x['name']??$x['title']??null);if($n!==''&&preg_match('/\p{L}/u',$n)&&!preg_match(PP1839_DRINK,$n))$pizzas[]=['id'=>is_scalar($x['id']??null)?substr((string)$x['id'],0,40):'','name'=>$n];if(count($pizzas)>=80)break;}
    if($pizzas){$pizzaFrom=$path;break;}
}
$result=['ok'=>!isset($errors['toppings'])||!isset($errors['products']),'pizzeria_id'=>(int)$loc['id'],'toppings'=>$out['toppings'],'products'=>$out['products'],'pizzas'=>$pizzas,'pizzasFrom'=>$pizzaFrom,'missing'=>['toppings'=>count($miss['toppings']),'products'=>count($miss['products'])],'notsold'=>['toppings'=>count($pp19360_off['toppings']),'products'=>count($pp19360_off['products'])],'sync'=>$pp19360_sync&&is_array($p),'known'=>is_array($p),'fields'=>$fields,'shape'=>$shape,'errors'=>$errors];
if(($_GET['view']??'')==='html'){
    header('Content-Type: text/html; charset=utf-8');
    $row=fn($p)=>'<li>'.htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8').' <small>'.htmlspecialchars($p['kind']??'',ENT_QUOTES,'UTF-8').(!empty($p['missing'])?' · <b style="color:#b3261e">kodulehel otsas</b>':'').'</small></li>';
    echo '<!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Peetri Pizza tooted</title><style>body{font:15px/1.45 system-ui,sans-serif;margin:0;padding:16px;background:#f5f7f5;color:#14231a}h1{font-size:20px;margin:0 0 8px}h2{font-size:16px;margin:16px 0 6px}ul{columns:2;margin:0;padding-left:18px}small{color:#6b7a70}pre{background:#fff;border:1px solid #d7e2da;border-radius:10px;padding:10px;white-space:pre-wrap;font-size:12px}a{color:#196a3b;font-weight:700}</style></head><body>';
    echo '<h1>Selle pitsarestorani tooted Peetri Pizza kodulehelt</h1>';
    echo '<h2>Lisandid ('.count($out['toppings']).')</h2><ul>'.implode('',array_map($row,$out['toppings'])).'</ul>';
    echo '<h2>Tooted ('.count($out['products']).')</h2><ul>'.implode('',array_map($row,$out['products'])).'</ul>';
    echo '<h2>Pitsad ('.count($pizzas).')'.($pizzaFrom?' <small>/api/'.htmlspecialchars($pizzaFrom,ENT_QUOTES,'UTF-8').'</small>':' <small>kodulehelt ei leitud, jääb vana nimekiri</small>').'</h2><ul>'.implode('',array_map($row,$pizzas)).'</ul>';
    echo '<h2>Väljad</h2><pre>'.htmlspecialchars(json_encode(['fields'=>$fields,'shape'=>$shape,'errors'=>$errors],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),ENT_QUOTES,'UTF-8').'</pre><p><a href="../dashboard.php">← Tagasi töölauale</a></p></body></html>';
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
