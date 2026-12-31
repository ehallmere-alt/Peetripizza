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
