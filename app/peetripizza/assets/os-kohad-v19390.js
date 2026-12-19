/* Peetri Pizza v19.39 — Robinsoni OS → Pitseeriad (6): one pizzeria open at a time. Tapping a pizzeria closes the
   others and brings its name to the top of the screen. Only after a real tap: the 20 s live refresh (os-live-v1894.js)
   keeps folds open and must not move the page. No animation. */
(()=>{'use strict';
 let tapEl=null,tapAt=0;
 window.addEventListener('click',e=>{const s=e.target&&e.target.closest?e.target.closest('details.k70>summary'):null;if(s){tapEl=s.parentElement;tapAt=Date.now();}},true);
 document.addEventListener('toggle',e=>{
  const d=e.target;if(!d||!d.matches||!d.matches('details.k70')||!d.open)return;
  if(d!==tapEl||Date.now()-tapAt>1500)return;tapEl=null;
  let closed=false;document.querySelectorAll('details.k70[open]').forEach(x=>{if(x!==d){x.open=false;closed=true;}});
  const r=d.getBoundingClientRect();
  // v19.58: the header stays on top on the phone — land under it, not behind it
  const hb=document.querySelector('body.hd58 .band'),hd=hb&&getComputedStyle(hb).position==='sticky'?hb.offsetHeight:0;
  if(closed||r.top<hd||r.top>innerHeight*0.6)window.scrollTo(0,Math.max(0,scrollY+r.top-8-hd));
 },true);
})();
