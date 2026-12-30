/* v15.5. A separate internal status layer, never an upstream Peetri Pizza write. */
(()=>{'use strict';
const endpoint='api/kitchen-status.php';
const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
let records={},connected=false, busy=false, outstanding=new Set(),lastError='';
const enabled=()=>document.body.classList.contains('live-active');
const writable=()=>enabled()&&!document.body.classList.contains('live-connection-error')&&Number(window.pp155LiveFreshAt)>0&&(Date.now()-Number(window.pp155LiveFreshAt)<30000);
const stateRank={new:0,active:1,done:2};
const hud=document.createElement('div');hud.className='pp153-hud';hud.innerHTML='<div><strong>🔒 Köögisisene olek</strong><span id="pp153-connection" role="status">Ühenduse kontroll…</span></div><p>Siin märgitud <b>Valmistamisel / Valmis</b> salvestuvad meie serverisse ja sünkroonitakse töötajate vahel. <b>KLIENT EI NÄE NEID MUUDATUSI</b> enne ametliku API kirjutusõiguse ühendamist.</p><button type="button" id="pp153-refresh">↻ Värskenda köögi olekuid</button>';
document.getElementById('ordersPage')?.querySelector('.sourcebar')?.after(hud);
const statusNode=document.getElementById('pp153-connection');
function status(message,error=false){lastError=error?message:'';statusNode.textContent=message;statusNode.dataset.error=error?'yes':'no';}
// 18.46.3 owner: «Жмут но ничего не происходит». The status line above lives in a hidden box, so a refused or failed
// press looked like nothing. Now: a big message on screen + a technical reason code in the error journal (no order data).
function tell(msg){try{typeof toast==='function'?toast(msg):null}catch(_){}
 let b=document.getElementById('pp18463-msg');if(!b){b=document.createElement('div');b.id='pp18463-msg';b.setAttribute('role','alert');document.body.appendChild(b);}
 b.textContent=msg;b.hidden=false;clearTimeout(tell.t);tell.t=setTimeout(()=>{b.hidden=true},6000);}
function report(code){try{fetch('api/client-log.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({kind:'manual',message:'press:'+code,source:'live-status',line:0,release:document.querySelector('meta[name="peetri-release"]')?.content||'',mode:'live'})}).catch(()=>{})}catch(_){}}
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
// Wait (max ~14 s) for fresh LIVE data and a server connection instead of refusing the press.
async function waitReady(){const t0=Date.now();let asked=false;
 while(Date.now()-t0<14000){if(writable()&&connected)return true;
  if(!asked){asked=true;try{typeof refreshLive==='function'&&refreshLive()}catch(_){}}
  if(!connected)await pull(false);await sleep(700);}
 return writable()&&connected;}
function overlay(o){
 const orig=o.status,rec=records[o.id],local=rec?.status;
 if(!local||!Object.prototype.hasOwnProperty.call(stateRank,local)||!Object.prototype.hasOwnProperty.call(stateRank,orig))return {...o,officialStatus:orig};
 const effective=stateRank[local]>stateRank[orig]?local:orig;
 const internal=effective!==orig;
 const prep=!o.preorder&&Number(rec.prep_until)>0&&effective!=='done'?{deadline:Number(rec.prep_until),minutes:Number(rec.prep_minutes)||o.minutes,deadlineSource:'kitchen'}:{}; // v17.37: time chosen at Võta vastu
 return {...o,...prep,officialStatus:orig,status:effective,internalStatus:internal,
  completed:internal&&effective==='done'&&rec.ready_at?Date.parse(rec.ready_at)||o.completed:o.completed};
}
window.PPKitchenStatus={overlay, ready:()=>connected&&writable(), revision:id=>records[id]?.revision||0, get:id=>records[id], pull};
// 20.16: every request has a time limit. One hanging answer (Wi-Fi change) kept «busy» forever and stopped LIVE: new orders did not appear.
async function timed(url,opt,ms){const c=new AbortController(),t=setTimeout(()=>c.abort(),ms);
 try{const r=await fetch(url,{...opt,signal:c.signal});const data=await r.json();return {ok:r.ok,status:r.status,data};}
 catch(e){throw e&&e.name==='AbortError'?new Error('server ei vasta'):e}finally{clearTimeout(t)}}
// 20.16: a press whose answer was lost may still be saved. It is kept here until the server list tells; if it was saved, the same
// steps follow as after a normal answer (ticket, peetripizza.ee), see launch-v1833.
const unsure=new Map();let writes=0;
function settle(){for(const [id,u] of unsure){unsure.delete(id);const r=records[id];
 if(r&&r.status===u.next&&Number(r.revision)===u.expected+1&&Date.now()-u.at<300000){
  window.dispatchEvent(new CustomEvent('pp201600:recovered',{detail:{id,status:u.next,from:u.from,prep_minutes:u.prep}}));
  window.dispatchEvent(new CustomEvent('pp155:status-saved',{detail:{id,status:u.next}}));}}}
async function pull(updateView=true){if(busy)return false;busy=true;const w=writes;
 try{const response=await timed(endpoint,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}},8000);
  if(!response.ok)throw new Error('HTTP '+response.status);const data=response.data;
  if(w!==writes)return true; // 20.16: read before a press was saved, answered after it: old news
  if(!data.ok||!data.records||typeof data.records!=='object'||Array.isArray(data.records))throw new Error('Vigane vastus');
  const before=JSON.stringify(records);records=data.records;connected=true;settle();
  status('● Serveriga ühendatud · töötajate vahel sünkroonis');
  if(updateView&&before!==JSON.stringify(records)&&enabled())window.pp153UpdateKitchenUI?.();
  return true;
 }catch(e){connected=false;status('⚠ Köögi olekusünkroon ei tööta ('+e.message+')',true);return false}
 finally{busy=false;}}
const refreshBtn=document.getElementById('pp153-refresh');refreshBtn?.addEventListener('click',()=>pull());
document.addEventListener('click',async e=>{
 let button=e.target.closest('button[data-kitchen-action]');if(!button)return;
 e.preventDefault();e.stopImmediatePropagation();
 const id=button.dataset.id,next=button.dataset.kitchenAction;
 if(!enabled()){tell('Lülita üleval LIVE sisse, siis saab tellimusi märkida.');report('not-live');return;}
 if(!id||!/^live-[a-f0-9]{24}$/.test(id)||!['active','done'].includes(next)){report('bad-id');return;}
 if(outstanding.has(id))return;
 if(next==='done'&&!confirm('Kas tellimus on valmis? See muudab ainult KÖÖGI olekut, mitte kliendi tellimust.'))return;
 if(next==='active'&&records[id]?.status==='done'&&!confirm('Tühistada valmis märge? Ainult köögi olek muutub.'))return;
 if(!writable()||!connected){
  outstanding.add(id);const label=button.textContent;button.textContent='⌛ Ühendan…';report(!connected?'wait-server':'wait-live');
  const ok=await waitReady();outstanding.delete(id);if(button.isConnected)button.textContent=label;
  if(!ok){status('⚠ LIVE pole aktiivne või tellimuste andmed on aegunud. Muudatust ei salvestatud.',true);tell('EI SALVESTUNUD: internet või LIVE ühendus puudub. Proovi uuesti.');report('refused-stale');return;}
  if(!button.isConnected){const again=document.querySelector('button[data-kitchen-action="'+next+'"][data-id="'+id+'"]');if(again)button=again;}
 }
 const raw=window.pp153RawLiveOrders?.find(o=>o.id===id);
 if(!raw){status('⚠ Tellimust ei leitud',true);tell('Tellimust ei leitud. Oota 10 sekundit ja proovi uuesti.');report('no-order');return;}
 outstanding.add(id);button.disabled=true;button.dataset.pp155Saving='yes';button.textContent='⌛ Salvestan…';
 const expected=records[id]?.revision||0,prep=next==='active'&&Number.isInteger(window.PP1737?.take?.(id))?window.PP1737.last:null,from=overlay(raw).status;let tries=0;
 try{let response;
  for(let go=0;;go++){
   try{response=await timed(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({id,status:next,official_status:raw.status,expected_revision:expected,...(prep!==null?{prep_minutes:prep}:{})})},12000);break;}
   catch(lost){ // no answer: ask the server what it has, then try once more (the revision number makes a second try safe)
    writes++;tries++;unsure.set(id,{next,expected,prep,from,at:Date.now()});
    for(let i=0;busy&&i<40;i++)await sleep(100);
    const known=await pull(false);
    if(known&&records[id]?.status===next&&Number(records[id].revision)===expected+1)return; // it was saved: settle() did the rest
    if(go||!known)throw lost;
   }
  }
  const data=response.data;
  if(!response.ok){if(response.status===409&&data.records){records=data.records;
   if(tries&&records[id]?.status===next&&Number(records[id].revision)===expected+1){writes++;unsure.set(id,{next,expected,prep,from,at:Date.now()});settle();return;} // the first try was saved after all
   window.pp153UpdateKitchenUI?.();throw new Error('Teine töötaja muutis tellimust. Andmed värskendatud')}throw new Error(data.error||'HTTP '+response.status);}
  writes++;unsure.delete(id);records=data.records;status('● Salvestatud köögi serverisse · kliendile EI SAADETA');window.pp153UpdateKitchenUI?.();window.dispatchEvent(new CustomEvent('pp155:status-saved',{detail:{id,status:next}}));
 }catch(error){await pull(false);status('⚠ Muudatuse vastus puudub või ebaõnnestus: '+error.message+'. Serveri olek kontrollitud; vajadusel vaata uuesti.',true);tell(unsure.has(id)?'Ühendus katkes. Vaata 10 sekundi pärast, kas tellimus liikus edasi.':'EI SALVESTUNUD: '+(window.PP2140?.why(error.message)||error.message)+'. Proovi uuesti.');report('fail:'+String(error.message||'').slice(0,40));button.disabled=false;}
 finally{outstanding.delete(id);delete button.dataset.pp155Saving;window.pp153UpdateKitchenUI?.();}
},true);
window.addEventListener('pp150:live-stopped',()=>{hud.hidden=true});
window.addEventListener('pp150:live-synced',()=>{hud.hidden=false});
setInterval(()=>{if(enabled()&&!document.hidden)pull(true)},5000);
window.addEventListener('focus',()=>{if(enabled())pull(true)});
hud.hidden=true;
})();
