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
// v20.46 (137): five stars and one ready word, only after the order was handed over. The answer goes to our own server (api/track-rating.php).
const WORDS={good:[['maitsev','Maitsev'],['kuum','Kuum'],['varske','Värske'],['lahke','Lahke köök']],bad:[['jahe','Jahe'],['korbenud','Kõrbenud'],['puudu','Midagi puudu'],['vale','Vale tellimus']]};
let stars=0,word='',asked=false;
function paint(){
 document.querySelectorAll('#t29-tarnid button').forEach(b=>{const n=+b.dataset.n;b.classList.toggle('on',n<=stars);b.setAttribute('aria-pressed',String(n===stars));});
 const box=$('t29-sonad');box.hidden=!stars;if(!stars)return;
 const list=stars>3?WORDS.good:WORDS.bad;
 if(box.dataset.k!==(stars>3?'good':'bad')){box.dataset.k=stars>3?'good':'bad';box.replaceChildren(...list.map(([k,t])=>{const b=document.createElement('button');b.type='button';b.dataset.w=k;b.textContent=t;return b;}));}
 box.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.w===word)));
}
function thanks(){$('t29-aitah').textContent=stars>2?'Aitäh!':'Meil on kahju. Kui midagi oli valesti, helista meile.';}
let line=Promise.resolve(); // one after another: the last tap must also be the last one saved
function send(){
 const body=new URLSearchParams({t:token,n:String(stars),w:word});
 line=line.then(async()=>{
  const c=new AbortController(),k=setTimeout(()=>c.abort(),10000);
  try{const r=await fetch('api/track-rating.php',{method:'POST',body,cache:'no-store',credentials:'omit',signal:c.signal});if(!r.ok)throw new Error('net');thanks();}
  catch(e){$('t29-aitah').textContent='Vastus ei jõudnud kohale. Vajuta uuesti.';}
  finally{clearTimeout(k);}
 });
}
function ask(given){
 if(asked)return;asked=true;stars=given>=1&&given<=5?given:0;$('t29-hinne').hidden=false;paint();if(stars)thanks();
 $('t29-tarnid').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const n=+b.dataset.n;if(n>3!==stars>3)word='';stars=n;paint();send();});
 $('t29-sonad').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;word=word===b.dataset.w?'':b.dataset.w;paint();send();});
}
async function check(){
 if(busy||stop||document.hidden)return;busy=true;
 const c=new AbortController(),k=setTimeout(()=>c.abort(),12000); // 21.0.39: an answer that never came stopped the page for good
 try{
  if(!/^\d{1,7}\.[A-HJ-NP-Za-km-z2-9]{12}$/.test(token)){stop=true;show('gone','Link ei kehti','Küsi tellimuse kohta pitseeriast.');return;}
  const r=await fetch('api/track-status.php?t='+encodeURIComponent(token),{cache:'no-store',credentials:'omit',headers:{Accept:'application/json'},signal:c.signal});
  if(r.status===404){stop=true;show('gone','Link ei kehti enam','Küsi tellimuse kohta pitseeriast.');return;}
  if(!r.ok)throw new Error('net');
  const j=await r.json();if(!j.ok)throw new Error('data');
  if(j.number)$('t29-num').textContent='Tellimus #'+j.number;
  place(j.place,j.brand);
  const at=j.ready_at&&Date.parse(j.ready_at)>Date.now()-60000?hm(j.ready_at):''; // 21.0.39: a time that has passed is not a promise
  if(j.status==='handed'){stop=true;show('handed','Head isu!','Tellimus on üle antud.');ask(j.rated|0);}
  else if(j.status==='cancelled'){stop=true;show('cancelled','Tellimus on tühistatud','Kui sul on küsimusi, helista pitseeriasse.');}
  else if(j.status==='done')show('done','Tellimus on valmis!','Ootame sind.');
  else{show('cooking','Valmistame sinu tellimust','Anname SMS-iga teada, kui on valmis.');
   if(at){const b=document.createElement('b');b.textContent=at;$('t29-sub').replaceChildren('Valmib umbes kell ',b,document.createElement('br'),'Anname SMS-iga teada, kui on valmis.');}}
  $('t29-foot').textContent=j.fresh||stop?'':'Andmed võivad olla vananenud.';
 }catch(e){$('t29-foot').textContent='Ühendus katkes, proovin uuesti…';}
 finally{clearTimeout(k);busy=false;}
}
check();setInterval(check,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
