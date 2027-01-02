<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (5) — owner 24.12 «Го все»: the franchise fee of a month as an invoice (PDF).
 * Fee = the contract in Frantsiis → Lepingud (auth/os-stats-v19320.php) and the month's turnover; the owner may correct the sum, checks the
 * buyer and presses «Koosta arve». From then on number, names and sums are frozen: later changes of the contract or orders do not touch it.
 * One live invoice per pizzeria and month; a cancelled one keeps its number. Nothing is sent, the owner downloads the PDF. Owner only.
 * Data: private_data/os-arved-v19960.json {'s':seller,'b':{pizzeria:buyer},'a':{number:invoice}}. Company data only, no customers.
 */
require_once __DIR__.'/pdf-v19960.php';
const PP19965_FILE='os-arved-v19960.json';
const PP19965_WHO=['name'=>['Ettevõte',90],'reg'=>['Registrikood',20],'kmkr'=>['KMKR number',20],'addr'=>['Aadress',120]];
const PP19965_SELL=PP19965_WHO+['iban'=>['IBAN',42],'email'=>['E-post',80],'vat'=>['Käibemaks, %',5],'days'=>['Maksetähtaeg, päeva',3]];
const PP19965_MON=['','jaanuar','veebruar','märts','aprill','mai','juuni','juuli','august','september','oktoober','november','detsember'];
const PP19965_OK=['seller'=>'Sinu andmed salvestatud.','made'=>'Arve on koostatud. Laadi PDF alla ja saada ise.','void'=>'Arve on tühistatud, number jääb alles.','dup'=>'Selle kuu arve on juba olemas.',
    'noseller'=>'Täida enne oma ettevõtte andmed: nimi, registrikood ja IBAN.','nobuyer'=>'Kirjuta ostja ettevõte ja registrikood.','sum'=>'Kontrolli summat.','month'=>'Arve saab teha lõppenud kuu kohta.','iban'=>'IBAN on vigane ja jäi endiseks. Muu on salvestatud.','kmkr'=>'KMKR number on EE ja 9 numbrit, see jäi endiseks. Muu on salvestatud.','vat'=>'Käibemaks on arv 0 kuni 40, see jäi endiseks. Muu on salvestatud.','days'=>'Maksetähtaeg on 1 kuni 90 päeva, see jäi endiseks. Muu on salvestatud.','mail'=>'E-posti aadress on vigane ja jäi endiseks. Muu on salvestatud.','fail'=>'Ei saanud salvestada (private_data).'];

function pp19965_data(): array {
    $j=pp1881m_read(PP19965_FILE);$s=[];foreach(array_keys(PP19965_SELL) as $k)$s[$k]=(string)($j['s'][$k]??'');
    if($s['vat']==='')$s['vat']='24';if($s['days']==='')$s['days']='14';
    return ['s'=>$s,'b'=>(array)($j['b']??[]),'a'=>(array)($j['a']??[])];
}
function pp19965_month_name(string $m): string {return PP19965_MON[(int)substr($m,5,2)].' '.substr($m,0,4);}
function pp19965_months(string $today): array {$o=[];$d=new DateTimeImmutable(substr($today,0,7).'-01');for($i=0;$i<12;$i++){$d=$d->modify('-1 month');$o[]=$d->format('Y-m');}return $o;}
/** Fees of a finished month: [id => ['pay','cents','m',…]], example contracts left out. */
function pp19965_fees(string $m,array $pts): array {
    $a=$m.'-01';$b=(new DateTimeImmutable($a))->modify('first day of next month')->format('Y-m-d');$t=[];
    foreach($pts as $id=>$p)$t[(int)$id]=(int)pp1861_sum((array)$p['days'],$a,$b)['m'];
    return array_filter(pp19320_fees($t,$a,$b,true,static fn(int $i,string $x,string $y):int=>(int)pp1861_sum((array)($pts[$i]['days']??[]),$x,$y)['m']),static fn($f)=>!$f['demo']);
}
/** v21.0.52: what the owner must look at before making the invoice: a part of the month, orders not read to the end, a sum OS cannot count. */
function pp215200_check(int $id,array $f,array $p,string $m): array {
    $d=static fn(string $x):string=>(new DateTimeImmutable($x))->format('j.m');$o=[];$b=(new DateTimeImmutable($m.'-01 00:00',new DateTimeZone('Europe/Tallinn')))->modify('+1 month');
    if(isset($f['span'])){$r=pp19320_fee_rule($f['pay']);
        $o[]='Leping kehtis '.$d($f['span'][0]).'–'.$d((new DateTimeImmutable($f['span'][1]))->modify('-1 day')->format('Y-m-d')).'.'.(isset($r['pct'])?' Käive on nende päevade kohta.':'').(isset($r['eur'])?' Kindel tasu on terve kuu eest, vajadusel paranda.':'');}
    if(function_exists('pp211900_seen')&&($s=pp211900_seen($id,$p))<$b->getTimestamp())
        $o[]=$s>0?'OS on lugenud selle pitseeria tellimusi '.(new DateTimeImmutable('@'.$s))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('j.m').' seisuga. Kuu käive võib olla suurem.':'OS ei tea, kas kuu tellimused on kõik loetud. Võrdle käivet kassaga.';
    if($f['cents']===null)$o[]='Tasu ei saa ise arvutada'.($f['pay']!==''?' („'.$f['pay'].'”)':'').'. Kirjuta summa.';
    return $o;
}
/** v21.0.52: the buyer of the last invoice, else the partner's card in Partnerid. */
function pp215200_buyer(int $id,array $B): array {
    if(!empty($B[$id]))return (array)$B[$id];
    if(function_exists('ppfk_all'))foreach(ppfk_all() as $r)if(in_array($id,$r['pids'],true)){
        foreach($r['pids'] as $p)if(!empty($B[$p]))return (array)$B[$p]; // his other pizzeria already has an invoice
        return ['name'=>$r['n'],'reg'=>$r['reg']];}
    return [];
}
/** v21.0.52: true = a number that can exist. One wrong digit in the IBAN sends the money of every invoice to nobody. */
function pp215200_iban_ok(string $i): bool {
    $i=strtoupper((string)preg_replace('/[\s\x{a0}]+/u','',$i));if(!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D',$i)||(str_starts_with($i,'EE')&&strlen($i)!==20))return false;
    $r=0;foreach(str_split(substr($i,4).substr($i,0,4)) as $c)foreach(str_split(ctype_alpha($c)?(string)(ord($c)-55):$c) as $n)$r=($r*10+(int)$n)%97;
    return $r===1;
}
function pp19965_live(array $A,int $pid,string $m): ?string {foreach($A as $n=>$r)if((int)($r['pid']??0)===$pid&&($r['m']??'')===$m&&($r['st']??'')==='ok')return (string)$n;return null;}

/** Owner's buttons, returns the query of the next page. */
function pp19965_post(array $p,array $pts,string $today): string {
    $m=(string)($p['m']??'');$back='v=arved'.(preg_match('/^\d{4}-\d{2}$/D',$m)?'&m='.$m:'');$w=(string)($p['what']??'');$D=pp19965_data();
    $take=static function(array $F,string $pre)use($p):array{$o=[];foreach($F as $k=>[,$max])$o[$k]=pp1881m_text((string)($p[$pre.$k]??''),$max);return $o;};
    if($w==='seller'){
        $s=$take(PP19965_SELL,'s_');$v=rtrim(trim(str_replace(',','.',$s['vat'])),"% \u{a0}");
        // v21.0.64: a wrong VAT, term or e-mail was quietly replaced with 24 %, 14 days or kept as typed: now the old value stays and the page says it
        if(is_numeric($v)&&$v>=0&&$v<=40)$s['vat']=(string)(float)$v;else{if($v!=='')$bad52='vat';$s['vat']=$v===''?'24':$D['s']['vat'];}
        if($s['days']==='')$s['days']='14';elseif(!ctype_digit($s['days'])||(int)$s['days']<1||(int)$s['days']>90){$bad52='days';$s['days']=$D['s']['days'];}else $s['days']=(string)(int)$s['days'];
        if($s['email']!==''&&!filter_var($s['email'],FILTER_VALIDATE_EMAIL)){$bad52='mail';$s['email']=$D['s']['email'];}
        if($s['iban']!==''){if(!pp215200_iban_ok($s['iban'])){$bad52='iban';$s['iban']=$D['s']['iban'];}else $s['iban']=trim(chunk_split(strtoupper((string)preg_replace('/[\s\x{a0}]+/u','',$s['iban'])),4,' '));}
        $s['kmkr']=strtoupper((string)preg_replace('/\s+/u','',$s['kmkr']));if(str_starts_with($s['kmkr'],'EE')||ctype_digit($s['kmkr'])){if(ctype_digit($s['kmkr']))$s['kmkr']='EE'.$s['kmkr'];if(!preg_match('/^EE\d{9}$/D',$s['kmkr'])){$bad52??='kmkr';$s['kmkr']=$D['s']['kmkr'];}}
        return $back.'&ok96='.(pp19950_update(PP19965_FILE,static function(array $j)use($s):array{$j['s']=$s;return $j;})?($bad52??'seller'):'fail');}
    if($w==='void'){
        $n=(string)($p['n']??'');if(!isset($D['a'][$n])||empty($p['sure']))return $back;
        return $back.'&ok96='.(pp19950_update(PP19965_FILE,static function(array $j)use($n):array{$j['a'][$n]['st']='void';return $j;})?'void':'fail');}
    if($w!=='make')return $back;
    if(!in_array($m,pp19965_months($today),true))return 'v=arved&ok96=month';
    $pid=(int)($p['pid']??0);$fee=pp19965_fees($m,$pts)[$pid]??null;if(!$fee)return $back;
    $b=$take(PP19965_WHO,'b_');$back.='&teha='.$pid;
    if($D['s']['name']===''||$D['s']['reg']===''||$D['s']['iban']==='')return $back.'&ok96=noseller';
    if($b['name']===''||$b['reg']==='')return $back.'&ok96=nobuyer';
    $net=pp19962_cents($p['sum']??'');if($net===null||$net<1)return $back.'&ok96=sum';
    $vat=$D['s']['kmkr']===''?0.0:(float)$D['s']['vat'];$tax=(int)round($net*$vat/100);
    $r=['pid'=>$pid,'m'=>$m,'st'=>'ok','date'=>$today,'due'=>(new DateTimeImmutable($today))->modify('+'.(int)$D['s']['days'].' days')->format('Y-m-d'),'s'=>$D['s'],'b'=>$b,
        'row'=>'Frantsiisitasu, '.pp19965_month_name($m),'sub'=>$net===$fee['cents']&&$fee['pay']!==''?$fee['pay'].(str_contains($fee['pay'],'%')?', käive '.str_replace("\u{a0}",' ',pp1861_eur($fee['m'])):''):'',
        'net'=>$net,'vat'=>$vat,'tax'=>$tax,'sum'=>$net+$tax,'at'=>time()];
    $code='fail';
    $ok=pp19950_update(PP19965_FILE,static function(array $j)use($r,$b,$pid,$m,$today,&$code):?array{
        $j['a']=(array)($j['a']??[]);if(pp19965_live($j['a'],$pid,$m)!==null){$code='dup';return null;}
        $y=substr($today,0,4);$n=0;foreach(array_keys($j['a']) as $k)if(preg_match('/^'.$y.'-(\d+)$/D',(string)$k,$x))$n=max($n,(int)$x[1]);
        $j['a'][$y.'-'.str_pad((string)($n+1),3,'0',STR_PAD_LEFT)]=$r;$j['b']=(array)($j['b']??[]);$j['b'][$pid]=$b;return $j;});
    return $ok?'v=arved&m='.$m.'&ok96=made':($code==='dup'?'v=arved&m='.$m:$back).'&ok96='.$code;
}

function pp19965_pdf(string $n,array $r,string $place): string {
    $p=new PP1996Pdf();$s=(array)$r['s'];$b=(array)$r['b'];$d=static fn(string $x):string=>(new DateTimeImmutable($x))->format('d.m.Y');$eur=static fn(int $c):string=>pp1861_eur($c);
    $p->text(50,72,'ARVE '.$n,22,true);if($r['st']==='void')$p->text(545,72,'TÜHISTATUD',16,true,true);
    $y=100;foreach([['Arve kuupäev',$d($r['date'])],['Maksetähtaeg',$d($r['due'])]] as [$l,$v]){$p->text(50,$y,$l,10,false,false,0.4);$p->text(140,$y,$v,10,true);$y+=15;}
    foreach([[50,'MÜÜJA',$s],[310,'OSTJA',$b]] as [$x,$t,$w]){$y=158;$p->text($x,$y,$t,8,true,false,0.4);$y+=17;
        foreach(PP1996Pdf::wrap((string)$w['name'],12,225) as $l){$p->text($x,$y,$l,12,true);$y+=15;}
        foreach(array_filter(['Registrikood '.$w['reg'],$w['kmkr']!==''?'KMKR '.$w['kmkr']:'',$w['addr'],$w['email']??'']) as $v)foreach(PP1996Pdf::wrap($v,10,225) as $l){$p->text($x,$y,$l);$y+=14;}
        if($t==='OSTJA'){$p->text($x,$y,'Pitseeria: '.$place);}}
    $y=290;$p->text(50,$y,'Teenus',9,true,false,0.4);$p->text(545,$y,'Summa',9,true,true,0.4);$p->line(50,$y+7,545);
    $y+=26;$p->text(50,$y,(string)$r['row'],11,true);$p->text(545,$y,$eur($r['net']),11,false,true);
    if($r['sub']!==''){$y+=15;$p->text(50,$y,(string)$r['sub'],9,false,false,0.4);}
    $y+=16;$p->line(50,$y,545);$pc=rtrim(rtrim(number_format((float)$r['vat'],1,',',''),'0'),',');
    $y+=22;$p->text(330,$y,'Summa käibemaksuta');$p->text(545,$y,$eur($r['net']),10,false,true);
    if($r['vat']>0){$y+=17;$p->text(330,$y,'Käibemaks '.$pc.'%');$p->text(545,$y,$eur($r['tax']),10,false,true);}
    $y+=10;$p->line(330,$y,545,1.4);$y+=20;$p->text(330,$y,'Tasuda',13,true);$p->text(545,$y,$eur($r['sum']),13,true,true);
    if($r['vat']<=0){$y+=24;$p->text(50,$y,'Müüja ei ole käibemaksukohustuslane.',9);}
    $y+=50;$p->text(50,$y,'Makse saaja',10,false,false,0.4);$p->text(140,$y,(string)$s['name'],10,true);$y+=16;$p->text(50,$y,'IBAN',10,false,false,0.4);$p->text(140,$y,(string)$s['iban'],10,true);
    $y+=16;$p->text(50,$y,'Selgitus',10,false,false,0.4);$p->text(140,$y,'Arve '.$n,10,true);
    return $p->out('Arve '.$n);
}
/** ?v=arved&pdf=number: the file itself. */
function pp19965_download(string $n,callable $nameOf): never {
    $r=pp19965_data()['a'][$n]??null;if(!is_array($r)){http_response_code(404);exit;}
    $f=pp19965_pdf($n,$r,$nameOf((int)$r['pid']));
    header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="arve-'.preg_replace('/[^0-9-]/','',$n).'.pdf"');header('Content-Length: '.strlen($f));echo $f;exit;
}

/** $c: pts, nameOf, brandChip, csrf, today, get */
function pp19965_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$M=pp19965_months($c['today']);$m=in_array($g['m']??'',$M,true)?(string)$g['m']:$M[0];$D=pp19965_data();$F=pp19965_fees($m,$c['pts']);
    $hid='<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="i96"><input type="hidden" name="m" value="'.$m.'">';
    $fld=static function(array $S,string $pre,array $v,array $req)use($e):string{$o='';foreach($S as $k=>[$l,$max])$o.='<label'.($k==='addr'?' class="w95"':'').'>'.$l.'<input name="'.$pre.$k.'" maxlength="'.$max.'" value="'.$e($v[$k]??'').'"'.(in_array($k,$req,true)?' required':'').'></label>';return $o;};
    $ok=(string)($g['ok96']??'');$o='<p class="st19-backlink">'.pp19980_back('?v=frantsiis','Frantsiis').'</p>';
    if(isset(PP19965_OK[$ok]))$o.='<p class="msg96'.(in_array($ok,['seller','made','void'],true)?' ok':'').'" role="status">'.$e(PP19965_OK[$ok]).'</p>';
    $i=(int)array_search($m,$M,true);
    $o.='<!--mina--><section class="panel wide k95"><header><h2>Arved: '.$e(pp19965_month_name($m)).'</h2><nav class="pk95" aria-label="Kuu">'.(isset($M[$i+1])?'<a href="?v=arved&amp;m='.$M[$i+1].'"><i class="ar52 l" aria-hidden="true"></i>'.PP19965_MON[(int)substr($M[$i+1],5,2)].'</a>':'').($i>0?'<a href="?v=arved&amp;m='.$M[$i-1].'">'.PP19965_MON[(int)substr($M[$i-1],5,2)].'<i class="ar52" aria-hidden="true"></i></a>':'').'</nav></header>';
    if(!$F)$o.='<p class="empty">Selle kuu kohta pole kehtivaid lepinguid. Tasu tuleb Frantsiis → Lepingud väljalt „Tasu”, näiteks 5% käibest.</p><div class="act95 go203"><a class="btn95 primary" href="?v=fr&amp;s=lepingud">Ava Lepingud</a></div>'.($D['a']?'':pp20600_stub('arved'));
    $full=$D['s']['name']!==''&&$D['s']['reg']!==''&&$D['s']['iban']!=='';
    uksort($F,static fn($a,$b)=>(pp19965_live($D['a'],(int)$a,$m)!==null)<=>(pp19965_live($D['a'],(int)$b,$m)!==null)); // v21.0.93: what is still to be written first
    $w100=count(array_filter(array_keys($F),static fn($x)=>pp19965_live($D['a'],(int)$x,$m)!==null));$fo100=$w100>3;$in100=false;$pa113=array_unique(array_column($F,'pay'));$pa113=count($F)>3&&count($pa113)===1&&(string)reset($pa113)!==''?(string)reset($pa113):'';if($pa113!=='')$o.='<p class="hint95">Tasu kõigil: '.$e($pa113).'.</p>'; // v21.1.0: the written ones of the month under one tap
    foreach($F as $id=>$f){$n=pp19965_live($D['a'],$id,$m);$r=$n!==null?$D['a'][$n]:null;
        if($fo100&&$r&&!$in100){$in100=true;$o.='<details class="fo78 kt100"'.(pp19965_live($D['a'],(int)($g['teha']??0),$m)!==null||$ok!==''?' open':'').'><summary>Arve koostatud <small>'.$w100.'</small></summary>';}
        $o.='<details class="iv96'.($r||$full?'':' noe87').'"'.((int)($g['teha']??0)===$id?' open':'').'><summary>'.($c['brandChip'])($id).'<span><b>'.$e(($c['nameOf'])($id)).'</b><small>'.($pa113!==''?'':$e($f['pay']!==''?$f['pay']:'tasu kirjas pole').' · ').'käive '.$e(str_replace(' ',"\u{a0}",pp1861_eur($f['m']))).'</small></span><strong>'.($r?$e(pp1861_eur($r['sum'])):($f['cents']!==null?$e(pp1861_eur($f['cents'])):'—')).'</strong>'.($r||$full?'<em class="s95'.($r?' kaib95':' te13').'">'.($r?'Arve '.$e($n):'Koosta arve').'</em>':'').'</summary>';
        if($r)$o.='<p>'.$e($r['b']['name']).', tähtaeg '.(new DateTimeImmutable($r['due']))->format('d.m.Y').'</p><div class="act95"><a class="btn95 primary" href="?v=arved&amp;pdf='.$e($n).'">Laadi PDF alla</a></div><form method="post" class="vd96">'.$hid.'<input type="hidden" name="what" value="void"><input type="hidden" name="n" value="'.$e($n).'"><label class="chk96"><input type="checkbox" name="sure" value="1" required> Arve on vale</label><button type="submit">Tühista arve</button><p class="hint95">Kui arve on juba saadetud, küsi raamatupidajalt kreeditarvet.</p></form>';
        elseif(!$full)$o.='<p class="say96">Täida enne <a href="#mina96">Minu ettevõte</a>.</p>';
        else $o.=(($w52=pp215200_check((int)$id,$f,(array)($c['pts'][$id]??[]),$m))?'<p class="say96">'.$e(implode(' ',$w52)).'</p>':'').'<form method="post" class="f95">'.$hid.'<input type="hidden" name="what" value="make"><input type="hidden" name="pid" value="'.$id.'">'.$fld(PP19965_WHO,'b_',pp215200_buyer((int)$id,$D['b']),['name','reg'])
            .'<label>Tasu ilma käibemaksuta, €<input name="sum" inputmode="decimal" required maxlength="10" value="'.pp19962_num($f['cents']).'"></label><div class="w95 act95"><button type="submit" class="primary">Koosta arve</button></div></form>';
        $o.='</details>';}
    if($in100)$o.='</details>';
    $o.='<p class="hint95">Käive on köögirakendusest, mitte kassast: võrdle enne raamatupidajaga. Arvet ise ei saadeta.</p></section>';
    $V=array_filter($D['a'],static fn($r)=>is_array($r));krsort($V);
    if($V){$o.='<section class="panel wide k95"><header><h2>Kõik arved</h2></header>';$V=array_slice($V,0,240,true);$M93=[];foreach($V as $n=>$r)$M93[(string)$r['m']][$n]=$r;krsort($M93);$i93=0; // v21.0.93: by month, the newest open
        foreach($M93 as $m93=>$L93){$s93=array_sum(array_map(static fn($r)=>$r['st']==='void'?0:(int)$r['sum'],$L93));$c93=count($L93);$o.='<details class="fo78"'.($i93++?'':' open').'><summary>'.$e(pp19965_month_name((string)$m93)).' <small>'.$c93.($c93===1?' arve':' arvet').' · '.$e(pp1861_eur($s93)).'</small></summary><ul class="ls95 al96">';
        foreach($L93 as $n=>$r)$o.='<li><a href="?v=arved&amp;pdf='.$e((string)$n).'"><span class="n95"><b>'.$e((string)$n).' · '.$e(($c['nameOf'])((int)$r['pid'])).'</b><small>'.($r['st']==='void'?'tühistatud':'tähtaeg '.(new DateTimeImmutable($r['due']))->format('d.m.Y')).'</small></span><strong>'.$e(pp1861_eur($r['sum'])).'</strong></a></li>';
        $o.='</ul></details>';}$o.='</section>';}
    $me='<section class="panel wide k95" id="mina96"><details class="me96"'.($full||!$F?'':' open').'><summary><h2>Minu ettevõte</h2><span>'.($full?$e($D['s']['name']):'täitmata').'</span></summary><form method="post" class="f95">'.$hid.'<input type="hidden" name="what" value="seller">'.$fld(PP19965_SELL,'s_',array_map(static fn($v)=>str_replace('.',',',$v)===$v||!is_numeric($v)?$v:str_replace('.',',',$v),$D['s']),['name','reg','iban'])
        .'<p class="hint95 w95">Ilma KMKR numbrita tuleb arve ilma käibemaksuta.</p><div class="w95 act95"><button type="submit" class="primary">Salvesta</button></div></form></details></section>'; // v21.0.87: no invoice without it, so until it is filled it stands first
    return str_replace('<!--mina-->',!$full&&$F?$me:'',$o).(!$full&&$F?'':$me);
}
