/* Peetri Pizza v21.0.92 (303): Suur ekraan → Kaart. os-live-v1894.js puts the fresh page into <main> every 20 s; here the orders of every dot are
   compared with the page before, and a dot with a new order is lit for 30 s. Nothing is asked from the server and nothing is kept. */
(()=>{'use strict';
const main=document.querySelector('main');if(!main||!main.querySelector('[data-kaart92]'))return;
const LIT=30000,was=new Map(),until=new Map();let words='';
const read=first=>{
  const now=Date.now(),fresh=[];
  main.querySelectorAll('.kp92').forEach(g=>{const id=g.dataset.id,n=+g.dataset.n,o=was.get(id);if(!first&&o!==undefined&&n>o){until.set(id,now+LIT);fresh.push(g.dataset.nm);}was.set(id,n);});
  if(fresh.length)words='Uus tellimus: '+fresh.slice(0,3).join(', ')+(fresh.length>3?' ja veel '+(fresh.length-3):'');
  show();
};
const show=()=>{
  const now=Date.now();let on=false;
  main.querySelectorAll('.kp92').forEach(g=>{const lit=(until.get(g.dataset.id)||0)>now;on=on||lit;g.classList.toggle('uus92',lit);});
  const p=main.querySelector('[data-uus92]'),t=on?words:'';if(p&&p.textContent!==t)p.textContent=t;
};
read(true);
new MutationObserver(l=>{if(l.some(m=>m.target===main))read(false);}).observe(main,{childList:true});
setInterval(show,2000);
})();
