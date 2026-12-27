/* Peetri Pizza 19.64 — owner 19.12: «На кухне оффлайн и онлайн кнопку уберем. Можно просто точку зелёную красную»,
 * «Включение и выключение пока оставь в настройках».
 * Header: the OFFLINE | LIVE switch (#pp172-mode) is only hidden by dot-v19640.css — it stays in the DOM, because
 * ops-v1716/1722/1741/1749/1750 read its data-state and the menu item clicks its buttons. In its place: one dot,
 * green = LIVE is connected, red = no connection (OFFLINE examples, LIVE error, LIVE silent 3 min, no internet).
 * Seaded → Köök gets a row «Päris tellimused (LIVE)» with a switch that clicks the same hidden buttons (same native read-only LIVE handler).
 * 20.70.2 (owner 26.12 «Давай точку на лого»): the dot is a mark on the corner of the logo (#pp2063-mark, head-v20630.css), Peetri and
 * Pappa alike. #pp1964-dot is hidden but stays in the DOM: site-v1884.js places «Kodulehel KINNI» by it.
 * 21.0.6 (owner 27.12 «Там где у нас значок онлайн на кухне сделай кликабельным», «Нажатие включает и выключает»): on Tellimused a tap on the
 * logo with the dot is the same LIVE switch as in Seaded. On is instant, off asks once (without LIVE the kitchen sees no new orders).
 * On the other pages the logo still leads to Tellimused (ui-v1912). LIVE off = grey dot, LIVE on without connection = red.
 * Display only: no requests, no polling of its own, writes only when a value changes, no animation. */
(()=>{'use strict';
const $=id=>document.getElementById(id);
function net(){
 const m=$('pp172-mode');
 if(!navigator.onLine||!m)return'bad';
 if((m.dataset.state||'demo')!=='live')return'bad';
 return m.dataset.pp1722==='bad'?'bad':'ok';
}
const isLive=()=>document.body.classList.contains('live-active');
function dot(){
 const right=document.querySelector('.topbar .top-right');if(!right)return null;
 let d=$('pp1964-dot');
 if(!d){d=document.createElement('span');d.id='pp1964-dot';d.className='pp1964-dot';d.setAttribute('role','status');}
 const clock=$('pp1722-clock')||$('clock');
 if(d.parentElement!==right||(clock&&clock.parentElement===right&&d.nextElementSibling!==clock))clock&&clock.parentElement===right?right.insertBefore(d,clock):right.append(d);
 return d;
}
function sw(){
 let i=$('pp1964-live');if(i)return i;
 const wl=$('pp174-wakelock'),anchor=wl&&wl.closest('.pp163-setting-row');if(!anchor)return null;
 const row=document.createElement('div');row.id='pp1964-row';row.className='pp163-setting-row pp174-setting-row pp1964-row';
 row.innerHTML='<div><strong>Päris tellimused (LIVE)</strong><small>Sees = tellimused kodulehelt, täpp logol roheline. Väljas = OFFLINE näidised, täpp hall. Sama teeb vajutus logole.</small></div><label><input type="checkbox" id="pp1964-live"><span>Sees</span></label>';
 anchor.after(row);
 return $('pp1964-live');
}
const look=()=>isLive()?net():'off',WORD={ok:'ühendus olemas',bad:'ühendus puudub',off:'päris tellimused on välja lülitatud'};
function logo(s){
 const l=document.querySelector('.shell>header.topbar .brandgroup .pp116-logo');if(!l)return;
 if(l.dataset.net!==s){l.dataset.net=s;const t=(l.classList.contains('pp1848-logo')?'Pappa Pizza':'Peetri Pizza')+' — '+WORD[s];l.alt=t;l.title=t;l.setAttribute('role','button');l.tabIndex=0;l.setAttribute('aria-pressed',String(s!=='off'));}
 let m=$('pp2063-mark');if(!m){m=document.createElement('span');m.id='pp2063-mark';m.setAttribute('aria-hidden','true');l.after(m);}
 if(m.dataset.net!==s)m.dataset.net=s;
 const x=l.offsetLeft+l.offsetWidth-11+'px',y=l.offsetTop+l.offsetHeight-11+'px';
 if(m.style.left!==x)m.style.left=x;if(m.style.top!==y)m.style.top=y;
}
let busy=false;
function tick(){
 const s=net(),d=dot();logo(look());
 if(d&&d.dataset.net!==s){d.dataset.net=s;const t=s==='ok'?'Ühendus olemas':'Ühendus puudub';d.title=t;d.setAttribute('aria-label',t);}
 const i=sw();
 if(i&&!busy&&i.checked!==isLive())i.checked=isLive();
}
function set(on){
 if(on===isLive()||busy)return;
 busy=true;
 document.querySelector('#pp172-mode button[data-mode="'+(on?'live':'demo')+'"]')?.click();
 setTimeout(()=>{busy=false;tick();},700);
}
let ask=null;
function close(){if(ask)ask.hidden=true;}
function question(){
 if(!ask){
  ask=document.createElement('div');ask.id='pp210600-off';ask.className='pp174-confirm';ask.hidden=true;
  ask.innerHTML='<div class="pp174-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="pp210600-t"><h3 id="pp210600-t">Lülitan päris tellimused välja?</h3><p>Uusi tellimusi siis tahvlile ei tule.</p><div class="pp174-confirm-actions"><button type="button" class="secondary" data-pp210600="no">Jäta sisse</button><button type="button" data-pp210600="off">Lülita välja</button></div></div>';
  document.body.append(ask);
 }
 ask.hidden=false;ask.querySelector('[data-pp210600=no]').focus();
}
function press(){
 if(busy)return;
 if(isLive()){question();return;}
 set(true);try{typeof toast==='function'&&toast('Päris tellimused on sees');}catch(_){}
}
// the dot hangs over the corner of the logo, so the tap zone is a little larger than the picture
function hit(e){
 const l=document.querySelector('.shell>header.topbar .brandgroup .pp116-logo');if(!l||!(e.target instanceof Element))return false;
 if(e.target===l)return true;
 if(!e.target.closest('.shell>header.topbar')||e.target.closest('button,a,input,select'))return false;
 const r=l.getBoundingClientRect();
 return r.width>0&&e.clientX>=r.left&&e.clientX<=r.right+8&&e.clientY>=r.top&&e.clientY<=r.bottom+10;
}
// own listeners on window capture (live-status-v155 stops clicks on document)
window.addEventListener('click',e=>{
 const b=e.target instanceof Element&&e.target.closest('#pp210600-off');
 if(b){const a=e.target.closest('[data-pp210600]');if(a||e.target===b){close();if(a&&a.dataset.pp210600==='off')set(false);}return;}
 // e.pp1912: this tap has just brought the cook back to Tellimused from another page
 if(!e.pp1912&&document.body.classList.contains('pp-orders-view')&&hit(e))press();
},true);
window.addEventListener('keydown',e=>{
 if(e.key==='Escape'){close();return;}
 if((e.key==='Enter'||e.key===' ')&&e.target instanceof Element&&e.target.matches('header.topbar .pp116-logo')){e.preventDefault();e.target.click();}
});
window.addEventListener('change',e=>{
 if(!(e.target instanceof Element)||e.target.id!=='pp1964-live')return;
 set(e.target.checked);
},true);
new MutationObserver(tick).observe(document.body,{attributes:true,attributeFilter:['class']});
for(const ev of['pp150:live-synced','pp150:live-failed','pp150:live-stopped','online','offline'])window.addEventListener(ev,()=>setTimeout(tick,0));
const go=()=>{tick();setInterval(tick,1000);};
document.readyState==='loading'?document.addEventListener('DOMContentLoaded',go):go();
window.addEventListener('resize',()=>requestAnimationFrame(tick));
window.PP1964={tick,net};
})();
