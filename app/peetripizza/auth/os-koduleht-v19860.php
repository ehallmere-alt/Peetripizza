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
 * v20.96: the page itself is gone, its rows and forms are in Pitseeriad (auth/os-uksleht-v209600.php); this file keeps the action r86 and the badges.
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
 * POST action=r86 (owner only). what = close30 | close60 | closeday | open | wait (m) | otsas | tagasi.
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
    if($w==='wait'){ // v21.0.33
        $m=is_string($post['m']??null)?(int)$post['m']:0;
        foreach($ids as $id){
            if(empty(pp1843_switches($id)['wait'])||!pp1970_wait($id,$m)){$skip++;continue;}
            pp19860_check_add($id,'wait',$m);pp19100_log($id,'wait',(string)$m);$done[]=$id;
        }
        pp19860_now($done);
        return 'ok86=wait&n='.count($done).'&s='.$skip;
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
