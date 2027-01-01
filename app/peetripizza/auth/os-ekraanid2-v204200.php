<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.44 (115, 116, 117, 119) — more for the screens of the pizzerias (auth/os-ekraanid-v203800.php, tv.php).
 *  115 Valmis kavad: morning, lunch, evening, holiday. A part with hours is shown only then, the menu fills the rest of the day.
 *  116 A running campaign comes to the screens of its pizzerias by itself, on its days and hours, and goes away by itself (kava 'ak' = 0: off).
 *  117 Kõrvuti: 2 or 3 screens as one menu. Every programme with 'y' changes its picture on the same second, by our clock.
 *  119 A screen that is silent while its pizzeria is open is written in the bell.
 * Prices and offers come from the menu of the pizzeria and from Kampaaniad, nothing is made up. No customer data.
 */
const PP204200_MALL=['hommik'=>['Hommik','Tervitus kuni kella 11'],'louna'=>['Lõuna','E–R 11–14 lõunatekst ja kombod tihedamini'],'ohtu'=>['Õhtu','Alates 16 õhtutekst ja kombod tihedamini'],'puha'=>['Püha','Järgmise püha reklaam, tuleb 7 päeva varem ise']];
const PP204200_SAMM=12; // seconds of one picture on screens side by side

/** (115) Parts of a ready programme; $full = with the menu around them (a new programme). */
function pp204200_parts(string $k,bool $full): array {
    $t=static fn(string $x,string $a,string $b,string $d='all'):array=>['a'=>$a,'b'=>$b,'d'=>$d]+pp203800_item('tekst',$x);
    $q=static fn(string $a,string $b,string $d='all'):array=>['a'=>$a,'b'=>$b,'d'=>$d]+pp203800_item('kombod');
    $o=match($k){
        'hommik'=>[$t("Tere hommikust!\nPitsa valmib kohe, kui tellid\n",'','11:00')],
        'louna'=>[$t("Lõuna aeg!\nVali kombo või oma lemmikpitsa\n",'11:00','14:00','er'),$q('11:00','14:00','er')],
        'ohtu'=>[$t("Õhtuks pitsa!\nVõta soe pitsa koju kaasa\n",'16:00',''),$q('16:00','')],
        'puha'=>[pp203800_item('puha')],default=>[]};
    return $full&&$o?[$o[0],pp203800_item('hitid'),...array_slice($o,1),pp203800_item('pitsad'),pp203800_item('kombod'),pp203800_item('lisad')]:$o;
}
/** (117) Programmes of 2 or 3 screens that stand side by side: [name, parts, campaigns 0|1]. */
function pp204200_row(int $n): array {
    $half=static fn(string $x):array=>pp203800_item('pitsad',$x);$end=[pp203800_item('kombod'),pp203800_item('lisad')];
    return $n===3?[['Kõrvuti: vasak',[$half('1/2')],0],['Kõrvuti: keskmine',[$half('2/2')],0],['Kõrvuti: parem',$end,1]]:[['Kõrvuti: vasak',[pp203800_item('pitsad')],0],['Kõrvuti: parem',$end,1]];
}
/** Changes of the page: mall | rida | seade. Works on the stored file, null = nothing changed. */
function pp204200_change(string $w,array $p,array $j,string &$k,string &$err): ?array {
    if($w==='mall'){$m=is_string($p['mall']??null)?$p['mall']:'';if(!isset(PP204200_MALL[$m])){$err='fail';return null;}
        if(!empty($p['siia'])){$add=pp204200_parts($m,false);if(!isset($j['k'][$k])||count($j['k'][$k]['l'])+count($add)>40){$err='fail';return null;}$j['k'][$k]['l']=[...$j['k'][$k]['l'],...$add];return $j;}
        if(count($j['k'])>=30){$err='fail';return null;}$k=pp203800_new(4);$j['k'][$k]=['n'=>PP204200_MALL[$m][0],'c'=>'v'.pp203800_new(8),'l'=>pp204200_parts($m,true)];return $j;}
    if($w==='rida'){$n=(int)($p['n3']??0)===3?3:2;if(count($j['k'])+$n>30){$err='fail';return null;}$g=pp203800_new(3);$first='';
        foreach(pp204200_row($n) as $i=>[$name,$l,$ak]){$x=pp203800_new(4);$first=$first?:$x;$j['k'][$x]=['n'=>$name,'c'=>'v'.pp203800_new(8),'l'=>$l,'ak'=>$ak,'y'=>PP204200_SAMM,'g'=>$g];}
        $k=$first;return $j;}
    if($w==='seade'){if(!isset($j['k'][$k])){$err='fail';return null;}$j['k'][$k]['ak']=empty($p['ak'])?0:1;$y=(int)($p['y']??0);$j['k'][$k]['y']=in_array($y,PP203800_SEC,true)?$y:0;
        $g=(string)($j['k'][$k]['g']??'');if($g!=='')foreach($j['k'] as $x=>$v)if(($v['g']??'')===$g)$j['k'][$x]['y']=$j['k'][$k]['y'];return $j;} // a row keeps one step
    return null;
}
/** (115) The advertising of the next holiday from 7 days before it until its last day; $all = the preview shows it always. */
function pp204200_puha(int $id,string $brand,array $menu,DateTimeImmutable $now,bool $all): ?array {
    if(!function_exists('pp203700_puha_days'))return null;if(!function_exists('pp19530_easter'))require_once __DIR__.'/os-kaebused-v19530.php';
    $D=pp203700_puha_days($now->format('Y-m-d'));$k=(string)array_key_first($D);if($k===''||(!$all&&$D[$k]>$now->modify('+7 days')->format('Y-m-d')))return null;
    $P=pp203700_pizzas($brand);$z='';foreach(pp203800_hits($id,$menu,$brand,$now) as $p)foreach(array_keys($P) as $n)if($z===''&&pp203000_key((string)$n)===pp203000_key((string)$p['n']))$z=(string)$n;
    return pp203700_kit($k,$brand,$z!==''?$z:(string)array_key_first($P));
}
/** (116) Campaigns this pizzeria runs today: [title, 'r'=>ad]|[title, 'x'=>text], hours, last day. */
function pp204200_campaigns(int $id,DateTimeImmutable $now): array {
    $o=[];$br=pp1848_brand($id);$today=$now->format('Y-m-d');
    foreach(pp19950_all() as $k=>$r){
        if(pp19950_state($r,$today)!=='kaib'||!in_array($id,$r['ids'],true)||!pp203000_day_ok($r,$now)||pp203400_alcohol($r['t'].' '.$r['d'].' '.($r['tn']??'')))continue;
        $x=['k'=>(string)$k,'t'=>$r['t'],'a'=>(string)($r['h1']??''),'b'=>(string)($r['h2']??''),'to'=>$r['to']];
        // the picture only when the campaign names its pizza; otherwise the words, not a photo of some other pizza
        $P=function_exists('pp203700_pizzas')?pp203700_pizzas($br):[];
        if(isset($P[$r['tn']??''])||isset($P[PP1883_PIZZAS[$r['pic']]??'']))$x['r']=pp203700_from_campaign($r,$br,[$id]);
        else $x['x']=implode("\n",[mb_substr($r['t'],0,60),mb_substr(trim(str_replace("\n",' ',$r['d']).(pp203000_when($r)!==''?' · '.pp203000_when($r):''),' ·'),0,140),$r['p']]);
        $o[]=$x;if(count($o)>=4)break;}
    return $o;
}
/** (119) Screens that worked before and are silent now, while their pizzeria has been open for 20 minutes: [[pizzeria, name, since]…]. */
function pp204200_silent(array $ids,DateTimeImmutable $now): array {
    $S=array_filter(pp203800_read()['s'],static fn($s)=>in_array((int)$s['id'],$ids,true));if(!$S)return [];
    $seen=pp1881m_read(PP203800_SEEN);$rows=(array)(pp1847_site_rows()['rows']??[]);$o=[];
    $open=static function(int $id,DateTimeImmutable $t)use($rows):bool{$h=(array)($rows[(string)$id]['hours']??[]);if(!$h)$h=pp19320_hours($id);
        $c=pp19390_now($h,pp1898_point($id),!empty(pp1843_switches($id)['pause']),pp19320_stop($id),$t);return $c!==null&&$c['open'];};
    foreach($S as $sid=>$s){$at=(int)($seen[$sid][0]??0);if(!$at||$now->getTimestamp()-$at<PP203800_LIVE)continue;$id=(int)$s['id'];
        if(!empty($rows[(string)$id]['closed'])||!$open($id,$now)||!$open($id,$now->modify('-20 minutes')))continue;$o[]=[$id,(string)$s['n'],$at,(string)$sid];}
    return $o;
}
/** Row of the bell. */
function pp204200_bell(array $ids,DateTimeImmutable $now): array {
    try{$L=pp204200_silent($ids,$now);}catch(Throwable $x){return [];}
    if(!$L)return [];$names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];foreach(pp_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];foreach(pp1847_overrides()['names'] as $i=>$n)$names[(int)$i]=(string)$n;
    return array_map(static fn($x)=>($names[$x[0]]??('Pitseeria '.$x[0])).', '.$x[1],$L);
}

/** The ready programmes and «side by side» on the page. */
function pp204200_box(string $k,array $kv,string $hid,array $camp): string {
    $e='pp203800_e';$o='<details class="fo78"><summary><span>Valmis kavad <small>hommik, lõuna, õhtu, püha</small></span></summary><p class="hint30">„Uus kava” lisab ka menüü. „Lisa siia” paneb ainult selle osa praegusesse kavva.</p><ul class="ml42">';
    foreach(PP204200_MALL as $m=>[$n,$sub])$o.='<li><div><b>'.$n.'</b><small>'.$sub.'</small></div><form method="post">'.$hid.'<input type="hidden" name="what" value="mall"><input type="hidden" name="mall" value="'.$m.'"><input type="hidden" name="k" value="'.$k.'"><button type="submit">Uus kava</button><button type="submit" name="siia" value="1">Lisa siia</button></form></li>';
    $o.='<li><div><b>Ekraanid kõrvuti</b><small>Üks menüü mitmel ekraanil, pilt vahetub korraga</small></div><form method="post">'.$hid.'<input type="hidden" name="what" value="rida"><button type="submit" name="n3" value="2">2 ekraani</button><button type="submit" name="n3" value="3">3 ekraani</button></form></li></ul></details>';
    $ak=($kv['ak']??1)?1:0;$y=(int)($kv['y']??0);
    $o.='<details class="fo78"><summary><span>Kava seaded <small>kampaaniad '.($ak?'sees':'väljas').($y?', pildivahetus '.$y.' s':'').'</small></span></summary><form method="post">'.$hid.'<input type="hidden" name="what" value="seade"><input type="hidden" name="k" value="'.$k.'"><label class="ck38 w38"><input type="checkbox" name="ak" value="1"'.($ak?' checked':'').'>Näita käivaid kampaaniaid ise</label><label>Pildivahetus<select name="y"><option value="0">Iga osa oma ajaga</option>';
    foreach(PP203800_SEC as $s)$o.='<option value="'.$s.'"'.($s===$y?' selected':'').'>Kõrvuti ekraanidel korraga, '.$s.' s</option>';
    return $o.'</select></label><button type="submit" class="btn30">Salvesta</button></form><p class="hint30">'.($ak?($camp?'Praegu tulevad ise: '.$e(implode(', ',array_column($camp,'t'))).'.':'Praegu selles pitseerias kampaaniat ei käi. Kui algab, tuleb see ekraanile ise.'):'Kampaaniaid see kava ei näita.').'</p></details>';
}
