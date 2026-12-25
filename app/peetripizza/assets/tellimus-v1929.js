/* Peetri Pizza v19.29 — customer status page (t.php). Polls api/track-status.php every 15 s while open. No personal data. */
(()=>{'use strict';
const token=document.currentScript?.dataset.token||'';
const $=id=>document.getElementById(id);
const card=$('t29');
const hm=iso=>{const d=new Date(iso);return Number.isNaN(+d)?'':d.toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});};
const now={cooking:1,done:2,handed:4};let busy=false,stop=false;
function show(state,title,sub){card.dataset.state=state;$('t29-title').textContent=title;$('t29-sub').textContent=sub||'';
 document.querySelectorAll('.steps li').forEach((li,i)=>{li.className=i<now[state]?'ok':i===now[state]?'now':'';});}
// v20.35: where to come. Name, address and phone of the pizzeria are public; a link made before 20.35 has none.
function place(p,brand){
 if(!p||!p.name&&!p.address)return;
 $('t29-nimi').textContent=p.name;$('t29-aadress').textContent=p.address;$('t29-koht').hidden=false;
 const tee=$('t29-tee'),tel=$('t29-tel'),d=String(p.phone||'').replace(/\D/g,'');
 tee.hidden=!p.address;if(p.address)tee.href='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent((brand==='pappa'?'Pappa Pizza, ':'Peetri Pizza, ')+p.address);
 tel.hidden=d.length<7;if(d.length>=7)tel.href='tel:'+(d.length<=8?'+372':'+')+d;
}
async function check(){
 if(busy||stop||document.hidden)return;busy=true;
 try{
  if(!/^\d{1,7}\.[A-HJ-NP-Za-km-z2-9]{12}$/.test(token)){stop=true;show('gone','Link ei kehti','Küsi tellimuse kohta pitseeriast.');return;}
  const r=await fetch('api/track-status.php?t='+encodeURIComponent(token),{cache:'no-store',credentials:'omit',headers:{Accept:'application/json'}});
  if(r.status===404){stop=true;show('gone','Link ei kehti enam','Küsi tellimuse kohta pitseeriast.');return;}
  if(!r.ok)throw new Error('net');
  const j=await r.json();if(!j.ok)throw new Error('data');
  if(j.number)$('t29-num').textContent='Tellimus #'+j.number;
  place(j.place,j.brand);
  const at=j.ready_at?hm(j.ready_at):'';
  if(j.status==='handed'){stop=true;show('handed','Head isu!','Tellimus on üle antud.');}
  else if(j.status==='done')show('done','Tellimus on valmis!','Ootame sind.');
  else{show('cooking','Valmistame sinu tellimust','Anname SMS-iga teada, kui on valmis.');
   if(at){const b=document.createElement('b');b.textContent=at;$('t29-sub').replaceChildren('Valmib umbes kell ',b,document.createElement('br'),'Anname SMS-iga teada, kui on valmis.');}}
  $('t29-foot').textContent=j.fresh||stop?'':'Andmed võivad olla vananenud.';
 }catch(e){$('t29-foot').textContent='Ühendus katkes, proovin uuesti…';}
 finally{busy=false;}
}
check();setInterval(check,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
