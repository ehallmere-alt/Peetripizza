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
 const KS='pp1822-station:'+loc,KH='pp1822-hub:'+loc,KA='pp1824-accept-auto:'+loc;
 const get=k=>{try{return localStorage.getItem(k)==='1'}catch(_){return false}};
 const set=(k,v)=>{try{v?localStorage.setItem(k,'1'):localStorage.removeItem(k)}catch(_){}};
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const dev=()=>{let d='';try{d=localStorage.getItem('pp1714-device')||''}catch(_){}return (d||'Koogi arvuti').replace(/[^A-Za-z0-9 ._-]/g,'').slice(0,24)||'Koogi arvuti';};
 let station=get(KS),hub=get(KH)&&!station,autoAccept=get(KA)&&hub,busy=false,lastPrinted='',timer=null,lastSeen=null;
 const accepting=new Set();
 const oldAuto=()=>!!$('pp169-auto-print')?.checked;

 async function api(body){
  const c=new AbortController(),t=setTimeout(()=>c.abort(),10000);
  try{
   const r=await fetch('api/print-queue-v1822.php',body?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body),signal:c.signal}:{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:c.signal});
   const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));return j;
  }finally{clearTimeout(t)}
 }

 /* Tablet: send instead of printing here */
 async function send(details,kind){
  try{
   const j=await api({action:'enqueue',kind:kind||'manual',details});
   const age=j.station_seen_ago;
   if(age===null||age===undefined||age>30)say('Saadetud, aga köögi arvuti ei vasta. Ava seal rakendus.');
   else say('Saadetud köögi printerisse');
   status();return true;
  }catch(e){say('Ei saanud saata köögi printerisse. Proovi uuesti.');return false;}
 }
 async function afterAccepted(details){
  if(!autoAccept||!hub||station||oldAuto()||!details||!Array.isArray(details.items))return;
  const id=String(details.id||'');
  if(!/^(?:live-[a-f0-9]{24}|demo-[a-z0-9-]{1,24})$/.test(id)||accepting.has(id))return;
  accepting.add(id);
  try{await send(details,'auto');}finally{accepting.delete(id);}
 }
 window.addEventListener('pp155:status-saved',e=>{
  if(e.detail?.status!=='active'||!document.body.classList.contains('live-active'))return;
  const order=window.PPPrint169?.fromRaw?.(String(e.detail.id||''));
  if(order)afterAccepted(order);
 });
 window.addEventListener('pp1824:demo-accepted',e=>{
  if(document.body.classList.contains('live-active'))return;
  afterAccepted(e.detail);
 });
 function wrap(){
  const P=window.PPPrint169;if(!P||P.__pp1822)return !!P;
  const orig=P.printManual.bind(P);
  P.printManual=function(details){
   if(!hub||!details||!Array.isArray(details.items))return orig(details);
   const mon=window.PPPrintMonitor;
   if(mon&&details.id){mon.manual(details,kind=>send(details,kind));return;}
   send(details,'manual');
  };
  P.__pp1822=true;return true;
 }
 (function tryWrap(n){if(!wrap()&&n<120)setTimeout(()=>tryWrap(n+1),500);})(0);

 /* Kitchen computer: take tickets from the queue and print them */
 async function poll(){
  if(!station||busy||document.hidden)return;
  const P=window.PPPrint169;if(!P||typeof P.print!=='function')return;
  busy=true;
  try{
   const j=await api({action:'next',station:dev()});lastSeen=Date.now();
   if(j.job&&j.job.details){
    const d=Object.assign({},j.job.details,{viaHub:true});
    let ok=false;try{ok=P.print(d,j.job.kind||'manual')!==false}catch(_){ok=false}
    if(ok)lastPrinted=(d.number||'')+' · '+new Date().toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit'});
    // Spooler/browser submission is not physical-paper confirmation. Failed acknowledgements are never auto-retried.
    await api({action:'done',job:j.job.id,printed:ok}).catch(()=>{});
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
  if(!station&&!hub){el.textContent='';return;}
  try{
   const j=await api(null),a=j.station_seen_ago;
   const extra=(j.waiting?' Ootel: '+j.waiting+'.':'')+(j.needs_review?' Kontrolli printerit: '+j.needs_review+' ebakindlat tšekki. Ära prindi automaatselt uuesti.':'');
   if(station)el.textContent='Köögi printeri arvuti: '+(lastSeen?'ühendatud.':'ühendan…')+(lastPrinted?' Viimane #'+lastPrinted+' (saadetud brauseri printimisse; paberväljund vajab kontrolli).':'')+extra;
   else el.textContent=(a!==null&&a!==undefined&&a<=30?'Köögi arvuti on ühenduses.':'Köögi arvuti ei vasta. Ava seal rakendus ja lülita sisse „See arvuti on köögi printer”.')+extra;
  }catch(_){el.textContent='Printeri järjekorra olek pole saadaval. Kontrolli ühendust.';}
 }
 function ui(){
  const box=document.querySelector('#settingsPage .pp169-print-settings');if(!box||$('pp1822-station'))return;
  const a=row('pp1822-station','See arvuti on köögi printer','Lülita sisse arvutis, mille külge on printer ühendatud. Tahvlite tšekid prinditakse siin.');
  const b=row('pp1822-hub','Prindi köögi arvutis','Lülita sisse tahvlis. „Prindi” saadab tšeki köögi arvuti printerisse.');
  const c=row('pp1824-auto-accept','Prindi pärast „Võta vastu”','Väljas vaikimisi. Ainult selle tahvli vastuvõetud tellimused. Korduvtrükki ei tehta automaatselt.');
  const s=document.createElement('div');s.id='pp1822-status';s.className='pp1822-status';s.setAttribute('role','status');
  const first=box.querySelector('.settingsrow');first?first.before(a,b,c,s):box.append(a,b,c,s);
  const ia=a.querySelector('input'),ib=b.querySelector('input'),ic=c.querySelector('input');ia.checked=station;ib.checked=hub;ic.checked=autoAccept;
  ia.addEventListener('change',()=>{station=ia.checked;set(KS,station);if(station){hub=false;ib.checked=false;set(KH,false);autoAccept=false;ic.checked=false;set(KA,false);}run();status();});
  ib.addEventListener('change',()=>{hub=ib.checked;set(KH,hub);if(hub){station=false;ia.checked=false;set(KS,false);run();}else{autoAccept=false;ic.checked=false;set(KA,false);}status();});
  ic.addEventListener('change',()=>{
   if(ic.checked&&(!hub||station||oldAuto())){
    ic.checked=false;say('Lülita tahvlis sisse „Prindi köögi arvutis” ja lülita vana automaatprint välja.');return;
   }
   if(ic.checked&&!confirm('Kas lubada pärast „Võta vastu” automaatne tšekk köögi printerisse? Kontrolli kõigepealt DEMO-tellimusega.')){ic.checked=false;return;}
   autoAccept=ic.checked;set(KA,autoAccept);status();
  });
  status();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ui,{once:true});else ui();
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&station)poll()});
 setInterval(()=>{ui();if(hub&&document.querySelector('#settingsPage.active'))status();},15000);
 run();
 window.PP1822={send,poll,state:()=>({station,hub,autoAccept,busy,lastPrinted})};
})();
