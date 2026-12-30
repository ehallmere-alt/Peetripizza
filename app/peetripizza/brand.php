<?php
declare(strict_types=1);
// v20.39 (112): logos, colours, font and photos for a partner or a print shop, by the link the owner makes in Robinsoni OS → Bränd.
// No login, no cookie; without the right key nothing is shown.
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
$s=static fn(string $k):string=>is_string($_GET[$k]??null)?$_GET[$k]:'';$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$ok=false;$br=$s('b')==='pappa'?'pappa':'peetri';$F=[];
try{
    foreach(['bootstrap','owner-v1847','owner-more-v1881','notify-v1875','os-kodufoto-v20500','os-kampaania-v19950','os-brandkaust-v203900'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    $t=pp203900_bk_token();$ok=$t!==''&&hash_equals($t,$s('k'));
    if($ok&&$s('zip')==='1'){$z=pp203900_bk_zip($br);header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.$br.'-pizza-brand.zip"');header('Content-Length: '.strlen($z));echo $z;exit;}
    if($ok)$F=pp203900_bk_files($br);
}catch(Throwable $x){error_log('[Peetri brand.php] '.get_class($x));$ok=false;}
if(!$ok)http_response_code(404);$q='brand.php?k='.$s('k');
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $ok?($br==='pappa'?'Pappa Pizza':'Peetri Pizza').' bränd':'Link ei tööta' ?></title><link rel="stylesheet" href="assets/brandkaust-v203900.css?v=21.0.50"></head>
<body class="<?= $br ?>"><main>
<?php if(!$ok): ?><header class="ei50"><img src="assets/logo-peetri-v204100.webp" alt="Peetri Pizza"><h1>See link ei tööta</h1><p>Küsi Robinsoni Restoranidest uus link.<br><span lang="ru">Ссылка не работает. Попроси новую.</span> <span lang="en">This link does not work. Ask for a new one.</span></p></header>
<?php else: ?><nav><a href="<?= $e($q) ?>"<?= $br==='peetri'?' aria-current="page"':'' ?>>Peetri Pizza</a><a href="<?= $e($q.'&b=pappa') ?>"<?= $br==='pappa'?' aria-current="page"':'' ?>>Pappa Pizza</a></nav>
<header><h1><?= $br==='pappa'?'Pappa Pizza':'Peetri Pizza' ?></h1><p>Logod, värvid, kiri ja fotod.<br><span lang="ru">Логотипы, цвета, шрифт и фото.</span> <span lang="en">Logos, colours, font and photos.</span></p><a class="all" href="<?= $e($q.'&b='.$br.'&zip=1') ?>">Laadi kõik alla (ZIP)</a></header>
<h2>Logod</h2><ul class="lg"><?php foreach($F['logod'] as [$f,$n,$t]): ?><li><a href="assets/<?= $e($f) ?>" download="<?= $e(basename($n)) ?>"><img src="assets/<?= $e($f) ?>" alt=""><b><?= $e($t) ?></b><span>Laadi alla</span></a></li><?php endforeach; ?></ul>
<p>Jäta logo ümber vaba ruumi. Logo värve ja kuju ära muuda.</p>
<h2>Värvid</h2><ul class="cl"><?php foreach(PP203900_BK_COLOR[$br] as [$n,$h]): ?><li><i class="c<?= strtolower(substr($h,1)) ?>"></i><b><?= $e($n) ?></b><code><?= $h ?></code></li><?php endforeach; ?></ul>
<h2>Kiri</h2><p class="ty">Montserrat</p><p>Pealkirjad ja hinnad, paksus 800 ja 900. Vaba litsents SIL OFL.</p>
<h2>Fotod</h2><p>Kodulehe fotod: sobivad ekraanile ja väikesele trükisele. Suure plakati jaoks küsi suuremad.</p><ul class="ph"><?php foreach($F['fotod'] as [$f,$n,$t]): ?><li><a href="assets/<?= $e($f) ?>" download="<?= $e(basename($n)) ?>"><img src="assets/<?= $e($f) ?>" alt="" loading="lazy"><b><?= $e($t) ?></b></a></li><?php endforeach; ?></ul>
<?php endif; ?></main></body></html>
