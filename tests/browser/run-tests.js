// Peetri Pizza — browser regression tests (dev only, never deployed).
// Usage: node run-tests.js [baseUrl] [expectedRelease]
// Needs: a running ./serve.sh and Playwright (require('playwright')).
'use strict';
const {chromium}=require('playwright');
const BASE=(process.argv[2]||'http://127.0.0.1:8099/peetripizza/').replace(/\/?$/,'/');
const RELEASE=process.argv[3]||'';
const results=[];
const ONLY=process.env.ONLY?new RegExp(process.env.ONLY):null;
// Every test starts from an empty server state (fake-session.php wipes private_data/).
async function resetServer(){const r=await fetch(BASE+'dashboard.php?__pp_test_reset=1');if(!r.ok||!/reset/.test(await r.text()))throw new Error('server reset failed (is serve.sh running?)')}
// 19.65: a failed test used to leave its browser context open (ctx.close() sits after the asserts), so the full run
// piled up contexts and Chromium died around the 80th test. Now every context a test opened is closed in finally,
// and a crashed browser is started again so the rest of the run still means something.
// 20.40: SHARD=2/4 runs every 4th test starting with the 2nd (GitHub runs four parts side by side). In GitHub a failed test gets one
// more try on a clean server; a test that passes only then is printed as a warning, never silently.
const [SI,SN]=(process.env.SHARD||'1/1').split('/').map(Number);let IX=0;const TRIES=process.env.CI?2:1;
const OPEN=new Set();let browser=null;
async function test(name,fn){
 if(ONLY&&!ONLY.test(name))return;if((IX++)%SN!==SI-1)return;const t0=Date.now();
 for(let k=1;;k++){
  if(!browser||!browser.isConnected())browser=await chromium.launch();let err=null;
  try{await resetServer();await fn();}catch(e){err=e;}finally{for(const c of OPEN){try{await c.close()}catch(_){}}OPEN.clear()}
  if(!err){results.push({name,ok:true,ms:Date.now()-t0});console.log('PASS',name);if(k>1)console.log('::warning::Passed only on try '+k+': '+name);return;}
  if(k<TRIES){console.log('RETRY',name,'—',err.message);try{await browser.close()}catch(_){}continue;}
  results.push({name,ok:false,err:err.message});console.log((process.env.CI?'::error::':'')+'FAIL',name,'—',err.message);return;
 }
}
function assert(c,m){if(!c)throw new Error(m)}
async function page(browser,opts={}){
 const ctx=await browser.newContext({viewport:opts.viewport||{width:1180,height:820},...(opts.tz?{timezoneId:opts.tz}:{}),...(opts.ctx||{})});OPEN.add(ctx);ctx.on('close',()=>OPEN.delete(ctx));
 const p=await ctx.newPage();p.errors=[];
 p.on('pageerror',e=>p.errors.push('pageerror: '+e.message));
 p.on('console',m=>{if(m.type()==='error'&&!/Failed to load resource: the server responded with a status of (401|500)/.test(m.text()))p.errors.push('console: '+m.text())});
 if(opts.countObservers)await p.addInitScript(()=>{
  const who=()=>((new Error().stack||'').match(/assets\/([\w.-]+\.js)/)||[])[1]||'inline';
  window.__mo={};const MO=window.MutationObserver;
  window.MutationObserver=class extends MO{constructor(cb){const w=who();super((...a)=>{window.__mo[w]=(window.__mo[w]||0)+1;return cb(...a)})}};
  // Real work scheduled by presentation scripts goes through requestAnimationFrame.
  window.__raf={};const RAF=window.requestAnimationFrame.bind(window);
  window.requestAnimationFrame=cb=>{const w=who();window.__raf[w]=(window.__raf[w]||0)+1;return RAF(cb)};
 });
 p.ctx=ctx;return p;
}
const visible=(p,sel)=>p.evaluate(s=>{const e=document.querySelector(s);return !!e&&e.getClientRects().length>0&&getComputedStyle(e).visibility!=='hidden'},sel);
const now=Date.now();
const liveOrder=(i,st)=>({id:'live-'+i.toString(16).padStart(24,'0'),number:String(500+i),status:st,items:[['Margherita pizza',1],['Vesi',2]],amount:12.5,created:now-60000*i,minutes:20,deadline:now-60000*i+1200000,deadlineSource:'official',serving:'takeAway',payment:'Kaart',customerName:'Klient '+i});

(async()=>{
browser=await chromium.launch();
const url=BASE+'dashboard.php';

await test('18.28 workstation setup, routed test ticket and location isolation', async()=>{
 const p=await page(browser,{viewport:{width:1024,height:768}});
 await p.goto(url);
 await p.evaluate(()=>document.querySelector('[data-open-setup]').click());
 await p.waitForFunction(()=>!document.querySelector('#shift-print').disabled);
 await p.selectOption('#shift-text','xl');
 assert(await p.inputValue('#pp145-text-scale')==='xl','text setting not applied');
 await p.selectOption('#shift-role','hub');
 assert(await p.isChecked('#pp1822-hub'),'printer route not applied');
 const response=p.waitForResponse(r=>r.url().includes('print-queue-v1822') && r.request().method()==='POST' && r.request().postDataJSON()?.action==='enqueue');
 await p.click('#shift-print');
 assert((await (await response).json()).ok,'test ticket rejected');
 async function waiting(){return p.evaluate(async()=> (await (await fetch('api/print-queue-v1822.php')).json()).waiting);}
 assert(await waiting()===1,'test ticket missing');
 await p.click('#shift-done');
 await p.reload();
 assert(!await p.isVisible('#shift-invite'),'completed setup offered again');
 await p.setExtraHTTPHeaders({'X-PP-Test-Location':'100'});
 await p.goto(url+'?second=1');
 assert(!await p.isVisible('#shift-invite'),'20.14.0: the setup strip must not show by itself');
 await p.evaluate(()=>document.querySelector('[data-open-setup]').click());
 await p.waitForFunction(()=>!document.querySelector('#shift-role').disabled);
 assert(await p.inputValue('#shift-role')==='local','another location inherited hub');
 assert(await waiting()===0,'another location sees queued ticket');
 assert((await p.locator('#shift-setup summary').textContent()).includes('Test B'),'wrong location');
 await p.ctx.close();
});

await test('18.28 accept, ready, packing quantities and history survive reload', async()=>{
 const p=await page(browser);
 await p.goto(url);
 await p.waitForSelector('#newOrders [data-action="accept"]');
 const id=await p.locator('#newOrders [data-action="accept"]').first().getAttribute('data-id');
 await p.click('#newOrders [data-action="accept"]');
 await p.click('#pp1737-sheet [data-min].on');
 const card=p.locator('#activeOrders [data-order-id="'+id+'"]');
 await card.waitFor();
 await p.evaluate(id=>{
  const o=window.PP1825GetDemo(id);
  o.items=[['Margherita (large) — Põhi: thin; Lisandid: Küüslaugukaste',2],['Küüslaugukaste',1]];
 },id);
 await card.locator('[data-action="done"]').evaluate(btn=>{btn.click();btn.click();});
 await p.waitForFunction(id=>window.PP1825GetDemo(id)?.status==='done',id);
 assert(/3× Küüslaugukaste/.test(await p.locator('#pp1747-forget').textContent()),'packing quantity');
 await p.reload();
 await p.waitForFunction(id=>window.PP1825GetDemo?.(id)?.status==='done',id);
 await p.evaluate(()=>{if(document.querySelector('#toggleHistory').getAttribute('aria-expanded')!=='true')document.querySelector('#toggleHistory').click();});
 assert(await p.locator('#doneOrders').textContent().then(t=>t.includes('Margherita')),'missing ready order');
 await p.ctx.close();
});

await test('Loads without JavaScript errors, release meta present',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(2500);
 const rel=await p.evaluate(()=>document.querySelector('meta[name="peetri-release"]')?.content);
 assert(rel,'no peetri-release meta');if(RELEASE)assert(rel===RELEASE,`release ${rel} != ${RELEASE}`);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

// Since 28.11.2026: the cold first load on a slow 1.6 Mbit line now takes ~8 s just to download ~1.2 MB
// (php -S sends it uncompressed). On the kitchen tablet the service worker serves the files from cache,
// so the speed limit is checked on a reload with a warm cache, as the tablet really starts every day.
await test('First paint: no legacy UI visible while booting (cold, slow tablet), warm reload is quick',async()=>{
 const p=await page(browser);const cdp=await p.ctx.newCDPSession(p);
 const slow=async()=>{await cdp.send('Emulation.setCPUThrottlingRate',{rate:6});await cdp.send('Network.enable');
  await cdp.send('Network.emulateNetworkConditions',{offline:false,latency:150,downloadThroughput:200000,uploadThroughput:100000});};
 const watch=async(limit)=>{const t0=Date.now();p.goto(url).catch(()=>{});let revealedAt=0;const leaks=[];
  while(!revealedAt&&Date.now()-t0<limit){await p.waitForTimeout(100);
   const st=await p.evaluate(()=>{const s=document.querySelector('body>.shell');return {booting:document.documentElement.classList.contains('pp170-booting'),shellVisible:!!s&&getComputedStyle(s).visibility!=='hidden',shellExists:!!s}}).catch(()=>null);
   if(!st)continue;if(st.booting&&st.shellExists&&st.shellVisible)leaks.push(Date.now()-t0);if(!st.booting&&st.shellExists)revealedAt=Date.now()-t0;}
  return {revealedAt,leaks};};
 await slow();
 const cold=await watch(20000);
 assert(!cold.leaks.length,'cold load: shell visible while booting at '+cold.leaks.join(',')+' ms');
 assert(cold.revealedAt,'cold load: never revealed in 20 s');
 // let the service worker / HTTP cache settle like on the tablet: files still coming down the slow line would compete with the reload
 let last=Date.now();const busy=()=>{last=Date.now();};p.on('request',busy);p.on('requestfinished',busy);p.on('requestfailed',busy);
 const t1=Date.now();await p.waitForTimeout(3000);while(Date.now()-last<2500&&Date.now()-t1<30000)await p.waitForTimeout(200);
 p.off('request',busy);p.off('requestfinished',busy);p.off('requestfailed',busy);const settled=Date.now()-t1;
 // everything is in the cache now, so this is the speed of the processor alone: three reloads, the fastest counts.
 // The limit is 3.5 s on our own machine; a GitHub runner has a different speed each time, there only a big slowdown (6 s) is an error.
 const limit=process.env.CI?6000:3500,runs=[];
 for(let k=0;k<3&&!(runs.length&&Math.min(...runs)<limit);k++){const w=await watch(9000);
  assert(!w.leaks.length,'warm reload: shell visible while booting at '+w.leaks.join(',')+' ms');runs.push(w.revealedAt||9999);await p.waitForTimeout(3000);}
 const warm={revealedAt:Math.min(...runs)};
 assert(warm.revealedAt<limit,'warm reload not revealed in time ('+runs.join(' / ')+' ms, cold was '+cold.revealedAt+' ms, settled in '+settled+' ms)');
 console.log('     first paint: cold '+cold.revealedAt+' ms, settled in '+settled+' ms, warm '+warm.revealedAt+' ms');
 await p.ctx.close();
});

await test('Menu: every other section hides the order queue completely',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1500);
 for(const pg of ['products','statistics','settings']){
  await p.evaluate(pg=>document.querySelector('#drawer [data-page="'+pg+'"]').click(),pg);await p.waitForTimeout(300);
  assert(await visible(p,'#'+pg+'Page'),pg+' page not visible');
  assert(!(await visible(p,'#ordersPage')),'order queue visible on '+pg);
  assert(!(await visible(p,'#newOrders')),'new orders visible on '+pg);
 }
 // 17.75+: Boonused opens its own in-app page (QR reader), not a link out of the app
 await p.evaluate(()=>document.getElementById('pp1775-bonus-menu').click());await p.waitForTimeout(300);
 assert(await visible(p,'#pp1775-bonus-page'),'Boonused page not visible');
 assert(!(await visible(p,'#ordersPage'))&&!(await visible(p,'#newOrders')),'order queue visible on Boonused');
 await p.evaluate(()=>document.querySelector('#drawer [data-page="orders"]').click());await p.waitForTimeout(300);
 assert(!(await visible(p,'#pp1775-bonus-page')),'Boonused page stays open on Tellimused');
 assert(await visible(p,'#newOrders'),'queue not back on Tellimused');
 const items=await p.evaluate(()=>[...document.querySelectorAll('#drawer nav .navitem')].map(e=>e.textContent.replace(/\d+|↗/g,'').trim()));
 for(const want of ['Tellimused','Tooted','Statistika','Taigna tellimine','Boonused','Seaded'])assert(items.some(t=>t.startsWith(want)),'menu item missing: '+want);
 assert(!items.some(t=>/Köögimeeskond|Tarnekalender/i.test(t)),'forbidden menu item present');
 const bonus=await p.evaluate(()=>[...document.querySelectorAll('#pp1775-bonus-page a')].find(a=>/Ametlikud boonused/.test(a.textContent))?.href);
 assert(bonus==='https://peetripizza.ee/bonus/','official Boonused link is '+bonus);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('Product contract: no kitchen search, no LIVE Engine badges, Ooteaeg only in header',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1500);
 assert(!(await visible(p,'#orderSearch')),'kitchen search visible');
 const txt=await p.evaluate(()=>document.body.innerText);
 assert(!/LIVE Engine/i.test(txt),'LIVE Engine badge text present');
 assert(!/Köögimeeskond|Tarnekalender/i.test(txt),'removed module text visible');
 const waits=await p.evaluate(()=>[...document.querySelectorAll('body *')].filter(e=>e.children.length===0&&/^\s*Ooteaeg\s*$/i.test(e.textContent)&&e.getClientRects().length).map(e=>!!e.closest('.topbar')));
 assert(waits.length&&waits.every(Boolean),'Ooteaeg shown outside the header');
 assert(!(await visible(p,'#pp172-mode'))&&await visible(p,'.topbar #pp2063-mark'),'20.63: the dot on the logo must show the connection, not the OFFLINE|LIVE switch');
 assert(!(await visible(p,'#ordersPage .pp157-list-header')),'v17.3: row under the header still visible');
 assert(await p.evaluate(()=>!!document.querySelector('button[aria-label="Laadi päris tellimused ainult lugemiseks"]')),'native LIVE button removed from DOM');
 await p.ctx.close();
});

await test('Demo orders: add, accept moves to Valmistamisel, timers tick',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1500);
 await p.evaluate(()=>document.getElementById('demoAdd').click());await p.waitForTimeout(300);
 const accept=p.locator('#newOrders .ordercard button[data-action="accept"]').first();
 const id=await accept.getAttribute('data-id');
 await accept.click();
 await p.click('#pp1737-sheet [data-min].on');
 const active=p.locator('#activeOrders [data-order-id="'+id+'"]');
 await active.waitFor();
 const t1=await active.locator('[data-timer]').first().textContent();
 await p.waitForTimeout(2200);
 const t2=await active.locator('[data-timer]').first().textContent();
 assert(t1&&t2&&t1!==t2,'timer did not tick ('+t1+' / '+t2+')');
 const levels=await p.evaluate(()=>[...document.querySelectorAll('#ordersPage .ordercard')].every(c=>{const t=c.querySelector('.pp117-countdown');if(!t)return true;const want=c.classList.contains('urgency-late')?'late':c.classList.contains('urgency-soon')?'soon':'normal';return t.dataset.level===want}));
 assert(levels,'timer colour level out of sync with urgency');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('Timer tick does not wake presentation scripts every second',async()=>{
 const p=await page(browser,{countObservers:true});await p.goto(url);await p.waitForTimeout(1500);
 for(let i=0;i<5;i++){await p.evaluate(()=>document.getElementById('demoAdd').click());await p.waitForTimeout(100)}
 await p.waitForTimeout(800);await p.evaluate(()=>{window.__mo={};window.__raf={}});await p.waitForTimeout(10000);
 const {mo,raf}=await p.evaluate(()=>({mo:window.__mo,raf:window.__raf}));
 // Before v17.1 peetri-v160 repainted every second (~10 per 10s). Allowed: its own 10s safety tick + slack.
 const hot=['peetri-v160.js'].filter(k=>(raf[k]||0)>3);
 assert(!hot.length,'repaints too often in 10s: raf='+JSON.stringify(raf)+' observers='+JSON.stringify(mo));
 await p.ctx.close();
});

await test('LIVE (mocked, read-only): sync, then outage keeps last orders + warning',async()=>{
 const p=await page(browser);let calls=0;const writes=[];
 await p.route('**/api/live.php*',r=>{calls++;if(r.request().method()!=='GET')writes.push(r.request().method());if(calls<=2)return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new'),liveOrder(2,'new'),liveOrder(3,'active')],updated_at:Math.floor(Date.now()/1000)})});return r.fulfill({status:500,body:'x'})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const synced=await p.evaluate(()=>document.querySelectorAll('#ordersPage .ordercard').length);
 assert(synced===3,'expected 3 LIVE cards, got '+synced);
 await p.waitForTimeout(24000);
 const st=await p.evaluate(()=>({cards:document.querySelectorAll('#ordersPage .ordercard').length,err:document.body.classList.contains('live-connection-error'),warn:document.getElementById('pp164-connection-warning')?.dataset.active}));
 assert(calls>=3,'LIVE not polled again');assert(st.err,'no connection-error state');
 assert(st.cards===3,'last known orders disappeared during outage');assert(st.warn==='true','no visible LIVE warning');
 assert(!writes.length,'non-GET request to live.php');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(600);
 const stopped=await p.evaluate(()=>!document.body.classList.contains('live-active'));
 assert(stopped,'LIVE did not stop via button');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.24/19.32: Boonused and Statistika side by side in the header, never touch Ooteaeg',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1500);
 for(const vp of [{width:1366,height:1024},{width:1280,height:800},{width:1024,height:768},{width:768,height:1024},{width:600,height:960},{width:430,height:932},{width:390,height:844},{width:375,height:812},{width:360,height:740},{width:320,height:640}]){
  await p.setViewportSize(vp);await p.waitForTimeout(300);
  const r=await p.evaluate(()=>{const b=document.getElementById('pp19240-bonus');if(!b)return {missing:true};const vis=b.getClientRects().length>0;const br=b.getBoundingClientRect();
   const mid=['pp1754-wminus','pp1722-wait'].map(id=>document.getElementById(id)).filter(e=>e&&e.getClientRects().length).map(e=>e.getBoundingClientRect().left);
   const brand=document.querySelector('.topbar .brandgroup').getBoundingClientRect();
   const st=document.getElementById('pp19240-stats'),sv=!!st&&st.getClientRects().length>0,sr=sv?st.getBoundingClientRect():null;
   const orig=document.getElementById('pp171-stats');
   const lg=document.querySelector('.topbar .pp116-logo'),lr=lg.getBoundingClientRect();
   return {logo:lr.width>=34&&getComputedStyle(lg).visibility==='visible'&&lr.right<=br.left,wide:document.documentElement.scrollWidth>innerWidth,vis,label:vis&&getComputedStyle(b.querySelector('.pp19240-label')).display!=='none',touch:vis&&mid.length&&Math.max(br.right,sr?sr.right:0)>Math.min(...mid)+2,left:vis&&br.left<brand.left,
    pair:sv&&sr.left>=br.right&&sr.left-br.right<14&&Math.abs(sr.top-br.top)<3,both:sv&&orig.getClientRects().length>0};});
  assert(!r.missing,'Boonused header button missing');
  assert(!r.touch,'Boonused touches Ooteaeg at '+vp.width+'px');
  assert(!r.left,'Boonused not after the point name at '+vp.width+'px');
  assert(r.vis,'Boonused hidden at '+vp.width+'px');
  if(vp.width>=1366)assert(r.label,'Boonused label hidden at '+vp.width+'px');
  assert(r.pair,'Boonused and Statistika not side by side at '+vp.width+'px');
  assert(r.logo&&!r.wide,'v20.63: logo covered or page too wide at '+vp.width+'px');
  assert(!r.both,'two Statistika buttons at '+vp.width+'px');
 }
 await p.setViewportSize({width:1280,height:800});await p.waitForTimeout(300);
 await p.click('#pp19240-bonus');await p.waitForTimeout(400);
 assert(await visible(p,'#pp1775-bonus-page'),'Boonused QR did not open');
 assert(!(await visible(p,'#ordersPage')),'queue visible on Boonused');
 assert(await p.getAttribute('#pp19240-bonus','aria-pressed')==='true','Boonused not marked active');
 await p.click('#pp19240-stats');await p.waitForTimeout(400);
 assert(await visible(p,'#statisticsPage'),'Statistika did not open after Boonused');
 assert(await p.getAttribute('#pp19240-bonus','aria-pressed')==='false','Boonused still marked active');
 assert(await p.getAttribute('#pp19240-stats','aria-pressed')==='true','Statistika twin not marked active');
 assert(await p.evaluate(()=>!!document.getElementById('pp1775-bonus-menu')),'drawer Boonused QR item removed');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('Header shortcuts: Statistika uses the existing navigation (Valmis button removed in 17.55)',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1500);
 // 19.32: on tablets the visible Statistika is the twin #pp19240-stats next to Boonused (it clicks #pp171-stats)
 const sb=(await visible(p,'#pp19240-stats'))?'#pp19240-stats':'#pp171-stats';
 assert(await visible(p,sb),'Statistika header button missing');
 assert(!(await visible(p,'#pp171-ready')),'Valmis header button is back (owner removed it in 17.55)');
 await p.click(sb);await p.waitForTimeout(300);
 assert(await visible(p,'#statisticsPage'),'Statistika did not open');
 assert(!(await visible(p,'#ordersPage')),'queue visible on Statistika');
 assert(await p.getAttribute(sb,'aria-pressed')==='true','Statistika not marked active');
 assert(await p.getAttribute('#pp171-stats','aria-pressed')==='true','original Statistika not marked active');
 for(const vp of [{width:768,height:1024},{width:1024,height:768},{width:1366,height:1024}]){
  await p.setViewportSize(vp);await p.waitForTimeout(250);
  const r=await p.evaluate(()=>{const t=document.querySelector('.topbar').getBoundingClientRect();const kids=[...document.querySelectorAll('.topbar .top-right > *')].filter(e=>e.getClientRects().length).map(e=>e.getBoundingClientRect());return {h:t.height,overflow:kids.some(k=>k.right>innerWidth+1||k.top>t.top+t.height)}});
  assert(!r.overflow,'header overflows at '+vp.width+'px');
 }
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.64/v20.63: the dot on the logo is green only when LIVE is connected; Seaded LIVE switch drives the hidden OFFLINE|LIVE switch',async()=>{
 const p=await page(browser);let down=false;
 await p.route('**/api/live.php*',r=>down?r.fulfill({status:500,body:'x'}):r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1500);
 const st=()=>p.evaluate(()=>({dot:document.getElementById('pp1964-dot')?.dataset.net,mode:document.getElementById('pp172-mode')?.dataset.state,sw:document.getElementById('pp1964-live')?.checked}));
 const bg=()=>p.evaluate(()=>{const l=document.querySelector('.topbar #pp2063-mark'),g=document.querySelector('.topbar .pp116-logo').getBoundingClientRect(),r=l.getBoundingClientRect();return (r.width>8&&r.left<g.right&&r.right>g.right-4&&r.top<g.bottom&&r.bottom>g.bottom-4?'':'off the logo ')+l.dataset.net+' '+getComputedStyle(l).backgroundColor});
 assert(!(await visible(p,'#pp1964-dot')),'20.63: the dot is back');assert(await bg()==='off rgb(122, 130, 138)','21.0.6: dot on the logo not grey with LIVE off: '+await bg());assert(!(await visible(p,'#pp172-mode')),'OFFLINE|LIVE switch still visible');
 let s=await st();assert(s.dot==='bad'&&s.mode==='demo'&&s.sw===false,'offline start wrong: '+JSON.stringify(s));
 const anim=await p.evaluate(()=>getComputedStyle(document.getElementById('pp1964-dot')).animationName);assert(anim==='none','dot animated: '+anim);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(600);
 assert(await visible(p,'#pp1964-row'),'LIVE row not in Seaded → Köök');
 await p.click('#pp1964-row label');await p.waitForTimeout(2500);
 s=await st();assert(s.dot==='ok'&&s.mode==='live'&&s.sw===true,'LIVE on wrong: '+JSON.stringify(s));assert(await bg()==='ok rgb(31, 166, 95)','dot on the logo not green with LIVE: '+await bg());
 down=true;await p.waitForTimeout(24000);
 s=await st();assert(s.dot==='bad','dot not red after LIVE outage: '+JSON.stringify(s));assert(await bg()==='bad rgb(217, 45, 32)','21.0.6: LIVE on without connection must be red, not grey: '+await bg());
 await p.click('#pp1964-row label');await p.waitForTimeout(1200);
 s=await st();assert(s.mode==='demo'&&s.sw===false&&s.dot==='bad','LIVE off wrong: '+JSON.stringify(s));
 await p.setViewportSize({width:390,height:844});await p.evaluate(()=>document.querySelector('#drawer [data-page="orders"]')?.click());await p.waitForTimeout(500);
 assert(await visible(p,'.topbar .pp116-logo')&&/^off/.test(await bg()),'logo hidden or its dot not grey on the phone');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.6: a tap on the logo with the dot is the LIVE switch — on at once, off after one question; from another page it only leads back',async()=>{
 for(const vp of [{width:1180,height:820},{width:390,height:844}]){
  const p=await page(browser,{viewport:vp});
  await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
  await p.goto(url);await p.waitForTimeout(1500);
  const st=()=>p.evaluate(()=>[document.getElementById('pp2063-mark').dataset.net,document.getElementById('pp1964-live').checked,document.body.classList.contains('live-active'),!!document.getElementById('pp210600-off')&&!document.getElementById('pp210600-off').hidden,document.querySelector('.topbar .pp116-logo').getAttribute('aria-pressed')].join());
  const at=()=>p.evaluate(()=>{const r=document.getElementById('pp2063-mark').getBoundingClientRect();return [r.left+r.width/2,r.top+r.height/2]});
  const is=async(want,m)=>{const s=await st();assert(s===want,vp.width+': '+m+': '+s)};
  await is('off,false,false,false,false','start');
  await p.mouse.click(...await at());await p.waitForTimeout(1500);await is('ok,true,true,false,true','a tap on the dot did not switch LIVE on');
  await p.click('.topbar .pp116-logo');await p.waitForTimeout(300);await is('ok,true,true,true,true','switched off without the question');
  const h=await p.evaluate(()=>[...document.querySelectorAll('#pp210600-off button')].map(b=>{const r=b.getBoundingClientRect();return r.height>=44&&r.left>=0&&r.right<=innerWidth&&document.elementFromPoint(r.left+r.width/2,r.top+r.height/2)===b}).join());assert(h==='true,true',vp.width+': question buttons covered or small '+h);
  await p.click('#pp210600-off [data-pp210600=no]');await p.waitForTimeout(900);await is('ok,true,true,false,true','«Jäta sisse» did not keep LIVE');
  await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(500);
  await p.click('.topbar .pp116-logo');await p.waitForTimeout(500);await is('ok,true,true,false,true','from Seaded the logo touched LIVE');
  assert(await p.evaluate(()=>document.body.classList.contains('pp-orders-view')),'the logo no longer leads to Tellimused');
  await p.click('.topbar .pp116-logo');await p.click('#pp210600-off [data-pp210600=off]');await p.waitForTimeout(1500);await is('off,false,false,false,false','LIVE not switched off');
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
await test('v19.65: kitchen menu no longer says «ei muuda päris tellimusi» (statuses do reach the site); brand line stays',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1200);
 const t=await p.evaluate(()=>document.querySelector('#drawer .drawer-bottom')?.textContent||'');
 assert(/PIZZA/.test(t),'brand line missing: '+t);assert(!/ei muuda päris|Demokeskkond/.test(t),'false demo line still there: '+t);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.2: DEMO/LIVE switch drives the original read-only LIVE button',async()=>{
 const p=await page(browser);let calls=0;
 await p.route('**/api/live.php*',r=>{calls++;return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(7,'new')],updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1500);
 assert(await p.evaluate(()=>!!document.getElementById('pp172-mode')),'switch removed from DOM (19.64 only hides it)');
 assert(await p.getAttribute('#pp172-mode','data-state')==='demo','initial state not demo');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(300);
 assert(calls===0,'clicking DEMO while in DEMO started LIVE');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 assert(calls>=1,'LIVE not requested');
 assert(await p.getAttribute('#pp172-mode','data-state')==='live','switch not in live state');
 assert(await p.getAttribute('#pp172-mode [data-mode="live"]','aria-pressed')==='true','LIVE not pressed');
 const n=await p.evaluate(()=>document.querySelectorAll('#ordersPage .ordercard').length);assert(n===1,'expected 1 LIVE card, got '+n);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(600);
 assert(!(await p.evaluate(()=>document.body.classList.contains('live-active'))),'DEMO did not stop LIVE');
 assert(await p.getAttribute('#pp172-mode','data-state')==='demo','switch not back to demo');
 // phone: single pill toggles
 await p.setViewportSize({width:390,height:844});await p.waitForTimeout(300);
 await p.evaluate(()=>document.querySelector('#pp172-mode button[aria-pressed="true"]').click());await p.waitForTimeout(1500);
 assert(await p.evaluate(()=>document.body.classList.contains('live-active')),'phone pill did not start LIVE');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.2: tools block hidden, same header on every page, backdrop covers header',async()=>{
 const p=await page(browser,{viewport:{width:820,height:1180}});await p.goto(url);await p.waitForTimeout(1500);
 assert(!(await visible(p,'#pp157-more')),'Tööriistad ja ülevaated still visible');
 const sig=()=>p.evaluate(()=>['.pp116-logo','.pp114-location','.topbar','.topbar .top-right'].map(s=>{const r=document.querySelector(s).getBoundingClientRect();return [s,Math.round(r.left),Math.round(r.width),Math.round(r.height)].join(':')}).join('|')+'|online:'+!!document.getElementById('pp142-online')?.getClientRects().length);
 const ref=await sig();
 for(const pg of ['products','statistics','settings']){await p.evaluate(pg=>document.querySelector('#drawer [data-page="'+pg+'"]').click(),pg);await p.waitForTimeout(250);const s2=await sig();assert(s2===ref,'header differs on '+pg+': '+s2+' vs '+ref)}
 await p.click('#menuBtn');await p.waitForTimeout(300);
 const z=await p.evaluate(()=>[+getComputedStyle(document.getElementById('backdrop')).zIndex,+getComputedStyle(document.querySelector('.topbar')).zIndex]);
 assert(z[0]>z[1],'backdrop below header '+z);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.3: full-screen button in the header',async()=>{
 const p=await page(browser,{viewport:{width:820,height:1180}});await p.goto(url);await p.waitForTimeout(1500);
 assert(await visible(p,'#pp173-fullscreen'),'fullscreen button missing at tablet width');
 await p.click('#pp173-fullscreen');await p.waitForTimeout(600);
 const on=await p.evaluate(()=>[!!document.fullscreenElement,document.getElementById('pp173-fullscreen').getAttribute('aria-pressed'),document.getElementById('toast')?.textContent||'']);
 assert(on[0]?on[1]==='true':/Täisekraan/.test(on[2]),'fullscreen neither entered nor explained: '+on);
 if(on[0]){await p.click('#pp173-fullscreen');await p.waitForTimeout(600);assert(!(await p.evaluate(()=>!!document.fullscreenElement)),'did not exit fullscreen');}
 for(const vp of [{width:768,height:1024},{width:820,height:1180},{width:1024,height:768}]){await p.setViewportSize(vp);await p.waitForTimeout(250);
  const r=await p.evaluate(()=>{const t=document.querySelector('.topbar').getBoundingClientRect();return [...document.querySelectorAll('.topbar .top-right > *')].filter(e=>e.getClientRects().length).some(e=>{const k=e.getBoundingClientRect();return k.right>innerWidth+1||k.top>t.top+t.height})});
  assert(!r,'header overflows at '+vp.width);}
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('Tablet: drawer menu scrolls on short screens',async()=>{
 const p=await page(browser,{viewport:{width:1024,height:420}});await p.goto(url);await p.waitForTimeout(1500);
 await p.click('#menuBtn');await p.waitForTimeout(400);
 const r=await p.evaluate(()=>{const d=document.getElementById('drawer');const cands=[d,...d.querySelectorAll('*')].filter(e=>e.scrollHeight>e.clientHeight+4&&/(auto|scroll)/.test(getComputedStyle(e).overflowY));const last=[...d.querySelectorAll('nav .navitem')].pop();return {scrollable:cands.length>0,fits:d.scrollHeight<=d.clientHeight+4,lastText:last?.textContent.trim()}});
 assert(r.scrollable||r.fits,'drawer neither fits nor scrolls');
 await p.ctx.close();
});

await test('v17.4: identical LIVE polls keep the same cards, changed data re-renders',async()=>{
 const p=await page(browser);let calls=0,extra=false;
 await p.route('**/api/live.php*',r=>{calls++;const orders=[liveOrder(1,'new'),liveOrder(3,'active')];if(extra)orders.push(liveOrder(4,'new'));return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 await p.evaluate(()=>document.querySelectorAll('#ordersPage .ordercard').forEach(c=>c.dataset.pp174Mark='1'));
 const before=calls;await p.waitForTimeout(11500);
 const kept=await p.evaluate(()=>[...document.querySelectorAll('#ordersPage .ordercard')].map(c=>c.dataset.pp174Mark||''));
 assert(calls>before,'LIVE not polled again');assert(kept.length===2&&kept.every(x=>x==='1'),'cards were rebuilt on identical data: '+JSON.stringify(kept));
 const t1=await p.evaluate(()=>document.querySelector('#ordersPage [data-timer]')?.textContent);await p.waitForTimeout(2100);
 const t2=await p.evaluate(()=>document.querySelector('#ordersPage [data-timer]')?.textContent);
 assert(t1&&t2&&t1!==t2,'timers stopped ticking ('+t1+' / '+t2+')');
 extra=true;await p.waitForTimeout(11000);
 const after=await p.evaluate(()=>({n:document.querySelectorAll('#ordersPage .ordercard').length,marked:document.querySelectorAll('#ordersPage .ordercard[data-pp174-mark]').length}));
 assert(after.n===3,'new LIVE order not shown, cards='+after.n);assert(after.marked===2,'v17.16: unchanged cards must stay, only the new one is built (marked='+after.marked+')');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.4 + v19.9: session expiry (401) shows login banner only after a wait, recovery hides it',async()=>{
 const p=await page(browser);let calls=0,expired=false;
 await p.addInitScript(()=>{window.PP1990_BAR_MS=3000;}); // v19.9: 2 minutes on the tablet, 3 s here
 // 20.40: the test login has no Peetri token, so the product list answers 401 by itself and started the wait before LIVE did
 await p.route('**/api/products-v1839.php*',r=>r.fulfill({status:200,contentType:'application/json',body:'{"ok":true,"toppings":[],"products":[],"pizzas":[],"missing":{"toppings":0,"products":0}}'}));
 await p.route('**/api/live.php*',r=>{calls++;if(expired)return r.fulfill({status:401,contentType:'application/json',body:'{"ok":false,"error":"authentication_required"}'});return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1200);
 assert(!(await visible(p,'#pp174-session')),'banner visible without reason');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 expired=true;const c0=calls;for(let i=0;i<60&&calls===c0;i++)await p.waitForTimeout(250);await p.waitForTimeout(700);
 assert(!(await visible(p,'#pp174-session')),'v19.9: banner must wait, not show on the first 401');
 await p.waitForTimeout(11500);
 assert(await visible(p,'#pp174-session'),'session banner not shown after 401');
 assert(await p.getAttribute('#pp174-session a','href')==='./?aegus=1','login link wrong');
 const cards=await p.evaluate(()=>document.querySelectorAll('#ordersPage .ordercard').length);assert(cards===1,'cards lost on 401');
 expired=false;await p.evaluate(()=>window.dispatchEvent(new Event('online')));await p.waitForTimeout(2500);
 assert(!(await visible(p,'#pp174-session')),'banner stayed after recovery (online refresh)');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.19: hidden tab — no LIVE error on return (request killed while hidden), a real outage still shows',async()=>{
 const p=await page(browser);let down=false;
 await p.addInitScript(()=>{window.PP19190_GRACE_MS=6000;window.__hid=false;Object.defineProperty(Document.prototype,'hidden',{get(){return window.__hid}});Object.defineProperty(Document.prototype,'visibilityState',{get(){return window.__hid?'hidden':'visible'}});});
 await p.route('**/api/live.php*',r=>{if(down)return r.abort('failed');return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 const vis=h=>p.evaluate(h=>{window.__hid=h;document.dispatchEvent(new Event('visibilitychange'))},h);
 const quiet=async m=>{assert(!(await p.evaluate(()=>document.body.classList.contains('live-connection-error'))),m+': live-connection-error');assert(!(await visible(p,'#pp164-connection-warning[data-active="true"]')),m+': warning bar shown')};
 // the request running when the tab hides is killed by the browser
 down=true;await vis(true);await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(32000);
 await quiet('while hidden');
 down=false;await vis(false);
 for(const ms of [50,400,1500,3000]){await p.waitForTimeout(ms);await quiet('after return +'+ms+'ms');}
 // a real outage after return is still shown once the short grace is over
 await vis(true);await vis(false);down=true;await p.waitForTimeout(14000);
 assert(await p.evaluate(()=>document.body.classList.contains('live-connection-error')),'real outage not shown after grace');
 assert(await visible(p,'#pp164-connection-warning'),'warning bar not shown for a real outage');
 assert(!p.errors.filter(e=>!/ERR_FAILED/.test(e)).length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.21: «Half and half» — each half is its own «½» chip on the card and its own «½» line on the ticket',async()=>{
 const p=await page(browser);const HALF='Half and half (large) — Põhi: thin; ½: Margherita + Jalapeño; ½: Pepperoni − Sibul';
 await p.route('**/api/live.php*',r=>{const o=liveOrder(1,'new');o.items=[[HALF,1],['Vesi',1]];return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o],updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const chips=await p.evaluate(()=>[...document.querySelectorAll('#ordersPage .ordercard .pp19210-half')].map(e=>e.textContent.trim()));
 assert(chips.length===2&&/^½\s*Margherita\s*\+ Jalapeño$/.test(chips[0])&&/^½\s*Pepperoni\s*− Sibul$/.test(chips[1]),'card halves '+JSON.stringify(chips)); // 19.68: ½ · name · + / − chips
 assert(await p.evaluate(()=>/^SÕ/.test(document.querySelector('#ordersPage .ordercard .pp177-code')?.textContent.trim()||'')),'size code lost');
 await p.waitForFunction(()=>window.PPPrint169,null,{timeout:8000});
 const t=await p.evaluate(h=>window.PPPrint169.html({id:'demo-h',number:'7',created:Date.now(),items:[[h,1]]}),HALF);
 assert(/<b class="s-pool">½<\/b><span>Margherita \+ Jalapeño<\/span>/.test(t)&&/<b class="s-pool">½<\/b><span>Pepperoni − Sibul<\/span>/.test(t),'ticket halves missing'); // 19.77: class on the sign
 assert(!/MUU/.test(t),'half went to MUU on the ticket');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.52: simpler ticket — Märkus first, merged lines, KASTMED/JOOGID, Kokku, phone only KULLERIGA, tear-off',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForFunction(()=>window.PPPrint169,null,{timeout:15000});
 const items=[['Pepperoni pizza (large) — Põhi: thick; Sibul: ilma; Lisandid: 2x jalapeno, Küüslaugukaste',2],['Margherita (small) — Põhi: thin; Kaste: BBQ',1],['Margherita (small) — Põhi: thin; Kaste: BBQ',1],['Half and half (large) — Põhi: thin; ½: Margherita + Jalapeño; ½: Pepperoni − Sibul',1],['Kebabirull',1],['Coca-Cola 0.5L',2],['Küüslaugukaste',1]];
 const mk=serving=>p.evaluate(([it,sv])=>window.PPPrint169.html({id:'live-1',number:'261218-14',created:Date.now(),customerName:'Mart Tamm',customerPhone:'+372 5555 1234',serving:sv,note:'Uksekell ei tööta',items:it}),[items,serving]);
 const t=await mk('delivery'),k=await mk('takeAway');
 const at=s=>t.indexOf(s);
 assert(at('MÄRKUS')>0&&at('MÄRKUS')<at('Pepperoni'),'Märkus not before the products');
 assert(/<b class="q">3×<\/b>[\s\S]*?Küüslaugukaste/.test(t)&&(t.match(/Küüslaugukaste/g)||[]).length===1,'same sauce not merged');
 assert(/2×<\/b>[\s\S]{0,120}Margherita/.test(t)&&(t.match(/Margherita<\/strong>/g)||[]).length===1,'same pizza rows not merged');
 assert(at('>KASTMED<')>at('Kebabirull')&&at('>JOOGID<')>at('>KASTMED<')&&!/>LISAKS</.test(t)&&!/TELLIMUS/.test(t),'groups wrong');
 assert(/<b class="s-vahetus"><svg[^>]*aria-label="⇄"[\s\S]*?<\/svg><\/b><span>kaste: bbq<\/span>/.test(t)&&!/VAHETUS/.test(t),'swap sign'); // 19.77: arrows drawn, not a font glyph
 assert(/Pool ja pool/.test(t)&&!/Half and half/.test(t),'half and half not Estonian'); // 19.68: «Pool ja pool» like the card
 assert(!/SUUR · PANNI|VÄIKE · ÕHUKE/.test(t),'size line still printed');
 assert(/class="total">5 pitsat · 3 kastet · 2 jooki · 1 muu</.test(t),'total line: '+(t.match(/class="total">[^<]*/)||['none'])[0]); // v19.60 (4)
 assert(/class="stub"><div class="sn">Mart Tamm<\/div><div class="st">KULLER · <small>261218-<\/small>14</.test(t)&&/class="st">KAASA · /.test(k),'tear-off'); // v19.60 (5)
 assert(/\.meta\{[^}]*background:#fff[^}]*border:3px solid #000/.test(t),'type box must be a frame, not a black fill'); // v19.60 (1)
 assert(/5555 1234/.test(t)&&!/5555 1234/.test(k),'phone must be on KULLERIGA only');
 assert(!/\d\d\.\d\d\.\d\d/.test(t.replace(/<style>[\s\S]*?<\/style>/,'')),'date still printed');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v18.46.3: LIVE down — tap waits, then a big red message, no write',async()=>{
 const p=await page(browser);let calls=0;const posts=[];
 await p.route('**/api/live.php*',r=>{calls++;if(calls<=1)return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})});return r.fulfill({status:500,contentType:'application/json',body:'{"ok":false}'})});
 p.on('request',rq=>{if(rq.url().includes('kitchen-status.php')&&rq.method()==='POST')posts.push(1)});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForTimeout(12000);
 const err=await p.evaluate(()=>document.body.classList.contains('live-connection-error'));assert(err,'outage not detected');
 await p.click('#ordersPage .ordercard button[data-kitchen-action]');await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(800);
 assert(/Ühendan/.test(await p.textContent('#ordersPage .ordercard button[data-kitchen-action]')),'button does not say Ühendan…');
 await p.waitForTimeout(15000);
 assert(await visible(p,'#pp18463-msg'),'red message not shown');
 assert(!posts.length,'kitchen status was written with stale data');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v18.46.3: slightly stale LIVE tap is not lost — saved after a fresh poll',async()=>{
 const p=await page(browser);const posts=[];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 p.on('request',rq=>{if(rq.url().includes('kitchen-status.php')&&rq.method()==='POST')posts.push(1)});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 await p.evaluate(()=>{window.pp155LiveFreshAt=Date.now()-45000});
 await p.click('#ordersPage .ordercard button[data-kitchen-action]');await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(4000);
 assert(posts.length===1,'tap was lost, posts='+posts.length);
 assert(!(await visible(p,'#pp18463-msg')),'false red message');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.4: fresh LIVE tap still saves kitchen status (no false notice)',async()=>{
 const p=await page(browser);const posts=[];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 p.on('request',rq=>{if(rq.url().includes('kitchen-status.php')&&rq.method()==='POST')posts.push(1)});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 await p.click('#ordersPage .ordercard button[data-kitchen-action]');await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(1200);
 assert(!(await visible(p,'#pp174-stale')),'false stale notice');
 assert(posts.length===1,'kitchen status not saved, posts='+posts.length);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.4: sound banner + wake lock setting',async()=>{
 const p=await page(browser);
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.evaluate(()=>{const real=window.PPSound;window.__unlocks=0;window.PPSound=Object.assign({},real,{diagnostics:()=>({supported:true,enabled:true,state:'suspended',tone:'double',volume:60}),unlock:()=>{window.__unlocks++;return Promise.resolve(true)}});});
 await p.waitForTimeout(2300);
 assert(await visible(p,'#pp174-sound'),'sound banner not shown while audio is blocked');
 await p.click('#pp174-sound button');await p.waitForTimeout(200);
 assert(await p.evaluate(()=>window.__unlocks)>=1,'banner tap did not unlock audio');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(2500);
 assert(!(await visible(p,'#pp174-sound')),'sound banner shown in DEMO');
 await p.click('#menuBtn');await p.click('#drawer [data-page="settings"]');await p.waitForTimeout(400);
 assert(await visible(p,'#pp174-wakelock'),'wake lock toggle missing in Seaded');
 const r=await p.evaluate(()=>{const i=document.getElementById('pp174-wakelock');const row=i.closest('.pp163-setting-row').getBoundingClientRect();const card=i.closest('[data-pp1721]');return {checked:i.checked,tab:card?.dataset.pp1721||'',w:row.width,cw:card?card.getBoundingClientRect().width:0}});
 assert(r.checked,'wake lock should default on');assert(r.tab==='kook'&&r.w>200&&r.w<=r.cw+1,'wake lock row misplaced '+JSON.stringify(r));
 await p.click('#pp174-wakelock');
 assert(await p.evaluate(()=>localStorage.getItem('pp-wakelock-v174'))==='false','wake lock choice not saved');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.4: JS errors are journaled to api/client-log.php (scrubbed)',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForTimeout(1200);
 const resp=p.waitForResponse(r=>r.url().includes('api/client-log.php'),{timeout:5000});
 await p.evaluate(()=>setTimeout(()=>{throw new Error('pp174 test boom mari@example.com +372 5555 1234')},0));
 const r=await resp;assert(r.status()===200,'client-log status '+r.status());
 const body=JSON.parse(r.request().postData());assert(body.kind==='error'&&body.release,'bad report body');
 const bad=await p.evaluate(async()=>{const x=await fetch('api/client-log.php',{method:'POST',headers:{'Content-Type':'application/json'},body:'{"message":"x"}'});return x.status});
 assert(bad===403,'endpoint accepted request without CSRF: '+bad);
 await p.ctx.close();
});

// ---------------- v17.14 Regression Guard ----------------
const fakePrint=()=>{
 window.__printed=[];
 window.__openBlocked=false;
 function ticketWindow(){
  if(window.__openBlocked)return null;
  let html='';
  return {closed:false,document:{open(){},write(s){html+=s},close(){window.__printed.push(html)}},
   focus(){},print(){},addEventListener(){},close(){this.closed=true}};
 }
 window.open=ticketWindow;
 const descriptor=Object.getOwnPropertyDescriptor(HTMLIFrameElement.prototype,'contentWindow');
 Object.defineProperty(HTMLIFrameElement.prototype,'contentWindow',{...descriptor,get(){
  if(this.title==='Peetri Pizza tšekk')return ticketWindow();
  return descriptor.get.call(this);
 }});
};
const tab=(p,t)=>p.evaluate(t=>{window.PP1721.tab=t},t).then(()=>p.waitForTimeout(200));
const late=async p=>{await p.waitForFunction(()=>window.PPPrintMonitor&&window.PPHealth&&document.getElementById('pp1714-print-monitor'),null,{timeout:8000});};

await test('v17.14 print: first print, then duplicate asks first and the copy says KOOPIA',async()=>{
 const p=await page(browser);const ID='demo-9'+Date.now().toString().slice(-7); // fresh id: the print log is kept on the server between runs
 const D={id:ID,number:'901',items:[['Margherita',1]]};
 await p.addInitScript(fakePrint);await p.goto(url);await late(p);
 await p.evaluate(d=>window.dispatchEvent(new CustomEvent('pp168:details-opened',{detail:{...d,status:'new',created:Date.now()}})),D);
 await p.evaluate(d=>window.PPPrint169.printManual({...d,created:Date.now()}),D);
 await p.waitForFunction(id=>window.PPPrintMonitor.record(id)?.count===1,ID,{timeout:5000});
 assert(await p.evaluate(()=>window.__printed.length===1&&!/KOOPIA/.test(window.__printed[0])),'first print wrong');
 await p.evaluate(d=>window.PPPrint169.printManual({...d,created:Date.now()}),D);
 await p.waitForSelector('#pp1714-print-dialog[open]',{timeout:3000});
 assert(await p.evaluate(()=>window.__printed.length===1),'printed before the question');
 await p.click('#pp1714-pd-yes');await p.waitForTimeout(300);
 assert(await p.evaluate(()=>window.__printed.length===2&&/KOOPIA/.test(window.__printed[1])),'copy not marked KOOPIA');
 await p.waitForFunction(id=>window.PPPrintMonitor.record(id)?.count===2,ID,{timeout:5000});
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.14 print: blocked popup shows a red bar with "Prindi nüüd"',async()=>{
 const p=await page(browser);await p.addInitScript(fakePrint);await p.goto(url);await late(p);
 await p.evaluate(()=>{window.__openBlocked=true;window.PPPrint169.printManual({id:'demo-902',number:'902',created:Date.now(),items:[['Vesi',1]]});});
 await p.waitForSelector('#pp1714-print-bar.bad:not([hidden])',{timeout:3000});
 await p.evaluate(()=>{window.__openBlocked=false;});await p.click('#pp1714-print-bar [data-pp1714="now"]');await p.waitForTimeout(300);
 assert(await p.evaluate(()=>window.__printed.length===1),'"Prindi nüüd" did not print');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.19 Seaded: System Health, Köögitoimingute ajalugu, Ühendus ja LIVE, Andmed, varukoopia hidden; health still runs in the page',async()=>{
 const p=await page(browser);await p.goto(url);await late(p);
 await p.waitForFunction(()=>!!window.PP1719,null,{timeout:8000});
 await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(600);
 for(const sel of ['#settingsPage .pp169-health-settings','#settingsPage .pp168-audit-settings','#pp74-settings-mode','#resetDemo','#checkConnection'])assert(!(await visible(p,sel)),sel+' still visible');
 await tab(p,'print');assert(await visible(p,'#settingsPage .pp169-print-settings'),'print settings disappeared');
 // 18.7: owner simplified Süsteem, the backup/restore card is hidden (daily copy still runs on the server)
 await tab(p,'sys');assert(!(await visible(p,'#pp1716-backup')),'#pp1716-backup is back in Seaded (hidden since 18.7)');
 assert(await p.evaluate(()=>!!document.getElementById('pp1716-backup')),'#pp1716-backup removed from DOM (must only be hidden)');
 // 18.7: menu lock row hidden for staff in Köök, the switch must stay in the DOM (ops-v176.js and app-b still read it)
 await tab(p,'kook');assert(!(await visible(p,'#pp176-lock')),'#pp176-lock is back in Seaded (hidden since 18.7)');
 assert(await p.evaluate(()=>!!document.getElementById('pp176-lock')),'#pp176-lock removed from DOM (must only be hidden)');
 assert(!(await visible(p,'#pp1710-version')),'Versioon block is back (owner removed it in 17.52)');
 assert(await p.evaluate(()=>!!document.getElementById('pp1710-version')),'Versioon removed from DOM (must only be hidden)');
 assert(await p.evaluate(()=>!!document.getElementById('pp1714-health')&&!!document.getElementById('resetDemo')),'blocks removed from DOM (must only be hidden)');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

// 18.0+: Statistika is the server dashboard #pp1800-dashboard (statistics-pro-v1800.js). The 17.19 report
// (#pp1719-stats) stays in the DOM, hidden: ops-v1719.js still syncs orders to kitchen-analytics.php.
const fakeReport={orders:120,amount_cents:250000,amount_orders:120,avg_check_cents:2083,pizzas:180,prep_avg:14.5,total_avg:22,late:6,with_deadline:100,service:{k:70,d:40,h:10},hours:Array.from({length:24},(_,h)=>h>=11&&h<=22?10:0),top:{'Margherita':40,'Pepperoni':30},days:{'2026-11-01':{n:10,m:20000},'2026-11-02':{n:12,m:25000}},first_day:'2026-11-01'};
await test('Statistika: server dashboard on top with Täna/Eile/See kuu/Eelmine kuu, tiles, chart, top pizzas; old blocks hidden',async()=>{
 const p=await page(browser);await p.route('**/api/kitchen-analytics.php*',r=>{const u=new URL(r.request().url());if(r.request().method()!=='GET'||!u.searchParams.get('period'))return r.continue();return r.fulfill({json:{ok:true,period:u.searchParams.get('period'),orders:0,hours:Array(24).fill(0),late_list:[],report:fakeReport}});});await p.goto(url);await late(p);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="statistics"]').click());
 await p.waitForFunction(()=>/Serveri andmed/.test(document.getElementById('sp-state')?.textContent||''),null,{timeout:8000});
 const r=await p.evaluate(()=>{const s=document.getElementById('pp1800-dashboard');const kids=[...document.querySelector('#statisticsPage .panel').children].filter(e=>e.getClientRects().length&&e.id!=='pp18470-day'); /* 18.47: the day summary line sits above it on purpose */
  return {tabs:[...s.querySelectorAll('[data-period]')].filter(b=>b.getClientRects().length).map(b=>b.textContent),first:kids.findIndex(e=>e.id==='pp1800-dashboard'),tiles:[...s.querySelectorAll('.sp-kpi small')].map(x=>x.textContent),bars:s.querySelectorAll('#sp-chart .sp-bar').length,chartTitle:s.querySelector('#sp-chart-title').textContent,txt:document.getElementById('statisticsPage').innerText}});
 assert(r.tabs.join('|')==='Täna|Eile|See kuu|Eelmine kuu','tabs '+r.tabs); // 19.5 owner 15.12
 assert(r.first===0,'dashboard is not on top ('+r.first+')');
 for(const t of ['Tellimusi','Pitsasid','Käive*','Keskmine ost*'])assert(r.tiles.includes(t),'tile '+t+' missing: '+r.tiles);
 assert(r.bars===14&&/tundide järgi/.test(r.chartTitle),'today chart 9–22 '+r.bars+' '+r.chartTitle); // 19.5: hours 9–23 only
 assert(/Populaarsemad pitsad/.test(r.txt),'top pizzas missing');
 assert(!/Karbid täna|Täna köögis|Köögi analüütika|Lõpeta vahetus|Tellimuste näitajad|Päevaaruanne/.test(r.txt),'old block text visible');
 for(const sel of ['#pp1719-stats','#pp176-today','#pp1714-analytics','#pp143-report','#pp1711-shift-open','#statsData','#performanceStats'])assert(!(await visible(p,sel)),sel+' visible');
 assert(await p.evaluate(()=>!!window.PP1719&&!!document.getElementById('pp1719-stats')),'17.19 report removed from DOM (its sync must stay)');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('Statistika LIVE: Kuu shows the server month (money, days chart, top), orders sync without customer data',async()=>{
 const p=await page(browser);
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 let synced=null;const asked=[],sent=[]; // two scripts sync: ops-v1714 without sums, ops-v1719 with them, in any order
 await p.route('**/api/kitchen-analytics.php*',r=>{if(r.request().method()==='POST'){const b=JSON.parse(r.request().postData());sent.push(b);if(b.orders?.[0]?.m!==undefined)synced=b;return r.fulfill({status:200,contentType:'application/json',body:'{"ok":true}'})}
  const per=new URL(r.request().url()).searchParams.get('period');asked.push(per);
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,period:per,from:'2026-11-01',to:'2026-11-12',orders:0,hours:Array(24).fill(0),late_list:[],report:fakeReport})})});
 await p.goto(url);await late(p);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
 await p.waitForFunction(()=>document.querySelectorAll('#ordersPage .ordercard').length>0,null,{timeout:8000});
 await p.evaluate(()=>document.querySelector('#drawer [data-page="statistics"]').click());
 await p.click('#pp1800-dashboard [data-period="month"]');
 await p.waitForFunction(()=>/päevade järgi/.test(document.getElementById('sp-chart-title').textContent)&&/120 tellimust/.test(document.getElementById('sp-state').textContent),null,{timeout:8000});
 const r=await p.evaluate(()=>({txt:document.getElementById('pp1800-dashboard').innerText,rev:document.getElementById('sp-revenue').textContent,avg:document.getElementById('sp-average').textContent,orders:document.getElementById('sp-orders').textContent,days:document.querySelectorAll('#sp-chart .sp-bar').length,pressed:document.querySelector('#pp1800-dashboard [data-period="month"]').getAttribute('aria-pressed')}));
 assert(asked.includes('month'),'month not asked from the server: '+asked);
 assert(r.orders==='120'&&/2\s?500,00\s?€/.test(r.rev)&&/20,83\s?€/.test(r.avg),'numbers '+JSON.stringify(r).slice(0,300));
 assert(r.days===12&&/Margherita/.test(r.txt)&&/Parim päev: 2\. nov · 12 tellimust/.test(r.txt)&&r.pressed==='true','chart/top '+JSON.stringify(r).slice(0,300));
 for(let i=0;i<40&&!synced;i++)await p.waitForTimeout(250);
 assert(synced&&synced.orders[0].m===1250&&synced.orders[0].s==='k'&&synced.orders[0].z&&!('customerName' in synced.orders[0])&&!/Klient|customer/.test(JSON.stringify(sent)),'sync payload '+JSON.stringify(sent));
 await p.click('#pp1800-dashboard [data-period="today"]');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

// 19.47 owner 18.12 «на кухне в статистике обозначь скоко кухня была закрыта»: Kinni olnud under the chart.
await test('v21.0.37: Statistika keeps its numbers when the internet is gone; another period does not borrow them',async()=>{
 const p=await page(browser);let off=false;
 await p.route('**/api/kitchen-analytics.php*',async r=>{if(off)return r.abort();if(r.request().method()!=='GET')return r.continue();
  try{const x=await r.fetch(),j=await x.json();j.report.orders=7;await r.fulfill({json:j});}catch(e){if(!p.isClosed()&&!/closed|disposed/i.test(String(e)))throw e;}}); // a late request may outlive the page
 await p.goto(url);await p.waitForTimeout(1500);await p.evaluate(()=>document.querySelector('.navitem[data-page=statistics]').click());
 const get=()=>p.evaluate(()=>[document.getElementById('sp-orders').textContent,document.getElementById('sp-state').textContent]);
 await p.waitForFunction(()=>document.getElementById('sp-orders')?.textContent==='7',null,{timeout:8000});
 off=true;await p.evaluate(()=>document.querySelector('#pp1800-dashboard [data-period=today]').click());
 await p.waitForFunction(()=>/seisuga/.test(document.getElementById('sp-state').textContent),null,{timeout:8000});
 assert((await get())[0]==='7','numbers lost '+await get());
 await p.evaluate(()=>document.querySelector('#pp1800-dashboard [data-period=month]').click());
 await p.waitForFunction(()=>/ei saanud laadida/.test(document.getElementById('sp-state').textContent),null,{timeout:8000});
 assert((await get())[0]==='—','month shows the numbers of today');await p.ctx.close();
});

await test('v19.47 Statistika: Kinni olnud — total, times, each closing with who; month = by who; no data = no block',async()=>{
 const p=await page(browser);let closed=null;
 const T=Date.parse('2026-12-18T12:05:00+02:00');
 await p.route('**/api/kitchen-analytics.php*',r=>{if(r.request().method()==='POST')return r.fulfill({status:200,contentType:'application/json',body:'{"ok":true}'});
  const per=new URL(r.request().url()).searchParams.get('period');
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,period:per,from:'2026-12-01',to:'2026-12-18',orders:0,hours:Array(24).fill(0),late_list:[],report:{...fakeReport,closed}})})});
 await p.goto(url);await late(p);
 const open=async per=>{await p.evaluate(()=>document.querySelector('#drawer [data-page="statistics"]').click());await p.click('#pp1800-dashboard [data-period="'+per+'"]');await p.waitForTimeout(400);
  return p.evaluate(()=>{const b=document.getElementById('sp-closed');return {shown:!!b&&!b.hidden&&b.getClientRects().length>0,txt:b?b.innerText:'',rows:b?b.querySelectorAll('li').length:0,now:!!b?.querySelector('.sp-closed-now')}})};
 let r=await open('today');
 assert(!r.shown,'shown without data');
 closed={seen:true,min:55,n:2,by:{ise:40,omanik:15,ajakava:0},list:[{a:T,b:T+40*60000,by:'ise',now:false},{a:T+60*60000,b:T+75*60000,by:'omanik',now:true}]};
 await p.click('#pp1800-dashboard [data-period="yesterday"]');r=await open('today');
 assert(r.shown&&/Kinni olnud/.test(r.txt)&&/55 min/.test(r.txt)&&/2 korda/.test(r.txt),'today total '+r.txt);
 assert(r.rows===2&&r.now&&/13:05–praegu/.test(r.txt)&&/12:05–12:45/.test(r.txt)&&/Pitseeria ise/.test(r.txt)&&/Robinsoni OS/.test(r.txt),'today rows '+r.txt);
 closed={seen:true,min:190,n:5,by:{ise:130,omanik:0,ajakava:60},list:[]};
 r=await open('month');
 assert(r.shown&&/3 h 10 min/.test(r.txt)&&/5 korda/.test(r.txt)&&/Pitseeria ise 2 h 10 min · Lahtiolekuaeg 1 h/.test(r.txt)&&r.rows===0&&!/Robinsoni OS/.test(r.txt),'month '+r.txt);
 closed={seen:true,min:0,n:0,by:{},list:[]};r=await open('today');
 assert(r.shown&&/0 min/.test(r.txt)&&/Ei olnud kinni/.test(r.txt),'none '+r.txt);
 closed={seen:false,min:0,n:0,by:{},list:[]};r=await open('yesterday');
 assert(!r.shown,'v21.0.62: nothing known, so no block: '+r.txt);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.14 speed mode: switch adds pp1714-lite and survives reload; off by default',async()=>{
 const p=await page(browser);await p.goto(url);await late(p);
 assert(!(await p.evaluate(()=>document.documentElement.classList.contains('pp1714-lite'))),'lite on by default');
 await p.evaluate(()=>{const i=document.getElementById('pp1714-lite');i.checked=true;i.dispatchEvent(new Event('change'))});
 await p.reload();await late(p);
 assert(await p.evaluate(()=>document.documentElement.classList.contains('pp1714-lite')),'lite not kept');
 await p.evaluate(()=>{const i=document.getElementById('pp1714-lite');i.checked=false;i.dispatchEvent(new Event('change'))});
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.14 dough: unsaved changes guard, edit window badge, history summary',async()=>{
 const p=await page(browser);await p.goto(BASE+'dough.php');await p.waitForTimeout(1200);
 const plus=await p.$('#items .item:not(.disabled) button.plus');assert(plus,'no enabled product');await plus.click();
 assert(await p.evaluate(()=>!document.getElementById('pp1714-unsaved').hidden),'unsaved marker not shown');
 await p.click('a.back');await p.waitForSelector('#pp1714-leave[open]',{timeout:3000});
 await p.click('#pp1714-stay');assert(/dough\.php/.test(p.url()),'left the page');
 p.once('dialog',d=>d.accept());await p.click('#save');await p.waitForFunction(()=>/salvestatud/.test(document.getElementById('message').textContent),null,{timeout:5000});
 assert(await p.evaluate(()=>document.getElementById('pp1714-unsaved').hidden),'unsaved marker stays after save');
 await p.waitForSelector('#history .pp1890-order',{timeout:4000});assert(await p.evaluate(()=>/saatmata/.test(document.getElementById('history').textContent)),'own order without the «not sent» line');
 assert(await p.evaluate(()=>!!document.querySelector('#history .pp1714-lock.open')),'no "Muudetav kuni" badge');
 await p.click('#history [data-edit]');await p.waitForSelector('#pp1714-editbar:not([hidden])',{timeout:3000});
 await p.click('#pp1714-edit-cancel');assert(await p.evaluate(()=>document.getElementById('pp1714-editbar').hidden),'edit bar not closed');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v21.0.63: an iPad of 2020 (no structuredClone, replaceChildren, dialog, at, replaceAll) still draws the cards, opens the time and the dialogs',async()=>{
 const p=await page(browser,{viewport:{width:1024,height:768}});
 await p.addInitScript(()=>{delete window.structuredClone;for(const P of [Element,Document,DocumentFragment])delete P.prototype.replaceChildren;for(const m of ['showModal','close','show'])delete HTMLDialogElement.prototype[m];delete String.prototype.replaceAll;delete Array.prototype.at;delete AbortSignal.timeout;});
 await p.goto(url);await late(p);
 assert(await p.locator('.ordercard').count()>0,'no order cards on an old iPad');
 const r=await p.evaluate(()=>{const d=document.getElementById('orderDialog');let closed=0;d.addEventListener('close',()=>closed++);d.showModal();const b=d.getBoundingClientRect(),o=[d.open,b.height>50,b.left>=0&&b.right<=innerWidth];document.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape'}));return [...o,d.open,closed,[1,2].at(-1),'a-a'.replaceAll('a','b'),structuredClone({x:[1]}).x[0]]});
 assert(JSON.stringify(r)==='[true,true,true,false,1,2,"b-b",1]',JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v21.0.63: full browser memory and half answers of the server — LIVE still goes on, the cards stay, no error on the page',async()=>{
 const p=await page(browser);
 await p.addInitScript(()=>{Storage.prototype.setItem=function(){throw new DOMException('full','QuotaExceededError')}});
 await p.route('**/api/*',r=>r.fulfill({status:200,contentType:'application/json',body:/live\.php/.test(r.request().url())?JSON.stringify({ok:true,orders:[liveOrder(1,'new'),liveOrder(2,'new'),liveOrder(3,'active')],updated_at:Math.floor(Date.now()/1000)}):'{"ok":true}'}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 const n=await p.locator('#ordersPage .ordercard').count();assert(n===3,'3 LIVE cards expected, got '+n);
 await p.evaluate(()=>{document.querySelector('[data-page="statistics"]')?.click()});await p.waitForTimeout(600);
 const e=p.errors.filter(x=>/^pageerror/.test(x));assert(!e.length,e.join(' | '));await p.ctx.close();
});

await test('v17.14 responsive: no sideways scroll on phone, portrait and landscape tablet',async()=>{
 for(const vp of [{width:360,height:740},{width:800,height:1280},{width:1280,height:800}]){
  const p=await page(browser,{viewport:vp});await p.goto(url);await late(p);
  for(const pg of ['orders','statistics','settings']){
   await p.evaluate(pg=>document.querySelector('#drawer [data-page="'+pg+'"]')?.click(),pg);await p.waitForTimeout(400);
   const w=await p.evaluate(()=>document.documentElement.scrollWidth-window.innerWidth);assert(w<=2,vp.width+'px '+pg+' scrolls sideways by '+w+'px');
  }
  await p.goto(BASE+'dough.php');await p.waitForTimeout(800);
  const w=await p.evaluate(()=>document.documentElement.scrollWidth-window.innerWidth);assert(w<=2,vp.width+'px dough scrolls sideways by '+w+'px');
  assert(!p.errors.length,vp.width+': '+p.errors.join(' | '));await p.ctx.close();
 }
});

await test('v17.15: Seaded has no update/version blocks (18.6 dropped ops-v1715), bundled CSS and late modules load',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForFunction(()=>window.PPPrint169&&window.PPHealth,null,{timeout:8000});
 await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(600);
 assert(!(await visible(p,'#pp1715-update')),'update block is back in Seaded (owner hid it in 17.52)');
 const css=await p.evaluate(()=>[...document.styleSheets].map(s=>s.href||''));assert(!css.some(h=>/kitchen-release-v166/.test(h))&&css.some(h=>/assets\/app-v\d+\.css/.test(h)),'css '+css); // 17.48+: one bundled stylesheet
 assert(await p.evaluate(()=>typeof window.PPPrint169.printManual==='function'&&!!document.getElementById('pp169-health-check')),'late modules missing');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.16 LIVE: only the changed card is rebuilt, the rest stay the same node',async()=>{
 const p=await page(browser);let st1='new',extra=false;
 await p.route('**/api/live.php*',r=>{const orders=[liveOrder(1,st1),liveOrder(3,'active')];if(extra)orders.push(liveOrder(4,'new'));return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 await p.evaluate(()=>document.querySelectorAll('#ordersPage .ordercard').forEach(c=>c.dataset.m=c.dataset.orderId));
 const built0=await p.evaluate(()=>window.pp1716BuiltCards());
 extra=true;st1='active';await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>({nw:[...document.querySelectorAll('#newOrders .ordercard')].map(c=>[c.dataset.orderId.slice(-1),c.dataset.m||'']),act:[...document.querySelectorAll('#activeOrders .ordercard')].map(c=>[c.dataset.orderId.slice(-1),c.dataset.m||'']),built:window.pp1716BuiltCards()}));
 const a3=r.act.find(x=>x[0]==='3'),a1=r.act.find(x=>x[0]==='1'),n4=r.nw.find(x=>x[0]==='4');
 assert(a3&&a3[1],'unchanged order 3 was rebuilt '+JSON.stringify(r));
 assert(a1&&!a1[1],'order 1 moved to active but card not rebuilt '+JSON.stringify(r));
 assert(n4&&!n4[1],'new order 4 missing '+JSON.stringify(r));
 assert(r.built-built0===2,'expected 2 built cards, got '+(r.built-built0));
 const t1=await p.textContent('#activeOrders [data-timer]');await p.waitForTimeout(2100);assert(t1!==await p.textContent('#activeOrders [data-timer]'),'timer stopped on kept card');
 assert(!(await visible(p,'button[aria-label="Laadi päris tellimused ainult lugemiseks"]')),'v17.16: old "Reaalsed tellimused" button still visible');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

const empty=(r,list)=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:list||[],updated_at:Math.floor(Date.now()/1000)})});
await test('v17.16 self-update: new server version reloads only when no orders, LIVE comes back on',async()=>{
 const p=await page(browser);let list=[liveOrder(1,'new')],ver='99.0.0';
 await p.route('**/api/live.php*',r=>empty(r,list));
 await p.route('**/api/release.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,version:ver})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForFunction(()=>!!window.PP1716,null,{timeout:8000});
 await p.evaluate(()=>{window.__same=1});
 await p.evaluate(()=>window.PP1716.checkVersion());await p.waitForTimeout(800);
 assert(await p.evaluate(()=>window.__same===1),'reloaded while an order was in work');
 assert(await visible(p,'#pp1716-update'),'update bar not shown');
 list=[];await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(1500);
 ver=await p.evaluate(()=>document.querySelector('meta[name="peetri-release"]').content);
 await p.evaluate(()=>window.PP1716._test.setServer('99.0.0'));
 await Promise.all([p.waitForNavigation({timeout:8000}),p.evaluate(()=>window.PP1716.tryUpdate())]);
 await p.waitForTimeout(4500);
 assert(await p.evaluate(()=>window.__same===undefined),'page not reloaded');
 assert(await p.evaluate(()=>document.body.classList.contains('live-active')),'LIVE not switched back on after reload');
 assert(!(await visible(p,'#pp1716-update')),'update bar still shown on the new version');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.16 night reload: only 05:00–05:30 Tallinn, after 6 h open, once a day, no orders',async()=>{
 const p=await page(browser);
 await p.route('**/api/live.php*',r=>empty(r,[]));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForFunction(()=>!!window.PP1716,null,{timeout:8000});
 const r=await p.evaluate(()=>{const at=h=>new Date(Date.UTC(2026,10,12,h-2,10));const N=window.PP1716.nightTick;
  return {day:N(at(14),8*3600000),young:N(at(5),3600000),orders:window.PP1716.busyReason()}});
 assert(r.day===false&&r.young===false,'reload at a wrong time '+JSON.stringify(r));
 assert(r.orders==='','busy with no orders: '+r.orders);
 await p.evaluate(()=>{window.__same=1;try{localStorage.removeItem('pp1716-night')}catch(_){}});
 await Promise.all([p.waitForNavigation({timeout:8000}),p.evaluate(()=>window.PP1716.nightTick(new Date(Date.UTC(2026,10,12,3,10)),7*3600000))]);
 await p.waitForTimeout(4500);
 assert(await p.evaluate(()=>window.__same===undefined&&document.body.classList.contains('live-active')),'night reload or LIVE resume failed');
 await p.waitForFunction(()=>!!window.PP1716,null,{timeout:8000});
 assert(await p.evaluate(()=>window.PP1716.nightTick(new Date(Date.UTC(2026,10,12,3,15)),7*3600000))===false,'second night reload on the same day');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.16 LIVE silent 3 min: red bar + sound, gone after a good sync',async()=>{
 const p=await page(browser);
 await p.route('**/api/live.php*',r=>empty(r,[liveOrder(1,'new')]));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForFunction(()=>!!window.PP1716,null,{timeout:8000});
 assert(!(await visible(p,'#pp1716-silent')),'silent bar without reason');
 const r=await p.evaluate(()=>{let beeps=0;const old=window.PPSound.play;window.PPSound.play=k=>{if(k==='offline')beeps++;return true};
  window.PP1716._test.setLastOk(Date.now()-200000);const a=window.PP1716.silentTick();const b=window.PP1716.silentTick();window.PPSound.play=old;return {a,b,beeps}});
 assert(r.a&&r.beeps===1,'bar/sound not triggered once '+JSON.stringify(r));
 assert(await visible(p,'#pp1716-silent'),'silent bar not visible');
 assert(/3/.test(await p.textContent('#pp1716-silent-min')),'minutes not shown');
 await p.click('#pp1716-silent-retry');await p.waitForTimeout(1500);
 assert(!(await visible(p,'#pp1716-silent')),'bar stays after LIVE answered again');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(500);
 await p.evaluate(()=>window.PP1716._test.setLastOk(Date.now()-900000));
 assert(await p.evaluate(()=>window.PP1716.silentTick())===false,'alarm in DEMO');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.16 Seaded: daily data copy still made, card hidden since 18.7, restore still asks first',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(1200);
 await p.waitForFunction(()=>!!window.PP1716,null,{timeout:8000});
 await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());
 await p.evaluate(()=>window.PP1716.loadBackups());
 await p.waitForFunction(()=>/Viimane koopia/.test(document.getElementById('pp1716-last')?.textContent||''),null,{timeout:8000});
 await tab(p,'sys');assert(!(await visible(p,'#pp1716-backup')),'backup card is back in Seaded (hidden since 18.7)');
 let asked='';p.once('dialog',d=>{asked=d.message();d.dismiss()});
 await p.evaluate(()=>document.getElementById('pp1716-restore').click());await p.waitForTimeout(500);
 if(!asked)asked=await p.evaluate(()=>document.querySelector('.pp1724-sheet-wrap p')?.textContent||'');
 assert(/Taastada/.test(asked),'restore did not ask first');
 if(await visible(p,'.pp1724-sheet-wrap'))await p.click('.pp1724-sheet-wrap .pp1724-no');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.17 allergy: "allergia", "ilma …" and gluteenivaba marked red on the card and on the 80 mm ticket',async()=>{
 const p=await page(browser);await p.addInitScript(fakePrint);
 const o1={...liveOrder(1,'new'),note:'Lapsel on pähkliallergia! Palun ilma sibulata.',items:[['Pepperoni — Põhi: gluteenivaba',1],['Vesi',2]]};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1,liveOrder(3,'active')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await late(p);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const c=document.querySelector('#ordersPage .ordercard[data-order-id$="1"]'),c3=document.querySelector('#ordersPage .ordercard[data-order-id$="3"]');
  return {marks:[...c.querySelectorAll('mark.pp1717')].map(m=>m.textContent),badge:c.querySelector('.pp1717-badge')?.textContent||'',alert:c.classList.contains('pp1717-alert'),clean:!c3.querySelector('mark.pp1717,.pp1717-badge'),bg:getComputedStyle(c.querySelector('.customer-note mark.pp1717')).backgroundColor}});
 assert(r.marks.some(x=>/pähkliallergia/i.test(x))&&r.marks.some(x=>/ilma sibulata/i.test(x))&&r.marks.some(x=>/gluteenivaba/i.test(x)),'marks '+JSON.stringify(r));
 assert(r.badge&&r.alert,'badge/frame missing '+JSON.stringify(r));
 assert(r.clean,'order without allergy got marks');
 assert(/198, 40, 40|rgb\(198/.test(r.bg),'mark not red: '+r.bg);
 await p.evaluate(o=>window.PPPrint169.printManual({id:o.id,number:o.number,created:Date.now(),note:o.note,items:o.items}),o1);
 await p.waitForFunction(()=>window.__printed.length===1,null,{timeout:5000});
 const html=await p.evaluate(()=>window.__printed[0]);
 // 18.32 ticket wording: "ALLERGIA: pähkliallergia, ilma sibulata" (was "⚠ PÄHKLIALLERGIA")
 assert(/class="allergy[^"]*"[^>]*>(?:⚠|ALLERGIA:)[^<]*pähkliallergia/i.test(html)&&/ilma sibulata/i.test(html),'ticket has no allergy line: '+(html.match(/class="allergy"[^<]*/)||['none'])[0]);
 // a kept card (unchanged data) keeps its marks after the next poll
 await p.waitForTimeout(11000);
 assert(await p.evaluate(()=>document.querySelectorAll('#ordersPage mark.pp1717').length>=3),'marks lost after poll');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.18 night screen: after closing with no orders goes dark, new order wakes it, tap hides',async()=>{
 const p=await page(browser);let list=[];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:list,updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForFunction(()=>!!window.PP1718,null,{timeout:8000});
 const c=await p.evaluate(()=>{const C=window.PP1718.isClosed,h={from:660,to:1320};return {day:C(14*60,h),before:C(10*60+40,h),justAfter:C(22*60+10,h),night:C(23*60+30,h),late:C(3*60,{from:660,to:120}),lateOpen:C(1*60,{from:660,to:120}),closedDay:C(14*60,'closed'),unknown:C(3*60,null)}});
 assert(!c.day&&!c.before&&!c.justAfter&&c.night&&c.late&&!c.lateOpen&&c.closedDay&&!c.unknown,'hours logic '+JSON.stringify(c));
 await p.evaluate(()=>{window.PP1718._test.setHours('closed');window.PP1718.tick()});
 assert(await visible(p,'#pp1718-night'),'night screen not shown when closed and empty');
 assert(/\d\d:\d\d/.test(await p.textContent('#pp1718-night-clock')),'clock missing');
 list=[liveOrder(1,'new')];await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(1500);
 assert(!(await visible(p,'#pp1718-night')),'new order did not wake the screen');
 list=[];await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(1500);
 await p.evaluate(()=>window.PP1718.tick());assert(await visible(p,'#pp1718-night'),'did not go dark again');
 await p.click('#pp1718-night');assert(!(await visible(p,'#pp1718-night')),'tap did not hide');
 assert(await p.evaluate(()=>window.PP1718.tick()===false),'came back right after tap');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v17.18 Ooteaeg hint: 6+ orders in work → orange + "Tõsta 30 min?", tap saves via the normal Ooteaeg',async()=>{
 const p=await page(browser);let list=[1,2,3,4,5].map(i=>liveOrder(i,'new'));let posted=null;
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:list,updated_at:Math.floor(Date.now()/1000)})}));
 await p.route('**/api/wait-time.php*',r=>{if(r.request().method()==='POST'){posted=JSON.parse(r.request().postData()||'{}');return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,minutes:Number(posted.minutes)})})}return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,minutes:posted?Number(posted.minutes):20})})});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2000);
 await p.waitForFunction(()=>!!window.PP1718,null,{timeout:8000});
 assert(await p.evaluate(()=>window.PP1718.waitTick())===0&&!(await visible(p,'#pp1718-wait-hint')),'hint with 5 orders');
 list.push(liveOrder(6,'active'));await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(1500);
 assert(await visible(p,'#pp1718-wait-hint'),'no hint with 6 orders');
 assert(/Tõsta 30 min/.test(await p.textContent('#pp1718-wait-yes')),'wrong suggestion');
 assert(await p.evaluate(()=>document.querySelector('.pp1718-wait-hot')!==null),'Ooteaeg box not orange');
 await p.click('#pp1718-wait-yes');await p.waitForTimeout(1200);
 assert(posted&&String(posted.minutes)==='30','Ooteaeg not saved through wait-time.php: '+JSON.stringify(posted));
 assert(!(await visible(p,'#pp1718-wait-hint')),'hint stays after raising');
 assert(await p.evaluate(()=>window.PP1718.suggestion(10,30)===40&&window.PP1718.suggestion(12,40)===0&&window.PP1718.suggestion(6,30)===0),'suggestion rules');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.4: Boonused QR reads a photo without BarcodeDetector (iPhone) — clean QR and a big phone photo',async()=>{
 const p=await page(browser);const ids=[];
 await p.addInitScript(()=>{delete window.BarcodeDetector});
 await p.route('**/api/bonus-v1843.php*',r=>{const d=r.request().postData()||'';if(/"customer"/.test(d)){ids.push(JSON.parse(d).id);return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:false,error:'test'})})}return r.continue()});
 await p.goto(url);await p.waitForTimeout(1200);
 assert(await p.evaluate(()=>!('BarcodeDetector' in window)),'BarcodeDetector not removed');
 const fx=require('path').join(__dirname,'fixtures');
 await p.setInputFiles('#pp1843b-fileinput',require('path').join(fx,'qr-customer.png'));await p.waitForTimeout(2500);
 await p.setInputFiles('#pp1843b-fileinput',require('path').join(fx,'qr-photo.jpg'));await p.waitForTimeout(3000);
 assert(ids.length===2&&ids.every(x=>x==='abc123XYZ'),'QR not read: '+JSON.stringify(ids)+' msg='+await p.textContent('#pp1843b-msg'));
 assert(!/pole selles brauseris/.test(await p.textContent('#pp1843b-msg')),'old "not supported" message');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.4: Valmis column keeps old ready cards when a new one arrives (no flash of old look)',async()=>{
 const p=await page(browser);let st='active';
 const ord=(i,s)=>Object.assign(liveOrder(i,s),{completed:s==='done'?now-600000-i*60000:0});
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[ord(1,'done'),ord(2,'done'),ord(3,st)],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3000);
 const n0=await p.evaluate(()=>{window.__keep=[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')];return window.__keep.length});
 assert(n0===2,'expected 2 ready cards, got '+n0);
 st='done';await p.evaluate(()=>document.dispatchEvent(new Event('pp:refresh-live')));await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const now=[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')];return {now:now.length,kept:window.__keep.filter(e=>now.includes(e)).length,emoji:now.some(c=>/🛍/.test((c.querySelector('.pp1730-type')||{}).textContent||''))}});
 assert(r.now===3,'new ready card missing: '+JSON.stringify(r));
 assert(r.kept===2,'old ready cards were rebuilt: '+JSON.stringify(r));
 assert(!r.emoji,'old 🛍 emoji still on a ready card');
 assert(await p.evaluate(()=>[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')].every(c=>c.querySelector('button.pp154-handover'))),'a ready card has no Üle antud (18.46.6)');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.99: Boonused easier — newest receipt picked itself, mode by balance, confirm in the button, next customer, switch only in OS, today line',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});
 await p.addInitScript(()=>{delete window.BarcodeDetector;navigator.mediaDevices.getUserMedia=async()=>{const c=document.createElement('canvas');c.width=640;c.height=480;return c.captureStream(5)}});
 let bal=7;const posts=[];
 await p.route('**/api/bonus-v1843.php*',r=>{const u=r.request().url(),d=r.request().postData()||'';const J=o=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(o)});
  if(/a=state/.test(u))return J({ok:true,enabled:true,connected:true});if(/a=today/.test(u))return J({ok:true,earn:3,slices:9,spend:0,pizzas:1});
  if(/a=invoices/.test(u))return J({ok:true,closed:[{number:'10',total:9,closed:'2026-12-14 20:00:00',rows:[],slices:1,earned:false},{number:'11',total:9,closed:'2026-12-14 21:00:00',rows:[],slices:2,earned:false},{number:'12',total:9,closed:'2026-12-14 21:30:00',rows:[],slices:2,earned:true}],open:[{number:'20',total:9,opened:'2026-12-14 21:31:00',rows:[],spent:false}]});
  if(/"customer"/.test(d))return J({ok:true,name:'Test',balance:bal,pizzas:Math.floor(bal/10),per_pizza:10});
  if(/"earn"|"spend"/.test(d)){posts.push(JSON.parse(d));return J({ok:true});}return J({ok:true});});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>{document.querySelectorAll('.page.active').forEach(x=>x.classList.remove('active'));document.getElementById('pp1775-bonus-page').classList.add('active')});
 await p.waitForTimeout(1500);
 assert(await visible(p,'#pp18464-camwrap'),'camera did not open by itself');
 assert(!(await visible(p,'#pp1843b-sw')),'kitchen switch is visible');
 assert(/Täna: 3 klienti · \+9 lõiku · 1 tasuta pitsa/.test(await p.textContent('#pp1899b-today')),'today line');
 await p.evaluate(()=>window.PP1843Bonus.open('abc123XYZ'));await p.waitForTimeout(1000);
 assert(!(await visible(p,'#pp18464-camwrap')),'camera stays open with a customer');
 let r=await p.evaluate(()=>({sel:document.querySelector('.pp1843b-inv.sel b')?.textContent,go:document.querySelector('.pp1843b-go').textContent,tab:document.querySelector('.pp1843b-tabs .on').textContent}));
 assert(r.sel==='#11'&&r.go==='Lisa 2 lõiku'&&/Lisa/.test(r.tab),'auto pick wrong: '+JSON.stringify(r));
 await p.click('.pp1843b-go');assert(!posts.length,'sent on the first tap');assert(/^Kinnita/.test(await p.textContent('.pp1843b-go')),'no confirm text');
 await p.click('.pp1843b-go');await p.waitForTimeout(800);
 assert(posts.length===1&&posts[0].action==='earn'&&posts[0].invoice==='11','earn not sent: '+JSON.stringify(posts));
 assert(!(await p.$('.pp1843b-inv.sel')),'something pre-picked right after the change');
 await p.waitForTimeout(3600);
 assert(!(await visible(p,'#pp1843b-customer'))&&await visible(p,'#pp18464-camwrap'),'did not go back to the camera');
 bal=23;await p.evaluate(()=>window.PP1843Bonus.open('abc123XYZ'));await p.waitForTimeout(1000);
 r=await p.evaluate(()=>({sel:document.querySelector('.pp1843b-inv.sel b')?.textContent,tab:document.querySelector('.pp1843b-tabs .on').textContent,free:document.querySelector('.pp1899b-free')?.textContent}));
 assert(r.sel==='#20'&&/Kasuta/.test(r.tab)&&/2 tasuta pitsat/.test(r.free||''),'spend mode wrong: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
// 21.0.38: weak Wi-Fi — an answer that is late, lost or never comes
await test('v21.0.38: Boonused — a late answer of the customer before never replaces the one scanned last; nothing can be pressed while a bonus is being sent',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});
 await p.addInitScript(()=>{delete window.BarcodeDetector;navigator.mediaDevices.getUserMedia=async()=>document.createElement('canvas').captureStream(5);});
 const posts=[];let slowEarn=null;
 await p.route('**/api/bonus-v1843.php*',async r=>{const u=r.request().url(),d=r.request().postData()||'';const J=o=>r.fulfill({json:o}).catch(()=>{});
  if(/a=state/.test(u))return J({ok:true,enabled:true,connected:true});if(/a=today/.test(u))return J({ok:true});
  if(/a=invoices/.test(u))return J({ok:true,closed:[{number:'11',total:9,closed:'2026-12-14 21:00:00',rows:[],slices:2,earned:false}],open:[]});
  if(/"customer"/.test(d)){const id=JSON.parse(d).id;if(id==='firstAAA')await new Promise(z=>setTimeout(z,1200));return J({ok:true,name:id==='firstAAA'?'Anna':'Boris',balance:3,pizzas:0,per_pizza:10});}
  if(/"earn"/.test(d)){posts.push(JSON.parse(d));await new Promise(z=>slowEarn=z);}return J({ok:true});});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>{document.querySelectorAll('.page.active').forEach(x=>x.classList.remove('active'));document.getElementById('pp1775-bonus-page').classList.add('active');});
 const name=()=>p.evaluate(()=>document.getElementById('pp1843b-customer').hidden?'':document.querySelector('.pp1843b-name').textContent);
 await p.evaluate(()=>{PP1843Bonus.open('firstAAA');PP1843Bonus.open('secondBBB');});
 await p.waitForTimeout(600);assert(await name()==='Boris','second customer not shown: '+await name());
 await p.waitForTimeout(1200);assert(await name()==='Boris','the late answer replaced the customer: '+await name());
 await p.click('.pp1843b-go');await p.click('.pp1843b-go');await p.waitForTimeout(200);
 assert(await p.evaluate(()=>document.querySelector('.pp1843b-x').disabled&&document.querySelector('.pp1843b-go').disabled),'buttons live while sending');
 await p.evaluate(()=>PP1843Bonus.open('firstAAA'));slowEarn();await p.waitForTimeout(700);
 assert(posts.length===1&&posts[0].id==='secondBBB','earn: '+JSON.stringify(posts));
 assert(await name()==='Boris'&&/lisatud kliendile Boris/.test(await p.textContent('#pp1843b-msg')),'message: '+await p.textContent('#pp1843b-msg'));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.38: a request that is never answered ends by itself; an Otsas and a refusal without an answer say so',async()=>{
 const p=await page(browser);let hang=false;
 await p.addInitScript(()=>{const t=setInterval(()=>{if(window.PP2138){PP2138.ms=PP2138.slow=1500;clearInterval(t);}},1);window.confirm=()=>true;});
 await p.route('**/api/wait-time.php*',r=>r.request().method()==='POST'&&hang?new Promise(()=>{}):r.continue());
 await p.route('**/api/site-control-v1884.php*',r=>r.request().method()==='POST'?r.abort():r.fulfill({json:{ok:true,pause_on:false,otsas_on:true,site:null,ours:{toppings:[],products:[]}}}));
 await p.route('**/api/products-v1839.php*',r=>r.fulfill({json:{ok:true,pizzeria_id:47,toppings:[],products:[{id:'13',name:'Pepsi 0,5l',kind:'drink'}],pizzas:[]}}));
 await p.route('**/official-status-gateway-v1768.php*',r=>r.abort());
 await p.goto(url);await p.waitForFunction(()=>window.PP1839?.siteIds instanceof Map&&window.PP1884?.state.otsasOn&&window.toggleProductV140?.pp1884);
 hang=true;await p.evaluate(()=>{const s=document.getElementById('pp114-wait-select');s.value='40';s.dispatchEvent(new Event('change',{bubbles:true}));});
 assert(await p.evaluate(()=>document.getElementById('pp114-wait-select').disabled),'not saving');
 await p.waitForFunction(()=>!document.getElementById('pp114-wait-select').disabled,null,{timeout:6000});
 const said=await p.evaluate(async()=>{const i=products.findIndex(x=>PP1839.siteIds.has(x.name)&&x.available);window.toggleProductV140(i);await new Promise(z=>setTimeout(z,400));return document.getElementById('toast').textContent;});
 assert(/kodulehelt ei tulnud vastust/.test(said),'Otsas: '+said);
 const no=await p.evaluate(async()=>{window.dispatchEvent(new CustomEvent('pp168:details-opened',{detail:{id:'live-'+'a'.repeat(24),number:'5',status:'new'}}));document.getElementById('pp1860-decline').showModal();document.getElementById('pp1860-why').value='x';document.getElementById('pp1860-go').click();await new Promise(z=>setTimeout(z,400));return document.getElementById('pp1860-msg').textContent;});
 assert(/Vastust ei tulnud/.test(no),'refusal: '+no);await p.ctx.close();
});
await test('v21.0.38: Taigna tellimine — the answer was lost, «Salvesta» again keeps one order; the same quantity later is a new one',async()=>{
 const p=await page(browser);p.on('dialog',d=>d.accept());let lose=true;
 await p.route('**/api/dough.php*',async r=>{if(r.request().method()!=='POST'||!lose)return r.continue();await r.fetch();lose=false;return r.abort();});
 await p.goto(BASE+'dough.php');await p.waitForTimeout(900);
 const plus=()=>p.evaluate(()=>[...document.querySelectorAll('.item:not(.disabled) button')].find(b=>b.textContent.trim()==='+1'&&/lmutatud/.test(b.closest('.item').textContent)).click());
 const count=()=>p.evaluate(async()=>(await (await fetch('api/dough.php')).json()).orders.length),msg=re=>p.waitForFunction(x=>new RegExp(x).test(document.getElementById('message').textContent),re,{timeout:6000});
 await plus();await p.click('#save');await msg('Vastust ei tulnud');
 await p.click('#save');await msg('✓ Tellimus salvestatud');assert(await count()===1,'orders: '+await count());
 await plus();await p.click('#save');await p.waitForTimeout(1200);assert(await count()===2,'a later order is lost: '+await count());await p.ctx.close();
});
await test('v18.46.5: Boonused on a phone — no sideways scroll with the camera open, no search field, handheld scanner still opens the customer, 10-box row',async()=>{
 const p=await page(browser,{viewport:{width:375,height:812}});
 await p.addInitScript(()=>{delete window.BarcodeDetector;navigator.mediaDevices.getUserMedia=async()=>{const c=document.createElement('canvas');c.width=1920;c.height=1080;return c.captureStream(5)}});
 await p.route('**/api/bonus-v1843.php*',r=>{const u=r.request().url(),d=r.request().postData()||'';const J=o=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(o)});
  if(/a=state/.test(u))return J({ok:true,enabled:false,connected:true});if(/a=invoices/.test(u))return J({ok:true,closed:[],open:[]});if(/customer/.test(d))return J({ok:true,name:'Test',balance:6,pizzas:0,per_pizza:10});return J({ok:true});});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>{document.querySelectorAll('.page.active').forEach(x=>x.classList.remove('active'));document.getElementById('pp1775-bonus-page').classList.add('active')});
 await p.evaluate(()=>document.getElementById('pp1843b-cam').click());await p.waitForTimeout(1200);
 assert(await visible(p,'#pp18464-camwrap'),'camera frame not shown');
 const w=await p.evaluate(()=>document.documentElement.scrollWidth);assert(w<=375,'page wider than the phone: '+w);
 await p.evaluate(()=>document.getElementById('pp1843b-cam').click());assert(!(await visible(p,'#pp18464-camwrap')),'camera frame stays after stop');
 assert(!(await visible(p,'#pp1843b-manual')),'manual search field is visible');
 await p.keyboard.type('pp-customer:abc',{delay:15});await p.keyboard.press('Enter');await p.waitForTimeout(1200);
 assert(await p.evaluate(()=>document.querySelectorAll('.pp19620-svg .pp19620-cut').length===10&&/×6/.test(document.querySelector('.pp19620-row').textContent)&&!!document.querySelector('.pp19620-svg image')),'bonus pizza wrong'); // 19.62: the 10-box row became the pizza
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Võta vastu sends the ticket to the kitchen computer when it is online, with no tablet settings',async()=>{
 const p=await page(browser);const enq=[];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.route('**/api/print-queue-v1822.php*',r=>{const rq=r.request();if(rq.method()==='POST'){const b=rq.postDataJSON()||{};if(b.action==='enqueue')enq.push(b);return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,station_seen_ago:2,waiting:1})});}
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,waiting:0,station_seen_ago:2,station:'Koogi arvuti'})});});
 await p.goto(url);await p.waitForTimeout(1200);
 assert(await p.evaluate(()=>!localStorage.getItem('pp1822-hub:'+(document.querySelector('meta[name="pp-location-id"]')?.content||'local'))),'test tablet already has the hub setting');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3000);
 await p.click('#ordersPage .ordercard button[data-kitchen-action]');await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(3000);
 assert(enq.length===1&&enq[0].kind==='auto','ticket not sent to the kitchen computer: '+JSON.stringify(enq.map(e=>e.kind)));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: OFFLINE example orders saved yesterday show fresh times (no HILJA +900 min); dough page has no sideways scroll',async()=>{
 const p=await page(browser);
 await p.addInitScript(()=>{if(sessionStorage.getItem('seeded'))return;sessionStorage.setItem('seeded','1');const old=Date.now()-20*3600000;
  localStorage.setItem('pp-demo-showcase-v1901',JSON.stringify([{id:'demo-201',number:'1',status:'new',customerName:'Mari',items:[['Margherita (small) — Põhi: thick',1]],amount:9,created:old,minutes:20,serving:'takeAway',payment:'card'},{id:'demo-202',number:'2',status:'active',customerName:'Jaan',items:[['Pepperoni (large) — Põhi: thick',1]],amount:12,created:old,minutes:20,serving:'takeAway',payment:'card'}]))});
 await p.goto(url);await p.waitForTimeout(1500);
 const txt=await p.evaluate(()=>[...document.querySelectorAll('#ordersPage .ordercard')].map(c=>c.textContent.replace(/\s+/g,' ')).join(' | '));
 assert(txt.length>0,'no example cards');
 assert(!/\+\s*\d{3,}\s*min/.test(txt),'example order still hundreds of minutes late: '+txt.slice(0,200));
 await p.goto(BASE+'dough.php');await p.waitForTimeout(1200);
 const w=await p.evaluate(()=>[document.documentElement.scrollWidth,document.documentElement.clientWidth]);
 assert(w[0]<=w[1],'dough page wider than the window: '+w.join('>'));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Taigna tellimine on a closed day (not Mon/Wed/Fri) hides Tooted and says when the next day is',async()=>{
 const p=await page(browser);
 await p.route('**/api/dough.php*',async r=>{if(r.request().method()!=='GET')return r.continue();const res=await r.fetch();const j=await res.json();j.order_day=false;return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(j)});});
 await p.goto(BASE+'dough.php');await p.waitForTimeout(1500);
 assert(await visible(p,'#pp18465-closed'),'no closed-day message');
 assert(/esmaspäeval|kolmapäeval|reedel/.test(await p.textContent('#pp18465-closed')),'next order day missing');
 assert(!(await visible(p,'#save')),'save button still visible on a closed day');
 assert(await p.evaluate(()=>{const h=document.querySelector('section.panel.history');return !!h&&!h.hidden&&!h.closest('[hidden]')}),'history panel hidden');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Süsteemi tervis turns the "Failide kaitse" note green when private_data is really closed',async()=>{
 const p=await page(browser,{tz:'Europe/Tallinn'});
 await p.route('**/api/system-health.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,read_only:true,checked_at:Math.floor(Date.now()/1000),checks:[{key:'runtime',state:'ok',message:'ok'},{key:'http_protection',state:'warn',message:'Apache .htaccess kaitse on kirjas'}]})}));
 await p.route('**/private_data/**',r=>r.fulfill({status:401,body:'no'}));
 await p.goto(BASE+'health-v1795.php');await p.waitForTimeout(1500);
 const r=await p.evaluate(()=>({warn:document.getElementById('warnCount')?.textContent,ok:document.getElementById('okCount')?.textContent,why:document.getElementById('pp1828-why')?.textContent||''}));
 assert(r.warn==='0'&&r.ok==='3','protection note not green: '+JSON.stringify(r));
 assert(!/Failide kaitse/.test(r.why),'top line still mentions Failide kaitse');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: sound bar — a tap always hides it; if sound stays blocked it does not come back in this tab',async()=>{
 const p=await page(browser);
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(1500);
 await p.evaluate(()=>{const real=window.PPSound;window.PPSound=Object.assign({},real,{diagnostics:()=>({supported:true,enabled:true,state:'suspended',tone:'peetri',volume:80}),unlock:()=>Promise.resolve(false)});});
 await p.waitForTimeout(2600);
 assert(await visible(p,'#pp174-sound'),'sound bar not shown while blocked');
 await p.click('#pp174-sound');await p.waitForTimeout(300);
 assert(!(await visible(p,'#pp174-sound')),'sound bar did not hide after the tap');
 await p.waitForTimeout(4500);
 assert(!(await visible(p,'#pp174-sound')),'sound bar came back after the tap');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.6: ready card in Klienti ootavad has Üle antud and it hands the order over',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(1500);
 
 await p.locator('#ordersPage .ordercard .pp1741-start').first().click();await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(800);
 await p.locator('#ordersPage .ordercard .pp1741-done').filter({visible:true}).first().click();await p.waitForTimeout(3000);
 const n=await p.evaluate(()=>document.querySelectorAll('#pp1711-pickup .pp1711-copy button.pp154-handover').length);
 const cards=await p.evaluate(()=>document.querySelectorAll('#pp1711-pickup .pp1711-copy').length);
 assert(cards>0&&n===cards,'Üle antud missing on ready cards: '+n+'/'+cards);
 await p.locator('#pp1711-pickup .pp1711-copy button.pp154-handover').first().click();await p.waitForTimeout(1500);
 // 18.58.1: a handed-over order stays in Valmis, grey, «ÜLE ANTUD · HH:MM», no buttons
 assert(await p.evaluate(n=>document.querySelectorAll('#pp1711-pickup .pp1711-copy:not([data-pp18581-handed])').length===n-1&&[...document.querySelectorAll('#pp1711-pickup .pp1711-copy[data-pp18581-handed] button.pp154-handover')].every(b=>!b.getClientRects().length),cards),'order not handed over');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Boonused on a phone — no sideways scroll with the camera open, no search field, handheld scanner still opens the customer, 10-box row',async()=>{
 const p=await page(browser,{viewport:{width:375,height:812}});
 await p.addInitScript(()=>{delete window.BarcodeDetector;navigator.mediaDevices.getUserMedia=async()=>{const c=document.createElement('canvas');c.width=1920;c.height=1080;return c.captureStream(5)}});
 await p.route('**/api/bonus-v1843.php*',r=>{const u=r.request().url(),d=r.request().postData()||'';const J=o=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(o)});
  if(/a=state/.test(u))return J({ok:true,enabled:false,connected:true});if(/a=invoices/.test(u))return J({ok:true,closed:[],open:[]});if(/customer/.test(d))return J({ok:true,name:'Test',balance:6,pizzas:0,per_pizza:10});return J({ok:true});});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>{document.querySelectorAll('.page.active').forEach(x=>x.classList.remove('active'));document.getElementById('pp1775-bonus-page').classList.add('active')});
 await p.evaluate(()=>document.getElementById('pp1843b-cam').click());await p.waitForTimeout(1200);
 assert(await visible(p,'#pp18464-camwrap'),'camera frame not shown');
 const w=await p.evaluate(()=>document.documentElement.scrollWidth);assert(w<=375,'page wider than the phone: '+w);
 await p.evaluate(()=>document.getElementById('pp1843b-cam').click());assert(!(await visible(p,'#pp18464-camwrap')),'camera frame stays after stop');
 assert(!(await visible(p,'#pp1843b-manual')),'manual search field is visible');
 await p.keyboard.type('pp-customer:abc',{delay:15});await p.keyboard.press('Enter');await p.waitForTimeout(1200);
 assert(await p.evaluate(()=>document.querySelectorAll('.pp19620-svg .pp19620-cut').length===10&&/×6/.test(document.querySelector('.pp19620-row').textContent)&&!!document.querySelector('.pp19620-svg image')),'bonus pizza wrong'); // 19.62: the 10-box row became the pizza
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Võta vastu sends the ticket to the kitchen computer when it is online, with no tablet settings',async()=>{
 const p=await page(browser);const enq=[];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.route('**/api/print-queue-v1822.php*',r=>{const rq=r.request();if(rq.method()==='POST'){const b=rq.postDataJSON()||{};if(b.action==='enqueue')enq.push(b);return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,station_seen_ago:2,waiting:1})});}
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,waiting:0,station_seen_ago:2,station:'Koogi arvuti'})});});
 await p.goto(url);await p.waitForTimeout(1200);
 assert(await p.evaluate(()=>!localStorage.getItem('pp1822-hub:'+(document.querySelector('meta[name="pp-location-id"]')?.content||'local'))),'test tablet already has the hub setting');
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3000);
 await p.click('#ordersPage .ordercard button[data-kitchen-action]');await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(3000);
 assert(enq.length===1&&enq[0].kind==='auto','ticket not sent to the kitchen computer: '+JSON.stringify(enq.map(e=>e.kind)));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: OFFLINE example orders saved yesterday show fresh times (no HILJA +900 min); dough page has no sideways scroll',async()=>{
 const p=await page(browser);
 await p.addInitScript(()=>{if(sessionStorage.getItem('seeded'))return;sessionStorage.setItem('seeded','1');const old=Date.now()-20*3600000;
  localStorage.setItem('pp-demo-showcase-v1901',JSON.stringify([{id:'demo-201',number:'1',status:'new',customerName:'Mari',items:[['Margherita (small) — Põhi: thick',1]],amount:9,created:old,minutes:20,serving:'takeAway',payment:'card'},{id:'demo-202',number:'2',status:'active',customerName:'Jaan',items:[['Pepperoni (large) — Põhi: thick',1]],amount:12,created:old,minutes:20,serving:'takeAway',payment:'card'}]))});
 await p.goto(url);await p.waitForTimeout(1500);
 const txt=await p.evaluate(()=>[...document.querySelectorAll('#ordersPage .ordercard')].map(c=>c.textContent.replace(/\s+/g,' ')).join(' | '));
 assert(txt.length>0,'no example cards');
 assert(!/\+\s*\d{3,}\s*min/.test(txt),'example order still hundreds of minutes late: '+txt.slice(0,200));
 await p.goto(BASE+'dough.php');await p.waitForTimeout(1200);
 const w=await p.evaluate(()=>[document.documentElement.scrollWidth,document.documentElement.clientWidth]);
 assert(w[0]<=w[1],'dough page wider than the window: '+w.join('>'));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Taigna tellimine on a closed day (not Mon/Wed/Fri) hides Tooted and says when the next day is',async()=>{
 const p=await page(browser);
 await p.route('**/api/dough.php*',async r=>{if(r.request().method()!=='GET')return r.continue();const res=await r.fetch();const j=await res.json();j.order_day=false;return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(j)});});
 await p.goto(BASE+'dough.php');await p.waitForTimeout(1500);
 assert(await visible(p,'#pp18465-closed'),'no closed-day message');
 assert(/esmaspäeval|kolmapäeval|reedel/.test(await p.textContent('#pp18465-closed')),'next order day missing');
 assert(!(await visible(p,'#save')),'save button still visible on a closed day');
 assert(await p.evaluate(()=>{const h=document.querySelector('section.panel.history');return !!h&&!h.hidden&&!h.closest('[hidden]')}),'history panel hidden');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.5: Süsteemi tervis turns the "Failide kaitse" note green when private_data is really closed',async()=>{
 const p=await page(browser,{tz:'Europe/Tallinn'});
 await p.route('**/api/system-health.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,read_only:true,checked_at:Math.floor(Date.now()/1000),checks:[{key:'runtime',state:'ok',message:'ok'},{key:'http_protection',state:'warn',message:'Apache .htaccess kaitse on kirjas'}]})}));
 await p.route('**/private_data/**',r=>r.fulfill({status:401,body:'no'}));
 await p.goto(BASE+'health-v1795.php');await p.waitForTimeout(1500);
 const r=await p.evaluate(()=>({warn:document.getElementById('warnCount')?.textContent,ok:document.getElementById('okCount')?.textContent,why:document.getElementById('pp1828-why')?.textContent||''}));
 assert(r.warn==='0'&&r.ok==='3','protection note not green: '+JSON.stringify(r));
 assert(!/Failide kaitse/.test(r.why),'top line still mentions Failide kaitse');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.46.7: phone — Alusta valmistamist is not cut, ready example time is not in the future',async()=>{
 const p=await page(browser,{viewport:{width:375,height:667}});
 await p.addInitScript(()=>{if(sessionStorage.getItem('seeded'))return;sessionStorage.setItem('seeded','1');const old=Date.now()-20*3600000;
  localStorage.setItem('pp-demo-showcase-v1901',JSON.stringify([{id:'demo-201',number:'1',status:'new',customerName:'Mari',items:[['Margherita (small) — Põhi: thick',1]],amount:9,created:Date.now()-60000,minutes:20,serving:'takeAway',payment:'card'},{id:'demo-203',number:'3',status:'done',customerName:'Liis',items:[['Pepperoni (large) — Põhi: thick',1]],amount:12,created:old,completed:old+21*60000,minutes:20,serving:'takeAway',payment:'online'}]))});
 await p.goto(url);await p.waitForTimeout(1500);
 const b=await p.evaluate(()=>{const e=[...document.querySelectorAll('#ordersPage .cardfoot .pp1741-start')].find(x=>x.getClientRects().length);return e?[e.scrollWidth,e.clientWidth,e.scrollHeight,e.clientHeight]:null});
 assert(b&&b[0]<=b[1]+1&&b[2]<=b[3]+1,'start button text cut: '+JSON.stringify(b));
 const at=await p.evaluate(()=>{const o=(typeof shownOrders==='function'?shownOrders():[]).find(x=>x.id==='demo-203');return o?Number(o.completed):0});
 assert(at>0&&at<=Date.now()-2*60000,'ready example time in the future: '+(at-Date.now()));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.47: grey printer bar shows only on a tablet that prints via the kitchen computer while it is silent, and goes away when it answers',async()=>{
 const p=await page(browser);let age=null,waiting=0;
 await p.route('**/api/print-queue-v1822.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,waiting,station_seen_ago:age,station:''})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(async()=>{await PP18470Printer.check();await PP18470Printer.check();});
 assert(!(await visible(p,'#pp18470-printer')),'bar shows on a tablet that does not use the kitchen computer');
 waiting=2;await p.evaluate(async()=>{await PP18470Printer.check();});
 assert(!(await visible(p,'#pp18470-printer')),'bar shows after one miss (should wait for two)');
 await p.evaluate(async()=>{await PP18470Printer.check();});
 assert(await visible(p,'#pp18470-printer'),'bar not shown with 2 tickets waiting and no kitchen computer');
 assert(/Ootel 2 tšekki/.test(await p.textContent('#pp18470-printer')),'waiting count missing');
 age=3;await p.evaluate(async()=>{await PP18470Printer.check();});
 assert(!(await visible(p,'#pp18470-printer')),'bar stays after the kitchen computer answered');
 waiting=0;age=null;await p.evaluate(()=>localStorage.setItem('pp1822-hub:'+document.querySelector('meta[name="pp-location-id"]').content,'1'));
 await p.evaluate(async()=>{await PP18470Printer.check();await PP18470Printer.check();});
 assert(await visible(p,'#pp18470-printer'),'bar not shown on a hub tablet when the kitchen computer is silent');
 await p.click('#drawer [data-page="settings"]',{force:true}).catch(()=>p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click()));await p.waitForTimeout(400);
 assert(!(await visible(p,'#pp18470-printer')),'bar shows outside the order board');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.47: Statistika day summary line and ticket; on a hub tablet it goes to the kitchen computer as kind "summary"',async()=>{
 const p=await page(browser);const enq=[];
 await p.route('**/api/kitchen-analytics.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,from:'2026-12-07',report:{orders:23,pizzas:31,amount_cents:41250,avg_check_cents:1793,prep_avg:13.6,late:1,with_deadline:20,service:{k:10,d:8,h:5}}})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="statistics"]').click());await p.waitForTimeout(1200);
 assert(await visible(p,'#pp18470-day'),'day summary card not visible');
 const line=await p.textContent('#pp18470-day-line');
 assert(/23 tellimust/.test(line)&&/412,50/.test(line)&&/14 min/.test(line)&&!/hilin|1 \/ 20/i.test(line),'summary line wrong (18.69: no lateness): '+line);
 const html=await p.evaluate(async()=>PP18470Day.html(await PP18470Day.load()));
 assert(/PÄEVA KOKKUVÕTE/.test(html)&&/412,50/.test(html)&&/Kohapeal/.test(html)&&!/Hiljaks|hilin/i.test(html),'ticket text wrong');
 await p.route('**/api/print-queue-v1822.php*',r=>{const rq=r.request();if(rq.method()==='POST'){enq.push(rq.postDataJSON());return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,job:'0123456789abcdef',station_seen_ago:2})});}return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,waiting:0,station_seen_ago:2})});});
 await p.evaluate(()=>localStorage.setItem('pp1822-hub:'+document.querySelector('meta[name="pp-location-id"]').content,'1'));
 await p.click('#pp18470-day-print');await p.waitForTimeout(800);
 assert(enq.length===1&&enq[0].kind==='summary'&&enq[0].details.id==='sum-20261207'&&enq[0].details.summary.orders===23,'summary not queued: '+JSON.stringify(enq));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.47: print queue accepts a day summary (numbers only) and the kitchen computer prints it with the summary ticket',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(1000);
 const r=await p.evaluate(async()=>{const csrf=document.querySelector('meta[name="pp-wait-csrf"]').content;
  const post=b=>fetch('api/print-queue-v1822.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(b)}).then(r=>r.json());
  const bad=await post({action:'enqueue',kind:'summary',details:{id:'live-0123',summary:{}}});
  const ok=await post({action:'enqueue',kind:'summary',details:{id:'sum-20261207',summary:{date:'2026-12-07',orders:'5',amount_cents:1000,customerPhone:'555',prep_avg:12.34}}});
  const next=await post({action:'next',station:'Test PC'});return {bad,ok,next};});
 assert(r.bad.error==='invalid_order','bad summary id accepted: '+JSON.stringify(r.bad));
 assert(r.ok.ok&&r.next.job&&r.next.job.kind==='summary','summary job not handed out: '+JSON.stringify(r.next));
 const s=r.next.job.details.summary;
 p.errors=p.errors.filter(e=>!/status of 422/.test(e)); // the refused bad id above
 assert(s.orders===5&&s.prep_avg===12.3&&!('customerPhone' in s)&&!('items' in r.next.job.details),'summary not cleaned: '+JSON.stringify(r.next.job.details));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.47: Kui midagi ei tööta page has 8 cards in ET/RU/EN, opens from Seaded, and Halduskeskus pages share one look',async()=>{
 const p=await page(browser);
 for(const [l,word] of [['et','Uusi tellimusi ei tule'],['ru','Новые заказы не приходят'],['en','New orders do not come']]){
  await p.goto(BASE+'abi.php?lang='+l);await p.waitForTimeout(300);
  assert(await p.locator('.steps>li').count()===8,'not 8 cards in '+l);
  assert((await p.textContent('#net h2')).includes(word),'wrong text in '+l);
 }
 await p.goto(BASE+'abi.php?lang=et');
 await p.goto(url);await p.waitForTimeout(1000);await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(500);
 assert(await visible(p,'#settingsPage .pp18470-help a[href="abi.php"]'),'Seaded has no "Kui midagi ei tööta" row');
 const look=[];
 for(const f of ['settings-pro-v1795.php','health-v1795.php','devices-v1795.php','analytics-pro-v1795.php?vana=1','site-sync-v1833.php','abi.php']){
  await p.goto(BASE+f);await p.waitForTimeout(300);
  look.push(await p.evaluate(()=>{const h=document.querySelector('main h1'),b=document.querySelector('header a');const hs=getComputedStyle(h);
   return [hs.fontSize,hs.fontWeight,Math.round(h.getBoundingClientRect().x),Math.round(b.getBoundingClientRect().x),Math.round(document.querySelector('body>header').getBoundingClientRect().height)].join(' ')}));
 }
 assert(new Set(look).size===1,'pages differ: '+look.join(' | '));
 p.errors=p.errors.filter(e=>!/status of 404/.test(e)); // Süsteemi tervis probes private_data/ on purpose
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.69: no lateness anywhere — an order 2 h past its time shows 00:00 / JÄÄNUD 0 min, no HILJA, no Hilinenud, no red late frame',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(2500);
 await p.evaluate(()=>{const t=Date.now();for(const o of orders)if(o.status==='new'||o.status==='active'){o.created=t-3*3600e3;o.deadline=t-2*3600e3;}
  try{localStorage.setItem(demoKey,JSON.stringify(orders))}catch(_){}renderOrders();window.dispatchEvent(new Event('pp145:orders'));});
 await p.waitForTimeout(3500);
 const r=await p.evaluate(()=>{const cards=[...document.querySelectorAll('#newOrders .ordercard,#activeOrders .ordercard')];
  const txt=[];const w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);let x;while(x=w.nextNode()){const el=x.parentElement;if(el&&el.getClientRects().length&&/hilin|hilja|\+\s*\d+\s*min/i.test(x.textContent))txt.push(x.textContent.trim().slice(0,60));}
  const o=orders.find(o=>o.status==='new'||o.status==='active');
  return {n:cards.length,late:cards.filter(c=>c.classList.contains('urgency-late')).length,txt,badge:document.getElementById('pp131-overdue').hidden,rem:o&&remaining(o)};});
 assert(r.n>0,'no example cards');
 assert(r.rem&&r.rem.late===false&&r.rem.text==='00:00','timer: '+JSON.stringify(r.rem));
 assert(r.late===0&&!r.txt.length&&r.badge,'lateness still shown: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.70: Valmis · üle antud — bigger card: each product on its own line with + / − / changes, KULLER, how paid, times',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(2000);
 const ok=await p.evaluate(async()=>{const t=Date.now(),iso=ms=>new Date(ms).toISOString();
  const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},
   body:JSON.stringify({key:'demo:demo-1870',handed_at:iso(t-60e3),order:{number:'261211-7',customerName:'Test Klient',amount:24.5,serving:'delivery',payment:'online',
    created_at:iso(t-40*60e3),ready_at:iso(t-10*60e3),items:[['Peetri Pepperone (large) — Põhi: thin; Ilma: sibul; Äär: cheese; Lisandid: 2x pepperoni, jalapeno',2],['Coca-Cola 0,5l',1]]}})});
  return (await r.json()).ok;});
 assert(ok,'could not save a handed-over order');
 await p.reload();await p.waitForTimeout(3000);
 // 19.78: the handed-over card is drawn by card() like the cards in work (same chips, rim in the size chip, drinks under JOOGID)
 const r=await p.evaluate(()=>{const c=document.querySelector('#pp1868-month .pp19780-handed');if(!c)return null;
  return {text:c.innerText.replace(/\s+/g,' '),items:c.querySelectorAll('.product-line:not(.pp1728-moved)').length,code:c.querySelector('.pp119-code b')?.textContent,
   plus:[...c.querySelectorAll('.pp177-mod.pp1728-plus:not(.pp1836-rim-moved)')].map(x=>x.textContent.trim()),minus:[...c.querySelectorAll('.pp177-mod.pp1728-minus')].map(x=>x.textContent.trim()),
   name:parseFloat(getComputedStyle(c.querySelector('.pp92-customer')).fontSize),visible:!!c.getClientRects().length};});
 assert(r,'no card in Valmis · üle antud');
 assert(r.items===1&&r.code==='SÕ','pizza line / code: '+JSON.stringify(r));
 assert(r.plus.join('|')==='2x pepperoni|jalapeno'&&r.minus.join('|')==='sibul','changes wrong: '+JSON.stringify(r));
 assert(/Test Klient/.test(r.text)&&/261211-7/.test(r.text)&&/KULLER/.test(r.text)&&/MAKSTUD/.test(r.text)&&/JUUSTUÄÄR/i.test(r.text)&&/JOOGID/.test(r.text)&&/Saabus \d\d:\d\d/.test(r.text)&&/ÜLE ANTUD \d\d:\d\d/i.test(r.text),'card text: '+r.text);
 assert(!/hilin|hilja/i.test(r.text),'lateness on the card: '+r.text);
 assert(r.name>=21,'name not big: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.22: toppings − / + without the round badge; Valmis · üle antud chips full width; «Pere Õ» fits',async()=>{
 const p=await page(browser);
 await p.goto(url);await p.waitForTimeout(2000);
 const ok=await p.evaluate(async()=>{const t=Date.now(),iso=ms=>new Date(ms).toISOString();
  const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},
   body:JSON.stringify({key:'demo:demo-19220',handed_at:iso(t-60e3),order:{number:'261211-9',customerName:'Test Klient',amount:30,serving:'takeAway',payment:'online',
    created_at:iso(t-40*60e3),ready_at:iso(t-10*60e3),items:[['Oma Pizza (large) — Põhi: thin; Ilma: sibul; Lisandid: paprika, hapukurk, šampinjonid, mozzarella juust',1],['Primavera Verde (family) — Põhi: thin',1]]}})});
  return (await r.json()).ok;});
 assert(ok,'could not save a handed-over order');
 await p.reload();await p.waitForTimeout(3000);
 const r=await p.evaluate(()=>{
  const chips=[...document.querySelectorAll('#ordersPage .ordercard .pp177-mod:is(.pp1728-plus,.pp1728-minus)')].filter(x=>x.getClientRects().length);
  const badge=chips.map(x=>{const b=getComputedStyle(x,'::before');return {c:b.content,bg:b.backgroundColor,r:b.borderTopLeftRadius};});
  const c=document.querySelector('#pp1868-month .pp19780-handed');const code=[...(c?.querySelectorAll('.pp119-code')||[])].find(x=>/Pere/.test(x.textContent));
  return {n:chips.length,badge,code:code?.querySelector('b')?.textContent,fits:code?code.scrollWidth<=code.clientWidth+1:null};});
 assert(r.n>0,'no topping chips on the cards');
 assert(r.badge.every(b=>/[+−]/.test(b.c)&&(b.bg==='rgba(0, 0, 0, 0)'||b.bg==='transparent')&&b.r==='0px'),'round badge is back: '+JSON.stringify(r.badge));
 assert(r.code==='Pere Õ'&&r.fits,'«Pere Õ» cut: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.26: cards — yellow SULARAHA chip, ready-card header (number + green phone under the name), gluten-free «S» + GLUTEENIVABA line, size chip only from 3 pizzas, note without title',async()=>{
 const p=await page(browser);
 const o1={...liveOrder(1,'new'),payment:'cash',note:'Uksekell ei tööta',items:[['Margherita (large) — Põhi: gluten free',1],['Vesi',1]]};
 const o3={...liveOrder(3,'active'),payment:'card',items:[['Margherita (large) — Põhi: thin',2],['Pepperoni (small) — Põhi: thick',1]]};
 const o4={...liveOrder(4,'done'),payment:'cash',customerName:'Valmis Klient',customerPhone:'+372 5555 0000',completed:Date.now()-60000};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1,o3,o4],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const cards=[...document.querySelectorAll('#ordersPage .ordercard')];
  const a=cards.find(c=>/Klient 1/.test(c.textContent)),b=cards.find(c=>/Klient 3/.test(c.textContent));
  const cash=a?.querySelector('.pp1728-pay-cash');const gf=a?.querySelector('.pp19250-gfcode');const note=a?.querySelector('.customer-note>strong');
  const vis=e=>!!e&&!!e.getClientRects().length;
  return {cashBg:cash?getComputedStyle(cash).backgroundColor:'',cashVis:vis(cash),gfB:gf?.querySelector('b')?.textContent,gfLine:vis(gf?.querySelector('.pp19250-gf')),
   sizesA:vis(a?.querySelector('.pp1830-sizes')),sizesB:vis(b?.querySelector('.pp1830-sizes')),sizesAInDom:!!a?.querySelector('.pp1830-sizes'),
   noteTitle:note?parseFloat(getComputedStyle(note).fontSize):-1,noteText:vis(a?.querySelector('.customer-note>p'))};});
 assert(r.cashVis&&r.cashBg==='rgb(255, 216, 77)','SULARAHA chip not yellow: '+JSON.stringify(r));
 assert(r.gfB==='S'&&r.gfLine,'gluten-free chip: '+JSON.stringify(r));
 assert(!r.sizesA&&r.sizesAInDom&&r.sizesB,'size chip 1–2 hidden / 3+ shown: '+JSON.stringify(r));
 assert(r.noteTitle===0&&r.noteText,'note title still shown: '+JSON.stringify(r));
 const h=await p.evaluate(async()=>{const c=[...document.querySelectorAll('#ordersPage .pp112-done-card')].find(x=>x.getClientRects().length&&/Valmis Klient/.test(x.textContent));if(!c)return null;
  const n=c.querySelector('.pp112-customer'),num=c.querySelector('.pp112-card-identity .pp1834-num');const nr=n.getBoundingClientRect(),mr=num.getBoundingClientRect();
  const icon=getComputedStyle(num,'::after');num.click();await new Promise(r=>setTimeout(r,200));
  return {below:mr.top>=nr.bottom-2,left:Math.abs(mr.left-nr.left)<=2,icon:icon.backgroundColor,nameIcon:getComputedStyle(n,'::after').content,shown:!c.querySelector('.pp1880-phone').hidden};});
 assert(h&&h.below&&h.left&&h.icon==='rgb(27, 122, 69)'&&(h.nameIcon==='none'||h.nameIcon==='normal')&&h.shown,'ready-card header: '+JSON.stringify(h));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.30: cards pack 2 — type stripe, note under the name, changed-pizza mark, one-line address, smaller paid sum, «Alusta» on the phone',async()=>{
 const p=await page(browser);
 const o1={...liveOrder(1,'new'),serving:'delivery',customerAddress:'Sõle 25-12, Tallinn, 10614 Harju maakond, Eesti Vabariik',payment:'cash',note:'Uksekell ei tööta',items:[['Peetri Pepperone (large) — Põhi: thin; Ilma: sibul; Lisandid: 2x pepperoni',1],['Margherita (small) — Põhi: thin',1]]};
 const o3={...liveOrder(3,'active'),payment:'online'};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1,o3],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const cards=[...document.querySelectorAll('#ordersPage .ordercard')];
  const a=cards.find(c=>/Klient 1/.test(c.textContent)),b=cards.find(c=>/Klient 3/.test(c.textContent));
  const note=a.querySelector('.customer-note'),first=a.querySelector('.product-line'),lines=[...a.querySelectorAll('.product-line')];
  const addr=a.querySelector('.pp1835-addr');
  return {stripeA:getComputedStyle(a,'::after').display,stripeB:getComputedStyle(b,'::after').display,
   noteFirst:note.getBoundingClientRect().top<first.getBoundingClientRect().top,
   marks:lines.map(l=>getComputedStyle(l).boxShadow.includes('233, 162, 59')),
   addrOne:addr?addr.scrollWidth<=addr.clientWidth+1&&addr.getBoundingClientRect().width>a.getBoundingClientRect().width*.8:null,
   paid:parseFloat(getComputedStyle(b.querySelector('.price')).fontSize),cash:parseFloat(getComputedStyle(a.querySelector('.price')).fontSize)};});
 // v19.62 owner «что это на карточках за полосы лишние?»: the type stripe is off (the status frame stays)
 assert(r.stripeA==='none'&&r.stripeB==='none','type stripe still drawn: '+JSON.stringify(r));
 assert(r.noteFirst,'note is not above the products: '+JSON.stringify(r));
 assert(r.marks[0]===false&&r.marks[1]===false,'changed-pizza mark must be gone (19.68 owner pack, 5): '+JSON.stringify(r));
 assert(r.addrOne===true,'v21.0.61: address cut or narrower than the card: '+JSON.stringify(r));
 assert(r.paid<r.cash&&r.paid<=20,'paid sum not smaller: '+JSON.stringify(r));
 await p.setViewportSize({width:430,height:900});await p.waitForTimeout(600);
 const btn=await p.evaluate(()=>{const b=[...document.querySelectorAll('#ordersPage .pp1741-start')].find(x=>x.getClientRects().length);return b?{after:getComputedStyle(b,'::after').content,label:b.getAttribute('aria-label')||'',h:b.getBoundingClientRect().height}:null;});
 assert(btn&&btn.after==='"Alusta"'&&/Alusta valmistamist/.test(btn.label),'phone start button: '+JSON.stringify(btn));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.65: Uue punkti seadistus — ticks on tap and by itself, Jätka bar on the kitchen screen, no JS errors',async()=>{
 const p=await page(browser);
 await p.goto(BASE+'seadistus.php?lang=en');await p.waitForTimeout(600);
 assert(await p.evaluate(()=>document.documentElement.lang==='en'&&document.querySelectorAll('section.step').length===4),'4 steps in EN');
 assert(/seadistus\.php/.test(await p.evaluate(()=>localStorage.getItem('pp1865-setup')||'')),'open setup not remembered');
 await p.click('[data-act="home"]');await p.waitForTimeout(700);
 assert(await p.evaluate(()=>document.querySelector('li[data-k="home"]').classList.contains('on')),'Lisasin did not tick');
 await p.click('[data-act="play"]');await p.waitForTimeout(300);
 assert(await visible(p,'li[data-k="sound"] .ask'),'Kuulsin not offered after the sound');
 await p.click('[data-act="sound"]');await p.waitForTimeout(700);
 assert(await p.evaluate(()=>document.querySelector('li[data-k="sound"]').classList.contains('on')),'Kuulsin did not tick');
 assert(await p.evaluate(()=>document.querySelector('[data-act="test"]').disabled),'test ticket possible without a printer');
 // the kitchen PC asks the queue → the printer step ticks by itself (poll every 5 s)
 await p.evaluate(()=>fetch('api/print-queue-v1822.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},body:JSON.stringify({action:'next',station:'PC'})}));
 await p.waitForTimeout(5800);
 assert(await p.evaluate(()=>document.getElementById('st2').classList.contains('ok')&&!document.querySelector('[data-act="test"]').disabled),'printer did not tick by itself');
 await p.goto(url);await p.waitForTimeout(1500);
 assert(await visible(p,'#pp1865-bar'),'Jätka bar missing while setup is open');
 assert(/seadistus\.php/.test(await p.getAttribute('#pp1865-bar a','href')),'Jätka link wrong');
 await p.click('#pp1865-bar button');
 assert(!(await visible(p,'#pp1865-bar')),'✕ did not hide the bar');
 await p.reload();await p.waitForTimeout(1500);
 assert(!(await visible(p,'#pp1865-bar')),'bar came back after ✕');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.73: a card gets its final look in the first painted frame after Võta vastu; nothing blinks or pulses',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForSelector('#newOrders [data-action="accept"]');await p.waitForTimeout(1500);
 assert(await p.evaluate(()=>!!window.PP1873),'settle-v1873 not loaded');
 const id=await p.locator('#newOrders [data-action="accept"]').first().getAttribute('data-id');
 await p.click('#newOrders [data-action="accept"]');
 // a plain rAF loop (asked for from inside its own callback = once per painted frame) records the card every frame
 await p.evaluate(id=>{window.__f=[];const tick=()=>{const c=document.querySelector('#activeOrders [data-order-id="'+id+'"]');if(c)window.__f.push(c.querySelectorAll('*').length+'|'+(c.querySelector('.pp1736-call')?1:0)+'|'+(c.querySelector('a.pp177-phone')&&getComputedStyle(c.querySelector('a.pp177-phone')).display!=='none'&&!c.querySelector('.pp1736-open')?'rawphone':''));if(window.__f.length<40)requestAnimationFrame(tick)};requestAnimationFrame(tick)},id);
 await p.click('#pp1737-sheet [data-min].on');await p.waitForTimeout(1500);
 const f=await p.evaluate(()=>window.__f);assert(f.length>5,'card never showed in Valmistamisel');
 const last=f[f.length-1];assert(f[0]===last,'card changed after its first frame: '+f.slice(0,8).join(' → ')+' … '+last);
 assert(/\|1\|/.test(f[0]),'first frame had no handset button');
 const anim=await p.evaluate(()=>{const o=[];const n=e=>e&&getComputedStyle(e).animationName;
  const live=document.getElementById('pp1722-live');if(live){live.dataset.state='bad';o.push(n(live.querySelector('i')))}
  const w=document.getElementById('pp1722-wait');w.classList.add('hot');o.push(n(w));
  const m=document.getElementById('pp172-mode');m.dataset.state='pending';o.push(n(m.querySelector('button[data-mode=live] i')));
  const s=document.getElementById('pp176-site');if(s){s.dataset.kind='danger';o.push(n(s))}
  return o.filter(x=>x&&x!=='none')});
 assert(!anim.length,'still animated: '+anim.join(', '));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.15: ready order waits in Valmistamisel under the cooking ones (was the Valmis block in 18.76); kebab roll is a line with a RULL chip like a pizza',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:900}});
 await p.addInitScript(()=>{if(sessionStorage.getItem('seeded'))return;sessionStorage.setItem('seeded','1');const t=Date.now();
  localStorage.setItem('pp-demo-showcase-v1901',JSON.stringify([
   {id:'demo-301',number:'261212-3',status:'active',customerName:'Mari',items:[['Margherita (large) — Põhi: thin',1],['Kebabirull veisega suur',1],['Coca-Cola 0.5L',1]],amount:29,created:t-5*60000,minutes:20,serving:'takeAway',payment:'online'},
   {id:'demo-303',number:'261212-4',status:'done',customerName:'Erik',items:[['Romana (large) — Põhi: thick',1],['Kebabirull veisega suur',1]],amount:20.19,created:t-20*60000,completed:t-4*60000,minutes:20,serving:'takeAway',payment:'online'}]))});
 await p.goto(url);await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const box=document.getElementById('pp1711-pickup');const work=document.getElementById('activeOrders')?.closest('.ordercol');
  const mari=[...document.querySelectorAll('#activeOrders .ordercard')].find(c=>/Mari/.test(c.textContent));
  const line=mari&&[...mari.querySelectorAll('.product-line')].find(l=>l.querySelector('.pp1876-code'));
  const copy=box&&[...box.querySelectorAll('.pp1711-copy')].find(c=>/Erik/.test(c.textContent)&&c.getClientRects().length);
  return {inValmis:!!box&&!!box.closest('#pp157-ready-section'),inWork:!!(work&&box&&work.contains(box)),badge:!!document.querySelector('.pp1868-ready-n'),copy:!!copy,
   handover:!!copy?.querySelector('button.pp154-handover'),chip:line?.querySelector('.pp1876-code')?.textContent||'',moved:line?.classList.contains('pp1728-moved'),
   lineVisible:!!line?.getClientRects().length,drinkMoved:!!mari?.querySelector('.pp1728-lisaks')&&/Coca/.test(mari.querySelector('.pp1728-lisaks').textContent),
   sizes:mari?.querySelector('.pp1830-sizes')?.textContent||'',copyChip:copy?.querySelector('.pp1876-code')?.textContent||''};});
 assert(r.inWork&&!r.inValmis,'ready card is not in the Valmistamisel column: '+JSON.stringify(r));
 assert(!r.badge,'«+ N valmis» badge still at Valmistamisel');
 assert(r.copy&&r.handover,'ready card without Üle antud: '+JSON.stringify(r));
 assert(/RULL/.test(r.chip)&&/SUUR/.test(r.chip)&&!r.moved&&r.lineVisible,'kebab roll is not a line with a RULL chip: '+JSON.stringify(r));
 assert(r.drinkMoved,'drink did not go to its own group: '+JSON.stringify(r));
 assert(/RULL/.test(r.sizes)&&!/pitsa/i.test(r.sizes),'header chip does not say RULL: '+r.sizes);
 assert(/RULL/.test(r.copyChip),'ready card has no RULL chip');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.16: two columns as before; a ready order waits in Valmistamisel, Üle antud moves it to the Valmis · üle antud block under the columns',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});
 await p.addInitScript(()=>{if(sessionStorage.getItem('seeded'))return;sessionStorage.setItem('seeded','1');const t=Date.now();
  localStorage.setItem('pp-demo-showcase-v1901',JSON.stringify([
   {id:'demo-501',number:'261217-1',status:'new',customerName:'Uus Klient',items:[['Margherita (large) — Põhi: thin',1]],amount:12,created:t-60000,minutes:20,serving:'takeAway',payment:'online'},
   {id:'demo-502',number:'261217-2',status:'active',customerName:'Teeb Klient',items:[['Hawaii (large) — Põhi: thin',1]],amount:13,created:t-5*60000,minutes:20,serving:'takeAway',payment:'online'},
   {id:'demo-503',number:'261217-3',status:'done',customerName:'Ootab Klient',items:[['Romana (large) — Põhi: thick',1]],amount:14,created:t-20*60000,completed:t-3*60000,minutes:20,serving:'takeAway',payment:'online'}]))});
 await p.goto(url);await p.waitForTimeout(2500);
 const geo=()=>p.evaluate(()=>{const cols=[...document.querySelector('#ordersPage .columns').children].filter(e=>e.getClientRects().length);
  const box=document.getElementById('pp1711-pickup');const month=document.getElementById('pp1868-month');
  return {n:cols.length,inWork:!!box&&!!box.closest('.pp1723-col-work')&&box.previousElementSibling?.id==='activeOrders',
   waiting:[...document.querySelectorAll('#pp1711-pickup .pp1711-copy:not([data-pp18581-handed])')].filter(c=>c.getClientRects().length).map(c=>/Ootab/.test(c.textContent)),
   below:!!month&&!!month.closest('#pp157-ready-section')&&!!month.getClientRects().length&&month.getBoundingClientRect().top>=cols[0].getBoundingClientRect().bottom-1,
   done:month?.innerText.replace(/\s+/g,' ')||''};});
 let g=await geo();
 assert(g.n===2,'not two columns: '+JSON.stringify(g));
 assert(g.inWork&&g.waiting.length===1&&g.waiting[0],'ready card does not wait in Valmistamisel: '+JSON.stringify(g));
 assert(g.below,'Valmis · üle antud is not the block under the columns: '+JSON.stringify(g));
 await p.locator('#pp1711-pickup .pp1711-copy button.pp154-handover').first().click();await p.waitForTimeout(1500);
 g=await geo();
 assert(!g.waiting.length&&/Ootab Klient/.test(g.done),'handed order did not move to Valmis · üle antud: '+JSON.stringify(g));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.76: order handed over in the Peetri panel (site status completed) is marked Üle antud here once, nothing goes back to the site',async()=>{
 const p=await page(browser);const posts=[];const gw=[];
 const done=(i,handed)=>({...liveOrder(i,'done'),completed:Date.now()-5*60000,siteHanded:handed});
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[done(5,true),done(6,false),liveOrder(1,'new')],updated_at:Math.floor(Date.now()/1000)})}));
 await p.route('**/api/pickup.php*',r=>{if(r.request().method()==='POST')posts.push(JSON.parse(r.request().postData()||'{}'));return r.continue();});
 await p.route('**/api/official-status-gateway-v1768.php*',r=>{gw.push(r.request().postData()||'');return r.continue();});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(9000);
 const k5='live:'+liveOrder(5,'done').id,k6='live:'+liveOrder(6,'done').id;
 const mine=posts.filter(b=>b.key===k5);
 assert(mine.length===1&&mine[0].source==='site'&&mine[0].action==='handed','site-handed order not marked once: '+JSON.stringify(posts));
 assert(!posts.some(b=>b.key===k6),'order still ready on the site was marked handed');
 assert(!gw.some(b=>/complete/.test(b)&&b.includes(liveOrder(5,'done').id)),'completed sent back to the site');
 const r=await p.evaluate(([a,b])=>{const c=[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')];const t=c.map(x=>[x.textContent,x.hasAttribute('data-pp18581-handed')]);
  return {h5:t.some(([s,h])=>/Klient 5/.test(s)&&h),w6:t.some(([s,h])=>/Klient 6/.test(s)&&!h)};},[k5,k6]);
 assert(r.h5&&r.w6,'cards not split into handed / waiting: '+JSON.stringify(r));
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(400);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.77: one icon style (no 📞 / ⏱ emoji), no MAKSA KOHAL, small payment chip, names break only between words; yesterday\'s ready order counts as handed',async()=>{
 const p=await page(browser,{viewport:{width:1024,height:768}});const posts=[];
 const y=Date.now()-26*3600000;
 const cash={...liveOrder(8,'done'),customerName:'Raili Riisenberg',customerPhone:'+372 5555 1234',payment:'cash',completed:Date.now()-30*60000};
 const old={...liveOrder(9,'done'),customerName:'Aleksandr',created:y,completed:y+20*60000,deadline:y+1200000};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[cash,old],updated_at:Math.floor(Date.now()/1000)})}));
 await p.route('**/api/pickup.php*',r=>{if(r.request().method()==='POST')posts.push(JSON.parse(r.request().postData()||'{}'));return r.continue();});
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(8000);
 assert(posts.some(b=>b.key==='live:'+old.id&&b.source==='old')&&!posts.some(b=>b.key==='live:'+cash.id),'yesterday\'s order not auto-handed (or today\'s was): '+JSON.stringify(posts));
 const r=await p.evaluate(()=>{const c=[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')].find(x=>/Riisenberg/.test(x.textContent));if(!c)return null;
  const n=c.querySelector('.pp112-customer');const after=getComputedStyle(n,'::after').content;const pay=[...c.querySelectorAll('.pp1728-pay,.pp1835-pay')].filter(x=>x.getClientRects().length);
  return {text:c.innerText,after,wrap:getComputedStyle(n).overflowWrap,wb:getComputedStyle(n).wordBreak,pay:pay.map(x=>[x.textContent,parseFloat(getComputedStyle(x).fontSize)])};});
 assert(r,'ready card missing');
 assert(!/📞|⏱|MAKSA KOHAL/.test(r.text+r.after),'emoji or MAKSA KOHAL still on the card: '+JSON.stringify(r));
 assert(r.wrap==='normal'&&r.wb==='normal','name can still break inside a word: '+JSON.stringify(r));
 // v19.25 owner 17.12 picked «Жёлтая плашка SULARAHA у суммы»: one SULARAHA chip, now big (still no MAKSA KOHAL text)
 assert(r.pay.length===1&&r.pay.every(([t,f])=>t.trim()==='SULARAHA'&&f>=13),'payment chip not one SULARAHA chip: '+JSON.stringify(r.pay));
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(400);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v18.78: pre-order card says «alusta HH:MM» once (the order\'s start time), no second «Alusta» guess',async()=>{
 const p=await page(browser);const t0=Date.now();
 const pre={...liveOrder(10,'active'),preorder:true,deadline:t0+5*3600000,startAt:t0+4*3600000,deadlineSource:'official',minutes:60,customerName:'Margo'};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[pre],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(4000);
 const r=await p.evaluate(()=>{const c=[...document.querySelectorAll('#ordersPage .ordercard')].find(x=>/Margo/.test(x.textContent));if(!c)return null;
  const d=c.querySelector('.pp1728-due');return {text:d?.innerText||'',n:((d?.innerText||'').match(/alusta/gi)||[]).length};});
 assert(r&&r.n===1,'expected one «alusta» on the pre-order card: '+JSON.stringify(r));
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(400);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.62: pre-orders open in «Uued» (no one-line fold), no type stripe inside the card frame',async()=>{
 const p=await page(browser,{viewport:{width:1067,height:700}});const t0=Date.now();
 const pre={...liveOrder(11,'new'),preorder:true,deadline:t0+3*3600000,startAt:t0+2.5*3600000,deadlineSource:'official',minutes:30,customerName:'Kairi'};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[pre],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(4000);
 const r=await p.evaluate(()=>{const c=[...document.querySelectorAll('#newOrders .ordercard')].find(x=>/Kairi/.test(x.textContent));if(!c)return null;
  const items=c.querySelector('.carditems'),btn=c.querySelector('.cardfoot');
  return {fold:c.classList.contains('pp1745-fold'),line:!!c.querySelector('.pp1745-foldline'),items:!!items&&items.getClientRects().length>0,foot:!!btn&&btn.getClientRects().length>0,stripe:getComputedStyle(c,'::after').display};});
 assert(r&&!r.fold&&!r.line&&r.items&&r.foot,'pre-order still folded: '+JSON.stringify(r));
 assert(r.stripe==='none','type stripe still drawn: '+JSON.stringify(r));
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"]').click());await p.waitForTimeout(400);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.10: a ticket waiting in the print queue shows «Tšekk ootab» on its card; «Prindi uuesti» re-queues the same job (no second ticket)',async()=>{
 const p=await page(browser);
 await p.addInitScript(()=>{try{localStorage.setItem('pp1822-hub:99','1')}catch(_){}});
 await p.goto(url);
 await p.waitForSelector('#activeOrders .ordercard[data-order-id] .pp1917-print');
 const card=p.locator('#activeOrders .ordercard[data-order-id]').first();const id=await card.getAttribute('data-order-id');
 const q=()=>p.evaluate(async()=>await (await fetch('api/print-queue-v1822.php')).json());
 await p.waitForFunction(()=>window.PPPrint169&&window.PPPrint169.__pp1822);
 await card.locator('.pp1917-print').click();
 for(let i=0;i<20&&(await q()).waiting!==1;i++)await p.waitForTimeout(250);
 assert((await q()).waiting===1,'ticket not queued');
 assert(!(await card.locator('.pp19100-wait').count()),'line shown before the ticket waited');
 await p.waitForTimeout(3500);await p.evaluate(()=>window.PP19100.load());
 await p.waitForSelector('#activeOrders .ordercard[data-order-id="'+id+'"] .pp19100-wait');
 const j1=await q();assert(j1.stuck.length===1&&j1.stuck[0].order===id&&!('customerName' in j1.stuck[0]),'stuck list: '+JSON.stringify(j1.stuck));
 const txt=await card.locator('.pp19100-wait').innerText();assert(/Tšekk ootab/.test(txt)&&/Prindi uuesti/.test(txt),'line text: '+txt);
 const anim=await card.locator('.pp19100-wait').evaluate(e=>getComputedStyle(e).animationName);assert(anim==='none','line animates: '+anim);
 await card.locator('.pp19100-again').click();
 await p.waitForFunction(id=>!document.querySelector('#activeOrders .ordercard[data-order-id="'+id+'"] .pp19100-wait'),id);
 const j2=await q();assert(j2.waiting===1&&j2.stuck.length===0,'again made a second job or did not reset: '+JSON.stringify(j2));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.39: Prindi with a lost answer is one ticket; a ticket nobody printed says «Tšekk printimata» and the tap sends a new one',async()=>{
 const p=await page(browser);const posts=[],claims=[];let lose=1,lost=[],agent=false;
 await p.addInitScript(()=>{try{localStorage.setItem('pp1822-hub:99','1')}catch(_){}});
 await p.route('**/api/print-log.php*',r=>{if(r.request().method()!=='POST')return r.fulfill({json:{ok:true,orders:[]}});const b=r.request().postDataJSON();claims.push(b);return r.fulfill({json:{ok:true,claimed:true,record:{order:b.order,number:b.number||'',count:b.action==='claim'?1:0,last_at:new Date().toISOString(),last_device:'T',prints:[]}}});});
 await p.route('**/api/print-queue-v1822.php*',r=>{const q=r.request();
  if(q.method()!=='POST')return r.fulfill({json:{ok:true,waiting:0,stuck:[],lost,station_seen_ago:2,agent_seen_ago:null}});
  const b=q.postDataJSON();posts.push(b);if(lose-->0)return r.abort('connectionreset');return r.fulfill({json:{ok:true,job:'0123456789abcdef',agent,station_seen_ago:2}});});
 await p.goto(url);await p.waitForSelector('#activeOrders .ordercard[data-order-id] .pp1917-print');
 await p.waitForFunction(()=>window.PPPrint169&&window.PPPrint169.__pp1822&&window.PPPrintMonitor);
 const card=p.locator('#activeOrders .ordercard[data-order-id]').first(),id=await card.getAttribute('data-order-id');
 await card.locator('.pp1917-print').click();await p.waitForTimeout(2600);
 assert(posts.length===2&&/^[a-f0-9]{16}$/.test(posts[0].key)&&posts[0].key===posts[1].key,'not the same ticket again: '+JSON.stringify(posts.map(x=>x.key)));
 assert(!claims.length,'the kitchen computer writes its own log: '+JSON.stringify(claims));
 lost=[{order:id,number:'1'}];await p.evaluate(()=>window.PP19100.load());
 const row=card.locator('.pp19100-wait');await row.waitFor();assert(/Tšekk printimata/.test(await row.innerText()),'text: '+await row.innerText());
 agent=true;lost=[];await row.locator('.pp19100-again').click();await p.waitForTimeout(700);
 assert(posts.length===3&&posts[2].action==='enqueue'&&posts[2].kind==='manual'&&posts[2].details.id===id&&posts[2].key!==posts[0].key,'no new ticket: '+JSON.stringify(posts[2]));
 assert(!(await row.count()),'line stays');
 assert(claims.length===1&&claims[0].action==='claim'&&claims[0].order===id,'agent ticket not in the log: '+JSON.stringify(claims));
 await card.locator('.pp1917-print').click();await p.waitForSelector('#pp1714-print-dialog[open]');await p.click('#pp1714-pd-yes');await p.waitForTimeout(600);
 assert(posts.length===4&&posts[3].kind==='copy'&&/KOOPIA/.test(posts[3].html),'second ticket is not a copy');
 const live='live-'+'d'.repeat(24);lose=2;await p.evaluate(d=>window.PP1822.send({id:d,number:'9',items:[['Vesi',1]]},'auto'),live);await p.waitForTimeout(300);
 assert(claims.some(x=>x.action==='outcome'&&x.order===live&&x.outcome==='failed'),'a ticket that did not go is still «printed»: '+JSON.stringify(claims));
 p.errors=p.errors.filter(e=>!/ERR_CONNECTION_RESET/.test(e));assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.39: customer page: a hanging answer does not stop it, a passed time is not shown, a cancelled order says so',async()=>{
 const p=await page(browser,{viewport:{width:390,height:844}});let mode='hang',n=0;
 await p.clock.install();
 await p.route('**/api/track-status.php*',r=>{n++;if(mode==='hang')return;return r.fulfill({json:{ok:true,status:mode==='x'?'cancelled':'active',fresh:true,number:'5',brand:'peetri',rated:0,ready_at:new Date(Date.now()+(mode==='past'?-3600000:36000000)).toISOString(),place:{name:'Kose',address:'Kose 1',phone:'5551234'}}});});
 await p.goto(BASE+'t.php?t=65.ABCDEFGHJKLM&l=et');await p.waitForTimeout(300);assert(n===1,'no request');
 mode='past';await p.clock.runFor(31000);await p.waitForTimeout(300);assert(n>=2,'the page stopped after a hanging answer');
 let t=await p.innerText('#t29');assert(/Valmistame/.test(t)&&!/Valmib umbes/.test(t),'passed time shown: '+t);
 mode='ok';await p.clock.runFor(16000);await p.waitForTimeout(300);t=await p.innerText('#t29');assert(/Valmib .*umbes kell/.test(t),'time missing: '+t);
 mode='x';await p.clock.runFor(16000);await p.waitForTimeout(300);t=await p.innerText('#t29');assert(/tühistatud/.test(t)&&!/Valmistamisel/.test(t)&&await p.isVisible('#t29-tel'),'cancelled: '+t);
 await p.ctx.close();
});
await test('v19.24: Ooteaeg window shows «Pitseeria kodulehel» as a state only — no switch, nothing is sent',async()=>{
 const p=await page(browser);let posts=0;
 await p.route('**/api/site-control-v1884.php*',r=>{if(r.request().method()!=='GET'){posts++;return r.fulfill({status:403,contentType:'application/json',body:'{"ok":false,"error":"owner_only"}'});}
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pause_on:true,otsas_on:false,site:{closed:true,delivery:true},ours:{toppings:[],products:[]},now:Math.floor(Date.now()/1000)})});});
 await p.goto(url);
 await p.waitForFunction(()=>window.PP1884&&window.PP1884.state.site&&window.PP1884.state.site.closed===true);
 await p.waitForSelector('#pp1884-chip');
 assert(!(await p.evaluate(()=>'toggleOpen' in window.PP1884)),'toggleOpen still exported');
 await p.locator('#pp1884-chip').click();
 await p.waitForSelector('#pp1884-pop .pp1884-state');
 assert(!(await p.locator('#pp1884-pop [data-pp1884="open"]').count()),'switch still shown');
 const txt=await p.locator('#pp1884-pop .pp1884-state').innerText();assert(/KINNI/.test(txt)&&/Robinsoni OS/.test(txt),'state text: '+txt);
 assert(await p.locator('#pp1884-pop .pp1884-state').evaluate(e=>e.classList.contains('off')),'closed state not marked');
 await p.locator('#pp1884-pop .pp1884-state').click();await p.waitForTimeout(300);
 assert(posts===0,'a tap sent something: '+posts);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.29: «✓ SMS» under VALMIS on ready cards that got the SMS, «SMS ei läinud» on a failed one, nothing when SMS is off',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});let on=true;
 const ord=(i,s)=>Object.assign(liveOrder(i,s),{completed:s==='done'?now-600000-i*60000:0});
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[ord(1,'done'),ord(2,'done'),ord(5,'done'),ord(3,'active')],updated_at:Math.floor(Date.now()/1000)})}));
 const id=i=>'live-'+i.toString(16).padStart(24,'0');
 await p.route('**/api/notify-state-v1929.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(on?{ok:true,on:true,ready:{[id(1)]:'sent',[id(2)]:'fail'}}:{ok:true,on:false})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
 await p.waitForFunction(()=>document.querySelectorAll('#pp1711-pickup .pp1711-copy .pp1929-sms').length===2,null,{timeout:10000});
 const r=await p.evaluate(()=>[...document.querySelectorAll('#pp1711-pickup .pp1711-copy')].map(c=>({id:c.dataset.pp1711Id,t:(c.querySelector('.pp1929-sms')||{}).textContent||'',
   inTop:!!c.querySelector('.pp112-completed .pp1929-sms'),anim:c.querySelector('.pp1929-sms')?getComputedStyle(c.querySelector('.pp1929-sms')).animationName:'none',vis:c.querySelector('.pp1929-sms')?c.querySelector('.pp1929-sms').getClientRects().length>0:false})));
 const by=Object.fromEntries(r.map(x=>[x.id,x]));
 assert(by[id(1)].t==='✓ SMS'&&by[id(1)].inTop&&by[id(1)].vis,'sent mark: '+JSON.stringify(by[id(1)]));
 assert(by[id(2)].t==='SMS ei läinud','fail mark: '+JSON.stringify(by[id(2)]));
 assert(by[id(5)].t==='','mark on an order without SMS: '+JSON.stringify(by[id(5)]));
 assert(r.every(x=>x.anim==='none'),'mark animates');
 on=false;await p.evaluate(()=>{document.dispatchEvent(new Event('visibilitychange'))});await p.waitForTimeout(21500);
 assert(!(await p.locator('#pp1711-pickup .pp1929-sms').count()),'marks stay after SMS was switched off');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.35: switched-off products seen — «Kodulehel otsas» on top of Tooted and open, red «N otsas» on Tooted in the menu, «Ainult tahvlis · klient saab tellida» only where the site still sells it',async()=>{
 const p=await page(browser,{viewport:{width:1180,height:820}});
 await p.route('**/api/site-status.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,read_only:true,stale:false,checked_at:Math.floor(Date.now()/1000),wait_time_minutes:20,temporarily_closed:false,today_hours:'10:00–22:00',
  missing_toppings:[{id:7,name:'Jalapeño'},{id:8,name:'Ananass'}],missing_products:[{id:11,name:'Fanta 0,5l'}]})}));
 await p.route('**/api/products-v1839.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pizzeria_id:47,
  toppings:[{id:'7',name:'Jalapeño',kind:'topping',missing:true,ours:true},{id:'9',name:'Oliivid',kind:'topping',missing:false,ours:false},{id:'10',name:'Peekon',kind:'topping',missing:false,ours:false},{id:'12',name:'Sibul',kind:'topping',missing:false,ours:false}],
  products:[{id:'13',name:'Pepsi 0,5l',kind:'drink',missing:false,ours:false}],pizzas:[],missing:{toppings:2,products:1}})}));
 await p.goto(url);
 await p.waitForFunction(()=>window.PP1839&&window.PP1839.siteIds instanceof Map&&window.PP19350);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="products"]').click());
 await p.waitForFunction(()=>document.querySelectorAll('#pp176-missing .pp176-chip').length===3,null,{timeout:10000});
 await p.waitForTimeout(1700);
 const box=await p.evaluate(()=>{const b=document.getElementById('pp176-missing');const ch=b.querySelector('.pp176-chips');
  return {first:document.getElementById('productsPage').firstElementChild===b,open:b.classList.contains('pp1739-open'),chips:!!ch&&ch.getClientRects().length>0,
   anim:getComputedStyle(b).animationName,head:getComputedStyle(b.querySelector('.pp176-missing-head strong')).color};});
 assert(box.first,'«Kodulehel otsas» not on top of Tooted');
 assert(box.open&&box.chips,'«Kodulehel otsas» not open: '+JSON.stringify(box));
 assert(box.anim==='none','box animates');
 assert(box.head==='rgb(179, 38, 30)','title not red: '+box.head);
 // mark one pizza (the site has no switch for one pizza), one topping the site took off, one topping only on this tablet
 await p.evaluate(()=>{for(const x of products){if(x.category==='Pitsad'&&x.available){x.available=false;break;}}
  for(const x of products){if(x.name==='Jalapeño'||x.name==='Oliivid')x.available=false;}saveProducts();renderAux();});
 await p.waitForTimeout(2300);
 const menu=await p.evaluate(()=>(document.querySelector('#drawer [data-page="products"] .pp19350-n')||{}).textContent||'');
 assert(menu==='3 otsas','menu count: '+menu);
 const lab=async(cat,name)=>{await p.evaluate(c=>{productCategory=c;renderAux();},cat);await p.waitForTimeout(300);
  return p.evaluate(n=>{const c=[...document.querySelectorAll('#productList .pp140-card')].find(c=>(c.querySelector('h4')||{}).textContent===n||!n&&c.classList.contains('is-out'));
   const e=c&&c.querySelector('.pp19350-local');return c?(e&&e.getClientRects().length>0?e.textContent:''):'NO CARD';},name);};
 assert((await lab('Pitsad',''))==='Ainult tahvlis · klient saab tellida','pizza tile label missing');
 assert((await lab('Lisandid','Oliivid'))==='Ainult tahvlis · klient saab tellida','tablet-only topping label missing');
 assert((await lab('Lisandid','Jalapeño'))==='','label on a topping the site took off');
 assert((await lab('Lisandid','Peekon'))==='','label on an available topping');
 // folding is remembered on the device
 await p.locator('#pp176-missing .pp176-missing-head').click();await p.waitForTimeout(200);
 assert(!(await p.evaluate(()=>document.getElementById('pp176-missing').classList.contains('pp1739-open'))),'tap did not fold');
 await p.reload();await p.waitForFunction(()=>window.PP19350);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="products"]').click());
 await p.waitForFunction(()=>document.querySelectorAll('#pp176-missing .pp176-chip').length===3,null,{timeout:10000});await p.waitForTimeout(1700);
 assert(!(await p.evaluate(()=>document.getElementById('pp176-missing').classList.contains('pp1739-open'))),'fold not remembered');
 // back to everything available: no menu count, no labels
 await p.evaluate(()=>{for(const x of products)x.available=true;saveProducts();renderAux();});await p.waitForTimeout(2300);
 assert(!(await p.locator('#drawer .pp19350-n').count())&&!(await p.locator('.pp19350-local').count()),'marks stay when nothing is Otsas');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v20.98.0: an Otsas pizza says how it leaves the site: the topping and the pizzas that go with it; Juust is never offered; nothing is sent',async()=>{
 for(const vp of [{width:1180,height:820},{width:390,height:844}]){
 const p=await page(browser,{viewport:vp});let posts=0,otsas=true,salaami=false;
 await p.route('**/api/site-control-v1884.php*',r=>{if(r.request().method()==='POST')posts++;return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pause_on:false,otsas_on:otsas,site:null,ours:{toppings:[],products:[]}})});});
 await p.route('**/api/products-v1839.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pizzeria_id:47,
  toppings:[{id:'29',name:'Juust',kind:'topping'},{id:'34',name:'Salaami',kind:'topping',missing:salaami,ours:salaami},{id:'39',name:'Oliivid',kind:'topping'},{id:'23',name:'Ananass',kind:'topping'}],
  products:[{id:'13',name:'Pepsi 0,5l',kind:'drink'}],pizzas:[]})}));
 const J=[29,'Juust'],S=[34,'Salaami'],O=[39,'Oliivid'],A=[23,'Ananass'];
 await p.route('**/api/pitsa-otsas-v209800.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,at:Math.floor(Date.now()/1000),pizzas:[
  {n:'Margherita',t:[J]},{n:'Americana',t:[J,A,S,O]},{n:'Macho Pizza',t:[J,S,O]},{n:'Mafioso',t:[J,O]},{n:'Cananas',t:[J,A]},{n:'Topolino',t:[J,A]},{n:'Romana',t:[J,A]},{n:'Al Tonno',t:[J,A]},{n:'Frutti Di Mare',t:[J,A]},{n:'Vegetariana',t:[J,A]}]})}));
 await p.goto(url);
 await p.waitForFunction(()=>window.PP1839&&window.PP1839.siteIds instanceof Map&&window.PP209800&&window.PP1884.state.otsasOn);
 await p.evaluate(()=>{document.querySelector('#drawer [data-page="products"]').click();productCategory='Pitsad';renderAux();});
 const card=n=>p.locator('#productList .pp140-card').filter({has:p.locator('h4',{hasText:new RegExp('^'+n+'$')})});
 await card('Americana').click();await p.waitForTimeout(100);
 assert(/OTSAS · ainult tahvlis$/.test(await card('Americana').locator('.pp1723-hint').textContent()),'first tap does not say «ainult tahvlis»');
 await card('Americana').click();
 await p.evaluate(()=>{products.find(x=>x.name==='Margherita').available=false;products.find(x=>x.name==='Laste eine').available=false;saveProducts();renderAux();});
 await card('Americana').locator('.pp209800-how').waitFor();
 assert(await p.locator('.pp209800-how').count()===2,'buttons: '+await p.locator('.pp209800-how').count());
 assert(/menüüs seda pole/.test(await card('Laste eine').locator('.pp19350-local').textContent()),'a pizza not on the menu');
 const hb=await card('Americana').locator('.pp209800-how').boundingBox();assert(hb.height>=44,'touch height '+hb.height);
 await card('Americana').locator('.pp209800-how').click();
 const rows=await p.locator('#pp209800 li div').allInnerTexts();
 assert(rows.length===2&&/^Salaami\s+Kaovad ka: Macho Pizza$/.test(rows[0])&&/^Oliivid\s+Kaovad ka: Macho Pizza, Mafioso$/.test(rows[1]),'ways: '+JSON.stringify(rows));
 assert(!(await card('Americana').evaluate(c=>c.classList.contains('is-available')||c.classList.contains('pp1723-armed'))),'the button touched the tile');
 const o=await p.evaluate(()=>{const x=document.querySelector('.pp209800-panel').getBoundingClientRect();return x.left>=0&&x.right<=innerWidth&&x.bottom<=innerHeight&&document.documentElement.scrollWidth<=innerWidth;});assert(o,'window does not fit '+vp.width);
 if(process.env.SHOT)await p.screenshot({path:process.env.SHOT+'/aken-'+vp.width+'.png'});
 await p.locator('#pp209800 [data-pp209800="Salaami"]').click();
 await p.waitForFunction(()=>document.querySelector('.pp209800-here h4')?.textContent==='Salaami'&&document.getElementById('pp209800').hidden);
 assert(await p.evaluate(()=>productCategory==='Lisandid'&&products.find(x=>x.name==='Salaami').available),'«Näita» must only show the topping');
 assert(posts===0,'something was sent to the site');
 await p.evaluate(()=>{productCategory='Pitsad';renderAux();});
 await card('Margherita').locator('.pp209800-how').click();
 assert(!(await p.locator('#pp209800 li').count())&&/ära võtta ei saa/.test(await p.locator('#pp209800').innerText()),'Margherita must not offer Juust');
 if(process.env.SHOT)await p.screenshot({path:process.env.SHOT+'/margherita-'+vp.width+'.png'});
 await p.keyboard.press('Escape');assert(await p.locator('#pp209800').isHidden(),'Escape');
 if(process.env.SHOT)await p.screenshot({path:process.env.SHOT+'/tooted-'+vp.width+'.png'});
 // our kitchen switched Salaami off → the tile says the pizza is gone, no button
 await p.evaluate(()=>{window.PP1839.siteIds.get('Salaami').missing=true;});
 await p.waitForFunction(()=>[...document.querySelectorAll('.pp19350-local')].some(e=>e.textContent==='Kodulehelt läinud: Salaami on otsas'),null,{timeout:6000});
 await p.waitForFunction(()=>document.querySelectorAll('.pp209800-how').length===1,null,{timeout:6000});
 // the switch `otsas` is off: no advice about the site
 await p.evaluate(()=>{window.PP1884.state.otsasOn=false;});await p.waitForFunction(()=>!document.querySelector('.pp209800-how'),null,{timeout:6000});
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v19.36: Tooted «Otsas» reaches the other device of the pizzeria; «Ei müü» from Robinsoni OS is not in Tooted',async()=>{
 const mk=async()=>{const p=await page(browser,{viewport:{width:1180,height:820}});
  await p.route('**/api/products-v1839.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pizzeria_id:47,sync:false,
   toppings:[{id:'9',name:'Oliivid',kind:'topping'},{id:'10',name:'Peekon',kind:'topping',notsold:true},{id:'12',name:'Sibul',kind:'topping'},{id:'14',name:'Ananass',kind:'topping'}],
   products:[{id:'13',name:'Pepsi 0,5l',kind:'drink'},{id:'15',name:'Fanta 0,5l',kind:'drink',notsold:true}],pizzas:[]})}));
  await p.goto(url);await p.waitForFunction(()=>window.PP1839&&window.PP1839.siteIds instanceof Map&&window.PP19360);return p;};
 const a=await mk();const b=await mk();
 const names=p=>p.evaluate(()=>products.map(x=>x.name));
 const na=await names(a);
 assert(!na.includes('Peekon')&&!na.includes('Fanta 0,5l')&&na.includes('Oliivid')&&na.includes('Pepsi 0,5l'),'«Ei müü» still in Tooted: '+na.join(', '));
 await a.evaluate(()=>{document.querySelector('#drawer [data-page="products"]').click();});
 await a.evaluate(()=>{productCategory='Lisandid';renderAux();});await a.waitForTimeout(300);
 const tile=a.locator('#productList .pp140-card',{hasText:'Oliivid'});
 await tile.click();await a.waitForTimeout(200);await tile.click();
 await a.waitForFunction(()=>products.find(x=>x.name==='Oliivid').available===false);
 await a.waitForTimeout(2500);
 await b.evaluate(()=>window.PP19360.sync());
 await b.waitForFunction(()=>products.find(x=>x.name==='Oliivid').available===false,null,{timeout:8000});
 // and back from the other device
 await b.evaluate(()=>{const p=products.find(x=>x.name==='Oliivid');p.available=true;saveProducts();});
 await b.evaluate(()=>window.PP19360.sync());await b.waitForTimeout(500);
 await a.evaluate(()=>window.PP19360.sync());
 await a.waitForFunction(()=>products.find(x=>x.name==='Oliivid').available===true,null,{timeout:8000});
 assert(!a.errors.length&&!b.errors.length,[...a.errors,...b.errors].join(' | '));await a.ctx.close();await b.ctx.close();
});
await test('v19.45: «Pildista» pizza photo is cut to a square (max 1200), a lesson photo keeps its shape',async()=>{
 const p=await browser.newPage();await p.goto(BASE+'assets/os-photo-v19450.js');
 await p.setContent('<meta charset="utf-8"><form id="a"><input type="hidden" name="action" value="rc-photo"><label><span>Pildista</span><input type="file" name="photo" data-pp19360-snap></label></form>'
  +'<form id="b"><input type="hidden" name="action" value="fr-photo"><label><span>Pildista</span><input type="file" name="photo" data-pp19360-snap></label></form>');
 await p.addScriptTag({url:BASE+'assets/os-photo-v19450.js'});
 const run=id=>p.evaluate(id=>new Promise(res=>{const f=document.getElementById(id),inp=f.querySelector('input[type=file]');
  f.submit=()=>{const x=inp.files[0];const im=new Image();const r=new FileReader();r.onload=()=>{im.onload=()=>res([im.naturalWidth,im.naturalHeight,x.type,f.querySelector('span').textContent]);im.src=r.result;};r.readAsDataURL(x);};
  const c=document.createElement('canvas');c.width=3000;c.height=2000;const g=c.getContext('2d');g.fillStyle='#844';g.fillRect(0,0,3000,2000);g.fillStyle='#ddd';g.fillRect(1000,500,1000,1000);
  c.toBlob(b=>{const dt=new DataTransfer();dt.items.add(new File([b],'big.png',{type:'image/png'}));inp.files=dt.files;inp.dispatchEvent(new Event('change',{bubbles:true}));},'image/png');}),id);
 const a=await run('a');assert(a[0]===1200&&a[1]===1200&&a[2]==='image/jpeg'&&a[3].startsWith('Salvestan'),'pizza: '+a.join(','));
 const b=await run('b');assert(b[0]===1400&&b[1]===933,'lesson: '+b.join(','));
 await p.close();
});
await test('v19.48: logo on the side pages (Halduskeskus, juhend, Köögi kontroll, Abi), loaded, logo and header inside the phone width',async()=>{
 const p=await browser.newPage({viewport:{width:390,height:800}});
 for(const [page,sel] of [['settings-pro-v1795.php','header .pp19480-brand img.pp19480-logo'],['analytics-pro-v1795.php?vana=1','header .pp19480-brand img.pp19480-logo'],['devices-v1795.php','header.pp19480-head img.pp19480-logo'],['health-v1795.php','header.pp19480-head img.pp19480-logo'],['juhend.php','.top img.pp19480-juhend'],['abi.php','header img.pp19480-abi']]){
  await p.goto(BASE+page);await p.waitForLoadState('load');
  const r=await p.evaluate(s=>{const i=document.querySelector(s);const h=i&&i.closest('header');return i?{ok:i.complete&&i.naturalWidth>0,w:Math.max(i.getBoundingClientRect().right,h?h.scrollWidth:0),alt:i.alt}:null},sel);
  assert(r&&r.ok,page+': logo missing or not loaded');assert(r.alt==='Peetri Pizza',page+': alt '+(r&&r.alt));assert(r.w<=390,page+': logo/header wider than the phone '+r.w);
 }
 await p.close();
});
await test('v19.53: Kaebused tab hidden on the phone (it lives in «Veel»), shown on the tablet; buttons keep their colour',async()=>{
 const p=await browser.newPage();await p.goto(BASE+'assets/os-kaebused-v19530.css');
 await p.setContent('<meta charset="utf-8"><body class="os93"><header class="band"><nav class="tabs"><a class="tab-punktid">Täna</a><a class="tab-kaebused">Kaebused <b class="n47">2</b></a></nav></header>'
  +'<form class="send47"><button type="submit">Saada vastus</button></form></body>');
 await p.addStyleTag({url:BASE+'assets/os-kaebused-v19530.css'});
 await p.setViewportSize({width:390,height:800});
 const ph=await p.evaluate(()=>getComputedStyle(document.querySelector('.tab-kaebused')).display);
 await p.setViewportSize({width:1024,height:768});
 const tb=await p.evaluate(()=>[getComputedStyle(document.querySelector('.tab-kaebused')).display,getComputedStyle(document.querySelector('.send47 button')).backgroundColor,getComputedStyle(document.querySelector('.n47')).backgroundColor]);
 assert(ph==='none'&&tb[0]!=='none'&&tb[1]==='rgb(30, 138, 85)'&&tb[2]!=='rgba(0, 0, 0, 0)','phone '+ph+' tablet '+tb.join(','));
 await p.close();
});
await test('v19.54: size chip hidden over three 1× lines, shown from 4; phone 360 px — Boonused star does not touch the Ooteaeg «−»',async()=>{
 const p=await page(browser);
 const o5={...liveOrder(5,'new'),items:[['Margherita (small) — Põhi: thick',1],['Pepperoni (large) — Põhi: thin',1],['Mafioso (large) — Põhi: thick',1]]};
 const o6={...liveOrder(6,'new'),items:[['Margherita (small) — Põhi: thick',1],['Pepperoni (large) — Põhi: thin',1],['Mafioso (small) — Põhi: thick',1],['Peetri (small) — Põhi: thick',1]]};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o5,o6],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const r=await p.evaluate(()=>{const cards=[...document.querySelectorAll('#ordersPage .ordercard')];const vis=e=>!!e&&!!e.getClientRects().length;
  const a=cards.find(c=>/Klient 5/.test(c.textContent)),b=cards.find(c=>/Klient 6/.test(c.textContent));
  return {a:vis(a?.querySelector('.pp1830-sizes')),aDom:!!a?.querySelector('.pp1830-sizes'),b:vis(b?.querySelector('.pp1830-sizes'))};});
 assert(!r.a&&r.aDom&&r.b,'size chip three 1× hidden / 4 shown: '+JSON.stringify(r));
 await p.setViewportSize({width:360,height:780});await p.waitForTimeout(600);
 const g=await p.evaluate(()=>{const s=document.getElementById('pp19240-bonus'),m=document.getElementById('pp1754-wminus');if(!s||!m||!s.getClientRects().length)return null;
  return {star:s.getBoundingClientRect().right,minus:m.getBoundingClientRect().left,sw:document.documentElement.scrollWidth};});
 assert(g&&g.star<=g.minus&&g.sw<=360,'360 px header: '+JSON.stringify(g));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.56: kitchen even and finger-sized — tap a pizza = made (survives a redraw), action row sticks, Seaded edge, Tooted MÜÜB, dough +5 inside',async()=>{
 const p=await page(browser,{viewport:{width:1180,height:640}});
 await p.goto(BASE+'dashboard.php?__pp_test_reset=1');await p.goto(BASE+'dashboard.php');await p.waitForTimeout(3000);
 const act='#ordersPage .ordercard.pp118-active';
 assert(await p.locator(act).count()>0,'no card in Valmistamisel');
 const line=p.locator(act+' .carditems .product-line:not(.pp1728-moved)').first();
 await line.click();await p.waitForTimeout(300);
 assert(await line.evaluate(e=>e.classList.contains('pp1956-done')),'tap did not mark the pizza');
 const lab=await p.evaluate(a=>document.querySelector(a+' .carditems').getAttribute('data-pp1956')||'',act);
 assert(/^✓ 1\/\d+ valmis$/.test(lab),'counter: '+lab);
 await p.evaluate(()=>{renderOrders();window.dispatchEvent(new Event('pp145:orders'))});await p.waitForTimeout(400);
 assert(await p.evaluate(a=>!!document.querySelector(a+' .pp1956-done'),act),'mark lost after redraw');
 await p.locator(act+' .carditems .product-line.pp1956-done').first().click();await p.waitForTimeout(300);
 assert(await p.evaluate(a=>!document.querySelector(a+' .pp1956-done')&&!document.querySelector(a+' .carditems[data-pp1956]'),act),'second tap did not unmark');
 // the action row of a long card stays on screen (21.0.9: cards are lower, so the screen is made lower too)
 await p.setViewportSize({width:1180,height:520});await p.waitForTimeout(500);
 const foot=await p.evaluate(()=>{const f=document.querySelector('#ordersPage .ordercard .cardfoot');return {pos:getComputedStyle(f).position,ov:getComputedStyle(f.closest('.ordercard')).overflowY}});
 assert(foot.pos==='sticky'&&foot.ov==='clip','action row not sticky: '+JSON.stringify(foot));
 // Seaded: tabs panel as wide as the blocks above it
 await p.evaluate(()=>{const a=document.querySelector('#drawer [data-page=settings]');a&&a.click()});await p.waitForTimeout(800);
 const ed=await p.evaluate(()=>{const g=document.querySelector('#settingsPage .pp1834-guide').getBoundingClientRect(),t=document.querySelector('#settingsPage>.panel.pp1721').getBoundingClientRect();return Math.abs(g.right-t.right)});
 assert(ed<=1,'Seaded right edge off by '+ed);
 await p.evaluate(()=>{const a=document.querySelector('#drawer [data-page=products]');a&&a.click()});await p.waitForTimeout(800);
 const m=await p.evaluate(()=>{const c=document.querySelector('#productList .pp140-card.is-available .pp140-card-details');return c?getComputedStyle(c,'::after').content:''});
 assert(!/MÜÜB/.test(m),'v21.0.61: Tooted says «MÜÜB» on every tile again: '+m);
 // dough: every control inside its tile at a narrow width
 await p.goto(BASE+'dough.php?embed=1');await p.waitForTimeout(1200);
 const out=await p.evaluate(()=>[...document.querySelectorAll('#items .item')].filter(it=>{const r=it.getBoundingClientRect();return [...it.querySelectorAll('.controls button')].some(b=>{const q=b.getBoundingClientRect();return q.right>r.right+0.5||q.height<56})}).map(it=>it.querySelector('.itemname').firstChild.textContent));
 assert(!out.length,'dough controls outside the tile or small: '+out.join(', '));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.61: Taigna tellimine and Boonused in the main-screen style — tiles are cards (radius 22), no card in a card, buttons from 56 px, nothing wider than the phone',async()=>{
 for(const vp of [{width:1180,height:700},{width:390,height:800}]){
  const p=await page(browser,{viewport:vp});
  await p.goto(BASE+'dough.php?embed=1');await p.waitForTimeout(1200);
  const d=await p.evaluate(()=>{const it=document.querySelector('#items .item'),pn=document.querySelector('main.wrap>section.panel:not(.history)');
   const small=[...document.querySelectorAll('#items .controls button,#save')].filter(b=>b.getBoundingClientRect().height<56).length;
   return {r:getComputedStyle(it).borderRadius,panelBg:getComputedStyle(pn).backgroundColor,small,w:document.documentElement.scrollWidth,css:!!document.querySelector('link[href*="dough-v1961.css"]')}});
  assert(d.css,'dough 19.61 css not linked');assert(d.r==='22px','tile radius '+d.r);assert(d.panelBg==='rgba(0, 0, 0, 0)','card in a card: '+d.panelBg);
  assert(!d.small,vp.width+': '+d.small+' dough buttons under 56 px');assert(d.w<=vp.width,vp.width+': dough wider than the screen '+d.w);
  await p.goto(BASE+'dashboard.php');await p.waitForTimeout(2500);
  await p.evaluate(()=>{const a=document.getElementById('pp1775-bonus-menu');a&&a.click()});await p.waitForTimeout(1200);
  const b=await p.evaluate(()=>{const pn=document.querySelector('#pp1775-bonus-page.page>.panel');
   const small=[...document.querySelectorAll('#pp1775-bonus-page .pp1843b-scan>button,#pp1775-bonus-page #pp1843b-login:not([hidden]) button')].filter(x=>x.offsetParent&&x.getBoundingClientRect().height<56).length;
   return {bg:getComputedStyle(pn).backgroundColor,small,w:document.documentElement.scrollWidth,cam:getComputedStyle(document.getElementById('pp1843b-cam')).backgroundColor}});
  assert(b.bg==='rgba(0, 0, 0, 0)','Boonused card in a card: '+b.bg);assert(!b.small,vp.width+': Boonused buttons under 56 px');
  assert(b.cam==='rgb(24, 112, 74)','scan button not like Valmis: '+b.cam);assert(b.w<=vp.width,vp.width+': Boonused wider than the screen '+b.w);
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v19.57: Halduskeskus — three tiles in one row on the tablet, «Kodulehel otsas» hidden when empty, nothing wider than the phone',async()=>{
 const p=await browser.newPage({viewport:{width:1067,height:700}});await p.goto(BASE+'settings-pro-v1795.php');await p.waitForLoadState('load');
 const r=await p.evaluate(()=>{const c=[...document.querySelectorAll('.pp1890-cards > a.card')].filter(x=>getComputedStyle(x).display!=='none');
  return {n:c.length,tops:[...new Set(c.map(x=>Math.round(x.getBoundingClientRect().top)))].length,intro:!!document.querySelector('main p.intro'),css:!!document.querySelector('link[href*="admin-million-v19570.css"]')}});
 assert(r.css,'19.57 css not linked');assert(r.n===3&&r.tops===1,'tiles not in one row: '+JSON.stringify(r));assert(!r.intro,'intro text still there');
 await p.setViewportSize({width:390,height:800});await p.reload();await p.waitForLoadState('load');
 const w=await p.evaluate(()=>document.documentElement.scrollWidth);assert(w<=390,'wider than the phone: '+w);
 await p.close();
});
await test('v19.99: one back button on the side pages — white pill, arrow, 44 px, nothing wider than the phone; not on the kitchen screen',async()=>{
 const p=await browser.newPage({viewport:{width:390,height:800}});
 for(const u of ['settings-pro-v1795','health-v1795','devices-v1795','analytics-pro-v1795','site-sync-v1833','abi','check','juhend','dough']){
  await p.goto(BASE+u+'.php?vana=1');
  const r=await p.evaluate(()=>{const a=document.querySelector('a.bk99');if(!a)return null;const q=a.getBoundingClientRect();return {t:a.innerText.trim(),h:q.height,r:q.right,bg:getComputedStyle(a).backgroundColor,svg:!!a.querySelector('i svg path'),w:document.documentElement.scrollWidth};});
  assert(r&&/^(Tellimused|Halduskeskus|Tagasi)$/.test(r.t)&&r.h>=44&&r.r<=390&&r.svg&&r.bg==='rgb(255, 255, 255)'&&r.w<=390,u+' '+JSON.stringify(r));
 }
 await p.goto(BASE+'dashboard.php');assert(await p.locator('.bk99').count()===0,'bk99 on the kitchen screen');
 await p.close();
});
await test('v19.59: Robinsoni OS header in one line — fits 360 px, 44 px taps, sticks on the phone; Tainas/Kaebused/Frantsiis row; Frantsiis one line',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}});await p.goto(BASE+'assets/os-head-v19590.css');
 await p.setContent('<meta charset="utf-8"><body class="os93 hd59"><header class="band"><div class="in"><div class="h58"><span class="h58-logo"><img alt="" width="40" height="40"></span>'
  +'<div class="h58-t"><h1>Pitseeriad</h1><p><b class="os94-live h58-st" id="os94-live" data-st="12/12 lahti"><i></i><span>12/12 lahti</span><em> · 10:11</em></b></p></div>'
  +'<a class="h58-eur" id="h58-eur"><b>12,5 k€</b><small>täna</small></a><a class="h58-ico h58-bell" id="h58-bell"><svg viewBox="0 0 24 24"></svg><b>3</b></a>'
  +'<form><button class="lock h58-ico"><svg viewBox="0 0 24 24"></svg></button></form></div><nav class="h59-q"><a class="q59-tainas" aria-current="page"><svg viewBox="0 0 24 24"></svg><span>Tainas</span></a><a class="q59-kaebused"><svg viewBox="0 0 24 24"></svg><span>Kaebused <b class="n47">12</b></span></a><a class="q59-frantsiis"><svg viewBox="0 0 24 24"></svg><span>Frantsiis</span></a></nav></div></header><main><section class="fr280"><header class="fr280-hero fr580"><img class="fr280-logo" alt=""><div><h2>Frantsiis</h2><p>Standardid, retseptid, koolitus ja lepingud.</p></div></header></section><div style="height:2000px"></div></main></body>');
 await p.addStyleTag({url:BASE+'assets/os-head-v19590.css'});
 for(const w of [360,390,1024]){await p.setViewportSize({width:w,height:740});
  const r=await p.evaluate(()=>{const h=document.querySelector('.h58').getBoundingClientRect();
   return {w:document.documentElement.scrollWidth,right:h.right,q:getComputedStyle(document.querySelector('.h59-q')).display,small:[...document.querySelectorAll('.h58 a,.h58 button'+(innerWidth<=720?',.h59-q a':''))].filter(e=>e.getBoundingClientRect().height<44).length,
    pos:getComputedStyle(document.querySelector('.band')).position,em:getComputedStyle(document.querySelector('.h58-st em')).display,h2:document.querySelector('.fr580 h2').getBoundingClientRect().width}});
  assert(r.w<=w&&r.right<=w,w+': wider than the screen '+JSON.stringify(r));assert(!r.small,w+': tap under 44 px');
  assert(r.h2<=1,'Frantsiis heading still visible');
  if(w<=720)assert(r.pos==='sticky',w+': header not sticky');else assert(r.pos!=='sticky',w+': sticky on the computer');
  if(w<=400)assert(r.em==='none',w+': time should hide');
  assert((w<=720)===(r.q!=='none'),w+': Tainas/Kaebused/Frantsiis row on the phone only');}
 await p.close();
});
await test('v19.74: Robinsoni OS in order — Täna row = name + problem + money (no medal, no bars, no Peetri logo), Tervis lines in a row, Kaebused filters segmented, nothing wider than the phone',async()=>{
 const p=await browser.newPage({viewport:{width:390,height:740}});await p.goto(BASE+'assets/os-tidy-v19740.css');
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 hd59 org67 v-punktid"><main class="in"><div class="points">'
  +'<article class="point r02 ok b-peetri"><a class="go22"></a><span class="rk02"><b>1</b></span><div class="nm"><img class="bl95" src="../assets/brand-peetri-v1895.png" width="20" height="20"><div><div class="n13"><h3>Kolde <span class="lw13">Selver</span></h3></div></div></div><svg class="sp02" width="70" height="30"></svg><ul class="f90l"><li class="bad"><b>Printer ei vasta</b></li></ul><div class="today t13"><b>540 €</b></div></article>'
  +'</div><ul class="tv74"><li class="warn"><i></i><b>Printer</b><span>Ei vasta</span></li></ul><nav class="f47"><a aria-current="page">Lahti <b>1</b></a><a>Kõik <b>3</b></a></nav></main>');
 for(const f of ['os-base-a-v19650.css','os-base-b-v19650.css','os-kaebused-v19530.css','os-million-v19570.css','os-org-v19670.css','os-design-v19730.css','os-tidy-v19740.css'])await p.addStyleTag({url:BASE+'assets/'+f});
 for(const w of [390,1440]){await p.setViewportSize({width:w,height:740});
  const r=await p.evaluate(()=>{const v=s=>{const e=document.querySelector(s);return e&&e.getClientRects().length>0};
   const nm=document.querySelector('.point .nm').getBoundingClientRect(),mo=document.querySelector('.point .today').getBoundingClientRect();
   return {w:document.documentElement.scrollWidth,rk:v('.rk02'),sp:v('.sp02'),logo:v('img.bl95'),f90:v('.f90l'),side:mo.left>=nm.right-1,
    dot:getComputedStyle(document.querySelector('.tv74 li.warn i')).backgroundColor,seg:getComputedStyle(document.querySelector('.f47 a[aria-current]')).backgroundColor}});
  assert(r.w<=w,w+': wider than the screen '+r.w);assert(!r.rk&&!r.sp&&!r.logo,w+': medal/bars/logo still shown '+JSON.stringify(r));
  assert(r.f90&&r.side,w+': problem or money misplaced '+JSON.stringify(r));
  assert(r.dot==='rgb(183, 121, 31)'&&r.seg==='rgb(255, 255, 255)',w+': Tervis dot / filter look '+JSON.stringify(r));}
 await p.close();
});
await test('v19.79: Kaebused — dot, name and Näidis on one line, «Möödas» beside the date, filter full width, thin border, nothing wider than the phone',async()=>{
 const p=await browser.newPage({viewport:{width:390,height:740}});await p.goto(BASE+'assets/os-kaebused-v19790.css');
 const row=(st,late,nm)=>'<li class="st-'+st+(late?' late':'')+'"><a><span class="w47l"><b class="n79"><i class="dot79"></i><span class="nm79">'+nm+'</span><em class="d47">Näidis</em></b><small>Pitsad tulid külmana, karp märg</small><small class="m47"><span class="p47">Töös</span> · Kolde Selver · Külm toit · <span class="ph79"><svg class="i79" viewBox="0 0 24 24"></svg>1</span></small></span><span class="t47"><small>T 15.12 08:19</small><small class="l47">'+(late?'<svg class="i79" viewBox="0 0 24 24"></svg>Möödas':'2 tööpäeva')+'</small></span></a></li>';
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 hd59 org67 v-kaebused"><main class="in"><section class="kb47sum"><h1>Kaebused</h1><p><b>3</b> lahti · <span class="w47">3 möödas</span><span class="sla47">Vastus 3 tööpäeva jooksul</span></p><p class="tools47"><a class="set79"><svg class="i79" viewBox="0 0 24 24"></svg><span>Seaded</span></a></p></section>'
  +'<nav class="f47"><a aria-current="page">Lahti <b>3</b></a><a>Vastatud <b>0</b></a><a>Suletud <b>0</b></a><a>Kõik <b>3</b></a></nav><ul class="kb47l">'+row('toos',1,'Ольга')+row('uus',0,'Christopher-Alexander Väga-Pikk-Nimi')+'</ul></main>');
 for(const f of ['os-base-a-v19650.css','os-base-b-v19650.css','os-kaebused-v19530.css','os-million-v19570.css','os-org-v19670.css','os-design-v19730.css','os-tidy-v19740.css','os-phone-v19750.css','os-kaebused-v19790.css'])await p.addStyleTag({url:BASE+'assets/'+f});
 for(const w of [360,390,1440]){await p.setViewportSize({width:w,height:740});
  const r=await p.evaluate(()=>{const R=e=>e.getBoundingClientRect();const li=document.querySelectorAll('.kb47l li a');const out=[];
   for(const a of li){const n=R(a.querySelector('.nm79')),d=R(a.querySelector('.d47')),dot=R(a.querySelector('.dot79')),t=R(a.querySelector('.t47 small')),l=R(a.querySelector('.l47')),m=a.querySelector('.m47');
    out.push({oneLine:Math.abs((n.top+n.bottom)/2-(d.top+d.bottom)/2)<4&&Math.abs((dot.top+dot.bottom)/2-(n.top+n.bottom)/2)<4,lateBeside:Math.abs(l.right-t.right)<2&&l.top>=t.bottom-1,
     metaOne:m.scrollHeight<=Math.ceil(parseFloat(getComputedStyle(m).lineHeight)||20)+2,left:getComputedStyle(a).borderLeftWidth,right:R(a).right})}
   const f=R(document.querySelector('.f47')),ul=R(document.querySelector('.kb47l'));
   return {w:document.documentElement.scrollWidth,rows:out,fw:Math.abs(f.width-ul.width)<2,gear:R(document.querySelector('.set79')).height,late:getComputedStyle(document.querySelector('li.late .l47')).color}});
  assert(r.w<=w,w+': wider than the screen '+r.w);assert(r.fw,w+': filter not as wide as the list');assert(r.gear>=44,w+': gear under 44 px');
  assert(r.late==='rgb(138, 90, 11)',w+': «Möödas» not amber '+r.late);
  for(const x of r.rows){assert(x.oneLine,w+': dot / name / Näidis not on one line '+JSON.stringify(x));assert(x.lateBeside,w+': deadline not under the date '+JSON.stringify(x));
   assert(x.metaOne,w+': grey line wraps');assert(x.left==='1px',w+': thick stripe back '+x.left);assert(x.right<=w,w+': row wider than the screen');}}
 await p.close();
});
await test('v19.67: Robinsoni OS menu of five — sub-tabs 44 px, one row on the phone, Tervis line in a Pitseeriad row, nothing wider than the screen',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}});await p.goto(BASE+'assets/os-org-v19670.css');
 const ico='<svg viewBox="0 0 24 24"></svg>';
 await p.setContent('<meta charset="utf-8"><body class="os93 hd59 org67 v-kohad"><header class="band"><div class="in"><nav class="tabs tabs67">'
  +['punktid|Täna','aruanne|Aruanne','tooted|Menüü','kampaaniad|Reklaam','kohad|Pitseeriad'].map(x=>{const [k,l]=x.split('|');return '<a class="t67 t67-'+k+'"'+(k==='kohad'?' aria-current="page"':'')+'>'+ico+'<span>'+l+'</span></a>'}).join('')
  +'</nav></div></header><main class="in"><nav class="sub67" data-five95>'+['Tooted','Retseptid','Kampaaniad','Hinnad'].map((x,i)=>'<a'+(i?'':' aria-current="page"')+'>'+ico+'<span>'+x+'</span></a>').join('')+'</nav>'
  +'<div class="k93grid r21"><details class="k93 k70 ok"><summary><h2>Kolde Selver</h2><ul class="hl67"><li class="ok"><i></i>Tahvel</li><li class="off"><i></i>Printer</li><li class="warn"><i></i>Sait</li></ul><span class="site70"><b class="lahti70">Lahti</b></span><span class="chev81"></span></summary></details></div></main>');
 await p.addStyleTag({url:BASE+'assets/os-base-a-v19650.css'});await p.addStyleTag({url:BASE+'assets/os-base-b-v19650.css'});
 await p.addStyleTag({url:BASE+'assets/os-kaebused-v19530.css'});await p.addStyleTag({url:BASE+'assets/os-tabs-v19540.css'});
 await p.addStyleTag({url:BASE+'assets/os-head-v19590.css'});await p.addStyleTag({url:BASE+'assets/os-org-v19670.css'});await p.addStyleTag({url:BASE+'assets/os-tapp-v202800.css'});await p.addStyleTag({url:BASE+'assets/os-menuuleht-v203000.css'}); // v20.28: the open sub-tab is green, white in the header on the phone
 for(const w of [360,390,768,1440]){await p.setViewportSize({width:w,height:740});
  const r=await p.evaluate(()=>({w:document.documentElement.scrollWidth,tabs:[...document.querySelectorAll('nav.tabs67 a')].filter(a=>getComputedStyle(a).display!=='none').length,
   small:[...document.querySelectorAll('.sub67 a')].filter(a=>a.getBoundingClientRect().height<44).length,
   subTop:new Set([...document.querySelectorAll('.sub67 a')].map(a=>Math.round(a.getBoundingClientRect().top))).size,
   hl:getComputedStyle(document.querySelector('.hl67')).display,dot:getComputedStyle(document.querySelector('.hl67 li.ok i')).backgroundColor}));
  assert(r.w<=w,w+': wider than the screen '+r.w);assert(r.tabs===5,w+': all five tabs (v20.30: Menüü instead of Kaebused, that one is in the bell): '+r.tabs);
  assert(!r.small,w+': sub-tab under 44 px');assert(r.subTop===1,w+': sub-tabs in one row');
  const g=await p.evaluate(()=>{const n=document.querySelector('.sub67'),a=n.querySelector('[aria-current]');return {over:n.scrollWidth-n.clientWidth,gap:Math.round(n.getBoundingClientRect().top-document.querySelector('.band').getBoundingClientRect().bottom),full:n.getBoundingClientRect().width>=document.querySelector('.band').getBoundingClientRect().width,bg:getComputedStyle(a).backgroundColor,c:getComputedStyle(a).color}});
  assert(g.over<=0,w+': sub-tabs do not fit '+g.over);assert(w<=720?g.bg==='rgb(255, 255, 255)'&&g.c==='rgb(19, 36, 27)':g.bg==='rgb(23, 100, 63)'&&g.c==='rgb(255, 255, 255)',w+': open sub-tab '+JSON.stringify(g));if(w<=720)assert(g.gap===0&&g.full,w+': the menu is not one piece with the green header '+JSON.stringify(g));
  assert(r.hl==='flex'&&r.dot==='rgb(30, 138, 85)',w+': Tervis line '+JSON.stringify(r));}
 await p.close();
});
await test('v20.31: a tap on a pizza name opens its recipe with the grams of that size, the rest of the line still marks it made; ☰ → Retseptid as pictures',async()=>{
 const G=(...v)=>[...v,'','','','','',''].slice(0,6);
 for(const vp of [{width:1180,height:820},{width:360,height:740}]){
  const p=await page(browser,{viewport:vp});let list=[];
  await p.route('**/api/retseptid-v203100.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,sizes:['VÕ','SÕ','VP','SP','Pere Õ','Pere P'],list,extra:{pepperoni:G('10','15,5'),'šampinjonid':G('20','30','','','55')}})}));
  await p.goto(BASE+'dashboard.php?__pp_test_reset=1');await p.goto(BASE+'dashboard.php');await p.waitForTimeout(3000);
  if(vp.width<700)await p.click('[data-pp109-tab="active"]');
  const act='#ordersPage .ordercard.pp118-active .product-line:not(.pp1728-moved)',row=n=>p.locator(act,{hasText:n}).first();
  const before=await row('Mafioso').evaluate(e=>e.outerHTML);
  await row('Mafioso').locator('.pp177-name').click();await p.waitForTimeout(200);
  assert(await row('Mafioso').evaluate(e=>e.classList.contains('pp1956-done'))&&!await visible(p,'#pp203100'),'without a recipe the tap must mark the pizza, as before');
  await row('Mafioso').locator('.pp177-name').click();await p.waitForTimeout(200);
  list=[{n:'Mafioso pizza',p:'',f:1,r:[['Juust',G('90','180','100','200','260','280')],['Salaami',G('40','70','40','70','110')]],b:'300 °C',s:['Kaste','Juust'],a:[['Piim','<path d="M9 3h6"/>']]},{n:'Margherita',p:'',f:1,r:[['Juust',G('100','200')]],b:'',s:[],a:null},{n:'Peetri Pepperone',p:'',f:1,r:[['Juust',G('90','170')],['Sibul',G('20','35')]],b:'',s:[],a:null},{n:'Tühi',p:'',f:0,r:[['Oliiv',G()]],b:'',s:[],a:null},{n:'Teise koha pitsa',p:'',f:1,r:[['Juust',G('90')]],b:'',s:[],a:null,m:0}]; // v20.70.1: m 0 = not on the menu here
  await p.evaluate(()=>window.PP203100.load());
  await row('Mafioso').locator('.pp177-name').click();await p.waitForTimeout(200);
  let w=await p.evaluate(()=>{const b=document.querySelector('#pp203100'),q=s=>[...b.querySelectorAll(s)];return {on:!b.hidden,t:b.querySelector('h2').textContent,head:q('thead th').map(x=>x.textContent).join('|'),td:q('td').map(x=>x.textContent).join('|'),mods:q('.pp203100-mods span').map(x=>x.textContent).join('|'),al:q('.pp203100-al li').length,wide:document.documentElement.scrollWidth-innerWidth,x:b.querySelector('.pp203100-x').getBoundingClientRect()}});
  assert(w.on&&w.t==='Mafioso pizza'&&w.head==='|Pere Õ'&&w.td==='260 g|110 g|55 g'&&w.mods==='⇄ JUUST Pehme mozzarella|+ Šampinjonid'&&w.al===1,'recipe of the ordered size: '+JSON.stringify(w));
  assert(w.wide<=0&&w.x.height>=48&&w.x.right<=vp.width,'window: '+JSON.stringify(w));
  assert(!await row('Mafioso').evaluate(e=>e.classList.contains('pp1956-done')),'opening a recipe must not mark the pizza');
  await p.click('#pp203100 .pp203100-x');assert(!await visible(p,'#pp203100'),'does not close');
  assert(await row('Mafioso').evaluate(e=>e.outerHTML)===before,'the card changed');
  await row('Mafioso').locator('.product-qty').click();await p.waitForTimeout(200);
  assert(await row('Mafioso').evaluate(e=>e.classList.contains('pp1956-done')),'the number no longer marks the pizza');
  await row('Margherita').locator('.pp177-name').click();await p.waitForTimeout(200);
  assert(await p.evaluate(()=>[...document.querySelectorAll('#pp203100 thead th')].map(x=>x.textContent).join('|'))==='|VÕ|SÕ','gluten-free: all written sizes, none guessed');
  await p.keyboard.press('Escape');assert(!await visible(p,'#pp203100'),'Escape');
  if(vp.width<700)await p.click('[data-pp109-tab="new"]');
  await p.locator('#ordersPage .ordercard.pp118-new .pp177-name',{hasText:'Pepperone'}).first().click();await p.waitForTimeout(200);
  const m=await p.evaluate(()=>[...document.querySelectorAll('#pp203100 .pp203100-mods span')].map(x=>x.textContent).join('|')+' / '+document.querySelector('#pp203100 .pp203100-main').textContent);
  assert(/^− sibul\|\+ 2x pepperoni\|\+ jalapeno \//.test(m)&&/Juust170 gilma Sibul\+ 2x pepperoni31 g\+ jalapeno–/.test(m),'the order in the table: crossed out, extra × 2, unknown grams «–»: '+m);
  assert(await p.evaluate(()=>document.querySelector('#pp203100 .pp203200-off s')?.textContent==='Sibul'&&document.querySelectorAll('#pp203100 .pp203200-plus').length===2),'rows of the order');
  await p.keyboard.press('Escape');
  await p.click('#menuBtn');await p.waitForTimeout(400);
  const nav=await p.evaluate(()=>[...document.querySelectorAll('#drawer nav .navitem')].filter(e=>e.getClientRects().length).map(e=>e.textContent.trim().replace(/\s*\d+$/,'')).join('|'));
  assert(/Tooted\|Retseptid\|Statistika/.test(nav),'☰: '+nav);
  await p.click('#pp203100-nav');await p.waitForTimeout(400);
  assert(await p.evaluate(()=>document.querySelectorAll('#pp203100 .pp203100-grid button').length===4&&!document.querySelector('#pp203100 input')&&document.querySelectorAll('#pp203100 .pp203100-grid small').length===1),'grid');
  await p.click('#pp203100 .pp203100-grid button:first-child');assert((await p.textContent('#pp203100 thead'))==='VÕSÕVPSPPere ÕPere P','from the grid: all sizes');
  assert(await p.evaluate(()=>{const b=document.querySelector('#pp203100 .pp203100-panel');return b.scrollWidth<=b.clientWidth}),vp.width+': table wider than the window');
  await p.click('#pp203100 .pp203100-back');assert(await visible(p,'#pp203100 .pp203100-grid'),'back to all');
  await p.click('#pp203100 .pp203100-x');assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
await test('v20.76: «Sarnased pitsad» under a recipe → two pizzas side by side, the difference is coloured, grams only for the ordered size',async()=>{
 const G=(...v)=>[...v,'','','','','',''].slice(0,6),R=(n,r,x={})=>({n,p:'',f:1,r,b:'',s:[],a:null,...x}),J=['Juust',G('90','180','90','180','260','280')],K=['Kaste',G('50','90','50','90','120','130')],S=['Sibul',G('20','35','20','35','55')];
 const list=[R('Mafioso',[J,K,S,['Peekon',G('40','70','40','70','110')]]),R('Romana',[['juust',G('90','180','90','180','240')],K,S,['Sink',G('40')]]),R('Margherita',[J,K]),R('Kalapitsa',[J,['Tuunikala',G('1')],['Kapparid',G('1')],['Sidrun',G('1')]]),R('Teise koha oma',[J,K,S],{m:0})];
 for(const vp of [{width:1180,height:820},{width:360,height:740}]){
  const p=await page(browser,{viewport:vp});await p.route('**/api/retseptid-v203100.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,sizes:['VÕ','SÕ','VP','SP','Pere Õ','Pere P'],list,extra:{}})}));
  await p.goto(BASE+'dashboard.php?__pp_test_reset=1');await p.goto(BASE+'dashboard.php');await p.waitForTimeout(3000);await p.evaluate(()=>window.PP203100.load());
  const get=()=>p.evaluate(()=>{const b=document.querySelector('#pp203100'),q=s=>[...b.querySelectorAll(s)].map(e=>e.textContent).join('|'),n=b.querySelector('.pp203100-panel');return {t:q('h2'),like:q('.pp206700-like button'),a:q('.pp206700-two .a li'),b:q('.pp206700-two .b li'),td:q('.pp206700 tr'),h:q('.pp206700 h4'),both:q('.pp206700>p'),over:n.scrollWidth-n.clientWidth}});
  if(vp.width<700)await p.click('[data-pp109-tab="active"]');
  await p.locator('#ordersPage .ordercard.pp118-active .product-line:not(.pp1728-moved)',{hasText:'Mafioso'}).first().locator('.pp177-name').click();await p.waitForTimeout(200);
  let w=await get();assert(w.like==='Romana','only a similar pizza of this pizzeria: '+JSON.stringify(w));
  await p.click('#pp203100 .pp206700-like button');w=await get();
  assert(w.t==='Mis vahe on?'&&w.a==='Peekon'&&w.b==='Sink'&&w.td==='Juust260 g240 g'&&/Pere Õ/.test(w.h)&&w.both==='Kaste, Sibul'&&w.over<=0,'side by side: '+JSON.stringify(w));
  assert(await p.evaluate(()=>getComputedStyle(document.querySelector('.pp206700-two .a')).backgroundColor!==getComputedStyle(document.querySelector('.pp206700-two .b')).backgroundColor&&document.querySelectorAll('#pp203100 .pp203100-back').length===1),'colours, one way back');
  await p.click('#pp203100 .pp203100-back');assert((await get()).t==='Mafioso'&&(await p.textContent('#pp203100 thead'))==='Pere Õ','back to the recipe of the ordered size');
  await p.keyboard.press('Escape');await p.evaluate(()=>document.getElementById('pp203100-nav').click());await p.waitForTimeout(300);
  await p.click('#pp203100 .pp203100-grid button:first-child');await p.click('#pp203100 .pp206700-like button');w=await get();
  assert(w.a==='Peekon'&&w.td===''&&w.both==='Juust, Kaste, Sibul','from the pictures: no size, no grams: '+JSON.stringify(w));
  await p.click('#pp203100 .pp203100-back');await p.click('#pp203100 .pp203100-back');assert(await visible(p,'#pp203100 .pp203100-grid'),'back to all');assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
await test('v20.32: grams of all pizzas in one table — copy from a similar pizza, only the changed cells are sent, 360 px without sideways scroll; allergens: a change takes the tick away',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}});await p.goto(BASE+'assets/os-grammid-v203200.css');const er=[];p.on('pageerror',e=>er.push(String(e)));
 const rw=(n,v)=>'<div class="rw"><input type="text" class="nm32" value="'+n+'" readonly>'+[0,1,2,3,4,5].map(s=>'<input data-s="'+s+'" value="'+(v[s]||'')+'">').join('')+'</div>';
 const pz=(id,n,full,r)=>'<fieldset class="pz32" data-id="'+id+'"'+(full?' data-full':'')+'><legend>'+n+'</legend><div class="top32"><label>Võta pitsalt<select data-vota32><option value="">vali…</option></select></label></div><div class="ingt"><div class="hd"><span>Koostisosa</span><span>VÕ</span><span>SÕ</span><span>VP</span><span>SP</span><span>Pere Õ</span><span>Pere P</span></div>'+r+'</div><button type="button" class="sec32" data-rida32>Lisa koostisosa</button></fieldset>';
 await p.setContent('<meta charset="utf-8"><body class="os93"><main class="in"><form class="rc251-form g32" data-g32><input type="hidden" name="c"><label><input type="checkbox" data-puudu32></label>'
  +pz('aaaaaaa1','Margherita',1,rw('Juust',['80','160'])+rw('Kaste',['60']))+pz('aaaaaaa2','Pepperoni',0,rw('Pepperoni',[])+rw('juust',['','150'])+rw('Kaste',[]))
  +'<div class="save32"><button type="submit" class="btn30">Salvesta</button><span data-muut32></span></div></form>'
  +'<form class="alf32"><p><button type="button" data-koik32 hidden>x</button><span data-koik32-say></span></p><ul><li><details open><summary><b>A</b><span data-on32>Piim</span></summary><div class="alg30"><label><input type="checkbox" checked><span>Piim</span></label><label><input type="checkbox"><span>Kala</span></label></div></details><label class="ok32"><input type="checkbox"></label></li><li class="q32"><label class="ok32"><input type="checkbox"></label></li></ul></form></main>');
 for(const f of ['os-base-a-v19650','os-base-b-v19650','os-brand-v19250','os-fix-v19430','os-menuuleht-v203000','os-grammid-v203200'])await p.addStyleTag({url:BASE+'assets/'+f+'.css'});
 await p.addScriptTag({url:BASE+'assets/os-grammid-v203200.js'});
 await p.evaluate(()=>{window.SENT=null;document.querySelector('.g32').addEventListener('submit',e=>{if(!e.defaultPrevented)window.SENT=JSON.parse(e.target.elements.c.value);e.preventDefault();});});
 assert(await p.evaluate(()=>document.documentElement.scrollWidth<=360&&[...document.querySelectorAll('.g32 .rw input[data-s]')].every(i=>{const r=i.getBoundingClientRect();return r.right<=360&&r.height>=44&&r.width>=36})),'cells on the phone');
 const s=p.locator('.pz32').nth(1).locator('select');await s.focus();
 assert((await s.locator('option').allTextContents()).join('|')==='vali…|Margherita (2 ühist)','list to copy from');await s.selectOption({index:1});
 await p.locator('.pz32').nth(1).locator('[data-rida32]').click();await p.keyboard.type('Tainas');await p.keyboard.press('Enter');await p.keyboard.type('250');
 await p.click('.g32 .btn30');
 assert(JSON.stringify(await p.evaluate(()=>window.SENT))===JSON.stringify([['aaaaaaa2','juust',0,'80'],['aaaaaaa2','Kaste',0,'60'],['aaaaaaa2','Tainas',0,'250']]),'sent: '+JSON.stringify(await p.evaluate(()=>window.SENT)));
 await p.check('[data-puudu32]');assert(!await visible(p,'.pz32[data-full]')&&await visible(p,'.pz32:not([data-full])'),'only the empty ones');
 await p.click('[data-koik32]');assert(await p.evaluate(()=>[...document.querySelectorAll('.ok32 input')].map(i=>i.checked).join())==='true,false','«Õige» only where there is no question');
 await p.locator('.alg30 label').nth(1).click();assert(await p.evaluate(()=>document.querySelector('[data-on32]').textContent==='Piim, Kala'&&!document.querySelector('.ok32 input').checked),'a change takes the tick away');
 assert(!er.length,er.join(' | '));await p.close({runBeforeUnload:false});
});
await test('v20.34: Trükised — a sheet is as wide as the phone, A4 keeps its shape, rows and long toppings are not cut; the question on the box fits 360 px',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}});await p.goto(BASE+'assets/os-trykis-v203400.css');
 const row=t=>'<div class="p34"><i></i><div><b>Macho Pizza</b><p class="'+(t.length>64?'l34':'')+'">'+t+'</p></div><strong>7,20 €</strong></div>';const long='Küüslauk, Kebab, Juust, Peekon, Hakkliha, Salaami, Jalapeno, Šampinjonid, Oliivid, Kaste, Sibul';
 for(const w of [360,1280])for(const h of [20,34]){await p.setViewportSize({width:w,height:740});
  await p.setContent('<meta charset="utf-8"><body class="os93"><main class="in"><div class="pv34"><article class="sh34 mn34 peetri34 h34-'+h+'"><header></header><div class="cs34"><div class="c34"><h3>Pitsad</h3>'+row(long)+row('Juust')+'</div></div><footer></footer></article></div></main>');
  for(const f of ['os-base-a-v19650','os-base-b-v19650','os-brand-v19250','os-trykis-v203400'])await p.addStyleTag({url:BASE+'assets/'+f+'.css'});
  const r=await p.evaluate(()=>{const s=document.querySelector('.sh34').getBoundingClientRect(),x=document.querySelector('.p34');return {side:document.documentElement.scrollWidth<=innerWidth,ratio:Math.abs(s.width/s.height-210/297)<.01,row:Math.abs(x.getBoundingClientRect().height/s.width*210),cut:[...document.querySelectorAll('.p34 p')].some(e=>e.scrollHeight>e.clientHeight+2),over:x.scrollHeight>x.clientHeight+2}});
  assert(r.side&&r.ratio&&Math.abs(r.row-h/2)<.3,'sheet '+w+' '+h+' '+JSON.stringify(r));if(h===34)assert(!r.cut&&!r.over,'cut '+w+' '+JSON.stringify(r));}
 await p.setViewportSize({width:360,height:640});await p.setContent('<meta charset="utf-8"><body><main><h1>Kuidas maitses?</h1><form>'+[5,4,3,2,1].map(n=>'<button type="button"><span>'+'★'.repeat(n)+'</span>Очень вкусно</button>').join('')+'</form></main>');await p.addStyleTag({url:BASE+'assets/kysitlus-v203400.css'});
 assert(await p.evaluate(()=>document.documentElement.scrollWidth<=360&&[...document.querySelectorAll('button')].every(b=>b.getBoundingClientRect().height>=56&&getComputedStyle(b).fontWeight==='700')),'question');
 await p.close();
});
await test('v20.37: Reklaam — every size is drawn for both brands and all holidays, the form fills in and keeps own words, texts in three languages, nothing wider than 360 px',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}}),er=[];p.on('pageerror',e=>er.push(e.message));await p.goto(BASE+'assets/os-reklaam-v203700.css');
 const A=BASE+'assets/',P={Mafioso:['peetri-pdqxrknznjiywgny0wsu','Juust ja peekon'],Margherita:['peetri-emnovbxos5xb06t1eeyp','Juust']},S={Salame:['pappa-idyiwingdqgn53xwbt5f','Juust']};
 const C={b:{peetri:{n:'Peetri Pizza',site:'peetripizza.ee',logo:A+'peetri-logo-green-v19480.png',qr:'',p:P},pappa:{n:'Pappa Pizza',site:'pappapizza.ee',logo:A+'reel-v1883/pappa-logo.jpg',qr:'',p:S}},pl:{47:{name:'Kolde Selver',addr:'Sõle 31, Tallinn',phone:'5191 4888'}},fonts:[A+'reklaam-v203700/reklaam-pealkiri.woff2',A+'reklaam-v203700/reklaam-tekst.woff2'],dir:A+'reklaam-v203700/'};
 const tile=(b,o,on)=>'<fieldset class="w95 pz37" data-b37="'+b+'"'+(on?'':' hidden disabled')+'><div class="tl37 few37">'+Object.keys(o).map((n,i)=>'<label><input type="checkbox" name="p[]" value="'+n+'"'+(on&&!i?' checked':'')+'><img src="'+A+'reklaam-v203700/'+o[n][0]+'.webp"><span>'+n+'</span></label>').join('')+'</div></fieldset>';
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 org67"><main class="in"><div id="r37"><section class="panel wide k95"><div class="w37"><div class="st37"><div class="tab37">'+['post','story','a3','ekraan','stend','film'].map(f=>'<button type="button" data-f37="'+f+'"><canvas></canvas><span>Postitus</span></button>').join('')
  +'</div><div class="seg37 sub37" id="sub37" hidden></div><div class="cv37"><canvas id="cv37"></canvas></div><p id="sz37"></p><div class="act95"><button type="button" class="primary" id="dl37"></button><button type="button" id="tk37" hidden></button><button type="button" id="pl37" hidden></button><label class="chk95" id="mu37" hidden><input type="checkbox" checked></label></div><p id="ms37"></p></div>'
  +'<form class="f95 fm37" id="fm37"><div class="w95 seg37 rad37"><label><input type="radio" name="br" value="peetri" checked><span>Peetri Pizza</span></label><label><input type="radio" name="br" value="pappa"><span>Pappa Pizza</span></label></div>'+tile('peetri',P,1)+tile('pappa',S,0)
  +'<label class="w95">Pealkiri<input name="t" value="Mafioso"></label><label>Hind<input name="hind"></label><label>Tavahind<input name="was"></label><label class="w95">Tekst<textarea name="d">Juust ja peekon</textarea></label><input name="silt"><select name="id"><option value="0"></option><option value="47" data-b37="peetri">Kolde</option></select><select name="kuju"><option value=""></option></select><select name="puha"><option value=""></option><option value="joulud">J</option></select><input type="date" name="from"><input type="date" name="to"><input type="time" name="h1"><input type="time" name="h2"></form></div></section>'
  +'<section class="panel"><div class="seg37" id="ne96"><button type="button" data-n96="fb">Facebook</button><button type="button" data-n96="ig">Instagram</button><button type="button" data-n96="tt">TikTok</button></div><ul class="tl96" id="tl96"></ul><p id="mg96"></p><a id="go96"></a><div class="seg37" id="ke37"><button type="button" data-v37="et">Eesti</button><button type="button" data-v37="ru">Vene</button><button type="button" data-v37="en">Inglise</button></div><div class="seg37" id="to37"><button type="button" data-v37="a">Lühike</button><button type="button" data-v37="b">Lõbus</button><button type="button" data-v37="c">Ametlik</button></div><textarea id="tx37" class="tx95"></textarea><p id="ow37" hidden></p></section></div></main>');
 await p.evaluate(c=>{document.getElementById('r37').dataset.c37=JSON.stringify(c);},C);
 for(const f of ['os-base-a-v19650','os-base-b-v19650','os-kasv-v19950','os-reklaam-v203700'])await p.addStyleTag({url:A+f+'.css'});
 await p.addScriptTag({url:A+'reklaam-v203700.js'});
 const bad=await p.evaluate(async c=>{const R=window.PPReklaam,out=[],cv=document.createElement('canvas');
  for(const b of ['peetri','pappa'])for(const h of ['','sober','lihavotted','jaan','halloween','joulud'])for(const f of [...Object.keys(R.F),'film']){const B=c.b[b],d={brand:b,t:'Väga pikk pealkiri siin',d:'Juust, peekon ja oliivid',hind:'7,90 €',was:'9,90 €',silt:'Uus!',when:'E–R 11–15',varv:'',kuju:'',puha:h,site:B.site,logo:B.logo,qr:'',fonts:c.fonts,place:c.pl[47],pics:Object.entries(B.p).map(([n,x])=>({n,src:c.dir+x[0]+'.webp'}))};
   await R.ready(d);if(f==='film')for(let t=0;t<=R.SEC;t+=1.6)R.film(cv,d,t,'story',.1);else R.draw(cv,d,f,.1);
   const x=cv.getContext('2d').getImageData(0,0,cv.width,cv.height).data,s=new Set();for(let i=0;i<x.length;i+=400)s.add(x[i]+','+x[i+1]+','+x[i+2]);if(s.size<(f==='film'?2:20))out.push(b+h+f+s.size);}
  return out;},C);assert(!bad.length,'empty pictures '+bad);
 await p.addScriptTag({url:A+'os-reklaam-v203700.js'});await p.waitForFunction(()=>document.getElementById('cv37').dataset.on==='post');
 const v=s=>p.inputValue(s),wide=()=>p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth&&[...document.querySelectorAll('.tab37 button,.seg37 button')].every(b=>b.offsetParent===null||b.getBoundingClientRect().height>=44));
 await p.check('[value=Margherita]',{force:true});assert(!await p.isChecked('[value=Mafioso]')&&await v('[name=t]')==='Margherita'&&await v('[name=d]')==='Juust','another pizza: its name and toppings');
 await p.fill('[name=t]','Kuu pitsa');await p.fill('[name=hind]','7.9');await p.check('[value=Mafioso]',{force:true});assert(await v('[name=t]')==='Kuu pitsa'&&await v('[name=hind]')==='7,90 €','own words stay, price is written the same way');
 await p.uncheck('[value=Mafioso]',{force:true});await p.click('[value=Margherita]',{force:true});assert(await p.isChecked('[value=Margherita]'),'never without a pizza');
 for(const [l,w] of [['et','Kuu pitsa · 7,90 €'],['ru','Специальное предложение · 7,90 €'],['en','Special offer · 7,90 €']]){await p.click('#ke37 [data-v37='+l+']');await p.waitForFunction(x=>document.getElementById('tx37').value.includes(x),w);}
 assert(!await p.evaluate(()=>document.getElementById('ow37').hidden),'says that own words are not translated');
 await p.click('[data-f37=ekraan]');await p.waitForFunction(()=>document.getElementById('cv37').dataset.on==='ekraan');assert(await p.evaluate(()=>{const c=document.getElementById('cv37');return Math.abs(c.width/c.height-16/9)<.01;}),'16:9');assert(await wide(),'wider than the phone');
 const [dn]=await Promise.all([p.waitForEvent('download'),p.click('#dl37')]);assert(dn.suggestedFilename()==='peetri-margherita-ekraan.jpg',dn.suggestedFilename());
 await p.waitForFunction(()=>!document.getElementById('dl37').disabled);await p.click('[data-f37=a3]');const [pd]=await Promise.all([p.waitForEvent('download'),p.click('#dl37')]);const pf=require('fs').readFileSync(await pd.path(),'latin1');assert(pf.startsWith('%PDF-1.4')&&pf.endsWith('%%EOF')&&/MediaBox\[0 0 841.89 1190.55\]/.test(pf)&&pf.substr(+/startxref\n(\d+)/.exec(pf)[1],4)==='xref','PDF A3');
 await p.waitForFunction(()=>!document.getElementById('dl37').disabled);await p.check('.rad37 [value=pappa]',{force:true});await p.waitForFunction(()=>/pappapizza\.ee/.test(document.getElementById('tx37').value));assert(await p.isChecked('[value=Salame]'),'Pappa has a pizza too');
 await p.click('[data-f37=film]');assert(await p.isVisible('#pl37')&&await wide(),'video buttons');
 // 20.97: what each network takes, its text and its files
 const net=async n=>{await p.click('[data-n96='+n+']');return p.evaluate(()=>({k:[...document.querySelectorAll('#tl96 li')].map(l=>l.dataset.k96).join(),t:document.getElementById('tx37').value,u:document.getElementById('go96').href,h:[...document.querySelectorAll('#tl96 button:not([hidden])')].every(b=>b.getBoundingClientRect().height>=44),w:document.documentElement.scrollWidth}));};
 await p.click('#ke37 [data-v37=et]');await p.selectOption('[name=id]','0');const fb=await net('fb'),ig=await net('ig'),tt=await net('tt');
 assert(fb.k==='post,film,story'&&ig.k==='post,film,story'&&tt.k==='film,reels','files '+[fb.k,ig.k,tt.k]);assert(!/#pizza/.test(fb.t)&&/#pizza/.test(ig.t)&&/#Salame/.test(tt.t),'words with #');assert(/facebook/.test(fb.u)&&/instagram/.test(ig.u)&&/tiktok/.test(tt.u)&&[fb,ig,tt].every(x=>x.h&&x.w<=360),'links, size of buttons');
 const [tk]=await Promise.all([p.waitForEvent('download'),p.click('[data-k96=reels] [data-a96=save]')]);assert(tk.suggestedFilename()==='pappa-salame-reels.jpg',tk.suggestedFilename());
 // nothing but the pizza under the buttons of the app: the lower 35 % and the right side are the same with and without the price
 const over=await p.evaluate(async c=>{const R=window.PPReklaam,bad=[],px=(d,t)=>{const cv=document.createElement('canvas');if(t===null)R.draw(cv,d,'reels',.25);else R.film(cv,d,t,'reels',.25);return cv.getContext('2d').getImageData(0,0,270,480).data;};
  for(const b of ['peetri','pappa']){const B=c.b[b],d={brand:b,t:'Väga pikk pealkiri siin',d:'Juust, peekon ja oliivid ning veel palju muud head',hind:'7,90 €',was:'9,90 €',silt:'Uus!',when:'E–R 11–15',varv:'',kuju:'',puha:'',site:B.site,logo:B.logo,qr:'',fonts:c.fonts,place:c.pl[47],pics:Object.entries(B.p).slice(0,1).map(([n,x])=>({n,src:c.dir+x[0]+'.webp'}))};await R.ready(d);
   for(const t of [null,8.6]){const a=px(d,t),z=px({...d,hind:'',was:'',silt:''},t);let n=0,all=0;for(let y=0;y<480;y++)for(let x=0;x<270;x++){const i=(y*270+x)*4;if(Math.abs(a[i]-z[i])+Math.abs(a[i+1]-z[i+1])+Math.abs(a[i+2]-z[i+2])>90){all++;if(y>=313||x>=239)n++;}}if(n||!all)bad.push(b+t+':'+n+'/'+all);}}
  return bad;},C);assert(!over.length,'under the buttons of the app: '+over);
 assert(!er.length,er.join(' | '));await p.close();
});
await test('v20.35: glued kitchen files — the same CSS rules in the same order, the same page parts, no script error',async()=>{
 const load=async q=>{const c=await browser.newContext({viewport:{width:1280,height:800},serviceWorkers:'block'}),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));
  await p.goto(BASE+'dashboard.php?kiire='+q,{waitUntil:'load'});
  // 20.40: the late layers add styles and parts for a few seconds; a slow machine needs longer than a fixed wait
  const get=()=>p.evaluate(()=>({rules:[...document.styleSheets].filter(s=>s.ownerNode.tagName==='LINK').flatMap(s=>[...s.cssRules].map(x=>x.cssText)),ids:[...document.querySelectorAll('body [id]')].map(e=>e.id).sort(),files:document.querySelectorAll('link[rel=stylesheet],script[src]').length}));
  let r=null,same=0;for(let i=0;i<30&&same<4;i++){await p.waitForTimeout(1000);const x=await get();same=r&&x.rules.length===r.rules.length&&x.ids.join()===r.ids.join()?same+1:0;r=x;}
  await c.close();return {...r,er};};
 const a=await load(0),b=await load(1);
 assert(a.files>130&&b.files<40,'files '+a.files+' '+b.files);const dif=(x,y)=>{const n=x.findIndex((v,i)=>v!==y[i]);return n<0&&x.length===y.length?'':x.length+' / '+y.length+' at '+n+': '+String(x[n]).slice(0,120)+' <> '+String(y[n]).slice(0,120);};
 assert(!dif(a.rules,b.rules),'css rules differ '+dif(a.rules,b.rules));assert(!dif(a.ids,b.ids),'parts differ '+dif(a.ids,b.ids));assert(!b.er.length,'errors '+b.er);
});
await test('v20.93: covers for Facebook and Google — own words, another pizza and own photo change the picture at once, are remembered, «Taasta algne» takes them off',async()=>{
 const c=await browser.newContext({viewport:{width:390,height:844}}),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));const A=BASE+'assets/',D=A+'reklaam-v203700/',px='data:image/svg+xml,'+encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="400" height="300" fill="#00f"/></svg>');
 await p.route('**/*v=ft-img*',r=>r.fulfill({status:200,contentType:'image/svg+xml',body:decodeURIComponent(px.split(',')[1])}));
 const svg=k=>'data:image/svg+xml,'+encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300"><circle cx="150" cy="150" r="150" fill="'+k+'"/></svg>'),P=[['Punane',svg('#f00')],['Must',svg('#000')],['Valge',svg('#fff')],['Lilla',svg('#808')]];
 const d={brand:'peetri',site:'peetripizza.ee',logo:A+'peetri-logo-green-v19480.png',qr:'',fonts:[D+'reklaam-pealkiri.woff2',D+'reklaam-tekst.woff2'],t:'',varv:'kollane',puha:'',place:{name:'Kolde Selver',addr:'Sõle 31',phone:'5191 4888'},h:[['E–P','10–22']],fn:'kolde',id:47,csrf:'x',pics:P.slice(0,3).map(x=>({n:x[0],src:x[1]}))};
 const esc=s=>s.replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;'),im='<img alt="">';
 const html='<meta charset="utf-8"><body class="os93"><div id="r37"><section id="pf43" data-c43="'+esc(JSON.stringify(d))+'"><button data-varv43="kollane"></button><button data-varv43="roheline"></button><div id="ed93"><input data-t93="n"><input data-t93="a"><input data-t93="h">'+[0,1,2].map(i=>'<button data-sl93="'+i+'">'+im+'</button>').join('')+'<button data-sl93="f">'+im+'<span>Oma foto</span></button><div id="pz93" hidden>'+P.map(x=>'<button data-pz93="'+x[0]+'" data-src="'+esc(x[1])+'">'+im+'<span>'+x[0]+'</span></button>').join('')+'</div><div id="ft93" hidden><button data-ft93=""><i>x</i><span>x</span></button><button data-ft93="abcdefabcdef">'+im+'<span>Meie</span></button></div><button id="re93" hidden>Taasta algne</button></div>'+['fb','google','avatar','ajad'].map(k=>'<canvas data-p43="'+k+'"></canvas>').join('')+'<p id="ms43"></p></section></div>';
 const load=async()=>{await p.goto(A+'os-pildid-v204500.css');await p.setContent(html);for(const f of ['reklaam-v203700','os-trykikoda-v204500','os-pildid-v204500'])await p.addScriptTag({url:A+f+'.js'});await p.waitForFunction(()=>document.querySelector('[data-p43=fb]').width>300);await p.waitForTimeout(200);};
 const see=()=>p.evaluate(()=>({l:[...document.querySelectorAll('[data-p43]')].map(c=>c.toDataURL()),dot:[...document.querySelector('[data-p43=fb]').getContext('2d').getImageData(75,157,1,1).data].slice(0,3).join(),n:document.querySelector('[data-t93=n]').value,a:document.querySelector('[data-t93=a]').value,re:!document.getElementById('re93').hidden}));
 await load();const a=await see();assert(a.n==='Kolde Selver'&&a.a==='Sõle 31 · 5191 4888'&&!a.re&&a.dot==='255,0,0','start '+a.n+a.a+a.re+a.dot);
 await p.fill('[data-t93=n]','Uus pitsa!');const b=await see();assert(b.l[0]!==a.l[0]&&b.l[1]!==a.l[1]&&b.l[3]!==a.l[3]&&b.l[2]===a.l[2]&&b.re,'words');
 await p.click('[data-sl93="0"]');await p.click('[data-pz93=Must]');await p.waitForTimeout(150);assert((await see()).dot==='0,0,0','pizza '+(await see()).dot);
 await load();const k=await see();assert(k.n==='Uus pitsa!'&&k.dot==='0,0,0'&&k.a==='Sõle 31 · 5191 4888','remembered '+k.n+k.dot);
 await p.click('[data-sl93=f]');await p.click('[data-ft93=abcdefabcdef]');await p.waitForTimeout(250);assert((await see()).dot==='0,0,255','photo '+(await see()).dot);
 await p.click('#re93');await p.waitForTimeout(150);const z=await see();assert(z.l.join()===a.l.join()&&!z.re&&await p.evaluate(()=>!Object.keys(localStorage).some(k=>/kaaned/.test(k))),'reset');
 assert(!er.length,er.join());await c.close();
});
await test('v20.45: a file for a print shop — stand and poster from Reklaam, a sheet of Trükised and one card of four: right size, 3 mm more, crop marks, no inline style',async()=>{
 const fs=require('fs'),p=await browser.newPage({viewport:{width:1000,height:900}}),er=[];p.on('pageerror',e=>er.push(e.message));p.on('console',m=>/Content Security/.test(m.text())&&er.push(m.text()));await p.goto(BASE+'assets/os-trykis3-v204500.css');const A=BASE+'assets/';
 const boxes=async d=>{const x=fs.readFileSync(await d.path(),'latin1');assert(x.startsWith('%PDF-1.4')&&x.endsWith('%%EOF'),'not a PDF');return [...x.matchAll(/TrimBox\[([\d. ]+)\]/g)].map(m=>{const [a,b,c,e]=m[1].split(' ').map(Number);return Math.round((c-a)/72*25.4)+'x'+Math.round((e-b)/72*25.4);}).join()+(/\/BleedBox/.test(x)&&/0 0 0 1 K/.test(x)?'':' no marks');};
 const page=async(sheets,osa)=>{await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 v-trykised"><main class="in"><section class="tr34" id="tr34" data-osa="'+osa+'" data-id="47" data-lisa="1" data-csrf="x"><button type="button" id="tk43">Fail</button><p id="ts43"></p></section><div class="pv34">'+sheets+'</div></main></body>');for(const f of ['os-trykis-v203400','os-trykis2-v203900','os-trykis3-v204500'])await p.addStyleTag({url:A+f+'.css'});await p.addScriptTag({url:A+'os-trykikoda-v204500.js'});const [d]=await Promise.all([p.waitForEvent('download'),p.click('#tk43')]);return boxes(d);};
 const sign='<article class="sh34 si43 peetri34"><div class="sg43"><img src="'+A+'reel-v1883/peetri-logo-green.png"><h2>Kohe tagasi</h2><strong>14:30</strong></div></article>';
 assert(await page(sign,'silt')==='297x210','sign');assert(await page('<article class="sh34 la39 peetri34">'+'<div class="lk39"><h2>Menüü</h2></div>'.repeat(4)+'</article>','laud')==='105x149','card');assert(await page('<article class="sh34 ps43 peetri34">'+'<div class="pt43"><div><p><b>Suletud köögis</b></p></div></div>'.repeat(24)+'</article>','pitser')==='70x37','seal');
 const col=await p.evaluate(async()=>{const cv=document.createElement('canvas');cv.width=100;cv.height=200;const x=cv.getContext('2d');x.fillStyle='#c00';x.fillRect(0,0,100,200);const b=await PPTrykk.pdf([{jpg:await PPTrykk.jpg(cv),w:100,h:200,mm:[850,2000],mirror:true}]);return (await b.text()).split('/I Do Q').length-1;});assert(col===9,'the edge is turned over on every side '+col);
 const old=await p.evaluate(async u=>(await (await fetch(u)).text()),A+'reklaam-v203700.js');assert(!/=>|\?\.[a-zA-Z(\[]|\?\?|`|\b(let|const|async|await)\b/.test(old.replace(/\/\*[\s\S]*?\*\//g,'').replace(/\/\/.*$/gm,'')),'old televisions read this file');
 assert(!er.length,'errors '+er);await p.close();
});
await test('v20.49: Meie top 3, Aitäh! and the A3 recipe sheet — nothing is cut or leaves the sheet, also on 360 px; the file for a print shop is A3',async()=>{
 const fs=require('fs'),p=await browser.newPage({viewport:{width:1000,height:900}}),er=[],A=BASE+'assets/';p.on('pageerror',e=>er.push(e.message));await p.goto(A+'os-trykis4-v204900.css');
 const li=(i,n)=>'<li><img src="'+A+'reel-v1883/mafioso.webp"><i>'+i+'</i><div><b>'+n+'</b><p>Juust, peekon, šampinjonid, oliivid ja päikesekuivatatud tomat</p></div></li>',logo=b=>'<img src="'+A+'reel-v1883/'+(b==='pappa'?'pappa-logo.jpg':'peetri-logo-green.png')+'">';
 const card=(n,y)=>'<section class="y'+y+'"><header><img src="'+A+'reel-v1883/mafioso.webp"><h3>Primavera Vegetariana</h3></header><table><thead><tr><th></th><th>VÕ</th><th>SÕ</th></tr></thead><tbody>'+'<tr><th class="q49">Päikesekuivatatud tomat</th><td>110</td><td>180</td></tr>'.repeat(n)+'</tbody></table><p>250 °C, 6 min</p></section>';
 for(const b of ['peetri','pappa'])for(const w of [1000,360]){await p.setViewportSize({width:w,height:900});
  await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 v-trykised"><main class="in"><section class="tr34" id="tr34" data-osa="retseptid" data-id="47" data-csrf="x"><button type="button" id="tk43">Fail</button><p id="ts43"></p></section><div class="pv34"><article class="sh34 rs49 '+b+'34"><div class="rw49"><header>'+logo(b)+'<h2>Retseptid</h2><p>Õhuke põhi, grammid</p></header><div class="gd49 c4 r6">'+(card(11,7)+card(5,16)).repeat(12)+'</div><footer>Kolde</footer></div></article><div id="muud"><article class="sh34 to49 '+b+'34"><div class="tp49"><header>'+logo(b)+'<div><h2>Meie top 3</h2><p>Novembri lemmikud</p></div></header><ol>'+li(1,'Fitlap Pizza tuunikalaga')+li(2,'Primavera Vegetariana')+li(3,'Mafioso')+'</ol><footer><b>Kolde Selver</b><b>peetripizza.ee</b></footer></div></article><article class="sh34 th49 '+b+'34"><div class="ta49">'+logo(b)+'<h3>Saame 25-aastaseks!</h3><h2>Aitäh!</h2><p>Alates 30. detsembrist 2025 küpsetasime teile</p><strong class="l49">Üle 123 400</strong><p>pitsa</p><small>Kolde Selver</small></div></article></div></div></main></body>');
  for(const f of ['os-trykis-v203400','os-trykis3-v204500','os-trykis4-v204900'])await p.addStyleTag({url:A+f+'.css'});await p.waitForLoadState('networkidle');
  const r=await p.evaluate(()=>{const bad=[],B=e=>e.getBoundingClientRect();for(const s of document.querySelectorAll('.sh34')){const o=B(s);for(const e of s.querySelectorAll('h2,h3,li,b,strong,small,footer,td,section'))if(B(e).right>o.right+1||B(e).bottom>o.bottom+1||B(e).left<o.left-1)bad.push('out '+e.tagName+' '+e.textContent.slice(0,20));}
   for(const c of document.querySelectorAll('.gd49 section')){if(B(c.querySelector('section>p')).bottom>B(c).bottom+1||B(c.querySelector('tbody tr:last-child')).bottom>B(c.querySelector('section>p')).bottom)bad.push('card is cut');}
   const L=[...document.querySelectorAll('.tp49 li')].map(B),F=B(document.querySelector('.tp49 footer'));if(L[2].bottom>F.top+1)bad.push('third pizza over the footer');if(document.documentElement.scrollWidth>innerWidth)bad.push('wide page');return [...new Set(bad)];});
  assert(!r.length,b+' '+w+' '+r.join('; '));}
 await p.setViewportSize({width:1000,height:900});await p.evaluate(()=>document.getElementById('muud').remove());await p.addScriptTag({url:A+'os-trykikoda-v204500.js'});const [d]=await Promise.all([p.waitForEvent('download'),p.click('#tk43')]),x=fs.readFileSync(await d.path(),'latin1'),m=/TrimBox\[([\d. ]+)\]/.exec(x)[1].split(' ').map(Number);
 assert(Math.round((m[2]-m[0])/72*25.4)===297&&Math.round((m[3]-m[1])/72*25.4)===420,'A3 '+m);assert(!er.length,'errors '+er);await p.close();
});
await test('v20.53: order for a print shop — own numbers, a ZIP with a PDF of every sheet, A2 is twice the A4, the letter; a missing sheet is said; 360 px',async()=>{
 const fs=require('fs'),zlib=require('zlib'),p=await browser.newPage({viewport:{width:1000,height:900}}),er=[],A=BASE+'assets/',sent=[];p.on('pageerror',e=>er.push(e.message));
 const sheet=(n,c)=>'<!doctype html><meta charset="utf-8"><main><div class="pv34">'+(c||'<article class="sh34 to49 peetri34"><div class="tp49"><header><h2>'+n+'</h2></header></div></article>')+'</div></main>';
 await p.route(u=>u.searchParams.has('v')||u.pathname.endsWith('/assets/'),r=>{const q=r.request(),u=new URL(q.url());if(q.method()==='POST'){sent.push(q.postData());return r.fulfill({contentType:'application/json',body:'{"ok":true}'});}
  const o=u.searchParams.get('osa');return r.fulfill({contentType:'text/html',body:o==='ajad'&&u.searchParams.get('id')==='65'?sheet('','<section><p>Pole</p></section>'):sheet(o+u.searchParams.get('id'))});});
 await p.goto(A+'os-tellimus-v205300.css');const row=(a,n,z,q)=>'<li data-a="'+a+'" data-u="v=trykised&amp;osa='+a+'&amp;id=" data-n="'+n+'" data-p="47,65"><label class="n53"><input type="checkbox" checked><b>'+n+'</b></label><label class="s53">Suurus<select>'+z.map(x=>'<option>'+x+'</option>').join('')+'</select></label><label class="q53n">Igale<input type="number" value="'+q+'"> tk</label></li>';
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 v-trykised"><main class="in"><section class="panel wide tl53" id="tl53" data-csrf="x" data-paev="2026-12-26"><ul class="as53">'+row('top3','Meie top 3',['A2','A4'],2)+row('ajad','Lahtiolekuajad',['A4'],1)+'</ul><button type="button" id="all53">Kõik</button><button type="button" id="none53">Mitte</button><ul class="ko53"><li><label><input type="checkbox" value="47" checked><span>Kolde Selver</span></label></li><li><label><input type="checkbox" value="65" checked><span>Kose</span></label></li></ul><details class="mx53" open><summary>Oma kogus</summary><div id="mx53"></div></details><textarea id="mk53"></textarea><p id="sum53"></p><button type="button" id="go53">Tee</button></section><section class="tl53" id="ok53" hidden><p id="fi53"></p><ul id="ou53"></ul><textarea id="tx53"></textarea><button type="button" id="cp53">K</button><button type="button" id="dl53">L</button></section><div id="tm53" class="tm53"></div></main>');
 for(const f of ['os-trykis-v203400','os-trykis4-v204900','os-tellimus-v205300'])await p.addStyleTag({url:A+f+'.css'});await p.addScriptTag({url:A+'os-trykikoda-v204500.js'});await p.addScriptTag({url:A+'os-tellimus-v205300.js'});
 await p.fill('[data-k="top3|65"]','5');assert((await p.textContent('#sum53')).startsWith('9 tk, 4 faili'),'sum '+await p.textContent('#sum53'));
 await p.setViewportSize({width:360,height:800});assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'wide page on 360');await p.setViewportSize({width:1000,height:900});await p.fill('#mk53','Vaja 5. jaanuariks');
 const [d]=await Promise.all([p.waitForEvent('download'),p.click('#go53')]),z=fs.readFileSync(await d.path()),F={};assert(d.suggestedFilename()==='tellimus-2026-12-26.zip',d.suggestedFilename());
 let at=z.readUInt32LE(z.length-6);for(let i=z.readUInt16LE(z.length-12);i--;){const n=z.readUInt16LE(at+28),l=z.readUInt32LE(at+20),o=z.readUInt32LE(at+42),nm=z.toString('utf8',at+46,at+46+n),b=z.subarray(o+30+n,o+30+n+l);if(zlib.crc32)assert(zlib.crc32(b)===z.readUInt32LE(at+16),'crc '+nm);F[nm]=b.toString('latin1');at+=46+n;}
 assert(Object.keys(F).sort().join()==='kiri.txt,lahtiolekuajad-a4-kolde-selver.pdf,meie-top-3-a2-kolde-selver.pdf,meie-top-3-a2-kose.pdf',Object.keys(F).join());
 const mm=n=>{const m=/TrimBox\[([\d. ]+)\]/.exec(F[n])[1].split(' ').map(Number);return Math.round((m[2]-m[0])/72*25.4)+'x'+Math.round((m[3]-m[1])/72*25.4);};assert(mm('meie-top-3-a2-kose.pdf')==='420x594'&&mm('lahtiolekuajad-a4-kolde-selver.pdf')==='210x297',mm('meie-top-3-a2-kose.pdf'));
 const t=await p.inputValue('#tx53');assert(/A2 \(420 × 594 mm\), kokku 7 tk/.test(t)&&/Kose: 5 tk/.test(t)&&/Lahtiolekuajad.*kokku 1 tk/.test(t)&&/Vaja 5\. jaanuariks/.test(t),t);assert((await p.textContent('#ou53')).includes('Lahtiolekuajad: Kose'),'missing sheet is not said');
 const o=sent.map(x=>new URLSearchParams(x)).find(x=>x.get('action')==='tl53');assert(o&&JSON.stringify(JSON.parse(o.get('r')).map(x=>x.c))==='[{"47":2,"65":5},{"47":1}]','saved '+(o&&o.get('r')));assert(!er.length,'errors '+er);await p.close();
});
await test('v20.61: ☰ → Raske olukord only with a confirmed card, the row opens the page, the main screen is the same; big menu A3: nothing over its row, file for a print shop',async()=>{
 const fs=require('fs'),A=BASE+'assets/';
 for(const vp of [{width:1180,height:820},{width:360,height:740}])for(const on of [false,true]){
  const p=await page(browser,{viewport:vp});await p.goto(BASE+'dashboard.php?__pp_test_reset=1');
  if(on)await p.route(/dashboard\.php$/,async r=>{const x=await r.fetch();return r.fulfill({response:x,body:(await x.text()).replace('pp-k6','pp-k6 ra61')});});
  await p.goto(BASE+'dashboard.php');await p.waitForTimeout(2500);
  const n=await p.evaluate(()=>[...document.querySelectorAll('#drawer nav .navitem')].map(x=>x.id));assert(n.includes('pp206100-nav')===on&&n.includes('pp203100-nav'),'row '+on+' '+n);
  if(!on){await p.close();continue;}
  assert(n.indexOf('pp206100-nav')===n.indexOf('pp203100-nav')+1,'place '+n);await p.click('#menuBtn');await p.waitForTimeout(500);
  const g=await p.evaluate(()=>{const a=document.getElementById('pp206100-nav'),b=document.getElementById('pp203100-nav'),i=x=>x.querySelector('svg').getBoundingClientRect().width,r=x=>x.getBoundingClientRect();return {h:[r(a).height,r(b).height],i:[i(a),i(b)],l:[r(a).left,r(b).left]};});
  assert(Math.abs(g.h[0]-g.h[1])<2&&g.i[0]===g.i[1]&&g.l[0]===g.l[1]&&g.h[0]>=40,'looks different '+JSON.stringify(g));
  await Promise.all([p.waitForURL(/raske\.php/),p.click('#pp206100-nav')]);assert(await p.evaluate(()=>!!document.querySelector('h1')&&document.documentElement.scrollWidth<=innerWidth),'page');await p.close();}
 const p=await browser.newPage({viewport:{width:1000,height:900}}),er=[];p.on('pageerror',e=>er.push(e.message));await p.goto(A+'os-suurmenuu-v206100.css');
 const li=(n,c)=>'<li><b'+(c?' class="l61"':'')+'>'+n+'</b><strong>12,90 €</strong></li>';
 for(const [k,c,n] of [['c2 r21 f12',15,'Primavera Verde'],['c1 r59 f35',5,'Crazy Pepperoni']]){
  await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 v-trykised"><main class="in"><section id="tr34" data-osa="suur" data-id="47" data-csrf="x"><button type="button" id="tk43">Fail</button><p id="ts43"></p></section><div class="pv34 suur34"><article class="sh34 su61 peetri34"><div class="sw61"><header><div><h2>Pitsad</h2><p>Väikseima suuruse hind</p></div></header><div class="cs61 '+k+'">'+('<ul>'+li(n).repeat(c-1)+li('Capricciosa täistera põhjal ja veel',1)+'</ul>').repeat(+k[1])+'</div><footer><div><b>Kolde</b><small>x</small></div></footer></div></article></div></main></body>');
  for(const f of ['os-trykis-v203400','os-trykis3-v204500','os-suurmenuu-v206100'])await p.addStyleTag({url:A+f+'.css'});
  const r=await p.evaluate(()=>{const B=e=>e.getBoundingClientRect(),bad=[];for(const l of document.querySelectorAll('.su61 li')){const b=l.querySelector('b');if(B(b).height>B(l).height+1)bad.push('row '+b.textContent);if(B(b).right>B(l.querySelector('strong')).left)bad.push('price');}
   const L=[...document.querySelectorAll('.su61 li')].pop();if(B(L).bottom>B(document.querySelector('.su61 footer')).top)bad.push('footer');const s=B(document.querySelector('.su61'));if(Math.abs(s.height/s.width-420/297)>.01)bad.push('A3');return bad;});assert(!r.length,k+' '+r);}
 const sent=[];await p.route(u=>u.pathname.endsWith('/assets/'),r=>{sent.push(r.request().postData());return r.fulfill({contentType:'application/json',body:'{"ok":true}'});});
 await p.addScriptTag({url:A+'os-trykikoda-v204500.js'});const [d]=await Promise.all([p.waitForEvent('download'),p.click('#tk43')]),x=fs.readFileSync(await d.path(),'latin1'),m=/TrimBox\[([\d. ]+)\]/.exec(x)[1].split(' ').map(Number);
 assert(Math.round((m[2]-m[0])/72*25.4)===297&&Math.round((m[3]-m[1])/72*25.4)===420,'A3 '+m);await p.waitForTimeout(200);assert(sent.some(q=>/osa=suur/.test(q||'')),'prices are not remembered');assert(!er.length,'errors '+er);await p.close();
});
await test('v20.74: Aasta pilt is drawn in both shapes and saved; Kalender A3: nothing over its month, file for a print shop is A3',async()=>{
 const fs=require('fs'),A=BASE+'assets/',p=await browser.newPage({viewport:{width:1000,height:900}}),er=[];p.on('pageerror',e=>er.push(e.message));await p.goto(A+'os-kalender-v207400.css');
 const J={y:'2026',name:'Peetri Pizza',num:'48 200',over:1,unit:'pitsat',top:'Peetri Pepperone',pic:'',day:'Reede',date:'27. november',on:12,note:'Andmed alates 5. detsembrist 2026',pappa:0,tile:0,logo:'',site:'peetripizza.ee',fonts:['',''],file:'aasta-2026'};
 await p.setContent('<meta charset="utf-8"><body class="os93"><section class="pp42"><div class="pv42"><canvas></canvas><button data-f74="post" aria-pressed="true">a</button><button data-f74="lai" aria-pressed="false">b</button><button data-s74>c</button><button data-j74 hidden>d</button><p role="status"></p></div></section>');
 await p.evaluate(j=>{document.querySelector('.pv42').dataset.p74=JSON.stringify(j);},J);await p.addScriptTag({url:A+'os-aastapilt-v207400.js'});await p.waitForSelector('[data-valmis]',{state:'attached'});
 const size=()=>p.evaluate(()=>{const c=document.querySelector('canvas');return c.width+'x'+c.height;});assert(await size()==='1080x1350','post '+await size());await p.click('[data-f74=lai]');assert(await size()==='1920x1080','wide '+await size());
 const [d0]=await Promise.all([p.waitForEvent('download'),p.click('[data-s74]')]);assert(d0.suggestedFilename()==='aasta-2026-lai.jpg'&&fs.statSync(await d0.path()).size>20000,'file');
 const day=i=>'<li class="'+(i===1?'s6 ':'')+'t p k"><b>'+i+'</b></li>',mon='<section><h3>Detsember</h3><ol class="wd74">'+'<li>E</li>'.repeat(7)+'</ol><ol class="dd74">'+Array.from({length:31},(_,i)=>day(i+1)).join('')+'</ol><ul>'+'<li class="kn"><b>31.</b> ülestõusmispühade 1. püha</li>'.repeat(4)+'</ul></section>';
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 v-trykised"><main class="in"><section id="tr34" data-osa="kalender" data-id="47" data-csrf="x"><button type="button" id="tk43">Fail</button><p id="ts43"></p></section><div class="pv34 kalender34"><article class="sh34 ka74 peetri34"><div class="kw74"><header><div><h2>2027</h2><p>Kolde Selver</p></div></header><div class="km74">'+mon.repeat(12)+'</div><footer><p><i class="t"></i>Telli tainas: E, K, R<small>jahutatud tainas kuni 15.05</small></p><p><i class="p"></i>Püha<small>x</small></p><p><i class="k"></i>Kampaania algab<small>x</small></p></footer></div></article></div></main>');
 for(const f of ['os-trykis-v203400','os-trykis3-v204500','os-kalender-v207400'])await p.addStyleTag({url:A+f+'.css'});
 const r=await p.evaluate(()=>{const B=e=>e.getBoundingClientRect(),bad=[],S=[...document.querySelectorAll('.km74 section')];S.forEach((s,i)=>{const e=B(s.querySelector('ul')).bottom,n=S[i+3]?B(S[i+3]).top:B(document.querySelector('.kw74 footer')).top;if(e>n+1)bad.push(i+': '+Math.round(e-n));});const b=document.querySelector('.dd74 b'),x=B(b);if(Math.abs(x.width-x.height)>.6)bad.push('circle');const s=B(document.querySelector('.ka74'));if(Math.abs(s.height/s.width-420/297)>.01)bad.push('A3');return bad;});assert(!r.length,'month '+r);
 await p.addScriptTag({url:A+'os-trykikoda-v204500.js'});const [d]=await Promise.all([p.waitForEvent('download'),p.click('#tk43')]),m=/TrimBox\[([\d. ]+)\]/.exec(fs.readFileSync(await d.path(),'latin1'))[1].split(' ').map(Number);
 assert(Math.round((m[2]-m[0])/72*25.4)===297&&Math.round((m[3]-m[1])/72*25.4)===420,'A3 '+m);assert(!er.length,'errors '+er);await p.close();
});
await test('v20.41: Taigna tellimine with glued files (?kiire=1) — the same CSS rules, the same page, no script error; Peetri and Pappa styles stay',async()=>{
 const load=async q=>{const c=await browser.newContext({viewport:{width:1280,height:800},serviceWorkers:'block'}),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));
  await p.goto(BASE+'dough.php?kiire='+q,{waitUntil:'load'});
  const get=()=>p.evaluate(()=>({rules:[...document.styleSheets].filter(s=>s.ownerNode.tagName==='LINK').flatMap(s=>[...s.cssRules].map(x=>x.cssText)),text:document.body.innerText.replace(/\d+/g,'0'),files:document.querySelectorAll('link[rel=stylesheet],script[src]').length}));
  let r=null,same=0;for(let i=0;i<15&&same<3;i++){await p.waitForTimeout(500);const x=await get();same=r&&x.text===r.text?same+1:0;r=x;}
  await c.close();return {...r,er};};
 const a=await load(0),b=await load(1);
 assert(a.files>30&&b.files<=4,'files '+a.files+' '+b.files);assert(a.rules.length>200&&a.rules.join()===b.rules.join(),'css rules differ '+a.rules.length+' / '+b.rules.length);
 assert(a.text.length>100&&a.text===b.text,'page differs: '+a.text.slice(0,200)+' <> '+b.text.slice(0,200));assert(!b.er.length,'errors '+b.er);
});
await test('v20.38: pizzeria screen — four digits first, then the parts one after another by the clock of the server; the internet may go; old JavaScript only',async()=>{
 const js=await (await fetch(BASE+'assets/ekraan-v203800.js')).text();assert(!/=>|\?\.|\?\?|`|\b(let|const|async|await)\b/.test(js.replace(/\/\*[\s\S]*?\*\//g,'')),'new syntax');
 for(const vp of [{width:1920,height:1080},{width:1080,height:1920},{width:1366,height:768}]){
  const c=await browser.newContext({viewport:vp,serviceWorkers:'block'}),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));let net=true,paired=false;
  const card='<li><img src="assets/reel-v1883/mafioso.webp" alt=""><b>Primavera Vegetariana</b><p>Küüslauk, Kebab, Juust, Peekon, Hakkliha, Salaami, Jalapeno, Šampinjonid</p><strong>17,20 €</strong></li>';
  const L=[{s:2,a:'',b:'',d:'all',to:'',h:'<section class="pz"><header><h1>Pitsad</h1></header><ul>'+card.repeat(8)+'</ul><footer>x<span>1 / 1</span></footer></section>'},{s:2,a:'11:00',b:'15:00',d:'er',to:'',h:'<section class="tx"><h1>Lõuna</h1></section>'},{s:2,a:'',b:'',d:'all',to:'',h:'<section class="tx"><h1>Pere</h1></section>'}];
  const sat=Date.UTC(2026,11,26,12)/1000,mon=Date.UTC(2026,11,28,12)/1000;let now=sat;
  await p.route(/tv\.php\?(nr|j)=/,r=>{const u=r.request().url();if(!net)return r.abort();const J=o=>r.fulfill({contentType:'application/json',body:JSON.stringify(o)});
   if(/nr=uus/.test(u))return J({n:'4821',t:'a'});if(/nr=/.test(u)){paired=true;return J({c:'e0123456789abcdef'});}return J({v:'1',now,br:'peetri',logo:'assets/reel-v1883/peetri-logo-green.png',l:L});});
  await p.route(/tv\.php\?c=e0123456789abcdef$/,async r=>{const x=await r.fetch({url:BASE+'tv.php'});r.fulfill({response:x,body:(await x.text()).replace('data-c=""','data-c="e0123456789abcdef"')});});
  await p.goto(BASE+'tv.php');await p.waitForFunction(()=>document.querySelector('.pr h1')?.textContent==='4821');await p.waitForURL(/c=e0123456789abcdef/,{timeout:9000});
  await p.waitForSelector('.kiht.on .pz');await p.waitForTimeout(900);
  const r=await p.evaluate(()=>({n:document.querySelectorAll('.pz li').length,cut:[...document.querySelectorAll('.pz li,.pz section,#lava')].filter(e=>e.scrollHeight>e.clientHeight+2||e.scrollWidth>e.clientWidth+2).length,out:[...document.querySelectorAll('.pz li')].some(e=>{const b=e.getBoundingClientRect();return b.right>innerWidth||b.bottom>innerHeight;})}));
  assert(r.n===8&&!r.cut&&!r.out,'cards '+vp.width+' '+JSON.stringify(r));assert(await p.$$eval('.pz li',e=>e.every(x=>{const s=x.querySelector('strong').getBoundingClientRect(),i=x.querySelector('img').getBoundingClientRect(),b=x.querySelector('b').getBoundingClientRect();return getComputedStyle(x).backgroundColor==='rgba(0, 0, 0, 0)'&&s.bottom<=i.bottom&&s.bottom<=b.top;})),'20.86: no white box, the price on the pizza');net=false;
  const seen=new Set();for(let i=0;i<16;i++){await p.waitForTimeout(300);(await p.$$eval('.kiht.on h1',e=>e.map(x=>x.textContent))).forEach(x=>seen.add(x));}
  assert([...seen].sort().join()==='Pere,Pitsad','Saturday without internet: '+[...seen]);
  if(vp.width===1920){net=true;now=mon;await p.reload();await p.waitForFunction(()=>[...document.querySelectorAll('.kiht.on h1')].some(e=>e.textContent==='Lõuna'),null,{timeout:9000});}
  if(vp.width!==1366){net=true;await p.unroute(/tv\.php\?c=e0123456789abcdef$/);const T=vp.height>vp.width;
   await p.route(/tv\.php\?failid/,async r=>{const x=await r.fetch({url:BASE+'tv.php'});r.fulfill({response:x,headers:{'content-type':'text/html'},body:'<!doctype html><body data-c="x" data-id="47" data-nimi="kolde"><button id="koik" disabled></button><p id="seis"></p><ul id="failid"></ul><script src="assets/ekraan-failid-v203800.js"></script>'});});
   await p.goto(BASE+'tv.php?failid=1'+(T?'&pysti=1':''));await p.waitForFunction(()=>/^Valmis: 3 faili\.$/.test(document.getElementById('seis').textContent),null,{timeout:20000});
   const z=await p.evaluate(async()=>{const i=document.querySelector('li img');await i.decode();const c=document.createElement('canvas');c.width=i.naturalWidth;c.height=i.naturalHeight;const g=c.getContext('2d');g.drawImage(i,0,0);const d=g.getImageData(0,0,c.width,c.height).data;let red=0,yel=0;for(let k=0;k<d.length;k+=400){if(d[k]>120&&d[k+1]<90&&d[k+2]<70)red++;if(d[k]>240&&d[k+1]>195&&d[k+2]<40)yel++;}return [c.width,c.height,red,yel,document.querySelector('li a').download];});
   assert(z[0]===vp.width&&z[1]===vp.height&&z[2]>100&&z[3]>2000&&z[4]==='kolde-01.jpg','ready picture '+z);}
  assert(paired&&!er.length,er.join(' | '));await c.close();}
});
await test('v21.0.49: a USB stick for an old TV — one plain MP4 of the kava, a part with hours stays out until ticked, TV colours, no wider than 390 px',async()=>{
 const c=await browser.newContext({viewport:{width:390,height:844},serviceWorkers:'block'}),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));
 const L=[{s:4,a:'',b:'',d:'all',to:'',h:'<section class="tx"><h1>Pitsad</h1></section>'},{s:4,a:'11:00',b:'15:00',d:'er',to:'',h:'<section class="tx"><h1>Lõuna</h1></section>'}];
 const body='<!doctype html><link rel="stylesheet" href="assets/ekraan-failid-v203800.css"><body data-c="x" data-id="47" data-nimi="kolde" data-paev="2026-12-30"><main><section class="usb"><div class="nupud"><button id="tee" disabled>Tee video</button><p id="vseis"></p></div><div id="valmis" hidden><video muted></video><a class="nupp">Laadi video alla</a></div></section><button id="koik" disabled>x</button><p id="seis"></p><ul id="failid"></ul></main><script src="assets/ekraan-failid-v203800.js"></script>';
 await p.route(/tv\.php\?j=/,r=>r.fulfill({contentType:'application/json',body:JSON.stringify({v:'1',now:0,br:'peetri',l:L})}));
 await p.route(/tv\.php\?failid/,r=>r.fulfill({contentType:'text/html; charset=utf-8',body}));
 await p.goto(BASE+'tv.php?failid=1');await p.waitForSelector('#tee:not([disabled])',{timeout:20000});
 const on=await p.$$eval('li label',e=>e.map(x=>x.textContent+' '+x.querySelector('input').checked));assert(on.join('|')==='Videosse true|Videosse (E–R 11:00–15:00) false',on.join('|'));
 const make=async()=>{await p.click('#tee');await p.waitForFunction(()=>!document.getElementById('tee').disabled,null,{timeout:60000});return p.textContent('#vseis');};
 const t1=await make();assert(/^Video on valmis: 10 min 0 s, \d+ MB\. Kava kordub videos 150 korda\.$/.test(t1),t1);
 const z=await p.evaluate(async()=>{
  const a=document.querySelector('#valmis a'),b=await (await fetch(a.href)).arrayBuffer(),d=new DataView(b),T=[];let i=0;while(i<b.byteLength){T.push(new TextDecoder().decode(new Uint8Array(b,i+4,4)));i+=d.getUint32(i);}
  const v=document.querySelector('#valmis video');if(v.readyState<2)await new Promise(r=>{v.onloadeddata=r;});await new Promise(r=>{v.onseeked=r;v.currentTime=301.5;});
  const k=document.createElement('canvas');k.width=v.videoWidth;k.height=v.videoHeight;const g=k.getContext('2d');g.drawImage(v,0,0);
  return {T:T.join(),name:a.download,w:k.width,h:k.height,sec:v.duration,px:Array.from(g.getImageData(8,8,1,1).data),wide:document.documentElement.scrollWidth};});
 assert(z.T==='ftyp,moov,mdat'&&z.name==='kolde-2026-12-30.mp4'&&z.w===1920&&z.h===1080&&Math.abs(z.sec-600)<.1&&z.wide===390,JSON.stringify(z));
 assert(Math.abs(z.px[0]-255)<8&&Math.abs(z.px[1]-210)<8&&z.px[2]<12,'the yellow of the brand '+z.px);
 await p.locator('li input').nth(1).check();const t2=await make();assert(/ 75 korda/.test(t2),t2);
 for(const x of await p.$$('li input'))await x.uncheck();await p.click('#tee');const t3=await p.textContent('#vseis');assert(/Vali vähemalt üks osa/.test(t3),t3);
 assert(!er.length,er.join(' | '));await c.close();
});
await test('v20.44: screens side by side — two screens opened at different moments change on the same second; a tap in the preview shows the next part',async()=>{
 const c=await browser.newContext({viewport:{width:1280,height:720},serviceWorkers:'block'}),er=[];
 const feed=n=>({v:n,br:'peetri',y:2,logo:'assets/reel-v1883/peetri-logo-green.png',l:[1,2,3].map(i=>({s:9,a:'',b:'',d:'all',to:'',h:'<section class="tx"><h1>'+n+i+'</h1></section>'}))});
 const open=async(n,eel)=>{const p=await c.newPage();p.on('pageerror',e=>er.push(e.message));
  await p.addInitScript(()=>{window.__t=[];let was='';setInterval(()=>{const e=document.querySelector('.kiht.on:last-child h1'),x=e?e.textContent:'';if(x&&x!==was){was=x;window.__t.push([Date.now(),x]);}},20);});
  await p.route(/tv\.php\?j=/,r=>r.fulfill({contentType:'application/json',body:JSON.stringify({...feed(n),now:Date.now()/1000+7200})}));
  await p.route(/tv\.php\?c=/,async r=>{const x=await r.fetch({url:BASE+'tv.php'});r.fulfill({response:x,body:(await x.text()).replace('data-c=""','data-c="e0123456789abcdef"').replace('data-eel=""','data-eel="'+eel+'"')});});
  await p.goto(BASE+'tv.php?c=e0123456789abcdef');return p;};
 const a=await open('A','');await a.waitForTimeout(700);const b=await open('B','');await b.waitForTimeout(9500);
 const A=(await a.evaluate(()=>window.__t)).slice(1),B=(await b.evaluate(()=>window.__t)).slice(1);
 assert(B.length>=3,'too few changes '+B.length);for(const [t,x] of B){const y=A.find(z=>Math.abs(z[0]-t)<600);assert(y&&y[1][1]===x[1],'not together: '+x+' '+t+' '+JSON.stringify(A));}
 const q=await open('C','2');await q.waitForFunction(()=>window.__t.length>0);const n0=await q.evaluate(()=>window.__t[window.__t.length-1][1]);await q.mouse.click(600,300);await q.waitForTimeout(400);
 assert(n0!==await q.evaluate(()=>window.__t[window.__t.length-1][1]),'a tap shows the next one');assert(!er.length,er.join(' | '));await c.close();
});
await test('v20.44: Robinsoni OS — own order of Täna by arrows also after the live refresh, picture of a day with and without money is saved, nothing wider than 360 px',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}}),er=[],A=BASE+'assets/';p.on('pageerror',e=>er.push(e.message));await p.goto(A+'os-tana-v204200.css');
 const li=k=>'<li><label><input type="checkbox" name="on[]" value="'+k+'" checked>'+k+'</label><span hidden><button type="button" data-m42="-1">↑</button><button type="button" data-m42="1">↓</button></span></li>';
 const form='<details class="panel wide mu42 fd10" id="muuda42"><summary><h2>Muuda seda lehte</h2></summary><form method="post"><p>x</p><ul>'+['raha','pitseeriad','kokku'].map(li).join('')+'</ul><div class="ac42"><button type="submit" class="primary">Salvesta</button></div></form></details>';
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 org67"><main class="in">'+form+'<section class="panel wide pp42"><div class="pv42"><canvas width="1080" height="1350"></canvas><div><label class="ck42"><input type="checkbox" id="ilma42">Ilma rahata</label><button type="button" class="primary" data-s42>Salvesta pilt</button><button type="button" data-j42 hidden>Jaga</button><p role="status"></p></div></div></section></main>');
 await p.evaluate(a=>{document.querySelector('.pv42').dataset.p42=JSON.stringify({date:'Reede, 25.12.2026',name:'Peetri Pizza',m:'1 436 €',pc:2,vs:'võrreldes eelmise nädalaga',n:87,p:112,top:'Pepperoni',topn:25,pic:a+'reel-v1883/mafioso.webp',pappa:0,tile:1,logo:a+'peetri-logo-green-v19480.png',r:[['Kolde Selver','875 €','53 tell.'],['Kose','561 €','34 tell.']],fonts:[a+'reklaam-v203700/reklaam-pealkiri.woff2',a+'reklaam-v203700/reklaam-tekst.woff2'],file:'paev-2026-12-25'});},A);
 for(const f of ['os-base-a-v19650','os-base-b-v19650','os-tana-v204200'])await p.addStyleTag({url:A+f+'.css'});await p.addScriptTag({url:A+'os-tana-v204200.js'});
 const order=()=>p.$$eval('.mu42 input[type=checkbox]',e=>e.map(x=>x.value).join());
 await p.click('.mu42 summary');await p.waitForSelector('[data-m42="1"]:visible');await p.click('.mu42 li:nth-child(1) [data-m42="1"]');assert(await order()==='pitseeriad,raha,kokku','down '+await order());
 assert(await p.isDisabled('.mu42 li:first-child [data-m42="-1"]')&&await p.isDisabled('.mu42 li:last-child [data-m42="1"]'),'ends');
 await p.evaluate(h=>{document.querySelector('.mu42').outerHTML=h;},form);await p.click('.mu42 summary');await p.waitForSelector('[data-m42="1"]:visible');await p.click('.mu42 li:nth-child(3) [data-m42="-1"]');assert(await order()==='raha,kokku,pitseeriad','after the refresh '+await order());
 const sum=()=>p.evaluate(()=>{const d=document.querySelector('.pv42 canvas').getContext('2d').getImageData(0,180,1080,340).data;let n=0;for(let i=0;i<d.length;i+=40)if(d[i]>240&&d[i+1]>240&&d[i+2]>240)n++;return n;});
 await p.waitForFunction(()=>document.querySelector('.pv42 canvas').getContext('2d').getImageData(540,700,1,1).data[3]===255,null,{timeout:9000});const w=await sum();
 const [d]=await Promise.all([p.waitForEvent('download'),p.click('[data-s42]')]);assert(/^paev-2026-12-25.*\.jpg$/.test(d.suggestedFilename()),d.suggestedFilename());
 await p.check('#ilma42');const o=await sum();assert(w>300&&o!==w,'money '+w+' '+o);
 assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'wider than the phone');assert(!er.length,er.join(' | '));await p.close();
});
await test('v20.38: pizzeria screen keeps its files — without the internet a stored picture comes from the screen, also in pieces, and what the kava no longer has is removed',async()=>{
 const c=await browser.newContext(),p=await c.newPage();await p.goto(BASE+'tv.php?eel=2');
 const r=await p.evaluate(async()=>{const g=await navigator.serviceWorker.register('ekraan-sw-v203800.js',{scope:'./tv.php'});await new Promise(ok=>{(function w(){if(g.active&&navigator.serviceWorker.controller)ok();else setTimeout(w,50);})();});
  const send=async(L,n)=>{g.active.postMessage({failid:L});for(let i=0;i<80;i++){await new Promise(r=>setTimeout(r,50));const k=(await (await caches.open('pp-ekraan-1')).keys()).map(x=>x.url.split('/').pop());if(k.length===n)return k.join();}return 'aeg';};
  return [g.scope.split('/').pop(),await send(['assets/reel-v1883/mafioso.webp','https://example.org/x.png','assets/reel-v1883/peetri.webp'],2),await send(['assets/reel-v1883/mafioso.webp'],1)];});
 assert(r.join(' ')==='tv.php mafioso.webp,peetri.webp mafioso.webp',r.join(' '));await c.setOffline(true);
 const q=await p.evaluate(async()=>{const a=await fetch('assets/reel-v1883/mafioso.webp',{headers:{Range:'bytes=8-11'}});return a.status+' '+await a.text()+' '+await fetch('assets/reel-v1883/peetri.webp').then(()=>'yes',()=>'no');});
 assert(q==='206 WEBP no',q);await c.close();
});
await test('v19.62: Boonused as a pizza of 10 slices — photo for the slices the customer has, ×N, half slices, full pizza at 10+, rules when idle, nothing wider than the phone',async()=>{
 for(const vp of [{width:1180,height:700},{width:375,height:812}]){
  const p=await page(browser,{viewport:vp});let bal=2.5;
  await p.route('**/api/bonus-v1843.php*',r=>{const u=r.request().url(),d=r.request().postData()||'';const J=o=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(o)});
   if(/a=state/.test(u))return J({ok:true,enabled:true,connected:true});if(/a=invoices/.test(u))return J({ok:true,closed:[],open:[]});if(/a=today/.test(u))return J({ok:true,earn:0,slices:0,spend:0,pizzas:0});
   if(/customer/.test(d))return J({ok:true,name:'Mari',balance:bal,pizzas:Math.floor(bal/10),per_pizza:10});return J({ok:true});});
  await p.goto(url);await p.waitForTimeout(1200);
  await p.evaluate(()=>{document.querySelectorAll('.page.active').forEach(x=>x.classList.remove('active'));document.getElementById('pp1775-bonus-page').classList.add('active')});
  await p.waitForTimeout(300);
  assert(await visible(p,'.pp19620-rules'),'rules not shown when idle');
  await p.evaluate(()=>window.PP1843Bonus.open('abc123XYZ'));await p.waitForTimeout(800);
  let r=await p.evaluate(()=>({n:document.querySelector('.pp19620-row b').textContent,cuts:document.querySelectorAll('.pp19620-cut').length,img:!!document.querySelector('.pp19620-svg image'),clip:document.querySelector('.pp19620-svg clipPath path')?.getAttribute('d')||'',left:document.querySelector('.pp19620-left')?.textContent||'',w:document.documentElement.scrollWidth,rules:getComputedStyle(document.querySelector('.pp19620-rules')).display}));
  assert(r.n==='×2,5','half slices: '+r.n);assert(r.cuts===10&&r.img&&r.clip,'pizza wrong '+JSON.stringify(r));assert(/Veel 7,5 lõiku/.test(r.left),'left text '+r.left);
  assert(r.rules==='none','rules stay while serving a customer');assert(r.w<=vp.width,vp.width+': wider than the screen '+r.w);
  bal=23;await p.evaluate(()=>window.PP1843Bonus.open('abc123XYZ'));await p.waitForTimeout(800);
  r=await p.evaluate(()=>({n:document.querySelector('.pp19620-row b').textContent,full:!!document.querySelector('.pp19620-svg clipPath circle'),free:document.querySelector('.pp1899b-free')?.textContent||''}));
  assert(r.n==='×23'&&r.full&&/2 tasuta pitsat/.test(r.free),'10+ wrong '+JSON.stringify(r));
  bal=0;await p.evaluate(()=>window.PP1843Bonus.open('abc123XYZ'));await p.waitForTimeout(800);
  assert(await p.evaluate(()=>!document.querySelector('.pp19620-svg image')&&/×0/.test(document.querySelector('.pp19620-row').textContent)),'empty pizza wrong');
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v20.22: courier card says in how many minutes the Wolt courier comes; pre-order only the time; not on kaasa or without a promise',async()=>{
 for(const vp of [{width:1280,height:800},{width:390,height:844}]){
 const p=await page(browser,{viewport:vp});const t=Date.now(),W=m=>({pickup:t+m*60000,drop:t+(m+15)*60000});
 const list=[{...liveOrder(1,'active'),serving:'delivery',customerName:'A Kuller',wolt:W(12)},{...liveOrder(2,'active'),serving:'delivery',customerName:'B Hiljem',wolt:W(200)},
  {...liveOrder(3,'active'),serving:'takeAway',customerName:'C Kaasa',wolt:W(12)},{...liveOrder(4,'active'),serving:'delivery',customerName:'D Ilma',wolt:null},{...liveOrder(5,'active'),serving:'delivery',customerName:'E Seisab',wolt:W(-3)}];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:list,updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 await p.waitForFunction(()=>document.querySelectorAll('#activeOrders .pp1874-wolt').length===3,null,{timeout:15000});
 if(vp.width<600){await p.click('[data-pp109-tab="active"]');await p.waitForTimeout(500);}
 const r=await p.evaluate(()=>[...document.querySelectorAll('#activeOrders .ordercard[data-order-id]')].map(c=>{const e=c.querySelectorAll('.pp1874-wolt'),b=e[0]&&e[0].getBoundingClientRect(),q=c.getBoundingClientRect();
  return {id:parseInt(c.dataset.orderId.slice(5),16),n:e.length,t:e[0]?e[0].textContent.replace(/\u00a0/g,' '):'',in:!e[0]||(b.height>0&&b.left>=q.left&&b.right<=q.right)}}));
 const of=i=>r.find(x=>x.id===i)||{};
 assert(r.length===5&&r.every(x=>x.in&&x.n<=1),vp.width+': '+JSON.stringify(r));
 assert(/^Kuller umbes 1[12] min pärast · \d\d:\d\d$/.test(of(1).t),'minutes: '+JSON.stringify(r));
 assert(/^Kuller umbes \d\d:\d\d$/.test(of(2).t)&&/^Kuller umbes \d\d:\d\d$/.test(of(5).t),'time only: '+JSON.stringify(r));
 assert(of(3).n===0&&of(4).n===0,'line on a wrong card: '+JSON.stringify(r));
 if(process.env.SHOT)await p.screenshot({path:process.env.SHOT+'-'+vp.width+'.png'});
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v19.66: cards — swap on the name line (19.78), then «+ X», then «− X»; Wolt line (20.22); same + / − order in Valmis · üle antud and on the ticket',async()=>{
 const p=await page(browser);const o1={...liveOrder(1,'new'),serving:'delivery',customerAddress:'Sõle tn, Tallinn',wolt:{pickup:Date.now()+600000,drop:Date.now()+960000},items:[['Peetri Pepperone (large) — Põhi: thin; Juust: Mozzarella; Kaste: BBQ kaste; Ilma: sibul, paprika; Lisandid: 2x pepperoni, jalapeno',1],['Vesi',1]]};
 await p.addInitScript(fakePrint);
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const seen=await p.evaluate(()=>{const c=[...document.querySelectorAll('#ordersPage .ordercard')].find(x=>x.getClientRects().length&&/Peetri Pepperone/.test(x.textContent));if(!c)return null;
  return [...c.querySelectorAll('.pp177-mod:is(.pp1728-plus,.pp1728-minus)')].filter(x=>x.getClientRects().length).map(x=>{const b=x.getBoundingClientRect();return {k:x.classList.contains('pp1728-plus')?'+':'-',y:Math.round(b.top),x:Math.round(b.left)}}).sort((a,b)=>a.y-b.y||a.x-b.x).map(v=>v.k).join('');});
 assert(seen,'no LIVE card');assert(/^\++-+$/.test(seen)&&seen.includes('+')&&seen.includes('-'),'chips not + then −: '+seen);
 // 19.78 owner 23.12 «светофор»: the swap is no longer a yellow chip in the + / − row, it stands on the name line (calm outline)
 const sw=await p.evaluate(()=>{const c=[...document.querySelectorAll('#ordersPage .ordercard')].find(x=>x.getClientRects().length&&/Peetri Pepperone/.test(x.textContent));
  const n=c.querySelector('.pp177-name[data-pp19780-swap]');const a=n?getComputedStyle(n,'::after'):null;const wolt=c.querySelector('.pp1874-wolt');
  return {inRow:[...c.querySelectorAll('.pp177-mods>.pp1870-cheese')].filter(x=>x.getClientRects().length).length,swap:n?n.dataset.pp19780Swap.replace(/\u00a0/g,' '):null,name:n?n.textContent:null,
   after:a?a.content.replace(/\u00a0/g,' '):null,bg:a?a.backgroundColor:null,wolt:!!wolt&&!!wolt.getClientRects().length};});
 assert(sw.swap==='⇄ JUUST MOZZARELLA   ⇄ KASTE BBQ'&&/JUUST MOZZARELLA/.test(sw.after||''),'swap not on the name line: '+JSON.stringify(sw));
 assert(sw.inRow===0&&sw.name==='Peetri Pepperone','swap still in the + / − row or name text changed: '+JSON.stringify(sw));
 assert(sw.bg==='rgb(255, 255, 255)','swap chip not calm: '+JSON.stringify(sw));
 assert(sw.wolt,'Wolt line missing (20.22)');
 await p.evaluate(o=>window.PPPrint169.printManual({id:o.id,number:o.number,created:Date.now(),items:o.items}),o1);
 await p.waitForFunction(()=>window.__printed.length===1,null,{timeout:5000});
 const html=await p.evaluate(()=>window.__printed[0]);const iP=html.indexOf('jalapeno'),iM=html.indexOf('sibul');
 assert(iP>0&&iM>0&&iP<iM,'ticket: + lines not before − lines');
 const ok=await p.evaluate(async()=>{const t=Date.now(),iso=ms=>new Date(ms).toISOString();
  const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},
   body:JSON.stringify({key:'demo:demo-19660',handed_at:iso(t-60e3),order:{number:'261220-9',customerName:'Pluss Klient',amount:14.5,serving:'takeAway',payment:'online',
    created_at:iso(t-40*60e3),ready_at:iso(t-10*60e3),items:[['Peetri Pepperone (large) — Põhi: thin; Ilma: sibul; Lisandid: jalapeno',1]]}})});
  return (await r.json()).ok;});
 assert(ok,'could not save a handed-over order');
 await p.reload();await p.waitForTimeout(3000);
 const v=await p.evaluate(()=>{const c=[...document.querySelectorAll('#pp1868-month .pp19780-handed')].find(x=>/Pluss Klient/.test(x.textContent));return c?[...c.querySelectorAll('.pp177-mod:is(.pp1728-plus,.pp1728-minus)')].filter(x=>x.getClientRects().length).map(x=>[x.getBoundingClientRect(),x.classList.contains('pp1728-plus')?'+':'-']).sort((a,b)=>Math.round(a[0].top-b[0].top)||a[0].left-b[0].left).map(v=>v[1]).join(''):null;});
 assert(v==='+-','Valmis · üle antud order: '+v);
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.70: cards pack — action row sticky only on a tall card, quieter sum, halves «Pool ja pool» with + / −, wider size chip, no orange mark, ALLERGIA strip and black ticket line',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});await p.addInitScript(fakePrint);
 const HALF='Half and half (large) — Põhi: thin; ½: Margherita + Jalapeño; ½: Pepperoni − Sibul';
 const big=[];for(let i=0;i<9;i++)big.push(['Peetri (large) — Põhi: thin; Ilma: sibul; Lisandid: jalapeno, oliivid #'+i,1]);
 const o1={...liveOrder(1,'new'),note:'Allergia: pähklid! Helista',items:[[HALF,1],['Hawaii (large) — Põhi: whole grain',1]]};
 const o2={...liveOrder(2,'new'),items:big},o3={...liveOrder(3,'new'),note:'Palun ilma sibulata',items:[['Margherita (small) — Põhi: thin',1]]};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1,o2,o3],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3000);
 const r=await p.evaluate(()=>{const card=n=>[...document.querySelectorAll('#ordersPage .ordercard')].find(c=>c.getClientRects().length&&(c.dataset.orderId||'').endsWith(n));
  const c1=card('1'),c2=card('2'),c3=card('3');const pos=c=>getComputedStyle(c.querySelector('.cardfoot')).position;
  const half=[...c1.querySelectorAll('.pp19210-half')].map(h=>({mark:h.querySelector('.pp19680-half-mark')?.textContent,name:h.querySelector('b')?.textContent,plus:h.querySelector('.pp19680-plus')?.textContent||'',minus:h.querySelector('.pp19680-minus')?.textContent||''}));
  const line=[...c2.querySelectorAll('.product-line')].find(l=>l.querySelector('.pp177-mods'));
  return {tall1:c1.classList.contains('pp19680-tall'),pos1:pos(c1),tall2:c2.classList.contains('pp19680-tall'),pos2:pos(c2),
   name:c1.querySelector('.pp177-name')?.textContent,half,code:c1.querySelector('.pp1755-fit')?.getBoundingClientRect().width,
   price:parseFloat(getComputedStyle(c1.querySelector('.cardfoot .price')).fontSize),shadow:getComputedStyle(line).boxShadow,
   strip:c1.querySelector(':scope>.pp19680-allergy')?.textContent||'',stripTop:c1.querySelector(':scope>.pp19680-allergy')?.getBoundingClientRect().top<c1.querySelector('.cardtop').getBoundingClientRect().top,
   none3:!c3.querySelector('.pp19680-allergy')};});
 assert(!r.tall1&&r.pos1==='relative'&&r.tall2&&r.pos2==='sticky','sticky rows: '+JSON.stringify(r));
 assert(r.name==='Pool ja pool'&&r.half.length===2&&r.half[0].mark==='½'&&r.half[0].name==='Margherita'&&r.half[0].plus==='+ Jalapeño'&&r.half[1].minus==='− Sibul','halves: '+JSON.stringify(r.half));
 assert(r.code>=86&&r.price<=21&&r.shadow==='none','chip/price/mark: '+JSON.stringify(r));
 assert(/^⚠ ALLERGIA · PÄHKLID$/.test(r.strip)&&r.stripTop&&r.none3,'allergy strip: '+JSON.stringify(r));
 await p.evaluate(o=>window.PPPrint169.printManual({id:o.id,number:o.number,created:Date.now(),note:o.note,items:o.items}),o1);
 await p.waitForFunction(()=>window.__printed.length===1,null,{timeout:5000});
 const html=await p.evaluate(()=>window.__printed[0]);
 assert(/class="allergy hard"/.test(html)&&/Pool ja pool/.test(html),'ticket: no black ALLERGIA line / Pool ja pool');
 const soft=await p.evaluate(o=>window.PPPrint169.html({id:o.id,number:o.number,created:Date.now(),note:o.note,items:o.items}),o3);
 assert(/class="allergy"/.test(soft)&&!/allergy hard/.test(soft),'«ilma» alone must not be the black line');
 const roll=await p.evaluate(()=>['Kebabirull kanaga (small)','Kebabirull veisega (large)','Kebabirull väike kanaga'].map(t=>window.PPOrderInfo.food(t)));
 assert(roll[0].title==='VÄIKE'&&roll[0].name==='Kebabirull kanaga'&&roll[1].title==='SUUR'&&roll[1].name==='Kebabirull veisega'&&roll[2].name==='Kebabirull kanaga','roll size: '+JSON.stringify(roll)); // owner 20.12 «Rull тоже есть маленький и большой»
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v20.99: ready time stays inside the box on 58 mm with the wide Windows font (KULLERIGA, KOHAPEAL, pre-order)',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForFunction(()=>window.PPPrint169,null,{timeout:15000});
 const T=await p.evaluate(()=>{const n=Date.now(),o={id:'live-w',number:'261227-1',created:n,deadline:n+9e5,startAt:n+3e5,customerName:'Mari Tamm',items:[['Margherita (large)',1]]};return [{serving:'delivery'},{serving:'takeAway',dineIn:true},{serving:'takeAway'},{serving:'delivery',preorder:true}].map(x=>window.PPPrint169.html({...o,...x}))});
 // Arial Black is not on Linux: letter-spacing makes KULLERIGA as wide as on the real ticket (~95 px).
 for(const [i,t] of T.entries())for(const w of [166,182]){const q=await browser.newPage({viewport:{width:w,height:700}});await q.emulateMedia({media:'print'});
  await q.setContent(t.replace('</style>','.type{letter-spacing:.13em!important}.due b,.pre-row{letter-spacing:.09em!important}</style>'));
  const r=await q.evaluate(()=>{const m=document.querySelector('.meta'),b=m.getBoundingClientRect(),ty=document.querySelector('.type').getBoundingClientRect(),d=document.querySelector('.due').getBoundingClientRect();return {type:ty.width,out:[...m.querySelectorAll('.due b,.pre-row b')].map(e=>e.getBoundingClientRect().right-b.right),hit:d.top<ty.bottom-2&&d.left<ty.right}});
  if(i===0)assert(r.type>=92,'test font is too narrow to prove anything: '+r.type);
  assert(r.out.length===(i===3?2:1)&&r.out.every(x=>x<=-3)&&!r.hit,'ticket '+i+' at '+w+' px: '+JSON.stringify(r));await q.close();}
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.77: pre-order ticket — time not cut on 58 mm (two-row box), ½ and ⇄ signs black on white',async()=>{
 const p=await page(browser);await p.goto(url);await p.waitForFunction(()=>window.PPPrint169,null,{timeout:15000});
 const t=await p.evaluate(()=>{const n=Date.now();return window.PPPrint169.html({id:'live-pre',number:'261223-2',created:n,customerName:'Viktor Tenosaar',serving:'takeAway',preorder:true,deadline:n+7200e3,startAt:n+6000e3,items:[['Half and half (small) — Põhi: thin; ½: Margherita; ½: Francescana; Juust: mozzarella',1]]})});
 assert(/class="meta pre"/.test(t)&&/class="pre-row">ETTETELLIMUS · Alusta&nbsp;<b>\d\d:\d\d<\/b>/.test(t)&&!/class="start"/.test(t),'pre-order box rows');
 const q=await browser.newPage({viewport:{width:184,height:700}});await q.emulateMedia({media:'print'});await q.setContent(t);
 const r=await q.evaluate(()=>{const m=document.querySelector('.meta'),b=m.getBoundingClientRect(),out=[...m.querySelectorAll('.due b,.pre-row b')].map(e=>e.getBoundingClientRect().right-b.right);const s=getComputedStyle(document.querySelector('.mod.sg b'));return {out,bg:s.backgroundColor,fg:s.color}});
 assert(r.out.length===2&&r.out.every(x=>x<=0),'time cut at the right edge '+JSON.stringify(r.out));
 assert(r.bg==='rgb(255, 255, 255)'&&r.fg==='rgb(0, 0, 0)','sign still white on black '+JSON.stringify(r));
 await q.close();assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});

await test('v19.73: design — one font (Inter99) and sizes from the scale on the order screen, ready copy like a card in work (small grey sum next to «Üle antud»), empty «Valmis · üle antud» is one line, no list heading under the phone tabs',async()=>{
 const scale=[0,12,15,17,19,22,28,36];
 const look=()=>{const fam=new Set(),odd=[];document.querySelectorAll('#ordersPage *').forEach(e=>{if(!e.getClientRects().length||![...e.childNodes].some(n=>n.nodeType==3&&n.textContent.trim()))return;const s=getComputedStyle(e);fam.add(s.fontFamily.split(',')[0]);
   if(!e.closest('.pp1876-code,.pp1755-fit,.pp19250-gf'))odd.push(parseFloat(s.fontSize)+' '+e.className+' '+e.textContent.trim().slice(0,12));});return {fam:[...fam],odd}};
 const p=await page(browser,{viewport:{width:1280,height:800}});await p.goto(url);await p.waitForTimeout(3500);
 const a=await p.evaluate(look);
 assert(a.fam.length===1&&a.fam[0]==='Inter99','fonts: '+a.fam.join(','));
 const bad=a.odd.filter(x=>!scale.includes(parseFloat(x)));assert(!bad.length,'sizes off the scale: '+bad.slice(0,6).join(' | '));
 assert(await p.evaluate(()=>document.fonts.check('16px Inter99')),'Inter99 not loaded');
 const r=await p.evaluate(()=>{const c=document.querySelector('#pp1711-pickup article.pp112-done-card');if(!c)return null;const sum=c.querySelector('.pp1835-sum>strong'),b=c.querySelector('.pp154-handover');
  const sr=sum.getBoundingClientRect(),br=b.getBoundingClientRect();const m=document.getElementById('pp1868-month');
  return {fs:parseFloat(getComputedStyle(sum).fontSize),row:sr.right<=br.left&&sr.bottom>br.top&&sr.top<br.bottom,bh:br.height,pad:getComputedStyle(c).paddingTop,month:m?m.getBoundingClientRect().height:0,
   empty:m?!m.querySelector('.pp1868-day:not(.pp1868-today)'):false}});
 assert(r,'no ready copy in the OFFLINE examples');
 assert(r.fs<=20&&r.row&&r.bh>=50&&r.pad==='12px','ready copy: '+JSON.stringify(r));
 if(r.empty)assert(r.month<80,'empty Valmis · üle antud is '+r.month+' px high');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 const q=await page(browser,{viewport:{width:390,height:844},isMobile:true,hasTouch:true});await q.goto(url);await q.waitForTimeout(3500);
 const m=await q.evaluate(()=>({head:[...document.querySelectorAll('#ordersPage .columns .section-head')].some(h=>h.getClientRects().length),tabs:!!document.querySelector('.pp109-mobile-tabs').getClientRects().length,
  timer:[...document.querySelectorAll('#ordersPage .pp1728-due')].filter(d=>d.getClientRects().length).every(d=>d.scrollWidth<=d.clientWidth+1),
  start:[...document.querySelectorAll('#ordersPage .cardfoot button.accept')].filter(b=>b.getClientRects().length).every(b=>b.scrollWidth<=b.clientWidth+1)}));
 assert(m.tabs&&!m.head,'phone list heading: '+JSON.stringify(m));assert(m.timer&&m.start,'phone timer/Alusta overflow: '+JSON.stringify(m));
 const b=await q.evaluate(look);assert(b.fam.length===1&&b.fam[0]==='Inter99','phone fonts: '+b.fam.join(','));
 assert(!q.errors.length,q.errors.join(' | '));await q.ctx.close();
});
await test('v19.68: «Kodulehel KINNI» sits next to the dot and the clock, covers no header button; time bars are not animated (no layout every frame)',async()=>{
 for(const vp of [{width:1280,height:800},{width:1024,height:700}]){
  const p=await page(browser,{viewport:vp});
  await p.route('**/api/site-control-v1884.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pause_on:true,otsas_on:false,site:{closed:true}})}));
  await p.goto(url);await p.waitForSelector('#pp1884-chip.pp19680-row');await p.waitForTimeout(600);
  const r=await p.evaluate(()=>{const c=document.getElementById('pp1884-chip'),cr=c.getBoundingClientRect(),hit=[];
   for(const b of document.querySelectorAll('header.topbar button, header.topbar #pp1964-dot, header.topbar #pp1722-clock')){if(b===c||!b.getClientRects().length)continue;const r=b.getBoundingClientRect();if(r.width&&r.left<cr.right-1&&r.right>cr.left+1&&r.top<cr.bottom-1&&r.bottom>cr.top+1)hit.push(b.id||b.className);}
   const d=document.getElementById('pp1964-dot');
   return {hit,next:c.nextElementSibling===d,pos:getComputedStyle(c).position,inHead:cr.top>=0&&cr.bottom<=document.querySelector('header.topbar').getBoundingClientRect().bottom,
    bars:document.getAnimations().filter(a=>a.transitionProperty==='width').length};});
  assert(!r.hit.length,vp.width+': chip covers '+r.hit.join(','));
  assert(r.next&&r.pos==='static'&&r.inHead,vp.width+': chip not next to the dot '+JSON.stringify(r));
  await p.waitForTimeout(4500);
  assert(await p.evaluate(()=>document.getAnimations().filter(a=>a.transitionProperty==='width').length)===0,'a width transition is still running');
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
 const p=await page(browser,{viewport:{width:390,height:844}});
 await p.route('**/api/site-control-v1884.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,pause_on:true,otsas_on:false,site:{closed:true}})}));
 await p.goto(url);await p.waitForSelector('#pp1884-chip.bar');
 assert(await p.evaluate(()=>getComputedStyle(document.getElementById('pp1884-chip')).position==='fixed'),'phone: chip is not the bar under the header');
 await p.ctx.close();
});
await test('v19.69: calmer sounds — Seaded offers Pehme/Tavaline/Vali (Pehme default), «Korda heli» 1 and 2 min, tap-click switch; every event kind plays without square-wave beeps; Alusta/Valmis tap clicks',async()=>{
 const p=await page(browser);
 await p.addInitScript(()=>{localStorage.setItem('pp-sound-v1','true');const A=window.AudioContext;window.__osc=[];const o=A.prototype.createOscillator;A.prototype.createOscillator=function(){const n=o.call(this);window.__osc.push(n);return n}});
 await p.goto(url);await late(p);
 await p.evaluate(()=>document.querySelector('#drawer [data-page="settings"]').click());await p.waitForTimeout(400);await tab(p,'heli');
 await p.click('#pp141-activate-sound');await p.waitForTimeout(1200);
 const s=await p.evaluate(()=>({opts:[...document.querySelectorAll('#pp141-sound-tone option')].map(o=>o.value).join(','),tone:window.PPSound.diagnostics().tone,state:window.PPSound.diagnostics().state,
  rep:document.getElementById('pp145-repeat-enabled').closest('label').textContent,tap:!!document.getElementById('pp19680-tap')?.checked}));
 assert(s.opts==='pehme,tavaline,vali','tones: '+s.opts);assert(s.tone==='pehme','default tone '+s.tone);
 assert(/1 ja 2 min/.test(s.rep)&&!/30/.test(s.rep),'repeat text: '+s.rep);assert(s.tap,'tap switch missing or off');
 assert(await visible(p,'#pp19680-tap'),'tap switch not visible in Seaded → Heli');
 if(s.state==='running'){
  for(const k of ['new','alusta','dough','offline','urgent','tap']){
   const r=await p.evaluate(k=>{window.__osc=[];const ok=window.PPSound.play(k,.5);return {ok,n:window.__osc.length,sq:window.__osc.filter(o=>o.type==='square').length}},k);
   assert(r.ok&&r.n>0,k+' did not play: '+JSON.stringify(r));assert(r.sq===0,k+' uses square waves');
  }
 }
 await p.evaluate(()=>document.querySelector('#drawer [data-page="orders"]')?.click());await p.waitForTimeout(600);
 const c=await p.evaluate(()=>{const n=[];const old=window.PPSound.play;window.PPSound.play=k=>{n.push(k);return true};
  const b=[...document.querySelectorAll('#ordersPage button')].find(b=>b.getClientRects().length&&/^\W*(Võta vastu|Valmis|Alusta)/i.test(b.textContent.trim()));
  if(b)b.click();window.PPSound.play=old;return {found:!!b,n}});
 assert(c.found,'no Alusta/Valmis button in the demo');assert(c.n.includes('tap'),'no tap click: '+c.n.join(','));
 assert(!p.errors.length,p.errors.join(' | '));
});
await test('v19.78: «Valmis · üle antud» cards drawn like the cards in work — same size chip, cheese swap, «+ / −», Pool ja pool, JOOGID, sum under it; ÜLE ANTUD box, no buttons, no order id',async()=>{
 for(const vp of [{width:1280,height:800},{width:390,height:844}]){
 const p=await page(browser,{viewport:vp});
 await p.goto(url);await p.waitForTimeout(2000);
 const ok=await p.evaluate(async()=>{const t=Date.now(),iso=ms=>new Date(ms).toISOString();
  const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},
   body:JSON.stringify({key:'demo:demo-19780',handed_at:iso(t-60e3),order:{number:'261223-3',customerName:'Viljar Kivi',amount:26.69,serving:'takeaway',payment:'cash',
    created_at:iso(t-40*60e3),ready_at:iso(t-10*60e3),items:[['Mafioso (small) — Põhi: thin; Juust: Mozzarella; Ilma: paprika; Lisandid: Hapukurk, Jalapeño',1],
     ['Half and half (small) — Põhi: thin; ½: Margherita + jalapeno − sibul; ½: Pepperoni',1],['Margherita (small) — Põhi: thin; Juust: Vegan',1],['Pepsi 0,5l',1]]}})});
  return (await r.json()).ok;});
 assert(ok,'could not save a handed-over order');
 await p.reload();await p.waitForTimeout(3500);
 const r=await p.evaluate(()=>{const c=[...document.querySelectorAll('#pp1868-month article.ordercard.pp19780-handed')].find(x=>/Viljar Kivi/.test(x.textContent));if(!c)return null;
  const vis=e=>e&&e.getClientRects().length;const cs=getComputedStyle(c);
  const sw=c.querySelector('.pp177-name[data-pp19780-swap]');
  return {text:c.innerText.replace(/\s+/g,' '),id:c.hasAttribute('data-order-id'),buttons:c.querySelectorAll('button').length,old:!!document.querySelector('#pp1868-month .pp1870-card'),
   codes:[...c.querySelectorAll('.pp119-code b')].map(x=>x.textContent),swap:!!(sw&&vis(sw)),
   plus:c.querySelectorAll('.pp177-mod.pp1728-plus').length,minus:c.querySelectorAll('.pp177-mod.pp1728-minus').length,
   half:c.querySelectorAll('.pp19680-half-mark').length,drink:!!c.querySelector('.pp1837-grp-drink'),
   sum:!!c.querySelector('.cardfoot .pp1835-sum .pp1728-pay-cash'),box:vis(c.querySelector('.pp19780-handed-at')),pad:cs.paddingLeft,rad:cs.borderTopLeftRadius,
   over:c.scrollWidth>c.clientWidth+1,onlySwap:(()=>{const l=[...c.querySelectorAll('.product-line')].find(x=>/Margherita/.test(x.querySelector('.pp177-name')?.textContent||'')&&x.querySelector('.pp177-name[data-pp19780-swap]'));return l?{swap:l.querySelector('.pp177-name').dataset.pp19780Swap,row:!!vis(l.querySelector('.pp177-mods'))}:null})(),phone:(()=>{const l=[...c.querySelectorAll('.product-line')].find(x=>/Mafioso/.test(x.textContent));if(!l)return null;const R=e=>e.getBoundingClientRect();const code=R(l.querySelector('.pp119-code')),name=R(l.querySelector('.pp177-name')),sw=l.querySelector('.pp177-mods>.pp1870-cheese'),pl=l.querySelector('.pp177-mods>.pp1728-plus');if(!sw||!vis(sw)||!pl)return {sw:!!sw};const s=R(sw);return {sameLine:Math.abs((name.top+name.bottom)/2-(code.top+code.bottom)/2)<8,swapLines:Math.round(s.height/Math.max(1,R(pl).height)),swapLeft:Math.round(s.left),plusLeft:Math.round(Math.min(...[...l.querySelectorAll('.pp177-mods>.pp1728-plus')].map(x=>R(x).left)))};})()}});
 assert(r,'no handed-over card drawn like a card in work ('+vp.width+')');
 assert(!r.old,'old handed-over card still drawn');
 assert(!r.id&&r.buttons===0,'handed-over card has an order id or buttons: '+JSON.stringify(r));
 assert(r.codes.join(',')==='VÕ,VÕ,VÕ','size chips: '+r.codes);
 // tablet: swap on the name line, no empty chip row; phone (≤620): the swap is the first chip of the row under the name, one line
 assert(r.onlySwap&&/VEGAN/.test(r.onlySwap.swap)&&r.onlySwap.row===(vp.width<=620),'pizza with only a cheese swap: '+JSON.stringify(r.onlySwap));
 if(vp.width<=620)assert(r.phone&&r.phone.sameLine&&r.phone.swapLines===1&&r.phone.swapLeft<=r.phone.plusLeft+1,'phone: name not on the size line or swap not one line under it: '+JSON.stringify(r.phone));
 assert(r.swap,'no cheese swap on the name line like in work');
 assert(r.plus>=2&&r.minus>=1,'+ / − chips: '+JSON.stringify(r));
 assert(/Pool ja pool/.test(r.text)&&!/Half and half/i.test(r.text)&&r.half===2,'halves: '+r.text);
 assert(r.drink,'no JOOGID group');
 assert(r.sum,'sum with SULARAHA not in the foot');
 assert(r.box&&/ÜLE ANTUD \d\d:\d\d/i.test(r.text)&&/Saabus \d\d:\d\d/.test(r.text),'times: '+r.text);
 assert(!/JÄÄNUD|Valmis\s*$|Alusta/i.test(r.text),'timer or action on a handed-over card: '+r.text);
 assert(!r.over,'card content wider than the card ('+vp.width+')');
 if(vp.width>=1000)assert(r.pad==='24px'&&r.rad==='22px','frame not like a card in work: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
await test('v19.81: the customer note («Palun BBQ kaste…») is on the card in work, on the ticket and on the handed-over card (without a phone number)',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});await p.addInitScript(fakePrint);
 const NOTE='Palun BBQ kaste tomati asemel';
 const o1={...liveOrder(1,'active'),note:NOTE+'. Helista 5123 4567',items:[['Hawaij Pizza (small) — Põhi: thick; Äär: Cheese',1]]};
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders:[o1],updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(2500);
 const work=await p.evaluate(()=>{const c=[...document.querySelectorAll('#activeOrders .ordercard')].find(x=>/Hawaij/.test(x.textContent));const n=c?.querySelector('.customer-note');return n&&n.getClientRects().length?n.innerText:null;});
 assert(work&&work.includes('Palun BBQ kaste tomati asemel'),'note not on the card in work: '+work);
 await p.evaluate(o=>window.PPPrint169.printManual({id:o.id,number:o.number,created:Date.now(),items:o.items,note:o.note}),o1);
 await p.waitForFunction(()=>window.__printed.length===1,null,{timeout:5000});
 const html=await p.evaluate(()=>window.__printed[0]);
 assert(/MÄRKUS/.test(html)&&html.includes('Palun BBQ kaste tomati asemel'),'note not on the ticket');
 const ok=await p.evaluate(async n=>{const t=Date.now(),iso=ms=>new Date(ms).toISOString();
  const r=await fetch('api/handed-v1868.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="pp-wait-csrf"]').content},
   body:JSON.stringify({key:'demo:demo-19810',handed_at:iso(t-60e3),order:{number:'261223-6',customerName:'Margus Märkus',note:n+'. Helista +372 5123 4567',amount:8.54,serving:'takeaway',payment:'online',
    created_at:iso(t-40*60e3),ready_at:iso(t-10*60e3),items:[['Hawaij Pizza (small) — Põhi: thick; Äär: Cheese',1]]}})});
  const j=await r.json();const d=await (await fetch('api/handed-v1868.php?day='+new Date(t-60e3).toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'}),{credentials:'same-origin'})).json();
  return {ok:j.ok,stored:(d.orders||[]).find(x=>x.key==='demo:demo-19810')?.note};},NOTE);
 assert(ok.ok&&ok.stored&&ok.stored.startsWith(NOTE)&&!/5123|4567/.test(ok.stored),'stored note: '+JSON.stringify(ok));
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="demo"],#pp172-mode [data-mode="offline"]')?.click());
 await p.unroute('**/api/live.php*');await p.reload();await p.waitForTimeout(3500);
 const h=await p.evaluate(()=>{const c=[...document.querySelectorAll('#pp1868-month .pp19780-handed')].find(x=>/Margus Märkus/.test(x.textContent));const n=c?.querySelector('.customer-note');return c?{note:n&&n.getClientRects().length?n.innerText:null}:null;});
 assert(h&&h.note&&h.note.includes('Palun BBQ kaste tomati asemel')&&!/5123/.test(h.note),'note not on the handed-over card: '+JSON.stringify(h));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0: the customer note is visible in full on every stage (new, in work, ready, Valmis copy) and on the ticket',async()=>{
 for(const vp of [{width:1280,height:800},{width:390,height:844}]){
 const p=await page(browser,{viewport:vp});await p.addInitScript(fakePrint);
 const LONG='Palun lõigake pitsa väikesteks tükkideks. '.repeat(15).trim()+' LÕPP';
 const mk=(i,st,note)=>({...liveOrder(i,st),customerName:'Test Klient '+i,note,items:[['Margherita (large) — Põhi: thin',1]]});
 const orders=[mk(1,'new',LONG),mk(2,'active',LONG),{...mk(3,'done',LONG),completed:Date.now()-60e3},{...mk(4,'done',''),completed:Date.now()-120e3},{...mk(5,'done','<b>x</b> ilma sibulata'),completed:Date.now()-180e3}];
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3500);
 const tab=[...await p.locator('button').filter({hasText:/^\s*Valmistamisel\s*\d*\s*$/}).all()];
 const look=()=>p.evaluate(()=>{const one=(root,name)=>{const c=[...document.querySelectorAll(root)].find(x=>x.textContent.includes(name));if(!c)return {card:false};
   const ns=c.querySelectorAll('.customer-note'),n=ns[0],pp=n?.querySelector('p'),first=c.querySelector('.product-line,.pp112-product');
   const b=n?.getBoundingClientRect();
   return {card:true,count:ns.length,shown:!!b&&b.height>0,text:pp?.textContent||'',size:pp?parseFloat(getComputedStyle(pp).fontSize):0,cut:!!pp&&(pp.scrollHeight>pp.clientHeight+2||pp.scrollWidth>pp.clientWidth+2),
    inside:!!b&&b.right<=c.getBoundingClientRect().right+1,above:!!b&&!!first&&b.bottom<=first.getBoundingClientRect().top+1,html:!!pp?.querySelector('b:not([class])')};};
  return {new:one('#newOrders .ordercard','Test Klient 1'),active:one('#activeOrders .ordercard','Test Klient 2'),ready:one('#pp1711-pickup .pp1711-copy','Test Klient 3'),none:one('#pp1711-pickup .pp1711-copy','Test Klient 4'),esc:one('#pp1711-pickup .pp1711-copy','Test Klient 5')};});
 const r=await look();
 if(vp.width<700){let hit=false;for(const t of tab)if(await t.isVisible()){await t.click();hit=true;break;}assert(hit,'no Valmistamisel tab on the phone');await p.waitForTimeout(700);const w=await look();for(const k of ['active','ready','none','esc'])r[k]=w[k];} // the phone shows one stage at a time
 for(const k of ['new','active','ready']){const x=r[k];assert(x.card&&x.count===1&&x.shown&&x.text===LONG&&!x.cut&&x.inside&&x.above&&x.size>=16,vp.width+' '+k+': '+JSON.stringify({...x,text:x.text?.length}));}
 assert(r.none.card&&r.none.count===0,'empty note box on a ready card');
 assert(r.esc.text==='<b>x</b> ilma sibulata'&&!r.esc.html,'note not escaped: '+JSON.stringify(r.esc));
 const html=await p.evaluate(o=>window.PPPrint169.html(o),orders[2]);assert(html.includes(LONG),'note cut on the ticket');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
await test('v21.0: more than one of a pizza — orange quantity and the biggest quantity on top, on every card and in the same order on the ticket',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});
 const items=[['Hawaii (large) — Põhi: thin; Ilma: sibul',1],['Pepsi 0,5 l',4],['Margherita (small) — Põhi: thin; Juust: mozzarella',3],['Caesari (family) — Põhi: thin',2],['Vegetariana (large) — Põhi: thin',1]];
 const orders=['new','active','done'].map((st,i)=>({...liveOrder(i+1,st),customerName:'Test Klient '+(i+1),items,completed:st==='done'?Date.now()-60e3:0}));
 await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})}));
 await p.goto(url);await p.waitForTimeout(1200);
 await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3500);
 const r=await p.evaluate(()=>['#newOrders .ordercard','#activeOrders .ordercard','#pp1711-pickup .pp1711-copy'].map(s=>[...document.querySelector(s).querySelectorAll('.product-line,.pp112-product')].filter(l=>l.querySelector('.pp119-code')&&l.getClientRects().length).map(l=>{const q=l.querySelector('.product-qty,.pp112-qty'),c=getComputedStyle(q);
  return [parseInt(q.textContent,10),l.textContent.match(/Hawaii|Margherita|Caesari|Vegetariana/)[0],c.backgroundColor==='rgb(255, 138, 31)',/sibul/i.test(l.textContent),/mozzarella/i.test(l.textContent)];})));
 const want=[[3,'Margherita',true,false,true],[2,'Caesari',true,false,false],[1,'Hawaii',false,true,false],[1,'Vegetariana',false,false,false]];
 r.forEach((x,i)=>assert(JSON.stringify(x)===JSON.stringify(want),['new','active','ready'][i]+': '+JSON.stringify(x)));
 const html=await p.evaluate(o=>window.PPPrint169.html(o),orders[0]);const at=['Margherita','Caesari','Hawaii','Vegetariana','Pepsi'].map(n=>html.indexOf('<strong>'+n));
 assert(at.every((x,i)=>x>0&&(!i||x>at[i-1])),'ticket order: '+at);
 assert((html.match(/class="line multi"/g)||[]).length>=2,'quantity not marked on the ticket');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v19.82: check before the show — whole-grain chip not cut, Ooteaeg hint does not cover «Vahetuse algus», phone page not wider than the screen, Köögi juhend on the phone',async()=>{
 const orders=[1,2,3,4,5,6,7].map(i=>({...liveOrder(i,i<4?'new':'active'),items:[[i===1?'Hawaii (small) — Põhi: whole grain':i===2?'Hawaii (large) — Põhi: whole grain':'Margherita (large) — Põhi: thin',1]]}));
 for(const vp of [{width:1280,height:800},{width:390,height:844}]){
  const p=await page(browser,{viewport:vp});
  await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})}));
  await p.goto(url);await p.waitForTimeout(1200);
  await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());await p.waitForTimeout(3000);
  const r=await p.evaluate(()=>{const hint=document.getElementById('pp1718-wait-hint'),inv=document.getElementById('shift-invite');
   const h=hint.getBoundingClientRect(),i=inv.getBoundingClientRect();
   const fit=[...document.querySelectorAll('#ordersPage .ordercard .pp1755-fit')].filter(e=>e.getClientRects().length).map(e=>({t:e.textContent,sw:e.scrollWidth,cw:e.clientWidth}));
   return {hint:!hint.hidden,inv:!inv.hidden,overlap:!hint.hidden&&!inv.hidden&&h.bottom>i.top&&h.top<i.bottom,docW:document.documentElement.scrollWidth,vw:innerWidth,fit};});
  assert(r.hint&&!r.inv,'hint not shown, or the setup strip is back: '+JSON.stringify(r));
  assert(!r.overlap,'Ooteaeg hint covers «Vahetuse algus»');
  assert(r.docW<=r.vw,'page wider than the screen: '+r.docW+' > '+r.vw);
  assert(r.fit.length===2&&r.fit.every(x=>x.sw<=x.cw+1),'whole-grain chip cut: '+JSON.stringify(r.fit));
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
 const q=await page(browser,{viewport:{width:390,height:844}});await q.goto(BASE+'juhend.php');await q.waitForTimeout(1200);
 const j=await q.evaluate(()=>({docW:document.documentElement.scrollWidth,cols:getComputedStyle(document.querySelector('.pp1847-chiplist')).gridTemplateColumns.split(' ').length,
  txt:document.body.innerText,dot:!!document.querySelector('.pp19820-dot')}));
 assert(j.docW<=390&&j.cols===2,'juhend on the phone: '+j.docW+' px, '+j.cols+' columns');
 // 20.23: the words stay inside their box
 const out=await q.evaluate(()=>[...document.querySelectorAll('.box .legend dd,.box .legend dt')].filter(e=>e.getBoundingClientRect().right>e.closest('.box').getBoundingClientRect().right).length);
 assert(out===0,'juhend on the phone: '+out+' texts stick out of the box');
 assert(j.dot&&!/OFFLINE|VAHETUS|Wolt · kuller/.test(j.txt),'juhend still tells about OFFLINE / VAHETUS / Wolt line');
 assert(!q.errors.length,q.errors.join(' | '));await q.ctx.close();
});
// 19.92 owner 24.12 «Давай все 6 а там если что уберем»: every point has its own word in <html class>.
await test('v19.92: kitchen design pack — kebab changes on the card, two columns in work without overlap, even foot, white undo on the ready card, Ooteaeg whole while scrolling, hint in its own row, a point can be switched off alone',async()=>{
 const act=(i,name,items,x)=>({...liveOrder(i,'active'),customerName:name,items,created:Date.now()-60000*(16-i),deadline:Date.now()+60000*(i*3+8),...x});
 const orders=[{...liveOrder(20,'new'),customerName:'Liis',payment:'cash',items:[['Kebabirull (large) — Kaste: BBQ kaste; Ilma: tomat; Lisandid: jalapeno',1]]},
  act(1,'Esimene',[['Mafioso (large) — Põhi: thin; Ilma: paprika; Lisandid: Hapukurk',2],['Bolognese (small) — Põhi: thin',1],['Küüslaugukaste',1],['Pepsi 0,5l',1]],{payment:'cash',amount:41.2}),
  act(2,'Teine',[['Margherita (small) — Põhi: thin',1]],{customerPhone:'+372 5555 0101'}),
  act(3,'Kolmas Pikanimeline-Kasutaja',[['Peetri (large) — Põhi: thick',1]]),
  act(4,'Neljas',[['Peetri (large) — Põhi: thin',1],['Vesi',1]]),act(5,'Viies',[['Peetri (large) — Põhi: thin',1]])];
 const live=async vp=>{const p=await page(browser,{viewport:vp});
  await p.route('**/api/live.php*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({ok:true,orders,updated_at:Math.floor(Date.now()/1000)})}));
  await p.goto(url);await p.waitForTimeout(1200);await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
  await p.waitForSelector('#activeOrders .ordercard[data-order-id^="live-"]',{state:'attached',timeout:15000});await p.waitForTimeout(2500);
  await p.addStyleTag({content:'.ordercard,.pp112-done-card{content-visibility:visible!important}'});return p;};
 const look=p=>p.evaluate(()=>{const R=e=>e.getBoundingClientRect(),vis=e=>!!e&&e.getClientRects().length>0;
  const cs=[...document.querySelectorAll('#activeOrders .ordercard')].filter(vis),all=[...document.querySelectorAll('.columns :is(.ordercard,.pp112-done-card)')].filter(vis);
  let overlap=0;all.forEach((a,i)=>all.slice(i+1).forEach(b=>{const x=R(a),y=R(b);if(x.left<y.right-1&&y.left<x.right-1&&x.top<y.bottom-1&&y.top<x.bottom-1)overlap++;}));
  return {xs:[...new Set(cs.map(c=>Math.round(R(c).left)))].length,names:cs.slice(0,2).map(c=>[c.querySelector('.pp1733-name').textContent,Math.round(R(c).top)]),overlap,
   foot:[...new Set(cs.map(c=>[...c.querySelectorAll('.cardfoot>button')].filter(vis).sort((a,b)=>R(a).left-R(b).left).map(b=>(b.className.includes('pp1917')?'P':'B')+Math.round(R(b).left-R(c).left)).join())) ],
   wide:document.documentElement.scrollWidth-innerWidth,jaanud:[...document.querySelectorAll('.columns .pp1728-due>i')].filter(vis).length};});
 const p=await live({width:1524,height:900});
 const kebab=await p.evaluate(()=>{const c=[...document.querySelectorAll('#newOrders .ordercard')].find(x=>/Kebabirull/.test(x.textContent));const v=e=>e&&e.getClientRects().length>0;
  return {text:[...c.querySelectorAll('.pp177-mods>*,.pp177-extras>*')].filter(v).map(x=>x.textContent.trim()).join('|'),swap:c.querySelector('.pp177-name').dataset.pp19780Swap||'',box:!!v(c.querySelector('.pp177-boxes'))};});
 assert(/tomat/i.test(kebab.text)&&/jalapeno/i.test(kebab.text)&&/KASTE.BBQ/.test(kebab.swap)&&!kebab.box,'kebab changes: '+JSON.stringify(kebab));
 let r=await look(p);
 assert(r.xs===2&&r.overlap===0&&r.wide<=0,'two columns: '+JSON.stringify(r));
 assert(r.names[0][0]==='Esimene'&&r.names[1][0]==='Teine'&&r.names[0][1]===r.names[1][1],'the two most urgent are not on top: '+JSON.stringify(r));
 assert(r.foot.length===1&&/^P\d+,B\d+$/.test(r.foot[0]),'foot not even: '+JSON.stringify(r.foot));assert(r.jaanud===0,'word JÄÄNUD still there');
 // ready card
 await p.evaluate(()=>{const c=[...document.querySelectorAll('#activeOrders .ordercard')].find(x=>/Teine/.test(x.textContent));[...c.querySelectorAll('button')].find(b=>/Valmis/.test(b.textContent)).click();});
 await p.waitForSelector('#pp1711-pickup .pp112-done-card button.pp154-handover',{timeout:8000});await p.waitForTimeout(1200);
 const ready=await p.evaluate(()=>{const c=document.querySelector('#pp1711-pickup .pp112-done-card'),u=c.querySelector('.pp153-local-btn'),h=c.querySelector('.pp154-handover');return {undo:getComputedStyle(u).backgroundColor,cut:h.scrollWidth>h.clientWidth+1||h.getBoundingClientRect().right>c.getBoundingClientRect().right};});
 assert(ready.undo==='rgb(255, 255, 255)'&&!ready.cut,'ready card: '+JSON.stringify(ready));
 r=await look(p);assert(r.xs===2&&r.overlap===0,'after Valmis: '+JSON.stringify(r));
 // header while scrolling
 await p.evaluate(()=>scrollTo(0,400));await p.waitForTimeout(500);
 const head=await p.evaluate(()=>{const h=document.querySelector('header.topbar').getBoundingClientRect().bottom;return ['pp1754-wminus','pp1722-wait','pp1754-wplus'].map(i=>Math.round(h-document.getElementById(i).getBoundingClientRect().bottom));});
 assert(head.every(x=>x>=0),'Ooteaeg cut under the scrolled header: '+head);
 // one point off, the others stay
 await p.evaluate(()=>{scrollTo(0,0);document.documentElement.classList.remove('pp-k3');window.PP19920.layout();});await p.waitForTimeout(400);
 r=await look(p);assert(r.xs===1&&r.overlap===0&&r.foot.length===1&&r.jaanud===0,'pp-k3 off: '+JSON.stringify(r));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 // phone: the hint is a row above the tabs
 await resetServer();orders.push(act(6,'Kuues',[['Peetri (large) — Põhi: thin',1]]),act(7,'Seitsmes',[['Peetri (large) — Põhi: thin',1]]));
 const m=await live({width:390,height:844});
 const hint=await m.evaluate(()=>{const h=document.getElementById('pp1718-wait-hint');if(h.hidden)return null;return {own:h.parentElement.id,pos:getComputedStyle(h).position,wide:document.documentElement.scrollWidth};});
 assert(hint&&hint.own==='ordersPage'&&hint.pos==='static'&&hint.wide<=390,'hint on the phone: '+JSON.stringify(hint));
 assert(!m.errors.length,m.errors.join(' | '));await m.ctx.close();
});
await test('v20.14.0: dough page shows the real Peetri orders, no sending switch; the setup strip never shows on the phone',async()=>{
 const p=await page(browser,{viewport:{width:390,height:844}});
 const day=n=>new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn'}).format(new Date(Date.now()-n*86400000));
 const own=(id,n,x)=>({id:id.repeat(16),created_at:new Date(Date.now()-n*86400000).toISOString(),delivery_date:day(n-1),status:'Kinnitatud',revision:1,editable:false,items:[{key:'chilled',name:'Jahutatud pitsapall',packages:77}],history:[],...x});
 await p.route('**/api/dough.php*',async r=>{const j=await (await r.fetch()).json();
  j.orders=[own('a',36),own('b',1,{status:'Tühistatud'}),own('c',1,{site_status:'sent'}),own('d',2)];
  j.real=[{day:day(1),orders:1,time:'13:46',items:[{key:'chilled',name:'Jahutatud pitsapall',packages:10}]},{day:day(40),orders:2,time:'14:39',items:[{key:'frozen',name:'Külmutatud pitsapall',packages:3}]}];
  return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(j)});});
 await p.goto(BASE+'dough.php?embed=1');await p.waitForTimeout(2000);await p.click('#pp144-history-toggle');
 const d=await p.evaluate(()=>({real:[...document.querySelectorAll('#history .pp201200-real')].map(x=>x.innerText),own:[...document.querySelectorAll('#history article:not(.pp201200-real)')].map(x=>x.innerText),sw:!!document.querySelector('#pp1843-send'),prev:[...document.querySelectorAll('.pp1913-prev')].map(x=>x.textContent),w:document.documentElement.scrollWidth}));
 assert(d.real.length===2&&/13:46/.test(d.real[0])&&/10/.test(d.real[0])&&/2 tellimust/.test(d.real[1]),'real history: '+JSON.stringify(d.real));
 assert(d.own.length===1&&/saatmata/.test(d.own[0]),'own rows: '+JSON.stringify(d.own));
 assert(!d.sw,'sending switch still in the kitchen');assert(d.prev.length===1&&/Eelmine: 10 /.test(d.prev[0]),'Eelmine: '+d.prev);assert(d.w<=390,'wider than the phone '+d.w);
 await p.goto(url);await p.waitForTimeout(2000);
 assert(!await p.isVisible('#shift-invite'),'setup strip on the phone');
 await p.evaluate(()=>{const a=document.querySelector('#drawer a[href*="dough.php"]');a&&a.click()});await p.waitForTimeout(1500);
 assert(!await p.isVisible('#shift-invite'),'setup strip above the dough page');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v20.88.0: dough page says how much dough comes today and tomorrow, and when it does not know',async()=>{
 for(const vp of [{width:390,height:844},{width:1524,height:900}]){
  const p=await page(browser,{viewport:vp});let holiday=null,coming={state:'ok',list:[
   {when:'today',day:'2026-12-29',ordered:'2026-12-28',time:'12:01',items:[{name:'Jahutatud pitsapall',n:26,unit:'vanni',sub:'390 palli'}]},
   {when:'tomorrow',day:'2026-12-30',ordered:'2026-12-29',time:'09:10',items:[{name:'<b>Uus',n:1,unit:'',sub:''}]}]};
  await p.route('**/api/dough.php*',async r=>{const j=await (await r.fetch()).json();return r.fulfill({json:{...j,order_day:false,coming,holiday}});});
  await p.route('**/api/dough-site.php*',r=>r.fulfill({json:{ok:true,orders:[]}}));
  const look=()=>p.evaluate(()=>({t:document.getElementById('pp2088').innerText,n:document.querySelectorAll('#pp2088 article').length,site:document.getElementById('pp1748-site').offsetHeight,w:document.documentElement.scrollWidth}));
  await p.goto(BASE+'dough.php?embed=1');await p.waitForTimeout(1500);let d=await look();
  assert(d.n===2&&/Täna tuleb tainas/.test(d.t)&&/26 vanni/.test(d.t)&&/390 palli/.test(d.t)&&/Homme tuleb tainas/.test(d.t)&&/kolmapäeval 30\.12/.test(d.t)&&d.t.includes('<b>Uus'),'cards: '+JSON.stringify(d));
  assert(d.site===0&&d.w<=vp.width,'old line or width: '+JSON.stringify(d));
  coming={state:'unknown',usual:true,read:'21:40',list:[]};await p.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));await p.waitForTimeout(600);d=await look();
  assert(d.n===1&&/pole näha/.test(d.t)&&/21:40/.test(d.t),'unknown: '+JSON.stringify(d));
  holiday={day:'2027-01-01',name:'uusaasta',today:false,order_today:true}; // 21.0.37
  await p.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));await p.waitForTimeout(600);d=await look();
  assert(d.n===1&&/pole näha/.test(d.t)&&/^Reede 1\.1 on uusaasta/.test(d.t)&&/Küsi üle/.test(d.t)&&d.w<=vp.width,'holiday: '+JSON.stringify(d));
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
 }
});
// 20.16.0 owner 24.12 «на самой кухне тоже надо проверить все и починить»: presses must survive a bad connection.
const kitchen2016=async(orders,o={})=>{const p=await page(browser,{viewport:o.vp||{width:1524,height:900}});
 p.orders=orders;p.gw=[];p.done=[];p.dialogs=[];p.claims=0;p.gwDelay=0;p.on('dialog',d=>{p.dialogs.push(d.message());d.accept()});
 p.on('request',r=>{if(/print-log/.test(r.url())&&r.method()==='POST')p.claims++});
 await p.route('**/api/live.php*',r=>r.fulfill({json:{ok:true,orders:p.orders,updated_at:Math.floor(Date.now()/1000)}}));
 await p.route('**/official-status-gateway-v1768.php*',async r=>{const a=r.request().postDataJSON().action;p.gw.push(a);await new Promise(z=>setTimeout(z,p.gwDelay));p.done.push(a);await r.fulfill({json:{ok:true,site_sending:true}}).catch(()=>{})});
 await p.goto(url);await p.waitForTimeout(1200);await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
 await p.waitForFunction(n=>typeof shownOrders==='function'&&shownOrders().filter(x=>/^live-/.test(x.id)).length>=n,orders.length,{timeout:15000});await p.waitForTimeout(1500);
 p.press=(i,a)=>p.evaluate(([id,a])=>{document.querySelector(`#ordersPage button[data-kitchen-action="${a}"][data-id="${id}"]`).click();if(a==='active')document.querySelector('#pp1737-sheet [data-min="20"]')?.click()},[liveOrder(i,'new').id,a]);
 p.eff=i=>p.evaluate(id=>shownOrders().find(x=>x.id===id)?.status,liveOrder(i,'new').id);
 p.is=(i,s)=>p.waitForFunction(([id,s])=>shownOrders().find(x=>x.id===id)?.status===s,[liveOrder(i,'new').id,s],{timeout:9000});
 p.until=async(f,m)=>{for(let i=0;i<60;i++){if(f())return;await p.waitForTimeout(150)}throw new Error(m+': '+JSON.stringify({gw:p.gw,done:p.done,dialogs:p.dialogs,claims:p.claims}))};
 return p;};
await test('v21.0.57: Süsteemi tervis names a wrong clock and a wrong time zone of the device',async()=>{
 for(const [tz,off,want] of [['Europe/Tallinn',0,/^$/],['America/New_York',0,/^Väike märkus.*Selle seadme kell/],['Europe/Tallinn',600,/^Probleem: Selle seadme kell/]]){
  const p=await page(browser,{tz});await p.route('**/api/system-health.php*',r=>r.fulfill({json:{ok:true,read_only:true,checked_at:Math.floor(Date.now()/1000)-off,checks:[{key:'runtime',state:'ok',message:'ok'}]}}));
  await p.goto(BASE+'health-v1795.php');await p.waitForTimeout(800);const r=await p.evaluate(()=>({why:document.getElementById('pp1828-why').textContent,all:document.getElementById('checks').textContent}));
  assert(want.test(r.why)&&(!off||/kell on 10 minutit ees/.test(r.all)),tz+' '+off+': '+JSON.stringify(r));await p.ctx.close();}
});
await test('v21.0.57: ticket — allergy only from the note, dough on its pizza, «HOMME»; Tallinn time on a tablet of another time zone; closed menu',async()=>{
 const ctx=await browser.newContext({viewport:{width:1180,height:820},timezoneId:'America/New_York'});OPEN.add(ctx);const p=await ctx.newPage();const errs=[];p.on('pageerror',e=>errs.push(e.message));
 const t=Date.now();
 const [h3,m3]=new Date(t).toLocaleTimeString('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).split(':').map(Number),s3=t+864e5-(h3*60+m3>=1410?18e5:0); // v21.0.87: late in the evening a pre-order «24 h later» is ready after midnight, that is the day after tomorrow
 const o1={...liveOrder(1,'new'),note:'Allergiaid ei ole, jätke uksele ilma helistamata',items:[['Margherita (large) — Põhi: gluten free; Juust: Vegan juust; Lisandid: Kreeka pähklid',1],['Hawaii (large) — Põhi: whole grain',1]]};
 const o2={...liveOrder(2,'new'),note:'Olen tsöliaakiaga'},o3={...liveOrder(3,'active'),preorder:true,startAt:s3,deadline:s3+12e5,minutes:Math.round((s3+12e5-t)/6e4)};
 await p.route('**/api/live.php*',r=>r.fulfill({json:{ok:true,orders:[o1,o2,o3],updated_at:Math.floor(Date.now()/1000)}}));
 await p.goto(url);await p.waitForTimeout(1200);await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
 await p.waitForFunction(()=>document.querySelectorAll('#ordersPage .ordercard .pp1728-due').length>=3&&window.PPPrint169,null,{timeout:15000});await p.waitForTimeout(1500);
 const r=await p.evaluate(([a,b,c])=>{const card=n=>document.querySelector('#ordersPage .ordercard[data-order-id$="'+n+'"]');const h=o=>PPPrint169.html(o);const al=x=>(x.match(/class="allergy[^"]*">([^<]*)/)||['',''])[1];
  return {t1:al(h(a)),dough:/GLUTEENIVABA/i.test(h(a))&&/>Täistera</i.test(h(a)),t2:al(h(b)),pre:h(c).includes('HOMME '),s1:!!card('1').querySelector('.pp19680-allergy'),s2:card('2').querySelector('.pp19680-allergy')?.textContent||'',
   line:card('3').querySelector('.pp1729-pre')?.textContent||'',btn:card('3').querySelector('[data-pp1856]')?.dataset.pp1856||'',due:card('2').querySelector('.pp1728-due').textContent,due3:card('3').querySelector('.pp1728-due').textContent,want:new Date(b.deadline).toLocaleTimeString('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}),
   drawer:getComputedStyle(document.querySelector('#drawer')).visibility}},[o1,o2,o3]);
 assert(/^NB! gluten$/i.test(r.t1.trim())&&r.dough,'chosen toppings are not an allergy, dough is written: '+JSON.stringify(r));
 assert(/^ALLERGIA: tsöliaakiaga/i.test(r.t2)&&/TSÖLIAAKIAGA/.test(r.s2)&&!r.s1,'coeliac / «ei ole»: '+JSON.stringify(r));
 assert(r.pre&&r.line==='ETTETELLIMUS'&&/Homme/i.test(r.due3)&&/^Homme \d\d:\d\d$/.test(r.btn),'pre-order for tomorrow: '+JSON.stringify(r));
 assert(r.due.includes(r.want)&&r.drawer==='hidden','time / menu: '+JSON.stringify(r));
 await p.click('#menuBtn');await p.waitForTimeout(400);assert(await p.evaluate(()=>getComputedStyle(document.querySelector('#drawer')).visibility)==='visible','menu opens');
 assert(!errs.length,errs.join(' | '));await ctx.close();
});
await test('v20.16a: «Tagasi» after the site already accepted — Valmis still works and goes to the site',async()=>{
 const p=await kitchen2016([liveOrder(1,'new')]);
 await p.press(1,'active');await p.is(1,'active');await p.click('#pp1711-undo-btn');await p.is(1,'new');
 p.orders=[liveOrder(1,'active')];await p.evaluate(()=>refreshLive());await p.is(1,'active');
 await p.press(1,'done');await p.is(1,'done');await p.until(()=>p.gw.includes('ready'),'ready not sent');
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v20.16b: lost answer — Võta vastu prints and goes to the site once, Üle antud is not reported as failed',async()=>{
 const p=await kitchen2016([liveOrder(1,'new'),{...liveOrder(2,'done'),completed:Date.now()-60000}]);
 await p.evaluate(()=>localStorage.setItem('pp1833-accept-print:99','1'));
 for(const u of ['kitchen-status','pickup']){let k=0;await p.route('**/api/'+u+'.php*',async r=>{if(r.request().method()==='POST'&&k++===0){await r.fetch();return r.abort('connectionreset')}return r.continue()});}
 await p.press(1,'active');await p.is(1,'active');await p.until(()=>p.gw.includes('confirm')&&p.claims>0,'accept lost');await p.waitForTimeout(800);
 assert(p.claims===1&&p.gw.filter(x=>x==='confirm').length===1,'not once: '+p.claims+' '+p.gw);
 assert(!await p.evaluate(()=>/EI SALVESTUNUD/.test(document.getElementById('pp18463-msg')?.hidden===false?document.getElementById('pp18463-msg').textContent:'')),'says not saved');
 await p.evaluate(()=>document.querySelector('#pp1711-pickup .pp154-handover').click());await p.until(()=>p.gw.includes('complete'),'complete lost');
 assert(!p.dialogs.length,'alert: '+p.dialogs);await p.ctx.close();
});
await test('v21.0.40: a page older than its login takes a fresh token: Võta vastu, Valmis, Üle antud and Tagasi are saved; another pizzeria is never written',async()=>{
 const open=async other=>{const p=await page(browser,{viewport:{width:1524,height:900}});let orders=[liveOrder(1,'new'),{...liveOrder(2,'done'),completed:Date.now()-60000}];const posts=[];p.asked=0;p.posts=posts;
 p.on('dialog',d=>d.accept());
 await p.route('**/api/live.php*',r=>r.fulfill({json:{ok:true,orders,updated_at:Math.floor(Date.now()/1000)}}));
 await p.route('**/official-status-gateway-v1768.php*',r=>r.fulfill({json:{ok:true,site_sending:false}}));
 await p.route('**/api/csrf-v214000.php*',async r=>{p.asked++;if(!other)return r.continue();const a=await r.fetch();return r.fulfill({json:{...await a.json(),id:12345}});});
 p.on('response',r=>{if(/kitchen-status|pickup\.php/.test(r.url())&&r.request().method()==='POST')posts.push(r.status())});
 await p.route(url,async r=>{const a=await r.fetch();return r.fulfill({response:a,body:(await a.text()).replace(/(name="pp-wait-csrf" content=")[a-f0-9]+/,(m,x)=>x+'0'.repeat(64))});});
 await p.goto(url);await p.waitForTimeout(1200);await p.evaluate(()=>document.querySelector('#pp172-mode [data-mode="live"]').click());
 await p.waitForFunction(()=>typeof shownOrders==='function'&&shownOrders().filter(x=>/^live-/.test(x.id)).length>=2,null,{timeout:15000});await p.waitForTimeout(1500);return p;};
 const p=await open(false),posts=p.posts,id=liveOrder(1,'new').id,st=s=>p.waitForFunction(([id,s])=>shownOrders().find(x=>x.id===id)?.status===s,[id,s],{timeout:9000});
 await p.evaluate(id=>{document.querySelector(`#ordersPage button[data-kitchen-action="active"][data-id="${id}"]`).click();document.querySelector('#pp1737-sheet [data-min="20"]')?.click()},id);await st('active');
 const n=p.asked;assert(n>=1,'no fresh token asked');
 await p.click('#pp1711-undo-btn');await st('new');
 await p.evaluate(()=>document.querySelector('#pp1711-pickup .pp154-handover').click());
 await p.waitForFunction(()=>document.querySelector('#pp1868-month')?.textContent.includes('1 tellimus'),null,{timeout:9000});
 assert(posts.filter(x=>x===403).length<=1&&p.asked===n,'the fresh token is not kept: '+JSON.stringify(posts)+' '+p.asked);await p.ctx.close();
 // the tablet is logged in to another pizzeria now: nothing is written, the reason is in Estonian and no window stops the page
 const q=await open(true);q.posts.length=0;
 await q.evaluate(id=>{document.querySelector(`#ordersPage button[data-kitchen-action="active"][data-id="${id}"]`).click();document.querySelector('#pp1737-sheet [data-min="20"]')?.click()},id);
 await q.waitForFunction(()=>/EI SALVESTUNUD: leht on vana, ava rakendus uuesti/.test(document.getElementById('pp18463-msg')?.textContent||''),null,{timeout:9000});
 assert(q.posts.length&&q.posts.every(x=>x===403),'written to another pizzeria: '+q.posts);await q.ctx.close();
});
await test('v21.0.40: Üle antud refused — a message in Estonian, no window that stops the tablet',async()=>{
 const p=await kitchen2016([{...liveOrder(2,'done'),completed:Date.now()-60000}]);
 await p.route('**/api/pickup.php*',r=>r.request().method()==='POST'?r.fulfill({status:422,json:{ok:false,error:'invalid_transition'}}):r.continue());
 await p.evaluate(()=>document.querySelector('#pp1711-pickup .pp154-handover').click());
 await p.waitForFunction(()=>/Üleandmist ei salvestatud: tellimus on juba edasi liikunud/.test(document.getElementById('pp18463-msg')?.textContent||''),null,{timeout:9000});
 assert(!p.dialogs.length,'window: '+p.dialogs);
 const w=await p.evaluate(()=>['HTTP 503','some_new_code','Failed to fetch','server ei vasta'].map(PP2140.why));assert(w.join('|')==='server ei vasta|server keeldus|internet puudub|server ei vasta','words: '+w);
 await p.ctx.close();
});
await test('v21.0.40: Tagasi with a lost answer looks at the server: saved = quiet, not saved = said in Estonian',async()=>{
 const p=await kitchen2016([liveOrder(1,'new')]);const id=liveOrder(1,'new').id;let mode='';
 await p.route('**/api/kitchen-status.php*',async r=>{if(r.request().method()!=='POST'||!mode)return r.continue();if(mode==='lost')await r.fetch();return r.abort();});
 const st=s=>p.waitForFunction(([id,s])=>shownOrders().find(x=>x.id===id)?.status===s,[id,s],{timeout:9000});
 const take=()=>p.evaluate(id=>{document.querySelector(`#ordersPage button[data-kitchen-action="active"][data-id="${id}"]`).click();document.querySelector('#pp1737-sheet [data-min="20"]')?.click()},id);
 await p.evaluate(()=>{window.__seen='';new MutationObserver(()=>{if(/ebaõnnestus/.test(document.body.textContent))window.__seen=(document.body.textContent.match(/Tagasivõtmine ebaõnnestus[^⚠]{0,40}/)||[''])[0]}).observe(document.body,{childList:true,subtree:true,characterData:true})});
 await take();await st('active');mode='lost';await p.click('#pp1711-undo-btn');await st('new');assert(!await p.evaluate(()=>__seen),'saved, but the kitchen reads a failure: '+await p.evaluate(()=>__seen));
 mode='';await take();await st('active');mode='down';await p.click('#pp1711-undo-btn');
 await p.waitForFunction(()=>/ebaõnnestus: internet puudub/.test(window.__seen),null,{timeout:9000});await p.ctx.close();
});
await test('v20.16c: a hanging status request does not stop LIVE, new orders still appear',async()=>{
 const p=await kitchen2016([liveOrder(1,'new')]);
 await p.route('**/api/kitchen-status.php*',r=>r.request().method()==='GET'?undefined:r.continue());
 await p.waitForTimeout(6000);p.orders=[liveOrder(1,'new'),liveOrder(2,'new')];
 await p.waitForFunction(()=>shownOrders().filter(x=>/^live-/.test(x.id)).length===2,null,{timeout:25000});await p.ctx.close();
});
await test('v20.16d: Valmis then Üle antud at once — the site gets them one after the other; window.confirm comes back after two quick presses',async()=>{
 const p=await kitchen2016([liveOrder(1,'active'),liveOrder(2,'active'),liveOrder(3,'active')]);p.gwDelay=2000;
 await p.press(1,'done');await p.waitForSelector('#pp1711-pickup .pp154-handover',{state:'attached',timeout:8000});await p.evaluate(()=>document.querySelector('#pp1711-pickup .pp154-handover').click());
 await p.until(()=>p.gw.includes('complete'),'complete not sent');assert(p.done[0]==='ready','complete left before ready was answered');
 const back=await p.evaluate(()=>{const c=window.confirm,b=[...document.querySelectorAll('#activeOrders button[data-kitchen-action="done"]')];b[0].click();b[1].click();return new Promise(r=>setTimeout(()=>r([b.length,window.confirm===c]),400))});
 assert(back[0]===2&&back[1],'confirm stays replaced '+back);await p.ctx.close();
});
await test('v20.16e: nothing cut on the cards — Üle antud beside «Ootab», long swap, Pool ja pool on a ready card, pähkel in the allergy strip; Pappa buttons are red',async()=>{
 const o=[{...liveOrder(1,'new'),note:'Allergia: pähkel',items:[['Peetri Pepperone (large) — Põhi: thin; Juust: Pehme mozzarella',1]]},
  {...liveOrder(5,'active'),items:[['Margherita (large) — Põhi: thin',1]]},
  {...liveOrder(2,'done'),completed:Date.now()-900000,items:[['Half and half (large) — Põhi: thin; ½: Margherita; ½: Pepperoni',1]]},{...liveOrder(3,'active'),items:[['Margherita (large) — Põhi: thin',1]]}];
 for(const vp of [{width:1524,height:900},{width:1024,height:768}]){await resetServer();const p=await kitchen2016(o,{vp});
  await p.addStyleTag({content:'.ordercard,.pp112-done-card{content-visibility:visible!important}'});await p.waitForTimeout(400);
  const r=await p.evaluate(()=>{const c=document.querySelector('#pp1711-pickup .pp1711-copy'),h=c.querySelector('.pp154-handover'),q=h.getBoundingClientRect(),n=document.querySelector('#newOrders .pp177-name[data-pp19780-swap]');
   return {cut:h.scrollWidth>h.clientWidth+1||q.right>c.getBoundingClientRect().right-4,wait:/Ootab/.test(c.innerText),half:/Pool ja pool/.test(c.innerText)&&!/half and half/i.test(c.innerText),swap:n.dataset.pp19780Swap,strip:document.querySelector('#newOrders .ordercard').innerText.slice(0,60),wide:document.documentElement.scrollWidth-innerWidth,green:getComputedStyle(document.querySelector('#activeOrders .pp1741-done')).backgroundColor};});
  assert(!r.cut&&r.wait&&r.half&&r.wide<=0,JSON.stringify(r));assert(/PEHME MOZZARELLA/.test(r.swap),'swap may not wrap: '+r.swap);assert(/PÄHKEL/i.test(r.strip),'strip: '+r.strip);
  assert(r.green==='rgb(24, 112, 74)','Peetri button colour changed: '+r.green);
  await p.evaluate(()=>{document.documentElement.classList.add('pp-brand-pappa');const l=document.createElement('link');l.rel='stylesheet';l.href='assets/brand-pappa-v20160.css';document.body.append(l);});await p.waitForTimeout(700);
  const red=await p.evaluate(()=>['#newOrders .pp1741-start','#activeOrders .pp1741-done','#pp1711-pickup .pp154-handover'].map(s=>getComputedStyle(document.querySelector(s)).backgroundColor));
  assert(red.every(x=>x==='rgb(179, 18, 42)'),'Pappa buttons: '+red);assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v20.15: Esitlus as slides — arrows, buttons, tap and Esc; numbers on the first slide; the page stays as it was; nothing wider than the screen',async()=>{
 for(const [w,h] of [[390,740],[1440,810]]){const p=await browser.newPage({viewport:{width:w,height:h}});await p.goto(BASE+'assets/os-naita-v201500.css');
  await p.setContent('<meta charset="utf-8"><body class="os93 hd59 org67 v-esitlus"><main class="in"><div class="es480-bar"><button type="button" class="es15-go" data-sl15 hidden>Näita slaididena</button></div><article class="es480"><header class="es480-hero"><div><h2>Ava oma Peetri Pizza</h2><p>Eesti vanim pitsakett</p></div></header>'
   +'<ul class="es480-nums"><li><b>1990</b><span>asutatud</span></li><li><b>37+</b><span>aastat</span></li></ul><section class="es480-sec"><h3>Meist</h3><p>Tekst</p><p class="es480-more"><a>Rohkem</a></p></section><footer class="es480-contact"><div><b>Robinsoni</b></div></footer></article></main></body>');
  for(const f of ['os-showcase-v19480.css','os-vormid-v20300.css','os-naita-v201500.css'])await p.addStyleTag({url:BASE+'assets/'+f});
  await p.addScriptTag({url:BASE+'assets/os-naita-v201500.js'});
  const before=await p.$eval('article.es480',e=>e.outerHTML);
  const st=()=>p.evaluate(()=>{const on=[...document.querySelectorAll('.s15')].filter(e=>e.getClientRects().length);return {n:document.querySelectorAll('.s15').length,on:on.length,i:[...document.querySelectorAll('.s15')].indexOf(on[0]),nums:!!on[0]?.querySelector('.es480-nums'),more:!!document.querySelector('.sl15 .es480-more'),wide:Math.max(document.documentElement.scrollWidth,on[0]?.scrollWidth||0)-innerWidth,small:[...document.querySelectorAll('.bar15 button')].filter(b=>b.getBoundingClientRect().height<44).length}});
  await p.click('[data-sl15]');let r=await st();assert(r.n===3&&r.on===1&&r.i===0&&r.nums&&!r.more&&r.wide<=0&&!r.small,w+': first slide '+JSON.stringify(r));
  await p.keyboard.press('ArrowRight');assert((await st()).i===1,w+': arrow');
  await p.click('.bar15 button[aria-label="Järgmine slaid"]');await p.keyboard.press('PageDown');assert((await st()).i===2,w+': stops at the last');
  await p.mouse.click(20,h/2);assert((await st()).i===1,w+': tap on the left goes back');await p.mouse.click(w-20,h/2);assert((await st()).i===2,w+': tap on the right');
  await p.keyboard.press('Escape');assert((await st()).n===0,w+': Esc closes');assert(before===await p.$eval('article.es480',e=>e.outerHTML),w+': page changed');
  await p.click('[data-sl15]');assert((await st()).i===0&&(await st()).n===3,w+': opens again from the start');await p.click('.x15');assert((await st()).n===0,w+': Sulge');
  await p.close();}
});
await test('v20.48: the tablet says its battery with the heartbeat; without a battery it still beats',async()=>{
 for(const has of [true,false]){const p=await page(browser);let got=null;p.on('request',r=>{if(/api\/heartbeat\.php/.test(r.url())&&r.method()==='POST'&&!got)got=JSON.parse(r.postData());});
  await p.addInitScript(h=>{Object.defineProperty(navigator,'getBattery',{configurable:true,value:h?async()=>({level:.14,charging:false}):undefined})},has);
  await p.goto(url);for(let i=0;i<40&&!got;i++)await p.waitForTimeout(250);
  assert(got&&got.device,'no heartbeat');assert(has?got.bat===14&&got.chg===false:!('bat' in got),JSON.stringify(got));assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v21.0.60: Ekraani suurus 85 %: an iPhone is never shrunk twice, the dough frame ends at the bottom of a computer too',async()=>{
 for(const ios of [true,false]){const p=await page(browser,ios?{viewport:{width:375,height:812},ctx:{isMobile:true,hasTouch:true,userAgent:'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605 Mobile Safari'}}:{viewport:{width:1280,height:800}});
  await p.addInitScript(i=>{localStorage.setItem('pp1897-zoom','85');if(i)Object.defineProperty(window,'innerWidth',{configurable:true,get:()=>375});},ios); // the slow phone: the old width is still told
  await p.goto(url);await p.waitForFunction(()=>window.PP1843Dough&&document.readyState==='complete');await p.waitForTimeout(1200);
  const z=await p.evaluate(()=>[document.documentElement.style.zoom,document.querySelector('meta[name=viewport]').content]);
  if(ios)assert(z[0]===''&&/initial-scale=0.85/.test(z[1]),JSON.stringify(z));
  else{assert(z[0]==='0.85',JSON.stringify(z));await p.evaluate(()=>PP1843Dough.open());await p.waitForTimeout(900);
   const b=await p.evaluate(()=>innerHeight-document.querySelector('#pp1843-dough-frame').getBoundingClientRect().bottom);assert(b>=0&&b<30,'gap '+b);}
  await p.ctx.close();}
});
await test('v20.48: «Prindi A4» — one sheet, no menus and buttons on the paper, the page comes back as it was',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:900}});await p.goto(BASE+'assets/os-moistlik-v204800.css');
 await p.setContent('<meta charset="utf-8"><body class="os93 hd59 org67"><header class="band">menu</header><main class="in"><nav class="sub67">tabs</nav><section class="panel"><h2>Müük</h2><form>f</form><table class="report">'+'<tr><td>Rida</td><td>1</td></tr>'.repeat(50)+'</table></section><p class="pr48"><button type="button" data-pr48>Prindi A4</button></p><header class="ph48"><b>Aruanne</b><span>1.1</span></header></main>');
 await p.addStyleTag({url:BASE+'assets/os-moistlik-v204800.css'});await p.evaluate(()=>{window.print=()=>{window.__p=(window.__p||0)+1;}});await p.addScriptTag({url:BASE+'assets/os-moistlik-v204800.js'});
 const st=()=>p.evaluate(()=>{const v=s=>document.querySelector(s).getClientRects().length>0,m=document.querySelector('main');return {band:v('.band'),nav:v('.sub67'),form:v('form'),btn:v('[data-pr48]'),head:v('.ph48'),z:Number(m.style.zoom||1),w:m.style.width,h:m.scrollHeight,p:window.__p||0}});
 const a=await st();assert(a.band&&a.btn&&!a.head,'before '+JSON.stringify(a));await p.click('[data-pr48]');const r=await st();
 assert(r.p===1&&r.head&&!r.band&&!r.nav&&!r.form&&!r.btn&&r.z<1&&r.z>=.58&&r.h*r.z<=1011,JSON.stringify(r));
 await p.waitForTimeout(1700);const b=await st();assert(b.band&&b.btn&&!b.head&&b.z===1&&!b.w,'after '+JSON.stringify(b));await p.ctx.close();
});
await test('v21.0.14: lower cards — the example with a note, two pizzas, sauce and drink fits the Kolde tablet whole; buttons ≥ 50 px, pizza names as big as before; without pp-k7 the old size is back',async()=>{
 const p=await page(browser,{viewport:{width:1371,height:680}});await p.addInitScript(()=>localStorage.setItem('pp1763-valmis','col'));
 await p.goto(url);await p.waitForTimeout(3000);
 const st=()=>p.evaluate(()=>{const c=document.querySelector('#newOrders .ordercard'),r=c.getBoundingClientRect();return {b:r.bottom,h:r.height,btn:[...c.querySelectorAll('.cardfoot>button')].filter(b=>b.getClientRects().length).map(b=>b.offsetHeight),name:getComputedStyle(c.querySelector('.product-line .pp177-name')).fontSize}});
 const a=await st();await p.evaluate(()=>document.documentElement.classList.remove('pp-k7'));await p.waitForTimeout(300);const b=await st();
 assert(a.b<=680&&a.btn.every(x=>x>=50)&&a.name===b.name&&b.h-a.h>=50,JSON.stringify({a,b}));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.41: customer page in the language of the phone, the day of a pre-order, the state on the tab',async()=>{
 for(const [q,lang,cook,day,tab,big] of [['','en','We are making your order',/Ready on \d+\.\d+ at about \d\d:\d\d/,'In the kitchen',390],['&l=ru','ru','Готовим твой заказ',/Будет готов \d+\.\d+ примерно в \d\d:\d\d/,'Готовится',320],['&l=et','et','Valmistame sinu tellimust',/Valmib \d+\.\d+ umbes kell \d\d:\d\d/,'Valmistamisel',320]]){
  const p=await page(browser,{viewport:{width:big,height:760}});await p.setExtraHTTPHeaders({'Accept-Language':'en-GB,en;q=0.9'});
  await p.route('**/api/track-status.php*',r=>r.fulfill({json:{ok:true,status:'active',fresh:true,number:'5',brand:'peetri',rated:0,ready_at:new Date(Date.now()+3*86400000).toISOString(),place:{name:'Kose',address:'Kose 1',phone:'5551234'}}}));
  await p.goto(BASE+'t.php?t=65.ABCDEFGHJKLM'+q);await p.waitForFunction(()=>document.querySelector('#t29').dataset.state==='cooking');
  const r=await p.evaluate(()=>({l:document.documentElement.lang,t:document.querySelector('#t29').innerText,title:document.title,w:document.documentElement.scrollWidth-innerWidth,nav:[...document.querySelectorAll('header nav a')].map(a=>a.getBoundingClientRect().height)}));
  assert(r.l===lang&&r.t.includes(cook)&&day.test(r.t.replace(/\s+/g,' '))&&r.title.startsWith(tab+' ·'),JSON.stringify(r));assert(r.w<=0&&r.nav.length===3&&r.nav.every(h=>h>=44),'layout '+JSON.stringify(r));
  assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();}
});
await test('v21.0.41: Otsas tapped while the server was answering is sent, not put back',async()=>{
 const p=await page(browser);let slow=false,marks=[];const posts=[];
 await p.route('**/api/otsas-v19360.php*',async r=>{const post=r.request().method()==='POST';if(post)for(const c of r.request().postDataJSON().changes){posts.push(c);marks=marks.filter(k=>k!==c.k);if(!c.a)marks.push(c.k);}const m=[...marks];if(slow)await new Promise(x=>setTimeout(x,900));await r.fulfill({json:{ok:true,known:true,marks:m}}).catch(()=>{});});
 await p.goto(url);await p.waitForFunction(()=>window.PP19360);await p.waitForTimeout(3500);slow=true;
 const k=await p.evaluate(()=>{const x=products.find(x=>x.available);PP19360.sync();return new Promise(ok=>setTimeout(()=>{x.available=false;ok(x.category+'|'+x.name);},300));});
 await p.waitForTimeout(3500);const now=await p.evaluate(k=>products.find(x=>x.category+'|'+x.name===k).available,k);
 assert(now===false,'the tap was put back');assert(posts.some(c=>c.k===k&&c.a===false),'the tap was not sent '+JSON.stringify(posts));assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.41: «Hiljem» does not hide a new message of the owner; a failed «Tehtud» says so; the fifth task is counted',async()=>{
 const p=await page(browser);let tasks=[{id:'t1',t:'Puhasta ahi',due:''}],notice=null;
 await p.route('**/api/owner-msg-v1881.php*',r=>r.request().method()==='POST'?r.fulfill({status:503,json:{ok:false}}):r.fulfill({json:{ok:true,notice,tasks}}));
 const again=()=>p.evaluate(()=>document.dispatchEvent(new Event('visibilitychange')));
 await p.goto(url);await p.waitForSelector('.pp1881-msg',{timeout:15000});await p.evaluate(()=>document.querySelector('.pp1881-msg .t .ok').click());await p.waitForFunction(()=>/Ei salvestunud/.test(document.body.innerText));
 await p.evaluate(()=>document.querySelector('.pp1881-msg .later').click());await again();await p.waitForTimeout(500);assert(await p.$('.pp1881-msg')===null,'«Hiljem» does not hide');
 notice={id:'n9',t:'Homme kontroll'};await again();await p.waitForSelector('.pp1881-msg .n');
 tasks=[1,2,3,4,5,6].map(i=>({id:'t'+i,t:'Asi '+i,due:''}));await again();await p.waitForFunction(()=>/Veel 2 ülesannet/.test(document.querySelector('.pp1881-msg')?.innerText||''));
 p.errors=p.errors.filter(e=>!/503/.test(e));assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.46: Taigna tellimine tells in a line on the page, no window that stops the orders',async()=>{
 const p=await page(browser,{viewport:{width:1280,height:800}});let win=0;p.on('dialog',d=>{win++;d.dismiss().catch(()=>{})});
 await p.route('**/api/dough.php*',async r=>{const j=await (await r.fetch()).json();const at=new Date();
  return r.fulfill({json:{...j,orders:[{id:'a'.repeat(16),created_at:at.toISOString(),delivery_date:new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn'}).format(new Date(Date.now()+86400000)),status:'Tellitud',revision:0,editable:true,editable_until:new Date(Date.now()+3600000).toISOString(),items:[{key:'frozen',name:'Külmutatud pitsapall',packages:3}],history:[]}]}});});
 await p.goto(BASE+'dough.php?embed=1');await p.waitForTimeout(1500);await p.click('#pp144-history-toggle');await p.waitForSelector('#history [data-edit]');
 await p.evaluate(()=>{const n=Date.now();Date.now=()=>n+7200000;document.querySelector('#history [data-edit]').click()});await p.waitForTimeout(500);
 const r=await p.evaluate(()=>{const m=document.querySelector('#message');return {t:m.textContent,vis:m.getClientRects().length>0}});
 assert(r.t==='Muutmise aeg on läbi.'&&r.vis&&!win,JSON.stringify({r,win}));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.48: screen — the owner\'s photo of an ad comes from the screen without the internet; a night part belongs to the evening it began; after a lost answer it asks again in 15 s',async()=>{
 const c=await browser.newContext(),p=await c.newPage();await c.route('**/tv.php?c=abc123&f=*',r=>r.fulfill({contentType:'image/webp',body:'FOTO'}));await p.goto(BASE+'tv.php?eel=2');
 await p.evaluate(async()=>{const g=await navigator.serviceWorker.register('ekraan-sw-v203800.js',{scope:'./tv.php'});await new Promise(ok=>{(function w(){if(g.active&&navigator.serviceWorker.controller)ok();else setTimeout(w,50);})();});
  await (await caches.open('pp-ekraan-1')).put(new URL('tv.php?c=abc123&f=0f0f',location.href).href,new Response('FOTO'));});
 await c.unroute('**/tv.php?c=abc123&f=*');await c.setOffline(true);assert(await p.evaluate(()=>fetch('tv.php?c=abc123&f=0f0f').then(r=>r.text(),()=>'no'))==='FOTO','photo of the ad is gone without the internet');await c.close();
 const src=await (await fetch(BASE+'assets/ekraan-v203800.js')).text(),fn=src.slice(src.indexOf('function fits(s){'),src.indexOf('/* v20.44: F.y'));
 const at=(iso,s)=>new Function('Date','off','eel','two','s',fn+'return fits(s);')(class extends Date{constructor(...a){a.length?super(...a):super(iso)}static now(){return Date.parse(iso)}},0,null,n=>(n<10?'0':'')+n,s);
 const lp={a:'22:00',b:'02:00',d:'lp'},er={a:'22:00',b:'02:00',d:'er'};
 assert(at('2027-01-04T01:00:00Z',lp)&&!at('2027-01-04T23:00:00Z',lp),'Sunday night');assert(!at('2027-01-04T01:00:00Z',er)&&at('2027-01-09T01:00:00Z',er),'Friday night');
 assert(at('2027-01-04T01:00:00Z',{...lp,to:'2027-01-03'})&&!at('2027-01-05T01:00:00Z',{a:'22:00',b:'02:00',to:'2027-01-03'}),'last night');assert(at('2027-01-04T12:00:00Z',{a:'11:00',b:'14:00',d:'er'}),'an ordinary part');
 assert(/setTimeout\(poll,j&&j\.l&&F\?60000:15000\)/.test(src),'poll');
});
await test('v21.0.48: Robinsoni OS on a phone — long pizza names in two lines, five tabs with room, dates not cut, one kind of arrow',async()=>{
 const p=await browser.newPage({viewport:{width:360,height:740}}),A=BASE+'assets/';await p.goto(A+'os-pakk-v214100.css');
 const css=(await (await fetch(BASE+'os/')).text()).length?['os-base-a-v19650','os-base-b-v19650','os-tooted-v19580','os-kasv-v19950','os-piltidega-v207000','os-menuu-v206000','os-pakk-v214100']:[];
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 org67 v-kampaaniad"><nav class="sub67">'+['Kampaaniad','Postitused','Trükised','Ekraanid','Küsimused'].map((t,i)=>'<a href="#"'+(i?'':' aria-current="page"')+'><svg></svg><span>'+t+'</span></a>').join('')+'</nav><main class="in"><section class="sold580"><ol class="top one580"><li><span class="nm"><i class="ph70"></i><a class="tl30" href="#">Quattro Stagioni suure singiga</a></span><svg class="hb"></svg><b>124</b></li></ol></section><ul class="ls95"><li><a href="#"><strong aria-hidden="true">›</strong></a></li></ul><form class="f95"><label>Nimi<input></label><label>Algus<input type="date"></label></form></main>');
 for(const f of css)await p.addStyleTag({url:A+f+'.css'});
 const r=await p.evaluate(()=>{const q=s=>document.querySelector(s),R=e=>e.getBoundingClientRect();return {h:R(q('.nm a')).height,lh:parseFloat(getComputedStyle(q('.nm a')).lineHeight)||19,date:R(q('input[type=date]').parentElement).width,form:R(q('form')).width,arrow:getComputedStyle(q('.ls95 strong')).fontSize,over:document.documentElement.scrollWidth}});
 assert(r.h-22<=r.lh*2+2,'name '+JSON.stringify(r));assert(r.date>r.form*.8,'date '+JSON.stringify(r));assert(r.arrow==='0px'&&r.over<=360,JSON.stringify(r));await p.close();
});
await test('v21.0.50: side pages of the kitchen — a tablet that is off is not a fault, a lost answer to a switch is asked again, a bad order link is two lines',async()=>{
 const p=await page(browser),now=Math.floor(Date.now()/1000),d=(o)=>({seen:now,mode:'live',live_at:now,version:'1',kind:'Android · Chrome',...o});
 await p.route('**/api/heartbeat.php',r=>r.fulfill({contentType:'application/json',body:JSON.stringify({ok:true,now,server_version:'2',devices:[d({seen:now-90000,live_at:now-90000,name:'Vana'}),d({name:'Hea',version:'2',bat:50}),d({name:'Kinni jäi',live_at:now-600})]})}));
 await p.goto(BASE+'devices-v1795.php');await p.waitForSelector('.device');
 const r=await p.evaluate(()=>({n:['total','online','warnings'].map(i=>document.getElementById(i).textContent).join(),c:[...document.querySelectorAll('.device')].map(x=>x.innerText.replace(/\s+/g,' '))}));
 assert(r.n==='3,2,1','counts '+r.n);assert(/^Kinni jäi Tellimused ei uuene/.test(r.c[0])&&/Vana versioon/.test(r.c[0]),r.c[0]);assert(/^Hea Ühenduses Aku 50%$/.test(r.c[1]),r.c[1]);assert(/^Vana Pole ühenduses Viimati eile kell|^Vana Pole ühenduses Viimati \d/.test(r.c[2]),r.c[2]);
 let on=false;await p.route('**/api/official-wait-switch-v1852.php',r=>{if(r.request().method()==='POST'){on=true;return r.abort();}return r.fulfill({contentType:'application/json',body:JSON.stringify({ok:true,on,status:false,wolt:false})});});
 await p.route('**/api/official-dryrun-v1833.php',r=>r.fulfill({contentType:'application/json',body:JSON.stringify({ok:true,summary:{total:1,today:1,today_ok:0,today_bad:1},rows:[{at:new Date().toISOString(),action:'ready',number:'7',request:'PUT /x',result:'write_unknown'}]})}));
 await p.setViewportSize({width:360,height:760});await p.goto(BASE+'site-sync-v1833.php');await p.waitForSelector('.pp1833-row');
 await p.click('#pp1852-toggle');await p.waitForFunction(()=>document.getElementById('pp1852-state').textContent==='Sees');
 const s=await p.evaluate(()=>({e:document.getElementById('pp1852-err').textContent,other:document.getElementById('pp1853-state').textContent,b:document.querySelector('.pp1833-list').innerText,h:document.getElementById('pp1833-state').textContent,w:document.documentElement.scrollWidth}));
 assert(s.e===''&&s.other==='Väljas','switch '+JSON.stringify(s));assert(!/PUT|write_/.test(s.b)&&/1 vajutus ei läinud läbi/.test(s.h)&&s.w<=360,'list '+JSON.stringify(s));
 await p.goto(BASE+'tracking.php?t=x');await p.waitForSelector('.gone50');assert(await p.evaluate(()=>document.querySelector('.tracking').innerText.replace(/\s+/g,' ').trim())==='Tellimuse jälgimine Link ei kehti Küsi tellimuse kohta pitseeriast.','bad link');
 await p.ctx.close();
});
await test('v21.0.51: Ooteaeg not on the website yet is said once and stands in the window',async()=>{
 const p=await page(browser);let late=true;
 await p.route('**/api/wait-time.php*',r=>r.fulfill({json:{ok:true,minutes:40,auto:false,...(late?{site_late:true}:{})}}));
 await p.route('**/api/site-control-v1884.php*',r=>r.fulfill({json:{ok:true,pause_on:true,otsas_on:false,site:{closed:false,delivery:true},ours:{toppings:[],products:[]},now:Math.floor(Date.now()/1000)}}));
 await p.goto(url);await p.waitForFunction(()=>window.PP1884&&/Ooteaeg 40 min ei jõudnud veel kodulehele/.test(document.body.innerText),null,{timeout:20000});
 await p.evaluate(()=>document.querySelector('#pp1722-wait').click());
 await p.waitForFunction(()=>/Kodulehel on veel eelmine ooteaeg/.test(document.querySelector('#pp1884-pop')?.innerText||''));
 assert(!p.errors.length,p.errors.join(' | '));await p.ctx.close();
});
await test('v21.0.68: Seaded — a link opens a section at its heading, the phone\'s «back» returns to the list',async()=>{
 const c=await browser.newContext({viewport:{width:390,height:700}}),p=await c.newPage(),U=BASE+'seaded-proov';
 await p.route('**/seaded-proov*',r=>r.fulfill({contentType:'text/html',body:'<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="'+BASE+'assets/os-v19190.css"><body class="os93"><main><div class="st19" id="st19" data-open=""><nav class="st19-nav"><a href="#sms" data-st19="sms">SMS</a><a href="#lulitid" data-st19="lulitid">Lülitid</a></nav><div class="st19-body"><section class="panel st19-sec" id="sms"><a href="#" data-st19-back>Seaded</a></section><section class="panel st19-sec" id="lulitid74" data-st19-sec="lulitid"><a href="#" data-st19-back>Seaded</a><div style="height:900px"></div><details id="lulitid" open><summary>x</summary></details><div style="height:900px"></div></section></div></div></main><script src="'+BASE+'assets/os-v19190.js"></script>'}));
 const st=()=>p.evaluate(()=>[scrollY,[...document.querySelectorAll('.st19-sec.on')].map(s=>s.id).join(),!!document.querySelector('.st19-nav').offsetWidth,location.hash].join(' '));
 await p.goto(U+'#lulitid');await p.waitForTimeout(150);assert(await st()==='0 lulitid74 false #lulitid','link '+await st());
 await p.goto('about:blank');await p.goto(U);assert(await st()==='0  true ','list '+await st());
 await p.click('[data-st19="sms"]');assert(await st()==='0 sms false #sms','open '+await st());
 await p.goBack();await p.waitForTimeout(80);assert(await st()==='0  true ','phone back '+await st());
 await p.click('[data-st19="lulitid"]');await p.click('#lulitid74 [data-st19-back]');await p.waitForTimeout(80);assert(await st()==='0  true ','own back '+await st());
 await p.goto('about:blank');await p.goto(U+'#sms');await p.click('#sms [data-st19-back]');await p.waitForTimeout(80);assert(await st()==='0  true ','back from a link '+await st());
 await p.setViewportSize({width:1100,height:700});await p.goto('about:blank');await p.goto(U+'#lulitid');await p.waitForTimeout(150);assert(await st()==='0 lulitid74 true #lulitid','computer '+await st());await c.close();
});
await test('v21.0.86: menu behind the QR — a page seen before opens without the internet and says so, another pizzeria does not, prices come fresh when the internet is back',async()=>{
 const c=await browser.newContext({viewport:{width:360,height:740}}),p=await c.newPage();await p.goto(BASE+'m.php?c=mffffffffff&l=et');const text=await (await fetch(await p.evaluate(()=>document.querySelector('link').href))).text(); // the page itself may not fetch (CSP)
 await p.evaluate(async text=>{const g=await navigator.serviceWorker.register('menuu-sw-v218600.js',{scope:'./m.php'});await new Promise(ok=>{(function w(){if(g.active&&navigator.serviceWorker.controller)ok();else setTimeout(w,50);})();});
  const css=document.querySelector('link').href,x=await caches.open('pp-menuu-1');await x.put(css,new Response(text,{headers:{'Content-Type':'text/css'}}));
  await x.put(new URL('m.php?c=m0123456789&l=et',location.href).href,new Response('<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="'+css+'"><body class="peetri on86"><header><div class="pr58">Praegu umbes 20 min</div></header><main><h2>Pitsad</h2></main><p class="va86">Internetti pole.</p><div class="ba86"><a class="te-86" href="#">Telli</a></div>',{headers:{'Content-Type':'text/html'}}));},text);
 await c.setOffline(true);
 for(const q of ['c=m0123456789&l=et','c=m0123456789','c=m0123456789&l=et&v=laps']){await p.goto(BASE+'m.php?'+q);
  const r=await p.evaluate(()=>['.va86','.pr58','.ba86','h2'].map(x=>document.querySelector(x).getClientRects().length?1:0).join('')+' '+Math.round(document.querySelector('.va86').getBoundingClientRect().top));assert(r==='1001 0',q+' '+r);}
 const no=await p.goto(BASE+'m.php?c=meeeeeeeeee').then(()=>'opened',()=>'no');assert(no==='no','another pizzeria '+no);
 await c.setOffline(false);const f=await p.goto(BASE+'m.php?c=m0123456789&l=et');assert(f.status()===404&&await p.evaluate(()=>!document.body.dataset.vana),'the server first '+f.status());await c.close();
});
await test('v21.0.92: Hommik minutiga goes card by card with readable buttons, a new order lights its pizzeria on the map',async()=>{
 const c=await browser.newContext({viewport:{width:360,height:740}}),p=await c.newPage(),A=BASE+'assets/';await p.goto(A+'os-hommik-v219200.css');
 const css=['os-base-a-v19650','os-base-b-v19650','os-piltidega-v207000','os-menuu-v206000'];
 await p.setContent('<meta charset="utf-8"><body class="pp1861-owner os93 org67 v-hommik"><main class="in"><section class="ho92" data-hommik92><header><h1>Hommik minutiga</h1><button type="button" data-kuula92 hidden>Kuula</button><a href="#">Sulge</a></header><nav class="jo92">'+[1,2,3].map(i=>'<a href="#k'+i+'"><i></i></a>').join('')+'</nav><div class="ra92" tabindex="0">'+[1,2,3].map(i=>'<article id="k'+i+'" data-et="" data-ru=""><h2>Kaart</h2><p class="su92h">12 580 €</p></article>').join('')+'</div><div class="nu92"><button type="button" data-tagasi92>Eelmine</button><button type="button" data-edasi92>Järgmine</button></div></section></main>');
 for(const f of [...css,'os-hommik-v219200'])await p.addStyleTag({url:A+f+'.css'});await p.addScriptTag({url:A+'os-hommik-v219200.js'});
 const st=()=>p.evaluate(()=>{const q=s=>document.querySelector(s),b=getComputedStyle(q('[data-edasi92]'));return {on:document.querySelectorAll('.jo92 .on92').length,white:b.backgroundColor==='rgb(255, 255, 255)',end:q('[data-edasi92]').disabled,w:document.documentElement.scrollWidth}});
 const r=await st();assert(r.on===1&&!r.white&&!r.end&&r.w<=360,JSON.stringify(r));
 await p.click('[data-edasi92]');await p.waitForFunction(()=>document.querySelectorAll('.jo92 .on92').length===2);await p.waitForTimeout(500);await p.keyboard.press('ArrowRight');await p.waitForFunction(()=>document.querySelector('[data-edasi92]').disabled);
 const m=await c.newPage();await m.goto(A+'os-kaardil-v219200.css');
 await m.setContent('<meta charset="utf-8"><body class="os93"><main><section class="ka92" data-kaart92><svg>'+[[47,3,'Kolde'],[65,0,'Kose']].map(x=>'<g class="kp92" data-id="'+x[0]+'" data-n="'+x[1]+'" data-nm="'+x[2]+'"><circle class="hl92"/><circle class="tp92"/></g>').join('')+'</svg><p data-uus92></p></section></main>');
 await m.addScriptTag({url:A+'os-kaardil-v219200.js'});const lit=()=>m.evaluate(()=>[...document.querySelectorAll('.uus92')].map(x=>x.dataset.id).join());assert(await lit()==='','nothing lit at the start');
 await m.evaluate(()=>{const e=document.querySelector('main'),n=e.cloneNode(true);n.querySelector('[data-id="65"]').dataset.n='1';e.replaceChildren(...n.childNodes);});
 await m.waitForFunction(()=>/Kose/.test(document.querySelector('[data-uus92]').textContent));assert(await lit()==='65','lit '+await lit());
 await c.close();
});
await browser.close();
const failed=results.filter(r=>!r.ok);
console.log(`\n${results.length-failed.length}/${results.length} passed`);
process.exit(failed.length?1:0);
})();
