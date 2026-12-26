<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.49 — owner 26.12, three more prints in Kampaaniad → Trükised:
 *  159 Meie top 3: the three pizzas this pizzeria sold most last month, a poster and a part of a screen programme.
 *  162 Aitäh!: how many pizzas the pizzeria baked, for the end of the year or a birthday.
 *  165 Retseptid seinale: A3 for the kitchen wall, every pizza of the menu with its photo and grams, toppings in the order of the recipe.
 *      The site names the sauce last, so the sheet does not say «top to bottom»: the owner sets the order in Retseptid.
 * Only our own numbers and recipes. Nothing is saved, nothing is sent; what the owner writes for the poster is only in the address of the page.
 */
const PP204900_KUU=[1=>'jaanuari','veebruari','märtsi','aprilli','mai','juuni','juuli','augusti','septembri','oktoobri','novembri','detsembri'];
const PP204900_PAAR=['ohuke'=>['Õhuke',[0,1]],'paks'=>['Paks',[2,3]],'pere'=>['Pere',[4,5]]]; // places in PP19251_SIZES
const PP204900_LEHT=24; // recipes on one A3

/* ---------------- 159 ---------------- */

/** The first three of last month; a pizzeria with fewer than 14 working days in it: the last 30 days. $menu = pizzas of its site, [] = the site is silent.
 *  null = too little sold. ['l'=>[[name, toppings, file of the cut-out photo, menu line|null] × 3], 'k'=>'Novembri lemmikud']. */
function pp204900_top3(int $id,string $brand,array $menu,DateTimeImmutable $now): ?array {
    $on=[];foreach($menu as $p)if(empty($p['hh']))$on[pp203000_key((string)$p['n'])]=$p;
    $by=[];foreach(pp203700_pizzas($brand) as $n=>$p){$k=pp203000_key((string)$n);if(!$on||isset($on[$k]))$by[$k]=[(string)$n,pp203700_tops((array)$p[1]),(string)$p[2],$on[$k]??null];}
    $days=(array)(pp1847_point($id)['days']??[]);$a=$now->modify('first day of last month');$t=$now->format('Y-m-d');
    foreach([[$a->format('Y-m-d'),$now->format('Y-m-01'),14,mb_convert_case(PP204900_KUU[(int)$a->format('n')],MB_CASE_TITLE,'UTF-8').' lemmikud'],[$now->modify('-30 days')->format('Y-m-d'),$t,7,'Viimase 30 päeva lemmikud']] as [$from,$to,$min,$txt]){
        $S=pp1861_sum($days,$from,$to);if(count(array_filter($S['days'],static fn($d)=>$d['n']>0))<$min)continue;
        $z=[];foreach($S['z'] as $n=>$q){$k=pp203000_key((string)$n);if(isset($by[$k])&&$q>0)$z[$k]=($z[$k]??0)+(int)$q;}
        arsort($z);if(count($z)>=3)return ['l'=>array_map(static fn($k)=>$by[$k],array_slice(array_keys($z),0,3)),'k'=>$txt];}
    return null;
}
function pp204900_top_sheet(array $P,?array $T): string {
    if(!$T)return '';$e='pp203400_e';$o='<article class="sh34 to49 '.$P['br'].'34"><div class="tp49"><header>'.pp204500_logo($P['br']).'<div><h2>Meie top 3</h2><p>'.$T['k'].'</p></div></header><ol>';
    foreach($T['l'] as $i=>$p)$o.='<li><img src="../assets/reklaam-v203700/'.$e($p[2]).'.webp" alt=""><i>'.($i+1).'</i><div><b>'.$e($p[0]).'</b>'.($p[1]!==''?'<p>'.$e($p[1]).'</p>':'').'</div></li>';
    return $o.'</ol><footer><b>'.$e($P['name']).'</b><b>'.$P['site'].'</b></footer></div></article>';
}
/** The same three on a screen, with the price of the site. Old browsers: only plain tags and classes. */
function pp204900_top_slide(array $P,int $id,DateTimeImmutable $now): string {
    $e='pp203800_e';$T=$P['d']?pp204900_top3($id,$P['br'],$P['d']['pizzas'],$now):null;if(!$T)return '';
    $o='<section class="ht t3"><header><img src="'.pp203800_pic($P['logo']).'" alt=""><h1>Meie top 3</h1></header><ul>';
    foreach($T['l'] as $i=>$p)$o.='<li><i>'.($i+1).'</i><img src="assets/reklaam-v203700/'.$e($p[2]).'.webp" alt=""><b>'.$e($p[0]).'</b><p>'.$e($p[1]).'</p><strong>'.pp203400_eur($p[3]['c']??null).'</strong></li>';
    return $o.'</ul><footer>'.$T['k'].'<span>Hind on väikseima suuruse hind</span></footer></section>';
}

/* ---------------- 162 ---------------- */

/** What the address says, only correct values. */
function pp204900_thanks_args(int $id,array $g,DateTimeImmutable $now): array {
    $s=static fn(string $k):string=>is_string($g[$k]??null)?$g[$k]:'';$days=(array)(pp1847_point($id)['days']??[]);$Y=pp201100_years([['days'=>$days]]);
    $def=(int)$now->format('n')===1&&in_array((int)$now->format('Y')-1,$Y,true)?(int)$now->format('Y')-1:(int)$now->format('Y');if(!in_array($def,$Y,true))$Y[]=$def;rsort($Y);
    $y=$s('aeg')==='koik'?'koik':(in_array((int)$s('aeg'),$Y,true)?(int)$s('aeg'):$def);$n=preg_replace('/\D/','',$s('arv'))??'';
    return ['p'=>in_array($s('puhul'),['aasta','synna'],true)?$s('puhul'):'','v'=>max(0,min(99,(int)$s('saab'))),'y'=>$y,'Y'=>$Y,'arv'=>strlen($n)<9?(int)$n:0,'days'=>$days];
}
/** [number as it stands on the poster, words before, word after] or null when there is nothing to say. */
function pp204900_thanks_num(array $a,DateTimeImmutable $now): ?array {
    $all=$a['y']==='koik';$from=$all?'0000':$a['y'].'-01-01';$to=$all?'9999':((int)$a['y']+1).'-01-01';$this_=!$all&&(int)$a['y']===(int)$now->format('Y');
    $when=$all?'Oleme teile küpsetanud':($this_?'Sel aastal küpsetasime teile':$a['y'].'. aastal küpsetasime teile');
    if($a['arv']>0)return [pp202800_n($a['arv']),$when,$a['arv']===1?'pitsa':'pitsat'];
    $S=pp1861_sum($a['days'],$from,$to);$n=(int)$S['p'];if($n<1)return null;
    $D=array_keys(array_filter($S['days'],static fn($d)=>$d['n']>0));sort($D);$f=new DateTimeImmutable((string)$D[0]);
    if($all||$f->format('m-d')>'01-07'){$d=$f->format('j').'. '.PP204900_KUU[(int)$f->format('n')].'st'.($all||!$this_?' '.$f->format('Y'):'');$when='Alates '.$d.' küpsetasime teile';} // OS does not know the days before
    return $n>=1000?['Üle '.pp202800_n(intdiv($n-1,100)*100),$when,'pitsa']:[(string)$n,$when,$n===1?'pitsa':'pitsat'];
}
function pp204900_thanks_sheet(int $id,array $P,array $a,DateTimeImmutable $now): string {
    $N=pp204900_thanks_num($a,$now);if(!$N)return '';$e='pp203400_e';$T=pp204900_top3($id,$P['br'],(array)($P['d']['pizzas']??[]),$now);
    $pic=$T['l'][0][2]??'';if($pic==='')foreach(['Pepperoni','Margherita'] as $x)if($pic==='')$pic=(string)(pp203700_pizzas($P['br'])[$x][2]??'');
    $top=$a['p']==='aasta'?'Head uut aastat!':($a['p']==='synna'?($a['v']>0?'Saame '.$a['v'].'-aastaseks!':'Meil on sünnipäev!'):'');
    return '<article class="sh34 th49 '.$P['br'].'34"><div class="ta49">'.pp204500_logo($P['br']).($top!==''?'<h3>'.$top.'</h3>':'').'<h2>Aitäh!</h2><p>'.$N[1].'</p><strong'.(mb_strlen($N[0],'UTF-8')>8?' class="l49"':'').'>'.$N[0].'</strong><p>'.$N[2].'</p><small>'.$e($P['name']).'</small>'.($pic!==''?'<img class="pz49" src="../assets/reklaam-v203700/'.$e($pic).'.webp" alt="">':'').'</div></article>';
}
function pp204900_thanks_form(int $id,array $a): string {
    $o='<form method="get" action="#valik64" class="sf43"><input type="hidden" name="v" value="trykised"><input type="hidden" name="osa" value="aitah"><input type="hidden" name="id" value="'.$id.'"><label>Puhul<select name="puhul" id="puhul49">';
    foreach([''=>'Lihtsalt aitäh','aasta'=>'Uus aasta','synna'=>'Pitseeria sünnipäev'] as $k=>$n)$o.='<option value="'.$k.'"'.($k===$a['p']?' selected':'').'>'.$n.'</option>';
    $o.='</select></label><label id="pv49"'.($a['p']==='synna'?'':' hidden').'>Saab aastaseks<input name="saab" inputmode="numeric" maxlength="2" value="'.($a['v']?:'').'"></label><label>Aeg<select name="aeg">';
    foreach($a['Y'] as $y)$o.='<option value="'.$y.'"'.($y===$a['y']?' selected':'').'>'.$y.'</option>';
    return $o.'<option value="koik"'.($a['y']==='koik'?' selected':'').'>Kogu aeg</option></select></label><label>Oma arv<input name="arv" inputmode="numeric" maxlength="11" placeholder="Arvutab OS" value="'.($a['arv']?:'').'"></label><button type="submit" class="sec34">Näita</button></form>';
}

/* ---------------- 165 ---------------- */

/** Recipes of the pizzas on the menu of this pizzeria (the site is silent: all of the brand). ['g'=>with grams, 'n'=>only the toppings, 'x'=>nothing written: names]. */
function pp204900_recipes(string $brand,array $menu): array {
    $on=[];foreach($menu as $p)if(empty($p['hh']))$on[pp203000_key((string)$p['n'])]=true;$o=['g'=>[],'n'=>[],'x'=>[]];$seen=[];$all=array_filter(pp19251_for_brands(pp19251_all(),[$brand]),static fn($r)=>empty($r['demo']));
    uasort($all,static fn($a,$b)=>[count(pp19251_used_sizes($b))>0,strcoll($a['name'],$b['name'])]<=>[count(pp19251_used_sizes($a))>0,0]); // two recipes of one name: the one with grams
    foreach($all as $id=>$r){$k=pp203000_key($r['name']);if(($on&&!isset($on[$k]))||isset($seen[$k]))continue;$seen[$k]=true;
        if(!$r['rows'])$o['x'][]=$r['name'];else $o[pp19251_used_sizes($r)?'g':'n'][(string)$id]=$r;}
    foreach(['g','n'] as $k)uasort($o[$k],static fn($a,$b)=>strcasecmp($a['name'],$b['name']));
    if($on)foreach($menu as $p)if(empty($p['hh'])&&!isset($seen[pp203000_key((string)$p['n'])]))$o['x'][]=(string)$p['n'];
    return $o;
}
/** Crusts that have grams. */
function pp204900_pairs(array $list): array {
    $u=[];foreach($list as $r)foreach(pp19251_used_sizes($r) as $i)$u[$i]=true;return array_keys(array_filter(PP204900_PAAR,static fn($p)=>isset($u[$p[1][0]])||isset($u[$p[1][1]])));
}
/** $line = an empty place gets a line to write on by hand. */
function pp204900_wall(array $list,string $pair,bool $line,array $P,DateTimeImmutable $now): string {
    $e='pp203400_e';$sz=PP204900_PAAR[$pair][1];$n=count($list);if(!$n)return '';$pages=(int)ceil($n/PP204900_LEHT);$o='';$i=0;
    foreach(array_chunk($list,(int)ceil($n/$pages),true) as $L){$i++;$c=count($L)>12?4:3;$rows=(int)ceil(count($L)/$c);$room=min(92,(373-4*($rows-1))/$rows)-26.5; // mm for the toppings of one card
        $o.='<article class="sh34 rs49 '.$P['br'].'34"><div class="rw49"><header>'.pp204500_logo($P['br']).'<h2>Retseptid</h2><p>'.PP204900_PAAR[$pair][0].' põhi, grammid'.($pages>1?'<br>Leht '.$i.' / '.$pages:'').'</p></header><div class="gd49 c'.$c.' r'.$rows.'">';
        foreach($L as $id=>$r){$k=count($r['rows']);
            $o.='<section class="y'.max(6,min(18,(int)floor($room/max(1,min(12,$k))/.4))).'"><header>'.($r['photo']!==''?'<img src="'.pp204100_small(pp20500_src((string)$id,$r)).'" alt="">':'').'<h3>'.$e($r['name']).'</h3></header><table><thead><tr><th></th><th>'.PP19251_SIZES[$sz[0]].'</th><th>'.PP19251_SIZES[$sz[1]].'</th></tr></thead><tbody>';
            foreach(array_slice($r['rows'],0,12) as $x){$o.='<tr><th'.(mb_strlen($x['i'],'UTF-8')>16?' class="q49"':'').'>'.$e($x['i']).'</th>';foreach($sz as $s){$v=(string)($x['g'][$s]??'');$o.='<td>'.($v!==''?$e($v):($line?'<u></u>':'—')).'</td>';}$o.='</tr>';}
            $o.='</tbody></table>'.($k>12?'<p>ja veel '.($k-12).'</p>':'').($r['bake']!==''?'<p>'.$e($r['bake']).'</p>':'').'</section>';}
        $o.='</div><footer>'.$e($P['name']).' · '.$now->format('j.m.Y').' · Kui retsept muutub, prindi uus leht.</footer></div></article>';}
    return $o;
}
/** [controls, sheets, hint, ready]. $q = link of the page. */
function pp204900_wall_page(array $P,array $g,bool $boss,callable $q,DateTimeImmutable $now): array {
    $R=pp204900_recipes($P['br'],(array)($P['d']['pizzas']??[]));$a=count($R['g']);$b=$a+count($R['n']);$line=($g['joon']??'')==='1';$pairs=$line?array_keys(PP204900_PAAR):pp204900_pairs($R['g']);
    $s=is_string($g['pohi']??null)&&in_array($g['pohi'],$pairs,true)?$g['pohi']:($pairs[0]??'ohuke');$j=$line?'1':'';$e='pp203400_e';
    $o='<nav class="seg34 two34" aria-label="Sisu"><a href="'.$q(['pohi'=>$s]).'"'.($line?'':' aria-current="true"').'>Grammidega ('.$a.')</a><a href="'.$q(['joon'=>'1','pohi'=>$s]).'"'.($line?' aria-current="true"':'').'>Kõik, tühi koht on joon ('.$b.')</a></nav>';
    if(count($pairs)>1){$o.='<nav class="seg34 two34" aria-label="Põhi">';foreach($pairs as $k)$o.='<a href="'.$q(['joon'=>$j,'pohi'=>$k]).'"'.($k===$s?' aria-current="true"':'').'>'.PP204900_PAAR[$k][0].'</a>';$o.='</nav>';}
    $L=$line?$R['g']+$R['n']:array_filter($R['g'],static fn($r)=>array_intersect(PP204900_PAAR[$s][1],pp19251_used_sizes($r))!==[]);
    if($line)uasort($L,static fn($x,$y)=>strcasecmp($x['name'],$y['name']));$W=pp204900_wall($L,$s,$line,$P,$now);
    $miss=$line?count($R['x']):$b-count($L)+count($R['x']);
    $t='A3, köögi seinale. Koostis, selle järjekord ja grammid on samad mis Retseptides.'.($miss?' Lehel pole '.$miss.' pitsat: '.($line?'koostis':'grammid').' puudub'.($line?' ('.$e(implode(', ',array_slice($R['x'],0,6))).($miss>6?' …':'').')':'').'.':'').($boss&&$b>$a?' <a href="?v=grammid">Lisa grammid</a>.':'');
    if($W==='')$W='<section class="panel wide"><p class="empty">'.($b?'Ühelgi selle menüü pitsal pole veel gramme. Vali „Kõik, tühi koht on joon”: siis saab köök need lehele kirjutada.':'Selle pitseeria retsepte pole veel.').'</p></section>';
    return [$o,$W,$t,$L!==[]];
}
