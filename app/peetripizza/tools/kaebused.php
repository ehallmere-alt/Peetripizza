<?php
// v19.53 CLI only: read new complaint letters from the connected Gmail box (Robinsoni OS → Kaebused).
// Optional: the Kaebused page does the same at most once a minute while it is open.
//   php tools/kaebused.php        -> read now, print how many new letters
//   cron, every minute:  * * * * * php /www/apache/domains/www.crestudio.ee/htdocs/peetripizza/tools/kaebused.php -q
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/auth/bootstrap.php';
require dirname(__DIR__).'/auth/os-kaebused-v19530.php';
$quiet=in_array('-q',$argv,true);
if(!pp19530_gmail_ready()){if(!$quiet)fwrite(STDOUT,"Gmail pole ühendatud (Robinsoni OS → Kaebused → Seaded).\n");exit(0);}
$n=pp19530_poll(true);
if($quiet)exit(0);
$s=pp19530_state();
fwrite(STDOUT,"Uusi kirju: $n\n".($s['err']!==''?"Viga: ".($s['err']==='gauth'?'Gmail ei lase sisse, ühenda uuesti':'Gmail ei vastanud')."\n":''));
