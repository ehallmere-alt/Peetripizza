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
