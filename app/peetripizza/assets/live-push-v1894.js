/* Peetri Pizza v18.94 — Robinsoni OS live numbers (owner 14.12: «Данные постоянно должны обновляться, заказы, суммы»).
   The kitchen used to send its LIVE orders to our server only every 5 min (ops-v1719, with sums) and 10 min (ops-v1714).
   This small layer sends the same list (same api/kitchen-analytics.php sync, same fields, no customer data) as soon as
   something changes: a new order, a cancelled one, a new sum. At most once per 20 s. ops-v1714/v1719 are not touched.
   Nothing on the kitchen screen changes. Nothing goes to peetripizza.ee. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const liveOn=()=>document.body.classList.contains('live-active');
 function facts(o){ // same as ops-v1719 facts(): sum in cents, kaasa/kuller/kohapeal, pizzas, product counts
  const parse=window.PPOrderInfo?.parse;const z={};let p=0;
  for(const it of (Array.isArray(o.items)?o.items:[])){
   const raw=String(it[0]||''),q=Math.max(0,Math.min(499,Math.round(Number(it[1])||0)));if(!q)continue;
   const main=raw.split(' — ')[0];const pizza=/\((large|small|family|medium)\)\s*$/i.test(main);
   let name='';try{name=(parse?parse(raw).name:main);}catch(_){name=main;}
   name=String(name||'').replace(/\s*\((large|small|family|medium)\)\s*$/i,'').trim().slice(0,60);
   if(pizza)p+=q;if(name)z[name]=(z[name]||0)+q;
  }
  const m=Number(o.amount);
  return {m:Number.isFinite(m)&&m>=0?Math.round(m*100):undefined,s:o.dineIn?'h':o.serving==='delivery'?'d':'k',p,z};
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
  try{const r=await fetch('api/kitchen-analytics.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify({action:'sync',orders:list})});
   if(r.ok)lastSig=sig;}catch(_){/* offline: next LIVE refresh tries again */}
  finally{busy=false;}
 }
 window.addEventListener('pp150:live-synced',()=>{if(!timer)push();});
})();
