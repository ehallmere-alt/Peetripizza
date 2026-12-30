<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.54 (221, owner 26.12) — Frantsiis → «Pitseeria üleandmine»: a pizzeria gets a new owner. What to agree, what to
 * hand over, which logins of the old owner to close and what to check afterwards, with an A4 protocol to sign.
 * What our own files know is ticked by itself (contracts, tablets, saved password, Juhatajad, print computer, orders, complaints, invoices).
 * The kitchen password belongs to the website: only Peetri Pizza can change it, so tablets are logged out only after that is ticked.
 * Owner only. Nothing is sent to the sites. Data: private_data/os-yleandmine-v205400.json (company name, date, ticks; no phone, no passwords).
 */
const PPYL_FILE='os-yleandmine-v205400.json';
const PPYL_MAX=100;
const PPYL_OK=['saved'=>'Salvestatud.','del'=>'Nimekiri kustutatud. Pitseeria jäi alles.','bad'=>'Vali pitseeria, uus omanik ja kuupäev.','dup'=>'Sellel pitseerial on üleandmine juba pooleli.','parool'=>'Enne vaheta kodulehe parool. Vana parooliga saab kohe uuesti sisse.',
    'kout'=>'Tahvlid on välja logitud. Logi sisse uue parooliga.','pass'=>'Vana parool on OS-ist kustutatud.','mgr'=>'Juhataja ei näe seda pitseeriat enam.','agent'=>'Arvuti ei saa enam tšekke. Printer tuleb uuesti ühendada.','fail'=>'Ei saanud salvestada. Proovi uuesti.'];
/** Ticked by hand: key => [title, hint] */
const PPYL_HAND=['kokku'=>['Müük on allkirjastatud','Vana ja uus omanik'],'ruum'=>['Üürileping, elekter ja internet','Uue omaniku nimel'],'inimesed'=>['Töötajad teavad, kes on uus omanik','Uuele töötajale õppetunnid ja eksam'],
    'kaup'=>['Kaup, tainas ja pakendid loetud',''],'seadmed'=>['Seadmed üle vaadatud','Ahi, külmikud, tahvel, arvuti ja printer'],'votmed'=>['Võtmed ja valvekood',''],'kassa'=>['Kassa ja kaarditerminal','Uue ettevõtte nimel'],
    'parool'=>['Kodulehe parool vahetatud','Uue parooli annab ainult %s Pizza'],'kontod'=>['Google Maps, e-post ja sotsiaalmeedia','Vana omanik ei pääse enam ligi'],'arve'=>['Viimane arve vanale omanikule','']];

function ppyl_all(): array {
    $o=[];
    foreach((array)(pp1881m_read(PPYL_FILE)['y']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id)||(int)($r['pid']??0)<1)continue;
        $o[(string)$id]=['pid'=>(int)$r['pid'],'n'=>(string)($r['n']??''),'d'=>pp19950_date_ok((string)($r['d']??''))?(string)$r['d']:'','at'=>(int)($r['at']??0),'done'=>(int)($r['done']??0),
            'm'=>array_map('intval',(array)($r['m']??[])),'mg'=>array_map('strval',(array)($r['mg']??[])),'lp'=>array_map('strval',(array)($r['lp']??[])),'br'=>(string)($r['br']??'')];
    }
    uasort($o,static fn($a,$b)=>[$a['done']>0,$a['d'],$a['at']]<=>[$b['done']>0,$b['d'],$b['at']]);
    return $o;
}
function ppyl_contracts(int $pid): array {return array_filter(pp19280_all('lepingud'),static fn($l)=>(int)$l['pid']===$pid&&empty($l['demo']));}
function ppyl_buyer(int $pid): array {$b=pp19965_data()['b'][$pid]??[];return is_array($b)?$b:[];}

/* the token of the Windows print computer (api/print-agent-v1862.php): it receives tickets with the customer's name and phone */
function ppyl_agent_file(): string {return pp1847_dir().'/print-agents.json';}
function ppyl_agent(int $pid): int {$j=pp1847_json(ppyl_agent_file());$a=is_array($j)?($j[(string)$pid]??null):null;return is_array($a)?max(1,(int)($a['created']??0)):0;}
function ppyl_agent_off(int $pid): bool {
    $l=@fopen(pp1847_dir().'/print-agents.lock','c');if(!$l||!flock($l,LOCK_EX))return false;
    try{
        $j=pp1847_json(ppyl_agent_file());if(!is_array($j)||!isset($j[(string)$pid]))return true;
        unset($j[(string)$pid]);$f=ppyl_agent_file();$tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';
        if(@file_put_contents($tmp,(string)json_encode((object)$j,JSON_UNESCAPED_UNICODE),LOCK_EX)===false||!@rename($tmp,$f)){@unlink($tmp);return false;}
        @chmod($f,0600);return true;
    }finally{flock($l,LOCK_UN);fclose($l);}
}

/** Steps in order: [group, key, title, hint, done, 'hand'|'auto'|'both', link]. 'both' = found by itself, or ticked when it stays as it is. */
function ppyl_steps(array $r,array $pts): array {
    $pid=$r['pid'];$at=$r['at'];$S=[];$m=$r['m'];$brand=pp1848_brand($pid)==='pappa'?'Pappa':'Peetri';
    $hand=static function(string $g,string $k,string $href='')use(&$S,$m,$brand):void{[$t,$h]=PPYL_HAND[$k];$S[]=[$g,$k,$t,sprintf($h,$brand),isset($m[$k]),'hand',$href];};
    $L=ppyl_contracts($pid);$old=array_intersect_key($L,array_flip($r['lp']));$new=array_diff_key($L,$old);$lep='?v=fr&s=lepingud';
    $G='Enne üleandmist';$hand($G,'kokku');
    $S[]=[$G,'uusleping','Uue omaniku leping OS-is','',(bool)$new,'auto',$lep];
    if($r['lp']){$ok=true;foreach($old as $l)if($l['end']===''||$l['end']>$r['d'])$ok=false;$S[]=[$G,'vanaleping','Vana leping lõpetatud','Lõpp hiljemalt üleandmise päeval',$ok,'auto',$lep];}
    $hand($G,'ruum');$hand($G,'inimesed','?v=fr&s=koolitus');
    $G='Üleandmise päeval';foreach(['kaup','seadmed','votmed','kassa'] as $k)$hand($G,$k);
    $G='Sulge vanad sissepääsud';$hand($G,'parool');
    $n=pp19710_kitchen_devices($pid);
    $S[]=[$G,'tahvlid','Vanad tahvlid välja logitud',$n?$n.' '.($n===1?'seade mäletab':'seadet mäletavad').' parooli':'',pp19710_kitchen_epoch($pid)>=max($at,$m['parool']??0)&&isset($m['parool']),'auto',''];
    $p=pp19750_all()[$pid]??null;$S[]=[$G,'osparool','Vana parool OS-ist kustutatud','',!$p||(int)($p['saved']??0)>=$at,'auto',''];
    $M=array_filter(pp1894_managers(),static fn($x,$k)=>in_array((string)$k,$r['mg'],true)&&in_array($pid,$x['ids'],true),ARRAY_FILTER_USE_BOTH);
    if($r['mg'])$S[]=[$G,'juhataja','Vana juhataja õigus',$M?implode(', ',array_column($M,'name')).(count($M)>1?' näevad':' näeb').' seda pitseeriat':'',!$M||isset($m['juhataja']),$M?'both':'auto',''];
    $a=ppyl_agent($pid);if($a||isset($m['arvuti']))$S[]=[$G,'arvuti','Printeri arvuti','Saab tšekid kliendi nime ja telefoniga',!$a||$a>=$at||isset($m['arvuti']),$a&&$a<$at?'both':'auto',''];
    $hand($G,'kontod');
    $G='Kontrolli pärast';$card='?v=kohad&open='.$pid.'#k'.$pid;
    $S[]=[$G,'loeb','OS loeb ise uue parooliga','Sisesta uus parool pitseeria kaardil',$p&&(int)($p['saved']??0)>=$at&&empty($p['bad']),'auto',$card];
    $f=false;foreach((array)($pts[$pid]['days']??[]) as $d=>$x)if($r['d']!==''&&(string)$d>$r['d']&&is_array($x)&&(int)($x['n']??0)>0){$f=true;break;}
    $S[]=[$G,'esimene','Tellimused tulevad uue omaniku ajal','Alates üleandmise järgmisest päevast',$f,'auto','?v=koht&id='.$pid];
    $k=0;foreach(pp19530_all() as $t)if((int)($t['pid']??0)===$pid&&in_array($t['st']??'',['uus','toos'],true)&&empty($t['demo']))$k++;
    $S[]=[$G,'kaebused','Avatud kaebused lahendatud',$k?$k.' '.($k===1?'kaebus ootab':'kaebust ootab').' vastust':'',$k===0,'auto','?v=kaebused'];
    $hand($G,'arve','?v=arved');
    $b=trim((string)(ppyl_buyer($pid)['reg']??''));$S[]=[$G,'ostja','Arved lähevad uuele ettevõttele','Kirjuta uus ostja esimesele arvele',($b!==''&&$b!==$r['br'])||isset($m['ostja']),'both','?v=arved'];
    return $S;
}

function ppyl_post(array $p,array $ids): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';$w=$g('what');$id=$g('y');$all=ppyl_all();$r=$all[$id]??null;
    $put=static fn(string $id,array $r):bool=>pp19950_update(PPYL_FILE,static function(array $j)use($id,$r):?array{$j['y']=(array)($j['y']??[]);if(!isset($j['y'][$id])&&count($j['y'])>=PPYL_MAX)return null;$j['y'][$id]=$r;return $j;});
    $go=static function(string $c,string $h='')use(&$id):string{return 'v=yleandmine'.($id!==''?'&y='.$id:'').($c!==''?'&ok54='.$c:'').($h!==''?'#s95-'.$h:'');};
    if($w==='new'){
        $id='';$pid=(int)$g('pid');$n=pp19950_text($g('n'),80);$d=$g('d');
        if(!in_array($pid,array_map('intval',$ids),true)||$n===''||!pp19950_date_ok($d))return $go('bad');
        foreach($all as $x)if($x['pid']===$pid&&!$x['done'])return $go('dup');
        $mg=[];foreach(pp1894_managers() as $k=>$x)if(in_array($pid,$x['ids'],true))$mg[]=(string)$k;
        $r=['pid'=>$pid,'n'=>$n,'d'=>$d,'at'=>time(),'done'=>0,'m'=>[],'mg'=>$mg,'lp'=>array_map('strval',array_keys(ppyl_contracts($pid))),'br'=>trim((string)(ppyl_buyer($pid)['reg']??''))];
        $x=bin2hex(random_bytes(4));if(!$put($x,$r))return $go('fail');
        $id=$x;return $go('saved');
    }
    if(!$r){$id='';return $go('');}
    $pid=$r['pid'];
    if($w==='del'){if(empty($p['sure']))return $go('');$ok=pp19950_update(PPYL_FILE,static function(array $j)use($id):array{unset($j['y'][$id]);return $j;});if(!$ok)return $go('fail');$id='';return $go('del');}
    if($w==='edit'){$n=pp19950_text($g('n'),80);$d=$g('d');if($n===''||!pp19950_date_ok($d))return $go('bad');$r['n']=$n;$r['d']=$d;return $go($put($id,$r)?'saved':'fail');}
    if($w==='done'){
        if($r['done'])foreach($all as $k=>$x)if((string)$k!==$id&&$x['pid']===$pid&&!$x['done'])return $go('dup');
        $r['done']=$r['done']?0:time();return $go($put($id,$r)?'':'fail');}
    if($w==='tick'){
        $k=$g('s');if(!isset(PPYL_HAND[$k])&&!in_array($k,['juhataja','arvuti','ostja'],true))return $go('');
        if(isset($r['m'][$k]))unset($r['m'][$k]);else $r['m'][$k]=time();
        return $go($put($id,$r)?'':'fail',$k);}
    if($r['done']||empty($p['sure']))return $go(''); // the rest really closes something
    if($w==='kout'){
        if(!isset($r['m']['parool']))return $go('parool');
        pp19710_kitchen_logout($pid);if(pp19710_kitchen_epoch($pid)<$r['m']['parool'])return $go('fail');
        pp19100_log($pid,'kout');return $go('kout');}
    if($w==='pass'){if(!pp19750_del($pid))return $go('fail');pp19100_log($pid,'pass_del');return $go('pass');}
    if($w==='agent'){if(!ppyl_agent_off($pid))return $go('fail');pp19100_log($pid,'agent_del');return $go('agent');}
    if($w==='mgr'){ // only this pizzeria is taken away; a Juhataja left with none is deleted
        $k=$g('key');$M=pp1894_managers();if(!isset($M[$k])||!in_array($k,$r['mg'],true)||!in_array($pid,$M[$k]['ids'],true))return $go('');
        $name=$M[$k]['name'];$did=pp214700_locked(pp1894_mgr_file(),static function()use($k,$pid):bool{$M=pp1894_managers();if(!isset($M[$k]))return true; // v21.0.48
        $M[$k]['ids']=array_values(array_diff($M[$k]['ids'],[$pid]));if(!$M[$k]['ids'])unset($M[$k]);
        return pp1894_managers_save($M);});
        if(!$did)return $go('fail');pp19100_log($pid,'mgr-off',$name);return $go('mgr');}
    return $go('');
}

function ppyl_count(): int {$n=0;foreach(ppyl_all() as $r)if(!$r['done'])$n++;return $n;}

/** The protocol: one A4 sheet to fill in by hand and sign. */
function ppyl_act(array $r,string $name): string {
    $e='pp19950_e';$b=pp1848_brand($r['pid'])==='pappa'?'pappa':'peetri';$old=(string)(ppyl_buyer($r['pid'])['name']??'');$reg=trim((string)(ppyl_buyer($r['pid'])['reg']??''));if($reg!==$r['br'])$old='';
    $o='<article class="yl54a '.$b.'54" aria-label="Üleandmise akt"><header><img src="../assets/brand-'.$b.'-v1895.png" alt="'.($b==='pappa'?'Pappa':'Peetri').' Pizza"><div><h2>Pitseeria üleandmise akt</h2><p>'.$e($name).' · '.ppfr_day($r['d']).'</p></div></header>'
        .'<dl><div><dt>Annab üle</dt><dd>'.$e($old).'</dd></div><div><dt>Võtab vastu</dt><dd>'.$e($r['n']).'</dd></div></dl>'
        .'<table><thead><tr><th>Mida antakse üle</th><th>Kogus</th><th>Korras</th><th>Märkus</th></tr></thead><tbody>';
    foreach(['Võtmed','Ahi','Külmikud ja sügavkülmik','Töölauad ja väike inventar','Tahvel ja laadija','Arvuti ja tšekiprinter','Kassa ja kaarditerminal','Tainas','Kaup','Pakendid','Sildid ja reklaam','Dokumendid ja juhendid','',''] as $x)$o.='<tr><th>'.$x.'</th><td></td><td><i></i></td><td></td></tr>';
    return $o.'</tbody></table><dl><div><dt>Elektri näit</dt><dd></dd></div><div><dt>Vee näit</dt><dd></dd></div></dl><p>Paroole ja valvekoodi siia ei kirjutata.</p><footer><div>Andis üle</div><div>Võttis vastu</div><div>Frantsiisiandja</div></footer></article>';
}

/** $c: csrf, ids, nameOf, pts, today, get */
function ppyl_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$all=ppyl_all();$id=is_string($g['y']??null)?$g['y']:'';$r=$all[$id]??null;$today=(string)$c['today'];$name=static fn(int $p):string=>(string)($c['nameOf'])($p);
    $hid=static fn(string $w,string $y=''):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="yl54"><input type="hidden" name="what" value="'.$w.'">'.($y!==''?'<input type="hidden" name="y" value="'.$y.'">':'');
    $chip=static function(int $p):string{$b=pp1848_brand($p)==='pappa'?'pappa':'peetri';return '<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.($b==='pappa'?'Pappa':'Peetri').' Pizza" width="20" height="20">';};
    if($r&&($g['osa']??'')==='akt')return '<p class="rc251-back fr280-crumb noprint">'.pp19980_back('?v=yleandmine&y='.$id,'Üleandmine').'</p><p class="noprint act95 pr54"><button type="button" class="primary" data-bb99-print>Prindi või salvesta PDF</button></p>'.ppyl_act($r,$name($r['pid']));
    $o='<p class="rc251-back fr280-crumb">'.pp19980_back($r?'?v=yleandmine':'?v=frantsiis',$r?'Pitseeria üleandmine':'Frantsiis').'</p>';
    $m=is_string($g['ok54']??null)?$g['ok54']:'';if(isset(PPYL_OK[$m]))$o.='<p class="msg86'.(in_array($m,['bad','dup','parool','fail'],true)?'':' ok').'" role="status">'.$e(PPYL_OK[$m]).'</p>';
    if($r){
        $S=ppyl_steps($r,$c['pts']);$n=count(array_filter($S,static fn($s)=>$s[4]));$M=pp1894_managers();
        $o.='<section class="panel wide k95 yl54"><header><h2>'.$chip($r['pid']).$e($name($r['pid'])).'</h2><span class="cn95"><b>'.$n.'</b> / '.count($S).'</span></header><p class="off95">Uus omanik '.$e($r['n']).' · '.($r['done']?ppfr_day($r['d']):'üleandmine '.ppfr_due($r['d'],$today)).'</p>'
            .'<progress class="pg95" max="'.count($S).'" value="'.$n.'" aria-label="Tehtud '.$n.' / '.count($S).'"></progress>'.($r['done']?'':pp20700_next($S)).'<div class="act95"><a class="btn95" href="?v=yleandmine&amp;y='.$id.'&amp;osa=akt">Üleandmise akt A4</a></div><div class="gs207">';
        $close=static fn(string $w,string $sum,string $txt,string $yes,string $x=''):string=>'<details class="act danger cl54"><summary>'.$sum.'</summary><form method="post">'.$hid($w,$id).$x.'<input type="hidden" name="sure" value="1"><p>'.$txt.'</p><button type="submit" class="danger">'.$yes.'</button></form></details>';
        $gr='';
        foreach($S as [$G,$k,$t,$h,$ok,$type,$href]){
            if($G!==$gr){$o.=($gr!==''?'</ul></div>':'').'<div><h3>'.$G.'</h3><ul class="sp95">';$gr=$G;}
            $in='<i aria-hidden="true">'.($ok?'✓':'').'</i><span><b>'.$e($t).'</b>'.($h!==''&&!$ok?'<small>'.$e($h).'</small>':'').'</span>';
            $o.='<li id="s95-'.$k.'" class="'.($ok?'on':'').'">';
            if($type==='hand'&&!$r['done'])$o.='<div class="rw54"><form method="post">'.$hid('tick',$id).'<input type="hidden" name="s" value="'.$k.'"><button type="submit" aria-pressed="'.($ok?'true':'false').'">'.$in.'</button></form>'.($href!==''&&!$ok?'<a href="'.$e($href).'">Ava</a>':'').'</div>';
            else $o.='<div>'.$in.'<span class="sr">'.($ok?'tehtud':'tegemata').'</span>'.($href!==''&&!$ok?'<a href="'.$e($href).'">Ava</a>':'').'</div>';
            if(!$r['done']){
                $sg=[];
                if($k==='tahvlid'&&!$ok)$sg[]=isset($r['m']['parool'])?$close('kout','Logi tahvlid välja','Kõik selle pitseeria seadmed unustavad parooli. Köök logib kohe uue parooliga sisse. Ära tee seda tipptunnil.','Jah, logi välja'):'<p class="nt54">Enne vaheta kodulehe parool.</p>';
                if($k==='osparool'&&!$ok)$sg[]=$close('pass','Kustuta vana parool','OS ei loe selle pitseeria müüki, kuni sisestad uue parooli või köök logib sisse.','Jah, kustuta');
                if($k==='juhataja'&&!$ok)foreach($r['mg'] as $x)if(isset($M[$x])&&in_array($r['pid'],$M[$x]['ids'],true)){$last=count($M[$x]['ids'])===1;
                    $sg[]=$close('mgr','Võta õigus ära: '.$e($M[$x]['name']),$last?'See on juhataja ainus pitseeria, seega tema parool kustub.':'Teised pitseeriad jäävad juhatajale alles.','Jah, võta ära','<input type="hidden" name="key" value="'.$e($x).'">');}
                if($k==='arvuti'&&!$ok)$sg[]=$close('agent','Katkesta vana arvuti ühendus','Tšekid ei tule enam sellest arvutist. Ühenda printer uuesti: köögi Seaded → Printer.','Jah, katkesta');
                if($type==='both'&&($r['m'][$k]??0)||$type==='both'&&!$ok)$sg[]='<form method="post">'.$hid('tick',$id).'<input type="hidden" name="s" value="'.$k.'"><button type="submit" class="un54">'.(isset($r['m'][$k])?'Võta märge tagasi':['juhataja'=>'Juhataja jääb tööle','arvuti'=>'Arvuti jääb pitseeriasse','ostja'=>'Arveid ei tehta'][$k]).'</button></form>';
                if($sg)$o.='<div class="sg54">'.implode('',$sg).'</div>';
            }
            $o.='</li>';
        }
        $left=count($S)-$n;
        return $o.'</ul></div></div><div class="act95"><form method="post">'.$hid('done',$id).'<button type="submit" class="'.($r['done']||$left?'':'primary').'">'.($r['done']?'Ava nimekiri uuesti':($left?'Lõpeta, '.$left.' tegemata':'Üleandmine tehtud')).'</button></form></div>'
            .'<div class="ft207"><details class="act"><summary>Muuda andmeid</summary><form method="post" class="f95">'.$hid('edit',$id).'<label>Uus omanik<input name="n" maxlength="80" required value="'.$e($r['n']).'"></label><label>Üleandmise päev<input type="date" name="d" required value="'.$e($r['d']).'"></label><div class="w95 act95"><button type="submit" class="primary">Salvesta</button></div></form></details>'
            .'<details class="act danger"><summary>Kustuta nimekiri</summary><form method="post">'.$hid('del',$id).'<input type="hidden" name="sure" value="1"><p>Pitseeria ise jääb alles.</p><button type="submit" class="danger">Jah, kustuta</button></form></details></div></section>';
    }
    $row='';$old='';$busy=[];
    foreach($all as $k=>$x){$S=ppyl_steps($x,$c['pts']);$n=count(array_filter($S,static fn($s)=>$s[4]));if(!$x['done'])$busy[$x['pid']]=true;$next='';foreach($S as $s)if(!$s[4]){$next=$s[2];break;}
        $li='<li><a href="?v=yleandmine&amp;y='.$k.'"><span class="n95"><b>'.$chip($x['pid']).$e($name($x['pid'])).'</b><small>'.$e($x['n']).' · '.ppfr_day($x['d']).($next!==''&&!$x['done']?' · järgmine: '.$e($next):'').'</small></span><strong>'.$n.' / '.count($S).'</strong></a></li>';
        if($x['done'])$old.=$li;else $row.=$li;}
    if($row!=='')$o.='<section class="panel wide k95"><header><h2>Pooleli</h2></header><ul class="ls95 av95">'.$row.'</ul></section>';
    $op='';foreach($c['ids'] as $p)if(!isset($busy[(int)$p]))$op.='<option value="'.(int)$p.'">'.$e($name((int)$p)).'</option>';
    $o.='<section class="panel wide k95 yl54"><header><h2>Pitseeria üleandmine</h2></header><p>Kui pitseeria omanik vahetub: mida kokku leppida, mida üle anda ja millised vanad sissepääsud sulgeda.</p>'.pp209100_steps([['leping','Kokkulepe'],['votmed','Võtmed ja kaup'],['lukk','Vanad paroolid'],['kontroll','Kontroll']])
        .'<form method="post" class="f95">'.$hid('new').'<label>Pitseeria<select name="pid" required><option value="">Vali…</option>'.$op.'</select></label><label>Uus omanik<input name="n" maxlength="80" required placeholder="Ettevõtte nimi"></label><label>Üleandmise päev<input type="date" name="d" required></label><div class="w95 act95"><button type="submit" class="primary">Alusta</button></div></form></section>';
    if($old!=='')$o.='<details class="act ol95"><summary>Üle antud</summary><ul class="ls95 av95">'.$old.'</ul></details>';
    return $o;
}
