/* Peetri Pizza v18.33 — Halduskeskus → Peetri Pizza koduleht: what "Võta vastu" / "Valmis" would send (dry run). Read only. */
(()=>{'use strict';
const $=id=>document.getElementById(id);
const REASON={
 would_send:'Saaks saata',
 not_applied:'Sait vastas OK, aga ei jätnud meelde', // v19.36
 status_conflict:'Kodulehel on tellimus juba teises olekus',
 order_not_found:'Tellimust saidi nimekirjast ei leitud',
 ambiguous_order:'Sama tellimus leiti kaks korda',
 secure_id_missing:'Saidi tellimusel puudub tunnus',
 invalid_order_schema:'Saidi andmed olid teistsugused kui oodatud',
 unknown_serving:'Tundmatu tellimuse liik (mitte kaasa ega kuller)',
 branch_mismatch:'Sisse on logitud teise pitsarestorani alla',
 kitchen_session_required:'Köögi sisselogimine on aegunud',
 official_action_unavailable:'Peetri Pizza koduleht ei vastanud',
 invalid_wait_time:'Ooteaeg puudub või on vale',
 curl_unavailable:'Serveris puudub ühendus veebiga (cURL)',
 rejected:'Peetri Pizza koduleht keeldus',
 delivery_manual:'Kulleriga Võta vastu: kuller valitakse Peetri paneelis',
 not_verified:'Saadetud, aga sait ei näidanud uut olekut',
 write_rejected:'Peetri Pizza koduleht keeldus',
 write_unknown:'Vastust ei tulnud: kontrolli Peetri paneelis',
 action_in_progress:'Topeltvajutus',
 wolt_unavailable:'Wolt Drive ei andnud kullerit',
 wolt_over_60:'Wolt Drive: valmistusaeg üle 60 min',
 not_on_site:'Kodulehel sellist aega pole (ainult 10, 15, 20, 30, 40 … 90)'
};
const ACT={confirm:'Võta vastu',ready:'Valmis',complete:'Üle antud',wait:'Ooteaeg',open:'Kodulehel avatud',close:'Kodulehel kinni',otsas:'Otsas kodulehel',notsold:'Ei müü (Robinsoni OS)'};
const hm=s=>{const d=new Date(s);return isNaN(d)?'—':new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(d);};
const day=s=>{const d=new Date(s);return isNaN(d)?'':new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',day:'2-digit',month:'2-digit'}).format(d);};
let busy=false;
async function load(){
 if(busy)return;busy=true;$('refresh').disabled=true;$('problem').textContent='';
 try{
  const r=await fetch('api/official-dryrun-v1833.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  if(r.status===401){location.href='./?aegus=1';return;}
  const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));
  const s=j.summary||{};
  $('pp1833-today').textContent=String(s.today||0);$('pp1833-ok').textContent=String(s.would_send||0);$('pp1833-bad').textContent=String(s.problems||0);
  $('pp1833-state').textContent=statusOn?'Tellimused: SEES':'Tellimused: VÄLJAS';
  $('pp1833-why').textContent=!s.total?'Proove veel pole. Need tekivad, kui LIVE-tellimusel vajutatakse „Võta vastu” või „Valmis” või muudetakse ooteaega.'
   :(s.problems?'Osa proove ei sobiks. Vaata allpool põhjust.':'Kõik proovid sobiksid. Järgmine samm: üks testtellimus koos omanikuga.');
  const list=$('pp1833-list');list.replaceChildren();
  if(!Array.isArray(j.rows)||!j.rows.length){const e=document.createElement('div');e.className='pp1833-empty';e.textContent='Siia ilmub iga „Võta vastu” ja „Valmis” LIVE-tellimusel.';list.append(e);return;}
  let lastDay='';
  for(const row of j.rows){
   const d=day(row.at);
   if(d!==lastDay){lastDay=d;const h=document.createElement('h3');h.className='section-title';h.textContent=d;list.append(h);}
   const el=document.createElement('article');el.className='pp1833-row';
   const t=document.createElement('time');t.textContent=hm(row.at);
   const body=document.createElement('div');
   const title=document.createElement('strong');title.textContent=(ACT[row.action]||row.action)+(row.number?' · #'+row.number:'')+(row.wait?' · '+row.wait+' min':'');
   const code=document.createElement('code');code.textContent=row.request||'';
   body.append(title,code);
   if(row.site_status||row.proposed){const sm=document.createElement('small');sm.textContent='Kodulehel: '+(row.site_status||'?')+(row.proposed?' → '+row.proposed:'')+(row.serving?' · '+row.serving:'');body.append(sm);}
   const ok=row.result==='would_send'||row.result==='sent';
   const tag=document.createElement('span');tag.className='pp1833-tag '+(ok?'ok':'bad');tag.textContent=ok?(row.result==='sent'?'✓ Saadetud':'✓ Saaks saata'):(REASON[row.result]||row.result||'Viga');
   el.append(t,body,tag);list.append(el);
  }
 }catch(e){$('problem').textContent='Ei saanud laadida: '+(e&&e.message||'viga');$('pp1833-state').textContent='Ei saanud laadida';}
 finally{busy=false;$('refresh').disabled=false;}
}
// v18.52: switch "Ooteaeg kodulehele" (api/official-wait-switch-v1852.php). OFF by default.
let waitOn=null,waitBusy=false,statusOn=null,statusBusy=false,woltOn=null,woltBusy=false;
function paintWait(msg){const b=$('pp1852-toggle'),h=$('pp1852-title');if(!b||!h)return;
 h.textContent=waitOn===null?'Ei saanud laadida':(waitOn?'SEES — ooteaeg läheb kodulehele':'VÄLJAS — ooteaeg ainult köögis');
 b.textContent=waitOn?'Lülita välja':'Lülita sisse';b.classList.toggle('on',!!waitOn);b.disabled=waitBusy||waitOn===null;
 if(msg)$('problem').textContent=msg;}
async function loadWait(){try{const r=await fetch('api/official-wait-switch-v1852.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();if(!r.ok||!j.ok)throw Error();waitOn=!!j.on;statusOn=!!j.status;woltOn=!!j.wolt;}catch(_){waitOn=null;statusOn=null;woltOn=null;}paintWait();paintStatus();paintWolt();}
function paintWolt(msg){const b=$('pp1857-toggle'),h=$('pp1857-title');if(!b||!h)return;
 h.textContent=woltOn===null?'Ei saanud laadida':(woltOn?'SEES — kulleriga Võta vastu tellib Wolti':'VÄLJAS — kulleriga Võta vastu Peetri paneelis');
 b.textContent=woltOn?'Lülita välja':'Lülita sisse';b.classList.toggle('on',!!woltOn);b.disabled=woltBusy||woltOn===null;
 if(msg)$('problem').textContent=msg;}
async function toggleWolt(){if(woltBusy||woltOn===null)return;woltBusy=true;paintWolt();
 try{const csrf=document.querySelector('meta[name="pp-csrf"]')?.content||'';
  const r=await fetch('api/official-wait-switch-v1852.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({what:'wolt',on:!woltOn})});
  const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));woltOn=!!j.wolt;woltBusy=false;paintWolt();}
 catch(e){woltBusy=false;paintWolt('Lülitit ei saanud muuta: '+(e&&e.message||'viga'));}}
// v18.53: switch "Tellimused kodulehele" (Võta vastu / Valmis, kaasa only)
function paintStatus(msg){const b=$('pp1853-toggle'),h=$('pp1853-title');if(!b||!h)return;
 h.textContent=statusOn===null?'Ei saanud laadida':(statusOn?'SEES — tellimused lähevad kodulehele':'VÄLJAS — ainult proov');
 b.textContent=statusOn?'Lülita välja':'Lülita sisse';b.classList.toggle('on',!!statusOn);b.disabled=statusBusy||statusOn===null;
 if(msg)$('problem').textContent=msg;}
async function toggleStatus(){if(statusBusy||statusOn===null)return;statusBusy=true;paintStatus();
 try{const csrf=document.querySelector('meta[name="pp-csrf"]')?.content||'';
  const r=await fetch('api/official-wait-switch-v1852.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({what:'status',on:!statusOn})});
  const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));statusOn=!!j.status;statusBusy=false;paintStatus();load();}
 catch(e){statusBusy=false;paintStatus('Lülitit ei saanud muuta: '+(e&&e.message||'viga'));}}
async function toggleWait(){if(waitBusy||waitOn===null)return;waitBusy=true;paintWait();
 try{const csrf=document.querySelector('meta[name="pp-csrf"]')?.content||'';
  const r=await fetch('api/official-wait-switch-v1852.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({on:!waitOn})});
  const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));waitOn=!!j.on;waitBusy=false;paintWait();}
 catch(e){waitBusy=false;paintWait('Lülitit ei saanud muuta: '+(e&&e.message||'viga'));}}
document.addEventListener('DOMContentLoaded',()=>{$('refresh').addEventListener('click',load);load();setInterval(load,60000);const b=$('pp1852-toggle');if(b){b.addEventListener('click',toggleWait);loadWait();}const b2=$('pp1853-toggle');if(b2)b2.addEventListener('click',toggleStatus);const b3=$('pp1857-toggle');if(b3)b3.addEventListener('click',toggleWolt);});
})();
