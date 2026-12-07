/* Peetri Pizza v18.61 — Statistika: «Klientide hinded» (owner 08.12: «добавь отзывы и оценки в статистику», «в каждую пиццерию»).
   One block inside the Statistika dashboard (#pp1800-dashboard; anything put next to it in the panel is hidden by older CSS).
   Follows the dashboard's period buttons (Täna / Eile / 7 päeva / Kuu). Only this pizzeria (server session).
   Data: api/ratings-v1861.php (stars and review words from peetripizza.ee, kept since 18.61). No names or phones. No animation. */
(()=>{'use strict';
 if(window.PP1861Ratings)return;window.PP1861Ratings=true;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const num=v=>v===null||v===undefined?'—':Number(v).toLocaleString('et-EE',{minimumFractionDigits:1,maximumFractionDigits:1});
 const label={today:'täna',yesterday:'eile','7d':'viimase 7 päeva',month:'selle kuu'};
 let box=null,seq=0,lastAt=0,shown=false;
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
 function render(j,p){
  const body=box.querySelector('.r-body');const s=j.stars;
  if(!s){body.innerHTML='<p class="r-empty">'+esc(label[p]?('Hindeid '+label[p]+' pole.'):'Hindeid pole.')+' Hinded tulevad peetripizza.ee lehelt, kui klient annab tärnid'+(j.since?'':' (kogume alates versioonist 18.61)')+'.</p>';return;}
  const mx=Math.max(1,...[1,2,3,4,5].map(k=>s.dist[k]||0));
  const cell=(t,v)=>'<div><small>'+t+'</small><b>'+esc(num(v))+'</b></div>';
  let h='<div class="r-top"><div class="r-big"><b>'+esc(num(s.avg))+'</b>'+stars(s.avg)+'<small>'+s.n+' '+(s.n===1?'hinnang':'hinnangut')+'</small></div>'+
   '<div class="r-three">'+cell('Maitse',s.taste)+cell('Teenindus',s.service)+cell('Tellimine',s.process)+'</div>'+
   '<ul class="r-dist">'+[5,4,3,2,1].map(k=>'<li><span>'+k+' ★</span><i><em data-w="'+Math.round((s.dist[k]||0)*100/mx)+'"></em></i><b>'+(s.dist[k]||0)+'</b></li>').join('')+'</ul></div>';
  const rv=Array.isArray(j.reviews)?j.reviews:[];
  if(rv.length){
   h+='<h5>Viimased hinnangud</h5><ul class="r-list">'+rv.map(r=>{
    const d=String(r.d||'').split('-');const when=d.length===3?d[2]+'.'+d[1]:'';
    const t=r.at?new Intl.DateTimeFormat('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit'}).format(new Date(r.at)):'';
    const parts=[['Maitse',r.t],['Teenindus',r.s],['Tellimine',r.p]].filter(x=>x[1]!=null).map(x=>x[0]+' '+num(x[1])).join(', ');
    return '<li><div class="r-h">'+stars(r.avg)+'<b>'+esc(num(r.avg))+'</b><span>'+esc(when+(t?' '+t:''))+(r.n?' · #'+esc(r.n):'')+'</span></div>'+
     (r.c?'<p class="r-c">„'+esc(r.c)+'”</p>':'')+'<small>'+esc(parts)+'</small></li>';}).join('')+'</ul>';
  }
  body.innerHTML=h;
  body.querySelectorAll('em[data-w]').forEach(e=>{e.style.width=e.dataset.w+'%';});
 }
 async function load(p){
  box=box||mount();if(!box)return;p=p||period();const my=++seq;lastAt=Date.now();
  try{const r=await fetch('api/ratings-v1861.php?period='+encodeURIComponent(p),{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   const j=await r.json().catch(()=>null);if(my!==seq)return;if(!r.ok||!j||!j.ok)throw Error('ratings');render(j,p);}
  catch(_){if(my===seq&&box)box.querySelector('.r-body').innerHTML='<p class="r-empty">Hindeid ei saanud laadida. Proovi hiljem uuesti.</p>';}
 }
 // same rhythm as the dashboard: load when Statistika is opened, then once a minute while it is open
 setInterval(()=>{
  if(!box)box=mount();if(!box)return;
  const vis=!!box.offsetParent&&!document.hidden;
  if(vis&&(!shown||Date.now()-lastAt>60000))load(period());
  shown=vis;
 },1000);
})();
