<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.92 (owner 01.01.2027, item 304 «Утро за минуту») — ?v=hommik: yesterday in five cards, like stories: money, the best pizzeria,
 * the pizza of the day, what needs a look, what to do today. «Kuula» reads them aloud with the voice of the phone (Estonian when the phone has it, else
 * Russian); nothing is sent for that. Numbers: the same totals as Täna. The owner and every Juhataja see only their own pizzerias.
 */
function pp219200_eur(float $cents): string {return number_format(round($cents/100),0,',','');}
/** Russian word for a number: 1 заказ, 2 заказа, 5 заказов. */
function pp219200_ru(int $n,string $a,string $b,string $c): string {$x=$n%100;$y=$n%10;return $n.' '.($x>10&&$x<20?$c:($y===1?$a:($y>1&&$y<5?$b:$c)));}
/** Five cards: [key, title, big, small, list of [text, value, photo html], link, [et, ru] for the voice]. $c: ids, pts, nameOf, now, boss */
function pp219200_morning(array $c): array {
    $now=$c['now'];$ids=array_map('intval',$c['ids']);$today=$now->format('Y-m-d');$Y=$now->modify('-1 day');$y=$Y->format('Y-m-d');$w0=$Y->modify('-7 days')->format('Y-m-d');$w1=$Y->modify('-6 days')->format('Y-m-d');$nm=$c['nameOf'];
    $T=pp1861_empty();$B=pp1861_empty();$R=[];
    foreach($ids as $id){$x=pp1861_sum($c['pts'][$id]['days'],$y,$today);$T=pp1861_merge($T,$x);$B=pp1861_merge($B,pp1861_sum($c['pts'][$id]['days'],$w0,$w1));if($x['n']>0)$R[$id]=$x;}
    uasort($R,static fn($a,$b)=>$b['m']<=>$a['m']);$C=[];$sum=pp215500_eile($ids,$c['pts'],$now);$whole=!str_starts_with($sum,'≥')&&$sum!=='–';
    $wd=PP1861_WD_LONG[(int)$Y->format('N')];$pc=$whole&&$B['m']>0&&$T['m']>0?(int)round(($T['m']-$B['m'])*100/$B['m']):null;$ph=pp212700_day($y,$w0,'Eile',$pc!==null?'Nädal varem':'');
    // 1 money
    $s=$T['n']>0?pp201000_n($T['n']).' '.((int)$T['n']===1?'tellimus':'tellimust').', '.pp201000_n($T['p']).' '.((int)$T['p']===1?'pitsa':'pitsat'):($sum==='–'?'Eilseid tellimusi pole loetud.':'Eile tellimusi ei olnud.');
    $L=[];if($pc!==null)$L[]=['Võrreldes nädala varasemaga',($pc>0?'+':($pc<0?'−':'')).abs($pc).'%',''];
    $C[]=['raha','Eile, '.$wd,$sum,$s.($ph!==''?($T['n']>0?'. ':' ').$ph:''),$L,['?v=aruanne','Ava aruanne'],
        $T['n']>0?['Eile oli käive '.($whole?'':'vähemalt ').pp219200_eur($T['m']).' eurot. Tellimusi '.(int)$T['n'].', pitsasid '.(int)$T['p'].'.'.($pc!==null?' See on '.abs($pc).' protsenti '.($pc<0?'vähem':'rohkem').' kui nädal varem.':''),
            'Вчера выручка '.($whole?'':'не меньше ').pp219200_eur($T['m']).' евро. '.pp219200_ru((int)$T['n'],'заказ','заказа','заказов').', '.pp219200_ru((int)$T['p'],'пицца','пиццы','пицц').'.'.($pc!==null?' Это на '.abs($pc).' процентов '.($pc<0?'меньше':'больше').', чем неделю назад.':'')]:['Eilseid tellimusi pole näha.','Вчерашних заказов не видно.']];
    // 2 the best pizzeria; with one pizzeria its busiest hour
    if(count($ids)>1){$k=array_key_first($R);$L=[];foreach(array_slice($R,1,3,true) as $id=>$x)$L[]=[$nm($id),pp1881_eur0($x['m']),''];
        $C[]=$k===null?['parim','Parim pitseeria','–','Eile polnud tellimusi näha.',[],['?v=punktid','Ava Täna'],['','']]
            :['parim','Parim pitseeria',$nm($k),pp1881_eur0($R[$k]['m']).', '.pp201000_n($R[$k]['n']).' '.((int)$R[$k]['n']===1?'tellimus':'tellimust'),$L,['?v=koht&id='.$k,'Ava pitseeria'],['Kõige rohkem müüs '.$nm($k).', '.pp219200_eur($R[$k]['m']).' eurot.','Лучше всех продала точка '.$nm($k).': '.pp219200_eur($R[$k]['m']).' евро.']];
    }else{$m=max($T['h']);$h=$m>0?(int)array_search($m,$T['h'],true):0;
        $C[]=['parim','Kõige kiirem tund',$m>0?$h.'–'.($h+1):'–',$m>0?$m.' '.($m===1?'tellimus':'tellimust').' ühe tunniga':'Eile polnud tellimusi näha.',[],['?v=aruanne','Ava aruanne'],$m>0?['Kõige kiirem oli kell '.$h.' kuni '.($h+1).', '.$m.' tellimust.','Самый загруженный час с '.$h.' до '.($h+1).': '.pp219200_ru($m,'заказ','заказа','заказов').'.']:['','']];}
    // 3 the pizza of the day
    $Z=pp1922_pizzas($T['z'],4);$top=(string)(array_key_first($Z)??'');$pic='';
    if($top!=='')foreach(array_values(array_unique(array_map('pp1848_brand',array_keys($R)))) as $b)if($pic===''&&($f=pp207500_photo($top,$b))!=='')$pic='<img class="pi92" src="'.pp201000_e(str_starts_with($f,'../')?$f:'../'.$f).'" alt="" width="240" height="240">';
    $L=[];foreach(array_slice($Z,1,3,true) as $n=>$q)$L[]=[(string)$n,pp201000_n($q).' tk',''];
    $C[]=['hitt','Päeva pitsa',$top!==''?$top:'–',$top!==''?pp201000_n($Z[$top]).' tk':'Eile polnud pitsasid näha.',$L,['?v=tooted','Ava tooted'],$top!==''?['Kõige rohkem telliti pitsat '.$top.', '.$Z[$top].' tükki.','Чаще всего брали '.$top.': '.pp219200_ru((int)$Z[$top],'штука','штуки','штук').'.']:['',''],$pic];
    // 4 what needs a look: the same rule as Tervis, and yesterday's bad ratings
    $W=[];foreach($ids as $id){$r=pp19440_row($id,$c['pts'][$id],$now);if($r['idle']||!$r['warn'])continue;$W[]=[$nm($id),implode(', ',array_slice(pp204200_why($r),0,1)),''];}
    $low=0;foreach($ids as $id)foreach(pp1861_reviews(pp1861_ratings($id),$y,$today,500) as $x)if($x['avg']<3)$low++;
    $n=count($W);$L=array_slice($W,0,3);if($n>3)$L[]=['Ja veel '.($n-3),'',''];if($low)$L[]=['Kehvi hindeid eile',(string)$low,''];
    $C[]=['pilk','Vajab pilku',$n?$n.' '.($n===1?'pitseeria':'pitseeriat'):($low?$low.' '.($low===1?'kehv hinne':'kehva hinnet'):'Kõik korras'),$n||$low?'':'Ükski pitseeria ei vaja praegu pilku, kehvi hindeid eile ei tulnud.',$L,$n||!$low?['?v=tervis','Ava Tervis']:['?v=aruanne#hinded13','Ava hinded'],
        [$n||$low?($n?($n===1?'Pilku vajab üks pitseeria: ':'Pilku vajab '.$n.' pitseeriat: ').implode(', ',array_column(array_slice($W,0,3),0)).'.':'').($low?' Kehvi hindeid eile: '.$low.'.':''):'Ükski pitseeria ei vaja praegu pilku.',
         $n||$low?($n?'Нужно посмотреть: '.implode(', ',array_column(array_slice($W,0,3),0)).($n>3?' и ещё '.($n-3):'').'.':'').($low?' Плохих оценок вчера: '.$low.'.':''):'Сейчас ни одна пиццерия не требует внимания.']];
    // 5 to do today
    $L=[];$et=[];$ru=[];
    if(in_array((int)$now->format('N'),[1,3,5],true)&&$now->format('H:i')<'15:05'){$V=array_values(array_filter($ids,'pp19180_visible'));$miss=array_values(array_filter($V,static fn($id)=>empty(pp19180_ordered($id,[$today])[$today])));$h=pp212800_dough($today);
        if($miss){$L[]=['Tainas kuni 15:05',count($miss)===1?$nm($miss[0]):count($miss).' tellimata',''];$et[]='Telli tainas enne kella viitteist null viis.'.($h!==''?' Täna on '.$h.', küsi, kas saab tellida.':'');$ru[]='Закажи тесто до 15:05.'.($h!==''?' Сегодня праздник, уточни, принимают ли заказ.':'');}}
    $k=pp19530_open_count((bool)$c['boss'],$ids);if($k){$L[]=['Kaebused',$k.' '.($k===1?'ootab':'ootavad'),''];$et[]='Vastuseta kaebusi: '.$k.'.';$ru[]='Жалоб без ответа: '.$k.'.';}
    $E=pp204200_events($today,$today,$c);foreach($E as $x){if(!in_array($x['k'],['puha','kampaania','uus','leping','postitus'],true)||$x['k']==='kampaania'&&$x['a']!==$today&&$x['b']!==$today)continue;if(count($L)>=5)break;
        $t=$x['k']==='kampaania'?($x['a']===$today?'algab täna':'viimane päev'):PP204200_KIND[$x['k']];$L[]=[(string)$x['t'],$t,''];$et[]=$x['t'].': '.$t.'.';$ru[]=$x['t'].': '.['puha'=>'праздник','uus'=>'новая пицца','leping'=>'заканчивается договор','postitus'=>'публикация','kampaania'=>$x['a']===$today?'акция начинается':'последний день акции'][$x['k']].'.';}
    $j=count($L);$C[]=['tee','Täna teha',$j?$j.' '.($j===1?'asi':'asja'):'Midagi kiiret pole','',$L,['?v=punktid','Ava Täna'],[$et?'Täna: '.implode(' ',$et):'Täna midagi kiiret pole.',$ru?'Сегодня: '.implode(' ',$ru):'На сегодня ничего срочного.']];
    return $C;
}
function pp219200_morning_page(array $c): string {
    $e='pp201000_e';if(!$c['ids'])return '<p class="empty22 big"><span><b>Pitseeriaid pole veel lisatud.</b></span></p>';
    $C=pp219200_morning($c);$n=count($C);
    $o='<section class="ho92" data-hommik92><header><h1>Hommik minutiga</h1><button type="button" data-kuula92 hidden>Kuula</button><a href="?v=punktid">Sulge</a></header><nav class="jo92" aria-label="Kaardid">';
    foreach($C as $i=>$x)$o.='<a href="#h92-'.$x[0].'" aria-label="'.$e(($i+1).'. '.$x[1]).'"><i></i></a>';
    $o.='</nav><div class="ra92" tabindex="0" role="group" aria-label="Viis kaarti">';
    foreach($C as $x){$len=mb_strlen($x[2],'UTF-8');
        $o.='<article id="h92-'.$x[0].'" class="ho92-'.$x[0].'" data-et="'.$e($x[6][0]).'" data-ru="'.$e($x[6][1]).'"><h2>'.$e($x[1]).'</h2>'.($x[7]??'').'<p class="su92h'.($len>9?' pk92':'').'">'.$e($x[2]).'</p>'.($x[3]!==''?'<p class="al92">'.$e($x[3]).'</p>':'');
        if($x[4]){$o.='<ul>';foreach($x[4] as $l)$o.='<li><span>'.$e($l[0]).'</span><b>'.$e($l[1]).'</b></li>';$o.='</ul>';}
        $o.='<a class="av92" href="'.$e($x[5][0]).'">'.$e($x[5][1]).'</a></article>';}
    return $o.'</div><div class="nu92"><button type="button" data-tagasi92 aria-label="Eelmine kaart">Eelmine</button><button type="button" data-edasi92 aria-label="Järgmine kaart">Järgmine</button></div></section>';
}
/** One line on top of Täna until noon. */
function pp219200_morning_link(array $ids,DateTimeImmutable $now): string {
    return $ids&&(int)$now->format('G')<12?'<a class="hl92h" href="?v=hommik"><b>Hommik minutiga</b><span>Eilne päev viiel kaardil</span></a>':'';
}
