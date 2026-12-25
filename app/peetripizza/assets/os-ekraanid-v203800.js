/* Peetri Pizza v20.38 — Kampaaniad → Ekraanid: sends a picture or a video in pieces, a big picture is made smaller first. */
(()=>{'use strict';
const PIECE=900*1024,SIDE=3840;
const f=document.querySelector('form.up38');if(!f)return;
const inp=f.querySelector('input'),say=f.querySelector('p'),bar=f.querySelector('progress');
const smaller=async file=>{
  if(!file.type.startsWith('image/'))return file;
  const im=await createImageBitmap(file);const k=Math.min(1,SIDE/Math.max(im.width,im.height));
  if(k===1&&file.size<2.5e6)return file;
  const c=document.createElement('canvas');c.width=Math.round(im.width*k);c.height=Math.round(im.height*k);const x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);
  return await new Promise((ok,no)=>c.toBlob(b=>b?ok(b):no(new Error('pilt')),'image/jpeg',.9));
};
const send=async(body,tries)=>{
  for(let i=0;;i++){try{const c=new AbortController(),t=setTimeout(()=>c.abort(),60000);try{const r=await fetch('./',{method:'POST',body,signal:c.signal,credentials:'same-origin'});return await r.json();}finally{clearTimeout(t);}}
    catch(e){if(i>=tries)throw e;}}
};
inp.addEventListener('change',async()=>{
  const src=inp.files&&inp.files[0];if(!src)return;
  inp.disabled=true;say.className='';say.textContent='Laadin üles…';bar.hidden=false;bar.value=0;
  try{
    const file=await smaller(src),u=[...crypto.getRandomValues(new Uint8Array(6))].map(b=>b.toString(16).padStart(2,'0')).join('');let r={};
    for(let off=0;off<file.size;off+=PIECE){
      const d=new FormData();d.set('csrf',f.dataset.csrf);d.set('action','ek-fail');d.set('k',f.dataset.ek38);d.set('u',u);d.set('off',off);d.set('size',file.size);d.set('name',src.name.replace(/\.[^.]+$/,''));d.set('f',file.slice(off,off+PIECE),'f');
      r=await send(d,0);if(r.err)throw new Error(r.err);bar.value=Math.min(100,Math.round((off+PIECE)/file.size*100));
    }
    if(!r.done)throw new Error('Fail ei jõudnud kohale. Proovi uuesti.');
    location.href='./?v=ekraanid&k='+f.dataset.ek38+'&ok38=fail-up#kava';
  }catch(e){say.className='bad';say.textContent=/[.]$/.test(e.message||'')&&!/fetch|JSON/.test(e.message)?e.message:'Üleslaadimine ei õnnestunud. Kontrolli internetti ja proovi uuesti.';bar.hidden=true;inp.disabled=false;inp.value='';}
});
})();
