<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.65 — «Uue punkti seadistus» (owner 07.12: new points are in other cities, set everything up remotely,
 * nobody travels). Shared helpers for seadistus.php (the point), api/setup-v1865.php (the point's buttons) and
 * omanik.php (the owner sees which point is ready).
 *
 * Readiness is read from files the app already writes, so most checks tick by themselves:
 *  - tablet  : a logged-in device of this pizzeria sent a heartbeat (private_data/heartbeat-<id>.json)
 *  - home    : the app was opened from the home-screen icon (assets/setup-mark-v1865.js) or the cook tapped «Lisasin»
 *  - printer : the kitchen PC answers (Chrome kitchen page «station» or the Windows print agent «agent» in
 *              private_data/print-queue-<id>.json), or the point said «Printerit pole»
 *  - test    : a TESTPRINT ticket of this pizzeria came out (job state printed)
 *  - sound   : the cook heard the test sound and tapped «Kuulsin»
 * Our own notes: private_data/setup-<id>.json = {"tablet":ts,"home":ts,"printer":ts,"printer_how":"agent|chrome",
 *  "noprinter":ts,"test_job":"hex16","test":ts,"sound":ts,"done":ts}. Times only. No order data, no customer data.
 * Nothing is sent to peetripizza.ee.
 */

function pp1865_dir(): string {return dirname(__DIR__).'/private_data';}
function pp1865_json(string $f): ?array {
    if(!is_file($f)||@filesize($f)>8000000)return null;
    $j=json_decode((string)@file_get_contents($f),true);
    return is_array($j)?$j:null;
}
function pp1865_read(int $id): array {
    $j=$id>0?pp1865_json(pp1865_dir().'/setup-'.$id.'.json'):null;
    $o=[];
    foreach(['tablet','home','printer','noprinter','test','sound','done'] as $k)if(isset($j[$k])&&is_int($j[$k]))$o[$k]=$j[$k];
    if(isset($j['printer_how'])&&in_array($j['printer_how'],['agent','chrome'],true))$o['printer_how']=$j['printer_how'];
    if(isset($j['test_job'])&&is_string($j['test_job'])&&preg_match('/^[a-f0-9]{16}$/D',$j['test_job']))$o['test_job']=$j['test_job'];
    return $o;
}
function pp1865_save(int $id,array $s): bool {
    if($id<1)return false;
    $d=pp1865_dir();if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $f=$d.'/setup-'.$id.'.json';$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($s),LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);
    if(!@rename($tmp,$f)){@unlink($tmp);return false;}
    return true;
}

/**
 * What is ready for this pizzeria. $persist=true (only from the point's own logged-in calls) remembers ticks that the
 * live files would forget later (heartbeats drop after 7 days, print jobs after 40 min).
 * @return array{steps:array,done:bool,count:int,of:int,printer_ago:?int,printer_how:string,tablets:int,tablet_ago:?int}
 */
function pp1865_status(int $id,bool $persist=false): array {
    $s=pp1865_read($id);$orig=$s;$now=time();$d=pp1865_dir();
    // tablet
    $hb=pp1865_json($d.'/heartbeat-'.$id.'.json')??[];$tabs=0;$last=0;
    foreach($hb as $dev)if(is_array($dev)){$tabs++;$last=max($last,(int)($dev['seen']??0));}
    if($last>0&&!isset($s['tablet']))$s['tablet']=$last;
    // printer
    $pq=pp1865_json($d.'/print-queue-'.$id.'.json')??[];
    $st=is_array($pq['station']??null)&&isset($pq['station']['seen'])?(int)$pq['station']['seen']:0;
    $ag=is_array($pq['agent']??null)&&isset($pq['agent']['seen'])?(int)$pq['agent']['seen']:0;
    $seen=max($st,$ag);
    if($seen>0){$s['printer']=max((int)($s['printer']??0),$seen);$s['printer_how']=$ag>=$st?'agent':'chrome';}
    // test ticket
    if(!isset($s['test'])&&isset($s['test_job']))foreach((array)($pq['jobs']??[]) as $j)
        if(is_array($j)&&($j['id']??'')===$s['test_job']&&($j['state']??'')==='printed'){$s['test']=(int)($j['done_at']??$now);break;}
    $printerOk=isset($s['printer'])||isset($s['noprinter']);
    $steps=[
        'tablet'=>isset($s['tablet']),
        'home'=>isset($s['home']),
        'printer'=>$printerOk,
        'test'=>isset($s['test'])||isset($s['noprinter']),
        'sound'=>isset($s['sound']),
    ];
    $count=count(array_filter($steps));$done=$count===count($steps);
    if($done&&!isset($s['done']))$s['done']=$now;
    if($persist&&$s!==$orig)pp1865_save($id,$s);
    return ['steps'=>$steps,'done'=>$done,'count'=>$count,'of'=>count($steps),'noprinter'=>isset($s['noprinter']),
        'printer_ago'=>$seen>0?max(0,$now-$seen):null,'printer_how'=>(string)($s['printer_how']??''),
        'tablets'=>$tabs,'tablet_ago'=>$last>0?max(0,$now-$last):null,'done_at'=>(int)($s['done']??0),'test_job'=>(string)($s['test_job']??'')];
}

/** Link the point opens (same server, same folder as this app). */
function pp1865_link(int $id,string $lang='et'): string {
    $https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||(($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https');
    $host=(string)($_SERVER['HTTP_HOST']??'');
    if(!preg_match('/^[A-Za-z0-9.-]+(?::\d{1,5})?$/D',$host))$host='www.crestudio.ee';
    $dir=rtrim(str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME']??'/peetripizza/x.php'))),'/');
    if(str_ends_with($dir,'/api'))$dir=substr($dir,0,-4);
    if(str_ends_with($dir,'/os'))$dir=substr($dir,0,-3); // v18.94: Robinsoni OS lives in os/
    return ($https||$host==='www.crestudio.ee'?'https':'http').'://'.$host.$dir.'/seadistus.php?p='.$id.($lang!=='et'?'&lang='.$lang:'');
}
