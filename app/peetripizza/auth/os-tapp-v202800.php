<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.28 — Robinsoni OS, pack 18 of owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп».
 *  1 Narrow phone (360 px): «Kui palju tellida» shows both days, Aruanne whole pizza names and «Parim päev».  2 The five sub-tabs fit without sliding.
 *  3 Pizzeria and pizza names in lists are as tall to tap as a finger.
 *  4 One drink the site calls by two English names is one Estonian line everywhere; thousands are written alike in Kuu and Tooted.
 *  5 Pühad: today says «täna», the advice about dough is written once.  6 Tainas: when they ordered has its own line.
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
