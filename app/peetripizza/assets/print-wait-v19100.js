/* Peetri Pizza v19.10 — a ticket that waits in the print queue is seen on its card.
 * Owner 16.12 («Все» of six): when an order's ticket has waited over 60 s for the kitchen computer / Windows agent,
 * the card gets a quiet line «Tšekk ootab» with «Prindi uuesti». The tap puts the same job back in the queue with fresh
 * tries (api/print-queue-v1822.php action "again"), so no second ticket comes when the printer wakes up.
 * Queued ≠ printed: the line only says the ticket has not been taken yet. No blinking, no sound, nothing to peetripizza.ee.
 * Reads GET api/print-queue-v1822.php every 15 s while the page is visible (only job id, order id, number come back). */
(function(){
 'use strict';
 if(window.PP19100)return;
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 // 21.0.39: «lost» = nobody printed the ticket in 30 min (computer off). The line went away and the kitchen thought it was printed.
 // Now it says «Tšekk printimata»; the tap sends a new ticket. Not on ready cards.
 let stuck=new Map(),lost=new Set(),busy=false;
 async function api(body){
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  try{
   const r=await fetch('api/print-queue-v1822.php',body?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body),signal:c.signal}:{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));return j;
  }finally{clearTimeout(t)}
 }
 const isLost=card=>lost.has(card.dataset.orderId)&&!card.closest('#doneOrders,#pp1711-pickup');
 function paint(){
  for(const el of document.querySelectorAll('#ordersPage .pp19100-wait')){
   const card=el.closest('.ordercard[data-order-id]');const id=card?.dataset.orderId;if(!card||!stuck.has(id)&&!isLost(card)||(el.dataset.lost==='1')===stuck.has(id))el.remove();
  }
  if(!stuck.size&&!lost.size)return;
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const waits=stuck.has(card.dataset.orderId);if(!waits&&!isLost(card)||card.querySelector('.pp19100-wait'))continue;
   const foot=card.querySelector('.cardfoot');if(!foot)continue;
   const row=document.createElement('div');row.className='pp19100-wait';row.setAttribute('role','status');
   if(!waits)row.dataset.lost='1';
   row.innerHTML='<span>'+(waits?'Tšekk ootab':'Tšekk printimata')+'</span><button type="button" class="pp19100-again">Prindi uuesti</button>';
   foot.before(row);
  }
 }
 async function load(){
  if(busy||document.hidden)return;busy=true;
  try{
   const j=await api(null);const m=new Map();
   for(const s of Array.isArray(j.stuck)?j.stuck:[]){if(!s||!s.order||!s.job)continue;if(!m.has(s.order))m.set(s.order,[]);m.get(s.order).push(s.job);}
   stuck=m;lost=new Set((Array.isArray(j.lost)?j.lost:[]).map(s=>s&&s.order).filter(o=>o&&!m.has(o)));paint();
  }catch(_){/* offline or logged out: keep what we know, LIVE and the printer bar tell the rest */}
  busy=false;
 }
 // live-status-v155 stops document-capture clicks, so listen on window capture.
 window.addEventListener('click',async e=>{
  const b=e.target instanceof Element&&e.target.closest('#ordersPage .pp19100-again');if(!b)return;
  e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();
  const id=b.closest('.ordercard[data-order-id]')?.dataset.orderId;const jobs=id&&stuck.get(id);
  if(!jobs){
   const d=id&&lost.has(id)&&window.PP1917?.details?.(id);if(!d||!window.PP1822){say('Tellimuse andmed pole saadaval.');return;}
   b.disabled=true;await window.PP1822.send(d,'manual');b.disabled=false;load();return;
  }
  b.disabled=true;
  try{
   const j=await api({action:'again',jobs:jobs.slice(0,10)});
   stuck.delete(id);paint();
   const a=j.station_seen_ago;
   say(a===null||a===undefined||a>60?'Saadetud uuesti, aga köögi arvuti ei vasta. Ava seal rakendus.':'Saadetud uuesti köögi printerisse');
  }catch(_){b.disabled=false;say('Ei saanud saata. Proovi uuesti.');}
 },true);
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{paint()}catch(_){}}));
 setInterval(()=>{try{paint()}catch(_){}},3000); // a card re-render drops the line; put it back
 setInterval(load,15000);setTimeout(load,4000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
 window.PP19100={load,paint,stuck:()=>stuck,lost:()=>lost};
})();
