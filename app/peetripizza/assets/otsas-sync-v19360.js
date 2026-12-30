/* Peetri Pizza v19.36 — owner 17.12 «отключаю, он всё равно появляется»: Tooted «Otsas» is the same on every device of the
 * pizzeria. A change made here goes to api/otsas-v19360.php; what another device changed comes back within ~20 s.
 * The first device that syncs brings its own marks; after that the server list wins on a fresh device.
 * Only `available` of existing products changes; nothing goes to peetripizza.ee from here (site-v1884 does that, as before). */
(function(){
 'use strict';
 if(window.PP19360)return;
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const list=()=>{try{return typeof products!=='undefined'&&Array.isArray(products)?products:null}catch(_){return null}};
 const key=p=>p.category+'|'+p.name;
 let snap=null,first=true,busy=false,again=false;
 const now=()=>{const l=list();if(!l)return null;const m=new Map();for(const p of l)if(p&&typeof p.name==='string')m.set(key(p),!!p.available);return m;};
 async function call(changes){
  const opt=changes?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},body:JSON.stringify({changes})}
                   :{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}};
  const r=await fetch('api/otsas-v19360.php',opt);const j=await r.json();if(!r.ok||!j||!j.ok)throw Error('sync');return j;
 }
 async function sync(){
  if(busy){again=true;return;}busy=true;
  try{
   const mine=now();if(!mine)return;
   let changes=[];
   if(snap)for(const [k,a] of mine)if(snap.has(k)&&snap.get(k)!==a)changes.push({k,a});
   let j=await call(changes.length?changes.slice(0,300):null);
   if(!j.known&&first){const out=[...mine].filter(([,a])=>!a).map(([k])=>({k,a:false}));if(out.length)j=await call(out.slice(0,300));}
   const off=new Set(Array.isArray(j.marks)?j.marks:[]);
   const l=list();if(!l)return;let ch=false;const late=new Map();
   for(const p of l){if(!p||typeof p.name!=='string')continue;const want=!off.has(key(p));
    if(changes.some(c=>c.k===key(p)))continue; // made here a moment ago: keep it
    if(mine.has(key(p))&&!!p.available!==mine.get(key(p))){late.set(key(p),mine.get(key(p)));continue;} // 21.0.41: tapped while the server was answering: it was put back and the tap was lost
    if(p.available!==want){p.available=want;ch=true;}}
   if(ch){try{saveProducts();}catch(_){}try{renderAux();}catch(_){}}
   snap=now();for(const [k,a] of late)snap.set(k,a);if(late.size)again=true;first=false; // the next round sends it
  }catch(_){/* offline: the local marks stay; next round sends them */}
  finally{busy=false;if(again){again=false;setTimeout(sync,300);}}
 }
 // a tap in Tooted (two taps, «Võta tagasi») → send soon; window capture because live-status-v155 stops document clicks
 window.addEventListener('click',e=>{const t=e.target instanceof Element?e.target:null;if(t&&t.closest('#productList,#pp140-undo'))setTimeout(sync,1200);},true);
 document.addEventListener('pp1839:ids',()=>setTimeout(sync,500));
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
 // the state at start is the base: a tap before the first answer is still sent, not overwritten by the server
 function start(){snap=now();setTimeout(sync,1500);setInterval(()=>{if(!document.hidden)sync();},20000);}
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',start,{once:true}):start();
 window.PP19360={sync};
})();
