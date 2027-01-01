<?php
declare(strict_types=1);
/* v18.34: staff sheet, open from Seaded and the login page. No login needed, no data, nothing is sent.
   v18.43 owner: «Köögi juhend сделай информативнее и понятнее» → real button names (Alusta valmistamist, Valmis, Üle antud),
   shift-start checklist, how to read a card, menu pages, "if something is wrong" table. Still one A4 page.
   v18.46 owner: «Juhend сделаем на супер чтобы всем было понятно» → same sheet in Estonian, Russian and English
   (?lang=et|ru|en, the device remembers the choice). Button names stay in Estonian, as on the screen.
   v18.47 owner: «В juhend добавь плашки (võ, sõ, vp, sp, juustuäär, pere õ, pere panni, väike/suur täistera, gluteenivaba)».
   v19.14 owner 16.12: «Приведи Köögi juhend в порядок, чтобы всё было и понятно» → the sheet follows the kitchen of 19.12:
   steps 3–4 = Valmis · ootab üleandmist / Valmis · üle antud, new boxes «Ülemine riba» and «Erijuhud», card legend and menu
   from the text file, RULL/TASKU/PASTA, a short fix table with a link to abi.php. Prints on two A4 pages.
   v20.23 owner 24.12 «Обновим koogijuhend»: texts and sample cards follow the kitchen of 20.14 (see juhend-text-v1846.php). */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
$lang=(string)($_GET['lang']??'');
if(!in_array($lang,['et','ru','en'],true))$lang='et';
require_once __DIR__.'/auth/back-v19990.php';$T=require __DIR__.'/juhend-text-v1846.php';
$t=$T[$lang];
// Texts are fixed strings from juhend-text-v1846.php (no user input); <b>/<span class="k"> markup is intended.
$e=static fn(string $k):string=>$t[$k]??$T['et'][$k]??'';
// v18.49: a Pappa Pizza point sees its own logo and no Peetri pizza names in the examples. Brand from the logged-in
// tablet (only if it already has a kitchen session; no session is created here) or from the login page link (?brand=pappa).
$pp18490_pappa=($_GET['brand']??'')==='pappa';
if(!$pp18490_pappa&&isset($_COOKIE['PEETRI_STAFF'])){
    require_once __DIR__.'/auth/bootstrap.php';pp_start();
    $pp18490_pid=(int)($_SESSION['pp_pizzeria']['id']??0);session_write_close();
    try{foreach(['owner-more-v1881','official-v1843','os-toob-v217200'] as $f)require_once __DIR__.'/auth/'.$f.'.php';$t=pp217200_juhend($t,$lang,$pp18490_pid);$e=static fn(string $k):string=>$t[$k]??$T['et'][$k]??'';}catch(Throwable $x){} // v21.0.72: no delivery here = no word about it
    $pp18490_pappa=$pp18490_pid>0&&function_exists('pp1848_brand')&&pp1848_brand($pp18490_pid)==='pappa';
}
// v18.62: real Pappa pizzas (juhend-pappa-v1862.php) instead of the 18.49 placeholder names.
$pp1862=$pp18490_pappa?require __DIR__.'/juhend-pappa-v1862.php':null;
if($pp1862){
    $t['ex']=$pp1862[$lang]['ex'];
    $sw=$pp1862[$lang]['swap'];
    // v19.14: brand words swapped in every text (the official panel is not «Peetri» for a Pappa point)
    array_walk_recursive($t,static function(&$x)use($sw){if(is_string($x))$x=strtr($x,$sw);});
    $e=static fn(string $k):string=>$t[$k]??$T['et'][$k]??''; // arrow fn captured the old $t
}
$pp18490_q=($_GET['brand']??'')==='pappa'?'&amp;brand=pappa':'';
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $e('title') ?> · <?= $pp18490_pappa?'Pappa Pizza':'Peetri Pizza' ?></title>
<link rel="stylesheet" href="assets/juhend-v1834.css?v=18.43.0">
<link rel="stylesheet" href="assets/juhend-v1846.css?v=18.46.0">
<link rel="stylesheet" href="assets/juhend-v1847.css?v=18.46.1">
<link rel="stylesheet" href="assets/juhend-v19140.css?v=19.14.0">
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<link rel="stylesheet" href="assets/juhend-v19820.css?v=19.82.0">
<script src="assets/juhend-v1834.js?v=18.34.0" defer></script>
<script src="assets/juhend-v1846.js?v=18.49.0" defer></script>
<?php if($pp18490_pappa): ?><link rel="stylesheet" href="assets/juhend-pappa-v18490.css?v=18.49.0"><link rel="stylesheet" href="assets/juhend-pappa-v1862.css?v=18.62.0"><?php endif; ?>
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="assets/juhend-v20170.css?v=21.0.50">
</head>
<body data-lang="<?= $lang ?>"<?= $pp18490_pappa?' class="pp18490-pappa"':'' ?>>
<header class="top"><div>
  <?php if($pp18490_pappa): ?><img class="pp18490-logo" src="assets/pappa-logo-96-v1848.png" alt="Pappa Pizza" width="72" height="72"><?php else: // v19.48: Peetri gets its logo too ?><img class="pp19480-logo pp19480-juhend" src="assets/peetri-logo-square-v185.png" alt="Peetri Pizza" width="72" height="72"><?php endif; ?>
  <div>
    <h1><?= $e('title') ?></h1>
    <p><?= $e('lead') ?></p>
  </div>
  <div class="tools">
    <nav class="pp1846-lang" aria-label="Keel / Язык / Language"><?php foreach(['et'=>'EST','ru'=>'РУС','en'=>'ENG'] as $k=>$v): ?><a href="?lang=<?= $k ?><?= $pp18490_q ?>" data-lang="<?= $k ?>"<?= $k===$lang?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav>
    <a href="./" id="pp1834-back" class="bk99<?= $pp18490_pappa?' bkp':'' ?>"><?= pp19990_back($e('back')) ?></a><button type="button" id="pp1834-print"><?= $e('print') ?></button>
  </div>
</div></header>

<main class="wrap">
  <section class="flow f4" aria-label="<?= $e('title') ?>">
    <div class="col">
      <h2><i>1</i> <?= $e('c1') ?></h2>
      <div class="oc new">
        <div class="row"><div><div class="who">Mari</div><div class="num">12 · <b>KAASA</b></div></div><div class="timer"><strong>18 min</strong><small>valmis 19:45</small></div></div>
        <div class="pp1847-line pp18461-pz"><b class="q">1×</b><span class="pp1847-c g">SP</span><b class="n">Pepperoni</b></div>
        <div class="btn">Alusta valmistamist</div>
        <div class="note"><?= $e('n1') ?></div>
      </div>
    </div>
    <div class="col">
      <h2><i>2</i> <?= $e('c2') ?></h2>
      <div class="oc pp20170-work">
        <div class="row"><div><div class="who">Mari</div><div class="num">12 · <b>KAASA</b></div></div><div class="timer"><strong>9 min</strong><small>valmis 19:45</small></div></div>
        <div class="pp1847-line pp18461-pz"><b class="q">1×</b><span class="pp1847-c g">SP</span><b class="n">Pepperoni</b></div>
        <div class="btn">✓ Valmis</div>
        <div class="note"><?= $e('n2') ?></div>
      </div>
    </div>
    <div class="col">
      <h2><i>3</i> <?= $e('c3') ?></h2>
      <div class="oc pp20170-ready">
        <div class="row"><div><div class="who">Mari</div><div class="num">12 · <b>KAASA</b></div></div><div class="timer ok"><small>VALMIS</small><strong>19:45</strong></div></div>
        <div class="pp1847-line pp18461-pz"><b class="q">1×</b><span class="pp1847-c g">SP</span><b class="n">Pepperoni</b></div>
        <div class="btn">✓ Üle antud</div>
        <div class="note"><?= $e('n3') ?></div>
      </div>
    </div>
    <div class="col done">
      <h2><i>✓</i> <?= $e('c4') ?></h2>
      <div class="oc ghost"><?= $e('undo') ?></div>
    </div>
  </section>

  <div class="grid2">
    <section class="box">
      <h3><?= $e('h_top') ?></h3>
      <dl class="legend pp19140-top"><?php foreach($t['top'] as [$dt,$dd]): ?><dt><?= $dt ?></dt><dd><?= $dd ?></dd><?php endforeach; ?></dl>
    </section>

    <section class="box pp19140-special">
      <h3><?= $e('h_special') ?></h3>
      <dl class="legend menu"><?php foreach($t['special'] as [$dt,$dd]): ?><dt><?= $dt ?></dt><dd><?= $dd ?></dd><?php endforeach; ?></dl>
    </section>
  </div>

  <section class="box pp1847-chips" aria-labelledby="pp1847-chips-h">
    <h3 id="pp1847-chips-h"><?= $e('h_chips') ?></h3>
    <ul class="pp1847-chiplist"><?php foreach($t['chips'] as [$label,$kind,$text]): ?><li><span class="pp1847-c <?= $kind ?>"><?= $label ?></span><span class="pp1847-t"><?= $text ?></span></li><?php endforeach; ?></ul>
    <?php // v18.46 owner: «Добавь примеры пицц тоже» — pizza lines as they look on the card (fixed strings, no input)
    $EX=[
      ['2×','VP','g','Margherita','<span class="plus">+ Juust</span>'],
      ['1×','SÕ','g','Pepperoni','<span class="plus">+ 2x Pepperoni</span>'],
      ['1×','SP<small>JUUSTUÄÄR</small>','g rim','Peetri Pizza','<span class="minus">− sibul</span>'],
      ['1×','Pere Õ','g','Mafioso',''],
      ['1×','Suur täistera','g fit','Fit Lap Kanaga',''],
      ['1×','Gluteeni&shy;vaba','g fit','Margherita',''],
    ];
    if($pp1862)foreach($pp1862['rows'] as $i=>[$n,$m]){$EX[$i][3]=$n;$EX[$i][4]=$m;} ?>
    <h4 class="pp1847-exh"><?= $e('ex_h') ?></h4>
    <ul class="pp1847-ex"><?php foreach($EX as $i=>[$q,$code,$kind,$name,$more]): ?><li><div class="pp1847-line"><b class="q"><?= $q ?></b><span class="pp1847-c <?= $kind ?>"><?= $code ?></span><b class="n"><?= $name ?></b><?= $more ?></div><span class="pp1847-t"><?= $t['ex'][$i]??'' ?></span></li><?php endforeach; ?></ul>
  </section>

  <div class="grid2">
    <section class="box">
      <h3><?= $e('h_card') ?></h3>
      <dl class="legend"><?php foreach($t['card'] as [$dt,$dd]): ?><dt><?= $dt ?></dt><dd><?= $dd ?></dd><?php endforeach; ?></dl>
    </section>

    <section class="box">
      <h3><?= $e('h_menu') ?></h3>
      <dl class="legend menu"><?php foreach($t['menu'] as [$dt,$dd]): ?><dt><?= $dt ?></dt><dd><?= $dd ?></dd><?php endforeach; ?></dl>
    </section>

    <section class="box">
      <h3><?= $e('h_start') ?></h3>
      <ul class="check"><?php foreach($t['start'] as $li): ?><li><?= $li ?></li><?php endforeach; ?></ul>
    </section>

    <section class="box warn">
      <h3><?= $e('h_fix') ?></h3>
      <table class="fix"><?php foreach($t['fix'] as [$th,$td]): ?><tr><th><?= $th ?></th><td><?= $td ?></td></tr><?php endforeach; ?></table>
      <p class="pp19140-more"><a href="abi.php?lang=<?= $lang ?><?= $pp18490_pappa?'&amp;brand=pappa':'' ?>"><?= $e('fix_more') ?></a></p>
    </section>
  </div>

  <div class="foot"><span><?= $e('foot') ?></span></div>
</main>
</body>
</html>
