/* Peetri Pizza — Halduskeskus → Koduleht: the three switches of this pizzeria and what the presses did on the site today.
   21.0.50: one code for the three switches, the state is a word next to the name, an error stands at its own switch,
   server codes and requests are not shown. */
(()=>{'use strict';
const $=id=>document.getElementById(id);
const PANEL=document.currentScript?.dataset.panel||'Peetri paneelis';
const REASON={
 not_applied:'Koduleht ei jätnud meelde',
 status_conflict:'Kodulehel on tellimus juba teises olekus',
 order_not_found:'Tellimust kodulehel ei leitud',
 ambiguous_order:'Sama tellimus leiti kaks korda',
 secure_id_missing:'Kodulehe tellimusel puudub tunnus',
 invalid_order_schema:'Kodulehe andmed olid teistsugused kui oodatud',
 unknown_serving:'Tundmatu tellimuse liik',
 branch_mismatch:'Sisse on logitud teise pitseeriaga',
 kitchen_session_required:'Sisselogimine on aegunud',
 official_action_unavailable:'Koduleht ei vastanud',
 invalid_wait_time:'Ooteaeg puudub või on vale',
 curl_unavailable:'Serveril pole internetti',
 rejected:'Koduleht keeldus',
 delivery_manual:'Kuller valitakse '+PANEL,
 not_verified:'Saadetud, aga koduleht ei näidanud uut olekut',
 write_rejected:'Koduleht keeldus',
 write_unknown:'Vastust ei tulnud, vaata '+PANEL,
 action_in_progress:'Vajutati kaks korda',
 wolt_unavailable:'Wolt ei andnud kullerit',
 wolt_over_60:'Wolt: valmistusaeg üle 60 min',
 not_on_site:'Sellist aega kodulehel pole'
};
const ACT={confirm:'Alusta valmistamist',ready:'Valmis',complete:'Üle antud',cancel:'Keeldu',wait:'Ooteaeg',open:'Kodulehel avatud',close:'Kodulehel kinni',otsas:'Otsas kodulehel',notsold:'Ei müü (Robinsoni OS)'};
const fmt=o=>new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',...o});
const hm=s=>{const d=new Date(s);return isNaN(d)?'—':fmt({hour:'2-digit',minute:'2-digit'}).format(d);};
const key=d=>d.toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});
const day=s=>{const d=new Date(s);if(isNaN(d))return '';const k=key(d);
 return k===key(new Date())?'Täna':k===key(new Date(Date.now()-864e5))?'Eile':k.split('-').slice(1).reverse().map(Number).join('.');};
const why=e=>window.PP2140?PP2140.why(e&&e.message||''):'server keeldus';
const SW={status:'pp1853',wolt:'pp1857',wait:'pp1852'},FIELD={status:'status',wolt:'wolt',wait:'on'};
const on={status:null,wolt:null,wait:null},busy={};
let loading=false;

function paint(k){const p=SW[k],b=$(p+'-toggle'),s=$(p+'-state');if(!b||!s)return;
 s.textContent=on[k]===null?'Ei tea':on[k]?'Sees':'Väljas';s.classList.toggle('yes',!!on[k]);
 b.textContent=busy[k]?'Salvestan…':on[k]?'Lülita välja':'Lülita sisse';b.disabled=!!busy[k]||on[k]===null;}
const paintAll=()=>Object.keys(SW).forEach(paint);
function take(j){for(const k in SW)if(!busy[k])on[k]=!!j[FIELD[k]];}
async function loadSwitches(){
 try{const r=await fetch('api/official-wait-switch-v1852.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  const j=await r.json();if(!r.ok||!j.ok)throw Error();take(j);}
 catch(_){for(const k in SW)if(!busy[k])on[k]=null;}
 paintAll();}
async function toggle(k){
 if(busy[k]||on[k]===null)return;const err=$(SW[k]+'-err'),want=!on[k];err.textContent='';busy[k]=true;paint(k);
 try{const csrf=document.querySelector('meta[name="pp-csrf"]')?.content||'';
  const r=await fetch('api/official-wait-switch-v1852.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({what:k,on:want})});
  const j=await r.json().catch(()=>({}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));busy[k]=false;take(j);paintAll();if(k==='status')load();}
 catch(e){busy[k]=false;await loadSwitches(); // the answer may be lost: what is true now?
  if(on[k]!==want)err.textContent=(on[k]===null?'Ei tea, kas muutus: ':'Ei muutunud: ')+why(e);else if(k==='status')load();}}
async function load(){
 if(loading)return;loading=true;$('refresh').disabled=true;$('problem').textContent='';
 try{
  const r=await fetch('api/official-dryrun-v1833.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  if(r.status===401){location.href='./?aegus=1';return;}
  const j=await r.json();if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));
  const s=j.summary||{},n=Number(s.today)||0,bad=Number(s.today_bad)||0;
  $('pp1833-today').textContent=String(n);$('pp1833-ok').textContent=String(s.today_ok||0);$('pp1833-bad').textContent=String(bad);
  $('pp1833-state').textContent=!n?'Täna pole veel vajutatud':!bad?'Kõik läks läbi':bad===1?'1 vajutus ei läinud läbi':bad+' vajutust ei läinud läbi';
  $('pp1833-why').textContent=on.status===false?'„Tellimused” on väljas: tellimuse nupud ainult proovitakse, kodulehele need ei lähe.':bad?'Põhjus on allpool.':'';
  const list=$('pp1833-list');list.replaceChildren();
  if(!Array.isArray(j.rows)||!j.rows.length)return;
  let lastDay='';
  for(const row of j.rows){
   const d=day(row.at);
   if(d!==lastDay){lastDay=d;const h=document.createElement('h3');h.className='section-title';h.textContent=d;list.append(h);}
   const el=document.createElement('article');el.className='pp1833-row';
   const t=document.createElement('time');t.textContent=hm(row.at);
   const title=document.createElement('strong');title.textContent=(ACT[row.action]||'Muu')+(row.number?' · #'+row.number:'')+(row.wait?' · '+row.wait+' min':'');
   const ok=row.result==='would_send'||row.result==='sent';
   const tag=document.createElement('span');tag.className='pp1833-tag '+(row.result==='sent'?'ok':ok?'try':'bad');tag.textContent=ok?(row.result==='sent'?'Saadetud':'Ei saadetud, lüliti oli väljas'):(REASON[row.result]||'Ei läinud läbi');
   el.append(t,title,tag);list.append(el);
  }
 }catch(e){$('pp1833-state').textContent='Ei saanud laadida';$('pp1833-why').textContent='';$('problem').textContent='Põhjus: '+why(e)+'. Leht proovib ise uuesti.';
  for(const i of ['pp1833-today','pp1833-ok','pp1833-bad'])$(i).textContent='—';$('pp1833-list').replaceChildren();}
 finally{loading=false;$('refresh').disabled=false;}
}
async function all(){await loadSwitches();await load();}
document.addEventListener('DOMContentLoaded',()=>{
 $('refresh').addEventListener('click',all);for(const k in SW)$(SW[k]+'-toggle').addEventListener('click',()=>toggle(k));
 all();setInterval(()=>{if(!document.hidden)all();},60000);});
})();
