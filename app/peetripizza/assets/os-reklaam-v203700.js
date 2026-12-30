/* Peetri Pizza v20.37 — Robinsoni OS → Kampaaniad → Reklaam (owner 25.12: 85–89): the form, the plan and the holidays.
   The drawing is assets/reklaam-v203700.js. The picture, the PDF and the video are made in this browser and saved to its downloads;
   nothing is posted and nothing is sent. The plan is saved only with its own buttons. */
(()=>{'use strict';
 const root=document.getElementById('r37'),R=window.PPReklaam;if(!root||!R)return;
 const C=JSON.parse(root.dataset.c37),$=id=>document.getElementById(id);
 const WD={et:['','E','T','K','N','R','L','P'],ru:['','пн','вт','ср','чт','пт','сб','вс'],en:['','Mon','Tue','Wed','Thu','Fri','Sat','Sun']};

 /* ---------- one advert: from its fields to the data of the drawing (as pp203700_data() on the server) ---------- */
 const price=s=>{s=String(s||'').trim();const m=/^(\d{1,4})(?:[.,](\d{1,2}))?\s*€?$/.exec(s);return m?m[1]+','.concat((m[2]||'').padEnd(2,'0'))+' €':s;};
 const title=p=>p.length===1?p[0]:p.length===2?'Kumb võidab?':'Vali oma lemmik';
 const day=(s,y)=>{const [Y,M,D]=s.split('-');return Number(D)+'.'+M+(y?'.'+Y:'');};
 function dates(o,l){
  const a=o.from,b=o.to;if(a&&b)return a===b?day(a,1):day(a,a.slice(0,4)!==b.slice(0,4))+'–'+day(b,1);
  return a?{et:'alates ',ru:'с ',en:'from '}[l]+day(a,1):b?{et:'kuni ',ru:'до ',en:'until '}[l]+day(b,1):'';
 }
 function hours(o,l){
  const d=(o.wd||[]).map(Number),w=WD[l],r=[],h=x=>x.endsWith(':00')?String(parseInt(x,10)):parseInt(x,10)+x.slice(2);
  if(d.length)r.push(d.length>2&&d[d.length-1]-d[0]===d.length-1?w[d[0]]+'–'+w[d[d.length-1]]:d.map(x=>w[x]).join(', '));
  if(o.h1&&o.h2&&o.h1<o.h2)r.push(h(o.h1)+'–'+h(o.h2));return r.join(' ');
 }
 const when=(o,l)=>[hours(o,l),dates(o,l)].filter(Boolean).join(' · ');
 function data(o){
  const b=C.b[o.br];return {brand:o.br,t:o.t||title(o.p),d:o.d||'',hind:price(o.hind),was:o.hind?price(o.was):'',silt:o.silt||'',when:when(o,'et'),varv:o.varv,kuju:o.kuju||'',puha:o.puha||'',site:b.site,logo:b.logo,qr:b.qr,foto:o.foto?'?v=ft-img&f='+o.foto:'',fonts:C.fonts,
   place:C.pl[o.id]||null,pics:o.p.filter(n=>b.p[n]).map(n=>({n,src:C.dir+b.p[n][0]+'.webp'}))};
 }

 /* ---------- (88) texts: et / ru / en × a short, b playful, c formal ---------- */
 const HI={sober:['Head sõbrapäeva!','С Днём святого Валентина!','Happy Valentine’s Day!'],lihavotted:['Häid pühi!','Светлой Пасхи!','Happy Easter!'],jaan:['Head jaanipäeva!','С Яановым днём!','Happy Midsummer!'],halloween:['Õudselt hea pitsa','Ужасно вкусная пицца','Scary good pizza'],joulud:['Häid jõule!','С Рождеством!','Merry Christmas!']};
 const FUN={sober:['Lilled närtsivad, pitsa süüakse ära.','Цветы завянут, а пиццу съедят.','Flowers fade. Pizza gets eaten.'],lihavotted:['Munad on koksitud, aeg pitsaks.','Яйца уже побились, время пиццы.','The eggs are cracked. Time for pizza.'],jaan:['Lõke põleb, pitsa on soe.','Костёр горит, пицца горячая.','The bonfire is lit, the pizza is hot.'],halloween:['Komm või pomm? Pitsa!','Сладость или гадость? Пицца!','Trick or treat? Pizza!'],joulud:['Täna ei pea keegi pliidi ääres seisma.','Сегодня никому не надо стоять у плиты.','Nobody has to stand at the stove today.'],
  '':[['Viimane viil läheb alati kõige kiiremini.','Последний кусок всегда исчезает быстрее всех.','The last slice always goes first.'],['Sinu köök jääb täna puhtaks.','Твоя кухня сегодня останется чистой.','Your kitchen stays clean today.'],['Kõht ütles oma sõna. Meie kuulasime.','Живот сказал своё слово. Мы услышали.','Your stomach spoke. We listened.'],['Kutsu sõbrad. Või ära ütle kellelegi.','Зови друзей. Или никому не говори.','Invite friends. Or tell no one.']]};
 const and={et:' ja ',ru:' и ',en:' and '},cap=s=>s.charAt(0).toUpperCase()+s.slice(1);
 /** v20.97: `net` fb, ig or tt. Instagram and TikTok do not make an address in the text a link and find posts by the words with #; on TikTok the text is one short piece. */
 const tags=(o,l,net)=>{const T=[o.br==='pappa'?'#PappaPizza':'#PeetriPizza',{et:'#pitsa',ru:'#пицца',en:'#pizza'}[l]];if(net!=='fb'){if(l!=='en')T.push('#pizza');o.p.slice(0,3).forEach(n=>T.push('#'+n.replace(/[^\p{L}\p{N}]+/gu,'')));T.push(net==='tt'?'#eestitiktok':'#Eesti');}return [...new Set(T)].join(' ');};
 function text(o,l,tone,net='fb'){
  const i={et:0,ru:1,en:2}[l],b=C.b[o.br],et=l==='et',n=o.p.slice(),last=n.pop(),names=n.length?n.join(', ')+and[l]+last:last,many=n.length>0;
  let h=price(o.hind);const was=h?price(o.was):'',num=/^\d/.test(h)&&h.endsWith('€');if(!et&&!num)h=''; // words of the offer are written in Estonian
  const w=when(o,l).replace(' · ',', '),pl=C.pl[o.id],own=o.t&&o.t!==title(o.p)&&!(o.puha&&HI[o.puha][0]===o.t),L=[];
  const deal=own&&(o.hind||w)?et?o.t:{ru:'Специальное предложение',en:'Special offer'}[l]:''; // an offer with its own name is not only about the pizza in the picture
  const hi=o.puha?HI[o.puha][i]:'',us={et:' (tavaliselt ',ru:' (обычно ',en:' (usually '}[l],hw=h+(h&&was&&/^\d/.test(was)?us+was+')':'');
  if(tone==='c'){
   if(hi)L.push(hi);if(et&&own&&!deal)L.push(o.t+(/[.!?]$/.test(o.t)?'':'.'));
   L.push(deal?b.n+': '+deal+'.':h||w?{et:b.n+' pakub: ',ru:b.n+' предлагает: ',en:b.n+' offers: '}[l]+names+'.':{et:b.n+' menüüs: ',ru:'В меню '+b.n+': ',en:'On the '+b.n+' menu: '}[l]+names+'.');
   if(et&&o.d)L.push(o.d+(/[.!?]$/.test(o.d)?'':'.'));
   if(h)L.push({et:'Hind ',ru:'Цена ',en:'Price '}[l]+h+(was&&/^\d/.test(was)?{et:', tavahind ',ru:', обычная цена ',en:', regular price '}[l]+was:'')+'.');
   if(w)L.push({et:'Pakkumine kehtib ',ru:'Предложение действует ',en:'The offer is valid '}[l]+w+'.');
   L.push('');if(pl)L.push([pl.name,pl.addr,pl.phone&&{et:'tel ',ru:'тел. ',en:'tel. '}[l]+pl.phone].filter(Boolean).join(', '));
   L.push({et:'Tellimine: ',ru:'Заказ: ',en:'Order: '}[l]+b.site);if(net!=='fb')L.push('',tags(o,l,net));return L.join('\n');
  }
  if(tone==='b'){
   const F=o.puha?FUN[o.puha]:FUN[''][[...o.p[0]].reduce((s,c)=>s+c.charCodeAt(0),0)%4];
   if(hi)L.push(hi);else if(et&&own)L.push(o.t);L.push(F[i]+' 🍕','');
   if(deal)L.push((et?'':deal)+(h?(et?'Hind ':': ')+hw:'')+(et&&!h?'':'.'));else L.push({et:names+(many?' ootavad sind':' ootab sind'),ru:(many?'Тебя ждут ':'Тебя ждёт ')+names,en:names+(many?' are':' is')+' waiting for you'}[l]+(h?', '+hw:'')+'.');
   if(et&&o.d)L.push(o.d+(/[.!?]$/.test(o.d)?'':'.'));
  }else{
   L.push('🍕 '+(hi||deal||(et&&own?o.t:names))+(h?' · '+hw:''));if(!deal&&(hi||(et&&own)))L.push(names);if(et&&o.d)L.push(o.d);
  }
  if(w)L.push('📅 '+cap(w));if(pl)L.push('📍 '+[pl.name,pl.addr,net!=='tt'&&pl.phone&&{et:'tel ',ru:'тел. ',en:'tel. '}[l]+pl.phone].filter(Boolean).join(', '));
  for(let q=L.length-1;q>0;q--)if(L[q]===''&&L[q-1]==='')L.splice(q,1);if(L[L.length-1]==='')L.pop();
  L.push('',{et:'Telli: ',ru:'Закажи: ',en:'Order: '}[l]+b.site,tags(o,l,net));return L.join('\n');
 }

 /* ---------- files ---------- */
 const name=(o,x)=>[o.br,(o.puha||o.p[0]).toLowerCase().normalize('NFD').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,''),x].filter(Boolean).join('-');
 function save(blob,file){const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=file;document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),60000);}
 const blob=(cv,q)=>new Promise((ok,no)=>cv.toBlob(b=>b?ok(b):no(new Error('blob')),'image/jpeg',q||0.93));
 /** One A3 page with one picture. */
 async function pdf(cv){
  const jpg=new Uint8Array(await (await blob(cv,0.92)).arrayBuffer()),enc=s=>Uint8Array.from(s,c=>c.charCodeAt(0)),P=[],at=[];let n=0;
  const put=x=>{const u=typeof x==='string'?enc(x):x;P.push(u);n+=u.length;},obj=(i,s)=>{at[i]=n;put(i+' 0 obj\n'+s+'\nendobj\n');},w=841.89,h=1190.55,c='q '+w+' 0 0 '+h+' 0 0 cm /I Do Q';
  put('%PDF-1.4\n');obj(1,'<</Type/Catalog/Pages 2 0 R>>');obj(2,'<</Type/Pages/Kids[3 0 R]/Count 1>>');obj(3,'<</Type/Page/Parent 2 0 R/MediaBox[0 0 '+w+' '+h+']/Resources<</XObject<</I 5 0 R>>>>/Contents 4 0 R>>');obj(4,'<</Length '+c.length+'>>\nstream\n'+c+'\nendstream');
  at[5]=n;put('5 0 obj\n<</Type/XObject/Subtype/Image/Width '+cv.width+'/Height '+cv.height+'/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length '+jpg.length+'>>\nstream\n');put(jpg);put('\nendstream\nendobj\n');
  const x=n;put('xref\n0 6\n0000000000 65535 f \n'+[1,2,3,4,5].map(i=>String(at[i]).padStart(10,'0')+' 00000 n \n').join('')+'trailer\n<</Size 6/Root 1 0 R>>\nstartxref\n'+x+'\n%%EOF');
  return new Blob(P,{type:'application/pdf'});
 }
 /* v20.45 (127)(130): a file for a print shop; the pictures of a stand are drawn at 100 dots an inch, on a small phone at 60 */
 const MM={a3:[297,420],stend:[850,2000],banner:[2000,1000]};
 async function shop(o,fmt){
  const d=data(o),K=window.PPTrykk,[w,h]=MM[fmt];await R.ready(d);let f=null;
  for(const k of fmt==='a3'?[1]:[5/3,1]){const cv=document.createElement('canvas');try{R.draw(cv,d,fmt,k);f=await K.pdf([{jpg:await K.jpg(cv,0.9),w:cv.width,h:cv.height,mm:[w,h],mirror:true}]);}catch(_){f=null;}cv.width=cv.height=1;if(f)break;}
  if(!f)throw new Error('mem');K.save(f,name(o,(fmt==='a3'?'plakat-a3':fmt+'-'+w+'x'+h)+'-trykikoda.pdf'));noted(o);
 }
 /** (125) A price is on the paper: OS remembers what the site asked that day. */
 function noted(o){if(!o.hind||!C.csrf)return;const b=new URLSearchParams({action:'hd-note',csrf:C.csrf,osa:'plakat',br:o.br,id:o.id||'0',t:o.t||title(o.p)});o.p.forEach(p=>b.append('pz[]',p));fetch('./',{method:'POST',body:b,credentials:'same-origin'}).catch(()=>{});}
 async function picture(o,fmt){const d=data(o),cv=document.createElement('canvas');await R.ready(d);R.draw(cv,d,fmt);if(fmt==='a3'){save(await pdf(cv),name(o,'plakat-a3.pdf'));noted(o);}else if(MM[fmt])await shop(o,fmt);else save(await blob(cv),name(o,fmt+'.jpg'));}

 /* ---------- small pictures of the plan and of the holidays ---------- */
 const mini=async a=>{const cv=a.querySelector('canvas'),d=data(JSON.parse(a.dataset.o37));await R.ready(d);R.draw(cv,d,'post',cv.width/1080);};
 const thumbs=root.querySelectorAll('[data-o37]');
 if(thumbs.length){const io=new IntersectionObserver(E=>E.forEach(e=>{if(e.isIntersecting){io.unobserve(e.target);mini(e.target);}}),{rootMargin:'300px'});thumbs.forEach(a=>io.observe(a));}
 root.addEventListener('click',async e=>{
  const b=e.target instanceof Element?e.target.closest('[data-pic37],[data-txt37]'):null;if(!b)return;const o=JSON.parse(b.closest('li').querySelector('[data-o37]').dataset.o37),old=b.dataset.old||(b.dataset.old=b.textContent);
  try{if('pic37' in b.dataset){await picture(o,'post');b.textContent='Salvestatud';}else{await navigator.clipboard.writeText(text(o,'et','a'));b.textContent='Kopeeritud';}}catch(_){b.textContent='Ei õnnestunud';}
  setTimeout(()=>{b.textContent=old;},2500);
 });

 /* ---------- (85)(86) the form ---------- */
 const fm=$('fm37');if(!fm)return;
 const cv=$('cv37'),dl=$('dl37'),pl=$('pl37'),mu=$('mu37'),ms=$('ms37'),sz=$('sz37'),sub=$('sub37'),tx=$('tx37');
 const tk=$('tk37'),SUB={stend:[['stend','Stend 85 × 200 cm'],['banner','Bänner 200 × 100 cm']],ekraan:[['ekraan','Lai'],['pusti','Püsti']],film:[['reels','Telefon'],['ekraan','Lai ekraan'],['pusti','Püstine ekraan']]};
 let net='fb',film=null,tab='post',fmt='post',lang='et',tone='a',busy=false,raf=0,seq=0,D=null,O=null;
 const f=n=>fm.querySelector('[name="'+n+'"]:not(:disabled)');
 const radio=n=>{if(n==='foto'){const q=fm.querySelector('[name="foto"]:checked');return q?q.value:'';}const c=fm.querySelector('fieldset:not([disabled]) [name="'+n+'"]:checked')||fm.querySelector('.rad37 [name="'+n+'"]:checked')||fm.querySelector('[type=hidden][name="'+n+'"]');return c?c.value:'';};
 const val=n=>{const x=f(n);return x?x.value.trim():'';};
 const picked=()=>[...fm.querySelectorAll('fieldset:not([disabled]) [name="p[]"]:checked')];
 function read(){return {foto:radio('foto'),br:radio('br'),p:picked().map(x=>x.value),t:val('t'),hind:val('hind'),was:val('was'),d:val('d').replace(/\s+/g,' '),silt:val('silt'),varv:radio('varv'),kuju:val('kuju'),puha:val('puha'),from:val('from'),to:val('to'),id:val('id'),wd:[...fm.querySelectorAll('[name="wd[]"]:checked')].map(x=>x.value),h1:val('h1'),h2:val('h2')};}
 // what the form filled in itself is replaced when the pizza changes; the owner's own words are not
 const auto=o=>({t:o.puha?HI[o.puha][0]:title(o.p),d:o.p.length===1&&!o.puha?C.b[o.br].p[o.p[0]][1]:''});
 let A=null,given=picked().length===1&&!val('r'); // the pizza on the opened page was not chosen by the owner: the first tap changes it, the next ones add
 function limit(){const n=picked().length;fm.querySelectorAll('fieldset:not([disabled]) [name="p[]"]').forEach(x=>{x.disabled=n>=5&&!x.checked;});}
 function stop(){cancelAnimationFrame(raf);raf=0;pl.textContent='Mängi';}
 const scale=()=>{const w=R.F[fmt][0],h=R.F[fmt][1];return Math.min(1,760/Math.max(w,h*0.8));};
 function play(){stop();const t0=performance.now(),d=D,k=scale();pl.textContent='Peata';const step=()=>{const t=(performance.now()-t0)/1000;if(t>=R.SEC){stop();R.film(cv,d,8.6,fmt,k);return;}R.film(cv,d,t,fmt,k);raf=requestAnimationFrame(step);};step();}
 async function draw(){
  const o=read(),n=++seq;if(!o.p.length)return;const d=data(o);await R.ready(d);if(n!==seq||busy)return;O=o;D=d;stop();
  if(tab==='film')R.film(cv,d,8.6,fmt,scale());else R.draw(cv,d,fmt,scale());cv.dataset.on=fmt;
  root.querySelectorAll('[data-f37]').forEach(b=>{const c=b.firstElementChild,x=b.dataset.f37,F=R.F[x==='film'?'reels':x],k=112/Math.max(F[0],F[1]);if(x==='film')R.film(c,d,8.6,'reels',k);else R.draw(c,d,x,k);});
  words();tiles();if(tab==='stend')big();
 }
 function words(){const o=O;if(!o)return;const own=(o.t&&o.t!==title(o.p)&&!o.puha)||(o.d&&o.d!==auto(o).d);tx.value=text(o,lang,tone,net);$('ow37').hidden=lang==='et'||!own;}
 let tm=0;const later=()=>{clearTimeout(tm);tm=setTimeout(draw,120);};
 function show(){
  const S=SUB[tab];sub.hidden=!S;sub.textContent='';if(S)S.forEach(([k,n])=>{const b=document.createElement('button');b.type='button';b.dataset.s37=k;b.textContent=n;b.setAttribute('aria-pressed',String(k===fmt));sub.appendChild(b);});
  root.querySelectorAll('[data-f37]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.f37===tab)));
  const F=R.F[fmt];sz.textContent=tab==='a3'?'A3, 297 × 420 mm, QR-koodiga':tab==='stend'?(fmt==='stend'?'850 × 2000 mm':'2000 × 1000 mm')+', trükikojale 3 mm varu ja lõikemärkidega':tab==='film'?R.SEC+' sekundit, '+(fmt==='reels'?'Reels, TikTok ja story, ':'')+F[0]+' × '+F[1]:{post:'Facebook ja Instagram',story:'Instagrami ja Facebooki story',reels:'Reels ja TikTok',ekraan:'Pitseeria ekraan',pusti:'Pitseeria püstine ekraan'}[fmt]+', '+F[0]+' × '+F[1];
  tk.hidden=tab!=='a3';dl.textContent=tab==='a3'?'Salvesta PDF':tab==='stend'?'Fail trükikojale':tab==='film'?'Salvesta video':'Salvesta pilt';pl.hidden=mu.hidden=tab!=='film';if(tab!=='stend')ms.textContent='';
  cv.classList.toggle('wide37',F[0]>F[1]);
 }
 /** On a big print a small photo is seen: say it before the money is spent. */
 async function big(){
  if(tab!=='stend')return;const o=read(),d=data(o);await R.ready(d);if(tab!=='stend'||busy)return;const L=d.foto&&R.T.I[d.foto]?[R.T.I[d.foto]]:d.pics.map(p=>R.T.I[p.src]).filter(Boolean),m=Math.min(...L.map(i=>Math.max(i.naturalWidth,i.naturalHeight)));
  ms.textContent=m<1600?'Foto on suure trüki jaoks väike ('+m+' punkti) ja lähedalt paistab pehme. Parem on oma foto kaustast Fotod, vähemalt 2500 punkti.':'';
 }
 root.addEventListener('click',e=>{
  const b=e.target instanceof Element?e.target.closest('button'):null;if(!b||busy)return;
  if(b.dataset.f37){tab=b.dataset.f37;fmt=tab==='film'?'reels':tab;show();draw();}
  else if(b.dataset.s37){fmt=b.dataset.s37;show();draw();}
  else if('all37' in b.dataset){b.previousElementSibling.classList.remove('few37');b.remove();}
  else if(b.dataset.v37){const g=b.parentElement;g.querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));if(g.id==='ke37')lang=b.dataset.v37;else tone=b.dataset.v37;words();}
  else if(b===tk){dl.dataset.tk='1';dl.click();}
  else if(b===pl&&D){if(raf){stop();R.film(cv,D,8.6,fmt,scale());}else play();}
 });
 fm.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target instanceof HTMLInputElement&&e.target.name!=='date')e.preventDefault();});
 fm.addEventListener('submit',e=>{if(fm.method!=='post'||!picked().length)e.preventDefault();});
 fm.addEventListener('input',e=>{if(e.target.name!=='date'&&e.target.type!=='checkbox'&&e.target.type!=='radio')later();});
 fm.addEventListener('change',e=>{
  const x=e.target;if(x.name==='date')return;
  if(x.name==='hind'||x.name==='was')x.value=price(x.value);
  if(x.name==='br'){
   fm.querySelectorAll('fieldset[data-b37]').forEach(s=>{s.hidden=s.disabled=s.dataset.b37!==x.value;});
   const id=f('id');[...id.options].forEach(q=>{if(q.dataset.b37)q.hidden=q.disabled=q.dataset.b37!==x.value;});if(id.selectedOptions[0]&&id.selectedOptions[0].disabled)id.value='0';
   const q=fm.querySelector('.vr37:not([disabled]) input');if(q)q.checked=true; // one radio group for both brands
  }
  if(x.name==='p[]'){if(given&&x.checked)picked().forEach(q=>{if(q!==x)q.checked=false;});given=false;}
  if(x.name==='br'||x.name==='p[]'||x.name==='puha'){
   if(!picked().length){const q=x.name==='p[]'?x:fm.querySelector('fieldset:not([disabled]) [name="p[]"]');if(q){q.checked=true;given=x.name==='br';}} // never without a pizza
   const o=read(),a=auto(o),t=f('t'),d=f('d');if(!t.value||t.value===A.t)t.value=a.t;if(!d.value||d.value===A.d)d.value=a.d;A=a;limit();
  }
  later();
 });

 /* ---------- saving ---------- */
 const type=()=>window.MediaRecorder?['video/mp4;codecs=avc1.640028,mp4a.40.2','video/mp4;codecs=avc1.42E01E,mp4a.40.2','video/mp4','video/webm;codecs=vp9,opus','video/webm;codecs=vp8,opus','video/webm'].find(t=>{try{return MediaRecorder.isTypeSupported(t);}catch(_){return false;}})||'':'';
 async function sound(ctx){ // the tune is our own file, made for this video
  const b=await (await fetch(C.dir+'muusika.mp3',{signal:window.AbortSignal&&AbortSignal.timeout?AbortSignal.timeout(20000):undefined})).arrayBuffer(),a=await new Promise((ok,no)=>{const p=ctx.decodeAudioData(b,ok,no);if(p&&p.catch)p.catch(()=>{});}),out=ctx.createMediaStreamDestination(),s=ctx.createBufferSource();s.buffer=a;s.connect(out);return [s,out.stream.getAudioTracks()[0]];
 }
 async function record(o,d,fmt,say){
  const t=type(),c=document.createElement('canvas');if(!t||!c.captureStream)throw new Error('type');
  stop();R.film(c,d,0,fmt);let ctx=null,src=null;const st=c.captureStream(30);
  if(mu.firstElementChild.checked){const AC=window.AudioContext||window.webkitAudioContext;if(AC)try{ctx=new AC();if(ctx.state==='suspended')await ctx.resume();const [s,tr]=await sound(ctx);src=s;st.addTrack(tr);}catch(_){src=null;}}
  const parts=[],mr=new MediaRecorder(st,{mimeType:t,videoBitsPerSecond:8000000}),done=new Promise((ok,no)=>{mr.onstop=ok;mr.onerror=no;});mr.ondataavailable=e=>{if(e.data&&e.data.size)parts.push(e.data);};
  let lock=null;try{lock=await navigator.wakeLock.request('screen');}catch(_){}
  const small2=cv.getContext('2d'),k=scale();cv.width=Math.round(c.width*k);cv.height=Math.round(c.height*k);
  mr.start(1000);if(src)src.start();const t0=performance.now();let hid=false;
  await new Promise(ok=>{const step=()=>{const s=(performance.now()-t0)/1000;if(document.hidden)hid=true;if(s>=R.SEC||hid){ok();return;}R.film(c,d,s,fmt);small2.drawImage(c,0,0,cv.width,cv.height);say('Salvestan, '+Math.ceil(R.SEC-s)+' s');if(document.hidden)hid=true;requestAnimationFrame(step);};document.addEventListener('visibilitychange',()=>{hid=true;ok();},{once:true});step();});
  mr.stop();await done;st.getTracks().forEach(x=>x.stop());if(ctx)ctx.close();if(lock)lock.release().catch(()=>{});
  if(hid)throw new Error('hidden');const mp4=t.indexOf('mp4')>0,b=new Blob(parts,{type:t.split(';')[0]}),n=name(o,'video'+(fmt==='reels'?'':'-'+fmt)+(mp4?'.mp4':'.webm'));save(b,n);film=fmt==='reels'?{key:key(o),file:new File([b],n,{type:b.type})}:film;return (mp4?'':'Fail on WebM. ')+(mu.firstElementChild.checked&&!src?'Muusika ei läinud kaasa.':'');
 }
 const why=e=>({hidden:'Leht läks vahepeal taustale, video jäi pooleli. Proovi uuesti.',mem:'Fail on selle telefoni jaoks liiga suur. Ava leht arvutis.',type:'See brauser ei oska videot salvestada. Ava leht arvutis Chrome’is.'}[e&&e.message]||'Salvestamine ei õnnestunud. Proovi uuesti.');
 dl.addEventListener('click',async()=>{
  if(busy)return;const o=read(),d=data(o);busy=true;dl.disabled=pl.disabled=true;ms.textContent=tab==='film'?'Video salvestatakse päris ajas. Hoia see leht lahti.':'';fm.inert=true;let m='';
  try{await R.ready(d);const kt=dl.dataset.tk;delete dl.dataset.tk;if(tab==='film')m='Video on allalaadimistes. '+await record(o,d,fmt,s=>{dl.textContent=s;});else if(kt){await shop(o,'a3');m='Trükikoja fail on allalaadimistes: PDF, 3 mm varu ja lõikemärgid.';}else{await picture(o,fmt);m=tab==='a3'||tab==='stend'?'PDF on allalaadimistes.':'Pilt on allalaadimistes.';}}
  catch(e){m=why(e);}
  busy=false;dl.disabled=pl.disabled=false;fm.inert=false;show();ms.textContent=m.trim();draw();
 });


 /* ---------- v20.97 (owner 27.12 «Добавим еще рекламу в фб инстаграм и тикток»): what each network takes, its text beside it. The owner posts it, OS sends nothing. ---------- */
 const tl=$('tl96'),mg=$('mg96'),ne=$('ne96'),go=$('go96');
 const NET={fb:{n:'Facebook',u:'https://www.facebook.com/',i:[['post','Postitus'],['film','Reels, video'],['story','Story']]},ig:{n:'Instagram',u:'https://www.instagram.com/',i:[['post','Postitus'],['film','Reels, video'],['story','Story']]},tt:{n:'TikTok',u:'https://www.tiktok.com/upload',i:[['film','Video'],['reels','Pilt']]}};
 const key=o=>JSON.stringify(o),touch=(()=>{try{return matchMedia('(pointer:coarse)').matches&&!!navigator.canShare&&navigator.canShare({files:[new File([''],'a.jpg',{type:'image/jpeg'})]});}catch(_){return false;}})(); // a phone hands the file over to the app
 function build(){
  if(!tl)return;tl.textContent='';mg.textContent='';
  NET[net].i.forEach(([k,n])=>{
   const li=document.createElement('li'),c=document.createElement('canvas'),b=document.createElement('b'),s=document.createElement('small'),a=document.createElement('button'),z=document.createElement('button'),F=R.F[k==='film'?'reels':k];
   li.dataset.k96=k;c.width=c.height=10;c.setAttribute('aria-hidden','true');b.textContent=n;s.textContent=F[0]+' × '+F[1]+(k==='film'?', '+R.SEC+' s':'');a.type=z.type='button';a.textContent='Salvesta';a.dataset.a96='save';a.setAttribute('aria-label','Salvesta: '+NET[net].n+', '+n);z.textContent='Jaga';z.dataset.a96='share';z.setAttribute('aria-label','Jaga: '+NET[net].n+', '+n);z.hidden=true;li.append(c,b,s,a,z);tl.appendChild(li);
  });
  go.href=NET[net].u;go.textContent='Ava '+NET[net].n;ne.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.n96===net)));
  if(net==='ig'&&type().indexOf('avc1')<0)mg.textContent='Selles brauseris tehtud videot Instagram ei pruugi võtta. Tee video uuemas Chrome’is või Safaris.'; // Instagram: MP4 with H.264 only, some browsers put VP9 into an MP4

 }
 function tiles(){
  if(!tl||!D)return;tl.querySelectorAll('li').forEach(li=>{const k=li.dataset.k96,c=li.firstElementChild,s=300/R.F[k==='film'?'reels':k][0];if(k==='film')R.film(c,D,8.6,'reels',s);else R.draw(c,D,k,s);
   li.lastElementChild.hidden=!touch||(k==='film'&&(!film||film.key!==key(O)));}); // a video is shared after it has been made
 }
 if(tl){
  ne.addEventListener('click',e=>{const b=e.target instanceof Element?e.target.closest('[data-n96]'):null;if(!b||busy)return;net=b.dataset.n96;build();tiles();words();});
  tl.addEventListener('click',async e=>{
   const b=e.target instanceof Element?e.target.closest('[data-a96]'):null;if(!b||busy)return;const k=b.closest('li').dataset.k96,o=read(),share=b.dataset.a96==='share',old=b.textContent;let m='';
   busy=true;dl.disabled=pl.disabled=true;fm.inert=true;tl.querySelectorAll('button').forEach(x=>{x.disabled=true;});
   try{const d=data(o);await R.ready(d);
    if(share){
     let f=film&&film.file;if(k!=='film'){const c=document.createElement('canvas');R.draw(c,d,k);f=new File([await blob(c)],name(o,k+'.jpg'),{type:'image/jpeg'});}
     let copied=false;try{await navigator.clipboard.writeText(tx.value);copied=true;}catch(_){}
     try{await navigator.share({files:[f]});m=copied?'Tekst on kopeeritud, kleebi see postituse juurde.':'';}catch(x){m=x&&x.name==='AbortError'?'':'Jagamine ei õnnestunud. Salvesta fail ja lisa see rakenduses.';}
    }else if(k==='film'){mg.textContent='Video salvestatakse päris ajas. Hoia see leht lahti.';m='Video on allalaadimistes. '+await record(o,d,'reels',s=>{b.textContent=s;});}
    else{await picture(o,k);m='Pilt on allalaadimistes.';}
   }catch(x){m=why(x);}
   busy=false;dl.disabled=pl.disabled=false;fm.inert=false;b.textContent=old;tl.querySelectorAll('button').forEach(x=>{x.disabled=false;});mg.textContent=m.trim();show();draw();
  });
  const q=new URLSearchParams(location.search).get('kuhu')||'';if(NET[q])net=q;build();
 }

 const want=new URLSearchParams(location.search).get('tab')||'';if(['a3','ekraan','stend','film'].includes(want)){tab=want;fmt=want==='film'?'reels':want;} // v20.45: from Trükised; v20.74 (261): from «Mida sa vajad?»
 A=auto(read());limit();show();draw();
})();
