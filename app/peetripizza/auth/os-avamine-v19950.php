<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.95 — Robinsoni OS → Pitseeriad → «+ Uus pitseeria» (owner 24.12 «создание новых точек»).
 * One list per new pizzeria, from an empty room to the first order. Two starts: a completely new pizzeria (its steps before the
 * opening are ticked by hand) or one that already works and only joins Robinsoni OS. What our own files already know is ticked
 * by itself: on the public site list, in Robinsoni OS, tablet / printer / test ticket (setup v18.65), password, Juhataja, first order.
 * A pizzeria is CREATED on the site only by Peetri Pizza; here it is connected when it appears in their public list.
 * Owner only. Data: private_data/os-avamised-v19950.json (name, town, date, ticks). Nothing is sent to the sites.
 */
require_once __DIR__.'/os-kampaania-v19950.php';
const PP19951_MAX=60;
const PP19951_OK=['saved'=>'Salvestatud.','kuup'=>'Salvestatud, aga kuupäev oli vigane: seda ei muudetud.','added'=>'Pitseeria on Robinsoni OS-is.','del'=>'Nimekiri kustutatud. Pitseeria ise jäi alles.','bad'=>'Kirjuta nimi või vali pitseeria nimekirjast.','dup'=>'Sellel pitseerial on avamise nimekiri juba olemas.','fail'=>'Ei saanud salvestada (private_data).'];
/** Ticked by hand, only for a completely new pizzeria. */
const PP19951_HAND=['ruum'=>['Ruum ja üürileping',''],'luba'=>['Toidukäitlemise teavitus või tegevusluba','Küsi PTA-st, kumba vaja on'],'sisse'=>['Ahi, külmikud ja töölauad',''],
    'net'=>['Internet, tahvel ja printer','Tahvel, arvuti ja POS-58 tšekiprinter'],'kassa'=>['Kassa ja kaarditerminal',''],'inimesed'=>['Töötajad leitud ja koolitatud','Frantsiis → Koolitus'],'kaup'=>['Tainas, kaup ja pakendid tellitud','']];

/** id => ['kind'=>'new'|'join','n','b','a','open','pid','m'=>[step=>ts],'done','at'] */
function pp19951_all(): array {
    $o=[];
    foreach((array)(pp1881m_read('os-avamised-v19950.json')['a']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id))continue;
        $o[(string)$id]=['kind'=>($r['kind']??'')==='join'?'join':'new','n'=>(string)($r['n']??''),'b'=>($r['b']??'')==='pappa'?'pappa':'peetri','a'=>(string)($r['a']??''),
            'open'=>pp19950_date_ok((string)($r['open']??''))?(string)$r['open']:'','pid'=>max(0,(int)($r['pid']??0)),'m'=>array_map('intval',(array)($r['m']??[])),'done'=>(int)($r['done']??0),'at'=>(int)($r['at']??0)];
    }
    uasort($o,static fn($a,$b)=>[$a['done']>0,$a['open']?:'9999',$a['at']]<=>[$b['done']>0,$b['open']?:'9999',$b['at']]);
    return $o;
}
function pp19951_site(): array {$o=[];foreach(pp1815_upstream_list() as $u)if(is_array($u)&&(int)($u['id']??0)>0)$o[(int)$u['id']]=['n'=>(string)$u['name'],'r'=>(string)($u['region']??'')];return $o;}
/** Show the pizzeria in Robinsoni OS and on the kitchen login (same as «Lisa mitu korraga»). */
function pp19951_connect(int $pid,string $brand): bool {
    $o=pp1847_overrides();$o['hidden']=array_values(array_diff($o['hidden'],[$pid]));if(!in_array($pid,$o['added'],true))$o['added'][]=$pid;$o['brands'][$pid]=$brand;
    if(!pp1847_save_overrides($o))return false;
    pp19100_log($pid,'add');return true;
}

function pp19951_post(array $p): string {
    $f='os-avamised-v19950.json';$w=(string)($p['what']??'');$id=(string)($p['a']??'');$all=pp19951_all();$r=$all[$id]??null;
    $put=static fn(string $id,array $r):bool=>pp19950_update($f,static function(array $j)use($id,$r):?array{$j['a']=(array)($j['a']??[]);if(!isset($j['a'][$id])&&count($j['a'])>=PP19951_MAX)return null;$j['a'][$id]=$r;return $j;});
    $pidOk=static function(int $pid)use($all,$id):bool{foreach($all as $k=>$x)if((string)$k!==$id&&$x['pid']===$pid)return false;return true;};
    if($w==='new'||$w==='join'){
        $pid=$w==='join'?(int)($p['pid']??0):0;$S=$pid?pp19951_site():[];
        $n=$w==='join'?($S[$pid]['n']??''):pp19950_text($p['n']??'',60);
        if($n==='')return 'v=uus&ok95=bad';
        if($pid&&!$pidOk($pid))return 'v=uus&ok95=dup';
        $b=$pid?(pp19900_site_brand($pid)==='pappa'||pp1921_pappa_guess($n)?'pappa':'peetri'):(($p['b']??'')==='pappa'?'pappa':'peetri');
        $open=(string)($p['open']??'');
        $new=['kind'=>$w,'n'=>$n,'b'=>$b,'a'=>$pid?$S[$pid]['r']:pp19950_text($p['addr']??'',120),'open'=>pp19950_date_ok($open)?$open:'','pid'=>$pid,'m'=>[],'done'=>0,'at'=>time()];
        $id=bin2hex(random_bytes(4));if(!$put($id,$new))return 'v=uus&ok95=fail';
        if($pid&&!pp19951_connect($pid,$b))return 'v=uus&a='.$id.'&ok95=fail';
        return 'v=uus&a='.$id.'&ok95='.($pid?'added':'saved');
    }
    if(!$r)return 'v=uus';
    if($w==='del'){if(empty($p['sure']))return 'v=uus&a='.$id;
        return 'v=uus&ok95='.(pp19950_update($f,static function(array $j)use($id):array{unset($j['a'][$id]);return $j;})?'del':'fail');}
    if($w==='tick'){$s=(string)($p['s']??'');if(!isset(PP19951_HAND[$s]))return 'v=uus&a='.$id;if(isset($r['m'][$s]))unset($r['m'][$s]);else $r['m'][$s]=time();$on52=$r['m'][$s]??0;pp19950_update($f,static function(array $j)use($id,$s,$on52):?array{if(!isset($j['a'][$id]))return null;$j['a'][$id]['m']=(array)($j['a'][$id]['m']??[]);if($on52)$j['a'][$id]['m'][$s]=$on52;else unset($j['a'][$id]['m'][$s]);return $j;});/* v21.0.52: only this tick, the other person's stay */return 'v=uus&a='.$id.'#s95-'.$s;}
    if($w==='link'){$pid=(int)($p['pid']??0);if(!isset(pp19951_site()[$pid]))return 'v=uus&a='.$id.'&ok95=bad';if(!$pidOk($pid))return 'v=uus&a='.$id.'&ok95=dup';
        $r['pid']=$pid;return 'v=uus&a='.$id.'&ok95='.($put($id,$r)&&pp19951_connect($pid,$r['b'])?'added':'fail');}
    if($w==='edit'){$n=pp19950_text($p['n']??'',60);$open=(string)($p['open']??'');if($n==='')return 'v=uus&a='.$id.'&ok95=bad';
        $r['n']=$n;$r['a']=pp19950_text($p['addr']??'',120);$dt=$open===''||pp19950_date_ok($open);if($dt)$r['open']=$open;return 'v=uus&a='.$id.'&ok95='.($put($id,$r)?($dt?'saved':'kuup'):'fail');} // v21.0.54: a wrong date does not take the old one away
    if($w==='done'){$r['done']=$r['done']?0:time();$put($id,$r);return 'v=uus&a='.$id;}
    return 'v=uus&a='.$id;
}

/** Steps in order: [group, key, title, hint, done, 'hand'|'auto', link]. $pts = pizzerias shown in OS. */
function pp19951_steps(array $r,array $site,array $conf,array $pts): array {
    $S=[];$pid=$r['pid'];$in=$pid>0&&isset($conf[$pid]);
    if($r['kind']==='new'){
        foreach(PP19951_HAND as $k=>[$t,$h])$S[]=['Enne avamist',$k,$t,$h,isset($r['m'][$k]),'hand',''];
        $lep=false;if($pid)foreach(pp19280_all('lepingud') as $l)if((int)$l['pid']===$pid&&empty($l['demo']))$lep=true;
        $S[]=['Enne avamist','leping','Frantsiisileping OS-is',$pid?'':'Saab lisada, kui pitseeria on OS-is',$lep,'auto','?v=fr&s=lepingud'];
    }
    $s=$pid?pp1865_status($pid)['steps']:[];$open='?v=kohad&open='.$pid.'#k'.$pid;
    $S[]=['Koduleht ja OS','sait','Kodulehe nimekirjas',$pid?'':'Uue pitseeria loob kodulehele '.($r['b']==='pappa'?'Pappa':'Peetri').' Pizza',$pid>0&&isset($site[$pid]),'auto',''];
    $S[]=['Koduleht ja OS','os','Robinsoni OS-is','',$in,'auto',$in?$open:''];
    if(function_exists('pp217200_get'))$S[]=['Koduleht ja OS','toob','Kes toob','Wolt, Bolt, oma kuller või ei keegi',$in&&pp217200_get($pid)!==null,'auto',$in?'?v=toob#t'.$pid:'']; // v21.0.73
    $S[]=['Köök','tahvel','Tahvel sees ja avakuval','',!empty($s['tablet'])&&!empty($s['home']),'auto',''];
    $S[]=['Köök','printer','Printer ja proovitšekk','',!empty($s['printer'])&&!empty($s['test']),'auto',''];
    $S[]=['Köök','heli','Uue tellimuse heli kuuldud','',!empty($s['sound']),'auto',''];
    $S[]=['Omanik','parool','OS loeb ise','Tellimused ja käive ka siis, kui tahvel on kinni',$in&&pp19750_has($pid),'auto',$in?$open:''];
    $mg=false;if($pid)foreach(pp1894_managers() as $m)if(in_array($pid,$m['ids'],true))$mg=true;
    $S[]=['Omanik','juhataja','Juhatajal on oma parool','',$mg,'auto','?v=pitseeriad#juhatajad'];
    $first=false;if($pid)foreach((array)($pts[$pid]['days']??[]) as $x)if(is_array($x)&&(int)($x['n']??0)>0){$first=true;break;}
    $S[]=['Omanik','esimene','Esimene tellimus','',$first,'auto',$first?'?v=koht&id='.$pid:''];
    return $S;
}

/** $c: conf (id=>location), pts, csrf, now, tz, get */
function pp19951_page(array $c): string {
    if(!function_exists('pp19750_has'))require_once __DIR__.'/os-pass-v19750.php';
    $e='pp19950_e';$g=(array)$c['get'];$all=pp19951_all();$id=(string)($g['a']??'');$r=$all[$id]??null;$site=pp19951_site();
    $today=(new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz'])->format('Y-m-d');
    $hid=static fn(string $w,string $a=''):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="a95"><input type="hidden" name="what" value="'.$w.'">'.($a!==''?'<input type="hidden" name="a" value="'.$a.'">':'');
    $chip=static fn(string $b):string=>'<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.($b==='pappa'?'Pappa':'Peetri').' Pizza" width="20" height="20">';
    $when=static function(string $d)use($today):string{if($d==='')return 'kuupäev lahtine';$n=(int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($d))->format('%r%a');
        return 'avamine '.pp19950_range($d,$d).($n>1?' · '.$n.' päeva jäänud':($n===1?' · homme':($n===0?' · täna':' · kuupäev on möödas')));};
    $pick=static function(?string $b)use($site,$c,$all,$e):string{$used=[];foreach($all as $x)$used[$x['pid']]=true;$L=[];
        foreach($site as $pid=>$s)if(!isset($used[$pid])&&($b===null?!isset($c['conf'][$pid]):pp19900_site_brand($pid)===$b||$b==='pappa'))$L[$pid]=$s;
        uasort($L,static fn($x,$y)=>strcasecmp($x['n'],$y['n']));$h='';foreach($L as $pid=>$s)$h.='<option value="'.$pid.'">'.$e($s['n'].($s['r']!==''?' · '.$s['r']:'')).(pp19900_site_brand($pid)==='pappa'?' (Pappa)':'').'</option>';return $h;};
    $o='<p class="st19-backlink">'.pp19980_back($r?'?v=uus':'?v=kohad',$r?'Uued pitseeriad':'Pitseeriad').'</p>';
    $m=(string)($g['ok95']??'');if(isset(PP19951_OK[$m]))$o.='<p class="msg86'.(in_array($m,['saved','added','del'],true)?' ok':'').'" role="status">'.$e(PP19951_OK[$m]).'</p>';

    if($r){
        $S=pp19951_steps($r,$site,$c['conf'],$c['pts']);$n=count(array_filter($S,static fn($s)=>$s[4]));
        $o.='<section class="panel wide k95"><header><h2>'.$chip($r['b']).$e($r['n']).'</h2><span class="cn95"><b>'.$n.'</b> / '.count($S).'</span></header><p class="off95">'.$e(($r['a']!==''?$r['a'].' · ':'').($r['kind']==='join'&&$r['open']===''?'ühendame Robinsoni OS-iga':$when($r['open']))).'</p>'
            .'<progress class="pg95" max="'.count($S).'" value="'.$n.'" aria-label="Tehtud '.$n.' / '.count($S).'"></progress>'.($r['done']?'':pp20700_next($S)).'<div class="gs207">'; // v20.7 (5)
        $gr='';
        foreach($S as [$G,$k,$t,$h,$ok,$type,$href]){
            if($G!==$gr){$o.=($gr!==''?'</ul></div>':'').'<div><h3>'.$G.'</h3><ul class="sp95">';$gr=$G;}
            $o.='<li id="s95-'.$k.'" class="'.($ok?'on':'').'">';
            $in='<i aria-hidden="true">'.($ok?'✓':'').'</i><span><b>'.$e($t).'</b>'.($h!==''&&!$ok?'<small>'.$e($h).'</small>':'').'</span>';
            if($type==='hand')$o.='<form method="post">'.$hid('tick',$id).'<input type="hidden" name="s" value="'.$k.'"><button type="submit" aria-pressed="'.($ok?'true':'false').'">'.$in.'</button></form>';
            else $o.='<div>'.$in.'<span class="sr">'.($ok?'tehtud':'tegemata').'</span>'.($href!==''&&(!$ok||$k==='esimene')?'<a href="'.$e($href).'">Ava</a>':'').'</div>';
            if($k==='sait'&&!$r['pid']){$op=$pick($r['b']);
                $o.=$op!==''?'<form method="post" class="ln95">'.$hid('link',$id).'<label for="pid95">Kui see on nimekirjas, vali siit</label><select id="pid95" name="pid" required><option value="">Vali…</option>'.$op.'</select><button type="submit">Ühenda</button></form>':'';}
            if($k==='tahvel'&&$r['pid']&&!pp1865_status($r['pid'])['done']){$lk=pp1865_link($r['pid']);
                $o.='<details class="qr70"><summary>Saada seadistuse QR</summary><div class="sendbox">'.pp1865_qr_svg($lk,'QR: '.$r['n'].' seadistus').'<div><input class="lnk" type="text" readonly value="'.$e($lk).'" aria-label="Seadistuse link"><p class="btns"><button type="button" class="primary" data-pp1865-copy="'.$e($lk).'">Kopeeri link</button> <button type="button" data-pp1865-share="'.$e($lk).'" data-title="'.$e($r['n']).'" hidden>Jaga</button></p></div></div></details>';}
            $o.='</li>';
        }
        $o.='</ul></div></div><div class="act95"><form method="post">'.$hid('done',$id).'<button type="submit" class="'.($r['done']?'':'primary').'">'.($r['done']?'Ava nimekiri uuesti':'Avamine tehtud').'</button></form></div>'
            .'<div class="ft207"><details class="act"><summary>Muuda andmeid</summary><form method="post" class="f95">'.$hid('edit',$id).'<label>Nimi<input name="n" maxlength="60" required value="'.$e($r['n']).'"></label><label>Aadress või linn<input name="addr" maxlength="120" value="'.$e($r['a']).'"></label><label>Avamine<input type="date" name="open" value="'.$e($r['open']).'"></label><div class="w95 act95"><button type="submit" class="primary">Salvesta</button></div></form></details>'
            .'<details class="act danger"><summary>Kustuta nimekiri</summary><form method="post">'.$hid('del',$id).'<input type="hidden" name="sure" value="1"><p>Pitseeria ise jääb alles.</p><button type="submit" class="danger">Jah, kustuta</button></form></details></div></section>';
        return $o;
    }
    $row='';$old='';
    foreach($all as $k=>$x){$S=pp19951_steps($x,$site,$c['conf'],$c['pts']);$n=count(array_filter($S,static fn($s)=>$s[4]));$next='';foreach($S as $s)if(!$s[4]){$next=$s[2];break;}
        $li='<li><a href="?v=uus&amp;a='.$k.'"><span class="n95"><b>'.$chip($x['b']).$e($x['n']).'</b><small>'.$e($x['done']?'avatud':($x['kind']==='join'&&$x['open']===''?'ühendame OS-iga':$when($x['open']))).($next!==''&&!$x['done']?' · järgmine: '.$e($next):'').'</small></span><strong>'.$n.' / '.count($S).'</strong></a></li>';
        if($x['done'])$old.=$li;else $row.=$li;}
    if($row!=='')$o.='<section class="panel wide k95"><header><h2>Pooleli</h2></header><ul class="ls95 av95">'.$row.'</ul></section>';
    elseif($old===''&&($nd=pp20600_stub('uus'))!=='')$o.='<section class="panel wide k95"><header><h2>Pooleli</h2></header>'.$nd.'</section>';
    $o.='<div class="two95"><section class="panel k95"><header><h2>Täiesti uus pitseeria</h2></header><p>Alates ruumist kuni esimese tellimuseni.</p><form method="post" class="f95">'.$hid('new')
        .'<label class="w95">Nimi<input name="n" maxlength="60" required placeholder="Nt: Rakvere Põhjakeskus"></label><label class="w95">Aadress või linn<input name="addr" maxlength="120"></label>'
        .'<fieldset class="who86"><legend>Bränd</legend><div class="seg86"><label><input type="radio" name="b" value="peetri" checked><span>Peetri</span></label><label><input type="radio" name="b" value="pappa"><span>Pappa</span></label></div></fieldset>'
        .'<label>Avamine<input type="date" name="open" min="'.$today.'"></label><div class="w95 act95"><button type="submit" class="primary">Alusta</button></div></form></section>';
    $op=$pick(null);
    $o.='<section class="panel k95"><header><h2>Pitseeria juba töötab</h2></header><p>Lisa see Robinsoni OS-i: tahvel, printer ja parool.</p>'
        .($op!==''?'<form method="post" class="f95">'.$hid('join').'<label class="w95">Pitseeria<select name="pid" required><option value="">Vali…</option>'.$op.'</select></label><div class="w95 act95"><button type="submit" class="primary">Lisa OS-i</button></div></form>':'<p class="empty">Kõik kodulehe pitseeriad on juba lisatud või koduleht ei vastanud.</p>').($c['many']??'').'</section></div>';
    if($old!=='')$o.='<details class="act ol95"><summary>Avatud pitseeriad</summary><ul class="ls95 av95">'.$old.'</ul></details>';
    return $o;
}
