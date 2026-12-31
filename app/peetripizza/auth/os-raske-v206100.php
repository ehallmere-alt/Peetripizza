<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.61 (owner 26.12, item 238) — «Raske olukord»: five short cards for the kitchen (raske.php, ☰ → Raske olukord).
 * «Правила утверждаешь ты»: the texts below are drafts. The kitchen sees a card only after the owner has read it and pressed «Kinnita» in
 * Robinsoni OS → Seaded → Raske olukord. What the drafts can not know (free of charge? what to give? after how many minutes?) is asked in the note, never made up.
 * private_data/os-raske-v206100.json {key:{h:{et,ru,en},s:{et,ru,en: one step per line},ok,at}}. No customer data.
 */
const PP206100_MENU=false; // v20.87 owner 27.12: the row in ☰ is hidden for now; the same switch stands in dashboard.php, which does not load this file
const PP206100_FILE='os-raske-v206100.json';
const PP206100_L=['et'=>'Eesti','ru'=>'Vene','en'=>'Inglise'];
const PP206100_MAX=6; // steps on one card: five cards have to fit on one A4
/** key => [per language: name, steps], what the owner has to decide */
const PP206100_K=[
 'segi'=>[['et'=>['Tellimus läks segi',['Vabanda ja küsi, mis on valesti. Ära vaidle.','Vaata tahvlist, mida klient tellis: Valmis · üle antud.','Kui viga on meie, tee õige pitsa kohe, enne teisi.','Ütle, mitu minutit läheb.','Raha tagastamise otsustab juhataja.']],
    'ru'=>['Заказ перепутали',['Извинись и спроси, что не так. Не спорь.','Посмотри на планшете, что заказал клиент: Valmis · üle antud.','Если ошиблись мы, сделай правильную пиццу сразу, раньше остальных.','Скажи, сколько минут ждать.','Возврат денег решает руководитель.']],
    'en'=>['The order was mixed up',['Say sorry and ask what is wrong. Do not argue.','Check on the tablet what was ordered: Valmis · üle antud.','If the mistake is ours, make the right pizza at once, before the others.','Say how many minutes it takes.','The manager decides about money back.']]],
    'Otsusta: kas õige pitsa on alati tasuta ja kas vale pitsa jääb kliendile?'],
 'ootab'=>[['et'=>['Klient ootab kaua',['Räägi temaga ise, enne kui ta küsima tuleb.','Vaata tahvlist, kus tema tellimus on, ja ütle aus aeg minutites.','Kui läheb veel kauem, ütle seda kohe.','Kui köök ei jõua järele, pane üleval pikem Ooteaeg. Siis teavad järgmised tellijad.']],
    'ru'=>['Гость долго ждёт',['Подойди первым, не жди, пока он спросит.','Посмотри на планшете, где его заказ, и честно скажи, сколько минут осталось.','Если выйдет ещё дольше, скажи об этом сразу.','Если кухня не успевает, поставь сверху Ooteaeg побольше. Тогда следующие заказчики знают.']],
    'en'=>['A guest waits too long',['Talk to them first, before they come to ask.','Check the order on the tablet and say honestly how many minutes are left.','If it takes even longer, say so at once.','If the kitchen can not keep up, set a longer Ooteaeg at the top. Then the next customers know.']]],
    'Otsusta: kas ja mida ootajale pakkuda? Kui midagi, kirjuta see sammuna juurde.'],
 'kukkus'=>[['et'=>['Pitsa kukkus maha',['Maha kukkunud pitsat ei anta kellelegi. Viska see ära.','Tee sama pitsa kohe uuesti, enne teisi.','Ütle kliendile või kullerile, mitu minutit läheb.','Korista põrand kohe, et keegi ei libiseks. Pese käed.']],
    'ru'=>['Пицца упала',['Упавшую пиццу никому не отдаём. Выбрось её.','Сразу сделай такую же заново, раньше остальных.','Скажи гостю или курьеру, сколько минут ждать.','Сразу убери пол, чтобы никто не поскользнулся. Вымой руки.']],
    'en'=>['A pizza fell on the floor',['A pizza from the floor is not given to anyone. Throw it away.','Make the same pizza again at once, before the others.','Tell the guest or the courier how many minutes it takes.','Clean the floor right away so nobody slips. Wash your hands.']]],
    'Otsusta: kas maha kukkunud pitsa tuleb kuhugi üles kirjutada?'],
 'kuller'=>[['et'=>['Kuller ei tule',['Vaata kaardilt, kas seal on kulleri aeg. Võib-olla on ta teel.','Hoia pitsa karbis ja soojas.','Ära kutsu teist Wolti kullerit ise: muidu võib tulla kaks.','Kui kuller hilineb, helista kliendile ja ütle ausalt. Number on kaardil.','Kui kullerit ikka pole, helista juhatajale.']],
    'ru'=>['Курьер не едет',['Посмотри на карточке, есть ли там время курьера. Возможно, он в пути.','Держи пиццу в коробке и в тепле.','Не вызывай второго курьера Wolt сам: могут приехать двое.','Если курьер опаздывает, позвони клиенту и честно скажи. Номер на карточке.','Если курьера всё нет, позвони руководителю.']],
    'en'=>['The courier does not come',['Check the card for the time of the courier. They may be on the way.','Keep the pizza in its box and warm.','Do not call a second Wolt courier yourself: two may come.','If the courier is late, call the customer and be honest. The number is on the card.','If there is still no courier, call the manager.']]],
    'Otsusta: mitme minuti pärast helistada kliendile ja millal tehakse uus pitsa?'],
 'allergia'=>[['et'=>['Kliendil on allergia',['Küsi täpselt, mida ta süüa ei tohi.','Vaata allergeenide tabelit. Ära vasta peast.','Kui sa pole kindel, ütle „ma ei tea”. Ära luba midagi.','Köögis on jahu, juust ja muu: ütle, et jälgi võib olla igas pitsas.','Pese käed, võta puhas laud ja puhas nuga.','Kui kliendil hakkab halb, helista kohe 112.']],
    'ru'=>['У гостя аллергия',['Спроси точно, что ему нельзя есть.','Посмотри в таблицу аллергенов. Не отвечай по памяти.','Если не уверен, скажи «я не знаю». Ничего не обещай.','На кухне есть мука, сыр и другое: скажи, что следы могут быть в любой пицце.','Вымой руки, возьми чистую доску и чистый нож.','Если гостю стало плохо, сразу звони 112.']],
    'en'=>['A guest has an allergy',['Ask exactly what they must not eat.','Look at the allergen table. Do not answer from memory.','If you are not sure, say “I do not know”. Promise nothing.','There is flour, cheese and more in the kitchen: say that any pizza may have traces.','Wash your hands, take a clean board and a clean knife.','If the guest feels unwell, call 112 at once.']]],
    'Vaata eriti hoolega: vale vastus võib olla ohtlik. Kas köögil on allergeenide tabel käepärast?'],
];
function pp206100_e(string $x): string {return htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
/** Every card with the owner's words where there are any: key => ['h'=>[l=>name],'s'=>[l=>[steps]],'ok','note']. */
function pp206100_all(): array {
    $j=pp1881m_read(PP206100_FILE);$o=[];
    foreach(PP206100_K as $k=>[$t,$note]){$x=(array)($j[$k]??[]);$h=[];$s=[];
        foreach(PP206100_L as $l=>$_){$h[$l]=(string)($x['h'][$l]??$t[$l][0]);$s[$l]=isset($x['s'][$l])?explode("\n",(string)$x['s'][$l]):$t[$l][1];}
        $o[$k]=['h'=>$h,'s'=>$s,'ok'=>!empty($x['ok']),'note'=>$note];}
    return $o;
}
/** What the kitchen sees. */
function pp206100_public(): array {return array_filter(pp206100_all(),static fn($x)=>$x['ok']);}
/** Owner: do = ok (save and show) or peida (hide, the words stay). One card at a time, so that nothing is confirmed unread. Returns the query to go back to. */
function pp206100_post(array $p,int $now): string {
    $do=$p['do']??'';$k=is_string($p['k']??null)?$p['k']:'';$all=pp206100_all();if(!isset($all[$k])||!in_array($do,['ok','peida'],true))return 'v=raske&ok=0';
    $h=$all[$k]['h'];$s=array_map(static fn($x)=>implode("\n",$x),$all[$k]['s']);$ok=true;
    if($do==='ok')foreach(PP206100_L as $l=>$_){
        $v=static fn(string $f):string=>is_string($p[$f][$l]??null)&&mb_check_encoding($p[$f][$l],'UTF-8')?(string)preg_replace(['/\r\n?/','/[^\P{C}\n]+/u'],["\n",''],$p[$f][$l]):'';
        $h[$l]=trim(str_replace("\n",' ',$v('h')));$L=array_values(array_filter(array_map('trim',explode("\n",$v('s'))),static fn($x)=>$x!==''));$s[$l]=implode("\n",$L);
        if($h[$l]===''||mb_strlen($h[$l],'UTF-8')>40||!$L||count($L)>PP206100_MAX||max(array_map(static fn($x)=>mb_strlen($x,'UTF-8'),$L))>140)$ok=false;}
    $ok=$ok&&pp19950_update(PP206100_FILE,static function(array $j)use($k,$h,$s,$do,$now):array{$j[$k]=['h'=>$h,'s'=>$s,'ok'=>$do==='ok'?1:0,'at'=>$now];return $j;});
    return 'v=raske&ok='.($ok?'1':'0').'&k='.$k.'#k-'.$k;
}
function pp206100_page(string $csrf,array $get): string {
    $e='pp206100_e';$A=pp206100_all();$n=count(array_filter($A,static fn($x)=>$x['ok']));$ok=$get['ok']??'';$open=is_string($get['k']??null)?$get['k']:'';
    $o='<p class="st19-backlink">'.pp19980_back('?v=pitseeriad','Seaded').'</p><section class="panel wide kk53 ra61"><header class="hd61"><h2>Raske olukord</h2></header><p class="n53">'.$n.' / '.count($A).' kinnitatud</p>';
    if($ok==='1')$o.='<div class="msg ok" role="status">Salvestatud.</div>';elseif($ok==='0')$o.='<div class="msg bad" role="alert">Ei salvestunud. Kõigis kolmes keeles peab olema pealkiri ja 1–'.PP206100_MAX.' sammu, samm kuni 140 tähte.</div>';
    $o.='<p class="hint30">Tekstid on mustand. '.(PP206100_MENU?'Köök näeb kaarti alles siis, kui oled selle kinnitanud: ☰ → Raske olukord.':'Köögi menüüst on see praegu peidetud.').'</p><p class="v53"><a href="?v=raske&amp;eel=1" target="_blank" rel="noopener">Vaata ja prindi A4</a></p>';
    $L87=[];foreach($A as $k=>$x){
        $r87='<details id="k-'.$k.'"'.($open===$k?' open':'').'><summary>'.pp208000_raske((string)$k).'<b>'.$e($x['h']['et']).'</b></summary><form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="ra-save"><input type="hidden" name="k" value="'.$k.'"><p class="q61">'.$e($x['note']).'</p>';
        foreach(PP206100_L as $l=>$name)$r87.='<fieldset><legend>'.$name.'</legend><label>Pealkiri<input type="text" lang="'.$l.'" name="h['.$l.']" value="'.$e($x['h'][$l]).'" maxlength="40" required></label><label>Sammud, iga samm uuel real<textarea lang="'.$l.'" name="s['.$l.']" rows="12" maxlength="860" required>'.$e(implode("\n",$x['s'][$l])).'</textarea></label></fieldset>';
        $r87.='<div class="b53"><button type="submit" name="do" value="ok" class="btn30">'.($x['ok']?'Salvesta':'Kinnita').'</button>'.($x['ok']?'<button type="submit" name="do" value="peida" class="sec32" formnovalidate>'.(PP206100_MENU?'Peida köögist':'Võta kinnitus tagasi').'</button>':'').'</div></form></details>';$L87[]=[$x['ok'],$r87];}
    $o.=pp208700_split($L87,'Ootab kinnitust',PP206100_MENU?'Köök näeb':'Kinnitatud');
    return $o.'</section>';
}
