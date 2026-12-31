/* Peetri Pizza 19.70.0 — kitchen cards, owner 20.12 «Делаем все» (cards pack of six, 4 stays full text):
 * 1) the action row («sum · print · Alusta/Valmis», million-v1956 sticky) sticks to the screen bottom ONLY on a card taller
 *    than the screen (class pp19680-tall). A half-visible short card no longer lays its button over its own pizzas.
 * 3) «Half and half» → «Pool ja pool»; each half «½ Margherita + jalapeño − sibul» becomes: ½ · name · green «+ X» · red «− X».
 * 6) a real allergy in the customer note (allerg…, pähkl…, laktoos…, орех…) → one solid red strip «⚠ ALLERGIA · …» on top
 *    of the card. «ilma sibul» or a gluten-free pizza alone do not raise it (they keep the red marks of 17.17).
 * Display only: no requests, nothing stored, order data untouched. No animation. Same MO → rAF pattern as million-v1956,
 * so settle-v1873 runs it in the same frame as the other card layers. */
(function(){
 'use strict';
 if(window.PP19680)return;
 const HALF_NAME=/^\s*half\s*(and|&|n)\s*half\s*$/i;
 const ALLERGY=/(allerg\p{L}*|аллерг\p{L}*|pähke?l\p{L}*|maapähke?l\p{L}*|орех\p{L}*|арахис\p{L}*|целиак\p{L}*|ts[öo]liaak\p{L}*|co?eliac\p{L}*|лактоз\p{L}*|laktoos\p{L}*|lactose\p{L}*|piimavaba\p{L}*|munavaba\p{L}*|peanut\p{L}*|\bnuts?\b)/giu;
 const JUST_ALLERGY=/^(allerg|аллерг)/i;
 const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

 // 1 — tall cards only
 function tall(card){
  const head=document.querySelector('.topbar,header')?.getBoundingClientRect().height||70;
  const on=card.getBoundingClientRect().height>window.innerHeight-head-24;
  if(card.classList.contains('pp19680-tall')!==on)card.classList.toggle('pp19680-tall',on);
 }

 // 3 — halves
 function halves(card){
  for(const n of card.querySelectorAll('.pp177-name')){if(HALF_NAME.test(n.textContent||'')&&n.textContent!=='Pool ja pool')n.textContent='Pool ja pool';}
  for(const h of card.querySelectorAll('.pp177-mod.pp19210-half:not([data-pp19680])')){
   const raw=(h.textContent||'').replace(/^\s*½\s*:?\s*/,'').trim();
   const parts=raw.split(/\s+(?=[+−-]\s)/);
   const name=parts.shift()||'';
   const chips=parts.map(p=>{const minus=/^[−-]/.test(p);const v=p.replace(/^[+−-]\s*/,'').trim();return v?`<span class="pp19680-${minus?'minus':'plus'}">${minus?'−':'+'} ${esc(v)}</span>`:'';}).join('');
   h.innerHTML=`<span class="pp19680-half-mark">½</span><b>${esc(name)}</b>${chips}`;
   h.dataset.pp19680='1';
  }
 }

 // 6 — allergy strip
 function allergy(card){
  const note=Array.from(card.querySelectorAll('.customer-note')).map(n=>n.textContent||'').map(t=>window.PPAlert&&PPAlert.none?PPAlert.none(t):t).join(' ');
  const found=[];ALLERGY.lastIndex=0;
  for(const m of note.matchAll(ALLERGY)){const w=m[0].toLocaleUpperCase('et-EE');if(!found.includes(w))found.push(w);}
  let el=card.querySelector(':scope>.pp19680-allergy');
  if(!found.length){if(el)el.remove();return;}
  const what=found.filter(w=>!JUST_ALLERGY.test(w)).slice(0,3);
  const tx='⚠ ALLERGIA'+(what.length?' · '+what.join(' · '):'');
  if(!el){el=document.createElement('div');el.className='pp19680-allergy';el.setAttribute('role','note');card.prepend(el);}
  if(el.textContent!==tx)el.textContent=tx;
 }

 function run(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard')){
   try{halves(c)}catch(_){}
   try{allergy(c)}catch(_){}
   try{tall(c)}catch(_){}
  }
  // 20.16: ready cards (waiting for the customer) say «Pool ja pool» with the same ½ lines too
  for(const c of document.querySelectorAll('#ordersPage #pp1711-pickup .pp1711-copy'))try{halves(c)}catch(_){}
 }
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;run();});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  window.addEventListener('resize',later);
  run();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP19680={run:run};
})();
