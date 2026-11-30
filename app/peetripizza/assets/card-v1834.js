/* Peetri Pizza v18.34 — owner: "Номер заказа сделай рядом с именем и поменьше".
 * On order cards the number sits right after the customer's name, small ("#3"; another day: "#261129-3").
 * The original .order-number stays in the DOM (other scripts read it) and is only hidden by card-v1834.css. */
(function(){
 'use strict';
 if(window.PP1834)return;
 const todayKey=()=>{const d=new Date();return String(d.getFullYear()).slice(2)+String(d.getMonth()+1).padStart(2,'0')+String(d.getDate()).padStart(2,'0');};
 function label(raw){
  const m=String(raw||'').trim().replace(/^#+/,'').match(/^(\d{6})-(\d{1,5})$/);
  if(!m)return String(raw||'').trim();
  return m[1]===todayKey()?'#'+m[2]:'#'+m[1]+'-'+m[2];
 }
 function apply(){
  for(const card of document.querySelectorAll('#ordersPage .ordercard')){
   const num=card.querySelector('.pp117-identity-line .order-number');
   const row=card.querySelector('.pp1734-namerow');
   const name=row&&row.querySelector('.pp92-customer');
   if(!num||!name)continue;
   const raw=num.dataset.pp1914||num.textContent.trim();
   const text=label(raw);
   let s=row.querySelector('.pp1834-num');
   if(!s){s=document.createElement('span');s.className='pp1834-num';name.after(s);}
   else if(s.previousElementSibling!==name)name.after(s);
   if(s.textContent!==text){s.textContent=text;s.title='Tellimus '+raw;}
   card.classList.add('pp1834-has-num');
  }
 }
 let q=false;
 const run=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;try{apply()}catch(_){}});};
 function start(){
  const page=document.getElementById('ordersPage');
  if(!page){setTimeout(start,500);return;}
  apply();
  new MutationObserver(run).observe(page,{childList:true,subtree:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1834={apply,label};
})();
