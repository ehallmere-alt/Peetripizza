<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v19.86 — one tick of the Robinsoni OS opening hours / KINNI / Ava for one pizzeria, moved unchanged out of
 * api/schedule-v1898.php so that «OS saadab ise» (auth/os-site-v19860.php) can run the very same tick on the server with
 * the pizzeria's own site login, when no kitchen tablet is on. The state file lock (LOCK_NB) keeps the tablet and the
 * server from acting twice. Returns [http status, reply body].
 */
require_once __DIR__.'/official-v1843.php';
require_once __DIR__.'/schedule-v1898.php';
require_once __DIR__.'/os-remote-v1970.php';
function pp1898_r(int $code,array $b): array {return [$code,$b];}
function pp1898_tick(int $id,string $token): array {

    $days=pp1898_point($id);
    $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));
    $want=pp19320_want($id,$now); // v19.32: + «Lõpeta tellimine N min enne sulgemist»
    // v19.7: Robinsoni OS → Pitseeriad «KINNI 30 min / 1 h / täna» wins over the schedule while it runs; «Ava» is one-shot (below)
    $schedNow=$want==='closed'?'closed':'open';
    $ov=pp1970_get($id);$ovw=pp1970_want($ov,time());
    if($ovw==='closed')$want='closed';
    $sw=pp1843_switches($id);
    // v19.24 «Ava ise 15 min pärast» (switch 'reopen', OFF by default): reopen what the pizzeria closed by itself. Never breaks the tick.
    if($sw['reopen']&&$want!=='closed'){try{require_once dirname(__DIR__).'/auth/os-tohusus-v19240.php';pp19240_reopen($id,$token);}catch(Throwable $e){}}
    if(!$sw['pause'])return pp1898_r(200,['ok'=>true,'want'=>$want,'active'=>false]);

    $dir=pp1898_dir();
    $sf=$dir.'/os-schedule-state-'.$id.'.json';
    $h=@fopen($sf,'c+');if(!$h)return pp1898_r(503,['ok'=>false,'error'=>'storage_unavailable']);
    if(!flock($h,LOCK_EX|LOCK_NB)){fclose($h);return pp1898_r(200,['ok'=>true,'want'=>$want,'busy'=>true]);} // another tablet is on it
    $state=json_decode((string)stream_get_contents($h),true);$state=is_array($state)?$state:[];
    $save=static function(array $s)use($h,$sf):void{$s['at']=time();rewind($h);ftruncate($h,0);fwrite($h,(string)json_encode($s));fflush($h);flock($h,LOCK_UN);fclose($h);@chmod($sf,0600);};

    $nowState=$want==='closed'?'closed':'open';
    $mark=static function(string $k,string $res)use($id):void{pp1970_update($id,static function(array $j)use($k,$res){
        if($k==='open')unset($j['open']);$j['done'][$k]=time();$j['res'][$k]=$res;return $j;});};
    if($ovw!=='open'&&($state['last']??null)===$nowState){
        if($ovw==='closed'&&empty($ov['done']['close'])||$ovw==='closed'&&(int)($ov['done']['close']??0)<(int)($ov['close']['at']??0))$mark('close','sent');
        $save($state);return pp1898_r(200,['ok'=>true,'want'=>$want,'action'=>null]);}

    /** One call to peetripizza.ee with the kitchen's panel session. [http, json|null, curlErr] */
    $call=static function(string $method,array|null $body)use($token,$id):array{
        if(!function_exists('curl_init'))return [0,null,-1];
        if($token==='')return [401,null,0];
        $c=curl_init(pp19900_site_url($id).'/api/pizzeria');
        $hd=['Accept: application/json','X-Session-Id: '.$token];
        $opt=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,
              CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'PeetriKitchen/18.98'];
        if($method!=='GET'){$opt[CURLOPT_CUSTOMREQUEST]=$method;$hd[]='Content-Type: application/json';$opt[CURLOPT_POSTFIELDS]=json_encode($body);}
        $opt[CURLOPT_HTTPHEADER]=$hd;curl_setopt_array($c,$opt);
        $raw=curl_exec($c);$code=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);$err=curl_errno($c);curl_close($c);
        $j=(!$err&&is_string($raw)&&$raw!==''&&strlen($raw)<3000000)?json_decode($raw,true):null;
        return [$code,is_array($j)?$j:null,$err];
    };
    $journal=static function(string $act,string $result,?int $http)use($id,$dir):void{
        $file=$dir.'/official-dryrun-'.$id.'.jsonl';
        $line=json_encode(['at'=>date('c'),'action'=>$act,'number'=>'','wait'=>null,'request'=>'PUT /api/pizzeria {"is_temporarily_closed":'.($act==='schedule-close'?'true':'false').'} (OS ajakava)',
            'site_status'=>null,'serving'=>null,'http'=>$http,'result'=>$result,'proposed'=>null],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(!is_string($line))return;$fh=@fopen($file,'c+');if(!$fh)return;
        if(flock($fh,LOCK_EX)){$old=stream_get_contents($fh);$lines=is_string($old)&&$old!==''?explode("\n",trim($old)):[];$lines[]=$line;$lines=array_slice($lines,-300);
            rewind($fh);ftruncate($fh,0);fwrite($fh,implode("\n",$lines)."\n");fflush($fh);flock($fh,LOCK_UN);}
        fclose($fh);@chmod($file,0600);
    };

    $fail=static function(string $err)use($id,$ovw):void{if($ovw!==null)pp1970_update($id,static function(array $j)use($ovw,$err){$j['res'][$ovw==='open'?'open':'close']=$err;$j['res_at']=time();return $j;});};
    [$code,$p]=$call('GET',null);
    if($code!==200||!is_array($p)||(int)($p['id']??0)!==pp19900_site_id($id)){ // try again next minute, the edge is not used up
        $fail($token===''||$code===401?'kitchen_session_required':'site_unavailable');
        fclose($h);return pp1898_r(200,['ok'=>false,'want'=>$want,'error'=>$token===''||$code===401?'kitchen_session_required':'site_unavailable']);
    }
    $siteClosed=!empty($p['is_temporarily_closed']);
    if($ovw==='open'){ // v19.7: the owner said «Ava»: open the site if it is KINNI, whoever closed it; the schedule waits for its next edge
        $act=$siteClosed?'open':null;$next=['last'=>$schedNow,'by_us'=>false];
    }else [$act,$next]=pp1898_decide($want,$state,$siteClosed);
    if($act!==null){
        [$c2,,$e2]=$call('PUT',['is_temporarily_closed'=>$act==='close']);
        $ok=!$e2&&$c2>=200&&$c2<300;
        $journal('schedule-'.$act,$ok?'sent':($c2===401?'kitchen_session_required':($e2?'official_action_unavailable':'rejected')),$c2?:null);
        if(!$ok){$fail($c2===401?'kitchen_session_required':'rejected');fclose($h);return pp1898_r(200,['ok'=>false,'want'=>$want,'error'=>'site_refused','http'=>$c2]);}
        foreach(['site-control-'.$id.'.json','site-status-'.$id.'.json'] as $n)if(is_file($dir.'/'.$n))@unlink($dir.'/'.$n);
        @unlink($dir.'/owner-site-v1847.json'); // v19.7: OS shows the new state at once
    }
    if($ovw==='open')$mark('open','sent');
    elseif($ovw==='closed'&&(int)($ov['done']['close']??0)<(int)($ov['close']['at']??0)&&($act==='close'||$siteClosed))$mark('close','sent');
    $save($next);
    return pp1898_r(200,['ok'=>true,'want'=>$want,'action'=>$act]);
}
