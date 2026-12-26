<?php
declare(strict_types=1);
/*
 * v20.46 (owner 26.12, item 137): stars and one word from the customer's status page (t.php), after the order was handed over.
 * POST t=<token of the SMS link>, n=1…5, w=<key of a ready word or ''>. The link is the permission: 24 hours, one order, one answer
 * (a new tap changes it). No free text, no name, no IP address. Kept in our own private_data; nothing goes to peetripizza.ee.
 */
require_once __DIR__.'/tracking-store.php';
require_once dirname(__DIR__).'/auth/order-rating-v204300.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private, max-age=0');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
function rateReply(int $status,array $payload): never {http_response_code($status);echo json_encode($payload);exit;}
if(($_SERVER['REQUEST_METHOD']??'')!=='POST')rateReply(405,['ok'=>false,'error'=>'method_not_allowed']);
$token=$_POST['t']??'';$n=$_POST['n']??'';$w=$_POST['w']??'';
if(!is_string($token)||!preg_match('/^([1-9][0-9]{0,6})\.[A-HJ-NP-Za-km-z2-9]{12}$/D',$token,$m))rateReply(404,['ok'=>false,'error'=>'not_found']);
if(!is_string($n)||!preg_match('/^[1-5]$/D',$n)||!is_string($w)||($w!==''&&!isset(PP204300_WORDS[$w])))rateReply(400,['ok'=>false,'error'=>'bad_answer']);
$tenant=(int)$m[1];
if(!is_file(pp155_dir().'/tracking-links-'.$tenant.'.json'))rateReply(404,['ok'=>false,'error'=>'not_found']);
try{
    $hash=hash('sha256',$token);
    $rec=pp155_locked($tenant,'tracking-links',false,static fn($d)=>$d)['links'][$hash]??null;
    if(!is_array($rec)||empty($rec['sms'])||(int)($rec['expires']??0)<=time())rateReply(404,['ok'=>false,'error'=>'not_found']);
    $pickup=pp155_read_json(pp155_dir().'/pickup-'.$tenant.'.json',4000000);
    if(empty($pickup['live:'.(string)($rec['order_id']??'')]['handed_at']))rateReply(409,['ok'=>false,'error'=>'not_yet']);
    pp204300_save($tenant,$hash,(int)$n,$w,(string)($rec['n']??''),time());
    rateReply(200,['ok'=>true]);
}catch(Throwable $e){rateReply(503,['ok'=>false,'error'=>'temporarily_unavailable']);}
