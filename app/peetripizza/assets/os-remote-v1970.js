/* Peetri Pizza v19.7 — Robinsoni OS → Pitseeriad: every 30 s the kitchen tablet asks our server whether the owner
   pressed something for this pizzeria (api/os-remote-v1970.php): new Ooteaeg (server does it), Proovitšekk (this tablet
   puts a test ticket in the normal print queue), Värskenda (reload once). Nothing else on the kitchen screen changes. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const KEY='pp1970-reload';let busy=false;
 const post=(url,body)=>fetch(url,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body)});
 async function testTicket(){
  const now=Date.now();
  try{await post('api/print-queue-v1822.php',{action:'enqueue',kind:'test',details:{id:'demo-os-proov',number:'TEST',customerName:'Proovitšekk',items:[['Proovitšekk · Robinsoni OS',1]],created:now,deadline:now+20*60000,note:'Kui see tšekk tuli välja, on printer korras.'}});}catch(_){}
 }
 async function tick(){
  if(busy||document.hidden&&Math.random()<.5)return;busy=true;
  try{
   const r=await post('api/os-remote-v1970.php',{});if(!r.ok)return;const j=await r.json();
   if(j.test)await testTicket();
   if(typeof j.wait==='number'&&window.dispatchEvent)window.dispatchEvent(new CustomEvent('pp1970:wait',{detail:j.wait}));
   if(j.reload){let seen='';try{seen=localStorage.getItem(KEY)||'';}catch(_){}
    if(seen!==j.reload){try{localStorage.setItem(KEY,j.reload);}catch(_){}setTimeout(()=>location.reload(),300);}}
  }catch(_){/* offline: next time */}
  finally{busy=false;}
 }
 setTimeout(tick,5000);setInterval(tick,30000);
})();
