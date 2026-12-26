<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.45 — owner 26.12, two more prints in Kampaaniad → Trükised:
 *  128 Pitser: «Suletud köögis», 24 labels of 70 × 37 mm that go over the edge of the box.   132 Uksesilt: a sign for the door in three languages.
 * The time on the sign is only in the address of the page, nothing is saved. A file for a print shop (127): assets/os-trykikoda-v204500.js.
 */
const PP204500_SILT=['tagasi'=>['Kohe tagasi','Скоро вернёмся','Back soon'],'suletud'=>['Täna suletud','Сегодня закрыто','Closed today'],'koogis'=>['Köök avaneb kell','Кухня откроется в','Kitchen opens at']];
/** The groups of the page: heading => kinds. */
const PP204500_GRUPP=['Menüü'=>['menuu','voldik','laud','suur'],'Plakatid'=>['top3','aitah','boonus'],'Uksele'=>['silt','ajad'],'Karbile'=>['pitser','kleebis'],'Kööki'=>['retseptid','kalender'],'Muu'=>['varvi']];

function pp204500_logo(string $br): string {return '<img src="../assets/reel-v1883/'.($br==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png').'" alt="">';}
function pp204500_seal(int $id): string {
    $br=pp1848_brand($id);$t=pp1883_phone((string)(pp1883_site_contacts()[(string)$id]['phone']??''));
    $x='<div class="pt43"><div>'.pp204500_logo($br).'<p><b>Suletud köögis</b><span>Закрыто на кухне<br>Sealed in our kitchen</span><small>Kleebis katki?'.($t!==''?' Helista <i>'.pp203400_e($t).'</i>':' Anna meile teada').'</small></p></div></div>';
    return '<article class="sh34 ps43 '.$br.'34">'.str_repeat($x,24).'</article>';
}
/** What the address says, only correct values: [kind, time, day]. */
function pp204500_sign_args(array $g): array {
    $s=static fn(string $k):string=>is_string($g[$k]??null)?$g[$k]:'';$k=isset(PP204500_SILT[$s('silt')])?$s('silt'):'tagasi';
    return [$k,preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$s('kell'))?$s('kell'):'',$k==='suletud'&&pp19950_date_ok($s('paev'))?$s('paev'):''];
}
function pp204500_sign(int $id,array $g): string {
    [$k,$t,$d]=pp204500_sign_args($g);[$a,$ru,$en]=PP204500_SILT[$k];$br=pp1848_brand($id);$line='<i class="ln43" aria-hidden="true"></i>';
    $o='<article class="sh34 si43 '.$br.'34"><div class="sg43">'.pp204500_logo($br).'<h2>'.$a.'</h2><p>'.$ru.' · '.$en.'</p>';
    if($k!=='suletud')$o.='<strong>'.($t!==''?$t:$line).'</strong>';
    else{$x=trim(($d!==''?(new DateTimeImmutable($d))->format('j.m'):'').($t!==''?' '.$t:''));$o.='<strong class="av43"><small>Avame · Откроемся · We open</small>'.($x!==''?$x:$line).'</strong>';}
    return $o.'</div></article>';
}
function pp204500_sign_form(int $id,array $g): string {
    [$k,$t,$d]=pp204500_sign_args($g);$o='<form method="get" action="#valik64" class="sf43"><input type="hidden" name="v" value="trykised"><input type="hidden" name="osa" value="silt"><input type="hidden" name="id" value="'.$id.'"><label>Silt<select name="silt" id="silt43">';
    foreach(PP204500_SILT as $x=>[$n])$o.='<option value="'.$x.'"'.($x===$k?' selected':'').'>'.$n.'</option>';
    return $o.'</select></label><label id="pv43"'.($k==='suletud'?'':' hidden').'>Avame, kuupäev<input type="date" name="paev" value="'.$d.'"></label><label>Kell<input type="time" name="kell" value="'.$t.'"></label><button type="submit" class="sec34">Näita</button></form>';
}
