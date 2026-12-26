<?php
// v19.9 CLI only: why did a kitchen tablet ask for the password? Shows the short login journal (no passwords, no
// tokens, no customer data).
//   php tools/login-log.php          -> last 40 events + today's count per pizzeria
//   php tools/login-log.php 200      -> last 200 events
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/auth/bootstrap.php';
date_default_timezone_set('Europe/Tallinn');
$n=max(1,min(500,(int)($argv[1]??40)));
$what=[
 'login_form'=>'logiti parooliga sisse (seade meelde)','login_form_once'=>'logiti parooliga sisse (EI jäetud meelde)',
 'logout'=>'vajutati „Logi välja”','session_end'=>'oma sessioon lõppes (14 p / 2 p kasutamata)',
 'restore_ok'=>'tahvel logis ise uuesti sisse','login_qr'=>'uus tahvel logis sisse QR-koodiga','relogin_ok'=>'saidi sisselogimine uuendati taustal',
 'relogin_network'=>'sait ei vastanud uuele sisselogimisele','relogin_denied'=>'sait keeldus (parool? ajutine viga?)',
 'denied_forgotten'=>'sait keeldus 10 min järjest: seade unustati','hidden_forgotten'=>'pitseeria peidetud: seade unustati',
 'site_401'=>'sait: sisselogimine aegus','site_401_gate'=>'sait: aegus, uus katse alles tehti','site_401_left'=>'sait: aegus, uuesti sisse ei saanud',
 'aegus_ok'=>'„Logi sisse” ribalt: sisse ise','aegus_wait'=>'„Logi sisse” ribalt: ootab, vormi ei näidatud','aegus_form'=>'„Logi sisse” ribalt: parooli vorm (seade polnud meeles)',
];
$names=[];foreach(pp_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
$rows=pp1990_log_read();
if(!$rows){fwrite(STDOUT,"Sündmusi veel pole.\n");exit(0);}
foreach(array_slice($rows,-$n) as $r){
 [$t,$pid,$ev,$dev]=$r+[0,0,'','-'];
 fwrite(STDOUT,sprintf("%s  %-14s  %-6s  %s\n",date('d.m H:i:s',(int)$t),$pid?($names[$pid]??(string)$pid):'-',$dev,$what[$ev]??$ev));
}
$today=strtotime('today');$sum=[];
foreach($rows as $r)if((int)$r[0]>=$today)$sum[(int)$r[1]][(string)$r[2]]=($sum[(int)$r[1]][(string)$r[2]]??0)+1;
if($sum){fwrite(STDOUT,"\nTäna:\n");foreach($sum as $pid=>$evs){$parts=[];foreach($evs as $e=>$c)$parts[]="$e $c";fwrite(STDOUT,'  '.($pid?($names[$pid]??(string)$pid):'-').': '.implode(', ',$parts)."\n");}}
