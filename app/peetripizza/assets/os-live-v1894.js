/* Peetri Pizza v18.94 — Robinsoni OS stays live (owner 14.12: «Данные постоянно должны обновляться, заказы суммы и режим
   онлайн»). Täna, Aruanne and Pitseeriad fetch the same page every 20 s and swap only <main> (no reload, no jump, no
   animation); folded parts stay open/closed. v21.0.31: a form with something typed in it stays as it is while the numbers
   around it change, and after an update of the server the page loads itself once (new HTML needs the new styles). Paused while the phone screen is off, refreshed at once when it comes back.
   The top line says «Online · 15:26:40» or «Ühendus puudub · viimati 15:20». Replaces owner-v18490.js here (file kept). */
(()=>{'use strict';
 const main=document.querySelector('main');const badge=document.getElementById('os94-live');
 if(!main||!badge||!window.fetch||!window.DOMParser||document.body.classList.contains('locked'))return;
 const EVERY=20000;let busy=false,last=Date.now(),okAt=Date.now(),tag=''; // v21.0.71: tag = the mark of the page shown now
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
 /* a fold without an id is found by its class and words: by its place alone the wrong one opened when a new block came above it */
 const folds=root=>{const n={},m=new Map();root.querySelectorAll('details').forEach(d=>{const q=d.querySelector('summary');
  const k=d.id?'#'+d.id:d.className+'|'+(q?q.textContent:'').replace(/[\d\s.,:%€▲▼+−-]+/g,' ').trim();n[k]=(n[k]||0)+1;m.set(d.id?k:k+'|'+n[k],d);});return m;};
 function keepFolds(fresh){const was=folds(main);folds(fresh).forEach((d,k)=>{const o=was.get(k);if(o)d.open=o.open;});}
 /* v21.0.31: what a person typed and did not save yet */
 const dirty=f=>[...f.elements].some(x=>x.name&&!/^(hidden|submit|button|reset|fieldset|output)$/.test(x.type)&&(x.type==='file'?x.files.length>0:/^(checkbox|radio)$/.test(x.type)?x.checked!==x.defaultChecked:
  x.options?[...x.options].some(o=>o.defaultSelected)?[...x.options].some(o=>o.selected!==o.defaultSelected):!x.multiple&&x.selectedIndex>0:x.value!==x.defaultValue));
 const mark=f=>[...f.elements].filter(x=>x.type==='hidden'&&x.name&&x.name!=='csrf').map(x=>x.name+'='+x.defaultValue).join('&')+'|'+[...f.elements].filter(x=>x.name&&x.type!=='hidden').map(x=>x.name).join();
 const same=(root,m)=>[...root.querySelectorAll('form')].filter(f=>mark(f)===m);
 /* [the form here, its place in the new page]; null = the new page has no such form, then nothing is changed */
 function typed(fresh){const o=[];for(const f of main.querySelectorAll('form')){if(!dirty(f))continue;const m=mark(f),g=same(fresh,m)[same(main,m).indexOf(f)];if(!g)return null;o.push([f,g]);}return o;}
 const files=d=>[...d.querySelectorAll('link[rel=stylesheet],script[src]')].map(n=>n.getAttribute('href')||n.getAttribute('src')).filter(x=>x.startsWith('../')).join('\n');
 const mine=files(document);let held=0;
 const updated=doc=>{const n=files(doc);if(n===mine)return false;try{if(sessionStorage.getItem('pp-os-files')===n)return false;sessionStorage.setItem('pp-os-files',n);}catch(_){return false;}return true;};
 async function tick(){
  if(busy||document.hidden)return;busy=true;
  const c=new AbortController(),w=setTimeout(()=>c.abort(),15000); // v21.0.31: an answer that never comes stopped the page for good
  try{
   const r=await fetch(location.pathname+location.search,{credentials:'same-origin',cache:'no-store',headers:{'X-PP-Live':'1','X-PP-Have':tag},signal:c.signal});
   if(!r.ok)throw 0;
   if(r.status===204){okAt=Date.now();say(true);return;} // nothing new: nothing is downloaded, read or drawn again
   const doc=new DOMParser().parseFromString(await r.text(),'text/html');
   if(doc.body.classList.contains('locked')){location.reload();return;}
   const fresh=doc.querySelector('main');if(!fresh)throw 0;
   if(main.contains(document.activeElement)&&/^(INPUT|SELECT|TEXTAREA)$/.test(document.activeElement.tagName))return; // typing: wait
   if([...main.querySelectorAll('.pr212 input[type=password]')].some(i=>i.value))return; // 21.0.20: typed passwords, not saved yet
   if(main.querySelector('#muuda42[open]'))return; // v20.44 (139): the owner is choosing the order of Täna
   const sel=getSelection();if(sel&&!sel.isCollapsed&&main.contains(sel.anchorNode)&&held++<6)return;held=0; // text is being copied: up to two minutes
   const keep=typed(fresh);if(!keep)return;
   if(!keep.length&&!document.fullscreenElement&&updated(doc)){location.reload();return;}
   keepFolds(fresh);
   if(fresh.innerHTML!==main.innerHTML){
    keep.forEach(([f,g])=>{f.pp310=true;g.replaceWith(document.adoptNode(f));});
    main.replaceChildren(...Array.from(fresh.childNodes).map(n=>document.adoptNode(n)));
   }
   tag=keep.length?'':r.headers.get('X-PP-Tag')||'';
   head(doc);okAt=Date.now();say(true);
  }catch(_){say(false);}
  finally{clearTimeout(w);busy=false;last=Date.now();}
 }
 say(true);
 setInterval(tick,EVERY);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&Date.now()-last>EVERY)tick();});
 window.addEventListener('online',tick);window.addEventListener('offline',()=>say(false));
})();
