(() => {
'use strict';
const $ = id => document.getElementById(id);
const labels = {
runtime:'Server (PHP)',json:'JSON',curl:'Ühendus veebiga (cURL)',storage:'Andmete salvestus',
database:'Andmebaas',session:'Seanss',staff_credentials:'Sisselogimine',
logging:'Vealogi',http_protection:'Failide kaitse',
release:'Failide terviklus',storage_size:'Andmete maht',disk:'Kettaruum'
};
let busy = false;
async function refresh() {
 if (busy) return;
 busy = true;
 $('refresh').disabled = true;
 $('problem').textContent = '';
 try {
  const r = await fetch('api/system-health.php', {
   credentials:'same-origin',cache:'no-store'
  });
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
  $('overall').textContent = counts.error ? '● Vaja tähelepanu'
   : '● Kõik töötab';
  const why = $('pp1828-why');
  if (why) why.textContent = counts.error
   ? 'Probleem: ' + names('error') + '. Anna sellest juhile teada.'
   : counts.warn ? 'Väike märkus (köögi tööd ei sega): ' + names('warn') + '.' : '';
  $('updated').textContent = 'Viimati kontrollitud: ' +
   new Date(Number(data.checked_at)*1000).toLocaleString('et-EE');
 } catch(e) {
  $('overall').textContent = '● Kontroll ei õnnestunud';
  $('problem').textContent = 'Serverist ei tulnud vastust. Proovi uuesti või laadi leht uuesti.';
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
