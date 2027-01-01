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

/** (1) Every report section inside the fold becomes a closed row. $hint[id] = main number on the right (plain text). */
function pp201300_rows(string $html,array $hint,string $csrf='',string $pk='7'): string {
    $R=[];$tail='';$off=$csrf!==''?pp206400_mine('r'):[]; // v20.73 (263): what this login has put away
    $o=(string)preg_replace_callback('~<section class="panel[^>]*>.*?</section>~s',static function(array $m) use ($hint,$off,&$R,&$tail): string {
        $s=$m[0];if(!preg_match('~<h2>(.*?)</h2>~s',$s,$h))return $s;
        $body=(string)preg_replace('~^.*?</header>~s','',$s);
        if(str_contains($body,'class="empty"')&&substr_count($body,'<p')===1&&!preg_match('~<(ul|ol|table|svg|details|div|article)\b~',$body))return $s; // nothing to read: the CSS of v19.57 hides it
        $id=preg_match('~^<section[^>]* id="([^"]+)"~',$s,$i)?$i[1]:'';
        $r='<details class="rp13"><summary><span class="h13">'.$h[1].'</span><b>'.pp201300_e($hint[$id]??'').'</b><span class="chev81" aria-hidden="true"></span></summary>'.$s.'</details>';
        $k=pp206400_report_key($id,$h[1]);$R[$k]=[$h[1],$r];if(in_array($k,$off,true))return '';if(($hint[$id]??'')==='pole veel'){$tail.=$r;return '';}return $r; // v21.0.62: what has no numbers yet stands last
    },$html);
    $o.=$tail;return $csrf!==''?$o.pp206400_reports($R,$csrf,$pk):$o;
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
