<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.90 — which site a pizzeria belongs to.
 * peetripizza.ee and pappapizza.ee are two sites with their own pizzeria numbers (2 = Saaremaa on one, Nõmme on the other),
 * while private_data/ is kept by one number. So OUR id of a Pappa Pizza point = PP19900_PAPPA_BASE + its number on
 * pappapizza.ee; a Peetri id stays as it is. The brand the owner sets by hand (pp1848_brand) is only the look, never the site.
 */
const PP19900_PAPPA_BASE=900000;
function pp19900_our_id(string $brand,int $remote): int {return $brand==='pappa'?PP19900_PAPPA_BASE+$remote:$remote;}
/** 'pappa' | 'peetri': the site of our id */
function pp19900_site_brand(int $id): string {return $id>PP19900_PAPPA_BASE?'pappa':'peetri';}
/** Address without a slash at the end */
function pp19900_site_url(int $id): string {return pp19900_site_brand($id)==='pappa'?'https://pappapizza.ee':'https://peetripizza.ee';}
/** The number of our id on its own site */
function pp19900_site_id(int $id): int {return $id>PP19900_PAPPA_BASE?$id-PP19900_PAPPA_BASE:$id;}

/*
 * v19.91 (owner 24.12: Pappa kitchens use their own panel on pappapizza.ee): login, orders and every site write of a pizzeria
 * go to ITS site. A password or a login of one site must never reach the other one, so an address is always made from our id.
 */
/** Our id of the pizzeria logged in on this kitchen device (0 = none → peetripizza.ee, as before) */
function pp19910_session_id(): int {return isset($_SESSION)&&is_array($_SESSION['pp_pizzeria']??null)?max(0,(int)($_SESSION['pp_pizzeria']['id']??0)):0;}
/** Names of toppings and products: the numbers mean different things on the two sites, so one file per site. */
function pp19910_catalog_file(int $id): string {
    return dirname(__DIR__).'/private_data/'.(pp19900_site_brand($id)==='pappa'?'site-catalog-pappa-v19910.json':'site-catalog-v1842.json');
}
/** Whose order is being read right now (Robinsoni OS reads many pizzerias in one request; the kitchen only its own). */
function pp19910_order_id(?int $set=null): int {static $id=0;if($set!==null)$id=max(0,$set);return $id?:pp19910_session_id();}
/** Public /api/pizzeria-list of one site, every row with OUR id; null = no good answer. */
function pp19910_list(string $brand,int $timeout=5): ?array {
    if(!function_exists('curl_init'))return null;
    $h=curl_init(pp19900_site_url(pp19900_our_id($brand,1)).'/api/pizzeria-list');
    curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>$timeout,
        CURLOPT_HTTPHEADER=>['Accept: application/json'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchenReadOnly/19.91']);
    $b=curl_exec($h);$c=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$e=curl_errno($h);curl_close($h);
    $j=!$e&&$c===200&&is_string($b)&&strlen($b)<3000000?json_decode($b,true):null;
    if(is_array($j['data']??null))$j=$j['data'];
    if(!is_array($j))return null;
    $o=[];
    foreach($j as $r){
        if(!is_array($r))continue;$id=filter_var($r['id']??null,FILTER_VALIDATE_INT);
        if(!$id||$id<1||$id>=PP19900_PAPPA_BASE)continue;
        $r['id']=pp19900_our_id($brand,$id);$o[]=$r;
    }
    return $o?:null;
}
