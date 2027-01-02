<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v18.71 — Robinsoni Restoranid OS, owner 12.12 «Все» (whole pack):
 *  1 add many pizzerias at once (omanik.php, action=add-many);
 *  2 copy one pizzeria's site switches to all others (Wolt kuller is never copied: it calls a real courier);
 *  3 dough for the next two delivery days (Mon/Wed/Fri) for every pizzeria;
 *  4 «Kodulehel otsas» for all pizzerias in one list (what is switched off on peetripizza.ee and where);
 *  5 «Eile» line in Täna;
 *  6 month revenue goal per pizzeria (private_data/owner-goals-v1871.json, cents only).
 * Helpers only. Reads/writes our own private_data files. Nothing is sent to peetripizza.ee. No customer data.
 */

const PP1871_COPY=['status','wait','dough','bonus','pause','otsas','reopen']; // never 'wolt' (v18.84: + pause, otsas)

/** Copy switches from one pizzeria to the others. Returns how many pizzerias were changed. */
function pp1871_copy_switches(int $from,array $to): int {
    $src=pp1843_switches($from);$n=0;
    foreach($to as $id){$id=(int)$id;if($id<1||$id===$from)continue;
        if(pp19900_site_brand($id)!==pp19900_site_brand($from))continue; // v19.91: a switch proven on one site is not proven on the other
        $cur=pp1843_switches($id);$ch=false;
        foreach(PP1871_COPY as $k)if($cur[$k]!==$src[$k]){if(pp1843_set_switch($id,$k,$src[$k]))$ch=true;}
        if($ch)$n++;}
    return $n;
}


