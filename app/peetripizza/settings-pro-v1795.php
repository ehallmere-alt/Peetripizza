<?php
declare(strict_types=1);
require_once __DIR__.'/auth/bootstrap.php';
pp_require_login(false); // 18.28: expired session → login page, not JSON
require_once __DIR__.'/auth/admin-v1890.php';require_once __DIR__.'/auth/back-v19990.php';require_once __DIR__.'/auth/dough-puha-v213700.php'; // v18.90: Halduskeskus with state, Minu pitseeria, Teated ja kontaktid
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; base-uri 'none'");
?>
<!doctype html>
<html lang="et"<?= pp1890_html_class() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Halduskeskus · <?= pp1890_brand_title() ?></title>
<meta name="pp-csrf" content="<?= htmlspecialchars(pp_csrf(),ENT_QUOTES,'UTF-8') ?>">
<link rel="stylesheet" href="assets/settings-pro-v1795.css">
<link rel="stylesheet" href="assets/premium-admin-v1796.css?v=1796">
<link rel="stylesheet" href="assets/admin-v1828.css?v=18.28.0">
<link rel="stylesheet" href="assets/admin-v18470.css?v=18.47.0">
<link rel="stylesheet" href="assets/admin-v1890.css?v=21.0.41">
<link rel="stylesheet" href="assets/admin-v1900.css?v=19.2.0"><!-- 19.0: brand-book look -->
<link rel="stylesheet" href="assets/logo-v19480.css?v=19.48.0">
<link rel="stylesheet" href="assets/admin-million-v19570.css?v=19.57.0"><!-- 19.57: even tiles, no empty boxes -->
<script src="assets/fetch-limit-v213800.js?v=21.0.63" data-loc="<?= (int)($_SESSION['pp_pizzeria']['id']??0) ?>"></script><script src="assets/admin-v1890.js?v=21.0.50" defer></script>
<link rel="stylesheet" href="assets/back-v19990.css?v=19.99.0">
<link rel="stylesheet" href="assets/korvallehed-v215000.css?v=21.0.50">
</head>
<body>
<header>
  <div class="top">
    <a class="back pp1828-back bk99" href="dashboard.php"><?= pp19990_back('Tellimused') ?></a>
    <span class="brand pp19480-brand"><?= pp19480_logo(true) ?><b>OS</b></span>
  </div>
</header>

<?php
$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$pid=pp1890_pid();$pname=pp1890_pname();
$pt=$pid>0?pp1847_point($pid):['devices'=>0,'devices_online'=>0,'station_ago'=>null,'print_waiting'=>0,'today_orders'=>0,'today_cents'=>0];
$sw=$pid>0?pp1843_switches($pid):['status'=>false,'wait'=>false,'wolt'=>false,'pause'=>false,'otsas'=>false];
$dough=$pid>0?pp1890_dough($pid):null;
$notices=$pid>0?pp1890_notices_for($pid):[];$open=$pid>0?pp1881m_tasks_for($pid):[];$done=$pid>0?pp1890_tasks_done_for($pid):[];
$contacts=pp1890_contacts();
$ico=static fn(string $d):string=>'<span class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg></span>';
$arrow='<span class="arrow" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>';
// tablets + printer
$devTxt=$pt['devices']===0?'Tahvlit pole veel olnud':($pt['devices_online'].' / '.$pt['devices'].' tahvlit ühenduses');
$devCls=$pt['devices']===0?'':($pt['devices_online']>0?'ok':'bad');
$pr=null;$prCls='';
if($pt['station_ago']!==null){$pr=$pt['station_ago']<=180?'Printeri arvuti ühenduses':'Printeri arvuti pole ühenduses';$prCls=$pt['station_ago']<=180?'ok':'bad';}
if($pt['print_waiting']>0){$pr='Printeri järjekorras '.(int)$pt['print_waiting'];$prCls='warn';}
// site switches
$siteOn=array_filter(['Tellimused'=>$sw['status'],'Ooteaeg'=>$sw['wait'],'Wolt Drive'=>$sw['wolt']]);
$siteTxt=$siteOn?'Kodulehele läheb: '.implode(', ',array_keys($siteOn)):'Kodulehele ei saadeta praegu midagi';
$eur=static fn(int $c):string=>number_format($c/100,0,',',' ').' €';
?>
<main>
  <div class="eyebrow"><?= pp1890_eyebrow($pname!==''?mb_strtoupper($pname,'UTF-8'):'') ?></div>
  <h1>Halduskeskus</h1>

  <div class="cards pp1890-cards">
    <a class="card" href="devices-v1795.php">
      <?= $ico('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/>') ?>
      <span class="body"><strong>Tahvlid ja server</strong>
        <span class="st"><span class="<?= $devCls ?>"><?= $e($devTxt) ?></span><?php if($pr!==null): ?><span class="<?= $prCls ?>"><?= $e($pr) ?></span><?php endif; ?><span data-pp1890-health>Server: kontrollin…</span></span></span>
      <?= $arrow ?>
    </a>
    <a class="card" href="dashboard.php#statistika">
      <?= $ico('<path d="M6 20V13M12 20V5M18 20v-9"/>') ?>
      <span class="body"><strong>Statistika</strong>
        <span class="st"><span>Täna <?= (int)$pt['today_orders'] ?> tellimust<?= $pt['today_cents']>0?' · '.$e($eur((int)$pt['today_cents'])):'' ?></span></span></span>
      <?= $arrow ?>
    </a>
    <a class="card" href="site-sync-v1833.php">
      <?= $ico('<path d="M4 8h14l-3-3M20 16H6l3 3"/>') ?>
      <span class="body"><strong>Koduleht</strong>
        <span class="st"><span class="<?= $siteOn?'ok':'' ?>"><?= $e($siteTxt) ?></span><span data-pp1890-closed hidden></span></span></span>
      <?= $arrow ?>
    </a>
    <?php /* v18.94: Robinsoni OS is its own platform (/peetripizza/os/), the kitchen no longer shows it. Card kept, hidden. */ if(false): ?>
    <a class="card" href="os/">
      <?= $ico('<path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6"/>') ?>
      <span class="body"><strong>Robinsoni Restoranid OS</strong>
        <span class="st"><span>Kõik pitseeriad, raha ja seaded · omaniku parool</span></span></span>
      <?= $arrow ?>
    </a><?php endif; ?>
  </div>

  <h2 class="pp1890-h">Minu pitseeria</h2>
  <div class="pp1890-grid">
    <section class="panel pp1890-box">
      <h3>Tainas</h3>
      <?php if($dough): $n=$dough['next']; ?>
        <?php if($n): ?><p class="big"><?= (int)$n['packages'] ?> pakendit <small><?= $e(pp1890_day($n['date'])) ?> · <?= $e($n['status']) ?></small></p>
        <?php else: ?><p class="big">Tellitud tainast ei oota</p><?php endif; ?>
        <p><?php $late150=(new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('H:i')>='15:05';/* v21.0.50 */$h137=pp213700_name((new DateTimeImmutable('now',new DateTimeZone('Europe/Tallinn')))->format('Y-m-d'));$n137=pp213700_name($dough['next_order_day']); /* v21.0.37: holidays */ ?><?= $dough['order_today']?($h137!==''?'Täna on '.$e($h137).': küsi üle, kas tainast saab tellida.':($late150?'Täna saab veel tellida ainult külmutatud tainast.':'Täna saab tellida kuni 15:05.')):'' ?><?= !$dough['order_today']||$n137!==''?' Järgmine tellimise päev: '.$e(pp1890_day($dough['next_order_day'])).($n137!==''?' on '.$e($n137).', küsi üle, kas siis saab tellida':'').'.':'' ?> Tainast tellitakse E, K, R.</p>
        <?php if($dough['last']): ?><p class="muted">Viimati tuli <?= $e(pp1890_day($dough['last']['date'])) ?>: <?= (int)$dough['last']['packages'] ?> pakendit</p><?php endif; ?>
      <?php endif; ?>
      <a class="btn" href="dough.php">Taigna tellimine</a>
    </section>
    <section class="panel pp1890-box" id="pp1890-site">
      <h3>Kodulehel</h3>
      <p class="big" data-pp1890-hours>Laen…</p>
      <p class="lbl">Kodulehel otsas</p>
      <ul class="otsas" data-pp1890-otsas></ul>
      <p class="muted" data-pp1890-otsas-note hidden>Ülejäänud pandi otsa mujal. Tagasi saab need panna <?= pp1890_pappa()?'ametlikus paneelis':'Peetri paneelis' ?>.</p>
    </section>
  </div>

  <h2 class="pp1890-h">Teated ja kontaktid</h2>
  <div class="pp1890-grid">
    <section class="panel pp1890-box">
      <h3>Omanikult</h3>
      <?php if(!$notices&&!$open&&!$done): ?><p class="muted empty570">Teateid pole.</p><?php endif; ?>
      <?php if($open): ?><p class="lbl">Teha</p><ul class="list90"><?php foreach($open as $t): ?><li><b><?= $e($t['t']) ?></b><?php if($t['due']!==''): ?><small>tähtaeg <?= $e(pp1890_day($t['due'])) ?></small><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if($notices): ?><p class="lbl">Teated</p><ul class="list90"><?php foreach($notices as $n): ?><li class="<?= $n['current']?'cur':'' ?>"><b>„<?= $e($n['t']) ?>”</b><small><?= $e(pp1890_time($n['at'])) ?><?= $n['current']?($n['seen']?' · praegu tahvlil, nähtud':' · praegu tahvlil'):'' ?></small></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if($done): ?><p class="lbl">Tehtud</p><ul class="list90 done"><?php foreach($done as $t): ?><li><b><?= $e($t['t']) ?></b><small><?= $e(pp1890_time($t['at'])) ?><?= $t['by']!==''?' · '.$e($t['by']):'' ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="panel pp1890-box" id="kontaktid">
      <h3>Kellele helistada</h3>
      <?php if($contacts): ?><ul class="list90 tel"><?php foreach($contacts as $c): ?><li><b><?= $e($c['n']!==''?$c['n']:$c['p']) ?></b><?php if($c['p']!==''): ?><a href="tel:<?= $e(str_replace(' ','',$c['p'])) ?>"><?= $e($c['p']) ?></a><?php endif; ?></li><?php endforeach; ?></ul>
      <?php else: ?><p class="muted">Numbreid pole veel. Omanik lisab need Robinsoni OS-is: Seaded → Köögi kontaktid.</p><?php endif; ?>
      <a class="btn ghost" href="abi.php">Kui midagi ei tööta</a>
    </section>
  </div>

</main>
</body>
</html>
