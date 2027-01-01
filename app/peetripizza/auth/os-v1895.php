<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.95 — Robinsoni OS «профессионально» (owner 14.12: красивые графики, компактнее текст, Kodulehel kinni/otsas и
 * Tainas ja pitsad компактнее, иконки, маленькие лого Peetri/Pappa, видно кто оценил и что, на Täna видно почему данные старые).
 * Line icons (inline SVG, page CSP forbids style=""), brand logo, compact blocks. No customer phone/address/email anywhere.
 */
const PP1895_ICONS=[
 'power'=>'<path d="M12 3.5v8"/><path d="M7 6.8a7.5 7.5 0 1 0 10 0"/>', // v21.0.75
 'cash'=>'<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9v.01M18 15v.01"/>',
 'chart'=>'<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
 'rank'=>'<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
 'x'=>'<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
 'shop'=>'<path d="M4 10h16l-1-5H5z"/><path d="M5 10v9h14v-9M10 19v-5h4v5"/>',
 'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'bag'=>'<path d="M6 8h12l-1 12H7z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
 'star'=>'<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
 'alert'=>'<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17v.01"/>',
 'chat'=>'<path d="M4 5h16v11H9l-5 4z"/>',
 'pizza'=>'<path d="M12 3l9 16H3z"/><circle cx="10" cy="13" r="1.2"/><circle cx="14" cy="15" r="1.2"/><circle cx="12" cy="9.5" r="1"/>',
 'dough'=>'<ellipse cx="12" cy="14" rx="8" ry="5"/><path d="M8 13c1-1 2-1 3 0M13 15c1-1 2-1 3 0"/>',
 'down'=>'<path d="M12 4v12M7 11l5 5 5-5M5 20h14"/>',
 'table'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M9 10v9"/>',
];
function pp1895_ico(string $k): string {
    $p=PP1895_ICONS[$k]??'';if($p==='')return '';
    return '<svg class="i95" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';
}
/** Small round brand logo (Peetri green, Pappa red), always shown so the brand is clear at a glance. */
function pp1895_brand(int $id): string {
    $b=pp1848_brand($id)==='pappa'?'pappa':'peetri';$n=$b==='pappa'?'Pappa Pizza':'Peetri Pizza';
    return '<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.$n.'" title="'.$n.'" width="20" height="20">';
}
/**
 * Why Täna may show old numbers: the kitchen tablet is the only source (it reads peetripizza.ee and sends totals).
 * Returns [[id, minutes since LIVE], …] for pizzerias whose tablet did send before but not in the last 15 min,
 * only while the pizzeria is open on the site (or hours unknown).
 */
function pp1895_stale(array $ids,array $pts,array $siteRows,int $now): array {
    $o=[];
    foreach($ids as $id){$p=$pts[$id]??null;if(!$p||!$p['devices'])continue;
        $r=$siteRows[(string)$id]??null;if($r&&!empty($r['closed']))continue;
        $open=$r?pp1847_today_hours((array)($r['hours']??[])):null;if($open==='suletud')continue;
        if($open!==null&&preg_match('/^(\d{1,2})(?::(\d{2}))?–(\d{1,2})(?::(\d{2}))?$/u',$open,$m)){
            $tz=new DateTimeZone('Europe/Tallinn');$t=new DateTimeImmutable('@'.$now);$t=$t->setTimezone($tz);$mins=(int)$t->format('G')*60+(int)$t->format('i');
            $a=(int)$m[1]*60+(int)($m[2]??0);$b=(int)$m[3]*60+(int)($m[4]??0);if($b<=$a)$b+=1440;
            if($mins<$a||$mins>$b)continue;}
        $age=$p['live_at']?$now-(int)$p['live_at']:null;
        if($age===null||$age>900)$o[]=[$id,$age];
    }
    return $o;
}
/** One review row: stars, first name, order number, pizzeria + brand, when; the customer's words; the three scores as chips. */
function pp1895_review(array $rv,callable $nameOf,DateTimeZone $tz): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $dt=new DateTimeImmutable($rv['d'].' 12:00',$tz);$tm=$rv['at']?(new DateTimeImmutable('@'.intdiv((int)$rv['at'],1000)))->setTimezone($tz)->format('H:i'):'';
    $avg=(float)$rv['avg'];$cls=$avg<3?'bad':($avg<4?'warn':'ok');$full=(int)round($avg);
    $o='<li class="rv95 '.$cls.'"><div class="rv95h"><span class="sc95">'.$e(number_format($avg,1,',','')).'<i aria-hidden="true">★</i></span>';
    $o.='<span class="st95" aria-hidden="true">'.str_repeat('★',$full).'<s>'.str_repeat('★',max(0,5-$full)).'</s></span>';
    $o.='<span class="who95"><b>'.(($rv['w']??'')!==''?$e($rv['w']):'Klient').'</b>'.($rv['n']!==''?' · #'.$e($rv['n']):'').'</span></div>';
    $o.='<div class="rv95m">'.pp1895_brand((int)$rv['id']).'<span>'.$e($nameOf((int)$rv['id'])).'</span><span>'.$e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n').($tm?' '.$tm:'')).'</span></div>';
    $o.=$rv['c']!==''?'<p class="rc95">„'.$e($rv['c']).'”</p>':''; // v19.4.1: no «only stars» sentence
    $ch='';foreach(['t'=>'Maitse','s'=>'Teenindus','p'=>'Tellimine'] as $k=>$l)if($rv[$k]!==null)$ch.='<span class="'.((float)$rv[$k]<4?'lo':'').'">'.$l.' <b>'.$e(number_format((float)$rv[$k],1,',','')).'</b></span>';
    return $o.($ch!==''?'<div class="ch95">'.$ch.'</div>':'').'</li>';
}
