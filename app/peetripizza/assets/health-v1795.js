(() => {
'use strict';
const $ = id => document.getElementById(id);
const labels = {
runtime:'Server (PHP)',json:'Andmete lugemine',curl:'Ühendus veebiga (cURL)',storage:'Andmete salvestus',
database:'Andmebaas',session:'Seanss',staff_credentials:'Sisselogimine',
logging:'Vealogi',http_protection:'Failide kaitse',
release:'Failide terviklus',storage_size:'Andmete maht',disk:'Kettaruum',clock:'Selle seadme kell'
};
let busy = false;
const head = (cls, text) => {const i = document.createElement('i'); i.className = 'pt50 ' + cls; i.setAttribute('aria-hidden','true'); $('overall').replaceChildren(i, document.createTextNode(text));}; // 21.0.50
async function refresh() {
 if (busy) return;
 busy = true;
 $('refresh').disabled = true;
 $('problem').textContent = '';
 const asked = Date.now();
 try {
  const r = await fetch('api/system-health.php', {
   credentials:'same-origin',cache:'no-store'
  });
  const got = Date.now();
  if (!r.ok) throw Error('HTTP ' + r.status);
  const data = await r.json();
  if (!data.ok || !data.read_only || !Array.isArray(data.checks))
   throw Error('Ootamatu serverivastus');

  // 18.46.5: the server cannot test its own HTTP rules, the browser can. If private_data is really closed, the warning goes green.
  const prot = data.checks.find(c => c && c.key === 'http_protection' && c.state === 'warn');
  if (prot) {
   try {
    const pr = await fetch('private_data/.htaccess?probe=' + Date.now(), {credentials:'omit',cache:'no-store',redirect:'manual'});
    if ([401,403,404].includes(pr.status)) { prot.state = 'ok'; prot.message = 'Kontrollitud: private_data ei ole veebist loetav (HTTP ' + pr.status + ').'; }
    else if (pr.status === 200) { prot.state = 'error'; prot.message = 'private_data on veebist loetav! Kontrolli .htaccess reegleid.'; }
   } catch (_) { /* keep the server's note */ }
  }
  // 21.0.57: the minutes on the order cards are counted with the clock of this device. Two minutes off = every card is two minutes off.
  const off = Math.round((asked + got) / 2000 - Number(data.checked_at));
  const wall = z => new Date().toLocaleString('en-GB', z ? {timeZone:z} : {});
  const bad = Math.abs(off) > 90;
  data.checks.push({key:'clock', state: bad ? 'error' : wall() !== wall('Europe/Tallinn') ? 'warn' : 'ok',
   message: bad ? 'Selle seadme kell on ' + (Math.abs(off) < 120 ? 'üle minuti' : Math.round(Math.abs(off) / 60) + ' minutit') + (off > 0 ? ' ees' : ' taga') + '. Minutid tellimuse kaardil on siis valed. Lülita seadme seadetes sisse automaatne kellaaeg.'
    : wall() !== wall('Europe/Tallinn') ? 'Seadme ajavöönd ei ole Tallinn. Lülita seadme seadetes sisse automaatne ajavöönd.' : 'Kell on õige.'});
  const counts = {ok:0,warn:0,error:0,info:0};
  const list = $('checks');
  list.replaceChildren();

  for (const check of data.checks) {
   const state = ['ok','warn','error','info'].includes(check.state)
    ? check.state : 'warn';
   counts[state]++;

   const card = document.createElement('article');
   card.className = 'check';
   const dot = document.createElement('span');
   dot.className = 'dot ' + state;
   const content = document.createElement('div');
   const title = document.createElement('h3');
   title.textContent = labels[check.key] || check.key || 'Kontroll';
   const detail = document.createElement('p');
   detail.textContent = check.message || '—';
   content.append(title,detail);
   card.append(dot,content);
   list.append(card);
  }

  $('okCount').textContent = counts.ok;
  $('warnCount').textContent = counts.warn;
  $('errorCount').textContent = counts.error;
  // 18.28: one plain line on top, details folded under "Tehniline info".
  const names = st => data.checks.filter(c => c.state === st).map(c => labels[c.key] || c.key).join(', ');
  head(counts.error ? 'bad' : '', counts.error ? 'Vaja tähelepanu' : 'Kõik töötab');
  const why = $('pp1828-why');
  if (why) why.textContent = counts.error
   ? 'Probleem: ' + names('error') + '. '
   : counts.warn ? 'Väike märkus (köögi tööd ei sega): ' + names('warn') + '.' : '';
  if (why && counts.error) {const a = document.createElement('a'); a.href = 'settings-pro-v1795.php#kontaktid'; a.textContent = 'Kellele helistada'; why.append(a);}
  $('updated').textContent = 'Kontrollitud kell ' +
   new Date(Number(data.checked_at)*1000).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});
 } catch(e) {
  head('no', 'Kontroll ei õnnestunud');
  $('problem').textContent = 'Serverist ei tulnud vastust. Leht proovib ise uuesti.';
  if ($('pp1828-why')) $('pp1828-why').textContent = '';
 } finally {
  busy = false;
  $('refresh').disabled = false;
 }
}
$('refresh').addEventListener('click',refresh);
refresh();
setInterval(() => { if (!document.hidden) refresh(); },60000);
})();
