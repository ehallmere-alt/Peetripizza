<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.75 — owner 12.12: «клиент должен знать, что заказ принят, когда будет готов и что готов,
 * даже когда страница статуса на сайте закрыта».
 * peetripizza.ee has no push to the phone, so we tell the customer ourselves, from OUR server:
 *   SMS   — through Messente (Estonian SMS company, https://messente.com). Costs money per SMS, account + API user
 *           are the owner's own. POST https://api.messente.com/v1/omnimessage, HTTP Basic (API username/password).
 *   e-mail— free (PHP mail() of the hosting), only if the order from peetripizza.ee carries the customer's e-mail.
 * When: «Võta vastu» → «kinnitatud, valmib umbes kell HH:MM»; «Valmis» → «on valmis» (kaasa only; kuller: Wolt/courier tells).
 * Hooked into api/official-status-gateway-v1768.php, which every tablet already calls on Võta vastu / Valmis.
 * Behind the per-pizzeria switch 'notify' (OFF by default) + optional «test number only» (everyone else is skipped).
 * Each order+step is sent once (private_data/notify-sent-v1875-<id>.json). Journal without phone/e-mail
 * (only the last 2 digits) in private_data/notify-v1875-<id>.jsonl. The API password lives OUTSIDE the site folder
 * (peetri_notify_auth.json next to peetri_staff_auth.php) when the server allows it, otherwise in private_data (denied by .htaccess).
 */

const PP1875_DEFAULTS=['sms_user'=>'','sms_pass'=>'','sender'=>'','accept'=>true,'ready'=>true,'test_phone'=>'','email_on'=>false,'email_from'=>''];

function pp1875_dir(): string {return dirname(__DIR__).'/private_data';}
function pp1875_auth_file(): string {
    $outside=dirname(__DIR__,3).'/peetri_notify_auth.json';
    if(is_file($outside)||(is_dir(dirname($outside))&&is_writable(dirname($outside))))return $outside;
    return pp1875_dir().'/notify-auth-v1875.json';
}
function pp1875_settings(): array {
    $f=pp1875_auth_file();
    $j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    $s=PP1875_DEFAULTS;
    if(is_array($j))foreach(PP1875_DEFAULTS as $k=>$v){if(isset($j[$k])&&gettype($j[$k])===gettype($v))$s[$k]=$j[$k];}
    return $s;
}
function pp1875_save_settings(array $s): bool {
    $f=pp1875_auth_file();$dir=dirname($f);
    if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $clean=PP1875_DEFAULTS;foreach(PP1875_DEFAULTS as $k=>$v){if(isset($s[$k])&&gettype($s[$k])===gettype($v))$clean[$k]=$s[$k];}
    $json=json_encode($clean,JSON_UNESCAPED_UNICODE);
    if(!is_string($json))return false;
    $tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(@file_put_contents($tmp,$json,LOCK_EX)!==strlen($json)){@unlink($tmp);return false;}
    @chmod($tmp,0600);
    if(!@rename($tmp,$f)){@unlink($tmp);return false;}
    return true;
}
function pp1875_sms_ready(array $s): bool {return $s['sms_user']!==''&&$s['sms_pass']!=='';}
function pp1875_email_ready(array $s): bool {return $s['email_on']&&filter_var($s['email_from'],FILTER_VALIDATE_EMAIL)!==false;}

/** Estonian mobile → +372…; anything else must already be international. null = not a usable number. */
function pp1875_phone(string $raw): ?string {
    $raw=trim($raw);if($raw==='')return null;
    $plus=str_starts_with($raw,'+')||str_starts_with($raw,'00');
    $d=preg_replace('/\D/','',$raw)??'';
    if(str_starts_with($raw,'00'))$d=substr($d,2);
    if(!$plus){
        if(preg_match('/^372[5-9]\d{6,7}$/D',$d))$plus=true;
        elseif(preg_match('/^5\d{6,7}$/D',$d)){$d='372'.$d;$plus=true;}
    }
    if(!$plus||!preg_match('/^[1-9]\d{7,14}$/D',$d))return null;
    return '+'.$d;
}
function pp1875_mask(?string $p): string {return $p===null?'—':'…'.substr($p,-2);}

function pp1875_order_phone(array $o): string {
    if(!function_exists('pp_kitchen_customer_phone'))require_once dirname(__DIR__).'/api/customer-name.php';
    return function_exists('pp_kitchen_customer_phone')?pp_kitchen_customer_phone($o):'';
}
function pp1875_order_email(array $o): ?string {
    foreach(['customer_email','customerEmail','email','client_email','contact_email'] as $k){$v=$o[$k]??null;if(is_string($v)&&filter_var(trim($v),FILTER_VALIDATE_EMAIL))return trim($v);}
    foreach(['customer','client','contact','user'] as $k){$c=$o[$k]??null;if(!is_array($c))continue;
        foreach(['email','customer_email'] as $f){$v=$c[$f]??null;if(is_string($v)&&filter_var(trim($v),FILTER_VALIDATE_EMAIL))return trim($v);}}
    return null;
}
function pp1875_brand_name(int $loc): string {
    if(!function_exists('pp1848_brand')&&is_file(__DIR__.'/owner-v1847.php'))require_once __DIR__.'/owner-v1847.php';
    return function_exists('pp1848_brand')&&pp1848_brand($loc)==='pappa'?'Pappa Pizza':'Peetri Pizza';
}
/** Letters an SMS can carry without doubling the price (GSM-7): õ is not one of them. */
function pp1875_gsm(string $t): string {return strtr($t,['õ'=>'o','Õ'=>'O','š'=>'s','Š'=>'S','ž'=>'z','Ž'=>'Z','–'=>'-','—'=>'-','„'=>'"','”'=>'"','“'=>'"']);}

/** The text for one step. null = nothing to say for this order (kuller Valmis: the courier/Wolt tells the customer). */
function pp1875_text(string $brand,string $action,array $o,?int $wait,int $now): ?string {
    $num=$o['order_number']??$o['number']??'';
    $num=is_scalar($num)?preg_replace('/[^A-Za-z0-9-]/','',(string)$num):'';
    $n=$num!==''?' #'.$num:'';
    $serving=strtolower((string)($o['serving']??''));
    $kuller=$serving!==''&&!str_contains($serving,'take')&&!str_contains($serving,'pick');
    $tz=new DateTimeZone('Europe/Tallinn');
    if($action==='ready'){
        if($kuller)return null;
        return $brand.': tellimus'.$n.' on valmis! Ootame sind.';
    }
    if($action!=='confirm')return null;
    $at=null;
    $pre=strtolower(trim((string)($o['timing']??'')))==='preorder';
    $exp=$o['time_expected']??null;
    if($pre&&is_string($exp)&&($t=strtotime($exp))!==false)$at=$t;
    elseif(is_int($wait)){
        $at=$now+$wait*60;
        if($kuller){$dm=$o['estimated_delivery_minutes']??null;$at=is_numeric($dm)&&(int)$dm>0&&(int)$dm<180?$at+(int)$dm*60:null;}
    }
    $hm=$at!==null?(new DateTimeImmutable('@'.$at))->setTimezone($tz)->format('H:i'):null;
    if($kuller)return $brand.': tellimus'.$n.' on kinnitatud.'.($hm?' Kuller toob selle umbes kell '.$hm.'.':'');
    return $brand.': tellimus'.$n.' on kinnitatud.'.($hm?' Valmib umbes kell '.$hm.'.':'').' Anname teada, kui on valmis.';
}

/** Messente. Returns ['ok'=>bool,'err'=>string] (err = short code, never the message or number). */
function pp1875_send_sms(array $s,string $to,string $text): array {
    if(!function_exists('curl_init'))return ['ok'=>false,'err'=>'curl'];
    $msg=['channel'=>'sms','text'=>pp1875_gsm($text)];
    if($s['sender']!=='')$msg['sender']=$s['sender'];
    $body=json_encode(['to'=>$to,'messages'=>[$msg]],JSON_UNESCAPED_UNICODE);
    $h=curl_init('https://api.messente.com/v1/omnimessage');
    curl_setopt_array($h,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>10,CURLOPT_USERPWD=>$s['sms_user'].':'.$s['sms_pass'],
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $raw=curl_exec($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$errno=curl_errno($h);curl_close($h);
    if($errno)return ['ok'=>false,'err'=>'pole ühendust'];
    $j=is_string($raw)?json_decode($raw,true):null;
    if($code>=200&&$code<300&&is_array($j)&&isset($j['omnimessage_id']))return ['ok'=>true,'err'=>''];
    $e=is_array($j)&&is_array($j['errors'][0]??null)?(string)($j['errors'][0]['code']??''):'';
    $map=['103'=>'vale kasutaja/parool','102'=>'keelatud (konto/saatja nimi)','105'=>'vigased andmed (saatja nimi?)','106'=>'andmed puudu'];
    return ['ok'=>false,'err'=>$map[$e]??('http '.$code)];
}
function pp1875_send_email(array $s,string $to,string $brand,string $text): array {
    if(!function_exists('mail'))return ['ok'=>false,'err'=>'mail puudub'];
    $subj=function_exists('mb_encode_mimeheader')?mb_encode_mimeheader($brand.': tellimus','UTF-8','B'):$brand;
    $from=$s['email_from'];
    $hdr="From: ".(function_exists('mb_encode_mimeheader')?mb_encode_mimeheader($brand,'UTF-8','B'):'Pizza')." <$from>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $ok=@mail($to,$subj,$text."\r\n",$hdr,'-f'.$from);
    return ['ok'=>$ok,'err'=>$ok?'':'mail()'];
}

function pp1875_journal(int $loc,array $row): void {
    $dir=pp1875_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return;
    $f=$dir.'/notify-v1875-'.$loc.'.jsonl';
    $row=['at'=>date(DATE_ATOM)]+$row;
    $line=json_encode($row,JSON_UNESCAPED_UNICODE);if(!is_string($line))return;
    $lines=is_file($f)?(file($f,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[]):[];
    $lines[]=$line;$lines=array_slice($lines,-300);
    @file_put_contents($f,implode("\n",$lines)."\n",LOCK_EX);@chmod($f,0600);
}
function pp1875_journal_read(int $loc,int $max=30): array {
    $f=pp1875_dir().'/notify-v1875-'.$loc.'.jsonl';
    $out=[];foreach(array_reverse(is_file($f)?(file($f,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[]):[]) as $l){$j=json_decode($l,true);if(is_array($j))$out[]=$j;if(count($out)>=$max)break;}
    return $out;
}
/** true = this order+step was not sent yet (and is now marked). */
function pp1875_claim(int $loc,string $key): bool {
    $dir=pp1875_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=$dir.'/notify-sent-v1875-'.$loc.'.json';
    $lock=@fopen($f.'.lock','c');if(!$lock||!flock($lock,LOCK_EX))return false;
    try{
        $j=is_file($f)?json_decode((string)@file_get_contents($f),true):[];if(!is_array($j))$j=[];
        $h=hash('sha256',$key);
        if(isset($j[$h]))return false;
        $cut=time()-4*86400;$j=array_filter($j,static fn($t)=>is_int($t)&&$t>$cut);
        $j[$h]=time();
        @file_put_contents($f,json_encode($j),LOCK_EX);@chmod($f,0600);
        return true;
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}

/** Called from the status gateway with the order as peetripizza.ee gave it. Never throws, never echoes. */
function pp1875_on_status(int $loc,string $action,array $order,?int $wait): void {
    try{
        if($loc<1||!in_array($action,['confirm','ready'],true))return;
        if(!function_exists('pp1843_switches'))require_once __DIR__.'/official-v1843.php';
        if(!(pp1843_switches($loc)['notify']??false))return;
        $s=pp1875_settings();
        if(($action==='confirm'&&!$s['accept'])||($action==='ready'&&!$s['ready']))return;
        if(is_int($wait)){foreach([10,15,20,30,40,50,60,70,80,90,999] as $t)if($t>=$wait){$wait=$t===999?90:$t;break;}}
        $num=$order['order_number']??$order['number']??'';$num=is_scalar($num)?substr(preg_replace('/[^A-Za-z0-9-]/','',(string)$num)??'',0,24):'';
        $phone=pp1875_phone(pp1875_order_phone($order));$mail=pp1875_order_email($order);
        $base=['n'=>$num,'a'=>$action,'ph'=>$phone!==null,'em'=>$mail!==null];
        $brand=pp1875_brand_name($loc);
        $text=pp1875_text($brand,$action,$order,$wait,time());
        if($text===null){pp1875_journal($loc,$base+['r'=>'skip','e'=>'kuller']);return;}
        $test=pp1875_phone($s['test_phone']);
        if($test!==null&&$phone!==$test){pp1875_journal($loc,$base+['r'=>'skip','e'=>'proovirežiim']);return;}
        $sid=$order['secure_id']??$order['id']??$num;
        if(!pp1875_claim($loc,(is_scalar($sid)?(string)$sid:$num).'|'.$action)){return;}
        $sent=false;$tried=false;
        if($phone!==null&&pp1875_sms_ready($s)){
            $tried=true;$r=pp1875_send_sms($s,$phone,$text);$sent=$r['ok'];
            pp1875_journal($loc,$base+['ch'=>'sms','to'=>pp1875_mask($phone),'r'=>$r['ok']?'sent':'fail','e'=>$r['err']]);
        }
        if(!$sent&&$mail!==null&&pp1875_email_ready($s)){
            $tried=true;$r=pp1875_send_email($s,$mail,$brand,$text);$sent=$r['ok'];
            pp1875_journal($loc,$base+['ch'=>'email','r'=>$r['ok']?'sent':'fail','e'=>$r['err']]);
        }
        if(!$tried){
            $why=$phone===null&&$mail===null?'pole telefoni ega e-posti':(!pp1875_sms_ready($s)?'SMS konto seadistamata':'pole telefoni');
            pp1875_journal($loc,$base+['r'=>'skip','e'=>$why]);
        }
    }catch(Throwable $e){/* never break Võta vastu / Valmis */}
}

/** Run after the kitchen already got its answer (FastCGI), so a slow SMS never holds the tablet. */
function pp1875_after_response(int $loc,string $action,array $order,?int $wait): void {
    if($loc<1||!in_array($action,['confirm','ready'],true))return;
    if(!function_exists('pp1843_switches'))require_once __DIR__.'/official-v1843.php';
    if(!(pp1843_switches($loc)['notify']??false))return;
    $keep=[];foreach(['order_number','number','serving','timing','time_expected','estimated_delivery_minutes','secure_id','id',
        'customer_phone','customerPhone','phone','phone_number','phoneNumber','client_phone','clientPhone','recipient_phone','contact_phone',
        'customer','client','contact','customerInfo','customer_info','user','customer_email','customerEmail','email','client_email','contact_email'] as $k)if(array_key_exists($k,$order))$keep[$k]=$order[$k];
    register_shutdown_function(static function() use($loc,$action,$keep,$wait){
        ignore_user_abort(true);
        if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();
        pp1875_on_status($loc,$action,$keep,$wait);
    });
}
