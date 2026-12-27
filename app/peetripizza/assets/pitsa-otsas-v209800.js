/* Peetri Pizza v20.98 — owner 27.12 «Напитки уходят с сайта а пиццы нет когда меняю в товарах», picked «Подсказка и письмо».
 * The site has no switch for one pizza. It leaves the menu of the pizzeria when one of its toppings is off, so Tooted says it:
 * 1. The first tap on a pizza: «Puuduta uuesti → OTSAS · ainult tahvlis».
 * 2. On an Otsas pizza «Kuidas kodulehelt ära võtta?» → a window with the toppings that take it off and which pizzas go with it.
 *    A topping that would take more than 5 other pizzas is never offered (Juust, Kaste). «Näita» only opens that topping in Tooted:
 *    switching it off stays the two taps of the worker, sent by site-v1884.js under the switch `otsas` as before.
 * 3. The label of the tile (otsas-v19350.js) says when the pizza is already gone from the site.
 * Reads api/pitsa-otsas-v209800.php only while Tooted is open. Sends nothing. No blinking. */
(function(){
 'use strict';
 if(window.PP209800)return;
 const AGE=10*60e3,MAX=5,SHOW=3;
 let menu=null,seen=0,at=0,busy=false,box=null,back=null;
 const key=s=>String(s||'').toLowerCase().replace(/\s+/g,' ').trim().replace(/ (?:pizza|pitsa)$/,'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:[]}catch(_){return []}};
 const isPizza=p=>!!p&&(p.category==='Pitsad'||p.category==='Fit Lap');
 const siteOn=()=>!!(window.PP1884&&window.PP1884.state&&window.PP1884.state.otsasOn);
 const open=()=>{const l=document.getElementById('productList');return !!l&&l.getClientRects().length>0;};

 async function load(){
  if(busy||Date.now()-at<(menu?AGE:60e3))return;busy=true;at=Date.now();
  const c=new AbortController(),t=setTimeout(()=>c.abort(),20000);
  try{const r=await fetch('api/pitsa-otsas-v209800.php',{credentials:'same-origin',cache:'no-store',signal:c.signal,headers:{Accept:'application/json'}});
   const j=await r.json();if(r.ok&&j&&j.ok&&Array.isArray(j.pizzas)){menu=j.pizzas;seen=j.at*1000;}}
  catch(_){}finally{clearTimeout(t);busy=false;}
 }
 /* a topping of the menu → [name in Tooted, {type,id,missing}] or null when this kitchen cannot switch it */
 function inTooted(t){
  const m=window.PP1839&&window.PP1839.siteIds;if(!(m instanceof Map))return null;
  for(const [n,s] of m)if(s.type==='topping'&&(t[0]?s.id===t[0]:key(n)===key(t[1])))return [n,s];
  return null;
 }
 const find=p=>menu&&menu.find(x=>key(x.n)===key(p.name))||null;
 const same=(a,b)=>a[0]&&b[0]?a[0]===b[0]:key(a[1])===key(b[1]);

 /* what the label of an Otsas pizza says; '' = the usual «Ainult tahvlis · klient saab tellida» */
 function label(p){
  if(!isPizza(p)||!menu)return '';
  const x=find(p);
  if(!x)return 'Kodulehe menüüs seda pole (seis '+new Date(seen).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'})+')';
  for(const t of x.t){const s=inTooted(t);if(s&&s[1].missing)return 'Kodulehelt läinud: '+s[0]+' on otsas';}
  return '';
 }
 /* [[name in Tooted, [other pizzas that go too]]…], the fewest others first */
 function ways(p){
  const x=find(p);if(!x)return [];const o=[];
  for(const t of x.t){const s=inTooted(t);if(!s||s[1].missing)continue;
   const others=menu.filter(y=>y!==x&&y.t.some(z=>same(z,t))).map(y=>y.n);
   if(others.length<=MAX)o.push([s[0],others]);}
  return o.sort((a,b)=>a[1].length-b[1].length).slice(0,SHOW);
 }

 function close(){if(!box||box.hidden)return;box.hidden=true;box.replaceChildren();document.documentElement.classList.remove('pp209800-open');const b=back;back=null;if(b&&b.isConnected)b.focus({preventScroll:true});}
 function show(p){
  if(!box){box=el('div');box.id='pp209800';box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');document.body.append(box);}
  const w=ways(p),panel=el('div','pp209800-panel'),h=el('header'),x=el('button','pp209800-x','Sulge');x.type='button';
  h.append(el('h2','',p.name),x);panel.append(h);
  const b=el('div','pp209800-body');panel.append(b);
  if(w.length){
   b.append(el('p','','Pitsal endal kodulehel lülitit pole. Pitsa kaob sealt, kui üks tema lisand on otsas:'));
   const u=el('ul');
   for(const [n,others] of w){const li=el('li'),d=el('div');d.append(el('b','',n),el('span','',others.length?'Kaovad ka: '+others.join(', '):'Teisi pitsasid ei kao'));
    const g=el('button','','Näita');g.type='button';g.dataset.pp209800=n;g.setAttribute('aria-label','Näita: '+n);li.append(d,g);u.append(li);}
   b.append(u,el('p','pp209800-note','Seda lisandit ei saa klient siis ka teistele pitsadele lisada. Tagasi: märgi lisand jälle „Saadaval”.'));
  }else{
   b.append(el('p','','Seda pitsat siit kodulehelt ära võtta ei saa. Pitsal endal lülitit pole ja tema lisandid on paljudes teistes pitsades: need kaoksid ka.'),
    el('p','pp209800-note','Klient saab seda edasi tellida. Kui tellimus tuleb, helista kliendile.'));
  }
  box.setAttribute('aria-label',p.name);box.replaceChildren(panel);box.hidden=false;document.documentElement.classList.add('pp209800-open');x.focus({preventScroll:true});
 }
 /* open the topping in Tooted; nothing is switched here */
 function go(name){
  const p=list().find(q=>q&&q.name===name&&!isPizza(q));close();if(!p)return;
  try{if(typeof productStatus!=='undefined')productStatus='Kõik';}catch(_){}
  const tab=[...document.querySelectorAll('#pp137-category-tabs [data-category]')].find(b=>b.dataset.category===p.category);if(tab)tab.click();
  try{productCategory=p.category;renderAux();}catch(_){}
  setTimeout(()=>{const c=document.querySelector('#productList .pp140-card[data-product-card="'+list().indexOf(p)+'"]');if(!c)return;
   c.scrollIntoView({block:'center'});c.classList.add('pp209800-here');setTimeout(()=>c.classList.remove('pp209800-here'),6000);},150);
 }

 function tick(){
  if(!open())return;load();
  const l=list(),on=siteOn();
  for(const card of document.querySelectorAll('#productList .pp140-card')){
   const p=l[Number(card.dataset.productCard)],want=on&&!!menu&&isPizza(p)&&!p.available&&!!find(p)&&!label(p);
   let b=card.querySelector('.pp209800-how');
   if(!want){if(b)b.remove();continue;}
   if(!b){b=el('button','pp209800-how','Kuidas kodulehelt ära võtta?');b.type='button';(card.querySelector('.pp140-card-details')||card).append(b);}
  }
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  const how=t.closest('.pp209800-how');
  if(how){e.preventDefault();e.stopPropagation();window.PP1723?.disarm();const p=list()[Number(how.closest('.pp140-card')?.dataset.productCard)];if(p){back=how;show(p);}return;}
  if(box&&!box.hidden&&t.closest('#pp209800')){
   e.preventDefault();e.stopPropagation();
   const g=t.closest('[data-pp209800]');if(g)go(g.dataset.pp209800);else if(t===box||t.closest('.pp209800-x'))close();
   return;
  }
  const card=t.closest('#productList .pp140-card');if(!card)return;
  setTimeout(()=>{const h=card.querySelector('.pp1723-hint'),p=list()[Number(card.dataset.productCard)];
   if(h&&!h.dataset.pp209800&&isPizza(p)&&p.available){h.dataset.pp209800='1';h.textContent+=' · ainult tahvlis';}
   tick();},0);
 },true);
 window.addEventListener('keydown',e=>{if(e.key==='Escape'&&box&&!box.hidden){e.preventDefault();close();}},true);
 function start(){
  const l=document.getElementById('productList');if(l)new MutationObserver(tick).observe(l,{childList:true});
  setInterval(()=>{if(!document.hidden)tick();},2000);tick();
 }
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP209800={label,ways,tick};
})();
