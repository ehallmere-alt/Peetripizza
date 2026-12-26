<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.50 (owner 26.12, item 158) — «Mida ma võtaksin?» in the menu behind the QR on a table (m.php).
 * Three questions, one tap each, plain links: no script, no cookie, nothing is stored or counted. The answers are digits in the address (v=0…).
 * The pizza is picked by the toppings of this pizzeria's own menu. A pizza with a topping we do not know is never called «without meat».
 */
const PP205000_T=[
 'et'=>['al'=>'Allergeenid','go'=>'Ei tea, mida võtta?','go2'=>'Kolm küsimust ja pakume pitsa','q'=>['Mida pitsale?','Kas tuline sobib?','Mida rohkem?'],'o'=>[['Liha','Kana','Kala või krevetid','Ilma lihata'],['Jah','Pigem mitte'],['Juustu','Rohelist ja tomatit','Magusat, näiteks ananassi']],
  'r'=>'Proovi seda','near'=>'Täpselt sellist menüüs pole, see on kõige lähem.','why'=>'Sobib, sest peal on','also'=>'Või need','re'=>'Vasta uuesti','menu'=>'Kogu menüü','back'=>'Tagasi','none'=>'Sellist pitsat siin menüüs pole. Vasta teisiti või vaata kogu menüüd.'],
 'ru'=>['al'=>'Аллергены','go'=>'Не знаешь, что взять?','go2'=>'Три вопроса, и мы предложим пиццу','q'=>['Что на пицце?','Острое подойдёт?','Чего побольше?'],'o'=>[['Мясо','Курица','Рыба или креветки','Без мяса'],['Да','Лучше нет'],['Сыра','Зелени и томатов','Сладкого, например ананаса']],
  'r'=>'Попробуй эту','near'=>'Точно такой в меню нет, эта ближе всего.','why'=>'Подходит, потому что на ней','also'=>'Или эти','re'=>'Ответить заново','menu'=>'Всё меню','back'=>'Назад','none'=>'Такой пиццы в этом меню нет. Ответь по-другому или посмотри всё меню.'],
 'en'=>['al'=>'Allergens','go'=>'Not sure what to take?','go2'=>'Three questions and we suggest a pizza','q'=>['What on the pizza?','Is spicy fine?','More of what?'],'o'=>[['Meat','Chicken','Fish or shrimps','No meat'],['Yes','Rather not'],['Cheese','Greens and tomato','Something sweet, like pineapple']],
  'r'=>'Try this one','near'=>'There is no exact match on the menu, this is the closest.','why'=>'It fits, because it has','also'=>'Or these','re'=>'Answer again','menu'=>'Whole menu','back'=>'Back','none'=>'There is no such pizza on this menu. Answer differently or see the whole menu.']];
const PP205000_HOT='/jalape|tšilli|chilli|sriracha|chipotle|buffalo|vürtsika/u';
const PP205000_TASTE=['/mozzarella|parmesan|sinihallitus|kitsejuust|feta|cheddar|gouda|edam|tilsit|forte|manchego|kreemjuust|creme bonjour|suitsujuust|burgeri juust/u','/rukola|tomat(?!ikaste)|salat|spinat|basiilik(?!ukaste)|brokoli|petersell|artišokk|roheline sibul/u','/ananass|virsik|mesi|mais|barbeque|bbq/u'];

/** 0 meat, 1 chicken, 2 fish, 3 no meat, null = we can not tell. */
function pp205000_kind(array $t): ?int {
    $s=implode(', ',$t);
    if(preg_match('/tuunikala|krevet|lõhe|makra|kala(?!mata)|anšoovis/u',$s))return 2;
    if(preg_match('/kana/u',$s))return 1;
    if(preg_match('/liha|sink|peekon|pepperoni|salaami|kebab|prosciutto|vorst|chorizo|rostbiif/u',$s))return 0;
    foreach($t as $x)if(!isset(PP203900_WORD[$x]))return null;
    return 3;
}
/** Toppings in small letters, null = a pizza we never suggest (half and half, own choice, free toppings, kids' meal). */
function pp205000_toppings(array $p): ?array {
    $t=array_values(array_unique(array_map(static fn($x)=>trim(mb_strtolower((string)$x,'UTF-8')),(array)($p['t']??[]))));
    return !empty($p['hh'])||!empty($p['free'])||!$t||in_array('kingitus',$t,true)||preg_match('/^(pool|oma|fantaasia)\b/iu',(string)$p['n'])?null:$t;
}
function pp205000_hot(array $p,array $t): bool {return preg_grep(PP205000_HOT,$t)||in_array('Terav',(array)($p['l']??[]),true);}
/** «Spicy is fine» does not ask for spicy: it only lets those in and prefers them. [exact match?, [[name, toppings, price, big photo, matching toppings],…]] best first, at most three. */
function pp205000_pick(array $pizzas,string $br,string $l,array $a): array {
    $o=[];
    foreach(array_values($pizzas) as $i=>$p){
        $t=pp205000_toppings($p);if($t===null||pp205000_kind($t)!==$a[0])continue;
        $h=preg_grep(PP205000_HOT,$t);$hot=pp205000_hot($p,$t);if($hot&&$a[1]===1)continue;
        $m=preg_grep(PP205000_TASTE[$a[2]],$t);$why=[...array_values($a[1]===0?$h:[]),...array_values($m)];
        $o[]=[min(3,count($m))*2+($hot?1:0),-$i,(bool)$m,$p,array_unique($why)];
    }
    usort($o,static fn($x,$y)=>[$y[0],$y[1]]<=>[$x[0],$x[1]]);
    return [(bool)($o[0][2]??false),array_map(static fn($x)=>[(string)$x[3]['n'],pp203900_list((array)$x[3]['t'],$l),$x[3]['c'],str_replace('../assets/','assets/',pp203800_photo((string)$x[3]['n'],$br)),mb_strtolower(pp203900_list($x[4],$l),'UTF-8')],array_slice($o,0,3))];
}
/** The answers from the address: null = the menu, [] = first question, … */
function pp205000_answers(string $v): ?array {return preg_match('/^0([1-4])?((?<=[1-4])[12])?((?<=.[1-4][12])[1-3])?$/D',$v)?array_map(static fn($x)=>(int)$x-1,array_slice(str_split($v),1)):null;}
/** The whole block of m.php; $url makes a link with other answers ('' = the menu). */
function pp205000_html(array $P,string $l,array $a,callable $url): string {
    $T=PP205000_T[$l];$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$n=count($a);$v='0'.implode('',array_map(static fn($x)=>$x+1,$a));
    // confirmed allergens are the same as in the menu itself
    $al=[];foreach((array)($P['s'][0][1]??[]) as $x)if(!empty($x[4]))$al[$x[0]]='<p class="al">'.$e(PP205000_T[$l]['al'].': '.implode(', ',$x[4])).'</p>';
    $row=static fn(array $p):string=>'<li'.($p[3]===''?' class="np"':'').'>'.($p[3]!==''?'<img src="'.$e($p[3]).'" alt="" width="96" height="96">':'').'<div><h3>'.$e($p[0]).'</h3><p>'.$e($p[1]).'</p>'.($al[$p[0]]??'').'</div><strong>'.$e(pp203400_eur($p[2])).'</strong></li>';
    if($n<3){
        $o='<section class="ab50"><p class="st50">'.($n+1).' / 3</p><h2>'.$e($T['q'][$n]).'</h2>';
        foreach($T['o'][$n] as $i=>$x)$o.='<a class="va50" href="'.$e($url($v.($i+1))).'">'.$e($x).'</a>';
        return $o.'<p><a class="ta50" href="'.$e($url($n?substr($v,0,-1):'')).'">'.$e($n?$T['back']:$T['menu']).'</a></p></section>';
    }
    [$ok,$L]=pp205000_pick((array)$P['d']['pizzas'],(string)$P['br'],$l,$a);
    $end='<p class="lo50"><a class="ta50" href="'.$e($url('0')).'">'.$e($T['re']).'</a><a class="ta50" href="'.$e($url('')).'">'.$e($T['menu']).'</a></p></section>';
    if(!$L)return '<section class="ab50"><h2>'.$e($T['none']).'</h2>'.$end;
    $p=array_shift($L);
    $o='<section class="ab50"><p class="st50">'.$e($T['r']).'</p><div class="so50">'.($p[3]!==''?'<img src="'.$e($p[3]).'" alt="" width="320" height="320">':'').'<div><h2>'.$e($p[0]).'</h2><strong>'.$e(pp203400_eur($p[2])).'</strong><p>'.$e($p[1]).'</p>'.($al[$p[0]]??'').'<p class="mi50">'.$e($ok?$T['why'].' '.$p[4].'.':$T['near']).'</p></div></div>';
    if($L)$o.='<h3 class="ka50">'.$e($T['also']).'</h3><ul>'.implode('',array_map($row,$L)).'</ul>';
    return $o.$end;
}
