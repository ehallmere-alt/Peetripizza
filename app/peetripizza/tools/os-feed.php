<?php
// v19.1 CLI only: Robinsoni OS reads the pizzerias' orders from peetripizza.ee (read-only), without the kitchen tablet
// and without anyone having Robinsoni OS open. Optional: the OS page already does the same while it is open.
//   php tools/os-feed.php            -> read now (pizzerias that are due), print what happened
//   cron, every minute:  * * * * * php /www/apache/domains/www.crestudio.ee/htdocs/peetripizza/tools/os-feed.php -q
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/auth/bootstrap.php';
require dirname(__DIR__).'/auth/os-feed-v1901.php';
$quiet=in_array('-q',$argv,true);
$ids=[];foreach(glob(pp1901_dir().'/*.json')?:[] as $f)if(preg_match('~/(\d+)\.json$~',$f,$m))$ids[]=(int)$m[1];
// v19.75: pizzerias with a password saved in Robinsoni OS («OS loeb ise») are read even before any tablet
require_once dirname(__DIR__).'/auth/os-pass-v19750.php';foreach(array_keys(pp19750_all()) as $pid)$ids[]=(int)$pid;$ids=array_values(array_unique($ids));
$n=pp1901_poll($ids,true);
// v20.95: today's dough orders too, twice an hour (GET only)
require_once dirname(__DIR__).'/auth/os-v1941.php';pp1941_dough_poll($ids,1800);
// v19.86: «OS saadab ise» — pizzerias with that switch ON get their KINNI / Ava / Ooteaeg / Otsas / Lahtiolekuaeg also from cron
require_once dirname(__DIR__).'/auth/os-site-v19860.php';$n86=pp19860_background(pp19860_all_on());
if(!$quiet&&$n86)fwrite(STDOUT,"OS saatis ise: $n86\n");
if($quiet)exit(0);
fwrite(STDOUT,"Loetud: $n\n");
foreach($ids as $id){$s=pp1901_state($id);
 fwrite(STDOUT,sprintf("  %d: %s\n",$id,$s['dead']?'saidi sisselogimine aegunud (oota, kuni tahvel logib sisse)':($s['at']?'viimati loetud '.date('H:i:s',$s['at']):'pole veel loetud')));}
if(!$ids)fwrite(STDOUT,"  Ühtegi pitseeriat pole veel: tahvel peab korra LIVE avama.\n");
