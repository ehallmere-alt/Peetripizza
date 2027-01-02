<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.32 — (39) «Ostunimekiri»: what a pizzeria needs for a week, from its own last 7 full days × grams of the recipes.
 * (41) Ratings of the orders that had this pizza. Both only read our own files; nothing is ordered or sent anywhere.
 */
require_once __DIR__.'/os-nimed-v203200.php';
/** One pizzeria (or all of them): ingredient => grams for a week, with the spare %. */
function pp203200_ost(array $ids,array $pts,DateTimeImmutable $now,int $spare): array {
    $to=$now->format('Y-m-d');$from=$now->modify('-7 days')->format('Y-m-d');$T=['g'=>[],'ok'=>0,'all'=>0,'miss'=>[]];
    foreach($ids as $id){$u=pp203000_use((int)$id,(array)($pts[$id]['days']??[]),$from,$to);$T['ok']+=$u['ok'];$T['all']+=$u['all'];
        foreach(['g','miss'] as $k)foreach($u[$k] as $n=>$v)$T[$k][$n]=($T[$k][$n]??0)+$v;}
    foreach($T['g'] as $n=>$g)$T['g'][$n]=$g*(100+$spare)/100;
    arsort($T['g']);arsort($T['miss']);return $T;
}
/** Kilograms, always rounded up to 0,1 kg. */
function pp203200_kg(float $g): string {return pp203000_n(ceil(round($g/100,6))/10,1).' kg';}

function pp203200_ost_page(array $c): string {
    $e='pp203000_e';$ids=$c['ids'];$get=$c['get'];$one=is_string($get['id']??null)&&in_array((int)$get['id'],$ids,true)?(int)$get['id']:(count($ids)===1?(int)$ids[0]:0);
    $sp=is_string($get['varu']??null)&&in_array($get['varu'],['0','10','20'],true)?(int)$get['varu']:10;
    $T=pp203200_ost($one?[$one]:$ids,$c['pts'],$c['now'],$sp);$title=$one?($c['nameOf'])($one):'Kõik pitseeriad';
    $o='<p class="st19-backlink noprint">'.pp19980_back('?v=tainas','Tainas ja ost').'</p>';
    $o.='<section class="panel wide ost32"><header><h2>'.str_replace('<svg ','<svg class="i95" ',pp207000_ico('ost')).'Ostunimekiri</h2></header><p class="kes32">'.$e($title).', üks nädal</p>';
    $o.='<div class="tools32 noprint">';
    if(count($ids)>1){$o.='<form method="get"><input type="hidden" name="v" value="ost"><input type="hidden" name="varu" value="'.$sp.'"><label>Pitseeria<select name="id"><option value="">Kõik pitseeriad</option>';
        foreach($ids as $id)$o.='<option value="'.(int)$id.'"'.((int)$id===$one?' selected':'').'>'.$e(($c['nameOf'])((int)$id)).'</option>';$o.='</select></label><button type="submit" class="sec32">Näita</button></form>';}
    if($T['g']){$o.='<nav class="seg32" aria-label="Varu">';foreach([0=>'Ilma varuta',10=>'Varu 10%',20=>'Varu 20%'] as $k=>$n)$o.='<a href="?v=ost'.($one?'&amp;id='.$one:'').'&amp;varu='.$k.'"'.($k===$sp?' aria-current="page"':'').'>'.$n.'</a>';$o.='</nav><button type="button" class="sec32" data-pp1869-print>Prindi</button>';}
    $o.='</div>'; // v21.0.97 (3): the button stands above the long list; v21.0.79: no list yet, no spare to choose
    if(!$T['g']){
        $rc=array_filter(pp19251_all(),static fn($r)=>(bool)pp19251_used_sizes($r));$gr=$T['all']&&(!$rc||$T['miss']); // v21.0.79: the button only when grams are what is missing
        $why=!$T['all']?'Viimase 7 päeva müüki pole veel.':(!$rc?'Nimekiri arvutatakse retseptide grammidest. Need on veel lisamata.':($T['miss']?'Müüdud pitsade retseptides pole veel gramme.':'Pitsa suurusi loeb OS alates 25.12.2026. Nimekiri tekib, kui on esimene täis päev.'));
        return $o.'<p class="empty">'.$why.'</p>'.($c['boss']&&$gr?pp203000_next('?v=grammid','Lisa grammid'):'').'</section>';
    }
    // v21.0.91: what is not counted is said before the list, not under it
    if($T['ok']<$T['all'])$o.='<p class="msg bad part32">Nimekiri pole täielik: arvestatud '.pp203000_n($T['ok']).' pitsat '.pp203000_n($T['all']).'-st. '.($T['miss']?'Grammid puuduvad: '.$e(implode(', ',array_slice(array_keys($T['miss']),0,3))).(count($T['miss'])>3?' ja veel '.(count($T['miss'])-3):'').'.':'Osal pitsadest pole suurus teada.').($T['miss']&&$c['boss']?' <a class="noprint" href="?v=grammid">Lisa grammid</a>':'').'</p>';
    $o.='<div class="tablewrap"><table class="report"><thead><tr><th>Koostisosa</th><th>Nädalaks</th><th class="w">Köögis on</th><th class="w">Telli</th></tr></thead><tbody>';
    foreach($T['g'] as $n=>$g)$o.='<tr><th>'.$e($n).'</th><td>'.pp203200_kg((float)$g).'</td><td class="w"></td><td class="w"></td></tr>';
    $o.='</tbody></table></div>';
    $o.='<p class="hint30">Viimase 7 täis päeva müük × retsept'.($sp?' + '.$sp.'% varu':'').', ümardatud üles. Lisandeid, jooke ja praaki see ei arvesta. OS ise midagi ei telli.</p>'
        .(($h54=pp212700_list($c['now']->modify('-7 days')->format('Y-m-d'),$c['now']->format('Y-m-d')))!==''?'<p class="hint30">Nende päevade sees oli püha ('.$h54.'), tavaline nädal võib olla teistsugune.</p>':'');
    return $o.'</section>';
}

/** (41) «Hinded» on the product page. Rows without names (before 20.32) are not counted. */
function pp203200_stars(string $name,array $ids,callable $nameOf,callable $chip): string {
    $e='pp203000_e';$k=pp203000_key($name);$R=[];$any=false;
    foreach($ids as $id)foreach(pp1861_ratings((int)$id) as $r){if(!is_array($r['i']??null))continue;$any=true;
        foreach($r['i'] as $n)if(pp203000_key((string)$n)===$k){$R[]=['id'=>(int)$id]+$r;break;}}
    $o='<section class="panel wide hi32" id="hinded32"><header><h2>'.pp1895_ico('star').'Hinded</h2></header>';
    if(!$R)return $any?$o.'<p class="empty">Selle tootega tellimusi pole veel hinnatud.</p></section>':''; // v21.0.62: no ratings at all = no block
    $avg=static function(string $f)use($R):?array{$v=array_column($R,$f);return $v?[array_sum($v)/count($v),count($v)]:null;};
    $o.='<dl>';foreach(['t'=>'Maitse','s'=>'Teenindus','p'=>'Tellimine'] as $f=>$n)if($a=$avg($f))$o.='<div><dt>'.$n.'</dt><dd>'.pp203000_n($a[0],1).' <small>'.$a[1].((int)$a[1]===1?' hinne':' hinnet').'</small></dd></div>';$o.='</dl>';
    usort($R,static fn($a,$b)=>[$b['d'],$b['at']??0]<=>[$a['d'],$a['at']??0]);
    $C=array_slice(array_values(array_filter($R,static fn($r)=>($r['c']??'')!=='')),0,8);
    if($C){$o.='<ul>';foreach($C as $r)$o.='<li><p>'.$e($r['c']).'</p><small>'.$chip($r['id']).$e($nameOf($r['id'])).' · '.(int)substr($r['d'],8,2).'.'.(int)substr($r['d'],5,2).(($r['w']??'')!==''?' · '.$e($r['w']):'').(isset($r['t'])?' · maitse '.pp203000_n((float)$r['t'],0):'').(count($r['i'])>1?' · tellimuses oli ka '.$e(implode(', ',array_slice(array_values(array_filter($r['i'],static fn($n)=>pp203000_key((string)$n)!==$k)),0,3))):'').'</small></li>';$o.='</ul>';}
    return $o.'<p class="hint30">Tellimused, kus see toode oli. Klient hindab tervet tellimust, mitte ühte pitsat. '.(count($R)<10?'Alla 10 hinde põhjal järeldusi veel ära tee.':'').'</p></section>';
}
