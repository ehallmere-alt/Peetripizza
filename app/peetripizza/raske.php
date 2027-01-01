<?php
declare(strict_types=1);
/* Peetri Pizza v20.61 (owner 26.12, item 238) — «Raske olukord»: five short cards for the kitchen, one A4 page. ?lang=et|ru|en.
   Only the cards the owner has confirmed in Robinsoni OS. The owner sees the drafts too, marked as such, at os/?v=raske&eel=1:
   omanik.php includes this file with PP206100_EEL set (the kitchen session never carries owner rights).
   Needs the kitchen login: these are our own rules. Opened from ☰, nothing is saved or sent. */
require_once __DIR__.'/auth/bootstrap.php';
foreach(['owner-v1847','owner-more-v1881','os-raske-v206100','back-v19990','os-toob-v217200','official-v1843'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
$eel=defined('PP206100_EEL');$up=$eel?'../':'';
if(!$eel)pp_require_login(false);
$id=$eel?0:(int)($_SESSION['pp_pizzeria']['id']??0);session_write_close();
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
$pappa=$eel?($_GET['brand']??'')==='pappa':$id>0&&pp1848_brand($id)==='pappa';
$lang=$_GET['lang']??'';if(!in_array($lang,['et','ru','en'],true))$lang='et';
$T=['et'=>['Raske olukord','Jää rahulikuks ja tee järjest.','← Tellimused','Prindi A4','Reegleid veel pole. Helista juhatajale.','Juhataja number: ☰ → Seaded → Halduskeskus → Kellele helistada.','Mustand'],
    'ru'=>['Трудная ситуация','Не волнуйся и делай по порядку.','← Tellimused','Печать A4','Правил пока нет. Позвони руководителю.','Номер руководителя: ☰ → Seaded → Halduskeskus → Kellele helistada.','Черновик'],
    'en'=>['A difficult situation','Stay calm and go in order.','← Tellimused','Print A4','No rules yet. Call the manager.','The number of the manager: ☰ → Seaded → Halduskeskus → Kellele helistada.','Draft']][$lang];
$K=$eel?pp206100_all():pp206100_public();if(!$eel&&$id>0){if(pp217200_none($id))unset($K['kuller']);foreach($K as $k=>$x)foreach($x['s'] as $l=>$s)$K[$k]['s'][$l]=pp217200_steps($s,$id);} // v21.0.72
$e='pp206100_e';$q=$eel?'&amp;v=raske&amp;eel=1'.($pappa?'&amp;brand=pappa':''):'';$i=0;
?>
<!doctype html>
<html lang="<?= $lang ?>"<?= $pappa?' class="pp-brand-pappa"':'' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $T[0] ?> · <?= $pappa?'Pappa Pizza':'Peetri Pizza' ?></title>
<link rel="stylesheet" href="<?= $up ?>assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="<?= $up ?>assets/abi-v18470.css?v=18.48.1">
<link rel="stylesheet" href="<?= $up ?>assets/logo-v19480.css?v=19.48.0">
<link rel="stylesheet" href="<?= $up ?>assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="<?= $up ?>assets/abi-v20170.css?v=20.23.0">
<link rel="stylesheet" href="<?= $up ?>assets/raske-v206100.css?v=20.61.0">
<link rel="stylesheet" href="<?= $up ?>assets/korvallehed-v215000.css?v=21.0.50">
<script src="<?= $up ?>assets/raske-leht-v206100.js?v=20.61.0" defer></script>
</head>
<body data-lang="<?= $lang ?>">
<header><div class="top">
  <a class="pp1828-back bk99<?= $pappa?' bkp':'' ?>" href="<?= $eel?'./?v=raske':'dashboard.php' ?>"><?= pp19990_back($eel?'Robinsoni OS':$T[2]) ?></a>
  <?php if($pappa): ?><img class="pp19480-logo pp19480-tile pp19480-abi" src="<?= $up ?>assets/pappa-logo-96-v1848.png" alt="Pappa Pizza" width="44" height="44"><?php else: ?><img class="pp19480-logo pp19480-abi" src="<?= $up ?>assets/peetri-logo-green-160-v19480.png" alt="Peetri Pizza" width="53" height="44"><?php endif; ?>
  <div class="tools">
    <nav class="lang" aria-label="Keel / Язык / Language"><?php foreach(['et'=>'EST','ru'=>'РУС','en'=>'ENG'] as $k=>$v): ?><a href="?lang=<?= $k.$q ?>"<?= $k===$lang?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
    <?php if($K): ?><button type="button" id="abi-print"><?= $T[3] ?></button><?php endif; ?>
  </div>
</div></header>
<main>
  <h1><?= $T[0] ?></h1>
<?php if(!$K): ?>
  <div class="ty50"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/></svg><div><b><?= $T[4] ?></b><?= $T[5] ?></div></div>
<?php else: ?>
  <p class="intro"><?= $T[1] ?></p>
  <ol class="steps ra61">
  <?php foreach($K as $k=>$x): $i++; ?>
    <li class="step" id="<?= $k ?>">
      <span class="n" aria-hidden="true"><?= $i ?></span>
      <div class="body">
        <h2><?= $e($x['h'][$lang]) ?><?php if(!$x['ok']): ?> <em><?= $T[6] ?></em><?php endif; ?></h2>
        <ol><?php foreach($x['s'][$lang] as $s): ?><li><?= $e($s) ?></li><?php endforeach; ?></ol>
      </div>
    </li>
  <?php endforeach; ?>
  </ol>
  <p class="note"><?= $T[5] ?></p>
<?php endif; ?>
</main>
</body>
</html>
