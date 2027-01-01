<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/**
 * v19.0 Robinsoni OS «люкс» (owner 14.12 «сделай все супер люкс, эффекты слайды графики, дорого» + «добавим brand book»):
 *  - pp1900_spark(): small line of today's orders for every pizzeria card (Täna).
 *  - pp1900_medal(): 1 / 2 / 3 by today's money.
 *  - pp1900_brandbook(): the «Bränd» tab — logos to download, colours with codes, font, rules, print to PDF.
 * Only reads files that already exist; writes nothing.
 */

const PP1900_TAB_ICON='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.6 5.6 6 .6-4.5 4 1.3 6-5.4-3.1-5.4 3.1 1.3-6-4.5-4 6-.6z"/></svg>';

/** Today's orders as a growing line (10:00 → closing), up to the current hour. */
function pp1900_spark(array $hours,int $nowHour,string $brand): string {
    $from=10;$to=23;
    for($h=0;$h<24;$h++)if((int)($hours[$h]??0)>0){$from=min($from,$h);$to=max($to,$h+1);}
    $to=min(24,$to);$end=min($to,max($from,$nowHour+1));
    $s=0;for($h=0;$h<$from;$h++)$s+=(int)($hours[$h]??0);
    $pts=[$from=>$s];for($h=$from;$h<$end;$h++){$s+=(int)($hours[$h]??0);$pts[$h+1]=$s;}
    if($s<=0||count($pts)<2)return '';
    $W=300;$H=56;$pad=4;
    $x=static fn(float $h)=>round($pad+($h-$from)*($W-2*$pad)/max(1,$to-$from),1);
    $y=static fn(float $v)=>round($H-$pad-$v*($H-2*$pad)/max(1,$s),1);
    $d='';foreach($pts as $h=>$v)$d.=($d===''?'M':'L').$x($h).' '.$y($v).' ';
    $d=trim($d);$lx=$x($end);$ly=$y($s);
    return '<svg class="spark99 '.($brand==='pappa'?'pappa':'peetri').'" viewBox="0 0 '.$W.' '.$H.'" preserveAspectRatio="none" aria-hidden="true">'
        .'<path class="a" d="'.$d.' L'.$lx.' '.($H-$pad).' L'.$x($from).' '.($H-$pad).' Z"/>'
        .'<path class="l" d="'.$d.'"/><circle cx="'.$lx.'" cy="'.$ly.'" r="3.5"/></svg>';
}

function pp1900_medal(int $place): string {
    if($place<1)return '';
    if($place>3)return '<span class="medal99 mn">'.$place.'</span>'; // v19.2.1: plain place number after the top three
    return '<span class="medal99 m'.$place.'" title="'.$place.'. koht täna">'.$place.'</span>';
}

/** Hidden SVG gradients used by the charts (kept outside <main>, so the 20 s live refresh never removes them). */
function pp1900_defs(): string {
    return '<svg class="defs99" width="0" height="0" aria-hidden="true" focusable="false"><defs>'
        .'<linearGradient id="g99area" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#86dcaa" stop-opacity=".55"/><stop offset="1" stop-color="#86dcaa" stop-opacity="0"/></linearGradient>'
        .'<linearGradient id="g99peetri" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#1f7a4f" stop-opacity=".28"/><stop offset="1" stop-color="#1f7a4f" stop-opacity="0"/></linearGradient>'
        .'<linearGradient id="g99pappa" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#c8102e" stop-opacity=".22"/><stop offset="1" stop-color="#c8102e" stop-opacity="0"/></linearGradient>'
        .'</defs></svg>';
}

/** «Bränd» tab. $asset = path prefix to assets ('../assets/'). */
function pp1900_brandbook(string $asset,string $only=''): string { // v21.0.17: $only = a Juhataja of one brand gets its logos; the text he confirms (pp19250 hash) is made without it
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $logos=[
        ['Peetri Pizza','icon30-peetri-512-v1851.png','Ruut, värviline','light'],
        ['Peetri Pizza','peetri-pizza-logo.png','Lai logo','light'],
        ['Peetri Pizza','peetri-logo-green-v19480.png','Roheline, valgel taustal','light'], // v19.48 owner 18.12
        ['Peetri Pizza','receipt-logo-peetri-v1850.png','Must-valge (tšekk)','light'],
        ['Pappa Pizza','icon30-pappa-512-v1851.png','Ruut, värviline','light'],
        ['Pappa Pizza','pappa-logo-v1848.png','Logo','light'],
        ['Pappa Pizza','receipt-logo-pappa-v1850.png','Must-valge (tšekk)','light'],
        ['Robinsoni OS','os-icon-512-v1894.png','Rakenduse ikoon','dark'],
    ];
    $colors=[
        ['Smaragd','#0F3D2A','Päis, tumedad paneelid','dark'],
        ['Peetri roheline','#1F7A4F','Peetri Pizza, nupud','dark'],
        ['Münt','#86DCAA','Graafikud tumedal','light'],
        ['Pappa punane','#C8102E','Ainult Pappa Pizza','dark'],
        ['Kuld','#C9A45C','Väike detail: joon, medal, täht','light'],
        ['Tint','#13241B','Tekst','dark'],
        ['Paber','#EEF2EE','Lehe taust','light'],
        ['Valge','#FFFFFF','Kaardid','light'],
    ];
    $o='<section class="bb99" aria-label="Brand book">';
    $o.='<header class="bb99-head"><div><span class="eyebrow">Robinsoni Restoranid</span><h2>Brand book</h2><p>Peetri Pizza ja Pappa Pizza: logod, värvid, kiri ja reeglid. Üks stiil igal pool.</p></div>'
        .'<button type="button" class="bb99-print" data-bb99-print><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"/></svg>Prindi või salvesta PDF</button></header>';
    if($only!=='')$logos=array_values(array_filter($logos,static fn($l)=>$l[0]!==($only==='pappa'?'Peetri Pizza':'Pappa Pizza')));
    // logos
    $o.='<div class="bb99-panel"><h3><span class="gold99"></span>Logod</h3><div class="bb99-logos">';
    foreach($logos as [$brand,$file,$label,$bg]){
        $src=$asset.$file;
        $o.='<figure class="bb99-logo '.$bg.'"><div class="pic"><img src="'.$e($src).'" alt="'.$e($brand.' — '.$label).'" loading="lazy"></div>'
            .'<figcaption><b>'.$e($brand).'</b><span>'.$e($label).'</span><a href="'.$e($src).'" download>PNG ↓</a></figcaption></figure>';
    }
    $o.='</div></div>';
    // colours
    $o.='<div class="bb99-panel"><h3><span class="gold99"></span>Värvid</h3><div class="bb99-colors">';
    foreach($colors as $ci=>[$n,$hex,$use,$tone]){ // colour by class: the page's CSP forbids style="" attributes
        $o.='<button type="button" class="bb99-color" data-bb99-copy="'.$e($hex).'"><i class="'.$tone.' c'.($ci+1).'"></i><b>'.$e($n).'</b><code>'.$e($hex).'</code><span>'.$e($use).'</span><em>Kopeeritud</em></button>';
    }
    $o.='</div></div>';
    // type + rules
    $o.='<div class="bb99-two"><div class="bb99-panel bb99-type"><h3><span class="gold99"></span>Kiri</h3>'
        .'<p class="t1">Inter</p><p class="t2">5 409 €</p><p class="note">Pealkirjad ja numbrid: Inter, paks (800). Numbrid alati ühe laiusega, siis need ei hüppa.</p>'
        .'<p class="t3">Tavaline tekst on lihtne ja lühike.</p><p class="note">Tekst: Inter, tavaline (400–600).</p>'
        .'<p class="note">Fail: <a href="'.$e($asset.'os-v1900/inter-latin.woff2').'" download>Inter (woff2) ↓</a> · vaba litsents SIL OFL</p></div>'
        .'<div class="bb99-panel bb99-rules"><h3><span class="gold99"></span>Reeglid</h3><ul>'
        .'<li class="y">Logo ümber jäta alati vaba ruumi, vähemalt logo kõrguse pool.</li>'
        .'<li class="y">Peetri Pizza on roheline, Pappa Pizza on punane. Kumbki oma värvis.</li>'
        .'<li class="y">Kuld on ainult väike detail: joon, medal, täht. Mitte taust.</li>'
        .'<li class="y">Tekst lühike ja lihtne. Üks mõte reas.</li>'
        .'<li class="n">Ära venita ega keera logo, ära värvi seda ümber.</li>'
        .'<li class="n">Pappa punast ei kasuta Peetri juures ja vastupidi.</li>'
        .'<li class="n">Ei vilkuvaid ega pulseerivaid efekte.</li>'
        .'</ul></div></div>';
    return $o.'</section>';
}

/** v19.2.1: owner 14.12 sent the Pappa Pizza list from pappapizza.ee (choose your pizzeria).
 *  Only used to SUGGEST the brand (Lisa pitseeriad preselect + one-tap card in Seaded); nothing changes without the owner's tap. */
const PP1921_PAPPA_PLACES=['järveküla','mere pst','pärnu mnt 326','pärnu mnt. 326','puru tee','randvere','schüdlöffeli','riia 7','riia mnt 35','riia mnt. 35','tallinna 8','veskimöldre'];
function pp1921_pappa_guess(string $name): bool {
    $n=mb_strtolower(preg_replace('/\s+/u',' ',$name)??'','UTF-8');
    if($n==='')return false;
    if(str_contains($n,'pappa'))return true;
    foreach(PP1921_PAPPA_PLACES as $p){
        $i=mb_strpos($n,$p,0,'UTF-8');if($i===false)continue;
        $after=mb_substr($n,$i+mb_strlen($p,'UTF-8'),1,'UTF-8');
        if($after===''||!preg_match('/\d/u',$after))return true; // «riia 7» must not match «riia 71»
    }
    return false;
}

/** v19.4: pizzas only (drinks, dips, desserts and since v21.0.66 kebab rolls left out by the site catalogue + by volume/name), biggest first. */
function pp1922_pizzas(array $z,int $limit=10): array {
    static $simple=null;
    if($simple===null){$simple=[];
        // v19.91: drinks and dips of both sites
        if(function_exists('pp1847_json'))foreach([1,PP19900_PAPPA_BASE+1] as $s)foreach((array)((pp1847_json(pp19910_catalog_file($s))??[])['products']??[]) as $n)if(is_string($n))$simple[mb_strtolower(trim($n),'UTF-8')]=true;}
    $o=[];
    foreach($z as $n=>$q){$l=mb_strtolower(trim((string)$n),'UTF-8');
        if($l===''||isset($simple[$l]))continue;
        if(!(function_exists('pp201100_is_pizza')&&pp201100_is_pizza($l))&&((function_exists('pp201100_not_pizza')&&pp201100_not_pizza($l))||preg_match('/rull|tasku|wrap/u',$l)||preg_match('/\d\s*[,.]?\d*\s*(l|ml|cl)\b|cola|pepsi|fanta|sprite|vesi|mahl|limonaad|kaste|dip|tiramisu|kook|friikart|jook/u',$l)))continue;
        $o[(string)$n]=($o[(string)$n]??0)+(int)$q;}
    arsort($o);
    return array_slice($o,0,$limit,true);
}
