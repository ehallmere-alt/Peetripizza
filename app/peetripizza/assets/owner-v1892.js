/* Peetri Pizza v18.92 — Robinsoni OS Täna: the «Otsas N» chip on a pizzeria opens and shows «Kodulehel otsas» under «Veel».
 * Delegated on document, so it keeps working after the minute refresh swaps #pp18490-live. No animation. */
(()=>{'use strict';
 document.addEventListener('click',e=>{
  const a=e.target.closest&&e.target.closest('a[href^="#otsas81"]');if(!a)return;
  const d=document.getElementById('otsas81');if(!d)return;
  e.preventDefault();d.open=true;d.scrollIntoView({block:'start'});
 });
})();
