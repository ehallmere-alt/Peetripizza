<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.59 — Robinsoni OS header in one line (owner 19.12 «Сделай шапку солиднее и функциональнее», «Го все»).
 * (1) the name of the open page instead of «Robinsoni OS» + date, (2) Lukusta as a lock icon, (3) «2/2 töötab · 10:11»
 * instead of «Online · 10:11:23», (4) a bell with complaints waiting + Meelespea, (5) today's money on every page.
 * Read only: same private_data files as Täna, never writes, never contacts peetripizza.ee. Any error -> plain header.
 */

/** Page name shown in the header. */
function pp19590_title(string $view): string {
    static $t=['punktid'=>'Täna','koht'=>'Pitseeria','aruanne'=>'Aruanne','kuu'=>'Kuu aruanne','aasta'=>'Aasta','tooted'=>'Tooted','muuk'=>'Mida müüme','koduleht'=>'Koduleht',
        'toob'=>'Kes toob','tainas'=>'Tainas','karbid'=>'Karbid','kohad'=>'Pitseeriad','pitseeriad'=>'Seaded','video'=>'Video','frantsiis'=>'Frantsiis','fr'=>'Frantsiis',
        'brand'=>'Bränd','retseptid'=>'Retseptid','retsept'=>'Pitsa','toode'=>'Toode','hinnad'=>'Hinnad','tervis'=>'Tervis','esitlus'=>'Esitlus',
        'kaebused'=>'Kaebused','kaebus'=>'Kaebused','veel'=>'Kõik lehed','koduleht'=>'Koduleht','kampaaniad'=>'Kampaaniad','plakat'=>'Plakat','trykised'=>'Trükised','ekraanid'=>'Ekraanid','kkk'=>'Küsimused','arved'=>'Arved','ekraan'=>'Suur ekraan','hommik'=>'Hommik minutiga','kalender'=>'Kalender','paevapilt'=>'Päeva pilt','aastapilt'=>'Aasta pilt','uus'=>'Uus pitseeria','grammid'=>'Grammid','allergeenid'=>'Allergeenid','ost'=>'Ostunimekiri','kontroll'=>'Kontroll','teekond'=>'Partneri teekond','eksam'=>'Eksam','raamat'=>'Standardite raamat','kaart'=>'Kaart','yleandmine'=>'Üleandmine','raske'=>'Raske olukord','votjad'=>'Partnerid'];
    return $t[$view]??'Robinsoni OS';
}

/** Pizzerias this login sees (same list as Täna, without reading the site). */
function pp19590_ids(): array {
    $names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
    $ids=[];foreach(pp_locations() as $l){$ids[(int)$l['id']]=true;$names[(int)$l['id']]=(string)$l['name'];}
    foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$ids[(int)$m[1]]=true;
    if(function_exists('pp1941_brand_names')){pp1941_brand_names($names);foreach(array_keys($GLOBALS['pp1941_pappa_auto']??[]) as $g)$ids[$g]=true;}
    $ov=pp1847_overrides();
    foreach($ov['brands'] as $g=>$bv)if($bv==='pappa'&&isset($names[$g]))$ids[$g]=true;
    foreach($ov['hidden'] as $h)unset($ids[$h]);
    return array_map('intval',pp1894_scope(array_keys($ids)));
}

/** ['ok'=>open pizzerias, 'all'=>pizzerias that have started, 'cents'=>today's turnover]. Same rule as the Täna rows. */
function pp19590_stats(array $ids,int $now): array {
    if(!function_exists('pp1901_state')&&is_file(__DIR__.'/os-feed-v1901.php'))require_once __DIR__.'/os-feed-v1901.php';
    $ok=0;$all=0;$cents=0;$started=[];$pts=[];
    foreach($ids as $id){$p=$pts[(int)$id]=pp1847_point((int)$id);$cents+=(int)$p['today_cents'];
        $fd=function_exists('pp1901_state')?pp1901_state((int)$id):['at'=>0];$feed=!empty($fd['at'])&&$now-(int)$fd['at']<=180;
        if((int)$p['devices']===0&&!$feed)continue; // not started yet: not counted, like «Pole veel alustanud»
        $all++;$started[]=(int)$id;}
    // v20.29 owner 25.12 «видно реально открыта ли точка»: open pizzerias, not «OS can read the orders»
    $n=pp202900_count(pp202900_all($started,$pts,(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Tallinn'))));$ok=$n['o'];
    return ['ok'=>$ok,'all'=>$all,'cents'=>$cents,'n'=>$n,'blind'=>$cents===0&&function_exists('pp215500_blind')&&pp215500_blind(array_map('intval',$ids),$pts,(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Tallinn')))]; // v21.0.55
}

/** «2/2 online», or «Offline» when nothing has started yet (v21.0.13: it said a green «Online»). One pizzeria: the word alone, not «0/1 online» (v21.0.16). */
function pp19590_state_text(array $s): string {
    if($s['all']===1)return $s['ok']===1?'Online':'Offline';
    return $s['all']>0?$s['ok'].'/'.$s['all'].' online':'Offline';
}

/** Header data, or null on any problem (then the page shows the plain header). */
function pp19590_data(string $view,bool $boss,int $kbOpen): ?array {
    try{
        $s=pp19590_stats(pp19590_ids(),time());
        $memo=$boss&&function_exists('pp19500_list')?count(pp19500_list()):0;
        return ['title'=>function_exists('pp206000_title')?pp206000_title($view):pp19590_title($view),'state'=>pp19590_state_text($s),'none'=>$s['ok']===0,'good'=>$s['all']>0&&$s['n']['k']+$s['n']['m']+$s['n']['q']===0,
            'eur'=>$s['blind']?'–':pp1861_eur($s['cents'],true),'kb'=>$kbOpen,'memo'=>$memo,
            'bell'=>$kbOpen>0?'?v=kaebused':'?v=punktid#meelespea'];
    }catch(Throwable $e){return null;}
}

const PP19590_BELL='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16v-5a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>';
