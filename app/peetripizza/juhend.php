<?php
declare(strict_types=1);
/* v18.34: staff sheet, open from Seaded and the login page. No login needed, no data, nothing is sent. */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
?>
<!doctype html>
<html lang="et">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Köögi juhend · Peetri Pizza</title>
<link rel="stylesheet" href="assets/juhend-v1834.css?v=18.34.0">
<script src="assets/juhend-v1834.js?v=18.34.0" defer></script>
</head>
<body>
<header class="top"><div>
  <div>
    <h1>Köögi tahvel: nii see käib</h1>
    <p>Peetri Pizza köögirakendus. Kolm nuppu: Võta vastu, Valmis, Prindi.</p>
  </div>
  <div class="tools"><a href="./" id="pp1834-back">← Tagasi</a><button type="button" id="pp1834-print">⎙ Prindi</button></div>
</div></header>

<main class="wrap">
  <section class="flow" aria-label="Tellimuse teekond">
    <span class="arrow a1" aria-hidden="true"></span><span class="arrow a2" aria-hidden="true"></span>
    <div class="col">
      <h2>Uued tellimused <b>1</b></h2>
      <div class="oc new">
        <div class="row"><div><div class="who">Mari</div><div class="num">#512 · kaasa</div></div><div class="timer"><small>JÄÄNUD</small><strong>18 min</strong></div></div>
        <div class="line"><span>1×</span><span class="chip">SÕ</span><span>Peetri Pizza</span></div>
        <div class="btn">Võta vastu</div>
        <div class="note">Vali aeg minutites. Tšekk prinditakse ise.</div>
      </div>
    </div>
    <div class="col">
      <h2>Valmistamisel <b>1</b></h2>
      <div class="oc">
        <div class="row"><div><div class="who">Mari</div><div class="num">#512 · kaasa</div></div><div class="timer"><small>JÄÄNUD</small><strong>15 min</strong></div></div>
        <div class="line"><span>1×</span><span class="chip">SÕ</span><span>Peetri Pizza</span></div>
        <div class="line"><span class="minus">− ILMA sibul</span><span class="plus">+ LISA juust</span></div>
        <div class="btn">✓ Valmis</div>
        <div class="note">Enne: joogid ja kastmed kotti.</div>
      </div>
    </div>
    <div class="col">
      <h2>Valmis</h2>
      <div class="oc">
        <div class="row"><div><div class="who">Mari</div><div class="num">#512 · kaasa</div></div><div class="timer"><small>OOTAB</small><strong>2 min</strong></div></div>
        <div class="line"><span>1×</span><span class="chip">SÕ</span><span>Peetri Pizza</span></div>
        <div class="btn ghost">⎙ Prindi (koopia)</div>
        <div class="note">Klient või kuller võtab tellimuse.</div>
      </div>
    </div>
  </section>

  <ol class="rules">
    <li><div><h3>Päeva algus</h3><p>Logi sisse: vali <span class="k">oma pitsarestoran</span> ja parool. Vajuta üleval <span class="k">LIVE</span>. Kui rakendus palub, vajuta <span class="k">Aktiveeri heli</span>.</p></div></li>
    <li><div><h3>Uus tellimus</h3><p>Kõlab signaal ja kaart tuleb veergu <span class="k">Uued tellimused</span>. Vajuta <span class="k">Võta vastu</span> ja vali, mitu minutit läheb. Taimer hakkab jooksma.</p></div></li>
    <li><div><h3>Loe kaarti</h3><p><span class="minus">− ILMA</span> punane, <span class="plus">+ LISA</span> roheline, VAHETUS kollane. Vaata ka allergiat ja kliendi märkust. Telefon: vajuta kliendi nimele.</p></div></li>
    <li><div><h3>Valmis</h3><p>Pane kotti joogid ja kastmed, siis vajuta <span class="k">Valmis</span>. Vale nupp? <span class="k">↶ Tagasi</span> töötab 10 sekundit.</p></div></li>
    <li><div><h3>Tšekk</h3><p>Prinditakse ise, kui vajutad Võta vastu. Teine kord ei prindi. Koopia: <span class="k">Prindi</span> kaardi all. Tšekki ei tule? Köögi arvuti peab olema sees ja rakendus seal lahti.</p></div></li>
    <li><div><h3>Kui midagi on valesti</h3><p><span class="k">Ühendus puudub</span>: kontrolli WiFi, ära sulge rakendust, tellimused jäävad näha. <span class="k">Sessioon aegus</span>: logi uuesti sisse. Tooted otsas või taigen: menüü ☰.</p></div></li>
  </ol>

  <div class="foot">
    <span>Ooteaeg üleval (− / +) on kogu köögi ooteaeg.</span>
    <span>Peetri Pizza saidil olek praegu ei muutu: märked jäävad meie köögirakendusse.</span>
  </div>
</main>
</body>
</html>
