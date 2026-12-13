<?php
/**
 * v18.81 Robinsoni OS → kitchen: the owner's notice (Teadaanne) and open tasks (Ülesanded) for THIS pizzeria.
 * GET  -> {notice:{id,t}|null, tasks:[{id,t,due}]}
 * POST {action:'seen', id} (notice «Selge») | {action:'done', id} (task «Tehtud»). X-CSRF-Token like the other kitchen calls.
 * Only our private_data. Nothing goes to peetripizza.ee. No customer data.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/owner-more-v1881.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
function pp1881m_reply(int $code,array $body): never {http_response_code($code);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
$who=is_string($_SESSION['pp_staff']??null)?(string)$_SESSION['pp_staff']:'Köök';
if($id<1)pp1881m_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='POST'){
    if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1881m_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
    if((int)($_SERVER['CONTENT_LENGTH']??0)>2048)pp1881m_reply(413,['ok'=>false,'error'=>'body_too_large']);
    session_write_close();
    $b=json_decode((string)file_get_contents('php://input'),true);
    $a=is_array($b)?($b['action']??''):'';$x=is_array($b)&&is_string($b['id']??null)?$b['id']:'';
    if(!preg_match('/^[a-f0-9]{8,16}$/D',$x)||!in_array($a,['seen','done'],true))pp1881m_reply(422,['ok'=>false,'error'=>'invalid_input']);
    if($a==='seen'){pp1881m_notice_seen($id,$x);pp1881m_reply(200,['ok'=>true]);}
    $ok=pp1881m_task_done($id,$x,$who);pp1881m_reply($ok?200:404,['ok'=>$ok]);
}
if($method!=='GET')pp1881m_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
session_write_close();
$n=pp1881m_notice();
$notice=$n&&pp1881m_for($n['to'],$id)&&!isset($n['seen'][(string)$id])?['id'=>$n['id'],'t'=>$n['t'],'at'=>$n['at']]:null;
pp1881m_reply(200,['ok'=>true,'notice'=>$notice,'tasks'=>array_map(static fn($t)=>['id'=>$t['id'],'t'=>$t['t'],'due'=>$t['due']],pp1881m_tasks_for($id))]);
