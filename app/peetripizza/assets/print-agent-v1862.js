/* Peetri Pizza v18.62 — print without Chrome (Windows print agent).
 * Owner: Chrome updated and restarted without --kiosk-printing, the print dialog came back.
 * Seaded → Printer → "Printimine ilma Chrome'ita": makes the one-line PowerShell command for the kitchen PC
 * (api/print-agent-v1862.php, files in print-agent/). The agent then prints every ticket of this pizzeria straight to the
 * Windows printer. While it answers, every device (also the kitchen PC page) sends tickets to it; when it is silent, the
 * old way works as before (Chrome kitchen page / print here). Nothing is sent to peetripizza.ee.
 * window.PP1862.on() = the agent answered within the last ~45 s. */
(function(){
 'use strict';
 if(window.PP1862)return;
 const $=id=>document.getElementById(id);
 const csrf=()=>document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
 const say=m=>{try{typeof toast==='function'?toast(m):0}catch(_){}};
 const base=()=>new URL('./',document.baseURI).href;
 let info=null,checked=0,installed=null,busy=false;const born=Date.now();

 async function check(){
  try{
   const r=await fetch('api/print-queue-v1822.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   const j=await r.json();if(j&&j.ok){info=j;checked=Date.now();}
  }catch(_){/* keep the last answer */}
  paint();
 }
 function on(){
  if(!info||typeof info.agent_seen_ago!=='number')return false;
  return info.agent_seen_ago+(Date.now()-checked)/1000<=45;
 }
 // v19.6.1 owner 15.12 «чеки не печатает» (Prindi on the tablet): a tablet that slept has an old answer, on() says "no agent"
 // and the ticket went to the Chrome print window of the tablet = nothing printed. recent() = the agent answered in the
 // last 15 min; fresh() asks the server again right now (at most 4 s) before deciding.
 function recent(){
  if(!info||typeof info.agent_seen_ago!=='number')return false;
  return info.agent_seen_ago+(Date.now()-checked)/1000<=900;
 }
 async function fresh(){
  if(on())return true;
  await Promise.race([check(),new Promise(r=>setTimeout(r,4000))]);
  return on()||recent();
 }
 async function post(action){
  const r=await fetch('api/print-agent-v1862.php',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf(),Accept:'application/json'},body:JSON.stringify({action})});
  const j=await r.json().catch(()=>({ok:false}));if(!r.ok||!j.ok)throw Error(j.error||('HTTP '+r.status));return j;
 }
 function command(token){
  const b=base();
  return "[Net.ServicePointManager]::SecurityProtocol='Tls12'; & ([scriptblock]::Create((irm '"+b+"api/print-agent-v1862.php?file=setup'))) -Url '"+b+"' -Token '"+token+"'";
 }
 function text(){
  if(installed===false)return 'Pole paigaldatud. Tšekid prinditakse nagu enne (Chrome).';
  if(!info)return 'Kontrollin…';
  const a=info.agent_seen_ago;
  if(typeof a!=='number')return installed?'Paigaldatud, aga köögi arvuti pole veel ühendust võtnud.':'Pole paigaldatud. Tšekid prinditakse nagu enne (Chrome).';
  if(on()){
   const p=info.agent_printer?' · '+info.agent_printer:'';
   return info.agent_error?'Töötab'+p+'. Viimane viga: '+info.agent_error+' (see tšekk läks Chrome\'i kaudu).':'Töötab'+p+'. Printimisakent ei tule.';
  }
  const min=Math.round(a/60);
  return 'Ei vasta ('+(min<1?'alla minuti':min<60?min+' min':min<2880?Math.round(min/60)+' h':Math.round(min/1440)+' päeva')+'). Kas köögi arvuti on sees? Seni prindib Chrome nagu enne.';
 }
 function paint(){
  const s=$('pp1862-status');if(!s)return;
  s.textContent=text();
  s.dataset.state=on()?'on':installed===false||typeof info?.agent_seen_ago!=='number'?'off':'down';
  const off=$('pp1862-off');if(off)off.hidden=!installed;
 }
 async function install(){
  if(busy)return;
  if(installed&&!confirm('Uus käsk lülitab vana abiprogrammi välja. Jätkata?'))return;
  busy=true;
  try{
   const j=await post('create');installed=true;
   const box=$('pp1862-steps');box.hidden=false;
   $('pp1862-cmd').value=command(j.token);
   say('Käsk on valmis. Kleebi see köögi arvutis PowerShelli.');
  }catch(_){say('Ei saanud käsku teha. Proovi uuesti.');}
  finally{busy=false;paint();}
 }
 async function revoke(){
  if(busy||!confirm('Lülitada abiprogramm välja? Tšekid prinditakse jälle Chrome\'i kaudu.'))return;
  busy=true;
  try{await post('revoke');installed=false;$('pp1862-steps').hidden=true;$('pp1862-cmd').value='';say('Abiprogramm on välja lülitatud.');}
  catch(_){say('Ei saanud välja lülitada. Proovi uuesti.');}
  finally{busy=false;paint();}
 }
 async function copy(){
  const t=$('pp1862-cmd');if(!t||!t.value)return;
  try{await navigator.clipboard.writeText(t.value);say('Kopeeritud');}
  catch(_){t.focus();t.select();try{document.execCommand('copy');say('Kopeeritud');}catch(__){say('Vali tekst ja kopeeri käsitsi.');}}
 }
 function ui(){
  const box=document.querySelector('#settingsPage .pp169-print-settings');if(!box||$('pp1862-row'))return;
  const r=document.createElement('div');r.id='pp1862-row';r.className='pp1862';
  r.innerHTML='<div class="pp1862-head"><div><strong>Printimine ilma Chrome\'ita</strong><small>Köögi arvutis (Windows) prindib väike abiprogramm otse printerisse. Printimisakent ei tule. Kui see ei vasta, prindib Chrome nagu enne.</small></div>'+
   '<div class="pp1862-btns"><button type="button" class="secondary" id="pp1862-install">Paigalda arvutisse</button><button type="button" class="secondary" id="pp1862-off" hidden>Lülita välja</button></div></div>'+
   '<p id="pp1862-status" class="pp1862-status" role="status"></p>'+
   '<div id="pp1862-steps" class="pp1862-steps" hidden><ol><li>Köögi arvutis: <b>Start</b> → kirjuta <b>PowerShell</b> → Enter.</li><li>Kleebi see käsk ja vajuta Enter (oota „VALMIS”).</li><li>Siin: vajuta kaardil <b>Prindi</b> või tee testprint.</li></ol>'+
   '<textarea id="pp1862-cmd" readonly rows="4" spellcheck="false" aria-label="Paigalduskäsk"></textarea><button type="button" class="secondary" id="pp1862-copy">Kopeeri käsk</button>'+
   '<small>Käsk on salajane nagu parool: ära saada seda kellelegi. Uus käsk lülitab vana välja.</small></div>';
  const st=$('pp1822-status');st?st.after(r):box.prepend(r);
  $('pp1862-install').addEventListener('click',install);
  $('pp1862-off').addEventListener('click',revoke);
  $('pp1862-copy').addEventListener('click',copy);
  post('status').then(j=>{installed=!!j.installed;paint();}).catch(()=>{});
  paint();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ui,{once:true});else ui();
 check(); // v18.65: at once, so the kitchen page knows about the agent before it prints anything
 setInterval(()=>{ui();check();},30000); // v18.65: also when the tab is in the background (kitchen PC)
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
 // ready: the agent state is known (or 10 s passed without an answer → old way)
 window.PP1862={on,recent,fresh,check,ready:()=>checked>0||Date.now()-born>10000,state:()=>({info,installed})};
})();
