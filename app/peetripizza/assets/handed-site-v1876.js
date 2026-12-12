/* Peetri Pizza 18.76 — owner 12.12: «с утра висят заказы, а их уже отдали … нажимали наверно в официальном приложении».
 * An order handed over in the official Peetri panel comes back from peetripizza.ee as completed / picked_up / delivered
 * (api/live-normalize-v150.php → siteHanded). Such an order is marked «Üle antud» on our server once (api/pickup.php,
 * source "site"), so it leaves «Valmis · ootab üleandmist» on every device and lands in «Valmis · üle antud».
 * Only orders from the last 12 hours, only when the order has no pickup record yet (a «Tühista» done here is respected).
 * Nothing is sent to peetripizza.ee (launch-v1833 skips source "site"). No sound, no animation. */
(function(){
 'use strict';
 if(window.PP1876Site)return;window.PP1876Site=true;
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const ID=/^live-[a-f0-9]{24}$/;
 let records=null,connected=false;const tried=new Set();let busy=false;
 window.addEventListener('pp155:pickup-state',e=>{records=e.detail?.records||null;connected=!!e.detail?.connected;});
 async function run(){
  if(busy||!connected||!records||document.hidden||!document.body.classList.contains('live-active'))return;
  let list=[];try{list=typeof shownOrders==='function'?shownOrders():[];}catch(_){return;}
  const now=Date.now();
  const due=list.filter(o=>o&&o.siteHanded===true&&ID.test(String(o.id))&&Number(o.created)>now-12*3600000
   &&!records['live:'+o.id]&&!tried.has(String(o.id))).slice(0,10);
  if(!due.length)return;
  busy=true;
  try{
   for(const o of due){
    tried.add(String(o.id));
    const ready=Number(o.completed)>0?new Date(Number(o.completed)).toISOString():null;
    try{await fetch('api/pickup.php',{method:'POST',credentials:'same-origin',cache:'no-store',
     headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':csrf},
     body:JSON.stringify({key:'live:'+o.id,action:'handed',expected_revision:0,ready_at:ready,source:'site'})});}catch(_){}
   }
  }finally{busy=false;}
  document.getElementById('pp154-pickup-refresh')?.click(); // pickup-v155 re-reads the records at once (its own refresh button, hidden)
 }
 setInterval(run,5000);
 window.addEventListener('pp150:live-synced',()=>setTimeout(run,800));
})();
