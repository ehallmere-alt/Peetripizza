<?php
declare(strict_types=1);
/**
 * Peetri Pizza v19.32 — more statistics in Robinsoni OS (owner 17.12 «Делаем все»):
 *  1 Frantsiisitasu — royalty of a pizzeria = its turnover × the % in its contract (Frantsiis → Lepingud → Tasu),
 *    or a fixed «300 € kuus». Read from the free text of the contract, nothing new to fill in.
 *  2 Pitseeria kuuaruanne — the A4 month report for one pizzeria (?v=kuu&id=…), to hand to the franchise partner.
 *  3 Partneritele — how many products of each partner were sold (keywords per partner) and how much dough was ordered.
 *  4 Lisandid — added (+) and removed (−) toppings, from the analytics days field «x» (filled from this version on).
 *  5 Tootegrupid — share of pizzas, rolls, pasta, drinks … by pieces (the site gives no price per product).
 *  6 Käive kuude kaupa — turnover by month for up to 12 months, network and per pizzeria.
 * Only reads files we already keep (analytics days, frantsiis-v19280.json, dough days). Nothing is sent anywhere.
 */

const PP19320_MON=[1=>'jaan','veebr','märts','apr','mai','juuni','juuli','aug','sept','okt','nov','dets'];
/** Default sales keywords of the seeded partners, used while a partner has none of its own. */
const PP19320_KW=[
    'nõo'=>'sink, pepperoni, salaami, peekon, kana, kebab, hakkliha, vorst',
    'pepsi'=>'pepsi, 7up, 7 up, mirinda, lipton, mountain dew, schweppes',
    'balbino'=>'jäätis, balbino, eskimo',
];

function pp19320_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------- 1 Frantsiisitasu ---------- */
/** «5% käibest» → ['pct'=>5.0]; «300 € kuus» → ['eur'=>300.0]; anything else → null. */
function pp19320_fee_rule(string $pay): ?array {
    if(preg_match('/(\d{1,2}(?:[.,]\d{1,2})?)\s*%/u',$pay,$m)){$v=(float)str_replace(',','.',$m[1]);return $v>0&&$v<=50?['pct'=>$v]:null;}
    if(preg_match('/(\d{1,6}(?:[.,]\d{1,2})?)\s*(?:€|eur)/iu',str_replace(' ','',$pay),$m)){$v=(float)str_replace(',','.',$m[1]);return $v>0?['eur'=>$v]:null;}
    return null;
}
/** The contract of a pizzeria that is valid in [from,to): the one that ends last. */
function pp19320_contract(int $pid,string $from,string $to): ?array {
    if(!function_exists('pp19280_all'))return null;
    $best=null;
    foreach(pp19280_all('lepingud') as $cid=>$c){
        if((int)$c['pid']!==$pid)continue;
        if($c['start']!==''&&$c['start']>=$to)continue;
        if($c['end']!==''&&$c['end']<$from)continue;
        $c['cid']=$cid;
        if($best===null||($c['end']===''?'9999':$c['end'])>($best['end']===''?'9999':$best['end']))$best=$c;
    }
    return $best;
}
/**
 * Fees for [from,to): [id=>['pay'=>text,'cents'=>?int,'m'=>turnover,'cid'=>contract id,'demo'=>bool]], only pizzerias with a contract.
 * A fixed monthly fee counts in full for one calendar month ($month), otherwise by days (÷ 30).
 * @param array<int,int> $turnover id => turnover cents
 */
function pp19320_fees(array $turnover,string $from,string $to,bool $month): array {
    $o=[];$days=max(1,(int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days);
    foreach($turnover as $id=>$m){
        $c=pp19320_contract((int)$id,$from,$to);if(!$c)continue;
        $r=pp19320_fee_rule($c['pay']);$cents=null;
        if($r&&isset($r['pct']))$cents=(int)round($m*$r['pct']/100);
        elseif($r&&isset($r['eur']))$cents=(int)round($r['eur']*100*($month?1:$days/30));
        $o[(int)$id]=['pay'=>$c['pay'],'cents'=>$cents,'m'=>(int)$m,'cid'=>$c['cid'],'demo'=>!empty($c['demo'])];
    }
    uasort($o,static fn($a,$b)=>($b['cents']??-1)<=>($a['cents']??-1));
    return $o;
}
/** Royalty table (Aruanne and the A4 month report). */
function pp19320_fees_table(array $fees,callable $nameOf,bool $a4=false): string {
    $e='pp19320_e';$sum=0;$sumM=0;
    $o='<table class="'.($a4?'a4t':'fee320t').'"><thead><tr><th>Pitseeria</th><th>Käive</th><th>Tasu</th><th>Summa</th></tr></thead><tbody>';
    foreach($fees as $id=>$f){$sum+=(int)($f['cents']??0);$sumM+=$f['m'];
        $o.='<tr><th scope="row">'.$e($nameOf($id)).($f['demo']&&!$a4?' <em class="demo290">Näidis</em>':'').'</th><td data-l="Käive">'.$e(pp1861_eur($f['m'])).'</td>'
          .'<td data-l="Tasu">'.($f['pay']!==''?$e($f['pay']):'<span class="muted">—</span>').'</td><td data-l="Summa"><b>'.($f['cents']!==null?$e(pp1861_eur($f['cents'])):'—').'</b></td></tr>';}
    $o.='</tbody>';
    if(count($fees)>1)$o.='<tfoot><tr><th>Kokku</th><td>'.$e(pp1861_eur($sumM)).'</td><td></td><td><b>'.$e(pp1861_eur($sum)).'</b></td></tr></tfoot>';
    return $o.'</table>';
}

/* ---------- 3 Partneritele ---------- */
function pp19320_partner_kw(array $p): array {
    $kw=trim((string)($p['kw']??''));
    if($kw===''){$t=mb_strtolower(trim((string)($p['title']??'')),'UTF-8');foreach(PP19320_KW as $k=>$v)if($t!==''&&str_starts_with($t,$k)){$kw=$v;break;}}
    $o=[];foreach(preg_split('/[,;\n]+/u',mb_strtolower($kw,'UTF-8'))?:[] as $w){$w=trim($w);if(mb_strlen($w,'UTF-8')>=2)$o[]=$w;}
    return array_values(array_unique($o));
}
/** What of the partner was sold: products (z) and added toppings (x «+ …») whose name has a keyword. */
function pp19320_partner_sales(array $z,array $x,array $kw): array {
    $items=[];if(!$kw)return ['n'=>0,'items'=>[]];
    $re='/(?<![\p{L}\p{N}])(?:'.implode('|',array_map(static fn($w)=>preg_quote($w,'/'),$kw)).')/iu';
    foreach($z as $nm=>$q)if(preg_match($re,(string)$nm))$items[(string)$nm]=($items[(string)$nm]??0)+(int)$q;
    foreach($x as $nm=>$q){$nm=(string)$nm;if(!str_starts_with($nm,'+ '))continue;if(preg_match($re,substr($nm,2)))$items[$nm]=($items[$nm]??0)+(int)$q;}
    arsort($items);
    return ['n'=>array_sum($items),'items'=>$items];
}

/* ---------- 5 Tootegrupid ---------- */
/** Pieces by group. Pizzas = the pizza count of the orders (size in the name); the rest by name. */
function pp19320_groups(array $z,int $pizzas): array {
    $g=['Pitsad'=>$pizzas,'Rullid ja taskud'=>0,'Pasta'=>0,'Joogid'=>0,'Kastmed'=>0,'Magustoidud'=>0,'Muu'=>0];$all=0;
    foreach($z as $nm=>$q){$q=(int)$q;$all+=$q;$l=mb_strtolower((string)$nm,'UTF-8');
        if(preg_match('/rull|tasku|wrap/u',$l))$g['Rullid ja taskud']+=$q;
        elseif(preg_match('/pasta|spaget|lasanj|carbonara|bolognese/u',$l))$g['Pasta']+=$q;
        elseif(preg_match('/dip|kaste|ketšup|ketchup/u',$l))$g['Kastmed']+=$q;
        elseif(preg_match('/\d\s*[,.]?\d*\s*(l|ml|cl)\b|cola|pepsi|fanta|sprite|7\s?up|mirinda|lipton|vesi|mahl|limonaad|jook|õlu|siider|kohv|tee\b/u',$l))$g['Joogid']+=$q;
        elseif(preg_match('/jäätis|tiramisu|kook|muffin|brownie|šokolaad|magustoit|eskimo/u',$l))$g['Magustoidud']+=$q;}
    $known=$g['Rullid ja taskud']+$g['Pasta']+$g['Kastmed']+$g['Joogid']+$g['Magustoidud'];
    $g['Muu']=max(0,$all-$pizzas-$known);
    return array_filter($g,static fn($v)=>$v>0);
}

/* ---------- 6 Käive kuude kaupa ---------- */
/** Up to $n months (oldest first) from the first month with orders: ['months'=>[Y-m…],'tot'=>[Y-m=>cents],'per'=>[id=>[Y-m=>cents]]]. */
function pp19320_months(array $pts,DateTimeImmutable $now,int $n=12): array {
    $cur=$now->modify('first day of this month')->setTime(0,0);$first=null;$per=[];$tot=[];
    $start=$cur->modify('-'.($n-1).' months')->format('Y-m');
    foreach($pts as $id=>$p)foreach((array)($p['days']??[]) as $d=>$x){
        if(!is_string($d)||!is_array($x)||(int)($x['n']??0)<=0)continue;$mk=substr($d,0,7);if($mk<$start)continue;
        $per[$id][$mk]=($per[$id][$mk]??0)+(int)($x['m']??0);$tot[$mk]=($tot[$mk]??0)+(int)($x['m']??0);
        if($first===null||$mk<$first)$first=$mk;}
    $months=[];if($first!==null){$curK=$cur->format('Y-m');for($m=new DateTimeImmutable($first.'-15');$m->format('Y-m')<=$curK;$m=$m->modify('+1 month'))$months[]=$m->format('Y-m');}
    uasort($per,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
    return ['months'=>$months,'tot'=>$tot,'per'=>$per];
}
function pp19320_mon(string $mk,bool $year=false): string {return PP19320_MON[(int)substr($mk,5,2)].($year?' '.substr($mk,2,2):'');}
/** Column chart of the network turnover by month (SVG, no inline style). */
function pp19320_months_svg(array $M): string {
    $ms=$M['months'];$n=count($ms);if(!$n)return '';$mx=max(1,max(array_map(static fn($k)=>(int)($M['tot'][$k]??0),$ms)));
    $W=600;$H=170;$top=22;$bot=22;$gap=$n>8?8:14;$bw=($W-$gap*($n-1))/$n;
    $o='<svg class="mon320" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Käive kuude kaupa">';
    foreach($ms as $i=>$k){$v=(int)($M['tot'][$k]??0);$h=($H-$top-$bot)*$v/$mx;$x=$i*($bw+$gap);$y=$H-$bot-$h;$last=$i===$n-1;
        $o.='<rect class="'.($last?'now':'b').'" x="'.round($x,1).'" y="'.round($y,1).'" width="'.round($bw,1).'" height="'.round(max(1.5,$h),1).'" rx="3"><title>'.pp19320_e(pp19320_mon($k,true).': '.pp1881_eur0($v)).'</title></rect>';
        if($v>0)$o.='<text class="v" x="'.round($x+$bw/2,1).'" y="'.round(max(12,$y-6),1).'" text-anchor="middle">'.pp19320_e(pp19320_k($v)).'</text>';
        $o.='<text class="m" x="'.round($x+$bw/2,1).'" y="'.($H-6).'" text-anchor="middle">'.pp19320_e(pp19320_mon($k)).'</text>';}
    return $o.'</svg>';
}
/** 12 345 € → «12,3k», 845 € → «845». */
function pp19320_k(int $cents): string {$v=$cents/100;return $v>=1000?number_format($v/1000,$v>=100000?0:1,',','').'k':(string)round($v);}

/* ---------- blocks of the pages ---------- */
/** Aruanne: Frantsiisitasu (owner only) + Käive kuude kaupa. */
function pp19320_aruanne_html(array $c): string {
    $e='pp19320_e';$o='';$nameOf=$c['nameOf'];
    if($c['boss']){
        $tu=[];foreach($c['perPt'] as $id=>[$x])$tu[(int)$id]=(int)$x['m'];
        $fees=pp19320_fees($tu,$c['from'],$c['to'],in_array($c['pk'],['kuu','eelmine'],true));
        if($fees){$miss=count(array_filter($fees,static fn($f)=>$f['cents']===null));
            $o.='<section class="panel wide fee320" id="tasu320"><header><h2>'.pp1895_ico('table').'Frantsiisitasu</h2><p>'.$e($c['plabel']).'. Lepingu tasu järgi.</p></header>'
              .pp19320_fees_table($fees,$nameOf)
              .($miss?'<p class="hint">Summa tuleb, kui lepingu „Tasu” on nt „5% käibest” või „300 € kuus”.</p>':'')
              .'<p class="more21"><a href="?v=fr&amp;s=lepingud">Lepingud →</a></p></section>';}
    }
    $M=pp19320_months($c['pts'],$c['now']);
    if(count($M['months'])>=2){
        $o.='<section class="panel wide mon320" id="kuud320"><header><h2>'.pp1895_ico('chart').'Käive kuude kaupa</h2><p>Kuni 12 kuud. Selle kuu tulp on poolik.</p></header>'
          .'<div class="mon320w">'.pp19320_months_svg($M).'</div>';
        if(count($M['per'])>1){
            $o.='<details class="mon320d"><summary>Pitseeriad kuude kaupa</summary><div class="tablewrap"><table class="report mon320t"><thead><tr><th>Pitseeria</th>';
            foreach($M['months'] as $k)$o.='<th>'.$e(pp19320_mon($k)).'</th>';
            $o.='</tr></thead><tbody>';
            foreach($M['per'] as $id=>$row){$o.='<tr><th scope="row">'.$e($nameOf((int)$id)).'</th>';foreach($M['months'] as $k)$o.='<td>'.(isset($row[$k])?$e(pp19320_k((int)$row[$k])):'<span class="muted">—</span>').'</td>';$o.='</tr>';}
            $o.='</tbody></table></div></details>';
        }
        $o.='</section>';
    }
    return $o;
}
/** Tooted: Tootegrupid (before «Mida müüdi»). */
function pp19320_groups_html(array $c): string {
    $e='pp19320_e';$S=$c['S'];$G=pp19320_groups((array)$S['z'],(int)$S['p']);
    $o='<section class="panel wide grp320" id="grupid320"><header><h2>'.pp1895_ico('bag').'Tootegrupid</h2>'.($c['pmini'])('grupid320').'</header>';
    if(!$G)return $o.'<p class="empty">Selles perioodis pole veel midagi müüdud.</p></section>';
    $tot=array_sum($G);$mx=max($G);
    $o.='<ol class="top grp320l">';
    foreach($G as $k=>$q)$o.='<li><span class="nm">'.$e($k).'</span>'.pp1861_hbar($q*100/$mx).'<b>'.(int)$q.' <small>'.$e((string)round($q*100/$tot)).'%</small></b></li>';
    return $o.'</ol><p class="hint">Tükkide järgi. Kodulehelt ei tule iga toote hinda, seega mitte eurodes.</p></section>';
}
/** Tooted: Lisandid + Partneritele (after «Mida müüdi»). */
function pp19320_tooted_html(array $c): string {
    $e='pp19320_e';$S=$c['S'];$X=(array)($S['x']??[]);$o='';
    $plus=[];$minus=[];foreach($X as $k=>$q){$k=(string)$k;if(str_starts_with($k,'+ '))$plus[substr($k,2)]=(int)$q;elseif(str_starts_with($k,'− '))$minus[substr($k,strlen('− '))]=(int)$q;}
    arsort($plus);arsort($minus);
    $list=static function(array $l,string $cls)use($e):string{if(!$l)return '<p class="empty">Veel pole.</p>';$l=array_slice($l,0,10,true);$mx=max($l);$o='<ol class="top lis320l '.$cls.'">';
        foreach($l as $k=>$q)$o.='<li><span class="nm">'.$e($k).'</span>'.pp1861_hbar($q*100/$mx).'<b>'.(int)$q.'</b></li>';return $o.'</ol>';};
    $o.='<section class="panel wide lis320" id="lisandid320"><header><h2>'.pp1895_ico('pizza').'Lisandid</h2>'.($c['pmini'])('lisandid320').'</header>';
    if(!$plus&&!$minus)$o.='<p class="empty">Lisandeid hakkame nüüd lugema. Esimesed numbrid tulevad järgmiste tellimustega.</p>';
    else $o.='<div class="lis320c"><div><h3>+ Lisatakse</h3>'.$list($plus,'plus').'</div><div><h3>− Jäetakse ära</h3>'.$list($minus,'minus').'</div></div>';
    $o.='</section>';
    // Partneritele
    $rows=[];
    if(function_exists('pp19280_all'))foreach(pp19280_all('partnerid') as $pid=>$p){$kw=pp19320_partner_kw($p);if(!$kw)continue;
        $s=pp19320_partner_sales((array)$S['z'],$X,$kw);$rows[$pid]=['p'=>$p,'s'=>$s];}
    $dv=0;$dx=[];
    if(function_exists('pp1941_days'))foreach($c['ids'] as $id)foreach(pp1941_days((int)$id,$c['from'],$c['to']) as $v)foreach((array)($v['i']??[]) as $k=>$q){
        if(function_exists('pp19180_is_vann')&&pp19180_is_vann((string)$k))$dv+=(int)$q;else{$kk=mb_strtolower(str_replace('_',' ',(string)$k),'UTF-8');$dx[$kk]=($dx[$kk]??0)+(int)$q;}}
    if(!$rows&&!$dv&&!$dx)return $o;
    $o.='<section class="panel wide par320" id="partner320"><header><h2>'.pp1895_ico('shop').'Partneritele</h2>'.($c['pmini'])('partner320').'</header><ul class="par320l">';
    foreach($rows as $pid=>$r){$top=array_slice($r['s']['items'],0,5,true);$t=[];foreach($top as $k=>$q)$t[]=$k.' '.$q;
        $o.='<li><a href="?v=fr&amp;s=partnerid&amp;id='.$e($pid).'"><span class="n"><b>'.$e($r['p']['title']).'</b>'.($r['p']['what']!==''?'<small>'.$e($r['p']['what']).'</small>':'').'</span><b class="q">'.(int)$r['s']['n'].' tk</b>'
          .'<small class="t">'.($t?$e(implode(' · ',$t)):'Selles perioodis ei müüdud.').'</small></a></li>';}
    if($dv||$dx)$o.='<li><a href="?v=tainas&amp;p='.$e($c['pk']).'"><span class="n"><b>Tainas</b><small>Peetri lehelt tellitud</small></span><b class="q">'.$e(function_exists('pp19180_line')?pp19180_line($dv,$dx):(string)$dv).'</b><small class="t">Kõik pitseeriad kokku</small></a></li>';
    return $o.'</ul><p class="hint">Partneri tooted leitakse nime järgi. Märksõnad saab muuta: Frantsiis → Partnerid → Muuda.</p></section>';
}
