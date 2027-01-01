/* Peetri Pizza 18.14 — dough page: "Tellimine sulgub X h Y min pärast" until the cut-off (read from the page's own "Enne HH:MM" line). Look only. */
(function(){
 'use strict';
 if(window.PP1914D)return;window.PP1914D=1;
 function tick(){
  const src=[...document.querySelectorAll('body *')].find(e=>!e.children.length&&/Enne\s+\d{1,2}:\d{2}\s+saab/i.test(e.textContent||''));
  let el=document.getElementById('pp1914-close');
  const m=src&&src.textContent.match(/Enne\s+(\d{1,2}):(\d{2})/i);
  document.documentElement.classList.remove('pp1914-one');
  if(!m){if(el)el.remove();return;}
  // v21.0.59: the clock of Tallinn, not of the tablet (another time zone showed two hours too many)
  let t=null;try{t=new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit',hour12:false}).format(new Date()).split(':').map(Number);}catch(_){}
  if(!t||isNaN(t[0])||isNaN(t[1])){const d=new Date();t=[d.getHours(),d.getMinutes()];}
  const left=(+m[1])*60+(+m[2])-(t[0]%24)*60-t[1];
  if(left<=0){if(el)el.remove();return;}
  const h=Math.floor(left/60),mm=left%60;
  const txt='Tellimine sulgub '+(h?h+' h ':'')+mm+' min pärast (kell '+m[1]+':'+m[2]+'). Hiljem ainult külmutatud tooted.'; // v21.0.61: one line says both, the green line under it is hidden
  if(!el){el=document.createElement('div');el.id='pp1914-close';src.before(el);}
  el.classList.toggle('pp1914-soon',left<=30);
  if(el.textContent!==txt)el.textContent=txt;
  document.documentElement.classList.add('pp1914-one');
 }
 setInterval(tick,30000);setTimeout(tick,600);
})();
