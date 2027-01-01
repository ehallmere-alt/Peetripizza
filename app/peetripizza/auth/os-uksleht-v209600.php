<?php
declare(strict_types=1);
/* Peetri Pizza v20.96 — Robinsoni OS: Koduleht and Pitseeriad are one page, more tabs on the computer
   (owner 27.12 «Вкладки pitseriiiad и Koduleht не одно и тоже ?» → «Объединить», «Когда на компьютере может добавить вкладок в меню а то мало там»).
   1 a row of Pitseeriad says what the site of that pizzeria has: how many products are otsas, a missing password, a change the site did not take;
   2 inside the row: who sends, the wait on the site when the kitchen has another one, what is otsas;
   3 «Mitu pitseeriat korraga» under the list = the two forms of the old page (action r86 in os-koduleht-v19860.php, owner only);
   4 the top menu shows Tainas, Frantsiis (and Kaebused, Kalender when there is room) only on the computer; the phone keeps five.
   v21.0.33: (3) moved to the page Koduleht, auth/os-koduleht-v213300.php. */

/** Pages of the inner tabs that get their own tab on the computer: view => [name, group it lives in, 1 = only on a wide screen, 2 = only on a very wide one]. */
const PP209600_TOP=['koduleht'=>['Koduleht','kohad',0],'tainas'=>['Tainas ja ost','kohad',0],'frantsiis'=>['Frantsiis','kohad',0],'kaebused'=>['Kaebused','punktid',1],'kalender'=>['Kalender','punktid',2]];

/** The extra tab a page lights ('' = none): Tarnijad, Arved … light Frantsiis, one complaint lights Kaebused. */
function pp209600_lit(string $view): string {
    if(isset(PP209600_TOP[$view]))return $view;
    if((PP206000_CHILD[$view]??'')==='kaebused')return 'kaebused';
    [$g,$k]=pp206000_place($view,pp206000_osa());
    return $g==='kohad'&&isset(PP209600_TOP[$k])?$k:'';
}
/** Extra tabs for the top menu; a page hidden with «Peida» is left out unless it is open. */
function pp209600_top(string $view,bool $mgr=false): string {
    $on=pp209600_lit($view);$o='';
    foreach(PP209600_TOP as $k=>[$n,,$wide]){
        if($mgr&&$k==='koduleht')continue;
        if($k!==$on&&in_array($k,pp206400_hidden(),true))continue;
        $ico=$k==='kaebused'?PP19530_TAB_ICON:($k==='kalender'?pp207000_ico('kalender',''):pp202800_sub_ico($k));
        $o.='<a href="?v='.$k.'" class="t67 t67-'.$k.' x96'.($wide?' w96':'').($wide===2?' w213':'').'"'.($k===$on?' aria-current="page"':'').'>'.$ico.'<span>'.$n.'</span></a>';}
    return $o;
}

/** What the site of one pizzeria has now: sender, otsas names, checks. $r = its row of the public list or null. */
function pp209600_point(int $id,array $sw,?array $r,array $rm,array $since,int $rowAt,int $now): array {
    return ['send'=>pp19860_sender($id,$sw,$now),'otsas'=>pp19580_point($id,$since,$now)['today'],'chk'=>pp19860_checks($id,$rm,$r,$rowAt,$now)];
}
/** Lines that need a look, added to the health line of the row. */
function pp209600_warn(array $p,string $line): string {
    $w=[];
    if($p['send'][0]==='nologin')$w[]=$p['send'][1];
    if(array_filter($p['chk'],static fn($c)=>$c['s']==='bad'))$w[]='Koduleht ei võtnud muudatust vastu';
    if(!$w)return $line;
    $li='';foreach($w as $t)$li.='<li class="warn"><i aria-hidden="true"></i>'.pp1861_e($t).'</li>';
    return $line===''?'<ul class="hl67" aria-label="Tervis">'.$li.'</ul>':str_replace('</ul>',$li.'</ul>',$line);
}
/** One line inside the opened row. */
function pp209600_inside(array $p,?array $r,?int $wait): string {
    $L=[];$sw=$r['wait']??null;
    $L[]='<b class="sd96 '.$p['send'][0].'96">'.pp1861_e($p['send'][1]).'</b>';
    if($sw!==null)$L[]='<span>Ooteaeg '.(int)$sw.' min'.($wait!==null&&(int)$sw!==$wait?', köögis '.$wait.' min':'').'</span>';
    if($r!==null){$t=$p['otsas'];
        $L[]='<span class="ot96">'.($t?'Otsas: '.pp1861_e(implode(', ',array_slice($t,0,4)).(count($t)>4?' ja veel '.(count($t)-4):'')):'Kõik müügil').'</span>';}
    return '<p class="ks96">'.pp202800_sub_ico('koduleht').implode('',$L).'</p>';
}

/** Result of the last r86 button. */
function pp209600_msg(array $g): string {
    $k=is_string($g['ok86']??null)?$g['ok86']:'';if($k==='')return '';
    $n=(int)($g['n']??0);$s=(int)($g['s']??0);
    $w=['close'=>'Kinni','open'=>'Avamine','wait'=>'Ooteaeg','otsas'=>'Otsas','tagasi'=>'Jälle saadaval'][$k]??'';
    $m=$k==='noitem'?'Vali toode.':($w!==''&&$n?$w.': '.$n.' pitseeriat.':'Midagi ei saadetud.');
    if($s)$m.=' '.$s.' jäi vahele (lüliti väljas).';
    return '<p class="msg86'.($n?' ok':'').'" role="status">'.pp1861_e($m).'</p>';
}

/** «Mitu pitseeriat korraga»: three folds, the one just used opens itself. $c: ids, nameOf, brandChip, csrf, twoBrands, get, rows. */
function pp209600_many(array $c): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $ids=array_map('intval',$c['ids']);$nameOf=$c['nameOf'];$chip=$c['brandChip'];$rows=(array)$c['rows'];
    $k=is_string($c['get']['ok86']??null)?$c['get']['ok86']:'';$st=static fn(string ...$s):string=>pp213300_state($ids,$s);
    $hid=static fn(string $w=''):string=>'<input type="hidden" name="csrf" value="'.$e((string)$c['csrf']).'"><input type="hidden" name="action" value="r86">'.($w!==''?'<input type="hidden" name="what" value="'.$e($w).'">':'');
    $fold=static fn(string $id,string $cls,string $ico,string $t,string $s,bool $open,string $body):string=>'<details class="mt96 '.$cls.'" id="'.$id.'"'.($open?' open':'').'><summary>'.pp1895_ico($ico).'<span><b>'.$t.'</b><small>'.$s.'</small></span><span class="chev81" aria-hidden="true"></span></summary><div class="mb96">'.$body.'</div></details>';
    // KINNI / Ava for many
    $pauseOk=static fn(int $id):bool=>!empty(pp1843_switches($id)['pause']);$nP=count(array_filter($ids,$pauseOk));
    $f='<p class="hint86">Töötab seal, kus „Pitseeria kodulehel sisse/välja” on sees ('.$nP.' / '.count($ids).').</p><form method="post" class="f86">'.$hid().pp19860_who_html('k',$ids,$nameOf,$chip,$pauseOk,(bool)$c['twoBrands'])
        .'<label class="sure86"><input type="checkbox" name="sure" value="1" required> Kinnitan, klient näeb seda kohe</label>'
        .'<div class="btn86"><span class="lbl86">Kinni</span><button type="submit" name="what" value="close30">30 min</button><button type="submit" name="what" value="close60">1 tund</button><button type="submit" name="what" value="closeday">Täna</button><button type="submit" name="what" value="open" class="primary">Ava</button></div></form>';
    $o=$fold('kinni86','mk86','clock','Pane kinni või ava',$st('pause'),in_array($k,['close','open'],true),$f);
    // v21.0.33: the wait for many, the same command as in a row of Pitseeriad
    $waitOk=static fn(int $id):bool=>!empty(pp1843_switches($id)['wait']);$nW=count(array_filter($ids,$waitOk));
    $f='<p class="hint86">Muutub ka köögi tahvlil. Töötab seal, kus „Ooteaeg kodulehele” on sees ('.$nW.' / '.count($ids).').</p><form method="post" class="f86">'.$hid('wait').pp19860_who_html('w',$ids,$nameOf,$chip,$waitOk,(bool)$c['twoBrands'])
        .'<label class="sure86"><input type="checkbox" name="sure" value="1" required> Kinnitan, klient näeb seda kohe</label><div class="btn86">';foreach(PP1970_WAITS as $m)$f.='<button type="submit" name="m" value="'.$m.'">'.$m.' min</button>';
    $o.=$fold('oota86','oo86','clock','Ooteaeg',$st('wait'),$k==='wait',$f.'</div></form>');
    // Otsas for many
    $otsOk=static function(int $id):bool{if(pp19900_site_brand($id)==='pappa')return false;$s=pp1843_switches($id);return !empty($s['ossend'])&&!empty($s['otsas']);};
    $nO=count(array_filter($ids,$otsOk));$N=pp19580_names();
    $f='<p class="hint86">Klient ei saa seda tellida. Töötab seal, kus „OS saadab ise” ja „Otsas kodulehele” on sees ('.$nO.' / '.count($ids).').</p>';
    $cat=pp19360_catalog();$opts='';
    foreach(['toppings'=>'t','products'=>'p'] as $type=>$pre)foreach($cat[$type] as $title=>$items){if(!$items)continue;$opts.='<optgroup label="'.$e($title).'">';foreach($items as $i=>$v)$opts.='<option value="'.$pre.':'.(int)$i.'">'.$e($v).'</option>';$opts.='</optgroup>';}
    if($opts==='')$f.='<p class="empty90">Toodete nimekirja pole veel. See tuleb, kui mõne pitseeria tahvel on sisse logitud.</p>';
    else $f.='<form method="post" class="f86">'.$hid().'<label class="it86"><span>Toode</span><select name="item" required><option value="">Vali…</option>'.$opts.'</select></label>'
        .pp19860_who_html('o',$ids,$nameOf,$chip,$otsOk,(bool)$c['twoBrands'])
        .'<div class="btn86"><button type="submit" name="what" value="otsas" class="primary">Otsas</button><button type="submit" name="what" value="tagasi">Jälle saadaval</button></div></form>';
    // what WE switched off and is still off on the site: one tap back
    $back='';$nB=0;
    foreach($ids as $id){$r=$rows[(string)$id]??null;if(!$r||!$otsOk($id))continue;
        $j=pp1847_dir().'/site-otsas-'.$id.'.json';$ours=is_file($j)?json_decode((string)@file_get_contents($j),true):null;if(!is_array($ours))continue;$chips='';
        foreach(['toppings'=>'t','products'=>'p'] as $key=>$pre)foreach(pp19860_ints($ours[$key]??null) as $pid){if(!in_array($pid,(array)($r[$key]??[]),true))continue;$nB++;$nm=(string)($N[$pre][$pid]??('#'.$pid));
            $chips.='<li><form method="post">'.$hid('tagasi').'<input type="hidden" name="grp" value="valitud"><input type="hidden" name="ids[]" value="'.$id.'"><input type="hidden" name="item" value="'.$pre.':'.$pid.'"><span>'.$e($nm).'</span><button type="submit" aria-label="'.$e($nm.': jälle saadaval').'">Saadaval</button></form></li>';}
        if($chips!=='')$back.='<li><p>'.$chip($id).'<b>'.$e($nameOf($id)).'</b></p><ul class="ch86">'.$chips.'</ul></li>';}
    if($back!=='')$f.='<div class="ours86"><h3>Meie pandud otsa</h3><ul>'.$back.'</ul></div>';
    $o.=$fold('otsas86','ot86','bag','Otsas kodulehel',$st('ossend','otsas').($nB?' Meie pandud otsa: '.$nB:''),in_array($k,['otsas','tagasi','noitem'],true),$f);
    return '<section class="panel wide many96" id="mitu96"><header><h2>Mitu pitseeriat korraga</h2></header>'.$o.'</section>';
}
