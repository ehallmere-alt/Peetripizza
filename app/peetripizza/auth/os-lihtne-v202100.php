<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.21 — Robinsoni OS, pack 14 of owner 24.12 («Улучшаем дизайн и функционал админки пока не скажу стоп»).
 *  1 Tervis: a pizzeria where everything works is one row, the details open by tap. A problem stays a full card on top.
 *  2 Kuu aruanne on the phone: the days by weeks instead of 30 rows. Paper and computer keep the full table.
 *  3 Pitseeriad → «Pühad»: a holiday on a dough day → «Meenuta köökidele», an ordinary Ülesanded task per kitchen.
 *  4 Bränd on the phone: logos and colours half as tall. 5 Aasta: buttons in one row; Frantsiis: tiles of one height.
 *  6 Aruanne on the computer: «Miks käive muutus» in two columns; Suur ekraan shows no pizzas before the first order.
 * Nothing is sent to the site. No customer data.
 */
function pp202100_e($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** (2) $days: 'Y-m-d' => ['n'=>orders,'m'=>cents]; $list: the days of the report in order; $notes: day notes. */
function pp202100_weeks(array $list,array $days,array $notes,DateTimeZone $tz): string {
    $e='pp202100_e';$W=[];foreach($list as $d){$dt=new DateTimeImmutable($d.' 12:00',$tz);$W[$dt->format('o-W')][$d]=$dt;}
    if(!$W)return '';
    $sum=static fn(array $w,string $k):int=>array_sum(array_map(static fn($d)=>(int)($days[$d][$k]??0),array_keys($w)));
    $mx=max(1,...array_map(static fn($w)=>$sum($w,'m'),array_values($W)));$o='<div class="wk21">';
    foreach($W as $w){$a=reset($w);$b=end($w);$m=$sum($w,'m');
        $o.='<details><summary><b>'.$a->format('j.n').($a==$b?'':'–'.$b->format('j.n')).'</b>'.pp1861_hbar($m*100/$mx).'<span>'.($m>0?$e(pp1881_eur0($m)):'—').'</span><i class="chev81" aria-hidden="true"></i></summary><ul>';
        foreach($w as $d=>$dt){$n=(int)($days[$d]['n']??0);
            $o.='<li'.($n?'':' class="empty"').'><b>'.PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n').(isset($notes[$d])&&$notes[$d]!==''?'<small>'.$e($notes[$d]).'</small>':'').'</b><em>'.$n.' tell.</em><span>'.($n?$e(pp1861_eur((int)$days[$d]['m'])):'—').'</span></li>';}
        $o.='</ul></details>';}
    return $o.'</div>';
}

/** (3) The next holiday on a dough day and the last order day before it that is not a holiday itself; null when that moment has passed. */
function pp202100_holiday(DateTimeImmutable $now): ?array {
    $y=(int)$now->format('Y');$H=pp201000_holidays($y)+pp201000_holidays($y+1);$today=$now->format('Y-m-d');$to=$now->modify('+14 days')->format('Y-m-d');ksort($H);
    $dough=static fn(DateTimeImmutable $d):bool=>in_array((int)$d->format('N'),[1,3,5],true);
    foreach($H as $k=>[$name,$off]){if(!$off||$k<=$today||$k>$to)continue;$d=new DateTimeImmutable($k.' 12:00',$now->getTimezone());if(!$dough($d))continue;
        $p=$d->modify('-1 day');while(!$dough($p)||!empty($H[$p->format('Y-m-d')][1]))$p=$p->modify('-1 day');
        if($now->format('Y-m-d H:i')<$p->format('Y-m-d').' 15:05')return ['day'=>$d,'name'=>$name,'order'=>$p];}
    return null;
}
function pp202100_holiday_text(array $h): string {
    return pp201000_day($h['day']).' on '.$h['name'].' ja tainapäev. Küsi, kas taigen tuleb. Kui ei tule, telli rohkem '.pp201000_day($h['order']).' enne 15:05.';
}
/** The same kitchens as in Tainas: those whose dough orders we can see. */
function pp202100_kitchens(array $ids): array {return array_values(array_filter(array_map('intval',$ids),static fn($id)=>pp19180_visible($id)));}
function pp202100_holiday_html(array $ids,DateTimeImmutable $now,string $csrf): string {
    $h=pp202100_holiday($now);$K=pp202100_kitchens($ids);if(!$h||!$K)return '';
    $t=pp202100_holiday_text($h);$tasks=pp1881m_tasks();$left=array_filter($K,static fn($id)=>pp201300_task_state($t,$id,$tasks)==='');
    return '<div class="ph21"><p>'.pp202100_e($t).'</p>'.($left
        ?($csrf===''?'':'<form method="post"><input type="hidden" name="csrf" value="'.pp202100_e($csrf).'"><input type="hidden" name="action" value="holiday-remind"><button type="submit">Meenuta köökidele ('.count($left).')</button></form>') // v21.0.2: a manager only reads
        :'<span class="wt13">Meenutus on köögis</span>').'</div>';
}
/** POST: the text and the kitchens are chosen here, the browser sends nothing but the tap. */
function pp202100_holiday_post(array $ids,DateTimeImmutable $now): string {
    $h=pp202100_holiday($now);if(!$h)return '';$n=0;$t=pp202100_holiday_text($h);
    foreach(pp202100_kitchens($ids) as $id)if(pp201300_task_once($t,$id))$n++;
    return $n?'r70task':'';
}
