<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.47 (147) — Frantsiis → Koolitus → «Eksam» (owner 26.12): ten questions after the lessons, a result and an A4 certificate.
 * The questions below are a DRAFT: nobody can take the exam until the owner has read them and pressed «Kinnita». Saving a draft closes it again.
 * A Juhataja opens the exam for a worker of own pizzerias. Graded on the server; a failed one sees which questions to read again, not the answers.
 * Data: private_data/os-eksam-v204400.json: questions, and name of the worker, pizzeria, points, date. Nothing is sent anywhere.
 */
const PPFR_EXAM='os-eksam-v204400.json';
const PPFR_EXAM_N=10;
const PPFR_EXAM_KEEP=1000;
/** [question, right, wrong, wrong] */
const PPFR_EXAM_DRAFT=[
    ['Tahvlile tuli uus tellimus. Mida teed esimesena?','Vajutan „Alusta valmistamist” ja valin aja','Teen pitsa valmis ja vajutan siis nuppu','Ootan, kuni klient helistab'],
    ['Millal vajutad „Valmis”?','Kui pitsa on küps ja pakitud','Kui pitsa läheb ahju','Kui klient on pitsa kätte saanud'],
    ['Millal vajutad „Üle antud”?','Kui klient või kuller võttis tellimuse kaasa','Kui pitsa on karbis','Päeva lõpus kõigil korraga'],
    ['Köögis on väga palju tööd. Mida teed?','Panen ülemiselt ribalt pikema ooteaja','Lülitan tahvli välja','Jätan osa tellimusi vastu võtmata'],
    ['Kaardi ülaservas on punane riba „ALLERGIA”. Mida teed?','Võtan puhtad vahendid ja kahtluse korral helistan kliendile','Teen pitsa nagu tavaliselt','Jätan juustu ära'],
    ['Millal pesed käsi?','Enne tööd, pärast toorest liha, pausi, telefoni ja prügi','Ainult enne tööd','Kindaid kandes ei pea käsi pesema'],
    ['Avasid uue paki kastet. Mida teed?','Kirjutan pakile avamise kuupäeva','Panen selle lihtsalt külmikusse','Valan selle vana kastme peale'],
    ['Kust vaatad, kui palju katet pitsale läheb?','Retseptist, selle suuruse grammid','Panen silma järgi','Küsin kliendilt'],
    ['Kes tohib näha kliendi telefoni ja aadressi?','Ainult köök selle tellimuse jaoks, mujale neid ei kirjuta','Kõik, kes küsivad','Võin need endale telefoni salvestada'],
    ['Klient on pahane, sest pitsa oli vale. Mida teed?','Kuulan lõpuni, vabandan, küsin tellimuse numbrit ja räägin juhatajale','Vaidlen vastu','Palun helistada mõnel teisel päeval'],
];
const PPFR_EXAM_OK=['kinnitatud'=>'Küsimused on kinnitatud. Eksam on avatud.','mustand'=>'Mustand salvestatud. Eksam on kinni, kuni kinnitad.','tyhi'=>'Täida kõik küsimused ja vastused. Vastused peavad olema erinevad.','kustutatud'=>'Tulemus kustutatud.','viga'=>'Ei saanud salvestada. Proovi uuesti.',
    'nimi'=>'Kirjuta nimi ja vali pitseeria.','muutus'=>'Küsimused muutusid vahepeal. Alusta uuesti.','vasta'=>'Kõik küsimused pole vastatud. Alusta uuesti.'];

/** ['q'=>questions,'ok'=>time of approval or 0,'pass'=>int,'r'=>[id=>result]] */
function ppfr_exam_get(): array {
    $j=pp1881m_read(PPFR_EXAM);$q=[];
    foreach((array)($j['q']??[]) as $x)if(is_array($x)&&count($x)===4)$q[]=array_map('strval',array_values($x));
    if(count($q)!==PPFR_EXAM_N)$q=PPFR_EXAM_DRAFT;
    $r=[];foreach((array)($j['r']??[]) as $id=>$x)if(is_array($x)&&preg_match('/^[a-f0-9]{8}$/D',(string)$id))
        $r[(string)$id]=['n'=>(string)($x['n']??''),'p'=>(int)($x['p']??0),'s'=>(int)($x['s']??0),'ok'=>!empty($x['ok']),'w'=>array_map('strval',(array)($x['w']??[])),'at'=>(int)($x['at']??0)];
    uasort($r,static fn($a,$b)=>$b['at']<=>$a['at']);
    return ['q'=>$q,'ok'=>(int)($j['ok']??0),'pass'=>max(1,min(PPFR_EXAM_N,(int)($j['pass']??8))),'r'=>$r];
}
function ppfr_exam_ver(array $q): string {return substr(hash('sha256',(string)json_encode($q)),0,12);}
/** What an answer is called in the form: says nothing about being right. */
function ppfr_exam_key(string $csrf,int $i,string $a): string {return substr(hash_hmac('sha256',$i.'|'.$a,$csrf),0,12);}

/** $ids = pizzerias of this login. Returns the address to open. */
function ppfr_exam_post(array $p,array $ids,bool $boss,string $csrf): string {
    $g=static fn(string $k):string=>is_string($p[$k]??null)?$p[$k]:'';$w=$g('what');$E=ppfr_exam_get();$ids=array_map('intval',$ids);
    if($w==='q'&&$boss){
        $q=[];$ok=true;
        for($i=0;$i<PPFR_EXAM_N;$i++){$x=[];foreach([200,160,160,160] as $k=>$max){$v=$p['q'][$i][$k]??'';$x[]=pp19950_text(is_string($v)?$v:'',$max);}
            if(in_array('',$x,true)||count(array_unique(array_map(static fn($s)=>mb_strtolower($s,'UTF-8'),array_slice($x,1))))!==3)$ok=false;$q[]=$x;}
        $yes=$g('kinnita')==='1';$pass=max(1,min(PPFR_EXAM_N,(int)$g('pass')));
        $done=pp19950_update(PPFR_EXAM,static function(array $j)use($q,$ok,$yes,$pass):array{$j['q']=$q;$j['pass']=$pass;$j['ok']=$yes&&$ok?time():0;return $j;});
        return 'v=eksam&osa=kysimused&ok43='.(!$done?'viga':(!$ok?'tyhi':($yes?'kinnitatud':'mustand')));
    }
    if($w==='del'){$id=$g('r');$x=$E['r'][$id]??null;if(!$x||empty($p['sure'])||!in_array($x['p'],$ids,true))return 'v=eksam';
        return 'v=eksam&ok43='.(pp19950_update(PPFR_EXAM,static function(array $j)use($id):array{unset($j['r'][$id]);return $j;})?'kustutatud':'viga');}
    if($w!=='tee')return 'v=eksam';
    if(!$E['ok'])return 'v=eksam';
    $n=pp19950_text($g('n'),60);$pid=(int)$g('pid');if($n===''||!in_array($pid,$ids,true))return 'v=eksam&ok43=nimi';
    if($g('ver')!==ppfr_exam_ver($E['q']))return 'v=eksam&ok43=muutus';
    $s=0;$bad=[];
    foreach($E['q'] as $i=>$x){$v=$p['a'][$i]??'';$K=array_map(static fn($a)=>ppfr_exam_key($csrf,$i,$a),array_slice($x,1));if(!is_string($v)||!in_array($v,$K,true))return 'v=eksam&ok43=vasta';if($v===$K[0])$s++;else $bad[]=$x[0];}
    $id=bin2hex(random_bytes(4));$r=['n'=>$n,'p'=>$pid,'s'=>$s,'ok'=>$s>=$E['pass']?1:0,'w'=>$bad,'at'=>time()];
    $ok=pp19950_update(PPFR_EXAM,static function(array $j)use(&$id,$r):array{$j['r']=(array)($j['r']??[]);
        foreach($j['r'] as $k=>$x)if(is_array($x)&&($x['n']??'')===$r['n']&&(int)($x['p']??0)===$r['p']&&(int)($x['s']??-1)===$r['s']&&($x['w']??[])===$r['w']&&$r['at']-(int)($x['at']??0)<60){$id=(string)$k;return $j;} // v21.0.53: a second tap is not a second exam
        $j['r'][$id]=$r;if(count($j['r'])>PPFR_EXAM_KEEP)$j['r']=array_slice($j['r'],-PPFR_EXAM_KEEP,null,true);return $j;});
    return $ok?'v=eksam&r='.$id:'v=eksam&ok43=viga';
}

function ppfr_exam_date(int $t): string {return (new DateTimeImmutable('@'.$t))->setTimezone(new DateTimeZone('Europe/Tallinn'))->format('j.m.Y');}

/** $c: boss, csrf, ids, nameOf, chip, get */
function ppfr_exam_page(array $c): string {
    $e='pp19950_e';$g=(array)$c['get'];$s=static fn(string $k):string=>is_string($g[$k]??null)?$g[$k]:'';$E=ppfr_exam_get();$ids=array_map('intval',$c['ids']);$boss=(bool)$c['boss'];
    $hid=static fn(string $w):string=>'<input type="hidden" name="csrf" value="'.$e($c['csrf']).'"><input type="hidden" name="action" value="ks43"><input type="hidden" name="what" value="'.$w.'">';
    $R=array_filter($E['r'],static fn($x)=>in_array($x['p'],$ids,true));$osa=$s('osa');$r=$R[$s('r')]??null;$rid=$s('r');
    $back=static fn(string $h,string $t):string=>'<p class="rc251-back fr280-crumb noprint">'.pp19980_back($h,$t).'</p>';
    $m=$s('ok43');$note=isset(PPFR_EXAM_OK[$m])?'<p class="msg86'.(in_array($m,['kinnitatud','mustand','kustutatud'],true)?' ok':'').'" role="status">'.$e(PPFR_EXAM_OK[$m]).'</p>':'';

    if($r&&$osa==='tunnistus'&&$r['ok']){$b=pp1848_brand($r['p'])==='pappa'?'pappa':'peetri';
        return $back('?v=eksam&r='.$rid,'Tulemus').'<p class="noprint act95 pr43"><button type="button" class="primary" data-bb99-print>Prindi või salvesta PDF</button></p>'
            .'<article class="tn43 '.$b.'43"><img src="../assets/reel-v1883/'.($b==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png').'" alt="'.pp204100_brand_name($b).'"><h2>Tunnistus</h2><p>Koolituse eksami on sooritanud</p><h3>'.$e($r['n']).'</h3><p>'.$e(pp204100_brand_name($b).' · '.($c['nameOf'])($r['p'])).'</p>'
            .'<strong>'.$r['s'].' / '.PPFR_EXAM_N.'</strong><footer><div><b>'.ppfr_exam_date($r['at']).'</b><span>Kuupäev</span></div><div><b></b><span>Allkiri, Robinsoni Restoranid</span></div></footer></article>';
    }
    if($r){
        $o=$back('?v=eksam','Eksam').'<section class="panel wide k95 ks43"><header><h2>'.$e($r['n']).'</h2></header><p class="sc43 '.($r['ok']?'ok43':'no43').'"><b>'.$r['s'].' / '.PPFR_EXAM_N.'</b><span>'.($r['ok']?'Eksam tehtud':'Seekord ei läinud läbi').'</span></p><p>'.$e(($c['nameOf'])($r['p'])).' · '.ppfr_exam_date($r['at']).'</p>';
        if($r['w']){$o.='<h3>Need korda üle</h3><ul class="wr43">';foreach($r['w'] as $q)$o.='<li>'.$e($q).'</li>';$o.='</ul>';}
        return $o.'<div class="act95">'.($r['ok']?'<a class="btn95 primary" href="?v=eksam&amp;osa=tunnistus&amp;r='.$rid.'">Tunnistus A4</a>':'<a class="btn95 primary" href="?v=eksam&amp;osa=tee">Proovi uuesti</a>').'<a class="btn95" href="?v=fr&amp;s=koolitus">Õppetunnid</a></div>'
            .'<details class="act danger"><summary>Kustuta tulemus</summary><form method="post">'.$hid('del').'<input type="hidden" name="r" value="'.$rid.'"><input type="hidden" name="sure" value="1"><button type="submit" class="danger">Jah, kustuta</button></form></details></section>';
    }
    if($osa==='kysimused'&&$boss){
        $o=$back('?v=eksam','Eksam').$note.'<section class="panel wide k95 ks43"><header><h2>Eksami küsimused</h2><span class="cn95">'.($E['ok']?'kinnitatud '.ppfr_exam_date($E['ok']):'mustand').'</span></header><p>'.($E['ok']?'Kui muudad ja salvestad mustandi, läheb eksam kinni, kuni kinnitad uuesti.':'Loe läbi, paranda ja kinnita. Enne seda eksamit teha ei saa.').'</p><form method="post" class="qf43">'.$hid('q');
        foreach($E['q'] as $i=>$x){$o.='<fieldset><legend>Küsimus '.($i+1).'</legend><label>Küsimus<textarea name="q['.$i.'][0]" rows="2" maxlength="200" required>'.$e($x[0]).'</textarea></label>';
            foreach(['Õige vastus','Vale vastus','Vale vastus'] as $k=>$t)$o.='<label class="'.($k?'':'rt43').'">'.$t.'<input name="q['.$i.']['.($k+1).']" maxlength="160" required value="'.$e($x[$k+1]).'"></label>';$o.='</fieldset>';}
        $o.='<label class="ps43">Mitu õiget on vaja<select name="pass">';for($k=5;$k<=PPFR_EXAM_N;$k++)$o.='<option'.($k===$E['pass']?' selected':'').'>'.$k.'</option>';
        return $o.'</select></label><div class="act95"><button type="submit" class="primary" name="kinnita" value="1">Kinnita küsimused</button><button type="submit" name="kinnita" value="0">Salvesta mustand</button></div></form></section>';
    }
    if($osa==='tee'&&$E['ok']){
        $o=$back('?v=eksam','Eksam').'<section class="panel wide k95 ks43"><header><h2>Eksam</h2></header><p>'.PPFR_EXAM_N.' küsimust. Vaja on vähemalt '.$E['pass'].' õiget vastust.</p><form method="post" class="tf43">'.$hid('tee').'<input type="hidden" name="ver" value="'.ppfr_exam_ver($E['q']).'"><div class="f95"><label>Sinu nimi<input name="n" maxlength="60" required autocomplete="off"></label><label>Pitseeria<select name="pid" required>';
        if(count($ids)>1)$o.='<option value="">Vali…</option>';foreach($ids as $i)$o.='<option value="'.$i.'">'.$e(($c['nameOf'])($i)).'</option>';$o.='</select></label></div><ol>';
        foreach($E['q'] as $i=>$x){$A=[];foreach(array_slice($x,1) as $a)$A[ppfr_exam_key($c['csrf'],$i,$a)]=$a;ksort($A,SORT_STRING); // the order of the keys is random for every login
            $o.='<li><fieldset><legend>'.$e($x[0]).'</legend>';foreach($A as $k=>$a)$o.='<label><input type="radio" name="a['.$i.']" value="'.$k.'" required><span>'.$e($a).'</span></label>';$o.='</fieldset></li>';}
        return $o.'</ol><div class="act95"><button type="submit" class="primary">Lõpeta eksam</button></div></form></section>';
    }
    $o=$back('?v=frantsiis','Frantsiis').$note.'<section class="panel wide k95 ks43"><header><h2>Eksam</h2>'.($R?'<span class="cn95"><b>'.count(array_filter($R,static fn($x)=>$x['ok'])).'</b> tehtud</span>':'').'</header>';
    if($E['ok'])$o.='<p>Pärast õppetunde vastab töötaja '.PPFR_EXAM_N.' küsimusele. Kes läbib, saab tunnistuse.</p><div class="act95"><a class="btn95 primary" href="?v=eksam&amp;osa=tee">Alusta eksamit</a>'.($boss?'<a class="btn95" href="?v=eksam&amp;osa=kysimused">Küsimused</a>':'').'</div>';
    elseif($boss)$o.='<p>Kümme küsimust on mustandina valmis. Loe need läbi ja kinnita, siis eksam avaneb.</p>'.pp209100_steps([['vasta','Kinnitad küsimused'],['loe','Töötaja õpib'],['kontroll','Vastab kümnele'],['tunnistus','Saab tunnistuse']]).'<div class="act95"><a class="btn95 primary" href="?v=eksam&amp;osa=kysimused">Vaata küsimused üle</a></div>';
    else $o.='<p class="empty">Eksam pole veel avatud. Omanik kinnitab küsimused.</p>';
    if($R){$o.='<ul class="ls95 rs43">';foreach($R as $id=>$x)$o.='<li><a href="?v=eksam&amp;r='.$id.'"><span class="n95"><b>'.$e($x['n']).'</b><small>'.$e(($c['nameOf'])($x['p'])).' · '.ppfr_exam_date($x['at']).'</small></span><strong class="'.($x['ok']?'':'no43').'">'.$x['s'].' / '.PPFR_EXAM_N.'</strong></a></li>';$o.='</ul>';}
    return $o.'</section>';
}
