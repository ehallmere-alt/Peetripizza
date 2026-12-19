<?php
/*
 * Peetri Pizza v19.53 — Gmail → Google Pub/Sub → here (optional, makes complaints arrive at once instead of within a minute).
 * POST from the Pub/Sub push subscription, ?t=<secret shown in Robinsoni OS → Kaebused → Seaded>. The body (mailbox address and
 * a history id) is not stored or logged; it only wakes the same reader the OS page and tools/kaebused.php use.
 * Answers 204 so Pub/Sub does not retry; 404 for anything else.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/os-kaebused-v19530.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$t=$_GET['t']??'';$want=pp19530_auth()['push'];
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||!is_string($t)||$want===''||!hash_equals($want,$t)||(int)($_SERVER['CONTENT_LENGTH']??0)>65536){http_response_code(404);exit;}
http_response_code(204);
if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
pp19530_poll(true);
