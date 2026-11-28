/* Peetri Pizza 18.16 — dough page: "Sama mis eelmine" fills the amounts of the last order before today. It only presses the page's own +/− buttons; saving stays manual, nothing goes to the supplier. */
(function(){
 'use strict';
 if(window.PP1916D)return;window.PP1916D=1;
 let last=null;
 const today=()=>{const d=new Date();d.setHours(0,0,0,0);return d.getTime();};
 async function load(){try{const r=await fetch('api/dough.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});const d=await r.json();if(r.ok&&d&&d.ok&&Array.isArray(d.orders)){last=d.orders.filter(o=>Date.parse(o.created_at)<today()&&!/t(ü|u)hist|cancel/i.test(String(o.status||''))).sort((a,b)=>Date.parse(b.created_at)-Date.parse(a.created_at))[0]||null;button();}}catch(_){}}
 const nameOf=it=>{const nm=it.querySelector('.itemname');if(!nm)return'';return [...nm.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim();};
 function button(){
  const items=document.getElementById('items');if(!items)return;
  let b=document.getElementById('pp1916-same');
  if(!b){b=document.createElement('button');b.type='button';b.id='pp1916-same';items.parentNode.insertBefore(b,items);b.addEventListener('click',fill);}
  const ok=!!(last&&(last.items||[]).some(i=>Number(i.packages)>0));
  b.hidden=!ok;if(ok){const d=new Date(Date.parse(last.created_at));b.textContent='↺ Sama mis eelmine ('+d.getDate()+'.'+(d.getMonth()+1)+')';}
 }
 function stepOnce(name,target){
  const it=[...document.querySelectorAll('#items .item')].find(x=>nameOf(x)===name);if(!it||it.classList.contains('disabled'))return false;
  const cur=Number((it.querySelector('.qty')||{}).textContent)||0;if(cur===target)return false;
  const d=target-cur;const want=d>=5?'+5':d>0?'+1':d<=-5?'-5':'-1';
  const btn=[...it.querySelectorAll('.controls button')].find(x=>x.textContent.trim()===want&&!x.disabled);if(!btn)return false;
  btn.click();return true;
 }
 function fill(){
  if(!last)return;
  const want=new Map((last.items||[]).map(i=>[String(i.name||'').trim(),Math.min(200,Math.max(0,Number(i.packages)||0))]));
  for(const it of document.querySelectorAll('#items .item')){const n=nameOf(it);if(!want.has(n))want.set(n,0);}
  for(const [name,target] of want){let guard=0;while(guard++<120&&stepOnce(name,target));}
 }
 setTimeout(load,900);setInterval(load,120000);
})();
