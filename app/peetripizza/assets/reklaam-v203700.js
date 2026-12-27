/* Peetri Pizza v20.37 — advertising drawn on a canvas (owner 25.12: 85, 86, 89): post, story, poster, screen of the pizzeria, video.
   One engine for the form in Robinsoni OS (os-reklaam-v203700.js) and for the screens in the pizzerias (tv.php).
   data = pp203700_data(): every address of a file comes from there, nothing is loaded from elsewhere, nothing is sent.
   Plain ES2015: old television browsers have to read this file. */
(function () {
  'use strict';
  var SEC = 13, TAU = Math.PI * 2, CAP = 0.691, H = '"PPReklaam","Arial Black",sans-serif', B = '"PPReklaamT","Arial",sans-serif';
  // [width, height, free at the top, free at the bottom]: buttons of Instagram cover both ends of a story
  var F = { post: [1080, 1350, 62, 58], story: [1080, 1920, 250, 340], pusti: [1080, 1920, 90, 90], reels: [1080, 1920, 270, 680], a3: [2480, 3508, 66, 60], ekraan: [1920, 1080, 80, 80],
    stend: [2008, 4724, 90, 230], banner: [4724, 2362, 80, 80] }; // v20.45 (130): 850 x 2000 mm and 2000 x 1000 mm at 60 dots an inch
  // v20.96 reels: Reels and TikTok put their own text over the lower 35 % and buttons on the right, words stay out of there (RS = free on the right)
  var RS = 130;
  // bg, headline, its second line, text, price star, price, small star, its word
  var C = {
    peetri: {
      kollane: ['#ffd400', '#00824a', '#d9341f', '#1e2332', '#d9341f', '#fff', '#00824a', '#fff'],
      roheline: ['#00824a', '#ffd400', '#fff', '#fff', '#ffd400', '#00603a', '#e8432f', '#fff'],
      punane: ['#d9341f', '#ffd400', '#fff', '#fff', '#ffd400', '#00603a', '#00824a', '#fff']
    },
    pappa: {
      punane: ['#c8102e', '#fff', '#ffd9a8', '#fff', '#fff', '#c8102e', '#3b0d0a', '#fff'],
      hele: ['#fff1e0', '#c8102e', '#3b0d0a', '#3b0d0a', '#c8102e', '#fff', '#3b0d0a', '#fff'],
      tume: ['#3b0d0a', '#fff', '#ffb38a', '#fff', '#c8102e', '#fff', '#fff', '#c8102e']
    }
  };
  var P = { // colours of a holiday; 0 = Peetri, 1 = Pappa
    sober: [['#c4213f', '#fff', '#ffd1d8', '#fff', '#ffd400', '#8d1029', '#fff', '#c4213f'], null],
    lihavotted: [['#ffd400', '#00824a', '#d9341f', '#fff', '#d9341f', '#fff', '#00824a', '#fff'], ['#fff1e0', '#c8102e', '#3b0d0a', '#fff', '#c8102e', '#fff', '#3b0d0a', '#fff']],
    jaan: [['#ffd400', '#00824a', '#d9341f', '#fff', '#d9341f', '#fff', '#00824a', '#fff'], ['#ffc27a', '#c8102e', '#3b0d0a', '#fff', '#c8102e', '#fff', '#3b0d0a', '#fff']],
    halloween: [['#2a1440', '#ff9a2e', '#fff', '#fff', '#ff9a2e', '#2a1440', '#fff', '#2a1440'], null],
    joulud: [['#00693c', '#ffd400', '#fff', '#fff', '#d9341f', '#fff', '#fff', '#00693c'], ['#a80d25', '#fff', '#ffd9a8', '#fff', '#fff', '#a80d25', '#3b0d0a', '#fff']]
  };
  var I = {}; // address -> picture
  function load(src) {
    return new Promise(function (ok) {
      if (!src || I[src]) { ok(); return; }
      var i = new Image(); i.onload = function () { I[src] = i; ok(); }; i.onerror = function () { ok(); }; i.src = src;
    });
  }
  var fonts = null;
  function font(d) {
    if (!fonts) fonts = !window.FontFace || !document.fonts ? Promise.resolve() : Promise.all([['PPReklaam', d.fonts[0]], ['PPReklaamT', d.fonts[1]]].map(function (f) {
      return new FontFace(f[0], 'url(' + f[1] + ')').load().then(function (x) { document.fonts.add(x); }, function () {});
    }));
    return fonts;
  }
  function ready(d) { return Promise.all([font(d), load(d.logo), load(d.qr), load(d.foto)].concat(d.pics.map(function (p) { return load(p.src); }))); }
  function pal(d) {
    var b = d.brand === 'pappa' ? 1 : 0, h = P[d.puha];
    if (h) return h[b] || h[0];
    var c = C[b ? 'pappa' : 'peetri']; return c[d.varv] || c[b ? 'punane' : 'kollane'];
  }
  /* ---------- small things ---------- */
  function clamp(v) { return v < 0 ? 0 : v > 1 ? 1 : v; }
  function out(v) { return 1 - Math.pow(1 - clamp(v), 3); }
  function back(v) { v = clamp(v); return 1 + 2.9 * Math.pow(v - 1, 3) + 1.9 * Math.pow(v - 1, 2); }
  function width(x, s, f) { x.font = '100px ' + f; return x.measureText(s).width / 100 || 0.01; }
  function text(x, s, X, Y, px, f, col, al) { x.font = px + 'px ' + f; x.textAlign = al || 'left'; x.textBaseline = 'alphabetic'; x.fillStyle = col; x.fillText(s, X, Y); }
  function wrap(x, s, max, px, f) {
    x.font = px + 'px ' + f; var L = [];
    String(s || '').split('\n').forEach(function (par) {
      var l = ''; par.split(/\s+/).forEach(function (w) { if (!w) return; var n = l ? l + ' ' + w : w; if (l && x.measureText(n).width > max) { L.push(l); l = w; } else l = n; }); if (l) L.push(l);
    });
    return L;
  }
  /** Text of at most `rows` lines, made smaller until it fits: [size, lines]. */
  function small(x, s, max, px, rows, min) {
    for (var p = px; ; p *= 0.94) { var L = wrap(x, s, max, p, B), ok = L.length <= rows && L.every(function (l) { return x.measureText(l).width <= max; }); if (ok || p < min) return [p, L.slice(0, rows)]; }
  }
  /** The headline: 1-3 lines, every line as wide as the space, not higher than `cap`. */
  function head(x, d, w, cap, maxH) {
    var W = d.t.toUpperCase().split(/\s+/).filter(Boolean), best = null, n = W.length;
    if (!n) return { l: [], h: 0 };
    function put(rows) {
      var l = rows.map(function (s) { return { s: s, px: Math.min(w / width(x, s, H), cap / CAP) }; }), y = 0, area = 0;
      l.forEach(function (r, i) { if (i) y += w * 0.024 + (/[ÄÕÖÜŠŽ]/.test(r.s) ? r.px * 0.2 : 0); y += r.px * CAP; r.y = y; area += r.px * r.px * r.s.length; });
      var k = y > maxH ? maxH / y : 1; l.forEach(function (r) { r.px *= k; r.y *= k; });
      var o = { l: l, h: y * k, v: area * k * k }; if (!best || o.v > best.v) best = o;
    }
    if (d.t.indexOf('\n') > 0) { put(d.t.toUpperCase().split('\n').filter(Boolean).slice(0, 3)); return best; }
    put([W.join(' ')]);
    for (var i = 1; i < n; i++) { put([W.slice(0, i).join(' '), W.slice(i).join(' ')]); for (var j = i + 1; j < n; j++) put([W.slice(0, i).join(' '), W.slice(i, j).join(' '), W.slice(j).join(' ')]); }
    return best;
  }
  function star(x, X, Y, D, col, z) {
    if (z <= 0) return; x.save(); x.translate(X, Y); x.scale(z, z); x.rotate(-0.14 - (1 - z) * 0.8); x.beginPath();
    for (var i = 0; i < 168; i++) { var a = i / 168 * TAU, r = D * (0.465 + 0.032 * Math.cos(a * 14)); x.lineTo(r * Math.sin(a), -r * Math.cos(a)); }
    x.closePath(); x.fillStyle = col; x.fill();
  }
  /** Star with the price (and the usual price crossed out) or with one or two words. Leaves nothing drawn over its edge. */
  function burst(x, X, Y, D, col, ink, s, was, z) {
    if (!s) return; if (z === undefined) z = 1; if (z <= 0) return; star(x, X, Y, D, col, z);
    var L = s.length > 8 && s.indexOf(' ') > 0 ? wrap(x, s, D * 0.72, D * 0.2, H).slice(0, 2) : [s], m = Math.max.apply(null, L.map(function (l) { return width(x, l, H); }));
    var px = Math.min(D * 0.67 / m, D * (L.length > 1 ? 0.21 : 0.34)), top = -((L.length - 1) * px * 0.92) / 2 + px * CAP / 2 - (was ? D * 0.07 : 0);
    L.forEach(function (l, i) { text(x, l, 0, top + i * px * 0.92, px, H, ink, 'center'); });
    if (was) { var q = Math.min(D * 0.11, D * 0.55 / width(x, was, B)), y = top + q * 1.45, w = width(x, was, B) * q; text(x, was, 0, y, q, B, ink, 'center'); x.fillRect(-w / 2 - q * 0.1, y - q * 0.4, w + q * 0.2, q * 0.09); }
    x.restore();
  }
  function pizza(x, d, i, X, Y, D, r) {
    var p = d.pics[i % Math.max(1, d.pics.length)], im = p && I[p.src]; if (!im) return;
    x.save(); x.translate(X, Y); x.rotate(r || 0); var s = D / Math.max(im.naturalWidth, im.naturalHeight); x.drawImage(im, -im.naturalWidth * s / 2, -im.naturalHeight * s / 2, im.naturalWidth * s, im.naturalHeight * s); x.restore();
  }
  /** A photo that fills a box with round corners, cut around its middle. */
  function photo(x, im, X, Y, w, h, r) {
    x.save(); x.beginPath(); x.moveTo(X + r, Y); x.arcTo(X + w, Y, X + w, Y + h, r); x.arcTo(X + w, Y + h, X, Y + h, r); x.arcTo(X, Y + h, X, Y, r); x.arcTo(X, Y, X + w, Y, r); x.closePath(); x.clip();
    var s = Math.max(w / im.naturalWidth, h / im.naturalHeight), a = im.naturalWidth * s, b = im.naturalHeight * s; x.drawImage(im, X + (w - a) / 2, Y + (h - b) / 2, a, b); x.restore();
  }
  /** Slice from angle a to b (0 = up, clockwise), moved out by o and turned by tw. */
  function slice(x, d, i, X, Y, D, a, b, o, tw, r) {
    var m = (a + b) / 2; x.save(); x.translate(X + o * Math.sin(m), Y - o * Math.cos(m)); x.rotate(tw || 0); x.beginPath(); x.moveTo(0, 0); x.arc(0, 0, D * 0.56, a - TAU / 4, b - TAU / 4); x.closePath(); x.clip(); pizza(x, d, i, 0, 0, D, r); x.restore();
  }
  function logo(x, d, X, Y, w, white) { // X, Y = right lower corner
    var i = I[d.logo]; if (!i) return 0; var h = w * i.naturalHeight / i.naturalWidth;
    if (d.brand === 'pappa') { var r = w * 0.09; x.save(); x.beginPath(); x.moveTo(X - w + r, Y - h); x.arcTo(X, Y - h, X, Y, r); x.arcTo(X, Y, X - w, Y, r); x.arcTo(X - w, Y, X - w, Y - h, r); x.arcTo(X - w, Y - h, X, Y - h, r); x.closePath(); x.clip(); x.drawImage(i, X - w, Y - h, w, h); x.restore(); return h; }
    if (!white) { x.drawImage(i, X - w, Y - h, w, h); return h; }
    if (!d._w) { var c = document.createElement('canvas'); c.width = i.naturalWidth; c.height = i.naturalHeight; var y = c.getContext('2d'); y.drawImage(i, 0, 0); y.globalCompositeOperation = 'source-in'; y.fillStyle = '#fff'; y.fillRect(0, 0, c.width, c.height); d._w = c; }
    x.drawImage(d._w, X - w, Y - h, w, h); return h;
  }
  function dark(col) { var n = parseInt(col.slice(1).length === 3 ? col.slice(1).replace(/(.)/g, '$1$1') : col.slice(1), 16); return ((n >> 16) * 0.3 + (n >> 8 & 255) * 0.59 + (n & 255) * 0.11) < 150; }

  /* ---------- the pizzas ---------- */
  var HEAP = { 2: [[-0.36, -0.2], [0.36, 0.2]], 3: [[-0.42, -0.36], [0.42, -0.36], [0, 0.36]], 4: [[-0.46, -0.46], [0.46, -0.46], [-0.46, 0.46], [0.46, 0.46]], 5: [[-0.78, -0.4], [0, -0.4], [0.78, -0.4], [-0.4, 0.4], [0.4, 0.4]] };
  function heart(x, s) { x.beginPath(); x.moveTo(0, s * 0.46); x.bezierCurveTo(-s * 0.78, -s * 0.06, -s * 0.5, -s * 0.62, 0, -s * 0.27); x.bezierCurveTo(s * 0.5, -s * 0.62, s * 0.78, -s * 0.06, 0, s * 0.46); x.closePath(); }
  function bat(x, X, Y, s, r) {
    x.save(); x.translate(X, Y); x.rotate(r); x.scale(s, s); x.fillStyle = '#12081d'; x.beginPath(); x.moveTo(0, 0.12);
    x.quadraticCurveTo(-0.12, 0.02, -0.2, 0.14); x.quadraticCurveTo(-0.3, 0, -0.42, 0.1); x.quadraticCurveTo(-0.5, -0.12, -0.62, -0.2); x.quadraticCurveTo(-0.3, -0.24, -0.09, -0.08); x.lineTo(-0.07, -0.2); x.lineTo(-0.02, -0.13);
    x.lineTo(0.02, -0.13); x.lineTo(0.07, -0.2); x.lineTo(0.09, -0.08); x.quadraticCurveTo(0.3, -0.24, 0.62, -0.2); x.quadraticCurveTo(0.5, -0.12, 0.42, 0.1); x.quadraticCurveTo(0.3, 0, 0.2, 0.14); x.quadraticCurveTo(0.12, 0.02, 0, 0.12); x.closePath(); x.fill(); x.restore();
  }
  function ear(x, X, Y, w, h, r) { x.save(); x.translate(X, Y); x.rotate(r); x.fillStyle = '#fff'; egg(x, w, h); x.fillStyle = '#ffb9c4'; x.translate(0, h * 0.05); egg(x, w * 0.52, h * 0.74); x.restore(); }
  function egg(x, w, h) { x.beginPath(); x.moveTo(0, -h / 2); x.bezierCurveTo(w * 0.42, -h / 2, w * 0.5, -h * 0.05, w / 2, h * 0.12); x.bezierCurveTo(w * 0.5, h * 0.62, -w * 0.5, h * 0.62, -w / 2, h * 0.12); x.bezierCurveTo(-w * 0.5, -h * 0.05, -w * 0.42, -h / 2, 0, -h / 2); x.closePath(); x.fill(); }
  /** Behind everything. g = {W,H,u}: size and one unit (1/1080 of the short side). */
  function scene(x, d, c, g, base) {
    x.fillStyle = c[0]; x.fillRect(0, 0, g.W, g.H); var i, u = g.u;
    if (d.puha === 'sober') { x.fillStyle = 'rgba(255,255,255,.1)'; for (i = 0; i < 14; i++) { x.save(); x.translate((i * 0.7548777) % 1 * g.W, (i * 0.5698403) % 1 * g.H); x.rotate((i % 5 - 2) * 0.2); heart(x, (90 + i % 4 * 45) * u); x.fill(); x.restore(); } }
    if (d.puha === 'joulud') { x.fillStyle = 'rgba(255,255,255,.4)'; for (i = 0; i < 60; i++) { x.beginPath(); x.arc((i * 0.7548777) % 1 * g.W, (i * 0.5698403) % 1 * g.H, (4 + i % 4 * 3) * u, 0, TAU); x.fill(); } }
    if (d.puha === 'halloween') { x.fillStyle = 'rgba(255,255,255,.5)'; for (i = 0; i < 34; i++) { x.beginPath(); x.arc((i * 0.7548777) % 1 * g.W, (i * 0.5698403) % 1 * g.H * 0.8, (2 + i % 3 * 1.6) * u, 0, TAU); x.fill(); } }
    if (d.puha === 'lihavotted' || d.puha === 'jaan') { x.fillStyle = d.brand === 'pappa' ? '#a80d25' : '#00824a'; x.beginPath(); x.moveTo(0, base + 40 * u); x.quadraticCurveTo(g.W * 0.3, base - 90 * u, g.W * 0.62, base + 10 * u); x.quadraticCurveTo(g.W * 0.85, base + 70 * u, g.W, base - 20 * u); x.lineTo(g.W, g.H); x.lineTo(0, g.H); x.closePath(); x.fill(); }
  }
  /** All pizzas inside the box w x h around X, Y. k = 0…1 how far the parts have come together. */
  function show(x, d, X, Y, w, h, u, bleed, turn) {
    var n = d.pics.length, D = Math.min(w, h) * (bleed || 1), i;
    if (d.foto && I[d.foto]) { photo(x, I[d.foto], X - w * 0.485, Y - h / 2, w * 0.97, h, 34 * u); return Math.min(w, h); } // v20.45 (126): the owner's own photo
    if (!n) return D;
    if (n > 1 && h > w * 1.25 && d.kuju !== 'viilud' && !d.puha) { // v20.45: a tall stand, one above another
      D = Math.min(w * (n > 2 ? 0.72 : 0.94), h / (1 + (n - 1) * 0.8)); var gap = n > 1 ? Math.min(D * 1.02, (h - D) / (n - 1)) : 0, y0 = Y - gap * (n - 1) / 2;
      for (i = 0; i < n; i++) pizza(x, d, i, X + (n > 2 ? (i % 2 ? 1 : -1) * (w - D) / 2 : 0), y0 + i * gap, D, i * 0.6 + (turn || 0)); return D;
    }
    if (n === 1) {
      if (d.puha === 'sober') { D = Math.min(w / 1.12, h / 1.0); x.save(); x.translate(X, Y + D * 0.06); heart(x, D * 1.1); x.lineJoin = 'round'; x.lineWidth = D * 0.075; x.strokeStyle = '#c98842'; x.stroke(); x.lineWidth = D * 0.045; x.strokeStyle = '#e0a860'; x.stroke(); x.clip(); pizza(x, d, 0, 0, -D * 0.06, D * 1.36, turn); x.restore(); return D; }
      if (d.puha === 'lihavotted') { D = Math.min(w, h * 0.76); Y += h / 2 - D / 2; ear(x, X - D * 0.2, Y - D * 0.56, D * 0.2, D * 0.62, -0.16); ear(x, X + D * 0.2, Y - D * 0.56, D * 0.2, D * 0.62, 0.2); pizza(x, d, 0, X, Y, D, turn); return D; }
      if (d.puha === 'jaan') { D = Math.min(w, h) * 0.8; x.save(); x.translate(X, Y); x.fillStyle = d.brand === 'pappa' ? '#fff1e0' : '#fff3b0'; for (i = 0; i < 18; i++) { x.rotate(TAU / 18); x.beginPath(); x.moveTo(-D * 0.045, -D * 0.53); x.lineTo(D * 0.045, -D * 0.53); x.lineTo(0, -D * (i % 2 ? 0.63 : 0.7)); x.closePath(); x.fill(); } x.restore(); pizza(x, d, 0, X, Y, D, turn); return D; }
      if (d.puha === 'joulud') { D = Math.min(w, h * 0.86); Y += h * 0.07; x.strokeStyle = '#ffd76a'; x.lineWidth = 5 * u; x.beginPath(); x.moveTo(X, Y - D * 0.5); x.lineTo(X, Y - D * 0.5 - h * 0.14); x.stroke(); x.beginPath(); x.arc(X, Y - D * 0.565, D * 0.035, 0, TAU); x.lineWidth = 8 * u; x.stroke(); pizza(x, d, 0, X, Y, D, turn); x.fillStyle = '#ffd76a'; x.fillRect(X - D * 0.075, Y - D * 0.545, D * 0.15, D * 0.08); x.fillStyle = '#e0aa35'; for (i = 0; i < 4; i++) x.fillRect(X - D * 0.06 + i * D * 0.035, Y - D * 0.545, D * 0.012, D * 0.08); return D; }
      if (d.puha === 'halloween') { x.fillStyle = 'rgba(255,190,90,.16)'; x.beginPath(); x.arc(X, Y, D * 0.56, 0, TAU); x.fill(); pizza(x, d, 0, X, Y, D * 0.96, turn); bat(x, X - D * 0.42, Y - D * 0.3, D * 0.34, -0.12); bat(x, X + D * 0.4, Y - D * 0.06, D * 0.26, 0.16); bat(x, X - D * 0.3, Y + D * 0.33, D * 0.22, 0.1); return D; }
      if (d.kuju === 'viilud') { D *= 0.86; var o = [0.03, 0.13, 0.03, 0.07, 0.03, 0.11, 0.03, 0.03], tw = [0, 0.1, 0, -0.07, 0, -0.14, 0, 0]; for (i = 0; i < 8; i++) slice(x, d, 0, X, Y, D, i * TAU / 8 + 0.1, (i + 1) * TAU / 8 + 0.1, o[i] * D, tw[i], turn); return D; }
      pizza(x, d, 0, X, Y, D, (turn || 0) - 0.24); return D;
    }
    if (n === 2 && d.kuju !== 'viilud') { D = Math.min(w, h); slice(x, d, 0, X, Y, D * 0.98, Math.PI, TAU, D * 0.012, 0, turn); slice(x, d, 1, X, Y, D * 0.98, 0, Math.PI, D * 0.012, 0, 0.35); return D; }
    var P2 = HEAP[n], mx = 0, my = 0; P2.forEach(function (p) { mx = Math.max(mx, Math.abs(p[0])); my = Math.max(my, Math.abs(p[1])); });
    D = Math.min(w / (1 + 2 * mx), h / (1 + 2 * my)); P2.forEach(function (p, i) { pizza(x, d, i, X + p[0] * D, Y + p[1] * D, D, i * 0.6 + (turn || 0)); }); return D;
  }
  function lines(d) { // the small print: place, address and phone, or the site
    var o = []; if (d.place) o.push([d.place.name, d.place.addr, d.place.phone].filter(Boolean).join(' · ')); return o;
  }

  /* ---------- pictures ---------- */
  function draw(cv, d, fmt, scale) {
    var f = F[fmt] || F.post, k = scale || 1, W = Math.round(f[0] * k), Hh = Math.round(f[1] * k); if (cv.width !== W || cv.height !== Hh) { cv.width = W; cv.height = Hh; }
    var x = cv.getContext('2d'), c = pal(d), wide = W > Hh, u = (wide ? Hh : W) / 1080, m = 58 * u, big0 = fmt === 'a3' || fmt === 'stend' || fmt === 'banner', top = f[2] * (big0 ? u : k), bot = f[3] * (big0 ? u : k), hill = d.puha === 'lihavotted' || d.puha === 'jaan';
    var a3 = fmt === 'a3' || fmt === 'stend', stand = fmt === 'stend', L = lines(d), ink = c[3], t, y, i; x.imageSmoothingQuality = 'high';
    if (wide) {
      var cw = W * 0.44, hd = head(x, d, cw, 190 * u, 470 * u); scene(x, d, c, { W: W, H: Hh, u: u }, Hh - 200 * u);
      var X = W * 0.735, D = show(x, d, X, Hh / 2, W * 0.5, Hh * 0.94, u), low = Hh - bot;
      hd.l.forEach(function (l, i) { text(x, l.s, m * 1.4, top + l.y, l.px, H, i ? c[2] : c[1]); });
      y = low; t = small(x, [L[0] || ''].join(''), cw, 30 * u, 2, 18 * u); var foot = (t[1].length ? t[1].length * t[0] * 1.35 + 62 * u : 44 * u);
      logo(x, d, m * 1.4 + width(x, d.site, B) * 46 * u + 190 * u, low - (t[1].length ? t[1].length * t[0] * 1.35 : 0) + 8 * u, 150 * u, dark(hill ? '#00824a' : c[0]));
      text(x, d.site, m * 1.4, low - (t[1].length ? t[1].length * t[0] * 1.35 + 6 * u : 0), 46 * u, B, hill ? '#fff' : c[1]); t[1].forEach(function (l, i) { text(x, l, m * 1.4, low - (t[1].length - 1 - i) * t[0] * 1.35, t[0], B, ink); });
      y = top + hd.h + 66 * u; t = small(x, [d.d, d.when].filter(Boolean).join('\n'), cw, 42 * u, 4, 24 * u); var s0 = hill ? '#1e2332' : ink; if (d.brand === 'pappa' && hill) s0 = '#3b0d0a'; t[1].forEach(function (l, i) { text(x, l, m * 1.4, y + i * t[0] * 1.35, t[0], B, s0); });
      burst(x, X - W * 0.18, Hh * 0.78, 380 * u, c[4], c[5], d.hind, d.was); burst(x, X + W * 0.17, Hh * 0.2, 240 * u, c[6], c[7], d.silt); return cv;
    }
    if (fmt === 'reels') return tall(cv, x, d, c, W, Hh, u, hill);
    var w = W - 2 * m, qr = a3 && I[d.qr] ? 150 * u : 0, lw = (stand ? 230 : a3 ? 170 : 160) * u, li = I[d.logo], lh = li ? lw * li.naturalHeight / li.naturalWidth : 0, tw2 = w - lw - 30 * u - (qr ? qr + 24 * u : 0);
    var A = small(x, d.d, tw2, (stand ? 56 : 40) * u, stand ? 5 : 3, 22 * u), E = small(x, [d.when, L[0]].filter(Boolean).join('\n'), tw2, 28 * u, 4, 18 * u), bh = Math.max(lh, qr, (A[1].length ? A[1].length * A[0] * 1.28 + 12 * u : 0) + (E[1].length ? E[1].length * E[0] * 1.36 + 10 * u : 0) + 44 * u), b0 = Hh - bot - bh;
    var hh = head(x, d, w, (stand ? 300 : 230) * u, (stand ? 640 : fmt === 'post' ? 270 : 360) * u), p0 = top + hh.h + 34 * u, p1 = b0 - 30 * u;
    scene(x, d, c, { W: W, H: Hh, u: u }, b0 - 60 * u);
    var big = d.pics.length === 1 && !d.puha && d.kuju !== 'viilud' && !(d.foto && I[d.foto]), hgt = p1 - p0, bs = big ? (stand ? 1.34 : 1.02) : 0.93, bw = Math.min(W * bs, hgt), cy = p0 + hgt / 2, cx = W / 2 + (big && d.hind && bw < W * 0.9 ? 30 * u : 0);
    D = show(x, d, cx, cy, W * bs, hgt, u);
    hh.l.forEach(function (l, i) { text(x, l.s, m, top + l.y, l.px, H, i ? c[2] : c[1]); });
    burst(x, m + 150 * u, p1 - 145 * u, (a3 ? 400 : 370) * u, c[4], c[5], d.hind, d.was); burst(x, W - m - 95 * u, p0 + 125 * u, 250 * u, c[6], c[7], d.silt);
    var ih = d.brand === 'pappa' && !hill && c[0] === '#fff1e0' ? '#c8102e' : (hill ? '#fff' : c[1]); y = Hh - bot;
    text(x, d.site, m, y, 42 * u, B, ih); y -= 58 * u;
    for (i = E[1].length - 1; i >= 0; i--) { text(x, E[1][i], m, y, E[0], B, ink); y -= E[0] * 1.36; } if (E[1].length) y -= 8 * u;
    for (i = A[1].length - 1; i >= 0; i--) { text(x, A[1][i], m, y, A[0], B, ink); y -= A[0] * 1.28; }
    logo(x, d, W - m - (qr ? qr + 24 * u : 0), Hh - bot, lw, dark(hill ? '#00824a' : c[0]));
    if (qr) { x.fillStyle = '#fff'; x.fillRect(W - m - qr, Hh - bot - qr, qr, qr); x.imageSmoothingEnabled = false; x.drawImage(I[d.qr], W - m - qr, Hh - bot - qr, qr, qr); x.imageSmoothingEnabled = true; }
    return cv;
  }

  /** v20.96: one upright picture for TikTok and the cover of a Reel: words on top, the pizza runs down under the buttons of the app. */
  function tall(cv, x, d, c, W, Hh, u, hill) {
    var m = 70 * u, w = W - m - RS * u, y = F.reels[2] * u, end = Hh - F.reels[3] * u, ink = hill ? (d.brand === 'pappa' ? '#3b0d0a' : '#1e2332') : c[3], hh = head(x, d, w, 200 * u, 310 * u);
    var A = small(x, d.d, w, 40 * u, 2, 24 * u), E = small(x, [d.when, lines(d)[0]].filter(Boolean).join('\n'), w, 30 * u, 3, 20 * u), li = I[d.logo], lw = 130 * u, lh = li ? lw * li.naturalHeight / li.naturalWidth : 0;
    var ty = y + hh.h + 26 * u, row = Math.max(lh, 48 * u), p0 = ty + A[1].length * A[0] * 1.28 + E[1].length * E[0] * 1.36 + 14 * u + row + 24 * u, one = d.pics.length === 1 && !d.puha && d.kuju !== 'viilud' && !(d.foto && I[d.foto]);
    scene(x, d, c, { W: W, H: Hh, u: u }, Hh - 420 * u);
    if (one) { var D = Math.max(W * 1.04, Math.min(W * 1.2, Hh - p0 - 60 * u)); show(x, d, W / 2, p0 + D / 2, D, D, u); } else show(x, d, W / 2, (p0 + Hh - 150 * u) / 2, W * 0.95, Hh - 150 * u - p0, u);
    hh.l.forEach(function (l, i) { text(x, l.s, m, y + l.y, l.px, H, i ? c[2] : c[1]); });
    A[1].forEach(function (l) { ty += A[0] * 1.28; text(x, l, m, ty, A[0], B, ink); }); E[1].forEach(function (l) { ty += E[0] * 1.36; text(x, l, m, ty, E[0], B, ink); });
    ty += 14 * u + row; logo(x, d, m + lw, ty - (row - lh) / 2, lw, dark(c[0])); text(x, d.site, m + (lh ? lw + 24 * u : 0), ty - row / 2 + 15 * u, 44 * u, B, c[1]);
    var S = Math.max(230 * u, Math.min(370 * u, end - p0)); burst(x, m + S / 2, end - S / 2, S, c[4], c[5], d.hind, d.was); S = Math.min(S, 240 * u); burst(x, W - RS * u - S / 2, end - S / 2, S, c[6], c[7], d.silt); return cv;
  }

  /* ---------- video: SEC seconds, 120 beats a minute, every cut on a beat ---------- */
  function film(cv, d, t, fmt, scale) {
    var f = F[fmt] || F.story, k = scale || 1, W = Math.round(f[0] * k), Hh = Math.round(f[1] * k); if (cv.width !== W || cv.height !== Hh) { cv.width = W; cv.height = Hh; }
    var x = cv.getContext('2d'), wide = W > Hh, u = (wide ? Hh : W) / 1080, c = pal(d), m = (wide ? 90 : 64) * u, n = d.pics.length, pp = d.brand === 'pappa', own = pal({ brand: d.brand, varv: d.varv });
    var rl = fmt === 'reels', top = (rl ? F.reels[2] : fmt === 'story' ? 220 : 110) * u, end = Hh - F.reels[3] * u, cw = wide ? W * 0.4 : W - m - (rl ? RS * u : m), X = wide ? W * 0.72 : W / 2, Y = wide ? Hh / 2 : (fmt === 'story' || rl ? 1140 : 1160) * u, D = (wide ? 960 : 930) * u, set = pp ? [C.pappa.punane, C.pappa.hele, C.pappa.tume] : [C.peetri.roheline, C.peetri.kollane, C.peetri.punane];
    t = Math.max(0, Math.min(SEC - 0.001, t)); x.imageSmoothingQuality = 'high';
    function hit(s, y, px, col, q, font) { if (q < 0 || !s) return; var z = 1 + 0.28 * (1 - out(q / 0.16)); x.save(); x.translate(m, y); x.scale(z, z); text(x, s, 0, 0, px, font || H, col); x.restore(); }
    function big(str, q, a, b, cap) { var h = head(x, { t: str }, cw, (cap || (wide ? 170 : 190)) * u, (wide ? 560 : rl ? 330 : 400) * u), y = wide ? Hh / 2 - h.h / 2 : top; h.l.forEach(function (l, i) { hit(l.s, y + l.y, l.px, i ? b : a, q - i * 0.25); }); return y + h.h; }
    function box(q, r) { x.fillStyle = r; x.fillRect(0, 0, W, Hh); }
    var q, e, i, y;
    if (d.puha && t < 4) { // the holiday picture grows in and stays
      e = out(t / 0.7); scene(x, d, c, { W: W, H: Hh, u: u }, wide ? Hh - 200 * u : Hh - (fmt === 'story' || rl ? 420 : 300) * u); x.save(); x.translate(X, Y + (1 - e) * 500 * u); x.scale(0.6 + 0.4 * e, 0.6 + 0.4 * e); show(x, d, 0, 0, wide ? W * 0.5 : W * 0.92, wide ? Hh * 0.9 : D, u, 1, t * 0.03); x.restore(); big(d.t, t + 0.2, c[1], c[2]); return;
    }
    if (t < 2) { box(0, own[0]); e = out(t / 1.1); pizza(x, d, 0, X, Y + (1 - e) * 600 * u, D, -2.6 * (1 - e) + t * 0.05); big(d.t, t + 0.2, own[1], own[2]); return; }
    if (t < 4) { q = t - 2; box(0, set[0][0] === own[0] ? set[2][0] : set[0][0]); var ord = [1, 4, 6, 2, 7, 3, 0, 5], cc = set[0][0] === own[0] ? set[2] : set[0];
      for (i = 0; i < 8; i++) { var s = (q - ord.indexOf(i) * 0.25 + 0.04) / 0.42, o = s > 0 ? Math.pow(clamp(s), 2.4) * 1.6 * Math.max(W, Hh) + out(s * 3) * 34 * u : 0; if (s < 1.05) slice(x, d, 0, X, Y, D, i * TAU / 8, (i + 1) * TAU / 8, o, s > 0 ? clamp(s) * clamp(s) * (i % 2 ? 1.3 : -1.3) : 0, 0.1); }
      big('Kõik tahavad!', q + 0.2, cc[1], cc[2]); return; }
    if (t < 7) { var each = 3 / n; q = t - 4; i = Math.min(n - 1, Math.floor(q / each)); q -= i * each; e = out(q / 0.34); var a = set[(i + 1) % 3]; if (n === 1 && a[0] === own[0]) a = set[2]; box(0, a[0]); var far = W + D * 0.6 - X;
      if (i && q < 0.34) pizza(x, d, i - 1, X - e * (wide ? W : far + D * 0.2), Y, D, -e * 2.4); pizza(x, d, i, X + (1 - e) * far, Y, D, (1 - e) * 2.4 + q * 0.08); y = big(d.pics[i].n, q - 0.06, a[1], a[1]);
      if (n === 1 && d.silt) burst(x, wide ? X + D * 0.36 : W - (rl ? 290 : 210) * u, wide ? Hh * 0.8 : rl ? end - 150 * u : Y + D * 0.42, 300 * u, a[6] === a[0] ? a[4] : a[6], a[6] === a[0] ? a[5] : a[7], d.silt, '', back((q - 0.5) / 0.28)); return; }
    if (t < 10) { q = t - 7; box(0, own[0]); e = out(q / 0.35); var ti = d.puha ? (n === 1 ? d.pics[0].n : 'Kõik head') : d.t, tt = small(x, [d.d, d.when].filter(Boolean).join('\n'), cw, 44 * u, 3, 26 * u), D2 = D, Y2 = Y;
      if (!wide) { var y0 = top + head(x, { t: ti }, cw, 190 * u, (rl ? 330 : 400) * u).h + (40 + tt[1].length * 62) * u, y1 = Hh - (fmt === 'story' ? 330 : 120) * u; D2 = Math.min(D, y1 - y0); Y2 = Math.max(Math.min(Y, y1 - D2 / 2), y0 + D2 / 2); }
      x.save(); x.translate(X, Y2); x.scale(1.5 - 0.5 * e, 1.5 - 0.5 * e); x.globalAlpha = clamp(q / 0.08); show(x, { pics: d.pics, kuju: d.kuju, brand: d.brand, foto: d.foto }, 0, 0, wide ? W * 0.5 : W * 0.94, D2, u, 1, q * 0.03); x.restore();
      y = big(ti, q + 0.2, own[1], own[2]); tt[1].forEach(function (l, i) { hit(l, y + (70 + i * 1.32 * tt[0] / u) * u, tt[0], own[3], q - 0.75, B); });
      burst(x, wide ? X - W * 0.19 : W - (rl ? RS + 190 : 270) * u, wide ? Hh * 0.8 : rl ? end - 190 * u : Math.min(Y2 + D2 * 0.42, Hh - (fmt === 'story' ? 420 : 300) * u), (rl ? 380 : 460) * u * (wide ? 0.86 : 1), own[4], own[5], d.hind, d.was, back((q - 0.5) / 0.28)); return; }
    q = t - 10; box(0, pp ? '#c8102e' : '#00824a'); e = out(q / 0.4); var cl = I[d.logo], lw2 = (pp ? 420 : 640) * u, lh2 = cl ? lw2 * cl.naturalHeight / cl.naturalWidth : 0, my = Hh * (rl ? 0.33 : 0.4);
    x.save(); x.translate(W / 2, my); x.scale(0.8 + 0.2 * e, 0.8 + 0.2 * e); x.globalAlpha = e; logo(x, d, lw2 / 2, lh2 / 2, lw2, true); x.restore(); y = my + lh2 / 2 + 120 * u;
    if (q > 0.5) { x.globalAlpha = out((q - 0.5) / 0.3); text(x, d.site, W / 2, y, 92 * u, B, pp ? '#fff' : '#ffd400', 'center'); if (d.place) { var z = small(x, [d.place.name, d.place.addr, d.place.phone].filter(Boolean).join('\n'), W - 2 * (rl ? RS * u : m), 48 * u, 3, 26 * u); z[1].forEach(function (l, i) { text(x, l, W / 2, y + (90 * u + i * z[0] * 1.35), z[0], B, '#fff', 'center'); }); } x.globalAlpha = 1; }
  }
  window.PPReklaam = { SEC: SEC, F: F, C: C, ready: ready, draw: draw, film: film,
    T: { H: H, B: B, I: I, pal: pal, text: text, small: small, head: head, pizza: pizza, logo: logo, dark: dark, photo: photo, load: load, font: font, width: width } }; // v20.45: os-pildid-v204500.js draws with the same parts
})();
