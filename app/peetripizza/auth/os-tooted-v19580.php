<?php
declare(strict_types=1);
require_once __DIR__.'/kirjuta-v214200.php'; // v21.0.46
require_once __DIR__.'/site-ids-v19900.php'; // v19.91
/* Peetri Pizza v19.58 — owner 19.12 «надо что-то сделать с товарами» → «Го все» (all six):
 * Robinsoni OS → Tooted showed «Klient ei saa praegu tellida» with 60–155 products per pizzeria: everything the public
 * peetripizza.ee/api/pizzeria-list keeps switched off for the pizzeria, also what it never sells and ids without a name.
 * Now:
 *  1. «Täna otsas» = only what ran out lately: off on the site for less than 7 days (we remember when an id first showed
 *     up as missing, private_data/site-missing-since-v19580.json, ids + times only) + what the kitchen marked Otsas in
 *     the last 7 days (otsas-v19360-<id>.json). What was already off when we started watching is «old», never «today».
 *  2. «Ei müü» (sell-v19360.json) and ids without a name are never counted.
 *  3. One line on top: «✓ Kodulehel saab kõike tellida» or «N toodet otsas · M pitseeriat» (opens on tap).
 *  4. «Võta kodulehelt»: what is off on the site for 7+ days (and has a name) becomes «Ei müü» for that pizzeria.
 *     Only our own file changes, nothing is sent to peetripizza.ee from here.
 *  6. «Mida müüdi» in one column with Pitsad / Joogid / Muu. */

const PP19580_DAYS=7;

function pp19580_file(): string {return dirname(__DIR__).'/private_data/site-missing-since-v19580.json';}
function pp19580_e(string $s): string {return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}

/** Remember since when each id is missing. A positive time = we saw it go off then; a negative time = it was already off
 *  when we first looked at this pizzeria (or at this file), so its real age is unknown and it is never «today».
 *  Only pizzerias present in $rows change; an id that is back on sale is forgotten. Returns [pid => ["t12"=>ts, "p7"=>ts]]. */
function pp19580_since(array $rows,?int $now=null): array {
    $now??=time();$f=pp19580_file();$dir=dirname($f);
    if(!is_dir($dir)&&!@mkdir($dir,0700,true))return [];
    $h=@fopen($f,'c+');if(!$h)return [];
    $all=[];
    if(flock($h,LOCK_EX)){
        $raw=stream_get_contents($h);$cur=json_decode((string)$raw,true);$fresh=!is_array($cur);$all=is_array($cur)?$cur:[];
        $changed=false;
        foreach($rows as $pid=>$r){
            if(!is_array($r))continue;$pid=(string)(int)$pid;if($pid==='0')continue;
            $first=$fresh||!isset($all[$pid])||!is_array($all[$pid]);$old=$first?[]:$all[$pid];$new=[];
            foreach(['toppings'=>'t','products'=>'p'] as $f2=>$pre)foreach((array)($r[$f2]??[]) as $i){$i=(int)$i;if($i<1)continue;$k=$pre.$i;
                $new[$k]=isset($old[$k])&&is_int($old[$k])?$old[$k]:($first?-$now:$now);}
            if($new!==$old||$first){$all[$pid]=$new;$changed=true;}
        }
        if($changed){pp214200_put($h,json_encode($all));}
        flock($h,LOCK_UN);
    }
    fclose($h);@chmod($f,0600);return $all;
}

/** Product / topping names from the catalog the kitchen fills: ['t'=>[id=>name],'p'=>[id=>name]] (unnamed left out). */
function pp19580_names(int $id=0): array { // v19.91: names of the pizzeria's own site
    static $all=[];$f=pp19910_catalog_file($id);if(isset($all[$f]))return $all[$f];
    $c=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$c=is_array($c)?$c:[];
    $n=['t'=>[],'p'=>[]];
    foreach(['toppings'=>'t','products'=>'p'] as $k=>$pre)foreach((array)($c[$k]??[]) as $pid=>$v){$v=is_string($v)?trim($v):'';if((int)$pid>0&&$v!==''&&preg_match('/\p{L}/u',$v))$n[$pre][(int)$pid]=$v;}
    return $all[$f]=$n;
}

/** What the kitchen of this pizzeria marked Otsas in the last 7 days (names, from the Tooted tiles). */
function pp19580_kitchen(int $id,?int $now=null): array {
    $now??=time();$f=dirname(__DIR__).'/private_data/otsas-v19360-'.$id.'.json';
    $j=is_file($f)?json_decode((string)@file_get_contents($f),true):null;$o=[];
    foreach((array)(is_array($j)?($j['marks']??[]):[]) as $k=>$ts){
        if(!is_string($k)||!is_int($ts)||$now-$ts>PP19580_DAYS*86400)continue;
        $nm=trim((string)substr($k,(int)strrpos($k,'|')+1));if($nm!=='')$o[]=$nm;
    }
    return $o;
}

/** One pizzeria: ['today'=>[names], 'old'=>['toppings'=>[ids],'products'=>[ids]]]. */
function pp19580_point(int $id,array $since,?int $now=null): array {
    $now??=time();$N=pp19580_names($id);$off=pp19360_get($id);
    $not=['t'=>array_flip($off['toppings']),'p'=>array_flip($off['products'])];
    $today=[];$seen=[];$old=['toppings'=>[],'products'=>[]];
    $notNames=[];foreach(['t','p'] as $pre)foreach($not[$pre] as $i=>$_)if(isset($N[$pre][$i]))$notNames[mb_strtolower($N[$pre][$i],'UTF-8')]=true;
    foreach((array)($since[(string)$id]??[]) as $k=>$ts){
        $pre=substr((string)$k,0,1);$i=(int)substr((string)$k,1);
        if(!isset($N[$pre][$i])||isset($not[$pre][$i])||!is_int($ts))continue; // (2) no name or «Ei müü» → not counted
        $age=$now-abs($ts);
        if($ts>0&&$age<PP19580_DAYS*86400){$l=mb_strtolower($N[$pre][$i],'UTF-8');if(!isset($seen[$l])){$seen[$l]=true;$today[]=$N[$pre][$i];}}
        elseif($age>=PP19580_DAYS*86400)$old[$pre==='t'?'toppings':'products'][]=$i;
    }
    foreach(pp19580_kitchen($id,$now) as $nm){$l=mb_strtolower($nm,'UTF-8');if(isset($seen[$l])||isset($notNames[$l]))continue;$seen[$l]=true;$today[]=$nm;}
    sort($today);return ['today'=>$today,'old'=>$old];
}

/** (4) Make what is off on the site for 7+ days «Ei müü» for this pizzeria. Returns how many were added. */
function pp19580_auto(int $id,array $since,?int $now=null): int {
    $p=pp19580_point($id,$since,$now);$n=count($p['old']['toppings'])+count($p['old']['products']);
    if(!$n)return 0;
    $cur=pp19360_get($id);
    return pp19360_set($id,array_merge($cur['toppings'],$p['old']['toppings']),array_merge($cur['products'],$p['old']['products']))?$n:0;
}

/** The «Võta kodulehelt» button (one pizzeria, or 0 = all of them). */
function pp19580_auto_form(int $id,int $n,int $pts,string $csrf): string {
    if($n<1)return '';
    return '<form method="post" class="auto580"><input type="hidden" name="csrf" value="'.pp19580_e($csrf).'"><input type="hidden" name="action" value="sell-auto"><input type="hidden" name="id" value="'.$id.'">'
        .'<p><b>'.($n===1?'1 toode':$n.' toodet').'</b> on kodulehel üle '.PP19580_DAYS.' päeva väljas'.($id===0&&$pts>1?' · '.$pts.' pitseeriat':'').'. Need lähevad „Ei müü” alla, köök neid enam ei näe.</p>'
        .'<button type="submit">Võta kodulehelt</button></form>';
}

/** (1)(3) Tooted / pizzeria page: one line, a tap opens the list. $ids = pizzerias to show. */
function pp19580_otsas_html(array $ids,array $since,callable $nameOf,callable $brandChip,string $csrf,bool $one=false,string $ok=''): string {
    $rows=[];$n=0;$oldN=0;$oldPts=0;
    foreach($ids as $id){$id=(int)$id;$p=pp19580_point($id,$since);if($p['today']){$rows[$id]=$p['today'];$n+=count($p['today']);}
        $o=count($p['old']['toppings'])+count($p['old']['products']);if($o){$oldN+=$o;$oldPts++;}}
    uksort($rows,static fn($a,$b)=>[count($rows[$b]),mb_strtolower($nameOf($a),'UTF-8')]<=>[count($rows[$a]),mb_strtolower($nameOf($b),'UTF-8')]);
    $h='<div class="ts580" id="otsas81">';
    if($ok!=='')$h.='<p class="ok580" role="status">✓ '.pp19580_e($ok).'</p>';
    // v21.0.13: a pizzeria that neither the website, a tablet nor «OS loeb ise» has told about is unknown, so no green tick
    $seen=false;$sr=(array)(pp1847_site_rows()['rows']??[]);foreach($ids as $id){if(isset($sr[(string)(int)$id])){$seen=true;break;}$fd=function_exists('pp1901_state')?pp1901_state((int)$id):[];if((int)pp1847_point((int)$id)['devices']>0||!empty($fd['at'])){$seen=true;break;}}
    if(!$rows&&!$seen)$h.='<p class="empty">'.pp215500_none($one?1:count($ids)).', otsas tooteid pole näha.</p>';
    elseif(!$rows)$h.='<p class="ok92 all580">✓ Kodulehel saab kõike tellida</p>';
    else{
        $h.='<details class="sum580" id="otsas580"><summary><b>'.($n===1?'1 toode':$n.' toodet').' otsas</b>'.($one?'':'<span>'.(count($rows)===1?'1 pitseeria':count($rows).' pitseeriat').'</span>').'</summary><ul class="pl580">';
        foreach($rows as $id=>$l){
            $h.='<li>'.($one?'':'<p class="n580">'.$brandChip($id).'<b>'.pp19580_e($nameOf($id)).'</b></p>').'<ul class="chips13">';
            foreach($l as $t)$h.='<li>'.pp19580_e($t).'</li>';
            $h.='</ul></li>';
        }
        $h.='</ul><p class="note580">Tagasi müüki paneb köök: Tooted → „Saadaval”.</p></details>';
    }
    if(!$one)$h.=pp19580_auto_form(0,$oldN,$oldPts,$csrf);
    return $h.'</div>';
}

/** (6) «Mida müüdi»: one column, Pitsad / Joogid / Muu (a link keeps the choice through the 20-second refresh). */
function pp19580_sold_html(array $z,string $tab,string $base,string $pmini): string {
    $pz=pp1922_pizzas($z,1000);$g=['pitsad'=>[],'joogid'=>[],'muu'=>[]];
    foreach($z as $nm=>$q){$nm=(string)$nm;if(isset($pz[$nm]))$g['pitsad'][$nm]=(int)$q;elseif(preg_match(PP19360_DRINK,$nm))$g['joogid'][$nm]=(int)$q;else $g['muu'][$nm]=(int)$q;}
    if(!isset($g[$tab]))$tab='pitsad';
    $have=array_keys(array_filter($g));if($have&&!$g[$tab])$tab=$have[0]; // v20.1: no tab with 0
    $h='<section class="panel wide sold580" id="muudi60"><header><h2>'.pp1895_ico('pizza').'Mida müüdi</h2>'.$pmini.'</header>';
    if(count($have)>1){$h.='<nav class="tabs580" aria-label="Tooted">';
    foreach(['pitsad'=>'Pitsad','joogid'=>'Joogid','muu'=>'Muu'] as $k=>$v)if($g[$k])$h.='<a href="'.pp19580_e($base.'&mt='.$k).'#muudi60"'.($k===$tab?' aria-current="true"':'').'>'.$v.'</a>';
    $h.='</nav>';}
    $l=$g[$tab];arsort($l);$l=array_slice($l,0,40,true);
    if(!$l)return $h.'<p class="empty">'.($z?'Selles perioodis pole siit midagi müüdud.':'Siin pole veel midagi näidata. See täitub, kui köök saab tellimusi.').'</p>'.($z?'':pp203000_next('?v=tooted&p=30','Vaata 30 päeva')).'</section>';
    $mx=max($l);$n98=count($l)>15?10:99;$i98=0;$h.='<ol class="top one580">'; // v21.0.99: ten on top, the rest under one tap
    foreach($l as $nm=>$q){if($i98++===$n98)$h.='</ol><details class="m13 vm98"><summary>Veel '.(count($l)-$n98).($tab==='pitsad'?' pitsat':' toodet').'</summary><ol class="top one580" start="'.($n98+1).'">';$h.='<li><span class="nm">'.($tab==='pitsad'?pp207000_pic((string)$nm):'').pp203000_a((string)$nm).'</span>'.pp1861_hbar($q*100/$mx).'<b>'.pp19580_e(pp202800_n((int)$q)).'</b></li>';}
    return $h.'</ol>'.($i98>$n98?'</details>':'').'</section>';
}

/** (5) Pitseeriad → pizzeria → Seaded: «Mida müüb» line with a link to the editor. */
function pp19580_sell_link(int $id): string {
    $o=pp19360_get($id);$n=count($o['toppings'])+count($o['products']);
    return '<a class="sell580" href="?v=muuk&amp;id='.$id.'"><span>Mida müüb</span><small'.($n?' class="no"':'').'>'.($n?'ei müü '.$n:'müüb kõike').'</small><b>Muuda<i class="ar52" aria-hidden="true"></i></b></a>';
}
