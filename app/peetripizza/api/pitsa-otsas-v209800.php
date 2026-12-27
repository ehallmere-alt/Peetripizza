<?php
declare(strict_types=1);
/* Peetri Pizza v20.98 — owner 27.12 «Напитки уходят с сайта а пиццы нет когда меняю в товарах», picked «Подсказка и письмо».
 * The panel of the site has no switch for one pizza, only for toppings and simple products. A pizza with a switched-off
 * topping is not on the public menu of the pizzeria (27.12: 0 of 1115 pizzas shown at 45 pizzerias had one).
 * GET → {ok, at, pizzas:[{n name, t:[[site id, topping]]}]} from the kept copy of the public menu of THIS pizzeria
 * (auth/os-menuu-v19880.php, a new one at most once an hour); pizzas = null without a copy. Read-only, nothing is sent to the site. */
require_once dirname(__DIR__).'/auth/bootstrap.php';
foreach(['owner-v1847','os-recipes-v19250','os-menu-v19450','os-kodufoto-v20500','owner-more-v1881','os-lisandid-v203200','retseptid-koht-v206200'] as $f)require_once dirname(__DIR__).'/auth/'.$f.'.php';
pp_require_login();
header('X-Content-Type-Options: nosniff');
function pp209800_reply(int $c,array $b): never {http_response_code($c);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp209800_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp209800_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$name=is_string($loc['name']??null)?$loc['name']:'';
session_write_close();
$m=null;try{$m=pp206200_copy($id,$name,time(),true);}catch(Throwable $x){error_log('[Peetri pitsa-otsas] '.get_class($x));}
$list=[];
foreach((array)($m['d']['pizzas']??[]) as $p){
    if(!is_array($p)||!empty($p['hh']))continue; // «Pool ja pool» has no toppings of its own
    $t=[];foreach(array_values((array)($p['t']??[])) as $i=>$n)$t[]=[(int)($p['ti'][$i]??0),(string)$n]; // 0 = a copy from before 20.98, the name is used
    $list[]=['n'=>(string)($p['n']??''),'t'=>$t];
}
pp209800_reply(200,['ok'=>true,'at'=>(int)($m['at']??0),'pizzas'=>$list?:null]);
