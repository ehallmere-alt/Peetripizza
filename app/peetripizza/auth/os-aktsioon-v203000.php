<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.30 — Kampaaniad (owner 25.12 picked 8, 10, 11, 12 of the six packs; the page itself is auth/os-kampaania-v19950.php).
 *  8 The form in four steps (what, price, when, where), weekdays and hours, a draft only the owner sees.
 * 10 The poster also as A3 and a picture for Facebook / Instagram (drawn in the browser, nothing is posted).
 * 11 How many pieces of the product were sold before and during the campaign, pizzeria by pizzeria.
 * 12 Templates: only the price and the dates are left to fill in.
 * New fields of a campaign, written only when used: wd [1..7], h1/h2 «11:00», dr 1 = draft, tn = product.
 */
/** key => [button, name, offer, weekdays, from, to, days long] */
const PP203000_MALL=[
 'louna'=>['Lõuna','Lõunapakkumine','Kõik väikesed õhukesed pitsad',[1,2,3,4,5],'11:00','15:00',28],
 'kaks'=>['Kaks pitsat','Kaks pitsat ühe hinnaga','Vali kaks suurt õhukest pitsat',[],'','',14],
 'kombo'=>['Kombo','Pitsa ja jook','Suur õhuke pitsa ja jook omal valikul',[],'','',14],
 'pere'=>['Pereõhtu','Pereõhtu','Perepitsa ja jook kogu perele',[5,6,7],'16:00','21:00',28],
 'puha'=>['Püha','Pühade pakkumine','Kaks suurt pitsat ja jook',[],'','',0],
];

/** A product name from a form, a file or the address: one line, the same spelling as in the reports. */
function pp203000_clean(mixed $s): string {
    $s=is_string($s)?mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u',' ',$s)),0,60,'UTF-8'):'';
    return function_exists('pp201000_name')?pp201000_name($s):$s; // the Monday letter runs without the pages
}
/** Fields of the form or of the file, cleaned; only the ones in use. */
function pp203000_k_fields(array $p): array {
    $o=[];$wd=[];foreach((array)($p['wd']??[]) as $d)if(is_scalar($d)&&(int)$d>=1&&(int)$d<=7)$wd[(int)$d]=true;ksort($wd);
    if($wd&&count($wd)<7)$o['wd']=array_keys($wd);
    $t=static fn(mixed $v):string=>is_string($v)&&preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$v)?$v:'';
    $a=$t($p['h1']??'');$b=$t($p['h2']??'');if($a!==''&&$b!==''&&$a<$b){$o['h1']=$a;$o['h2']=$b;}
    if(!empty($p['dr']))$o['dr']=1;
    $tn=pp203000_clean($p['tn']??'');if($tn!=='')$o['tn']=$tn;
    return $o;
}
/** «E–R 11–15», «R, L ja P» … '' = every day, all day. */
function pp203000_when(array $r): string {
    $o=[];$d=$r['wd']??[];
    if($d){$run=count($d)>2&&end($d)-reset($d)===count($d)-1;$o[]=$run?PP1861_WD[reset($d)].'–'.PP1861_WD[end($d)]:implode(', ',array_map(static fn($x)=>PP1861_WD[$x],$d));}
    if(!empty($r['h1'])){$h=static fn(string $x):string=>str_ends_with($x,':00')?(string)(int)$x:(string)(int)$x.substr($x,2);$o[]=$h($r['h1']).'–'.$h($r['h2']);}
    return implode(' ',$o);
}
/** Dates and, when there are any, days and hours. */
function pp203000_range(array $r): string {$w=pp203000_when($r);return pp19950_range($r['from'],$r['to']).($w!==''?' · '.$w:'');}
function pp203000_day_ok(array $r,DateTimeImmutable $d): bool {return empty($r['wd'])||in_array((int)$d->format('N'),$r['wd'],true);}

/** (12) A new campaign from a template, or null. $h = the next holiday [DateTimeImmutable, name]. */
function pp203000_mall(string $k,string $today): ?array {
    $m=PP203000_MALL[$k]??null;if(!$m)return null;
    $a=new DateTimeImmutable($today.' 12:00');$b=$a->modify('+'.max(0,$m[6]-1).' days');$t=$m[1];
    if($k==='puha'){$y=(int)$a->format('Y');
        foreach(pp201000_holidays($y)+pp201000_holidays($y+1) as $d=>[$n])if($d>$today){$b=new DateTimeImmutable($d.' 12:00');$t=mb_strtoupper(mb_substr($n,0,1,'UTF-8'),'UTF-8').mb_substr($n,1,null,'UTF-8');$a=max($a,$b->modify('-3 days'));break;}}
    return ['t'=>$t,'d'=>$m[2],'p'=>'','was'=>'','from'=>$a->format('Y-m-d'),'to'=>$b->format('Y-m-d'),'ids'=>[],'pic'=>'pepperoni','cost'=>0,'task'=>'','rc'=>'']
        +($m[3]?['wd'=>$m[3]]:[])+($m[4]!==''?['h1'=>$m[4],'h2'=>$m[5]]:[]);
}
function pp203000_mall_nav(string $on): string {
    $o='<nav class="ml30" aria-label="Valmis mallid"><span>Valmis mall:</span>';
    foreach(PP203000_MALL as $k=>$m)$o.='<a href="?v=kampaaniad&amp;uus=1&amp;mall='.$k.'"'.($k===$on?' aria-current="true"':'').'>'.pp19950_e($m[0]).'</a>';
    return $o.'</nav>';
}
/** (8) Number and name of a step. */
function pp203000_step(int $n,string $t): string {return '<h3 class="w95 st30"><b>'.$n.'</b>'.$t.'</h3>';}
/** (8) Weekdays and hours. */
function pp203000_when_form(array $v): string {
    $o='<fieldset class="w95 wd30"><legend>Päevad <small>tühi = iga päev</small></legend><div>';
    foreach(PP1861_WD as $d=>$n)$o.='<label><input type="checkbox" name="wd[]" value="'.$d.'"'.(in_array($d,$v['wd']??[],true)?' checked':'').'><span>'.$n.'</span></label>';
    return $o.'</div></fieldset><label>Kell alates<input type="time" name="h1" value="'.pp19950_e($v['h1']??'').'"></label><label>Kell kuni<input type="time" name="h2" value="'.pp19950_e($v['h2']??'').'"></label>';
}
/** (11) Which product is counted; the list = what was sold in the last 28 days. */
function pp203000_product_form(array $v,array $c): string {
    $z=pp202800_past($c,$c['ids'])['z'];$o='<label class="w95">Mis toodet loeme <small>siis näitab tulemus tükke</small><input name="tn" maxlength="60" list="tn30" autocomplete="off" value="'.pp19950_e($v['tn']??'').'" placeholder="Nt: Margherita"></label><datalist id="tn30">';
    foreach(array_slice(array_keys($z),0,80) as $n)$o.='<option value="'.pp19950_e((string)$n).'">';
    return $o.'</datalist>';
}

/** (11) [id => [before, during]] by the same rule as pp19950_result(): same weekdays before, only days with orders on both sides. */
function pp203000_pieces(array $r,array $pts,string $today): array {
    if(empty($r['tn']))return [];
    $a=new DateTimeImmutable($r['from'].' 12:00');$b=new DateTimeImmutable($r['to'].' 12:00');$shift=7*(int)ceil(((int)$a->diff($b)->days+1)/7);$o=[];
    for($d=$a;$d<=$b&&$d->format('Y-m-d')<$today;$d=$d->modify('+1 day')){if(!pp203000_day_ok($r,$d))continue;
        $k=$d->format('Y-m-d');$pk=$d->modify('-'.$shift.' days')->format('Y-m-d');
        foreach($r['ids'] as $id){$x=$pts[$id]['days'][$k]??null;$y=$pts[$id]['days'][$pk]??null;
            if(!is_array($x)||!is_array($y)||(int)($x['n']??0)<1||(int)($y['n']??0)<1)continue;
            $o[$id]??=[0,0];$o[$id][0]+=(int)(pp202800_names((array)($y['z']??[]))[$r['tn']]??0);$o[$id][1]+=(int)(pp202800_names((array)($x['z']??[]))[$r['tn']]??0);}}
    return $o;
}
function pp203000_pieces_html(array $r,array $c,string $today): string {
    if(empty($r['tn']))return $c['boss']?'<p class="hint95">Et näha müüdud tükke, vali „Muuda” all toode.</p>':'';
    $P=pp203000_pieces($r,$c['pts'],$today);if(!$P)return '';
    uasort($P,static fn($x,$y)=>$y[1]<=>$x[1]);$e='pp19950_e';$s=[array_sum(array_column($P,0)),array_sum(array_column($P,1))];
    $row=static fn(string $n,array $x,string $cl=''):string=>'<tr'.$cl.'><th>'.$n.'</th><td>'.pp203000_n($x[0]).'</td><td><b>'.pp203000_n($x[1]).'</b> '.pp1861_delta($x[1],$x[0]).'</td></tr>';
    $o='<h3>Müüdud: '.pp203000_a($r['tn']).'</h3><div class="tablewrap"><table class="report tk30"><thead><tr><th>Pitseeria</th><th>Enne</th><th>Ajal</th></tr></thead><tbody>';
    if(count($P)>1)$o.=$row('Kokku',$s,' class="sum30"');
    foreach($P as $id=>$x)$o.=$row(($c['brandChip'])((int)$id).$e(($c['nameOf'])((int)$id)),$x);
    return $o.'</tbody></table></div>';
}

/** (10) Buttons of the picture; the drawing is in assets/os-menuuleht-v203000.js. */
function pp203000_pic(array $r,string $brand,string $site): string {
    $j=pp19950_e((string)json_encode(['brand'=>$brand,'t'=>$r['t'],'d'=>$r['d'],'p'=>$r['p'],'was'=>$r['was'],'when'=>pp203000_range($r),'pic'=>$r['pic'],'site'=>$site],JSON_UNESCAPED_UNICODE));
    return '<div class="pc30" data-pilt30="'.$j.'"><b>Pilt postituse jaoks</b><div class="act95"><button type="button" data-suurus30="1080x1080">Ruut 1:1</button><button type="button" data-suurus30="1080x1920">Story 9:16</button></div><canvas hidden width="1080" height="1080" aria-label="Pildi eelvaade"></canvas><a class="btn95 primary" hidden download>Salvesta pilt</a></div>';
}
