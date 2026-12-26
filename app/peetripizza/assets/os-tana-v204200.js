/* Peetri Pizza v20.44 — Robinsoni OS → Täna: order of the blocks (139) and the picture of a day (141). The picture is drawn and saved in
   this browser, nothing is sent. */
(()=>{'use strict';
 /* 139 */
 /* Täna is swapped every 20 s (os-live-v1894.js), so the arrows are switched on when the fold is opened, not once at the start */
 const ends=L=>[...L].forEach((li,i)=>{const [u,d]=li.querySelectorAll('button');li.querySelector('span').hidden=false;u.disabled=!i;d.disabled=i===L.length-1;});
 const ready=()=>{const l=document.querySelector('.mu42[open] ul');if(l)ends(l.children);};
 ready();document.addEventListener('toggle',e=>{if(e.target.id==='muuda42')ready();},true);
 document.addEventListener('click',e=>{const b=e.target.closest('.mu42 [data-m42]');if(!b)return;const li=b.closest('li');
  if(b.dataset.m42==='-1')li.previousElementSibling?.before(li);else li.nextElementSibling?.after(li);ends(li.parentElement.children);(b.disabled?li.querySelector('button:not(:disabled)'):b).focus();});
 /* 141 */
 const box=document.querySelector('[data-p42]');if(!box)return;
 const J=JSON.parse(box.dataset.p42),cv=box.querySelector('canvas'),x=cv.getContext('2d'),W=1080,H=1350,no=document.getElementById('ilma42'),say=box.querySelector('[role=status]');
 const F='"PPReklaamT","Arial",sans-serif',C=J.pappa?['#a80d25','#7d0a1c','#ffd9a8']:['#0f4a30','#08261a','#ffd400'];
 const img=src=>new Promise(ok=>{if(!src){ok(null);return;}const i=new Image();i.onload=()=>ok(i);i.onerror=()=>ok(null);i.src=src;});
 const font=async()=>{try{document.fonts.add(await new FontFace('PPReklaamT','url('+J.fonts[1]+')').load());}catch(_){/* the usual font */}};
 const T=(s,X,Y,px,col,w,al,max)=>{x.textAlign=al||'left';x.fillStyle=col;x.font=(w||400)+' '+px+'px '+F;while(max&&px>20&&x.measureText(s).width>max){px-=2;x.font=(w||400)+' '+px+'px '+F;}x.fillText(s,X,Y);return x.measureText(s).width;};
 const card=(X,Y,w,h)=>{x.fillStyle='rgba(255,255,255,.1)';x.beginPath();x.roundRect?x.roundRect(X,Y,w,h,28):x.rect(X,Y,w,h);x.fill();};
 let pics=null;
 function draw(){
  const hide=no.checked,g=x.createLinearGradient(0,0,W,H);g.addColorStop(0,C[0]);g.addColorStop(1,C[1]);x.fillStyle=g;x.fillRect(0,0,W,H);
  const [logo,pz]=pics;let lx=70;if(logo){const h=110,w=Math.min(190,logo.width/logo.height*h);x.save();x.beginPath();x.roundRect?x.roundRect(70,64,w,h,20):x.rect(70,64,w,h);x.clip();if(J.tile){x.fillStyle='#ffd400';x.fillRect(70,64,w,h);}const q=J.tile?14:0;x.drawImage(logo,70+q,64+q*h/w,w-2*q,h-2*q*h/w);x.restore();lx=70+w+32;}
  T(J.name,lx,112,46,'#fff',700,'left',W-lx-70);T(J.date,lx,164,34,'rgba(255,255,255,.8)',400,'left',W-lx-70);
  let y=300;
  if(!hide){T('Käive',70,y,36,'rgba(255,255,255,.8)');T(J.m,64,y+150,160,'#fff',800,'left',W-140);
   if(J.pc!==null)T((J.pc>0?'+':J.pc<0?'−':'')+Math.abs(J.pc)+'% '+J.vs,70,y+212,34,C[2],600,'left',W-140);y+=290;}
  card(70,y,455,170);card(555,y,455,170);T('Tellimusi',106,y+58,32,'rgba(255,255,255,.8)');T(String(J.n),104,y+138,74,'#fff',800);T('Pitsasid',591,y+58,32,'rgba(255,255,255,.8)');T(String(J.p),589,y+138,74,'#fff',800);y+=230;
  if(J.top){const s=hide?420:270,left=pz?70+s+40:70;if(pz){const k=Math.min(s/pz.width,s/pz.height);x.drawImage(pz,70+(s-pz.width*k)/2,y+(s-pz.height*k)/2,pz.width*k,pz.height*k);}
   const m=y+(pz?s/2:90);T('Päeva pitsa',left,m-62,34,'rgba(255,255,255,.8)');T(J.top,left,m+14,72,C[2],800,'left',W-left-70);T(J.topn+' tk',left,m+72,40,'#fff',600);y+=(pz?s:180)+70;}
  if(J.r.length>1){J.r.forEach((r,i)=>{const Y=y+i*62;if(Y>H-30)return;x.fillStyle='rgba(255,255,255,.2)';x.fillRect(70,Y-44,W-140,2);T(r[0],70,Y,36,'#fff',600,'left',620);T(hide?r[2]:r[1],W-70,Y,36,'#fff',700,'right');});}
 }
 const blob=()=>new Promise((ok,bad)=>cv.toBlob(b=>b?ok(b):bad(new Error('pilt')),'image/jpeg',.93));
 const name=()=>J.file+(no.checked?'-tiimile':'')+'.jpg';
 Promise.all([img(J.logo),img(J.pic),font()]).then(p=>{pics=p;draw();box.dataset.valmis='1';});
 no.addEventListener('change',()=>{if(pics)draw();});
 box.querySelector('[data-s42]').addEventListener('click',async()=>{try{const a=document.createElement('a');a.href=URL.createObjectURL(await blob());a.download=name();document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),60000);say.textContent='Pilt on salvestatud.';}catch(_){say.textContent='Ei õnnestunud. Proovi uuesti.';}});
 const sh=box.querySelector('[data-j42]');
 try{if(navigator.canShare&&navigator.canShare({files:[new File([''],'a.jpg',{type:'image/jpeg'})]}))sh.hidden=false;}catch(_){/* no sharing here */}
 sh.addEventListener('click',async()=>{try{await navigator.share({files:[new File([await blob()],name(),{type:'image/jpeg'})]});}catch(_){/* the owner closed it */}});
})();
