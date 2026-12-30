<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.46
/*
 * Peetri Pizza v20.48 (167, owner 26.12) — a new kitchen tablet logs in by scanning a QR code instead of typing the password.
 * Robinsoni OS → Pitseeriad → <pizzeria> → Tahvel → «Uus tahvel QR-iga» (owner only). The code opens /peetripizza/tahvel.php.
 *  - The code is 32 random bytes, works once and for 10 minutes; a new code cancels the old one of that pizzeria.
 *  - The server keeps only its hash. The pizzeria's password is never in the code, on the page or in a log: the server opens
 *    the encrypted one saved under «OS loeb ise» (os-pass-v19750.php) and logs in exactly like the login form does.
 *  - Opening the link does nothing by itself (link previews!): the person presses «Logi sisse» (POST with CSRF).
 * File private_data/tahvel-qr-v204800.json: {"<id>":{"h":"sha256","exp":ts,"used":ts}}
 */
const PP204800_QR_TTL=600;

function pp204800_qr_file(): string {return dirname(__DIR__).'/private_data/tahvel-qr-v204800.json';}
/** Read and change under one lock. $f gets the array, returns [new array or null = no write, result]. */
function pp204800_qr_locked(callable $f): mixed {
    $d=dirname(pp204800_qr_file());if(!is_dir($d)&&!@mkdir($d,0700,true))return null;
    $h=@fopen(pp204800_qr_file(),'c+');if(!$h)return null;
    if(!flock($h,LOCK_EX)){fclose($h);return null;}
    $j=json_decode((string)stream_get_contents($h),true);if(!is_array($j))$j=[];
    [$new,$res]=$f($j);
    if($new!==null){pp214200_put($h,json_encode((object)$new));}
    flock($h,LOCK_UN);fclose($h);@chmod(pp204800_qr_file(),0600);
    return $res;
}
function pp204800_qr_ok(string $t): bool {return preg_match('/^[a-f0-9]{64}$/D',$t)===1;}
/** A new code for this pizzeria ('' = could not be saved). */
function pp204800_qr_new(int $id): string {
    $t=bin2hex(random_bytes(32));$now=time();
    $ok=pp204800_qr_locked(static function(array $j)use($id,$t,$now):array{
        $j=array_filter($j,static fn($r)=>is_array($r)&&(int)($r['exp']??0)>$now-3600);
        $j[(string)$id]=['h'=>hash('sha256',$t),'exp'=>$now+PP204800_QR_TTL];return [$j,true];});
    return $ok===true?$t:'';
}
/** The pizzeria of a code that still works, 0 otherwise. */
function pp204800_qr_find(string $t): int {
    if(!pp204800_qr_ok($t))return 0;$h=hash('sha256',$t);
    $j=json_decode((string)@file_get_contents(pp204800_qr_file()),true);
    foreach((array)$j as $id=>$r)if(is_array($r)&&hash_equals((string)($r['h']??''),$h)&&empty($r['used'])&&(int)($r['exp']??0)>time())return (int)$id;
    return 0;
}
/** Uses the code up. Two tablets at once: only the first gets the pizzeria. */
function pp204800_qr_take(string $t): int {
    if(!pp204800_qr_ok($t))return 0;$h=hash('sha256',$t);
    return (int)pp204800_qr_locked(static function(array $j)use($h):array{
        foreach($j as $id=>$r)if(is_array($r)&&hash_equals((string)($r['h']??''),$h)&&empty($r['used'])&&(int)($r['exp']??0)>time()){$j[$id]['used']=time();return [$j,(int)$id];}
        return [null,0];});
}
/** The site did not answer: the same code may be tried again until it runs out. */
function pp204800_qr_back(string $t): void {
    $h=hash('sha256',$t);
    pp204800_qr_locked(static function(array $j)use($h):array{foreach($j as $id=>$r)if(is_array($r)&&hash_equals((string)($r['h']??''),$h))unset($j[$id]['used']);return [$j,true];});
}
/** Logs this browser in to the kitchen. '' = done, else 'code' | 'pass' | 'net'. */
function pp204800_qr_login(string $t): string {
    $id=pp204800_qr_take($t);if($id<1)return 'code';
    $name='';foreach(pp1815_locations() as $l)if((int)$l['id']===$id)$name=(string)$l['name'];
    if($name===''||in_array($id,pp1847_overrides()['hidden'],true))return 'code';
    $r=pp19750_all()[$id]??null;$pw=is_array($r)&&empty($r['bad'])?pp19710_open((string)$r['p']):'';
    if($pw==='')return 'pass';
    $token=pp_upstream_login($id,$pw);
    if($token===null){if(($GLOBALS['pp_login_fail']??'')==='denied')return 'pass';pp204800_qr_back($t);return 'net';}
    session_regenerate_id(true);
    $_SESSION['pp_pizzeria']=['id'=>$id,'name'=>$name];$_SESSION['pp_upstream_session']=$token;
    try{$bs=pp1843_bonus_login($id,$pw);if($bs!==null)$_SESSION['pp_bonus_session']=$bs;else unset($_SESSION['pp_bonus_session']);}catch(Throwable){unset($_SESSION['pp_bonus_session']);}
    $_SESSION['pp_logged_in']=$_SESSION['pp_last_seen']=time();
    pp1846_create($id,$name,$pw);$pw='';
    pp1990_log($id,'login_qr');
    return '';
}

/* ---------- Robinsoni OS ---------- */
/** The owner pressed «Näita QR-koodi»: the code itself lives only in the owner's session, so the page can draw it. */
function pp204800_qr_post(int $id): void {
    $t=pp19750_has($id)?pp204800_qr_new($id):'';
    if($t!=='')$_SESSION['qr48']=['id'=>$id,'t'=>$t,'exp'=>time()+PP204800_QR_TTL];else unset($_SESSION['qr48']);
}
function pp204800_qr_html(int $id,string $hid,int $now,DateTimeZone $tz): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $q=$_SESSION['qr48']??null;$mine=is_array($q)&&(int)($q['id']??0)===$id&&(int)($q['exp']??0)>$now;
    $o='<details class="qr48" id="uus48-'.$id.'"'.($mine?' open':'').'><summary>'.(function_exists('pp209100_ico')?pp209100_ico('qr'):'').'Uus tahvel QR-iga</summary>';
    if(!pp19750_has($id))return $o.'<p class="note70">Kõigepealt salvesta pitseeria parool: ava siin lehel „OS loeb ise”. Siis logib uus tahvel sisse QR-koodiga.</p></details>';
    if($mine&&pp204800_qr_find((string)$q['t'])===$id){
        $url='https://'.preg_replace('/[^A-Za-z0-9.:-]/','',(string)($_SERVER['HTTP_HOST']??'www.crestudio.ee')).'/peetripizza/tahvel.php?k='.$q['t'];
        return $o.'<div class="qb48">'.pp1865_qr_svg($url,'QR uue tahvli jaoks').'<div><p><b>Skaneeri uue tahvli kaameraga.</b></p><p>Kehtib kuni '.$e((new DateTimeImmutable('@'.(int)$q['exp']))->setTimezone($tz)->format('H:i')).', üks kord.</p><p class="note70">Ära saada koodi edasi: kes selle avab, pääseb kööki.</p></div></div>'
            .'<form method="post">'.$hid.'<button type="submit">Tee uus kood</button></form></details>';
    }
    if($mine)return $o.'<p class="note70">Kood on kasutatud, tahvel logis sisse.</p><form method="post">'.$hid.'<button type="submit">Näita uut QR-koodi</button></form></details>';
    return $o.'<p class="note70">Parooli pole vaja tahvlil kirjutada. Kood kehtib 10 minutit ja ühe korra.</p><form method="post">'.$hid.'<button type="submit" class="primary">Näita QR-koodi</button></form></details>';
}
