/* Peetri Pizza 18.56.0 — pre-orders (timing=preorder from peetripizza.ee, fields preorder/startAt since 18.55.0).
 * Owner: «Делаем» (a signal at the start time) + «на ettetellimus кнопку было не нажать».
 * 1: before the start time the card's «Valmis» button is grey and does nothing (it reads «Alusta 18:55»).
 * 2: at the start time: one sound + a short message, and a still line «ALUSTA NÜÜD» on the card (no blinking).
 * Screen only; nothing is sent anywhere. Clicks are stopped on window capture (live-status-v155 listens on document capture). */
(function(){
 'use strict';
 if(window.PP1856)return;window.PP1856=true;
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 const DONE='button[data-kitchen-action="done"],button[data-action="done"]';
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 const isPre=o=>!!(o&&o.preorder&&Number(o.startAt)>0&&o.status!=='done');
 const waiting=o=>isPre(o)&&Date.now()<Number(o.startAt);
 // remembered per tablet, so a reload does not ring again
 const KEY='pp1856-rang';
 let rang={};try{rang=JSON.parse(localStorage.getItem(KEY)||'{}')||{}}catch(_){rang={}}
 function save(){try{const keep=Date.now()-2*86400000;for(const k in rang)if(rang[k]<keep)delete rang[k];localStorage.setItem(KEY,JSON.stringify(rang))}catch(_){}}

 window.addEventListener('click',e=>{
  const b=e.target instanceof Element&&e.target.closest(DONE);if(!b)return;
  const card=b.closest('.ordercard[data-order-id]');
  const id=b.dataset.id||card?.dataset.orderId;if(!id)return;
  const o=orders().find(x=>String(x.id)===String(id));
  if(!waiting(o))return;
  e.preventDefault();e.stopImmediatePropagation();
  try{typeof toast==='function'&&toast('Ettetellimus: alusta '+hm(Number(o.startAt))+', valmis '+hm(Number(o.deadline)))}catch(_){}
 },true);

 function tick(){
  const now=Date.now(),list=orders(),map=new Map(list.map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const o=map.get(card.dataset.orderId);
   const wait=waiting(o);
   for(const b of card.querySelectorAll(DONE)){
    const tx=wait?'Alusta '+hm(Number(o.startAt)):'';
    if(wait){if(b.dataset.pp1856!==tx)b.dataset.pp1856=tx;if(b.getAttribute('aria-disabled')!=='true')b.setAttribute('aria-disabled','true');}
    else if(b.dataset.pp1856!==undefined){delete b.dataset.pp1856;b.removeAttribute('aria-disabled');}
   }
   // 2: still line from the start time until done
   const go=isPre(o)&&now>=Number(o.startAt);
   let g=card.querySelector(':scope>.pp1856-go');
   if(go&&!g){g=document.createElement('div');g.className='pp1856-go';const pre=card.querySelector(':scope>.pp1729-pre');pre?pre.after(g):card.prepend(g);}
   if(g){if(!go)g.remove();else{const t='ALUSTA NÜÜD · valmis '+hm(Number(o.deadline));if(g.textContent!==t)g.textContent=t;}}
  }
  for(const o of list){
   if(!isPre(o))continue;const sa=Number(o.startAt),id=String(o.id);
   if(now>=sa&&now<sa+10*60000&&!rang[id]){
    rang[id]=now;save();
    try{window.PPSound?.play('new')}catch(_){}
    try{typeof toast==='function'&&toast('Ettetellimus #'+String(o.number||'').replace(/^.*-/,'')+': alusta nüüd (valmis '+hm(Number(o.deadline))+')')}catch(_){}
   }else if(now>=sa&&!rang[id]){rang[id]=now;save();} // already past: mark silently
  }
 }
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{tick()}catch(_){}}));
 setInterval(()=>{try{tick()}catch(_){}},5000);setTimeout(()=>{try{tick()}catch(_){}},500);
})();
