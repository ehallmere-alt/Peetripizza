<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.48 — Robinsoni OS (owner 26.12, picked 152, 154, 166, 172, 173, 175; 167 lives in tahvel-qr-v204800.php).
 *  152 «Ostetakse koos»: which drink and sauce go with which pizza, counted from our own orders of the last 30 days.
 *  154 «Kas viimane tund tasub»: average turnover of the first and the last opening hour, by weekday, last 28 full days.
 *  166 low tablet battery in the bell (the tablet says its level with the heartbeat, iPads can not).
 *  173 «Prindi» under every page with numbers.
 *  175 «Menüü kontroll»: the public menu read for holes and repeats, on Menüü ja hinnad.
 * Read only: nothing is stored here, the sites are not asked anything extra, no customer data is touched.
 */
const PP204800_DAYS=30;
const PP204800_MIN=3;      // fewer orders than this together is a coincidence, not a habit
const PP204800_LOW=20;     // battery %, not charging → the bell
const PP204800_PRINT=['punktid','aruanne','tooted','tainas','koht','tervis','hinnad','kalender','toode','kohad','kampaaniad','karbid','kaart'];
/** v21.0.11 working lists: no button of their own, but Ctrl+P gives a clean sheet with a title instead of the pale app bar. */
const PP204800_QUIET=['allergeenid','grammid','kkk','kontroll','teekond'];

function pp204800_e(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------- 152 Ostetakse koos ---------- */
/** 'p' pizza, 'd' drink, 's' sauce, '' anything else. Alcohol is never a suggestion. */
function pp204800_kind(string $name): string {
    $l=mb_strtolower(trim($name),'UTF-8');
    if($l===''||preg_match('/õlu|beer|siider|cider|vein\b|wine|alko/u',$l))return '';
    if(pp201100_is_pizza($l))return 'p';
    if(preg_match('/dip|kaste|ketšup|ketchup/u',$l))return 's';
    return preg_match(PP19360_DRINK,$l)?'d':'';
}
/** @return array{n:int,d:int,s:int,both:int,pz:array<string,int>,pd:array<string,int>,ps:array<string,int>,tri:array<string,int>} keys of pd/ps/tri are joined with "\n" */
function pp204800_together(array $ids,DateTimeImmutable $now): array {
    $T=['n'=>0,'d'=>0,'s'=>0,'both'=>0,'pz'=>[],'pd'=>[],'ps'=>[],'tri'=>[]];$cut=($now->getTimestamp()-PP204800_DAYS*86400)*1000;
    foreach($ids as $id){
        $j=pp1881_read(pp1881_dir().'/analytics-'.(int)$id.'.json',8000000);$gone=pp1881_cancelled_ids((int)$id);
        foreach((array)($j['orders']??[]) as $oid=>$r){
            if(!is_array($r)||isset($gone[$oid])||(int)($r['c']??$r['a']??0)<$cut||!is_array($r['z']??null))continue;
            $K=['p'=>[],'d'=>[],'s'=>[]];
            foreach($r['z'] as $nm=>$q){$nm=pp201000_name((string)$nm);$k=pp204800_kind($nm);if($k!==''&&(int)$q>0)$K[$k][$nm]=true;}
            if(!$K['p'])continue;
            $T['n']++;if($K['d'])$T['d']++;if($K['s'])$T['s']++;if($K['d']&&$K['s'])$T['both']++;
            foreach($K['p'] as $p=>$_){$T['pz'][$p]=($T['pz'][$p]??0)+1;
                foreach($K['d'] as $d=>$_1){$T['pd'][$p."\n".$d]=($T['pd'][$p."\n".$d]??0)+1;
                    foreach($K['s'] as $s=>$_2)$T['tri'][$p."\n".$d."\n".$s]=($T['tri'][$p."\n".$d."\n".$s]??0)+1;}
                foreach($K['s'] as $s=>$_1)$T['ps'][$p."\n".$s]=($T['ps'][$p."\n".$s]??0)+1;}
        }
    }
    foreach(['pd','ps','tri'] as $k){$T[$k]=array_filter($T[$k],static fn($v)=>$v>=PP204800_MIN);uksort($T[$k],static fn($a,$b)=>[$T[$k][$b],$a]<=>[$T[$k][$a],$b]);}
    return $T;
}
function pp204800_orders(int $n): string {return $n.' '.($n===1?'tellimus':'tellimust');}
/** The set worth offering: the strongest trio, otherwise the strongest pair. [names, orders] or null. */
function pp204800_best(array $T): ?array {
    foreach(['tri','pd','ps'] as $k)if($T[$k]){$a=(string)array_key_first($T[$k]);return [explode("\n",$a),$T[$k][$a]];}
    return null;
}
function pp204800_together_html(array $T,bool $boss): string {
    $e='pp204800_e';$o='<section class="panel wide ko48" id="koos48"><header><h2>'.pp1895_ico('bag').'Ostetakse koos</h2></header>';
    $B=pp204800_best($T);
    if(!$B)return $o.'<p class="empty">Veel pole piisavalt tellimusi, kus pitsa kõrval on jook või kaste.</p></section>';
    $o.='<div class="kb48"><small>Tugevaim komplekt</small><b>'.implode(' <i>+</i> ',array_map($e,$B[0])).'</b><span>'.pp204800_orders($B[1]).' '.PP204800_DAYS.' päevaga</span>'
        .($boss?'<a class="btn30" href="?v=kampaaniad">Ava Kampaaniad</a>':'').'</div>';
    $pc=static fn(int $x):int=>$T['n']?(int)round($x*100/$T['n']):0;
    $o.='<p class="kp48">Pitsatellimustes on jook <b>'.$pc($T['d']).'%</b>, kaste <b>'.$pc($T['s']).'%</b>, mõlemad <b>'.$pc($T['both']).'%</b>.</p><div class="kl48">';
    foreach(['pd'=>'Pitsa ja jook','ps'=>'Pitsa ja kaste'] as $k=>$h){
        $o.='<div><h3>'.$h.'</h3>';if(!$T[$k]){$o.='<p class="none48">Veel vähe andmeid.</p></div>';continue;}
        $o.='<ol>';foreach(array_slice($T[$k],0,5,true) as $p=>$q){[$a,$b]=explode("\n",(string)$p);
            $o.='<li><span><b>'.$e($a).'</b> + '.$e($b).'</span><em>'.$q.'<small>'.(int)round($q*100/max(1,$T['pz'][$a]??1)).'%</small></em></li>';}
        $o.='</ol></div>';}
    return $o.'</div><p class="hint">Number on tellimuste arv. Protsent näitab, kui suures osas selle pitsa tellimustest oli see kõrval.</p></section>';
}

/* ---------- 154 Kas viimane tund tasub ---------- */
/**
 * One pizzeria: [dow 1..7 => ['f'=>hour,'l'=>hour,'n'=>days,'fm'=>cents,'lm'=>cents,'fn'=>orders,'ln'=>orders]] — averages per day.
 * Only full days with at least one order count: a day the tablet did not see is «no data», not zero.
 */
function pp204800_edges(array $days,array $siteHours,array $own,bool $useOwn,DateTimeImmutable $now): array {
    $S=[];$today=$now->setTime(12,0);
    for($i=1;$i<=28;$i++){
        $D=$today->modify('-'.$i.' days');$x=$days[$D->format('Y-m-d')]??null;
        if(!is_array($x)||(int)($x['n']??0)<1||!is_array($x['hm']??null)||pp212700_name($D->format('Y-m-d'))!=='')continue; // v21.0.53: a holiday is not a usual day
        $w=(int)$D->format('N');$h=pp19390_day($siteHours,$own,$useOwn,0,$w);if(!$h||$h['t']-$h['f']<120)continue;
        $f=intdiv((int)$h['f'],60);$l=intdiv((int)$h['t']-1,60);
        $lx=$x;$lh=$l;if($l>=24){$lh=$l-24;$lx=$days[$D->modify('+1 day')->format('Y-m-d')]??null;if(!is_array($lx)||!is_array($lx['hm']??null))$lx=['h'=>[],'hm'=>[]];} // after midnight = the next calendar day
        $S[$w]??=['f'=>$f,'l'=>$lh,'n'=>0,'fm'=>0,'lm'=>0,'fn'=>0,'ln'=>0];
        $S[$w]['n']++;$S[$w]['fm']+=(int)($x['hm'][$f]??0);$S[$w]['fn']+=(int)($x['h'][$f]??0);
        $S[$w]['lm']+=(int)($lx['hm'][$lh]??0);$S[$w]['ln']+=(int)($lx['h'][$lh]??0);
    }
    foreach($S as &$r)foreach(['fm','lm','fn','ln'] as $k)$r[$k]/=$r['n'];
    unset($r);ksort($S);return $S;
}
/** [id => edges] for the pizzerias that have data. */
function pp204800_hours(array $ids,array $pts,DateTimeImmutable $now): array {
    $rows=(array)(pp1847_site_rows()['rows']??[]);$o=[];
    foreach($ids as $id){$id=(int)$id;$sh=(array)($rows[(string)$id]['hours']??[])?:pp19320_hours($id);if(!$sh)continue;
        $r=pp204800_edges((array)($pts[$id]['days']??[]),$sh,(array)pp1898_point($id),!empty(pp1843_switches($id)['pause']),$now);if($r)$o[$id]=$r;}
    return $o;
}
/** The weakest opening hour of all: [id, dow, 'f'|'l', cents] or null. */
function pp204800_weak(array $H): ?array {
    $b=null;foreach($H as $id=>$S)foreach($S as $w=>$r)if($r['n']>=2)foreach(['f','l'] as $k)if($b===null||$r[$k.'m']<$b[3])$b=[$id,$w,$k,$r[$k.'m']];
    return $b;
}
function pp204800_hours_html(array $H,callable $nameOf): string {
    $e='pp204800_e';$o='<section class="panel wide tu48" id="tund48"><header><h2>'.pp1895_ico('clock').'Kas viimane tund tasub</h2></header>';
    if(!$H)return $o.'<p class="empty">Selleks on vaja vähemalt üht täis päeva müüki ja kodulehe lahtiolekuaega.</p></section>';
    $eu=static fn(float $c):string=>number_format($c/100,0,',',"\u{00a0}");$hh=static fn(int $h):string=>$h.'–'.($h+1);
    if($b=pp204800_weak($H)){$r=$H[$b[0]][$b[1]];
        $o.='<p class="tw48">Kõige vaiksem: <b>'.$e($nameOf($b[0])).', '.PP1861_WD[$b[1]].' '.($b[2]==='f'?'esimene':'viimane').' tund '.$hh($r[$b[2]]).'</b>, keskmiselt '.$eu($b[3]).' € ja '.number_format($r[$b[2].'n'],1,',','').' tellimust.</p>';}
    foreach($H as $id=>$S){
        $o.='<div class="tb48"><h3>'.$e($nameOf($id)).'</h3><table><thead><tr><th scope="col"><span class="sr48">Tund</span></th>';
        for($w=1;$w<=7;$w++)$o.='<th scope="col">'.PP1861_WD[$w].'</th>';
        $o.='</tr></thead><tbody>';
        foreach(['f'=>'Esimene','l'=>'Viimane'] as $k=>$n){$o.='<tr><th scope="row">'.$n.'</th>';
            for($w=1;$w<=7;$w++){$r=$S[$w]??null;$o.='<td>'.($r?'<b'.($r[$k.'n']<1?' class="lo48"':'').'>'.$eu($r[$k.'m']).'</b><small>'.$r[$k].'<span class="w48">–'.($r[$k]+1).'</span></small>':'<i>–</i>').'</td>';}
            $o.='</tr>';}
        $o.='</tbody></table></div>';}
    return $o.'<p class="hint">Keskmine käive eurodes viimase 28 päeva täis päevadest, pühadeta. Väike number on tunni algus. Oranž: selles tunnis tuleb alla ühe tellimuse. Tellimus läheb tundi, millal klient selle tegi.</p></section>';
}

/* ---------- 166 Tahvli aku ---------- */
/** Tablets that need a charger: [[id, text]]. Low and not charging now, or gone silent (up to 12 h) with an almost empty battery. */
function pp204800_batteries(array $ids,int $now): array {
    $o=[];$N=[];foreach(pp_locations() as $l)$N[(int)$l['id']]=(string)$l['name'];
    foreach($ids as $id){
        $nm=($N[(int)$id]??'Pitseeria '.(int)$id).': ';$hb=pp1847_json(pp1847_dir().'/heartbeat-'.(int)$id.'.json')??[];
        foreach($hb as $d){
            if(!is_array($d)||!isset($d['bat'])||!empty($d['chg']))continue;
            $b=(int)$d['bat'];$ago=$now-(int)($d['seen']??0);
            if($ago<=900&&$b<=PP204800_LOW)$o[]=[(int)$id,$nm.'aku '.$b.'%, pane laadima'];
            elseif($ago>900&&$ago<=43200&&$b<=10)$o[]=[(int)$id,$nm.'jäi vait, aku oli '.$b.'%'];
        }
    }
    return $o;
}
function pp204800_bat_text(array $dev): string {return isset($dev['bat'])?' · aku '.(int)$dev['bat'].'%'.(!empty($dev['chg'])?', laeb':''):'';}

/* ---------- 173 Prindi ---------- */
function pp204800_print(string $view,string $title,string $sub): string {
    if(!empty($GLOBALS['pp215500_noprint']))return ''; // v21.0.55: nothing on the page to print
    $e='pp204800_e';$quiet=in_array($view,PP204800_QUIET,true);
    if(!$quiet&&(!in_array($view,PP204800_PRINT,true)||$view==='kampaaniad'&&!in_array($_GET['osa']??'',['tulemused','omahind'],true)))return '';
    if($quiet)return '<header class="ph48 qt48" aria-hidden="true"><b>'.$e($title).'</b><span>'.$e($sub).'</span></header>';
    return ($view==='tainas'&&!empty($GLOBALS['ids'])?'':'<p class="pr48"><button type="button" data-pr48>Prindi A4</button></p>').'<header class="ph48" aria-hidden="true"><b>'.$e($title).'</b><span>'.$e($sub).'</span></header>';
}

/* ---------- 175 Menüü kontroll ---------- */
/** Everything odd in one menu (pp19880_parse_menu): [[kind, product, what]]. */
function pp204800_menu_check(array $d): array {
    $o=[];$seen=[];$tops=[];$key=static fn(string $s):string=>(string)preg_replace('/[^\p{L}\p{N}]+/u','',mb_strtolower($s,'UTF-8'));
    $name=static function(string $n)use(&$o):void{
        if(preg_match('/\p{Cyrillic}/u',$n)&&preg_match('/\p{Latin}/u',$n))$o[]=['nimi',$n,'nimes on segamini ladina ja kirillitsa tähed'];
        elseif(preg_match('/^\p{Ll}/u',$n))$o[]=['nimi',$n,'nimi algab väikese tähega'];
        if(preg_match('/\s[,.;:!]|[,;:]$|\(\s|\s\)|,,|\.\.|&amp;|&#/u',$n))$o[]=['nimi',$n,'kirjavahemärk vales kohas'];
    };
    foreach((array)($d['pizzas']??[]) as $x){
        $n=(string)$x['n'];$name($n);$k=$key($n);
        if(isset($seen[$k]))$o[]=['kordus',$n,'sama nimi on menüüs kaks korda'];$seen[$k]=true;
        if($x['c']===null||$x['c']<=0)$o[]=['hind',$n,'hind puudub'];
        if($x['hh'])continue;
        if(!$x['t']&&(int)$x['free']<1)$o[]=['koostis',$n,'koostis on tühi'];
        if(($x['img']??null)===false)$o[]=['foto',$n,'foto puudub'];
        $t=array_map($key,$x['t']);if(count($t)!==count(array_unique($t)))$o[]=['koostis',$n,'üks koostisosa on kirjas kaks korda'];
        sort($t);$tk=implode('|',$t).'#'.(int)$x['free'];
        if(count($t)>1&&!preg_match('/^(pool|oma|fantaasia)\b/iu',$n)){if(isset($tops[$tk]))$o[]=['kordus',$n,'täpselt sama koostis nagu '.$tops[$tk]];else $tops[$tk]=$n;}
    }
    $seen=[];
    foreach((array)($d['groups']??[]) as $G)foreach((array)$G['items'] as $x){
        $n=(string)$x['n'];$k=$key($n).'#'.$key((string)($x['t']??'')); // v21.0.91: Coca-Cola 0,33 l and 0,5 l are two products, one name three times is one line
        $first=!isset($seen[$k]);$seen[$k]=[$n,($seen[$k][1]??0)+1];if($first)$name($n);
        if($x['c']===null||$x['c']<=0)$o[]=['hind',$n,'hind puudub'];
        if(($x['img']??null)===false)$o[]=['foto',$n,'foto puudub'];
    }
    foreach($seen as [$n,$q])if($q>1)$o[]=['kordus',$n,'sama nimi on menüüs '.($q===2?'kaks':$q).' korda'];
    return $o;
}
function pp204800_menu_html(array $d): string {
    $e='pp204800_e';$C=pp204800_menu_check($d);$n=count($C);$np=count((array)$d['pizzas']);foreach((array)$d['groups'] as $G)$np+=count($G['items']);
    if(!$n)return '<p class="mk48 ok">Menüü kontroll: '.$np.' toodet, kõik korras.</p>';
    $L=['foto'=>'Foto','koostis'=>'Koostis','hind'=>'Hind','kordus'=>'Kordus','nimi'=>'Nimi'];
    $o='<details class="mk48" id="kontroll48"'.($n<=6?' open':'').'><summary><b>Menüü kontroll</b><span>'.$n.' '.($n===1?'asi':'asja').' üle vaadata</span></summary><ul>';
    foreach(array_keys($L) as $k)foreach($C as $x)if($x[0]===$k)$o.='<li><small>'.$L[$k].'</small><span><b>'.$e($x[1]).'</b> '.$e($x[2]).'</span></li>';
    return $o.'</ul><p class="hint">Parandada saab kodulehe halduses. OS ainult loeb.</p></details>';
}
