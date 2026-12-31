/* Peetri Pizza v18.60 — «Keeldu tellimusest» in the order details window (LIVE only).
 * Same as refusing/cancelling in the official Peetri panel: PUT /api/orders/{id}/cancelled {"comment":…}
 * through api/official-status-gateway-v1768.php. Works only when Halduskeskus → Peetri Pizza koduleht → «Tellimused kodulehele» is ON.
 * The reason is required (like the panel), is never shown to the customer and is never written to our logs. */
(()=>{'use strict';
if(window.PP1860)return;window.PP1860=true;
const meta=n=>document.querySelector('meta[name="'+n+'"]')?.content||'';
const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
let current=null,busy=false;
const box=document.createElement('dialog');box.id='pp1860-decline';
box.innerHTML='<form method="dialog" class="pp1860-box"><h2>Keeldu tellimusest <span id="pp1860-num"></span></h2>'+
 '<label for="pp1860-why">Põhjus (kohustuslik)</label><textarea id="pp1860-why" maxlength="300" rows="3" placeholder="Nt: pitsa otsas, köök suletud"></textarea>'+
 '<p class="pp1860-warn">Tellimus tühistatakse Peetri Pizza kodulehel. Klient seda teksti ei näe — <b>helista kliendile</b>. Raha tagastamine: nagu Peetri paneelis.</p>'+
 '<p id="pp1860-msg" role="alert"></p>'+
 '<div class="pp1860-actions"><button type="button" id="pp1860-back" class="secondary">Tagasi</button><button type="button" id="pp1860-go" class="pp1860-go">Keeldu tellimusest</button></div></form>';
document.body.append(box);
const $=id=>document.getElementById(id);
function addButton(){
 const print=$('pp168-print-order');if(!print)return;
 let b=$('pp1860-open');
 if(!b){b=document.createElement('button');b.type='button';b.id='pp1860-open';b.className='secondary pp1860-open';b.textContent='✕ Keeldu tellimusest';print.insertAdjacentElement('afterend',b);b.addEventListener('click',open);}
 b.hidden=!(current&&/^live-[a-f0-9]{24}$/.test(current.id)&&['new','active','done'].includes(current.status));
}
function open(){if(!current)return;$('pp1860-num').textContent=current.number?'#'+current.number:'';$('pp1860-why').value='';$('pp1860-msg').textContent='';$('pp1860-go').disabled=false;box.showModal();$('pp1860-why').focus();}
const ERR={sending_off:'Keeldumine siit on välja lülitatud. Keeldu Peetri paneelis. Sisse lülitab omanik: Robinsoni OS → Pitseeriad.',
 status_conflict:'Kodulehel ei saa seda tellimust enam tühistada. Vaata Peetri paneeli.',order_not_found:'Tellimust ei leitud kodulehelt.',
 comment_required:'Kirjuta põhjus.',kitchen_session_required:'Logi uuesti sisse.',action_in_progress:'Juba saadetakse…',
 write_rejected:'Koduleht keeldus. Tee see Peetri paneelis.',write_unknown:'Vastust ei tulnud. Kontrolli Peetri paneelis.',
 not_verified:'Saadetud, aga koduleht ei kinnitanud. Kontrolli Peetri paneelis.',official_action_unavailable:'Koduleht ei vastanud. Proovi uuesti või tee paneelis.'};
async function go(){
 if(busy||!current)return;const why=$('pp1860-why').value.trim();
 if(!why){$('pp1860-msg').textContent=ERR.comment_required;return;}
 busy=true;$('pp1860-go').disabled=true;$('pp1860-msg').textContent='Saadan…';
 try{
  const r=await fetch('api/official-status-gateway-v1768.php',{method:'POST',credentials:'same-origin',cache:'no-store',
   headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-Token':meta('pp-wait-csrf')},
   body:JSON.stringify({id:current.id,action:'cancel',number:String(current.number||'').replace(/[^A-Za-z0-9-]/g,'').slice(0,20),comment:why})});
  const j=await r.json().catch(()=>({}));
  if(r.ok&&j.ok){box.close();$('orderDialog')?.close?.();say('Tellimus '+(current.number?'#'+current.number+' ':'')+'tühistatud. Helista kliendile.');}
  else{$('pp1860-msg').textContent=ERR[j.error]||('Ei õnnestunud: '+(j.error||('HTTP '+r.status)));$('pp1860-go').disabled=false;}
 }catch(_){$('pp1860-msg').textContent=ERR.write_unknown; /* 21.0.38: the request may have reached the site, so not «Proovi uuesti» */$('pp1860-go').disabled=false;}
 finally{busy=false;}
}
$('pp1860-back').addEventListener('click',()=>box.close());
$('pp1860-go').addEventListener('click',go);
window.addEventListener('pp168:details-opened',e=>{const d=e.detail||{};current={id:String(d.id||''),number:String(d.number||''),status:String(d.status||'')};addButton();});
})();
