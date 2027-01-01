/* Peetri Pizza 18.16 — owner 28.11 "все" (pack of six). Look only: classes, order on screen, one label. Nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1916)return;window.PP1916=1;
 const orderOf=id=>{try{if(typeof shownOrders==='function')return shownOrders().find(o=>String(o.id)===String(id))||null;}catch(_){}return null;};
 const pad=n=>String(n).padStart(2,'0');
 const todayKey=()=>{try{const k=new Date().toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});if(/^\d{4}-\d\d-\d\d$/.test(k))return k.slice(2).replace(/-/g,'');}catch(_){}const d=new Date();return pad(d.getFullYear()%100)+pad(d.getMonth()+1)+pad(d.getDate());};
 // 3 — today's orders: only the day's number ("5"); yesterday/tomorrow keep the small date. Text stays the same.
 function today(){
  const k=todayKey();
  for(const el of document.querySelectorAll('.pp1914-num')){
   const raw=el.dataset.pp1914||'';const on=raw.replace(/^#/,'').slice(0,6)===k;
   if(el.classList.contains('pp1916-today')!==on)el.classList.toggle('pp1916-today',on);
  }
 }
 // 1 — Väljastus: customer pickups first, couriers below, each group with a small heading (CSS order; sorting inside a group stays)
 function groups(){
  const list=document.getElementById('pp155-station-list');if(!list)return;
  let firstK=null,firstC=null,hasK=false;
  for(const a of list.querySelectorAll('.pp155-station-order')){
   const btn=a.querySelector('[data-pp155-pickup]');const o=btn&&orderOf(btn.dataset.pp155Pickup);
   const k=!!(o&&o.serving==='delivery');
   if(a.classList.contains('pp1916-k')!==k)a.classList.toggle('pp1916-k',k);
   if(a.hidden||a.style.display==='none')continue;
   if(k){hasK=true;if(!firstK)firstK=a;}else if(!firstC)firstC=a;
  }
  for(const a of list.querySelectorAll('.pp1916-first')){if(a!==firstK&&a!==firstC)a.classList.remove('pp1916-first');}
  // headings only when both groups are on screen
  for(const a of [firstK,firstC])if(a){const on=!!(firstK&&firstC);if(a.classList.contains('pp1916-first')!==on)a.classList.toggle('pp1916-first',on);}
  list.classList.toggle('pp1916-grouped',hasK);
 }
 // 5 — ready card: wait colour, grey under 30 min, amber 30+, red 60+ (no blinking)
 function minutesOf(t){t=String(t||'');if(/üle\s*2\s*h/i.test(t))return 120;const h=+((t.match(/(\d+)\s*h\b/)||[])[1]||0),m=+((t.match(/(\d+)\s*min/)||[])[1]||0);return h*60+m;}
 function waits(){
  for(const c of document.querySelectorAll('#ordersPage .pp112-done-card')){
   const picked=c.matches('.pp154-picked');
   let n=0;if(!picked)for(const el of c.querySelectorAll('.pp1730-wait,.pp154-pickup-tag'))n=Math.max(n,minutesOf(el.textContent));
   const cls=picked?'':(n>=60?'pp1916-w60':(n>=30?'pp1916-w30':'pp1916-w0'));
   for(const x of ['pp1916-w0','pp1916-w30','pp1916-w60'])if(c.classList.contains(x)!==(x===cls))c.classList.toggle(x,x===cls);
  }
 }
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;for(const f of [today,groups,waits]){try{f()}catch(_){}}});};
 new MutationObserver(run).observe(document.body||document.documentElement,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','style']});
 setInterval(run,15000);run();
})();
