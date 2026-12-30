/* Peetri Pizza v18.81 — Robinsoni OS → kitchen: the owner's Teadaanne and Ülesanded as one quiet strip at the top
   of the order screen, in the page flow like «Seadista see töökoht» (covers no order button). «Selge» hides the notice for this pizzeria, «Tehtud» marks a task done,
   «Hiljem» hides the card on this tablet for 2 hours. Checks every 2 minutes. No sound, no blinking. */
(()=>{'use strict';
 const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const API='api/owner-msg-v1881.php',LATER='pp1881-later';
 let box=null,data=null;
 const el=(t,c,txt)=>{const e=document.createElement(t);if(c)e.className=c;if(txt!=null)e.textContent=txt;return e;};
 const fmtDue=d=>{if(!d)return '';const x=new Date(d+'T12:00:00');if(isNaN(x))return '';return ' · '+['P','E','T','K','N','R','L'][x.getDay()]+' '+x.getDate()+'.'+(x.getMonth()+1);};
 async function post(body){try{const r=await fetch(API,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});return r.ok;}catch(_){return false;}}
 // 21.0.41: «Hiljem» hides what was on the card, not what the owner writes after that
 const ids=()=>data?[data.notice?.id,...(data.tasks||[]).map(t=>t.id)].filter(Boolean):[];
 const fail=()=>window.PP2140?.tell('Ei salvestunud. Kontrolli internetti ja vajuta uuesti.');
 function paint(){
  let later=0,seen=[];try{later=+(localStorage.getItem(LATER)||0);seen=JSON.parse(localStorage.getItem(LATER+'-ids')||'[]');}catch(_){}
  if(later&&ids().some(i=>!seen.includes(i)))later=0;
  const has=data&&(data.notice||(data.tasks&&data.tasks.length));
  if(!has||Date.now()<later){if(box){box.remove();box=null;}return;}
  if(!box){box=el('aside','pp1881-msg');box.setAttribute('role','status');box.setAttribute('aria-label','Teade omanikult');
   const main=document.querySelector('.shell > main');if(main)main.prepend(box);else{box.classList.add('float');document.body.appendChild(box);}}
  box.replaceChildren();
  const head=el('div','h');head.append(el('b',null,'Omanikult'));
  const later2=el('button','later','Hiljem');later2.type='button';later2.addEventListener('click',()=>{try{localStorage.setItem(LATER,String(Date.now()+2*3600e3));localStorage.setItem(LATER+'-ids',JSON.stringify(ids()));}catch(_){}paint();});
  head.append(later2);box.append(head);
  if(data.notice){const n=el('div','n');n.append(el('p',null,data.notice.t));const b=el('button','ok','Selge');b.type='button';
   b.addEventListener('click',async()=>{b.disabled=true;if(await post({action:'seen',id:data.notice.id})){data.notice=null;paint();}else{b.disabled=false;fail();}});n.append(b);box.append(n);}
  for(const t of (data.tasks||[]).slice(0,4)){const r=el('div','t');const p=el('p');p.append(el('span','k','Ülesanne'),document.createTextNode(' '+t.t+fmtDue(t.due)));r.append(p);
   const b=el('button','ok','Tehtud');b.type='button';
   b.addEventListener('click',async()=>{b.disabled=true;if(await post({action:'done',id:t.id})){data.tasks=data.tasks.filter(x=>x.id!==t.id);paint();}else{b.disabled=false;fail();}});r.append(b);box.append(r);}
  const more=(data.tasks||[]).length-4;if(more>0)box.append(el('p','more','Veel '+more+(more===1?' ülesanne':' ülesannet')+'. Näed, kui märgid ülemised tehtuks.'));
 }
 async function load(){if(document.hidden)return;try{const r=await fetch(API,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});if(!r.ok)return;const j=await r.json();if(j&&j.ok){data=j;paint();}}catch(_){}}
 setTimeout(load,4000);setInterval(load,120000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load();});
})();
