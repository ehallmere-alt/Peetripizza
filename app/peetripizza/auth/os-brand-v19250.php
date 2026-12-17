<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.25 — Robinsoni OS «Bränd» with confirmation (owner 17.12 after the franchise meeting:
 * «акцепт на брэндбуке»). A Juhataja (franchisee) reads the brand book and taps «Olen tutvunud ja kinnitan».
 * The owner sees per pizzeria: confirmed by whom and when, or still waiting.
 * The brand book version is a hash of its own HTML: any change to pp1900_brandbook() asks everybody to confirm again.
 * One small file private_data/brand-ok-v19250.json: one line per Juhataja (key, name, pizzerias, version, time).
 * No passwords, no customer data. Nothing is sent to peetripizza.ee.
 */

function pp19250_file(): string {return pp1847_dir().'/brand-ok-v19250.json';}

/** Current brand book version: 10 hex characters of the brand book HTML hash. */
function pp19250_version(): string {
    static $v=null;
    if($v===null)$v=substr(hash('sha256',pp1900_brandbook('../assets/')),0,10);
    return $v;
}

/** @return array<string,array{name:string,ids:int[],v:string,at:int}> keyed by Juhataja key */
function pp19250_rows(): array {
    $j=pp1847_json(pp19250_file());$out=[];
    foreach((array)($j['rows']??[]) as $k=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{12}$/',(string)$k))continue;
        $out[(string)$k]=['name'=>(string)($r['name']??''),'ids'=>array_values(array_filter(array_map('intval',(array)($r['ids']??[])),static fn($x)=>$x>0)),
            'v'=>(string)($r['v']??''),'at'=>(int)($r['at']??0)];
    }
    return $out;
}

/** The Juhataja confirms the current brand book. */
function pp19250_accept(array $mgr): bool {
    $k=(string)($mgr['key']??'');if(!preg_match('/^[a-f0-9]{12}$/',$k))return false;
    $f=pp19250_file();$d=dirname($f);if(!is_dir($d)&&!@mkdir($d,0700,true))return false;
    $h=@fopen($f,'c+');if(!$h)return false;
    $ok=false;
    if(flock($h,LOCK_EX)){
        $j=json_decode((string)stream_get_contents($h),true);$rows=is_array($j['rows']??null)?$j['rows']:[];
        $rows[$k]=['name'=>mb_substr((string)($mgr['name']??''),0,40,'UTF-8'),'ids'=>array_values(array_map('intval',(array)($mgr['ids']??[]))),
            'v'=>pp19250_version(),'at'=>time()];
        rewind($h);ftruncate($h,0);$ok=fwrite($h,(string)json_encode(['rows'=>$rows],JSON_UNESCAPED_UNICODE))!==false;fflush($h);flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);
    return $ok;
}

function pp19250_when(int $t): string {
    $d=(new DateTimeImmutable('@'.$t))->setTimezone(new DateTimeZone('Europe/Tallinn'));
    return $d->format('j.m.Y').' kell '.$d->format('H:i');
}

/** Bottom box for a Juhataja: the button, or «Kinnitatud …». */
function pp19250_mgr_box(array $mgr,string $csrf): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $r=pp19250_rows()[(string)($mgr['key']??'')]??null;
    if($r&&$r['v']===pp19250_version())
        return '<section class="bb250 done" id="kinnitus"><i aria-hidden="true"></i><div><b>Kinnitatud</b><span>'.$e($r['name']).' · '.$e(pp19250_when($r['at'])).'</span></div></section>';
    $again=$r!==null;
    return '<section class="bb250 ask" id="kinnitus"><div><b>'.($again?'Brand book on muutunud':'Kinnita brand book').'</b>'
        .'<span>'.($again?'Loe uus versioon läbi ja kinnita uuesti.':'Loe läbi. Sinu pitseeria kasutab ainult neid logosid, värve ja reegleid.').'</span></div>'
        .'<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="bb-ok">'
        .'<button type="submit" class="primary">Olen tutvunud ja kinnitan</button></form></section>';
}

/**
 * Top box for the owner: per pizzeria, who confirmed the current version and when.
 * A pizzeria counts as confirmed when any Juhataja who sees it (own list, or empty list = all) confirmed.
 */
function pp19250_owner_box(array $ids,callable $nameOf,callable $chip): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $v=pp19250_version();$rows=pp19250_rows();$mgrs=pp1894_managers();
    $list='';$okN=0;
    foreach($ids as $id){
        $id=(int)$id;$has=false;$best=null;
        foreach($mgrs as $k=>$m){
            if($m['ids']&&!in_array($id,$m['ids'],true))continue;
            $has=true;$r=$rows[$k]??null;
            if($r&&$r['v']===$v&&(!$best||$r['at']<$best['at']))$best=$r+['name'=>$m['name']];
        }
        if($best){$okN++;$st='<span class="ok">'.$e($best['name']).' · '.$e(pp19250_when($best['at'])).'</span>';$cls='ok';}
        elseif($has){$st='<span class="wait">Ootab kinnitust</span>';$cls='wait';}
        else{$st='<span class="none">Juhatajat pole</span>';$cls='none';}
        $list.='<li class="'.$cls.'">'.$chip($id).'<b>'.$e($nameOf($id)).'</b>'.$st.'</li>';
    }
    $n=count($ids);
    return '<section class="bb250 owner" id="kinnitus"><div class="h"><b>Kinnitused</b><span>'.$okN.' / '.$n.' pitseeriat</span></div>'
        .'<ul>'.$list.'</ul><p>Juhataja kinnitab oma parooliga Brändi lehel. Kui brand book muutub, küsitakse kinnitust uuesti.</p></section>';
}
