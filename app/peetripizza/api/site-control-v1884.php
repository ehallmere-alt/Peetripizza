<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/kirjuta-v214200.php'; // v21.0.46
/*
 * Peetri Pizza v18.84 — owner 13.12 picked from the peetripizza.ee review:
 *   «Pitseeria kodulehel» — one toggle: the kitchen opens / closes the pizzeria on the site (owner 14.12: «Paus kodulehel
 *                       уберем, сделаем там тумблер включение и отключение пиццерии» — no timers, no courier pause).
 *   «Otsas kodulehele» — a topping, dip or drink marked «Otsas» in Tooted cannot be ordered on the site.
 *
 * Requests read on 13.12.2026 from the official kitchen panel's own script (www.peetripizza.ee/app, kitchen.*.js):
 *   setTemporarilyClosed → PUT /api/pizzeria {"is_temporarily_closed":true|false}
 *   setDeliveryAvailable → PUT /api/pizzeria {"delivery_available":true|false}
 *   saveMissingToppings  → PUT /api/missing-toppings        {"missingToppingIds":[…all ids…]}
 *   saveMissingProducts  → PUT /api/missing-simple-products {"missingSimpleProductIds":[…all ids…]}
 * (header X-Session-Id = the pizzeria's panel session we already hold). The missing lists are replaced as a whole,
 * so we always read the current list from GET /api/pizzeria first and change only the one id.
 *
 * Each part works only when its per-pizzeria switch is ON (auth/official-v1843.php: 'pause' = the toggle, 'otsas'; Omaniku keskus).
 * OFF by default. Every attempt writes one line to the site journal private_data/official-dryrun-<id>.jsonl
 * (no tokens, no customer data).
 *
 * GET                                  → state for the kitchen
 * POST {action:'closed', closed:bool}  → 403 owner_only since v19.24 (open / close only from Robinsoni OS)
 * POST {action:'otsas', type:'topping'|'product', id:int, missing:bool}
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1884_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}

$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1884_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$token=$_SESSION['pp_upstream_session']??null;$token=is_string($token)&&strlen($token)>=12?$token:'';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$in=null;
if($method==='POST'){
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1884_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>512)pp1884_reply(413,['ok'=>false,'error'=>'too_large']);
    $in=json_decode((string)file_get_contents('php://input'),true);
    if(!is_array($in))pp1884_reply(422,['ok'=>false,'error'=>'invalid_body']);
}elseif($method!=='GET')pp1884_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
session_write_close();

$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1884_reply(503,['ok'=>false,'error'=>'storage_unavailable']);

/** One call to peetripizza.ee with the panel session. [http, json|null, curlErr]
 *  v21.0.51: the site's session had run out → this tablet logs in again by itself (as LIVE does) and asks once more. Before, the kitchen
 *  was told to log out and in, although LIVE got a new session a few seconds later. */
function pp1884_call(string $method,string $path,string $token,?array $body=null): array {
    static $new=[];$use=$new[$token]??$token;
    $r=pp1884_call1($method,$path,$use,$body);
    if($r[0]!==401||$token===''||isset($new[$token])||!function_exists('pp1846_refresh_upstream'))return $r;
    $f=pp1846_refresh_upstream($use);if(!is_string($f)||$f===''||$f===$use)return $r;
    $new[$token]=$f;return pp1884_call1($method,$path,$f,$body);
}
function pp1884_call1(string $method,string $path,string $token,?array $body=null): array {
    if(!function_exists('curl_init'))return [0,null,-1];
    if($token==='')return [401,null,0];
    $h=curl_init(pp19900_site_url(pp19910_session_id()).'/api/'.$path);
    $hd=['Accept: application/json','X-Session-Id: '.$token];
    $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,
          CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchen/18.84'];
    if($method!=='GET'){
        $opt[CURLOPT_CUSTOMREQUEST]=$method;
        $hd[]='Content-Type: application/json';
        $opt[CURLOPT_POSTFIELDS]=json_encode($body??new stdClass());
    }
    $opt[CURLOPT_HTTPHEADER]=$hd;
    curl_setopt_array($h,$opt);
    $raw=curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    $j=(!$err&&is_string($raw)&&$raw!==''&&strlen($raw)<3000000)?json_decode($raw,true):null;
    return [$code,is_array($j)?$j:null,$err];
}
function pp1884_ints(mixed $v): array {return is_array($v)?array_values(array_unique(array_filter(array_map('intval',$v),static fn($x)=>$x>0))):[];}

/** This pizzeria on the site right now: closed, courier, missing lists. Cached 20 s; $fresh skips the cache. */
function pp1884_site(int $id,string $token,bool $fresh=false): ?array {
    $f=dirname(__DIR__).'/private_data/site-control-'.$id.'.json';
    if(!$fresh&&is_file($f)){$c=json_decode((string)@file_get_contents($f),true);if(is_array($c)&&time()-(int)($c['_at']??0)<20)return $c;}
    [$code,$p]=pp1884_call('GET','pizzeria',$token);
    if($code!==200||!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id))return null;
    $s=['closed'=>!empty($p['is_temporarily_closed']),'delivery'=>!empty($p['delivery_available']),
        'toppings'=>pp1884_ints($p['missingToppingIds']??null),'products'=>pp1884_ints($p['missingSimpleProductIds']??null),'_at'=>time()];
    $tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(@file_put_contents($tmp,json_encode($s))!==false){@rename($tmp,$f);@chmod($f,0600);}
    return $s;
}
function pp1884_forget(int $id): void {
    $d=dirname(__DIR__).'/private_data';
    foreach(['site-control-'.$id.'.json','site-status-'.$id.'.json'] as $n)if(is_file($d.'/'.$n))@unlink($d.'/'.$n);
}
function pp1884_journal(int $id,string $action,string $request,string $result,?int $http=null,?int $minutes=null): void {
    $file=dirname(__DIR__).'/private_data/official-dryrun-'.$id.'.jsonl';
    $line=json_encode(['at'=>date('c'),'action'=>$action,'number'=>'','wait'=>$minutes,'request'=>$request,'site_status'=>null,'serving'=>null,
        'http'=>$http,'result'=>$result,'proposed'=>null],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if(!is_string($line))return;
    $h=@fopen($file,'c+');if(!$h)return;
    if(flock($h,LOCK_EX)){
        $old=stream_get_contents($h);$lines=is_string($old)&&$old!==''?explode("\n",trim($old)):[];
        $lines[]=$line;$lines=array_slice($lines,-300);
        pp214200_put($h,implode("\n",$lines)."\n");flock($h,LOCK_UN);
    }
    fclose($h);@chmod($file,0600);
}
function pp1884_json_file(string $f): ?array {if(!is_file($f))return null;$j=json_decode((string)@file_get_contents($f),true);return is_array($j)?$j:null;}
function pp1884_save_file(string $f,array $data): bool {
    $tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(@file_put_contents($tmp,json_encode($data,JSON_UNESCAPED_UNICODE))===false)return false;
    if(!@rename($tmp,$f)){@unlink($tmp);return false;}
    @chmod($f,0600);return true;
}
$oursFile=$dir.'/site-otsas-'.$id.'.json';
/** v21.0.51: the site takes the whole list at once. Two tablets that changed it in the same second each sent the list they had read, and
 *  the change of the first was gone. Now one at a time; the lock is let go when the answer is out. */
function pp1884_one(int $id): void {
    static $h=null;$h=@fopen(dirname(__DIR__).'/private_data/site-otsas-'.$id.'.lock','c');
    if(!$h||!flock($h,LOCK_EX))pp1884_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
}

$sw=pp1843_switches($id);

/* ---------- GET: state for the kitchen ---------- */
if($method==='GET'){
    $site=($sw['pause']||$sw['otsas'])?pp1884_site($id,$token):null;
    $ours=pp1884_json_file($oursFile)??[];
    pp1884_reply(200,['ok'=>true,'pause_on'=>$sw['pause'],'otsas_on'=>$sw['otsas'],
        'site'=>$site?['closed'=>$site['closed'],'delivery'=>$site['delivery']]:null,
        'ours'=>['toppings'=>pp1884_ints($ours['toppings']??null),'products'=>pp1884_ints($ours['products']??null)],
        'now'=>time()]);
}

$action=(string)($in['action']??'');

/* ---------- open / close on the site (toggle) ---------- */
if($action==='closed'){
    $closed=$in['closed']??null;
    if(!is_bool($closed))pp1884_reply(422,['ok'=>false,'error'=>'invalid_closed']);
    $body=['is_temporarily_closed'=>$closed];
    $req='PUT /api/pizzeria '.json_encode($body);
    $act=$closed?'close':'open';
    // v19.24 owner 17.12 «Запрет на выключение состояния точки»: the kitchen may no longer open / close the pizzeria on the site.
    // Robinsoni OS (KINNI 30 min / 1 h / täna, Ava) and the Lahtiolekuaeg schedule go through api/schedule-v1898.php, not here.
    pp1884_reply(403,['ok'=>false,'error'=>'owner_only']);
    if(!$sw['pause']){pp1884_journal($id,$act,$req,'would_send');pp1884_reply(409,['ok'=>false,'error'=>'switch_off']);}
    $site=pp1884_site($id,$token,true);
    if(!$site){pp1884_journal($id,$act,$req,$token===''?'kitchen_session_required':'official_action_unavailable');pp1884_reply(502,['ok'=>false,'error'=>$token===''?'kitchen_session_required':'site_unavailable']);}
    if($site['closed']===$closed)pp1884_reply(200,['ok'=>true,'closed'=>$closed,'unchanged'=>true]);
    [$code,$j,$err]=pp1884_call('PUT','pizzeria',$token,$body);
    $ok=!$err&&$code>=200&&$code<300;
    pp1884_journal($id,$act,$req,$ok?'sent':($code===401?'kitchen_session_required':($err?'official_action_unavailable':'rejected')),$code?:null);
    if(!$ok)pp1884_reply(502,['ok'=>false,'error'=>$code===401?'kitchen_session_required':'site_refused','http'=>$code,'message'=>pp1843_site_message($j)]);
    pp1884_forget($id);
    pp19100_log($id,$closed?'kclose':'kopen'); // v19.10: Muudatused in Robinsoni OS
    pp1884_reply(200,['ok'=>true,'closed'=>$closed]);
}

/* ---------- otsas ---------- */
if($action==='otsas'){
    $type=(string)($in['type']??'');$pid=$in['id']??null;$missing=$in['missing']??null;
    if(!in_array($type,['topping','product'],true)||!is_int($pid)||$pid<1||$pid>99999999||!is_bool($missing))pp1884_reply(422,['ok'=>false,'error'=>'invalid_otsas']);
    $path=$type==='topping'?'missing-toppings':'missing-simple-products';
    $field=$type==='topping'?'missingToppingIds':'missingSimpleProductIds';
    $req='PUT /api/'.$path.' '.($missing?'+':'−').$pid;
    if(!$sw['otsas']){pp1884_journal($id,'otsas',$req,'would_send');pp1884_reply(409,['ok'=>false,'error'=>'switch_off']);}
    pp1884_one($id);
    $site=pp1884_site($id,$token,true);
    if(!$site){pp1884_journal($id,'otsas',$req,$token===''?'kitchen_session_required':'official_action_unavailable');pp1884_reply(502,['ok'=>false,'error'=>$token===''?'kitchen_session_required':'site_unavailable']);}
    $list=$site[$type==='topping'?'toppings':'products'];
    $ours=pp1884_json_file($oursFile)??[];$key=$type==='topping'?'toppings':'products';$mine=pp1884_ints($ours[$key]??null);
    // Back to «Saadaval» only for what WE switched off: never switch on what the pizzeria never sells (e.g. Coca-Cola at Kolde).
    if(!$missing&&in_array($pid,$list,true)&&!in_array($pid,$mine,true))pp1884_reply(409,['ok'=>false,'error'=>'not_ours']);
    $next=$missing?array_values(array_unique([...$list,$pid])):array_values(array_filter($list,static fn($x)=>$x!==$pid));
    if($next!==$list){
        [$code,$j,$err]=pp1884_call('PUT',$path,$token,[$field=>$next]);
        $ok=!$err&&$code>=200&&$code<300;$unsure=!$ok&&($err||$code>=500);
        pp1884_journal($id,'otsas',$req,$ok?'sent':($code===401?'kitchen_session_required':($err?'official_action_unavailable':'rejected')),$code?:null);
        // v21.0.51: the site may have taken it even when its answer was lost. Without this note the product stayed off the site and the kitchen
        // could not put it back («not_ours»).
        if($missing&&($ok||$unsure)&&!in_array($pid,$mine,true)){$ours[$key]=[...$mine,$pid];$ours['changed_at']=date(DATE_ATOM);pp1884_save_file($oursFile,$ours);}
        if(!$ok&&!$unsure)pp1884_reply(502,['ok'=>false,'error'=>$code===401?'kitchen_session_required':'site_refused','http'=>$code,'message'=>pp1843_site_message($j)]);
        // v19.36 owner 17.12 «отключаю, он всё равно появляется»: read the site again — a 2xx alone does not prove the site kept it
        pp1884_forget($id);$after=pp1884_site($id,$token,true);
        if(!$after)pp1884_reply(502,['ok'=>false,'error'=>'no_answer']); // v21.0.51: not known, so not «EI muutunud»
        if(in_array($pid,$after[$type==='topping'?'toppings':'products'],true)!==$missing){
            pp1884_journal($id,'otsas',$req,'not_applied',$code?:null);
            if($missing&&!in_array($pid,$mine,true)){$ours[$key]=$mine;pp1884_save_file($oursFile,$ours);}
            pp1884_reply(502,['ok'=>false,'error'=>$ok?'site_not_applied':'site_refused']);
        }
    }
    $mine=$missing?array_values(array_unique([...$mine,$pid])):array_values(array_filter($mine,static fn($x)=>$x!==$pid));
    $ours[$key]=$mine;$ours['changed_at']=date(DATE_ATOM);pp1884_save_file($oursFile,$ours);
    pp1884_forget($id);
    pp1884_reply(200,['ok'=>true,'missing'=>$missing,'unchanged'=>$next===$list]);
}

/* ---------- v19.36: «Ei müü» from Robinsoni OS → the site's missing lists (switch `otsas`) ---------- */
if($action==='notsold'){
    require_once dirname(__DIR__).'/auth/sell-v19360.php';
    if(!$sw['otsas']){pp1884_journal($id,'notsold','PUT missing (Ei müü)','would_send');pp1884_reply(409,['ok'=>false,'error'=>'switch_off']);}
    pp1884_one($id);
    $site=pp1884_site($id,$token,true);
    if(!$site){pp1884_journal($id,'notsold','PUT missing (Ei müü)',$token===''?'kitchen_session_required':'official_action_unavailable');pp1884_reply(502,['ok'=>false,'error'=>$token===''?'kitchen_session_required':'site_unavailable']);}
    $off=pp19360_get($id);$pushed=pp19360_pushed($id);$keep=[];$want=[];$n=['added'=>0,'removed'=>0];
    foreach(['toppings'=>['missing-toppings','missingToppingIds'],'products'=>['missing-simple-products','missingSimpleProductIds']] as $k=>[$path,$field]){
        $list=$site[$k];
        $add=array_values(array_diff($off[$k],$list));
        $remove=array_values(array_intersect(array_diff($pushed[$k],$off[$k]),$list)); // «Müüme» again: only what we put there
        $keep[$k]=array_values(array_unique([...array_intersect($pushed[$k],$off[$k]),...$add]));
        if(!$add&&!$remove)continue;
        $next=array_values(array_diff(array_values(array_unique([...$list,...$add])),$remove));
        $req='PUT /api/'.$path.' +'.implode(',',$add).' −'.implode(',',$remove);
        // v21.0.51: written down before it goes out: with a lost answer «Müüme» could not bring the product back to the site
        if($add){$noted=pp19360_pushed($id);$noted[$k]=array_values(array_unique([...$noted[$k],...$add]));pp19360_set_pushed($id,$noted);}
        [$code,$j,$err]=pp1884_call('PUT',$path,$token,[$field=>$next]);
        $ok=!$err&&$code>=200&&$code<300;
        pp1884_journal($id,'notsold',$req,$ok?'sent':($code===401?'kitchen_session_required':($err?'official_action_unavailable':'rejected')),$code?:null);
        if(!$ok)pp1884_reply(502,['ok'=>false,'error'=>$code===401?'kitchen_session_required':'site_refused','http'=>$code]);
        $want[$k]=$next;$n['added']+=count($add);$n['removed']+=count($remove);
    }
    pp1884_forget($id);
    if($want){
        $after=pp1884_site($id,$token,true);
        foreach($want as $k=>$next){$a=$after[$k]??null;$b=$next;if(is_array($a)){sort($a);sort($b);}
            if(!$after||$a!==$b){pp1884_journal($id,'notsold','read back '.$k,'not_applied');pp1884_reply(502,['ok'=>false,'error'=>$after?'site_not_applied':'site_unavailable']);}}
    }
    pp19360_set_pushed($id,$keep);
    pp1884_reply(200,['ok'=>true]+$n);
}

pp1884_reply(422,['ok'=>false,'error'=>'unknown_action']);
