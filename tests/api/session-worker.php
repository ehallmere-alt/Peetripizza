<?php
declare(strict_types=1);
require $argv[1];
pp_start();
$_SESSION['pp_staff']='isolated-ci-test';
$_SESSION['pp_pizzeria']=['id'=>65,'name'=>'Kose'];
$_SESSION['pp_upstream_session']='mock-pizzeria-session-123';
$_SESSION['pp_bonus_session']='mock-bonus-session';
$_SESSION['pp_csrf']=bin2hex(random_bytes(32));
$_SESSION['pp_logged_in']=time();
$_SESSION['pp_last_seen']=time();
$out=['id'=>session_id(),'csrf'=>$_SESSION['pp_csrf']];
session_write_close();
echo json_encode($out,JSON_THROW_ON_ERROR);
