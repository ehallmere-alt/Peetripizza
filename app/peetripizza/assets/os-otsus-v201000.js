/* Peetri Pizza v20.10 — Robinsoni OS: copy / share a ready text (Täna → Päeva kokkuvõte). Nothing is sent by us.
   Listens on document, because Täna swaps <main> every 20 s. */
(()=>{'use strict';
 const text=id=>document.getElementById(id)?.textContent||'';
 const show=()=>{if(navigator.share)document.querySelectorAll('[data-o10-share][hidden]').forEach(b=>{b.hidden=false;});};
 show();document.addEventListener('toggle',show,true);
 document.addEventListener('click',async e=>{
  const c=e.target.closest('[data-o10-copy]');
  if(c){const pre=document.getElementById(c.dataset.o10Copy);
   try{await navigator.clipboard.writeText(text(c.dataset.o10Copy));c.textContent='Kopeeritud';}
   catch(_){const r=document.createRange();r.selectNodeContents(pre);const s=getSelection();s.removeAllRanges();s.addRange(r);c.textContent='Tekst on valitud';}
   setTimeout(()=>{c.textContent='Kopeeri';},2500);return;}
  const s=e.target.closest('[data-o10-share]');
  if(s&&navigator.share){try{await navigator.share({text:text(s.dataset.o10Share)});}catch(_){}}
 });
})();
