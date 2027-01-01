<?php
declare(strict_types=1);
require_once __DIR__ . '/auth/bootstrap.php';
require_once __DIR__ . '/auth/pizzeria-list-v1815.php';
require_once __DIR__ . '/auth/official-v1843.php';
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'");
require_once __DIR__.'/auth/hop-v216000.php';if(!defined('PP1989_PAPPA_PAGE'))pp216000_go('PEETRI_STAFF','PEETRI_REMEMBER'); // v21.0.60: opened from a chat: the cookies come with our own step
pp_start();
// v19.89 (owner 23.12 «отдельная красная страница входа для Pappa»): /peetripizza/pappa/ opens this same form in red, with
// only the Pappa Pizza points; their password is checked by pappapizza.ee (pp_upstream_login). A logged-in or remembered tablet goes to the kitchen.
$pp1989_page=defined('PP1989_PAPPA_PAGE');
if ($pp1989_page && ($_SERVER['REQUEST_METHOD']??'GET')==='GET' && !isset($_GET['parool']) && (pp_authenticated()||pp1846_remembered())) {header('Location: /peetripizza/',true,303);exit;}
// v21.0.7 (owner 27.12 «переключатель Peetri / Pappa»): the form shows one brand, two links above it change the brand. The choice
// is only a look (which points are listed) and stays in a cookie on this device. It never decides where a password goes:
// that is always the site of the chosen point's own id (pp_upstream_login). A login and a logout also remember the brand.
const PP2107_COOKIE='PEETRI_BRAND';
function pp2107_brand(int $id): string {return $id>0&&function_exists('pp1848_brand')&&pp1848_brand($id)==='pappa'?'pappa':'peetri';}
function pp2107_save(string $brand): void {
    setcookie(PP2107_COOKIE,$brand,['expires'=>time()+31536000,'path'=>'/peetripizza/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
}
$pp2107_get=($_SERVER['REQUEST_METHOD']??'GET')==='GET';
$pp2107_saved=(string)(is_string($_COOKIE[PP2107_COOKIE]??null)?$_COOKIE[PP2107_COOKIE]:'');
if ($pp2107_get && in_array($_GET['brand']??null,['peetri','pappa'],true)) {
    pp2107_save((string)$_GET['brand']);
    header('Location: /peetripizza/'.(isset($_GET['parool'])?'?parool=1':''),true,303);exit;
}
$pp1989_pappa=$pp1989_page||(string)($_POST['brand']??'')==='pappa'||($pp2107_get&&$pp2107_saved==='pappa');
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST' && ($_POST['action']??'')==='logout') {
    // v19.89: a Pappa point logs out to the red Pappa page
    $pp1989_out=(int)($_SESSION['pp_pizzeria']['id']??0);
    $pp1989_out=$pp1989_out>0&&function_exists('pp1848_brand')&&pp1848_brand($pp1989_out)==='pappa'?'/peetripizza/pappa/':'/peetripizza/';
    if (pp_csrf_valid((string)($_POST['csrf']??''))) {
        pp1990_log((int)($_SESSION['pp_pizzeria']['id']??0),'logout');
        if((int)($_SESSION['pp_pizzeria']['id']??0)>0)pp2107_save(pp2107_brand((int)$_SESSION['pp_pizzeria']['id']));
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
    if($pp1990_pid>0)$pp1989_pappa=pp2107_brand($pp1990_pid)==='pappa'; // v19.89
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
                pp19710_account_ok('p'.(int)$location['id']);pp_limit_giveback();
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
                pp2107_save(pp2107_brand((int)$location['id']));
                header('Location: /peetripizza/',true,303);exit;
            }
            $error=($GLOBALS['pp_login_fail']??'')==='denied'?'Vale parool. Kontrolli ja proovi uuesti.':(pp2107_brand((int)$location['id'])==='pappa'?'Pappa':'Peetri').' Pizza server ei vasta. Kontrolli internetti ja proovi mõne hetke pärast uuesti.';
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
// v19.91: the Pappa page shows only the Pappa points (pappapizza.ee, or marked Pappa in Robinsoni OS); v21.0.7: the Peetri page only Peetri's
if($chosen>0&&pp2107_brand($chosen)==='pappa')$pp1989_pappa=true; // an error answer stays with the brand of the point tried
$pp2107_other=[];$pp2107_mine=[];
foreach($configured as $l){if((pp2107_brand((int)$l['id'])==='pappa')===$pp1989_pappa)$pp2107_mine[]=$l;else $pp2107_other[]=(int)$l['id'];}
$configured=$pp2107_mine;
// A remembered device sees this form only with ?parool, so the switch keeps it. A device that has not chosen yet and last
// logged in to a point of the other brand is taken there once (login-brand-v21070.js).
$pp2107_q=isset($_GET['parool'])||pp1846_remembered()?'&amp;parool=1':'';
$pp2107_auto=$pp2107_get&&!$pp1989_page&&$pp2107_saved===''&&!isset($_GET['aegus']);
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
<link rel="stylesheet" href="assets/login-v1740.css?v=17.40.0"><link rel="stylesheet" href="assets/guide-v1834.css?v=18.34.0"><?php $pp1989_b=$pp1989_pappa?'pappa':'peetri'; ?><link rel="manifest" href="assets/<?= $pp1989_pappa?'manifest-pappa-v1851.json':'manifest-v1740.json' ?>?v=18.51.0"><link rel="apple-touch-icon" href="assets/icon30-<?= $pp1989_b ?>-180-v1851.png"><link rel="icon" type="image/png" sizes="192x192" href="assets/icon30-<?= $pp1989_b ?>-192-v1851.png"><link rel="stylesheet" href="assets/login-v1815.css?v=18.15.0"><script src="assets/login-v175.js?v=21.0.57" defer></script><script src="assets/login-v1815.js?v=18.15.0" defer></script><link rel="stylesheet" href="assets/login-v1828.css?v=18.30.0"><script src="assets/login-v1828.js?v=21.0.63" defer></script><link rel="stylesheet" href="assets/login-v1846.css?v=18.46.0"><link rel="stylesheet" href="assets/login-v1848.css?v=18.48.0"><link rel="stylesheet" href="assets/login-v1849.css?v=18.48.1"><script src="assets/login-v1848.js?v=19.89.0" defer></script><link rel="stylesheet" href="assets/login-v1879.css?v=18.80.0"><link rel="stylesheet" href="assets/login-v1884.css?v=21.0.57"><script src="assets/login-v1884.js?v=18.85.0" defer></script><link rel="stylesheet" href="assets/login-pappa-v1989.css?v=19.89.0"><link rel="stylesheet" href="assets/login-brand-v21070.css?v=21.0.7"><script src="assets/login-brand-v21070.js?v=21.0.7" defer></script>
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
  <nav class="pl2107-brand" id="pl2107-brand" aria-label="Bränd"<?= $pp2107_auto&&$pp2107_other?' data-other="'.implode(',',$pp2107_other).'"':'' ?>>
   <a href="/peetripizza/?brand=peetri<?= $pp2107_q ?>" class="is-peetri"<?= $pp1989_pappa?'':' aria-current="true"' ?>><img src="assets/peetri-logo-square-v185.png" alt="" width="36" height="36">Peetri Pizza</a>
   <a href="/peetripizza/?brand=pappa<?= $pp2107_q ?>" class="is-pappa"<?= $pp1989_pappa?' aria-current="true"':'' ?>><img src="assets/pappa-logo-96-v1848.png" alt="" width="36" height="36">Pappa Pizza</a>
  </nav>
  <h1>Logi sisse</h1>
  <p class="pl-lead">Vali töökoht ja sisesta selle parool.</p>
  <?php if($error): ?><div class="pl-msg pl-msg-error" role="alert" data-kind="<?= pp_e($errorKind) ?>"><?= pp_e($error) ?></div><?php endif; ?>
  <?php if($notice): ?><div class="pl-msg pl-msg-info" role="status"><?= pp_e($notice) ?></div><?php endif; ?>
  <div class="pl-msg pl-msg-warn" id="pl-offline" role="status" hidden>Internet puudub. Sisselogimine töötab, kui ühendus tagasi tuleb.</div>
  <fieldset class="pl-field">
   <legend>Töökoht</legend>
   <?php if(!$configured&&$pp1989_pappa): ?>
   <div class="pl-msg pl-msg-error">Pappa Pizza pitseeriaid ei leitud. Proovi mõne minuti pärast uuesti.</div>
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
  <p class="pl1884-help"><a class="pl1834-guide" href="<?= $pp1989_pappa?'juhend.php?brand=pappa':'juhend.php' ?>">Köögi juhend</a><a class="pl1834-guide" href="<?= $pp1989_pappa?'abi.php?brand=pappa':'abi.php' ?>">Kui midagi ei tööta</a></p>
 </form>
</section>
</main>
</body></html>
