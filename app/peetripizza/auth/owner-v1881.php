<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.81 — Robinsoni OS (owner 13.12 picked 3, 5, 6 of the owner pack):
 *  3) cancelled / refused orders per pizzeria and how much money that was,
 *  5) one month as an Excel file (CSV, «;» and decimal comma, as Estonian Excel opens it) for the accountant,
 *  6) how many hours a pizzeria was closed on peetripizza.ee or a product stood «otsas», and roughly what it cost.
 * Only our own private_data files. Nothing is sent to peetripizza.ee. No customer name, phone, address or email is stored.
 *
 * Files (per pizzeria):
 *  private_data/orders-v1881-<id>.json  {"o":{"live-…":{"d":"Y-m-d","at":ms,"n":"261213-4","m":cents,"pay":"card","x":1,"w":"k","r":"pitsa otsas"}}}
 *     every order LIVE has seen (70 days). x = cancelled, w = who (k = our kitchen «Keeldu», s = site / Peetri panel / customer),
 *     r = the kitchen's refusal reason (owner only, 120 chars).
 *  private_data/siteoff-v1881-<id>.json {"last":ms,"open":{"c":ms,"t12":ms,"p5":ms},"spans":[["c",fromMs,toMs],…],"names":{"t12":"Pepperoni"}}
 *     c = pizzeria «temporarily closed» on the site, tNN / pNN = topping / product marked missing. Counted only inside the
 *     site's own opening hours and only while a kitchen tablet was reading the site (gap > 10 min closes an open span).
 */

const PP1881_KEEP_DAYS=70;
const PP1881_GAP_MS=600000;

function pp1881_dir(): string {return dirname(__DIR__).'/private_data';}
function pp1881_read(string $f,int $max=4000000): array {
    if(!is_file($f)||@filesize($f)>$max)return [];
    $j=json_decode((string)@file_get_contents($f),true);
    return is_array($j)?$j:[];
}
function pp1881_write(string $f,array $data): bool {
    $dir=dirname($f);if(!is_dir($dir)&&!@mkdir($dir,0700,true))return false;
    $tmp=$f.'.'.bin2hex(random_bytes(4)).'.tmp';
    $s=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    if(!is_string($s)||@file_put_contents($tmp,$s,LOCK_EX)!==strlen($s)){@unlink($tmp);return false;}
    @chmod($tmp,0600);if(!@rename($tmp,$f)){@unlink($tmp);return false;}
    return true;
}
/** v21.0.42: one change at a time per pizzeria. The tablet, OS and «Keeldu» wrote the same file and the last one won (a reason was lost). */
function pp214200_1881(string $name,int $id,callable $fn): void {
    $d=pp1881_dir();if(!is_dir($d)&&!@mkdir($d,0700,true))return;
    $l=@fopen($d.'/'.$name.'-'.$id.'.lock','c');if(!$l||!flock($l,LOCK_EX)){if($l)fclose($l);return;}
    try{$fn();}finally{flock($l,LOCK_UN);fclose($l);}
}
function pp1881_orders_file(int $id): string {return pp1881_dir().'/orders-v1881-'.$id.'.json';}
function pp1881_orders(int $id): array {$j=pp1881_read(pp1881_orders_file($id));return is_array($j['o']??null)?$j['o']:[];}

/** Payment type from the site → short, stable key. Unknown values are kept (cleaned, max 20 chars). */
function pp1881_pay_key(string $raw): string {
    $r=strtolower(trim($raw));
    if($r===''||$r==='—')return '';
    if(preg_match('/cash|sulara|kohapeal.*sula/',$r))return 'cash';
    if(preg_match('/card|kaart|terminal|pos/',$r))return 'card';
    if(preg_match('/online|stripe|montonio|everypay|maksekesk|bank|pank|apple|google|link|paid|makstud|prepaid/',$r))return 'online';
    if(preg_match('/bonus|boonus|gift|kinke/',$r))return 'gift';
    return substr(preg_replace('/[^a-z0-9 _-]/','',$r)??'',0,20);
}
const PP1881_PAY=['online'=>'Makstud internetis','card'=>'Kaart kohapeal','cash'=>'Sularaha','gift'=>'Kinkekaart / boonus',''=>'Teadmata'];
function pp1881_pay_name(string $k): string {return PP1881_PAY[$k]??ucfirst($k);}

/**
 * Called from api/live.php with every normalized order of one LIVE read, cancelled ones included.
 * Writes only when something changed (new order, amount, payment, cancelled). Never throws to the caller.
 */
function pp1881_capture(int $id,array $orders): void {
    if($id<1||!$orders)return;
    // LIVE is read every few seconds: a tiny signature file skips the big file when nothing that we keep has changed.
    $sig=[];foreach($orders as $o)if(is_array($o))$sig[]=[(string)($o['id']??''),$o['amount']??null,(string)($o['payment']??''),($o['status']??'')==='cancelled'];
    $sig=hash('sha256',(string)json_encode($sig));$sf=pp1881_dir().'/orders-v1881-'.$id.'.sig';
    if(is_file($sf)&&@file_get_contents($sf)===$sig)return;
    $done=false;pp214200_1881('orders-v1881',$id,static function()use($id,$orders,&$done):void{
    $tz=new DateTimeZone('Europe/Tallinn');require_once __DIR__.'/hoia-v214100.php';
    $have=pp214100_json(pp1881_dir(),'orders-v1881',$id,'o');$changed=false;
    foreach($orders as $o){
        if(!is_array($o))continue;$oid=(string)($o['id']??'');
        if(!preg_match('/^live-[a-f0-9]{24}$/D',$oid))continue;
        $at=(int)($o['created']??0);if($at<=0)continue;
        $r=is_array($have[$oid]??null)?$have[$oid]:[];$before=$r;
        $r['d']=(new DateTimeImmutable('@'.intdiv($at,1000)))->setTimezone($tz)->format('Y-m-d');
        $r['at']=$at;
        $r['n']=substr((string)($o['number']??''),0,24);
        $amt=$o['amount']??null;if(is_numeric($amt)&&$amt>=0&&$amt<100000)$r['m']=(int)round((float)$amt*100);
        $pk=pp1881_pay_key((string)($o['payment']??''));if($pk!=='')$r['pay']=$pk;
        if(($o['status']??'')==='cancelled'&&empty($r['x'])){$r['x']=1;if(!isset($r['w']))$r['w']='s';}
        if($r!==$before){$have[$oid]=$r;$changed=true;}
    }
    if($changed)pp1881_save_orders($id,$have);$done=true;});
    if($done)@file_put_contents($sf,$sig,LOCK_EX);
}
function pp1881_save_orders(int $id,array $have): void {
    $cut=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->modify('-'.PP1881_KEEP_DAYS.' days')->format('Y-m-d');
    $have=array_filter($have,static fn($r)=>is_array($r)&&(string)($r['d']??'')>=$cut);
    if(count($have)>20000){uasort($have,static fn($a,$b)=>($a['at']??0)<=>($b['at']??0));$have=array_slice($have,-20000,null,true);}
    pp1881_write(pp1881_orders_file($id),['o'=>$have]);
}
/** Our kitchen refused the order («Keeldu tellimusest», v18.60) and the site confirmed it. */
function pp1881_mark_refused(int $id,string $oid,string $number,string $reason): void {
    if($id<1||!preg_match('/^live-[a-f0-9]{24}$/D',$oid))return;
    pp214200_1881('orders-v1881',$id,static function()use($id,$oid,$number,$reason):void{require_once __DIR__.'/hoia-v214100.php';
    $have=pp214100_json(pp1881_dir(),'orders-v1881',$id,'o');$r=is_array($have[$oid]??null)?$have[$oid]:[];
    if(!isset($r['d'])){$r['d']=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');$r['at']=time()*1000;}
    if($number!=='')$r['n']=substr($number,0,24);
    $r['x']=1;$r['w']='k';
    $reason=trim(preg_replace('/[\x00-\x1F\x7F]+/u',' ',$reason)??'');
    if($reason!=='')$r['r']=mb_substr($reason,0,120,'UTF-8');
    $have[$oid]=$r;pp1881_save_orders($id,$have);});
}
/** Order ids that were cancelled (for kitchen-analytics, so they are not counted as sales). */
function pp1881_cancelled_ids(int $id): array {
    $out=[];foreach(pp1881_orders($id) as $oid=>$r)if(is_array($r)&&!empty($r['x']))$out[$oid]=true;return $out;
}

/** Cancelled orders in [from,to): totals + list. Amount falls back to the kitchen's own analytics file. */
function pp1881_cancels(int $id,string $from,string $to): array {
    $T=['n'=>0,'m'=>0,'k'=>0,'s'=>0,'list'=>[]];
    $an=null;
    foreach(pp1881_orders($id) as $oid=>$r){
        if(!is_array($r)||empty($r['x']))continue;$d=(string)($r['d']??'');if($d<$from||$d>=$to)continue;
        $m=$r['m']??null;
        if($m===null){if($an===null){$j=pp1881_read(pp1881_dir().'/analytics-'.$id.'.json',8000000);$an=is_array($j['orders']??null)?$j['orders']:[];}$m=isset($an[$oid]['m'])?(int)$an[$oid]['m']:null;}
        $T['n']++;$T['m']+=(int)($m??0);$T[($r['w']??'s')==='k'?'k':'s']++;
        $T['list'][]=['id'=>$id,'d'=>$d,'at'=>(int)($r['at']??0),'n'=>(string)($r['n']??''),'m'=>$m,'w'=>(string)($r['w']??'s'),'r'=>(string)($r['r']??'')];
    }
    return $T;
}
/** Payment split per day for [from,to), not cancelled: d => key => [count, cents]. */
function pp1881_pay_days(int $id,string $from,string $to): array {
    $out=[];
    foreach(pp1881_orders($id) as $r){
        if(!is_array($r)||!empty($r['x']))continue;$d=(string)($r['d']??'');if($d<$from||$d>=$to)continue;
        $k=(string)($r['pay']??'');$out[$d][$k][0]=($out[$d][$k][0]??0)+1;$out[$d][$k][1]=($out[$d][$k][1]??0)+(int)($r['m']??0);
    }
    return $out;
}

/* ---------- 6) switched off on peetripizza.ee ---------- */
function pp1881_siteoff_file(int $id): string {return pp1881_dir().'/siteoff-v1881-'.$id.'.json';}

/** Is the pizzeria open now by the site's own opening hours ([{days:[1..7],mode:'range',fromHour,toHour}])? null = hours unknown. */
function pp1881_open_now(array $hours,DateTimeImmutable $t): ?bool {
    if(!$hours)return null;
    $dow=(int)$t->format('N');$h=(int)$t->format('G')+((int)$t->format('i'))/60;
    foreach($hours as $row){
        if(!is_array($row)||!in_array($dow,array_map('intval',(array)($row['days']??[])),true))continue;
        if(($row['mode']??'')!=='range')return false;
        $f=(int)($row['fromHour']??0);$to=(int)($row['toHour']??0);if($to<=$f)$to+=24;
        return $h>=$f&&$h<$to;
    }
    return false;
}

/**
 * One fresh read of the site for this pizzeria (from api/site-status.php, about once a minute while a tablet is open).
 * $closed = is_temporarily_closed, $tops / $prods = missing ids, $hours = opening hours from the same answer.
 */
function pp1881_siteoff_sample(int $id,bool $closed,array $tops,array $prods,array $hours): void {pp214200_1881('siteoff-v1881',$id,static fn()=>pp1881_siteoff_sample0($id,$closed,$tops,$prods,$hours));}
function pp1881_siteoff_sample0(int $id,bool $closed,array $tops,array $prods,array $hours): void {
    if($id<1)return;
    $tz=new DateTimeZone('Europe/Tallinn');$nowT=new DateTimeImmutable('now',$tz);$now=$nowT->getTimestamp()*1000;
    $f=pp1881_siteoff_file($id);$j=pp1881_read($f,3000000);
    $last=(int)($j['last']??0);$open=is_array($j['open']??null)?$j['open']:[];$spans=is_array($j['spans']??null)?$j['spans']:[];
    $before=[$open,$spans];
    // A gap (no tablet reading the site) closes everything at the last time we saw it.
    if($last>0&&$now-$last>PP1881_GAP_MS){foreach($open as $k=>$a)if($last>$a)$spans[]=[(string)$k,(int)$a,$last];$open=[];}
    $isOpen=pp1881_open_now($hours,$nowT);
    $want=[];
    if($isOpen!==false){ // unknown hours → count (better than nothing); closed by hours → nothing is «off»
        if($closed)$want['c']=true;
        foreach(array_slice($tops,0,200) as $t)if((int)$t>0)$want['t'.(int)$t]=true;
        foreach(array_slice($prods,0,200) as $p)if((int)$p>0)$want['p'.(int)$p]=true;
    }
    // v19.24: journal of closings with WHO closed (auth/os-tohusus-v19240.php). Never breaks this.
    try { require_once __DIR__.'/os-tohusus-v19240.php'; pp19240_sample($id,isset($want['c']),$now); } catch (Throwable) {}
    foreach($open as $k=>$a)if(!isset($want[$k])){if($now>$a)$spans[]=[(string)$k,(int)$a,$now];unset($open[$k]);}
    foreach($want as $k=>$_)if(!isset($open[$k]))$open[$k]=$now;
    $cut=$now-PP1881_KEEP_DAYS*86400000;
    $spans=array_values(array_filter($spans,static fn($s)=>is_array($s)&&(int)($s[2]??0)>=$cut));
    if(count($spans)>30000)$spans=array_slice($spans,-30000);
    // write at most every 5 min when nothing changed (keeps «last» fresh for the gap rule, without a write per minute)
    if([$open,$spans]===$before&&$now-$last<300000)return;
    pp1881_write($f,['last'=>$now,'open'=>(object)$open,'spans'=>$spans,'names'=>(object)(is_array($j['names']??null)?$j['names']:[])]);
}
/** Remember names of missing items (from the catalog the kitchen already loads), so the owner sees «Pepperoni», not «t12». */
function pp1881_siteoff_names(int $id,array $tops,array $prods): void {pp214200_1881('siteoff-v1881',$id,static fn()=>pp1881_siteoff_names0($id,$tops,$prods));}
function pp1881_siteoff_names0(int $id,array $tops,array $prods): void {
    if($id<1||(!$tops&&!$prods))return;
    $f=pp1881_siteoff_file($id);$j=pp1881_read($f,3000000);if(!$j)return;
    $names=is_array($j['names']??null)?$j['names']:[];$ch=false;
    foreach([['t',$tops],['p',$prods]] as [$pre,$list])foreach($list as $row){
        if(!is_array($row))continue;$k=$pre.(int)($row['id']??0);$n=mb_substr(trim((string)($row['name']??'')),0,60,'UTF-8');
        if($n!==''&&($names[$k]??null)!==$n){$names[$k]=$n;$ch=true;}
    }
    if(!$ch)return;
    if(count($names)>800)$names=array_slice($names,-800,null,true);
    $j['names']=(object)$names;$j['open']=(object)($j['open']??[]);
    pp1881_write($f,$j);
}

/**
 * Off-time in [fromMs,toMs): ['c'=>closed minutes, 'items'=>[key=>[name,minutes]], 'seen'=>bool, 'chunks'=>[[weekday,hour,minutes]] for closed].
 */
function pp1881_siteoff(int $id,int $fromMs,int $toMs,?int $nowMs=null): array {
    $j=pp1881_read(pp1881_siteoff_file($id),3000000);$nowMs=$nowMs??time()*1000;
    $out=['c'=>0.0,'items'=>[],'seen'=>(int)($j['last']??0)>=$fromMs,'chunks'=>[]];
    if(!$j)return $out;
    $spans=is_array($j['spans']??null)?$j['spans']:[];
    $last=(int)($j['last']??0);
    if($nowMs-$last<=PP1881_GAP_MS)foreach((array)($j['open']??[]) as $k=>$a)$spans[]=[(string)$k,(int)$a,$nowMs];
    elseif($last>0)foreach((array)($j['open']??[]) as $k=>$a)if($last>(int)$a)$spans[]=[(string)$k,(int)$a,$last];
    if($spans)$out['seen']=true;
    $names=is_array($j['names']??null)?$j['names']:[];$tz=new DateTimeZone('Europe/Tallinn');
    foreach($spans as $s){
        if(!is_array($s)||count($s)<3)continue;$k=(string)$s[0];$a=max((int)$s[1],$fromMs);$b=min((int)$s[2],$toMs);if($b<=$a)continue;
        $min=($b-$a)/60000;
        if($k==='c'){
            $out['c']+=$min;
            // split by hour for the estimate
            for($t=$a;$t<$b;){$T=(new DateTimeImmutable('@'.intdiv($t,1000)))->setTimezone($tz);
                $next=$T->setTime((int)$T->format('G'),0)->modify('+1 hour')->getTimestamp()*1000;$e=min($b,$next);
                $out['chunks'][]=[(int)$T->format('N'),(int)$T->format('G'),($e-$t)/60000];$t=$e;}
        }else{
            $nm=(string)($names[$k]??'');if($nm==='')continue; // like the kitchen (v18.42): no name → not shown
            $out['items'][$k]=[$nm,($out['items'][$k][1]??0)+$min];
        }
    }
    uasort($out['items'],static fn($x,$y)=>$y[1]<=>$x[1]);
    return $out;
}
/**
 * Rough money lost while the pizzeria was closed on the site: for every closed hour, the average number of orders this
 * pizzeria gets in that weekday+hour (last 28 days before $from, from analytics-days) × its average check.
 * Returns cents or null when there is no history to compare with.
 */
function pp1881_lost_cents(array $days,array $chunks,string $from): ?int {
    if(!$chunks)return 0;
    $tz=new DateTimeZone('Europe/Tallinn');$a=(new DateTimeImmutable($from.' 00:00',$tz))->modify('-28 days')->format('Y-m-d');
    $wh=[];$wdN=[];$m=0;$mn=0;
    foreach($days as $d=>$x){if(!is_array($x)||!is_string($d)||$d<$a||$d>=$from)continue;
        $wd=(int)(new DateTimeImmutable($d.' 12:00',$tz))->format('N');$wdN[$wd]=($wdN[$wd]??0)+1;
        foreach((array)($x['h']??[]) as $h=>$c)$wh[$wd][(int)$h]=($wh[$wd][(int)$h]??0)+(int)$c;
        $m+=(int)($x['m']??0);$mn+=(int)($x['mn']??0);}
    if(!$mn||!$wdN)return null;
    $check=$m/$mn;$lost=0.0;
    foreach($chunks as [$wd,$h,$min]){$n=$wdN[$wd]??0;if(!$n)continue;$lost+=(($wh[$wd][$h]??0)/$n)*($min/60)*$check;}
    return (int)round($lost);
}
function pp1881_hm(float $min): string {
    $m=(int)round($min);if($m<1)return '0 min';if($m<60)return $m.' min';
    return intdiv($m,60).' h'.($m%60?' '.($m%60).' min':'');
}

/* ---------- 5) month for the accountant (CSV for Excel) ---------- */
/** Rows for one month: one row per day per pizzeria with orders, then totals per pizzeria. */
function pp1881_csv(array $pts,callable $nameOf,string $mFrom,string $mTo): string {
    $num=static fn(int|float $c):string=>number_format($c/100,2,',','');
    $pays=[];$pd=[];$cx=[];
    foreach($pts as $id=>$p){$pd[$id]=pp1881_pay_days($id,$mFrom,$mTo);foreach($pd[$id] as $d=>$ks)foreach($ks as $k=>$_)$pays[$k]=true;
        $c=pp1881_cancels($id,$mFrom,$mTo);foreach($c['list'] as $r){$cx[$id][$r['d']][0]=($cx[$id][$r['d']][0]??0)+1;$cx[$id][$r['d']][1]=($cx[$id][$r['d']][1]??0)+(int)($r['m']??0);}}
    $payKeys=array_values(array_filter(array_keys(PP1881_PAY),static fn($k)=>isset($pays[$k])));
    foreach(array_keys($pays) as $k)if(!in_array($k,$payKeys,true))$payKeys[]=$k;
    $head=['Kuupäev','Pitseeria','Bränd','Tellimusi','Käive €','Keskmine tšekk €','Pitsasid','Kaasa','Kuller','Kohapeal'];
    foreach($payKeys as $k)$head[]=pp1881_pay_name((string)$k).' €';
    $head[]='Tagasilükatud tk';$head[]='Tagasilükatud €';
    $rows=[$head];$tot=[];
    $tz=new DateTimeZone('Europe/Tallinn');
    foreach($pts as $id=>$p){
        $brand=function_exists('pp1848_brand')&&pp1848_brand($id)==='pappa'?'Pappa Pizza':'Peetri Pizza';
        $T=['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'k'=>0,'dd'=>0,'h'=>0,'pay'=>[],'xn'=>0,'xm'=>0];
        for($d=new DateTimeImmutable($mFrom.' 12:00',$tz);$d->format('Y-m-d')<$mTo;$d=$d->modify('+1 day')){
            $k=$d->format('Y-m-d');$x=is_array($p['days'][$k]??null)?$p['days'][$k]:[];
            $n=(int)($x['n']??0);$xc=$cx[$id][$k]??[0,0];if(!$n&&!$xc[0])continue;
            $m=(int)($x['m']??0);$mn=(int)($x['mn']??0);
            $row=[$d->format('d.m.Y'),$nameOf($id),$brand,$n,$num($m),$mn?$num($m/$mn):'',(int)($x['p']??0),(int)($x['s']['k']??0),(int)($x['s']['d']??0),(int)($x['s']['h']??0)];
            foreach($payKeys as $pk){$v=$pd[$id][$k][$pk][1]??0;$row[]=$v?$num($v):'';$T['pay'][$pk]=($T['pay'][$pk]??0)+$v;}
            $row[]=$xc[0]?:'';$row[]=$xc[1]?$num($xc[1]):'';
            $rows[]=$row;
            $T['n']+=$n;$T['m']+=$m;$T['mn']+=$mn;$T['p']+=(int)($x['p']??0);$T['k']+=(int)($x['s']['k']??0);$T['dd']+=(int)($x['s']['d']??0);$T['h']+=(int)($x['s']['h']??0);$T['xn']+=$xc[0];$T['xm']+=$xc[1];
        }
        $tot[$id]=$T;
    }
    $rows[]=[];
    $rows[]=['KOKKU'];
    $G=['n'=>0,'m'=>0,'mn'=>0,'p'=>0,'k'=>0,'dd'=>0,'h'=>0,'pay'=>[],'xn'=>0,'xm'=>0];
    foreach($tot as $id=>$T){if(!$T['n']&&!$T['xn'])continue;
        $row=['',$nameOf($id),function_exists('pp1848_brand')&&pp1848_brand($id)==='pappa'?'Pappa Pizza':'Peetri Pizza',$T['n'],$num($T['m']),$T['mn']?$num($T['m']/$T['mn']):'',$T['p'],$T['k'],$T['dd'],$T['h']];
        foreach($payKeys as $pk){$v=$T['pay'][$pk]??0;$row[]=$v?$num($v):'';$G['pay'][$pk]=($G['pay'][$pk]??0)+$v;}
        $row[]=$T['xn']?:'';$row[]=$T['xm']?$num($T['xm']):'';$rows[]=$row;
        foreach(['n','m','mn','p','k','dd','h','xn','xm'] as $q)$G[$q]+=$T[$q];}
    $row=['','Kõik pitseeriad','',$G['n'],$num($G['m']),$G['mn']?$num($G['m']/$G['mn']):'',$G['p'],$G['k'],$G['dd'],$G['h']];
    foreach($payKeys as $pk){$v=$G['pay'][$pk]??0;$row[]=$v?$num($v):'';}
    $row[]=$G['xn']?:'';$row[]=$G['xm']?$num($G['xm']):'';$rows[]=$row;
    $rows[]=[];
    $rows[]=['Allikas: Robinsoni Restoranid OS (köögi tahvli LIVE andmed '.(function_exists('pp211700_site')?pp211700_site(array_keys($tot)):'peetripizza.ee').' lehelt), mitte kassa. Tagasilükatud tellimused ei ole käibes. Makseviis loetakse alates versioonist 18.81.'];
    $out="\xEF\xBB\xBF"; // UTF-8 BOM so Excel shows õ ä ö ü
    foreach($rows as $r){
        $out.=implode(';',array_map(static function($v):string{$v=(string)$v;
            if($v!==''&&strpbrk($v[0],'=+-@')!==false&&!preg_match('/^-?\d+(,\d+)?$/',$v))$v="'".$v; // no formulas from names
            return preg_match('/[;"\r\n]/',$v)?'"'.str_replace('"','""',$v).'"':$v;},$r))."\r\n";
    }
    return $out;
}

/* ---------- v18.81 design ---------- */
/** Whole euros for overviews: 38 329 € (cents stay in tables, A4 month and Excel). */
function pp1881_eur0(int|float $cents): string {return number_format(round($cents/100),0,',',' ').' €';}
/** Line icons for the three tabs (bottom bar on a phone). Plain SVG, no inline style (page CSP). */
const PP1881_TAB_ICONS=[
 'punktid'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11l8-7 8 7"/><path d="M6 10v10h12V10"/></svg>',
 'aruanne'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 20V11M12 20V5M19 20v-6"/></svg>',
 'pitseeriad'=>'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>',
];
