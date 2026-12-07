/* Peetri Pizza v18.61 — Omaniku keskus: one small tooltip for chart parts with data-tip (hover with a mouse, tap on a
   phone or tablet). Delegated on document, so it keeps working after Täna refreshes itself every minute. No animation. */
(()=>{'use strict';
 const tip=document.getElementById('pp1861-tip');if(!tip)return;
 let cur=null;
 function show(el,x,y){
  const t=el.getAttribute('data-tip');if(!t){hide();return;}
  cur=el;tip.textContent=t;tip.hidden=false;
  const w=tip.offsetWidth,h=tip.offsetHeight,vw=document.documentElement.clientWidth;
  let left=Math.min(Math.max(8,x-w/2),vw-w-8),top=y-h-14;if(top<8)top=y+18;
  tip.style.left=left+'px';tip.style.top=top+'px';
 }
 function hide(){cur=null;tip.hidden=true;}
 document.addEventListener('pointermove',ev=>{
  if(ev.pointerType!=='mouse')return;
  const el=ev.target instanceof Element?ev.target.closest('[data-tip]'):null;
  if(el)show(el,ev.clientX,ev.clientY);else if(cur)hide();
 },{passive:true});
 document.addEventListener('click',ev=>{
  const el=ev.target instanceof Element?ev.target.closest('[data-tip]'):null;
  if(el&&el!==cur)show(el,ev.clientX,ev.clientY);else hide();
 });
 window.addEventListener('scroll',()=>{if(cur)hide();},{passive:true});
})();
