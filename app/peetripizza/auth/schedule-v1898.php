<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.98 — opening hours from Robinsoni OS (owner 14.12 «из ОС чтобы можно было менять время открытия точек», «Да делаем»).
 * peetripizza.ee has no request to change opening hours (its own kitchen panel only shows them), so OS keeps its own
 * schedule per pizzeria and weekday, and the kitchen tablet puts the pizzeria KINNI on the site outside it with the
 * request we already use for the «Pitseeria kodulehel» toggle: PUT /api/pizzeria {"is_temporarily_closed":true|false}.
 * It can only close earlier / open later than the site's own hours, never open beyond them.
 *
 * Schedule file private_data/os-schedule-v1898.json: {"<id>":{"<1..7>":{"f":"11:00","t":"21:00"} | {"k":1}}}
 *   no entry for a day = as on the site (we do nothing that day).
 * State file private_data/os-schedule-state-<id>.json: {"last":"open|closed","by_us":bool,"at":int}
 *   We act only when the wanted state CHANGES (edge), so a manual toggle in the kitchen is never fought every minute,
 *   and we reopen only what the schedule itself closed.
 * Works only while the pizzeria's «Pitseeria kodulehel sisse/välja» switch ('pause') is ON.
 */

const PP1898_FILE='os-schedule-v1898.json';

function pp1898_dir(): string {return dirname(__DIR__).'/private_data';}

/** Whole schedule: [id => [weekday 1..7 => ['f'=>'HH:MM','t'=>'HH:MM'] | ['k'=>1]]]. */
function pp1898_all(): array {
    $f=pp1898_dir().'/'.PP1898_FILE;if(!is_file($f))return [];
    $j=json_decode((string)@file_get_contents($f),true);if(!is_array($j))return [];
    $o=[];foreach($j as $id=>$days){if(!is_array($days)||(int)$id<1)continue;
        foreach($days as $d=>$r){$d=(int)$d;if($d<1||$d>7||!is_array($r))continue;
            if(!empty($r['k']))$o[(int)$id][$d]=['k'=>1];
            elseif(pp1898_hm((string)($r['f']??''))!==null&&pp1898_hm((string)($r['t']??''))!==null)$o[(int)$id][$d]=['f'=>(string)$r['f'],'t'=>(string)$r['t']];}}
    return $o;
}
function pp1898_point(int $id): array {return pp1898_all()[$id]??[];}

/** 'HH:MM' → minutes since midnight (24:00 allowed as the end of the day), or null. */
function pp1898_hm(string $s): ?int {
    if(!preg_match('/^([01]?\d|2[0-4]):([0-5]\d)$/',trim($s),$m))return null;
    $v=(int)$m[1]*60+(int)$m[2];return $v<=1440?$v:null;
}

/**
 * Save one pizzeria from the OS form: $from/$to/$closed keyed by weekday 1..7.
 * Empty from+to and not closed = as on the site. Returns '' on success or an error code.
 */
function pp1898_save(int $id,array $from,array $to,array $closed): string {
    if($id<1)return 'schedbad';
    $days=[];
    for($d=1;$d<=7;$d++){
        if(!empty($closed[$d])){$days[$d]=['k'=>1];continue;}
        $f=trim((string)($from[$d]??''));$t=trim((string)($to[$d]??''));
        if($f===''&&$t==='')continue;
        $fv=pp1898_hm($f);$tv=pp1898_hm($t);
        if($fv===null||$tv===null||$tv<=$fv)return 'schedtime';
        $days[$d]=['f'=>sprintf('%02d:%02d',intdiv($fv,60),$fv%60),'t'=>sprintf('%02d:%02d',intdiv($tv,60),$tv%60)];
    }
    $file=pp1898_dir().'/'.PP1898_FILE;
    if(!is_dir(pp1898_dir())&&!@mkdir(pp1898_dir(),0700,true))return 'schedbad';
    require_once __DIR__.'/kirjuta-v214200.php';if(!pp214700_aside($file))return 'schedbad'; // v21.0.53: a damaged file is put aside, not written over
    $h=@fopen($file,'c+');if(!$h)return 'schedbad';
    $ok=false;
    if(flock($h,LOCK_EX)){
        $raw=(string)stream_get_contents($h);$old=json_decode($raw,true);$all=is_array($old)?$old:[];
        if($days)$all[(string)$id]=$days;else unset($all[(string)$id]);
        $ok=pp_rewrite($h,json_encode($all),$raw);flock($h,LOCK_UN);
    }
    fclose($h);@chmod($file,0600);
    return $ok?'':'schedbad';
}

/** What the schedule wants right now: 'closed', 'open', or null (no rule today = as on the site). */
function pp1898_want(array $days,DateTimeImmutable $now): ?string {
    $r=$days[(int)$now->format('N')]??null;if(!$r)return null;
    if(!empty($r['k']))return 'closed';
    $m=(int)$now->format('G')*60+(int)$now->format('i');
    return ($m>=pp1898_hm($r['f'])&&$m<pp1898_hm($r['t']))?'open':'closed';
}

/** Short text for one day: «11:00–21:00», «kinni», or null. */
function pp1898_label(?array $r): ?string {
    if(!$r)return null;return !empty($r['k'])?'kinni':$r['f'].'–'.$r['t'];
}

/**
 * The decision for one tick, without any network: given the wanted state, the last wanted state, who closed
 * the site and whether the site is closed now, return [action|null, newState]. action = 'close' | 'open'.
 */
function pp1898_decide(?string $want,array $state,bool $siteClosed): array {
    $now=$want==='closed'?'closed':'open';
    $last=$state['last']??null;$byUs=!empty($state['by_us']);
    $act=null;
    if($now==='closed'&&$last!=='closed'){ // edge into closed time
        if(!$siteClosed){$act='close';$byUs=true;}else $byUs=false; // already closed by someone else: not ours to reopen
    }elseif($now==='open'&&$last==='closed'){ // edge out of closed time
        if($byUs&&$siteClosed)$act='open';
        $byUs=false;
    }
    return [$act,['last'=>$now,'by_us'=>$byUs]];
}
require_once __DIR__.'/stop-v19320.php'; // v19.32: «Lõpeta tellimine N min enne sulgemist»
