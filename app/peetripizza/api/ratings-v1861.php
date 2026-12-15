<?php
/**
 * v18.61 — customer stars and reviews for the kitchen's Statistika (owner 08.12: «добавь отзывы и оценки в статистику»).
 * GET ?period=today|yesterday|7d|month|lastmonth → {ok, stars:{n,avg,taste,service,process,dist}|null, reviews:[{d,at,n,avg,t,s,p,c,w,o}]}
 * v19.5 (owner 15.12 «не видно какой клиент и что написал»): w = customer's first name (kitchen is logged in; also filled
 * from our own Valmis store for ratings saved before 18.95), o = what was ordered (short product names, from the same store).
 * Only this pizzeria (session). Numbers and the customer's own review words from peetripizza.ee, the order number, the day.
 * First name only; no phones or addresses. Read-only; the file is filled by api/live.php. Nothing is sent to peetripizza.ee.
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
    'lastmonth'=>[$t->modify('first day of last month'),$t->modify('first day of this month')],
    'today'=>[$t,$t->modify('+1 day')],
    default=>pp1861r_reply(422,['ok'=>false,'error'=>'invalid_period']),
};
$r=pp1861_ratings($id);
$reviews=pp1861_reviews($r,$from->format($f),$to->format($f),20);
// v19.5: name and order from our handed-over store (api/handed-v1868.php), matched by order number. Read-only.
$hf=dirname(__DIR__).'/private_data/handed-'.$id.'.json';$byNo=[];
if($reviews&&is_file($hf)&&@filesize($hf)<8000000){$h=json_decode((string)@file_get_contents($hf),true);
    if(is_array($h))foreach($h as $row)if(is_array($row)&&($no=(string)($row['number']??''))!=='')$byNo[$no]=$row;}
$short=static function(string $n):string{$n=trim(preg_replace('/\s+/u',' ',$n)??'');$n=preg_split('/\s*(?:\(|\+|, |\||\n| - | – )/u',$n)[0]??$n;return mb_substr(trim($n),0,32,'UTF-8');};
foreach($reviews as &$rv){
    $row=$rv['n']!==''?($byNo[$rv['n']]??null):null;$rv['o']=[];
    if(!is_array($row))continue;
    if($rv['w']==='')$rv['w']=pp1895_first_name((string)($row['name']??''));
    $seen=[];foreach(is_array($row['items']??null)?$row['items']:[] as $it){if(!is_array($it))continue;$nm=$short((string)($it[0]??''));if($nm==='')continue;
        $seen[$nm]=($seen[$nm]??0)+max(1,(int)($it[1]??1));}
    foreach(array_slice($seen,0,5,true) as $nm=>$q)$rv['o'][]=($q>1?$q.'× ':'').$nm;
}
unset($rv);
pp1861r_reply(200,['ok'=>true,'period'=>$period,'stars'=>pp1861_stars($r,$from->format($f),$to->format($f)),
    'reviews'=>$reviews,'since'=>$r?min(array_map(static fn($x)=>(string)($x['d']??'9'),$r)):null]);
