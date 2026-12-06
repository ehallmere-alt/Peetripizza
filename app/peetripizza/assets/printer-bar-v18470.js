/* Peetri Pizza v18.47 — owner pack item 2: a quiet grey bar on the order board when the kitchen computer (the one with the
 * POS-58 printer) stops answering, so a ticket is never lost silently.
 * Shown only when it matters for THIS device:
 *  - this tablet sends its tickets to the kitchen computer (Seaded → Printer → "Prindi köögi arvutis"), or
 *  - tickets are already waiting in the pizzeria's print queue,
 * and the kitchen computer has not asked for tickets for more than 60 s (it asks every 3 s while the app is open).
 * Two misses in a row before it shows (no flicker on a Wi-Fi blip); it goes away at the first good answer.
 * Never on the kitchen computer itself, never on other pages, no blinking, no sound. Reads api/print-queue-v1822.php (GET) only. */
(function(){
 'use strict';
 if(window.PP18470Printer)return;
 const loc=document.querySelector('meta[name="pp-location-id"]')?.content||'local';
 const flag=k=>{try{return localStorage.getItem(k)==='1'}catch(_){return false}};
 const isStation=()=>flag('pp1822-station:'+loc);
 const isHub=()=>flag('pp1822-hub:'+loc)&&!isStation();
 let bar=null,misses=0,busy=false;

 function el(){
  if(bar&&bar.isConnected)return bar;
  const ref=document.getElementById('ordersPage');if(!ref||!ref.parentNode)return null;
  bar=document.createElement('div');bar.id='pp18470-printer';bar.className='pp18470-printer';bar.hidden=true;bar.setAttribute('role','status');
  bar.innerHTML='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>'+
   '<div class="t"><strong>Köögi printer ei vasta.</strong> <span class="why"></span></div><a href="abi.php#printer">Mida teha?</a>';
  ref.parentNode.insertBefore(bar,ref);return bar;
 }
 function show(waiting){
  const b=el();if(!b)return;
  b.querySelector('.why').textContent=(waiting>0?'Ootel '+waiting+(waiting===1?' tšekk. ':' tšekki. '):'')+'Ava köögi arvutis Peetri rakendus.';
  b.hidden=false;
 }
 function hide(){if(bar)bar.hidden=true;misses=0;}

 async function check(){
  if(busy||document.hidden)return;
  if(isStation()){hide();return;}
  busy=true;
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  try{
   const r=await fetch('api/print-queue-v1822.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>null);
   if(!r.ok||!j||!j.ok)return; // server trouble is shown by the LIVE badge, not here
   const age=j.station_seen_ago,waiting=Number(j.waiting)||0;
   const silent=age===null||age===undefined||Number(age)>60;
   if(silent&&(isHub()||waiting>0)){misses++;if(misses>=2)show(waiting);}
   else hide();
  }catch(_){/* offline: the board already says "Ühendan…" */}
  finally{clearTimeout(t);busy=false;}
 }
 function start(){check();setInterval(check,20000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP18470Printer={check,state:()=>({hub:isHub(),station:isStation(),misses,shown:!!(bar&&!bar.hidden)})};
})();
