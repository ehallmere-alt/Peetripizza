<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.28 — Robinsoni OS, pack 18 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Narrow phone (360 px): «Kui palju tellida» shows both days, Aruanne whole pizza names and «Parim päev».  2 The five sub-tabs fit without sliding.
 *  3 Pizzeria and pizza names in lists are as tall to tap as a finger.
 *  4 One drink the site calls by two English names is one Estonian line everywhere; thousands are written alike in Kuu and Tooted.
 *  5 Pühad: today says «täna», the advice about dough is written once.  6 Tainas: when they ordered has its own line.
 *  7 Owner 25.12 «Это меню практически не видно, надо организовать красиво»: sub-tabs with icons, the open one green;
 *    Pitseeriad: three numbers in a row. «töötab» counts pizzerias like the header, not every phone and computer seen in a week.
 *  8 Owner 25.12 «Добавь инфы, лишнюю убери вот где интернет у всех точек»: Kuidas makstakse says one thing once.
 *  9 Kampaaniad and Reklaam without a campaign: when it is quiet, what sells, a ready post from our own numbers.
 * 10 Omahind: which prices to fill first, no long lists.  11 Pitseeriad: why «vajavad pilku» while all of them get orders.
 */

/** (4) [name => pieces]: «Coca Cola or Pepsi» + «Pepsi or Coca Cola» → «Coca Cola või Pepsi», biggest first. */
function pp202800_names(array $z): array {
    $o=[];foreach($z as $n=>$q){$k=pp201000_name((string)$n);$o[$k]=($o[$k]??0)+(int)$q;}
    arsort($o);return $o;
}
/** (4) 5059 → «5 059». */
function pp202800_n(int|float $v): string {return number_format((float)$v,0,',',"\u{00a0}");}

/** (6) A line of parts may break between the parts, not inside one («gluteenivaba 30 / cm»). */
function pp202800_line(string $s): string {
    return implode(' · ',array_map(static fn($p)=>str_replace(' ',"\u{00a0}",$p),explode(' · ',$s)));
}

/** (5) Pühad with the reminder inside; when the reminder tells about the dough, the note under the list does not repeat it. */
function pp202800_holidays(array $ids,DateTimeImmutable $now,string $csrf): string {
    $h=pp201000_holiday_html($ids,$now);if($h==='')return '';$b=pp202100_holiday_html($ids,$now,$csrf);
    if($b!=='')$h=str_replace(' Tainapäeval küsi enne, kas taigen tuleb.','',$h);
    return str_replace('</p></section>','</p>'.$b.'</section>',$h);
}

/** (7) Icon of a sub-tab. */
function pp202800_sub_ico(string $k): string {
    $p=['kohad'=>'<path d="M4 10h16l-1-5H5z"/><path d="M5 10v9h14v-9M10 19v-5h4v5"/>',
        'koduleht'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'kampaaniad'=>'<path d="M4 4h8l8 8-8 8-8-8z"/><circle cx="8.6" cy="8.6" r="1.4"/>', // v20.30 (3): a price tag; the megaphone is only «Köögile»
        'reklaam'=>'<path d="M4 10v4h3l7 4V6l-7 4z"/><path d="M17.5 9.5a4 4 0 0 1 0 5"/>', // v20.60
        'postitused'=>'<rect x="4" y="4" width="16" height="16" rx="3"/><path d="m4 16 5-5 4 4 3-3 4 4"/>','trykised'=>'<path d="M7 8V3h10v5M7 17H4V9h16v8h-3"/><path d="M7 14h10v7H7z"/>',
        'ekraanid'=>'<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M9 20h6M12 16v4"/>','kkk'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.7M12 16.6v.2"/>','omahind'=>'<path d="M4 20V4M4 20h16M8 16l4-5 3 3 5-7"/>',
        'retseptid'=>'<path d="M6 3h10l3 3v15H6z"/><path d="M9 9h7M9 13h7M9 17h4"/>',
        'hinnad'=>'<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5a4.5 4.5 0 1 0 0 7M7 11h6M7 13.5h6"/>',
        'tooted'=>'<path d="M12 21 3.5 6.5C8.5 4 15.5 4 20.5 6.5z"/><circle cx="10" cy="10" r="1.2"/><circle cx="14" cy="11" r="1.2"/><circle cx="12" cy="15" r="1.2"/>',
        'tainas'=>'<ellipse cx="12" cy="13" rx="8.5" ry="6"/><path d="M8 12c1-1 2-1 3 0M13 14c1-1 2-1 3 0"/>',
        'pitseeriad'=>'<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'frantsiis'=>'<rect x="9" y="3" width="6" height="5.500" rx="1"/><rect x="3" y="15.500" width="6" height="5.500" rx="1"/><rect x="15" y="15.500" width="6" height="5.500" rx="1"/><path d="M12 8.500V12M6 15.500V12h12v3.500"/>'][$k]??'';
    return $p===''?'':'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$p.'</svg>';
}
/** (7) Pitseeriad: how many, how many work now ($s of pp19590_stats), how many need a look (opens Tervis). */
function pp202800_summary(int $all,array $s,int $warn): string {
    $o='<ul class="kt28"><li><b>'.$all.'</b><span>'.($all===1?'pitseeria':'pitseeriat').'</span></li>';
    if($s['all']>0)$o.='<li><b>'.(int)$s['ok'].' / '.(int)$s['all'].'</b><span>lahti praegu</span></li>';
    if($warn>0)$o.='<li class="w28"><a href="?v=tervis"><b>'.$warn.'</b><span>'.($warn===1?'vajab':'vajavad').' pilku</span></a></li>';
    elseif($s['all']>0)$o.='<li class="ok28"><b>✓</b><span>kõik korras</span></li>';
    return $o.'</ul>';
}
/** (11) «Tahvel pole võrgus: 4 · Printer: 1» — the reasons behind «vajavad pilku». $rows = pp19440_row of every pizzeria. */
function pp202800_why(array $rows): string {
    $N=['tahvel'=>'Tahvel pole võrgus','printer'=>'Printer','sait'=>'Koduleht','wolt'=>'Wolt'];$n=[];
    foreach($rows as $r)if(!$r['idle'])foreach($r['parts'] as $k=>$x)if($x[0]==='warn')$n[$k]=($n[$k]??0)+1;
    $o=[];foreach($N as $k=>$t)if(isset($n[$k]))$o[]='<span>'.$t.': <b>'.$n[$k].'</b></span>';
    return $o?'<p class="why28">'.implode('',$o).'</p>':'';
}

/** (8) */
function pp202800_pay_one(string $name,int $n,int $cents,int $points): string {
    return '<p class="one28"><b>'.pp19950_e($name).' 100%</b><span>'.pp202800_n($n).' '.($n===1?'tellimus':'tellimust').' · '.pp19950_e(pp1861_eur($cents)).($points>1?' · '.$points.' pitseeriat':'').'</span></p>';
}

/** (9) 28 finished days of these pizzerias. */
function pp202800_past(array $c,array $ids): array {
    $now=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz']);$S=pp1861_empty();
    foreach($ids as $id)$S=pp1861_merge($S,pp1861_sum($c['pts'][$id]['days']??[],$now->modify('-28 days')->format('Y-m-d'),$now->format('Y-m-d')));
    return $S;
}
/** (9) Quietest and busiest weekday, quietest hours between 11 and 21, best sellers. '' until there are two weeks of orders. */
function pp202800_ideas(array $c): string {
    $S=pp202800_past($c,$c['ids']);$wd=[];foreach($S['days'] as $d=>$x)if($x['n']>0)$wd[(int)(new DateTimeImmutable($d.' 12:00'))->format('N')][]=$x['n'];
    if(count($wd)<7||array_sum(array_map('count',$wd))<14)return '';
    $avg=array_map(static fn($x)=>array_sum($x)/count($x),$wd);asort($avg);$lo=(int)array_key_first($avg);$hi=(int)array_key_last($avg);
    $R=[];if(round($avg[$lo])<round($avg[$hi]))$R[]=['Vaikseim päev',PP1861_WD_LONG[$lo],'umbes '.pp202800_n($avg[$lo]).' tellimust, '.PP1861_WD_LONG[$hi].' '.pp202800_n($avg[$hi])];
    $h=[];foreach([[11,13],[13,15],[15,17],[17,19],[19,21]] as [$a,$b])$h[$a.'–'.$b]=$S['h'][$a]+$S['h'][$a+1];
    asort($h);$k=(string)array_key_first($h);$sum=array_sum($h);
    if($sum>0&&$h[$k]<end($h))$R[]=['Vaikseim aeg','kell '.$k,(int)round($h[$k]*100/$sum).'% tellimustest kella 11 ja 21 vahel'];
    $z=pp1922_pizzas($S['z'],3);if($z)$R[]=['Enim ostetud',(string)array_key_first($z),count($z)>1?'järgmised: '.implode(', ',array_slice(array_keys($z),1)):''];
    if(!$R)return '';
    $o='<section class="panel wide k95 id28" id="mida28"><header><h2>Mida ja millal pakkuda</h2><p>Sinu tellimused, viimased 28 päeva</p></header><dl>';
    foreach($R as [$t,$v,$s])$o.='<div><dt>'.$t.'</dt><dd>'.pp19950_e($v).'</dd>'.($s!==''?'<small>'.pp19950_e($s).'</small>':'').'</div>';
    return $o.'</dl></section>';
}
/** (9) A post that needs no campaign: the best sellers of each brand, the same copy button as a campaign post. */
function pp202800_post(array $c): string {
    $o='';$B=pp19950_brands($c['ids']);
    foreach($B as $br=>$ids){
        $z=array_keys(pp1922_pizzas(pp202800_past($c,$ids)['z'],3));if(count($z)<3)continue;
        [$site,$url]=pp19950_url($ids,$c['nameOf'],(int)$c['now']);$n=$br==='pappa'?'Pappa Pizza':'Peetri Pizza';
        $tx="🍕 Meie klientide lemmikud\n\n1. ".$z[0]."\n2. ".$z[1]."\n3. ".$z[2]."\n\nMilline on sinu lemmik?\nTelli: ".$url."\n".($br==='pappa'?'#PappaPizza':'#PeetriPizza');
        $o.='<div class="ad95b"><h3>'.$n.'</h3><label for="tx28'.$br.'">Postitus Facebooki või Instagrami</label><textarea id="tx28'.$br.'" class="tx95" rows="9">'.pp19950_e($tx).'</textarea><div class="act95"><button type="button" class="primary" data-copy95="tx28'.$br.'">Kopeeri tekst</button></div></div>';
    }
    return $o===''?'':'<section class="panel wide k95" id="post28"><header><h2>Valmis postitus ilma kampaaniata</h2></header><div class="ads204'.(count($B)>1?' two':'').'">'.$o.'</div><p class="hint95">Lemmikud on viimase 28 päeva enim ostetud pitsad. Midagi ei postitata ise.</p></section>';
}

/** (10) The missing prices used in most pizzas; filling them opens the most. */
function pp202800_first(array $miss,int $gain=0): string { // $gain: v20.78 (2)
    if(!$miss)return '';uasort($miss,static fn($a,$b)=>[$b['u'],$a['n']]<=>[$a['u'],$b['n']]);
    return '<p class="ff28">Lisa esmalt: <b>'.pp19950_e(implode(', ',array_column(array_slice($miss,0,3),'n'))).'</b><a href="#hinnad28">Lisa hinnad</a>'.($gain?'<small class="gn78">Siis on omahind olemas '.($gain===1?'ühel pitsal':$gain.' pitsal').'.</small>':'').'</p>';
}
