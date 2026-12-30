<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/kirjuta-v214200.php'; // v21.0.46
/* Peetri Pizza v19.36 — owner 17.12 «отключаю, он всё равно появляется»: a Tooted «Otsas» mark lived only on the device
 * that made it (localStorage), so the other tablet / phone of the same pizzeria still showed the product. Now the marks of
 * a pizzeria live here, and every device of it follows them (assets/otsas-sync-v19360.js). Product names only, no customer data.
 * GET  → {ok, known, marks:["<category>|<name>", …]}   (only what is Otsas)
 * POST {changes:[{k:"<category>|<name>", a:true|false}, …]} (X-CSRF-Token) → same answer. */
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp19360o_reply(int $c,array $b): never {http_response_code($c);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp19360o_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';$in=null;
if($method==='POST'){
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp19360o_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>16000)pp19360o_reply(413,['ok'=>false,'error'=>'too_large']);
    $in=json_decode((string)file_get_contents('php://input'),true);
    if(!is_array($in)||!is_array($in['changes']??null))pp19360o_reply(422,['ok'=>false,'error'=>'invalid_body']);
}elseif($method!=='GET')pp19360o_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
session_write_close();
$dir=dirname(__DIR__).'/private_data';
if(!is_dir($dir)&&!@mkdir($dir,0700,true))pp19360o_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
$f=$dir.'/otsas-v19360-'.$id.'.json';
$key=static function(mixed $k):?string{
    if(!is_string($k))return null;$k=trim($k);
    if($k===''||strlen($k)>200||!str_contains($k,'|')||preg_match('/[\x00-\x1f<>]/',$k))return null;return $k;
};
$h=@fopen($f,'c+');if(!$h)pp19360o_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
if(!flock($h,$in?LOCK_EX:LOCK_SH)){fclose($h);pp19360o_reply(503,['ok'=>false,'error'=>'storage_busy']);}
$raw=stream_get_contents($h);$cur=json_decode((string)$raw,true);$known=is_array($cur);
// v21.0.51: a damaged list is put aside, and the tablet is told «not known», so it sends all its marks again (before, everything was on sale again)
$broken=!$known&&trim((string)$raw)!=='';if($broken&&$in){$bad=$f.'.vigane-'.date('Ymd-His');if(@file_put_contents($bad,$raw)!==false)@chmod($bad,0600);}
$marks=$known&&is_array($cur['marks']??null)?$cur['marks']:[];
if($in){
    foreach(array_slice($in['changes'],0,300) as $c){
        if(!is_array($c))continue;$k=$key($c['k']??null);if($k===null||!is_bool($c['a']??null))continue;
        if($c['a'])unset($marks[$k]);else $marks[$k]=time();
    }
    if(count($marks)>600)$marks=array_slice($marks,-600,null,true);
    if(!pp214200_put($h,json_encode(['marks'=>$marks,'at'=>time()],JSON_UNESCAPED_UNICODE)))pp19360o_reply(503,['ok'=>false,'error'=>'storage_write_failed']);$known=!$broken;
}
flock($h,LOCK_UN);fclose($h);@chmod($f,0600);
pp19360o_reply(200,['ok'=>true,'known'=>$known,'marks'=>array_keys($marks)]);
