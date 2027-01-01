<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.32 (42) — «Lülitite kontroll»: what has been seen working in real life and what has not, with one test for each switch.
 * This page switches nothing on and sends nothing. The owner ticks «Kontrollitud» after the test: private_data/os-kontroll-v203200.json.
 * The two starting facts are from the project log: on Kolde 07.12.2026 Ooteaeg and Valmis / Üle antud were confirmed on the site.
 */
const PP203200_K='os-kontroll-v203200.json';
/** key => [the test, what must be seen, a warning or ''] */
const PP203200_TEST=[
 'status'=>['Tee kodulehel üks proovitellimus endale. Köögis vajuta „Võta vastu”, „Valmis” ja „Üle antud”.','Kliendi tellimuse leht näitab kõiki kolme sammu.',''],
 'wait'=>['Muuda köögi päises ooteaega, näiteks 30 minutit.','Koduleht näitab selle pitseeria juures sama aega.','Pane pärast õige aeg tagasi.'],
 'wolt'=>['Oota esimest päris kulleriga tellimust ja vajuta köögis „Võta vastu”.','Peetri paneelis on kuller kutsutud, ainult üks.','Kuller maksab. Ära proovi ise tehtud tellimusega, kui sa ei taha kullerit päriselt.'],
 'pause'=>['Vaiksel ajal: Pitseeriad, vali pitseeria, „Pane kinni”. Minuti pärast „Ava”.','Koduleht näitab, et pitseeria on kinni ja siis jälle avatud.','Kinni ajal ei saa kliendid tellida.'],
 'reopen'=>['Pane pitseeria Peetri paneelist kinni ja oota 15 minutit. Köögi tahvel peab olema sees.','Pitseeria avaneb kodulehel ise.','Kuni avanemiseni ei saa kliendid tellida.'],
 'otsas'=>['Köögis Tooted lehel märgi üks jook „Otsas”.','Kodulehel ei saa seda jooki selle pitseeria alt tellida.','Pane pärast „Saadaval” tagasi.'],
 'dough'=>['Tee köögis järgmine päris taignatellimus nagu tavaliselt (E, K või R, enne 15.05).','Tellimus on Peetri paneelis sama kogusega ja ainult üks kord.','See on päris tellimus. Ära tee proovi, mida pole vaja.'],
 'bonus'=>['Skanni köögis oma kliendi-QR ja lisa üks lõik.','Sinu boonuskontol on üks lõik rohkem.',''],
 'notify'=>['Lisa Messente konto (Seaded → SMS kliendile). Tee proovitellimus oma telefoninumbriga.','SMS jõuab sinu telefoni.','Iga SMS maksab.'],
 'ossend'=>['Lülita köögi tahvel välja ja muuda OS-is ooteaega.','Koduleht näitab uut aega ka ilma tahvlita.','Vajab ka lülitit „Ooteaeg kodulehele”.'],
];
const PP203200_SEEN=['status'=>['d'=>'2026-12-07','id'=>47],'wait'=>['d'=>'2026-12-07','id'=>47]];

/** key => ['d'=>Y-m-d,'id'=>pizzeria]. A withdrawn tick is kept as false, so the starting facts can be taken back too. */
function pp203200_k_all(): array {
    $o=PP203200_SEEN;foreach((array)(pp1881m_read(PP203200_K)['k']??[]) as $k=>$x){if(!isset(PP203200_TEST[$k]))continue;
        if($x===false)unset($o[$k]);elseif(is_array($x)&&preg_match('/^\d{4}-\d\d-\d\d$/D',(string)($x['d']??'')))$o[$k]=['d'=>$x['d'],'id'=>(int)($x['id']??0)];}
    return $o;
}
function pp203200_k_post(array $p,array $ids,string $today): bool {return pp1881m_locked(PP203200_K,static fn()=>pp203200_k_post0($p,$ids,$today))===true;} // v21.0.54
function pp203200_k_post0(array $p,array $ids,string $today): bool {
    $k=is_string($p['what']??null)?$p['what']:'';if(!isset(PP203200_TEST[$k]))return false;
    $all=(array)(pp1881m_read(PP203200_K)['k']??[]);
    if(!empty($p['undo']))$all[$k]=false;
    else{$id=(int)(is_string($p['id']??null)?$p['id']:0);if(!in_array($id,$ids,true)||empty(pp1843_switches($id)[$k]))return false;$all[$k]=['d'=>$today,'id'=>$id];} // nothing can be proven while the switch is off
    return pp1881m_write(PP203200_K,['k'=>$all]);
}
function pp203200_k_page(array $ids,callable $nameOf,string $csrf,string $ok): string {
    $e='pp203000_e';$seen=pp203200_k_all();$sw=[];foreach($ids as $id)$sw[(int)$id]=pp1843_switches((int)$id);
    $keys=array_values(array_filter(array_keys(PP203200_TEST),static fn($k)=>!$sw||isset($seen[$k])||array_filter(array_keys($sw),static fn($i)=>pp217300_sw((int)$i,$k,$sw[$i])))); // v21.0.73
    $n=count(array_intersect_key($seen,PP203200_TEST));
    usort($keys,static fn($a,$b)=>isset($seen[$a])<=>isset($seen[$b]));
    $o='<p class="st19-backlink">'.pp19980_back('?v=pitseeriad&sec=lulitid#lulitid74','Lülitid').'</p><section class="panel wide ko32p"><header><h2>'.PP203200_ICO.'Lülitite kontroll</h2></header><p class="kes32">'.$n.' / '.count($keys).' kontrollitud</p>';
    if($ok!=='')$o.=$ok==='1'?'<div class="msg ok" role="status">Salvestatud.</div>':'<div class="msg bad" role="alert">Ei salvestunud. Lüliti peab selles pitseerias sees olema.</div>';
    $o.='<p class="hint30">Siit ei lülitu midagi sisse ega lähe kuhugi. Lülita üks asi ühes pitseerias sisse, tee proov ja märgi tulemus. Kus lüliti on sees, on real kirjas, mujal on see väljas.</p>';
    $op76=false;$g52=[0,0];$li52=['',''];foreach($keys as $k){[$do,$see,$warn]=PP203200_TEST[$k];$s=$seen[$k]??null;$on=array_keys(array_filter($sw,static fn($x)=>!empty($x[$k])));
        $o52=$o;$o='<li class="'.($s?'yes32':'no32').' k76"><details'.(!$s&&$on&&!$op76?' open':'').'><summary>'.pp207600_ico($k).'<div><div class="t32"><b>'.$e(PP19100_SW[$k]).'</b><span>'.($s?''.(int)substr($s['d'],8,2).'.'.(int)substr($s['d'],5,2).'.'.substr($s['d'],0,4).($s['id']?', '.$e($nameOf($s['id'])):''):'').'</span></div>'
            .($on?'<p class="on32">'.('Sees: '.$e(implode(', ',array_slice(array_map(static fn($i)=>$nameOf((int)$i),$on),0,6))).(count($on)>6?' ja veel '.(count($on)-6):'')).'</p>':'').'</div></summary><ol><li>'.$e($do).'</li><li>Peab juhtuma: '.$e($see).'</li></ol>'.($warn!==''?'<p class="wn32">'.$e($warn).'</p>':'');
        if(!$s&&$on)$op76=true; // v20.76: only the first one that waits for a test is open
        $f='<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="k-save"><input type="hidden" name="what" value="'.$k.'">';
        if($s)$o.=$f.'<input type="hidden" name="undo" value="1"><button type="submit" class="sec32">Võta märge tagasi</button></form>';
        elseif($on){$o.=$f.'<label>Kus proovisid<select name="id">';foreach($on as $i)$o.='<option value="'.(int)$i.'">'.$e($nameOf((int)$i)).'</option>';$o.='</select></label><button type="submit" class="btn30">Kontrollitud, töötab</button></form>';}
        else $o.='<p class="hint30">Lüliti on väljas. Sisse saab selle: Pitseeriad, vali pitseeria, Seaded.</p>'; // the owner's own hand only
        $i52=$s?1:0;$g52[$i52]++;$li52[$i52].=$o.'</details></li>';$o=$o52;}
    return $o.pp208900_group('Kontrollimata',$g52[0],$li52[0],'wt52').pp208900_group('Kontrollitud',$g52[1],$li52[1]).'</section>'; // v21.0.52: the word once over the group
}
