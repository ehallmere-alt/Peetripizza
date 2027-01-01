/* Peetri Pizza v18.43 — owner: «Taigna tellimus как будто на другом сайте заказывается в другом окне».
 * Taigna tellimine opens INSIDE the kitchen app now: same header, LIVE and the new-order sound keep running.
 * dough.php itself is unchanged (it is loaded in a frame with ?embed=1, which only hides its own header),
 * so saving, history and the 15:05 rules work exactly as before.
 * Safety: if the frame cannot show the page (server blocks frames, error, 8 s without the page)
 * the app goes to dough.php as before. Unsaved amounts are kept when you switch to another page. */
(function(){
 'use strict';
 if(window.PP1843Dough)return;
 const SRC='dough.php?embed=1';
 let page=null,frame=null,ready=false,failed=false,timer=0;
 const isDoughLink=a=>{try{const u=new URL(a.getAttribute('href')||'',location.href);return u.origin===location.origin&&/\/dough\.php$/.test(u.pathname)&&!u.search;}catch(_){return false;}};
 function fallback(){failed=true;clearTimeout(timer);location.href='dough.php';}
 function check(){
  try{const d=frame&&frame.contentDocument;if(d&&d.getElementById('items')){ready=true;clearTimeout(timer);page.classList.add('pp1843-ready');return;}}catch(_){}
  fallback();
 }
 function fit(){
  if(!frame||!page.classList.contains('active'))return;
  const r=frame.getBoundingClientRect(),top=r.top+window.scrollY,k=frame.offsetHeight?r.height/frame.offsetHeight||1:1; // v21.0.60: k = CSS zoom of a computer, the frame ended early at 80 %
  frame.style.height=Math.max(520,Math.round((window.innerHeight-Math.min(top,window.innerHeight*0.45)-12)/k))+'px';
 }
 function build(){
  if(page)return true;
  const anchor=document.getElementById('settingsPage');if(!anchor||!anchor.parentElement)return false;
  page=document.createElement('section');page.id='pp1843-dough-page';page.className='page';page.setAttribute('aria-label','Taigna tellimine');
  frame=document.createElement('iframe');frame.id='pp1843-dough-frame';frame.title='Taigna tellimine';frame.setAttribute('loading','eager');
  frame.addEventListener('load',()=>{if(!failed&&!ready&&frame.getAttribute('src'))check();}); // the empty frame's first load is ignored
  page.appendChild(frame);anchor.parentElement.insertBefore(page,anchor.nextSibling);
  new MutationObserver(()=>{if(!page.classList.contains('active'))document.querySelectorAll('a.navitem.pp1843-active').forEach(a=>a.classList.remove('pp1843-active','active'));}).observe(page,{attributes:true,attributeFilter:['class']});
  return true;
 }
 function open(){
  if(failed||!build())return false;
  const settings=document.querySelector('button[data-page="settings"]');if(!settings)return false;
  settings.click(); // the app's own navigation: closes the menu, hides the order view, etc.
  document.querySelectorAll('.page').forEach(n=>n.classList.toggle('active',n===page));
  document.querySelectorAll('[data-page],#pp1775-bonus-menu').forEach(n=>n.classList.remove('active'));
  document.querySelectorAll('#drawer a.navitem').forEach(a=>{if(isDoughLink(a))a.classList.add('active','pp1843-active');});
  const t=document.getElementById('pageTitle'),s=document.getElementById('pageSubtitle');
  if(t)t.innerHTML='Taigna tellimine<span class="period">.</span>';if(s)s.textContent='Vali kogused ja salvesta. Tellimused jäävad selle köögi rakendusse.';
  if(!frame.getAttribute('src')){frame.setAttribute('src',SRC);timer=setTimeout(()=>{if(!ready)check();},8000);}
  window.scrollTo({top:0});requestAnimationFrame(fit);setTimeout(fit,400);
  return true;
 }
 // window capture: live-status-v155 stops some clicks on document, so we listen before it
 window.addEventListener('click',e=>{
  if(e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
  const a=e.target&&e.target.closest?e.target.closest('a[href]'):null;if(!a||!isDoughLink(a)||a.target==='_blank')return;
  if(open()){e.preventDefault();e.stopPropagation();}
 },true);
 window.addEventListener('resize',fit);
 // v20.14.0: the site only tells today's dough orders, so the kitchen reads them now and then (GET api/dough-site.php keeps
 // the day for the history) — also when nobody opens this page or the order went in after the 14:00 reminder.
 const keepDay=()=>{fetch('api/dough-site.php',{credentials:'same-origin',cache:'no-store'}).catch(()=>{});};
 setTimeout(keepDay,20000);setInterval(keepDay,30*60000);
 window.PP1843Dough=Object.freeze({open,isReady:()=>ready});
})();
