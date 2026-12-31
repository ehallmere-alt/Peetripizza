<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.34 — Robinsoni OS: the concept of the new site («Peetri 3.0») opens from the page Koduleht
   (owner 29.12 «А сам сайт где ?», «Да хочу»).
   The repository is public and the brand belongs to somebody else, so the concept itself is never in the code: the owner loads the one HTML file here,
   it lies in private_data/sait-v213400/ and only the owner's login opens it (?v=sait).
   The file runs in a sandbox: it can not read the OS, its cookies or its forms, and it can not call any server.
   It takes no orders and changes nothing on peetripizza.ee. Since 21.0.35 OS writes the hours, Ooteaeg and Otsas into it (os-sait30-elus-v213500.php). */
require_once __DIR__.'/os-sait30-elus-v213500.php';require_once __DIR__.'/os-sait30-valik-v213600.php';
const PP213400_MAX=12*1024*1024;

function pp213400_dir(): string {return dirname(__DIR__).'/private_data/sait-v213400';}
function pp213400_file(): string {return pp213400_dir().'/sait.html';}
/** Time of the file, 0 = none yet. */
function pp213400_at(): int {clearstatcache(true,pp213400_file());return is_file(pp213400_file())?(int)filemtime(pp213400_file()):0;}
/** One whole HTML page. */
function pp213400_html(string $f): bool {
    $n=(int)@filesize($f);if($n<200||$n>PP213400_MAX)return false;
    $a=ltrim((string)@file_get_contents($f,false,null,0,400),"\xEF\xBB\xBF \r\n\t");$z=(string)@file_get_contents($f,false,null,max(0,$n-400));
    return stripos($a,'<!doctype html')===0&&stripos($z,'</html>')!==false;
}
/** One piece of the file (the server takes only small posts). The old concept stays until the new one is whole. */
function pp213400_upload(array $p,array $file): array {
    $bad=static fn(string $t):array=>['err'=>$t];
    $s=static fn(string $k):string=>is_scalar($p[$k]??null)?(string)$p[$k]:'';
    $u=$s('u');$off=ctype_digit($s('off'))?(int)$s('off'):-1;$size=(int)$s('size');$tmp=is_string($file['tmp_name']??null)?$file['tmp_name']:'';
    if(!preg_match('/^[a-f0-9]{12}$/D',$u)||$off<0||$size<1||(int)($file['error']??1)!==0||$tmp===''||!is_uploaded_file($tmp))return $bad('Fail ei jõudnud kohale. Proovi uuesti.');
    if($size>PP213400_MAX)return $bad('Fail on liiga suur. Kuni '.(PP213400_MAX>>20).' MB.');
    $d=pp213400_dir();if(!is_dir($d)&&!@mkdir($d,0700,true)&&!is_dir($d))return $bad('Ei salvestunud. Proovi uuesti.');
    $part=$d.'/'.$u.'.part';
    if($off===0)foreach(glob($d.'/*.part')?:[] as $f)if($f!==$part&&time()-(int)@filemtime($f)>3600)@unlink($f);
    clearstatcache(true,$part);$have=is_file($part)?(int)filesize($part):0;if($off!==$have)return $bad('Üleslaadimine katkes. Proovi uuesti.');
    $c=@file_get_contents($tmp);
    if(!is_string($c)||$have+strlen($c)>$size||@file_put_contents($part,$c,FILE_APPEND|LOCK_EX)!==strlen($c)){@unlink($part);return $bad('Ei salvestunud. Proovi uuesti.');}
    @chmod($part,0600);clearstatcache(true,$part);if((int)filesize($part)<$size)return ['ok'=>1];
    if(!pp213400_html($part)){@unlink($part);return $bad('See ei ole kodulehe fail. Vali fail, mille lõpus on .html.');}
    if(!@rename($part,pp213400_file())){@unlink($part);return $bad('Ei salvestunud. Proovi uuesti.');}
    return ['done'=>1];
}
function pp213400_delete(): bool {return !is_file(pp213400_file())||@unlink(pp213400_file());}

/** The concept itself, whole window. «‹ OS» goes back by the history: a link out of a sandbox would come without the login cookie. */
function pp213400_send(): never {
    $h=pp213400_at()?@file_get_contents(pp213400_file()):false;
    if(!is_string($h)){header('Location: ./?v=koduleht#sait30',true,302);exit;}
    header_remove('Pragma');header_remove('Expires');header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex');
    header("Content-Security-Policy: default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; font-src data:; media-src data: blob:; connect-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'; sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox");
    $back='<style>#os213{position:fixed;z-index:99999;top:0;left:0;min-width:58px;height:36px;padding:0 13px 0 10px;border:0;border-radius:0 0 12px 0;background:#13241b;color:#fff;font:700 15px/1 system-ui,sans-serif;cursor:pointer}#os213:focus-visible{outline:3px solid #ffd200}#cb{padding-left:76px!important}@media print{#os213{display:none}}</style>'
        .'<button id="os213" type="button" aria-label="Tagasi OS-i">‹ OS</button><script>(function(){var b=document.getElementById("os213");if(history.length<2)b.hidden=true;b.addEventListener("click",function(){history.back()})})()</script>';
    $a=stripos($h,'<body');$z=$a===false?false:strpos($h,'>',$a);if($z!==false)$h=substr($h,0,$z+1).$back.substr($h,$z+1);
    $h=pp213500_live($h,new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'))); // v21.0.35: hours, Ooteaeg and Otsas of OS
    header('Content-Length: '.strlen($h));if(session_status()===PHP_SESSION_ACTIVE)session_write_close();while(ob_get_level()>0)ob_end_clean();
    if(($_SERVER['REQUEST_METHOD']??'')!=='HEAD')echo $h;exit;
}

/** On top of the page Koduleht. */
function pp213400_card(string $csrf,DateTimeZone $tz): string {
    $at=pp213400_at();$c=htmlspecialchars($csrf,ENT_QUOTES,'UTF-8');
    $up=static fn(string $t,string $cls):string=>'<div class="up213" data-csrf="'.$c.'"><label class="'.$cls.'"><span>'.$t.'</span><input type="file" accept=".html,text/html"></label><progress max="100" value="0" hidden></progress><p role="status"></p></div>';
    $o='<section class="panel wide sait213" id="sait30"><div class="s213"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2.500"/><path d="M3 9h18M6.500 6.500v.1M9.500 6.500v.1M8 14.500h8"/></svg><div><h2>Uus koduleht 3.0</h2><p>Kontseptsioon näitamiseks. Tellimusi see vastu ei võta, päris koduleht ei muutu.</p></div>';
    if(!$at)return $o.$up('Lisa kodulehe fail','go213b').'</div></section>';
    return $o.'<a class="go213b" href="?v=sait">Ava sait 3.0</a></div>'.pp213500_line(pp213400_file(),new DateTimeImmutable('now',$tz)).pp213600_form($csrf,(new DateTimeImmutable('now',$tz))->format('Y-m-d')).'<details class="m213"><summary>Vaheta või eemalda<small>Lisatud '.(new DateTimeImmutable('@'.$at))->setTimezone($tz)->format('j.n.Y H:i').'</small></summary><div>'.$up('Vali uus fail','b213')
        .'<form method="post"><input type="hidden" name="csrf" value="'.$c.'"><input type="hidden" name="action" value="sait-del"><label class="sure86"><input type="checkbox" name="sure" value="1" required> Kinnitan</label><button type="submit" class="b213">Eemalda</button></form></div></details></section>';
}
