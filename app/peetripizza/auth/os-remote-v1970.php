<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.46
/*
 * Peetri Pizza v19.7 — Robinsoni OS → Pitseeriad: the owner acts on one pizzeria from his phone
 * (owner 15.12 «Pitseeriad ничего нельзя менять, сделать полезным», «Go все»).
 *
 * The OS never talks to peetripizza.ee itself here. It leaves a command for the pizzeria's kitchen tablet,
 * and the tablet carries it out with its own panel session, exactly like the kitchen's own buttons:
 *  - KINNI for 30 min / 1 h / the rest of the day, or open again → api/schedule-v1898.php (the minute tick),
 *    only while the «Pitseeria kodulehel sisse/välja» switch ('pause') is ON. «Ava» reopens only what was closed.
 *  - Ooteaeg → api/os-remote-v1970.php saves it like api/wait-time.php (auto off) and sends it to the site
 *    through the existing «Ooteaeg kodulehele» switch.
 *  - Värskenda tahvel (every tablet of the point reloads once) and Proovitšekk (one tablet sends a test ticket
 *    through the normal print queue).
 * File private_data/os-remote-<id>.json:
 *   {"close":{"until":ts,"at":ts},"open":{"at":ts},"wait":{"m":20,"at":ts},"reload":{"n":"hex","at":ts},"test":{"at":ts},
 *    "done":{"close":ts,"open":ts,"wait":ts,"reload":ts,"test":ts},"res":{"wait":"sent|off|…","close":"…"}}
 * Kitchen phone per pizzeria: private_data/os-phones-v1970.json {"<id>":"+372 …"}; empty = the phone from peetripizza.ee.
 * No customer data.
 */

const PP1970_WAITS=[15,20,30,40,50,60];

function pp1970_dir(): string {return dirname(__DIR__).'/private_data';}
function pp1970_file(int $id): string {return pp1970_dir().'/os-remote-'.$id.'.json';}

function pp1970_get(int $id): array {
    $f=pp1970_file($id);if($id<1||!is_file($f))return [];
    // v21.0.46: waits for a writer; an empty answer in the middle of a write opened a pizzeria the owner had just closed
    $h=@fopen($f,'r');if(!$h)return [];flock($h,LOCK_SH);$j=json_decode((string)stream_get_contents($h),true);flock($h,LOCK_UN);fclose($h);return is_array($j)?$j:[];
}

/** Locked read-modify-write. $fn gets the array and returns the new one (or null = leave as is). */
function pp1970_update(int $id,callable $fn): bool {
    if($id<1)return false;$dir=pp1970_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=pp1970_file($id);$h=@fopen($f,'c+');if(!$h)return false;$ok=false;
    if(flock($h,LOCK_EX)){
        $j=json_decode((string)stream_get_contents($h),true);$j=is_array($j)?$j:[];
        $n=$fn($j);
        if(is_array($n))$ok=pp214200_put($h,json_encode($n,JSON_UNESCAPED_UNICODE));else $ok=true;
        flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);return $ok;
}

/** Owner: KINNI for $what = '30' | '60' | 'day' (until 23:59 Tallinn). */
function pp1970_close(int $id,string $what): bool {
    $now=time();$tz=new DateTimeZone('Europe/Tallinn');
    $until=match($what){'30'=>$now+1800,'60'=>$now+3600,'day'=>(new DateTimeImmutable('now',$tz))->setTime(23,59)->getTimestamp(),default=>0};
    if($until<=$now)return false;
    return pp1970_update($id,static function(array $j)use($until,$now){$j['close']=['until'=>$until,'at'=>$now];unset($j['open']);return $j;});
}
/** Owner: open again now (ends our KINNI, or reopens a site KINNI). */
function pp1970_open(int $id): bool {
    $now=time();return pp1970_update($id,static function(array $j)use($now){unset($j['close']);$j['open']=['at'=>$now];return $j;});
}
function pp1970_wait(int $id,int $m): bool {
    if(!in_array($m,PP1970_WAITS,true))return false;$now=time();
    return pp1970_update($id,static function(array $j)use($m,$now){$j['wait']=['m'=>$m,'at'=>$now];return $j;});
}
function pp1970_reload(int $id): bool {
    $now=time();return pp1970_update($id,static function(array $j)use($now){$j['reload']=['n'=>bin2hex(random_bytes(6)),'at'=>$now];return $j;});
}
function pp1970_test(int $id): bool {
    $now=time();return pp1970_update($id,static function(array $j)use($now){$j['test']=['at'=>$now];return $j;});
}

/** What the OS asks of the site right now: 'closed' (our KINNI runs), 'open' (a one-shot «Ava» waits), or null. */
function pp1970_want(array $r,int $now): ?string {
    if(is_array($r['open']??null)&&$now-(int)($r['open']['at']??0)<=3600)return 'open';
    if(is_array($r['close']??null)&&(int)($r['close']['until']??0)>$now)return 'closed';
    return null;
}

/** Kitchen phone numbers set by the owner. */
function pp1970_phones(): array {
    $f=pp1970_dir().'/os-phones-v1970.json';$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    $o=[];if(is_array($j))foreach($j as $k=>$v)if((int)$k>0&&is_string($v)&&$v!=='')$o[(int)$k]=$v;return $o;
}
function pp1970_phone_clean(string $p): string {
    $p=trim(preg_replace('/[^0-9+ ]/','',$p)??'');return mb_substr(preg_replace('/\s+/',' ',$p)??'',0,20,'UTF-8');
}
function pp1970_phone_save(int $id,string $p): bool {
    if($id<1)return false;$all=pp1970_phones();$p=pp1970_phone_clean($p);
    if($p==='')unset($all[$id]);else $all[$id]=$p;
    $f=pp1970_dir().'/os-phones-v1970.json';$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode((object)$all))===false)return false;@chmod($tmp,0600);return @rename($tmp,$f);
}
/** tel: link value (digits and +), or ''. */
function pp1970_tel(string $p): string {return preg_replace('/[^0-9+]/','',$p)??'';}

/** v19.86: save the Ooteaeg the owner chose (like api/wait-time.php, AUTO off) and send it to the site through the «Ooteaeg kodulehele»
 *  switch with $token. Used by the kitchen tablet (api/os-remote-v1970.php) and by «OS saadab ise» (auth/os-site-v19860.php). */
function pp1970_apply_wait(int $id,int $wait,?string $token): string {
    if($id<1||!in_array($wait,PP1970_WAITS,true))return 'bad';
    $now=time();$dir=pp1970_dir();$file=$dir.'/wait-'.$id.'.json';$lock=@fopen($dir.'/wait-'.$id.'.lock','c');
    if($lock&&flock($lock,LOCK_EX)){
        $rec=['minutes'=>$wait,'updated_at'=>date(DATE_ATOM),'auto'=>false,'by'=>'os'];$tmp=@tempnam($dir,'wait-tmp-');
        if($tmp&&@file_put_contents($tmp,json_encode($rec,JSON_UNESCAPED_UNICODE))!==false&&@rename($tmp,$file))@chmod($file,0600);elseif($tmp)@unlink($tmp);
        flock($lock,LOCK_UN);
    }
    require_once dirname(__DIR__).'/api/official-wait-v1852.php';
    $site=pp1852_push_wait($id,$wait,$token);
    pp1970_update($id,static function(array $j)use($now,$site){$j['done']['wait']=$now;$j['res']['wait']=$site;return $j;});
    if($site==='sent'){foreach(['site-control-'.$id.'.json','site-status-'.$id.'.json','owner-site-v1847.json'] as $n)@unlink($dir.'/'.$n);}
    return $site;
}
