/* Peetri Pizza v18.45 — «надо сделать чтобы работало, тесто заказываем через приложение».
 * After "Salvesta tellimus" saves a NEW order, it is also sent to Peetri Pizza (api/dough-send-v1843.php → the official
 * internal-orders request), but only when "Saada Peetri Pizzale" is ON for this pizzeria (OFF by default) and after a confirm.
 * Editing an order that was already sent does not change it at Peetri Pizza: the page says so. */
(function(){
 'use strict';
 if(window.PP1843DoughSend)return;
 const API='api/dough-send-v1843.php';
 let enabled=false,orderDay=true;
 const csrf=()=>window.PP_DOUGH_CSRF||'';
 const post=b=>fetch(API,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf()},body:JSON.stringify(b)}).then(async r=>{let j={};try{j=await r.json();}catch(_){}return j;}).catch(()=>({ok:false,error:b&&b.action==='send'?'result_unknown':'site_unreachable'}));
 const ERR={sending_off:'saatmine on välja lülitatud',site_login_needed:'logi rakendusest välja ja uuesti sisse',after_cutoff_chilled:'jahutatud tainast saab tellida kuni 15:05',already_sent:'see tellimus on juba saadetud',too_old:'saata saab ainult just salvestatud tellimust',not_order_day:'Peetri Pizzale saab tellida ainult esmaspäeval, kolmapäeval ja reedel',site_unreachable:'Peetri Pizza ei vasta',site_refused:'Peetri Pizza ei võtnud vastu',result_unknown:'Saatmise tulemus pole kindel. Kontrolli Peetri Pizza tellimusi enne uut katset.',order_not_sendable:'Seda tellimust ei saa enam tarnijale saata.'};
 // switch row under the cut-off notice
 const row=document.createElement('div');row.id='pp1843-send';row.className='pp1843-send';
 row.innerHTML='<div><strong>Saada Peetri Pizzale</strong><small id="pp1843-send-note">Kontrollin…</small></div><button type="button" id="pp1843-send-btn" aria-pressed="false">Väljas</button>';
 const anchor=document.getElementById('cutoff');if(anchor)anchor.after(row);else document.querySelector('main')?.prepend(row);
 const note=row.querySelector('#pp1843-send-note'),btn=row.querySelector('#pp1843-send-btn');
 function paint(){btn.textContent=enabled?'Sees':'Väljas';btn.setAttribute('aria-pressed',String(enabled));row.classList.toggle('on',enabled);
  note.textContent=enabled?(orderDay?'Salvestatud tellimus läheb ka Peetri Pizza süsteemi. Tellimise päevad: E, K, R.':'Täna ei ole tellimise päev. Peetri Pizzale saab tellida E, K, R.'):'Tellimus jääb ainult siia. Lülita sisse, et tellimus läheks Peetri Pizzale.';
  const d=document.querySelector('.disclaimer');if(d)d.textContent=enabled?'Pärast salvestamist küsitakse, kas saata tellimus Peetri Pizzale.':'Tellimus salvestatakse ainult sellesse rakendusse. Tarnijale seda ei saadeta.';}
 fetch(API,{credentials:'same-origin',cache:'no-store'}).then(r=>r.json()).then(j=>{enabled=!!(j&&j.enabled);orderDay=!(j&&j.order_day===false);paint();}).catch(()=>{note.textContent='Olekut ei saanud lugeda.';});
 btn.addEventListener('click',async()=>{
  const want=!enabled;
  if(want&&!confirm('Lülitada sisse? Iga uus salvestatud taignatellimus saadetakse siis Peetri Pizzale (iga kord küsitakse üle).'))return;
  btn.disabled=true;const j=await post({action:'switch',on:want});btn.disabled=false;
  if(j&&j.ok){enabled=!!j.enabled;paint();}else alert('Ei õnnestunud muuta.');
 });
 function say(text,ok){const m=document.getElementById('message');if(!m)return;const p=document.createElement('div');p.className='pp1843-sent '+(ok?'ok':'bad');p.textContent=text;m.append(p);}
 async function send(order){
  if(!orderDay){say('Peetri Pizzale ei saadetud: tellida saab ainult E, K, R. Tellimus jäi siia.',false);return;}
  const list=(order.items||[]).map(i=>i.packages+'× '+i.name).join(', ');
  if(!confirm('Saada Peetri Pizzale?\n\n'+list+'\n\nSeda ei saa pärast siit muuta.')){say('Peetri Pizzale ei saadetud (jäi ainult siia).',false);return;}
  const j=await post({action:'send',id:order.id});
  if(j&&j.ok){say('✓ Saadetud Peetri Pizzale.',true);try{window.PP1748Dough&&window.PP1748Dough.load();}catch(_){}}
  else{const why=ERR[j&&j.error]||'viga';say('⚠ Peetri Pizzale ei läinud: '+why+(j&&j.message?' ('+j.message+')':'')+'. Tellimus on siia salvestatud.',false);}
 }
 // watch the page's own save: a NEW order (action create) that the server accepted
 const orig=window.fetch.bind(window);
 window.fetch=async function(input,init){
  const res=await orig(input,init);
  try{
   const url=typeof input==='string'?input:(input&&input.url)||'';
   if(enabled&&/api\/dough\.php(?:$|\?)/.test(url)&&init&&String(init.method||'').toUpperCase()==='POST'){
    const body=JSON.parse(String(init.body||'{}'));
    if(body.action==='create'&&res.ok){res.clone().json().then(j=>{if(j&&j.ok&&j.order)setTimeout(()=>send(j.order),50);}).catch(()=>{});}
    else if(body.action==='edit'&&res.ok)setTimeout(()=>say('NB: muudatus jäi siia. Peetri Pizzale juba saadetud tellimust see ei muuda.',false),50);
   }
  }catch(_){}
  return res;
 };
 window.PP1843DoughSend=Object.freeze({isOn:()=>enabled});
})();
