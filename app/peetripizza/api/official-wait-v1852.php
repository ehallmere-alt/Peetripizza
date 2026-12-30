<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/kirjuta-v214200.php'; // v21.0.42
require_once dirname(__DIR__).'/auth/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v18.52 — Ooteaeg → peetripizza.ee (pizzeria wait time).
 *
 * Request read from the official kitchen app (www.peetripizza.ee/app, kitchen.*.js "setWaitTime")
 * and seen live on 07.12.2026 when the owner changed 20 → 30 → 20 (both answered 200):
 *   PUT https://peetripizza.ee/api/pizzeria  {"wait_time_minutes":30}   header X-Session-Id
 * The official app only offers 10, 15, 20, 30, 40, 50, 60, 70, 80, 90 min; other values are never sent.
 *
 * Sent ONLY when this pizzeria's 'wait' switch is ON (auth/official-v1843.php, file
 * private_data/official-switch-v1843-<id>.json; Halduskeskus → Peetri Pizza koduleht). OFF by default.
 * Every change, sent or not, writes one line to private_data/official-dryrun-<id>.jsonl
 * (no tokens, no customer data).
 */
require_once dirname(__DIR__).'/auth/official-v1843.php';

const PP1852_WAIT_SITE_VALUES = [10,15,20,30,40,50,60,70,80,90];

function pp1852_wait_journal(int $branch,int $minutes,string $result,?int $http=null): void {
    if ($branch<1) return;
    $dir=dirname(__DIR__).'/private_data';
    if (!is_dir($dir)) return;
    $entry=[
        'at'=>date('c'),
        'action'=>'wait',
        'number'=>'',
        'wait'=>$minutes,
        'request'=>'PUT /api/pizzeria {"wait_time_minutes":'.$minutes.'}',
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
        pp214200_put($h,implode("\n",$lines)."\n");flock($h,LOCK_UN);
    }
    fclose($h);
    @chmod($file,0600);
}

/**
 * Called by api/wait-time.php AFTER the local save. Never throws; the local Ooteaeg is already saved,
 * the kitchen keeps working even if peetripizza.ee is down.
 * Returns 'off' | 'sent' | 'not_on_site' | 'rejected' | 'unknown' | 'no_session'.
 */
function pp1852_push_wait(int $branch,int $minutes,?string $token): string {
    try {
        if ($branch<1) return 'off';
        if (!pp1843_switches($branch)['wait']) { pp1852_wait_journal($branch,$minutes,'would_send'); return 'off'; }
        if (!in_array($minutes,PP1852_WAIT_SITE_VALUES,true)) { pp1852_wait_journal($branch,$minutes,'not_on_site'); return 'not_on_site'; }
        if (!is_string($token) || strlen($token)<12) { pp1852_wait_journal($branch,$minutes,'kitchen_session_required'); return 'no_session'; }
        if (!function_exists('curl_init')) { pp1852_wait_journal($branch,$minutes,'curl_unavailable'); return 'unknown'; }
        $ch=curl_init(pp19900_site_url($branch).'/api/pizzeria');
        curl_setopt_array($ch,[
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CUSTOMREQUEST=>'PUT',
            CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>4,
            CURLOPT_TIMEOUT=>8,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_USERAGENT=>'PeetriKitchen/18.52',
            CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','X-Session-Id: '.$token],
            CURLOPT_POSTFIELDS=>json_encode(['wait_time_minutes'=>$minutes]),
        ]);
        curl_exec($ch);
        $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
        $err=curl_errno($ch);
        curl_close($ch);
        if ($err) { pp1852_wait_journal($branch,$minutes,'official_action_unavailable'); return 'unknown'; }
        if ($http===401) { pp1852_wait_journal($branch,$minutes,'kitchen_session_required',$http); return 'no_session'; }
        $ok=$http>=200&&$http<300;
        pp1852_wait_journal($branch,$minutes,$ok?'sent':'rejected',$http);
        return $ok?'sent':'rejected';
    } catch (Throwable $e) {
        return 'unknown';
    }
}
