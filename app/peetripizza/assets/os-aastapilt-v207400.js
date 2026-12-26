/* Peetri Pizza v20.74 — Robinsoni OS → Aasta pilt (289). The picture is drawn and saved in this browser, nothing is sent. */
(()=>{'use strict';
 const box=document.querySelector('[data-p74]');if(!box)return;
 const J=JSON.parse(box.dataset.p74),cv=box.querySelector('canvas'),x=cv.getContext('2d'),say=box.querySelector('[role=status]');
 const F='"PPReklaamT","Arial",sans-serif',C=J.pappa?['#b40f28','#74081a','#ffd9a8']:['#0f4a30','#08261a','#ffd400'],SOFT='rgba(255,255,255,.82)';
 const img=src=>new Promise(ok=>{if(!src){ok(null);return;}const i=new Image();i.onload=()=>ok(i);i.onerror=()=>ok(null);i.src=src;});
 const font=async()=>{try{document.fonts.add(await new FontFace('PPReklaamT','url('+J.fonts[1]+')').load());}catch(_){/* the usual font */}};
 const T=(s,X,Y,px,col,w,max,al)=>{x.textAlign=al||'left';x.fillStyle=col;x.font=(w||400)+' '+px+'px '+F;while(max&&px>18&&x.measureText(s).width>max){px-=2;x.font=(w||400)+' '+px+'px '+F;}x.fillText(s,X,Y);return x.measureText(s).width;};
 const rr=(X,Y,w,h,r)=>{x.beginPath();if(x.roundRect)x.roundRect(X,Y,w,h,r);else x.rect(X,Y,w,h);};
 let pics=null,fmt='post';
 function head(X,Y,h,max){const logo=pics[0];let lx=X;
  if(logo){const w=Math.min(h*1.75,logo.width/logo.height*h);x.save();rr(X,Y,w,h,20);x.clip();if(J.tile){x.fillStyle='#ffd400';x.fillRect(X,Y,w,h);}const q=J.tile?14:0;x.drawImage(logo,X+q,Y+q*h/w,w-2*q,h-2*q*h/w);x.restore();lx=X+w+30;}
  T(J.name,lx,Y+h*.46,46,'#fff',700,max-(lx-X));T('Aasta '+J.y,lx,Y+h*.9,38,C[2],700);}
 function pizza(cx,cy,s){const p=pics[1];if(!p)return;x.save();x.shadowColor='rgba(0,0,0,.45)';x.shadowBlur=s*.06;x.shadowOffsetY=s*.025;const k=s/Math.max(p.width,p.height);x.drawImage(p,cx-p.width*k/2,cy-p.height*k/2,p.width*k,p.height*k);x.restore();}
 function cards(X,Y,w,h,L){const g=24,cw=(w-g*(L.length-1))/L.length;L.forEach(([a,b,c],i)=>{const l=X+i*(cw+g);x.fillStyle='rgba(255,255,255,.12)';rr(l,Y,cw,h,26);x.fill();T(a,l+30,Y+h*.27,30,SOFT,400,cw-60);T(b,l+30,Y+h*.62,54,'#fff',800,cw-60);if(c)T(c,l+30,Y+h*.86,30,SOFT,400,cw-60);});}
 function draw(){
  const wide=fmt==='lai',W=wide?1920:1080,H=wide?1080:1350;cv.width=W;cv.height=H;cv.className=box.className=wide?'lai':'';box.classList.add('pv42');
  const g=x.createLinearGradient(0,0,W,H);g.addColorStop(0,C[0]);g.addColorStop(1,C[1]);x.fillStyle=g;x.fillRect(0,0,W,H);
  const L=[['Kõige kiirem päev',J.day,J.date]];if(J.on>1)L.push(['Pitseeriaid',String(J.on),'']);
  const big=(X,Y,px,max)=>{T((J.over?'Küpsetasime üle':'Küpsetasime'),X,Y,44,SOFT,400);T(J.num,X-px*.04,Y+px*.95,px,C[2],800,max);T(J.unit,X,Y+px*.95+74,60,'#fff',700);};
  const fav=(X,Y,max)=>{if(!J.top)return;T('Aasta lemmik',X,Y,34,SOFT,400);T(J.top,X,Y+70,66,'#fff',800,max);};
  if(wide){head(90,80,130,900);big(90,350,230,940);pizza(1440,430,740);if(J.top){T('Aasta lemmik',1440,880,34,SOFT,400,0,'center');T(J.top,1440,950,66,'#fff',800,800,'center');}cards(90,760,940,200,L);T([J.site,J.note].filter(Boolean).join('  ·  '),90,1030,28,SOFT,400,1000);}
  else{head(70,64,120,W-140);big(70,290,220,W-140);if(pics[1]){pizza(795,775,470);fav(70,760,450);}else fav(70,760,W-140);cards(70,1050,W-140,200,L);T([J.site,J.note].filter(Boolean).join('  ·  '),70,1310,28,SOFT,400,W-140);}
  box.dataset.on=fmt;
 }
 const blob=()=>new Promise((ok,bad)=>cv.toBlob(b=>b?ok(b):bad(new Error('pilt')),'image/jpeg',.93)),name=()=>J.file+(fmt==='lai'?'-lai':'')+'.jpg';
 Promise.all([img(J.logo),img(J.pic),font()]).then(p=>{pics=p;draw();box.dataset.valmis='1';});
 box.querySelectorAll('[data-f74]').forEach(b=>b.addEventListener('click',()=>{fmt=b.dataset.f74;box.querySelectorAll('[data-f74]').forEach(q=>q.setAttribute('aria-pressed',String(q===b)));if(pics)draw();}));
 box.querySelector('[data-s74]').addEventListener('click',async()=>{try{const a=document.createElement('a');a.href=URL.createObjectURL(await blob());a.download=name();document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),60000);say.textContent='Pilt on salvestatud.';}catch(_){say.textContent='Ei õnnestunud. Proovi uuesti.';}});
 const sh=box.querySelector('[data-j74]');
 try{if(navigator.canShare&&navigator.canShare({files:[new File([''],'a.jpg',{type:'image/jpeg'})]}))sh.hidden=false;}catch(_){/* no sharing here */}
 sh.addEventListener('click',async()=>{try{await navigator.share({files:[new File([await blob()],name(),{type:'image/jpeg'})]});}catch(_){/* the owner closed it */}});
})();
