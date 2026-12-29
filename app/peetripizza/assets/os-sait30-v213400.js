/* Robinsoni OS 21.0.34 — Koduleht: sends the file of the concept «3.0» in pieces (the server takes only small posts). */
(()=>{'use strict';
const PIECE=900*1024;
document.addEventListener('change',async ev=>{
 const inp=ev.target,box=inp&&inp.closest&&inp.closest('.up213');if(!box||inp.type!=='file'||!inp.files[0])return;
 const file=inp.files[0],say=box.querySelector('p'),bar=box.querySelector('progress'),u=[...crypto.getRandomValues(new Uint8Array(6))].map(b=>b.toString(16).padStart(2,'0')).join('');
 inp.disabled=true;say.className='';say.textContent='Laadin üles…';bar.value=0;bar.hidden=false;
 let why='';
 try{
  let r={};
  for(let off=0;off<file.size;off+=PIECE){
   const d=new FormData();d.set('csrf',box.dataset.csrf);d.set('action','sait-fail');d.set('u',u);d.set('off',off);d.set('size',file.size);d.set('f',file.slice(off,off+PIECE),'f');
   const c=new AbortController(),t=setTimeout(()=>c.abort(),60000);
   try{r=await (await fetch('./',{method:'POST',body:d,credentials:'same-origin',signal:c.signal})).json();}finally{clearTimeout(t);}
   if(r.err){why=r.err;throw new Error('err');}
   bar.value=Math.min(100,Math.round((off+PIECE)/file.size*100));
  }
  if(!r.done)throw new Error('pooleli');
  say.textContent='Lisatud.';location.replace('./?v=koduleht&sait='+u+'#sait30');
 }catch(_){say.className='bad';say.textContent=why||'Üleslaadimine ei õnnestunud. Kontrolli internetti ja proovi uuesti.';bar.hidden=true;inp.disabled=false;inp.value='';}
});
})();
