/* Peetri Pizza v19.29 — quiet «✓ SMS» / «SMS ei läinud» under VALMIS on the ready cards (#pp1711-pickup copies),
 * so the kitchen sees whether the customer was told. Only when the pizzeria has «SMS kliendile» on. Read only, no animation. */
(function(){
 'use strict';
 if(window.pp1929Notify)return;window.pp1929Notify=true;
 let marks={},on=false,busy=false,queued=false;
 const live=()=>document.body.classList.contains('live-active');
 function paint(){
  queued=false;
  for(const copy of document.querySelectorAll('#pp1711-pickup .pp1711-copy')){
   const r=on?marks[copy.dataset.pp1711Id||'']||'':'';
   let el=copy.querySelector(':scope .pp1929-sms');
   if(!r){if(el)el.remove();continue;}
   const txt=r==='sent'?'✓ SMS':'SMS ei läinud';
   if(el&&el.dataset.r===r)continue;
   if(!el){const box=copy.querySelector('.pp112-completed')||copy;el=document.createElement('span');el.className='pp1929-sms';box.appendChild(el);}
   el.dataset.r=r;el.textContent=txt;
  }
 }
 const schedule=()=>{if(queued)return;queued=true;requestAnimationFrame(paint);};
 async function load(){
  if(busy||document.hidden||!live())return;busy=true;
  try{
   const r=await fetch('api/notify-state-v1929.php',{cache:'no-store',credentials:'same-origin',headers:{Accept:'application/json'}});
   if(!r.ok)return;const j=await r.json();
   on=!!(j&&j.on);marks=on&&j.ready&&typeof j.ready==='object'?j.ready:{};schedule();
  }catch(_){}finally{busy=false;}
 }
 let watched=null;
 function watch(){const box=document.getElementById('pp1711-pickup');if(!box||box===watched)return;watched=box;new MutationObserver(schedule).observe(box,{childList:true});schedule();}
 for(const ev of ['pp150:live-synced','pp145:orders'])window.addEventListener(ev,()=>{watch();schedule();});
 setInterval(()=>{watch();load();},20000);
 setTimeout(()=>{watch();load();},3000);
})();
