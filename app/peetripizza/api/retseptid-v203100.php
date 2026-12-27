<?php
declare(strict_types=1);
/* Peetri Pizza v20.31 — owner 25.12 picked 25 and 26 of the six packs: the recipes of Robinsoni OS on the kitchen tablet.
 * GET            → {ok, sizes:[…], list:[{n name, p photo, f 1 = grams or steps are written, r:[[ingredient,[grams per size]]], b oven, s:[steps], a:[[allergen, svg path]]}]}
 *                  m 0 = not on the menu of this pizzeria (v20.70.1): not shown in ☰ → Retseptid, a tap on an order still opens it.
 * GET ?pilt=<id> → an uploaded photo of a recipe.
 * Only the recipes of the brand of this pizzeria. Read-only, no customer data, nothing is written to peetripizza.ee.
 * Allergens only when a person confirmed them in the OS (null = not confirmed). */
require_once dirname(__DIR__).'/auth/bootstrap.php';
foreach(['owner-v1847','os-recipes-v19250','os-menu-v19450','os-kodufoto-v20500'] as $f)require_once dirname(__DIR__).'/auth/'.$f.'.php';
foreach(['owner-more-v1881','os-lisandid-v203200','retseptid-koht-v206200','os-retseptifail-v209900'] as $f)require_once dirname(__DIR__).'/auth/'.$f.'.php'; // v20.32
pp_require_login();
header('X-Content-Type-Options: nosniff');
function pp203100_reply(int $c,array $b): never {http_response_code($c);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp203100_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp203100_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
session_write_close();
$all=pp19251_for_brands(pp19251_all(),[pp1848_brand($id)==='pappa'?'pappa':'peetri']);
if(isset($_GET['pilt'])){$k=is_string($_GET['pilt'])?$_GET['pilt']:'';if(!isset($all[$k])){http_response_code(404);exit;}pp19251_send_img($k);}
$now=time();$name=is_string($loc['name']??null)?$loc['name']:'';$hide=[];$saved=null;
try{ // v20.70.1: without the menu of the pizzeria the list stays whole
    $saved=pp206200_menu($id,$name,$now,false);
    $hide=pp206200_hide($all,$saved??pp206200_menu($id,$name,$now,true),pp1848_brand($id)==='pappa'?'pappa':'peetri');
}catch(Throwable $x){error_log('[Peetri retseptid] '.get_class($x));}
$list=[];
foreach($all as $k=>$r){
    $al=pp203000_al_fields($r);
    $list[]=['n'=>$r['name'],'p'=>!empty($r['site'])?substr(pp20500_url($r['site']),3):($r['photo']!==''?'api/retseptid-v203100.php?pilt='.$k.'&h='.rawurlencode($r['photo']):''),
        'f'=>pp20500_filled($r)?1:0,'r'=>array_map(static fn($x)=>[$x['i'],array_values($x['g'])],$r['rows']),'b'=>$r['bake'],'s'=>$r['steps'],
        'a'=>empty($al['alok'])?null:array_map(static fn($a)=>PP203000_AL[$a],$al['al'])]+(isset($hide[$k])?['m'=>0]:[]);
}
foreach(pp209900_kitchen() as $x)$list[]=$x; // v20.99: sauces, salads, bruschettas
$extra=[];foreach(pp203200_x_all() as $n=>$g)$extra[pp203000_key((string)$n)]=array_values($g); // v20.32 (40): grams of one extra portion
if($saved!==null)register_shutdown_function(static function()use($id,$name,$now):void{ // the tablet has its answer, only then an old copy is refreshed
    ignore_user_abort(true);if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();
    try{pp206200_menu($id,$name,$now,true);}catch(Throwable $x){error_log('[Peetri retseptid] '.get_class($x));}
});
pp203100_reply(200,['ok'=>true,'sizes'=>PP19251_SIZES,'list'=>$list,'extra'=>(object)$extra]);
