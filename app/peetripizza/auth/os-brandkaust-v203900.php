<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.39 (112) — owner 25.12: a folder a partner or a print shop opens by a link: logos, colours, font, photos.
 * brand.php?k=<token>. Off until the owner makes the link; «Tee uus link» makes the old one dead. Only files that are on the public sites.
 * private_data/os-brandkaust-v203900.json {'t':token}.
 */
const PP203900_BK='os-brandkaust-v203900.json';
const PP203900_BK_LOGO=['peetri'=>[['peetri-logo-green-v19480.png','Logo, roheline'],['peetri-pizza-logo.png','Lai logo'],['pp-logo-square.png','Ruut'],['receipt-logo-peetri-v1850.png','Must-valge']],
    'pappa'=>[['reel-v1883/pappa-logo.jpg','Logo'],['pappa-logo-v1848.png','Logo, läbipaistev taust'],['receipt-logo-pappa-v1850.png','Must-valge']]];
const PP203900_BK_COLOR=['peetri'=>[['Kollane','#FFD200'],['Roheline','#00713A'],['Must','#161616'],['Valge','#FFFFFF']],'pappa'=>[['Punane','#C8102E'],['Must','#161616'],['Valge','#FFFFFF']]];
const PP203900_BK_FONT=['reel-v1883/montserrat-latin-800-normal.woff2','reel-v1883/montserrat-latin-900-normal.woff2'];
function pp203900_bk_token(): string {$t=(string)(pp1881m_read(PP203900_BK)['t']??'');return preg_match('/^[a-f0-9]{24}$/D',$t)?$t:'';}
function pp203900_bk_set(bool $on): bool {return pp19950_update(PP203900_BK,static fn(array $j):array=>$on?['t'=>bin2hex(random_bytes(12))]:['t'=>'']);}
/** [file under assets/, name in the folder, words] of a brand. */
function pp203900_bk_files(string $br): array {
    $B=$br==='pappa'?'pappa-pizza':'peetri-pizza';$o=['logod'=>[],'fotod'=>[],'kiri'=>[]];
    foreach(PP203900_BK_LOGO[$br] as [$f,$n])$o['logod'][]=[$f,$B.'/logod/'.basename($f),$n];
    foreach(pp20500_data()['pizzas'] as $p)if($p[0]===$br&&$p[3]!==''){$k=trim((string)preg_replace('/[^a-z0-9]+/','-',strtr(mb_strtolower((string)$p[1],'UTF-8'),['õ'=>'o','ä'=>'a','ö'=>'o','ü'=>'u','š'=>'s','ž'=>'z'])),'-');$o['fotod'][$k]=['menuu-v20500/'.$p[3].'.webp',$B.'/fotod/'.$k.'.webp',(string)$p[1]];}
    ksort($o['fotod']);$o['fotod']=array_values($o['fotod']);
    foreach(PP203900_BK_FONT as $f)$o['kiri'][]=[$f,$B.'/kiri/'.basename($f),'Montserrat'];
    foreach($o as $k=>$L)$o[$k]=array_values(array_filter($L,static fn($x)=>is_file(dirname(__DIR__).'/assets/'.$x[0])));
    return $o;
}
/** A zip without compression (pictures are packed already); no PHP extension needed. */
function pp203900_bk_zip(string $br): string {
    $A=[];foreach(pp203900_bk_files($br) as $L)foreach($L as [$f,$n,$_])$A[$n]=(string)file_get_contents(dirname(__DIR__).'/assets/'.$f);
    $t=($br==='pappa'?'Pappa Pizza':'Peetri Pizza')."\r\n\r\nVärvid\r\n";foreach(PP203900_BK_COLOR[$br] as [$n,$h])$t.=$n.' '.$h."\r\n";
    $A[($br==='pappa'?'pappa-pizza':'peetri-pizza').'/loe-mind.txt']="\xEF\xBB\xBF".$t."\r\nKiri: Montserrat 800 ja 900, vaba litsents SIL OFL.\r\nLogo ümber jäta vaba ruumi. Logo värve ja kuju ära muuda.\r\n";
    $o='';$dir='';$n=0;$d=(((int)date('Y')-1980)<<9)|((int)date('n')<<5)|(int)date('j');
    foreach($A as $name=>$x){$c=crc32($x);$l=strlen($x);$h=pack('vvvvvVVVvv',20,0x0800,0,0,$d,$c,$l,$l,strlen($name),0);$dir.="PK\x01\x02".pack('v',20).$h.pack('vvvVV',0,0,0,0,strlen($o)).$name;$o.="PK\x03\x04".$h.$name.$x;$n++;}
    return $o.$dir."PK\x05\x06".pack('vvvvVVv',0,0,$n,$n,strlen($dir),strlen($o),0);
}
function pp203900_bk_box(string $csrf): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$t=pp203900_bk_token();$u=pp1929_base_url().'/brand.php?k='.$t;
    $f=static fn(string $on,string $txt,string $cls):string=>'<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="bk-link"><input type="hidden" name="on" value="'.$on.'"><button type="submit" class="'.$cls.'">'.$txt.'</button></form>';
    return '<section class="panel wide bk39 noprint" id="kaust39"><header><h2>Kaust partnerile</h2></header>'.($t===''?'<p>Partner või trükikoda laadib logod, värvid, kirja ja fotod ise alla. Link töötab alles siis, kui sa selle teed.</p>'.$f('1','Tee link','btn30')
        :'<p>Saada see link partnerile või trükikojale. Seal on ainult logod, värvid, kiri ja pitsade fotod.</p><input type="text" readonly value="'.$e($u).'" aria-label="Link"><div><a class="btn30" href="'.$e($u).'" target="_blank" rel="noopener">Ava kaust</a>'.$f('1','Tee uus link, vana lakkab töötamast','sec34').$f('','Lülita välja','sec34').'</div>').'</section>';
}
