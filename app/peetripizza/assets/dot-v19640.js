/* Peetri Pizza 19.64 — owner 19.12: «На кухне оффлайн и онлайн кнопку уберем. Можно просто точку зелёную красную»,
 * «Включение и выключение пока оставь в настройках».
 * Header: the OFFLINE | LIVE switch (#pp172-mode) is only hidden by dot-v19640.css — it stays in the DOM, because
 * ops-v1716/1722/1741/1749/1750 read its data-state and the menu item clicks its buttons. In its place: one dot,
 * green = LIVE is connected, red = no connection (OFFLINE examples, LIVE error, LIVE silent 3 min, no internet).
 * Seaded → Köök gets a row «Päris tellimused (LIVE)» with a switch that clicks the same hidden buttons (same native read-only LIVE handler).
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
 row.innerHTML='<div><strong>Päris tellimused (LIVE)</strong><small>Sees = tellimused kodulehelt, punkt päises roheline. Väljas = OFFLINE näidised.</small></div><label><input type="checkbox" id="pp1964-live"><span>Sees</span></label>';
 anchor.after(row);
 return $('pp1964-live');
}
let busy=false;
function tick(){
 const s=net(),d=dot();
 if(d&&d.dataset.net!==s){d.dataset.net=s;const t=s==='ok'?'Ühendus olemas':'Ühendus puudub';d.title=t;d.setAttribute('aria-label',t);}
 const i=sw();
 if(i&&!busy&&i.checked!==isLive())i.checked=isLive();
}
// own listener on window capture (live-status-v155 stops clicks on document)
window.addEventListener('change',e=>{
 if(!(e.target instanceof Element)||e.target.id!=='pp1964-live')return;
 const want=e.target.checked?'live':'demo';
 if((want==='live')===isLive())return;
 busy=true;
 document.querySelector('#pp172-mode button[data-mode="'+want+'"]')?.click();
 setTimeout(()=>{busy=false;tick();},700);
},true);
new MutationObserver(tick).observe(document.body,{attributes:true,attributeFilter:['class']});
for(const ev of['pp150:live-synced','pp150:live-failed','pp150:live-stopped','online','offline'])window.addEventListener(ev,()=>setTimeout(tick,0));
const go=()=>{tick();setInterval(tick,1000);};
document.readyState==='loading'?document.addEventListener('DOMContentLoaded',go):go();
window.PP1964={tick,net};
})();
