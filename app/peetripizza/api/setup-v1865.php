<?php
/*
 * Peetri Pizza v18.65 — «Uue punkti seadistus»: the point's own ticks (logged-in kitchen of that pizzeria only).
 * GET  → readiness of this pizzeria (auth/setup-v1865.php).
 * POST (CSRF) {action}: home | sound | noprinter | printer (undo «Printerit pole») | test {job} (the TESTPRINT just queued).
 * Times only. No order data, nothing sent to peetripizza.ee.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/setup-v1865.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp1865_reply(int $code,array $body): never {http_response_code($code);echo json_encode($body,JSON_UNESCAPED_UNICODE);exit;}
pp_require_login();
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1865_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='POST'){
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1865_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    session_write_close();
    if((int)($_SERVER['CONTENT_LENGTH']??0)>2048)pp1865_reply(413,['ok'=>false,'error'=>'too_large']);
    $in=json_decode((string)file_get_contents('php://input'),true);if(!is_array($in))$in=[];
    $a=(string)($in['action']??'');
    $lock=@fopen(pp1865_dir().'/setup-'.$id.'.lock','c');
    if(!$lock||!flock($lock,LOCK_EX))pp1865_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
    $s=pp1865_read($id);$now=time();
    if($a==='home'){if(!isset($s['home']))$s['home']=$now;}
    elseif($a==='sound')$s['sound']=$now;
    elseif($a==='noprinter')$s['noprinter']=$now;
    elseif($a==='printer')unset($s['noprinter']);
    elseif($a==='test'){
        $j=(string)($in['job']??'');
        if(!preg_match('/^[a-f0-9]{16}$/D',$j))pp1865_reply(422,['ok'=>false,'error'=>'invalid_job']);
        $s['test_job']=$j;unset($s['test']);
    }
    else pp1865_reply(422,['ok'=>false,'error'=>'invalid_action']);
    if(!pp1865_save($id,$s))pp1865_reply(503,['ok'=>false,'error'=>'storage_write_failed']);
    flock($lock,LOCK_UN);fclose($lock);
}elseif($method!=='GET')pp1865_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
else session_write_close();
pp1865_reply(200,['ok'=>true]+pp1865_status($id,true));
