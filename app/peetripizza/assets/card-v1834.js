/* Peetri Pizza v18.34/18.35 — owner: "Номер заказа сделай рядом с именем и поменьше".
 * On order cards the number sits right after the customer's name, small. v18.35: the full number "261130-3" like the Peetri Pizza panel.
 * The original .order-number / .pp112-number stay in the DOM (other scripts read them) and are only hidden by card-v1834.css.
 * v18.35 also: delivery address line, MAKSTUD under the sum, and the ready card gets the same head as the others. */
(function(){
 'use strict';
 if(window.PP1834)return;
 // v18.35 owner: "номер заказа сделай полным как в оригинале" → always the full number, "261130-3" (no #).
 function label(raw){return String(raw||'').trim().replace(/^#+/,'');}
 function raw(id){try{return (window.pp153RawLiveOrders||[]).find(o=>o&&o.id===id)||null}catch(_){return null}}
 const cid=card=>card.dataset.orderId||card.dataset.pp1711Id||'';
 function putNum(card,name,num){
  if(!name||!num)return;
  const r=num.dataset.pp1914||num.textContent.trim(),text=label(r);
  let s=card.querySelector('.pp1834-num');
  if(!s){s=document.createElement('span');s.className='pp1834-num';}
  if(s.previousElementSibling!==name)name.after(s);
  if(s.textContent!==text){s.textContent=text;s.title='Tellimus '+r;}
  card.classList.add('pp1834-has-num');
 }
 // v18.35 owner: "не вижу адреса доставки" → delivery address (LIVE courier orders) on its own line under the chips.
 function address(card,anchor){
  const o=raw(cid(card));const a=o&&typeof o.customerAddress==='string'?o.customerAddress.trim():'';
  let el=card.querySelector('.pp1835-addr');
  if(!a||!anchor){if(el)el.remove();return;}
  if(!el){el=document.createElement('div');el.className='pp1835-addr';}
  if(el.previousElementSibling!==anchor)anchor.after(el);
  if(el.textContent!==a){el.textContent=a;el.title=a;}
 }
 // v18.35 owner: "мак стул поставь под сумму" → MAKSTUD / MAKSA KOHAL under the sum.
 function sum(card){
  const foot=card.querySelector('.cardfoot');if(!foot)return;
  const price=foot.querySelector(':scope>.price'),pay=foot.querySelector(':scope>.pp1728-pay');
  if(!price||!pay)return;
  const box=document.createElement('div');box.className='pp1835-sum';price.before(box);box.append(price,pay);
 }
 // Ready card: the payment chip is copied under the sum (the original stays, hidden).
 function readySum(card){
  const foot=card.querySelector('.pp112-card-footer');
  const price=foot&&foot.querySelector(':scope>strong,:scope>.pp1835-sum>strong');
  const pays=[...card.querySelectorAll('.pp112-card-identity .pp1728-pay')];
  const pay=pays.find(x=>x.offsetParent!==null)||pays[0];
  if(!price||!pay)return;
  let box=price.parentElement.classList.contains('pp1835-sum')?price.parentElement:null;
  if(!box){box=document.createElement('div');box.className='pp1835-sum';price.before(box);box.append(price);}
  let c=box.querySelector('.pp1835-pay');
  if(!c){c=document.createElement('span');box.append(c);}
  const cls='pp1835-pay '+pay.className.split(/\s+/).filter(x=>/^pp1728-pay-/.test(x)).map(x=>x.replace('pp1728','pp1835')).join(' ');
  if(c.className!==cls)c.className=cls;
  if(c.textContent!==pay.textContent)c.textContent=pay.textContent;
  card.classList.add('pp1835-paymoved');
 }
 // v18.35 owner: "карточки сделай одинаковыми".
 function ready(card){
  putNum(card,card.querySelector('.pp112-customer'),card.querySelector('.pp112-number'));
  const n=card.querySelector('.pp1834-num');
  if(n){let br=card.querySelector('.pp1835-br');if(!br){br=document.createElement('i');br.className='pp1835-br';br.setAttribute('aria-hidden','true');}if(n.nextElementSibling!==br)n.after(br);}
  const box=card.querySelector('.pp112-card-identity>div');
  // at the end of the head block, so it sits under every chip row (flex order = DOM order).
  const kids=box?[...box.children].filter(x=>!x.classList.contains('pp1835-addr')):[];
  address(card,kids.pop()||null);
  readySum(card);
 }
 // v18.36 owner: "juustuäär давай сделаем в плашке где SP VP" → the cheese crust goes into the pizza code chip
 // (second line "JUUSTUÄÄR"); the separate chip is hidden, not removed.
 const RIM=/^\+?\s*juustuäär$/i;
 function rim(card){
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest('.product-line,.pp112-product,li');if(!row)continue;
   const chips=[...row.querySelectorAll('em')].filter(e=>!e.closest('.pp119-code')&&RIM.test(e.textContent.trim()));
   let tag=code.querySelector('.pp1836-rim');
   if(!chips.length){if(tag&&!row.querySelector('.pp1836-rim-moved'))tag.remove();continue;}
   for(const e of chips)e.classList.add('pp1836-rim-moved');
   if(!tag){tag=document.createElement('i');tag.className='pp1836-rim';tag.textContent='JUUSTUÄÄR';code.append(tag);code.classList.add('pp1836-has-rim');}
  }
 }
 // v18.36 owner: "замену соуса сделай как сыр" → "Kaste: bbq sauce" becomes the same yellow line as the cheese swap.
 const escH=x=>String(x).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
 function sauce(card){
  for(const m of card.querySelectorAll('.pp177-mod:not([data-pp1836])')){
   const x=(m.textContent||'').trim().match(/^(?:kaste|sauce)\s*:\s*(.+)$/i);
   if(!x)continue;
   m.dataset.pp1836='1';
   const val=x[1].trim(),extra=/^(x\d+|extra|lisa|double|topelt)\b/i.test(val);
   m.classList.remove('pp177-mod-warn','pp177-mod-info','pp1728-plus');
   m.classList.add('pp1870-cheese','pp1836-sauce');
   m.innerHTML='<i aria-hidden="true">'+(extra?'+':'⇄')+'</i><small>'+(extra?'LISA KASTE':'KASTME VAHETUS')+'</small><b>'+escH(val)+'</b>';
   m.title=(extra?'Lisa kaste: ':'Kaste vahetatud: ')+val;
   const box=m.parentElement;if(!box||!box.parentElement)continue;
   let row=box.parentElement.querySelector(':scope>.pp1870-swap');
   if(!row){row=document.createElement('div');row.className='pp1870-swap';box.before(row);}
   row.append(m);
   if(!box.children.length)box.hidden=true;
  }
 }
 function apply(){
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{sauce(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{rim(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage .ordercard')){
   try{
    const row=card.querySelector('.pp1734-namerow');
    putNum(card,row&&row.querySelector('.pp92-customer'),card.querySelector('.pp117-identity-line .order-number'));
    address(card,card.querySelector('.pp117-identity-line'));
    sum(card);
   }catch(_){}
  }
  for(const card of document.querySelectorAll('#ordersPage .pp112-done-card')){try{ready(card);}catch(_){}}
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
 window.PP1834={apply,label,raw};
})();
