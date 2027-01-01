/* Peetri Pizza v18.34/18.35 — owner: "Номер заказа сделай рядом с именем и поменьше".
 * On order cards the number sits right after the customer's name, small. v18.35: the full number "261130-3" like the Peetri Pizza panel.
 * The original .order-number / .pp112-number stay in the DOM (other scripts read them) and are only hidden by card-v1834.css.
 * v18.35 also: delivery address line, MAKSTUD under the sum, and the ready card gets the same head as the others. */
(function(){
 'use strict';
 if(window.PP1834)return;
 // v18.35 owner: "номер заказа сделай полным как в оригинале" → always the full number, "261130-3" (no #).
 function label(raw){return String(raw||'').trim().replace(/^#+/,'');}
 function raw(id){try{return (window.pp153RawLiveOrders||[]).find(o=>o&&o.id===id)||(/^demo-/.test(String(id))&&window.PP1825GetDemo?.(id))||null}catch(_){return null}} // v19.0.1: OFFLINE example kuller shows its address too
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
 // 18.46.1: no country at the end; v21.0.61: no postcode and county either (the full text stays in the title and on the ticket of the courier)
 const place=s=>s.replace(/,\s*(Эстония|Estonia|Eesti(\s+Vabariik)?|Estland)\s*$/i,'').replace(/,\s*\d{5}(\s+[^,]*maakond)?\s*$/i,'');
 // v18.35 owner: "не вижу адреса доставки" → delivery address (LIVE courier orders) on its own line under the chips.
 function address(card,anchor){
  const o=raw(cid(card));const full=o&&typeof o.customerAddress==='string'?o.customerAddress.trim():'',a=place(full);
  const note=o&&typeof o.addressNote==='string'?o.addressNote.trim():'',door=note&&!full.includes(note)?note:''; // v21.0.61: flat, staircase, door code
  let el=card.querySelector('.pp1835-addr');
  if(!(a||door)||!anchor){if(el)el.remove();return;}
  if(!el){el=document.createElement('div');el.className='pp1835-addr';}
  if(el.previousElementSibling!==anchor)anchor.after(el);
  const key=a+'\n'+door;
  if(el.dataset.pp2161!==key){el.dataset.pp2161=key;el.textContent=a;el.title=[full,door].filter(Boolean).join(' · ');
   if(door){const b=document.createElement('b');b.className='pp2161-door';b.textContent=door;el.append(b);}}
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
   // 19.66 owner 20.12: short label KASTE (⇄ = swap, + = extra), one compact yellow chip in the topping row
   m.innerHTML='<i aria-hidden="true">'+(extra?'+':'⇄')+'</i><small>KASTE</small><b>'+escH(val.replace(/\s*\b(kaste|sauce)$/i,'')||val)+'</b>'; // «KASTE BBQ», not «KASTE BBQ KASTE»
   m.title=(extra?'Lisa kaste: ':'Kaste vahetatud: ')+val;
   // 19.66 owner 20.12: «выделить компактно» — the swap chip stays in the topping row (first, cards-v19660.css), no line of its own.
   const box=m.parentElement;if(box)box.classList.add('pp19660-swap');
  }
 }
 // v18.37 owner: "Dipsause и напитки отдельно в графе" → after the pizzas: KASTMED (dips), then JOOGID (drinks), each with its own label.
 // Only CSS order + two label elements; the item lines are not moved (other scripts own their order).
 const DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|jook|\d+[.,]\d+\s*l\b/i;
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i;
 function groups(card){
  // ready card: li[data-pp1830=sauce|drink] in .pp112-products (column); active card: chips (span) in .pp1728-lisaks.
  const ready=card.classList.contains('pp112-done-card');
  const box=card.querySelector(ready?'.pp112-products':'.pp117-ticket-items>.pp1728-lisaks');if(!box)return;
  const kids=[...box.children].filter(e=>!e.classList.contains('pp1837-grp'));
  const kind=e=>{
   if(ready){const k=e.dataset&&e.dataset.pp1830;return k==='sauce'||k==='drink'?k:null;}
   if(e.tagName!=='SPAN')return null;
   const t=e.textContent||'';
   return SAUCE.test(t)?'sauce':DRINK.test(t)?'drink':'other';
  };
  const types=kids.map(kind);
  const has={sauce:types.includes('sauce'),drink:types.includes('drink')};
  box.classList.toggle('pp1837-groups',has.sauce||has.drink);
  const set=(e,o)=>{if(e.style.getPropertyValue('order')!==String(o))e.style.setProperty('order',String(o),'important');};
  let after=false;
  kids.forEach((e,i)=>{
   const k=types[i];
   if(k){after=true;e.dataset.pp1837=k;set(e,k==='sauce'?11:k==='drink'?21:31);}
   else{delete e.dataset.pp1837;set(e,after?40:0);}
  });
  for(const [k,label,o] of [['sauce','KASTMED',10],['drink','JOOGID',20]]){
   let l=box.querySelector(':scope>.pp1837-grp-'+k);
   if(!has[k]){if(l)l.remove();continue;}
   if(!l){l=document.createElement('div');l.className='pp1837-grp pp1837-grp-'+k;l.textContent=label;set(l,o);box.append(l);}
  }
  // "other" extras (not a dip, not a drink) keep a plain LISAKS label after the two groups
  let l=box.querySelector(':scope>.pp1837-grp-other');
  if(!ready&&types.includes('other')&&(has.sauce||has.drink)){if(!l){l=document.createElement('div');l.className='pp1837-grp pp1837-grp-other';l.textContent='LISAKS';set(l,30);box.append(l);}}
  else if(l)l.remove();
 }
 function apply(){
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{groups(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{sauce(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage :is(.ordercard,.pp112-done-card)')){try{rim(card);}catch(_){}}
  for(const card of document.querySelectorAll('#ordersPage .ordercard')){
   try{
    const row=card.querySelector('.pp1734-namerow');
    // v18.37: an order without a phone has no name row → the number goes right after the name itself.
    const nm=row?row.querySelector('.pp92-customer'):card.querySelector('.pp117-ticket-identity>.pp92-customer');
    card.classList.toggle('pp1837-norow',!row);
    putNum(card,nm,card.querySelector('.pp117-identity-line .order-number'));
    address(card,card.querySelector(':scope>.cardtop')||card.querySelector('.pp117-identity-line')); // v21.0.61: under the head, as wide as the card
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
