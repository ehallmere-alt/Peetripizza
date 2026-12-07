/* Peetri Pizza v14.1 — local Web Audio notifications, never communicates with upstream API.
   v18.28: louder master (−26 dB, ×12, gain 1.9), new default tone "peetri", reliable context uses the chosen tone.
   v17.64: owner «эти не слышно» — new loud tones (bell, alarm, beep) in 1–3 kHz that cut through kitchen noise,
   master compressor+gain instead of the old .28 amplitude cap; old tones kept as options. */
(function(){
 'use strict';
 const AudioCtor=window.AudioContext||window.webkitAudioContext;
 const allowedTones=new Set(['peetri','bell','alarm','beep','double','classic','soft']);
 const read=(key,fallback)=>{try{const v=JSON.parse(localStorage.getItem(key));return v===null?fallback:v}catch(_){return fallback}};
 const TONE_KEY='pp-sound-tone-v1764';
 const state={tone:read(TONE_KEY,'peetri'),volume:read('pp-sound-volume-v141',80)};
 if(!allowedTones.has(state.tone))state.tone='bell';
 state.volume=Math.max(0,Math.min(100,Number(state.volume)||0));
 let ctx=null,bus=null,needsGesture=true,failed=false,activePromise=null;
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
       try{const comp=ctx.createDynamicsCompressor();comp.threshold.value=-26;comp.knee.value=4;comp.ratio.value=12;comp.attack.value=.002;comp.release.value=.15;
         const g=ctx.createGain();g.gain.value=1.9;comp.connect(g);g.connect(ctx.destination);bus=comp;}catch(_){bus=null;}}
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
        try{const comp=ctx.createDynamicsCompressor();comp.threshold.value=-26;comp.knee.value=4;comp.ratio.value=12;comp.attack.value=.002;comp.release.value=.15;
         const g=ctx.createGain();g.gain.value=1.9;comp.connect(g);g.connect(ctx.destination);bus=comp;}catch(_){bus=null;}
        kick(ctx);try{old.close();}catch(_){}
        return ctx.resume().then(()=>ctx.state==='running').catch(()=>false);}catch(_){return false}
     }).then(ok=>{needsGesture=!ok;failed=!ok;update();return ok;}).catch(()=>{failed=true;needsGesture=true;update();return false}).finally(()=>{activePromise=null});
     update();return activePromise;
   }catch(_){failed=true;needsGesture=true;update();return Promise.resolve(false)}
 }
 function oscillatorAt(start,hz,duration,wave,level){
   const osc=ctx.createOscillator(),env=ctx.createGain();
   osc.type=wave;osc.frequency.setValueAtTime(hz,start);
   const amplitude=Math.max(.0001,Math.min(1,level*(state.volume/100)));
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
     const a=Math.max(.0001,Math.min(1,level*l*(state.volume/100)));
     env.gain.setValueAtTime(.0001,t);env.gain.exponentialRampToValueAtTime(a,t+.004);env.gain.exponentialRampToValueAtTime(.0001,t+d);
     osc.connect(env);env.connect(bus||ctx.destination);osc.start(t);osc.stop(t+d+.02);osc.onended=()=>{osc.disconnect();env.disconnect()};
   });
 }
 function urgentPattern(){
   if(!ctx||ctx.state!=='running'||state.volume<=0||document.hidden)return false;
   try{const t=ctx.currentTime+.025;
     for(let i=0;i<4;i++){oscillatorAt(t+i*.16,2400,.1,'square',.55);}
     for(let i=0;i<4;i++){oscillatorAt(t+.8+i*.16,2400,.1,'square',.55);}return true;
   }catch(_){return false}
 }
 function offlinePattern(){
   if(!ctx||ctx.state!=='running'||state.volume<=0||document.hidden)return false;
   try{const t=ctx.currentTime+.025;oscillatorAt(t,880,.25,'square',.4);oscillatorAt(t+.3,587,.4,'square',.4);return true;}catch(_){return false}
 }
 function soundPattern(){
   if(!ctx||ctx.state!=='running'||state.volume<=0||document.hidden)return false;
   try{
     const t=ctx.currentTime+.025;
     // v18.28 owner «громче и другой оригинальный»: Peetri = bright G6–C7–E7 chime twice, bell body + square attack
     if(state.tone==='peetri'){for(let r=0;r<2;r++){const b=t+r*.85;[[0,1568],[.17,2093],[.34,2637]].forEach(([d,hz],i)=>{bellAt(b+d,hz,1);oscillatorAt(b+d,hz,i===2?.22:.12,'square',.42);});}}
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
     if(!reliableBus){const comp=c.createDynamicsCompressor();comp.threshold.value=-26;comp.knee.value=4;comp.ratio.value=12;comp.attack.value=.002;comp.release.value=.15;
       const g=c.createGain();g.gain.value=1.9;comp.connect(g);g.connect(c.destination);reliableBus=comp;}
     const sc=ctx,sb=bus;ctx=c;bus=reliableBus;
     try{if(kind==='offline'?offlinePattern():kind==='urgent'?urgentPattern():soundPattern())return true;}finally{ctx=sc;bus=sb;}
   } catch (_) {}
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

 function play(kind){
   if(!enabled() || document.hidden || state.volume<=0)
     return false;

   if(reliablePlay(kind)) return true;

   if(ctx?.state==='running')
     return kind==='offline'
       ? offlinePattern()
       : kind==='urgent'
         ? urgentPattern()
         : soundPattern();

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
           kind==='urgent'
             ?urgentPattern()
             :kind==='offline'
               ?offlinePattern()
               :soundPattern();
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
   state.tone=read(TONE_KEY,'bell');if(!allowedTones.has(state.tone))state.tone='bell';state.volume=Math.max(0,Math.min(100,Number(read('pp-sound-volume-v141',80))||0));update();
 }});
 window.PPSound={play,unlock,preview,sync:update,diagnostics:()=>({supported:!!AudioCtor,enabled:enabled(),state:reliableCtx?.state==='running'?'running':ctx?.state||reliableCtx?.state||'not-initialized',tone:state.tone,volume:state.volume,audioError:reliableError})};
 update();
})();
