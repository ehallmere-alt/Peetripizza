<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.53 (208) — owner 26.12: one order for a print shop. The owner chooses sheets, sizes and how many; the browser makes a PDF of
 * every sheet and pizzeria (assets/os-trykikoda-v204500.js), one ZIP and the text of the letter. OS sends nothing: the owner sends it.
 * private_data/os-tellimus-v205300.json {id:{at, got, r:[{o:kind, k:campaign, s:size, c:{pizzeria:pieces}}]}}: what was ordered, no prices, no addresses.
 */
const PP205300_ORD='os-tellimus-v205300.json';
/** Finished size in mm and how many times bigger than the sheet in OS. */
const PP205300_SIZE=['A4'=>[210,297,1],'A3'=>[297,420,1.41428571],'A2'=>[420,594,2]];
/** kind => [name, sizes, words of a size that is not A2–A4, one file for all pizzerias] */
const PP205300_ASI=['menuu'=>['Menüü, kahepoolne',['A4'],'',false],'voldik'=>['Voldik, kahepoolne, kaks murret',['A4'],'',false],'suur'=>['Suur menüü, saali seinale',['A3'],'297 × 420 mm',false],'laud'=>['Menüü lauale',['A6'],'105 × 148,5 mm',false],
    'top3'=>['Meie top 3',['A4','A3','A2'],'',false],'aitah'=>['Aitäh!',['A4','A3','A2'],'',false],'boonus'=>['Boonused, ainult Peetri Pizza',['A4','A3','A2'],'',true],
    'ajad'=>['Lahtiolekuajad',['A4','A3'],'',false],'kleebis'=>['Kleebis karbile',['kleebis'],'70 × 37 mm',false],'pitser'=>['Pitser karbile',['kleebis'],'70 × 37 mm',false],'retseptid'=>['Retseptid kööki',['A3'],'297 × 420 mm',false],'kalender'=>['Kalender kööki',['A3'],'297 × 420 mm',false]];
const PP205300_KEEP=60;

/** @return array<string,array{at:int,got:int,r:list<array>}> newest first */
function pp205300_orders(): array {
    static $m=null;$f=pp1881m_file(PP205300_ORD);clearstatcache(true,$f);$t=(int)@filemtime($f).'|'.(int)@filesize($f);if($m!==null&&$m[0]===$t)return $m[1];
    $o=[];foreach(pp1881m_read(PP205300_ORD) as $id=>$x)if(is_array($x)&&is_array($x['r']??null))$o[(string)$id]=['at'=>(int)($x['at']??0),'got'=>(int)($x['got']??0),'r'=>array_values(array_filter($x['r'],'is_array'))];
    uasort($o,static fn($a,$b)=>$b['at']<=>$a['at']);$m=[$t,$o];return $o;
}
/** What may be ordered now: key => [name, sizes, words, one file, pizzerias, address of the sheet without the pizzeria] */
function pp205300_list(array $ids,string $today,string $k): array {
    $o=[];foreach(pp19950_visible($ids) as $id=>$r)if($r['to']>=$today||(string)$id===$k)foreach(pp19950_brands($r['ids']) as $br=>$I)
        $o['k-'.$id.'-'.$br]=['Kampaania: '.$r['t'].', plakat',['A2','A3','A4'],'',false,$I,'v=plakat&k='.$id.'&br='.$br.'&p='];
    foreach(PP205300_ASI as $a=>[$n,$s,$w,$one]){$I=$a==='boonus'?array_values(array_filter($ids,static fn($i)=>pp1848_brand($i)!=='pappa')):$ids;if($I)$o[$a]=[$n,$s,$w,$one,$I,'v=trykised&osa='.$a.'&id='];}
    return $o;
}
/** From the page after the files are made. Returns the id of the order or ''. */
function pp205300_order_save(array $p,array $scope): string {
    $J=json_decode(is_string($p['r']??null)&&strlen($p['r'])<200000?$p['r']:'',true);if(!is_array($J))return '';$scope=array_map('intval',$scope);$R=[];$K=pp19950_visible($scope);
    foreach(array_slice($J,0,60) as $x){if(!is_array($x)||!is_string($x['o']??null)||!is_string($x['s']??null)||!is_array($x['c']??null))continue;$o=$x['o'];$k='';
        if(preg_match('/^k-([a-f0-9]{8})-(peetri|pappa)$/D',$o,$m)&&isset($K[$m[1]])){$k=$m[1];$o='plakat';$sz=array_keys(PP205300_SIZE);}elseif(isset(PP205300_ASI[$o]))$sz=PP205300_ASI[$o][1];else continue;
        if(!in_array($x['s'],$sz,true))continue;$C=[];foreach($x['c'] as $i=>$n)if(in_array((int)$i,$scope,true)&&is_int($n)&&$n>=1&&$n<=9999)$C[(string)(int)$i]=$n;
        if($C)$R[]=['o'=>$o,'s'=>$x['s'],'c'=>$C]+($k!==''?['k'=>$k,'t'=>$K[$k]['t']]:[]);}
    if(!$R)return '';$id=bin2hex(random_bytes(4));
    return pp19950_update(PP205300_ORD,static function(array $j)use($id,$R):array{$j[$id]=['at'=>time(),'got'=>0,'r'=>$R];uasort($j,static fn($a,$b)=>(int)($b['at']??0)<=>(int)($a['at']??0));return array_slice($j,0,PP205300_KEEP,true);})?$id:'';
}
function pp205300_order_post(array $p): string {
    $id=is_string($p['id']??null)?$p['id']:'';$w=$p['what']??'';
    $ok=pp19950_update(PP205300_ORD,static function(array $j)use($id,$w):?array{if(!isset($j[$id]))return null;if($w==='del')unset($j[$id]);elseif($w==='kohal')$j[$id]['got']=time();elseif($w==='tagasi')$j[$id]['got']=0;else return null;return $j;});
    return 'v=trykised&osa=tellimus&ok53='.($ok?'1':'viga').'#vanad53';
}
/** ?v=trykised&osa=tellimus, only the owner. $c as in pp203400_page. */
function pp205300_order_page(array $c): string {
    $e='pp203400_e';$ids=array_map('intval',$c['ids']);$g=$c['get'];$k=is_string($g['k']??null)?$g['k']:'';$today=$c['now']->format('Y-m-d');$tz=$c['tz'];$L=pp205300_list($ids,$today,$k);$K=pp19950_all();$pre=$K[$k]['ids']??null;
    $o=pp19950_tabs('trykised',true).'<p class="st19-backlink">'.pp19980_back($pre!==null?'?v=kampaaniad&k='.$k:'?v=trykised',$pre!==null?'Kampaania':'Trükised').'</p>';
    if(!$ids)return $o.'<section class="panel wide"><p class="empty">Pitseeriaid pole.</p></section>';
    $m=$g['ok53']??'';if($m==='1'||$m==='viga')$o.='<p class="msg86'.($m==='1'?' ok':'').'" role="status">'.($m==='1'?'Salvestatud.':'Ei salvestunud. Proovi uuesti.').'</p>';
    $o.='<section class="panel wide tl53" id="tl53" data-csrf="'.$e($c['csrf']).'" data-paev="'.$today.'"><header><h2>Tellimus trükikojale</h2></header><p>Vali trükised ja kogused. OS teeb failid ja kirja teksti, saadad ise.</p><h3>Mida</h3><ul class="as53">';
    $h='';foreach($L as $a=>[$n,$S,$w,$one,$I,$u]){$on=$pre!==null&&str_starts_with($a,'k-'.$k.'-');$two=count($I)<count($ids)&&str_starts_with($a,'k-');
        $o.='<li data-a="'.$a.'" data-u="'.$e($u).'" data-n="'.$e($n).'" data-p="'.implode(',',$I).'"'.($one?' data-one="1"':'').($w!==''?' data-w="'.$e($w).'"':'').'><label class="n53"><input type="checkbox"'.($on?' checked':'').'>'.(isset(PP205300_ASI[$a])?'<i class="im64">'.pp204000_pic($I&&count(array_filter($I,static fn($i)=>pp1848_brand($i)==='pappa'))===count($I)?'pappa':'peetri',$a).'</i>':pp208900_poster(str_ends_with($a,'pappa')?'pappa':'peetri',(string)($K[substr($a,2,8)]['pic']??''))).'<b>'.$e(str_starts_with($a,'k-')?(string)($K[substr($a,2,8)]['t']??$n):$n).(str_starts_with($a,'k-')?'<small>Kampaania plakat'.($two?'':'</small>'):'').($two?' · '.count($I).' '.(count($I)===1?'pitseeria':'pitseeriat').(str_ends_with($a,'pappa')?', Pappa Pizza':'').'</small>':'').'</b></label>'
            .(count($S)>1?'<label class="s53">Suurus<select>'.implode('',array_map(static fn($s)=>'<option>'.$s.'</option>',$S)).'</select></label>':'<span class="s53" data-s="'.$S[0].'">'.($w!==''?$w:$S[0]).'</span>')
            .'<label class="q53n">Igale<input type="number" min="1" max="9999" inputmode="numeric" value="'.(str_starts_with($a,'k-')?2:($S[0]==='kleebis'?500:($a==='laud'?20:($a==='voldik'?100:($a==='menuu'?4:1))))).'"> tk</label></li>';}
    $o.='</ul><details class="ku53"><summary><b>Kuhu</b><span id="kn53"></span><i class="chev81" aria-hidden="true"></i></summary><p><button type="button" class="q53" id="all53">Kõik</button> <button type="button" class="q53" id="none53">Mitte ühtegi</button></p><ul class="ko53">';
    foreach($ids as $i)$o.='<li><label><input type="checkbox" value="'.$i.'"'.($pre===null||in_array($i,$pre,true)?' checked':'').'>'.($c['brandChip'])($i).'<span>'.$e(($c['nameOf'])($i)).'</span></label></li>';
    $o.='</ul></details><details class="mx53"><summary>Pitseeriale oma kogus</summary><div id="mx53"></div></details>'
        .'<label class="mk53">Märkus trükikojale<textarea id="mk53" maxlength="500" rows="3" placeholder="Nt: paber 170 g, tarne ühes pakis, vaja 5. jaanuariks"></textarea></label>'
        .'<p class="sum53" id="sum53" role="status"></p><button type="button" class="btn30" id="go53">Tee tellimus</button><noscript><p class="empty">Selleks on vaja JavaScripti.</p></noscript></section>'
        .'<section class="panel wide tl53" id="ok53" hidden><header><h2>Tellimus on valmis</h2></header><p id="fi53"></p><ul id="ou53" class="ou53"></ul><label class="mk53">Kirja tekst<textarea id="tx53" rows="14"></textarea></label><button type="button" class="btn30" id="cp53">Kopeeri tekst</button> <button type="button" class="q53" id="dl53">Laadi failid uuesti</button><p class="hint30">Lisa kirjale allalaaditud ZIP. OS ei saada midagi ise.</p></section><div id="tm53" class="tm53" aria-hidden="true"></div>';
    $O=pp205300_orders();if($O){$o.='<section class="panel wide tl53" id="vanad53"><header><h2>Varasemad tellimused</h2></header><ul class="va53">';
        foreach($O as $id=>$x){$n=0;$P=[];$W=[];foreach($x['r'] as $r){$q=array_sum((array)$r['c']);$n+=$q;foreach((array)$r['c'] as $i=>$_)$P[$i]=1;$W[]=(isset($r['k'])?'Kampaania: '.($r['t']??'').', plakat':(PP205300_ASI[$r['o']][0]??$r['o'])).' '.(isset(PP205300_SIZE[$r['s']])||$r['s']==='A6'?$r['s'].' ':'').$q.' tk';}
            $f=static fn(string $w,string $t,string $cl=''):string=>'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="tl53b"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="what" value="'.$w.'"><button type="submit"'.($cl!==''?' class="'.$cl.'"':'').'>'.$t.'</button></form>';
            $o.='<li><div><b>'.(new DateTimeImmutable('@'.$x['at']))->setTimezone($tz)->format('j.m.Y').'</b> <em class="'.($x['got']?'k53':'w53').'">'.($x['got']?'Kohal '.pp205300_day($x['got'],$tz):'Pole saabunud').'</em><small>'.$e(implode(' · ',$W)).' · '.count($P).' '.(count($P)===1?'pitseeria':'pitseeriat').'</small></div><div class="a53">'.($x['got']?'':$f('kohal','Saabus')).'</div><details class="mu54"><summary>Muuda</summary><div class="a53">'.($x['got']?$f('tagasi','Pole saabunud'):'').$f('del','Kustuta tellimus','q53').'</div></details></li>';}
        $o.='</ul></section>';}
    return $o;
}
