/* Peetri Pizza v18.84 — three things the kitchen now does for peetripizza.ee (owner 13.12, «Сайт» pack 1–3).
 * 1. Ooteaeg AUTO: the kitchen picks Ooteaeg from the pizzas in work (new + in work, pre-orders only from their start).
 *    Goes up after 1 minute, down only after 5 calm minutes. Choosing a value by hand (tiles, − / +) turns AUTO off.
 *    Saved per pizzeria in api/wait-time.php, so every device of the pizzeria shows the same; it reaches the site
 *    through the existing «Ooteaeg saidile» switch.
 * 2. Paus kodulehel: in the Ooteaeg window — courier off or pizzeria closed on the site for 15 / 30 / 60 min, opens
 *    again by itself (api/site-control-v1884.php, switch 'pause' in Omaniku keskus). Orange chip in the header while it lasts.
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
 const ERR={switch_off:'Omaniku keskuses on see lüliti väljas',kitchen_session_required:'Peetri Pizza sessioon aegus: logi välja ja uuesti sisse',
  site_unavailable:'Peetri Pizza sait ei vastanud',site_refused:'Peetri Pizza sait ei võtnud vastu',already_closed:'Pitseeria on kodulehel juba kinni',
  courier_already_off:'Kuller on kodulehel juba väljas',already_paused:'Paus juba käib',not_ours:'Seda ei pannud otsa see köök (näiteks toodet, mida siin ei müüda)'};
 const errText=e=>ERR[e]||'Ei õnnestunud';

 /* ---------- state ---------- */
 const st={auto:false,minutes:null,pauseOn:false,otsasOn:false,pause:null,site:null,skew:0};
 async function loadWait(){
  try{const r=await fetch('api/wait-time.php',{credentials:'same-origin',cache:'no-store'});const j=await r.json();
   if(r.ok&&j.ok){st.auto=!!j.auto;st.minutes=Number(j.minutes)||null;}}catch(_){}
  paint();
 }
 async function loadSite(){
  try{const r=await fetch('api/site-control-v1884.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();
   if(r.ok&&j.ok){st.pauseOn=!!j.pause_on;st.otsasOn=!!j.otsas_on;st.pause=j.pause||null;st.site=j.site||null;st.skew=(Number(j.now)||0)*1000-Date.now();
    if(j.ended==='ok')say('Paus läbi: kodulehel jälle avatud');}}catch(_){}
  paint();
 }
 const nowS=()=>Math.floor((Date.now()+st.skew)/1000);
 const left=()=>st.pause?Math.max(0,Math.ceil((st.pause.until-nowS())/60)):0;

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
    if(!r.j.unchanged)say('Ooteaeg AUTO: '+st.minutes+' min ('+n+' toodet töös)');}
   else if(r.j.error==='auto_off'){st.auto=false;}
  }catch(_){}finally{autoBusy=false;paint();}
 }
 async function setAuto(on){
  const r=await post('api/wait-time.php',{auto:on});
  if(r.ok){st.auto=!!r.j.auto;upSince=0;downSince=0;say(st.auto?'Ooteaeg AUTO sees: valib ise järjekorra järgi':'Ooteaeg AUTO väljas');if(st.auto)setTimeout(autoTick,500);}
  else say('Ei salvestatud');
  paint();
 }

 /* ---------- 2. pause ---------- */
 async function pause(kind,minutes){
  const what=kind==='closed'?'Pitseeria on kodulehel '+minutes+' min KINNI: kliendid ei saa üldse tellida.':'Kodulehel on '+minutes+' min kuller VÄLJAS: kliendid saavad tellida ainult kaasa.';
  if(!confirm(what+' Pärast avab ise. Jätkan?'))return;
  const r=await post('api/site-control-v1884.php',{action:'pause',kind,minutes});
  if(r.ok){st.pause=r.j.pause;st.skew=(Number(r.j.now)||0)*1000-Date.now();say(kind==='closed'?'Kodulehel kinni '+minutes+' min':'Kuller pausil '+minutes+' min');}
  else say(errText(r.j.error));
  closePop();loadSite();
 }
 async function resume(){
  const r=await post('api/site-control-v1884.php',{action:'resume'});
  if(r.ok){st.pause=null;say('Paus lõpetatud: kodulehel jälle avatud');}else say(errText(r.j.error));
  closePop();loadSite();
 }

 /* ---------- header: AUTO mark + pause chip ---------- */
 function paint(){
  const w=$('pp1722-wait');
  if(w){
   w.classList.toggle('pp1884-auto',st.auto);
   const cap=w.querySelector('small');if(cap){const t=st.auto?'Auto':'Ooteaeg';if(cap.textContent!==t)cap.textContent=t;}
   let chip=$('pp1884-chip');
   if(st.pause){
    if(!chip){chip=document.createElement('button');chip.type='button';chip.id='pp1884-chip';}
    const anchor=$('pp1754-wplus')||w;if(anchor.nextElementSibling!==chip)anchor.after(chip);
    const txt=(st.pause.stuck?'⚠ ':'')+(st.pause.kind==='closed'?'Kodulehel kinni':'Kuller pausil')+' · '+(st.pause.stuck?'ava käsitsi':left()+' min');
    if(chip.textContent!==txt)chip.textContent=txt;
    chip.classList.toggle('stuck',!!st.pause.stuck);
    chip.setAttribute('aria-label',txt+'. Ava ooteaja aken');
    place(chip);
   }else if(chip)chip.remove();
  }
  const pop=$('pp1722-wait-pop');if(pop&&!pop.hidden)fillPop(pop);
 }
 // big screens: to the left of «−» (the Ooteaeg group is centred); phones: a thin bar under the header
 function place(chip){
  const mi=$('pp1754-wminus'),head=chip.closest('header');
  if(window.innerWidth<=760||!mi||!head){chip.classList.add('bar');chip.style.removeProperty('left');chip.style.removeProperty('right');chip.style.removeProperty('transform');if(head)chip.style.setProperty('top',Math.round(head.getBoundingClientRect().bottom)+'px','important');return;}
  chip.classList.remove('bar');
  // offsetParent may be shifted by transforms: measure on screen and convert into its own box
  const op=chip.offsetParent||head,base=op.getBoundingClientRect(),r=mi.getBoundingClientRect();
  chip.style.setProperty('top',Math.round(r.top-base.top+(r.height-chip.offsetHeight)/2)+'px','important');
  chip.style.setProperty('left',Math.max(8,Math.round(r.left-base.left-chip.offsetWidth-10))+'px','important');
  chip.style.setProperty('right','auto','important');chip.style.setProperty('transform','none','important');
 }
 window.addEventListener('resize',()=>{const c=$('pp1884-chip');if(c)place(c);});
 function closePop(){const p=$('pp1722-wait-pop');if(p)p.hidden=true;}
 function fillPop(pop){
  let box=$('pp1884-pop');
  if(!box){box=document.createElement('div');box.id='pp1884-pop';pop.appendChild(box);}
  // tiles: highlight follows the select
  let h='<button type="button" class="pp1884-auto'+(st.auto?' on':'')+'" data-pp1884="auto" aria-pressed="'+st.auto+'"><b>AUTO</b><small>'+(st.auto?'Sees · valib ise järjekorra järgi':'Vali ise järjekorra järgi')+'</small></button>';
  if(st.pauseOn||st.pause){
   h+='<strong class="pp1884-h">Paus kodulehel</strong>';
   if(st.pause){
    h+='<p class="pp1884-now'+(st.pause.stuck?' stuck':'')+'">'+esc(st.pause.kind==='closed'?'Pitseeria on kodulehel kinni':'Kuller on kodulehel väljas')+(st.pause.stuck?' · ei saanud ise avada':' · veel '+left()+' min')+'</p>'+
       '<button type="button" class="pp1884-end" data-pp1884="resume">Lõpeta paus, ava kodulehel</button>';
   }else{
    const row=(kind,label)=>'<div class="pp1884-row"><span>'+label+'</span>'+[15,30,60].map(m=>'<button type="button" data-pp1884="pause" data-kind="'+kind+'" data-min="'+m+'">'+m+'<small>min</small></button>').join('')+'</div>';
    if(!st.site||st.site.delivery)h+=row('courier','Kuller välja');
    h+=row('closed','Kodulehel kinni');
   }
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
  else if(a==='pause')pause(b.dataset.kind,Number(b.dataset.min));
  else if(a==='resume')resume();
 },true);
 // a value chosen by hand → the server turns AUTO off; show it at once
 document.addEventListener('change',e=>{if(e.target&&e.target.id==='pp114-wait-select'&&st.auto&&!autoBusy){st.auto=false;setTimeout(()=>{loadWait();},1500);paint();}},true);

 /* ---------- 3. Otsas → site ---------- */
 const ids=()=>window.PP1839&&window.PP1839.siteIds instanceof Map?window.PP1839.siteIds:null;
 function siteItem(p){if(!p||p.category==='Pitsad'||p.category==='Fit Lap')return null;const m=ids();return m?m.get(p.name)||null:null;}
 async function pushOtsas(p,info){
  const missing=!p.available;
  const r=await post('api/site-control-v1884.php',{action:'otsas',type:info.type,id:info.id,missing});
  if(r.ok){info.missing=missing;say(p.name+': '+(missing?'Otsas':'Saadaval')+' · ka kodulehel');}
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
   if(!confirm('Kas märkida „'+p.name+'” olekuks „'+(before?'Otsas':'Saadaval')+'”? See muutub ka peetripizza.ee lehel: '+(before?'klient ei saa seda tellida.':'klient saab jälle tellida.')))return;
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
