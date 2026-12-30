<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.90 — Halduskeskus, owner 14.12 «Организуй админку и как-то маловато всего» (picked 1,2,3,5,6):
 *  1) one Statistika (the tile opens the kitchen's own Statistika page),
 *  2) state right on the tiles (tablets, printer, server, site switches, today),
 *  3) order: Pappa brand on every side page, the same «← Halduskeskus», Seadmed + Süsteemi tervis = «Tahvlid ja server»,
 *  5) «Minu pitseeria»: dough, what is switched off on the site, today's hours,
 *  6) «Teated ja kontaktid»: the owner's notices and tasks for this pizzeria (also done ones) + «kellele helistada».
 * Read-only for the kitchen except the «Tagasi müüki» button (same api/site-control-v1884.php as Tooted).
 * Files in private_data/: owner-contacts-v1890.json, owner-notice-log-v1890.json. No customer data.
 */
require_once __DIR__.'/owner-more-v1881.php';
require_once __DIR__.'/official-v1843.php';

/** This kitchen's pizzeria id from the session (0 = none). */
function pp1890_pid(): int {$l=$_SESSION['pp_pizzeria']??null;return is_array($l)?(int)($l['id']??0):0;}
function pp1890_pname(): string {$l=$_SESSION['pp_pizzeria']??null;return is_array($l)?(string)($l['name']??''):'';}
function pp1890_pappa(?int $id=null): bool {$id??=pp1890_pid();return $id>0&&function_exists('pp1848_brand')&&pp1848_brand($id)==='pappa';}
/** class for <html> on the side pages */
function pp1890_html_class(): string {return pp1890_pappa()?' class="pp-brand-pappa"':'';}
/** «PEETRI PIZZA · HALDUSKESKUS» with the right brand */
function pp1890_eyebrow(string $sub=''): string {
    $b=pp1890_pappa()?'PAPPA PIZZA':'PEETRI PIZZA';
    return htmlspecialchars($b.($sub!==''?' · '.$sub:''),ENT_QUOTES,'UTF-8');
}
function pp1890_brand_title(): string {return pp1890_pappa()?'Pappa Pizza':'Peetri Pizza';}
/** v19.48 owner 18.12 «добавь лого где надо»: brand logo for the Halduskeskus headers. $dark = on the dark green band
 *  (white-on-green tile), else the green script logo on white. Pappa always gets its own logo. */
function pp19480_logo(bool $dark=false): string {
    $p=pp1890_pappa();$tile=$p||$dark;
    $src=$p?'pappa-logo-96-v1848.png':($dark?'peetri-logo-square-v185.png':'peetri-logo-green-160-v19480.png');
    return '<img class="pp19480-logo'.($tile?' pp19480-tile':'').'" src="assets/'.$src.'" alt="'.($p?'Pappa Pizza':'Peetri Pizza').'" width="'.($tile?44:53).'" height="44">';
}

/* ---------- 6) contacts: the owner fills them in Robinsoni OS → Seaded ---------- */
const PP1890_CONTACTS_MAX=6;
function pp1890_contacts(): array {
    $j=pp1881m_read('owner-contacts-v1890.json');$o=[];
    foreach((array)($j['c']??[]) as $c){
        if(!is_array($c))continue;$n=pp1881m_text((string)($c['n']??''),60);$p=pp1890_phone_clean((string)($c['p']??''));
        if($n===''&&$p==='')continue;$o[]=['n'=>$n,'p'=>$p];
        if(count($o)>=PP1890_CONTACTS_MAX)break;
    }
    return $o;
}
function pp1890_phone_clean(string $p): string {
    $p=trim(preg_replace('/[^0-9+ -]+/','',$p)??'');$p=preg_replace('/\s+/',' ',$p)??'';
    return substr($p,0,20);
}
/** $rows = [['n'=>..,'p'=>..], ...] from the owner form. */
function pp1890_contacts_save(array $names,array $phones): bool {
    $o=[];
    for($i=0;$i<PP1890_CONTACTS_MAX;$i++){
        $n=pp1881m_text((string)($names[$i]??''),60);$p=pp1890_phone_clean((string)($phones[$i]??''));
        if($n===''&&$p==='')continue;$o[]=['n'=>$n,'p'=>$p];
    }
    return pp1881m_write('owner-contacts-v1890.json',['c'=>$o,'at'=>time()]);
}

/* ---------- 6) notices: owner-notice-v1881.json keeps only the current one, so every new one is also logged here ---------- */
function pp1890_notice_log_add(string $nid,string $text,array $to,int $at): void {
    if($nid===''||$text==='')return;
    pp1881m_locked('owner-notice-log-v1890.json',static function()use($nid,$text,$to,$at):bool{ // v21.0.48
    $j=pp1881m_read('owner-notice-log-v1890.json');$l=is_array($j['l']??null)?$j['l']:[];
    $l[]=['id'=>$nid,'t'=>$text,'to'=>array_values(array_map('intval',$to)),'at'=>$at];
    $cut=time()-60*86400;$l=array_values(array_filter($l,static fn($x)=>is_array($x)&&(int)($x['at']??0)>=$cut));
    if(count($l)>60)$l=array_slice($l,-60);
    return pp1881m_write('owner-notice-log-v1890.json',['l'=>$l]);});
}
/** Notices for this pizzeria, newest first: [['t','at','current','seen'], ...] (30 days, max 8). */
function pp1890_notices_for(int $id): array {
    $cur=pp1881m_notice();$o=[];$seenIds=[];
    if($cur&&pp1881m_for($cur['to'],$id)){$o[]=['t'=>$cur['t'],'at'=>$cur['at'],'current'=>true,'seen'=>isset($cur['seen'][(string)$id])];$seenIds[$cur['id']]=true;}
    $j=pp1881m_read('owner-notice-log-v1890.json');$l=is_array($j['l']??null)?array_reverse($j['l']):[];
    $cut=time()-30*86400;
    foreach($l as $x){
        if(!is_array($x)||isset($seenIds[(string)($x['id']??'')])||(int)($x['at']??0)<$cut)continue;
        if(!pp1881m_for((array)($x['to']??[]),$id))continue;
        $seenIds[(string)$x['id']]=true;$o[]=['t'=>(string)($x['t']??''),'at'=>(int)$x['at'],'current'=>false,'seen'=>true];
        if(count($o)>=8)break;
    }
    return $o;
}
/** Tasks this pizzeria already did: [['t','at','by'], ...] newest first, max 8. */
function pp1890_tasks_done_for(int $id): array {
    $o=[];
    foreach(pp1881m_tasks() as $x){
        if(!is_array($x)||!pp1881m_for((array)($x['to']??[]),$id))continue;
        $d=((array)($x['done']??[]))[(string)$id]??null;if(!is_array($d))continue;
        $o[]=['t'=>(string)($x['t']??''),'at'=>(int)($d['at']??0),'by'=>(string)($d['by']??'')];
    }
    usort($o,static fn($a,$b)=>$b['at']<=>$a['at']);
    return array_slice($o,0,8);
}

/* ---------- 5) dough ---------- */
/** ['next'=>['date','packages','status']|null, 'last'=>['date','packages','status']|null, 'order_today'=>bool, 'next_order_day'=>'Y-m-d'] */
function pp1890_dough(int $id): array {
    $tz=new DateTimeZone('Europe/Tallinn');$now=new DateTimeImmutable('now',$tz);$today=$now->format('Y-m-d');
    $f=dirname(__DIR__).'/private_data/dough-'.$id.'.json';$rows=[];
    if(is_file($f)&&@filesize($f)<2500000){$j=json_decode((string)@file_get_contents($f),true);if(is_array($j))$rows=$j;}
    $next=null;$last=null;
    foreach($rows as $r){
        if(!is_array($r))continue;$d=(string)($r['delivery_date']??'');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d))continue;
        $st=(string)($r['status']??'Tellitud');if(preg_match('/tühist|cancel/i',$st))continue;
        $x=['date'=>$d,'packages'=>(int)($r['total_packages']??0),'status'=>$st];
        if($d>=$today){if($next===null||$d<$next['date'])$next=$x;}
        elseif($last===null||$d>$last['date'])$last=$x;
    }
    $orderToday=in_array((int)$now->format('N'),[1,3,5],true);
    $nd=$now;for($i=1;$i<=7;$i++){$nd=$now->modify('+'.$i.' days');if(in_array((int)$nd->format('N'),[1,3,5],true))break;}
    return ['next'=>$next,'last'=>$last,'order_today'=>$orderToday,'next_order_day'=>$nd->format('Y-m-d')];
}

const PP1890_WD=[1=>'esmaspäev','teisipäev','kolmapäev','neljapäev','reede','laupäev','pühapäev'];
/** 'täna', 'homme' or 'kolmapäev 16.12' */
function pp1890_day(string $ymd): string {
    $tz=new DateTimeZone('Europe/Tallinn');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$ymd,$tz);if(!$d)return $ymd;
    $t=new DateTimeImmutable('today',$tz);$diff=(int)$t->diff($d)->format('%r%a');
    if($diff===0)return 'täna';if($diff===1)return 'homme';if($diff===-1)return 'eile';
    return PP1890_WD[(int)$d->format('N')].' '.$d->format('j.n');
}
function pp1890_time(int $ts): string {
    if($ts<1)return '';$tz=new DateTimeZone('Europe/Tallinn');$d=(new DateTimeImmutable('@'.$ts))->setTimezone($tz);
    return pp1890_day($d->format('Y-m-d')).' '.$d->format('H:i');
}
