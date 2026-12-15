
(()=>{
'use strict';

function init(){
 const page=document.getElementById('statisticsPage');
 const panel=page?.querySelector('.panel');
 if(!panel || document.getElementById('pp1800-dashboard'))return;

 const root=document.createElement('section');
 root.id='pp1800-dashboard';
 root.setAttribute('aria-label','Serveri statistika');

 root.innerHTML=`
  <div class="sp-hero">
   <div>
    <span class="sp-eyebrow">PEETRI PIZZA · ANALYTICS</span>
    <h3>Statistika ülevaade</h3>
    <p>Valitud pizzeria kogutud andmed</p>
   </div>
   <div class="sp-periods" role="group" aria-label="Periood">
    <button type="button" data-period="today" aria-pressed="true">Täna</button>
    <button type="button" data-period="yesterday" aria-pressed="false">Eile</button>
    <button type="button" data-period="month" aria-pressed="false">See kuu</button>
    <button type="button" data-period="lastmonth" aria-pressed="false">Eelmine kuu</button>
   </div>
  </div>
  <div class="sp-kpis">
   <article class="sp-kpi"><small>Tellimusi</small><strong id="sp-orders">—</strong></article>
   <article class="sp-kpi"><small>Pitsasid</small><strong id="sp-pizzas">—</strong></article>
   <article class="sp-kpi"><small>Käive*</small><strong id="sp-revenue">—</strong></article>
   <article class="sp-kpi"><small>Keskmine ost*</small><strong id="sp-average">—</strong></article>
  </div>
  <div class="sp-grid">
   <section class="sp-panel">
    <h4 id="sp-chart-title">Tellimused tundide järgi</h4>
    <div id="sp-chart" class="sp-bars" role="img" aria-label="Tellimuste graafik"></div>
    <p id="sp-peak" class="sp-peak"></p>
   </section>
   <section class="sp-panel">
    <h4>Populaarsemad pitsad</h4>
    <div id="sp-rank" class="sp-rank"></div>
   </section>
  </div>
  <p id="sp-state" class="sp-message" role="status" aria-live="polite"></p>
  <p class="sp-note">* Käive ja keskmine ost põhinevad ainult tellimustel, mille summad on salvestatud. Varasemad andmed võivad olla puudulikud.</p>
 `;

 panel.prepend(root);

 const $=id=>root.querySelector('#'+id);
 const euro=c=>(Number(c)/100).toLocaleString(
  'et-EE',{style:'currency',currency:'EUR'}
 );
 const integer=v=>Math.max(0,Math.floor(Number(v)||0));
 const number=v=>integer(v).toLocaleString('et-EE');

 let revision=0;
 let controller=null;

 // v19.5 (owner 15.12): the value sits on top of each bar (hours), the busiest bar is darker, empty bars are a thin line.
 function bars(values,labels,opts){
  const box=$('sp-chart');
  box.replaceChildren();
  box.className='sp-bars '+(opts&&opts.kind==='days'?'sp-days':'sp-hours');
  const max=Math.max(1,...values);
  const top=Math.max(...values);
  values.forEach((raw,index)=>{
   const v=integer(raw);
   const item=document.createElement('div');
   item.className='sp-bar'+(v&&v===top?' sp-top':'')+(v?'':' sp-zero');
   item.title=(opts&&opts.titles?opts.titles[index]:labels[index])+' · '+v+' tellimust';

   const val=document.createElement('u');
   val.textContent=v?String(v):'';

   const bar=document.createElement('i');
   bar.style.height=(v?Math.max(6,Math.round(v/max*150)):2)+'px';

   const label=document.createElement('b');
   label.textContent=labels[index];

   item.append(val,bar,label);
   box.append(item);
  });
  box.setAttribute('aria-label',
    'Tellimusi kokku '+number(values.reduce((a,b)=>a+integer(b),0))
  );
 }

 function ranking(data){
  const box=$('sp-rank');
  box.replaceChildren();
  const entries=Object.entries(
   data && typeof data==='object' ? data : {}
  ).filter(([name,value])=>name && integer(value)>0)
   .sort((a,b)=>integer(b[1])-integer(a[1])).slice(0,6);

  if(!entries.length){
   box.textContent='Pitsade andmed puuduvad.';
   return;
  }

  const max=integer(entries[0][1])||1;
  entries.forEach(([name,value])=>{
   const row=document.createElement('div');
   row.className='sp-rank-item';

   const title=document.createElement('span');
   title.textContent=name;

   const count=document.createElement('strong');
   count.textContent=number(value)+'×';

   const track=document.createElement('div');
   track.className='sp-track';

   const fill=document.createElement('i');
   fill.style.width=(integer(value)/max*100)+'%';
   track.append(fill);
   row.append(title,count,track);
   box.append(row);
  });
 }

 async function load(period){
  const seq=++revision;
  if(controller)controller.abort();
  controller=new AbortController();

  $('sp-state').textContent='Laadin andmeid…';

  try{
   const response=await fetch(
    'api/kitchen-analytics.php?period='+encodeURIComponent(period),
    {
     method:'GET',
     credentials:'same-origin',
     cache:'no-store',
     signal:controller.signal,
     headers:{Accept:'application/json'}
    }
   );

   if(!response.ok)throw Error('HTTP '+response.status);
   const data=await response.json();
   if(!data || data.ok!==true || !data.report){
    throw Error('Andmed pole saadaval');
   }
   if(seq!==revision)return;

   const r=data.report;
   $('sp-orders').textContent=number(r.orders);
   $('sp-pizzas').textContent=number(r.pizzas);

   const moneyOrders=integer(r.amount_orders);
   $('sp-revenue').textContent=moneyOrders?euro(r.amount_cents):'—';
   $('sp-average').textContent=moneyOrders && r.avg_check_cents!=null
    ?euro(r.avg_check_cents):'—';

   const peak=$('sp-peak');peak.textContent='';
   if(period==='today' || period==='yesterday'){
    // v19.5 owner 15.12: «пиццерия работает в среднем с 9 до 23» — only 9:00–23:00, wider only if orders came outside
    const hours=Array.isArray(r.hours)?r.hours:[];
    const all=Array.from({length:24},(_,i)=>integer(hours[i]));
    let a=9,b=22;
    all.forEach((v,i)=>{if(v){a=Math.min(a,i);b=Math.max(b,i);}});
    const idx=Array.from({length:b-a+1},(_,i)=>a+i);
    $('sp-chart-title').textContent='Tellimused tundide järgi';
    bars(idx.map(i=>all[i]),idx.map(i=>String(i)),{kind:'hours',titles:idx.map(i=>i+':00–'+(i+1)+':00')});
    const best=idx.reduce((m,i)=>all[i]>all[m]?i:m,idx[0]);
    if(all[best])peak.textContent='Kõige kiirem tund: '+best+':00–'+(best+1)+':00 · '+all[best]+' '+(all[best]===1?'tellimus':'tellimust');
   }else{
    // v19.5: every day of the month on its own bar (days without orders stay as a thin line), labels 1, 5, 10…
    const days=r.days && typeof r.days==='object'?r.days:{};
    const from=String(data.from||''),to=String(data.to||'');
    const list=[];
    if(/^\d{4}-\d\d-\d\d$/.test(from)&&/^\d{4}-\d\d-\d\d$/.test(to)){
     for(let d=new Date(from+'T12:00:00Z');d.toISOString().slice(0,10)<=to&&list.length<62;d.setUTCDate(d.getUTCDate()+1))list.push(d.toISOString().slice(0,10));
    }else list.push(...Object.keys(days).sort());

    $('sp-chart-title').textContent='Tellimused päevade järgi';
    if(list.length&&Object.keys(days).length){
     const vals=list.map(k=>integer(days[k]?.n));
     const dn=k=>Number(k.slice(8));
     bars(vals,list.map(k=>{const n=dn(k);return n===1||n%5===0?String(n):'';}),
      {kind:'days',titles:list.map(k=>dn(k)+'.'+Number(k.slice(5,7)))});
     const bi=vals.reduce((m,v,i)=>v>vals[m]?i:m,0);
     const MON=['jaan','veebr','märts','apr','mai','juuni','juuli','aug','sept','okt','nov','dets'];
     if(vals[bi])peak.textContent='Parim päev: '+dn(list[bi])+'. '+MON[Number(list[bi].slice(5,7))-1]+' · '+vals[bi]+' '+(vals[bi]===1?'tellimus':'tellimust');
    }else{
     $('sp-chart').replaceChildren();
     $('sp-chart').textContent='Andmed puuduvad.';
    }
   }

   ranking(r.top);
   $('sp-state').textContent=
    'Serveri andmed · '+number(r.orders)+' tellimust valitud perioodil';

  }catch(e){
   if(seq!==revision || e.name==='AbortError')return;
   for(const id of ['sp-orders','sp-pizzas','sp-revenue','sp-average']){
    $(id).textContent='—';
   }
   $('sp-chart').replaceChildren();
   $('sp-rank').replaceChildren();
   $('sp-state').textContent=
    'Serveri statistika pole saadaval ('+e.message+'). Alumine kohalik ülevaade jääb alles.';
  }
 }

 root.querySelectorAll('[data-period]').forEach(button=>{
  button.addEventListener('click',()=>{
   root.querySelectorAll('[data-period]').forEach(b=>{
    b.setAttribute('aria-pressed',
      String(b===button)
    );
   });
   load(button.dataset.period);
  });
 });

 load('today');
 // 18.46.1 owner: «когда открываешь статистику цифры за день 0» — the report was loaded only once, when the dashboard
 // opened (often in the morning, before any order). Reload the chosen period every time the page is opened, and
 // once a minute while it stays open.
 let shown=false,lastAt=Date.now();
 const current=()=>root.querySelector('[data-period][aria-pressed="true"]')?.dataset.period||'today';
 setInterval(()=>{
  const vis=!!root.offsetParent&&!document.hidden;
  if(vis&&(!shown||Date.now()-lastAt>60000)){lastAt=Date.now();load(current());}
  shown=vis;
 },1000);
}

if(document.readyState==='loading'){
 document.addEventListener('DOMContentLoaded',init,{once:true});
}else{
 init();
}
})();
