/* Peetri Pizza 18.46.5 — owner: dough is ordered only on Monday, Wednesday and Friday («Да закрой»).
 * On other days the Tooted panel is hidden (not removed) and a clear line says when the next order day is.
 * The server refuses a new order on those days too (api/dough.php → not_order_day). History stays visible. */
(function(){
 'use strict';
 if(window.PP18465D)return;window.PP18465D=1;
 const DAYS=['pühapäeval','esmaspäeval','teisipäeval','kolmapäeval','neljapäeval','reedel','laupäeval'];
 function tallinnToday(){const p=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());const [y,m,d]=p.split('-').map(Number);return new Date(Date.UTC(y,m-1,d));}
 function nextOrderDay(){const t=tallinnToday();for(let i=1;i<=7;i++){const d=new Date(t.getTime()+i*86400000),n=d.getUTCDay();if(n===1||n===3||n===5)return DAYS[n]+' '+String(d.getUTCDate()).padStart(2,'0')+'.'+String(d.getUTCMonth()+1).padStart(2,'0');}return '';}
 function close(){
  document.documentElement.classList.add('pp18465-closed');
  const panel=document.querySelector('main.wrap>section.panel:not(.history)')||document.querySelector('section.panel:not(.history)');
  if(panel)panel.hidden=true;
  let box=document.getElementById('pp18465-closed');
  if(!box){box=document.createElement('div');box.id='pp18465-closed';box.setAttribute('role','status');
   const cut=document.getElementById('cutoff');(cut||panel)?.before(box);}
  box.innerHTML='<strong>Täna tainast ei tellita</strong><span>Tainast tellitakse esmaspäeval, kolmapäeval ja reedel. Järgmine kord: <b>'+nextOrderDay()+'</b>.</span>';
 }
 async function check(){
  try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const j=await r.json();
   if(j&&j.ok&&j.order_day===false)close();
   else{document.documentElement.classList.remove('pp18465-closed');document.getElementById('pp18465-closed')?.remove();const p=document.querySelector('main.wrap>section.panel:not(.history)');if(p&&p.hidden)p.hidden=false;}
  }catch(_){/* offline: leave the page as it is, the server still refuses on a closed day */}
 }
 check();setInterval(()=>{if(!document.hidden)check();},10*60000);
})();
