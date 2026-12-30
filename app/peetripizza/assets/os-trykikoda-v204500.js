/* Peetri Pizza v20.45 (127) — a file for a print shop: a PDF with 3 mm of extra picture on every side, crop marks, TrimBox and BleedBox.
   window.PPTrykk = {pdf, jpg, save, sheets, take, zip}: also used by Reklaam (poster, stand, banner) and by the order for a print shop (v20.53, 208). On ?v=trykised the button «Fail trükikojale» turns the sheets
   of the page into pictures of 300 dots an inch (labels 600) and puts them into the PDF. Made in this browser, nothing is sent.
   (125): when a menu is printed or saved, OS is told so, and remembers the prices of that day. */
(()=>{'use strict';
 const BLEED=3,SLUG=10,PT=72/25.4,F=n=>(Math.round(n*1000)/1000).toString();
 const save=(blob,file)=>{const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=file;document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),60000);};
 const jpg=(cv,q)=>new Promise((ok,no)=>cv.toBlob(b=>b?b.arrayBuffer().then(x=>ok(new Uint8Array(x)),no):no(new Error('blob')),'image/jpeg',q||0.93));
 /** pages: {jpg, w, h: pixels, mm: [width, height] after cutting, mirror}. mirror = the picture has no extra edge: its own edge is turned over; else it already covers the extra 3 mm. */
 async function pdf(pages,plain=false){ // plain (v20.69): the cut size only, no extra edge and no marks, for a usual printer
  const enc=s=>Uint8Array.from(s,c=>c.charCodeAt(0)),P=[],at=[];let n=0;
  const put=x=>{const u=typeof x==='string'?enc(x):x;P.push(u);n+=u.length;},obj=(i,s)=>{at[i]=n;put(i+' 0 obj\n'+s+'\nendobj\n');};
  put('%PDF-1.4\n%\u00e2\u00e3\u00cf\u00d3\n');obj(1,'<</Type/Catalog/Pages 2 0 R>>');obj(2,'<</Type/Pages/Kids['+pages.map((_,i)=>(3+i*3)+' 0 R').join(' ')+']/Count '+pages.length+'>>');
  pages.forEach((p,i)=>{
   const [w,h]=p.mm.map(x=>x*PT),s=plain?0:SLUG*PT,b=BLEED*PT,k=3+i*3,box=[s-b,s-b,w+2*b,h+2*b].map(F).join(' ');let c='q '+box+' re W n\n';
   if(p.mirror)for(const x of [-1,0,1])for(const y of [-1,0,1])c+='q '+F(x?-w:w)+' 0 0 '+F(y?-h:h)+' '+F(s+(x<0?0:x>0?2*w:0))+' '+F(s+(y<0?0:y>0?2*h:0))+' cm /I Do Q\n';
   else c+='q '+F(w+2*b)+' 0 0 '+F(h+2*b)+' '+F(s-b)+' '+F(s-b)+' cm /I Do Q\n';
   c+='Q\n0 0 0 1 K 0.25 w\n';const a=PT*1,e=s-b-PT*0.5; // marks stand outside the extra edge
   if(!plain)for(const x of [s,s+w])c+=F(x)+' '+F(a)+' m '+F(x)+' '+F(e)+' l S '+F(x)+' '+F(2*s+h-a)+' m '+F(x)+' '+F(2*s+h-e)+' l S\n';
   if(!plain)for(const y of [s,s+h])c+=F(a)+' '+F(y)+' m '+F(e)+' '+F(y)+' l S '+F(2*s+w-a)+' '+F(y)+' m '+F(2*s+w-e)+' '+F(y)+' l S\n';
   obj(k,'<</Type/Page/Parent 2 0 R/MediaBox[0 0 '+F(w+2*s)+' '+F(h+2*s)+']'+(plain?'':'/BleedBox['+[s-b,s-b,s+w+b,s+h+b].map(F).join(' ')+']')+'/TrimBox['+[s,s,s+w,s+h].map(F).join(' ')+']/Resources<</XObject<</I '+(k+2)+' 0 R>>>>/Contents '+(k+1)+' 0 R>>');
   obj(k+1,'<</Length '+c.length+'>>\nstream\n'+c+'\nendstream');
   at[k+2]=n;put((k+2)+' 0 obj\n<</Type/XObject/Subtype/Image/Width '+p.w+'/Height '+p.h+'/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length '+p.jpg.length+'>>\nstream\n');put(p.jpg);put('\nendstream\nendobj\n');
  });
  const x=n,m=at.length;put('xref\n0 '+m+'\n0000000000 65535 f \n'+at.slice(1).map(v=>String(v).padStart(10,'0')+' 00000 n \n').join('')+'trailer\n<</Size '+m+'/Root 1 0 R>>\nstartxref\n'+x+'\n%%EOF');
  return new Blob(P,{type:'application/pdf'});
 }

 const lim=ms=>window.AbortSignal&&AbortSignal.timeout?AbortSignal.timeout(ms):undefined; // v21.0.42: an answer that never comes does not hold the page
 const url=async u=>{const b=await (await fetch(u,{credentials:'same-origin',signal:lim(60000)})).blob();return new Promise((ok,no)=>{const r=new FileReader();r.onload=()=>ok(r.result);r.onerror=no;r.readAsDataURL(b);});};
 /** Rules of the page that touch the sheet, and its font, as text. */
 async function css(art){
  const o=[],font=getComputedStyle(art).fontFamily;
  const walk=async(L,base)=>{for(const r of L){
   if(r instanceof CSSStyleRule){let hit=true;const s=r.selectorText.replace(/::?(before|after|first-line|marker|placeholder|selection|backdrop|-webkit-[\w-]+|-moz-[\w-]+)/g,'');try{hit=[...art.querySelectorAll(s)].length>0||art.matches(s);}catch(_){hit=/(^|,)\s*$/.test(s);}if(hit)o.push(r.cssText);}
   else if(r instanceof CSSMediaRule){if(!/print/.test(r.conditionText)&&matchMedia(r.conditionText).matches)await walk(r.cssRules,base);}
   else if(r instanceof CSSFontFaceRule&&font.includes(r.style.getPropertyValue('font-family').replace(/["']/g,''))){const m=/url\((["']?)([^"')]+)\1\)/.exec(r.cssText);if(m){const u=new URL(m[2],base).href;o.push(r.cssText.replace(m[0],'url('+await url(u)+')'));}}
  }};
  for(const s of document.styleSheets){let L=null;try{L=s.cssRules;}catch(_){}if(L)await walk(L,s.href||location.href);}
  return o.join('\n')+'\n.tk43 :is(.sm34,.lb34,.lk39){outline:0!important;border-color:transparent!important}';
 }
 /** One sheet, or one card of it, as a picture with 3 mm more on every side. f: how many times bigger it is printed (A4 → A2 = 2). */
 async function shot(art,unit,mm,dpi,style,A,f=1){
  const all=[...art.querySelectorAll('*')],at=unit===art?-1:all.indexOf(unit),c=art.cloneNode(true),list=[...c.querySelectorAll('*')],u=at<0?c:list[at],ra=art.getBoundingClientRect(),ru=unit.getBoundingClientRect(),k=A[0]/ra.width;
  if(at>=0)[...u.parentElement.children].forEach(x=>{if(x!==u)x.style.visibility='hidden';});u.classList.add('u43');
  for(const i of c.querySelectorAll('img'))i.setAttribute('src',await url(i.src));for(const i of c.querySelectorAll('image'))i.setAttribute('href',await url(new URL(i.getAttribute('href'),location.href).href));
  const px=96/25.4,B=BLEED/f,W=mm[0]+2*B,H=mm[1]+2*B,x=(ru.left-ra.left)*k,y=(ru.top-ra.top)*k,S=getComputedStyle(art),X='http://www.w3.org/1999/xhtml';
  c.style.cssText='position:absolute;max-width:none;aspect-ratio:auto;box-shadow:none;overflow:visible;margin:0;width:'+A[0]*px+'px;height:'+A[1]*px+'px;left:'+(B-x)*px+'px;top:'+(B-y)*px+'px';
  const esc=t=>t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,"'"),html='<html xmlns="'+X+'"><style>'+esc(style)+'</style><body class="os93 tk43" style="position:relative;margin:0;background:#fff;width:'+W*px+'px;height:'+H*px+'px;overflow:hidden;font-family:'+esc(S.fontFamily)+';line-height:'+S.lineHeight+';color:'+S.color+'">'+new XMLSerializer().serializeToString(c)+'</body></html>'; // text, not elements: the page allows no inline style
  const pw=Math.round(W*f/25.4*dpi),ph=Math.round(H*f/25.4*dpi),svg='<svg xmlns="http://www.w3.org/2000/svg" width="'+pw+'" height="'+ph+'" viewBox="0 0 '+W*px+' '+H*px+'"><foreignObject x="0" y="0" width="'+W*px+'" height="'+H*px+'">'+html+'</foreignObject></svg>';
  const im=new Image();await new Promise((ok,no)=>{im.onload=ok;im.onerror=()=>no(new Error('svg'));im.src='data:image/svg+xml;charset=utf-8,'+encodeURIComponent(svg);});try{await im.decode();}catch(_){}
  const cv=document.createElement('canvas');cv.width=pw;cv.height=ph;const g=cv.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,pw,ph);g.drawImage(im,0,0,pw,ph);
  const p={jpg:await jpg(cv),w:pw,h:ph,mm:f===1?mm:mm.map(x=>Math.round(x*f))};cv.width=cv.height=1;return p;
 }
 const CARD=[['.sm34',[105,148.5]],['.lk39',[105,148.5]],['.lb34',[70,37]],['.pt43',[70,37]]];
 /** Sheets of a page → pages for pdf(). f: how many times bigger, dpi: for the bigger ones. */
 async function sheets(arts,f=1,dpi=300){
  const L=[];
  for(const art of arts){const wide=art.matches('.fo34,.si43'),A=art.matches('.rs49,.su61,.ka74')?[297,420]:wide?[297,210]:[210,297],one=CARD.find(([s])=>art.querySelector(s)),style=await css(art);
   L.push(one?await shot(art,art.querySelector(one[0]),one[1],one[1][0]<100?600:300,style,A):await shot(art,art,A,dpi,style,A,f));}
  return L;
 }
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
 /** Sheets of one page of OS, laid out on this page inside tmp (out of sight, but not display:none). */
 async function take(u,cls,tmp){
  const r=await fetch('./?'+u,{credentials:'same-origin',signal:lim(60000)});if(!r.ok)throw new Error('leht');
  const D=new DOMParser().parseFromString(await r.text(),'text/html'),A=[...D.querySelectorAll('.pv34 .sh34, .pl95')],w=document.createElement('div');if(!A.length)return [];
  w.className='pv34 '+cls+'34';A.forEach(a=>w.append(document.importNode(a,true)));tmp.textContent='';tmp.append(w);
  await Promise.all([...w.querySelectorAll('img')].map(i=>{i.loading='eager';return i.decode().catch(()=>{});}));if(document.fonts)await document.fonts.ready;
  await new Promise(x=>requestAnimationFrame(()=>requestAnimationFrame(x)));return [...w.children];
 }
 window.PPTrykk={pdf,jpg,save,sheets,take,zip};

 /* ---------- ?v=trykised ---------- */
 const box=document.getElementById('tr34'),btn=document.getElementById('tk43'),say=document.getElementById('ts43');if(!box)return;
 let told=false;const tell=()=>{if(told||!['menuu','voldik','suur'].includes(box.dataset.osa))return;told=true;fetch('./',{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'hd-note',csrf:box.dataset.csrf,osa:box.dataset.osa,id:box.dataset.id,lisa:box.dataset.lisa})}).catch(()=>{told=false;});};
 window.addEventListener('beforeprint',tell);
 const kind=document.getElementById('silt43');if(kind)kind.addEventListener('change',()=>{document.getElementById('pv43').hidden=kind.value!=='suletud';});
 const why=document.getElementById('puhul49');if(why)why.addEventListener('change',()=>{document.getElementById('pv49').hidden=why.value!=='synna';});
 if(!btn)return;
 btn.addEventListener('click',async()=>{
  btn.disabled=true;say.textContent='Teen faili…';
  try{
   const L=await sheets(document.querySelectorAll('.pv34 .sh34'));
   if(!L.length)throw new Error('tühi');const nm=box.dataset.osa+(['boonus','varvi'].includes(box.dataset.osa)?'':'-'+box.dataset.id)+'-trykikoda.pdf';
   save(await pdf(L),nm);tell();const m=L[0].mm;say.textContent='Fail on allalaadimistes: '+String(m[0]).replace('.',',')+' × '+String(m[1]).replace('.',',')+' mm'+(L.length>1?', '+L.length+' lehte':'')+', 3 mm varu ja lõikemärgid.';
  }catch(e){say.textContent='Selles brauseris ei õnnestunud. Ava leht arvutis Chrome’is.';}
  btn.disabled=false;
 });
})();
