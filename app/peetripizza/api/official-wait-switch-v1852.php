<?php
/**
 * v18.52 — the per-pizzeria switch "Ooteaeg saidile" (Halduskeskus → Peetri Pizza sait).
 * GET → {ok, on}; POST {on:bool} with X-CSRF-Token → {ok, on}. Writes only our own private_data switch file.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp1852s_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE);exit;}
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1852s_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$m=$_SERVER['REQUEST_METHOD']??'GET';
if($m==='GET')pp1852s_reply(200,['ok'=>true,'on'=>pp1843_switches($id)['wait']]);
if($m!=='POST')pp1852s_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1852s_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
if((int)($_SERVER['CONTENT_LENGTH']??0)>256)pp1852s_reply(413,['ok'=>false,'error'=>'too_large']);
$in=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($in)||!is_bool($in['on']??null))pp1852s_reply(422,['ok'=>false,'error'=>'invalid_body']);
session_write_close();
if(!pp1843_set_switch($id,'wait',$in['on']))pp1852s_reply(503,['ok'=>false,'error'=>'storage_unavailable']);
pp1852s_reply(200,['ok'=>true,'on'=>pp1843_switches($id)['wait']]);
