/* Peetri Pizza v18.65 — Robinsoni OS → Seaded → «Saada punktile link või QR»: copy the link, or the phone's own
 * share sheet (WhatsApp, e-mail…) where the browser has one. Nothing is sent by us. */
(function(){
 'use strict';
 document.querySelectorAll('[data-pp1865-share]').forEach(b=>{if(navigator.share)b.hidden=false;});
 document.addEventListener('click',async e=>{
  const c=e.target.closest('[data-pp1865-copy]');
  if(c){
   const v=c.dataset.pp1865Copy,old=c.textContent;
   try{await navigator.clipboard.writeText(v);c.textContent='Kopeeritud';}
   catch(_){const i=c.closest('.sendbox')?.querySelector('.lnk');if(i){i.focus();i.select();}c.textContent='Vali ja kopeeri';}
   setTimeout(()=>{c.textContent=old;},2500);return;
  }
  const s=e.target.closest('[data-pp1865-share]');
  if(s&&navigator.share){try{await navigator.share({title:'Uue pitseeria seadistus · '+(s.dataset.title||''),url:s.dataset.pp1865Share});}catch(_){}}
 });
 document.addEventListener('focusin',e=>{if(e.target.matches?.('.pp1865-own .lnk'))e.target.select();});
})();
