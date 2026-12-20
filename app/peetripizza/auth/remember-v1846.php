<?php
declare(strict_types=1);
// v18.46 (owner): "Login peab meelde jääma". A kitchen device that ticked "Jäta see seade meelde" stays logged in:
// - our own session ended (14 days / idle) -> restored from the device cookie on the next request;
// - peetripizza.ee session expired -> logged in again in the background, LIVE keeps working.
// The pizzeria password is kept ONLY encrypted (AES-256-GCM) in private_data/remember/. The key is derived from a
// random token that lives only in this device's cookie (HttpOnly, Secure, SameSite=Strict). The server file alone
// cannot be decrypted, the cookie alone has no password. Logout deletes both. Nothing goes to logs.
const PP1846_COOKIE='PEETRI_REMEMBER';
const PP1846_TTL=2592000;          // v19.71 (4): 30 days since last use (sliding), was 90; a working tablet is used every day
const PP1846_RELOGIN_GAP=60;       // after a failed background login, wait a minute
const PP1990_DENY_TIMES=3;         // v19.9: forget the device only after 3 refusals ...
const PP1990_DENY_SPAN=600;        // ... spread over at least 10 minutes
require_once __DIR__.'/login-log-v1990.php';

function pp1846_dir(): string {
    $d=dirname(__DIR__).'/private_data/remember';
    if(!is_dir($d)&&@mkdir($d,0700,true))@file_put_contents($d.'/.htaccess',"Require all denied\n");
    return $d;
}
function pp1846_available(): bool {return function_exists('openssl_encrypt')&&in_array('aes-256-gcm',openssl_get_cipher_methods(),true);}
function pp1846_b64(string $v): string {return rtrim(strtr(base64_encode($v),'+/','-_'),'=');}
function pp1846_unb64(string $v): string|false {return base64_decode(strtr($v,'-_','+/'),true);}
function pp1846_file(string $token): string {return pp1846_dir().'/'.hash('sha256','pp1846-id:'.$token).'.json';}
function pp1846_key(string $token): string {return hash_hkdf('sha256',$token,32,'peetri-remember-v1846');}
function pp1846_cookie(string $value,int $expires): void {
    if(headers_sent())return;
    setcookie(PP1846_COOKIE,$value,['expires'=>$expires,'path'=>'/peetripizza/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
}
function pp1846_token(): ?string {
    $raw=$_COOKIE[PP1846_COOKIE]??null;
    if(!is_string($raw)||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$raw))return null;
    $t=pp1846_unb64($raw);
    return is_string($t)&&strlen($t)===32?$t:null;
}
function pp1846_write(string $file,array $rec): bool {
    $tmp=$file.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($rec),LOCK_EX)===false)return false;
    @chmod($tmp,0600);
    return @rename($tmp,$file);
}
function pp1846_create(int $pid,string $name,string $password): bool {
    if(!pp1846_available()||$pid<1||$password==='')return false;
    pp1846_forget();
    $token=random_bytes(32);$iv=random_bytes(12);$tag='';
    $ct=openssl_encrypt($password,'aes-256-gcm',pp1846_key($token),OPENSSL_RAW_DATA,$iv,$tag,'pid:'.$pid);
    if(!is_string($ct))return false;
    $now=time();
    $ok=pp1846_write(pp1846_file($token),['v'=>1,'pid'=>$pid,'name'=>$name,'iv'=>pp1846_b64($iv),'tag'=>pp1846_b64($tag),'ct'=>pp1846_b64($ct),'created'=>$now,'used'=>$now,'ok_at'=>0,'fail_at'=>0]);
    if($ok){pp1846_cookie(pp1846_b64($token),$now+PP1846_TTL);$_COOKIE[PP1846_COOKIE]=pp1846_b64($token);}
    return $ok;
}
/** @return array{pid:int,name:string,password:string,file:string,rec:array}|null */
function pp1846_load(): ?array {
    if(!pp1846_available())return null;
    $token=pp1846_token();if($token===null)return null;
    $file=pp1846_file($token);
    $rec=is_file($file)?json_decode((string)@file_get_contents($file),true):null;
    if(!is_array($rec)||($rec['v']??0)!==1){pp1846_cookie('',1);return null;}
    if(time()-(int)($rec['used']??0)>PP1846_TTL){@unlink($file);pp1846_cookie('',1);return null;}
    $pid=(int)($rec['pid']??0);
    $pw=openssl_decrypt((string)pp1846_unb64((string)($rec['ct']??'')),'aes-256-gcm',pp1846_key($token),OPENSSL_RAW_DATA,(string)pp1846_unb64((string)($rec['iv']??'')),(string)pp1846_unb64((string)($rec['tag']??'')),'pid:'.$pid);
    if(!is_string($pw)||$pw===''||$pid<1){@unlink($file);pp1846_cookie('',1);return null;}
    return ['pid'=>$pid,'name'=>(string)($rec['name']??''),'password'=>$pw,'file'=>$file,'rec'=>$rec];
}
function pp1846_forget(): void {
    $token=pp1846_token();
    if($token!==null)@unlink(pp1846_file($token));
    unset($_COOKIE[PP1846_COOKIE]);
    pp1846_cookie('',1);
}
function pp1846_remembered(): bool {return pp1846_token()!==null&&is_file(pp1846_file((string)pp1846_token()));}
/** v19.9: the pizzeria id of this remembered device (no decryption), 0 when not remembered. */
function pp1846_pid(): int {
    $t=pp1846_token();if($t===null)return 0;
    $rec=json_decode((string)@file_get_contents(pp1846_file($t)),true);
    return is_array($rec)?max(0,(int)($rec['pid']??0)):0;
}
/**
 * Log in to peetripizza.ee again with the remembered password and store the new tokens in the (active) PHP session.
 * Returns the new upstream session id, or null. A wrong password (changed on the site) forgets the device.
 */
function pp1846_relogin(bool $fresh_session): ?string {
    $m=pp1846_load();if($m===null)return null;
    $now=time();$rec=$m['rec'];
    // v18.47: the owner hid this pizzeria in Omaniku keskus -> a remembered tablet must not log in again either.
    if(function_exists('pp1847_overrides')&&in_array($m['pid'],pp1847_overrides()['hidden'],true)){pp1990_log($m['pid'],'hidden_forgotten');pp1846_forget();return null;}
    // Never hammer peetripizza.ee: after a failed try wait a minute, after a good one 15 s.
    if($now-(int)($rec['fail_at']??0)<PP1846_RELOGIN_GAP||$now-(int)($rec['ok_at']??0)<15){$GLOBALS['pp1990_gate']=true;return null;}
    $token=pp_upstream_login($m['pid'],$m['password']);
    if($token===null){
        if(($GLOBALS['pp_login_fail']??'')==='denied'){
            // v19.9: one odd answer from peetripizza.ee (404, a 403 from its firewall, a maintenance page) used to
            // forget the tablet at once, so the cook had to type the password again. Now the device is forgotten
            // only when the site refuses again and again for at least 10 minutes (= the password really changed).
            $n=(int)($rec['deny_n']??0)+1;$first=(int)($rec['deny_first']??0)?:$now;
            if($n>=PP1990_DENY_TIMES&&$now-$first>=PP1990_DENY_SPAN){pp1990_log($m['pid'],'denied_forgotten');pp1846_forget();return null;}
            $rec['deny_n']=$n;$rec['deny_first']=$first;$rec['fail_at']=$now;pp1846_write($m['file'],$rec);
            pp1990_log($m['pid'],'relogin_denied');
            return null;
        }
        $rec['fail_at']=$now;pp1846_write($m['file'],$rec);
        pp1990_log($m['pid'],'relogin_network');
        return null;
    }
    pp1990_log($m['pid'],$fresh_session?'restore_ok':'relogin_ok');
    $rec['ok_at']=$now;unset($rec['deny_n'],$rec['deny_first']);
    if(session_status()!==PHP_SESSION_ACTIVE)return $token;
    if($fresh_session&&!headers_sent())session_regenerate_id(true);
    $name=$m['name'];
    if(function_exists('pp1815_locations')){foreach(pp1815_locations() as $l)if((int)$l['id']===$m['pid']){$name=(string)$l['name'];break;}}
    if($fresh_session||!is_array($_SESSION['pp_pizzeria']??null))$_SESSION['pp_pizzeria']=['id'=>$m['pid'],'name'=>$name];
    $_SESSION['pp_upstream_session']=$token;
    if(function_exists('pp1843_bonus_login')){try{$bs=pp1843_bonus_login($m['pid'],$m['password']);if($bs!==null)$_SESSION['pp_bonus_session']=$bs;}catch(Throwable $e){}}
    if($fresh_session)$_SESSION['pp_logged_in']=$now;
    $_SESSION['pp_last_seen']=$now;
    $rec['used']=$now;pp1846_write($m['file'],$rec);
    $GLOBALS['pp1846_just']=true;
    pp1846_cookie((string)($_COOKIE[PP1846_COOKIE]??''),$now+PP1846_TTL);
    return $token;
}
/** Our own session is gone, but this device is remembered: log in again quietly. */
function pp1846_restore(): bool {
    if(session_status()!==PHP_SESSION_ACTIVE||pp1846_token()===null)return false;
    if(!function_exists('pp1815_locations')&&is_file(__DIR__.'/pizzeria-list-v1815.php'))require_once __DIR__.'/pizzeria-list-v1815.php';
    if(!function_exists('pp1843_bonus_login')&&is_file(__DIR__.'/official-v1843.php'))require_once __DIR__.'/official-v1843.php';
    return pp1846_relogin(true)!==null;
}
/** For API endpoints that already closed the session: refresh the peetripizza.ee login once, return the new token. */
function pp1846_refresh_upstream(string $failed=''): ?string {
    if(pp1846_token()===null)return null;
    if(session_status()!==PHP_SESSION_ACTIVE){if(headers_sent())return null;@session_start();}
    if(session_status()!==PHP_SESSION_ACTIVE)return null;
    // Another request of this tablet already logged in again while we waited for the session lock.
    $cur=$_SESSION['pp_upstream_session']??null;
    if($failed!==''&&is_string($cur)&&strlen($cur)>=12&&!hash_equals($cur,$failed)){session_write_close();return $cur;}
    if(!function_exists('pp1843_bonus_login')&&is_file(__DIR__.'/official-v1843.php'))require_once __DIR__.'/official-v1843.php';
    $t=pp1846_relogin(false);
    session_write_close();
    return $t;
}
