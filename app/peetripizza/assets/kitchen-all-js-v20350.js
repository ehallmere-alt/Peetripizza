/* Kitchen layers in one file, same order as in dashboard.php (tools/kitchen-bundle.py). Do not edit; edit the sources and rebuild. */
/* == live-push-v1894.js == */
try{
/* Peetri Pizza v18.94 — Robinsoni OS live numbers (owner 14.12: «Данные постоянно должны обновляться, заказы, суммы»).
   The kitchen used to send its LIVE orders to our server only every 5 min (ops-v1719, with sums) and 10 min (ops-v1714).
   This small layer sends the same list (same api/kitchen-analytics.php sync, same fields, no customer data) as soon as
   something changes: a new order, a cancelled one, a new sum. At most once per 20 s. ops-v1714/v1719 are not touched.
   Nothing on the kitchen screen changes. Nothing goes to peetripizza.ee. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const liveOn=()=>document.body.classList.contains('live-active');
 // v19.32: «Lisandid: a, 2x b; Ilma: c» → {'+ A':q,'+ B':2q,'− C':q} for «Lisandid» in Robinsoni OS (same as auth/os-feed-v1901.php pp19320_extras)
 const up=s=>s.charAt(0).toUpperCase()+s.slice(1);
 function extras(spec,q,o){
  for(const part of spec.split('; ')){
   let m=/^Lisandid:\s*(.+)$/.exec(part);
   if(m){for(let a of m[1].split(',')){a=a.trim();let n=1;const mm=/^(\d{1,2})x\s+(.+)$/.exec(a);if(mm){n=Math.max(1,+mm[1]);a=mm[2].trim();}if(a){const k='+ '+up(a).slice(0,36);o[k]=(o[k]||0)+n*q;}}continue;}
   m=/^Ilma:\s*(.+)$/.exec(part);if(m){const a=m[1].trim();if(a){const k='− '+up(a).slice(0,36);o[k]=(o[k]||0)+q;}}
  }
 }
 function facts(o){ // same as ops-v1719 facts(): sum in cents, kaasa/kuller/kohapeal, pizzas, product counts
  const parse=window.PPOrderInfo?.parse;const z={},x={},y={};let p=0;
  for(const it of (Array.isArray(o.items)?o.items:[])){
   const raw=String(it[0]||''),q=Math.max(0,Math.min(499,Math.round(Number(it[1])||0)));if(!q)continue;
   const main=raw.split(' — ')[0];const pizza=/\((large|small|family|medium)\)\s*$/i.test(main);
   let name='',code='';try{const r=parse?parse(raw):null;name=r?r.name:main;code=r&&r.code||'';}catch(_){name=main;}
   name=String(name||'').replace(/\s*\((large|small|family|medium)\)\s*$/i,'').trim().slice(0,60);
   if(pizza)p+=q;if(name)z[name]=(z[name]||0)+q;
   if(name&&/^(VÕ|SÕ|VP|SP|Pere Õ|Pere P)$/.test(code)){const k=code+'|'+name;y[k]=(y[k]||0)+q;} // v20.30: size, for «Tooraine kulu» in Robinsoni OS
   const cut=raw.indexOf(' — ');if(cut>=0)extras(raw.slice(cut+3),q,x);
  }
  const m=Number(o.amount);const xs=Object.entries(x).sort((a,b)=>b[1]-a[1]).slice(0,12);
  const f={m:Number.isFinite(m)&&m>=0?Math.round(m*100):undefined,s:o.dineIn?'h':o.serving==='delivery'?'d':'k',p,z};
  if(xs.length)f.x=Object.fromEntries(xs);
  const ys=Object.entries(y).slice(0,30);if(ys.length)f.y=Object.fromEntries(ys);
  return f;
 }
 let lastSig='',lastAt=0,busy=false,timer=0;
 async function push(){
  timer=0;
  if(busy||!liveOn())return;
  const raw=(window.pp153RawLiveOrders||[]).filter(o=>o&&/^live-[a-f0-9]{24}$/.test(o.id||'')).slice(0,200);
  if(!raw.length)return;
  const sig=raw.map(o=>o.id+':'+(o.amount??'')+':'+(o.status||'')).join('|');
  if(sig===lastSig)return;
  const wait=20000-(Date.now()-lastAt);if(wait>0){timer=setTimeout(push,wait);return;}
  busy=true;lastAt=Date.now();
  const list=raw.map(o=>Object.assign({id:o.id,number:String(o.number||'').replace(/[^A-Za-z0-9-]/g,'').slice(0,20),created:Number(o.created)||undefined,deadline:Number(o.deadline)||undefined},facts(o)));
  // 21.0.41: the server takes 192 KB now (200 orders); at 24 KB a busy evening came without toppings and sizes, or not at all.
  // v19.32: if the toppings would make it bigger, send the list without them as before
  const big=()=>new TextEncoder().encode(JSON.stringify({action:'sync',orders:list})).length>180000;
  for(const k of ['y','x'])if(big())for(const o of list)delete o[k];
  try{const r=await fetch('api/kitchen-analytics.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify({action:'sync',orders:list})});
   if(r.ok)lastSig=sig;}catch(_){/* offline: next LIVE refresh tries again */}
  finally{busy=false;}
 }
 window.addEventListener('pp150:live-synced',()=>{if(!timer)push();});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == schedule-v1898.js == */
try{
/* Peetri Pizza v18.98 — Robinsoni OS opening-hours schedule: once a minute the kitchen asks our server whether the
   pizzeria should be KINNI on peetripizza.ee now (api/schedule-v1898.php does the rest, only while the
   «Pitseeria kodulehel» switch is ON). Nothing on the kitchen screen changes; the KINNI header comes from site-v1884. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 let busy=false;
 async function tick(){
  if(busy)return;busy=true;
  try{await fetch('api/schedule-v1898.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:'{}'});}
  catch(_){/* offline: next minute */}
  finally{busy=false;}
 }
 setTimeout(tick,8000);setInterval(tick,60000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == os-remote-v1970.js == */
try{
/* Peetri Pizza v19.7 — Robinsoni OS → Pitseeriad: every 30 s the kitchen tablet asks our server whether the owner
   pressed something for this pizzeria (api/os-remote-v1970.php): new Ooteaeg (server does it), Proovitšekk (this tablet
   puts a test ticket in the normal print queue), Värskenda (reload once). Nothing else on the kitchen screen changes. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const KEY='pp1970-reload';let busy=false;
 const post=(url,body)=>fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body)});
 async function testTicket(){
  const now=Date.now();
  try{await post('api/print-queue-v1822.php',{action:'enqueue',kind:'test',details:{id:'demo-os-proov',number:'TEST',customerName:'Proovitšekk',items:[['Proovitšekk · Robinsoni OS',1]],created:now,deadline:now+20*60000,note:'Kui see tšekk tuli välja, on printer korras.'}});}catch(_){}
 }
 async function tick(){
  if(busy||document.hidden&&Math.random()<.5)return;busy=true;
  try{
   const r=await post('api/os-remote-v1970.php',{});if(!r.ok)return;const j=await r.json();
   if(j.test)await testTicket();
   if(typeof j.wait==='number'&&window.dispatchEvent)window.dispatchEvent(new CustomEvent('pp1970:wait',{detail:j.wait}));
   if(j.reload){let seen='';try{seen=localStorage.getItem(KEY)||'';}catch(_){}
    if(seen!==j.reload){try{localStorage.setItem(KEY,j.reload);}catch(_){}setTimeout(()=>location.reload(),300);}}
  }catch(_){/* offline: next time */}
  finally{busy=false;}
 }
 setTimeout(tick,5000);setInterval(tick,30000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == preorder-v1856.js == */
try{
/* Peetri Pizza 18.56.0 — pre-orders (timing=preorder from peetripizza.ee, fields preorder/startAt since 18.55.0).
 * Owner: «Делаем» (a signal at the start time) + «на ettetellimus кнопку было не нажать».
 * 1: before the start time the card's «Valmis» button is grey and does nothing (it reads «Alusta 18:55»).
 * 2 (18.57): at the start time a window with one button «Alusta valmistamist»; sound every 30 s until pressed (remembered per tablet).
 * Screen only; nothing is sent anywhere. Clicks are stopped on window capture (live-status-v155 listens on document capture). */
(function(){
 'use strict';
 if(window.PP1856)return;window.PP1856=true;
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{if(window.PPHM)return PPHM(t);const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 const DONE='button[data-kitchen-action="done"],button[data-action="done"]';
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 const isPre=o=>!!(o&&o.preorder&&Number(o.startAt)>0&&o.status!=='done');
 const waiting=o=>isPre(o)&&Date.now()<Number(o.startAt);
 window.addEventListener('click',e=>{
  const b=e.target instanceof Element&&e.target.closest(DONE);if(!b)return;
  const card=b.closest('.ordercard[data-order-id]');
  const id=b.dataset.id||card?.dataset.orderId;if(!id)return;
  const o=orders().find(x=>String(x.id)===String(id));
  if(!waiting(o))return;
  e.preventDefault();e.stopImmediatePropagation();
  try{typeof toast==='function'&&toast('Ettetellimus: alusta '+(window.PPDAY&&PPDAY(Number(o.startAt))?PPDAY(Number(o.startAt)).toLowerCase()+' ':'')+hm(Number(o.startAt))+', valmis '+hm(Number(o.deadline)))}catch(_){}
 },true);

 function tick(){
  const now=Date.now(),list=orders(),map=new Map(list.map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const o=map.get(card.dataset.orderId);
   const wait=waiting(o);
   for(const b of card.querySelectorAll(DONE)){
    const dd=wait&&window.PPDAY?PPDAY(Number(o.startAt)):'',tx=wait?(dd||'Alusta')+' '+hm(Number(o.startAt)):''; // v21.0.57: «Homme 11:40», not «Alusta 11:40»
    if(wait){if(b.dataset.pp1856!==tx)b.dataset.pp1856=tx;if(b.getAttribute('aria-disabled')!=='true')b.setAttribute('aria-disabled','true');}
    else if(b.dataset.pp1856!==undefined){delete b.dataset.pp1856;b.removeAttribute('aria-disabled');}
   }
   // 18.57: no orange line any more (owner); remove one left from 18.56
   const g=card.querySelector(':scope>.pp1856-go');if(g)g.remove();
  }
  // 2 (18.57, owner: «когда всплывает там надо нажать начать делать»): at the start time a window
  // with one big button «Alusta valmistamist». Sound now and every 30 s until it is pressed.
  const due=list.filter(o=>isPre(o)&&now>=Number(o.startAt)&&!ack[String(o.id)]).sort((a,b)=>Number(a.startAt)-Number(b.startAt));
  show(due[0]||null,now);
 }
 const ACK='pp1856-ack';
 let ack={};try{ack=JSON.parse(localStorage.getItem(ACK)||'{}')||{}}catch(_){ack={}}
 function saveAck(){try{const keep=Date.now()-2*86400000;for(const k in ack)if(ack[k]<keep)delete ack[k];localStorage.setItem(ACK,JSON.stringify(ack))}catch(_){}}
 let box=null,shownId='',lastSound=0,rings=0;
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 function show(o,now){
  if(!o){if(box&&!box.hidden){box.hidden=true;shownId='';}return;}
  if(!box){
   box=document.createElement('div');box.id='pp1857-start';box.hidden=true;box.setAttribute('role','alertdialog');
   box.innerHTML='<div class="pp1857-panel"><b class="pp1857-tag">ETTETELLIMUS</b><div class="pp1857-who"></div><div class="pp1857-when"></div><button type="button" class="pp1857-go">Alusta valmistamist</button></div>';
   document.body.append(box);
   box.querySelector('.pp1857-go').addEventListener('click',e=>{e.preventDefault();e.stopPropagation();
    if(shownId){ack[shownId]=Date.now();saveAck();}box.hidden=true;shownId='';lastSound=0;rings=0;setTimeout(()=>{try{tick()}catch(_){}},50);});
  }
  const id=String(o.id);
  if(shownId!==id){
   shownId=id;
   const card=document.querySelector('#ordersPage .ordercard[data-order-id="'+CSS.escape(id)+'"]');
   const name=(card?.querySelector('.pp1733-name')||card?.querySelector('.pp92-customer'))?.textContent?.trim()||o.customerName||'';
   const num=String(o.number||'').replace(/^.*-/,'');
   box.querySelector('.pp1857-who').textContent=(name?name+' · ':'')+'#'+num;
   box.querySelector('.pp1857-when').innerHTML='Aeg alustada · valmis <b>'+esc(hm(Number(o.deadline)))+'</b>';
  }
  if(box.hidden)box.hidden=false;
  const night=!!document.getElementById('pp1718-night')&&!document.getElementById('pp1718-night').hidden;
  // v19.68 owner «раздражает»: own one-note sound; rings now, after 1 min, then every 2 min, quieter each time (was every 30 s)
  if(!night&&(!lastSound||now-lastSound>=(rings<=1?60000:120000))){lastSound=now;try{window.PPSound?.play('alusta',rings===0?1:rings===1?.7:.5)}catch(_){}rings++;}
 }
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{tick()}catch(_){}}));
 setInterval(()=>{try{tick()}catch(_){}},5000);setTimeout(()=>{try{tick()}catch(_){}},500);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == teade-v214000.js == */
try{
/* Peetri Pizza 21.0.40 — what the server refuses is said in Estonian and does not stop the page. «Üleandmist ei salvestatud:
 * invalid_transition» stood in a browser window that froze the tablet (new orders, timers) until somebody pressed OK.
 * PP2140.why(code) = words for a code; PP2140.tell(text) = the red message of live-status-v155 (6 s, no question). */
(()=>{'use strict';
if(window.PP2140)return;
const WHY={invalid_csrf:'leht on vana, ava rakendus uuesti',authentication_required:'sessioon aegus, logi uuesti sisse',pizzeria_required:'sessioon aegus, logi uuesti sisse',
 status_conflict:'teine töötaja muutis tellimust',invalid_transition:'tellimus on juba edasi liikunud',lock_unavailable:'server on hõivatud',storage_unavailable:'server ei saa salvestada',
 storage_corrupt:'serveri andmed on vigased, helista omanikule',write_failed:'server ei saa salvestada',encode_failed:'server ei saa salvestada',invalid_input:'vigased andmed',body_too_large:'liiga pikk tekst'};
const why=v=>{const s=String(v||'').trim();if(WHY[s])return WHY[s];
 if(/failed to fetch|networkerror|load failed|network ?error|aborted/i.test(s))return 'internet puudub';
 const h=s.match(/^HTTP (\d+)$/);if(h)return Number(h[1])>=500?'server ei vasta':'server keeldus ('+h[1]+')';
 return /^[a-z0-9]+(?:_[a-z0-9]+)+$/.test(s)?'server keeldus':s;};
let timer=0;
const tell=text=>{let b=document.getElementById('pp18463-msg');
 if(!b){b=document.createElement('div');b.id='pp18463-msg';b.setAttribute('role','alert');document.body.appendChild(b);}
 b.textContent=text;b.hidden=false;clearTimeout(timer);timer=setTimeout(()=>{if(b.textContent===text)b.hidden=true;},6000);};
window.PP2140={why,tell};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == decline-v1860.js == */
try{
/* Peetri Pizza v18.60 — «Keeldu tellimusest» in the order details window (LIVE only).
 * Same as refusing/cancelling in the official Peetri panel: PUT /api/orders/{id}/cancelled {"comment":…}
 * through api/official-status-gateway-v1768.php. Works only when Halduskeskus → Peetri Pizza koduleht → «Tellimused kodulehele» is ON.
 * The reason is required (like the panel), is never shown to the customer and is never written to our logs. */
(()=>{'use strict';
if(window.PP1860)return;window.PP1860=true;
const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
let current=null,busy=false;
const box=document.createElement('dialog');box.id='pp1860-decline';
box.innerHTML='<form method="dialog" class="pp1860-box"><h2>Keeldu tellimusest <span id="pp1860-num"></span></h2>'+
 '<label for="pp1860-why">Põhjus (kohustuslik)</label><textarea id="pp1860-why" maxlength="300" rows="3" placeholder="Nt: pitsa otsas, köök suletud"></textarea>'+
 '<p class="pp1860-warn">Tellimus tühistatakse Peetri Pizza kodulehel. Klient seda teksti ei näe — <b>helista kliendile</b>. Raha tagastamine: nagu Peetri paneelis.</p>'+
 '<p id="pp1860-msg" role="alert"></p>'+
 '<div class="pp1860-actions"><button type="button" id="pp1860-back" class="secondary">Tagasi</button><button type="button" id="pp1860-go" class="pp1860-go">Keeldu tellimusest</button></div></form>';
document.body.append(box);
const $=id=>document.getElementById(id);
function addButton(){
 const print=$('pp168-print-order');if(!print)return;
 let b=$('pp1860-open');
 if(!b){b=document.createElement('button');b.type='button';b.id='pp1860-open';b.className='secondary pp1860-open';b.textContent='✕ Keeldu tellimusest';print.insertAdjacentElement('afterend',b);b.addEventListener('click',open);}
 b.hidden=!(current&&/^live-[a-f0-9]{24}$/.test(current.id)&&['new','active','done'].includes(current.status));
}
function open(){if(!current)return;$('pp1860-num').textContent=current.number?'#'+current.number:'';$('pp1860-why').value='';$('pp1860-msg').textContent='';$('pp1860-go').disabled=false;box.showModal();$('pp1860-why').focus();}
const ERR={sending_off:'Keeldumine siit on välja lülitatud. Keeldu Peetri paneelis. Sisse lülitab omanik: Robinsoni OS → Pitseeriad.',
 status_conflict:'Kodulehel ei saa seda tellimust enam tühistada. Vaata Peetri paneeli.',order_not_found:'Tellimust ei leitud kodulehelt.',
 comment_required:'Kirjuta põhjus.',kitchen_session_required:'Logi uuesti sisse.',action_in_progress:'Juba saadetakse…',
 write_rejected:'Koduleht keeldus. Tee see Peetri paneelis.',write_unknown:'Vastust ei tulnud. Kontrolli Peetri paneelis.',
 not_verified:'Saadetud, aga koduleht ei kinnitanud. Kontrolli Peetri paneelis.',official_action_unavailable:'Koduleht ei vastanud. Proovi uuesti või tee paneelis.'};
async function go(){
 if(busy||!current)return;const why=$('pp1860-why').value.trim();
 if(!why){$('pp1860-msg').textContent=ERR.comment_required;return;}
 busy=true;$('pp1860-go').disabled=true;$('pp1860-msg').textContent='Saadan…';
 try{
  const r=await fetch('api/official-status-gateway-v1768.php',{method:'POST',credentials:'same-origin',cache:'no-store',
   headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':meta('pp-wait-csrf')},
   body:JSON.stringify({id:current.id,action:'cancel',number:String(current.number||'').replace(/[^A-Za-z0-9-]/g,'').slice(0,20),comment:why})});
  const j=await r.json().catch(()=>({}));
  if(r.ok&&j.ok){box.close();$('orderDialog')?.close?.();say('Tellimus '+(current.number?'#'+current.number+' ':'')+'tühistatud. Helista kliendile.');}
  else{$('pp1860-msg').textContent=ERR[j.error]||('Ei õnnestunud: '+(j.error||('HTTP '+r.status)));$('pp1860-go').disabled=false;}
 }catch(_){$('pp1860-msg').textContent=ERR.write_unknown; /* 21.0.38: the request may have reached the site, so not «Proovi uuesti» */$('pp1860-go').disabled=false;}
 finally{busy=false;}
}
$('pp1860-back').addEventListener('click',()=>box.close());
$('pp1860-go').addEventListener('click',go);
window.addEventListener('pp168:details-opened',e=>{const d=e.detail||{};current={id:String(d.id||''),number:String(d.number||''),status:String(d.status||'')};addButton();});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == wolt-v1874.js == */
try{
/* Peetri Pizza 18.74.0 — Wolt Drive time on a courier (kuller) card.
 * 20.22.0, owner 25.12 «Нам нужно чтобы на заказе было видно через сколько будет курьер и его номер»: one line again,
 * now in minutes: «Kuller umbes 12 min pärast · 16:25», without the word Wolt (owner 20.12 «вольт там лишний»).
 * Hidden 19.66–20.18, shown by courier-v202200.css. Data: o.wolt.pickup from api/live-normalize-v150.php (woltShipmentPromise). It is Wolt's estimate from Võta vastu, not
 * the courier's position, so the text always says «umbes» and never that he is late.
 * No courier phone: peetripizza.ee does not send one and the Wolt Drive API documentation has no such field.
 * Screen only; nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1874)return;window.PP1874=true;
 const SOON=90; // minutes; further away (pre-orders) only the clock time
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{if(window.PPHM)return PPHM(t);const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function text(o){
  const w=o&&o.serving==='delivery'&&o.wolt;if(!w||typeof w!=='object')return '';
  const p=Number(w.pickup)>0?Number(w.pickup):0,d=Number(w.drop)>0?Number(w.drop):0,now=Date.now();
  if(!p)return '';
  if(Math.max(p,d)<now-45*60000)return ''; // long delivered: no stale line
  const m=Math.ceil((p-now)/60000);
  if(m>=1&&m<=SOON)return 'Kuller umbes '+m+'\u00a0min pärast · '+hm(p);
  return 'Kuller umbes '+hm(p);
 }
 function tick(){
  const map=new Map(orders().map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id], #ordersPage .pp112-done-card[data-order-id], #ordersPage .pp1711-copy[data-pp1711-id]')){
   const tx=card.closest('#pp1868-month')?'':text(map.get(String(card.dataset.orderId||card.dataset.pp1711Id||''))); // handed over: the courier has been
   let el=card.querySelector(':scope .pp1874-wolt');
   if(!tx){if(el)el.remove();continue;}
   if(!el){el=document.createElement('div');el.className='pp1874-wolt';
    const at=card.querySelector('.carditems, .pp112-card-body');if(at&&at.parentNode)at.parentNode.insertBefore(el,at);else card.appendChild(el);}
   if(el.textContent!==tx)el.textContent=tx;
  }
 }
 // 20.22: MO → rAF like the other card layers, so a redrawn card gets its line in the same frame (settle-v1873), no jump.
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;try{tick()}catch(_){}});}
 function watch(){const root=document.getElementById('ordersPage');if(!root)return;new MutationObserver(later).observe(root,{childList:true,subtree:true});later();}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',watch);else watch();
 window.addEventListener('pp150:live-synced',later);
 setInterval(()=>{try{tick()}catch(_){}},4000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == live-event-bridge-v1768.js == */
try{
/*
 * Peetri Pizza v17.68 — Stage 27
 * Passive Socket.IO event bridge.
 * No socket connection. No extra polling.
 * No official writes.
 */
(function () {
    'use strict';

    if (window.PP1768EventBridge) return;

    const allowed = new Set([
        'order-sent',
        'order-updated'
    ]);

    let timer = null;
    let lastRefresh = 0;
    let pending = false;
    let received = 0;
    let forwarded = 0;

    const liveAvailable = () =>
        document.body.classList.contains('live-active') &&
        !document.hidden &&
        navigator.onLine !== false;

    function reset() {
        if (timer !== null) clearTimeout(timer);
        timer = null;
        pending = false;
    }

    function flush() {
        timer = null;

        if (!pending || !liveAvailable()) {
            pending = false;
            return;
        }

        pending = false;
        lastRefresh = Date.now();
        forwarded++;

        // Existing kitchen LIVE engine.
        // No independent API request.
        document.dispatchEvent(
            new Event('pp:refresh-live')
        );
    }

    function handle(event) {
        const name = event?.detail?.name;

        if (!allowed.has(name)) return;
        if (!liveAvailable()) return;

        received++;
        pending = true;

        if (timer !== null) return;

        const elapsed = Date.now() - lastRefresh;
        const delay = Math.max(200, 1500 - elapsed);

        timer = setTimeout(flush, delay);
    }

    window.addEventListener(
        'pp1768:socket-event',
        handle
    );

    window.addEventListener(
        'pp150:live-stopped',
        reset
    );

    document.addEventListener(
        'visibilitychange',
        () => {
            if (document.hidden) reset();
        }
    );

    window.PP1768EventBridge = Object.freeze({
        version: '17.68',
        mode: 'PASSIVE',
        diagnostics: () => ({
            received,
            forwarded,
            pending,
            socketConnected: false,
            additionalPolling: false,
            officialWrites: false
        })
    });
})();
}catch(e){setTimeout(function(){throw e;});}
/* == modules-v1769.js == */
try{
/*
 * PEETRI PIZZA v17.69
 * Customer QR / Official products / System Health.
 * No upstream writes. Existing kitchen UI untouched.
 */
(() => {
  'use strict';

  if (window.PP1769Modules) return;

  const page = document.getElementById('settingsPage');
  if (!page) return;

  const style = document.createElement('style');
  style.textContent = `
    #pp1769{margin:24px 0;display:grid;gap:16px}
    #pp1769 .ppmod{
      background:#fff;border:1px solid #dce5df;
      border-radius:16px;padding:18px;min-width:0
    }
    #pp1769 h3{margin:0 0 8px;font-size:19px;color:#183b2a}
    #pp1769 p{margin:6px 0 12px;color:#53665b;font-size:14px}
    #pp1769 .ppmod-actions{display:flex;gap:8px;flex-wrap:wrap}
    #pp1769 button,#pp1769 .ppmod-link{
      border:1px solid #cbdcd1;background:#f3f8f4;
      color:#194f32;border-radius:10px;padding:10px 14px;
      font:600 14px system-ui;text-decoration:none;cursor:pointer
    }
    #pp1769 .ppmod-primary{background:#227747!important;color:white!important}
    #pp1769 .ppmod-list{margin:12px 0 0;padding:0;list-style:none}
    #pp1769 .ppmod-list li{
      padding:8px 0;border-bottom:1px solid #edf1ee;
      font-size:14px;overflow-wrap:anywhere
    }
    #pp1769 .ppmod-status{font-weight:600;color:#375644}
    #pp1769 video{
      display:block;width:100%;max-width:380px;
      border-radius:12px;margin:12px 0
    }
    #pp1769 [hidden]{display:none!important}
    @media(min-width:900px){
      #pp1769{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
  `;
  document.head.appendChild(style);

  const root = document.createElement('section');
  root.id = 'pp1769';
  root.setAttribute('aria-label','Täiendavad köögimoodulid');

  root.innerHTML = `
    <div class="ppmod">
      <h3>📦 Tooted LIVE</h3>
      <p>Ametlikul veebilehel märgitud puuduvad tooted ja lisandid.</p>
      <div class="ppmod-status" id="pp1769-products-state">Kontrollimata</div>
      <div class="ppmod-actions">
        <button type="button" id="pp1769-products-refresh">↻ Uuenda</button>
      </div>
      <ul class="ppmod-list" id="pp1769-products"></ul>
    </div>

    <div class="ppmod">
      <h3>🛡️ System Health 2.0</h3>
      <p>Serveri, salvestuse ja LIVE-ühenduse kontroll.</p>
      <div class="ppmod-status" id="pp1769-health-state">Kontrollimata</div>
      <div class="ppmod-actions">
        <button type="button" id="pp1769-health-refresh">↻ Kontrolli</button>
      </div>
      <ul class="ppmod-list" id="pp1769-health"></ul>
    </div>

    <div class="ppmod">
      <h3>🎁 Boonused QR</h3>
      <p>Kliendi QR-koodi lugemine. Boonuste muutmine pole selles moodulis lubatud.</p>
      <div class="ppmod-status" id="pp1769-qr-state">Skanner on välja lülitatud</div>
      <div class="ppmod-actions">
        <button type="button" class="ppmod-primary" id="pp1769-qr-start">◎ Ava kaamera</button>
        <button type="button" id="pp1769-qr-stop" hidden>Peata</button>
        <a class="ppmod-link" href="https://peetripizza.ee/bonus/"
           target="_blank" rel="noopener noreferrer">Ametlikud boonused ↗</a>
      </div>
      <video id="pp1769-video" playsinline muted autoplay hidden></video>
    </div>
  `;

  page.appendChild(root);

  const $ = id => document.getElementById(id);

  const setText = (id,value) => {
    const node = $(id);
    if(node) node.textContent = String(value);
  };

  function list(id,rows) {
    const host = $(id);
    host.replaceChildren();

    for (const row of rows) {
      const li = document.createElement('li');
      li.textContent = row;
      host.appendChild(li);
    }
  }

  async function getJSON(path) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(),12000);

    try {
      const response = await fetch(path,{
        credentials:'same-origin',
        cache:'no-store',
        headers:{Accept:'application/json'},
        signal:controller.signal
      });

      if(!response.ok) throw Error('HTTP '+response.status);

      const data = await response.json();
      if(!data || data.ok !== true) throw Error('API unavailable');

      return data;
    } finally {
      clearTimeout(timer);
    }
  }

  let productsBusy = false;
  let healthBusy = false;

  async function products() {
    if(productsBusy) return;
    productsBusy = true;
    setText('pp1769-products-state','Laadin...');

    try {
      const data = await getJSON('api/site-status.php');

      const toppings = Array.isArray(data.missing_toppings)
        ? data.missing_toppings : [];
      const items = Array.isArray(data.missing_products)
        ? data.missing_products : [];

      const rows = [
        ...items.map(x => '📦 '+String(x.name || 'Toode')),
        ...toppings.map(x => '➕ '+String(x.name || 'Lisand'))
      ];

      list('pp1769-products',
        rows.length ? rows : ['Puuduvad tooted või lisandid pole märgitud.']
      );

      setText('pp1769-products-state',
        data.stale
          ? '⚠ Kuvatakse varem salvestatud andmeid'
          : '● Ametlikud andmed · ainult lugemine'
      );
    } catch (_) {
      setText('pp1769-products-state','⚠ Andmeid ei õnnestunud laadida');
      list('pp1769-products',[]);
    } finally {
      productsBusy = false;
    }
  }

  async function health() {
    if(healthBusy) return;
    healthBusy = true;
    setText('pp1769-health-state','Kontrollin...');

    try {
      const data = await getJSON('api/system-health.php');

      const checks = Array.isArray(data.checks)
        ? data.checks : [];

      const rows = checks.map(c => {
        const mark = c.state === 'ok' ? '✓'
          : c.state === 'error' ? '✕'
          : c.state === 'warn' ? '⚠' : '•';

        return mark + ' ' +
          String(c.key || 'system') + ' — ' +
          String(c.message || '');
      });

      const fresh = Number(window.pp155LiveFreshAt) || 0;
      const age = Date.now() - fresh;
      const isLive = document.body.classList.contains('live-active');

      rows.push(
        !isLive ? '• LIVE: pole aktiivne'
        : fresh > 0 && age < 30000
          ? '✓ LIVE: värsked andmed'
          : '⚠ LIVE: andmed võivad olla aegunud'
      );

      list('pp1769-health',rows);

      setText('pp1769-health-state',
        data.healthy ? '● Süsteem kontrollitud'
                     : '⚠ Vajab tähelepanu'
      );

    } catch (_) {
      setText('pp1769-health-state','⚠ Kontroll ebaõnnestus');
      list('pp1769-health',[]);
    } finally {
      healthBusy = false;
    }
  }

  let stream = null;
  let running = false;
  let frame = null;

  const video = $('pp1769-video');

  function stopQR() {
    running = false;

    if(frame !== null) cancelAnimationFrame(frame);
    frame = null;

    if(stream) {
      for(const track of stream.getTracks()) track.stop();
    }

    stream = null;
    video.srcObject = null;
    video.hidden = true;

    $('pp1769-qr-start').hidden = false;
    $('pp1769-qr-stop').hidden = true;
  }

  async function startQR() {
    if(running) return;

    if(!('BarcodeDetector' in window)) {
      setText('pp1769-qr-state',
        'QR-skanner pole selles brauseris toetatud. Kasuta ametlikku boonuste lehte.'
      );
      return;
    }

    if(!navigator.mediaDevices?.getUserMedia) {
      setText('pp1769-qr-state','Kaamera pole saadaval');
      return;
    }

    let detector;

    try {
      if(typeof BarcodeDetector.getSupportedFormats === 'function') {
        const formats = await BarcodeDetector.getSupportedFormats();

        if(!formats.includes('qr_code')) {
          setText('pp1769-qr-state','QR-formaat pole toetatud');
          return;
        }
      }

      detector = new BarcodeDetector({formats:['qr_code']});

      stream = await navigator.mediaDevices.getUserMedia({
        audio:false,
        video:{facingMode:{ideal:'environment'}}
      });

      video.srcObject = stream;
      video.hidden = false;
      await video.play();

      running = true;
      $('pp1769-qr-start').hidden = true;
      $('pp1769-qr-stop').hidden = false;

      setText('pp1769-qr-state','Suuna kaamera QR-koodile');

      let lastScan = 0;

      async function scan(now) {
        if(!running) return;

        if(now-lastScan >= 300) {
          lastScan = now;

          try {
            const codes = await detector.detect(video);

            if(codes.length && codes[0].rawValue) {
              // Customer QR contents are never logged,
              // stored, displayed or sent to any server.
              stopQR();

              setText('pp1769-qr-state',
                '✓ QR-kood loetud. Kliendi boonuste kontrollimiseks kasuta ametlikku süsteemi.'
              );
              return;
            }
          } catch (_) {}
        }

        if(running) frame = requestAnimationFrame(scan);
      }

      frame = requestAnimationFrame(scan);

    } catch (_) {
      stopQR();
      setText('pp1769-qr-state',
        '⚠ Kaamera käivitamine ebaõnnestus'
      );
    }
  }

  $('pp1769-products-refresh').addEventListener('click',products);
  $('pp1769-health-refresh').addEventListener('click',health);
  $('pp1769-qr-start').addEventListener('click',startQR);

  $('pp1769-qr-stop').addEventListener('click',() => {
    stopQR();
    setText('pp1769-qr-state','Skanner on välja lülitatud');
  });

  document.addEventListener('visibilitychange',() => {
    if(document.hidden) stopQR();
  });

  const observer = new MutationObserver(() => {
    if(!page.classList.contains('active')) stopQR();
  });

  observer.observe(page,{
    attributes:true,
    attributeFilter:['class']
  });

  window.PP1769Modules = Object.freeze({
    refreshProducts:products,
    refreshHealth:health,
    stopScanner:stopQR,
    officialWrites:false
  });

  // Initial read-only status; subsequent refreshes are manual.
  products();
  health();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == modules-v1770.js == */
try{

(() => {
  'use strict';

  if (window.PP1770) return;

  const $ = id => document.getElementById(id);

  function text(id, value) {
    const el = $(id);
    if (el) el.textContent = value;
  }

  async function read(path) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);

    try {
      const response = await fetch(path, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {Accept: 'application/json'},
        signal: controller.signal
      });

      if (!response.ok) throw Error('HTTP ' + response.status);

      const json = await response.json();

      if (json?.ok !== true)
        throw Error('API unavailable');

      return json;
    } finally {
      clearTimeout(timeout);
    }
  }

  function create(tag, attributes = {}, label = '') {
    const node = document.createElement(tag);

    for (const [key, value] of Object.entries(attributes))
      node.setAttribute(key, value);

    node.textContent = label;
    return node;
  }

  function install() {
    const products = $('pp1769-products');
    const health = $('pp1769-health');
    const qr = $('pp1769-qr-state');

    if (!products || !health || !qr) return false;

    if ($('pp1770-counts')) return true;

    // 3 — Product search and separate counts.
    const productBox = products.closest('.ppmod');

    const counts = create('p', {id:'pp1770-counts'},
      'Toodete saadavust kontrollitakse.');

    productBox.insertBefore(counts, products);

    // 6 — Live operational diagnostics.
    const healthBox = health.closest('.ppmod');

    const extra = create('div', {
      id:'pp1770-health-extra',
      'aria-live':'polite'
    });

    extra.style.cssText =
      'border-top:1px solid #e4ebe6;margin-top:14px;' +
      'padding-top:12px;font-size:14px;line-height:1.7';

    const healthTitle = create('strong', {},
      'Täiendav seire');

    const healthText = create('div', {
      id:'pp1770-health-text'
    }, 'Kontrollimata');

    extra.append(healthTitle, healthText);
    healthBox.appendChild(extra);

    const refresh = create('button', {
      type:'button',
      id:'pp1770-refresh'
    }, '↻ Uuenda kõiki andmeid');

    refresh.style.marginTop = '10px';
    extra.appendChild(refresh);

    // 4 — Explain QR limitations accurately.
    const qrBox = qr.closest('.ppmod');

    const note = create('p', {
      id:'pp1770-qr-note'
    }, 'QR-koodi lugemine ei kuva automaatselt ' +
       'kliendi boonuste saldot ega muuda boonuspunkte. ' +
       'Selleks on vaja ametliku süsteemi kinnitatud API-t.');

    qrBox.appendChild(note);

    let busy = false;

    async function update() {
      if (busy) return;
      busy = true;
      refresh.disabled = true;

      text('pp1770-health-text', 'Kontrollin ühendusi...');

      try {
        const [site, devices, system] =
          await Promise.allSettled([
            read('api/site-status.php'),
            read('api/heartbeat.php'),
            read('api/system-health.php')
          ]);

        const lines = [];

        if (site.status === 'fulfilled') {
          const s = site.value;
          const a = Array.isArray(s.missing_products)
            ? s.missing_products.length : 0;
          const b = Array.isArray(s.missing_toppings)
            ? s.missing_toppings.length : 0;

          text('pp1770-counts',
            'Puuduvad tooted: ' + a +
            ' · Lisandid: ' + b +
            (s.stale ? ' · ⚠ Aegunud andmed' : '')
          );

          lines.push(s.stale
            ? '⚠ Veebilehe andmed: aegunud vahemälu'
            : '✓ Veebilehe andmed: saadaval');
        } else {
          text('pp1770-counts',
            '⚠ Veebilehe saadavusandmeid ei saanud kontrollida');
          lines.push('⚠ Veebilehe ühendus: kontroll ebaõnnestus');
        }

        if (devices.status === 'fulfilled') {
          const d = devices.value;
          const now = Number(d.now) || 0;
          const list = Array.isArray(d.devices) ? d.devices : [];

          const online = list.filter(x =>
            Number(x.seen) > 0 &&
            now - Number(x.seen) <= 120
          ).length;

          lines.push('✓ Tahvelarvutid / seadmed: ' +
            online + ' aktiivset · ' +
            list.length + ' registreeritud');

          const liveFresh = list.filter(x =>
            x.mode === 'live' &&
            Number(x.live_at) > 0 &&
            now - Number(x.live_at) <= 45
          ).length;

          lines.push('• Värske LIVE-signaaliga seadmed: ' +
            liveFresh);
        } else {
          lines.push('⚠ Seadmete jälgimine pole saadaval');
        }

        if (system.status === 'fulfilled') {
          lines.push(system.value.healthy
            ? '✓ Serveri põhikontroll: korras'
            : '⚠ Serveri põhikontroll: vajab tähelepanu');
        } else {
          lines.push('⚠ Serveri diagnostika pole saadaval');
        }

        // These are actual checks, not assertions that
        // the official write API or printers work.
        lines.push('• Ametlikud kirjutustoimingud: välja lülitatud');

        text('pp1770-health-text', lines.join('\n'));
        healthText.style.whiteSpace = 'pre-line';

        const time = new Intl.DateTimeFormat('et-EE', {
          hour:'2-digit',minute:'2-digit',second:'2-digit',
          timeZone:'Europe/Tallinn'
        }).format(new Date());

        refresh.textContent = '↻ Uuenda · ' + time;

      } catch (_) {
        text('pp1770-health-text',
          '⚠ Diagnostika katkestati');
      } finally {
        busy = false;
        refresh.disabled = false;
      }
    }

    refresh.addEventListener('click', async () => {
      window.PP1769Modules?.refreshProducts();
      window.PP1769Modules?.refreshHealth();
      await update();
    });

    // Refresh diagnostics only while settings are in view.
    let lastRefresh = 0;

    const observer = new MutationObserver(() => {
      const page = $('settingsPage');

      if (!page?.classList.contains('active') ||
          document.hidden) return;

      if (Date.now() - lastRefresh < 60000) return;

      lastRefresh = Date.now();
      update();
    });

    observer.observe($('settingsPage'), {
      attributes:true,
      attributeFilter:['class']
    });

    update();

    window.PP1770 = Object.freeze({
      refresh:update,
      officialWrites:false,
      customerBonusWrites:false,
      productWrites:false
    });

    return true;
  }

  if (!install()) {
    document.addEventListener('DOMContentLoaded', install, {
      once:true
    });
  }
})();
}catch(e){setTimeout(function(){throw e;});}
/* == boonused-menu-v1775.js == */
try{

(() => {
  'use strict';

  if (window.PP1775Boonused) return;

  const menu = document.getElementById('pp1775-bonus-menu');
  const page = document.getElementById('pp1775-bonus-page');
  const container = document.getElementById('pp1775-bonus-container');

  if (!menu || !page || !container) return;

  const settingsMenu = document.querySelector(
    '[data-page="settings"]'
  );

  if (!settingsMenu) return;

  function moveQR() {
    const qr = document.getElementById('pp1769-qr-state');
    const panel = qr?.closest('.ppmod');

    if (!panel) return false;

    if (panel.parentElement !== container) {
      container.appendChild(panel);
    }

    return true;
  }

  function closeDrawer() {
    const drawer = document.getElementById('drawer');
    const backdrop = document.getElementById('backdrop');
    const menuBtn = document.getElementById('menuBtn');

    drawer?.classList.remove('open');

    if (drawer) drawer.setAttribute('aria-hidden','true');
    if (backdrop) backdrop.hidden = true;
    if (menuBtn) menuBtn.setAttribute('aria-expanded','false');
  }

  function openBonus() {
    if (!moveQR()) {
      console.warn('Boonused QR module unavailable');
      return;
    }

    // Existing application navigation handles
    // normal page cleanup and menu state.
    settingsMenu.click();

    // Switch to the dedicated QR page.
    document.querySelectorAll('.page').forEach(node => {
      node.classList.toggle('active', node === page);
    });

    document.querySelectorAll('[data-page]').forEach(node => {
      node.classList.remove('active');
    });

    menu.classList.add('active');
    document.body.classList.remove('pp-orders-view');

    const title = document.getElementById('pageTitle');
    const subtitle = document.getElementById('pageSubtitle');

    if (title) title.textContent = 'Boonused QR';
    if (subtitle) {
      subtitle.textContent = 'Kliendiboonuste QR-koodi lugemine.';
    }

    closeDrawer();
    window.scrollTo({top:0,behavior:'smooth'});
  }

  menu.addEventListener('click', openBonus);

  // Other navigation buttons use the existing
  // application routing. Only clear our own state.
  document.querySelectorAll('[data-page]').forEach(button => {
    button.addEventListener('click', () => {
      if (!page.classList.contains('active')) return;

      window.PP1769Modules?.stopScanner();
      page.classList.remove('active');
      menu.classList.remove('active');
    });
  });

  // Stop camera when opening another page through
  // any other application navigation.
  const observer = new MutationObserver(() => {
    if (!page.classList.contains('active')) {
      window.PP1769Modules?.stopScanner();
      menu.classList.remove('active');
    }
  });

  observer.observe(page, {
    attributes:true,
    attributeFilter:['class']
  });

  window.addEventListener('pagehide', () => {
    window.PP1769Modules?.stopScanner();
  });

  window.PP1775Boonused = Object.freeze({
    open:openBonus,
    available:moveQR,
    officialWrites:false
  });
})();
}catch(e){setTimeout(function(){throw e;});}
/* == boonused-qr-v1776.js == */
try{

(() => {
  'use strict';

  if (window.PP1776QR) return;

  const page = document.getElementById('pp1775-bonus-page');
  const container = document.getElementById('pp1775-bonus-container');

  if (!page || !container) return;

  const status = () => document.getElementById('pp1769-qr-state');

  const setStatus = value => {
    if (status()) status().textContent = value;
  };

  const fileInput = document.createElement('input');
  fileInput.type = 'file';
  fileInput.accept = 'image/*';
  fileInput.id = 'pp1776-qr-file';
  fileInput.hidden = true;
  fileInput.setAttribute('aria-label', 'Vali QR-koodi pilt');

  const button = document.createElement('button');
  button.type = 'button';
  button.id = 'pp1776-qr-image';
  button.textContent = '▣ Vali QR-pilt';
  button.className = 'secondary';

  const note = document.createElement('p');
  note.id = 'pp1776-qr-info';
  note.textContent =
    'QR-koodi töödeldakse ainult selles seadmes. ' +
    'Kliendiandmeid ei salvestata.';

  note.style.cssText =
    'font-size:13px;line-height:1.5;color:#627367;' +
    'margin-top:12px';

  let scanning = false;

  function mount() {
    const qr = document.getElementById('pp1769-qr-state');
    const card = qr?.closest('.ppmod');

    if (!card) return false;

    if (card.parentElement !== container) {
      container.appendChild(card);
    }

    const actions = card.querySelector('.ppmod-actions');

    if (!actions) return false;

    if (!button.isConnected) actions.appendChild(button);
    if (!fileInput.isConnected) card.appendChild(fileInput);
    if (!note.isConnected) card.appendChild(note);

    return true;
  }

  async function inspect(file) {
    if (scanning || !file) return;

    if (!('BarcodeDetector' in window)) {
      setStatus(
        '⚠ See brauser ei toeta QR-pildi lugemist. ' +
        'Kasuta toetatud brauserit või ametlikku süsteemi.'
      );
      return;
    }

    if (!file.type.startsWith('image/')) {
      setStatus('⚠ Vali pildifail.');
      return;
    }

    if (file.size > 8 * 1024 * 1024) {
      setStatus('⚠ Pilt on liiga suur (kuni 8 MB).');
      return;
    }

    scanning = true;
    button.disabled = true;
    setStatus('QR-koodi kontrollimine...');

    let bitmap;

    try {
      const detector = new BarcodeDetector({
        formats: ['qr_code']
      });

      bitmap = await createImageBitmap(file);

      const found = await detector.detect(bitmap);

      if (found.length > 0 && found[0].rawValue) {
        // QR value stays entirely inside the browser.
        // It is never displayed, persisted or uploaded.
        setStatus(
          '✓ QR-kood loetud. ' +
          'Boonuste saldo kontrollimiseks ava ametlik süsteem.'
        );

        window.PP1769Modules?.stopScanner();
      } else {
        setStatus(
          '⚠ QR-koodi ei leitud. Proovi selgemat pilti.'
        );
      }

    } catch (_) {
      setStatus(
        '⚠ Pilti ei saanud lugeda. ' +
        'Proovi kaamerat või teist pilti.'
      );
    } finally {
      if (bitmap) bitmap.close();
      fileInput.value = '';
      scanning = false;
      button.disabled = false;
    }
  }

  button.addEventListener('click', () => {
    if (!scanning) fileInput.click();
  });

  fileInput.addEventListener('change', event => {
    const file = event.target.files?.[0];

    if (file) inspect(file);
  });

  // Move the QR card into its dedicated menu page.
  mount();

  const menu = document.getElementById('pp1775-bonus-menu');

  menu?.addEventListener('click', () => {
    // Existing navigation activates the page.
    // Reuse the same scanner rather than cloning it.
    queueMicrotask(mount);
  });

  const observer = new MutationObserver(() => {
    if (!page.classList.contains('active')) {
      window.PP1769Modules?.stopScanner();
    }
  });

  observer.observe(page, {
    attributes: true,
    attributeFilter: ['class']
  });

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      window.PP1769Modules?.stopScanner();
    }
  });

  window.PP1776QR = Object.freeze({
    mount,
    customerLookupEnabled: false,
    bonusWritesEnabled: false
  });
})();
}catch(e){setTimeout(function(){throw e;});}
/* == settings-cleanup-v1782.js == */
try{

(() => {
  'use strict';

  if (window.PP1782Cleanup) return;

  const $ = id => document.getElementById(id);

  const settings = $('settingsPage');
  const products = $('productsPage');

  if (!settings || !products) return;

  const css = document.createElement('style');

  css.textContent = `
    #pp1770-search,
    #pp1770-health-extra,
    #pp1772 {
      display: none !important;
    }


    #pp1790-health-details {
      margin-top: 16px;
      border: 1px solid #dce8df;
      border-radius: 14px;
      overflow: hidden;
    }

    #pp1790-health-details > summary {
      padding: 15px 17px;
      color: #205a39;
      background: #f3f7f4;
      font-weight: 700;
      cursor: pointer;
      list-style-position: inside;
    }

    #pp1790-health-details[open] > summary {
      border-bottom: 1px solid #dce8df;
    }

    #pp1790-health-details > #pp1769-health {
      padding: 15px;
      overflow-wrap: anywhere;
    }

    #pp1790-health-details[open] #pp1770-health-extra,
    #pp1790-health-details[open] #pp1772 {
      display: block !important;
    }

    #pp1782-health-home[hidden] {
      display: none !important;
    }

    #pp1782-health-home {
      margin: 18px 0;
    }

    #pp1782-health-home > .ppmod {
      background: #fff;
      border: 1px solid #dce5df;
      border-radius: 16px;
      padding: 18px;
      min-width: 0;
    }

    #pp1782-health-home h3 {
      color: #183b2a;
    }

    #pp1782-health-home #pp1773 {
      margin: 12px 0;
    }

    #pp1782-health-home .ppmod-list {
      list-style: none;
      padding: 0;
    }

    #pp1782-health-home .ppmod-list li {
      padding: 8px 0;
      border-bottom: 1px solid #edf1ee;
      overflow-wrap: anywhere;
    }

    #pp1769 {
      margin: 16px 0;
      display: block;
    }

    #pp1769 > .ppmod {
      margin-bottom: 16px;
    }
  `;

  document.head.appendChild(css);

  const healthHome = document.createElement('div');
  healthHome.id = 'pp1782-health-home';
  healthHome.hidden = true;
  // Keep Health inside the settings panel, not outside it.
  const panel = settings.querySelector('.panel') || settings;
  panel.appendChild(healthHome);

  let currentTab = 'kook';

  function tabName(button) {
    if (!button || !settings.contains(button)) return null;

    const value = (button.textContent || '')
      .replace(/[^\p{L}]/gu, '')
      .toLocaleLowerCase('et');

    if (value === 'köök') return 'kook';
    if (value === 'heli') return 'heli';
    if (value === 'printer') return 'printer';
    if (value === 'süsteem') return 'system';

    return null;
  }

  function selectedTab() {
    const buttons = [...settings.querySelectorAll('button')];

    for (const button of buttons) {
      const tab = tabName(button);
      if (!tab) continue;

      if (
        button.classList.contains('active') ||
        button.classList.contains('is-active') ||
        button.getAttribute('aria-selected') === 'true'
      ) {
        return tab;
      }
    }

    return null;
  }

  function updateHealthVisibility() {
    const activeSystem = [...settings.querySelectorAll('button')]
      .some(button => tabName(button) === 'system' &&
        (button.classList.contains('active') ||
         button.classList.contains('is-active') ||
         button.getAttribute('aria-selected') === 'true' ||
         button.getAttribute('aria-pressed') === 'true'));

    healthHome.hidden =
      !settings.classList.contains('active') ||
      !(currentTab === 'system' || activeSystem);
  }


  // PP1790_HEALTH_DETAILS
  function compactHealth() {
    const healthList = $('pp1769-health');
    const compact = $('pp1773');

    if (!healthList || !compact) return;

    const card = healthList.closest('.ppmod');

    if (!card || !card.closest('#pp1782-health-home')) return;

    let details = $('pp1790-health-details');

    if (!details) {
      details = document.createElement('details');
      details.id = 'pp1790-health-details';

      const summary = document.createElement('summary');
      summary.textContent = 'Täpsem diagnostika';

      details.appendChild(summary);
      card.appendChild(details);
    }

    // Move original nodes, never clone or
    // replace existing API handlers.
    if (details.contains(compact)) {
      card.insertBefore(compact, details);
    } else if (!card.contains(compact)) {
      card.insertBefore(compact, details);
    }

    if (healthList.parentElement !== details) {
      details.appendChild(healthList);
    }
  }

  function relocate() {
    const moduleRoot = $('pp1769');
    const productList = $('pp1769-products');
    const healthList = $('pp1769-health');

    // Remove the unwanted search even if an older
    // cached module has recreated it.
    $('pp1770-search')?.remove();

    // Remove duplicate diagnostics from the compact
    // view; the original detailed checks are retained.
    const oldExtra = $('pp1770-health-extra');
    if (oldExtra) oldExtra.hidden = true;

    const oldMonitor = $('pp1772');
    if (oldMonitor) oldMonitor.hidden = true;

    // Move the existing Health card, never clone it.
    const healthCard = healthList?.closest('.ppmod');

    if (healthCard &&
        healthCard.parentElement !== healthHome) {
      healthHome.appendChild(healthCard);
    }

    // Move the existing Products card to Tooted.
    // Keep its original root so its styles and
    // button event handlers continue working.
    if (moduleRoot && productList &&
        moduleRoot.parentElement !== products) {
      products.appendChild(moduleRoot);
    }

    compactHealth();
    updateHealthVisibility();
  }

  settings.addEventListener('click', event => {
    const button = event.target.closest('button');
    const tab = tabName(button);

    if (!tab) return;

    currentTab = tab;

    // Let the original tabs finish their own
    // navigation before adjusting visibility.
    setTimeout(() => {
      currentTab = selectedTab() || currentTab;
      relocate();
    }, 0);
  });

  const settingsObserver = new MutationObserver(() => {
    if (settings.classList.contains('active')) {
      currentTab = selectedTab() || currentTab;
    }
    updateHealthVisibility();
  });

  settingsObserver.observe(settings, {
    attributes: true,
    attributeFilter: ['class']
  });

  document.addEventListener('click', event => {
    if (event.target.closest('[data-page="settings"]')) {
      setTimeout(() => {
        currentTab = selectedTab() || 'kook';
        relocate();
      }, 0);
    }
  });

  // Other modules may initialize after this script.
  // Reconcile once more without adding polling.
  relocate();
  setTimeout(relocate, 500);
  setTimeout(relocate, 1500);

  window.PP1782Cleanup = Object.freeze({
    refresh: relocate,
    diagnostics: () => ({
      tab: currentTab,
      productLocation:
        $('pp1769')?.parentElement?.id || 'missing',
      healthLocation:
        $('pp1769-health')?.closest('.ppmod')
          ?.parentElement?.id || 'missing',
      searchPresent: !!$('pp1770-search'),
      officialWrites: false
    })
  });
})();
}catch(e){setTimeout(function(){throw e;});}
/* == logo-fallback-v1795.js == */
try{
(() => {
  'use strict';

  function init() {
    document.querySelectorAll('.pp-logo-slot img').forEach(img => {
      const fallback = img.nextElementSibling;

      if (!fallback ||
          !fallback.classList.contains('pp-logo-fallback')) return;

      const showFallback = () => {
        img.hidden = true;
        fallback.hidden = false;
      };

      img.addEventListener('error', showFallback);

      if (img.complete && img.naturalWidth === 0) {
        showFallback();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, {once:true});
  } else {
    init();
  }
})();
}catch(e){setTimeout(function(){throw e;});}
/* == statistics-pro-v1800.js == */
try{

(()=>{
'use strict';

function init(){
 const page=document.getElementById('statisticsPage');
 const panel=page?.querySelector('.panel');
 if(!panel || document.getElementById('pp1800-dashboard'))return;

 const root=document.createElement('section');
 root.id='pp1800-dashboard';
 root.setAttribute('aria-label','Serveri statistika');

 root.innerHTML=`
  <div class="sp-hero">
   <div>
    <span class="sp-eyebrow">PEETRI PIZZA · ANALYTICS</span>
    <h3>Statistika ülevaade</h3>
    <p>Valitud pizzeria kogutud andmed</p>
   </div>
   <div class="sp-periods" role="group" aria-label="Periood">
    <button type="button" data-period="today" aria-pressed="true">Täna</button>
    <button type="button" data-period="yesterday" aria-pressed="false">Eile</button>
    <button type="button" data-period="month" aria-pressed="false">See kuu</button>
    <button type="button" data-period="lastmonth" aria-pressed="false">Eelmine kuu</button>
   </div>
  </div>
  <div class="sp-kpis">
   <article class="sp-kpi"><small>Tellimusi</small><strong id="sp-orders">—</strong></article>
   <article class="sp-kpi"><small>Pitsasid</small><strong id="sp-pizzas">—</strong></article>
   <article class="sp-kpi"><small>Käive*</small><strong id="sp-revenue">—</strong></article>
   <article class="sp-kpi"><small>Keskmine ost*</small><strong id="sp-average">—</strong></article>
  </div>
  <div class="sp-grid">
   <section class="sp-panel">
    <h4 id="sp-chart-title">Tellimused tundide järgi</h4>
    <div id="sp-chart" class="sp-bars" role="img" aria-label="Tellimuste graafik"></div>
    <p id="sp-peak" class="sp-peak"></p>
   </section>
   <section class="sp-panel">
    <h4>Populaarsemad pitsad</h4>
    <div id="sp-rank" class="sp-rank"></div>
   </section>
  </div>
  <section class="sp-panel sp-closed" id="sp-closed" hidden>
   <h4>Kinni olnud <small>kodulehel, lahtiolekuajal</small></h4>
   <p class="sp-closed-sum"><strong id="sp-closed-min">—</strong><span id="sp-closed-n"></span></p>
   <p id="sp-closed-by" class="sp-closed-by"></p>
   <ul id="sp-closed-list" class="sp-closed-list"></ul>
  </section>
  <p id="sp-state" class="sp-message" role="status" aria-live="polite"></p>
  <p class="sp-note">* Käive ja keskmine ost põhinevad ainult tellimustel, mille summad on salvestatud. Varasemad andmed võivad olla puudulikud.</p>
 `;

 panel.prepend(root);

 const $=id=>root.querySelector('#'+id);
 const euro=c=>(Number(c)/100).toLocaleString(
  'et-EE',{style:'currency',currency:'EUR'}
 );
 const integer=v=>Math.max(0,Math.floor(Number(v)||0));
 const number=v=>integer(v).toLocaleString('et-EE');

 let revision=0;
 let controller=null;
 let good=null; // 21.0.37: {period, day, at} of the numbers on the screen
 const dayKey=()=>new Date().toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});

 // v19.5 (owner 15.12): the value sits on top of each bar (hours), the busiest bar is darker, empty bars are a thin line.
 function bars(values,labels,opts){
  const box=$('sp-chart');
  box.replaceChildren();
  box.className='sp-bars '+(opts&&opts.kind==='days'?'sp-days':'sp-hours');
  const max=Math.max(1,...values);
  const top=Math.max(...values);
  values.forEach((raw,index)=>{
   const v=integer(raw);
   const item=document.createElement('div');
   item.className='sp-bar'+(v&&v===top?' sp-top':'')+(v?'':' sp-zero');
   item.title=(opts&&opts.titles?opts.titles[index]:labels[index])+' · '+v+(v===1?' tellimus':' tellimust');

   const val=document.createElement('u');
   val.textContent=v?String(v):'';

   const bar=document.createElement('i');
   bar.style.height=(v?Math.max(6,Math.round(v/max*150)):2)+'px';

   const label=document.createElement('b');
   label.textContent=labels[index];

   item.append(val,bar,label);
   box.append(item);
  });
  box.setAttribute('aria-label',
    'Tellimusi kokku '+number(values.reduce((a,b)=>a+integer(b),0))
  );
 }

 function ranking(data){
  const box=$('sp-rank');
  box.replaceChildren();
  const entries=Object.entries(
   data && typeof data==='object' ? data : {}
  ).filter(([name,value])=>name && integer(value)>0)
   .sort((a,b)=>integer(b[1])-integer(a[1])).slice(0,6);

  if(!entries.length){
   box.textContent='Pitsade andmed puuduvad.';
   return;
  }

  const max=integer(entries[0][1])||1;
  entries.forEach(([name,value])=>{
   const row=document.createElement('div');
   row.className='sp-rank-item';

   const title=document.createElement('span');
   title.textContent=name;

   const count=document.createElement('strong');
   count.textContent=number(value)+'×';

   const track=document.createElement('div');
   track.className='sp-track';

   const fill=document.createElement('i');
   fill.style.width=(integer(value)/max*100)+'%';
   track.append(fill);
   row.append(title,count,track);
   box.append(row);
  });
 }

 // v19.47 owner 18.12 «на кухне в статистике обозначь скоко кухня была закрыта»: KINNI on peetripizza.ee inside opening hours.
 const WHO={ise:'Pitseeria ise',omanik:'Robinsoni OS',ajakava:'Lahtiolekuaeg'};
 const dur=m=>{m=integer(Math.round(Number(m)||0));return m<60?m+' min':Math.floor(m/60)+' h'+(m%60?' '+(m%60)+' min':'');};
 const hm=ms=>new Date(Number(ms)).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});
 function closedBox(c,day){
  const box=$('sp-closed'),list=$('sp-closed-list'),by=$('sp-closed-by');
  list.replaceChildren();by.textContent='';
  if(!c || typeof c!=='object'){box.hidden=true;return;}
  box.hidden=false;
  const n=integer(c.n);
  box.classList.remove('sp-closed-none');
  if(!c.seen){box.hidden=true;return;} // v21.0.62: nothing known = no block
  $('sp-closed-min').textContent=n?dur(c.min):'0 min';
  $('sp-closed-n').textContent=n?n+' '+(n===1?'kord':'korda'):'Ei olnud kinni';
  box.classList.toggle('sp-closed-none',!n);
  if(!n)return;
  if(day && Array.isArray(c.list) && c.list.length){
   c.list.slice().reverse().forEach(x=>{
    const li=document.createElement('li');
    const t=document.createElement('b');t.textContent=hm(x.a)+'–'+(x.now?'praegu':hm(x.b));
    const d=document.createElement('span');d.textContent=dur((Number(x.b)-Number(x.a))/60000);
    const w=document.createElement('small');w.textContent=WHO[x.by]||WHO.ise;
    if(x.now)li.className='sp-closed-now';
    li.append(t,d,w);list.append(li);
   });
  }else{
   by.textContent=Object.entries(c.by&&typeof c.by==='object'?c.by:{})
    .filter(([k,v])=>WHO[k]&&integer(v)>0).map(([k,v])=>WHO[k]+' '+dur(v)).join(' · ');
  }
 }

 async function load(period){
  const seq=++revision;
  if(controller)controller.abort();
  controller=new AbortController();

  $('sp-state').textContent='Laadin andmeid…';

  try{
   const response=await fetch(
    'api/kitchen-analytics.php?period='+encodeURIComponent(period),
    {
     method:'GET',
     credentials:'same-origin',
     cache:'no-store',
     signal:controller.signal,
     headers:{Accept:'application/json'}
    }
   );

   if(!response.ok)throw Error('HTTP '+response.status);
   const data=await response.json();
   if(!data || data.ok!==true || !data.report){
    throw Error('Andmed pole saadaval');
   }
   if(seq!==revision)return;

   const r=data.report;
   $('sp-orders').textContent=number(r.orders);
   $('sp-pizzas').textContent=number(r.pizzas);

   const moneyOrders=integer(r.amount_orders);
   $('sp-revenue').textContent=moneyOrders?euro(r.amount_cents):'—';
   $('sp-average').textContent=moneyOrders && r.avg_check_cents!=null
    ?euro(r.avg_check_cents):'—';

   const peak=$('sp-peak');peak.textContent='';
   if(period==='today' || period==='yesterday'){
    // v19.5 owner 15.12: «пиццерия работает в среднем с 9 до 23» — only 9:00–23:00, wider only if orders came outside
    const hours=Array.isArray(r.hours)?r.hours:[];
    const all=Array.from({length:24},(_,i)=>integer(hours[i]));
    let a=9,b=22;
    all.forEach((v,i)=>{if(v){a=Math.min(a,i);b=Math.max(b,i);}});
    const idx=Array.from({length:b-a+1},(_,i)=>a+i);
    $('sp-chart-title').textContent='Tellimused tundide järgi';
    bars(idx.map(i=>all[i]),idx.map(i=>String(i)),{kind:'hours',titles:idx.map(i=>i+':00–'+(i+1)+':00')});
    const best=idx.reduce((m,i)=>all[i]>all[m]?i:m,idx[0]);
    if(all[best])peak.textContent='Kõige kiirem tund: '+best+':00–'+(best+1)+':00 · '+all[best]+' '+(all[best]===1?'tellimus':'tellimust');
   }else{
    // v19.5: every day of the month on its own bar (days without orders stay as a thin line), labels 1, 5, 10…
    const days=r.days && typeof r.days==='object'?r.days:{};
    const from=String(data.from||''),to=String(data.to||'');
    const list=[];
    if(/^\d{4}-\d\d-\d\d$/.test(from)&&/^\d{4}-\d\d-\d\d$/.test(to)){
     for(let d=new Date(from+'T12:00:00Z');d.toISOString().slice(0,10)<=to&&list.length<62;d.setUTCDate(d.getUTCDate()+1))list.push(d.toISOString().slice(0,10));
    }else list.push(...Object.keys(days).sort());

    $('sp-chart-title').textContent='Tellimused päevade järgi';
    if(list.length&&Object.keys(days).length){
     const vals=list.map(k=>integer(days[k]?.n));
     const dn=k=>Number(k.slice(8));
     bars(vals,list.map(k=>{const n=dn(k);return n===1||n%5===0?String(n):'';}),
      {kind:'days',titles:list.map(k=>dn(k)+'.'+Number(k.slice(5,7)))});
     const bi=vals.reduce((m,v,i)=>v>vals[m]?i:m,0);
     const MON=['jaan','veebr','märts','apr','mai','juuni','juuli','aug','sept','okt','nov','dets'];
     if(vals[bi])peak.textContent='Parim päev: '+dn(list[bi])+'. '+MON[Number(list[bi].slice(5,7))-1]+' · '+vals[bi]+' '+(vals[bi]===1?'tellimus':'tellimust');
    }else{
     $('sp-chart').replaceChildren();
     $('sp-chart').textContent='Andmed puuduvad.';
    }
   }

   ranking(r.top);
   root.classList.toggle('sp-none',integer(r.orders)===0); // v21.0.62: no orders = one line, not five empty boxes
   closedBox(r.closed,period==='today' || period==='yesterday');
   good={period,day:dayKey(),at:Date.now()};
   $('sp-state').textContent=integer(r.orders)===0?(period==='today'?'Täna pole veel ühtegi tellimust.':'Selles perioodis tellimusi pole.'):
    'Serveri andmed · '+number(r.orders)+(integer(r.orders)===1?' tellimus':' tellimust')+' valitud perioodil';

  }catch(e){
   if(seq!==revision || e.name==='AbortError')return;
   // 21.0.37: the page reads itself again every minute; one lost answer wiped all numbers. The same period of the same day stays, with its time.
   if(good&&good.period===period&&good.day===dayKey()){
    $('sp-state').textContent='Ühendust pole. Numbrid on kella '+hm(good.at)+' seisuga.';
    return;
   }
   good=null;root.classList.remove('sp-none');
   for(const id of ['sp-orders','sp-pizzas','sp-revenue','sp-average']){
    $(id).textContent='—';
   }
   $('sp-chart').replaceChildren();
   $('sp-rank').replaceChildren();
   closedBox(null);
   $('sp-state').textContent=
    'Statistikat ei saanud laadida. Kontrolli internetti, leht proovib ise uuesti.';
  }
 }

 root.querySelectorAll('[data-period]').forEach(button=>{
  button.addEventListener('click',()=>{
   root.querySelectorAll('[data-period]').forEach(b=>{
    b.setAttribute('aria-pressed',
      String(b===button)
    );
   });
   load(button.dataset.period);
  });
 });

 load('today');
 // 18.46.1 owner: «когда открываешь статистику цифры за день 0» — the report was loaded only once, when the dashboard
 // opened (often in the morning, before any order). Reload the chosen period every time the page is opened, and
 // once a minute while it stays open.
 let shown=false,lastAt=Date.now();
 const current=()=>root.querySelector('[data-period][aria-pressed="true"]')?.dataset.period||'today';
 setInterval(()=>{
  const vis=!!root.offsetParent&&!document.hidden;
  if(vis&&(!shown||Date.now()-lastAt>60000)){lastAt=Date.now();load(current());}
  shown=vis;
 },1000);
}

if(document.readyState==='loading'){
 document.addEventListener('DOMContentLoaded',init,{once:true});
}else{
 init();
}
})();
}catch(e){setTimeout(function(){throw e;});}
/* == kitchen-design-switch-v1799.js == */
try{

(()=>{
'use strict';
const KEY='pp-kitchen-appearance-v1799';

function selected(){
 try{return localStorage.getItem(KEY)==='2'?'2':'1'}
 catch{return '1'}
}

function apply(value){
 document.body.classList.toggle('pp-design-two',value==='2');
}

function init(){
 apply(selected());

 const page=document.getElementById('settingsPage');
 if(!page || document.getElementById('pp1799-themes'))return;

 const section=document.createElement('section');
 section.id='pp1799-themes';
 section.innerHTML=`
  <h3>Kujundus</h3>
  <p>Vali köögi kujundus. Seade kehtib ainult selles seadmes.</p>
  <label>
   <input type="radio" name="pp1799-theme" value="1">
   Kujundus 1 · Klassikaline
  </label>
  <label>
   <input type="radio" name="pp1799-theme" value="2">
   Kujundus 2 · Premium Clean
  </label>`;

 // v18.2: last card of Seaded → Süsteem (the tab script sorts it there), not above the tabs, so the tabs do not jump.
 const panel=page.querySelector(':scope>.panel');
 if(panel)panel.append(section);
 else page.append(section);

 const input=section.querySelector(
  'input[value="'+selected()+'"]'
 );
 if(input)input.checked=true;

 section.addEventListener('change',event=>{
  if(event.target.name!=='pp1799-theme')return;
  const value=event.target.value;
  try{localStorage.setItem(KEY,value)}catch{}
  apply(value);
 });

}

if(document.readyState==='loading'){
 document.addEventListener('DOMContentLoaded',init,{once:true});
}else{
 init();
}
})();
}catch(e){setTimeout(function(){throw e;});}
/* == order-dedup-v1801.js == */
try{
/* Peetri Pizza v18.01 — presentation-only duplicate topping cleanup.
   Never mutates order data, status, LIVE, printing, timers, or sound.
   Applies within ONE product line: different pizzas retain independent toppings. */
(function () {
  'use strict';
  if (window.PP1801OrderDedup) return;
  const root = document.getElementById('ordersPage');
  if (!root) return;

  function normalized(text) {
    return String(text || '')
      .normalize('NFKC')
      .toLocaleLowerCase('et-EE')
      .replace(/^[\s+−-]+/u, '')
      .replace(/\s+/gu, ' ')
      .trim();
  }

  function clean(line) {
    const extras = line.querySelector('.pp177-extras');
    if (!extras) return;
    // ops-v1754 copies ALL '+ LISA' toppings to green modifier chips but
    // leaves the original summary visible. Hide that copied source block.
    // The check is restricted to the same product line; no pizza is merged.
    if (extras.classList.contains('pp1754-moved')) {
      if (extras.style.getPropertyValue('display') !== 'none' ||
          extras.style.getPropertyPriority('display') !== 'important') {
        extras.style.setProperty('display', 'none', 'important');
      }
      if (!extras.hidden) extras.hidden = true;
      return;
    }
    const pills = Array.from(line.querySelectorAll(
      '.pp177-mods em, .pp94-specs:not(.pp177-extras) em'
    ));
    const shown = new Set(pills.map(el => normalized(el.textContent)).filter(Boolean));
    const items = Array.from(extras.querySelectorAll('em'));
    if (!items.length) return;

    let kept = 0;
    for (const item of items) {
      const key = normalized(item.textContent);
      const duplicate = !!key && shown.has(key);
      // Inline style prevents older card CSS from overriding the hidden attribute.
      item.style.display = duplicate ? 'none' : '';
      item.hidden = duplicate;
      if (!duplicate) kept++;
    }
    // Hide the redundant "+ LISA" summary only if all its items were
    // already rendered as pills for this exact pizza line.
    extras.style.display = kept ? '' : 'none';
    extras.hidden = kept === 0;
  }

  let scheduled = false;
  function update() {
    scheduled = false;
    root.querySelectorAll('.product-line').forEach(clean);
  }
  function schedule() {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(update);
  }

  const observer = new MutationObserver(schedule);
  observer.observe(root, {childList:true, subtree:true});
  window.addEventListener('pp145:orders', schedule);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) schedule();
  });
  schedule();

  window.PP1801OrderDedup = Object.freeze({update:schedule, readOnly:true});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1830.js == */
try{
/* Peetri Pizza v18.3 — marks drink and sauce lines on the ready (Valmis) cards so CSS can colour them
 * like the "Lisaks" chips on order cards. Only adds data-pp1830 to existing elements; no data changes. */
(function(){
 'use strict';
 if(window.PP1830)return;window.PP1830=1;
 const DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|\d+[.,]\d+\s*l\b/i;
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i;
 function tag(){
  for(const li of document.querySelectorAll('#ordersPage .pp112-done-card .pp112-product:not([data-pp1830])')){
   if(li.querySelector('.pp119-code')){li.dataset.pp1830='pizza';continue;}
   if(li.querySelector('.pp1876-code')){li.dataset.pp1830='pizza';li.dataset.pp1876='food';continue;} // v18.76: kebab/pasta laid out like a pizza line
   const t=li.querySelector('.pp112-product-text')?.textContent||'';
   li.dataset.pp1830=SAUCE.test(t)?'sauce':DRINK.test(t)?'drink':'other';
  }
 }
 // owner 22.11 02:03: "сколько маленьких сколько больших отдельно" — size summary chip on every card ("2 väike · 1 suur"),
 // read from the size chips already drawn on the card (data-size = first letter of the code).
 const num=t=>{const n=parseInt(String(t||'').replace(/[^0-9]/g,''),10);return n>0?n:1;};
 const BOXWORD={V:'VÄIKE',K:'KESKMINE',S:'SUUR',P:'PERE'};
 function countSizes(card,done){
  const count={};
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest(done?'.pp112-product':'.product-line');if(!row)continue;
   const k=String(code.dataset.size||'').toUpperCase().charAt(0);
   count[k]=(count[k]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);
  }
  return count;
 }
 // owner 22.11 22:58: "сколько пицц в общем sõ võ" — the chip and the column heads count by pizza code (2 SÕ · 1 VÕ), not by size word.
 const CODE_ORDER=['SÕ','SP','VÕ','VP','KÕ','KP','Pere Õ','Pere P','S täistera','V täistera','K täistera','Pere täistera','Gluteenivaba'];
 function codeKey(code){
  const s={S:'S',V:'V',K:'K',P:'Pere'}[String(code.dataset.size||'').toUpperCase().charAt(0)];if(!s)return null;
  const d=String(code.dataset.dough||'').toUpperCase();
  return d==='Õ'||d==='P'?(s==='Pere'?'Pere '+d:s+d):d==='G'?'Gluteenivaba':s+' täistera'; // v18.46: G = gluten-free
 }
 function countCodes(card,done){
  const count={};
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest(done?'.pp112-product':'.product-line');if(!row)continue;
   const k=codeKey(code);if(!k)continue;
   count[k]=(count[k]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);
  }
  return count;
 }
 const rank=k=>{const i=CODE_ORDER.indexOf(k);return i<0?99:i;};
 const codeHtml=count=>Object.keys(count).sort((a,b)=>rank(a)-rank(b)).map(k=>'<span><b>'+count[k]+'</b> '+k+'</span>').join('<i aria-hidden="true">·</i>');
 function put(parent,cls,html,before){
  let el=parent.querySelector(':scope>.'+cls);
  if(!html){if(el)el.remove();return null;}
  if(!el){el=document.createElement('span');el.className=cls;before?parent.insertBefore(el,before):parent.append(el);}
  if(el.dataset.h!==html){el.dataset.h=html;el.innerHTML=html;}
  return el;
 }
 function sizes(){
  for(const card of document.querySelectorAll('#ordersPage .ordercard,#ordersPage .pp112-done-card')){
   const done=card.classList.contains('pp112-done-card');
   const line=done?card.querySelector('.pp112-card-identity>div'):card.querySelector('.pp117-identity-line');
   if(!line)continue;
   const count=countSizes(card,done);
   // extras (drinks, sauces, other) as "+N lisa" inside the same chip, so the top of the card stays one row
   let extra=0;
   if(done){for(const li of card.querySelectorAll('.pp112-product[data-pp1830]:not([data-pp1830=pizza])'))extra+=num(li.querySelector('.pp112-qty')?.textContent);}
   else{for(const l of card.querySelectorAll('.product-line.pp1728-moved'))extra+=num(l.querySelector('.product-qty')?.textContent);}
   let html=codeHtml(countCodes(card,done));
   // v18.76: kebab roll / pocket / pasta by their own code ("1 SP · 1 RULL"), not as "+1 lisa"
   const food={};for(const f of card.querySelectorAll('.pp1876-code[data-food]')){const row=f.closest(done?'.pp112-product':'.product-line');if(!row||row.classList.contains('pp1728-moved'))continue;food[f.dataset.food]=(food[f.dataset.food]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);}
   const fh=Object.keys(food).map(k=>'<span><b>'+food[k]+'</b> '+k+'</span>').join('<i aria-hidden="true">·</i>');
   if(fh)html=html?html+'<i aria-hidden="true">·</i>'+fh:fh;
   if(html&&extra)html+='<i aria-hidden="true">·</i><span class="pp1830-extra">+'+extra+' lisa</span>';
   put(line,'pp1830-sizes',html);
   card.classList.toggle('pp1830-has-sizes',!!html);
   // v19.25 owner 17.12 (point 5): with 1–2 pizzas the chip repeats the list under it, so it is hidden (kept in the DOM); 3+ shows it
   // v19.54 (owner 18.12 «Все», item 5): «1 Pere Õ · 1 Gluteenivaba · 1 RULL» over three 1× lines repeated them too — hidden as well;
   // with a 2× or 3× line (or 4+ items) the chip still shows, it says what the list does not
   {const ch=line.querySelector(':scope>.pp1830-sizes');let total=0,ones=true;if(ch)for(const b of ch.querySelectorAll(':scope>span:not(.pp1830-extra)>b')){const n=Number(b.textContent)||0;total+=n;if(n!==1)ones=false;}
    card.classList.toggle('pp19250-few',total>0&&(total<3||(total===3&&ones)));}
   // boxes row hidden when it says exactly the same as the size chip (no branded boxes, not dine-in)
   const boxRow=card.querySelector(done?'.pp1748-boxes':'.pp177-boxes:not(.pp177-dinein)');
   let same=false;
   if(boxRow&&html){
    const want={};for(const k in count)want[BOXWORD[k]]=count[k];
    const got={};let ok=true;
    for(const it of boxRow.querySelectorAll(done?':scope>span':'em')){const m=(it.textContent||'').trim().match(/^(\d+)\s*×\s*(.+)$/);if(!m){ok=false;break;}got[m[2].trim().toUpperCase()]=(got[m[2].trim().toUpperCase()]||0)+Number(m[1]);}
    const keys=new Set([...Object.keys(want),...Object.keys(got)]);
    same=ok&&keys.size>0&&[...keys].every(k=>want[k]===got[k]);
   }
   card.classList.toggle('pp1830-box-same',same);
  }
  // column heads: "Ootel / Ahju" in the same words as the cards
  for(const [col,list] of [['.pp1723-col-new,.ordercol:has(#newOrders)','#newOrders'],['.pp1723-col-work,.ordercol:has(#activeOrders)','#activeOrders']]){
   const head=document.querySelector('#ordersPage :is('+col+') .section-head');const oven=head&&head.querySelector(':scope>.pp1746-oven');
   if(!head)continue;
   const total={};for(const card of document.querySelectorAll('#ordersPage '+list+' .ordercard')){const c=countCodes(card,false);for(const k in c)total[k]=(total[k]||0)+c[k];}
   const label=oven?.querySelector('b')?.textContent?.trim()||'';
   const html=codeHtml(total);
   put(head,'pp1830-headsizes',html&&oven?(label?'<em>'+label.replace(/[&<>]/g,'')+'</em>':'')+html:'',oven?oven.nextSibling:null);
   head.classList.toggle('pp1830-head-has',!!(html&&oven));
  }
 }
 let q=false;
 const later=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;try{tag()}catch(_){}try{sizes()}catch(_){}});};
 const start=()=>{const page=document.getElementById('ordersPage');if(page)new MutationObserver(later).observe(page,{childList:true,subtree:true});later();};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == card-v1870.js == */
try{
/* Peetri Pizza v18.7 — owner 22.11 22:58: "Замена сыра как-то не так".
 * The cheese choice ("Juust: mozzarella", or a bare "Cheese") was grey text under the size chip.
 * Here it becomes one cheese chip at the start of the topping chips: "JUUST mozzarella". Only changes the look of an existing chip. */
(function(){
 'use strict';
 if(window.PP1870)return;window.PP1870=1;
 // owner 23:20 "второй дизайн убирай": every tablet goes back to Kujundus 1 (the switch is hidden in Seaded).
 try{if(localStorage.getItem('pp-kitchen-appearance-v1799')==='2')localStorage.setItem('pp-kitchen-appearance-v1799','1');}catch(_){}
 const classic=()=>{if(document.body&&document.body.classList.contains('pp-design-two')){document.body.classList.remove('pp-design-two');document.documentElement.classList.remove('pp-design-two');}};
 classic();document.addEventListener('DOMContentLoaded',classic);
 const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
 function cheese(){
  for(const m of document.querySelectorAll('#ordersPage .pp177-mod:not([data-pp1870])')){
   m.dataset.pp1870='1';
   const t=(m.textContent||'').trim();
   const x=t.match(/^(?:juust|cheese)\s*:\s*(.+)$/i);
   const bare=/^cheese$/i.test(t); // English "Cheese" alone; "JUUST" (extra) and the red "Juust" (without) keep their own chips
   if(!x&&!bare)continue;
   const val=x?x[1].trim():'';
   const known0=val&&!/^(juust|cheese)$/i.test(val);
   // owner 00:03 (18.10): the hidden chip still showed, because the .pp1870-cheese CSS (display:inline-flex !important) beat display:none — use a class that only hides
   if(!known0){m.hidden=true;m.classList.add('pp1900-gone');continue;}
   m.classList.remove('pp177-mod-warn','pp177-mod-info','pp1728-plus');
   m.classList.add('pp1870-cheese');
   // owner 23:29 "juust не понятно что это, замену надо выделить, отделить": its own line above the toppings, "⇄ Juust → mozzarella"
   // owner 23:41: a bare "Cheese" with no cheese type says nothing to the cook — hide it
   // 19.66 owner 20.12: «замену сыра и соуса выделить компактно» — short label JUUST, one yellow chip in the topping row (cards-v19660.css)
   m.innerHTML='<i aria-hidden="true">⇄</i><small>JUUST</small>'+'<b>'+esc(val)+'</b>';
   m.title='Juust vahetatud: '+val;
   // 19.66 owner 20.12: «выделить компактно» — the swap chip stays in the topping row (first, cards-v19660.css), no line of its own.
   const box=m.parentElement;if(box)box.classList.add('pp19660-swap');
  }
 }
 // owner 23:30 "при выдаче нельзя телефон увидеть": phone on ready cards (from data-phone, already on the card; only the signed-in kitchen sees it)
 function phones(){
  for(const c of document.querySelectorAll('#ordersPage .pp112-done-card[data-phone]')){
   const ph=String(c.dataset.phone||'').replace(/[^0-9+ -]/g,'').trim();
   const box=c.querySelector('.pp112-card-identity>div');if(!box)continue;
   let a=box.querySelector(':scope>.pp1880-phone');
   if(!ph){if(a)a.remove();continue;}
   if(!a){a=document.createElement('a');a.className='pp1880-phone';a.hidden=true;box.append(a);}
   c.classList.add('pp1880-has-phone');
   if(a.dataset.ph!==ph){a.dataset.ph=ph;a.href='tel:'+ph.replace(/ /g,'');a.textContent=ph;} // v18.77: line phone icon from look-v1877.css, no 📞 emoji
  }
 }
 // owner 23:34 pack 2/3/5:
 // 2 — pre-order for another day: folded and grey (tap the card top to open it)
 const open18=new Set();
 function tomorrow(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const due=(c.querySelector('.pp1728-due')?.textContent||'');
   const other=!!c.querySelector(':scope>.pp1729-pre')&&/homme|ülehomme|\d{1,2}\.\s?\d{1,2}\.|\b(E|T|K|N|R|L|P),/i.test(due);
   c.classList.toggle('pp1880-later',other);
   c.classList.toggle('pp1880-open',other&&!open18.has(c.dataset.orderId)); // v19.62 owner: open by default, a tap on the top folds it
  }
 }
 window.addEventListener('click',e=>{
  const top=e.target instanceof Element&&e.target.closest('#ordersPage .ordercard.pp1880-later .cardtop');if(!top)return;
  const c=top.closest('.ordercard');const id=c.dataset.orderId;open18.has(id)?open18.delete(id):open18.add(id);
  c.classList.toggle('pp1880-open',!open18.has(id));e.preventDefault();e.stopPropagation();
 },true);
 // 3 — not paid yet: big red "MAKSA KOHAL · KAART / SULARAHA" on ready cards
 function pay(){
  for(const b of document.querySelectorAll('#ordersPage .pp112-done-card :is(.pp1728-pay-cash,.pp1728-pay-card):not([data-pp1880])')){
   b.dataset.pp1880='1'; // v18.77 owner: «Макса кохал не надо» — the chip stays a small KAART / SULARAHA like MAKSTUD
  }
  for(const t of document.querySelectorAll('#ordersPage .pp112-done-card .pp1730-type'))t.classList.toggle('pp1880-courier',/KULLER/i.test(t.textContent||''));
 }
 // 5 — customer note: each "Aadress: / Kuupäev: / Kellaaeg: / Peoruum: …" on its own line
 const LBL=/\s*(Aadress|Kuupäev|Kellaaeg|Peoruum|Telefon|Uks|Korrus|Korter|Kood|Märkus|Kommentaar)\s*:/g;
 function notes(){
  for(const pEl of document.querySelectorAll('#ordersPage .customer-note p:not([data-pp1880])')){
   pEl.dataset.pp1880='1';
   const w=document.createTreeWalker(pEl,NodeFilter.SHOW_TEXT);const ns=[];while(w.nextNode())ns.push(w.currentNode);
   let first=true;
   for(const t of ns){t.nodeValue=t.nodeValue.replace(LBL,(m,l)=>{const r=(first&&/^\s*$/.test(pEl.textContent.slice(0,pEl.textContent.indexOf(m)))?'':'\n')+l+':';first=false;return r;});}
   pEl.classList.add('pp1880-lines');
  }
 }
 // owner 23:41 "телефон только если нажал на имя": tap the name to show / hide the phone
 // v19.26 (point 2): the phone icon now sits after the number under the name, so a tap on the number does the same
 window.addEventListener('click',e=>{
  const n=e.target instanceof Element&&e.target.closest('#ordersPage .pp112-done-card.pp1880-has-phone :is(.pp112-customer,.pp1834-num)');if(!n)return;
  const a=n.closest('.pp112-done-card').querySelector('.pp1880-phone');if(!a)return;
  a.hidden=!a.hidden;e.preventDefault();e.stopPropagation();
 },true);
 let q=false;
 // 18.10 owner 00:07 "улучшай": ready cards — stale ones dimmed, "Ootab üle 2 h"
 function ready(){
  for(const c of document.querySelectorAll('#ordersPage .pp112-done-card')){
   if(c.matches('.pp154-picked'))continue; // handed over: pickup's "ÜLE ANTUD · HH:MM" stays as is
   const w=c.querySelector('.pp1730-wait');const n=w?parseInt((w.textContent.match(/(\d+)\s*min/)||[])[1]||'0',10):0;
   c.classList.toggle('pp1900-old',n>=120);
   // only shorten the text pickup itself wrote ("⏱ Ootab 9 h 44 min"); its 10-minute threshold and time source stay
   const tag=c.querySelector('.pp154-pickup-tag');
   if(tag&&n>=120&&/^(⏱\s*)?Ootab\s+\d+\s*h/i.test(tag.textContent||''))tag.textContent='Ootab üle 2 h'; // v18.77: clock is a line icon (CSS), no ⏱ emoji
  }
 }
 // 18.10 pack 2: 4 — Halduskeskus in the menu gets a line icon like the other items (was the ▦ glyph, off-line)
 function navIcon(){
  const a=document.querySelector('#drawer a.navitem[href*="settings-pro"]>span:first-child:not(.pp162-nav-icon)');if(!a)return;
  a.className='pp162-nav-icon';a.setAttribute('aria-hidden','true');
  a.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>';
 }
 const later=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;try{cheese()}catch(_){}try{classic()}catch(_){}try{phones()}catch(_){}try{tomorrow()}catch(_){}try{pay()}catch(_){}try{notes()}catch(_){}try{ready()}catch(_){}try{navIcon()}catch(_){}});};
 const start=()=>{const page=document.getElementById('ordersPage');if(page)new MutationObserver(later).observe(page,{childList:true,subtree:true});later();};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1912.js == */
try{
/* Peetri Pizza 18.12 — owner 24.11 20:42 "давай" (pack of six). Adds classes and short texts only; no data is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1912)return;window.PP1912=1;
 const pad=n=>String(n).padStart(2,'0');
 const hm=d=>window.PPHM?PPHM(d):pad(d.getHours())+':'+pad(d.getMinutes());
 const prep=()=>{let m=0;try{if(typeof minutes!=='undefined')m=Number(minutes);}catch(_){}return m>0?m:20;};
 // 1 — pre-order for another day (grey, folded card in the work column): "Alusta HH:MM" = due time minus Valmistamisaeg
 function start(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard.pp1880-later')){
   const due=c.querySelector('.pp1728-due');if(!due)continue;
   // v18.78 owner: «Зачем там две alusta» — a pre-order with its own start time already says «alusta HH:MM» (ops-v1728,
   // from the order); then this guess (due time − Valmistamisaeg) is not shown.
   if(/alusta/i.test(due.querySelector(':scope>small')?.textContent||'')){due.querySelector(':scope>.pp1912-start')?.remove();continue;}
   const m=(due.textContent||'').match(/(\d{1,2}):(\d{2})/);if(!m)continue;
   const d=new Date();d.setHours(+m[1],+m[2]-prep(),0,0);
   const txt='Alusta '+hm(d);
   let s=due.querySelector(':scope>.pp1912-start');
   if(!s){s=document.createElement('em');s.className='pp1912-start';due.append(s);}
   if(s.textContent!==txt)s.textContent=txt;
  }
 }
 // 2 — courier order: "Kullerile antud" instead of "Üle antud" (only the label; the button and its action stay the same)
 function courier(){
  for(const b of document.querySelectorAll('#ordersPage .pp112-done-card.pp1730-t-kuller .pp154-handover, #ordersPage .pp112-done-card.pp1730-t-kuller .pp158-handover')){
   const sp=b.querySelector('span');const el=sp||b;
   const t=(el.textContent||'').trim();
   if(/^✓?\s*Üle antud$/.test(t))el.textContent=(sp?'':'✓ ')+'Kullerile antud';
  }
 }
 // 3 — Ooteaeg 45 min or more: amber box (no blinking)
 function wait(){
  const b=document.getElementById('pp1722-wait'),v=document.getElementById('pp1722-wait-v');if(!b||!v)return;
  const n=parseInt((v.textContent||'').replace(/\D+/g,''),10)||0;
  b.classList.toggle('pp1912-busy',n>=45);
 }
 // 4 — new order not accepted for over 5 minutes: orange frame (no blinking)
 function slow(){
  const now=new Date();
  for(const c of document.querySelectorAll('#ordersPage .ordercard.pp118-new')){
   const t=c.querySelector('.pp118-order-time');const m=t&&(t.textContent||'').match(/(\d{1,2}):(\d{2})/);
   let late=false;
   if(m){const d=new Date(now);d.setHours(+m[1],+m[2],0,0);let diff=(now-d)/60000;if(diff<-720)diff+=1440;late=diff>5;}
   c.classList.toggle('pp1912-slow',late);
  }
 }
 // 5 — Tooted: red "N otsas" on each category tab, so switched-off products are seen from any tab
 function outTabs(){
  let list=null;try{if(typeof products!=='undefined'&&Array.isArray(products))list=products;}catch(_){}
  if(!list)return;
  for(const btn of document.querySelectorAll('#pp137-category-tabs [data-category]')){
   const cat=btn.dataset.category;
   const n=list.filter(p=>!p.available&&(cat==='Kõik'||p.category===cat)).length;
   let e=btn.querySelector(':scope>.pp1912-out');
   if(!n){if(e)e.remove();continue;}
   if(!e){e=document.createElement('em');e.className='pp1912-out';btn.append(e);}
   const txt=n+' otsas';if(e.textContent!==txt)e.textContent=txt;
  }
 }
 // 6 — tap the logo: back to Tellimused from any page
 window.addEventListener('click',e=>{
  const l=e.target instanceof Element&&e.target.closest('header.topbar .pp116-logo');if(!l)return;
  if(!document.body.classList.contains('pp-orders-view'))e.pp1912=true; // 21.0.6: on Tellimused the same tap is the LIVE switch (dot-v19640.js)
  const nav=document.querySelector('[data-page="orders"]');if(nav){nav.click();}
 },true);
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;for(const f of [start,courier,wait,slow,outTabs]){try{f()}catch(_){}}});};
 const root=document.body||document.documentElement;
 new MutationObserver(run).observe(root,{childList:true,subtree:true,characterData:true});
 setInterval(run,15000);run();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1913.js == */
try{
/* Peetri Pizza 18.13 — owner 24.11 21:50 "давай" (pack of six). Only shows what the order already says; nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1913)return;window.PP1913=1;
 const orderOf=id=>{try{if(typeof shownOrders==='function')return shownOrders().find(o=>String(o.id)===String(id))||null;}catch(_){}return null;};
 // 1 — allergy words also on ready cards (the order card marks them since 17.17; the ready card had no note at all)
 function allergy(){
  if(typeof pp1717Find!=='function')return;
  for(const c of document.querySelectorAll('#ordersPage .pp112-done-card[data-order-id]')){
   const o=orderOf(c.dataset.orderId);
   const text=o?[o.note||'',...(Array.isArray(o.items)?o.items.map(i=>Array.isArray(i)?i[0]:''):[])].join(' '):'';
   const found=o?[...new Set(pp1717Find(text).map(x=>x.toLocaleUpperCase('et-EE')))].slice(0,3):[];
   let el=c.querySelector('.pp1913-allergy');
   if(!found.length){if(el)el.remove();continue;}
   const first=c.querySelector('.pp112-product');if(!first)continue;
   if(!el||el.nextElementSibling!==first){if(el)el.remove();el=document.createElement('div');el.className='pp1913-allergy';first.before(el);}
   const t='⚠ '+found.join(' · ');if(el.textContent!==t)el.textContent=t;
  }
 }
 // 2 — ready card: drinks and sauces under one small "KOTTI" label (they were already listed as chips)
 function bag(){
  for(const c of document.querySelectorAll('#ordersPage .pp112-done-card')){
   const first=c.querySelector('.pp112-product:is([data-pp1830=drink],[data-pp1830=sauce])');
   const has=c.querySelector('.pp1913-bag');
   if(!first){if(has)has.remove();continue;}
   if(has&&has.nextElementSibling===first)continue;
   if(has)has.remove();
   const l=document.createElement('div');l.className='pp1913-bag';l.textContent='KOTTI';first.before(l);
  }
 }
 // 3 — 5 pizzas or more: "SUUR TELLIMUS" chip (count from the dark size chip, e.g. "3 SÕ · 2 VÕ")
 function big(){
  for(const c of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){
   const s=c.querySelector('.pp1830-sizes');
   const n=s?[...s.querySelectorAll('b')].reduce((a,b)=>a+(parseInt(b.textContent,10)||0),0):0;
   let chip=c.querySelector('.pp1913-big');
   if(n<5){if(chip)chip.remove();continue;}
   if(!chip){chip=document.createElement('span');chip.className='pp1913-big';chip.textContent='SUUR TELLIMUS';s.after(chip);}
  }
 }
 // 4 — customer note: "Kellaaeg: 17:45" in bold
 function time(){
  for(const p of document.querySelectorAll('#ordersPage .customer-note p:not([data-pp1913])')){
   p.dataset.pp1913='1';
   const w=document.createTreeWalker(p,NodeFilter.SHOW_TEXT);const nodes=[];while(w.nextNode())nodes.push(w.currentNode);
   for(const t of nodes){
    const m=t.nodeValue.match(/(Kellaaeg|Kell|Aeg|Time)\s*:\s*\d{1,2}[:.]\d{2}/i);if(!m)continue;
    const b=document.createElement('b');b.className='pp1913-time';
    const before=t.nodeValue.slice(0,m.index),after=t.nodeValue.slice(m.index+m[0].length);
    b.textContent=m[0];const f=document.createDocumentFragment();f.append(before,b,after);t.replaceWith(f);break;
   }
  }
 }
 // 6 — Tooted: calm green line when nothing is switched off
 function allOk(){
  const list=document.getElementById('productList');if(!list)return;
  let prods=null;try{if(typeof products!=='undefined'&&Array.isArray(products))prods=products;}catch(_){}
  if(!prods)return;
  const ok=prods.length>0&&prods.every(p=>p.available)&&!document.querySelector('#pp176-missing .pp176-chip'); // v21.0.59: not green right under the red list of the site
  let l=document.getElementById('pp1913-allok');
  if(!ok){if(l)l.remove();return;}
  if(!l){l=document.createElement('div');l.id='pp1913-allok';l.textContent='✓ Siit pole midagi otsa pandud';list.before(l);}
 }
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;for(const f of [allergy,bag,big,time,allOk]){try{f()}catch(_){}}});};
 new MutationObserver(run).observe(document.body||document.documentElement,{childList:true,subtree:true});
 setInterval(run,15000);run();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1914.js == */
try{
/* Peetri Pizza 18.14 — owner 24.11 21:56 "давай" (pack of six). Look only: texts, classes, icons. Nothing is sent anywhere. */
(function(){
 'use strict';
 if(window.PP1914)return;window.PP1914=1;
 const orderOf=id=>{try{if(typeof shownOrders==='function')return shownOrders().find(o=>String(o.id)===String(id))||null;}catch(_){}return null;};
 const ICON={
  bag:'<svg class="pp1914-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
  car:'<svg class="pp1914-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 16v-5l2-5h12l2 5v5"/><path d="M3 16h18M5 11h14"/><circle cx="7.5" cy="16.5" r="1.8"/><circle cx="16.5" cy="16.5" r="1.8"/></svg>'
 };
 // 1 — order number: date small and grey, the day's number big ("#261122-" small + "5" big; same text)
 function numbers(){
  for(const el of document.querySelectorAll('#ordersPage :is(.order-number,.pp112-number), .pp155-station-order .pp178-who>strong')){
   const raw=el.dataset.pp1914||el.textContent.trim();
   const m=raw.match(/^(#?\d{6}-)(\d{1,5})$/);if(!m)continue;
   if(el.dataset.pp1914===raw&&el.querySelector('.pp1914-n'))continue;
   el.dataset.pp1914=raw;el.classList.add('pp1914-num');
   // textContent stays exactly the same ("#261122-5"): other scripts read the number from it
   el.innerHTML='<small>'+m[1]+'</small><b class="pp1914-n">'+m[2]+'</b>';
   el.title='Tellimus '+raw;
  }
 }
 // 2 — ready cards: line icons instead of 🛍 / 🚗 emoji (same icons as the cards in work)
 function icons(){
  for(const t of document.querySelectorAll('#ordersPage .pp112-done-card .pp1730-type:not([data-pp1914])')){
   const txt=t.textContent.trim();
   const kind=/KULLER/i.test(txt)?'car':(/KAASA/i.test(txt)?'bag':'');if(!kind)continue;
   t.dataset.pp1914='1';
   t.innerHTML=ICON[kind]+'<span>'+txt.replace(/^[^\p{L}]+/u,'')+'</span>';
  }
 }
 window.PP1914=Object.assign(window.PP1914||{},{icons}); // 18.46.4: ops-v1730 calls it right after adding the 🛍 label, so the emoji never shows
 // 4 — Väljastus window: short wait text, phone only after tapping the name, "Kullerile antud" for courier orders
 function station(){
  for(const a of document.querySelectorAll('.pp155-station-order')){
   const age=a.querySelector('.pp155-age');
   if(age){const m=(age.textContent||'').match(/Ootab\s+(\d+)\s*min/i);if(m){const n=+m[1];const t=n>=120?'Ootab üle 2 h':(n>=60?'Ootab '+Math.floor(n/60)+' h '+(n%60)+' min':null);if(t&&age.textContent!==t)age.textContent=t;}}
   const ph=a.querySelector('.pp178-phone');
   if(ph){a.classList.add('pp1914-has-phone');if(!a.classList.contains('pp1914-show'))ph.hidden=true;}
   const btn=a.querySelector('[data-pp155-pickup]');const o=btn&&orderOf(btn.dataset.pp155Pickup);
   if(btn&&o&&o.serving==='delivery'&&/^✓\s*Üle antud$/.test(btn.textContent.trim()))btn.textContent='✓ Kullerile antud';
  }
 }
 window.addEventListener('click',e=>{
  const n=e.target instanceof Element&&e.target.closest('.pp155-station-order.pp1914-has-phone .pp178-name');if(!n)return;
  const a=n.closest('.pp155-station-order');const on=a.classList.toggle('pp1914-show');
  const ph=a.querySelector('.pp178-phone');if(ph)ph.hidden=!on;
 },true);
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;for(const f of [numbers,icons,station]){try{f()}catch(_){}}});};
 new MutationObserver(run).observe(document.body||document.documentElement,{childList:true,subtree:true});
 setInterval(run,15000);run();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1916.js == */
try{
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
}catch(e){setTimeout(function(){throw e;});}
/* == print-v1917.js == */
try{
/* Peetri Pizza v18.17 — "Prindi" button on every order card (18.28: at the bottom, next to the main button).
 * Uses the same print path as the order window (PPPrint169.printManual → asks before a copy).
 * Screen only: nothing is sent to Peetri Pizza. The button is added again after each card re-render, before paint. */
(function(){
 'use strict';
 if(window.PP1917)return;
 const ICON='<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>';
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function details(id){
  const P=window.PPPrint169;
  if(/^live-/.test(id)&&P&&typeof P.fromRaw==='function'){const r=P.fromRaw(id);if(r&&Array.isArray(r.items)&&r.items.length)return r;}
  const o=orders().find(x=>String(x.id)===String(id));if(!o)return null;
  let note='';try{note=typeof kitchenNote==='function'?kitchenNote(o):(o.note||'')}catch(_){note=o.note||''}
  return {id:String(o.id),number:String(o.number),customer:String(o.customerName||''),customerName:String(o.customerName||''),customerPhone:String(o.customerPhone||''),customerAddress:String(o.customerAddress||''),addressNote:String(o.addressNote||''),dineIn:!!o.dineIn,status:String(o.status),serving:String(o.serving||''),payment:o.payment||'',deadline:Number(o.deadline)||((Number(o.accepted||o.created)>0&&Number(o.minutes)>0)?Number(o.accepted||o.created)+Number(o.minutes)*60000:0),note:String(note||''),created:Number(o.created)||0,items:(Array.isArray(o.items)?o.items:[]).map(v=>Array.isArray(v)?[String(v[0]),Number(v[1])||0]:[String(v?.name||''),Number(v?.quantity)||1])};
 }
 function add(){
  // 18.28 (owner): the button sits at the bottom of the card, left of the main button. Header line as fallback.
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const foot=card.querySelector('.cardfoot'),line=card.querySelector('.pp117-identity-line');
   const have=card.querySelector('.pp1917-print');
   const main=foot&&foot.querySelector(':scope>button.done,:scope>button.accept,:scope>button[data-action]');
   if(have){if(foot&&have.parentElement!==foot){main?main.before(have):foot.append(have);}continue;}
   if(!foot&&!line)continue;
   const b=document.createElement('button');b.type='button';b.className='pp1917-print';b.title='Prindi tellimus';b.setAttribute('aria-label','Prindi tellimus');
   b.innerHTML=ICON+'<span>Prindi</span>';
   if(foot){main?main.before(b):foot.append(b);}else{const num=line.querySelector('.order-number');num?num.after(b):line.prepend(b);}
  }
 }
 // live-status-v155 stops clicks in document capture, so listen on window capture.
 window.addEventListener('click',e=>{
  const b=e.target instanceof Element&&e.target.closest('#ordersPage .pp1917-print');if(!b)return;
  e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();
  const id=b.closest('.ordercard[data-order-id]')?.dataset.orderId;const d=id&&details(id);
  const say=m=>{try{window.PP2140?window.PP2140.tell(m):typeof toast==='function'?toast(m):alert(m)}catch(_){}};
  if(!d){say('Tellimuse andmed pole saadaval.');return;}
  const P=window.PPPrint169;
  if(!P||typeof P.printManual!=='function'){say('Printer laeb veel, proovi paari sekundi pärast.');return;}
  P.printManual(d);
 },true);
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{add()}catch(_){}}));
 function watch(){for(const id of ['newOrders','activeOrders','doneOrders']){const el=document.getElementById(id);if(el)new MutationObserver(()=>{try{add()}catch(_){}}).observe(el,{childList:true});}}
 setInterval(()=>{try{add()}catch(_){}},3000); // safety net if another layer rebuilds a card header
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>{watch();add()},{once:true});else{watch();add();}
 window.PP1917={add,details};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == print-hub-v1822.js == */
try{
/* Peetri Pizza v18.22 — print from the tablet on the kitchen computer's printer.
 * Owner: "а если я на планшете, то как там печатать?" The POS-58 is on USB at the kitchen PC (Chrome with --kiosk-printing).
 * Seaded → Printer:
 *  - "See arvuti on köögi printer"  (on the PC): this page takes tickets from the pizzeria's queue and prints them silently.
 *  - "Prindi köögi arvutis"          (on a tablet): "Prindi" sends the ticket to the queue instead of printing here.
 * Both are per device (this browser). Off = printing works exactly as before. Same ticket as the card button (PPPrint169.html).
 * Queue: api/print-queue-v1822.php (per pizzeria, ticket data kept only until printed / 30 min). Nothing goes to peetripizza.ee. */
(function(){
 'use strict';
 if(window.PP1822)return;
 const $=id=>document.getElementById(id);
 const loc=document.querySelector('meta[name="pp-location-id"]')?.content||'local';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const KS='pp1822-station:'+loc,KH='pp1822-hub:'+loc;
 const get=k=>{try{return localStorage.getItem(k)==='1'}catch(_){return false}};
 const set=(k,v)=>{try{v?localStorage.setItem(k,'1'):localStorage.removeItem(k)}catch(_){}};
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const dev=()=>{let d='';try{d=localStorage.getItem('pp1714-device')||''}catch(_){}return (d||'Koogi arvuti').replace(/[^A-Za-z0-9 ._-]/g,'').slice(0,24)||'Koogi arvuti';};
 let station=get(KS),hub=get(KH)&&!station,busy=false,lastPrinted='',timer=null,lastSeen=null;

 async function api(body){
  const c=new AbortController(),t=setTimeout(()=>c.abort(),10000);
  try{
   const r=await fetch('api/print-queue-v1822.php',body?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body),signal:c.signal}:{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok){const e=Error(j.error||('HTTP '+r.status));e.refused=r.status<500;throw e;}return j;
  }finally{clearTimeout(t)}
 }

 /* Tablet: send instead of printing here */
 // 21.0.39: the answer can be lost while the server already has the ticket. The same key goes along on the second try (and on a new
 // press within 2 min), so one press is one ticket. The kitchen hears «ei saanud saata» only after the second try.
 const unsure=new Map();
 const newKey=()=>Array.from(crypto.getRandomValues(new Uint8Array(8)),b=>b.toString(16).padStart(2,'0')).join('');
 async function send(details,kind){
  const oid=String(details&&details.id||''),k0=unsure.get(oid),key=k0&&Date.now()-k0.at<120000?k0.key:newKey();
  try{
   // v18.62: the finished ticket goes along, so the Windows print agent prints the same ticket with no Chrome dialog.
   let html='';try{const P=window.PPPrint169;html=P&&typeof P.html==='function'?String(P.html(details,kind||'manual')||''):''}catch(_){html=''}
   const body={action:'enqueue',kind:kind||'manual',details,key,html:html.length<=100000?html:''};
   let j;
   try{j=await api(body);}catch(e){if(e&&e.refused)throw e;await new Promise(r=>setTimeout(r,1500));j=await api(body);}
   unsure.delete(oid);
   // 21.0.39: a ticket the Windows agent prints was never in the print log: the next «Prindi» did not ask and had no «KOOPIA» on it.
   if(j.agent&&(!j.duplicate||j.again)&&['manual','copy','retry'].includes(body.kind)){try{window.PPPrintMonitor?.sent?.(details,body.kind)}catch(_){}}
   const age=j.station_seen_ago;
   if(age===null||age===undefined||age>30)say('Saadetud, aga köögi arvuti ei vasta. Ava seal rakendus.');
   else say('Saadetud köögi printerisse');
   status();
  }catch(e){
   if(!(e&&e.refused))unsure.set(oid,{key,at:Date.now()});
   if(kind==='auto'){try{window.PPPrintMonitor?.failed?.(details,'auto','failed')}catch(_){}} // 21.0.39: the log must not say «printed»
   say(kind==='auto'?'Tšekk'+(details&&details.number?' #'+details.number:'')+' ei läinud köögi printerisse. Vajuta kaardil „Prindi”.':'Ei saanud saata köögi printerisse. Proovi uuesti.');
  }
 }
 function wrap(){
  const P=window.PPPrint169;if(!P||P.__pp1822)return !!P;
  const orig=P.printManual.bind(P);
  P.printManual=function(details){
   // v18.62: while the Windows print agent answers, this device (also the kitchen PC) sends the ticket to it.
   const agent=!!(window.PP1862&&window.PP1862.on());
   if(!details||!Array.isArray(details.items))return orig(details);
   const go=()=>{const mon=window.PPPrintMonitor;
    if(mon&&details.id){mon.manual(details,kind=>send(details,kind));return;}
    send(details,'manual');};
   if(hub||agent)return go();
   // v19.6.1: not sure about the agent (tablet woke up, old answer) → ask the server once more before the Chrome window.
   if(!station&&window.PP1862&&typeof window.PP1862.fresh==='function'){window.PP1862.fresh().then(ok=>ok?go():orig(details),()=>orig(details));return;}
   return orig(details);
  };
  P.__pp1822=true;return true;
 }
 (function tryWrap(n){if(!wrap()&&n<1200)setTimeout(()=>tryWrap(n+1),500);})(0);

 /* Kitchen computer: take tickets from the queue and print them */
 async function poll(){
  if(!station||busy)return;
  const P=window.PPPrint169;if(!P||typeof P.print!=='function')return;
  // v18.65: first know whether the Windows print agent runs (print-agent-v1862.js), at most 10 s after the page opened.
  if(window.PP1862&&typeof window.PP1862.ready==='function'?!window.PP1862.ready():performance.now()<10000)return;
  busy=true;
  try{
   const j=await api({action:'next',station:dev()});lastSeen=Date.now();
   if(j.job&&j.job.details){
    // v18.65: the agent answers but this ticket came without HTML (a tablet with the old page): make the HTML here and
    // give the ticket back to the agent — no Chrome dialog. A ticket the agent failed on is printed here (fallback).
    if(!j.job.agent_failed&&window.PP1862&&typeof window.PP1862.on==='function'&&window.PP1862.on()){
     let html='';try{html=j.job.kind==='summary'?String(window.PP18470Day&&window.PP18470Day.html?window.PP18470Day.html(j.job.details.summary):''):String(P.html(j.job.details,j.job.kind||'manual')||'')}catch(_){html=''}
     if(html&&html.length<=100000){try{await api({action:'attach',job:j.job.id,html});busy=false;setTimeout(poll,500);status();return;}catch(_){/* print here below */}}
    }
    const d=Object.assign({},j.job.details,{viaHub:true,logged:!!j.job.agent_failed}); // 21.0.39: a ticket the agent failed on is in the log already
    let ok=false;try{ok=j.job.kind==='summary'?!!(window.PP18470Day&&window.PP18470Day.printLocal(d.summary)):P.print(d,j.job.kind||'manual')!==false}catch(_){ok=false} // 18.47: day summary
    lastPrinted=(d.number||'')+' · '+new Date().toLocaleTimeString('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'});
    // 18.46.2: if "done" is lost (Wi-Fi blip) the server re-sends the ticket after 90 s = double ticket.
    // Retry "done" every 5 s for about 60 s, so the server hears it before 90 s. A job that was never printed still comes again.
    {const id=j.job.id,t0=Date.now();for(;;){try{await api({action:'done',job:id,printed:ok});break;}catch(e){if(/not_found|invalid_job/.test(String(e&&e.message))||Date.now()-t0>60000)break;await new Promise(r=>setTimeout(r,5000));}}}
    setTimeout(()=>{busy=false;poll()},2500);status();return; // one ticket at a time
   }
  }catch(_){/* server busy or offline: try again on the next tick */}
  busy=false;status();
 }
 function run(){clearInterval(timer);timer=null;if(station){timer=setInterval(poll,3000);poll();}}

 /* Seaded → Printer */
 function row(id,title,help){
  const r=document.createElement('div');r.className='settingsrow pp1822-row';
  r.innerHTML='<div><strong></strong><small></small></div><label class="switch"><input type="checkbox"><span></span></label>';
  r.querySelector('strong').textContent=title;r.querySelector('small').textContent=help;r.querySelector('input').id=id;return r;
 }
 async function status(){
  const el=$('pp1822-status');if(!el)return;
  if(station){el.textContent='See arvuti prindib köögi tšekke.'+(lastPrinted?' Viimane: #'+lastPrinted:'')+(lastSeen?'':' Ühendan…');return;}
  if(!hub){el.textContent='';return;}
  try{const j=await api(null);const a=j.station_seen_ago;el.textContent=a!==null&&a!==undefined&&a<=30?'Köögi arvuti on ühenduses.'+(j.waiting?' Ootel: '+j.waiting:''):'Köögi arvuti ei vasta. Ava seal rakendus: Seaded, Printer, „On köögi arvuti”.';}
  catch(_){el.textContent='Serverit ei saa kätte.';}
 }
 function ui(){
  const box=document.querySelector('#settingsPage .pp169-print-settings');if(!box||$('pp1822-station'))return;
  const a=row('pp1822-station','See arvuti on köögi printer','Lülita sisse arvutis, mille külge on printer ühendatud. Tahvlite tšekid prinditakse siin.');
  const b=row('pp1822-hub','Prindi köögi arvutis','Lülita sisse tahvlis. „Prindi” saadab tšeki köögi arvuti printerisse.');
  const s=document.createElement('div');s.id='pp1822-status';s.className='pp1822-status';s.setAttribute('role','status');
  const first=box.querySelector('.settingsrow');first?first.before(a,b,s):box.append(a,b,s);
  const ia=a.querySelector('input'),ib=b.querySelector('input');ia.checked=station;ib.checked=hub;
  ia.addEventListener('change',()=>{station=ia.checked;set(KS,station);if(station){hub=false;ib.checked=false;set(KH,false);}run();status();});
  ib.addEventListener('change',()=>{hub=ib.checked;set(KH,hub);if(hub){station=false;ia.checked=false;set(KS,false);run();}status();});
  status();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ui,{once:true});else ui();
 setInterval(()=>{ui();if(hub&&document.querySelector('#settingsPage.active'))status();},15000);
 run();
 window.PP1822={send,poll,state:()=>({station,hub,busy,lastPrinted})};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == shift-v1828.js == */
try{
(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const setup = byId('shift-setup');
  const invite = byId('shift-invite');
  const location = document.querySelector('meta[name="pp-location-id"]').content;
  const key = 'pp1828-setup:' + location;
  const role = byId('shift-role');
  const text = byId('shift-text');

  function refresh() {
    const station = byId('pp1822-station');
    const hub = byId('pp1822-hub');
    role.disabled = !(station && hub);
    role.value = station?.checked ? 'station' : hub?.checked ? 'hub' : 'local';
    byId('shift-print').disabled = role.disabled || !window.PPPrint169;
    text.value = byId('pp145-text-scale').value;
    byId('shift-enable-sound').checked = byId('soundToggle').checked;
  }
  function openSetup() {
    document.querySelector('#drawer [data-page="settings"]').click();
    setup.open = true;
    refresh();
    setup.scrollIntoView({block: 'start'});
    setup.querySelector('summary').focus();
  }
  setup.addEventListener('toggle', () => { if (setup.open) refresh(); });
  byId('shift-later').onclick = () => {
    invite.hidden = true;
    try { sessionStorage.setItem(key, 'later'); } catch {}
  };
  byId('shift-done').onclick = () => {
    try { localStorage.setItem(key, 'done'); } catch {}
    invite.hidden = true;
    setup.open = false;
  };
  // v20.14.0 (owner 24.12 «убери эту настройку планшета, раздражает»): the strip never shows by itself; the setup stays in Seaded.
  invite.hidden = true;
  document.querySelector('[data-open-setup]').onclick = openSetup;
  if (window.location.hash === '#seadistus') window.addEventListener('load', openSetup, {once:true});
  role.onchange = () => {
    const station = byId('pp1822-station'), hub = byId('pp1822-hub');
    const target = role.value === 'station' ? station : role.value === 'hub' ? hub : [station, hub].find(el => el.checked);
    if (target) target.click();
    refresh();
  };
  text.onchange = () => {
    const original = byId('pp145-text-scale');
    original.value = text.value;
    original.dispatchEvent(new Event('change', {bubbles:true}));
  };
  byId('shift-enable-sound').onchange = () => {
    byId('soundToggle').click();
    refresh();
  };
  byId('shift-sound').onclick = () => byId('pp141-test-sound').click();
  byId('shift-print').onclick = () => {
    const sample = {id:'demo-setup',number:'TEST',created:Date.now(),items:[['Printeri test',1]],note:'Töökoha seadistus'};
    if (window.PP1822.state().hub || (window.PP1862 && window.PP1862.on())) window.PP1822.send(sample,'test'); // v18.62: print agent
    else window.PPPrint169.print(sample,'test');
  };
  // The existing print module mounts after first paint.
  const mounted = new MutationObserver(() => {
    if (!byId('pp1822-station')) return;
    refresh();
    mounted.disconnect();
  });
  mounted.observe(byId('settingsPage'), {childList:true,subtree:true});
  document.addEventListener('load', e => {
    if (e.target instanceof HTMLScriptElement && e.target.src.includes('/print-v169.js')) refresh();
  }, true);
  document.addEventListener('change', e => {
    if (['pp1822-station','pp1822-hub','pp145-text-scale'].includes(e.target.id)) refresh();
  });
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ui-v1828.js == */
try{
/* Peetri Pizza v18.28 — owner "делаем все" (30.11.2026), screen only, nothing is sent to Peetri Pizza.
 * 5: Seaded → Heli simpler: one switch, one signal list (old "Vana:" tones hidden unless chosen), volume,
 *    "Proovi heli"; the rest folds under "Lisaks". Blocks are MOVED, never removed (other scripts find them by id).
 * 6: clearer texts in Seaded (Köök, Printer). Labels only, same inputs and same saving.
 */
(function(){
 'use strict';
 if(window.PP1828)return;
 const OLD_TONES=new Set(['double','classic','soft']);
 const TONE_TEXT={peetri:'Peetri (uus, kõige kuuldavam)',bell:'Kell',alarm:'Häire (väga vali)',beep:'Piiks-piiks'};
 function setText(el,t){if(el&&el.textContent!==t)el.textContent=t;}
 function heli(){
  const sec=document.querySelector('#settingsPage [data-pp1721="heli"]');if(!sec)return;
  const sel=document.getElementById('pp141-sound-tone');
  if(sel)for(const o of sel.options){
   if(TONE_TEXT[o.value])setText(o,TONE_TEXT[o.value]);
   const hide=OLD_TONES.has(o.value)&&sel.value!==o.value;if(o.hidden!==hide)o.hidden=hide;
  }
  const test=document.getElementById('pp141-test-sound'),btns=sec.querySelector('.pp141-sound-buttons');
  if(test&&btns&&test.parentElement!==btns){btns.append(test);}
  if(test)setText(test,'♫ Proovi heli');
  let more=sec.querySelector(':scope>details.pp1828-more');
  if(!more){more=document.createElement('details');more.className='pp1828-more';more.innerHTML='<summary>Lisaks</summary><div class="pp1828-more-body"></div>';sec.append(more);}
  const body=more.querySelector('.pp1828-more-body');
  for(const q of ['.pp145-smart-audio','.pp148-sound-studio','#pp154-alert-settings','.pp164-audio-tests','.pp141-sound-help','.pp164-sound-note']){
   const el=sec.querySelector(q);if(el&&!body.contains(el))body.append(el);
  }
 }
 function kook(){
  const m=document.getElementById('minuteSetting')?.closest('.settingsrow');
  if(m)setText(m.querySelector('small'),'Taimer uuele tellimusele, kui aega eraldi ei vali.');
  const seg=document.querySelector('#pp1763-row [data-v="bottom"]');setText(seg,'Kaardi all');
  const col=document.querySelector('#pp1763-row [data-v="col"]');setText(col,'Eraldi veerus');
 }
 function printer(){
  const sec=document.querySelector('#settingsPage .pp169-print-settings');if(!sec)return;
  setText(sec.querySelector(':scope>h3'),'Printer');
  setText(sec.querySelector(':scope>p'),'Tšekk prinditakse nupust „Prindi” kaardi all.');
  const st=document.getElementById('pp1822-station')?.closest('.settingsrow');
  if(st)setText(st.querySelector('small'),'Lülita sisse ainult arvutis, mille külge on printer ühendatud.');
  const hub=document.getElementById('pp1822-hub')?.closest('.settingsrow');
  if(hub)setText(hub.querySelector('small'),'Lülita sisse tahvlis: tahvli „Prindi” prinditakse köögi arvuti printeris.');
  const auto=document.getElementById('pp169-auto-print')?.closest('.settingsrow');
  if(auto)setText(auto.querySelector('small'),'Uus LIVE-tellimus prinditakse ise. Vaikimisi väljas.');
  const paper=document.getElementById('pp169-paper')?.closest('.settingsrow');
  if(paper)setText(paper.querySelector('small'),'Väike köögiprinter (POS-58) = 58 mm.');
 }
 let busy=false;
 function apply(){if(busy)return;busy=true;try{heli();kook();printer();}catch(_){}finally{setTimeout(()=>{busy=false},0);}}
 function start(){
  const p=document.querySelector('#settingsPage>.panel');if(!p){setTimeout(start,500);return;}
  apply();let t=0;new MutationObserver(()=>{if(busy)return;clearTimeout(t);t=setTimeout(apply,150);}).observe(p,{childList:true,subtree:true});
  document.getElementById('pp141-sound-tone')?.addEventListener('change',()=>setTimeout(apply,0));
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1828={apply};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == launch-v1833.js == */
try{
/* Peetri Pizza v18.33 — launch pack (owner picked 1, 2, 4, 6).
 * 1) "Võta vastu" prints the kitchen ticket once (LIVE). Seaded → Printer → "Prindi „Võta vastu” vajutamisel".
 *    Route: tablet with "Prindi köögi arvutis" → kitchen PC queue; the kitchen PC itself → prints here; other devices → print here.
 *    Once per order for all tablets: print-log claim (kind 'auto', first claim wins, like the old auto print) + print queue dedupe.
 *    "Prindi" stays for a copy. Undo (Tagasi) and Valmis never print.
 * 4) Every pizzeria: the name under the logo / in old headers comes from the login, not a fixed "KOLDE".
 * 6) LIVE "Võta vastu" / "Valmis" ask our server what WOULD be sent to peetripizza.ee (dry run, official-status-gateway-v1768.php,
 *    PP1768_OFFICIAL_WRITES=false). The answer is written to the pizzeria's journal (Halduskeskus → Peetri Pizza koduleht). Nothing is sent.
 * Hooks into fetch() of api/kitchen-status.php only after a successful save, so LIVE / timers / Valmis work exactly as before. */
(function(){
 'use strict';
 if(window.PP1833)return;
 const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
 const loc=meta('pp-location-id')||'local';
 const csrf=()=>meta('pp-wait-csrf');
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const ID=/^live-[a-f0-9]{24}$/;
 const KA='pp1833-accept-print:'+loc;
 const lsGet=k=>{try{return localStorage.getItem(k)}catch(_){return null}};
 const lsSet=(k,v)=>{try{localStorage.setItem(k,v)}catch(_){}};

 /* ---------- settings: print on accept ---------- */
 function routeHub(){return lsGet('pp1822-hub:'+loc)==='1'&&lsGet('pp1822-station:'+loc)!=='1';}
 function isStation(){return lsGet('pp1822-station:'+loc)==='1';}
 // Not chosen yet: on where printing is set up (tablet → kitchen PC, or the kitchen PC), off elsewhere.
 // 18.46.5 (owner: «чек должен печататься автоматически»): a tablet where nobody switched on "Prindi köögi arvutis"
 // never printed. Now, when the kitchen computer of this pizzeria is online (seen by the print queue), the ticket goes there.
 let stationOnline=false;
 async function checkStation(){
  if(isStation()||document.hidden)return;
  try{const r=await fetch('api/print-queue-v1822.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();
   const age=j&&j.ok?j.station_seen_ago:null;stationOnline=typeof age==='number'&&age>=0&&age<=90;}catch(_){/* keep the last answer */}
 }
 setTimeout(checkStation,2500);setInterval(checkStation,60000);
 function toKitchenPc(){return routeHub()||(!isStation()&&stationOnline)||!!(window.PP1862&&window.PP1862.on());} // v18.62: print agent
 function acceptPrint(){const v=lsGet(KA);if(v==='1')return true;if(v==='0')return false;return routeHub()||isStation()||stationOnline;}

 /* ---------- what the kitchen knows about each order (to tell accept from undo) ---------- */
 const known=new Map();
 function remember(records){
  if(!records||typeof records!=='object')return;
  for(const [id,r] of Object.entries(records)){if(r&&typeof r.status==='string')known.set(id,r.status);}
 }
 function rawOrder(id){try{return (window.pp153RawLiveOrders||[]).find(o=>o&&o.id===id)||null}catch(_){return null}}
 function details(id){
  const P=window.PPPrint169;
  try{const d=P&&typeof P.fromRaw==='function'?P.fromRaw(id):null;if(d&&Array.isArray(d.items)&&d.items.length)return d;}catch(_){}
  return null;
 }

 /* ---------- 1. ticket on "Võta vastu" ---------- */
 const tried=new Set();
 async function printOnAccept(id){
  if(lsGet(KA)===null&&!isStation()&&!routeHub()&&!stationOnline)await checkStation();
  if(!acceptPrint()||tried.has(id))return;
  tried.add(id);
  const d=details(id);
  if(!d){say('Tšekki ei saanud printida. Vajuta kaardil „Prindi”.');return;}
  const mon=window.PPPrintMonitor;
  let go=true;
  if(mon&&typeof mon.claimAuto==='function'){try{go=await mon.claimAuto({id,number:d.number});}catch(_){go=true;}}
  if(!go)return; // printed already (this or another tablet, or "Prindi" was pressed before)
  if(toKitchenPc()&&window.PP1822&&typeof window.PP1822.send==='function'){window.PP1822.send(d,'auto');return;}
  const P=window.PPPrint169;
  try{if(!P||P.print(d,'auto')===false)say('Tšekki ei saanud printida. Vajuta kaardil „Prindi”.');}
  catch(_){say('Tšekki ei saanud printida. Vajuta kaardil „Prindi”.');}
 }

 /* ---------- 6. dry run to peetripizza.ee (nothing is sent) ---------- */
 const tail=new Map();let siteOn=false; // 21.0.53: this pizzeria sends to the site (the server said so)
 function dryRun(id,action,wait){
  const raw=rawOrder(id),d=details(id);
  const number=String((d&&d.number)||(raw&&raw.number)||'').replace(/[^A-Za-z0-9-]/g,'').slice(0,20);
  const body={id,action,number};
  if(action==='confirm'&&Number.isInteger(wait)&&wait>=5&&wait<=180)body.waitTime=wait;
  // Quiet: the kitchen never waits for this and never sees an error from it.
  // 20.16: one order — one request at a time. «Üle antud» right after «Valmis» reached the site before «ready» did, was refused
  // without a word and the order stayed «ready» there.
  const go=(tail.get(id)||Promise.resolve()).then(()=>new Promise(r=>setTimeout(r,400))).then(()=>{
   try{return fetch('api/official-status-gateway-v1768.php',{method:'POST',credentials:'same-origin',cache:'no-store',
    headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(body)})
     // v18.53: when "Tellimused kodulehele" is ON, tell the kitchen if the site did NOT get it (never when OFF).
     .then(r=>r.json()).then(j=>{
      siteOn=!!(j&&j.site_sending);
      if(!siteOn||j.ok)return;
      const n=number?' #'+number:'';
      if(j.error==='delivery_manual')say('Kulleriga tellimus'+n+': vali kuller Peetri paneelis (Võta vastu).');
      else if(j.error==='wolt_over_60')say('Wolt Drive: aeg üle 60 min'+n+'. Võta vastu Peetri paneelis.');
      else if(j.error==='wolt_unavailable')say('Wolt ei andnud kullerit'+n+'. Võta vastu Peetri paneelis.');
      else if(j.error==='status_conflict')return;
      else say('Peetri kodulehele ei läinud'+n+'. Tee see Peetri paneelis.');
     }).catch(()=>{if(siteOn)say('Kodulehelt ei tulnud vastust'+(number?' #'+number:'')+'. Kontrolli Peetri paneelis.');});}catch(_){} // 21.0.53: it was silent
  });
  const step=Promise.race([go,new Promise(r=>setTimeout(r,25000))]); // a hanging answer does not hold the next press forever
  tail.set(id,step);step.then(()=>{if(tail.get(id)===step)tail.delete(id);});
 }

 /* ---------- fetch hook: api/kitchen-status.php ---------- */
 const isPickupUrl=u=>{try{const x=new URL(u,location.href);return x.origin===location.origin&&/\/api\/pickup\.php$/.test(x.pathname)}catch(_){return false}};
 const isStatusUrl=u=>{try{const x=new URL(u,location.href);return x.origin===location.origin&&/\/api\/kitchen-status\.php$/.test(x.pathname)}catch(_){return false}};
 const RANK={new:0,active:1,done:2};
 const nativeFetch=window.fetch;
 // 20.16: the answer was lost on the way but the server has the press (live-status-v155, pickup-v155): the same steps as after a normal answer
 window.addEventListener('pp201600:recovered',e=>{const d=e.detail||{};if(!ID.test(d.id||''))return;
  if(d.from==='new'&&d.status==='active'){printOnAccept(d.id);dryRun(d.id,'confirm',Number.isInteger(d.prep_minutes)?d.prep_minutes:null);}
  else if(d.from==='active'&&d.status==='done')dryRun(d.id,'ready',null);
  else if(d.status==='handed')dryRun(d.id,'complete',null);
 });
 if(typeof nativeFetch==='function'){
  window.fetch=function(input,init){
   const p=nativeFetch.apply(this,arguments);
   try{
    const url=typeof input==='string'?input:(input&&input.url)||'';
    if(isStatusUrl(url)){
     const method=String((init&&init.method)||(input&&input.method)||'GET').toUpperCase();
     let body=null;
     if(method==='POST'&&init&&typeof init.body==='string'){try{body=JSON.parse(init.body)}catch(_){body=null}}
     // 20.16: after «Tagasi» our record is «new» while the site keeps the order accepted; the further one is what the card shows
     const k=body&&ID.test(body.id||'')?known.get(body.id)||'':'',off=String(body&&body.official_status||'');
     const prev=body&&ID.test(body.id||'')?(k&&!((RANK[off]||0)>(RANK[k]||0))?k:off):'';
     p.then(r=>r.clone().json().then(j=>{
      if(!r.ok||!j||!j.ok)return;
      if(j.records)remember(j.records);
      if(!body||!ID.test(body.id||''))return;
      const next=String(body.status||'');
      if(prev==='new'&&next==='active'){
       const wait=Number.isInteger(body.prep_minutes)?body.prep_minutes:null;
       printOnAccept(body.id);
       dryRun(body.id,'confirm',wait);
      }else if(prev==='active'&&next==='done'){
       dryRun(body.id,'ready',null);
      }
     })).catch(()=>{});
    }
    // v18.53: «Üle antud» (api/pickup.php action handed) → official «completed» (sent only with the switch ON, kaasa only).
    else if(isPickupUrl(url)){
     const method=String((init&&init.method)||(input&&input.method)||'GET').toUpperCase();
     let b=null;
     if(method==='POST'&&init&&typeof init.body==='string'){try{b=JSON.parse(init.body)}catch(_){b=null}}
     const key=b&&typeof b.key==='string'?b.key:'';
     if(b&&b.action==='handed'&&!b.source&&key.startsWith('live:')&&ID.test(key.slice(5))){ // v18.76: handed in the Peetri panel → already completed there
      p.then(r=>{if(r.ok)dryRun(key.slice(5),'complete',null);}).catch(()=>{});
     }
    }
   }catch(_){}
   return p;
  };
 }

 /* ---------- Seaded → Printer row ---------- */
 function ui(){
  const box=document.querySelector('#settingsPage .pp169-print-settings');
  if(!box||document.getElementById('pp1833-accept'))return;
  const r=document.createElement('div');r.className='settingsrow pp1833-row';
  r.innerHTML='<div><strong>Prindi „Võta vastu” vajutamisel</strong><small>Tšekk prinditakse üks kord, kui tellimus võetakse vastu. Koopia: nupp „Prindi”.</small></div><label class="switch"><input type="checkbox" id="pp1833-accept"><span></span></label>';
  const input=r.querySelector('input');input.checked=acceptPrint();
  input.addEventListener('change',()=>{lsSet(KA,input.checked?'1':'0');say(input.checked?'Tšekk prinditakse „Võta vastu” vajutamisel.':'Tšekki ei prindita enam vastuvõtmisel.');});
  const after=document.getElementById('pp1822-status');
  after?after.after(r):(box.querySelector('.settingsrow')?.before(r)||box.append(r));
 }

 /* ---------- 4. pizzeria name instead of a fixed "KOLDE" ---------- */
 const place=(meta('pp-location-label')||'').trim();
 function names(){
  if(!place||place==='KOLDE')return;
  for(const el of document.querySelectorAll('.pp157-kicker,.pp155-dialog-header small')){
   if(el.textContent.includes('KOLDE'))el.textContent=el.textContent.replace('KOLDE',place);
  }
 }

 // A light 1.5 s check (no observer on the busy order board).
 function tick(){try{ui();names();}catch(_){}}
 function start(){tick();setInterval(tick,1500);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1833={acceptPrint,known:()=>Object.fromEntries(known),printOnAccept,dryRun};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == card-v1834.js == */
try{
/* Peetri Pizza v18.34/18.35 — owner: "Номер заказа сделай рядом с именем и поменьше".
 * On order cards the number sits right after the customer's name, small. v18.35: the full number "261130-3" like the Peetri Pizza panel.
 * The original .order-number / .pp112-number stay in the DOM (other scripts read them) and are only hidden by card-v1834.css.
 * v18.35 also: delivery address line, MAKSTUD under the sum, and the ready card gets the same head as the others. */
(function(){
 'use strict';
 if(window.PP1834)return;
 // v18.35 owner: "номер заказа сделай полным как в оригинале" → always the full number, "261130-3" (no #).
 function label(raw){return String(raw||'').trim().replace(/^#+/,'');}
 function raw(id){try{return (window.pp153RawLiveOrders||[]).find(o=>o&&o.id===id)||(/^demo-/.test(String(id))&&window.PP1825GetDemo?.(id))||null}catch(_){return null}} // v19.0.1: OFFLINE example kuller shows its address too
 const cid=card=>card.dataset.orderId||card.dataset.pp1711Id||'';
 function putNum(card,name,num){
  if(!name||!num)return;
  const r=num.dataset.pp1914||num.textContent.trim(),text=label(r);
  let s=card.querySelector('.pp1834-num');
  if(!s){s=document.createElement('span');s.className='pp1834-num';}
  if(s.previousElementSibling!==name)name.after(s);
  if(s.textContent!==text){s.textContent=text;s.title='Tellimus '+r;}
  card.classList.add('pp1834-has-num');
 }
 // 18.46.1: no country at the end; v21.0.61: no postcode and county either (the full text stays in the title and on the ticket of the courier)
 const place=s=>s.replace(/,\s*(Эстония|Estonia|Eesti(\s+Vabariik)?|Estland)\s*$/i,'').replace(/,\s*\d{5}(\s+[^,]*maakond)?\s*$/i,'');
 // v18.35 owner: "не вижу адреса доставки" → delivery address (LIVE courier orders) on its own line under the chips.
 function address(card,anchor){
  const o=raw(cid(card));const full=o&&typeof o.customerAddress==='string'?o.customerAddress.trim():'',a=place(full);
  const note=o&&typeof o.addressNote==='string'?o.addressNote.trim():'',door=note&&!full.includes(note)?note:''; // v21.0.61: flat, staircase, door code
  let el=card.querySelector('.pp1835-addr');
  if(!(a||door)||!anchor){if(el)el.remove();return;}
  if(!el){el=document.createElement('div');el.className='pp1835-addr';}
  if(el.previousElementSibling!==anchor)anchor.after(el);
  const key=a+'\n'+door;
  if(el.dataset.pp2161!==key){el.dataset.pp2161=key;el.textContent=a;el.title=[full,door].filter(Boolean).join(' · ');
   if(door){const b=document.createElement('b');b.className='pp2161-door';b.textContent=door;el.append(b);}}
 }
 // v18.35 owner: "мак стул поставь под сумму" → MAKSTUD / MAKSA KOHAL under the sum.
 function sum(card){
  const foot=card.querySelector('.cardfoot');if(!foot)return;
  const price=foot.querySelector(':scope>.price'),pay=foot.querySelector(':scope>.pp1728-pay');
  if(!price||!pay)return;
  const box=document.createElement('div');box.className='pp1835-sum';price.before(box);box.append(price,pay);
 }
 // Ready card: the payment chip is copied under the sum (the original stays, hidden).
 function readySum(card){
  const foot=card.querySelector('.pp112-card-footer');
  const price=foot&&foot.querySelector(':scope>strong,:scope>.pp1835-sum>strong');
  const pays=[...card.querySelectorAll('.pp112-card-identity .pp1728-pay')];
  const pay=pays.find(x=>x.offsetParent!==null)||pays[0];
  if(!price||!pay)return;
  let box=price.parentElement.classList.contains('pp1835-sum')?price.parentElement:null;
  if(!box){box=document.createElement('div');box.className='pp1835-sum';price.before(box);box.append(price);}
  let c=box.querySelector('.pp1835-pay');
  if(!c){c=document.createElement('span');box.append(c);}
  const cls='pp1835-pay '+pay.className.split(/\s+/).filter(x=>/^pp1728-pay-/.test(x)).map(x=>x.replace('pp1728','pp1835')).join(' ');
  if(c.className!==cls)c.className=cls;
  if(c.textContent!==pay.textContent)c.textContent=pay.textContent;
  card.classList.add('pp1835-paymoved');
 }
 // v18.35 owner: "карточки сделай одинаковыми".
 function ready(card){
  putNum(card,card.querySelector('.pp112-customer'),card.querySelector('.pp112-number'));
  const n=card.querySelector('.pp1834-num');
  if(n){let br=card.querySelector('.pp1835-br');if(!br){br=document.createElement('i');br.className='pp1835-br';br.setAttribute('aria-hidden','true');}if(n.nextElementSibling!==br)n.after(br);}
  const box=card.querySelector('.pp112-card-identity>div');
  // at the end of the head block, so it sits under every chip row (flex order = DOM order).
  const kids=box?[...box.children].filter(x=>!x.classList.contains('pp1835-addr')):[];
  address(card,kids.pop()||null);
  readySum(card);
 }
 // v18.36 owner: "juustuäär давай сделаем в плашке где SP VP" → the cheese crust goes into the pizza code chip
 // (second line "JUUSTUÄÄR"); the separate chip is hidden, not removed.
 const RIM=/^\+?\s*juustuäär$/i;
 function rim(card){
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest('.product-line,.pp112-product,li');if(!row)continue;
   const chips=[...row.querySelectorAll('em')].filter(e=>!e.closest('.pp119-code')&&RIM.test(e.textContent.trim()));
   let tag=code.querySelector('.pp1836-rim');
   if(!chips.length){if(tag&&!row.querySelector('.pp1836-rim-moved'))tag.remove();continue;}
   for(const e of chips)e.classList.add('pp1836-rim-moved');
   if(!tag){tag=document.createElement('i');tag.className='pp1836-rim';tag.textContent='JUUSTUÄÄR';code.append(tag);code.classList.add('pp1836-has-rim');}
  }
 }
 // v18.36 owner: "замену соуса сделай как сыр" → "Kaste: bbq sauce" becomes the same yellow line as the cheese swap.
 const escH=x=>String(x).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
 function sauce(card){
  for(const m of card.querySelectorAll('.pp177-mod:not([data-pp1836])')){
   const x=(m.textContent||'').trim().match(/^(?:kaste|sauce)\s*:\s*(.+)$/i);
   if(!x)continue;
   m.dataset.pp1836='1';
   const val=x[1].trim(),extra=/^(x\d+|extra|lisa|double|topelt)\b/i.test(val);
   m.classList.remove('pp177-mod-warn','pp177-mod-info','pp1728-plus');
   m.classList.add('pp1870-cheese','pp1836-sauce');
   // 19.66 owner 20.12: short label KASTE (⇄ = swap, + = extra), one compact yellow chip in the topping row
   m.innerHTML='<i aria-hidden="true">'+(extra?'+':'⇄')+'</i><small>KASTE</small><b>'+escH(val.replace(/\s*\b(kaste|sauce)$/i,'')||val)+'</b>'; // «KASTE BBQ», not «KASTE BBQ KASTE»
   m.title=(extra?'Lisa kaste: ':'Kaste vahetatud: ')+val;
   // 19.66 owner 20.12: «выделить компактно» — the swap chip stays in the topping row (first, cards-v19660.css), no line of its own.
   const box=m.parentElement;if(box)box.classList.add('pp19660-swap');
  }
 }
 // v18.37 owner: "Dipsause и напитки отдельно в графе" → after the pizzas: KASTMED (dips), then JOOGID (drinks), each with its own label.
 // Only CSS order + two label elements; the item lines are not moved (other scripts own their order).
 const DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|jook|\d+[.,]\d+\s*l\b/i;
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i;
 function groups(card){
  // ready card: li[data-pp1830=sauce|drink] in .pp112-products (column); active card: chips (span) in .pp1728-lisaks.
  const ready=card.classList.contains('pp112-done-card');
  const box=card.querySelector(ready?'.pp112-products':'.pp117-ticket-items>.pp1728-lisaks');if(!box)return;
  const kids=[...box.children].filter(e=>!e.classList.contains('pp1837-grp'));
  const kind=e=>{
   if(ready){const k=e.dataset&&e.dataset.pp1830;return k==='sauce'||k==='drink'?k:null;}
   if(e.tagName!=='SPAN')return null;
   const t=e.textContent||'';
   return SAUCE.test(t)?'sauce':DRINK.test(t)?'drink':'other';
  };
  const types=kids.map(kind);
  const has={sauce:types.includes('sauce'),drink:types.includes('drink')};
  box.classList.toggle('pp1837-groups',has.sauce||has.drink);
  const set=(e,o)=>{if(e.style.getPropertyValue('order')!==String(o))e.style.setProperty('order',String(o),'important');};
  let after=false;
  kids.forEach((e,i)=>{
   const k=types[i];
   if(k){after=true;e.dataset.pp1837=k;set(e,k==='sauce'?11:k==='drink'?21:31);}
   else{delete e.dataset.pp1837;set(e,after?40:0);}
  });
  for(const [k,label,o] of [['sauce','KASTMED',10],['drink','JOOGID',20]]){
   let l=box.querySelector(':scope>.pp1837-grp-'+k);
   if(!has[k]){if(l)l.remove();continue;}
   if(!l){l=document.createElement('div');l.className='pp1837-grp pp1837-grp-'+k;l.textContent=label;set(l,o);box.append(l);}
  }
  // "other" extras (not a dip, not a drink) keep a plain LISAKS label after the two groups
  let l=box.querySelector(':scope>.pp1837-grp-other');
  if(!ready&&types.includes('other')&&(has.sauce||has.drink)){if(!l){l=document.createElement('div');l.className='pp1837-grp pp1837-grp-other';l.textContent='LISAKS';set(l,30);box.append(l);}}
  else if(l)l.remove();
 }
 function apply(){
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{groups(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{sauce(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{rim(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage .ordercard')){
   try{
    const row=card.querySelector('.pp1734-namerow');
    // v18.37: an order without a phone has no name row → the number goes right after the name itself.
    const nm=row?row.querySelector('.pp92-customer'):card.querySelector('.pp117-ticket-identity>.pp92-customer');
    card.classList.toggle('pp1837-norow',!row);
    putNum(card,nm,card.querySelector('.pp117-identity-line .order-number'));
    address(card,card.querySelector(':scope>.cardtop')||card.querySelector('.pp117-identity-line')); // v21.0.61: under the head, as wide as the card
    sum(card);
   }catch(_){}
  }
  for(const card of document.querySelectorAll('#ordersPage .pp112-done-card')){try{ready(card);}catch(_){}}
 }
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;try{apply()}catch(_){}});};
 function start(){
  const page=document.getElementById('ordersPage');
  if(!page){setTimeout(start,500);return;}
  apply();
  new MutationObserver(run).observe(page,{childList:true,subtree:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1834={apply,label,raw};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == products-v1839.js == */
try{
/* Peetri Pizza v18.39/18.41 — Toodete saadavus.
 * Owner: "уберем Kõik" → the Kõik tab is hidden (not removed), the page opens on Pitsad.
 * Owner: "проверь добавки Kolde! У нас нету фанты, колы! У нас пепси!" → Lisandid and Joogid come from this pizzeria's
 * own lists on peetripizza.ee (api/products-v1839.php, read-only). Pizzas stay as they are. The "Otsas" marks stay
 * on this device as before (same category + name). If the site cannot be read, the old list stays and nothing breaks.
 * The last good list is kept per pizzeria, so the page works offline too.
 * v18.48.1 owner: «В tooded дип соусы отдельно и fit lap вещи отдельно» → two more tabs: Kastmed (dips the site sells as
 * products; pizza base sauces stay in Lisandid) and Fit Lap (every product with "Fit Lap"/"Fitlap" in the name).
 * Then «пасты тоже отдельно, и сладкое» → Pastad and Magus too. Only the grouping on this page changes;
 * Otsas marks move with the product (looked up by name).
 * v18.54 owner: «Если в tooded пусто не показывать раздел (kebabirull, kebabi tasku отдельно)» → Kebabirull and
 * Kebabitasku get their own tabs (they came in with the dips as kind sauce), and a tab with no products is hidden
 * (the button stays in the page, only hidden). If the open tab goes empty, the page opens Pitsad.
 * v19.36: «Ei müü» (Robinsoni OS → Tooted → Mida pitseeria müüb) is left out; the list is read every 10 min (was 30). */
(function(){
 'use strict';
 if(window.PP1839&&window.PP1839.load)return;
 window.PP1839=window.PP1839||{};
 const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
 const loc=meta('pp-location-id')||'0';
 const KEY='pp1839-catalog:'+loc;
 const lsGet=k=>{try{return localStorage.getItem(k)}catch(_){return null}};
 const lsSet=(k,v)=>{try{localStorage.setItem(k,v)}catch(_){}};

 function noKoik(){
  try{if(typeof productCategory!=='undefined'&&productCategory==='Kõik'){productCategory='Pitsad';lsSet('pp-products-cat-v182',JSON.stringify('Pitsad'));}}catch(_){}
  const b=document.querySelector('#pp137-category-tabs [data-category="Kõik"]');if(b&&!b.hidden){b.hidden=true;b.style.setProperty('display','none','important');}
 }

 // v18.48.1 owner: «пасты тоже отдельно, и сладкое». The site sends dips, pastas and sweets mixed into the toppings
 // and products lists (e.g. "Dipikaste Küüslauk", "Bolognese (Nisupasta, …)"), so the tab is picked by the name.
 const FIT=/fit\s*-?\s*lap/i;
 const DIP=/\bdip/i;
 const PASTA=/pasta/i;
 const SWEET=/magus|dessert|tort\b|kook\b|kook\s|šokolaad|sokolaad|shokolaad|chocolate|brownie|tiramisu|jäätis|jaatis|muffin|küpsis|cheesecake|vahvl|nutella|donut|sõõrik|churros|panna\s*cotta|kringel|saiake/i;
 const ROLL=/kebab\w*\s*-?\s*rull/i;
 const POCKET=/kebab\w*\s*-?\s*tasku/i;
 const group=(category,name)=>{
  if(FIT.test(name))return 'Fit Lap';
  if(category!=='Pitsad'&&category!=='Joogid'){if(ROLL.test(name))return 'Kebabirull';if(POCKET.test(name))return 'Kebabitasku';}
  if(category==='Lisandid'||category==='Kastmed'){if(PASTA.test(name))return 'Pastad';if(SWEET.test(name))return 'Magus';if(DIP.test(name))return 'Kastmed';}
  return category;
 };
 const savedList=()=>{try{const a=JSON.parse(lsGet('pp-products-v1')||'[]');return Array.isArray(a)?a:[]}catch(_){return []}};
 // v18.54: a tab with nothing in it is hidden; Kõik stays hidden as before.
 function hideEmpty(){
  let list;try{list=products;}catch(_){return;}
  if(!Array.isArray(list)||!list.length)return;
  const has=new Set(list.map(p=>p&&p.category));
  let cur;try{cur=productCategory;}catch(_){}
  document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(b=>{
   const c=b.dataset.category;if(c==='Kõik')return;
   const empty=!has.has(c);
   if(empty&&!b.hidden){b.hidden=true;b.style.setProperty('display','none','important');}
   else if(!empty&&b.hidden){b.hidden=false;b.style.removeProperty('display');}
  });
  if(cur&&cur!=='Kõik'&&!has.has(cur)&&has.has('Pitsad')){
   try{productCategory='Pitsad';lsSet('pp-products-cat-v182',JSON.stringify('Pitsad'));
    document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(x=>{const on=x.dataset.category==='Pitsad';x.classList.toggle('active',on);x.setAttribute('aria-pressed',String(on))});
    renderAux();}catch(_){}
  }
 }

 // Built-in list (site not read yet): Fit Lap pizzas go to their own tab, keeping the mark saved under the new tab.
 function regroupBase(){
  let list;try{list=products;}catch(_){return;}
  if(!Array.isArray(list))return;
  const saved=savedList();let moved=false;
  for(const p of list){const g=group(p.category,p.name);if(g===p.category)continue;
   const old=saved.find(x=>x&&x.category===g&&x.name===p.name);if(old)p.available=!!old.available;p.category=g;moved=true;}
  if(moved){try{renderAux();}catch(_){try{renderProductsV140();}catch(__){}}}
  hideEmpty();
 }

 function apply(cat){
  if(!cat||!Array.isArray(cat.lisandid)||!Array.isArray(cat.joogid))return false;
  if(cat.lisandid.length<3&&cat.joogid.length<1)return false; // an empty answer never wipes the list
  let list;try{list=products;}catch(_){return false;}
  if(!Array.isArray(list))return false;
  const state=new Map(list.map(p=>[p.category+'|'+p.name,p.available]));
  // v18.42: a bare number is never a product name (ids that slipped in from 18.41)
  const uniq=a=>[...new Set(a.map(s=>String(s).trim()).filter(s=>/\p{L}/u.test(s)))].sort((x,y)=>x.localeCompare(y,'et-EE'));
  // v18.48.1: a product that moved to Kastmed / Fit Lap keeps its Otsas mark from its old tab
  // Marks saved on this device count too: site-only products (not in the built-in list) kept no mark after a reload.
  for(const x of savedList())if(x&&typeof x.name==='string'&&typeof x.category==='string'&&!state.has(x.category+'|'+x.name))state.set(x.category+'|'+x.name,!!x.available);
  const byName=new Map();for(const p of list)if(!byName.has(p.name))byName.set(p.name,p.available);
  for(const x of savedList())if(x&&typeof x.name==='string'&&!byName.has(x.name))byName.set(x.name,!!x.available);
  const mk=(category,name)=>{const c=group(category,name),k=c+'|'+name;
   return {category:c,name,available:state.has(k)?!!state.get(k):(c!==category||c==='Kastmed')&&byName.has(name)?!!byName.get(name):true};};
  const pizzas=Array.isArray(cat.pitsad)&&cat.pitsad.length>=5?uniq(cat.pitsad).map(n=>mk('Pitsad',n)):list.filter(p=>p.category==='Pitsad'||p.category==='Fit Lap');
  const dips=Array.isArray(cat.kastmed)?uniq(cat.kastmed):[];
  const next=[...pizzas,...uniq(cat.lisandid).map(n=>mk('Lisandid',n)),...dips.map(n=>mk('Kastmed',n)),...uniq(cat.joogid).map(n=>mk('Joogid',n))];
  const same=next.length===list.length&&next.every((p,i)=>p.category===list[i].category&&p.name===list[i].name);
  if(same){hideEmpty();return true;}
  try{products=next;saveProducts();}catch(_){return false;}
  try{renderAux();}catch(_){try{renderProductsV140();}catch(__){}}
  hideEmpty();
  return true;
 }

 async function load(){
  let had=false;try{const c=JSON.parse(lsGet(KEY)||'null');if(c)had=apply(c)===true;}catch(_){}
  if(loc==='0')return;
  try{
   const r=await fetch('api/products-v1839.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   if(!r.ok)return;
   const j=await r.json();
   if(!j||!j.ok)return;
   if(had&&(j.known===false||j.errors&&!Array.isArray(j.errors)&&Object.keys(j.errors).length))return; // 21.0.51: the site told only a part: the list of last time stays, products this pizzeria never sells do not come up
   // v18.41: what this pizzeria switched off on the site (missing) is not shown at all — "у нас нету колы, фанты".
   // v18.84: what our kitchen switched off on the site (x.ours) stays in the list as Otsas, so it can be switched back on.
   // v19.36: «Ei müü» in Robinsoni OS (x.notsold) is never shown here, on any device of this pizzeria.
   const t=(Array.isArray(j.toppings)?j.toppings:[]).filter(x=>!x.notsold&&(!x.missing||x.ours)),p=(Array.isArray(j.products)?j.products:[]).filter(x=>!x.notsold&&(!x.missing||x.ours));
   // v19.36: the site should follow «Ei müü» (switch `otsas`; the server checks it and reads the site again after the change)
   if(j.sync&&!window.PP1839.syncing){window.PP1839.syncing=true;const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
    fetch('api/site-control-v1884.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({action:'notsold'})}).catch(()=>{}).finally(()=>{window.PP1839.syncing=false;});}
   // v18.84: name → site id, for «Otsas kodulehele» (assets/site-v1884.js)
   const ids=new Map();for(const [arr,type] of [[t,'topping'],[p,'product']])for(const x of arr){const n=String(x.name||'').trim(),i=parseInt(x.id,10);if(n&&i>0&&!ids.has(n))ids.set(n,{type,id:i,missing:!!x.missing});}
   window.PP1839.siteIds=ids;
   // v18.48.1: dips sold as products (kind sauce) get their own tab Kastmed; pizza base sauces stay in Lisandid.
   const cat={lisandid:[...t.filter(x=>x.kind!=='sauce').map(x=>x.name),...t.filter(x=>x.kind==='sauce').map(x=>x.name),...p.filter(x=>x.kind==='other').map(x=>x.name)],
              kastmed:p.filter(x=>x.kind==='sauce').map(x=>x.name),
              joogid:p.filter(x=>x.kind==='drink').map(x=>x.name),at:Date.now()};
   // v18.41: pizzas from the site only when it really gave a list; otherwise the old list stays.
   const pz=(Array.isArray(j.pizzas)?j.pizzas:[]).map(x=>x&&x.name).filter(Boolean);if(pz.length>=5)cat.pitsad=pz;
   if(apply(cat))lsSet(KEY,JSON.stringify(cat));
   // v18.84: switched off on the site by our kitchen (maybe from another device) → Otsas here too
   try{let ch=false;for(const it of products){const s=ids.get(it.name);if(s&&s.missing&&it.available&&it.category!=='Pitsad'){it.available=false;ch=true;}}if(ch){saveProducts();renderAux();}}catch(_){}
   document.dispatchEvent(new CustomEvent('pp1839:ids'));
  }catch(_){}
 }

 function start(){noKoik();regroupBase();load();setInterval(()=>{noKoik();hideEmpty();},2000);setInterval(()=>{if(!document.hidden)load();},10*60*1000);} // v19.36: list every 10 min (was 30) — «Ei müü» from Robinsoni OS shows sooner
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1839=Object.assign(window.PP1839||{},{load,apply,hideEmpty});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dough-embed-v1843.js == */
try{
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
}catch(e){setTimeout(function(){throw e;});}
/* == boonused-v1843.js == */
try{
/* Peetri Pizza v18.45 — guarded bonus operations. Boonused QR page now does what the official bonus page does:
 * scan the customer's QR (pp-customer:<id>) → name + balance → "Lisa lõigud" (pick a till receipt) / "Kasuta" (free pizzas on an open receipt).
 * Everything goes through api/bonus-v1843.php. Changes are OFF until switched on; every change asks first.
 * The old QR card (modules-v1769 / boonused-qr-v1776) is hidden, not removed. Nothing about the customer is saved on the tablet.
 * 18.99 (owner «У нас свой и огонь модифицируем его для удобства» → «Го», all six): the newest unused till receipt is picked
 * itself, the mode follows the balance, the camera opens by itself and comes back for the next customer, big balance,
 * the Sees/Väljas switch lives only in Robinsoni OS (the kitchen row is hidden, not removed), today's total at the bottom.
 * 19.62 (owner «Бонусы сделай такие» + the customer page of peetripizza.ee): the balance is a pizza of 10 slices and «×N»,
 * the short rules under it. The site gives us only the name and the balance: no expiry date and no history of the customer. */
(function(){
 'use strict';
 if(window.PP1843Bonus)return;
 const box=document.getElementById('pp1775-bonus-container'),page=document.getElementById('pp1775-bonus-page');
 if(!box||!page)return;
 const API='api/bonus-v1843.php';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const get=q=>fetch(API+'?'+q,{credentials:'same-origin',cache:'no-store'}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:'site_unreachable'}));
 const post=b=>fetch(API,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(b)}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:b&&['earn','spend'].includes(b.action)?'operation_result_unknown':'site_unreachable'}));
 const ERR={bonus_login_needed:'Boonuste konto pole ühendatud. Sisesta parool üleval.',not_found:'Klienti ei leitud.',invalid_customer:'See ei ole Peetri Pizza kliendi QR-kood.',changes_off:'Muutmine on välja lülitatud.',site_unreachable:'Peetri Pizza ei vasta.',site_refused:'Peetri Pizza ei võtnud vastu.',wrong_password:'Vale parool.',too_many_attempts:'Liiga palju katseid, proovi hiljem.',post_required:'Värskenda rakendust ja proovi uuesti.',invoice_state_mismatch:'Valitud tšekk ei ole selle toimingu jaoks õige staatusega.',invoice_already_used:'Seda tšekki on juba kasutatud.',insufficient_slices:'Kliendil pole nii palju lõike.',operation_already_recorded:'See toiming on juba registreeritud.',operation_result_unknown:'Toimingu tulemus pole kindel. Vaata kliendi saldot. Kui lõike ei tulnud, proovi 5 minuti pärast uuesti.',operation_ledger_full:'Toimingute turvaline register on täis. Võta ühendust halduriga.'};
 const why=j=>(ERR[j&&j.error]||'Viga')+(j&&j.message?' ('+j.message+')':'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const money=v=>v==null?'':v.toFixed(2).replace('.',',')+' €';
 const nf=v=>{v=Math.round((Number(v)||0)*10)/10;return String(v).replace('.',',');};
 // 19.62: the bonus pizza (SVG, no animation). have can be 2,5 (a small pizza gives half a slice).
 const SVG='http://www.w3.org/2000/svg';
 const sv=(t,a)=>{const e=document.createElementNS(SVG,t);for(const k in a)e.setAttribute(k,a[k]);return e;};
 let pieN=0;
 function pie(have,per){
  const R=96,id='pp19620c'+(++pieN),pt=a=>{const r=(a-90)*Math.PI/180;return (R*Math.cos(r)).toFixed(2)+' '+(R*Math.sin(r)).toFixed(2);};
  const wedge=(a0,a1)=>'M0 0L'+pt(a0)+'A'+R+' '+R+' 0 '+((a1-a0)>180?1:0)+' 1 '+pt(a1)+'Z';
  const svg=sv('svg',{viewBox:'-100 -100 200 200',class:'pp19620-svg',role:'img','aria-label':nf(have)+' / '+per+' lõiku'});
  const step=360/per,h=Math.max(0,Math.min(per,have));
  if(h<per)svg.append(h>0?sv('path',{d:wedge(h*step,360),class:'pp19620-empty'}):sv('circle',{r:R,class:'pp19620-empty'})); // only the missing part, so no colour ring around the photo
  if(h>0){
   const cp=sv('clipPath',{id});
   cp.append(h>=per?sv('circle',{r:R}):sv('path',{d:wedge(0,h*step)}));
   const defs=sv('defs');defs.append(cp);svg.append(defs);
   const img=sv('image',{href:'assets/bonus-pizza-v19620.webp?v=19.62.0',x:-R*1.05,y:-R*1.05,width:2.1*R,height:2.1*R,'clip-path':'url(#'+id+')',preserveAspectRatio:'xMidYMid slice'});
   svg.append(img);
  }
  for(let i=0;i<per;i++)svg.append(sv('line',{x1:0,y1:0,x2:pt(i*step).split(' ')[0],y2:pt(i*step).split(' ')[1],class:'pp19620-cut'}));
  return svg;
 }
 const hhmm=s=>{const m=String(s||'').match(/(\d{1,2}):(\d{2})/);return m?m[1].padStart(2,'0')+':'+m[2]:'';};

 const root=el('div','pp1843b');root.innerHTML=
  '<div class="pp1843b-bar"><div><strong>Boonuste konto</strong><small id="pp1843b-conn">Kontrollin…</small></div>'+
  '<form id="pp1843b-login" hidden><input type="password" id="pp1843b-pw" autocomplete="current-password" placeholder="Pitsarestorani parool" maxlength="256"><button type="submit">Ühenda</button></form></div>'+
  '<div class="pp1843b-bar"><div><strong>Boonuste muutmine</strong><small id="pp1843b-swnote"></small></div><button type="button" id="pp1843b-sw" aria-pressed="false">Väljas</button></div>'+
  '<div class="pp1843b-scan"><button type="button" class="pp1843b-big" id="pp1843b-cam"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span></button><button type="button" id="pp1843b-file"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span>QR pildilt</span></button><input type="file" id="pp1843b-fileinput" accept="image/*" hidden>'+
  '<form id="pp1843b-manual" class="pp1843b-manual"><label for="pp1843b-manual-id">QR-kood või käsiskanner</label><input id="pp1843b-manual-id" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="pp-customer:…" maxlength="160"><button type="submit">Leia klient</button></form>'+
  '<div id="pp18464-camwrap" class="pp18464-camwrap" hidden><video id="pp1843b-video" playsinline muted hidden></video><span class="pp18464-aim" aria-hidden="true"></span></div><p id="pp1843b-msg" role="status" aria-live="polite"></p></div>'+
  '<section id="pp1843b-customer" hidden></section><p id="pp1899b-today" class="pp1899b-today" hidden></p>'+
  // 19.62: the rules as on the customer's page of peetripizza.ee, short
  '<section class="pp19620-rules" aria-label="Boonuste reeglid"><h3>Kuidas lõike saab</h3><dl><div><dt>Väike pitsa, Fitlap, pasta</dt><dd>×0,5</dd></div><div><dt>Suur pitsa</dt><dd>×1</dd></div><div><dt>Perepitsa / peopitsa</dt><dd>×2</dd></div></dl>'+
  '<ul><li>10 lõiku = tasuta suur õhuke pitsa</li><li>Kallim pitsa: hinnavahe maksab klient</li><li>Lõigud aeguvad 90 päevaga</li></ul></section>';
 box.prepend(root);
 const $=id=>root.querySelector('#'+id);
 // v18.46: same line icons as the menu instead of ◎ / ▣ glyphs
 const CAM_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span>',STOP_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg><span>Peata kaamera</span>';
 const msg=(t,bad)=>{const m=$('pp1843b-msg');m.textContent=t||'';m.classList.toggle('bad',!!bad);};
 let enabled=false,connected=false,cust=null,stream=null,timer=0,busy=false,starting=false,hold=false,armed=null,armT=0,nextT=0;

 function paintSwitch(){const b=$('pp1843b-sw');b.textContent=enabled?'Sees':'Väljas';b.setAttribute('aria-pressed',String(enabled));b.closest('.pp1843b-bar').classList.toggle('on',enabled);
  $('pp1843b-swnote').textContent=enabled?'Lõike saab lisada ja kasutada (iga kord küsitakse üle).':'Näed klienti ja saldot. Lõikude lisamiseks lülita sisse.';}
 function paintConn(){$('pp1843b-conn').textContent=connected?'✓ Ühendatud Peetri Pizza boonussüsteemiga':'Pole ühendatud. Parool sama mis sisselogimisel.';$('pp1843b-login').hidden=connected;root.classList.toggle('pp1897-ok',connected);} // 18.97: connected → the row is hidden (zoom-v1897.css)
 async function state(){const j=await get('a=state');if(j&&j.ok){enabled=!!j.enabled;connected=!!j.connected;}paintSwitch();paintConn();today();}
 // 18.99 #6: today's bonus total from our own counter (numbers only, no customer data)
 async function today(){const t=$('pp1899b-today');const j=await get('a=today');if(!j||!j.ok){t.hidden=true;return;}
  const parts=[];if(j.earn)parts.push(j.earn+(j.earn===1?' klient':' klienti')+' · +'+nf(j.slices)+' lõiku');if(j.pizzas)parts.push(j.pizzas+' tasuta pitsa'+(j.pizzas>1?'t':''));
  t.textContent=parts.length?'Täna: '+parts.join(' · '):'Täna boonuseid veel pole.';t.hidden=false;}

 $('pp1843b-login').addEventListener('submit',async e=>{e.preventDefault();const pw=$('pp1843b-pw').value;if(!pw)return;const j=await post({action:'login',password:pw});$('pp1843b-pw').value='';if(j&&j.ok){connected=true;paintConn();msg('');}else msg(why(j),true);});
 $('pp1843b-sw').addEventListener('click',async()=>{const want=!enabled;if(want&&!confirm('Lülitada boonuste muutmine sisse? Lõigud lisatakse ja kasutatakse päriselt Peetri Pizza süsteemis.'))return;const j=await post({action:'switch',on:want});if(j&&j.ok){enabled=!!j.enabled;paintSwitch();if(cust)renderCustomer();}});

 /* ---------- QR ---------- */
 /* 18.46.4: iPhone (Safari and Chrome on iOS) has no BarcodeDetector. Then jsQR (assets/jsqr-v1.4.0.js) is loaded on demand. */
 let nativeP=null,jsqrP=null;
 function nativeQR(){if(!nativeP)nativeP=(async()=>{try{if(!('BarcodeDetector' in window))return null;if(BarcodeDetector.getSupportedFormats){const f=await BarcodeDetector.getSupportedFormats();if(!f.includes('qr_code'))return null;}return new BarcodeDetector({formats:['qr_code']});}catch(_){return null;}})();return nativeP;}
 function loadJsQR(){if(window.jsQR)return Promise.resolve(window.jsQR);if(!jsqrP)jsqrP=new Promise((ok,bad)=>{const sc=document.createElement('script');sc.src='assets/jsqr-v1.4.0.js?v=18.46.4';sc.async=true;sc.onload=()=>window.jsQR?ok(window.jsQR):bad(new Error('jsqr'));sc.onerror=()=>{jsqrP=null;bad(new Error('jsqr'));};document.head.appendChild(sc);});return jsqrP;}
 const qrCanvas=document.createElement('canvas');
 function readCanvas(jsqr,src,w,h,max){if(!w||!h)return '';const k=Math.min(1,max/Math.max(w,h)),cw=Math.max(1,Math.round(w*k)),ch=Math.max(1,Math.round(h*k));qrCanvas.width=cw;qrCanvas.height=ch;const c=qrCanvas.getContext('2d',{willReadFrequently:true});c.drawImage(src,0,0,cw,ch);const d=c.getImageData(0,0,cw,ch);const r=jsqr(d.data,cw,ch,{inversionAttempts:'attemptBoth'});return r&&r.data||'';}
 function loadImage(f){return new Promise((ok,bad)=>{const rd=new FileReader();rd.onerror=()=>bad(new Error('read'));rd.onload=()=>{const im=new Image();im.onload=()=>ok(im);im.onerror=()=>bad(new Error('img'));im.src=rd.result;};rd.readAsDataURL(f);});} // data: URL, because CSP img-src allows data: but not blob:
 let camGen=0;
 function stopCam(){camGen++;clearTimeout(timer);if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}const v=$('pp1843b-video');v.hidden=true;v.srcObject=null;$('pp18464-camwrap').hidden=true;$('pp1843b-cam').innerHTML=CAM_HTML;}
 function found(raw){const v=String(raw||'').trim();if(!v.startsWith('pp-customer:')){msg(ERR.invalid_customer,true);return false;}stopCam();openCustomer(v.slice(12));return true;}
 /* 18.52.1: the kitchen tablet (Android Chrome) said only "Kaamera pole saadaval". Now: back camera first, any camera second,
    and the message says what exactly is wrong (blocked in Chrome / busy / no camera / not https). After a failure
    „QR pildilt“ opens the tablet's own camera app (capture), which works even when the live camera is blocked. */
 async function openStream(){
  let last=null;
  for(const c of [{video:{facingMode:{ideal:'environment'}},audio:false},{video:true,audio:false}]){
   try{return await navigator.mediaDevices.getUserMedia(c);}catch(e){last=e;const n=e&&e.name;if(n==='NotAllowedError'||n==='PermissionDeniedError'||n==='SecurityError')break;}
  }
  throw last||new Error('camera');
 }
 function camFail(e){
  const n=String(e&&e.name||'');
  try{$('pp1843b-fileinput').setAttribute('capture','environment');}catch(_){}
  const photo='\nSeni vajuta „QR pildilt“: avaneb tahvli kaamera, pildista kliendi QR.';
  let pol=null;try{const fp=document.permissionsPolicy||document.featurePolicy;if(fp&&fp.allowsFeature)pol=fp.allowsFeature('camera');}catch(_){}
  if(pol===false)msg('Server keelab kaamera (Permissions-Policy). Uuenda rakendus serveris (.htaccess 18.52.2).'+photo,true);
  else if(!window.isSecureContext)msg('Kaamera töötab ainult https-aadressil. Ava rakendus aadressiga https://…'+photo,true);
  else if(n==='NotAllowedError'||n==='PermissionDeniedError'||n==='SecurityError')msg('Chrome ei luba kaamerat.\n1) Vajuta aadressiribal ikooni vasakul (lukk / seaded) → Load → Kaamera → Luba. Laadi leht uuesti.\n2) Kui ei aita: Androidi Seaded → Rakendused → Chrome → Load → Kaamera → Luba.'+photo,true);
  else if(n==='NotReadableError'||n==='TrackStartError'||n==='AbortError')msg('Kaamera on teise rakenduse kasutuses. Sulge teised kaamerat kasutavad rakendused ja proovi uuesti.'+photo,true);
  else if(n==='NotFoundError'||n==='DevicesNotFoundError'||n==='OverconstrainedError')msg('Tahvlis ei leitud kaamerat.'+photo,true);
  else msg('Kaamera pole saadaval ('+(n||'viga')+').'+photo,true);
 }
 // 18.99 #3: the camera opens by itself on the Boonused page; an automatic start is silent when it fails (the button stays).
 function autoCam(){if(stream||starting||cust||!page.classList.contains('active')||document.hidden)return;if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia)return;startCam(true);}
 async function startCam(auto){
  if(auto!==true)auto=false;
  if(stream){if(!auto)stopCam();return;}
  if(starting)return;starting=true;try{return await startCam2(auto);}finally{starting=false;}
 }
 async function startCam2(auto){
  const gen=camGen;
  const native=await nativeQR();let jsqr=null;
  if(!native){try{jsqr=await loadJsQR();}catch(_){if(!auto)msg('QR-lugeja ei laadinud. Kontrolli internetti või sisesta QR-kood käsitsi.',true);return;}}
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){if(!auto)msg('Kaamera pole selles brauseris saadaval. Kasuta nuppu „QR pildilt“.',true);return;}
  if(auto&&(cust||!page.classList.contains('active')))return;
  if(gen!==camGen)return;
  let st;try{st=await openStream();}catch(e){if(!auto)camFail(e);return;}
  // 18.99: stopped (customer opened / page left) while the camera was starting → let it go
  if(gen!==camGen||(auto&&cust)||!page.classList.contains('active')){st.getTracks().forEach(t=>t.stop());return;}
  stream=st;
  const v=$('pp1843b-video');v.srcObject=stream;v.hidden=false;$('pp18464-camwrap').hidden=false;await v.play().catch(()=>{});$('pp1843b-cam').innerHTML=STOP_HTML;msg('Suuna kaamera kliendi QR-koodile.');
  const tick=async()=>{if(!stream)return;try{let raw='';if(native){const r=await native.detect(v);raw=r[0]&&r[0].rawValue;}else if(v.videoWidth){raw=readCanvas(jsqr,v,v.videoWidth,v.videoHeight,720);}if(raw&&found(raw))return;}catch(_){}timer=setTimeout(tick,native?250:200);};tick();
 }
 $('pp1843b-cam').addEventListener('click',()=>startCam(false));
 $('pp1843b-file').addEventListener('click',()=>$('pp1843b-fileinput').click());
 $('pp1843b-fileinput').addEventListener('change',async e=>{const f=e.target.files&&e.target.files[0];e.target.value='';if(!f)return;
  msg('Loen pilti…');
  try{const img=await loadImage(f);const w=img.naturalWidth||img.width,h=img.naturalHeight||img.height;let raw='';
   const native=await nativeQR();if(native){try{const r=await native.detect(img);raw=r[0]&&r[0].rawValue;}catch(_){}}
   if(!raw){const jsqr=await loadJsQR();for(const max of [1000,1600,600,2400]){raw=readCanvas(jsqr,img,w,h,max);if(raw)break;}}
   if(raw)found(raw);else msg('QR-koodi ei leitud. Pildista lähemalt ja teravalt, nii et QR oleks terve pildil.',true);}
  catch(_){msg('Pilti ei saanud lugeda. Proovi uuesti või sisesta QR-kood käsitsi.',true);}});
 $('pp1843b-manual').addEventListener('submit',e=>{e.preventDefault();const input=$('pp1843b-manual-id');const raw=input.value.trim();if(found(raw))input.value='';else input.focus();});
 // 18.46.5: the manual code field is hidden (owner: no search). A USB/Bluetooth handheld scanner types the code like a keyboard
 // and ends with Enter, so on this page the keys are collected without a field.
 let scanBuf='',scanAt=0;
 document.addEventListener('keydown',e=>{
  if(!page.classList.contains('active')||e.ctrlKey||e.metaKey||e.altKey)return;
  const t=e.target;if(t&&(t.tagName==='INPUT'||t.tagName==='TEXTAREA'||t.isContentEditable))return;
  const now=Date.now();if(now-scanAt>300)scanBuf='';scanAt=now;
  if(e.key==='Enter'){if(scanBuf.startsWith('pp-customer:')){e.preventDefault();found(scanBuf);}scanBuf='';return;}
  if(e.key&&e.key.length===1&&scanBuf.length<160)scanBuf+=e.key;
 });
 let wasActive=page.classList.contains('active');
 new MutationObserver(()=>{const on=page.classList.contains('active');if(!on){stopCam();clearTimeout(nextT);}else if(!wasActive){setTimeout(autoCam,600);today();}wasActive=on;}).observe(page,{attributes:true,attributeFilter:['class']});
 document.addEventListener('visibilitychange',()=>{if(document.hidden)stopCam();});

 /* ---------- customer ---------- */
 let seq=0; // 21.0.38: only the answer for the customer scanned last is shown; a late one of the customer before replaced it
 async function openCustomer(id,keep){
  if(busy&&!keep){msg('Oota, eelmine boonus on saatmisel…');return;}
  const n=++seq;
  clearTimeout(nextT);if(!keep)stopCam();msg('Laen kliendi andmeid…');const j=await post({action:'customer',id});
  if(n!==seq)return;
  if(!j||!j.ok){msg(why(j),true);if(j&&j.error==='bonus_login_needed'){connected=false;paintConn();state();}return;}
  cust={id,name:j.name,balance:j.balance,pizzas:j.pizzas,per:j.per_pizza||10};
  if(!keep){mode=cust.pizzas>0?'spend':'earn';pick=null;count=1;armed=null;hold=false;} // 18.99 #2: a free pizza waiting → «Kasuta» first
  msg('');renderCustomer();loadInvoices();return true;
 }
 let inv={closed:[],open:[]},invBad=false,mode='earn',pick=null,count=1;
 async function loadInvoices(){const n=seq,j=await get('a=invoices');if(n!==seq||!cust)return;invBad=!(j&&j.ok);if(!invBad){inv={closed:j.closed||[],open:j.open||[]};}else{inv={closed:[],open:[]};msg(why(j),true);}autoPick();renderCustomer();}
 // 18.99 #1: the newest receipt that can still be used is picked itself (almost always the customer at the till right now)
 const tms=v=>{const t=Date.parse(String(v||'').replace(' ','T'));return isNaN(t)?null:t;};
 function autoPick(){if(pick||!cust||hold)return; // hold: right after a change nothing is pre-picked (no accidental second one)
 const list=mode==='earn'?inv.closed:inv.open;
  const ok=list.map((x,n)=>({x,n})).filter(({x})=>mode==='earn'?(!x.earned&&x.slices>0):!x.spent);if(!ok.length)return;
  ok.sort((a,b)=>{const ta=tms(mode==='earn'?a.x.closed:a.x.opened),tb=tms(mode==='earn'?b.x.closed:b.x.opened);return (ta!=null&&tb!=null&&ta!==tb)?tb-ta:a.n-b.n;});
  pick=ok[0].x.number;}
 function renderCustomer(){
  const s=$('pp1843b-customer');s.hidden=!cust;root.classList.toggle('pp1899b-has',!!cust);if(!cust)return;s.replaceChildren();
  const per=Math.max(1,Math.min(20,Number(cust.per)||10)),bal=Math.max(0,Number(cust.balance)||0);
  // 18.99 #4 name big; 19.62: the 10-box row became the bonus pizza
  const head=el('div','pp1843b-head');
  const who=el('div');who.append(el('strong','pp1843b-name',cust.name||'Klient'),el('small',null,'Minu kogutud boonused'));
  const close=el('button','pp1843b-x','✕');close.type='button';close.setAttribute('aria-label','Sulge klient');close.disabled=busy;close.onclick=()=>{nextCustomer();};
  head.append(who,close);s.append(head);
  // 19.62 (owner «Бонусы сделай такие», like the customer's own page on peetripizza.ee): a pizza of 10 slices,
  // the slices the customer has are the pizza photo, the missing ones are plain colour, dashed cut lines; then «×N» in big.
  const wrap=el('div','pp19620-pie');
  wrap.append(pie(Math.min(per,bal),per));
  const txt=el('div','pp19620-txt');
  const row=el('div','pp19620-row');row.append(el('span',null,'Kogutud boonuslõike'),el('b','pp1899b-num','×'+nf(bal)));txt.append(row);
  if(cust.pizzas)txt.append(el('p','pp1899b-free',cust.pizzas+' tasuta pitsa'+(cust.pizzas>1?'t':'')+' valmis'));
  else txt.append(el('p','pp19620-left','Veel '+nf(Math.max(0,per-bal))+' lõiku tasuta pitsani'));
  wrap.append(txt);s.append(wrap);
  if(!enabled){s.append(el('p','pp1899b-off','Boonuste muutmine on selles pitseerias välja lülitatud. Sisse lülitab omanik: Robinsoni OS → Pitseeriad → pitseeria → Boonused.'));return;}
  const tabs=el('div','pp1843b-tabs');
  for(const [k,t] of [['earn','+ Lisa lõigud'],['spend','Kasuta pitsasid']]){const b=el('button',mode===k?'on':'',t);b.type='button';b.disabled=busy;b.onclick=()=>{if(mode===k)return;mode=k;pick=null;count=1;armed=null;autoPick();renderCustomer();};tabs.append(b);}
  s.append(tabs);
  const list=mode==='earn'?inv.closed:inv.open;
  if(mode==='spend'&&!cust.pizzas){s.append(el('p','pp1843b-help','Tasuta pitsa jaoks on vaja '+per+' lõiku.'));return;}
  const sel=list.find(x=>x.number===pick)||null;
  s.append(el('p','pp1843b-help',!list.length?'':(sel?(mode==='earn'?'Kassa viimane tšekk on valitud. Kui see pole selle kliendi oma, vali teine:':'Avatud tšekk on valitud. Vali mitu pitsat:'):(mode==='earn'?'Vali kassa tšekk, mille klient just maksis:':'Vali avatud kassa tšekk:'))));
   if(!list.length&&invBad){s.append(el('p','pp1843b-empty','Kassa tšekke ei saanud lugeda.'));const again=el('button','pp1843b-go','Proovi uuesti');again.type='button';again.onclick=()=>{msg('');loadInvoices();};s.append(again);return;} // 21.0.51: it said «no receipts» when the till was only not answering
  if(!list.length){s.append(el('p','pp1843b-empty',mode==='earn'?'Kassas pole viimaseid tšekke.':'Kassas pole avatud tšekki.'));}
  const ul=el('div','pp1843b-list');
  for(const i of list){
   const used=mode==='earn'?i.earned:i.spent;
   const b=el('button','pp1843b-inv'+(pick===i.number?' sel':'')+(used?' used':''));b.type='button';b.disabled=used||busy;
   const top=el('div');top.append(el('b',null,'#'+i.number),el('span',null,hhmm(mode==='earn'?i.closed:i.opened)),el('span',null,money(i.total)));
   if(mode==='earn')top.append(el('em',null,used?'juba lisatud':('+'+nf(i.slices)+' lõiku')));
   b.append(top,el('small',null,(i.rows||[]).map(r=>(r.qty?nf(r.qty)+'× ':'')+r.text).join(', ')));
   b.onclick=()=>{pick=i.number;armed=null;renderCustomer();};ul.append(b);
  }
  s.append(ul);
  const act=el('div','pp1843b-act');
  if(mode==='spend'){const max=Math.max(1,Math.min(cust.pizzas,20));count=Math.min(count,max);
   const minus=el('button',null,'−'),plus=el('button',null,'+'),n=el('b',null,count+' pitsa'+(count>1?'t':''));minus.type=plus.type='button';
   minus.disabled=busy||count<=1;plus.disabled=busy||count>=max;minus.onclick=()=>{count--;armed=null;renderCustomer();};plus.onclick=()=>{count++;armed=null;renderCustomer();};act.append(minus,n,plus);}
  const key=sel?mode+'|'+sel.number+'|'+count:'';
  const label=!sel?(mode==='earn'?'Lisa lõigud':'Kasuta pitsasid'):(mode==='earn'?'Lisa '+nf(sel.slices)+(Number(sel.slices)===1?' lõik':' lõiku'):'Kasuta '+count+' tasuta pitsa'+(count>1?'t':''));
  // instead of a browser window: the second tap on the same button confirms (5 s), it says exactly what will happen
  const isArmed=armed===key&&key!=='';
  const go=el('button','pp1843b-go'+(isArmed?' pp1899b-armed':''),isArmed?('Kinnita: '+label.toLowerCase()+' · tšekk #'+sel.number):label);go.type='button';
  go.disabled=!sel||busy;
  go.onclick=async()=>{
   if(!sel)return;
   if(armed!==key){armed=key;clearTimeout(armT);armT=setTimeout(()=>{if(armed===key){armed=null;renderCustomer();}},5000);renderCustomer();return;}
   armed=null;clearTimeout(armT);busy=true;const who=cust;renderCustomer();
   const j=await post(mode==='earn'?{action:'earn',id:who.id,invoice:sel.number}:{action:'spend',id:who.id,invoice:sel.number,pizzas:count});
   busy=false;pick=null;
   if(j&&j.ok){const done=mode==='earn'?'✓ '+nf(sel.slices)+' lõiku lisatud kliendile '+(who.name||'')+'.':'✓ '+count+' tasuta pitsa'+(count>1?'t':'')+' kasutatud.';
    hold=true;await openCustomer(who.id,true);if(!cust||cust.id!==who.id)return;msg(done+' Järgmine klient 3 sekundi pärast…');today();
    clearTimeout(nextT);nextT=setTimeout(()=>{nextCustomer();msg('');},3000);} // 18.99 #3
   else if(j&&j.error==='operation_result_unknown'){ // 21.0.51: no answer → read the balance again and say what really happened
    const was=Number(who.balance)||0;hold=true;const read=await openCustomer(who.id,true);if(!cust||cust.id!==who.id)return;
    if(read!==true){msg(why(j),true);renderCustomer();return;}
    const now=Number(cust.balance)||0;
    msg(now!==was?'Läks läbi: saldo oli ×'+nf(was)+', nüüd ×'+nf(now)+'.':'Vastust ei tulnud ja saldo on endine (×'+nf(now)+'). Tšekiga #'+sel.number+' saab 5 minuti pärast uuesti proovida.',now===was);today();}
   else{msg(why(j),true);renderCustomer();}
  };
  act.append(go);s.append(act);
 }
 function nextCustomer(){seq++;hold=false;clearTimeout(nextT);clearTimeout(armT);cust=null;pick=null;armed=null;renderCustomer();setTimeout(autoCam,50);}
 state();
 if(page.classList.contains('active'))setTimeout(autoCam,600);
 window.PP1843Bonus=Object.freeze({open:openCustomer});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == tech-operations-v1845.js == */
try{
/* Peetri Pizza v18.45 — read-only technical operations panel. */
(function(){
 'use strict';
 const page=document.getElementById('settingsPage');
 if(!page||page.querySelector('#pp1845-operations'))return;
 const section=document.createElement('section');
 section.id='pp1845-operations';
 section.className='pp169-health-settings';
 const title=document.createElement('h3');title.textContent='Toimingute kontroll';
 const intro=document.createElement('p');intro.textContent='Näitab tarnijale saatmise ja boonuste operatsioone kõigis selle pizzeria tahvelarvutites. Kliendiandmeid ega tšekkide numbreid ei kuvata.';
 const actions=document.createElement('div');actions.className='pp169-actions';
 const button=document.createElement('button');button.type='button';button.className='secondary';button.textContent='Kontrolli toiminguid';
 const status=document.createElement('p');status.id='pp1845-operations-status';status.setAttribute('role','status');status.setAttribute('aria-live','polite');status.textContent='Kontrollimata.';
 const list=document.createElement('div');list.id='pp1845-operations-list';
 actions.append(button);section.append(title,intro,actions,status,list);
 const anchor=page.querySelector('.pp169-health-settings');
 if(anchor&&anchor.parentNode)anchor.parentNode.insertBefore(section,anchor.nextSibling);else page.append(section);
 const addLine=(parent,text)=>{const p=document.createElement('p');p.textContent=text;parent.append(p);};
 function render(data){
   list.replaceChildren();
   const d=data.dough||{},b=data.bonus||{};
   addLine(list,'Tainas: '+(d.enabled?'saatmine sees':'saatmine väljas')+' · pooleli '+(d.sending||0)+' · kontrolli vajab '+(d.unknown||0));
   addLine(list,'Boonused: '+(b.enabled?'muutmine sees':'muutmine väljas')+' · ootel '+(b.pending||0)+' · kontrolli vajab '+(b.unknown||0));
   for(const item of [...(d.items||[]),...(b.items||[])]){
     addLine(list,(item.state==='sending'?'Tainas ': 'Boonus ')+(item.order||item.operation||'')+' · '+item.state+' · '+(item.at||'aeg teadmata'));
   }
   status.textContent=data.needs_manual_review>0
     ?'Vajab käsitsi kontrolli: '+data.needs_manual_review+'. Ära saada uuesti ega lähtesta toiminguid enne ametliku süsteemi kontrollimist.'
     :'Kontrollitud: lahendamata saatmisi ega boonustoiminguid ei leitud.';
 }
 async function load(){
   button.disabled=true;status.textContent='Kontrollin…';
   try{
     const response=await fetch('api/tech-operations-v1845.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
     const data=await response.json();
     if(!response.ok||!data.ok)throw new Error(data.error||('HTTP '+response.status));
     render(data);
   }catch(error){status.textContent='Kontroll ebaõnnestus. Proovi uuesti.';}
   finally{button.disabled=false;}
 }
 button.addEventListener('click',load);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == settings-v1846.js == */
try{
/* Peetri Pizza v18.46 — Seaded in order (owner 04.12: «настройки организуй, все почисти, сделай все понятно», «иконки выровняй»).
 * Only adds and hides. Every old switch stays in the page and still does the work (other scripts look for them):
 *  - Printer: one choice "Kuidas see seade prindib" drives the old #pp1822-station / #pp1822-hub switches (rows hidden).
 *  - "Automaatne printimine" and "Prindi „Võta vastu” vajutamisel" can not be on together (that printed two tickets).
 *  - Süsteem: "See seade" card (remembered device + Logi välja). Toimingute kontroll (18.45) shown (an old 17.19 rule hid it).
 *  - Buttons in Seaded: leading glyphs (▶ ♫ ↻ 🧾) become the same line icons as in the menu.
 */
(function(){
 'use strict';
 if(window.PP1846S)return;
 const $=id=>document.getElementById(id);
 const SVG=p=>'<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+p+'</svg>';
 const ICON={
  play:SVG('<path d="M7 5v14l11-7z"/>'),
  sound:SVG('<path d="M4 9h4l5-4v14l-5-4H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/>'),
  refresh:SVG('<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>'),
  print:SVG('<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>'),
  tablet:SVG('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/>'),
  pc:SVG('<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'),
  send:SVG('<path d="M4 12h14M13 6l6 6-6 6"/>'),
  out:SVG('<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/>')
 };
 const GLYPH={'▶':'play','♫':'sound','↻':'refresh','⟳':'refresh','🧾':'print','⎙':'print'};

 /* ---------- Printer: one role choice ---------- */
 function role(){const s=$('pp1822-station'),h=$('pp1822-hub');return s&&s.checked?'station':h&&h.checked?'hub':'local';}
 function setRole(r){
  const s=$('pp1822-station'),h=$('pp1822-hub');if(!s||!h)return;
  // Click the old switches so their own handlers run (queue, polling, notices).
  if(r==='station'){if(!s.checked)s.click();if(h.checked)h.click();}
  else if(r==='hub'){if(!h.checked)h.click();if(s.checked)s.click();}
  else{if(s.checked)s.click();if(h.checked)h.click();}
  paintRole();
 }
 function paintRole(){
  const box=$('pp1846-role');if(!box)return;const r=role();
  for(const b of box.querySelectorAll('[data-role]')){const on=b.dataset.role===r;b.classList.toggle('on',on);b.setAttribute('aria-pressed',String(on));}
  const hint=$('pp1846-role-hint');
  const txt=r==='station'?'See arvuti prindib ka tahvlite tšekid. Hoia rakendus siin lahti.':r==='hub'?'„Prindi” saadab tšeki köögi arvutisse. Köögi arvutis peab olema valitud „Köögi arvuti printeriga”.':'Tšekk prinditakse selle seadme printeris.';
  if(hint&&hint.textContent!==txt)hint.textContent=txt; // 18.46.1: write only when it changes (no endless mutations)
 }
 function printerRole(){
  const sec=document.querySelector('#settingsPage .pp169-print-settings');
  if(!sec||$('pp1846-role')||!$('pp1822-station')||!$('pp1822-hub'))return;
  const row=document.createElement('div');row.className='settingsrow pp1846-role-row';
  row.innerHTML='<div><strong>Kuidas see seade prindib</strong><small id="pp1846-role-hint"></small></div>'+
   '<div class="pp1846-seg" id="pp1846-role" role="group" aria-label="Kuidas see seade prindib">'+
   '<button type="button" data-role="local">'+ICON.print+'<span>Prindib ise</span></button>'+
   '<button type="button" data-role="hub">'+ICON.send+'<span>Saadab köögi arvutisse</span></button>'+
   '<button type="button" data-role="station">'+ICON.pc+'<span>On köögi arvuti</span></button></div>';
  const first=$('pp1822-station').closest('.settingsrow');
  (first||sec.querySelector('.settingsrow'))?.before(row);
  row.addEventListener('click',e=>{const b=e.target.closest('[data-role]');if(b)setRole(b.dataset.role);});
  for(const id of ['pp1822-station','pp1822-hub'])$(id).addEventListener('change',()=>setTimeout(paintRole,0));
  paintRole();
 }
 /* ---------- Never two automatic tickets for one order ---------- */
 function exclusive(){
  const a=$('pp169-auto-print'),v=$('pp1833-accept');
  if(!a||!v||a.dataset.pp1846)return;
  a.dataset.pp1846='1';
  const note=t=>{try{window.toast?toast(t):null}catch(_){}};
  a.addEventListener('change',()=>{if(a.checked&&v.checked){v.click();note('„Võta vastu” printimine lülitati välja, et ei tuleks kahte tšekki.');}});
  v.addEventListener('change',()=>{if(v.checked&&a.checked){a.click();note('Automaatne printimine lülitati välja, et ei tuleks kahte tšekki.');}});
  // Both already on from before: keep "Võta vastu" (newer, one ticket per accepted order).
  if(a.checked&&v.checked)a.click();
  const ar=a.closest('.settingsrow'),vr=v.closest('.settingsrow');
  if(ar){const s=ar.querySelector('strong');if(s&&s.textContent.trim()==='Automaatne printimine')s.textContent='Prindi kohe, kui tellimus saabub';}
  if(ar&&vr&&vr.nextElementSibling!==ar)vr.after(ar);
 }
 /* ---------- Süsteem: this device ---------- */
 function device(){
  const panel=document.querySelector('#settingsPage>.panel');
  if(!panel||$('pp1846-device'))return;
  const remembered=document.querySelector('meta[name="pp-remembered"]')?.content==='1';
  const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
  const place=document.querySelector('meta[name="pp-location-label"]')?.content||'';
  const sec=document.createElement('section');sec.id='pp1846-device';sec.className='pp1846-card';
  sec.innerHTML='<h3>See seade</h3>'+
   '<div class="settingsrow"><div><strong>Pitseeria</strong><small></small></div></div>'+
   '<div class="settingsrow"><div><strong>Sisselogimine</strong><small></small></div>'+
   '<form method="post" action="/peetripizza/"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf"><button type="submit" class="secondary pp1846-out">'+ICON.out+'<span>Logi välja</span></button></form></div>';
  const smalls=sec.querySelectorAll('small');
  smalls[0].textContent=place||'—';
  smalls[1].textContent=remembered?'Seade on meelde jäetud: sisse logimine püsib ka pärast taaskäivitust. „Logi välja” unustab seadme.':'Seade ei ole meelde jäetud. Järgmisel sisselogimisel jäta linnuke „Jäta see seade meelde” sisse.';
  sec.querySelector('input[name="csrf"]').value=csrf;
  panel.append(sec);
 }
 /* ---------- Menu (owner 05.12): pizzeria name at the top, no footer, clear "Logi välja" button ---------- */
 function drawer(){
  const head=document.querySelector('#drawer .drawer-header');if(!head)return;
  if(!$('pp1846-place')){
   const name=(document.querySelector('meta[name="pp-location-name"]')?.content||document.querySelector('meta[name="pp-location-label"]')?.content||'').trim();
   if(name){const d=document.createElement('div');d.id='pp1846-place';d.innerHTML='<small>Pitseeria</small><strong></strong>';d.querySelector('strong').textContent=name;const close=$('closeDrawer');close?close.before(d):head.append(d);}
  }
  const out=document.querySelector('#drawer .logout-form button');
  if(out&&!out.dataset.pp1846){out.dataset.pp1846='1';out.classList.add('pp1846-logout');out.innerHTML=ICON.out+'<span>Logi välja</span>';}
 }
 /* ---------- Same icons on Seaded buttons ---------- */
 function icons(root){
  for(const b of (root||document).querySelectorAll('#settingsPage button, #settingsPage a.secondary')){
   if(b.closest('#pp1721-tabs'))continue;
   // 18.46.1: ui-v1828.js keeps writing «♫ Proovi heli» into this button; swapping the glyph made the two scripts
   // rewrite it 3× a second (owner: «звук прыгает, кнопка не нажимается»). Leave text that another script owns alone.
   if(b.id==='pp141-test-sound'||(Number(b.dataset.pp1846Ic||0)>=2))continue;
   const n=b.firstChild;if(!n||n.nodeType!==3)continue;
   const t=n.nodeValue.replace(/^\s+/,'');const ch=[...t][0];const k=GLYPH[ch];if(!k)continue;
   n.nodeValue=t.slice(ch.length).replace(/^\s+/,'');
   b.insertAdjacentHTML('afterbegin',ICON[k]);b.classList.add('pp1846-has-ic');b.dataset.pp1846Ic=String(Number(b.dataset.pp1846Ic||0)+1);
  }
 }
 let busy=false,timer=0;
 function apply(){if(busy)return;busy=true;try{drawer();printerRole();exclusive();device();icons();paintRole();}catch(_){}finally{setTimeout(()=>{busy=false},0);}}
 function start(){
  const page=$('settingsPage');if(!page){setTimeout(start,500);return;}
  apply();setTimeout(apply,1500);
  new MutationObserver(()=>{if(busy)return;clearTimeout(timer);timer=setTimeout(apply,200);}).observe(page,{childList:true,subtree:true,characterData:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1846S={apply,role,setRole};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == offline-v18461.js == */
try{
/* Peetri Pizza v18.46.1 — owner: «Вместо демо сделай offline».
 * Display only: the visible word DEMO becomes OFFLINE. Internal values (data-mode="demo",
 * source 'DEMO', localStorage keys) stay as they are, so nothing else changes.
 * Writes only when the text is still the old one, so it cannot loop with other scripts. */
(()=>{
 const MAP={'DEMO':'OFFLINE','Demorežiim':'Offline-režiim','● DEMOANDMED':'● OFFLINE','Demorežiim aktiivne':'Offline-režiim','DEMO (näidisandmed)':'OFFLINE','Demokeskkond — ei muuda päris tellimusi':'Offline — ei muuda päris tellimusi'};
 const SEL='#modePill,#pp74-settings-mode,#pp145-stats-source,#pp1722-live-t,#pp160-live-chip span,[data-mode="demo"],#connectionText,#dataSourceLabel,#bottomMessage,.drawer-bottom small,.pp1846-mode';
 const fix=()=>{for(const n of document.querySelectorAll(SEL)){
   if(n.children.length&&!n.matches('[data-mode="demo"]'))continue;
   const t=n.textContent.trim();const v=MAP[t];
   if(v){if(n.matches('[data-mode="demo"]')&&n.children.length){for(const c of n.childNodes)if(c.nodeType===3&&c.nodeValue.trim()==='DEMO')c.nodeValue='OFFLINE';}else n.textContent=v;}
   if(n.title&&/DEMO/.test(n.title))n.title=n.title.replace(/DEMO \(näidisandmed\)|DEMO/g,'OFFLINE');}
  for(const d of document.querySelectorAll('[title*="DEMO"]'))d.title=d.title.replace(/DEMO \(näidisandmed\)|DEMO/g,'OFFLINE');};
 const go=()=>{fix();setInterval(fix,1000);};
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',go):go();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == printer-bar-v18470.js == */
try{
/* Peetri Pizza v18.47 — owner pack item 2: a quiet grey bar on the order board when the kitchen computer (the one with the
 * POS-58 printer) stops answering, so a ticket is never lost silently.
 * Shown only when it matters for THIS device:
 *  - this tablet sends its tickets to the kitchen computer (Seaded → Printer → "Prindi köögi arvutis"), or
 *  - tickets are already waiting in the pizzeria's print queue,
 * and the kitchen computer has not asked for tickets for more than 60 s (it asks every 3 s while the app is open).
 * Two misses in a row before it shows (no flicker on a Wi-Fi blip); it goes away at the first good answer.
 * Never on the kitchen computer itself, never on other pages, no blinking, no sound. Reads api/print-queue-v1822.php (GET) only. */
(function(){
 'use strict';
 if(window.PP18470Printer)return;
 const loc=document.querySelector('meta[name="pp-location-id"]')?.content||'local';
 const flag=k=>{try{return localStorage.getItem(k)==='1'}catch(_){return false}};
 const isStation=()=>flag('pp1822-station:'+loc);
 const isHub=()=>flag('pp1822-hub:'+loc)&&!isStation();
 let bar=null,misses=0,busy=false;

 function el(){
  if(bar&&bar.isConnected)return bar;
  const ref=document.getElementById('ordersPage');if(!ref||!ref.parentNode)return null;
  bar=document.createElement('div');bar.id='pp18470-printer';bar.className='pp18470-printer';bar.hidden=true;bar.setAttribute('role','status');
  bar.innerHTML='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>'+
   '<div class="t"><strong>Köögi printer ei vasta.</strong> <span class="why"></span></div><a href="abi.php#printer">Mida teha?</a>';
  ref.parentNode.insertBefore(bar,ref);return bar;
 }
 function show(waiting){
  const b=el();if(!b)return;
  b.querySelector('.why').textContent=(waiting>0?'Ootel '+waiting+(waiting===1?' tšekk. ':' tšekki. '):'')+'Ava köögi arvutis Peetri rakendus.';
  b.hidden=false;
 }
 function hide(){if(bar)bar.hidden=true;misses=0;}

 async function check(){
  if(busy||document.hidden)return;
  if(isStation()){hide();return;}
  busy=true;
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  try{
   const r=await fetch('api/print-queue-v1822.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>null);
   if(!r.ok||!j||!j.ok)return; // server trouble is shown by the LIVE badge, not here
   const age=j.station_seen_ago,waiting=Number(j.waiting)||0;
   const silent=age===null||age===undefined||Number(age)>60;
   if(silent&&(isHub()||waiting>0)){misses++;if(misses>=2)show(waiting);}
   else hide();
  }catch(_){/* offline: the board already says "Ühendan…" */}
  finally{clearTimeout(t);busy=false;}
 }
 function start(){check();setInterval(check,20000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP18470Printer={check,state:()=>({hub:isHub(),station:isStation(),misses,shown:!!(bar&&!bar.hidden)})};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == day-summary-v18470.js == */
try{
/* Peetri Pizza v18.47 — owner pack item 1: day summary. v18.50: logo (Peetri/Pappa), clearer sections, list of what was sold.
 * Statistika gets one line on top: today's orders, sales, average cooking time (v18.69: late orders removed), and "Prindi päeva kokkuvõte"
 * which prints a short 58/80 mm ticket. On a tablet set to "Prindi köögi arvutis" the ticket goes to the kitchen computer
 * (print queue kind 'summary'); otherwise it prints here, the same silent way as order tickets.
 * The owner sees the same numbers per day in Omaniku keskus → Aruanne. Numbers come from api/kitchen-analytics.php
 * (daily totals the kitchen already keeps). No customer data. Nothing is sent to peetripizza.ee. */
(function(){
 'use strict';
 if(window.PP18470Day)return;
 const $=id=>document.getElementById(id);
 const loc=document.querySelector('meta[name="pp-location-id"]')?.content||'local';
 const label=()=>document.querySelector('meta[name="pp-location-label"]')?.content||document.querySelector('meta[name="pp-location-name"]')?.content||'';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const flag=k=>{try{return localStorage.getItem(k)==='1'}catch(_){return false}};
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const eur=c=>c===null||c===undefined?'—':(Number(c)/100).toLocaleString('et-EE',{minimumFractionDigits:2,maximumFractionDigits:2})+' €';
 const tz={timeZone:'Europe/Tallinn'};
 const brand=()=>document.querySelector('meta[name="pp-brand"]')?.content==='pappa'?'pappa':'peetri';
 let last=null,busy=false;

 function todayKey(){return new Intl.DateTimeFormat('en-CA',{...tz,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}
 function pick(j){
  const r=j&&j.report||{};
  return {date:j&&j.from||todayKey(),label:label(),orders:Number(r.orders)||0,pizzas:Number(r.pizzas)||0,amount_cents:Number(r.amount_cents)||0,
   avg_check_cents:r.avg_check_cents==null?null:Number(r.avg_check_cents),prep_avg:r.prep_avg==null?null:Number(r.prep_avg),
   late:Number(r.late)||0,with_deadline:Number(r.with_deadline)||0,k:Number(r.service?.k)||0,d:Number(r.service?.d)||0,h:Number(r.service?.h)||0,
   brand:brand(),items:Object.entries(r.items||r.top||{}).map(([n,q])=>[String(n),Number(q)||0]).filter(x=>x[0]&&x[1]>0).sort((a,b)=>b[1]-a[1]||a[0].localeCompare(b[0],'et')).slice(0,40)};
 }
 async function load(){
  const c=new AbortController(),t=setTimeout(()=>c.abort(),10000);
  try{const r=await fetch('api/kitchen-analytics.php?period=today',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>null);if(!r.ok||!j||!j.ok)throw Error('analytics');const s=pick(j);
   // 18.99: today's bonus numbers (Boonused); a failure here never blocks the summary
   try{const b=await fetch('api/bonus-v1843.php?a=today',{credentials:'same-origin',cache:'no-store',signal:c.signal}).then(x=>x.json());if(b&&b.ok)s.bonus={earn:Number(b.earn)||0,slices:Number(b.slices)||0,pizzas:Number(b.pizzas)||0};}catch(_){}
   return s;}
  finally{clearTimeout(t)}
 }
 const min=v=>v===null||v===undefined?'—':String(Math.round(v))+' min';
 function line(s){
  if(!s.orders)return 'Täna tellimusi veel pole.';
  return [s.orders+(s.orders===1?' tellimus':' tellimust'),eur(s.orders?s.amount_cents:null),'valmistamine keskmiselt '+min(s.prep_avg)].join(' · '); // v18.69 owner: no lateness anywhere
 }

 /* the ticket (v18.50: logo, plain sections, what was sold) */
 const logoUrl=b=>new URL('assets/receipt-logo-'+(b==='pappa'?'pappa':'peetri')+'-v1850.png?v=18.50.0',document.baseURI).href;
 function html(s){
  let width=80;try{const p=JSON.parse(localStorage.getItem('pp169-print-prefs:'+loc)||'{}');if(Number(p.width)===58)width=58;}catch(_){}
  const w=width===58?52:74;
  const pappa=s.brand==='pappa';
  const [y,m,d]=String(s.date||todayKey()).split('-');
  const wd=['Pühapäev','Esmaspäev','Teisipäev','Kolmapäev','Neljapäev','Reede','Laupäev'][new Date(Number(y),Number(m)-1,Number(d)).getDay()]||'';
  const now=new Intl.DateTimeFormat('et-EE',{...tz,hour:'2-digit',minute:'2-digit'}).format(new Date());
  const row=(a,b,cls)=>`<div class="r${cls?' '+cls:''}"><span>${esc(a)}</span><b>${esc(b)}</b></div>`;
  const head=t=>`<h3>${esc(t)}</h3>`;
  const n=(v,one,many)=>v+' '+(v===1?one:many);
  const items=Array.isArray(s.items)?s.items:[];
  const sold=items.length?items.map(([nm,q])=>`<div class="i"><b>${esc(q)}×</b><span>${esc(nm)}</span></div>`).join(''):'<div class="c">Müüke pole.</div>';
  const css=`@page{margin:1mm 2mm}*{box-sizing:border-box}html,body{margin:0;padding:0;background:#fff;color:#000;font:700 12px/1.3 Arial,Roboto,Helvetica,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}`+
   `main{width:${w}mm;margin:0 auto;padding:1mm 0}.logo{display:block;margin:0 auto 1.5mm;width:${pappa?'20mm':'40mm'};height:auto}`+
   `h1{font-size:16px;margin:0;text-align:center;letter-spacing:.05em;font-weight:900}h3{font-size:12px;margin:3mm 0 1mm;padding-bottom:.6mm;border-bottom:1.5px solid #000;letter-spacing:.06em;font-weight:900}`+
   `.c{text-align:center}.pl{font-size:14px;font-weight:800;text-align:center;margin-top:.6mm}.r{display:flex;justify-content:space-between;align-items:baseline;gap:3mm;padding:.5mm 0}.r b{font-size:15px;font-weight:900;white-space:nowrap}`+
   `.big b{font-size:19px}.none{text-align:center;font-size:15px;font-weight:900;margin:4mm 0 1mm;padding:2mm 0;border-top:1.5px solid #000;border-bottom:1.5px solid #000}.i{display:flex;gap:2mm;padding:.4mm 0;align-items:baseline}.i b{flex:0 0 9mm;text-align:right;font-size:13px}.i span{flex:1;min-width:0;overflow-wrap:anywhere}`+
   `.note{font-size:10px;margin-top:.4mm}`;
  return `<!doctype html><html lang="et"><head><meta charset="utf-8"><title>Päeva kokkuvõte ${esc(s.date)}</title><style>${css}</style></head><body><main>`+
   `<img class="logo" src="${esc(logoUrl(s.brand))}" alt="${pappa?'Pappa Pizza':'Peetri Pizza'}">`+
   `<h1>PÄEVA KOKKUVÕTE</h1>`+(s.label?`<div class="pl">${esc(s.label)}</div>`:'')+
   `<div class="c">${esc(wd)} ${esc(d)}.${esc(m)}.${esc(y)}</div><div class="c note">Prinditud kell ${esc(now)}</div>`+
   // v19.60 (6): an empty day is one line, not four sections of zeros
   (s.orders?head('RAHA')+`<div class="big">${row('Käive',eur(s.amount_cents))}</div>`+row('Tellimusi',s.orders)+row('Keskmine tellimus',eur(s.avg_check_cents))+
   head('MIDA MÜÜDI')+row('Pitsasid kokku',s.pizzas)+sold+
   head('KUIDAS TELLITI')+row('Kaasa',s.k)+row('Kuller',s.d)+row('Kohapeal',s.h):'<div class="none">Täna tellimusi pole</div>')+
   (s.bonus&&(s.bonus.earn||s.bonus.pizzas)?head('BOONUSED')+row('Kliente lõikudega',s.bonus.earn)+row('Lõike lisatud','+'+String(s.bonus.slices).replace('.',','))+row('Tasuta pitsasid',s.bonus.pizzas):'')+
   (s.orders?head('KÖÖK')+row('Valmimine keskmiselt',min(s.prep_avg)):'')+
   `</main></body></html>`; // v19.60 (6): no explanations and no «* * *» tail
 }
 function printLocal(s){
  if(!s)return false;
  let frame=null,w=null;
  try{frame=document.createElement('iframe');frame.setAttribute('aria-hidden','true');frame.tabIndex=-1;frame.title='Päeva kokkuvõte';
   frame.style.cssText='position:fixed;left:0;bottom:0;width:2px;height:2px;border:0;opacity:0;pointer-events:none;z-index:-1';document.body.append(frame);w=frame.contentWindow;}catch(_){frame=null;w=null;}
  if(!w)return false;
  const drop=()=>{try{frame.remove()}catch(_){}};
  try{w.document.open();w.document.write(html(s));w.document.close();
   try{w.addEventListener('afterprint',()=>setTimeout(drop,1500));}catch(_){}setTimeout(drop,120000);
   // v18.50: print after the logo has loaded (max 3 s), so the ticket never comes out without it
   let done=false;const go=()=>{if(done)return;done=true;setTimeout(()=>{try{w.focus();w.print()}catch(_){}},150);};
   const img=w.document.querySelector('img.logo');
   if(!img||img.complete)setTimeout(go,200);else{img.addEventListener('load',go,{once:true});img.addEventListener('error',()=>{try{img.remove()}catch(_){}go();},{once:true});setTimeout(go,3000);}
   return true;}
  catch(_){drop();return false;}
 }
 async function sendToKitchenPc(s){
  const r=await fetch('api/print-queue-v1822.php',{method:'POST',credentials:'same-origin',cache:'no-store',
   headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},
   body:JSON.stringify({action:'enqueue',kind:'summary',details:{id:'sum-'+String(s.date).replace(/-/g,''),number:'Päev',summary:s},html:(()=>{try{return html(s)}catch(_){return ''}})()})}); // v18.62: html for the print agent
  const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||'queue');
  const age=j.station_seen_ago;
  say(age===null||age===undefined||age>30?'Saadetud, aga köögi arvuti ei vasta. Ava seal rakendus.':'Kokkuvõte saadetud köögi printerisse');
 }
 async function printNow(){
  if(busy)return;busy=true;let read=false;const b=$('pp18470-day-print');if(b)b.disabled=true;
  try{
   const s=await load();last=s;read=true;paint(s);
   const hub=(flag('pp1822-hub:'+loc)&&!flag('pp1822-station:'+loc))||!!(window.PP1862&&window.PP1862.on()); // v18.62: print agent
   if(hub)await sendToKitchenPc(s);
   else say(printLocal(s)?'Päeva kokkuvõte läks printerisse':'Printimist ei saanud käivitada.');
  }catch(_){say(read?'Köögi arvutilt ei tulnud vastust. Vaata, kas kokkuvõte prinditi.':'Kokkuvõtet ei saanud laadida. Proovi uuesti.');}
  finally{busy=false;if(b)b.disabled=false;}
 }

 /* Statistika: one card on top */
 function card(){
  const page=$('statisticsPage');const panel=page&&page.querySelector('.panel');if(!panel)return null;
  let c=$('pp18470-day');if(c)return c;
  c=document.createElement('div');c.id='pp18470-day';c.className='pp18470-day';
  c.innerHTML='<div class="t"><strong>Päeva kokkuvõte · täna</strong><span id="pp18470-day-line">Laen…</span></div>'+
   '<button type="button" id="pp18470-day-print"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>Prindi päeva kokkuvõte</button>';
  const dash=$('pp1800-dashboard');dash&&dash.parentNode===panel?panel.insertBefore(c,dash):panel.prepend(c);
  c.querySelector('button').addEventListener('click',printNow);
  return c;
 }
 function paint(s){const l=$('pp18470-day-line');if(l&&s)l.textContent=line(s);}
 async function refresh(){
  if(!card())return;
  if(!$('statisticsPage')?.classList.contains('active'))return;
  try{last=await load();paint(last);}catch(_){const l=$('pp18470-day-line');if(l&&!last)l.textContent='Andmeid ei saanud laadida.';}
 }
 function start(){
  card();
  // refresh when Statistika opens, and every minute while it is open
  const page=$('statisticsPage');
  if(page)new MutationObserver(()=>{if(page.classList.contains('active'))refresh();}).observe(page,{attributes:true,attributeFilter:['class']});
  setInterval(refresh,60000);refresh();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP18470Day={printLocal,html,load,refresh,printNow};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == ratings-v1861.js == */
try{
/* Peetri Pizza v18.61 — Statistika: «Klientide hinded» (owner 08.12: «добавь отзывы и оценки в статистику», «в каждую пиццерию»).
   One block inside the Statistika dashboard (#pp1800-dashboard; anything put next to it in the panel is hidden by older CSS).
   Follows the dashboard's period buttons (Täna / Eile / 7 päeva / Kuu). Only this pizzeria (server session).
   Data: api/ratings-v1861.php (stars and review words from peetripizza.ee, kept since 18.61). First name only (19.5), no phones. No animation. */
(()=>{'use strict';
 if(window.PP1861Ratings)return;window.PP1861Ratings=true;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const num=v=>v===null||v===undefined?'—':Number(v).toLocaleString('et-EE',{minimumFractionDigits:1,maximumFractionDigits:1});
 const label={today:'täna',yesterday:'eile','7d':'viimase 7 päeva',month:'sel kuul',lastmonth:'eelmisel kuul'};
 let box=null,seq=0,lastAt=0,shown=false,okP='',okAt='';
 function mount(){
  const root=document.getElementById('pp1800-dashboard');if(!root)return null;
  let b=document.getElementById('pp1861-ratings');if(b)return b;
  b=document.createElement('section');b.id='pp1861-ratings';b.className='sp-panel pp1861-ratings';b.setAttribute('aria-label','Klientide hinded');
  b.innerHTML='<h4>Klientide hinded</h4><div class="r-body"><p class="r-empty">Laadin…</p></div>';
  const note=root.querySelector('.sp-note');note?root.insertBefore(b,note):root.append(b);
  root.addEventListener('click',ev=>{const btn=ev.target instanceof Element?ev.target.closest('[data-period]'):null;if(btn)setTimeout(()=>load(btn.dataset.period),0);});
  return b;
 }
 const period=()=>document.querySelector('#pp1800-dashboard [data-period][aria-pressed="true"]')?.dataset.period||'today';
 function stars(v){const n=Math.round(Number(v)||0);return '<span class="r-st" aria-label="'+esc(num(v))+' tärni">'+'★'.repeat(n)+'<i>'+'★'.repeat(Math.max(0,5-n))+'</i></span>';}
 // v19.5 (owner 15.12 «оценки сделай красивее, не видно какой клиент и что написал»):
 // big score + three bars, then each review as a card: first name, stars, the words in big type, what was ordered.
 const WD=['P','E','T','K','N','R','L'];
 const tone=v=>v==null?'':(v<3?'bad':v<4?'warn':'ok');
 function render(j,p){
  const body=box.querySelector('.r-body');const s=j.stars;
  if(!s){body.innerHTML='<p class="r-empty">'+esc(label[p]?('Hindeid '+label[p]+' pole.'):'Hindeid pole.')+'</p>';return;}
  const bar=(t,v)=>'<li class="'+tone(v)+'"><span>'+t+'</span><i><em data-w="'+(v==null?0:Math.round(v/5*100))+'"></em></i><b>'+esc(num(v))+'</b></li>';
  let h='<div class="r-top"><div class="r-big '+tone(s.avg)+'"><b>'+esc(num(s.avg))+'</b><div>'+stars(s.avg)+'<small>'+s.n+' '+(s.n===1?'hinne':'hinnet')+'</small></div></div>'+
   '<ul class="r-bars">'+bar('Maitse',s.taste)+bar('Teenindus',s.service)+bar('Tellimine',s.process)+'</ul></div>';
  const rv=Array.isArray(j.reviews)?j.reviews:[];
  if(rv.length){
   h+='<ul class="r-list">'+rv.map(r=>{
    const d=String(r.d||'').split('-');
    const dt=d.length===3?new Date(Date.UTC(+d[0],+d[1]-1,+d[2],12)):null;
    const when=dt?WD[dt.getUTCDay()]+' '+(+d[2])+'.'+(+d[1]):'';
    const t=r.at?new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(new Date(r.at)):'';
    const who=String(r.w||'').trim();
    const chips=[['Maitse',r.t],['Teenindus',r.s],['Tellimine',r.p]].filter(x=>x[1]!=null).map(x=>'<span class="'+tone(x[1])+'">'+x[0]+' <b>'+esc(num(x[1]))+'</b></span>').join('');
    const items=Array.isArray(r.o)?r.o.filter(Boolean):[];
    return '<li class="r-card '+tone(r.avg)+'">'+
     '<div class="r-av" aria-hidden="true">'+esc(who?who.charAt(0).toUpperCase():'★')+'</div>'+
     '<div class="r-main"><div class="r-h"><b class="r-who">'+esc(who||'Klient')+'</b>'+stars(r.avg)+'</div>'+
     '<div class="r-meta">'+esc(when+(t?' '+t:''))+(r.n?' · #'+esc(r.n):'')+'</div>'+
     (r.c?'<p class="r-c">„'+esc(r.c)+'”</p>':'')+
     (items.length?'<p class="r-o">'+esc(items.join(' · '))+'</p>':'')+
     (chips?'<div class="r-ch">'+chips+'</div>':'')+'</div>'+
     '<div class="r-score">'+esc(num(r.avg))+'</div></li>';}).join('')+'</ul>';
  }
  body.innerHTML=h;
  body.querySelectorAll('em[data-w]').forEach(e=>{e.style.width=e.dataset.w+'%';});
 }
 async function load(p){
  box=box||mount();if(!box)return;p=p||period();const my=++seq;lastAt=Date.now();
  try{const r=await fetch('api/ratings-v1861.php?period='+encodeURIComponent(p),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   const j=await r.json().catch(()=>null);if(my!==seq)return;if(!r.ok||!j||!j.ok)throw Error('ratings');render(j,p);okP=p;okAt=new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(new Date());}
  catch(_){
   // 21.0.54: the minute refresh failed: the ratings of this period stay, with the hour they were read
   if(my===seq&&box&&okP===p){let n=box.querySelector('.r-vana');if(!n){n=document.createElement('p');n.className='r-empty r-vana';box.querySelector('.r-body').prepend(n);}n.textContent='Ühendus katkes. Hinded on kell '+okAt+' seisuga.';return;}
   if(my===seq&&box)box.querySelector('.r-body').innerHTML='<p class="r-empty">Hindeid ei saanud laadida. Proovi hiljem uuesti.</p>';}
 }
 // same rhythm as the dashboard: load when Statistika is opened, then once a minute while it is open
 setInterval(()=>{
  if(!box)box=mount();if(!box)return;
  const vis=!!box.offsetParent&&!document.hidden;
  if(vis&&(!shown||Date.now()-lastAt>60000))load(period());
  shown=vis;
 },1000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == setup-mark-v1865.js == */
try{
/* Peetri Pizza v18.65 — «Uue punkti seadistus», the kitchen screen part (dashboard.php). Two small things only:
 * 1) opened from the home-screen icon → tell api/setup-v1865.php once per device ("home" tick for the owner);
 * 2) a setup is still open on this device (seadistus.php set localStorage pp1865-setup) → a small bar at the bottom
 *    «Seadistus pooleli · Jätka», which brings the cook back after logging in. It goes away when the setup is done or
 *    with ✕. Nothing else on the screen changes. No blinking. Nothing is sent to peetripizza.ee. */
(function(){
 'use strict';
 const ls={get:k=>{try{return localStorage.getItem(k);}catch(_){return null;}},set:(k,v)=>{try{localStorage.setItem(k,v);}catch(_){}},del:k=>{try{localStorage.removeItem(k);}catch(_){}}};
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const standalone=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 if(standalone&&ls.get('pp1865-home')!=='1'){
  setTimeout(()=>{
   fetch('api/setup-v1865.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify({action:'home'})})
    .then(r=>{if(r.ok)ls.set('pp1865-home','1');}).catch(()=>{});
  },4000);
 }
 const open=ls.get('pp1865-setup');
 if(!open||!/\/seadistus\.php(\?[\w=&%-]*)?$/.test(open))return;
 function bar(){
  if(document.getElementById('pp1865-bar'))return;
  const pappa=document.documentElement.classList.contains('pp-brand-pappa');
  const d=document.createElement('div');d.id='pp1865-bar';d.setAttribute('role','status');
  Object.assign(d.style,{position:'fixed',left:'12px',bottom:'12px',zIndex:'60',display:'flex',alignItems:'center',gap:'6px',padding:'6px 6px 6px 14px',
   borderRadius:'12px',background:pappa?'#8e1d17':'#0f3d2a',color:'#fff',font:'600 15px/1.2 Inter,"Segoe UI",Roboto,system-ui,sans-serif',boxShadow:'0 4px 14px rgba(0,0,0,.18)'});
  const t=document.createElement('span');t.textContent='Seadistus pooleli';
  const a=document.createElement('a');a.href='seadistus.php'+(open.split('seadistus.php')[1]||'');a.textContent='Jätka';
  Object.assign(a.style,{background:'#fff',color:pappa?'#8e1d17':'#0f3d2a',textDecoration:'none',padding:'10px 14px',borderRadius:'9px',fontWeight:'700'});
  const x=document.createElement('button');x.type='button';x.textContent='✕';x.setAttribute('aria-label','Peida');
  Object.assign(x.style,{background:'transparent',border:'0',color:'#fff',font:'inherit',padding:'10px 12px',cursor:'pointer'});
  x.addEventListener('click',()=>{ls.del('pp1865-setup');d.remove();});
  d.append(t,a,x);document.body.append(d);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bar);else bar();
})();
}catch(e){setTimeout(function(){throw e;});}
/* == print-agent-v1862.js == */
try{
/* Peetri Pizza v18.62 — print without Chrome (Windows print agent).
 * Owner: Chrome updated and restarted without --kiosk-printing, the print dialog came back.
 * Seaded → Printer → "Printimine ilma Chrome'ita": makes the one-line PowerShell command for the kitchen PC
 * (api/print-agent-v1862.php, files in print-agent/). The agent then prints every ticket of this pizzeria straight to the
 * Windows printer. While it answers, every device (also the kitchen PC page) sends tickets to it; when it is silent, the
 * old way works as before (Chrome kitchen page / print here). Nothing is sent to peetripizza.ee.
 * window.PP1862.on() = the agent answered within the last ~45 s. */
(function(){
 'use strict';
 if(window.PP1862)return;
 const $=id=>document.getElementById(id);
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const base=()=>new URL('./',document.baseURI).href;
 let info=null,checked=0,installed=null,busy=false;const born=Date.now();

 async function check(){
  try{
   const r=await fetch('api/print-queue-v1822.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   const j=await r.json();if(j&&j.ok){info=j;checked=Date.now();}
  }catch(_){/* keep the last answer */}
  paint();
 }
 function on(){
  if(!info||typeof info.agent_seen_ago!=='number')return false;
  return info.agent_seen_ago+(Date.now()-checked)/1000<=45;
 }
 // v19.6.1 owner 15.12 «чеки не печатает» (Prindi on the tablet): a tablet that slept has an old answer, on() says "no agent"
 // and the ticket went to the Chrome print window of the tablet = nothing printed. recent() = the agent answered in the
 // last 15 min; fresh() asks the server again right now (at most 4 s) before deciding.
 function recent(){
  if(!info||typeof info.agent_seen_ago!=='number')return false;
  return info.agent_seen_ago+(Date.now()-checked)/1000<=900;
 }
 async function fresh(){
  if(on())return true;
  await Promise.race([check(),new Promise(r=>setTimeout(r,4000))]);
  return on()||recent();
 }
 async function post(action){
  const r=await fetch('api/print-agent-v1862.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify({action})});
  const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));return j;
 }
 function command(token){
  const b=base();
  return "[Net.ServicePointManager]::SecurityProtocol='Tls12'; & ([scriptblock]::Create((irm '"+b+"api/print-agent-v1862.php?file=setup'))) -Url '"+b+"' -Token '"+token+"'";
 }
 function text(){
  if(installed===false)return 'Pole paigaldatud. Tšekid prinditakse nagu enne (Chrome).';
  if(!info)return 'Kontrollin…';
  const a=info.agent_seen_ago;
  if(typeof a!=='number')return installed?'Paigaldatud, aga köögi arvuti pole veel ühendust võtnud.':'Pole paigaldatud. Tšekid prinditakse nagu enne (Chrome).';
  if(on()){
   const p=info.agent_printer?' · '+info.agent_printer:'';
   return info.agent_error?'Töötab'+p+'. Viimane viga: '+info.agent_error+' (see tšekk läks Chrome\'i kaudu).':'Töötab'+p+'. Printimisakent ei tule.';
  }
  const min=Math.round(a/60);
  return 'Ei vasta ('+(min<1?'alla minuti':min<60?min+' min':min<2880?Math.round(min/60)+' h':Math.round(min/1440)+' päeva')+'). Kas köögi arvuti on sees? Seni prindib Chrome nagu enne.';
 }
 function paint(){
  const s=$('pp1862-status');if(!s)return;
  s.textContent=text();
  s.dataset.state=on()?'on':installed===false||typeof info?.agent_seen_ago!=='number'?'off':'down';
  const off=$('pp1862-off');if(off)off.hidden=!installed;
 }
 async function install(){
  if(busy)return;
  if(installed&&!confirm('Uus käsk lülitab vana abiprogrammi välja. Jätkata?'))return;
  busy=true;
  try{
   const j=await post('create');installed=true;
   const box=$('pp1862-steps');box.hidden=false;
   $('pp1862-cmd').value=command(j.token);
   say('Käsk on valmis. Kleebi see köögi arvutis PowerShelli.');
  }catch(_){say('Ei saanud käsku teha. Proovi uuesti.');}
  finally{busy=false;paint();}
 }
 async function revoke(){
  if(busy||!confirm('Lülitada abiprogramm välja? Tšekid prinditakse jälle Chrome\'i kaudu.'))return;
  busy=true;
  try{await post('revoke');installed=false;$('pp1862-steps').hidden=true;$('pp1862-cmd').value='';say('Abiprogramm on välja lülitatud.');}
  catch(_){say('Ei saanud välja lülitada. Proovi uuesti.');}
  finally{busy=false;paint();}
 }
 async function copy(){
  const t=$('pp1862-cmd');if(!t||!t.value)return;
  try{await navigator.clipboard.writeText(t.value);say('Kopeeritud');}
  catch(_){t.focus();t.select();try{document.execCommand('copy');say('Kopeeritud');}catch(__){say('Vali tekst ja kopeeri käsitsi.');}}
 }
 function ui(){
  const box=document.querySelector('#settingsPage .pp169-print-settings');if(!box||$('pp1862-row'))return;
  const r=document.createElement('div');r.id='pp1862-row';r.className='pp1862';
  r.innerHTML='<div class="pp1862-head"><div><strong>Printimine ilma Chrome\'ita</strong><small>Köögi arvutis (Windows) prindib väike abiprogramm otse printerisse. Printimisakent ei tule. Kui see ei vasta, prindib Chrome nagu enne.</small></div>'+
   '<div class="pp1862-btns"><button type="button" class="secondary" id="pp1862-install">Paigalda arvutisse</button><button type="button" class="secondary" id="pp1862-off" hidden>Lülita välja</button></div></div>'+
   '<p id="pp1862-status" class="pp1862-status" role="status"></p>'+
   '<div id="pp1862-steps" class="pp1862-steps" hidden><ol><li>Köögi arvutis: <b>Start</b> → kirjuta <b>PowerShell</b> → Enter.</li><li>Kleebi see käsk ja vajuta Enter (oota „VALMIS”).</li><li>Siin: vajuta kaardil <b>Prindi</b> või tee testprint.</li></ol>'+
   '<textarea id="pp1862-cmd" readonly rows="4" spellcheck="false" aria-label="Paigalduskäsk"></textarea><button type="button" class="secondary" id="pp1862-copy">Kopeeri käsk</button>'+
   '<small>Käsk on salajane nagu parool: ära saada seda kellelegi. Uus käsk lülitab vana välja.</small></div>';
  const st=$('pp1822-status');st?st.after(r):box.prepend(r);
  $('pp1862-install').addEventListener('click',install);
  $('pp1862-off').addEventListener('click',revoke);
  $('pp1862-copy').addEventListener('click',copy);
  post('status').then(j=>{installed=!!j.installed;paint();}).catch(()=>{});
  paint();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ui,{once:true});else ui();
 check(); // v18.65: at once, so the kitchen page knows about the agent before it prints anything
 setInterval(()=>{ui();check();},30000); // v18.65: also when the tab is in the background (kitchen PC)
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
 // ready: the agent state is known (or 10 s passed without an answer → old way)
 window.PP1862={on,recent,fresh,check,ready:()=>checked>0||Date.now()-born>10000,state:()=>({info,installed})};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == settings-v1889.js == */
try{
/* Peetri Pizza v18.89 — Seaded in order (owner 14.12: «настройки тоже организуй, тумблеры и текст выровняй, звук там спрятан в Lisaks»).
 * Screen only. Same inputs, same ids, same saving: nothing is removed, the old handlers still do the work.
 *  - Heli: the "Lisaks" fold (ui-v1828) stays in the page but is always open, its title is a plain heading «Muud helid».
 *  - The extra sound checkboxes become switch rows: title + one short line left, switch right.
 */
(function(){
 'use strict';
 if(window.PP1889S)return;
 const ROWS={
  'pp145-urgent-enabled':['Kiire tellimuse heli','Eraldi signaal, kui tellimus muutub kiireks.'],
  'pp145-repeat-enabled':['Korda heli','1 ja 2 min pärast, iga kord vaiksemalt.'], // 19.68: was every 30 s
  'pp19680-tap':['Klõps nupu vajutamisel','Vaikne heli: Võta vastu, Valmis, Üle antud.'], // 19.68
  'pp154-offline-alert':['Ühenduse katkemise heli','Üks kord, kui internet või LIVE kaob.']
 };
 function row(id,t){
  const inp=document.getElementById(id),lab=inp&&inp.closest('label');if(!lab)return;
  if(lab.classList.contains('pp1889-row'))return;
  lab.classList.add('pp1889-row');
  for(const n of [...lab.childNodes])if(n!==inp)n.remove();
  const txt=document.createElement('span');txt.className='pp1889-txt';
  txt.innerHTML='<strong></strong><small></small>';
  txt.firstChild.textContent=t[0];txt.lastChild.textContent=t[1];
  lab.insertBefore(txt,inp);
  inp.classList.add('pp1889-switch');
 }
 let busy=false;
 function apply(){
  if(busy)return;busy=true;
  try{
   const more=document.querySelector('#settingsPage details.pp1828-more');
   if(more){
    if(!more.open)more.open=true;
    const s=more.querySelector(':scope>summary');if(s&&s.textContent!=='Muud helid')s.textContent='Muud helid';
    if(!more.dataset.pp1889){more.dataset.pp1889='1';more.addEventListener('toggle',()=>{if(!more.open)more.open=true;});
     s&&s.addEventListener('click',e=>e.preventDefault());}
   }
   for(const id in ROWS)row(id,ROWS[id]);
  }catch(_){}
  finally{setTimeout(()=>{busy=false},0);}
 }
 function start(){
  const p=document.querySelector('#settingsPage>.panel');if(!p){setTimeout(start,500);return;}
  apply();let t=0;
  new MutationObserver(()=>{if(busy)return;clearTimeout(t);t=setTimeout(apply,200);}).observe(p,{childList:true,subtree:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1889S={apply};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == valmis-v1868.js == */
try{
/* Peetri Pizza 18.68 — owner 09.12: «там где заказы готовые — все заказы за месяц, а те которые ещё не отдали
 * клиенту или курьеру оставляй в делающихся».
 *  1) Ready orders that are NOT handed over yet stay in the «Valmistamisel» column (yellow frame), under the cooking ones.
 *     The existing #pp1711-pickup block (ops-v1711: copies of ready cards, Üle antud forwards to the real card) is only moved there.
 *  2) The Valmis block lists orders handed over («Üle antud») for the last 31 days: today open, older days folded,
 *     one short row per order. Kept on our server (api/handed-v1868.php), because peetripizza.ee returns only ~65 latest orders.
 * Nothing is sent to peetripizza.ee. No sound, no animation.
 */
(function(){
 'use strict';
 if(window.pp1868Valmis)return;window.pp1868Valmis=true;
 const $=id=>document.getElementById(id);
 const esc=s=>String(s==null?'':s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const live=()=>document.body.classList.contains('live-active');
 const scope=()=>live()?'live':'demo';
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const dayFmt=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'});
 const dayOf=t=>{const d=new Date(t);return isNaN(d)?'':dayFmt.format(d);};
 const hm=t=>{const d=new Date(t);return isNaN(d)?'':d.toLocaleTimeString('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'});};
 const money=n=>(Number(n)||0).toFixed(2).replace('.',',')+' €';
 const WD=['P','E','T','K','N','R','L'];
 function dayTitle(d){
  const today=dayOf(Date.now()),yest=dayOf(Date.now()-86400000);
  if(d===today)return 'Täna';if(d===yest)return 'Eile';
  const [y,m,dd]=d.split('-').map(Number);const w=new Date(Date.UTC(y,m-1,dd,12)).getUTCDay();
  return WD[w]+' '+String(dd).padStart(2,'0')+'.'+String(m).padStart(2,'0');
 }

 /* ---------- 1: waiting ready cards into the work column ---------- */
 let placing=false;
 function placeWaiting(){
  const box=$('pp1711-pickup'),work=$('activeOrders');if(!box||!work)return;
  // 18.76 owner 12.12: a ready card waited for Üle antud at the top of the Valmis block (under the columns).
  // 19.15 owner 17.12: «первый столбец новые заказы, второй готовящиеся и ждущие отдачи, как только нажали отдали — уходит в 3 столбик».
  // Ready cards wait again in the Valmistamisel column, under the cooking ones (yellow frame, as in 18.68); handed-over → column 3.
  if(box.previousElementSibling!==work)work.after(box);
  box.classList.remove('pp1876-in-valmis');
  if(!box.classList.contains('pp1868-in-work')){box.classList.add('pp1868-in-work');new MutationObserver(()=>{if(!placing)queueMicrotask(placeWaiting);}).observe(box,{childList:true,attributes:true,subtree:true,attributeFilter:['data-pp18581-handed']});}
  placing=true;queueMicrotask(()=>{placing=false;});
  const waiting=[...box.querySelectorAll(':scope > .pp1711-copy')].filter(c=>!c.dataset.pp18581Handed).length;
  const col=work.closest('.ordercol');col?.classList.toggle('pp1868-has-ready',waiting>0&&!box.classList.contains('pp1876-in-valmis'));
  box.dataset.pp1868Waiting=String(waiting);
  // 18.76: the «+ N valmis» badge at Valmistamisel is gone (those cards are no longer in that column)
  $('activeCount')?.parentElement?.querySelector('.pp1868-ready-n')?.remove();
 }

 /* ---------- 2: month of handed-over orders ---------- */
 let pickup={},orders=new Map(),archived=new Set(),daysList={live:[],demo:[]},dayCache=new Map(),ready=false,busy=false;
 const open=new Set();
 window.addEventListener('pp155:pickup-state',e=>{pickup=e.detail?.records||{};schedule();archive();});
 window.addEventListener('pp145:orders',()=>{refreshOrders();schedule();archive();});
 function refreshOrders(){try{if(typeof shownOrders==='function'){orders=new Map(shownOrders().map(o=>[String(o.id),o]));}}catch(_){}}
 const iso=v=>{const n=Number(v);return n>0?new Date(n).toISOString():null;};
 function snapshot(o){return {number:o.number,customerName:o.customerName,items:(o.items||[]).map(x=>[String(x[0]),Number(x[1])||1]),amount:Number(o.amount)||0,
  serving:o.serving,dineIn:!!o.dineIn,payment:o.payment,created_at:iso(o.created),ready_at:iso(o.completed),rating:o.rating&&typeof o.rating==='object'?o.rating:null,
  note:(()=>{const v=o.note??o.notes??o.comment??o.customerNote??'';return typeof v==='string'?v.trim().slice(0,1000):'';})()};} // v19.81: the customer's note
 function rowFromOrder(key,o,handed){const s=snapshot(o);return {key,number:s.number,name:s.customerName,items:s.items,amount:s.amount,
  serving:s.serving==='delivery'?'delivery':(s.dineIn?'dinein':'takeaway'),payment:s.payment,created_at:s.created_at,ready_at:s.ready_at,handed_at:handed,rating:s.rating,note:s.note};}

 async function getJSON(q){const r=await fetch('api/handed-v1868.php?'+q,{credentials:'same-origin',cache:'no-store'});const j=await r.json().catch(()=>({}));if(!r.ok||!j.ok)throw new Error(j.error||'HTTP '+r.status);return j;}
 async function post(body){const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});
  const j=await r.json().catch(()=>({}));if(!r.ok||!j.ok)throw new Error(j.error||'HTTP '+r.status);return j;}
 async function loadDays(){try{const j=await getJSON('days=1');daysList={live:j.days?.live||[],demo:j.days?.demo||[]};}catch(_){}}
 async function loadDay(d,force){
  if(!force&&dayCache.has(d))return dayCache.get(d);
  const j=await getJSON('day='+encodeURIComponent(d));const rows=Array.isArray(j.orders)?j.orders:[];
  dayCache.set(d,rows);rows.forEach(r=>archived.add(r.key));return rows;
 }
 async function init(){
  await loadDays();
  const t=dayOf(Date.now()),y=dayOf(Date.now()-86400000);
  try{await loadDay(t,true);await loadDay(y,true);}catch(_){}
  ready=true;refreshOrders();archive();schedule();
 }
 // Every handed-over order this tablet still has data for goes to our server once (other tablets do the same; the server merges).
 async function archive(){
  if(!ready||busy)return;busy=true;
  try{
   let n=0;
   for(const [key,rec] of Object.entries(pickup)){
    if(n>=12)break;
    const [sc,id]=key.split(':');if(sc!==scope()||!id)continue;
    const h=rec&&rec.handed_at;
    if(h&&!archived.has(key)){const o=orders.get(id);if(!o)continue;const d=dayOf(Date.parse(h));if(!d)continue;
     try{const j=await post({key,handed_at:h,order:snapshot(o)});archived.add(key);n++;
      const cached=dayCache.get(d);if(cached&&!cached.some(r=>r.key===key))cached.unshift(rowFromOrder(key,o,h));
      if(j.known)continue; // 21.0.40: it is in the count of that day already (after every reload the older days grew by the same orders)
      const list=daysList[sc]||(daysList[sc]=[]);let row=list.find(x=>x.date===d);if(!row){row={date:d,count:0,sum:0};list.push(row);list.sort((a,b)=>a.date<b.date?1:-1);}
      row.count++;row.sum=Math.round((row.sum+(Number(o.amount)||0))*100)/100;
     }catch(_){break;}}
    else if(!h&&rec&&archived.has(key)){ // Üle antud was undone
     try{await post({key,remove:true});archived.delete(key);for(const rows of dayCache.values()){const i=rows.findIndex(r=>r.key===key);if(i>=0)rows.splice(i,1);}n++;}catch(_){break;}}
   }
  }finally{busy=false;}
  schedule();
 }

 // Today = what the server has + what this tablet sees right now (so a fresh Üle antud shows at once).
 function todayRows(){
  const t=dayOf(Date.now()),map=new Map();
  for(const r of dayCache.get(t)||[])if(String(r.key).startsWith(scope()+':'))map.set(r.key,r);
  for(const [key,rec] of Object.entries(pickup)){
   const [sc,id]=key.split(':');if(sc!==scope())continue;const h=rec&&rec.handed_at;
   if(!h){map.delete(key);continue;}
   if(dayOf(Date.parse(h))!==t)continue;const o=orders.get(id);if(o)map.set(key,rowFromOrder(key,o,h));
  }
  return [...map.values()].sort((a,b)=>Date.parse(b.handed_at)-Date.parse(a.handed_at));
 }
 function stars(r){if(!r||typeof r!=='object')return '';const v=['taste','service','process'].map(k=>Number(r[k])).filter(x=>x>=1&&x<=5);if(!v.length)return '';
  return '<span class="pp1868-star">★ '+(v.reduce((a,b)=>a+b,0)/v.length).toFixed(1).replace('.',',')+'</span>';}
 // 18.70 owner 11.12: «Карточки уже готовых заказов можно сделать побольше и по информативнее?»
 // One bigger card per handed-over order: every product on its own line with the code chip and the changes
 // (+ X / + 2x X green, − sibul red, Juustuäär / Kaste yellow), KAASA/KULLER/KOHAPEAL, how it was paid,
 // and when it came in / was ready / was handed over. No lateness (removed everywhere in 18.69), no animation.
 function payLabel(p){const v=String(p||'').trim().toLowerCase();if(!v||v==='—'||v==='-')return '';
  if(/online|paid|makstud|stripe|montonio|bank|link|prepaid|internet/.test(v))return 'MAKSTUD';
  if(/cash|sula/.test(v))return 'SULARAHA';if(/card|kaart|terminal/.test(v))return 'KAART';return v.toUpperCase().slice(0,14);}
 function itemParts(raw){
  const s=String(raw||'');
  try{if(typeof pp178Parse==='function'){const p=pp178Parse(s);
   const chips=[],dips=[];
   for(const x of p.extras||[])(DIP.test(x)?dips:chips).push(DIP.test(x)?x:['plus','+ '+x]); // 18.72: an old row's dip goes to KASTMED
   for(const [t,k] of p.mods||[]){const m=String(t).match(/^Ilma\s*:\s*(.+)$/i);
    if(m)m[1].split(',').map(v=>v.trim()).filter(Boolean).forEach(v=>chips.push(['minus','− '+v.toLowerCase()]));
    else if(/^ILMA JUUSTUTA$/i.test(t))chips.push(['minus','− juust']);
    else chips.push([String(k).includes('info')?'info':'mod',String(t)]);}
   chips.sort((a,b)=>({plus:0,minus:1,mod:2,info:3}[a[0]]-{plus:0,minus:1,mod:2,info:3}[b[0]])); // 19.66 owner 20.12: + first, then −
   const f=!p.code&&typeof pp1876Food==='function'?pp1876Food(s):null; // v18.76: RULL / TASKU / PASTA chip like a pizza code
   if(f)return {code:f.code,title:f.title,name:f.name,chips:[],dips:[],food:true};
   return {code:p.gf&&p.code?'GV':(p.code||''),title:p.codeTitle||'',name:p.name||s,chips,dips};}}catch(_){}
  return {code:'',title:'',name:s.replace(/\s+—.*$/,'').trim(),chips:[],dips:[]};
 }
 // 18.82 owner 13.12: «Иконки сделай в valmis как в valmistamisel» — the same line icons as the cards in work
 // (bag / car / fork from ops-v1725, dip bowl / cup from ops-v1746) instead of 🛍 🚗 🍽 emoji.
 const SV='<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">';
 const ICO={bag:SV+'<path d="M5 8h14l-1 13H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
  car:SV+'<path d="M4 16v-5l2-5h12l2 5v5"/><path d="M3 16h18M5 11h14"/><circle cx="7.5" cy="16.5" r="1.8"/><circle cx="16.5" cy="16.5" r="1.8"/></svg>',
  dine:SV+'<path d="M7 3v18M5 3v5a2 2 0 0 0 4 0V3"/><path d="M17 21V3c-2 1-3 4-3 8h3"/></svg>',
  dip:SV+'<path d="M3 11h18a9 9 0 0 1-18 0z"/><path d="M8 7c0-1.5 1.5-1.5 1.5-3M13 7c0-1.5 1.5-1.5 1.5-3"/></svg>',
  cup:SV+'<path d="M6 7h12l-1.4 13.2a1 1 0 0 1-1 .8H8.4a1 1 0 0 1-1-.8z"/><path d="M5 7h14"/><path d="M12 7l2-4h3"/></svg>'};
 function itemHtml([n,q],kind){
  const it=itemParts(n),qty=Math.max(1,Number(q)||1);it.kind=kind||'';
  return '<div class="pp1870-item'+(it.kind?' pp1872-'+it.kind:'')+(qty>1?' pp1870-multi':'')+'">'
   +(it.kind==='sauce'||it.kind==='drink'?'<i class="pp1882-ic">'+ICO[it.kind==='sauce'?'dip':'cup']+'</i>':'')
   +'<b class="pp1870-qty">'+qty+'×</b>'
   +(it.code?'<span class="pp1870-code'+(it.food?' pp1876-vcode':'')+(String(it.code).length>3?' pp19220-long':'')+'" title="'+esc(it.title)+'">'+esc(it.code)+'</span>':'')
   +'<span class="pp1870-name">'+esc(it.name)+'</span>'
   // 18.88 owner 14.12: «текст выровняй» — the changes sit on their own line, indented under the product name
   +(it.chips.length?'<span class="pp1888-mods">'+it.chips.map(([k,t])=>'<em class="pp1870-chip pp1870-'+k+'">'+esc(t)+'</em>').join('')+'</span>':'')+'</div>';
 }
 // 18.72 owner 12.12: «дип соуса и напитки сделай отдельной строкой, чтобы не путались с начинками».
 // Pizzas (and kebab etc.) first; then KASTMED (dips) and JOOGID (drinks), each under its own label, like the active card.
 const DIP=/dip/i;
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i;
 const DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|jook|\d+[.,]\d+\s*l\b/i;
 function groupsHtml(items){
  const main=[],dips=new Map(),drinks=[];
  for(const [n,q] of items){
   const it=itemParts(n),qty=Math.max(1,Number(q)||1);
   if(it.code){main.push([n,q]);for(const d of it.dips||[]){const m=String(d).match(/^(\d+)x\s+(.+)$/i);const k=m?m[2]:d;dips.set(k,(dips.get(k)||0)+(m?Number(m[1]):1)*qty);}continue;}
   if(SAUCE.test(it.name))dips.set(it.name,(dips.get(it.name)||0)+qty);
   else if(DRINK.test(it.name))drinks.push([n,q]);
   else main.push([n,q]);
  }
  let h=main.map(itemHtml).join('');
  if(dips.size)h+='<div class="pp1872-grp pp1872-grp-sauce">KASTMED</div>'+[...dips].map(([k,q])=>itemHtml([k,q],'sauce')).join('');
  if(drinks.length)h+='<div class="pp1872-grp pp1872-grp-drink">JOOGID</div>'+drinks.map(x=>itemHtml(x,'drink')).join('');
  return h;
 }
 // 19.78 owner 23.12 (photo of Kolde): «Сделаем карточки уже отданных одинаковыми как на всех».
 // A handed-over order is drawn by the same card() as the cards in work, so the name, the size chip, the cheese swap,
 // «+ X» / «− X», Pool ja pool, KASTMED/JOOGID and the sum look exactly the same. It is only a picture: no data-order-id
 // (like the ready copies of ops-v1711), no timer, no buttons; the foot shows Saabus / Valmis / Üle antud instead.
 function cardHtml(r){
  if(typeof card!=='function')return '';
  const items=window.PPOrderInfo?.order?window.PPOrderInfo.order(r.items):(Array.isArray(r.items)?r.items:[]); // v21.0: the biggest quantity on top
  const t=v=>{const n=Date.parse(v);return isNaN(n)?0:n;};
  const created=t(r.created_at)||t(r.handed_at),done=t(r.ready_at)||t(r.handed_at);
  const o={id:'pp19780',number:r.number,status:'active',customerName:r.name||'',customerPhone:'',items,amount:Number(r.amount)||0,
   serving:r.serving==='delivery'?'delivery':'takeaway',dineIn:r.serving==='dinein',payment:r.payment,created,completed:done,minutes:20,note:typeof r.note==='string'?r.note:''}; // v19.81 owner 23.12: «сообщение тоже пиши»
  let h;try{h=card(o);}catch(_){return '';}
  const tpl=document.createElement('template');tpl.innerHTML=h.trim();const a=tpl.content.firstElementChild;if(!a)return '';
  a.removeAttribute('data-order-id');a.classList.remove('urgent','urgency-soon','urgency-late','pp118-new');a.classList.add('pp19780-handed');
  a.dataset.pp1728='1';try{window.PP1728?.build?.(a,o);}catch(_){} // the same «Lisaks», size counter and pay chip as in work
  a.querySelector('.prep-meter')?.remove();a.querySelector('.pp118-order-time')?.remove();a.querySelectorAll('.pp177-boxes').forEach(x=>x.remove());
  a.querySelectorAll('button,[data-action],[data-kitchen-action]').forEach(x=>x.remove());
  const foot=a.querySelector('.cardfoot'),pay=a.querySelector('.pp117-identity-line .pp1728-pay');
  if(foot){if(pay)foot.append(pay); // card-v1834 puts it under the sum, as on the cards in work
   const times=[['Saabus',r.created_at],['Valmis',r.ready_at]].map(([k,v])=>[k,v?hm(v):'']).filter(([,v])=>v);
   foot.insertAdjacentHTML('beforeend','<span class="pp19780-times">'+times.map(([k,v])=>'<span><small>'+k+'</small><b>'+esc(v)+'</b></span>').join('')+'</span>');}
  const st=stars(r.rating);if(st)a.querySelector('.pp117-identity-line')?.insertAdjacentHTML('beforeend',st);
  // where the card in work has its JÄÄNUD box: the same grey box with the time it was handed over
  a.querySelector('.cardtop')?.insertAdjacentHTML('beforeend','<div class="pp19780-handed-at"><small>ÜLE ANTUD</small><b>'+esc(hm(r.handed_at))+'</b></div>');
  return '<li class="pp19780-li">'+a.outerHTML+'</li>';
 }
 function rowHtml(r){
  const c=cardHtml(r);if(c)return c;
  const items=window.PPOrderInfo?.order?window.PPOrderInfo.order(r.items):(Array.isArray(r.items)?r.items:[]); // v21.0: the biggest quantity on top
  const sv=r.serving==='delivery'?'car':r.serving==='dinein'?'dine':'bag';
  const tag=ICO[sv]+'<span>'+(sv==='car'?'KULLERIGA':sv==='dine'?'KOHAPEAL':'KAASA')+'</span>';
  const pay=payLabel(r.payment),n=items.reduce((a,[,q])=>a+Math.max(1,Number(q)||1),0);
  const times=[['Saabus',r.created_at],['Valmis',r.ready_at],['Üle antud',r.handed_at]].map(([k,t])=>[k,t?hm(t):'']).filter(([,t])=>t);
  return '<li class="pp1868-row pp1870-card pp1870-'+(r.serving==='delivery'?'delivery':r.serving==='dinein'?'dinein':'takeaway')+'">'
   // 18.88 owner 14.12: «Организуй текст чтобы понятно было, текст выровняй». Head: time + KAASA/KULLERIGA on the left,
   // sum + how paid on the right, name #number (★) on its own line. Foot: four even columns, label over value.
   +'<div class="pp1870-top pp1888-top"><span class="pp1868-time">'+esc(hm(r.handed_at))+'</span>'
   +'<span class="pp1868-tag pp1882-'+sv+'">'+tag+'</span>'
   +'<span class="pp1868-sum">'+money(r.amount)+(pay?'<small>'+esc(pay)+'</small>':'')+'</span>'
   +'<span class="pp1868-who"><b>'+esc(r.name||'Nimi puudub')+'</b> <i>#'+esc(r.number)+'</i>'+stars(r.rating)+'</span></div>'
   +'<div class="pp1870-items">'+(items.length?groupsHtml(items):'<div class="pp1870-item"><span class="pp1870-name">—</span></div>')+'</div>'
   +'<div class="pp1870-foot pp1888-foot">'+times.map(([k,t])=>'<span><small>'+k+'</small> <b>'+esc(t)+'</b></span>').join('')
   +'<span class="pp1870-count"><small>Kokku</small> <b>'+n+' toodet</b></span></div>'
   +'</li>';
 }
 // 19.16 owner 17.12 «как было колонки, но переданные заказы — в 3 колонку»: two columns as before;
 // the handed-over list stays the block under them (#pp157-ready-section), ready-but-not-handed wait in Valmistamisel.
 function ensureBox(){
  let box=$('pp1868-month');const host=$('pp157-ready-section');if(!host)return null;
  if(!box){box=document.createElement('section');box.id='pp1868-month';box.className='pp1868-month';box.setAttribute('aria-label','Üle antud tellimused, 31 päeva');
   box.addEventListener('toggle',onToggle,true);}
  if(box.parentElement!==host)host.prepend(box);
  host.classList.add('pp1868-host');
  return box;
 }
 async function onToggle(e){
  const det=e.target;if(!det.matches?.('details[data-day]'))return;const d=det.dataset.day;
  if(!det.open){open.delete(d);return;}open.add(d);
  const ul=det.querySelector('ul');if(!dayCache.has(d))ul.innerHTML='<li class="pp1868-wait">Laadin…</li>';
  try{const rows=(await loadDay(d)).filter(r=>String(r.key).startsWith(scope()+':'));ul.innerHTML=rows.length?rows.map(rowHtml).join(''):'<li class="pp1868-wait">Tellimusi pole.</li>';}
  catch(_){ul.innerHTML='<li class="pp1868-wait">Ei saanud laadida. Proovi hiljem uuesti.</li>';}
 }
 let queued=false,lastHtml='';
 function schedule(){if(queued)return;queued=true;requestAnimationFrame(render);}
 function render(){
  queued=false;placeWaiting();const box=ensureBox();if(!box)return;
  const t=dayOf(Date.now()),rows=todayRows(),sum=rows.reduce((s,r)=>s+(Number(r.amount)||0),0);
  const older=(daysList[scope()]||[]).filter(x=>x.date!==t);
  let html='<header class="pp1868-head"><strong>Valmis · üle antud</strong><small>viimased 31 päeva</small></header>';
  html+='<div class="pp1868-day pp1868-today"><div class="pp1868-dayhead"><b>Täna</b><span>'+rows.length+(rows.length===1?' tellimus · ':' tellimust · ')+money(sum)+'</span></div>'
   +(rows.length?'<ul>'+rows.map(rowHtml).join('')+'</ul>':'<p class="pp1868-wait">Täna pole veel midagi üle antud.</p>')+'</div>';
  for(const day of older){
   const d=day.date,o=open.has(d);const cached=dayCache.get(d);
   const inner=o&&cached?cached.filter(r=>String(r.key).startsWith(scope()+':')).map(rowHtml).join(''):'';
   html+='<details class="pp1868-day" data-day="'+esc(d)+'"'+(o?' open':'')+'><summary class="pp1868-dayhead"><b>'+esc(dayTitle(d))+'</b><span>'+day.count+(day.count===1?' tellimus · ':' tellimust · ')+money(day.sum)+'</span></summary><ul>'+inner+'</ul></details>';
  }
  if(html===lastHtml)return;lastHtml=html;
  // keep scroll and open days; no animation
  box.innerHTML=html;
 }

 // waiting cards must be moved as soon as ops-v1711 (re)builds them
 const mo=new MutationObserver(()=>{const b=$('pp1711-pickup');if(b&&!b.classList.contains('pp1868-in-work'))placeWaiting();});
 mo.observe(document.body,{childList:true,subtree:true});
 setInterval(()=>{if(!document.hidden){placeWaiting();refreshOrders();schedule();archive();}},5000);
 setInterval(()=>{if(!document.hidden){loadDays().then(schedule);const t=dayOf(Date.now());loadDay(t,true).then(schedule).catch(()=>{});}},10*60000);
 let lastDay=dayOf(Date.now());setInterval(()=>{const d=dayOf(Date.now());if(d!==lastDay){lastDay=d;loadDays().then(schedule);}},60000);
 window.addEventListener('pp150:live-synced',()=>{placeWaiting();schedule();});
 window.addEventListener('pp150:live-stopped',()=>{lastHtml='';schedule();});
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>{placeWaiting();init();});else{placeWaiting();init();}
 window.PP1868Valmis={version:'19.16.0',render:()=>{lastHtml='';schedule();}};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == handed-site-v1876.js == */
try{
/* Peetri Pizza 18.76 — owner 12.12: «с утра висят заказы, а их уже отдали … нажимали наверно в официальном приложении».
 * An order handed over in the official Peetri panel comes back from peetripizza.ee as completed / picked_up / delivered
 * (api/live-normalize-v150.php → siteHanded). Such an order is marked «Üle antud» on our server once (api/pickup.php,
 * source "site"), so it leaves «Valmis · ootab üleandmist» on every device and lands in «Valmis · üle antud».
 * 18.77: also a ready order from an earlier day (source "old"). Only when the order has no pickup record yet (a «Tühista» done here is respected).
 * Nothing is sent to peetripizza.ee (launch-v1833 skips source "site"). No sound, no animation. */
(function(){
 'use strict';
 if(window.PP1876Site)return;window.PP1876Site=true;
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const ID=/^live-[a-f0-9]{24}$/;
 const dayFmt=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'});
 let records=null,connected=false;const tried=new Set();let busy=false;
 window.addEventListener('pp155:pickup-state',e=>{records=e.detail?.records||null;connected=!!e.detail?.connected;});
 async function run(){
  if(busy||!connected||!records||document.hidden||!document.body.classList.contains('live-active'))return;
  let list=[];try{list=typeof shownOrders==='function'?shownOrders():[];}catch(_){return;}
  // v18.77 owner 12.12 (photo: yesterday's 261211-4/-5 still waiting): no 12 h limit for site-handed orders, and a ready
  // order from an earlier day (Tallinn) counts as handed over too — nobody waits for a pizza overnight.
  const today=dayFmt.format(new Date());
  const oldDay=o=>{const t=Number(o.completed)>0?Number(o.completed):Number(o.created);return t>0&&dayFmt.format(new Date(t))<today&&Date.now()-t>3*3600000;}; // v18.78: and at least 3 h ago (an order ready at 23:58 is not «yesterday's» at 00:30)
  const due=list.filter(o=>o&&ID.test(String(o.id))&&!records['live:'+o.id]&&!tried.has(String(o.id))
   &&(o.siteHanded===true||(o.status==='done'&&oldDay(o)))).slice(0,20);
  if(!due.length)return;
  busy=true;
  try{
   for(const o of due){
    tried.add(String(o.id));
    const ready=Number(o.completed)>0?new Date(Number(o.completed)).toISOString():null;
    try{const r=await fetch('api/pickup.php',{method:'POST',credentials:'same-origin',cache:'no-store',
     headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':csrf},
     body:JSON.stringify({key:'live:'+o.id,action:'handed',expected_revision:0,ready_at:ready,source:o.siteHanded===true?'site':'old'})});if(r.status>=500||r.status===401||r.status===403)throw Error('server');}catch(_){tried.delete(String(o.id));break;} // 20.16: not saved → again next round (it waited until a reload)
   }
  }finally{busy=false;}
  document.getElementById('pp154-pickup-refresh')?.click(); // pickup-v155 re-reads the records at once (its own refresh button, hidden)
 }
 setInterval(run,5000);
 window.addEventListener('pp150:live-synced',()=>setTimeout(run,800));
})();
}catch(e){setTimeout(function(){throw e;});}
/* == kitchen-msg-v1881.js == */
try{
/* Peetri Pizza v18.81 — Robinsoni OS → kitchen: the owner's Teadaanne and Ülesanded as one quiet strip at the top
   of the order screen, in the page flow like «Seadista see töökoht» (covers no order button). «Selge» hides the notice for this pizzeria, «Tehtud» marks a task done,
   «Hiljem» hides the card on this tablet for 2 hours. Checks every 2 minutes. No sound, no blinking. */
(()=>{'use strict';
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const API='api/owner-msg-v1881.php',LATER='pp1881-later';
 let box=null,data=null;
 const el=(t,c,txt)=>{const e=document.createElement(t);if(c)e.className=c;if(txt!=null)e.textContent=txt;return e;};
 const fmtDue=d=>{if(!d)return '';const x=new Date(d+'T12:00:00');if(isNaN(x))return '';return ' · '+['P','E','T','K','N','R','L'][x.getDay()]+' '+x.getDate()+'.'+(x.getMonth()+1);};
 async function post(body){try{const r=await fetch(API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});return r.ok;}catch(_){return false;}}
 // 21.0.41: «Hiljem» hides what was on the card, not what the owner writes after that
 const ids=()=>data?[data.notice?.id,...(data.tasks||[]).map(t=>t.id)].filter(Boolean):[];
 const fail=()=>window.PP2140?.tell('Ei salvestunud. Kontrolli internetti ja vajuta uuesti.');
 function paint(){
  let later=0,seen=[];try{later=+(localStorage.getItem(LATER)||0);seen=JSON.parse(localStorage.getItem(LATER+'-ids')||'[]');}catch(_){}
  if(later&&ids().some(i=>!seen.includes(i)))later=0;
  const has=data&&(data.notice||(data.tasks&&data.tasks.length));
  if(!has||Date.now()<later){if(box){box.remove();box=null;}return;}
  if(!box){box=el('aside','pp1881-msg');box.setAttribute('role','status');box.setAttribute('aria-label','Teade omanikult');
   const main=document.querySelector('.shell > main');if(main)main.prepend(box);else{box.classList.add('float');document.body.appendChild(box);}}
  box.replaceChildren();
  const head=el('div','h');head.append(el('b',null,'Omanikult'));
  const later2=el('button','later','Hiljem');later2.type='button';later2.addEventListener('click',()=>{try{localStorage.setItem(LATER,String(Date.now()+2*3600e3));localStorage.setItem(LATER+'-ids',JSON.stringify(ids()));}catch(_){}paint();});
  head.append(later2);box.append(head);
  if(data.notice){const n=el('div','n');n.append(el('p',null,data.notice.t));const b=el('button','ok','Selge');b.type='button';
   b.addEventListener('click',async()=>{b.disabled=true;if(await post({action:'seen',id:data.notice.id})){data.notice=null;paint();}else{b.disabled=false;fail();}});n.append(b);box.append(n);}
  for(const t of (data.tasks||[]).slice(0,4)){const r=el('div','t');const p=el('p');p.append(el('span','k','Ülesanne'),document.createTextNode(' '+t.t+fmtDue(t.due)));r.append(p);
   const b=el('button','ok','Tehtud');b.type='button';
   b.addEventListener('click',async()=>{b.disabled=true;if(await post({action:'done',id:t.id})){data.tasks=data.tasks.filter(x=>x.id!==t.id);paint();}else{b.disabled=false;fail();}});r.append(b);box.append(r);}
  const more=(data.tasks||[]).length-4;if(more>0)box.append(el('p','more','Veel '+more+(more===1?' ülesanne':' ülesannet')+'. Näed, kui märgid ülemised tehtuks.'));
 }
 async function load(){if(document.hidden)return;try{const r=await fetch(API,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});if(!r.ok)return;const j=await r.json();if(j&&j.ok){data=j;paint();}}catch(_){}}
 setTimeout(load,4000);setInterval(load,120000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == site-v1884.js == */
try{
/* Peetri Pizza v18.84 — three things the kitchen now does for peetripizza.ee (owner 13.12, «Сайт» pack 1–3).
 * 1. Ooteaeg AUTO: the kitchen picks Ooteaeg from the pizzas in work (new + in work, pre-orders only from their start).
 *    Goes up after 1 minute, down only after 5 calm minutes. Choosing a value by hand (tiles, − / +) turns AUTO off.
 *    Saved per pizzeria in api/wait-time.php, so every device of the pizzeria shows the same; it reaches the site
 *    through the existing «Ooteaeg kodulehele» switch.
 * 2. Pitseeria kodulehel: in the Ooteaeg window the pizzeria's state on the site (open / KINNI). Since 19.24 read only:
 *    the owner opens / closes from Robinsoni OS (owner 17.12: workers closed the pizzeria and sat idle). api/site-control-v1884.php, switch 'pause' in Omaniku keskus. While closed: a red chip in the header.
 * 3. Otsas kodulehele: «Otsas» / «Saadaval» on a topping, dip or drink in Tooted also changes the site (switch 'otsas').
 * Clicks are caught on window in capture (live-status-v155 stops document-capture clicks). No blinking. */
(function(){
 'use strict';
 if(window.PP1884)return;
 const $=id=>document.getElementById(id);
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const say=t=>{try{window.toast?toast(t):null}catch(_){}};
 const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 async function post(url,body){
  const r=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify(body)});
  let j=null;try{j=await r.json()}catch(_){}
  return {ok:r.ok&&!!(j&&j.ok),status:r.status,j:j||{}};
 }
 const ERR={switch_off:'Robinsoni OS-is on see lüliti väljas',kitchen_session_required:'kodulehe sessioon aegus: logi välja ja uuesti sisse',
  site_unavailable:'koduleht ei vastanud',site_refused:'koduleht ei võtnud vastu',already_closed:'Pitseeria on kodulehel juba kinni',
  not_ours:'seda ei pannud otsa see köök (näiteks toodet, mida siin ei müüda)',
  site_not_applied:'koduleht vastas, aga ei jätnud meelde'}; // v19.36: the site is read again after every change
 const errText=e=>ERR[e]||'Ei õnnestunud';

 /* ---------- state ---------- */
 const st={auto:false,minutes:null,pauseOn:false,otsasOn:false,site:null,busy:false};
 async function loadWait(){
  try{const r=await fetch('api/wait-time.php',{credentials:'same-origin',cache:'no-store'});const j=await r.json();
   if(r.ok&&j.ok){st.auto=!!j.auto;st.minutes=Number(j.minutes)||null;
    const late=j.site_late?st.minutes:null;if(late&&st.late!==late)say('Ooteaeg '+late+' min ei jõudnud veel kodulehele. Proovin ise uuesti.');st.late=late;}}catch(_){}
  paint();
 }
 async function loadSite(){
  try{const r=await fetch('api/site-control-v1884.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();
   if(r.ok&&j.ok){st.pauseOn=!!j.pause_on;st.otsasOn=!!j.otsas_on;if(!st.busy){ // 21.0.55: the site did not answer once: «Kodulehel KINNI» disappeared from the header although the pizzeria was still closed
     if(j.site){st.site=j.site;st.siteAt=Date.now();}else if(!st.siteAt||Date.now()-st.siteAt>600000)st.site=null;}}}catch(_){}
  paint();
 }


 /* ---------- 1. AUTO ---------- */
 // Drinks, dips and boxes do not load the oven.
 const NOT_FOOD=/dip|kaste\b|kastmed|\bkarp|\bbox\b|pepsi|cola|fanta|sprite|7\s*up|mirinda|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|\b\d+[.,]?\d*\s*l\b/i;
 // pizzas in work → Ooteaeg (site only takes 10,15,20,30,40,50,60…)
 const LEVELS=[[5,20],[10,30],[15,40],[20,50],[Infinity,60]];
 const target=n=>{for(const [max,m] of LEVELS)if(n<=max)return m;return 60;};
 function inWork(){
  const raw=Array.isArray(window.pp153RawLiveOrders)?window.pp153RawLiveOrders:null;if(!raw)return null;
  const now=Date.now();let n=0;
  for(const o0 of raw){
   let o=o0;try{o=window.PPKitchenStatus?.overlay(o0)||o0}catch(_){}
   if(!o||(o.status!=='new'&&o.status!=='active'))continue;
   if(o.preorder&&Number(o.startAt)>now)continue;
   for(const it of Array.isArray(o.items)?o.items:[]){const name=String(it&&it[0]||'').split(' — ')[0];if(NOT_FOOD.test(name))continue;n+=Math.max(1,Math.min(99,Number(it[1])||1));}
  }
  return n;
 }
 let upSince=0,downSince=0,lastAuto=0,autoBusy=false;
 async function autoTick(){
  if(!st.auto||autoBusy||!document.body.classList.contains('live-active'))return;
  const n=inWork();if(n===null)return;
  const want=target(n),cur=st.minutes||20,t=Date.now();
  if(want>cur){downSince=0;upSince=upSince||t;if(t-upSince<60000)return;}
  else if(want<cur){upSince=0;downSince=downSince||t;if(t-downSince<300000||t-lastAuto<180000)return;}
  else{upSince=0;downSince=0;return;}
  autoBusy=true;
  try{const r=await post('api/wait-time.php',{minutes:want,auto:true});
   if(r.ok){st.minutes=Number(r.j.minutes)||want;lastAuto=Date.now();upSince=0;downSince=0;
    const s=$('pp114-wait-select');if(s&&s.value!==String(st.minutes)){s.value=String(st.minutes);const v=$('pp1722-wait-v');if(v)v.textContent=st.minutes+' min';}
    document.querySelectorAll('#pp1722-wait-pop [data-v]').forEach(b=>b.classList.toggle('on',b.dataset.v===String(st.minutes)));
    if(!r.j.unchanged)say('Ooteaeg AUTO: '+st.minutes+' min ('+n+' toodet töös)');}
   else if(r.j.error==='auto_off'){st.auto=false;}
  }catch(_){}finally{autoBusy=false;paint();}
 }
 async function setAuto(on){
  let r;try{r=await post('api/wait-time.php',{auto:on});}catch(_){r={ok:false,j:{}};}
  if(r.ok){st.auto=!!r.j.auto;upSince=0;downSince=0;say(st.auto?'Ooteaeg AUTO sees: valib ise järjekorra järgi':'Ooteaeg AUTO väljas');if(st.auto)setTimeout(autoTick,500);}
  else say('Ei salvestatud');
  paint();
 }

 /* ---------- 2. pizzeria open / closed on the site ---------- */
 // v19.24 owner 17.12 «Запрет на выключение состояния точки»: the kitchen only SEES it; open / close only from Robinsoni OS.
 const closedNow=()=>!!(st.site&&st.site.closed);

 /* ---------- header: AUTO mark + «Kodulehel kinni» chip ---------- */
 function paint(){
  const w=$('pp1722-wait');
  if(w){
   w.classList.toggle('pp1884-auto',st.auto);
   const cap=w.querySelector('small');if(cap){const t=st.auto?'Auto':'Ooteaeg';if(cap.textContent!==t)cap.textContent=t;}
   let chip=$('pp1884-chip');
   if(st.pauseOn&&closedNow()){
    if(!chip){chip=document.createElement('button');chip.type='button';chip.id='pp1884-chip';}
    if(!chip.parentNode){const anchor=$('pp1964-dot')||$('pp1754-wplus')||w;if(anchor.id==='pp1964-dot')anchor.before(chip);else anchor.after(chip);}
    const txt='Kodulehel KINNI';
    if(chip.textContent!==txt)chip.textContent=txt;
    chip.classList.add('stuck');
    chip.setAttribute('aria-label',txt+'. Ava ooteaja aken');
    place(chip);
   }else if(chip)chip.remove();
  }
  const pop=$('pp1722-wait-pop');if(pop&&!pop.hidden)fillPop(pop);
 }
 // v19.68 (owner 20.12 «не на месте и не красивая»): big screens — in the header row next to the dot and the clock
 // (it used to float to the left of «−» and covered Boonused / Statistika); phones: a thin bar under the header.
 function place(chip){
  const head=chip.closest('header'),dot=$('pp1964-dot');
  const clr=()=>{['left','right','transform','top'].forEach(k=>chip.style.removeProperty(k));};
  if(window.innerWidth<=760||!head){chip.classList.add('bar');chip.classList.remove('pp19680-row');clr();if(head)chip.style.setProperty('top',Math.round(head.getBoundingClientRect().bottom)+'px','important');return;}
  chip.classList.remove('bar');chip.classList.add('pp19680-row');clr();
  if(dot&&dot.parentNode===chip.parentNode&&dot.previousElementSibling!==chip)dot.before(chip);
 }
 window.addEventListener('resize',()=>{const c=$('pp1884-chip');if(c)place(c);});
 function closePop(){const p=$('pp1722-wait-pop');if(p)p.hidden=true;}
 function fillPop(pop){
  let box=$('pp1884-pop');
  if(!box){box=document.createElement('div');box.id='pp1884-pop';pop.appendChild(box);}
  // tiles: highlight follows the select
  let h='<button type="button" class="pp1884-auto'+(st.auto?' on':'')+'" data-pp1884="auto" aria-pressed="'+st.auto+'"><b>AUTO</b><small>'+(st.auto?'Sees · valib ise järjekorra järgi':'Vali ise järjekorra järgi')+'</small></button>';
  if(st.late)h+='<p class="pp1884-now">Kodulehel on veel eelmine ooteaeg. Proovin ise uuesti.</p>';
  if(st.pauseOn){
   h+='<strong class="pp1884-h">Pitseeria kodulehel</strong>';
   if(!st.site)h+='<p class="pp1884-now">Kodulehelt ei saanud lugeda. Proovi hiljem.</p>';
   else{const open=!closedNow();
    h+='<p class="pp1884-state'+(open?' on':' off')+'"><b>'+(open?'Avatud':'KINNI')+'</b><small>'+(open?'Kliendid saavad tellida':'Kliendid ei saa tellida')+' · muudab Robinsoni OS</small></p>';}
  }
  if(box.innerHTML!==h)box.innerHTML=h;
 }
 function watchPop(){
  const pop=$('pp1722-wait-pop');if(!pop||pop.dataset.pp1884)return !!pop;
  pop.dataset.pp1884='1';
  new MutationObserver(()=>{if(!pop.hidden&&!$('pp1884-pop'))fillPop(pop);}).observe(pop,{childList:true,attributes:true,attributeFilter:['hidden']});
  return true;
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  if(t.closest('#pp1884-chip')){e.preventDefault();e.stopPropagation();const w=$('pp1722-wait');if(w)w.click();return;}
  const b=t.closest('#pp1884-pop [data-pp1884]');if(!b)return;
  e.preventDefault();e.stopPropagation();
  const a=b.dataset.pp1884;
  if(a==='auto')setAuto(!st.auto);
 },true);
 // a value chosen by hand → the server turns AUTO off; show it at once
 document.addEventListener('change',e=>{if(e.target&&e.target.id==='pp114-wait-select'&&st.auto&&!autoBusy){st.auto=false;setTimeout(()=>{loadWait();},1500);paint();}},true);

 /* ---------- 3. Otsas → site ---------- */
 const ids=()=>window.PP1839&&window.PP1839.siteIds instanceof Map?window.PP1839.siteIds:null;
 function siteItem(p){if(!p||p.category==='Pitsad'||p.category==='Fit Lap')return null;const m=ids();return m?m.get(p.name)||null:null;}
 async function pushOtsas(p,info){
  const missing=!p.available;
  // 21.0.38: without internet this threw and the kitchen was told nothing, although the site still sold the product
  let r;try{r=await post('api/site-control-v1884.php',{action:'otsas',type:info.type,id:info.id,missing});}catch(_){r={ok:false,j:{error:'no_answer'}};}
  if(r.ok){info.missing=missing;say(p.name+': '+(missing?'Otsas':'Saadaval')+' · ka kodulehel');}
  else if(r.j.error==='no_answer'||!r.j.error)say(p.name+': kodulehelt ei tulnud vastust. Vaata, kas seal muutus.');
  else say(p.name+': kodulehel EI muutunud. '+errText(r.j.error));
 }
 function wrapToggle(){
  const orig=window.toggleProductV140;
  if(typeof orig!=='function'||orig.pp1884)return typeof orig==='function';
  const wrapped=function(index){
   let p=null;try{p=products[index]}catch(_){}
   const info=st.otsasOn?siteItem(p):null;
   if(!info)return orig(index);
   const before=p.available;
   if(!confirm('Kas märkida „'+p.name+'” olekuks „'+(before?'Otsas':'Saadaval')+'”? See muutub ka kodulehel: '+(before?'klient ei saa seda tellida.':'klient saab jälle tellida.')))return;
   const c=window.confirm;window.confirm=()=>true;
   try{orig(index)}finally{window.confirm=c}
   if(p.available!==before)pushOtsas(p,info);
  };
  wrapped.pp1884=true;window.toggleProductV140=wrapped;return true;
 }
 // the two-tap tile (ops-v1723) says where it goes: «Puuduta uuesti → OTSAS · ka kodulehel»
 window.addEventListener('click',e=>{
  if(!st.otsasOn)return;
  const card=e.target instanceof Element&&e.target.closest('#productList .pp140-card');if(!card)return;
  setTimeout(()=>{const h=card.querySelector('.pp1723-hint');if(!h||h.dataset.pp1884)return;
   let p=null;try{p=products[Number(card.dataset.productCard)]}catch(_){}
   if(siteItem(p)){h.dataset.pp1884='1';h.textContent+=' · ka kodulehel';}},0);
 },true);
 // «Võta tagasi» under the list: the original handler was bound directly, so watch the result
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t||!t.closest('#pp140-undo-action')||!st.otsasOn)return;
  let u=null;try{u=productUndo?{...productUndo}:null}catch(_){}
  if(!u)return;
  let p=null;try{p=products[u.index]}catch(_){}
  const info=siteItem(p);if(!info)return;const before=p.available;
  setTimeout(()=>{if(p.available!==before)pushOtsas(p,info);},0);
 },true);

 /* ---------- start ---------- */
 function start(){
  loadWait();loadSite();
  let tries=0;const t=setInterval(()=>{const a=watchPop(),b=wrapToggle();if((a&&b)||++tries>60)clearInterval(t);paint();},500);
  setInterval(()=>{if(!document.hidden)loadWait();},15000);
  setInterval(()=>{if(!document.hidden)loadSite();},30000);
  setInterval(autoTick,30000);
  setInterval(paint,20000);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden){loadWait();loadSite();}});
 }
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP1884={state:st,inWork,target,autoTick,loadSite,loadWait};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == print-wait-v19100.js == */
try{
/* Peetri Pizza v19.10 — a ticket that waits in the print queue is seen on its card.
 * Owner 16.12 («Все» of six): when an order's ticket has waited over 60 s for the kitchen computer / Windows agent,
 * the card gets a quiet line «Tšekk ootab» with «Prindi uuesti». The tap puts the same job back in the queue with fresh
 * tries (api/print-queue-v1822.php action "again"), so no second ticket comes when the printer wakes up.
 * Queued ≠ printed: the line only says the ticket has not been taken yet. No blinking, no sound, nothing to peetripizza.ee.
 * Reads GET api/print-queue-v1822.php every 15 s while the page is visible (only job id, order id, number come back). */
(function(){
 'use strict';
 if(window.PP19100)return;
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 // 21.0.39: «lost» = nobody printed the ticket in 30 min (computer off). The line went away and the kitchen thought it was printed.
 // Now it says «Tšekk printimata»; the tap sends a new ticket. Not on ready cards.
 let stuck=new Map(),lost=new Set(),busy=false;
 async function api(body){
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  try{
   const r=await fetch('api/print-queue-v1822.php',body?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body),signal:c.signal}:{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));return j;
  }finally{clearTimeout(t)}
 }
 const isLost=card=>lost.has(card.dataset.orderId)&&!card.closest('#doneOrders,#pp1711-pickup');
 function paint(){
  for(const el of document.querySelectorAll('#ordersPage .pp19100-wait')){
   const card=el.closest('.ordercard[data-order-id]');const id=card?.dataset.orderId;if(!card||!stuck.has(id)&&!isLost(card)||(el.dataset.lost==='1')===stuck.has(id))el.remove();
  }
  if(!stuck.size&&!lost.size)return;
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const waits=stuck.has(card.dataset.orderId);if(!waits&&!isLost(card)||card.querySelector('.pp19100-wait'))continue;
   const foot=card.querySelector('.cardfoot');if(!foot)continue;
   const row=document.createElement('div');row.className='pp19100-wait';row.setAttribute('role','status');
   if(!waits)row.dataset.lost='1';
   row.innerHTML='<span>'+(waits?'Tšekk ootab':'Tšekk printimata')+'</span><button type="button" class="pp19100-again">Prindi uuesti</button>';
   foot.before(row);
  }
 }
 async function load(){
  if(busy||document.hidden)return;busy=true;
  try{
   const j=await api(null);const m=new Map();
   for(const s of Array.isArray(j.stuck)?j.stuck:[]){if(!s||!s.order||!s.job)continue;if(!m.has(s.order))m.set(s.order,[]);m.get(s.order).push(s.job);}
   stuck=m;lost=new Set((Array.isArray(j.lost)?j.lost:[]).map(s=>s&&s.order).filter(o=>o&&!m.has(o)));paint();
  }catch(_){/* offline or logged out: keep what we know, LIVE and the printer bar tell the rest */}
  busy=false;
 }
 // live-status-v155 stops document-capture clicks, so listen on window capture.
 window.addEventListener('click',async e=>{
  const b=e.target instanceof Element&&e.target.closest('#ordersPage .pp19100-again');if(!b)return;
  e.preventDefault();e.stopPropagation();e.stopImmediatePropagation();
  const id=b.closest('.ordercard[data-order-id]')?.dataset.orderId;const jobs=id&&stuck.get(id);
  if(!jobs){
   const d=id&&lost.has(id)&&window.PP1917?.details?.(id);if(!d||!window.PP1822){say('Tellimuse andmed pole saadaval.');return;}
   b.disabled=true;await window.PP1822.send(d,'manual');b.disabled=false;load();return;
  }
  b.disabled=true;
  try{
   const j=await api({action:'again',jobs:jobs.slice(0,10)});
   stuck.delete(id);paint();
   const a=j.station_seen_ago;
   say(a===null||a===undefined||a>60?'Saadetud uuesti, aga köögi arvuti ei vasta. Ava seal rakendus.':'Saadetud uuesti köögi printerisse');
  }catch(_){b.disabled=false;say('Ei saanud saata. Proovi uuesti.');}
 },true);
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{paint()}catch(_){}}));
 setInterval(()=>{try{paint()}catch(_){}},3000); // a card re-render drops the line; put it back
 setInterval(load,15000);setTimeout(load,4000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
 window.PP19100={load,paint,stuck:()=>stuck,lost:()=>lost};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == bonus-head-v19240.js == */
try{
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
}catch(e){setTimeout(function(){throw e;});}
/* == notify-v1929.js == */
try{
/* Peetri Pizza v19.29 — quiet «✓ SMS» / «SMS ei läinud» under VALMIS on the ready cards (#pp1711-pickup copies),
 * so the kitchen sees whether the customer was told. Only when the pizzeria has «SMS kliendile» on. Read only, no animation. */
(function(){
 'use strict';
 if(window.pp1929Notify)return;window.pp1929Notify=true;
 let marks={},on=false,busy=false,queued=false;
 const live=()=>document.body.classList.contains('live-active');
 function paint(){
  queued=false;
  for(const copy of document.querySelectorAll('#pp1711-pickup .pp1711-copy')){
   const r=on?marks[copy.dataset.pp1711Id||'']||'':'';
   let el=copy.querySelector(':scope .pp1929-sms');
   if(!r){if(el)el.remove();continue;}
   const txt=r==='sent'?'✓ SMS':'SMS ei läinud';
   if(el&&el.dataset.r===r)continue;
   if(!el){const box=copy.querySelector('.pp112-completed')||copy;el=document.createElement('span');el.className='pp1929-sms';box.appendChild(el);}
   el.dataset.r=r;el.textContent=txt;
  }
 }
 const schedule=()=>{if(queued)return;queued=true;requestAnimationFrame(paint);};
 async function load(){
  if(busy||document.hidden||!live())return;busy=true;
  try{
   const r=await fetch('api/notify-state-v1929.php',{cache:'no-store',credentials:'same-origin',headers:{Accept:'application/json'}});
   if(!r.ok)return;const j=await r.json();
   on=!!(j&&j.on);marks=on&&j.ready&&typeof j.ready==='object'?j.ready:{};schedule();
  }catch(_){}finally{busy=false;}
 }
 let watched=null;
 function watch(){const box=document.getElementById('pp1711-pickup');if(!box||box===watched)return;watched=box;new MutationObserver(schedule).observe(box,{childList:true});schedule();}
 for(const ev of ['pp150:live-synced','pp145:orders'])window.addEventListener(ev,()=>{watch();schedule();});
 setInterval(()=>{watch();load();},20000);
 setTimeout(()=>{watch();load();},3000);
})();
}catch(e){setTimeout(function(){throw e;});}
/* == otsas-v19350.js == */
try{
/* Peetri Pizza v19.35 — owner 17.12 «Проверь все отключённые начинки! И чтобы их было видно!» (picked 2, 3, 4, 5).
 * 3. Menu: red «N otsas» on Tooted (what this kitchen marked Otsas), so it is seen without opening the page.
 * 5. An Otsas tile the customer can still order on peetripizza.ee (pizzas; site switch `otsas` off; the site did not
 *    take it) says so: «Ainult tahvlis · klient saab tellida». Nothing is sent anywhere; layout only.
 * (2 = ops-v1739: «Kodulehel otsas» on top and open; 4 = api/site-status.php: names read again at once.)
 * Clicks untouched. No blinking. */
(function(){
 'use strict';
 if(window.PP19350)return;
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:null}catch(_){return null}};
 const ids=()=>window.PP1839&&window.PP1839.siteIds instanceof Map?window.PP1839.siteIds:null;
 // true = customer can still order it on the site, false = the site has it off, null = unknown (site not read yet)
 function siteOrders(p){
  if(p.category==='Pitsad'||p.category==='Fit Lap')return true; // the site has no switch for one pizza
  const m=ids();if(!m)return null;
  const s=m.get(p.name);return s?!s.missing:true;
 }
 function menu(){
  const l=list();if(!l)return;
  const n=l.filter(p=>p&&!p.available).length;
  for(const b of document.querySelectorAll('#drawer [data-page="products"]')){
   let e=b.querySelector(':scope>.pp19350-n');
   if(!n){if(e)e.remove();continue;}
   if(!e){e=document.createElement('em');e.className='pp19350-n';b.append(e);}
   const t=n+' otsas';if(e.textContent!==t)e.textContent=t;
  }
 }
 function tiles(){
  const l=list();if(!l)return;
  for(const card of document.querySelectorAll('#productList .pp140-card')){
   const p=l[Number(card.dataset.productCard)];
   const want=!!p&&!p.available&&siteOrders(p)===true;
   let e=card.querySelector('.pp19350-local');
   if(!want){if(e)e.remove();continue;}
   if(!e){e=document.createElement('small');e.className='pp19350-local';
    (card.querySelector('.pp140-card-details')||card).append(e);}
   const text=window.PP209800?.label(p)||'Ainult tahvlis · klient saab tellida'; // v20.98: a pizza may be gone from the site with its topping
   if(e.textContent!==text)e.textContent=text;
  }
 }
 function tick(){try{menu();tiles();}catch(_){}}
 function start(){
  const box=document.getElementById('productList');
  if(box)new MutationObserver(tick).observe(box,{childList:true});
  document.addEventListener('pp1839:ids',tick);
  setInterval(()=>{if(!document.hidden)tick();},2000);
  tick();
 }
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP19350={tick,siteOrders};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == pitsa-otsas-v209800.js == */
try{
/* Peetri Pizza v20.98 — owner 27.12 «Напитки уходят с сайта а пиццы нет когда меняю в товарах», picked «Подсказка и письмо».
 * The site has no switch for one pizza. It leaves the menu of the pizzeria when one of its toppings is off, so Tooted says it:
 * 1. The first tap on a pizza: «Puuduta uuesti → OTSAS · ainult tahvlis».
 * 2. On an Otsas pizza «Kuidas kodulehelt ära võtta?» → a window with the toppings that take it off and which pizzas go with it.
 *    A topping that would take more than 5 other pizzas is never offered (Juust, Kaste). «Näita» only opens that topping in Tooted:
 *    switching it off stays the two taps of the worker, sent by site-v1884.js under the switch `otsas` as before.
 * 3. The label of the tile (otsas-v19350.js) says when the pizza is already gone from the site.
 * Reads api/pitsa-otsas-v209800.php only while Tooted is open. Sends nothing. No blinking. */
(function(){
 'use strict';
 if(window.PP209800)return;
 const AGE=10*60e3,MAX=5,SHOW=3;
 let menu=null,seen=0,at=0,busy=false,box=null,back=null;
 const key=s=>String(s||'').toLowerCase().replace(/\s+/g,' ').trim().replace(/ (?:pizza|pitsa)$/,'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:[]}catch(_){return []}};
 const isPizza=p=>!!p&&(p.category==='Pitsad'||p.category==='Fit Lap');
 const siteOn=()=>!!(window.PP1884&&window.PP1884.state&&window.PP1884.state.otsasOn);
 const open=()=>{const l=document.getElementById('productList');return !!l&&l.getClientRects().length>0;};

 async function load(){
  if(busy||Date.now()-at<(menu?AGE:60e3))return;busy=true;at=Date.now();
  const c=new AbortController(),t=setTimeout(()=>c.abort(),20000);
  try{const r=await fetch('api/pitsa-otsas-v209800.php',{credentials:'same-origin',cache:'no-store',signal:c.signal,headers:{Accept:'application/json'}});
   const j=await r.json();if(r.ok&&j&&j.ok&&Array.isArray(j.pizzas)){menu=j.pizzas;seen=j.at*1000;}}
  catch(_){}finally{clearTimeout(t);busy=false;}
 }
 /* a topping of the menu → [name in Tooted, {type,id,missing}] or null when this kitchen cannot switch it */
 function inTooted(t){
  const m=window.PP1839&&window.PP1839.siteIds;if(!(m instanceof Map))return null;
  for(const [n,s] of m)if(s.type==='topping'&&(t[0]?s.id===t[0]:key(n)===key(t[1])))return [n,s];
  return null;
 }
 const find=p=>menu&&menu.find(x=>key(x.n)===key(p.name))||null;
 const same=(a,b)=>a[0]&&b[0]?a[0]===b[0]:key(a[1])===key(b[1]);

 /* what the label of an Otsas pizza says; '' = the usual «Ainult tahvlis · klient saab tellida» */
 function label(p){
  if(!isPizza(p)||!menu)return '';
  const x=find(p);
  if(!x)return 'Kodulehe menüüs seda pole (seis '+new Date(seen).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'})+')';
  for(const t of x.t){const s=inTooted(t);if(s&&s[1].missing)return 'Kodulehelt läinud: '+s[0]+' on otsas';}
  return '';
 }
 /* [[name in Tooted, [other pizzas that go too]]…], the fewest others first */
 function ways(p){
  const x=find(p);if(!x)return [];const o=[];
  for(const t of x.t){const s=inTooted(t);if(!s||s[1].missing)continue;
   const others=menu.filter(y=>y!==x&&y.t.some(z=>same(z,t))).map(y=>y.n);
   if(others.length<=MAX)o.push([s[0],others]);}
  return o.sort((a,b)=>a[1].length-b[1].length).slice(0,SHOW);
 }

 function close(){if(!box||box.hidden)return;box.hidden=true;box.replaceChildren();document.documentElement.classList.remove('pp209800-open');const b=back;back=null;if(b&&b.isConnected)b.focus({preventScroll:true});}
 function show(p){
  if(!box){box=el('div');box.id='pp209800';box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');document.body.append(box);}
  const w=ways(p),panel=el('div','pp209800-panel'),h=el('header'),x=el('button','pp209800-x','Sulge');x.type='button';
  h.append(el('h2','',p.name),x);panel.append(h);
  const b=el('div','pp209800-body');panel.append(b);
  if(w.length){
   b.append(el('p','','Pitsal endal kodulehel lülitit pole. Pitsa kaob sealt, kui üks tema lisand on otsas:'));
   const u=el('ul');
   for(const [n,others] of w){const li=el('li'),d=el('div');d.append(el('b','',n),el('span','',others.length?'Kaovad ka: '+others.join(', '):'Teisi pitsasid ei kao'));
    const g=el('button','','Näita');g.type='button';g.dataset.pp209800=n;g.setAttribute('aria-label','Näita: '+n);li.append(d,g);u.append(li);}
   b.append(u,el('p','pp209800-note','Seda lisandit ei saa klient siis ka teistele pitsadele lisada. Tagasi: märgi lisand jälle „Saadaval”.'));
  }else{
   b.append(el('p','','Seda pitsat siit kodulehelt ära võtta ei saa. Pitsal endal lülitit pole ja tema lisandid on paljudes teistes pitsades: need kaoksid ka.'),
    el('p','pp209800-note','Klient saab seda edasi tellida. Kui tellimus tuleb, helista kliendile.'));
  }
  box.setAttribute('aria-label',p.name);box.replaceChildren(panel);box.hidden=false;document.documentElement.classList.add('pp209800-open');x.focus({preventScroll:true});
 }
 /* open the topping in Tooted; nothing is switched here */
 function go(name){
  const p=list().find(q=>q&&q.name===name&&!isPizza(q));close();if(!p)return;
  try{if(typeof productStatus!=='undefined')productStatus='Kõik';}catch(_){}
  const tab=[...document.querySelectorAll('#pp137-category-tabs [data-category]')].find(b=>b.dataset.category===p.category);if(tab)tab.click();
  try{productCategory=p.category;renderAux();}catch(_){}
  setTimeout(()=>{const c=document.querySelector('#productList .pp140-card[data-product-card="'+list().indexOf(p)+'"]');if(!c)return;
   c.scrollIntoView({block:'center'});c.classList.add('pp209800-here');setTimeout(()=>c.classList.remove('pp209800-here'),6000);},150);
 }

 function tick(){
  if(!open())return;load();
  const l=list(),on=siteOn();
  for(const card of document.querySelectorAll('#productList .pp140-card')){
   const p=l[Number(card.dataset.productCard)],want=on&&!!menu&&isPizza(p)&&!p.available&&!!find(p)&&!label(p);
   let b=card.querySelector('.pp209800-how');
   if(!want){if(b)b.remove();continue;}
   if(!b){b=el('button','pp209800-how','Kuidas kodulehelt ära võtta?');b.type='button';(card.querySelector('.pp140-card-details')||card).append(b);}
  }
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  const how=t.closest('.pp209800-how');
  if(how){e.preventDefault();e.stopPropagation();window.PP1723?.disarm();const p=list()[Number(how.closest('.pp140-card')?.dataset.productCard)];if(p){back=how;show(p);}return;}
  if(box&&!box.hidden&&t.closest('#pp209800')){
   e.preventDefault();e.stopPropagation();
   const g=t.closest('[data-pp209800]');if(g)go(g.dataset.pp209800);else if(t===box||t.closest('.pp209800-x'))close();
   return;
  }
  const card=t.closest('#productList .pp140-card');if(!card)return;
  setTimeout(()=>{const h=card.querySelector('.pp1723-hint'),p=list()[Number(card.dataset.productCard)];
   if(h&&!h.dataset.pp209800&&isPizza(p)&&p.available){h.dataset.pp209800='1';h.textContent+=' · ainult tahvlis';}
   tick();},0);
 },true);
 window.addEventListener('keydown',e=>{if(e.key==='Escape'&&box&&!box.hidden){e.preventDefault();close();}},true);
 function start(){
  const l=document.getElementById('productList');if(l)new MutationObserver(tick).observe(l,{childList:true});
  setInterval(()=>{if(!document.hidden)tick();},2000);tick();
 }
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP209800={label,ways,tick};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == otsas-sync-v19360.js == */
try{
/* Peetri Pizza v19.36 — owner 17.12 «отключаю, он всё равно появляется»: Tooted «Otsas» is the same on every device of the
 * pizzeria. A change made here goes to api/otsas-v19360.php; what another device changed comes back within ~20 s.
 * The first device that syncs brings its own marks; after that the server list wins on a fresh device.
 * Only `available` of existing products changes; nothing goes to peetripizza.ee from here (site-v1884 does that, as before). */
(function(){
 'use strict';
 if(window.PP19360)return;
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:null}catch(_){return null}};
 const key=p=>p.category+'|'+p.name;
 let snap=null,busy=false,again=false;
 const now=()=>{const l=list();if(!l)return null;const m=new Map();for(const p of l)if(p&&typeof p.name==='string')m.set(key(p),!!p.available);return m;};
 async function call(changes){
  const opt=changes?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({changes})}
                   :{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}};
  const r=await fetch('api/otsas-v19360.php',opt);const j=await r.json();if(!r.ok||!j||!j.ok)throw Error('sync');return j;
 }
 async function sync(){
  if(busy){again=true;return;}busy=true;
  try{
   const mine=now();if(!mine)return;
   let changes=[];
   if(snap)for(const [k,a] of mine)if(snap.has(k)&&snap.get(k)!==a)changes.push({k,a});
   let j=await call(changes.length?changes.slice(0,300):null);
   if(!j.known){const out=[...mine].filter(([,a])=>!a).map(([k])=>({k,a:false}));if(out.length)j=await call(out.slice(0,300));}
   const off=new Set(Array.isArray(j.marks)?j.marks:[]);
   const l=list();if(!l)return;let ch=false;const late=new Map();
   for(const p of l){if(!p||typeof p.name!=='string')continue;const want=!off.has(key(p));
    if(changes.some(c=>c.k===key(p)))continue; // made here a moment ago: keep it
    if(mine.has(key(p))&&!!p.available!==mine.get(key(p))){late.set(key(p),mine.get(key(p)));continue;} // 21.0.41: tapped while the server was answering: it was put back and the tap was lost
    if(p.available!==want){p.available=want;ch=true;}}
   if(ch){try{saveProducts();}catch(_){}try{renderAux();}catch(_){}}
   snap=now();for(const [k,a] of late)snap.set(k,a);if(late.size)again=true; // the next round sends it
  }catch(_){/* offline: the local marks stay; next round sends them */}
  finally{busy=false;if(again){again=false;setTimeout(sync,300);}}
 }
 // a tap in Tooted (two taps, «Võta tagasi») → send soon; window capture because live-status-v155 stops document clicks
 window.addEventListener('click',e=>{const t=e.target instanceof Element?e.target:null;if(t&&t.closest('#productList,#pp140-undo'))setTimeout(sync,1200);},true);
 document.addEventListener('pp1839:ids',()=>setTimeout(sync,500));
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
 // the state at start is the base: a tap before the first answer is still sent, not overwritten by the server
 function start(){snap=now();setTimeout(sync,1500);setInterval(()=>{if(!document.hidden)sync();},20000);}
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP19360={sync};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == retseptid-v203100.js == */
try{
/* Peetri Pizza v20.31 — recipes on the kitchen (owner 25.12, items 25 and 26 of the six packs).
 * 25 A tap on the name of a pizza on a card opens its recipe with the grams of the ordered size. The card itself looks the same.
 *    Only when the recipe has grams or steps in Robinsoni OS; without them a tap marks the pizza made, as before (million-v1956.js).
 *    The number, the size chip and the rest of the line keep marking the pizza made.
 * 26 ☰ → Retseptid: all recipes as pictures, a tap opens one. No search. v20.70.1: only the pizzas on the menu of this pizzeria.
 * v20.76 (272): «Sarnased pitsad» under a recipe → two pizzas side by side, what only one of them has is coloured.
 * Loaded before million-v1956.js: both listen on window in capture, this one must be first. Reads api/retseptid-v203100.php only. */
(function(){
 'use strict';
 if(window.PP203100)return;
 const URL_='api/retseptid-v203100.php',AGE=10*60e3;
 let data=null,at=0,busy=null,box=null,back=null,fromGrid=false,cur=null;
 const key=s=>String(s||'').toLowerCase().replace(/\s+/g,' ').trim().replace(/ (?:pizza|pitsa)$/,'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 function load(){
  if(busy)return busy;
  const c=new AbortController(),t=setTimeout(()=>c.abort(),8000);
  busy=fetch(URL_,{credentials:'same-origin',cache:'no-store',signal:c.signal}).then(r=>r.ok?r.json():null).then(j=>{if(j&&j.ok&&Array.isArray(j.list)){data=j;at=Date.now();}return data;}).catch(()=>data).finally(()=>{clearTimeout(t);busy=null;});
  return busy;
 }
 const fresh=()=>{if(Date.now()-at>AGE&&!document.hidden)load();};
 const find=name=>data&&data.list.find(r=>r.f&&key(r.n)===key(name))||null;

 function close(){if(!box)return;box.hidden=true;box.replaceChildren();document.documentElement.classList.remove('pp203100-open');const b=back;back=null;fromGrid=false;if(b&&b.isConnected)b.focus({preventScroll:true});}
 function shell(title){
  if(!box){box=el('div');box.id='pp203100';box.hidden=true;box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');document.body.append(box);}
  const p=el('div','pp203100-panel'),h=el('header'),t=el('h2','',title),x=el('button','pp203100-x','Sulge');x.type='button';x.dataset.pp203100='close';
  if(fromGrid&&title!=='Retseptid'){const b=el('button','pp203100-back','‹ Kõik retseptid');b.type='button';b.dataset.pp203100='grid';h.append(b);}
  if(cur&&title==='Mis vahe on?'){const b=el('button','pp203100-back','‹ '+cur.r.n);b.type='button';b.dataset.pp203100='cur';h.querySelector('.pp203100-back')?.remove();h.append(b);}
  h.append(t,x);p.append(h);box.setAttribute('aria-label',title);box.replaceChildren(p);box.hidden=false;document.documentElement.classList.add('pp203100-open');x.focus({preventScroll:true});return p;
 }
 /* v20.32 (40): the order inside the table. «− sibul» → that row is crossed out; «+ 2x pepperoni» → a new row with the grams of the extra portion × 2
    (Robinsoni OS → Grammid → Lisandid). What does not match a row stays only in the yellow line above, so nothing is ever lost. */
 function orderRows(r,changes){
  const off=new Set(),plus=[];
  for(const m of changes){
   if(m[0]==='−'){const k=key(m.slice(1)),x=r.r.find(x=>key(x[0])===k);if(x)off.add(x);continue;}
   const a=/^\+\s*(?:(\d{1,2})\s*[x×]\s*)?(.+)$/i.exec(m);if(!a)continue;
   const q=+(a[1]||1),g=(data.extra||{})[key(a[2])]||[];
   plus.push(['+ '+(q>1?q+'x ':'')+a[2],data.sizes.map((s,i)=>{const v=g[i]||'';if(q===1||!v)return v;return /^\d+(?:[.,]\d+)?$/.test(v)?String(Math.round(parseFloat(v.replace(',','.'))*q*10)/10).replace('.',','):q+' × '+v;})]);
  }
  return {off,plus};
 }
 /* size = 'SÕ', 'Pere P' …; '' = not one of the recipe columns (gluten-free, whole grain), then all sizes are shown */
 function recipe(r,size,changes){
  cur={r,size,changes};const p=shell(r.n),b=el('div','pp203100-body');p.append(b);
  if(r.p){const i=el('img','pp203100-pic');i.src=r.p;i.alt='';i.width=i.height=160;b.append(i);}
  const main=el('div','pp203100-main');b.append(main);
  if(changes&&changes.length){const c=el('p','pp203100-mods');c.append(el('b','','Selles tellimuses:'));for(const m of changes)c.append(el('span',m[0]==='−'?'minus':'',m));main.append(c);}
  const used=data.sizes.map((s,i)=>i).filter(i=>r.r.some(x=>x[1][i]!==''));
  const one=data.sizes.indexOf(size),cols=one>=0&&used.includes(one)?[one]:used;
  if(one>=0&&used.length&&!used.includes(one))main.append(el('p','pp203100-note','Suuruse '+size+' grammid puuduvad.'));
  if(r.r.length){
   const t=el('table',cols.length===1?'one':''),hr=el('tr');hr.append(el('th'));for(const i of cols)hr.append(el('th','',data.sizes[i]));
   if(cols.length){const th=el('thead');th.append(hr);t.append(th);}
   const ch=orderRows(r,changes||[]);
   const tb=el('tbody');for(const x of r.r.concat(ch.plus)){const off=ch.off.has(x),tr=el('tr',off?'pp203200-off':ch.plus.includes(x)?'pp203200-plus':'');const n=el('th','',off?'':x[0]);n.scope='row';if(off)n.append(el('b','','ilma '),el('s','',x[0]));tr.append(n);for(const i of cols){const v=off?'':x[1][i]||'';tr.append(el('td','',off?'':v===''?'–':/^[\d.,]+$/.test(v)&&cols.length===1?v+' g':v));}tb.append(tr);}
   t.append(tb);main.append(t);if(cols.length>1)main.append(el('p','pp203100-note pp203100-g','Kogused grammides.'));
  }
  if(!r.f)main.append(el('p','pp203100-note','Grammid on veel lisamata.'));
  if(r.b){const o=el('p','pp203100-oven');o.append(el('b','','Ahi'),document.createTextNode(' '+r.b));main.append(o);}
  if(r.s.length){const o=el('ol');for(const s of r.s)o.append(el('li','',s));main.append(o);}
  if(r.a){const u=el('ul','pp203100-al');if(!r.a.length)u.append(el('li','','Allergeene pole'));for(const a of r.a){const l=el('li'),s=document.createElementNS('http://www.w3.org/2000/svg','svg');s.setAttribute('viewBox','0 0 24 24');s.setAttribute('aria-hidden','true');s.innerHTML=a[1];l.append(s,el('span','',a[0]));u.append(l);}main.append(u);if((changes||[]).some(m=>m[0]==='+'||m[0]==='⇄'))main.append(el('p','pp203100-note pp203100-g','Lisandite allergeene see ei näita.'));}
  const like=similar(r);if(like.length){const w=el('div','pp206700-like');w.append(el('h3','','Sarnased pitsad'));for(const o of like){const k=el('button');k.type='button';k.dataset.pp203100='vs'+data.list.indexOf(o);if(o.p){const i=el('img');i.src=o.p;i.alt='';i.width=i.height=52;k.append(i);}k.append(el('span','',o.n));w.append(k);}main.append(w);}
 }
 /* v20.76 (272) */
 const parts=r=>new Map(r.r.filter(x=>!/^(?:taigen|tainas)$/i.test(x[0].trim())).map(x=>[key(x[0]),x]));
 /* Up to three pizzas of this pizzeria that are easy to mix up: at least two common ingredients and at least half of all of them common. */
 function similar(r){
  const a=parts(r);if(a.size<3)return [];
  return data.list.filter(o=>o!==r&&o.m!==0&&key(o.n)!==key(r.n)).map(o=>{const b=parts(o),n=[...a.keys()].filter(k=>b.has(k)).length;return {o,n,s:n/(a.size+b.size-n)};})
   .filter(x=>x.n>1&&x.s>=.5&&x.o.r.length>2).sort((x,y)=>y.s-x.s).slice(0,3).map(x=>x.o);
 }
 function versus(o){
  const {r,size}=cur,a=parts(r),b=parts(o),p=shell('Mis vahe on?'),w=el('div','pp206700');p.append(w);
  const only=(x,y)=>[...x].filter(([k])=>!y.has(k)).map(([,v])=>v[0]),A=only(a,b),B=only(b,a),both=[...a].filter(([k])=>b.has(k));
  const col=(q,L,c)=>{const d=el('section',c);if(q.p){const i=el('img');i.src=q.p;i.alt='';i.width=i.height=150;d.append(i);}d.append(el('h3','',q.n));if(A.length||B.length){d.append(el('p','','Ainult siin'));const u=el('ul');for(const n of L)u.append(el('li','',n));if(!L.length)u.append(el('li','none','Midagi lisaks pole'));d.append(u);}return d;};
  const two=el('div','pp206700-two');two.append(col(r,A,'a'),col(o,B,'b'));w.append(two);
  if(!A.length&&!B.length)w.append(el('p','pp206700-same','Koostisosad on samad.'));
  // Grams only for the size of the order: from the picture list no size is known, and a guess would mislead.
  const s=data.sizes.indexOf(size),diff=s<0?[]:both.filter(([k,x])=>x[1][s]&&b.get(k)[1][s]&&x[1][s]!==b.get(k)[1][s]);
  if(diff.length){const g=v=>/^[\d.,]+$/.test(v)?v+' g':v,t=el('table'),tb=el('tbody');w.append(el('h4','','Mõlemas, aga kogus on erinev · '+size));for(const [k,x] of diff){const tr=el('tr'),n=el('th','',x[0]);n.scope='row';tr.append(n,el('td','a',g(x[1][s])),el('td','b',g(b.get(k)[1][s])));tb.append(tr);}t.append(tb);w.append(t);}
  const same=both.filter(e=>!diff.includes(e)).map(([,x])=>x[0]);if(same.length)w.append(el('h4','','Mõlemas'),el('p','',same.join(', ')));
 }
 function draw(p){
  p.querySelectorAll('.pp203100-note,.pp203100-grid').forEach(e=>e.remove());
  if(!data||!data.list.some(r=>r.m!==0)){p.append(el('p','pp203100-note',data?'Retsepte veel pole. Need lisatakse Robinsoni OS-is.':'Retsepte ei saanud laadida. Proovi uuesti.'));return;}
  const g=el('div','pp203100-grid');
  data.list.forEach((r,i)=>{if(r.m===0)return;const b=el('button');b.type='button';b.dataset.pp203100=String(i);
   if(r.p){const m=el('img');m.src=r.p;m.alt='';m.loading='lazy';m.width=m.height=120;b.append(m);}else b.append(el('i'));
   b.append(el('span','',r.n));if(!r.f)b.append(el('small','','grammid lisamata'));g.append(b);});
  p.append(g);
 }
 async function grid(){
  fromGrid=true;const p=shell('Retseptid');if(!data)p.append(el('p','pp203100-note','Laadin…'));else draw(p);
  if(!data||Date.now()-at>60e3){await load();if(p.isConnected)draw(p);}
 }
 /* The chips of the card with their signs: on the card «+» and «−» are drawn by CSS, here they are text («− sibul» must never read «sibul»). */
 function mods(line){
  return [...line.querySelectorAll('.pp177-mods .pp177-mod,.pp177-extras:not([hidden]) em')].map(m=>{
   const t=(m.children.length?[...m.childNodes].map(n=>n.textContent.trim()).filter(Boolean).join(' '):m.textContent).trim();
   return t&&(m.classList.contains('pp1728-minus')&&!/^[−-]/.test(t)?'− '+t:m.classList.contains('pp1728-plus')&&!/^\+/.test(t)?'+ '+t:t);}).filter(Boolean);
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  if(box&&!box.hidden&&box.contains(t)){
   const b=t.closest('[data-pp203100]');if(b){const v=b.dataset.pp203100;if(v==='close')close();else if(v==='grid'){cur=null;grid();}else if(v==='cur')recipe(cur.r,cur.size,cur.changes);else if(v.startsWith('vs'))versus(data.list[+v.slice(2)]);else recipe(data.list[+v],'',[]);}
   else if(t===box)close();
   e.stopPropagation();return;
  }
  const nav=t.closest('#pp203100-nav');if(nav){e.preventDefault();document.getElementById('closeDrawer')?.click();back=document.getElementById('menuBtn');grid();return;}
  const name=t.closest('#ordersPage .ordercard .product-line .pp177-name');if(!name)return;
  const line=name.closest('.product-line'),r=line.querySelector('.pp1876-code')?null:find(name.textContent);if(!r)return;
  e.preventDefault();e.stopImmediatePropagation();back=null;fromGrid=false;
  const code=line.querySelector('.pp177-code'),gf=code&&code.dataset.dough==='G',size=code&&!gf?(code.querySelector('b')?.textContent||'').trim():'';
  recipe(r,size,mods(line));
 },true);
 window.addEventListener('keydown',e=>{if(e.key==='Escape'&&box&&!box.hidden){e.stopPropagation();close();}},true);
 // The menu row is added here, not in dashboard.php: older layers count the rows of ☰ to give them icons (peetri-v162.js).
 const svg=d=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+d+'</svg>';
 function menu(){
  const p=document.querySelector('#drawer nav [data-page="products"]');if(!p||document.getElementById('pp203100-nav'))return;
  const ic=p.querySelector('.pp162-nav-icon');if(ic)ic.innerHTML=svg('<path d="M12 21 3.5 6.5C8.5 4 15.5 4 20.5 6.5z"/><circle cx="10" cy="10" r="1.2"/><circle cx="14" cy="11" r="1.2"/><circle cx="12" cy="15" r="1.2"/>'); // the same slice of pizza as «Tooted» in Robinsoni OS
  const b=el('button','navitem'),s=el('span','pp162-nav-icon');b.type='button';b.id='pp203100-nav';s.setAttribute('aria-hidden','true');s.innerHTML=svg('<path d="M6 3h10l3 3v15H6z"/><path d="M9 9h7M9 13h7M9 17h4"/>');
  b.append(s,' Retseptid');p.after(b);
 }
 if(document.readyState==='complete')menu();else window.addEventListener('load',menu,{once:true});
 document.addEventListener('visibilitychange',fresh);setInterval(fresh,60e3);
 setTimeout(load,1500);
 window.PP203100={load,close};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == raske-v206100.js == */
try{
/* Peetri Pizza v20.61 (238) — the row «Raske olukord» in ☰, only when the owner has confirmed at least one card (class «ra61» on <html>).
 * Added here, not in dashboard.php: older layers count the rows of ☰ to give them icons (as retseptid-v203100.js). The main screen does not change. */
(()=>{
 'use strict';
 if(!document.documentElement.classList.contains('ra61'))return;
 const add=()=>{
  const p=document.getElementById('pp203100-nav')||document.querySelector('#drawer nav [data-page="products"]');if(!p||document.getElementById('pp206100-nav'))return;
  const b=document.createElement('button'),s=document.createElement('span');b.type='button';b.id='pp206100-nav';b.className='navitem';s.className='pp162-nav-icon';s.setAttribute('aria-hidden','true');
  s.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M5.6 5.6l3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9"/></svg>';
  b.append(s,' Raske olukord');b.addEventListener('click',()=>{location.href='raske.php';});p.after(b);
 };
 if(document.readyState==='complete')add();else window.addEventListener('load',add,{once:true});
})();
}catch(e){setTimeout(function(){throw e;});}
/* == million-v1956.js == */
try{
/* Peetri Pizza 19.56 — tap a pizza line in Valmistamisel to mark it made (owner 18.12 pack, idea from Dodo kitchen screens).
 * A big order (5 pizzas, two people at the oven) loses track of what is already in the box. Tap a line: it turns grey,
 * struck through, ✓; the card shows «✓ 2/5 valmis». Tap again: back. Only on this device (localStorage), nothing goes to
 * the site or the server, nothing changes in the order, Valmis works exactly as before. Drinks/sauces are not lines here.
 * Cards are redrawn often (LIVE, timers), so the marks are put back after every redraw (settle-v1873 runs this in the
 * same frame as the other card layers — no flash of the unmarked card). Old marks (>24 h) are dropped. */
(function(){
 'use strict';
 if(window.PP1956)return;
 const KEY='pp1956-made',DAY=864e5;
 let state={};
 try{state=JSON.parse(localStorage.getItem(KEY)||'{}')||{};}catch(_){state={};}
 (function prune(){const now=Date.now();for(const k of Object.keys(state)){if(!state[k]||!(now-(state[k].t||0)<DAY))delete state[k];}})();
 function save(){try{localStorage.setItem(KEY,JSON.stringify(state));}catch(_){}}
 const LINE='.carditems .product-line:not(.pp1728-moved)';
 function lines(card){return Array.from(card.querySelectorAll(LINE));}
 function keyOf(line,i){const k=line.getAttribute('data-pp1734i');return k!=null&&k!==''?'i'+k:'n'+i;}
 function paint(card){
  const id=card.dataset.orderId;if(!id)return;
  const list=lines(card);const s=state[id];const made=new Set(s&&s.l||[]);
  let n=0;
  list.forEach((line,i)=>{const on=made.has(keyOf(line,i));if(on)n++;if(line.classList.contains('pp1956-done')!==on)line.classList.toggle('pp1956-done',on);});
  const box=card.querySelector('.carditems');if(!box)return;
  const label=n&&list.length>1?'✓ '+n+'/'+list.length+' valmis':'';
  if(label){if(box.getAttribute('data-pp1956')!==label)box.setAttribute('data-pp1956',label);}
  else if(box.hasAttribute('data-pp1956'))box.removeAttribute('data-pp1956');
 }
 function paintAll(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard.pp118-active[data-order-id]'))paint(c);
  // a card that left Valmistamisel keeps no visible marks
  for(const l of document.querySelectorAll('#ordersPage .ordercard:not(.pp118-active) .pp1956-done'))l.classList.remove('pp1956-done');
 }
 window.addEventListener('click',e=>{
  const t=e.target instanceof Element?e.target:null;if(!t)return;
  if(t.closest('button,a,input,select,label,.pp1745-foldline,.pp1733-name,.order-number'))return;
  const line=t.closest('#ordersPage .ordercard.pp118-active '+LINE);if(!line)return;
  const card=line.closest('.ordercard');const id=card&&card.dataset.orderId;if(!id)return;
  const list=lines(card);const k=keyOf(line,list.indexOf(line));
  const s=state[id]||{l:[],t:Date.now()};const set=new Set(s.l);
  set.has(k)?set.delete(k):set.add(k);
  if(set.size){state[id]={l:Array.from(set),t:Date.now()};}else delete state[id];
  save();paint(card);
 },true);
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;paintAll();});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  paintAll();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP1956={paintAll:paintAll,clear:id=>{delete state[id];save();paintAll();}};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == dot-v19640.js == */
try{
/* Peetri Pizza 19.64 — owner 19.12: «На кухне оффлайн и онлайн кнопку уберем. Можно просто точку зелёную красную»,
 * «Включение и выключение пока оставь в настройках».
 * Header: the OFFLINE | LIVE switch (#pp172-mode) is only hidden by dot-v19640.css — it stays in the DOM, because
 * ops-v1716/1722/1741/1749/1750 read its data-state and the menu item clicks its buttons. In its place: one dot,
 * green = LIVE is connected, red = no connection (OFFLINE examples, LIVE error, LIVE silent 3 min, no internet).
 * Seaded → Köök gets a row «Päris tellimused (LIVE)» with a switch that clicks the same hidden buttons (same native read-only LIVE handler).
 * 20.70.2 (owner 26.12 «Давай точку на лого»): the dot is a mark on the corner of the logo (#pp2063-mark, head-v20630.css), Peetri and
 * Pappa alike. #pp1964-dot is hidden but stays in the DOM: site-v1884.js places «Kodulehel KINNI» by it.
 * 21.0.6 (owner 27.12 «Там где у нас значок онлайн на кухне сделай кликабельным», «Нажатие включает и выключает»): on Tellimused a tap on the
 * logo with the dot is the same LIVE switch as in Seaded. On is instant, off asks once (without LIVE the kitchen sees no new orders).
 * On the other pages the logo still leads to Tellimused (ui-v1912). LIVE off = grey dot, LIVE on without connection = red.
 * Display only: no requests, no polling of its own, writes only when a value changes, no animation. */
(()=>{'use strict';
const $=id=>document.getElementById(id);
function net(){
 const m=$('pp172-mode');
 if(!navigator.onLine||!m)return'bad';
 if((m.dataset.state||'demo')!=='live')return'bad';
 return m.dataset.pp1722==='bad'?'bad':'ok';
}
const isLive=()=>document.body.classList.contains('live-active');
function dot(){
 const right=document.querySelector('.topbar .top-right');if(!right)return null;
 let d=$('pp1964-dot');
 if(!d){d=document.createElement('span');d.id='pp1964-dot';d.className='pp1964-dot';d.setAttribute('role','status');}
 const clock=$('pp1722-clock')||$('clock');
 if(d.parentElement!==right||(clock&&clock.parentElement===right&&d.nextElementSibling!==clock))clock&&clock.parentElement===right?right.insertBefore(d,clock):right.append(d);
 return d;
}
function sw(){
 let i=$('pp1964-live');if(i)return i;
 const wl=$('pp174-wakelock'),anchor=wl&&wl.closest('.pp163-setting-row');if(!anchor)return null;
 const row=document.createElement('div');row.id='pp1964-row';row.className='pp163-setting-row pp174-setting-row pp1964-row';
 row.innerHTML='<div><strong>Päris tellimused (LIVE)</strong><small>Sees = tellimused kodulehelt, täpp logol roheline. Väljas = OFFLINE näidised, täpp hall. Sama teeb vajutus logole.</small></div><label><input type="checkbox" id="pp1964-live"><span>Sees</span></label>';
 anchor.after(row);
 return $('pp1964-live');
}
const look=()=>isLive()?net():'off',WORD={ok:'ühendus olemas',bad:'ühendus puudub',off:'päris tellimused on välja lülitatud'};
function logo(s){
 const l=document.querySelector('.shell>header.topbar .brandgroup .pp116-logo');if(!l)return;
 if(l.dataset.net!==s){l.dataset.net=s;const t=(l.classList.contains('pp1848-logo')?'Pappa Pizza':'Peetri Pizza')+' — '+WORD[s];l.alt=t;l.title=t;l.setAttribute('role','button');l.tabIndex=0;l.setAttribute('aria-pressed',String(s!=='off'));}
 let m=$('pp2063-mark');if(!m){m=document.createElement('span');m.id='pp2063-mark';m.setAttribute('aria-hidden','true');l.after(m);}
 if(m.dataset.net!==s)m.dataset.net=s;
 const x=l.offsetLeft+l.offsetWidth-11+'px',y=l.offsetTop+l.offsetHeight-11+'px';
 if(m.style.left!==x)m.style.left=x;if(m.style.top!==y)m.style.top=y;
}
let busy=false;
function tick(){
 const s=net(),d=dot();logo(look());
 if(d&&d.dataset.net!==s){d.dataset.net=s;const t=s==='ok'?'Ühendus olemas':'Ühendus puudub';d.title=t;d.setAttribute('aria-label',t);}
 const i=sw();
 if(i&&!busy&&i.checked!==isLive())i.checked=isLive();
}
function set(on){
 if(on===isLive()||busy)return;
 busy=true;
 document.querySelector('#pp172-mode button[data-mode="'+(on?'live':'demo')+'"]')?.click();
 setTimeout(()=>{busy=false;tick();},700);
}
let ask=null;
function close(){if(ask)ask.hidden=true;}
function question(){
 if(!ask){
  ask=document.createElement('div');ask.id='pp210600-off';ask.className='pp174-confirm';ask.hidden=true;
  ask.innerHTML='<div class="pp174-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="pp210600-t"><h3 id="pp210600-t">Lülitan päris tellimused välja?</h3><p>Uusi tellimusi siis tahvlile ei tule.</p><div class="pp174-confirm-actions"><button type="button" class="secondary" data-pp210600="no">Jäta sisse</button><button type="button" data-pp210600="off">Lülita välja</button></div></div>';
  document.body.append(ask);
 }
 ask.hidden=false;ask.querySelector('[data-pp210600=no]').focus();
}
function press(){
 if(busy)return;
 if(isLive()){question();return;}
 set(true);try{typeof toast==='function'&&toast('Päris tellimused on sees');}catch(_){}
}
// the dot hangs over the corner of the logo, so the tap zone is a little larger than the picture
function hit(e){
 const l=document.querySelector('.shell>header.topbar .brandgroup .pp116-logo');if(!l||!(e.target instanceof Element))return false;
 if(e.target===l)return true;
 if(!e.target.closest('.shell>header.topbar')||e.target.closest('button,a,input,select'))return false;
 const r=l.getBoundingClientRect();
 return r.width>0&&e.clientX>=r.left&&e.clientX<=r.right+8&&e.clientY>=r.top&&e.clientY<=r.bottom+10;
}
// own listeners on window capture (live-status-v155 stops clicks on document)
window.addEventListener('click',e=>{
 const b=e.target instanceof Element&&e.target.closest('#pp210600-off');
 if(b){const a=e.target.closest('[data-pp210600]');if(a||e.target===b){close();if(a&&a.dataset.pp210600==='off')set(false);}return;}
 // e.pp1912: this tap has just brought the cook back to Tellimused from another page
 if(!e.pp1912&&document.body.classList.contains('pp-orders-view')&&hit(e))press();
},true);
window.addEventListener('keydown',e=>{
 if(e.key==='Escape'){close();return;}
 if((e.key==='Enter'||e.key===' ')&&e.target instanceof Element&&e.target.matches('header.topbar .pp116-logo')){e.preventDefault();e.target.click();}
});
window.addEventListener('change',e=>{
 if(!(e.target instanceof Element)||e.target.id!=='pp1964-live')return;
 set(e.target.checked);
},true);
new MutationObserver(tick).observe(document.body,{attributes:true,attributeFilter:['class']});
for(const ev of['pp150:live-synced','pp150:live-failed','pp150:live-stopped','online','offline'])window.addEventListener(ev,()=>setTimeout(tick,0));
const go=()=>{tick();setInterval(tick,1000);};
document.readyState==='loading'?document.addEventListener('DOMContentLoaded',go):go();
window.addEventListener('resize',()=>requestAnimationFrame(tick));
window.PP1964={tick,net};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == sound-v19680.js == */
try{
/* Peetri Pizza v19.68 — kitchen sounds calmer (owner 19.12: «коллеги сказали раздражает»).
 * Sound engine itself: sound-v141.js (soft default tone, no squashing compressor, own sound per event).
 * This layer only adds pack item 5: a short quiet click when Võta vastu / Valmis / Üle antud / Alusta is pressed,
 * so the cook hears the tap went through. Switch in Seaded → Heli («Klõps nupu vajutamisel»), on by default.
 * Listens on window in capture (live-status-v155 stops propagation on document). Never blocks or changes the click.
 */
(function(){
 'use strict';
 if(window.PP19680S)return;
 const KEY='pp19680-tap';
 const on=()=>{try{const v=JSON.parse(localStorage.getItem(KEY));return v===null?true:!!v}catch(_){return true}};
 const RX=/^(võta vastu|valmis|üle antud|alusta)/i;
 window.addEventListener('click',e=>{
  try{
   if(!on())return;
   const b=e.target&&e.target.closest&&e.target.closest('button');
   if(!b||b.disabled||!b.closest('#ordersPage,#pp1711-pickup,.pp1857-box,dialog'))return;
   const t=(b.textContent||'').replace(/[^\p{L}\s]/gu,' ').replace(/\s+/g,' ').trim();
   if(RX.test(t))window.PPSound?.play?.('tap');
  }catch(_){}
 },true);
 function addRow(){
  if(document.getElementById('pp19680-tap'))return;
  const box=document.querySelector('#settingsPage .pp145-smart-audio');if(!box)return;
  const lab=document.createElement('label');lab.className='pp145-check';
  const inp=document.createElement('input');inp.type='checkbox';inp.id='pp19680-tap';inp.checked=on();
  inp.addEventListener('change',()=>{try{localStorage.setItem(KEY,JSON.stringify(inp.checked))}catch(_){}if(inp.checked)window.PPSound?.preview?.('tap');});
  lab.append(inp,' Klõps nupu vajutamisel');
  const rep=document.getElementById('pp145-repeat-enabled')?.closest('label');
  if(rep&&rep.parentNode===box)rep.after(lab);else box.prepend(lab);
  try{window.PP1889S?.apply?.()}catch(_){}
 }
 function start(){addRow();if(!document.getElementById('pp19680-tap'))setTimeout(start,800);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP19680S={on};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == cards-v19680.js == */
try{
/* Peetri Pizza 19.70.0 — kitchen cards, owner 20.12 «Делаем все» (cards pack of six, 4 stays full text):
 * 1) the action row («sum · print · Alusta/Valmis», million-v1956 sticky) sticks to the screen bottom ONLY on a card taller
 *    than the screen (class pp19680-tall). A half-visible short card no longer lays its button over its own pizzas.
 * 3) «Half and half» → «Pool ja pool»; each half «½ Margherita + jalapeño − sibul» becomes: ½ · name · green «+ X» · red «− X».
 * 6) a real allergy in the customer note (allerg…, pähkl…, laktoos…, орех…) → one solid red strip «⚠ ALLERGIA · …» on top
 *    of the card. «ilma sibul» or a gluten-free pizza alone do not raise it (they keep the red marks of 17.17).
 * Display only: no requests, nothing stored, order data untouched. No animation. Same MO → rAF pattern as million-v1956,
 * so settle-v1873 runs it in the same frame as the other card layers. */
(function(){
 'use strict';
 if(window.PP19680)return;
 const HALF_NAME=/^\s*half\s*(and|&|n)\s*half\s*$/i;
 const ALLERGY=/(allerg\p{L}*|аллерг\p{L}*|pähke?l\p{L}*|maapähke?l\p{L}*|орех\p{L}*|арахис\p{L}*|целиак\p{L}*|ts[öo]liaak\p{L}*|co?eliac\p{L}*|лактоз\p{L}*|laktoos\p{L}*|lactose\p{L}*|piimavaba\p{L}*|munavaba\p{L}*|peanut\p{L}*|\bnuts?\b)/giu;
 const JUST_ALLERGY=/^(allerg|аллерг)/i;
 const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));

 // 1 — tall cards only
 function tall(card){
  const head=document.querySelector('.topbar,header')?.getBoundingClientRect().height||70;
  const on=card.getBoundingClientRect().height>window.innerHeight-head-24;
  if(card.classList.contains('pp19680-tall')!==on)card.classList.toggle('pp19680-tall',on);
 }

 // 3 — halves
 function halves(card){
  for(const n of card.querySelectorAll('.pp177-name')){if(HALF_NAME.test(n.textContent||'')&&n.textContent!=='Pool ja pool')n.textContent='Pool ja pool';}
  for(const h of card.querySelectorAll('.pp177-mod.pp19210-half:not([data-pp19680])')){
   const raw=(h.textContent||'').replace(/^\s*½\s*:?\s*/,'').trim();
   const parts=raw.split(/\s+(?=[+−-]\s)/);
   const name=parts.shift()||'';
   const chips=parts.map(p=>{const minus=/^[−-]/.test(p);const v=p.replace(/^[+−-]\s*/,'').trim();return v?`<span class="pp19680-${minus?'minus':'plus'}">${minus?'−':'+'} ${esc(v)}</span>`:'';}).join('');
   h.innerHTML=`<span class="pp19680-half-mark">½</span><b>${esc(name)}</b>${chips}`;
   h.dataset.pp19680='1';
  }
 }

 // 6 — allergy strip
 function allergy(card){
  const note=Array.from(card.querySelectorAll('.customer-note')).map(n=>n.textContent||'').map(t=>window.PPAlert&&PPAlert.none?PPAlert.none(t):t).join(' ');
  const found=[];ALLERGY.lastIndex=0;
  for(const m of note.matchAll(ALLERGY)){const w=m[0].toLocaleUpperCase('et-EE');if(!found.includes(w))found.push(w);}
  let el=card.querySelector(':scope>.pp19680-allergy');
  if(!found.length){if(el)el.remove();return;}
  const what=found.filter(w=>!JUST_ALLERGY.test(w)).slice(0,3);
  const tx='⚠ ALLERGIA'+(what.length?' · '+what.join(' · '):'');
  if(!el){el=document.createElement('div');el.className='pp19680-allergy';el.setAttribute('role','note');card.prepend(el);}
  if(el.textContent!==tx)el.textContent=tx;
 }

 function run(){
  for(const c of document.querySelectorAll('#ordersPage .ordercard')){
   try{halves(c)}catch(_){}
   try{allergy(c)}catch(_){}
   try{tall(c)}catch(_){}
  }
  // 20.16: ready cards (waiting for the customer) say «Pool ja pool» with the same ½ lines too
  for(const c of document.querySelectorAll('#ordersPage #pp1711-pickup .pp1711-copy'))try{halves(c)}catch(_){}
 }
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;run();});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  window.addEventListener('resize',later);
  run();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP19680={run:run};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == swap-v19780.js == */
try{
/* Peetri Pizza 19.78.0 — owner 23.12 (photo of Kolde): «Замену сыра как-то можно в другое место а то там светофор 🚥».
 * The cheese / sauce swap chip (card-v1870 «⇄ JUUST MOZZARELLA», card-v1834 «⇄ KASTE BBQ») sat yellow in the same row
 * as the green «+ X» and red «− X». Now it stands on the pizza name line, after the name, as one calm dark-outlined chip
 * (cards-v19780.css, ::after from data-pp19780-swap); the chip in the + / − row is only hidden (class pp19780-moved).
 * The name's text and children are not touched (other layers read and rewrite .pp177-name). Extra sauce «+ KASTE» stays.
 * Display only: no requests, nothing stored. MO → rAF like the other card layers, so settle-v1873 runs it in the same frame. */
(function(){
 'use strict';
 if(window.PP19780Swap)return;
 function run(){
  const byName=new Map();
  for(const m of document.querySelectorAll('#ordersPage .pp177-mods>.pp1870-cheese')){
   if((m.querySelector('i')?.textContent||'').trim()!=='⇄')continue;
   const name=m.closest('.product-line')?.querySelector('.pp177-name');if(!name)continue;
   const t=[m.querySelector('small')?.textContent,m.querySelector('b')?.textContent].map(v=>String(v||'').trim()).filter(Boolean).join(' ').toLocaleUpperCase('et-EE');
   if(!t)continue;
   if(!byName.has(name))byName.set(name,[]);byName.get(name).push('⇄\u00a0'+(t.length>16?t:t.replace(/ /g,'\u00a0'))); // 20.16: a long one may wrap between words, it was cut inside a word
   // 19.92: one swap never breaks in two lines
   if(!m.classList.contains('pp19780-moved'))m.classList.add('pp19780-moved');
  }
  for(const [name,list] of byName){const v=list.join('   ');if(name.dataset.pp19780Swap!==v)name.dataset.pp19780Swap=v;}
  for(const n of document.querySelectorAll('#ordersPage .pp177-name[data-pp19780-swap]'))if(!byName.has(n))delete n.dataset.pp19780Swap;
 }
 let queued=false;
 function later(){if(queued)return;queued=true;requestAnimationFrame(()=>{queued=false;try{run()}catch(_){}});}
 function watch(){
  const root=document.getElementById('ordersPage');if(!root)return false;
  new MutationObserver(later).observe(root,{childList:true,subtree:true});
  window.addEventListener('pp145:orders',later);
  run();return true;
 }
 if(!watch())document.addEventListener('DOMContentLoaded',watch,{once:true});
 window.PP19780Swap={run};
})();
}catch(e){setTimeout(function(){throw e;});}
/* == kitchen-v19920.js == */
try{
/* Peetri Pizza 19.92.0 — kitchen design pack, point 3 (owner 24.12): «Valmistamisel» in two columns on a wide screen.
 * The cards stay in #activeOrders in the same order (app-core renders and patches them there); only their grid place is
 * written here: the next card goes under the shorter column, so the two most urgent are always on top.
 * Off: remove «pp-k3» from the class of <html> in dashboard.php. No requests, nothing stored, no animation. */
(function(){
 'use strict';
 const root=document.documentElement;
 if(window.PP19920||!root.classList.contains('pp-k3'))return;
 const MIN=1280,GAP=20;
 let cols=null,box=null,ro=null;const seen=new Set();
 const set=(e,k,v)=>{if(e.style.getPropertyValue(k)!==v)e.style.setProperty(k,v);};
 function clear(){delete box.dataset.k3;for(const c of box.children){c.style.removeProperty('grid-column');c.style.removeProperty('grid-row');}}
 function layout(){
  const w=cols.offsetWidth;if(!w)return; // the page is hidden: keep what there is
  const on=root.classList.contains('pp-k3')&&w>=MIN&&!root.classList.contains('pp1763-col');
  const was=root.classList.contains('pp-k3-on');
  if(was!==on)root.classList.toggle('pp-k3-on',on);
  const cards=[...box.children].filter(c=>c.classList.contains('ordercard'));
  for(const c of seen)if(!cards.includes(c)){ro.unobserve(c);seen.delete(c);}
  for(const c of cards)if(!seen.has(c)){ro.observe(c);seen.add(c);}
  if(!on||!cards.length){clear();return;}
  if(box.dataset.k3!=='1')box.dataset.k3='1';
  const h=cards.map(c=>Math.ceil(c.offsetHeight)); // read all first, then write
  const end=[1,1];
  cards.forEach((c,i)=>{
   if(!h[i])return;
   const k=end[0]<=end[1]?0:1;
   set(c,'grid-column',String(k+1));set(c,'grid-row',end[k]+' / span '+(h[i]+GAP));
   end[k]+=h[i]+GAP;
  });
  if(was!==on)try{window.PP1745?.tick()}catch(_){} // long names are fitted to the new card width
 }
 const safe=()=>{try{layout()}catch(_){}};
 let q=false;
 function later(){if(q)return;q=true;requestAnimationFrame(()=>{q=false;safe();});}
 function start(){
  box=document.getElementById('activeOrders');cols=box&&box.closest('.columns');if(!cols)return;
  ro=new ResizeObserver(safe); // runs before paint: a card that grew never lies over the next one
  ro.observe(cols);
  new MutationObserver(()=>{safe();later();}).observe(box,{childList:true});
  new MutationObserver(later).observe(root,{attributes:true,attributeFilter:['class']});
  safe();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP19920={layout:safe};
})();
}catch(e){setTimeout(function(){throw e;});}
