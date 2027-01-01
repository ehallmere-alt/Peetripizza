/* Kitchen layers in one file, same order as in dashboard.php (tools/kitchen-bundle.py). Do not edit; edit the sources and rebuild. */
/* == dough-v1913.js == */
try{
/* Peetri Pizza 18.13 — dough page: "Eelmine: N (dd.mm)" under each product = packages on the last day ordered at Peetri Pizza before today. Read only. */
(function(){
 'use strict';
 if(window.PP1913D)return;window.PP1913D=1;
 let cache=null;
 // same read-only GET the page itself makes (api/dough.php); nothing is written
 async function load(){try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const d=await r.json();if(r.ok&&d&&d.ok&&Array.isArray(d.orders)){cache=Array.isArray(d.real)?d.real:[];prev();}}catch(_){}}
 // v20.14.0: the last day really ordered at Peetri Pizza before today (d.real, newest first), not our own rows
 const today=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 function prev(){
  const recs=cache;if(!recs)return;
  const last=recs.find(x=>x.day<today());
  for(const it of document.querySelectorAll('#items .item')){
   const nm=it.querySelector('.itemname');if(!nm)continue;
   const name=[...nm.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim()||nm.firstElementChild?.textContent?.trim()||'';
   let el=nm.querySelector('.pp1913-prev');
   const row=last&&(last.items||[]).find(i=>String(i.name||'').trim()===name);
   if(!row||!(Number(row.packages)>0)){if(el)el.remove();continue;}
   const txt='Eelmine: '+Number(row.packages)+' ('+Number(last.day.slice(8))+'.'+Number(last.day.slice(5,7))+')';
   if(!el){el=document.createElement('span');el.className='pp1913-prev';nm.append(el);}
   if(el.textContent!==txt)el.textContent=txt;
  }
 }
 new MutationObserver(()=>{try{prev()}catch(_){}}).observe(document.getElementById('items')||document.body,{childList:true});
 setInterval(load,60000);setTimeout(load,800);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-v1914.js == */
try{
/* Peetri Pizza 18.14 — dough page: "Tellimine sulgub X h Y min pärast" until the cut-off (read from the page's own "Enne HH:MM" line). Look only. */
(function(){
 'use strict';
 if(window.PP1914D)return;window.PP1914D=1;
 function tick(){
  const src=[...document.querySelectorAll('body *')].find(e=>!e.children.length&&/Enne\s+\d{1,2}:\d{2}\s+saab/i.test(e.textContent||''));
  let el=document.getElementById('pp1914-close');
  const m=src&&src.textContent.match(/Enne\s+(\d{1,2}):(\d{2})/i);
  document.documentElement.classList.remove('pp1914-one');
  if(!m){if(el)el.remove();return;}
  // v21.0.59: the clock of Tallinn, not of the tablet (another time zone showed two hours too many)
  let t=null;try{t=new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit',hour12:false}).format(new Date()).split(':').map(Number);}catch(_){}
  if(!t||isNaN(t[0])||isNaN(t[1])){const d=new Date();t=[d.getHours(),d.getMinutes()];}
  const left=(+m[1])*60+(+m[2])-(t[0]%24)*60-t[1];
  if(left<=0){if(el)el.remove();return;}
  const h=Math.floor(left/60),mm=left%60;
  const txt='Tellimine sulgub '+(h?h+' h ':'')+mm+' min pärast (kell '+m[1]+':'+m[2]+'). Hiljem ainult külmutatud tooted.'; // v21.0.61: one line says both, the green line under it is hidden
  if(!el){el=document.createElement('div');el.id='pp1914-close';src.before(el);}
  el.classList.toggle('pp1914-soon',left<=30);
  if(el.textContent!==txt)el.textContent=txt;
  document.documentElement.classList.add('pp1914-one');
 }
 setInterval(tick,30000);setTimeout(tick,600);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-v1740.js == */
try{
/* Peetri Pizza v17.40 — clock in the Taigna tellimine header, same format as the kitchen header. */
(function(){'use strict';
 const el=document.getElementById('pp1740-clock');if(!el)return;
 const t=new Intl.DateTimeFormat('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});
 const d=new Intl.DateTimeFormat('et-EE',{weekday:'short',day:'numeric',month:'short',timeZone:'Europe/Tallinn'});
 function tick(){const n=new Date();el.innerHTML=t.format(n)+'<small>'+d.format(n)+'</small>';}
 tick();setInterval(tick,10000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-v1748.js == */
try{
/* Peetri Pizza v17.48 — Taigna tellimine: what was already ordered TODAY in the official Peetri Pizza panel.
 * Read-only (api/dough-site.php). Shows nothing when the site does not answer. */
(function(){
 'use strict';
 if(window.PP1748Dough)return;
 const nice=p=>{const s=String(p||'').replace(/[_-]+/g,' ').trim();return s?s.charAt(0).toUpperCase()+s.slice(1):'';};
 const box=document.createElement('div');box.id='pp1748-site';box.hidden=true;box.setAttribute('role','status');
 const anchor=document.getElementById('cutoff');
 if(anchor)anchor.after(box);else document.querySelector('main')?.prepend(box);
 async function load(){
  try{
   const r=await fetch('api/dough-site.php',{credentials:'same-origin',cache:'no-store'});const j=await r.json();
   if(!r.ok||!j.ok||!Array.isArray(j.orders)){box.hidden=true;return;}
   box.replaceChildren();
   const h=document.createElement('b');h.textContent='Kodulehel tellitud täna';box.append(h);
   if(!j.orders.length){const s=document.createElement('span');s.className='pp1748-none';s.textContent='veel mitte midagi';box.append(s);box.dataset.state='none';}
   else{
    box.dataset.state='ok';
    for(const o of j.orders){
     const s=document.createElement('span');
     const t=document.createElement('strong');t.textContent=o.time||'';
     s.append(t,document.createTextNode(' '+(o.items||[]).map(i=>i.qty+'× '+nice(i.product)).join(', ')));
     box.append(s);
    }
   }
   box.hidden=false;
  }catch(_){box.hidden=true;}
 }
 load();setInterval(()=>{if(!document.hidden)load();},120000);
 window.PP1748Dough={load};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-v1761.js == */
try{
/* Peetri Pizza v17.61 — owner picked 6: Taigna history starts collapsed, refreshes itself every 2 min
   (the "Värskenda" button is hidden), and an empty history is not shown at all.
   dough-v169 is a closed IIFE, so this drives its own buttons: #reload (load) and #pp144-history-toggle. */
(()=>{
 'use strict';
 if(window.pp1761)return;window.pp1761=true;
 const $=id=>document.getElementById(id);
 const toggle=$('pp144-history-toggle'),reload=$('reload'),hist=$('history'),sec=document.querySelector('.pp144-history');
 if(!toggle||!reload||!hist||!sec)return;
 const isOpen=()=>toggle.getAttribute('aria-expanded')==='true';
 // start collapsed
 if(isOpen())toggle.click();
 // empty history -> hide the whole block (load errors stay visible)
 const mark=()=>sec.classList.toggle('pp1761-empty',!!hist.querySelector(':scope>p.empty')&&!hist.querySelector('article'));
 new MutationObserver(mark).observe(hist,{childList:true});mark();
 // refresh every 2 min; #reload also opens the history, so put it back the way it was
 setInterval(()=>{
  if(document.hidden)return;
  const was=isOpen();reload.click();if(!was&&isOpen())toggle.click();
 },120000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-send-v1843.js == */
try{
/* Peetri Pizza v18.45 — «надо сделать чтобы работало, тесто заказываем через приложение».
 * After "Salvesta tellimus" saves a NEW order, it is also sent to Peetri Pizza (api/dough-send-v1843.php → the official
 * internal-orders request), but only when "Saada Peetri Pizzale" is ON for this pizzeria (OFF by default, switched only in Robinsoni OS) and after a confirm.
 * Editing an order that was already sent does not change it at Peetri Pizza: the page says so. */
(function(){
 'use strict';
 if(window.PP1843DoughSend)return;
 const API='api/dough-send-v1843.php';
 let enabled=false,orderDay=true;
 const csrf=()=>window.PP_DOUGH_CSRF||'';
 const post=b=>fetch(API,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(b)}).then(async r=>{let j={};try{j=await r.json();}catch(_){}return j;}).catch(()=>({ok:false,error:b&&b.action==='send'?'result_unknown':'site_unreachable'}));
 const ERR={sending_off:'saatmine on välja lülitatud',site_login_needed:'logi rakendusest välja ja uuesti sisse',after_cutoff_chilled:'jahutatud tainast saab tellida kuni 15:05',already_sent:'see tellimus on juba saadetud',too_old:'saata saab ainult just salvestatud tellimust',not_order_day:'Peetri Pizzale saab tellida ainult esmaspäeval, kolmapäeval ja reedel',site_unreachable:'Peetri Pizza ei vasta',site_refused:'Peetri Pizza ei võtnud vastu',result_unknown:'Saatmise tulemus pole kindel. Kontrolli Peetri Pizza tellimusi enne uut katset.',order_not_sendable:'Seda tellimust ei saa enam tarnijale saata.'};
 // v20.14.0 (owner 24.12): the «Saada Peetri Pizzale» switch is only in Robinsoni OS, the kitchen page has no row for it.
 function paint(){
  const d=document.querySelector('.disclaimer');if(d)d.textContent=enabled?'Pärast salvestamist küsitakse, kas saata tellimus Peetri Pizzale.':'Tellimus salvestatakse ainult sellesse rakendusse. Tarnijale seda ei saadeta.';}
 fetch(API,{credentials:'same-origin',cache:'no-store'}).then(r=>r.json()).then(j=>{enabled=!!(j&&j.enabled);orderDay=!(j&&j.order_day===false);paint();}).catch(()=>{});
 function say(text,ok){const m=document.getElementById('message');if(!m)return;const p=document.createElement('div');p.className='pp1843-sent '+(ok?'ok':'bad');p.textContent=text;m.append(p);}
 async function send(order){
  if(!orderDay){say('Peetri Pizzale ei saadetud: tellida saab ainult E, K, R. Tellimus jäi siia.',false);return;}
  const list=(order.items||[]).map(i=>i.packages+'× '+i.name).join(', ');
  if(!confirm('Saada Peetri Pizzale?\n\n'+list+'\n\nSeda ei saa pärast siit muuta.')){say('Peetri Pizzale ei saadetud (jäi ainult siia).',false);return;}
  const j=await post({action:'send',id:order.id});
  if(j&&j.ok){say('✓ Saadetud Peetri Pizzale.',true);try{if(window.PP1748Dough)await window.PP1748Dough.load();}catch(_){}document.getElementById('reload')?.click();}
  else{const why=ERR[j&&j.error]||'viga';say('⚠ Peetri Pizzale ei läinud: '+why+(j&&j.message?' ('+j.message+')':'')+'. Tellimus on siia salvestatud.',false);}
 }
 // watch the page's own save: a NEW order (action create) that the server accepted
 const orig=window.fetch.bind(window);
 window.fetch=async function(input,init){
  const res=await orig(input,init);
  try{
   const url=typeof input==='string'?input:(input&&input.url)||'';
   if(enabled&&/api\/dough\.php(?:$|\?)/.test(url)&&init&&String(init.method||'').toUpperCase()==='POST'){
    const body=JSON.parse(String(init.body||'{}'));
    if(body.action==='create'&&res.ok){res.clone().json().then(j=>{if(j&&j.ok&&j.order)setTimeout(()=>send(j.order),50);}).catch(()=>{});}
    else if(body.action==='edit'&&res.ok)setTimeout(()=>say('NB: muudatus jäi siia. Peetri Pizzale juba saadetud tellimust see ei muuda.',false),50);
   }
  }catch(_){}
  return res;
 };
 window.PP1843DoughSend=Object.freeze({isOn:()=>enabled});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-v18465.js == */
try{
/* Peetri Pizza 18.46.5 — owner: dough is ordered only on Monday, Wednesday and Friday («Да закрой»).
 * On other days the Tooted panel is hidden (not removed) and a clear line says when the next order day is.
 * The server refuses a new order on those days too (api/dough.php → not_order_day). History stays visible. */
(function(){
 'use strict';
 if(window.PP18465D)return;window.PP18465D=1;
 const DAYS=['pühapäeval','esmaspäeval','teisipäeval','kolmapäeval','neljapäeval','reedel','laupäeval'];
 function tallinnToday(){const p=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());const [y,m,d]=p.split('-').map(Number);return new Date(Date.UTC(y,m-1,d));}
 function nextOrderDay(){const t=tallinnToday();for(let i=1;i<=7;i++){const d=new Date(t.getTime()+i*86400000),n=d.getUTCDay();if(n===1||n===3||n===5)return DAYS[n]+' '+String(d.getUTCDate()).padStart(2,'0')+'.'+String(d.getUTCMonth()+1).padStart(2,'0');}return '';}
 function close(){
  document.documentElement.classList.add('pp18465-closed');
  const panel=document.querySelector('main.wrap>section.panel:not(.history)')||document.querySelector('section.panel:not(.history)');
  if(panel)panel.hidden=true;
  let box=document.getElementById('pp18465-closed');
  if(!box){box=document.createElement('div');box.id='pp18465-closed';box.setAttribute('role','status');
   const cut=document.getElementById('cutoff');(cut||panel)?.before(box);}
  box.innerHTML='<strong>Täna tainast ei tellita</strong><span>Tainast tellitakse esmaspäeval, kolmapäeval ja reedel. Järgmine kord: <b>'+nextOrderDay()+'</b>.</span>';
 }
 async function check(){
  try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();
   if(j&&j.ok&&j.order_day===false)close();
   else{document.documentElement.classList.remove('pp18465-closed');document.getElementById('pp18465-closed')?.remove();const p=document.querySelector('main.wrap>section.panel:not(.history)');if(p&&p.hidden)p.hidden=false;}
  }catch(_){/* offline: leave the page as it is, the server still refuses on a closed day */}
 }
 check();setInterval(()=>{if(!document.hidden)check();},10*60000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-tuleb-v208800.js == */
try{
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
}catch(e){setTimeout(function(){throw e;});}
