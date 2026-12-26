<?php
declare(strict_types=1);
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/*
 * Peetri Pizza v19.86 — Robinsoni OS → Pitseeriad → Koduleht: the site of every pizzeria on one screen
 * (owner 23.12 «Надо еще добавить управление сайтом», «Берем все»).
 *  1. One row per pizzeria: Lahti / KINNI, Ooteaeg, what is otsas, who sends (OS / tahvel / nobody), the last ✓ / ✗.
 *  4. Pane kinni / Ava for several pizzerias at once: all, only Peetri, only Pappa, or ticked ones.
 *  3. Otsas / Jälle saadaval for one topping or product, at one pizzeria or many (needs «OS saadab ise» + «Otsas kodulehele»).
 *  5. ✓ / ✗ = what the public peetripizza.ee list shows a customer (auth/os-site-v19860.php pp19860_checks).
 * Prices, menu and offers: read only, from the public pages (v19.88, auth/os-menuu-v19880.php, ?v=koduleht&osa=menuu).
 * A Juhataja sees the rows of his own pizzerias, no buttons.
 */
require_once __DIR__.'/os-site-v19860.php';
require_once __DIR__.'/os-menuu-v19880.php'; // v19.88: Menüü ja hinnad

/** Who carries out a command now: ['os'|'tab'|'none'|'nologin', text]. */
function pp19860_sender(int $id,array $sw,int $now): array {
    if(!empty($sw['ossend'])){
        if(!function_exists('pp1901_state'))require_once __DIR__.'/os-feed-v1901.php';
        if(!function_exists('pp19750_has'))require_once __DIR__.'/os-pass-v19750.php';
        $fs=pp1901_state($id);
        if(($fs['has']&&!$fs['dead'])||pp19750_has($id))return ['os','OS saadab ise'];
        return ['nologin','OS: parool puudub'];
    }
    return pp19860_tablet_on($id,$now)?['tab','Tahvel saadab']:['none','Tahvel väljas'];
}

/** The pizzerias a multi form means: grp=all|peetri|pappa|valitud (+ ids[]), always inside $scope. */
function pp19860_targets(array $post,array $scope): array {
    $g=(string)($post['grp']??'');$scope=array_map('intval',$scope);
    if($g==='all')return $scope;
    if($g==='peetri'||$g==='pappa')return array_values(array_filter($scope,static fn($id)=>pp1848_brand($id)===$g));
    $sel=array_map('intval',is_array($post['ids']??null)?$post['ids']:[]);
    return array_values(array_intersect($scope,$sel));
}

/**
 * POST action=r86 (owner only). what = close30 | close60 | closeday | open | otsas | tagasi.
 * Returns the redirect query ('ok86=…&n=…').
 */
function pp19860_post(array $post,array $scope): string {
    $w=(string)($post['what']??'');$ids=pp19860_targets($post,$scope);$done=[];$skip=0;
    if(in_array($w,['close30','close60','closeday','open'],true)){
        $len=substr($w,5)==='30'?'30':(substr($w,5)==='60'?'60':'day');
        foreach($ids as $id){
            if(!pp1843_switches($id)['pause']){$skip++;continue;}
            $ok=$w==='open'?pp1970_open($id):pp1970_close($id,$len);if(!$ok){$skip++;continue;}
            pp19860_check_add($id,$w==='open'?'open':'close');
            pp19100_log($id,$w==='open'?'open':'close',$w==='open'?'':$len);$done[]=$id;
        }
        pp19860_now($done);
        return 'ok86='.($w==='open'?'open':'close').'&n='.count($done).'&s='.$skip;
    }
    if($w==='otsas'||$w==='tagasi'){
        $type=(string)($post['type']??'');$pid=(int)($post['pid']??0);
        if(isset($post['item'])&&preg_match('/^(t|p):(\d{1,8})$/',(string)$post['item'],$m)){$type=$m[1]==='t'?'topping':'product';$pid=(int)$m[2];}
        if(!in_array($type,['topping','product'],true)||$pid<1)return 'ok86=noitem';
        $N=function_exists('pp19580_names')?pp19580_names():['t'=>[],'p'=>[]];$nm=(string)($N[$type==='topping'?'t':'p'][$pid]??('#'.$pid));
        foreach($ids as $id){
            $sw=pp1843_switches($id);if(empty($sw['ossend'])||empty($sw['otsas'])){$skip++;continue;}
            if(!pp19860_otsas_queue($id,$type,$pid,$w==='otsas')){$skip++;continue;}
            pp19100_log($id,$w,mb_substr($nm,0,50,'UTF-8'));$done[]=$id;
        }
        pp19860_now($done);
        return 'ok86='.$w.'&n='.count($done).'&s='.$skip;
    }
    return 'ok86=bad';
}

/** ✓ / ✗ / … as a small badge. */
function pp19860_badge(array $c,string $label): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $cls=['ok'=>'ok86','bad'=>'bad86','wait'=>'w86'][$c['s']]??'w86';
    $mark=['ok'=>'✓','bad'=>'✗','wait'=>'…'][$c['s']]??'…';
    $t=$c['s']==='ok'?'kodulehel näha':($c['s']==='bad'?$c['why']:'ootab');
    return '<span class="b86 '.$cls.'" title="'.$e($label.': '.$t).'"><i aria-hidden="true">'.$mark.'</i>'.$e($label).'<span class="sr">: '.$e($t).'</span></span>';
}

/** Label of a remembered command. */
function pp19860_label(string $k,array $c,array $N): string {
    if($k==='close')return 'Kinni';
    if($k==='open')return 'Avatud';
    if($k==='wait')return 'Ooteaeg '.(int)($c['m']??0).' min';
    if(str_starts_with($k,'otsas:')){[, $t,$p]=array_pad(explode(':',$k),3,'');$n=(string)($N[$t==='topping'?'t':'p'][(int)$p]??('#'.(int)$p));return (!empty($c['m'])?'Otsas: ':'Saadaval: ').$n;}
    return $k;
}

/** Target chooser shared by both forms (pure CSS: the ticks show only with «Valitud»). */
function pp19860_who_html(string $f,array $ids,callable $nameOf,callable $brandChip,callable $ok,bool $twoBrands): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $o='<fieldset class="who86"><legend>Kellele</legend><div class="seg86">';
    $G=['all'=>'Kõik']+($twoBrands?['peetri'=>'Peetri','pappa'=>'Pappa']:[])+['valitud'=>'Valitud'];
    $first=true;foreach($G as $k=>$v){$o.='<label><input type="radio" name="grp" value="'.$k.'"'.($first?' checked':'').'><span>'.$e($v).'</span></label>';$first=false;}
    $o.='</div><div class="pick86">';
    foreach($ids as $id){$can=$ok($id);
        $o.='<label class="'.($can?'':'off86').'"><input type="checkbox" name="ids[]" value="'.(int)$id.'"'.($can?'':' disabled').'><span>'.$brandChip($id).$e($nameOf($id)).'</span>'.($can?'':'<small>lüliti väljas</small>').'</label>';}
    return $o.'</div></fieldset>';
}

/**
 * The page. $c: ids, nameOf, brandChip, boss (bool), csrf, now, tz, twoBrands, get ($_GET).
 */
function pp19860_page(array $c): string {
    $ids=array_map('intval',$c['ids']);$nameOf=$c['nameOf'];$brandChip=$c['brandChip'];$boss=(bool)$c['boss'];$now=(int)$c['now'];$tz=$c['tz'];
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    if(($c['get']['osa']??'')==='menuu')return pp19880_page($c); // v19.88
    $hm=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('H:i');
    pp19860_refresh_public($ids,$now);
    $site=pp1847_site_rows();$rows=(array)($site['rows']??[]);$rowAt=(int)($site['at']??0);
    $N=function_exists('pp19580_names')?pp19580_names():['t'=>[],'p'=>[]];
    $since=function_exists('pp19580_since')?pp19580_since($rows):[];
    $hid=static fn(string $w=''):string=>'<input type="hidden" name="csrf" value="'.$e((string)$c['csrf']).'"><input type="hidden" name="action" value="r86">'.($w!==''?'<input type="hidden" name="what" value="'.$e($w).'">':'');
    $o=pp19880_tabs(false);
    // result of the last button
    $g=(array)$c['get'];$k86=(string)($g['ok86']??'');
    if($k86!==''){$n=(int)($g['n']??0);$s=(int)($g['s']??0);
        $msg=match($k86){'close'=>$n?'Kinni: '.$n.' pitseeriat.':'','open'=>$n?'Avamine: '.$n.' pitseeriat.':'','otsas'=>$n?'Otsas: '.$n.' pitseeriat.':'','tagasi'=>$n?'Jälle saadaval: '.$n.' pitseeriat.':'','noitem'=>'Vali toode.',default=>''};
        if($msg===''&&$k86!=='noitem')$msg='Midagi ei saadetud.';
        if($s)$msg.=' '.$s.' jäi vahele (lüliti väljas).';
        $o.='<p class="msg86'.($n&&!$s?' ok':'').'" role="status">'.$e(trim($msg)).'</p>';}

    if($boss)$o.=pp19900_points_html($ids,$nameOf,$tz,$now); // v19.90: Pappa Pizza has its own site and numbers
    // 1. every pizzeria
    $cnt=['open'=>0,'closed'=>0,'q'=>0];$L208=[[],[]]; // v20.8 (4): [known, unknown]
    foreach($ids as $id){
        $sw=pp1843_switches($id);$r=$rows[(string)$id]??null;$rm=pp1970_get($id);
        $closeUntil=is_array($rm['close']??null)&&(int)($rm['close']['until']??0)>$now?(int)$rm['close']['until']:0;
        $closed=$r?!empty($r['closed']):false;$c29=$r&&!$closed?pp202900_state($id,$r,$rowAt,pp1847_point($id),(new DateTimeImmutable('@'.$now))->setTimezone($tz)):null;$shut=$c29&&$c29['k']==='c'; // v20.29: outside the opening hours
        $cnt[$r===null?'q':($closed||$shut?'closed':'open')]++; // v20.1: unknown is not «lahti»
        $wl=pp1847_json(pp1847_dir().'/wait-'.$id.'.json');$wait=is_array($wl)&&isset($wl['minutes'])?(int)$wl['minutes']:($r['wait']??null);
        $siteWait=$r['wait']??null;
        $miss=function_exists('pp19580_point')?count(pp19580_point($id,$since,$now)['today']):0;
        [$sk,$st]=pp19860_sender($id,$sw,$now);
        $chk=pp19860_checks($id,$rm,$r,$rowAt,$now);
        $list='<li class="r86'.($closed?' kinni86':'').'"><a class="n86" href="?v=kohad&amp;open='.$id.'#k'.$id.'">'.$brandChip($id).'<b>'.$e($nameOf($id)).'</b></a>';
        $list.='<span class="st86">'.($r===null?'<b class="q86">seis teadmata</b>':($closed?'<b class="k86">KINNI'.($closeUntil?' kuni '.$e($hm($closeUntil)):'').'</b>':($shut?'<b class="q86">'.$e($c29['t']).'</b>':'<b class="l86">Lahti</b>'))).'</span>';
        $list.='<span class="wt86" title="Ooteaeg kodulehel">'.($siteWait!==null?(int)$siteWait.' min':'').($wait!==null&&$siteWait!==null&&(int)$wait!==(int)$siteWait?'<small>köögis '.(int)$wait.'</small>':'').'</span>';
        $list.='<span class="ot86'.($miss?' has86':'').'">'.($miss?$miss.' otsas':($r===null?'':'kõik müügil')).'</span>';
        $list.='<span class="sd86 '.$sk.'86">'.$e($st).'</span>';
        if($chk){$list.='<span class="ck86">';foreach(array_slice($chk,-3,null,true) as $kk=>$cc)$list.=pp19860_badge($cc,pp19860_label((string)$kk,(array)($rm['chk'][$kk]??[]),function_exists('pp19580_names')?pp19580_names($id):$N));$list.='</span>';}
        $L208[$r===null&&!$chk&&in_array($sk,['os','tab'],true)?1:0][]=$list.'</li>';
    }
    $o.='<section class="panel wide kl86" id="koduleht86"><header><h2>'.pp1895_ico('shop').'Kodulehel praegu</h2><p class="sum86"><b>'.$cnt['open'].'</b> lahti · <b'.($cnt['closed']?' class="k86"':'').'>'.$cnt['closed'].'</b> kinni'.($cnt['q']?' · <span class="q86">'.$cnt['q'].' teadmata</span>':'').(!empty($site['stale'])?' · <span class="q86">koduleht ei vastanud, vana seis</span>':'').'</p></header>';
    $o.=pp20800_site_list($L208[0],$L208[1]).(str_contains(implode('',array_merge(...$L208)),'class="ck86"')?'<p class="hint86">✓ = klient näeb seda kodulehel. ✗ = koduleht ei võtnud vastu või ei paista.</p>':'').'</section>'; // v20.87: the key only when there are marks
    if(!$boss)return $o;

    // 4. KINNI / Ava for many
    $pauseOk=static fn(int $id):bool=>!empty(pp1843_switches($id)['pause']);
    $o.='<section class="panel wide mk86" id="kinni86"><header><h2>'.pp1895_ico('clock').'Pane kinni või ava</h2><p>Mitu pitseeriat korraga. Töötab seal, kus „Pitseeria kodulehel sisse/välja” on sees.</p></header>';
    $o.='<form method="post" class="f86">'.$hid().pp19860_who_html('k',$ids,$nameOf,$brandChip,$pauseOk,(bool)$c['twoBrands']);
    $o.='<label class="sure86"><input type="checkbox" name="sure" value="1" required> Kinnitan, klient näeb seda kohe</label>';
    $o.='<div class="btn86"><span class="lbl86">Kinni</span><button type="submit" name="what" value="close30">30 min</button><button type="submit" name="what" value="close60">1 tund</button><button type="submit" name="what" value="closeday">Täna</button><button type="submit" name="what" value="open" class="primary">Ava</button></div></form></section>';

    // 3. Otsas from OS
    $otsOk=static function(int $id):bool{if(pp19900_site_brand($id)==='pappa')return false;$s=pp1843_switches($id);return !empty($s['ossend'])&&!empty($s['otsas']);};
    $nOts=count(array_filter($ids,$otsOk));
    $o.='<section class="panel wide ot86" id="otsas86"><header><h2>'.pp1895_ico('bag').'Otsas kodulehel</h2><p>Klient ei saa seda tellida. Töötab, kui pitseerial on sees „OS saadab ise” ja „Otsas kodulehele”'.($nOts?' ('.$nOts.' / '.count($ids).')':'').'.</p></header>';
    $cat=function_exists('pp19360_catalog')?pp19360_catalog():['toppings'=>[],'products'=>[]];
    $opts='';foreach(['toppings'=>'t','products'=>'p'] as $type=>$pre)foreach($cat[$type] as $title=>$items){if(!$items)continue;$opts.='<optgroup label="'.$e($title).'">';foreach($items as $k=>$v)$opts.='<option value="'.$pre.':'.(int)$k.'">'.$e($v).'</option>';$opts.='</optgroup>';}
    if($opts===''){$o.='<p class="empty">Toodete nimekirja pole veel. See tuleb, kui mõne pitseeria tahvel on sisse logitud.</p>'.(function_exists('pp203000_next')?pp203000_next('?v=kohad','Ava pitseeriad'):'');}
    else{
        $o.='<form method="post" class="f86">'.$hid().'<label class="it86"><span>Toode</span><select name="item" required><option value="">Vali…</option>'.$opts.'</select></label>';
        $o.=pp19860_who_html('o',$ids,$nameOf,$brandChip,$otsOk,(bool)$c['twoBrands']);
        $o.='<div class="btn86"><button type="submit" name="what" value="otsas" class="primary">Otsas</button><button type="submit" name="what" value="tagasi">Jälle saadaval</button></div></form>';
    }
    // what WE switched off and is still off on the site → one tap back
    $back='';
    foreach($ids as $id){if(!$otsOk($id))continue;$r=$rows[(string)$id]??null;if(!$r)continue;
        $f=pp1847_dir().'/site-otsas-'.$id.'.json';$ours=is_file($f)?json_decode((string)@file_get_contents($f),true):null;if(!is_array($ours))continue;
        $chips='';
        foreach(['toppings'=>'t','products'=>'p'] as $k=>$pre)foreach(pp19860_ints($ours[$k]??null) as $pid){if(!in_array($pid,(array)($r[$k]??[]),true))continue;
            $chips.='<li><form method="post">'.$hid('tagasi').'<input type="hidden" name="grp" value="valitud"><input type="hidden" name="ids[]" value="'.$id.'"><input type="hidden" name="item" value="'.$pre.':'.$pid.'"><span>'.$e((string)($N[$pre][$pid]??('#'.$pid))).'</span><button type="submit" aria-label="'.$e(($N[$pre][$pid]??'#'.$pid).': jälle saadaval').'">Saadaval</button></form></li>';}
        if($chips!=='')$back.='<li><p>'.$brandChip($id).'<b>'.$e($nameOf($id)).'</b></p><ul class="ch86">'.$chips.'</ul></li>';}
    if($back!=='')$o.='<details class="ours86" open><summary>Meie pandud otsa</summary><ul>'.$back.'</ul></details>';
    $o.='</section>';
    return $o;
}
