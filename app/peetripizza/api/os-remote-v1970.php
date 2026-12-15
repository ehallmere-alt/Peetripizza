<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.7 — the kitchen tablet picks up what the owner pressed in Robinsoni OS → Pitseeriad
 * (auth/os-remote-v1970.php). POST {} with X-CSRF-Token from a logged-in kitchen, every 30 s (assets/os-remote-v1970.js).
 *  - Ooteaeg: saved like api/wait-time.php (a person chose it, so AUTO goes off) and sent to peetripizza.ee only through
 *    the existing «Ooteaeg saidile» switch (api/official-wait-v1852.php).
 *  - Proovitšekk: handed to ONE tablet (the first that asks); that tablet puts a test ticket in the normal print queue.
 *  - Värskenda: every tablet gets the same code and reloads once (the tablet remembers the code).
 * KINNI / Ava go through api/schedule-v1898.php, not here.
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/os-remote-v1970.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1970_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')pp1970_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1970_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1970_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$token=$_SESSION['pp_upstream_session']??null;$token=is_string($token)?$token:null;
session_write_close();
$now=time();$wait=null;$test=false;$reload=null;
pp1970_update($id,static function(array $j)use($now,&$wait,&$test,&$reload){
    $ch=false;
    if(is_array($j['wait']??null)){if($now-(int)($j['wait']['at']??0)<=1800)$wait=(int)($j['wait']['m']??0);unset($j['wait']);$ch=true;}
    if(is_array($j['test']??null)){if($now-(int)($j['test']['at']??0)<=900)$test=true;unset($j['test']);$j['done']['test']=$now;$ch=true;}
    if(is_array($j['reload']??null)&&$now-(int)($j['reload']['at']??0)<=600){$reload=(string)($j['reload']['n']??'');if(empty($j['done']['reload'])||(int)$j['done']['reload']<(int)$j['reload']['at']){$j['done']['reload']=$now;$ch=true;}}
    return $ch?$j:null;
});
if($wait!==null&&in_array($wait,PP1970_WAITS,true)){
    $dir=pp1970_dir();$file=$dir.'/wait-'.$id.'.json';$lock=@fopen($dir.'/wait-'.$id.'.lock','c');
    if($lock&&flock($lock,LOCK_EX)){
        $rec=['minutes'=>$wait,'updated_at'=>date(DATE_ATOM),'auto'=>false,'by'=>'os'];$tmp=@tempnam($dir,'wait-tmp-');
        if($tmp&&@file_put_contents($tmp,json_encode($rec,JSON_UNESCAPED_UNICODE))!==false&&@rename($tmp,$file))@chmod($file,0600);elseif($tmp)@unlink($tmp);
        flock($lock,LOCK_UN);
    }
    require_once __DIR__.'/official-wait-v1852.php';
    $site=pp1852_push_wait($id,$wait,$token);
    pp1970_update($id,static function(array $j)use($now,$site){$j['done']['wait']=$now;$j['res']['wait']=$site;return $j;});
}
pp1970_reply(200,['ok'=>true,'wait'=>$wait,'test'=>$test,'reload'=>$reload!==''?$reload:null]);
