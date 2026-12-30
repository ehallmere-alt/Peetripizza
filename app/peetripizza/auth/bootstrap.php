<?php
declare(strict_types=1);
// v17.48: login lasts 14 days, or 2 days without any use (was 12 h / 1 h idle).
const PP_SESSION_MAX=1209600;
const PP_SESSION_IDLE=172800;
require_once __DIR__.'/site-ids-v19900.php'; // v19.91: which site (peetripizza.ee / pappapizza.ee) a pizzeria belongs to
require_once __DIR__.'/security-v19710.php'; // v19.71: vault, per-account limit, logins, tablets out, clean-up
function pp_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (!headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', '1');
        ini_set('session.cookie_samesite', 'Strict');
        // v18.94: Robinsoni OS (os/index.php defines PP1894_OS) has its own session cookie, so the kitchen session
        // never carries owner rights and logging out of one never logs out of the other.
        $os=defined('PP1894_OS');
        session_name($os?'PEETRI_OS':'PEETRI_STAFF');
        // v17.48 (owner): the kitchen tablet stays logged in for days. Own session folder, so the hosting's
        // shared 24-minute session cleanup cannot log the tablet out; falls back to the default folder.
        $sd=dirname(__DIR__).'/private_data/sessions';
        if(!is_dir($sd)&&@mkdir($sd,0700,true))@file_put_contents($sd.'/.htaccess',"Require all denied\n");
        if(is_dir($sd)&&is_writable($sd))session_save_path($sd);
        // v19.65: second lock on private_data itself (the root .htaccess rule needs mod_rewrite). Written once.
        $pd=dirname(__DIR__).'/private_data/.htaccess';
        if(!is_file($pd)&&is_dir(dirname($pd)))@file_put_contents($pd,"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n",LOCK_EX);
        ini_set('session.gc_maxlifetime', (string)PP_SESSION_MAX);
        session_set_cookie_params(['lifetime'=>PP_SESSION_MAX,'path'=>$os?'/peetripizza/os/':'/peetripizza/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    }
    // v19.71 (1): session files hold the peetripizza.ee and bonus logins -> written encrypted (old plain files still read)
    if(!headers_sent())pp19710_session_handler();
    session_start();
}
function pp_credentials_file(): string {return dirname(__DIR__, 3) . '/peetri_staff_auth.php';}
function pp_credentials(): array {
    $path = pp_credentials_file();
    if (!is_file($path)) return [];
    $data = require $path;
    return is_array($data) ? $data : [];
}
function pp_authenticated(): bool {
    pp_start();
    // v18.46: a remembered kitchen device logs in again quietly instead of showing the login page.
    if ((empty($_SESSION['pp_staff']) || !is_string($_SESSION['pp_staff'])) && (empty($_SESSION['pp_pizzeria']) || !is_array($_SESSION['pp_pizzeria']))) return pp1846_restore();
    $now=time();
    if (($now - (int)($_SESSION['pp_last_seen'] ?? 0)) > PP_SESSION_IDLE || ($now - (int)($_SESSION['pp_logged_in'] ?? 0)) > PP_SESSION_MAX) {
        pp1990_log((int)($_SESSION['pp_pizzeria']['id'] ?? 0),'session_end');
        unset($_SESSION['pp_staff'],$_SESSION['pp_pizzeria'],$_SESSION['pp_upstream_session'],$_SESSION['pp_bonus_session'],$_SESSION['pp_last_seen'],$_SESSION['pp_logged_in']);
        return pp1846_restore();
    }
    // v19.71 (4): the owner pressed «Logi tahvlid välja» for this pizzeria after this tablet logged in
    $pid=(int)($_SESSION['pp_pizzeria']['id']??0);$ep=$pid>0?pp19710_kitchen_epoch($pid):0;
    if($ep>0&&(int)($_SESSION['pp_logged_in']??0)<$ep){
        pp1990_log($pid,'owner_logout');
        unset($_SESSION['pp_staff'],$_SESSION['pp_pizzeria'],$_SESSION['pp_upstream_session'],$_SESSION['pp_bonus_session'],$_SESSION['pp_last_seen'],$_SESSION['pp_logged_in']);
        return pp1846_restore();
    }
    $_SESSION['pp_last_seen']=$now;
    // v21.0.40: the browser drops the session cookie 14 days after it was made, also in the middle of a shift. A kitchen that works
    // gets it again once a day. How long a login lasts is still decided above (PP_SESSION_MAX, PP_SESSION_IDLE).
    if(!defined('PP1894_OS')&&$now-(int)($_SESSION['pp_cookie_at']??0)>86400&&!headers_sent()){
        $_SESSION['pp_cookie_at']=$now;
        setcookie(session_name(),(string)session_id(),['expires'=>$now+PP_SESSION_MAX,'path'=>'/peetripizza/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    }
    return true;
}
function pp_require_login(bool $json=true): void {
    if (pp_authenticated()) return;
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code(401);
        echo json_encode(['ok'=>false,'error'=>'authentication_required']);
    } else {
        header('Location: /peetripizza/', true, 302);
    }
    exit;
}
function pp_csrf(): string {
    pp_start();
    if (!isset($_SESSION['pp_csrf'])) $_SESSION['pp_csrf']=bin2hex(random_bytes(32));
    return $_SESSION['pp_csrf'];
}
function pp_csrf_valid(string $token): bool {return hash_equals(pp_csrf(),$token);}
/** v21.0.25: new text into an open and locked file. The old one is not cut before the new one is on the disk; if the disk is
 * full or $new is not text (json_encode gave false), the old content stays and the answer is false. */
function pp_rewrite($h,string|false $new,string $old): bool {
    if($new===false||$new==='')return false;
    rewind($h);$ok=@fwrite($h,$new)===strlen($new)&&fflush($h);
    if($ok)return ftruncate($h,strlen($new));
    rewind($h);@fwrite($h,$old);fflush($h);ftruncate($h,strlen($old));return false;
}
function pp_limit_attempts(): bool {
    $ip=$_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key=hash('sha256','peetri-login:'.$ip);
    $file=sys_get_temp_dir().'/pp-login-'.$key.'.json';
    $h=@fopen($file,'c+');
    if (!$h) return false;
    if (!flock($h,LOCK_EX)) {fclose($h);return false;}
    $data=json_decode(stream_get_contents($h),true);
    if (!is_array($data) || time()-(int)($data['start']??0)>900) $data=['start'=>time(),'count'=>0];
    $allowed=(int)$data['count']<8;
    if ($allowed) $data['count']++;
    rewind($h);ftruncate($h,0);fwrite($h,json_encode($data));fflush($h);flock($h,LOCK_UN);fclose($h);
    return $allowed;
}

/** v21.0.39: a right password gives its own try back. The 8 tries per 15 min are per internet address, one for all tablets of a pizzeria:
 *  after 8 good logins the ninth tablet heard «Liiga palju katseid». Wrong passwords count as before. */
function pp_limit_giveback(): void {
    $file=sys_get_temp_dir().'/pp-login-'.hash('sha256','peetri-login:'.($_SERVER['REMOTE_ADDR']??'unknown')).'.json';
    $h=@fopen($file,'c+');if(!$h)return;
    if(flock($h,LOCK_EX)){
        $old=(string)stream_get_contents($h);$d=json_decode($old,true);
        if(is_array($d)&&(int)($d['count']??0)>0){$d['count']=(int)$d['count']-1;pp_rewrite($h,json_encode($d),$old);}
        flock($h,LOCK_UN);
    }
    fclose($h);
}

function pp_locations(): array {
    $file=dirname(__DIR__,3).'/peetri_locations.php';
    $items=is_file($file)?require $file:[['id'=>65,'name'=>'Kose']];
    if(!is_array($items))return [];
    $safe=[];
    foreach($items as $item){
        if(!is_array($item))continue;
        $id=filter_var($item['id']??null,FILTER_VALIDATE_INT);
        $name=$item['name']??null;
        if($id&&$id>0&&is_string($name)&&$name!==''&&(function_exists('mb_strlen')?mb_strlen($name,'UTF-8'):strlen($name))<100)$safe[]=['id'=>$id,'name'=>$name];
    }
    // v18.46: pizzerias the owner added / hid / renamed in Omaniku keskus (private_data/owner-locations-v1847.json)
    return function_exists('pp1847_apply_overrides')?pp1847_apply_overrides($safe):$safe;
}
function pp_upstream_login(int $id,string $password): ?string {
    // v17.5: remember WHY a login failed (wrong password vs. peetripizza.ee unreachable) for a clearer message.
    $GLOBALS['pp_login_fail']='network';
    if(!function_exists('curl_init'))return null;
    $h=curl_init(pp19900_site_url($id).'/api/pizzeria-login');
    curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['pizzeriaId'=>(string)pp19900_site_id($id),'password'=>$password]),CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $body=curl_exec($h);$status=curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);curl_close($h);
    if(!$err&&in_array($status,[400,401,403,404,422],true))$GLOBALS['pp_login_fail']='denied';
    if($err||$status!==200||!is_string($body)||strlen($body)>8192)return null;
    $GLOBALS['pp_login_fail']='denied';
    $result=json_decode($body,true);
    if(!is_array($result)||($result['success']??false)!==true)return null;
    $token=$result['sessionId']??null;
    return is_string($token)&&strlen($token)>=12&&strlen($token)<=512?$token:null;
}
require_once __DIR__.'/remember-v1846.php';
require_once __DIR__.'/owner-v1847.php';

/** v19.65: append one line to a private journal and keep only the newest lines (the four LIVE/status audit
 *  journals used to grow forever). Trims only when the file passes $maxBytes, so normal writes stay one append. */
function pp_log_append(string $file,string $line,int $keep=2000,int $maxBytes=524288): void {
    @file_put_contents($file,$line.PHP_EOL,FILE_APPEND|LOCK_EX);
    @chmod($file,0600);
    clearstatcache(true,$file);
    if((int)@filesize($file)<=$maxBytes)return;
    $h=@fopen($file,'c+');if(!$h)return;
    if(flock($h,LOCK_EX)){
        $old=stream_get_contents($h);
        $lines=is_string($old)&&$old!==''?explode("\n",trim($old)):[];
        $lines=array_slice($lines,-$keep);
        rewind($h);ftruncate($h,0);fwrite($h,implode("\n",$lines)."\n");fflush($h);flock($h,LOCK_UN);
    }
    fclose($h);
}
