/* Peetri Pizza v19.95 — Robinsoni OS → Kampaaniad → Reklaam: «Kopeeri tekst». Nothing is sent by us. */
(function(){
 'use strict';
 document.addEventListener('click',async e=>{
  const b=e.target instanceof Element?e.target.closest('[data-copy95]'):null;if(!b)return;
  const t=document.getElementById(b.dataset.copy95);if(!t)return;
  const old=b.dataset.old||b.textContent;b.dataset.old=old;
  try{await navigator.clipboard.writeText(t.value);b.textContent='Kopeeritud';}
  catch(_){t.focus();t.select();b.textContent='Vali ja kopeeri';}
  setTimeout(()=>{b.textContent=old;},2500);
 });
})();
