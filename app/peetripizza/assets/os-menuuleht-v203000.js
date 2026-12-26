/* Peetri Pizza v20.30 — Robinsoni OS (owner 25.12): «?» and bell panels, grams for the other sizes, picture of a campaign.
   Everything happens in this browser: nothing is sent, the form is saved only with «Salvesta». */
(()=>{'use strict';
 /* ---------- «?» and the bell: one open at a time, a tap outside or Esc closes ---------- */
 const D=()=>document.querySelectorAll('.band details.d30[open]');
 document.addEventListener('click',e=>{const t=e.target instanceof Element?e.target:null;D().forEach(d=>{if(!t||!d.contains(t))d.open=false;});});
 document.addEventListener('keydown',e=>{if(e.key!=='Escape')return;D().forEach(d=>{d.open=false;d.querySelector('summary')?.focus();});});
 const KEY='pp203000-abi';let lang='';try{lang=localStorage.getItem(KEY)||'';}catch(_){}
 if(/^(et|ru|en)$/.test(lang)){const r=document.getElementById('abi30-'+lang);if(r)r.checked=true;}
 document.addEventListener('change',e=>{const i=e.target;if(i instanceof HTMLInputElement&&i.name==='abi30k')try{localStorage.setItem(KEY,i.value);}catch(_){}});

 /* ---------- (14) grams by the area of the pizza ---------- */
 const num=s=>{const m=/^(\d{1,5}(?:[.,]\d{1,3})?)\s*(?:g|gr)?\.?$/i.exec(String(s||'').trim());return m?parseFloat(m[1].replace(',','.')):null;};
 const round=v=>v<20?Math.max(1,Math.round(v)):v<100?Math.round(v/5)*5:Math.round(v/10)*10;
 const dough=/tainas|taigen|põhi|gluteeniva/i;
 document.addEventListener('click',e=>{
  const b=e.target instanceof Element?e.target.closest('[data-arvuta30]'):null;if(!b)return;
  const box=b.closest('[data-dia30]'),form=b.closest('form'),say=box.querySelector('[data-say30]');
  const dia=[...box.querySelectorAll('input')].map(i=>num(i.value));
  if(dia.filter(Boolean).length<2){say.textContent='Kirjuta vähemalt kahe suuruse läbimõõt.';return;}
  let n=0,any=false;
  form.querySelectorAll('.ingt .rw').forEach(rw=>{
   const f=[...rw.querySelectorAll('input')],name=f.shift().value;if(!name.trim())return;
   const have=f.map(i=>num(i.value));
   f.forEach((inp,s)=>{
    if(inp.value.trim()!==''||!dia[s])return;
    // VÕ, SÕ, Pere Õ are thin: the same kind first; the weight of the dough itself is never carried over to the other kind
    const thin=s=>[0,1,4].includes(s);
    const from=have.map((g,k)=>k).filter(k=>have[k]!==null&&dia[k]&&f[k].dataset.pakkus30===undefined&&(thin(k)===thin(s)||!dough.test(name)))
     .sort((x,y)=>(thin(y)===thin(s))-(thin(x)===thin(s))||Math.abs(dia[x]-dia[s])-Math.abs(dia[y]-dia[s]))[0];
    if(from===undefined)return;any=true;
    inp.value=String(round(have[from]*(dia[s]/dia[from])**2));inp.dataset.pakkus30='';inp.classList.add('pk30');n++;
   });
  });
  say.textContent=n?n+' lahtrit täidetud, need on kollased. Kontrolli ja vajuta all „Salvesta”.':'Kirjuta esmalt ühe suuruse grammid.';
 });
 document.addEventListener('input',e=>{const i=e.target;if(i instanceof HTMLInputElement&&i.dataset.pakkus30!==undefined){delete i.dataset.pakkus30;i.classList.remove('pk30');}});
})();
