/* Peetri Pizza v19.29 — customer status page (t.php). Polls api/track-status.php every 15 s while open. No personal data. */
(()=>{'use strict';
 // 21.0.63: an iPhone with iOS 13 has no replaceChildren: the page stayed empty.
 if(!Element.prototype.replaceChildren)Element.prototype.replaceChildren=function(){while(this.lastChild)this.removeChild(this.lastChild);this.append.apply(this,arguments);};
const token=document.currentScript?.dataset.token||'';
const $=id=>document.getElementById(id);
const card=$('t29');
// 21.0.41: Estonian, Russian, English (t.php picks the language)
const T={et:{words:['Maitsev','Kuum','Värske','Lahke köök','Jahe','Kõrbenud','Midagi puudu','Vale tellimus'],sorry:'Meil on kahju. Kui midagi oli valesti, helista meile.',thx:'Aitäh!',nosave:'Vastus ei jõudnud kohale. Vajuta uuesti.',bad:'Link ei kehti',gone:'Link ei kehti enam',ask:'Küsi tellimuse kohta pitseeriast.',num:'Tellimus #',handed:'Head isu!',handed2:'Tellimus on üle antud.',cancel:'Tellimus on tühistatud',cancel2:'Kui sul on küsimusi, helista pitseeriasse.',done:'Tellimus on valmis!',done2:'Ootame sind.',cook:'Valmistame sinu tellimust',sms:'Anname SMS-iga teada, kui on valmis.',at:'Valmib umbes kell ',day:d=>'Valmib '+d+' umbes kell ',old:'Andmed võivad olla vananenud.',net:'Ühendus katkes, proovin uuesti…',tabs:['Valmistamisel','Valmis!','Käes','Tühistatud']},
 ru:{words:['Вкусно','Горячая','Свежая','Приветливая кухня','Остыла','Подгорела','Чего-то не хватает','Не тот заказ'],sorry:'Нам жаль. Если что-то было не так, позвони нам.',thx:'Спасибо!',nosave:'Ответ не дошёл. Нажми ещё раз.',bad:'Ссылка не работает',gone:'Ссылка больше не работает',ask:'О заказе спроси в пиццерии.',num:'Заказ #',handed:'Приятного аппетита!',handed2:'Заказ выдан.',cancel:'Заказ отменён',cancel2:'Если есть вопросы, позвони в пиццерию.',done:'Заказ готов!',done2:'Ждём тебя.',cook:'Готовим твой заказ',sms:'Когда будет готов, пришлём SMS.',at:'Будет готов примерно в ',day:d=>'Будет готов '+d+' примерно в ',old:'Данные могли устареть.',net:'Связь прервалась, пробую ещё раз…',tabs:['Готовится','Готов!','Выдан','Отменён']},
 en:{words:['Tasty','Hot','Fresh','Friendly kitchen','Cold','Burnt','Something missing','Wrong order'],sorry:'We are sorry. If something was wrong, call us.',thx:'Thank you!',nosave:'Your answer did not arrive. Tap again.',bad:'This link does not work',gone:'This link does not work any more',ask:'Ask the pizzeria about your order.',num:'Order #',handed:'Enjoy your meal!',handed2:'The order has been picked up.',cancel:'The order was cancelled',cancel2:'If you have questions, call the pizzeria.',done:'Your order is ready!',done2:'See you soon.',cook:'We are making your order',sms:'We will send an SMS when it is ready.',at:'Ready at about ',day:d=>'Ready on '+d+' at about ',old:'This may be out of date.',net:'Connection lost, trying again…',tabs:['In the kitchen','Ready!','Picked up','Cancelled']}}[document.documentElement.lang]||null;
const home=document.title;
const hm=iso=>{const d=new Date(iso);return Number.isNaN(+d)?'':d.toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});};
const ymd=t=>new Date(t).toLocaleDateString('sv-SE',{timeZone:'Europe/Tallinn'});
const now={cooking:1,done:2,handed:4};let busy=false,stop=false;
function show(state,title,sub){card.dataset.state=state;
 const tab={cooking:0,done:1,handed:2,cancelled:3}[state];document.title=tab===undefined?home:T.tabs[tab]+' · '+home; // 21.0.41: seen on the tab too
 $('t29-title').textContent=title;$('t29-sub').textContent=sub||'';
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
const WORDS={good:['maitsev','kuum','varske','lahke'].map((k,i)=>[k,T.words[i]]),bad:['jahe','korbenud','puudu','vale'].map((k,i)=>[k,T.words[i+4]])};
let stars=0,word='',asked=false;
function paint(){
 document.querySelectorAll('#t29-tarnid button').forEach(b=>{const n=+b.dataset.n;b.classList.toggle('on',n<=stars);b.setAttribute('aria-pressed',String(n===stars));});
 const box=$('t29-sonad');box.hidden=!stars;if(!stars)return;
 const list=stars>3?WORDS.good:WORDS.bad;
 if(box.dataset.k!==(stars>3?'good':'bad')){box.dataset.k=stars>3?'good':'bad';box.replaceChildren(...list.map(([k,t])=>{const b=document.createElement('button');b.type='button';b.dataset.w=k;b.textContent=t;return b;}));}
 box.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.w===word)));
}
function thanks(){$('t29-aitah').textContent=stars>2?T.thx:T.sorry;}
let line=Promise.resolve(); // one after another: the last tap must also be the last one saved
function send(){
 const body=new URLSearchParams({t:token,n:String(stars),w:word});
 line=line.then(async()=>{
  const c=new AbortController(),k=setTimeout(()=>c.abort(),10000);
  try{const r=await fetch('api/track-rating.php',{method:'POST',body,cache:'no-store',credentials:'omit',signal:c.signal});if(!r.ok)throw new Error('net');thanks();}
  catch(e){$('t29-aitah').textContent=T.nosave;}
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
  if(!/^\d{1,7}\.[A-HJ-NP-Za-km-z2-9]{12}$/.test(token)){stop=true;show('gone',T.bad,T.ask);return;}
  const r=await fetch('api/track-status.php?t='+encodeURIComponent(token),{cache:'no-store',credentials:'omit',headers:{Accept:'application/json'},signal:c.signal});
  if(r.status===404){stop=true;show('gone',T.gone,T.ask);return;}
  if(!r.ok)throw new Error('net');
  const j=await r.json();if(!j.ok)throw new Error('data');
  if(j.number)$('t29-num').textContent=T.num+j.number;
  place(j.place,j.brand);
  const at=j.ready_at&&Date.parse(j.ready_at)>Date.now()-60000?hm(j.ready_at):''; // 21.0.39: a time that has passed is not a promise
  if(j.status==='handed'){stop=true;show('handed',T.handed,T.handed2);ask(j.rated|0);}
  else if(j.status==='cancelled'){stop=true;show('cancelled',T.cancel,T.cancel2);}
  else if(j.status==='done')show('done',T.done,T.done2);
  else{const sms=j.tell===false?'':T.sms;show('cooking',T.cook,sms); // 21.0.54: no promise of an SMS that is switched off
   if(at){const b=document.createElement('b');b.textContent=at;$('t29-sub').replaceChildren(ymd(j.ready_at)===ymd(Date.now())?T.at:T.day(ymd(j.ready_at).split('-').slice(1).reverse().join('.').replace(/^0/,'')),b,...(sms?[document.createElement('br'),sms]:[]));}}
  $('t29-foot').textContent=j.fresh||stop?'':T.old;
 }catch(e){$('t29-foot').textContent=T.net;}
 finally{clearTimeout(k);busy=false;}
}
check();setInterval(check,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
