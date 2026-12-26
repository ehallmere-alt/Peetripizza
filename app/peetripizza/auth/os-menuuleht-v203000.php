<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.30 — Robinsoni OS «Menüü» (owner 25.12 picked from the six packs: pack 1 all; 19, 21, 22 of pack 4).
 *  1 A main tab «Menüü»: Tooted, Retseptid, Kampaaniad, Hinnad. Kaebused opens from the bell (auth/os-org-v19670.php).
 *  2 + 19 One page per product (?v=toode&n=…): photo, price on the site, recipe, 30 days by day and by pizzeria, where it is out.
 *  4 An empty page has one button with the next step (pp203000_next).   5 «?» — auth/os-abi-v203000.php.
 *  21 Drinks and sauces per 100 orders, by pizzeria.   22 Ingredients in kilos: pizzas sold by size × grams of the recipe.
 * Read only: our own files and the saved copies of the public menu. Nothing goes to peetripizza.ee, no customer data.
 */
require_once __DIR__.'/os-abi-v203000.php';
require_once __DIR__.'/os-retsept-v203000.php';
require_once __DIR__.'/os-aktsioon-v203000.php';
require_once __DIR__.'/os-trykis-v203400.php'; // v20.34
require_once __DIR__.'/order-rating-v204300.php'; // v20.46
require_once __DIR__.'/os-ekraanid-v203800.php'; // v20.38
require_once __DIR__.'/os-brandkaust-v203900.php'; // v20.39
foreach(['allergeenid','grammid','ost','kontroll'] as $f32)require_once __DIR__.'/os-'.$f32.'-v203200.php'; // v20.32

function pp203000_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp203000_n(int|float $v,int $dec=0): string {return number_format((float)$v,$dec,',',"\u{00a0}");}

/** (4) One button under an empty page. */
function pp203000_next(string $href,string $label): string {
    return '<p class="nx30"><a class="btn30" href="'.pp203000_e($href).'">'.pp203000_e($label).'</a></p>';
}

/** (1) The bell: always there, Kaebused stays reachable when nothing waits. $memo null = a Juhataja (no Meelespea). */
function pp203000_bell(int $kb,?int $memo,array $scr=[],array $bat=[],array $kam=[]): string { // $kam: [[campaign, text]] that start soon and are not ready (v20.53) // $scr: silent screens of the pizzerias (v20.44); $bat: [[id, text]] tablets that need a charger (v20.48)
    $n=$kb+(int)$memo+count($scr)+count($bat)+count($kam);
    $o='<details class="d30 kell30" id="h58-bell"><summary class="h58-ico h58-bell" aria-label="Teated: '.$n.'">'.PP19590_BELL.($n>0?'<b>'.$n.'</b>':'').'</summary><div class="p30"><ul>'
        .'<li><a href="?v=kaebused"><b>Kaebused</b><span'.($kb>0?' class="w30"':'').'>'.($kb>0?$kb.' ootab vastust':'kõik vastatud').'</span></a></li>';
    foreach($scr as $x)$o.='<li><a href="?v=ekraanid"><b>Ekraan ei tööta</b><span class="w30">'.pp203000_e($x).'</span></a></li>';
    foreach($bat as $x)$o.='<li><a class="bat48" href="?v=kohad&amp;open='.(int)$x[0].'#k'.(int)$x[0].'"><b>Tahvel tühjeneb</b><span class="w30">'.pp203000_e($x[1]).'</span></a></li>';
    foreach($kam as $x)$o.='<li><a class="bat48" href="?v=kampaaniad&amp;k='.pp203000_e($x[0]).'#valmis53"><b>Kampaania pole valmis</b><span class="w30">'.pp203000_e($x[1]).'</span></a></li>';
    if($memo!==null)$o.='<li><a href="?v=punktid#meelespea"><b>Meelespea</b><span'.($memo>0?' class="w30"':'').'>'.($memo>0?$memo.' '.($memo===1?'märge':'märget'):'tühi').'</span></a></li>';
    return $o.'</ul></div></details>';
}

/** Product name as a link to its page. */
function pp203000_a(string $name): string {
    return '<a class="tl30" href="?v=toode&amp;n='.pp203000_e(rawurlencode($name)).'">'.pp203000_e($name).'</a>';
}

/** [recipe id, recipe] of a product for these brands, or null. A recipe of the brand itself wins over a common one. */
function pp203000_recipe(string $name,array $brands): ?array {
    static $by=null;
    if($by===null){$by=[];foreach(pp19251_all() as $id=>$r)$by[pp203000_key($r['name'])][$r['brand']]=[(string)$id,$r];}
    $x=$by[pp203000_key($name)]??[];
    foreach($brands as $b)if(isset($x[$b]))return $x[$b];
    return $x['koik']??null;
}
/** Photo of a product that has no recipe (drinks, food): from the website list. */
function pp203000_photo(string $name,array $brands): string {
    $k=pp203000_key($name);
    foreach(['pizzas'=>3,'food'=>4] as $list=>$f)foreach(pp20500_data()[$list] as $p)
        if(in_array($p[0],$brands,true)&&$p[$f]!==''&&pp203000_key($list==='pizzas'?$p[1]:$p[2])===$k)return pp20500_url($p[$f]);
    return '';
}
/** Lowest price of the product in the saved site menus: brand => cents. */
function pp203000_prices(string $name,array $brands): array {
    $o=[];$k=pp203000_key($name);
    foreach($brands as $b){foreach(pp202700_site_prices($b) as $n=>$c)if(pp203000_key((string)$n)===$k&&(!isset($o[$b])||$c<$o[$b]))$o[$b]=$c;}
    return $o;
}
/** Pieces of one product by day in one pizzeria. */
function pp203000_days(array $days,string $name,string $from,string $to): array {
    $o=[];foreach($days as $d=>$x){if(!is_array($x)||$d<$from||$d>=$to)continue;
        $o[$d]=(int)(pp202800_names((array)($x['z']??[]))[$name]??0);}
    return $o;
}

/** (2) + (19) The product page. $c: ids, pts, nameOf, brandChip, boss, now(DateTimeImmutable), name */
function pp203000_product(array $c): string {
    $e='pp203000_e';$name=pp203000_clean($c['name']);$now=$c['now'];$back='<p class="st19-backlink">'.(isset($c['rc'])?pp19980_back('?v=retseptid','Kõik retseptid'):pp19980_back('?v=tooted','Tooted')).'</p>';
    $from=$now->modify('-29 days')->format('Y-m-d');$to=$now->modify('+1 day')->format('Y-m-d');
    $B=[];foreach($c['ids'] as $id)$B[pp1848_brand((int)$id)==='pappa'?'pappa':'peetri']=true;$B=array_keys($B);
    $rc=$c['rc']??pp203000_recipe($name,$B); // v20.73 (259): the recipe page and the product page are one page
    $two=$rc?pp206400_brands($name,$B):[];if(count($two)>1){$B=[$rc[1]['brand']];$c['ids']=array_values(array_filter($c['ids'],static fn($id)=>pp1848_brand((int)$id)===$B[0]));}
    $sum=[];$pt=[];$known=false;$key=pp203000_key($name);
    for($d=$now->modify('-29 days');$d->format('Y-m-d')<$to;$d=$d->modify('+1 day'))$sum[$d->format('Y-m-d')]=0;
    foreach($c['ids'] as $id){$days=(array)($c['pts'][$id]['days']??[]);
        foreach($rc?pp206400_days($days,$key,$from,$to):pp203000_days($days,$name,$from,$to) as $d=>$q)if($q>0){$sum[$d]=($sum[$d]??0)+$q;$pt[$id]=($pt[$id]??0)+$q;$known=true;}}
    $src=$rc&&$rc[1]['photo']!==''?pp20500_src($rc[0],$rc[1]):pp203000_photo($name,$B);
    if(!$known&&!$rc&&$src==='')return $back.'<section class="panel wide"><p class="empty">Seda toodet ei leitud.</p>'.pp203000_next('?v=tooted','Kõik tooted').'</section>';
    $all=array_sum($sum);$pr=pp203000_prices($name,$B);
    // ---- head: photo, name, price, pieces, recipe
    $o=$back.(count($two)>1?pp206400_seg($two,$rc[0]):'').'<section class="panel wide td30">'.($src!==''?'<img class="ph30" src="'.$src.'" alt="" width="180" height="180">':'').'<div class="in30"><h2>'.$e($name).'</h2><dl>';
    foreach($pr as $b=>$x)$o.='<div><dt>Hind kodulehel'.(count($pr)>1?', '.($b==='pappa'?'Pappa':'Peetri'):'').'</dt><dd>alates '.$e(pp1861_eur($x)).'</dd></div>';
    if($rc&&$c['boss'])$o.=pp206400_left($rc[1]);
    if($rc)$o.='<div><dt>7 päeva</dt><dd>'.$e(pp203000_n(array_sum(array_slice($sum,-7)))).' tk</dd></div>';
    $o.='<div><dt>30 päeva</dt><dd>'.$e(pp203000_n($all)).' tk</dd></div>';
    $o.='</dl>';
    if($rc)$o.=pp206400_state($rc[1],$pr);
    $o.='</div></section>'.($rc?pp206400_recipe($rc[0],$rc[1],$c['boss']):'');
    // ---- where it is out today: the product itself or a topping of its recipe
    if($c['boss']||$c['ids']){
        $since=pp19580_since(pp1847_site_rows()['rows']??[]);$need=[pp203000_key($name)=>$name];
        if($rc)foreach($rc[1]['rows'] as $x)if(trim((string)$x['i'])!=='')$need[pp203000_key((string)$x['i'])]=(string)$x['i'];
        $li='';foreach($c['ids'] as $id){$m=[];foreach(pp19580_point((int)$id,$since)['today'] as $n)if(isset($need[pp203000_key($n)]))$m[]=$need[pp203000_key($n)];
            if($m)$li.='<li>'.($c['brandChip'])((int)$id).'<b>'.$e(($c['nameOf'])((int)$id)).'</b><span>'.$e(implode(', ',array_unique($m))).'</span></li>';}
        if($li!=='')$o.='<section class="panel wide ot30"><header><h2>'.pp1895_ico('alert').'Täna otsas</h2></header><ul>'.$li.'</ul></section>';
    }
    $hi=$rc||pp1922_pizzas([$name=>1],1)?pp203200_stars($name,$c['ids'],$c['nameOf'],$c['brandChip']):''; // v20.32 (41)
    if(!$known)return $o.$hi.'<section class="panel wide"><p class="empty">Viimase 30 päeva jooksul pole seda müüdud.</p></section>';
    // ---- 30 days
    $o.='<section class="panel wide gr30" id="paevad30"><header><h2>'.pp1895_ico('chart').'Müük päevade kaupa</h2><p>Viimased 30 päeva, tükki</p></header>'.pp203000_bars($sum).'</section>';
    // ---- by pizzeria
    arsort($pt);$mx=max($pt);
    $o.='<section class="panel wide pt30"><header><h2>'.pp1895_ico('shop').'Pitseeriate kaupa</h2><p>Tükki ja osa kõigist pitseeria pitsadest</p></header><ol>';
    foreach($pt as $id=>$q){$pz=(int)pp1861_sum((array)$c['pts'][$id]['days'],$from,$to)['p'];$is=(bool)pp1922_pizzas([$name=>1],1);
        $o.='<li>'.($c['brandChip'])((int)$id).'<a href="?v=koht&amp;id='.(int)$id.'">'.$e(($c['nameOf'])((int)$id)).'</a>'.pp1861_hbar($q*100/$mx).'<b>'.$e(pp203000_n($q)).' tk</b><span>'.($is&&$pz>0?(int)round($q*100/$pz).'%':'').'</span></li>';}
    return $o.'</ol></section>'.$hi;
}
/** Bars, one per day; weekends are not coloured differently, the value is in the tip and in the text for screen readers. */
function pp203000_bars(array $sum): string {
    $n=count($sum);$mx=max(1,max($sum));$w=1000;$h=220;$bw=$w/$n;$i=0;$avg=array_sum($sum)/max(1,$n);
    $top=(int)max(1,ceil($mx/5)*5);
    $o='<div class="bw30"><span class="mx30" aria-hidden="true">'.$top.'</span><svg viewBox="0 0 '.$w.' '.$h.'" preserveAspectRatio="none" role="img" aria-label="Keskmiselt '.pp203000_e(pp203000_n($avg,1)).' tükki päevas, enim '.$mx.'"><path class="g30" d="M0 .5H'.$w.'M0 '.($h/2).'H'.$w.'M0 '.($h-.5).'H'.$w.'"/>';
    foreach($sum as $d=>$q){$x=$i*$bw;$bh=$q*$h/$top;$dt=new DateTimeImmutable($d.' 12:00');
        $tip=PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n').': '.$q.' tk';
        $o.='<rect class="b30" x="'.round($x+$bw*.14,1).'" y="'.round($h-$bh,1).'" width="'.round($bw*.72,1).'" height="'.round($bh,1).'"/><rect class="t30" x="'.round($x,1).'" y="0" width="'.round($bw,1).'" height="'.$h.'" data-tip="'.pp203000_e($tip).'"/>';$i++;}
    $k=array_keys($sum);$f=static fn(string $d):string=>(new DateTimeImmutable($d))->format('j.n');
    return $o.'</svg><p class="ax30" aria-hidden="true"><span>'.$f($k[0]).'</span><span>'.$f($k[intdiv($n,2)]).'</span><span>'.$f($k[$n-1]).'</span></p></div>'
        .'<p class="hint30">Keskmiselt '.pp203000_e(pp203000_n($avg,1)).' tk päevas. Parim päev: '.pp203000_e(PP1861_WD_LONG[(int)(new DateTimeImmutable((string)array_search(max($sum),$sum,true)))->format('N')].' '.$f((string)array_search(max($sum),$sum,true))).', '.$mx.' tk.</p>';
}

/** (21) Drinks and sauces per 100 orders. $perPt = [id => [this period, …]]. */
function pp203000_extras(array $perPt,callable $nameOf,callable $chip): string {
    $R=[];$tn=0;$td=0;$tk=0;
    foreach($perPt as $id=>[$x]){$n=(int)$x['n'];if($n<20)continue;$g=pp19320_groups((array)$x['z'],(int)$x['p']);
        $d=(int)($g['Joogid']??0);$k=(int)($g['Kastmed']??0);$R[$id]=[$d*100/$n,$k*100/$n];$tn+=$n;$td+=$d;$tk+=$k;}
    if(!$R)return '';
    uasort($R,static fn($a,$b)=>$b[0]+$b[1]<=>$a[0]+$a[1]);$ad=$td*100/$tn;$ak=$tk*100/$tn;$many=count($R)>1;
    $f=static fn(float $v,float $avg):string=>'<td'.($many&&$v<$avg*.7?' class="lo30"':'').'>'.(int)round($v).'</td>';
    $o='<section class="panel wide jk30" id="joogid30"><header><h2>'.pp1895_ico('bag').'Joogid ja kastmed</h2><p>Mitu tükki 100 tellimuse kohta</p></header><div class="tablewrap"><table class="report"><thead><tr><th>Pitseeria</th><th>Joogid</th><th>Kastmed</th></tr></thead><tbody>';
    foreach($R as $id=>[$d,$k])$o.='<tr><th>'.$chip((int)$id).pp203000_e($nameOf((int)$id)).'</th>'.$f($d,$ad).$f($k,$ak).'</tr>';
    if($many)$o.='<tr class="sum30"><th>Keskmine</th><td>'.(int)round($ad).'</td><td>'.(int)round($ak).'</td></tr>';
    return $o.'</tbody></table></div>'.($many?'<p class="hint30">Kollane: alla 70% keskmisest. Seal tasub jooki ja kastet juurde pakkuda.</p>':'').'</section>';
}

/** Number on the closed row: drinks per 100 orders of all pizzerias together. */
function pp203000_extras_hint(array $perPt): string {
    $n=0;$d=0;foreach($perPt as [$x])if((int)$x['n']>=20){$n+=(int)$x['n'];$d+=(int)(pp19320_groups((array)$x['z'],(int)$x['p'])['Joogid']??0);}
    return $n?(int)round($d*100/$n).' jooki':'';
}

/** (22) grams of ingredients of one pizzeria: ['g'=>[name=>grams],'ok'=>pizzas counted,'all'=>pizzas sold,'miss'=>[pizza=>pieces]]. */
function pp203000_use(int $id,array $days,string $from,string $to): array {
    $o=['g'=>[],'ok'=>0,'all'=>0,'miss'=>[]];$br=[pp1848_brand($id)==='pappa'?'pappa':'peetri'];
    foreach($days as $d=>$x){if(!is_array($x)||$d<$from||$d>=$to)continue;$o['all']+=(int)($x['p']??0);
        foreach((array)($x['y']??[]) as $k=>$q){[$sz,$n]=explode('|',(string)$k,2)+[1=>''];$s=array_search($sz,PP19251_SIZES,true);$q=(int)$q;if($s===false||$q<1)continue;
            $rc=pp203000_recipe($n,$br);$add=[];
            if($rc)foreach($rc[1]['rows'] as $r){$g=pp19962_grams((string)($r['g'][$s]??''));if($g!==null&&trim((string)$r['i'])!=='')$add[(string)$r['i']]=($add[(string)$r['i']]??0)+$g*$q;}
            if(!$add){$o['miss'][$n]=($o['miss'][$n]??0)+$q;continue;}
            $o['ok']+=$q;foreach($add as $i=>$g)$o['g'][$i]=($o['g'][$i]??0)+$g;}}
    return $o;
}
/** The panel on Tooted: the last 7 finished days, kilos. */
function pp203000_use_html(array $ids,array $pts,callable $nameOf,callable $chip,DateTimeImmutable $now,bool $boss): string {
    $e='pp203000_e';$to=$now->format('Y-m-d');$from=$now->modify('-7 days')->format('Y-m-d');
    $T=['g'=>[],'ok'=>0,'all'=>0,'miss'=>[]];$P=[];$sized=false;
    foreach($ids as $id){$u=pp203000_use((int)$id,(array)($pts[$id]['days']??[]),$from,$to);$T['ok']+=$u['ok'];$T['all']+=$u['all'];
        foreach(['g','miss'] as $k)foreach($u[$k] as $n=>$v)$T[$k][$n]=($T[$k][$n]??0)+$v;
        if($u['ok']||$u['miss'])$sized=true;if($u['g'])$P[$id]=$u['g'];}
    if(!$T['all'])return '';
    $o='<section class="panel wide ku30" id="kulu30"><header><h2>'.pp1895_ico('table').'Tooraine kulu</h2><p>Viimased 7 päeva, müüdud pitsad × retsept</p></header>';
    if(!$T['g']){
        $any=(bool)array_filter(pp19251_all(),'pp20500_filled');
        return $o.'<p class="empty">'.(!$any?'Kulu arvutatakse retseptide grammidest. Need on veel lisamata.':(!$sized?'Alates sellest uuendusest loeb OS ka pitsa suurust. Esimesed numbrid tulevad homme.':'Müüdud pitsade retseptides pole veel gramme.')).'</p>'
            .($boss&&($sized||!$any)?pp203000_next('?v=retseptid','Lisa grammid retseptidesse'):'').'</section>';
    }
    arsort($T['g']);arsort($T['miss']);$mx=max($T['g']);$kg=static fn(float $g):string=>pp203000_n($g/1000,$g<10000?1:0).' kg';
    $li=static function(array $G)use($e,$kg,$mx):string{$h='';foreach($G as $n=>$g)$h.='<li><span>'.$e($n).'</span>'.pp1861_hbar($g*100/$mx).'<b>'.$e($kg((float)$g)).'</b></li>';return $h;};
    $o.='<ol class="kg30">'.$li(array_slice($T['g'],0,8,true)).'</ol>';
    if(count($T['g'])>8)$o.='<details class="m13"><summary>Veel '.(count($T['g'])-8).'</summary><ol class="kg30">'.$li(array_slice($T['g'],8,null,true)).'</ol></details>';
    if(count($P)>1){$o.='<details class="m13"><summary>Pitseeriate kaupa</summary>';
        foreach($P as $id=>$g){arsort($g);$l=[];foreach(array_slice($g,0,8,true) as $n=>$v)$l[]=$e($n).' <b>'.$e($kg((float)$v)).'</b>';$o.='<p class="kp30">'.$chip((int)$id).'<b>'.$e($nameOf((int)$id)).'</b><span>'.implode(' · ',$l).'</span></p>';}
        $o.='</details>';}
    $o.='<p class="hint30">Arvestatud '.pp203000_n($T['ok']).' pitsat '.pp203000_n($T['all']).'-st. Lisandeid ja praaki see ei arvesta.'.($T['miss']?' Grammid puuduvad: '.$e(implode(', ',array_slice(array_keys($T['miss']),0,5))).(count($T['miss'])>5?' ja veel '.(count($T['miss'])-5):'').'.':'').'</p>';
    return $o.'</section>';
}
