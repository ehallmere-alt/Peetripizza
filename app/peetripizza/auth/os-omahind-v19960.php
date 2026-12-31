<?php
declare(strict_types=1);
/*
 * Peetri Pizza v19.96 (2) — owner 24.12 «Го все»: what a pizza costs us and whether a campaign earns money.
 * Grams come from Retseptid (auth/os-recipes-v19250.php), the owner types the €/kg of every ingredient and, per size, the box and other
 * fixed cost. A pizza with a missing price or with a recipe line that is not grams shows «puudub», never a wrong number.
 * Money is counted without VAT; the rate is the owner's setting (24 % when nothing is saved). Owner only.
 * Data: private_data/os-omahind-v19960.json {'p':{ingredient:cents per kg},'fix':{size:cents},'vat':24}.
 */
const PP19962_FILE='os-omahind-v19960.json';
const PP19962_VAT=24.0;

function pp19962_key(string $s): string {return mb_strtolower(trim(preg_replace('/\s+/u',' ',$s)??''),'UTF-8');}
/** «8,45» → 845, '' or nonsense → null */
function pp19962_cents(mixed $v): ?int {
    $v=is_string($v)?str_replace([' ',"\u{a0}",'€',','],['','','','.'],trim($v)):'';
    return preg_match('/^\d{1,5}(\.\d{1,2})?$/D',$v)?(int)round((float)$v*100):null;
}
function pp19962_num(?int $c): string {return $c===null?'':number_format($c/100,2,',','');}
function pp19962_conf(): array {
    $j=pp1881m_read(PP19962_FILE);$o=['p'=>[],'fix'=>[],'vat'=>PP19962_VAT];
    foreach((array)($j['p']??[]) as $k=>$v)if(is_int($v)&&$v>=0)$o['p'][(string)$k]=$v;
    foreach((array)($j['fix']??[]) as $k=>$v)if(is_int($v)&&$v>=0&&isset(PP19251_SIZES[(int)$k]))$o['fix'][(int)$k]=$v;
    if(is_numeric($j['vat']??null)&&$j['vat']>=0&&$j['vat']<=40)$o['vat']=(float)$j['vat'];
    return $o;
}
/** «120», «120 g», «0,12 kg» → grams; anything else (a scoop, pieces) → null */
function pp19962_grams(string $s): ?float {
    if(!preg_match('/^(\d{1,5}(?:[.,]\d{1,3})?)\s*(g|gr|kg)?\.?$/iuD',trim($s),$m))return null;
    return (float)str_replace(',','.',$m[1])*(mb_strtolower($m[2]??'')==='kg'?1000:1);
}
/** One recipe in one size: ['c'=>cents,'miss'=>[ingredient…]]; null when the recipe has no such size. */
function pp19962_cost(array $r,int $size,array $conf): ?array {
    $c=0.0;$miss=[];$any=false;
    foreach($r['rows'] as $x){$g=trim((string)($x['g'][$size]??''));if($g===''||trim((string)$x['i'])==='')continue;
        $any=true;$q=pp19962_grams($g);$p=$conf['p'][pp19962_key((string)$x['i'])]??null;
        if($q===null||$p===null){$miss[]=(string)$x['i'];continue;}$c+=$q*$p/1000;}
    return $any?['c'=>(int)round($c)+($conf['fix'][$size]??0),'miss'=>$miss]:null;
}
/** «recipe id:size» of a campaign → ['name','size','c','miss'] or null */
function pp19962_pick(string $rc,?array $conf=null): ?array {
    if(!preg_match('/^([a-f0-9]{8}):([0-5])$/D',$rc,$m))return null;
    $r=pp19251_all()[$m[1]]??null;$x=$r?pp19962_cost($r,(int)$m[2],$conf??pp19962_conf()):null;
    return $x?['name'=>$r['name'],'size'=>PP19251_SIZES[(int)$m[2]]]+$x:null;
}
function pp19962_options(string $sel): string {
    $o='<option value="">Ei arvuta</option>';$conf=pp19962_conf();
    foreach(pp19251_all() as $id=>$r)foreach(PP19251_SIZES as $s=>$n){$x=pp19962_cost($r,$s,$conf);if(!$x)continue;$v=$id.':'.$s;
        $o.='<option value="'.$v.'"'.($v===$sel?' selected':'').'>'.pp19950_e($r['name'].' '.$n).($x['miss']?' (hind puudub)':'').'</option>';}
    return $o;
}
/** «7,90 €» of a campaign → cents, words → null */
function pp19962_price(string $p): ?int {return preg_match('/^(\d{1,4}),(\d{2}) €$/uD',$p,$m)?(int)$m[1]*100+(int)$m[2]:null;}

/** Money part of a campaign page. $x = pp19950_result() or null. */
function pp19962_campaign_html(array $r,?array $x): string {
    if($r['rc']==='')return '<p class="hint95">Et näha, kas kampaania on kasumis, vali „Muuda” all pitsa, mille omahinnaga arvutada.</p>';
    $conf=pp19962_conf();$c=pp19962_pick($r['rc'],$conf);$p=pp19962_price($r['p']);$w=pp19962_price($r['was']);
    if(!$c)return '<p class="hint95">Selle pitsa retsepti või suurust pole enam. Vali „Muuda” all uus.</p>';
    if($c['miss'])return '<p class="hint95">'.pp19950_e($c['name'].' '.$c['size']).': omahinda ei saa arvutada, hind või grammid puuduvad: '.pp19950_e(implode(', ',array_unique($c['miss']))).'. <a href="?v=kampaaniad&amp;osa=omahind">Lisa hinnad</a></p>';
    $o='<dl class="res95"><div><dt>Omahind</dt><dd>'.pp1861_eur($c['c']).'</dd><small>'.pp19950_e($c['name'].' '.$c['size']).'</small></div>';
    if($p===null)return $o.'</dl><p class="hint95">Kasumi jaoks kirjuta kampaania hind numbrina, näiteks 7,90.</p>';
    $k=1+$conf['vat']/100;$sg=static fn(int $v):string=>($v<0?'−':'').pp1861_eur(abs($v));
    $m=(int)round($p/$k)-$c['c'];$mw=$w!==null?(int)round($w/$k)-$c['c']:null;
    $o.='<div class="'.($m>0?'':'neg96').'"><dt>Jääb ühelt pitsalt</dt><dd>'.$sg($m).'</dd>'.($mw!==null?'<small>tavahinnaga '.$sg($mw).'</small>':'').'</div>';
    $tot=null;
    if($x&&$x['pz']){$tot=(int)round(($x['m']-$x['pm'])/$k)-($x['p']-$x['pp'])*$c['c']-$r['cost'];
        $o.='<div class="'.($tot>=0?'pos96':'neg96').'"><dt>Kampaania kokku, hinnang</dt><dd>'.($tot>0?'+':'').$sg($tot).'</dd><small>'.($tot>=0?'plussis':'miinuses').'</small></div>';}
    $o.='</dl>';$L=[];
    if($m<=0)$L[]='Selle hinnaga saab iga pitsa müük kahjumi.';
    else{
        if($mw!==null&&$mw>$m)$L[]='Et teenida sama palju kui tavahinnaga, tuleb müüa '.($mw/$m<1.95?'umbes '.max(1,(int)round(($mw/$m-1)*100)).'% rohkem.':number_format($mw/$m,1,',','').' korda nii palju.'); // v21.0.53: «1,0 korda rohkem» said nothing
        if($r['cost']>0)$L[]='Reklaam tasub ära, kui müüd '.(int)ceil($r['cost']/$m).' lisapitsat.';}
    if($L)$o.='<p class="say96">'.implode(' ',$L).'</p>';
    return $o.'<p class="hint95">Ilma käibemaksuta ('.rtrim(rtrim(number_format($conf['vat'],1,',',''),'0'),',').'%). Tööjõudu, renti, muid tooteid ega Wolti tasu see ei arvesta.'.($tot!==null?' Kokku: lisakäive miinus lisapitsade omahind miinus reklaam.':'').'</p>';
}

/** Owner's save. */
function pp19962_post(array $p): string {
    $n=(array)($p['n']??[]);$v=(array)($p['c']??[]);$fx=(array)($p['fix']??[]);$bad=0;
    $vat=str_replace(',','.',trim((string)($p['vat']??'')));
    $ok=pp19950_update(PP19962_FILE,static function(array $j)use($n,$v,$fx,$vat,&$bad):array{
        $j['p']=(array)($j['p']??[]);$j['fix']=(array)($j['fix']??[]);
        foreach(array_slice($n,0,400,true) as $i=>$name){if(!is_string($name))continue;$k=mb_substr(pp19962_key($name),0,50,'UTF-8');if($k==='')continue;
            $raw=trim(is_string($v[$i]??null)?$v[$i]:'');if($raw===''){unset($j['p'][$k]);continue;}
            $c=pp19962_cents($raw);if($c===null){$bad++;continue;}$j['p'][$k]=$c;}
        foreach(array_keys(PP19251_SIZES) as $s){$raw=trim(is_string($fx[$s]??null)?$fx[$s]:'');if($raw===''){unset($j['fix'][$s]);continue;}
            $c=pp19962_cents($raw);if($c===null){$bad++;continue;}$j['fix'][$s]=$c;}
        if(is_numeric($vat)&&$vat>=0&&$vat<=40)$j['vat']=(float)$vat;else $bad++;
        $j['p']=(object)$j['p'];$j['fix']=(object)$j['fix'];return $j;});
    return 'v=kampaaniad&osa=omahind&ok95='.(!$ok?'fail':($bad?'ohbad':'oh'));
}

function pp19962_page(array $c): string {
    $e='pp19950_e';$conf=pp19962_conf();$R=pp19251_all();$ing=[];$sz=[];
    foreach($R as $r)foreach($r['rows'] as $x){$k=pp19962_key((string)$x['i']);if($k==='')continue;
        foreach($x['g'] as $s=>$g)if(trim((string)$g)!==''){$ing[$k]??=['n'=>(string)$x['i'],'u'=>0];$ing[$k]['u']++;$sz[$s]=true;}}
    if(!$ing)return '<section class="panel wide k95"><header><h2>Omahind</h2></header><p class="empty">Omahind arvutatakse retseptidest. Kirjuta retseptidesse koostisosad ja grammid.</p><div class="act95"><a class="btn95 primary" href="?v=retseptid">Ava retseptid</a></div>'.pp20600_stub('omahind').'</section>';
    uasort($ing,static fn($a,$b)=>strcasecmp($a['n'],$b['n']));ksort($sz);
    $miss=count(array_diff_key($ing,$conf['p']));
    $o='<section class="panel wide k95"><header><h2>Pitsade omahind</h2>'.($miss?'<span class="s95 tulemas95">'.$miss.' '.($miss===1?'hind':'hinda').' puudu</span>':'').'</header>'.pp202800_first(array_diff_key($ing,$conf['p']),$miss?pp207800_gain($R,array_diff_key($ing,$conf['p']),$conf):0);
    $hd78='<div class="tw96"><table class="oh96"><thead><tr><th>Pitsa</th>';foreach(array_keys($sz) as $s)$hd78.='<th>'.PP19251_SIZES[$s].'</th>';$hd78.='</tr></thead><tbody>';$ok78=$wt78='';$n78=0; // v20.78 (2): with a cost first, the rest under one tap
    foreach($R as $id=>$r){$t='';$any=false;$ms=[];$ok=0;foreach(array_keys($sz) as $s){$x=pp19962_cost($r,$s,$conf);if($x){$any=true;if($x['miss'])$ms=array_merge($ms,$x['miss']);else $ok++;}
            $t.='<td data-s="'.PP19251_SIZES[$s].'">'.(!$x?'—':($x['miss']?'<span class="no96" title="'.$e(implode(', ',array_unique($x['miss']))).'">puudub</span>':$e(pp1861_eur($x['c'])))).'</td>';}
        if($any&&!$ok&&count($sz)>1)$t=pp20400_missing($ms,count($sz)); // v20.4 (3)
        if(!$any)continue;
        $tr78='<tr><th scope="row" class="th70">'.pp207000_pic((string)$r['name'],in_array($r['brand']??'',['peetri','pappa'],true)?[$r['brand']]:[]).'<a href="?v=retsept&amp;r='.$e($id).'">'.$e($r['name']).'</a>'.pp202700_left_html($r,pp19962_cost($r,0,$conf),$conf).'</th>'.$t.'</tr>';if($ok)$ok78.=$tr78;else{$wt78.=$tr78;$n78++;}}
    $end78='</tbody></table></div>';if($ok78!=='')$o.=$hd78.$ok78.$end78;
    if($wt78!=='')$o.='<details class="fo78 wt78"><summary>'.($n78===1?'1 pitsa ootab':$n78.' pitsat ootavad').' hinda</summary>'.$hd78.$wt78.$end78.'</details>';
    $o.='<p class="hint95">Ilma käibemaksuta.</p></section>';
    $o.='<section class="panel wide k95" id="hinnad28"><header><h2>Hinnad</h2></header><form method="post" class="oh96f"><input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="o96">'
        .'<h3>Koostisosad, € kilo (ilma käibemaksuta)</h3>'.pp202700_price_fields($ing,$conf['p']); // v20.27 (2)
    $o.='<h3>Karp ja muu, € ühe pitsa kohta</h3><p class="hint95">Kui retseptis pole tainast kirjas, lisa taignapalli hind siia.</p><div class="pr96 pr204">';
    foreach(PP19251_SIZES as $s=>$n)$o.='<label><span>'.$n.'</span><input name="fix['.$s.']" inputmode="decimal" maxlength="9" value="'.pp19962_num($conf['fix'][$s]??null).'" placeholder="€"></label>';
    return $o.'</div><h3>Käibemaks</h3><div class="pr96"><label><span>Määr, %</span><input name="vat" inputmode="decimal" maxlength="5" value="'.$e(str_replace('.',',',(string)$conf['vat'])).'"></label></div><div class="act95"><button type="submit" class="primary">Salvesta hinnad</button></div></form></section>';
}
