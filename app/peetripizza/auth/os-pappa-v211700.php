<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.17 — Robinsoni OS for a login whose pizzerias are all one brand (a Pappa Juhataja saw the logo, the site and the photos of Peetri).
 * Both brands = '' and every page is as before. Reads only, stores nothing.
 */

/** 'pappa' or 'peetri' when all these pizzerias are one brand, '' for both or none. Without $ids: the pizzerias this login sees. */
function pp211700_only(?array $ids=null): string {
    static $own=null;
    if($ids===null){if($own===null)$own=pp211700_only(pp19590_ids());return $own;}
    $b=[];foreach($ids as $i)$b[pp1848_brand((int)$i)==='pappa'?'pappa':'peetri']=1;
    return count($b)===1?(string)array_key_first($b):'';
}
/** The site these orders came from. */
function pp211700_site(array $ids): string {
    $b=pp211700_only($ids);return $b===''?'peetripizza.ee ja pappapizza.ee':$b.'pizza.ee';
}
/** Brands for the photo of a pizza, the own one first: Margherita of Pappa is not the one of Peetri. */
function pp211700_photo(): array {return pp211700_only()==='pappa'?['pappa','peetri']:['peetri','pappa'];}
