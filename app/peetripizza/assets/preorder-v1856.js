/* Peetri Pizza 18.56.0 — pre-orders (timing=preorder from peetripizza.ee, fields preorder/startAt since 18.55.0).
 * Owner: «Делаем» (a signal at the start time) + «на ettetellimus кнопку было не нажать».
 * 1: before the start time the card's «Valmis» button is grey and does nothing (it reads «Alusta 18:55»).
 * 2 (18.57): at the start time a window with one button «Alusta valmistamist»; sound every 30 s until pressed (remembered per tablet).
 * Screen only; nothing is sent anywhere. Clicks are stopped on window capture (live-status-v155 listens on document capture). */
(function(){
 'use strict';
 if(window.PP1856)return;window.PP1856=true;
 const pad=n=>String(n).padStart(2,'0');
 const hm=t=>{if(window.PPHM)return PPHM(t);const d=new Date(t);return pad(d.getHours())+':'+pad(d.getMinutes());};
 const DONE='button[data-kitchen-action="done"],button[data-action="done"]';
 function orders(){try{return typeof shownOrders==='function'?shownOrders():[]}catch(_){return []}}
 const isPre=o=>!!(o&&o.preorder&&Number(o.startAt)>0&&o.status!=='done');
 const waiting=o=>isPre(o)&&Date.now()<Number(o.startAt);
 window.addEventListener('click',e=>{
  const b=e.target instanceof Element&&e.target.closest(DONE);if(!b)return;
  const card=b.closest('.ordercard[data-order-id]');
  const id=b.dataset.id||card?.dataset.orderId;if(!id)return;
  const o=orders().find(x=>String(x.id)===String(id));
  if(!waiting(o))return;
  e.preventDefault();e.stopImmediatePropagation();
  try{typeof toast==='function'&&toast('Ettetellimus: alusta '+(window.PPDAY&&PPDAY(Number(o.startAt))?PPDAY(Number(o.startAt)).toLowerCase()+' ':'')+hm(Number(o.startAt))+', valmis '+hm(Number(o.deadline)))}catch(_){}
 },true);

 function tick(){
  const now=Date.now(),list=orders(),map=new Map(list.map(o=>[String(o.id),o]));
  for(const card of document.querySelectorAll('#ordersPage .ordercard[data-order-id]')){
   const o=map.get(card.dataset.orderId);
   const wait=waiting(o);
   for(const b of card.querySelectorAll(DONE)){
    const dd=wait&&window.PPDAY?PPDAY(Number(o.startAt)):'',tx=wait?(dd||'Alusta')+' '+hm(Number(o.startAt)):''; // v21.0.57: «Homme 11:40», not «Alusta 11:40»
    if(wait){if(b.dataset.pp1856!==tx)b.dataset.pp1856=tx;if(b.getAttribute('aria-disabled')!=='true')b.setAttribute('aria-disabled','true');}
    else if(b.dataset.pp1856!==undefined){delete b.dataset.pp1856;b.removeAttribute('aria-disabled');}
   }
   // 18.57: no orange line any more (owner); remove one left from 18.56
   const g=card.querySelector(':scope>.pp1856-go');if(g)g.remove();
  }
  // 2 (18.57, owner: «когда всплывает там надо нажать начать делать»): at the start time a window
  // with one big button «Alusta valmistamist». Sound now and every 30 s until it is pressed.
  const due=list.filter(o=>isPre(o)&&now>=Number(o.startAt)&&!ack[String(o.id)]).sort((a,b)=>Number(a.startAt)-Number(b.startAt));
  show(due[0]||null,now);
 }
 const ACK='pp1856-ack';
 let ack={};try{ack=JSON.parse(localStorage.getItem(ACK)||'{}')||{}}catch(_){ack={}}
 function saveAck(){try{const keep=Date.now()-2*86400000;for(const k in ack)if(ack[k]<keep)delete ack[k];localStorage.setItem(ACK,JSON.stringify(ack))}catch(_){}}
 let box=null,shownId='',lastSound=0,rings=0;
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 function show(o,now){
  if(!o){if(box&&!box.hidden){box.hidden=true;shownId='';}return;}
  if(!box){
   box=document.createElement('div');box.id='pp1857-start';box.hidden=true;box.setAttribute('role','alertdialog');
   box.innerHTML='<div class="pp1857-panel"><b class="pp1857-tag">ETTETELLIMUS</b><div class="pp1857-who"></div><div class="pp1857-when"></div><button type="button" class="pp1857-go">Alusta valmistamist</button></div>';
   document.body.append(box);
   box.querySelector('.pp1857-go').addEventListener('click',e=>{e.preventDefault();e.stopPropagation();
    if(shownId){ack[shownId]=Date.now();saveAck();}box.hidden=true;shownId='';lastSound=0;rings=0;setTimeout(()=>{try{tick()}catch(_){}},50);});
  }
  const id=String(o.id);
  if(shownId!==id){
   shownId=id;
   const card=document.querySelector('#ordersPage .ordercard[data-order-id="'+CSS.escape(id)+'"]');
   const name=(card?.querySelector('.pp1733-name')||card?.querySelector('.pp92-customer'))?.textContent?.trim()||o.customerName||'';
   const num=String(o.number||'').replace(/^.*-/,'');
   box.querySelector('.pp1857-who').textContent=(name?name+' · ':'')+'#'+num;
   box.querySelector('.pp1857-when').innerHTML='Aeg alustada · valmis <b>'+esc(hm(Number(o.deadline)))+'</b>';
  }
  if(box.hidden)box.hidden=false;
  const night=!!document.getElementById('pp1718-night')&&!document.getElementById('pp1718-night').hidden;
  // v19.68 owner «раздражает»: own one-note sound; rings now, after 1 min, then every 2 min, quieter each time (was every 30 s)
  if(!night&&(!lastSound||now-lastSound>=(rings<=1?60000:120000))){lastSound=now;try{window.PPSound?.play('alusta',rings===0?1:rings===1?.7:.5)}catch(_){}rings++;}
 }
 window.addEventListener('pp145:orders',()=>queueMicrotask(()=>{try{tick()}catch(_){}}));
 setInterval(()=>{try{tick()}catch(_){}},5000);setTimeout(()=>{try{tick()}catch(_){}},500);
})();
