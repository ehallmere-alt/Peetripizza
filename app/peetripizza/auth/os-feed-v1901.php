<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v19.1 — Robinsoni OS reads the pizzerias' orders from peetripizza.ee by itself (owner 14.12:
 * OS numbers must not freeze when the kitchen tablet is closed).
 *
 * How: when a kitchen tablet reads LIVE (api/live.php), the peetripizza.ee login it already uses is kept for this
 * pizzeria in private_data/os-feed/<id>.json (0600, the folder is closed to the web; PHP session files in
 * private_data/sessions already hold the same value). While Robinsoni OS is open (or the optional cron), the server
 * reads GET https://peetripizza.ee/api/orders with that login at most once a minute per pizzeria and writes the same
 * numbers the tablet would (auth/analytics-store-v1901.php, ratings, cancelled/payment). Same order id = one order.
 *
 * v19.71: the kept login is encrypted with the vault key (outside the web folder).
 * ONLY READING. Nothing is sent to peetripizza.ee except that GET. No password is stored: when the site login expires
 * (401/403), the pizzeria waits until its tablet logs in again. Customer data is written exactly as the tablet does:
 * only a reviewer's first name (v18.95); phones and addresses never.
 * A pizzeria the owner hid is skipped and its login deleted. A login unused for 3 days is deleted.
 */
const PP1901_EVERY=60;        // seconds between two reads of one pizzeria
const PP1901_TABLET_FRESH=90; // the tablet itself sent LIVE this recently -> it already syncs, no extra read
const PP1901_FORGET=259200;   // 3 days without a good read -> forget the login

function pp1901_dir(): string {
    $d=dirname(__DIR__).'/private_data/os-feed';
    if(!is_dir($d)&&@mkdir($d,0700,true))@file_put_contents($d.'/.htaccess',"Require all denied\n");
    return $d;
}
function pp1901_file(int $id): string {return pp1901_dir().'/'.$id.'.json';}
function pp1901_read(int $id): array {
    $f=pp1901_file($id);if(!is_file($f)||@filesize($f)>8192)return [];
    $j=json_decode((string)@file_get_contents($f),true);if(!is_array($j))return [];
    // v19.71 (1): the site login is kept encrypted (auth/security-v19710.php); an old plain one still reads
    if(is_string($j['t']??null)&&function_exists('pp19710_open')){$t=pp19710_open($j['t']);if($t==='')unset($j['t']);else $j['t']=$t;}
    return $j;
}
function pp1901_write(int $id,array $rec): void {
    $f=pp1901_file($id);$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(is_string($rec['t']??null)&&function_exists('pp19710_seal'))$rec['t']=pp19710_seal($rec['t']); // v19.71 (1)
    if(@file_put_contents($tmp,json_encode($rec),LOCK_EX)===false){@unlink($tmp);return;}
    @chmod($tmp,0600);if(!@rename($tmp,$f))@unlink($tmp);
}
function pp1901_hidden(int $id): bool {
    return function_exists('pp1847_overrides')&&in_array($id,pp1847_overrides()['hidden'],true);
}
/** Called by api/live.php after a good read: keep the login this tablet uses (only when it changed). */
function pp1901_remember(int $id,string $token): void {
    if($id<1||strlen($token)<12||strlen($token)>512||pp1901_hidden($id))return;
    $r=pp1901_read($id);
    if(is_string($r['t']??null)&&hash_equals($r['t'],$token)&&empty($r['dead']))return;
    $r['t']=$token;$r['saved']=time();unset($r['dead']);
    pp1901_write($id,$r);
}
/** What Robinsoni OS shows: when the server itself last read this pizzeria, and whether its login has expired. */
function pp1901_state(int $id): array {
    $r=pp1901_read($id);
    return ['at'=>(int)($r['ok']??0),'dead'=>!empty($r['dead']),'has'=>is_string($r['t']??null)];
}
/** v19.32: «Lisandid: a, 2x b; Ilma: c» (the part after « — » of a product line) → ['+ a'=>q, '+ b'=>2q, '− c'=>q]. Same as live-push-v1894 extras(). */
function pp19320_extras(string $spec,int $q): array {
    $o=[];
    foreach(explode('; ',$spec) as $part){
        if(preg_match('/^Lisandid:\s*(.+)$/u',$part,$m)){
            foreach(explode(',',$m[1]) as $a){$a=trim($a);$n=1;if(preg_match('/^(\d{1,2})x\s+(.+)$/u',$a,$mm)){$n=max(1,(int)$mm[1]);$a=trim($mm[2]);}
                if($a!==''){$k='+ '.mb_substr(mb_strtoupper(mb_substr($a,0,1,'UTF-8'),'UTF-8').mb_substr($a,1,null,'UTF-8'),0,36,'UTF-8');$o[$k]=($o[$k]??0)+$n*$q;}}
        }elseif(preg_match('/^Ilma:\s*(.+)$/u',$part,$m)){
            $a=trim($m[1]);if($a!==''){$k='− '.mb_substr(mb_strtoupper(mb_substr($a,0,1,'UTF-8'),'UTF-8').mb_substr($a,1,null,'UTF-8'),0,36,'UTF-8');$o[$k]=($o[$k]??0)+$q;}
        }
    }
    return $o;
}
/** v20.30: «Margherita (large) — Põhi: thin; …» → «SÕ»; '' when size or dough is not plain (gluten-free, whole grain). Same codes as pp178Parse. */
function pp203000_size(string $raw): string {
    if(!preg_match('/\((large|small|family)\)\s*(?: — |$)/i',$raw,$m)||!preg_match('/(?: — |; )Põhi\s*:\s*(thin|thick)\s*(?:;|$)/iu',$raw,$d))return '';
    return ['large'=>['thin'=>'SÕ','thick'=>'SP'],'small'=>['thin'=>'VÕ','thick'=>'VP'],'family'=>['thin'=>'Pere Õ','thick'=>'Pere P']][strtolower($m[1])][strtolower($d[1])];
}
/** The same facts the tablet sends (assets/live-push-v1894.js facts()): sum in cents, k/d/h, pizzas, products. */
function pp1901_facts(array $o): array {
    $z=[];$x=[];$y=[];$p=0;
    foreach((array)($o['items']??[]) as $it){
        if(!is_array($it))continue;
        $raw=trim((string)($it[0]??''));$q=max(0,min(499,(int)round((float)($it[1]??0))));if(!$q)continue;
        $cut=strpos($raw,' — ');$main=$cut===false?$raw:substr($raw,0,$cut);
        $pizza=(bool)preg_match('/\((large|small|family|medium)\)\s*$/i',$main);
        $name=trim((string)preg_replace('/\s*\((large|small|family|medium)\)\s*$/i','',$main));
        if(preg_match('/^kana[\s-]*pesto$/i',$name))$name='Fit Lap Kanaga'; // same as PPOrderInfo.parse
        $name=mb_substr($name,0,60);
        if($pizza)$p+=$q;if($name!=='')$z[$name]=($z[$name]??0)+$q;
        $sz=pp203000_size($raw);if($sz!==''&&$name!==''){$k=$sz.'|'.$name;$y[$k]=($y[$k]??0)+$q;} // v20.30
        if($cut!==false)foreach(pp19320_extras(substr($raw,$cut+5),$q) as $k=>$n)$x[$k]=($x[$k]??0)+$n; // v19.32 Lisandid
    }
    $m=(float)($o['amount']??-1);
    $f=['s'=>!empty($o['dineIn'])?'h':(($o['serving']??'')==='delivery'?'d':'k'),'p'=>$p,'z'=>$z];
    if(is_finite($m)&&$m>=0)$f['m']=(int)round($m*100);
    if($x){arsort($x);$f['x']=array_slice($x,0,12,true);}
    if($y){arsort($y);$f['y']=array_slice($y,0,30,true);}
    return $f;
}
/** Tablet heartbeat says LIVE worked a moment ago -> the tablet is syncing itself. */
function pp1901_tablet_live(int $id,int $now): bool {
    $f=dirname(__DIR__).'/private_data/heartbeat-'.$id.'.json';
    if(!is_file($f)||@filesize($f)>200000)return false;
    $hb=json_decode((string)@file_get_contents($f),true);if(!is_array($hb))return false;
    foreach($hb as $d)if(is_array($d)&&($d['mode']??'')==='live'&&$now-(int)($d['live_at']??0)<=PP1901_TABLET_FRESH)return true;
    return false;
}
/**
 * Read the pizzerias that are due (all in parallel, ≤ 8 s). Safe to call on every Robinsoni OS page: a shared lock
 * lets only one request read at a time; the others return at once. Returns how many pizzerias were read.
 */
function pp1901_poll(array $ids,bool $wait=false): int {
    if(!function_exists('curl_multi_init'))return 0;
    $now=time();$due=[];$need=[];
    // v19.75: a pizzeria with a password saved in Robinsoni OS (auth/os-pass-v19750.php) logs in again by itself
    if(!function_exists('pp19750_has')&&is_file(__DIR__.'/os-pass-v19750.php'))require_once __DIR__.'/os-pass-v19750.php';
    $pass=function_exists('pp19750_has');
    foreach($ids as $id){$id=(int)$id;if($id<1)continue;
        $r=pp1901_read($id);
        if(!is_string($r['t']??null)||!empty($r['dead'])){if($pass&&!pp1901_hidden($id)&&pp19750_has($id))$need[]=$id;continue;}
        if(pp1901_hidden($id)){@unlink(pp1901_file($id));continue;}
        $last=max((int)($r['ok']??0),(int)($r['saved']??0));
        if($now-$last>PP1901_FORGET){@unlink(pp1901_file($id));continue;}
        if($now-(int)($r['try']??0)<PP1901_EVERY)continue;
        if(pp1901_tablet_live($id,$now))continue;
        $due[$id]=$r;
    }
    if(!$due&&!$need)return 0;
    $lock=@fopen(pp1901_dir().'/poll.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|($wait?0:LOCK_NB))){if($lock)fclose($lock);return 0;}
    if($need)foreach(pp19750_relogin($need) as $id){$r=pp1901_read($id);if(is_string($r['t']??null)&&empty($r['dead']))$due[$id]=$r;}
    if(!$due){flock($lock,LOCK_UN);fclose($lock);return 0;}
    $mh=curl_multi_init();$hs=[];
    foreach($due as $id=>$r){
        $r['try']=$now;pp1901_write($id,$r);$due[$id]=$r; // even if the read fails, wait a minute before the next one
        $h=curl_init(pp19900_site_url((int)$id).'/api/orders');
        curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,
            CURLOPT_HTTPHEADER=>['Accept: application/json','x-session-id: '.$r['t']],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_MAXREDIRS=>0,CURLOPT_USERAGENT=>'RobinsoniOSReadOnly/1.0']);
        curl_multi_add_handle($mh,$h);$hs[$id]=$h;
    }
    do{$st=curl_multi_exec($mh,$running);if($running)curl_multi_select($mh,1.0);}while($running&&$st===CURLM_OK);
    $done=0;
    foreach($hs as $id=>$h){
        $body=curl_multi_getcontent($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);
        curl_multi_remove_handle($mh,$h);curl_close($h);
        $r=$due[$id];
        if(!$err&&($code===401||$code===403)){$r['dead']=time();pp1901_write($id,$r);continue;} // login expired: wait for the tablet
        if($err||$code!==200||!is_string($body)||strlen($body)>4000000){$r['err']=time();pp1901_write($id,$r);continue;}
        try{pp1901_store($id,$body);$r['ok']=time();unset($r['err']);$done++;}
        catch(Throwable $e){$r['err']=time();error_log('[Peetri OS feed v19.1] '.get_class($e));}
        pp1901_write($id,$r);
    }
    curl_multi_close($mh);flock($lock,LOCK_UN);fclose($lock);
    return $done;
}
/** One answer of /api/orders -> the same files the tablet writes. */
function pp1901_store(int $id,string $body): void {
    $json=json_decode($body,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($json))throw new RuntimeException('upstream_invalid');
    if(isset($json['orders'])&&is_array($json['orders']))$json=$json['orders'];
    elseif(isset($json['data'])&&is_array($json['data']))$json=$json['data'];
    $list=array_is_list($json)?$json:array_values(array_filter($json,'is_array'));
    if(count($list)>3000)throw new RuntimeException('too_many_orders');
    $base=dirname(__DIR__);
    require_once $base.'/api/customer-name.php';
    require_once $base.'/api/live-normalize-v150.php';
    require_once __DIR__.'/analytics-store-v1901.php';
    pp19910_order_id($id); // v19.91: topping names from this pizzeria's own site
    $all=[];$safe=[];$seen=[];
    foreach($list as $o){if(!is_array($o))continue;
        $c=pp150_clean_order($o);
        // phone and address are never needed here (the name only gives the first name of a review, as on the tablet)
        unset($c['customerPhone'],$c['customerAddress'],$c['addressNote']);
        $all[]=$c;
        if($c['status']==='cancelled')continue;
        $k=(string)($c['id']??'');if(!preg_match('/^live-[a-f0-9]{24}$/D',$k)||isset($seen[$k]))continue;
        $seen[$k]=true;$safe[]=$c;
    }
    $sync=[];
    foreach(array_slice($safe,0,200) as $o){
        $sync[]=['id'=>$o['id'],'number'=>substr((string)preg_replace('/[^A-Za-z0-9-]/','',(string)$o['number']),0,20),
            'created'=>is_int($o['created']??null)?$o['created']:null,'deadline'=>is_int($o['deadline']??null)?$o['deadline']:null]+pp1901_facts($o);
    }
    pp1901_analytics_apply($id,$sync);
    try{require_once __DIR__.'/koopia-v215900.php';pp215900_auto(dirname(__DIR__).'/private_data',$id);}catch(Throwable $e){} // v21.0.59
    try{require_once __DIR__.'/owner-v1861.php';pp1861_ratings_capture($id,$safe);}catch(Throwable $e){}
    try{require_once __DIR__.'/owner-v1881.php';pp1881_capture($id,$all);}catch(Throwable $e){}
}
