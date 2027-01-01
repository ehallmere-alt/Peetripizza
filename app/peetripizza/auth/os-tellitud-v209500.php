<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.95 — Robinsoni OS, Tainas in one list (owner 27.12 «Тут вообще не понятно что за ванны»).
 * Before: three blocks that contradicted each other. «Kui palju tellida» counted from the pizzas of the kitchen app only, so it
 * told Kolde Selver to order 2 tubs while it really orders 15–26 (the app does not see all that is sold). «1,5 pitsat vannist»
 * compared the same two things, «Ei tellinud» named pizzerias whose order we simply had not seen.
 * Now: only real orders (pp201200_history: what the Peetri site answered, or our own order the site accepted). The usual amount is
 * the mean of real orders on the same weekday and only when there are two of them. Not seen = «pole näha», never «ei tellinud».
 * Never advise an amount from the pizzas we see. Read only: nothing is sent, ordered or stored here.
 */
const PP209500_DAYS=35;
const PP209500_ON=[1=>'esmaspäeval',2=>'teisipäeval',3=>'kolmapäeval',4=>'neljapäeval',5=>'reedel',6=>'laupäeval',7=>'pühapäeval'];

function pp209500_e(string $s): string {return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
/** Real orders of the last weeks, the newest first: [day => ['v'=>tubs of chilled,'f'=>crates of frozen,'x'=>[other name=>qty],'t'=>'HH:MM']]. */
function pp209500_orders(int $id,DateTimeImmutable $now): array {
    $from=$now->modify('-'.PP209500_DAYS.' days')->format('Y-m-d');$o=[];
    foreach(pp201200_history($id,pp19180_own($id),[],$now) as $r){
        $d=(string)$r['day'];if($d<$from)continue;$n=['v'=>0,'f'=>0,'x'=>[],'t'=>(string)$r['time']];
        foreach($r['items'] as $i){$q=(int)$i['packages'];$k=(string)$i['key'];
            if($k==='chilled')$n['v']+=$q;elseif($k==='frozen')$n['f']+=$q;else{$x=mb_strtolower((string)$i['name'],'UTF-8');$n['x'][$x]=($n['x'][$x]??0)+$q;}}
        $o[$d]=$n;}
    return $o;
}
function pp209500_crates(int $n): string {return $n.($n===1?' kast':' kasti').' külmutatud';}
/** «26 vanni», «1 kast külmutatud» … the first one is the main number. */
function pp209500_parts(array $x): array {
    $p=[];if($x['v']>0)$p[]=pp19180_vanni($x['v']);if($x['f']>0)$p[]=pp209500_crates($x['f']);
    foreach($x['x'] as $k=>$q)$p[]=$q.' '.$k;return $p;
}
/** The usual order on this weekday from real orders, today left out; '' while there are fewer than two. */
function pp209500_usual(array $orders,int $wd,string $today): string {
    foreach(['v'=>'pp19180_vanni','f'=>'pp209500_crates'] as $k=>$say){$n=[];
        foreach($orders as $d=>$x)if($d<$today&&$x[$k]>0&&pp212700_name((string)$d)===''&&(int)(new DateTimeImmutable($d.' 12:00'))->format('N')===$wd)$n[]=$x[$k];
        if(count($n)>1)return $say(max(1,(int)round(array_sum($n)/count($n))));}
    return '';
}
/** Total of a group: «35 vanni · 10 kasti külmutatud». */
function pp209500_total(array $orders): string {
    return implode(' · ',pp209500_parts(['v'=>array_sum(array_column($orders,'v')),'f'=>array_sum(array_column($orders,'f')),'x'=>[]]));
}
/** One pizzeria in a group: name, tubs, crates, balls, when it was ordered. */
function pp209500_row(array $c,int $id,array $x,string $when,string $usual=''): string {
    $e='pp209500_e';$b=$x['v']*PP19963_BALLS+$x['f']*PP19963_FROZEN;$z='<span class="z95">–</span>';$m=[];foreach($x['x'] as $k=>$q)$m[]=$q.' '.$k;
    return '<li><a href="?v=koht&amp;id='.$id.'"><span class="n95">'.($c['brandChip'])($id).'<b>'.$e(($c['nameOf'])($id)).'</b></span>'
        .'<span class="vn95">'.($x['v']>0?'<b>'.pp19180_vanni($x['v']).'</b>':$z).'</span>'
        .'<span class="fz95">'.($x['f']>0?'<b>'.$x['f'].($x['f']===1?' kast':' kasti').'</b><i class="l95"> külmutatud</i>':$z).'</span>'
        .'<span class="pl215">'.($b>0?$b.' palli':'').'</span><span class="or95"><i class="l95">Tellitud </i>'.$e($when).'</span>'
        .($m||$usual!==''?'<span class="mm95">'.($m?'<span>Lisaks '.$e(implode(', ',$m)).'</span>':'').($usual!==''?'<span>'.$usual.'</span>':'').'</span>':'').'</a></li>';
}
/**
 * v21.0.21 owner 28.12 «Как-то не понятно что куда»: the order of today and one of 12 days ago stood in the same list.
 * Now by the day the dough comes: Täna tuleb, Homme tuleb (with the total), then the pizzerias whose new order is not seen.
 * $c: ids, nameOf, brandChip, now, csrf
 */
function pp209500_html(array $c): string {
    $e='pp209500_e';$now=$c['now'];$today=$now->format('Y-m-d');$yest=$now->modify('-1 day')->format('Y-m-d');$ids=array_map('intval',$c['ids']);if(!$ids)return '';
    $day=static function(string $d)use($e):string{$x=new DateTimeImmutable($d.' 12:00');return $e(PP1861_WD[(int)$x->format('N')].' '.$x->format('j.n'));};
    $next=pp19963_orders($now,1)[0]['day'];$wd=(int)(new DateTimeImmutable($next.' 12:00'))->format('N');
    $R=[];$quiet=[];$hidden=[];
    foreach($ids as $id){$o=pp209500_orders($id,$now);if($o)$R[$id]=$o;elseif(pp19180_visible($id))$quiet[]=$id;else $hidden[]=$id;}
    $size=static fn(array $x):array=>[$x['v']*PP19963_BALLS+$x['f']*PP19963_FROZEN,$x['v']];
    $G=[];foreach(['Täna tuleb'=>[$yest,$today],'Homme tuleb'=>[$today,$now->modify('+1 day')->format('Y-m-d')]] as $t=>[$d,$to]){
        $g=[];foreach($R as $id=>$o)if(isset($o[$d]))$g[$id]=$o[$d];
        uasort($g,static fn($a,$b)=>$size($b)<=>$size($a));if($g)$G[$t]=[$d,$to,$g];}
    $old=array_filter($R,static fn($o)=>!isset($o[$today])&&!isset($o[$yest]));
    uasort($old,static fn($a,$b)=>[array_key_first($b),$size(reset($b))]<=>[array_key_first($a),$size(reset($a))]);
    $remind=pp201800_dough_html($ids,$now,(string)$c['csrf']);
    $h='<section class="panel wide k95 tn95" id="tainas81"><header><h2>'.pp1895_ico('dough').'Taigna tellimused</h2>'
        .(pp201800_dough_open($now)?'<span class="wt95">'.(($h128=pp212800_dough($today))!==''?'Täna on '.$e($h128).': küsi, kas tainast saab tellida':'Täna saab tellida kuni 15:05').'</span>':'').($R?'<span class="hb61"><button type="button" data-pr48>Prindi A4</button></span>':'').'</header>' // v21.0.79: no orders, nothing to print; v21.0.61: both buttons in the heading
        .'<p class="key95"><span class="nw11"><b>1 vann</b> = '.PP19963_BALLS.' taignapalli</span> <span class="nw11"><b>1 kast külmutatud</b> = '.PP19963_FROZEN.'</span></p>';
    if($R){
        $head=static fn(string $last):string=>'<div class="hd95" aria-hidden="true"><span>Pitseeria</span><span>Jahutatud</span><span>Külmutatud</span><span>Kokku</span><span>'.$last.'</span></div>';
        foreach($G as $t=>[$d,$to,$g]){$n=count($g);
            $h.='<div class="g95"><div class="gh95"><h3>'.$t.' <small>'.$day($to).'</small></h3><p>'.($n>1?'<b>'.$e(pp209500_total($g)).'</b> ':'').'<span class="nw11">'.$n.($n===1?' pitseeria':' pitseeriat').'</span></p></div>'.$head('Tellitud').'<ul class="ls95">';
            foreach($g as $id=>$x)$h.=pp209500_row($c,$id,$x,($d===$today?'täna':'eile').($x['t']!==''?' '.$x['t']:''));
            $h.='</ul></div>';}
        if($old){
            $h.='<div class="g95 old95"><div class="gh95"><h3>Uut tellimust pole näha <small>'.count($old).'</small></h3><p>Siin on viimane, mida nägime. See võib olla vana.</p></div>'.$head('Viimati tellitud').'<ul class="ls95">';
            foreach($old as $id=>$o){$d=(string)array_key_first($o);$u=pp209500_usual($o,$wd,$today);$h.=pp209500_row($c,$id,$o[$d],$day($d),$u!==''?'Tavaliselt '.PP209500_ON[$wd].' '.$e($u):'');}
            $h.='</ul></div>';}
    }else $h.='<p class="empty">Ühtegi taignatellimust pole veel näha.</p>'.(pp20600_never('dough',$ids)?pp20600_stub('tainas'):'');
    $h.=$remind;
    if(count($ids)===1&&!$R&&($quiet||$hidden)){if($hidden)$h.='<p class="hint95">Köögi tahvel pole kodulehele sisse logitud.</p>';} // v21.0.77: one pizzeria: already said above
    elseif($quiet||$hidden){$names=static fn(array $l):string=>$e(implode(', ',array_map($c['nameOf'],$l)));
        $h.='<details class="fo78 nv95"><summary><span>Ühtegi tellimust pole näha: '.(count($quiet)+count($hidden)).'</span></summary><p>See ei tähenda, et nad ei tellinud.</p>'
            .($quiet?'<p><b>Kodulehelt pole tellimust tulnud:</b> '.$names($quiet).'</p>':'')
            .($hidden?'<p><b>Köögi tahvel pole kodulehele sisse logitud:</b> '.$names($hidden).'</p>':'').'</details>';}
    $was='';foreach($R as $id=>$o){$l=[];foreach(array_slice($o,1,4,true) as $k=>$y)$l[]='<span class="nw11">'.$day((string)$k).' <b>'.$e(implode(' + ',array_slice(pp209500_parts($y),0,2))).'</b></span>';
        if($l)$was.='<li><b>'.$e(($c['nameOf'])($id)).'</b><span>'.implode(' ',$l).'</span></li>';}
    if($was!=='')$h.='<details class="fo78 nv95"><summary><span>Varasemad tellimused</span></summary><ul class="was95">'.$was.'</ul></details>';
    return $h.pp209500_soon($ids,$now).'</section>';
}
/** What makes the next orders different: a holiday, a campaign. Words only, no amounts. */
function pp209500_soon(array $ids,DateTimeImmutable $now): string {
    $O=pp19963_orders($now);if(!$O)return '';$o=pp202600_holiday_html($O,$now);
    $a=$O[0]['cover'][0];$l=end($O);$b=end($l['cover']);$k=[];
    foreach(pp19950_visible($ids) as $x)if($x['from']<=$b&&$x['to']>=$a)$k[]=$x['t'];
    return $o.($k?'<p class="say96">Neil päevadel käib kampaania: '.pp209500_e(implode(', ',array_slice(array_values(array_unique($k)),0,4))).'. Tainast võib minna rohkem.</p>':'');
}
