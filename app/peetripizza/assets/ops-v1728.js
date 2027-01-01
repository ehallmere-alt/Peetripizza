/* Peetri Pizza v17.28 — order cards clearer (owner: "Го все", all six).
 * 1: pizzas first; drinks, sauces and other non-pizza lines in one "Lisaks" line under them.
 * 2: timer as "Valmis 13:22" + "veel 17 min" (late: "HILJA 3 min" + "pidi 13:22"). The old timer is only hidden.
 * 3: summary chip "3 pitsat · 2 lisa" next to the order number.
 * 4: payment chip (MAKSTUD / SULARAHA / KAART) when the order has a payment value.
 * 5: modifiers marked + (add) or − (remove).
 * 6: the KARBID / KOHAPEAL row moves to the bottom, next to the Valmis button.
 * Cards are only re-arranged on screen; order data, printing and LIVE are untouched.
 */
(function(){
 'use strict';
 if(window.PP1728)return;
 const root=document.documentElement;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{if(window.PPHM)return PPHM(t);const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 function deadline(o){try{if(typeof orderDeadline==='function')return orderDeadline(o)}catch(_){}const d=Number(o.deadline);return d>0?d:(Number(o.created)||0)+(Number(o.minutes)||20)*60000;}
 const qty=q=>{const n=Number(q);return Number.isFinite(n)&&n>0?n:1;};
 function isPizza(raw){try{const p=window.PPOrderInfo?.parse(raw);return !!(p&&(p.size||p.code));}catch(_){return false}}
 function foodCode(raw){try{const f=window.PPOrderInfo?.food?.(raw);return f?f.code:null;}catch(_){return null}} // v18.76: kebab/pasta stay a line like a pizza

 function payChip(p){
  const v=String(p||'').trim().toLowerCase();if(!v||v==='—'||v==='-')return null;
  if(/online|paid|makstud|stripe|montonio|bank|link|prepaid|internet/.test(v))return ['MAKSTUD','paid'];
  if(/cash|sula/.test(v))return ['SULARAHA','cash'];
  if(/card|kaart|terminal/.test(v))return ['KAART','card'];
  return [v.toUpperCase().slice(0,14),'card'];
 }

 function build(card,o){
  const items=Array.isArray(o.items)?o.items:[];
  const lines=[...card.querySelectorAll('.pp117-ticket-items>.product-line')];
  // 1 + 3
  let pz=0,other=0;const extra=[],sizes=new Map(),food=new Map();
  if(lines.length===items.length){
   items.forEach((it,i)=>{const [raw,q]=Array.isArray(it)?it:[it?.name,it?.quantity];if(isPizza(raw)){pz+=qty(q);let c='pitsa';try{c=window.PPOrderInfo.parse(raw).code||'pitsa'}catch(_){}sizes.set(c,(sizes.get(c)||0)+qty(q));}else if(foodCode(raw)){const c=foodCode(raw);food.set(c,(food.get(c)||0)+qty(q));}else{other+=qty(q);extra.push(i);}});
   if((pz||food.size)&&extra.length){
    const box=card.querySelector('.pp117-ticket-items');
    const row=document.createElement('div');row.className='pp1728-lisaks';
    // v18.76: lines are not always in the order of items (kebab stays, drink goes) → move the lines without a code chip
    const bare=lines.filter(l=>!l.querySelector('.pp119-code,.pp1876-code'));
    const pick=bare.length===extra.length?bare:extra.map(i=>lines[i]);
    row.innerHTML='<b>Lisaks</b>'+pick.map(l=>{l.classList.add('pp1728-moved');
     const n=l.querySelector('.product-name');const name=(n?.querySelector('.pp177-name')||n)?.textContent?.trim()||'';
     return '<span><strong>'+esc(l.querySelector('.product-qty')?.textContent?.trim()||'')+'</strong> '+esc(name)+'</span>';}).join('');
    box.append(row);
   }
  }
  const line=card.querySelector('.pp117-identity-line');
  if(line&&(pz||other||food.size)){
   const s=document.createElement('span');s.className='pp1728-sum';
   // v17.29: pizzas by size code ("2× SÕ · 1× VP"), then the other products
   s.textContent=[...[...sizes].map(([c,n])=>n+'× '+c),...[...food].map(([c,n])=>n+'× '+c),other?other+' lisa':''].filter(Boolean).join(' · ')||(pz?pz+' pitsa':'');
   const t=line.querySelector('.pp118-order-time');t?line.insertBefore(s,t):line.append(s);
  }
  // 4
  const pc=payChip(o.payment);
  if(line&&pc){const s=document.createElement('span');s.className='pp1728-pay pp1728-pay-'+pc[1];s.textContent=pc[0];const t=line.querySelector('.pp1728-sum');t?line.insertBefore(s,t):line.append(s);}
  // 5
  for(const m of card.querySelectorAll('.pp177-mod')){
   const t=(m.textContent||'').trim();
   if(/^(ilma|vähem|without|no\b|-)/i.test(t))m.classList.add('pp1728-minus');
   else if(/^(topelt|lisa|extra|äär|\+|juust$|[\p{L}-]*äär$)/iu.test(t)||/:\s*(juustuäär|extra|topelt)/i.test(t))m.classList.add('pp1728-plus');
  }
  for(const e of card.querySelectorAll('.pp177-extras em'))e.classList.add('pp1728-plus');
  // 6
  const foot=card.querySelector('.cardfoot');
  if(foot)for(const b of card.querySelectorAll(':scope>.pp177-boxes'))foot.before(b);
  // 2
  const meter=card.querySelector('.prep-meter');
  if(meter&&!meter.querySelector('.pp1728-due')){const d=document.createElement('div');d.className='pp1728-due';d.innerHTML='<i></i><b></b><small></small>';meter.prepend(d);}
 }

 function timers(byId){
  const now=Date.now();
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-pp1728]')){
   const o=byId.get(card.dataset.orderId);const d=card.querySelector('.pp1728-due');if(!o||!d)continue;
   const dl=deadline(o),min=Math.ceil((dl-now)/60000);
   const late=false; // v18.69 owner: no lateness anywhere; past the time it shows JÄÄNUD 0 min
   // v17.41: pre-order far ahead shows the day ("Täna"/"Homme") over the time; state for colours
   const cr=Number(o.created),sa=Number(o.startAt),pre=!late&&(o.preorder&&sa>0?now<sa:o.deadlineSource==='official'&&cr>0&&dl-cr>=90*60000&&dl-now>=60*60000); // v18.55: preorder waits for its start time
   const day=()=>{if(window.PPDAY)return PPDAY(dl)||'Täna';const a=new Date(dl),t=new Date(now);const d0=new Date(t.getFullYear(),t.getMonth(),t.getDate()).getTime();const dd=Math.round((new Date(a.getFullYear(),a.getMonth(),a.getDate()).getTime()-d0)/86400000);return dd===0?'Täna':dd===1?'Homme':dd===-1?'Eile':pad(a.getDate())+'.'+pad(a.getMonth()+1);};
   // v17.44 (owner): big = minutes left, small = ready time
   const l=late?'HILJA':pre?day():'JÄÄNUD';const a=late?'+'+Math.max(1,Math.floor((now-dl)/60000))+' min':pre?hm(dl):(dl<now?0:Math.max(1,min))+' min';
   const b=late?'pidi '+hm(dl):pre?(o.preorder&&sa>0?'alusta '+hm(sa):''):'valmis '+hm(dl);
   const st=late?'late':pre?'pre':min<=5?'soon':'ok';if(d.dataset.s!==st)d.dataset.s=st;
   const [L,B,S]=d.children;if(L.textContent!==l)L.textContent=l;if(B.textContent!==a)B.textContent=a;if(S.textContent!==b)S.textContent=b;
  }
 }

 function tick(){
  if(root.classList.contains('pp1728-off'))return;
  const list=orders();const byId=new Map(list.map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]:not([data-pp1728])')){
   const o=byId.get(card.dataset.orderId);if(!o)continue;
   card.dataset.pp1728='1';
   try{build(card,o)}catch(_){}
  }
  root.classList.add('pp1728-on');
  try{timers(byId)}catch(_){}
 }
 window.addEventListener('pp145:orders',()=>queueMicrotask(tick));
 setInterval(tick,5000);setTimeout(tick,150);

 window.PP1728={tick,payChip,build}; // 19.78: build() also draws the handed-over cards (valmis-v1868)
})();
