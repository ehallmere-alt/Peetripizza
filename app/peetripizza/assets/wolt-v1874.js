/* Peetri Pizza 18.74.0 — owner picked «Время + попросить Peetri»: on a courier (kuller) card, the Wolt Drive times
 * the official panel shows after Võta vastu: when the Wolt courier picks up, and when he is at the customer.
 * Data: o.wolt {pickup, drop, eta} from api/live-normalize-v150.php (woltShipmentPromise; times only).
 * peetripizza.ee gives no courier phone or position, so none is shown. Screen only; nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1874)return;window.PP1874=true;
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function text(o){
  const w=o&&o.serving==='delivery'&&o.wolt;if(!w||typeof w!=='object')return '';
  const p=Number(w.pickup)>0?Number(w.pickup):0,d=Number(w.drop)>0?Number(w.drop):0;
  if(!p&&!d)return '';
  if(Math.max(p,d)<Date.now()-45*60000)return ''; // long delivered: no stale line
  const parts=[];if(p)parts.push('kuller '+hm(p));if(d)parts.push('kliendil '+hm(d));
  return 'Wolt · '+parts.join(' · ');
 }
 function tick(){
  const map=new Map(orders().map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id], #ordersPage .pp112-done-card[data-order-id], #ordersPage .pp1711-copy[data-pp1711-id]')){
   const tx=text(map.get(String(card.dataset.orderId||card.dataset.pp1711Id||'')));
   let el=card.querySelector(':scope .pp1874-wolt');
   if(!tx){if(el)el.remove();continue;}
   if(!el){el=document.createElement('div');el.className='pp1874-wolt';el.setAttribute('aria-label','Wolt kuller');
    const at=card.querySelector('.carditems, .pp112-card-body');if(at&&at.parentNode)at.parentNode.insertBefore(el,at);else card.appendChild(el);}
   if(el.textContent!==tx)el.textContent=tx;
  }
 }
 window.addEventListener('pp150:live-synced',()=>setTimeout(()=>{try{tick()}catch(_){}},120));
 setInterval(()=>{try{tick()}catch(_){}},4000);setTimeout(()=>{try{tick()}catch(_){}},600);
})();
