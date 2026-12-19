<?php
// 19.53 test mock for Google (OAuth token, Gmail API) and the Claude API. Never contacts the real services.
// State lives next to this file: mock-kb-inbox.json (written by the test), mock-kb-sent.json, mock-kb-ai.json, mock-kb-calls.json.
declare(strict_types=1);
$D=__DIR__;$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$m=$_SERVER['REQUEST_METHOD'];$body=(string)file_get_contents('php://input');
$J=static function(int $c,array $b){http_response_code($c);header('Content-Type: application/json');echo json_encode($b,JSON_UNESCAPED_UNICODE);exit;};
$rd=static fn(string $f,$d=[])=>is_file("$D/$f")?(json_decode((string)file_get_contents("$D/$f"),true)??$d):$d;
$wr=static fn(string $f,$v)=>file_put_contents("$D/$f",json_encode($v,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
$calls=$rd('mock-kb-calls.json');$calls[]=$m.' '.$path;$wr('mock-kb-calls.json',$calls);
if($path==='/token'&&$m==='POST'){parse_str($body,$q);
    if(($q['grant_type']??'')==='authorization_code'){if(($q['code']??'')!=='good-code')$J(400,['error'=>'invalid_grant']);$J(200,['access_token'=>'at1','refresh_token'=>'rt1','expires_in'=>3600]);}
    if(($q['grant_type']??'')==='refresh_token'&&($q['refresh_token']??'')==='rt1')$J(200,['access_token'=>'at2','expires_in'=>3600]);
    $J(400,['error'=>'invalid_grant']);}
if(str_starts_with($path,'/gmail/')){
    $auth=$_SERVER['HTTP_AUTHORIZATION']??'';if(!in_array($auth,['Bearer at1','Bearer at2'],true))$J(401,['error'=>['code'=>401]]);
    $p=substr($path,strlen('/gmail/gmail/v1/users/me'));$inbox=$rd('mock-kb-inbox.json');
    if($p==='/profile')$J(200,['emailAddress'=>'kaebused.test@example.com']);
    if($p==='/messages'&&$m==='GET'){$o=[];foreach(array_reverse($inbox) as $x)$o[]=['id'=>$x['id'],'threadId'=>$x['threadId']];$J(200,['messages'=>$o]);}
    if($p==='/messages/send'&&$m==='POST'){$s=$rd('mock-kb-sent.json');$j=json_decode($body,true);$s[]=['threadId'=>$j['threadId']??'','mime'=>base64_decode(strtr($j['raw']??'','-_','+/'))];$wr('mock-kb-sent.json',$s);$J(200,['id'=>'sent'.count($s),'threadId'=>$j['threadId']??'']);}
    if($p==='/watch'&&$m==='POST'){$J(200,['historyId'=>'1','expiration'=>(string)((time()+7*86400)*1000)]);}
    if(preg_match('~^/messages/([^/]+)/attachments/([^/]+)$~',$p,$mm)){foreach($inbox as $x)if($x['id']===$mm[1]&&isset($x['_att'][$mm[2]]))$J(200,['data'=>$x['_att'][$mm[2]]]);$J(404,[]);}
    if(preg_match('~^/messages/([^/]+)$~',$p,$mm)){foreach($inbox as $x)if($x['id']===$mm[1]){unset($x['_att']);$J(200,$x);}$J(404,[]);}
    $J(404,[]);}
if($path==='/ai'&&$m==='POST'){
    $j=json_decode($body,true);$a=$rd('mock-kb-ai.json');$a[]=['key'=>$_SERVER['HTTP_X_API_KEY']??'','version'=>$_SERVER['HTTP_ANTHROPIC_VERSION']??'','req'=>$j];$wr('mock-kb-ai.json',$a);
    if(($_SERVER['HTTP_X_API_KEY']??'')!=='sk-ant-test-key-1234567890')$J(401,['type'=>'error']);
    $txt=(string)($j['messages'][0]['content']??'');
    $low=mb_strtolower($txt,'UTF-8');$cat=str_contains($low,'külm')?'kulm':(str_contains($low,'wrong')?'vale':(str_contains($low,'ждали')?'ootamine':'muu'));
    $out=['category'=>$cat,'language'=>preg_match('/\p{Cyrillic}/u',$txt)?'ru':(str_contains($txt,'Tere')?'et':'en'),'summary'=>['kulm'=>'Pitsad tulid külmana, karp oli märg','vale'=>'Tuli vale pitsa (Hawaii, mitte Kana Pesto)','ootamine'=>'Tellimust ootas peaaegu 2 tundi, keegi ei helistanud'][$cat]??'Muu mure','order_number'=>'','pizzeria'=>str_contains($txt,'Kose')?'Kose':(str_contains($txt,'Kolde')?'Kolde Selver':'')];
    $J(200,['id'=>'msg_1','type'=>'message','role'=>'assistant','stop_reason'=>'end_turn','content'=>[['type'=>'text','text'=>json_encode($out,JSON_UNESCAPED_UNICODE)]]]);}
$J(404,['path'=>$path]);
