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
