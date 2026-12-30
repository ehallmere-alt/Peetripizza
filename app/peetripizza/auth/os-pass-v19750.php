<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.75 — Robinsoni OS reads every pizzeria's orders from peetripizza.ee by itself, also when the
 * pizzeria is closed and no tablet has been on for days (owner 23.12: «чтобы они всегда показывали сумму и работали
 * даже когда точки закрыты», then chose «Да, пароль в зашифрованном виде»).
 *
 * Until now the server read the site only with the login a kitchen tablet left behind (auth/os-feed-v1901.php); when
 * that login expired, the pizzeria went silent until a tablet logged in again. Now the owner can type the pizzeria's
 * password once in Robinsoni OS → Pitseeriad → <pizzeria> → «OS loeb ise». The server keeps it ONLY encrypted with the
 * vault key (pp19710_seal, outside the web folder) and uses it for one thing: POST /api/pizzeria-login, then the same
 * read-only GET /api/orders as before. Nothing is ever written to peetripizza.ee.
 *  - No vault key → nothing is saved (never a plain password on disk).
 *  - At most one login per pizzeria per 15 min, at most 3 logins per OS refresh.
 *  - The site says «wrong password» → the password is marked bad and never tried again until the owner types it anew
 *    (so we can never lock the pizzeria with our own tries).
 *  - Only the owner (not a Juhataja) can save or delete; the password is never shown back, never logged.
 * File private_data/os-pass-v19750.json: {"<id>":{"p":"pv1:…","saved":ts,"try":ts,"ok":ts,"bad":ts}}
 */
const PP19750_GAP=900;     // seconds between two logins of one pizzeria
const PP19750_PER_RUN=3;   // logins per poll (one OS refresh)

function pp19750_file(): string {return dirname(__DIR__).'/private_data/os-pass-v19750.json';}
function pp19750_all(): array {
    $j=json_decode((string)@file_get_contents(pp19750_file()),true);
    $o=[];if(is_array($j))foreach($j as $k=>$v)if(is_array($v)&&(int)$k>0&&is_string($v['p']??null))$o[(int)$k]=$v;
    return $o;
}
function pp19750_save_all(array $all): bool {
    $dir=dirname(pp19750_file());if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $out=[];foreach($all as $k=>$v)$out[(string)$k]=$v;
    $tmp=pp19750_file().'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode((object)$out),LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);if(!@rename($tmp,pp19750_file())){@unlink($tmp);return false;}
    return true;
}
/** true when a password can be kept at all (vault key present). */
function pp19750_ready(): bool {return function_exists('pp19710_key')&&pp19710_key()!==null;}
/** Save (encrypted). false = no vault key, empty or too long. */
function pp19750_set(int $id,string $password): bool {
    if($id<1||$password===''||strlen($password)>256||!pp19750_ready())return false;
    $sealed=pp19710_seal($password);if(!pp19710_sealed($sealed))return false; // never plain
    return pp214700_locked(pp19750_file(),static function()use($id,$sealed):bool{ // v21.0.48
        if(!pp214700_aside(pp19750_file()))return false;
        $all=pp19750_all();$all[$id]=['p'=>$sealed,'saved'=>time()];return pp19750_save_all($all);});
}
function pp19750_del(int $id): bool {return pp214700_locked(pp19750_file(),static function()use($id):bool{$all=pp19750_all();if(!isset($all[$id]))return true;unset($all[$id]);return pp19750_save_all($all);});}
/** For the page: 'none' | 'wait' (saved, not used yet) | 'ok' | 'bad' (site said wrong password) | 'net' (site did not answer). */
function pp19750_status(int $id): array {
    $r=pp19750_all()[$id]??null;if(!$r)return ['s'=>'none','at'=>0];
    if(!empty($r['bad']))return ['s'=>'bad','at'=>(int)$r['bad']];
    if(!empty($r['ok']))return ['s'=>'ok','at'=>(int)$r['ok']];
    if(!empty($r['net']))return ['s'=>'net','at'=>(int)$r['net']];
    return ['s'=>'wait','at'=>(int)($r['saved']??0)];
}
function pp19750_has(int $id): bool {$r=pp19750_all()[$id]??null;return is_array($r)&&empty($r['bad']);}
/**
 * Called by pp1901_poll() for pizzerias whose kept site login is missing or expired. Logs in with the saved password
 * and keeps the new login for the read. Returns the pizzeria ids that got a fresh login.
 * @param int[] $ids
 */
function pp19750_relogin(array $ids): array {
    if(!$ids||!function_exists('pp_upstream_login')||!function_exists('pp1901_remember'))return [];
    $all=pp19750_all();$now=time();$done=[];$tries=0;$changed=false;
    foreach($ids as $id){$id=(int)$id;$r=$all[$id]??null;
        if(!is_array($r)||!empty($r['bad'])||$now-(int)($r['try']??0)<PP19750_GAP)continue;
        if($tries>=PP19750_PER_RUN)break;
        $pw=pp19710_open((string)$r['p']);
        if($pw===''){$r['bad']=$now;$all[$id]=$r;$changed=true;continue;} // key changed: type it again
        $tries++;$r['try']=$now;
        $token=pp_upstream_login($id,$pw);$pw='';
        if($token!==null){$r['ok']=$now;unset($r['net']);pp1901_remember($id,$token);$done[]=$id;}
        elseif(($GLOBALS['pp_login_fail']??'')==='denied'){$r['bad']=$now;unset($r['ok']);}
        else $r['net']=$now;
        $all[$id]=$r;$changed=true;
    }
    if($changed){
        // another request may have saved or deleted a password meanwhile: merge only our own fields
        pp214700_locked(pp19750_file(),static function()use($all):void{$fresh=pp19750_all();if(!$fresh)return;
        foreach($all as $id=>$r)if(isset($fresh[$id])&&hash_equals((string)$fresh[$id]['p'],(string)$r['p']))$fresh[$id]=$r;
        pp19750_save_all($fresh);});
    }
    return $done;
}
