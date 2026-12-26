/* Peetri Pizza 19.64 — owner 19.12: «На кухне оффлайн и онлайн кнопку уберем. Можно просто точку зелёную красную»,
 * «Включение и выключение пока оставь в настройках».
 * Header: the OFFLINE | LIVE switch (#pp172-mode) is only hidden by dot-v19640.css — it stays in the DOM, because
 * ops-v1716/1722/1741/1749/1750 read its data-state and the menu item clicks its buttons. In its place: one dot,
 * green = LIVE is connected, red = no connection (OFFLINE examples, LIVE error, LIVE silent 3 min, no internet).
 * Seaded → Köök gets a row «Päris tellimused (LIVE)» with a switch that clicks the same hidden buttons (same native read-only LIVE handler).
 * 20.63 (owner 26.12 «значок Peetri горел зелёным и красным»): the logo tile shows the state (head-v20630.css), the dot is
 * hidden but stays in the DOM: site-v1884.js places «Kodulehel KINNI» by it. Pappa's logo is red itself, so it gets a mark on its corner.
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
 row.innerHTML='<div><strong>Päris tellimused (LIVE)</strong><small>Sees = tellimused saidilt, logo päises roheline. Väljas = OFFLINE näidised.</small></div><label><input type="checkbox" id="pp1964-live"><span>Sees</span></label>';
 anchor.after(row);
 return $('pp1964-live');
}
function logo(s){
 const l=document.querySelector('.shell>header.topbar .brandgroup .pp116-logo');if(!l)return;
 if(l.dataset.net!==s){l.dataset.net=s;const t=(l.classList.contains('pp1848-logo')?'Pappa Pizza':'Peetri Pizza')+' — '+(s==='ok'?'ühendus olemas':'ühendus puudub');l.alt=t;l.title=t;}
 if(!l.classList.contains('pp1848-logo'))return;
 let m=$('pp2063-mark');if(!m){m=document.createElement('span');m.id='pp2063-mark';m.setAttribute('aria-hidden','true');l.after(m);}
 if(m.dataset.net!==s)m.dataset.net=s;
 const x=l.offsetLeft+l.offsetWidth-11+'px',y=l.offsetTop+l.offsetHeight-11+'px';
 if(m.style.left!==x)m.style.left=x;if(m.style.top!==y)m.style.top=y;
}
let busy=false;
function tick(){
 const s=net(),d=dot();logo(s);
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
window.addEventListener('resize',()=>requestAnimationFrame(tick));
window.PP1964={tick,net};
})();
