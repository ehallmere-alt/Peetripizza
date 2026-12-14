/* Peetri Pizza v18.45 — guarded bonus operations. Boonused QR page now does what the official bonus page does:
 * scan the customer's QR (pp-customer:<id>) → name + balance → "Lisa lõigud" (pick a till receipt) / "Kasuta" (free pizzas on an open receipt).
 * Everything goes through api/bonus-v1843.php. Changes are OFF until switched on; every change asks first.
 * The old QR card (modules-v1769 / boonused-qr-v1776) is hidden, not removed. Nothing about the customer is saved on the tablet. */
(function(){
 'use strict';
 if(window.PP1843Bonus)return;
 const box=document.getElementById('pp1775-bonus-container'),page=document.getElementById('pp1775-bonus-page');
 if(!box||!page)return;
 const API='api/bonus-v1843.php';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const get=q=>fetch(API+'?'+q,{credentials:'same-origin',cache:'no-store'}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:'site_unreachable'}));
 const post=b=>fetch(API,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(b)}).then(async r=>{try{return await r.json();}catch(_){return {ok:false,error:'http_'+r.status};}}).catch(()=>({ok:false,error:b&&['earn','spend'].includes(b.action)?'operation_result_unknown':'site_unreachable'}));
 const ERR={bonus_login_needed:'Boonuste konto pole ühendatud. Sisesta parool üleval.',not_found:'Klienti ei leitud.',invalid_customer:'See ei ole Peetri Pizza kliendi QR-kood.',changes_off:'Muutmine on välja lülitatud.',site_unreachable:'Peetri Pizza ei vasta.',site_refused:'Peetri Pizza ei võtnud vastu.',wrong_password:'Vale parool.',too_many_attempts:'Liiga palju katseid, proovi hiljem.',post_required:'Värskenda rakendust ja proovi uuesti.',invoice_state_mismatch:'Valitud tšekk ei ole selle toimingu jaoks õige staatusega.',invoice_already_used:'Seda tšekki on juba kasutatud.',insufficient_slices:'Kliendil pole nii palju lõike.',operation_already_recorded:'See toiming on juba registreeritud.',operation_result_unknown:'Toimingu tulemus pole kindel. Kontrolli Peetri Pizza boonussüsteemi enne uut katset.',operation_ledger_full:'Toimingute turvaline register on täis. Võta ühendust halduriga.'};
 const why=j=>(ERR[j&&j.error]||'Viga')+(j&&j.message?' ('+j.message+')':'');
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!=null)e.textContent=text;return e;};
 const money=v=>v==null?'':v.toFixed(2).replace('.',',')+' €';
 const hhmm=s=>{const m=String(s||'').match(/(\d{1,2}):(\d{2})/);return m?m[1].padStart(2,'0')+':'+m[2]:'';};

 const root=el('div','pp1843b');root.innerHTML=
  '<div class="pp1843b-bar"><div><strong>Boonuste konto</strong><small id="pp1843b-conn">Kontrollin…</small></div>'+
  '<form id="pp1843b-login" hidden><input type="password" id="pp1843b-pw" autocomplete="current-password" placeholder="Pitsarestorani parool" maxlength="256"><button type="submit">Ühenda</button></form></div>'+
  '<div class="pp1843b-bar"><div><strong>Boonuste muutmine</strong><small id="pp1843b-swnote"></small></div><button type="button" id="pp1843b-sw" aria-pressed="false">Väljas</button></div>'+
  '<div class="pp1843b-scan"><button type="button" class="pp1843b-big" id="pp1843b-cam"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span></button><button type="button" id="pp1843b-file"><svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/></svg><span>QR pildilt</span></button><input type="file" id="pp1843b-fileinput" accept="image/*" hidden>'+
  '<form id="pp1843b-manual" class="pp1843b-manual"><label for="pp1843b-manual-id">QR-kood või käsiskanner</label><input id="pp1843b-manual-id" type="text" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="pp-customer:…" maxlength="160"><button type="submit">Leia klient</button></form>'+
  '<div id="pp18464-camwrap" class="pp18464-camwrap" hidden><video id="pp1843b-video" playsinline muted hidden></video><span class="pp18464-aim" aria-hidden="true"></span></div><p id="pp1843b-msg" role="status" aria-live="polite"></p></div>'+
  '<section id="pp1843b-customer" hidden></section>';
 box.prepend(root);
 const $=id=>root.querySelector('#'+id);
 // v18.46: same line icons as the menu instead of ◎ / ▣ glyphs
 const CAM_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg><span>Skanni kliendi QR</span>',STOP_HTML='<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg><span>Peata kaamera</span>';
 const msg=(t,bad)=>{const m=$('pp1843b-msg');m.textContent=t||'';m.classList.toggle('bad',!!bad);};
 let enabled=false,connected=false,cust=null,stream=null,timer=0,busy=false;

 function paintSwitch(){const b=$('pp1843b-sw');b.textContent=enabled?'Sees':'Väljas';b.setAttribute('aria-pressed',String(enabled));b.closest('.pp1843b-bar').classList.toggle('on',enabled);
  $('pp1843b-swnote').textContent=enabled?'Lõike saab lisada ja kasutada (iga kord küsitakse üle).':'Näed klienti ja saldot. Lõikude lisamiseks lülita sisse.';}
 function paintConn(){$('pp1843b-conn').textContent=connected?'✓ Ühendatud Peetri Pizza boonussüsteemiga':'Pole ühendatud. Parool sama mis sisselogimisel.';$('pp1843b-login').hidden=connected;root.classList.toggle('pp1897-ok',connected);} // 18.97: connected → the row is hidden (zoom-v1897.css)
 async function state(){const j=await get('a=state');if(j&&j.ok){enabled=!!j.enabled;connected=!!j.connected;}paintSwitch();paintConn();}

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
 function stopCam(){clearTimeout(timer);if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}const v=$('pp1843b-video');v.hidden=true;v.srcObject=null;$('pp18464-camwrap').hidden=true;$('pp1843b-cam').innerHTML=CAM_HTML;}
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
 async function startCam(){
  if(stream){stopCam();return;}
  const native=await nativeQR();let jsqr=null;
  if(!native){try{jsqr=await loadJsQR();}catch(_){msg('QR-lugeja ei laadinud. Kontrolli internetti või sisesta QR-kood käsitsi.',true);return;}}
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){msg('Kaamera pole selles brauseris saadaval. Kasuta nuppu „QR pildilt“.',true);return;}
  try{stream=await openStream();}catch(e){camFail(e);return;}
  const v=$('pp1843b-video');v.srcObject=stream;v.hidden=false;$('pp18464-camwrap').hidden=false;await v.play().catch(()=>{});$('pp1843b-cam').innerHTML=STOP_HTML;msg('Suuna kaamera kliendi QR-koodile.');
  const tick=async()=>{if(!stream)return;try{let raw='';if(native){const r=await native.detect(v);raw=r[0]&&r[0].rawValue;}else if(v.videoWidth){raw=readCanvas(jsqr,v,v.videoWidth,v.videoHeight,720);}if(raw&&found(raw))return;}catch(_){}timer=setTimeout(tick,native?250:200);};tick();
 }
 $('pp1843b-cam').addEventListener('click',startCam);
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
 new MutationObserver(()=>{if(!page.classList.contains('active'))stopCam();}).observe(page,{attributes:true,attributeFilter:['class']});
 document.addEventListener('visibilitychange',()=>{if(document.hidden)stopCam();});

 /* ---------- customer ---------- */
 async function openCustomer(id){
  msg('Laen kliendi andmeid…');const j=await post({action:'customer',id});
  if(!j||!j.ok){msg(why(j),true);if(j&&j.error==='bonus_login_needed'){connected=false;paintConn();state();}return;}
  cust={id,name:j.name,balance:j.balance,pizzas:j.pizzas,per:j.per_pizza||10};msg('');renderCustomer();loadInvoices();
 }
 let inv={closed:[],open:[]},mode='earn',pick=null,count=1;
 async function loadInvoices(){const j=await get('a=invoices');if(j&&j.ok){inv={closed:j.closed||[],open:j.open||[]};}else{inv={closed:[],open:[]};msg(why(j),true);}renderCustomer();}
 function renderCustomer(){
  const s=$('pp1843b-customer');s.hidden=!cust;if(!cust)return;s.replaceChildren();
  const head=el('div','pp1843b-head');
  const who=el('div');who.append(el('strong','pp1843b-name',cust.name||'Klient'),el('small',null,'Saldo'));
  const bal=el('div','pp1843b-bal');bal.append(el('b',null,String(cust.balance)),el('span',null,' lõiku'),el('small',null,cust.pizzas?('= '+cust.pizzas+' tasuta pitsa'+(cust.pizzas>1?'t':'')):('tasuta pitsani veel '+Math.max(0,cust.per-cust.balance))));
  const close=el('button','pp1843b-x','✕');close.type='button';close.setAttribute('aria-label','Sulge klient');close.onclick=()=>{cust=null;pick=null;renderCustomer();};
  head.append(who,bal,close);s.append(head);
  { // 18.46.4: slices as a row of 10 boxes (how close to a free pizza)
   const per=Math.max(1,Math.min(20,Number(cust.per)||10)),have=cust.pizzas?per:Math.max(0,Math.min(per,Number(cust.balance)||0));
   const m=el('div','pp18464-meter');m.setAttribute('aria-hidden','true');for(let i=0;i<per;i++)m.append(el('span',i<have?'on':''));s.append(m);}
  const tabs=el('div','pp1843b-tabs');
  for(const [k,t] of [['earn','+ Lisa lõigud'],['spend','Kasuta pitsasid']]){const b=el('button',mode===k?'on':'',t);b.type='button';b.onclick=()=>{mode=k;pick=null;count=1;renderCustomer();};tabs.append(b);}
  s.append(tabs);
  const list=mode==='earn'?inv.closed:inv.open;
  const help=el('p','pp1843b-help',mode==='earn'?'Vali kassa tšekk, mille klient just maksis:':(cust.pizzas?'Vali avatud kassa tšekk ja mitu pitsat:':'Tasuta pitsa jaoks on vaja '+cust.per+' lõiku.'));s.append(help);
  if(mode==='spend'&&!cust.pizzas)return;
  if(!list.length){s.append(el('p','pp1843b-empty',mode==='earn'?'Kassas pole viimaseid tšekke.':'Kassas pole avatud tšekki.'));}
  const ul=el('div','pp1843b-list');
  for(const i of list){
   const used=mode==='earn'?i.earned:i.spent;
   const b=el('button','pp1843b-inv'+(pick===i.number?' sel':'')+(used?' used':''));b.type='button';b.disabled=used;
   const top=el('div');top.append(el('b',null,'#'+i.number),el('span',null,hhmm(mode==='earn'?i.closed:i.opened)),el('span',null,money(i.total)));
   if(mode==='earn')top.append(el('em',null,used?'juba lisatud':('+'+i.slices+' lõiku')));
   b.append(top,el('small',null,(i.rows||[]).map(r=>(r.qty?r.qty+'× ':'')+r.text).join(', ')));
   b.onclick=()=>{pick=i.number;renderCustomer();};ul.append(b);
  }
  s.append(ul);
  const act=el('div','pp1843b-act');
  if(mode==='spend'){const max=Math.max(1,Math.min(cust.pizzas,20));count=Math.min(count,max);
   const minus=el('button',null,'−'),plus=el('button',null,'+'),n=el('b',null,count+' pitsa'+(count>1?'t':''));minus.type=plus.type='button';
   minus.disabled=count<=1;plus.disabled=count>=max;minus.onclick=()=>{count--;renderCustomer();};plus.onclick=()=>{count++;renderCustomer();};act.append(minus,n,plus);}
  const go=el('button','pp1843b-go',mode==='earn'?'Lisa lõigud':'Kasuta '+count*cust.per+' lõiku');go.type='button';
  go.disabled=!pick||!enabled||busy;
  if(!enabled)act.append(el('small','pp1843b-off','Muutmine on välja lülitatud (üleval).'));
  go.onclick=async()=>{
   const i=list.find(x=>x.number===pick);if(!i)return;
   const text=mode==='earn'?('Lisa kliendile '+(cust.name||'')+' '+i.slices+' lõiku tšekilt #'+i.number+'?'):('Kasuta kliendi '+(cust.name||'')+' '+count+' tasuta pitsa'+(count>1?'t':'')+' ('+count*cust.per+' lõiku) tšekil #'+i.number+'?');
   if(!confirm(text))return;
   busy=true;renderCustomer();
   const j=await post(mode==='earn'?{action:'earn',id:cust.id,invoice:i.number}:{action:'spend',id:cust.id,invoice:i.number,pizzas:count});
   busy=false;pick=null;
   if(j&&j.ok){const done=mode==='earn'?'✓ Lõigud lisatud.':'✓ Pitsad kasutatud.';await openCustomer(cust.id);msg(done);}else{msg(why(j),true);renderCustomer();}
  };
  act.append(go);s.append(act);
 }
 state();
 window.PP1843Bonus=Object.freeze({open:openCustomer});
})();
