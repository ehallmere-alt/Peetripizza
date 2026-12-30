<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.32 — «чтобы точки закрывались за пол часа до закрытия (заказы больше не приходят)» (owner 17.12,
 * card: «Для всех 30 мин, точку можно менять»).
 * Part of the Lahtiolekuaeg schedule (auth/schedule-v1898.php): N minutes before the pizzeria closes the schedule wants it
 * KINNI on the site; at the closing time it wants it open again (the site's own hours keep it closed for customers, and
 * the next morning does not depend on a tablet being on at night). Closing time = the earlier of the site's own hours
 * and our own Lahtiolekuaeg for that weekday. Same switch as the schedule: «Pitseeria kodulehel sisse/välja» ('pause').
 * Files: private_data/os-stop-v19320.json {"all":30,"p":{"47":15}}  (missing = 30 for everyone)
 *        private_data/site-hours-v19320-<id>.json {"hours":[…site opening_hours…],"at":ts}  (saved by api/site-status.php)
 * No customer data, nothing new is written to peetripizza.ee (the schedule's own PUT is reused).
 */

const PP19320_FILE='os-stop-v19320.json';
const PP19320_DEFAULT=30;
const PP19320_CHOICES=[0,15,30,45,60];

function pp19320_dir(): string {return dirname(__DIR__).'/private_data';}
function pp19320_all(): array {
    $f=pp19320_dir().'/'.PP19320_FILE;$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    $all=is_array($j)&&in_array($j['all']??null,PP19320_CHOICES,true)?(int)$j['all']:PP19320_DEFAULT;
    $p=[];foreach((is_array($j['p']??null)?$j['p']:[]) as $id=>$v)if((int)$id>0&&in_array($v,PP19320_CHOICES,true))$p[(int)$id]=(int)$v;
    return ['all'=>$all,'p'=>$p];
}
/** Minutes before closing for this pizzeria (0 = off). */
function pp19320_stop(int $id): int {$a=pp19320_all();return $a['p'][$id]??$a['all'];}
/** $own = null → «as everyone». Returns true when saved. */
function pp19320_save(int $id,?int $own,int $all): bool {$f=pp19320_dir().'/'.PP19320_FILE;return pp214700_locked($f,static fn()=>pp214700_aside($f)&&pp19320_save0($id,$own,$all));} // v21.0.48
function pp19320_save0(int $id,?int $own,int $all): bool {
    if(!in_array($all,PP19320_CHOICES,true)||($own!==null&&!in_array($own,PP19320_CHOICES,true)))return false;
    $a=pp19320_all();$a['all']=$all;if($id>0){if($own===null)unset($a['p'][$id]);else $a['p'][$id]=$own;}
    $dir=pp19320_dir();if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $f=$dir.'/'.PP19320_FILE;$tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    if(@file_put_contents($tmp,json_encode(['all'=>$a['all'],'p'=>(object)array_map('intval',$a['p'])]))===false){@unlink($tmp);return false;}
    if(!@rename($tmp,$f)){@unlink($tmp);return false;}@chmod($f,0600);return true;
}

/** The site's opening hours as last read by this pizzeria's tablet. */
function pp19320_hours(int $id): array {
    $f=pp19320_dir().'/site-hours-v19320-'.$id.'.json';$j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    return is_array($j['hours']??null)?$j['hours']:[];
}
function pp19320_hours_save(int $id,array $hours): void {
    try {
        if($id<1||!$hours)return;$f=pp19320_dir().'/site-hours-v19320-'.$id.'.json';
        $old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
        if(is_array($old)&&($old['hours']??null)==$hours&&time()-(int)($old['at']??0)<3600)return;
        $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
        if(@file_put_contents($tmp,json_encode(['hours'=>array_values($hours),'at'=>time()]))!==false){@rename($tmp,$f);@chmod($f,0600);}
    } catch (Throwable) {}
}

/** Closing minute (since that day's midnight, may be > 1440) for weekday $dow, or null: earlier of site hours and own schedule. */
function pp19320_close(array $days,array $hours,int $dow): ?int {
    $c=null;
    foreach($hours as $row){
        if(!is_array($row)||!in_array($dow,array_map('intval',(array)($row['days']??[])),true))continue;
        if(($row['mode']??'')==='range'){$f=(int)($row['fromHour']??0)*60;$t=(int)($row['toHour']??0)*60;if($t<=$f)$t+=1440;$c=$t;}
        break;
    }
    $r=$days[$dow]??null;
    if(is_array($r)&&!empty($r['t'])&&empty($r['k'])){$t=pp1898_hm((string)$r['t']);if($t!==null)$c=$c===null?$t:min($c,$t);}
    return $c;
}

/** Is it now within the last $stop minutes before closing? */
function pp19320_stop_now(array $days,array $hours,int $stop,DateTimeImmutable $now): bool {
    if($stop<1)return false;
    $m=(int)$now->format('G')*60+(int)$now->format('i');$dow=(int)$now->format('N');
    $c=pp19320_close($days,$hours,$dow);if($c!==null&&$m>=$c-$stop&&$m<$c)return true;
    $y=$dow===1?7:$dow-1;$c=pp19320_close($days,$hours,$y); // yesterday's late close (after midnight)
    return $c!==null&&$c>1440&&$m+1440>=$c-$stop&&$m+1440<$c;
}

/** What the schedule wants now for this pizzeria, with the «N min before closing» rule: 'closed' | 'open' | null. */
function pp19320_want(int $id,DateTimeImmutable $now): ?string {
    $days=pp1898_point($id);$want=pp1898_want($days,$now);
    if($want!=='closed'&&pp19320_stop_now($days,pp19320_hours($id),pp19320_stop($id),$now))return 'closed';
    return $want;
}
