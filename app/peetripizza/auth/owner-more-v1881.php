<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.81 — Robinsoni OS, owner 13.12 «Можно все» (function pack):
 *  1) Teadaanne: one line from the owner on every kitchen tablet (or chosen pizzerias) until the kitchen taps «Selge».
 *  2) Ülesanded: a task for one or more pizzerias; the kitchen taps «Tehtud», the owner sees who / when.
 *  3) Tainas ja pitsad: dough packages ordered vs pizzas sold, per pizzeria.
 *  4) Mida vähe müüakse: per pizzeria, products that sell little, and what sells elsewhere but not here.
 *  5) Lahtiolekuajad: opening hours of all pizzerias from peetripizza.ee (read-only), today marked.
 *  6) Päeva märkmed: a note on a day («Kampaania», «Jõulud», «Lumi») shown on the revenue chart, day table and A4.
 * Files in private_data/: owner-notice-v1881.json, owner-tasks-v1881.json, owner-daynotes-v1881.json.
 * Nothing is sent to peetripizza.ee. No customer data.
 */

function pp1881m_file(string $name): string {return dirname(__DIR__).'/private_data/'.$name;}
function pp1881m_read(string $name): array {
    $f=pp1881m_file($name);if(!is_file($f)||@filesize($f)>8000000)return [];
    $j=json_decode((string)@file_get_contents($f),true);return is_array($j)?$j:[];
}
function pp1881m_write(string $name,array $data): bool {
    $f=pp1881m_file($name);$dir=dirname($f);if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';$s=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    if(!is_string($s)||@file_put_contents($tmp,$s,LOCK_EX)===false){@unlink($tmp);return false;}
    @chmod($tmp,0600);if(!@rename($tmp,$f)){@unlink($tmp);return false;}return true;
}
/** v21.0.41: one change at a time. Two kitchens pressed «Tehtud» in the same second and one of the marks was lost. */
function pp1881m_locked(string $name,callable $fn): mixed {
    $f=pp1881m_file($name);return pp214700_locked($f,static fn()=>pp214700_aside($f)?$fn():false);
}
function pp1881m_text(string $s,int $max): string {
    $s=trim(preg_replace('/\s+/u',' ',preg_replace('/[\x00-\x1F\x7F<>]+/u',' ',$s)??'')??'');
    return mb_substr($s,0,$max,'UTF-8');
}
/** $to = list of pizzeria ids, [] = all. */
function pp1881m_for(array $to,int $id): bool {return !$to||in_array($id,array_map('intval',$to),true);}

/* ---------- 1) notice ---------- */
function pp1881m_notice(): ?array {
    $n=pp1881m_read('owner-notice-v1881.json');
    if(!is_string($n['t']??null)||$n['t']==='')return null;
    if((int)($n['until']??0)>0&&(int)$n['until']<time())return null;
    return ['id'=>(string)($n['id']??''),'t'=>(string)$n['t'],'at'=>(int)($n['at']??0),'to'=>array_map('intval',(array)($n['to']??[])),'until'=>(int)($n['until']??0),'seen'=>(array)($n['seen']??[])];
}
function pp1881m_notice_set(string $text,array $to,int $days): bool {
    $text=pp1881m_text($text,200);if($text==='')return pp1881m_locked('owner-notice-v1881.json',static fn()=>pp1881m_write('owner-notice-v1881.json',[]));
    $days=max(1,min(14,$days));
    $nid=bin2hex(random_bytes(6));$at=time();
    $ok=pp1881m_locked('owner-notice-v1881.json',static fn()=>pp1881m_write('owner-notice-v1881.json',['id'=>$nid,'t'=>$text,'at'=>$at,'to'=>array_values(array_map('intval',$to)),'until'=>$at+$days*86400,'seen'=>(object)[]]));
    if($ok&&function_exists('pp1890_notice_log_add'))pp1890_notice_log_add($nid,$text,$to,$at); // v18.90: kitchen sees older notices in Halduskeskus
    return $ok;
}
function pp1881m_notice_seen(int $id,string $nid): void {pp1881m_locked('owner-notice-v1881.json',static fn()=>pp1881m_notice_seen0($id,$nid));}
function pp1881m_notice_seen0(int $id,string $nid): void {
    $n=pp1881m_read('owner-notice-v1881.json');if(($n['id']??'')!==$nid||$nid==='')return;
    $seen=(array)($n['seen']??[]);if(isset($seen[(string)$id]))return;
    $seen[(string)$id]=time();$n['seen']=(object)$seen;pp1881m_write('owner-notice-v1881.json',$n);
}

/* ---------- 2) tasks ---------- */
function pp1881m_tasks(): array {$t=pp1881m_read('owner-tasks-v1881.json');return is_array($t['t']??null)?$t['t']:[];}
function pp1881m_tasks_save(array $t): bool {
    $cut=time()-45*86400;
    $t=array_filter($t,static function($x)use($cut){if(!is_array($x))return false;return (int)($x['at']??0)>=$cut||!pp1881m_task_all_done($x,null);});
    if(count($t)>300)$t=array_slice($t,-300,null,true);
    return pp1881m_write('owner-tasks-v1881.json',['t'=>(object)$t]);
}
function pp1881m_task_add(string $text,string $due,array $to): bool {
    $text=pp1881m_text($text,160);if($text==='')return false;
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$due))$due='';
    return pp1881m_locked('owner-tasks-v1881.json',static function()use($text,$due,$to):bool{
    $t=pp1881m_tasks();$id=bin2hex(random_bytes(5));
    $t[$id]=['t'=>$text,'due'=>$due,'to'=>array_values(array_map('intval',$to)),'at'=>time(),'done'=>(object)[]];
    return pp1881m_tasks_save($t);});
}
function pp1881m_task_del(string $tid): bool {return pp1881m_locked('owner-tasks-v1881.json',static fn()=>pp1881m_task_del0($tid));}
function pp1881m_task_del0(string $tid): bool {$t=pp1881m_tasks();if(!isset($t[$tid]))return false;unset($t[$tid]);return pp1881m_tasks_save($t);}
/** Kitchen tapped «Tehtud». $who = staff name on the tablet (short). */
function pp1881m_task_done(int $id,string $tid,string $who): bool {return pp1881m_locked('owner-tasks-v1881.json',static fn()=>pp1881m_task_done0($id,$tid,$who));}
function pp1881m_task_done0(int $id,string $tid,string $who): bool {
    $t=pp1881m_tasks();$x=$t[$tid]??null;if(!is_array($x)||!pp1881m_for((array)($x['to']??[]),$id))return false;
    $d=(array)($x['done']??[]);if(isset($d[(string)$id]))return true;
    $d[(string)$id]=['at'=>time(),'by'=>pp1881m_text($who,40)];$x['done']=(object)$d;$t[$tid]=$x;return pp1881m_tasks_save($t);
}
/** All target pizzerias done? $ids = all current pizzerias (null = just check the explicit list). */
function pp1881m_task_all_done(array $x,?array $ids): bool {
    $to=array_map('intval',(array)($x['to']??[]));if(!$to)$to=$ids??[];
    if(!$to)return false;$d=(array)($x['done']??[]);
    foreach($to as $i)if(!isset($d[(string)$i]))return false;return true;
}
/** Open tasks for one pizzeria (kitchen view). */
function pp1881m_tasks_for(int $id): array {
    $o=[];foreach(pp1881m_tasks() as $tid=>$x){if(!is_array($x)||!pp1881m_for((array)($x['to']??[]),$id))continue;
        if(isset(((array)($x['done']??[]))[(string)$id]))continue;
        if((int)($x['at']??0)<time()-45*86400)continue;
        $o[]=['id'=>(string)$tid,'t'=>(string)$x['t'],'due'=>(string)($x['due']??''),'at'=>(int)($x['at']??0)];}
    usort($o,static fn($a,$b)=>[$a['due']===''?'9':$a['due'],$a['at']]<=>[$b['due']===''?'9':$b['due'],$b['at']]);
    return $o;
}

/* ---------- 6) day notes ---------- */
function pp1881m_daynotes(): array {$n=pp1881m_read('owner-daynotes-v1881.json');return is_array($n['d']??null)?$n['d']:[];}
function pp1881m_daynote_set(string $date,string $text): bool {return pp1881m_locked('owner-daynotes-v1881.json',static fn()=>pp1881m_daynote_set0($date,$text));} // v21.0.48
function pp1881m_daynote_set0(string $date,string $text): bool {
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))return false;
    $n=pp1881m_daynotes();$text=pp1881m_text($text,80);
    if($text==='')unset($n[$date]);else $n[$date]=$text;
    ksort($n);if(count($n)>800)$n=array_slice($n,-800,null,true);
    return pp1881m_write('owner-daynotes-v1881.json',['d'=>(object)$n]);
}

/* ---------- 3) dough vs pizzas ---------- */
/** Packages ordered (not cancelled) with delivery in [from,to). */
function pp1881m_dough_packages(int $id,string $from,string $to): int {
    $f=dirname(__DIR__).'/private_data/dough-'.$id.'.json';if(!is_file($f)||@filesize($f)>2500000)return 0;
    $j=json_decode((string)@file_get_contents($f),true);if(!is_array($j))return 0;$n=0;
    foreach($j as $r){if(!is_array($r))continue;$d=(string)($r['delivery_date']??'');if($d<$from||$d>=$to)continue;
        if(preg_match('/tühist|cancel/i',(string)($r['status']??'')))continue;$n+=(int)($r['total_packages']??0);}
    return $n;
}

/* ---------- 4) slow sellers ---------- */
/**
 * $z = [product => qty] for one pizzeria, $zAll = [id => z]. Returns ['low'=>[name=>qty] (up to 8 sold less than a fifth of the best seller),
 * 'missing'=>[name=>qtyElsewhere] (sold at least 10× in the other pizzerias together, 0 here)].
 * The kitchen keeps the top 40 products per day, so very rare items may be missing everywhere.
 */
function pp1881m_slow(array $z,array $zOthers): array {
    $best=$z?max(array_map('intval',$z)):0; // «little» = under a fifth of this pizzeria's best seller
    $low=array_filter($z,static fn($q)=>(int)$q>0&&(int)$q<$best*0.2);asort($low);$low=array_slice($low,0,8,true);
    $miss=[];foreach($zOthers as $nm=>$q)if((int)$q>=10&&!isset($z[$nm]))$miss[$nm]=(int)$q;arsort($miss);
    return ['low'=>$low,'missing'=>array_slice($miss,0,8,true)];
}

/* ---------- 5) opening hours ---------- */
/** [weekday 1..7 => '11–22' | 'kinni' | null] from the site's opening_hours. */
function pp1881m_week_hours(array $hours): array {
    $o=array_fill(1,7,null);
    foreach($hours as $h){if(!is_array($h))continue;
        foreach(array_map('intval',(array)($h['days']??[])) as $d){if($d<1||$d>7||$o[$d]!==null)continue;
            $o[$d]=($h['mode']??'')==='range'?sprintf('%d–%d',(int)($h['fromHour']??0),(int)($h['toHour']??0)):'kinni';}}
    return $o;
}
