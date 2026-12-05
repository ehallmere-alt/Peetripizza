/* Peetri Pizza v18.46 — Seaded in order (owner 04.12: «настройки организуй, все почисти, сделай все понятно», «иконки выровняй»).
 * Only adds and hides. Every old switch stays in the page and still does the work (other scripts look for them):
 *  - Printer: one choice "Kuidas see seade prindib" drives the old #pp1822-station / #pp1822-hub switches (rows hidden).
 *  - "Automaatne printimine" and "Prindi „Võta vastu” vajutamisel" can not be on together (that printed two tickets).
 *  - Süsteem: "See seade" card (remembered device + Logi välja). Toimingute kontroll (18.45) shown (an old 17.19 rule hid it).
 *  - Buttons in Seaded: leading glyphs (▶ ♫ ↻ 🧾) become the same line icons as in the menu.
 */
(function(){
 'use strict';
 if(window.PP1846S)return;
 const $=id=>document.getElementById(id);
 const SVG=p=>'<svg class="pp1846-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+p+'</svg>';
 const ICON={
  play:SVG('<path d="M7 5v14l11-7z"/>'),
  sound:SVG('<path d="M4 9h4l5-4v14l-5-4H4z"/><path d="M16.5 8.5a5 5 0 0 1 0 7"/>'),
  refresh:SVG('<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>'),
  print:SVG('<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>'),
  tablet:SVG('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/>'),
  pc:SVG('<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>'),
  send:SVG('<path d="M4 12h14M13 6l6 6-6 6"/>'),
  out:SVG('<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 16l-4-4 4-4M6 12h10"/>')
 };
 const GLYPH={'▶':'play','♫':'sound','↻':'refresh','⟳':'refresh','🧾':'print','⎙':'print'};

 /* ---------- Printer: one role choice ---------- */
 function role(){const s=$('pp1822-station'),h=$('pp1822-hub');return s&&s.checked?'station':h&&h.checked?'hub':'local';}
 function setRole(r){
  const s=$('pp1822-station'),h=$('pp1822-hub');if(!s||!h)return;
  // Click the old switches so their own handlers run (queue, polling, notices).
  if(r==='station'){if(!s.checked)s.click();if(h.checked)h.click();}
  else if(r==='hub'){if(!h.checked)h.click();if(s.checked)s.click();}
  else{if(s.checked)s.click();if(h.checked)h.click();}
  paintRole();
 }
 function paintRole(){
  const box=$('pp1846-role');if(!box)return;const r=role();
  for(const b of box.querySelectorAll('[data-role]')){const on=b.dataset.role===r;b.classList.toggle('on',on);b.setAttribute('aria-pressed',String(on));}
  const hint=$('pp1846-role-hint');
  const txt=r==='station'?'See arvuti prindib ka tahvlite tšekid. Hoia rakendus siin lahti.':r==='hub'?'„Prindi” saadab tšeki köögi arvutisse. Köögi arvutis peab olema valitud „Köögi arvuti printeriga”.':'Tšekk prinditakse selle seadme printeris.';
  if(hint&&hint.textContent!==txt)hint.textContent=txt; // 18.46.1: write only when it changes (no endless mutations)
 }
 function printerRole(){
  const sec=document.querySelector('#settingsPage .pp169-print-settings');
  if(!sec||$('pp1846-role')||!$('pp1822-station')||!$('pp1822-hub'))return;
  const row=document.createElement('div');row.className='settingsrow pp1846-role-row';
  row.innerHTML='<div><strong>Kuidas see seade prindib</strong><small id="pp1846-role-hint"></small></div>'+
   '<div class="pp1846-seg" id="pp1846-role" role="group" aria-label="Kuidas see seade prindib">'+
   '<button type="button" data-role="local">'+ICON.print+'<span>Prindib ise</span></button>'+
   '<button type="button" data-role="hub">'+ICON.send+'<span>Saadab köögi arvutisse</span></button>'+
   '<button type="button" data-role="station">'+ICON.pc+'<span>On köögi arvuti</span></button></div>';
  const first=$('pp1822-station').closest('.settingsrow');
  (first||sec.querySelector('.settingsrow'))?.before(row);
  row.addEventListener('click',e=>{const b=e.target.closest('[data-role]');if(b)setRole(b.dataset.role);});
  for(const id of ['pp1822-station','pp1822-hub'])$(id).addEventListener('change',()=>setTimeout(paintRole,0));
  paintRole();
 }
 /* ---------- Never two automatic tickets for one order ---------- */
 function exclusive(){
  const a=$('pp169-auto-print'),v=$('pp1833-accept');
  if(!a||!v||a.dataset.pp1846)return;
  a.dataset.pp1846='1';
  const note=t=>{try{window.toast?toast(t):null}catch(_){}};
  a.addEventListener('change',()=>{if(a.checked&&v.checked){v.click();note('„Võta vastu” printimine lülitati välja, et ei tuleks kahte tšekki.');}});
  v.addEventListener('change',()=>{if(v.checked&&a.checked){a.click();note('Automaatne printimine lülitati välja, et ei tuleks kahte tšekki.');}});
  // Both already on from before: keep "Võta vastu" (newer, one ticket per accepted order).
  if(a.checked&&v.checked)a.click();
  const ar=a.closest('.settingsrow'),vr=v.closest('.settingsrow');
  if(ar){const s=ar.querySelector('strong');if(s&&s.textContent.trim()==='Automaatne printimine')s.textContent='Prindi kohe, kui tellimus saabub';}
  if(ar&&vr&&vr.nextElementSibling!==ar)vr.after(ar);
 }
 /* ---------- Süsteem: this device ---------- */
 function device(){
  const panel=document.querySelector('#settingsPage>.panel');
  if(!panel||$('pp1846-device'))return;
  const remembered=document.querySelector('meta[name="pp-remembered"]')?.content==='1';
  const csrf=document.querySelector('meta[name="pp-wait-csrf"]')?.content||'';
  const place=document.querySelector('meta[name="pp-location-label"]')?.content||'';
  const sec=document.createElement('section');sec.id='pp1846-device';sec.className='pp1846-card';
  sec.innerHTML='<h3>See seade</h3>'+
   '<div class="settingsrow"><div><strong>Pitseeria</strong><small></small></div></div>'+
   '<div class="settingsrow"><div><strong>Sisselogimine</strong><small></small></div>'+
   '<form method="post" action="/peetripizza/"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf"><button type="submit" class="secondary pp1846-out">'+ICON.out+'<span>Logi välja</span></button></form></div>';
  const smalls=sec.querySelectorAll('small');
  smalls[0].textContent=place||'—';
  smalls[1].textContent=remembered?'Seade on meelde jäetud: sisse logimine püsib ka pärast taaskäivitust. „Logi välja” unustab seadme.':'Seade ei ole meelde jäetud. Järgmisel sisselogimisel jäta linnuke „Jäta see seade meelde” sisse.';
  sec.querySelector('input[name="csrf"]').value=csrf;
  panel.append(sec);
 }
 /* ---------- Menu (owner 05.12): pizzeria name at the top, no footer, clear "Logi välja" button ---------- */
 function drawer(){
  const head=document.querySelector('#drawer .drawer-header');if(!head)return;
  if(!$('pp1846-place')){
   const name=(document.querySelector('meta[name="pp-location-name"]')?.content||document.querySelector('meta[name="pp-location-label"]')?.content||'').trim();
   if(name){const d=document.createElement('div');d.id='pp1846-place';d.innerHTML='<small>Pitseeria</small><strong></strong>';d.querySelector('strong').textContent=name;const close=$('closeDrawer');close?close.before(d):head.append(d);}
  }
  const out=document.querySelector('#drawer .logout-form button');
  if(out&&!out.dataset.pp1846){out.dataset.pp1846='1';out.classList.add('pp1846-logout');out.innerHTML=ICON.out+'<span>Logi välja</span>';}
 }
 /* ---------- Same icons on Seaded buttons ---------- */
 function icons(root){
  for(const b of (root||document).querySelectorAll('#settingsPage button, #settingsPage a.secondary')){
   if(b.closest('#pp1721-tabs'))continue;
   // 18.46.1: ui-v1828.js keeps writing «♫ Proovi heli» into this button; swapping the glyph made the two scripts
   // rewrite it 3× a second (owner: «звук прыгает, кнопка не нажимается»). Leave text that another script owns alone.
   if(b.id==='pp141-test-sound'||(Number(b.dataset.pp1846Ic||0)>=2))continue;
   const n=b.firstChild;if(!n||n.nodeType!==3)continue;
   const t=n.nodeValue.replace(/^\s+/,'');const ch=[...t][0];const k=GLYPH[ch];if(!k)continue;
   n.nodeValue=t.slice(ch.length).replace(/^\s+/,'');
   b.insertAdjacentHTML('afterbegin',ICON[k]);b.classList.add('pp1846-has-ic');b.dataset.pp1846Ic=String(Number(b.dataset.pp1846Ic||0)+1);
  }
 }
 let busy=false,timer=0;
 function apply(){if(busy)return;busy=true;try{drawer();printerRole();exclusive();device();icons();paintRole();}catch(_){}finally{setTimeout(()=>{busy=false},0);}}
 function start(){
  const page=$('settingsPage');if(!page){setTimeout(start,500);return;}
  apply();setTimeout(apply,1500);
  new MutationObserver(()=>{if(busy)return;clearTimeout(timer);timer=setTimeout(apply,200);}).observe(page,{childList:true,subtree:true,characterData:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
 window.PP1846S={apply,role,setRole};
})();
