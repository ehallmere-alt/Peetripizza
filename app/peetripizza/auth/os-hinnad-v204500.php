<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.45 (125) — owner 26.12: which prints on the wall still have an old price. When a menu, a leaflet or a poster with a price
 * is printed or saved as a file, OS remembers the prices the site had that day; later they are compared with the saved menu of the site.
 * private_data/os-hinnad-v204500.json {key:{'o':kind,'id':pizzeria,'br','sl':page on the site,'t':title,'q':address in OS,'at','p':{pizza:cents}}}.
 * Only names and prices from the public menu. Nothing is written to the site.
 */
const PP204500_HIND='os-hinnad-v204500.json';
const PP204500_KEEP=400;
function pp204500_menu(string $br,string $slug,int $now,bool $ask): ?array {
    if($ask)return pp19880_menu($br,$slug,$now);$j=pp1847_json(pp19880_dir().'/'.$br.'-m-'.$slug.'.json');return is_array($j['d']??null)?$j:null;
}
/** The page of a pizzeria on its site, from the saved list. */
function pp204500_slug(int $id,callable $nameOf,int $now): ?string {
    $br=pp1848_brand($id);$site='';if(function_exists('pp1815_upstream_list'))foreach(pp1815_upstream_list() as $l)if(is_array($l)&&(int)($l['id']??0)===$id)$site=(string)($l['name']??'');
    return pp19880_match([$site,$nameOf($id)],pp19880_list($br,$now),$br==='pappa');
}
/** name => cents of everything with a price. */
function pp204500_prices(array $d,bool $extra=true): array {
    $o=[];foreach((array)($d['pizzas']??[]) as $p)if(($p['c']??null)!==null)$o[(string)$p['n']]=(int)$p['c'];
    if($extra)foreach((array)($d['groups']??[]) as $g)foreach((array)$g['items'] as $x)if(($x['c']??null)!==null&&!pp203400_alcohol((string)$x['n'],(string)$g['n']))$o[(string)$x['n']]??=(int)$x['c']; // Bolognese is a pizza and a pasta: the pizza stays
    return $o;
}
/** A print was made. $p: osa menuu | voldik | suur | plakat, id, lisa, and for a poster pz[] and t. true = remembered. */
function pp204500_note(array $p,array $ids,callable $nameOf,int $now): bool {
    $osa=(string)(is_string($p['osa']??null)?$p['osa']:'');$id=(int)($p['id']??0);if(!in_array($osa,['menuu','voldik','suur','plakat'],true))return false;$ids=array_map('intval',$ids);
    if($osa==='plakat'&&$id===0){$br=($p['br']??'')==='pappa'?'pappa':'peetri';$I=pp19950_brands($ids)[$br]??[];$id=in_array(47,$I,true)?47:(int)($I[0]??0);}
    if(!in_array($id,$ids,true)||($sl=pp204500_slug($id,$nameOf,$now))===null)return false;$br=pp1848_brand($id);$d=pp204500_menu($br,$sl,$now,false)['d']??null;if(!$d)return false;
    $extra=$osa!=='suur'&&($p['lisa']??'1')!=='0'; // v20.61: the big menu has only pizzas
    $P=pp204500_prices($d,$osa!=='plakat'&&$extra);
    if($osa==='plakat'){
        $want=[];foreach(array_slice((array)($p['pz']??[]),0,5) as $n)if(is_string($n))$want[pp203000_key($n)]=true;$P=array_filter($P,static fn($n)=>isset($want[pp203000_key((string)$n)]),ARRAY_FILTER_USE_KEY);
        $t=pp1881m_text((string)($p['t']??''),40)?:implode(', ',array_keys($P));$key='p'.substr(hash('sha256',$id.'|'.$t.'|'.implode('|',array_keys($P))),0,10);
        $q=http_build_query(['v'=>'kampaaniad','osa'=>'reklaam','br'=>$br,'p'=>array_map('strval',array_keys($P)),'t'=>$t,'id'=>(int)($p['id']??0)?:null]);$t='Plakat: '.$t;
    }else{$t=PP203400_OSA[$osa];$key=$osa.$id.($extra?'':'x');$q=http_build_query(['v'=>'trykised','osa'=>$osa,'id'=>$id]+($extra||$osa==='suur'?[]:['lisa'=>'0']));}
    if(!$P)return false;$r=['o'=>$osa,'id'=>$id,'br'=>$br,'sl'=>$sl,'t'=>$t,'q'=>$q,'at'=>$now,'p'=>$P];
    return pp19950_update(PP204500_HIND,static function(array $j)use($key,$r,$now):array{$j[$key]=$r;$j=array_filter($j,static fn($x)=>is_array($x)&&$now-(int)($x['at']??0)<PP204500_KEEP*86400);uasort($j,static fn($a,$b)=>$b['at']<=>$a['at']);return array_slice($j,0,200,true);});
}
/** Every remembered print with what has changed: key => record + 'ch' => [name => [old, new|null]]; $ask = the saved menu may be refreshed. */
function pp204500_prints(array $ids,int $now,bool $ask): array {
    $o=[];$M=[];$ids=array_map('intval',$ids);
    foreach(pp1881m_read(PP204500_HIND) as $k=>$r){if(!is_array($r)||!in_array((int)($r['id']??0),$ids,true)||!is_array($r['p']??null)||$now-(int)$r['at']>PP204500_KEEP*86400)continue;
        $s=$r['br'].'|'.$r['sl'];if(!array_key_exists($s,$M))$M[$s]=pp204500_menu((string)$r['br'],(string)$r['sl'],$now,$ask&&count($M)<4);$m=$M[$s];$ch=[];
        if($m){$N=[];foreach(pp204500_prices($m['d']) as $n=>$c)$N[pp203000_key((string)$n)]??=$c;foreach($r['p'] as $n=>$c){$x=$N[pp203000_key((string)$n)]??null;if($x!==(int)$c)$ch[(string)$n]=[(int)$c,$x];}}
        $o[(string)$k]=$r+['ch'=>$ch,'seen'=>(int)($m['at']??0)];}
    uasort($o,static fn($a,$b)=>[$a['ch']?0:1,-$a['at']]<=>[$b['ch']?0:1,-$b['at']]);return $o;
}
/** For the number on the tab: the site is not asked. */
function pp204500_old_count(array $ids,int $now): int {try{return count(array_filter(pp204500_prints($ids,$now,false),static fn($x)=>(bool)$x['ch']));}catch(Throwable){return 0;}}
function pp204500_forget(array $p,array $ids): string {
    $k=(string)(is_string($p['k']??null)?$p['k']:'');pp206500_say(pp19950_update(PP204500_HIND,static function(array $j)use($k,$ids):?array{if(!isset($j[$k])||!in_array((int)$j[$k]['id'],$ids,true))return null;unset($j[$k]);return $j;}));return 'v=trykised#vana43';
}
/** Above the prints. $c as in pp203400_page. */
function pp204500_old_box(array $c): string {
    $e='pp203400_e';$tz=$c['tz'];$now=$c['now']->getTimestamp();$L=pp204500_prints($c['ids'],$now,true);
    if(!$L)return '';$old=array_filter($L,static fn($x)=>(bool)$x['ch']);$day=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('j.m.Y');
    $row=static function(string $k,array $r)use($c,$e,$day):string{$n=count($r['ch']);$x='';$i=0;
        foreach($r['ch'] as $z=>[$a,$b]){if(++$i>3)break;$pl=$r['o']==='plakat';$x.='<li>'.$e($z).': '.($pl?'kodulehel oli ':'trükitud ').pp203400_eur($a).', '.($b===null?($pl?'nüüd seda enam pole':'kodulehel seda enam pole'):($pl?'nüüd':'kodulehel').' <b>'.pp203400_eur($b).'</b>').'</li>';} // a poster may carry the owner's own price
        return '<li><div class="h43"><b>'.$e($r['t']).'</b><em class="'.($n?'w43':'k43').'">'.($n===0?'Korras':($n===1?'1 hind muutus':$n.' hinda muutus')).'</em></div><small>'.$e(($c['nameOf'])((int)$r['id'])).' · prinditud '.$day((int)$r['at']).'</small>'.($x!==''?'<ul>'.$x.($n>3?'<li>ja veel '.($n-3).'</li>':'').'</ul>':'')
            .'<div class="a43">'.($n?'<a class="btn30" href="?'.$e($r['q']).'">Prindi uus</a>':'').($c['boss']?'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="hd-del"><input type="hidden" name="k" value="'.$e($k).'"><button type="submit" class="sec34">Pole enam väljas</button></form>':'').'</div></li>';};
    $o='<section class="panel wide noprint vh43" id="vana43">';$n=count($old);
    if($old){$o.='<details'.($n<=2?' open':'').'><summary>Vanad hinnad <em class="w43">'.($n===1?'1 trükis':$n.' trükist').'</em></summary><ul class="l43">';foreach($old as $k=>$r)$o.=$row((string)$k,$r);$o.='</ul></details>';}
    $good=array_diff_key($L,$old);if($good){$o.='<details><summary>'.($old?'Korras':'Trükitud hinnad on korras').' <small>'.count($good).'</small></summary><ul class="l43">';foreach($good as $k=>$r)$o.=$row((string)$k,$r);$o.='</ul></details>';}
    return $o.'</section>';
}
