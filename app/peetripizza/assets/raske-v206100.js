/* Peetri Pizza v20.61 (238) — the row «Raske olukord» in ☰, only when the owner has confirmed at least one card (class «ra61» on <html>).
 * Added here, not in dashboard.php: older layers count the rows of ☰ to give them icons (as retseptid-v203100.js). The main screen does not change. */
(()=>{
 'use strict';
 if(!document.documentElement.classList.contains('ra61'))return;
 const add=()=>{
  const p=document.getElementById('pp203100-nav')||document.querySelector('#drawer nav [data-page="products"]');if(!p||document.getElementById('pp206100-nav'))return;
  const b=document.createElement('button'),s=document.createElement('span');b.type='button';b.id='pp206100-nav';b.className='navitem';s.className='pp162-nav-icon';s.setAttribute('aria-hidden','true');
  s.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="M5.6 5.6l3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9"/></svg>';
  b.append(s,' Raske olukord');b.addEventListener('click',()=>{location.href='raske.php';});p.after(b);
 };
 if(document.readyState==='complete')add();else window.addEventListener('load',add,{once:true});
})();
