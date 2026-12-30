/* Peetri Pizza v18.90 — Halduskeskus: server state on the tile (api/system-health.php), today's hours and «Kodulehel otsas»
 * (api/site-status.php, read-only), «Tagasi müüki» only for what this kitchen switched off itself (api/site-control-v1884.php,
 * same call as Tooted; works only when the owner's «Otsas kodulehele» switch is on). No customer data. */
(function(){
 'use strict';
 const $=s=>document.querySelector(s);
 const csrf=(document.querySelector('meta[name="pp-csrf"]')||{}).content||'';
 const get=u=>fetch(u,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}}).then(r=>r.ok?r.json():null).catch(()=>null);
 const set=(el,text,cls)=>{if(!el)return;el.textContent=text;el.className=cls||'';};

 function health(){
  const els=document.querySelectorAll('[data-pp1890-health]');if(!els.length)return;
  get('api/system-health.php').then(j=>{
   let t='Server: ei saanud kontrollida',c='warn';
   if(j&&j.ok){const bad=(j.checks||[]).filter(x=>x.state==='error').length;t=bad?(bad===1?'Serveris on 1 viga':'Serveris on '+bad+' viga'):'Server korras';c=bad?'bad':'ok';}
   els.forEach(el=>set(el,t,c));
  });
 }

 function site(){
  const box=$('#pp1890-site');if(!box)return;
  Promise.all([get('api/site-status.php'),get('api/site-control-v1884.php')]).then(([s,c])=>{
   const hours=box.querySelector('[data-pp1890-hours]'),ul=box.querySelector('[data-pp1890-otsas]'),note=box.querySelector('[data-pp1890-otsas-note]');
   const closed=$('[data-pp1890-closed]');
   if(!s||!s.ok){set(hours,'Kodulehte ei saanud praegu lugeda','big');ul.innerHTML='';return;}
   const h=s.today_hours;
   set(hours,s.temporarily_closed?'Kodulehel praegu kinni':(h==='suletud'?'Täna kodulehel suletud':(h?'Täna avatud '+h:'Kodulehel avatud')),'big');
   if(closed){closed.hidden=!s.temporarily_closed;closed.textContent='Kodulehel kinni';}
   const ours=c&&c.ok?c.ours||{}:{};const canBack=!!(c&&c.ok&&c.otsas_on);
   const rows=[...(s.missing_toppings||[]).map(x=>({...x,type:'topping'})),...(s.missing_products||[]).map(x=>({...x,type:'product'}))]
    .sort((a,b)=>String(a.name).localeCompare(String(b.name),'et'));
   ul.textContent='';
   const less=Number(s.missing_nameless)||0; // 21.0.50: something is off, the site gave no name for it
   if(!rows.length&&less){const li=document.createElement('li');li.className='none';li.textContent='Midagi on otsas, aga nime sait ei saatnud';ul.append(li);if(note)note.hidden=true;return;}
   if(!rows.length){const li=document.createElement('li');li.className='none';li.textContent='Kõik on kodulehel saadaval';ul.append(li);if(note)note.hidden=true;return;}
   let any=false;
   for(const r of rows){
    const li=document.createElement('li');const nm=document.createElement('span');nm.textContent=r.name;li.append(nm);
    const mine=((r.type==='topping'?ours.toppings:ours.products)||[]).includes(r.id);
    if(canBack&&mine){
     any=true;const b=document.createElement('button');b.type='button';b.textContent='Tagasi müüki';
     b.addEventListener('click',()=>{b.disabled=true;b.textContent='Saadan…';
      fetch('api/site-control-v1884.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,Accept:'application/json'},
       body:JSON.stringify({action:'otsas',type:r.type,id:r.id,missing:false})}).then(x=>x.json().catch(()=>null)).then(j=>{
        if(j&&j.ok){li.remove();if(!ul.children.length)site();}
        else{b.disabled=false;b.textContent='Ei õnnestunud, proovi uuesti';}
       }).catch(()=>{b.disabled=false;b.textContent='Ei õnnestunud, proovi uuesti';});
     });
     li.append(b);
    }
    ul.append(li);
   }
   if(note)note.hidden=!rows.length||any&&rows.every(r=>((r.type==='topping'?ours.toppings:ours.products)||[]).includes(r.id));
  });
 }

 function go(){health();site();}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();
})();
