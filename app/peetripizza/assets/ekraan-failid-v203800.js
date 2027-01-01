/* Peetri Pizza v20.38 — the parts of a kava as ready pictures (tv.php?…&failid=1) for a screen system that takes only files, such as
   Wiscreen. Runs in the browser of the owner: every part is drawn by the same HTML and CSS as on the screen, exactly 1920×1080 or 1080×1920. */
(()=>{'use strict';
const B=document.body,q=new URLSearchParams(location.search),tall=q.get('pysti')==='1',W=tall?1080:1920,H=tall?1920:1080,list=document.getElementById('failid'),all=document.getElementById('koik'),say=document.getElementById('seis');
const data=async u=>{const r=await fetch(u);if(!r.ok)throw new Error(u);const b=await r.blob();return await new Promise((ok,no)=>{const f=new FileReader();f.onload=()=>ok(f.result);f.onerror=no;f.readAsDataURL(b);});};
const load=u=>new Promise((ok,no)=>{const i=new Image();i.onload=()=>ok(i);i.onerror=no;i.src=u;});
const seen={};const cached=u=>seen[u]=seen[u]||data(u);
let css='';
/* 21.0.49 (Eddyk 30.12): one video of the whole kava for a USB stick, for a TV without internet. A file cannot look at the clock, so a part
   that is shown only at some hours or days starts unticked. */
const mk=document.getElementById('tee'),vs=document.getElementById('vseis'),vo=document.getElementById('valmis');
const limits=s=>[s.d==='er'?'E–R':s.d==='lp'?'L–P':'',s.a||s.b?(s.a||'00:00')+'–'+(s.b||'24:00'):''].filter(Boolean).join(' ');
const style=async()=>{let t=await (await fetch('assets/ekraan-v203800.css?v=20.86.0')).text();for(const m of [...t.matchAll(/url\(([^)"]+)\)/g)])t=t.replace(m[0],'url('+await cached('assets/'+m[1])+')');return t.replace(/([\d.]+)rem/g,(x,n)=>n*10+'px')+'.kiht{transition:none!important}';};
const canvas=()=>{const c=document.createElement('canvas');c.width=W;c.height=H;return c;};
const draw=async(html,br)=>{
  const d=document.implementation.createHTMLDocument('').createElement('div');d.innerHTML=html;
  for(const i of d.querySelectorAll('img')){try{i.setAttribute('src',await cached(i.getAttribute('src')));}catch{i.remove();}}
  for(const i of d.querySelectorAll('image')){const h=i.getAttribute('href')||i.getAttribute('xlink:href');if(h&&!h.startsWith('data:'))i.setAttribute('href',await cached(h));}
  const x=new XMLSerializer().serializeToString(d);
  const svg='<svg xmlns="http://www.w3.org/2000/svg" width="'+W+'" height="'+H+'"><foreignObject width="'+W+'" height="'+H+'"><div xmlns="http://www.w3.org/1999/xhtml" class="'+br+(tall?' pysti':'')+'" style="position:relative;width:'+W+'px;height:'+H+'px;font:800 16px Montserrat,Arial,sans-serif;color:#161616"><style>'+css.replace(/&/g,'&amp;').replace(/</g,'&lt;')+'</style><div class="kiht leht on">'+x.replace(/^<div[^>]*>/,'').replace(/<\/div>$/,'')+'</div></div></foreignObject></svg>';
  const im=await load('data:image/svg+xml;charset=utf-8,'+encodeURIComponent(svg)),c=canvas(),g=c.getContext('2d');
  /* Safari shows the pictures inside only on a later drawing */
  for(let i=0;i<3;i++){g.drawImage(im,0,0);await new Promise(r=>setTimeout(r,i?120:40));}
  g.drawImage(im,0,0);return c;
};
const jpg=c=>new Promise((ok,no)=>c.toBlob(b=>b?ok(b):no(new Error('jpg')),'image/jpeg',.93));
const P=[];
const add=(url,name,video,part)=>{const li=document.createElement('li'),a=document.createElement('a');a.href=url;a.download=name;const p=document.createElement(video?'video':'img');p.src=url;if(video){p.muted=true;p.preload='metadata';}else p.alt='';const s=document.createElement('span');s.textContent='Laadi alla';a.append(p,s);li.append(a);
  if(part&&mk){const o=document.createElement('label'),c=document.createElement('input'),t=limits(part);c.type='checkbox';c.checked=!t;o.append(c,t?'Videosse ('+t+')':'Videosse');li.append(o);P.push({url,s:part,on:c});}
  list.append(li);return a;};
/* ---------- the video: H.264 made by the browser, put into a plain MP4 (index first, no fragments), what an old TV can read ---------- */
const FPS=25,GOP=50,REP=600; /* a key picture every 2 seconds; the kava is repeated up to about 10 minutes, so the TV starts over seldom */
const u32=n=>[n>>>24&255,n>>>16&255,n>>>8&255,n&255],u16=n=>[n>>>8&255,n&255],zero=n=>new Array(n).fill(0),str=t=>[...t].map(c=>c.charCodeAt(0));
const box=(t,...a)=>{let n=8;for(const x of a)n+=x.length;const o=new Uint8Array(n);o.set(u32(n));o.set(str(t),4);let i=8;for(const x of a){o.set(x,i);i+=x.length;}return o;};
const full=(t,f,...a)=>box(t,u32(f),...a);
const longs=L=>{const o=new Uint8Array(L.length*4),v=new DataView(o.buffer);L.forEach((n,i)=>v.setUint32(i*4,n));return o;};
const matrix=[1,0,0,0,1,0,0,0,16384].flatMap((n,i)=>u32(i%4===0&&i<8?65536:n));
const mp4=(G,avcc)=>{ /* G: groups of pictures [{b:Uint8Array,z:[sizes]}], every group starts with a key picture */
  const sizes=[],keys=[],off=[],per=[];let bytes=0;
  for(const g of G){keys.push(sizes.length+1);off.push(bytes);bytes+=g.b.length;for(const z of g.z)sizes.push(z);if(!per.length||per[per.length-2]!==g.z.length)per.push(off.length,g.z.length,1);}
  const n=sizes.length,ms=n*1000/FPS,D=n*1000,ftyp=box('ftyp',str('isom'),u32(512),str('isomiso2avc1mp41'));
  const moov=at=>box('moov',full('mvhd',0,u32(0),u32(0),u32(1000),u32(ms),u32(65536),u16(256),zero(10),matrix,zero(24),u32(2)),
    box('trak',full('tkhd',3,u32(0),u32(0),u32(1),u32(0),u32(ms),zero(16),matrix,u32(W*65536),u32(H*65536)),
      box('mdia',full('mdhd',0,u32(0),u32(0),u32(FPS*1000),u32(D),u16(0x55c4),u16(0)),full('hdlr',0,u32(0),str('vide'),zero(12),str('VideoHandler\0')),
        box('minf',full('vmhd',1,zero(8)),box('dinf',full('dref',0,u32(1),full('url ',1))),
          box('stbl',full('stsd',0,u32(1),box('avc1',zero(6),u16(1),zero(16),u16(W),u16(H),u32(0x480000),u32(0x480000),u32(0),u16(1),zero(32),u16(24),u16(65535),box('avcC',avcc))),
            full('stts',0,u32(1),u32(n),u32(1000)),full('stss',0,u32(keys.length),longs(keys)),full('stsc',0,u32(per.length/3),longs(per)),
            full('stsz',0,u32(0),u32(n),longs(sizes)),full('stco',0,u32(off.length),longs(off.map(x=>x+at))))))));
  const head=ftyp.length+moov(0).length+8;
  return new Blob([ftyp,moov(head),new Uint8Array(u32(bytes+8)),new Uint8Array(str('mdat')),...G.map(g=>g.b)],{type:'video/mp4'});
};
const codec=async()=>{if(!window.VideoEncoder)return null;
  for(const c of ['avc1.4d0028','avc1.640028','avc1.42e028']){const k={codec:c,width:W,height:H,framerate:FPS,bitrate:8e6,latencyMode:'quality',avc:{format:'avc'}};try{if((await VideoEncoder.isConfigSupported(k)).supported)return k;}catch(e){}}
  return null;};
const fitIn=(g,p,w,h)=>{const k=Math.min(W/w,H/h);g.fillStyle='#000';g.fillRect(0,0,W,H);g.drawImage(p,(W-w*k)/2,(H-h*k)/2,w*k,h*k);};
/* the colours of television (BT.709, 16–235): an old TV shows full-range colours too dark and too bright */
const yuv=g=>{const d=new Uint32Array(g.getImageData(0,0,W,H).data.buffer),n=W*H,o=new Uint8Array(n*3/2);let u=n,v=n+n/4;
  for(let y=0,i=0;y<H;y++)for(let x=0;x<W;x++,i++){const p=d[i],r=p&255,a=p>>8&255,b=p>>16&255;o[i]=(748*r+2516*a+254*b+67584>>12);
    if(!(y&1)&&!(x&1)){const q=d[i+W+1],R=r+(q&255),A=a+(q>>8&255),C=b+(q>>16&255);o[u++]=(-412*R-1387*A+1799*C+4096>>13)+128;o[v++]=(1799*R-1634*A-165*C+4096>>13)+128;}}
  return o;};
const TV={primaries:'bt709',transfer:'bt709',matrix:'bt709',fullRange:false};
const make=async(L,tell)=>{
  const k=await codec();if(!k)throw new Error('codec');
  const c=canvas(),g=c.getContext('2d',{willReadFrequently:true});let px=null,avcc=null,bad=null,n=0,out=[],last=-1;
  const E=new VideoEncoder({error:e=>{bad=e;},output:(x,m)=>{if(m&&m.decoderConfig&&m.decoderConfig.description&&!avcc){const d=m.decoderConfig.description;avcc=new Uint8Array(ArrayBuffer.isView(d)?d.buffer.slice(d.byteOffset,d.byteOffset+d.byteLength):d.slice(0));}
    if(x.timestamp<=last)bad=new Error('order');last=x.timestamp;const b=new Uint8Array(x.byteLength);x.copyTo(b);out.push({b,key:x.type==='key'});}});
  E.configure(k);
  const put=async(key,same)=>{if(bad)throw bad;if(!same)px=yuv(g);const f=new VideoFrame(px,{format:'I420',codedWidth:W,codedHeight:H,colorSpace:TV,timestamp:Math.round(n*1e6/FPS),duration:Math.round(1e6/FPS)});E.encode(f,{keyFrame:key});f.close();n++;let w=0;while(E.encodeQueueSize>8&&!bad){if(++w>4000)throw new Error('slow');await new Promise(r=>setTimeout(r,5));}};
  const take=async()=>{await E.flush();if(bad)throw bad;const o=[];for(const x of out){if(x.key||!o.length)o.push([]);o[o.length-1].push(x.b);}out=[];
    return o.map(a=>{const z=a.map(b=>b.length),b=new Uint8Array(z.reduce((p,q)=>p+q,0));let i=0;for(const x of a){b.set(x,i);i+=x.length;}return{b,z};});};
  /* a still picture is made once for 2 seconds and the same group is repeated: quick, and the picture never moves */
  const still=async s=>{for(let i=0;i<GOP;i++)await put(i===0,i>0);const[a]=await take();return Array.from({length:Math.max(1,Math.round(s*FPS/GOP))},()=>a);};
  const all=[];let left=0;
  try{for(let i=0;i<L.length;i++){const s=L[i].s,say=p=>tell('Teen videot: osa '+(i+1)+' / '+L.length+(p?' ('+p+'%)':''));say();
    try{
      if(s.v){
        const v=document.createElement('video');v.muted=true;v.playsInline=true;v.preload='auto';
        const until=(e,go)=>new Promise((ok,no)=>{const t=setTimeout(()=>no(new Error('video')),15000),end=f=>x=>{clearTimeout(t);v.removeEventListener(e,y);v.removeEventListener('error',z);f(x);},y=end(ok),z=end(no);v.addEventListener(e,y);v.addEventListener('error',z);go();});
        await until('loadeddata',()=>{v.src=s.u;v.load();});const N=Math.max(1,Math.floor(v.duration*FPS));if(!isFinite(N))throw new Error('video');
        for(let f=0;f<N;f++){const t=Math.min((f+.5)/FPS,v.duration-.01);if(Math.abs(v.currentTime-t)>.001)await until('seeked',()=>{v.currentTime=t;});fitIn(g,v,v.videoWidth,v.videoHeight);await put(f%GOP===0);if(f%25===0)say(Math.round(f*100/N));}
        all.push(...await take());v.removeAttribute('src');v.load();
      }else if(s.r){
        const R=window.PPReklaam,N=Math.floor((R.SEC||13)*FPS);await R.ready(s.r);
        for(let f=0;f<N;f++){R.film(c,s.r,f/FPS,'ekraan');await put(f%GOP===0);if(f%25===0)say(Math.round(f*100/N));}
        const a=await take();all.push(...a);if(s.s*FPS-N>=GOP)all.push(...await still(s.s-N/FPS));
      }else{const p=await load(L[i].url);fitIn(g,p,p.naturalWidth,p.naturalHeight);all.push(...await still(s.s));}
    }catch(e){if(bad)throw bad;left++;try{await take();}catch(x){throw x;}}
  }}finally{if(E.state!=='closed')E.close();}
  if(!all.length||!avcc)throw new Error('empty');
  const sec=all.reduce((p,q)=>p+q.z.length,0)/FPS,times=Math.max(1,Math.floor(REP/sec)),G=[];for(let i=0;i<times;i++)G.push(...all);
  return{blob:mp4(G,avcc),sec:sec*times,times,left};
};
if(mk){let old='';codec().then(k=>{if(!k){mk.hidden=true;vs.textContent='See brauser videot teha ei oska. Ava see leht arvutis Chrome’is.';}});
  mk.addEventListener('click',async()=>{const L=P.filter(x=>x.on.checked);if(!L.length){vs.textContent='Vali vähemalt üks osa: linnuke „Videosse” pildi all.';return;}
    mk.disabled=true;vo.hidden=true;if(old)URL.revokeObjectURL(old);old='';
    try{const r=await make(L,t=>{vs.textContent=t;}),a=vo.querySelector('a'),v=vo.querySelector('video');old=URL.createObjectURL(r.blob);a.href=old;a.download=B.dataset.nimi+'-'+B.dataset.paev+'.mp4';v.src=old;vo.hidden=false;
      vs.textContent='Video on valmis: '+Math.floor(r.sec/60)+' min '+Math.round(r.sec%60)+' s, '+Math.max(1,Math.round(r.blob.size/1048576))+' MB.'+(r.times>1?' Kava kordub videos '+r.times+' korda.':'')+(r.left?' '+r.left+' osa jäi välja, sest seda ei saanud lugeda.':'');
    }catch(e){vs.textContent='Videot ei saanud teha. Laadi leht uuesti või ava see arvutis Chrome’is.';}
    mk.disabled=false;});}
(async()=>{
  try{
    const f=await (await fetch('tv.php?j=1&eel=2&c='+B.dataset.c+'&id='+B.dataset.id)).json();css=await style();let n=0,bad=0;const links=[];
    for(const s of f.l){n++;say.textContent='Teen pilte: '+n+' / '+f.l.length;const no=String(n).padStart(2,'0'),nm=B.dataset.nimi+'-'+no;
      try{
        if(s.u){const t=await fetch(s.u,{method:'HEAD'}),x=(t.headers.get('Content-Type')||'').split('/')[1];if(!t.ok)throw new Error('fail');links.push(add(s.u,nm+'.'+(x==='jpeg'?'jpg':x),!!s.v,s));}
        else if(s.r){const c=canvas();await window.PPReklaam.ready(s.r);window.PPReklaam.draw(c,s.r,tall?'pusti':'ekraan');links.push(add(URL.createObjectURL(await jpg(c)),nm+'.jpg',false,s));}
        else links.push(add(URL.createObjectURL(await jpg(await draw(s.h,f.br))),nm+'.jpg',false,s));
      }catch(e){bad++;}
    }
    say.textContent=!links.length?'Kava on tühi või pitseeria menüüd ei saanud lugeda.':'Valmis: '+links.length+(links.length===1?' fail':' faili')+'.'+(bad?' '+bad+' jäi tegemata, laadi leht uuesti.':'');
    if(mk&&P.length)mk.disabled=false;
    if(links.length){all.disabled=false;all.addEventListener('click',async()=>{all.disabled=true;for(const a of links){a.click();await new Promise(r=>setTimeout(r,450));}all.disabled=false;});}
  }catch(e){say.textContent='Pilte ei saanud teha. Laadi leht uuesti või ava see Chrome’is.';}
})();
})();
