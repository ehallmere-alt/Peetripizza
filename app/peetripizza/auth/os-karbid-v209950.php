<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.99.5 — Robinsoni OS → Tainas → «Karbid» (owner 27.12 «Добавим еще kulukaubandus. Доставляют коробки, будем считать коробки»).
 * A pizzeria writes down what was delivered and now and then what is on the shelf. Used = the count before + delivered − the count now.
 * Never count used boxes from the pizzas we see: the app does not see all that is sold (Kolde: 40 pizzas a week, dough for 390 at a time).
 * Sizes and packs are chosen by the owner; the suggestions are the pizza boxes of kulukaubandus.ee, read 27.12.2026.
 * Nothing is ordered or sent anywhere. Own file private_data/os-karbid-v209950.json, no data of customers.
 */
const PP209950_FILE='os-karbid-v209950.json';
const PP209950_SITE=[['20 × 20 cm',100],['33 × 33 cm',50],['40 × 40 cm',50]];
const PP209950_TYPES=8;   // sizes at most
const PP209950_KEEP=400;  // entries per pizzeria
const PP209950_BACK=90;   // an entry may be this many days old
const PP209950_WINDOW=60; // used per day: counts of the last days
const PP209950_LOW=7;     // days left: «vähe»

function pp209950_e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp209950_n(int|float $v): string {return number_format((float)$v,0,',',"\u{00a0}");}
/** Sizes: id => ['n'=>name,'k'=>boxes in a pack]. */
function pp209950_types(): array {
    $o=[];foreach((array)(pp1881m_read(PP209950_FILE)['t']??[]) as $id=>$r)
        if(is_array($r)&&preg_match('/^[a-f0-9]{8}$/D',(string)$id)&&trim((string)($r['n']??''))!==''&&(int)($r['k']??0)>0)$o[(string)$id]=['n'=>(string)$r['n'],'k'=>(int)$r['k']];
    return $o;
}
/** Entries of a pizzeria, the oldest first: ['i'=>id,'d'=>day,'k'=>'in'|'count','q'=>[size=>boxes],'at'=>time]. */
function pp209950_rows(int $pid): array {
    $o=[];foreach((array)(pp1881m_read(PP209950_FILE)['m'][(string)$pid]??[]) as $r)
        if(is_array($r)&&pp19950_date_ok((string)($r['d']??''))&&in_array($r['k']??'',['in','count'],true)&&is_array($r['q']??null))$o[]=['i'=>(string)($r['i']??''),'d'=>$r['d'],'k'=>$r['k'],'q'=>array_map('intval',$r['q']),'at'=>(int)($r['at']??0)];
    usort($o,static fn($a,$b)=>[$a['d'],$a['at']]<=>[$b['d'],$b['at']]);return $o;
}
function pp209950_gap(string $a,string $b): int {return (int)round((strtotime($b.' 12:00 UTC')-strtotime($a.' 12:00 UTC'))/86400);}
/**
 * One size of one pizzeria. 'c' last count [day, boxes] or null, 'in' delivered after it, 'day' used per day (null = two counts are missing),
 * 'now' about how many are left (null = not known), 'left' days they last, 'bad' more boxes counted than there could be.
 */
function pp209950_state(array $rows,string $t,string $today): array {
    $c=null;$in=0;$used=0;$days=0;$bad=false;$from=(new DateTimeImmutable($today))->modify('-'.PP209950_WINDOW.' days')->format('Y-m-d');
    foreach($rows as $r){if(!isset($r['q'][$t])||$r['d']>$today)continue;$n=$r['q'][$t];
        if($r['k']==='in'){$in+=$n;continue;}
        if($c&&($g=pp209950_gap($c[0],$r['d']))>0){$u=$c[1]+$in-$n;$bad=$u<0;if(!$bad&&$r['d']>=$from){$used+=$u;$days+=$g;}}
        $c=[$r['d'],$n];$in=0;}
    $s=['c'=>$c,'in'=>$in,'day'=>$days>=3?$used/$days:null,'now'=>null,'left'=>null,'bad'=>$bad];if(!$c)return $s;
    $g=pp209950_gap($c[0],$today);if($g===0)$s['now']=(float)($c[1]+$in);elseif($s['day']!==null)$s['now']=max(0.0,$c[1]+$in-$s['day']*$g);
    if($s['now']!==null&&$s['day']>0)$s['left']=(int)floor($s['now']/$s['day']);
    return $s;
}

/** Owner and Juhataja (own pizzerias); sizes only the owner. Returns the query of the next page. */
function pp209950_post(array $p,array $ids,bool $boss,DateTimeImmutable $now): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?trim($p[$k]):'';$w=$g('what');$no='Midagi ei muutunud. Kontrolli ja proovi uuesti.';
    if($w==='types'){
        if(!$boss)return 'v=karbid';
        $old=pp209950_types();$T=[];
        foreach((array)($p['s']??[]) as $i)if(is_string($i)&&isset(PP209950_SITE[(int)$i]))$T[bin2hex(random_bytes(4))]=['n'=>PP209950_SITE[(int)$i][0],'k'=>PP209950_SITE[(int)$i][1]];
        $N=(array)($p['n']??[]);$K=(array)($p['k']??[]);
        foreach($N as $id=>$n){$n=pp19950_text($n,40);if($n==='')continue;$k=is_string($K[$id]??null)&&ctype_digit(trim($K[$id]))?(int)trim($K[$id]):0;
            if($k<1||$k>5000){pp206500_say(false,'Kirjuta, mitu karpi on pakis: '.$n.'.');return 'v=karbid#suurused99';}
            $T[isset($old[(string)$id])?(string)$id:bin2hex(random_bytes(4))]=['n'=>$n,'k'=>$k];}
        if(count($T)>PP209950_TYPES){pp206500_say(false,'Kuni '.PP209950_TYPES.' suurust.');return 'v=karbid#suurused99';}
        pp206500_say(pp19950_update(PP209950_FILE,static function(array $j)use($T):array{$j['t']=$T;return $j;}));return 'v=karbid';
    }
    $pid=ctype_digit($g('id'))?(int)$g('id'):0;if(!in_array($pid,array_map('intval',$ids),true)){pp206500_say(false,'Vali pitseeria.');return 'v=karbid';}
    $back='v=karbid&id='.$pid;
    if($w==='del'){
        $i=$g('i');if(empty($p['sure'])){pp206500_say(false,'Märgi enne linnuke.');return $back.'#p'.$pid;}
        $hit=false;$ok=pp19950_update(PP209950_FILE,static function(array $j)use($pid,$i,&$hit):?array{$l=(array)($j['m'][(string)$pid]??[]);
            $n=array_values(array_filter($l,static fn($r)=>!is_array($r)||($r['i']??'')!==$i));$hit=count($n)<count($l);if(!$hit)return null;$j['m'][(string)$pid]=$n;return $j;});
        pp206500_say($ok&&$hit,$ok&&$hit?'Kustutatud.':$no);return $back.'#p'.$pid;
    }
    if($w!=='add')return 'v=karbid';
    $k=$g('k')==='count'?'count':'in';$d=$g('d');$today=$now->format('Y-m-d');
    if(!pp19950_date_ok($d)||$d>$today||pp209950_gap($d,$today)>PP209950_BACK){pp206500_say(false,'Kontrolli kuupäeva.');return $back;}
    $q=[];$num=static fn(mixed $v):?int=>is_string($v)&&trim($v)!==''?(ctype_digit(trim($v))&&strlen(trim($v))<6?(int)trim($v):-1):null;
    foreach(pp209950_types() as $t=>$r){$a=$num($p['p'][$t]??null);$b=$num($p['l'][$t]??null);if($a===null&&$b===null)continue;
        if($a===-1||$b===-1){pp206500_say(false,'Kirjuta kogus ainult numbritega.');return $back;}
        $x=(int)$a*$r['k']+(int)$b;if($k==='in'&&$x===0)continue;$q[$t]=$x;}
    if(!$q){pp206500_say(false,'Kirjuta vähemalt üks kogus.');return $back;}
    $row=['i'=>bin2hex(random_bytes(4)),'d'=>$d,'k'=>$k,'q'=>$q,'at'=>$now->getTimestamp()];
    $ok=pp19950_update(PP209950_FILE,static function(array $j)use($pid,$row):array{$l=array_values((array)($j['m'][(string)$pid]??[]));$z=end($l);
        if(is_array($z)&&[$z['d']??'',$z['k']??'',$z['q']??[]]==[$row['d'],$row['k'],$row['q']]&&$row['at']-(int)($z['at']??0)<30)return $j; // the button was pressed twice
        $l[]=$row;$j['m'][(string)$pid]=array_slice($l,-PP209950_KEEP);return $j;});
    pp206500_say($ok,$ok?($k==='in'?'Saadetis on kirjas.':'Loetud kogus on kirjas.'):$no);return $back.'#p'.$pid;
}

/** Kulukaubandus among the suppliers: added once, a deleted one does not come back. Contacts: kulukaubandus.ee, 27.12.2026. */
function pp209950_supplier(): void {
    $L=pp19280_all('partnerid');if(!$L||!empty(pp1881m_read(PP209950_FILE)['sp']))return; // an empty list keeps its own first step
    if(!pp19950_update(PP209950_FILE,static function(array $j):?array{if(!empty($j['sp']))return null;$j['sp']=1;return $j;}))return;
    foreach($L as $r)if(preg_match('/kulukaubandus/iu',$r['title']))return;
    pp19280_write(static function(array $j):array{$j['partnerid'][bin2hex(random_bytes(4))]=['title'=>'Kulukaubandus','what'=>'Pitsakarbid','kw'=>'','contact'=>'','phone'=>'+372 678 0832','email'=>'tallinn@kulukaubandus.ee',
        'web'=>'https://kulukaubandus.ee','photo'=>'','terms'=>'Tallinn, Kalda 7. Kauplus ja ladu avatud E–R 8.30–17.00.','file'=>'','at'=>time()];return $j;});
}

/** Rows of one pizzeria, a size on a row. */
function pp209950_sizes(array $rows,array $types,string $today,callable $day): array {
    $e='pp209950_e';$n='pp209950_n';$o='';$min=null;
    foreach($types as $t=>$r){$s=pp209950_state($rows,(string)$t,$today);if(!$s['c']&&!$s['in'])continue;$cls='';$why=[];
        if(!$s['c']){$main='toodud '.$n($s['in']).' tk';$why[]='Loe karbid üle, siis näed jääki.';}
        else{
            $exact=$s['now']!==null&&pp209950_gap($s['c'][0],$today)===0;
            if($s['now']===null)$main='loetud '.$n($s['c'][1]).' tk';
            elseif($exact)$main=$n($s['now']).' tk';
            elseif($s['now']<1){$main='peaks otsas olema';$cls='low';}
            else $main='umbes '.$n($s['now']>=50?round($s['now']/10)*10:max(1,round($s['now']))).' tk';
            $why[]=$exact?'loetud täna':($s['now']===null?$day($s['c'][0]):'loetud '.$day($s['c'][0]).' '.$n($s['c'][1]).' tk');
            if($s['in']&&!$exact)$why[]='pärast toodi '.$n($s['in']).' tk';
            if($s['day']!==null)$why[]='kulub '.($s['day']>0&&$s['day']<1?'alla ühe':$n(round($s['day']))).' päevas';elseif(!$s['bad'])$why[]='kulu selgub järgmisest lugemisest';
            if($s['bad'])$why[]='karpe on rohkem, kui kirjas: mõni saadetis on märkimata';}
        if($s['left']!==null){if($s['left']<=PP209950_LOW)$cls='low';$min=$min===null?$s['left']:min($min,$s['left']);}
        $o.='<li class="'.$cls.'"><span class="s99">'.$e($r['n']).'</span><b>'.$main.'</b>'.($s['left']!==null&&$s['now']>=1?'<em>'.($s['left']<1?'jätkub tänaseks':'jätkub umbes '.$s['left'].' päevaks').'</em>':'').'<small>'.implode(' · ',$why).'</small></li>';}
    return [$o,$min];
}

/** $c: ids, nameOf, brandChip, now, csrf, boss, get */
function pp209950_page(array $c): string {
    $e='pp209950_e';$n='pp209950_n';$now=$c['now'];$today=$now->format('Y-m-d');$ids=array_map('intval',$c['ids']);$T=pp209950_types();$boss=$c['boss'];
    $day=static function(string $d):string{$x=new DateTimeImmutable($d.' 12:00');return PP1861_WD[(int)$x->format('N')].' '.$x->format('j.n');};
    $hid=static fn(string $w):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="kr99"><input type="hidden" name="what" value="'.$w.'">';
    $o='<p class="st19-backlink noprint">'.pp19980_back('?v=tainas','Tainas').'</p>';
    if(!$T)return $o.'<section class="panel wide kr99"><header><h2>'.str_replace('<svg ','<svg class="i95" ',pp207000_ico('karbid')).'Karbid</h2></header>'.($boss
        ?'<p class="lead99">Milliseid pitsakarpe te tellite? Need suurused on Kulukaubanduse poes.</p><form method="post" class="ty99">'.$hid('types').pp209950_types_form([],true).'<button type="submit" class="primary">Salvesta</button></form>'
        :'<p class="empty">Omanik valib enne karpide suurused.</p>').'</section>';
    $one=is_string($c['get']['id']??null)&&in_array((int)$c['get']['id'],$ids,true)?(int)$c['get']['id']:(count($ids)===1?$ids[0]:0);
    $o.='<div class="gr99"><section class="panel wide kr99" id="lisa99"><header><h2>'.str_replace('<svg ','<svg class="i95" ',pp207000_ico('karbid')).'Pane kirja</h2></header><form method="post" class="ad99">'.$hid('add').'<div class="tp99"><label>Pitseeria<select name="id" required>'.($one?'':'<option value="">Vali</option>');
    foreach($ids as $id)$o.='<option value="'.$id.'"'.($id===$one?' selected':'').'>'.$e(($c['nameOf'])($id)).'</option>';
    $o.='</select></label><label>Kuupäev<input type="date" name="d" value="'.$today.'" max="'.$today.'" required></label></div>'
        .'<fieldset class="md99"><legend class="sr">Mida kirja panna</legend><label><input type="radio" name="k" value="in" checked><span><b>Toodi juurde</b><small>saadetis</small></span></label><label><input type="radio" name="k" value="count"><span><b>Lugesin üle</b><small>kõik, mis on riiulil</small></span></label></fieldset><ul class="q99">';
    foreach($T as $t=>$r)$o.='<li><span><b>'.$e($r['n']).'</b><small>pakis '.$n($r['k']).'</small></span><label>Pakke<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="5" autocomplete="off" name="p['.$t.']"></label><label>Lahtiseid<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="5" autocomplete="off" name="l['.$t.']"></label></li>';
    $o.='</ul><button type="submit" class="primary">Salvesta</button></form></section>';
    $R=[];$none=0;
    foreach($ids as $id){$rows=pp209950_rows($id);[$h,$min]=$rows?pp209950_sizes($rows,$T,$today,$day):['',null];if($h===''){$none++;continue;}$R[]=[$min??9999,($c['nameOf'])($id),$id,$h,$rows];}
    usort($R,static fn($a,$b)=>[$a[0],$a[1]]<=>[$b[0],$b[1]]);
    $o.='<section class="panel wide kr99 ls99"><header><h2>'.pp1895_ico('shop').'Mis on alles</h2></header>';
    if(!$R)$o.='<p class="empty">Ühtegi saadetist ega lugemist pole veel kirjas.</p>';
    foreach($R as [,$nm,$id,$h,$rows]){
        $o.='<article id="p'.$id.'"><h3>'.($c['brandChip'])($id).$e($nm).'</h3><ul class="z99">'.$h.'</ul><details><summary>Saadetised ja lugemised: '.count($rows).'</summary><ul class="h99">';
        foreach(array_slice(array_reverse($rows),0,20) as $r){$w=[];foreach($r['q'] as $t=>$q)if(isset($T[$t]))$w[]=$e($T[$t]['n']).' <b>'.$n($q).' tk</b>';if(!$w)$w[]='eemaldatud suurus';
            $o.='<li><span>'.$day($r['d']).' '.($r['k']==='in'?'toodi':'loeti').': '.implode(', ',$w).'</span><form method="post">'.$hid('del').'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="i" value="'.$e($r['i']).'"><label><input type="checkbox" name="sure" value="1" required> Vale kirje</label><button type="submit" class="sec32">Kustuta</button></form></li>';}
        $o.='</ul></details></article>';}
    if($R&&$none)$o.='<p class="hint30">'.$none.($none===1?' pitseeria pole':' pitseeriat pole').' veel midagi kirja pannud.</p>';
    $o.='<p class="hint30">Kulu arvutatakse kahe lugemise vahest, mitte müüdud pitsadest: OS ei näe kogu müüki. Loe riiul üle umbes kord nädalas. OS ise midagi ei telli.</p></section></div>';
    if($boss)$o.='<details class="panel wide kr99" id="suurused99"><summary>Karpide suurused: '.$e(implode(', ',array_column($T,'n'))).'</summary><form method="post" class="ty99">'.$hid('types').pp209950_types_form($T,false).'<p class="hint30">Tühjaks jäetud nimi võtab suuruse nimekirjast ära.</p><button type="submit" class="primary">Salvesta</button></form></details>';
    return $o;
}
function pp209950_types_form(array $T,bool $first): string {
    $e='pp209950_e';$o='';
    if($first){$o.='<ul class="si99">';foreach(PP209950_SITE as $i=>[$n,$k])$o.='<li><label><input type="checkbox" name="s[]" value="'.$i.'"><span><b>'.$e($n).'</b><small>pakis '.$k.'</small></span></label></li>';$o.='</ul><p class="lead99">Teie oma karp, näiteks logoga:</p>';}
    $row=static fn(string $id,string $n,string $k):string=>'<li><label>Karp<input type="text" name="n['.$id.']" maxlength="40" value="'.$e($n).'"></label><label>Pakis<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="4" name="k['.$id.']" value="'.$e($k).'"></label></li>';
    $o.='<ul class="tr99">';foreach($T as $id=>$r)$o.=$row((string)$id,$r['n'],(string)$r['k']);
    for($i=0,$m=min($first?2:1,PP209950_TYPES-count($T));$i<$m;$i++)$o.=$row('uus'.$i,'','');
    return $o.'</ul>';
}
