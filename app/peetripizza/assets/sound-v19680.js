/* Peetri Pizza v19.68 — kitchen sounds calmer (owner 19.12: «коллеги сказали раздражает»).
 * Sound engine itself: sound-v141.js (soft default tone, no squashing compressor, own sound per event).
 * This layer only adds pack item 5: a short quiet click when Võta vastu / Valmis / Üle antud / Alusta is pressed,
 * so the cook hears the tap went through. Switch in Seaded → Heli («Klõps nupu vajutamisel»), on by default.
 * Listens on window in capture (live-status-v155 stops propagation on document). Never blocks or changes the click.
 */
(function(){
 'use strict';
 if(window.PP19680S)return;
 const KEY='pp19680-tap';
 const on=()=>{try{const v=JSON.parse(localStorage.getItem(KEY));return v===null?true:!!v}catch(_){return true}};
 const RX=/^(võta vastu|valmis|üle antud|alusta)/i;
 window.addEventListener('click',e=>{
  try{
   if(!on())return;
   const b=e.target&&e.target.closest&&e.target.closest('button');
   if(!b||b.disabled||!b.closest('#ordersPage,#pp1711-pickup,.pp1857-box,dialog'))return;
   const t=(b.textContent||'').replace(/[^\p{L}\s]/gu,' ').replace(/\s+/g,' ').trim();
   if(RX.test(t))window.PPSound?.play?.('tap');
  }catch(_){}
 },true);
 function addRow(){
  if(document.getElementById('pp19680-tap'))return;
  const box=document.querySelector('#settingsPage .pp145-smart-audio');if(!box)return;
  const lab=document.createElement('label');lab.className='pp145-check';
  const inp=document.createElement('input');inp.type='checkbox';inp.id='pp19680-tap';inp.checked=on();
  inp.addEventListener('change',()=>{try{localStorage.setItem(KEY,JSON.stringify(inp.checked))}catch(_){}if(inp.checked)window.PPSound?.preview?.('tap');});
  lab.append(inp,' Klõps nupu vajutamisel');
  const rep=document.getElementById('pp145-repeat-enabled')?.closest('label');
  if(rep&&rep.parentNode===box)rep.after(lab);else box.prepend(lab);
  try{window.PP1889S?.apply?.()}catch(_){}
 }
 function start(){addRow();if(!document.getElementById('pp19680-tap'))setTimeout(start,800);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP19680S={on};
})();
