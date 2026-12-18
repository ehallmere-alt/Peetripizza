<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.44 — Robinsoni OS «Tervis» (owner 18.12 «Да», all six): one calm page, is everything working.
 * Reads only files our own server already writes; nothing is sent to peetripizza.ee, no customer data, no order ids.
 *  - tablets + printer: heartbeat-<id>.json, print-queue-<id>.json (same as Pitseeriad, pp1894_devices)
 *  - Peetri sait + Wolt: the site journal official-dryrun-<id>.jsonl (every Võta vastu / Valmis / Üle antud / Ooteaeg /
 *    KINNI / Otsas attempt, sent or not; last 300 lines)
 *  - kitchen errors: client-errors-<id>.log (+ .1), lines of the last 24 h (only counted, never shown)
 *  - server: free disk, release files intact, data files near their read limit (as api/system-health.php), cached 5 min
 */

/** Journal results that are not a problem: switch off, double tap, handled by hand, input checks. */
const PP19440_QUIET=['would_send','eligible_dry_run','sending_off','action_in_progress','delivery_manual','not_applied','comment_required',
    'invalid_csrf','invalid_json','json_required','method_not_allowed','body_too_large','invalid_action','invalid_wait_time','unexpected_wait_time'];
const PP19440_WHAT=['confirm'=>'Võta vastu','ready'=>'Valmis','complete'=>'Üle antud','cancel'=>'Keeldu','wait'=>'Ooteaeg',
    'close'=>'Kodulehel kinni','open'=>'Kodulehel lahti','otsas'=>'Otsas','notsold'=>'Ei müü'];

/** Plain words for a journal problem. */
function pp19440_why(string $r): string {
    return match(true){
        $r==='kitchen_session_required'=>'köögis tuleb Peetri lehele uuesti sisse logida',
        $r==='wolt_unavailable'=>'Wolt ei andnud kullerit',
        $r==='wolt_over_60'=>'Wolt: ooteaeg üle 60 min',
        $r==='rejected'=>'Peetri leht ei võtnud vastu',
        $r==='not_on_site'=>'pitseeriat pole Peetri lehel',
        default=>'Peetri leht ei vastanud',
    };
}

/** Today's (Tallinn) site journal of one pizzeria: sent / problems, the last problem, and the Wolt part of it. */
function pp19440_site(int $id,bool $woltOn,DateTimeImmutable $nowT): array {
    $o=['sent'=>0,'bad'=>0,'last_sent'=>0,'last_bad'=>null,'wolt_sent'=>0,'wolt_bad'=>0,'wolt_last'=>null];
    $f=pp1847_dir().'/official-dryrun-'.$id.'.jsonl';
    if(!is_file($f)||@filesize($f)>2000000)return $o;
    $raw=@file_get_contents($f);if(!is_string($raw))return $o;
    $tz=$nowT->getTimezone();$today=$nowT->format('Y-m-d');
    foreach(explode("\n",trim($raw)) as $l){
        $j=json_decode($l,true);if(!is_array($j))continue;
        $t=strtotime((string)($j['at']??''));if(!$t)continue;
        if((new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('Y-m-d')!==$today)continue;
        $r=(string)($j['result']??'');$a=(string)($j['action']??'');
        if($r===''||in_array($r,PP19440_QUIET,true))continue;
        $serving=strtolower((string)($j['serving']??''));
        $wolt=$r==='wolt_unavailable'||$r==='wolt_over_60'||($woltOn&&$a==='confirm'&&$serving!==''&&$serving!=='takeaway'&&$serving!=='?');
        if($r==='sent'){
            $o['sent']++;$o['last_sent']=max($o['last_sent'],$t);
            if($wolt){$o['wolt_sent']++;if(!$o['wolt_last']||$t>=$o['wolt_last']['at'])$o['wolt_last']=['at'=>$t,'ok'=>true,'why'=>''];}
            continue;
        }
        $o['bad']++;
        $row=['at'=>$t,'what'=>PP19440_WHAT[$a]??'Saatmine','why'=>pp19440_why($r)];
        if(!$o['last_bad']||$t>=$o['last_bad']['at'])$o['last_bad']=$row;
        if($wolt){$o['wolt_bad']++;if(!$o['wolt_last']||$t>=$o['wolt_last']['at'])$o['wolt_last']=['at'=>$t,'ok'=>false,'why'=>$row['why']];}
    }
    return $o;
}

/** Printer detail: last ticket that went to the printer and failed tickets today (the queue keeps a few hours). */
function pp19440_print(int $id,DateTimeImmutable $nowT): array {
    $pq=pp1847_json(pp1847_dir().'/print-queue-'.$id.'.json')??[];
    $last=0;$failed=0;$day0=$nowT->setTime(0,0)->getTimestamp();
    foreach((array)($pq['jobs']??[]) as $j){if(!is_array($j))continue;$d=(int)($j['done_at']??0);
        if(($j['state']??'')==='printed')$last=max($last,$d);elseif(($j['state']??'')==='failed'&&$d>=$day0)$failed++;}
    return ['last'=>$last,'failed'=>$failed];
}

/** Kitchen JS errors of the last 24 h (count only; the log never holds order data). */
function pp19440_errors(int $id,int $now): int {
    $n=0;$d=pp1847_dir();
    foreach([$d.'/client-errors-'.$id.'.log',$d.'/client-errors-'.$id.'.log.1'] as $f){
        if(!is_file($f)||@filesize($f)>600000)continue;
        $h=@fopen($f,'r');if(!$h)continue;
        while(($l=fgets($h))!==false){if(preg_match('/"at":"([^"]+)"/',$l,$m)){$t=strtotime($m[1]);if($t&&$now-$t<=86400)$n++;}}
        fclose($h);
    }
    return $n;
}

/** Server: free disk, release files, data files near their read limit. Cached 5 min (hashing every file each 20 s is waste). */
function pp19440_server(int $now): array {
    $cache=pp1847_dir().'/os-health-v19440.json';
    $c=pp1847_json($cache);if(is_array($c)&&$now-(int)($c['at']??0)<300&&($c['v']??'')===pp19440_release())return $c;
    $root=dirname(__DIR__);$private=pp1847_dir();
    $free=is_dir($private)?@disk_free_space($private):@disk_free_space($root);
    $o=['at'=>$now,'v'=>pp19440_release(),'free'=>is_float($free)||is_int($free)?(int)$free:null,'files_ok'=>null,'files_bad'=>0,'near'=>[],'writable'=>is_dir($private)?is_writable($private):is_writable($root)];
    $manifest=is_file($root.'/tools/release-manifest.php')?require $root.'/tools/release-manifest.php':null;
    if(is_array($manifest)){
        $ok=0;$bad=0;
        foreach($manifest as $rel=>$hash){
            if(!is_string($rel)||!is_string($hash)||preg_match('~(?:^/|\\\\|\.\.)~',$rel)){$bad++;continue;}
            if(str_ends_with($rel,'.md'))continue; // .md files are not part of the server patch
            $p=$root.'/'.$rel;
            if(!is_file($p)||!hash_equals($hash,(string)@hash_file('sha256',$p)))$bad++;else $ok++;
        }
        $o['files_ok']=$ok;$o['files_bad']=$bad;
    }
    $limits=['internal-status-'=>1200000,'dough-'=>2500000,'print-log-'=>2000000,'pickup-'=>1500000];
    if(is_dir($private))foreach((array)@scandir($private) as $f){
        if(!is_string($f)||!str_ends_with($f,'.json'))continue;$sz=(int)@filesize($private.'/'.$f);
        foreach($limits as $pre=>$max)if(str_starts_with($f,$pre)&&$sz>$max*0.8)$o['near'][$pre]=true;
    }
    $o['near']=array_keys($o['near']);
    $tmp=$cache.'.tmp';
    if(@file_put_contents($tmp,json_encode($o))!==false){@chmod($tmp,0600);@rename($tmp,$cache);}
    return $o;
}
function pp19440_release(): string {
    static $v=null;if($v!==null)return $v;
    $d=@file_get_contents(dirname(__DIR__).'/dashboard.php');
    return $v=(is_string($d)&&preg_match('/name="peetri-release" content="([^"]+)"/',$d,$m))?$m[1]:'';
}

/** One row per pizzeria: four parts (tablet, printer, site, Wolt) + kitchen errors, each 'ok' | 'warn' | 'off'. */
function pp19440_row(int $id,array $point,DateTimeImmutable $nowT): array {
    $now=$nowT->getTimestamp();
    $dv=pp1894_devices($id,$point,$now);$sw=pp1843_switches($id);
    $on=0;foreach($dv['tabs'] as $t)if($t['ago']<=180)$on++;
    $ago=static function(int $s):string{if($s<90)return 'just nüüd';if($s<3600)return round($s/60).' min tagasi';if($s<172800)return round($s/3600).' h tagasi';return round($s/86400).' p tagasi';};
    $hm=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($nowT->getTimezone())->format('H:i');
    $P=[];
    // tablet
    if(!$dv['tabs'])$P['tahvel']=['off','Pole veel alustanud'];
    elseif($on===0){$last=$dv['tabs'][0]['ago'];$P['tahvel']=['warn','Pole võrgus · viimati '.$ago($last)];}
    elseif($dv['live_ago']===null||$dv['live_ago']>300)$P['tahvel']=['warn','Ei näe uusi tellimusi'];
    else $P['tahvel']=['ok',$on===1?'Võrgus':$on.' tahvlit võrgus'];
    // printer (Smart Print)
    $pr=pp19440_print($id,$nowT);$p=$dv['printer'];
    if(!$p)$P['printer']=['off','Pole ühendatud'];
    else{
        $alive=$p['ago']<=60&&$p['err']==='';
        $bits=[];
        if(!$alive)$bits[]=$p['err']!==''?'Viga: '.mb_substr($p['err'],0,60):'Ei vasta · viimati '.$ago($p['ago']);
        if($dv['waiting'])$bits[]=$dv['waiting'].' tšekki ootab';
        if($pr['failed'])$bits[]=$pr['failed'].' ei läinud täna';
        $P['printer']=$bits?['warn',implode(' · ',$bits)]:['ok','Korras'.($pr['last']?' · viimane tšekk '.$hm($pr['last']):'')];
        $P['printer'][]=$p['how'];
    }
    // Peetri sait
    $s=pp19440_site($id,(bool)$sw['wolt'],$nowT);
    $anySw=$sw['status']||$sw['wait']||$sw['pause']||$sw['otsas'];
    if($s['bad'])$P['sait']=['warn',$s['bad'].' ei läinud · '.$s['last_bad']['what'].' '.$hm($s['last_bad']['at']).': '.$s['last_bad']['why']];
    elseif($s['sent'])$P['sait']=['ok',$s['sent'].' saadetud täna'];
    elseif($anySw)$P['sait']=['ok','Täna pole veel saatnud'];
    else $P['sait']=['off','Lülitid väljas'];
    // Wolt
    if(!$sw['wolt'])$P['wolt']=['off','Väljas'];
    elseif($s['wolt_last']&&!$s['wolt_last']['ok'])$P['wolt']=['warn',$hm($s['wolt_last']['at']).': '.$s['wolt_last']['why']];
    elseif($s['wolt_sent'])$P['wolt']=['ok',$s['wolt_sent'].' kullerit täna · viimane '.$hm($s['wolt_last']['at'])];
    else $P['wolt']=['ok','Täna pole kullerit kutsutud'];
    // kitchen errors (24 h)
    $err=pp19440_errors($id,$now);
    $warn=0;foreach($P as $x)if($x[0]==='warn')$warn++;
    return ['id'=>$id,'parts'=>$P,'errors'=>$err,'warn'=>$warn,'idle'=>!$dv['tabs'],'printer_on'=>(bool)$p,'printer_ok'=>$p&&$P['printer'][0]==='ok'];
}
