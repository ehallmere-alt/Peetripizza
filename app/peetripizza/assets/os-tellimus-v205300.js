/* Peetri Pizza v20.53 (208) — ?v=trykised&osa=tellimus: the chosen sheets of the chosen pizzerias as PDFs in one ZIP, and the letter for the print shop.
   Each sheet is taken from its own page of OS (the same one that is printed), so there is no second drawing. Nothing is sent anywhere. */
(()=>{'use strict';
 const box=document.getElementById('tl53'),K=window.PPTrykk,$=id=>document.getElementById(id);if(!box||!K||!K.sheets)return;
 const go=$('go53'),sum=$('sum53'),tmp=$('tm53'),mx=$('mx53'),SIZE={A4:[210,297,1,300],A3:[297,420,297/210,300],A2:[420,594,2,200]};
 const li=[...box.querySelectorAll('.as53>li')],pl=[...box.querySelectorAll('.ko53 input')],name={};pl.forEach(x=>{name[x.value]=x.closest('label').querySelector('span:last-child').textContent.trim();});
 const own={},num=v=>Math.max(0,Math.min(9999,Math.floor(Number(v)||0)));let last=null;
 /** What is chosen: [{a,u,n,w,one,s,c:{pizzeria:pieces}}] */
 const want=()=>{const P=pl.filter(x=>x.checked).map(x=>x.value);
  return li.filter(x=>x.querySelector('input[type=checkbox]').checked).map(x=>{const s=x.querySelector('select'),q=num(x.querySelector('input[type=number]').value),can=x.dataset.p.split(','),c={};
   P.forEach(i=>{if(!can.includes(i))return;const o=own[x.dataset.a+'|'+i],n=o===undefined?q:o;if(n)c[i]=n;});
   return {a:x.dataset.a,u:x.dataset.u,n:x.dataset.n,w:x.dataset.w||'',one:!!x.dataset.one,s:s?s.value:x.querySelector('[data-s]').dataset.s,q,c};}).filter(x=>Object.keys(x.c).length);};
 const total=c=>Object.values(c).reduce((a,b)=>a+b,0),files=W=>W.reduce((a,x)=>a+(x.one?1:Object.keys(x.c).length),0);
 function show(){
  const W=want(),n=files(W);go.disabled=!n;sum.textContent=n?W.reduce((a,x)=>a+total(x.c),0)+' tk, '+n+(n===1?' fail':' faili'):'Vali vähemalt üks trükis ja pitseeria.';
  const act=document.activeElement&&document.activeElement.dataset?document.activeElement.dataset.k:'';if(act)return; // somebody types in the table
  mx.textContent='';const on=li.filter(x=>x.querySelector('input[type=checkbox]').checked);
  pl.filter(x=>x.checked).forEach(p=>{const f=document.createElement('fieldset'),l=document.createElement('legend');l.textContent=name[p.value];f.append(l);
   on.forEach(x=>{if(!x.dataset.p.split(',').includes(p.value))return;const b=document.createElement('label'),t=document.createElement('span'),i=document.createElement('input'),k=x.dataset.a+'|'+p.value;
    t.textContent=x.dataset.n;i.type='number';i.min='0';i.max='9999';i.inputMode='numeric';i.dataset.k=k;i.placeholder=x.querySelector('input[type=number]').value;i.value=own[k]===undefined?'':own[k];b.append(t,i);f.append(b);});
   if(f.children.length>1)mx.append(f);});
  if(!mx.children.length)mx.textContent='Vali enne trükised ja pitseeriad.';
 }
 box.addEventListener('input',e=>{const k=e.target.dataset?e.target.dataset.k:'';if(k){if(e.target.value==='')delete own[k];else own[k]=num(e.target.value);}show();});
 $('all53').addEventListener('click',()=>{pl.forEach(x=>{x.checked=true;});show();});$('none53').addEventListener('click',()=>{pl.forEach(x=>{x.checked=false;});show();});

 /* ZIP without packing: PDFs are packed already */
 const T=(()=>{const t=new Uint32Array(256);for(let i=0;i<256;i++){let c=i;for(let k=0;k<8;k++)c=c&1?0xEDB88320^(c>>>1):c>>>1;t[i]=c>>>0;}return t;})();
 const crc=u=>{let c=0xFFFFFFFF;for(let i=0;i<u.length;i++)c=T[(c^u[i])&255]^(c>>>8);return (c^0xFFFFFFFF)>>>0;};
 async function zip(F){
  const P=[],C=[],d=new Date(),dt=((d.getFullYear()-1980)<<9)|((d.getMonth()+1)<<5)|d.getDate(),tm=(d.getHours()<<11)|(d.getMinutes()<<5);let at=0,cl=0;
  for(const [n,b] of F){const u=new Uint8Array(await b.arrayBuffer()),nm=new TextEncoder().encode(n),c=crc(u);
   const h=(len,sig)=>{const v=new DataView(new ArrayBuffer(len));let p=0;const w=(x,s)=>{if(s===4)v.setUint32(p,x,true);else v.setUint16(p,x,true);p+=s;};w(sig,4);if(sig===0x02014b50)w(20,2);w(20,2);w(0x800,2);w(0,2);w(tm,2);w(dt,2);w(c,4);w(u.length,4);w(u.length,4);w(nm.length,2);w(0,2);if(sig===0x02014b50){w(0,2);w(0,2);w(0,2);w(0,4);w(at,4);}return v.buffer;};
   C.push(h(46,0x02014b50),nm);cl+=46+nm.length;P.push(h(30,0x04034b50),nm,b);at+=30+nm.length+u.length;}
  const e=new DataView(new ArrayBuffer(22));e.setUint32(0,0x06054b50,true);e.setUint16(8,F.length,true);e.setUint16(10,F.length,true);e.setUint32(12,cl,true);e.setUint32(16,at,true);
  return new Blob([...P,...C,e.buffer],{type:'application/zip'});
 }
 const slug=t=>t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,50)||'leht';
 /** Sheets of one page of OS, laid out on this page. */
 async function take(u,cls){
  const r=await fetch('./?'+u,{credentials:'same-origin'});if(!r.ok)throw new Error('leht');
  const D=new DOMParser().parseFromString(await r.text(),'text/html'),A=[...D.querySelectorAll('.pv34 .sh34, .pl95')],w=document.createElement('div');if(!A.length)return [];
  w.className='pv34 '+cls+'34';A.forEach(a=>w.append(document.importNode(a,true)));tmp.textContent='';tmp.append(w);
  await Promise.all([...w.querySelectorAll('img')].map(i=>{i.loading='eager';return i.decode().catch(()=>{});}));if(document.fonts)await document.fonts.ready;
  await new Promise(x=>requestAnimationFrame(()=>requestAnimationFrame(x)));return [...w.children];
 }
 const dim=x=>x.w||(x.s+' ('+SIZE[x.s][0]+' × '+SIZE[x.s][1]+' mm)');
 function letter(W,zipName){
  const note=$('mk53').value.trim(),L=['Tere!','','Palun hinnapakkumist ja trükki:',''];
  W.forEach((x,i)=>{L.push((i+1)+'. '+x.n+', '+dim(x)+', kokku '+total(x.c)+' tk');const c=Object.entries(x.c);
   if(x.one)L.push('   Fail: '+x.f[0][1]);else x.f.forEach(([p,f])=>L.push('   '+name[p]+': '+x.c[p]+' tk, fail '+f));if(c.length>1&&x.one)L.push('   Jaotus: '+c.map(([p,n])=>name[p]+' '+n).join(', '));L.push('');});
  L.push('Failid on pakis '+zipName+': PDF, igal lehel 3 mm varu ja lõikemärgid, värvid RGB.');if(note)L.push('',note);L.push('','Robinsoni Restoranid');return L.join('\n');
 }
 go.addEventListener('click',async()=>{
  const W=want(),all=files(W);if(!all)return;if(all>150){sum.textContent='Korraga kuni 150 faili. Praegu '+all+'. Tee kaks tellimust.';return;}
  const F=[],miss=[],used={};let n=0;go.disabled=true;box.setAttribute('aria-busy','true');$('ok53').hidden=true;
  for(const x of W){x.f=[];const Z=SIZE[x.s]||[0,0,1,300],P=Object.keys(x.c);
   for(const p of x.one?P.slice(0,1):P){sum.textContent='Teen faile: '+(++n)+' / '+all+'. Ära sulge lehte.';
    try{const A=await take(x.u+p,x.a.startsWith('k-')?'plakat':x.a);if(!A.length){miss.push(x.n+': '+name[p]);delete x.c[p];continue;}
     const a3=['retseptid','suur','kalender'].includes(x.a),f=a3?1:Z[2];let b=slug(x.n.replace(/, (kahepoolne|plakat|ainult Peetri).*$/,''))+(SIZE[x.s]?'-'+x.s.toLowerCase():'')+(x.one?'':'-'+slug(name[p]));if(used[b])b+='-'+p;used[b]=1;
     F.push([b+'.pdf',await K.pdf(await K.sheets(A,f,a3?300:Z[3]))]);x.f.push([p,b+'.pdf']);
     if(['menuu','voldik','suur'].includes(x.a))fetch('./',{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'hd-note',csrf:box.dataset.csrf,osa:x.a,id:p,lisa:'1'})}).catch(()=>{}); // (125) remember the prices of this print
    }catch(_){miss.push(x.n+': '+name[p]);if(x.one)x.c={};else delete x.c[p];}
   }}
  tmp.textContent='';box.removeAttribute('aria-busy');const G=W.filter(x=>x.f.length);
  if(!G.length){sum.textContent='Ühtegi faili ei saanud teha. Ava leht arvutis Chrome’is või vali teised trükised.';go.disabled=false;return;}
  const nm='tellimus-'+box.dataset.paev+'.zip',tx=letter(G,nm);F.push(['kiri.txt',new Blob([tx.replace(/\n/g,'\r\n')],{type:'text/plain'})]);last=[await zip(F),nm];K.save(last[0],nm);
  let ok=false;try{const r=await fetch('./',{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'tl53',csrf:box.dataset.csrf,r:JSON.stringify(G.map(x=>({o:x.a,s:x.s,c:x.c})))})});ok=(await r.json()).ok===true;}catch(_){}
  $('fi53').textContent='Fail '+nm+' on allalaadimistes: '+(F.length-1)+' PDF ja kirja tekst.'+(ok?'':' Tellimust ei saanud OS-i salvestada, failid on korras.');
  const ou=$('ou53');ou.textContent='';miss.forEach(m=>{const l=document.createElement('li');l.textContent='Jäi välja, lehte pole: '+m;ou.append(l);});
  $('tx53').value=tx;$('ok53').hidden=false;$('ok53').scrollIntoView({block:'start'});go.disabled=false;show();
 });
 $('dl53').addEventListener('click',()=>{if(last)K.save(last[0],last[1]);});
 $('cp53').addEventListener('click',async e=>{const t=$('tx53'),b=e.currentTarget;let ok=false;try{await navigator.clipboard.writeText(t.value);ok=true;}catch(_){t.select();try{ok=document.execCommand('copy');}catch(__){}}b.textContent=ok?'Kopeeritud':'Vali tekst ja kopeeri';setTimeout(()=>{b.textContent='Kopeeri tekst';},2500);});
 show();
})();
