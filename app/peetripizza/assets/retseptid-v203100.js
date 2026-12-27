/* Peetri Pizza v20.31 — recipes on the kitchen (owner 25.12, items 25 and 26 of the six packs).
 * 25 A tap on the name of a pizza on a card opens its recipe with the grams of the ordered size. The card itself looks the same.
 *    Only when the recipe has grams or steps in Robinsoni OS; without them a tap marks the pizza made, as before (million-v1956.js).
 *    The number, the size chip and the rest of the line keep marking the pizza made.
 * 26 ☰ → Retseptid: all recipes as pictures, a tap opens one. No search. v20.70.1: only the pizzas on the menu of this pizzeria.
 * v20.76 (272): «Sarnased pitsad» under a recipe → two pizzas side by side, what only one of them has is coloured.
 * Loaded before million-v1956.js: both listen on window in capture, this one must be first. Reads api/retseptid-v203100.php only. */
(function(){
 'use strict';
 if(window.PP203100)return;
 const URL_='api/retseptid-v203100.php',AGE=10*60e3;
 let data=null,at=0,busy=null,box=null,back=null,fromGrid=false,cur=null;
 const key=s=>String(s||'').toLowerCase().replace(/\s+/g,' ').trim().replace(/ (?:pizza|pitsa)$/,'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 function load(){
  if(busy)return busy;
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  busy=fetch(URL_,{credentials:'same-origin',cache:'no-store',signal:c.signal}).then(r=>r.ok?r.json():null).then(j=>{if(j&&j.ok&&Array.isArray(j.list)){data=j;at=Date.now();}return data;}).catch(()=>data).finally(()=>{clearTimeout(t);busy=null;});
  return busy;
 }
 const fresh=()=>{if(Date.now()-at>AGE&&!document.hidden)load();};
 const find=name=>data&&data.list.find(r=>r.f&&key(r.n)===key(name))||null;

 function close(){if(!box)return;box.hidden=true;box.replaceChildren();document.documentElement.classList.remove('pp203100-open');const b=back;back=null;fromGrid=false;if(b&&b.isConnected)b.focus({preventScroll:true});}
 function shell(title){
  if(!box){box=el('div');box.id='pp203100';box.hidden=true;box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');document.body.append(box);}
  const p=el('div','pp203100-panel'),h=el('header'),t=el('h2','',title),x=el('button','pp203100-x','Sulge');x.type='button';x.dataset.pp203100='close';
  if(fromGrid&&title!=='Retseptid'){const b=el('button','pp203100-back','‹ Kõik retseptid');b.type='button';b.dataset.pp203100='grid';h.append(b);}
  if(cur&&title==='Mis vahe on?'){const b=el('button','pp203100-back','‹ '+cur.r.n);b.type='button';b.dataset.pp203100='cur';h.querySelector('.pp203100-back')?.remove();h.append(b);}
  h.append(t,x);p.append(h);box.setAttribute('aria-label',title);box.replaceChildren(p);box.hidden=false;document.documentElement.classList.add('pp203100-open');x.focus({preventScroll:true});return p;
 }
 /* v20.32 (40): the order inside the table. «− sibul» → that row is crossed out; «+ 2x pepperoni» → a new row with the grams of the extra portion × 2
    (Robinsoni OS → Grammid → Lisandid). What does not match a row stays only in the yellow line above, so nothing is ever lost. */
 function orderRows(r,changes){
  const off=new Set(),plus=[];
  for(const m of changes){
   if(m[0]==='−'){const k=key(m.slice(1)),x=r.r.find(x=>key(x[0])===k);if(x)off.add(x);continue;}
   const a=/^\+\s*(?:(\d{1,2})\s*[x×]\s*)?(.+)$/i.exec(m);if(!a)continue;
   const q=+(a[1]||1),g=(data.extra||{})[key(a[2])]||[];
   plus.push(['+ '+(q>1?q+'x ':'')+a[2],data.sizes.map((s,i)=>{const v=g[i]||'';if(q===1||!v)return v;return /^\d+(?:[.,]\d+)?$/.test(v)?String(Math.round(parseFloat(v.replace(',','.'))*q*10)/10).replace('.',','):q+' × '+v;})]);
  }
  return {off,plus};
 }
 /* size = 'SÕ', 'Pere P' …; '' = not one of the recipe columns (gluten-free, whole grain), then all sizes are shown */
 function recipe(r,size,changes){
  cur={r,size,changes};const p=shell(r.n),b=el('div','pp203100-body');p.append(b);
  if(r.p){const i=el('img','pp203100-pic');i.src=r.p;i.alt='';i.width=i.height=160;b.append(i);}
  const main=el('div','pp203100-main');b.append(main);
  if(changes&&changes.length){const c=el('p','pp203100-mods');c.append(el('b','','Selles tellimuses:'));for(const m of changes)c.append(el('span',m[0]==='−'?'minus':'',m));main.append(c);}
  const used=data.sizes.map((s,i)=>i).filter(i=>r.r.some(x=>x[1][i]!==''));
  const one=data.sizes.indexOf(size),cols=one>=0&&used.includes(one)?[one]:used;
  if(one>=0&&used.length&&!used.includes(one))main.append(el('p','pp203100-note','Suuruse '+size+' grammid puuduvad.'));
  if(r.r.length){
   const t=el('table',cols.length===1?'one':''),hr=el('tr');hr.append(el('th'));for(const i of cols)hr.append(el('th','',data.sizes[i]));
   if(cols.length){const th=el('thead');th.append(hr);t.append(th);}
   const ch=orderRows(r,changes||[]);
   const tb=el('tbody');for(const x of r.r.concat(ch.plus)){const off=ch.off.has(x),tr=el('tr',off?'pp203200-off':ch.plus.includes(x)?'pp203200-plus':'');const n=el('th','',off?'':x[0]);n.scope='row';if(off)n.append(el('b','','ilma '),el('s','',x[0]));tr.append(n);for(const i of cols){const v=off?'':x[1][i]||'';tr.append(el('td','',off?'':v===''?'–':/^[\d.,]+$/.test(v)&&cols.length===1?v+' g':v));}tb.append(tr);}
   t.append(tb);main.append(t);if(cols.length>1)main.append(el('p','pp203100-note pp203100-g','Kogused grammides.'));
  }
  if(!r.f)main.append(el('p','pp203100-note','Grammid on veel lisamata.'));
  if(r.b){const o=el('p','pp203100-oven');o.append(el('b','','Ahi'),document.createTextNode(' '+r.b));main.append(o);}
  if(r.s.length){const o=el('ol');for(const s of r.s)o.append(el('li','',s));main.append(o);}
  if(r.a){const u=el('ul','pp203100-al');if(!r.a.length)u.append(el('li','','Allergeene pole'));for(const a of r.a){const l=el('li'),s=document.createElementNS('http://www.w3.org/2000/svg','svg');s.setAttribute('viewBox','0 0 24 24');s.setAttribute('aria-hidden','true');s.innerHTML=a[1];l.append(s,el('span','',a[0]));u.append(l);}main.append(u);if((changes||[]).some(m=>m[0]==='+'||m[0]==='⇄'))main.append(el('p','pp203100-note pp203100-g','Lisandite allergeene see ei näita.'));}
  const like=similar(r);if(like.length){const w=el('div','pp206700-like');w.append(el('h3','','Sarnased pitsad'));for(const o of like){const k=el('button');k.type='button';k.dataset.pp203100='vs'+data.list.indexOf(o);if(o.p){const i=el('img');i.src=o.p;i.alt='';i.width=i.height=52;k.append(i);}k.append(el('span','',o.n));w.append(k);}main.append(w);}
 }
 /* v20.76 (272) */
 const parts=r=>new Map(r.r.filter(x=>!/^(?:taigen|tainas)$/i.test(x[0].trim())).map(x=>[key(x[0]),x]));
 /* Up to three pizzas of this pizzeria that are easy to mix up: at least two common ingredients and at least half of all of them common. */
 function similar(r){
  const a=parts(r);if(a.size<3)return [];
  return data.list.filter(o=>o!==r&&o.m!==0&&key(o.n)!==key(r.n)).map(o=>{const b=parts(o),n=[...a.keys()].filter(k=>b.has(k)).length;return {o,n,s:n/(a.size+b.size-n)};})
   .filter(x=>x.n>1&&x.s>=.5&&x.o.r.length>2).sort((x,y)=>y.s-x.s).slice(0,3).map(x=>x.o);
 }
 function versus(o){
  const {r,size}=cur,a=parts(r),b=parts(o),p=shell('Mis vahe on?'),w=el('div','pp206700');p.append(w);
  const only=(x,y)=>[...x].filter(([k])=>!y.has(k)).map(([,v])=>v[0]),A=only(a,b),B=only(b,a),both=[...a].filter(([k])=>b.has(k));
  const col=(q,L,c)=>{const d=el('section',c);if(q.p){const i=el('img');i.src=q.p;i.alt='';i.width=i.height=150;d.append(i);}d.append(el('h3','',q.n));if(A.length||B.length){d.append(el('p','','Ainult siin'));const u=el('ul');for(const n of L)u.append(el('li','',n));if(!L.length)u.append(el('li','none','Midagi lisaks pole'));d.append(u);}return d;};
  const two=el('div','pp206700-two');two.append(col(r,A,'a'),col(o,B,'b'));w.append(two);
  if(!A.length&&!B.length)w.append(el('p','pp206700-same','Koostisosad on samad.'));
  // Grams only for the size of the order: from the picture list no size is known, and a guess would mislead.
  const s=data.sizes.indexOf(size),diff=s<0?[]:both.filter(([k,x])=>x[1][s]&&b.get(k)[1][s]&&x[1][s]!==b.get(k)[1][s]);
  if(diff.length){const g=v=>/^[\d.,]+$/.test(v)?v+' g':v,t=el('table'),tb=el('tbody');w.append(el('h4','','Mõlemas, aga kogus on erinev · '+size));for(const [k,x] of diff){const tr=el('tr'),n=el('th','',x[0]);n.scope='row';tr.append(n,el('td','a',g(x[1][s])),el('td','b',g(b.get(k)[1][s])));tb.append(tr);}t.append(tb);w.append(t);}
  const same=both.filter(e=>!diff.includes(e)).map(([,x])=>x[0]);if(same.length)w.append(el('h4','','Mõlemas'),el('p','',same.join(', ')));
 }
 function draw(p){
  p.querySelectorAll('.pp203100-note,.pp203100-grid').forEach(e=>e.remove());
  if(!data||!data.list.some(r=>r.m!==0)){p.append(el('p','pp203100-note',data?'Retsepte veel pole. Need lisatakse Robinsoni OS-is.':'Retsepte ei saanud laadida. Proovi uuesti.'));return;}
  const g=el('div','pp203100-grid');
  data.list.forEach((r,i)=>{if(r.m===0)return;const b=el('button');b.type='button';b.dataset.pp203100=String(i);
   if(r.p){const m=el('img');m.src=r.p;m.alt='';m.loading='lazy';m.width=m.height=120;b.append(m);}else b.append(el('i'));
   b.append(el('span','',r.n));if(!r.f)b.append(el('small','','grammid lisamata'));g.append(b);});
  p.append(g);
 }
 async function grid(){
  fromGrid=true;const p=shell('Retseptid');if(!data)p.append(el('p','pp203100-note','Laadin…'));else draw(p);
  if(!data||Date.now()-at>60e3){await load();if(p.isConnected)draw(p);}
 }
 /* The chips of the card with their signs: on the card «+» and «−» are drawn by CSS, here they are text («− sibul» must never read «sibul»). */
 function mods(line){
  return [...line.querySelectorAll('.pp177-mods .pp177-mod,.pp177-extras:not([hidden]) em')].map(m=>{
   const t=(m.children.length?[...m.childNodes].map(n=>n.textContent.trim()).filter(Boolean).join(' '):m.textContent).trim();
   return t&&(m.classList.contains('pp1728-minus')&&!/^[−-]/.test(t)?'− '+t:m.classList.contains('pp1728-plus')&&!/^\+/.test(t)?'+ '+t:t);}).filter(Boolean);
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  if(box&&!box.hidden&&box.contains(t)){
   const b=t.closest('[data-pp203100]');if(b){const v=b.dataset.pp203100;if(v==='close')close();else if(v==='grid'){cur=null;grid();}else if(v==='cur')recipe(cur.r,cur.size,cur.changes);else if(v.startsWith('vs'))versus(data.list[+v.slice(2)]);else recipe(data.list[+v],'',[]);}
   else if(t===box)close();
   e.stopPropagation();return;
  }
  const nav=t.closest('#pp203100-nav');if(nav){e.preventDefault();document.getElementById('closeDrawer')?.click();back=document.getElementById('menuBtn');grid();return;}
  const name=t.closest('#ordersPage .ordercard .product-line .pp177-name');if(!name)return;
  const line=name.closest('.product-line'),r=line.querySelector('.pp1876-code')?null:find(name.textContent);if(!r)return;
  e.preventDefault();e.stopImmediatePropagation();back=null;fromGrid=false;
  const code=line.querySelector('.pp177-code'),gf=code&&code.dataset.dough==='G',size=code&&!gf?(code.querySelector('b')?.textContent||'').trim():'';
  recipe(r,size,mods(line));
 },true);
 window.addEventListener('keydown',e=>{if(e.key==='Escape'&&box&&!box.hidden){e.stopPropagation();close();}},true);
 // The menu row is added here, not in dashboard.php: older layers count the rows of ☰ to give them icons (peetri-v162.js).
 const svg=d=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+d+'</svg>';
 function menu(){
  const p=document.querySelector('#drawer nav [data-page="products"]');if(!p||document.getElementById('pp203100-nav'))return;
  const ic=p.querySelector('.pp162-nav-icon');if(ic)ic.innerHTML=svg('<path d="M12 21 3.5 6.5C8.5 4 15.5 4 20.5 6.5z"/><circle cx="10" cy="10" r="1.2"/><circle cx="14" cy="11" r="1.2"/><circle cx="12" cy="15" r="1.2"/>'); // the same slice of pizza as «Tooted» in Robinsoni OS
  const b=el('button','navitem'),s=el('span','pp162-nav-icon');b.type='button';b.id='pp203100-nav';s.setAttribute('aria-hidden','true');s.innerHTML=svg('<path d="M6 3h10l3 3v15H6z"/><path d="M9 9h7M9 13h7M9 17h4"/>');
  b.append(s,' Retseptid');p.after(b);
 }
 if(document.readyState==='complete')menu();else window.addEventListener('load',menu,{once:true});
 document.addEventListener('visibilitychange',fresh);setInterval(fresh,60e3);
 setTimeout(load,1500);
 window.PP203100={load,close};
})();
