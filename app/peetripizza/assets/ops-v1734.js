/* Peetri Pizza v17.34 — owner: pizzas ordered several at a time go first, then big before small; phone next to the name.
 * Only moves elements that are already on the card; order data, printing and LIVE are untouched.
 */
(function(){
 'use strict';
 if(window.PP1734)return;
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function sortCard(card,o){
  const box=card.querySelector('.pp117-ticket-items');if(!box)return;
  const lines=[...box.querySelectorAll(':scope>.product-line')];if(lines.length<2)return;
  const items=Array.isArray(o.items)?o.items:[];
  if(!lines.every(l=>l.dataset.pp1734i!==undefined)){
   if(lines.length!==items.length)return;
   lines.forEach((l,i)=>{l.dataset.pp1734i=String(i);});
  }
  // v21.0: the biggest quantity on top; the rule itself is PPOrderInfo.rank (app-core-v141.js), the ready card and the ticket use it too.
  const key=l=>{const i=Number(l.dataset.pp1734i);return [...window.PPOrderInfo.rank(items[i]||[]),i];};
  const cmp=(a,b)=>window.PPOrderInfo.cmp(key(a),key(b));
  const sorted=[...lines].sort(cmp);
  if(sorted.every((l,i)=>l===lines[i]))return;
  const anchor=lines[0].previousSibling;let ref=anchor?anchor.nextSibling:box.firstChild;
  for(const l of sorted){box.insertBefore(l,ref);ref=l.nextSibling;}
 }
 function phoneNext(card){
  const name=card.querySelector('.pp117-ticket-identity>.pp92-customer');const ph=card.querySelector('.pp117-identity-line .pp177-phone');
  if(!name||!ph)return;
  const row=document.createElement('div');row.className='pp1734-namerow';
  name.before(row);row.append(name,ph);
 }
 function tick(){
  const byId=new Map(orders().map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const o=byId.get(card.dataset.orderId);
   if(o)try{sortCard(card,o)}catch(_){}
   try{phoneNext(card)}catch(_){}
  }
 }
 window.addEventListener('pp145:orders',()=>setTimeout(tick,0));
 setInterval(tick,1500);setTimeout(tick,250);
 window.PP1734={tick};
})();
