<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (1) — owner 24.12 «Го все»: how many people opened the QR code of a campaign poster.
 * The QR of auth/os-kampaania-v19950.php leads to q.php?c=<campaign>-<p|r><pizzeria or 0>; q.php counts and sends the phone on to
 * peetripizza.ee / pappapizza.ee. Kept: code, address, openings per day. No IP address, no cookie, nothing about the person.
 * Data: private_data/os-qr-v19960.json {'u':{code:{'url':…,'d':{day:n}}}}.
 */
const PP19961_FILE='os-qr-v19960.json';
const PP19961_MAX=600;

function pp19961_code_ok(string $c): bool {return (bool)preg_match('/^[a-f0-9]{8}-[pr]\d{1,7}$/D',$c);}
/** Only the two sites, so q.php can never be used to send people anywhere else. */
function pp19961_url_ok(string $u): bool {
    foreach(['https://peetripizza.ee','https://pappapizza.ee'] as $b)if($u===$b||(str_starts_with($u,$b.'/')&&preg_match('~^[A-Za-z0-9._\~%/:-]{1,300}$~D',$u)))return true;
    return false;
}

/** The address for the QR code of one poster; the site itself when the code can not be kept. */
function pp19961_link(string $k,string $brand,int $one,string $url): string {
    $c=$k.'-'.($brand==='pappa'?'r':'p').max(0,$one);$base=pp1929_base_url();
    if($base===''||!pp19961_code_ok($c)||!pp19961_url_ok($url))return $url;
    $was=pp1881m_read(PP19961_FILE)['u'][$c]['url']??null;
    if($was!==$url&&!pp19950_update(PP19961_FILE,static function(array $j)use($c,$url):?array{
        $u=(array)($j['u']??[]);
        if(!isset($u[$c])&&count($u)>=PP19961_MAX){$live=pp19950_all();$u=array_filter($u,static fn($x)=>isset($live[substr((string)$x,0,8)]),ARRAY_FILTER_USE_KEY);if(count($u)>=PP19961_MAX)return null;}
        $u[$c]=['url'=>$url,'d'=>(object)(array)($u[$c]['d']??[])];$j['u']=$u;return $j;}))return $url;
    return $base.'/q.php?c='.$c;
}

/** q.php: count one opening, give the address. A campaign that is gone still leads to the front page. */
function pp19961_open(string $c,string $ua,string $day): string {
    if(!pp19961_code_ok($c))return 'https://peetripizza.ee';
    $home=$c[9]==='r'?'https://pappapizza.ee':'https://peetripizza.ee';
    $url=(string)(pp1881m_read(PP19961_FILE)['u'][$c]['url']??'');
    if(!pp19961_url_ok($url))return $home;
    // link previews (Facebook, Messenger, WhatsApp …) and robots are not people
    if($ua===''||preg_match('/bot|crawl|spider|preview|facebookexternalhit|facebot|whatsapp|telegram|slack|curl|wget|python|headless/i',$ua))return $url;
    pp19950_update(PP19961_FILE,static function(array $j)use($c,$day):?array{
        if(!isset($j['u'][$c]))return null;
        $d=(array)($j['u'][$c]['d']??[]);$d[$day]=min(1000000,(int)($d[$day]??0)+1);ksort($d);$j['u'][$c]['d']=array_slice($d,-400,null,true);return $j;});
    return $url;
}

/** Openings of one campaign: ['n'=>all,'by'=>[pizzeria id or 0 => n]]. $ids = pizzerias this login sees. */
function pp19961_stats(string $k,array $ids): array {
    $o=['n'=>0,'by'=>[],'codes'=>0];
    foreach((array)(pp1881m_read(PP19961_FILE)['u']??[]) as $c=>$r){
        if(!pp19961_code_ok((string)$c)||!str_starts_with((string)$c,$k.'-')||!is_array($r))continue;
        $id=(int)substr((string)$c,10);if($id>0&&!in_array($id,$ids,true))continue;
        $n=array_sum(array_map('intval',(array)($r['d']??[])));$o['codes']++;$o['n']+=$n;$o['by'][$id]=($o['by'][$id]??0)+$n;}
    arsort($o['by']);return $o;
}
function pp19961_html(string $k,array $ids,callable $nameOf): string {
    $s=pp19961_stats($k,$ids);
    if(!$s['codes'])return '<p class="hint95">QR-kood hakkab lugema, kui avad plakati ja prindid selle.</p>';
    $by=[];foreach($s['by'] as $id=>$n)if($n)$by[]=($id?$nameOf($id):'ühine plakat').' '.$n;
    return '<p class="qr96"><b>'.$s['n'].'</b> '.($s['n']===1?'kord avati':'korda avati').' plakati QR-kood'.($by?' <small>'.pp19950_e(implode(' · ',$by)).'</small>':'').'</p>'
        .'<p class="hint95">Loeme avamisi, mitte tellimusi. Üks inimene võib avada mitu korda.</p>';
}
