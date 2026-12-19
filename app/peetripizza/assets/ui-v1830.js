/* Peetri Pizza v18.3 — marks drink and sauce lines on the ready (Valmis) cards so CSS can colour them
 * like the "Lisaks" chips on order cards. Only adds data-pp1830 to existing elements; no data changes. */
(function(){
 'use strict';
 if(window.PP1830)return;window.PP1830=1;
 const DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|\d+[.,]\d+\s*l\b/i;
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i;
 function tag(){
  for(const li of document.querySelectorAll('#ordersPage .pp112-done-card .pp112-product:not([data-pp1830])')){
   if(li.querySelector('.pp119-code')){li.dataset.pp1830='pizza';continue;}
   if(li.querySelector('.pp1876-code')){li.dataset.pp1830='pizza';li.dataset.pp1876='food';continue;} // v18.76: kebab/pasta laid out like a pizza line
   const t=li.querySelector('.pp112-product-text')?.textContent||'';
   li.dataset.pp1830=SAUCE.test(t)?'sauce':DRINK.test(t)?'drink':'other';
  }
 }
 // owner 22.11 02:03: "сколько маленьких сколько больших отдельно" — size summary chip on every card ("2 väike · 1 suur"),
 // read from the size chips already drawn on the card (data-size = first letter of the code).
 const num=t=>{const n=parseInt(String(t||'').replace(/[^0-9]/g,''),10);return n>0?n:1;};
 const BOXWORD={V:'VÄIKE',K:'KESKMINE',S:'SUUR',P:'PERE'};
 function countSizes(card,done){
  const count={};
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest(done?'.pp112-product':'.product-line');if(!row)continue;
   const k=String(code.dataset.size||'').toUpperCase().charAt(0);
   count[k]=(count[k]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);
  }
  return count;
 }
 // owner 22.11 22:58: "сколько пицц в общем sõ võ" — the chip and the column heads count by pizza code (2 SÕ · 1 VÕ), not by size word.
 const CODE_ORDER=['SÕ','SP','VÕ','VP','KÕ','KP','Pere Õ','Pere P','S täistera','V täistera','K täistera','Pere täistera','Gluteenivaba'];
 function codeKey(code){
  const s={S:'S',V:'V',K:'K',P:'Pere'}[String(code.dataset.size||'').toUpperCase().charAt(0)];if(!s)return null;
  const d=String(code.dataset.dough||'').toUpperCase();
  return d==='Õ'||d==='P'?(s==='Pere'?'Pere '+d:s+d):d==='G'?'Gluteenivaba':s+' täistera'; // v18.46: G = gluten-free
 }
 function countCodes(card,done){
  const count={};
  for(const code of card.querySelectorAll('.pp119-code[data-size]')){
   const row=code.closest(done?'.pp112-product':'.product-line');if(!row)continue;
   const k=codeKey(code);if(!k)continue;
   count[k]=(count[k]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);
  }
  return count;
 }
 const rank=k=>{const i=CODE_ORDER.indexOf(k);return i<0?99:i;};
 const codeHtml=count=>Object.keys(count).sort((a,b)=>rank(a)-rank(b)).map(k=>'<span><b>'+count[k]+'</b> '+k+'</span>').join('<i aria-hidden="true">·</i>');
 function put(parent,cls,html,before){
  let el=parent.querySelector(':scope>.'+cls);
  if(!html){if(el)el.remove();return null;}
  if(!el){el=document.createElement('span');el.className=cls;before?parent.insertBefore(el,before):parent.append(el);}
  if(el.dataset.h!==html){el.dataset.h=html;el.innerHTML=html;}
  return el;
 }
 function sizes(){
  for(const card of document.querySelectorAll('#ordersPage .ordercard,#ordersPage .pp112-done-card')){
   const done=card.classList.contains('pp112-done-card');
   const line=done?card.querySelector('.pp112-card-identity>div'):card.querySelector('.pp117-identity-line');
   if(!line)continue;
   const count=countSizes(card,done);
   // extras (drinks, sauces, other) as "+N lisa" inside the same chip, so the top of the card stays one row
   let extra=0;
   if(done){for(const li of card.querySelectorAll('.pp112-product[data-pp1830]:not([data-pp1830=pizza])'))extra+=num(li.querySelector('.pp112-qty')?.textContent);}
   else{for(const l of card.querySelectorAll('.product-line.pp1728-moved'))extra+=num(l.querySelector('.product-qty')?.textContent);}
   let html=codeHtml(countCodes(card,done));
   // v18.76: kebab roll / pocket / pasta by their own code ("1 SP · 1 RULL"), not as "+1 lisa"
   const food={};for(const f of card.querySelectorAll('.pp1876-code[data-food]')){const row=f.closest(done?'.pp112-product':'.product-line');if(!row||row.classList.contains('pp1728-moved'))continue;food[f.dataset.food]=(food[f.dataset.food]||0)+num(row.querySelector(done?'.pp112-qty':'.product-qty')?.textContent);}
   const fh=Object.keys(food).map(k=>'<span><b>'+food[k]+'</b> '+k+'</span>').join('<i aria-hidden="true">·</i>');
   if(fh)html=html?html+'<i aria-hidden="true">·</i>'+fh:fh;
   if(html&&extra)html+='<i aria-hidden="true">·</i><span class="pp1830-extra">+'+extra+' lisa</span>';
   put(line,'pp1830-sizes',html);
   card.classList.toggle('pp1830-has-sizes',!!html);
   // v19.25 owner 17.12 (point 5): with 1–2 pizzas the chip repeats the list under it, so it is hidden (kept in the DOM); 3+ shows it
   // v19.54 (owner 18.12 «Все», item 5): «1 Pere Õ · 1 Gluteenivaba · 1 RULL» over three 1× lines repeated them too — hidden as well;
   // with a 2× or 3× line (or 4+ items) the chip still shows, it says what the list does not
   {const ch=line.querySelector(':scope>.pp1830-sizes');let total=0,ones=true;if(ch)for(const b of ch.querySelectorAll(':scope>span:not(.pp1830-extra)>b')){const n=Number(b.textContent)||0;total+=n;if(n!==1)ones=false;}
    card.classList.toggle('pp19250-few',total>0&&(total<3||(total===3&&ones)));}
   // boxes row hidden when it says exactly the same as the size chip (no branded boxes, not dine-in)
   const boxRow=card.querySelector(done?'.pp1748-boxes':'.pp177-boxes:not(.pp177-dinein)');
   let same=false;
   if(boxRow&&html){
    const want={};for(const k in count)want[BOXWORD[k]]=count[k];
    const got={};let ok=true;
    for(const it of boxRow.querySelectorAll(done?':scope>span':'em')){const m=(it.textContent||'').trim().match(/^(\d+)\s*×\s*(.+)$/);if(!m){ok=false;break;}got[m[2].trim().toUpperCase()]=(got[m[2].trim().toUpperCase()]||0)+Number(m[1]);}
    const keys=new Set([...Object.keys(want),...Object.keys(got)]);
    same=ok&&keys.size>0&&[...keys].every(k=>want[k]===got[k]);
   }
   card.classList.toggle('pp1830-box-same',same);
  }
  // column heads: "Ootel / Ahju" in the same words as the cards
  for(const [col,list] of [['.pp1723-col-new,.ordercol:has(#newOrders)','#newOrders'],['.pp1723-col-work,.ordercol:has(#activeOrders)','#activeOrders']]){
   const head=document.querySelector('#ordersPage :is('+col+') .section-head');const oven=head&&head.querySelector(':scope>.pp1746-oven');
   if(!head)continue;
   const total={};for(const card of document.querySelectorAll('#ordersPage '+list+' .ordercard')){const c=countCodes(card,false);for(const k in c)total[k]=(total[k]||0)+c[k];}
   const label=oven?.querySelector('b')?.textContent?.trim()||'';
   const html=codeHtml(total);
   put(head,'pp1830-headsizes',html&&oven?(label?'<em>'+label.replace(/[&<>]/g,'')+'</em>':'')+html:'',oven?oven.nextSibling:null);
   head.classList.toggle('pp1830-head-has',!!(html&&oven));
  }
 }
 let q=false;
 const later=()=>{if(q)return;q=true;requestAnimationFrame(()=>{q=false;try{tag()}catch(_){}try{sizes()}catch(_){}});};
 const start=()=>{const page=document.getElementById('ordersPage');if(page)new MutationObserver(later).observe(page,{childList:true,subtree:true});later();};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
