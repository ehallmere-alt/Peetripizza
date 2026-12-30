/* Peetri Pizza: 6 scripts in one file, same run order as the separate <script> tags (tools/js-bundle.js). Do not edit; edit the sources and rebuild. */
/* == assets/header-v127.js == */
try{(function(){
/* Peetri Pizza v12.6 — fullscreen is local display only, no server writes. */
(()=>{const b=document.getElementById('pp126-fullscreen');if(!b)return;
function sync(){const active=!!document.fullscreenElement;b.setAttribute('aria-pressed',String(active));b.setAttribute('aria-label',active?'Välju täisekraanilt':'Täisekraan');const span=b.querySelector('span');if(span)span.textContent=active?'Välju':'Täisekraan';}
b.addEventListener('click',async()=>{try{if(document.fullscreenElement){await document.exitFullscreen();}else if(document.documentElement.requestFullscreen){await document.documentElement.requestFullscreen();}else{throw Error('unsupported');}}catch(_){const toast=document.getElementById('toast');if(toast){toast.textContent='Täisekraan pole selles brauseris saadaval';toast.classList.add('show');setTimeout(()=>toast.classList.remove('show'),2800);}}sync();});
document.addEventListener('fullscreenchange',sync);sync();})();

/* v12.7: indicate when the statistics page is active. */
(()=>{const stats=document.querySelector('.pp126-stats-btn');if(!stats)return;
const update=()=>{const page=document.querySelector('.page.active, .page.is-active, [data-page].active');const active=!!(page&&(page.id==='statisticsPage'||page.id==='statsPage'||page.dataset.page==='statistics'));if(active)stats.setAttribute('aria-current','page');else stats.removeAttribute('aria-current');};
const target=document.querySelector('main')||document.body;
const observer=new MutationObserver(update);observer.observe(target,{subtree:true,attributes:true,attributeFilter:['class','hidden']});update();
})();
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
/* == assets/header-v129.js == */
try{(function(){
/* v12.9 — live workload counters derived from rendered tickets, not synthetic totals. */
(()=>{
 const newHost=document.getElementById('newOrders');
 const activeHost=document.getElementById('activeOrders');
 const newOut=document.getElementById('pp129-new-count');
 const activeOut=document.getElementById('pp129-active-count');
 const wrap=document.getElementById('pp129-workload');
 if(!newHost||!activeHost||!newOut||!activeOut||!wrap)return;
 let scheduled=false;
 const count=(host)=>host.querySelectorAll('.ordercard[data-order-id]').length;
 function update(){
   scheduled=false;
   const n=count(newHost),a=count(activeHost);
   if(newOut.textContent!==String(n))newOut.textContent=String(n);
   if(activeOut.textContent!==String(a))activeOut.textContent=String(a);
   wrap.setAttribute('aria-label',`Uued tellimused: ${n}. Valmistamisel: ${a}.`);
   wrap.classList.toggle('pp129-has-new',n>0);
 }
 function queue(){if(scheduled)return;scheduled=true;requestAnimationFrame(update);}
 const observer=new MutationObserver(queue);
 observer.observe(newHost,{childList:true});
 observer.observe(activeHost,{childList:true});
 update();
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)queue();});
})();
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
/* == assets/stats-v143.js == */
try{(function(){
/* v14.3: compact day report, preserves original print and stats calculations. */
(()=>{
const toggle=document.getElementById('pp143-toggle');
const body=document.getElementById('pp143-report-body');
const print=document.getElementById('pp105-print');
if(!toggle||!body)return;
const update=open=>{body.hidden=!open;toggle.setAttribute('aria-expanded',String(open));toggle.textContent=open?'Peida aruanne ▴':'Näita aruannet ▾';};
update(false);
toggle.addEventListener('click',()=>update(body.hidden));
if(print)print.addEventListener('click',()=>{
  const wasHidden=body.hidden;
  if(wasHidden)update(true);
  window.addEventListener('afterprint',()=>{if(wasHidden)update(false);},{once:true});
},true);
})();
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
/* == assets/order-adapter.js == */
try{(function(){
/* Peetri Pizza Service App: browser-only read-only import adapter.
 * Never store or show customer PII, secure_id, session keys, full original payloads.
 */
(function (root) {
 'use strict';
 const own=(v,k)=>Object.prototype.hasOwnProperty.call(v,k);
 const statuses={new:'new',pending:'new',received:'new',sent:'new',waiting:'new',confirmed:'active',accepted:'active',preparing:'active',in_progress:'active',processing:'active',ready:'done',completed:'done',picked_up:'done',cancelled:'done',canceled:'done',declined:'done'};
 function unwrap(payload){
  if(Array.isArray(payload))return payload;
  if(!payload || typeof payload!=='object')throw Error('JSON peab olema tellimuste massiiv või tellimuste objekt.');
  const parts=Object.values(payload);
  if(parts.every(v=>v&&typeof v==='object'&&!Array.isArray(v)))return parts;
  for(const key of ['orders','data','results','items'])if(Array.isArray(payload[key]))return payload[key];
  throw Error('Tellimuste nimekirja ei leitud.');
 }
 function isoDate(value){const d=typeof value==='number'?new Date(value):new Date(value||'');return Number.isFinite(d.getTime())?d.getTime():null;}
 function sanitizeItems(o){
  // A conservative allowlist. Do not infer item text from arbitrary free-form messages.
  const input=Array.isArray(o.products)?o.products:Array.isArray(o.items)?o.items:Array.isArray(o.order_items)?o.order_items:[];
  return input.slice(0,24).map((p)=>{
    if(Array.isArray(p))return [String(p[0]??'Toode').slice(0,90),Math.max(1,Math.min(99,Number(p[1])||1))];
    if(!p||typeof p!=='object')return null;
    const name=typeof p.product_name==='string'?p.product_name:typeof p.name==='string'?p.name:typeof p.title==='string'?p.title:'Toode';
    return [name.slice(0,90),Math.max(1,Math.min(99,Number(p.quantity??p.qty??1)||1))];
  }).filter(Boolean);
 }
 function normalize(payload){
  const arr=unwrap(payload);
  if(arr.length>3000)throw Error('Liiga suur fail: kuni 3000 tellimust.');
  const out=[], seen=new Set();
  for(const [i,o] of arr.entries()){
   if(!o||typeof o!=='object'||Array.isArray(o))continue;
   const rawStatus=String(o.status??'').toLowerCase().trim();
   const status=statuses[rawStatus]||'active';
   const rawNumber=o.order_number??o.number??o.id??(i+1);
   const number=String(rawNumber).slice(0,24).replace(/[^\w.-]/g,'')||String(i+1);
   const id='preview-'+i; if(seen.has(id))continue; seen.add(id);
   const created=isoDate(o.time_confirmed??o.time_sent??o.created_at??o.created??o.date);
   const expected=isoDate(o.time_expected);
   const estimated=Math.max(1,Math.min(240,Number(o.estimated_minutes)||20));
   const safeCreated=created??Date.now();
   const minutes=expected?Math.max(1,Math.min(1440,Math.round((expected-safeCreated)/60000))):estimated;
   const serving=String(o.serving??'').toLowerCase().includes('deliver')?'delivery':'takeAway';
   out.push({id,number,status,items:sanitizeItems(o),amount:Math.max(0,Number(o.total_amount??o.amount)||0),created:safeCreated,minutes,serving,payment:String(o.payment_type??'—').slice(0,24),completed:isoDate(o.time_completed??o.time_ready)||0,preview:true});
  }
  return out;
 }
 const api={normalize};
 if(typeof module!=='undefined'&&module.exports)module.exports=api;
 if(root)root.PeetriOrderAdapter=api;
})(typeof window!=='undefined'?window:undefined);
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
/* == assets/sound-v141.js == */
try{(function(){
/* Peetri Pizza v14.1 — local Web Audio notifications, never communicates with upstream API.
   v18.28: louder master (−26 dB, ×12, gain 1.9), new default tone "peetri", reliable context uses the chosen tone.
   v17.64: owner «эти не слышно» — new loud tones (bell, alarm, beep) in 1–3 kHz that cut through kitchen noise,
   master compressor+gain instead of the old .28 amplitude cap; old tones kept as options.
   v19.68: owner 19.12 «коллеги сказали раздражает» — default tone "pehme" (two soft mallet notes, once), Seaded offers
   Pehme/Tavaline/Vali; no squashing compressor any more (only a limiter against clipping), so the volume slider is honest;
   own short sounds per event (alusta, dough, tap); play(kind,level) lets repeats ring quieter. */
(function(){
 'use strict';
 const AudioCtor=window.AudioContext||window.webkitAudioContext;
 const allowedTones=new Set(['pehme','tavaline','vali','peetri','bell','alarm','beep','double','classic','soft']);
 const read=(key,fallback)=>{try{const v=JSON.parse(localStorage.getItem(key));return v===null?fallback:v}catch(_){return fallback}};
 const TONE_KEY='pp-sound-tone-v19680'; // v19.68: new key, so every kitchen starts on the soft tone
 const state={tone:read(TONE_KEY,'pehme'),volume:read('pp-sound-volume-v141',80)};
 if(!allowedTones.has(state.tone))state.tone='pehme';
 state.volume=Math.max(0,Math.min(100,Number(state.volume)||0));
 let ctx=null,bus=null,needsGesture=true,failed=false,activePromise=null,mul=1;
 // v19.68: limiter only (above −3 dBFS), below that the signal passes 1:1 — the old −26 dB ×12 compressor made every tone shrill and equally loud
 function makeBus(c){const comp=c.createDynamicsCompressor();comp.threshold.value=-3;comp.knee.value=0;comp.ratio.value=20;comp.attack.value=.002;comp.release.value=.1;comp.connect(c.destination);return comp;}
 const id=name=>document.getElementById(name);
 const enabled=()=>!!read('pp-sound-v1',false);
 const save=(key,value)=>{try{localStorage.setItem(key,JSON.stringify(value))}catch(_){}};
 function update(){
   const status=id('pp141-sound-status-text'),dot=id('pp141-sound-status-dot');
   const btn=id('pp141-activate-sound');
   if(!status)return;
   let message,kind;
   if(!AudioCtor){message='See brauser ei toeta Web Audio heli';kind='error';}
   else if(!enabled()){message='Heliteavitused on välja lülitatud';kind='off';}
   else if(ctx?.state==='running' || reliableCtx?.state==='running'){
     message=state.volume===0?'Heli aktiveeritud · helitugevus 0%':'Heli aktiveeritud · valmis uueks tellimuseks';kind='ok';
   }else if(failed){message='Heli ei käivitu · puuduta „Aktiveeri heli”';kind='warn';}
   else {message='Heli vajab üht puudutust · vali „Aktiveeri heli”';kind='warn';}
   status.textContent=message;dot.dataset.state=kind;
   if(btn){btn.disabled=!AudioCtor;btn.textContent=ctx?.state==='running'?'✓ Heli aktiivne':'▶ Aktiveeri heli';}
   const range=id('pp141-sound-volume');if(range)range.value=String(state.volume);
   const label=id('pp141-volume-value');if(label)label.textContent=state.volume+'%';
   const select=id('pp141-sound-tone');if(select)select.value=state.tone;
 }
 function unlock(){
   if(!AudioCtor){failed=true;update();return Promise.resolve(false)}
   try{
     if(!ctx){ctx=new AudioCtor();ctx.onstatechange=()=>{needsGesture=ctx.state!=='running';update()};
       try{bus=makeBus(ctx);}catch(_){bus=null;}}
     if(ctx.state==='running'){needsGesture=false;failed=false;update();return Promise.resolve(true)}
     // v18.46.5 (owner, iPhone: «звук … не нажимается»): call resume() on EVERY tap. Before, a resume() started outside a tap
     // could stay pending forever on iOS, and every later tap just waited on it. Also play one silent sample inside the tap
     // (iOS unlock) and, if the context stays "interrupted"/suspended, build a fresh one inside the same tap.
     const kick=c=>{try{const b=c.createBuffer(1,1,22050),s=c.createBufferSource();s.buffer=b;s.connect(c.destination);s.start(0);}catch(_){}};
     kick(ctx);
     const first=ctx.resume();
     activePromise=Promise.race([first.then(()=>ctx.state==='running'),new Promise(r=>setTimeout(()=>r(false),900))]).then(ok=>{
       if(ok||ctx.state==='running')return true;
       // still blocked: a fresh context (the tap is still the latest user action, iOS usually accepts it)
       try{const old=ctx;ctx=new AudioCtor();ctx.onstatechange=()=>{needsGesture=ctx.state!=='running';update()};
        try{bus=makeBus(ctx);}catch(_){bus=null;}
        kick(ctx);try{old.close();}catch(_){}
        return ctx.resume().then(()=>ctx.state==='running').catch(()=>false);}catch(_){return false}
     }).then(ok=>{needsGesture=!ok;failed=!ok;update();return ok;}).catch(()=>{failed=true;needsGesture=true;update();return false}).finally(()=>{activePromise=null});
     update();return activePromise;
   }catch(_){failed=true;needsGesture=true;update();return Promise.resolve(false)}
 }
 function oscillatorAt(start,hz,duration,wave,level){
   const osc=ctx.createOscillator(),env=ctx.createGain();
   osc.type=wave;osc.frequency.setValueAtTime(hz,start);
   const amplitude=Math.max(.0001,Math.min(1,level*mul*(state.volume/100)));
   env.gain.setValueAtTime(.0001,start);
   env.gain.exponentialRampToValueAtTime(amplitude,start+.015);
   env.gain.exponentialRampToValueAtTime(.0001,start+duration);
   osc.connect(env);env.connect(bus||ctx.destination);
   osc.start(start);osc.stop(start+duration+.015);
   osc.onended=()=>{osc.disconnect();env.disconnect()};
 }
 // v17.64 bell: inharmonic partials like a counter bell, decays naturally
 function bellAt(t,hz,level){
   [[1,1,1.1],[2.76,.55,.7],[5.4,.3,.45],[8.93,.15,.3]].forEach(([m,l,d])=>{
     const osc=ctx.createOscillator(),env=ctx.createGain();osc.type='sine';osc.frequency.setValueAtTime(hz*m,t);
     const a=Math.max(.0001,Math.min(1,level*l*mul*(state.volume/100)));
     env.gain.setValueAtTime(.0001,t);env.gain.exponentialRampToValueAtTime(a,t+.004);env.gain.exponentialRampToValueAtTime(.0001,t+d);
     osc.connect(env);env.connect(bus||ctx.destination);osc.start(t);osc.stop(t+d+.02);osc.onended=()=>{osc.disconnect();env.disconnect()};
   });
 }
 // v19.68 soft mallet (marimba-like): sine body + short wooden attack, no square waves
 function malletAt(t,hz,level,decay){
   const d=decay||.45;
   [[1,1,d*2.6],[4,.35,.35],[3,.12,.8]].forEach(([m,l,len])=>{
     const osc=ctx.createOscillator(),env=ctx.createGain();osc.type='sine';osc.frequency.setValueAtTime(hz*m,t);
     const a=Math.max(.0001,Math.min(1,level*l*mul*(state.volume/100)));
     env.gain.setValueAtTime(.0001,t);env.gain.exponentialRampToValueAtTime(a,t+.004);env.gain.exponentialRampToValueAtTime(.0001,t+len);
     osc.connect(env);env.connect(bus||ctx.destination);osc.start(t);osc.stop(t+len+.02);osc.onended=()=>{osc.disconnect();env.disconnect()};
   });
 }
 const ready=()=>!!ctx&&ctx.state==='running'&&state.volume>0&&!document.hidden;
 function urgentPattern(){
   if(!ready())return false;
   try{const t=ctx.currentTime+.025;[[0,1047],[.16,1319],[.5,1047],[.66,1319]].forEach(([d,hz])=>malletAt(t+d,hz,.5,.3));return true;}catch(_){return false}
 }
 function offlinePattern(){
   if(!ready())return false;
   try{const t=ctx.currentTime+.025;malletAt(t,659,.5,.4);malletAt(t+.3,494,.5,.5);return true;}catch(_){return false}
 }
 // v19.68 one sound per event: alusta = one note, dough = three notes down, tap = short quiet click
 function eventPattern(kind){
   if(!ready())return false;
   try{const t=ctx.currentTime+.025;
     if(kind==='alusta'){malletAt(t,880,.55,.5);return true;}
     if(kind==='dough'){[[0,1047],[.18,880],[.36,698]].forEach(([d,hz])=>malletAt(t+d,hz,.45,.4));return true;}
     if(kind==='tap'){const o=ctx.createOscillator(),g=ctx.createGain();o.type='sine';o.frequency.setValueAtTime(1400,t);
       g.gain.setValueAtTime(.0001,t);g.gain.exponentialRampToValueAtTime(Math.max(.0001,.18*mul*(state.volume/100)),t+.003);g.gain.exponentialRampToValueAtTime(.0001,t+.06);
       o.connect(g);g.connect(bus||ctx.destination);o.start(t);o.stop(t+.08);o.onended=()=>{o.disconnect();g.disconnect()};return true;}
   }catch(_){}
   return false;
 }
 function patternFor(kind){return kind==='offline'?offlinePattern():kind==='urgent'?urgentPattern():(kind==='alusta'||kind==='dough'||kind==='tap')?eventPattern(kind):soundPattern();}
 function soundPattern(){
   if(!ctx||ctx.state!=='running'||state.volume<=0||document.hidden)return false;
   try{
     const t=ctx.currentTime+.025;
     // v19.68: Pehme (default) = two soft notes once; Tavaline = three brighter notes once; Vali = the old Peetri chime once
     if(state.tone==='pehme'){malletAt(t,784,.6,.45);malletAt(t+.2,1047,.55,.6);}
     else if(state.tone==='tavaline'){[[0,784],[.16,1047],[.32,1319]].forEach(([d,hz])=>malletAt(t+d,hz,.6,.5));}
     else if(state.tone==='vali'){[[0,1568],[.17,2093],[.34,2637]].forEach(([d,hz],i)=>{bellAt(t+d,hz,.6);oscillatorAt(t+d,hz,i===2?.22:.12,'square',.18);});}
     // v18.28 owner «громче и другой оригинальный»: Peetri = bright G6–C7–E7 chime twice, bell body + square attack
     else if(state.tone==='peetri'){for(let r=0;r<2;r++){const b=t+r*.85;[[0,1568],[.17,2093],[.34,2637]].forEach(([d,hz],i)=>{bellAt(b+d,hz,1);oscillatorAt(b+d,hz,i===2?.22:.12,'square',.42);});}}
     else if(state.tone==='bell'){bellAt(t,1320,.9);bellAt(t+.45,1320,.9);bellAt(t+.9,1760,1);}
     else if(state.tone==='alarm'){for(let i=0;i<3;i++){oscillatorAt(t+i*.5,1000,.22,'square',.5);oscillatorAt(t+i*.5+.24,1500,.22,'square',.5);}}
     else if(state.tone==='beep'){for(let i=0;i<3;i++){oscillatorAt(t+i*.3,2000,.18,'square',.55);}}
     else if(state.tone==='classic')oscillatorAt(t,820,.25,'sine',.5);
     else if(state.tone==='soft'){
       oscillatorAt(t,560,.22,'sine',.4);oscillatorAt(t+.25,710,.31,'sine',.38);
     }else{
       oscillatorAt(t,880,.17,'triangle',.6);oscillatorAt(t+.23,1100,.23,'triangle',.55);
     }
     return true;
   }catch(_){failed=true;update();return false}
 }
 // Play works after a user interaction has unlocked the persistent context.
 // Don't silently spawn a new context from polling: browsers routinely block that.

 // PP1787_RELIABLE_AUDIO
 // Uses the same simple oscillator technique as
 // the already-working "Kuula hoiatust" preview.
 let reliableCtx = null;
 let reliableBus = null; // v18.28: loud compressor bus for the reliable context too
 let reliableError = '';

 function activateReliable(){
   if(!AudioCtor)
     return Promise.resolve(false);

   try {
     if(!reliableCtx)
       reliableCtx = new AudioCtor();

     const c = reliableCtx;

     if(c.state === 'running')
       return Promise.resolve(true);

     return c.resume().then(() => {
       reliableError = '';
       update();
       return c.state === 'running';
     }).catch(() => {
       reliableError = 'resume_failed';
       update();
       return false;
     });

   } catch (_) {
     reliableError = 'context_failed';
     update();
     return Promise.resolve(false);
   }
 }

 function reliablePlay(kind){
   const c = reliableCtx;

   if(!c || c.state !== 'running' ||
      document.hidden || !enabled() ||
      state.volume <= 0)
     return false;

   // v18.28: the reliable context plays the chosen loud tone through a compressor (before: quiet fixed sine, tone ignored)
   try {
     if(!reliableBus)reliableBus=makeBus(c);
     const sc=ctx,sb=bus;ctx=c;bus=reliableBus;
     try{if(patternFor(kind))return true;}finally{ctx=sc;bus=sb;}
   } catch (_) {}
   if(kind==='tap') return false; // no fallback beep for a click
   try {
     const start = c.currentTime + .025;
     const volume = Math.max(
       .0001,
       Math.min(.25, state.volume / 100 * .18)
     );

     const notes = kind === 'offline'
       ? [[0,880,.22],[.28,587,.35]]
       : kind === 'urgent'
         ? [[0,1200,.16],[.22,1500,.16],
            [.44,1200,.16],[.66,1500,.16]]
         : [[0,750,.16],[.22,950,.16],
            [.44,750,.22]];

     notes.forEach(([delay,hz,duration]) => {
       const o = c.createOscillator();
       const g = c.createGain();
       const t = start + delay;

       o.type = 'sine';
       o.frequency.value = hz;

       g.gain.setValueAtTime(.0001,t);
       g.gain.exponentialRampToValueAtTime(
         volume,t+.015
       );
       g.gain.exponentialRampToValueAtTime(
         .0001,t+duration
       );

       o.connect(g);
       g.connect(c.destination);

       o.start(t);
       o.stop(t+duration+.02);

       o.onended = () => {
         o.disconnect();
         g.disconnect();
       };
     });

     return true;

   } catch (_) {
     reliableError = 'play_failed';
     return false;
   }
 }

 // v19.68: level 0–1 makes a repeat quieter than the first ring (default 1)
 function play(kind,level){
   if(!enabled() || document.hidden || state.volume<=0)
     return false;
   const lv=Number(level);mul=Number.isFinite(lv)&&lv>0?Math.min(1,lv):1;
   try{
   if(reliablePlay(kind)) return true;

   if(ctx?.state==='running')
     return patternFor(kind);
   }finally{mul=1;}

   needsGesture=true;
   update();
   return false;
 }
 // Explicit user action: creation/resume occurs synchronously before async callbacks.
 function preview(kind){
   if(!enabled()){
     update();
     return;
   }

   // This call is made directly inside a user click.
   // Create/resume the reliable audio context here.
   const task=activateReliable();

   task.then(ok=>{
     if(ok) reliablePlay(kind);
     else {
       const old=unlock();
       old.then(success=>{
         if(success)
           patternFor(kind);
       });
     }
   });
 }
 document.addEventListener('pointerdown',e=>{
   if(!enabled()||!AudioCtor||(!needsGesture&&ctx?.state==='running'))return;
   // Enabling through the settings toggle fires change after pointerdown.
   unlock();
 },{capture:true,passive:true});
 document.addEventListener('keydown',e=>{
   if(!enabled()||!AudioCtor||e.repeat||(!needsGesture&&ctx?.state==='running'))return;
   unlock();
 },{capture:true});
 // PP1786_AUDIO_UNLOCK
 document.addEventListener('visibilitychange',()=>{
   if(document.hidden)return;
   if(enabled()){
     needsGesture=!ctx||ctx.state!=='running';
     update();
   }
 });
 // Safari/iPadOS may suspend audio after navigation.
 // Unlock only during a genuine interaction.
 document.addEventListener('touchstart',()=>{
   if(enabled() && needsGesture && AudioCtor) unlock();
 },{capture:true,passive:true});
 document.addEventListener('click',()=>{
   if(enabled() && needsGesture && AudioCtor) unlock();
 },{capture:true});
 id('pp141-sound-tone')?.addEventListener('change',e=>{if(!allowedTones.has(e.target.value))return;state.tone=e.target.value;save(TONE_KEY,state.tone);update();preview()});
 id('pp141-sound-volume')?.addEventListener('input',e=>{state.volume=Math.max(0,Math.min(100,Number(e.target.value)||0));save('pp-sound-volume-v141',state.volume);update()});
 id('pp141-activate-sound')?.addEventListener('click',()=>{unlock()});
 id('pp141-activate-sound')?.addEventListener(
   'click',()=>{activateReliable();}
 );

 // A new browser session requires user activation.
 document.addEventListener('pointerdown',()=>{
   if(enabled() && !reliableCtx)
     activateReliable();
 },{capture:true,passive:true});
 id('pp141-test-sound')?.addEventListener('click',()=>preview());
 window.addEventListener('storage',e=>{if(['pp-sound-v1',TONE_KEY,'pp-sound-volume-v141'].includes(e.key)){
   state.tone=read(TONE_KEY,'pehme');if(!allowedTones.has(state.tone))state.tone='pehme';state.volume=Math.max(0,Math.min(100,Number(read('pp-sound-volume-v141',80))||0));update();
 }});
 window.PPSound={play,unlock,preview,sync:update,diagnostics:()=>({supported:!!AudioCtor,enabled:enabled(),state:reliableCtx?.state==='running'?'running':ctx?.state||reliableCtx?.state||'not-initialized',tone:state.tone,volume:state.volume,audioError:reliableError})};
 update();
})();
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
/* == assets/live-status-v155.js == */
try{(function(){
/* v15.5. A separate internal status layer, never an upstream Peetri Pizza write. */
(()=>{'use strict';
const endpoint='api/kitchen-status.php';
const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
let records={},connected=false, busy=false, outstanding=new Set(),lastError='';
const enabled=()=>document.body.classList.contains('live-active');
const writable=()=>enabled()&&!document.body.classList.contains('live-connection-error')&&Number(window.pp155LiveFreshAt)>0&&(Date.now()-Number(window.pp155LiveFreshAt)<30000);
const stateRank={new:0,active:1,done:2};
const hud=document.createElement('div');hud.className='pp153-hud';hud.innerHTML='<div><strong>🔒 Köögisisene olek</strong><span id="pp153-connection" role="status">Ühenduse kontroll…</span></div><p>Siin märgitud <b>Valmistamisel / Valmis</b> salvestuvad meie serverisse ja sünkroonitakse töötajate vahel. <b>KLIENT EI NÄE NEID MUUDATUSI</b> enne ametliku API kirjutusõiguse ühendamist.</p><button type="button" id="pp153-refresh">↻ Värskenda köögi olekuid</button>';
document.getElementById('ordersPage')?.querySelector('.sourcebar')?.after(hud);
const statusNode=document.getElementById('pp153-connection');
function status(message,error=false){lastError=error?message:'';statusNode.textContent=message;statusNode.dataset.error=error?'yes':'no';}
// 18.46.3 owner: «Жмут но ничего не происходит». The status line above lives in a hidden box, so a refused or failed
// press looked like nothing. Now: a big message on screen + a technical reason code in the error journal (no order data).
function tell(msg){try{typeof toast==='function'?toast(msg):null}catch(_){}
 let b=document.getElementById('pp18463-msg');if(!b){b=document.createElement('div');b.id='pp18463-msg';b.setAttribute('role','alert');document.body.appendChild(b);}
 b.textContent=msg;b.hidden=false;clearTimeout(tell.t);tell.t=setTimeout(()=>{b.hidden=true},6000);}
function report(code){try{fetch('api/client-log.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({kind:'manual',message:'press:'+code,source:'live-status',line:0,release:document.querySelector('meta[name="peetri-release"]')?.content||'',mode:'live'})}).catch(()=>{})}catch(_){}}
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
// Wait (max ~14 s) for fresh LIVE data and a server connection instead of refusing the press.
async function waitReady(){const t0=Date.now();let asked=false;
 while(Date.now()-t0<14000){if(writable()&&connected)return true;
  if(!asked){asked=true;try{typeof refreshLive==='function'&&refreshLive()}catch(_){}}
  if(!connected)await pull(false);await sleep(700);}
 return writable()&&connected;}
function overlay(o){
 const orig=o.status,rec=records[o.id],local=rec?.status;
 if(!local||!Object.prototype.hasOwnProperty.call(stateRank,local)||!Object.prototype.hasOwnProperty.call(stateRank,orig))return {...o,officialStatus:orig};
 const effective=stateRank[local]>stateRank[orig]?local:orig;
 const internal=effective!==orig;
 const prep=!o.preorder&&Number(rec.prep_until)>0&&effective!=='done'?{deadline:Number(rec.prep_until),minutes:Number(rec.prep_minutes)||o.minutes,deadlineSource:'kitchen'}:{}; // v17.37: time chosen at Võta vastu
 return {...o,...prep,officialStatus:orig,status:effective,internalStatus:internal,
  completed:internal&&effective==='done'&&rec.ready_at?Date.parse(rec.ready_at)||o.completed:o.completed};
}
window.PPKitchenStatus={overlay, ready:()=>connected&&writable(), revision:id=>records[id]?.revision||0, get:id=>records[id], pull};
// 20.16: every request has a time limit. One hanging answer (Wi-Fi change) kept «busy» forever and stopped LIVE: new orders did not appear.
async function timed(url,opt,ms){const c=new AbortController(),t=setTimeout(()=>c.abort(),ms);
 try{const r=await fetch(url,{...opt,signal:c.signal});const data=await r.json();return {ok:r.ok,status:r.status,data};}
 catch(e){throw e&&e.name==='AbortError'?new Error('server ei vasta'):e}finally{clearTimeout(t)}}
// 20.16: a press whose answer was lost may still be saved. It is kept here until the server list tells; if it was saved, the same
// steps follow as after a normal answer (ticket, peetripizza.ee), see launch-v1833.
const unsure=new Map();let writes=0;
function settle(){for(const [id,u] of unsure){unsure.delete(id);const r=records[id];
 if(r&&r.status===u.next&&Number(r.revision)===u.expected+1&&Date.now()-u.at<300000){
  window.dispatchEvent(new CustomEvent('pp201600:recovered',{detail:{id,status:u.next,from:u.from,prep_minutes:u.prep}}));
  window.dispatchEvent(new CustomEvent('pp155:status-saved',{detail:{id,status:u.next}}));}}}
async function pull(updateView=true){if(busy)return false;busy=true;const w=writes;
 try{const response=await timed(endpoint,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}},8000);
  if(!response.ok)throw new Error('HTTP '+response.status);const data=response.data;
  if(w!==writes)return true; // 20.16: read before a press was saved, answered after it: old news
  if(!data.ok||!data.records||typeof data.records!=='object'||Array.isArray(data.records))throw new Error('Vigane vastus');
  const before=JSON.stringify(records);records=data.records;connected=true;settle();
  status('● Serveriga ühendatud · töötajate vahel sünkroonis');
  if(updateView&&before!==JSON.stringify(records)&&enabled())window.pp153UpdateKitchenUI?.();
  return true;
 }catch(e){connected=false;status('⚠ Köögi olekusünkroon ei tööta ('+e.message+')',true);return false}
 finally{busy=false;}}
const refreshBtn=document.getElementById('pp153-refresh');refreshBtn?.addEventListener('click',()=>pull());
document.addEventListener('click',async e=>{
 let button=e.target.closest('button[data-kitchen-action]');if(!button)return;
 e.preventDefault();e.stopImmediatePropagation();
 const id=button.dataset.id,next=button.dataset.kitchenAction;
 if(!enabled()){tell('Lülita üleval LIVE sisse, siis saab tellimusi märkida.');report('not-live');return;}
 if(!id||!/^live-[a-f0-9]{24}$/.test(id)||!['active','done'].includes(next)){report('bad-id');return;}
 if(outstanding.has(id))return;
 if(next==='done'&&!confirm('Kas tellimus on valmis? See muudab ainult KÖÖGI olekut, mitte kliendi tellimust.'))return;
 if(next==='active'&&records[id]?.status==='done'&&!confirm('Tühistada valmis märge? Ainult köögi olek muutub.'))return;
 if(!writable()||!connected){
  outstanding.add(id);const label=button.textContent;button.textContent='⌛ Ühendan…';report(!connected?'wait-server':'wait-live');
  const ok=await waitReady();outstanding.delete(id);if(button.isConnected)button.textContent=label;
  if(!ok){status('⚠ LIVE pole aktiivne või tellimuste andmed on aegunud. Muudatust ei salvestatud.',true);tell('EI SALVESTUNUD: internet või LIVE ühendus puudub. Proovi uuesti.');report('refused-stale');return;}
  if(!button.isConnected){const again=document.querySelector('button[data-kitchen-action="'+next+'"][data-id="'+id+'"]');if(again)button=again;}
 }
 const raw=window.pp153RawLiveOrders?.find(o=>o.id===id);
 if(!raw){status('⚠ Tellimust ei leitud',true);tell('Tellimust ei leitud. Oota 10 sekundit ja proovi uuesti.');report('no-order');return;}
 outstanding.add(id);button.disabled=true;button.dataset.pp155Saving='yes';button.textContent='⌛ Salvestan…';
 const expected=records[id]?.revision||0,prep=next==='active'&&Number.isInteger(window.PP1737?.take?.(id))?window.PP1737.last:null,from=overlay(raw).status;let tries=0;
 try{let response;
  for(let go=0;;go++){
   try{response=await timed(endpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({id,status:next,official_status:raw.status,expected_revision:expected,...(prep!==null?{prep_minutes:prep}:{})})},12000);break;}
   catch(lost){ // no answer: ask the server what it has, then try once more (the revision number makes a second try safe)
    writes++;tries++;unsure.set(id,{next,expected,prep,from,at:Date.now()});
    for(let i=0;busy&&i<40;i++)await sleep(100);
    const known=await pull(false);
    if(known&&records[id]?.status===next&&Number(records[id].revision)===expected+1)return; // it was saved: settle() did the rest
    if(go||!known)throw lost;
   }
  }
  const data=response.data;
  if(!response.ok){if(response.status===409&&data.records){records=data.records;
   if(tries&&records[id]?.status===next&&Number(records[id].revision)===expected+1){writes++;unsure.set(id,{next,expected,prep,from,at:Date.now()});settle();return;} // the first try was saved after all
   window.pp153UpdateKitchenUI?.();throw new Error('Teine töötaja muutis tellimust. Andmed värskendatud')}throw new Error(data.error||'HTTP '+response.status);}
  writes++;unsure.delete(id);records=data.records;status('● Salvestatud köögi serverisse · kliendile EI SAADETA');window.pp153UpdateKitchenUI?.();window.dispatchEvent(new CustomEvent('pp155:status-saved',{detail:{id,status:next}}));
 }catch(error){await pull(false);status('⚠ Muudatuse vastus puudub või ebaõnnestus: '+error.message+'. Serveri olek kontrollitud; vajadusel vaata uuesti.',true);tell(unsure.has(id)?'Ühendus katkes. Vaata 10 sekundi pärast, kas tellimus liikus edasi.':'EI SALVESTUNUD: '+(window.PP2140?.why(error.message)||error.message)+'. Proovi uuesti.');report('fail:'+String(error.message||'').slice(0,40));button.disabled=false;}
 finally{outstanding.delete(id);delete button.dataset.pp155Saving;window.pp153UpdateKitchenUI?.();}
},true);
window.addEventListener('pp150:live-stopped',()=>{hud.hidden=true});
window.addEventListener('pp150:live-synced',()=>{hud.hidden=false});
setInterval(()=>{if(enabled()&&!document.hidden)pull(true)},5000);
window.addEventListener('focus',()=>{if(enabled())pull(true)});
hud.hidden=true;
})();
}).call(window);}catch(e){setTimeout(function(){throw e},0);}
