<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.46 — a file that is open and locked is written over without ever being empty.
 * Before, many small files were first cut to nothing and then written: another page reading in that moment saw an empty file (a KINNI set in OS
 * was «gone», the kitchen's Otsas list was «empty»), and a full disk left them empty for good.
 */
/** $h: opened with «c+» and locked. false = nothing changed (the old contents are put back). */
function pp214200_put($h,string|false|null $new): bool {
    if(!is_string($new)||$new==='')return false;
    rewind($h);$old=(string)stream_get_contents($h);rewind($h);
    if(@fwrite($h,$new)===strlen($new)&&fflush($h))return ftruncate($h,strlen($new));
    rewind($h);@fwrite($h,$old);fflush($h);ftruncate($h,strlen($old));return false;
}
/**
 * v21.0.48: read, change and write of one file as one step. Two requests in the same second (two tablets, a tablet and the OS) both read the old
 * file, and the one that wrote last threw the other's change away. The lock is a file beside it; a call inside a call of the same request does
 * not wait for itself. $fail comes back when the lock can not be had.
 */
function pp214700_locked(string $file,callable $fn,mixed $fail=false): mixed {
    static $mine=[];if(isset($mine[$file]))return $fn();
    $d=dirname($file);if(!is_dir($d)&&!@mkdir($d,0700,true))return $fail;
    $l=@fopen($file.'.lock','c');if(!$l)return $fail;
    if(!flock($l,LOCK_EX)){fclose($l);return $fail;}
    $mine[$file]=1;
    try{return $fn();}finally{unset($mine[$file]);flock($l,LOCK_UN);fclose($l);}
}
/** v21.0.48: a file that is not JSON any more is put aside (*.vigane-…, 30 days) before something new is written in its place. false = it can not
 *  even be read now, so do not write. */
function pp214700_aside(string $file): bool {
    if(!is_file($file))return true;
    $s=@file_get_contents($file);if(!is_string($s))return false;
    if(is_array(json_decode($s,true)))return true;
    $bad=$file.'.vigane-'.date('Ymd-His');
    if(@file_put_contents($bad,$s,LOCK_EX)!==strlen($s))return false;
    @chmod($bad,0600);error_log('[Peetri v21.0.48] '.basename($file).' damaged, put aside');return true;
}
/** v21.0.48: the site did not answer: for $s seconds nobody asks it again. Every tablet used to wait 14 to 28 seconds on every request. */
function pp214700_silent(string $file,int $s=45): bool {clearstatcache(true,$file.'.vaikus');$t=(int)@filemtime($file.'.vaikus');return $t>0&&time()-$t<$s;}
function pp214700_silence(string $file,bool $on): void {if($on)@touch($file.'.vaikus');elseif(is_file($file.'.vaikus'))@unlink($file.'.vaikus');}
