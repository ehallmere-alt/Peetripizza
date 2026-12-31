/* Peetri Pizza v18.61 — Statistika: «Klientide hinded» (owner 08.12: «добавь отзывы и оценки в статистику», «в каждую пиццерию»).
   One block inside the Statistika dashboard (#pp1800-dashboard; anything put next to it in the panel is hidden by older CSS).
   Follows the dashboard's period buttons (Täna / Eile / 7 päeva / Kuu). Only this pizzeria (server session).
   Data: api/ratings-v1861.php (stars and review words from peetripizza.ee, kept since 18.61). First name only (19.5), no phones. No animation. */
(()=>{'use strict';
 if(window.PP1861Ratings)return;window.PP1861Ratings=true;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const num=v=>v===null||v===undefined?'—':Number(v).toLocaleString('et-EE',{minimumFractionDigits:1,maximumFractionDigits:1});
 const label={today:'täna',yesterday:'eile','7d':'viimase 7 päeva',month:'sel kuul',lastmonth:'eelmisel kuul'};
 let box=null,seq=0,lastAt=0,shown=false,okP='',okAt='';
 function mount(){
  const root=document.getElementById('pp1800-dashboard');if(!root)return null;
  let b=document.getElementById('pp1861-ratings');if(b)return b;
  b=document.createElement('section');b.id='pp1861-ratings';b.className='sp-panel pp1861-ratings';b.setAttribute('aria-label','Klientide hinded');
  b.innerHTML='<h4>Klientide hinded</h4><div class="r-body"><p class="r-empty">Laadin…</p></div>';
  const note=root.querySelector('.sp-note');note?root.insertBefore(b,note):root.append(b);
  root.addEventListener('click',ev=>{const btn=ev.target instanceof Element?ev.target.closest('[data-period]'):null;if(btn)setTimeout(()=>load(btn.dataset.period),0);});
  return b;
 }
 const period=()=>document.querySelector('#pp1800-dashboard [data-period][aria-pressed="true"]')?.dataset.period||'today';
 function stars(v){const n=Math.round(Number(v)||0);return '<span class="r-st" aria-label="'+esc(num(v))+' tärni">'+'★'.repeat(n)+'<i>'+'★'.repeat(Math.max(0,5-n))+'</i></span>';}
 // v19.5 (owner 15.12 «оценки сделай красивее, не видно какой клиент и что написал»):
 // big score + three bars, then each review as a card: first name, stars, the words in big type, what was ordered.
 const WD=['P','E','T','K','N','R','L'];
 const tone=v=>v==null?'':(v<3?'bad':v<4?'warn':'ok');
 function render(j,p){
  const body=box.querySelector('.r-body');const s=j.stars;
  if(!s){body.innerHTML='<p class="r-empty">'+esc(label[p]?('Hindeid '+label[p]+' pole.'):'Hindeid pole.')+'</p>';return;}
  const bar=(t,v)=>'<li class="'+tone(v)+'"><span>'+t+'</span><i><em data-w="'+(v==null?0:Math.round(v/5*100))+'"></em></i><b>'+esc(num(v))+'</b></li>';
  let h='<div class="r-top"><div class="r-big '+tone(s.avg)+'"><b>'+esc(num(s.avg))+'</b><div>'+stars(s.avg)+'<small>'+s.n+' '+(s.n===1?'hinne':'hinnet')+'</small></div></div>'+
   '<ul class="r-bars">'+bar('Maitse',s.taste)+bar('Teenindus',s.service)+bar('Tellimine',s.process)+'</ul></div>';
  const rv=Array.isArray(j.reviews)?j.reviews:[];
  if(rv.length){
   h+='<ul class="r-list">'+rv.map(r=>{
    const d=String(r.d||'').split('-');
    const dt=d.length===3?new Date(Date.UTC(+d[0],+d[1]-1,+d[2],12)):null;
    const when=dt?WD[dt.getUTCDay()]+' '+(+d[2])+'.'+(+d[1]):'';
    const t=r.at?new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(new Date(r.at)):'';
    const who=String(r.w||'').trim();
    const chips=[['Maitse',r.t],['Teenindus',r.s],['Tellimine',r.p]].filter(x=>x[1]!=null).map(x=>'<span class="'+tone(x[1])+'">'+x[0]+' <b>'+esc(num(x[1]))+'</b></span>').join('');
    const items=Array.isArray(r.o)?r.o.filter(Boolean):[];
    return '<li class="r-card '+tone(r.avg)+'">'+
     '<div class="r-av" aria-hidden="true">'+esc(who?who.charAt(0).toUpperCase():'★')+'</div>'+
     '<div class="r-main"><div class="r-h"><b class="r-who">'+esc(who||'Klient')+'</b>'+stars(r.avg)+'</div>'+
     '<div class="r-meta">'+esc(when+(t?' '+t:''))+(r.n?' · #'+esc(r.n):'')+'</div>'+
     (r.c?'<p class="r-c">„'+esc(r.c)+'”</p>':'')+
     (items.length?'<p class="r-o">'+esc(items.join(' · '))+'</p>':'')+
     (chips?'<div class="r-ch">'+chips+'</div>':'')+'</div>'+
     '<div class="r-score">'+esc(num(r.avg))+'</div></li>';}).join('')+'</ul>';
  }
  body.innerHTML=h;
  body.querySelectorAll('em[data-w]').forEach(e=>{e.style.width=e.dataset.w+'%';});
 }
 async function load(p){
  box=box||mount();if(!box)return;p=p||period();const my=++seq;lastAt=Date.now();
  try{const r=await fetch('api/ratings-v1861.php?period='+encodeURIComponent(p),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   const j=await r.json().catch(()=>null);if(my!==seq)return;if(!r.ok||!j||!j.ok)throw Error('ratings');render(j,p);okP=p;okAt=new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(new Date());}
  catch(_){
   // 21.0.54: the minute refresh failed: the ratings of this period stay, with the hour they were read
   if(my===seq&&box&&okP===p){let n=box.querySelector('.r-vana');if(!n){n=document.createElement('p');n.className='r-empty r-vana';box.querySelector('.r-body').prepend(n);}n.textContent='Ühendus katkes. Hinded on kell '+okAt+' seisuga.';return;}
   if(my===seq&&box)box.querySelector('.r-body').innerHTML='<p class="r-empty">Hindeid ei saanud laadida. Proovi hiljem uuesti.</p>';}
 }
 // same rhythm as the dashboard: load when Statistika is opened, then once a minute while it is open
 setInterval(()=>{
  if(!box)box=mount();if(!box)return;
  const vis=!!box.offsetParent&&!document.hidden;
  if(vis&&(!shown||Date.now()-lastAt>60000))load(period());
  shown=vis;
 },1000);
})();
