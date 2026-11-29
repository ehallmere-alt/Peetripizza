/* Peetri Pizza v18.28 — owner "делаем все" (30.11.2026), screen only, nothing is sent to Peetri Pizza.
 * 5: Seaded → Heli simpler: one switch, one signal list (old "Vana:" tones hidden unless chosen), volume,
 *    "Proovi heli"; the rest folds under "Lisaks". Blocks are MOVED, never removed (other scripts find them by id).
 * 6: clearer texts in Seaded (Köök, Printer). Labels only, same inputs and same saving.
 */
(function(){
 'use strict';
 if(window.PP1828)return;
 const OLD_TONES=new Set(['double','classic','soft']);
 const TONE_TEXT={peetri:'Peetri (uus, kõige kuuldavam)',bell:'Kell',alarm:'Häire (väga vali)',beep:'Piiks-piiks'};
 function setText(el,t){if(el&&el.textContent!==t)el.textContent=t;}
 function heli(){
  const sec=document.querySelector('#settingsPage [data-pp1721="heli"]');if(!sec)return;
  const sel=document.getElementById('pp141-sound-tone');
  if(sel)for(const o of sel.options){
   if(TONE_TEXT[o.value])setText(o,TONE_TEXT[o.value]);
   const hide=OLD_TONES.has(o.value)&&sel.value!==o.value;if(o.hidden!==hide)o.hidden=hide;
  }
  const test=document.getElementById('pp141-test-sound'),btns=sec.querySelector('.pp141-sound-buttons');
  if(test&&btns&&test.parentElement!==btns){btns.append(test);}
  if(test)setText(test,'♫ Proovi heli');
  let more=sec.querySelector(':scope>details.pp1828-more');
  if(!more){more=document.createElement('details');more.className='pp1828-more';more.innerHTML='<summary>Lisaks</summary><div class="pp1828-more-body"></div>';sec.append(more);}
  const body=more.querySelector('.pp1828-more-body');
  for(const q of ['.pp145-smart-audio','.pp148-sound-studio','#pp154-alert-settings','.pp164-audio-tests','.pp141-sound-help','.pp164-sound-note']){
   const el=sec.querySelector(q);if(el&&!body.contains(el))body.append(el);
  }
 }
 function kook(){
  const m=document.getElementById('minuteSetting')?.closest('.settingsrow');
  if(m)setText(m.querySelector('small'),'Taimer uuele tellimusele, kui aega eraldi ei vali.');
  const seg=document.querySelector('#pp1763-row [data-v="bottom"]');setText(seg,'Kaardi all');
  const col=document.querySelector('#pp1763-row [data-v="col"]');setText(col,'Eraldi veerus');
 }
 function printer(){
  const sec=document.querySelector('#settingsPage .pp169-print-settings');if(!sec)return;
  setText(sec.querySelector(':scope>h3'),'Printer');
  setText(sec.querySelector(':scope>p'),'Tšekk prinditakse nupust „Prindi” kaardi all.');
  const st=document.getElementById('pp1822-station')?.closest('.settingsrow');
  if(st)setText(st.querySelector('small'),'Lülita sisse ainult arvutis, mille külge on printer ühendatud.');
  const hub=document.getElementById('pp1822-hub')?.closest('.settingsrow');
  if(hub)setText(hub.querySelector('small'),'Lülita sisse tahvlis: tahvli „Prindi” prinditakse köögi arvuti printeris.');
  const auto=document.getElementById('pp169-auto-print')?.closest('.settingsrow');
  if(auto)setText(auto.querySelector('small'),'Uus LIVE-tellimus prinditakse ise. Vaikimisi väljas.');
  const paper=document.getElementById('pp169-paper')?.closest('.settingsrow');
  if(paper)setText(paper.querySelector('small'),'Väike köögiprinter (POS-58) = 58 mm.');
 }
 let busy=false;
 function apply(){if(busy)return;busy=true;try{heli();kook();printer();}catch(_){}finally{setTimeout(()=>{busy=false},0);}}
 function start(){
  const p=document.querySelector('#settingsPage>.panel');if(!p){setTimeout(start,500);return;}
  apply();let t=0;new MutationObserver(()=>{if(busy)return;clearTimeout(t);t=setTimeout(apply,150);}).observe(p,{childList:true,subtree:true});
  document.getElementById('pp141-sound-tone')?.addEventListener('change',()=>setTimeout(apply,0));
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1828={apply};
})();
