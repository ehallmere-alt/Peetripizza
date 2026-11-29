/* Peetri Pizza Smart Order Check v18.25 — confirmation before kitchen handover.
   Local, temporary checklist only. Never changes the official order, printer or kitchen status.
   Existing pickup.php flow remains the sole writer of handover status. */
(()=>{
 'use strict';
 if(window.PP1825OrderCheck)return;
 const done=document.getElementById('doneOrders');
 if(!done)return;
 const dialog=document.createElement('dialog');
 dialog.id='pp1825-check';
 dialog.className='pp1825-check';
 dialog.setAttribute('aria-labelledby','pp1825-title');
 dialog.innerHTML='<div class="pp1825-panel"><div class="pp1825-top"><div><small>PEETRI PIZZA · VÄLJASTUS</small><h2 id="pp1825-title">Kontrolli tellimust</h2><p id="pp1825-subtitle"></p></div><button type="button" id="pp1825-close" aria-label="Sulge">✕</button></div><p class="pp1825-help">Märgi iga toode kontrollituks. Ära anna tellimust üle enne, kui kõik on kaasas.</p><div id="pp1825-warning" class="pp1825-warning" hidden></div><div id="pp1825-rows" class="pp1825-rows"></div><label class="pp1825-pack"><input type="checkbox" id="pp1825-pack"><span id="pp1825-pack-text">Pakend ja kotid kontrollitud</span></label><div class="pp1825-footer"><span id="pp1825-progress" role="status" aria-live="polite"></span><button type="button" id="pp1825-confirm" disabled>✓ Kinnita ja anna üle</button></div><p class="pp1825-notice">Kinnitus kehtib ainult sellele üleandmisele. Ametlikku tellimust ei muudeta.</p></div>';
 document.body.append(dialog);
 const rows=dialog.querySelector('#pp1825-rows'),warning=dialog.querySelector('#pp1825-warning'),pack=dialog.querySelector('#pp1825-pack'),confirmButton=dialog.querySelector('#pp1825-confirm'),progress=dialog.querySelector('#pp1825-progress');
 let selected=null;
 let permission=null;
 const matchId=id=>/^(?:live-[a-f0-9]{24}|demo-[A-Za-z0-9-]{1,80})$/.test(id);
 const getCard=id=>[...done.querySelectorAll('.pp112-done-card[data-order-id]')].find(c=>c.dataset.orderId===id);
 const getNative=id=>getCard(id)?.querySelector('button.pp154-handover');
 const identity=card=>(card.dataset.orderId||'')+'|'+[...card.querySelectorAll('.pp112-product')].map(n=>n.textContent.trim()).join('|')+'|'+(card.dataset.boxes||'');
 const special=/juustuäär|juustu vahetus|ilma|asend|vahet|allerg|gluteen|extra|lisand|lisaks|kast|sauce|jook|joog|cola|fanta|vesi|red bull/i;
 function update(){
  const all=[...rows.querySelectorAll('input[type=checkbox]')];
  const count=all.filter(x=>x.checked).length+(pack.checked?1:0);
  progress.textContent=count+' / '+(all.length+1)+' kontrollitud';
  confirmButton.disabled=count!==all.length+1||all.length===0;
 }
 function close(){selected=null;dialog.close();}
 function open(id){
  const card=getCard(id),native=getNative(id);
  if(!card||!native||native.disabled||native.textContent.includes('Tühista'))return;
  const items=[...card.querySelectorAll('.pp112-product')].map(n=>n.textContent.trim()).filter(Boolean);
  if(!items.length){alert('Tellimuse tooteid ei leitud. Kontrolli originaaltellimust enne üleandmist.');return;}
  selected={id,signature:identity(card)};
  rows.replaceChildren();warning.hidden=true;warning.textContent='';
  const heading=card.querySelector('.pp112-number')?.textContent?.trim()||'';
  dialog.querySelector('#pp1825-subtitle').textContent=heading;
  const meaningful=items.filter(x=>special.test(x));
  if(meaningful.length){
   warning.hidden=false;
   warning.textContent='Tähelepanu: kontrolli eriti hoolikalt lisandeid, jooke, kastmeid ja erisoove.';
  }
  items.forEach((line,index)=>{
   const label=document.createElement('label');label.className='pp1825-item';
   const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.dataset.index=String(index);
   const text=document.createElement('span');text.textContent=line;
   if(special.test(line))label.classList.add('pp1825-special');
   label.append(checkbox,text);rows.append(label);
  });
  pack.checked=false;
  dialog.querySelector('#pp1825-pack-text').textContent=card.dataset.boxes==='KOHAPEAL'?'Serveerimine kontrollitud':'Pakend, kastmed ja kotid kontrollitud';
  update();
  if(typeof dialog.showModal==='function')dialog.showModal();
  else {selected=null;alert('Tellimuse kontrolliaken ei ole selles brauseris toetatud. Üleandmine peatatud.');}
 }
 function nativeFor(target){
  const btn=target.closest?.('button.pp154-handover');
  if(btn&&done.contains(btn))return btn;
  const stage=target.closest?.('button[data-pp155-pickup]');
  if(stage)return getNative(stage.dataset.pp155Pickup||'');
  return null;
 }
 window.addEventListener('click',event=>{
  const target=event.target;
  if(!(target instanceof Element))return;
  const native=nativeFor(target);
  if(!native||native.disabled||native.textContent.includes('Tühista'))return; // do not intercept undo
  const card=native.closest('.pp112-done-card');
  const id=card?.dataset.orderId||'';
  if(!matchId(id))return;
  if(permission===native){permission=null;return;} // single sanctioned activation
  event.preventDefault();event.stopImmediatePropagation();
  if(dialog.open)return; // prevent double modal on repeated taps
  open(id);
 },true);
 rows.addEventListener('change',update);
 pack.addEventListener('change',update);
 dialog.querySelector('#pp1825-close').addEventListener('click',close);
 dialog.addEventListener('cancel',()=>{selected=null});
 confirmButton.addEventListener('click',()=>{
  if(confirmButton.disabled||!selected)return;
  const {id,signature}=selected,card=getCard(id),native=getNative(id);
  if(!card||identity(card)!==signature||!native||native.disabled||native.textContent.includes('Tühista')){
   close();alert('Tellimus on muutunud. Ava kontroll uuesti.');return;
  }
  if([...rows.querySelectorAll('input[type=checkbox]')].some(x=>!x.checked)||!pack.checked)return;
  close();
  permission=native;
  // Existing pickup handler performs its normal authenticated server request.
  native.click();
  permission=null;
 });
 window.PP1825OrderCheck={version:'18.25.0'};
})();
