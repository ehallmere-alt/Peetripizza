/* Peetri Pizza v18.39/18.41 — Toodete saadavus.
 * Owner: "уберем Kõik" → the Kõik tab is hidden (not removed), the page opens on Pitsad.
 * Owner: "проверь добавки Kolde! У нас нету фанты, колы! У нас пепси!" → Lisandid and Joogid come from this pizzeria's
 * own lists on peetripizza.ee (api/products-v1839.php, read-only). Pizzas stay as they are. The "Otsas" marks stay
 * on this device as before (same category + name). If the site cannot be read, the old list stays and nothing breaks.
 * The last good list is kept per pizzeria, so the page works offline too. */
(function(){
 'use strict';
 if(window.PP1839)return;
 const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
 const loc=meta('pp-location-id')||'0';
 const KEY='pp1839-catalog:'+loc;
 const lsGet=k=>{try{return localStorage.getItem(k)}catch(_){return null}};
 const lsSet=(k,v)=>{try{localStorage.setItem(k,v)}catch(_){}};

 function noKoik(){
  try{if(typeof productCategory!=='undefined'&&productCategory==='Kõik'){productCategory='Pitsad';lsSet('pp-products-cat-v182',JSON.stringify('Pitsad'));}}catch(_){}
  const b=document.querySelector('#pp137-category-tabs [data-category="Kõik"]');if(b&&!b.hidden){b.hidden=true;b.style.setProperty('display','none','important');}
 }

 function apply(cat){
  if(!cat||!Array.isArray(cat.lisandid)||!Array.isArray(cat.joogid))return false;
  if(cat.lisandid.length<3&&cat.joogid.length<1)return false; // an empty answer never wipes the list
  let list;try{list=products;}catch(_){return false;}
  if(!Array.isArray(list))return false;
  const state=new Map(list.map(p=>[p.category+'|'+p.name,p.available]));
  // v18.42: a bare number is never a product name (ids that slipped in from 18.41)
  const uniq=a=>[...new Set(a.map(s=>String(s).trim()).filter(s=>/\p{L}/u.test(s)))].sort((x,y)=>x.localeCompare(y,'et-EE'));
  const mk=(category,name)=>({category,name,available:state.has(category+'|'+name)?!!state.get(category+'|'+name):true});
  const pizzas=Array.isArray(cat.pitsad)&&cat.pitsad.length>=5?uniq(cat.pitsad).map(n=>mk('Pitsad',n)):list.filter(p=>p.category==='Pitsad');
  const next=[...pizzas,...uniq(cat.lisandid).map(n=>mk('Lisandid',n)),...uniq(cat.joogid).map(n=>mk('Joogid',n))];
  const same=next.length===list.length&&next.every((p,i)=>p.category===list[i].category&&p.name===list[i].name);
  if(same)return true;
  try{products=next;saveProducts();}catch(_){return false;}
  try{renderAux();}catch(_){try{renderProductsV140();}catch(__){}}
  return true;
 }

 async function load(){
  try{const c=JSON.parse(lsGet(KEY)||'null');if(c)apply(c);}catch(_){}
  if(loc==='0')return;
  try{
   const r=await fetch('api/products-v1839.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   if(!r.ok)return;
   const j=await r.json();
   if(!j||!j.ok)return;
   // v18.41: what this pizzeria switched off on the site (missing) is not shown at all — "у нас нету колы, фанты".
   const t=(Array.isArray(j.toppings)?j.toppings:[]).filter(x=>!x.missing),p=(Array.isArray(j.products)?j.products:[]).filter(x=>!x.missing);
   const cat={lisandid:[...t.filter(x=>x.kind!=='sauce').map(x=>x.name),...t.filter(x=>x.kind==='sauce').map(x=>x.name),...p.filter(x=>x.kind!=='drink').map(x=>x.name)],
              joogid:p.filter(x=>x.kind==='drink').map(x=>x.name),at:Date.now()};
   // v18.41: pizzas from the site only when it really gave a list; otherwise the old list stays.
   const pz=(Array.isArray(j.pizzas)?j.pizzas:[]).map(x=>x&&x.name).filter(Boolean);if(pz.length>=5)cat.pitsad=pz;
   if(apply(cat))lsSet(KEY,JSON.stringify(cat));
  }catch(_){}
 }

 function start(){noKoik();load();setInterval(noKoik,2000);setInterval(load,30*60*1000);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1839={load,apply};
})();
