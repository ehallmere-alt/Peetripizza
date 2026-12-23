<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
require_once __DIR__ . '/auth/pizzeria-list-v1815.php';
require_once __DIR__ . '/auth/official-v1843.php';
require_once __DIR__ . '/auth/os-v1900.php'; // v19.89: the Pappa Pizza list (pp1921_pappa_guess), the same one Robinsoni OS uses
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
pp_start();
// v19.89 (owner 23.12 «отдельная красная страница входа для Pappa»): /peetripizza/pappa/ opens this same form in red, with
// only the Pappa Pizza points. Same passwords, same login (peetripizza.ee). A logged-in or remembered tablet goes to the kitchen.
$pp1989_page=defined('PP1989_PAPPA_PAGE');
if ($pp1989_page && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && !isset($_GET['parool']) && (pp_authenticated()||pp1846_remembered())) {header('Location: /peetripizza/',true,303);exit;}
$pp1989_pappa=$pp1989_page||(string)($_POST['brand']??'')==='pappa';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST' && ($_POST['action']??'')==='logout') {
    // v19.89: a Pappa point logs out to the red Pappa page
    $pp1989_out=(int)($_SESSION['pp_pizzeria']['id']??0);
    $pp1989_out=$pp1989_out>0&&function_exists('pp1848_brand')&&pp1848_brand($pp1989_out)==='pappa'?'/peetripizza/pappa/':'/peetripizza/';
    if (pp_csrf_valid((string)($_POST['csrf']??''))) {
        pp1990_log((int)($_SESSION['pp_pizzeria']['id']??0),'logout');
        $_SESSION=[];
        session_regenerate_id(true);
        pp1846_forget(); // v18.46: "Logi välja" also forgets this device
    } else $pp1989_out='/peetripizza/';
    header('Location: '.$pp1989_out,true,303);exit;
}
// v18.46: "Sessioon aegus -> Logi sisse" used to land on the dashboard again (our own login was still alive), so the
// cook was stuck. Now: a remembered device logs in to peetripizza.ee again; otherwise the login form really opens.
if (isset($_GET['aegus']) && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && pp_authenticated()) {
    $pp1990_pid=(int)($_SESSION['pp_pizzeria']['id']??0);
    if (!empty($GLOBALS['pp1846_just']) || pp1846_relogin(false)!==null) {pp1990_log($pp1990_pid,'aegus_ok');header('Location: /peetripizza/',true,303);exit;}
    // v19.9: a remembered tablet never gets the password form from "Logi sisse": it just logged in a moment ago
    // (then the session is already fresh) or the site does not answer right now (then the dashboard waits and retries).
    if (pp1846_remembered()) {pp1990_log($pp1990_pid,'aegus_wait');header('Location: /peetripizza/',true,303);exit;}
    pp1990_log($pp1990_pid,'aegus_form');
    if($pp1990_pid>0&&function_exists('pp1848_brand')&&pp1848_brand($pp1990_pid)==='pappa')$pp1989_pappa=true; // v19.89
    unset($_SESSION['pp_staff'],$_SESSION['pp_pizzeria'],$_SESSION['pp_upstream_session'],$_SESSION['pp_bonus_session'],$_SESSION['pp_last_seen'],$_SESSION['pp_logged_in']);
} elseif (pp_authenticated()) {require __DIR__.'/dashboard.php';exit;}
// v19.9: a remembered tablet that cannot log in this very moment (site slow, another request just logged in) waits
// on a small page that tries again by itself, instead of showing the password form. «Logi sisse parooliga» still works.
elseif (($_SERVER['REQUEST_METHOD']??'GET')==='GET' && !isset($_GET['parool']) && !isset($_GET['aegus']) && pp1846_remembered()) {require __DIR__.'/auth/relogin-wait-v1990.php';exit;}
$error='';$errorKind='';$chosen=0;
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $chosen=(int)filter_var($_POST['pizzeria_id']??0,FILTER_VALIDATE_INT);
    if (!pp_csrf_valid((string)($_POST['csrf']??''))) $error='Vigane päring. Proovi uuesti.';
    elseif (!pp_limit_attempts()) {http_response_code(429);$error='Liiga palju katseid. Proovi 15 minuti pärast.';}
    else {
        $locationId=filter_var($_POST['pizzeria_id']??null,FILTER_VALIDATE_INT);
        $locations=pp1815_locations();
        $location=null;
        foreach($locations as $loc)if($loc['id']===$locationId){$location=$loc;break;}
        $password=(string)($_POST['password']??'');
        // v19.71 (2): besides 8 tries per IP, at most 20 wrong passwords per pizzeria per hour from the whole internet,
        // so our form cannot be used to guess the peetripizza.ee password of a pizzeria from many addresses.
        if($location&&pp19710_account_blocked('p'.(int)$location['id'])){http_response_code(429);$error='Selle pitseeria parooli on proovitud liiga palju kordi. Proovi tunni aja pärast.';$location=null;$password='';}
        if($location&&$password!==''&&strlen($password)<=256){
            $token=pp_upstream_login($location['id'],$password);
            if($token===null&&($GLOBALS['pp_login_fail']??'')==='denied')pp19710_account_fail('p'.(int)$location['id']);
            if($token!==null){
                pp19710_account_ok('p'.(int)$location['id']);
                session_regenerate_id(true);
                $_SESSION['pp_pizzeria']=['id'=>(int)$location['id'],'name'=>(string)$location['name']];
                $_SESSION['pp_upstream_session']=$token;
                // v18.43: same password opens the official bonus page session (kept only in the PHP session, password not stored)
                try{$bs=pp1843_bonus_login((int)$location['id'],$password);if($bs!==null)$_SESSION['pp_bonus_session']=$bs;else unset($_SESSION['pp_bonus_session']);}catch(Throwable $e){unset($_SESSION['pp_bonus_session']);}
                $_SESSION['pp_logged_in']=time();
                $_SESSION['pp_last_seen']=time();
                // v18.46: "Jäta see seade meelde" (on by default on the form)
                if(($_POST['remember']??'')==='1')pp1846_create((int)$location['id'],(string)$location['name'],$password);else pp1846_forget();
                pp1990_log((int)$location['id'],($_POST['remember']??'')==='1'?'login_form':'login_form_once');
                header('Location: /peetripizza/',true,303);exit;
            }
            $error=($GLOBALS['pp_login_fail']??'')==='denied'?'Vale parool. Kontrolli ja proovi uuesti.':'Peetri Pizza server ei vasta. Kontrolli internetti ja proovi mõne hetke pärast uuesti.';
            $errorKind=($GLOBALS['pp_login_fail']??'')==='denied'?'password':'network';
        } elseif($error==='') $error='Vali seadistatud pitseeria ja sisesta parool.';
    }
}
function pp_e(string $v): string {return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pp_norm_name(string $v): string {
    $v=trim(preg_replace('/\s+/u',' ',$v)??$v);
    return function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);
}
$configured=pp1815_locations();
// v19.89: points the owner never marked get their brand from the shared Pappa list (as in Robinsoni OS), so Pappa tiles
// have the Pappa logo on the common page too; the Pappa page shows only them.
if(function_exists('pp1941_brand_names')){$pp1989_n=[];foreach($configured as $loc)$pp1989_n[(int)$loc['id']]=(string)$loc['name'];pp1941_brand_names($pp1989_n);}
if($pp1989_pappa)$configured=array_values(array_filter($configured,static fn($l)=>function_exists('pp1848_brand')&&pp1848_brand((int)$l['id'])==='pappa'));
// v18.15: the list has every pizzeria; if exactly one is set up on this server, it is chosen by default.
$own=array_values(array_filter($configured,static fn($l)=>!empty($l['configured'])));
if(!$chosen&&count($own)===1)$chosen=(int)$own[0]['id'];
$notice='';
if(!$error&&isset($_GET['aegus']))$notice='Sessioon aegus. Logi uuesti sisse, et tellimused jälle tuleksid.';
$many=count($configured)>6;
$pp1989_name=$pp1989_pappa?'Pappa Pizza':'Peetri Pizza';
?><!doctype html>
<html lang="et"<?= $pp1989_pappa?' class="pl1848-pappa pl1989-pappa" data-brand-page="pappa"':'' ?>><head><meta charset="utf-8"><?php if($pp1989_page): ?><base href="/peetripizza/"><?php endif; ?><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="<?= $pp1989_pappa?'#b5121b':'#00824a' ?>">
<title><?= $pp1989_name ?> — Köögi sisselogimine</title>
<link rel="stylesheet" href="assets/login-v175.css?v=17.5.0"><link rel="stylesheet" href="assets/login-v1720.css?v=17.20.0">
<link rel="stylesheet" href="assets/login-v1740.css?v=17.40.0"><link rel="stylesheet" href="assets/guide-v1834.css?v=18.34.0"><?php $pp1989_b=$pp1989_pappa?'pappa':'peetri'; ?><link rel="manifest" href="assets/<?= $pp1989_pappa?'manifest-pappa-v1851.json':'manifest-v1740.json' ?>?v=18.51.0"><link rel="apple-touch-icon" href="assets/icon30-<?= $pp1989_b ?>-180-v1851.png"><link rel="icon" type="image/png" sizes="192x192" href="assets/icon30-<?= $pp1989_b ?>-192-v1851.png"><link rel="stylesheet" href="assets/login-v1815.css?v=18.15.0"><script src="assets/login-v175.js?v=17.20.0" defer></script><script src="assets/login-v1815.js?v=18.15.0" defer></script><link rel="stylesheet" href="assets/login-v1828.css?v=18.30.0"><script src="assets/login-v1828.js?v=18.30.0" defer></script><link rel="stylesheet" href="assets/login-v1846.css?v=18.46.0"><link rel="stylesheet" href="assets/login-v1848.css?v=18.48.0"><link rel="stylesheet" href="assets/login-v1849.css?v=18.48.1"><script src="assets/login-v1848.js?v=19.89.0" defer></script><link rel="stylesheet" href="assets/login-v1879.css?v=18.80.0"><link rel="stylesheet" href="assets/login-v1884.css?v=18.85.0"><script src="assets/login-v1884.js?v=18.85.0" defer></script><link rel="stylesheet" href="assets/login-pappa-v1989.css?v=19.89.0">
</head><body class="pl-body">
<main class="pl-shell">
<section class="pl-brand" aria-hidden="false">
 <div class="pl-brand-top"><span class="pl-logo"><?php if($pp1989_pappa): ?><img src="assets/pappa-logo-v1848.png" alt="Pappa Pizza" width="120" height="120"><?php else: ?><img src="assets/pp-logo-square.png" alt="Peetri Pizza" width="120" height="120"><?php endif; ?></span></div>
 <div class="pl-brand-mid">
  <div class="pl-clock" id="pl-clock" aria-hidden="true">--:--</div>
  <div class="pl-date" id="pl-date"></div>
  <p class="pl-tag">Köögi töölaud</p>
 </div>
 <div class="pl1828-left"><p class="pl1828-hello" id="pl1828-hello">Head tööpäeva!</p><p class="pl1828-sub">Vali oma pitseeria, sisesta parool ja tellimused tulevad ekraanile.</p></div>
 <ul class="pl-points">
  <li><span class="pl-dot"></span>LIVE tellimused otse köögiekraanile</li>
  <li><span class="pl-dot"></span>Taimerid, heli ja print</li>
  <li><span class="pl-dot"></span>Taigna tellimine ühest kohast</li>
 </ul>
 <div class="pl-ver"><?= $pp1989_name ?> köök</div>
</section>
<section class="pl-panel">
 <form method="post" action="/peetripizza/" autocomplete="on" id="pl-form" class="pl-card" novalidate>
  <input type="hidden" name="csrf" value="<?= pp_e(pp_csrf()) ?>"><?php if($pp1989_pappa): ?><input type="hidden" name="brand" value="pappa"><?php endif; ?>
  <h1>Logi sisse</h1>
  <p class="pl-lead">Vali töökoht ja sisesta selle parool.</p>
  <?php if($error): ?><div class="pl-msg pl-msg-error" role="alert" data-kind="<?= pp_e($errorKind) ?>"><?= pp_e($error) ?></div><?php endif; ?>
  <?php if($notice): ?><div class="pl-msg pl-msg-info" role="status"><?= pp_e($notice) ?></div><?php endif; ?>
  <div class="pl-msg pl-msg-warn" id="pl-offline" role="status" hidden>Internet puudub. Sisselogimine töötab, kui ühendus tagasi tuleb.</div>
  <fieldset class="pl-field">
   <legend>Töökoht</legend>
   <?php if(!$configured&&$pp1989_pappa): ?>
   <div class="pl-msg pl-msg-error">Pappa Pizza pitseeriaid ei leitud. <a href="/peetripizza/?parool">Kõik pitseeriad</a></div>
   <?php elseif(!$configured): ?>
   <div class="pl-msg pl-msg-error">Ühtegi pitseeriat pole serveris seadistatud. Võta ühendust administraatoriga.</div>
   <?php else: ?>
   <div class="pl-places<?= $many?' pl-places-many':'' ?>" id="pl-places" role="radiogroup" aria-label="Töökoht">
   <?php foreach($configured as $loc): $lid=(int)$loc['id']; $pappa=function_exists('pp1848_brand')&&pp1848_brand($lid)==='pappa'; ?>
    <label class="pl-place<?= $pappa?' pl1848-pappa':'' ?>" data-own="<?= !empty($loc['configured'])?'1':'0' ?>" data-brand="<?= $pappa?'pappa':'peetri' ?>" data-name="<?= pp_e(pp_norm_name($loc['name'])) ?>"><input type="radio" name="pizzeria_id" value="<?= $lid ?>" required<?= $lid===$chosen?' checked':'' ?>><span class="pl-place-box"><span class="pl-place-icon" aria-hidden="true"><?php if($pappa): ?><img src="assets/pappa-logo-96-v1848.png" alt="" width="40" height="40"><?php else: ?><?= pp_e(function_exists('mb_substr')?mb_strtoupper(mb_substr($loc['name'],0,1,'UTF-8'),'UTF-8'):strtoupper(substr($loc['name'],0,1))) ?><?php endif; ?></span><span class="pl-place-name"><?= pp_e($loc['name']) ?><?php $town=(string)($loc['region']??''); if($town!==''&&pp_norm_name($town)!==pp_norm_name($loc['name'])): ?><small class="pl-place-town"><?= pp_e($town) ?></small><?php endif; ?></span><span class="pl-place-last" hidden>Viimati</span></span></label>
   <?php endforeach; ?>
   </div>
   <p class="pl-empty" id="pl-empty" hidden>Sellise nimega pitseeriat ei leitud.</p>
   <?php endif; ?>
  </fieldset>
  <div class="pl-field">
   <label for="password" class="pl-label">Parool</label>
   <div class="pl-pass"><input id="password" class="pl-input" name="password" type="password" autocomplete="current-password" placeholder="Sisesta parool" maxlength="256" required<?= $errorKind==='password'?' aria-invalid="true"':'' ?>><button type="button" class="pl-eye" id="pl-eye" aria-label="Näita parooli" aria-pressed="false">Näita</button></div>
   <p class="pl-caps" id="pl-caps" hidden>⇪ Caps Lock on sees</p>
  </div>
  <?php if(pp1846_available()): ?><label class="pl1846-remember"><input type="checkbox" name="remember" value="1" checked><span><b>Jäta see seade meelde</b><small>Ei pea iga päev uuesti sisse logima. Ainult köögi seadmetes.</small></span></label><?php endif; ?>
  <button type="submit" class="pl-submit" id="pl-submit"><span class="pl-submit-text">Ava köögi töölaud</span><span class="pl-spin" aria-hidden="true"></span></button>
  <p class="pl-foot">🔒 Iga pitseeria parool on eraldi. Seadet meelde jättes hoitakse parool serveris krüpteeritult, võti on ainult selles seadmes. „Logi välja“ unustab seadme.</p>
  <p class="pl1884-help"><a class="pl1834-guide" href="<?= $pp1989_pappa?'juhend.php?brand=pappa':'juhend.php' ?>">Köögi juhend</a><a class="pl1834-guide" href="abi.php">Kui midagi ei tööta</a></p>
 </form>
</section>
</main>
</body></html>
