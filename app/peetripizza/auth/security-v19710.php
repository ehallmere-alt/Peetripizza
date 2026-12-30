<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.42
/*
 * Peetri Pizza v19.71 — security pack (owner 20.12 «Го все» on the audit of 19.12):
 *  1. Vault: everything that opens a door somewhere else (peetripizza.ee logins of every pizzeria in private_data/os-feed and
 *     in the PHP session files, the bonus session, the Messente API password) is stored encrypted (AES-256-GCM). The key is
 *     one random file OUTSIDE the web folder (peetri_vault.key next to peetri_staff_auth.php); a stolen copy of private_data
 *     alone opens nothing. Old plain values are still read and get encrypted on the next write.
 *  2. Password guessing is limited per account too (a pizzeria, the owner page), not only per IP.
 *  3. Logins to Robinsoni OS are journaled (time, owner/Juhataja, browser, ok/wrong) + «Logi kõik seadmed välja».
 *  4. «Logi tahvlid välja» per pizzeria: remembered tablets, their sessions and the kept site login are dropped.
 *  6. Daily clean-up by age + what we keep (Robinsoni OS → Seaded → Andmed).
 * No customer data is written by this file. Nothing is sent to peetripizza.ee.
 */
const PP19710_ACCOUNT_FAILS=20;   // wrong passwords per account per hour, from the whole internet
const PP19710_ACCOUNT_SPAN=3600;
const PP19710_BACKUP_DAYS=60;     // ~/peetri-backups/patch-* older than this are deleted
const PP19710_ORPHAN_DAYS=30;     // remember/ and os-feed/ files not used for this long

function pp19710_pd(): string {return dirname(__DIR__).'/private_data';}

// ------------------------------------------------------------------ 1. vault
function pp19710_key_file(): string {
    $out=dirname(__DIR__,3).'/peetri_vault.key';
    if(is_file($out)||(is_dir(dirname($out))&&is_writable(dirname($out))))return $out;
    return pp19710_pd().'/vault-v19710.key'; // the hosting allows nothing above the site: closed to the web, but next to the data
}
function pp19710_key_outside(): bool {return !str_starts_with(pp19710_key_file(),pp19710_pd());}
/** The 32-byte key, created once. null = no openssl or the key cannot be stored (then values stay as they were). */
function pp19710_key(): ?string {
    static $k=false;if($k!==false)return $k;
    $k=null;
    if(!function_exists('openssl_encrypt')||!in_array('aes-256-gcm',openssl_get_cipher_methods(),true))return null;
    $f=pp19710_key_file();
    if(is_file($f)){$raw=(string)@file_get_contents($f);$b=base64_decode(trim($raw),true);if(is_string($b)&&strlen($b)===32)$k=$b;return $k;}
    $dir=dirname($f);if(!is_dir($dir)&&!@mkdir($dir,0700,true))return null;
    $b=random_bytes(32);$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,base64_encode($b)."\n",LOCK_EX)===false)return null;
    @chmod($tmp,0600);
    // two requests at once: link() never replaces a file, so the first key stays and both read it (20.99.6; a rename could swap the key under an open session)
    if(!(function_exists('link')&&@link($tmp,$f))&&!is_file($f))@rename($tmp,$f);
    @unlink($tmp);clearstatcache(true,$f);
    $raw=(string)@file_get_contents($f);$b2=base64_decode(trim($raw),true);
    if(is_string($b2)&&strlen($b2)===32)$k=$b2;
    return $k;
}
function pp19710_sealed(string $v): bool {return str_starts_with($v,'pv1:');}
/** Encrypt. Already sealed or no key -> returned as it is. */
function pp19710_seal(string $plain): string {
    if($plain===''||pp19710_sealed($plain))return $plain;
    $k=pp19710_key();if($k===null)return $plain;
    $iv=random_bytes(12);$tag='';
    $ct=openssl_encrypt($plain,'aes-256-gcm',$k,OPENSSL_RAW_DATA,$iv,$tag,'pp19710');
    return is_string($ct)?'pv1:'.base64_encode($iv.$tag.$ct):$plain;
}
/** Decrypt. A plain (old) value comes back as it is; a sealed one that does not open (key changed) -> ''. */
function pp19710_open(string $v): string {
    if(!pp19710_sealed($v))return $v;
    $k=pp19710_key();$b=base64_decode(substr($v,4),true);
    if($k===null||!is_string($b)||strlen($b)<29)return '';
    $p=openssl_decrypt(substr($b,28),'aes-256-gcm',$k,OPENSSL_RAW_DATA,substr($b,0,12),substr($b,12,16),'pp19710');
    return is_string($p)?$p:'';
}
/** PHP session files are written through the vault (they hold the peetripizza.ee and bonus logins of each tablet). */
final class PP19710_Session extends SessionHandler {
    public function read(string $id): string|false {
        $d=parent::read($id);
        return is_string($d)?pp19710_open($d):$d;
    }
    public function write(string $id,string $data): bool {
        return parent::write($id,$data===''?'':pp19710_seal($data));
    }
}
function pp19710_session_handler(): void {
    static $done=false;if($done)return;$done=true;
    if(pp19710_key()===null||ini_get('session.save_handler')!=='files')return;
    session_set_save_handler(new PP19710_Session(),true);
}

// ------------------------------------------------------------------ 2. guessing per account
function pp19710_limit_file(): string {return pp19710_pd().'/login-limit-v19710.json';}
/** @param callable(array):array $fn */
function pp19710_limit_edit(callable $fn): array {
    $dir=pp19710_pd();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return [];
    $h=@fopen(pp19710_limit_file(),'c+');if(!$h)return [];
    if(!flock($h,LOCK_EX)){fclose($h);return [];}
    $d=json_decode((string)stream_get_contents($h),true);$d=is_array($d)?$d:[];
    $now=time();
    foreach($d as $k=>$list){$d[$k]=array_values(array_filter((array)$list,static fn($t)=>is_int($t)&&$now-$t<PP19710_ACCOUNT_SPAN));if(!$d[$k])unset($d[$k]);}
    $d=$fn($d);
    pp214200_put($h,json_encode($d));flock($h,LOCK_UN);fclose($h);
    @chmod(pp19710_limit_file(),0600);
    return $d;
}
/** true = this account has had too many wrong passwords in the last hour (whatever the IP). */
function pp19710_account_blocked(string $acct): bool {
    $d=pp19710_limit_edit(static fn(array $d):array=>$d);
    return count($d[$acct]??[])>=PP19710_ACCOUNT_FAILS;
}
function pp19710_account_fail(string $acct): void {
    pp19710_limit_edit(static function(array $d)use($acct):array{$d[$acct][]=time();$d[$acct]=array_slice($d[$acct],-100);return $d;});
}
function pp19710_account_ok(string $acct): void {
    pp19710_limit_edit(static function(array $d)use($acct):array{unset($d[$acct]);return $d;});
}
function pp19710_account_fails(string $acct): int {return count(pp19710_limit_edit(static fn(array $d):array=>$d)[$acct]??[]);}

// ------------------------------------------------------------------ 3. Robinsoni OS logins
function pp19710_login_log_file(): string {return pp19710_pd().'/os-logins-v19710.jsonl';}
/** One line per OS login try. No password, no full IP (the last part is cut off). */
function pp19710_login_log(string $who,bool $ok,string $name=''): void {
    $dir=pp19710_pd();if(!is_dir($dir))return;
    $ip=(string)($_SERVER['REMOTE_ADDR']??'');
    if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4))$ip=preg_replace('/\.\d+$/','.x',$ip);
    elseif(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV6))$ip=implode(':',array_slice(explode(':',$ip),0,3)).':…';
    else $ip='';
    $line=json_encode(['at'=>time(),'who'=>$who,'ok'=>$ok,'n'=>mb_substr($name,0,40,'UTF-8'),'ua'=>pp19710_ua((string)($_SERVER['HTTP_USER_AGENT']??'')),'ip'=>$ip],JSON_UNESCAPED_UNICODE);
    if(is_string($line)&&function_exists('pp_log_append'))pp_log_append(pp19710_login_log_file(),$line,1000);
}
/** «iPhone · Safari», «Windows · Chrome» — enough to recognise one's own device. */
function pp19710_ua(string $ua): string {
    $os=match(true){str_contains($ua,'iPhone')=>'iPhone',str_contains($ua,'iPad')=>'iPad',str_contains($ua,'Android')=>'Android',
        str_contains($ua,'Windows')=>'Windows',str_contains($ua,'Mac OS')=>'Mac',str_contains($ua,'Linux')=>'Linux',default=>'?'};
    $br=match(true){str_contains($ua,'Edg/')=>'Edge',str_contains($ua,'Firefox')=>'Firefox',str_contains($ua,'Chrome')||str_contains($ua,'CriOS')=>'Chrome',
        str_contains($ua,'Safari')=>'Safari',default=>''};
    return $br!==''?$os.' · '.$br:$os;
}
/** Newest first. */
function pp19710_login_rows(int $max=30): array {
    $f=pp19710_login_log_file();if(!is_file($f))return [];
    $rows=[];foreach(array_reverse(file($f,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[]) as $l){$j=json_decode($l,true);if(is_array($j))$rows[]=$j;if(count($rows)>=$max)break;}
    return $rows;
}
/** «Logi kõik seadmed välja»: every OS session (owner and Juhataja) and every remembered owner phone ends. */
function pp19710_epoch_file(): string {return pp19710_pd().'/os-epoch-v19710.json';}
function pp19710_os_epoch(): int {$j=json_decode((string)@file_get_contents(pp19710_epoch_file()),true);return is_array($j)?(int)($j['os']??0):0;}
function pp19710_os_logout_all(): bool {
    $j=json_decode((string)@file_get_contents(pp19710_epoch_file()),true);$j=is_array($j)?$j:[];
    $j['os']=time();$tmp=pp19710_epoch_file().'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($j),LOCK_EX)===false)return false;
    @chmod($tmp,0600);if(!@rename($tmp,pp19710_epoch_file()))return false;
    @unlink(pp19710_pd().'/owner-devices-v18490.json');
    return true;
}
/** Called when an OS session starts: remember when it started. */
function pp19710_os_session_mark(): void {$_SESSION['pp19710_os']=time();}
/** false = this OS session is older than the last «Logi kõik seadmed välja». */
function pp19710_os_session_ok(): bool {
    $ep=pp19710_os_epoch();if($ep<1)return true;
    return (int)($_SESSION['pp19710_os']??0)>=$ep;
}

// ------------------------------------------------------------------ 4. tablets of one pizzeria
function pp19710_kitchen_epoch(int $pid): int {
    $j=json_decode((string)@file_get_contents(pp19710_epoch_file()),true);
    return is_array($j)?(int)($j['k'][(string)$pid]??0):0;
}
/** Every remembered tablet of this pizzeria forgets the password, its open sessions end, the kept site login is deleted. */
function pp19710_kitchen_logout(int $pid): int {
    if($pid<1)return 0;
    $j=json_decode((string)@file_get_contents(pp19710_epoch_file()),true);$j=is_array($j)?$j:[];
    $j['k'][(string)$pid]=time();$tmp=pp19710_epoch_file().'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode($j),LOCK_EX)!==false){@chmod($tmp,0600);@rename($tmp,pp19710_epoch_file());}
    $n=0;
    foreach(glob(pp19710_pd().'/remember/*.json')?:[] as $f){$r=json_decode((string)@file_get_contents($f),true);if(is_array($r)&&(int)($r['pid']??0)===$pid&&@unlink($f))$n++;}
    @unlink(pp19710_pd().'/os-feed/'.$pid.'.json');
    return $n;
}
/** Remembered tablets of a pizzeria (file count, no decryption). */
function pp19710_kitchen_devices(int $pid): int {
    $n=0;foreach(glob(pp19710_pd().'/remember/*.json')?:[] as $f){$r=json_decode((string)@file_get_contents($f),true);if(is_array($r)&&(int)($r['pid']??0)===$pid)$n++;}
    return $n;
}

// ------------------------------------------------------------------ 6. clean-up by age, what we keep
/** Once a day (Robinsoni OS open, or tools/cleanup.php): delete what is past its time. Returns counts. */
function pp19710_cleanup(bool $force=false): array {
    $pd=pp19710_pd();$mark=$pd.'/cleanup-v19710.json';$now=time();
    $last=json_decode((string)@file_get_contents($mark),true);
    if(!$force&&is_array($last)&&$now-(int)($last['at']??0)<86400)return (array)($last['n']??[]);
    $n=['remember'=>0,'osfeed'=>0,'sessions'=>0,'backups'=>0,'tmp'=>0,'locks'=>0];
    foreach(glob($pd.'/remember/*.json')?:[] as $f){$r=json_decode((string)@file_get_contents($f),true);
        $used=is_array($r)?(int)($r['used']??0):0;if($now-max($used,(int)@filemtime($f))>PP19710_ORPHAN_DAYS*86400&&@unlink($f))$n['remember']++;}
    foreach(glob($pd.'/os-feed/*.json')?:[] as $f)if($now-(int)@filemtime($f)>PP19710_ORPHAN_DAYS*86400&&@unlink($f))$n['osfeed']++;
    $max=defined('PP_SESSION_MAX')?PP_SESSION_MAX:1209600;
    foreach(glob($pd.'/sessions/sess_*')?:[] as $f)if($now-(int)@filemtime($f)>$max&&@unlink($f))$n['sessions']++;
    // v19.72: one empty lock file per order and nothing ever removed them
    foreach(glob($pd.'/official-action-*.lock')?:[] as $f)if($now-(int)@filemtime($f)>2*86400&&@unlink($f))$n['locks']++;
    foreach(glob($pd.'/{,*/}*.tmp',GLOB_BRACE)?:[] as $f)if($now-(int)@filemtime($f)>86400&&@unlink($f))$n['tmp']++;
    // ~/peetri-backups: copies the update command made before each patch (code only). Only patch-* folders are touched.
    $root=dirname(__DIR__);
    foreach(array_unique([dirname($root,2).'/peetri-backups',dirname($root).'/peetri-backups']) as $bd){
        foreach(glob($bd.'/patch-*',GLOB_ONLYDIR)?:[] as $d)if($now-(int)@filemtime($d)>PP19710_BACKUP_DAYS*86400&&pp19710_rmdir($d))$n['backups']++;
    }
    $q48=$pd.'/tahvel-qr-v204800.json';if(is_file($q48)&&$now-(int)@filemtime($q48)>3600)@unlink($q48); // v20.48: used up long ago
    foreach(glob($pd.'/*.vigane-*')?:[] as $f)if($now-(int)@filemtime($f)>30*86400)@unlink($f); // v21.0.42: damaged files put aside can hold names: 30 days
    @file_put_contents($mark,json_encode(['at'=>$now,'n'=>$n]),LOCK_EX);@chmod($mark,0600);
    return $n;
}
function pp19710_rmdir(string $d): bool {
    if(is_link($d))return @unlink($d);
    foreach(scandir($d)?:[] as $x){if($x==='.'||$x==='..')continue;$p=$d.'/'.$x;if(is_dir($p)&&!is_link($p))pp19710_rmdir($p);else @unlink($p);}
    return @rmdir($d);
}
/** Robinsoni OS → Seaded → Andmed: what is kept, where, how, for how long. */
function pp19710_data_rows(): array {
    $kaebDays=defined('PP19530_KEEP_DAYS')?PP19530_KEEP_DAYS:180;
    return [
        ['Pitseeriate paroolid','ei hoita','Iga tahvel sisestab ise. Meelde jäetud tahvlil krüpteeritud, võti ainult tahvlis.','30 päeva kasutamata'],
        ['Peetri saidi sisselogimised (tahvlid, OS)','krüpteeritud','Võti väljaspool saidi kausta.','3 päeva kasutamata'],
        ['Pitseeria parool „OS loeb ise”','krüpteeritud','Ainult kui omanik selle sisestas. Ainult lugemiseks, ei näidata kunagi.','kuni kustutad'], // v19.75
        ['Omaniku ja juhatajate paroolid','ainult räsi','Parooli ennast ei salvestata.','kuni kustutad'],
        ['SMS-i, Gmaili ja AI võtmed','väljaspool saidi kausta','SMS-i parool krüpteeritud.','kuni kustutad'],
        ['Kliendi telefon ja aadress','ei hoita','Ainult köögi ekraanil ja tšekis. Tšekk kustub pärast printimist.','30 min'],
        ['Kliendi eesnimi, märkus ja tellimus (Valmis · üle antud)','köögi andmed','Ainult selle pitseeria köök. Telefoninumbrit märkusest ei hoita.','31 päeva'], // v19.81: note
        ['Kaebused (e-post, nimi, tekst, foto)','privaatne kaust','Omanik ja selle pitseeria juhataja. Foto kustub kaebuse sulgemisel.',$kaebDays.' päeva pärast sulgemist'],
        ['Tellimuste numbrid, summad, makseviis','ilma kliendita','Statistika ja aruanded.','70 päeva'],
        ['Hinded (tähed)','ainult numbrid','','viimased 5000'],
        ['Kodulehe menüü ja hinnad','avalik info','Loetud avalikult kodulehelt. Kliendi andmeid pole.','30 päeva uuendamata'], // v19.88
        ['Pitseeriate telefonid kodulehelt','avalik info','Viimane number, mida koduleht näitas. Kliendi andmeid pole.','kuni number muutub'], // 21.0.18
        ['Uue kodulehe 3.0 kontseptsioon','ilma kliendita','Üks HTML-fail ja sinu valikud avalehele, avaneb ainult omanikule. Päris kodulehega pole seotud.','kuni kustutad'], // v21.0.34
        ['Pitsade läbimõõdud ja lisandite grammid','ainult numbrid','','kuni kustutad'], // v20.30, v20.32
        ['Lülitite kontrolli märked','ilma kliendita','Lüliti, pitseeria ja kuupäev.','kuni võtad tagasi'], // v20.32
        ['Kampaaniad ja uute pitseeriate nimekirjad','ilma kliendita','Kampaaniad, kuupäevad, reklaami kulu ja avamise sammud.','kuni kustutad'], // v19.95
        ['Postituste plaan','ilma kliendita','Pitsa, hind, tekst ja kuupäev. Midagi ei postitata ise.','120 päeva'], // v20.37
        ['Plakatite QR-koodi avamised','ainult arv päevas','IP-aadressi ega seadet ei hoita.','400 päeva'], // v19.96
        ['Hinne tellimuse lehelt (tärnid ja sõna)','ilma kliendita','Tellimuse number ja päev. Nime, telefoni ega IP-aadressi ei hoita.','400 päeva'], // v20.46
        ['Karbi QR-koodi vastused','ainult arv päevas','Nime, telefoni, IP-aadressi ega seadet ei hoita.','400 päeva'], // v20.34
        ['Ekraanide kavad, pildid ja videod','ilma kliendita','Ekraani aadress on salajane. Näitab ainult menüüd ja sinu faile.','kuni kustutad'], // v20.38
        ['Lauamenüü avamised, pühade ajad, brändikausta link','ilma kliendita','Avamistest ainult arv päevas, IP-aadressi ega seadet ei hoita.','400 päeva / kuni kustutad'], // v20.39
        ['Uue tahvli QR-kood','ainult räsi','Kehtib 10 minutit ja ühe korra. Parooli koodis pole.','1 päev'], // v20.48
        ['Täna lehe järjekord','ilma kliendita','Iga kasutaja valitud osad.','kuni muudad'], // v20.44
        ['Kuu pitsa ja uue pitsa sammud','ilma kliendita','Pitsa nimi, kuupäev ja otsus.','kuni kustutad'], // v20.41
        ['Raske olukorra reeglid','köögi reeglid','Sinu kinnitatud tekstid köögile. Kliendi andmeid pole.','kuni muudad'], // v20.61
        ['Korduvate küsimuste vastused','avalik info','Sinu kinnitatud tekstid. Kliendi andmeid pole.','kuni muudad'], // v20.55
        ['Minu fotod','ilma kliendita','Asukoht ja kaamera andmed võetakse fotolt maha.','kuni kustutad'], // v20.45
        ['Trükitud hinnad','avalik info','Mis hinnad olid menüül või plakatil printimise päeval.','400 päeva'], // v20.45
        ['Kampaania valmisoleku märked, tellimused trükikojale','ilma kliendita','Mis on väljas, mis tellitud ja mitu tükki.','kuni kustutad / viimased 60'], // v20.53
        ['Frantsiisi kandidaadid (nimi, telefon, e-post)','privaatne kaust','Näeb ainult omanik. Partneri teekond.','kuni kustutad'], // v20.47
        ['Partnerid (ettevõte, kontaktisik, telefon, e-post)','privaatne kaust','Näeb ainult omanik.','kuni kustutad'], // v20.59
        ['Küsimus partneritele ja kirjade tekstid','ilma kliendita','Ettevõtte vastus „jah” või „ei”. Isikliku lingi võti on krüpteeritud.','viimased 50 / kuni kustutad'], // v20.69
        ['Lehtede avamised ja sinu valikud','ainult numbrid','Mitu korda lehte avati, ilma nimeta. Mis lehed ja aruanded sa peitsid.','31 päeva / kuni muudad'], // v20.73
        ['Pitseeria üleandmine','ettevõtte nimi','Kuupäev ja tehtud sammud. Paroole ega telefone pole.','kuni kustutad'], // v20.54
        ['Eksami tulemused','töötaja nimi ja punktid','Omanik ja selle pitseeria juhataja.','viimased 1000'], // v20.47
        ['Standardite raamatu tekstid ja fotod','ilma kliendita','','kuni kustutad'], // v20.47
        ['Koostisosade hinnad, esmaspäeva kirja aadress, Google’i lingid','ilma kliendita','Ainult omanik näeb ja muudab.','kuni kustutad'],
        ['Näidised tühjades kohtades','ei salvestata','Joonistatakse ainult ekraanile. Hoitakse ainult valikut „Peida”.','—'], // v20.6
        ['Frantsiisiarved','ettevõtete andmed','Nimi, registrikood, summa. Kliendi andmeid pole.','ei kustu ise (raamatupidamine 7 aastat)'],
        ['Logid (staatused, sait, sisselogimised)','ilma telefoni ja tokenita','','viimased 1000–2000 rida'],
        ['OS-i varukoopiad','privaatne kaust','Retseptid, kampaaniad, frantsiis, arved ja seaded. Mida kustutad, kaob ka koopiatest. Paroole ja kaebusi koopiates pole.','14 päeva'], // v21.0.25
        ['Köögi varukoopiad','privaatne kaust','','14 päeva'],
        ['Uuenduste varukoopiad (~/peetri-backups)','ainult kood','',PP19710_BACKUP_DAYS.' päeva'],
    ];
}
