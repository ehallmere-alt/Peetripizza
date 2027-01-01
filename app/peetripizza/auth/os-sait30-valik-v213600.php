<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.36 — Robinsoni OS, Koduleht: what the front page of the concept «3.0» shows (owner 30.12 «Продолжим с сайтом», «Улучшай пока не скажу стоп»).
   For every brand: a campaign of ours as a strip, the pizza the page opens with, a short notice with its last day.
   The campaign itself lives in Kampaaniad, here only its number. Nothing goes to peetripizza.ee. */
const PP213600_FILE='os-sait30-v213600.json';
const PP213600_LANG=['et'=>'Teade klientidele','ru'=>'Vene keeles','en'=>'Inglise keeles'];

/** The strip inside the concept: slim, so that «Lisa» stays on the first screen of a phone. */
const PP213600_CSS='<style>.os-tp{display:grid;gap:8px;margin:2px 16px 6px}.os-bn,.os-tx{width:100%;min-height:48px;border-radius:12px;padding:7px 14px;line-height:1.25;overflow-wrap:anywhere}.os-bn{display:flex;align-items:center;justify-content:space-between;gap:12px;background:#ffd200;color:#13241b;text-align:left}.os-bn span{display:grid;min-width:0}.os-bn b{font-size:16px;font-weight:800}.os-bn small{font-size:13px}.os-bn strong{font-size:18px;font-weight:800;white-space:nowrap}.os-bn s{font-size:14px;font-weight:500}.os-was{font-size:14px;font-weight:500;opacity:.65}.os-tx{display:flex;align-items:center;margin:0;background:#fff;color:#13241b;font-size:15px;font-weight:500}'
    .'@media(max-width:760px){.os-tp~.show .snm h1{height:112px}.os-tp.n1~.show .wheel{height:clamp(190px,calc(100dvh - 498px),366px)}.os-tp.n2~.show .wheel{height:clamp(190px,calc(100dvh - 560px),366px)}}@media(max-width:760px) and (max-height:770px){.os-tp.n1~.show .wheel{height:clamp(150px,calc(100dvh - 500px),366px)}.os-tp.n2~.show .wheel{height:clamp(130px,calc(100dvh - 556px),366px)}}@container app (min-width:900px){.os-tp{margin:6px 40px 0;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr)}}</style>';

/** brand => ['k'=>'auto'|''|campaign,'hp'=>pizza or '','tx'=>[et,ru,en],'to'=>last day or ''] */
function pp213600_conf(): array {
    $j=pp1881m_read(PP213600_FILE);$o=[];
    foreach(['peetri','pappa'] as $b){$r=(array)($j[$b]??[]);$s=static fn(string $k):string=>is_string($r[$k]??null)?$r[$k]:'';
        $tx=[];foreach(array_keys(PP213600_LANG) as $i=>$_)$tx[]=is_string($r['tx'][$i]??null)?$r['tx'][$i]:'';
        $o[$b]=['k'=>isset($r['k'])?$s('k'):'auto','hp'=>$s('hp'),'tx'=>$tx,'to'=>pp19950_date_ok($s('to'))?$s('to'):''];}
    return $o;
}
/** Pizzas with a photo in the concept: brand => [names]. */
function pp213600_names(string $h): array {
    $o=['peetri'=>[],'pappa'=>[]];
    if(preg_match_all('/"([a-z]+)-\d+":\{"n":("(?:[^"\\\\]|\\\\.)*")[^{}]*?"img":"/u',$h,$m,PREG_SET_ORDER))foreach($m as $x){$n=json_decode($x[2]);if(is_string($n)&&$n!=='')$o[$x[1]==='pappa'?'pappa':'peetri'][$n]=$n;}
    foreach($o as &$l){$l=array_values($l);sort($l,SORT_NATURAL|SORT_FLAG_CASE);}
    return $o;
}
/** Campaigns of a brand that run or will run. */
function pp213600_list(string $brand,string $today): array {
    return array_filter(pp19950_all(),static function(array $r)use($brand,$today):bool{
        if(!in_array(pp19950_state($r,$today),['kaib','tulemas'],true))return false;
        foreach($r['ids'] as $id)if(pp19900_site_brand((int)$id)===$brand)return true;return false;});
}
function pp213600_post(array $p,string $today): bool {
    $N=pp213600_names((string)@file_get_contents(pp213400_file()));$o=[];
    foreach(['peetri','pappa'] as $b){$g=static fn(string $k):string=>is_string($p[$k.'_'.$b]??null)?$p[$k.'_'.$b]:'';
        $k=$g('k');$tx=[];foreach(array_keys(PP213600_LANG) as $l)$tx[]=pp1881m_text($g('t'.$l),120);
        $o[$b]=['k'=>$k==='auto'||isset(pp213600_list($b,$today)[$k])?$k:'','hp'=>in_array($g('hp'),$N[$b],true)?$g('hp'):'','tx'=>$tx,'to'=>pp19950_date_ok($g('to'))?$g('to'):''];}
    return pp19950_update(PP213600_FILE,static fn(array $j):array=>$o+$j);
}
/** What one pizzeria shows: ['b'=>campaign|null,'hp'=>pizza,'tx'=>[et,ru,en]|null]. */
function pp213600_point(int $id,array $C,DateTimeImmutable $now): array {
    $c=$C[pp19900_site_brand($id)];$today=$now->format('Y-m-d');$b=null;
    if($c['k']!=='')foreach(pp19950_all() as $k=>$r){
        if(($c['k']!=='auto'&&$c['k']!==(string)$k)||!in_array($id,$r['ids'],true)||pp19950_state($r,$today)!=='kaib'||!pp203000_day_ok($r,$now))continue;
        $n=preg_match('/^([a-f0-9]{8}):([0-5])$/D',$r['rc'],$m)?(string)(pp19251_all()[$m[1]]['name']??''):'';$s=$n!==''?[0=>0,1=>1,4=>2][(int)$m[2]]??null:null;if($n==='')$n=(string)($r['tn']??'');
        $hm=static fn(string $t):int=>(int)substr($t,0,2)*60+(int)substr($t,3,2);
        $b=['t'=>$r['t'],'p'=>$r['p'],'was'=>$r['was'],'w'=>pp203000_range($r),'n'=>$n,'s'=>$s,'c'=>$s!==null?pp19962_price($r['p'])??0:0,'h'=>!empty($r['h1'])?[$hm($r['h1']),$hm($r['h2'])]:null];break;
    }
    return ['b'=>$b,'hp'=>$c['hp'],'tx'=>$c['tx'][0]!==''&&($c['to']===''||$today<=$c['to'])?$c['tx']:null];
}
/** Prices of the site from the kept copy of the menu (auth/os-menuu-v19880.php): ['z'=>[[pizza,cents]],'g'=>[[product,cents]],'k'=>[[combo,cents,was]]].
    A copy older than a day is asked again, one page in one opening; older than a week = the prices of the concept. */
function pp213600_menu(string $brand,string $slug,int $now): ?array {
    static $asked=false;$m=pp19880_read($brand.'-m-'.$slug);
    if(!$asked&&$now-(int)($m['at']??0)>86400){$asked=true;$m=pp19880_menu($brand,$slug,$now)??[];}
    if(!is_array($m['d']['pizzas']??null)||$now-(int)($m['at']??0)>7*86400)return null;
    $o=['z'=>[],'g'=>[],'k'=>[]];$c=static fn(mixed $v):bool=>is_int($v)&&$v>0;
    foreach($m['d']['pizzas'] as $p)if($c($p['c']??null))$o['z'][]=[(string)$p['n'],$p['c']];
    foreach((array)($m['d']['groups']??[]) as $g)foreach((array)($g['items']??[]) as $p)if($c($p['c']??null))$o['g'][]=[(string)$p['n'],$p['c']];
    foreach((array)($m['d']['combos']??[]) as $p)if($c($p['c']??null))$o['k'][]=[(string)$p['n'],$p['c'],$c($p['was']??null)?$p['was']:0];
    return $o;
}
/** Pizzas the site has and the concept does not: said on the card, never added without a photo and prices of all sizes. */
function pp213600_new(string $h): string {
    if(!preg_match_all('/"([a-z]+)":\{"n":"([^"]+)","a":"/u',$h,$k)||count($k[1])!==count($S=pp213500_slugs($h)))return '';
    $have=$o=[];if(preg_match_all('/"([a-z]+)-\d+":\{"n":("(?:[^"\\\\]|\\\\.)*")/u',$h,$m,PREG_SET_ORDER))foreach($m as $x)$have[$x[1]][pp203000_key((string)json_decode($x[2]))]=true;
    foreach($S as $i=>$s){$b=$k[1][$i]==='pappa'?'pappa':'peetri';$c=pp19880_read($b.'-m-'.$s);if(time()-(int)($c['at']??0)>7*86400)continue;
        foreach((array)($c['d']['pizzas']??[]) as $p)if(!isset($have[$k[1][$i]][pp203000_key((string)($p['n']??''))]))$o[(string)$p['n']]=true;}
    return $o?'<span class="nw213">Kodulehel on uusi pitsasid, mida uuel kodulehel 3.0 veel ei ole: '.pp19950_e(implode(', ',array_slice(array_keys($o),0,8))).(count($o)>8?' ja veel '.(count($o)-8):'').'.</span> ':'';
}
/** The form on the card. */
function pp213600_form(string $csrf,string $today): string {
    $h=(string)@file_get_contents(pp213400_file());if(!pp213500_fits($h))return '';
    $e='pp19950_e';$C=pp213600_conf();$N=pp213600_names($h);$sum=[];$f='';
    foreach(['peetri'=>'Peetri Pizza','pappa'=>'Pappa Pizza'] as $b=>$bn){if(!$N[$b])continue;
        $c=$C[$b];$K=pp213600_list($b,$today);$sel=static fn(bool $x):string=>$x?' selected':'';
        $f.='<fieldset><legend>'.$bn.'</legend><label>Kampaania riba<select name="k_'.$b.'"><option value="auto"'.$sel($c['k']==='auto').'>Ise: see, mis parasjagu käib</option><option value=""'.$sel($c['k']===''||($c['k']!=='auto'&&!isset($K[$c['k']]))).'>Ära näita</option>';
        foreach($K as $k=>$r)$f.='<option value="'.$e($k).'"'.$sel($c['k']===(string)$k).'>'.$e($r['t'].' · '.pp203000_range($r)).'</option>';
        $f.='</select></label><label>Esimene pitsa<select name="hp_'.$b.'"><option value="">Nagu kontseptsioonis</option>';
        foreach($N[$b] as $n)$f.='<option value="'.$e($n).'"'.$sel($c['hp']===$n).'>'.$e($n).'</option>';
        $f.='</select></label>';$i=0;$more='';
        foreach(PP213600_LANG as $l=>$t){$x='<label>'.$t.'<input type="text" name="t'.$l.'_'.$b.'" maxlength="120" value="'.$e($c['tx'][$i]).'"'.($i?'':' placeholder="Näiteks: 31.12 oleme avatud kella 18ni"').'></label>';if($i++)$more.=$x;else $f.=$x;}
        $f.='<label>Teade kehtib kuni<input type="date" name="to_'.$b.'" value="'.$e($c['to']).'"></label><details'.($c['tx'][1]!==''||$c['tx'][2]!==''?' open':'').'><summary>Teade vene ja inglise keeles</summary>'.$more.'</details></fieldset>';
        if($c['hp']!=='')$sum[]=$c['hp'];if($c['tx'][0]!==''&&($c['to']===''||$today<=$c['to']))$sum[]='teade';
    }
    return '<details class="m213 v216" id="avaleht"><summary>Avaleht<small>'.$e($sum?implode(', ',array_unique($sum)):'Kampaania, esimene pitsa, teade').'</small></summary><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="sait-valik">'.$f
        .'<p>Kampaaniad teed <a href="?v=kampaaniad">Kampaaniates</a>. Ostukorv arvestab kampaania hinda, kui kampaanias on valitud „Kasumi arvutus: pitsa” õhukese põhjaga ja hind on number. Muidu jääb kodulehe hind. Päris kodulehele siit midagi ei lähe.</p><button type="submit" class="go213b">Salvesta</button></form></details>';
}
