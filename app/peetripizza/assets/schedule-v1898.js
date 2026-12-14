/* Peetri Pizza v18.98 — Robinsoni OS opening-hours schedule: once a minute the kitchen asks our server whether the
   pizzeria should be KINNI on peetripizza.ee now (api/schedule-v1898.php does the rest, only while the
   «Pitseeria kodulehel» switch is ON). Nothing on the kitchen screen changes; the KINNI header comes from site-v1884. */
(()=>{'use strict';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 let busy=false;
 async function tick(){
  if(busy)return;busy=true;
  try{await fetch('api/schedule-v1898.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:'{}'});}
  catch(_){/* offline: next minute */}
  finally{busy=false;}
 }
 setTimeout(tick,8000);setInterval(tick,60000);
})();
