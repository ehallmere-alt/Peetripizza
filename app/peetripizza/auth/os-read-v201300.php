<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.13 — Robinsoni OS, pack 11 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Aruanne → Veel aruandeid: one line per report with its main number, a tap opens the report (the phone page was 10 000 px tall).
 *  2 Aruanne: «Halvad hinded» and «Viimased hinnangud» are one short list.
 *  3 «Saada kööki» on a bad rating: a normal kitchen task (Ülesanded) with order number, day and marks. No name, no comment.
 *  4 Pitsad pitseeriate kaupa: share of every pizza by pizzeria in one table; the lists stay under a tap.
 *  5 Tainas: «Tainas ja pitsad» is a line inside «Kes kui palju tellis».
 *  6 Kaebus: the answer starts with the apology in the customer's language, «Saada kööki» sends order and category to the pizzeria.
 * Nothing goes to peetripizza.ee or to the customer. Tasks use the existing store (owner-tasks-v1881.json).
 */
function pp201300_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** v21.0.97 (owner 02.01 «по красивее», «Можно даже плитками»): the reports are tiles in four groups, each with its own sign. A new report: one line here by its id. */
const PP219700_GROUP=[
 'Raha'=>['kuud320'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>','tasu320'=>'<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>','makseviis'=>'<rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h3"/>','tund48'=>'<path d="M4 6l6 6 4-4 6 7"/><path d="M20 10v5h-5"/>','tohusus'=>'<circle cx="12" cy="13" r="8"/><path d="M12 13l3-4M9 2h6"/>'],
 'Pitsad ja tooted'=>['pitsad41'=>'<path d="M12 3l9 16H3z"/><circle cx="10" cy="13" r="1.2"/><circle cx="14" cy="15" r="1.2"/><circle cx="12" cy="9.5" r="1"/>','suurus52'=>'<circle cx="9" cy="14" r="6"/><circle cx="18" cy="7" r="3"/>','joogid30'=>'<path d="M6 8h12l-1.5 13h-9z"/><path d="M5 8h14M12 8l1-5h3"/>','koos48'=>'<circle cx="9" cy="12" r="6"/><circle cx="15" cy="12" r="6"/>'],
 'Kliendid'=>['hinded13'=>'<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>','halvad'=>'<path d="M4 5h16v11H9l-5 4z"/><path d="M12 8v3M12 13.4v.01"/>','hinne43'=>'<path d="M7 11v9H4v-9zM7 11l4-8c2 0 2.5 1.5 2 3l-1 3h6a2 2 0 0 1 2 2.4l-1.3 7A2 2 0 0 1 16.700 20H7"/>','maitse34'=>'<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2M20 14v6h-6"/>','kaebused'=>'<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>','kuidas13'=>'<path d="M6 8h12l-1 12H7z"/><path d="M9 8a3 3 0 0 1 6 0"/>','boonused410'=>'<rect x="4" y="9" width="16" height="11" rx="1"/><path d="M4 13h16M12 9v11M12 9c-5 0-5-5-2-5 2 0 2 5 2 5s0-5 2-5c3 0 3 5-2 5"/>'],
 'Köök ja koduleht'=>['millal13'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>','kuller'=>'<path d="M2 6h12v10H2zM14 10h4l4 3v3h-8z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>','tagasilukatud'=>'<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>','kinni52'=>'<path d="M12 3.500v8"/><path d="M7 6.800a7.500 7.500 0 1 0 10 0"/>'],
];
/** $T: key => [title html, tile]; the ones without numbers stand last, in their own group. */
function pp219700_tiles(array $T,array $wait): string {
    if(!$T)return '';
    $g=[];foreach($T as $k=>$t){$to='Muu';if(in_array($k,$wait,true))$to='Andmeid veel pole';else foreach(PP219700_GROUP as $n=>$K)if(isset($K[$k]))$to=$n;$g[$to][$k]=$t;}
    $o='';foreach([...array_keys(PP219700_GROUP),'Muu','Andmeid veel pole'] as $n)if(!empty($g[$n])){
        $K=array_keys(PP219700_GROUP[$n]??[]);uksort($g[$n],static fn($a,$b)=>array_search($a,$K,true)<=>array_search($b,$K,true));
        $o.='<h3 class="pg97">'.$n.'</h3><div class="pl97'.($n==='Andmeid veel pole'?' ei97':'').'">'.implode('',$g[$n]).'</div>';}
    return $o;
}

/** (1) Every report section inside the fold becomes a closed row. $hint[id] = main number on the right (plain text). */
function pp201300_rows(string $html,array $hint,string $csrf='',string $pk='7'): string {
    $R=[];$show=[];$wait=[];$off=$csrf!==''?pp206400_mine('r'):[]; // v20.73 (263): what this login has put away
    $o=(string)preg_replace_callback('~<section class="panel[^>]*>.*?</section>~s',static function(array $m) use ($hint,$off,&$R,&$show,&$wait): string {
        $s=$m[0];if(!preg_match('~<h2>(.*?)</h2>~s',$s,$h))return $s;
        $body=(string)preg_replace('~^.*?</header>~s','',$s);
        if(str_contains($body,'class="empty"')&&substr_count($body,'<p')===1&&!preg_match('~<(ul|ol|table|svg|details|div|article)\b~',$body))return $s; // nothing to read: the CSS of v19.57 hides it
        $id=preg_match('~^<section[^>]* id="([^"]+)"~',$s,$i)?$i[1]:'';
        $k=pp206400_report_key($id,$h[1]);foreach(PP219700_GROUP as $K)if(isset($K[$k]))$h[1]='<svg class="i95" viewBox="0 0 24 24" aria-hidden="true">'.$K[$k].'</svg>'.trim((string)preg_replace('~<svg.*?</svg>~s','',$h[1]));
        $r='<details class="rp13"><summary><span class="h13">'.$h[1].'</span><b>'.pp201300_e($hint[$id]??'').'</b><span class="chev81" aria-hidden="true"></span></summary>'.$s.'</details>';
        $R[$k]=[$h[1],$r];if(in_array($k,$off,true))return '';if(($hint[$id]??'')==='pole veel')$wait[]=$k;$show[$k]=$r;return ''; // v21.0.62: what has no numbers yet stands last
    },$html);
    $o.=pp219700_tiles($show,$wait);return $csrf!==''?$o.pp206400_reports($R,$csrf,$pk):$o;
}

/** (3) The task text for a rating: order, day, only the low marks. */
function pp201300_rating_text(array $rv): string {
    $lo=[];foreach(['t'=>'Maitse','s'=>'Teenindus','p'=>'Tellimine'] as $k=>$l)if($rv[$k]!==null&&(float)$rv[$k]<4)$lo[]=$l.' '.number_format((float)$rv[$k],1,',','');
    $d=new DateTimeImmutable($rv['d'].' 12:00');
    return 'Halb hinne'.($rv['n']!==''?' #'.ltrim($rv['n'],'#'):'').', '.PP1861_WD[(int)$d->format('N')].' '.$d->format('j.n').': '.($lo?implode(', ',$lo):number_format((float)$rv['avg'],1,',','')).'. Vaadake üle.';
}
/** '' = not sent, 'sent' = waits in the kitchen, 'done' = the kitchen tapped «Tehtud». */
function pp201300_task_state(string $text,int $id,array $tasks): string {
    foreach($tasks as $x)if(is_array($x)&&($x['t']??'')===$text&&array_map('intval',(array)($x['to']??[]))===[$id])return isset(((array)($x['done']??[]))[(string)$id])?'done':'sent';
    return '';
}
function pp201300_task_once(string $text,int $id): bool {return pp201300_task_state($text,$id,pp1881m_tasks())!==''||pp1881m_task_add($text,'',[$id]);}
function pp201300_task_html(string $state,string $form): string {
    return $state==='done'?'<span class="ok13">Köök vaatas üle</span>':($state==='sent'?'<span class="wt13">Köögis</span>':$form);
}

/** (3) POST rating-task: the server finds the rating itself, the browser only names it. Returns the ok code. */
function pp201300_post(array $ids): string {
    $id=(int)($_POST['id']??0);$at=(int)($_POST['at']??0);$n=(string)($_POST['n']??'');
    if(!in_array($id,$ids,true))return '';
    foreach(pp1861_reviews(pp1861_ratings($id),'2000-01-01','2999-01-01',5000) as $rv)
        if($rv['at']===$at&&$rv['n']===$n&&$rv['avg']<4)return pp201300_task_once(pp201300_rating_text($rv),$id)?'r70task':'';
    return '';
}

/** (2) One list: bad ratings first, the latest ones under a tap. */
function pp201300_reviews(array $low,array $last,array $c): string {
    if(!$low&&!$last)return '';
    $e='pp201300_e';$tasks=pp1881m_tasks();
    $li=static function(array $rv,bool $act) use ($c,$e,$tasks): string {
        $avg=(float)$rv['avg'];$d=new DateTimeImmutable($rv['d'].' 12:00',$c['tz']);$lo='';
        foreach(['t'=>'Maitse','s'=>'Teenindus','p'=>'Tellimine'] as $k=>$l)if($rv[$k]!==null&&(float)$rv[$k]<4)$lo.='<span>'.$l.' <b>'.number_format((float)$rv[$k],1,',','').'</b></span>';
        $o='<li><b class="sc13'.($avg<3?' bad':($avg<4?' warn':'')).'">'.number_format($avg,1,',','').'</b><div class="b13"><p class="w13r">'.($c['chip'])((int)$rv['id']).'<b>'.$e(($c['nameOf'])((int)$rv['id'])).'</b> <small>'.($rv['n']!==''?'#'.$e(ltrim($rv['n'],'#')).' · ':'').$e(PP1861_WD[(int)$d->format('N')].' '.$d->format('j.n')).'</small></p>'
            .($rv['c']!==''?'<p class="c13">„'.$e($rv['c']).'”</p>':'').($lo!==''?'<p class="lo13">'.$lo.'</p>':'').'</div>';
        if($act)$o.='<div class="a13">'.pp201300_task_html(pp201300_task_state(pp201300_rating_text($rv),(int)$rv['id'],$tasks),
            $c['csrf']===''?'':'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="rating-task"><input type="hidden" name="p" value="'.$e($c['pk']).'"><input type="hidden" name="id" value="'.(int)$rv['id'].'"><input type="hidden" name="at" value="'.(int)$rv['at'].'"><input type="hidden" name="n" value="'.$e($rv['n']).'"><button type="submit">Saada kööki</button></form>').'</div>';
        return $o.'</li>';};
    $list=static fn(array $R,bool $act):string=>'<ul class="rv13">'.implode('',array_map(static fn($r)=>$li($r,$act),$R)).'</ul>';
    $o='<section class="panel wide low13" id="halvad"><header><h2>'.pp1895_ico('chat').'Halvad hinded</h2><p>Alla 4 ★ on ees. „Saada kööki” teeb pitseeriale ülesande.</p></header>';
    $o.=$low?$list(array_slice($low,0,6),true):'<p class="none13">Selles perioodis halbu hindeid pole.</p>';
    if(count($low)>6)$o.='<details class="m13"><summary>Veel '.(count($low)-6).' halba</summary>'.$list(array_slice($low,6),true).'</details>';
    if($last)$o.='<details class="m13"><summary>'.(count($last)===1?'Viimane hinne':'Viimased '.count($last).' hinnet').'</summary>'.$list($last,false).'</details>';
    return $o.'</section>';
}

/** (4) Rows = pizzerias, columns = the network's top pizzas, cell = share of that pizzeria's pizzas. $old = the lists of v19.42. */
function pp201300_matrix(array $perPt,callable $nameOf,callable $chip,string $old): string {
    if($old==='')return '';
    $N=[];$C=[];foreach($perPt as $id=>[$x])if($z=pp1922_pizzas((array)$x['z'],1000)){$C[$id]=$z;foreach($z as $k=>$q)$N[$k]=($N[$k]??0)+$q;}
    if(count($C)<2)return $old;
    arsort($N);$all=array_sum($N);$top=array_slice($N,0,7,true);uasort($C,static fn($a,$b)=>array_sum($b)<=>array_sum($a));$e='pp201300_e';
    $pc=static fn(float $v):string=>$v>0&&$v<1?'<1%':(int)round($v).'%';
    $o='<div class="mx13w"><table class="mx13"><thead><tr><th>Pitseeria</th>';foreach($top as $k=>$_)$o.='<th>'.$e($k).'</th>';
    $o.='</tr></thead><tbody><tr class="all13"><th>Kõik kokku</th>';foreach($top as $q)$o.='<td>'.$pc($q*100/$all).'</td>';$o.='</tr>';
    foreach($C as $id=>$z){$s=array_sum($z);$o.='<tr><th><a href="?v=koht&amp;id='.(int)$id.'">'.$chip((int)$id).'<span>'.$e($nameOf((int)$id)).'</span></a></th>';
        foreach($top as $k=>$q){$v=($z[$k]??0)*100/$s;$a=$q*100/$all;$cl=$s<30?'':($v>=$a*1.25&&$v-$a>=2?' class="hi13"':($v<=$a*0.75&&$a-$v>=2?' class="lw13"':''));$o.='<td'.$cl.'>'.$pc($v).'</td>';}
        $o.='</tr>';}
    $o.='</tbody></table></div><p class="hint k13">Osa pitseeria pitsadest.'.(str_contains($o,'"hi13"')?' <span><i class="hi13"></i>rohkem kui mujal</span>':'').(str_contains($o,'"lw13"')?' <span><i class="lw13"></i>vähem kui mujal</span>':'').'</p>';
    $i=strpos($old,'<div class="ppz41g">');if($i===false)return $old;
    return substr($old,0,$i).$o.'<details class="m13"><summary>Iga pitseeria nimekiri</summary>'.substr($old,$i,-strlen('</section>')).'</details></section>';
}

/** (6) Complaint → kitchen task text: order and category only, never the customer's name, address or words. '' = pizzeria not chosen. */
function pp201300_kb_text(array $t): string {
    if((int)$t['pid']<=0)return '';
    return 'Kaebus'.($t['ord']!==''?', tellimus '.$t['ord']:((int)($t['at']??0)>0?' '.(new DateTimeImmutable('@'.(int)$t['at']))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('j.n'):'')).': '.($t['cat']!==''?(PP19530_CATS[$t['cat']]??'kaebus'):'vaadake tellimus üle').'. Mis juhtus?';
}
function pp201300_kb_html(array $t,string $csrf): string {
    $x=pp201300_kb_text($t);if($x==='')return '';
    $demo=!empty($t['demo']);
    return '<div class="kt13"><span><b>Küsi köögilt</b><small>„'.pp201300_e($x).'”</small></span>'.pp201300_task_html($demo?'':pp201300_task_state($x,(int)$t['pid'],pp1881m_tasks()),
        '<form method="post">'.$csrf.'<input type="hidden" name="action" value="kb-task"><button type="submit"'.($demo?' disabled':'').'>'.($demo?'Näidis':'Saada kööki').'</button></form>').'</div>';
}
