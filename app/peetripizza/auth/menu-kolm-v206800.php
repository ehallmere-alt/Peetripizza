<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.68 (owner 26.12, item 278) — «Kolm pitsat seltskonnale» in the menu behind the QR (m.php).
 * One pizza with meat, one spicy, one with vegetables, all from the menu of this pizzeria: in each kind the one it sold most in 30 days.
 * No own prices or discounts: the sum is the three prices of the site. Not all three there → nothing is shown.
 */
const PP206800_T=['et'=>['Kolm pitsat seltskonnale','Lihaga','Vürtsikas','Köögiviljadega','Kokku alates'],'ru'=>['Три пиццы на компанию','С мясом','Острая','С овощами','Вместе от'],'en'=>['Three pizzas for a group','With meat','Spicy','With vegetables','Together from']];
const PP206800_VEG='/paprika|seen|šampinjon|sibul|oliiv|mais|kurk|baklažaan|suvikõrvits/u';

/** [meat, spicy, vegetables] as rows of the site menu, or [] when one of them is missing. */
function pp206800_pick(int $id,array $pizzas,string $br,DateTimeImmutable $now): array {
    $o=[null,null,null];
    foreach(pp203800_hits($id,$pizzas,$br,$now,PHP_INT_MAX) as $p){
        $t=pp205000_toppings($p);if($t===null)continue;$k=pp205000_kind($t);if($k===null)continue; // an unknown topping: we can not say what it is
        if(pp205000_hot($p,$t))$i=1;elseif($k===0)$i=0;elseif($k===3&&(preg_grep(PP205000_TASTE[1],$t)||preg_grep(PP206800_VEG,$t)))$i=2;else continue;
        $o[$i]??=$p;
    }
    return in_array(null,$o,true)?[]:$o;
}
function pp206800_html(int $id,array $P,string $l,DateTimeImmutable $now): string {
    $L=pp206800_pick($id,(array)$P['d']['pizzas'],(string)$P['br'],$now);if(!$L)return '';
    $T=PP206800_T[$l];$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$o='';
    foreach($L as $i=>$p)$o.='<li><img src="'.$e(str_replace('../assets/','assets/',pp204100_small(pp203800_photo((string)$p['n'],(string)$P['br'])))).'" alt="" width="200" height="200" loading="lazy"><small>'.$e($T[$i+1]).'</small><h3>'.$e((string)$p['n']).'</h3><strong>'.$e(pp203400_eur($p['c'])).'</strong></li>';
    return '<section class="ko68"><h2>'.$e($T[0]).'</h2><ul>'.$o.'</ul><p>'.$e($T[4]).' <b>'.$e(pp203400_eur(array_sum(array_column($L,'c')))).'</b></p></section>';
}
