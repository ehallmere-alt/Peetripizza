<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.45 (item 279, k8n 30.12) — «Lastele» in the menu behind the QR (m.php, v=laps): one tap leaves simple pizzas without anything spicy.
 * Children's meals of the site come first, then pizzas: nothing spicy, at most two toppings besides sauce and cheese, none with a strong taste.
 * A topping we do not know = the pizza is not shown. No allergen promises. A plain link: no script, no cookie, nothing is counted.
 */
const PP214500_T=['et'=>['Lastele','Lihtsad pitsad, midagi teravat pole','Lasteeined','Lihtsad pitsad','Midagi teravat peal pole ja lisandeid on vähe.','Kogu menüü'],
 'ru'=>['Детям','Простые пиццы, ничего острого','Детские блюда','Простые пиццы','Ничего острого, начинок немного.','Всё меню'],
 'en'=>['For kids','Simple pizzas, nothing spicy','Kids’ meals','Simple pizzas','Nothing spicy and only a few toppings.','Whole menu']];
const PP214500_STRONG='/oliiv|sinihallitus|kitsejuust|sibul|küüslauk|kappar|trühvli|chorizo|anšoovis|artišokk|rukola|soolaseen|hapukurk|marineeritud/u';
const PP214500_BASE='/^(juust|mozzarella( juust)?|kaste|tomatikaste|valge kaste|oregano)$/u';

function pp214500_simple(array $p): bool {
    $t=pp205000_toppings($p);if($t===null||pp205000_kind($t)===null||pp205000_hot($p,$t)||preg_grep(PP214500_STRONG,$t))return false;
    foreach($t as $x)if(!isset(PP203900_WORD[$x]))return false;
    return count(preg_grep(PP214500_BASE,$t,PREG_GREP_INVERT))<=2;
}
/** [children's meals, simple pizzas] as rows of pp203900_menu(). */
function pp214500_rows(array $P): array {
    $ok=[];$meal=[];
    foreach((array)($P['d']['pizzas']??[]) as $p){$n=(string)$p['n'];
        if(in_array('kingitus',array_map(static fn($x)=>mb_strtolower(trim((string)$x),'UTF-8'),(array)($p['t']??[])),true))$meal[$n]=true;elseif(pp214500_simple($p))$ok[$n]=true;}
    $kids=$pz=[];
    foreach((array)($P['s'][0][1]??[]) as $r){if(isset($meal[$r[0]]))$kids[]=$r;elseif(isset($ok[$r[0]]))$pz[]=$r;}
    foreach((array)($P['d']['groups']??[]) as $g)if(preg_match('/^laste/iu',(string)$g['n']))foreach($g['items'] as $x)foreach((array)$P['s'] as [,$L])foreach($L as $r)if($r[0]===(string)$x['n']&&!in_array($r,$kids,true))$kids[]=$r;
    return [$kids,$pz];
}
/** The button above the menu, '' when there is no simple pizza. */
function pp214500_button(array $P,string $l,string $href): string {
    if(!pp214500_rows($P)[1])return '';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$T=PP214500_T[$l];
    return '<a class="ei50 la45" href="'.$e($href).'"><b>'.$e($T[0]).'</b><span>'.$e($T[1]).'</span></a>';
}
/** The page; $row draws one line of the menu. */
function pp214500_html(array $P,string $l,callable $row,string $menu): string {
    [$k,$z]=pp214500_rows($P);$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$T=PP214500_T[$l];$o='';
    if($k)$o.='<section><h2>'.$e($T[2]).'</h2><ul>'.implode('',array_map($row,$k)).'</ul></section>';
    if($z)$o.='<section><h2>'.$e($T[3]).'</h2><p class="hi45">'.$e($T[4]).'</p><ul>'.implode('',array_map($row,$z)).'</ul></section>';
    return $o.'<p class="lo50"><a class="ta50" href="'.$e($menu).'">'.$e($T[5]).'</a></p>';
}
