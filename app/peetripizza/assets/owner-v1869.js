/* Peetri Pizza v18.69 — Robinsoni Restoranid OS: «Prindi või salvesta PDF» on the month report (?v=kuu).
   The page CSP allows no inline script, so the button lives here. Chrome's print window can save a PDF. */
(()=>{'use strict';
 document.addEventListener('click',ev=>{
  const b=ev.target instanceof Element?ev.target.closest('[data-pp1869-print]'):null;
  if(!b)return;ev.preventDefault();try{window.print();}catch(_){}
 });
})();
