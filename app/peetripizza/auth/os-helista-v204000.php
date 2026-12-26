<?php
declare(strict_types=1);
/**
 * Peetri Pizza v20.46 — Robinsoni OS, pack 19 (owner 24.12 «Улучшаем … пока не скажу стоп», 25.12 «реально открыта ли точка»).
 *  1 Täna: «Helista ja küsi» lists the pizzerias OS is not sure about, with the reason and the phone. One pizzeria: the same button.
 *  2 Tervis: a problem card shows the problem, the good parts are one line, and the phone.
 * The phone is the one of the kitchen from Seaded, otherwise the public one of the site. Read only, nothing is sent.
 */
function pp204000_phone(int $id): string {
    static $own=null,$site=null;
    $own??=pp1970_phones();$site??=(array)(pp1847_site_rows()['rows']??[]);
    $p=(string)($own[$id]??'');if($p==='')$p=(string)($site[(string)$id]['phone']??'');
    return pp1970_tel($p);
}
/** «Helista» or '' when no phone is known. */
function pp204000_tel(int $id,string $name=''): string {
    $t=pp204000_phone($id);if($t==='')return '';
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    return '<a class="tel40" href="tel:'.$e($t).'"'.($name!==''?' aria-label="Helista: '.$e($name).'"':'').'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3.5 9 3l1.6 4.3-2 1.3a11 11 0 0 0 6.8 6.8l1.3-2L21 15l-.5 2.4A2.5 2.5 0 0 1 18 19.5 15.5 15.5 0 0 1 4.5 6a2.5 2.5 0 0 1 2.1-2.5z"/></svg>Helista</a>';
}
/** Täna, under «4 lahti · 1 kinni · 22 pole kindel». A silent site (nothing known about anybody) is no reason to call everybody. */
function pp204000_calls(array $states,callable $nameOf,callable $chip): string {
    $n=pp202900_count($states);if($n['q']===count($states))return '';
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');$l='';$c=0;
    foreach($states as $id=>$s){if(!in_array($s['k'],['m','q'],true))continue;$c++;$nm=(string)$nameOf((int)$id);$t=pp204000_tel((int)$id,$nm);
        $l.='<li>'.$chip((int)$id).'<span><b>'.$e($nm).'</b><small>'.$e($s['t']).'</small></span>'.($t!==''?$t:'<em>telefoni pole</em>').'</li>';}
    return $c?'<details class="call40" id="call40"><summary>Helista ja küsi <b>'.$c.'</b></summary><ul>'.$l.'</ul></details>':'';
}
