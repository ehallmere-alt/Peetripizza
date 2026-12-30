<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.41 — the kitchen's own numbers survive a bad moment.
 *  pp214100_json(): a file of private_data that can not be read right now is an error, not an empty file; a damaged one is copied aside
 *  (*.vigane-…) and gets the newest readable copy of api/backup.php back. Before, the next save wrote a new empty history over it.
 *  pp214100_phone(): the phone a customer sees, without ever asking the site.
 */
/** @throws RuntimeException storage_unavailable */
function pp214100_json(string $dir,string $name,int $id,string $key): array {
    $j=pp214200_file($dir,$name,$id,static fn(array $j):bool=>is_array($j[$key]??null));return is_array($j[$key]??null)?$j[$key]:[];
}
/** v21.0.46: the same for a whole file; $ok says whether the contents are usable. Before, a damaged status file stopped every button of the
 *  kitchen («storage_corrupt») until somebody repaired it by hand. Call it under the lock of the file. */
function pp214200_file(string $dir,string $name,int $id,callable $ok): array {
    $f=$dir.'/'.$name.'-'.$id.'.json';if(!is_file($f))return [];
    $s=@file_get_contents($f);if(!is_string($s))throw new RuntimeException('storage_unavailable');
    $j=json_decode($s,true);if(is_array($j)&&$ok($j))return $j;
    $bad=$f.'.vigane-'.date('Ymd-His');@file_put_contents($bad,$s,LOCK_EX);@chmod($bad,0600);
    $back=[];$D=glob($dir.'/backups/'.$id.'/20??-??-??*',GLOB_ONLYDIR)?:[];rsort($D);
    foreach($D as $d){$c=@file_get_contents($d.'/'.$name.'.json');$k=is_string($c)?json_decode($c,true):null;
        if(!is_array($k)||!$ok($k))continue;
        $t=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
        if(@file_put_contents($t,$c,LOCK_EX)!==strlen($c)||!@rename($t,$f)){@unlink($t);throw new RuntimeException('storage_unavailable');}
        @chmod($f,0600);$back=$k;break;}
    if(!$back&&is_file($bad))@unlink($f); // no copy: start anew, the damaged one is kept aside
    error_log('[Peetri v21.0.41] '.$name.'-'.$id.' damaged, '.($back?'copy restored':'no copy'));
    return $back;
}
/** The number the owner has set for the kitchen, else what the caller knows, else the last one seen on the site. */
function pp214100_phone(int $id,string $known): string {
    require_once __DIR__.'/owner-v1847.php';require_once __DIR__.'/os-remote-v1970.php';require_once __DIR__.'/owner-video-v1883.php';
    $p=(string)(pp1970_phones()[$id]??'');if($p==='')$p=$known;
    if($p==='')$p=(string)((pp1847_json(pp211800_tel_file())??[])[(string)$id]??'');
    return pp1883_phone($p);
}
