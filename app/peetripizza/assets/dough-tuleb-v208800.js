/* Peetri Pizza 20.88 — Taigna tellimine: how much dough comes today or tomorrow, on top of the page, so the next shift
 * knows (owner 27.12). Data: `coming` of api/dough.php. The page stays open for days inside the kitchen app, so it is
 * read again every minute and when the screen wakes up. Read only. */
(function(){
 'use strict';
 if(window.PP2088)return;window.PP2088=1;
 const WD=['pühapäeval','esmaspäeval','teisipäeval','kolmapäeval','neljapäeval','reedel','laupäeval'];
 const el=(t,c,x)=>{const n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n;};
 const day=s=>{const [y,m,d]=String(s).split('-').map(Number);return WD[new Date(Date.UTC(y,m-1,d)).getUTCDay()]+' '+d+'.'+m;};
 const DAY=s=>{const [y,m,d]=String(s).split('-').map(Number);return ['Pühapäev','Esmaspäev','Teisipäev','Kolmapäev','Neljapäev','Reede','Laupäev'][new Date(Date.UTC(y,m-1,d)).getUTCDay()]+' '+d+'.'+m;};
 const box=el('section');box.id='pp2088';box.hidden=true;box.setAttribute('aria-label','Tulev tainas');
 const at=document.getElementById('cutoff');if(at)at.before(box);else document.querySelector('main')?.prepend(box);
 let shown='';
 function card(c){
  const now=c.when==='today',a=el('article','cm88'+(now?' now88':''));
  a.append(el('h2','',now?'Täna tuleb tainas':'Homme tuleb tainas'));
  a.append(el('p','',(now?'Tellitud eile':'Tellitud täna')+(c.time?' kell '+c.time:'')+(now?'':', kohale '+day(c.day))));
  const ul=el('ul');
  for(const i of c.items||[]){const li=el('li'),q=el('b','',i.n+(i.unit?' '+i.unit:''));li.append(el('span','',i.name),q);if(i.sub)q.append(el('small','',i.sub));ul.append(li);}
  a.append(ul);return a;
 }
 function paint(d){
  const c=d.coming;if(!c)return;
  const key=JSON.stringify([c,d.order_day,d.holiday||null]);if(key===shown)return;shown=key;
  box.replaceChildren(...(c.list||[]).map(card));
  // 21.0.37: an order day on a public holiday (first: Fri 1.1). We do not know where it moves, so only «ask».
  const h=d.holiday;let hol=null; // v21.0.61: the holiday and «pole näha» are one card, not two
  if(h){const a=hol=el('article','cm88 ask88 ph137');
   a.append(el('h2','',(h.today?'Täna':DAY(h.day))+' on '+h.name),el('p','',h.today?'Küsi üle, kas täna saab tainast tellida.':'See on taigna tellimispäev. Küsi üle, kas siis saab tellida.'+(h.order_today?' Kui ei saa, arvesta sellega tänases tellimuses.':'')));box.prepend(a);}
  if(c.state==='unknown'){const say='Vaata kodulehe paneelist, kas ja kui palju tainast täna tuleb. '+(c.read?'Kodulehte loeti eile viimati kell '+c.read+'.':'Kodulehte eile ei loetud.');
   if(hol)hol.append(el('p','','Eilset taignatellimust pole näha. '+say));else{const a=el('article','cm88'+(c.usual?' ask88':''));a.append(el('h2','','Eilset taignatellimust pole näha'),el('p','',say));box.append(a);}}
  box.hidden=!box.childElementCount;
  // the old line «Kodulehel tellitud täna» says the same (or «veel mitte midagi» on a day without ordering)
  document.documentElement.classList.toggle('pp2088-line',(c.list||[]).some(x=>x.when==='tomorrow')||d.order_day===false);
 }
 async function load(){try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const d=await r.json();if(r.ok&&d&&d.ok)paint(d);}catch(_){/* offline: what is on the page stays */}}
 load();setTimeout(load,4000); // 4 s: api/dough-site.php has read today's orders by then
 setInterval(()=>{if(!document.hidden)load();},60000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
})();
