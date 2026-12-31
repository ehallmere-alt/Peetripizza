/* Peetri Pizza v18.45 — guarded bonus operations. Boonused QR page now does what the official bonus page does:
 * scan the customer's QR (pp-customer:<id>) → name + balance → "Lisa lõigud" (pick a till receipt) / "Kasuta" (free pizzas on an open receipt).
 * Everything goes through api/bonus-v1843.php. Changes are OFF until switched on; every change asks first.
 * The old QR card (modules-v1769 / boonused-qr-v1776) is hidden, not removed. Nothing about the customer is saved on the tablet.
 * 18.99 (owner «У нас свой и огонь модифицируем его для удобства» → «Го», all six): the newest unused till receipt is picked
 * itself, the mode follows the balance, the camera opens by itself and comes back for the next customer, big balance,
 * the Sees/Väljas switch lives only in Robinsoni OS (the kitchen row is hidden, not removed), today's total at the bottom.
 * 19.62 (owner «Бонусы сделай такие» + the customer page of peetripizza.ee): the balance is a pizza of 10 slices and «×N»,
 * the short rules under it. The site gives us only the name and the balance: no expiry date and no history of the customer. */
(function(){
 'use strict';
 if(window.PP1843Bonus)return;
 const box=document.getElementById('pp1775-bonus-container'),page=document.getElementById('pp1775-bonus-page');
 if(!box||!page)return;
 const API='api/bonus-v1843.php';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const get=q=>fetch(API+'?'+q,{credentials:'same-origin',cache:'no-store'}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:'site_unreachable'}));
 const post=b=>fetch(API,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(b)}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:b&&['earn','spend'].includes(b.action)?'operation_result_unknown':'site_unreachable'}));
 const ERR={bonus_login_needed:'Boonuste konto pole ühendatud. Sisesta parool üleval.',not_found:'Klienti ei leitud.',invalid_customer:'See ei ole Peetri Pizza kliendi QR-kood.',changes_off:'Muutmine on välja lülitatud.',site_unreachable:'Peetri Pizza ei vasta.',site_refused:'Peetri Pizza ei võtnud vastu.',wrong_password:'Vale parool.',too_many_attempts:'Liiga palju katseid, proovi hiljem.',post_required:'Värskenda rakendust ja proovi uuesti.',invoice_state_mismatch:'Valitud tšekk ei ole selle toimingu jaoks õige staatusega.',invoice_already_used:'Seda tšekki on juba kasutatud.',insufficient_slices:'Kliendil pole nii palju lõike.',operation_already_recorded:'See toiming on juba registreeritud.',operation_result_unknown:'Toimingu tulemus pole kindel. Vaata kliendi saldot. Kui lõike ei tulnud, proovi 5 minuti pärast uuesti.',operation_ledger_full:'Toimingute turvaline register on täis. Võta ühendust halduriga.'};
 const why=j=>(ERR[j&&j.error]||'Viga')+(j&&j.message?' ('+j.message+')':'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const money=v=>v==null?'':v.toFixed(2).replace('.',',')+' €';
 const nf=v=>{v=Math.round((Number(v)||0)*10)/10;return String(v).replace('.',',');};
 // 19.62: the bonus pizza (SVG, no animation). have can be 2,5 (a small pizza gives half a slice).
 const SVG='http://www.w3.org/2000/svg';
 const sv=(t,a)=>{const e=document.createElementNS(SVG,t);for(const k in a)e.setAttribute(k,a[k]);return e;};
 let pieN=0;
 function pie(have,per){
  const R=96,id='pp19620c'+(++pieN),pt=a=>{const r=(a-90)*Math.PI/180;return (R*Math.cos(r)).toFixed(2)+' '+(R*Math.sin(r)).toFixed(2);};
  const wedge=(a0,a1)=>'M0 0L'+pt(a0)+'A'+R+' '+R+' 0 '+((a1-a0)>180?1:0)+' 1 '+pt(a1)+'Z';
  const svg=sv('svg',{viewBox:'-100 -100 200 200',class:'pp19620-svg',role:'img','aria-label':nf(have)+' / '+per+' lõiku'});
  const step=360/per,h=Math.max(0,Math.min(per,have));
  if(h<per)svg.append(h>0?sv('path',{d:wedge(h*step,360),class:'pp19620-empty'}):sv('circle',{r:R,class:'pp19620-empty'})); // only the missing part, so no colour ring around the photo
  if(h>0){
   const cp=sv('clipPath',{id});
   cp.append(h>=per?sv('circle',{r:R}):sv('path',{d:wedge(0,h*step)}));
   const defs=sv('defs');defs.append(cp);svg.append(defs);
   const img=sv('image',{href:'assets/bonus-pizza-v19620.webp?v=19.62.0',x:-R*1.05,y:-R*1.05,width:2.1*R,height:2.1*R,'clip-path':'url(#'+id+')',preserveAspectRatio:'xMidYMid slice'});
   svg.append(img);
  }
  for(let i=0;i<per;i++)svg.append(sv('line',{x1:0,y1:0,x2:pt(i*step).split(' ')[0],y2:pt(i*step).split(' ')[1],class:'pp19620-cut'}));
  return svg;
 }
 const hhmm=s=>{const m=String(s||'').match(/(\d{1,2}):(\d{2})/);return m?m[1].padStart(2,'0')+':'+m[2]:'';};

 const root=el('div','pp1843b');root.innerHTML=
  '<div class="pp1843b-bar"><div><strong>Boonuste konto</strong><small id="pp1843b-conn">Kontrollin…</small></div>'+
  '<form id="pp1843b-login" hidden><input type="password" id="pp1843b-pw" autocomplete="current-password" placeholder="Pitsarestorani parool" maxlength="256"><button type="submit">Ühenda</button></form></div>'+
  '<div class="pp1843b-bar"><div><strong>Boonuste muutmine</strong><small id="pp1843b-swnote"></small></div><button type="button" id="pp1843b-sw" aria-pressed="false">Väljas</button></div>'+
  '<div class="pp1843b-scan"><button type="button" class="pp1843b-big" id="pp1843b-cam"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span></button><button type="button" id="pp1843b-file"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span>QR pildilt</span></button><input type="file" id="pp1843b-fileinput" accept="image/*" hidden>'+
  '<form id="pp1843b-manual" class="pp1843b-manual"><label for="pp1843b-manual-id">QR-kood või käsiskanner</label><input id="pp1843b-manual-id" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="pp-customer:…" maxlength="160"><button type="submit">Leia klient</button></form>'+
  '<div id="pp18464-camwrap" class="pp18464-camwrap" hidden><video id="pp1843b-video" playsinline muted hidden></video><span class="pp18464-aim" aria-hidden="true"></span></div><p id="pp1843b-msg" role="status" aria-live="polite"></p></div>'+
  '<section id="pp1843b-customer" hidden></section><p id="pp1899b-today" class="pp1899b-today" hidden></p>'+
  // 19.62: the rules as on the customer's page of peetripizza.ee, short
  '<section class="pp19620-rules" aria-label="Boonuste reeglid"><h3>Kuidas lõike saab</h3><dl><div><dt>Väike pitsa, Fitlap, pasta</dt><dd>×0,5</dd></div><div><dt>Suur pitsa</dt><dd>×1</dd></div><div><dt>Perepitsa / peopitsa</dt><dd>×2</dd></div></dl>'+
  '<ul><li>10 lõiku = tasuta suur õhuke pitsa</li><li>Kallim pitsa: hinnavahe maksab klient</li><li>Lõigud aeguvad 90 päevaga</li></ul></section>';
 box.prepend(root);
 const $=id=>root.querySelector('#'+id);
 // v18.46: same line icons as the menu instead of ◎ / ▣ glyphs
 const CAM_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span>',STOP_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg><span>Peata kaamera</span>';
 const msg=(t,bad)=>{const m=$('pp1843b-msg');m.textContent=t||'';m.classList.toggle('bad',!!bad);};
 let enabled=false,connected=false,cust=null,stream=null,timer=0,busy=false,starting=false,hold=false,armed=null,armT=0,nextT=0;

 function paintSwitch(){const b=$('pp1843b-sw');b.textContent=enabled?'Sees':'Väljas';b.setAttribute('aria-pressed',String(enabled));b.closest('.pp1843b-bar').classList.toggle('on',enabled);
  $('pp1843b-swnote').textContent=enabled?'Lõike saab lisada ja kasutada (iga kord küsitakse üle).':'Näed klienti ja saldot. Lõikude lisamiseks lülita sisse.';}
 function paintConn(){$('pp1843b-conn').textContent=connected?'✓ Ühendatud Peetri Pizza boonussüsteemiga':'Pole ühendatud. Parool sama mis sisselogimisel.';$('pp1843b-login').hidden=connected;root.classList.toggle('pp1897-ok',connected);} // 18.97: connected → the row is hidden (zoom-v1897.css)
 async function state(){const j=await get('a=state');if(j&&j.ok){enabled=!!j.enabled;connected=!!j.connected;}paintSwitch();paintConn();today();}
 // 18.99 #6: today's bonus total from our own counter (numbers only, no customer data)
 async function today(){const t=$('pp1899b-today');const j=await get('a=today');if(!j||!j.ok){t.hidden=true;return;}
  const parts=[];if(j.earn)parts.push(j.earn+(j.earn===1?' klient':' klienti')+' · +'+nf(j.slices)+' lõiku');if(j.pizzas)parts.push(j.pizzas+' tasuta pitsa'+(j.pizzas>1?'t':''));
  t.textContent=parts.length?'Täna: '+parts.join(' · '):'Täna boonuseid veel pole.';t.hidden=false;}

 $('pp1843b-login').addEventListener('submit',async e=>{e.preventDefault();const pw=$('pp1843b-pw').value;if(!pw)return;const j=await post({action:'login',password:pw});$('pp1843b-pw').value='';if(j&&j.ok){connected=true;paintConn();msg('');}else msg(why(j),true);});
 $('pp1843b-sw').addEventListener('click',async()=>{const want=!enabled;if(want&&!confirm('Lülitada boonuste muutmine sisse? Lõigud lisatakse ja kasutatakse päriselt Peetri Pizza süsteemis.'))return;const j=await post({action:'switch',on:want});if(j&&j.ok){enabled=!!j.enabled;paintSwitch();if(cust)renderCustomer();}});

 /* ---------- QR ---------- */
 /* 18.46.4: iPhone (Safari and Chrome on iOS) has no BarcodeDetector. Then jsQR (assets/jsqr-v1.4.0.js) is loaded on demand. */
 let nativeP=null,jsqrP=null;
 function nativeQR(){if(!nativeP)nativeP=(async()=>{try{if(!('BarcodeDetector' in window))return null;if(BarcodeDetector.getSupportedFormats){const f=await BarcodeDetector.getSupportedFormats();if(!f.includes('qr_code'))return null;}return new BarcodeDetector({formats:['qr_code']});}catch(_){return null;}})();return nativeP;}
 function loadJsQR(){if(window.jsQR)return Promise.resolve(window.jsQR);if(!jsqrP)jsqrP=new Promise((ok,bad)=>{const sc=document.createElement('script');sc.src='assets/jsqr-v1.4.0.js?v=18.46.4';sc.async=true;sc.onload=()=>window.jsQR?ok(window.jsQR):bad(new Error('jsqr'));sc.onerror=()=>{jsqrP=null;bad(new Error('jsqr'));};document.head.appendChild(sc);});return jsqrP;}
 const qrCanvas=document.createElement('canvas');
 function readCanvas(jsqr,src,w,h,max){if(!w||!h)return '';const k=Math.min(1,max/Math.max(w,h)),cw=Math.max(1,Math.round(w*k)),ch=Math.max(1,Math.round(h*k));qrCanvas.width=cw;qrCanvas.height=ch;const c=qrCanvas.getContext('2d',{willReadFrequently:true});c.drawImage(src,0,0,cw,ch);const d=c.getImageData(0,0,cw,ch);const r=jsqr(d.data,cw,ch,{inversionAttempts:'attemptBoth'});return r&&r.data||'';}
 function loadImage(f){return new Promise((ok,bad)=>{const rd=new FileReader();rd.onerror=()=>bad(new Error('read'));rd.onload=()=>{const im=new Image();im.onload=()=>ok(im);im.onerror=()=>bad(new Error('img'));im.src=rd.result;};rd.readAsDataURL(f);});} // data: URL, because CSP img-src allows data: but not blob:
 let camGen=0;
 function stopCam(){camGen++;clearTimeout(timer);if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}const v=$('pp1843b-video');v.hidden=true;v.srcObject=null;$('pp18464-camwrap').hidden=true;$('pp1843b-cam').innerHTML=CAM_HTML;}
 function found(raw){const v=String(raw||'').trim();if(!v.startsWith('pp-customer:')){msg(ERR.invalid_customer,true);return false;}stopCam();openCustomer(v.slice(12));return true;}
 /* 18.52.1: the kitchen tablet (Android Chrome) said only "Kaamera pole saadaval". Now: back camera first, any camera second,
    and the message says what exactly is wrong (blocked in Chrome / busy / no camera / not https). After a failure
    „QR pildilt“ opens the tablet's own camera app (capture), which works even when the live camera is blocked. */
 async function openStream(){
  let last=null;
  for(const c of [{video:{facingMode:{ideal:'environment'}},audio:false},{video:true,audio:false}]){
   try{return await navigator.mediaDevices.getUserMedia(c);}catch(e){last=e;const n=e&&e.name;if(n==='NotAllowedError'||n==='PermissionDeniedError'||n==='SecurityError')break;}
  }
  throw last||new Error('camera');
 }
 function camFail(e){
  const n=String(e&&e.name||'');
  try{$('pp1843b-fileinput').setAttribute('capture','environment');}catch(_){}
  const photo='\nSeni vajuta „QR pildilt“: avaneb tahvli kaamera, pildista kliendi QR.';
  let pol=null;try{const fp=document.permissionsPolicy||document.featurePolicy;if(fp&&fp.allowsFeature)pol=fp.allowsFeature('camera');}catch(_){}
  if(pol===false)msg('Server keelab kaamera (Permissions-Policy). Uuenda rakendus serveris (.htaccess 18.52.2).'+photo,true);
  else if(!window.isSecureContext)msg('Kaamera töötab ainult https-aadressil. Ava rakendus aadressiga https://…'+photo,true);
  else if(n==='NotAllowedError'||n==='PermissionDeniedError'||n==='SecurityError')msg('Chrome ei luba kaamerat.\n1) Vajuta aadressiribal ikooni vasakul (lukk / seaded) → Load → Kaamera → Luba. Laadi leht uuesti.\n2) Kui ei aita: Androidi Seaded → Rakendused → Chrome → Load → Kaamera → Luba.'+photo,true);
  else if(n==='NotReadableError'||n==='TrackStartError'||n==='AbortError')msg('Kaamera on teise rakenduse kasutuses. Sulge teised kaamerat kasutavad rakendused ja proovi uuesti.'+photo,true);
  else if(n==='NotFoundError'||n==='DevicesNotFoundError'||n==='OverconstrainedError')msg('Tahvlis ei leitud kaamerat.'+photo,true);
  else msg('Kaamera pole saadaval ('+(n||'viga')+').'+photo,true);
 }
 // 18.99 #3: the camera opens by itself on the Boonused page; an automatic start is silent when it fails (the button stays).
 function autoCam(){if(stream||starting||cust||!page.classList.contains('active')||document.hidden)return;if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia)return;startCam(true);}
 async function startCam(auto){
  if(auto!==true)auto=false;
  if(stream){if(!auto)stopCam();return;}
  if(starting)return;starting=true;try{return await startCam2(auto);}finally{starting=false;}
 }
 async function startCam2(auto){
  const gen=camGen;
  const native=await nativeQR();let jsqr=null;
  if(!native){try{jsqr=await loadJsQR();}catch(_){if(!auto)msg('QR-lugeja ei laadinud. Kontrolli internetti või sisesta QR-kood käsitsi.',true);return;}}
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){if(!auto)msg('Kaamera pole selles brauseris saadaval. Kasuta nuppu „QR pildilt“.',true);return;}
  if(auto&&(cust||!page.classList.contains('active')))return;
  if(gen!==camGen)return;
  let st;try{st=await openStream();}catch(e){if(!auto)camFail(e);return;}
  // 18.99: stopped (customer opened / page left) while the camera was starting → let it go
  if(gen!==camGen||(auto&&cust)||!page.classList.contains('active')){st.getTracks().forEach(t=>t.stop());return;}
  stream=st;
  const v=$('pp1843b-video');v.srcObject=stream;v.hidden=false;$('pp18464-camwrap').hidden=false;await v.play().catch(()=>{});$('pp1843b-cam').innerHTML=STOP_HTML;msg('Suuna kaamera kliendi QR-koodile.');
  const tick=async()=>{if(!stream)return;try{let raw='';if(native){const r=await native.detect(v);raw=r[0]&&r[0].rawValue;}else if(v.videoWidth){raw=readCanvas(jsqr,v,v.videoWidth,v.videoHeight,720);}if(raw&&found(raw))return;}catch(_){}timer=setTimeout(tick,native?250:200);};tick();
 }
 $('pp1843b-cam').addEventListener('click',()=>startCam(false));
 $('pp1843b-file').addEventListener('click',()=>$('pp1843b-fileinput').click());
 $('pp1843b-fileinput').addEventListener('change',async e=>{const f=e.target.files&&e.target.files[0];e.target.value='';if(!f)return;
  msg('Loen pilti…');
  try{const img=await loadImage(f);const w=img.naturalWidth||img.width,h=img.naturalHeight||img.height;let raw='';
   const native=await nativeQR();if(native){try{const r=await native.detect(img);raw=r[0]&&r[0].rawValue;}catch(_){}}
   if(!raw){const jsqr=await loadJsQR();for(const max of [1000,1600,600,2400]){raw=readCanvas(jsqr,img,w,h,max);if(raw)break;}}
   if(raw)found(raw);else msg('QR-koodi ei leitud. Pildista lähemalt ja teravalt, nii et QR oleks terve pildil.',true);}
  catch(_){msg('Pilti ei saanud lugeda. Proovi uuesti või sisesta QR-kood käsitsi.',true);}});
 $('pp1843b-manual').addEventListener('submit',e=>{e.preventDefault();const input=$('pp1843b-manual-id');const raw=input.value.trim();if(found(raw))input.value='';else input.focus();});
 // 18.46.5: the manual code field is hidden (owner: no search). A USB/Bluetooth handheld scanner types the code like a keyboard
 // and ends with Enter, so on this page the keys are collected without a field.
 let scanBuf='',scanAt=0;
 document.addEventListener('keydown',e=>{
  if(!page.classList.contains('active')||e.ctrlKey||e.metaKey||e.altKey)return;
  const t=e.target;if(t&&(t.tagName==='INPUT'||t.tagName==='TEXTAREA'||t.isContentEditable))return;
  const now=Date.now();if(now-scanAt>300)scanBuf='';scanAt=now;
  if(e.key==='Enter'){if(scanBuf.startsWith('pp-customer:')){e.preventDefault();found(scanBuf);}scanBuf='';return;}
  if(e.key&&e.key.length===1&&scanBuf.length<160)scanBuf+=e.key;
 });
 let wasActive=page.classList.contains('active');
 new MutationObserver(()=>{const on=page.classList.contains('active');if(!on){stopCam();clearTimeout(nextT);}else if(!wasActive){setTimeout(autoCam,600);today();}wasActive=on;}).observe(page,{attributes:true,attributeFilter:['class']});
 document.addEventListener('visibilitychange',()=>{if(document.hidden)stopCam();});

 /* ---------- customer ---------- */
 let seq=0; // 21.0.38: only the answer for the customer scanned last is shown; a late one of the customer before replaced it
 async function openCustomer(id,keep){
  if(busy&&!keep){msg('Oota, eelmine boonus on saatmisel…');return;}
  const n=++seq;
  clearTimeout(nextT);if(!keep)stopCam();msg('Laen kliendi andmeid…');const j=await post({action:'customer',id});
  if(n!==seq)return;
  if(!j||!j.ok){msg(why(j),true);if(j&&j.error==='bonus_login_needed'){connected=false;paintConn();state();}return;}
  cust={id,name:j.name,balance:j.balance,pizzas:j.pizzas,per:j.per_pizza||10};
  if(!keep){mode=cust.pizzas>0?'spend':'earn';pick=null;count=1;armed=null;hold=false;} // 18.99 #2: a free pizza waiting → «Kasuta» first
  msg('');renderCustomer();loadInvoices();return true;
 }
 let inv={closed:[],open:[]},invBad=false,mode='earn',pick=null,count=1;
 async function loadInvoices(){const n=seq,j=await get('a=invoices');if(n!==seq||!cust)return;invBad=!(j&&j.ok);if(!invBad){inv={closed:j.closed||[],open:j.open||[]};}else{inv={closed:[],open:[]};msg(why(j),true);}autoPick();renderCustomer();}
 // 18.99 #1: the newest receipt that can still be used is picked itself (almost always the customer at the till right now)
 const tms=v=>{const t=Date.parse(String(v||'').replace(' ','T'));return isNaN(t)?null:t;};
 function autoPick(){if(pick||!cust||hold)return; // hold: right after a change nothing is pre-picked (no accidental second one)
 const list=mode==='earn'?inv.closed:inv.open;
  const ok=list.map((x,n)=>({x,n})).filter(({x})=>mode==='earn'?(!x.earned&&x.slices>0):!x.spent);if(!ok.length)return;
  ok.sort((a,b)=>{const ta=tms(mode==='earn'?a.x.closed:a.x.opened),tb=tms(mode==='earn'?b.x.closed:b.x.opened);return (ta!=null&&tb!=null&&ta!==tb)?tb-ta:a.n-b.n;});
  pick=ok[0].x.number;}
 function renderCustomer(){
  const s=$('pp1843b-customer');s.hidden=!cust;root.classList.toggle('pp1899b-has',!!cust);if(!cust)return;s.replaceChildren();
  const per=Math.max(1,Math.min(20,Number(cust.per)||10)),bal=Math.max(0,Number(cust.balance)||0);
  // 18.99 #4 name big; 19.62: the 10-box row became the bonus pizza
  const head=el('div','pp1843b-head');
  const who=el('div');who.append(el('strong','pp1843b-name',cust.name||'Klient'),el('small',null,'Minu kogutud boonused'));
  const close=el('button','pp1843b-x','✕');close.type='button';close.setAttribute('aria-label','Sulge klient');close.disabled=busy;close.onclick=()=>{nextCustomer();};
  head.append(who,close);s.append(head);
  // 19.62 (owner «Бонусы сделай такие», like the customer's own page on peetripizza.ee): a pizza of 10 slices,
  // the slices the customer has are the pizza photo, the missing ones are plain colour, dashed cut lines; then «×N» in big.
  const wrap=el('div','pp19620-pie');
  wrap.append(pie(Math.min(per,bal),per));
  const txt=el('div','pp19620-txt');
  const row=el('div','pp19620-row');row.append(el('span',null,'Kogutud boonuslõike'),el('b','pp1899b-num','×'+nf(bal)));txt.append(row);
  if(cust.pizzas)txt.append(el('p','pp1899b-free',cust.pizzas+' tasuta pitsa'+(cust.pizzas>1?'t':'')+' valmis'));
  else txt.append(el('p','pp19620-left','Veel '+nf(Math.max(0,per-bal))+' lõiku tasuta pitsani'));
  wrap.append(txt);s.append(wrap);
  if(!enabled){s.append(el('p','pp1899b-off','Boonuste muutmine on selles pitseerias välja lülitatud. Sisse lülitab omanik: Robinsoni OS → Pitseeriad → pitseeria → Boonused.'));return;}
  const tabs=el('div','pp1843b-tabs');
  for(const [k,t] of [['earn','+ Lisa lõigud'],['spend','Kasuta pitsasid']]){const b=el('button',mode===k?'on':'',t);b.type='button';b.disabled=busy;b.onclick=()=>{if(mode===k)return;mode=k;pick=null;count=1;armed=null;autoPick();renderCustomer();};tabs.append(b);}
  s.append(tabs);
  const list=mode==='earn'?inv.closed:inv.open;
  if(mode==='spend'&&!cust.pizzas){s.append(el('p','pp1843b-help','Tasuta pitsa jaoks on vaja '+per+' lõiku.'));return;}
  const sel=list.find(x=>x.number===pick)||null;
  s.append(el('p','pp1843b-help',!list.length?'':(sel?(mode==='earn'?'Kassa viimane tšekk on valitud. Kui see pole selle kliendi oma, vali teine:':'Avatud tšekk on valitud. Vali mitu pitsat:'):(mode==='earn'?'Vali kassa tšekk, mille klient just maksis:':'Vali avatud kassa tšekk:'))));
   if(!list.length&&invBad){s.append(el('p','pp1843b-empty','Kassa tšekke ei saanud lugeda.'));const again=el('button','pp1843b-go','Proovi uuesti');again.type='button';again.onclick=()=>{msg('');loadInvoices();};s.append(again);return;} // 21.0.51: it said «no receipts» when the till was only not answering
  if(!list.length){s.append(el('p','pp1843b-empty',mode==='earn'?'Kassas pole viimaseid tšekke.':'Kassas pole avatud tšekki.'));}
  const ul=el('div','pp1843b-list');
  for(const i of list){
   const used=mode==='earn'?i.earned:i.spent;
   const b=el('button','pp1843b-inv'+(pick===i.number?' sel':'')+(used?' used':''));b.type='button';b.disabled=used||busy;
   const top=el('div');top.append(el('b',null,'#'+i.number),el('span',null,hhmm(mode==='earn'?i.closed:i.opened)),el('span',null,money(i.total)));
   if(mode==='earn')top.append(el('em',null,used?'juba lisatud':('+'+nf(i.slices)+' lõiku')));
   b.append(top,el('small',null,(i.rows||[]).map(r=>(r.qty?nf(r.qty)+'× ':'')+r.text).join(', ')));
   b.onclick=()=>{pick=i.number;armed=null;renderCustomer();};ul.append(b);
  }
  s.append(ul);
  const act=el('div','pp1843b-act');
  if(mode==='spend'){const max=Math.max(1,Math.min(cust.pizzas,20));count=Math.min(count,max);
   const minus=el('button',null,'−'),plus=el('button',null,'+'),n=el('b',null,count+' pitsa'+(count>1?'t':''));minus.type=plus.type='button';
   minus.disabled=busy||count<=1;plus.disabled=busy||count>=max;minus.onclick=()=>{count--;armed=null;renderCustomer();};plus.onclick=()=>{count++;armed=null;renderCustomer();};act.append(minus,n,plus);}
  const key=sel?mode+'|'+sel.number+'|'+count:'';
  const label=!sel?(mode==='earn'?'Lisa lõigud':'Kasuta pitsasid'):(mode==='earn'?'Lisa '+nf(sel.slices)+(Number(sel.slices)===1?' lõik':' lõiku'):'Kasuta '+count+' tasuta pitsa'+(count>1?'t':''));
  // instead of a browser window: the second tap on the same button confirms (5 s), it says exactly what will happen
  const isArmed=armed===key&&key!=='';
  const go=el('button','pp1843b-go'+(isArmed?' pp1899b-armed':''),isArmed?('Kinnita: '+label.toLowerCase()+' · tšekk #'+sel.number):label);go.type='button';
  go.disabled=!sel||busy;
  go.onclick=async()=>{
   if(!sel)return;
   if(armed!==key){armed=key;clearTimeout(armT);armT=setTimeout(()=>{if(armed===key){armed=null;renderCustomer();}},5000);renderCustomer();return;}
   armed=null;clearTimeout(armT);busy=true;const who=cust;renderCustomer();
   const j=await post(mode==='earn'?{action:'earn',id:who.id,invoice:sel.number}:{action:'spend',id:who.id,invoice:sel.number,pizzas:count});
   busy=false;pick=null;
   if(j&&j.ok){const done=mode==='earn'?'✓ '+nf(sel.slices)+' lõiku lisatud kliendile '+(who.name||'')+'.':'✓ '+count+' tasuta pitsa'+(count>1?'t':'')+' kasutatud.';
    hold=true;await openCustomer(who.id,true);if(!cust||cust.id!==who.id)return;msg(done+' Järgmine klient 3 sekundi pärast…');today();
    clearTimeout(nextT);nextT=setTimeout(()=>{nextCustomer();msg('');},3000);} // 18.99 #3
   else if(j&&j.error==='operation_result_unknown'){ // 21.0.51: no answer → read the balance again and say what really happened
    const was=Number(who.balance)||0;hold=true;const read=await openCustomer(who.id,true);if(!cust||cust.id!==who.id)return;
    if(read!==true){msg(why(j),true);renderCustomer();return;}
    const now=Number(cust.balance)||0;
    msg(now!==was?'Läks läbi: saldo oli ×'+nf(was)+', nüüd ×'+nf(now)+'.':'Vastust ei tulnud ja saldo on endine (×'+nf(now)+'). Tšekiga #'+sel.number+' saab 5 minuti pärast uuesti proovida.',now===was);today();}
   else{msg(why(j),true);renderCustomer();}
  };
  act.append(go);s.append(act);
 }
 function nextCustomer(){seq++;hold=false;clearTimeout(nextT);clearTimeout(armT);cust=null;pick=null;armed=null;renderCustomer();setTimeout(autoCam,50);}
 state();
 if(page.classList.contains('active'))setTimeout(autoCam,600);
 window.PP1843Bonus=Object.freeze({open:openCustomer});
})();
