<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.15 — Robinsoni OS as a Juhataja sees it.
 *  1 Pages the owner has not filled yet (Koolitus, Eksam, Lepingud, Tarnijad, Pakkumised, Ekraanid, Kuu pitsa) are not in the menu of a Juhataja:
 *    he can not fill them himself. They come back by themselves with the first record. The address keeps working.
 *  2 Frantsiis opens first only while something waits for a confirmation, then Täna.
 *  3 One pizzeria: the same sum and the word «Online 1» are not written twice (os-juhataja-v211500.css, class yk215).
 * Reads only, stores nothing.
 */

/** Pages of pp206000_map() that are empty for this Juhataja, [] for the owner. */
function pp211500_empty(): array {
    static $o=null;if($o!==null)return $o;
    global $mgr,$kbScope;if(!is_array($mgr??null))return $o=[];
    $ids=array_map('intval',(array)($kbScope??[]));$today=pp19280_today();$o=[];
    foreach(['koolitus','lepingud','partnerid','pakkumised'] as $s)if(!pp19280_visible($s,pp19280_all($s),false,$ids,$today))$o[]='fr&s='.$s;
    if(!ppfr_exam_get()['ok'])$o[]='eksam';
    if(!array_filter(pp203800_read()['s'],static fn($s)=>in_array((int)$s['id'],$ids,true)))$o[]='ekraanid';
    $K=pp19950_visible($ids,false);
    if(!array_filter((array)(pp1881m_read(PP204100_FILE)['m']??[]),static fn($r,$k)=>is_array($r)&&isset($K[$k]),ARRAY_FILTER_USE_BOTH))$o[]='kampaaniad&osa=kuupitsa';
    return $o;
}
/** One line under the tiles of Frantsiis: what is still to come. */
function pp211500_later(): string {
    $n=['fr&s=koolitus'=>'Koolitus','eksam'=>'Eksam','fr&s=lepingud'=>'Lepingud','fr&s=partnerid'=>'Tarnijad','fr&s=pakkumised'=>'Tarnijate pakkumised'];
    $x=array_intersect_key($n,array_flip(pp211500_empty()));
    return $x?'<p class="nt215">Veel tühi: '.implode(', ',$x).'. Tuleb siia ise, kui omanik on selle täitnud.</p>':'';
}
/** The first page after the login: Frantsiis while the Juhataja has something to confirm or to teach, otherwise Täna. */
function pp211500_first(array $mgr,array $ids): string {
    $c=['mgr'=>$mgr,'ids'=>array_map('intval',$ids),'today'=>pp19280_today(),'rc'=>pp19251_all(),'nameOf'=>static fn(int $i):string=>''];
    foreach(pp19280_tasks($c) as [$href])if(!in_array($href,['?v=fr&s=lepingud','?v=fr&s=pakkumised'],true))return 'frantsiis'; // those two are news, nobody can tick them off
    return 'punktid';
}
