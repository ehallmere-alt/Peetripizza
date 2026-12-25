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

 /* ---------- (10) picture for Facebook / Instagram ---------- */
 const A=new URL('reel-v1883/',(document.currentScript&&document.currentScript.src)||location.href).href;
 const T={peetri:{bg:'#ffd200',ink:'#141414',price:'#007a3d',pInk:'#fff',band:'#007a3d',logo:A+'peetri-logo-green.png'},pappa:{bg:'#c8102e',ink:'#fff',price:'#fff',pInk:'#c8102e',band:'#3b0d0a',logo:A+'pappa-logo.jpg'}};
 const load=src=>new Promise(ok=>{if(!src){ok(null);return;}const i=new Image();i.onload=()=>ok(i);i.onerror=()=>ok(null);i.src=src;});
 let fonts=null;
 const font=()=>fonts||(fonts=Promise.all([['800','montserrat-latin-800-normal.woff2'],['900','montserrat-latin-900-normal.woff2']].map(([w,f])=>new FontFace('PP30',`url(${A+f})`,{weight:w}).load().then(x=>document.fonts.add(x)))).catch(()=>{}));
 async function draw(cv,o,W,H){
  await font();const t=T[o.brand]||T.peetri,c=cv.getContext('2d');cv.width=W;cv.height=H;
  const [logo,pz]=await Promise.all([load(t.logo),load(o.pic?A+o.pic+'.webp':'')]);
  const tall=H>W,F=(w,p)=>`${w} ${p}px PP30, "Arial Black", sans-serif`;
  const lines=(s,max)=>{const L=[];for(const par of String(s||'').split('\n')){let l='';for(const w of par.split(/\s+/).filter(Boolean)){const n=l?l+' '+w:w;if(c.measureText(n).width>max&&l){L.push(l);l=w;}else l=n;}if(l)L.push(l);}return L;};
  const text=(s,w,size,min,max,rows,y,lh)=>{let p=size,L;do{c.font=F(w,p);L=lines(s,max);if(L.length<=rows&&L.every(l=>c.measureText(l).width<=max))break;p-=2;}while(p>min);L=L.slice(0,rows);L.forEach((l,i)=>c.fillText(l,W/2,y+i*p*lh));return y+L.length*p*lh;};
  c.fillStyle=t.bg;c.fillRect(0,0,W,H);c.textAlign='center';c.textBaseline='top';
  const bandH=tall?230:120;c.fillStyle=t.band;c.fillRect(0,H-bandH,W,bandH);
  let y=tall?150:36;
  if(logo){const h=tall?170:110,w=h*logo.naturalWidth/logo.naturalHeight;c.drawImage(logo,W/2-w/2,y,w,h);y+=h+(tall?50:20);}
  c.fillStyle=t.ink;y=text(o.t.toUpperCase(),900,tall?116:84,44,W-120,2,y,1.08)+(tall?30:12);
  // the price stands on the lower edge of the pizza, the text is under it
  const low=tall?520:275,r=Math.min((H-bandH-low-y)/2,W*.42),cy=y+r;
  if(pz&&r>60){c.save();c.beginPath();c.arc(W/2,cy,r,0,Math.PI*2);c.clip();const s=Math.max(2*r/pz.naturalWidth,2*r/pz.naturalHeight);c.drawImage(pz,W/2-pz.naturalWidth*s/2,cy-pz.naturalHeight*s/2,pz.naturalWidth*s,pz.naturalHeight*s);c.restore();}
  y=cy+r-(pz?(tall?70:52):0);
  if(o.p){let p=tall?120:88;do{c.font=F(900,p);p-=2;}while(c.measureText(o.p).width>W-260&&p>36);const w=c.measureText(o.p).width+90,h=p*1.45;
   c.fillStyle=t.price;c.beginPath();c.roundRect(W/2-w/2,y,w,h,h/2);c.fill();c.fillStyle=t.pInk;c.textBaseline='middle';c.fillText(o.p,W/2,y+h/2+p*.04);c.textBaseline='top';y+=h+(tall?34:14);}
  else y+=pz?(tall?100:64):0;
  c.fillStyle=t.ink;if(o.d)y=text(o.d,800,tall?50:34,22,W-140,tall?4:2,y,1.22)+(tall?20:8);
  text(o.when+(o.was&&o.p?' · tavaliselt '+o.was:''),800,tall?42:28,18,W-100,2,y,1.2);
  c.fillStyle='#fff';c.textBaseline='middle';c.font=F(900,tall?64:46);c.fillText(o.site,W/2,H-bandH/2-(tall?20:0));c.textBaseline='top';
 }
 document.addEventListener('click',async e=>{
  const b=e.target instanceof Element?e.target.closest('[data-suurus30]'):null;if(!b)return;
  const box=b.closest('[data-pilt30]'),cv=box.querySelector('canvas'),a=box.querySelector('a[download]');let o;try{o=JSON.parse(box.dataset.pilt30);}catch(_){return;}
  const [w,h]=b.dataset.suurus30.split('x').map(Number);await draw(cv,o,w,h);cv.hidden=false;
  box.querySelectorAll('[data-suurus30]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));
  cv.toBlob(bl=>{if(!bl)return;if(a.dataset.url)URL.revokeObjectURL(a.dataset.url);a.dataset.url=a.href=URL.createObjectURL(bl);a.download=(o.brand==='pappa'?'pappa':'peetri')+'-pakkumine-'+b.dataset.suurus30+'.png';a.hidden=false;},'image/png');
 });
})();
