/*
 * v18.83 Robinsoni OS → «Video» (owner 13.12 «Добавим это в omaniku keskus»).
 * A 9:16 offer clip (1080×1920) drawn on a canvas and recorded right in this browser with MediaRecorder.
 * Style = the Peetri Facebook posts: yellow, green logo, «Lõuna PAKKUMINE», price in a green pill, phone in the green band.
 * Pappa Pizza points get the red Pappa look. Motion is only a short slide-in and a slow turn of the pizza (no blinking).
 * The form is kept in localStorage, so next week only the prices change. Nothing leaves the device.
 */
(() => {
  'use strict';
  const root = document.getElementById('reel83');
  if (!root) return;
  const W = 1080, H = 1920, FPS = 30;
  const canvas = document.getElementById('reel83-canvas');
  const ctx = canvas.getContext('2d');
  const formBox = document.getElementById('reel83-form');
  const statusEl = document.getElementById('reel83-status');
  const recBtn = document.getElementById('reel83-rec');
  const pngBtn = document.getElementById('reel83-png');
  let POINTS = [], PIZZAS = {};
  try { POINTS = JSON.parse(root.dataset.points || '[]'); } catch (_) {}
  try { PIZZAS = JSON.parse(root.dataset.pizzas || '{}'); } catch (_) {}
  const A = new URL('reel-v1883/', (document.currentScript && document.currentScript.src) || location.href).href; // v18.94: page lives in os/
  const FONT = 'PPReel83';

  const THEMES = {
    peetri: { bg: '#ffd200', ink: '#141414', chip: '#141414', chipInk: '#ffd200', price: '#007a3d', priceInk: '#ffffff', band: '#007a3d', bandInk: '#ffffff', logo: A + 'peetri-logo-green.png', site: 'PEETRIPIZZA.EE', siteLow: 'peetripizza.ee', name: 'Peetri Pizza', round: 0 },
    pappa: { bg: '#c8102e', ink: '#ffffff', chip: '#3b0d0a', chipInk: '#ffffff', price: '#ffffff', priceInk: '#c8102e', band: '#3b0d0a', bandInk: '#ffffff', logo: A + 'pappa-logo.jpg', site: 'PAPPAPIZZA.EE', siteLow: 'pappapizza.ee', name: 'Pappa Pizza', round: 34 }
  };
  const HEADS = {
    louna: { label: 'Lõuna pakkumine', lines: [['Lõuna', 'PAKKUMINE']] },
    nadal: { label: 'Nädala pakkumine', lines: [['Nädala', 'PAKKUMINE']] },
    paev: { label: 'Päeva pakkumine', lines: [['Päeva', 'PAKKUMINE']] },
    mõlemad: { label: 'Lõuna + Nädala pakkumine', lines: [['Lõuna', 'PAKKUMINE'], ['Nädala', 'PAKKUMINE']] }
  };

  /* ---------- state ---------- */
  const KEY = 'pp1883-reel';
  const blankOffer = (p) => ({
    pid: p ? p.id : 0,
    place: p ? shortName(p.name) : '',
    addr: p ? p.address : '',
    phone: p ? p.phone : '',
    time: 'E–R 11.00–15.00',
    title: 'PÄEVAPITSA',
    desc: '',
    p1l: '', p1v: '6,00 €', p2l: '', p2v: '',
    note: '',
    pizza: 'pepperoni',
    own: ''
  });
  function shortName(n) { return String(n || '').replace(/\s+(Selver|Rimi|Prisma|Maxima|Konsum|keskus)$/i, '').toUpperCase(); }
  let S;
  try { S = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (_) { S = null; }
  if (!S || !Array.isArray(S.offers) || !S.offers.length) S = { head: 'louna', offers: [blankOffer(POINTS[0])] };
  // 19.95: opened from a campaign (Kampaaniad → Reklaam → Video): its text, price, dates and pizzerias are filled in
  try {
    const pre = JSON.parse(root.dataset.prefill || 'null');
    if (pre && pre.offers.length) S = { head: pre.head, offers: pre.offers.map(o => Object.assign(blankOffer(POINTS.find(p => p.id === o.pid)), o)) };
  } catch (_) {}
  if (!HEADS[S.head]) S.head = 'louna';
  function save() {
    // an uploaded photo can be big: keep it only while it fits
    try { localStorage.setItem(KEY, JSON.stringify(S)); }
    catch (_) { try { localStorage.setItem(KEY, JSON.stringify({ head: S.head, offers: S.offers.map(o => Object.assign({}, o, { own: '' })) })); } catch (__) {} }
  }
  const pointOf = (o) => POINTS.find(p => p.id === o.pid) || null;
  const brandOf = () => { const p = pointOf(S.offers[0]); return p && p.brand === 'pappa' ? 'pappa' : 'peetri'; };

  /* ---------- images ---------- */
  const imgs = {};
  function img(src) {
    if (!src) return null;
    if (!imgs[src]) { const i = new Image(); i.decoding = 'async'; i.src = src; imgs[src] = i; }
    const i = imgs[src];
    return i.complete && i.naturalWidth ? i : null;
  }
  const photoSrc = (o) => o.pizza === 'own' ? (o.own || '') : (PIZZAS[o.pizza] ? A + o.pizza + '.webp' : '');

  /* ---------- timeline ---------- */
  function timeline() {
    const n = S.offers.length, one = n === 1;
    const list = [{ type: 'intro', dur: 2.2 }];
    S.offers.forEach(o => list.push({ type: 'offer', dur: one ? 5.5 : 3.0, o }));
    list.push({ type: 'end', dur: 2.4 });
    let t = 0; list.forEach(s => { s.a = t; t += s.dur; s.b = t; });
    return { list, total: t };
  }
  let TL = timeline();

  /* ---------- drawing helpers ---------- */
  const ease = x => x <= 0 ? 0 : x >= 1 ? 1 : 1 - Math.pow(1 - x, 3);
  const easeIn = x => x <= 0 ? 0 : x >= 1 ? 1 : x * x * x;
  const font = (w, px) => `${w} ${px}px ${FONT}, "Montserrat", "Arial Black", sans-serif`;
  function fit(text, w, px, maxW) { ctx.font = font(w, px); while (px > 20 && ctx.measureText(text).width > maxW) { px -= 2; ctx.font = font(w, px); } return px; }
  function wrap(text, maxW) {
    const out = [];
    String(text || '').split(/\n/).forEach(par => {
      let line = '';
      par.split(/\s+/).filter(Boolean).forEach(w => {
        const tryL = line ? line + ' ' + w : w;
        if (ctx.measureText(tryL).width > maxW && line) { out.push(line); line = w; } else line = tryL;
      });
      if (line) out.push(line);
    });
    return out;
  }
  function pill(x, y, w, h, r, fill) {
    ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); ctx.fillStyle = fill; ctx.fill();
  }
  function centerText(text, y, w, px, color) { ctx.font = font(w, px); ctx.fillStyle = color; ctx.textAlign = 'center'; ctx.textBaseline = 'top'; ctx.fillText(text, W / 2, y); }
  function drawLogo(T, cx, top, h) {
    const i = img(T.logo); if (!i) return;
    const w = h * i.naturalWidth / i.naturalHeight, x = cx - w / 2;
    if (T.round) { ctx.save(); pill(x, top, w, h, T.round, '#000'); ctx.clip(); ctx.drawImage(i, x, top, w, h); ctx.restore(); }
    else ctx.drawImage(i, x, top, w, h);
  }
  function drawPizza(o, cx, cy, r, t) {
    const i = img(photoSrc(o)); if (!i) return;
    ctx.save();
    ctx.shadowColor = 'rgba(0,0,0,.28)'; ctx.shadowBlur = 50; ctx.shadowOffsetY = 28;
    ctx.beginPath(); ctx.arc(cx, cy, r * 0.97, 0, Math.PI * 2); ctx.fillStyle = 'rgba(0,0,0,.2)'; ctx.fill();
    ctx.restore();
    ctx.save();
    ctx.translate(cx, cy); ctx.rotate(t * 5 * Math.PI / 180);
    ctx.beginPath(); ctx.arc(0, 0, r, 0, Math.PI * 2); ctx.clip();
    const s = Math.max(2 * r / i.naturalWidth, 2 * r / i.naturalHeight);
    ctx.drawImage(i, -i.naturalWidth * s / 2, -i.naturalHeight * s / 2, i.naturalWidth * s, i.naturalHeight * s);
    ctx.restore();
  }
  // one animated part: slides in from the right after k·80 ms, leaves to the left at the end of the slide
  function part(slide, isFirst, isLast, t, k, fn) {
    const lt = t - slide.a, rem = slide.b - t;
    const outP = isLast ? 0 : easeIn(1 - rem / 0.35);
    const inP = ease((lt - k * 0.08) / 0.5);
    const a = inP * (1 - outP); if (a <= 0.001) return;
    ctx.save(); ctx.globalAlpha = a; ctx.translate((1 - inP) * 140 - outP * 160, 0); fn(); ctx.restore();
  }

  function phoneLine(o) { return o && o.phone ? '☎ ' + o.phone : ''; }

  function draw(t) {
    const T = THEMES[brandOf()];
    const L = TL.list, single = S.offers.length === 1;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.fillStyle = T.bg; ctx.fillRect(0, 0, W, H);
    let cur = L.find(s => t >= s.a && t < s.b) || L[L.length - 1];
    let logoA = 0;
    L.forEach((s, idx) => {
      if (t < s.a - 0.01 || t > s.b + 0.01) return;
      const first = idx === 0, last = idx === L.length - 1;
      const P = (k, fn) => part(s, first, last, t, k, fn);
      if (s.type === 'intro' || s.type === 'end') {
        const lines = s.type === 'intro' ? HEADS[S.head].lines : [['Telli', 'KOHE']];
        const isPappa = T === THEMES.pappa;
        P(0, () => drawLogo(T, W / 2, isPappa ? 240 : 300, isPappa ? 560 : 472));
        lines.forEach((ln, i) => P(i + 1, () => {
          const y = 880 + i * 150;
          ctx.textBaseline = 'top';
          ctx.font = font(900, 100); const wa = ctx.measureText(ln[0]).width;
          ctx.font = font(900, 86); const wb = ctx.measureText(ln[1]).width;
          const gap = 26, tot = wa + gap + wb; let x = W / 2 - tot / 2;
          ctx.textAlign = 'left'; ctx.fillStyle = T.ink;
          ctx.font = font(900, 100); ctx.fillText(ln[0], x, y);
          ctx.font = font(900, 86); ctx.fillText(ln[1], x + wa + gap, y + 10);
        }));
        let sub = '';
        if (s.type === 'intro') sub = single ? (T.name + ' · ' + titleCase(S.offers[0].place)) : '';
        else sub = single && S.offers[0].phone ? '☎ +372 ' + S.offers[0].phone : T.siteLow;
        if (sub) P(4, () => { const px = fit(sub, 800, 60, 960); centerText(sub, 880 + lines.length * 150 + 40, 800, px, T.ink); });
      } else {
        const o = s.o;
        P(0, () => { const px = fit(o.place || '', 900, 92, 980); centerText(o.place || '', 300, 900, px, T.ink); });
        P(1, () => { const px = fit(o.addr || '', 800, 46, 980); centerText(o.addr || '', 410, 800, px, T.ink); });
        if (o.time) P(1, () => {
          ctx.font = font(900, 50); const tw = ctx.measureText(o.time).width;
          pill(W / 2 - tw / 2 - 40, 488, tw + 80, 80, 40, T.chip);
          centerText(o.time, 501, 900, 50, T.chipInk);
        });
        P(2, () => drawPizza(o, W / 2, 890, 270, t));
        P(3, () => { const px = fit(o.title || '', 900, 92, 980); centerText(o.title || '', 1200, 900, px, T.ink); });
        if (o.desc) P(3, () => {
          ctx.font = font(800, 46); const ls = wrap(o.desc, 940).slice(0, 2);
          ls.forEach((l, i) => centerText(l, 1316 + i * 58, 800, 46, T.ink));
        });
        const prices = [[o.p1l, o.p1v], [o.p2l, o.p2v]].filter(p => String(p[1] || '').trim());
        if (prices.length) P(4, () => {
          const two = prices.length > 1, vpx = two ? 84 : 104, lpx = 46, padX = two ? 26 : 36, h = two ? 120 : 146, gap = 28;
          const ws = prices.map(([l, v]) => {
            ctx.font = font(900, vpx); const vw = ctx.measureText(v).width;
            ctx.font = font(900, lpx); const lw = l ? ctx.measureText(l).width + 16 : 0;
            return { l, v, vw, lw, w: vw + lw + padX * 2 };
          });
          let x = W / 2 - (ws.reduce((a, b) => a + b.w, 0) + gap * (ws.length - 1)) / 2;
          const y = 1450;
          ws.forEach(p => {
            pill(x, y, p.w, h, 34, T.price);
            ctx.fillStyle = T.priceInk; ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
            const base = y + h / 2 + vpx * 0.36;
            if (p.l) { ctx.font = font(900, lpx); ctx.globalAlpha *= 0.9; ctx.fillText(p.l, x + padX, base); ctx.globalAlpha /= 0.9; }
            ctx.font = font(900, vpx); ctx.fillText(p.v, x + padX + p.lw, base);
            x += p.w + gap;
          });
        });
        if (o.note) P(5, () => { const px = fit(o.note, 900, 50, 980); centerText(o.note, 1640, 900, px, T.ink); });
        // small logo on top: fades with the first / last offer only
        const lt = t - s.a, rem = s.b - t, prev = L[idx - 1], next = L[idx + 1];
        let a = 1;
        if (!prev || prev.type !== 'offer') a = Math.min(a, ease(lt / 0.5));
        if (!next || next.type !== 'offer') a = Math.min(a, 1 - easeIn(1 - rem / 0.35));
        logoA = Math.max(logoA, a);
      }
    });
    if (logoA > 0.001) { ctx.save(); ctx.globalAlpha = logoA; drawLogo(T, W / 2, 70, 190); ctx.restore(); }
    // green band with the phone of the pizzeria on screen
    ctx.fillStyle = T.band; ctx.fillRect(0, H - 150, W, 150);
    let o = cur.type === 'offer' ? cur.o : (single ? S.offers[0] : null);
    const band = (o && o.phone ? phoneLine(o) + ' · ' : 'TELLI: ') + T.site;
    const bpx = fit(band, 900, 48, 1000);
    ctx.fillStyle = T.bandInk; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.font = font(900, bpx);
    ctx.fillText(band, W / 2, H - 75);
  }
  function titleCase(s) { return String(s || '').toLowerCase().replace(/(^|[\s-])(\S)/g, (m, a, b) => a + b.toUpperCase()); }

  /* ---------- form ---------- */
  function el(tag, attrs, kids) {
    const e = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => { if (k === 'text') e.textContent = v; else if (k === 'class') e.className = v; else e.setAttribute(k, v); });
    (kids || []).forEach(c => c && e.appendChild(c));
    return e;
  }
  function field(label, input, cls) { return el('label', { class: 'f83' + (cls ? ' ' + cls : '') }, [el('span', { text: label }), input]); }
  function textIn(o, key, ph, multi) {
    const i = el(multi ? 'textarea' : 'input', multi ? { rows: '2', placeholder: ph || '' } : { type: 'text', placeholder: ph || '' });
    i.value = o[key] || '';
    i.addEventListener('input', () => { o[key] = i.value; changed(false); });
    return i;
  }
  const OPEN = {}; // v20.11: which folds the person opened (render() builds the form again)
  function fold(key, label, sum, open, kids) {
    const d = el('details', { class: 'fold83 wide' }, [el('summary', {}, [el('span', { text: label }), el('small', { text: sum })])].concat(kids));
    if (OPEN[key] === undefined ? open : OPEN[key]) d.open = true;
    d.addEventListener('toggle', () => { OPEN[key] = d.open; });
    return d;
  }
  function render() {
    formBox.textContent = '';
    const head = el('select', { id: 'reel83-head' });
    Object.entries(HEADS).forEach(([k, v]) => { const op = el('option', { value: k, text: v.label }); if (k === S.head) op.selected = true; head.appendChild(op); });
    head.addEventListener('change', () => { S.head = head.value; changed(false); });
    formBox.appendChild(field('Pealkiri', head, 'wide'));
    S.offers.forEach((o, idx) => {
      const card = el('fieldset', { class: 'card83' });
      if (S.offers.length > 1) card.appendChild(el('legend', { text: (idx + 1) + '. pitseeria' })); // v21.0.83: one pizzeria = its field says it already
      const sel = el('select');
      sel.appendChild(el('option', { value: '0', text: '— vali —' }));
      POINTS.forEach(p => { const op = el('option', { value: String(p.id), text: p.name + (p.brand === 'pappa' ? ' (Pappa)' : '') }); if (p.id === o.pid) op.selected = true; sel.appendChild(op); });
      sel.addEventListener('change', () => {
        const p = POINTS.find(x => x.id === +sel.value);
        o.pid = p ? p.id : 0;
        if (p) { o.place = shortName(p.name); o.addr = p.address; o.phone = p.phone; }
        changed(true);
      });
      card.appendChild(field('Pitseeria', sel, 'wide'));
      card.appendChild(fold(idx + 'k', 'Nimi, aadress, telefon', [o.place, o.addr, o.phone].filter(Boolean).join(' · '), false, [
        field('Nimi videos', textIn(o, 'place', 'KOLDE')), field('Aadress', textIn(o, 'addr', 'Sõle 31, Tallinn')), field('Telefon', textIn(o, 'phone', '5191 4888'))]));
      card.appendChild(field('Päevad ja kellaaeg', textIn(o, 'time', 'E–R 11.00–15.00')));
      card.appendChild(field('Suur tekst', textIn(o, 'title', 'SUUR ÕHUKE'), 'wide'));
      const de = textIn(o, 'desc', 'Kaste, juust ja kaks vabalt valitud lisandit', true), dl = el('small', { class: 'pikk83', role: 'status' });
      const long = () => { ctx.save(); ctx.font = font(800, 46); const n = wrap(o.desc, 940).length; ctx.restore(); dl.textContent = n > 2 ? 'Tekst on liiga pikk: videosse mahub 2 rida.' : ''; };
      de.addEventListener('input', long); long();
      card.appendChild(field('Kirjeldus (kuni 2 rida)', de, 'wide')); card.appendChild(dl);
      const pr = el('div', { class: 'prices83' }, [
        field('Hind 1', textIn(o, 'p1v', '6,00 €')), field('Märge', textIn(o, 'p1l', 'SÕ'), 'short')
      ]);
      card.appendChild(pr);
      card.appendChild(fold(idx + 'p', 'Teine hind ja lisarida', [o.p2v, o.note].filter(Boolean).join(' · '), !!(o.p2v || o.note), [el('div', { class: 'prices83' }, [
        field('Hind 2', textIn(o, 'p2v', '')), field('Märge', textIn(o, 'p2l', 'SP'), 'short')]),
        field('Lisarida', textIn(o, 'note', '+ 0,5 Pepsi kokku 7,00 €'), 'wide')]));
      // pizza photo
      const pz = el('div', { class: 'pz83', role: 'radiogroup', 'aria-label': 'Pitsa pilt' });
      Object.entries(PIZZAS).concat([['own', 'Oma pilt'], ['', 'Ilma pildita']]).forEach(([k, name]) => {
        const b = el('button', { type: 'button', class: 'pzb83' + (o.pizza === k ? ' on' : ''), 'aria-pressed': o.pizza === k ? 'true' : 'false', title: name });
        if (PIZZAS[k]) b.appendChild(el('img', { src: A + k + '.webp', alt: '' }));
        else if (k === 'own' && o.own) b.appendChild(el('img', { src: o.own, alt: '' }));
        b.appendChild(el('span', { text: name }));
        b.addEventListener('click', () => {
          if (k === 'own') { file.click(); return; }
          o.pizza = k; changed(true);
        });
        pz.appendChild(b);
      });
      const file = el('input', { type: 'file', accept: 'image/*', class: 'hide83' });
      file.addEventListener('change', () => {
        const f = file.files && file.files[0]; if (!f) return;
        const r = new FileReader();
        r.onload = () => {
          // shrink to 700 px so it fits in localStorage and draws fast
          const i = new Image();
          i.onload = () => {
            const s = Math.min(1, 700 / Math.max(i.naturalWidth, i.naturalHeight));
            const c = document.createElement('canvas'); c.width = Math.round(i.naturalWidth * s); c.height = Math.round(i.naturalHeight * s);
            c.getContext('2d').drawImage(i, 0, 0, c.width, c.height);
            o.own = c.toDataURL('image/jpeg', 0.86); o.pizza = 'own'; changed(true);
          };
          i.onerror = () => { statusEl.textContent = 'Seda pilti ei saa avada. Salvesta see JPG- või PNG-failina ja vali uuesti.'; };
          i.src = String(r.result || '');
        };
        r.readAsDataURL(f);
      });
      card.appendChild(field('Pilt', pz, 'wide'));
      card.appendChild(file);
      if (S.offers.length > 1) {
        const rm = el('button', { type: 'button', class: 'rm83', text: 'Eemalda see pitseeria' });
        rm.addEventListener('click', () => { S.offers.splice(idx, 1); changed(true); });
        card.appendChild(rm);
      }
      formBox.appendChild(card);
    });
    const add = el('button', { type: 'button', class: 'add83', text: '+ Lisa veel üks pitseeria' });
    add.addEventListener('click', () => {
      const used = new Set(S.offers.map(o => o.pid));
      const p = POINTS.find(x => !used.has(x.id));
      const last = S.offers[S.offers.length - 1];
      const o = Object.assign(blankOffer(p), last ? { time: last.time, title: last.title, desc: last.desc, p1l: last.p1l, p1v: last.p1v, p2l: last.p2l, p2v: last.p2v, note: '', pizza: last.pizza, own: last.own } : {});
      S.offers.push(o); changed(true);
    });
    formBox.appendChild(add);
    formBox.appendChild(el('p', { class: 'muted', text: S.offers.length > 1 ? 'Mitu pitseeriat: igaüks on videos 3 sekundit, kokku ' + Math.round(TL.total) + ' s.' : 'Üks pitseeria: video on ' + Math.round(TL.total) + ' sekundit.' }));
  }
  function changed(rerender) { TL = timeline(); save(); if (rerender) render(); }

  /* ---------- preview loop ---------- */
  let t0 = performance.now(), rec = null, recStart = 0;
  function loop(now) {
    let t;
    if (rec) { t = (now - recStart) / 1000; if (t > TL.total) t = TL.total - 0.001; }
    else t = ((now - t0) / 1000) % TL.total;
    draw(t);
    requestAnimationFrame(loop);
  }

  /* ---------- export ---------- */
  function pickType() {
    if (!window.MediaRecorder) return '';
    const list = ['video/mp4;codecs=avc1.42E01E', 'video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'];
    return list.find(t => { try { return MediaRecorder.isTypeSupported(t); } catch (_) { return false; } }) || '';
  }
  function fileName(ext) {
    const d = new Date(), z = n => String(n).padStart(2, '0');
    const who = S.offers.length === 1 ? (S.offers[0].place || 'pakkumine') : 'pakkumised';
    return (who + '-' + d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate())).toLowerCase().replace(/[^a-z0-9õäöüšž-]+/g, '-') + '.' + ext;
  }
  function download(blob, name) {
    const u = URL.createObjectURL(blob), a = document.createElement('a');
    a.href = u; a.download = name; document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(u), 60000);
  }
  recBtn.addEventListener('click', () => {
    if (rec) return;
    const type = pickType();
    if (!type || !canvas.captureStream) { statusEl.textContent = 'See brauser ei oska videot salvestada. Ava leht arvutis Chrome’is.'; return; }
    const stream = canvas.captureStream(FPS);
    const chunks = [];
    let mr;
    try { mr = new MediaRecorder(stream, { mimeType: type, videoBitsPerSecond: 8000000 }); }
    catch (_) { statusEl.textContent = 'Video salvestamine ei käivitunud.'; return; }
    mr.ondataavailable = e => { if (e.data && e.data.size) chunks.push(e.data); };
    // 21.0.55: the picture stands still while the page is hidden (another app, locked phone): such a clip is not saved
    let lost = '';
    const hidden = () => { if (document.hidden && rec) { lost = 'Video jäi pooleli, sest leht oli peidus. Hoia leht lahti ja vajuta uuesti.'; mr.stop(); } };
    document.addEventListener('visibilitychange', hidden);
    mr.onerror = () => { lost = 'Video salvestamine katkes. Proovi uuesti.'; if (mr.state !== 'inactive') mr.stop(); };
    mr.onstop = () => {
      stream.getTracks().forEach(tr => tr.stop());
      document.removeEventListener('visibilitychange', hidden);
      if (!lost && !chunks.length) lost = 'Video jäi tühjaks. Proovi uuesti või ava leht arvutis Chrome’is.';
      if (lost) {
        rec = null; recBtn.disabled = false; pngBtn.disabled = false; root.classList.remove('rec83');
        statusEl.textContent = lost; t0 = performance.now(); return;
      }
      const ext = type.indexOf('mp4') >= 0 ? 'mp4' : 'webm';
      download(new Blob(chunks, { type: type.split(';')[0] }), fileName(ext));
      rec = null; recBtn.disabled = false; pngBtn.disabled = false; root.classList.remove('rec83');
      statusEl.textContent = 'Valmis: ' + fileName(ext) + ' on allalaadimistes.' + (ext === 'webm' ? ' (WebM — Facebook ja Instagram võtavad selle vastu.)' : '');
      t0 = performance.now();
    };
    rec = mr; recBtn.disabled = true; pngBtn.disabled = true; root.classList.add('rec83');
    recStart = performance.now(); mr.start(500);
    const total = TL.total;
    const tick = () => {
      if (!rec) return;
      const s = (performance.now() - recStart) / 1000;
      statusEl.textContent = 'Salvestan… ' + Math.min(Math.round(s), Math.round(total)) + ' / ' + Math.round(total) + ' s';
      if (s >= total + 0.25) { if (mr.state !== 'inactive') mr.stop(); return; }
      setTimeout(tick, 200);
    };
    tick();
  });
  pngBtn.addEventListener('click', () => {
    const s = TL.list.find(x => x.type === 'offer'); if (!s) return;
    draw(s.a + Math.min(2.4, s.dur - 0.5));
    canvas.toBlob(b => { if (b) { download(b, fileName('png')); statusEl.textContent = 'Pilt salvestatud.'; } }, 'image/png');
  });

  /* ---------- start ---------- */
  const fontsReady = document.fonts && document.fonts.load
    ? Promise.all([document.fonts.load(font(900, 50)), document.fonts.load(font(800, 50))]).catch(() => null)
    : Promise.resolve();
  fontsReady.then(() => {
    render();
    Object.keys(PIZZAS).forEach(k => img(A + k + '.webp'));
    img(THEMES.peetri.logo); img(THEMES.pappa.logo);
    requestAnimationFrame(loop);
  });
})();
