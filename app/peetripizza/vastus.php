<?php
declare(strict_types=1);
// v20.69 (291): a partner answers the owner's question «jah» or «ei» by a personal link from Robinsoni OS → Partnerid → Küsimus partneritele.
// No login, no cookie, no script. Opening the page (or a preview of the link in a messenger) changes nothing, only the button does.
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; script-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
$e=static fn(string $x):string=>htmlspecialchars($x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$k=is_string($_GET['k']??null)?$_GET['k']:'';$x=null;
try{
    foreach(['bootstrap','security-v19710','owner-v1847','owner-more-v1881','os-kampaania-v19950','os-votjad-v205900','os-votjad-v206900'] as $f)require_once __DIR__.'/auth/'.$f.'.php';
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){$v=is_string($_POST['v']??null)?$_POST['v']:'';$ok=ppfa_answer($k,$v);header('Location: vastus.php?k='.rawurlencode($k).($ok?'':'&viga=1'),true,303);exit;}
    $x=ppfa_open($k);
}catch(Throwable $t){error_log('[Peetri vastus.php] '.get_class($t));$x=null;}
if(!$x)http_response_code(404);$v=$x?($x[1]['a'][$x[2]]['v']??''):'';
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $x?'Küsimus · Robinsoni Restoranid':'Link ei tööta' ?></title><link rel="stylesheet" href="assets/vastus-v206900.css?v=20.69.0"></head>
<body><main><p class="who">Robinsoni Restoranid</p>
<?php if(!$x): ?><h1>See link ei tööta</h1><p>Küsi Robinsoni Restoranidest uus link.</p>
<?php else: ?><h1><?= $e($x[1]['t']) ?></h1><p class="for"><?= $e($x[3]['n']) ?></p>
<?php if($v!==''): ?><p class="ok" role="status">Sinu vastus: <b><?= $v==='jah'?'Jah':'Ei' ?></b><?= $x[1]['end']?'':'. Saad seda veel muuta.' ?></p><?php elseif(isset($_GET['viga'])&&!$x[1]['end']): ?><p class="bad" role="alert">Vastus ei salvestunud. Proovi uuesti.</p><?php endif; ?>
<?php if($x[1]['end']): ?><p>Küsimus on suletud.</p>
<?php else: ?><form method="post" action="vastus.php?k=<?= $e(rawurlencode($k)) ?>"><button name="v" value="jah"<?= $v==='jah'?' class="on"':'' ?>>Jah<small lang="ru">Да</small></button><button name="v" value="ei"<?= $v==='ei'?' class="on"':'' ?>>Ei<small lang="ru">Нет</small></button></form><?php endif; ?>
<?php endif; ?></main></body></html>
