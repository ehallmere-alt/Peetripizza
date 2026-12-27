/* Peetri Pizza v20.32 — Robinsoni OS: grams of all pizzas in one table (38), grams of toppings (40), allergens on one page (37).
   Nothing is sent before «Salvesta». The cells have no names (PHP takes at most 1000 fields): the changed ones go as JSON in «c». */
(()=>{'use strict';
 const key=s=>String(s||'').toLowerCase().replace(/\s+/g,' ').trim();
 const form=document.querySelector('form[data-g32]');
 if(form){
  const cells=[...form.querySelectorAll('.rw input[data-s]')],say=form.querySelector('[data-muut32]'),sets=[...form.querySelectorAll('.pz32')];
  const grams=f=>[...f.querySelectorAll('.rw input[data-s]')].some(i=>i.value.trim()!=='');
  const nameOf=f=>f.querySelector('legend').textContent;
  const rows=f=>[...f.querySelectorAll('.rw')].map(rw=>({n:key(rw.querySelector('.nm32').value),c:[...rw.querySelectorAll('input[data-s]')]})).filter(r=>r.n);
  const all=()=>[...form.querySelectorAll('.rw input[data-s]')].filter(i=>i.value.trim()!==i.defaultValue.trim());
  let sent=false;
  const count=()=>{const n=all().length;say.textContent=n?n+' muudatust salvestamata':'';};
  const dia=()=>[...form.querySelectorAll('.dg30 input')].some(i=>i.value!==i.defaultValue);
  form.addEventListener('input',count);
  form.addEventListener('click',()=>setTimeout(count,0)); // «Arvuta» of 20.30 fills cells without an event
  // copy from a pizza: the list is made when it is opened, the most similar first
  const fill=sel=>{const me=sel.closest('.pz32'),mine=new Set(rows(me).map(r=>r.n)),o=[];
   sets.forEach((f,i)=>{if(f===me||!grams(f))return;const same=rows(f).filter(r=>mine.has(r.n)&&r.c.some(c=>c.value.trim()!=='')).length;if(same)o.push([same,i,nameOf(f)]);});
   o.sort((a,b)=>b[0]-a[0]);
   sel.replaceChildren(new Option(o.length?'vali…':'täida enne üks pitsa',''),...o.map(x=>new Option(x[2]+' ('+x[0]+' ühist)',String(x[1]))));};
  form.querySelectorAll('[data-vota32]').forEach(sel=>{
   sel.addEventListener('pointerdown',()=>fill(sel));sel.addEventListener('focus',()=>fill(sel));
   sel.addEventListener('change',()=>{const from=sets[+sel.value],me=sel.closest('.pz32');if(sel.value===''||!from)return;
    const src=new Map(rows(from).map(r=>[r.n,r.c]));let n=0;
    for(const r of rows(me)){const s=src.get(r.n);if(!s)continue;r.c.forEach((c,i)=>{const v=s[i].value.trim();if(v===''||c.value.trim()!=='')return;c.value=v;c.dataset.pakkus30='';c.classList.add('pk30');n++;});}
    sel.value='';count();say.textContent=(n?n+' lahtrit võetud: '+nameOf(from):'Tühje ühiseid lahtreid polnud')+(all().length?'. '+all().length+' muudatust salvestamata':'');});});
  form.addEventListener('click',e=>{const b=e.target instanceof Element?e.target.closest('[data-rida32]'):null;if(!b)return;
   const box=b.closest('.pz32').querySelector('.ingt'),rw=document.createElement('div');rw.className='rw';
   const nm=document.createElement('input');nm.type='text';nm.className='nm32 uus32';nm.maxLength=50;nm.placeholder='nt Tainas';nm.setAttribute('aria-label','Uus koostisosa');rw.append(nm);
   document.querySelector('.pz32 .hd').querySelectorAll('span').forEach((s,i)=>{if(!i)return;const c=document.createElement('input');c.dataset.s=String(i-1);c.maxLength=12;c.inputMode='decimal';c.autocomplete='off';c.placeholder=s.textContent;c.setAttribute('aria-label',s.textContent);rw.append(c);});
   box.append(rw);nm.focus();});
  const only=form.querySelector('[data-puudu32]');
  if(only)only.addEventListener('change',()=>sets.forEach(f=>{f.hidden=only.checked&&f.hasAttribute('data-full');}));
  // Enter goes to the next cell, it does not save half a table
  form.addEventListener('keydown',e=>{if(e.key!=='Enter'||!(e.target instanceof HTMLInputElement))return;e.preventDefault();const l=[...form.querySelectorAll('.rw input:not([readonly])')].filter(i=>!i.closest('.pz32').hidden),n=l[l.indexOf(e.target)+1];if(!n)return;for(let d=n.closest('details');d;d=d.parentElement.closest('details'))d.open=true;n.focus();});
  form.addEventListener('submit',e=>{
   const lost=all().find(i=>!i.closest('.rw').querySelector('.nm32').value.trim());
   if(lost){e.preventDefault();const d=lost.closest('details');if(d)d.open=true;lost.closest('.rw').querySelector('.nm32').focus();say.textContent='Kirjuta koostisosa nimi.';return;}
   form.elements.c.value=JSON.stringify(all().map(i=>[i.closest('.pz32').dataset.id,i.closest('.rw').querySelector('.nm32').value.trim(),+i.dataset.s,i.value.trim()]));sent=true;});
  window.addEventListener('pageshow',()=>{sent=false;count();});
  window.addEventListener('beforeunload',e=>{if(!sent&&(all().length||dia()))e.preventDefault();});
 }
 const al=document.querySelector('form.alf32');
 if(al){
  al.addEventListener('change',e=>{const i=e.target;if(!(i instanceof HTMLInputElement)||!i.closest('.alg30'))return;const li=i.closest('li');
   const on=[...li.querySelectorAll('.alg30 input:checked')].map(x=>x.nextElementSibling.textContent);li.querySelector('[data-on32]').textContent=on.join(', ')||'Allergeene pole';
   li.querySelector('.ok32 input').checked=false;}); // changed after the tick: look once more
  const b=al.querySelector('[data-koik32]');
  if(b){b.hidden=false;b.addEventListener('click',()=>{let n=0;al.querySelectorAll('li:not(.q32) .ok32 input:not(:checked)').forEach(i=>{i.checked=true;n++;});
   al.querySelector('[data-koik32-say]').textContent=n+' märgitud. Vaata üle ja vajuta all „Salvesta”.';});}
 }
})();
