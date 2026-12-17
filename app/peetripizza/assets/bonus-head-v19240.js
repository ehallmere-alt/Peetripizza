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
 // Placed (absolute, like Ooteaeg) after the point name, never touching Ooteaeg in the middle. Tries, in order:
 // 1 both with labels, 2 both icons, 3 both icons in the logo's place (logo hidden), 4 only the star (original Statistika
 // stays on the right), 5 phone: the star in the logo's place, 6 hidden (the drawer keeps «Boonused QR» and «Statistika»).
 // Positions are measured on screen; the header can be scaled (Ekraani suurus), so «left» is corrected by that scale.
 const logo=brand.querySelector('.pp116-logo');
 const setX=(el,x)=>{
  const hl=head.getBoundingClientRect().left;
  el.style.setProperty('--pp19240-x',Math.round(x)+'px');
  const got=el.getBoundingClientRect().left-hl;
  if(x>0&&got>0&&Math.abs(got-x)>1)el.style.setProperty('--pp19240-x',Math.round(x*x/got)+'px');
 };
 const fit=()=>{
  const parts=['pp1754-wminus','pp1722-wait'].map($).filter(e=>e&&e.getClientRects().length);
  head.classList.remove('pp19240-nologo','pp19240-pair');
  for(const el of [b,s])if(el){el.classList.remove('pp19240-icon','pp19240-onlogo','pp19240-small');el.hidden=false;}
  if(s)s.hidden=true;
  const anchors=[...brand.children].filter(e=>e.getClientRects().length&&e.getBoundingClientRect().width>0);
  if(!anchors.length)return;
  const hr=head.getBoundingClientRect(),k=(hr.height/head.offsetHeight)||1,gap=14*k;
  const x0=Math.max(...anchors.map(e=>e.getBoundingClientRect().right))-hr.left+gap;
  const limit=parts.length?Math.min(...parts.map(e=>e.getBoundingClientRect().left))-4:Infinity;
  const last=()=>(s&&!s.hidden?s:b).getBoundingClientRect().right;
  const pair=icon=>{
   for(const el of [b,s])el.classList.toggle('pp19240-icon',icon);
   s.hidden=false;head.classList.add('pp19240-pair');
   setX(b,x0);setX(s,b.getBoundingClientRect().right-hr.left+8*k);
   return last()<=limit;
  };
  const onLogo=logo&&logo.getClientRects().length?logo.getBoundingClientRect():null;
  if(s&&stats.getClientRects().length){
   if(pair(false)||pair(true))return;
   if(onLogo){ // narrow tablet: both icons in the logo's place
    head.classList.add('pp19240-nologo');for(const el of [b,s])el.classList.add('pp19240-onlogo','pp19240-small');
    const mb=$('menuBtn')?.getBoundingClientRect(),sx=Math.min(onLogo.left,mb&&mb.width?mb.right+6*k:onLogo.left);
    setX(b,sx-hr.left);setX(s,b.getBoundingClientRect().right-hr.left+4*k);
    if(last()<=limit+4)return;
    head.classList.remove('pp19240-nologo');for(const el of [b,s])el.classList.remove('pp19240-onlogo','pp19240-small','pp19240-icon');
   }
   s.hidden=true;head.classList.remove('pp19240-pair');
  }
  setX(b,x0);
  if(last()<=limit)return;
  b.classList.add('pp19240-icon');
  if(last()<=limit)return;
  if(onLogo){
   const lx=onLogo.left-hr.left;
   head.classList.add('pp19240-nologo');b.classList.add('pp19240-onlogo');setX(b,lx);
   if(last()<=Math.max(onLogo.right,limit)+1)return;
   head.classList.remove('pp19240-nologo');b.classList.remove('pp19240-onlogo');
  }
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
