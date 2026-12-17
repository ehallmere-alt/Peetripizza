/* Peetri Pizza v19.29 — customer status page (t.php). Polls api/track-status.php every 15 s while open. No personal data. */
(()=>{'use strict';
const token=document.currentScript?.dataset.token||'';
const $=id=>document.getElementById(id);
const card=$('t29');
const hm=iso=>{const d=new Date(iso);return Number.isNaN(+d)?'':d.toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});};
let busy=false,stop=false;
function show(state,title,sub){card.dataset.state=state;$('t29-title').textContent=title;$('t29-sub').textContent=sub||'';}
async function check(){
 if(busy||stop||document.hidden)return;busy=true;
 try{
  if(!/^\d{1,7}\.[A-HJ-NP-Za-km-z2-9]{12}$/.test(token)){stop=true;show('gone','Link ei kehti','Küsi tellimuse kohta pitseeriast.');return;}
  const r=await fetch('api/track-status.php?t='+encodeURIComponent(token),{cache:'no-store',credentials:'omit',headers:{Accept:'application/json'}});
  if(r.status===404){stop=true;show('gone','Link ei kehti enam','Küsi tellimuse kohta pitseeriast.');return;}
  if(!r.ok)throw new Error('net');
  const j=await r.json();if(!j.ok)throw new Error('data');
  if(j.number)$('t29-num').textContent='Tellimus #'+j.number;
  const at=j.ready_at?hm(j.ready_at):'';
  if(j.status==='handed'){stop=true;show('handed','Head isu!','Tellimus on üle antud.');}
  else if(j.status==='done')show('done','Tellimus on valmis!','Ootame sind.');
  else show('cooking','Valmistame','Valmib umbes kell '+(at||'—')+'. Anname SMS-iga teada, kui on valmis.');
  $('t29-foot').textContent=j.fresh||stop?'':'Andmed võivad olla vananenud.';
 }catch(e){$('t29-foot').textContent='Ühendus katkes, proovin uuesti…';}
 finally{busy=false;}
}
check();setInterval(check,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
