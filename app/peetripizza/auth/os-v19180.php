<?php
declare(strict_types=1);
/*
 * Robinsoni OS v19.18 (owner 17.12 «Не pakki а vanni, и почему не видно кто сколько заказывал?»).
 *  1 Jahutatud dough is counted in tubs (vann, 15 balls), not packages: «6 vanni», «13,3 pitsat / vann».
 *  2 «Järgmised tarned» only read our own dough-<id>.json, which stays empty because kitchens order in the official
 *    Peetri panel. The table now shows the last two order days (Mon/Wed/Fri) with what each pizzeria ordered,
 *    from the Peetri site (dough-site-days-<id>.json, v19.4.1) plus our own list. Pizzerias whose tablet has no
 *    Peetri login go to one line at the bottom: we cannot see their orders, so they are not counted as «tellimata».
 * Read only. Nothing is sent to peetripizza.ee. No customer data.
 */

/** Site product id / our catalog key that means chilled dough in a tub. */
function pp19180_is_vann(string $k): bool {return (bool)preg_match('/jahut|chilled/i',$k);}
function pp19180_vanni(int $n): string {return $n===1?'1 vann':$n.' vanni';}

/** The last $count dough order days (Mon, Wed, Fri), today included, oldest first. */
function pp19180_order_days(DateTimeImmutable $now,int $count=2): array {
    $o=[];$d=$now->setTime(0,0);
    for($i=0;$i<14&&count($o)<$count;$i++,$d=$d->modify('-1 day'))if(in_array((int)$d->format('N'),[1,3,5],true))$o[]=$d->format('Y-m-d');
    return array_reverse($o);
}

/** Our own kitchen dough list, not cancelled. */
function pp19180_own(int $id): array {
    $f=dirname(__DIR__).'/private_data/dough-'.$id.'.json';
    if(!is_file($f)||@filesize($f)>2500000)return [];
    $j=json_decode((string)@file_get_contents($f),true);$o=[];
    foreach((is_array($j)?$j:[]) as $r)if(is_array($r)&&!preg_match('/tühist|cancel/i',(string)($r['status']??'')))$o[]=$r;
    return $o;
}

/** What one pizzeria ordered on each order day: [day => ['v'=>tubs,'x'=>[other name=>qty],'t'=>'HH:MM']]. */
function pp19180_ordered(int $id,array $days): array {
    $o=[];if(!$days)return $o;
    $add=static function(string $d,string $k,int $q,string $t='') use (&$o): void {
        if($q<=0)return;$o[$d]??=['v'=>0,'x'=>[],'t'=>''];
        if(pp19180_is_vann($k))$o[$d]['v']+=$q;else{$k=mb_strtolower(str_replace('_',' ',$k),'UTF-8');$o[$d]['x'][$k]=($o[$d]['x'][$k]??0)+$q;}
        if($t>$o[$d]['t'])$o[$d]['t']=$t;
    };
    $last=end($days);$next=(new DateTimeImmutable($last.' 12:00'))->modify('+1 day')->format('Y-m-d');
    $site=function_exists('pp1941_days')?pp1941_days($id,$days[0],$next):[];
    foreach($days as $d)foreach((array)($site[$d]['i']??[]) as $k=>$q)$add($d,(string)$k,(int)$q,(string)($site[$d]['t']??''));
    $siteHas=array_keys($o);
    foreach(pp19180_own($id) as $r){$d=substr((string)($r['created_at']??''),0,10);if(!in_array($d,$days,true)||in_array($d,$siteHas,true))continue;
        $t=preg_match('/T(\d{2}:\d{2})/',(string)($r['created_at']??''),$m)?$m[1]:'';
        foreach((array)($r['items']??[]) as $it)if(is_array($it))$add($d,(string)($it['key']??''),(int)($it['packages']??0),$t);}
    return $o;
}

/** Can the OS see this pizzeria's dough orders at all (Peetri login kept, or any data)? */
function pp19180_visible(int $id): bool {
    $dir=dirname(__DIR__).'/private_data';
    if(is_file($dir.'/dough-site-days-'.$id.'.json')||is_file($dir.'/dough-'.$id.'.json'))return true;
    if(!function_exists('pp1901_read'))return false;
    $r=pp1901_read($id);return is_string($r['t']??null)&&strlen((string)$r['t'])>=12&&empty($r['dead']);
}

/** Tubs ordered in a period: the larger of the Peetri site (by order day) and our own list (by delivery day). */
function pp19180_vanni_period(int $id,string $from,string $to): int {
    $site=0;if(function_exists('pp1941_days'))foreach(pp1941_days($id,$from,$to) as $v)foreach((array)($v['i']??[]) as $k=>$q)if(pp19180_is_vann((string)$k))$site+=(int)$q;
    $own=0;foreach(pp19180_own($id) as $r){$d=(string)($r['delivery_date']??'');if($d<$from||$d>=$to)continue;
        foreach((array)($r['items']??[]) as $it)if(is_array($it)&&pp19180_is_vann((string)($it['key']??'')))$own+=(int)($it['packages']??0);}
    return max($site,$own);
}

/** Short line of what was ordered: «6 vanni · 1 külmutatud». */
function pp19180_line(int $v,array $x): string {
    $p=[];if($v>0)$p[]=pp19180_vanni($v);arsort($x);foreach($x as $k=>$q)$p[]=(int)$q.' '.pp19370_name((string)$k);return implode(' · ',$p);
}

/** v19.37 (5) owner 18.12: site keys in plain words. «gluteenivaba30» → «gluteenivaba 30 cm», «kylmutatud» → «külmutatud». */
function pp19370_name(string $k): string {
    $k=trim(mb_strtolower(str_replace('_',' ',$k),'UTF-8'));
    $k=(string)preg_replace('/\bk[yu]lmutatud\b/u','külmutatud',$k);
    $k=(string)preg_replace(['/^taistera/u','/^go[ -]pitsapohjad.*$/u','/(\p{L})-(\d)/u'],['täistera','GO pitsapõhjad','$1 $2'],$k); // v21.0.32: the site writes «taistera-20», «go-pitsapohjad-6»
    $k=(string)preg_replace('/(\p{L})\s?(\d{2})(?:\s?cm)?$/u','$1 $2 cm',$k);
    return $k;
}
