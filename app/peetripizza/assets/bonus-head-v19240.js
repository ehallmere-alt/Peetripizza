/* Peetri Pizza 19.24 — «Boonused» button in the kitchen header (owner 17.12.2026: «бонусы в шапку как статистику»).
 * Looks like the Statistika button. Sits on the left, right after the point name: on the right there is no room
 * between Ooteaeg (centred) and Statistika on tablets. Opens the existing Boonused QR page through
 * PP1775Boonused.open() / the drawer item #pp1775-bonus-menu (kept). No server requests, no new state.
 */
(()=>{'use strict';
const $=id=>document.getElementById(id);
const STAR='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>';
function boot(){
 if($('pp19240-bonus'))return true;
 const head=document.querySelector('.shell>header.topbar'),brand=head?.querySelector('.brandgroup');
 const menu=$('pp1775-bonus-menu'),page=$('pp1775-bonus-page');
 if(!head||!brand||!menu||!page)return false;
 const b=document.createElement('button');
 b.type='button';b.id='pp19240-bonus';b.className='pp19240-bonus';
 b.setAttribute('aria-label','Ava boonused');b.setAttribute('aria-pressed','false');
 b.innerHTML=STAR+'<span class="pp19240-label">Boonused</span>';
 brand.after(b);
 const sync=()=>{const v=String(page.classList.contains('active'));if(b.getAttribute('aria-pressed')!==v)b.setAttribute('aria-pressed',v);};
 b.addEventListener('click',()=>{
  if(window.PP1775Boonused?.open)window.PP1775Boonused.open();else menu.click();
  sync();
 });
 new MutationObserver(sync).observe(page,{attributes:true,attributeFilter:['class']});
 sync();
 // Placed (absolute, like Ooteaeg) right after the point name. Must not touch Ooteaeg in the middle:
 // with label → only the star → hidden (narrow portrait screens; the drawer still has «Boonused QR»).
 const fit=()=>{
  const parts=['pp1754-wminus','pp1722-wait'].map($).filter(e=>e&&e.getClientRects().length);
  const anchors=[...brand.children].filter(e=>e.getClientRects().length&&e.getBoundingClientRect().width>0);
  b.classList.remove('pp19240-icon');b.hidden=false;
  if(!anchors.length)return;
  const hr=head.getBoundingClientRect();
  const x=Math.max(...anchors.map(e=>e.getBoundingClientRect().right))-hr.left+14;
  b.style.setProperty('--pp19240-x',Math.round(x)+'px');
  if(!parts.length)return;
  const limit=Math.min(...parts.map(e=>e.getBoundingClientRect().left))-8;
  const ok=()=>b.getBoundingClientRect().right<=limit;
  if(ok())return;
  b.classList.add('pp19240-icon');
  if(ok())return;
  b.hidden=true;
 };
 let raf=0;const later=()=>{cancelAnimationFrame(raf);raf=requestAnimationFrame(fit);};
 addEventListener('resize',later);addEventListener('orientationchange',later);addEventListener('load',later);
 document.fonts?.ready?.then(later);
 fit();setTimeout(later,1000);setTimeout(later,3000);
 return true;
}
if(!boot()){let n=0;const t=setInterval(()=>{if(boot()||++n>40)clearInterval(t);},250);}
})();
