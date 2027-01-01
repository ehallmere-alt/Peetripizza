/* Peetri Pizza — Halduskeskus → Tahvlid ja server (api/heartbeat.php, read only).
   21.0.50: in words. A tablet that is simply switched off is not a fault; a fault is a tablet that is on but gets no orders. */
(() => {
'use strict';
const $ = id => document.getElementById(id);
const tz = 'Europe/Tallinn';
const clock = sec => new Date(sec * 1000).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:tz});
const key = sec => new Date(sec * 1000).toLocaleDateString('en-CA',{timeZone:tz});
const when = (sec, now) => {
  if (!(sec > 0)) return '';
  const k = key(sec);
  if (k === key(now)) return 'täna kell ' + clock(sec);
  if (k === key(now - 86400)) return 'eile kell ' + clock(sec);
  return k.split('-').slice(1).reverse().map(Number).join('.') + ' kell ' + clock(sec);
};
const line = text => {const p = document.createElement('p'); p.textContent = text; return p;};
const ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/></svg>';
const nameOf = d => String(d.name || d.kind || 'Seade')
  .replace(/^Android\b/, 'Tahvel (Android)')
  .replace(/^iPhone\/iPad\b/, 'iPhone / iPad')
  .replace(/^Windows\b/, 'Arvuti (Windows)')
  .replace(/^Mac\b/, 'Arvuti (Mac)')
  .replace(/^muu\b/, 'Seade');
let busy = false;

async function refresh() {
  if (busy) return;
  busy = true; $('refresh').disabled = true;
  try {
    const res = await fetch('api/heartbeat.php', {credentials:'same-origin', cache:'no-store'});
    if (res.status === 401) { location.href = './?aegus=1'; return; }
    if (!res.ok) throw Error('HTTP ' + res.status);
    const data = await res.json();
    if (!data.ok || !Array.isArray(data.devices)) throw Error('Vigased andmed');

    const now = Number(data.now) || Math.floor(Date.now()/1000);
    const rows = data.devices.map(d => {
      const on = now - Number(d.seen) <= 150;
      const stale = on && d.mode === 'live' && (Number(d.live_at) <= 0 || now - Number(d.live_at) > 120);
      return {d, on, stale};
    }).sort((a,b) => (b.stale - a.stale) || (b.on - a.on) || (Number(b.d.seen) - Number(a.d.seen)));

    $('total').textContent = rows.length;
    $('online').textContent = rows.filter(r => r.on).length;
    $('warnings').textContent = rows.filter(r => r.stale).length;
    $('updated').textContent = 'Uuendatud kell ' + clock(now);
    $('error').textContent = '';

    const root = $('devices');
    root.replaceChildren();
    // v21.0.61: two tablets of the same kind get a number, the one seen first here is 1 and stays 1
    const twin = {}, no = new Map();
    for (const {d} of rows) (twin[nameOf(d)] = twin[nameOf(d)] || []).push(d);
    for (const same of Object.values(twin)) if (same.length > 1) same.sort((a,b) => (Number(a.first) - Number(b.first)) || String(a.device).localeCompare(String(b.device))).forEach((d,i) => no.set(d, i + 1));
    if (!rows.length) {
      const box = document.createElement('div');
      box.className = 'ty50'; box.innerHTML = ICON;
      const text = document.createElement('div'), b = document.createElement('b');
      b.textContent = 'Ühtegi tahvlit pole veel näha';
      text.append(b, document.createTextNode('Ava tahvlil „Tellimused”, minuti pärast on ta siin.'));
      box.append(text); root.append(box);
    }
    for (const {d, on, stale} of rows) {
      const card = document.createElement('article'); card.className = 'device';
      const title = document.createElement('h3'); title.textContent = nameOf(d) + (no.has(d) ? ' · ' + no.get(d) : '');
      const badge = document.createElement('span');
      badge.className = 'tag' + (stale ? ' bad' : on ? '' : ' off');
      badge.textContent = stale ? 'Tellimused ei uuene' : on ? 'Ühenduses' : 'Pole ühenduses';
      card.append(title, badge);
      if (!on) card.append(line('Viimati ' + when(Number(d.seen), now)));
      else if (d.mode !== 'live') card.append(line('Näitab näidistellimusi, päris tellimused on välja lülitatud'));
      else if (stale) card.append(line(Number(d.live_at) > 0 ? 'Viimased andmed tulid ' + when(Number(d.live_at), now) : 'Tellimusi pole veel tulnud'));
      if (Number.isInteger(d.bat) && on) card.append(line('Aku ' + d.bat + '%' + (d.chg ? ', laeb' : '')));
      if (on && d.version && data.server_version && d.version !== data.server_version) card.append(line('Vana versioon ' + d.version + '. Ava leht tahvlil uuesti.'));
      root.append(card);
    }
  } catch (e) {
    $('error').textContent = 'Seadmeid ei saanud laadida. Leht proovib ise uuesti.';
    // 21.0.41: what stood here a while ago is not the state of now
    for (const id of ['total','online','warnings']) $(id).textContent = '—';
    $('devices').replaceChildren();
  } finally { busy = false; $('refresh').disabled = false; }
}
$('refresh').addEventListener('click', refresh);
refresh();
setInterval(() => { if (!document.hidden) refresh(); }, 30000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
