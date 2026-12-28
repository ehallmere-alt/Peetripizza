/* Robinsoni OS 21.0.26: the same page open on two devices (or an old tab left open).
   A form sends all of its fields, so an old page put back everything that was changed elsewhere in the meantime.
   Before such a save the page is read again: a field nobody touched here takes the newer value, what was changed here stays.
   When both changed the same field, the person is told and decides. Reads only its own page; if that fails, it saves as before. */
(()=>{
 'use strict';
 const main=document.querySelector('main');if(!main||document.body.classList.contains('locked')||!window.DOMParser)return;
 const FRESH=15000,born=new WeakMap(),start=Date.now(),passed=new WeakSet(),warned=new WeakMap();
 const el=(t,c,x)=>{const n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n;};
 /* the page refreshes itself (os-live): a form is as old as its place on the page; one kept with typed text (pp310) keeps its age */
 new MutationObserver(l=>l.forEach(m=>m.addedNodes.forEach(n=>{if(n.querySelectorAll)[...(n.matches('form')?[n]:[]),...n.querySelectorAll('form')].forEach(f=>{if(!f.pp310)born.set(f,Date.now());});}))).observe(main,{childList:true,subtree:true});
 const fields=f=>[...f.elements].filter(x=>x.name&&/^(INPUT|SELECT|TEXTAREA)$/.test(x.tagName)&&!/^(hidden|submit|button|image|reset|file|password)$/.test(x.type));
 const tick=x=>/^(checkbox|radio)$/.test(x.type);
 const was=x=>tick(x)?String(x.defaultChecked):x.options?JSON.stringify([...x.options].filter(o=>o.defaultSelected).map(o=>o.value).concat(x.multiple||[...x.options].some(o=>o.defaultSelected)||!x.options.length?[]:[x.options[0].value])):x.defaultValue;
 const is=x=>tick(x)?String(x.checked):x.options?JSON.stringify([...x.options].filter(o=>o.selected).map(o=>o.value)):x.value;
 const put=(x,v)=>{if(tick(x))x.checked=v==='true';else if(x.options){const s=JSON.parse(v);[...x.options].forEach(o=>{o.selected=s.includes(o.value);});}else x.value=v;};
 const keys=a=>{const n={};return a.map(x=>{const k=x.name+(tick(x)?'|'+x.value:'');n[k]=(n[k]||0)+1;return k+'#'+n[k];});};
 const mark=f=>[...f.elements].filter(x=>x.type==='hidden'&&x.name&&x.name!=='csrf').map(x=>x.name+'='+x.defaultValue).join('&');
 const label=x=>{const l=x.labels&&x.labels[0],t=(x.getAttribute('aria-label')||(l?[...l.childNodes].filter(n=>n.nodeType===3||/^(SPAN|B)$/.test(n.nodeName)).map(n=>n.textContent).join(' '):'')||'').replace(/\s+/g,' ').trim();return t.slice(0,60);};
 const say=t=>{document.querySelectorAll('.nt65').forEach(n=>n.remove());const b=el('div','nt65 bad');b.setAttribute('role','alert');b.append(el('span','',t));
  const c=el('button','','✕');c.type='button';c.setAttribute('aria-label','Sulge');c.onclick=()=>b.remove();b.append(c);document.body.append(b);};
 /* '' = ready to send, else what to tell */
 const merge=(f,doc,b)=>{
  const m=mark(f),mine=fields(f),k=keys(mine),i=[...main.querySelectorAll('form')].filter(g=>mark(g)===m).indexOf(f);
  const g=[...doc.querySelectorAll('main form')].filter(g=>mark(g)===m)[i];if(!g)return '';
  const his=fields(g),h=keys(his);
  if(k.join('\n')!==h.join('\n'))return his.map(was).join('\n')===mine.map(was).join('\n')?'':'Seda lehte muudeti vahepeal mujal. Vajuta uuesti, kui tahad ikka salvestada, või laadi leht uuesti.';
  const both=[],take=[];
  mine.forEach((x,n)=>{const o=was(x),now=was(his[n]);if(now===o)return;if(is(x)===o)take.push([x,now]);else if(is(x)!==now)both.push(x);});
  if(both.length){const l=label(both[0]);both[0].scrollIntoView({block:'center'});return 'Seda kohta muudeti vahepeal mujal'+(l?': '+l:'')+'. Vajuta uuesti, kui sinu oma jääb.';}
  take.forEach(([x,v])=>put(x,v));
  /* a confirmation is given to what the person sees: a newer text is shown first */
  if(take.length&&(/^(al-save|kk-save|ra-save)$/.test((f.elements.action||{}).value||'')||/Kinnita/.test(b?b.textContent:''))){take[0][0].scrollIntoView({block:'center'});return 'Siin on nüüd uuem tekst, mis muudeti mujal. Vaata üle ja vajuta uuesti.';}
  return '';
 };
 addEventListener('submit',e=>{
  const f=e.target,b=e.submitter;if(!main.contains(f)||(f.getAttribute('method')||'').toLowerCase()!=='post')return;
  if(passed.has(f)){passed.delete(f);return;}
  if(!fields(f).length||Date.now()-(born.get(f)||start)<FRESH||Date.now()-(warned.get(f)||0)<120000)return;
  e.preventDefault();e.stopImmediatePropagation();if(f.dataset.kaks)return;f.dataset.kaks='1';
  const c=new AbortController(),w=setTimeout(()=>c.abort(),4000);
  fetch(location.pathname+location.search,{credentials:'same-origin',cache:'no-store',headers:{'X-PP-Live':'1'},signal:c.signal})
   .then(r=>r.ok?r.text():'').then(t=>{const d=t&&new DOMParser().parseFromString(t,'text/html');return d&&!d.body.classList.contains('locked')?merge(f,d,b):'';}).catch(()=>'')
   .then(t=>{clearTimeout(w);delete f.dataset.kaks;if(t){warned.set(f,Date.now());say(t);return;}passed.add(f);f.requestSubmit(b||undefined);passed.delete(f);});
 },true);
})();
