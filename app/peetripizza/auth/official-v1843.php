<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v18.45 — owner: «надо сделать чтобы работало, тесто заказываем через приложение» + real bonuses.
 * Shared helpers for the two things we now SEND to peetripizza.ee, each behind its own per-pizzeria switch
 * (OFF until the owner turns it on after one real test):
 *   dough → POST https://peetripizza.ee/api/internal-orders {items:[{product_id,quantity}]}   (official kitchen app, x-session-id)
 *   bonus → https://peetripizza.ee/api/bonus/... (official bonus page; own login with the same pizzeria password, X-Session-Id)
 * Request shapes were read from the official pages' own scripts on 30.11.2026. No password is stored anywhere:
 * the bonus session is opened once at our login (same password) and kept in the PHP session only.
 * Nothing about customers is written to logs or files.
 */

require_once __DIR__.'/os-log-v19100.php'; // v19.10: Muudatused

function pp1843_dir(): string {return dirname(__DIR__).'/private_data';}

/** Per-pizzeria switches: ['dough'=>bool,'bonus'=>bool,'wait'=>bool]. Missing file = everything OFF. 'wait' (v18.52) = Ooteaeg → peetripizza.ee. 'status' (v18.53) = Võta vastu / Valmis → peetripizza.ee (kaasa only). 'notify' (v18.75) = SMS/e-mail to the customer (auth/notify-v1875.php). 'pause' (v18.86) = kitchen toggle: pizzeria open / closed on the site, 'otsas' (v18.84) = Tooted «Otsas» → missing lists on the site (api/site-control-v1884.php). */
function pp1843_switches(int $loc): array {
    $f=pp1843_dir().'/official-switch-v1843-'.$loc.'.json';
    $j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    return ['dough'=>is_array($j)&&($j['dough']??false)===true,'bonus'=>is_array($j)&&($j['bonus']??false)===true,'wait'=>is_array($j)&&($j['wait']??false)===true,'status'=>is_array($j)&&($j['status']??false)===true,'wolt'=>is_array($j)&&($j['wolt']??false)===true,'notify'=>is_array($j)&&($j['notify']??false)===true,'pause'=>is_array($j)&&($j['pause']??false)===true,'otsas'=>is_array($j)&&($j['otsas']??false)===true,'reopen'=>is_array($j)&&($j['reopen']??false)===true,'ossend'=>is_array($j)&&($j['ossend']??false)===true]; // v19.86: 'ossend' = «OS saadab ise» (auth/os-site-v19860.php) // v19.24: 'reopen' = Ava ise 15 min pärast
}
function pp1843_set_switch(int $loc,string $what,bool $on): bool {
    if($loc<1||!in_array($what,['dough','bonus','wait','status','wolt','notify','pause','otsas','reopen','ossend'],true))return false;
    $dir=pp1843_dir();
    if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $lock=@fopen($dir.'/official-switch-v1843-'.$loc.'.lock','c');
    if(!$lock||!flock($lock,LOCK_EX)){if(is_resource($lock))fclose($lock);return false;}
    $tmp='';
    try {
        $s=pp1843_switches($loc);
        $was=$s[$what]; // v19.10: Muudatused
        $s[$what]=$on;
        $s['changed_at']=date(DATE_ATOM);
        $json=json_encode($s,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $f=$dir.'/official-switch-v1843-'.$loc.'.json';
        $tmp=$f.'.'.bin2hex(random_bytes(8)).'.tmp';
        $n=@file_put_contents($tmp,$json,LOCK_EX);
        if($n!==strlen($json)||!@rename($tmp,$f)){@unlink($tmp);return false;}
        @chmod($f,0600);
        @chmod($dir.'/official-switch-v1843-'.$loc.'.lock',0600);
        if($was!==$on)pp19100_log($loc,'sw:'.$what,$on?'1':'0'); // v19.10: who switched what (auth/os-log-v19100.php)
        return true;
    } catch(Throwable $e) {
        if($tmp!=='')@unlink($tmp);
        return false;
    } finally {
        flock($lock,LOCK_UN);
        fclose($lock);
    }
}

/** One HTTPS call to the pizzeria's own site ($id = our id, default: the logged-in kitchen). Returns [httpCode, decodedJson|null, curlErrorNo]. */
function pp1843_call(string $method,string $path,array $headers=[],?array $body=null,?int $id=null): array {
    if(!function_exists('curl_init'))return [0,null,-1];
    $h=curl_init(pp19900_site_url($id??pp19910_session_id()).$path);
    $hd=array_merge(['Accept: application/json'],$headers);
    $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
          CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchen/18.45'];
    if($method==='POST'){
        $opt[CURLOPT_POST]=true;
        if($body!==null){$opt[CURLOPT_POSTFIELDS]=json_encode($body,JSON_UNESCAPED_UNICODE);$hd[]='Content-Type: application/json';}
        else $opt[CURLOPT_POSTFIELDS]='';
    }
    $opt[CURLOPT_HTTPHEADER]=$hd;
    curl_setopt_array($h,$opt);
    $raw=curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    $j=(!$err&&is_string($raw)&&$raw!==''&&strlen($raw)<2000000)?json_decode($raw,true):null;
    return [$code,is_array($j)?$j:null,$err];
}

/** Short, safe text of an error answer from the site (no customer data: only message/errors strings, cut). */
function pp1843_site_message(?array $j): string {
    if(!is_array($j))return '';
    $m=$j['message']??'';
    if(is_array($j['errors']??null)){$parts=[];array_walk_recursive($j['errors'],function($v)use(&$parts){if(is_string($v))$parts[]=$v;});if($parts)$m=implode(', ',$parts);}
    $m=is_string($m)?trim(preg_replace('/\s+/u',' ',$m)??''):'';
    return function_exists('mb_substr')?mb_substr($m,0,160,'UTF-8'):substr($m,0,160);
}

/** Bonus login with the pizzeria's password (same as the panel). Returns the bonus session id or null. */
function pp1843_bonus_login(int $id,string $password): ?string {
    [$code,$j]=pp1843_call('POST','/api/bonus/login',[],['id'=>pp19900_site_id($id),'password'=>$password],$id);
    $sid=is_array($j)?($j['sessionId']??null):null;
    return $code===200&&is_string($sid)&&strlen($sid)>=8&&strlen($sid)<=512?$sid:null;
}
