<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.40 — a fresh form token for a kitchen page that is open longer than its login. A remembered tablet logs in again
 * quietly, but the open page kept the old token and every button answered «invalid_csrf» until the page was opened again.
 * GET, own pizzeria only, same site only (SameSite=Strict cookie, no CORS). The page uses it only when the pizzeria is still the same. */
require_once dirname(__DIR__).'/auth/bootstrap.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'||!in_array($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin',['same-origin','none'],true)){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'refused']);exit;}
echo json_encode(['ok'=>true,'id'=>(int)($_SESSION['pp_pizzeria']['id']??0),'csrf'=>pp_csrf()]);
