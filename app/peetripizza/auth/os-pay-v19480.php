<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.48 — Robinsoni OS → Aruanne → «Kuidas makstakse» (owner 18.12 «в админку добавь чем больше всего оплачивают»).
 * Reads only what v18.81 already keeps: private_data/orders-v1881-<id>.json, key "pay" per order (online / card / cash / gift / other).
 * Cancelled orders are left out (pp1881_pay_days). Orders with no known payment type are not counted in the %.
 * Numbers only, no customer data. Nothing is sent to peetripizza.ee.
 * Requires auth/owner-v1881.php (pp1881_pay_days, pp1881_pay_name, pp1881_orders), auth/owner-v1861.php (pp1861_hbar, pp1861_eur).
 */
const PP19480_SHORT=['online'=>'Internet','card'=>'Kaart','cash'=>'Sularaha','gift'=>'Boonus'];
function pp19480_short(string $k): string {return PP19480_SHORT[$k]??pp1881_pay_name($k);}

/** [key => [count, cents]] for the pizzeria and period, most used first; known types only. Second value: orders with no known type. */
function pp19480_sum(int $id,string $from,string $to): array {
    $T=[];$unk=0;
    foreach(pp1881_pay_days($id,$from,$to) as $ks)foreach($ks as $k=>[$n,$m]){
        $k=(string)$k;if($k===''){$unk+=(int)$n;continue;}
        $T[$k][0]=($T[$k][0]??0)+(int)$n;$T[$k][1]=($T[$k][1]??0)+(int)$m;
    }
    uasort($T,static fn($a,$b)=>[$b[0],$b[1]]<=>[$a[0],$a[1]]);
    return [$T,$unk];
}
/** First day with a known payment type among the pizzerias ('' = none yet). */
function pp19480_first(array $ids): string {
    $f='';foreach($ids as $id)foreach(pp1881_orders((int)$id) as $r){
        if(!is_array($r)||($r['pay']??'')==='')continue;$d=(string)($r['d']??'');if($d!==''&&($f===''||$d<$f))$f=$d;}
    return $f;
}
function pp19480_pct(int $n,int $tot): string {return $tot>0?(string)round($n*100/$tot):'0';}

/** Aruanne panel: the most used payment type on top, one bar per type, per pizzeria one short line when there are several. */
function pp19480_aruanne_html(array $c): string {
    $e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $nameOf=$c['nameOf'];$chip=$c['brandChip']??static fn(int $id):string=>'';
    $T=[];$per=[];$unk=0;
    foreach($c['ids'] as $id){$id=(int)$id;[$x,$u]=pp19480_sum($id,$c['from'],$c['to']);$unk+=$u;
        if($x)$per[$id]=$x;
        foreach($x as $k=>[$n,$m]){$T[$k][0]=($T[$k][0]??0)+$n;$T[$k][1]=($T[$k][1]??0)+$m;}}
    uasort($T,static fn($a,$b)=>[$b[0],$b[1]]<=>[$a[0],$a[1]]);
    $tot=0;foreach($T as [$n])$tot+=$n;
    $ico='<svg class="i95" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/></svg>';
    $o='<section class="panel wide pay480" id="makseviis"><header><h2>'.$ico.'Kuidas makstakse</h2><p>'.$e($c['plabel']).'. Tagasilükatud tellimused ei ole sees.</p></header>';
    if($tot&&count($T)===1){ // v20.28 (8): one way to pay = one line, no bar and no list of pizzerias that all say the same
        $o.=pp202800_pay_one(pp1881_pay_name((string)array_key_first($T)),$tot,(int)array_values($T)[0][1],count($per));
    }elseif(!$tot){
        $o.='<p class="empty">Selles perioodis makseviisi veel pole.</p>'.(pp20600_never('pay',$c['ids'])?pp20600_stub('makse'):'');
    }else{
        $k1=(string)array_key_first($T);
        $o.='<p class="top480">Enim <b>'.$e(pp1881_pay_name($k1)).'</b><span class="p480">'.pp19480_pct($T[$k1][0],$tot).'%</span></p>';
        $o.='<ol class="top pay480l">';
        foreach($T as $k=>[$n,$m])$o.='<li'.((string)$k===$k1?' class="first480"':'').'><span class="nm">'.$e(pp1881_pay_name((string)$k)).'</span>'.pp1861_hbar($n*100/$tot)
            .'<b>'.pp19480_pct($n,$tot).'%<small>'.(int)$n.' tell. · '.$e(pp1861_eur((int)$m)).'</small></b></li>';
        $o.='</ol>';
        if(count($c['ids'])>1&&count($per)>1){
            uasort($per,static function($a,$b){$sa=0;foreach($a as [$n])$sa+=$n;$sb=0;foreach($b as [$n])$sb+=$n;return $sb<=>$sa;});
            $o.='<ul class="fee360 pay480p">';
            $same=array_filter($per,static fn($x)=>count($x)===1&&(string)array_key_first($x)===$k1);if(count($same)<2)$same=[];
            if($same)$o.='<li class="same28"><span class="n"><b>'.count($same).' pitseerias ainult '.$e(pp19480_short($k1)).'</b></span></li>'; // v20.28 (8)
            foreach(array_diff_key($per,$same) as $id=>$x){$t=0;foreach($x as [$n])$t+=$n;$parts=[];
                foreach($x as $k=>[$n])$parts[]=pp19480_short((string)$k).' '.pp19480_pct($n,$t).'%';
                $k0=(string)array_key_first($x);
                $o.='<li><span class="n"><b>'.$chip($id).$e($nameOf($id)).'</b><small>'.$e(implode(' · ',$parts)).'</small></span><b class="s">'.$e(pp19480_short($k0)).'</b></li>';}
            $o.='</ul>';
        }
    }
    $hint=[];
    if($unk>0&&$tot>0)$hint[]=$unk.' tellimusel makseviis teadmata.';
    $f=pp19480_first($c['ids']);if($f!==''&&$f>$c['from'])$hint[]='Loetakse alates '.(new DateTimeImmutable($f.' 12:00'))->format('j.n.Y').'.';
    if($hint)$o.='<p class="hint">'.$e(implode(' ',$hint)).'</p>';
    return $o.'</section>';
}
