<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.44 (139, 141, 143) — Robinsoni OS → Täna.
 *  139 Every login chooses its own blocks of Täna and their order (owner; every Juhataja has a set of their own).
 *  141 Päeva pilt: money, orders and the best pizza of a day as one picture. Drawn in the browser, OS sends nothing.
 *  143 Kalender: campaigns, posts, holidays, dough days, new pizzas and ends of contracts of a month together. Reads only what OS has already.
 * private_data/os-tana-v204200.json {login:[blocks in order]}. No customer data.
 */
const PP204200_FILE='os-tana-v204200.json';
const PP204200_BLOCKS=['raha'=>'Käive ja tellimused','pitseeriad'=>'Pitseeriad','kokku'=>'Päeva kokkuvõte','memo'=>'Meelespea','pilk'=>'Vajab pilku','kalender'=>'Järgmised 7 päeva','tainas'=>'Tainas','hinded'=>'Hinded','kampaania'=>'Kampaaniad'];
const PP204200_USUAL=['raha','pitseeriad','kokku','memo'];
const PP204200_KIND=['kampaania'=>'Kampaania','postitus'=>'Postitus','puha'=>'Püha','uus'=>'Uus pitsa','leping'=>'Leping lõpeb','yleandmine'=>'Üleandmine','avamine'=>'Avamine','partner'=>'Partner','tainas'=>'Tainapäev'];
const PP204200_MON=[1=>'Jaanuar','Veebruar','Märts','Aprill','Mai','Juuni','Juuli','August','September','Oktoober','November','Detsember'];

function pp204200_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp204200_login(?array $mgr): string {return $mgr?'j-'.substr(hash('sha256',(string)($_SESSION['pp1894_mgr']??$mgr['name']??'')),0,16):'omanik';}

/* ---------------- 139 ---------------- */
/** Blocks this login may have. Meelespea belongs to the owner. */
function pp204200_may(bool $boss): array {$b=PP204200_BLOCKS;if(!$boss)unset($b['memo']);return $b;}
/** @return list<string> the chosen blocks in order */
function pp204200_mine(string $login,bool $boss): array {
    $s=pp1881m_read(PP204200_FILE)[$login]??null;$may=pp204200_may($boss);
    $o=is_array($s)?array_values(array_unique(array_filter($s,static fn($k)=>is_string($k)&&isset($may[$k])))):[];
    return $o?:array_values(array_filter(PP204200_USUAL,static fn($k)=>isset($may[$k])));
}
function pp204200_post(array $p,string $login,bool $boss): string {
    if(!empty($p['tavaline'])){$ok=pp19950_update(PP204200_FILE,static function(array $j)use($login):array{unset($j[$login]);return $j;});return 'v=punktid&ok42='.($ok?'tavaline':'viga');}
    $may=pp204200_may($boss);$on=array_values(array_unique(array_filter(is_array($p['on']??null)?$p['on']:[],static fn($k)=>is_string($k)&&isset($may[$k]))));
    if(!$on)return 'v=punktid&ok42=tyhi#muuda42';
    $ok=pp19950_update(PP204200_FILE,static function(array $j)use($login,$on):array{$j[$login]=$on;return $j;}); // the order of the form is the order of the page
    return 'v=punktid&ok42='.($ok?'valmis':'viga');
}
const PP204200_OK=['valmis'=>'Salvestatud. Täna on nüüd sinu järjekorras.','tavaline'=>'Tavaline järjekord on tagasi.','tyhi'=>'Vali vähemalt üks osa.','viga'=>'Ei salvestunud. Proovi uuesti.'];
function pp204200_edit(array $mine,bool $boss,string $csrf,bool $open): string {
    $may=pp204200_may($boss);$o='<details class="panel wide mu42 fd10" id="muuda42"'.($open?' open':'').'><summary><h2>Muuda seda lehte</h2></summary><form method="post"><input type="hidden" name="csrf" value="'.pp204200_e($csrf).'"><input type="hidden" name="action" value="tana42"><p>Vali, mida Täna lehel näha tahad. Nooltega muudad järjekorda.</p><ul>';
    foreach([...$mine,...array_diff(array_keys($may),$mine)] as $k)$o.='<li><label><input type="checkbox" name="on[]" value="'.$k.'"'.(in_array($k,$mine,true)?' checked':'').'>'.$may[$k].'</label><span hidden><button type="button" data-m42="-1" aria-label="Üles: '.$may[$k].'">↑</button><button type="button" data-m42="1" aria-label="Alla: '.$may[$k].'">↓</button></span></li>';
    return $o.'</ul><div class="ac42"><button type="submit" class="primary">Salvesta</button><button type="submit" name="tavaline" value="1">Tavaline järjekord</button></div></form></details>';
}
/** The page itself: $html = [block => html] in any order. */
function pp204200_layout(array $mine,array $html): string {
    $o='';foreach($mine as $k)if(trim($html[$k]??'')!=='')$o.='<div class="b42 b42-'.$k.'" data-b42="'.$k.'">'.$html[$k].'</div>';
    return $o;
}
function pp204200_panel(string $title,string $href,string $body): string {return '<section class="panel wide pn42"><header><h2>'.$title.'</h2><a href="'.pp204200_e($href).'">Ava</a></header>'.$body.'</section>';}
function pp204200_rows(array $R): string {$o='<ul class="rw42l">';foreach($R as [$b,$s,$cls])$o.='<li'.($cls!==''?' class="'.$cls.'"':'').'><b>'.pp204200_e($b).'</b><span>'.pp204200_e($s).'</span></li>';return $o.'</ul>';}
/** The new blocks. $c: ids, pts, nameOf, now, boss */
function pp204200_block(string $k,array $c): string {
    $now=$c['now'];$ids=array_map('intval',$c['ids']);$today=$now->format('Y-m-d');$nm=$c['nameOf'];
    if(!$ids)return '';
    if($k==='pilk'){$R=[];foreach($ids as $id){$r=pp19440_row($id,$c['pts'][$id],$now);if($r['idle']||!$r['warn'])continue;$R[]=[$nm($id),implode(', ',array_slice(pp204200_why($r),0,2)),'w42'];}
        return pp204200_panel('Vajab pilku','?v=tervis',$R?pp204200_rows(array_slice($R,0,8)).(count($R)>8?'<p class="nt42">Ja veel '.(count($R)-8).'.</p>':''):'<p class="ok42">Kõik pitseeriad töötavad.</p>');}
    if($k==='tainas'){$dn=in_array((int)$now->format('N'),[1,3,5],true);$V=array_values(array_filter($ids,'pp19180_visible'));
        if(!$V)return pp204200_panel('Tainas','?v=tainas','<p class="nt42">Tainatellimusi pole veel näha.</p>');
        if(!$dn){$d=new DateTimeImmutable(pp19963_orders($now,1)[0]['day'].' 12:00');return pp204200_panel('Tainas','?v=tainas','<p class="nt42">Järgmine tellimispäev on '.pp201000_day($d).(($h=pp212800_dough($d->format('Y-m-d')))!==''?'. See on '.pp204200_e($h).': küsi, kas siis saab tellida.':', kuni 15:05.').'</p>');}
        $miss=array_values(array_filter($V,static fn($id)=>empty(pp19180_ordered($id,[$today])[$today])));$n=count($V)-count($miss);
        return pp204200_panel('Tainas','?v=tainas','<p class="'.($miss?'nt42':'ok42').'">Täna on näha <b>'.$n.($n===1?' tellimus':' tellimust').'</b>'.(pp212800_dough($today)!==''?'. Täna on '.pp204200_e(pp212800_dough($today)).': küsi, kas saab tellida':($now->format('H:i')<'15:05'?', aega kuni 15:05':', tähtaeg 15:05 on möödas')).'.</p>'.($miss?'<p class="nt42">Pole veel näha: '.pp204200_e(implode(', ',array_map($nm,array_slice($miss,0,8))).(count($miss)>8?' ja veel '.(count($miss)-8):'')).'.</p>':''));}
    if($k==='hinded'){$from=$now->modify('-6 days')->format('Y-m-d');$to=$now->modify('+1 day')->format('Y-m-d');$R=[];$low=[];
        foreach($ids as $id){$r=pp1861_ratings($id);$R=array_merge($R,array_values($r));$n=0;foreach(pp1861_reviews($r,$from,$to,500) as $x)if($x['avg']<3)$n++;if($n)$low[$id]=$n;}
        $s=pp1861_stars($R,$from,$to);arsort($low);if(!$s)return pp204200_panel('Hinded','?v=aruanne#hinded13','<p class="nt42">7 päeva jooksul pole hindeid tulnud.</p>');
        return pp204200_panel('Hinded','?v=aruanne#hinded13','<p class="nr42"><b>★ '.number_format($s['avg'],1,',','').'</b><span>'.(int)$s['n'].' '.((int)$s['n']===1?'hinne':'hinnet').' 7 päevaga</span></p>'.($low?pp204200_rows(array_map(static fn($id,$n)=>[$nm($id),$n.' '.($n===1?'kehv hinne':'kehva hinnet'),'w42'],array_slice(array_keys($low),0,4),array_slice($low,0,4))):''));}
    if($k==='kampaania'){$R=[];$next=[];foreach(array_reverse(pp19950_visible($ids),true) as $x){$st=pp19950_state($x,$today);if($st==='kaib')$R[]=[$x['t'],'käib, '.pp19950_range($x['from'],$x['to']),''];elseif($st==='tulemas')$next[]=[$x['t'],'algab '.pp19950_range($x['from'],$x['from']),''];}
        $L=array_slice([...$R,...array_slice($next,0,3)],0,6);return pp204200_panel('Kampaaniad','?v=kampaaniad',$L?pp204200_rows($L):'<p class="nt42">Praegu ükski kampaania ei käi.</p>');}
    if($k==='kalender'){$L=pp204200_events($today,$now->modify('+6 days')->format('Y-m-d'),$c);$h=pp204200_agenda($L,$today,$now->modify('+6 days')->format('Y-m-d'),$today,true);
        return pp204200_panel('Järgmised 7 päeva','?v=kalender',$h!==''?$h:'<p class="nt42">Selleks nädalaks pole midagi plaanis.</p>');}
    return '';
}
/** Words of a Tervis row: what is wrong, without the details. */
function pp204200_why(array $r): array {$o=[];foreach(['tahvel'=>'Tahvel','printer'=>'Printer','sait'=>'Koduleht','wolt'=>'Wolt'] as $k=>$n)if(($r['parts'][$k][0]??'')==='warn')$o[]=$n.': '.mb_strtolower(mb_substr(explode(' · ',(string)$r['parts'][$k][1])[0],0,60,'UTF-8'),'UTF-8');return $o;}

/* ---------------- 143 ---------------- */
/** Everything between two days: ['a'=>first,'b'=>last,'k'=>kind,'t'=>title,'h'=>address]. $c: ids, nameOf, boss */
function pp204200_events(string $from,string $to,array $c): array {
    $ids=array_map('intval',$c['ids']);$boss=(bool)$c['boss'];$o=[];$in=static fn(string $a,string $b=''):bool=>$a<=$to&&($b!==''?$b:$a)>=$from;
    foreach([(int)substr($from,0,4),(int)substr($to,0,4)] as $y)foreach(pp201000_holidays($y) as $d=>[$n])if($in($d))$o['p'.$d]=['a'=>$d,'b'=>$d,'k'=>'puha','t'=>mb_strtoupper(mb_substr($n,0,1,'UTF-8'),'UTF-8').mb_substr($n,1,null,'UTF-8'),'h'=>''];
    foreach(pp19950_visible($ids,$boss) as $id=>$x)if($in($x['from'],$x['to']))$o['k'.$id]=['a'=>$x['from'],'b'=>$x['to'],'k'=>'kampaania','t'=>$x['t'].(!empty($x['dr'])?' (mustand)':''),'h'=>'?v=kampaaniad&k='.$id];
    if($boss){
        foreach(pp203700_items() as $id=>$x)if($x['date']!==''&&$in($x['date']))$o['r'.$id]=['a'=>$x['date'],'b'=>$x['date'],'k'=>'postitus','t'=>($x['o']['t']!==''?$x['o']['t']:pp203700_title($x['o']['p'])).($x['done']?' ✓':''),'h'=>'?v=kampaaniad&osa=reklaam&leht=plaan#r'.$id];
        foreach((array)(pp1881m_read(PP204100_FILE)['u']??[]) as $id=>$r)if(is_array($r)&&($r['dec']??'')!=='lopetan'&&pp19950_date_ok((string)($r['from']??''))&&$in($r['from']))$o['u'.$id]=['a'=>$r['from'],'b'=>$r['from'],'k'=>'uus','t'=>(string)$r['n'],'h'=>'?v=kampaaniad&osa=uuspitsa&u='.$id];
        if(function_exists('ppyl_all'))foreach(ppyl_all() as $id=>$r)if(!$r['done']&&$r['d']!==''&&$in($r['d']))$o['y'.$id]=['a'=>$r['d'],'b'=>$r['d'],'k'=>'yleandmine','t'=>($c['nameOf'])($r['pid']),'h'=>'?v=yleandmine&y='.$id]; // v20.54 (221)
        // v21.0.93: the day a pizzeria opens and the next meeting with a future partner were typed in and never came to the calendar
        foreach(pp19951_all() as $id=>$r)if(!$r['done']&&$r['open']!==''&&$in($r['open']))$o['a'.$id]=['a'=>$r['open'],'b'=>$r['open'],'k'=>'avamine','t'=>$r['n'],'h'=>'?v=uus&a='.$id];
        $av=pp19951_all();foreach(ppfr_path_all() as $id=>$r)if(!$r['off']&&$r['d']!==''&&$in($r['d'])){$nx='';foreach(ppfr_path_steps($r,$av,(array)($c['pts']??[])) as $k=>$v)if($v===''){$nx=PPFR_STEPS[$k][0];break;}
            if($nx!=='')$o['t'.$id]=['a'=>$r['d'],'b'=>$r['d'],'k'=>'partner','t'=>$r['n'].': '.mb_strtolower($nx,'UTF-8'),'h'=>'?v=teekond&p='.$id];}
    }
    foreach(pp19280_visible('lepingud',pp19280_all('lepingud'),$boss,$ids,$from) as $id=>$r)if(empty($r['demo'])&&pp19950_date_ok((string)$r['end'])&&$in($r['end']))$o['l'.$id]=['a'=>$r['end'],'b'=>$r['end'],'k'=>'leping','t'=>($c['nameOf'])($r['pid']),'h'=>'?v=fr&s=lepingud&id='.$id];
    uasort($o,static fn($x,$y)=>[$x['a'],-strcmp($x['b'],$y['b']),$x['t']]<=>[$y['a'],0,$y['t']]);return array_values($o);
}
function pp204200_dough(string $d): bool {return in_array((int)(new DateTimeImmutable($d.' 12:00'))->format('N'),[1,3,5],true);}
function pp204200_chip(array $x,bool $kind=true): string {
    $t='<i aria-hidden="true">'.pp209400_kind($x['k']).'</i>'.($kind?'<small>'.PP204200_KIND[$x['k']].'</small>':'<span class="sr42">'.PP204200_KIND[$x['k']].': </span>').'<b>'.pp204200_e($x['t']).'</b>';
    return $x['h']!==''?'<a class="ev42 k-'.$x['k'].'" href="'.pp204200_e($x['h']).'">'.$t.'</a>':'<span class="ev42 k-'.$x['k'].'">'.$t.'</span>';
}
/** Day by day; a campaign stands on its first day (or on the first day of the list) with its last day. */
function pp204200_agenda(array $L,string $from,string $to,string $today,bool $dough): string {
    $D=[];foreach($L as $x){$d=max($x['a'],$from);if($x['b']>$x['a'])$x['t'].=($x['a']<$from?' · käib':'').' · kuni '.(int)substr($x['b'],8,2).'.'.(int)substr($x['b'],5,2);$D[$d][]=$x;}
    if($dough)for($d=new DateTimeImmutable($from.' 12:00');$d->format('Y-m-d')<=$to;$d=$d->modify('+1 day'))if(pp204200_dough($d->format('Y-m-d')))$D[$d->format('Y-m-d')][]=['a'=>'','b'=>'','k'=>'tainas','t'=>pp212800_dough($d->format('Y-m-d'))!==''?'Tainapäev on pühal: küsi, kas saab tellida':'Telli tainas kuni 15:05','h'=>'?v=tainas'];
    ksort($D);$o='';foreach($D as $d=>$X){$t=new DateTimeImmutable($d.' 12:00');$o.='<li id="p-'.$d.'"'.($d===$today?' class="tn42"':($d<$today?' class="old42"':'')).'><time datetime="'.$d.'"><b>'.(int)$t->format('j').'</b><small>'.($d===$today?'täna':PP1861_WD[(int)$t->format('N')]).'</small></time><div>'.implode('',array_map('pp204200_chip',$X)).'</div></li>';}
    return $o===''?'':'<ol class="ag42">'.$o.'</ol>';
}
/** $c: ids, nameOf, boss, now, get */
function pp204200_calendar(array $c): string {
    $now=$c['now'];$today=$now->format('Y-m-d');$m=is_string($c['get']['kuu']??null)&&preg_match('/^20\d\d-(0[1-9]|1[0-2])$/D',$c['get']['kuu'])?$c['get']['kuu']:$now->format('Y-m');
    $a=new DateTimeImmutable($m.'-01 12:00');$z=$a->modify('last day of this month');$L=pp204200_events($a->format('Y-m-d'),$z->format('Y-m-d'),$c);
    $g0=$a->modify('-'.((int)$a->format('N')-1).' days');$g1=$z->modify('+'.(7-(int)$z->format('N')).' days');$G=pp204200_events($g0->format('Y-m-d'),$g1->format('Y-m-d'),$c);
    $o='<section class="panel wide kl42"><header><h2>'.PP204200_MON[(int)$a->format('n')].' '.$a->format('Y').'</h2><nav aria-label="Kuu"><a href="?v=kalender&amp;kuu='.$a->modify('-1 month')->format('Y-m').'" aria-label="Eelmine kuu"><i class="ar52 l" aria-hidden="true"></i></a>'.($m!==$now->format('Y-m')?'<a href="?v=kalender">Täna</a>':'').'<a href="?v=kalender&amp;kuu='.$a->modify('+1 month')->format('Y-m').'" aria-label="Järgmine kuu"><i class="ar52" aria-hidden="true"></i></a></nav></header>';
    // computer: weeks, a campaign is one bar over its days
    $o.='<div class="mo42"><div class="wd42" aria-hidden="true">';for($i=1;$i<=7;$i++)$o.='<span>'.PP1861_WD[$i].'</span>';$o.='</div>';
    for($w=$g0;$w<=$g1;$w=$w->modify('+7 days')){$d0=$w->format('Y-m-d');$d6=$w->modify('+6 days')->format('Y-m-d');$lane=[];$bars='';
        foreach($G as $x){if($x['a']>$d6||$x['b']<$d0)continue;$s=max(1,(int)$w->diff(new DateTimeImmutable($x['a'].' 12:00'))->format('%r%a')+1);$e=min(7,(int)$w->diff(new DateTimeImmutable($x['b'].' 12:00'))->format('%r%a')+1);
            for($r=1;($lane[$r]??0)>=$s;$r++);$lane[$r]=$e;$bars.='<div class="c42 s'.$s.' n'.($e-$s+1).' r'.min(9,$r).($x['a']<$d0?' fr42':'').($x['b']>$d6?' to42':'').'">'.pp204200_chip($x,false).'</div>';}
        $o.='<div class="wk42">';for($i=0;$i<7;$i++){$d=$w->modify('+'.$i.' days');$k=$d->format('Y-m-d');$o.='<div class="dy42 s'.($i+1).($k===$today?' tn42':'').($d->format('Y-m')!==$m?' out42':'').'"><time datetime="'.$k.'">'.(int)$d->format('j').'</time>'.(pp204200_dough($k)?(pp212800_dough($k)!==''?'<em title="Püha: küsi, kas tainast saab tellida">tainas?</em>':'<em title="Tainapäev">tainas</em>'):'').'</div>';}
        $o.=$bars.'</div>';}
    $o.='</div><div class="ph42">'.pp207600_month($G,$g0,$g1,$m,$today).(pp204200_agenda($L,$a->format('Y-m-d'),$z->format('Y-m-d'),$today,false)?:'<p class="nt42">Sel kuul pole midagi plaanis.</p>').'<p class="nt42"><u class="dg76">Tainast</u> tellitakse E, K ja R kuni 15:05. Pühal küsi, kas saab tellida.</p></div>';
    $on=array_column([...$L,...$G],'k','k');$lg='';foreach(PP204200_KIND as $k=>$n)if($k!=='tainas'&&isset($on[$k])&&($c['boss']||!in_array($k,['postitus','uus','yleandmine','avamine','partner'],true)))$lg.='<li class="k-'.$k.'"><i aria-hidden="true">'.pp209400_kind($k).'</i>'.$n.'</li>';
    return $o.($lg!==''?'<ul class="lg42">'.$lg.'</ul>':'').'</section>'.($c['boss']?'<p class="lk42"><a href="?v=kampaaniad&amp;uus=1">Lisa kampaania</a><a href="?v=kampaaniad&amp;osa=reklaam&amp;leht=plaan">Postituste plaan</a></p>':'');
}

/* ---------------- 141 ---------------- */
/** $c: ids, pts, nameOf, now, get */
function pp215600_any(array $c,array $ids,string $day): bool {foreach($ids as $i)if((int)($c['pts'][$i]['days'][$day]['n']??0)>0)return true;return false;}
/** v21.0.62: today, or the newest of the last 60 days that had orders (yesterday when there is none). */
function pp216200_lastday(array $c,array $ids,DateTimeImmutable $now): string {
    for($i=0;$i<=60;$i++)if(pp215600_any($c,$ids,$d=$now->modify('-'.$i.' days')->format('Y-m-d')))return $d;
    return $now->modify('-1 day')->format('Y-m-d');
}
function pp204200_picture(array $c): string {
    $now=$c['now'];$ids=array_map('intval',$c['ids']);$today=$now->format('Y-m-d');$g=$c['get'];
    $d=is_string($g['p']??null)&&pp19950_date_ok($g['p'])&&$g['p']<=$today&&$g['p']>=$now->modify('-60 days')->format('Y-m-d')?$g['p']:pp216200_lastday($c,$ids,$now); // v21.0.56: before the first order of the day (also a closed holiday) yesterday is shown
    $id=is_string($g['id']??null)&&in_array((int)$g['id'],$ids,true)?(int)$g['id']:0;$S=$id?[$id]:$ids;$D=new DateTimeImmutable($d.' 12:00',$now->getTimezone());
    $T=pp1861_empty();$B=pp1861_empty();$R=[];
    foreach($S as $i){$x=pp1861_sum((array)$c['pts'][$i]['days'],$d,$D->modify('+1 day')->format('Y-m-d'));$T=pp1861_merge($T,$x);$B=pp1861_merge($B,pp1861_sum((array)$c['pts'][$i]['days'],$D->modify('-7 days')->format('Y-m-d'),$D->modify('-6 days')->format('Y-m-d')));if($x['n']>0)$R[$i]=[$x['m'],$x['n']];}
    if($d===$today)$B=pp1869_lastweek_sofar($B,$now);
    $hole=false;$end=$D->modify('+1 day')->setTime(0,0)->getTimestamp();foreach($S as $i){$p=(array)$c['pts'][$i];$sn=pp211900_seen($i,$p);
        if($d!==$today&&((int)($p['days'][$D->modify('-7 days')->format('Y-m-d')]['n']??0)>0&&$sn>0&&$sn<$end||pp215900_gaps($i,$p,$d,$D->modify('+1 day')->format('Y-m-d'),$now))){$hole=true;break;}} // v21.0.62: a day nobody has read to its end is not compared
    uasort($R,static fn($a,$b)=>$b[0]<=>$a[0]);$Z=pp1922_pizzas($T['z'],1);$top=(string)array_key_first($Z);$pic='';
    $br=array_values(array_unique(array_map('pp1848_brand',array_map('intval',array_keys($R)))));$brand=count($br)===1?$br[0]:'';
    if($top!=='')foreach($br as $b)foreach(pp203700_pizzas($b) as $n=>$p)if($pic===''&&pp203000_key((string)$n)===pp203000_key($top))$pic='../assets/reklaam-v203700/'.$p[2].'.webp';
    $wd=PP1861_WD_LONG[(int)$D->format('N')];
    $J=['date'=>mb_strtoupper(mb_substr($wd,0,1,'UTF-8'),'UTF-8').mb_substr($wd,1,null,'UTF-8').', '.$D->format('j.n.Y').($d===$today?', kell '.$now->format('H:i'):''),'name'=>$id?($c['nameOf'])($id):($brand!==''?($brand==='pappa'?'Pappa Pizza':'Peetri Pizza'):'Robinsoni Restoranid'),
        'm'=>pp1881_eur0($T['m']),'pc'=>$B['m']>0&&!$hole?(int)round(($T['m']-$B['m'])*100/$B['m']):null,'vs'=>'võrreldes eelmise nädalaga','n'=>(int)$T['n'],'p'=>(int)$T['p'],'top'=>$top,'topn'=>$top!==''?(int)$Z[$top]:0,'pic'=>$pic,'pappa'=>$brand==='pappa'?1:0,'tile'=>$brand==='peetri'?1:0,
        'logo'=>$brand!==''?PP203700_BR[$brand][2]:'../assets/os-icon-192-v1894.png','r'=>$id?[]:array_map(static fn($i,$x)=>[($c['nameOf'])((int)$i),pp1881_eur0($x[0]),$x[1].' tell.'],array_slice(array_keys($R),0,3),array_slice($R,0,3)),'fonts'=>pp203700_fonts(),'file'=>'paev-'.$d];
    $e='pp204200_e';$o='<p class="st19-backlink">'.pp19980_back('?v=kampaaniad&amp;osa=reklaam','Postitused').'</p><section class="panel wide pp42"><header><h2>Päeva pilt</h2></header><form method="get"><input type="hidden" name="v" value="paevapilt"><label>Päev<input type="date" name="p" value="'.$d.'" max="'.$today.'" min="'.$now->modify('-60 days')->format('Y-m-d').'"></label>';
    if(count($ids)>1){$o.='<label>Pitseeria<select name="id"><option value="0">Kõik kokku</option>';foreach($ids as $i)$o.='<option value="'.$i.'"'.($i===$id?' selected':'').'>'.$e(($c['nameOf'])($i)).'</option>';$o.='</select></label>';}
    $o.='<button type="submit">Näita</button></form>';
    if($T['n']<=0)return $o.'<p class="empty">Sel päeval pole tellimusi näha. Vali teine päev.</p></section>';
    return $o.'<div class="pv42" data-p42="'.$e((string)json_encode($J,JSON_UNESCAPED_UNICODE)).'"><canvas width="1080" height="1350" role="img" aria-label="'.$e($J['date'].': käive '.$J['m'].', tellimusi '.$J['n']).'"></canvas><div><label class="ck42"><input type="checkbox" id="ilma42">Ilma rahata (tiimile)</label><button type="button" class="primary" data-s42>'.pp208900_svg('salvesta').'Salvesta pilt</button><button type="button" data-j42 hidden>'.pp208900_svg('jaga').'Jaga</button><p role="status" class="nt42">OS ei saada ise midagi. Pilt jääb sinu seadmesse.</p></div></div></section>';
}
