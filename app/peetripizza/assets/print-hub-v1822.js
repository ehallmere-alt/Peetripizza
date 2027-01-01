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
