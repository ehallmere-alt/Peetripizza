<?php
declare(strict_types=1);
/** Private, per-pizzeria storage for manually shared customer status links. */
function pp155_dir(): string {
    $dir=dirname(__DIR__).'/private_data';
    if(!is_dir($dir) && !@mkdir($dir,0700,true)) throw new RuntimeException('storage_unavailable');
    return $dir;
}
function pp155_read_json(string $filename,int $max=600000): array {
    if(!is_file($filename)) return [];
    $s=@file_get_contents($filename);
    if($s===false || strlen($s)>$max || !is_array($v=json_decode($s,true))) throw new RuntimeException('storage_corrupt');
    return $v;
}
function pp155_locked(int $tenant,string $prefix,bool $write,callable $fn): mixed {
    if($tenant<1 || $tenant>9999999 || !preg_match('/^[a-z-]+$/D',$prefix)) throw new RuntimeException('invalid_scope');
    $dir=pp155_dir();
    $filename=$dir.'/'.$prefix.'-'.$tenant.'.json';
    $lock=@fopen($dir.'/'.$prefix.'-'.$tenant.'.lock','c');
    if(!$lock||!flock($lock,$write?LOCK_EX:LOCK_SH)) throw new RuntimeException('storage_unavailable');
    try {
        // v21.0.42: a damaged file stopped the customer pages for good; it is put aside and the next LIVE read or link starts it anew
        try{$data=pp155_read_json($filename);}
        catch(RuntimeException $e){$s=@file_get_contents($filename);if(!$write||!is_string($s)||is_array(json_decode($s,true))||!@rename($filename,$filename.'.vigane-'.date('Ymd-His')))throw $e;$data=[];}
        $result=$fn($data);
        if($write){
            if(!is_array($data))throw new RuntimeException('invalid_storage');
            $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
            if($json===false||strlen($json)>600000)throw new RuntimeException('storage_full');
            $tmp=$filename.'.'.bin2hex(random_bytes(8)).'.tmp';
            if(file_put_contents($tmp,$json,LOCK_EX)===false||!rename($tmp,$filename)){
                @unlink($tmp);throw new RuntimeException('storage_write_failed');
            }
            @chmod($filename,0600);
        }
        return $result;
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
/**
 * v19.72: what the kitchen tablet needs from a status / pickup file. Both files keep thousands of orders, and the tablet
 * downloaded all of them every 5 s. Sent now: changed in the last 3 days, or still in the site's order list (live-index,
 * seen in the last 24 h). The files themselves keep everything. No usable live-index -> everything, as before.
 */
function pp19720_recent(int $tenant,array $records,string $prefix=''): array {
    if(count($records)<=200)return $records;
    try{$idx=pp155_locked($tenant,'live-index',false,static fn($d)=>$d);}catch(Throwable $e){return $records;}
    $seen=is_array($idx['orders']??null)?$idx['orders']:[];
    if(!$seen)return $records;
    $from=time()-3*86400;$n=strlen($prefix);
    return array_filter($records,static function($r,$k)use($seen,$from,$prefix,$n):bool{
        $k=(string)$k;
        if(isset($seen[$n>0&&str_starts_with($k,$prefix)?substr($k,$n):$k]))return true;
        $t=is_array($r)?strtotime((string)($r['changed_at']??$r['handed_at']??'')):false;
        return $t===false||$t>=$from;
    },ARRAY_FILTER_USE_BOTH);
}
function pp155_capture_live(int $tenant,array $orders): void {
    pp155_locked($tenant,'live-index',true,static function(array &$data)use($orders):void {
        $now=time();
        $rows=is_array($data['orders']??null)?$data['orders']:[];
        foreach($orders as $o){
            if(!is_array($o))continue;
            $id=$o['id']??'';
            if(!is_string($id)||!preg_match('/^live-[a-f0-9]{24}$/D',$id))continue;
            $status=$o['status']??'';
            if(!in_array($status,['new','active','done','cancelled'],true))continue; // cancelled: v21.0.39, for the customer's page only
            $rows[$id]=['status'=>$status,'seen'=>$now];
        }
        $rows=array_filter($rows,static fn($row)=>is_array($row)&&($row['seen']??0)>$now-86400);
        if(count($rows)>2000){uasort($rows,static fn($a,$b)=>(int)($b['seen']??0)<=>(int)($a['seen']??0));$rows=array_slice($rows,0,1600,null,true);}
        $data=['orders'=>$rows,'updated_at'=>$now];
    });
}
