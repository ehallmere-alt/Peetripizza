/* Peetri Pizza 19.24 — «Boonused» button in the kitchen header (owner 17.12.2026: «бонусы в шапку как статистику»).
 * 19.32 — owner 17.12: «иконки бонусов и статистики рядом поставь». Boonused and Statistika stand side by side on the left,
 * right after the point name (on the right there is no room between Ooteaeg and LIVE on tablets).
 * The Statistika button here is a twin (#pp19240-stats) that clicks the original #pp171-stats; the original only gets hidden
 * while the twin is shown (ops-v1722 and others keep finding it in .top-right). No server requests, no new state.
 */
(()=>{'use strict';
const $=id=>document.getElementById(id);
const STAR='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>';
const BARS='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 19v-6M12 19V5M18 19v-9"/></svg>';
function boot(){
 if($('pp19240-bonus'))return true;
 const head=document.querySelector('.shell>header.topbar'),brand=head?.querySelector('.brandgroup');
 const menu=$('pp1775-bonus-menu'),page=$('pp1775-bonus-page'),stats=$('pp171-stats'),statsPage=$('statisticsPage');
 if(!head||!brand||!menu||!page)return false;
 const mk=(id,icon,label,aria)=>{const x=document.createElement('button');x.type='button';x.id=id;x.className='pp19240-btn';
  x.setAttribute('aria-label',aria);x.setAttribute('aria-pressed','false');x.innerHTML=icon+'<span class="pp19240-label">'+label+'</span>';return x;};
 const b=mk('pp19240-bonus',STAR,'Boonused','Ava boonused');
 const s=stats&&statsPage?mk('pp19240-stats',BARS,'Statistika','Ava statistika'):null;
 brand.after(b);if(s)b.after(s);
 const sync=()=>{
  const v=String(page.classList.contains('active'));if(b.getAttribute('aria-pressed')!==v)b.setAttribute('aria-pressed',v);
  if(s){const w=String(statsPage.classList.contains('active'));if(s.getAttribute('aria-pressed')!==w)s.setAttribute('aria-pressed',w);}
 };
 b.addEventListener('click',()=>{if(window.PP1775Boonused?.open)window.PP1775Boonused.open();else menu.click();sync();});
 if(s)s.addEventListener('click',()=>{stats.click();sync();});
 new MutationObserver(sync).observe(page,{attributes:true,attributeFilter:['class']});
 if(s)new MutationObserver(sync).observe(statsPage,{attributes:true,attributeFilter:['class']});
 sync();
 // Placed (absolute, like Ooteaeg) after the point name, never touching Ooteaeg. 20.70.2 (owner 26.12 «надо чтоб помещалось и бонусы
 // и статистика»): both buttons on every screen, and the logo is never covered, it shows the connection. Tries, in order:
 // 1 both with labels, 2 both icons, 3 both icons without the point name, 4 the same, smaller (phones).
 // Positions are measured on screen; the header can be scaled (Ekraani suurus), so «left» is corrected by that scale.
 const setX=(el,x)=>{
  const hl=head.getBoundingClientRect().left;
  el.style.setProperty('--pp19240-x',Math.round(x)+'px');
  const got=el.getBoundingClientRect().left-hl;
  if(x>0&&got>0&&Math.abs(got-x)>1)el.style.setProperty('--pp19240-x',Math.round(x*x/got)+'px');
 };
 const fit=()=>{
  const all=s?[b,s]:[b];
  head.classList.remove('pp19240-noname');head.classList.toggle('pp19240-pair',!!s);
  for(const el of all){el.classList.remove('pp19240-icon','pp19240-small');el.hidden=false;}
  const parts=['pp1754-wminus','pp1722-wait'].map($).filter(e=>e&&e.getClientRects().length);
  const hr=head.getBoundingClientRect(),k=(hr.height/head.offsetHeight)||1;
  const limit=parts.length?Math.min(...parts.map(e=>e.getBoundingClientRect().left))-4*k:Infinity;
  const put=(gap,between)=>{
   const right=[...brand.children].filter(e=>e.id!=='pp2063-mark'&&e.getClientRects().length).map(e=>e.getBoundingClientRect()).filter(r=>r.width>0).map(r=>r.right);
   if(!right.length)return true;
   let x=Math.max(...right)-hr.left+gap*k;
   for(const el of all){setX(el,x);x=el.getBoundingClientRect().right-hr.left+between*k;}
   return all[all.length-1].getBoundingClientRect().right<=limit+1;
  };
  if(put(14,8))return;
  for(const el of all)el.classList.add('pp19240-icon');
  if(put(14,8))return;
  head.classList.add('pp19240-noname');
  if(put(8,6))return;
  for(const el of all)el.classList.add('pp19240-small');
  put(5,4);
 };
 let raf=0;const later=()=>{cancelAnimationFrame(raf);raf=requestAnimationFrame(fit);};
 addEventListener('resize',later);addEventListener('orientationchange',later);addEventListener('load',later);
 document.fonts?.ready?.then(later);
 fit();setTimeout(later,1000);setTimeout(later,3000);
 return true;
}
if(!boot()){let n=0;const t=setInterval(()=>{if(boot()||++n>40)clearInterval(t);},250);}
})();
