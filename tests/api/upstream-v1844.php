<?php
// Test-only router: handles v18.44 write endpoints locally and forwards legacy read fixtures to :8099.
$mode=@trim((string)@file_get_contents(__DIR__.'/mode.txt'))?:'ok';
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
function mock_reply(int $status,array $body): never {http_response_code($status);header('Content-Type: application/json');echo json_encode($body,JSON_UNESCAPED_UNICODE);exit;}
function mock_read(string $name,array $fallback=[]): array {$v=@json_decode((string)@file_get_contents(__DIR__.'/'.$name),true);return is_array($v)?$v:$fallback;}
function mock_write(string $name,array $value): bool {return @file_put_contents(__DIR__.'/'.$name,json_encode($value,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),LOCK_EX)!==false;}

// 19.29: Messente stand-in (tests/api/v19290.py points api.messente.com here). Keeps every SMS body in sms-v19290.json.
if($path==='/v1/omnimessage'&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if(($_SERVER['PHP_AUTH_USER']??'')!=='api-user')mock_reply(401,['errors'=>[['code'=>'103']]]);
    $b=json_decode((string)file_get_contents('php://input'),true);$all=mock_read('sms-v19290.json');$all[]=$b;mock_write('sms-v19290.json',$all);
    mock_reply(201,['omnimessage_id'=>'m'.count($all),'to'=>$b['to']??'']);
}
// 19.72: orders of the status gateway and a receipt with half slices, only while tests/api/v19720.py runs (gw-v19720.json).
if(is_file(__DIR__.'/gw-v19720.json')){
    $gw=mock_read('gw-v19720.json');
    if($path==='/api/pizzeria')mock_reply(200,['id'=>65,'name'=>'Kose']);
    if($path==='/api/orders')mock_reply(200,['orders'=>$gw['orders']]);
    if(preg_match('~^/api/orders/([a-z0-9-]+)/(confirmed|ready)$~',$path,$m)){
        if($mode==='gw-refuse')mock_reply(422,['error'=>'refused']);
        foreach($gw['orders'] as $i=>$o)if($o['secure_id']===$m[1])$gw['orders'][$i]['status']=$m[2];
        mock_write('gw-v19720.json',$gw);mock_reply(200,['success'=>true]);
    }
    if($path==='/api/bonus/invoices/closed')mock_reply(200,[
        ['number'=>'HALF-1','total'=>6,'timeClosed'=>'2026-12-01T10:10:00+02:00','slicesEarnedBy'=>null,'rows'=>[['description'=>'Väike','quantity'=>1,'totalSlices'=>0.5]]],
        ['number'=>'HALF-3','total'=>18,'timeClosed'=>'2026-12-01T10:20:00+02:00','slicesEarnedBy'=>null,'rows'=>[['description'=>'Väike','quantity'=>1,'totalSlices'=>0.5],['description'=>'Väike','quantity'=>1,'totalSlices'=>0.5],['description'=>'Suur','quantity'=>2,'totalSlices'=>2]]]]);
}
// 19.91: two sites with the SAME pizzeria numbers, only while tests/api/v19890.py runs (two-sites-v19890.json = {site:{id:{name,..}}}).
// Every call is written to two-sites-v19890.log as JSON lines: site, method, path, body, login.
if(is_file(__DIR__.'/two-sites-v19890.json')&&preg_match('~^(/pappa)?(/api/.*)$~',$path,$mm)){
    $site=$mm[1]!==''?'pappa':'peetri';$ap=$mm[2];$m=$_SERVER['REQUEST_METHOD']??'GET';$tok=(string)($_SERVER['HTTP_X_SESSION_ID']??'');
    $b=json_decode((string)file_get_contents('php://input'),true);$S=mock_read('two-sites-v19890.json');
    file_put_contents(__DIR__.'/two-sites-v19890.log',json_encode(['site'=>$site,'m'=>$m,'path'=>$ap,'body'=>$b,'tok'=>$tok])."\n",FILE_APPEND|LOCK_EX);
    if($mode==='pappa-down'&&$site==='pappa')mock_reply(503,['error'=>'down']);
    if($ap==='/api/pizzeria-list'){$o=[];foreach($S[$site] as $i=>$n)$o[]=['id'=>(int)$i,'name'=>$n,'region'=>['name'=>'Tallinn'],'wait_time_minutes'=>$site==='pappa'?40:20,'is_temporarily_closed'=>false,'missingToppingIds'=>[3],'missingSimpleProductIds'=>[],'opening_hours'=>[]];mock_reply(200,$o);}
    if($ap==='/api/pizzeria-login'){$i=(string)($b['pizzeriaId']??'');if(isset($S[$site][$i])&&($b['password']??'')===$site.'-pass')mock_reply(200,['success'=>true,'sessionId'=>'tok-'.$site.'-'.$i.'-'.bin2hex(random_bytes(4))]);mock_reply(401,['error'=>'bad']);}
    if(!preg_match('/^tok-'.$site.'-(\d+)-/',$tok,$tm))mock_reply(401,['error'=>'session']);
    if($ap==='/api/orders')mock_reply(200,['orders'=>[['id'=>9001,'order_number'=>strtoupper($site[0].$site[1]).'-1','status'=>'pending','time_sent'=>date('c',time()-300),'estimated_minutes'=>20,'total_amount'=>$site==='pappa'?31:15,'customer_name'=>$site==='pappa'?'Pappa Klient':'Peetri Klient','products'=>[['name'=>'Pepperoni (large)','quantity'=>1,'addedToppings'=>[['id'=>3,'name'=>'Topping']]]],'delivery_type'=>'takeaway']]]);
    if($ap==='/api/pizzeria'){if($m!=='GET')mock_reply(200,['success'=>true]);mock_reply(200,['id'=>(int)$tm[1],'name'=>$S[$site][$tm[1]],'wait_time_minutes'=>$site==='pappa'?40:20,'is_temporarily_closed'=>false,'missingToppingIds'=>[3],'missingSimpleProductIds'=>[],'opening_hours'=>[]]);}
    if($ap==='/api/toppings')mock_reply(200,[['id'=>3,'name'=>$site==='pappa'?'Pappa juust':'Peetri sink']]);
    if($ap==='/api/simple-products')mock_reply(200,[['id'=>11,'name'=>$site==='pappa'?'Pappa limonaad':'Coca-Cola 0,5l']]);
    mock_reply($m==='GET'?404:200,['success'=>true]);
}
// 19.88: public pages of peetripizza.ee and (under /pappa) pappapizza.ee, only while tests/api/v19880.py runs. Files menu88/<brand>-<page>.html;
// every hit goes to menu88/hits.log (method, path, cookie, session header). mode «menu88-down» = 503 for both.
if(is_dir(__DIR__.'/menu88')&&preg_match('~^(/pappa)?/(telli|kampaania|p%C3%BCsisoodustused|pizzeria/([a-z0-9-]+))$~',$path,$mm)||(is_dir(__DIR__.'/menu88')&&preg_match('~^(/pappa)/(api/pizzeria-list)$~',$path,$mm))){
    file_put_contents(__DIR__.'/menu88/hits.log',$_SERVER['REQUEST_METHOD'].' '.$path.' cookie='.($_SERVER['HTTP_COOKIE']??'').' sid='.($_SERVER['HTTP_X_SESSION_ID']??'')."\n",FILE_APPEND|LOCK_EX);
    if($mode==='menu88-down'){http_response_code(503);echo 'down';exit;}
    $f=__DIR__.'/menu88/'.($mm[1]!==''?'pappa':'peetri').'-'.($mm[3]??($mm[2]==='telli'?'telli':($mm[2]==='api/pizzeria-list'?'points':($mm[2]==='kampaania'?'kampaania':'pysi')))).'.html';
    if(!is_file($f)){http_response_code(404);echo 'no';exit;}
    header('Content-Type: text/html; charset=utf-8');readfile($f);exit;
}
// 19.86: «OS saadab ise» — several mock pizzerias, each with its own login 'tok-<id>-xxxxxxxx', only while tests/api/v19860.py runs.
// mode «site86-down» = /api/pizzeria answers 503; «list86-stale» = the public list ignores what was changed.
if(is_file(__DIR__.'/site-v19860.json')){
    $S=mock_read('site-v19860.json',['pz'=>[],'puts'=>[]]);$m=($_SERVER['REQUEST_METHOD']??'GET');
    $tok=(string)($_SERVER['HTTP_X_SESSION_ID']??'');$pid=preg_match('/^tok-(\d+)-/',$tok,$mm)?$mm[1]:'';
    if($path==='/api/pizzeria-login'&&$m==='POST'){$b=json_decode((string)file_get_contents('php://input'),true);$i=(string)($b['pizzeriaId']??'');
        if(isset($S['pz'][$i])&&($b['password']??'')==='right-pass'){$S['logins'][]=$i;mock_write('site-v19860.json',$S);mock_reply(200,['success'=>true,'sessionId'=>'tok-'.$i.'-'.bin2hex(random_bytes(4))]);}
        mock_reply(401,['error'=>'bad']);}
    if($path==='/api/pizzeria-list'){$o=[];$base=$S['public']??$S['pz'];foreach(($mode==='list86-stale'?$base:$S['pz']) as $i=>$z)$o[]=['id'=>(int)$i,'name'=>'P'.$i,'wait_time_minutes'=>$z['wait_time_minutes'],'is_temporarily_closed'=>$z['is_temporarily_closed'],'missingToppingIds'=>$z['missingToppingIds'],'missingSimpleProductIds'=>$z['missingSimpleProductIds'],'opening_hours'=>[]];mock_reply(200,$o);}
    if($path==='/api/orders'&&$pid!==''){if(!isset($S['pz'][$pid])||in_array($tok,$S['dead']??[],true))mock_reply(401,['error'=>'session']);mock_reply(200,['orders'=>[]]);}
    if(in_array($path,['/api/pizzeria','/api/missing-toppings','/api/missing-simple-products'],true)){
        if($pid===''||!isset($S['pz'][$pid])||in_array($tok,$S['dead']??[],true))mock_reply(401,['error'=>'session']);
        if($path==='/api/pizzeria'&&$mode==='site86-down')mock_reply(503,['error'=>'down']);
        if($m==='PUT'){$b=json_decode((string)file_get_contents('php://input'),true);if(!is_array($b))mock_reply(422,['error'=>'json']);
            foreach(['is_temporarily_closed','wait_time_minutes','missingToppingIds','missingSimpleProductIds'] as $k)if(array_key_exists($k,$b))$S['pz'][$pid][$k]=$b[$k];
            $S['puts'][]=['id'=>$pid,'path'=>$path,'body'=>$b];mock_write('site-v19860.json',$S);mock_reply(200,['success'=>true]);}
        if($path==='/api/pizzeria')mock_reply(200,['id'=>(int)$pid]+$S['pz'][$pid]);
        mock_reply(405,['error'=>'method']);
    }
}
// 19.36: PUT missing toppings / simple products of the same mock pizzeria. mode «missing-ignored» = 200 but nothing kept (read-back test)
if(in_array($path,['/api/missing-toppings','/api/missing-simple-products'],true)&&($_SERVER['REQUEST_METHOD']??'GET')==='PUT'&&is_file(__DIR__.'/pizzeria-v1970.json')){
    if(empty($_SERVER['HTTP_X_SESSION_ID']))mock_reply(401,['error'=>'session']);
    $pz=mock_read('pizzeria-v1970.json',['id'=>65,'puts'=>[]]);$b=json_decode((string)file_get_contents('php://input'),true);if(!is_array($b))mock_reply(422,['error'=>'json']);
    $f=$path==='/api/missing-toppings'?'missingToppingIds':'missingSimpleProductIds';
    if($mode!=='missing-ignored'&&isset($b[$f])&&is_array($b[$f]))$pz[$f]=array_values($b[$f]);
    $pz['puts'][]=[$path=>$b];mock_write('pizzeria-v1970.json',$pz);if($mode==='answer-lost')mock_reply(504,['error'=>'lost']);mock_reply(200,['success'=>true]);
}
// 19.7: GET/PUT /api/pizzeria for the kitchen's own pizzeria (KINNI / Ooteaeg from Robinsoni OS through the tablet)
if($path==='/api/pizzeria'&&is_file(__DIR__.'/pizzeria-v1970.json')){ // only while tests/api/v1970.py runs
    if(empty($_SERVER['HTTP_X_SESSION_ID']))mock_reply(401,['error'=>'session']);
    $pz=mock_read('pizzeria-v1970.json',['id'=>65,'is_temporarily_closed'=>false,'wait_time_minutes'=>20,'puts'=>[]]);
    if($mode==='site-503')mock_reply(503,['error'=>'down']); // 21.0.51
    if(($_SERVER['REQUEST_METHOD']??'GET')==='PUT'){$b=json_decode((string)file_get_contents('php://input'),true);if(!is_array($b))mock_reply(422,['error'=>'json']);
        foreach(['is_temporarily_closed','wait_time_minutes'] as $k)if(array_key_exists($k,$b))$pz[$k]=$b[$k];$pz['puts'][]=$b;mock_write('pizzeria-v1970.json',$pz);}
    $o=$pz;unset($o['puts']);mock_reply(200,$o);
}
if($path==='/api/simple-products')mock_reply(200,[
    ['id'=>11,'name'=>'Coca-Cola 0,5l'],
    ['id'=>99,'name'=>'#99']
]);
if($path==='/api/internal-orders'&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    if($mode==='orders-401')mock_reply(401,['error'=>'session']); // 21.0.51
    if(empty($_SERVER['HTTP_X_SESSION_ID']))mock_reply(401,['error'=>'session']);
    $body=json_decode((string)file_get_contents('php://input'),true);
    $rows=mock_read('internal-orders.json',[]);
    $rows[]=['items'=>$body['items']??[]];
    mock_write('internal-orders.json',$rows);
    if($mode==='internal-ambiguous')mock_reply(500,['error'=>'mock_response_lost_after_accept']);
    mock_reply(200,['success'=>true]);
}
if($path==='/api/bonus/login'&&($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    $body=json_decode((string)file_get_contents('php://input'),true);
    if(!empty($body['password']))mock_reply(200,['sessionId'=>'mock-bonus-session']);
    mock_reply(401,['error'=>'mock_login_required']);
}
if(str_starts_with($path,'/api/bonus/')){
    if(($_SERVER['HTTP_X_SESSION_ID']??'')!=='mock-bonus-session')mock_reply(401,['error'=>'session']);
    if($path==='/api/bonus/session')mock_reply(200,['isLoggedIn'=>true]);
    if($path==='/api/bonus/invoices/closed')mock_reply(200,[
        ['number'=>'MOCK-CLOSED-1','total'=>20,'timeOpened'=>'2026-12-01T10:00:00+02:00','timeClosed'=>'2026-12-01T10:10:00+02:00','slicesEarnedBy'=>null,'rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>10]]],
        ['number'=>'MOCK-CLOSED-AMBIG','total'=>18,'timeOpened'=>'2026-12-01T11:00:00+02:00','timeClosed'=>'2026-12-01T11:10:00+02:00','slicesEarnedBy'=>null,'rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>10]]],
        ['number'=>'MOCK-CLOSED-USED','total'=>18,'timeOpened'=>'2026-12-01T12:00:00+02:00','timeClosed'=>'2026-12-01T12:10:00+02:00','slicesEarnedBy'=>'staff','rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>10]]]
    ]);
    if($path==='/api/bonus/invoices/open')mock_reply(200,[
        ['number'=>'MOCK-OPEN-1','total'=>20,'timeOpened'=>'2026-12-01T13:00:00+02:00','timeClosed'=>null,'slicesSpentBy'=>null,'rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>0]]],
        ['number'=>'MOCK-OPEN-2','total'=>25,'timeOpened'=>'2026-12-01T13:10:00+02:00','timeClosed'=>null,'slicesSpentBy'=>null,'rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>0]]],
        ['number'=>'MOCK-OPEN-USED','total'=>20,'timeOpened'=>'2026-12-01T13:20:00+02:00','timeClosed'=>null,'slicesSpentBy'=>'staff','rows'=>[['description'=>'Pizza','quantity'=>1,'totalSlices'=>0]]]
    ]);
    if(preg_match('~^/api/bonus/customers/([A-Za-z0-9_-]+)(?:/slices/(earn|spend))?$~',$path,$m)){
        $customer=$m[1];$action=$m[2]??'';
        if($action==='')mock_reply(200,['id'=>$customer,'name'=>'Mock Customer','sliceBalance'=>20]);
        if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')mock_reply(405,['error'=>'method']);
        $body=json_decode((string)file_get_contents('php://input'),true);$invoice=(string)($body['ccInvoiceNumber']??'');
        if($mode==='bonus-refused')mock_reply(422,['message'=>'Tšekk on liiga vana']);
        $ops=mock_read('bonus-ops.json',[]);
        foreach($ops as $op)if(($op['action']??'')===$action&&($op['invoice']??'')===$invoice)mock_reply(409,['error'=>'duplicate']);
        $ops[]=['action'=>$action,'invoice'=>$invoice,'customer'=>$customer];mock_write('bonus-ops.json',$ops);
        if($mode==='bonus-ambiguous'&&$invoice==='MOCK-CLOSED-AMBIG')mock_reply(500,['error'=>'mock_response_lost_after_accept']);
        mock_reply(200,['success'=>true]);
    }
}

// Existing read-only fixtures continue to be served by the legacy test mock on loopback :8099.
if(!function_exists('curl_init'))mock_reply(503,['error'=>'curl_unavailable']);
$uri=$_SERVER['REQUEST_URI']??'/';$method=$_SERVER['REQUEST_METHOD']??'GET';$headers=[];
foreach(function_exists('getallheaders')?(getallheaders()?:[]):[] as $name=>$value){
    if(in_array(strtolower($name),['host','content-length','connection'],true))continue;
    $headers[]=$name.': '.$value;
}
$ch=curl_init('http://127.0.0.1:8099'.$uri);
$options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false];
$body=(string)file_get_contents('php://input');if($body!=='')$options[CURLOPT_POSTFIELDS]=$body;
curl_setopt_array($ch,$options);$response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
if(!is_string($response))mock_reply(502,['error'=>'legacy_mock_unavailable']);
http_response_code($status?:502);header('Content-Type: application/json');echo $response;
