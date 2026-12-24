<?php
declare(strict_types=1);
/* v18.47 owner pack item 6: «Короткая страница „Если что-то сломалось“: 5 шагов для повара (нет интернета, не печатает, завис планшет)».
   One screen, one A4 page. Estonian, Russian, English (?lang=et|ru|en). Button names stay in Estonian, as on the screen.
   No login needed (it must open when the app does not), no data, nothing is sent. Opened from Seaded, the login page and the grey printer bar. */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
$lang=(string)($_GET['lang']??'');
if(!in_array($lang,['et','ru','en'],true))$lang='et';
// v19.48: logo in the header. Pappa only if the tablet already has a kitchen session (as juhend.php); never blocks the page.
$pp19480_pappa=false;
if(isset($_COOKIE['PEETRI_STAFF'])){try{require_once __DIR__.'/auth/bootstrap.php';pp_start();$pp19480_pid=(int)($_SESSION['pp_pizzeria']['id']??0);session_write_close();
    $pp19480_pappa=$pp19480_pid>0&&function_exists('pp1848_brand')&&pp1848_brand($pp19480_pid)==='pappa';}catch(Throwable $x){$pp19480_pappa=false;}}
$T=[
 'et'=>[
  'title'=>'Kui midagi ei tööta',
  'lead'=>'Viis sammu. Leia oma mure ja tee järjest. Tellimused ja märked (Võta vastu, Valmis) on serveris alles, midagi ei kao.',
  'back'=>'← Tellimused','print'=>'Prindi A4',
  'steps'=>[
   ['net','Pole internetti','Ülal on „Ühendan…” või uusi tellimusi ei tule.',[
     'Vaata tahvli Wi-Fi: kas on ühendatud?',
     'Rakendus proovib ise uuesti. Oota üks minut.',
     'Ikka ei tule? Vaata tellimusi Peetri Pizza paneelist ja tee pitsad nagu tavaliselt. Märgi tahvlis hiljem.']],
   ['printer','Tšekk ei tule printerist','Vajutasid <b>Võta vastu</b> või printeri nuppu, aga paberit ei tule.',[
     'Hall riba <b>„Köögi printer ei vasta”</b>? Mine köögi arvuti juurde: arvuti sees, Peetri rakendus lahti.',
     'Printeri tuli põleb? Paber on sees? USB-kaabel on kinni?',
     'Vajuta kaardil printeri nuppu uuesti.']],
   ['frozen','Tahvel on kinni','Nupud ei reageeri või pilt ei muutu.',[
     'Tõmba lehte alla või vajuta brauseris ↻.',
     'Ei aita: sulge Chrome täiesti ja ava uuesti.',
     'Ikka ei aita: taaskäivita tahvel. Sisselogimine jääb meelde.']],
   ['sound','Heli ei kosta','Uus tellimus tuleb vaikselt.',[
     'Puuduta ekraani üks kord: brauser lubab heli alles pärast puudutust.',
     'Keera tahvli helitugevus üles.',
     '<b>Seaded → Heli → Testi heli</b>.']],
   ['call','Ikka ei tööta','Ükski samm ei aidanud.',[
     'Helista vahetuse vanemale või omanikule.',
     'Ütle, mis ekraanil on kirjas ja mis kell see juhtus.',
     'Kui saad, tee ekraanist pilt.']],
  ],
  'foot'=>'Peetri Pizza köögirakendus. See leht ei muuda midagi. Iga pitseeria parool on eraldi. „Jäta see seade meelde” hoiab parooli serveris krüpteeritult, võti on ainult selles seadmes. „Logi välja” unustab seadme.'],
 'ru'=>[
  'title'=>'Если что-то не работает',
  'lead'=>'Пять шагов. Найди свою проблему и делай по порядку. Заказы и отметки (Võta vastu, Valmis) хранятся на сервере, ничего не пропадёт.',
  'back'=>'← Tellimused','print'=>'Печать A4',
  'steps'=>[
   ['net','Нет интернета','Сверху «Ühendan…» или новые заказы не приходят.',[
     'Проверь Wi-Fi на планшете: подключён?',
     'Приложение само пробует снова. Подожди минуту.',
     'Всё равно нет? Смотри заказы в панели Peetri Pizza и готовь как обычно. Отметишь на планшете потом.']],
   ['printer','Чек не печатается','Нажал <b>Võta vastu</b> или кнопку принтера, а бумаги нет.',[
     'Серая полоска <b>«Köögi printer ei vasta»</b>? Иди к кухонному компьютеру: он включён, приложение Peetri открыто.',
     'Лампочка принтера горит? Бумага есть? USB-кабель на месте?',
     'Нажми кнопку принтера на карточке ещё раз.']],
   ['frozen','Планшет завис','Кнопки не нажимаются или экран не меняется.',[
     'Потяни страницу вниз или нажми ↻ в браузере.',
     'Не помогло: закрой Chrome полностью и открой снова.',
     'Всё равно: перезагрузи планшет. Вход запомнится.']],
   ['sound','Нет звука','Новый заказ приходит без звука.',[
     'Коснись экрана один раз: браузер разрешает звук только после касания.',
     'Прибавь громкость на планшете.',
     '<b>Seaded → Heli → Testi heli</b>.']],
   ['call','Всё равно не работает','Ни один шаг не помог.',[
     'Позвони старшему смены или владельцу.',
     'Скажи, что написано на экране и во сколько это случилось.',
     'Если можешь, сфотографируй экран.']],
  ],
  'foot'=>'Кухонное приложение Peetri Pizza. Эта страница ничего не меняет. У каждой пиццерии свой пароль. «Jäta see seade meelde» хранит пароль на сервере зашифрованным, ключ есть только на этом устройстве. «Logi välja» забывает устройство.'],
 'en'=>[
  'title'=>'If something does not work',
  'lead'=>'Five steps. Find your problem and go in order. Orders and marks (Võta vastu, Valmis) are kept on the server, nothing is lost.',
  'back'=>'← Tellimused','print'=>'Print A4',
  'steps'=>[
   ['net','No internet','“Ühendan…” at the top, or new orders do not come.',[
     'Check the tablet Wi-Fi: is it connected?',
     'The app tries again by itself. Wait one minute.',
     'Still nothing? Watch orders in the Peetri Pizza panel and make pizzas as usual. Mark them on the tablet later.']],
   ['printer','No ticket from the printer','You pressed <b>Võta vastu</b> or the printer button, but no paper comes.',[
     'Grey bar <b>“Köögi printer ei vasta”</b>? Go to the kitchen computer: it is on and the Peetri app is open.',
     'Printer light on? Paper in? USB cable in place?',
     'Press the printer button on the card again.']],
   ['frozen','The tablet is stuck','Buttons do nothing or the screen does not change.',[
     'Pull the page down or press ↻ in the browser.',
     'Did not help: close Chrome completely and open it again.',
     'Still stuck: restart the tablet. The login is remembered.']],
   ['sound','No sound','A new order comes in silently.',[
     'Touch the screen once: the browser allows sound only after a touch.',
     'Turn the tablet volume up.',
     '<b>Seaded → Heli → Testi heli</b>.']],
   ['call','Still not working','No step helped.',[
     'Call the shift lead or the owner.',
     'Say what the screen shows and what time it happened.',
     'If you can, take a photo of the screen.']],
  ],
  'foot'=>'Peetri Pizza kitchen app. This page changes nothing. Each pizzeria has its own password. „Jäta see seade meelde” keeps the password encrypted on the server; the key is only on this device. „Logi välja” forgets the device.'],
];
require_once __DIR__.'/auth/back-v19990.php';
$t=$T[$lang];
// All texts above are fixed strings (no user input); <b> markup is intended.
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $t['title'] ?> · Peetri Pizza</title>
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/abi-v18470.css?v=18.48.1">
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<script src="assets/abi-v18470.js?v=18.47.0" defer></script>
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
</head>
<body data-lang="<?= $lang ?>">
<header><div class="top">
  <a class="pp1828-back bk99<?= $pp19480_pappa?' bkp':'' ?>" href="dashboard.php"><?= pp19990_back($t['back']) ?></a>
  <?php if($pp19480_pappa): ?><img class="pp19480-logo pp19480-tile pp19480-abi" src="assets/pappa-logo-96-v1848.png" alt="Pappa Pizza" width="44" height="44"><?php else: ?><img class="pp19480-logo pp19480-abi" src="assets/peetri-logo-green-160-v19480.png" alt="Peetri Pizza" width="53" height="44"><?php endif; ?>
  <div class="tools">
    <nav class="lang" aria-label="Keel / Язык / Language"><?php foreach(['et'=>'EST','ru'=>'РУС','en'=>'ENG'] as $k=>$v): ?><a href="?lang=<?= $k ?>" data-lang="<?= $k ?>"<?= $k===$lang?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
    <button type="button" id="abi-print"><?= $t['print'] ?></button>
  </div>
</div></header>
<main>
  <div class="eyebrow">Peetri Pizza</div>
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
