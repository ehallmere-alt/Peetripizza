<?php
declare(strict_types=1);
/*
 * v18.94 (owner 14.12 «Делаем все»): Robinsoni Restoranid OS is its own platform at /peetripizza/os/ (os/index.php runs this file;
 *  a direct visit here is forwarded there). Own session cookie, own menu Täna · Aruanne · Pitseeriad · Seaded (Video in Seaded),
 *  own icon, «Pitseeriad» = tablets/printer/versions of every pizzeria, «Juhataja» passwords (see auth/os-v1894.php).
 * Peetri Pizza v18.46 — Omaniku keskus (owner 05.12, picked 1, 2, 5, 6):
 *  Punktid   — every pizzeria on one page: tablets online, last LIVE data, kitchen printer PC, orders today, wait time (ours and site).
 *  Kodulehel — what is switched off on peetripizza.ee for each pizzeria (public list, read-only).
 *  Aruanne   — last 7 days per pizzeria vs the 7 days before.
 *  Pitseeriad— add / hide / rename pizzerias on the login screen (private_data/owner-locations-v1847.json), no SSH.
 * Own owner password (tools/omanik-seadista.php). Reads only files the kitchen tablets already write; no customer data.
 * Nothing is sent to peetripizza.ee.
 * v18.69 (owner 11.12, picked 1, 2, 4, 5, 6): pizzerias side by side, arrows vs last week in «Täna», low ratings list,
 *  one health row per pizzeria, month report on A4 (?v=kuu). Lateness removed from every view.
 * v18.81 functions (owner 13.12 «Можно все»): Seaded → «Köögile» = Teadaanne on the kitchen tablets + Ülesanded with «Tehtud»
 *  (api/owner-msg-v1881.php, assets/kitchen-msg-v1881.*); Täna → folded «Köögile» status and «Lahtiolekuajad»; Aruanne → Köök:
 *  «Tainas ja pitsad», «Mida vähe müüakse»; Raha: «Päeva märge» on the chart, day table, A4 and the Eile line.
 * v18.81 design (owner 13.12 «Го все», all six): Täna = one big number + three small, the rest folded; «Tervis» merged into
 *  the pizzeria tiles; Aruanne in three parts Raha / Kliendid / Köök (?t=); phone: tabs at the bottom; overview sums in whole
 *  euros (cents stay in tables, A4 and Excel); Seaded: every pizzeria folded into one row (opens by tap or #p<id>).
 * v18.81 (owner 13.12 picked 3, 5, 6): Aruanne → «Tühistatud» (cancelled / refused orders and their money), «Kodulehel kinni»
 *  (hours closed on peetripizza.ee or a product «otsas», rough € lost), «Excel raamatupidajale» = one month as CSV (?v=excel&m=YYYY-MM).
 * v18.71 (owner 12.12 «массовое подключение»): Uus pitseeria → «Lisa mitu korraga» = the whole Peetri list with checkboxes and a brand per row.
 * v18.48 (owner 06.12, «делаем все»): problems first + one summary line, no empty fields, version only when a tablet is behind,
 *  «Kodulehel otsas» inside the point card (3 tabs), short Aruanne (Täna/Nädal + one row per day, pizzerias on tap),
 *  Peida in two taps, rename behind a button, phone layout, brand per pizzeria (Peetri Pizza / Pappa Pizza).
 * v18.61 (owner 07.12 «сделай вау, больше настроек, больше информации и дизайн»): one dark green band on top,
 *  «Täna» = today's money and orders vs the same weekday last week (hour by hour) + every pizzeria as a row,
 *  «Aruanne» = period 7/30 days or month, revenue per day by brand, busy hours (weekday × hour), kaasa/kuller split,
 *  what sells, customer stars, per pizzeria; «Seaded» = brand, the five site switches per pizzeria (same files as
 *  Halduskeskus → Peetri Pizza koduleht), name, hide, add, the owner's remembered phones. Charts are server-drawn SVG.
 */
require_once __DIR__.'/auth/bootstrap.php';
require_once __DIR__.'/auth/pizzeria-list-v1815.php';
require_once __DIR__.'/auth/official-v1843.php';
require_once __DIR__.'/auth/owner-v1861.php';
require_once __DIR__.'/auth/os-koht-v19980.php';require_once __DIR__.'/auth/os-chart-v19800.php';
require_once __DIR__.'/auth/os-hero-v19830.php';require_once __DIR__.'/auth/os-aruanne-v19870.php'; // v19.87: Aruanne «супер вау»
// // v19.83: Täna money chart, fair ▲▼ // v19.80: pizzeria day chart with switches
require_once __DIR__.'/auth/owner-v1869.php';
require_once __DIR__.'/auth/owner-v1871.php';
require_once __DIR__.'/auth/owner-v1881.php';
require_once __DIR__.'/auth/owner-more-v1881.php';
require_once __DIR__.'/auth/admin-v1890.php';
require_once __DIR__.'/auth/owner-v1892.php';
require_once __DIR__.'/auth/setup-v1865.php';
require_once __DIR__.'/auth/qr-v1865.php';
require_once __DIR__.'/auth/notify-v1875.php';
require_once __DIR__.'/auth/owner-video-v1883.php';
require_once __DIR__.'/auth/os-v1894.php';
require_once __DIR__.'/auth/os-v1895.php';
require_once __DIR__.'/auth/os-v1896.php';
require_once __DIR__.'/auth/os-v1900.php'; // v19.0: luxe look, Bränd tab
require_once __DIR__.'/auth/os-v1941.php'; // v19.4.1: dough ordered on the Peetri site, per pizzeria
require_once __DIR__.'/auth/os-v19180.php';require_once __DIR__.'/auth/dough-real-v201200.php';require_once __DIR__.'/auth/os-tellitud-v209500.php';require_once __DIR__.'/auth/os-retseptifail-v209900.php';require_once __DIR__.'/auth/os-karbid-v209950.php'; // v19.18: dough in tubs (vann), last order days from the Peetri site
require_once __DIR__.'/auth/schedule-v1898.php';
require_once __DIR__.'/auth/os-remote-v1970.php'; // v19.7: Pitseeriad — act on one pizzeria
require_once __DIR__.'/auth/os-koduleht-v213300.php'; // v21.0.33: page Koduleht, «Kõik lehed» in the header
require_once __DIR__.'/auth/os-pakitud-v218800.php'; // v21.0.88
require_once __DIR__.'/auth/os-koogile-v218700.php'; // v21.0.87
require_once __DIR__.'/auth/os-sait30-v213400.php'; // v21.0.34: the concept of the new site opens from Koduleht
require_once __DIR__.'/auth/os-koduleht-v19860.php'; // v19.86: Koduleht + «OS saadab ise»
require_once __DIR__.'/auth/os-avamine-v19950.php'; // v19.95: Kampaaniad, Reklaam, Uus pitseeria
require_once __DIR__.'/auth/os-korras-v20000.php'; // v20.0
require_once __DIR__.'/auth/os-rida-v20100.php'; // v20.1: OS pack 2 — another pizzeria in one tap, one period in Tooted, month report
require_once __DIR__.'/auth/os-reklaam-v20400.php'; // v20.4: OS pack 5 — ads, campaign, prices, Frantsiis forms
require_once __DIR__.'/auth/os-otsus-v201000.php'; require_once __DIR__.'/auth/os-partner-v201000.php'; require_once __DIR__.'/auth/os-aasta-v201100.php'; require_once __DIR__.'/auth/os-read-v201300.php'; require_once __DIR__.'/auth/os-naita-v201500.php'; require_once __DIR__.'/auth/os-vordlus-v201800.php'; require_once __DIR__.'/auth/os-lihtne-v202100.php'; require_once __DIR__.'/auth/os-periood-v202600.php'; require_once __DIR__.'/auth/os-kasum-v202700.php'; require_once __DIR__.'/auth/os-tapp-v202800.php'; require_once __DIR__.'/auth/os-lahti-v202900.php'; // v20.10: pack 9 — big screen, day text, why, price, people, holidays
require_once __DIR__.'/auth/os-helista-v204000.php'; // v20.64: call a pizzeria we are not sure about
require_once __DIR__.'/auth/os-seis-v20800.php'; // v20.8: OS pack 8 — pizzeria page, site state, SMS form
require_once __DIR__.'/auth/os-tainas-v20700.php'; // v20.7: OS pack 7 — dough, products, complaint settings, new pizzeria
require_once __DIR__.'/auth/os-naidis-v20600.php'; // v20.6: samples in empty sections
require_once __DIR__.'/auth/os-vormid-v20300.php'; // v20.3: OS pack 4 — answer first, shorter forms
require_once __DIR__.'/auth/os-seaded-v20200.php'; // v20.2: OS pack 3 — login, Seaded on the phone, Frantsiis page names
require_once __DIR__.'/auth/os-prognoos-v19960.php';require_once __DIR__.'/auth/os-kiri-v19960.php';require_once __DIR__.'/auth/os-arved-v19960.php';require_once __DIR__.'/auth/google-v19960.php'; // v19.96 «Го все»: dough advice, Monday letter, franchise invoices, Google QR on the ticket
require_once __DIR__.'/auth/os-kohad-v19390.php'; // v19.39: Pitseeriad — Lahti/Kinni by the clock
require_once __DIR__.'/auth/os-log-v19100.php'; // v19.10: Muudatused + Lülitid kõrvuti
require_once __DIR__.'/auth/os-courier-v19120.php'; // v19.12: Kuller ootab (Täna)
require_once __DIR__.'/auth/os-points-v19130.php'; // v19.13: 7-day bars in the Täna pizzeria rows
require_once __DIR__.'/auth/os-seaded-v19190.php'; // v19.19: Seaded — menu of sections with icons
require_once __DIR__.'/auth/os-tohusus-v19240.php'; // v19.24: Tõhusus + who closed the pizzeria (Aruanne)
require_once __DIR__.'/auth/os-brand-v19250.php'; // v19.25: Juhataja confirms the brand book / recipes
require_once __DIR__.'/auth/os-recipes-v19250.php'; // v19.25: Retseptid
require_once __DIR__.'/auth/os-franchise-v19280.php';
require_once __DIR__.'/auth/sell-v19360.php'; // v19.38: Mida pitseeria müüb (Müüme / Ei müü per pizzeria)
require_once __DIR__.'/auth/os-tooted-v19580.php'; // v19.58: Täna otsas, Võta kodulehelt, Mida müüdi tabs
require_once __DIR__.'/auth/os-stats-v19320.php';
require_once __DIR__.'/auth/os-week-v19420.php'; // v19.42: See nädal ja eelmine + Pitsad pitseeriate kaupa
require_once __DIR__.'/auth/os-bonus-v19410.php'; // v19.41: Boonused by day (Aruanne)
require_once __DIR__.'/auth/os-pay-v19480.php'; // v19.48: Kuidas makstakse (Aruanne)
require_once __DIR__.'/auth/os-ready-v19430.php'; // v19.43: Frantsiisitasu notes + «Valmis 6.01?»
require_once __DIR__.'/auth/os-health-v19440.php'; // v19.44: Tervis — is everything working (read only)
require_once __DIR__.'/auth/os-showcase-v19480.php'; // v19.48: Esitlus partnerile
require_once __DIR__.'/auth/os-memo-v19480.php'; require_once __DIR__.'/auth/os-head-v19590.php'; require_once __DIR__.'/auth/os-org-v19670.php'; require_once __DIR__.'/auth/os-menuu-v206000.php'; /* v20.60 */ require_once __DIR__.'/auth/os-lehed-v206400.php'; require_once __DIR__.'/auth/os-pitsa-v206400.php'; require_once __DIR__.'/auth/os-hind-v214500.php'; /* v20.73 */ // v19.59: header in one line // v19.48: Meelespea — the owner's own reminders (Täna)
require_once __DIR__.'/auth/os-kaebused-v19530.php'; require_once __DIR__.'/auth/os-tidy-v19740.php'; // v19.74: OS in order // v19.53: Kaebused — complaints from Gmail, replies, codes, Aruanne
require_once __DIR__.'/auth/os-augud-v215900.php'; /* v21.0.59 */ require_once __DIR__.'/auth/os-moju-v204100.php'; require_once __DIR__.'/auth/os-uksleht-v209600.php'; /* v20.96 */ require_once __DIR__.'/auth/menu-laud-v219200.php'; require_once __DIR__.'/auth/os-kaardil-v219200.php'; require_once __DIR__.'/auth/os-hommik-v219200.php'; /* v21.0.92 */ require_once __DIR__.'/auth/os-kord-v209990.php'; /* v20.99.9 */ require_once __DIR__.'/auth/os-tyhi-v215500.php'; /* v21.0.55 */ require_once __DIR__.'/auth/os-juhataja-v211500.php'; /* v21.0.15 */ require_once __DIR__.'/auth/os-pappa-v211700.php'; /* v21.0.17 */ require_once __DIR__.'/auth/os-naha-v211900.php'; /* v21.0.19 */ require_once __DIR__.'/auth/os-paroolid-v212000.php'; /* v21.0.20 */ require_once __DIR__.'/auth/os-tagasi-v212400.php'; /* v21.0.24 */ require_once __DIR__.'/auth/os-koopia-v212500.php'; /* v21.0.25 */ require_once __DIR__.'/auth/os-pyhad-v212700.php'; /* v21.0.27 */ require_once __DIR__.'/auth/os-piltidega-v207000.php'; /* v20.70 */ require_once __DIR__.'/auth/os-margid-v207600.php'; /* v20.76 */ require_once __DIR__.'/auth/os-lyhike-v207800.php'; /* v20.78 */ require_once __DIR__.'/auth/os-selge-v208000.php'; /* v20.87 */ require_once __DIR__.'/auth/os-kindel-v208700.php'; /* v20.89 */ require_once __DIR__.'/auth/os-ruhmad-v208900.php'; /* v20.91 */ require_once __DIR__.'/auth/os-sammud-v209100.php'; /* v20.80 */ require_once __DIR__.'/auth/os-tahendus-v209400.php'; /* v20.94 */ require_once __DIR__.'/auth/os-kkk-v205500.php'; require_once __DIR__.'/auth/os-raske-v206100.php'; require_once __DIR__.'/auth/os-toob-v217200.php'; /* v21.0.72 */ require_once __DIR__.'/auth/os-suurmenuu-v206100.php'; /* v20.61 */ require_once __DIR__.'/auth/os-vajad-v207400.php'; /* v20.74 */ /* v20.55 */ require_once __DIR__.'/auth/os-tana-v204200.php'; /* v20.44 */ require_once __DIR__.'/auth/os-moistlik-v204800.php'; require_once __DIR__.'/auth/tahvel-qr-v204800.php'; /* v20.48 */ require_once __DIR__.'/auth/os-kinni-v205200.php'; /* v20.52 */ require_once __DIR__.'/auth/os-telefon-v206500.php'; /* v20.65 phone */ require_once __DIR__.'/auth/os-teekond-v204400.php'; require_once __DIR__.'/auth/os-eksam-v204400.php'; require_once __DIR__.'/auth/os-raamat-v204400.php'; require_once __DIR__.'/auth/os-kaart-v204400.php'; require_once __DIR__.'/auth/os-yleandmine-v205400.php'; /* v20.54 (221) */ require_once __DIR__.'/auth/os-votjad-v205900.php'; /* v20.59 (253) */ require_once __DIR__.'/auth/os-votjad-v206900.php'; /* v20.69 (291–293) */ /* v20.47: Frantsiis, 146–148 and 150 */ require_once __DIR__.'/auth/os-css-v204100.php'; /* v20.41 */ require_once __DIR__.'/auth/os-photo-v19360.php'; require_once __DIR__.'/auth/os-menu-v19450.php'; require_once __DIR__.'/auth/os-kodufoto-v20500.php'; /* v20.5: website photos */ require_once __DIR__.'/auth/os-menuuleht-v203000.php'; /* v20.30: Menüü, one page per product, «?», allergens, campaign steps */ // v19.45: Menüü + «Pildista neid» // v19.36: «Pildista» on recipes, lessons and offers // v19.32: Frantsiisitasu, kuud, tootegrupid, lisandid, partneritele, pitseeria kuuaruanne // v19.28: Frantsiis (Koolitus, Lepingud, Partnerid, Pakkumised)
require_once __DIR__.'/auth/koopia-v215900.php'; // v21.0.61: Tervis tells the last copy
$GLOBALS['pp19100_who']='omanik'; // every change made through the OS is the owner's (a Juhataja changes nothing)
// v18.94: the platform has its own address; the old link (kitchen menu, phone icon, bookmarks) forwards there.
if(!defined('PP1894_OS')){$q=(string)($_SERVER['QUERY_STRING']??'');header('Cache-Control: no-store');header('Location: os/'.($q!==''?'?'.$q:''),true,302);exit;}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
require_once __DIR__.'/auth/hop-v216000.php';if(($_GET['gmail']??'')!=='cb')pp216000_go('PEETRI_OS','PEETRI_OWNER'); // v21.0.60: opened from a chat: the cookies come with our own step
pp_start();
// v19.53: Google sends the owner back here after «Ühenda Gmail». The OS cookie is SameSite=Strict and does not come along,
// so the one-time state (kept on the server) proves the request; then a same-site step back into the OS with the cookie.
if(($_GET['v']??'')==='kaebused'&&($_GET['gmail']??'')==='cb'&&is_string($_GET['state']??null)){
    $kbErr=is_string($_GET['code']??null)&&strlen($_GET['code'])<2000?pp19530_connect_finish($_GET['code'],$_GET['state']):'gtoken';
    $kbTo='./?v=kaebused&seaded=1&ok='.($kbErr===''?'kbgok':'kb'.$kbErr).'#gmail';
    echo '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url='.htmlspecialchars($kbTo,ENT_QUOTES).'"><title>Gmail</title><p><a href="'.htmlspecialchars($kbTo,ENT_QUOTES).'">Jätka</a></p>';exit;
}
$e=static fn($v):string=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$post=($_SERVER['REQUEST_METHOD']??'GET')==='POST';
$csrfOk=$post&&pp_csrf_valid((string)($_POST['csrf']??''));
$msg='';$bad=false;
if($post&&($_POST['action']??'')==='owner-logout'&&$csrfOk){unset($_SESSION['pp_owner_at']);pp1894_manager_logout();if(!isset($_POST['mgr']))pp18490_owner_device_forget();header('Location: ./',true,303);exit;}
if($post&&($_POST['action']??'')==='owner-login'){
    if(!$csrfOk){$msg='Vigane päring. Proovi uuesti.';$bad=true;}
    elseif(!pp_limit_attempts()){http_response_code(429);$msg='Liiga palju katseid. Proovi 15 minuti pärast.';$bad=true;}
    // v19.71 (2): at most 20 wrong passwords per hour on this page from the whole internet (not only per IP)
    elseif(pp19710_account_blocked('os')){http_response_code(429);$msg='Parooli on proovitud liiga palju kordi. Proovi tunni aja pärast.';$bad=true;pp19710_login_log('?',false);}
    elseif(pp1847_owner_login((string)($_POST['password']??''),!empty($_POST['remember']))){pp1894_manager_logout();pp19710_account_ok('os');pp_limit_giveback();pp19710_login_log('omanik',true);header('Location: '.pp212400_go($_POST),true,303);exit;}
    elseif(pp1894_manager_login((string)($_POST['password']??''))){pp19710_account_ok('os');pp_limit_giveback();pp19710_login_log('juhataja',true,(string)(pp1894_managers()[(string)($_SESSION['pp1894_mgr']??'')]['name']??''));header('Location: '.pp212400_go($_POST),true,303);exit;} // v18.94 (6): Juhataja
    else{$msg='Vale parool.';$bad=true;pp19710_account_fail('os');pp19710_login_log('?',false);}
}
// v18.94 (6): $boss = the owner (everything), $mgr = a Juhataja (sees own pizzerias, changes nothing). $owner = may look.
$boss=pp1847_owner_ok(); // v19.71 (3): both also end a session older than «Logi kõik seadmed välja»
$mgr=$boss?null:pp1894_manager();
if($boss)pp1894_manager_logout();
$owner=$boss||$mgr!==null;
$GLOBALS['pp1894_only']=$mgr?$mgr['ids']:null;
$hasPassword=pp1847_owner_hash()!==null;
if($post&&$owner)header_register_callback('pp206500_mark');elseif($owner&&!$post){pp206500_take();pp206500_size(($_GET['v']??'')==='veel');} // v20.65 (269): the next page tells how it went
if($owner)pp212500_open($boss&&!$post); // v21.0.25: before the first read or save: a damaged file gets its copy back
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='ko-tagasi'){$ok125=pp212500_back(is_string($_POST['mis']??null)?$_POST['mis']:'',is_string($_POST['paev']??null)?$_POST['paev']:'');pp206500_say($ok125,$ok125?'Võetud varukoopiast tagasi.':'Selle päeva koopiat pole. Midagi ei muutunud.');header('Location: ./?v=pitseeriad#andmed',true,303);exit;}
// v19.25: the one thing a Juhataja may do — confirm the brand book (own record, changes nothing else)
if($post&&$csrfOk&&$mgr!==null&&($_POST['action']??'')==='bb-ok'){pp206500_say(pp19250_accept($mgr,'brand'),'Kinnitatud.');header('Location: ./?v=brand#kinnitus',true,303);exit;}
if($post&&$csrfOk&&$mgr!==null&&($_POST['action']??'')==='rc-ok'){pp206500_say(pp19250_accept($mgr,'retseptid'),'Kinnitatud.');header('Location: ./?v=retseptid#kinnitus',true,303);exit;}
// v19.28: Koolitus — who passed a lesson: a Juhataja for own pizzerias, the owner for all
if($post&&$csrfOk&&$owner&&in_array($_POST['action']??'',['kl-add','kl-del'],true)){
    $sc=pp19280_scope_ids();$lid=(string)($_POST['l']??'');
    if($_POST['action']==='kl-add')pp206500_say(pp19280_done_add($lid,(int)($_POST['p']??0),(string)($_POST['n']??''),$sc));
    else pp206500_say($k53=pp19280_done_del($lid,(int)($_POST['p']??0),(string)($_POST['n']??''),(int)($_POST['at']??0),$sc),$k53?'Kustutatud.':'Seda nime siin enam ei ole.');
    header('Location: ./?v=fr&s=koolitus&id='.(pp19280_id_ok($lid)?$lid:'').'#labinud',true,303);exit;
}
// v20.47 (147): the exam. A Juhataja opens it for own pizzerias, questions are changed only by the owner (checked inside)
if($post&&$csrfOk&&$owner&&($_POST['action']??'')==='ks43'){header('Location: ./?'.ppfr_exam_post($_POST,pp19280_scope_ids(),$boss,pp_csrf()),true,303);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='tk43'){header('Location: ./?'.ppfr_path_post($_POST,pp19280_today()),true,303);exit;} // (146)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='rm43'){header('Location: ./?'.ppfr_book_post($_POST,$_FILES),true,303);exit;} // (148)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='yl54'){require_once __DIR__.'/auth/os-pass-v19750.php';header('Location: ./?'.ppyl_post($_POST,pp19280_scope_ids()),true,303);exit;} // v20.54 (221)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='fk59'){header('Location: ./?'.ppfk_post($_POST,pp19280_scope_ids()),true,303);exit;} // v20.59 (253)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='fa69'){header('Location: ./?'.ppfa_post($_POST),true,303);exit;} // v20.69 (291)(292)
if($boss&&!$post&&in_array($_GET['v']??'',['frantsiis','fr','karbid'],true))pp209950_supplier(); // Kulukaubandus, once
// v20.6: show / hide the samples in empty sections
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='nd206'){pp206500_say(pp20600_set(!empty($_POST['on'])));header('Location: ./?v=pitseeriad#andmed',true,303);exit;}
// v19.28: Frantsiis sections — only the owner writes them
if($post&&$csrfOk&&$boss&&in_array($_POST['action']??'',['fr-save','fr-del','fr-seed','fr-demo-add','fr-demo-del'],true)){
    $a=(string)$_POST['action'];$frs=(string)($_POST['s']??'');if(!isset(PP19280_SECTIONS[$frs]))$frs='koolitus';$frid=(string)($_POST['id']??'');
    if($a==='fr-seed'){pp19280_seed();header('Location: ./?v=fr&s=partnerid',true,303);exit;}
    if($a==='fr-demo-add'){pp19280_demo_add(pp19280_scope_ids());pp206500_say(true,'Näidised lisatud.');header('Location: ./?v=frantsiis',true,303);exit;} // v19.29: examples for the demo
    if($a==='fr-demo-del'){$s65=!empty($_POST['sure']);if($s65)pp19280_demo_remove();pp206500_say($s65,$s65?'Näidised eemaldatud.':'Märgi enne linnuke.');header('Location: ./?v=frantsiis',true,303);exit;}
    if($a==='fr-del'){$s65=!empty($_POST['sure']);$d65=$s65&&pp19280_delete($frs,$frid);pp206500_say($d65,$d65?'Kustutatud.':($s65?'':'Märgi enne linnuke.'));header('Location: ./?v=fr&s='.$frs,true,303);exit;}
    [$nid,$err]=pp19280_save($frs,$frid,$_POST,$_FILES,pp19280_scope_ids());
    if($nid==='')$q='&id='.(pp19280_id_ok($frid)?$frid.'&muuda=1':'uus').'&err='.$err;else $q='&id='.$nid.($err!==''?'&muuda=1&err='.$err:'');
    if($err==='')pp206500_say(true);
    header('Location: ./?v=fr&s='.$frs.$q,true,303);exit;
}
// v19.48: Esitlus partnerile — only the owner writes it
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='es-save'){$ok=pp19480_save($_POST);header('Location: ./?v=esitlus'.($ok?(empty($GLOBALS['pp215300_mail'])?'&ok=1':'&muuda=1&err=2'):'&muuda=1&err=1'),true,303);exit;}
if($post&&$boss&&!$_POST&&(int)($_SERVER['CONTENT_LENGTH']??0)>0){$msg='Fail on liiga suur. Server lubab kuni '.ini_get('post_max_size').'.';$bad=true;} // v19.28: upload over post_max_size
// v19.36: «Pildista» — one photo, saved at once (owner only)
if($post&&$csrfOk&&$boss&&in_array($_POST['action']??'',['rc-photo','fr-photo','mn-snap'],true)){
    $pf=isset($_FILES['photo'])&&is_array($_FILES['photo'])?$_FILES['photo']:null;
    if($_POST['action']==='mn-snap'){[$rid,$err]=pp19450_snap_new((string)($_POST['name']??''),$pf); // v19.45: «Pildista neid», no recipe yet
        header('Location: ./?v=retseptid&foto='.($err===''?'1':'0').'#mn450',true,303);exit;}
    if($_POST['action']==='rc-photo'&&($_POST['back']??'')==='list'){$err=pp19360_rc_photo((string)($_POST['r']??''),$pf); // v19.45: back to the list
        header('Location: ./?v=retseptid&foto='.($err===''?'1':'0').'#mn450',true,303);exit;}
    if($_POST['action']==='rc-photo'){$rid=(string)($_POST['r']??'');$err=pp19360_rc_photo($rid,$pf);if($err==='')pp206500_say(true,'Foto salvestatud.');
        header('Location: ./?v=retsept&r='.(pp19251_id_ok($rid)?$rid:'').($err!==''?'&muuda=1&err='.$err:''),true,303);exit;}
    $frs=(string)($_POST['s']??'');$frid=(string)($_POST['id']??'');$err=pp19360_fr_photo($frs,$frid,$pf);if($err==='')pp206500_say(true,'Foto salvestatud.');
    if(!isset(PP19280_SECTIONS[$frs]))$frs='koolitus';
    header('Location: ./?v=fr&s='.$frs.'&id='.(pp19280_id_ok($frid)?$frid:'').($err!==''?'&muuda=1&err='.($err==='big'?'frbig':'frfile'):''),true,303);exit;
}
// v20.32: allergens and grams of all pizzas, ticks of «Lülitite kontroll» — only the owner
if($post&&$csrfOk&&$boss&&in_array($_POST['action']??'',['al-save','g-save','k-save'],true)){
    $b32=in_array($_POST['b']??'',['peetri','pappa','lisandid'],true)?(string)$_POST['b']:'peetri';
    if($_POST['action']==='al-save'){header('Location: ./?v=allergeenid&b='.$b32.'&ok='.(pp203200_al_post($_POST)?'1':'0'),true,303);exit;}
    if($_POST['action']==='g-save'){header('Location: ./?v=grammid&b='.$b32.'&ok='.pp203200_g_post($_POST),true,303);exit;}
    $ok32=pp203200_k_post($_POST,array_map(static fn($l)=>(int)$l['id'],pp_locations()),(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d'));
    header('Location: ./?v=kontroll&ok='.($ok32?'1':'0'),true,303);exit;
}
if($post&&$csrfOk&&$boss&&in_array($_POST['action']??'',['rc-fail','rc-fail-ok','rc-fail-muu'],true)){header('Location: ./?'.pp209900_post($_POST,isset($_FILES['fail'])&&is_array($_FILES['fail'])?$_FILES['fail']:null),true,303);exit;} // v20.99: recipes from a file
// v19.25: Retseptid — only the owner writes them
if($post&&$csrfOk&&$boss&&in_array($_POST['action']??'',['rc-add','rc-save','rc-del'],true)){
    $a=(string)$_POST['action'];$rid=(string)($_POST['r']??'');
    if($a==='rc-add'){$rid=pp19251_add((string)($_POST['name']??''));header('Location: ./?v='.($rid!==''?'retsept&r='.$rid.'&muuda=1':'retseptid'),true,303);exit;}
    if($a==='rc-del'){$s65=!empty($_POST['sure']);$d65=$s65&&pp19251_delete($rid);pp206500_say($d65,$d65?'Retsept kustutatud.':($s65?'':'Märgi enne linnuke.'));header('Location: ./?v=retseptid',true,303);exit;}
    $f=isset($_FILES['photo'])&&is_array($_FILES['photo'])?$_FILES['photo']:null;
    $err=pp19251_save($rid,$_POST,$f);if($err==='')pp206500_say(true);
    header('Location: ./?v=retsept&r='.(pp19251_id_ok($rid)?$rid:'').($err!==''?'&muuda=1&err='.$err:''),true,303);exit;
}
// v19.53: Kaebused — the owner for all, a Juhataja answers the complaints of his own pizzerias
$kbScope=$boss?array_map(static fn($l)=>(int)$l['id'],pp_locations()):($mgr?array_values(array_map('intval',(array)$mgr['ids'])):[]);
if($post&&$csrfOk&&$owner&&str_starts_with((string)($_POST['action']??''),'kb-')){$kbGo=pp19530_post($boss,$kbScope,$boss?'omanik':(string)$mgr['name']);if($kbGo!==null){header('Location: '.$kbGo,true,303);exit;}}
// v20.38: screens in the pizzerias (auth/os-ekraanid-v203800.php), only the owner changes them
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='ek-save'){header('Location: ./?'.pp203800_post($_POST,$kbScope),true,303);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='laual92'){header('Location: ./?v=trykised&osa=laud&id='.(int)(is_scalar($_POST['id']??null)?$_POST['id']:0).'&ok92='.pp219200_save($_POST).'#laual92',true,303);exit;} // v21.0.92 (301)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='tr-ajad'){header('Location: ./?'.pp203900_hours_save($_POST,$kbScope,new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'))),true,303);exit;} // v20.39
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='toob-save'){header('Location: ./?'.pp217200_post($_POST,$kbScope,time()),true,303);exit;} // v21.0.72
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='kk-save'){header('Location: ./?'.pp205500_post($_POST,time()),true,303);exit;} // v20.55 (195)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='ra-save'){header('Location: ./?'.pp206100_post($_POST,time()),true,303);exit;} // v20.61 (238)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='bk-link'){pp206500_say(pp203900_bk_set(!empty($_POST['on'])));header('Location: ./?v=brand#kaust39',true,303);exit;}
// v20.45: the owner's photos (126), prices on prints (125)
if($post&&$boss&&($_POST['action']??'')==='ft-fail'){header('Content-Type: application/json; charset=utf-8');echo json_encode($csrfOk?pp204500_f_upload($_POST,(array)($_FILES['f']??[])):['err'=>'Leht on vana. Laadi see uuesti.'],JSON_UNESCAPED_UNICODE);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='ft-save'){header('Location: ./?'.pp204500_f_post($_POST),true,303);exit;}
// v20.53: is a campaign ready (206), order for a print shop (208)
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='vl53'){header('Location: ./?'.pp205300_post($_POST,$kbScope),true,303);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='tl53b'){header('Location: ./?'.pp205300_order_post($_POST),true,303);exit;}
if($post&&$boss&&($_POST['action']??'')==='tl53'){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>$csrfOk&&pp205300_order_save($_POST,$kbScope)!=='']);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='hd-del'){header('Location: ./?'.pp204500_forget($_POST,$kbScope),true,303);exit;}
if($post&&$owner&&($_POST['action']??'')==='hd-note'){$n43=[];foreach(pp_locations() as $l)$n43[(int)$l['id']]=(string)$l['name'];foreach(pp1847_overrides()['names'] as $i=>$n)$n43[(int)$i]=(string)$n;
    header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>$csrfOk&&pp204500_note($_POST,$kbScope,static fn(int $i):string=>$n43[$i]??'',time())]);exit;}
// v21.0.34: the file of the concept «3.0» (owner only)
if($post&&$boss&&($_POST['action']??'')==='sait-fail'){header('Content-Type: application/json; charset=utf-8');echo json_encode($csrfOk?pp213400_upload($_POST,(array)($_FILES['f']??[])):['err'=>'Leht on vana. Laadi see uuesti.'],JSON_UNESCAPED_UNICODE);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='sait-del'){$s134=!empty($_POST['sure']);$d134=$s134&&pp213400_delete();pp206500_say($d134,$d134?'Sait 3.0 eemaldatud.':($s134?'':'Märgi enne linnuke.'));header('Location: ./?v=koduleht#sait30',true,303);exit;}
if($post&&$csrfOk&&$boss&&($_POST['action']??'')==='sait-valik'){$d136=pp213600_post($_POST,(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d'));pp206500_say($d136,$d136?'Avaleht salvestatud.':'');header('Location: ./?v=koduleht#sait30',true,303);exit;} // v21.0.36
if($post&&$boss&&($_POST['action']??'')==='ek-fail'){header('Content-Type: application/json; charset=utf-8');echo json_encode($csrfOk?pp203800_upload($_POST,(array)($_FILES['f']??[]),(string)($_POST['k']??'')):['err'=>'Leht on vana. Laadi see uuesti.'],JSON_UNESCAPED_UNICODE);exit;}
// v20.44 (139): the owner and every Juhataja keep their own order of Täna
if($post&&$csrfOk&&$owner&&in_array($_POST['action']??'',['lehed64','aruanded64'],true)){header('Location: ./?'.pp206400_post($_POST,pp204200_login($mgr)),true,303);exit;} // v20.73 (262)(263)
if($post&&$csrfOk&&$owner&&($_POST['action']??'')==='tana42'){header('Location: ./?'.pp204200_post($_POST,pp204200_login($mgr),$boss),true,303);exit;}
if($post&&!$boss&&$csrfOk&&$mgr!==null){header('Location: ./',true,303);exit;} // a manager never changes anything
if($post&&$owner&&!$csrfOk&&$_POST&&!in_array($_POST['action']??'',['owner-login','owner-logout'],true)){ // v21.0.24: a page from before the last login: said, not silently ignored
    pp206500_say(false,PP212400_LOST);$back212=pp212400_back((string)($_SERVER['QUERY_STRING']??''));header('Location: ./'.($back212!==''?'?'.$back212:''),true,303);exit;}
// v18.48: «Kodulehel otsas» lives inside the Punktid cards now; an old ?v=kodulehel link just opens Punktid.
if($owner&&($_GET['v']??'')==='menuu'){header('Location: ./?v=trykised&osa='.(($_GET['paber']??'')==='a3'?'suur':'menuu').'#valik64',true,302);exit;} // v20.99.9: one printed menu, in Trükised; the old address keeps working
ob_start('pp218800_pack'); // v21.0.88: gzip, outside of the line below
// v21.0.71: a page that refreshes itself asks with the mark of what it already shows; nothing new = an empty 204 instead of the same page again
if(($_SERVER['HTTP_X_PP_LIVE']??'')==='1')ob_start(static function(string $b):string{$t=md5($b);if(headers_sent())return $b;header('X-PP-Tag: '.$t);if(http_response_code()===200&&hash_equals($t,(string)($_SERVER['HTTP_X_PP_HAVE']??''))){http_response_code(204);return '';}return $b;});
$view=(string)($_GET['v']??'punktid');if(!in_array($view,['punktid','hommik','toob','kalender','paevapilt','aastapilt','aruanne','tooted','tainas','kohad','pitseeriad','kuu','excel','video','brand','veel','koht','retseptid','retsept','rc-img','frantsiis','fr','fr-file','muuk','tervis','esitlus','kaebused','kaebus','kb-img','koduleht','kampaaniad','plakat','uus','arved','ekraan','aasta','toode','hinnad','grammid','allergeenid','ost','karbid','kontroll','trykised','ekraanid','ek-fail','ft-img','kkk','raske','teekond','eksam','raamat','kaart','yleandmine','votjad','sait'],true))$view='punktid';
if($view==='sait'){if($boss)pp213400_send();if($mgr)$view='punktid';} // v21.0.34: the owner only; without a login the login page, then back here
if($view==='koduleht'&&($_GET['osa']??'')==='menuu')$view='hinnad'; // v20.30: moved to Menüü, the old address keeps working
if($view==='koduleht'&&$mgr)$view='kohad'; // v21.0.33: the owner has a page of its own again, a Juhataja sees his rows
if($mgr&&in_array($view,['pitseeriad','video','toob','raske','uus','arved','grammid','allergeenid','kontroll','teekond','kaart','yleandmine','votjad','kkk'],true))$view='punktid';
if($owner&&$boss&&$view==='raske'&&isset($_GET['eel'])){define('PP206100_EEL',1);require __DIR__.'/raske.php';exit;} // v20.61 (238)
if($boss&&$view==='votjad'&&($_GET['fail']??'')==='raamat')ppfa_book_send(is_string($_GET['b']??null)?$_GET['b']:''); // v20.69 (293)
if($owner&&$view==='raamat'&&is_string($_GET['foto']??null))ppfr_book_send($_GET['foto']); // v20.47 (148)
if($view==='excel'&&!$owner)$view='punktid';
if($boss&&in_array($view,['retseptid','toode','frantsiis','esitlus','grammid','allergeenid','raamat','trykised'],true))pp20500_seed(); // v20.5: pizzas and photos of the website, once per release of the list
if($boss&&$view==='ek-fail')pp203800_send(is_string($_GET['m']??null)?$_GET['m']:''); // v20.38
if($view==='ek-fail')$view='punktid';
if($owner&&$view==='ft-img')pp204500_f_send($_GET['f']??'',($_GET['s']??'')==='1'); // v20.45 (126)
$GLOBALS['pp204500_ids']=$kbScope; // v20.45 (125): the number on the tab Trükised
if($owner&&$view==='rc-img')pp19251_send_img((string)($_GET['r']??''),($_GET['s']??'')==='1'); // v19.25: recipe photo, logged-in only
if($boss&&$view==='arved'&&is_string($_GET['pdf']??null)){$nm96=[];foreach(pp_locations() as $l)$nm96[(int)$l['id']]=(string)$l['name'];pp19965_download($_GET['pdf'],static fn(int $i):string=>$nm96[$i]??('Pitseeria '.$i));} // v19.96: invoice PDF
if($owner&&$view==='kb-img')pp19530_send_img($boss,$kbScope); // v19.53: complaint photo, own pizzerias only
if($owner&&isset($_GET['ok'])&&is_string($_GET['ok'])&&isset(PP19530_OK[$_GET['ok']])){$msg=PP19530_OK[$_GET['ok']];$bad=in_array($_GET['ok'],PP19530_BAD,true);} // v19.53
if($mgr&&!isset($_GET['v']))$view=pp211500_first($mgr,$kbScope); // v19.28 (6): a Juhataja lands on Frantsiis («Sinu ülesanded»)
if($owner&&$view==='fr-file'){ // v19.28: photo / PDF of a Frantsiis record, logged-in only; contracts only of own pizzerias
    $frs=(string)($_GET['s']??'');$frid=(string)($_GET['id']??'');$frRec=pp19280_all($frs)[$frid]??null;
    if(!$frRec||($frs==='lepingud'&&!in_array($frRec['pid'],pp19280_scope_ids(),true))||($frs==='pakkumised'&&!$boss&&$frRec['until']<pp19280_today())){http_response_code(404);exit;}
    pp19280_send($frs,$frid,($_GET['k']??'')==='pdf'?'pdf':'photo');
}

// Pizzerias tab: add / hide / show / rename
const PP1847_OK=['add'=>'Lisatud sisselogimise nimekirja algusesse.','hide'=>'Peidetud sisselogimise nimekirjast.','show'=>'Jälle nähtav.','renamed'=>'Nimi muudetud.','restored'=>'Algne nimi taastatud.','brand'=>'Bränd muudetud. Köögi tahvel näeb seda pärast lehe värskendamist.',
 'copied'=>'Lülitid kopeeritud teistele pitseeriatele (Wolt kuller jäi igaühel endiseks).','goal'=>'Kuu eesmärk salvestatud.','goalbad'=>'Eesmärk peab olema summa eurodes, näiteks 15000.',
 'many'=>'Valitud pitseeriad on lisatud. Nad on nüüd nimekirjas üleval: saada igaühele „Seadistus” link või QR.','many0'=>'Midagi ei valitud.',
 'son'=>'Lüliti on sees. Köök kasutab seda kohe.','sms'=>'SMS-i seaded salvestatud.','smsbad'=>'Ei saanud salvestada.','smspart'=>'Salvestatud, aga SMS-i hind või saatja e-post oli vigane ja jäi endiseks.','smstest'=>'Proov-SMS saadetud. Vaata telefoni.','smstestbad'=>'Proov-SMS ei läinud. Vaata allpool viga.','smsnum'=>'Telefoninumber pole õige (nt 5123 4567 või +372 5123 4567).','soff'=>'Lüliti on väljas.','forgot'=>'Teised seadmed unustatud. See seade jääb meelde.',
 'notice'=>'Teadaanne saadetud. Köögi tahvlid näevad seda 2 minuti jooksul.','notice0'=>'Teadaanne eemaldatud.','task'=>'Ülesanne lisatud. Köök näeb seda 2 minuti jooksul.','taskbad'=>'Kirjuta ülesanne.','taskdel'=>'Ülesanne kustutatud.','note'=>'Päeva märge salvestatud.','notebad'=>'Vali päev.','contacts'=>'Kontaktid salvestatud. Köök näeb neid Halduskeskuses.','contactsbad'=>'Ei saanud salvestada (private_data).',
 'mgr'=>'Juhataja lisatud. Ta avab sama aadressi oma parooliga.','mgrdel'=>'Juhataja kustutatud. Tema sisselogimine lõppes.','mgrname'=>'Kirjuta juhataja nimi.',
 'sched'=>'Lahtiolekuaeg salvestatud. Köögi tahvel paneb pitseeria kodulehel KINNI väljaspool seda aega.','sched0'=>'Lahtiolekuaeg eemaldatud: kodulehe ajad kehtivad.','schedtime'=>'Kontrolli kellaaegu: „kuni” peab olema hiljem kui „alates”, näiteks 11:00 ja 21:00.','schedbad'=>'Ei saanud salvestada (private_data).',
 'r70close'=>'KINNI saadetud. Köögi tahvel paneb pitseeria kodulehel kinni umbes minuti jooksul.','r70open'=>'Avamine saadetud. Köögi tahvel avab pitseeria kodulehel umbes minuti jooksul.',
 'r70wait'=>'Ooteaeg saadetud. Köögi tahvel võtab selle 30 sekundi jooksul.','r70reload'=>'Tahvel värskendab ennast 30 sekundi jooksul.','r70test'=>'Proovitšekk saadetud. Printer prindib selle 30 sekundi jooksul.',
 'r70phone'=>'Köögi telefon salvestatud.','r70kout'=>'Kõik selle pitseeria tahvlid on välja logitud. Köök logib parooliga uuesti sisse.',
 'r75many'=>'Paroolid salvestatud krüpteeritult. OS proovib neid järjest, see võtab kuni paar minutit.','r75none'=>'Ühtegi parooli polnud kirjutatud.','r75set'=>'Parool salvestatud krüpteeritult. OS loeb tellimused kodulehelt ise.','r75del'=>'Parool kustutatud. OS loeb kodulehelt ainult siis, kui tahvel on sees olnud.','r75bad'=>'Parooli ei saanud salvestada (võti puudub või parool tühi).',
 'osout'=>'Kõik seadmed on välja logitud. See seade jäi sisse.','r70task'=>'Saadetud. Köök näeb seda tahvlil 2 minuti jooksul ja vajutab „Tehtud”.',
 'memo'=>'Lisatud meelespeale.','memo0'=>'Tehtud, eemaldatud.','memobad'=>'Kirjuta, mida meelde tuletada.','memomany'=>'Meelespeal on juba 30 rida.','memofail'=>'Ei saanud salvestada (private_data).',
 'mgrpw'=>'Parool peab olema vähemalt 10 märki.','mgrids'=>'Vali vähemalt üks pitseeria.','mgrsame'=>'See parool on juba kasutusel. Vali teine.','mgrmany'=>'Juhatajaid on juba 20.','mgrbad'=>'Ei saanud salvestada (private_data).'];
// v18.61: the five per-pizzeria site switches (same private_data files the kitchen's Halduskeskus uses)
const PP1861_SWITCHES=[
 'status'=>['Tellimused kodulehele','„Võta vastu”, „Valmis” ja „Üle antud” lähevad ka kodulehele. Klient näeb oma tellimuse seisu.'],
 'wait'=>['Ooteaeg kodulehele','Köögi päises valitud ooteaeg muutub ka kodulehel.'],
 'wolt'=>['Wolt kuller','Kulleriga tellimusel kutsub „Võta vastu” Wolt Drive kulleri. Töötab koos „Tellimused kodulehele”. Kus on oma kuller, jäta välja.'],
 'dough'=>['Tainas Peetrile','Taignatellimus läheb ka Peetri Pizza süsteemi, mitte ainult meie nimekirja.'],
 'bonus'=>['Boonused','Kliendi QR ja pitsatükid töötavad päriselt Peetri Pizza boonussüsteemis.'],
 'pause'=>['Pitseeria kodulehel sisse/välja','Robinsoni OS paneb pitseeria kodulehel kinni või avab (Pitseeriad → Pane kinni, Lahtiolekuaeg). Köök näeb ainult olekut ega saa ise kinni panna. Kinni ajal ei saa kliendid tellida ja köögi päises on „Kodulehel KINNI”.'],
 'reopen'=>['Ava ise 15 min pärast','Kui pitseeria on lahtiolekuajal kodulehel kinni ja seda ei pannud kinni Robinsoni OS ega lahtiolekuaeg (näiteks Peetri paneelist), avab köögi tahvel selle 15 minuti pärast ise uuesti.'],
 'otsas'=>['Otsas kodulehele','Kui köök märgib Tooted lehel lisandi, dipi või joogi „Otsas”, ei saa klient seda kodulehel tellida. „Saadaval” lubab jälle.'],
 'notify'=>['SMS kliendile','„Võta vastu” saadab kliendile SMS-i: kinnitatud, valmib umbes kell … ja link, kus näeb olekut. „Valmis” saadab: tellimus on valmis. Kulleriga tellimusel ainult kinnitus. SMS maksab (Seaded → SMS kliendile).'],
 'ossend'=>['OS saadab ise','Robinsoni OS saadab kodulehele ise, ilma köögi tahvlita: Pane kinni, Ava, Ooteaeg, Lahtiolekuaeg ja Otsas. Kasutab „OS loeb ise” parooli või tahvli sisselogimist. Iga lüliti (Pitseeria kodulehel, Ooteaeg, Otsas) peab ka ise sees olema.'], // v19.86
];
// v19.7 (owner 15.12 «Pitseeriad … сделать полезным»): per-pizzeria settings live in Pitseeriad now. Their forms carry
// back=kohad, so every old handler below (switch, brand, rename, hide, sched-save, copy-switches) returns to that pizzeria there.
if($owner&&$post&&($_POST['back']??'')==='kohad'){
    $bk70=(int)($_POST['id']??0);
    header_register_callback(static function()use($bk70):void{
        pp206500_mark();
        foreach(headers_list() as $h){if(stripos($h,'Location:')!==0)continue;
            $loc=trim(substr($h,9));if(!str_contains($loc,'?v=pitseeriad'))return;
            $q=parse_url(str_replace('./','/',$loc),PHP_URL_QUERY)??'';parse_str($q,$qa);
            header('Location: ./?v=kohad'.($bk70>0?'&open='.$bk70:'').(isset($qa['ok'])&&is_string($qa['ok'])?'&ok='.rawurlencode($qa['ok']):'').($bk70>0?'#k'.$bk70:''),true,303);}
    });
}
// v19.7: one pizzeria, one tap: KINNI / Ava, Ooteaeg, Värskenda tahvel, Proovitšekk, kitchen phone, a line to the kitchen
if($boss&&$post&&$csrfOk&&($_POST['action']??'')==='r70'){
    $id=(int)($_POST['id']??0);$w=(string)($_POST['what']??'');$code='';
    if($id>0&&in_array($id,array_map(static fn($l)=>(int)$l['id'],pp_locations()),true)){
        if(in_array($w,['close30','close60','closeday'],true))$code=pp1970_close($id,substr($w,5)==='30'?'30':(substr($w,5)==='60'?'60':'day'))?'r70close':'';
        elseif($w==='open')$code=pp1970_open($id)?'r70open':'';
        elseif($w==='wait')$code=pp1970_wait($id,(int)($_POST['m']??0))?'r70wait':'';
        elseif($w==='reload')$code=pp1970_reload($id)?'r70reload':'';
        elseif($w==='test')$code=pp1970_test($id)?'r70test':'';
        elseif($w==='phone')$code=pp1970_phone_save($id,(string)($_POST['phone']??''))?'r70phone':'';
        elseif($w==='kout'){pp19710_kitchen_logout($id);$code='r70kout';pp19100_log($id,'kout');} // v19.71 (4): stolen / lost tablet
        elseif($w==='task'){$txt=(string)($_POST['text']??'');$code=trim($txt)===''?'taskbad':(pp1881m_task_add($txt,'',[$id])?'r70task':'');}
        // v19.10: Muudatused
        if($code==='r70close')pp19100_log($id,'close',substr($w,5)==='30'?'30':(substr($w,5)==='60'?'60':'day'));
        elseif($code==='r70open')pp19100_log($id,'open');
        elseif($code==='r70wait')pp19100_log($id,'wait',(string)(int)($_POST['m']??0));
        // v19.86: ✓ / ✗ «Kas klient näeb?» and «OS saadab ise» carries it out at once (only with that switch ON)
        if(in_array($code,['r70close','r70open','r70wait'],true)){pp19860_check_add($id,$code==='r70close'?'close':($code==='r70open'?'open':'wait'),$code==='r70wait'?(int)($_POST['m']??0):null);pp19860_now([$id]);}
    }
    if(($_POST['back']??'')==='tervis'){header('Location: ./?v=tervis'.($code!==''?'&ok='.$code:'').($id>0?'&t='.$id.'#t'.$id:''),true,303);exit;} // v19.44: Proovitšekk from Tervis
    header('Location: ./?v=kohad'.($id>0?'&open='.$id:'').($code!==''?'&ok='.$code:'').($id>0?'#k'.$id:''),true,303);exit;
}
// v19.86 owner 23.12 «управление сайтом», «Берем все»: Koduleht — KINNI / Ava for many, Otsas from OS
if($boss&&!$mgr&&$post&&$csrfOk&&($_POST['action']??'')==='r86'){
    $q86=pp19860_post($_POST,pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations())));
    header('Location: ./?v=koduleht&'.$q86.'#mitu96',true,303);exit;
}
// v19.95 owner 24.12 «акции, реклама, создание новых точек»: only our own files, nothing goes to the sites
// v20.41 (109, 110): pizza of the month, new pizza — our own files and an ordinary campaign
if($boss&&!$mgr&&$post&&$csrfOk&&($_POST['action']??'')==='m41'){
    $i41=pp19590_ids();$p41=[];foreach($i41 as $i)$p41[(int)$i]=pp1847_point((int)$i);
    header('Location: ./?'.pp204100_post($_POST,['ids'=>array_map('intval',$i41),'pts'=>$p41,'now'=>time(),'tz'=>new DateTimeZone('Europe/Tallinn')]),true,303);exit;
}
if($boss&&!$mgr&&$post&&$csrfOk&&in_array($_POST['action']??'',['k95','a95'],true)){
    header('Location: ./?'.($_POST['action']==='k95'?pp19950_post($_POST,pp19590_ids()):pp19951_post($_POST)),true,303);exit;
}
// v20.37 owner 25.12 (87): the plan of posts, our own file only
if($boss&&!$mgr&&$post&&$csrfOk&&($_POST['action']??'')==='r37'){
    header('Location: ./?'.pp203700_post($_POST,['ids'=>pp19590_ids(),'now'=>time(),'tz'=>new DateTimeZone('Europe/Tallinn')]),true,303);exit;
}
// v19.96 owner 24.12 «Го все»: pizza cost, Monday letter, franchise invoices, Google QR — our own files; only the letter leaves (Gmail, its own switch)
if($boss&&!$mgr&&$post&&$csrfOk&&in_array($_POST['action']??'',['o96','m96','i96','g96'],true)){
    $a96=(string)$_POST['action'];$n96=new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn'));$w96=is_string($_POST['what']??null)?$_POST:['what'=>'']+$_POST;
    if($a96==='o96')$q96=pp19962_post($w96);
    elseif($a96==='m96')$q96='v=pitseeriad&sec=kiri&ok96='.pp19964_post($w96,$n96);
    elseif($a96==='g96')$q96='v=pitseeriad&sec=google&ok96='.pp19966_post($w96,array_map(static fn($l)=>(int)$l['id'],pp_locations()));
    else{$p96=[];foreach(pp19280_scope_ids() as $i96)$p96[(int)$i96]=pp1847_point((int)$i96);$q96=pp19965_post($w96,$p96,$n96->format('Y-m-d'));}
    header('Location: ./?'.$q96,true,303);exit;
}
// v19.75 owner 23.12: the pizzeria password for «OS loeb ise» (encrypted, owner only, auth/os-pass-v19750.php)
if($boss&&!$mgr&&$post&&$csrfOk&&($_POST['action']??'')==='r75'){
    require_once __DIR__.'/auth/os-pass-v19750.php';
    $id=(int)($_POST['id']??0);$code='';
    if(($_POST['what']??'')==='many'){$code=pp212000_post($_POST,array_map(static fn($l)=>(int)$l['id'],pp_locations()));unset($_POST['pw']);header('Location: ./?v=kohad&ok='.$code.($code==='r75many'?'':'&paroolid=1#paroolid'),true,303);exit;} // v21.0.20
    if($id>0&&in_array($id,array_map(static fn($l)=>(int)$l['id'],pp_locations()),true)){
        if(($_POST['what']??'')==='del'){$code=pp19750_del($id)?'r75del':'';if($code)pp19100_log($id,'pass_del');}
        else{$code=pp19750_set($id,(string)($_POST['password']??''))?'r75set':'r75bad';if($code==='r75set')pp19100_log($id,'pass_set');}
    }
    unset($_POST['password']);
    header('Location: ./?v=kohad'.($id>0?'&open='.$id:'').($code!==''?'&ok='.$code:'').($id>0?'#k'.$id:''),true,303);exit;
}
// v20.48 (167): a one-time QR code that logs a new kitchen tablet in (owner only, auth/tahvel-qr-v204800.php)
if($boss&&!$mgr&&$post&&$csrfOk&&($_POST['action']??'')==='qr48'){
    require_once __DIR__.'/auth/os-pass-v19750.php';
    $id=(int)($_POST['id']??0);if(!in_array($id,array_map(static fn($l)=>(int)$l['id'],pp_locations()),true))$id=0;
    if($id>0){pp204800_qr_post($id);pp19100_log($id,'tahvel_qr');}
    header('Location: ./?v=kohad'.($id>0?'&open='.$id.'#uus48-'.$id:''),true,303);exit;
}
// v18.71 (owner 12.12 «массовое подключение»): add many pizzerias from the Peetri list at once, each with its brand
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='add-many'){
    $site=[];foreach(pp1815_upstream_list() as $u)if(is_array($u))$site[(int)$u['id']]=true;
    $pick=array_slice(array_values(array_unique(array_filter(array_map('intval',(array)($_POST['ids']??[])),static fn($x)=>$x>0&&isset($site[$x])))),0,100);
    $code='many0';
    if($pick){$o=pp1847_overrides();$br=(array)($_POST['brand']??[]);
        foreach($pick as $id){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));if(!in_array($id,$o['added'],true))$o['added'][]=$id;
            $b=(string)($br[$id]??'peetri');$o['brands'][$id]=$b==='pappa'?'pappa':'peetri';}
        $code=pp1847_save_overrides($o)?'many':'';
        if($code==='many')foreach($pick as $id)pp19100_log($id,'add');}
    header('Location: ./?v=uus'.($code!==''?'&ok='.$code:'').'#lisa',true,303);exit;
}
// v19.2.1: owner's Pappa list → one tap marks the suggested pizzerias as Pappa Pizza (only ids the form showed, only peetri → pappa)
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='pappa-guess'){
    $o=pp1847_overrides();$n21=0;
    $ch21=[];foreach(array_slice(array_map('intval',(array)($_POST['ids']??[])),0,100) as $id)if($id>0&&($o['brands'][$id]??'peetri')!=='pappa'){$o['brands'][$id]='pappa';$n21++;$ch21[]=$id;}
    $code=$n21&&pp1847_save_overrides($o)?'brand':'';
    if($code==='brand')foreach($ch21 as $id)pp19100_log($id,'brand','pappa');
    header('Location: ./?v=pitseeriad'.($code!==''?'&ok='.$code:''),true,303);exit;
}
// v18.71 (2): one pizzeria's site switches to all others (never Wolt kuller). v18.79: month goal removed (owner).
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='copy-switches'){
    $id=(int)($_POST['id']??0);$all=array_map(static fn($l)=>(int)$l['id'],pp_locations());$code='';
    if($id>0&&in_array($id,$all,true)){
        pp1871_copy_switches($id,$all);$code='copied';pp19100_log($id,'copy'); // each changed switch is logged by pp1843_set_switch
    }
    header('Location: ./?v=pitseeriad'.($code!==''?'&ok='.$code:'').'#p'.$id,true,303);exit;
}
// v19.36 owner 17.12 «включатели и выключатели начинок и товаров по точкам»: what one pizzeria does not sell
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='sell-save'){
    $id=(int)($_POST['id']??0);$all36=pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations()));
    $ok=$id>0&&in_array($id,$all36,true)&&pp19360_save_post($id,$_POST);
    if($ok){$o36=pp19360_get($id);pp19100_log($id,'sell',(string)(count($o36['toppings'])+count($o36['products'])));}
    header('Location: ./?v=muuk&id='.$id.($ok?'&ok=1':'').'#muuk36e',true,303);exit;
}
// v19.58 (4): «Võta kodulehelt» — off on the site for 7+ days → «Ei müü» (only our file; nothing goes to peetripizza.ee)
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='sell-auto'){
    $id=(int)($_POST['id']??0);$all58=pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations()));
    $todo58=$id===0?$all58:(in_array($id,$all58,true)?[$id]:[]);$since58=pp19580_since(pp1847_site_rows()['rows']??[]);$n58=0;
    foreach($todo58 as $pid){$k58=pp19580_auto((int)$pid,$since58);if($k58){$n58+=$k58;$o58=pp19360_get((int)$pid);pp19100_log((int)$pid,'sell',(string)(count($o58['toppings'])+count($o58['products'])));}}
    header('Location: ./?v='.($id===0?'tooted':'muuk&id='.$id).'&ok58='.$n58.($id===0?'#otsas81':'#muuk36e'),true,303);exit;
}
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='switch'){
    $id=(int)($_POST['id']??0);$what=(string)($_POST['what']??'');$on=($_POST['on']??'')==='1';
    $ok=$id>0&&isset(PP1861_SWITCHES[$what])&&in_array($id,array_map(static fn($l)=>(int)$l['id'],pp_locations()),true)&&pp1843_set_switch($id,$what,$on);
    header('Location: ./?v=pitseeriad'.($ok?'&ok='.($on?'son':'soff'):'').'#p'.$id,true,303);exit;
}
// v18.75: «SMS kliendile» — Messente account, what to send, test number (secret file outside the site folder when possible)
if($owner&&$post&&$csrfOk&&in_array($_POST['action']??'',['sms-save','sms-test'],true)){
    $s=pp1875_settings();$code='smsbad';
    if($_POST['action']==='sms-save'){
        $u=trim((string)($_POST['sms_user']??''));$pw=(string)($_POST['sms_pass']??'');
        if($u!==''||!empty($_POST['sms_clear']))$s['sms_user']=substr($u,0,120);
        if($pw!=='')$s['sms_pass']=substr($pw,0,200);
        if(!empty($_POST['sms_clear'])){$s['sms_user']='';$s['sms_pass']='';}
        $s['sender']=substr(preg_replace('/[^A-Za-z0-9 ._-]/','',(string)($_POST['sender']??''))??'',0,11);
        $s['accept']=!empty($_POST['accept']);$s['ready']=!empty($_POST['ready']);$s['link']=!empty($_POST['link']);
        $pr=trim((string)($_POST['price']??''));$part214=$pr!==''&&pp1929_price($pr)===null;if(!$part214)$s['price']=str_replace(',','.',$pr); // v19.29; v21.0.64: a wrong price or sender e-mail keeps the old one and says so
        $tp=trim((string)($_POST['test_phone']??''));
        if($tp!==''&&pp1875_phone($tp)===null){$code='smsnum';}
        else{$s['test_phone']=$tp===''?'':(string)pp1875_phone($tp);
            $s['email_on']=!empty($_POST['email_on']);$ef=trim((string)($_POST['email_from']??''));if($ef===''||filter_var($ef,FILTER_VALIDATE_EMAIL))$s['email_from']=$ef;else $part214=true;
            $code=pp1875_save_settings($s)?($part214?'smspart':'sms'):'smsbad';}
    }else{
        $to=pp1875_phone((string)($_POST['to']??''));
        if($to===null)$code='smsnum';
        elseif(!pp1875_sms_ready($s))$code='smstestbad';
        else{$r=pp1875_send_sms($s,$to,'Peetri Pizza: proov-SMS. Kui see tuli, siis klientide SMS töötab.');
            pp1875_journal(0,['n'=>'proov','a'=>'test','ch'=>'sms','to'=>pp1875_mask($to),'r'=>$r['ok']?'sent':'fail','e'=>$r['err']]);
            $code=$r['ok']?'smstest':'smstestbad';}
    }
    header('Location: ./?v=pitseeriad&ok='.$code.'#sms',true,303);exit;
}
// v18.98 (owner 14.12 «из ОС менять время открытия точек»): own opening hours per pizzeria → kitchen puts it KINNI on the site outside them
if($boss&&$post&&$csrfOk&&($_POST['action']??'')==='sched-save'){
    $id=(int)($_POST['id']??0);$code='schedbad';
    if($id>0&&in_array($id,array_map(static fn($l)=>(int)$l['id'],pp_locations()),true)){
        $code=pp1898_save($id,(array)($_POST['sf']??[]),(array)($_POST['st']??[]),(array)($_POST['sk']??[]));
        // v19.32: minutes before closing (this pizzeria / everyone)
        if(isset($_POST['stopall'])){$sp=(string)($_POST['stop']??'');$all32=(int)$_POST['stopall'];$own32=$sp===''?null:(int)$sp;
            $b32=pp19320_all();
            if(pp19320_save($id,$own32,$all32)&&($b32['all']!==$all32||($b32['p'][$id]??null)!==$own32))pp19100_log($id,'stop',($own32??$all32).' min');
            elseif(!in_array($all32,PP19320_CHOICES,true))$code='schedtime';}
        if($code===''){$S19=pp1898_point($id);$code=$S19?'sched':'sched0';pp19100_log($id,'sched',$S19?count($S19).' päeva oma aeg':'');}}
    header('Location: ./?v=pitseeriad&ok='.$code.'#p'.$id,true,303);exit;
}
// v18.90: Köögi kontaktid (shown in every kitchen's Halduskeskus)
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='contacts-save'){
    $ok90=pp1890_contacts_save((array)($_POST['cn']??[]),(array)($_POST['cp']??[]));
    header('Location: ./?v=pitseeriad&ok='.($ok90?'contacts':'contactsbad').'#kontaktid',true,303);exit;
}
// v18.94 (6): Juhatajad — a password per manager, which pizzerias they see (v19.71: at least one, none = sees nothing)
if($boss&&$post&&$csrfOk&&in_array($_POST['action']??'',['mgr-add','mgr-del'],true)){
    if($_POST['action']==='mgr-add'){$all93=array_map(static fn($l)=>(int)$l['id'],pp_locations());
        $ids93=count($all93)===1?$all93:array_intersect(array_map('intval',(array)($_POST['mgr_ids']??[])),$all93); // v19.71 (5): one pizzeria = that one
        $code=pp1894_manager_add((string)($_POST['name']??''),(string)($_POST['password']??''),$ids93);
        if($code==='mgr')pp19100_log(0,'mgr-add',trim(preg_replace('/\s+/u',' ',(string)($_POST['name']??''))??''));}
    else{$k19=(string)($_POST['key']??'');$n19=(string)(pp1894_managers()[$k19]['name']??'');
        $code=pp1894_manager_del($k19)?'mgrdel':'mgrbad';if($code==='mgrdel')pp19100_log(0,'mgr-del',$n19);}
    header('Location: ./?v=pitseeriad&ok='.$code.'#juhatajad',true,303);exit;
}
// v19.48: Meelespea (Täna) — owner only
if($boss&&$post&&$csrfOk&&in_array($_POST['action']??'',['memo-add','memo-del'],true)){
    $code=$_POST['action']==='memo-add'?pp19500_add((string)($_POST['text']??'')):pp19500_del((string)($_POST['mid']??''));
    header('Location: ./?v=punktid&ok='.$code.'#meelespea',true,303);exit;
}
// v18.81: Köögile — notice, tasks; Aruanne — day notes
if($owner&&$post&&$csrfOk&&in_array($_POST['action']??'',['notice-set','notice-clear','task-add','task-del','daynote'],true)){
    $a=(string)$_POST['action'];$all=array_map(static fn($l)=>(int)$l['id'],pp_locations());
    $to=array_values(array_intersect(array_map('intval',(array)($_POST['to']??[])),$all));if(count($to)===count($all))$to=[];
    $code='';$back='?v=pitseeriad';$hash='#koogile';
    if($a==='notice-set'){$txt=(string)($_POST['text']??'');$code=trim($txt)===''?'taskbad':(pp1881m_notice_set($txt,$to,(int)($_POST['days']??1))?'notice':'');}
    if($a==='notice-clear'){pp1881m_notice_set('',[],1);$code='notice0';}
    if($a==='task-add'){$code=pp1881m_task_add((string)($_POST['text']??''),(string)($_POST['due']??''),$to)?'task':'taskbad';}
    if($a==='task-del'){$code=pp1881m_task_del((string)($_POST['tid']??''))?'taskdel':'';}
    if($a==='daynote'){$d=(string)($_POST['day']??'');$code=pp1881m_daynote_set($d,(string)($_POST['text']??''))?'note':'notebad';
        $pp=(string)($_POST['p']??'7');$back='?v=aruanne&p='.pp205700_ok($pp);$hash='#paevad';}
    header('Location: ./'.$back.($code!==''?'&ok='.$code:'').$hash,true,303);exit;
}
// v20.13 (3): a bad rating goes to its kitchen as a task
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='rating-task'){
    $code13=pp201300_post(pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations())));$p13=(string)($_POST['p']??'7');
    header('Location: ./?v=aruanne&p='.pp205700_ok($p13).($code13!==''?'&ok='.$code13:'').'#halvad',true,303);exit;
}
// v20.46 (137): the same for a bad answer from the order page
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='rate43-task'){
    $code43=pp204300_post(pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations())));$p43=(string)($_POST['p']??'7');
    header('Location: ./?v=aruanne&p='.pp205700_ok($p43).($code43!==''?'&ok='.$code43:'').'#hinne43',true,303);exit;
}
// v20.18 (2): «Meenuta köögile» on Tainas
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='dough-remind'){
    $code18=pp201800_dough_post(pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations())),new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')));
    header('Location: ./?v=tainas'.($code18!==''?'&ok='.$code18:'').'#tainas81',true,303);exit;
}
// v20.21 (3): «Meenuta köökidele» under Pühad
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='holiday-remind'){
    $code21=pp202100_holiday_post(pp1894_scope(array_map(static fn($l)=>(int)$l['id'],pp_locations())),new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')));
    header('Location: ./?v=kohad'.($code21!==''?'&ok='.$code21:'').'#puhad10',true,303);exit;
}
// v19.71 (3): every OS session and remembered phone ends; this one stays signed in
if($boss&&$post&&$csrfOk&&($_POST['action']??'')==='os-out-all'){
    $ok71=pp19710_os_logout_all();if($ok71){pp19710_os_session_mark();pp19100_log(0,'osout');}
    header('Location: ./?v=pitseeriad&ok='.($ok71?'osout':'mgrbad').'#seadmed',true,303);exit;
}
if($owner&&$post&&$csrfOk&&($_POST['action']??'')==='forget-others'){
    $mine=pp18490_owner_token_id();$d=pp18490_owner_devices();
    foreach(array_keys($d) as $k)if($k!==$mine)unset($d[$k]);
    pp18490_owner_devices_save($d);
    header('Location: ./?v=pitseeriad&ok=forgot#seadmed',true,303);exit;
}
if($owner&&$post&&$csrfOk&&in_array($_POST['action']??'',['add','hide','show','rename','brand'],true)){
    $o=pp1847_overrides();$id=(int)($_POST['id']??0);$a=(string)$_POST['action'];
    if($id>0){
        if($a==='add'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));if(!in_array($id,$o['added'],true))$o['added'][]=$id;$msg='Lisatud sisselogimise nimekirja algusesse.';}
        if($a==='hide'){$o['added']=array_values(array_diff($o['added'],[$id]));if(!in_array($id,$o['hidden'],true))$o['hidden'][]=$id;$msg='Peidetud sisselogimise nimekirjast.';}
        if($a==='show'){$o['hidden']=array_values(array_diff($o['hidden'],[$id]));$msg='Jälle nähtav.';}
        if($a==='rename'){$n=trim(preg_replace('/\s+/u',' ',(string)($_POST['name']??''))??'');if($n===''){unset($o['names'][$id]);$msg='Algne nimi taastatud.';}else{$o['names'][$id]=mb_substr($n,0,60,'UTF-8');$msg='Nimi muudetud.';}}
        if($a==='brand'){$b=(string)($_POST['brand']??'');if(isset(PP1848_BRANDS[$b])){$o['brands'][$id]=$b;$msg=PP1847_OK['brand'];}}
        if(!pp1847_save_overrides($o)){$msg='Ei saanud salvestada (private_data).';$bad=true;}
        elseif($a==='rename')pp19100_log($id,'name',$o['names'][$id]??''); // v19.10: Muudatused
        elseif($a==='brand'){if(isset(PP1848_BRANDS[(string)($_POST['brand']??'')]))pp19100_log($id,'brand',(string)$_POST['brand']);}
        else pp19100_log($id,$a);
    }
    // v18.47: only a fixed code goes in the address (no free text from the URL is shown on the page)
    $code=$bad?'':array_search($msg,PP1847_OK,true);
    header('Location: ./?v='.(in_array($a,['add','show'],true)?'uus':'pitseeriad').(is_string($code)?'&ok='.$code:''),true,303);exit;
}
if(isset($_GET['ok'])&&is_string($_GET['ok'])&&isset(PP1847_OK[$_GET['ok']]))$msg=PP1847_OK[$_GET['ok']];
if(in_array($_GET['ok']??'',['mgrname','mgrpw','mgrids','mgrsame','mgrmany','mgrbad',...PP206500_BAD],true))$bad=true; // v20.65: these were green

$now=time();
$ago=static function(?int $s):string{if($s===null)return '—';if($s<90)return 'just nüüd';if($s<3600)return round($s/60).' min tagasi';if($s<129600)return round($s/3600).' h tagasi';return round($s/86400).' p tagasi';};
$eur=static fn(?int $c):string=>$c===null?'—':number_format($c/100,2,',',' ').' €';
$brandChip=static fn(int $id):string=>pp1895_brand($id); // v18.95: small Peetri / Pappa logo for every pizzeria
$release='';$dsrc=@file_get_contents(__DIR__.'/dashboard.php');if(is_string($dsrc)&&preg_match('/name="peetri-release" content="([^"]+)"/',$dsrc,$m))$release=$m[1];
$tz=new DateTimeZone('Europe/Tallinn');$nowT=new DateTimeImmutable('now',$tz);
$months=[1=>'jaanuar','veebruar','märts','aprill','mai','juuni','juuli','august','september','oktoober','november','detsember'];
$dateLine=ucfirst(PP1861_WD_LONG[(int)$nowT->format('N')]).', '.$nowT->format('j').'. '.$months[(int)$nowT->format('n')];
$tabs=['punktid'=>'Täna','aruanne'=>'Aruanne','tooted'=>'Tooted','tainas'=>'Tainas','kohad'=>'Pitseeriad','pitseeriad'=>'Seaded','frantsiis'=>'Frantsiis','veel'=>'Veel']; // v19.28: Bränd + Retseptid live in Frantsiis // v19.3 (4): «Veel» only on the phone (Tainas + Bränd live there); v19.0 owner 14.12 «добавим brand book» // v18.96 owner 14.12: Tooted and Tainas own tabs // v18.94 (3): Video lives in Seaded
if($mgr)unset($tabs['pitseeriad']);
// v19.53: Kaebused after Pitseeriad, with the number of open complaints (on the phone it lives in «Veel»)
$kbOpen=$owner?pp19530_open_count($boss,$kbScope):0;
// v19.67 owner 20.12 «Организуем админку»: one menu of five, sub-tabs (auth/os-org-v19670.php)
$org67=(bool)$owner;
if($owner){try{require_once __DIR__.'/auth/os-feed-v1901.php';pp1901_poll(pp19590_ids());}catch(Throwable $e){}} // v19.1; v20.96: before the header, or it counts the last visit
$hd59=$owner&&($view!=='kuu'||$org67)?pp19590_data($view,(bool)$boss,(int)$kbOpen):null; // v19.59 owner 19.12 «шапку солиднее и функциональнее»
if($hd59&&($t202=pp20200_fr_title($view,(string)($_GET['s']??'')))!=='')$hd59['title']=$t202; // v20.2 (5)
if($hd59&&$view==='video')$hd59['title']='Video'; // v20.3 (6)
$tabs=array_slice($tabs,0,array_search('kohad',array_keys($tabs),true)+1,true)+['kaebused'=>'Kaebused'.($kbOpen?' <b class="n47">'.$kbOpen.'</b>':'')]+$tabs;
// v18.81 (5): one month for the accountant as a file Excel opens (CSV with «;» and decimal comma, UTF-8 BOM)
if($owner&&$view==='excel'){
    $xn=[];foreach(pp1815_locations() as $l)$xn[(int)$l['id']]=(string)$l['name'];
    $xi=[];foreach(pp_locations() as $l){$xi[(int)$l['id']]=true;$xn[(int)$l['id']]=(string)$l['name'];}
    foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$xi[(int)$m[1]]=true;
    foreach(pp1847_overrides()['hidden'] as $h)unset($xi[$h]);
    $xi=pp1894_scope(array_keys($xi));usort($xi,static fn($a,$b)=>strcasecmp($xn[$a]??'',$xn[$b]??''));
    $xp=[];foreach($xi as $id)$xp[$id]=pp1847_point($id);
    $mList=pp1869_months($xp,$nowT);$mk=(string)($_GET['m']??'');if(!in_array($mk,$mList,true))$mk=$mList[0];
    $mA=new DateTimeImmutable($mk.'-01',$tz);
    $csv=pp1881_csv($xp,static fn(int $id):string=>$xn[$id]??('Pitseeria '.$id),$mA->format('Y-m-d'),$mA->modify('first day of next month')->format('Y-m-d'));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="robinsoni-'.$mk.'.csv"');
    header('Content-Length: '.strlen($csv));
    echo $csv;exit;
}
?><!doctype html>
<html lang="et"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><title>Robinsoni Restoranid OS</title>
<link rel="manifest" href="manifest.php"><link rel="apple-touch-icon" href="../assets/os-apple-icon-v1894.png"><link rel="icon" type="image/png" sizes="192x192" href="../assets/os-icon-192-v1894.png">
<meta name="theme-color" content="#0f3d2a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Robinsoni OS">
<?php ob_start(); // v20.41 (103): the stylesheets below go out as a few files, see auth/os-css-v204100.php ?><?php $live94=$owner&&in_array($view,['ekraan','punktid','aruanne','tooted','tainas','kohad','koht','tervis'],true); // v19.44: + Tervis; v18.94: live every 20 s (os-live-v1894.js replaces owner-v18490.js here)
if($live94): ?><script src="../assets/os-live-v1894.js?v=21.0.71" defer></script><noscript><meta http-equiv="refresh" content="60"></noscript><?php endif; ?>
<?php if($owner): ?><script src="../assets/owner-v1861.js?v=18.61.0" defer></script><?php endif; ?>
<link rel="stylesheet" href="../assets/os-base-a-v19650.css?v=19.65.0"><?php /* v19.65: = owner-v1861/1869/1871/1875/1881/1890.css in this order (tools/os-css-bundle.py) */ ?>
<?php if($owner): ?><script src="../assets/owner-v1869.js?v=18.69.0" defer></script><?php endif; ?>
<?php if($owner): ?><script src="../assets/owner-v1881.js?v=18.81.0" defer></script><script src="../assets/owner-v1892.js?v=18.92.0" defer></script><?php endif; ?>
<?php if($owner&&$view==='video'): ?><link rel="stylesheet" href="../assets/reel-v1883.css?v=18.83.0"><script src="../assets/reel-v1883.js?v=21.0.83" defer></script><?php endif; ?>
<?php if($owner&&in_array($view,['pitseeriad','kohad','uus'],true)): // v19.7: settings + setup QR live in Pitseeriad too ?><link rel="stylesheet" href="../assets/owner-setup-v1865.css?v=18.65.0"><script src="../assets/owner-setup-v1865.js?v=21.0.50" defer></script><script src="../assets/owner-v1871.js?v=18.71.0" defer></script><?php endif; ?>
<link rel="stylesheet" href="../assets/os-base-b-v19650.css?v=21.0.70"><?php /* v19.65: = os-v1894/1895/1896/1898/1900/1921/1922/1923/1960/1970/19100/19130/19170/19210 + os-dough-v19370.css in this order */ ?><script src="../assets/os-v1900.js?v=20.96.0" defer></script><script src="../assets/os-v19130.js?v=19.13.0" defer></script>
<?php if($owner&&in_array($view,['pitseeriad','kohad'],true)): // v19.32: Lõpeta tellimine ?><link rel="stylesheet" href="../assets/os-stop-v19320.css?v=19.32.0"><?php endif; ?>
<?php if($owner&&$view==='kohad'): // v19.39: Pitseeriad on the phone — short rows, Lahti/Kinni by the clock, quick buttons, one open ?><link rel="stylesheet" href="../assets/os-kohad-v19390.css?v=19.39.0"><script src="../assets/os-kohad-v19390.js?v=19.59.0" defer></script><?php endif; ?>
<?php if($owner&&in_array($view,['aruanne','koht'],true)): // v19.42: See nädal ja eelmine, Pitsad pitseeriate kaupa ?><link rel="stylesheet" href="../assets/os-week-v19420.css?v=19.42.0"><?php endif; ?>
<?php if($boss&&$view==='punktid'): // v19.48: Meelespea ?><link rel="stylesheet" href="../assets/os-memo-v19480.css?v=19.48.0"><?php endif; ?>
<?php if($owner&&$view==='tervis'): // v19.44: Tervis ?><link rel="stylesheet" href="../assets/os-health-v19440.css?v=19.44.0"><?php endif; ?>
<?php if($owner&&$view==='aruanne'): // v19.24: Tõhusus ?><link rel="stylesheet" href="../assets/os-tohusus-v19240.css?v=19.24.0"><link rel="stylesheet" href="../assets/os-tohusus-v19360.css?v=19.36.0"><link rel="stylesheet" href="../assets/os-bonus-v19410.css?v=19.41.0"><link rel="stylesheet" href="../assets/os-pay-v19480.css?v=19.48.0"><link rel="stylesheet" href="../assets/os-reject-v19840.css?v=19.84.0"><?php endif; ?>
<?php if($owner&&in_array($view,['pitseeriad','video'],true)): // v19.19: Seaded menu ?><link rel="stylesheet" href="../assets/os-v19190.css?v=19.20.0"><script src="../assets/os-v19190.js?v=21.0.68" defer></script><?php endif; ?>
<?php if($owner): // v19.25: Bränd / Retseptid (the file also hides the Retseptid tab on the phone, it lives in «Veel») ?><link rel="stylesheet" href="../assets/os-brand-v19250.css?v=19.36.0"><?php endif; ?>
<?php if($owner&&in_array($view,['retsept','retseptid','fr'],true)): // v19.28: also Frantsiis forms (photo made smaller); v19.45: + Retseptid list, square recipe photos ?><script src="../assets/os-recipes-v19250.js?v=19.25.0" defer></script><script src="../assets/os-photo-v19450.js?v=19.45.0" defer></script><?php endif; ?>
<?php if($owner): // v19.28: Frantsiis (also hides its tab on the phone, it lives in «Veel») ?><link rel="stylesheet" href="../assets/os-franchise-v19280.css?v=19.47.0"><?php endif; ?>
<?php if($owner): // v19.32: more statistics ?><link rel="stylesheet" href="../assets/os-stats-v19320.css?v=19.36.0"><?php endif; ?>
<?php if($owner): // v19.36: Pildista + recipe header on the phone ?><link rel="stylesheet" href="../assets/os-photo-v19360.css?v=19.36.0"><?php endif; ?>
<?php if($owner&&in_array($view,['retseptid','retsept'],true)): // v19.45: Menüü + «Pildista neid» ?><link rel="stylesheet" href="../assets/os-menu-v19450.css?v=19.45.0"><?php endif; ?>
<?php if($owner&&in_array($view,['tooted','muuk','kohad'],true)): // v19.38: Mida pitseeria müüb ?><link rel="stylesheet" href="../assets/sell-v19360.css?v=19.38.0"><?php endif; ?>
<?php if($boss&&in_array($view,['frantsiis','fr','esitlus'],true)): // v19.48: Esitlus partnerile ?><link rel="stylesheet" href="../assets/os-showcase-v19480.css?v=19.48.0"><?php endif; ?>
<?php if($owner): // v19.53: Kaebused (also hides its tab on the phone, it lives in «Veel») ?><link rel="stylesheet" href="../assets/os-kaebused-v19530.css?v=20.96.0"><?php endif; ?>
<?php if($owner): // v19.43: checked before 6.01 — phone width, folds, Frantsiisitasu, «Valmis 6.01?» ?><link rel="stylesheet" href="../assets/os-fix-v19430.css?v=19.43.0"><?php endif; ?>
<?php if($mgr): // v19.48: brand logo for Juhataja ?><link rel="stylesheet" href="../assets/logo-v19480.css?v=19.48.0"><?php endif; ?>
<?php if($owner): // v19.54: same short menu on the computer as on the phone (Veel) ?><link rel="stylesheet" href="../assets/os-tabs-v19540.css?v=19.54.0"><?php endif; ?>
<?php if($owner): // v19.57 owner 18.12 «админка ровно, кликабельно, на миллион»: 44 px taps, no slide-in, Aruanne short, phone cards ?><link rel="stylesheet" href="../assets/os-million-v19570.css?v=19.57.1"><script src="../assets/os-million-v19570.js?v=19.57.0" defer></script><?php endif; ?>
<?php if($owner&&in_array($view,['tooted','muuk','koht','kohad'],true)): // v19.58 owner 19.12 «Го все»: Tooted — Täna otsas, Võta kodulehelt, Mida müüdi tabs ?><link rel="stylesheet" href="../assets/os-tooted-v19580.css?v=19.58.0"><?php endif; ?>
<?php if($hd59): // v19.59: header in one line (page name, pizzerias working, € today, bell, lock icon) ?><link rel="stylesheet" href="../assets/os-head-v19590.css?v=19.58.0"><?php endif; ?>
<?php if($org67): // v19.67 owner 20.12 «Организуем админку»: menu of five, sub-tabs, order on Täna / Aruanne / Pitseeriad, full width on the computer ?><link rel="stylesheet" href="../assets/os-org-v19670.css?v=19.95.0"><?php endif; ?>
<?php if($owner): // v19.71 security pack: logins, Andmed, Logi tahvlid välja ?><link rel="stylesheet" href="../assets/os-security-v19710.css?v=19.71.0"><?php endif; ?>
<?php if($owner): // v19.73 owner 22.12 «по дизайну» 5: Aruanne tiles one look, no «€ täna» twice on Täna ?><link rel="stylesheet" href="../assets/os-design-v19730.css?v=19.73.0"><?php endif; ?>
<?php if($org67): // v19.74 owner 23.12 «организуем все»: one look, simpler Täna rows, Tervis inside Pitseeriad ?><link rel="stylesheet" href="../assets/os-tidy-v19740.css?v=19.74.0"><?php endif; ?>
<?php if($org67): // v19.75 owner's iPhone screenshot: bottom menu five equal columns, Kaebused count on its icon, Täna list as wide as the cards ?><link rel="stylesheet" href="../assets/os-phone-v19750.css?v=19.75.0"><?php endif; ?>
<?php if($owner&&in_array($view,['kaebused','kaebus'],true)): // v19.79 owner 23.12 «Сделаем красивее»: Kaebused one line per complaint, white cards, two columns on the computer ?><link rel="stylesheet" href="../assets/os-kaebused-v19790.css?v=19.79.0"><?php endif; ?>
<?php if($owner&&in_array($view,['hinnad','kohad','koduleht','kampaaniad','uus'],true)): // v19.86: Koduleht (+ ✓ / ✗ in Pitseeriad) ?><link rel="stylesheet" href="../assets/os-koduleht-v19860.css?v=19.90.0"><?php endif; ?>
<?php if($owner&&in_array($view,['hinnad','kohad','kampaaniad','trykised','ekraanid','kkk'],true)): // v19.90: Koduleht → Menüü ja hinnad + Pappa Pizza points ?><link rel="stylesheet" href="../assets/os-menuu-v19880.css?v=20.55.0"><link rel="stylesheet" href="../assets/os-hind-v214500.css?v=21.0.45"><?php endif; ?>
<?php if($owner&&$view==='koht'): // v19.80: pizzeria day chart with switches ?><link rel="stylesheet" href="../assets/os-chart-v19800.css?v=19.80.0"><?php endif; ?>
<?php if($org67): // v19.83 owner 23.12 «Этот график тоже сделай информативнее и выровняй все», «верни иконки точек» ?><link rel="stylesheet" href="../assets/os-hero-v19830.css?v=19.83.0"><?php endif; ?>
<?php if($org67&&$owner&&$view==='aruanne'): // v19.87 owner 23.12 «Aruanne должно быть просто супер вау» (all 6): green hero, three numbers, shares, one bottom row ?><link rel="stylesheet" href="../assets/os-aruanne-v19870.css?v=21.0.13"><?php endif; ?>
<?php if($owner&&in_array($view,['kampaaniad','plakat','trykised','ekraanid','kkk','uus','kohad','arved','tainas','pitseeriad','teekond','eksam','raamat','kaart','yleandmine','votjad','fr'],true)): // v19.95: Kampaaniad, Reklaam, Uus pitseeria ?><link rel="stylesheet" href="../assets/os-kasv-v19950.css?v=20.45.0"><link rel="stylesheet" href="../assets/os-kuus-v19960.css?v=19.97.0"><script src="../assets/os-kasv-v19950.js?v=19.95.0" defer></script><?php endif; ?>
<?php if($owner): // v19.98 owner 24.12: one back button everywhere, chart on the pizzeria tile, compact chart switches ?><link rel="stylesheet" href="../assets/os-koht-v19980.css?v=19.98.0"><?php endif; ?>
<?php if($org67): // v20.0 owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», pack 1 ?><link rel="stylesheet" href="../assets/os-korras-v20000.css?v=20.0.0"><?php endif; ?>
<?php if($org67): // v20.1 owner 24.12, pack 2 ?><link rel="stylesheet" href="../assets/os-rida-v20100.css?v=20.1.0"><?php endif; ?>
<?php if($org67): // v20.2 owner 24.12, pack 3 ?><link rel="stylesheet" href="../assets/os-seaded-v20200.css?v=20.2.0"><?php else: ?><link rel="stylesheet" href="../assets/os-login-v20200.css?v=20.2.0"><script src="../assets/os-login-v20200.js?v=20.2.0" defer></script><?php endif; ?>
<?php if($org67): // v20.3 owner 24.12, pack 4 ?><link rel="stylesheet" href="../assets/os-vormid-v20300.css?v=20.3.0"><?php endif; ?>
<?php if($org67): // v20.4 owner 24.12, pack 5 ?><link rel="stylesheet" href="../assets/os-reklaam-v20400.css?v=20.96.0"><?php endif; ?>
<?php if($owner&&in_array($view,['retseptid','retsept'],true)): // v20.5 owner 24.12: website photos ?><link rel="stylesheet" href="../assets/os-kodufoto-v20500.css?v=20.9.0"><?php endif; ?>
<link rel="stylesheet" href="../assets/os-naidis-v20600.css?v=20.6.0"><?php // v20.6 owner 24.12 «Заглушки» ?>
<?php if($org67): // v20.7 owner 24.12, pack 7 ?><link rel="stylesheet" href="../assets/os-tainas-v20700.css?v=20.99.6"><link rel="stylesheet" href="../assets/os-seis-v20800.css?v=20.8.0"><?php // v20.8 ?><link rel="stylesheet" href="../assets/os-otsus-v201000.css?v=21.0.11"><link rel="stylesheet" href="../assets/os-aasta-v201100.css?v=20.11.0"><link rel="stylesheet" href="../assets/os-read-v201300.css?v=20.13.0"><link rel="stylesheet" href="../assets/os-naita-v201500.css?v=21.0.11"><link rel="stylesheet" href="../assets/os-vordlus-v201800.css?v=21.0.68"><link rel="stylesheet" href="../assets/os-lihtne-v202100.css?v=21.0.9"><link rel="stylesheet" href="../assets/os-aus-v202500.css?v=20.25.0"><link rel="stylesheet" href="../assets/os-periood-v202600.css?v=20.26.0"><link rel="stylesheet" href="../assets/os-kasum-v202700.css?v=20.27.0"><link rel="stylesheet" href="../assets/os-tapp-v202800.css?v=20.28.0"><link rel="stylesheet" href="../assets/os-lahti-v202900.css?v=20.33.0"><link rel="stylesheet" href="../assets/os-menuuleht-v203000.css?v=20.39.0"><link rel="stylesheet" href="../assets/os-helista-v204000.css?v=20.64.0"><link rel="stylesheet" href="../assets/os-piltidega-v207000.css?v=20.70.0"><link rel="stylesheet" href="../assets/os-margid-v207600.css?v=20.76.0"><link rel="stylesheet" href="../assets/os-lyhike-v207800.css?v=20.78.0"><link rel="stylesheet" href="../assets/os-selge-v208000.css?v=20.80.0"><link rel="stylesheet" href="../assets/os-grammid-v203200.css?v=20.32.0"><?php if(in_array($view,['trykised','aruanne'],true)): // v20.34 ?><link rel="stylesheet" href="../assets/os-trykis-v203400.css?v=20.34.0"><?php endif; ?><?php if(in_array($view,['trykised','brand'],true)): // v20.39 ?><link rel="stylesheet" href="../assets/os-trykis2-v203900.css?v=20.39.0"><?php endif; ?><?php if($view==='trykised'): ?><link rel="stylesheet" href="../assets/<?= in_array($_GET['osa']??'',['retseptid','suur','kalender'],true)?'os-trykis-a3-v204900':(in_array($_GET['osa']??'',['voldik','silt'],true)?'os-trykis-lai-v203400':'os-trykis-pusti-v203400') ?>.css?v=20.49.0"><link rel="stylesheet" href="../assets/os-trykis3-v204500.css?v=20.45.0"><link rel="stylesheet" href="../assets/os-trykis4-v204900.css?v=20.49.0"><link rel="stylesheet" href="../assets/os-suurmenuu-v206100.css?v=20.61.0"><link rel="stylesheet" href="../assets/os-kalender-v207400.css?v=20.74.0"><script src="../assets/os-trykikoda-v204500.js?v=21.0.46" defer></script><?php endif; ?><?php if($view==='ekraanid'): // v20.38 ?><link rel="stylesheet" href="../assets/os-trykis-v203400.css?v=20.34.0"><link rel="stylesheet" href="../assets/os-ekraanid-v203800.css?v=20.86.0"><script src="../assets/os-ekraanid-v203800.js?v=20.86.0" defer></script><?php endif; ?><?php if($view==='plakat'&&($_GET['paber']??'')==='a3'): ?><link rel="stylesheet" href="../assets/os-plakat-a3-v203000.css?v=20.30.0"><?php endif; ?><link rel="stylesheet" href="../assets/os-moistlik-v204800.css?v=21.0.11"><?php if($view==='aruanne'): // v20.52 ?><link rel="stylesheet" href="../assets/os-kinni-v205200.css?v=20.52.0"><?php endif; ?><script src="../assets/os-moistlik-v204800.js?v=21.0.99" defer></script><script src="../assets/os-menuuleht-v203000.js?v=20.39.0" defer></script><?php if(in_array($view,['grammid','allergeenid'],true)): // v20.32 ?><script src="../assets/os-grammid-v203200.js?v=20.89.0" defer></script><?php endif; ?><?php if($view==='kampaaniad'&&($_GET['osa']??'')==='reklaam'): // v20.37 (85–89) ?><link rel="stylesheet" href="../assets/os-reklaam-v203700.css?v=20.97.0"><link rel="stylesheet" href="../assets/os-pildid-v204500.css?v=20.93.0"><script src="../assets/reklaam-v203700.js?v=20.97.0" defer></script><script src="../assets/os-trykikoda-v204500.js?v=21.0.46" defer></script><script src="../assets/os-reklaam-v203700.js?v=21.0.46" defer></script><script src="../assets/os-pildid-v204500.js?v=21.0.72" defer></script><?php endif; ?><?php if($view==='esitlus'): ?><script src="../assets/os-naita-v201500.js?v=20.15.0" defer></script><?php endif; ?><?php if($view==='punktid'): ?><script src="../assets/os-otsus-v201000.js?v=20.10.0" defer></script><?php endif; // v20.10 ?><?php endif; ?>
<?php if($owner&&in_array($view,['kampaaniad','aastapilt'],true)): // v20.74 ?><link rel="stylesheet" href="../assets/os-vajad-v207400.css?v=20.74.0"><?php if($view==='aastapilt'): ?><script src="../assets/os-aastapilt-v207400.js?v=20.74.0" defer></script><?php endif; ?><?php endif; ?>
<?php if($owner&&$org67&&in_array($view,['punktid','hommik'],true)): // v21.0.92 (304) ?><link rel="stylesheet" href="../assets/os-hommik-v219200.css?v=21.0.92"><?php if($view==='hommik'): ?><script src="../assets/os-hommik-v219200.js?v=21.0.92" defer></script><?php endif;endif; ?>
<?php if($owner&&$view==='ekraan'): // v21.0.92 (303) ?><link rel="stylesheet" href="../assets/os-kaardil-v219200.css?v=21.0.92"><script src="../assets/os-kaardil-v219200.js?v=21.0.92" defer></script><?php endif; ?>
<?php if($owner&&$view==='trykised'&&($_GET['osa']??'')==='laud'): // v21.0.92 (301) ?><link rel="stylesheet" href="../assets/os-laud-v219200.css?v=21.0.92"><?php endif; ?>
<?php if($owner&&$org67&&in_array($view,['punktid','kalender','paevapilt','aastapilt','ekraanid'],true)): // v20.44 ?><link rel="stylesheet" href="../assets/os-tana-v204200.css?v=20.54.0"><?php if(!in_array($view,['ekraanid','aastapilt'],true)): ?><script src="../assets/os-tana-v204200.js?v=20.44.0" defer></script><?php endif; ?><?php endif; ?>
<?php if($owner&&in_array($view,['aruanne','tooted','kohad'],true)): // v20.57 (247)(248) ?><link rel="stylesheet" href="../assets/os-kuupaevad-v205700.css?v=20.57.0"><?php endif; ?>
<?php if($owner&&in_array($view,['kkk','raske'],true)): // v20.55 (195) ?><link rel="stylesheet" href="../assets/os-kkk-v205500.css?v=20.55.0"><link rel="stylesheet" href="../assets/os-raske-v206100.css?v=20.61.0"><?php endif; ?>
<?php if($owner&&$view==='yleandmine'): // v20.54 (221) ?><link rel="stylesheet" href="../assets/os-yleandmine-v205400.css?v=20.54.0"><?php if(($_GET['osa']??'')==='akt'): ?><link rel="stylesheet" href="../assets/os-yleandmine-akt-v205400.css?v=20.54.0"><?php endif; endif; ?>
<?php if($owner&&$view==='votjad'): // v20.59 (253) ?><link rel="stylesheet" href="../assets/os-votjad-v205900.css?v=20.59.0"><?php if(($_GET['osa']??'')==='pakk'): // v20.69 (293): the sheets of Trükised are laid out on this page ?><link rel="stylesheet" href="../assets/os-trykis-v203400.css?v=20.34.0"><link rel="stylesheet" href="../assets/os-trykis2-v203900.css?v=20.39.0"><link rel="stylesheet" href="../assets/os-trykis3-v204500.css?v=20.45.0"><link rel="stylesheet" href="../assets/os-trykis4-v204900.css?v=20.49.0"><link rel="stylesheet" href="../assets/os-tellimus-v205300.css?v=20.53.0"><script src="../assets/os-trykikoda-v204500.js?v=21.0.46" defer></script><?php endif; ?><link rel="stylesheet" href="../assets/os-votjad-v206900.css?v=20.72.0"><script src="../assets/os-votjad-v206900.js?v=21.0.46" defer></script><?php endif; ?>
<?php if($owner&&in_array($view,['frantsiis','teekond','eksam','raamat','kaart','yleandmine','votjad'],true)): // v20.47 (146–148, 150) ?><link rel="stylesheet" href="../assets/os-teekond-v204400.css?v=20.47.0"><?php if($view==='eksam'||$view==='raamat'): ?><link rel="stylesheet" href="../assets/os-<?= $view==='eksam'?'tunnistus':'raamat' ?>-v204400.css?v=20.47.0"><?php endif; endif; ?>
<?php if($owner&&in_array($view,['kampaaniad','trykised'],true)): // v20.53 (206)(208) ?><link rel="stylesheet" href="../assets/os-tellimus-v205300.css?v=20.53.0"><?php if($view==='trykised'&&($_GET['osa']??'')==='tellimus'): ?><script src="../assets/os-tellimus-v205300.js?v=21.0.62" defer></script><?php endif; endif; ?>
<?php if($owner&&$view==='kampaaniad'): // v20.41 (109–111) ?><link rel="stylesheet" href="../assets/os-moju-v204100.css?v=20.41.0"><?php endif; ?>
<?php if($owner&&$org67): // v20.60: the menu in order, the last layer ?><link rel="stylesheet" href="../assets/os-kindel-v208700.css?v=20.87.0"><link rel="stylesheet" href="../assets/os-ruhmad-v208900.css?v=20.89.0"><link rel="stylesheet" href="../assets/os-sammud-v209100.css?v=20.91.0"><link rel="stylesheet" href="../assets/os-tahendus-v209400.css?v=21.0.9"><link rel="stylesheet" href="../assets/os-tellitud-v209500.css?v=21.0.21"><link rel="stylesheet" href="../assets/os-kord-v209990.css?v=20.99.9"><link rel="stylesheet" href="../assets/os-kassa-v210500.css?v=21.0.8"><link rel="stylesheet" href="../assets/os-tahvel-v210700.css?v=21.0.8"><link rel="stylesheet" href="../assets/os-pikk-v210900.css?v=21.0.59"><link rel="stylesheet" href="../assets/os-juhataja-v211500.css?v=21.0.16"><link rel="stylesheet" href="../assets/os-pyhad-v212700.css?v=21.0.27"><link rel="stylesheet" href="../assets/os-koht-v212900.css?v=21.0.29"><link rel="stylesheet" href="../assets/os-koduleht-v213300.css?v=21.0.33"><link rel="stylesheet" href="../assets/os-sait30-v213400.css?v=21.0.83"><link rel="stylesheet" href="../assets/os-pakk-v214100.css?v=21.0.80"><link rel="stylesheet" href="../assets/os-retseptifail-v209900.css?v=20.99.0"><link rel="stylesheet" href="../assets/os-uksleht-v209600.css?v=21.0.84"><link rel="stylesheet" href="../assets/os-karbid-v209950.css?v=21.0.4"><link rel="stylesheet" href="../assets/os-pitsa-v206400.css?v=20.73.0"><link rel="stylesheet" href="../assets/os-menuu-v206000.css?v=20.96.0"><?php endif; ?>
<?= pp204100_css((string)ob_get_clean()) ?>
<?php if($org67): // v20.65 (265)–(270) ?><link rel="stylesheet" href="../assets/os-telefon-v206500.css?v=21.0.99"><script src="../assets/os-telefon-v206500.js?v=21.0.87" defer></script><script src="../assets/os-kaks-v212600.js?v=21.0.31" defer></script><?php if($view==='toob'): ?><script src="../assets/os-toob-v217200.js?v=21.0.76" defer></script><?php endif; ?><?php if($view==='koduleht'): ?><script src="../assets/os-sait30-v213400.js?v=21.0.34" defer></script><?php endif; ?><?php endif; ?>
</head><body class="pp1861-owner os93<?= $hd59?' hd59':'' ?><?= $org67?' org67 g67-'.$e(pp19670_group($view,(bool)$mgr)):'' ?> v-<?= $e($view) ?><?= $mgr?' mgr93'.(count($kbScope)===1?' yk215'.(isset($_GET['g'])?'':' t215'):''):'' ?><?= $owner?'':' locked' ?><?= $owner&&($x65=pp206500_size($view==='veel'))?' tx'.$x65:'' ?><?= $owner&&in_array($view,['kuu','aasta'],true)?' kuu69':'' ?>">
<?= pp1900_defs() ?>
<header class="band"><div class="in">
<?php if($hd59): // v19.59: one line — logo, page name, «2/2 töötab · 10:11», € today, bell, lock
  $hd59logo='os-icon-192-v1894.png';if($mgr){$pp19480_b=array_values(array_unique(array_map(static fn($i)=>pp1848_brand((int)$i)==='pappa'?'pappa':'peetri',$mgr['ids'])));if(count($pp19480_b)===1)$hd59logo=$pp19480_b[0]==='pappa'?'pappa-logo-96-v1848.png':'peetri-logo-square-v185.png';} ?>
 <div class="h58<?= mb_strlen((string)$hd59['title'],'UTF-8')>10?' lg60':'' ?>">
  <?= pp203000_help($view,(string)$hd59['title'],$hd59logo) // v20.30 (5) ?>
  <div class="h58-t"><h1><?= $e($hd59['title']) ?></h1><p><b class="os94-live h58-st<?= $hd59['good']?'':' bad58' ?><?= $hd59['none']?' no216':'' ?>" id="os94-live" data-st="<?= $e($hd59['state']) ?>"><i aria-hidden="true"></i><span><?= $e($hd59['state']!==''?$hd59['state']:'Online') ?></span><em> · <?= $nowT->format('H:i') ?></em></b><?php if($mgr): ?><small class="h58-who"><?= $e($mgr['name']) ?></small><?php endif; ?></p></div>
  <a class="h58-eur" id="h58-eur" href="?v=punktid"><b><?= $e($hd59['eur']) ?></b><small>täna</small></a>
  <?= pp203000_bell((int)$hd59['kb'],$boss?(int)$hd59['memo']:null,pp204200_bell(pp19590_ids(),$nowT),pp204800_batteries(pp19590_ids(),time()),$boss?pp205300_bell(pp19590_ids(),$nowT):[]) // v20.53 (206); v20.44 (119); v20.30 (1): Kaebused opens from here ?>
  <?php if($org67)echo pp213300_all($view); // v21.0.33 ?>
  <?php if($org67&&!$mgr): echo pp206000_gear($view); /* v20.60: the lock is in Seaded */ else: ?><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-logout"><?php if($mgr): ?><input type="hidden" name="mgr" value="1"><?php endif; ?><button class="lock h58-ico" type="submit" aria-label="<?= $mgr?'Logi välja':'Lukusta' ?>" title="<?= $mgr?'Logi välja':'Lukusta' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg></button></form><?php endif; ?>
  </div>
 <?php // v19.59 owner 19.12 «Tainas, frantsiis и kaebused надо в меню, а то далеко и не найти»: on the phone one row under the header
  $q59=['tainas'=>['tainas'],'kaebused'=>['kaebused','kaebus'],'frantsiis'=>['frantsiis','fr','brand','retseptid','retsept']];
  $q59=array_filter($q59,static fn($k)=>isset($tabs[$k]),ARRAY_FILTER_USE_KEY);
  if($q59&&!$org67): ?><nav class="h59-q" aria-label="Kiirelt"><?php foreach($q59 as $k=>$vs): ?><a href="?v=<?= $k ?>" class="q59-<?= $k ?>"<?= in_array($view,$vs,true)?' aria-current="page"':'' ?>><?= $k==='kaebused'?PP19530_TAB_ICON:($k==='frantsiis'?PP19280_TAB_ICON:(PP1881_TAB_ICONS[$k]??PP1894_TAB_ICONS[$k]??'')) ?><span><?= $tabs[$k] ?></span></a><?php endforeach; ?></nav><?php endif; ?>
 <?php else: ?>
 <div class="bar">
  <span class="os93-mark"><img src="../assets/os-icon-192-v1894.png" alt="" width="28" height="28">Robinsoni Restoranid<?php if($live94): ?><b class="os94-live" id="os94-live"><i aria-hidden="true"></i><span>Online</span></b><?php endif; ?><?php if($mgr): ?><small><?= $e($mgr['name']) ?> · juhataja</small><?php endif; ?></span>
  <?php if($owner): ?><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-logout"><?php if($mgr): ?><input type="hidden" name="mgr" value="1"><?php endif; ?><button class="lock" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><?= $mgr?'Logi välja':'Lukusta' ?></button></form><?php endif; ?>
 </div>
 <div class="title"><?php if($mgr): // v19.48: juhataja sees the logo of their pizzerias' brand (only when they are all one brand)
  $pp19480_b=array_values(array_unique(array_map(static fn($i)=>pp1848_brand((int)$i)==='pappa'?'pappa':'peetri',$mgr['ids'])));
  if(count($pp19480_b)===1): ?><img class="pp19480-oslogo" src="../assets/<?= $pp19480_b[0]==='pappa'?'pappa-logo-96-v1848.png':'peetri-logo-square-v185.png' ?>" alt="<?= $pp19480_b[0]==='pappa'?'Pappa Pizza':'Peetri Pizza' ?>" width="48" height="48"><?php endif; endif; ?><h1>Robinsoni OS</h1><p><?= $e($dateLine) ?></p></div>
 <?php endif; ?>
 <?php if($org67): echo pp19670_nav(pp19670_tabs($tabs,(bool)$mgr),$view,(bool)$mgr); elseif($owner): ?><nav class="tabs" aria-label="Vaated"><?php foreach($tabs as $k=>$v): ?><a href="?v=<?= $k ?>" class="tab-<?= $k ?>"<?= $k===$view||($k==='punktid'&&$view==='koht')||($k==='aruanne'&&$view==='kuu')||($k==='pitseeriad'&&$view==='video')||($k==='frantsiis'&&in_array($view,['fr','brand','retseptid','retsept'],true))||($k==='veel'&&in_array($view,$hd59?['tervis']:['tervis','tainas','brand','retseptid','retsept','frantsiis','fr'],true))||($k==='kaebused'&&$view==='kaebus')?' aria-current="page"':'' ?>><?= PP1881_TAB_ICONS[$k]??PP1894_TAB_ICONS[$k]??($k==='kaebused'?PP19530_TAB_ICON:($k==='frantsiis'?PP19280_TAB_ICON:($k==='retseptid'?PP19251_TAB_ICON:($k==='veel'?'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>':'')))) ?><span><?= $v ?></span></a><?php endforeach; ?></nav><?php endif; ?>
</div></header>
<?php if($owner&&$org67&&!$post){try{pp206400_count(pp206400_key($_GET,$view),$nowT);}catch(Throwable $x64){error_log('[Peetri lehed64] '.get_class($x64));}} // v20.73 (262) ?>
<main class="in">
<?php if(!$owner): ?>
 <section class="login">
<?php $s212=pp212400_state($post,$_POST,(string)($_SERVER['QUERY_STRING']??'')); // v21.0.24: back to the page after the login ?>
  <p class="lead">Sisene omaniku või juhataja parooliga.<?= $s212['back']!==''&&!$s212['lost']?' Pärast seda avaneb soovitud leht.':'' ?></p>
  <?php if(!$hasPassword): ?>
   <div class="msg warn"><b>Parool on veel määramata.</b> Käivita serveris SSH-is üks kord:<br><code>cd peetripizza && php tools/omanik-seadista.php</code></div>
  <?php else: ?>
   <?php if($msg): ?><div class="msg<?= $bad?' bad':'' ?>" role="alert"><?= $e($msg) ?></div><?php endif; ?>
   <?php if($s212['lost']&&!$msg): ?><div class="msg warn" role="alert"><b>Sisselogimine aegus.</b> Viimane muudatus ei salvestunud. Logi sisse, siis avaneb sama leht uuesti.</div><?php endif; ?>
   <form method="post" class="loginform"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-login"><input type="hidden" name="tagasi" value="<?= $e($s212['back']) ?>"><?php if($s212['lost']): ?><input type="hidden" name="kadus" value="1"><?php endif; ?>
    <label for="opw">Parool</label><div class="pw202"><input id="opw" name="password" type="password" autocomplete="current-password" required maxlength="256"><button type="button" id="opw-show" aria-pressed="false" hidden>Näita</button></div>
    <label class="remember"><input type="checkbox" name="remember" value="1" checked><span>Jäta see seade meelde 30 päevaks<small>Ainult oma telefonis. „Lukusta” unustab seadme. Juhataja jääb sisse 14 päevaks.</small></span></label>
    <button type="submit" class="primary">Ava</button></form>
  <?php endif; ?>
 </section>
<?php else:
 $all=pp1815_locations();$names=[];foreach($all as $l)$names[(int)$l['id']]=(string)$l['name'];
 $ids=[];foreach(pp_locations() as $l){$ids[(int)$l['id']]=true;$names[(int)$l['id']]=(string)$l['name'];}
 foreach(glob(pp1847_dir().'/heartbeat-*.json')?:[] as $f)if(preg_match('/heartbeat-(\d+)\.json$/',$f,$m))$ids[(int)$m[1]]=true;
 // v19.4.1 owner 15.12 «не видно папа пиццерий»: Pappa points from his list show here even before their tablet ever logged in
 pp1941_brand_names($names);foreach(array_keys($GLOBALS['pp1941_pappa_auto']??[]) as $g)$ids[$g]=true;
 foreach(pp1847_overrides()['brands'] as $g=>$bv)if($bv==='pappa'&&isset($names[$g]))$ids[$g]=true;
 foreach(pp1847_overrides()['hidden'] as $h)unset($ids[$h]);
 $ids=pp1894_scope(array_keys($ids));
 usort($ids,static fn($a,$b)=>strcasecmp($names[$a]??'',$names[$b]??''));
 $nameOf=static fn(int $id):string=>$names[$id]??('Pitseeria '.$id);
 // v19.1 (owner 14.12): OS reads the orders from peetripizza.ee itself (≤ 1×/min per pizzeria, read-only), so the numbers
 // keep moving when the kitchen tablet is closed. Never breaks the page.
 // v20.96: the read itself happens above, before the header counts who is online.
 // v20.95: the site only tells today's dough orders, so OS reads them twice an hour on any page, not only on Tainas (GET only)
 if($owner){try{pp1941_dough_poll($ids,1800);}catch(Throwable $e){}}
 if($owner){try{pp19860_background($ids);pp19860_refresh_public($ids,time());}catch(Throwable $e){}} // v19.86: «OS saadab ise» (only pizzerias with that switch ON)
 if($boss){try{pp19964_tick((new DateTimeImmutable('@'.time()))->setTimezone(new DateTimeZone('Europe/Tallinn')));}catch(Throwable $e){}} // v19.96: the Monday letter, if no tablet sent it yet
 if($boss){try{pp19710_cleanup();}catch(Throwable $e){}} // v19.71 (6): once a day, what is past its time
 $pts=[];foreach($ids as $id)$pts[$id]=pp1847_point($id);
 $brandsUsed=[];foreach($ids as $id)$brandsUsed[pp1848_brand($id)]=true;$twoBrands=count($brandsUsed)>1;
?>
 <?php if($msg): ?><div class="msg<?= $bad?' bad':' ok' ?>" role="status"><?= $e($msg) ?></div><?php endif; ?>
 <?= pp206500_note($nowT) // v20.65 (269) ?>
 <?= $org67?pp19670_subnav($view,(bool)$mgr):'' // v19.67 (1): Pitseeriad · Tooted · Tainas · Tervis / Seaded · Frantsiis ?>

 <?php if($view==='ekraan'): // v20.10 (1) ?>
  <?= ($_GET['kuva']??'')==='kaart'?pp219200_map(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'boss'=>$boss&&!$mgr]):pp201000_screen(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'now'=>$nowT]) // v21.0.92 (303) ?>
 <?php elseif($view==='hommik'): // v21.0.92 (304) ?>
  <?= pp219200_morning_page(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'boss'=>$boss&&!$mgr]) ?>
 <?php elseif($view==='kalender'): // v20.44 (143) ?>
  <p class="rc251-back bt74 k"><?= pp19980_back('?v=punktid','Täna') // v21.0.74: no tab on a phone ?></p>
  <?= pp204200_calendar(['ids'=>$ids,'nameOf'=>$nameOf,'boss'=>$boss&&!$mgr,'now'=>$nowT,'get'=>$_GET]) ?>
 <?php elseif($view==='paevapilt'): // v20.44 (141) ?>
  <?= pp204200_picture(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'get'=>$_GET]) ?>
 <?php elseif($view==='punktid'):
  $site=pp1847_site_rows();$rows=$site['rows'];
  $nm=static function(array $list,array $map):array{$o=[];$unknown=0;foreach($list as $i){$n=$map[(string)$i]??'';if($n==='')$unknown++;else $o[]=$n;}sort($o);return [$o,$unknown];};
  $todayK=$nowT->format('Y-m-d');$wkK=$nowT->modify('-7 days')->format('Y-m-d');$tomorrowK=$nowT->modify('+1 day')->format('Y-m-d');
  $T=pp1861_empty();$B=pp1861_empty();$byBrand=[];
  foreach($pts as $id=>$p){$t=pp1861_sum($p['days'],$todayK,$tomorrowK);$T=pp1861_merge($T,$t);
   $wkNext=$nowT->modify('-6 days')->format('Y-m-d');$B=pp1861_merge($B,pp1861_sum($p['days'],$wkK,$wkNext));
   $br=pp1848_brand($id);$byBrand[$br]=['m'=>($byBrand[$br]['m']??0)+$t['m'],'n'=>($byBrand[$br]['n']??0)+$t['n']];}
  // same weekday last week, only up to this hour, so the comparison is fair
  $hNow=(int)$nowT->format('G');$Bsofar=0;for($h=0;$h<=$hNow;$h++)$Bsofar+=$B['h'][$h];
  $L=pp1869_lastweek_sofar($B,$nowT); // v18.69: same weekday last week up to this hour
  $wdShort=PP1861_WD_LONG[(int)$nowT->format('N')];$wdGen=str_ends_with($wdShort,'v')?$wdShort.'a':$wdShort;
  $order=['bad'=>0,'warn'=>1,'ok'=>2,'idle'=>3];$cards=[];
  foreach($ids as $id){$p=$pts[$id];
   $liveAgo=$p['live_at']?$now-$p['live_at']:null;
   $state=$p['devices_online']===0?'bad':(($liveAgo===null||$liveAgo>300)?'warn':'ok');
   $fd01=function_exists('pp1901_state')?pp1901_state($id):['at'=>0,'dead'=>false,'has'=>false];
   // v19.75: a pizzeria whose orders the server reads itself is never «not started», even with no tablet at all
   if($p['devices']===0&&!($fd01['at']&&$now-$fd01['at']<=180))$state='idle';
   $why=$state==='bad'?'Tahvel pole võrgus':($state==='warn'?'Tahvel ei näe uusi tellimusi':($state==='idle'?'Pole veel alustanud':'Töötab')); // v19.2.1 human words
   // v19.1: tablet closed, but the server itself read the site in the last 3 min -> the numbers are live anyway
   if($state!=='ok'&&$fd01['at']&&$now-$fd01['at']<=180){$state='ok';$why='Töötab · andmed kodulehelt';}
   elseif($state!=='ok'&&$state!=='idle'&&$fd01['dead'])$why.=' · kodulehe sisselogimine aegunud';
   $cards[]=['id'=>$id,'p'=>$p,'state'=>$state,'why'=>$why,'liveAgo'=>$liveAgo];}
  usort($cards,static fn($a,$b)=>[$order[$a['state']],mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$order[$b['state']],mb_strtolower($nameOf($b['id']),'UTF-8')]);
  $problems=array_values(array_filter($cards,static fn($c)=>$c['state']==='bad'||$c['state']==='warn'));
  $idle=array_values(array_filter($cards,static fn($c)=>$c['state']==='idle'));$cards=array_values(array_filter($cards,static fn($c)=>$c['state']!=='idle'));
 ?>
  <?php if($org67){$ok42=is_string($_GET['ok42']??null)?$_GET['ok42']:'';if(isset(PP204200_OK[$ok42]))echo '<div class="msg'.(in_array($ok42,['viga','tyhi'],true)?' bad':' ok').'" role="status">'.PP204200_OK[$ok42].'</div>';} // v20.44 (139) ?>
  <?php if($boss&&!$org67)echo pp19500_panel(pp_csrf()); // v19.48: Meelespea, outside the minute refresh (v19.67: under the pizzerias) ?>
  <div id="pp18490-live"><?php $DN81=pp1881m_daynotes(); ?><?= $org67?pp219200_morning_link($ids,$nowT):'' // v21.0.92 (304) ?>
  <?php // v18.96 owner 14.12 «уведомление о цифрах убери»: no stale banner ?>

  <?php // v18.92 (owner 14.12 «тут тоже не только за сегодня: сегодня, неделя, месяц и всё время»): the period drives the whole hero
   $g90=in_array($_GET['g']??'',['7','30','all'],true)?(string)$_GET['g']:'';
   $segL90=[''=>'Täna','7'=>'Nädal','30'=>'Kuu','all'=>'Kogu aeg'];
   $seg90='<nav class="seg90" aria-label="Periood">';foreach($segL90 as $gk=>$gl)$seg90.='<a href="?v=punktid'.($gk!==''?'&amp;g='.$gk:'').'"'.($g90===(string)$gk?' aria-current="true"':'').'>'.$gl.'</a>';$seg90.='</nav>';
   if($g90!==''){
    if($g90==='all'){$first=$todayK;foreach($ids as $id)foreach($pts[$id]['days'] as $d=>$x)if(is_array($x)&&(int)($x['n']??0)>0&&$d<$first)$first=$d;
     $gDaysN=max(1,min(730,(int)(new DateTimeImmutable($first,$tz))->diff(new DateTimeImmutable($todayK,$tz))->days+1));}
    else $gDaysN=(int)$g90;
    $gFrom=$nowT->modify('-'.($gDaysN-1).' days')->format('Y-m-d');$gPrevFrom=$nowT->modify('-'.(2*$gDaysN-1).' days')->format('Y-m-d');
    $HT=pp1861_empty();$HP=pp1861_empty();$hBrand=[];$pdC=0;$pdP=0; // v19.83: pizzeria-days with orders, now and before
    foreach($ids as $id){$x=pp1861_sum($pts[$id]['days'],$gFrom,$tomorrowK);$HT=pp1861_merge($HT,$x);$pdC+=pp19830_active_days($x);
     if($g90!=='all'){$xp=pp1861_sum(pp201800_fair((array)$pts[$id]['days'],$g90,$gFrom,$nowT),$gPrevFrom,$gFrom); // v20.25 (1): the last day up to this time
     $HP=pp1861_merge($HP,$xp);$pdP+=pp19830_active_days(pp1861_sum($pts[$id]['days'],$gPrevFrom,$gFrom));} // whole days: is there a period to compare with
     $br=pp1848_brand($id);$hBrand[$br]=['m'=>($hBrand[$br]['m']??0)+$x['m'],'n'=>($hBrand[$br]['n']??0)+$x['n']];}
    $hK=['7'=>'Käive · 7 päeva','30'=>'Käive · 30 päeva','all'=>'Käive · kogu aeg'][$g90];
    $hVs=$g90==='all'?'alates '.(new DateTimeImmutable($gFrom,$tz))->format('j.n.Y'):'vs eelmised '.$gDaysN.' päeva';
    $cmp83=$g90!=='all'&&pp19830_comparable($pdC,$pdP);
    if($g90!=='all'&&!$cmp83)$hVs='eelmise perioodi kohta andmeid pole'; // v19.83: was «▲ 856%» before the pizzerias were connected
   }else{$HT=$T;$HP=$L;$hBrand=$byBrand;$hK='Käive täna';$hVs=null;
    $pdC=0;$pdP=0;foreach($pts as $id=>$p){if(pp1861_sum($p['days'],$todayK,$tomorrowK)['n']>0)$pdC++;if(pp1861_sum($p['days'],$wkK,$nowT->modify('-6 days')->format('Y-m-d'))['n']>0)$pdP++;}
    $cmp83=pp19830_comparable($pdC,$pdP);}
   $dl83=static fn(float $a,float $b):string=>$cmp83?pp1869_delta($a,$b):'';
  ?>
  <?php if($org67)ob_start(); // v20.44 (139): each block is kept and put out in the chosen order ?>
  <section class="hero" aria-label="<?= $e($hK) ?>">
   <div class="money">
    <?= $seg90 ?>
    <span class="k"><?= $e($hK) ?></span>
    <?php $bl55=$g90===''&&pp215500_blind($ids,$pts,$nowT); // v21.0.55 ?><b class="big"><?= $bl55?'–':$e(pp1881_eur0($HT['m'])) ?></b>
    <?php if($g90===''): ?><span class="vs69"><?php if($Bsofar>0&&$cmp83): ?><?= pp1869_delta($T['m'],$L['m']) ?> vs eelmine <?= $e(PP1861_WD[(int)$nowT->format('N')]) ?> samal ajal<?php endif; // v19.4.1 owner «много текста не хочу» ?></span>
    <?php // v19.4.1 owner 15.12: yesterday, small; v21.0.55: «≥» when the evening was not read ?>
    <span class="eile41">Eile <?= $e(pp215500_eile($ids,$pts,$nowT)) ?></span>
    <?php else: ?><span class="vs69"><?= $g90!=='all'?$dl83($HT['m'],$HP['m']).' ':'' ?><?= $e($hVs) ?><?= $cmp83?pp212700_html(pp212700_period($gFrom,$tomorrowK,$gPrevFrom,$gFrom)):'' // v21.0.27 ?></span><?php endif; ?>
    <dl class="facts">
     <div><dt>Tellimusi</dt><dd><?= $bl55?'–':$e(number_format((int)$HT['n'],0,',',' ')) ?> <?= $dl83($HT['n'],$HP['n']) ?></dd></div>
     <?php // v19.17 owner 17.12 «уберем везде keskmine tšekk ja valmistamine» ?>
     <div><dt>Pitsasid</dt><dd><?= $bl55?'–':$e(number_format((int)$HT['p'],0,',',' ')) ?> <?= $dl83($HT['p'],$HP['p']) ?></dd></div>
    </dl>
    <?php if($twoBrands): ?><div class="brandsplit"><?php foreach(PP1848_BRANDS as $bk=>$bn): if(!isset($hBrand[$bk]))continue; ?><span class="bs <?= $bk ?>"><i></i><?= $e($bn) ?> <b><?= $e(pp1881_eur0($hBrand[$bk]['m'])) ?></b> <small><?= (int)$hBrand[$bk]['n'] ?> tell.</small></span><?php endforeach; ?></div><?php endif; ?>
   </div>
   <figure class="chart chart90">
    <?php if($g90===''): ?>
    <?php $ph127=pp212700_day($todayK,$wkK,'Täna','Eelmine '.PP1861_WD[(int)$nowT->format('N')]);$fc96=$ph127!==''||$bl55?null:pp1896_forecast($T['h'],$B['h'],$hNow,pp213000_part($nowT)); // v18.96 owner 14.12 chose «C»: growing line + forecast ?>
    <figcaption><span>Tellimused päeva jooksul</span><?php if($fc96!==null): ?><span class="fc96c">prognoos <b>~<?= $fc96 ?></b> õhtuks</span><?php endif; ?></figcaption>
    <?= pp1896_cum_svg($T['h'],$B['h'],$bl55?-1:$hNow,'Eelmine '.PP1861_WD[(int)$nowT->format('N')],pp213000_part($nowT),$ph127===''&&!$bl55) // v21.0.55 ?>
    <?= pp19800_svg($T['h'],$B['h'],$bl55?-1:$hNow,'Täna','Eelmine '.PP1861_WD[(int)$nowT->format('N')],false,false,$ph127===''&&!$bl55,true,pp213000_part($nowT))[0] // v19.83: phone copy, readable numbers ?>
    <ul class="leg96"><?php if(!$bl55): ?><li class="t"><i></i>Täna</li><?php endif; ?><?php if($fc96!==null): ?><li class="f"><i></i>Prognoos</li><?php endif; ?><li class="b"><i></i>Eelmine <?= $e(PP1861_WD_LONG[(int)$nowT->format('N')]) ?></li></ul>
    <?= $T['n']?pp212700_html($ph127.($ph127!==''?' Prognoosi täna pole.':'')):'' // v21.0.27; v21.0.61: with no orders the card below says it ?>
    <?php else:
     $gList=[];for($i=$gDaysN-1;$i>=0;$i--)$gList[]=$nowT->modify('-'.$i.' days')->format('Y-m-d');
     $gWeek=count($gList)>90; // long «Kogu aeg»: one column per week (Monday)
     $wk=static fn(string $d):string=>$d===''?$d:(new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn')))->modify('monday this week')->format('Y-m-d');
     if($gWeek)$gList=array_values(array_unique(array_map($wk,$gList)));
     $gSer=[];$gNames=[];$gTot=[];$gi=0;
     $gSx=[];foreach($ids as $id)$gSx[$id]=pp1861_sum($pts[$id]['days'],$gFrom,$tomorrowK);
     uasort($gSx,static fn($a,$b)=>$b['m']<=>$a['m']); // v18.92: biggest first, 9 own colours, the rest «Teised»
     foreach($gSx as $id=>$sx){if($sx['m']<=0)continue;$k='p'.min($gi,9);$gi++;
      foreach($sx['days'] as $d=>$x){$dk=$gWeek?$wk($d):$d;$gSer[$k][$dk]=($gSer[$k][$dk]??0)+(int)$x['m'];}
      $gNames[$k]=isset($gNames[$k])?'Teised':$nameOf($id);$gTot[$k]=($gTot[$k]??0)+(int)$sx['m'];}
     if($gi>4){$gSer=[];$gNames=[];$gTot=[]; // v19.2.1: many pizzerias → one colour per brand
      foreach($gSx as $id=>$sx){if($sx['m']<=0)continue;$k=pp1848_brand($id)==='pappa'?'bq':'bp';
       foreach($sx['days'] as $d=>$x){$dk=$gWeek?$wk($d):$d;$gSer[$k][$dk]=($gSer[$k][$dk]??0)+(int)$x['m'];}
       $gNames[$k]=$k==='bq'?'Pappa Pizza':'Peetri Pizza';$gTot[$k]=($gTot[$k]??0)+(int)$sx['m'];}}
     $gSum=array_sum($gTot);$gSumD=[];$gBest=null;$gBestV=0;foreach($gList as $d){$v=0;foreach($gSer as $x)$v+=(int)($x[$d]??0);$gSumD[$d]=$v;if($v>$gBestV){$gBestV=$v;$gBest=$d;}}
     $gBestDt=$gBest?new DateTimeImmutable($gBest.' 12:00',$tz):null; ?>
    <figcaption><span><?= $gWeek?'Käive nädalate kaupa':'Käive päevade kaupa' ?></span></figcaption>
    <?php if($gSum>0): ?>
     <?php $gNow83=$gWeek?$wk($todayK):$todayK; // v19.83: own chart (euros left, average line, best + today written, phone copy) ?>
     <div class="chartwrap90 cw830"><?= pp19830_days_svg($gList,$gSer,$gNames,$DN81,$gNow83,$gWeek,false) ?><?= pp19830_days_svg($gList,$gSer,$gNames,$DN81,$gNow83,$gWeek,true) ?></div>
     <ul class="sum830"><?php // v20.26 (3): the total is the big number already ?><li class="avg"><span><i aria-hidden="true"></i>Keskm. <?= $gWeek?'nädalas':'päevas' ?></span><b><?= $e(pp1881_eur0((int)round(pp202600_avg($gSumD,$gNow83)))) ?></b></li><?php if($gBestDt): ?><li><span>Parim <?= $gWeek?'nädal':'päev' ?></span><b><?= $e(($gWeek?'':PP1861_WD[(int)$gBestDt->format('N')].' ').$gBestDt->format('j.n')) ?> · <?= $e(pp1881_eur0($gBestV)) ?></b></li><?php endif; ?></ul>
     <?php if(count($gSer)>1&&!($twoBrands&&isset($gSer['bp']))): // v20.26 (3): brand sums are above already ?><ul class="leg90"><?php foreach($gTot as $k=>$v): if($v<=0)continue; ?><li class="<?= $k ?>"><i></i><?= $e($gNames[$k]) ?> <b><?= $e(pp1881_eur0($v)) ?></b></li><?php endforeach; ?></ul><?php endif; ?>
    <?php else: ?><p class="empty90">Selles perioodis pole veel tellimusi.</p><?php endif; ?>
    <?php endif; ?>
   </figure>
  </section>

  <?php // v18.71 (5): yesterday in one line
   $yK=$nowT->modify('-1 day')->format('Y-m-d');$Y=pp1861_empty();$yPer=[];foreach($ids as $id){$y=pp1861_sum($pts[$id]['days'],$yK,$todayK);$Y=pp1861_merge($Y,$y);if($y['n']>0)$yPer[$id]=$y['m'];}
   arsort($yPer);$yDt=$nowT->modify('-1 day'); ?>
  <?php // v18.92: owner 14.12 «это не надо» — the «Eile» line and the tablet alert are not shown any more ?>

  <?php if(!$ids): ?><p class="empty22 big"><?= pp1895_ico('shop') ?><span><b>Pitseeriaid pole veel lisatud.</b>Lisa need Seadetes, siis tulevad siia nende tellimused ja raha.</span></p><?php if($boss&&!$mgr): ?><?= pp203000_next('?v=uus','Lisa pitseeria') ?><?php endif; ?>
  <?php elseif(!$T['n']): // v19.4 (6) owner 15.12: a human empty morning
   $first22=null;for($h=0;$h<24;$h++)if(($B['h'][$h]??0)>0){$first22=$h;break;} ?>
  <p class="empty22 big"><?= pp1895_ico('clock') ?><span><b><?= $bl55?'Tänaseid tellimusi pole veel loetud.':'Täna veel tellimusi pole.' ?></b><?= $bl55?'Numbrid tulevad, kui köögi tahvel on sees või OS loeb kodulehte ise.':($first22!==null?'Eelmisel '.$e($wdGen).'l tuli esimene tellimus kella '.$first22.' paiku.':'Esimene tellimus tuleb siia kohe, kui köök selle näeb.') ?><?php if(!$bl55&&($ph127??'')!==''): ?><small class="ph61"><?= $e($ph127) ?></small><?php endif; ?></span></p>
  <?php endif; ?>

  <?php // v18.81 design (2): «Tervis» table merged into the pizzeria tiles below (printer, tablets, version, last order) ?>

  <?php if($org67){$H42['raha']=(string)ob_get_clean();ob_start();} ?>
  <?php $op29=pp202900_all($ids,$pts,$nowT); // v20.29: open or not, not «OS reads the orders» ?>
  <h2 class="sect">Pitseeriad<?php if($cards): ?> <span><?= count($cards) ?></span><?php endif; ?></h2>
  <?php // v19.0 (5): 1 / 2 / 3 by today's money (only pizzerias that sold something)
   $m99=[];$p26=[];if($g90!=='')foreach($cards as $c)$p26[$c['id']]=pp202600_row((array)$pts[$c['id']]['days'],$g90,$gFrom,$gPrevFrom,$tomorrowK,$nowT); // v20.26 (2): the list follows the period
   foreach($cards as $c){$x=($p26[$c['id']]['x']??pp1861_sum($pts[$c['id']]['days'],$todayK,$tomorrowK))['m'];if($x>0)$m99[$c['id']]=$x;}
   arsort($m99);$rank99=[];$i99=0;if(count($m99)>1)foreach($m99 as $k99=>$_){$rank99[$k99]=++$i99;}
   // v19.2.1: biggest money first, the rest (0 €) by name
   // v19.4 (2) owner 15.12: offline pizzerias with nothing sold today go under one line «N pitseeriat võrgust väljas»
   $fold22=static fn(array $c):bool=>$c['state']==='bad'&&!isset($m99[$c['id']]);$nFold22=count(array_filter($cards,$fold22));if($nFold22===count($cards))$nFold22=0;
   usort($cards,static fn($a,$b)=>[$nFold22&&$fold22($a)?1:0,-($m99[$a['id']]??0),mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$nFold22&&$fold22($b)?1:0,-($m99[$b['id']]??0),mb_strtolower($nameOf($b['id']),'UTF-8')]);$folded22=false;
   $noFold75=true; // v19.75 owner 23.12 «всегда показывали сумму»: every pizzeria in the list with its money, offline ones last, no fold ?>
  <?php // v20.99.6 owner 27.12 «Сделай раздельно те которые онлайн и оффлайн»
   $on31=static fn(array $c):bool=>($op29[$c['id']]['k']??'')==='o';$n31=['1'=>count(array_filter($cards,$on31))];$n31['0']=count($cards)-$n31['1'];$g31='';
   if($org67)usort($cards,static fn($a,$b)=>(int)$on31($b)<=>(int)$on31($a)); // stable: the order inside a group stays ?>
  <?php if(!$cards): // v21.0.13: a new system, no tablet yet ?><p class="none40"><?= pp215500_none(count($ids)) ?>.<?php if($boss): ?> <a href="?v=uus">Uus pitseeria</a><?php endif; ?></p><?php endif; ?>
  <?php if(!$org67): ?><div class="points"><?php endif; ?>
  <?php foreach($cards as $c): $id=$c['id'];$p=$c['p'];
   if($org67&&$g31!==($k31=$on31($c)?'1':'0')){echo ($g31!==''?'</div>':'').pp209960_head($k31==='1',$n31[$k31],$k31==='0'&&$boss&&!$mgr?array_keys(pp212000_need($ids,$pts)):[]).'<div class="points">';$g31=$k31;}$r=$rows[(string)$id]??null;$br=pp1848_brand($id);
   if($nFold22&&!$folded22&&$fold22($c)&&!$noFold75){$folded22=true;echo '</div><details class="fold22" id="fold22"><summary><i aria-hidden="true"></i>'.$nFold22.' '.($nFold22===1?'pitseeria':'pitseeriat').' võrgust väljas</summary><div class="points">';}
   $seenAgo=$p['last_seen']?$now-$p['last_seen']:null;$hours=$r?pp1847_today_hours($r['hours']):null;
   $siteWait=$r&&$r['wait']!==null?(int)$r['wait']:null;$ourWait=$p['wait']?:null;
   $old=[];if($release!=='')foreach($p['versions'] as $v)if(version_compare((string)$v,$release,'<'))$old[]=$v;
   $cat=pp1847_json(pp19910_catalog_file((int)$id))??[];$tn=(array)($cat['toppings']??[]);$pn=(array)($cat['products']??[]); // v19.91: names of its own site
   [$tops,$tu]=$r?$nm($r['toppings'],$tn):[[],0];[$prods,$pu]=$r?$nm($r['products'],$pn):[[],0];$off=array_merge($tops,$prods);$offUnknown=$tu+$pu;
   $pt=pp1861_sum($p['days'],$todayK,$tomorrowK);$pl=pp1869_lastweek_sofar(pp1861_sum($p['days'],$wkK,$nowT->modify('-6 days')->format('Y-m-d')),$nowT);
   $tM26=$pt['m'];$d26=$pt['m']>0?pp1869_delta($pt['m'],$pl['m']):'';if(isset($p26[$id])){$pt=$p26[$id]['x'];$d26=$p26[$id]['d'];}
   $st=pp1861_stars(pp1861_ratings($id),$nowT->modify('-6 days')->format('Y-m-d'),$tomorrowK);
   $dg=pp1861_dough_last($id);$sw=pp1843_switches($id);
  ?>
   <article class="point r02 <?= $c['state'] ?> b-<?= $br ?><?= $pt['m']>0?'':' zero02' ?>"><a class="go22" href="?v=koht&amp;id=<?= (int)$id ?>" aria-label="<?= $e($nameOf($id)) ?>"></a>
    <span class="rk02"><?= isset($rank99[$id])?pp1900_medal($rank99[$id]):'' ?></span>
    <?php // v19.13 owner 16.12 «красиво, текст выровняем, лишнюю инфу уберем»: a working pizzeria = only a dot by the name; text only when something is wrong; stars small by the name ?>
<?php $nm13=$nameOf($id);$sp13=mb_strrpos($nm13,' ',0,'UTF-8');$a13=$sp13===false?'':mb_substr($nm13,0,$sp13+1,'UTF-8');$b13=$sp13===false?$nm13:mb_substr($nm13,$sp13+1,null,'UTF-8'); // last word + dot never split ?>
    <div class="nm"><?= $brandChip($id) ?><div><div class="n13"><h3><?= $e($a13) ?><span class="lw13"><?= $e($b13) ?><?php if(!$org67&&$c['state']==='ok'): ?><i class="ok13" role="img" aria-label="Töötab"></i><?php endif; ?></span></h3></div><?= $org67?pp202900_line($op29[$id],false):'' ?><?php if($c['state']!=='ok'&&(!$org67||$c['state']==='warn'||in_array($op29[$id]['k'],['o','q'],true))): // v20.29: a closed or silent pizzeria needs no second line about its tablet ?><span class="state"><i aria-hidden="true"></i><?= $e($c['why']) ?></span><?php endif; ?><?php if($st): ?><small class="st13<?= $st['avg']<4?' low':'' ?>">★ <?= $e(number_format($st['avg'],1,',','')) ?></small><?php endif; ?></div><?= $org67?pp204000_row((int)$id,$nameOf($id)):'' // v20.64 (1), 21.0.18 always ?></div>
    <?= pp19130_bars($p['days'],$nowT,$br) // v19.13: money of the last 7 days, today darker (was today's hourly line) ?>
    <?php // v19.2.1 owner 14.12 «пиццерии в ряд … зачем этот текст»: one row, only facts that need attention (+ stars, otsas)
     $f90=[];
     // v19.17 owner 17.12 «уберем 1 tahvlit 2-st võrgus»: the tablet count line is not shown here any more (Pitseeriad still has it)
     if($c['state']==='warn')$f90[]=['Viimati nägi tellimusi',$ago($c['liveAgo']),'warn'];
     if(!$org67&&$r&&$r['closed'])$f90[]=['','Kodulehel kinni','bad']; // v20.29: said in the line under the name
     if($p['station_ago']!==null||$p['print_waiting']){$okP=$p['station_ago']!==null&&$p['station_ago']<=60;if(!$okP||$p['print_waiting'])$f90[]=['',$okP?$p['print_waiting'].' tšekki ootab printerit':'Printer ei vasta','bad'];}
     // v19.13: stars moved next to the name; «N toodet otsas» removed here (it is in Tooted)
    ?>
    <ul class="f90l"><?php foreach($f90 as $f): [$k,$v,$cl]=$f;$href=$f[3]??''; ?><li class="<?= $cl ?>"><?php if($href!==''): ?><a href="<?= $e($href) ?>"><?php endif; ?><?php if($k!==""): ?><span><?= $e($k) ?></span> <?php endif; ?><b><?= $e($v) ?></b><?php if($href!==''): ?></a><?php endif; ?></li><?php endforeach; ?></ul>
    <?php $bl219=pp211900_blind((int)$id,$p,$nowT); // v21.0.19: not read today, so no «0 €» ?><div class="today t13"><b><?= $g90===''&&$bl219?'–':$e(pp1881_eur0($pt['m'])) ?></b><span class="s13"><?= $d26 ?><span><?= $g90===''&&$bl219?'pole näha':$e(number_format((int)$pt['n'],0,',',' ')).' tell.' ?></span></span><?php // v19.17 owner 17.12 «чтобы видно было сколько вчера» ?><small class="y17"><?= $g90!==''?'täna '.($bl219?'–':$e(pp1881_eur0($tM26))):'eile '.$e(pp211900_eile((int)$id,$p,$nowT)) ?></small></div>
   </article>
  <?php endforeach; ?>
  <?php if(!$org67||$g31!==''): ?></div><?php endif; ?><?php if($folded22): ?></details><?php endif; ?>
  <?php if($org67){$H42['pitseeriad']=(string)ob_get_clean();
   $mine42=pp204200_mine(pp204200_login($mgr),$boss);$c42=['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'boss'=>$boss&&!$mgr];
   if($ids&&in_array('kokku',$mine42,true))$H42['kokku']=pp201000_brief($c42);if($boss&&in_array('memo',$mine42,true))$H42['memo']=pp19500_panel(pp_csrf());
   foreach($mine42 as $k42)if(!isset($H42[$k42])){try{$H42[$k42]=pp204200_block($k42,$c42);}catch(Throwable $x42){error_log('[Peetri tana42] '.$k42.' '.get_class($x42));}}
   echo pp204200_layout($mine42,$H42);} ?>
  <?php // v19.2.1 owner 14.12: pizzerias without a tablet yet are not listed here (they are in Pitseeriad) ?>

  <?php if(!$org67): // v19.67 (2): the «Veel» folds live in their own tabs now (kõrvuti + Kuller ootab → Aruanne, Köögile → Seaded, Lahtiolekuajad → Pitseeriad) ?>
  <h2 class="sect more81">Veel</h2>
  <?php if(count($ids)>1): // v18.69 (1): pizzerias side by side, today or 7 days
   $c7=($_GET['c']??'')==='7';$cFrom=$c7?$nowT->modify('-6 days')->format('Y-m-d'):$todayK;
   $cmp=[];foreach($ids as $id){$x=pp1861_sum($pts[$id]['days'],$cFrom,$tomorrowK);
    if($c7)$y=pp1861_sum($pts[$id]['days'],$nowT->modify('-13 days')->format('Y-m-d'),$cFrom);
    else{$Bp=pp1861_sum($pts[$id]['days'],$wkK,$nowT->modify('-6 days')->format('Y-m-d'));$y=pp1869_lastweek_sofar($Bp,$nowT);}
    $cmp[$id]=['x'=>$x,'y'=>$y,'st'=>pp1861_stars(pp1861_ratings($id),$c7?$cFrom:$nowT->modify('-6 days')->format('Y-m-d'),$tomorrowK)];} ?>
  <details class="panel wide cmpwrap69 daystable fold81" id="vordlus"<?= isset($_GET['c'])?' open':'' ?>>
   <summary><h2><?= pp1895_ico('rank') ?>Pitseeriad kõrvuti</h2></summary>
   <nav class="seg69" aria-label="Periood"><a href="?v=punktid&amp;c=0#vordlus"<?= $c7?'':' aria-current="true"' ?>>Täna</a><a href="?v=punktid&amp;c=7#vordlus"<?= $c7?' aria-current="true"':'' ?>>7 päeva</a></nav>
   <?= pp1869_compare($cmp,$nameOf,$brandChip,$c7?'7 päeva':'Täna') ?>
   <p class="note"><?= $c7?'▲▼ võrreldes eelmise 7 päevaga.':'▲▼ võrreldes eelmise '.$e($wdGen).'ga sama kellaajani.' ?> Hinne: viimased 7 päeva.</p>
  </details>
  <?php endif; ?>

  <?php // v19.12 owner 16.12 (pick 3): how long a ready pizza waits for the courier, per pizzeria, 7 days (read only)
   echo pp19120_panel($ids,$nowT,$nameOf,$brandChip); ?>

  <?php // v19.4.1 owner 15.12: the «N halb hinne →» line on Täna removed (bad reviews stay in Aruanne → Klientide hinded) ?>

  <?php // v18.79 owner 13.12: «Kuu eesmärk не надо» — month goal removed (Täna and Seaded) ?>

  <?php // v18.96: Tainas and Kodulehel otsas moved to their own tabs (?v=tainas, ?v=tooted) ?>

  <?php // v18.81: Köögile status (tasks / notice), read only here; writing is in Seaded (this block refreshes every minute)
   $TK81=array_filter(pp1881m_tasks(),'is_array');$N81=pp1881m_notice();$openT81=0;$wait81=0;
   foreach($TK81 as $x){$tg=pp1894_scope(array_map('intval',(array)($x['to']??[]))?:$ids);$dn=(array)($x['done']??[]);$w=0;foreach($tg as $i)if(!isset($dn[(string)$i]))$w++;if($w){$openT81++;$wait81+=$w;}} ?>
  <?php if($TK81||$N81): ?>
  <details class="panel wide daystable fold81" id="koogile81">
   <summary><h2>Köögile</h2><span><?= $openT81?'<b class="no71">'.$openT81.' ülesannet ootab</b>':'Kõik ülesanded tehtud' ?><?= $N81?' · teadaanne üleval':'' ?></span></summary>
   <?php if($N81): ?><p class="cur81t">„<?= $e($N81['t']) ?>” <small><?= count($N81['seen']) ?> / <?= count($N81['to']?:$ids) ?> kööki nägi</small></p><?php endif; ?>
   <ul class="tasks81"><?php foreach(array_slice($TK81,0,8,true) as $x): $tg=pp1894_scope(array_map('intval',(array)($x['to']??[]))?:$ids);$dn=(array)($x['done']??[]); ?>
    <li><div class="tt81"><b><?= $e($x['t']) ?></b></div><?= pp218700_who(array_map(static fn($i)=>[$nameOf($i),isset($dn[(string)$i])?'tehtud':''],$tg),'tehtud','ootab') ?></li>
   <?php endforeach; ?></ul>
   <p class="note"><a href="?v=pitseeriad#koogile">Uus teade või ülesanne<i class="ar52" aria-hidden="true"></i></a></p>
  </details>
  <?php endif; ?>

  <?php // v18.81 (5): opening hours of every pizzeria from peetripizza.ee
   $todayN81=(int)$nowT->format('N');$hrs81=[];foreach($ids as $id){$r=$rows[(string)$id]??null;if($r)$hrs81[$id]=['w'=>pp1881m_week_hours((array)$r['hours']),'closed'=>!empty($r['closed'])];}
   $closedToday81=0;foreach($hrs81 as $h)if($h['closed']||($h['w'][$todayN81]??null)==='kinni')$closedToday81++; ?>
  <?php if($hrs81): ?>
  <details class="panel wide daystable fold81" id="ajad81">
   <summary><h2><?= pp1895_ico('clock') ?>Lahtiolekuajad</h2><span><?= $closedToday81?'<b class="no71">täna '.$closedToday81.' kinni</b>':'' ?></span></summary>
   <div class="tablewrap"><table class="report hrs81"><thead><tr><th>Pitseeria</th><?php for($d=1;$d<=7;$d++): ?><th class="<?= $d===$todayN81?'today81':'' ?>"><?= PP1861_WD[$d] ?></th><?php endfor; ?></tr></thead><tbody>
   <?php foreach($hrs81 as $id=>$h): ?><tr><th><?= $brandChip($id) ?><?= $e($nameOf($id)) ?><?= $h['closed']?' <b class="no71">ajutiselt suletud</b>':'' ?></th><?php for($d=1;$d<=7;$d++): $v=$h['w'][$d]; ?><?php $o98=pp1898_label(pp1898_point($id)[$d]??null); ?><td data-l="<?= PP1861_WD[$d] ?>" class="<?= $d===$todayN81?'today81':'' ?><?= $v==='kinni'||$o98==='kinni'?' off81h':'' ?>"><?= $v===null?'—':$e($v) ?><?= $o98!==null?'<small class="os98">OS '.$e($o98).'</small>':'' ?></td><?php endfor; ?></tr><?php endforeach; ?>
   </tbody></table></div>
  </details>
  <?php endif; ?>

  <?php endif; // v19.67 (2) ?>
  <p class="note">Uueneb iga minut ise.<?= !empty($site['stale'])?' peetripizza.ee ei vastanud, kodulehe andmed on viimased teadaolevad.':'' ?></p>
  </div>
  <?php if($org67): // v20.44 ?><?= pp204200_edit($mine42,$boss,pp_csrf(),($_GET['ok42']??'')==='tyhi') ?><?php endif; ?>

 <?php elseif(in_array($view,['aruanne','tooted','tainas'],true)): // v18.96: Tooted and Tainas use the same periods
  $pk=pp205700_key($_GET);[$from,$to,$pfrom,$pto,$plabel,$pk]=pp1861_period($pk);
  if($pk==='koik'){$first=$to;foreach($pts as $p0)foreach((array)$p0['days'] as $d=>$x0)if(is_array($x0)&&(int)($x0['n']??0)>0&&$d<$first)$first=$d;if($first<$to)$from=$first;$pfrom=$pto=$from;} // v18.93 «за все время»
  $S=pp1861_empty();$P=pp1861_empty();$perPt=[];$brandDays=[];$R=[];$RR=[];$REV=[];
  $un59=0;$gap59=[];
  foreach($pts as $id=>$p){$x=pp1861_sum($p['days'],$from,$to);$y=pp1861_sum(pp201800_fair((array)$p['days'],$pk,$pto,$nowT),$pfrom,$pto);
   $g59=pp215900_gaps((int)$id,$p,$from,$to,$nowT);if($g59){$gap59+=$g59;if($y['n']>0){$un59++;$y=pp1861_empty();}} // v21.0.59: unread days are not compared with whole ones
   $S=pp1861_merge($S,$x); // v20.18 (1): the last day up to this time
   $P=pp1861_merge($P,$y);$perPt[$id]=[$x,$y];
   $br=pp1848_brand($id);foreach($x['days'] as $d=>$v)$brandDays[$br][$d]=($brandDays[$br][$d]??0)+$v['m'];
   $Ri=pp1861_ratings($id);$RR[$id]=$Ri;$R=array_merge($R,array_values($Ri));
   foreach(pp1861_reviews($Ri,$from,$to,12) as $rv){$rv['id']=$id;$REV[]=$rv;}}
  usort($REV,static fn($a,$b)=>[$b['d'],$b['at']]<=>[$a['d'],$a['at']]);$REV=array_slice($REV,0,12);
  if($un59)$P=pp1861_empty();
  $stars=pp1861_stars($R,$from,$to);$starsP=pp1861_stars($R,$pfrom,$pto);
  $daysList=[];for($d=new DateTimeImmutable($from,$tz);$d->format('Y-m-d')<$to&&$d<=$nowT;$d=$d->modify('+1 day'))$daysList[]=$d->format('Y-m-d');
  $series=[];foreach(PP1848_BRANDS as $bk=>$_)if(isset($brandDays[$bk]))$series[$bk]=$brandDays[$bk];if(!$series)$series=['peetri'=>[]];
  $wdCount=[];foreach($daysList as $d)if(($S['days'][$d]['n']??0)>0){$wd=(int)(new DateTimeImmutable($d.' 12:00',$tz))->format('N');$wdCount[$wd]=($wdCount[$wd]??0)+1;}
  $avgC=$S['mn']?$S['m']/$S['mn']:0;$avgP=$P['mn']?$P['m']/$P['mn']:0;
  $prep=$S['pn']?$S['ps']/$S['pn']:0;$prepP=$P['pn']?$P['ps']/$P['pn']:0;
  $svc=$S['s'];$svcT=array_sum($svc);
  $prevName=['7'=>'eelmise 7 päevaga','30'=>'eelmise 30 päevaga','kuu'=>'eelmise kuu sama ajaga','eelmine'=>'üle-eelmise kuuga','koik'=>''][$pk]??('ajaga '.pp205700_span($pfrom,(new DateTimeImmutable($pto.' 12:00',$tz))->modify('-1 day')->format('Y-m-d')));$tot57=$pk!=='koik'&&pp205700_same($pk); // v20.57 (247): totals of different numbers of days are not compared
  // v18.93 (owner 14.12 «сделай все в ряд, не по разным окнам»): no Raha/Kliendid/Köök tabs, one page
  $at='all'; ?>
  <?php // v19.6 owner 15.12 «полоса на всех страницах»: the big period bar only on Aruanne; Tooted and Tainas get small chips on the panels that use the period
   $pmini60=static function(string $anchor)use($e,$view,$pk):string{$o='<nav class="pmini60" aria-label="Periood">';foreach(['7'=>'7 päeva','30'=>'30 päeva','kuu'=>'See kuu'] as $k=>$v)$o.='<a href="?v='.$e($view).'&amp;p='.$k.'#'.$anchor.'"'.((string)$k===$pk?' aria-current="true"':'').'>'.$v.'</a>';return $o.'</nav>';}; ?>
  <?php if($view==='aruanne'&&!$org67): // v19.87 (1): periods live in the green hero ?><div class="pbar69"><nav class="periods" aria-label="Periood"><?php foreach(PP1861_PERIODS as $k=>$v): ?><a href="?v=<?= $e($view) ?>&amp;p=<?= $k ?>"<?= (string)$k===$pk?' aria-current="true"':'' ?>><?= $v ?></a><?php endforeach; ?></nav><?php if($org67&&$prevName!==''): // v19.67 (3): every ▲▼ on this page compares with the same thing ?><span class="vs67">▲▼ võrreldes <?= $e($prevName) ?></span><?php endif; ?></div><?php endif; ?>
  <?php if($view==='aruanne'): // v18.96 ?>
  <?php if(!$S['n']&&!$org67): // v19.4 (6); v19.87: in the hero ?><p class="empty22 big"><?= pp1895_ico('table') ?><span><b>Selles perioodis tellimusi pole.</b>Vali üleval pikem periood, näiteks „30 päeva” või „Kogu aeg”.</span></p><?php endif; ?>
  <?php // v18.92: each part shows only its own numbers; «—» tiles are not shown ?>
  <?php if(!$org67): // v19.87 (3): own tiles under the hero ?>
  <section class="kpis kpis92 t-all" aria-label="<?= $e($plabel) ?>">
   <?php // v19.17 owner 17.12 «на зелёной плашке маленький график для красоты волной»: money per day of the period, smooth line, no numbers
    $wv17=array_map(static fn($d)=>(int)($S['days'][$d]['m']??0),$daysList);if(count($wv17)>40){$ch17=(int)ceil(count($wv17)/30);$wv17=array_map('array_sum',array_chunk($wv17,$ch17));}
    $wave17='';if(count($wv17)>=3&&max($wv17)>0){$W=200;$H=44;$mx=max($wv17);$n=count($wv17);$pt17=[];foreach($wv17 as $i=>$v)$pt17[]=[$i*$W/($n-1),$H-4-($v/$mx)*($H-10)];
     $d17='M'.round($pt17[0][0],1).' '.round($pt17[0][1],1);for($i=0;$i<$n-1;$i++){$p0=$pt17[max(0,$i-1)];$p1=$pt17[$i];$p2=$pt17[$i+1];$p3=$pt17[min($n-1,$i+2)];
      $d17.=' C'.round($p1[0]+($p2[0]-$p0[0])/6,1).' '.round($p1[1]+($p2[1]-$p0[1])/6,1).' '.round($p2[0]-($p3[0]-$p1[0])/6,1).' '.round($p2[1]-($p3[1]-$p1[1])/6,1).' '.round($p2[0],1).' '.round($p2[1],1);}
     $wave17='<svg class="wave17" viewBox="0 0 '.$W.' '.$H.'" preserveAspectRatio="none" aria-hidden="true" focusable="false"><defs><linearGradient id="wg17" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#bff0d4" stop-opacity=".35"/><stop offset="1" stop-color="#bff0d4" stop-opacity="0"/></linearGradient></defs><path d="'.$d17.' L'.$W.' '.$H.' L0 '.$H.' Z" fill="url(#wg17)"/><path d="'.$d17.'" fill="none" stroke="#bff0d4" stroke-opacity=".8" stroke-width="1.6" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';} ?>
   <div class="kpi main<?= $wave17!==''?' w17':'' ?>"><span class="k">Käive</span><b><?= $e(pp1881_eur0($S['m'])) ?></b><?= pp1861_delta($S['m'],$P['m']) ?><?= $wave17 ?></div>
   <div class="kpi"><span class="k">Tellimusi</span><b><?= $e(number_format((int)$S['n'],0,',',' ')) ?></b><?= pp1861_delta($S['n'],$P['n']) ?></div>
   <div class="kpi"><span class="k">Pitsasid</span><b><?= $e(number_format((int)$S['p'],0,',',' ')) ?></b><?= pp1861_delta($S['p'],$P['p']) ?></div>
   <?php if($stars): ?><div class="kpi"><span class="k">Klientide hinne</span><b><span class="star" aria-hidden="true">★</span> <?= $e(number_format($stars['avg'],1,',','')) ?></b><?= $starsP?pp1861_delta($stars['avg'],$starsP['avg']):'<span class="dl flat">'.(int)$stars['n'].((int)$stars['n']===1?' hinne':' hinnet').'</span>' ?></div><?php endif; ?>
   <?php // v19.17 owner 17.12: «Keskmine tšekk» and «Valmistamine» tiles removed everywhere ?>
  </section>
  <?php endif; ?>
  <?php // v19.4.1: «7 päeva · ▲▼ võrreldes …» removed (owner: less text) ?>

  <?php if(true): // v18.93 one page ?>
  <?php // v18.92: chart by pizzeria (same colours as «Täna»), then the ranking, then losses
   $aWeek=count($daysList)>90; // v18.93: «Kogu aeg» longer than 90 days → one column per week
   $aWk=static fn(string $d):string=>(new DateTimeImmutable($d.' 12:00',new DateTimeZone('Europe/Tallinn')))->modify('monday this week')->format('Y-m-d');
   $aList=$aWeek?array_values(array_unique(array_map($aWk,$daysList))):$daysList;
   $aSer=[];$aNames=[];$aTot=[];$aCol=[];$ai=0;$aSorted=$perPt;uasort($aSorted,static fn($a,$b)=>$b[0]['m']<=>$a[0]['m']);
   foreach($aSorted as $id=>[$x,$y]){if($x['m']<=0)continue;$k='p'.min($ai,9);$ai++;$aCol[$id]=$k;
    foreach($x['days'] as $d=>$v){$dk=$aWeek?$aWk($d):$d;$aSer[$k][$dk]=($aSer[$k][$dk]??0)+(int)$v['m'];}
    $aNames[$k]=isset($aNames[$k])?'Teised':$nameOf($id);$aTot[$k]=($aTot[$k]??0)+(int)$x['m'];}
   // v19.2.1 owner 14.12 «проверь всё»: with many pizzerias ten colours were a rainbow — then one colour per brand
   if($ai>4){$aSer=[];$aNames=[];$aTot=[];$aCol=[];
    foreach($aSorted as $id=>[$x,$y]){if($x['m']<=0)continue;$k=pp1848_brand($id)==='pappa'?'bq':'bp';$aCol[$id]=$k;
     foreach($x['days'] as $d=>$v){$dk=$aWeek?$aWk($d):$d;$aSer[$k][$dk]=($aSer[$k][$dk]??0)+(int)$v['m'];}
     $aNames[$k]=$k==='bq'?'Pappa Pizza':'Peetri Pizza';$aTot[$k]=($aTot[$k]??0)+(int)$x['m'];}}
   $aSumD=[];
   $aBest=null;$aBestV=0;foreach($aList as $d){$v=0;foreach($aSer as $sx)$v+=(int)($sx[$d]??0);$aSumD[$d]=$v;if($v>$aBestV){$aBestV=$v;$aBest=$d;}}
   $aAvg=pp202600_avg($aSumD,$aWeek?$aWk($nowT->format('Y-m-d')):$nowT->format('Y-m-d')); // v20.26 (1): finished days or weeks; before, «nädalas» was an average day
   $DN81=pp1881m_daynotes();$dnP81=array_filter($DN81,static fn($v,$k)=>$k>=$from&&$k<$to,ARRAY_FILTER_USE_BOTH); ?>
  <?php if($org67): // v19.87 (1)(2)(3) owner 23.12 «Aruanne должно быть просто супер вау»: green hero like Täna + three numbers
   $cmp87=$tot57&&pp19830_comparable(pp19870_pdays($perPt,0),pp19870_pdays($perPt,1));
   $tdK87=$nowT->format('Y-m-d');$now87=$aWeek?$aWk($tdK87):$tdK87;$now87=$to>$tdK87?$now87:'';
   $fromDt87=new DateTimeImmutable($from.' 12:00',$tz);$toDt87=(new DateTimeImmutable($to.' 12:00',$tz))->modify('-1 day');if($toDt87>$nowT)$toDt87=$nowT; ?>
  <section class="hero ar87" aria-label="Käive, <?= $e($plabel) ?>">
   <div class="money">
    <nav class="seg90 seg87" aria-label="Periood"><?php foreach(PP1861_PERIODS as $k=>$v): ?><a href="?v=aruanne&amp;p=<?= $k ?>"<?= (string)$k===$pk?' aria-current="true"':'' ?>><?= $e($k==='eelmine'?'Eelm. kuu':($k==='koik'?'Kõik':$v)) ?></a><?php endforeach; ?></nav>
    <?= pp205700_picker('aruanne',$pk,$nowT) // v20.57 (247) ?>
    <span class="k">Käive · <?= $e(pp205700_parse($pk)?$plabel:$fromDt87->format('j.n').'–'.$toDt87->format('j.n')) ?></span>
    <b class="big"><?= $e(pp1881_eur0($S['m'])) ?></b>
    <?php if($cmp87&&$P['m']>0): ?><span class="vs69"><?= pp1869_delta($S['m'],$P['m']) ?> enne <?= $e(pp1881_eur0($P['m'])) ?><?= pp212700_html(pp212700_period($from,min($to,$nowT->modify('+1 day')->format('Y-m-d')),$pfrom,$pto)) // v21.0.27 ?></span><?php endif; ?>
    <?php if($un59): ?><?= pp212700_html('Võrdlust pole: '.$un59.' pitseeria viimased päevad on lugemata.') // v21.0.59 ?><?php endif; ?><?= pp212700_html(pp215900_lost_line($pts,$from)) ?>
   </div>
   <figure class="chart chart90">
    <?php if($S['m']>0): ?>
     <div class="chartwrap90 cw830"><?= pp19830_days_svg($aList,$aSer?:['p0'=>[]],$aNames?:['p0'=>''],$aWeek?[]:$DN81,$now87,$aWeek,false,true,$aWeek?[]:$gap59) ?><?= pp19830_days_svg($aList,$aSer?:['p0'=>[]],$aNames?:['p0'=>''],$aWeek?[]:$DN81,$now87,$aWeek,true,true,$aWeek?[]:$gap59) ?></div>
     <div class="fr207"><ul class="sum830"><li class="avg"><span><i aria-hidden="true"></i>Keskm. <?= $aWeek?'nädalas':'päevas' ?></span><b><?= $e(pp1881_eur0((int)round($aAvg))) ?></b></li><?php if($aBest): $bd=new DateTimeImmutable($aBest.' 12:00',$tz); ?><li><span>Parim <?= $aWeek?'nädal':'päev' ?></span><b><?= $e(($aWeek?'':PP1861_WD[(int)$bd->format('N')].' ').$bd->format('j.n')) ?> · <?= $e(pp1881_eur0($aBestV)) ?></b></li><?php endif; ?></ul>
     <?php if(count($aSer)>1): ?><ul class="leg90 leg87"><?php foreach($aTot as $k=>$v): if($v<=0)continue; ?><li class="<?= $k ?>"><i></i><span><?= $e(in_array($k,['bp','bq'],true)?str_replace(' Pizza','',$aNames[$k]):$aNames[$k]) ?></span> <b><?= $e(pp1881_eur0($v)) ?></b></li><?php endforeach; ?></ul><?php endif; ?></div><?php // v20.7 (6) ?>
    <?php else: ?><p class="empty90"><?php $any55=false;foreach($pts as $p55)foreach((array)$p55['days'] as $x55)if((int)($x55['n']??0)>0){$any55=true;break 2;} // v21.0.55 ?><b><?= $any55?'Selles perioodis tellimusi pole.':'Tellimusi pole veel näha.' ?></b> <?= $any55?($pk==='koik'?'':'Vali pikem periood, näiteks „30 päeva” või „Kõik”.'):'Aruanne täitub ise, kui köök saab esimese tellimuse.' ?></p><?php endif; ?>
   </figure>
  </section>
  <section class="kp87" aria-label="<?= $e($plabel) ?>">
   <div><span>Tellimusi</span><b><?= $e(number_format((int)$S['n'],0,',',' ')) ?></b><?= pp19870_delta((float)$S['n'],(float)$P['n'],$cmp87) ?></div>
   <div><span>Pitsasid</span><b><?= $e(number_format((int)$S['p'],0,',',' ')) ?></b><?= pp19870_delta((float)$S['p'],(float)$P['p'],$cmp87) ?></div>
   <?php if($stars): // v21.0.62: no empty tile ?><div><span>Hinne</span><b><i aria-hidden="true">★</i> <?= $e(number_format($stars['avg'],1,',','')) ?></b><?= pp19870_dstar($stars,$starsP?:null,$cmp87) ?></div><?php endif; ?>
  </section>
  <?php else: ?>
  <section class="panel wide pz92">
   <header><h2><?= pp1895_ico('chart') ?><?= $aWeek?'Käive nädalate kaupa':'Käive päevade kaupa' ?></h2></header>
   <?php if($S['m']>0): ?>
    <div class="chartwrap90"><?= pp1861_days_svg($aList,$aSer?:['p0'=>[]],$aNames?:['p0'=>''],$aWeek?[]:$DN81) ?><?= $org67?pp1861_days_svg($aList,$aSer?:['p0'=>[]],$aNames?:['p0'=>''],$aWeek?[]:$DN81,560,'tall74'):'' // v19.74 (5): taller copy for the phone (CSS shows one of the two) ?></div>
    <?php if(count($aSer)>1): // v19.57 (3): which colour is which pizzeria ?><ul class="leg90 leg570"><?php foreach($aTot as $k=>$v): if($v<=0)continue; ?><li class="<?= $k ?>"><i></i><?= $e($aNames[$k]) ?> <b><?= $e(pp1881_eur0($v)) ?></b></li><?php endforeach; ?></ul><?php endif; ?>
    <p class="sum90"><span>keskmiselt <b><?= $e(pp1881_eur0((int)round($aAvg))) ?></b> päevas</span><?php if($aBest): $bd=new DateTimeImmutable($aBest.' 12:00',$tz); ?><span>parim <?= $aWeek?'nädal ':'' ?><b><?= $e(($aWeek?'':PP1861_WD[(int)$bd->format('N')].' ').$bd->format('j.n')) ?></b> <?= $e(pp1881_eur0($aBestV)) ?></span><?php endif; ?></p>
   <?php else: ?><p class="empty">Selles perioodis pole veel tellimusi.</p><?php endif; ?>
   <?php if($dnP81): ?><ul class="dn81list"><?php foreach(array_reverse($dnP81,true) as $d=>$t): $dt=new DateTimeImmutable($d.' 12:00',$tz); ?><li><span class="when"><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n')) ?></span><?= $e($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
   <?php if($boss): // v21.0.2: only the owner's note is saved ?><details class="act dnf81" id="paevad"><summary>Lisa päevale märge</summary>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="daynote"><input type="hidden" name="p" value="<?= $e($pk) ?>">
     <input type="date" name="day" value="<?= $e($nowT->format('Y-m-d')) ?>" max="<?= $e($nowT->modify('+60 days')->format('Y-m-d')) ?>" aria-label="Päev" required>
     <input name="text" maxlength="80" placeholder="Nt: kampaania 2 pitsat, jõulud, lumi" aria-label="Märge">
     <button type="submit" class="primary">Salvesta</button></form>
   </details><?php endif; ?>
  </section>
  <?php endif; // v19.87 ?>

  <?= $org67?pp205700_compare($ids,$pts,$pk,$nowT):'' // v20.57 (247) ?>
  <?= $org67?pp201100_month(['ids'=>$ids,'pts'=>$pts,'now'=>$nowT],$pk):'' // v20.11 (3) ?>
  <?= $org67?'':pp19420_week_html($ids,$pts,$nameOf,$brandChip,$nowT) // v19.42 (1)(2)(3); v19.67 (3): not on Aruanne any more — a second, different comparison on the same page (still on the pizzeria page) ?>

  <?php if(!$org67): // v19.87 (6): table, A4 and Excel in one row at the bottom ?>
  <details class="panel wide daystable"><summary><h2><?= pp1895_ico('table') ?>Päevade tabel</h2></summary>
   <div class="tablewrap"><table class="report">
    <thead><tr><th>Päev</th><th>Käive</th><th>Tellimusi</th><th>Märge</th></tr></thead><tbody>
    <?php foreach(array_reverse($daysList) as $d): $x=$S['days'][$d]??['n'=>0,'m'=>0];$dt=new DateTimeImmutable($d.' 12:00',$tz); ?>
     <tr<?= $x['n']?'':' class="empty"' ?>><th><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('d.m')) ?></th><td data-l="Käive"><?= $x['n']?$e(pp1861_eur($x['m'])):'—' ?></td><td data-l="Tellimusi"><?= (int)$x['n'] ?></td><td data-l="Märge"><?= isset($DN81[$d])?$e($DN81[$d]):'' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </details>
  <?php endif; ?>
  <?php if(!$org67): ?><div class="dl92"><span>Lae alla</span><span class="pbtn81"><a class="a4btn69" href="?v=kuu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/></svg>Kuu aruanne A4</a><a class="a4btn69 xl81" href="?v=excel<?= $pk==='eelmine'?'&amp;m='.$e($nowT->modify('first day of last month')->format('Y-m')):'' ?>" download><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 9h16M4 15h16M10 3v18"/></svg>Excel raamatupidajale</a></span></div><?php endif; ?>

  <?php if($org67&&count($ids)>1): // v20.1 (2) ?><div class="two20"><?php endif; ?>
  <?php if(count($ids)>1): $cmp=[];foreach($perPt as $id=>[$x,$y])$cmp[$id]=['x'=>$x,'y'=>$y,'st'=>pp1861_stars($RR[$id]??[],$from,$to)]; ?>
  <section class="panel wide pz92">
   <header><h2><?= pp1895_ico('rank') ?>Pitseeriad</h2><?= $org67?'<p class="r87">osa käibest</p>':'' ?></header>
   <?= $org67?pp19870_points($cmp,$nameOf,$brandChip,$cmp87):pp1892_rank($cmp,$nameOf,$brandChip,$aCol) // v19.87 (4) ?>
  </section>
  <?php endif; ?>

  <?php // v19.2.1 owner 14.12 «популярные пиццы в aruanne»: top 10 pizzas of the period (drinks, dips and desserts left out by the site catalogue + volume)
   $pz21=pp1922_pizzas($S['z'],1000);$pzSum21=array_sum($S['z'])?:1;$pzMx21=$pz21?max($pz21):1; ?>
  <section class="panel wide pop21">
   <header><h2><?= pp1895_ico('pizza') ?>Populaarsemad pitsad</h2></header>
   <?php if($pz21): // v19.42 (5): ▲▼ in pieces vs the previous period; v19.87 (5): top 5 with the share ?><?= $org67?pp19870_pizzas($pz21,$tot57&&$P['n']>0?$P['z']:null):pp19420_pz_list($pz21,$tot57&&$P['n']>0?$P['z']:null) ?>
   <p class="more21"><a href="?v=tooted&amp;p=<?= $e($pk) ?>"><?= $org67&&count($pz21)>5?'Kõik '.count($pz21).' pitsat ja muud tooted':'Kõik tooted' ?><i class="ar52" aria-hidden="true"></i></a></p>
   <?php else: ?><p class="empty">Selles perioodis pole veel pitsasid müüdud.</p><?php endif; ?>
  </section>
  <?php if($org67&&count($ids)>1): ?></div><?php endif; ?>
  <?php if($org67): $t87=isset($_GET['t87']); // v19.87 (6) ?>
  <?= pp19870_bottom($pk,$t87,'?v=excel'.($pk==='eelmine'?'&amp;m='.$e($nowT->modify('first day of last month')->format('Y-m')):'')) ?>
  <?php if($t87): ?>
  <section class="panel wide daystable tb87" id="tabel87"><header><h2><?= pp1895_ico('table') ?>Päevade tabel</h2></header>
   <div class="tablewrap"><table class="report">
    <thead><tr><th>Päev</th><th>Käive</th><th>Tellimusi</th><th>Märge</th></tr></thead><tbody>
    <?php foreach(array_reverse($daysList) as $d): $x=$S['days'][$d]??['n'=>0,'m'=>0];$dt=new DateTimeImmutable($d.' 12:00',$tz); ?>
     <tr<?= $x['n']?'':' class="empty"' ?>><th><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('d.m')) ?></th><td data-l="Käive"><?= $x['n']?$e(pp1861_eur($x['m'])):'—' ?></td><td data-l="Tellimusi"><?= (int)$x['n'] ?></td><td data-l="Märge"><?= isset($DN81[$d])?$e($DN81[$d]):'' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
  <section class="dn87">
   <?php if($dnP81): ?><ul class="dn81list"><?php foreach(array_reverse($dnP81,true) as $d=>$t): $dt=new DateTimeImmutable($d.' 12:00',$tz); ?><li><span class="when"><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n')) ?></span><?= $e($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
   <?php if($boss): // v21.0.2: only the owner's note is saved ?><details class="act dnf81" id="paevad"><summary>Lisa päevale märge</summary>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="daynote"><input type="hidden" name="p" value="<?= $e($pk) ?>">
     <input type="date" name="day" value="<?= $e($nowT->format('Y-m-d')) ?>" max="<?= $e($nowT->modify('+60 days')->format('Y-m-d')) ?>" aria-label="Päev" required>
     <input name="text" maxlength="80" placeholder="Nt: kampaania 2 pitsat, jõulud, lumi" aria-label="Märge">
     <button type="submit" class="primary">Salvesta</button></form>
   </details><?php endif; ?>
  </section>
  <?php endif; ?>
  <?php // v19.57 (3) owner 18.12 «на миллион»: the main six stay on top, the rest under one «Veel aruandeid» ?>
  <details class="panel wide more570" id="veel570"<?= $org67?' open':'' ?>><summary><h2><?= pp1895_ico('table') ?>Veel aruandeid</h2><span class="chev81" aria-hidden="true"></span></summary><div class="more570b<?= $org67?' r13':'' ?>"><?php ob_start(); // v20.13 (1): rows ?>
  <?php $pz13=pp19420_points_pz_html($perPt,$nameOf,$brandChip,$plabel,$tot57);echo $org67?pp201300_matrix($perPt,$nameOf,$brandChip,$pz13):$pz13; // v19.42 (4)(5); v20.13 (4) ?>
  <?= $org67?pp19120_panel($ids,$nowT,$nameOf,$brandChip):'' // v19.67 (2): «Kuller ootab» moved here from Täna ?>

  <?php // v19.24 owner 17.12 «в статистике показывать эффективность точки» (picked 4 + 5): Tõhusus ranking + who closed the pizzeria
   $sr24=pp1847_site_rows()['rows']??[];$T24=[];
   foreach($pts as $id=>$p){ // hours count from the pizzeria's first order day, not before it joined
    $fd24=array_keys(array_filter((array)$p['days'],static fn($v)=>is_array($v)&&(int)($v['n']??0)>0));$st24=$fd24?max($from,(string)min($fd24)):$from;
    $r24=pp19240_point((int)$id,(array)($sr24[(string)$id]['hours']??[]),$perPt[$id][0]??[],$st24,$to,$nowT);
    if($r24['n']===0){$r24['mh']=null;$r24['nh']=null;} // v19.84: no orders read = no data (it was 0 €/h and pulled the average down)
    if($r24['work']>0||$r24['n']>0)$T24[$id]=$r24;}
   uasort($T24,static fn($a,$b)=>[$b['mh']===null?-1:$b['mh'],$a['pct']??0]<=>[$a['mh']===null?-1:$a['mh'],$b['pct']??0]);
   // v19.36 owner 17.12 «Улучшим» (all 6): one line per pizzeria, bar vs the best, Ise kinni only when it happened, ▲▼ vs the previous period,
   // network average on top, «h päevas» instead of the total
   $P24=[];foreach($T24 as $id=>$r){$fd24=array_keys(array_filter((array)$pts[$id]['days'],static fn($v)=>is_array($v)&&(int)($v['n']??0)>0));$ps24=$fd24?max($pfrom,(string)min($fd24)):$pfrom;
    if($pk!=='koik'&&$ps24<$pto){$q=pp19240_point((int)$id,(array)($sr24[(string)$id]['hours']??[]),$perPt[$id][1]??[],$ps24,$pto,$nowT);if($q['mh']!==null)$P24[$id]=$q['mh'];}}
   $best24=0.0;$sw24=0.0;$sm24=0;$sn24=0;foreach($T24 as $r){if($r['mh']!==null)$best24=max($best24,$r['mh']);if($r['work']>=60&&$r['n']>0){$sw24+=$r['work'];$sm24+=$r['m'];$sn24+=$r['n'];}}
   $avg24=$sw24>=60?$sm24/($sw24/60):null;$avgN24=$sw24>=60?$sn24/($sw24/60):null;
   $L24=pp19240_latest(array_keys($pts),$from,$to,$nowT,15);$X24=false;foreach($T24 as $r)if($r['ise']>=1||$r['kuller']>=1)$X24=true; ?>
  <?php if($T24&&(array_filter($T24,static fn($r)=>$r['mh']!==null)||$L24)): // v19.57 (3): not a list of dashes ?>
  <section class="panel wide t24" id="tohusus">
   <header><h2><?= pp1895_ico('rank') ?>Käive tunnis</h2><p><?= $e($plabel) ?>. Lahtiolekuaja järgi.</p></header>
   <?php if($avg24!==null): ?><p class="avg24">Keskmine <b><?= $e(pp1881_eur0((int)round($avg24))) ?></b> tunnis · <?= $e(number_format((float)$avgN24,1,',','')) ?> tell.</p><?php endif; ?>
   <ol class="t24r">
   <?php $i24=0;foreach($T24 as $id=>$r): $i24++;$low24=$r['mh']===null||($avg24!==null&&$r['mh']<$avg24*0.95); ?>
    <li class="<?= $low24?'low24':'' ?><?= $r['ise']>=1?' ise24':'' ?>">
     <span class="n24"><?= $i24 ?></span>
     <span class="w24"><b><?= $brandChip($id) ?><?= $e($nameOf($id)) ?></b>
      <small><?= $r['hpd']!==null?$e(number_format($r['hpd'],1,',','')).' h päevas':'—' ?><?= $r['nh']!==null?' · '.$e(number_format($r['nh'],1,',','')).' tell./h':' · tellimusi pole' ?></small>
      <?php if($r['ise']>=1): ?><em class="x24">kinni <?= $e(pp19240_min($r['ise'])) ?> · <?= (int)$r['n_ise'] ?>×</em><?php endif; ?>
      <?php if($r['kuller']>=1): ?><em class="x24">kuller väljas <?= $e(pp19240_min($r['kuller'])) ?></em><?php endif; ?>
      <?php if($r['mh']!==null&&$best24>0): ?><svg class="bar24" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect width="100" height="4" rx="2" class="bg"/><rect width="<?= max(2,round($r['mh']*100/$best24,1)) ?>" height="4" rx="2" class="fg"/></svg><?php endif; ?>
     </span>
     <span class="v24"><b><?= $r['mh']!==null?$e(pp1881_eur0((int)round($r['mh']))).'<small>/h</small>':'—' ?></b><?php $d24=isset($P24[$id])&&$r['mh']!==null?pp1861_delta($r['mh'],$P24[$id]):'';echo str_contains($d24,'flat')?'':$d24; // no «sama kui enne» (less text) ?></span>
    </li>
   <?php endforeach; ?></ol>
   <?php if($X24): ?><p class="hint t24h">„kinni” = pitseeria oli lahtiolekuajal kodulehel kinni ja seda ei pannud kinni Robinsoni OS ega lahtiolekuaeg. „kuller väljas” = kodulehel oli kuller välja lülitatud.</p><?php endif; ?>
   <?php if($L24&&!$org67): // v20.52 (188): in «Millal koduleht oli kinni» ?>
   <details class="t24l" id="kinni24"<?= isset($_GET['k24'])?' open':'' ?>><summary>Kinni panemised <span><?= count($L24) ?></span></summary>
    <ul><?php foreach($L24 as $c): $a24=(new DateTimeImmutable('@'.intdiv($c['a'],1000)))->setTimezone($tz);$b24=(new DateTimeImmutable('@'.intdiv($c['b'],1000)))->setTimezone($tz); ?>
     <li class="by-<?= $e($c['by']) ?>"><span class="w24"><?= $brandChip($c['id']) ?><?= $e($nameOf($c['id'])) ?></span><small><?= $e(PP1861_WD[(int)$a24->format('N')].' '.$a24->format('j.n H:i')) ?>–<?= $c['now']?'praegu':$e($b24->format('H:i')) ?></small><b><?= $e(pp19240_min(($c['b']-$c['a'])/60000)) ?></b><span class="by24"><?= $e(PP19240_BY[$c['by']]) ?></span></li>
    <?php endforeach; ?></ul>
   </details>
   <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php // v19.84 owner 23.12 «Tagasilükatud сделаем»: the old «Tühistatud» fold (v18.81) as a list per pizzeria in the style of «Käive tunnis».
   // Same data (private_data/orders-v1881-*): k = our kitchen refused («Keeldu»), s = cancelled on peetripizza.ee (customer or the Peetri panel, the site does not say which).
   $X=['n'=>0,'m'=>0,'k'=>0,'s'=>0,'list'=>[]];$XP=[];
   foreach($ids as $id){$c=pp1881_cancels($id,$from,$to);if($c['n']>0)$XP[$id]=$c;foreach(['n','m','k','s'] as $q)$X[$q]+=$c[$q];$X['list']=array_merge($X['list'],$c['list']);}
   usort($X['list'],static fn($a,$b)=>$b['at']<=>$a['at']);
   uasort($XP,static fn($a,$b)=>[$b['n'],$b['m']]<=>[$a['n'],$a['m']]);
   $allN84=$S['n']+$X['n'];$mx84=$XP?max(array_map(static fn($c)=>$c['n'],$XP)):0;
  ?>
  <?php if($ids): ?>
  <section class="panel wide t24 x81 tl84" id="tagasilukatud">
   <header><h2><?= pp1895_ico('x') ?>Tagasilükatud</h2><p><?= $e($plabel) ?>. Need ei ole käibes.</p></header>
   <?php if(!$X['n']): ?><p class="empty">Selles perioodis ei lükatud ühtegi tellimust tagasi.</p>
   <?php else: ?>
   <p class="avg24">Kokku <b><?= (int)$X['n'] ?></b> · <b><?= $e(pp1881_eur0($X['m'])) ?></b><?php if($allN84): ?> · <?= $e(number_format($X['n']*100/$allN84,1,',','')) ?>% tellimustest<?php endif; ?></p>
   <ol class="t24r">
   <?php $i84=0;foreach($XP as $id=>$c): $i84++;$ok84=pp1861_sum($pts[$id]['days']??[],$from,$to)['n'];$tot84=$ok84>0?$ok84+$c['n']:0; // no sales read = no honest % ?>
    <li>
     <span class="n24"><?= $i84 ?></span>
     <span class="w24"><b><?= $brandChip($id) ?><?= $e($nameOf($id)) ?></b>
      <small><?= implode(' · ',array_filter([$c['k']?'köök '.(int)$c['k']:'',$c['s']?'kodulehel '.(int)$c['s']:'',$tot84?$e(number_format($c['n']*100/$tot84,1,',','')).'%':''])) ?></small>
      <svg class="bar24" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true" focusable="false"><rect width="100" height="4" rx="2" class="bg"/><rect width="<?= max(2,round($c['n']*100/max(1,$mx84),1)) ?>" height="4" rx="2" class="fg"/></svg>
     </span>
     <span class="v24"><b><?= (int)$c['n'] ?><small>tk</small></b><span class="m84"><?= $e(pp1881_eur0((int)$c['m'])) ?></span></span>
    </li>
   <?php endforeach; ?></ol>
   <p class="hint t24h">„köök” = köök vajutas „Keeldu”. „kodulehel” = tühistati kodulehel (klient või Peetri paneel, leht ei ütle kumb). % = osa pitseeria tellimustest.</p>
   <details class="t24l" id="viimased84"><summary>Viimased <span><?= min(12,count($X['list'])) ?></span></summary>
    <ul class="xl13"><?php foreach(array_slice($X['list'],0,12) as $r): $tm=$r['at']?(new DateTimeImmutable('@'.intdiv($r['at'],1000)))->setTimezone($tz):new DateTimeImmutable($r['d'].' 12:00',$tz); ?>
     <li><span class="w13"><?= count($ids)>1?$brandChip($r['id']).$e($nameOf($r['id'])):($r['n']!==''?'#'.$e($r['n']):'—') ?></span><b><?= $r['m']!==null?$e(pp1861_eur((int)$r['m'])):'—' ?></b><small><?= $e(PP1861_WD[(int)$tm->format('N')].' '.$tm->format('j.n'.($r['at']?' H:i':''))) ?><?php if(count($ids)>1&&$r['n']!==''): ?> · #<?= $e($r['n']) ?><?php endif; ?> · <span class="<?= $r['w']==='k'?'k13':'' ?>"><?= $r['w']==='k'?'Köök keeldus':'Kodulehel' ?></span></small><?php if($r['r']!==''): ?><p class="rc">„<?= $e($r['r']) ?>”</p><?php endif; ?></li>
    <?php endforeach; ?></ul>
   </details>
   <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php // v19.13 owner 16.12 «это вообще уберем»: «Millal klient tellida ei saanud» removed from Aruanne (samples are still kept) ?>

  <?= pp19320_aruanne_html(['boss'=>$boss,'nameOf'=>$nameOf,'perPt'=>$perPt,'from'=>$from,'to'=>$to,'pk'=>$pk,'plabel'=>$plabel,'pts'=>$pts,'now'=>$nowT]) // v19.32 ?>

  <?= pp19410_aruanne_html(['ids'=>$ids,'nameOf'=>$nameOf,'from'=>$from,'to'=>$to,'plabel'=>$plabel]) // v19.41 owner 18.12 «бонусы клиентов: сколько начислено и потрачено по точкам» ?>

  <?= pp19480_aruanne_html(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'from'=>$from,'to'=>$to,'plabel'=>$plabel]) // v19.48 owner 18.12 «в админку добавь чем больше всего оплачивают» ?>
  <?= pp19530_aruanne_html(['boss'=>$boss,'scope'=>$kbScope,'nameOf'=>$nameOf,'from'=>$from,'to'=>$to,'plabel'=>$plabel,'pts'=>$pts]) // v19.53: Kaebused, 100 tellimuse kohta ?>

  <?php endif; // raha ?>

  <?php if(true): ?>
  <section class="panel wide" id="millal13">
   <header><h2><?= pp1895_ico('clock') ?>Millal on kõige rohkem tööd</h2><p>Keskmiselt tellimusi tunnis, nädalapäeva järgi</p></header>
   <?= pp1861_heat_html($S['wh'],$wdCount)?:'<p class="empty">Siin pole veel midagi näidata. See täitub, kui köök saab tellimusi.</p>' ?>
  </section>
  <?php endif; ?>

  <?= $org67?pp203000_extras($perPt,$nameOf,$brandChip):'' // v20.30 (21) ?>
  <?php if(true): ?>
  <div class="grid2">
   <section class="panel" id="kuidas13">
    <header><h2><?= pp1895_ico('bag') ?>Kuidas telliti</h2></header>
    <?php if($svcT>0): $lab=['k'=>'Kaasa','d'=>'Kuller','h'=>'Kohapeal']; ?>
     <?php // v19.3 (5): one line, only what happened ?>
     <ul class="svc22"><?php foreach($lab as $k=>$v): if(!$svc[$k])continue; ?><li class="s-<?= $k ?>"><i></i><?= $v ?> <b><?= round($svc[$k]*100/$svcT) ?>%</b> <small><?= (int)$svc[$k] ?> tell.</small></li><?php endforeach; ?></ul><?= $org67?pp201100_service(array_map(static fn($r)=>$r[0]['s'],$perPt),$nameOf,$brandChip):'' // v20.11 (4) ?>
    <?php else: ?><p class="empty">Siin pole veel midagi näidata. See täitub, kui köök saab tellimusi.</p><?php endif; ?>
   </section>
   <section class="panel" id="hinded13">
    <header><h2><?= pp1895_ico('star') ?>Klientide hinded</h2><?php if($stars): ?><p><?= $stars['n'] ?> hinnet kodulehelt</p><?php endif; ?></header>
    <?php if($stars): $mx=max(1,max($stars['dist'])); ?>
     <dl class="stars3"><div><dt>Maitse</dt><dd><?= $stars['taste']!==null?$e(number_format($stars['taste'],1,',','')):'—' ?></dd></div><div><dt>Teenindus</dt><dd><?= $stars['service']!==null?$e(number_format($stars['service'],1,',','')):'—' ?></dd></div><div><dt>Tellimine</dt><dd><?= $stars['process']!==null?$e(number_format($stars['process'],1,',','')):'—' ?></dd></div></dl>
     <ul class="dist"><?php for($s5=5;$s5>=1;$s5--): ?><li><span><?= $s5 ?> ★</span><?= pp1861_hbar($stars['dist'][$s5]*100/$mx,'gold') ?><b><?= $stars['dist'][$s5] ?></b></li><?php endfor; ?></ul>
    <?php else: ?><p class="empty">Hindeid pole veel. Need tulevad kodulehelt, kui klient annab tärnid.</p><?= pp20600_never('stars',$ids)?pp20600_stub('hinded'):'' ?><?php endif; ?>
    <?php if($org67&&count($RR)>1&&$stars): ?><?= pp201100_stars($RR,$from,$to,$nameOf,$brandChip) // v20.11 (4) ?><?php elseif(count($RR)>1&&$stars): ?><ul class="perpt"><?php foreach($RR as $rid=>$Ri): $sx=pp1861_stars($Ri,$from,$to); ?><li><span><?= $brandChip($rid) ?><?= $e($nameOf($rid)) ?></span><b><?= $sx?'<span class="star" aria-hidden="true">★</span> '.$e(number_format($sx['avg'],1,',','')):'—' ?></b><small><?= $sx?$sx['n'].($sx['n']===1?' hinne':' hinnet'):'' ?></small></li><?php endforeach; ?></ul><?php endif; ?>
   </section>
  </div>

  <?php $LOW=pp1869_low_ratings($RR,$from,$to); // v18.69 (4) ?>
  <?php if($org67): ?><?= pp201300_reviews($LOW,$REV,['nameOf'=>$nameOf,'chip'=>$brandChip,'tz'=>$tz,'csrf'=>$boss?pp_csrf():'','pk'=>$pk]) // v20.13 (2)(3) ?>
  <?php else: ?>
  <section class="panel wide low69" id="halvad">
   <header><h2><?= pp1895_ico('alert') ?>Halvad hinded</h2><p>Alla 4 ★, <?= $e(mb_strtolower($plabel,'UTF-8')) ?>. Iga tellimus eraldi, et saaks asja selgeks teha.</p></header>
   <?php if($LOW): ?><ul class="reviews rv95l"><?php foreach($LOW as $rv): $dt=new DateTimeImmutable($rv['d'].' 12:00',$tz);$tm=$rv['at']?(new DateTimeImmutable('@'.intdiv($rv['at'],1000)))->setTimezone($tz)->format('H:i'):''; ?>
    <?= pp1895_review($rv,$nameOf,$tz) ?>
   <?php endforeach; ?></ul>
   <?php else: ?><p class="empty">Selles perioodis halbu hindeid pole.</p><?php endif; ?>
  </section>

  <?php if($REV): ?>
  <section class="panel wide">
   <header><h2><?= pp1895_ico('chat') ?>Viimased hinded</h2><p>Kliendi enda sõnad, kui ta kirjutas</p></header>
   <ul class="reviews rv95l"><?php foreach($REV as $rv): $dt=new DateTimeImmutable($rv['d'].' 12:00',$tz);$tm=$rv['at']?(new DateTimeImmutable('@'.intdiv($rv['at'],1000)))->setTimezone($tz)->format('H:i'):''; ?>
    <?= pp1895_review($rv,$nameOf,$tz) ?>
   <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>

  <?php endif; // org67 ?>
  <?php endif; // kliendid ?>
  <?php if($org67)echo pp203400_report(array_map('intval',$ids),$nameOf,$brandChip,$nowT,false).pp204300_report(array_map('intval',$ids),['nameOf'=>$nameOf,'chip'=>$brandChip,'now'=>$nowT,'csrf'=>$boss?pp_csrf():'','pk'=>$pk]); // v20.34 (69), v20.46 (137) ?>
  <?php if($org67){$T48=pp204800_together($ids,$nowT);$H48=pp204800_hours($ids,$pts,$nowT);echo pp204800_together_html($T48,$boss&&!$mgr),pp204800_hours_html($H48,$nameOf);
   $C52=pp205200_closed($ids,$pts,$from,$to,$nowT);$Z52=pp205200_size_rows($ids,$pts,$from,$to); // v20.52 (188)(189)
   echo pp205200_closed_html($C52,(bool)array_filter($ids,static fn($i)=>pp19240_read((int)$i)!==[]),$plabel,$nameOf,$brandChip),pp205200_size_html($Z52,pp205200_since($ids,$pts),$from,$plabel,$nameOf,$brandChip);} // v20.48 (152)(154)
   $h13=(string)ob_get_clean(); // v20.13 (1)
   $b48=$org67?pp204800_best($T48):null;$w48=$org67?pp204800_weak($H48):null;
   $hr13=array_fill(0,24,0);foreach((array)$S['wh'] as $x13)foreach((array)$x13 as $k13=>$v13)$hr13[(int)$k13]+=(int)$v13;arsort($hr13);$hk13=(int)array_key_first($hr13);
   echo $org67?pp201300_rows($h13,pp201800_hints($h13,$pts,$nowT)+['kaebused'=>preg_match('~class="sum47a"><b>(\d+)</b> (kaebust?)~u',$h13,$m87)?$m87[1].' '.$m87[2]:'','kinni52'=>pp205200_closed_hint($C52??[])?:'ei olnud','kuller'=>pp19120_hint($ids,$nowT),'suurus52'=>pp205200_size_hint($Z52??[]),'koos48'=>$b48?implode(' + ',array_slice($b48[0],0,2)):'','tund48'=>$w48?number_format($w48[3]/100,0,',','').' €':'','joogid30'=>pp203000_extras_hint($perPt),'tohusus'=>isset($avg24)&&$avg24!==null?pp1881_eur0((int)round($avg24)).'/h':'','tagasilukatud'=>!empty($X['n'])?$X['n'].' tk':'',
    'millal13'=>$hr13[$hk13]>0?'kell '.$hk13.'–'.($hk13+1):'','kuidas13'=>$svcT>0?'kuller '.round($svc['d']*100/$svcT).'%':'','hinded13'=>$stars?'★ '.number_format((float)$stars['avg'],1,',',''):'pole veel',
    'halvad'=>!empty($LOW)?count($LOW).' halba':'','hinne43'=>pp204300_hint(array_map('intval',$ids),$nowT)],pp_csrf(),$pk):$h13; ?>
  </div></details><?php // v19.57 (3) end of «Veel aruandeid» ?>

  <?php // v18.96: Mida müüdi → Tooted, Tainas ja pitsad → Tainas; «Mida vähe müüakse» removed (owner 14.12) ?>

  <?php // v19.17 owner 17.12 «это поднимем повыше»: Päevade tabel + Lae alla moved up, right under the chart ?>
  <p class="note">Ainult meie köögirakenduse andmed (tellimused, mis tahvel nägi LIVE-is). Köök prindib päeva kokkuvõtte: Statistika → Prindi päeva kokkuvõte.</p>

  <?php endif; // aruanne ?>

  <?php if($view==='tooted'): // v18.96: products tab
   $site=pp1847_site_rows();$rows=$site['rows'];
   $nm=static function(array $list,array $map):array{$o=[];$unknown=0;foreach($list as $i){$n=$map[(string)$i]??'';if($n==='')$unknown++;else $o[]=$n;}sort($o);return [$o,$unknown];}; ?>
  <?php // v19.58 (owner 19.12 «Го все»): 1–3 «Täna otsas» one line on top, 5 order: Täna otsas → Mida müüdi → Tootegrupid; «Mida pitseeria müüb» lives in Pitseeriad → Seaded
   $since58=pp19580_since($rows);$ok58=isset($_GET['ok58'])?((int)$_GET['ok58']>0?(int)$_GET['ok58'].((int)$_GET['ok58']===1?' toode':' toodet').' läks „Ei müü” alla.':'Midagi polnud vaja muuta.'):''; ?>
  <?= pp19580_otsas_html($ids,$since58,$nameOf,$brandChip,pp_csrf(),false,$ok58) ?>
  <?php if($org67)ob_start(); // v20.99.6: two even columns, see pp209960_cols() ?>
  <?= pp19580_sold_html((array)$S['z'],(string)($_GET['mt']??''),'?v=tooted&p='.$pk,$pmini60('muudi60').($org67?pp205700_picker('tooted',$pk,$nowT):'')) // v19.58 (6); v21.0.61: the dates (v20.57) stand next to the period ?>
  <?php $gr207=str_replace('<p class="hint">Tükkide järgi. Kodulehelt ei tule iga toote hinda, seega mitte eurodes.</p>','',pp19320_groups_html(['S'=>$S,'pmini'=>$org67?static fn(string $a):string=>'':$pmini60])); // v19.32; v19.58 (6) without the euro line
  $rs207=pp19320_tooted_html(['boss'=>$boss&&!$mgr,'S'=>$S,'pmini'=>$org67?static fn(string $a):string=>'':$pmini60,'ids'=>$ids,'from'=>$from,'to'=>$to,'pk'=>$pk,'P'=>$P,'cmp'=>$tot57&&pp19830_comparable(pp19870_pdays($perPt,0),pp19870_pdays($perPt,1)),
   'xok'=>(static function(array $pts,string $f):bool{foreach($pts as $p)foreach((array)$p['days'] as $d=>$x)if($d<=$f&&is_array($x)&&!empty($x['x']))return true;return false;})($pts,$pfrom)]); // v19.32; v20.10: compared with the period before ?>
  <?= $org67?pp209960_cols((string)ob_get_clean(),pp20700_tooted($gr207,$rs207),static fn(int $room):string=>pp203000_use_html($ids,$pts,$nameOf,$brandChip,$nowT,$boss&&!$mgr,$room)):$gr207.$rs207 // v20.7 (3), v20.30 (22), v20.99.6 ?>
  <?php endif; // tooted ?>

  <?php if($view==='tainas'): // v18.96: dough tab; v20.95 owner 27.12 «не понятно что за ванны»: one list of real orders ?>
  <?php if($boss||$mgr)pp1941_dough_poll($ids); ?>
  <?= pp209500_html(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'now'=>$nowT,'csrf'=>$boss?pp_csrf():'']) ?>
  <?php endif; // tainas ?>

 <?php elseif($view==='koht'): // v19.4 (4) owner 15.12: one pizzeria on one page
  $kid=(int)($_GET['id']??0);
  if(!isset($pts[$kid])): ?><?php $GLOBALS['pp215500_noprint']=true; ?><div class="msg">Seda pitseeriat pole. <?= pp19980_back('?v=punktid','Täna') ?></div><?php else:
  $p=$pts[$kid];$todayK=$nowT->format('Y-m-d');$tomorrowK=$nowT->modify('+1 day')->format('Y-m-d');$wkK=$nowT->modify('-7 days')->format('Y-m-d');$hNow=(int)$nowT->format('G');
  $kT=pp1861_sum($p['days'],$todayK,$tomorrowK);$kB=pp1861_sum($p['days'],$wkK,$nowT->modify('-6 days')->format('Y-m-d'));$kL=pp1869_lastweek_sofar($kB,$nowT);
  $k7f=$nowT->modify('-6 days')->format('Y-m-d');$k7=pp1861_sum($p['days'],$k7f,$tomorrowK);$k7p=pp1861_sum(pp201800_fair((array)$p['days'],'7',$k7f,$nowT),$nowT->modify('-13 days')->format('Y-m-d'),$k7f); // v20.25 (1)
  $kDv=pp1894_devices($kid,$p,$now);$kOn=0;foreach($kDv['tabs'] as $t)if($t['ago']<=180)$kOn++;
  $kSt=pp1861_stars(pp1861_ratings($kid),$k7f,$tomorrowK);
  $site=pp1847_site_rows();$kr=$site['rows'][(string)$kid]??null;$cat=pp1847_json(pp19910_catalog_file((int)$kid))??[];
  $kOff=[];$kOffU=0;if($kr){foreach([['toppings',(array)($cat['toppings']??[])],['products',(array)($cat['products']??[])]] as [$f,$map])foreach((array)$kr[$f] as $i){$n=$map[(string)$i]??'';if($n==='')$kOffU++;else $kOff[]=$n;}sort($kOff);}
  $kState=!$kDv['tabs']?'idle':($kOn===0?'bad':(($kDv['live_ago']===null||$kDv['live_ago']>300)?'warn':'ok'));
  $kWhy=['ok'=>'Töötab','warn'=>'Tahvel ei näe uusi tellimusi','bad'=>'Tahvel pole võrgus','idle'=>'Pole veel alustanud'][$kState];
  // v19.98: same rule as on Täna (19.75) — the server read this pizzeria's orders itself in the last 3 min, so it works, tablet or not
  $kFd=function_exists('pp1901_state')?pp1901_state($kid):['at'=>0];if($kState!=='ok'&&$kFd['at']&&$now-$kFd['at']<=180){$kState='ok';$kWhy='Töötab · andmed kodulehelt';}
  $kPz=pp1922_pizzas($k7['z'],8);$kMx=$kPz?max($kPz):1;
  $kDays=[];for($i=6;$i>=0;$i--)$kDays[]=$nowT->modify('-'.$i.' days')->format('Y-m-d'); ?>
  <div class="back22"><?= pp19980_back('?v=punktid','Täna') ?><?= $org67?pp20100_jump($ids,$kid,$nameOf,$brandChip):'' // v20.1 (1) ?></div>
  <section class="kh22 <?= $kState ?>">
   <?php if($boss): // v19.4 (5) owner 15.12: straight to this pizzeria's switches ?><a class="set22" aria-label="Seaded" href="?v=kohad&amp;open=<?= (int)$kid ?>#k<?= (int)$kid ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg><span>Seaded</span></a><?php endif; ?>
   <div class="kt22"><?= $brandChip($kid) ?><div><h2><?= $e($nameOf($kid)) ?></h2><?php $k29=pp202900_state((int)$kid,$kr,(int)($site['at']??0),$p,$nowT); // v20.29 ?><?php if($org67): ?><span class="state op29 o29-<?= $k29['k'] ?>"><i aria-hidden="true"></i><b><?= pp209600_word($k29) ?></b> <span><?= $e($k29['t']) ?></span></span><?php endif; ?><?php if(!$org67||$kState!=='ok'): ?><span class="state"><i aria-hidden="true"></i><?= $e($kWhy) ?><?= $kState==='bad'||$kState==='warn'?' · viimati '.$e($ago($kDv['live_ago'])):'' ?></span><?php endif; ?></div></div>
   <?= $org67?pp204000_tel((int)$kid):'' // v20.64 (1), 21.0.18 always ?>
   <div class="kn22">
    <?php $bl219=pp211900_blind((int)$kid,$p,$nowT); // v21.0.19 ?><div><span>Täna</span><b><?= $bl219?'–':$e(pp1881_eur0($kT['m'])) ?></b><?= $kT['m']>0?pp1869_delta($kT['m'],$kL['m']):'' ?></div>
    <div><span>Tellimusi</span><b><?= $bl219?'–':(int)$kT['n'] ?></b><?= !$bl219&&$org67&&$kT['n']>0?pp1869_delta((float)$kT['n'],(float)$kL['n']):'' // v21.0.29 ?></div>
    <div><span>7 päeva</span><b><?= $e(pp1881_eur0($k7['m'])) ?></b><?= pp1869_delta($k7['m'],$k7p['m']) ?></div>
    <?php if($kSt): ?><div><span>Hinne<?= $org67?' · 7 päeva':'' ?></span><b>★ <?= $e(number_format($kSt['avg'],1,',','')) ?></b></div><?php endif; ?>
   </div>
   <?= pp19980_week($p['days'],$kDays,pp211900_seen((int)$kid,$p)) // v19.98 owner 24.12 «На плитке добавь график» ?>
  </section>
  <?= $org67?'<div class="ch208">':'' // v20.8 (1) ?>
  <section class="panel wide p800" id="graafik"><?php // v19.80 owner 23.12 «информативнее, с переключателями и чтобы было видно все»: Päev · Kokku/Tunnid · €/tellimused · Võrdle ?>
   <header><h2><?= pp1895_ico('clock') ?>Päev kella kaupa</h2></header>
   <?= pp19800_panel((int)$kid,$p['days'],$_GET,$nowT,$bl219) ?>
  </section>
  <?= pp19420_week_html([$kid],$pts,$nameOf,$brandChip,$nowT) // v19.42 (6) ?><?= $org67?'</div>':'' ?>
  <?php if(!$org67): // v20.0 (3): the same seven days are on the green tile ?>
  <section class="panel wide">
   <header><h2><?= pp1895_ico('table') ?>Viimased 7 päeva</h2></header>
   <ul class="d22"><?php foreach(array_reverse($kDays) as $d): $x=pp1861_sum($p['days'],$d,(new DateTimeImmutable($d.' 12:00',$tz))->modify('+1 day')->format('Y-m-d'));$dt=new DateTimeImmutable($d.' 12:00',$tz); ?>
    <li class="<?= $x['n']?'':'z22' ?>"><b><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('d.m')) ?></b><span><?= $x['n']?$e(pp1881_eur0($x['m'])):'—' ?></span><small><?= (int)$x['n'] ?> tell.</small></li>
   <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
  <?php /* v21.0.28 owner 28.12 «Mitu inimest köögis вообще не надо пока»: pp201000_staff() stays in the code, not on the page */ ?>
  <?= $org67?'<div class="two20">':'' ?>
  <section class="panel wide pop21">
   <header><h2><?= pp1895_ico('pizza') ?>Populaarsemad pitsad · 7 päeva</h2></header>
   <?php if($kPz): // v19.42 (6): ▲▼ vs the 7 days before ?><?= pp19420_pz_list($kPz,$k7p['n']>0?$k7p['z']:null,1,[pp1848_brand((int)$kid)]) ?>
   <?php else: ?><p class="empty22"><?= pp1895_ico('pizza') ?><span>Pitsade müüki pole veel näha. See tuleb köögi tahvlist.</span></p><?php endif; ?>
  </section>
  <?php // v19.4 (3) owner 15.12: this pizzeria's customers, last 30 days
   $k30=$nowT->modify('-29 days')->format('Y-m-d');$kRat=pp1861_ratings($kid);$kS30=pp1861_stars($kRat,$k30,$tomorrowK);$kRev=pp1861_reviews($kRat,$k30,$tomorrowK,8);
   usort($kRev,static fn($a,$b)=>[$b['d'],$b['at']]<=>[$a['d'],$a['at']]); ?>
  <section class="panel wide rv22">
   <header><h2><?= pp1895_ico('star') ?>Kliendid · 30 päeva</h2><?php if($kS30): ?><span class="st22"><b>★ <?= $e(number_format($kS30['avg'],1,',','')) ?></b> <small><?= (int)$kS30['n'] ?> hinnet</small></span><?php endif; ?></header>
   <?php if($kRev&&$org67): ?><?= pp20000_reviews($kRev,$tz) // v20.0 (3) ?>
   <?php elseif($kRev): ?><ul class="reviews rv95l"><?php foreach($kRev as $rv): $rv['id']=$kid; ?><?= pp1895_review($rv,$nameOf,$tz) ?><?php endforeach; ?></ul>
   <?php else: ?><p class="empty22"><?= pp1895_ico('star') ?><span>Selle pitseeria kohta pole veel hindeid. Need tulevad kodulehelt, kui klient paneb tärnid.</span></p><?php endif; ?>
  </section>
  <?php $ot15=pp19580_otsas_html([$kid],pp19580_since(pp1847_site_rows()['rows']??[]),$nameOf,$brandChip,pp_csrf(),true);$calm15=$org67?pp201500_calm($kDv,$ot15):''; // v20.15 (6)
   if($calm15!==''): ?><?= $calm15 ?><?php else: ?>
  <section class="panel wide off21 off580">
   <header><h2><?= pp1895_ico('shop') ?>Täna otsas</h2></header>
   <?= $ot15 // v19.58: same rule as Tooted ?>
  </section>
  <section class="panel wide">
   <header><h2><?= pp1895_ico('table') ?>Tahvlid ja printer</h2></header>
   <?php if($kDv['tabs']): ?><ul class="t22"><?php foreach($kDv['tabs'] as $t): ?><li class="<?= $t['ago']<=180?'on':'' ?>"><i aria-hidden="true"></i><span><?= $e($t['name']!==''?$t['name']:($t['kind']!==''&&$t['kind']!=='muu'?$t['kind']:'Tahvel')) ?></span><small><?= $e($t['ago']<=180?'võrgus':'viimati '.$ago($t['ago'])) ?></small></li><?php endforeach; ?>
    <?php if($kDv['printer']): $pr=$kDv['printer'];$pOk=$pr['ago']<=60&&$pr['err']===''; ?><li class="<?= $pOk?'on':'' ?>"><i aria-hidden="true"></i><span>Printer</span><small><?= $e($pOk?'korras':($pr['err']!==''?'viga':'viimati '.$ago($pr['ago']))) ?><?= $kDv['waiting']?' · '.(int)$kDv['waiting'].' tšekki ootab':'' ?></small></li><?php endif; ?></ul>
   <?php else: ?><p class="empty22"><?= pp1895_ico('table') ?><span>Siin pole veel ühtegi tahvlit olnud. Saada köögile Seadetest „Seadistus” link.</span></p><?php endif; ?>
  </section>
  <?php endif; // calm15 ?>
  <?= $org67?'</div>':'' ?>
  <?php endif; ?>
 <?php elseif($view==='veel'&&$org67): // v20.60: every page by its tab ?><?= pp206000_all((bool)$mgr,$nowT,pp_csrf()).pp206500_pick() ?>
 <?php elseif($view==='veel'): // v19.3 (4): phone menu «Veel» ?>
  <ul class="veel22">
   <li><a href="?v=tainas"><?= pp1895_ico('dough') ?><span><b>Tainas</b></span></a></li>
   <li><a href="?v=frantsiis"><?= str_replace('<svg ','<svg class="i95" ',PP19280_TAB_ICON) ?><span><b>Frantsiis</b></span></a></li><?php // v19.43 (6): same icon class as the other rows ?>
   <li><a href="?v=kuu"><?= pp1895_ico('table') ?><span><b>Kuu aruanne</b></span></a></li>
   <li><a href="?v=kaebused"><?= str_replace('<svg ','<svg class="i95" ',PP19530_TAB_ICON) ?><span><b>Kaebused</b><?php if($kbOpen): ?><small><?= (int)$kbOpen ?> lahti</small><?php endif; ?></span></a></li><?php // v19.53 ?>
   <li><a href="?v=tervis"><svg class="i95" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l2-5 4 10 2-5h6"/></svg><span><b>Tervis</b></span></a></li>
   <?php if($boss): ?><li><a href="?v=video"><?= pp1895_ico('star') ?><span><b>Kampaania video</b></span></a></li><?php endif; ?>
  </ul>
 <?php elseif($view==='frantsiis'||$view==='fr'): // v19.28: Frantsiis hub and its sections
  $frRc=pp19251_all();if($mgr){$rcB=[];foreach($ids as $id)$rcB[pp1848_brand($id)]=true;$frRc=pp19251_for_brands($frRc,array_keys($rcB));}
  $frC=['boss'=>$boss,'mgr'=>$mgr,'ids'=>array_map('intval',$ids),'nameOf'=>$nameOf,'chip'=>$brandChip,'csrf'=>pp_csrf(),'today'=>pp19280_today(),'rc'=>$frRc,'pts'=>$pts];
  $frS=(string)($_GET['s']??'');$frId=(string)($_GET['id']??'');$frErr=(string)($_GET['err']??'');
  if($view==='frantsiis'||!isset(PP19280_SECTIONS[$frS]))echo pp19280_hub($frC);
  elseif($frId==='uus'&&$boss)echo pp19280_form($frS,'uus',pp201500_prefill($frS,$frC['ids']),$frC,$frErr);
  else{$frL=pp19280_visible($frS,pp19280_all($frS),$boss,$frC['ids'],$frC['today']);$frR=$frL[$frId]??null;
   if(!$frR)echo pp19280_list($frS,$frC);
   elseif($boss&&!empty($_GET['muuda']))echo pp19280_form($frS,$frId,$frR,$frC,$frErr);
   else echo pp19280_card($frS,$frId,$frR,$frC);} ?>

 <?php elseif($view==='teekond'): // v20.47 (146) ?>
  <?= ppfr_path_page(['csrf'=>pp_csrf(),'pts'=>$pts,'today'=>pp19280_today(),'get'=>$_GET]) ?>
 <?php elseif($view==='eksam'): // v20.47 (147) ?>
  <?= ppfr_exam_page(['boss'=>$boss,'csrf'=>pp_csrf(),'ids'=>$ids,'nameOf'=>$nameOf,'get'=>$_GET]) ?>
 <?php elseif($view==='raamat'): $rb43=['peetri','pappa'];if($mgr)$rb43=array_values(array_intersect($rb43,array_map(static fn($i)=>pp1848_brand((int)$i)==='pappa'?'pappa':'peetri',$ids))); // v20.47 (148) ?>
  <?= ppfr_book_page(['boss'=>$boss,'csrf'=>pp_csrf(),'brands'=>$rb43,'get'=>$_GET]) ?>
 <?php elseif($view==='yleandmine'): require_once __DIR__.'/auth/os-pass-v19750.php'; // v20.54 (221) ?>
  <?= ppyl_page(['csrf'=>pp_csrf(),'ids'=>$ids,'nameOf'=>$nameOf,'pts'=>$pts,'today'=>pp19280_today(),'get'=>$_GET]) ?>
 <?php elseif($view==='votjad'): // v20.59 (253) ?>
  <?= ppfk_page(['csrf'=>pp_csrf(),'ids'=>$ids,'nameOf'=>$nameOf,'pts'=>$pts,'today'=>pp19280_today(),'get'=>$_GET]) ?>
 <?php elseif($view==='kaart'): // v20.47 (150) ?>
  <?= ppfr_map_page(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'get'=>$_GET]) ?>
 <?php elseif($view==='esitlus'): // v19.48: Esitlus partnerile (owner only; a Juhataja goes back to Frantsiis)
  if(!$boss): ?><div class="msg">Seda lehte näeb ainult omanik. <?= pp19980_back('?v=frantsiis','Frantsiis') ?></div><?php
  elseif(!empty($_GET['muuda'])): echo pp19480_form(pp_csrf(),!empty($_GET['err']));
  else: echo pp19480_page(array_map('intval',$ids),$nameOf,!empty($_GET['ok'])?'Salvestatud.':''); endif; ?>

 <?php elseif($view==='brand'): // v19.0 (6): brand book; v19.25: + confirmation ?>
  <?= pp19280_crumb() ?>
  <?= pp1900_brandbook('../assets/',$mgr?pp211700_only():'') ?>
  <?php if($boss): // v20.39 (112); v21.0.83: the brand book first, then the folder and who has confirmed ?><?= pp203900_bk_box(pp_csrf()) ?><?= pp19250_owner_box($ids,$nameOf,$brandChip,'brand') ?><?php endif; ?>
  <?php if($mgr): ?><?= pp19250_mgr_box($mgr,pp_csrf(),'brand') ?><?php endif; ?>

 <?php elseif($view==='retseptid'||$view==='retsept'): // v19.25: recipes; a Juhataja sees those of his pizzerias' brands
  $rcAll=pp19251_all();
  if($mgr){$rcB=[];foreach($ids as $id)$rcB[pp1848_brand($id)]=true;$rcAll=pp19251_for_brands($rcAll,array_keys($rcB));}
  $rcId=(string)($_GET['r']??'');$rc=$view==='retsept'&&pp19251_id_ok($rcId)?($rcAll[$rcId]??null):null; ?>
  <?php if($view==='retseptid'||!$rc): ?>
   <?php if(!$org67): ?><?= pp19280_crumb() ?><?php endif; // v20.30: a sub-tab of Menüü ?>
   <?php $rcSug=[];if($boss){$z=[];foreach($pts as $p)foreach(pp1861_sum($p['days'],'2000-01-01','2100-01-01')['z'] as $n=>$q)$z[$n]=($z[$n]??0)+$q;$rcSug=array_keys(pp1922_pizzas($z,60));} ?>
   <?php $rcBr=pp19450_brands($boss,$ids);$rcBn=(string)($_GET['b']??'');if(!in_array($rcBn,$rcBr,true))$rcBn=$rcBr[0]; // v20.5: one brand at a time
    $rcShow=pp20500_sort(count($rcBr)>1?pp19251_for_brands($rcAll,[$rcBn]):$rcAll,$rcBn); ?>
   <?= $boss&&!$mgr?pp203200_box($rcShow,$rcBn):'' // v20.32 (37)(38) ?>
   <?= pp19251_list($rcShow,$boss,pp_csrf(),$rcSug,array_column($rcAll,'name'),count($rcBr)>1?pp20500_nav($rcAll,$rcBn):'',$boss&&!$mgr?pp217400_file(pp_csrf()):'') // v20.2 (6): recipes first ?>
   <?php if($boss&&!$mgr): ?><?= pp209900_box($rcAll,pp_csrf()) // v20.99 ?><?php endif; ?>
   <?php if($boss): ?><?= pp201800_fold(pp19450_snap_box($rcAll,$rcSug,(string)($_GET['foto']??''))) // v19.45; v20.18 (4) ?><?php endif; ?>
   <?php if($boss&&$rcAll): // v21.0.69: under the recipes ?><?= pp19250_owner_box($ids,$nameOf,$brandChip,'retseptid') ?><?php endif; ?>
   <?php if($mgr&&pp215500_real($rcAll)): // v21.0.55: examples are nothing to confirm ?><?= pp19250_mgr_box($mgr,pp_csrf(),'retseptid') ?><?php endif; ?>
  <?php elseif(!empty($_GET['sein'])): ?><?= pp203000_wall($rcId,$rc) // v20.30 (17) ?>
  <?php else: ?>
   <?php if($boss&&!empty($_GET['muuda'])): ?><p class="rc251-back"><?= pp19980_back('?v=retsept&r='.$rcId,$rc['name']) ?></p><?= pp19251_form($rcId,$rc,pp_csrf(),(string)($_GET['err']??'')) ?>
   <?php else: // v20.64 (259): everything about the pizza ?><?= pp203000_product(['ids'=>array_map('intval',$ids),'pts'=>$pts,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'now'=>$nowT,'name'=>$rc['name'],'rc'=>[$rcId,$rc]]) ?><?php endif; ?>
  <?php endif; ?>

 <?php elseif($view==='muuk'): // v19.36: Mida pitseeria müüb — one pizzeria, «Müüme / Ei müü»
  $mid36=(int)($_GET['id']??0);
  if(!isset($pts[$mid36])): ?><?php $GLOBALS['pp215500_noprint']=true; ?><div class="msg">Seda pitseeriat pole. <?= pp19980_back('?v=kohad','Pitseeriad') ?></div><?php else:
  $msr36=pp1847_site_rows()['rows'][(string)$mid36]??null;$msw36=pp1843_switches($mid36);
  $p58=pp19580_point($mid36,pp19580_since($msr36?[(string)$mid36=>$msr36]:[]));$n58=count($p58['old']['toppings'])+count($p58['old']['products']); ?>
  <?php $ok58m=isset($_GET['ok58'])?'<p class="ok580" role="status">✓ '.((int)$_GET['ok58']>0?(int)$_GET['ok58'].((int)$_GET['ok58']===1?' toode':' toodet').' läks „Ei müü” alla.':'Midagi polnud vaja muuta.').'</p>':''; // v19.58 (4): right under «← Pitseeriad» ?>
  <?= preg_replace('~(<p class="back22">.*?</p>)~s','$1'.str_replace(['\\','$'],['\\\\','\\$'],$ok58m.pp19580_auto_form($mid36,$n58,1,pp_csrf())),pp19360_edit_html($mid36,$nameOf($mid36),$brandChip($mid36),pp_csrf(),isset($_GET['ok']),!empty($msw36['otsas']),['toppings'=>array_map('intval',(array)($msr36['toppings']??[])),'products'=>array_map('intval',(array)($msr36['products']??[]))]),1) ?>
  <?php endif; ?>

 <?php elseif($view==='kaebused'||$view==='kaebus'): // v19.53 (owner 18.12 «Все шесть, с AI»): complaints
  if($view==='kaebused')pp19530_poll(); // at most once a minute, never breaks the page
  $kbC=['boss'=>$boss,'scope'=>$kbScope,'ids'=>array_map('intval',$ids),'nameOf'=>$nameOf,'csrf'=>pp_csrf()];
  $kbT=$view==='kaebus'?(pp19530_visible($boss,$kbScope)[(string)($_GET['k']??'')]??null):null;
  if($view==='kaebus'&&$kbT)echo pp19530_ticket_html($kbC,(string)$_GET['k'],$kbT);
  elseif($boss&&isset($_GET['seaded']))echo pp19530_settings_html($kbC);
  else echo '<p class="rc251-back bt74">'.pp19980_back('?v=punktid','Täna').'</p>'.pp19530_list_html($kbC); // v21.0.74
 ?>
 <?php elseif($view==='tervis'): // v19.44 (owner 18.12 «Да», all six): Tervis — is everything working, problems first, read only
  $T44=[];foreach($ids as $id)$T44[]=pp19440_row($id,$pts[$id],$nowT);
  usort($T44,static fn($a,$b)=>[$a['idle']?2:($a['warn']?0:1),mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$b['idle']?2:($b['warn']?0:1),mb_strtolower($nameOf($b['id']),'UTF-8')]);
  $nWarn44=0;$nIdle44=0;foreach($T44 as $r){if($r['idle'])$nIdle44++;elseif($r['warn'])$nWarn44++;}
  $inConf44=[];foreach(pp_locations() as $l)$inConf44[(int)$l['id']]=true;
  $lbl44=['tahvel'=>'Tahvel','printer'=>'Printer','sait'=>'Koduleht','wolt'=>'Wolt'];
 ?>
  <?php if($org67): ?><p class="tv44bk"><?= pp19980_back('?v=kohad','Pitseeriad') ?></p><?php endif; // v20.27 (5) ?>
  <section class="tv44sum" aria-label="Kokkuvõte">
   <h1>Tervis</h1>
   <p><?php if(count($T44)===$nIdle44): // v21.0.48 ?><?= pp215500_none(count($T44)) ?><?php else: ?><b><?= count($T44)-$nIdle44 ?></b> <?= count($T44)-$nIdle44===1?'pitseeria':'pitseeriat' ?> töös<?php endif; ?><?php if($nWarn44): ?> · <span class="w44"><?= pp202600_look($nWarn44) ?></span><?php elseif(count($T44)>$nIdle44): ?> · <span class="ok44">kõik korras</span><?php endif; ?></p>
  </section>
  <div class="tv44list">
  <?php $idle44=false;$ok21=false; foreach($T44 as $r): $id=$r['id'];$row21=$org67&&!$r['idle']&&!$r['warn']; // v20.21 (1): all well = one row ?>
   <?php if($row21&&!$ok21): $ok21=true; ?><div class="ok21"><?php elseif(!$row21&&$ok21): $ok21=false; ?></div><?php endif; ?>
   <?php if($row21): ?><details<?= (int)($_GET['t']??0)===(int)$id?' open':'' ?>><summary><?= $brandChip($id) ?><b><?= $e($nameOf($id)) ?></b><em>korras</em><span class="chev81" aria-hidden="true"></span></summary><?php endif; ?>
   <?php if($r['idle']&&!$idle44): $idle44=true; ?><details class="tv44idle" id="tv44idle"<?= count($T44)===1?' open':'' ?>><summary>Alustamata <b><?= (int)$nIdle44 ?></b><span class="chev81" aria-hidden="true"></span></summary><?php endif; ?>
   <article class="tv44p <?= $r['idle']?'off':($r['warn']?'warn':'ok') ?>" id="t<?= (int)$id ?>">
    <h2><?= $brandChip($id) ?><a href="?v=kohad&amp;open=<?= (int)$id ?>#k<?= (int)$id ?>"><?= $e($nameOf($id)) ?></a><?= $org67&&$r['warn']?pp204000_tel((int)$id,(string)$nameOf($id)):'' ?></h2>
    <?php if(!$r['idle']): ?>
    <ul>
     <?php $ok40=[];foreach($r['parts'] as $k=>$x): if($k==='wolt'&&$x[0]==='off')continue; // Wolt only where it is switched on
      if($org67&&$r['warn']&&$x[0]==='ok'){$ok40[]=$lbl44[$k];continue;} // v20.64 (2): a problem card = the problem ?>
     <li class="<?= $x[0] ?>"><i aria-hidden="true"></i><b><?= $org67?pp209400_ico(['tahvel'=>'tahvel','printer'=>'printer','sait'=>'sait','wolt'=>'d'][$k]??''):'' ?><?= $lbl44[$k] ?></b><span><?= $e($x[1]) ?></span></li>
     <?php endforeach; ?>
    </ul>
    <?php if($ok40): ?><p class="ok40">Korras: <?= $e(implode(', ',$ok40)) ?></p><?php endif; ?>
    <?php if($r['errors']): ?><p class="err44<?= $r['errors']>=20?' warn':'' ?>">Köögi tahvli vead (24 h): <?= (int)$r['errors'] ?></p><?php endif; ?>
    <?php if($boss&&$r['printer_ok']&&isset($inConf44[$id])&&$r['parts']['tahvel'][0]==='ok'): ?>
    <form method="post" class="tv44f"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="r70"><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="back" value="tervis"><button type="submit" name="what" value="test">Proovitšekk</button></form>
    <?php endif; ?>
    <?php endif; ?>
   </article>
   <?php if($row21): ?></details><?php endif; ?>
  <?php endforeach; ?>
  <?php if($ok21): ?></div><?php endif; ?>
  <?php if($idle44): ?></details><?php endif; ?>
  </div>
  <?php if($boss): // v21.0.16: nothing here a Juhataja can do ?><section class="tv44more" aria-label="Muu">
   <ul>
    <?php if(array_filter($ids,static fn($i)=>pp217200_may((int)$i,'b'))): // v21.0.72: only where Bolt may carry ?><li class="off"><i aria-hidden="true"></i><b><?= pp209100_ico('bolt') ?>Bolt</b><span>Pole ühendatud: Boltil pole ametlikku liidest</span></li><?php endif; ?>
    <?php if($boss): $S44=pp19440_server(time()); $gb=static fn(int $b):string=>number_format($b/1073741824,1,',','').' GB'; ?>
    <li class="<?= $S44['free']!==null&&$S44['free']<200*1048576?'warn':'ok' ?>"><i aria-hidden="true"></i><b><?= pp209100_ico('server') ?>Server</b><span><?= $S44['free']!==null?'Vaba ruumi '.$e($gb($S44['free'])):'Vaba ruumi ei õnnestunud lugeda' ?></span></li>
    <li class="<?= $S44['files_bad']?'warn':'ok' ?>"><i aria-hidden="true"></i><b><?= pp209100_ico('failid') ?>Programmi failid</b><span><?= $S44['files_ok']===null?'Kontrollfail puudub':($S44['files_bad']?$S44['files_bad'].' faili ei klapi: uuenda serverit uuesti':'Kõik korras') ?></span></li>
    <li class="<?= !$S44['writable']||$S44['near']?'warn':'ok' ?>"><i aria-hidden="true"></i><b><?= pp209100_ico('andmed') ?>Andmed</b><span><?= !$S44['writable']?'Andmekausta ei saa kirjutada':($S44['near']?'Mõni andmefail on mahupiiri lähedal':'Korras') ?></span></li>
    <?php $h61=pp216100_history($pts,pp216100_copies(pp1847_dir(),$ids),$nowT); // v21.0.61 ?><li class="<?= $h61[0] ?>"><i aria-hidden="true"></i><b><?= pp209100_ico('andmed') ?>Müügiajalugu</b><span><?= $e($h61[1]) ?></span></li>
    <?php endif; ?>
   </ul>
   <p class="note44">Loeb ainult meie serveri andmeid. Kodulehele midagi ei saadeta.</p>
  </section><?php endif; ?>
 <?php elseif($view==='hinnad'): // v20.30: the public menu and prices, was Koduleht → Menüü ja hinnad ?>
  <?= pp19880_page(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'csrf'=>pp_csrf(),'now'=>time(),'tz'=>$tz,'twoBrands'=>$twoBrands,'get'=>$_GET]) ?>
 <?php elseif(in_array($view,['grammid','allergeenid'],true)): // v20.32 (37)(38)(40)
  $b32=(string)(is_string($_GET['b']??null)?$_GET['b']:'');if(!isset(PP19450_BRANDS[$b32])&&!($view==='grammid'&&$b32==='lisandid'))$b32='peetri';$ok32=is_string($_GET['ok']??null)&&preg_match('/^-?\d{1,5}$/D',$_GET['ok'])?$_GET['ok']:'';
  $x32=[];if($b32==='lisandid'){foreach($pts as $p32)foreach(pp1861_sum($p32['days'],$nowT->modify('-30 days')->format('Y-m-d'),'2100-01-01')['x'] as $n32=>$q32)if(str_starts_with((string)$n32,'+ ')){$k32=mb_substr((string)$n32,2);$x32[$k32]=($x32[$k32]??0)+$q32;}arsort($x32);} ?>
  <?= $view==='grammid'?pp203200_g_page(pp19251_all(),$b32,pp_csrf(),$ok32,$x32):pp203200_al_page(pp19251_all(),$b32,pp_csrf(),$ok32) ?>
 <?php elseif($view==='karbid'): // v21.0.4 ?>
  <?= pp209950_page(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'get'=>$_GET]) ?>
 <?php elseif($view==='ost'): // v20.32 (39) ?>
  <?= pp203200_ost_page(['ids'=>array_map('intval',$ids),'pts'=>$pts,'nameOf'=>$nameOf,'boss'=>$boss&&!$mgr,'now'=>$nowT,'get'=>$_GET]) ?>
 <?php elseif($view==='kontroll'): // v20.32 (42) ?>
  <?= pp203200_k_page(array_map('intval',$ids),$nameOf,pp_csrf(),is_string($_GET['ok']??null)?$_GET['ok']:'') ?>
 <?php elseif($view==='toode'): // v20.30 (2)(19) ?>
  <?= pp203000_product(['ids'=>array_map('intval',$ids),'pts'=>$pts,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'now'=>$nowT,'name'=>$_GET['n']??'']) ?>
 <?php elseif($view==='trykised'): // v20.34 (69)(70)(72) ?>
  <?= pp203400_page(['csrf'=>pp_csrf(),'ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'now'=>$nowT,'tz'=>$tz,'get'=>$_GET]) ?>
 <?php elseif($view==='toob'): // v21.0.72 owner 01.01 «У каждой точки могут быть разные доставщики»
  ?><?= pp217200_page(['ids'=>array_values(array_intersect(array_map('intval',$ids),$kbScope)),'nameOf'=>$nameOf,'brandChip'=>$brandChip,'csrf'=>pp_csrf(),'get'=>$_GET]) ?>
 <?php elseif($view==='raske'): // v20.61 (238) ?>
  <?= pp206100_page(pp_csrf(),$_GET) ?>
 <?php elseif($view==='kkk'): // v20.55 (195) ?>
  <?= pp19950_tabs('kkk',true).pp205500_page(pp_csrf(),$_GET) ?>
 <?php elseif($view==='ekraanid'): // v20.38 (97)(98) ?>
  <?= pp203800_page(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'csrf'=>pp_csrf(),'now'=>$nowT,'get'=>$_GET]) ?>
 <?php elseif($view==='kampaaniad'): // v19.95 ?>
  <?= pp19950_page(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'boss'=>$boss&&!$mgr,'csrf'=>pp_csrf(),'now'=>$now,'tz'=>$tz,'twoBrands'=>$twoBrands,'pts'=>$pts,'get'=>$_GET]) ?>
 <?php elseif($view==='arved'): // v19.96 (5) ?>
  <?= pp19965_page(['pts'=>$pts,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'csrf'=>pp_csrf(),'today'=>$nowT->format('Y-m-d'),'get'=>$_GET]) ?>
 <?php elseif($view==='plakat'): ?>
  <?= pp19950_poster(['boss'=>$boss&&!$mgr,'ids'=>$ids,'nameOf'=>$nameOf,'now'=>$now,'get'=>$_GET]) ?>
 <?php elseif($view==='uus'): $conf95=[];foreach(pp_locations() as $l)$conf95[(int)$l['id']]=$l; ?>
  <?= pp19951_page(['conf'=>$conf95,'pts'=>$pts,'csrf'=>pp_csrf(),'now'=>$now,'tz'=>$tz,'get'=>$_GET,'many'=>pp209990_add($conf95,pp_csrf(),is_string($_GET['ok']??null)?$_GET['ok']:'')]) ?>
 <?php elseif($view==='koduleht'): // v21.0.33 owner 29.12 «с админки управление сайтом»
  pp19860_refresh_public($ids,time());echo /* v21.0.83: the switches first */ pp213300_page(['ids'=>$ids,'nameOf'=>$nameOf,'brandChip'=>$brandChip,'csrf'=>pp_csrf(),'twoBrands'=>$twoBrands,'get'=>$_GET,'rows'=>($s213=pp1847_site_rows())['rows']??[],'at'=>(int)($s213['at']??0)]).pp213400_card(pp_csrf(),$tz); ?>
 <?php elseif($view==='kohad'): // v18.94 (5): tablets, printer, versions and LIVE of every pizzeria on one page
  $K93=[];foreach($ids as $id){$dv=pp1894_devices($id,$pts[$id],$now);
   $tabsOn=0;foreach($dv['tabs'] as $t)if($t['ago']<=180)$tabsOn++;
   $pOk=$dv['printer']&&$dv['printer']['ago']<=60&&$dv['printer']['err']==='';
   $old93=[];if($release!=='')foreach($dv['tabs'] as $t)if($t['ago']<=86400&&$t['version']!==''&&version_compare($t['version'],$release,'<'))$old93[$t['version']]=true;
   $st='ok';$why=[];
   if(!$dv['tabs']){$fd75=function_exists('pp1901_state')?pp1901_state((int)$id):['at'=>0];
    if(!empty($fd75['at'])&&$now-(int)$fd75['at']<=180){$st='ok';$why[]='Andmed kodulehelt';} // v19.76: read by the server itself, no tablet needed
    else{$st='idle';$why[]='Pole veel alustanud';}}
   else{if($tabsOn===0){$st='bad';$why[]='Tahvel pole võrgus';}
    elseif($dv['live_ago']===null||$dv['live_ago']>300){$st='warn';$why[]='Tahvel ei näe uusi tellimusi';}
    if($dv['printer']&&!$pOk){if($st==='ok')$st='warn';$why[]='Printer ei vasta';}
    if($dv['waiting']>0){if($st==='ok')$st='warn';$why[]=$dv['waiting'].' tšekki ootab printerit';}
    } // v18.96 owner 14.12 «номера версий убери»
   $K93[]=['id'=>$id,'dv'=>$dv,'on'=>$tabsOn,'pOk'=>$pOk,'old'=>array_keys($old93),'st'=>$st,'why'=>$why];}
  $ord93=['warn'=>0,'ok'=>1,'bad'=>2,'idle'=>3]; // v19.2.1: working first, offline ones not highlighted
  $op31=$org67?pp202900_all($ids,$pts,$nowT):[];$on31=static fn(array $k):int=>$k['st']==='idle'?2:(($op31[$k['id']]['k']??'')==='o'?0:1);
  if($org67)usort($K93,static fn($a,$b)=>[$on31($a),$ord93[$a['st']],mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$on31($b),$ord93[$b['st']],mb_strtolower($nameOf($b['id']),'UTF-8')]); // v20.99.6: Online, then Offline
  else usort($K93,static fn($a,$b)=>[$ord93[$a['st']],mb_strtolower($nameOf($a['id']),'UTF-8')]<=>[$ord93[$b['st']],mb_strtolower($nameOf($b['id']),'UTF-8')]);
  $cnt93=['ok'=>0,'warn'=>0,'bad'=>0,'idle'=>0];$tabT93=0;$tabOn93=0;foreach($K93 as $k){$cnt93[$k['st']]++;$tabT93+=count($k['dv']['tabs']);$tabOn93+=$k['on'];}
  $stW93=['ok'=>'Töötab','warn'=>'Vaata üle','bad'=>'Tahvel pole võrgus','idle'=>'Pole veel alustanud'];
  // v19.7: what Pitseeriad needs to act on a pizzeria
  $conf70=[];foreach(pp_locations() as $l)$conf70[(int)$l['id']]=$l;pp19860_refresh_public($ids,time());$s70=pp1847_site_rows();$site70=$s70['rows']??[];$siteAt70=(int)($s70['at']??0);$phones70=pp1970_phones();$tasks70=pp1881m_tasks();$smsS70=pp1875_settings();
  $since96=pp19580_since($site70); // v20.96
  $siteNames70=[];foreach(pp1815_upstream_list() as $u)if(is_array($u))$siteNames70[(int)$u['id']]=(string)$u['name'];
  $hid70=static fn(string $a,int $id):string=>'<input type="hidden" name="csrf" value="'.$e(pp_csrf()).'"><input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="back" value="kohad">';
 ?>
  <?php if($boss&&!$mgr)echo pp19900_points_html($ids,$nameOf,$tz,$now); // v19.90 owner 24.12 «Не вижу в админке вообще папа пицц» ?>
  <section class="k93sum" aria-label="Kokkuvõte">
  <?php if($boss&&!$mgr): $av95=count(array_filter(pp19951_all(),static fn($x)=>!$x['done'])); // v19.95 ?><p class="new95"><a class="btn95" href="?v=uus">+ Uus pitseeria<?= $av95?' <b>'.$av95.' pooleli</b>':'' ?></a></p><?php endif; ?>
   <?php if($org67): ?><?= pp202800_summary(count($K93),pp19590_stats($ids,$now),pp202600_warn_count($ids,$pts,$nowT)).pp202800_why(array_map(static fn($i)=>pp19440_row((int)$i,$pts[$i],$nowT),$ids)) // v20.28 (7), (11) ?><?php else: ?><p><b><?= count($K93) ?></b> pitseeriat · <b><?= $tabOn93 ?></b> / <?= $tabT93 ?> tahvlit võrgus<?php $w26=pp202600_warn_count($ids,$pts,$nowT); // v20.26 (5): the same count as in Tervis ?><?php if($w26): ?> · <a class="w93" href="?v=tervis"><?= pp202600_look($w26) ?></a><?php elseif(!$cnt93['bad']): ?> · <span class="ok93">kõik korras</span><?php endif; ?></p><?php endif; ?>
   <?php if(!$org67): ?><a class="tv44" href="?v=tervis">Tervis</a><?php endif; // v19.67: Tervis is a sub-tab now ?><?php // v19.44: on the computer «Veel» is hidden, Tervis is reached from here ?>
  </section>
  <?php if($boss&&!$mgr)echo pp212000_panel(pp212000_need($ids,$pts),$nameOf,$brandChip,pp_csrf(),isset($_GET['paroolid'])); // v21.0.20 ?>
  <div class="k93grid r21"><?php // v19.2.1: one row per pizzeria, no duplicate text, offline = grey ?>
  <?php $idle37=false;$nIdle37=$cnt93['idle'];$g31=-1;$n31=array_count_values(array_map($on31,$K93)); foreach($K93 as $k): $dv=$k['dv'];$id=$k['id'];
   if($org67&&$g31!==$on31($k)&&$k['st']!=='idle'){$g31=$on31($k);echo pp209960_head($g31===0,$n31[$g31]);} ?>
   <?php if($k['st']==='idle'&&!$idle37): $idle37=true; // v19.39 (1): pizzerias without a tablet yet, folded at the bottom ?>
   <details class="idle37" id="idle37"<?php $op76=(int)($_GET['open']??0);foreach($K93 as $k76)if($k76['st']==='idle'&&(count($K93)===1||$k76['id']===$op76||pp19900_site_brand((int)$k76['id'])==='pappa')){echo ' open';break;} // v19.91: Pappa points are seen at once (owner 24.12 «Не вижу в админке вообще папа пицц»)
    // v19.76: the pizzeria just opened («OS loeb ise» saved) stays visible ?>><summary>Alustamata <b><?= (int)$nIdle37 ?></b><span class="chev81" aria-hidden="true"></span></summary><div class="idle37b">
   <?php endif; ?>
   <?php // v19.7 owner 15.12 «Pitseeriad … сделать полезным»: tap a pizzeria → act on it (site, Ooteaeg, kitchen, tablet, settings)
    $inConf=isset($conf70[$id]);$sw=pp1843_switches($id);$sr=$site70[(string)$id]??null;$rm=pp1970_get($id);$ovw=pp1970_want($rm,$now);
    $wl=pp1847_json(pp1847_dir().'/wait-'.$id.'.json');$wNow=is_array($wl)&&isset($wl['minutes'])?(int)$wl['minutes']:($sr['wait']??null);
    $closedNow=(bool)($sr['closed']??false);$closeUntil=is_array($rm['close']??null)&&(int)($rm['close']['until']??0)>$now?(int)$rm['close']['until']:0;
    $hmT=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('H:i');
    $ph=$phones70[$id]??'';if($ph==='')$ph=(string)($sr['phone']??'');$tel=pp1970_tel($ph);
    $lastTask=null;foreach($tasks70 as $x)if(is_array($x)&&array_map('intval',(array)($x['to']??[]))===[$id]&&(!$lastTask||(int)$x['at']>(int)$lastTask['at']))$lastTask=$x;
    $o29=pp202900_state((int)$id,$sr,$siteAt70,$pts[$id],$nowT);if($closeUntil&&$o29['k']!=='c')$o29=['k'=>'k','t'=>'Kodulehel kinni kuni '.$hmT($closeUntil)];
    $p96=pp209600_point((int)$id,$sw,$sr,$rm,$since96,$siteAt70,time()); // v20.96
    $tabOk=$k['on']>0;$isOpen=(int)($_GET['open']??0)===$id;
    $hrs37=(array)($sr['hours']??[]);if(!$hrs37)$hrs37=pp19320_hours($id);
    $clk37=pp19390_now($hrs37,pp1898_point($id),(bool)$sw['pause'],pp19320_stop($id),$nowT); // v19.39 (2) ?>
   <details class="k93 k70 <?= $k['st'] ?>" id="k<?= (int)$id ?>"<?= $isOpen?' open':'' ?>>
    <summary><h2><?= $brandChip($id) ?><?= $e($nameOf($id)) ?></h2><?= $org67?pp209600_warn($p96,pp20000_health_line((int)$id,$pts[$id],$nowT,$k['st']!=='ok')):'' // v19.67 (4); v20.0 (4): only what needs a look ?><?php if($k['st']==='warn'||($k['st']==='bad'&&(!$org67||in_array($o29['k'],['o','q'],true)))): // v20.96: «Offline» already says the tablet is off; v19.39 (1): «Töötab» is not written, only what needs a look ?><span class="st93"><i></i><?= $e($k['st']==='warn'&&$k['why']?implode(' · ',$k['why']):$stW93[$k['st']]) ?></span><?php endif; ?>
     <span class="site70"><?php if($sr||$clk37||$k['st']!=='idle'): // v20.29; v20.96: Online or Offline, then the reason ?><b class="<?= ['o'=>'lahti70','k'=>'kinni70','c'=>'off37'][$o29['k']]??'q29' ?>"><?= pp209600_word($o29) ?></b><small><?= $e($o29['t']) ?><?= $o29['k']==='o'&&$wNow?' · '.(int)$wNow.' min':'' ?></small><?php endif; ?><?php if($p96['otsas']): // v20.96 ?><em class="n96"><?= count($p96['otsas']) ?> otsas</em><?php endif; ?></span>
     <span class="chev81" aria-hidden="true"></span></summary>
    <div class="k70b">
    <?= $org67?pp19740_health((int)$id,$pts[$id],$nowT):'' // v19.74 (2): Tervis inside the row ?>
    <?= pp209600_inside($p96,$sr,$wNow===null?null:(int)$wNow) ?>
    <?= $org67&&isset($conf70[$id])?pp217200_line((int)$id,$boss&&!$mgr):'' // v21.0.72 ?>
    <?php if(!$org67&&$dv['tabs']&&$k['st']!=='ok'): ?>
    <dl class="f93">
     <?php if($k['on']>0): ?><div><dt>Tahvleid võrgus</dt><dd><?= $k['on'] ?> / <?= count($dv['tabs']) ?></dd></div><?php endif; ?>
     <div><dt><?= $k['st']==='bad'?'Viimati võrgus':'Viimati nägi tellimusi' ?></dt><dd class="<?= $k['st']!=='bad'&&($dv['live_ago']===null||$dv['live_ago']>300)?'warn':'' ?>"><?= $e($dv['live_ago']===null?'—':$ago($dv['live_ago'])) ?></dd></div>
     <?php if($dv['printer']): $pr=$dv['printer']; ?><div><dt>Printer</dt><dd class="<?= $k['pOk']||$k['st']==='bad'?'':'warn' ?>"><?= $e($k['pOk']?'korras':($pr['err']!==''?'viga':$ago($pr['ago']))) ?><?= $dv['waiting']?' · ootel '.(int)$dv['waiting']:'' ?></dd></div><?php endif; ?>
    </dl>
    <?php endif; ?>

    <?php // v19.39 (3): the things done most, first and together — call, KINNI / Ava, Ooteaeg ?>
    <section class="b70 q37" aria-label="Kiirelt: <?= $e($nameOf($id)) ?>">
     <div class="q37r">
      <?php if($tel!==''): ?><a class="btn70 tel37" href="tel:<?= $e($tel) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 3.5 9 3l1.6 4.3-2 1.3a11 11 0 0 0 6.8 6.8l1.3-2L21 15l-.5 2.4A2.5 2.5 0 0 1 18 19.5 15.5 15.5 0 0 1 4.5 6a2.5 2.5 0 0 1 2.1-2.5z"/></svg>Helista köögile</a><?php endif; ?>
      <?php if($boss&&$inConf&&$sw['pause']): ?>
       <?php if($closedNow||$closeUntil||$ovw==='closed'): ?>
       <form method="post" class="row70"><?= $hid70('r70',$id) ?><input type="hidden" name="what" value="open"><button type="submit" class="primary">Ava kodulehel</button></form>
       <?php else: ?>
       <form method="post" class="row70 kin37"><?= $hid70('r70',$id) ?><span class="lbl70">Pane kinni</span><button type="submit" name="what" value="close30">30 min</button><button type="submit" name="what" value="close60">1 tund</button><button type="submit" name="what" value="closeday">Täna</button></form>
       <?php endif; ?>
      <?php endif; ?>
     </div>
     <?php ob_start(); ?><form method="post" class="msg70 tf70"><?= $hid70('r70',$id) ?><input type="hidden" name="what" value="phone"><label>Köögi telefon<input name="phone" maxlength="20" inputmode="tel" value="<?= $e($phones70[$id]??'') ?>" placeholder="<?= $e((string)($sr['phone']??'')!==''?(string)$sr['phone']:'+372') ?>"></label><button type="submit">Salvesta</button></form><?php $tel70=(string)ob_get_clean();if($tel===''&&$boss&&$inConf)echo $tel70; // v21.0.70 ?>
     <?php if($boss&&$inConf): ?>
      <?php if(!$sw['pause']): ?>
      <form method="post" class="row70 off37f"><?= $hid70('switch',$id) ?><input type="hidden" name="what" value="pause"><input type="hidden" name="on" value="1"><span class="muted70">Kodulehel kinni / lahti: lüliti väljas.</span><button type="submit">Lülita sisse</button></form>
      <?php else: ?>
      <?php $res=(array)($rm['res']??[]);$dn=(array)($rm['done']??[]);
       if($ovw==='open')$st70=($res['open']??'')!==''&&(int)($rm['res_at']??0)>=(int)$rm['open']['at']?'Tahvel ei saanud avada: '.($res['open']==='kitchen_session_required'?'köögis tuleb uuesti sisse logida.':'kodulehe viga.'):($tabOk?'Ootab tahvlit (kuni 1 min)…':'Tahvel pole võrgus: avab, kui tuleb võrku.');
       elseif($ovw==='closed')$st70=(int)($dn['close']??0)>=(int)($rm['close']['at']??PHP_INT_MAX)?'Kinni pandud '.$hmT((int)$dn['close']).', avab ise '.$hmT($closeUntil).'.':(($res['close']??'')!==''&&(int)($rm['res_at']??0)>=(int)$rm['close']['at']?'Tahvel ei saanud kinni panna: '.($res['close']==='kitchen_session_required'?'köögis tuleb uuesti sisse logida.':'kodulehe viga.'):($tabOk?'Ootab tahvlit (kuni 1 min)…':'Tahvel pole võrgus: paneb kinni, kui tuleb võrku.'));
       else $st70=!empty($dn['open'])&&$now-(int)$dn['open']<3600?'Avatud '.$hmT((int)$dn['open']).'.':'';
       if(!empty($sw['ossend']))$st70=str_replace(['Ootab tahvlit (kuni 1 min)…','Tahvel pole võrgus: avab, kui tuleb võrku.','Tahvel pole võrgus: paneb kinni, kui tuleb võrku.','Tahvel ei saanud'],['OS saadab…','OS saadab…','OS saadab…','Ei saanud'],$st70); // v19.86 ?>
      <?php if($st70!==''): ?><p class="note70"><?= $e($st70) ?></p><?php endif; ?>
      <?php endif; ?>
     <h3 class="w37"><?= pp209100_ico('ooteaeg') ?>Ooteaeg</h3>
     <form method="post" class="seg70"><?= $hid70('r70',$id) ?><input type="hidden" name="what" value="wait">
      <?php foreach(PP1970_WAITS as $m): ?><button type="submit" name="m" value="<?= $m ?>"<?= (int)$wNow===$m?' aria-pressed="true"':'' ?>><?= $m ?></button><?php endforeach; ?></form>
     <?php $pw=is_array($rm['wait']??null)?(int)$rm['wait']['m']:0; ?>
     <?php if($pw): ?><p class="note70"><?= $tabOk?'Ootab tahvlit: '.$pw.' min…':'Tahvel pole võrgus: '.$pw.' min läheb, kui tuleb võrku.' ?></p>
     <?php elseif(!$sw['wait']): ?><p class="muted70">Ainult köögi päisesse („Ooteaeg kodulehele” väljas).</p><?php endif; ?>
     <?php $ck86=$p96['chk']; if($ck86): // v19.86 (5): does the customer see it? ?><p class="ck86"><?php foreach($ck86 as $kk86=>$cc86)echo pp19860_badge($cc86,pp19860_label((string)$kk86,(array)($rm['chk'][$kk86]??[]),pp19580_names((int)$id))); ?></p><?php endif; ?>
     <?php endif; ?>
    </section>

    <?php if($boss&&$inConf): ?>
    <section class="b70" aria-label="Köök">
     <h3><?= pp209100_ico('kook') ?>Köök</h3>
     <form method="post" class="msg70 m37"><?= $hid70('r70',$id) ?><input type="hidden" name="what" value="task"><input name="text" maxlength="160" placeholder="Kirjuta köögile…" aria-label="Sõnum köögile"><button type="submit" class="primary">Saada</button></form>
     <?php if($lastTask): $dd=(array)($lastTask['done']??[]);$dx=$dd[(string)$id]??null; ?><p class="note70">„<?= $e(mb_strimwidth((string)$lastTask['t'],0,60,'…','UTF-8')) ?>” · <?= is_array($dx)?'✓ tehtud '.$e($hmT((int)$dx['at'])).((string)($dx['by']??'')!==''?' · '.$e((string)$dx['by']):''):'ootab' ?></p><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if($boss&&!$mgr&&$inConf): require_once __DIR__.'/auth/os-pass-v19750.php';$ps75=pp19750_status((int)$id);$fd75=function_exists('pp1901_state')?pp1901_state((int)$id):['at'=>0]; // v19.75 ?>
    <section class="b70 os75" aria-label="OS loeb ise">
     <details class="ls203"<?= $ps75['s']==='bad'||($isOpen&&!empty($o29['fix']))?' open':'' ?>><summary><h3><?= pp209100_ico('loeb') ?>OS loeb ise</h3><span class="<?= $ps75['s']==='ok'?'on':($ps75['s']==='bad'?'bad':'') ?>"><?= $e(pp20300_reads((string)$ps75['s'])) ?></span></summary>
     <p class="muted70">Summa ja tellimused kodulehelt ka siis, kui pitseeria on kinni ja tahvel väljas. Parool hoitakse krüpteeritult, OS ainult loeb.</p>
     <?php if($ps75['s']==='none'): ?>
     <form method="post" class="msg70 m37"><?= $hid70('r75',$id) ?><input type="password" name="password" maxlength="256" autocomplete="off" placeholder="Pitseeria parool" aria-label="Pitseeria parool" required><button type="submit" class="primary">Salvesta</button></form>
     <?php if(!pp19750_ready()): ?><p class="warn">Võti puudub serveris: parooli ei saa praegu salvestada.</p><?php endif; ?>
     <?php else: ?>
     <p class="note70"><?= $ps75['s']==='bad'?'Koduleht ei võtnud parooli vastu. Kirjuta uus.':($ps75['s']==='net'?'Koduleht ei vastanud, proovib uuesti.':($ps75['s']==='ok'?'Sees':'Salvestatud, esimene lugemine kohe')) ?><?= !empty($fd75['at'])?' · viimati loetud '.$e($hmT((int)$fd75['at'])):'' ?></p>
     <?php if($ps75['s']==='bad'): ?><form method="post" class="msg70 m37"><?= $hid70('r75',$id) ?><input type="password" name="password" maxlength="256" autocomplete="off" placeholder="Uus parool" aria-label="Pitseeria parool" required><button type="submit" class="primary">Salvesta</button></form><?php endif; ?>
     <form method="post"><?= $hid70('r75',$id) ?><input type="hidden" name="what" value="del"><button type="submit">Kustuta parool</button></form>
     <?php endif; ?>
     </details>
    </section>
    <?php endif; ?>

    <?php if($boss&&$inConf): ?>
    <section class="b70" aria-label="Tahvel">
     <h3><?= pp209100_ico('tahvel') ?>Tahvel</h3>
     <form method="post" class="row70"><?= $hid70('r70',$id) ?>
      <button type="submit" name="what" value="reload"<?= $tabOk?'':' disabled' ?>><?= pp209100_ico('varskenda') ?>Värskenda<span class="w91">&nbsp;tahvel</span></button>
      <button type="submit" name="what" value="test"<?= $tabOk&&$dv['printer']?'':' disabled' ?>><?= pp209100_ico('tsekk') ?>Proovitšekk</button>
     </form>
     <?php $dn=(array)($rm['done']??[]);$rl=is_array($rm['reload']??null)?(int)$rm['reload']['at']:0;$ts=is_array($rm['test']??null)?(int)$rm['test']['at']:0; ?>
     <?php if($ts): ?><p class="note70">Proovitšekk ootab tahvlit…</p><?php elseif(!empty($dn['test'])&&$now-(int)$dn['test']<1800): ?><p class="note70">Proovitšekk saadetud printerile <?= $e($hmT((int)$dn['test'])) ?>.</p><?php endif; ?>
     <?php if($rl&&(int)($dn['reload']??0)<$rl): ?><p class="note70">Värskendus ootab tahvlit…</p><?php elseif($rl&&$now-$rl<1800): ?><p class="note70">Tahvel värskendati <?= $e($hmT((int)$dn['reload'])) ?>.</p><?php endif; ?>
     <?php $kd71=pp19710_kitchen_devices((int)$id); // v19.71 (4) ?>
     <details class="act danger k71"><summary><?= pp209100_ico('valja') ?>Logi tahvlid välja<?= $kd71?' ('.$kd71.')':'' ?></summary><p>Kadunud või varastatud tahvel: kõik selle pitseeria seadmed unustavad parooli. Köök logib uuesti sisse.</p><form method="post"><?= $hid70('r70',$id) ?><input type="hidden" name="what" value="kout"><button type="submit" class="danger">Jah, logi välja</button></form></details>
     <?php if(!$tabOk): $lk=pp1865_link($id); ?>
     <details class="qr70" id="q70<?= (int)$id ?>"><summary>Saada seadistuse QR</summary>
      <div class="sendbox"><?= pp1865_qr_svg($lk,'QR: '.$nameOf($id).' seadistus') ?><div><input class="lnk" type="text" readonly value="<?= $e($lk) ?>" aria-label="Seadistuse link"><p class="btns"><button type="button" class="primary" data-pp1865-copy="<?= $e($lk) ?>">Kopeeri link</button></p></div></div>
     </details>
     <?php endif; ?>
     <?php if($dv['tabs']): ?>
     <details class="t93" id="t70<?= (int)$id ?>"><summary><?= pp209100_ico('seadmed') ?>Seadmed</summary>
      <ul><?php foreach($dv['tabs'] as $t): ?><li class="<?= $t['ago']<=180?'on':'' ?>"><span><?= $e($t['name']!==''?$t['name']:($t['kind']!==''&&$t['kind']!=='muu'?$t['kind']:'Seade')) ?></span><small><?= $e(($t['ago']<=180?'ühenduses':$ago($t['ago'])).pp204800_bat_text($t)) ?></small></li><?php endforeach; ?></ul>
     </details>
     <?php endif; ?>
     <?php if($boss&&!$mgr)echo pp204800_qr_html((int)$id,$hid70('qr48',$id),$now,$tz); // v20.48 (167) ?>
    </section>

    <details class="b70 set70 set b-<?= $e(pp1848_brand($id)) ?>" id="s70<?= (int)$id ?>"><summary><h3><?= pp209100_ico('lulitid') ?>Seaded</h3><span><?php $on37=0;foreach(PP1861_SWITCHES as $kk=>$_)if(!empty($sw[$kk]))$on37++; // v19.39 (4) ?><?= $on37 ?> / <?= count(array_filter(array_keys(PP1861_SWITCHES),static fn($kk)=>pp217300_sw((int)$id,(string)$kk,$sw))) ?> lülitit sees</span></summary>
     <?php $l=$conf70[$id];$br=pp1848_brand($id);$SW92=PP1861_SWITCHES; /* v19.29: «SMS kliendile» shown again (owner 17.12 «го») */$hid=$hid70;$conf=$conf70;$site_names=$siteNames70;$siteRows98=$site70;$smsS=$smsS70;
      require __DIR__.'/auth/os-point-v1970.inc.php'; ?>
     <?php if($tel!=='')echo $tel70; // v21.0.70: without a number the field stands on top of the pizzeria ?>
     <?= pp19580_sell_link((int)$id) // v19.58 (5): Mida pitseeria müüb moved here from Tooted ?>
     <?php $mu19p=pp19100_read($id,12); if($mu19p): // v19.10 (1): this pizzeria's last changes ?>
     <div class="mu19100 own"><h4>Muudatused</h4><ul><?php foreach($mu19p as $r): ?><li><span class="t"><?= $e((new DateTimeImmutable('@'.$r['t']))->setTimezone($tz)->format('j.n H:i')) ?></span><span><?= $e(pp19100_text($r)) ?></span><small><?= $r['by']==='köök'?'köök':'omanik' ?></small></li><?php endforeach; ?></ul></div>
     <?php endif; ?>
    </details>
    <?php endif; ?>
    </div>
   </details>
  <?php endforeach; ?>
  <?php if($idle37): ?></div></details><?php endif; ?>
  <?php if(!$K93): ?><p class="empty90">Pitseeriaid pole veel. Lisa need Seadetes.</p><?= pp203000_next('?v=uus','Lisa pitseeria') ?><?php endif; ?>
  </div>
  <?php if($boss&&!$mgr&&$org67&&$K93): // v21.0.33: many at once lives in Koduleht ?><p class="to213"><a href="?v=koduleht">Muuda mitut korraga</a><?php $n73=count(array_filter(array_intersect(array_map('intval',$ids),$kbScope),static fn($i)=>pp217200_get($i)===null)); // v21.0.73 ?><a href="?v=toob">Kes toob<?= $n73?'<small>'.$n73.' märkimata</small>':'' ?></a></p><?php endif; ?>
  <?= $org67?pp205700_holidays(pp202800_holidays($ids,$nowT,$boss?pp_csrf():'',$names),$ids,$nowT,$names):'' // v20.10 (6), v20.28 (5) ?>
  <?= $org67?pp19670_hours($ids,$nameOf,$brandChip,$nowT):'' // v19.67 (4): opening hours moved here from Täna ?>
  <?php // v19.39 (5): the tables for all pizzerias come after the pizzerias ?>
  <?php if($boss&&$K93&&!$org67): // v19.74 (3): with the new menu this is Seaded → Lülitid. v19.10 (owner 16.12, 1 + 2): every switch of every pizzeria side by side, and who changed what
   $mu19=pp19100_read(null,40);$hm19=static fn(int $t):string=>(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('j.n H:i'); ?>
  <div class="t19100">
   <details class="lt19100" id="lulitid"><summary>Lülitid kõrvuti</summary>
    <div class="sc19100"><table>
     <thead><tr><th scope="col">Pitseeria</th><?php foreach(PP19100_SW as $k=>$v): ?><th scope="col"><?= $e($v) ?></th><?php endforeach; ?></tr></thead>
     <tbody><?php foreach($K93 as $k): $id19=$k['id'];$sw19=pp1843_switches($id19); ?>
      <tr><th scope="row"><a href="?v=kohad&amp;open=<?= (int)$id19 ?>#s70<?= (int)$id19 ?>"><?= $e($nameOf($id19)) ?></a></th><?php foreach(PP19100_SW as $kk=>$v): ?><td data-l="<?= $e($v) ?>" class="<?= $sw19[$kk]?'y19100':'n19100' ?>"><span aria-hidden="true"><?= $sw19[$kk]?'●':'·' ?></span><span class="sr"><?= $sw19[$kk]?'sees':'väljas' ?></span></td><?php endforeach; ?></tr>
     <?php endforeach; ?></tbody>
    </table></div>
   </details>
   <details class="mu19100" id="muudatused"><summary>Muudatused</summary>
    <?php if($mu19): ?><ul><?php foreach($mu19 as $r): ?><li><span class="t"><?= $e($hm19($r['t'])) ?></span><span><?= $r['id']?'<b>'.$e($nameOf($r['id'])).'</b> · ':'' ?><?= $e(pp19100_text($r)) ?></span><small><?= $r['by']==='köök'?'köök':'omanik' ?></small></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted70">30 päeva jooksul muudatusi pole.</p><?php endif; ?>
   </details>
  </div>
  <?php endif; ?>

 <?php elseif($view==='video'): // v18.83: offer clip for Facebook / Instagram, drawn and recorded in this browser
  $vp=pp1883_points();$pre95=null;$k95=(string)($_GET['k']??'');$r95=$k95!==''?(pp19950_visible($ids)[$k95]??null):null; // v19.95: filled in from a campaign
  if($r95){$b95=pp19950_brands($r95['ids']);$pre95=pp19950_reel($r95,$b95[(string)($_GET['br']??'')]??reset($b95));} ?>
  <p class="st19-backlink"><?= $r95?pp19980_back('?v=kampaaniad&osa=reklaam&k='.$k95,'Reklaam'):pp19980_back($org67?'?v=kampaaniad&osa=reklaam':'?v=pitseeriad',$org67?'Postitused':'Seaded') ?></p>
  <section class="reel83" id="reel83"<?= $pre95&&$pre95['offers']?' data-prefill="'.$e(json_encode($pre95,JSON_UNESCAPED_UNICODE)).'"':'' ?> data-points="<?= $e(json_encode($vp,JSON_UNESCAPED_UNICODE)) ?>" data-pizzas="<?= $e(json_encode(PP1883_PIZZAS,JSON_UNESCAPED_UNICODE)) ?>">
   <header class="reel83-head"><h2>Kampaania video</h2><p>Kirjuta tekst ja hind, siis salvesta. Umbes 10 sekundit ühe pitseeria kohta.</p></header>
   <div class="reel83-grid">
    <div class="reel83-form" id="reel83-form"><p class="muted">Laen…</p><noscript><p class="msg warn">Video jaoks on vaja JavaScripti.</p></noscript></div>
    <div class="reel83-side">
     <div class="reel83-frame"><canvas id="reel83-canvas" width="1080" height="1920" aria-label="Video eelvaade"></canvas></div>
     <div class="reel83-actions">
      <button type="button" class="primary" id="reel83-rec">Salvesta video</button>
      <button type="button" id="reel83-png">Salvesta pilt</button>
     </div>
     <p class="reel83-status" id="reel83-status" role="status" aria-live="polite"></p>
     <p class="note">Video salvestub reaalajas: hoia see leht lahti, kuni riba saab täis. Fail läheb allalaadimistesse, sealt saad selle Facebooki või Instagrami panna.</p>
    </div>
   </div>
  </section>
 <?php elseif($view==='aastapilt'): // v20.74 (289) ?>
  <?= pp207400_picture(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'get'=>$_GET,'boss'=>$boss&&!$mgr,'months'=>$months]) ?>
 <?php elseif($view==='aasta'): ?><?= pp201100_year(['ids'=>$ids,'pts'=>$pts,'nameOf'=>$nameOf,'now'=>$nowT,'months'=>$months]) // v20.11 (5) ?>
 <?php elseif($view==='kuu'): // v18.69 (6): month report on one A4 page (print or «Save as PDF»)
  $allPts320=$pts;$one=(int)($_GET['id']??0);if(!isset($pts[$one]))$one=0;if(!$one&&count($pts)===1)$one=(int)array_key_first($pts); /* v21.0.77: one pizzeria = its own report, no table of one row */ if($one)$pts=[$one=>$pts[$one]]; // v19.32: one pizzeria (for the franchise partner)
  $mList=pp1869_months($pts,$nowT);$mk=(string)($_GET['m']??'');$mk=pp1869_month($mk,$mList,$nowT); // v21.0.9
  $mA=new DateTimeImmutable($mk.'-01',$tz);$mFrom=$mA->format('Y-m-d');$mTo=$mA->modify('first day of next month')->format('Y-m-d');
  $pA=$mA->modify('first day of last month');$pFrom=$pA->format('Y-m-d');$pTo=$mFrom;$partial=$mk===$nowT->format('Y-m');
  if($partial){$len=(int)$mA->diff($nowT->setTime(0,0)->modify('+1 day'))->days;$pTo=min($mFrom,$pA->modify('+'.$len.' days')->format('Y-m-d'));} // this month so far vs the same days of last month
  $MS=pp1861_empty();$MP=pp1861_empty();$mPer=[];$mBrand=[];$mR=[];$mRR=[];
  foreach($pts as $id=>$p){$x=pp1861_sum($p['days'],$mFrom,$mTo);$y=pp1861_sum($partial?pp201800_fair((array)$p['days'],'kuu',$pTo,$nowT):$p['days'],$pFrom,$pTo);$MS=pp1861_merge($MS,$x);$MP=pp1861_merge($MP,$y);
   $Ri=pp1861_ratings($id);$mRR[$id]=$Ri;$mR=array_merge($mR,array_values($Ri));
   $mPer[$id]=['x'=>$x,'y'=>$y,'st'=>pp1861_stars($Ri,$mFrom,$mTo)];
   $br=pp1848_brand($id);$mBrand[$br]=isset($mBrand[$br])?pp1861_merge($mBrand[$br],$x):$x;}
  $mSt=pp1861_stars($mR,$mFrom,$mTo);$mLow=pp1869_low_ratings($mRR,$mFrom,$mTo);
  $mName=ucfirst($months[(int)$mA->format('n')]).' '.$mA->format('Y');
  $idx=array_search($mk,$mList,true);$newer=$idx>0?$mList[$idx-1]:null;$older=$mList[$idx+1]??null;
  $avgM=$MS['mn']?$MS['m']/$MS['mn']:0;$avgPM=$MP['mn']?$MP['m']/$MP['mn']:0;$prepM=$MS['pn']?$MS['ps']/$MS['pn']:0;$prepPM=$MP['pn']?$MP['ps']/$MP['pn']:0;
  $svcM=$MS['s'];$svcMT=array_sum($svcM);
  $mDays=[];for($d=$mA;$d->format('Y-m-d')<$mTo&&$d<=$nowT;$d=$d->modify('+1 day'))$mDays[]=$d->format('Y-m-d');
 ?>
  <div class="kuubar69 noprint">
   <?= pp19980_back('?v=aruanne','Aruanne','kback69') ?>
   <nav class="kmonths69" aria-label="Kuu"><?php if($older): ?><a href="?v=kuu&amp;m=<?= $e($older) ?><?= $one?'&amp;id='.$one:'' ?>">‹ <?= $e($months[(int)substr($older,5,2)]) ?></a><?php endif; ?><b><?= $e($mName) ?></b><?php if($newer): ?><a href="?v=kuu&amp;m=<?= $e($newer) ?><?= $one?'&amp;id='.$one:'' ?>"><?= $e($months[(int)substr($newer,5,2)]) ?> ›</a><?php endif; ?></nav>
   <?php if(count($allPts320)>1): // v19.32 ?><details class="pick320"><summary><?= $one?$e($nameOf($one)):'Kõik pitseeriad' ?></summary><ul><?php if($one): ?><li><a href="?v=kuu&amp;m=<?= $e($mk) ?>">Kõik pitseeriad</a></li><?php endif; ?><?php foreach(array_keys($allPts320) as $id): if($id===$one)continue; ?><li><a href="?v=kuu&amp;m=<?= $e($mk) ?>&amp;id=<?= (int)$id ?>"><?= $e($nameOf($id)) ?></a></li><?php endforeach; ?></ul></details><?php endif; ?>
   <?php if(!$one||count($allPts320)===1): ?><a class="xlbtn81" href="?v=excel&amp;m=<?= $e($mk) ?>" download>Excel<span> raamatupidajale</span></a><?php endif; ?>
   <button type="button" class="primary" data-pp1869-print>Prindi või salvesta PDF</button>
  </div>
  <article class="a4<?= $org67&&!$one&&!$MS['n']?' ze96':'' // v21.0.96 ?>" aria-label="Kuu aruanne <?= $e($mName) ?>">
   <header class="a4h"><div><h2><?= $one?$e($nameOf($one)):'Robinsoni Restoranid' ?></h2><p><?= $one?'Pitseeria kuuaruanne':'Kuu aruanne' ?> · <b><?= $e($mName) ?></b><?= $mk===$nowT->format('Y-m')?' · kuni '.$e($nowT->format('j.n.Y')):'' ?></p></div><p class="a4when">Koostatud <?= $e($nowT->format('j.n.Y H:i')) ?></p></header>
   <section class="a4kpis">
    <div><span>Käive</span><b><?= $e(pp1861_eur($MS['m'])) ?></b><?= pp1869_delta($MS['m'],$MP['m']) ?></div>
    <div><span>Tellimusi</span><b><?= $e(pp202800_n((int)$MS['n'])) ?></b><?= pp1869_delta($MS['n'],$MP['n']) ?></div>
    <div><span>Pitsasid</span><b><?= $e(pp202800_n((int)$MS['p'])) ?></b><?= pp1869_delta($MS['p'],$MP['p']) ?></div>
    <?php if($mSt): // v21.0.61: no empty tile ?><div><span>Klientide hinne</span><b>★ <?= $e(number_format($mSt['avg'],1,',','')) ?></b><small><?= (int)$mSt['n'].((int)$mSt['n']===1?' hinne':' hinnet') ?></small></div><?php endif; ?>
   </section>
   <?php $l59=pp215900_lost_line($pts,$pFrom);if($l59!==''): // v21.0.59 ?><p class="a4note"><?= $e($l59) ?></p><?php endif; ?>
   <?php if($MS['n']>0&&$MP['n']>0): // v21.0.55 ?><p class="a4note">▲▼ võrreldes eelmise kuuga (<?= $e($months[(int)$pA->format('n')]) ?><?= $partial?', samad päevad 1.–'.(int)(new DateTimeImmutable($pTo,$tz))->modify('-1 day')->format('j').', viimane päev sama kellaajani':'' ?>).<?= pp212700_html(pp212700_period($mFrom,$partial?min($mTo,$nowT->modify('+1 day')->format('Y-m-d')):$mTo,$pFrom,$pTo)) // v21.0.32 ?></p><?php elseif($MS['n']>0): ?><p class="a4note">Eelmise kuu kohta andmeid pole, võrdlust ei ole.</p><?php else: ?><p class="a4note">Sel kuul pole ühtegi tellimust näha.</p><?php endif; ?>
   <?php if(count($mBrand)>1): ?>
   <h3>Brändid</h3>
   <table class="a4t"><thead><tr><th>Bränd</th><th>Käive</th><th>Tellimusi</th><th>Pitsasid</th></tr></thead><tbody>
   <?php foreach(PP1848_BRANDS as $bk=>$bn): if(!isset($mBrand[$bk]))continue;$x=$mBrand[$bk]; ?><tr><th><img class="bl95 lg91" src="../assets/brand-<?= $bk==='pappa'?'pappa':'peetri' ?>-v1895.png" alt="" width="20" height="20"><?= $e($bn) ?></th><td><?= $e(pp1861_eur($x['m'])) ?></td><td><?= $e(pp202800_n((int)$x['n'])) ?></td><td><?= $e(pp202800_n((int)$x['p'])) ?></td></tr><?php endforeach; ?>
   </tbody></table>
   <?php endif; ?>
   <?php // v19.32: one pizzeria → Tõhusus and the franchise fee; all → the fee table
    $fee320=$boss?array_filter(pp19320_fees(array_map(static fn($r)=>(int)$r['x']['m'],$mPer),$mFrom,$mTo,true,static fn(int $i,string $a,string $b):int=>(int)pp1861_sum((array)($pts[$i]['days']??[]),$a,$b)['m']),static fn(array $f):bool=>!$f['demo']):[]; // v21.0.56: example contracts are no money: the A4 had no «Näidis» on them
    if($one): $sr320=pp1847_site_rows()['rows']??[];$fd320=array_keys(array_filter((array)$pts[$one]['days'],static fn($v)=>is_array($v)&&(int)($v['n']??0)>0));
     $t320=pp19240_point($one,(array)($sr320[(string)$one]['hours']??[]),$mPer[$one]['x'],$fd320?max($mFrom,(string)min($fd320)):$mFrom,$mTo,$nowT); ?>
   <?php $h77=$t320['work']>0||$t320['seen']||$t320['nh']!==null||$t320['mh']!==null;if($h77||isset($fee320[$one])): // v21.0.77: no table of dashes ?>
   <h3><?= $h77?'Käive tunnis'.(isset($fee320[$one])?' ja frantsiisitasu':''):'Frantsiisitasu' ?></h3>
   <table class="a4t"><tbody>
    <?php if($h77): ?><tr><th>Lahti</th><td><?= $t320['work']>0?$e(pp19240_min($t320['work'])):'—' ?></td></tr>
    <tr><th>Ise kinni</th><td><?= !$t320['seen']?'—':($t320['ise']<1?'0':$e(pp19240_min($t320['ise'])).' ('.$e(number_format((float)$t320['pct'],1,',','')).'%)') ?></td></tr>
    <tr><th>Tellimusi tunnis</th><td><?= $t320['nh']!==null?$e(number_format($t320['nh'],1,',','')):'—' ?></td></tr>
    <tr><th>Käive tunnis</th><td><?= $t320['mh']!==null?$e(pp1881_eur0((int)round($t320['mh']))):'—' ?></td></tr><?php endif; ?>
    <?php if(isset($fee320[$one])): $f320=$fee320[$one]; ?><tr><th>Frantsiisitasu<?= $f320['pay']!==''?' <small>'.$e($f320['pay']).'</small>':'' ?></th><td><b><?= $f320['cents']!==null?$e(pp1861_eur($f320['cents'])):'—' ?></b></td></tr><?php endif; ?>
   </tbody></table>
   <?php endif; ?>
   <?php else: ?>
   <?php $fe89=count($mPer)>1&&$fee320;$rule89=$fe89?array_values(array_unique(array_column($fee320,'pay'))):[];$one89=count($rule89)===1; // v21.0.89: the fee is a column of the same table, the turnover was written twice
    if($fee320&&!$fe89): ?><h3>Frantsiisitasu</h3><?= pp19320_fees_table($fee320,$nameOf,true) ?><?php endif; ?>
   <h3>Pitseeriad</h3>
   <table class="a4t pt215<?= $fe89?' fe89':'' ?><?= array_filter(array_column($mPer,'st'))?'':' nr215' ?>"><thead><tr><th>Pitseeria</th><th>Käive</th><th>Tellimusi</th><th>Pitsasid</th><?= $fe89?'<th>Frantsiisitasu</th>':'' ?><th>Hinne</th></tr></thead><tbody>
   <?php uasort($mPer,static fn($a,$b)=>$b['x']['m']<=>$a['x']['m']);$no96=[];foreach($mPer as $id=>$r)if(!$r['x']['n']&&!$r['x']['m']&&!($fee320[$id]['cents']??0)&&!$r['st'])$no96[]=$nameOf($id);if(count($no96)<3||!$MS['n'])$no96=[]; // v21.0.96: three or more rows of zeros = one line under the table
    foreach($mPer as $id=>$r): $x=$r['x'];if($no96&&in_array($nameOf($id),$no96,true))continue; ?><tr<?= $x['n']?'':' class="empty"' ?>><th><?= $e($nameOf($id)) ?><?= pp1848_brand($id)==='pappa'&&stripos((string)$nameOf($id),'pappa')===false?' <small>Pappa</small>':'' ?></th><td><?= $e(pp1861_eur($x['m'])) ?></td><td><?= $e(pp202800_n((int)$x['n'])) ?></td><td><?= $e(pp202800_n((int)$x['p'])) ?></td><?php if($fe89): $f89=$fee320[$id]??null; ?><td class="f89"><?= $f89?($f89['cents']!==null?$e(pp1861_eur($f89['cents'])):'—').(!$one89&&$f89['pay']!==''?' <small>'.$e($f89['pay']).'</small>':''):'—' ?></td><?php endif; ?><td><?= $r['st']?'★ '.$e(number_format($r['st']['avg'],1,',','')):'—' ?></td></tr><?php endforeach; ?>
   </tbody><tfoot><tr><th>Kokku</th><td><?= $e(pp1861_eur($MS['m'])) ?></td><td><?= $e(pp202800_n((int)$MS['n'])) ?></td><td><?= $e(pp202800_n((int)$MS['p'])) ?></td><?php if($fe89): ?><td class="f89"><?= $e(pp1861_eur(array_sum(array_map(static fn($f)=>(int)($f['cents']??0),$fee320)))) ?></td><?php endif; ?><td><?= $mSt?'★ '.$e(number_format($mSt['avg'],1,',','')):'—' ?></td></tr></tfoot></table>
   <?php if($no96): ?><p class="fn89">Tellimusi pole näha (<?= count($no96) ?>): <?= $e(implode(', ',$no96)) ?>.</p><?php endif; ?>
   <?php if($fe89&&($one89&&$rule89[0]!==''||count($fee320)<count($mPer))): ?><p class="fn89"><?= $one89&&$rule89[0]!==''?'Frantsiisitasu: '.$e($rule89[0]).'.':'' ?><?= count($fee320)<count($mPer)?' „—” on leping puudu.':'' ?></p><?php endif; ?>
   <?php endif; // v19.32 one ?>
   <div class="a4cols">
    <section><h3>Päevad</h3>
     <?= $org67?pp202100_weeks($mDays,$MS['days'],pp1881m_daynotes(),$tz):'' // v20.21 (2) ?>
     <table class="a4t days"><thead><tr><th>Päev</th><th>Käive</th><th>Tell.</th></tr></thead><tbody>
     <?php $DN81=pp1881m_daynotes();foreach($mDays as $d): $x=$MS['days'][$d]??['n'=>0,'m'=>0];$dt=new DateTimeImmutable($d.' 12:00',$tz); ?><tr<?= $x['n']?'':' class="empty"' ?>><th><?= $e(PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n')) ?><?= isset($DN81[$d])?' <small class="dn81a4">'.$e($DN81[$d]).'</small>':'' ?></th><td><?= $x['n']?$e(pp1861_eur($x['m'])):'—' ?></td><td><?= $e(pp202800_n((int)$x['n'])) ?></td></tr><?php endforeach; ?>
     </tbody></table></section>
    <section><?php if($svcMT>0||!$org67): ?><h3>Kuidas telliti</h3><?php endif; ?>
     <?php if($svcMT>0): ?><table class="a4t"><tbody><?php foreach(['k'=>'Kaasa','d'=>'Kuller','h'=>'Kohapeal'] as $k=>$v): if(!(int)$svcM[$k])continue; ?><tr><th><?= pp209100_ico($k).$v ?></th><td><?= $e(pp202800_n((int)$svcM[$k])) ?></td><td><?= round($svcM[$k]*100/$svcMT) ?>%</td></tr><?php endforeach; ?></tbody></table><?php elseif(!$org67): ?><p class="empty">Andmeid pole.</p><?php endif; ?>
     <h3>Mida müüdi</h3>
     <?php $topM=array_slice($MS['z'],0,15,true); ?>
     <?php if($topM): ?><table class="a4t"><tbody><?php foreach($topM as $nmz=>$q): ?><tr><th><?= pp207000_pic((string)$nmz).$e((string)$nmz) ?></th><td><?= $e(pp202800_n((int)$q)) ?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><p class="empty">Andmeid pole.</p><?php endif; ?>
     <?php $mX=['n'=>0,'m'=>0];foreach(array_keys($pts) as $id){$c=pp1881_cancels($id,$mFrom,$mTo);$mX['n']+=$c['n'];$mX['m']+=$c['m'];} ?>
     <h3>Tagasilükatud</h3>
     <p><?= $mX['n']?(int)$mX['n'].' tellimust, '.$e(pp1861_eur($mX['m'])).' (ei ole käibes)':'Ei ühtegi.' ?></p>
     <h3>Halvad hinded</h3>
     <p><?= $mLow?count($mLow).' tellimust alla 4 ★: '.$e(implode(', ',array_map(static fn($r)=>($r['n']!==''?'#'.$r['n']:'—').' '.$nameOf($r['id']),array_slice($mLow,0,8)))).(count($mLow)>8?' …':''):'Ei ühtegi.' ?></p>
    </section>
   </div>
   <footer class="a4f">Ainult meie köögirakenduse andmed (tellimused, mis tahvel nägi LIVE-is). Käive = tellimuste summa <?= pp211700_site(array_keys($mPer)) ?> lehelt, mitte kassa.</footer>
  </article>

 <?php else:
  $o=pp1847_overrides();$conf=[];foreach(pp_locations() as $l)$conf[(int)$l['id']]=$l;
  $hidden=array_flip($o['hidden']);
  $siteRows98=pp1847_site_rows()['rows']??[]; // v18.98: site hours next to our own
  $site_names=[];foreach(pp1815_upstream_list() as $u)if(is_array($u))$site_names[(int)$u['id']]=(string)$u['name'];
  $hid=static fn(string $a,int $id):string=>'<input type="hidden" name="csrf" value="'.$e(pp_csrf()).'"><input type="hidden" name="action" value="'.$a.'"><input type="hidden" name="id" value="'.$id.'">';
  $smsS=pp1875_settings();
  $devs=pp18490_owner_devices();$mine=pp18490_owner_token_id();$others=count(array_filter(array_keys($devs),static fn($k)=>$k!==$mine));
 ?>
  <?php $g21=[];foreach($ids as $id)if(pp1848_brand($id)!=='pappa'&&pp1921_pappa_guess($nameOf($id)))$g21[]=$id; ?>
  <?php if($g21&&$boss): ?>
  <form method="post" class="panel wide guess21"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="pappa-guess">
   <?php foreach($g21 as $id): ?><input type="hidden" name="ids[]" value="<?= (int)$id ?>"><?php endforeach; ?>
   <p><b>Need on Pappa Pizza pitseeriad?</b> <?= $e(implode(', ',array_map($nameOf,$g21))) ?></p>
   <button type="submit">Jah, märgi Pappaks</button>
  </form>
  <?php endif; ?>
  <?php // v18.81: Köögile — one notice on the tablets + tasks with «Tehtud»
   $N81=pp1881m_notice();$TK81=pp1881m_tasks();$allIds81=array_keys($conf);$csrf81=$e(pp_csrf());
   // v19.13 owner 16.12 «не так громоздко»: one line «Kõik pitseeriad (N) · Muuda»; the boxes fold open, two columns, Kõik / Mitte ühtegi (os-v19130.js)
   $pick81=static function(string $name)use($conf,$e):string{if(count($conf)<2)return '';$n=count($conf);
    $o='<fieldset class="to81 to13"><legend>Kellele</legend><details class="pk13"><summary><span class="c13" data-all="'.$n.'">Kõik pitseeriad ('.$n.')</span><u>Muuda</u></summary>'
      .'<div class="bt13"><button type="button" class="b13" data-pick13="1">Kõik</button><button type="button" class="b13" data-pick13="0">Mitte ühtegi</button></div><div class="ls13">';
    foreach($conf as $id=>$l)$o.='<label><input type="checkbox" name="'.$name.'[]" value="'.$id.'" checked> <span>'.$e($l['name']).'</span></label>';return $o.'</div></details></fieldset>';};
   $wd81=static fn(string $d):string=>($dt=DateTimeImmutable::createFromFormat('Y-m-d',$d))?PP1861_WD[(int)$dt->format('N')].' '.$dt->format('j.n'):''; ?>
  <?php // v19.19 owner 17.12 «Seaded организуй красиво, как в лучшей админке» + «Päevapakkumised отдельным пунктом, везде иконки»:
   // one menu of sections with icons (left on the computer, a list on the phone), one section open at a time (os-v19190.js).
   // Same forms, same actions, same anchors (#koogile #kontaktid #juhatajad #lisa #sms #seadmed). Without JS every section shows.
   $openN92=count(array_filter($TK81,static fn($x)=>is_array($x)));
   $C90=pp1890_contacts();$M93=pp1894_managers();$ok19=(string)($_GET['ok']??''); ?>
  <?php // v18.75: SMS kliendile
   $smsRows=[];foreach(array_merge([0],array_keys($conf)) as $jid)foreach(pp1875_journal_read((int)$jid,40) as $r){$r['loc']=(int)$jid;$smsRows[]=$r;}
   usort($smsRows,static fn($a,$b)=>strcmp((string)($b['at']??''),(string)($a['at']??'')));
   $seen=array_filter($smsRows,static fn($r)=>in_array($r['a']??'',['confirm','ready'],true));
   $seenPh=count(array_filter($seen,static fn($r)=>!empty($r['ph'])));$seenEm=count(array_filter($seen,static fn($r)=>!empty($r['em'])));
   $resTxt=['sent'=>'saadetud','fail'=>'ei läinud','skip'=>'jäeti vahele'];$actTxt=['confirm'=>'Võta vastu','ready'=>'Valmis','test'=>'Proov'];
   $onCount=count(array_filter(array_keys($conf),static fn($i)=>pp1843_switches((int)$i)['notify'])); ?>
  <?php $open19=in_array($_GET['sec']??'',['koogile','kontaktid','juhatajad','sms','seadmed','lulitid','kiri','google','andmed'],true)?(string)$_GET['sec']:pp19190_open($ok19);
   $sec19=[
    'koogile'=>['megaphone','Köögile',$N81||$openN92?trim(($N81?'teadaanne üleval':'').($N81&&$openN92?' · ':'').($openN92?$openN92.' '.($openN92===1?'ülesanne':'ülesannet'):'')):'teade ja ülesanded'],
    'kontaktid'=>['phone','Kontaktid',$C90?count($C90).' '.(count($C90)===1?'number':'numbrit'):'numbreid pole'],
    'juhatajad'=>['users','Juhatajad',$M93?count($M93).' '.(count($M93)===1?'juhataja':'juhatajat'):'juhatajaid pole'],
   ];
   $mon29=pp1929_month();$price29=pp1929_price($smsS['price']); // v19.29: always in the menu, with this month's count
   $sec19['sms']=['sms','SMS kliendile',$onCount>0?'sees '.$onCount.' / '.count($conf).' · see kuu '.$mon29['sms'].' SMS':'väljas'];
   $sec19['seadmed']=['device','Seadmed',count($devs).' '.(count($devs)===1?'seade':'seadet').' meeles'];
   $log71=pp19710_login_rows(15);$bad71=count(array_filter($log71,static fn($r)=>empty($r['ok'])&&(int)($r['at']??0)>$now-86400)); // v19.71 (3)
   if($bad71)$sec19['seadmed'][2].=' · '.$bad71.' vale parool täna';
   if($org67)$sec19['lulitid']=['switch','Lülitid',pp19740_switch_count(array_keys($conf))]; // v19.74 (3): was under the Pitseeriad list
   $k96=pp19964_conf();$gn96=count(array_filter(pp19966_all(),static fn($r)=>$r['on']));$sec19['kiri']=['letter','Esmaspäeva kiri',$k96['on']?'sees':'väljas'];$sec19['google']=['star','Google’i hinne',$gn96?'QR tšekil: '.$gn96:'QR tšekil väljas']; // v19.96 (4)(6)
   $sec19['andmed']=['data','Andmed',$org67?'varukoopia, näidised':'mida hoiame ja kui kaua']; // v19.71 (6); v19.74 (2)(6)
   $head19=static fn(string $k,string $p):string=>'<header class="st19-head">'.pp19980_back('?v=pitseeriad','Seaded','st19-back','data-st19-back').'<span class="st19-ico">'.pp19190_ico($sec19[$k][0]).'</span><div><h2>'.$sec19[$k][1].'</h2><p>'.$p.'</p></div></header>'; ?>
  <div class="st19<?= $open19!==''?' has19':'' ?>" id="st19" data-open="<?= $e($open19) ?>">
   <nav class="st19-nav" aria-label="Seaded">
    <?php // v21.0.68: four named parts instead of «Harva vaja», so nothing has to be searched for in a fold. «?v=» lines are other pages.
     $n61=$boss?count(pp206100_public()):0;
     $out68=['raske'=>$boss?['?v=raske',str_replace('<svg ','<svg class="i19" ',pp207000_ico('raske')),'Raske olukord',$n61?$n61.' / '.count(PP206100_K).(PP206100_MENU?' köögis näha':' kinnitatud, köögi menüüs peidus'):(PP206100_MENU?'viis kaarti köögile, kinnita':'köögi menüüs peidus')]:null,
      'abi'=>['../abi.php',pp19190_ico('help'),'Kui midagi ei tööta','mida köögis teha'],
      'tekst'=>['?v=veel#tekst','<span class="tx65i" aria-hidden="true">Aa</span>','Teksti suurus',mb_strtolower(PP206500_SIZES[pp206500_size(false)],'UTF-8')],
      'koik'=>['?v=veel',pp206000_ico('koik'),'Kõik lehed','kus miski asub']];
     foreach(PP216800_PARTS as $t68=>$K68): ?><h3 class="gr68"><?= $t68 ?></h3><?php foreach($K68 as $k): if(isset($sec19[$k])): $s=$sec19[$k]; ?><a href="#<?= $k ?>" data-st19="<?= $k ?>"<?= $k===$open19?' class="on" aria-current="true"':'' ?>><span class="st19-ico"><?= pp19190_ico($s[0]) ?></span><span class="st19-t"><b><?= $e($s[1]) ?></b><small><?= $e($s[2]) ?></small></span><i class="st19-go" aria-hidden="true"></i></a><?php
      elseif(isset($out68[$k])): [$h68,$i68,$b68,$m68]=$out68[$k]; ?><a href="<?= $h68 ?>" class="st19-out" data-k68="<?= $k ?>"><span class="st19-ico"><?= $i68 ?></span><span class="st19-t"><b><?= $b68 ?></b><small><?= $e($m68) ?></small></span><i class="st19-go" aria-hidden="true"></i></a><?php
      elseif($k==='lukusta'): ?><form method="post" class="lk60"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="owner-logout"><button type="submit"><span class="st19-ico"><?= pp19190_ico('lock') ?></span><span class="st19-t"><b>Lukusta</b><small>sisse saab ainult parooliga</small></span></button></form><?php endif;endforeach;endforeach; ?>

   </nav>
   <div class="st19-body">

  <section class="panel wide k81 st19-sec<?= $open19==='koogile'?' on':'' ?>" id="koogile">
   <?= $head19('koogile','Teade ja ülesanded tulevad köögi tahvlile. Köök vajutab „Selge” või „Tehtud”.') ?>
   <div class="grid81">
    <div class="st19-col">
     <h3 class="h3">Teadaanne</h3>
     <?php if($N81): $seenN=0;$tgt=$N81['to']?:$allIds81; ?>
      <div class="cur81"><p>„<?= $e($N81['t']) ?>”</p>
       <?= pp218700_who(array_map(static function($i)use($N81,$conf,$tz){$sn=(int)($N81['seen'][(string)$i]??0);return [(string)($conf[$i]['name']??('Pitseeria '.$i)),$sn?'nähtud '.(new DateTimeImmutable('@'.$sn))->setTimezone($tz)->format('j.n H:i'):''];},$tgt),'nägi','veel mitte') ?>
       <form method="post"><input type="hidden" name="csrf" value="<?= $csrf81 ?>"><input type="hidden" name="action" value="notice-clear"><button type="submit" class="ghost81">Eemalda teadaanne</button></form></div>
     <?php endif; ?>
     <?php if(!$N81): ?><p class="empty">Praegu teadaannet pole.</p><?= pp20600_stub('teade') ?><?php endif; ?>
     <details class="st19-add"<?= $ok19==='notice0'?' open':'' ?>><summary><?= pp19190_ico('plus') ?><?= $N81?'Uus teadaanne (asendab praeguse)':'Uus teadaanne' ?></summary>
     <form method="post" class="f81"><input type="hidden" name="csrf" value="<?= $csrf81 ?>"><input type="hidden" name="action" value="notice-set">
      <label for="nt81">Uus teadaanne<?= $N81?' (asendab praeguse)':'' ?></label><textarea id="nt81" name="text" maxlength="200" rows="2" placeholder="Nt: täna jalapeñot pole, pakkuge paprikat"></textarea>
      <?= $pick81('to') ?>
      <label for="nd81">Näita</label><select id="nd81" name="days"><option value="1">1 päev</option><option value="3">3 päeva</option><option value="7">7 päeva</option></select>
      <button type="submit" class="primary">Saada köökidele</button></form>
     </details>
    </div>
    <div class="st19-col">
     <h3 class="h3">Ülesanded</h3>
     <?php $open81=array_filter($TK81,static fn($x)=>is_array($x));$open81=pp218700_sort($open81,$allIds81); ?>
     <?php if($open81): ?><ul class="tasks81"><?php foreach(array_slice($open81,0,12,true) as $tid=>$x): $tgt=array_map('intval',(array)($x['to']??[]))?:$allIds81;$dn=(array)($x['done']??[]); ?>
      <li><div class="tt81"><b><?= $e($x['t']) ?></b><?php if(($x['due']??'')!==''): ?><span class="due81"><?= $e($wd81($x['due'])) ?></span><?php endif; ?>
       <form method="post"><input type="hidden" name="csrf" value="<?= $csrf81 ?>"><input type="hidden" name="action" value="task-del"><input type="hidden" name="tid" value="<?= $e($tid) ?>"><button type="submit" class="ghost81" aria-label="Kustuta ülesanne">Kustuta</button></form></div>
       <?= pp218700_who(array_map(static function($i)use($dn,$conf,$tz){$d=$dn[(string)$i]??null;return [(string)($conf[$i]['name']??('Pitseeria '.$i)),$d?'tehtud '.(new DateTimeImmutable('@'.(int)($d['at']??0)))->setTimezone($tz)->format('j.n H:i').(($d['by']??'')!==''?', '.$d['by']:''):''];},$tgt),'tehtud','ootab') ?></li>
     <?php endforeach; ?></ul><?php endif; ?>
     <?php if(!$open81): ?><p class="empty">Avatud ülesandeid pole.</p><?= pp20600_stub('ulesanne') ?><?php endif; ?>
     <details class="st19-add"<?= $ok19==='taskbad'?' open':'' ?>><summary><?= pp19190_ico('plus') ?>Uus ülesanne</summary>
      <form method="post" class="f81"><input type="hidden" name="csrf" value="<?= $csrf81 ?>"><input type="hidden" name="action" value="task-add">
      <label for="tt81">Uus ülesanne</label><input id="tt81" name="text" maxlength="160" placeholder="Nt: pese ahi läbi" required>
      <label for="td81">Tähtaeg (võib jätta tühjaks)</label><input id="td81" type="date" name="due" min="<?= $e($nowT->format('Y-m-d')) ?>">
      <?= $pick81('to') ?>
      <button type="submit" class="primary">Lisa ülesanne</button></form>
     </details>
    </div>
   </div>
  </section>

  <section class="panel wide st19-sec<?= $open19==='kontaktid'?' on':'' ?>" id="kontaktid">
   <?= $head19('kontaktid','Numbrid, mida köök näeb, kui on vaja helistada.') ?>
   <form method="post" class="f90"><input type="hidden" name="csrf" value="<?= $csrf81 ?>"><input type="hidden" name="action" value="contacts-save">
    <?php for($i=0;$i<min(PP1890_CONTACTS_MAX,max(3,count($C90)+1));$i++): $c=$C90[$i]??['n'=>'','p'=>'']; ?>
    <div class="row90"><label>Kes<input name="cn[]" maxlength="60" value="<?= $e($c['n']) ?>" placeholder="<?= $i===0?'Nt: Omanik':($i===1?'Nt: Tainas':($i===2?'Nt: Printer / IT':'')) ?>"></label><label>Telefon<input name="cp[]" maxlength="20" inputmode="tel" value="<?= $e($c['p']) ?>" placeholder="+372"></label></div>
    <?php endfor; ?>
    <button type="submit" class="primary">Salvesta kontaktid</button></form>
   <?= $C90?'':pp20600_stub('kontakt') ?>
  </section>

  <?php // v18.94 (6): Juhatajad
   $csrf93=$e(pp_csrf());$ok93=$ok19; ?>
  <section class="panel wide st19-sec j93<?= $open19==='juhatajad'?' on':'' ?>" id="juhatajad">
   <?= $head19('juhatajad','Oma parooliga näevad Täna, Aruanne ja Pitseeriad. Midagi muuta ei saa.') ?>
   <details class="act j93add"<?= in_array($ok93,['mgrname','mgrpw','mgrids','mgrsame','mgrmany'],true)?' open':'' ?>><summary>Lisa juhataja</summary>
    <form method="post" class="j93form"><input type="hidden" name="csrf" value="<?= $csrf93 ?>"><input type="hidden" name="action" value="mgr-add">
     <label for="j93n">Nimi</label><input id="j93n" name="name" maxlength="40" required autocomplete="off" placeholder="Nt: Mari">
     <label for="j93p">Parool</label><input id="j93p" name="password" type="password" minlength="10" maxlength="256" required autocomplete="new-password" placeholder="Vähemalt 10 märki">
     <?php if(count($conf)>1): ?><fieldset class="to81"><legend>Milliseid pitseeriaid näeb <small>(vali vähemalt üks)</small></legend>
      <?php foreach($conf as $cid=>$l): ?><label><input type="checkbox" name="mgr_ids[]" value="<?= (int)$cid ?>"> <?= $e($l['name']) ?></label><?php endforeach; ?></fieldset><?php endif; ?>
     <button type="submit" class="primary">Lisa</button>
    </form>
   </details>
   <?php if($M93): ?><ul class="j93list"><?php foreach($M93 as $k=>$m): $sc=array_values(array_filter($m['ids'],static fn($x)=>isset($conf[$x]))); ?>
    <li><span class="nm"><b><?= $e($m['name']) ?></b><small><?= $sc?$e(implode(', ',array_map($nameOf,$sc))):'Ei näe ühtegi pitseeriat — kustuta ja lisa uuesti' ?> · <?= $m['at']?'viimati '.$e($ago($now-$m['at'])):'pole veel sisse tulnud' ?></small></span>
     <details class="act danger"><summary>Kustuta</summary><form method="post"><input type="hidden" name="csrf" value="<?= $csrf93 ?>"><input type="hidden" name="action" value="mgr-del"><input type="hidden" name="key" value="<?= $e($k) ?>"><button type="submit" class="danger">Kustuta <?= $e($m['name']) ?></button></form></details></li>
   <?php endforeach; ?></ul><?php else: ?><p class="empty">Juhatajaid pole veel.</p><?= pp20600_stub('juhataja') ?><?php endif; ?>
  </section>


  <?php // v19.29: always shown (v18.92 hid it while every pizzeria had it off) ?>
  <section class="panel wide sms75 st19-sec<?= $open19==='sms'?' on':'' ?>" id="sms">
   <?= $head19('sms','Klient saab SMS-i, kui tellimus on kinnitatud ja kui see on valmis.') ?>
   <p class="hint">„Võta vastu”: kinnitatud + kellaaeg + link olekule. „Valmis”: tellimus on valmis (kulleriga tellimusel ei saadeta). Köögis valmis kaardil „✓ SMS”. Sisse lülitad iga pitseeria juures.</p>
   <dl class="sys">
    <div><dt>SMS konto</dt><dd><?= pp1875_sms_ready($smsS)?'Messente, seadistatud':'seadistamata' ?></dd></div>
    <?php if(pp1875_sms_ready($smsS)||$smsRows): // v20.2 (4) ?><div><dt>Sees</dt><dd><?= $onCount ?> / <?= count($conf) ?> pitseeriat</dd></div>
    <div><dt>See kuu</dt><dd><?= $mon29['sms'] ?> SMS<?= $price29!==null?' · umbes '.$e(number_format($mon29['sms']*$price29,2,',',' ')).' €':'' ?></dd></div><?php endif; ?>
    <?php if(count($mon29['by'])>1): ?><div><dt>Pitseeriati</dt><dd><?= $e(implode(' · ',array_map(static fn($k,$v)=>$nameOf($k).' '.$v,array_keys($mon29['by']),$mon29['by']))) ?></dd></div><?php endif; ?>
    <?php if($seen): ?><div><dt>Viimased <?= count($seen) ?> sammu</dt><dd>telefon olemas <?= $seenPh ?>, e-post olemas <?= $seenEm ?></dd></div><?php endif; ?>
   </dl>
   <details class="act"<?= pp1875_sms_ready($smsS)?'':' open' ?>><summary>Seaded</summary>
    <form method="post" class="sms75f" autocomplete="off"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="sms-save">
     <p class="hint">Konto tee <a href="https://messente.com" target="_blank" rel="noopener">messente.com</a> → API → „API username” ja „API password”. Parooli ei näidata siin enam kunagi.</p>
     <label>API kasutaja<input name="sms_user" maxlength="120" value="<?= $e($smsS['sms_user']) ?>"></label>
     <label>API parool<input name="sms_pass" type="password" maxlength="200" placeholder="<?= $smsS['sms_pass']!==''?'salvestatud — tühi = jääb samaks':'' ?>"></label>
     <label>Saatja nimi (max 11, Messentes kinnitatud)<input name="sender" maxlength="11" placeholder="PeetriPizza" value="<?= $e($smsS['sender']) ?>"></label>
     <label>Proovinumber<input name="test_phone" inputmode="tel" maxlength="20" placeholder="tühi = kõik kliendid" value="<?= $e($smsS['test_phone']) ?>"><small>Kui täidetud, saab SMS-i AINULT see number (sinu oma tellimus). Teised jäetakse vahele.</small></label>
     <label class="chk"><input type="checkbox" name="accept" value="1"<?= $smsS['accept']?' checked':'' ?>> „Võta vastu”: kinnitatud + kellaaeg</label>
     <label class="chk"><input type="checkbox" name="ready" value="1"<?= $smsS['ready']?' checked':'' ?>> „Valmis”: tellimus on valmis</label>
     <label class="chk"><input type="checkbox" name="link" value="1"<?= $smsS['link']?' checked':'' ?>> Kinnituse SMS-is link, kus klient näeb olekut ja paneb pärast söömist tärnid</label>
     <details class="mr208"<?= $smsS['price']!==''||$smsS['email_on']||$smsS['email_from']!==''?' open':'' ?>><summary>Veel: hind ja e-kiri</summary><?php // v20.8 (5) ?>
     <label>Ühe SMS-i hind, € (Messente arvelt)<input name="price" inputmode="decimal" maxlength="8" placeholder="0,05" value="<?= $e(str_replace('.',',',$smsS['price'])) ?>"><small>Ainult kuu summa jaoks.</small></label>
     <label class="chk"><input type="checkbox" name="email_on" value="1"<?= $smsS['email_on']?' checked':'' ?>> E-kiri (tasuta), kui telefoni pole ja tellimusel on e-post</label>
     <label>E-kirja saatja aadress<input name="email_from" type="email" maxlength="120" placeholder="tellimus@…" value="<?= $e($smsS['email_from']) ?>"></label>
     </details>
     <?php if(pp1875_sms_ready($smsS)): ?><label class="chk"><input type="checkbox" name="sms_clear" value="1"> Kustuta SMS konto</label><?php endif; ?>
     <p><button type="submit" class="primary">Salvesta</button></p>
    </form>
   </details>
   <?php if(pp1875_sms_ready($smsS)): ?>
   <form method="post" class="inline sms75t"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="sms-test"><input name="to" inputmode="tel" maxlength="20" placeholder="Sinu telefon" aria-label="Proov-SMS number" value="<?= $e($smsS['test_phone']) ?>"><button type="submit">Saada proov-SMS</button></form>
   <?php endif; ?>
   <?php if($smsRows||pp1875_sms_ready($smsS)): // v20.2 (4) ?><h3 class="h3">Viimased</h3><?php endif; ?>
   <?php if(!$smsRows): ?><?php if(pp1875_sms_ready($smsS)): ?><p class="empty">Veel midagi pole saadetud.</p><?php endif; ?><?php else: ?>
   <ul class="sms75j"><?php foreach(array_slice($smsRows,0,25) as $r): $t=strtotime((string)($r['at']??''));$res=(string)($r['r']??''); ?>
    <li class="r-<?= $e($res) ?>"><span class="t"><?= $t?$e((new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('j.n H:i')):'' ?></span><span><?= $r['loc']?$e($nameOf($r['loc'])):'—' ?> <?= ($r['n']??'')!==''&&($r['n']??'')!=='proov'?'#'.$e($r['n']):'' ?> · <?= $e($actTxt[$r['a']??'']??'') ?></span><span><?= $e(strtoupper((string)($r['ch']??''))) ?> <?= $e((string)($r['to']??'')) ?></span><b><?= $e($resTxt[$res]??$res) ?><?= ($r['e']??'')!==''?' · '.$e($r['e']):'' ?></b></li>
   <?php endforeach; ?></ul>
   <?php endif; ?>
  </section>

  <section class="panel wide st19-sec<?= $open19==='seadmed'?' on':'' ?>" id="seadmed">
   <?= $head19('seadmed','Telefonid, kus Robinsoni OS avaneb ilma paroolita (30 päeva).') ?>
    <p class="bigline"><b><?= count($devs) ?></b> <?= count($devs)===1?'seade':'seadet' ?> meeles<?= $mine&&isset($devs[$mine])?', see seade on üks neist':'' ?></p>
    <?php if($others>0): ?><details class="act danger"><summary>Unusta teised seadmed</summary><p>Teistes telefonides küsitakse jälle parooli.</p><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="forget-others"><button type="submit" class="danger">Jah, unusta <?= $others ?></button></form></details><?php endif; ?>
   <?php // v19.71 (3): who logged in to Robinsoni OS, and one button that logs everyone else out ?>
   <h3 class="h3">Sisselogimised</h3>
   <?php if($log71): ?><ul class="log71"><?php foreach($log71 as $r71): ?>
    <li class="<?= empty($r71['ok'])?'no':'ok' ?>"><b><?= empty($r71['ok'])?'Vale parool':($r71['who']==='juhataja'?'Juhataja'.((string)($r71['n']??'')!==''?' '.$e((string)$r71['n']):''):'Omanik') ?></b><small><?= $e((new DateTimeImmutable('@'.(int)($r71['at']??0)))->setTimezone($tz)->format('j.n H:i')) ?> · <?= $e((string)($r71['ua']??'')) ?><?= (string)($r71['ip']??'')!==''?' · '.$e((string)$r71['ip']):'' ?></small></li>
   <?php endforeach; ?></ul><?php else: ?><p class="empty">Sisselogimisi pole veel.</p><?php endif; ?>
   <?php if($boss): ?><details class="act danger"><summary>Logi kõik seadmed välja</summary><p>Kõik telefonid ja juhatajad peavad parooli uuesti sisestama. See seade jääb sisse. Tee seda, kui kahtlustad, et keegi võõras teab parooli, ja vaheta ka parool.</p><form method="post"><input type="hidden" name="csrf" value="<?= $e(pp_csrf()) ?>"><input type="hidden" name="action" value="os-out-all"><button type="submit" class="danger">Jah, logi kõik välja</button></form></details><?php endif; ?>
  </section>

  <?php // v19.71 (6): what we keep, where and for how long — also for showing to partners ?>
  <?php if($org67): // v19.74 (3) ?>
  <section class="panel wide st19-sec sw74<?= $open19==='lulitid'?' on':'' ?>" id="lulitid74" data-st19-sec="lulitid">
   <?= $head19('lulitid','Kõigi pitseeriate lülitid kõrvuti ja kes mida muutis. Pitseeria nimi avab selle seaded.') ?>
   <?= pp203000_next('?v=kontroll','Mis on päriselt kontrollitud') // v20.32 (42) ?>
   <?= pp19740_switches_html(array_keys($conf),static fn(int $i):string=>(string)($conf[$i]['name']??('Pitseeria '.$i)),$tz) ?>
  </section>
  <?php endif; ?>
  <?php $o96=is_string($_GET['ok96']??null)?$_GET['ok96']:'';$idsG=array_keys($conf);usort($idsG,static fn($a,$b)=>strcasecmp((string)$conf[$a]['name'],(string)$conf[$b]['name'])); // v19.96 (4)(6) ?>
  <section class="panel wide st19-sec<?= $open19==='kiri'?' on':'' ?>" id="kiri">
   <?= $head19('kiri','Eelmise nädala käive, tellimused ja pitseeriad sinu postkasti.') ?>
   <?= pp19964_html(pp_csrf(),$nowT,$open19==='kiri'?$o96:'') ?>
  </section>
  <section class="panel wide st19-sec<?= $open19==='google'?' on':'' ?>" id="google">
   <?= $head19('google','QR-kood köögitšeki lõpus: klient saab pitseeriat Google’is hinnata.') ?>
   <?= pp19966_html(pp_csrf(),$idsG,static fn(int $i):string=>(string)($conf[$i]['name']??('Pitseeria '.$i)),$open19==='google'?$o96:'',is_string($_GET['b96']??null)?$_GET['b96']:'') ?>
  </section>
  <section class="panel wide st19-sec<?= $open19==='andmed'?' on':'' ?>" id="andmed">
   <?= $head19('andmed','Mida Robinsoni OS ja köögi tahvlid serveris hoiavad ja millal see kustub.') ?>
   <?= $org67?pp201800_data(pp19710_data_rows()):'' // v20.18 (5) ?>
   <?php $cl71=json_decode((string)@file_get_contents(pp19710_pd().'/cleanup-v19710.json'),true); ?>
   <dl class="sys">
    <div><dt>Krüpteerimise võti</dt><dd><?= pp19710_key()===null?'puudub (server ei luba)':(pp19710_key_outside()?'väljaspool veebikausta':'privaatses kaustas veebikausta sees (server ei luba kõrgemale)') ?></dd></div>
    <div><dt>Viimane koristus</dt><dd><?= is_array($cl71)&&(int)($cl71['at']??0)>0?$e((new DateTimeImmutable('@'.(int)$cl71['at']))->setTimezone($tz)->format('j.n H:i')):'—' ?></dd></div>
   </dl>
   <?php if($org67): echo pp212500_html(pp_csrf(),$tz); echo pp19740_demo_html(pp_csrf()); endif; // v19.74 (6) examples in one place; v21.0.68: the server lines are only in Tervis ?>
  </section>

   </div>
  </div>
 <?php endif; ?>
<?php endif; ?>
<?php if($org67)echo pp204800_print($view,(string)($hd59['title']??'Robinsoni OS'),$nowT->format('j.n.Y H:i').($view==='aruanne'||$view==='tooted'?' · '.$plabel:'')); // v20.48 (173) ?>
<?= $owner&&$org67?pp216700_row($view,(bool)$mgr).pp213300_foot($view):'' // v21.0.33, v21.0.67 ?>
</main>
<div id="pp1861-tip" role="tooltip" hidden></div>
</body></html>
