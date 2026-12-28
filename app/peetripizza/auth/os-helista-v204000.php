<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.64 — Robinsoni OS, pack 19 (owner 24.12 «Улучшаем … пока не скажу стоп», 25.12 «реально открыта ли точка»).
 *  1 Täna: a phone button in the row of every pizzeria. One pizzeria: the same button with the word.
 *  2 Tervis: a problem card shows the problem, the good parts are one line, and the phone.
 * The phone is the one of the kitchen from Seaded, otherwise the last public one of the site. Read only, nothing is sent.
 */
function pp204000_phone(int $id): string {
    static $own=null,$site=null,$last=null;
    $own??=pp1970_phones();$site??=(array)(pp1847_site_rows()['rows']??[]);
    $p=(string)($own[$id]??'');if($p==='')$p=(string)($site[(string)$id]['phone']??'');
    if($p===''){$last??=pp1847_json(pp211800_tel_file())??[];$p=(string)($last[(string)$id]??'');} // 21.0.18: the site is silent, the number is the same
    return pp1970_tel($p);
}
/** «Helista» or '' when no phone is known. */
function pp204000_tel(int $id,string $name=''): string {
    $t=pp204000_phone($id);if($t==='')return '';
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    return '<a class="tel40" href="tel:'.$e($t).'"'.($name!==''?' aria-label="Helista: '.$e($name).'"':'').'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3.5 9 3l1.6 4.3-2 1.3a11 11 0 0 0 6.8 6.8l1.3-2L21 15l-.5 2.4A2.5 2.5 0 0 1 18 19.5 15.5 15.5 0 0 1 4.5 6a2.5 2.5 0 0 1 2.1-2.5z"/></svg>Helista</a>';
}
/** Täna: a small phone button in the row of every pizzeria with a known number (21.0.18, owner 28.12 «Телефоны то появляются то исчезают»:
 *  it used to follow the state of the pizzeria, and the list refreshes every 20 s). */
function pp204000_row(int $id,string $name): string {
    return str_replace(['class="tel40"','</svg>Helista'],['class="tel40 ic40"','</svg>'],pp204000_tel($id,$name));
}
