<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.39 — three more prints in Kampaaniad → Trükised (owner 25.12 picked 93, 96, 99 from «36 идей, пункты 79–114»):
 *  93 Lahtiolekuajad: hours for the door in three languages. The week comes from the site, holidays the owner fills in here.
 *  96 Raskaraamat: a pizza to colour, things to find and count; the second sheet is an empty pizza. Line drawings only.
 *  99 Lauakaart: four cards with a QR → m.php, the menu of this pizzeria in three languages without an app.
 * Kept: private_data/os-ajad-v203900.json {id:{'2027-01-01':'kinni'|'11:00–18:00'}}, private_data/os-laud-v203900.json {'c':{code:id},'d':{id:{day:n}}}.
 */
require_once __DIR__.'/os-tolge-v203900.php';
const PP203900_HOURS='os-ajad-v203900.json';
const PP203900_TABLE='os-laud-v203900.json';

function pp203900_holidays(DateTimeImmutable $now): array {
    $a=$now->format('Y-m-d');$b=$now->modify('+130 days')->format('Y-m-d');$y=(int)$now->format('Y');
    $H=array_filter(pp201000_holidays($y)+pp201000_holidays($y+1),static fn($k)=>$k>=$a&&$k<=$b,ARRAY_FILTER_USE_KEY);ksort($H);return array_slice($H,0,8,true);
}
function pp203900_special(int $id): array {$x=pp1881m_read(PP203900_HOURS)[(string)$id]??[];return is_array($x)?$x:[];}
/** POST «tr-ajad» (owner only). */
function pp203900_hours_save(array $p,array $scope,DateTimeImmutable $now): string {
    $id=(int)($p['id']??0);if(!in_array($id,$scope,true))return '';$to=empty($p['koik'])?[$id]:$scope;$new=[];
    $t=static fn(mixed $x):string=>is_string($x)&&preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$x)?$x:'';$bad=[]; // v21.0.53: a holiday with half a time keeps what it had
    foreach(pp203900_holidays($now) as $d=>$_){$m=$p['m'][$d]??'';$a=$t($p['a'][$d]??'');$b=$t($p['b'][$d]??'');
        if($m==='kinni')$new[$d]='kinni';elseif($m==='lahti'){if($a===''||$b===''||$a===$b)$bad[]=$d;else $new[$d]=$a.'–'.$b;}}
    $ok=pp19950_update(PP203900_HOURS,static function(array $j)use($to,$new,$bad):array{foreach($to as $i){$x=$new;foreach($bad as $d)if(isset($j[(string)$i][$d]))$x[$d]=$j[(string)$i][$d];$j[(string)$i]=$x;}return $j;});
    return 'v=trykised&osa=ajad&id='.$id.'&ok39='.(!$ok?'viga':($bad?'aeg':'1'));
}
function pp203900_hours_sheet(int $id,array $P,DateTimeImmutable $now): string {
    $e='pp203400_e';try{$h=(array)(pp1847_site_rows()['rows'][(string)$id]['hours']??[]);}catch(Throwable){$h=[];}if(!$h)$h=pp19320_hours($id);
    $W=pp203900_week(pp1881m_week_hours($h));if(!$W)return '';
    $shut=['Kinni','Закрыто','Closed'];$val=static fn(string $x):string=>$x==='kinni'?'<strong class="k39">'.$shut[0].'<small>'.$shut[1].' · '.$shut[2].'</small></strong>':'<strong>'.$e($x).'</strong>';
    $o='<article class="sh34 aj39 '.$P['br'].'34"><header><img src="'.$P['logo'].'" alt="'.$P['brand'].'"><p>'.$e($P['name']).'</p></header><h2>Lahtiolekuajad<small>Часы работы · Opening hours</small></h2><ul class="w39">';
    foreach($W as [$a,$b,$x])$o.='<li><div><b>'.pp203900_days($a,$b,'et').'</b><small>'.pp203900_days($a,$b,'ru').' · '.pp203900_days($a,$b,'en').'</small></div>'.$val($x).'</li>';
    $o.='</ul>';$S=array_filter(pp203900_special($id),static fn($k)=>$k>=$now->format('Y-m-d'),ARRAY_FILTER_USE_KEY);ksort($S);$H=pp203900_holidays($now);$li='';
    foreach($S as $d=>$x){$n=$H[$d][0]??'';if($n==='')continue;$q=new DateTimeImmutable($d);$t=PP203900_HOLIDAY[$n]??['',''];
        $li.='<li><b>'.$q->format('j.m').'</b><div>'.$e(mb_strtoupper(mb_substr($n,0,1,'UTF-8'),'UTF-8').mb_substr($n,1,null,'UTF-8')).'<small>'.$e(implode(' · ',array_filter($t))).'</small></div>'.$val((string)$x).'</li>';}
    if($li!=='')$o.='<h3>Pühad<small>Праздники · Holidays</small></h3><ul class="p39">'.$li.'</ul>';
    return $o.'<footer><b>'.$e(implode(' · ',array_filter([$P['phone'],$P['site']]))).'</b></footer></article>';
}
function pp203900_hours_form(int $id,string $csrf,DateTimeImmutable $now,int $count): string {
    $e='pp203400_e';$S=pp203900_special($id);
    $o='<details class="af39"'.($S?'':' open').'><summary>Pühade ajad</summary><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="tr-ajad"><input type="hidden" name="id" value="'.$id.'"><ul>';
    foreach(pp203900_holidays($now) as $d=>[$n,$_]){$v=(string)($S[$d]??'');$on=$v===''?'':($v==='kinni'?'kinni':'lahti');[$a,$b]=$on==='lahti'?array_pad(explode('–',$v,2),2,''):['',''];$dt=(new DateTimeImmutable($d))->format('j.m.Y');
        $o.='<li><div><b>'.$dt.'</b><span>'.$e($n).'</span></div><label><span>Lehel</span><select name="m['.$d.']">';foreach([''=>'Ei näita','kinni'=>'Kinni','lahti'=>'Lahti'] as $k=>$t)$o.='<option value="'.$k.'"'.($k===$on?' selected':'').'>'.$t.'</option>';
        $o.='</select></label><label><span>Alates</span><input type="time" name="a['.$d.']" value="'.$e($a).'" aria-label="'.$dt.' alates"></label><label><span>Kuni</span><input type="time" name="b['.$d.']" value="'.$e($b).'" aria-label="'.$dt.' kuni"></label></li>';}
    return $o.'</ul><p class="hint30">Need ajad on trükisel ja QR-koodiga menüüs. Kodulehel ja köögis ei muutu midagi.</p>'.($count>1?'<label class="ck39"><input type="checkbox" name="koik" value="1">Pane samad pühade ajad kõigile pitseeriatele</label>':'').'<button type="submit" class="btn30">Salvesta</button></form></details>';
}

/* ---------------- 96: colouring ---------------- */

/** Line drawings, about 20 units wide, centre 0,0: [name et, ru, en, how many, svg]. */
const PP203900_DRAW=[
    'salaami'=>['Salaami','Салями','Salami',6,'<circle r="10"/><circle cx="-3.5" cy="-3" r="1.6"/><circle cx="4" cy="-2" r="1.3"/><circle cx="0" cy="4.5" r="1.7"/>'],
    'seen'=>['Seen','Грибы','Mushroom',5,'<path d="M-10 1C-10-7-5-10 0-10S10-7 10 1C8 3 5 2 3.5 1.5V8C2 10-2 10-3.5 8V1.5C-5 2-8 3-10 1Z"/><path d="M-3.5 1.5C-1.5 2.5 1.5 2.5 3.5 1.5"/>'],
    'oliiv'=>['Oliiv','Оливки','Olive',8,'<circle r="6"/><circle r="2.4"/>'],
    'paprika'=>['Paprika','Перец','Pepper',4,'<path d="M-11 5C-10-6-4-9 0-5 4-9 10-6 11 5 9 7 7 6 6.5 4 6-2 3-3 0 0-3-3-6-2-6.5 4-7 6-9 7-11 5Z"/>'],
    'ananass'=>['Ananass','Ананас','Pineapple',5,'<path d="M-10 6C-6 10 6 10 10 6L4-7C2-9-2-9-4-7Z"/><path d="M-6 7.5-2-8M0 9V-8.4M6 7.5 2-8"/>'],
    'tomat'=>['Tomat','Помидор','Tomato',3,'<circle r="10"/><circle r="7.6"/><path d="M0-6C2.5-4 2.5-2 0-1-2.5-2-2.5-4 0-6ZM5.5 3C3 4 1.4 2.8 1 .4 3.4-.4 5-.2 5.5 3ZM-5.5 3C-3 4-1.4 2.8-1 .4-3.4-.4-5-.2-5.5 3Z"/>'],
    'leht'=>['Basiilik','Базилик','Basil',7,'<path d="M0 10C-8 4-7-5 0-10 7-5 8 4 0 10ZM0 10V-6M0 2-4-1M0 2 4-1M0-2-3-4.5M0-2 3-4.5"/>'],
];
/** The same drawing on every print: positions come from a fixed row of numbers. */
function pp203900_draw_pizza(bool $empty): string {
    $o='<svg class="vz39" viewBox="-112 -112 224 224" role="img" aria-label="Pitsa värvimiseks"><circle r="108"/><path d="';
    for($i=0;$i<=72;$i++){$a=deg2rad($i*5);$r=95+1.6*sin(11*$a)+1.2*cos(5*$a);$o.=($i?'L':'M').round($r*cos($a),1).' '.round($r*sin($a),1);}
    $o.='Z"/>';if($empty)return $o.'</svg>';
    $s=20261225;$rnd=static function()use(&$s):float{$s=($s*1103515245+12345)&0x7fffffff;return $s/0x7fffffff;};$at=[];$need=[];
    foreach(PP203900_DRAW as $k=>$d)for($i=0;$i<$d[3];$i++)$need[]=$k;usort($need,static fn($a,$b)=>($a==='oliiv')<=>($b==='oliiv'));
    foreach($need as $k){$r=$k==='oliiv'?6.4:10.6;
        for($t=0;$t<20000;$t++){$a=$rnd()*2*M_PI;$q=sqrt($rnd())*(91-$r);$x=$q*cos($a);$y=$q*sin($a);$ok=true;foreach($at as [$X,$Y,$R])if(hypot($x-$X,$y-$Y)<$r+$R+.6){$ok=false;break;}
            if($ok){$at[]=[$x,$y,$r];$o.='<g class="d39" transform="translate('.round($x,1).' '.round($y,1).') rotate('.(int)($rnd()*360).')">'.PP203900_DRAW[$k][4].'</g>';break;}}}
    return $o.'</svg>';
}
function pp203900_colour(bool $empty,string $br): string {
    $logo='../assets/reel-v1883/'.($br==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png');
    $T=$empty?['Joonista oma pitsa','Нарисуй свою пиццу · Draw your own pizza']:['Värvi pitsa','Раскрась пиццу · Colour the pizza'];
    $o='<article class="sh34 vr39 '.$br.'34"><header><h2>'.$T[0].'<small>'.$T[1].'</small></h2><img src="'.$logo.'" alt=""></header>'.pp203900_draw_pizza($empty);
    if($empty)$o.='<div class="fi39"><p>Minu pitsa nimi<small>Название моей пиццы · The name of my pizza</small></p><i></i><p>Pitsa peal on<small>На пицце · On my pizza</small></p><i></i></div>';
    else{$o.='<div class="fi39"><p>Leia ja loe kokku<small>Найди и посчитай · Find and count</small></p><ul>';
        foreach(PP203900_DRAW as $d)$o.='<li><svg viewBox="-13 -13 26 26" aria-hidden="true">'.$d[4].'</svg><i></i><b>'.$d[0].'</b><small>'.$d[1].'<br>'.$d[2].'</small></li>';
        $o.='</ul></div>';}
    return $o.'<footer><span>Nimi · Имя · Name</span><i></i><span>Vanus · Возраст · Age</span><i class="s39"></i>'.($empty?'':'<em>'.implode(', ',array_map(static fn($d)=>$d[0].' '.$d[3],PP203900_DRAW)).'</em>').'</footer></article>';
}

/* ---------------- 99: the menu behind a QR ---------------- */

/** Code of the cards of one pizzeria: made once, cards on the tables stay good. */
function pp203900_code(int $id): string {
    if($id<1)return '';$f=static fn(array $j):string=>(string)(array_search($id,array_map('intval',(array)($j['c']??[])),true)?:'');
    $c=$f(pp1881m_read(PP203900_TABLE));if($c!=='')return $c;
    pp19950_update(PP203900_TABLE,static function(array $j)use($id,$f):?array{if($f($j)!=='')return null;$j['c']['m'.bin2hex(random_bytes(5))]=$id;return $j;});
    return $f(pp1881m_read(PP203900_TABLE));
}
function pp203900_place(string $c): int {return preg_match('/^m[a-f0-9]{10}$/D',$c)?(int)(pp1881m_read(PP203900_TABLE)['c'][$c]??0):0;}
/** One opening of the menu, a number per day; robots and link previews are not people. */
function pp203900_open(int $id,string $ua,string $day): void {
    if($ua===''||preg_match('/bot|crawl|spider|preview|facebookexternalhit|facebot|whatsapp|telegram|slack|curl|wget|python|headless/i',$ua))return;
    pp19950_update(PP203900_TABLE,static function(array $j)use($id,$day):?array{$D=(array)($j['d'][(string)$id]??[]);$n=(int)($D[$day]??0);if($n>=5000)return null;$D[$day]=$n+1;ksort($D);$j['d'][(string)$id]=array_slice($D,-400,null,true);return $j;});
}
function pp203900_opens(int $id,string $from): int {$n=0;foreach((array)(pp1881m_read(PP203900_TABLE)['d'][(string)$id]??[]) as $d=>$x)if((string)$d>=$from)$n+=(int)$x;return $n;}
function pp203900_cards(int $id): string {
    $c=pp203900_code($id);$base=pp1929_base_url();if($c===''||$base==='')return '';$pp=pp1848_brand($id)==='pappa';
    $x='<div class="lk39"><img src="../assets/reel-v1883/'.($pp?'pappa-logo.jpg':'peetri-logo-green.png').'" alt=""><h2>Menüü<small>Меню · Menu</small></h2><div class="q34">'.pp1865_qr_svg($base.'/m.php?c='.$c,'QR: menüü').'</div><p>Ava telefoni kaameraga<small>Открой камерой телефона · Scan with your phone</small></p></div>';
    return '<article class="sh34 la39 '.($pp?'pappa':'peetri').'34">'.str_repeat($x,4).'</article>';
}
/** Everything m.php shows. Beer and wine stay out, as on every print. */
function pp203900_menu(int $id,string $l,int $now): array {
    $names=[];foreach(pp1815_locations() as $x)$names[(int)$x['id']]=(string)$x['name'];foreach(pp_locations() as $x)$names[(int)$x['id']]=(string)$x['name'];foreach(pp1847_overrides()['names'] as $i=>$n)$names[(int)$i]=(string)$n;
    $P=pp203400_place_data($id,static fn(int $i):string=>$names[$i]??'',$now);$src=static fn(string $s):string=>str_replace('../assets/','assets/',pp204100_small($s));$al=[];
    foreach(pp19251_all() as $r)if(!empty($r['alok'])&&in_array($r['brand'],['koik',$P['br']],true))$al[pp203000_key($r['name'])]=(array)($r['al']??[]);
    $S=[];if($P['d']){$i=['ru'=>0,'en'=>1][$l]??null;$L=[];
        foreach($P['d']['pizzas'] as $p){$k=pp203000_key((string)$p['n']);$a=isset($al[$k])?array_map(static fn($x)=>$i===null?mb_strtolower((string)(PP203000_AL[$x][0]??$x),'UTF-8'):(PP203900_AL[$x][$i]??$x),$al[$k]):null;
            $L[]=[(string)$p['n'],!empty($p['hh'])?['et'=>'Kaks pitsat, üks kummalegi poolele','ru'=>'Две пиццы, по одной на половину','en'=>'Two pizzas, one on each half'][$l]:pp203900_list((array)$p['t'],$l),$p['c'],$src(pp203800_photo((string)$p['n'],$P['br'])),$a];}
        if($L)$S[]=[['et'=>'Pitsad','ru'=>'Пицца','en'=>'Pizza'][$l],$L];
        $L=[];foreach((array)($P['d']['combos']??[]) as $x)if($x['c']!==null&&!pp203400_alcohol((string)$x['n'].' '.implode(' ',(array)$x['t'])))$L[]=[(string)$x['n'],implode(', ',(array)$x['t']),$x['c'],'',null];
        if($L)$S[]=[['et'=>'Kombod','ru'=>'Комбо','en'=>'Combos'][$l],$L];
        foreach((array)$P['d']['groups'] as $g){$L=[];foreach($g['items'] as $x)if(!pp203400_alcohol((string)$x['n'],(string)$g['n']))$L[]=[(string)$x['n'],is_string($x['t']??null)?$x['t']:'',$x['c'],$src(pp203000_photo((string)$x['n'],[$P['br']])),null];if($L)$S[]=[pp203900_group((string)$g['n'],$l),$L];}}
    try{$h=(array)(pp1847_site_rows()['rows'][(string)$id]['hours']??[]);}catch(Throwable){$h=[];}
    return $P+['s'=>$S,'h'=>pp203900_week(pp1881m_week_hours($h?:pp19320_hours($id)))];
}
