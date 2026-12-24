<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v18.15 — all pizzerias for the login screen.
 * Source: the public list https://peetripizza.ee/api/pizzeria-list (the same list the customer site uses,
 * no login needed). Only id, name and town (region) are kept. Cached 6 h in private_data/pizzeria-list.json;
 * if the site does not answer, the last saved list is used, and if there is none, only the locations
 * configured on the server (peetri_locations.php) are shown — exactly as before.
 * Reading only. The password is still checked by peetripizza.ee itself (pizzeria-login), per pizzeria.
 */
function pp1815_fetch_list(string $brand='peetri'): ?array {
    $out=[];
    foreach(pp19910_list($brand)??[] as $row){ // ids are ours (v19.91)
        $name=is_string($row['name']??null)?trim(preg_replace('/\s+/u',' ',$row['name'])??''):'';
        if($name===''||strlen($name)>=100)continue;
        $region=is_array($row['region']??null)&&is_string($row['region']['name']??null)?trim($row['region']['name']):'';
        $out[]=['id'=>$row['id'],'name'=>$name,'region'=>strlen($region)<60?$region:''];
    }
    return count($out)>0?$out:null;
}
/** v19.91: both sites, every pizzeria with our id (Pappa Pizza numbers in their own range, auth/site-ids-v19900.php). */
function pp1815_upstream_list(): array {return array_merge(pp19910_site_list('peetri'),pp19910_site_list('pappa'));}
function pp19910_site_list(string $brand): array {
    $dir=dirname(__DIR__).'/private_data';
    $file=$dir.($brand==='pappa'?'/pizzeria-list-pappa.json':'/pizzeria-list.json');
    $old=null;
    if(is_file($file)){
        $old=json_decode((string)@file_get_contents($file),true);
        if(is_array($old)&&is_array($old['items']??null)&&time()-(int)($old['at']??0)<21600)return $old['items'];
    }
    $new=pp1815_fetch_list($brand);
    if($new!==null){
        if(is_dir($dir)||@mkdir($dir,0700,true)){
            $tmp=$file.'.'.bin2hex(random_bytes(6)).'.tmp';
            if(@file_put_contents($tmp,json_encode(['at'=>time(),'items'=>$new],JSON_UNESCAPED_UNICODE))!==false){@rename($tmp,$file);@chmod($file,0600);}
        }
        return $new;
    }
    if(is_array($old)&&is_array($old['items']??null)){
        // Site did not answer: keep the old list, but try again in 5 min, not on every page load.
        $old['at']=time()-21600+300;
        @file_put_contents($file,json_encode($old,JSON_UNESCAPED_UNICODE));
        return $old['items'];
    }
    // v19.91: Pappa never read yet and its site is silent: the login page must not wait for it on every load
    if($brand==='pappa'&&(is_dir($dir)||@mkdir($dir,0700,true))){@file_put_contents($file,json_encode(['at'=>time()-21600+300,'items'=>[]]));@chmod($file,0600);}
    return [];
}
/** Configured locations first (their names stay as set on the server), then every other pizzeria by name. */
function pp1815_locations(): array {
    $configured=pp_locations();
    $seen=[];$list=[];
    foreach($configured as $loc){$seen[$loc['id']]=true;$list[]=$loc+['region'=>'','configured'=>true];}
    $rest=[];
    $hidden=function_exists('pp1847_overrides')?array_flip(pp1847_overrides()['hidden']):[]; // v18.46: hidden by the owner
    foreach(pp1815_upstream_list() as $loc){
        if(!is_array($loc))continue;
        $id=(int)($loc['id']??0);$name=(string)($loc['name']??'');
        if($id<1||$name===''||isset($seen[$id])||isset($hidden[$id]))continue;
        $seen[$id]=true;$rest[]=['id'=>$id,'name'=>$name,'region'=>(string)($loc['region']??''),'configured'=>false];
    }
    $coll=class_exists('Collator')?new Collator('et_EE'):null;
    usort($rest,static fn($a,$b)=>$coll?$coll->compare($a['name'],$b['name']):strcasecmp($a['name'],$b['name']));
    return array_merge($list,$rest);
}
