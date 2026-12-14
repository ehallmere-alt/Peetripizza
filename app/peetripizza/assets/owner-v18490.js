/* Peetri Pizza v18.49 — Omaniku keskus → Punktid refreshes its numbers in place every minute (was a page reload that
   jumped to the top on a phone). Same page, same server code; only #pp18490-live is swapped. Paused while the tab is
   hidden. If the owner got locked meanwhile, the page reloads to the password screen. No animation. */
(()=>{'use strict';
 const box=document.getElementById('pp18490-live');if(!box||!window.fetch||!window.DOMParser)return;
 let busy=false,last=Date.now();
 async function tick(){
  if(busy||document.hidden)return;busy=true;
  try{
   const q=new URLSearchParams(location.search);const r=await fetch('omanik.php?v=punktid'+(q.get('c')==='7'?'&c=7':'')+(['7','30','all'].includes(q.get('g'))?'&g='+q.get('g'):''),{ // v18.69: keep «7 päeva» in Pitseeriad kõrvuti; v18.90: keep the chart period
    credentials:'same-origin',cache:'no-store'});
   if(!r.ok)return;
   const doc=new DOMParser().parseFromString(await r.text(),'text/html');
   const fresh=doc.getElementById('pp18490-live');
   if(!fresh){location.reload();return;}
   // v18.81: folded parts (Pitseeriad kõrvuti, Tainas, Kodulehel otsas) stay open/closed as the owner left them
   const opened=new Set(Array.from(box.querySelectorAll('details[id]')).filter(d=>d.open).map(d=>d.id));
   const closed=new Set(Array.from(box.querySelectorAll('details[id]')).filter(d=>!d.open).map(d=>d.id));
   box.replaceChildren(...Array.from(fresh.childNodes).map(n=>document.importNode(n,true)));
   box.querySelectorAll('details[id]').forEach(d=>{if(opened.has(d.id))d.open=true;else if(closed.has(d.id))d.open=false;});
   last=Date.now();
  }catch(_){/* offline: keep the last numbers, try again next minute */}
  finally{busy=false;}
 }
 setInterval(tick,60000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&Date.now()-last>60000)tick();});
})();
