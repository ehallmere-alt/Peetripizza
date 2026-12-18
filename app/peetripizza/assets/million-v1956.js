/* Peetri Pizza 19.56 — tap a pizza line in Valmistamisel to mark it made (owner 18.12 pack, idea from Dodo kitchen screens).
 * A big order (5 pizzas, two people at the oven) loses track of what is already in the box. Tap a line: it turns grey,
 * struck through, ✓; the card shows «✓ 2/5 valmis». Tap again: back. Only on this device (localStorage), nothing goes to
 * the site or the server, nothing changes in the order, Valmis works exactly as before. Drinks/sauces are not lines here.
 * Cards are redrawn often (LIVE, timers), so the marks are put back after every redraw (settle-v1873 runs this in the
 * same frame as the other card layers — no flash of the unmarked card). Old marks (>24 h) are dropped. */
(function(){
 'use strict';
 if(window.PP1956)return;
 const KEY='pp1956-made',DAY=864e5;
 let state={};
 try{state=JSON.parse(localStorage.getItem(KEY)||'{}')||{};}catch(_){state={};}
 (function prune(){const now=Date.now();for(const k of Object.keys(state)){if(!state[k]||!(now-(state[k].t||0)<DAY))delete state[k];}})();
 function save(){try{localStorage.setItem(KEY,JSON.stringify(state));}catch(_){}}
 const LINE='.carditems .product-line:not(.pp1728-moved)';
 function lines(card){return Array.from(card.querySelectorAll(LINE));}
 function keyOf(line,i){const k=line.getAttribute('data-pp1734i');return k!=null&&k!==''?'i'+k:'n'+i;}
 function paint(card){
  const id=card.dataset.orderId;if(!id)return;
  const list=lines(card);const s=state[id];const made=new Set(s&&s.l||[]);
  let n=0;
  list.forEach((line,i)=>{const on=made.has(keyOf(line,i));if(on)n++;if(line.classList.contains('pp1956-done')!==on)line.classList.toggle('pp1956-done',on);});
  const box=card.querySelector('.carditems');if(!box)return;
  const label=n&&list.length>1?'✓ '+n+'/'+list.length+' valmis':'';
  if(label){if(box.getAttribute('data-pp1956')!==label)box.setAttribute('data-pp1956',label);}
  else if(box.hasAttribute('data-pp1956'))box.removeAttribute('data-pp1956');
 }
 function paintAll(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard.pp118-active[data-order-id]'))paint(c);
  // a card that left Valmistamisel keeps no visible marks
  for(const l of document.querySelectorAll('#ordersPage .ordercard:not(.pp118-active) .pp1956-done'))l.classList.remove('pp1956-done');
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  if(t.closest('button,a,input,select,label,.pp1745-foldline,.pp1733-name,.order-number'))return;
  const line=t.closest('#ordersPage .ordercard.pp118-active '+LINE);if(!line)return;
  const card=line.closest('.ordercard');const id=card&&card.dataset.orderId;if(!id)return;
  const list=lines(card);const k=keyOf(line,list.indexOf(line));
  const s=state[id]||{l:[],t:Date.now()};const set=new Set(s.l);
  set.has(k)?set.delete(k):set.add(k);
  if(set.size){state[id]={l:Array.from(set),t:Date.now()};}else delete state[id];
  save();paint(card);
 },true);
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;paintAll();});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  paintAll();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP1956={paintAll:paintAll,clear:id=>{delete state[id];save();paintAll();}};
})();
