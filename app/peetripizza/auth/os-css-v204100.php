<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.41 (103) — Robinsoni OS opens faster: 40–50 stylesheets of a page go out as up to four files.
 * Same files, same order, so the look cannot change. The sources stay in assets/, omanik.php still lists them one by one;
 * here the list is only cut into parts and sent to ../oscss.php. Parts 1 and 3 are the same on (almost) every page,
 * so the browser keeps them when the owner goes from page to page.
 * PP_OS_CSS_ONE=0 in the environment (API tests) or ?css=eraldi in the address leaves the list as it was.
 */
const PP204100_CUT=['os-base-b-v19650','os-koht-v19980','os-grammid-v203200'];

/** Fingerprint of these files: changes with every new version of any of them. */
function pp204100_key(array $names): string {
    $s='';foreach($names as $n)$s.=$n.':'.(string)@filesize(dirname(__DIR__).'/assets/'.$n.'.css').':'.(string)@filemtime(dirname(__DIR__).'/assets/'.$n.'.css').';';
    return substr(hash('sha256',$s),0,12);
}

/** Names from the address: only stylesheets that lie in assets/. */
function pp204100_names(string $f): array {
    $o=[];foreach(array_slice(explode('.',$f),0,90) as $n)if(preg_match('/^[a-z0-9-]{3,60}$/D',$n)&&is_file(dirname(__DIR__).'/assets/'.$n.'.css'))$o[]=$n;
    return $o;
}

/** The files one after another; addresses inside them are counted from assets/. */
function pp204100_build(array $names): string {
    $o='';
    foreach($names as $n){
        $c=(string)file_get_contents(dirname(__DIR__).'/assets/'.$n.'.css');
        $o.='/* == '.$n." == */\n".preg_replace('~url\((["\']?)(?!data:|#|/|https?:)~i','url($1assets/',$c)."\n";
    }
    return $o;
}

/** $head = a piece of <head>. Every stylesheet of assets/ in it is replaced by the glued files, everything else stays. */
function pp204100_css(string $head): string {
    if(getenv('PP_OS_CSS_ONE')==='0'||($_GET['css']??'')==='eraldi')return $head;
    $re='~<link rel="stylesheet" href="\.\./assets/([a-z0-9-]+)\.css(?:\?v=[0-9.]*)?">~';
    if(!preg_match_all($re,$head,$m)||count($m[1])!==substr_count($head,'rel="stylesheet"'))return $head; // an unusual link: do not guess the order
    $parts=[[]];
    foreach($m[1] as $n){
        if(!is_file(dirname(__DIR__).'/assets/'.$n.'.css'))return $head;
        $parts[count($parts)-1][]=$n;if(in_array($n,PP204100_CUT,true))$parts[]=[];
    }
    $links='';foreach($parts as $p)if($p)$links.='<link rel="stylesheet" href="../oscss.php?f='.implode('.',$p).'&amp;k='.pp204100_key($p).'">';
    $first=true;
    return (string)preg_replace_callback($re,static function()use(&$first,$links){$r=$first?$links:'';$first=false;return $r;},$head);
}
