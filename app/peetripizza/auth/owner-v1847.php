<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v18.46 — Omaniku keskus helpers (owner 05.12: «как следить за пиццериями, добавлять новые»).
 * - Owner password: only a hash, in peetri_owner_auth.php OUTSIDE the web folder (next to peetri_staff_auth.php).
 *   Set it once over SSH: php tools/omanik-seadista.php  (the password is asked, hidden).
 * - Pizzeria list changes made by the owner (add / hide / rename) live in private_data/owner-locations-v1847.json and are
 *   applied on top of peetri_locations.php. Nothing here writes to peetripizza.ee.
 */
const PP1847_OWNER_IDLE=43200; // 12 h without use -> owner password again

const PP1848_BRANDS=['peetri'=>'Peetri Pizza','pappa'=>'Pappa Pizza'];
/** v18.48: 'peetri' or 'pappa' for a pizzeria id (owner picks it in Omaniku keskus → Pitseeriad). */
function pp1848_brand(int $id): string {
    static $b=null;if($b===null)$b=pp1847_overrides()['brands'];
    if(isset($b[$id]))return $b[$id]==='pappa'?'pappa':'peetri';
    // v19.4.1 (owner 15.12 «не видно папа пиццерий»): in Robinsoni OS a pizzeria the owner never set gets Pappa from his
    // pappapizza.ee list (pp1941_brand_names). The kitchen never registers names, so it keeps the stored brand only.
    if(isset($GLOBALS['pp1941_pappa_auto'][$id]))return 'pappa';
    // v19.91: a point of pappapizza.ee is Pappa (red) in the kitchen and in OS until the owner says otherwise
    return pp19900_site_brand($id)==='pappa'?'pappa':'peetri';
}
function pp1941_brand_names(array $names): void {
    if(!function_exists('pp1921_pappa_guess'))return;
    $b=pp1847_overrides()['brands'];$g=[];
    foreach($names as $id=>$n)if(!isset($b[(int)$id])&&(pp19900_site_brand((int)$id)==='pappa'||pp1921_pappa_guess((string)$n)))$g[(int)$id]=true;
    $GLOBALS['pp1941_pappa_auto']=$g;
}
function pp1847_owner_file(): string {return dirname(__DIR__,3).'/peetri_owner_auth.php';}
function pp1847_owner_hash(): ?string {
    $f=pp1847_owner_file();
    if(!is_file($f))return null;
    $d=require $f;
    $h=is_array($d)?($d['hash']??null):null;
    return is_string($h)&&strlen($h)>20?$h:null;
}
function pp1847_owner_ok(): bool {
    pp_start();
    // v19.71 (3): «Logi kõik seadmed välja» ends every owner session that started before it
    if(function_exists('pp19710_os_session_ok')&&!pp19710_os_session_ok())unset($_SESSION['pp_owner_at'],$_SESSION['pp19710_os']);
    $t=(int)($_SESSION['pp_owner_at']??0);
    if($t<1||time()-$t>PP1847_OWNER_IDLE){
        unset($_SESSION['pp_owner_at']);
        // v18.49: the owner's own phone stays unlocked for 30 days (sliding) when "Jäta see seade meelde" was ticked.
        if(!pp18490_owner_device_ok())return false;
        session_regenerate_id(true);
        if(function_exists('pp19710_os_session_mark'))pp19710_os_session_mark();
    }
    $_SESSION['pp_owner_at']=time();
    return true;
}
function pp1847_owner_login(string $password,bool $remember=false): bool {
    $h=pp1847_owner_hash();
    if($h===null||$password===''||strlen($password)>256||!password_verify($password,$h))return false;
    session_regenerate_id(true);
    $_SESSION['pp_owner_at']=time();
    if(function_exists('pp19710_os_session_mark'))pp19710_os_session_mark(); // v19.71 (3)
    if($remember)pp18490_owner_device_add();
    return true;
}
/*
 * v18.49 (owner 06.12): "вход владельца на 30 дней". A random 32-byte token lives only in this device's cookie
 * (HttpOnly, Secure, SameSite=Strict, path /peetripizza/). The server keeps only sha256(token), the last use time and a
 * fingerprint of the owner password hash: a new owner password (tools/omanik-seadista.php) unlocks no old phone.
 * "Lukusta" forgets this device. File: private_data/owner-devices-v18490.json (outside git, like all private_data).
 */
const PP18490_OWNER_COOKIE='PEETRI_OWNER';
const PP18490_OWNER_TTL=2592000; // 30 days since last use
function pp18490_owner_devices_file(): string {return pp1847_dir().'/owner-devices-v18490.json';}
function pp18490_owner_fp(): string {$h=pp1847_owner_hash();return $h===null?'':hash('sha256','pp18490-owner:'.$h);}
function pp18490_owner_devices(): array {
    $j=pp1847_json(pp18490_owner_devices_file());$now=time();$out=[];
    foreach((array)($j['devices']??[]) as $k=>$d)if(is_string($k)&&preg_match('/^[a-f0-9]{64}$/D',$k)&&is_array($d)&&$now-(int)($d['used']??0)<=PP18490_OWNER_TTL)$out[$k]=['used'=>(int)$d['used'],'fp'=>(string)($d['fp']??'')];
    return $out;
}
function pp18490_owner_devices_save(array $devices): bool {
    $dir=pp1847_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=pp18490_owner_devices_file();$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode(['devices'=>(object)$devices]),LOCK_EX)===false)return false;
    @chmod($tmp,0600);return @rename($tmp,$f);
}
function pp18490_owner_cookie(string $v,int $exp): void {
    if(headers_sent())return;
    setcookie(PP18490_OWNER_COOKIE,$v,['expires'=>$exp,'path'=>'/peetripizza/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
}
function pp18490_owner_token_id(): ?string {
    $raw=$_COOKIE[PP18490_OWNER_COOKIE]??null;
    if(!is_string($raw)||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$raw))return null;
    return hash('sha256','pp18490-dev:'.$raw);
}
function pp18490_owner_device_add(): void {
    $raw=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
    $d=pp18490_owner_devices();$old=pp18490_owner_token_id();if($old!==null)unset($d[$old]); // v21.0.60: the same phone again is not an eleventh phone
    $d[hash('sha256','pp18490-dev:'.$raw)]=['used'=>time(),'fp'=>pp18490_owner_fp()];
    if(count($d)>10){uasort($d,static fn($a,$b)=>$b['used']<=>$a['used']);$d=array_slice($d,0,10,true);}
    if(pp18490_owner_devices_save($d))pp18490_owner_cookie($raw,time()+PP18490_OWNER_TTL);
}
function pp18490_owner_device_ok(): bool {
    $id=pp18490_owner_token_id();if($id===null)return false;
    $d=pp18490_owner_devices();$fp=pp18490_owner_fp();
    if($fp===''||!isset($d[$id])||!hash_equals($d[$id]['fp'],$fp)){pp18490_owner_cookie('',1);return false;}
    if(time()-$d[$id]['used']>3600){$d[$id]['used']=time();pp18490_owner_devices_save($d);pp18490_owner_cookie((string)$_COOKIE[PP18490_OWNER_COOKIE],time()+PP18490_OWNER_TTL);}
    return true;
}
function pp18490_owner_device_forget(): void {
    $id=pp18490_owner_token_id();
    if($id!==null){$d=pp18490_owner_devices();if(isset($d[$id])){unset($d[$id]);pp18490_owner_devices_save($d);}}
    pp18490_owner_cookie('',1);
}
function pp1847_dir(): string {return dirname(__DIR__).'/private_data';}
function pp1847_overrides(): array {
    $f=pp1847_dir().'/owner-locations-v1847.json';
    $j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    $j=is_array($j)?$j:[];
    $ids=static fn($v)=>is_array($v)?array_values(array_unique(array_filter(array_map('intval',$v),static fn($x)=>$x>0))):[];
    $names=[];foreach((array)($j['names']??[]) as $k=>$v)if((int)$k>0&&is_string($v)&&trim($v)!=='')$names[(int)$k]=mb_substr(trim($v),0,60,'UTF-8');
    // v18.48: brand per pizzeria (Peetri Pizza is the default, only Pappa Pizza points are stored)
    $brands=[];foreach((array)($j['brands']??[]) as $k=>$v)if((int)$k>0&&isset(PP1848_BRANDS[$v]))$brands[(int)$k]=$v; // v19.4.1: «peetri» kept too = the owner said so (no Pappa guess)
    return ['added'=>$ids($j['added']??[]),'hidden'=>$ids($j['hidden']??[]),'names'=>$names,'brands'=>$brands];
}
function pp1847_save_overrides(array $o): bool {
    $dir=pp1847_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=$dir.'/owner-locations-v1847.json';$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    $data=json_encode(['added'=>array_values($o['added']),'hidden'=>array_values($o['hidden']),'names'=>(object)$o['names'],'brands'=>(object)($o['brands']??[]),'at'=>time()],JSON_UNESCAPED_UNICODE);
    if(!is_string($data)||@file_put_contents($tmp,$data,LOCK_EX)===false)return false;
    @chmod($tmp,0600);return @rename($tmp,$f);
}
/** Applied inside pp_locations(): server file + owner's added ones, minus hidden, with owner's names. */
function pp1847_apply_overrides(array $base): array {
    $o=pp1847_overrides();
    $byId=[];foreach($base as $l)$byId[(int)$l['id']]=$l;
    if($o['added']){
        $names=[];
        if(function_exists('pp1815_upstream_list'))foreach(pp1815_upstream_list() as $u)if(is_array($u))$names[(int)($u['id']??0)]=(string)($u['name']??'');
        foreach($o['added'] as $id)if(!isset($byId[$id]))$byId[$id]=['id'=>$id,'name'=>$names[$id]??('Pitseeria '.$id)];
    }
    foreach($o['names'] as $id=>$n)if(isset($byId[$id]))$byId[$id]['name']=$n;
    foreach($o['hidden'] as $id)unset($byId[$id]);
    return array_values($byId);
}
/** 21.0.18: the last public phone of every pizzeria. The list above is deleted after each change on the site and has no Pappa rows while
 *  pappapizza.ee is silent, so the phone buttons in Robinsoni OS came and went. */
function pp211800_tel_file(): string {return pp1847_dir().'/owner-tel-v211800.json';}
function pp211800_tel_keep(array $rows): void {
    $was=pp1847_json(pp211800_tel_file())??[];$t=$was;
    foreach($rows as $id=>$r)if(($r['phone']??'')!=='')$t[(string)$id]=$r['phone'];
    if($t===$was)return;
    $f=pp211800_tel_file();$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode((object)$t))!==false){@chmod($tmp,0600);@rename($tmp,$f);}
}
/** Full public rows from peetripizza.ee/api/pizzeria-list (wait time, closed, hours, missing ids). Cached 5 min. */
function pp1847_site_rows(): array {
    $f=pp1847_dir().'/owner-site-v1847.json';
    $old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    if(is_array($old)&&time()-(int)($old['at']??0)<300&&is_array($old['rows']??null))return $old;
    if(is_array($old)&&time()-(int)($old['tried']??0)<60)return ['at'=>(int)($old['at']??0),'rows'=>(array)($old['rows']??[]),'stale'=>true]; // v20.29: a silent site is asked once a minute, not on every page
    $rows=null;
    $ints=static fn($v)=>is_array($v)?array_values(array_filter(array_map('intval',$v),static fn($x)=>$x>0)):[];
    // v19.91: Pappa Pizza rows too (own site, our ids). Peetri decides if the read was good; a silent Pappa site = no row («—»).
    $peetri=pp19910_list('peetri',6);
    if($peetri!==null)foreach(array_merge($peetri,pp19910_list('pappa',4)??[]) as $r)
        $rows[(string)$r['id']]=['wait'=>isset($r['wait_time_minutes'])?(int)$r['wait_time_minutes']:null,'closed'=>!empty($r['is_temporarily_closed']),
            'hours'=>is_array($r['opening_hours']??null)?$r['opening_hours']:[],'phone'=>is_string($r['phone']??null)?mb_substr($r['phone'],0,30,'UTF-8'):'', /* v19.7 */'toppings'=>$ints($r['missingToppingIds']??null),'products'=>$ints($r['missingSimpleProductIds']??null)];
    if(is_array($rows)&&$rows){
        $new=['at'=>time(),'rows'=>$rows];
        $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
        if(@file_put_contents($tmp,json_encode($new))!==false){@chmod($tmp,0600);@rename($tmp,$f);}
        pp211800_tel_keep($rows);
        return $new;
    }
    $try=['at'=>(int)($old['at']??0),'rows'=>(object)($old['rows']??[]),'tried'=>time()];$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($try))!==false){@chmod($tmp,0600);@rename($tmp,$f);}
    if(is_array($old)&&is_array($old['rows']??null))return $old+['stale'=>true];
    return ['at'=>0,'rows'=>[],'stale'=>true];
}
function pp1847_today_hours(array $hours): ?string {
    $dow=(int)(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('N');
    foreach($hours as $h)if(is_array($h)&&in_array($dow,array_map('intval',(array)($h['days']??[])),true))
        return ($h['mode']??'')==='range'?sprintf('%02d–%02d',(int)($h['fromHour']??0),(int)($h['toHour']??0)):'suletud';
    return null;
}
function pp1847_json(string $file): ?array {
    if(!is_file($file)||@filesize($file)>4000000)return null;
    $j=json_decode((string)@file_get_contents($file),true);
    return is_array($j)?$j:null;
}
/** The daily totals of one pizzeria, [day => totals]. v21.0.22: a page asked for the same file two to four times (header, list,
 * page) and kept every copy, so with many pizzerias it was slow and heavy. Read once per page; read again only when the file
 * itself has changed (it is replaced as a whole: another inode). */
function pp1847_days(int $id): array {
    static $c=[];$f=pp1847_dir().'/analytics-days-'.$id.'.json';
    clearstatcache(true,$f);$s=@stat($f);if(!$s)return [];$k=$s['ino'].':'.$s['mtime'].':'.$s['size'];
    if(($c[$id][0]??'')!==$k){$d=pp1847_json($f)['days']??[];$c[$id]=[$k,is_array($d)?$d:[]];}
    return $c[$id][1];
}
/** Everything the owner page shows for one pizzeria, from files the kitchen tablets already write. No customer data. */
function pp1847_point(int $id): array {
    $d=pp1847_dir();$now=time();
    $hb=pp1847_json($d.'/heartbeat-'.$id.'.json')??[];
    $online=0;$total=0;$liveAt=0;$versions=[];$lastSeen=0;
    foreach($hb as $dev){if(!is_array($dev))continue;$total++;$seen=(int)($dev['seen']??0);$lastSeen=max($lastSeen,$seen);
        if($now-$seen<=180)$online++;if(($dev['mode']??'')==='live')$liveAt=max($liveAt,(int)($dev['live_at']??0));
        $v=(string)($dev['version']??'');if($v!==''&&$now-$seen<=86400)$versions[$v]=true;}
    $pq=pp1847_json($d.'/print-queue-'.$id.'.json');
    $station=is_array($pq['station']??null)&&isset($pq['station']['seen'])?$now-(int)$pq['station']['seen']:null;
    $waiting=0;foreach((array)($pq['jobs']??[]) as $j)if(is_array($j)&&($j['state']??'')==='queued')$waiting++;
    $wait=pp1847_json($d.'/wait-'.$id.'.json');
    $days=pp1847_days($id);
    $today=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');
    $t=is_array($days[$today]??null)?$days[$today]:[];
    return ['devices_online'=>$online,'devices'=>$total,'last_seen'=>$lastSeen,'live_at'=>$liveAt,'versions'=>array_keys($versions),
        'station_ago'=>$station,'print_waiting'=>$waiting,'wait'=>is_array($wait)?(int)($wait['minutes']??0):null,
        'today_orders'=>(int)($t['n']??0),'today_cents'=>(int)($t['m']??0),'days'=>$days];
}
/** Week report from the daily totals kept by kitchen-analytics.php (Tallinn days). */
function pp1847_week(array $days,int $offsetDays=0): array {
    $tz=new DateTimeZone('Europe/Tallinn');$end=(new DateTimeImmutable('now',$tz))->setTime(0,0)->modify('-'.$offsetDays.' days');
    $T=['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'late'=>0,'dl'=>0,'ps'=>0,'pn'=>0];
    for($i=0;$i<7;$i++){$k=$end->modify('-'.$i.' days')->format('Y-m-d');$x=$days[$k]??null;if(!is_array($x))continue;foreach($T as $f=>$_)$T[$f]+=(float)($x[$f]??0);}
    return ['orders'=>(int)$T['n'],'cents'=>(int)$T['m'],'avg_cents'=>$T['mn']?(int)round($T['m']/$T['mn']):null,'pizzas'=>(int)$T['p'],
        'prep'=>$T['pn']?round($T['ps']/$T['pn'],1):null,'late'=>(int)$T['late'],'with_deadline'=>(int)$T['dl']];
}
