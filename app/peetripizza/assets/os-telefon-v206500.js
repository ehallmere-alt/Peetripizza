/* Robinsoni OS 20.65 (265–269): the save button at hand, tables as cards, drafts, back to the same place, «Salvestatud» with the time.
   Everything stays in this browser. */
(()=>{
 'use strict';
 const main=document.querySelector('main');if(!main||document.body.classList.contains('locked'))return;
 const phone=matchMedia('(max-width:760px)'),P='pp65:';
 const el=(t,c,x)=>{const n=document.createElement(t);if(c)n.className=c;if(x!=null)n.textContent=x;return n;};
 const get=(s,k)=>{try{return JSON.parse(s.getItem(k)||'null');}catch(_){return null;}};
 const put=(s,k,v)=>{try{v===null?s.removeItem(k):s.setItem(k,JSON.stringify(v));}catch(_){}};
 let L,S;try{L=localStorage;S=sessionStorage;}catch(_){return;}
 const back=(performance.getEntriesByType('navigation')[0]||{}).type==='back_forward';
 /* the address without the message of the last save */
 const url=h=>{const u=new URL(h,location.href);[...u.searchParams.keys()].forEach(k=>{if(/^(ok\d*|err|foto|tekst)$/.test(k))u.searchParams.delete(k);});return u.pathname+'?'+u.searchParams;};
 const here=url(location.href);

 /* 269 */
 const toast=(no,x,time)=>{
  document.querySelectorAll('.nt65').forEach(n=>n.remove());
  const t=el('div','nt65'+(no?' bad':''));t.setAttribute('role',no?'alert':'status');t.append(el('span','',x));if(time)t.append(el('time','',time));
  const c=el('button','','✕');c.type='button';c.setAttribute('aria-label','Sulge');c.onclick=()=>t.remove();t.append(c);
  document.body.append(t);if(!no)setTimeout(()=>t.remove(),6000);return t;
 };
 /* v21.0.24: without internet a sent form ends on the error page of the browser and what was typed is gone; stay here instead.
    The browser can say «offline» by mistake, so the server is asked first: any answer sends the form as usual. */
 let off=null,go24=false;
 addEventListener('submit',e=>{const f=e.target,b=e.submitter;if(go24||navigator.onLine!==false||(f.getAttribute('method')||'').toLowerCase()!=='post')return;
  e.preventDefault();e.stopImmediatePropagation();
  const c=new AbortController(),w=setTimeout(()=>c.abort(),4000);
  fetch('../assets/os-login-v20200.css',{method:'HEAD',cache:'no-store',signal:c.signal}).then(()=>{go24=true;try{f.requestSubmit(b||undefined);}finally{go24=false;}})
   .catch(()=>{off=toast(true,'Internetti pole, ei salvestunud. Tekst on alles: salvesta, kui ühendus on tagasi.');}).finally(()=>clearTimeout(w));},true);
 addEventListener('online',()=>{if(off&&off.isConnected)off=toast(false,'Internet on tagasi. Salvesta uuesti.');off=null;});
 const note=document.getElementById('n65');let bad=false;
 if(note&&!back){
  const m=[...main.querySelectorAll('.msg,.msg86,.msg96')].find(n=>/^(status|alert)$/.test(n.getAttribute('role')||'')&&n.getClientRects().length);
  let k=note.dataset.k,x=note.dataset.x;
  if(m){k=m.classList.contains('ok')||(k!=='bad'&&m.classList.contains('msg')&&!m.classList.contains('bad'))?'ok':'bad';x=m.textContent.trim();
   const q=m.getBoundingClientRect();if(k==='bad'&&!location.hash&&q.top>=0&&q.bottom<innerHeight*.8)x='';} // the reason is already on the screen
  bad=k==='bad';let once=false;
  if(m&&k==='ok'&&!location.hash){const q=m.getBoundingClientRect();if(q.top>=0&&q.bottom<innerHeight*.8){once=true;m.append(' ',el('time','',note.dataset.t));}} // v21.0.9: said once, with the time, not in two places (with #… the page moves down after this)
  if(k&&!once)toast(bad,x||(bad?(m?'Ei salvestunud.':'Ei salvestunud. Proovi uuesti.'):'Salvestatud.'),note.dataset.t);
 }

 /* v20.87: what is inside a closed <details> still has a box in the browser, but the person has not seen it */
 const seenBox=n=>n.getClientRects().length>0&&!n.closest('details:not([open])');
 /* 266 */
 const words=c=>{const w=document.createTreeWalker(c,NodeFilter.SHOW_TEXT),o=[];while(w.nextNode())if(w.currentNode.parentElement.getClientRects().length)o.push(w.currentNode.data.trim());return o.filter(Boolean).join(', ').replace(/\b([ETKNRLP]) (?=\d)/g,'$1\u00a0');};
 const cards=()=>{
  if(!phone.matches)return;
  main.querySelectorAll('table:not(.tc65)').forEach(t=>{
   const w=t.parentElement;if(!w||!seenBox(t)||t.closest('article,.noprint-sheet,.mon320t'))return;
   if(w.scrollWidth<=w.clientWidth+2&&t.scrollWidth<=t.clientWidth+2)return;
   if(t.tBodies[0]&&t.tBodies[0].rows[0]&&getComputedStyle(t.tBodies[0].rows[0]).display==='grid')return; // has its own shape for the phone
   const h=t.tHead&&t.tHead.rows[t.tHead.rows.length-1];if(!h)return;
   const n=[...h.cells].map(words);if([...h.cells,...t.querySelectorAll('tbody td,tbody th')].some(c=>c.colSpan>1||c.rowSpan>1))return;
   [...t.tBodies].forEach(b=>[...b.rows].forEach(r=>[...r.cells].forEach((c,i)=>{if(i)c.dataset.h65=n[i]||'';})));
   t.classList.add('tc65');w.classList.add('tw65');
  });
 };

 /* 265 */
 const bar=el('div','sv65'),go=el('button');go.type='button';bar.append(go);bar.hidden=true;document.body.append(bar);let btn=null;
 go.onclick=()=>{if(btn)btn.click();};
 const submit=f=>{const b=[...f.elements].filter(b=>b.type==='submit'&&!b.disabled&&seenBox(b));
  return b.find(x=>x.classList.contains('primary'))||b.find(x=>/^(Salvesta|Kinnita|Lisa|Saada)/.test(x.textContent.trim()))||null;};
 const foot=()=>{const n=document.querySelector('.band .tabs');return n&&getComputedStyle(n).position==='fixed'?n.offsetHeight:0;};
 const follow=()=>{
  btn=null;const H=innerHeight,z=foot();
  if(phone.matches)for(const f of main.querySelectorAll('form[method=post]')){
   if(!seenBox(f))continue;const r=f.getBoundingClientRect();if(r.height<H*.9||r.top>H*.55||r.bottom<H*.55)continue;
   const b=submit(f);if(!b)continue;const q=b.getBoundingClientRect();if(q.top>H-z-10)btn=b;break;}
  bar.hidden=!btn;document.documentElement.style.setProperty('--n65',(btn?z+82:z?z+12:24)+'px');if(btn){go.textContent=btn.textContent.trim();document.documentElement.style.setProperty('--f65',z+'px');}
 };
 let wait=0;const soon=()=>{if(!wait)wait=requestAnimationFrame(()=>{wait=0;follow();});};
 addEventListener('scroll',soon,{passive:true});addEventListener('resize',()=>{cards();soon();});
 document.addEventListener('toggle',()=>{cards();soon();},true);document.addEventListener('click',()=>setTimeout(()=>{cards();soon();},60));

 /* 267: no passwords, no contacts of people, nothing about complaints and contracts */
 const never=/^(owner-|kb-|mgr-|contacts|sms|r70|r75|qr48|yl54|tk43|fk59|i96|ks43|kl-|g-save)/;
 const val=(f,n)=>{const x=f.elements[n];return x&&x.value!=null?String(x.value):'';};
 const fields=f=>[...f.elements].filter(x=>x.name&&!/^(hidden|submit|button|file|password|reset|fieldset)$/.test(x.type));
 const ok=f=>{const a=val(f,'action');if((f.getAttribute('method')||'').toLowerCase()!=='post'||!a||never.test(a)||(a==='fr-save'&&/^(lepingud|partnerid)$/.test(val(f,'s'))))return false;
  return !f.querySelector('input[type=password],input[type=email],input[type=tel]')&&fields(f).some(x=>/^(text|textarea|number|date|time|search|url)$/.test(x.type));};
 const key=f=>P+here+'|'+[...f.elements].filter(x=>x.type==='hidden'&&x.name!=='csrf').map(x=>x.name+'='+x.defaultValue).join('&').slice(0,300);
 const was=x=>/^(checkbox|radio)$/.test(x.type)?x.defaultChecked:x.options?[...x.options].map((o,i)=>o.defaultSelected?i:-1).filter(i=>i>=0).join()||(x.multiple?'':'0'):x.defaultValue;
 const is=x=>/^(checkbox|radio)$/.test(x.type)?x.checked:x.options?[...x.options].map((o,i)=>o.selected?i:-1).filter(i=>i>=0).join():x.value;
 const id=(x,i,a)=>x.name+'#'+(/^(checkbox|radio)$/.test(x.type)?x.value:a.slice(0,i).filter(y=>y.name===x.name).length);
 const base=f=>{let h=5381;for(const c of JSON.stringify(fields(f).map(x=>[x.name,was(x)])))h=(h*33^c.charCodeAt(0))>>>0;return h;};
 const keep=f=>{const a=fields(f),v=[];a.forEach((x,i)=>{if(is(x)!==was(x))v.push([id(x,i,a),is(x)]);});
  put(L,key(f),v.length?{t:Date.now(),b:base(f),v}:null);};
 const fill=(f,d)=>{const a=fields(f),m=new Map(d.v);a.forEach((x,i)=>{const k=id(x,i,a);if(!m.has(k))return;const v=m.get(k);
   if(/^(checkbox|radio)$/.test(x.type))x.checked=!!v;else if(x.options){const s=String(v).split(',');[...x.options].forEach((o,j)=>{o.selected=s.includes(String(j));});}else x.value=v;
   x.dispatchEvent(new Event('input',{bubbles:true}));x.dispatchEvent(new Event('change',{bubbles:true}));});};
 const when=t=>new Date(t).toLocaleString('et-EE',{day:'numeric',month:'numeric',hour:'2-digit',minute:'2-digit'});
 for(let i=L.length-1;i>=0;i--){const k=L.key(i);if(!k||!k.startsWith(P))continue;const d=get(L,k);
  if(!d||Date.now()-d.t>6048e5)put(L,k,null);
  else if(d.s&&note&&!bad&&!back)put(L,k,null); // it was saved
  else if(d.s){d.s=0;if(bad)delete d.q;else d.q=1;put(L,k,d);}} // not saved: fill the form again; not sure: ask
 const seen=new Set();let again=null;
 main.querySelectorAll('form').forEach(f=>{
  if(!ok(f))return;const k=key(f);if(seen.has(k))return;seen.add(k);const d=get(L,k);if(!d||!Array.isArray(d.v)||!d.v.length)return;
  const same=d.b===base(f)&&!d.q,b=el('div','dr65'),y=el('button','',same?'Alusta otsast':'Jätka'),n=el('button','x65','Kustuta');y.type=n.type='button';
  b.append(el('span','',(same?'Pooleli jäänud täidetud. ':'Siin on pooleli jäänud muudatus. ')+when(d.t)),y);
  const drop=()=>{put(L,k,null);b.remove();};
  f.classList.add('dh65');
  if(same){fill(f,d);again=again||f;y.onclick=()=>{drop();f.reset();fields(f).forEach(x=>x.dispatchEvent(new Event('change',{bubbles:true})));put(L,k,null);soon();};}
  else{y.onclick=()=>{fill(f,d);b.remove();};n.onclick=drop;b.append(n);}
  f.prepend(b);for(let p=f.parentElement;p&&p!==main;p=p.parentElement)if(p.tagName==='DETAILS')p.open=true;
 });
 let t=0,last=null;const flush=()=>{clearTimeout(t);if(last){keep(last);last=null;}};
 const edit=e=>{const f=e.target.form;if(!e.isTrusted||!f||!main.contains(f)||!ok(f))return;if(last&&last!==f)flush();last=f;clearTimeout(t);t=setTimeout(flush,400);};
 document.addEventListener('input',edit);document.addEventListener('change',edit);
 addEventListener('pagehide',flush);document.addEventListener('visibilitychange',()=>{if(document.hidden)flush();});
 document.addEventListener('submit',e=>{const f=e.target;
  if(val(f,'action')==='owner-logout'){last=null;for(let i=L.length-1;i>=0;i--){const k=L.key(i);if(k&&k.startsWith(P))put(L,k,null);}return;}
  if(!ok(f))return;flush();const d=get(L,key(f));if(d){d.s=1;put(L,key(f),d);}});
 document.addEventListener('submit',e=>{if(e.defaultPrevented&&ok(e.target)){const k=key(e.target),d=get(L,k);if(d&&d.s){d.s=0;put(L,k,d);}}},false);

 /* 268 */
 const Y=P+'y:',all=()=>[...main.querySelectorAll('details')];
 const spot=()=>put(S,Y+here,{y:Math.round(scrollY),d:all().map((d,i)=>d.open?i:-1).filter(i=>i>=0)});
 document.addEventListener('click',e=>{
  const a=e.target.closest&&e.target.closest('a[href]');if(!a||e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||a.target==='_blank'||a.origin!==location.origin||url(a.href)===here)return;
  if(a.classList.contains('bk98')){
   const from=get(S,P+'from'),v=x=>new URL(x,location.href).searchParams.get('v');
   put(S,P+'go',1);if(from&&from.to===here&&v(from.u)===v(a.href)){e.preventDefault();location.href=from.u;}
   return;}
  if(main.contains(a)){spot();put(S,P+'from',{u:here,to:url(a.href)});}
 });
 addEventListener('pagehide',spot);
 const ret=back||get(S,P+'go');put(S,P+'go',null);const st=ret?get(S,Y+here):null;
 const place=()=>{if(!st||(note&&!back))return;const a=all();st.d.forEach(i=>{if(a[i]&&!a[i].open)a[i].open=true;});requestAnimationFrame(()=>scrollTo(0,st.y));};
 cards();place();follow();if(bad&&again&&!location.hash)requestAnimationFrame(()=>again.scrollIntoView({block:'center'})); // v21.0.24: the form that was not saved
 addEventListener('load',()=>{cards();place();soon();},{once:true});
})();
