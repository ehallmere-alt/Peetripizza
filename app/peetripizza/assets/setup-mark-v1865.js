/* Peetri Pizza v18.65 — «Uue punkti seadistus», the kitchen screen part (dashboard.php). Two small things only:
 * 1) opened from the home-screen icon → tell api/setup-v1865.php once per device ("home" tick for the owner);
 * 2) a setup is still open on this device (seadistus.php set localStorage pp1865-setup) → a small bar at the bottom
 *    «Seadistus pooleli · Jätka», which brings the cook back after logging in. It goes away when the setup is done or
 *    with ✕. Nothing else on the screen changes. No blinking. Nothing is sent to peetripizza.ee. */
(function(){
 'use strict';
 const ls={get:k=>{try{return localStorage.getItem(k);}catch(_){return null;}},set:(k,v)=>{try{localStorage.setItem(k,v);}catch(_){}},del:k=>{try{localStorage.removeItem(k);}catch(_){}}};
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const standalone=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 if(standalone&&ls.get('pp1865-home')!=='1'){
  setTimeout(()=>{
   fetch('api/setup-v1865.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify({action:'home'})})
    .then(r=>{if(r.ok)ls.set('pp1865-home','1');}).catch(()=>{});
  },4000);
 }
 const open=ls.get('pp1865-setup');
 if(!open||!/\/seadistus\.php(\?[\w=&%-]*)?$/.test(open))return;
 function bar(){
  if(document.getElementById('pp1865-bar'))return;
  const pappa=document.documentElement.classList.contains('pp-brand-pappa');
  const d=document.createElement('div');d.id='pp1865-bar';d.setAttribute('role','status');
  Object.assign(d.style,{position:'fixed',left:'12px',bottom:'12px',zIndex:'60',display:'flex',alignItems:'center',gap:'6px',padding:'6px 6px 6px 14px',
   borderRadius:'12px',background:pappa?'#8e1d17':'#0f3d2a',color:'#fff',font:'600 15px/1.2 Inter,"Segoe UI",Roboto,system-ui,sans-serif',boxShadow:'0 4px 14px rgba(0,0,0,.18)'});
  const t=document.createElement('span');t.textContent='Seadistus pooleli';
  const a=document.createElement('a');a.href='seadistus.php'+(open.split('seadistus.php')[1]||'');a.textContent='Jätka';
  Object.assign(a.style,{background:'#fff',color:pappa?'#8e1d17':'#0f3d2a',textDecoration:'none',padding:'10px 14px',borderRadius:'9px',fontWeight:'700'});
  const x=document.createElement('button');x.type='button';x.textContent='✕';x.setAttribute('aria-label','Peida');
  Object.assign(x.style,{background:'transparent',border:'0',color:'#fff',font:'inherit',padding:'10px 12px',cursor:'pointer'});
  x.addEventListener('click',()=>{ls.del('pp1865-setup');d.remove();});
  d.append(t,a,x);document.body.append(d);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bar);else bar();
})();
