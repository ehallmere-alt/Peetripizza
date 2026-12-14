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
$n=pp1901_poll($ids,true);
if($quiet)exit(0);
fwrite(STDOUT,"Loetud: $n\n");
foreach($ids as $id){$s=pp1901_state($id);
 fwrite(STDOUT,sprintf("  %d: %s\n",$id,$s['dead']?'saidi sisselogimine aegunud (oota, kuni tahvel logib sisse)':($s['at']?'viimati loetud '.date('H:i:s',$s['at']):'pole veel loetud')));}
if(!$ids)fwrite(STDOUT,"  Ühtegi pitseeriat pole veel: tahvel peab korra LIVE avama.\n");
