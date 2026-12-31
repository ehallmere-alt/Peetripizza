/* Peetri Pizza v18.30.0 — login (owner 30.11): pizzeria list folds away, greeting instead of the feature list.
 * Only the look: the same radio inputs are posted, nothing else changes. */
(function(){
 'use strict';
 // Greeting by the time of day (left side / phone header)
 const g=document.getElementById('pl1828-hello');
 if(g){let h=new Date().getHours();try{h=Number(new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',hour12:false}).format(new Date()))%24}catch(_){} /* 21.0.57 */g.textContent=h<5?'Head ööd!':h<11?'Tere hommikust!':h<17?'Tere päevast!':'Tere õhtust!';}
 // Estonian months are lower case: "29. november"
 const d=document.getElementById('pl-date');
 if(d){const fix=()=>{const t=d.textContent,n=t.replace(/(\d+\.\s)([A-ZÕÄÖÜ])/u,(m,a,b)=>a+b.toLowerCase());if(n!==t)d.textContent=n;};fix();new MutationObserver(fix).observe(d,{childList:true,characterData:true,subtree:true});}

 const list=document.getElementById('pl-places');if(!list)return;
 const field=list.closest('.pl-field')||list.parentElement;
 const radios=()=>[...list.querySelectorAll('input[name="pizzeria_id"]')];
 const btn=document.createElement('button');btn.type='button';btn.id='pl1828-pick';btn.className='pl1828-pick';btn.setAttribute('aria-controls','pl-places');
 list.before(btn);
 const search=document.getElementById('pl-search');
 function chosen(){return radios().find(r=>r.checked)||null;}
 function paint(){
  const r=chosen();const open=field.classList.contains('pl1828-open');
  btn.setAttribute('aria-expanded',String(open));
  btn.replaceChildren();
  const box=document.createElement('span');box.className='pl1828-pick-main';
  if(r){
   const lab=r.closest('.pl-place');
   const icon=lab.querySelector('.pl-place-icon')?.cloneNode(true);
   const name=lab.querySelector('.pl-place-name')?.cloneNode(true);
   if(icon)box.append(icon);if(name){name.querySelectorAll('.pl-place-last').forEach(x=>x.remove());box.append(name);}
  }else{box.textContent='Vali töökoht';}
  const act=document.createElement('span');act.className='pl1828-pick-act';act.textContent=open?'Sulge ▴':(r?'Muuda ▾':'Ava ▾');
  btn.append(box,act);
 }
 function setOpen(on,go){field.classList.toggle('pl1828-open',on);field.classList.toggle('pl1828-closed',!on);paint();
  if(on&&go){const r=chosen();(r?r.closest('.pl-place'):list).scrollIntoView({block:'nearest'});}}
 btn.addEventListener('click',()=>setOpen(!field.classList.contains('pl1828-open'),true));
 list.addEventListener('change',e=>{if(e.target&&e.target.name==='pizzeria_id'){setOpen(false);setTimeout(()=>document.getElementById('password')?.focus(),0);}});
 if(search)search.addEventListener('input',()=>{if(!field.classList.contains('pl1828-open'))setOpen(true);});
 // Start folded when something is already chosen (last used / error answer), open when nothing is.
 setTimeout(()=>setOpen(!chosen()),0);
 setOpen(!chosen());
})();
