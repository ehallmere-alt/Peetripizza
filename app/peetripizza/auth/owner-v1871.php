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

/** The next $count dough delivery days (Mon, Wed, Fri), today included. */
function pp1871_dough_days(DateTimeImmutable $now,int $count=2): array {
    $o=[];$d=$now->setTime(0,0);
    for($i=0;$i<14&&count($o)<$count;$i++,$d=$d->modify('+1 day'))if(in_array((int)$d->format('N'),[1,3,5],true))$o[]=$d->format('Y-m-d');
    return $o;
}
/** Dough packages per delivery day for one pizzeria: [day => ['p'=>packages,'s'=>status]]. */
function pp1871_dough_for(int $id,array $days): array {
    $f=dirname(__DIR__).'/private_data/dough-'.$id.'.json';$o=[];
    if(!is_file($f)||@filesize($f)>2500000)return $o;
    $j=json_decode((string)@file_get_contents($f),true);if(!is_array($j))return $o;
    foreach($j as $r){if(!is_array($r))continue;$d=(string)($r['delivery_date']??'');if(!in_array($d,$days,true))continue;
        $st=(string)($r['status']??'');if(preg_match('/tühist|cancel/i',$st))continue;
        $o[$d]=['p'=>($o[$d]['p']??0)+(int)($r['total_packages']??0),'s'=>$st];}
    return $o;
}

/** Month goals: [id => cents]. */
function pp1871_goals_file(): string {return dirname(__DIR__).'/private_data/owner-goals-v1871.json';}
function pp1871_goals(): array {
    $f=pp1871_goals_file();$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$o=[];
    foreach((array)($j['g']??[]) as $k=>$v)if((int)$k>0&&is_numeric($v)&&$v>0)$o[(int)$k]=(int)$v;
    return $o;
}
function pp1871_goals_save(array $g): bool {
    $dir=dirname(pp1871_goals_file());if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=pp1871_goals_file();$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode(['g'=>(object)$g,'at'=>time()]),LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);return @rename($tmp,$f);
}
/** "13 000" / "13000,50" / "13 000 €" → cents, or null. */
function pp1871_parse_eur(string $s): ?int {
    $s=trim(str_replace(["\u{a0}",' ','€'],'',$s));if($s==='')return 0;
    $s=str_replace(',','.',$s);if(!preg_match('/^\d{1,7}(\.\d{1,2})?$/D',$s))return null;
    return (int)round((float)$s*100);
}
