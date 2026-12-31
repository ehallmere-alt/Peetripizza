<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.53 (206) — owner 26.12: is a campaign ready to start? On the page of a campaign: poster, screens, price on the website,
 * kitchens. Screens and kitchens are read from OS itself, the price from our saved copy of the website menu (the website is only read).
 * The poster on the wall and a price looked at by a person are the owner's own ticks:
 * private_data/os-valmis-v205300.json {campaign:{plakat:{at}, hind:{at, s: what was compared}}}. A changed price takes the tick away.
 */
const PP205300_FILE='os-valmis-v205300.json';
const PP205300_ICO=['ok'=>'korras','todo'=>'tegemata','wait'=>'ootab','info'=>'pole vaja'];

function pp205300_marks(string $k): array {$x=pp1881m_read(PP205300_FILE)[$k]??[];return is_array($x)?$x:[];}
function pp205300_day(int $t,DateTimeZone $tz): string {return (new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('j.m');}
/** «6,50 €» → 650; words → null. */
function pp205300_cents(string $p): ?int {return preg_match('/^(\d{1,4}),(\d{2}) €$/u',$p,$m)?(int)$m[1]*100+(int)$m[2]:null;}
/** Price of a product at a pizzeria: ['c'=>cents|null, 'at'=>time of the copy] or null when we have no copy. $ask = the copy may be refreshed. */
function pp205300_site(int $id,string $name,callable $nameOf,int $now,bool $ask): ?array {
    $br=pp1848_brand($id);$site='';
    if($ask)$sl=pp204500_slug($id,$nameOf,$now);
    else{if(function_exists('pp1815_upstream_list'))foreach(pp1815_upstream_list() as $l)if(is_array($l)&&(int)($l['id']??0)===$id)$site=(string)($l['name']??'');
        $sl=pp19880_match([$site,$nameOf($id)],(array)(pp19880_read($br.'-list')['d']??[]),$br==='pappa');}
    if($sl===null)return null;$m=pp204500_menu($br,$sl,$now,$ask);if(!is_array($m['d']??null))return null;$key=pp203000_key($name);
    foreach(pp204500_prices($m['d']) as $n=>$c)if(pp203000_key((string)$n)===$key)return ['c'=>$c,'at'=>(int)($m['at']??0)];
    return ['c'=>null,'at'=>(int)($m['at']??0)];
}
/** @return list<array{id:string,st:string,name:string,text:string}> */
function pp205300_checks(string $k,array $r,DateTimeImmutable $now,callable $nameOf,bool $ask): array {
    $o=[];$M=pp205300_marks($k);$tz=$now->getTimezone();$ids=array_map('intval',$r['ids']);$soon=$now->format('Y-m-d')<$r['from'];$nm=static fn(array $a):string=>implode(', ',array_map($nameOf,$a));
    // poster
    $ord=null;foreach(pp205300_orders() as $x)if(in_array($k,array_column($x['r'],'k'),true)){$ord=$x;break;}
    if(!empty($M['plakat']['at']))$o[]=['id'=>'plakat','st'=>'ok','name'=>'Plakat','text'=>'On väljas, märgitud '.pp205300_day((int)$M['plakat']['at'],$tz)];
    elseif($ord)$o[]=['id'=>'plakat','st'=>'wait','name'=>'Plakat','text'=>$ord['got']?'Tuli trükikojast '.pp205300_day($ord['got'],$tz).'. Kas on juba väljas?':'Tellimuse fail tehtud '.pp205300_day($ord['at'],$tz).', saabumist pole märgitud'];
    else $o[]=['id'=>'plakat','st'=>'todo','name'=>'Plakat','text'=>'Prindi ise või telli trükikojast'];
    // screens
    $E=pp203800_read();$S=array_filter($E['s'],static fn($s)=>in_array((int)$s['id'],$ids,true));$seen=pp1881m_read(PP203800_SEEN);$on=0;$off=[];$dead=[];
    foreach($S as $sid=>$s){$t=$nameOf((int)$s['id']).', '.$s['n'];if(!($E['k'][$s['k']]['ak']??1))$off[]=$t;elseif($now->getTimestamp()-(int)($seen[$sid][0]??0)>86400)$dead[]=$t;else $on++;}
    if(!$S)$o[]=['id'=>'ekraan','st'=>'info','name'=>'Ekraanid','text'=>'Nendes pitseeriates OS-i ekraane pole'];
    elseif(pp203400_alcohol($r['t'].' '.$r['d'].' '.($r['tn']??'')))$o[]=['id'=>'ekraan','st'=>'info','name'=>'Ekraanid','text'=>'Alkoholi kampaaniat ekraanil ei näidata'];
    else $o[]=['id'=>'ekraan','st'=>$on===count($S)?'ok':'todo','name'=>'Ekraanid','text'=>$on.' / '.count($S).($soon?' valmis, pilt ilmub ise '.pp19950_range($r['from'],$r['from']):' näitab').($off?'. Kampaaniad on kavas välja lülitatud: '.implode('; ',$off):'').($dead?'. Ööpäev vaikne: '.implode('; ',$dead):'')];
    // price on the website
    if($r['p']!==''){
        $c=pp205300_cents($r['p']);$tn=(string)($r['tn']??'');$P=[];$at=0;$same=0;$other=[];$none=[];$miss=[];$i=0;
        if($c!==null&&$tn!=='')foreach($ids as $id){$x=pp205300_site($id,$tn,$nameOf,$now->getTimestamp(),$ask&&$i++<4);
            if(!$x)$miss[]=$id;else{$at=$at?min($at,$x['at']):$x['at'];$P[$id]=$x['c'];if($x['c']===$c)$same++;elseif($x['c']===null)$none[]=$id;else $other[pp203400_eur($x['c'])][]=$id;}}
        $sig=substr(hash('sha256',json_encode([$r['p'],$tn,$P])),0,16);$m=$M['hind']??[];
        if($c===null||$tn==='')$t=$tn===''?'Vaata ise. Kui valid kampaanias toote, võrdleb OS ise':'Hind on sõnadega, vaata ise';
        else{$L=[];if($same)$L[]='Sama '.$same.' / '.count($ids);foreach($other as $e=>$a)$L[]='kodulehel '.$e.(count($ids)>1?': '.$nm($a):'');if($none)$L[]='kodulehel toodet pole: '.$nm($none);if($miss)$L[]='menüü koopiat pole: '.$nm($miss);
            if($other)$L[]='Kampaanias '.$r['p'];
            $t=implode('. ',$L).($at?'. Koopia '.(new DateTimeImmutable('@'.$at))->setTimezone($tz)->format('j.m H:i'):'');$t=mb_strtoupper(mb_substr($t,0,1,'UTF-8'),'UTF-8').mb_substr($t,1,null,'UTF-8');}
        $ok=$c!==null&&$tn!==''&&$same===count($ids);$by=!$ok&&hash_equals($sig,(string)($m['s']??''));
        $o[]=['id'=>'hind','st'=>$ok||$by?'ok':'todo','name'=>'Hind kodulehel','text'=>$by?'Sinu vaadatud '.pp205300_day((int)$m['at'],$tz).'. '.$t:$t,'sig'=>$sig,'by'=>$by];
    }
    // kitchens
    $t=$r['task']!==''?(pp1881m_tasks()[$r['task']]??null):null;$d=$t?array_keys((array)($t['done']??[])):[];$left=array_values(array_filter($ids,static fn($i)=>!in_array($i,array_map('intval',$d),true)));
    if($r['task']==='')$o[]=['id'=>'kook','st'=>'todo','name'=>'Köök teab','text'=>'Köökidele pole saadetud'];
    elseif(!$t)$o[]=['id'=>'kook','st'=>'ok','name'=>'Köök teab','text'=>'Ülesanne saadeti'];
    else $o[]=['id'=>'kook','st'=>$left?'wait':'ok','name'=>'Köök teab','text'=>(count($ids)-count($left)).' / '.count($ids).($left?'. Pole vajutanud „Tehtud”: '.$nm($left):' vajutas „Tehtud”')];
    return $o;
}
function pp205300_left(array $C): int {return count(array_filter($C,static fn($x)=>in_array($x['st'],['todo','wait'],true)));}
/** The box on the page of a campaign. */
function pp205300_box(string $k,array $r,array $c): string {
    $e='pp19950_e';$now=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz']);$C=pp205300_checks($k,$r,$now,$c['nameOf'],true);$n=pp205300_left($C);$boss=(bool)$c['boss'];
    $btn=static fn(string $what,string $label,array $x=[],string $cl=''):string=>'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="vl53"><input type="hidden" name="what" value="'.$what.'"><input type="hidden" name="k" value="'.$k.'">'.implode('',array_map(static fn($a,$b)=>'<input type="hidden" name="'.$a.'" value="'.$e($b).'">',array_keys($x),$x)).'<button type="submit"'.($cl!==''?' class="'.$cl.'"':'').'>'.$label.'</button></form>';
    $o='<div class="vl53" id="valmis53"><h3>Kas kampaania on valmis? <em class="'.($n?'w53':'k53').'">'.($n?'Puudu '.$n:'Kõik valmis').'</em></h3>';
    $m=(string)(is_string($c['get']['ok53']??null)?$c['get']['ok53']:'');
    if($m==='1'&&time()-(int)(pp205300_marks($k)['hind']['at']??0)<30)foreach($C as $x)if($x['id']==='hind'&&$x['st']==='todo')$m='vana'; // v21.0.54: the price on the site changed while the page was open: the tick does not hold
    $T=['1'=>'Salvestatud.','kook'=>'Köögid näevad ülesannet 2 minuti jooksul.','vana'=>'Hind muutus vahepeal. Vaata uuesti.','viga'=>'Ei salvestunud. Proovi uuesti.'];
    if(isset($T[$m]))$o.='<p class="msg86'.(in_array($m,['1','kook'],true)?' ok':'').'" role="status">'.$T[$m].'</p>';
    $o.='<ul>';
    foreach($C as $x){$a='';if($boss)switch($x['id'].'|'.$x['st']){
            case 'plakat|todo':$a='<a class="btn95" href="?v=trykised&amp;osa=tellimus&amp;k='.$k.'">Telli trükk</a>'.$btn('plakat','On väljas');break;
            case 'plakat|wait':$a='<a class="btn95" href="?v=trykised&amp;osa=tellimus#vanad53">Tellimus</a>'.$btn('plakat','On väljas');break;
            case 'plakat|ok':$a=$btn('plakat','Võta tagasi',['off'=>'1'],'q53');break;
            case 'ekraan|todo':$a='<a class="btn95" href="?v=ekraanid">Ekraanid</a>';break;
            case 'hind|todo':$a=$btn('hind','Vaatasin üle',['s'=>$x['sig']]);break;
            case 'hind|ok':if($x['by'])$a=$btn('hind','Võta tagasi',['off'=>'1'],'q53');break;
            case 'kook|todo':$a=$btn('kook','Saada köökidele');break;}
        $o.='<li class="'.$x['st'].'53"><i aria-hidden="true"></i><div><b>'.$x['name'].'<span class="sr41"> '.PP205300_ICO[$x['st']].'</span></b><small>'.$e($x['text']).'</small></div>'.($a!==''?'<div class="a53">'.$a.'</div>':'').'</li>';}
    return $o.'</ul></div>';
}
/** The small word in the list of campaigns. */
function pp205300_chip(string $k,array $r,array $c): string {
    $n=pp205300_left(pp205300_checks($k,$r,(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz']),$c['nameOf'],false));
    return $n?'<em class="w53">Puudu '.$n.'</em>':'<em class="k53">Valmis</em>';
}
/** Rows of the bell: campaigns that start in 3 days and are not ready. The website is not asked. */
function pp205300_bell(array $ids,DateTimeImmutable $now): array {
    $o=[];$t=$now->format('Y-m-d');$to=$now->modify('+3 days')->format('Y-m-d');
    try{$N=null;foreach(pp19950_visible($ids) as $k=>$r){if($r['from']<=$t||$r['from']>$to)continue;
        if($N===null){$N=[];foreach(pp1815_locations() as $l)$N[(int)$l['id']]=(string)$l['name'];foreach(pp_locations() as $l)$N[(int)$l['id']]=(string)$l['name'];foreach(pp1847_overrides()['names'] as $i=>$n)$N[(int)$i]=(string)$n;}
        $n=pp205300_left(pp205300_checks((string)$k,$r,$now,static fn(int $i):string=>$N[$i]??('Pitseeria '.$i),false));if($n)$o[]=[(string)$k,$r['t'].pp202500_left($r,'tulemas',$t).', puudu '.$n];}
    }catch(Throwable $x){return [];}
    return $o;
}
/** The owner's buttons. */
function pp205300_post(array $p,array $scope): string {
    $k=is_string($p['k']??null)?$p['k']:'';$r=pp19950_visible($scope,true)[$k]??null;$what=(string)(is_string($p['what']??null)?$p['what']:'');if(!$r)return 'v=kampaaniad';$back='v=kampaaniad&k='.$k.'&ok53=';
    if($what==='kook'){
        if($r['task']!==''||!empty($r['dr']))return $back.'viga#valmis53';
        $id=pp19950_send($r);if($id==='')return $back.'viga#valmis53';
        $ok=pp19950_update('os-kampaaniad-v19950.json',static function(array $j)use($k,$id):?array{if(!isset($j['k'][$k])||($j['k'][$k]['task']??'')!=='')return null;$j['k'][$k]['task']=$id;return $j;});
        if(!$ok)pp1881m_task_del($id);return $back.($ok?'kook':'viga').'#valmis53';
    }
    if(!in_array($what,['plakat','hind'],true))return $back.'viga#valmis53';
    $off=!empty($p['off']);$v=['at'=>time()];
    if($what==='hind'&&!$off){$v['s']=(string)(is_string($p['s']??null)?$p['s']:'');if(!preg_match('/^[a-f0-9]{16}$/D',$v['s']))return $back.'viga#valmis53';}
    $live=pp19950_all();
    $ok=pp19950_update(PP205300_FILE,static function(array $j)use($k,$what,$off,$v,$live):array{$j=array_intersect_key($j,$live);if($off)unset($j[$k][$what]);else $j[$k][$what]=$v;if(empty($j[$k]))unset($j[$k]);return $j;});
    return $back.($ok?'1':'viga').'#valmis53';
}
