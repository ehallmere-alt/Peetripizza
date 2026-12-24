/* Peetri Pizza 18.13 — dough page: "Eelmine: N (dd.mm)" under each product = packages on the last day ordered at Peetri Pizza before today. Read only. */
(function(){
 'use strict';
 if(window.PP1913D)return;window.PP1913D=1;
 let cache=null;
 // same read-only GET the page itself makes (api/dough.php); nothing is written
 async function load(){try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const d=await r.json();if(r.ok&&d&&d.ok&&Array.isArray(d.orders)){cache=Array.isArray(d.real)?d.real:[];prev();}}catch(_){}}
 // v20.12.0: the last day really ordered at Peetri Pizza before today (d.real, newest first), not our own rows
 const today=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 function prev(){
  const recs=cache;if(!recs)return;
  const last=recs.find(x=>x.day<today());
  for(const it of document.querySelectorAll('#items .item')){
   const nm=it.querySelector('.itemname');if(!nm)continue;
   const name=[...nm.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim()||nm.firstElementChild?.textContent?.trim()||'';
   let el=nm.querySelector('.pp1913-prev');
   const row=last&&(last.items||[]).find(i=>String(i.name||'').trim()===name);
   if(!row||!(Number(row.packages)>0)){if(el)el.remove();continue;}
   const txt='Eelmine: '+Number(row.packages)+' ('+Number(last.day.slice(8))+'.'+Number(last.day.slice(5,7))+')';
   if(!el){el=document.createElement('span');el.className='pp1913-prev';nm.append(el);}
   if(el.textContent!==txt)el.textContent=txt;
  }
 }
 new MutationObserver(()=>{try{prev()}catch(_){}}).observe(document.getElementById('items')||document.body,{childList:true});
 setInterval(load,60000);setTimeout(load,800);
})();
