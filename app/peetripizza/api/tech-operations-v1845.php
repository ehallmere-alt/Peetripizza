<?php
declare(strict_types=1);
/* Peetri Pizza v18.45 — read-only operations reconciliation for the three kitchen tablets. */
require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';
pp_require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function pp1845_reply(int $status,array $body): never {
    http_response_code($status);
    echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function pp1845_read_json(string $file,string $lockFile,int $maxBytes): ?array {
    $lock=null;
    if(is_file($lockFile)){
        $lock=@fopen($lockFile,'r');
        if($lock&&!@flock($lock,LOCK_SH)){fclose($lock);$lock=null;}
    }
    try {
        if(!is_file($file))return [];
        $raw=@file_get_contents($file);
        if(!is_string($raw)||strlen($raw)>$maxBytes)return null;
        $data=json_decode($raw,true);
        return is_array($data)?$data:null;
    } finally {
        if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
    }
}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')pp1845_reply(405,['ok'=>false,'error'=>'method_not_allowed']);
$loc=$_SESSION['pp_pizzeria']??null;
$pid=is_array($loc)?(int)($loc['id']??0):0;
if($pid<1)pp1845_reply(403,['ok'=>false,'error'=>'pizzeria_required']);
session_write_close();
$dir=pp1843_dir();
$doughData=pp1845_read_json($dir.'/dough-'.$pid.'.json',$dir.'/dough-'.$pid.'.lock',2500000);
$bonusData=pp1845_read_json($dir.'/bonus-operations-'.$pid.'.json',$dir.'/bonus-operations-'.$pid.'.lock',1000000);
if($doughData===null||$bonusData===null)pp1845_reply(503,['ok'=>false,'error'=>'storage_invalid']);
$doughItems=[];$doughCounts=['sending'=>0,'unknown'=>0];
foreach($doughData as $row){
    if(!is_array($row))continue;
    $state=(string)($row['site_status']??'');
    if(!in_array($state,['sending','unknown'],true))continue;
    ++$doughCounts[$state];
    $doughItems[]=['order'=>substr((string)($row['id']??''),0,6),'state'=>$state,
        'at'=>(string)($row['site_attempt_started_at']??$row['site_sent_at']??'')];
}
usort($doughItems,static fn($a,$b)=>strcmp($b['at'],$a['at']));
$doughItems=array_slice($doughItems,0,15);
$ops=is_array($bonusData['operations']??null)?$bonusData['operations']:[];
$bonusCounts=['complete'=>0,'pending'=>0,'unknown'=>0];$bonusItems=[];
foreach($ops as $hash=>$op){
    if(!is_array($op))continue;
    $state=(string)($op['state']??'pending');
    if(!isset($bonusCounts[$state]))continue;
    ++$bonusCounts[$state];
    if($state==='pending'||$state==='unknown'){
        $bonusItems[]=['operation'=>substr((string)$hash,0,12),'state'=>$state,
            'at'=>(string)($op['at']??''),'http'=>isset($op['http'])?(int)$op['http']:null];
    }
}
usort($bonusItems,static fn($a,$b)=>strcmp($b['at'],$a['at']));
$bonusItems=array_slice($bonusItems,0,15);
$switches=pp1843_switches($pid);
$needsReview=$doughCounts['sending']+$doughCounts['unknown']+$bonusCounts['pending']+$bonusCounts['unknown'];
pp1845_reply(200,[
    'ok'=>true,
    'dough'=>['enabled'=>$switches['dough'],'sending'=>$doughCounts['sending'],'unknown'=>$doughCounts['unknown'],'items'=>$doughItems],
    'bonus'=>['enabled'=>$switches['bonus'],'complete'=>$bonusCounts['complete'],'pending'=>$bonusCounts['pending'],'unknown'=>$bonusCounts['unknown'],'items'=>$bonusItems],
    'needs_manual_review'=>$needsReview,
    'policy'=>['automatic_retry'=>false,'automatic_reset'=>false,'manual_reconciliation_required'=>$needsReview>0]
]);
