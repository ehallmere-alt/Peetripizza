/* Peetri Pizza v18.94 — Robinsoni OS stays live (owner 14.12: «Данные постоянно должны обновляться, заказы суммы и режим
   онлайн»). Täna, Aruanne and Pitseeriad fetch the same page every 20 s and swap only <main> (no reload, no jump, no
   animation); folded parts stay open/closed. Paused while the phone screen is off, refreshed at once when it comes back.
   The top line says «Online · 15:26:40» or «Ühendus puudub · viimati 15:20». Replaces owner-v18490.js here (file kept). */
(()=>{'use strict';
 const main=document.querySelector('main');const badge=document.getElementById('os94-live');
 if(!main||!badge||!window.fetch||!window.DOMParser||document.body.classList.contains('locked'))return;
 const EVERY=20000;let busy=false,last=Date.now(),okAt=Date.now();
 // v19.59: the one-line header (data-st) says «2/2 töötab · 10:11» — no seconds; € today and the bell follow every refresh
 const st=('st' in badge.dataset);const pre=()=>badge.dataset.st||'Online';
 const hm=t=>new Date(t).toLocaleTimeString('et-EE',st?{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}:{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit',second:'2-digit'});
 function say(ok){badge.classList.toggle('off',!ok);
  const em=st&&badge.querySelector('em');if(em&&ok){badge.querySelector('span').textContent=pre();em.textContent=' · '+hm(okAt);return;}
  if(em)em.textContent='';badge.querySelector('span').textContent=ok?pre()+' · '+hm(okAt):'Ühendus puudub · viimati '+hm(okAt);}
 function head(doc){if(!st)return;try{
  const nb=doc.getElementById('os94-live');if(nb){badge.dataset.st=nb.dataset.st||'';['bad58','no216'].forEach(c=>badge.classList.toggle(c,nb.classList.contains(c)));}
  ['h58-eur','h58-bell'].forEach(id=>{const o=document.getElementById(id),n=doc.getElementById(id);if(o&&n&&!o.open&&o.outerHTML!==n.outerHTML)o.replaceWith(document.importNode(n,true));});
 }catch(_){}}
 function keepFolds(fresh){
  const was=Array.from(main.querySelectorAll('details'));const now=Array.from(fresh.querySelectorAll('details'));
  const byId=new Map(was.filter(d=>d.id).map(d=>[d.id,d.open]));
  now.forEach((d,i)=>{if(d.id&&byId.has(d.id))d.open=byId.get(d.id);else if(!d.id&&was[i]&&!was[i].id)d.open=was[i].open;});
 }
 async function tick(){
  if(busy||document.hidden)return;busy=true;
  try{
   const r=await fetch(location.pathname+location.search,{credentials:'same-origin',cache:'no-store',headers:{'X-PP-Live':'1'}});
   if(!r.ok)throw 0;
   const doc=new DOMParser().parseFromString(await r.text(),'text/html');
   if(doc.body.classList.contains('locked')){location.reload();return;}
   const fresh=doc.querySelector('main');if(!fresh)throw 0;
   if(main.contains(document.activeElement)&&/^(INPUT|SELECT|TEXTAREA)$/.test(document.activeElement.tagName))return; // typing: wait
   if([...main.querySelectorAll('.pr212 input[type=password]')].some(i=>i.value))return; // 21.0.20: typed passwords, not saved yet
   if(main.querySelector('#muuda42[open]'))return; // v20.44 (139): the owner is choosing the order of Täna
   keepFolds(fresh);
   if(fresh.innerHTML!==main.innerHTML)main.replaceChildren(...Array.from(fresh.childNodes).map(n=>document.importNode(n,true)));
   head(doc);okAt=Date.now();say(true);
  }catch(_){say(false);}
  finally{busy=false;last=Date.now();}
 }
 say(true);
 setInterval(tick,EVERY);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&Date.now()-last>EVERY)tick();});
 window.addEventListener('online',tick);window.addEventListener('offline',()=>say(false));
})();
