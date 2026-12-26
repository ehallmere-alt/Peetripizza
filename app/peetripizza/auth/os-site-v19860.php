<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v19.86 — «OS saadab ise»: Robinsoni OS sends to peetripizza.ee by itself, without the kitchen tablet
 * (owner 23.12 «Надо еще добавить управление сайтом», «Да все», then «Берем все» for the six).
 *
 * Until now every write from Robinsoni OS (KINNI 30 min / 1 h / täna, Ava, Ooteaeg, Lahtiolekuaeg) was only a command in
 * private_data/os-remote-<id>.json that the pizzeria's kitchen tablet carried out: tablet off = the button hung.
 * Now, ONLY for a pizzeria whose new switch 'ossend' («OS saadab ise», OFF by default) is ON, the server carries out the
 * very same command itself with the pizzeria's own site login:
 *  - the login the tablet left (auth/os-feed-v1901.php) or, when that expired, a new one with the password saved in
 *    «OS loeb ise» (auth/os-pass-v19750.php: encrypted, ≤ 1 login / 15 min, a wrong password is never tried again);
 *  - KINNI / Ava / Lahtiolekuaeg: the same tick as the tablet (auth/schedule-tick-v19860.php, same state file and lock,
 *    so the two never act twice), still only while 'pause' is ON;
 *  - Ooteaeg: pp1970_apply_wait(), still only while 'wait' is ON;
 *  - Otsas from Robinsoni OS (new): PUT /api/missing-toppings | /api/missing-simple-products with the whole list, read back,
 *    only while 'otsas' is ON; back to «saadaval» only for what WE switched off (same file as the kitchen,
 *    private_data/site-otsas-<id>.json), never what the pizzeria never sells.
 * The requests are the ones the official Peetri kitchen panel uses and that we already send from the tablet; nothing new
 * is tried on the site. Every attempt goes to the site journal private_data/official-dryrun-<id>.jsonl (no tokens).
 * When it runs: at once after the owner's button, on every Robinsoni OS page (≤ 1×/min, ≤ 4 pizzerias), on any kitchen
 * tablet's minute tick, and from tools/os-feed.php if a cron runs it.
 *
 * «Kas klient näeb?» (5): every command remembers when it was pressed ('chk' in os-remote-<id>.json); once it is done
 * (by the tablet or by the OS), the public peetripizza.ee/api/pizzeria-list — what a customer sees — is read again and the
 * command gets ✓ (seen) or ✗ (refused, or still not seen 5 min after it was done). No customer data anywhere.
 */
require_once __DIR__.'/official-v1843.php';
require_once __DIR__.'/os-remote-v1970.php';

const PP19860_BG_EVERY=60;     // seconds between two background runs (all pizzerias together)
const PP19860_BG_MAX=4;        // pizzerias per background run
const PP19860_TICK_EVERY=55;   // seconds between two schedule ticks of one pizzeria by the server
const PP19860_CHECK_FAIL=300;  // done, but the public list still does not show it after this many seconds → ✗
const PP19860_CHECK_KEEP=1800; // a ✓ / ✗ is shown this long after the press
const PP19930_RETRY=1800;      // v19.93: an Ooteaeg / Otsas that could not be sent for lack of a login is tried again this long
const PP19860_OTSAS_MAX=40;    // queued Otsas commands per pizzeria

function pp19860_dir(): string {return dirname(__DIR__).'/private_data';}
function pp19860_on(int $id): bool {return $id>0&&!empty(pp1843_switches($id)['ossend']);}

/** The pizzeria's site login for a write, or null. $login: may log in with the saved «OS loeb ise» password. */
function pp19860_token(int $id,bool $login=true): ?string {
    if(!function_exists('pp1901_read'))require_once __DIR__.'/os-feed-v1901.php';
    $r=pp1901_read($id);
    if(is_string($r['t']??null)&&strlen($r['t'])>=12&&empty($r['dead']))return $r['t'];
    if(!$login)return null;
    if(!function_exists('pp19750_has'))require_once __DIR__.'/os-pass-v19750.php';
    if(!pp19750_has($id)||!pp19750_relogin([$id]))return null;
    $r=pp1901_read($id);
    return is_string($r['t']??null)&&strlen($r['t'])>=12&&empty($r['dead'])?$r['t']:null;
}
/** The site said 401: the kept login is dead (next time: a new login with the saved password). */
function pp19860_dead(int $id): void {
    if(!function_exists('pp1901_read'))require_once __DIR__.'/os-feed-v1901.php';
    $r=pp1901_read($id);if(!$r)return;$r['dead']=time();pp1901_write($id,$r);
}

/** One call to peetripizza.ee/api/<path> with the pizzeria's login. [http, json|null, curlErr] */
function pp19860_call(int $id,string $method,string $path,string $token,?array $body=null): array {
    if(!function_exists('curl_init'))return [0,null,-1];
    if($token==='')return [401,null,0];
    $h=curl_init(pp19900_site_url($id).'/api/'.$path);
    $hd=['Accept: application/json','X-Session-Id: '.$token];
    $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,
          CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'RobinsoniOS/19.86'];
    if($method!=='GET'){$opt[CURLOPT_CUSTOMREQUEST]=$method;$hd[]='Content-Type: application/json';$opt[CURLOPT_POSTFIELDS]=json_encode($body??new stdClass());}
    $opt[CURLOPT_HTTPHEADER]=$hd;curl_setopt_array($h,$opt);
    $raw=curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    $j=(!$err&&is_string($raw)&&$raw!==''&&strlen($raw)<3000000)?json_decode($raw,true):null;
    return [$code,is_array($j)?$j:null,$err];
}
function pp19860_ints(mixed $v): array {return is_array($v)?array_values(array_unique(array_filter(array_map('intval',$v),static fn($x)=>$x>0&&$x<100000000))):[];}

/** Same line as the other site writers (Halduskeskus → Peetri Pizza koduleht reads it). */
function pp19860_journal(int $id,string $action,string $request,string $result,?int $http=null): void {
    $file=pp19860_dir().'/official-dryrun-'.$id.'.jsonl';
    $line=json_encode(['at'=>date('c'),'action'=>$action,'number'=>'','wait'=>null,'request'=>$request.' (Robinsoni OS)','site_status'=>null,'serving'=>null,
        'http'=>$http,'result'=>$result,'proposed'=>null],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if(!is_string($line))return;$h=@fopen($file,'c+');if(!$h)return;
    if(flock($h,LOCK_EX)){$old=stream_get_contents($h);$lines=is_string($old)&&$old!==''?explode("\n",trim($old)):[];$lines[]=$line;$lines=array_slice($lines,-300);
        rewind($h);ftruncate($h,0);fwrite($h,implode("\n",$lines)."\n");fflush($h);flock($h,LOCK_UN);}
    fclose($h);@chmod($file,0600);
}
function pp19860_forget(int $id): void {
    foreach(['site-control-'.$id.'.json','site-status-'.$id.'.json','owner-site-v1847.json'] as $n)@unlink(pp19860_dir().'/'.$n);
}

/* ---------------- Otsas from Robinsoni OS ---------------- */

/** Owner: queue «otsas» ($missing=true) or «tagasi» for one topping / product at one pizzeria. */
function pp19860_otsas_queue(int $id,string $type,int $pid,bool $missing): bool {
    if(pp19900_site_brand($id)==='pappa')return false; // v19.91: the product list in OS has peetripizza.ee numbers
    if($id<1||!in_array($type,['topping','product'],true)||$pid<1||$pid>99999999)return false;$now=time();
    return pp1970_update($id,static function(array $j)use($type,$pid,$missing,$now){
        $q=array_values(array_filter((array)($j['otsas']??[]),static fn($x)=>is_array($x)&&!(($x['t']??'')===$type&&(int)($x['p']??0)===$pid)));
        $q[]=['t'=>$type,'p'=>$pid,'m'=>$missing,'at'=>$now];$j['otsas']=array_slice($q,-PP19860_OTSAS_MAX);
        unset($j['chk']['otsas:'.$type.':'.$pid]);$j['chk']['otsas:'.$type.':'.$pid]=['at'=>$now,'m'=>$missing];
        return $j;});
}
/** One Otsas change on the site. 'sent' | 'unchanged' | 'off' | 'not_ours' | 'no_login' | 'site_unavailable' | 'rejected' | 'site_not_applied' */
function pp19860_otsas(int $id,string $token,string $type,int $pid,bool $missing): string {
    $path=$type==='topping'?'missing-toppings':'missing-simple-products';$field=$type==='topping'?'missingToppingIds':'missingSimpleProductIds';
    $req='PUT /api/'.$path.' '.($missing?'+':'−').$pid;
    if(!pp1843_switches($id)['otsas']){pp19860_journal($id,'otsas',$req,'would_send');return 'off';}
    [$c,$p]=pp19860_call($id,'GET','pizzeria',$token);
    if($c===401){pp19860_dead($id);pp19860_journal($id,'otsas',$req,'kitchen_session_required',401);return 'no_login';}
    if($c!==200||!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id)){pp19860_journal($id,'otsas',$req,'official_action_unavailable',$c?:null);return 'site_unavailable';}
    $list=pp19860_ints($p[$field]??null);
    $oursF=pp19860_dir().'/site-otsas-'.$id.'.json';$ours=is_file($oursF)?json_decode((string)@file_get_contents($oursF),true):null;$ours=is_array($ours)?$ours:[];
    $key=$type==='topping'?'toppings':'products';$mine=pp19860_ints($ours[$key]??null);
    if(!$missing&&in_array($pid,$list,true)&&!in_array($pid,$mine,true))return 'not_ours'; // never switch on what the pizzeria never sells
    $next=$missing?array_values(array_unique([...$list,$pid])):array_values(array_filter($list,static fn($x)=>$x!==$pid));
    $res='unchanged';
    if($next!==$list){
        [$c2,,$e2]=pp19860_call($id,'PUT',$path,$token,[$field=>$next]);
        $ok=!$e2&&$c2>=200&&$c2<300;
        pp19860_journal($id,'otsas',$req,$ok?'sent':($c2===401?'kitchen_session_required':($e2?'official_action_unavailable':'rejected')),$c2?:null);
        if($c2===401)pp19860_dead($id);
        if(!$ok)return $c2===401?'no_login':'rejected';
        [$c3,$p3]=pp19860_call($id,'GET','pizzeria',$token); // a 2xx alone does not prove the site kept it (v19.36)
        if($c3!==200||!is_array($p3)||in_array($pid,pp19860_ints($p3[$field]??null),true)!==$missing){pp19860_journal($id,'otsas',$req,'not_applied',$c2?:null);return 'site_not_applied';}
        $res='sent';
    }
    $mine=$missing?array_values(array_unique([...$mine,$pid])):array_values(array_filter($mine,static fn($x)=>$x!==$pid));
    $ours[$key]=$mine;$ours['changed_at']=date(DATE_ATOM);
    $tmp=$oursF.'.'.bin2hex(random_bytes(4)).'.tmp';if(@file_put_contents($tmp,json_encode($ours,JSON_UNESCAPED_UNICODE))!==false){@chmod($tmp,0600);if(!@rename($tmp,$oursF))@unlink($tmp);}
    pp19860_forget($id);
    return $res;
}

/* ---------------- the runner ---------------- */

/** v19.93: the kitchen itself (or its AUTO) set another Ooteaeg after the owner's press → a late retry must not overwrite it. */
function pp19930_kitchen_wait_newer(int $id,int $at): bool {
    $f=pp19860_dir().'/wait-'.$id.'.json';$w=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    return is_array($w)&&($w['by']??'')!=='os'&&(int)strtotime((string)($w['updated_at']??''))>$at;
}

/** Something waits for this pizzeria in os-remote-<id>.json (KINNI / Ava not done yet, Ooteaeg, Otsas). */
function pp19860_pending(array $rm,int $now): bool {
    $w=pp1970_want($rm,$now);$dn=(array)($rm['done']??[]);
    if($w==='open')return true;
    if($w==='closed'&&(int)($dn['close']??0)<(int)($rm['close']['at']??0))return true;
    if(is_array($rm['wait']??null)&&$now-(int)($rm['wait']['at']??0)<=1800)return true;
    return !empty($rm['otsas']);
}

/**
 * Carry out what waits for one pizzeria, with the server's own site login. Only with 'ossend' ON. Never throws.
 * Returns 'off' | 'busy' | 'no_login' | 'done'.
 */
function pp19860_run(int $id,bool $tick=true): string {
    try{
        if(!pp19860_on($id))return 'off';
        $lk=@fopen(pp19860_dir().'/os-site-'.$id.'.lock','c');if(!$lk)return 'busy';
        if(!flock($lk,LOCK_EX|LOCK_NB)){fclose($lk);return 'busy';}
        $now=time();$rm=pp1970_get($id);
        $token=pp19860_token($id);
        if($token===null){
            pp1970_update($id,static function(array $j)use($now){$j['os']=['res'=>'no_login','at'=>$now];return $j;});
            flock($lk,LOCK_UN);fclose($lk);return 'no_login';
        }
        // v19.93: the site said 401 (the kept login had expired without us knowing): log in again with the saved password, once per step.
        // No new login now → what is not sent goes back to the queue and the next runs try it again (≤ PP19930_RETRY).
        $again=static function()use($id,&$token):bool{
            if(!function_exists('pp1901_read'))require_once __DIR__.'/os-feed-v1901.php';
            if((pp1901_read($id)['t']??null)===$token)pp19860_dead($id); // a tablet may have left a newer login meanwhile: keep that one
            $t=pp19860_token($id);if($t===null||$t===$token)return false;$token=$t;return true;};
        $lost=false;
        // 1. KINNI / Ava / Lahtiolekuaeg: the tablet's own tick (same state file, same lock)
        $pend=pp19860_pending($rm,$now);$tres=null;
        if($tick||$pend){
            if(!function_exists('pp1898_tick'))require_once __DIR__.'/schedule-tick-v19860.php';
            $no=static fn(array $b):bool=>($b['error']??'')==='kitchen_session_required'||(int)($b['http']??0)===401;
            [,$b]=pp1898_tick($id,$token);
            if($no($b)){if($again())[,$b]=pp1898_tick($id,$token);else $lost=true;} // the command itself stays in the file
            $tres=(string)($b['error']??($b['action']??'ok'));
        }
        // 2. Ooteaeg
        $wait=null;
        if(!$lost)pp1970_update($id,static function(array $j)use($now,&$wait){
            if(!is_array($j['wait']??null))return null;
            if($now-(int)($j['wait']['at']??0)<=PP19930_RETRY)$wait=$j['wait'];unset($j['wait']);return $j;});
        if($wait!==null&&pp19930_kitchen_wait_newer($id,(int)$wait['at'])){
            pp1970_update($id,static function(array $j)use($now){$j['done']['wait']=$now;$j['res']['wait']='kitchen_newer';return $j;});$wait=null;}
        if($wait!==null){
            $r=pp1970_apply_wait($id,(int)($wait['m']??0),$token);
            if($r==='no_session'&&$again())$r=pp1970_apply_wait($id,(int)($wait['m']??0),$token);
            if($r==='no_session'){$lost=true;
                pp1970_update($id,static function(array $j)use($wait){if(!is_array($j['wait']??null)){$j['wait']=$wait;unset($j['done']['wait'],$j['res']['wait']);}return $j;});}
        }
        // 3. Otsas
        $q=[];
        if(!$lost)pp1970_update($id,static function(array $j)use(&$q){if(empty($j['otsas']))return null;$q=array_values((array)$j['otsas']);unset($j['otsas']);return $j;});
        $ores=[];$rest=[];
        foreach($q as $i=>$x){if(!is_array($x))continue;$t=(string)($x['t']??'');$p=(int)($x['p']??0);if(!in_array($t,['topping','product'],true)||$p<1)continue;
            if($now-(int)($x['at']??0)>PP19930_RETRY)$r='expired'; // never an old Otsas hours later
            else{$r=pp19860_otsas($id,$token,$t,$p,!empty($x['m']));if($r==='no_login'&&$again())$r=pp19860_otsas($id,$token,$t,$p,!empty($x['m']));}
            if($r==='no_login'){$lost=true;$rest=array_slice($q,$i);break;}
            $ores[$t.':'.$p]=['r'=>$r,'at'=>time(),'m'=>!empty($x['m'])];}
        pp1970_update($id,static function(array $j)use($now,$ores,$tres,$rest,$lost){
            if($rest){ // back to the queue, before anything the owner pressed meanwhile; his newer choice for the same item wins
                $new=array_values(array_filter((array)($j['otsas']??[]),'is_array'));$k=static fn(array $x):string=>($x['t']??'').':'.(int)($x['p']??0);$have=array_map($k,$new);
                $j['otsas']=array_slice([...array_filter($rest,static fn($x)=>is_array($x)&&!in_array($k($x),$have,true)),...$new],-PP19860_OTSAS_MAX);}
            foreach($ores as $k=>$v)$j['otsas_res'][$k]=$v;
            if(is_array($j['otsas_res']??null)&&count($j['otsas_res'])>60)$j['otsas_res']=array_slice($j['otsas_res'],-60,null,true);
            $j['os']=['res'=>$lost?'no_login':'ok','at'=>$now,'tick'=>$tres];return $j;});
        flock($lk,LOCK_UN);fclose($lk);
        return $lost?'no_login':'done';
    }catch(Throwable $e){error_log('[Robinsoni OS v19.86] '.get_class($e));return 'busy';}
}

/** Kitchen tablet of this pizzeria said anything in the last 3 min (then the tablet does the schedule itself). */
function pp19860_tablet_on(int $id,int $now): bool {
    $f=pp19860_dir().'/heartbeat-'.$id.'.json';if(!is_file($f)||@filesize($f)>200000)return false;
    $hb=json_decode((string)@file_get_contents($f),true);if(!is_array($hb))return false;
    foreach($hb as $d)if(is_array($d)&&$now-(int)($d['seen']??0)<=180)return true;
    return false;
}

/**
 * Background: at most once a minute for everybody, ≤ 4 pizzerias with 'ossend' ON — first those with a command waiting,
 * then those without a tablet whose schedule must keep ticking. Safe to call from any request. Returns how many ran.
 */
function pp19860_background(array $ids): int {
    try{
        $on=[];foreach($ids as $id){$id=(int)$id;if(pp19860_on($id))$on[]=$id;}
        if(!$on)return 0;
        $f=pp19860_dir().'/os-site-v19860.json';$h=@fopen($f,'c+');if(!$h)return 0;
        if(!flock($h,LOCK_EX|LOCK_NB)){fclose($h);return 0;}
        $st=json_decode((string)stream_get_contents($h),true);$st=is_array($st)?$st:[];$now=time();
        if($now-(int)($st['bg']??0)<PP19860_BG_EVERY){flock($h,LOCK_UN);fclose($h);return 0;}
        $st['bg']=$now;rewind($h);ftruncate($h,0);fwrite($h,(string)json_encode($st));fflush($h);flock($h,LOCK_UN);fclose($h);
        $first=[];$then=[];
        foreach($on as $id){$rm=pp1970_get($id);
            if(pp19860_pending($rm,$now))$first[]=$id;
            elseif(!pp19860_tablet_on($id,$now)&&$now-(int)($rm['os']['at']??0)>=PP19860_TICK_EVERY)$then[]=$id;}
        $n=0;foreach(array_slice([...$first,...$then],0,PP19860_BG_MAX) as $id){if(pp19860_run($id)!=='off')$n++;}
        return $n;
    }catch(Throwable $e){return 0;}
}

/** Owner pressed a button: run the given pizzerias now (≤ $max, the rest wait for the background). */
function pp19860_now(array $ids,int $max=6): void {
    $n=0;foreach($ids as $id){$id=(int)$id;if(!pp19860_on($id))continue;if($n++>=$max)break;pp19860_run($id,false);}
}

/* ---------------- «Kas klient näeb?» ---------------- */

/** Owner pressed KINNI / Ava / Ooteaeg: remember it for the ✓ / ✗. */
function pp19860_check_add(int $id,string $kind,?int $m=null): void {
    if(!in_array($kind,['close','open','wait'],true))return;$now=time();
    pp1970_update($id,static function(array $j)use($kind,$m,$now){
        $c=['at'=>$now];if($m!==null)$c['m']=$m;
        if($kind==='close')unset($j['chk']['open']);if($kind==='open')unset($j['chk']['close']);
        unset($j['chk'][$kind]);$j['chk'][$kind]=$c;return $j;}); // newest last (the row shows the last three)
}

/**
 * The ✓ / ✗ of every remembered command of one pizzeria, against its public row ($row from pp1847_site_rows()).
 * [key => ['s'=>'wait'|'ok'|'bad','why'=>text,'at'=>pressed]]. Settles results into the file (a ✓ stays a ✓).
 */
function pp19860_checks(int $id,array $rm,?array $row,int $rowAt,int $now): array {
    $out=[];$save=[];
    foreach((array)($rm['chk']??[]) as $k=>$c){
        if(!is_array($c))continue;$at=(int)($c['at']??0);if($now-$at>PP19860_CHECK_KEEP){$save[$k]=null;continue;}
        if(isset($c['s'])&&in_array($c['s'],['ok','bad'],true)){$out[$k]=['s'=>$c['s'],'why'=>(string)($c['why']??''),'at'=>$at];continue;}
        $dn=(array)($rm['done']??[]);$res=(array)($rm['res']??[]);$s='wait';$why='';$soft=false; // $soft: shown, not kept (a tablet may still do it)
        if($k==='close'||$k==='open'){
            $doneAt=(int)($dn[$k]??0);$err=(string)($res[$k]??'');
            if($doneAt<$at&&$err!==''&&$err!=='sent'&&(int)($rm['res_at']??0)>=$at){$s='bad';$why=pp19860_why($err);}
            elseif($doneAt<$at&&(string)($rm['os']['res']??'')==='no_login'&&(int)($rm['os']['at']??0)>=$at){$s='bad';$why='Kodulehe sisselogimine puudub';$soft=true;}
            elseif($doneAt>=$at||($k==='close'&&$row&&!empty($row['closed'])&&$rowAt>=$at)){
                $want=$k==='close';
                if($row&&$rowAt>=max($doneAt,$at)&&!empty($row['closed'])===$want){$s='ok';}
                elseif($doneAt&&$now-$doneAt>=PP19860_CHECK_FAIL){$s='bad';$why='Kodulehel ei paista';}
            }
        }elseif($k==='wait'){
            $doneAt=(int)($dn['wait']??0);$r=(string)($res['wait']??'');$m=(int)($c['m']??0);
            if($doneAt>=$at){
                if($r!=='sent'){$s='bad';$why=$r==='off'?'Ainult köögis („Ooteaeg kodulehele” väljas)':pp19860_why($r);}
                elseif($row&&$rowAt>=$doneAt&&(int)($row['wait']??-1)===$m)$s='ok';
                elseif($now-$doneAt>=PP19860_CHECK_FAIL){$s='bad';$why='Kodulehel ei paista';}
            }
        }elseif(str_starts_with($k,'otsas:')){
            [, $t,$p]=array_pad(explode(':',$k),3,'');$p=(int)$p;$m=!empty($c['m']);
            $or=(array)($rm['otsas_res'][$t.':'.$p]??[]);$doneAt=(int)($or['at']??0);
            if($doneAt>=$at){$r=(string)($or['r']??'');
                if(!in_array($r,['sent','unchanged'],true)){$s='bad';$why=pp19860_why($r);}
                elseif($row&&$rowAt>=$doneAt&&in_array($p,(array)($row[$t==='topping'?'toppings':'products']??[]),true)===$m)$s='ok';
                elseif($now-$doneAt>=PP19860_CHECK_FAIL){$s='bad';$why='Kodulehel ei paista';}
            }
        }else continue;
        // v19.93: Ooteaeg / Otsas still in the queue because there is no login: say so, but keep trying (not a final ✗)
        if($s==='wait'&&$k!=='close'&&$k!=='open'&&(string)($rm['os']['res']??'')==='no_login'&&(int)($rm['os']['at']??0)>=$at){$s='bad';$why='Kodulehe sisselogimine puudub, proovin uuesti';$soft=true;}
        $out[$k]=['s'=>$s,'why'=>$why,'at'=>$at];
        if($s!=='wait'&&!$soft)$save[$k]=['at'=>$at,'s'=>$s,'why'=>$why]+(isset($c['m'])?['m'=>$c['m']]:[]);
    }
    if($save)pp1970_update($id,static function(array $j)use($save){foreach($save as $k=>$v){if($v===null)unset($j['chk'][$k]);elseif(isset($j['chk'][$k]))$j['chk'][$k]=$v;}return $j;});
    return $out;
}
function pp19860_why(string $r): string {
    return match($r){
        'kitchen_session_required','no_session','no_login'=>'Kodulehe sisselogimine puudub',
        'site_unavailable','unknown'=>'Koduleht ei vastanud',
        'rejected','site_refused'=>'Koduleht ei võtnud vastu',
        'site_not_applied'=>'Koduleht ei jätnud meelde',
        'not_ours'=>'Seda ei pannud otsa meie',
        'expired'=>'Aegus, saada uuesti',
        'kitchen_newer'=>'Köök muutis ooteaega ise',
        'off'=>'Lüliti väljas',
        'not_on_site'=>'Kodulehel sellist aega pole',
        default=>'Ei õnnestunud',
    };
}
/** The public list is read again (≤ 1× / 20 s) while some command is done and its ✓ / ✗ is not known yet. */
function pp19860_refresh_public(array $ids,int $now): void {
    $need=false;
    foreach($ids as $id){$rm=pp1970_get((int)$id);foreach((array)($rm['chk']??[]) as $c)if(is_array($c)&&!isset($c['s'])&&$now-(int)($c['at']??0)<=PP19860_CHECK_KEEP){$need=true;break 2;}}
    if(!$need)return;
    $f=pp19860_dir().'/owner-site-v1847.json';$o=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    if(is_array($o)&&$now-(int)($o['at']??0)>=20)@unlink($f);
}

/** Every pizzeria whose «OS saadab ise» is ON (from the switch files). */
function pp19860_all_on(): array {
    $o=[];foreach(glob(pp19860_dir().'/official-switch-v1843-*.json')?:[] as $f)if(preg_match('~-(\d+)\.json$~',$f,$m)&&pp19860_on((int)$m[1]))$o[]=(int)$m[1];
    if(function_exists('pp1847_overrides'))$o=array_values(array_diff($o,pp1847_overrides()['hidden']));
    return $o;
}
