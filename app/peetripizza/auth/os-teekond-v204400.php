<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.47 (146) — Frantsiis → «Partneri teekond» (owner 26.12): application, meeting, contract, training, opening;
 * who is on which step and what comes next. A step is ticked by hand; what our own files already know is ticked by itself
 * (contract in Lepingud, a passed exam, the first order), once the partner has an opening list with a pizzeria.
 * Owner only. Data: private_data/os-teekond-v204400.json: name, place, phone and e-mail of the candidate. Nothing is sent anywhere.
 */
const PPFR_PATH='os-teekond-v204400.json';
const PPFR_PATH_MAX=200;
/** key => [name, what to do now] */
const PPFR_STEPS=['avaldus'=>['Avaldus','Pane avaldus kirja'],'kohtumine'=>['Kohtumine','Lepi kohtumine kokku'],'leping'=>['Leping','Allkirjasta leping'],
    'koolitus'=>['Koolitus','Õppetunnid ja eksam'],'avamine'=>['Avamine','Vii avamise nimekiri lõpuni']];
const PPFR_PATH_OK=['ok'=>'Salvestatud.','del'=>'Partner kustutatud.','nimi'=>'Kirjuta nimi.','mail'=>'Salvestatud, aga e-post oli vigane: seda ei muudetud.','viga'=>'Ei saanud salvestada. Proovi uuesti.'];

function ppfr_path_all(): array {
    $o=[];
    foreach((array)(pp1881m_read(PPFR_PATH)['p']??[]) as $id=>$r){
        if(!is_array($r)||!preg_match('/^[a-f0-9]{8}$/D',(string)$id))continue;
        $s=[];foreach(PPFR_STEPS as $k=>$_)if(pp19950_date_ok((string)($r['s'][$k]??'')))$s[$k]=(string)$r['s'][$k];
        $o[(string)$id]=['n'=>(string)($r['n']??''),'t'=>(string)($r['t']??''),'b'=>($r['b']??'')==='pappa'?'pappa':'peetri','ph'=>(string)($r['ph']??''),'e'=>(string)($r['e']??''),'x'=>(string)($r['x']??''),
            's'=>$s,'d'=>pp19950_date_ok((string)($r['d']??''))?(string)$r['d']:'','av'=>preg_match('/^[a-f0-9]{8}$/D',(string)($r['av']??''))?(string)$r['av']:'','off'=>(int)($r['off']??0),'at'=>(int)($r['at']??0)];
    }
    return $o;
}
/** Steps with what our files know: key => date, 'auto' or ''. $av = pp19951_all(). */
function ppfr_path_steps(array $r,array $av,array $pts): array {
    $pid=(int)($av[$r['av']]['pid']??0);$o=[];$auto=[];
    if($pid){
        foreach(pp19280_all('lepingud') as $l)if((int)$l['pid']===$pid&&empty($l['demo'])){$auto['leping']=true;break;}
        foreach(ppfr_exam_get()['r'] as $x)if($x['p']===$pid&&$x['ok']){$auto['koolitus']=true;break;}
        foreach((array)($pts[$pid]['days']??pp1847_point($pid)['days']) as $x)if(is_array($x)&&(int)($x['n']??0)>0){$auto['avamine']=true;break;}
    }
    foreach(PPFR_STEPS as $k=>$_)$o[$k]=$r['s'][$k]??(isset($auto[$k])?'auto':'');
    return $o;
}
/** The first step that is not done, '' = the pizzeria is open. */
function ppfr_path_now(array $S): string {if($S['avamine']!=='')return '';foreach($S as $k=>$v)if($v==='')return $k;return '';}

function ppfr_path_post(array $p,string $today): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';$w=$g('what');$id=$g('p');$all=ppfr_path_all();$r=$all[$id]??null;
    $put=static fn(string $id,array $r):bool=>pp19950_update(PPFR_PATH,static function(array $j)use($id,$r):?array{$j['p']=(array)($j['p']??[]);if(!isset($j['p'][$id])&&count($j['p'])>=PPFR_PATH_MAX)return null;$j['p'][$id]=$r;return $j;});
    // v21.0.52: a tap changes only its own field, what somebody else wrote at the same time stays
    $one=static fn(string $id,callable $fn):bool=>pp19950_update(PPFR_PATH,static function(array $j)use($id,$fn):?array{if(!is_array($j['p'][$id]??null))return null;$j['p'][$id]=$fn($j['p'][$id]);return $j;});
    $go=static fn(string $id,bool $ok,string $m='ok'):string=>'v=teekond'.($id!==''?'&p='.$id:'').'&ok43='.($ok?$m:'viga');
    if($w==='new'||$w==='edit'){
        if($w==='edit'&&!$r)return 'v=teekond';
        $n=pp19950_text($g('n'),60);if($n==='')return 'v=teekond'.($r?'&p='.$id:'').'&ok43=nimi';
        $mail=pp19950_text($g('e'),80);$bad=$mail!==''&&!filter_var($mail,FILTER_VALIDATE_EMAIL);$had=$w==='edit'?(string)($r['e']??''):'';
        $x=['n'=>$n,'t'=>pp19950_text($g('t'),60),'b'=>$g('b')==='pappa'?'pappa':'peetri','ph'=>pp19950_text($g('ph'),40),'e'=>$bad?$had:$mail,'x'=>pp19950_text($g('x'),1000,true)];
        if($w==='edit')return $go($id,$one($id,static fn(array $y):array=>$x+$y),$bad?'mail':'ok');
        if($w==='new'){$id=bin2hex(random_bytes(4));$r=['s'=>['avaldus'=>$today],'d'=>'','av'=>'','off'=>0,'at'=>time()];}
        return $go($id,$put($id,$x+$r),$bad?'mail':'ok');
    }
    if(!$r)return 'v=teekond';
    if($w==='del'){if(empty($p['sure']))return 'v=teekond&p='.$id;return $go('',pp19950_update(PPFR_PATH,static function(array $j)use($id):array{unset($j['p'][$id]);return $j;}),'del');}
    if($w==='step'){$k=$g('k');if(!isset(PPFR_STEPS[$k]))return 'v=teekond&p='.$id;$un=isset($r['s'][$k]);return $go($id,$one($id,static function(array $x)use($k,$un,$today):array{$x['s']=(array)($x['s']??[]);if($un)unset($x['s'][$k]);else{$x['s'][$k]=$today;$x['d']='';}return $x;}));}
    if($w==='date'){$d=$g('d');if($d!==''&&!pp19950_date_ok($d))return $go($id,false,'viga');return $go($id,$one($id,static fn(array $x):array=>['d'=>$d]+$x));}
    if($w==='off'){$off=$r['off']?0:time();return $go($id,$one($id,static fn(array $x):array=>['off'=>$off]+$x));}
    if($w==='av'){ // the opening list of v19.95 gets the name of the partner's place
        if(isset(pp19951_all()[$r['av']]))return 'v=uus&a='.$r['av'];
        $q=pp19951_post(['what'=>'new','n'=>$r['t']!==''?$r['t']:$r['n'],'addr'=>$r['t'],'b'=>$r['b']]);
        if(!preg_match('/&a=([a-f0-9]{8})&ok95=saved$/D',$q,$m))return $go($id,false);
        $one($id,static fn(array $x):array=>['av'=>$m[1]]+$x);return $q;
    }
    return 'v=teekond&p='.$id;
}

function ppfr_day(string $d): string {return pp19950_date_ok($d)?(int)substr($d,8,2).'.'.substr($d,5,2).'.'.substr($d,0,4):'';}
/** «Homme», «12.01.2027», red when it has passed. */
function ppfr_due(string $d,string $today): string {
    if($d==='')return '';$n=(int)(new DateTimeImmutable($today))->diff(new DateTimeImmutable($d))->format('%r%a');
    return '<em class="due43'.($n<0?' late43':'').'">'.($n===0?'täna':($n===1?'homme':ppfr_day($d).($n<0?' · möödas':''))).'</em>';
}
function ppfr_path_count(array $pts): array {$av=pp19951_all();$n=0;$late=0;$t=pp19280_today();foreach(ppfr_path_all() as $r)if(!$r['off']&&ppfr_path_now(ppfr_path_steps($r,$av,$pts))!==''){$n++;if($r['d']!==''&&$r['d']<$t)$late++;}return [$n,$late];}

function ppfr_path_fields(array $r): string {
    $e='pp19950_e';$b=$r['b']??'peetri';
    return '<label>Nimi<input name="n" maxlength="60" required value="'.$e($r['n']??'').'"></label><label>Linn või koht<input name="t" maxlength="60" value="'.$e($r['t']??'').'" placeholder="Nt: Valga"></label>'
        .'<label>Telefon<input name="ph" type="tel" maxlength="40" value="'.$e($r['ph']??'').'"></label><label>E-post<input name="e" type="email" maxlength="80" value="'.$e($r['e']??'').'"></label>'
        .'<label class="w95">Märkus<textarea name="x" rows="3" maxlength="1000">'.$e($r['x']??'').'</textarea></label>'
        .'<label>Bränd<select name="b"><option value="peetri"'.($b==='peetri'?' selected':'').'>Peetri Pizza</option><option value="pappa"'.($b==='pappa'?' selected':'').'>Pappa Pizza</option></select></label>';
}

/** $c: csrf, pts, today, get */
function ppfr_path_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$all=ppfr_path_all();$id=is_string($g['p']??null)?$g['p']:'';$r=$all[$id]??null;$av=pp19951_all();$today=(string)$c['today'];
    $hid=static fn(string $w,string $p=''):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="tk43"><input type="hidden" name="what" value="'.$w.'">'.($p!==''?'<input type="hidden" name="p" value="'.$p.'">':'');
    $chip=static fn(string $b):string=>'<img class="bl95" src="../assets/brand-'.$b.'-v1895.png" alt="'.($b==='pappa'?'Pappa':'Peetri').' Pizza" width="20" height="20">';
    $o='<p class="rc251-back fr280-crumb">'.pp19980_back($r?'?v=teekond':'?v=frantsiis',$r?'Partneri teekond':'Frantsiis').'</p>';
    $m=is_string($g['ok43']??null)?$g['ok43']:'';if(isset(PPFR_PATH_OK[$m]))$o.='<p class="msg86'.(in_array($m,['ok','del'],true)?' ok':'').'" role="status">'.$e(PPFR_PATH_OK[$m]).'</p>';
    if($r){
        $S=ppfr_path_steps($r,$av,$c['pts']);$now=ppfr_path_now($S);$list=isset($av[$r['av']]);
        $o.='<section class="panel wide k95 tk43"><header><h2>'.$chip($r['b']).$e($r['n']).'</h2>'.($r['t']!==''?'<span class="cn95">'.$e($r['t']).'</span>':'').'</header>';
        if($r['ph']!==''||$r['e']!=='')$o.='<p class="ct43">'.($r['ph']!==''?'<a href="tel:'.$e(preg_replace('/[^\d+]/','',$r['ph'])).'">'.$e($r['ph']).'</a>':'').($r['e']!==''?'<a href="mailto:'.$e($r['e']).'">'.$e($r['e']).'</a>':'').'</p>';
        if($r['x']!=='')$o.='<p class="nt43">'.nl2br($e($r['x']),false).'</p>';
        if($r['off'])$o.='<p class="hint30">Pooleli jäetud '.$e((new DateTimeImmutable('@'.$r['off']))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('j.m.Y')).'.</p>';
        elseif($now==='')$o.='<p class="done43">Pitseeria on avatud.</p>';
        $o.='<ol class="st43">';$i=0;
        foreach(PPFR_STEPS as $k=>[$t,$todo]){$i++;$ok=$S[$k]!=='';$cur=$k===$now&&!$r['off'];
            $o.='<li class="'.($ok?'ok43':($cur?'cur43':'')).'"><i aria-hidden="true">'.($ok?'✓':$i).'</i><div><b>'.$t.'</b><small>'.($S[$k]==='auto'?'OS leidis ise':($ok?ppfr_day($S[$k]):$todo)).'</small>';
            if($cur){
                $o.='<form method="post" class="dt43">'.$hid('date',$id).'<label>Kuupäev<input type="date" name="d" value="'.$e($r['d']).'"></label><button type="submit" class="btn95">Salvesta</button>'.ppfr_due($r['d'],$today).'</form>';
                $link=['leping'=>['?v=fr&s=lepingud','Lepingud'],'koolitus'=>['?v=eksam','Eksam']][$k]??null;
                $o.='<div class="act95"><form method="post">'.$hid('step',$id).'<input type="hidden" name="k" value="'.$k.'"><button type="submit" class="primary">'.$t.' tehtud</button></form>'.($link?'<a class="btn95" href="'.$e($link[0]).'">'.$link[1].'</a>':'').'</div>';
            }
            $o.='</div>'.($ok&&$S[$k]!=='auto'?'<form method="post">'.$hid('step',$id).'<input type="hidden" name="k" value="'.$k.'"><button type="submit" class="un43" aria-label="Võta tagasi: '.$t.'">Võta tagasi</button></form>':'').'</li>';
        }
        $o.='</ol>';
        if($S['leping']!==''||$list)$o.='<form method="post" class="act95">'.$hid('av',$id).'<button type="submit">'.($list?'Ava avamise nimekiri':'Alusta avamise nimekirja').'</button></form>';
        $o.='<div class="ft207"><details class="act"><summary>Muuda andmeid</summary><form method="post" class="f95">'.$hid('edit',$id).ppfr_path_fields($r).'<div class="w95 act95"><button type="submit" class="primary">Salvesta</button></div></form></details>'
            .'<details class="act danger"><summary>'.($r['off']?'Jätka või kustuta':'Jäta pooleli või kustuta').'</summary><div class="act95"><form method="post">'.$hid('off',$id).'<button type="submit">'.($r['off']?'Jätka':'Jäta pooleli').'</button></form><form method="post">'.$hid('del',$id).'<label class="chk95"><input type="checkbox" name="sure" value="1" required> Jah, kustuta andmed</label> <button type="submit" class="danger">Kustuta</button></form></div></details></div></section>';
        return $o;
    }
    $B=array_fill_keys(array_keys(PPFR_STEPS),[]);$open=[];$off=[];
    foreach($all as $k=>$x){$n=ppfr_path_now(ppfr_path_steps($x,$av,$c['pts']));if($x['off'])$off[$k]=$x;elseif($n==='')$open[$k]=$x;else $B[$n][$k]=$x;}
    unset($B['avaldus']['']);$live=array_sum(array_map('count',$B));
    $o.='<section class="panel wide k95 tk43"><header><h2>Partneri teekond</h2>'.($live?'<span class="cn95"><b>'.$live.'</b> teel</span>':'').'</header>';
    if($live){$o.='<div class="bd43">';
        foreach($B as $k=>$L){if($k==='avaldus'&&!$L)continue;uasort($L,static fn($a,$b)=>[$a['d']?:'9999',$a['at']]<=>[$b['d']?:'9999',$b['at']]);
            $o.='<div class="'.($L?'':'em43').'"><h3>'.PPFR_STEPS[$k][0].'<span>'.count($L).'</span></h3>'.($L?'<p class="td93">'.PPFR_STEPS[$k][1].'</p>':'').'<ul>';
            foreach($L as $pid=>$x)$o.='<li><a href="?v=teekond&amp;p='.$pid.'"><b>'.$chip($x['b']).$e($x['n']).'</b>'.($x['t']!==''?'<small>'.$e($x['t']).'</small>':'').ppfr_due($x['d'],$today).'</a></li>';
            $o.='</ul></div>';}
        $o.='</div>';
    }elseif(!$all)$o.='<p>Lisa siia igaüks, kes tahab oma pitseeriat avada. Siis on näha, kes on millisel sammul ja mis on järgmine.</p>'.pp209100_steps(array_map(static fn($k,$s)=>[$k,$s[0]],array_keys(PPFR_STEPS),PPFR_STEPS)).pp20600_stub('teekond');
    else $o.='<p class="empty">Praegu pole kedagi teel.</p>';
    foreach([['Avatud',$open],['Pooleli jäetud',$off]] as [$t,$L])if($L){$o.='<details class="act"><summary>'.$t.' '.count($L).'</summary><ul class="ls95">';foreach($L as $pid=>$x)$o.='<li><a href="?v=teekond&amp;p='.$pid.'"><span class="n95"><b>'.$chip($x['b']).$e($x['n']).'</b><small>'.$e($x['t']).'</small></span></a></li>';$o.='</ul></details>';}
    return $o.'</section><section class="panel wide k95 ad61"><details class="act"><summary>+ Uus avaldus</summary><form method="post" class="f95">'.$hid('new').ppfr_path_fields([]).'<div class="w95 act95"><button type="submit" class="primary">Lisa</button></div></form></details></section>';
}
