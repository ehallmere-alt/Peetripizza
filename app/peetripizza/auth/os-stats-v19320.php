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
    'balbiino'=>'jäätis, balbiino, balbino, eskimo',
    'balbino'=>'jäätis, balbiino, balbino, eskimo', // saved before 21.0.31, when the name had one i
];

function pp19320_e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}

/* ---------- 1 Frantsiisitasu ---------- */
/** «5% käibest» → ['pct'=>5.0]; «300 € kuus» → ['eur'=>300.0]; anything else → null. */
function pp19320_fee_rule(string $pay): ?array {
    // v21.0.52: «1 500 €» and «1.500 €» are 1500, «300 € + 5%» is both; other mixes («5%, vähemalt 300 €») are for the owner to count
    $t=(string)preg_replace(['/(?<=\d)[\s\x{a0}\x{202f}]+(?=\d{3}(?!\d))/u','/(?<![\d.,])(\d{1,3})\.(\d{3})(?=\s*(?:€|eur))/iu'],['','$1$2'],$pay);
    $np=preg_match_all('/(?<![\d.,])(\d{1,2}(?:[.,]\d{1,3})?)\s*%/u',$t,$P);$ne=preg_match_all('/(?<![\d.,])(\d{1,6}(?:[.,]\d{1,2})?)\s*(?:€|eur)/iu',$t,$E);
    $p=$np?(float)str_replace(',','.',$P[1][0]):0.0;$u=$ne?(float)str_replace(',','.',$E[1][0]):0.0;
    if($np>1||$ne>1||$p>50)return null;
    if($np&&$ne)return $p>0&&$u>0&&preg_match('/(?:%|€|eur)[^%€\d]*(?:\+|\bja\b|\bpluss\b)\s*\d/iu',$t)&&!preg_match('/vähemalt|min|maks|kuni|alla|üle/iu',$t)?['pct'=>$p,'eur'=>$u]:null;
    return $p>0?['pct'=>$p]:($u>0?['eur'=>$u]:null);
}
/** v21.0.52: the part of [from,to) when the contract is valid: [first day, day after the last]. */
function pp215200_span(array $c,string $from,string $to): array {
    $a=$c['start']!==''&&$c['start']>$from?$c['start']:$from;$b=$to;
    if($c['end']!==''&&($n=(new DateTimeImmutable($c['end']))->modify('+1 day')->format('Y-m-d'))<$to)$b=$n;
    return [$a,$b];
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
 * v21.0.52: a contract that began or ended inside the period: the % is counted from its own days ($inside), 'span' says which.
 * @param array<int,int> $turnover id => turnover cents
 * @param ?callable $inside (id, from, to) => turnover cents of these days
 */
function pp19320_fees(array $turnover,string $from,string $to,bool $month,?callable $inside=null): array {
    $o=[];$days=max(1,(int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days);
    foreach($turnover as $id=>$m){
        $c=pp19320_contract((int)$id,$from,$to);if(!$c)continue;
        $r=pp19320_fee_rule($c['pay']);$cents=null;$sp=pp215200_span($c,$from,$to);$part=$sp!==[$from,$to];
        if($part&&$inside!==null)$m=(int)$inside((int)$id,$sp[0],$sp[1]);
        if($r)$cents=(int)round($m*($r['pct']??0)/100+($r['eur']??0)*100*($month?1:$days/30));
        $o[(int)$id]=['pay'=>$c['pay'],'cents'=>$cents,'m'=>(int)$m,'cid'=>$c['cid'],'demo'=>!empty($c['demo'])]+($part?['span'=>$sp]:[]);
    }
    uasort($o,static fn($a,$b)=>($b['cents']??-1)<=>($a['cents']??-1));
    return $o;
}
/** Royalty table (Aruanne and the A4 month report). */
function pp19320_fees_table(array $fees,callable $nameOf,bool $a4=false): string {
    $e='pp19320_e';$sum=0;$sumM=0;
    if(!$a4){ // v19.36 owner 17.12 «Улучшим»: one line per pizzeria, one clean «Kokku» line, pizzerias with nothing at the end
        $o='<ul class="fee360">';$zero=[];
        foreach($fees as $id=>$f){$sum+=(int)($f['cents']??0);$sumM+=$f['m'];
            if($f['m']<=0&&(int)($f['cents']??0)<=0){$zero[]=$nameOf($id);continue;}
            $o.='<li><span class="n"><b>'.$e($nameOf($id)).'</b>'.($f['demo']?'<em class="demo290">Näidis</em>':'').'<small>'.($f['pay']!==''?$e($f['pay']).' · ':'').$e(pp1861_eur($f['m'])).'</small></span>'
              .'<b class="s">'.($f['cents']!==null?$e(pp1861_eur($f['cents'])):'—').'</b></li>';}
        if(count($fees)-count($zero)>1)$o.='<li class="tot"><span class="n"><b>Kokku</b><small>käive '.$e(pp1861_eur($sumM)).'</small></span><b class="s">'.$e(pp1861_eur($sum)).'</b></li>';
        $o.='</ul>';
        if($zero)$o.='<p class="zero360">Käivet pole: '.$e(implode(', ',$zero)).'</p>';
        return $o;
    }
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
    $g=['Pitsad'=>$pizzas,'Rullid ja taskud'=>0,'Pasta'=>0,'Joogid'=>0,'Kastmed'=>0,'Magustoidud'=>0,'Muu'=>0];$all=0;$amb=0;$ot=0;
    foreach($z as $nm=>$q){$q=(int)$q;$all+=$q;$l=mb_strtolower((string)$nm,'UTF-8');
        if(preg_match('/carbonara|bolognese/u',$l)&&!preg_match('/pasta|spaget/u',$l)){$amb+=$q;continue;} // v20.11: on the menu both a pizza and a pasta
        if(function_exists('pp201100_is_pizza')&&pp201100_is_pizza($l))continue;
        if(preg_match('/rull|tasku|wrap/u',$l))$g['Rullid ja taskud']+=$q;
        elseif(preg_match('/pasta|spaget|lasanj/u',$l))$g['Pasta']+=$q;
        elseif(preg_match('/dip|kaste|ketšup|ketchup/u',$l))$g['Kastmed']+=$q;
        elseif(preg_match('/\d\s*[,.]?\d*\s*(l|ml|cl)\b|cola|pepsi|fanta|sprite|7\s?up|mirinda|lipton|vesi|mahl|limonaad|jook|õlu|siider|kohv|tee\b/u',$l)||preg_match(PP19360_DRINK,$l))$g['Joogid']+=$q;
        elseif(preg_match('/jäätis|tiramisu|kook|muffin|brownie|šokolaad|magustoit|eskimo/u',$l))$g['Magustoidud']+=$q;
        elseif(function_exists('pp201100_not_pizza')&&pp201100_not_pizza($l))$ot+=$q;} // salads, snacks: «Muu»
    $known=$g['Rullid ja taskud']+$g['Pasta']+$g['Kastmed']+$g['Joogid']+$g['Magustoidud'];
    $g['Muu']=max(0,$all-$pizzas-$known);
    $pa=min($amb,max(0,$g['Muu']-$ot));$g['Pasta']+=$pa;$g['Muu']-=$pa; // more pieces than the orders have pizzas = those were pasta
    return array_filter($g,static fn($v)=>$v>0);
}

/* ---------- 6 Käive kuude kaupa ---------- */
/** Up to $n months (oldest first) from the first month with orders: ['months'=>[Y-m…],'tot'=>[Y-m=>cents],'per'=>[id=>[Y-m=>cents]]]. */
function pp19320_months(array $pts,DateTimeImmutable $now,int $n=12): array {
    $cur=$now->modify('first day of this month')->setTime(0,0);$first=null;$d0='';$per=[];$tot=[];
    $start=$cur->modify('-'.($n-1).' months')->format('Y-m');
    foreach($pts as $id=>$p)foreach((array)($p['days']??[]) as $d=>$x){
        if(!is_string($d)||!is_array($x)||(int)($x['n']??0)<=0)continue;$mk=substr($d,0,7);if($mk<$start)continue;
        $per[$id][$mk]=($per[$id][$mk]??0)+(int)($x['m']??0);$tot[$mk]=($tot[$mk]??0)+(int)($x['m']??0);
        if($first===null||$mk<$first)$first=$mk;if($d0===''||$d<$d0)$d0=$d;}
    $months=[];if($first!==null){$curK=$cur->format('Y-m');for($m=new DateTimeImmutable($first.'-15');$m->format('Y-m')<=$curK;$m=$m->modify('+1 month'))$months[]=$m->format('Y-m');}
    uasort($per,static fn($a,$b)=>array_sum($b)<=>array_sum($a));
    // v19.36: the current month is compared with the same days of the month before
    $pm=$cur->modify('-1 month');$lim=$pm->format('Y-m-').sprintf('%02d',min((int)$now->format('j'),(int)$pm->format('t')));$same=0;
    foreach($pts as $p)foreach((array)($p['days']??[]) as $d=>$x)if(is_string($d)&&is_array($x)&&str_starts_with($d,$pm->format('Y-m'))&&$d<=$lim)$same+=(int)($x['m']??0);
    return ['months'=>$months,'tot'=>$tot,'per'=>$per,'same'=>$same,'day'=>(int)$now->format('j'),'cur'=>$cur->format('Y-m'),'part'=>$d0!==''&&(int)substr($d0,8,2)>3]; // v21.0.52: 'part' = the first month began in the middle, nothing to compare with
}
function pp19320_mon(string $mk,bool $year=false): string {return PP19320_MON[(int)substr($mk,5,2)].($year?' '.substr($mk,2,2):'');}
/** Column chart of the network turnover by month (SVG in real pixels, narrow columns; scrolls sideways on a phone). v19.36 */
function pp19320_months_svg(array $M): string {
    $ms=$M['months'];$n=count($ms);if(!$n)return '';$mx=max(1,max(array_map(static fn($k)=>(int)($M['tot'][$k]??0),$ms)));
    $col=56;$bw=36;$W=$n*$col;$H=214;$top=26;$bot=62;
    $o='<svg class="mon320" width="'.$W.'" height="'.$H.'" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Käive kuude kaupa">';
    foreach($ms as $i=>$k){$v=(int)($M['tot'][$k]??0);$half=$i===1&&($M['part']??false);$h=($H-$top-$bot)*$v/$mx;$cx=$i*$col+$col/2;$y=$H-$bot-$h;$now=$k===($M['cur']??'');
        $prev=$i>0?(int)($M['tot'][$ms[$i-1]]??0):0;if($now&&$i>0)$prev=(int)($M['same']??$prev);
        $o.='<rect class="'.($now?'now':'b').'" x="'.round($cx-$bw/2,1).'" y="'.round($y,1).'" width="'.$bw.'" height="'.round(max(2,$h),1).'" rx="5"><title>'.pp19320_e(pp19320_mon($k,true).': '.pp1881_eur0($v)).'</title></rect>';
        if($v>0)$o.='<text class="v" x="'.$cx.'" y="'.round(max(14,$y-7),1).'" text-anchor="middle">'.pp19320_e(pp19320_k($v)).'</text>';
        $o.='<text class="m" x="'.$cx.'" y="'.($H-$bot+20).'" text-anchor="middle">'.pp19320_e(pp19320_mon($k)).'</text>';
        if($i>0&&$prev>0&&!$half&&!($now&&$v<=0)){$d=(int)round(($v-$prev)*100/$prev);$o.='<text class="d '.($d>0?'up':($d<0?'dn':'eq')).'" x="'.$cx.'" y="'.($H-$bot+38).'" text-anchor="middle">'.($d>0?'▲ ':($d<0?'▼ ':'')).abs($d).'%</text>';}
        if($now)$o.='<text class="k" x="'.$cx.'" y="'.($H-$bot+55).'" text-anchor="middle">kuni '.(int)($M['day']??1).'.'.(int)substr($k,5,2).'</text>';}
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
        $fees=pp19320_fees($tu,$c['from'],$c['to'],in_array($c['pk'],['kuu','eelmine'],true),static fn(int $i,string $a,string $b):int=>(int)pp1861_sum((array)($c['pts'][$i]['days']??[]),$a,$b)['m']);
        $notes=function_exists('pp19430_fee_notes')?pp19430_fee_notes($tu,$fees,$c['from'],$c['to'],$nameOf):''; // v19.43 (3)
        if($fees||$notes){$miss=count(array_filter($fees,static fn($f)=>$f['cents']===null));
            $o.='<section class="panel wide fee320" id="tasu320"><header><h2>'.pp1895_ico('table').'Frantsiisitasu</h2><p>'.$e($c['plabel']).'. Lepingu tasu järgi.</p></header>'
              .($fees?pp19320_fees_table($fees,$nameOf):'')
              .($notes!==''?$notes:($miss?'<p class="hint">Summa tuleb, kui lepingu „Tasu” on nt „5% käibest” või „300 € kuus”.</p>':''))
              .'<p class="more21"><a href="?v=fr&amp;s=lepingud">Lepingud<i class="ar52" aria-hidden="true"></i></a></p></section>';}
    }
    $M=pp19320_months($c['pts'],$c['now']);
    if(count($M['months'])>=2){
        $o.='<section class="panel wide mon320" id="kuud320"><header><h2>'.pp1895_ico('chart').'Käive kuude kaupa</h2><p>▲▼ võrreldes eelmise kuuga</p></header>'
          .'<div class="mon320w" tabindex="0" role="group" aria-label="Käive kuude kaupa, liigub külgsuunas">'.pp19320_months_svg($M).'</div>';
        if(count($M['per'])>1){
            $o.='<details class="mon320d"><summary>Pitseeriad kuude kaupa</summary><div class="tablewrap" tabindex="0" role="region" aria-label="Pitseeriad kuude kaupa"><table class="report mon320t"><thead><tr><th>Pitseeria</th>';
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
    foreach($G as $k=>$q)$o.='<li><span class="nm">'.$e($k).'</span>'.pp1861_hbar($q*100/$mx).'<b>'.$e(pp202800_n((int)$q)).' <small>'.$e((string)round($q*100/$tot)).'%</small></b></li>';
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
    if(!$plus&&!$minus)$o.='<p class="empty">Lisandeid hakkame nüüd lugema. Esimesed numbrid tulevad järgmiste tellimustega.</p>'.pp20600_stub('lisandid');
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
    return $o.pp201000_partners($c,$rows,$dv,$dx); // v20.10: auth/os-partner-v201000.php
}
