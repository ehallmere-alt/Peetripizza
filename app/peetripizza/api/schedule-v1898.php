<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.98 — the kitchen tablet's minute tick for the Robinsoni OS opening-hours schedule
 * (auth/schedule-v1898.php). POST {} with X-CSRF-Token from a logged-in kitchen.
 * Puts the pizzeria KINNI / back open on peetripizza.ee only when the schedule's wanted state changes,
 * only while the «Pitseeria kodulehel» switch is ON, and journals every real attempt in the site journal.
 * Several tablets of one pizzeria: the state file is locked, so only one of them acts.
 */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
require_once dirname(__DIR__).'/auth/schedule-v1898.php';
require_once dirname(__DIR__).'/auth/os-remote-v1970.php';
require_once dirname(__DIR__).'/auth/schedule-tick-v19860.php'; // v19.86: the tick itself (also used by «OS saadab ise»)
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1898_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE);exit;}

if(($_SERVER['REQUEST_METHOD']??'')!=='POST')pp1898_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
if(!pp_csrf_valid((string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))pp1898_reply(403,['ok'=>false,'error'=>'invalid_csrf']);
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1898_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
$token=$_SESSION['pp_upstream_session']??null;$token=is_string($token)&&strlen($token)>=12?$token:'';
session_write_close();
[$c98,$b98]=pp1898_tick($id,$token);
// v19.86: any kitchen tablet's minute tick also lets «OS saadab ise» run for pizzerias with that switch ON (≤ 1×/min for all).
// The answer goes to this tablet first, the rest happens after it.
http_response_code($c98);echo json_encode($b98,JSON_UNESCAPED_UNICODE);
if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();
try{require_once dirname(__DIR__).'/auth/os-site-v19860.php';pp19860_background(pp19860_all_on());}catch(Throwable $e){}
exit;
