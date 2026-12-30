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
