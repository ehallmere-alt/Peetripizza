/* Peetri Pizza 19.92.0 — kitchen design pack, point 3 (owner 24.12): «Valmistamisel» in two columns on a wide screen.
 * The cards stay in #activeOrders in the same order (app-core renders and patches them there); only their grid place is
 * written here: the next card goes under the shorter column, so the two most urgent are always on top.
 * Off: remove «pp-k3» from the class of <html> in dashboard.php. No requests, nothing stored, no animation. */
(function(){
 'use strict';
 const root=document.documentElement;
 if(window.PP19920||!root.classList.contains('pp-k3'))return;
 const MIN=1280,GAP=20;
 let cols=null,box=null,ro=null;const seen=new Set();
 const set=(e,k,v)=>{if(e.style.getPropertyValue(k)!==v)e.style.setProperty(k,v);};
 function clear(){delete box.dataset.k3;for(const c of box.children){c.style.removeProperty('grid-column');c.style.removeProperty('grid-row');}}
 function layout(){
  const w=cols.offsetWidth;if(!w)return; // the page is hidden: keep what there is
  const on=root.classList.contains('pp-k3')&&w>=MIN&&!root.classList.contains('pp1763-col');
  const was=root.classList.contains('pp-k3-on');
  if(was!==on)root.classList.toggle('pp-k3-on',on);
  const cards=[...box.children].filter(c=>c.classList.contains('ordercard'));
  for(const c of seen)if(!cards.includes(c)){ro.unobserve(c);seen.delete(c);}
  for(const c of cards)if(!seen.has(c)){ro.observe(c);seen.add(c);}
  if(!on||!cards.length){clear();return;}
  if(box.dataset.k3!=='1')box.dataset.k3='1';
  const h=cards.map(c=>Math.ceil(c.offsetHeight)); // read all first, then write
  const end=[1,1];
  cards.forEach((c,i)=>{
   if(!h[i])return;
   const k=end[0]<=end[1]?0:1;
   set(c,'grid-column',String(k+1));set(c,'grid-row',end[k]+' / span '+(h[i]+GAP));
   end[k]+=h[i]+GAP;
  });
  if(was!==on)try{window.PP1745?.tick()}catch(_){} // long names are fitted to the new card width
 }
 const safe=()=>{try{layout()}catch(_){}};
 let q=false;
 function later(){if(q)return;q=true;requestAnimationFrame(()=>{q=false;safe();});}
 function start(){
  box=document.getElementById('activeOrders');cols=box&&box.closest('.columns');if(!cols)return;
  ro=new ResizeObserver(safe); // runs before paint: a card that grew never lies over the next one
  ro.observe(cols);
  new MutationObserver(()=>{safe();later();}).observe(box,{childList:true});
  new MutationObserver(later).observe(root,{attributes:true,attributeFilter:['class']});
  safe();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP19920={layout:safe};
})();
