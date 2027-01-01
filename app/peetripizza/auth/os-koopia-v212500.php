<?php
declare(strict_types=1);
/*
 * Robinsoni OS 21.0.25: copies of what the owner has entered (recipes, campaigns, contracts, invoices, settings).
 * Before this only the kitchen had copies (api/backup.php); the OS files had none.
 *  private_data/os-koopia/viimane/     the last readable version of every file
 *  private_data/os-koopia/2026-12-28/  how it was when the OS was first opened that day, 14 days
 *  private_data/os-koopia/enne/        what was replaced by the last «Võta tagasi»
 *  private_data/os-koopia/rikutud/     a damaged file, before it was replaced by its copy
 * Not copied on purpose: passwords, logins, tokens and managers (a copy could bring back a closed access) and complaints
 * (deleted on their own terms). Nothing is sent anywhere.
 */
const PP212500_DAYS=14;
const PP212500_MAX=8000000;
/** What can be taken back by hand: key => [name, files]. */
const PP212500_GROUPS=[
    'retseptid'=>['Retseptid ja omahind',['recipes-v19250','os-muud-retseptid-v209900','os-lisandid-v203200','os-suurused-v203000','os-omahind-v19960']],
    'reklaam'=>['Kampaaniad ja postitused',['os-kampaaniad-v19950','os-kuupitsa-v204100','os-valmis-v205300','os-tellimus-v205300','os-reklaam-v203700','os-sait30-v213600']],
    'ekraanid'=>['Ekraanid, küsimused, lahtiolekuajad',['os-ekraanid-v203800','os-kkk-v205500','os-raske-v206100','os-ajad-v203900']],
    'frantsiis'=>['Frantsiis: lepingud, tarnijad, partnerid, esitlus',['frantsiis-v19280','frantsiis-koolitus-v19280','frantsiis-esitlus-v19480','os-teekond-v204400','os-eksam-v204400','os-raamat-v204400','os-votjad-v205900','os-kysimus-v206900','os-kirjad-v206900','os-avamised-v19950']],
    'tapid'=>['Pitseeriate nimed, telefonid, märkmed',['owner-site-v1847','owner-contacts-v1890','os-phones-v1970','owner-daynotes-v1881','owner-memo-v19480','os-toob-v217200']],
];
/** Only repaired by itself when damaged. By hand it would do harm: used invoice numbers, printed QR codes, the schedule of the website, deleted photos. */
const PP212500_QUIET=['os-arved-v19960'=>'Arved','os-qr-v19960'=>'Plakatite QR-koodid','os-laud-v203900'=>'Lauamenüü QR-koodid','os-kysitlus-v203400'=>'Karbi QR-koodid','os-brandkaust-v203900'=>'Brändikausta link',
    'os-schedule-v1898'=>'Kodulehe ajakava','os-stop-v19320'=>'Tellimuste piirid','sell-v19360'=>'Mida pitseeria müüb','os-fotod-v204500'=>'Minu fotod','os-hinnad-v204500'=>'Trükitud hinnad','os-confirm-v19250'=>'Kinnitused','os-yleandmine-v205400'=>'Üleandmine','os-karbid-v209950'=>'Karbid','os-kiri-v19960'=>'Esmaspäeva kiri','os-google-v19960'=>'Google’i lingid','owner-tasks-v1881'=>'Ülesanded','owner-locations-v1847'=>'Pitseeriate nimekiri'];

function pp212500_pd(): string {return dirname(__DIR__).'/private_data';}
function pp212500_dir(string $sub=''): string {return pp212500_pd().'/os-koopia'.($sub!==''?'/'.$sub:'');}
/** file => name for the owner */
function pp212500_files(): array {
    $o=PP212500_QUIET;foreach(PP212500_GROUPS as [$n,$F])foreach($F as $f)$o[$f]=$n;return $o;
}
/** Cheap look at the first and last sign: a file cut in the middle or emptied never passes. */
function pp212500_looks_ok(string $path): bool {
    $h=@fopen($path,'rb');if(!$h)return true; // not ours to judge
    $n=(int)(fstat($h)['size']??0);$a=$n>0?ltrim((string)fread($h,16)):'';$z='';
    if($n>0){fseek($h,max(0,$n-16));$z=rtrim((string)fread($h,16)," \t\r\n");}
    fclose($h);
    return $a!==''&&$z!==''&&(($a[0]==='{'&&$z[-1]==='}')||($a[0]==='['&&$z[-1]===']'));
}
/** The text of a readable file, else null. Waits for nobody. */
function pp212500_text(string $path): ?string {
    $h=@fopen($path,'rb');if(!$h)return null;$s=null;
    if((int)(fstat($h)['size']??0)<=PP212500_MAX&&flock($h,LOCK_SH|LOCK_NB)){$s=(string)stream_get_contents($h);flock($h,LOCK_UN);}
    fclose($h);
    return $s!==null&&is_array(json_decode($s,true))?$s:null;
}
function pp212500_put(string $path,string $s): bool {
    $d=dirname($path);if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))return false;
    $t=$path.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($t,$s,LOCK_EX)!==strlen($s)||!@chmod($t,0600)||!@rename($t,$path)){@unlink($t);return false;}
    return true;
}
/** @return array{log?:array<int,array{n:string,at:int,from:string,auto:bool}>,uus?:string} */
function pp212500_state(): array {$j=json_decode((string)@file_get_contents(pp212500_dir().'/seis.json'),true);return is_array($j)?$j:[];}
function pp212500_note(array $names,string $from,bool $auto): void {
    $s=pp212500_state();$n=implode(', ',array_unique($names));
    $s['log']=array_slice([['n'=>$n,'at'=>time(),'from'=>$from,'auto'=>$auto],...(array)($s['log']??[])],0,5);
    if($auto)$s['uus']=$n;
    pp212500_put(pp212500_dir().'/seis.json',(string)json_encode($s,JSON_UNESCAPED_UNICODE));
}
/** Days with a copy, newest first. */
function pp212500_days(): array {
    $o=[];foreach(glob(pp212500_dir().'/20??-??-??',GLOB_ONLYDIR)?:[] as $d)$o[]=basename($d);rsort($o);return $o;
}
/** The newest readable copy of a file: [text, where] or null. */
function pp212500_best(string $f): ?array {
    foreach(['viimane',...pp212500_days()] as $d){$p=pp212500_dir($d).'/'.$f.'.json';if(is_file($p)&&($s=pp212500_text($p))!==null)return [$s,$d];}
    return null;
}
/** Damaged files get their last copy back. Runs before anything is read or saved, so a save can not write over the damage. */
function pp212500_heal(): array {
    $fixed=[];$from='';
    foreach(pp212500_files() as $f=>$name){
        $p=pp212500_pd().'/'.$f.'.json';if(!is_file($p)||pp212500_looks_ok($p))continue;
        $h=@fopen($p,'c+');if(!$h)continue;
        if(flock($h,LOCK_EX|LOCK_NB)){ // somebody is writing it right now: not damaged, only not ready
            $old=(string)stream_get_contents($h);
            if(!is_array(json_decode($old,true))&&($b=pp212500_best($f))!==null){
                if($old!=='')pp212500_put(pp212500_dir('rikutud').'/'.$f.'.json',$old);
                if(pp_rewrite($h,$b[0],$old)){$fixed[]=$name;$from=$b[1];}
            }
            flock($h,LOCK_UN);
        }
        fclose($h);
    }
    if($fixed)pp212500_note($fixed,$from,true);
    return $fixed;
}
/** Keeps the last readable version of what has changed, and once a day the whole set. */
function pp212500_keep(string $today): void {
    $last=pp212500_dir('viimane');$day=pp212500_dir($today);$new=!is_dir($day);$any=false;
    foreach(array_keys(pp212500_files()) as $f){
        $p=pp212500_pd().'/'.$f.'.json';$m=(int)@filemtime($p);if($m===0)continue;
        $c=$last.'/'.$f.'.json';$same=is_file($c)&&(int)@filemtime($c)===$m&&@filesize($c)===@filesize($p);
        if($same&&!$new)continue;
        $s=pp212500_text($p);if($s===null)continue;
        if(!$same&&pp212500_put($c,$s))@touch($c,$m);
        if($new)$any=pp212500_put($day.'/'.$f.'.json',$s)||$any;
    }
    if(!$new||!$any)return;
    foreach(array_slice(pp212500_days(),PP212500_DAYS) as $d){foreach(glob(pp212500_dir($d).'/*.json*')?:[] as $x)@unlink($x);@rmdir(pp212500_dir($d));}
    foreach(['enne','rikutud'] as $d)foreach(glob(pp212500_dir($d).'/*.json')?:[] as $x)if(time()-(int)@filemtime($x)>PP212500_DAYS*86400)@unlink($x);
    foreach(glob($last.'/*.json')?:[] as $x)if(!is_file(pp212500_pd().'/'.basename($x)))@unlink($x); // the owner emptied it: the copies of the days go one by one
}
/** On every opening of the OS. $tell: the owner is looking at a page, so it can be said. */
function pp212500_open(bool $tell): void {
    try{
        pp212500_heal();
        pp212500_keep((new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d'));
        if(!$tell)return;
        $s=pp212500_state();if(($s['uus']??'')==='')return;
        $GLOBALS['pp206500_note']=['t'=>time(),'k'=>'bad','x'=>'Fail oli rikutud, taastasin varukoopia: '.$s['uus'].'. Kontrolli viimast muudatust.'];
        unset($s['uus']);pp212500_put(pp212500_dir().'/seis.json',(string)json_encode($s,JSON_UNESCAPED_UNICODE));
    }catch(Throwable $x){error_log('[Peetri os-koopia] '.get_class($x));}
}
/** «Võta tagasi»: the files of one group as they were on that day; what is there now is kept as «enne». */
function pp212500_back(string $group,string $day): bool {
    if(!isset(PP212500_GROUPS[$group])||!preg_match('/^(20\d\d-\d\d-\d\d|enne)$/D',$day))return false;
    [$name,$F]=PP212500_GROUPS[$group];$get=[];
    foreach($F as $f)if(($s=pp212500_text(pp212500_dir($day).'/'.$f.'.json'))!==null)$get[$f]=$s;
    if(!$get)return false;
    foreach($get as $f=>$s){ // first everything there is now, only then the first change
        $p=pp212500_pd().'/'.$f.'.json';if(!is_file($p))continue;
        $now=pp212500_text($p);if($now===null||!pp212500_put(pp212500_dir('enne').'/'.$f.'.json',$now))return false;
    }
    $ok=true;foreach($get as $f=>$s)$ok=pp212500_put(pp212500_pd().'/'.$f.'.json',$s)&&$ok;
    if($ok)pp212500_note([$name],$day,false);
    return $ok;
}
function pp212500_day(string $d): string {
    return $d==='viimane'?'viimasest koopiast':($d==='enne'?'enne eelmist tagasivõtmist':(int)substr($d,8,2).'.'.substr($d,5,2));
}
/** Seaded → Andmed. */
function pp212500_html(string $csrf,DateTimeZone $tz): string {
    $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$D=pp212500_days();
    if(!$D)return '';
    $enne=(bool)glob(pp212500_dir('enne').'/*.json');$o='<details class="fo78 ko125" id="koopia"><summary><h2>Võta varukoopiast tagasi</h2><small>'.count($D).' '.(count($D)===1?'päev':'päeva').'</small></summary><div class="in80">'
        .'<p class="hint95">Kui midagi kustus või läks valesti: vali, mis ja mis päevast. Päeva koopia on tehtud siis, kui OS sel päeval esimest korda avati. Praegune seis jääb alles, nii et saad ka selle tagasi võtta.</p>'
        .'<form method="post" class="ko125f"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="ko-tagasi">'
        .'<label>Mis<select name="mis" required><option value="">Vali</option>';
    foreach(PP212500_GROUPS as $k=>[$n])$o.='<option value="'.$k.'">'.$e($n).'</option>';
    $o.='</select></label><label>Päev<select name="paev" required><option value="">Vali</option>';
    if($enne)$o.='<option value="enne">Enne eelmist tagasivõtmist</option>';
    foreach($D as $d)$o.='<option value="'.$d.'">'.$e(pp212500_day($d)).'</option>';
    $o.='</select></label><button type="submit">Võta tagasi</button></form>';
    $L=(array)(pp212500_state()['log']??[]);
    if($L){$o.='<ul class="ko125l">';foreach($L as $r)$o.='<li>'.$e((new DateTimeImmutable('@'.(int)$r['at']))->setTimezone($tz)->format('j.m H:i').' '.$r['n'].', '.pp212500_day((string)$r['from']).(!empty($r['auto'])?' (fail oli rikutud)':'')).'</li>';$o.='</ul>';}
    return $o.'</div></details>';
}
