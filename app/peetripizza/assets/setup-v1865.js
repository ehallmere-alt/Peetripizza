/* Peetri Pizza v18.65 — «Uue punkti seadistus» (seadistus.php). Asks api/setup-v1865.php every 5 s while the page is
 * visible and ticks the steps by itself; buttons: Lisasin, Printerit pole, Prindi proovitšekk, Mängi heli, Kuulsin.
 * The test ticket goes through the normal print queue (kind "test"), so it prints exactly where real tickets print.
 * Remembers on this device that a setup is open (localStorage pp1865-setup), so the kitchen screen can offer «Jätka».
 * No blinking, nothing sent to peetripizza.ee. */
(function(){
 'use strict';
 const B=document.body;if(!B||!B.classList.contains('pp1865'))return;
 const auth=B.dataset.auth==='1';
 const t=k=>B.dataset['t'+k.replace(/(^|-)(\w)/g,(_,a,b)=>b.toUpperCase())]||'';
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const q=(s,r=document)=>r.querySelector(s);
 const standalone=()=>matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 const TICK='<svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
 let st=null,busy=false;

 function flag(done){try{done?localStorage.removeItem('pp1865-setup'):localStorage.setItem('pp1865-setup',location.pathname+location.search);}catch(_){}}
 function tick(el,on){if(!el)return;el.classList.toggle('on',!!on);el.innerHTML=on?TICK:'';}
 function li(k,on){const l=q('li[data-k="'+k+'"]');if(!l)return;l.classList.toggle('on',!!on);tick(q('.tk',l),on);const m=q('.more',l);if(m)m.hidden=!!on;const bl=q('b[data-on]',l);if(bl&&on)bl.textContent=bl.dataset.on;const hint=q('.hint',l);if(hint&&on&&!q('.more',l))hint.remove();}
 function step(n,on){const s=q('#st'+n);if(!s)return;s.classList.toggle('ok',!!on);tick(q(':scope>header .tk',s),on);}

 function apply(j){
  st=j;const s=j.steps||{};
  li('tablet',s.tablet);li('home',s.home);li('test',s.test);li('sound',s.sound);
  const s1=auth&&s.tablet&&s.home,s2=!!s.printer,s3=!!(s.test&&s.sound),s4=!!j.done;
  step(1,s1);step(2,s2);step(3,s3);step(4,s4);
  const p=q('#pp1865-printer');
  if(p){
   if(j.noprinter){p.textContent='';const x=document.createElement('b');x.textContent=t('noprinter-on');p.append(x);}
   else if(s.printer){p.textContent='';const b=document.createElement('b');b.textContent=t('printer-ok');const m=document.createElement('small');m.textContent=' '+(j.printer_how==='agent'?t('agent'):t('chrome'));p.append(b,m);}
   else{p.textContent='';const w=document.createElement('span');w.className='wait';w.textContent=t('printer-wait');p.append(w);}
  }
  const nr=q('#pp1865-np');if(nr)nr.hidden=!!(s.printer&&!j.noprinter);const np=q('[data-act="noprinter"]'),yp=q('[data-act="printer"]');if(np)np.hidden=!!j.noprinter;if(yp)yp.hidden=!j.noprinter;
  const tb=q('[data-act="test"]');if(tb)tb.disabled=!s.printer||!!j.noprinter;
  const tm=q('#pp1865-test-msg');if(tm&&s.printer&&tm.dataset.sent!=='1')tm.textContent='';
  if(s.test&&!j.noprinter){const b=q('li[data-k="test"] b');if(b)b.textContent=t('test-ok');}
  const fd=q('#st4 .t-done'),fw=q('#st4 .t-wait');if(fd)fd.hidden=!s4;if(fw)fw.hidden=s4;
  const n=[s1,s2,s3,s4].filter(Boolean).length;
  const c=q('#pp1865-count');if(c)c.textContent=n+' / 4 '+t('of');
  document.querySelectorAll('#pp1865-meter i').forEach((i,k)=>i.classList.toggle('on',k<n));
  flag(s4);
 }

 async function api(body){
  const r=await fetch('api/setup-v1865.php',body?{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify(body)}:{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));
  apply(j);return j;
 }
 async function poll(){if(!auth||document.hidden)return;try{await api(null);}catch(_){}}

 async function testPrint(btn){
  const msg=q('#pp1865-test-msg');btn.disabled=true;
  try{
   const now=Date.now();
   const r=await fetch('api/print-queue-v1822.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},
    body:JSON.stringify({action:'enqueue',kind:'test',details:{id:'demo-seadistus',number:'TEST',customerName:'Testprint',items:[['Proovitšekk · Uue pitseeria seadistus',1]],created:now,deadline:now+20*60000,note:'Kui see tšekk tuli välja, on printer valmis.'}})});
   const j=await r.json().catch(()=>({ok:false}));
   if(!r.ok||!j.ok||!/^[a-f0-9]{16}$/.test(j.job||''))throw Error('enqueue');
   await api({action:'test',job:j.job});
   if(msg){msg.textContent=t('test-sent');msg.dataset.sent='1';}
  }catch(_){if(msg)msg.textContent=t('test-fail');}
  setTimeout(()=>{btn.disabled=!(st&&st.steps&&st.steps.printer);},5000);
 }

 let ctx=null;
 function beep(){
  const msg=q('#pp1865-sound-msg');if(msg)msg.textContent='';
  try{
   const A=window.AudioContext||window.webkitAudioContext;if(!A)return;
   ctx=ctx||new A();if(ctx.state==='suspended')ctx.resume();
   const t0=ctx.currentTime+.05;
   [[880,0],[660,.32],[880,.64]].forEach(([f,d])=>{
    const o=ctx.createOscillator(),g=ctx.createGain();o.type='sine';o.frequency.value=f;
    g.gain.setValueAtTime(0,t0+d);g.gain.linearRampToValueAtTime(.6,t0+d+.02);g.gain.setValueAtTime(.6,t0+d+.22);g.gain.linearRampToValueAtTime(0,t0+d+.28);
    o.connect(g).connect(ctx.destination);o.start(t0+d);o.stop(t0+d+.3);
   });
  }catch(_){}
  const ask=q('li[data-k="sound"] .ask');if(ask)ask.hidden=false;
  if(msg)msg.textContent=t('not-heard');
 }

 document.addEventListener('click',async e=>{
  const b=e.target.closest('[data-act]');if(!b||busy)return;
  const a=b.dataset.act;
  if(a==='play'){beep();return;}
  if(a==='test'){testPrint(b);return;}
  if(!auth)return;
  busy=true;try{await api({action:a});if(a==='sound'){const m=q('#pp1865-sound-msg');if(m)m.textContent='';}}catch(_){}finally{busy=false;}
 });

 if(auth){
  flag(B.dataset.done==='1');
  if(standalone())api({action:'home'}).catch(()=>{});
  setInterval(poll,5000);
  document.addEventListener('visibilitychange',poll);
 }else{
  // remember the link before logging in, so the kitchen screen can bring the cook back here
  flag(false);
 }
})();
