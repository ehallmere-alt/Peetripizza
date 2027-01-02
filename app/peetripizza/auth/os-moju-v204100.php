<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.41 (109, 110, 111) — Robinsoni OS → Kampaaniad.
 *  109 Kuu pitsa: OS advises a pizza from our own sales; one tap makes the campaign (poster, post, task for the kitchens) and the result is counted.
 *  110 Uus pitsa: steps before a new pizza starts tick themselves; after four weeks its place among the other pizzas says keep it or stop.
 *  111 Tulemused: openings of the QR codes (posters, table menus, the box question) next to the sales, by campaign and by pizzeria.
 * Nothing is written to peetripizza.ee / pappapizza.ee: price and menu there are changed by Peetri Pizza, and the pages say so. No customer data.
 * Data: private_data/os-kuupitsa-v204100.json {'m':{campaign:{n,b,m}}, 'u':{id:{n,b,from,ids,k,dec,at}}}. Campaigns stay in os-kampaaniad-v19950.json.
 */
const PP204100_FILE='os-kuupitsa-v204100.json';
const PP204100_MONTH=[1=>'jaanuari','veebruari','märtsi','aprilli','mai','juuni','juuli','augusti','septembri','oktoobri','novembri','detsembri'];
const PP204100_OK=['tehtud'=>'Kampaania on valmis. Köögid näevad seda ülesandena 2 minuti jooksul.','uus'=>'Lisatud. Sammud märgitakse tehtuks ise.','otsus'=>'Otsus salvestatud. Kodulehte see ei muuda.','kustutatud'=>'Kustutatud. Retsept ja kampaania jäid alles.',
    'viga'=>'Ei saanud salvestada. Kontrolli nime ja kuupäeva.','olemas'=>'See on juba lisatud.'];

function pp204100_now(array $c): DateTimeImmutable {return (new DateTimeImmutable('@'.(int)$c['now']))->setTimezone($c['tz']);}
function pp204100_brand_name(string $b): string {return $b==='pappa'?'Pappa Pizza':'Peetri Pizza';}
/** Pizzas sold by these pizzerias, most first: name => pieces. */
function pp204100_sold(array $c,array $ids,string $from,string $to): array {
    $S=pp1861_empty();foreach($ids as $id)$S=pp1861_merge($S,pp1861_sum((array)($c['pts'][$id]['days']??[]),$from,$to));
    return pp1922_pizzas($S['z'],200);
}
/** The month that can be planned now: this one until the 10th, then the next. ['2027-01', from, to] */
function pp204100_month(DateTimeImmutable $now): array {
    $a=(int)$now->format('j')<=10?$now:$now->modify('first day of next month');
    return [$a->format('Y-m'),$a->format('Y-m-d'),$a->format('Y-m-t')];
}
function pp204100_month_name(string $m): string {return PP204100_MONTH[max(1,min(12,(int)substr($m,5,2)))];}

/**
 * Up to three pizzas worth pushing: on the site with a price, with a photo, sold, but outside the first three (those sell anyway) and not a
 * pizza of the last months. Best = most pieces, a growing one goes up. [name, place, pieces, pieces 28 days before, cents, photo]
 */
function pp204100_advice(array $c,string $brand,array $ids): array {
    $n=pp204100_now($c);$t=$n->format('Y-m-d');$a=$n->modify('-28 days')->format('Y-m-d');$Z=pp204100_sold($c,$ids,$a,$t);$P=pp204100_sold($c,$ids,$n->modify('-56 days')->format('Y-m-d'),$a);
    $was=[];foreach((array)(pp1881m_read(PP204100_FILE)['m']??[]) as $r)if(is_array($r)&&($r['b']??'')===$brand&&(string)($r['m']??'')>=$n->modify('first day of this month')->modify('-3 months')->format('Y-m'))$was[pp203000_key((string)($r['n']??''))]=true;
    $o=[];$i=0;foreach($Z as $name=>$q){$i++;$name=(string)$name;
        if($i<=3||$q<8||isset($was[pp203000_key($name)]))continue;
        $c0=pp203000_prices($name,[$brand])[$brand]??null;$ph=pp203800_photo($name,$brand);if($c0===null||$ph==='')continue;
        $b=(int)($P[$name]??0);$o[]=[$name,$i,(int)$q,$b,$c0,$ph,$q*($b>=8?max(.7,min(1.5,$q/$b)):1)];}
    usort($o,static fn($x,$y)=>$y[6]<=>$x[6]);return array_map(static fn($x)=>array_slice($x,0,6),array_slice($o,0,3));
}
/** Toppings from the saved copies of the site menu. */
function pp204100_toppings(string $name,string $brand): string {
    $k=pp203000_key($name);foreach(glob(pp19880_dir().'/'.$brand.'-m-*.json')?:[] as $f)foreach((array)(pp19880_read(basename($f,'.json'))['d']['pizzas']??[]) as $p)
        if(pp203000_key((string)($p['n']??''))===$k&&!empty($p['t']))return mb_substr(implode(', ',array_map('strval',(array)$p['t'])),0,200,'UTF-8');
    return '';
}
/** One campaign by the usual way (auth/os-kampaania-v19950.php), with a task for the kitchens. Returns its id or ''. */
function pp204100_campaign(string $title,string $text,string $price,string $from,string $to,array $ids,string $name): string {
    $pic='';foreach(PP1883_PIZZAS as $k=>$n)if(pp203000_key($n)===pp203000_key($name))$pic=$k;
    parse_str(pp19950_post(['what'=>'save','k'=>'','t'=>$title,'d'=>$text,'p'=>$price,'was'=>'','from'=>$from,'to'=>$to,'grp'=>'valitud','ids'=>$ids,'pic'=>$pic,'cost'=>'','tn'=>$name,'kitchen'=>'1'],$ids),$q);
    return in_array($q['ok95']??'',['sent','saved','nosend'],true)?(string)($q['k']??''):'';
}

/** Owner's buttons (action m41). $c as for the page. Returns the query to show next. */
function pp204100_post(array $p,array $c): string {
    $w=(string)($p['what']??'');$n=pp204100_now($c);$today=$n->format('Y-m-d');$B=pp19950_brands($c['ids']);$b=(string)($p['b']??'');$s=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';
    if($w==='kuu'&&empty($c['lk52']))return (string)(pp1881m_locked('os-kuupitsa-v215200.json',static fn():string=>pp204100_post($p,['lk52'=>1]+$c))?:'v=kampaaniad&osa=kuupitsa&ok41=viga'); // v21.0.52: two taps are one campaign
    if($w==='kuu'){
        [$m,$a,$z]=pp204100_month($n);$q='v=kampaaniad&osa=kuupitsa&ok41=';if(!isset($B[$b]))return $q.'viga';
        foreach((array)(pp1881m_read(PP204100_FILE)['m']??[]) as $k=>$r)if(($r['m']??'')===$m&&($r['b']??'')===$b&&isset(pp19950_all()[$k]))return $q.'olemas';
        foreach(pp204100_advice($c,$b,$B[$b]) as $x)if($x[0]===$s('n')){
            $k=pp204100_campaign(mb_convert_case(pp204100_month_name($m),MB_CASE_TITLE,'UTF-8').' pitsa: '.$x[0],pp204100_toppings($x[0],$b),'alates '.number_format($x[4]/100,2,',','').' €',$a,$z,$B[$b],$x[0]);
            if($k==='')return $q.'viga';
            return $q.(pp19950_update(PP204100_FILE,static function(array $j)use($k,$x,$b,$m):array{$j['m'][$k]=['n'=>$x[0],'b'=>$b,'m'=>$m];$j['m']=array_slice((array)$j['m'],-60,null,true);return $j;})?'tehtud':'viga');}
        return $q.'viga';
    }
    $q='v=kampaaniad&osa=uuspitsa&ok41=';$id=$s('u');$U=(array)(pp1881m_read(PP204100_FILE)['u']??[]);
    if($w==='uus'){
        $name=pp203000_clean($s('n'));$from=$s('from');if(count($B)===1)$b=(string)array_key_first($B);
        if($name===''||!isset($B[$b])||!pp19950_date_ok($from)||$from<$n->modify('-60 days')->format('Y-m-d')||$from>$n->modify('+365 days')->format('Y-m-d')||count($U)>=60)return $q.'viga';
        foreach($U as $r)if(($r['b']??'')===$b&&pp203000_key((string)($r['n']??''))===pp203000_key($name))return $q.'olemas';
        $id=bin2hex(random_bytes(4));
        return pp19950_update(PP204100_FILE,static function(array $j)use($id,$name,$b,$from,$B):array{$j['u'][$id]=['n'=>$name,'b'=>$b,'from'=>$from,'ids'=>$B[$b],'k'=>'','dec'=>'','at'=>time()];return $j;})?$q.'uus&u='.$id:$q.'viga';
    }
    $r=$U[$id]??null;if(!is_array($r))return 'v=kampaaniad&osa=uuspitsa';
    if($w==='kustuta')return $q.(!empty($p['sure'])&&pp19950_update(PP204100_FILE,static function(array $j)use($id):array{unset($j['u'][$id]);return $j;})?'kustutatud':'viga');
    if($w==='otsus'&&in_array($s('d'),['jatan','lopetan',''],true))return $q.(pp19950_update(PP204100_FILE,static function(array $j)use($id,$s):array{$j['u'][$id]['dec']=$s('d');return $j;})?'otsus':'viga').'&u='.$id;
    if($w==='reklaam'){
        if(($r['k']??'')!==''&&isset(pp19950_all()[$r['k']]))return $q.'olemas&u='.$id;
        $rc=pp203000_recipe((string)$r['n'],[(string)$r['b']]);$tx=pp204100_toppings((string)$r['n'],(string)$r['b']);
        if($tx===''&&$rc)$tx=mb_substr(implode(', ',array_filter(array_map(static fn($x)=>trim((string)$x['i']),array_filter($rc[1]['rows'],static fn($x)=>!preg_match('/^(tainas|taigen)$/iu',trim((string)$x['i'])))))),0,200,'UTF-8');
        $c0=pp203000_prices((string)$r['n'],[(string)$r['b']])[$r['b']]??null;$a=max($today,(string)$r['from']);
        $k=pp204100_campaign('Uus pitsa: '.$r['n'],$tx!==''?$tx:'Uus pitsa meie menüüs',$c0!==null?'alates '.number_format($c0/100,2,',','').' €':'',$a,(new DateTimeImmutable($a.' 12:00'))->modify('+27 days')->format('Y-m-d'),array_values(array_intersect($c['ids'],array_map('intval',(array)$r['ids']))),(string)$r['n']);
        return $q.($k!==''&&pp19950_update(PP204100_FILE,static function(array $j)use($id,$k):array{$j['u'][$id]['k']=$k;return $j;})?'tehtud':'viga').'&u='.$id;
    }
    return 'v=kampaaniad&osa=uuspitsa';
}

/* ---------------- 109 ---------------- */
function pp204100_form(array $c,array $f,string $label,bool $primary=true): string {
    $e='pp19950_e';$o='<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="m41">';
    foreach($f as $k=>$v)$o.='<input type="hidden" name="'.$k.'" value="'.$e($v).'">';
    return $o.'<button type="submit"'.($primary?' class="primary"':'').'>'.$label.'</button></form>';
}
function pp204100_links(string $k,string $b): string {
    return '<div class="act95"><a class="btn95 primary" href="?v=plakat&amp;k='.$k.'&amp;br='.$b.'">Plakat</a><a class="btn95" href="?v=kampaaniad&amp;osa=reklaam&amp;k='.$k.'">Postitus</a><a class="btn95" href="?v=kampaaniad&amp;k='.$k.'">Kampaania</a></div>';
}
function pp204100_kuupitsa(array $c): string {
    $e='pp19950_e';$n=pp204100_now($c);$today=$n->format('Y-m-d');$B=pp19950_brands($c['ids']);[$m,$a,$z]=pp204100_month($n);$K=pp19950_visible($c['ids'],(bool)$c['boss']);$S81=[];
    $M=array_filter((array)(pp1881m_read(PP204100_FILE)['m']??[]),static fn($r,$k)=>is_array($r)&&isset($K[$k]),ARRAY_FILTER_USE_BOTH);uasort($M,static fn($x,$y)=>$y['m']<=>$x['m']);
    foreach($B as $b=>$ids){
        $mine=array_filter($M,static fn($r)=>$r['b']===$b);$plan=array_filter($mine,static fn($r)=>$r['m']===$m);$li='';
        foreach($mine as $k=>$r){$x=$K[$k];$st=pp19950_state($x,$today);$P=pp203000_pieces($x,$c['pts'],$today);$q=[array_sum(array_column($P,0)),array_sum(array_column($P,1))];$ph=pp203800_photo((string)$r['n'],$b);
            $li.='<li>'.($ph!==''?'<img src="'.$e(pp204100_small($ph)).'" alt="" width="56" height="56" loading="lazy">':'<i aria-hidden="true"></i>').'<div><b>'.$e($r['n']).'</b><small>'.$e(pp19950_range($x['from'],$x['to'])).'</small></div><p>'
                .($P?($st==='labi'?'Tulemus: ':'Seni: ').'<b>'.$q[1].' tk</b> '.pp1861_delta($q[1],$q[0]).'<small>samadel nädalapäevadel enne '.$q[0].' tk</small>':'<small>'.($st==='tulemas'?'Algab '.$e(pp19950_range($x['from'],$x['from'])):'Võrdluseks pole veel andmeid').'</small>').'</p>'
                .($st!=='labi'?pp204100_links((string)$k,$b):'').'</li>';}
        $o='';
        if(!$plan&&$c['boss']){$A=pp204100_advice($c,$b,$ids);$mn=pp204100_month_name($m);
            $o.='<h3>Soovitus: '.$mn.' pitsa</h3>';
            if(!$A){$Z52=pp204100_sold($c,$ids,$n->modify('-28 days')->format('Y-m-d'),$today);$en52=array_filter(array_slice($Z52,3,null,true),static fn($q)=>$q>=8);
                $np52=array_filter(array_keys($en52),static fn($x)=>pp203000_prices((string)$x,[$b])!==[]&&(pp203000_prices((string)$x,[$b])[$b]??null)!==null); // v21.0.52: the true reason
                $o.='<p class="empty">'.($en52&&!$np52?'Kodulehe hindu pole veel loetud. Ava enne <a href="?v=hinnad">Hinnad</a>.':($en52?'Müüdud pitsadel pole fotot või on need juba olnud kuu pitsad.':'Soovituseks on müüki veel vähe. Vaja on 28 päeva tellimusi.')).'</p>';}
            else{$o.='<ul class="so41">';
                foreach($A as $i=>[$name,$pl,$q,$was,$ct,$ph])$o.='<li'.($i?'':' class="on41"').'><img src="'.$e($ph).'" alt="" width="120" height="120" loading="lazy"><div><b>'.$e($name).'</b><p>'.$pl.'. koht, 28 päevaga '.$q.' tk'.($was>=8?' '.pp1861_delta($q,$was):'').'</p><small>alates '.$e(pp1861_eur($ct)).'</small></div>'
                    .pp204100_form($c,['what'=>'kuu','b'=>$b,'n'=>$name],'Vali '.$mn.' pitsaks',!$i).'</li>';
                $o.='</ul><p class="hint95">Need müüvad hästi, aga pole esikolmikus, seal müüb pitsa niigi. Üks vajutus teeb kampaania '.$e(pp19950_range($a,$z)).', plakati, postituse ja köökidele ülesande ('.count($ids).' '.(count($ids)===1?'pitseeria':'pitseeriat').'). Hind jääb samaks.</p>';}
        }
        $o.=($li!==''?'<ul class="kl41">'.$li.'</ul>':($c['boss']?'':'<p class="empty">Kuu pitsat pole veel valitud.</p>'));$S81[$b]=$o;
    }
    // v21.0.81: both brands say the same words = one card
    $one=count($S81)>1&&count(array_unique($S81))===1;$o='';
    foreach($one?array_slice($S81,0,1,true):$S81 as $b=>$x)$o.='<section class="panel wide k95 kp41"><header><h2>Kuu pitsa'.(count($B)>1&&!$one?': '.pp204100_brand_name((string)$b):'').'</h2></header>'.$x.'</section>';
    return $o;
}

/* ---------------- 110 ---------------- */
/** Steps: [done, name, what to do (html)] */
function pp204100_steps(array $c,string $id,array $r,array $K): array {
    $e='pp19950_e';$b=(string)$r['b'];$rc=pp203000_recipe((string)$r['n'],[$b]);$hr=$rc?'?v=retsept&amp;r='.$rc[0].'&amp;muuda=1':'';$c0=pp203000_prices((string)$r['n'],[$b])[$b]??null;$k=(string)($r['k']??'');$S=[];
    $S[]=[$rc&&pp20500_filled($rc[1]),'Retsept grammidega',$rc?'<a class="btn95" href="'.$hr.'">Lisa grammid</a>':'<form method="post"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="rc-add"><input type="hidden" name="name" value="'.$e($r['n']).'"><button type="submit">Alusta retsepti</button></form>'];
    $S[]=[$rc&&($rc[1]['photo']!==''||!empty($rc[1]['site'])),'Foto',$rc?'<a class="btn95" href="'.$hr.'">Lisa foto</a>':'<small>Pärast retsepti</small>'];
    $S[]=[$rc&&!empty($rc[1]['alok']),'Allergeenid kinnitatud',$rc?'<a class="btn95" href="'.$hr.'">Kinnita</a>':'<small>Pärast retsepti</small>'];
    $S[]=[$c0!==null,$c0!==null?'Hind kodulehel: alates '.$e(pp1861_eur($c0)):'Pitsa ja hind kodulehel','<small>Lisab Peetri Pizza, OS kodulehte ei muuda. Nimi peab olema täpselt „'.$e($r['n']).'”.</small>'];
    $S[]=[$k!==''&&isset($K[$k]),'Plakat, postitus ja ülesanne köögile',pp204100_form($c,['what'=>'reklaam','u'=>$id],'Tee ühe vajutusega',false)];
    return $S;
}
/** Four weeks from the first day: null before the start, else [weeks[4], pieces, place, pizzas, share %, full days gone, advice] */
function pp204100_judge(array $c,array $r): ?array {
    $n=pp204100_now($c);$today=$n->format('Y-m-d');if($r['from']>$today)return null;
    $a=new DateTimeImmutable($r['from'].' 12:00');$ids=array_values(array_intersect($c['ids'],array_map('intval',(array)$r['ids'])));$W=[];$key=pp203000_key((string)$r['n']);
    $get=static function(array $Z)use($key):int{foreach($Z as $x=>$q)if(pp203000_key((string)$x)===$key)return (int)$q;return 0;};
    for($i=0;$i<4;$i++){$f=$a->modify('+'.(7*$i).' days')->format('Y-m-d');$W[]=$f<=$today?$get(pp204100_sold($c,$ids,$f,$a->modify('+'.(7*$i+7).' days')->format('Y-m-d'))):null;}
    $Z=pp204100_sold($c,$ids,$r['from'],$a->modify('+28 days')->format('Y-m-d'));$q=$get($Z);$pl=0;$i=0;foreach($Z as $x=>$v){$i++;if(pp203000_key((string)$x)===$key)$pl=$i;}
    $days=min(28,(int)$a->diff(new DateTimeImmutable($today.' 12:00'))->days);$N=count($Z);$sum=array_sum($Z);
    $ad=$days<28?'':($q<1?'nimi':($pl<=ceil($N/2)?'jata':($pl>floor($N*.75)?'lopeta':'vaata')));
    return [$W,$q,$pl,$N,$sum>0?$q*100/$sum:0.0,$days,$ad];
}
function pp204100_uuspitsa(array $c,string $sel): string {
    $e='pp19950_e';$n=pp204100_now($c);$today=$n->format('Y-m-d');$B=pp19950_brands($c['ids']);$K=pp19950_visible($c['ids'],true);
    $U=array_filter((array)(pp1881m_read(PP204100_FILE)['u']??[]),static fn($r)=>is_array($r)&&isset($B[$r['b']??''])&&pp19950_date_ok((string)($r['from']??'')));uasort($U,static fn($x,$y)=>[$y['from'],$y['at']??0]<=>[$x['from'],$x['at']??0]);$o='';
    foreach($U as $id=>$r){$id=(string)$id;$S=pp204100_steps($c,$id,$r,$K);$dn=count(array_filter(array_column($S,0)));$J=pp204100_judge($c,$r);$dec=(string)($r['dec']??'');$end=(new DateTimeImmutable($r['from'].' 12:00'))->modify('+27 days')->format('Y-m-d');
        $st=$dec==='jatan'?'Jääb menüüsse':($dec==='lopetan'?'Lõpetatud':($J?($J[5]<28?$J[5].'. päev 28-st':'Aeg otsustada'):'Algab '.pp19950_range($r['from'],$r['from'])));
        $o.='<details class="panel wide k95 up41" id="u'.$id.'"'.($sel===$id||($sel===''&&$dec==='')?' open':'').'><summary><h2>'.$e($r['n']).(count($B)>1?' <small>'.pp204100_brand_name((string)$r['b']).'</small>':'').'</h2><span>'.$e($st).'</span></summary><ol class="st41">';
        foreach($S as [$ok,$t,$act])$o.='<li'.($ok?' class="ok41"':'').'><i aria-hidden="true"></i><b>'.$t.'<span class="sr41">'.($ok?' tehtud':' tegemata').'</span></b>'.($ok?'':$act).'</li>';
        $o.='</ol>';if(!empty($r['k'])&&isset($K[$r['k']]))$o.=pp204100_links((string)$r['k'],(string)$r['b']);
        if($J){[$W,$q,$pl,$N,$sh,$days,$ad]=$J;$mx=max(1,...array_map('intval',$W));
            $o.='<h3>Müük, 4 nädalat</h3><ul class="nd41">';foreach($W as $i=>$x)$o.='<li><span>'.($i+1).'. nädal'.($x!==null&&$days<7*$i+7?' <small>pooleli</small>':'').'</span>'.pp1861_hbar((int)$x*100/$mx).'<b>'.($x===null?'–':$x.' tk').'</b></li>';
            $o.='</ul><p>'.($q?'Kokku <b>'.$q.' tk</b>, '.$pl.'. koht '.$N.' pitsa hulgas, '.number_format($sh,1,',','').'% kõigist pitsadest.':'Selle nimega pitsat pole veel müüdud.').'</p>';
            if($ad!=='')$o.='<p class="ad41 '.$ad.'41"><b>'.['jata'=>'Soovitus: jäta menüüsse.','lopeta'=>'Soovitus: lõpeta.','vaata'=>'Soovitus: vaata veel 4 nädalat.','nimi'=>'Kontrolli nime.'][$ad].'</b> '
                .['jata'=>'Müüb paremini kui pooled pitsad.','lopeta'=>'On viimase veerandi hulgas.','vaata'=>'Pole ei tugev ega nõrk.','nimi'=>'Kodulehel võib pitsal olla teine nimi.'][$ad].'</p>';
            else $o.='<p class="hint95">Soovitus tuleb pärast '.$e(pp19950_range($end,$end)).'.</p>';}
        if($J&&$J[5]>=28)$o.='<div class="act95">'.pp204100_form($c,['what'=>'otsus','u'=>$id,'d'=>'jatan'],'Jätan menüüsse',$dec==='jatan').pp204100_form($c,['what'=>'otsus','u'=>$id,'d'=>'lopetan'],'Lõpetan',$dec==='lopetan').'</div>'.($dec==='lopetan'?'<p class="hint95">Kodulehelt võtab pitsa maha Peetri Pizza. Tee köökidele ülesanne, et nad teaksid.</p>':'');
        $o.='<details class="act danger"><summary>Kustuta siit</summary>'.pp204100_form($c,['what'=>'kustuta','u'=>$id,'sure'=>'1'],'Jah, kustuta',false).'</details></details>';}
    $f='<section class="panel wide k95"><header><h2>Uus pitsa</h2></header><p>Kirjuta nimi ja esimene müügipäev. OS näitab, mis on tegemata, ja 4 nädala pärast, kas jätta või lõpetada.</p><form method="post" class="f95"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="m41"><input type="hidden" name="what" value="uus">'
        .'<label>Pitsa nimi<input name="n" maxlength="60" required autocomplete="off" placeholder="Täpselt nagu kodulehel"></label><label>Müügi algus<input type="date" name="from" required min="'.$n->modify('-60 days')->format('Y-m-d').'" max="'.$n->modify('+365 days')->format('Y-m-d').'" value="'.$today.'"></label>';
    if(count($B)>1){$f.='<label>Bränd<select name="b">';foreach($B as $b=>$x)$f.='<option value="'.$b.'">'.pp204100_brand_name($b).'</option>';$f.='</select></label>';}
    return $o.$f.'<div class="w95 act95"><button type="submit" class="primary">Lisa</button></div></form></section>';
}

/* ---------------- 111 ---------------- */
/** Openings since $from: ['k'=>[campaign=>n],'p'=>[pizzeria=>n]] of the poster codes this login sees; a shared poster has pizzeria 0. */
function pp204100_opens(array $ids,string $from): array {
    $o=['k'=>[],'p'=>[]];foreach((array)(pp1881m_read(PP19961_FILE)['u']??[]) as $c=>$r){$c=(string)$c;if(!pp19961_code_ok($c)||!is_array($r))continue;
        $id=(int)substr($c,10);if($id>0&&!in_array($id,$ids,true))continue;$n=0;foreach((array)($r['d']??[]) as $d=>$x)if((string)$d>=$from)$n+=(int)$x;
        $k=substr($c,0,8);$o['k'][$k]=($o['k'][$k]??0)+$n;$o['p'][$id]=($o['p'][$id]??0)+$n;}
    return $o;
}
function pp204100_results(array $c): string {
    $e='pp19950_e';$n=pp204100_now($c);$today=$n->format('Y-m-d');$from=$n->modify('-29 days')->format('Y-m-d');$to=$n->modify('+1 day')->format('Y-m-d');$prev=$n->modify('-59 days')->format('Y-m-d');
    $Q=pp204100_opens($c['ids'],$from);$V=pp203400_votes($c['ids'],$from);$R=[];
    foreach(pp19950_visible($c['ids'],false) as $k=>$r)if($r['to']>=$from&&$r['from']<=$today)$R[]=[$r['t'],pp19950_range($r['from'],$r['to']),(int)($Q['k'][$k]??0),pp19950_result($r,$c['pts'],$today),$k];
    usort($R,static fn($x,$y)=>$y[2]<=>$x[2]);
    $T=[];foreach($c['ids'] as $id){$id=(int)$id;$days=(array)($c['pts'][$id]['days']??[]);$a=pp1861_sum($days,$from,$to);$b=pp1861_sum(pp201800_fair($days,'30',$from,$n),$prev,$from);
        $x=[$id,(int)($Q['p'][$id]??0),pp203900_opens($id,$from),array_sum($V[$id]??[]),(float)$a['m'],(float)$b['m']];if($x[1]+$x[2]+$x[3]>0)$T[]=$x;}
    usort($T,static fn($x,$y)=>$y[1]+$y[2]+$y[3]<=>$x[1]+$x[2]+$x[3]);
    $kind=['Plakatid'=>array_sum($Q['p']),'Lauamenüü'=>array_sum(array_column($T,2)),'Küsimus karbil'=>array_sum(array_column($T,3))];
    // v21.0.94: with nothing in the last 30 days the page was empty, though older campaigns had their result
    $O94=[];foreach(pp19950_visible($c['ids'],false) as $k=>$r)if($r['to']<$from&&pp19950_state($r,$today)==='labi'&&($x=pp19950_result($r,$c['pts'],$today)))$O94[]=[$r['t'],pp19950_range($r['from'],$r['to']),0,$x,$k,$r['to']];
    usort($O94,static fn($x,$y)=>$y[5]<=>$x[5]);$old94='';
    if($O94){$row=static fn(array $x):string=>'<li><a href="?v=kampaaniad&amp;k='.$x[4].'"><span class="n95"><b>'.$e($x[0]).'</b><small>'.$e($x[1]).'</small></span><strong>'.(pp1861_delta($x[3]['m'],$x[3]['pm'])?:'sama').'<small>'.pp1861_eur($x[3]['m'],true).', enne '.pp1861_eur($x[3]['pm'],true).'</small></strong></a></li>';
        $old94='<h3>Varasemad kampaaniad</h3><p class="hint95">Käive kampaania ajal ja sama pikal ajal enne seda.</p><ul class="ls95 vk94">'.implode('',array_map($row,array_slice($O94,0,5))).'</ul>'.(count($O94)>5?'<details class="fo78"><summary>Vanemad <small>'.(count($O94)-5).'</small></summary><ul class="ls95 vk94">'.implode('',array_map($row,array_slice($O94,5,30))).'</ul></details>':'');}
    if(!$R&&!$T&&!$O94)$GLOBALS['pp215500_noprint']=true; // v21.0.66: only zeros
    $o='<section class="panel wide k95 tu41"><header><h2>Milline reklaam töötas</h2><p>QR-koodid ja müük, viimased 30 päeva</p></header>';
    if(!$R&&!$T&&!array_sum($kind))return $o.'<p class="empty">Viimase 30 päeva jooksul kampaaniaid polnud. QR-koode pole veel avatud. Prindi plakat või lauamenüü, siis tulevad arvud siia.</p>'.$old94.'</section>'; // v21.0.81: no row of zeros
    $z=!array_sum($kind);if(!$z){$o.='<dl class="res95">'; // v21.0.85: no row of zeros with campaigns either
    foreach($kind as $k=>$v)$o.='<div><dt>'.pp207000_ico(['Plakatid'=>'trykised','Lauamenüü'=>'menuu'][$k]??'kkk').$k.'</dt><dd>'.pp203000_n($v).'</dd><small>'.($k==='Küsimus karbil'?($v===1?'vastus':'vastust'):($v===1?'avamine':'avamist')).'</small></div>';
    $o.='</dl>';}
    if($R){$o.='<h3>Kampaaniad</h3><div class="tablewrap"><table class="tb41 km87"><thead><tr><th>Kampaania</th><th>Avamisi</th><th>Käive</th></tr></thead><tbody>';
        foreach($R as [$t,$w,$q,$x,$k])$o.='<tr><th><a href="?v=kampaaniad&amp;k='.$k.'">'.$e($t).'</a><small>'.$e($w).'</small></th><td'.($z?' class="z85">–':' data-s="'.($q===1?'avamine':'avamist').'"><b>'.$q.'</b>').'</td><td>'.($x?(pp1861_delta($x['m'],$x['pm'])?:'sama').'<small>'.pp1861_eur($x['m'],true).', enne '.pp1861_eur($x['pm'],true).'</small>':'<small>andmeid veel pole</small>').'</td></tr>';
        $o.='</tbody></table></div>';}
    else $o.='<p class="empty">Viimase 30 päeva jooksul kampaaniaid polnud.'.($T||array_sum($kind)?'':' QR-koode pole veel avatud. Prindi plakat või lauamenüü, siis tulevad arvud siia.').'</p>';
    if($T){$o.='<h3>Pitseeriad</h3><div class="tablewrap"><table class="tb41"><thead><tr><th>Pitseeria</th><th>Plakat</th><th>Laud</th><th>Karp</th><th>Käive</th></tr></thead><tbody>';
        foreach($T as [$id,$p,$l,$v,$m,$b])$o.='<tr><th>'.($c['brandChip'])($id).'<a href="?v=koht&amp;id='.$id.'">'.$e(($c['nameOf'])($id)).'</a></th><td>'.($p?:'–').'</td><td>'.($l?:'–').'</td><td>'.($v?:'–').'</td><td>'.($b>0?(pp1861_delta($m,$b)?:'sama'):'–').'</td></tr>';
        $o.='</tbody></table></div>'.(!empty($Q['p'][0])?'<p class="hint95">Ühist plakatit avati '.$Q['p'][0].((int)$Q['p'][0]===1?' kord':' korda').', pitseeriat sealt ei näe. Et näha, vali plakatil pitseeria.</p>':'');}
    elseif($R&&!array_sum($kind))$o.='<p class="empty">QR-koode pole veel avatud. Prindi plakat või lauamenüü, siis tulevad arvud siia.</p>';
    return $o.$old94.'<p class="hint95">Viimased 30 päeva. Loeme avamisi, mitte tellimusi. Käive on võrreldud sama pika ajaga enne, ka ilm ja pühad mõjutavad. Flaieri ja menüülehe kood viib otse kodulehele, seda me ei loe.</p></section>';
}

/* ---------------- pages ---------------- */
/** '' = not our page. */
function pp204100_page(array $c,string $osa): string {
    if(!in_array($osa,['kuupitsa','uuspitsa','tulemused'],true)||($osa==='uuspitsa'&&!$c['boss']))return '';
    $c['ids']=array_map('intval',$c['ids']);$m=(string)(is_string($c['get']['ok41']??null)?$c['get']['ok41']:'');
    $o='<p class="st19-backlink">'.pp19980_back('?v=kampaaniad','Kampaaniad').'</p>';
    if(isset(PP204100_OK[$m]))$o.='<p class="msg86'.(in_array($m,['viga','olemas'],true)?'':' ok').'" role="status">'.PP204100_OK[$m].'</p>';
    return $o.($osa==='tulemused'?pp204100_results($c):($osa==='kuupitsa'?pp204100_kuupitsa($c):pp204100_uuspitsa($c,(string)(is_string($c['get']['u']??null)?$c['get']['u']:''))));
}
/** Two rows on the first page of Kampaaniad. */
function pp204100_entry(array $c): string {
    $e='pp19950_e';$n=pp204100_now($c);[$m]=pp204100_month($n);$J=pp1881m_read(PP204100_FILE);$K=pp19950_visible($c['ids'],(bool)$c['boss']);$now=[];$plan=false;
    foreach((array)($J['m']??[]) as $k=>$r)if(is_array($r)&&isset($K[$k])){if($r['m']===$m)$plan=true;if(pp19950_state($K[$k],$n->format('Y-m-d'))==='kaib')$now[]=(string)$r['n'];}
    $a=$now?'Praegu: '.implode(', ',$now):($plan?'Järgmine on valitud':'OS soovitab müügi järgi, üks vajutus teeb kõik valmis');
    $o='<section class="panel wide k95 en41"><ul class="ls95 av95">';
    if($c['boss']||$now)$o.='<li><a class="i70" href="?v=kampaaniad&amp;osa=kuupitsa">'.pp207000_ico('kampaaniad&osa=kuupitsa').'<span class="n95"><b>Kuu pitsa</b><small>'.$e($a).'</small></span><strong aria-hidden="true">›</strong></a></li>';
    if($c['boss']){$u=0;foreach((array)($J['u']??[]) as $r)if(is_array($r)&&($r['dec']??'')==='')$u++;
        $o.='<li><a class="i70" href="?v=kampaaniad&amp;osa=uuspitsa">'.pp207000_ico('kampaaniad&osa=uuspitsa').'<span class="n95"><b>Uus pitsa</b><small>'.($u?$u.($u===1?' pitsa':' pitsat').' käsil':'Sammud alguseni, 4 nädala pärast jätta või lõpetada').'</small></span><strong aria-hidden="true">›</strong></a></li>';}
    return $o.'<li><a class="i70" href="?v=kampaaniad&amp;osa=tulemused">'.pp207000_ico('kampaaniad&osa=tulemused').'<span class="n95"><b>Tulemused</b><small>Milline reklaam töötas</small></span><strong aria-hidden="true">›</strong></a></li></ul></section>'; // v20.60: was a tab
}
