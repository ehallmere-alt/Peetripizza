<?php
declare(strict_types=1);
/**
 * v18.92 (owner 14.12 «Aruanne тоже сделай логичнее, а то не понятно что где»):
 * one ranked list of pizzerias instead of the 6-column table (which on the phone became 6 rows per pizzeria).
 * $rows[id] = ['x'=>pp1861_sum period, 'y'=>pp1861_sum previous period, 'st'=>pp1861_stars|null]
 */
function pp1892_rank(array $rows, callable $nameOf, callable $brandChip, array $colour = []): string {
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $rows=array_filter($rows,static fn($r)=>(int)$r['x']['n']>0||(int)($r['y']['n']??0)>0);
    if(!$rows)return '<p class="empty">Selles perioodis pole veel tellimusi.</p>';
    uasort($rows,static fn($a,$b)=>$b['x']['m']<=>$a['x']['m']);
    $max=max(1,max(array_map(static fn($r)=>(int)$r['x']['m'],$rows)));$sum=max(1,array_sum(array_map(static fn($r)=>(int)$r['x']['m'],$rows)));
    $o='<ol class="rank92">';$i=0;
    foreach($rows as $id=>$r){$i++;$x=$r['x'];$y=$r['y'];$st=$r['st']??null;
        $facts=[(int)$x['n'].' tell.'];
        if($x['mn'])$facts[]='keskm. '.pp1861_eur((int)round($x['m']/$x['mn']));
        if(!empty($x['pn']))$facts[]=number_format($x['ps']/$x['pn'],0,',','').' min';
        if($st)$facts[]='★ '.number_format((float)$st['avg'],1,',','');
        $o.='<li><span class="n92">'.$i.'</span><div class="b92"><div class="t92">'.$brandChip((int)$id).'<b class="nm">'.$e($nameOf((int)$id)).'</b>'
           .'<span class="m92">'.$e(pp1881_eur0((int)$x['m'])).'</span>'.($y?pp1869_delta((float)$x['m'],(float)$y['m']):'').'</div>'
           .'<svg class="bar92" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true"><rect class="'.$e($colour[$id]??'').'" width="'.max(1,(int)round($x['m']*100/$max)).'" height="6"/></svg>' // CSP: no inline style
           .'<small>'.$e(implode(' · ',$facts)).' · '.(int)round($x['m']*100/$sum).'% käibest</small></div></li>';
    }
    return $o.'</ol>';
}
