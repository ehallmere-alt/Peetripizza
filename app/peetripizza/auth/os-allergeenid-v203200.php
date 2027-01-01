<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.32 (37) — allergens of all pizzas on one page (owner 25.12 «Все», items 37–42).
 * PP203200_PDF is the table of https://peetripizza.ee/allergeenid.pdf (file of 24.08.2026), read cell by cell and compared with the picture of its pages.
 * PP203200_BY is the row «Sisaldab» of the same PDF: which ingredient brings which allergen.
 * Nothing is shown to anybody before the owner ticks «Õige» on the row and saves: 'alok' as in 20.30 (auth/os-retsept-v203000.php).
 * The PDF belongs to peetripizza.ee, so its rows are used only for Peetri pizzas; for Pappa only the ingredients speak.
 */
const PP203200_ICO='<svg class="i95" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16.5 9.5"/></svg>';
const PP203200_ABC=['g'=>'gluteen','p'=>'piim','m'=>'muna','s'=>'soja','o'=>'mollusk','k'=>'kala','r'=>'koorik','i'=>'sinep','e'=>'seller'];
/** Name on the website (pp203000_key) => letters of PP203200_ABC. */
const PP203200_PDF=[
 'al tonno'=>'gpkie','americana'=>'gp','bolognese'=>'gp','cananas'=>'gp','francescana'=>'gps','frutti di mare'=>'gpmsokrie','hawaij'=>'gp','kebab'=>'gps',
 'macho'=>'gpsie','mafioso'=>'gpie','margherita'=>'gp','peetri'=>'gpsie','peetri pepperone'=>'gpsie','pizza picante'=>'gp','primavera verde'=>'gp','romana'=>'gpie',
 'siciliana'=>'gps','topolino'=>'gps','primavera vegetariana'=>'gp','vegetariana'=>'gp','peopizza'=>'gpmsokrie','vegan'=>'gp','proteiini'=>'gp','tartufo'=>'gps',
 'fitlap pizza kanaga'=>'gp','fitlap pizza rostbiifiga'=>'gp','fitlap pizza tuunikalaga'=>'gpk',
];
const PP203200_BY=['/salaami/u'=>'g','/pepperoni/u'=>'gpsie','/makra/u'=>'pmsokrie','/peekon/u'=>'ie','/kebab|(?<!prosciutto )sink/u'=>'s'];

function pp203200_abc(string $s): array {return array_map(static fn($c)=>PP203200_ABC[$c],str_split($s));}
/** Row of the PDF for this recipe or null. */
function pp203200_pdf(array $r): ?array {
    if($r['brand']==='pappa')return null;
    $k=PP203200_PDF[pp203000_key($r['name'])]??null;return $k===null?null:pp203200_abc($k);
}
/** What the ingredients say: our own rules (20.30) and the row «Sisaldab» of the PDF. */
function pp203200_by_rows(array $rows): array {
    $o=array_fill_keys(pp203000_al_suggest($rows),true);
    foreach($rows as $x){$i=pp19450_low((string)($x['i']??''));foreach(PP203200_BY as $re=>$abc)if($i!==''&&preg_match($re,$i))foreach(pp203200_abc($abc) as $k)$o[$k]=true;}
    return array_values(array_filter(array_keys(PP203000_AL),static fn($k)=>isset($o[$k])));
}
/** ['on' ticked now, 'ok' confirmed, 'pdf' bool, 'more' only the ingredients say, 'less' only the PDF says]. Not saved yet = both together: better one too many than one missing. */
function pp203200_al_state(array $r): array {
    $f=pp203000_al_fields($r);$pdf=pp203200_pdf($r);$by=pp203200_by_rows($r['rows']);
    $all=array_values(array_filter(array_keys(PP203000_AL),static fn($k)=>in_array($k,$by,true)||in_array($k,$pdf??[],true)));
    return ['on'=>$f['al']??$all,'ok'=>!empty($f['alok']),'pdf'=>$pdf!==null,'more'=>$pdf===null?[]:array_values(array_diff($by,$pdf)),'less'=>$pdf===null?[]:array_values(array_diff($pdf,$by))];
}
function pp203200_al_left(array $all): int {return count(array_filter($all,static fn($r)=>empty(pp203000_al_fields($r)['alok'])));}

/** Save the page. Only the recipes that were on it are touched. */
function pp203200_al_post(array $p): bool {return pp214700_locked(pp19251_file(),static fn()=>pp203200_al_post0($p));} // v21.0.48
function pp203200_al_post0(array $p): bool {
    $list=pp19251_all();$n=0;
    foreach(array_slice(explode(',',is_string($p['ids']??null)?$p['ids']:''),0,PP19251_MAX) as $id){
        if(!isset($list[$id]))continue;
        $al=[];$in=$p['al'][$id]??[];foreach(is_array($in)?$in:[] as $k)if(is_string($k)&&isset(PP203000_AL[$k]))$al[]=$k;
        $al=array_values(array_filter(array_keys(PP203000_AL),static fn($k)=>in_array($k,$al,true)));$ok=!empty($p['ok'][$id]);
        $s=pp203200_al_state($list[$id]);
        if($ok===$s['ok']&&$al===$s['on'])continue; // untouched: our suggestion is not written as if a person had made it
        unset($list[$id]['al'],$list[$id]['alok']);$list[$id]+=pp203000_al_fields(['al'=>$al,'alok'=>$ok]);$n++;
    }
    return $n===0||pp19251_save_all($list);
}

function pp203200_al_page(array $all,string $b,string $csrf,string $ok): string {
    $e='pp203000_e';$names=static fn(array $k):string=>mb_strtolower(implode(', ',array_map(static fn($x)=>PP203000_AL[$x][0],$k)),'UTF-8');
    $list=pp20500_sort(pp19251_for_brands($all,[$b]),$b);
    $o='<p class="st19-backlink">'.pp19980_back('?v=retseptid&b='.$b,'Retseptid').'</p>'.pp203200_nav('allergeenid',$all,$b);
    if(!$list)return $o.'<section class="panel wide"><p class="none40">Selle brändi retsepte veel pole. Lisa pitsa lehel Retseptid.</p></section>';
    $rl79=pp215500_real($list);$left=pp203200_al_left($rl79); // v21.0.79
    $o.='<section class="panel wide al32"><header><h2>'.PP203200_ICO.'Allergeenid</h2></header><p class="kes32">'.(!$rl79?'Siin on ainult näidised':($left?$left.' / '.count($rl79).' kinnitamata':'Kõik kinnitatud')).'</p>';
    if($ok!=='')$o.=$ok==='1'?'<div class="msg ok" role="status">Salvestatud.</div>':'<div class="msg bad" role="alert">Ei salvestunud. Proovi uuesti.</div>';
    $o.='<p class="hint30">'.($b==='pappa'?'OS täitis koostisosade järgi.':'OS täitis kodulehe tabeli (allergeenid.pdf, 24.08.2026) ja koostisosade järgi.').' Vaata rida üle, puuduta nime ja paranda, siis märgi „Õige”. Kinnitamata pitsa allergeene ei näe keegi.</p>'
        .'<form method="post" class="alf32"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="al-save"><input type="hidden" name="b" value="'.$b.'"><input type="hidden" name="ids" value="'.$e(implode(',',array_keys($list))).'">'
        .($left?'<p class="tools32"><button type="button" class="sec32" data-koik32 hidden>Märgi „Õige” kõigile, kus küsimusi pole</button><span role="status" data-koik32-say></span></p>':'');
    $g78=['','','',''];$n89=[0,0,0,0]; // v20.89 (1): a question of its own, only missing in the table, no questions, confirmed
    foreach($list as $id=>$r){$id=(string)$id;$s=pp203200_al_state($r);$q=[];$new=!$s['ok']&&!$s['pdf']&&$b!=='pappa';
        if(!$s['ok']){
            if($s['more'])$q[]='Tabelis pole, aga koostisosad viitavad: '.$names($s['more']).'.';
            if($s['less'])$q[]='Tabelis on, aga koostisosadest ei paista: '.$names($s['less']).'.';
            if(!$r['rows'])$q[]='Koostisosad on lisamata.';
        }
        $li='<li'.($q||$new?' class="q32"':'').'><details><summary>'.pp217900_pic((string)$id,$r,[$b]).'<b>'.$e($r['name']).'</b><span data-on32>'.($s['on']?$e(implode(', ',array_map(static fn($k)=>PP203000_AL[$k][0],$s['on']))):'Allergeene pole').'</span></summary>'
            .'<p class="ko32">'.$e(implode(', ',array_column($r['rows'],'i'))).'</p><div class="alg30">';
        foreach(PP203000_AL as $k=>[$n])$li.='<label><input type="checkbox" name="al['.$id.'][]" value="'.$k.'"'.(in_array($k,$s['on'],true)?' checked':'').'><span>'.pp203000_al_ico($k).$n.'</span></label>';
        $li.='</div></details><label class="ok32"><input type="checkbox" name="ok['.$id.']" value="1"'.($s['ok']?' checked':'').'><span>Õige<span class="sr">: '.$e($r['name']).'</span></span></label>'
            .($q?'<p class="kys32">'.$e(implode(' ',$q)).'</p>':'').'</li>';$t=$s['ok']?3:($q?0:($new?1:2));$g78[$t].=$li;$n89[$t]++;}
    $o.=pp208900_group('Vaata hoolega',$n89[0],$g78[0],'w89').pp208900_group('Kodulehe tabelis pole',$n89[1],$g78[1],'w89','Allergeenid on ainult koostisosade järgi.').pp208900_group('Küsimusi pole',$n89[2],$g78[2]);
    if($n89[3])$o.='<details class="fo78"'.($left?'':' open').'><summary>Kinnitatud: '.$n89[3].'</summary><ul>'.$g78[3].'</ul></details>';
    return $o.'<div class="save32"><button type="submit" class="btn30">Salvesta</button><span>Õige vastus on toote pakendil.</span></div></form></section>';
}
