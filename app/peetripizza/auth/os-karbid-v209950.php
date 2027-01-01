<?php
declare(strict_types=1);
/*
 * Peetri Pizza v21.0.4 — Robinsoni OS → Tainas → «Karbid» (owner 27.12 «Добавим еще kulukaubandus, будем считать коробки», then
 * «коробки считать по заказам, вводить ничего не буду»). One box for every pizza of an order that is not eaten in the pizzeria.
 * The count is kept per day as 'b' by auth/analytics-store-v1901.php: v small, s large, p family, o size not known (gluten-free, whole grain).
 * Nothing is typed in, so what is left on the shelf is not known and is never shown. The app does not see all that is sold: always say so.
 * No centimetres: which box a pizzeria uses for which pizza is not in the orders.
 */
const PP209950_FILE='os-karbid-v209950.json'; // only 'sp': the supplier was added once

function pp209950_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp209950_n(int $v): string {return number_format($v,0,',',"\u{00a0}");}
/** Boxes of one stored order: ['v'=>,'s'=>,'p'=>,'o'=>]; null = none (eaten here, no pizza). The box is the size of the pizza, as on the kitchen card. */
function pp209950_order(array $r): ?array {
    if(($r['s']??'')==='h')return null;
    $b=['v'=>0,'s'=>0,'p'=>0,'o'=>0];$known=0;$roll=0;
    foreach((array)($r['y']??[]) as $k=>$q){$q=max(0,(int)$q);$z=(string)$k;$b[str_starts_with($z,'Pere')?'p':(str_starts_with($z,'S')?'s':'v')]+=$q;$known+=$q;}
    foreach((array)($r['z']??[]) as $n=>$q)if(preg_match('/kebab\w*\s*-?\s*(rull|tasku)|pasta/iu',(string)$n))$roll+=max(0,(int)$q); // they have a size too, but no pizza box
    $b['o']=max(0,(int)($r['p']??0)-$known-$roll);
    return array_sum($b)?$b:null;
}
/** One pizzeria in [from,to): small, large, family, size not known; days before sizes were read are left out. */
function pp209950_sum(array $days,string $from,string $to): array {
    $t=['v'=>0,'s'=>0,'p'=>0,'o'=>0];
    foreach($days as $d=>$x){if(!is_array($x)||(string)$d<$from||(string)$d>=$to)continue;$b=(array)($x['b']??[]);
        if((int)($b['v']??0)+(int)($b['s']??0)+(int)($b['p']??0)<1)continue;foreach($t as $k=>$_)$t[$k]+=(int)($b[$k]??0);}
    return $t;
}
/** First day with boxes, '' = none yet. */
function pp209950_since(array $ids,array $pts): string {
    $f='';foreach($ids as $id)foreach((array)($pts[$id]['days']??[]) as $d=>$x)if(is_array($x)&&((int)($x['b']['v']??0)+(int)($x['b']['s']??0)+(int)($x['b']['p']??0))>0&&($f===''||(string)$d<$f))$f=(string)$d;
    return $f;
}

/** Kulukaubandus among the suppliers: added once, a deleted one does not come back. Contacts: kulukaubandus.ee, 27.12.2026. */
function pp209950_supplier(): void {
    $L=pp19280_all('partnerid');if(!$L||!empty(pp1881m_read(PP209950_FILE)['sp']))return; // an empty list keeps its own first step
    if(!pp19950_update(PP209950_FILE,static function(array $j):?array{if(!empty($j['sp']))return null;$j['sp']=1;return $j;}))return;
    foreach($L as $r)if(preg_match('/kulukaubandus/iu',$r['title']))return;
    pp19280_write(static function(array $j):array{$j['partnerid'][bin2hex(random_bytes(4))]=['title'=>'Kulukaubandus','what'=>'Pitsakarbid','kw'=>'','contact'=>'','phone'=>'+372 678 0832','email'=>'tallinn@kulukaubandus.ee',
        'web'=>'https://kulukaubandus.ee','photo'=>'','terms'=>'Tallinn, Kalda 7. Kauplus ja ladu avatud E–R 8.30–17.00.','file'=>'','at'=>time()];return $j;});
}

/** $c: ids, pts, nameOf, brandChip, get */
function pp209950_page(array $c): string {
    $e='pp209950_e';$n='pp209950_n';$ids=array_map('intval',$c['ids']);
    [$from,$to,,,$label,$pk]=pp1861_period(pp205700_key($c['get']));$since=pp209950_since($ids,$c['pts']);
    $o='<p class="st19-backlink noprint">'.pp19980_back('?v=tainas','Tainas ja ost').'</p><nav class="pmini60" aria-label="Periood">';
    foreach(['7'=>'7 päeva','30'=>'30 päeva','kuu'=>'See kuu','eelmine'=>'Eelmine kuu'] as $k=>$v)$o.='<a href="?v=karbid&amp;p='.$k.'"'.((string)$k===$pk?' aria-current="true"':'').'>'.$v.'</a>';
    $o.='</nav>';
    $o.='<section class="panel wide kr99"><header><h2>'.str_replace('<svg ','<svg class="i95" ',pp207000_ico('karbid')).'Karpe kulus</h2><p>'.$e($label).'</p></header>';
    $R=[];$T=['v'=>0,'s'=>0,'p'=>0,'o'=>0];
    foreach($ids as $id){$b=pp209950_sum((array)($c['pts'][$id]['days']??[]),$from,$to);if($b['v']+$b['s']+$b['p']<1)continue;$R[$id]=$b;foreach($T as $k=>$_)$T[$k]+=$b[$k];}
    uasort($R,static fn($a,$b)=>$b['v']+$b['s']+$b['p']<=>$a['v']+$a['s']+$a['p']);
    if(!$R)$GLOBALS['pp215500_noprint']=true; // v21.0.66
    if(!$R)$o.='<p class="empty">Sel ajal pole ühtegi pitsat, mille suurust OS teab.</p>';
    else{
        $L=['v'=>'Väike','s'=>'Suur','p'=>'Pere'];if(!$T['p'])unset($L['p']);
        $o.='<dl class="kt99"><div class="all"><dt>Kokku</dt><dd>'.$n($T['v']+$T['s']+$T['p']).'</dd></div>';foreach($L as $k=>$w)$o.='<div><dt>'.$w.' karp</dt><dd>'.$n($T[$k]).'</dd></div>';$o.='</dl>';
        if(count($R)>1){$o.='<div class="tablewrap"><table class="tk99"><thead><tr><th>Pitseeria</th>';foreach($L as $w)$o.='<th>'.$w.'</th>';$o.='<th>Kokku</th></tr></thead><tbody>';
            foreach($R as $id=>$b){$o.='<tr><th scope="row">'.($c['brandChip'])($id).'<span>'.$e(($c['nameOf'])($id)).'</span></th>';foreach($L as $k=>$_)$o.='<td>'.$n($b[$k]).'</td>';$o.='<td><b>'.$n($b['v']+$b['s']+$b['p']).'</b></td></tr>';}
            $o.='</tbody></table></div>';}
        if($T['o'])$o.='<p class="hint30">Lisaks '.$n($T['o']).($T['o']===1?' pitsa':' pitsat').', mille suurust OS ei tea (näiteks gluteenivaba või täistera).</p>';
    }
    return $o.'<p class="hint30">Loetud tellimustest, mida OS näeb: iga pitsa kohta üks karp, kohapeal söödud välja arvatud. OS ei näe kogu müüki, nii et tegelikult kulub karpe rohkem.'
        .($since!==''&&$since>$from?' Suurust loeb OS alates '.(new DateTimeImmutable($since))->format('j.n.Y').'.':'').'</p></section>';
}
