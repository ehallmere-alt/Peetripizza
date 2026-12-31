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
