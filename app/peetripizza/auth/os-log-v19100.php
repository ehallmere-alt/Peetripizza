<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.42
/*
 * Peetri Pizza v19.10 — Robinsoni OS «Muudatused» (owner 16.12, pick 1 of six): who changed what, and when.
 * One small file private_data/os-log-v19100.json: the last 1500 changes, at most 31 days old.
 * Each line: t (unix time), id (pizzeria, 0 = common), w (what), b (new value, short), by ('omanik' | 'köök').
 * Written: site switches (from OS and from the kitchen), brand, name, hide/show, Lahtiolekuaeg, KINNI / Ava, Ooteaeg from OS,
 * KINNI / Ava from the kitchen toggle, Juhataja added / removed. No customer data, no passwords, no tokens.
 * Writing never blocks the change itself: a failed log write is ignored.
 */

const PP19100_KEEP=1500;
const PP19100_DAYS=31;
// short labels of the site switches (the long ones live in omanik.php PP1861_SWITCHES)
const PP19100_SW=['status'=>'Tellimused kodulehele','wait'=>'Ooteaeg kodulehele','wolt'=>'Wolt kuller','pause'=>'Kodulehel sisse/välja','otsas'=>'Otsas kodulehele','reopen'=>'Ava ise 15 min pärast','dough'=>'Tainas Peetrile','bonus'=>'Boonused','notify'=>'SMS kliendile','ossend'=>'OS saadab ise']; // v19.86

function pp19100_file(): string {return dirname(__DIR__).'/private_data/os-log-v19100.json';}

/** Who is changing things in this request: the OS sets 'omanik'; everything else (kitchen APIs) is 'köök'. */
function pp19100_who(): string {$w=$GLOBALS['pp19100_who']??'köök';return in_array($w,['omanik','köök'],true)?$w:'köök';}

/** Add one line. $b is cut to 60 characters. Never throws. */
function pp19100_log(int $id,string $what,string $b=''): void {
    try {
        if(!preg_match('/^[a-z0-9:_-]{1,24}$/',$what))return;
        $f=pp19100_file();$dir=dirname($f);
        if(!is_dir($dir)&&!@mkdir($dir,0700,true))return;
        $h=@fopen($f,'c+');if(!$h)return;
        if(flock($h,LOCK_EX)){
            $j=json_decode((string)stream_get_contents($h),true);$rows=is_array($j['rows']??null)?$j['rows']:[];
            $now=time();$min=$now-PP19100_DAYS*86400;
            $rows=array_values(array_filter($rows,static fn($r)=>is_array($r)&&(int)($r['t']??0)>=$min));
            $rows[]=['t'=>$now,'id'=>max(0,$id),'w'=>$what,'b'=>mb_substr(trim($b),0,60,'UTF-8'),'by'=>pp19100_who()];
            if(count($rows)>PP19100_KEEP)$rows=array_slice($rows,-PP19100_KEEP);
            pp214200_put($h,json_encode(['rows'=>$rows],JSON_UNESCAPED_UNICODE));
            flock($h,LOCK_UN);
        }
        fclose($h);@chmod($f,0600);
    } catch (Throwable) {}
}

/** Newest first. $id = null → every pizzeria (and common lines); $only = allowed pizzeria ids or null. */
function pp19100_read(?int $id=null,int $limit=40): array {
    $f=pp19100_file();if(!is_file($f))return [];
    $j=json_decode((string)@file_get_contents($f),true);$rows=is_array($j['rows']??null)?$j['rows']:[];
    $min=time()-PP19100_DAYS*86400;$o=[];
    for($i=count($rows)-1;$i>=0&&count($o)<$limit;$i--){$r=$rows[$i];
        if(!is_array($r)||(int)($r['t']??0)<$min)continue;
        if($id!==null&&(int)($r['id']??0)!==$id)continue;
        $o[]=['t'=>(int)$r['t'],'id'=>(int)($r['id']??0),'w'=>(string)($r['w']??''),'b'=>(string)($r['b']??''),'by'=>(string)($r['by']??'')];}
    return $o;
}

/** One line in Estonian, for the page. */
function pp19100_text(array $r): string {
    $w=$r['w'];$b=$r['b'];
    if(str_starts_with($w,'sw:')){$k=substr($w,3);return (PP19100_SW[$k]??$k).': '.($b==='1'?'sees':'väljas');}
    return match($w){
        'brand'=>'Bränd: '.($b==='pappa'?'Pappa Pizza':'Peetri Pizza'),
        'name'=>$b===''?'Algne nimi taastatud':'Nimi: '.$b,
        'hide'=>'Peidetud',
        'show'=>'Jälle nähtav',
        'add'=>'Lisatud',
        'sched'=>$b===''?'Lahtiolekuaeg eemaldatud':'Lahtiolekuaeg: '.$b,
        'close'=>'Pane kinni '.($b==='30'?'30 min':($b==='60'?'1 tund':'täna')),
        'open'=>'Ava kodulehel',
        'kout'=>'Tahvlid välja logitud', // v19.71 (4)
        'pass_set'=>'OS loeb ise: parool salvestatud','pass_del'=>'OS loeb ise: parool kustutatud','tahvel_qr'=>'Uue tahvli QR-kood tehtud', // v19.75
        'osout'=>'Kõik OS-i seadmed välja logitud', // v19.71 (3)
        'wait'=>'Ooteaeg '.$b.' min',
        'kclose'=>'Kodulehel KINNI',
        'kopen'=>'Kodulehel avatud',
        'reopen'=>'Avatud ise (15 min kinni)',
        'otsas'=>'Otsas kodulehel: '.$b,'tagasi'=>'Jälle saadaval: '.$b, // v19.86: from Robinsoni OS → Koduleht
        'stop'=>'Lõpeta tellimine '.$b.' enne sulgemist',
        'copy'=>'Lülitid kopeeritud teistele',
        'sell'=>$b==='0'?'Müüb kõike':'Ei müü '.$b.' toodet', // v19.36
        'mgr-add'=>'Juhataja lisatud: '.$b,
        'mgr-del'=>'Juhataja kustutatud',
        'mgr-off'=>'Juhataja õigus ära võetud: '.$b,'agent_del'=>'Printeri arvuti ühendus katkestatud', // v20.54
        default=>$w,
    };
}
