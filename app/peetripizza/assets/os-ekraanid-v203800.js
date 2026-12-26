/* Peetri Pizza v20.38 — Kampaaniad → Ekraanid: sends a picture or a video in pieces, a big picture is made smaller first. */
(()=>{'use strict';
const PIECE=900*1024,SIDE=3840;
document.querySelectorAll('form.up38').forEach(f=>{
const inp=f.querySelector('input[type=file]'),say=f.querySelector('p'),bar=f.querySelector('progress');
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
  const all=[...(inp.files||[])];if(!all.length)return;
  const one=f.querySelector('[name=ainult]:checked,[name=ainult][type=hidden]'),only=one?one.value:'';let k=f.dataset.ek38,n=0;
  inp.disabled=true;say.className='';bar.hidden=false;
  try{for(const src of all){ // v20.82: several files, one after another
    say.textContent='Laadin üles…'+(all.length>1?' '+(n+1)+' / '+all.length:'');bar.value=0;
    const file=await smaller(src),u=[...crypto.getRandomValues(new Uint8Array(6))].map(b=>b.toString(16).padStart(2,'0')).join('');let r={};
    for(let off=0;off<file.size;off+=PIECE){
      const d=new FormData();d.set('csrf',f.dataset.csrf);d.set('action','ek-fail');d.set('k',k);if(f.dataset.s){d.set('s',f.dataset.s);d.set('ainult',only);}d.set('u',u);d.set('off',off);d.set('size',file.size);d.set('name',src.name.replace(/\.[^.]+$/,''));d.set('f',file.slice(off,off+PIECE),'f');
      r=await send(d,0);if(r.err)throw new Error(r.err);bar.value=Math.min(100,Math.round((off+PIECE)/file.size*100));
    }
    if(!r.done)throw new Error('Fail ei jõudnud kohale. Proovi uuesti.');
    k=r.k||k;n++;}
    location.href='./?v=ekraanid&k='+k+'&ok38=fail-up#kava';
  }catch(e){say.className='bad';say.textContent=(n?n+' / '+all.length+' on kavas. ':'')+(/[.]$/.test(e.message||'')&&!/fetch|JSON/.test(e.message)?e.message:'Üleslaadimine ei õnnestunud. Kontrolli internetti ja proovi uuesti.');bar.hidden=true;inp.disabled=false;inp.value='';}
});});
})();
