<?php
/**
 * v18.61 — customer stars and reviews for the kitchen's Statistika (owner 08.12: «добавь отзывы и оценки в статистику»).
 * GET ?period=today|yesterday|7d|month → {ok, stars:{n,avg,taste,service,process,dist}|null, reviews:[{d,at,n,avg,t,s,p,c}]}
 * Only this pizzeria (session). Numbers and the customer's own review words from peetripizza.ee, the order number, the day.
 * No names, phones or addresses. Read-only; the file is filled by api/live.php. Nothing is sent to peetripizza.ee.
 */
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/owner-v1861.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1861r_reply(int $code,array $b): never {http_response_code($code);echo json_encode($b,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp1861r_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$loc=$_SESSION['pp_pizzeria']??null;$id=is_array($loc)?(int)($loc['id']??0):0;
if($id<1)pp1861r_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
session_write_close();
$period=(string)($_GET['period']??'today');
$tz=new DateTimeZone('Europe/Tallinn');$t=(new DateTimeImmutable('now',$tz))->setTime(0,0);$f='Y-m-d';
[$from,$to]=match($period){
    'yesterday'=>[$t->modify('-1 day'),$t],
    '7d'=>[$t->modify('-6 days'),$t->modify('+1 day')],
    'month'=>[$t->modify('first day of this month'),$t->modify('+1 day')],
    'today'=>[$t,$t->modify('+1 day')],
    default=>pp1861r_reply(422,['ok'=>false,'error'=>'invalid_period']),
};
$r=pp1861_ratings($id);
pp1861r_reply(200,['ok'=>true,'period'=>$period,'stars'=>pp1861_stars($r,$from->format($f),$to->format($f)),
    'reviews'=>pp1861_reviews($r,$from->format($f),$to->format($f),12),'since'=>$r?min(array_map(static fn($x)=>(string)($x['d']??'9'),$r)):null]);
