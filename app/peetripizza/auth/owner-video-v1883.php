<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * v18.83 (owner 13.12 «Добавим это в omaniku keskus»): Robinsoni OS → «Video» = a short 9:16 clip for Facebook/Instagram
 * with the lunch / week offers of the owner's pizzerias. The clip is drawn and recorded in the owner's own browser
 * (assets/reel-v1883.js, canvas + MediaRecorder); the server only gives the list of pizzerias with the public address and
 * phone from peetripizza.ee/api/pizzeria-list (cached 6 h). Nothing is sent anywhere.
 */
if (!function_exists('pp1847_dir')) require_once __DIR__.'/owner-v1847.php';

/** Public address + phone per pizzeria id from peetripizza.ee (6 h cache in private_data/owner-video-v1883.json). */
function pp1883_site_contacts(): array {
    $f=pp1847_dir().'/owner-video-v1883.json';
    $old=is_file($f)?json_decode((string)@file_get_contents($f),true):null;
    if(is_array($old)&&time()-(int)($old['at']??0)<21600&&is_array($old['rows']??null))return $old['rows'];
    $rows=null;
    $peetri=pp19910_list('peetri',6); // v19.91: both sites, our ids
    if($peetri!==null)foreach(array_merge($peetri,pp19910_list('pappa',4)??[]) as $r)
        $rows[(string)$r['id']]=['address'=>mb_substr(trim((string)($r['address']??'')),0,120),'phone'=>mb_substr(trim((string)($r['phone']??'')),0,30)];
    if(is_array($rows)&&$rows){
        $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
        if(@file_put_contents($tmp,json_encode(['at'=>time(),'rows'=>$rows]))!==false){@chmod($tmp,0600);@rename($tmp,$f);}
        return $rows;
    }
    return is_array($old)&&is_array($old['rows']??null)?$old['rows']:[];
}

/** «+37251914888» / «55948157» → «5191 4888» (Estonian numbers without +372, grouped for reading). */
require_once __DIR__.'/hoia-v214100.php';
function pp1883_phone(string $p): string {
    $d=preg_replace('/\D+/','',$p)??'';
    if(str_starts_with($d,'372')&&strlen($d)>=10)$d=substr($d,3);
    if($d==='')return '';
    if(strlen($d)===7)return substr($d,0,3).' '.substr($d,3);
    if(strlen($d)===8)return substr($d,0,4).' '.substr($d,4);
    return $d;
}

/** «Sõle 31, Tallinn, Estonia» → «Sõle 31, Tallinn». */
function pp1883_address(string $a): string {
    $a=preg_replace('/,\s*(Estonia|Eesti)\s*$/iu','',trim($a))??$a;
    $a=preg_replace('/,\s*[^,]*maakond\s*$/iu','',$a)??$a;
    return $a;
}

/** The owner's pizzerias for the video form: [{id,name,address,phone,brand}], sorted by name. */
function pp1883_points(): array {
    $names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
    $ids=[];foreach(pp_locations() as $l){$ids[(int)$l['id']]=true;$names[(int)$l['id']]=(string)$l['name'];}
    foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$ids[(int)$m[1]]=true;
    foreach(pp1847_overrides()['hidden'] as $h)unset($ids[(int)$h]);
    foreach(pp1847_overrides()['names'] as $id=>$n)$names[(int)$id]=(string)$n;
    $site=pp1883_site_contacts();$out=[];
    foreach(array_keys($ids) as $id){
        $c=$site[(string)$id]??[];
        $out[]=['id'=>$id,'name'=>$names[$id]??('Pitseeria '.$id),'address'=>pp1883_address((string)($c['address']??'')),
            'phone'=>pp214100_phone($id,(string)($c['phone']??'')),'brand'=>pp1848_brand($id)];
    }
    usort($out,static fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    return $out;
}

/** The Peetri pizza photos bundled for the video (taken from peetripizza.ee, 13.12). */
const PP1883_PIZZAS=['pepperoni'=>'Pepperoni','margherita'=>'Margherita','peetri'=>'Peetri Pizza','mafioso'=>'Mafioso','cananas'=>'Cananas','primavera'=>'Primavera Verde','bolognese'=>'Bolognese'];

/** Tab icon (film frame), same line style as PP1881_TAB_ICONS. */
const PP1883_TAB_ICONS=['video'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="2"/><path d="M10 9.5v5l4.5-2.5z"/></svg>'];
