<?php
declare(strict_types=1);
/**
 * v19.87 Robinsoni OS → Aruanne «супер вау» (owner 23.12 «Aruanne должно быть просто супер вау», picked all 6 from
 * the mock-up): green hero like Täna (periods, Käive, ▲▼, «enne N €», the money chart inside), three numbers in a row,
 * pizzerias as a share of the money, top 5 pizzas with their share, the table / A4 / Excel in one row at the bottom.
 * Only renders our own analytics numbers. Nothing goes to peetripizza.ee. No customer data.
 */

function pp19870_e($s): string {return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/** ▲▼ % for the white tiles / rows; '' when there is nothing fair to compare with. */
function pp19870_delta(float $now,float $before,bool $cmp): string {
    if(!$cmp)return '';
    return pp1869_delta($now,$before);
}

/** ▲▼ for the star rating: a difference in points (4,2 vs 4,3 → «▼ 0,1»), not percent. */
function pp19870_dstar(?array $now,?array $before,bool $cmp): string {
    if(!$cmp||!$now||!$before)return '';
    $d=round((float)$now['avg']-(float)$before['avg'],1);
    if(abs($d)<0.05)return '<span class="d69 flat">= 0</span>';
    return '<span class="d69 '.($d>0?'up':'down').'">'.($d>0?'▲ ':'▼ ').number_format(abs($d),1,',','').'</span>';
}

/** Pizzeria-days with orders, to decide whether the period before is comparable (same rule as Täna 19.83). */
function pp19870_pdays(array $perPt,int $i): int {
    $c=0;foreach($perPt as $r)$c+=pp19830_active_days((array)($r[$i]??[]));return $c;
}

/**
 * (4) Pizzerias as a share of the money: logo, name, money, ▲▼; under it a bar (brand colour, vs the biggest),
 * the share in % and «N tell. · ★ 4,3». No medals, no minutes.
 * $rows = [id => ['x'=>sum now,'y'=>sum before,'st'=>stars now|null]]
 */
function pp19870_points(array $rows,callable $nameOf,callable $brandChip,bool $cmp): string {
    $rows=array_filter($rows,static fn($r)=>(int)$r['x']['n']>0);
    if(!$rows)return '<p class="empty">Selles perioodis pole veel tellimusi.</p>';
    uasort($rows,static fn($a,$b)=>$b['x']['m']<=>$a['x']['m']);
    $max=max(1,max(array_map(static fn($r)=>(int)$r['x']['m'],$rows)));
    $sum=max(1,array_sum(array_map(static fn($r)=>(int)$r['x']['m'],$rows)));
    $o='<ol class="pt87">';$k=0;$more=count($rows)-10; // v20.99.9: as long as the ten pizzas next to it
    foreach($rows as $id=>$r){$x=$r['x'];if(++$k===11&&$more>1)$o.='</ol><details class="mr99"><summary>Veel '.$more.' pitseeriat</summary><ol class="pt87">';$st=$r['st']??null;$id=(int)$id;
        $share=(int)round($x['m']*100/$sum);
        $facts=[number_format((int)$x['n'],0,',',' ').' tell.'];if($st)$facts[]='★ '.number_format((float)$st['avg'],1,',','');
        $o.='<li class="b-'.(pp1848_brand($id)==='pappa'?'pappa':'peetri').'">'
           .'<span class="lg87">'.$brandChip($id).'</span>'
           .'<b class="nm87">'.pp19870_e($nameOf($id)).'</b>'
           .'<span class="v87"><b>'.pp19870_e(pp1881_eur0((int)$x['m'])).'</b>'.pp19870_delta((float)$x['m'],(float)$r['y']['m'],$cmp).'</span>'
           .'<span class="s87"><svg class="bar87" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect class="bg" width="100" height="6" rx="3"/><rect class="fg" width="'.max(2,(int)round($x['m']*100/$max)).'" height="6" rx="3"/></svg>'
           .'<b class="sh87">'.$share.'%</b><small>'.pp19870_e(implode(' · ',$facts)).'</small></span></li>';
    }
    return $o.'</ol>'.($more>1?'</details>':'');
}

/** (5) Top 5 pizzas with their share of all pizzas sold; ▲▼ in pieces vs the period before stays (19.42). */
function pp19870_pizzas(array $pz,?array $prevZ): string {
    if(!$pz)return '';
    $top=array_slice($pz,0,10,true);$tot=max(1,array_sum($pz));$mx=max(1,max($top));
    $o='<ol class="pz87">';$i=0;
    foreach($top as $n=>$q){$i++;
        $o.='<li'.($i>5?' class="pc207"':'').'><span class="n87">'.$i.'</span><span class="nm87">'.pp207000_pic((string)$n).pp203000_a((string)$n).'</span>'.pp1861_hbar($q*100/$mx)
           .'<b>'.number_format((int)$q,0,',',' ').' tk</b><span class="sh87">'.(int)round($q*100/$tot).'%</span>'.pp19420_pz((int)$q,$prevZ,(string)$n).'</li>';
    }
    return $o.'</ol>';
}

/** (6) One row at the bottom: the day table (opens below, no JS), the month report A4, Excel. */
function pp19870_bottom(string $pk,bool $tableOpen,string $excelHref): string {
    $ico=static fn(string $d)=>'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'.$d.'</svg>';
    $t=$tableOpen?'?v=aruanne&amp;p='.pp19870_e($pk).'#veel87':'?v=aruanne&amp;p='.pp19870_e($pk).'&amp;t87=1#tabel87';
    return '<nav class="dl87" id="veel87" aria-label="Rohkem">'
        .'<a href="'.$t.'"'.($tableOpen?' aria-current="true"':'').'>'.$ico('<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 10h16M4 15h16M10 4v16"/>').'<span>Päevade tabel</span></a>'
        .'<a href="?v=kuu">'.$ico('<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>').'<span>Kuu A4</span></a>'
        .'<a href="?v=aasta">'.$ico('<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>').'<span>Aasta A4</span></a>'
        .'<a href="'.$excelHref.'" download>'.$ico('<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>').'<span>Excel</span></a>'
        .'</nav>';
}
