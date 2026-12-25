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
        'kampaaniad'=>'<path d="M4 10v4h3l8 4V6l-8 4z"/><path d="M18.5 9.5a3.5 3.5 0 0 1 0 5M7 14l1.5 5"/>',
        'tooted'=>'<path d="M12 21 3.5 6.5C8.5 4 15.5 4 20.5 6.5z"/><circle cx="10" cy="10" r="1.2"/><circle cx="14" cy="11" r="1.2"/><circle cx="12" cy="15" r="1.2"/>',
        'tainas'=>'<ellipse cx="12" cy="13" rx="8.5" ry="6"/><path d="M8 12c1-1 2-1 3 0M13 14c1-1 2-1 3 0"/>',
        'pitseeriad'=>'<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'frantsiis'=>'<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>'][$k]??'';
    return $p===''?'':'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$p.'</svg>';
}
/** (7) Pitseeriad: how many, how many work now ($s of pp19590_stats), how many need a look (opens Tervis). */
function pp202800_summary(int $all,array $s,int $warn): string {
    $o='<ul class="kt28"><li><b>'.$all.'</b><span>'.($all===1?'pitseeria':'pitseeriat').'</span></li>';
    if($s['all']>0)$o.='<li><b>'.(int)$s['ok'].' / '.(int)$s['all'].'</b><span>töötab praegu</span></li>';
    if($warn>0)$o.='<li class="w28"><a href="?v=tervis"><b>'.$warn.'</b><span>'.($warn===1?'vajab':'vajavad').' pilku</span></a></li>';
    elseif($s['all']>0)$o.='<li class="ok28"><b>✓</b><span>kõik korras</span></li>';
    return $o.'</ul>';
}
