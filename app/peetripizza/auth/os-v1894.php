<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.94 — Robinsoni Restoranid OS as its own platform (owner 14.12 «Делаем все», all six):
 *  1 own address /peetripizza/os/ (os/index.php runs omanik.php; omanik.php itself only forwards there);
 *  2 own session cookie PEETRI_OS (path /peetripizza/os/): the kitchen session PEETRI_STAFF never carries owner rights;
 *  3 own menu Täna · Aruanne · Pitseeriad · Seaded (Video inside Seaded), no kitchen links;
 *  4 own home-screen icon (os/manifest.php, assets/os-icon-*-v1894.png);
 *  5 «Pitseeriad»: tablets, printer, versions and LIVE of every pizzeria on one page;
 *  6 «Juhataja» passwords: managers see Täna / Aruanne / Pitseeriad for their pizzerias only, change nothing.
 * Managers live in private_data/os-managers-v1894.json (password_hash only). Nothing is sent to peetripizza.ee.
 */

const PP1894_MGR_IDLE=1209600; // 14 days since the last visit
const PP1894_TAB_ICONS=[
 'tooted'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l9 16H3z"/><circle cx="10" cy="13" r="1.2"/><circle cx="14" cy="15" r="1.2"/><circle cx="12" cy="9.5" r="1"/></svg>', // v18.96
 'tainas'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="12" cy="14" rx="8" ry="5"/><path d="M8 13c1-1 2-1 3 0M13 15c1-1 2-1 3 0"/></svg>', // v18.96
 'kohad'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>'];

function pp1894_mgr_file(): string {return pp1847_dir().'/os-managers-v1894.json';}
/** @return array<string,array{name:string,hash:string,ids:int[],at:int}> */
function pp1894_managers(): array {
    $j=pp1847_json(pp1894_mgr_file());$out=[];
    foreach((array)($j['list']??[]) as $k=>$m){
        if(!is_array($m)||!preg_match('/^[a-f0-9]{12}$/',(string)$k)||!is_string($m['hash']??null))continue;
        $out[(string)$k]=['name'=>(string)($m['name']??''),'hash'=>(string)$m['hash'],
            'ids'=>array_values(array_filter(array_map('intval',(array)($m['ids']??[])),static fn($x)=>$x>0)),'at'=>(int)($m['at']??0)];
    }
    return $out;
}
function pp1894_managers_save(array $list): bool {
    $d=pp1847_dir();if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $tmp=pp1894_mgr_file().'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode(['list'=>$list],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);if(@rename($tmp,pp1894_mgr_file()))return true;@unlink($tmp);return false;
}
/** v21.0.48: «seen now» of one Juhataja; a Juhataja deleted in the same second stays deleted. */
function pp214700_mgr_seen(string $k): void {pp214700_locked(pp1894_mgr_file(),static function()use($k):void{$l=pp1894_managers();if(!isset($l[$k]))return;$l[$k]['at']=time();pp1894_managers_save($l);});}
function pp1894_manager_add(string $name,string $password,array $ids): string {return (string)pp214700_locked(pp1894_mgr_file(),static fn()=>pp214700_aside(pp1894_mgr_file())?pp1894_manager_add0($name,$password,$ids):'mgrbad','mgrbad');}
function pp1894_manager_add0(string $name,string $password,array $ids): string {
    $name=trim(preg_replace('/\s+/u',' ',$name)??'');
    if($name===''||mb_strlen($name,'UTF-8')>40)return 'mgrname';
    if(strlen($password)<10||strlen($password)>256)return 'mgrpw'; // v19.71 (5): was 8
    if(!$ids)return 'mgrids'; // v19.71 (5): at least one pizzeria
    $owner=pp1847_owner_hash();if($owner!==null&&password_verify($password,$owner))return 'mgrsame';
    $list=pp1894_managers();
    foreach($list as $m)if(password_verify($password,$m['hash']))return 'mgrsame';
    if(count($list)>=20)return 'mgrmany';
    $list[bin2hex(random_bytes(6))]=['name'=>$name,'hash'=>password_hash($password,PASSWORD_DEFAULT),
        'ids'=>array_values(array_unique(array_filter(array_map('intval',$ids),static fn($x)=>$x>0))),'at'=>0];
    return pp1894_managers_save($list)?'mgr':'mgrbad';
}
function pp1894_manager_del(string $key): bool {
    return pp214700_locked(pp1894_mgr_file(),static function()use($key):bool{$list=pp1894_managers();if(!isset($list[$key]))return false;unset($list[$key]);return pp1894_managers_save($list);});
}
function pp1894_manager_login(string $password): bool {
    if($password===''||strlen($password)>256)return false;
    foreach(pp1894_managers() as $k=>$m){
        if(!password_verify($password,$m['hash']))continue;
        session_regenerate_id(true);
        unset($_SESSION['pp_owner_at']);
        $_SESSION['pp1894_mgr']=$k;$_SESSION['pp1894_fp']=hash('sha256',$m['hash']);$_SESSION['pp1894_at']=time();
        if(function_exists('pp19710_os_session_mark'))pp19710_os_session_mark(); // v19.71 (3)
        pp214700_mgr_seen((string)$k);
        return true;
    }
    return false;
}
/** The manager of this session, or null. A deleted manager or a new password ends the session at once. */
function pp1894_manager(): ?array {
    pp_start();
    $k=(string)($_SESSION['pp1894_mgr']??'');if($k==='')return null;
    if(function_exists('pp19710_os_session_ok')&&!pp19710_os_session_ok()){pp1894_manager_logout();return null;} // v19.71 (3)
    $list=pp1894_managers();$m=$list[$k]??null;$t=(int)($_SESSION['pp1894_at']??0);
    if(!$m||!hash_equals(hash('sha256',$m['hash']),(string)($_SESSION['pp1894_fp']??''))||time()-$t>PP1894_MGR_IDLE){pp1894_manager_logout();return null;}
    $_SESSION['pp1894_at']=time();
    if(time()-$m['at']>3600)pp214700_mgr_seen($k);
    return $m+['key'=>$k];
}
function pp1894_manager_logout(): void {unset($_SESSION['pp1894_mgr'],$_SESSION['pp1894_fp'],$_SESSION['pp1894_at']);}
/** Pizzerias this session may see: all for the owner, the manager's own list for a manager (v19.71: empty list = none). */
function pp1894_scope(array $ids): array {
    $only=$GLOBALS['pp1894_only']??null;
    if(!is_array($only))return array_values($ids);
    if(!$only)return []; // v19.71 (5): a Juhataja with no pizzerias ticked sees nothing (was: everything)
    return array_values(array_filter($ids,static fn($id)=>in_array((int)$id,$only,true)));
}

/** v18.94 (5): one row per pizzeria for «Pitseeriad» — tablets, printer (PC agent or Chrome station), versions, LIVE. */
function pp1894_devices(int $id,array $point,int $now): array {
    $hb=pp1847_json(pp1847_dir().'/heartbeat-'.$id.'.json')??[];$tabs=[];
    foreach($hb as $dev){if(!is_array($dev))continue;$seen=(int)($dev['seen']??0);if($now-$seen>7*86400)continue;
        $tabs[]=['name'=>(string)($dev['name']??''),'kind'=>(string)($dev['kind']??''),'version'=>(string)($dev['version']??''),'ago'=>$now-$seen,'live'=>($dev['mode']??'')==='live']+(isset($dev['bat'])?['bat'=>(int)$dev['bat'],'chg'=>!empty($dev['chg'])]:[]);} // v20.48: battery
    usort($tabs,static fn($a,$b)=>$a['ago']<=>$b['ago']);
    $pq=pp1847_json(pp1847_dir().'/print-queue-'.$id.'.json')??[];
    $ag=is_array($pq['agent']??null)?$pq['agent']:null;$st=is_array($pq['station']??null)?$pq['station']:null;
    $agAgo=$ag&&isset($ag['seen'])?$now-(int)$ag['seen']:null;$stAgo=$st&&isset($st['seen'])?$now-(int)$st['seen']:null;
    $waiting=0;foreach((array)($pq['jobs']??[]) as $j)if(is_array($j)&&($j['state']??'')==='queued')$waiting++;
    $printer=null;
    if($agAgo!==null&&($stAgo===null||$agAgo<=$stAgo))$printer=['how'=>'Arvuti agent','name'=>(string)($ag['printer']??''),'ago'=>$agAgo,'err'=>(string)($ag['error']??'')];
    elseif($stAgo!==null)$printer=['how'=>'Chrome arvutis','name'=>(string)($st['name']??''),'ago'=>$stAgo,'err'=>''];
    return ['tabs'=>$tabs,'printer'=>$printer,'waiting'=>$waiting,'live_ago'=>$point['live_at']?$now-(int)$point['live_at']:null,'online'=>(int)$point['devices_online']];
}
