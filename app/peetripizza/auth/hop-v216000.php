<?php
declare(strict_types=1);
/*
 * 21.0.60 (owner 01.01.2027 «Мне че теперь постоянно заходить?»): a remembered phone was asked for the password.
 * The login cookies are SameSite=Strict: when the address is opened from a chat, a mail or another app, the browser does not send them,
 * so a remembered device looked unknown, and the login page even put a new empty session over the living one.
 * Now such a first request gets an empty page that opens the same address itself: that step is ours, the cookies come along.
 * Only for a page opened from outside (Sec-Fetch-Site) without any login cookie, before the session starts, once (_k). Cookies stay Strict.
 */
function pp216000_hop(array $cookies,array $server,array $get,array $jar): string {
    if(($server['REQUEST_METHOD']??'GET')!=='GET'||isset($get['_k']))return '';
    foreach($cookies as $c)if(isset($jar[$c]))return '';
    if(!in_array($server['HTTP_SEC_FETCH_SITE']??'',['none','cross-site','same-site'],true)||($server['HTTP_SEC_FETCH_MODE']??'')!=='navigate')return '';
    $q=[];parse_str((string)($server['QUERY_STRING']??''),$q);
    return './?'.http_build_query($q+['_k'=>'1']);
}
function pp216000_go(string ...$cookies): void {
    $u=pp216000_hop($cookies,$_SERVER,$_GET,$_COOKIE);if($u==='')return;
    header('Cache-Control: no-store, private');header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">'
        .'<meta http-equiv="refresh" content="0;url='.htmlspecialchars($u,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'"><title>Avan…</title></head><body></body></html>';
    exit;
}
