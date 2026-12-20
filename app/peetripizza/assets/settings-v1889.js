/* Peetri Pizza v18.89 — Seaded in order (owner 14.12: «настройки тоже организуй, тумблеры и текст выровняй, звук там спрятан в Lisaks»).
 * Screen only. Same inputs, same ids, same saving: nothing is removed, the old handlers still do the work.
 *  - Heli: the "Lisaks" fold (ui-v1828) stays in the page but is always open, its title is a plain heading «Muud helid».
 *  - The extra sound checkboxes become switch rows: title + one short line left, switch right.
 */
(function(){
 'use strict';
 if(window.PP1889S)return;
 const ROWS={
  'pp145-urgent-enabled':['Kiire tellimuse heli','Eraldi signaal, kui tellimus muutub kiireks.'],
  'pp145-repeat-enabled':['Korda heli','1 ja 2 min pärast, iga kord vaiksemalt.'], // 19.68: was every 30 s
  'pp19680-tap':['Klõps nupu vajutamisel','Vaikne heli: Võta vastu, Valmis, Üle antud.'], // 19.68
  'pp154-offline-alert':['Ühenduse katkemise heli','Üks kord, kui internet või LIVE kaob.']
 };
 function row(id,t){
  const inp=document.getElementById(id),lab=inp&&inp.closest('label');if(!lab)return;
  if(lab.classList.contains('pp1889-row'))return;
  lab.classList.add('pp1889-row');
  for(const n of [...lab.childNodes])if(n!==inp)n.remove();
  const txt=document.createElement('span');txt.className='pp1889-txt';
  txt.innerHTML='<strong></strong><small></small>';
  txt.firstChild.textContent=t[0];txt.lastChild.textContent=t[1];
  lab.insertBefore(txt,inp);
  inp.classList.add('pp1889-switch');
 }
 let busy=false;
 function apply(){
  if(busy)return;busy=true;
  try{
   const more=document.querySelector('#settingsPage details.pp1828-more');
   if(more){
    if(!more.open)more.open=true;
    const s=more.querySelector(':scope>summary');if(s&&s.textContent!=='Muud helid')s.textContent='Muud helid';
    if(!more.dataset.pp1889){more.dataset.pp1889='1';more.addEventListener('toggle',()=>{if(!more.open)more.open=true;});
     s&&s.addEventListener('click',e=>e.preventDefault());}
   }
   for(const id in ROWS)row(id,ROWS[id]);
  }catch(_){}
  finally{setTimeout(()=>{busy=false},0);}
 }
 function start(){
  const p=document.querySelector('#settingsPage>.panel');if(!p){setTimeout(start,500);return;}
  apply();let t=0;
  new MutationObserver(()=>{if(busy)return;clearTimeout(t);t=setTimeout(apply,200);}).observe(p,{childList:true,subtree:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1889S={apply};
})();
