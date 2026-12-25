/* Peetri Pizza 19.78.0 — owner 23.12 (photo of Kolde): «Замену сыра как-то можно в другое место а то там светофор 🚥».
 * The cheese / sauce swap chip (card-v1870 «⇄ JUUST MOZZARELLA», card-v1834 «⇄ KASTE BBQ») sat yellow in the same row
 * as the green «+ X» and red «− X». Now it stands on the pizza name line, after the name, as one calm dark-outlined chip
 * (cards-v19780.css, ::after from data-pp19780-swap); the chip in the + / − row is only hidden (class pp19780-moved).
 * The name's text and children are not touched (other layers read and rewrite .pp177-name). Extra sauce «+ KASTE» stays.
 * Display only: no requests, nothing stored. MO → rAF like the other card layers, so settle-v1873 runs it in the same frame. */
(function(){
 'use strict';
 if(window.PP19780Swap)return;
 function run(){
  const byName=new Map();
  for(const m of document.querySelectorAll('#ordersPage .pp177-mods>.pp1870-cheese')){
   if((m.querySelector('i')?.textContent||'').trim()!=='⇄')continue;
   const name=m.closest('.product-line')?.querySelector('.pp177-name');if(!name)continue;
   const t=[m.querySelector('small')?.textContent,m.querySelector('b')?.textContent].map(v=>String(v||'').trim()).filter(Boolean).join(' ').toLocaleUpperCase('et-EE');
   if(!t)continue;
   if(!byName.has(name))byName.set(name,[]);byName.get(name).push('⇄\u00a0'+(t.length>16?t:t.replace(/ /g,'\u00a0'))); // 20.16: a long one may wrap between words, it was cut inside a word
   // 19.92: one swap never breaks in two lines
   if(!m.classList.contains('pp19780-moved'))m.classList.add('pp19780-moved');
  }
  for(const [name,list] of byName){const v=list.join('   ');if(name.dataset.pp19780Swap!==v)name.dataset.pp19780Swap=v;}
  for(const n of document.querySelectorAll('#ordersPage .pp177-name[data-pp19780-swap]'))if(!byName.has(n))delete n.dataset.pp19780Swap;
 }
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;try{run()}catch(_){}});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  run();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP19780Swap={run};
})();
