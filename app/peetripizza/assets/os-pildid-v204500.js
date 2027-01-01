/* Peetri Pizza v20.45 — Kampaaniad → Reklaam: Fotod (126), Profiil (121), Wolt ja Bolt (122). Loaded after reklaam-v203700.js.
   Pictures are drawn in this browser and saved to its downloads. Only a photo of the folder is sent, to our own server. */
(()=>{'use strict';
 const lim=ms=>window.AbortSignal&&AbortSignal.timeout?AbortSignal.timeout(ms):undefined; // v21.0.46: an answer that never comes does not hold the page
 const R=window.PPReklaam,K=window.PPTrykk,$=id=>document.getElementById(id);if(!R||!K)return;const T=R.T,say=$('ms43'),wait=ms=>new Promise(r=>setTimeout(r,ms));
 const blob=(cv,t,q)=>new Promise((ok,no)=>cv.toBlob(b=>b?ok(b):no(new Error('blob')),t||'image/jpeg',q||0.93));

 /* ---------- (126) upload: at most 3000 px and under 1.9 MB, because the server takes 2 MB at once ---------- */
 async function send(file,csrf){
  let sent=false;
  try{
   const src=await new Promise((y,n)=>{const r=new FileReader();r.onload=()=>y(r.result);r.onerror=n;r.readAsDataURL(file);}),im=new Image();await new Promise((y,n)=>{im.onload=y;im.onerror=n;im.src=src;});
   let b=null;const c=document.createElement('canvas');for(const [max,q] of [[3000,0.9],[3000,0.82],[3000,0.72],[2400,0.72],[1800,0.7]]){const k=Math.min(1,max/Math.max(im.naturalWidth,im.naturalHeight));c.width=Math.round(im.naturalWidth*k);c.height=Math.round(im.naturalHeight*k);const g=c.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.imageSmoothingQuality='high';g.drawImage(im,0,0,c.width,c.height);b=await blob(c,'image/jpeg',q);if(b.size<1900000)break;}
   const f=new FormData();f.append('action','ft-fail');f.append('csrf',csrf);f.append('n',file.name);f.append('f',b,'foto.jpg');
   sent=true;const j=await (await fetch('./',{method:'POST',body:f,credentials:'same-origin',signal:lim(90000)})).json();return j.done?j:{err:j.err||'Ei salvestunud.'};
  }catch(_){return {err:sent?'Ühendus katkes. Vaata, kas foto on kaustas, muidu proovi uuesti.':'Seda faili ei saanud lugeda. Sobib JPG, PNG või WebP.'};}
 }
 const up=$('up43');
 if(up)up.addEventListener('change',async()=>{
  const st=$('us43'),L=[...up.files];let ok=0,err='';up.disabled=true;
  for(let i=0;i<L.length;i++){st.textContent='Laadin '+(i+1)+' / '+L.length+'…';const j=await send(L[i],up.dataset.csrf);if(j.done)ok++;else err=j.err;}
  up.disabled=false;up.value='';if(ok&&!err){location.href='?v=kampaaniad&osa=reklaam&leht=fotod&ok43=uus';return;}
  st.textContent=(ok?'Lisatud: '+ok+'. ':'')+err+(ok?' Laadi leht uuesti, et uusi näha.':'');
 });

 /* ---------- (121) covers, avatar, hours ---------- */
 const pf=$('pf43');
 if(pf){
  const d=JSON.parse(pf.dataset.c43),v0=d.varv,S={fb:[1702,630],google:[1920,1080],avatar:[1080,1080],ajad:[1080,1350],ajadg:[1200,900]},pp=d.brand==='pappa';
  const lh=w=>{const i=T.I[d.logo];return i?w*i.naturalHeight/i.naturalWidth:0;};
  /* v20.93: words, pizzas and photo; only what differs from the start is kept, so a new phone number on the site still comes through */
  const KEY='pp-kaaned-v20930-'+d.id,A0={n:d.place?d.place.name:'',a:d.place?[d.place.addr,d.place.phone].filter(Boolean).join(' · '):'',h:'Oleme avatud',f:''},P0=d.pics.slice(),V=Object.assign({},A0),fsrc=f=>'?v=ft-img&f='+f,ed=$('ed93');
  const tile=n=>[...ed.querySelectorAll('[data-pz93]')].find(b=>b.dataset.pz93===n),ftile=f=>[...ed.querySelectorAll('[data-ft93]')].find(b=>b.dataset.ft93===f),names=()=>d.pics.map(p=>p.n);
  try{const s=JSON.parse(localStorage.getItem(KEY)||'{}');for(const k of ['n','a','h'])if(typeof s[k]==='string')V[k]=s[k].slice(0,80);if(typeof s.f==='string'&&ftile(s.f))V.f=s.f;if(Array.isArray(s.p)&&s.p.length===P0.length&&s.p.every(tile))d.pics=s.p.map(n=>({n,src:tile(n).dataset.src}));if(typeof s.v==='string'&&pf.querySelector('[data-varv43="'+CSS.escape(s.v)+'"]'))d.varv=s.v;}catch(_){}
  function keep(){const s={};for(const k in A0)if(V[k]!==A0[k])s[k]=V[k];if(names().join('|')!==P0.map(p=>p.n).join('|'))s.p=names();$('re93').hidden=!Object.keys(s).length;if(d.varv!==v0)s.v=d.varv;try{if(Object.keys(s).length)localStorage.setItem(KEY,JSON.stringify(s));else localStorage.removeItem(KEY);}catch(_){}}
  function form(){ // the fields as the pictures are
   ed.querySelectorAll('[data-t93]').forEach(i=>{if(i.value!==V[i.dataset.t93])i.value=V[i.dataset.t93];});
   ed.querySelectorAll('[data-sl93]').forEach(b=>{const k=b.dataset.sl93,im=b.firstElementChild;if(k==='f'){im.hidden=!V.f;if(V.f)im.src=fsrc(V.f)+'&s=1';b.setAttribute('aria-pressed',String(!!V.f));}else{const p=d.pics[k];b.hidden=!p||!!V.f;if(p)im.src=(tile(p.n)||b).querySelector('img').src;}});
   pf.querySelectorAll('[data-varv43]').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset.varv43===d.varv)));
   ed.querySelectorAll('[data-pz93]').forEach(b=>b.setAttribute('aria-pressed',String(slot!==''&&slot!=='f'&&!!d.pics[slot]&&d.pics[slot].n===b.dataset.pz93)));ed.querySelectorAll('[data-ft93]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.ft93===V.f)));
  }
  let slot='';
  function open(k){slot=k;$('pz93').hidden=k===''||k==='f';if($('ft93'))$('ft93').hidden=k!=='f';ed.querySelectorAll('[data-sl93]').forEach(b=>b.setAttribute('aria-expanded',String(b.dataset.sl93===k)));}
  async function redo(){form();keep();await Promise.all(d.pics.map(p=>T.load(p.src)).concat(T.load(V.f?fsrc(V.f):'')));if(V.f&&!T.I[fsrc(V.f)]){V.f='';form();keep();say.textContent='Seda fotot ei saanud avada.';}show();}
  /** A logo with its middle at X, its top at y. */
  const mid=(x,X,y,w,c)=>{const h=lh(w);T.logo(x,d,X+w/2,y+h,w,T.dark(c[0]));return h;};
  function draw(cv,k,z){
   const [W,H]=S[k];z=z||1;cv.width=Math.round(W*z);cv.height=Math.round(H*z);const x=cv.getContext('2d'),c=T.pal(d);x.scale(z,z);x.imageSmoothingQuality='high';x.fillStyle=c[0];x.fillRect(0,0,W,H);
   const name=V.n,addr=V.a,ph=V.f&&T.I[fsrc(V.f)];
   if(k==='fb'){ // the middle 1280 is seen on a phone; the round picture of the page covers the left lower corner
    // v20.93: the owner's photo takes the left half, away from the words
    const X=ph?1171:W/2,w=ph?580:780;if(ph)T.photo(x,ph,0,0,W/2,H,0);else{T.pizza(x,d,0,150,H/2,600,-0.2);T.pizza(x,d,1,W-150,H/2,600,0.3);}
    const q=T.small(x,name,w,74,1,16),a=T.small(x,addr,Math.min(w,720),Math.min(34,q[0]*0.8),2,14);let y=(pp?56:70)-Math.max(0,a[1].length-1)*a[0]*1.3; // two small lines: everything a line higher
    y+=mid(x,X,y,pp?230:430,c)+(pp?84:100);T.text(x,q[1][0]||'',X,y,q[0],T.B,c[1],'center');a[1].forEach((l,i)=>T.text(x,l,X,y+52+i*a[0]*1.3,a[0],T.B,c[3],'center'));
   }else if(k==='google'){
    if(ph)T.photo(x,ph,840,0,W-840,H,0);else{T.pizza(x,d,1,1610,250,560,0.4);T.pizza(x,d,2,1620,850,560,-0.5);T.pizza(x,d,0,1200,540,760,-0.2);}const w=pp?300:520,h=lh(w),q=T.small(x,name,660,84,2,40),a=T.small(x,addr.replace(' · ','\n'),660,40,3,16),more=Math.max(0,q[1].length-1)*q[0]*1.15+66,all=h+110+more+a[1].length*a[0]*1.4+30;
    let y=Math.max(50,Math.min(250,H-70-all));T.logo(x,d,110+w,y+h,w,T.dark(c[0]));y+=h+110;q[1].forEach((l,i)=>T.text(x,l,110,y+i*q[0]*1.15,q[0],T.B,c[1]));y+=more;a[1].forEach((l,i)=>T.text(x,l,110,y+i*a[0]*1.4,a[0],T.B,c[3]));T.text(x,d.site,110,y+a[1].length*a[0]*1.4+30,46,T.B,c[1]);
   }else if(k==='avatar'){const w=pp?600:800,h=lh(w);mid(x,W/2,H/2-h/2,w,c);
   }else{
    const g=k==='ajadg',m=g?80:84,top=g?70:84,w=g?(pp?130:240):(pp?190:300),n=d.h.length,h=lh(w);T.logo(x,d,W-m,top+h,w,T.dark(c[0]));const hd=T.head(x,{t:V.h},g?700:540,g?110:170,g?190:330);hd.l.forEach((l,i)=>T.text(x,l.s,m,top+l.y,l.px,T.H,i?c[2]:c[1]));
    const y0=top+Math.max(hd.h,h)+(g?40:70),y1=H-(g?150:200),row=Math.min((y1-y0)/n,g?130:200),px=Math.min(row*0.56,g?70:82);let y=y0+((y1-y0)-row*n)/2;
    d.h.forEach(([a,b],i)=>{const by=y+row*(i+0.5)+px*0.35;T.text(x,a,m,by,px,T.B,c[3]);T.text(x,b||'Kinni',W-m,by,px,T.B,b?c[1]:c[2],'right');if(i){x.globalAlpha=0.25;x.fillStyle=c[3];x.fillRect(m,y+row*i,W-2*m,3);x.globalAlpha=1;}});
    const q=T.small(x,name,W-2*m,g?44:52,1,16);T.text(x,q[1][0]||'',m,H-(g?88:118),q[0],T.B,c[1]);const a=T.small(x,[addr,d.site].filter(Boolean).join(' · '),W-2*m,g?30:34,1,12);T.text(x,a[1][0]||'',m,H-(g?42:62),a[0],T.B,c[3]);
   }
   return cv;
  }
  const L=[...pf.querySelectorAll('[data-p43]')],show=()=>L.forEach(cv=>draw(cv,cv.dataset.p43,0.5)),one=async k=>K.save(await blob(draw(document.createElement('canvas'),k)),d.fn+'-'+{fb:'facebook-kaas',google:'google-kaas',avatar:'profiilipilt',ajad:'lahtiolekuajad',ajadg:'lahtiolekuajad-google'}[k]+'.jpg');
  pf.addEventListener('click',async e=>{const b=e.target instanceof Element?e.target.closest('button'):null;if(!b)return;
   if(b.dataset.varv43){d.varv=b.dataset.varv43;form();keep();show();}
   else if(b.dataset.sl93){open(slot===b.dataset.sl93?'':b.dataset.sl93);form();}
   else if(b.dataset.pz93){const n=b.dataset.pz93,i=+slot,j=names().indexOf(n);if(j>=0)d.pics[j]=d.pics[i];d.pics[i]={n,src:b.dataset.src};open('');redo();} // already on the picture: the two change places
   else if(b.dataset.ft93!==undefined){V.f=b.dataset.ft93;open('');redo();}
   else if(b.id==='re93'){Object.assign(V,A0);d.pics=P0.slice();open('');redo();}
   else if(b.dataset.sv43||b.id==='all43'){b.disabled=true;try{for(const k of b.dataset.sv43?[b.dataset.sv43]:L.map(c=>c.dataset.p43)){await one(k);if(!b.dataset.sv43)await wait(450);}say.textContent=b.dataset.sv43?'Pilt on allalaadimistes.':'Kõik pildid on allalaadimistes.';}catch(_){say.textContent='Salvestamine ei õnnestunud. Proovi uuesti.';}b.disabled=false;}});
  ed.addEventListener('input',e=>{const k=e.target.dataset.t93;if(!k)return;V[k]=e.target.value;keep();show();});
  const u=$('up93');
  if(u)u.addEventListener('change',async()=>{const f=u.files[0],st=$('us93');if(!f)return;u.disabled=true;st.textContent='Laadin…';const j=await send(f,d.csrf);u.disabled=false;u.value='';st.textContent=j.done?'':j.err;if(!j.done)return;
   const b=ftile('').cloneNode(true),im=document.createElement('img');im.alt='';im.width=im.height=96;im.src=fsrc(j.done)+'&s=1';b.dataset.ft93=j.done;b.firstElementChild.replaceWith(im);b.lastElementChild.textContent=f.name.replace(/\.[a-z0-9]{2,5}$/i,'');ftile('').after(b);V.f=j.done;open('');redo();});
  form();R.ready(d).then(redo);
 }

 /* ---------- (122) Wolt and Bolt: white background, the dish in the middle, no text and no logo ---------- */
 const wo=$('wo43');
 if(wo){
  const S={wolt:[1920,1080],bolt:[1600,1200]},L=[...wo.querySelectorAll('[data-src]')];let to=wo.querySelector('[data-w43="wolt"]')?'wolt':'bolt',busy=false;
  function draw(cv,b,z){
   const [W,H]=S[to],x=cv.getContext('2d'),im=T.I[b.dataset.src];cv.width=Math.round(W*z);cv.height=Math.round(H*z);x.scale(z,z);x.imageSmoothingQuality='high';x.fillStyle='#fff';x.fillRect(0,0,W,H);if(!im)return cv;const w=im.naturalWidth,h=im.naturalHeight;
   if(b.dataset.own==='1'){const s=Math.max(W/w,H/h);x.drawImage(im,(W-w*s)/2,(H-h*s)/2,w*s,h*s);return cv;} // the owner's photo fills the picture
   const s=Math.min(W*0.8/w,H*0.86/h),r=w*s/2;if(/reklaam-v203700/.test(b.dataset.src)){const g=x.createRadialGradient(W/2,H/2+r*0.05,r*0.86,W/2,H/2+r*0.05,r*1.1);g.addColorStop(0,'rgba(40,25,10,.34)');g.addColorStop(1,'rgba(40,25,10,0)');x.fillStyle=g;x.fillRect(0,0,W,H);}
   x.drawImage(im,(W-w*s)/2,(H-h*s)/2,w*s,h*s);return cv;
  }
  const size=b=>{const i=T.I[b.dataset.src];return i?Math.min(i.naturalWidth,i.naturalHeight):0;};
  /** Bolt does not show a file under 200 KB. */
  async function file(b){const cv=draw(document.createElement('canvas'),b,1);let f=null;for(const q of [0.93,0.98,1]){f=await blob(cv,'image/jpeg',q);if(to!=='bolt'||f.size>=210000)return [f,'.jpg'];}return [await blob(cv,'image/png'),'.png'];}
  const io=new IntersectionObserver(E=>E.forEach(async e=>{if(!e.isIntersecting)return;const b=e.target;io.unobserve(b);await T.load(b.dataset.src);draw(b.firstElementChild,b,0.25);b.lastElementChild.textContent=b.dataset.own==='1'?'Sinu foto':size(b)<700?'väike foto':'';}),{rootMargin:'400px'});
  const show=()=>{L.forEach(b=>{io.unobserve(b);io.observe(b);});$('wi43').textContent={wolt:'Wolt: 1920 × 1080, valge taust, ilma teksti ja logota.',bolt:'Bolt: 1600 × 1200, valge taust, ilma teksti ja logota.'}[to]+' „Väike foto” tuleb kodulehelt ja võib jääda uduseks. Wolt või Bolt võib selle tagasi lükata.';};
  const crc=(()=>{const t=new Uint32Array(256);for(let i=0;i<256;i++){let c=i;for(let k=0;k<8;k++)c=c&1?0xEDB88320^(c>>>1):c>>>1;t[i]=c>>>0;}return u=>{let c=0xFFFFFFFF;for(let i=0;i<u.length;i++)c=t[(c^u[i])&255]^(c>>>8);return (c^0xFFFFFFFF)>>>0;};})();
  function zip(F){ // stored, not packed: pictures are packed already
   const P=[],D=[];let n=0,m=0;const w=new Date(),day=((w.getFullYear()-1980)<<9)|((w.getMonth()+1)<<5)|w.getDate();
   const head=(sig,extra,x,u)=>{const b=new DataView(new ArrayBuffer(extra?46:30));let o=0;const s=v=>{b.setUint16(o,v,true);o+=2;},l=v=>{b.setUint32(o,v,true);o+=4;};l(sig);if(extra)s(20);s(20);s(0x0800);s(0);s(0);s(day);l(crc(u));l(u.length);l(u.length);s(x.length);s(0);if(extra){s(0);s(0);s(0);l(0);l(n);}return new Uint8Array(b.buffer);};
   for(const [name,u] of F){const x=new TextEncoder().encode(name),c=head(0x02014b50,1,x,u),h=head(0x04034b50,0,x,u);D.push(c,x);m+=c.length+x.length;P.push(h,x,u);n+=h.length+x.length+u.length;}
   const e=new DataView(new ArrayBuffer(22));e.setUint32(0,0x06054b50,true);e.setUint16(8,F.length,true);e.setUint16(10,F.length,true);e.setUint32(12,m,true);e.setUint32(16,n,true);return new Blob([...P,...D,e.buffer],{type:'application/zip'});
  }
  wo.addEventListener('click',async e=>{const b=e.target instanceof Element?e.target.closest('button'):null;if(!b||busy)return;
   if(b.dataset.w43){to=b.dataset.w43;wo.querySelectorAll('[data-w43]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));show();return;}
   busy=true;try{
    if(b.dataset.src){await T.load(b.dataset.src);if(!size(b))throw new Error('foto');const [f,x]=await file(b);K.save(f,to+'-'+b.dataset.fn+x);say.textContent='Pilt on allalaadimistes.';}
    else if(b.id==='zip43'){const F=[];let bad=0;for(let i=0;i<L.length;i++){say.textContent='Teen pilte: '+(i+1)+' / '+L.length;await T.load(L[i].dataset.src);if(!size(L[i])){bad++;continue;}const [f,x]=await file(L[i]);F.push([L[i].dataset.fn+x,new Uint8Array(await f.arrayBuffer())]);await wait(0);}
     K.save(zip(F),to+'-'+wo.dataset.fn+'.zip');say.textContent='Valmis: '+(F.length===1?'1 pilt':F.length+' pilti')+' ühes ZIP-failis.'+(bad?' '+bad+' jäi tegemata.':'');}
   }catch(_){say.textContent='Salvestamine ei õnnestunud. Proovi uuesti või ava leht arvutis.';}busy=false;});
  show();
 }
})();
