<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.95 — Robinsoni OS, Tainas in one list (owner 27.12 «Тут вообще не понятно что за ванны»).
 * Before: three blocks that contradicted each other. «Kui palju tellida» counted from the pizzas of the kitchen app only, so it
 * told Kolde Selver to order 2 tubs while it really orders 15–26 (the app does not see all that is sold). «1,5 pitsat vannist»
 * compared the same two things, «Ei tellinud» named pizzerias whose order we simply had not seen.
 * Now: only real orders (pp201200_history: what the Peetri site answered, or our own order the site accepted). The usual amount is
 * the mean of real orders on the same weekday and only when there are two of them. Not seen = «pole näha», never «ei tellinud».
 * v21.0.21: rows stand under «Tuleb homme», «Tuleb täna» and «Varem», with the tubs of all together; the day is said once there.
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
        foreach($orders as $d=>$x)if($d<$today&&$x[$k]>0&&(int)(new DateTimeImmutable($d.' 12:00'))->format('N')===$wd)$n[]=$x[$k];
        if(count($n)>1)return $say(max(1,(int)round(array_sum($n)/count($n))));}
    return '';
}
/** When the dough comes: the day after the order (owner 27.12). '' when it has already come. */
function pp209500_comes(string $day,DateTimeImmutable $now): string {
    return $day===$now->format('Y-m-d')?'tuleb homme':($day===$now->modify('-1 day')->format('Y-m-d')?'tuleb täna':'');
}
function pp209500_cap(string $s): string {return mb_strtoupper(mb_substr($s,0,1)).mb_substr($s,1);}
/** $c: ids, nameOf, brandChip, now, csrf */
function pp209500_html(array $c): string {
    $e='pp209500_e';$now=$c['now'];$today=$now->format('Y-m-d');$ids=array_map('intval',$c['ids']);if(!$ids)return '';
    $day=static function(string $d)use($e):string{$x=new DateTimeImmutable($d.' 12:00');return $e(PP1861_WD[(int)$x->format('N')].' '.$x->format('j.n'));};
    $next=pp19963_orders($now,1)[0]['day'];$wd=(int)(new DateTimeImmutable($next.' 12:00'))->format('N');
    $R=[];$quiet=[];$hidden=[];$use=[];
    foreach($ids as $id){$o=pp209500_orders($id,$now);if($o){$R[$id]=$o;$use[$id]=pp209500_usual($o,$wd,$today);}elseif(pp19180_visible($id))$quiet[]=$id;else $hidden[]=$id;}
    uksort($R,static fn($a,$b)=>[array_key_first($R[$b]),reset($R[$b])['v'],reset($R[$b])['f']]<=>[array_key_first($R[$a]),reset($R[$a])['v'],reset($R[$a])['f']]);
    $any=(bool)array_filter($use);$done=count(array_filter($R,static fn($o)=>isset($o[$today])));$open=pp201800_dough_open($now);
    $h='<section class="panel wide k95 tn95" id="tainas81"><header><h2>'.pp1895_ico('dough').'Taigna tellimused</h2>'
        .($open?'<span class="wt95">Täna kuni 15:05'.($done?' · tellinud '.$done:'').'</span>':'').'</header>'
        .'<p class="key95"><b>1 vann</b> = '.PP19963_BALLS.' taignapalli</p>';
    if($R){
        $h.='<div class="hd95'.($any?'':' no95').'" aria-hidden="true"><span>Pitseeria</span><span>Viimane tellimus</span><span>Enne seda</span>'.($any?'<span>Tavaliselt '.PP209500_ON[$wd].'</span>':'').'</div>';$G=[];
        foreach($R as $id=>$o){$d=(string)array_key_first($o);$x=$o[$d];$p=pp209500_parts($x);$cm=pp209500_comes($d,$now);$G[$cm]??=['h'=>'','n'=>0,'v'=>0,'d'=>$d];$G[$cm]['n']++;$G[$cm]['v']+=$x['v'];$b=$x['v']*PP19963_BALLS+$x['f']*PP19963_FROZEN;
            $was=[];foreach(array_slice($o,1,3,true) as $k=>$y)$was[]='<span class="nw11">'.$day((string)$k).' <b>'.$e(pp209500_parts($y)[0]).'</b></span>';
            $sm=array_merge([trim(($cm===''?$day($d):'').' '.$e($x['t']))],$b>0?[$b.' palli']:[],array_map($e,array_slice($p,1)));
            $G[$cm]['h'].='<li><a href="?v=koht&amp;id='.$id.'"><span class="n95">'.($c['brandChip'])($id).'<b>'.$e(($c['nameOf'])($id)).'</b></span>'
                .'<span class="q95"><b>'.$e($p[0]).'</b><small>'.implode(' · ',array_map(static fn($q)=>'<span class="nw11">'.$q.'</span>',array_filter($sm))).'</small></span>'
                .'<span class="w95">'.($was?'<i class="l95">Enne </i>'.implode(' ',$was):'').'</span>'
                .($any?'<span class="u95">'.($use[$id]!==''?'<i class="l95">Tavaliselt '.PP209500_ON[$wd].' </i><b>'.$e($use[$id]).'</b>':'').'</span>':'').'</a></li>';}
        foreach($G as $k=>$g)$h.='<h3 class="g213">'.($k===''?'Varem tellitud':$e(pp209500_cap($k))).' <span>'.$g['n'].'</span>'.($k===''?'':'<small>tellitud '.$day($g['d']).($g['n']>1&&$g['v']>0?' · kokku <b>'.pp19180_vanni($g['v']).'</b>':'').'</small>').'</h3><ul class="ls95'.($any?'':' no95').'">'.$g['h'].'</ul>';
    }else $h.='<p class="empty">Ühtegi taignatellimust pole veel näha.</p>'.(pp20600_never('dough',$ids)?pp20600_stub('tainas'):'');
    $h.=pp201800_dough_html($ids,$now,(string)$c['csrf']);
    if($quiet||$hidden){$names=static fn(array $l):string=>$e(implode(', ',array_map($c['nameOf'],$l)));
        $h.='<details class="fo78 nv95"><summary><span>Tellimust pole näha: '.(count($quiet)+count($hidden)).'</span></summary><p>See ei tähenda, et nad ei tellinud.</p>'
            .($quiet?'<p><b>Kodulehelt pole tellimust tulnud:</b> '.$names($quiet).'</p>':'')
            .($hidden?'<p><b>Köögi tahvel pole kodulehele sisse logitud:</b> '.$names($hidden).'</p>':'').'</details>';}
    return $h.pp209500_soon($ids,$now).'</section>';
}
/** What makes the next orders different: a holiday, a campaign. Words only, no amounts. */
function pp209500_soon(array $ids,DateTimeImmutable $now): string {
    $O=pp19963_orders($now);if(!$O)return '';$o=pp202600_holiday_html($O,$now);
    $a=$O[0]['cover'][0];$l=end($O);$b=end($l['cover']);$k=[];
    foreach(pp19950_visible($ids) as $x)if($x['from']<=$b&&$x['to']>=$a)$k[]=$x['t'];
    return $o.($k?'<p class="say96">Neil päevadel käib kampaania: '.pp209500_e(implode(', ',array_slice(array_values(array_unique($k)),0,4))).'. Tainast võib minna rohkem.</p>':'');
}
