<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.27 — Robinsoni OS: public holidays are not usual days. The same weekday a week ago is Christmas for New Year's Day and
 * New Year's Eve for the Thursday after it, so the forecast and ▲▼ said nonsense then.
 *  1 No forecast when today or the day it is compared with is a holiday; one line under the chart says which.
 *  2 Longer periods with holidays in them: one line with the days on both sides.
 *  3 «Mitu inimest köögis», «Vaikseim päev» and «4 nädala keskm.» are counted without holidays.
 *  4 The same line goes into «Päeva kokkuvõte» and the Monday letter.
 *  v21.0.28: a public holiday that is an order day (E, K, R). The dough order days move then (owner 27.12), nobody knows where to, so the OS says
 *  «küsi» and never «täna saab tellida»; the usual order of a weekday is counted without holidays.
 * The holidays come only from pp201000_holidays(). Reads nothing else, stores and sends nothing.
 */
/** Name of the holiday on this day (Y-m-d), '' on a usual day. */
function pp212700_name(string $d): string {
    static $H=[];$y=(int)substr($d,0,4);$H[$y]??=pp201000_holidays($y);return (string)($H[$y][$d][0]??'');
}
/** Days of an analytics file (or any [Y-m-d => …]) without the holidays. */
function pp212700_usual(array $days): array {return array_filter($days,static fn($d)=>pp212700_name((string)$d)==='',ARRAY_FILTER_USE_KEY);}
/** «Täna on uusaasta, eelmine R oli esimene jõulupüha.» or ''. $when = Täna | Eile, $cmp = '' when nothing is compared. */
function pp212700_day(string $d,string $b,string $when='Täna',string $cmp=''): string {
    $x=pp212700_name($d);$y=$cmp!==''?pp212700_name($b):'';if($x===''&&$y==='')return '';
    $o=$x!==''?$when.($when==='Täna'?' on ':' oli ').$x:'';
    if($y!=='')$o.=($o!==''?', ':'').($o!==''?mb_strtolower(mb_substr($cmp,0,1)).mb_substr($cmp,1):$cmp).' oli '.$y;
    return $o.'.';
}
/** Holidays in [from, to) as «31.12, 1.1». */
function pp212700_list(string $from,string $to): string {
    $o=[];for($d=new DateTimeImmutable($from.' 12:00');$d->format('Y-m-d')<$to&&count($o)<20;$d=$d->modify('+1 day'))if(pp212700_name($d->format('Y-m-d'))!=='')$o[]=$d->format('j.n');
    return implode(', ',$o);
}
/** Two periods [a, b) and [c, d) of up to two months: «Pühad: 31.12, 1.1. Võrdluses: 24.12, 25.12.» or ''. */
function pp212700_period(string $a,string $b,string $c,string $d): string {
    if($a===''||$c===''||$a>=$b||$c>=$d||(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days>62||(new DateTimeImmutable($c))->diff(new DateTimeImmutable($d))->days>62)return '';
    $x=pp212700_list($a,$b);$y=pp212700_list($c,$d);if($x===''&&$y==='')return '';
    return trim(($x!==''?'Pühad: '.$x.'. ':'').($y!==''?'Võrreldavas ajas pühad: '.$y.'.':'Võrreldavas ajas pühi polnud.'));
}
/** The line on the page. */
function pp212700_html(string $t): string {return $t===''?'':'<span class="ph127">'.htmlspecialchars($t,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</span>';}
/** v21.0.28: name of the holiday when a dough order day (E, K, R) is a day off, '' otherwise. */
function pp212800_dough(string $d): string {
    $t=new DateTimeImmutable($d.' 12:00');$h=pp201000_holidays((int)$t->format('Y'))[$d]??null;
    return $h&&$h[1]&&in_array((int)$t->format('N'),[1,3,5],true)?(string)$h[0]:'';
}
