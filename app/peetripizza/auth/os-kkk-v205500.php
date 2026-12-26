<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.55 (owner 26.12, item 195) — «Korduvad küsimused»: one public page in three languages (kkk.php), fewer calls to the kitchen.
 * The drafts below come from the public pages of the two sites (kasutustingimused, püsisoodustused) and the rules of the bonus.
 * Nothing is public until the owner confirms the answer in Robinsoni OS → Kampaaniad → Küsimused: only the confirmed words are shown.
 * private_data/os-kkk-v205500.json {key:{q:{et,ru,en},a:{et,ru,en},ok,at}}. No customer data.
 */
const PP205500_FILE='os-kkk-v205500.json';
const PP205500_L=['et'=>'Eesti','ru'=>'Vene','en'=>'Inglise'];
const PP205500_T=['et'=>['Korduvad küsimused','Ei leidnud vastust? Helista meile.','Menüü','Vastuseid veel pole.','Ei leidnud vastust? Vaata kodulehte.'],
    'ru'=>['Частые вопросы','Не нашёл ответа? Позвони нам.','Меню','Ответов пока нет.','Не нашёл ответа? Посмотри на сайте.'],
    'en'=>['Common questions','No answer here? Call us.','Menu','No answers yet.','No answer here? See the website.']];
/** key => [question and answer per language, what the owner has to look at, only this brand or ''] */
const PP205500_Q=[
 'gluteen'=>[['et'=>['Kas saab gluteenivaba pitsat?','Jah, igas pitseerias. Gluteenivaba põhi on suurel pitsal, vali see tellimisel. Köögis on ka tavaline jahu, seetõttu ei saa me lubada, et pitsas pole gluteeni üldse. Kui sul on tsöliaakia, räägi enne köögiga.'],
    'ru'=>['Есть ли пицца без глютена?','Да, в каждой пиццерии. Безглютеновая основа есть у большой пиццы, выбери её при заказе. На кухне есть и обычная мука, поэтому мы не можем обещать, что глютена нет совсем. Если у тебя целиакия, сначала поговори с кухней.'],
    'en'=>['Do you have gluten-free pizza?','Yes, in every pizzeria. The large pizza can have a gluten-free base, choose it when you order. There is regular flour in the kitchen too, so we can not promise a pizza with no gluten at all. If you have coeliac disease, talk to the kitchen first.']],
    'Gluteenivaba põhi on igas pitseerias (omanik, 26.12).',''],
 'allergeen'=>[['et'=>['Kust näen allergeene?','Allergeenide tabel on kodulehel. Kui sul on allergia, ütle see köögile enne tellimist.'],
    'ru'=>['Где посмотреть аллергены?','Таблица аллергенов есть на сайте. Если у тебя аллергия, скажи об этом кухне до заказа.'],
    'en'=>['Where can I see the allergens?','There is an allergen table on the website. If you have an allergy, tell the kitchen before you order.']],'Allikas: koduleht, allergeenid.pdf',''],
 'boonus'=>[['et'=>['Kuidas saan tasuta pitsa?','Liitu kodulehel lojaalsusprogrammiga. Suur pitsa annab 1 lõigu, väike pool lõiku. 10 lõiku on üks tasuta pitsa. Lõike saab koguda ja kasutada kõigis Peetri Pizza pitseeriates.'],
    'ru'=>['Как получить бесплатную пиццу?','Вступи в программу лояльности на сайте. Большая пицца даёт 1 кусок, маленькая половину. 10 кусков это одна бесплатная пицца. Собирать и тратить куски можно во всех пиццериях Peetri Pizza.'],
    'en'=>['How do I get a free pizza?','Join the loyalty programme on the website. A large pizza gives 1 slice, a small one half a slice. 10 slices make one free pizza. You can collect and use slices in every Peetri Pizza.']],'Ainult Peetri Pizza. Kõik Peetri pitseeriad on programmis (omanik, 26.12).','peetri'],
 'makse'=>[['et'=>['Kuidas saan maksta?','Kui tuled ise järele, saad maksta kodulehel või pitseerias kohapeal. Kulleriga tellimuse eest makstakse kodulehel ette. Kodulehel lisandub teenustasu 0,39 €.'],
    'ru'=>['Как можно заплатить?','Если забираешь сам, плати на сайте или на месте в пиццерии. Заказ с курьером оплачивается на сайте заранее. На сайте добавляется сервисный сбор 0,39 €.'],
    'en'=>['How can I pay?','If you pick it up yourself, pay on the website or at the pizzeria. An order with a courier is paid on the website in advance. The website adds a service fee of 0.39 €.']],'Allikas: kodulehe kasutustingimused. Kui teenustasu muutub, muuda ka siin.',''],
 'kuller'=>[['et'=>['Kas toote pitsa koju?','Kirjuta kodulehel oma aadress ja näed, kas kuller sinna sõidab. Kaugus oleneb pitseeriast. Kuller ootab sind kuni 8 minutit.'],
    'ru'=>['Привозите ли пиццу домой?','Введи на сайте свой адрес и увидишь, ездит ли туда курьер. Расстояние зависит от пиццерии. Курьер ждёт тебя до 8 минут.'],
    'en'=>['Do you deliver?','Enter your address on the website to see if a courier goes there. The distance depends on the pizzeria. The courier waits for you for up to 8 minutes.']],'Allikas: kodulehe kasutustingimused.',''],
 'ette'=>[['et'=>['Kas saab ette tellida?','Jah. Vali kodulehel kellaaeg, millal pitsat soovid. Hoiame valmis tellimust 60 minutit. Tule järele enne pitseeria sulgemist.'],
    'ru'=>['Можно ли заказать заранее?','Да. Выбери на сайте время, к которому нужна пицца. Готовый заказ мы держим 60 минут. Забери его до закрытия пиццерии.'],
    'en'=>['Can I order in advance?','Yes. Choose on the website when you want your pizza. We keep a ready order for 60 minutes. Pick it up before the pizzeria closes.']],'Allikas: kodulehe kasutustingimused.',''],
 'muuda'=>[['et'=>['Kas saan tellimust muuta või tühistada?','Kodulehel seda teha ei saa. Helista kohe pitseeriasse. Kui pitsat pole veel tegema hakatud, saab tellimuse kokkuleppel tühistada. Kodulehel makstud raha tuleb tagasi 7 tööpäeva jooksul.'],
    'ru'=>['Можно ли изменить или отменить заказ?','На сайте этого сделать нельзя. Сразу позвони в пиццерию. Если пиццу ещё не начали делать, заказ можно отменить по договорённости. Деньги, оплаченные на сайте, вернутся в течение 7 рабочих дней.'],
    'en'=>['Can I change or cancel my order?','Not on the website. Call the pizzeria right away. If they have not started on your pizza yet, the order can be cancelled by agreement. Money paid on the website is returned within 7 working days.']],'Allikas: kodulehe kasutustingimused.',''],
 'soodus'=>[['et'=>['Millised soodustused teil on?','Sünnipäevanädalal on kolme pitsa ostul neljas tasuta, võta kaasa isikut tõendav dokument. ISIC- või ITIC-kaardiga on üks pitsa 15% soodsam. Need kehtivad ainult pitseerias kohapeal, korraga üks soodustus.'],
    'ru'=>['Какие у вас скидки?','В неделю дня рождения при покупке трёх пицц четвёртая бесплатно, возьми с собой документ. С картой ISIC или ITIC одна пицца на 15% дешевле. Это действует только на месте в пиццерии, одна скидка за раз.'],
    'en'=>['What discounts do you have?','In your birthday week, buy three pizzas and the fourth is free, bring an ID. With an ISIC or ITIC card one pizza is 15% cheaper. This is only at the pizzeria itself, one discount at a time.']],'Allikas: kodulehe püsisoodustused.','']];

function pp205500_e(string $x): string {return htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
/** Every question with the owner's words where there are any: key => ['q','a','ok','note','br']. */
function pp205500_all(): array {
    $j=pp1881m_read(PP205500_FILE);$o=[];
    foreach(PP205500_Q as $k=>[$t,$note,$br]){$s=(array)($j[$k]??[]);$q=[];$a=[];
        foreach(PP205500_L as $l=>$_){$q[$l]=(string)($s['q'][$l]??$t[$l][0]);$a[$l]=(string)($s['a'][$l]??$t[$l][1]);}
        $o[$k]=['q'=>$q,'a'=>$a,'ok'=>!empty($s['ok']),'note'=>$note,'br'=>$br];}
    return $o;
}
/** What a guest of this brand sees: only the confirmed ones. */
function pp205500_public(string $br): array {return array_filter(pp205500_all(),static fn($x)=>$x['ok']&&in_array($x['br'],['',$br],true));}
/** Owner: do = ok (save and show), peida (hide, words stay), koik (confirm all that are not shown yet). Returns the query to go back to. */
function pp205500_post(array $p,int $now): string {
    $do=$p['do']??'';$k=is_string($p['k']??null)?$p['k']:'';$ok=false;$all=pp205500_all();
    $put=static fn(string $k,array $q,array $a,bool $on):bool=>pp19950_update(PP205500_FILE,static function(array $j)use($k,$q,$a,$on,$now):array{$j[$k]=['q'=>$q,'a'=>$a,'ok'=>$on?1:0,'at'=>$now];return $j;});
    if($do==='koik'){$ok=true;foreach($all as $x=>$r)if(!$r['ok'])$ok=$put($x,$r['q'],$r['a'],true)&&$ok;$k='';}
    elseif(isset($all[$k])&&$do==='peida')$ok=$put($k,$all[$k]['q'],$all[$k]['a'],false);
    elseif(isset($all[$k])&&$do==='ok'){
        $q=[];$a=[];$ok=true;foreach(PP205500_L as $l=>$_)foreach([['q',120],['a',700]] as [$f,$max]){
            $v=is_string($p[$f][$l]??null)&&mb_check_encoding($p[$f][$l],'UTF-8')?trim((string)preg_replace(['/\r\n?/','/[^\P{C}\n]+/u','/\n{3,}/'],["\n",'',"\n\n"],$p[$f][$l])):'';
            if($v===''||mb_strlen($v,'UTF-8')>$max)$ok=false;${$f}[$l]=$v;}
        $ok=$ok&&$put($k,$q,$a,true);}
    else $k='';
    return 'v=kkk&ok='.($ok?'1':'0').($k!==''?'&k='.$k.'#k-'.$k:'');
}
function pp205500_page(string $csrf,array $get): string {
    $e='pp205500_e';$A=pp205500_all();$n=count(array_filter($A,static fn($x)=>$x['ok']));$ok=$get['ok']??'';$open=is_string($get['k']??null)?$get['k']:'';
    $h='<form method="post"><input type="hidden" name="csrf" value="'.$e($csrf).'"><input type="hidden" name="action" value="kk-save">';
    $o='<section class="panel wide kk53"><header><h2>Korduvad küsimused</h2></header><p class="n53">'.$n.' / '.count($A).' kinnitatud</p>';
    if($ok==='1')$o.='<div class="msg ok" role="status">Salvestatud.</div>';elseif($ok==='0')$o.='<div class="msg bad" role="alert">Ei salvestunud. Küsimus ja vastus peavad olema kõigis kolmes keeles.</div>';
    $o.='<p class="hint30">Klient näeb ainult kinnitatud vastuseid. Link tekib ise lauamenüüsse ja tellimuse lehele.</p>';
    if($n)$o.='<p class="v53"><a href="../kkk.php?b=peetri&amp;l=et" target="_blank" rel="noopener">Vaata: Peetri Pizza</a><a href="../kkk.php?b=pappa&amp;l=et" target="_blank" rel="noopener">Vaata: Pappa Pizza</a></p>';
    $L87=[];foreach($A as $k=>$x){
        $r87='<details id="k-'.$k.'"'.($open===$k?' open':'').'><summary>'.pp207600_ico((string)$k).'<b>'.$e($x['q']['et']).'</b></summary>'.$h.'<input type="hidden" name="k" value="'.$k.'"><p class="hint30">'.$e($x['note']).'</p>';
        foreach(PP205500_L as $l=>$name)$r87.='<fieldset><legend>'.$name.'</legend><label>Küsimus<input type="text" lang="'.$l.'" name="q['.$l.']" value="'.$e($x['q'][$l]).'" maxlength="120" required></label><label>Vastus<textarea lang="'.$l.'" name="a['.$l.']" rows="8" maxlength="700" required>'.$e($x['a'][$l]).'</textarea></label></fieldset>';
        $r87.='<div class="b53"><button type="submit" name="do" value="ok" class="btn30">'.($x['ok']?'Salvesta':'Kinnita').'</button>'.($x['ok']?'<button type="submit" name="do" value="peida" class="sec32" formnovalidate>Peida</button>':'').'</div></form></details>';$L87[]=[$x['ok'],$r87];}
    $o.=pp208700_split($L87,'Ootab kinnitust','Klient näeb');
    if($n<count($A))$o.=$h.'<button type="submit" name="do" value="koik" class="sec32 all53">Kinnita kõik ülejäänud ('.(count($A)-$n).')</button></form>';
    return $o.'</section>';
}
