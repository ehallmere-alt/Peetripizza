/* Peetri Pizza v19.35 — owner 17.12 «Проверь все отключённые начинки! И чтобы их было видно!» (picked 2, 3, 4, 5).
 * 3. Menu: red «N otsas» on Tooted (what this kitchen marked Otsas), so it is seen without opening the page.
 * 5. An Otsas tile the customer can still order on peetripizza.ee (pizzas; site switch `otsas` off; the site did not
 *    take it) says so: «Ainult tahvlis · klient saab tellida». Nothing is sent anywhere; layout only.
 * (2 = ops-v1739: «Kodulehel otsas» on top and open; 4 = api/site-status.php: names read again at once.)
 * Clicks untouched. No blinking. */
(function(){
 'use strict';
 if(window.PP19350)return;
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:null}catch(_){return null}};
 const ids=()=>window.PP1839&&window.PP1839.siteIds instanceof Map?window.PP1839.siteIds:null;
 // true = customer can still order it on the site, false = the site has it off, null = unknown (site not read yet)
 function siteOrders(p){
  if(p.category==='Pitsad'||p.category==='Fit Lap')return true; // the site has no switch for one pizza
  const m=ids();if(!m)return null;
  const s=m.get(p.name);return s?!s.missing:true;
 }
 function menu(){
  const l=list();if(!l)return;
  const n=l.filter(p=>p&&!p.available).length;
  for(const b of document.querySelectorAll('#drawer [data-page="products"]')){
   let e=b.querySelector(':scope>.pp19350-n');
   if(!n){if(e)e.remove();continue;}
   if(!e){e=document.createElement('em');e.className='pp19350-n';b.append(e);}
   const t=n+' otsas';if(e.textContent!==t)e.textContent=t;
  }
 }
 function tiles(){
  const l=list();if(!l)return;
  for(const card of document.querySelectorAll('#productList .pp140-card')){
   const p=l[Number(card.dataset.productCard)];
   const want=!!p&&!p.available&&siteOrders(p)===true;
   let e=card.querySelector('.pp19350-local');
   if(!want){if(e)e.remove();continue;}
   if(!e){e=document.createElement('small');e.className='pp19350-local';
    (card.querySelector('.pp140-card-details')||card).append(e);}
   const text=window.PP209800?.label(p)||'Ainult tahvlis · klient saab tellida'; // v20.98: a pizza may be gone from the site with its topping
   if(e.textContent!==text)e.textContent=text;
  }
 }
 function tick(){try{menu();tiles();}catch(_){}}
 function start(){
  const box=document.getElementById('productList');
  if(box)new MutationObserver(tick).observe(box,{childList:true});
  document.addEventListener('pp1839:ids',tick);
  setInterval(()=>{if(!document.hidden)tick();},2000);
  tick();
 }
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP19350={tick,siteOrders};
})();
