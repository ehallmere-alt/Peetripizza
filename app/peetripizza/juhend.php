<?php
declare(strict_types=1);
/* v18.34: staff sheet, open from Seaded and the login page. No login needed, no data, nothing is sent.
   v18.43 owner: «Köögi juhend сделай информативнее и понятнее» → real button names (Alusta valmistamist, Valmis, Üle antud),
   shift-start checklist, how to read a card, menu pages, "if something is wrong" table. Still one A4 page. */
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
<link rel="stylesheet" href="assets/juhend-v1834.css?v=18.43.0">
<script src="assets/juhend-v1834.js?v=18.34.0" defer></script>
</head>
<body>
<header class="top"><div>
  <div>
    <h1>Köögi juhend</h1>
    <p>Tellimus käib läbi kolme nupu: <b>Alusta valmistamist</b> → <b>Valmis</b> → <b>Üle antud</b>.</p>
  </div>
  <div class="tools"><a href="./" id="pp1834-back">← Tagasi</a><button type="button" id="pp1834-print">⎙ Prindi</button></div>
</div></header>

<main class="wrap">
  <section class="flow f4" aria-label="Tellimuse teekond">
    <div class="col">
      <h2><i>1</i> Uued tellimused</h2>
      <div class="oc new">
        <div class="row"><div><div class="who">Mari</div><div class="num">#12 · kaasa</div></div><div class="timer"><small>JÄÄNUD</small><strong>18 min</strong></div></div>
        <div class="btn">▶ Alusta valmistamist</div>
        <div class="note">Kõlab signaal. Vajuta nuppu ja vali aeg <b>10–60 min</b>. Tšekk prinditakse ise.</div>
      </div>
    </div>
    <div class="col">
      <h2><i>2</i> Valmistamisel</h2>
      <div class="oc">
        <div class="row"><div><div class="who">Mari</div><div class="num">#12 · kaasa</div></div><div class="timer"><small>JÄÄNUD</small><strong>9 min</strong></div></div>
        <div class="btn">✓ Valmis</div>
        <div class="note">Tee pitsa. Pane kotti <b>joogid</b> ja <b>kastmed</b>, siis vajuta Valmis.</div>
      </div>
    </div>
    <div class="col">
      <h2><i>3</i> Klienti ootavad</h2>
      <div class="oc">
        <div class="row"><div><div class="who">Mari</div><div class="num">#12 · kaasa</div></div><div class="timer ok"><small>VALMIS</small><strong>19:45</strong></div></div>
        <div class="btn">✓ Üle antud</div>
        <div class="note">Kui klient või kuller võtab tellimuse. Kulleril: <b>Kullerile antud</b>.</div>
      </div>
    </div>
    <div class="col done">
      <h2><i>✓</i> Tehtud</h2>
      <div class="oc ghost">
        <p><b>Vale nupp?</b></p>
        <p>Pärast Valmis: <span class="k">↶ Tagasi</span> all ribal, 10 sekundit.</p>
        <p>Pärast Üle antud: <span class="k">↶ Tühista</span>.</p>
        <p>Koopia tšekist: <span class="k">⎙</span> kaardil.</p>
      </div>
    </div>
  </section>

  <div class="grid2">
    <section class="box">
      <h3>Vahetuse algus</h3>
      <ul class="check">
        <li>Tahvel laadijas, ekraan sees.</li>
        <li>Logi sisse: vali <span class="k">oma pitsarestoran</span>, sisesta parool.</li>
        <li>Üleval on <span class="k">LIVE</span>, mitte DEMO. DEMO tellimused on näidised.</li>
        <li>Kui näed nuppu <span class="k">Aktiveeri heli</span>, vajuta seda. Tahvli helitugevus üleval.</li>
        <li>Köögi arvuti sees, rakendus seal lahti, printeris paber.</li>
        <li><span class="k">OOTEAEG</span> üleval (− / +) on õige.</li>
      </ul>
    </section>

    <section class="box">
      <h3>Kuidas kaarti lugeda</h3>
      <dl class="legend">
        <dt><span class="chip">SÕ</span> <span class="chip">VP</span> <span class="chip">Pere P</span></dt><dd>Pitsa suurus. Ees arv: mitu tükki (2×).</dd>
        <dt><span class="plus">+ Juust</span> <span class="plus">+ 2x Pepperoni</span></dt><dd>Lisa peale. 2x = kaks korda.</dd>
        <dt><span class="minus">− ILMA sibul</span></dt><dd>Jäta ära.</dd>
        <dt><span class="amber">JUUSTUÄÄR</span> <span class="amber">VAHETUS</span></dt><dd>Juustuäär, teine juust või kaste.</dd>
        <dt><b>KASTMED · JOOGID</b></dt><dd>Pane kotti enne Valmis.</dd>
        <dt><b>MAKSTUD · MAKSA KOHAL</b></dt><dd>Summa all: kas klient on juba maksnud.</dd>
        <dt><b>☎ · aadress</b></dt><dd>Telefon nime kõrval. Kulleri tellimusel ka aadress.</dd>
      </dl>
    </section>

    <section class="box">
      <h3>Menüü ☰ (vasakul üleval)</h3>
      <dl class="legend menu">
        <dt>Taigna tellimine</dt><dd>Tellime <b>E, K, R</b>. Vali kogused, <b>Salvesta tellimus</b>, kinnita „Saada Peetri Pizzale”. Jahutatud tainas kuni <b>15:05</b>.</dd>
        <dt>Boonused QR</dt><dd>Skanni kliendi QR: näed saldot. <b>Lisa lõigud</b>: vali kassa tšekk. 10 lõiku = tasuta pitsa.</dd>
        <dt>Tooted</dt><dd>Kui midagi on otsas, märgi <b>Otsas</b>. Kui tuli tagasi: <b>Saadaval</b>.</dd>
        <dt>Seaded</dt><dd>Heli, printer, see juhend.</dd>
        <dt>Statistika</dt><dd>Päeva tellimused ja ajad.</dd>
      </dl>
    </section>

    <section class="box warn">
      <h3>Kui midagi on valesti</h3>
      <table class="fix">
        <tr><th>Heli ei kõla</th><td>Puuduta ekraani või vajuta <span class="k">Aktiveeri heli</span>. Kontrolli tahvli helitugevust.</td></tr>
        <tr><th>Tšekk ei tule</th><td>Köögi arvuti sees ja rakendus seal lahti? Printeris paber, USB sees? Siis vajuta kaardil <span class="k">⎙</span>.</td></tr>
        <tr><th>Uut tellimust pole</th><td>Üleval peab olema <span class="k">LIVE</span>. Oota 10 sekundit. Kui ikka pole, vaata Peetri Pizza ametlikku paneeli.</td></tr>
        <tr><th>Ühendus puudub</th><td>Kontrolli WiFi. Ära sulge rakendust, tellimused jäävad näha.</td></tr>
        <tr><th>Sessioon aegus</th><td>Logi uuesti sisse.</td></tr>
        <tr><th>Ekraan liiga väike/suur</th><td>Seaded → ekraani suurus (A− / A+).</td></tr>
      </table>
    </section>
  </div>

  <div class="foot">
    <span><b>NB:</b> Valmis, Üle antud, Otsas ja ooteaeg jäävad meie köögirakendusse, Peetri Pizza saidil need ei muutu. Peetri Pizzale lähevad ainult taignatellimus ja boonused.</span>
  </div>
</main>
</body>
</html>
