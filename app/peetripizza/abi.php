<?php
declare(strict_types=1);
/* v18.47 owner pack item 6: «Короткая страница „Если что-то сломалось“: 5 шагов для повара (нет интернета, не печатает, завис планшет)».
   One screen, one A4 page. Estonian, Russian, English (?lang=et|ru|en). Button names stay in Estonian, as on the screen.
   v20.23 owner 24.12 «что делать, если что-то сломалось»: eight cards by the words the kitchen really shows since 19.64
   (red dot, «Tellimusi ei uuendata», «Tšekk ootab», «EI SALVESTUNUD», «Heli on vaigistatud», «Sessioon aegus»); Pappa in red.
   No login needed (it must open when the app does not), no data, nothing is sent. Opened from Seaded, the login page and the grey printer bar. */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
$lang=(string)($_GET['lang']??'');
if(!in_array($lang,['et','ru','en'],true))$lang='et';
// v19.48: logo in the header. Pappa only if the tablet already has a kitchen session (as juhend.php); never blocks the page.
// v20.23: or from the Pappa login page (?brand=pappa), like juhend.php.
$pp19480_pappa=($_GET['brand']??'')==='pappa';
if(!$pp19480_pappa&&isset($_COOKIE['PEETRI_STAFF'])){try{require_once __DIR__.'/auth/bootstrap.php';pp_start();$pp19480_pid=(int)($_SESSION['pp_pizzeria']['id']??0);session_write_close();
    $pp19480_pappa=$pp19480_pid>0&&function_exists('pp1848_brand')&&pp1848_brand($pp19480_pid)==='pappa';}catch(Throwable $x){$pp19480_pappa=false;}}
$T=[
 'et'=>[
  'title'=>'Kui midagi ei tööta',
  'lead'=>'Leia oma mure ja tee järjest. Tellimused on serveris alles, midagi ei kao.',
  'back'=>'← Tellimused','print'=>'Prindi A4',
  'steps'=>[
   ['net','Uusi tellimusi ei tule','Täpp logol on punane või üleval on „Tellimusi ei uuendata”.',[
     'Kas tahvli Wi-Fi on ühendatud? Vajuta <b>Proovi uuesti</b> ja oota üks minut.',
     'Täpp on roheline, aga vaikne? Kui üleval on <b>Kodulehel KINNI</b>, helista omanikule: tema avab.',
     'Täpp on hall ja näed näidistellimusi? Vajuta logole. Sama lüliti: <b>Seaded → Köök → Päris tellimused (LIVE)</b>.',
     'Ikka ei tule: vaata tellimusi Peetri paneelist ja tee pitsad. Märgi tahvlis hiljem.']],
   ['printer','Tšekk ei tule printerist','Kaardil on „Tšekk ootab” või „Tšekk printimata” või üleval hall riba „Köögi printer ei vasta”.',[
     'Köögi arvuti sees ja rakendus seal lahti?',
     'Printeri tuli põleb? Paber sees? USB-kaabel kinni?',
     'Vajuta kaardil <b>Prindi uuesti</b> või printeri nuppu.',
     'Seni tee pitsa ekraanilt: kaardil on kõik sama.']],
   ['save','Nupp ei salvesta','Ekraanil on „EI SALVESTUNUD” või „Peetri kodulehele ei läinud”.',[
     '<b>EI SALVESTUNUD</b>: kontrolli internetti ja vajuta nuppu uuesti. „Leht on vana”: sulge rakendus ja ava uuesti.',
     '<b>Ühendus katkes</b>: oota 10 sekundit. Kui tellimus edasi ei liikunud, vajuta uuesti.',
     '<b>Peetri kodulehele ei läinud</b>: tee sama samm kohe Peetri paneelis.',
     '<b>Wolt ei andnud kullerit</b>: võta tellimus vastu Peetri paneelis.']],
   ['sound','Heli ei kosta','Uus tellimus tuleb vaikselt või ekraanil on „Heli on vaigistatud”.',[
     'Puuduta seda riba: <b>Lülita heli sisse</b>.',
     'Keera tahvli helitugevus üles.',
     '<b>Seaded → Heli → Proovi heli</b>.']],
   ['login','Tahvel küsib parooli','Punane riba „Sessioon aegus” või avanes sisselogimine.',[
     'Vajuta <b>Logi sisse</b>, vali oma pitseeria, sisesta parool.',
     'Sinu pitseeriat pole nimekirjas? Vali vormi kohal õige bränd: Peetri või Pappa.',
     '<b>Jäta see seade meelde</b> peab olema sees. Siis logib tahvel edaspidi ise.',
     'Vale parool? Ära proovi palju kordi, helista omanikule.']],
   ['frozen','Tahvel on kinni','Nupud ei reageeri või pilt ei muutu.',[
     'Sulge rakendus täiesti ja ava uuesti.',
     'Ei aita: taaskäivita tahvel. Sisselogimine jääb meelde.',
     'Tume ekraan kellaga on öörežiim: puuduta seda.',
     '„Uus versioon on paigaldatud” ei ole viga: leht uueneb ise.']],
   ['dough','Tainas või boonused','Tainas jäi saatmata või kaamera ei avane.',[
     'Tainas: <b>✓ Saadetud</b> ei tulnud? Vaata Peetri paneelist, kas tellimus on seal. Kui pole, telli seal.',
     'Tellida saab E, K, R. Jahutatud tainast kuni 15:05. Pühal küsi üle, kas saab.',
     'Boonused: vajuta <b>QR pildilt</b> ja pildista kliendi QR.']],
   ['call','Ikka ei tööta','Ükski samm ei aidanud.',[
     'Helista. Numbrid: <b>☰ → Seaded → Halduskeskus → Kellele helistada</b>.',
     'Ütle, mis ekraanil on kirjas ja mis kell see juhtus.',
     'Kui saad, tee ekraanist pilt.']],
  ],
  'foot'=>'See leht ei muuda midagi. Prindi see ja pane köögis seinale: ilma internetita leht ei avane.'],
 'ru'=>[
  'title'=>'Если что-то не работает',
  'lead'=>'Найди свою проблему и делай по порядку. Заказы хранятся на сервере, ничего не пропадёт.',
  'back'=>'← Tellimused','print'=>'Печать A4',
  'steps'=>[
   ['net','Новые заказы не приходят','Точка на логотипе красная или сверху «Tellimusi ei uuendata».',[
     'Wi-Fi на планшете подключён? Нажми <b>Proovi uuesti</b> и подожди минуту.',
     'Точка зелёная, но тихо? Если сверху <b>Kodulehel KINNI</b>, позвони владельцу, открывает только он.',
     'Точка серая и видишь заказы-примеры? Нажми на логотип. Тот же выключатель: <b>Seaded → Köök → Päris tellimused (LIVE)</b>.',
     'Всё равно нет: смотри заказы в панели Peetri и готовь. Отметишь на планшете потом.']],
   ['printer','Чек не печатается','На карточке «Tšekk ootab», «Tšekk printimata» или сверху серая полоса «Köögi printer ei vasta».',[
     'Кухонный компьютер включён, приложение на нём открыто?',
     'Лампочка принтера горит? Бумага есть? USB-кабель на месте?',
     'Нажми на карточке <b>Prindi uuesti</b> или кнопку принтера.',
     'Пока готовь с экрана: на карточке всё то же самое.']],
   ['save','Кнопка не сохраняет','На экране «EI SALVESTUNUD» или «Peetri kodulehele ei läinud».',[
     '<b>EI SALVESTUNUD</b> (не сохранилось): проверь интернет и нажми кнопку ещё раз. «Leht on vana» (страница старая): закрой приложение и открой снова.',
     '<b>Ühendus katkes</b> (связь прервалась): подожди 10 секунд. Если заказ не перешёл дальше, нажми ещё раз.',
     '<b>Peetri kodulehele ei läinud</b> (на сайт не ушло): сразу сделай тот же шаг в панели Peetri.',
     '<b>Wolt ei andnud kullerit</b> (Wolt не дал курьера): прими заказ в панели Peetri.']],
   ['sound','Нет звука','Новый заказ приходит тихо или на экране «Heli on vaigistatud».',[
     'Нажми на эту полосу: <b>Lülita heli sisse</b>.',
     'Прибавь громкость на планшете.',
     '<b>Seaded → Heli → Proovi heli</b>.']],
   ['login','Планшет просит пароль','Красная полоса «Sessioon aegus» или открылась страница входа.',[
     'Нажми <b>Logi sisse</b>, выбери свою пиццерию, введи пароль.',
     'Своей пиццерии нет в списке? Выбери над формой нужный бренд: Peetri или Pappa.',
     'Галочка <b>Jäta see seade meelde</b> должна стоять. Тогда дальше планшет входит сам.',
     'Пароль не подходит? Не пробуй много раз, позвони владельцу.']],
   ['frozen','Планшет завис','Кнопки не нажимаются или экран не меняется.',[
     'Закрой приложение полностью и открой снова.',
     'Не помогло: перезагрузи планшет. Вход запомнится.',
     'Тёмный экран с часами это ночной режим: коснись его.',
     '«Uus versioon on paigaldatud» (новая версия) не ошибка: страница обновится сама.']],
   ['dough','Тесто или бонусы','Тесто не отправилось или камера не открывается.',[
     'Тесто: не появилось <b>✓ Saadetud</b>? Посмотри в панели Peetri, есть ли там заказ. Если нет, закажи там.',
     'Заказывать можно пн, ср, пт. Охлаждённое тесто до 15:05. В праздник уточни, принимают ли.',
     'Бонусы: нажми <b>QR pildilt</b> и сфотографируй QR клиента.']],
   ['call','Всё равно не работает','Ни один шаг не помог.',[
     'Позвони. Номера: <b>☰ → Seaded → Halduskeskus → Kellele helistada</b>.',
     'Скажи, что написано на экране и во сколько это случилось.',
     'Если можешь, сфотографируй экран.']],
  ],
  'foot'=>'Эта страница ничего не меняет. Распечатай её и повесь на кухне: без интернета страница не откроется.'],
 'en'=>[
  'title'=>'If something does not work',
  'lead'=>'Find your problem and go in order. Orders are kept on the server, nothing is lost.',
  'back'=>'← Tellimused','print'=>'Print A4',
  'steps'=>[
   ['net','New orders do not come','The dot on the logo is red, or “Tellimusi ei uuendata” is at the top.',[
     'Is the tablet Wi-Fi connected? Tap <b>Proovi uuesti</b> and wait one minute.',
     'Dot green but silent? If <b>Kodulehel KINNI</b> is at the top, call the owner: they open it.',
     'Dot grey and you see example orders? Tap the logo. The same switch: <b>Seaded → Köök → Päris tellimused (LIVE)</b>.',
     'Still nothing: check the Peetri panel for orders and make the pizzas. Mark them on the tablet later.']],
   ['printer','No ticket from the printer','The card says “Tšekk ootab” or “Tšekk printimata”, or there is a grey bar “Köögi printer ei vasta”.',[
     'Is the kitchen computer on, with the app open there?',
     'Printer light on? Paper in? USB cable in place?',
     'Tap <b>Prindi uuesti</b> on the card, or the printer button.',
     'Meanwhile cook from the screen: the card has everything.']],
   ['save','A button does not save','The screen says “EI SALVESTUNUD” or “Peetri kodulehele ei läinud”.',[
     '<b>EI SALVESTUNUD</b> (not saved): check the internet and tap the button again. “Leht on vana” (old page): close the app and open it again.',
     '<b>Ühendus katkes</b> (connection lost): wait 10 seconds. If the order did not move on, tap again.',
     '<b>Peetri kodulehele ei läinud</b> (did not reach the site): do the same step in the Peetri panel right away.',
     '<b>Wolt ei andnud kullerit</b> (no Wolt courier): accept the order in the Peetri panel.']],
   ['sound','No sound','A new order comes in silently, or the screen says “Heli on vaigistatud”.',[
     'Tap that bar: <b>Lülita heli sisse</b>.',
     'Turn the tablet volume up.',
     '<b>Seaded → Heli → Proovi heli</b>.']],
   ['login','The tablet asks for a password','A red bar “Sessioon aegus”, or the login page opened.',[
     'Tap <b>Logi sisse</b>, pick your pizzeria, enter the password.',
     'Your pizzeria is not in the list? Pick the right brand above the form: Peetri or Pappa.',
     '<b>Jäta see seade meelde</b> must be ticked. Then the tablet logs in by itself from now on.',
     'Wrong password? Do not try many times, call the owner.']],
   ['frozen','The tablet is stuck','Buttons do nothing or the screen does not change.',[
     'Close the app completely and open it again.',
     'Did not help: restart the tablet. The login is remembered.',
     'A dark screen with a clock is night mode: touch it.',
     '“Uus versioon on paigaldatud” (new version) is not an error: the page updates by itself.']],
   ['dough','Dough or bonuses','The dough order was not sent, or the camera does not open.',[
     'Dough: no <b>✓ Saadetud</b>? Check the Peetri panel for the order. If it is not there, order there.',
     'Orders only Mon, Wed, Fri. Chilled dough until 15:05. On a holiday, ask first.',
     'Bonuses: tap <b>QR pildilt</b> and take a photo of the customer’s QR.']],
   ['call','Still not working','No step helped.',[
     'Call. Numbers: <b>☰ → Seaded → Halduskeskus → Kellele helistada</b>.',
     'Say what the screen shows and what time it happened.',
     'If you can, take a photo of the screen.']],
  ],
  'foot'=>'This page changes nothing. Print it and put it on the kitchen wall: it does not open without internet.'],
];
require_once __DIR__.'/auth/back-v19990.php';
$t=$T[$lang];
// v21.0.72: where Wolt does not carry, no step about Wolt
if(($pp19480_pid??0)>0)try{foreach(['owner-more-v1881','official-v1843','os-toob-v217200'] as $f)require_once __DIR__.'/auth/'.$f.'.php';foreach($t['steps'] as $i=>$x)$t['steps'][$i][3]=pp217200_steps($x[3],(int)$pp19480_pid);}catch(Throwable $x){}
// v20.23: a Pappa Pizza point has no «Peetri panel» (same words as Köögi juhend); the screen messages in quotes stay as they are.
if($pp19480_pappa){$sw=(require __DIR__.'/juhend-pappa-v1862.php')[$lang]['swap'];array_walk_recursive($t,static function(&$x)use($sw){if(is_string($x))$x=strtr($x,$sw);});}
$pp20170_brand=$pp19480_pappa?'Pappa Pizza':'Peetri Pizza';$pp20170_q=($_GET['brand']??'')==='pappa'?'&amp;brand=pappa':'';
// All texts above are fixed strings (no user input); <b> markup is intended.
?>
<!doctype html>
<html lang="<?= $lang ?>"<?= $pp19480_pappa?' class="pp-brand-pappa"':'' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $t['title'] ?> · <?= $pp20170_brand ?></title>
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/abi-v18470.css?v=18.48.1">
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<script src="assets/abi-v18470.js?v=20.23.0" defer></script>
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="assets/abi-v20170.css?v=21.0.37">
</head>
<body data-lang="<?= $lang ?>">
<header><div class="top">
  <a class="pp1828-back bk99<?= $pp19480_pappa?' bkp':'' ?>" href="dashboard.php"><?= pp19990_back($t['back']) ?></a>
  <?php if($pp19480_pappa): ?><img class="pp19480-logo pp19480-tile pp19480-abi" src="assets/pappa-logo-96-v1848.png" alt="Pappa Pizza" width="44" height="44"><?php else: ?><img class="pp19480-logo pp19480-abi" src="assets/peetri-logo-green-160-v19480.png" alt="Peetri Pizza" width="53" height="44"><?php endif; ?>
  <div class="tools">
    <nav class="lang" aria-label="Keel / Язык / Language"><?php foreach(['et'=>'EST','ru'=>'РУС','en'=>'ENG'] as $k=>$v): ?><a href="?lang=<?= $k ?><?= $pp20170_q ?>" data-lang="<?= $k ?>"<?= $k===$lang?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
    <button type="button" id="abi-print"><?= $t['print'] ?></button>
  </div>
</div></header>
<main>
  <div class="eyebrow"><?= $pp20170_brand ?></div>
  <h1><?= $t['title'] ?></h1>
  <p class="intro"><?= $t['lead'] ?></p>
  <ol class="steps">
  <?php foreach($t['steps'] as $i=>[$id,$head,$sign,$todo]): ?>
    <li class="step" id="<?= $id ?>">
      <span class="n" aria-hidden="true"><?= $i+1 ?></span>
      <div class="body">
        <h2><?= $head ?></h2>
        <p class="sign"><?= $sign ?></p>
        <ul><?php foreach($todo as $x): ?><li><?= $x ?></li><?php endforeach; ?></ul>
      </div>
    </li>
  <?php endforeach; ?>
  </ol>
  <p class="note"><?= $t['foot'] ?></p>
</main>
</body>
</html>
