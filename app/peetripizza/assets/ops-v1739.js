/* Peetri Pizza v17.39 — owner: one calm style everywhere.
 * Tooted: "Kodulehel otsas" moves to the bottom of the page and is folded (tap the title to open).
 * v19.35: on top of the page and open instead (owner «чтобы их было видно»); a fold by tap is remembered on the device.
 * Drawer footer shows the real installed version. Layout only; data, LIVE and printing untouched. */
(function(){
 'use strict';
 if(window.PP1739)return;
 const ver=(document.querySelector('meta[name="peetri-release"]')?.content||'').replace(/\.0$/,'');
 function tick(){
  const page=document.getElementById('productsPage'),box=document.getElementById('pp176-missing');
  if(page&&box){
   // v19.35 owner «чтобы их было видно»: on top of the page and open (was: bottom, folded); folding is remembered
   if(page.firstElementChild!==box)page.prepend(box);
   const n=box.querySelectorAll('.pp176-chip').length;const c=String(n);
   if(!box.dataset.pp19350){box.dataset.pp19350='1';let shut=false;try{shut=localStorage.getItem('pp19350-missing-shut')==='1'}catch(_){}if(!shut)box.classList.add('pp1739-open');}
   box.classList.toggle('pp1739-has',n>0);
   const h=box.querySelector('.pp176-missing-head');if(h&&h.dataset.n!==c+' otsas')h.dataset.n=c+' otsas';
  }
  const db=document.querySelector('#drawer .drawer-bottom');
  if(db&&ver){for(const t of db.childNodes){if(t.nodeType===3&&/v\d+\.\d+/.test(t.nodeValue)&&!t.nodeValue.includes('v'+ver))t.nodeValue=t.nodeValue.replace(/v\d+(\.\d+)+/,'v'+ver);}}
 }
 // live-status-v155 stops document-capture clicks, so listen on window in capture.
 window.addEventListener('click',e=>{
  const h=e.target instanceof Element&&e.target.closest('#pp176-missing.pp1739-has .pp176-missing-head');if(!h)return;
  e.preventDefault();e.stopPropagation();const open=h.parentElement.classList.toggle('pp1739-open');try{localStorage.setItem('pp19350-missing-shut',open?'0':'1')}catch(_){}
 },true);
 setInterval(tick,1500);setTimeout(tick,300);
 window.PP1739={tick};
})();
