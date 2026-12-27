/* Peetri Pizza v19.0 — Robinsoni OS «люкс» (owner 14.12, all six).
   (2) money and counts run up to their value once when a page opens (0.8 s); on the 20 s live refresh a changed
       number glides from the old value to the new one (0.5 s). Never blinks.
   (3) charts draw once on open (CSS under body.intro99); a gold ruler follows the finger / mouse on the day chart.
   (4) the tab pill slides to the tab you press, the page slides in from that side, calm grey blocks while it loads,
       on the phone a sideways swipe opens the next / previous tab.
   (5) the pizzeria strip on the phone keeps its place when Täna refreshes itself.
   (6) Bränd: tap a colour to copy its code, print button.
   Everything is skipped when the phone asks for less motion. Nothing here talks to the server. */
(()=>{'use strict';
 const body=document.body;if(!body||!body.classList.contains('os93'))return;
 const main=document.querySelector('main.in');
 const calm=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const tabs=document.querySelector('.band .tabs');
 const links=tabs?Array.from(tabs.querySelectorAll('a[href]')).filter(a=>getComputedStyle(a).display!=='none'):[]; // v19.3: phone hides Tainas/Bränd behind Veel
 const curIdx=links.map(a=>a.getAttribute('aria-current')).lastIndexOf('page'); // v20.96: Tainas is lit, not Pitseeriad it lives in
 const KEY='os99-tab';

 /* ---------- (4) pill + slide in from the side we came from ---------- */
 let pill=null;
 function place(a,instant){
  if(!pill||!a)return;
  const phone=window.matchMedia('(max-width:720px)').matches;
  pill.style.borderRadius=phone?'12px':'';pill.style.background=phone?'var(--forest2,#164d36)':'';
  if(instant)pill.style.transition='none';
  pill.style.width=a.offsetWidth+'px';pill.style.height=a.offsetHeight+'px';pill.style.top=a.offsetTop+'px';pill.style.left='0px';
  pill.style.transform='translateX('+a.offsetLeft+'px)';
  if(instant){void pill.offsetWidth;pill.style.transition='';}
 }
 if(tabs&&curIdx>=0){
  pill=document.createElement('span');pill.className='pill99';pill.setAttribute('aria-hidden','true');
  tabs.insertBefore(pill,tabs.firstChild);tabs.classList.add('p99');
  let from=-1;try{from=parseInt(sessionStorage.getItem(KEY)||'-1',10);}catch(_){}
  if(!calm&&from>=0&&from!==curIdx&&links[from]){
   place(links[from],true);requestAnimationFrame(()=>requestAnimationFrame(()=>place(links[curIdx])));
   body.style.setProperty('--dx99',(from<curIdx?28:-28)+'px');body.classList.add('slide99');
   setTimeout(()=>body.classList.remove('slide99'),450);
  }else place(links[curIdx],true);
  try{sessionStorage.setItem(KEY,String(curIdx));}catch(_){}
  window.addEventListener('resize',()=>place(links[curIdx],true));
  if(document.fonts&&document.fonts.ready)document.fonts.ready.then(()=>place(links[curIdx],true));
  links.forEach((a,i)=>a.addEventListener('click',ev=>{
   if(ev.defaultPrevented||ev.button!==0||ev.metaKey||ev.ctrlKey||ev.shiftKey||ev.altKey||i===curIdx)return;
   try{sessionStorage.setItem(KEY,String(curIdx));}catch(_){}
   if(calm)return;
   place(a);
   // the next page usually comes in well under a second; grey blocks only if it takes longer than 0.25 s
   setTimeout(()=>{if(main&&document.visibilityState==='visible')main.classList.add('wait99');},250);
  }));
  // back / forward from the browser cache: no leftovers
  window.addEventListener('pageshow',ev=>{if(ev.persisted){main&&main.classList.remove('wait99');place(links[curIdx],true);}});
 }

 /* swipe between tabs on the phone */
 if(tabs&&curIdx>=0&&main&&'ontouchstart' in window){
  let sx=0,sy=0,st=0,ok=false;
  const scroller=el=>{for(let n=el;n&&n!==main;n=n.parentElement){const cs=getComputedStyle(n);if(/(auto|scroll)/.test(cs.overflowX)&&n.scrollWidth>n.clientWidth+2)return true;
   if(/^(INPUT|SELECT|TEXTAREA|BUTTON|svg)$/i.test(n.tagName)||n.closest&&n.closest('svg,table,form,.points'))return true;}return false;};
  main.addEventListener('touchstart',ev=>{if(ev.touches.length!==1){ok=false;return;}const t=ev.touches[0];sx=t.clientX;sy=t.clientY;st=Date.now();ok=!scroller(ev.target);},{passive:true});
  main.addEventListener('touchend',ev=>{
   if(!ok)return;ok=false;const t=ev.changedTouches[0];const dx=t.clientX-sx,dy=t.clientY-sy;
   if(Date.now()-st>700||Math.abs(dx)<90||Math.abs(dx)<Math.abs(dy)*2.2)return;
   const next=links[curIdx+(dx<0?1:-1)];if(next)next.click();
  },{passive:true});
 }

 /* ---------- (2) numbers ---------- */
 const NUM=/-?\d(?:[\d\s  ]*\d)?(?:,\d+)?/;
 function parse(s){const m=s.match(NUM);if(!m)return null;const raw=m[0];const dec=(raw.split(',')[1]||'').length;
  const v=parseFloat(raw.replace(/[\s  ]/g,'').replace(',','.'));return isFinite(v)?{v,dec,raw,idx:m.index}:null;}
 function fmt(v,dec){const p=v.toFixed(dec).split('.');p[0]=p[0].replace(/\B(?=(\d{3})+(?!\d))/g,' ');return p.join(',');}
 function textNode(el){const w=document.createTreeWalker(el,NodeFilter.SHOW_TEXT,{acceptNode:n=>/\d/.test(n.nodeValue)?NodeFilter.FILTER_ACCEPT:NodeFilter.FILTER_SKIP});
  // only the number itself, not the small ▲ % chips inside
  let n;while((n=w.nextNode())){if(!n.parentElement.closest('.dl,.dl69,small,.vs69,[class*="delta"]'))return n;}return null;}
 const SEL='.hero .big,.hero .facts dd,.point .today b,.kpis92 .kpi b';
 const last=new Map();
 function keyOf(el,i){return (el.closest('.point')?'p:'+(el.closest('.point').querySelector('h3')||{}).textContent:'')+'|'+el.className+'|'+i+'|'+location.search;}
 function run(el,node,from,to,dec,ms){
  const pre=node.nodeValue.slice(0,to.idx),post=node.nodeValue.slice(to.idx+to.raw.length);
  const t0=performance.now();const ease=x=>1-Math.pow(1-x,3);
  function step(now){const k=Math.min(1,(now-t0)/ms);const v=from+(to.v-from)*ease(k);
   node.nodeValue=pre+fmt(k<1?v:to.v,dec)+post;if(k<1)requestAnimationFrame(step);else node.nodeValue=pre+to.raw+post;}
  requestAnimationFrame(step);
 }
 function numbers(first){
  if(!main)return;const els=Array.from(main.querySelectorAll(SEL));
  els.forEach((el,i)=>{const node=textNode(el);if(!node)return;const to=parse(node.nodeValue);if(!to)return;
   const k=keyOf(el,i);const prev=last.get(k);last.set(k,to.v);
   if(calm)return;
   if(first){if(to.v!==0)run(el,node,0,to,to.dec,800);}
   else if(prev!==undefined&&prev!==to.v)run(el,node,prev,to,to.dec,500);
  });
 }

 /* ---------- (3) charts: once on open ---------- */
 function intro(){
  if(calm||!main)return;
  main.querySelectorAll('svg.cum96 .today,svg.spark99 .l').forEach(p=>p.setAttribute('pathLength','1'));
  main.querySelectorAll('svg.cols').forEach(svg=>{const xs=[];svg.querySelectorAll('.bar').forEach(b=>{const bb=b.getBBox?b.getBBox():null;const x=bb?Math.round(bb.x):0;if(!xs.includes(x))xs.push(x);b.style.setProperty('--i99',String(xs.indexOf(x)));});});
  main.querySelectorAll('.points>.point,.kpis92>.kpi').forEach((c,i)=>c.style.setProperty('--i99',String(Math.min(i,8))));
  body.classList.add('intro99');
  // afterwards leave <main> exactly as the server sent it, so the live refresh only swaps when something changed
  setTimeout(()=>{body.classList.remove('intro99');
   main.querySelectorAll('[pathLength]').forEach(p=>p.removeAttribute('pathLength'));
   main.querySelectorAll('[style*="--i99"]').forEach(n=>{n.style.removeProperty('--i99');if(!n.getAttribute('style'))n.removeAttribute('style');});},2200);
 }

 /* gold ruler on the day chart */
 const NS='http://www.w3.org/2000/svg';
 function pts(path){if(!path)return [];const d=path.getAttribute('d')||'';const o=[];d.replace(/[ML]\s*([\d.]+)\s+([\d.]+)/g,(_,x,y)=>{o.push([+x,+y]);return '';});return o;}
 function ruler(hit){
  const svg=hit.ownerSVGElement;if(!svg||!svg.classList.contains('cum96'))return;
  clearRuler(svg);
  const x=+hit.getAttribute('x')+(+hit.getAttribute('width'));const top=+hit.getAttribute('y');const h=+hit.getAttribute('height');
  const all=pts(svg.querySelector('.today')).concat(pts(svg.querySelector('.fc96')));
  let best=null;all.forEach(p=>{if(!best||Math.abs(p[0]-x)<Math.abs(best[0]-x))best=p;});
  const l=document.createElementNS(NS,'line');l.setAttribute('class','ruler99');l.setAttribute('x1',x);l.setAttribute('x2',x);l.setAttribute('y1',top);l.setAttribute('y2',top+h);svg.appendChild(l);
  if(best&&Math.abs(best[0]-x)<2){const c=document.createElementNS(NS,'circle');c.setAttribute('class','rdot99');c.setAttribute('cx',best[0]);c.setAttribute('cy',best[1]);c.setAttribute('r','6');svg.appendChild(c);}
 }
 function clearRuler(svg){(svg||document).querySelectorAll('.ruler99,.rdot99').forEach(n=>n.remove());}
 document.addEventListener('pointermove',ev=>{if(ev.pointerType!=='mouse')return;const h=ev.target instanceof Element?ev.target.closest('svg.cum96 .hit'):null;if(h)ruler(h);else clearRuler();},{passive:true});
 document.addEventListener('click',ev=>{const h=ev.target instanceof Element?ev.target.closest('svg.cum96 .hit'):null;if(h)ruler(h);else clearRuler();});

 /* ---------- (5) keep the phone strip in place over the live refresh ---------- */
 let stripX=0;
 function watchStrip(){const s=main&&main.querySelector('.points');if(!s)return;if(stripX)s.scrollLeft=stripX;s.addEventListener('scroll',()=>{stripX=s.scrollLeft;},{passive:true});}

 /* ---------- (6) Bränd ---------- */
 document.addEventListener('click',ev=>{
  const t=ev.target instanceof Element?ev.target:null;if(!t)return;
  if(t.closest('[data-bb99-print]')){window.print();return;}
  const c=t.closest('[data-bb99-copy]');
  if(c){const v=c.getAttribute('data-bb99-copy');const done=()=>{c.classList.add('ok');setTimeout(()=>c.classList.remove('ok'),1200);};
   if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(v).then(done,()=>{});}
 });

 /* start + follow the 20 s live refresh (os-live-v1894.js swaps the children of <main>) */
 numbers(true);intro();watchStrip();
 if(main&&window.MutationObserver){let q=0;new MutationObserver(()=>{if(q)return;q=requestAnimationFrame(()=>{q=0;numbers(false);watchStrip();});}).observe(main,{childList:true});}
})();
