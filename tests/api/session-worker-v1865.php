<?php
// Test helper (18.65): like session-worker.php, but the pizzeria id/name and the owner flag are arguments.
// php session-worker-v1865.php <bootstrap.php> <pizzeria id> <name> [owner]
declare(strict_types=1);
require $argv[1];
pp_start();
$_SESSION['pp_staff']='isolated-ci-test';
$_SESSION['pp_pizzeria']=['id'=>(int)($argv[2]??65),'name'=>(string)($argv[3]??'Kose')];
$_SESSION['pp_upstream_session']='mock-pizzeria-session-123';
$_SESSION['pp_csrf']=bin2hex(random_bytes(32));
$_SESSION['pp_logged_in']=time();
$_SESSION['pp_last_seen']=time();
if(($argv[4]??'')==='owner')$_SESSION['pp_owner_at']=time();
$out=['id'=>session_id(),'csrf'=>$_SESSION['pp_csrf']];
session_write_close();
echo json_encode($out,JSON_THROW_ON_ERROR);
