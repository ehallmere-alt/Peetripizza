/* Peetri Pizza 18.76 — owner 12.12: «с утра висят заказы, а их уже отдали … нажимали наверно в официальном приложении».
 * An order handed over in the official Peetri panel comes back from peetripizza.ee as completed / picked_up / delivered
 * (api/live-normalize-v150.php → siteHanded). Such an order is marked «Üle antud» on our server once (api/pickup.php,
 * source "site"), so it leaves «Valmis · ootab üleandmist» on every device and lands in «Valmis · üle antud».
 * 18.77: also a ready order from an earlier day (source "old"). Only when the order has no pickup record yet (a «Tühista» done here is respected).
 * Nothing is sent to peetripizza.ee (launch-v1833 skips source "site"). No sound, no animation. */
(function(){
 'use strict';
 if(window.PP1876Site)return;window.PP1876Site=true;
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const ID=/^live-[a-f0-9]{24}$/;
 const dayFmt=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'});
 let records=null,connected=false;const tried=new Set();let busy=false;
 window.addEventListener('pp155:pickup-state',e=>{records=e.detail?.records||null;connected=!!e.detail?.connected;});
 async function run(){
  if(busy||!connected||!records||document.hidden||!document.body.classList.contains('live-active'))return;
  let list=[];try{list=typeof shownOrders==='function'?shownOrders():[];}catch(_){return;}
  // v18.77 owner 12.12 (photo: yesterday's 261211-4/-5 still waiting): no 12 h limit for site-handed orders, and a ready
  // order from an earlier day (Tallinn) counts as handed over too — nobody waits for a pizza overnight.
  const today=dayFmt.format(new Date());
  const oldDay=o=>{const t=Number(o.completed)>0?Number(o.completed):Number(o.created);return t>0&&dayFmt.format(new Date(t))<today&&Date.now()-t>3*3600000;}; // v18.78: and at least 3 h ago (an order ready at 23:58 is not «yesterday's» at 00:30)
  const due=list.filter(o=>o&&ID.test(String(o.id))&&!records['live:'+o.id]&&!tried.has(String(o.id))
   &&(o.siteHanded===true||(o.status==='done'&&oldDay(o)))).slice(0,20);
  if(!due.length)return;
  busy=true;
  try{
   for(const o of due){
    tried.add(String(o.id));
    const ready=Number(o.completed)>0?new Date(Number(o.completed)).toISOString():null;
    try{const r=await fetch('api/pickup.php',{method:'POST',credentials:'same-origin',cache:'no-store',
     headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':csrf},
     body:JSON.stringify({key:'live:'+o.id,action:'handed',expected_revision:0,ready_at:ready,source:o.siteHanded===true?'site':'old'})});if(r.status>=500||r.status===401||r.status===403)throw Error('server');}catch(_){tried.delete(String(o.id));break;} // 20.16: not saved → again next round (it waited until a reload)
   }
  }finally{busy=false;}
  document.getElementById('pp154-pickup-refresh')?.click(); // pickup-v155 re-reads the records at once (its own refresh button, hidden)
 }
 setInterval(run,5000);
 window.addEventListener('pp150:live-synced',()=>setTimeout(run,800));
})();
