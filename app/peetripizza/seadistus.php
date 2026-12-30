<?php
declare(strict_types=1);
/*
 * Peetri Pizza v18.65 — «Uue punkti seadistus» (owner 07.12: points in other cities, set up remotely, nobody travels).
 * The owner sends this link or QR from Robinsoni OS → Seaded. The new point opens it on its tablet and goes through
 * four steps by itself: 1 tablet (log in + home screen), 2 printer (kitchen PC), 3 test ticket + test sound, 4 ready.
 * Steps tick by themselves where the app can see it (auth/setup-v1865.php); the owner sees the same ticks.
 * ?p=<pizzeria id> (from the owner's link), ?lang=et|ru|en. Button names stay in Estonian, as on the screen.
 * Brand per pizzeria: Peetri green or Pappa red (no green in Pappa). Nothing is sent to peetripizza.ee.
 */
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/pizzeria-list-v1815.php';
require_once __DIR__.'/auth/setup-v1865.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
pp_start();
$e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$lang=(string)($_GET['lang']??'');if(!in_array($lang,['et','ru','en'],true))$lang='et';
$want=filter_var($_GET['p']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$auth=pp_authenticated();
$loc=$auth&&is_array($_SESSION['pp_pizzeria']??null)?$_SESSION['pp_pizzeria']:null;
$mine=$loc?(int)($loc['id']??0):0;
$id=$mine?:$want;
$names=[];foreach(pp1815_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];foreach(pp_locations() as $l)$names[(int)$l['id']]=(string)$l['name'];
$name=$mine&&$loc?(string)($loc['name']??''):($names[$id]??'');
$other=$mine&&$want&&$want!==$mine?($names[$want]??('#'.$want)):'';
$brand=$id>0&&function_exists('pp1848_brand')?pp1848_brand($id):'peetri';
$st=$mine?pp1865_status($mine,true):null;
$csrf=$auth?pp_csrf():'';
$self=static fn(string $l):string=>'seadistus.php?'.http_build_query(array_filter(['p'=>$want?:($mine?:null),'lang'=>$l!=='et'?$l:null]));

$T=[
 'et'=>['title'=>'Uue punkti seadistus','lead'=>'Neli sammu. Tee järjest, linnukesed tulevad ise. Omanik näeb sama lehte oma telefonis.',
  'of'=>'valmis','who'=>'Pitseeria','other'=>'See link on pitseeria „%s” jaoks, aga sa oled sisse logitud teise pitseeriasse. Logi välja ja sisse õige pitseeriaga.',
  's1'=>'Tahvel','s1t'=>'Köögi tahvel või telefon, kus tellimused tulevad.',
  'login'=>'Logi sisse','login_t'=>'Pitseeria nimi ja Peetri Pizza paneeli parool. Sama mis Peetri Pizza paneelis.','login_ok'=>'Sisse logitud',
  'home'=>'Lisa avakuvale','home_t'=>'Siis avaneb rakendus ikoonist, ilma brauseri ribadeta.','home_and'=>'Android, Chrome: ⋮ menüü → „Lisa avakuvale” või „Installi rakendus”.','home_ios'=>'iPhone, iPad, Safari: jaga-nupp ↑ → „Lisa kodukuvale”.','home_pc'=>'Arvuti, Chrome: aadressiribal ikoon „Installi”.','home_btn'=>'Lisasin','home_ok'=>'Avakuval',
  'tablet_ok'=>'Tahvel on ühenduses','tablet_wait'=>'Ava pärast sisselogimist „Tellimused” üks kord, siis tuleb linnuke.',
  's2'=>'Printer','s2t'=>'Tšekid prinditakse köögi arvutist (Windows), mille küljes on POS-58 printer.',
  'p1'=>'Ava köögi arvutis see sama link ja logi sisse sama pitseeriaga.','p2'=>'<b>Seaded → Printer → „Paigalda arvutisse”</b>. Kopeeri üks käsk ja kleebi PowerShelli. Prindib ilma Chrome\'i aknata.','p3'=>'Kui seda nuppu pole: <b>Seaded → Printer → „See arvuti on köögi printer”</b> ja jäta Chrome lahti.',
  'printer_ok'=>'Köögi arvuti vastab','printer_wait'=>'Ootan köögi arvutit…','noprinter'=>'Printerit pole','noprinter_t'=>'Tšekke ei prindita. Saad hiljem lisada.','noprinter_on'=>'Valitud: printerit pole.','printer_back'=>'Siiski on printer',
  'agent'=>'arvuti programm','chrome'=>'Chrome köögi leht',
  's3'=>'Proovi','s3t'=>'Üks proovitšekk ja üks heli. Nii on kindel, et köök kuuleb ja näeb uut tellimust.',
  'test'=>'Prindi proovitšekk','test_sent'=>'Saadetud. Tšekk peaks kohe tulema…','test_ok'=>'Tšekk tuli välja','test_fail'=>'Ei saanud saata. Proovi uuesti.','test_need'=>'Enne ühenda printer (samm 2).',
  'sound'=>'Mängi heli','sound_q'=>'Kas kuulsid?','heard'=>'Kuulsin','not_heard'=>'Ei kuulnud: keera tahvli heli üles ja proovi uuesti.','sound_ok'=>'Heli töötab',
  's4'=>'Valmis','s4t'=>'Kõik sammud on tehtud. Tellimused tulevad, tšekk prinditakse, heli kostab.','s4w'=>'Kui kõik linnukesed on olemas, on punkt valmis.',
  'open'=>'Ava tellimused','juhend'=>'Köögi juhend','abi'=>'Kui midagi ei tööta',
  'need_login'=>'Logi kõigepealt sisse (samm 1).','foot'=>'See leht ei muuda tellimusi ega saada midagi Peetri Pizza lehele.'],
 'ru'=>['title'=>'Настройка новой точки','lead'=>'Четыре шага. Делай по порядку, галочки ставятся сами. Владелец видит то же самое у себя в телефоне.',
  'of'=>'готово','who'=>'Пиццерия','other'=>'Эта ссылка для пиццерии «%s», а вход выполнен в другую. Выйди и войди нужной пиццерией.',
  's1'=>'Планшет','s1t'=>'Кухонный планшет или телефон, куда приходят заказы.',
  'login'=>'Logi sisse','login_t'=>'Название пиццерии и пароль панели Peetri Pizza. Тот же, что в панели Peetri Pizza.','login_ok'=>'Вход выполнен',
  'home'=>'На главный экран','home_t'=>'Тогда приложение открывается иконкой, без строки браузера.','home_and'=>'Android, Chrome: меню ⋮ → «Добавить на главный экран» или «Установить приложение».','home_ios'=>'iPhone, iPad, Safari: кнопка «Поделиться» ↑ → «На экран „Домой“».','home_pc'=>'Компьютер, Chrome: значок «Установить» в адресной строке.','home_btn'=>'Lisasin','home_ok'=>'На главном экране',
  'tablet_ok'=>'Планшет на связи','tablet_wait'=>'После входа один раз открой «Tellimused», тогда появится галочка.',
  's2'=>'Принтер','s2t'=>'Чеки печатает кухонный компьютер (Windows), к нему подключён принтер POS-58.',
  'p1'=>'Открой на кухонном компьютере эту же ссылку и войди той же пиццерией.','p2'=>'<b>Seaded → Printer → «Paigalda arvutisse»</b>. Скопируй одну команду и вставь в PowerShell. Печатает без окна Chrome.','p3'=>'Если такой кнопки нет: <b>Seaded → Printer → «See arvuti on köögi printer»</b> и оставь Chrome открытым.',
  'printer_ok'=>'Кухонный компьютер отвечает','printer_wait'=>'Жду кухонный компьютер…','noprinter'=>'Printerit pole','noprinter_t'=>'Чеки не печатаются. Можно добавить позже.','noprinter_on'=>'Выбрано: принтера нет.','printer_back'=>'Принтер всё-таки есть',
  'agent'=>'программа на компьютере','chrome'=>'кухонная страница Chrome',
  's3'=>'Проверка','s3t'=>'Один пробный чек и один звук. Так точно видно, что кухня услышит и увидит новый заказ.',
  'test'=>'Prindi proovitšekk','test_sent'=>'Отправлено. Чек сейчас выйдет…','test_ok'=>'Чек вышел','test_fail'=>'Не удалось отправить. Попробуй ещё раз.','test_need'=>'Сначала подключи принтер (шаг 2).',
  'sound'=>'Mängi heli','sound_q'=>'Услышал?','heard'=>'Kuulsin','not_heard'=>'Не слышно: прибавь громкость на планшете и попробуй снова.','sound_ok'=>'Звук работает',
  's4'=>'Готово','s4t'=>'Все шаги сделаны. Заказы приходят, чек печатается, звук слышно.','s4w'=>'Когда все галочки стоят, точка готова.',
  'open'=>'Ava tellimused','juhend'=>'Köögi juhend','abi'=>'Если не работает',
  'need_login'=>'Сначала войди (шаг 1).','foot'=>'Эта страница не меняет заказы и ничего не отправляет на сайт Peetri Pizza.'],
 'en'=>['title'=>'New point setup','lead'=>'Four steps. Go in order, the ticks appear by themselves. The owner sees the same on his phone.',
  'of'=>'done','who'=>'Pizzeria','other'=>'This link is for pizzeria “%s”, but you are logged in to another one. Log out and log in with the right pizzeria.',
  's1'=>'Tablet','s1t'=>'The kitchen tablet or phone where orders arrive.',
  'login'=>'Logi sisse','login_t'=>'Pizzeria name and the Peetri Pizza panel password. Same as in the Peetri Pizza panel.','login_ok'=>'Logged in',
  'home'=>'Add to home screen','home_t'=>'Then the app opens from an icon, without the browser bars.','home_and'=>'Android, Chrome: ⋮ menu → “Add to Home screen” or “Install app”.','home_ios'=>'iPhone, iPad, Safari: Share ↑ → “Add to Home Screen”.','home_pc'=>'Computer, Chrome: “Install” icon in the address bar.','home_btn'=>'Lisasin','home_ok'=>'On home screen',
  'tablet_ok'=>'Tablet is online','tablet_wait'=>'After logging in, open “Tellimused” once, then the tick appears.',
  's2'=>'Printer','s2t'=>'Tickets print from the kitchen PC (Windows) with the POS-58 printer.',
  'p1'=>'Open this same link on the kitchen PC and log in with the same pizzeria.','p2'=>'<b>Seaded → Printer → “Paigalda arvutisse”</b>. Copy one command and paste it into PowerShell. Prints with no Chrome window.','p3'=>'If that button is missing: <b>Seaded → Printer → “See arvuti on köögi printer”</b> and leave Chrome open.',
  'printer_ok'=>'Kitchen PC answers','printer_wait'=>'Waiting for the kitchen PC…','noprinter'=>'Printerit pole','noprinter_t'=>'No tickets are printed. You can add it later.','noprinter_on'=>'Chosen: no printer.','printer_back'=>'There is a printer',
  'agent'=>'PC program','chrome'=>'Chrome kitchen page',
  's3'=>'Test','s3t'=>'One test ticket and one sound. Then you know the kitchen hears and sees a new order.',
  'test'=>'Prindi proovitšekk','test_sent'=>'Sent. The ticket should come out now…','test_ok'=>'Ticket came out','test_fail'=>'Could not send. Try again.','test_need'=>'Connect the printer first (step 2).',
  'sound'=>'Mängi heli','sound_q'=>'Did you hear it?','heard'=>'Kuulsin','not_heard'=>'Not heard: turn the tablet volume up and try again.','sound_ok'=>'Sound works',
  's4'=>'Ready','s4t'=>'All steps done. Orders arrive, tickets print, the sound is heard.','s4w'=>'When every tick is there, the point is ready.',
  'open'=>'Ava tellimused','juhend'=>'Köögi juhend','abi'=>'If something breaks',
  'need_login'=>'Log in first (step 1).','foot'=>'This page does not change orders and sends nothing to the Peetri Pizza site.'],
][$lang];
$s=$st['steps']??['tablet'=>false,'home'=>false,'printer'=>false,'test'=>false,'sound'=>false];
$tick=static fn(bool $on):string=>'<span class="tk'.($on?' on':'').'" aria-hidden="true">'.($on?'<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>':'').'</span>';
$step1=$auth&&$s['tablet']&&$s['home'];$step2=$s['printer'];$step3=$s['test']&&$s['sound'];
$cnt=(int)$step1+(int)$step2+(int)$step3+(int)($st['done']??false);
?><!doctype html>
<html lang="<?= $lang ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><title><?= $e($T['title']) ?></title>
<meta name="theme-color" content="<?= $brand==='pappa'?'#a8231c':'#0f3d2a' ?>">
<link rel="icon" type="image/png" sizes="192x192" href="assets/icon30-<?= $brand ?>-192-v1851.png">
<link rel="stylesheet" href="assets/setup-v1865.css?v=18.65.0">
<?php if($auth): ?><meta name="pp-wait-csrf" content="<?= $e($csrf) ?>"><?php endif; ?>
<script src="assets/fetch-limit-v213800.js?v=21.0.40" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/setup-v1865.js?v=18.65.0" defer></script>
</head><body class="pp1865 b-<?= $brand ?>" data-auth="<?= $auth?'1':'0' ?>" data-done="<?= !empty($st['done'])?'1':'0' ?>"
 data-t-test-sent="<?= $e($T['test_sent']) ?>" data-t-test-fail="<?= $e($T['test_fail']) ?>" data-t-test-ok="<?= $e($T['test_ok']) ?>" data-t-not-heard="<?= $e($T['not_heard']) ?>"
 data-t-printer-ok="<?= $e($T['printer_ok']) ?>" data-t-printer-wait="<?= $e($T['printer_wait']) ?>" data-t-agent="<?= $e($T['agent']) ?>" data-t-chrome="<?= $e($T['chrome']) ?>"
 data-t-of="<?= $e($T['of']) ?>" data-t-noprinter-on="<?= $e($T['noprinter_on']) ?>">
<header class="band"><div class="in">
 <div class="bar">
  <img class="logo" src="assets/<?= $brand==='pappa'?'pappa-logo-96-v1848.png':'peetri-logo-square-v185.png' ?>" alt="<?= $brand==='pappa'?'Pappa Pizza':'Peetri Pizza' ?>" width="44" height="44">
  <nav class="langs" aria-label="Keel"><?php foreach(['et'=>'ET','ru'=>'RU','en'=>'EN'] as $k=>$v): ?><a href="<?= $e($self($k)) ?>"<?= $k===$lang?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
 </div>
 <h1><?= $e($T['title']) ?></h1>
 <?php if($name!==''): ?><p class="who"><?= $e($T['who']) ?>: <b><?= $e($name) ?></b></p><?php endif; ?>
 <div class="prog" aria-live="polite"><div class="meter" id="pp1865-meter"><?php for($i=1;$i<=4;$i++): ?><i<?= $i<=$cnt?' class="on"':'' ?>></i><?php endfor; ?></div><span id="pp1865-count"><?= $cnt ?> / 4 <?= $e($T['of']) ?></span></div>
</div></header>
<main class="in">
 <p class="lead"><?= $e($T['lead']) ?></p>
 <?php if($other!==''): ?><div class="msg warn" role="alert"><?= $e(sprintf($T['other'],$other)) ?></div><?php endif; ?>

 <section class="step<?= $step1?' ok':'' ?>" id="st1">
  <header><span class="n">1</span><div><h2><?= $e($T['s1']) ?></h2><p><?= $e($T['s1t']) ?></p></div><?= $tick($step1) ?></header>
  <ul class="checks">
   <li class="<?= $auth?'on':'' ?>"><?= $tick($auth) ?><div><b><?= $e($auth?$T['login_ok']:$T['login']) ?></b>
    <?php if(!$auth): ?><p><?= $e($T['login_t']) ?></p><a class="btn primary" href="./"><?= $e($T['login']) ?></a><?php endif; ?></div></li>
   <li class="<?= $s['tablet']?'on':'' ?>" data-k="tablet"><?= $tick($s['tablet']) ?><div><b><?= $e($T['tablet_ok']) ?></b><?php if(!$s['tablet']): ?><p class="hint"><?= $e($T['tablet_wait']) ?></p><?php endif; ?></div></li>
   <li class="<?= $s['home']?'on':'' ?>" data-k="home"><?= $tick($s['home']) ?><div><b data-on="<?= $e($T['home_ok']) ?>"><?= $e($s['home']?$T['home_ok']:$T['home']) ?></b>
    <div class="more"<?= $s['home']?' hidden':'' ?>><p><?= $e($T['home_t']) ?></p>
     <ul class="how"><li><?= $e($T['home_and']) ?></li><li><?= $e($T['home_ios']) ?></li><li><?= $e($T['home_pc']) ?></li></ul>
     <?php if($auth): ?><button type="button" class="btn" data-act="home"><?= $e($T['home_btn']) ?></button><?php endif; ?></div></div></li>
  </ul>
 </section>

 <section class="step<?= $step2?' ok':'' ?>" id="st2">
  <header><span class="n">2</span><div><h2><?= $e($T['s2']) ?></h2><p><?= $e($T['s2t']) ?></p></div><?= $tick($step2) ?></header>
  <div class="status" id="pp1865-printer" data-k="printer"><?php
   if(!empty($st['noprinter'])): ?><b><?= $e($T['noprinter_on']) ?></b><?php
   elseif($s['printer']): ?><b><?= $e($T['printer_ok']) ?></b> <small><?= $e($st['printer_how']==='agent'?$T['agent']:$T['chrome']) ?></small><?php
   else: ?><span class="wait"><?= $e($T['printer_wait']) ?></span><?php endif; ?></div>
  <ol class="howto">
   <li><?= $e($T['p1']) ?></li>
   <li><?= $T['p2'] ?></li>
   <li><?= $T['p3'] ?></li>
  </ol>
  <?php if($auth): ?><div class="row" id="pp1865-np"<?= $s['printer']&&empty($st['noprinter'])?' hidden':'' ?>>
   <button type="button" class="btn quiet" data-act="noprinter"<?= !empty($st['noprinter'])?' hidden':'' ?>><?= $e($T['noprinter']) ?></button>
   <button type="button" class="btn quiet" data-act="printer"<?= empty($st['noprinter'])?' hidden':'' ?>><?= $e($T['printer_back']) ?></button>
   <small class="mut"><?= $e($T['noprinter_t']) ?></small>
  </div><?php endif; ?>
 </section>

 <section class="step<?= $step3?' ok':'' ?>" id="st3">
  <header><span class="n">3</span><div><h2><?= $e($T['s3']) ?></h2><p><?= $e($T['s3t']) ?></p></div><?= $tick($step3) ?></header>
  <?php if(!$auth): ?><p class="hint"><?= $e($T['need_login']) ?></p><?php else: ?>
  <ul class="checks">
   <li class="<?= $s['test']?'on':'' ?>" data-k="test"><?= $tick($s['test']) ?><div><b><?= $e($s['test']&&empty($st['noprinter'])?$T['test_ok']:$T['test']) ?></b>
    <div class="more"<?= $s['test']?' hidden':'' ?>><button type="button" class="btn primary" data-act="test"<?= $s['printer']?'':' disabled' ?>><?= $e($T['test']) ?></button><p class="hint" id="pp1865-test-msg"><?= $s['printer']?'':$e($T['test_need']) ?></p></div></div></li>
   <li class="<?= $s['sound']?'on':'' ?>" data-k="sound"><?= $tick($s['sound']) ?><div><b data-on="<?= $e($T['sound_ok']) ?>"><?= $e($s['sound']?$T['sound_ok']:$T['sound']) ?></b>
    <div class="more"<?= $s['sound']?' hidden':'' ?>><button type="button" class="btn" data-act="play"><?= $e($T['sound']) ?></button>
     <span class="ask" hidden><?= $e($T['sound_q']) ?> <button type="button" class="btn primary" data-act="sound"><?= $e($T['heard']) ?></button></span><p class="hint" id="pp1865-sound-msg"></p></div></div></li>
  </ul>
  <?php endif; ?>
 </section>

 <section class="step final<?= !empty($st['done'])?' ok':'' ?>" id="st4">
  <header><span class="n">4</span><div><h2><?= $e($T['s4']) ?></h2><p class="t-done"<?= empty($st['done'])?' hidden':'' ?>><?= $e($T['s4t']) ?></p><p class="t-wait"<?= !empty($st['done'])?' hidden':'' ?>><?= $e($T['s4w']) ?></p></div><?= $tick(!empty($st['done'])) ?></header>
  <div class="row"><?php if($auth): ?><a class="btn primary" href="dashboard.php"><?= $e($T['open']) ?></a><?php endif; ?><a class="btn" href="juhend.php?lang=<?= $lang ?><?= $brand==='pappa'?'&amp;brand=pappa':'' ?>"><?= $e($T['juhend']) ?></a><a class="btn" href="abi.php?lang=<?= $lang ?>"><?= $e($T['abi']) ?></a></div>
 </section>
 <p class="foot"><?= $e($T['foot']) ?></p>
</main>
</body></html>
