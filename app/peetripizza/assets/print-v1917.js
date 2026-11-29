/* Peetri Pizza v18.17 — "Prindi" button on every order card (next to the order number).
 * Uses the same print path as the order window (PPPrint169.printManual → asks before a copy).
 * Screen only: nothing is sent to Peetri Pizza. The button is added again after each card re-render, before paint. */
(function(){
 'use strict';
 if(window.PP1917)return;
 const ICON='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>';
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function details(id){
  const P=window.PPPrint169;
  if(/^live-/.test(id)&&P&&typeof P.fromRaw==='function'){const r=P.fromRaw(id);if(r&&Array.isArray(r.items)&&r.items.length)return r;}
  const o=orders().find(x=>String(x.id)===String(id));if(!o)return null;
  let note='';try{note=typeof kitchenNote==='function'?kitchenNote(o):(o.note||'')}catch(_){note=o.note||''}
  return {id:String(o.id),number:String(o.number),customer:String(o.customerName||''),customerName:String(o.customerName||''),customerPhone:String(o.customerPhone||''),dineIn:!!o.dineIn,status:String(o.status),serving:String(o.serving||''),payment:o.payment||'',deadline:Number(o.deadline)||((Number(o.accepted||o.created)>0&&Number(o.minutes)>0)?Number(o.accepted||o.created)+Number(o.minutes)*60000:0),note:String(note||''),created:Number(o.created)||0,items:(Array.isArray(o.items)?o.items:[]).map(v=>Array.isArray(v)?[String(v[0]),Number(v[1])||0]:[String(v?.name||''),Number(v?.quantity)||1])};
 }
 function add(){
  for(const line of document.querySelectorAll('#ordersPage .ordercard[data-order-id] .pp117-identity-line')){
   if(line.querySelector(':scope>.pp1917-print'))continue;
   const b=document.createElement('button');b.type='button';b.className='pp1917-print';b.title='Prindi tellimus';b.setAttribute('aria-label','Prindi tellimus');
   b.innerHTML=ICON+'<span>Prindi</span>';
   const num=line.querySelector('.order-number');num?num.after(b):line.prepend(b);
  }
 }
 // live-status-v155 stops clicks in document capture, so listen on window capture.
 window.addEventListener('click',e=>{
  const b=e.target instanceof Element&&e.target.closest('#ordersPage .pp1917-print');if(!b)return;
  e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();
  const id=b.closest('.ordercard[data-order-id]')?.dataset.orderId;const d=id&&details(id);
  const say=m=>{try{typeof toast==='function'?toast(m):alert(m)}catch(_){}};
  if(!d){say('Tellimuse andmed pole saadaval.');return;}
  const P=window.PPPrint169;
  if(!P||typeof P.printManual!=='function'){say('Printer laeb veel, proovi paari sekundi pärast.');return;}
  P.printManual(d);
 },true);
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{add()}catch(_){}}));
 function watch(){for(const id of ['newOrders','activeOrders','doneOrders']){const el=document.getElementById(id);if(el)new MutationObserver(()=>{try{add()}catch(_){}}).observe(el,{childList:true});}}
 setInterval(()=>{try{add()}catch(_){}},3000); // safety net if another layer rebuilds a card header
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>{watch();add()},{once:true});else{watch();add();}
 window.PP1917={add};
})();
