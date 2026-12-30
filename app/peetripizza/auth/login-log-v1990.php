<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.42
/*
 * v19.9 (owner 16.12: «сделай чтобы мне постоянно не надо было залогиниватся в планшеты»).
 * Short journal of WHY a kitchen tablet lost its login: time, pizzeria id, event code, a 6-letter device mark.
 * No passwords, no tokens, no order or customer data. Keeps only the last 500 events (one small JSON file).
 * Read it on the server: php tools/login-log.php
 */
const PP1990_LOG_MAX=500;
function pp1990_log_file(): string {return dirname(__DIR__).'/private_data/login-log-v1990.json';}
/** A short mark of this device: the same tablet gets the same letters, nothing can be learned from them. */
function pp1990_device(): string {
    $raw=$_COOKIE['PEETRI_REMEMBER']??'';
    return is_string($raw)&&$raw!==''?substr(hash('sha256','pp1990-device:'.$raw),0,6):'-';
}
function pp1990_log(int $pid,string $ev): void {
    try{
        if(!preg_match('/^[a-z0-9_]{1,24}$/D',$ev))return;
        $f=pp1990_log_file();$d=dirname($f);
        if(!is_dir($d))return;
        $h=@fopen($f,'c+');if(!$h)return;
        if(!flock($h,LOCK_EX)){fclose($h);return;}
        $rows=json_decode((string)stream_get_contents($h),true);
        if(!is_array($rows)||!array_is_list($rows))$rows=[];
        $rows[]=[time(),max(0,$pid),$ev,pp1990_device()];
        if(count($rows)>PP1990_LOG_MAX)$rows=array_slice($rows,-PP1990_LOG_MAX);
        pp214200_put($h,json_encode($rows));flock($h,LOCK_UN);fclose($h);
        @chmod($f,0600);
    }catch(Throwable $e){/* the journal must never break a login */}
}
/** @return list<array{0:int,1:int,2:string,3:string}> */
function pp1990_log_read(): array {
    $rows=json_decode((string)@file_get_contents(pp1990_log_file()),true);
    return is_array($rows)&&array_is_list($rows)?$rows:[];
}
