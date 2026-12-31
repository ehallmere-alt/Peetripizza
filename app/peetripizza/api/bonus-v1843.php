<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.45 — guarded bonus operations through the official API.
 *   GET  ?a=state                 → {enabled, connected}
 *   POST {action:"customer",id}  → {name, balance, pizzas} (QR id is never put in the URL)
 *   GET  ?a=invoices              → till receipts: closed (to add slices) + open (to spend)
 *   POST {action:"login",password}→ open the bonus session again (password is NOT stored)
 *   POST {action:"switch",on}     → allow changes for this pizzeria (OFF by default)
 *   GET  ?a=today                 → 18.99: today's totals {earn, slices, spend, pizzas} (numbers only, private_data/bonus-day-<id>.json)
 *                                   19.41: every day is also kept in private_data/bonus-days-<id>.json (Robinsoni OS → Aruanne → Boonused)
 *   POST {action:"earn",id,invoice}         → POST /api/bonus/customers/<id>/slices/earn  {ccInvoiceNumber}
 *   POST {action:"spend",id,invoice,pizzas} → POST /api/bonus/customers/<id>/slices/spend {ccInvoiceNumber,pizzaCount}
 * The operation ledger stores only one-way operation hashes and states, never customer identifiers.
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
require_once dirname(__DIR__).'/auth/os-bonus-v19410.php'; // v19.41: bonus numbers by day
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1843b_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function pp1843b_save_ledger(string $file,array $operations): bool {
    $json=json_encode(['operations'=>$operations],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_PRETTY_PRINT);
    if(!is_string($json))return false;
    $tmp=$file.'.'.bin2hex(random_bytes(8)).'.tmp';
    $n=@file_put_contents($tmp,$json,LOCK_EX);
    if($n!==strlen($json)||!@rename($tmp,$file)){@unlink($tmp);return false;}
    @chmod($file,0600);return true;
}
/** 18.99: today's bonus numbers for the pizzeria. Only counts, no customer, receipt or name. */
function pp1899b_day_file(int $pid): string {return pp1843_dir().'/bonus-day-'.$pid.'.json';}
function pp1899b_today(): string {return (new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');}
function pp1899b_day_read(int $pid): array {
    $z=['date'=>pp1899b_today(),'earn'=>0,'slices'=>0,'spend'=>0,'pizzas'=>0];
    $f=pp1899b_day_file($pid);$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    if(!is_array($j)||($j['date']??'')!==$z['date'])return $z;
    foreach(['earn','slices','spend','pizzas'] as $k)$z[$k]=$k==='slices'?pp19720_half($j[$k]??0):max(0,(int)($j[$k]??0));
    return $z;
}
/** v19.72: slices can be halves (a small pizza = 0.5). Whole numbers stay int. */
function pp19720_half(mixed $v): int|float {$v=is_numeric($v)?round(max(0,(float)$v),1):0;return $v==floor($v)?(int)$v:$v;}
function pp19720_slices(mixed $rows): int|float {
    $s=0.0;foreach(is_array($rows)?$rows:[] as $r)if(is_array($r)&&is_numeric($r['totalSlices']??null))$s+=(float)$r['totalSlices'];
    return pp19720_half($s);
}
/**
 * v19.72: the ledger stopped every bonus at 5000 operations. Entries older than 180 days go; if it is still nearly full, the
 * oldest finished ones older than 30 days go too (the till lists only recent receipts, and the site marks used ones itself).
 */
function pp19720_ledger_trim(array $ops,?int $now=null): array {
    $now??=time();$at=static fn($o):int=>is_array($o)?(strtotime((string)($o['at']??''))?:0):0;
    $ops=array_filter($ops,static fn($o)=>$at($o)>$now-180*86400);
    if(count($ops)<4500)return $ops;
    uasort($ops,static fn($a,$b)=>$at($a)<=>$at($b));
    foreach($ops as $k=>$o){if(count($ops)<=3500||$at($o)>$now-30*86400)break;if(($o['state']??'')==='complete')unset($ops[$k]);}
    return $ops;
}
function pp1899b_day_add(int $pid,string $a,int|float $n): void {
    $d=pp1899b_day_read($pid);
    if($a==='earn'){$d['earn']++;$d['slices']=pp19720_half($d['slices']+max(0,$n));}else{$d['spend']++;$d['pizzas']+=max(0,$n);}
    $f=pp1899b_day_file($pid);$tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(@file_put_contents($tmp,json_encode($d),LOCK_EX)!==false&&@rename($tmp,$f))@chmod($f,0600);else @unlink($tmp);
    pp19410_days_put($pid,$d['date'],$d); // v19.41: the same numbers kept per day for Robinsoni OS → Aruanne → Boonused
}
function pp1843b_str($v,int $max=80): string {if(!is_scalar($v))return '';$v=trim(preg_replace('/\s+/u',' ',(string)$v)??'');return function_exists('mb_substr')?mb_substr($v,0,$max,'UTF-8'):substr($v,0,$max);}

$loc=$_SESSION['pp_pizzeria']??null;$pid=is_array($loc)?(int)($loc['id']??0):0;
if($pid<1)pp1843b_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$sid=$_SESSION['pp_bonus_session']??'';$sid=is_string($sid)?$sid:'';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$in=[];
if($method==='POST'){
    if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)pp1843b_reply(413,['ok'=>false,'error'=>'too_large']);
    if(!preg_match('~^application/json(?:\\s*;|\\s*$)~i',(string)($_SERVER['CONTENT_TYPE']??'')))pp1843b_reply(415,['ok'=>false,'error'=>'json_required']);
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1843b_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    $in=json_decode((string)file_get_contents('php://input'),true);
    if(!is_array($in))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_request']);
}elseif($method!=='GET')pp1843b_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$a=$method==='GET'?(string)($_GET['a']??'state'):(string)($in['action']??'');

if($a==='login'){
    $pw=$in['password']??'';
    if(!is_string($pw)||$pw===''||strlen($pw)>256)pp1843b_reply(422,['ok'=>false,'error'=>'password_required']);
    if(!pp_limit_attempts())pp1843b_reply(429,['ok'=>false,'error'=>'too_many_attempts']);
    $new=pp1843_bonus_login($pid,$pw);
    if($new===null)pp1843b_reply(401,['ok'=>false,'error'=>'wrong_password']);
    pp_limit_giveback(); // v21.0.48: a right password does not use up the 5 tries of the kitchen login
    $_SESSION['pp_bonus_session']=$new;
    pp1843b_reply(200,['ok'=>true,'connected'=>true]);
}
if($a==='switch'){
    $on=($in['on']??null)===true;
    if(!pp1843_set_switch($pid,'bonus',$on))pp1843b_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
    pp1843b_reply(200,['ok'=>true,'enabled'=>$on]);
}
$enabled=pp1843_switches($pid)['bonus'];
session_write_close();
if($a==='state'){
    $connected=false;
    if($sid!==''){[$c,$j]=pp1843_call('GET','/api/bonus/session',['X-Session-Id: '.$sid]);$connected=$c===200&&is_array($j)&&($j['isLoggedIn']??false)===true;}
    // 18.97: «логин там нужен?» — a remembered kitchen tablet opens the bonus account itself with the kitchen password
    // (bonus password = panel password). The password stays encrypted in remember-v1846; nothing new is stored.
    if(!$connected&&function_exists('pp1846_load')&&!headers_sent()){
        $m=pp1846_load();
        if(is_array($m)&&(int)$m['pid']===$pid){
            $new=pp1843_bonus_login($pid,$m['password']);
            if($new!==null&&@session_start()){$_SESSION['pp_bonus_session']=$new;session_write_close();$connected=true;}
        }
    }
    pp1843b_reply(200,['ok'=>true,'enabled'=>$enabled,'connected'=>$connected]);
}
if($a==='today')pp1843b_reply(200,['ok'=>true]+pp1899b_day_read($pid));
if($sid==='')pp1843b_reply(409,['ok'=>false,'error'=>'bonus_login_needed']);
$H=['X-Session-Id: '.$sid];
$fail=function(int $c,?array $j,int $err): never {
    if($c===401||$c===403)pp1843b_reply(409,['ok'=>false,'error'=>'bonus_login_needed']);
    if($c===404)pp1843b_reply(404,['ok'=>false,'error'=>'not_found']);
    pp1843b_reply(502,['ok'=>false,'error'=>$err?'site_unreachable':'site_refused','http'=>$c,'message'=>pp1843_site_message($j)]);
};
$secure=function($v): string {
    $v=is_string($v)?trim($v):'';
    if(str_starts_with($v,'pp-customer:'))$v=substr($v,12);
    if(!preg_match('/^[A-Za-z0-9_-]{4,128}$/D',$v))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_customer']);
    return $v;
};

if($a==='customer'){
    if($method!=='POST')pp1843b_reply(405,['ok'=>false,'error'=>'post_required']);
    $id=$secure($in['id']??'');
    [$c,$j,$e]=pp1843_call('GET','/api/bonus/customers/'.rawurlencode($id),$H);
    if($c!==200||!is_array($j))$fail($c,$j,$e);
    // 19.62: a small pizza gives half a slice, so the balance can be 2.5 (it was cut to 2 before)
    $bal=is_numeric($j['sliceBalance']??null)?max(0,round((float)$j['sliceBalance'],1)):0;
    if($bal==floor($bal))$bal=(int)$bal;
    pp1843b_reply(200,['ok'=>true,'name'=>pp1843b_str($j['name']??''),'balance'=>$bal,'pizzas'=>(int)floor($bal/10),'per_pizza'=>10]);
}
if($a==='invoices'){
    $out=[];
    foreach(['closed','open'] as $kind){
        [$c,$j,$e]=pp1843_call('GET','/api/bonus/invoices/'.$kind,$H);
        if($c!==200||!is_array($j))$fail($c,$j,$e);
        $list=[];
        foreach((array_is_list($j)?$j:[]) as $inv){
            if(!is_array($inv)||!is_scalar($inv['number']??null))continue;
            $rows=[];$slices=pp19720_slices($inv['rows']??null);
            foreach((is_array($inv['rows']??null)?$inv['rows']:[]) as $r){if(!is_array($r))continue;$n=pp19720_half($r['totalSlices']??0);if(count($rows)<8)$rows[]=['text'=>pp1843b_str($r['description']??'',60),'qty'=>is_numeric($r['quantity']??null)?(float)$r['quantity']:0,'slices'=>$n];}
            $list[]=['number'=>(string)$inv['number'],'total'=>is_numeric($inv['total']??null)?(float)$inv['total']:null,
                'opened'=>pp1843b_str($inv['timeOpened']??'',40),'closed'=>pp1843b_str($inv['timeClosed']??'',40),
                'rows'=>$rows,'slices'=>$slices,'earned'=>!empty($inv['slicesEarnedBy']),'spent'=>!empty($inv['slicesSpentBy'])];
            if(count($list)>=40)break;
        }
        $out[$kind]=$list;
    }
    pp1843b_reply(200,['ok'=>true]+$out);
}
if($a==='earn'||$a==='spend'){
    if(!$enabled)pp1843b_reply(409,['ok'=>false,'error'=>'changes_off']);
    $id=$secure($in['id']??'');
    $inv=$in['invoice']??null;
    if(!(is_int($inv)||(is_string($inv)&&preg_match('/^[A-Za-z0-9_-]{1,40}$/D',$inv))))pp1843b_reply(422,['ok'=>false,'error'=>'invalid_invoice']);
    $invoiceNumber=(string)$inv;
    $kind=$a==='earn'?'closed':'open';
    [$ic,$invoices,$ie]=pp1843_call('GET','/api/bonus/invoices/'.$kind,$H);
    if($ic!==200||!is_array($invoices)||!array_is_list($invoices))$fail($ic,$invoices,$ie);
    $matched=null;
    foreach($invoices as $candidate){
        if(is_array($candidate)&&is_scalar($candidate['number']??null)&&(string)$candidate['number']===$invoiceNumber){$matched=$candidate;break;}
    }
    if($matched===null)pp1843b_reply(409,['ok'=>false,'error'=>'invoice_state_mismatch']);
    $usedField=$a==='earn'?'slicesEarnedBy':'slicesSpentBy';
    if(!empty($matched[$usedField]))pp1843b_reply(409,['ok'=>false,'error'=>'invoice_already_used']);
    $body=['ccInvoiceNumber'=>$inv];
    if($a==='spend'){
        $n=$in['pizzas']??0;
        if(!is_int($n)||$n<1||$n>20)pp1843b_reply(422,['ok'=>false,'error'=>'invalid_pizzas']);
        $body['pizzaCount']=$n;
    }

    // Only a one-way hash of pizzeria + operation + till receipt is stored, never customer or receipt data.
    $dir=pp1843_dir();
    if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp1843b_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
    $lock=@fopen($dir.'/bonus-operations-'.$pid.'.lock','c');
    if(!$lock||!flock($lock,LOCK_EX)){if(is_resource($lock))fclose($lock);pp1843b_reply(503,['ok'=>false,'error'=>'storage_unavailable']);}
    $ledgerFile=$dir.'/bonus-operations-'.$pid.'.json';
    if(!pp214700_aside($ledgerFile)){flock($lock,LOCK_UN);fclose($lock);pp1843b_reply(503,['ok'=>false,'error'=>'storage_unavailable']);} // v21.0.51: a damaged ledger stopped every bonus for good; the site itself still refuses a receipt that is used
    $decoded=is_file($ledgerFile)?(json_decode((string)@file_get_contents($ledgerFile),true)??['operations'=>[]]):['operations'=>[]];
    if(!is_array($decoded)||!is_array($decoded['operations']??null)){
        flock($lock,LOCK_UN);fclose($lock);pp1843b_reply(503,['ok'=>false,'error'=>'storage_invalid']);
    }
    $operations=pp19720_ledger_trim($decoded['operations']);
    $opKey=hash('sha256',$pid."\\0".$a."\\0".$invoiceNumber);
    // v21.0.55: an answer that was lost once blocked this receipt for good, although the till still showed it as unused. The list above was
    // read just now and says «not used»: five minutes later (the site has had its time) the same receipt may be tried again.
    if(isset($operations[$opKey])&&($operations[$opKey]['state']??'pending')!=='complete'&&time()-(int)strtotime((string)($operations[$opKey]['at']??'now'))>300)unset($operations[$opKey]);
    if(isset($operations[$opKey])){
        $state=(string)($operations[$opKey]['state']??'pending');
        flock($lock,LOCK_UN);fclose($lock);
        pp1843b_reply(409,['ok'=>false,'error'=>$state==='complete'?'operation_already_recorded':'operation_result_unknown']);
    }
    if(count($operations)>=5000){
        flock($lock,LOCK_UN);fclose($lock);pp1843b_reply(503,['ok'=>false,'error'=>'operation_ledger_full']);
    }
    // Read the balance while holding the per-pizzeria lock so two local tablets cannot spend the same stale balance.
    if($a==='spend'){
        [$bc,$bj,$be]=pp1843_call('GET','/api/bonus/customers/'.rawurlencode($id),$H);
        if($bc!==200||!is_array($bj)){flock($lock,LOCK_UN);fclose($lock);$fail($bc,$bj,$be);}
        $balance=is_numeric($bj['sliceBalance']??null)?max(0,(int)$bj['sliceBalance']):0;
        if($n*10>$balance){flock($lock,LOCK_UN);fclose($lock);pp1843b_reply(409,['ok'=>false,'error'=>'insufficient_slices']);}
    }
    $operations[$opKey]=['state'=>'pending','at'=>date(DATE_ATOM)];
    if(!pp1843b_save_ledger($ledgerFile,$operations)){
        flock($lock,LOCK_UN);fclose($lock);pp1843b_reply(503,['ok'=>false,'error'=>'storage_write_failed']);
    }

    [$c,$j,$e]=pp1843_call('POST','/api/bonus/customers/'.rawurlencode($id).'/slices/'.$a,$H,$body);
    if($c>=200&&$c<300&&!$e){
        $operations[$opKey]=['state'=>'complete','at'=>date(DATE_ATOM)];
        $saved=pp1843b_save_ledger($ledgerFile,$operations);
        if($a==='earn')pp1899b_day_add($pid,'earn',pp19720_slices($matched['rows']??null));
        else pp1899b_day_add($pid,'spend',(int)$body['pizzaCount']);
        flock($lock,LOCK_UN);fclose($lock);
        if(!$saved)pp1843b_reply(502,['ok'=>false,'error'=>'operation_result_unknown']);
        pp1843b_reply(200,['ok'=>true]);
    }
    // v21.0.55: a clear «no» (400, 401, 404, 422 …) changed nothing: say the reason, the receipt stays free
    if(!$e&&$c>=400&&$c<500&&!in_array($c,[408,409,425,429],true)){
        unset($operations[$opKey]);pp1843b_save_ledger($ledgerFile,$operations);flock($lock,LOCK_UN);fclose($lock);
        $fail($c,$j,$e);
    }
    // A timeout or non-2xx can follow an upstream commit. Never repeat automatically.
    $operations[$opKey]=['state'=>'unknown','at'=>date(DATE_ATOM),'http'=>$c];
    pp1843b_save_ledger($ledgerFile,$operations);
    flock($lock,LOCK_UN);fclose($lock);
    pp1843b_reply(502,['ok'=>false,'error'=>'operation_result_unknown','http'=>$c]);
}
pp1843b_reply(422,['ok'=>false,'error'=>'invalid_action']);
