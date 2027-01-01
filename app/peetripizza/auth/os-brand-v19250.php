<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.25 — Robinsoni OS: a Juhataja (franchisee) confirms a document, the owner sees who did
 * (owner 17.12 after the franchise meeting: «акцепт на брэндбуке, рецепты»).
 * Documents: 'brand' (the «Bränd» tab) and 'retseptid' (the «Retseptid» tab, auth/os-recipes-v19250.php).
 * The version of a document is a hash of its content: any change asks everybody to confirm again.
 * One small file private_data/os-confirm-v19250.json: per document one line per Juhataja (key, name, pizzerias, version, time).
 * No passwords, no customer data. Nothing is sent to peetripizza.ee.
 */

const PP19250_DOCS=['brand'=>'brand book','retseptid'=>'retseptid'];

function pp19250_file(): string {return pp1847_dir().'/os-confirm-v19250.json';}

/** Current version of a document: 10 hex characters of its content hash. */
function pp19250_version(string $doc): string {
    static $v=[];
    if(!isset($v[$doc]))$v[$doc]=substr(hash('sha256',$doc==='brand'?pp1900_brandbook('../assets/'):pp19251_fingerprint()),0,10);
    return $v[$doc];
}

/** @return array<string,array{name:string,ids:int[],v:string,at:int}> keyed by Juhataja key */
function pp19250_rows(string $doc): array {
    $j=pp1847_json(pp19250_file());$out=[];
    foreach((array)($j['docs'][$doc]??[]) as $k=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{12}$/',(string)$k))continue;
        $out[(string)$k]=['name'=>(string)($r['name']??''),'ids'=>array_values(array_filter(array_map('intval',(array)($r['ids']??[])),static fn($x)=>$x>0)),
            'v'=>(string)($r['v']??''),'at'=>(int)($r['at']??0)];
    }
    return $out;
}

/** The Juhataja confirms the current version of a document. */
function pp19250_accept(array $mgr,string $doc): bool {
    if(!isset(PP19250_DOCS[$doc]))return false;
    $k=(string)($mgr['key']??'');if(!preg_match('/^[a-f0-9]{12}$/',$k))return false;
    $f=pp19250_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    require_once __DIR__.'/kirjuta-v214200.php';if(!pp214700_aside($f))return false; // v21.0.53: a damaged file is put aside, not written over
    $h=@fopen($f,'c+');if(!$h)return false;
    $ok=false;
    if(flock($h,LOCK_EX)){
        $raw=(string)stream_get_contents($h);$j=json_decode($raw,true);$docs=is_array($j['docs']??null)?$j['docs']:[];
        $docs[$doc]=is_array($docs[$doc]??null)?$docs[$doc]:[];
        $docs[$doc][$k]=['name'=>mb_substr((string)($mgr['name']??''),0,40,'UTF-8'),'ids'=>array_values(array_map('intval',(array)($mgr['ids']??[]))),
            'v'=>pp19250_version($doc),'at'=>time()];
        $ok=pp_rewrite($h,json_encode(['docs'=>$docs],JSON_UNESCAPED_UNICODE),$raw);flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);
    return $ok;
}

function pp19250_when(int $t): string {
    $d=(new DateTimeImmutable('@'.$t))->setTimezone(new DateTimeZone('Europe/Tallinn'));
    return $d->format('j.m.Y').' kell '.$d->format('H:i');
}

/** Box for a Juhataja: the button, or «Kinnitatud …». */
function pp19250_mgr_box(array $mgr,string $csrf,string $doc='brand'): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $r=pp19250_rows($doc)[(string)($mgr['key']??'')]??null;
    if($r&&$r['v']===pp19250_version($doc))
        return '<section class="bb250 done" id="kinnitus"><i aria-hidden="true"></i><div><b>Kinnitatud</b><span>'.$e($r['name']).' · '.$e(pp19250_when($r['at'])).'</span></div></section>';
    $again=$r!==null;$brand=$doc==='brand';
    $title=$brand?($again?'Brand book on muutunud':'Kinnita brand book'):($again?'Retseptid on muutunud':'Kinnita retseptid');
    $text=$again?'Loe uus versioon läbi ja kinnita uuesti.'
        :($brand?'Loe läbi. Sinu pitseeria kasutab ainult neid logosid, värve ja reegleid.':'Loe läbi. Sinu pitseeria teeb pitsad ainult nende retseptide järgi.');
    return '<section class="bb250 ask" id="kinnitus"><div><b>'.$title.'</b><span>'.$text.'</span></div>'
        .'<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="'.($brand?'bb-ok':'rc-ok').'">'
        .'<button type="submit" class="primary">Olen tutvunud ja kinnitan</button></form></section>';
}

/**
 * Box for the owner: per pizzeria, who confirmed the current version and when.
 * A pizzeria counts as confirmed when any Juhataja who sees it (own list, or empty list = all) confirmed.
 */
function pp19250_owner_box(array $ids,callable $nameOf,callable $chip,string $doc='brand'): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $v=pp19250_version($doc);$rows=pp19250_rows($doc);$mgrs=pp1894_managers();
    $list='';$okN=0;$any=false;
    foreach($ids as $id){
        $id=(int)$id;$has=false;$best=null;
        foreach($mgrs as $k=>$m){
            if(!in_array($id,$m['ids'],true))continue; // v19.71 (5): no pizzerias = none
            $has=$any=true;$r=$rows[$k]??null;
            if($r&&$r['v']===$v&&(!$best||$r['at']<$best['at']))$best=$r+['name'=>$m['name']];
        }
        if($best){$okN++;$st='<span class="ok">'.$e($best['name']).' · '.$e(pp19250_when($best['at'])).'</span>';$cls='ok';}
        elseif($has){$st='<span class="wait">Ootab kinnitust</span>';$cls='wait';}
        else{$st='<span class="none">Juhatajat pole</span>';$cls='none';}
        $list.='<li class="'.$cls.'">'.$chip($id).'<b>'.$e($nameOf($id)).'</b>'.$st.'</li>';
    }
    $n=count($ids);$what=$doc==='brand'?'brand book':'retseptid';
    return '<details class="bb250 owner" id="kinnitus"'.($doc==='brand'&&$n<6?' open':'').'><summary class="h">'.($doc==='brand'?'':pp207000_ico('kontroll')).'<b>Kinnitused</b><span>'.$okN.' / '.$n.' pitseeriat</span></summary>'
        .($any||$n<2?'<ul>'.$list.'</ul>':'<p class="no202">Ühelgi pitseerial pole juhatajat.<a href="?v=pitseeriad#juhatajad">Lisa juhataja</a></p>').'<p>Juhataja kinnitab oma parooliga. Kui '.$what.' muutub, küsitakse kinnitust uuesti.</p></details>';
}
