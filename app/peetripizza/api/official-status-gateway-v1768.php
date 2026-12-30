<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/auth/kirjuta-v214200.php'; // v21.0.42

/*
 * Peetri Pizza v17.68
 * Official status gateway.
 *
 * DRY RUN by default.
 * Real upstream PUT requests are disabled.
 */

require_once dirname(__DIR__).'/auth/bootstrap.php';
require_once __DIR__.'/official-order-preflight-v1768.php';
require_once dirname(__DIR__).'/auth/official-v1843.php';

const PP1768_OFFICIAL_WRITES = false;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function respond68(int $code,array $data): never {
    // v18.33: every answer for a real attempt goes to this pizzeria's dry-run journal (Halduskeskus → Peetri Pizza koduleht).
    if (isset($GLOBALS['pp1833_ctx']) && is_array($GLOBALS['pp1833_ctx'])) {
        pp1833_journal($GLOBALS['pp1833_ctx'],$code,$data);
        unset($GLOBALS['pp1833_ctx']);
    }
    if (array_key_exists('pp1853_switch',$GLOBALS)) $data['site_sending']=(bool)$GLOBALS['pp1853_switch'];
    http_response_code($code);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

/*
 * v18.33 dry-run journal, one file per pizzeria: private_data/official-dryrun-<id>.jsonl (last 300 lines).
 * Keeps only: time, action, order number, chosen wait time, the request that WOULD be sent (path without
 * the secure id), the status Peetri Pizza showed and the result. No secure ids, no customer data.
 */
function pp1833_journal(array $ctx,int $code,array $data): void {
    $branch=(int)($ctx['branch']??0);
    if ($branch<1) return;
    $action=(string)($ctx['action']??'');
    $wait=$ctx['wait']??null;
    $entry=[
        'at'=>date('c'),
        'action'=>$action,
        'number'=>(string)($ctx['number']??''),
        'wait'=>is_int($wait)?$wait:null,
        'request'=>$action==='confirm'
            ? 'PUT /api/orders/{secure_id}/confirmed'.(is_int($wait)?' {"waitTime":'.$wait.'}':'')
            : ($action==='cancel'?'PUT /api/orders/{secure_id}/cancelled {"comment":"…"}':($action==='complete'
                ?((isset($GLOBALS['pp1833_serving'])&&stripos((string)$GLOBALS['pp1833_serving'],'deliver')!==false)?'PUT /api/orders/{secure_id}/inDelivery':'PUT /api/orders/{secure_id}/completed')
                :'PUT /api/orders/{secure_id}/ready')),
        'site_status'=>isset($GLOBALS['pp1833_site_status'])?substr((string)$GLOBALS['pp1833_site_status'],0,24):null,
        'serving'=>isset($GLOBALS['pp1833_serving'])?substr((string)$GLOBALS['pp1833_serving'],0,16):null,
        'http'=>$code,
        'result'=>!empty($data['ok'])?(($data['mode']??'')==='DRY_RUN'?'would_send':'sent'):(string)($data['error']??'error'),
        'proposed'=>isset($data['proposed_status'])?(string)$data['proposed_status']:null,
    ];
    $dir=dirname(__DIR__).'/private_data';
    if (!is_dir($dir)) return;
    $file=$dir.'/official-dryrun-'.$branch.'.jsonl';
    $line=json_encode($entry,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($line)) return;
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

if (($_SERVER['REQUEST_METHOD']??'') !== 'POST') {
    respond68(405,[
        'ok'=>false,
        'error'=>'method_not_allowed'
    ]);
}

pp_require_login();

if (!pp_csrf_valid(
    (string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')
)) {
    respond68(403,[
        'ok'=>false,
        'error'=>'invalid_csrf'
    ]);
}

if ((int)($_SERVER['CONTENT_LENGTH']??0)>2048) {
    respond68(413,[
        'ok'=>false,
        'error'=>'body_too_large'
    ]);
}

if (!preg_match(
    '~^application/json(?:\s*;|\s*$)~i',
    (string)($_SERVER['CONTENT_TYPE']??'')
)) {
    respond68(415,[
        'ok'=>false,
        'error'=>'json_required'
    ]);
}

$body=json_decode(
    (string)file_get_contents('php://input'),
    true
);

if (!is_array($body)) {
    respond68(422,[
        'ok'=>false,
        'error'=>'invalid_json'
    ]);
}

$localId=$body['id']??null;
$action=$body['action']??null;
$waitTime=$body['waitTime']??null;
$number=$body['number']??'';
$number=is_string($number)||is_int($number)?preg_replace('/[^A-Za-z0-9-]/','',(string)$number):'';
$number=substr((string)$number,0,20);

if (
    !is_string($localId) ||
    !preg_match('/^live-[a-f0-9]{24}$/D',$localId) ||
    !is_string($action) ||
    !in_array($action,['confirm','ready','complete','cancel'],true)
) {
    respond68(422,[
        'ok'=>false,
        'error'=>'invalid_action'
    ]);
}

// Confirmation needs a valid preparation time.
// Ready action must not supply unrelated parameters.
if ($action==='confirm' &&
    (PP1768_OFFICIAL_WRITES || $waitTime!==null) &&
    (!is_int($waitTime) || $waitTime<5 || $waitTime>180)) {
    respond68(422,[
        'ok'=>false,
        'error'=>'invalid_wait_time'
    ]);
}

// v18.60: refusal reason for «Keeldu tellimusest» (required, like the official panel). Never written to any log.
$pp1860_comment=null;
if ($action==='cancel') {
    $c60=$body['comment']??null;
    $c60=is_string($c60)?trim(preg_replace('/[\x00-\x1F\x7F]+/u',' ',$c60)??''):'';
    if ($c60==='' || (function_exists('mb_strlen')?mb_strlen($c60,'UTF-8'):strlen($c60))>300) {
        respond68(422,['ok'=>false,'error'=>'comment_required']);
    }
    $pp1860_comment=$c60;
}

if ($action!=='confirm' && $waitTime!==null) {
    respond68(422,[
        'ok'=>false,
        'error'=>'unexpected_wait_time'
    ]);
}

pp_start();

$branch=$_SESSION['pp_pizzeria']??null;
$token=$_SESSION['pp_upstream_session']??null;

$branchId=is_array($branch)
    ? (int)($branch['id']??0)
    : 0;

session_write_close();

// v18.53: per-pizzeria switch 'status' (Halduskeskus → Peetri Pizza koduleht). OFF by default.
$GLOBALS['pp1853_switch']=$branchId>0 && pp1843_switches($branchId)['status'];

if ($branchId>0 && is_string($localId) && in_array($action,['confirm','ready','complete','cancel'],true)) {
    $GLOBALS['pp1833_ctx']=['branch'=>$branchId,'action'=>$action,'number'=>$number,'wait'=>is_int($waitTime)?$waitTime:null];
}

if (
    $branchId<1 ||
    !is_string($token) ||
    strlen($token)<12
) {
    respond68(401,[
        'ok'=>false,
        'error'=>'kitchen_session_required'
    ]);
}

if (!function_exists('curl_init')) {
    respond68(503,[
        'ok'=>false,
        'error'=>'curl_unavailable'
    ]);
}

function officialGet68(
    string $path,
    string $token
): array {
    $ch=curl_init(
        pp19900_site_url(pp19910_session_id()).'/api/'.$path
    );

    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPGET=>true,
        CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_TIMEOUT=>12,
        CURLOPT_SSL_VERIFYPEER=>true,
        CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>[
            'Accept: application/json',
            'X-Session-Id: '.$token
        ]
    ]);

    $result=curl_exec($ch);
    $http=(int)curl_getinfo(
        $ch,CURLINFO_RESPONSE_CODE
    );
    $error=curl_errno($ch);

    curl_close($ch);

    if (
        $error ||
        $http!==200 ||
        !is_string($result) ||
        strlen($result)>4000000
    ) {
        throw new RuntimeException('upstream_failed');
    }

    $json=json_decode(
        $result,true,64,JSON_THROW_ON_ERROR
    );

    if (!is_array($json)) {
        throw new RuntimeException('invalid_response');
    }

    return $json;
}

// Fail-closed production writer.
// Not reachable while PP1768_OFFICIAL_WRITES=false.
function officialPut68(
    string $secureId,
    string $action,
    ?int $waitTime,
    string $token,
    bool $allowed=false,
    bool $inDelivery=false,
    ?string $woltPromiseId=null,
    ?string $comment=null
): array {
    if (!$allowed) {
        throw new RuntimeException('writes_disabled');
    }

    if (
        !preg_match('/^[A-Za-z0-9_-]{1,256}$/D',$secureId)
    ) {
        throw new RuntimeException('invalid_secure_id');
    }

    $endpoint=$action==='confirm'
        ? 'confirmed'
        : ($action==='cancel'?'cancelled':($action==='complete'?($inDelivery?'inDelivery':'completed'):'ready'));

    $url=pp19900_site_url(pp19910_session_id()).'/api/orders/'.
        rawurlencode($secureId).'/'.$endpoint;

    $headers=[
        'Accept: application/json',
        'X-Session-Id: '.$token
    ];

    $payload=null;

    if ($action==='cancel') {
        $headers[]='Content-Type: application/json';
        $payload=json_encode(['comment'=>(string)$comment],JSON_UNESCAPED_UNICODE);
    }

    if ($action==='confirm') {
        $headers[]='Content-Type: application/json';
        $body57=['waitTime'=>$waitTime];
        // v18.57: kuller via Wolt Drive, same body as the official panel's confirmOrder.
        if ($woltPromiseId!==null) $body57['woltShipmentPromiseId']=ctype_digit($woltPromiseId)?(int)$woltPromiseId:$woltPromiseId;
        $payload=json_encode($body57);
    }

    $ch=curl_init($url);

    $opts=[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CUSTOMREQUEST=>'PUT',
        CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_TIMEOUT=>12,
        CURLOPT_SSL_VERIFYPEER=>true,
        CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>$headers
    ];

    if ($payload!==null) {
        $opts[CURLOPT_POSTFIELDS]=$payload;
    }

    curl_setopt_array($ch,$opts);

    $response=curl_exec($ch);
    $http=(int)curl_getinfo(
        $ch,CURLINFO_RESPONSE_CODE
    );
    $error=curl_errno($ch);

    curl_close($ch);

    // Timeout is an UNKNOWN result, never safe
    // to retry blindly.
    if ($error) {
        return [
            'accepted'=>false,
            'outcome'=>'unknown'
        ];
    }

    return [
        'accepted'=>$http>=200 && $http<300,
        'outcome'=>$http>=200 && $http<300
            ? 'acknowledged'
            : 'rejected'
    ];
}

/*
 * v18.57: Wolt Drive shipment promise, exactly like the official panel (getWoltShipmentPromise):
 *   POST https://peetripizza.ee/api/orders/{secure_id}/wolt-shipment-promise {"cookingTime":N}  → {id, pickup, dropOff:{…}}
 * Returns the promise id or null. Never logged (no ids, no addresses).
 */
function officialWoltPromise57(string $secureId,int $cookingTime,string $token): ?string {
    if (!preg_match('/^[A-Za-z0-9_-]{1,256}$/D',$secureId)) return null;
    $ch=curl_init(pp19900_site_url(pp19910_session_id()).'/api/orders/'.rawurlencode($secureId).'/wolt-shipment-promise');
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>json_encode(['cookingTime'=>$cookingTime]),
        CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_TIMEOUT=>15,
        CURLOPT_SSL_VERIFYPEER=>true,
        CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','X-Session-Id: '.$token],
    ]);
    $raw=curl_exec($ch);
    $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    $err=curl_errno($ch);
    curl_close($ch);
    if ($err||$http<200||$http>=300||!is_string($raw)||strlen($raw)>200000) return null;
    $j=json_decode($raw,true);
    if (!is_array($j)) return null;
    $id=$j['id']??($j['data']['id']??null);
    if (!is_scalar($id)) return null;
    $id=(string)$id;
    return preg_match('/^[A-Za-z0-9_-]{1,128}$/D',$id)?$id:null;
}

$lock=null;

try {
    // Serialize concurrent attempts for the same order.
    $lockPath=dirname(__DIR__).
        '/private_data/official-action-'.
        $branchId.'-'.hash('sha256',$localId).'.lock';

    $lock=fopen($lockPath,'c');

    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) {
        unset($GLOBALS['pp1833_ctx']); // a double tap is not a new attempt
        respond68(409,[
            'ok'=>false,
            'error'=>'action_in_progress'
        ]);
    }

    $officialBranch=officialGet68('pizzeria',$token);

    if ((int)($officialBranch['id']??0)!==pp19900_site_id($branchId)) {
        respond68(403,[
            'ok'=>false,
            'error'=>'branch_mismatch'
        ]);
    }

    $data=officialGet68('orders',$token);

    $orders=$data['orders']
        ??$data['data']
        ??$data;

    if (!is_array($orders)) {
        throw new RuntimeException('invalid_orders');
    }

    if (!array_is_list($orders)) {
        $orders=array_values($orders);
    }

    if (count($orders)>3000) {
        throw new RuntimeException('too_many_orders');
    }

    // v18.33: remember what the site shows for this order (status names are still unverified).
    foreach ($orders as $o33) {
        if (is_array($o33) && PP1768OfficialPreflight::localId($o33)===$localId) {
            $GLOBALS['pp1833_site_status']=is_scalar($o33['status']??null)?(string)$o33['status']:'?';
            $GLOBALS['pp1833_serving']=is_scalar($o33['serving']??null)?(string)$o33['serving']:'?';
            break;
        }
    }

    $preflight=PP1768OfficialPreflight::check(
        $orders,$localId,$action
    );

    if (!$preflight['ok']) {
        respond68(409,[
            'ok'=>false,
            'error'=>$preflight['reason'],
            'official_write'=>false
        ]);
    }

    // The upstream secure ID is intentionally
    // never returned to the browser.
    $matched=null;
    foreach ($orders as $order) {
        if (
            is_array($order) &&
            PP1768OfficialPreflight::localId($order)
                ===$localId
        ) {
            $matched=$order;
            break;
        }
    }

    if (!is_array($matched)) {
        throw new RuntimeException('mapping_failed');
    }

    $secure=$matched['secure_id']??null;

    if (!is_string($secure) || $secure==='') {
        throw new RuntimeException('secure_id_missing');
    }

    // v18.75: tell the customer by SMS / e-mail (switch 'notify', OFF by default). Runs after the answer, never blocks.
    // v19.72: «kinnitatud» only after the site really accepted the order (or sending is OFF and only our kitchen accepts);
    // «valmis» at once: the food is ready in the kitchen whatever the site answers.
    $pp19720_notify=static function() use($branchId,$action,$matched,$waitTime,$localId): void {
        try { require_once dirname(__DIR__).'/auth/notify-v1875.php'; pp1875_after_response($branchId,$action,$matched,is_int($waitTime)?$waitTime:null,is_string($localId)?$localId:null); } catch (Throwable $e75) {}
    };
    if ($action==='ready') $pp19720_notify();

    // v18.53: real write only when the 'status' switch is ON and the order is kaasa (takeaway).
    // Kuller Võta vastu needs a courier: v18.57 Wolt Drive (switch 'wolt'), otherwise the Peetri panel by hand.
    // v18.56.3: kuller Valmis (ready) and Üle antud (inDelivery) need no courier and are sent too.
    $pp1853_live=PP1768_OFFICIAL_WRITES || !empty($GLOBALS['pp1853_switch']);
    // v18.57: kuller Võta vastu through Wolt Drive when the separate switch 'wolt' is ON and the pizzeria has Wolt Drive.
    $pp1857_wolt=$pp1853_live && ($preflight['serving']??'')!=='takeaway' && $action==='confirm'
        && $branchId>0 && pp1843_switches($branchId)['wolt'] && !empty($officialBranch['wolt_drive_available']);
    if ($pp1857_wolt && is_int($waitTime) && $waitTime>60) {
        respond68(409,['ok'=>false,'error'=>'wolt_over_60','official_write'=>false]);
    }
    if ($pp1853_live && ($preflight['serving']??'')!=='takeaway' && $action==='confirm' && !$pp1857_wolt) {
        respond68(409,[
            'ok'=>false,
            'error'=>'delivery_manual',
            'official_write'=>false
        ]);
    }
    if ($pp1853_live && $action==='confirm' && (!is_int($waitTime) || $waitTime<5 || $waitTime>180)) {
        respond68(422,[
            'ok'=>false,
            'error'=>'invalid_wait_time',
            'official_write'=>false
        ]);
    }

    // v18.56.1: the site only accepts the official panel's times (10,15,20,30,40,50,60,70,80,90).
    // 25 was refused on 07.12 (order 261207-3) → round UP to the next official time, never shorter.
    if ($action==='confirm' && is_int($waitTime)) {
        $pp18561_snap=null;
        foreach ([10,15,20,30,40,50,60,70,80,90] as $pp18561_t) { if ($pp18561_t>=$waitTime) { $pp18561_snap=$pp18561_t; break; } }
        $waitTime=$pp18561_snap??90;
        if (isset($GLOBALS['pp1833_ctx']) && is_array($GLOBALS['pp1833_ctx'])) $GLOBALS['pp1833_ctx']['wait']=$waitTime;
    }

    if (!$pp1853_live && $action==='cancel') {
        respond68(409,['ok'=>false,'error'=>'sending_off','official_write'=>false]);
    }

    if (!$pp1853_live) {
        if ($action==='confirm') $pp19720_notify();
        // PP1768_GATEWAY_AUDIT_V1
        // No order IDs, secure IDs or customer data.
        $log=dirname(__DIR__).
            '/private_data/official-gateway-v1768.jsonl';

        $entry=json_encode([
            'at'=>date('c'),
            'action'=>$action,
            'result'=>'eligible_dry_run',
            'wait_time_supplied'=>is_int($waitTime),
            'official_write'=>false
        ]);

        if (is_string($entry)) {
            pp_log_append($log,$entry); // v19.65: newest 2000 lines
        }

        respond68(200,[
            'ok'=>true,
            'mode'=>'DRY_RUN',
            'action'=>$action,
            'current_status'=>$preflight['current_status'],
            'proposed_status'=>$preflight['proposed_status'],
            'branch_verified'=>true,
            'order_verified'=>true,
            'official_write'=>false
        ]);
    }

    $pp1857_promise=null;
    if (!empty($pp1857_wolt)) {
        $pp1857_promise=officialWoltPromise57($secure,(int)$waitTime,$token);
        if ($pp1857_promise===null) {
            respond68(409,['ok'=>false,'error'=>'wolt_unavailable','official_write'=>false]);
        }
    }

    $write=officialPut68(
        $secure,$action,
        $action==='confirm'?$waitTime:null,
        $token,
        $pp1853_live,
        ($preflight['proposed_status']??'')==='inDelivery',
        $pp1857_promise,
        $pp1860_comment
    );

    if (!$write['accepted']) {
        respond68(409,[
            'ok'=>false,
            'error'=>'write_'.$write['outcome'],
            'retry_safe'=>false
        ]);
    }
    if ($action==='confirm') $pp19720_notify(); // v19.72

    // Confirm the result with a fresh official GET.
    $fresh=officialGet68('orders',$token);
    $freshOrders=$fresh['orders']??$fresh['data']??$fresh;

    $verified=false;
    if ($action==='cancel' && is_array($freshOrders)) {
        $seen60=false;
        foreach ($freshOrders as $o60) { if (is_array($o60) && ($o60['secure_id']??null)===$secure) { $seen60=true; break; } }
        if (!$seen60) $verified=true;
    }

    if (is_array($freshOrders)) {
        foreach ($freshOrders as $order) {
            if (
                is_array($order) &&
                ($order['secure_id']??null)===$secure &&
                (($order['status']??null)===$preflight['proposed_status']
                 // v18.56.3: exact name of the "with courier" status is not seen yet → any move away from ready counts.
                 || ($preflight['proposed_status']==='inDelivery' && is_string($order['status']??null) && $order['status']!=='ready'))
            ) {
                $verified=true;
                break;
            }
        }
    }

    // v18.81: Robinsoni OS «Tühistatud» — the kitchen refused and the site confirmed it (reason kept for the owner only).
    if ($verified && $action==='cancel') {
        try { require_once dirname(__DIR__).'/auth/owner-v1881.php'; pp1881_mark_refused($branchId,(string)$localId,(string)$number,(string)$pp1860_comment); } catch (Throwable $e81) {}
    }

    respond68($verified?200:202,[
        'ok'=>$verified,
        'error'=>$verified?null:'not_verified',
        'mode'=>'LIVE',
        'official_write'=>true,
        'verified'=>$verified,
        'retry_safe'=>false
    ]);

} catch (Throwable $e) {
    respond68(502,[
        'ok'=>false,
        'error'=>'official_action_unavailable',
        'official_write_confirmed'=>false,
        'retry_safe'=>false
    ]);
} finally {
    if (is_resource($lock)) {
        flock($lock,LOCK_UN);
        fclose($lock);
    }
}
