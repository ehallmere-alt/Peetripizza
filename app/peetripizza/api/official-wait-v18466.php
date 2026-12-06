<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.46.6 — Ooteaeg → peetripizza.ee (pizzeria wait time).
 *
 * OFF by default. While PP18466_WAIT_WRITES=false nothing is sent to peetripizza.ee:
 * every change of Ooteaeg in our app only writes one line to the dry-run journal
 * private_data/official-dryrun-<id>.jsonl (Halduskeskus → Peetri Pizza sait), the same journal
 * as Võta vastu / Valmis (v18.33).
 *
 * The request below is NOT YET CONFIRMED. It must be copied from the official panel
 * (owner changes Ooteaeg 20 → 25 → 20 in Chrome, we read the network request) before
 * PP18466_WAIT_SHAPE_CONFIRMED is set to true. Writes need BOTH constants true.
 * Turning it on also needs a test with the owner (CLAUDE.md, "Данные и безопасность").
 */

const PP18466_WAIT_WRITES = false;
const PP18466_WAIT_SHAPE_CONFIRMED = false;
const PP18466_WAIT_METHOD = 'PUT';
const PP18466_WAIT_PATH = 'pizzeria';
const PP18466_WAIT_FIELD = 'wait_time_minutes';

function pp18466_wait_request_label(int $minutes): string {
    return PP18466_WAIT_METHOD.' /api/'.PP18466_WAIT_PATH.' {"'.PP18466_WAIT_FIELD.'":'.$minutes.'}'
        .(PP18466_WAIT_SHAPE_CONFIRMED?'':' (päring kinnitamata)');
}

/** One journal line, no secure ids, no tokens, no customer data. */
function pp18466_wait_journal(int $branch,int $minutes,string $result,?int $http=null): void {
    if ($branch<1) return;
    $dir=dirname(__DIR__).'/private_data';
    if (!is_dir($dir)) return;
    $entry=[
        'at'=>date('c'),
        'action'=>'wait',
        'number'=>'',
        'wait'=>$minutes,
        'request'=>pp18466_wait_request_label($minutes),
        'site_status'=>null,
        'serving'=>null,
        'http'=>$http,
        'result'=>$result,
        'proposed'=>null,
    ];
    $line=json_encode($entry,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($line)) return;
    $file=$dir.'/official-dryrun-'.$branch.'.jsonl';
    $h=@fopen($file,'c+');
    if (!$h) return;
    if (flock($h,LOCK_EX)) {
        $old=stream_get_contents($h);
        $lines=is_string($old)&&$old!==''?explode("\n",trim($old)):[];
        $lines[]=$line;
        $lines=array_slice($lines,-300);
        rewind($h);ftruncate($h,0);fwrite($h,implode("\n",$lines)."\n");fflush($h);flock($h,LOCK_UN);
    }
    fclose($h);
    @chmod($file,0600);
}

/**
 * Called by api/wait-time.php AFTER the local save succeeded. Never throws, never blocks the
 * local save: the kitchen keeps working even if peetripizza.ee is down.
 * Returns 'dry_run' | 'sent' | 'rejected' | 'unknown' | 'no_session'.
 */
function pp18466_push_wait(int $branch,int $minutes,?string $token): string {
    try {
        if (!PP18466_WAIT_WRITES || !PP18466_WAIT_SHAPE_CONFIRMED) {
            pp18466_wait_journal($branch,$minutes,'would_send');
            return 'dry_run';
        }
        if ($minutes<5 || $minutes>180) { pp18466_wait_journal($branch,$minutes,'invalid_wait_time'); return 'rejected'; }
        if (!is_string($token) || strlen($token)<12) { pp18466_wait_journal($branch,$minutes,'kitchen_session_required'); return 'no_session'; }
        if (!function_exists('curl_init')) { pp18466_wait_journal($branch,$minutes,'curl_unavailable'); return 'unknown'; }
        $ch=curl_init('https://peetripizza.ee/api/'.PP18466_WAIT_PATH);
        curl_setopt_array($ch,[
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CUSTOMREQUEST=>PP18466_WAIT_METHOD,
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>4,
            CURLOPT_TIMEOUT=>8,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','X-Session-Id: '.$token],
            CURLOPT_POSTFIELDS=>json_encode([PP18466_WAIT_FIELD=>$minutes]),
        ]);
        curl_exec($ch);
        $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        $err=curl_errno($ch);
        curl_close($ch);
        if ($err) { pp18466_wait_journal($branch,$minutes,'official_action_unavailable'); return 'unknown'; }
        $ok=$http>=200&&$http<300;
        pp18466_wait_journal($branch,$minutes,$ok?'sent':'rejected',$http);
        return $ok?'sent':'rejected';
    } catch (Throwable $e) {
        return 'unknown';
    }
}
