<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.6 — Robinsoni OS, owner 24.12 «Демо данные добавь где пусто» and «Заглушки».
 * An empty section shows a sample of how it will look. The sample is only drawn: nothing is written to private_data, so it
 * cannot reach revenue, invoices, the Monday letter, posters, the kitchen or the sites. Every page draws it only in the
 * place of its «empty» text, so it is gone the moment real data is there. Marked «Näidis», cannot be tapped, not printed.
 * Only the owner sees it; one button in Seaded → Andmed hides all of them (private_data/os-naidis-v20600.json).
 * Good-news empties («no bad ratings», «nothing refused») get no sample: made-up trouble would only scare.
 */
const PP20600_FILE='os-naidis-v20600.json';

function pp20600_on(): bool {
    static $on=null;
    return $on??=pp1847_owner_ok()&&empty(pp1881m_read(PP20600_FILE)['off']);
}
function pp20600_set(bool $on): bool {return pp1881m_write(PP20600_FILE,['off'=>$on?0:1]);}

/** True when these pizzerias have never had this kind of data (not only in the chosen period). */
function pp20600_never(string $what,array $ids): bool {
    if(!pp20600_on())return false;
    $a='2000-01-01';$b='2999-01-01';
    foreach($ids as $id){$id=(int)$id;
        $has=match($what){
            'pay'=>(bool)pp19480_sum($id,$a,$b)[0],
            'bonus'=>array_sum(pp19410_sum($id,$a,$b))>0,
            'dough'=>pp1941_total($id,$a,$b)>0||pp19180_vanni_period($id,$a,$b)>0,
            'stars'=>pp1861_stars(array_values(pp1861_ratings($id)),$a,$b)!==null,
            default=>true};
        if($has)return false;}
    return true;
}

/** Sample for one empty section ('' when hidden, for a Juhataja or an unknown name). */
function pp20600_stub(string $k): string {
    if(!pp20600_on())return '';
    $b=pp20600_body($k);
    return $b===''?'':'<div class="nd206 nd206-'.$k.'"><p class="nd206h"><em>Näidis</em> Kaob ise, kui tulevad päris andmed.</p><div class="nd206b" inert>'.$b.'</div></div>';
}

function pp20600_body(string $k): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES);
    $day=static fn(int $n):string=>(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->modify(($n<0?'':'+').$n.' days')->format('j.n');
    // [name, small line, value on the right]
    $rows=static function(array $R)use($e):string{$o='<ul class="nl206">';foreach($R as $r){[$n,$s,$v]=$r;$o.='<li>'.(isset($r[3])?pp209400_ico($r[3]):'').'<span><b>'.$e($n).'</b><small>'.$e($s).'</small></span>'.($v!==''?'<strong>'.$e($v).'</strong>':'').'</li>';}return $o.'</ul>';};
    // [name, percent, value]
    $bars=static function(array $R)use($e):string{$o='<ul class="nb206">';foreach($R as [$n,$p,$v])$o.='<li><span>'.$e($n).'</span>'.pp1861_hbar((float)$p).'<b>'.$e($v).'</b></li>';return $o.'</ul>';};
    $pics=static function(array $R)use($e):string{$o='<ul class="np206">';foreach($R as [$im,$n,$s])$o.='<li><img src="../assets/demo-v19320/'.$im.'.jpg" alt="" loading="lazy"><b>'.$e($n).'</b><small>'.$e($s).'</small></li>';return $o.'</ul>';};
    $table=static function(array $H,array $R)use($e):string{$o='<div class="tw96"><table class="oh96"><thead><tr>';foreach($H as $h)$o.='<th>'.$e($h).'</th>';$o.='</tr></thead><tbody>';
        foreach($R as $r){$o.='<tr><th scope="row">'.$e((string)array_shift($r)).'</th>';foreach($r as $c)$o.='<td>'.$e($c).'</td>';$o.='</tr>';}return $o.'</tbody></table></div>';};
    switch($k){
        case 'kampaania':return $rows([['Suur pitsa 7,90 €',$day(-3).'–'.$day(11).' · 4 pitseeriat','käive ▲ 12%'],['Pitsa + jook',$day(7).'–'.$day(21).' · 2 pitseeriat','tulemas']]);
        case 'reklaam':return '<div class="nx206">'.$e("Suur pitsa 7,90 €\nKõik suured õhukesed pitsad E–R kell 11–15.\n\n".$day(-3).'–'.$day(11)."\nTelli kodulehelt või tule kohale.").'</div><p class="nt206"><span>Kopeeri tekst</span><span>Plakat A4 + QR</span><span>Video</span></p>';
        case 'omahind':return $table(['Pitsa','Väike','Suur'],[['Margherita','1,35 €','2,05 €'],['Pepperoni','1,62 €','2,48 €'],['Kana Pesto','1,98 €','3,10 €']]);
        case 'arved':return $rows([['Näidis 1 OÜ','5% käibest · käive 18 400 €','920 €'],['Näidis 2 OÜ','5% käibest · käive 12 600 €','630 €']]);
        case 'teade':return '<div class="nx206">'.$e('„Täna jalapeñot pole, pakkuge paprikat”').'</div>'.$rows([['Näidis 1','nähtud '.$day(0).' 10:12','✓'],['Näidis 2','veel mitte','']]);
        case 'ulesanne':return $rows([['Pese ahi läbi','Näidis 1 · tehtud, Mari','✓'],['Kontrolli külmiku temperatuuri','Näidis 2 · tähtaeg '.$day(1),'ootab']]);
        case 'juhataja':return $rows([['Juhataja nimi','Näeb: Näidis 1, Näidis 2 · viimati täna 09:40','']]);
        case 'kontakt':return $rows([['Omanik','Kui köögis on suur mure','+372 …'],['Taigna tarnija','Kui tainas ei tulnud','+372 …'],['Printer / IT','Kui tšekk ei prindi','+372 …']]);
        case 'tainas':return $bars([['Näidis 1',100,'24 vanni'],['Näidis 2',67,'16 vanni'],['Näidis 3',42,'10 vanni']]);
        case 'tainaspitsa':return $bars([['Näidis 1',94,'14,1 / vann'],['Näidis 2',88,'13,2 / vann']]);
        case 'makse':return $bars([['Pangalink',58,'58%'],['Kaart',31,'31%'],['Sularaha',11,'11%']]);
        case 'boonus':return $rows([['Näidis 1','lõiked 38 korda · 6 tasuta pitsat','+142 lõiku'],['Näidis 2','lõiked 21 korda · 3 tasuta pitsat','+80 lõiku']]);
        case 'hinded':return $bars([['5 ★',100,'41'],['4 ★',34,'14'],['3 ★',10,'4'],['2 ★',5,'2'],['1 ★',2,'1']]);
        case 'lisandid':return $bars([['+ Juust',100,'86'],['+ Pepperoni',64,'55'],['+ Jalapeño',41,'35'],['− Sibul',30,'26']]);
        case 'kaebus':return $rows([['Pitsa oli külm','Uus · Näidis 1 · vastata 2 päeva jooksul',$day(0)],['Vale pitsa karbis','Vastatud · Näidis 2',$day(-2)]]);
        case 'koolitus':return $pics([['tainas','Taina venitamine','5 läbinud'],['hugieen','Hügieen köögis','4 läbinud'],['tahvel','Tellimus tahvlis','6 läbinud']]);
        case 'pakkumised':return $pics([['liha','Lihatarnija: −10%','Kehtib kuni '.$day(30)],['joogid','Joogid: 2 kasti + 1 tasuta','Kehtib kuni '.$day(40)],['jaatis','Jäätise talvehinnad','Kehtib kuni '.$day(60)]]);
        case 'partnerid':return $rows([['Lihatarnija','Pepperoni, sink, kebabiliha','','liha'],['Joogitarnija','Pudelid ja külmik','','jook'],['Karbid','Pitsakarbid 30, 40 ja 50 cm','','karp']]);
        case 'lepingud':return $rows([['Näidis 1','5% käibest','Kehtib veel 13 kuud'],['Näidis 2','5% käibest','Lõpeb 45 päeva pärast']]);
        case 'votjad':return $rows([['Näidis 1 OÜ','2 pitseeriat · leping kuni '.$day(400),'Korras'],['Näidis 2 OÜ','1 pitseeria · leping lõpeb '.$day(20),'1 ootab']]);
        case 'teekond':return $rows([['Näidis 1','Kohtumine · '.$day(5),'2 / 5'],['Näidis 2','Leping · '.$day(12),'3 / 5']]);
        case 'uus':return $rows([['Uus pitseeria','Avamine '.$day(35).' · järgmine: Tahvel kööki','6 / 14']]);
    }
    return '';
}

/** Seaded → Andmed: the one button for all samples. */
function pp20600_row(string $csrf): string {
    $on=pp20600_on();
    return '<li><span><b>Tühjad kohad</b><small>'.($on?'Näidis on näha seal, kus andmeid veel pole':'Peidetud').'</small></span><form method="post"><input type="hidden" name="csrf" value="'.htmlspecialchars($csrf,ENT_QUOTES).'">'
        .'<input type="hidden" name="action" value="nd206"><input type="hidden" name="on" value="'.($on?'0':'1').'"><button type="submit">'.($on?'Peida':'Näita').'</button></form></li>';
}
