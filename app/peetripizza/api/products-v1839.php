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
function pp1839_list(mixed $data): array {
    if(!is_array($data))return [];
    foreach(['data','toppings','products','simpleProducts','simple_products','items'] as $k)if(isset($data[$k])&&is_array($data[$k])&&array_is_list($data[$k]))return $data[$k];
    return array_is_list($data)?$data:[];
}
function pp1839_flag(array $x,array $keys): bool {foreach($keys as $k)if(isset($x[$k])&&in_array($x[$k],[true,1,'1','true'],true))return true;return false;}
function pp1839_text(array $x,array $keys): string {foreach($keys as $k){if(!isset($x[$k]))continue;$v=pp150_label($x[$k]);if($v!=='')return strtolower($v);}return '';}
const PP1839_DRINK='/pepsi|cola|fanta|sprite|7\s*up|mirinda|vesi|water|mahl|juice|jäätee|ice\s*tea|fuze|lipton|red\s*bull|limonaad|neptunas|kali|õlu|beer|\d+[.,]?\d*\s*l\b|0[.,]\d+\s*l|jook|drink/i';
const PP1839_SAUCE='/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i';

$out=['toppings'=>[],'products'=>[]];$fields=['toppings'=>[],'products'=>[]];$errors=[];
foreach(['toppings'=>'toppings','products'=>'products'] as $key=>$module){
    try{$list=pp1839_list($api->get($module));}catch(Throwable $e){$errors[$key]=$e->getMessage();continue;}
    foreach(array_slice($list,0,300) as $x){
        if(!is_array($x))continue;
        if(!$fields[$key])$fields[$key]=array_values(array_filter(array_keys($x),fn($k)=>is_string($k)&&preg_match('/^[A-Za-z][A-Za-z0-9_]{0,48}$/D',$k)));
        $name=pp150_label($x['name']??$x['title']??$x['label']??null);if($name==='')continue;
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
$result=['ok'=>!isset($errors['toppings'])||!isset($errors['products']),'pizzeria_id'=>(int)$loc['id'],'toppings'=>$out['toppings'],'products'=>$out['products'],'fields'=>$fields,'errors'=>$errors];
if(($_GET['view']??'')==='html'){
    header('Content-Type: text/html; charset=utf-8');
    $row=fn($p)=>'<li>'.htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8').' <small>'.htmlspecialchars($p['kind'],ENT_QUOTES,'UTF-8').'</small></li>';
    echo '<!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Peetri Pizza tooted</title><style>body{font:15px/1.45 system-ui,sans-serif;margin:0;padding:16px;background:#f5f7f5;color:#14231a}h1{font-size:20px;margin:0 0 8px}h2{font-size:16px;margin:16px 0 6px}ul{columns:2;margin:0;padding-left:18px}small{color:#6b7a70}pre{background:#fff;border:1px solid #d7e2da;border-radius:10px;padding:10px;white-space:pre-wrap;font-size:12px}a{color:#196a3b;font-weight:700}</style></head><body>';
    echo '<h1>Selle pitsarestorani tooted Peetri Pizza saidilt</h1>';
    echo '<h2>Lisandid ('.count($out['toppings']).')</h2><ul>'.implode('',array_map($row,$out['toppings'])).'</ul>';
    echo '<h2>Tooted ('.count($out['products']).')</h2><ul>'.implode('',array_map($row,$out['products'])).'</ul>';
    echo '<h2>Väljad</h2><pre>'.htmlspecialchars(json_encode(['fields'=>$fields,'errors'=>$errors],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),ENT_QUOTES,'UTF-8').'</pre><p><a href="../dashboard.php">← Tagasi töölauale</a></p></body></html>';
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
