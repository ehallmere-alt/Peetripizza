<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.10 — Robinsoni OS → Tooted → «Partneritele» (owner 24.12, iPhone photo: «Тут добавь лого партнеров и выровняй и
 * сделай информативней»): logo, one row per product with a bar and its share, whole products and extra toppings counted apart,
 * ▲▼ against the period before, dough as rows instead of one long line that ran off the screen.
 * Logos (24.12.2026): Nõo from noo.ee, Balbiino from balbiino.ee, Pepsi from Wikimedia Commons «Pepsi 2023» (pepsi.com is closed to our
 * server), Kulukaubandus from kulukaubandus.ee (27.12.2026). A logo uploaded in Frantsiis → Partnerid always wins. Reads only our own files, sends nothing.
 */
const PP201000_LOGO=['nõo'=>'noo','noo'=>'noo','balbi'=>'balbiino','pepsi'=>'pepsi','kulukaubandus'=>'kulukaubandus-v209950'];

/** Logo tile 92×56: the owner's upload, our file by the name, or the name's first letters. */
function pp201000_logo(string $id,array $p): string {
    $e='pp19320_e';$t=mb_strtolower(trim((string)($p['title']??'')),'UTF-8');
    if(($p['photo']??'')!=='')return '<span class="lg10"><img src="?v=fr-file&amp;s=partnerid&amp;id='.$e($id).'&amp;k=photo&amp;h='.$e($p['photo']).'" alt="" loading="lazy"></span>';
    foreach(PP201000_LOGO as $k=>$f)if(preg_match('/^'.$k.'/u',$t))return '<span class="lg10 full10"><img src="../assets/partner-'.(str_contains($f,'-v')?$f:$f.'-v201000').'.png" width="92" height="56" alt=""></span>';
    return '<span class="lg10 tx10" aria-hidden="true">'.$e(mb_strtoupper(mb_substr($t,0,2,'UTF-8'),'UTF-8')).'</span>';
}
/** «Coca Cola or Pepsi» and «Pepsi or Coca Cola» are one product of the site: same words in a fixed order. */
function pp201000_name(string $n): string {
    $a=preg_split('/\s+(?:or|või)\s+/iu',trim($n))?:[$n];if(count($a)<2)return trim($n);
    usort($a,'strcasecmp');return implode(' või ',$a);
}
/** pp19320_partner_sales() split: ['z'=>products, 'x'=>toppings, 'l'=>[[name, topping?, pieces]]] biggest first. */
function pp201000_split(array $items): array {
    $m=[];foreach($items as $n=>$q){$n=(string)$n;$x=str_starts_with($n,'+ ');$n=pp201000_name($x?substr($n,2):$n);$k=($x?'x':'z').mb_strtolower($n,'UTF-8');$m[$k]??=[$n,$x,0];$m[$k][2]+=(int)$q;}
    $l=array_values(array_filter($m,static fn($r)=>$r[2]>0));usort($l,static fn($a,$b)=>[$b[2],$a[0]]<=>[$a[2],$b[0]]);
    $s=static fn(bool $x):int=>array_sum(array_map(static fn($r)=>$r[1]===$x?$r[2]:0,$l));
    return ['z'=>$s(false),'x'=>$s(true),'l'=>$l];
}
/**
 * $c: as pp19320_tooted_html() + P (previous period), cmp (is it comparable), xok (toppings were already counted then).
 * $rows: partner id => ['p'=>partner,'s'=>sales]; $dv tubs, $dx other dough [name => pieces].
 */
function pp201000_partners(array $c,array $rows,int $dv,array $dx): string {
    $e='pp19320_e';$n=static fn(int $v):string=>number_format($v,0,',',' ');$none='';$has=false;$tops=false;
    $o='<section class="panel wide par320" id="partner320"><header><h2>'.pp1895_ico('shop').'Tarnijatele</h2>'.($c['pmini'])('partner320').'</header><ul class="pa10">';
    uasort($rows,static fn($a,$b)=>[$b['s']['n'],$a['p']['title']]<=>[$a['s']['n'],$b['p']['title']]);
    foreach($rows as $pid=>$r){$pid=(string)$pid;$S=pp201000_split($r['s']['items']);$sum=$S['z']+$S['x'];
        $hd='<a class="hd10" href="?v=fr&amp;s=partnerid&amp;id='.$e($pid).'">'.pp201000_logo($pid,$r['p']).'<span class="n"><b>'.$e(preg_replace('/\bBalbino\b/u','Balbiino',(string)$r['p']['title'])).'</b>'.($r['p']['what']!==''?'<small>'.$e($r['p']['what']).'</small>':'').'</span>';
        if($sum<=0){$none.=($none===''?'':', ').'<a href="?v=fr&amp;s=partnerid&amp;id='.$e($pid).'">'.$e($r['p']['title']).'</a>';continue;}
        $has=true;$tops=$tops||$S['x']>0;$d='';
        if(!empty($c['cmp'])&&($S['x']===0||!empty($c['xok']))){$b=pp19320_partner_sales((array)($c['P']['z']??[]),(array)($c['P']['x']??[]),pp19320_partner_kw($r['p']));$d=pp1869_delta((float)$sum,(float)$b['n']);}
        $o.='<li>'.$hd.'<span class="qq10"><b class="q">'.$n($sum).' tk</b>'.$d.'</span></a>';
        if($S['x']>0&&$S['z']>0)$o.='<p class="sp10"><span><b>'.$n($S['z']).'</b> toodet</span><span><b>'.$n($S['x']).'</b> lisandit</span></p>';
        $mx=$S['l'][0][2];$row=static fn(array $x):string=>'<li><span class="nm">'.$e($x[0]).($x[1]?' <i>lisand</i>':'').'</span>'.pp1861_hbar($x[2]*100/$mx,$x[1]?'x10':'').'<b>'.$n($x[2]).'</b><small>'.(int)round($x[2]*100/$sum).'%</small></li>';
        $o.='<ol>'.implode('',array_map($row,array_slice($S['l'],0,5))).'</ol>';
        if(count($S['l'])>5)$o.='<details class="mr10"><summary>Veel '.(count($S['l'])-5).'</summary><ol>'.implode('',array_map($row,array_slice($S['l'],5))).'</ol></details>';
        $o.='</li>';}
    if($dv||$dx){arsort($dx);$L=[];if($dv>0)$L[]=['jahutatud',pp19180_vanni($dv)];foreach($dx as $k=>$q)if($q>0)$L[]=[pp19370_name((string)$k),$n((int)$q)];
        $o.='<li class="dg10"><a class="hd10" href="?v=tainas&amp;p='.$e($c['pk']).'"><span class="lg10 ic10" aria-hidden="true">'.pp1895_ico('dough').'</span><span class="n"><b>Tainas</b><small>Kodulehelt tellitud</small></span></a><dl>';
        foreach($L as [$k,$v])$o.='<div><dt>'.$e(mb_strtoupper(mb_substr($k,0,1,'UTF-8'),'UTF-8').mb_substr($k,1,null,'UTF-8')).'</dt><dd>'.$e($v).'</dd></div>';$o.='</dl></li>';}
    $o.='</ul>'.($none!==''?'<p class="zero91">Toodete nimedes ei leitud: '.$none.'.</p>':''); // v21.0.91: one line; cheese and sauces are bought, but no product is called that
    if($has)$o.='<p class="hint">Leitakse toote nime järgi. '.($tops?'Toode on terve pitsa või jook, lisand on kliendi juurde valitud. Liha kogust kilodes siit ei näe. ':'').(($c['boss']??true)?'Märksõnad: Tainas ja ost → Tarnijad.':'').'</p>';
    return $o.'</section>';
}
