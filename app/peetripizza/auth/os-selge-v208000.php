<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.80 — Robinsoni OS, pack 23: settings and pages that said too much at once (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»).
 *  1 Seaded → Andmed: 39 rows in five groups.   2 Hinnad on the phone: photo, name, price; what is on the pizza on a tap.
 *  3 Kampaania: no headings over empty places, one hint instead of three, big sums without cents.
 *  4 Kaebuste seaded: a row per part with its state, only what is missing or was just saved is open.
 *  5 Raske olukord: a picture for every card.   6 Aruanne on the phone: the arrow stays in the row of its pizza (CSS).
 * Nothing is stored or sent here.
 */

/** (1) Group of a row of pp19710_data_rows(). A new row finds its group by its words, otherwise it is «Menüü, reklaam ja seaded». */
const PP208000_GROUPS=['klient'=>'Kliendid ja tellimused','parool'=>'Paroolid ja sisselogimised','partner'=>'Partnerid ja töötajad','muu'=>'Menüü, reklaam ja seaded','logi'=>'Logid ja varukoopiad'];
function pp208000_group(array $row): string {
    [$n,$how]=$row;
    if(preg_match('/^Logid|varukoop/ui',$n))return 'logi';
    if(preg_match('/parool|sisselogimi|võtmed|tahvli QR/ui',$n)||$how==='ainult räsi')return 'parool';
    if(preg_match('/klien|kaebus|tellimuste|hinne|hinded|^karbi/ui',$n))return 'klient';
    if(preg_match('/frantsiis|partner|üleandmi|eksam|standardite/ui',$n))return 'partner';
    return 'muu';
}
/** group key => rows, in the order of PP208000_GROUPS, without empty ones */
function pp208000_groups(array $rows): array {
    $o=array_fill_keys(array_keys(PP208000_GROUPS),[]);foreach($rows as $r)$o[pp208000_group($r)][]=$r;return array_filter($o);
}

/** (3) From 1000 € without cents. */
function pp208000_eur(int $cents): string {return abs($cents)>=100000?number_format($cents/100,0,',',' ').' €':pp1861_eur($cents);}
/** (3) What the owner can still add to see more, in one line. $qr: the poster has no code yet. */
function pp208000_hint(bool $goods,bool $cost,bool $qr): string {
    $w=$goods&&$cost?'müüdud tükke ja kasumit, vali „Muuda” all toode ja pitsa':($goods?'müüdud tükke, vali „Muuda” all toode':($cost?'kasumit, vali „Muuda” all pitsa, mille omahinnaga arvutada':''));
    $o=($w!==''?'Et näha '.$w.'. ':'').($qr?'QR-kood hakkab lugema, kui avad plakati ja prindid selle.':'');
    return $o===''?'':'<p class="hint95">'.trim($o).'</p>';
}

/** (4) Part of Kaebuste seaded: name and state on the row. */
function pp208000_part(string $name,string $state,bool $warn,bool $open,string $body): string {
    return '<details class="fo78 ks80"'.($open?' open':'').'><summary><h2>'.$name.'</h2><small'.($warn?' class="w78"':'').'>'.htmlspecialchars($state,ENT_QUOTES).'</small></summary><div class="in80">'.$body.'</div></details>';
}

/** (5) Pictures of the cards of Raske olukord. */
const PP208000_RASKE=[
    'segi'=>'<path d="M4 7h12l-3-3M20 17H8l3 3"/>','ootab'=>'<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
    'kukkus'=>'<path d="M5 9c4-3 10-3 14 0l-7 9z"/><path d="M10 11v.1M13.5 10.500v.1M4 21h16"/>','kuller'=>'<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.7"/><circle cx="17" cy="17.5" r="1.7"/>',
    'allergia'=>'<path d="M12 4 21 20H3z"/><path d="M12 10v4.500M12 17v.1"/>',
];
function pp208000_raske(string $k): string {
    $p=PP208000_RASKE[$k]??PP208000_RASKE['allergia'];
    return '<i class="ic76"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$p.'</svg></i>';
}
