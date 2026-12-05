<?php
// v18.46 CLI only: set the Omaniku keskus password. Usage over SSH:  php tools/omanik-seadista.php
// The password is asked (hidden) and only its hash is saved, outside the web folder (peetri_owner_auth.php).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/auth/bootstrap.php';
if (!function_exists('shell_exec')) {fwrite(STDERR,"Requires interactive terminal.\n");exit(1);}
fwrite(STDOUT,"Omaniku keskuse UUS parool (ei paista ekraanil, vähemalt 10 märki): ");
$pw=rtrim((string)shell_exec('stty -echo; head -n 1 /dev/tty; stty echo'),"\r\n");fwrite(STDOUT,"\n");
if (strlen($pw)<10 || strlen($pw)>256) {fwrite(STDERR,"Parool peab olema 10-256 märki.\n");exit(1);}
fwrite(STDOUT,"Korda parooli: ");
$pw2=rtrim((string)shell_exec('stty -echo; head -n 1 /dev/tty; stty echo'),"\r\n");fwrite(STDOUT,"\n");
if (!hash_equals($pw,$pw2)) {fwrite(STDERR,"Paroolid ei klapi.\n");exit(1);}
$file=pp1847_owner_file();
$data="<?php\nreturn ".var_export(['hash'=>password_hash($pw,PASSWORD_DEFAULT),'set_at'=>date(DATE_ATOM)],true).";\n";
if (file_put_contents($file,$data,LOCK_EX)===false) {fwrite(STDERR,"Ei saa kirjutada: $file\n");exit(1);}
chmod($file,0600);
fwrite(STDOUT,"Valmis. Omaniku keskus: https://www.crestudio.ee/peetripizza/omanik.php\n");
