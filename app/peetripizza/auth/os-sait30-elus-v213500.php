<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.35 — Robinsoni OS: the concept «Peetri 3.0» lives with the real pizzerias (owner 29.12 «и управление в дальнейшем тоже»).
   While the page is sent, OS writes into it: the hours, KINNI, Ooteaeg and what is Otsas. What the owner changes in Koduleht or the kitchen changes
   on the tablet is there after the next opening. The file of the owner on the disk is never changed.
   One way only: the concept runs in a sandbox and can not ask or change anything. Only names of products and numbers go in, no orders, no people.
   The clock of the concept becomes the real one. A file that is built in another way is shown as it is (pp213500_fits). */

/** What the page has → what it becomes. Every one must be there exactly once, else nothing is touched. */
const PP213500_CUT=[
    'const t=(k,o={})=>{'=>'const t=(k,o={})=>{k=OS21.k(k);',
    'NOW=()=>S.night?1390:1085'=>'NOW=()=>S.night?1390:OS21.now()',
    'const shutNow=p=>{'=>'const shutNow=p=>{if(OS21)return !OS21.cur(p);',
    'const lahti=p=>'=>'const lahti=p=>OS21?OS21.line(p):',
    'n=shutNow(p),h=p.h[DAY+(n?1:0)];'=>'n=shutNow(p),h=OS21.h(p,n);',
    'XX=fr||p.hh?[]:EX;'=>'XX=fr||p.hh?[]:EX.filter(OS21.ex);',
    "\${EX.map(([k])=>b('ex:'+k"=>"\${EX.filter(OS21.ex).map(([k])=>b('ex:'+k",
    'filter(i=>i&&IMG[P[i].img]);'=>'filter(i=>i&&IMG[P[i].img]).filter(OS21.star);',
    's]).filter(x=>x[0]);'=>'s]).filter(x=>x[0]&&OS21.has(x[0]));',
    'const m=pt().menu.filter(i=>!P[i].hh'=>'const m=pt().menu.filter(i=>OS21.has(i)&&!P[i].hh',
    'opts=pt().menu.filter(i=>!P[i].hh'=>'opts=pt().menu.filter(i=>OS21.has(i)&&!P[i].hh',
    'const feat=()=>(STAR[S.pt]||STAR.kolde).map('=>'const feat=()=>OS21.first(STAR[S.pt]||STAR.kolde).map(',
    '${head(1)}${note()}<section class="show"'=>'${head(1)}${note()}${OS21.top()}<section class="show"',
    'const base=(p,s)=>{s=sz(p,s);'=>'const base=(p,s,h)=>{s=sz(p,s);const a=h?0:OS21.deal(p,s);if(a)return a;',
    '...o.h.map(i=>base(P[i],o.s))'=>'...o.h.map(i=>base(P[i],o.s,1))',
    '<span class="pr">${eur(base(p,S.size))} <small>'=>'<span class="pr">${eur(base(p,S.size))}${OS21.was(p)} <small>',
    'draw();document.fonts.ready.then('=>'OS21.go();draw();document.fonts.ready.then(',
];
function pp213500_fits(string $h): bool {foreach(PP213500_CUT as $a=>$_)if(substr_count($h,$a)!==1)return false;return stripos($h,'<body')!==false;}
/** Addresses of the pizzerias in the concept. */
function pp213500_slugs(string $h): array {return preg_match_all('/"slug":"([a-z0-9-]{2,80})"/',$h,$m)?array_values(array_unique($m[1])):[];}
/** «Nõmme, Pärnu mnt. 326» → nomme-parnu-mnt-326, as on the site. */
function pp213500_slug(string $n): string {
    return trim(preg_replace('/[^a-z0-9]+/','-',strtr(mb_strtolower($n,'UTF-8'),['õ'=>'o','ä'=>'a','ö'=>'o','ü'=>'u','š'=>'s','ž'=>'z']))??'','-');
}
/** slug → [our ids]; the same address can be on both sites. */
function pp213500_ids(array $slugs): array {
    $o=[];$w=array_flip($slugs);
    foreach(array_merge(pp1815_upstream_list(),pp_locations()) as $l){
        $id=is_array($l)?(int)($l['id']??0):0;$s=$id>0?pp213500_slug((string)($l['name']??'')):'';if(isset($w[$s]))$o[$s][$id]=$id;
    }
    return $o;
}
/** One pizzeria now, or null = the site has not said anything lately, then the concept keeps its own example. */
function pp213500_point(int $id,array $S,DateTimeImmutable $now): ?array {
    $row=((array)($S['rows']??[]))[(string)$id]??null;
    if(!is_array($row)||$now->getTimestamp()-(int)($S['at']??0)>PP202900_FRESH)return null;
    $site=(array)($row['hours']??[])?:pp19320_hours($id);$d=[];
    for($i=-1;$i<=7;$i++){$x=pp205800_day($id,$site,$now->modify($i.' day'));if($x===null){$d=null;break;}$d[]=$x?[(int)$x['f'],(int)$x['t']]:0;}
    $N=pp19580_names($id);$low=static fn(string $s):string=>mb_strtolower(trim($s),'UTF-8');$t=$p=[];
    foreach((array)($row['toppings']??[]) as $i)if(isset($N['t'][$i]))$t[]=$low($N['t'][$i]);
    foreach((array)($row['products']??[]) as $i)if(isset($N['p'][$i]))$p[]=$low($N['p'][$i]);
    foreach(pp19580_kitchen($id,$now->getTimestamp()) as $n){$t[]=$low($n);$p[]=$low($n);}
    $w=pp205800_wait($id,$row,(int)$S['at'],$now)??(int)($row['wait']??0);
    return ['c'=>empty($row['closed'])?0:1,'w'=>$w>=5&&$w<=180?$w:null,'d'=>$d,'t'=>array_values(array_unique($t)),'p'=>array_values(array_unique($p))];
}
/** Everything the page needs: m = minutes of the day, w = weekday (0 = Monday), p = «peetri/slug» → point. */
function pp213500_data(array $slugs,DateTimeImmutable $now): array {
    require_once __DIR__.'/os-praegu-v205800.php';$S=pp1847_site_rows();$P=$X=[];$C=pp213600_conf();
    foreach(pp213500_ids($slugs) as $s=>$ids)foreach($ids as $id){$b=pp19900_site_brand($id);$X[$b.'/'.$s]=pp213600_point($id,$C,$now)+['m'=>pp213600_menu($b,$s,$now->getTimestamp())];if(($x=pp213500_point($id,$S,$now))!==null)$P[pp19900_site_brand($id).'/'.$s]=$x;}
    return ['m'=>(int)$now->format('G')*60+(int)$now->format('i'),'w'=>(int)$now->format('N')-1,'at'=>$now->format('H:i'),'p'=>(object)$P,'x'=>(object)$X];
}
/** The page with the data of OS, or the same page. */
function pp213500_live(string $h,DateTimeImmutable $now): string {
    if(!pp213500_fits($h))return $h;
    try{$j=json_encode(pp213500_data(pp213500_slugs($h),$now),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE);}
    catch(Throwable $x){error_log('[Peetri sait30] '.get_class($x));return $h;}
    $js=@file_get_contents(dirname(__DIR__).'/assets/sait30-elus-v213500.js');if(!is_string($j)||!is_string($js)||$js==='')return $h;
    $h=strtr($h,PP213500_CUT);$z=strpos($h,'>',(int)stripos($h,'<body'));
    return substr($h,0,$z+1).PP213600_CSS.'<script>'.str_replace('/*DATA*/null',$j,$js).'</script>'.substr($h,$z+1);
}
/** One line on the card in Koduleht. */
function pp213500_line(string $file,DateTimeImmutable $now): string {
    $h=(string)@file_get_contents($file);if($h==='')return '';
    if(!pp213500_fits($h))return '<p class="lv213">See fail näitab oma näidisandmeid, OS-iga ta ei ole seotud.</p>';
    $s=pp213500_slugs($h);$P=[];try{foreach(array_keys((array)pp213500_data($s,$now)['p']) as $k)$P[substr($k,(int)strpos($k,'/')+1)]=1;}catch(Throwable $x){error_log('[Peetri sait30] '.get_class($x));}
    $a=count($s);$n=count($P);
    return '<p class="lv213">'.pp213600_new($h).($n?'Lahtiolek, ooteaeg ja Otsas tulevad siit OS-ist'.($n<$a?' ('.$n.' pitseeriat '.$a.'-st, ülejäänud on näidis)':'').'. Muudatus jõuab siia kuni 5 minutiga, siis ava sait uuesti.':'Päris seisu praegu ei ole, koduleht ei vasta. Sait näitab näidisandmeid.').'</p>';
}
