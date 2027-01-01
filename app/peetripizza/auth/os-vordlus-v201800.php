<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.18 — Robinsoni OS, pack 13 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Aruanne: ▲▼ of 7 / 30 päeva and See kuu compare with the same time of the last day. Before, a day that had just begun
 *    was compared with a whole one, so every morning looked like «−20%».
 *  2 Tainas: «Meenuta köögile» sends a normal kitchen task to pizzerias that have not ordered yet, on an order day before 15:05.
 *  3 Aruanne → Veel aruandeid: the main number is on every row.
 *  4 Retseptid: «Pildista neid» shows four best sellers, the rest under a tap.
 *  5 Seaded → Andmed on the phone: one line per kind of data, a tap says how it is kept.
 *  6 Tainas on the computer: «Kes kui palju tellis» uses the whole width, two columns.
 * Nothing goes to peetripizza.ee or to a customer. Tasks use the existing store (owner-tasks-v1881.json).
 */
require_once __DIR__.'/os-kuupaevad-v205700.php';
function pp201800_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** (1) $days with the last day before $pto cut to the time of day of $now. Closed periods and days without hours stay whole. */
function pp201800_fair(array $days,string $pk,string $pto,DateTimeImmutable $now): array {
    if(!in_array($pk,['7','30','kuu'],true)&&!pp205700_fair($pk,$now))return $days; // v20.57 (247)
    $d=(new DateTimeImmutable($pto.' 12:00',$now->getTimezone()))->modify('-1 day')->format('Y-m-d');$x=$days[$d]??null;
    if(!is_array($x))return $days;
    $h=array_map('intval',(array)($x['h']??[]));$all=array_sum($h);if($all<=0)return $days;
    $hn=(int)$now->format('G');$so=0.0;foreach($h as $k=>$v)$so+=(int)$k<$hn?$v:((int)$k===$hn?$v*(int)$now->format('i')/60:0);
    $r=$so/$all;
    foreach(['n','m','mn','p','ps','pn'] as $k)if(isset($x[$k]))$x[$k]=(int)round($x[$k]*$r);
    foreach(['z','x'] as $k)if(is_array($x[$k]??null))$x[$k]=array_filter(array_map(static fn($q)=>(int)round((int)$q*$r),$x[$k]));
    $days[$d]=$x;return $days;
}

/** (2) */
function pp201800_dough_open(DateTimeImmutable $now): bool {return in_array((int)$now->format('N'),[1,3,5],true)&&$now->format('H:i')<'15:05';}
function pp201800_dough_text(DateTimeImmutable $now): string {
    $h=pp212800_dough($now->format('Y-m-d'));if($h!=='')return 'Täna, '.PP1861_WD[(int)$now->format('N')].' '.$now->format('j.n').', on '.$h.'. Küsige, kas tainast saab täna tellida.'; // v21.0.28
    return 'Tellige tainas täna, '.PP1861_WD[(int)$now->format('N')].' '.$now->format('j.n').', kuni 15:05.';
}
/** v20.25 (3), v20.95: the usual amount of this weekday from real orders; '' when there are fewer than two of them. */
function pp202500_advice(int $id,DateTimeImmutable $now): string {
    $O=pp19963_orders($now,1);$d=$now->format('Y-m-d');if(!$O||$O[0]['day']!==$d)return '';
    $wd=(int)$now->format('N');$x=pp209500_usual(pp209500_orders($id,$now),$wd,$d);
    return $x!==''?' Tavaliselt '.PP209500_ON[$wd].' '.$x.'. Lahuta see, mis külmkapis on.':'';
}
/** The amount may change during the day, so today's reminder is known by its first sentence. */
function pp202500_reminded(int $id,DateTimeImmutable $now,array $tasks): bool {
    $t=pp201800_dough_text($now);foreach($tasks as $x)if(is_array($x)&&str_starts_with((string)($x['t']??''),$t)&&array_map('intval',(array)($x['to']??[]))===[$id])return true;
    return false;
}
/** Of $ids the pizzerias we can see that have not ordered today. */
function pp201800_dough_missing(array $ids,DateTimeImmutable $now): array {
    if(!pp201800_dough_open($now))return [];$d=$now->format('Y-m-d');
    return array_values(array_filter(array_map('intval',$ids),static fn($id)=>pp19180_visible($id)&&empty(pp19180_ordered($id,[$d])[$d])));
}
function pp201800_dough_html(array $ids,DateTimeImmutable $now,string $csrf): string {
    $m=pp201800_dough_missing($ids,$now);if(!$m)return '';
    $tasks=pp1881m_tasks();$left=array_filter($m,static fn($id)=>!pp202500_reminded($id,$now,$tasks));
    if(!$left)return '<p class="rm18"><span class="wt13">Meenutus on köögis</span></p>';
    if($csrf==='')return ''; // v21.0.2: a manager only reads, the server would refuse the tap
    return '<form method="post" class="rm18"><input type="hidden" name="csrf" value="'.pp201800_e($csrf).'"><input type="hidden" name="action" value="dough-remind"><button type="submit">Meenuta köögile'.(count($left)>1?' ('.count($left).')':'').'</button></form>';
}
/** POST: the server itself decides who has not ordered. Returns the ok code. */
function pp201800_dough_post(array $ids,DateTimeImmutable $now): string {
    $n=0;foreach(pp201800_dough_missing($ids,$now) as $id)if(pp202500_reminded($id,$now,pp1881m_tasks())||pp1881m_task_add(pp201800_dough_text($now).pp202500_advice($id,$now),'',[$id]))$n++;return $n?'r70task':'';
}

/** (3) Main numbers of the reports that build their own html. */
function pp201800_hints(string $html,array $pts,DateTimeImmutable $now): array {
    $o=[];$sec=static fn(string $id):string=>preg_match('~<section[^>]* id="'.$id.'".*?</section>~s',$html,$m)?$m[0]:'';
    $txt=static fn(string $s):string=>trim(html_entity_decode(strip_tags($s),ENT_QUOTES,'UTF-8'));
    $f=$sec('tasu320');if($f!==''){if(preg_match('~<li class="tot">.*?<b class="s">(.*?)</b>~s',$f,$m)||(preg_match_all('~<b class="s">(.*?)</b>~s',$f,$a)===1&&$m=[0,$a[1][0]]))$o['tasu320']=$txt($m[1])==='—'?'':$txt($m[1]);}
    if(preg_match('~class="top480">Enim <b>(.*?)</b><span class="p480">(.*?)</span>~s',$sec('makseviis'),$m))$o['makseviis']=$txt($m[1]).' '.$txt($m[2]);
    if(preg_match('~class="g410"><b>(.*?)</b> lõiku~s',$sec('boonused410'),$m))$o['boonused410']=$txt($m[1]).' lõiku';
    $M=pp19320_months($pts,$now);if($M['months']){$k=(string)end($M['months']);if(empty($M['tot'][$k])&&count($M['months'])>1)$k=(string)prev($M['months']);$o['kuud320']=pp19320_mon($k).' '.pp1881_eur0((int)($M['tot'][$k]??0));}
    if(preg_match('~<table class="mx13"><thead><tr><th>Pitseeria</th><th>(.*?)</th>~s',$sec('pitsad41'),$m))$o['pitsad41']=$txt($m[1]);
    foreach(['makseviis','boonused410'] as $k)if(!isset($o[$k])&&str_contains($sec($k),'class="empty"'))$o[$k]='pole veel';
    return $o;
}

/** (4) The list of the photo box after $keep rows goes under a tap. */
function pp201800_fold(string $html,int $keep=4): string {
    $n=substr_count($html,'</li>');if($n<=$keep+1)return $html;
    $p=0;for($i=0;$i<$keep;$i++)$p=strpos($html,'</li>',$p)+5;
    $e=strrpos($html,'</ul>');
    return substr($html,0,$p).'</ul><details class="m13"><summary>Veel '.($n-$keep).'</summary><ul>'.substr($html,$p,$e-$p).'</ul></details>'.substr($html,$e+5);
}

/** (5) Phone copy of the table (CSS shows one of the two). */
function pp201800_data(array $rows): string {
    $e='pp201800_e';$o='<div class="ad18">';
    foreach(pp208000_groups($rows) as $g=>$R){$o.='<details class="fo78 gr80"><summary><span>'.PP208000_GROUPS[$g].' <small>'.count($R).'</small></span></summary>'; // v20.80 (1)
    foreach($R as [$n,$how,$why,$end])$o.='<details><summary><b>'.$e($n).'</b><span>'.$e($end).'</span></summary><p>'.$e($why).($why!==''?' ':'').'<em>Hoitakse: '.$e($how).'</em></p></details>';
    $o.='</details>';}
    return $o.'</div>';
}
