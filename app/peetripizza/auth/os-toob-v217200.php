<?php
declare(strict_types=1);
/* Peetri Pizza v21.0.72 — Robinsoni OS: «Kes toob» (owner 01.01.2027 «У каждой точки могут быть разные доставщики ! Где-то вообще нет доставки !»).
   Who carries the orders of each pizzeria: Wolt, Bolt, an own courier (any mix), or nobody. Only the owner marks it (?v=toob); nothing is guessed:
   a pizzeria without a mark is «märkimata» and everything about it stays as it was before.
   Next to the choice stand facts we do have: does the website take courier orders, how many came in 30 days, is the switch «Wolt kuller» on.
   File: private_data/os-toob-v217200.json {id: {w:[w|b|o|n], at}}. Nothing is sent to the website. */
const PP217200_FILE='os-toob-v217200.json';
const PP217200_W=['w'=>'Wolt','b'=>'Bolt','o'=>'Oma kuller','n'=>'Ei too'];

/** The mark of one pizzeria: list of w | b | o, ['n'] = no delivery, null = not marked. */
function pp217200_get(int $id): ?array {
    $w=array_values(array_intersect(array_keys(PP217200_W),(array)(pp1881m_read(PP217200_FILE)[(string)$id]['w']??[])));
    return $w?:null;
}
/** false only when the owner has marked the pizzeria and this one is not in it; unknown = true. */
function pp217200_may(int $id,string $k): bool {$w=pp217200_get($id);return $w===null||in_array($k,$w,true);}
/** Has the switch a meaning here? Only «Wolt kuller» can have none: Wolt does not carry here and it is off. */
function pp217300_sw(int $id,string $k,array $sw): bool {return $k!=='wolt'||!empty($sw['wolt'])||pp217200_may($id,'w');}
/** Courier orders from the website in the last 30 days. */
function pp217200_orders(int $id): int {
    $from=(new DateTimeImmutable('-30 days',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d');$n=0;
    foreach(pp1847_days($id) as $d=>$x)if((string)$d>=$from&&is_array($x))$n+=(int)($x['s']['d']??0);
    return $n;
}
/** No delivery for the texts of the kitchen and the guests: marked so, and no courier order has come all the same. */
function pp217200_none(int $id): bool {return $id>0&&pp217200_get($id)===['n']&&pp217200_orders($id)===0;}
/** Does the website take courier orders here: true | false | null (not read). From kept copies, the site is not asked. */
function pp217200_site(int $id,string $name): ?bool {
    try{
        require_once __DIR__.'/retseptid-koht-v206200.php';$m=pp206200_copy($id,$name,time(),false);
        if(!$m||time()-(int)($m['at']??0)>7*86400)return null;
        return is_bool($m['d']['del']??null)?$m['d']['del']:(!empty($m['d']['delivery'])?true:null);
    }catch(Throwable){return null;}
}
/** «Wolt, oma kuller» | «Ei too» | '' */
function pp217200_words(?array $w): string {
    $s=implode(', ',array_map(static fn($k)=>PP217200_W[$k],$w??[]));return str_replace(', Oma',', oma',$s);
}
/** One line inside the opened row of Pitseeriad. */
function pp217200_line(int $id,bool $boss): string {
    $w=pp217200_get($id);if($w===null&&!$boss)return '';
    $t=$w===null?'Märgi, kes toob':($w===['n']?'Kojuvedu ei ole':'Toob: '.pp217200_words($w));
    return '<p class="tb72">'.pp209100_ico('d').($boss?'<a href="?v=toob#t'.$id.'">'.$t.'</a>':'<span>'.$t.'</span>').'</p>';
}
/** What does not fit together, in words. */
function pp217200_odd(int $id,?array $w,?bool $site,int $n): string {
    if($w===null)return '';
    if($w===['n']&&($site===true||$n>0))return 'Kodulehel saab siit kulleriga tellida. Kontrolli märget või ütle Peetrile.';
    if(!in_array('w',$w,true)&&!empty(pp1843_switches($id)['wolt']))return 'Lüliti „Wolt kuller” on sees: köök kutsub Wolti kulleri.';
    return '';
}
/** Save: w[id][] for every shown pizzeria. Nothing ticked = not marked. «Ei too» together with a courier is refused. Returns the query to go back to. */
function pp217200_post(array $p,array $scope,int $now): string {
    $bad=[];$new=[];$in=is_array($p['w']??null)?$p['w']:[];
    foreach((array)($p['seen']??[]) as $id){$id=is_scalar($id)?(int)$id:0;if($id<1||!in_array($id,$scope,true))continue;
        $w=array_values(array_intersect(array_keys(PP217200_W),array_filter((array)($in[$id]??[]),'is_string')));
        if(in_array('n',$w,true)&&count($w)>1){$bad[]=$id;continue;}$new[$id]=$w;}
    $ok=!$new||pp19950_update(PP217200_FILE,static function(array $j)use($new,$now):array{
        foreach($new as $id=>$w){if(!$w)unset($j[(string)$id]);elseif(($j[(string)$id]['w']??null)!==$w)$j[(string)$id]=['w'=>$w,'at'=>$now];}return $j;});
    return 'v=toob&ok='.($ok&&!$bad?'1':'0').($bad?'&kaks='.$bad[0].'#t'.$bad[0]:'');
}
/** The page. $c: ids, nameOf, brandChip, csrf, get. */
function pp217200_page(array $c): string {
    $e='pp1861_e';$ids=array_map('intval',$c['ids']);$ok=$c['get']['ok']??'';$two=(int)(is_string($c['get']['kaks']??null)?$c['get']['kaks']:0);
    $N=array_fill_keys(array_keys(PP217200_W),0);$todo='';$done='';$nT=0;$nD=0;
    usort($ids,static fn($a,$b)=>strcasecmp($c['nameOf']($a),$c['nameOf']($b)));
    foreach($ids as $id){
        $w=pp217200_get($id);$name=(string)$c['nameOf']($id);$s=pp217200_site($id,$name);$n=pp217200_orders($id);
        foreach($w??[] as $k)$N[$k]++;
        $f=[];if($s!==null)$f[]=$s?'kodulehel saab kulleriga tellida':'kodulehel kullerit ei ole';if($n)$f[]='30 päevaga '.$n.($n===1?' kulleri tellimus':' kulleri tellimust');
        $odd=$two===$id?'Vali kas kuller või „Ei too”.':pp217200_odd($id,$w,$s,$n);
        $r='<li id="t'.$id.'"><div class="n72"><b>'.$c['brandChip']($id).$e($name).'</b>'.($f?'<small>'.$e(mb_strtoupper(mb_substr($t=implode(' · ',$f),0,1)).mb_substr($t,1)).'</small>':'').($odd!==''?'<small class="w72">'.$e($odd).'</small>':'').'</div>'
            .'<input type="hidden" name="seen[]" value="'.$id.'"><div class="c72" role="group" aria-label="Kes toob: '.$e($name).'">';
        foreach(PP217200_W as $k=>$t)$r.='<label class="x72'.$k.'"><input type="checkbox" name="w['.$id.'][]" value="'.$k.'"'.(in_array($k,$w??[],true)?' checked':'').'><span>'.$t.'</span></label>';
        $r.='</div></li>';
        if($w===null){$todo.=$r;$nT++;}else{$done.=$r;$nD++;}}
    $o='<p class="rc251-back">'.pp19980_back('?v=kohad','Pitseeriad').'</p><section class="panel wide tb72p"><header><h2>Kes toob</h2></header>';
    if($ok==='1')$o.='<div class="msg ok" role="status">Salvestatud.</div>';elseif($ok==='0')$o.='<div class="msg bad" role="alert">'.($two?'Ühel pitseerial on korraga kuller ja „Ei too”. Ülejäänud on salvestatud.':'Ei salvestunud. Proovi uuesti.').'</div>';
    if(!$ids)return $o.'<p class="empty">Pitseeriaid pole veel.</p></section>';
    $o.='<p class="hint30">Märgi kõik, kes viivad selle pitseeria pitsad kliendile, ka Wolti ja Bolti äpist. Kui keegi ei too, vali „Ei too”.</p>';
    if($nD){$L=[];foreach(PP217200_W as $k=>$t)if($N[$k])$L[]='<span>'.$t.' <b>'.$N[$k].'</b></span>';$o.='<p class="s72">'.implode('',$L).'</p>';}
    $o.='<form method="post"><input type="hidden" name="csrf" value="'.$e((string)$c['csrf']).'"><input type="hidden" name="action" value="toob-save">';
    if($nT>2)$o.='<div class="f76" id="koik76" role="group" aria-label="Kõigile märkimata pitseeriatele korraga" hidden><span>Kõigile '.$nT.' korraga</span><button type="button" data-f76="w" aria-pressed="false">Wolt</button><button type="button" data-f76="b" aria-pressed="false">Bolt</button><button type="button" data-f76="o" aria-pressed="false">Oma kuller</button></div>'; // v21.0.76: ticks the rows, then the exceptions by hand and «Salvesta»
    if($todo!=='')$o.=($nD?'<h3>Märkimata <small>'.$nT.'</small></h3>':'').'<ul class="l72" id="todo76">'.$todo.'</ul>';
    if($done!=='')$o.=$nT?'<details class="fo78"'.($two||$ok!==''?' open':'').'><summary>Märgitud <small>'.$nD.'</small></summary><ul class="l72">'.$done.'</ul></details>':'<ul class="l72">'.$done.'</ul>';
    return $o.'<div class="act95"><button type="submit" class="primary">Salvesta</button></div></form><p class="hint30">Kodulehel see midagi ei muuda. Kus kullerit ei ole, seal ei räägi sellest ka juhend, klientide küsimused ega Wolti ja Bolti pildid.</p></section>';
}

/* ---------- texts of the kitchen and the guests ---------- */
const PP217200_JUHEND=[
    'et'=>['Klient või kuller võtab: vajuta <b>Üle antud</b>. Kulleri tellimusel on nupp <b>Kullerile antud</b>.'=>'Klient võtab: vajuta <b>Üle antud</b>.','ootab klienti või kullerit'=>'ootab klienti','Klient tuleb ise või toob kuller. Kulleril on ka aadress.'=>'Klient tuleb ise järele.'],
    'ru'=>['Клиент или курьер забрал: нажми <b>Üle antud</b>. У заказа с курьером кнопка <b>Kullerile antud</b>.'=>'Клиент забрал: нажми <b>Üle antud</b>.','ждёт клиента или курьера'=>'ждёт клиента','Клиент заберёт сам или везёт курьер. У курьерских есть адрес.'=>'Клиент заберёт сам.'],
    'en'=>['Customer or courier takes it: tap <b>Üle antud</b>. Courier orders show <b>Kullerile antud</b>.'=>'The customer takes it: tap <b>Üle antud</b>.','waiting for the customer or courier'=>'waiting for the customer','Customer picks up, or a courier delivers. Courier orders show the address.'=>'The customer picks it up.'],
];
/** Köögi juhend of a pizzeria without delivery. */
function pp217200_juhend(array $t,string $lang,int $id): array {
    if(!pp217200_none($id))return $t;
    $sw=(PP217200_JUHEND[$lang]??[])+[' <span class="k blue">KULLERIGA</span>'=>''];
    array_walk_recursive($t,static function(&$x)use($sw){if(is_string($x))$x=strtr($x,$sw);});
    $t['special']=array_values(array_filter($t['special'],static fn($x)=>$x[0]!=='Kuller'));
    return $t;
}
/** Steps without the ones about Wolt, where Wolt does not carry. Never empties a list. */
function pp217200_steps(array $L,int $id): array {
    if($id<1||(pp217200_may($id,'w')&&!pp217200_none($id))||!empty(pp1843_switches($id)['wolt']))return $L;
    return array_values(array_filter($L,static fn($x)=>!is_string($x)||!str_contains($x,'Wolt')))?:$L;
}
/** kkk.php of one pizzeria without delivery: no courier question, and the payment answer without the courier sentence (only our own wording). */
function pp217200_kkk(array $Q,int $id): array {
    if(!pp217200_none($id))return $Q;
    unset($Q['kuller']);
    if(isset($Q['makse']))foreach([' Kulleriga tellimuse eest makstakse kodulehel ette.',' Заказ с курьером оплачивается на сайте заранее.',' An order with a courier is paid on the website in advance.'] as $s)
        foreach($Q['makse']['a'] as $l=>$a)$Q['makse']['a'][$l]=str_replace($s,'',$a);
    return $Q;
}
