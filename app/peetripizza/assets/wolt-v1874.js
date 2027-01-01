/* Peetri Pizza 18.74.0 — Wolt Drive time on a courier (kuller) card.
 * 20.22.0, owner 25.12 «Нам нужно чтобы на заказе было видно через сколько будет курьер и его номер»: one line again,
 * now in minutes: «Kuller umbes 12 min pärast · 16:25», without the word Wolt (owner 20.12 «вольт там лишний»).
 * Hidden 19.66–20.18, shown by courier-v202200.css. Data: o.wolt.pickup from api/live-normalize-v150.php (woltShipmentPromise). It is Wolt's estimate from Võta vastu, not
 * the courier's position, so the text always says «umbes» and never that he is late.
 * No courier phone: peetripizza.ee does not send one and the Wolt Drive API documentation has no such field.
 * Screen only; nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1874)return;window.PP1874=true;
 const SOON=90; // minutes; further away (pre-orders) only the clock time
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{if(window.PPHM)return PPHM(t);const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function text(o){
  const w=o&&o.serving==='delivery'&&o.wolt;if(!w||typeof w!=='object')return '';
  const p=Number(w.pickup)>0?Number(w.pickup):0,d=Number(w.drop)>0?Number(w.drop):0,now=Date.now();
  if(!p)return '';
  if(Math.max(p,d)<now-45*60000)return ''; // long delivered: no stale line
  const m=Math.ceil((p-now)/60000);
  if(m>=1&&m<=SOON)return 'Kuller umbes '+m+'\u00a0min pärast · '+hm(p);
  return 'Kuller umbes '+hm(p);
 }
 function tick(){
  const map=new Map(orders().map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id], #ordersPage .pp112-done-card[data-order-id], #ordersPage .pp1711-copy[data-pp1711-id]')){
   const tx=card.closest('#pp1868-month')?'':text(map.get(String(card.dataset.orderId||card.dataset.pp1711Id||''))); // handed over: the courier has been
   let el=card.querySelector(':scope .pp1874-wolt');
   if(!tx){if(el)el.remove();continue;}
   if(!el){el=document.createElement('div');el.className='pp1874-wolt';
    const at=card.querySelector('.carditems, .pp112-card-body');if(at&&at.parentNode)at.parentNode.insertBefore(el,at);else card.appendChild(el);}
   if(el.textContent!==tx)el.textContent=tx;
  }
 }
 // 20.22: MO → rAF like the other card layers, so a redrawn card gets its line in the same frame (settle-v1873), no jump.
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;try{tick()}catch(_){}});}
 function watch(){const root=document.getElementById('ordersPage');if(!root)return;new MutationObserver(later).observe(root,{childList:true,subtree:true});later();}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',watch);else watch();
 window.addEventListener('pp150:live-synced',later);
 setInterval(()=>{try{tick()}catch(_){}},4000);
})();
