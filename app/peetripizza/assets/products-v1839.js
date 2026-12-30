/* Peetri Pizza v18.39/18.41 — Toodete saadavus.
 * Owner: "уберем Kõik" → the Kõik tab is hidden (not removed), the page opens on Pitsad.
 * Owner: "проверь добавки Kolde! У нас нету фанты, колы! У нас пепси!" → Lisandid and Joogid come from this pizzeria's
 * own lists on peetripizza.ee (api/products-v1839.php, read-only). Pizzas stay as they are. The "Otsas" marks stay
 * on this device as before (same category + name). If the site cannot be read, the old list stays and nothing breaks.
 * The last good list is kept per pizzeria, so the page works offline too.
 * v18.48.1 owner: «В tooded дип соусы отдельно и fit lap вещи отдельно» → two more tabs: Kastmed (dips the site sells as
 * products; pizza base sauces stay in Lisandid) and Fit Lap (every product with "Fit Lap"/"Fitlap" in the name).
 * Then «пасты тоже отдельно, и сладкое» → Pastad and Magus too. Only the grouping on this page changes;
 * Otsas marks move with the product (looked up by name).
 * v18.54 owner: «Если в tooded пусто не показывать раздел (kebabirull, kebabi tasku отдельно)» → Kebabirull and
 * Kebabitasku get their own tabs (they came in with the dips as kind sauce), and a tab with no products is hidden
 * (the button stays in the page, only hidden). If the open tab goes empty, the page opens Pitsad.
 * v19.36: «Ei müü» (Robinsoni OS → Tooted → Mida pitseeria müüb) is left out; the list is read every 10 min (was 30). */
(function(){
 'use strict';
 if(window.PP1839&&window.PP1839.load)return;
 window.PP1839=window.PP1839||{};
 const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
 const loc=meta('pp-location-id')||'0';
 const KEY='pp1839-catalog:'+loc;
 const lsGet=k=>{try{return localStorage.getItem(k)}catch(_){return null}};
 const lsSet=(k,v)=>{try{localStorage.setItem(k,v)}catch(_){}};

 function noKoik(){
  try{if(typeof productCategory!=='undefined'&&productCategory==='Kõik'){productCategory='Pitsad';lsSet('pp-products-cat-v182',JSON.stringify('Pitsad'));}}catch(_){}
  const b=document.querySelector('#pp137-category-tabs [data-category="Kõik"]');if(b&&!b.hidden){b.hidden=true;b.style.setProperty('display','none','important');}
 }

 // v18.48.1 owner: «пасты тоже отдельно, и сладкое». The site sends dips, pastas and sweets mixed into the toppings
 // and products lists (e.g. "Dipikaste Küüslauk", "Bolognese (Nisupasta, …)"), so the tab is picked by the name.
 const FIT=/fit\s*-?\s*lap/i;
 const DIP=/\bdip/i;
 const PASTA=/pasta/i;
 const SWEET=/magus|dessert|tort\b|kook\b|kook\s|šokolaad|sokolaad|shokolaad|chocolate|brownie|tiramisu|jäätis|jaatis|muffin|küpsis|cheesecake|vahvl|nutella|donut|sõõrik|churros|panna\s*cotta|kringel|saiake/i;
 const ROLL=/kebab\w*\s*-?\s*rull/i;
 const POCKET=/kebab\w*\s*-?\s*tasku/i;
 const group=(category,name)=>{
  if(FIT.test(name))return 'Fit Lap';
  if(category!=='Pitsad'&&category!=='Joogid'){if(ROLL.test(name))return 'Kebabirull';if(POCKET.test(name))return 'Kebabitasku';}
  if(category==='Lisandid'||category==='Kastmed'){if(PASTA.test(name))return 'Pastad';if(SWEET.test(name))return 'Magus';if(DIP.test(name))return 'Kastmed';}
  return category;
 };
 const savedList=()=>{try{const a=JSON.parse(lsGet('pp-products-v1')||'[]');return Array.isArray(a)?a:[]}catch(_){return []}};
 // v18.54: a tab with nothing in it is hidden; Kõik stays hidden as before.
 function hideEmpty(){
  let list;try{list=products;}catch(_){return;}
  if(!Array.isArray(list)||!list.length)return;
  const has=new Set(list.map(p=>p&&p.category));
  let cur;try{cur=productCategory;}catch(_){}
  document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(b=>{
   const c=b.dataset.category;if(c==='Kõik')return;
   const empty=!has.has(c);
   if(empty&&!b.hidden){b.hidden=true;b.style.setProperty('display','none','important');}
   else if(!empty&&b.hidden){b.hidden=false;b.style.removeProperty('display');}
  });
  if(cur&&cur!=='Kõik'&&!has.has(cur)&&has.has('Pitsad')){
   try{productCategory='Pitsad';lsSet('pp-products-cat-v182',JSON.stringify('Pitsad'));
    document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(x=>{const on=x.dataset.category==='Pitsad';x.classList.toggle('active',on);x.setAttribute('aria-pressed',String(on))});
    renderAux();}catch(_){}
  }
 }

 // Built-in list (site not read yet): Fit Lap pizzas go to their own tab, keeping the mark saved under the new tab.
 function regroupBase(){
  let list;try{list=products;}catch(_){return;}
  if(!Array.isArray(list))return;
  const saved=savedList();let moved=false;
  for(const p of list){const g=group(p.category,p.name);if(g===p.category)continue;
   const old=saved.find(x=>x&&x.category===g&&x.name===p.name);if(old)p.available=!!old.available;p.category=g;moved=true;}
  if(moved){try{renderAux();}catch(_){try{renderProductsV140();}catch(__){}}}
  hideEmpty();
 }

 function apply(cat){
  if(!cat||!Array.isArray(cat.lisandid)||!Array.isArray(cat.joogid))return false;
  if(cat.lisandid.length<3&&cat.joogid.length<1)return false; // an empty answer never wipes the list
  let list;try{list=products;}catch(_){return false;}
  if(!Array.isArray(list))return false;
  const state=new Map(list.map(p=>[p.category+'|'+p.name,p.available]));
  // v18.42: a bare number is never a product name (ids that slipped in from 18.41)
  const uniq=a=>[...new Set(a.map(s=>String(s).trim()).filter(s=>/\p{L}/u.test(s)))].sort((x,y)=>x.localeCompare(y,'et-EE'));
  // v18.48.1: a product that moved to Kastmed / Fit Lap keeps its Otsas mark from its old tab
  // Marks saved on this device count too: site-only products (not in the built-in list) kept no mark after a reload.
  for(const x of savedList())if(x&&typeof x.name==='string'&&typeof x.category==='string'&&!state.has(x.category+'|'+x.name))state.set(x.category+'|'+x.name,!!x.available);
  const byName=new Map();for(const p of list)if(!byName.has(p.name))byName.set(p.name,p.available);
  for(const x of savedList())if(x&&typeof x.name==='string'&&!byName.has(x.name))byName.set(x.name,!!x.available);
  const mk=(category,name)=>{const c=group(category,name),k=c+'|'+name;
   return {category:c,name,available:state.has(k)?!!state.get(k):(c!==category||c==='Kastmed')&&byName.has(name)?!!byName.get(name):true};};
  const pizzas=Array.isArray(cat.pitsad)&&cat.pitsad.length>=5?uniq(cat.pitsad).map(n=>mk('Pitsad',n)):list.filter(p=>p.category==='Pitsad'||p.category==='Fit Lap');
  const dips=Array.isArray(cat.kastmed)?uniq(cat.kastmed):[];
  const next=[...pizzas,...uniq(cat.lisandid).map(n=>mk('Lisandid',n)),...dips.map(n=>mk('Kastmed',n)),...uniq(cat.joogid).map(n=>mk('Joogid',n))];
  const same=next.length===list.length&&next.every((p,i)=>p.category===list[i].category&&p.name===list[i].name);
  if(same){hideEmpty();return true;}
  try{products=next;saveProducts();}catch(_){return false;}
  try{renderAux();}catch(_){try{renderProductsV140();}catch(__){}}
  hideEmpty();
  return true;
 }

 async function load(){
  let had=false;try{const c=JSON.parse(lsGet(KEY)||'null');if(c)had=apply(c)===true;}catch(_){}
  if(loc==='0')return;
  try{
   const r=await fetch('api/products-v1839.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   if(!r.ok)return;
   const j=await r.json();
   if(!j||!j.ok)return;
   if(had&&(j.known===false||j.errors&&!Array.isArray(j.errors)&&Object.keys(j.errors).length))return; // 21.0.51: the site told only a part: the list of last time stays, products this pizzeria never sells do not come up
   // v18.41: what this pizzeria switched off on the site (missing) is not shown at all — "у нас нету колы, фанты".
   // v18.84: what our kitchen switched off on the site (x.ours) stays in the list as Otsas, so it can be switched back on.
   // v19.36: «Ei müü» in Robinsoni OS (x.notsold) is never shown here, on any device of this pizzeria.
   const t=(Array.isArray(j.toppings)?j.toppings:[]).filter(x=>!x.notsold&&(!x.missing||x.ours)),p=(Array.isArray(j.products)?j.products:[]).filter(x=>!x.notsold&&(!x.missing||x.ours));
   // v19.36: the site should follow «Ei müü» (switch `otsas`; the server checks it and reads the site again after the change)
   if(j.sync&&!window.PP1839.syncing){window.PP1839.syncing=true;const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
    fetch('api/site-control-v1884.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({action:'notsold'})}).catch(()=>{}).finally(()=>{window.PP1839.syncing=false;});}
   // v18.84: name → site id, for «Otsas kodulehele» (assets/site-v1884.js)
   const ids=new Map();for(const [arr,type] of [[t,'topping'],[p,'product']])for(const x of arr){const n=String(x.name||'').trim(),i=parseInt(x.id,10);if(n&&i>0&&!ids.has(n))ids.set(n,{type,id:i,missing:!!x.missing});}
   window.PP1839.siteIds=ids;
   // v18.48.1: dips sold as products (kind sauce) get their own tab Kastmed; pizza base sauces stay in Lisandid.
   const cat={lisandid:[...t.filter(x=>x.kind!=='sauce').map(x=>x.name),...t.filter(x=>x.kind==='sauce').map(x=>x.name),...p.filter(x=>x.kind==='other').map(x=>x.name)],
              kastmed:p.filter(x=>x.kind==='sauce').map(x=>x.name),
              joogid:p.filter(x=>x.kind==='drink').map(x=>x.name),at:Date.now()};
   // v18.41: pizzas from the site only when it really gave a list; otherwise the old list stays.
   const pz=(Array.isArray(j.pizzas)?j.pizzas:[]).map(x=>x&&x.name).filter(Boolean);if(pz.length>=5)cat.pitsad=pz;
   if(apply(cat))lsSet(KEY,JSON.stringify(cat));
   // v18.84: switched off on the site by our kitchen (maybe from another device) → Otsas here too
   try{let ch=false;for(const it of products){const s=ids.get(it.name);if(s&&s.missing&&it.available&&it.category!=='Pitsad'){it.available=false;ch=true;}}if(ch){saveProducts();renderAux();}}catch(_){}
   document.dispatchEvent(new CustomEvent('pp1839:ids'));
  }catch(_){}
 }

 function start(){noKoik();regroupBase();load();setInterval(()=>{noKoik();hideEmpty();},2000);setInterval(()=>{if(!document.hidden)load();},10*60*1000);} // v19.36: list every 10 min (was 30) — «Ei müü» from Robinsoni OS shows sooner
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1839=Object.assign(window.PP1839||{},{load,apply,hideEmpty});
})();
