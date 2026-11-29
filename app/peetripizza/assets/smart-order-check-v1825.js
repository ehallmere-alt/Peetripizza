/* Peetri Pizza 18.25 — a short reminder when a cook presses "Valmis".
   Neither order nor official vendor data changes until the original action runs.
   No checklist, no pickup-stage interruption, no storage of customer information. */
(()=>{
 'use strict';
 if(window.PP1825Reminder)return;
 const modal=document.createElement('dialog');
 modal.id='pp1825-reminder';
 modal.className='pp1825-reminder';
 modal.setAttribute('aria-labelledby','pp1825-title');
 modal.innerHTML='<section class="pp1825-content"><div class="pp1825-heading"><div><small>PEETRI PIZZA · TELLIMUS</small><h2 id="pp1825-title">ÄRA UNUSTA KAASA PANNA!</h2><p id="pp1825-number"></p></div><button type="button" id="pp1825-x" aria-label="Sulge">✕</button></div><div id="pp1825-extras" class="pp1825-extras"></div><div id="pp1825-remarks" class="pp1825-remarks" hidden></div><p class="pp1825-info">Kontrolli lisasid enne tellimuse valmismärkimist.</p><div class="pp1825-buttons"><button id="pp1825-cancel" class="pp1825-back" type="button">Tagasi</button><button id="pp1825-go" class="pp1825-go" type="button">✓ Valmis</button></div></section>';
 document.body.append(modal);
 const list=modal.querySelector('#pp1825-extras');
 const note=modal.querySelector('#pp1825-remarks');
 let pending=null,permitted='';
 const escValue=v=>String(v??'').trim();
 const pattern=/(?:dipsauce|dipikaste|kast(?:e|med)|sauce|joog|drink|cola|coca|fanta|sprite|limonaad|vesi|water|mahl|energiajook|red\s*bull|dessert|jäätis|salat|napkin|salvrät|lisaks)/i;
 const extraSuffix=/(?:lisandid|lisaks|joogid|kastmed|sauces|extras)\s*:\s*([^;|\n]+)/ig;
 function orderInfo(btn){
  const live=btn.matches('[data-kitchen-action="done"]'),id=btn.dataset.id||'';
  if(!id)return null;
  let o;
  if(live)o=(window.pp153RawLiveOrders||[]).find(x=>x&&x.id===id);
  else if(!document.body.classList.contains('live-active'))o=window.PP1825GetDemo?.(id);
  if(!o||!Array.isArray(o.items))return null;
  return {button:btn,id,number:escValue(o.number),items:o.items,note:escValue(o.note||o.notes||'')};
 }
 // 18.26: same split as the receipt (print-v169 LISAKS) and the old bottom panel (ops-v1747):
 // every product that is not a pizza (no size/code) is an extra; inside a pizza only sauces and drinks are.
 const SIDE=/dip|sauce|kaste|ketšup|ketchup|majonees|aioli|salsa|cola|pepsi|fanta|sprite|vesi|water|mahl|juice|jook|joog|drink|limonaad/i;
 function reminders(info){
  const parse=window.PPOrderInfo&&window.PPOrderInfo.parse;
  if(typeof parse==='function'){
   const out=[],at=new Map();
   const put=(label,qty)=>{label=escValue(label);if(!label)return;const n=Math.max(1,Number(qty)||1);
    if(at.has(label))at.get(label).qty+=n;else{const x={label,qty:n};at.set(label,x);out.push(x);}};
   const later=[];
   for(const item of info.items){
    const raw=escValue(Array.isArray(item)?item[0]:(item?.name||item?.title));
    const qty=Array.isArray(item)?item[1]:item?.quantity??item?.qty??1;
    if(!raw)continue;
    let p=null;try{p=parse(raw);}catch(_){}
    if(!p){if(pattern.test(raw))put(raw.split(' — ')[0],qty);continue;}
    if(!(p.size||p.code)){put(String(p.name||raw).split(' — ')[0],qty);continue;}
    for(const x of (p.extras||[]))if(SIDE.test(x))later.push([x,qty]);
   }
   // sauces inside a pizza come on their own line, after the standalone products (like the receipt).
   const own=new Map();for(const [x,q] of later){const k=escValue(x);own.set(k,(own.get(k)||0)+(Number(q)||1));}
   for(const [k,n] of own){const x={label:k,qty:n};out.push(x);}
   return out;
  }
  const result=[];
  const seen=new Set();
  const add=(label,qty=1)=>{
   label=escValue(label);
   if(!label||seen.has(label+'-'+qty))return;
   seen.add(label+'-'+qty);result.push({label,qty:Number(qty)||1});
  };
  for(const item of info.items){
   const raw=escValue(Array.isArray(item)?item[0]:(item?.name||item?.title));
   const qty=Array.isArray(item)?item[1]:item?.quantity??item?.qty??1;
   if(!raw)continue;
   // Standalone sauces, drinks and other accompaniments must be included in the bag.
   if(pattern.test(raw)&&!/\b(põhi|juust|äär)\s*:/i.test(raw))add(raw,qty);
   // Drinks or sauces may also be embedded in a pizza's structured toppings.
   for(const m of raw.matchAll(extraSuffix)){
    for(const part of m[1].split(/[,/]+/)){
     if(pattern.test(part))add(part,1);
    }
   }
  }
  return result;
 }
 function close(){pending=null;if(modal.open)modal.close();}
 function show(info){
  pending=info;
  modal.querySelector('#pp1825-number').textContent='#'+(info.number||'—');
  const items=reminders(info);
  list.replaceChildren();
  if(!items.length){
   const blank=document.createElement('p');
   blank.className='pp1825-none';
   blank.textContent='Lisatooteid ei ole. Kontrolli siiski tellimust.';
   list.append(blank);
  } else {
   for(const x of items){
    const row=document.createElement('div');row.className='pp1825-item';
    const qty=document.createElement('b');qty.textContent=x.qty+'×';
    const label=document.createElement('strong');label.textContent=x.label;
    row.append(qty,label);list.append(row);
   }
  }
  note.hidden=!info.note;
  note.textContent=info.note?'KLIENDI MÄRKUS · '+info.note:'';
  try{modal.showModal();}catch(_){pending=null;return false;}
  return true;
 }
 window.addEventListener('click',e=>{
  const target=e.target;
  if(!(target instanceof Element))return;
  const btn=target.closest('button[data-action="done"],button[data-kitchen-action="done"]');
  if(!btn)return;
  const id=String(btn.dataset.id||'');
  if(permitted===id){return;}
  if(btn.disabled||modal.open||!document.getElementById('ordersPage')?.contains(btn))return;
  const info=orderInfo(btn);if(!info)return;
  e.preventDefault();e.stopImmediatePropagation();
  show(info);
 },true);
 modal.querySelector('#pp1825-x').addEventListener('click',close);
 modal.querySelector('#pp1825-cancel').addEventListener('click',close);
 modal.addEventListener('cancel',()=>{pending=null;});
 modal.querySelector('#pp1825-go').addEventListener('click',()=>{
  if(!pending)return;
  const {id}=pending;let {button}=pending;
  close();
  // a LIVE poll or DEMO timer may have rebuilt the card while the window was open: take the current button.
  if(!button.isConnected){const sel=button.matches('[data-kitchen-action="done"]')?'button[data-kitchen-action="done"]':'button[data-action="done"]';
   button=[...document.querySelectorAll('#ordersPage '+sel)].find(b=>String(b.dataset.id||'')===id)||button;}
  if(!button.isConnected||button.disabled)return;
  permitted=id;
  try{button.click();}finally{permitted='';}
 });
 window.PP1825Reminder={consume:id=>permitted===String(id),version:'18.26.0'};
})();
