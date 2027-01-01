/* Peetri Pizza v16.9 (+v17.14 monitor hooks): browser-assisted printing (no silent hardware access or supplier writes). */
(()=>{'use strict';
const $=id=>document.getElementById(id),loc=document.querySelector('meta[name="pp-location-id"]')?.content||'local';
const prefsKey='pp169-print-prefs:'+loc,seenKey='pp169-print-seen:'+loc,queueKey='pp169-print-queue:'+loc,logKey='pp169-print-log:'+loc;
function read(k,f){try{const v=JSON.parse(localStorage.getItem(k));return v??f}catch(_){return f}}
function write(k,v){try{localStorage.setItem(k,JSON.stringify(v));return true}catch(_){return false}}
const prefs=Object.assign({auto:false,width:80,label:''},read(prefsKey,{}));prefs.auto=prefs.auto===true;prefs.width=[58,80].includes(Number(prefs.width))?Number(prefs.width):80;
let seen=read(seenKey,{}),queue=read(queueKey,[]),journal=read(logKey,[]),baseline=false,inFlight=false;
if(!seen||typeof seen!=='object'||Array.isArray(seen))seen={};if(!Array.isArray(queue))queue=[];if(!Array.isArray(journal))journal=[];
function clean(){const until=Date.now()-14*86400000;seen=Object.fromEntries(Object.entries(seen).filter(([,at])=>Number(at)>until).slice(-2500));queue=queue.filter(x=>x&&typeof x.id==='string'&&/^live-[a-f0-9]{24}$/.test(x.id)).slice(-50);journal=journal.filter(x=>x&&typeof x.id==='string').slice(-120);write(seenKey,seen);write(queueKey,queue);write(logKey,journal)}clean();
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const text=v=>String(v??'').slice(0,1000);
const msg=m=>{if($('pp169-print-status'))$('pp169-print-status').textContent=m;};
function addJournal(details,outcome){journal.push({id:String(details.id||'').slice(0,60),number:text(details.number).slice(0,20),at:new Date().toISOString(),outcome});journal=journal.slice(-120);write(logKey,journal);renderJournal();}
function renderJournal(){const box=$('pp169-print-history');if(!box)return;box.replaceChildren();const status=document.createElement('p');status.textContent=queue.length?`Ootel: ${queue.length} ${queue.length===1?'tellimus':'tellimust'}`:'Ootel tellimusi pole';box.append(status);for(const row of [...journal].reverse().slice(0,25)){const div=document.createElement('div');div.className='pp169-print-log-row';div.textContent=`${new Date(row.at).toLocaleString('et-EE')} · #${row.number} · ${row.outcome==='dialog'?'Dialoog avati (füüsiline print teadmata)':row.outcome==='blocked'?'Brauser blokeeris printimise':'Printimine ebaõnnestus'}`;box.append(div)}}
// v18.17: clean receipt — black/white logo on top, no "DEMO" words, no disclaimer, no symbols a thermal printer may lack.
const LOGO='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAZAAAABSAQAAAABSk79qAAAFgUlEQVR42pWXvW4lSRXHf1Xd624k474SGxjJmr4SCQFCFpGDEbdX4gEIeAA/gsk2GE2XZh6ADQlnsw0JCctICAICZyRItIfEGTVgibLp23+C6r5fbg8zJ7mtunXqnPM/30YAyKbfTyELwK0l/0yWJazdp7IYAQ8lUIXPkRIB7j9LsQAwzOlgzOHRh6UF6ABmIPuQzNyj/3xnATwAT+3/Bnh/cPb7nyBpfL/VAQ1zx+9+aIF1YvGHQoa5Y39vgf4ZaBKG3f5h1toJ48P/buGGDZwbkrNIGg/rUdu4kiTfjiYW+/Z1L+z4Tr3F6240YT2v7tImjS6Xrw/+2TxxYGnWpbBcXWI2d7r5u2M8OFnAG+8bLjcwNklMnFfsygK8AMdiX6UUXNkTUb/6OZKQjBTqyeeFpPhWHVnI5LN97//93xYo9kLyD5TA3V/oeBlyzg+klH+zwAXYrcsaWEJ3DpnvSkood1m+90sLeIZ8E+aC7/Me7/EvR4c/7rJUI8h9OWF7O8DZQw0dxuMXc7knSQqVRCtp4BzOQdT6jcRKMYtGkrSeALBj/jnBg+WRGwjgHFwhmk3ULt7CeFuS5FBEHnUjAC0rSQOtQhYySf0xrQIbKWtXEaFJBplmKgQDjpADdP09cIObKsw9V3xjBK4BvnDwmgboDXSU+Yf1eQTUbM33FANZxA0AORCRpEAlV/WV90UHbWSrmIc3EDMejYMcTBzr1wJHFsZAjTsgp+zrCkLmLriALEWWpx2orwWFh9ancrNlqboT01XELEDlCknCKLJigMwnSNqtX4BF91OLTMwBXAmssdyxAsh9KviTYiknWndR+LMsFB28oB6kSDFApIdiTJ3J/H7MrB+X/ss8lMCS5eCIPFhMhBTM/U7ljwAZbrng5rQDw0DTj3XMpvx0r/K7MVU3thyDWzou/WJxwkvGaIA8YPl60b46nW5vWuS5wBvjTF0K4MYlc087S/X1n4jLbq9XgvFQiCNBPCHivxrz5NLnLG48N43H53KJpQSOgNOBiwHCGZ5rm8w1jnJYXsO1c4Uvhx2QWw20kTZQ+6tUimP6oY5tJmUDK6rQbrxfSINRR9tRuwBLqsSyEqvwqlJf9AzU3eR9U8VtadXbAA0LcsB44cOrBf1pbwb4djR/0y4afMf7HFiwxAInYDBxSVxGe88/30yIpUjXGv7YTGXLYxwEsLwPntBA4F/5yDJVnTyhtOjguyx1KRjgF98mnd+Nz0mK2dh/i9Q5/Ni7WEnqzVBkkkvK12O+xNTboIJjkOeSShK1pJ54UkgoYGA1IhanJnHuOMeAcSy240Z5Mvb5L1LY2d3K2TR4jlhaWMLAMl04K+lx4eoo9Z4cCAmjxrjbAk7heJGieCxCzV+5w5vfLe6zKSu7eirMcTXQKtTBSIpjlSZUcgAvU0NHkq93+rqRBvWFpFTLRBaKYey3lf47BszOAGUGMGQRmGpZTv8IHJueBf1ofvOxIc+dsi5P4GdHcMnNAWIHdJSMvyzh13D9W3B4HpHkNUtdNX70GHWZ1GcaKv3DAj96Rso0CWQcUfdgz3iEd+hZ6lbTV9h8+XooPmbLBpXKb48e+YiU8PQoUvtqK+XWGGOM2c7+1VO5f6ZuJikH0007L3eAc+rE8mR4nWfqAGqjTe7v09zWYABW9hkOPpSz8zxgkZmH+OEQ/3VybWN585xbdMCTHw6f8/vQDk0Q6f/tUPtoJZYnK8gPujmw3c4mduCSbO/FaX7fOah1sAVku5vLHGWS3YN/GouNnlv/+oMxfQ+hWY6VpBGz1zOBNTPA16mOudTedhaYJ67YxF0SLw+15A53mxkYxidRR5FgnE2R+NRFKI3BgdVzCe02hicyWmcAD1X8rE0cSIyfRP8D5bB5jNz6qiEAAAAASUVORK5CYII=';
// v21.0.57: a Pappa kitchen printed the Peetri logo on the ticket. The Pappa logo is read once (data: address, so the Windows agent prints it too).
const PAPPA=document.querySelector('meta[name="pp-brand"]')?.content==='pappa';let pappaLogo='';
if(PAPPA)try{fetch('assets/receipt-logo-pappa-v1850.png?v=18.50.0').then(r=>r.ok?r.blob():null).then(b=>{if(!b)return;const f=new FileReader();f.onload=()=>{if(/^data:image\/png/.test(String(f.result)))pappaLogo=String(f.result)};f.readAsDataURL(b)}).catch(()=>{})}catch(_){}
const noDemo=v=>String(v??'').replace(/\s*\(\s*demo\s*\)\s*/ig,' ').replace(/\bdemo[\s-]*/ig,'').replace(/\s{2,}/g,' ').trim();
function googleQr(){const m=String(document.querySelector('meta[name="pp-google-qr"]')?.content||'').match(/^(\d{2,3})\|([Mhvz0-9 -]+)$/);return m?`<div class="gq"><svg viewBox="0 0 ${m[1]} ${m[1]}" shape-rendering="crispEdges"><path fill="#000" d="${m[2]}"/></svg></div>`:'';}
function html(details,kind){
 const tz={timeZone:'Europe/Tallinn'};
 const date=Number(details.created)>0?new Intl.DateTimeFormat('et-EE',{...tz,day:'2-digit',month:'2-digit',year:'2-digit'}).format(new Date(details.created)):'';
 const time=Number(details.created)>0?new Intl.DateTimeFormat('et-EE',{...tz,hour:'2-digit',minute:'2-digit'}).format(new Date(details.created)):'';
 // v18.20: the ready time is the one the card shows (accept time + chosen minutes, Ooteaeg), not the raw site value.
 const dueAt=(()=>{try{const o=typeof shownOrders==='function'&&shownOrders().find(x=>String(x.id)===String(details.id));if(o&&typeof orderDeadline==='function'){const d=Number(orderDeadline(o));if(d>0)return d}}catch(_){}return Number(details.deadline)||0})();
 // v18.55.1: pre-order (timing=preorder from peetripizza.ee) → "ETTETELLIMUS 19:15" + "Alusta 18:55" on the ticket.
 const preO=(()=>{try{const o=typeof shownOrders==='function'&&shownOrders().find(x=>String(x.id)===String(details.id));if(o&&o.preorder)return o}catch(_){}return details.preorder?details:null})();
 const startTx=preO&&Number(preO.startAt)>0?new Intl.DateTimeFormat('et-EE',{...tz,hour:'2-digit',minute:'2-digit'}).format(new Date(Number(preO.startAt))):'';
 const due=dueAt>0?new Intl.DateTimeFormat('et-EE',{...tz,hour:'2-digit',minute:'2-digit'}).format(new Date(dueAt)):'';
 // v21.0.57: a pre-order for another day says which day («HOMME 12:30», «05.01 12:30»), not the time alone.
 const dKey=t=>new Intl.DateTimeFormat('en-CA',{...tz,year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date(t));
 const dueDay=!preO||!(dueAt>0)||dKey(dueAt)<=dKey(Date.now())?'':dKey(dueAt)===dKey(Date.now()+86400000)?'HOMME ':new Intl.DateTimeFormat('et-EE',{...tz,day:'2-digit',month:'2-digit'}).format(new Date(dueAt))+' ';
 const width=prefs.width===58?52:74;
 const info=window.PPOrderInfo;
 const items=(Array.isArray(details.items)?details.items:[]).slice(0,80).map(x=>Array.isArray(x)?x:[x?.name||x?.title||'Toode',x?.quantity||x?.qty||1]);
 // v19.47 (8): the same product sent as two rows prints once, «2×».
 const same=new Map();for(const [r,n] of items){const k=String(r??'').trim();same.set(k,(same.get(k)||0)+(Number(n)||0));}let lines=[...same].map(([r,n])=>[r,n]);if(info&&typeof info.order==='function')lines=info.order(lines); // v21.0: same order as the card, the biggest quantity on top
 const SIDE=/dip|sauce|kaste|cola|fanta|sprite|vesi|water|mahl|juice|jook|drink|limonaad/i,sides=[]; // v18.20 owner: a sauce added to a pizza is printed on its own line under LISAKS
 const entryList=lines.map(([raw,n])=>{
  const q=Math.max(0,Math.min(999,Number(n)||0));
  const p=info?info.parse(raw):{name:text(raw),code:null,codeTitle:'',mods:[],extras:[]};
  // v19.8 owner 15.12: «kebabirull и tasku как пиццы» — kebab roll / pocket (and pasta, same as the card on screen) get the
  // RULL / TASKU / PASTA chip with the size under the name and print with the pizzas, not under LISAKS.
  if(!p.code&&info&&typeof info.food==='function'){try{const f=info.food(raw);if(f){p.code=f.code;p.codeTitle=f.title;p.name=f.name;p.food=true;}}catch(_){}}
  for(const x of p.extras.filter(x=>SIDE.test(x))){const c=Number((String(x).match(/^\s*(\d+)\s*x\s+/i)||[])[1])||1;sides.push([text(String(x).replace(/^\s*\d+\s*x\s+/i,'')),q*c]);}
  p.extras=p.extras.filter(x=>!SIDE.test(x));
  // v18.32 owner ("добавки логичнее", "не понятно всё равно", "ещё может быть замена соуса"): changes are sorted into
  // signed rows under the pizza — ILMA (leave out), LISA (add), VAHETUS (swap: cheese, sauce; owner: "Vahetus после пиццы" = last). Packaging is in KARBID.
  // v19.21 owner 17.12: «half and half» — each half of the pizza on its own «½ Margherita + jalapeno» line, first.
  const rows={POOL:[],LISA:[],ILMA:[],VAHETUS:[],MUU:[]},low=s=>String(s).trim().toLocaleLowerCase('et-EE');
  for(const [t0] of p.mods){const t=String(t0).trim(),m=t.match(/^([^:]+):\s*(.+)$/),lab=m?low(m[1]):'',val=m?m[2].trim():t;
   if(/^brändikarp$|^pakend$/i.test(m?m[1].trim():t))continue;
   if(/^½\s/.test(t)){rows.POOL.push(t.replace(/^½\s*/,''));continue;}
   if(/^ilma juustuta$/i.test(t)){rows.ILMA.push('juust');continue;}
   if(/^juust$/i.test(t)){rows.LISA.push('topelt juust');continue;}
   if(/^vähem juustu$/i.test(t)){rows.VAHETUS.push('vähem juustu');continue;}
   if(/^(ilma|without|remove)$/i.test(lab)){rows.ILMA.push(low(val));continue;}
   if(m&&/^(ilma|none|no|without|puudub|ei)$/i.test(val)){rows.ILMA.push(lab);continue;}
   if(/äär$/i.test(t)&&!m){rows.LISA.push(low(t));continue;}
   if(/^(juust|cheese|kaste|sauce|tomatikaste|põhjakaste)$/i.test(lab)){rows.VAHETUS.push(`${/^(juust|cheese)$/.test(lab)?'juust':'kaste'}: ${low(val)}`);continue;}
   rows.MUU.push(t);}
  for(const x of p.extras)rows.LISA.push(low(text(x)));
  // v18.84 owner pack (5): the box goes on the pizza line ("2 KARPI", "BRÄNDIKARP"), the KARBID line at the bottom is gone.
  // One plain box for one pizza says nothing new, so it is not printed; eat-in orders get no box chip.
  const kN=q*(details.dineIn?0:1),kBr=/^BRÄNDI/.test(String(p.box||'')),karp=p.box&&kN>0&&(kN>1||kBr)?`${kN>1?kN+' ':''}${kBr?'BRÄNDI':''}${kBr?(kN>1?'KARPI':'KARP'):'KARPI'}`:'';
  // v19.66 owner 20.12: «Сначала показываем + потом −» — LISA lines print before ILMA (rows order above).
  // v19.8 owner 15.12: «на чеке сделаем ilma (−) а lisa (+)» — every left-out item is its own «− sibul» line, every added one «+ jalapeno».
  const sign={ILMA:'−',LISA:'+',VAHETUS:'⇄'};
  for(const k of ['ILMA','LISA']){const n=new Map();for(const x of rows[k]){const y=String(x).replace(/^\s*(\d+)\s*x\s+/i,''),c=Number((String(x).match(/^\s*(\d+)\s*x\s+/i)||[])[1])||1;n.set(y,(n.get(y)||0)+c);}rows[k]=[...n].map(([y,c])=>c>1?`${c}x ${y}`:y);} // two same toppings = «+ 2x pepperoni»
  // v19.77 owner 23.12 (photo POS-58): «иконки замены и половинки не видно» — a white glyph on a black square smudges on thermal paper,
 // so the signs are black on white in a thin frame (like the SÕ chip); the swap sign is drawn as two arrows (SVG), not a font glyph.
 const SWAP='<svg viewBox="0 0 16 16" width="14" height="14" aria-label="⇄"><path d="M2 5h10M9 2l3 3-3 3M14 11H4M7 8l-3 3 3 3" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
 const mods=Object.entries(rows).filter(([,v])=>v.length).map(([k,v])=>(sign[k]||k==='POOL')?v.map(x=>`<div class="mod sg"><b class="s-${k.toLowerCase()}">${k==='VAHETUS'?SWAP:sign[k]||'½'}</b><span>${esc(x)}</span></div>`).join(''):`<div class="mod"><b>${k}</b><span>${v.map(esc).join(', ')}</span></div>`).join('');
  const nmTx=/^half\s*(and|&|n)\s*half$/i.test(String(p.name).trim())?'Pool ja pool':text(p.name); // v19.47 (12); 21.0.23 owner 28.12: «Pool ja pool», same words as the card and the site
  const sub=p.food?p.codeTitle:''; // v19.47 (7): «SUUR · PANNI» repeats the SP chip; RULL/TASKU keep their size
  const simple=!p.code&&!mods&&!karp&&!p.badge; // v21.0.57: gluten-free / whole grain dough is written on its own pizza, before only «S»
  return [!!(p.size||p.code)&&!p.food?1:p.code?2:0,simple?null:`<div class="line${q>1?' multi':''}"><b class="q">${esc(q)}×</b><div class="what"><div class="nm">${p.code?`<span class="code">${esc(p.code)}</span>`:''}<strong>${esc(nmTx)}</strong>${p.badge&&!p.food?`<i class="karp gfb">${esc(String(p.badge).replace(/^(?:suur|väike|pere|keskmine)\s+/i,''))}</i>`:''}${karp?`<i class="karp">${esc(karp)}</i>`:''}</div>${sub?`<small>${esc(sub)}</small>`:''}${mods?`<div class="mods">${mods}</div>`:''}</div></div>`,q,nmTx];
 });
 // pizzas first, the rest under "LISAKS" (same order as the card on screen).
 // v19.47 (2, 10): the same sauce/drink is one line («3× Küüslaugukaste»); KASTMED, JOOGID, LISAKS like the card on screen.
 const pz=entryList.filter(x=>x[0]).map(x=>x[1]).join(''),nPz=entryList.filter(x=>x[0]===1).reduce((a,x)=>a+x[2],0);
 const SAUCE=/kaste|dip|sauce|ketšup|ketchup|majonees|aioli|salsa/i,DRINK=/cola|pepsi|7\s*up|mirinda|fanta|sprite|vesi|water|mahl|juice|jäätee|lipton|red\s*bull|limonaad|õlu|kali|jook|\d+[.,]\d+\s*l\b/i;
 const grp={KASTMED:new Map(),JOOGID:new Map(),LISAKS:new Map()},big={KASTMED:[],JOOGID:[],LISAKS:[]};let nRest=entryList.filter(x=>x[0]===2).reduce((a,x)=>a+x[2],0);
 const gOf=t=>SAUCE.test(t)?'KASTMED':DRINK.test(t)?'JOOGID':'LISAKS',cnt={KASTMED:0,JOOGID:0,LISAKS:0};
 for(const x of entryList.filter(x=>!x[0])){nRest+=x[2];cnt[gOf(x[3])]+=x[2];if(x[1])big[gOf(x[3])].push(x[1]);else{const g=grp[gOf(x[3])],k=x[3].toLocaleLowerCase('et-EE');const o=g.get(k)||[x[3],0];o[1]+=x[2];g.set(k,o);}}
 for(const [t,c] of sides){nRest+=c;cnt[gOf(t)]+=c;const g=grp[gOf(t)],k=t.toLocaleLowerCase('et-EE');const o=g.get(k)||[t,0];o[1]+=c;g.set(k,o);}
 const one=([t,c])=>`<div class="line${c>1?' multi':''}"><b class="q">${esc(c)}×</b><div class="what"><div class="nm"><strong>${esc(t)}</strong></div></div></div>`;
 let rest='';for(const k of ['KASTMED','JOOGID','LISAKS']){const h=[...grp[k].values()].map(one).join('')+big[k].join('');if(h)rest+=(pz||rest?`<div class="sec">${k}</div>`:'')+h;}
 const entries=pz+rest;
 // v19.60 (4): «2 pitsat · 2 kastet · 2 jooki» instead of «4 muud»; RULL/TASKU/PASTA and the rest stay «muu(d)».
 const nOth=nRest-cnt.KASTMED-cnt.JOOGID,cntTx=(n,a,b)=>n?`${n} ${n===1?a:b}`:'';
 const total=(nPz||nRest)?`<div class="total">${[cntTx(nPz,'pitsa','pitsat'),cntTx(cnt.KASTMED,'kaste','kastet'),cntTx(cnt.JOOGID,'jook','jooki'),cntTx(nOth,'muu','muud')].filter(Boolean).join(' · ')}</div>`:''; // v19.47 (6)
 const boxes=info?info.boxes({items,dineIn:!!details.dineIn}):[];
 const boxTx=boxes===null?'karpi pole vaja':boxes.length?boxes.map(([k,n])=>`${n}× ${esc(k)}`).join(', '):'';
 const name=noDemo(text(details.customerName||details.customer||''));
 const phone=details.serving==='delivery'&&!details.dineIn?text(details.customerPhone||''):''; // v19.47 (4): only KULLERIGA
 // v21.0.61 owner 01.01: the address and the door on the ticket of a courier order only
 const courier=details.serving==='delivery'&&!details.dineIn,addr=courier?text(details.customerAddress||'').replace(/,\s*(Эстония|Estonia|Eesti(\s+Vabariik)?|Estland)\s*$/i,'').replace(/,\s*\d{5}(\s+[^,]*maakond)?\s*$/i,''):'',door=courier?text(details.addressNote||''):'';
 const type=details.dineIn?'KOHAPEAL':details.serving==='delivery'?'KULLERIGA':'KAASA';
 const where=(()=>{try{return noDemo(document.querySelector('.pp114-location')?.textContent||'').slice(0,30)}catch(_){return ''}})();
 const rawNum=noDemo(text(details.number)).replace(/^#/,'');
 const m=rawNum.match(/^(\d{6}-)(\d{1,5})$/);
 const num=m?`<small>${esc(m[1])}</small>${esc(m[2])}`:esc(rawNum||'—');
 const banner=kind==='copy'?'KOOPIA':kind==='retry'?'KORDUSPRINT':kind==='test'?'TESTPRINT':'';
 // v21.0.57: only the note can speak of an allergy. A topping or cheese the customer chose («+ Kreeka pähklid», «Vegan juust», «Coca-Cola ilma suhkruta») printed
 // «ALLERGIA: pähklid»; «ilma sibulata» alone is a wish, so it says «NB!».
 const allergy=(()=>{try{const F=window.PPAlert?window.PPAlert.find:()=>[];const f=[...new Set([...F(items.map(x=>String(x[0])).filter(x=>/—/.test(x)).map(x=>(x.split('—')[1]||'').split(';').filter(y=>/^\s*põhi/i.test(y)).join(';')).join(' ; ')),...F(String(details.note||''))])];const hard=f.some(x=>/^(allerg|аллерг|pähke?l|maapähke?l|орех|арахис|laktoos|lactose|лактоз|piimavaba|munavaba|peanut|nut|ts[öo]liaak|co?eliac|целиак)/i.test(String(x)));return f.length?`<div class="allergy${hard?' hard':''}">${hard?'ALLERGIA:':'NB!'} ${f.map(x=>esc(text(x))).join(', ')}</div>`:''}catch(_){return ''}})();
 // v18.32: items joined with ' ; ' so "Sibul: ilma" + next item "Garlic dip" no longer reads as allergy "ILMA GARLIC".
 // v18.32 owner: no "MAKSE" line on the receipt.
 // v18.84 (5): boxes are printed on each pizza line now; boxTx is kept only for other callers.
 const info2='';void boxTx;void date; // v19.47 (3): no date on the ticket, the order time is enough
 const css=`@page{margin:1mm 2mm 0}*{box-sizing:border-box}html,body{margin:0;padding:0;background:#fff;color:#000;font:700 12px/1.25 Arial,Roboto,Helvetica,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact;overflow-wrap:break-word;word-break:normal;hyphens:manual}
main{width:100%;max-width:${width}mm;margin:0 auto;padding:0}
.logo{display:block;width:62%;max-width:42mm;height:auto;margin:0 auto}
.logo.pa{width:27%;max-width:17mm}
.sub{display:flex;justify-content:center;flex-wrap:wrap;gap:0 8px;font-size:11px;font-weight:700;letter-spacing:.04em;margin:2px 0 0}
.banner{text-align:center;font-size:12px;font-weight:900;letter-spacing:.15em;border:1.5px solid #000;margin:4px 0 0}
.num{font-size:13px;line-height:1.2;font-weight:900;text-align:center;margin:3px 0 0}
.num small{font-size:12px;font-weight:700}
.name{font-size:17px;line-height:1.15;font-weight:900;text-align:center;margin:3px 0 0}
.phone{font-size:11px;font-weight:700;text-align:center;margin:1px 0 0}
.addr{text-align:center;font-size:13px;line-height:1.2;margin:3px 0 0;overflow-wrap:anywhere}.addr b{display:block;font-weight:900}.addr span{display:block;font-weight:700}
.meta{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0 4px;margin:5px 0 0;background:#fff;color:#000;border:3px solid #000;border-radius:4px;padding:1px 4px}
.type{font-weight:900;font-size:14px;letter-spacing:.03em;white-space:nowrap}
.due{margin-left:auto;font-size:11px;font-weight:700;white-space:nowrap}.due b{font-size:17px;font-weight:900}
.meta.pre .pre-row{flex:1 0 100%;border-top:1.5px solid #000;padding:1px 0 0;font-size:9px;font-weight:900;letter-spacing:0;text-align:center}.meta.pre .pre-row b{font-size:12px}
.allergy{margin:4px 0 0;padding:2px 4px;border:2px solid #000;font-size:12px;font-weight:900;text-transform:uppercase}
.allergy.hard{background:#000;color:#fff;font-size:15px;padding:4px 6px;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.sec{display:flex;align-items:center;gap:4px;font-size:9px;font-weight:900;letter-spacing:.12em;margin:5px 0 0}
.sec::before,.sec::after{content:"";flex:1;border-top:1.5px solid #000}
.line{display:flex;gap:4px;padding:3px 0;border-bottom:1px solid #000}
.line:last-child,.line:has(+.sec),.line:has(+.total),.line:has(+.rule),.line:has(+.note){border-bottom:0}
.q{flex:none;min-width:20px;font-size:13px;line-height:17px}
.multi .q{background:#000;color:#fff;text-align:center;border-radius:3px;height:17px;padding:0 2px}
.what{flex:1;min-width:0}.nm{line-height:17px}
.what strong{font-size:13px}
.code{display:inline-block;font-weight:900;font-size:10px;border:1.5px solid #000;border-radius:3px;padding:0 2px;line-height:12px;margin-right:3px;vertical-align:1px}
.what small{display:block;font-size:9px;font-weight:700;text-transform:uppercase}
.karp{font-style:normal;display:inline-block;border:1.5px solid #000;border-radius:3px;padding:0 3px;line-height:12px;margin-left:4px;font-size:9px;font-weight:900;letter-spacing:.04em}.karp.solo{margin-left:0}.karp.gfb{text-transform:uppercase}
.mods{margin:3px 0 0}.mod{display:flex;gap:4px;align-items:flex-start;margin:0 0 2px;font-size:12px;line-height:15px;font-weight:700}
.mod b{flex:none;width:15mm;background:#000;color:#fff;font-size:9px;letter-spacing:.06em;text-align:center;border-radius:2px;line-height:15px}.mod span{flex:1;min-width:0}
.mod.sg{font-size:13px;line-height:18px}.mod.sg b{display:flex;align-items:center;justify-content:center;width:18px;height:18px;background:#fff;color:#000;border:1.5px solid #000;font-size:15px;font-weight:900;line-height:1;letter-spacing:0;border-radius:3px}.mod.sg b svg{display:block}.mod.sg b.s-pool{font-size:14px}
.total{margin:5px 0 0;padding:3px 0 0;border-top:1.5px solid #000;font-size:12px;font-weight:900;text-align:right}
.stub{margin:10px 0 0;padding:5px 0 0;border-top:2px dashed #000;text-align:center}.stub .sn{font-size:16px;line-height:1.15;font-weight:900}.stub .st{font-size:12px;font-weight:900;letter-spacing:.06em}.stub .st small{font-size:12px;font-weight:700;letter-spacing:0}
.gq{margin:8px 0 0;text-align:center;break-inside:avoid}.gq svg{width:25mm;height:25mm}
.rule{border-top:1.5px solid #000;margin:4px 0 3px}
.kv{font-size:11px;margin:1px 0}.kv span{font-weight:700}.kv span::after{content:": "}.kv b{text-transform:uppercase}
.note{margin:4px 0 2px;padding:2px 4px;border:1.5px solid #000;border-radius:4px}.note span{display:block;font-size:9px;font-weight:900;letter-spacing:.1em}
.note p{margin:0;white-space:pre-wrap;font-size:12px;font-weight:700}
@media screen{body{padding:10px;background:#eee}main{background:#fff;padding:8px;box-shadow:0 1px 4px rgba(0,0,0,.2)}}`;
 return `<!doctype html><html lang="et"><head><meta charset="utf-8"><title>${PAPPA?'Pappa':'Peetri'} Pizza ${esc(rawNum)}</title><style>${css}</style></head><body><main>`+
  (PAPPA?(pappaLogo?`<img class="logo pa" src="${pappaLogo}" alt="Pappa Pizza">`:'<div class="name">PAPPA PIZZA</div>'):`<img class="logo" src="${LOGO}" alt="Peetri Pizza">`)+
  `<div class="sub">${where?`<span>${esc(where)}</span>`:''}${time?`<span>Tellitud ${esc(time)}</span>`:''}</div>`+
  (banner?`<div class="banner">${banner}</div>`:'')+
  `<div class="num">${num}</div>`+
  (name?`<div class="name">${esc(name)}</div>`:'')+
  (phone?`<div class="phone">${esc(phone)}</div>`:'')+
  (addr||door?`<div class="addr">${addr?`<b>${esc(addr)}</b>`:''}${door&&!addr.includes(door)?`<span>${esc(door)}</span>`:''}</div>`:'')+
  // v19.77 owner 23.12: «KAASA ETTETELLIMUS 19:1» — on 58 mm the time was cut at the right edge. A pre-order box is two rows:
  // «KAASA … 15:30» (type left, customer time big right), then «ETTETELLIMUS · Alusta 15:10» across the box.
  (preO?`<div class="meta pre"><span class="type">${type}</span>${due?`<span class="due"><b>${esc(dueDay+due)}</b></span>`:''}<span class="pre-row">ETTETELLIMUS${startTx?` · Alusta&nbsp;<b>${esc(startTx)}</b>`:''}</span></div>`
  // v20.99 owner 27.12 (photo POS-58): «KULLERIGA Valmis 13:1». Windows prints weight 900 as Arial Black, wider than the Arial of the tests:
  // the row wraps now, so on 58 mm the time goes to its own line and is never cut; on 80 mm it stays one line.
   :`<div class="meta"><span class="type">${type}</span>${due?`<span class="due">Valmis <b>${esc(due)}</b></span>`:''}</div>`)+
  allergy+
  (details.note?`<div class="note"><span>MÄRKUS</span><p>${esc(String(details.note).slice(0,1000))}</p></div>`:'')+ // v19.47 (1): before the products
  (entries?entries:'<p>Kontrolli tooteid originaaltellimusest.</p>')+
  (info2?`<div class="rule"></div>${info2}`:'')+
  total+
  (name||m?`<div class="stub">${name?`<div class="sn">${esc(name)}</div>`:''}<div class="st">${details.dineIn?'KOHAPEAL':details.serving==='delivery'?'KULLER':'KAASA'}${m?` · <small>${esc(m[1])}</small>${esc(m[2])}`:''}</div></div>`:'')+ // v19.47 (11), v19.60 (5): tear-off for the box — name, KULLER/KAASA, number
  googleQr()+ // v19.96: only where the owner switched it on (Robinsoni OS → Seaded → Google’i hinnang)
  `</main></body></html>`; // v18.84 (6): no "* * *" tail, the ticket ends with the last line
}
function print(details,automatic,kind){kind=kind||(automatic?'auto':'manual');const mon=window.PPPrintMonitor;if(!details||!Array.isArray(details.items)){msg('Tellimuse andmed pole saadaval.');return false;}
 // v18.65 owner: «всеравно диалоговое окно вылезает». While the Windows print agent answers, no device opens the Chrome
 // print dialog for a ticket (auto print, monitor "print now", queue button, test): the ticket goes to the agent instead.
 // Only the kitchen page's own fallback jobs (viaHub = taken from the queue for Chrome) still print here.
 if(!details.viaHub&&window.PP1862&&typeof window.PP1862.on==='function'&&(window.PP1862.on()||(typeof window.PP1862.recent==='function'&&window.PP1862.recent()&&!(window.PP1822&&window.PP1822.state&&window.PP1822.state().station)))&&window.PP1822&&typeof window.PP1822.send==='function'){try{window.PP1822.send(details,kind);msg('Tšekk saadeti köögi printerisse.');return true;}catch(_){/* fall through to the old way */}}
 // v18.21 owner: "окно вылезло всеравно" — print from a hidden frame inside the page, so no extra window stays open
 // (with Chrome --kiosk-printing the ticket now prints with no window at all). The old pop-up stays as a fallback.
 let w=null,frame=null;
 try{frame=document.createElement('iframe');frame.setAttribute('aria-hidden','true');frame.tabIndex=-1;frame.title='Peetri Pizza tšekk';frame.style.cssText='position:fixed;left:0;bottom:0;width:2px;height:2px;border:0;opacity:0;pointer-events:none;z-index:-1';document.body.append(frame);w=frame.contentWindow;}catch(_){try{frame&&frame.remove()}catch(__){}frame=null;w=null;}
 if(!w){try{w=window.open('','_blank','width=460,height=700');}catch(_){/* Popup blocked */}}
 if(!w){addJournal(details,'blocked');try{mon?.failed(details,kind,'blocked')}catch(_){}msg('Brauser blokeeris hüpikakna. Ava Seaded ja prindi käsitsi.');return false;}
 const drop=()=>{try{frame?frame.remove():w.close()}catch(_){}};
 try{w.document.open();w.document.write(html(details,kind));try{mon?.opened(details,kind,w)}catch(_){}w.document.close();if(!frame)w.focus();
  try{w.addEventListener('afterprint',()=>setTimeout(drop,1500));}catch(_){}setTimeout(drop,120000);
  setTimeout(()=>{try{w.focus();w.print()}catch(e){/* Browser may prohibit background print */}},350);
 addJournal(details,'dialog');msg(automatic?'Printimisdialoog käivitatud. Kontrolli printerit.':'Printimisdialoog avatud. Kontrolli printerit.');return true;
 }catch(_){drop();addJournal(details,'error');try{mon?.failed(details,kind,'failed')}catch(__){}msg('Printimist ei saanud käivitada.');return false;}
}
function fromRaw(id){const raw=(window.pp153RawLiveOrders||[]).find(o=>o?.id===id);if(raw)return {id:raw.id,number:raw.number,status:raw.status,created:raw.created,customerName:raw.customerName||'',customerPhone:raw.customerPhone||'',customerAddress:raw.customerAddress||'',addressNote:raw.addressNote||'',dineIn:!!raw.dineIn,deadline:raw.deadline||0,preorder:!!raw.preorder,startAt:Number(raw.startAt)||0,payment:raw.payment||'',serving:raw.serving||'',note:raw.note||raw.notes||'',items:raw.items||[]};const snap=window.pp145LatestSnapshot?.orders?.find(o=>o.id===id);return snap?{...snap,customerName:'',serving:'',note:''}:null;}
function enqueue(o){if(!queue.some(q=>q.id===o.id)){queue.push({id:o.id,number:String(o.number||'')});queue=queue.slice(-50);write(queueKey,queue);}renderJournal();}
// v17.14: Smart Print Monitor (print-monitor-v1714.js) asks before a duplicate and keeps the shared log.
window.PPPrint169={printManual(details){const mon=window.PPPrintMonitor;if(mon&&details&&details.id){mon.manual(details,kind=>print(details,false,kind));return;}print(details,false)},print(details,kind){return print(details,false,kind)},html,fromRaw:id=>fromRaw(id),pendingCount(){return queue.length},queue(){return queue.slice()},printQueued(){$('pp169-print-queue')?.click()}};
$('pp169-auto-print').checked=prefs.auto;$('pp169-paper').value=String(prefs.width);$('pp169-printer-label').value=prefs.label||'';
function savePrefs(){prefs.auto=$('pp169-auto-print').checked;prefs.width=Number($('pp169-paper').value)===58?58:80;prefs.label=String($('pp169-printer-label').value).slice(0,60);write(prefsKey,prefs);msg(prefs.auto?'Automaatne printimine on sisse lülitatud. Brauser võib nõuda käsitsi kinnitust.':'Automaatne printimine on välja lülitatud.');}
for(const id of ['pp169-auto-print','pp169-paper','pp169-printer-label'])$(id)?.addEventListener(id==='pp169-printer-label'?'input':'change',savePrefs);
$('pp169-print-queue')?.addEventListener('click',()=>{if(!queue.length){msg('Ootel printimisi ei ole.');return;}const first=queue[0],details=fromRaw(first.id);if(!details){msg('Ootel tellimuse andmed puuduvad. Ava LIVE ja proovi uuesti.');return;}if(print(details,false,'manual')){queue.shift();write(queueKey,queue);renderJournal();if(queue.length)msg(`Prindid ükshaaval. Järgmisi tellimusi: ${queue.length}`);}});
$('pp169-clear-print-log')?.addEventListener('click',()=>{if(!confirm('Tühjendada selle seadme printimiskatsete logi? Ootel järjekorda ei kustutata.'))return;journal=[];write(logKey,journal);renderJournal();msg('Printimislogi tühjendatud.');});
window.addEventListener('pp150:live-stopped',()=>{baseline=false;});
window.addEventListener('pp150:live-synced',()=>{
 if(!document.body.classList.contains('live-active')||document.body.classList.contains('live-connection-error'))return;
 const all=(window.pp153RawLiveOrders||[]).filter(o=>o&&typeof o.id==='string'&&/^live-[a-f0-9]{24}$/.test(o.id));
 const now=Date.now(),unseen=all.filter(o=>o.status==='new'&&!seen[o.id]);
 for(const o of all)seen[o.id]=now;clean();
 if(!baseline){baseline=true;return;} // First sync only establishes a baseline; never bulk-print old orders.
 if(!prefs.auto||!unseen.length)return;
 if(document.hidden){for(const o of unseen)enqueue(o);msg('Uued tellimused on printimise järjekorras.');return;}
 const mon=window.PPPrintMonitor;
 for(const o of unseen){if(mon){mon.claimAuto(o).then(go=>{if(go&&!print(fromRaw(o.id)||o,true,'auto'))enqueue(o);});continue;}if(inFlight){enqueue(o);continue;}inFlight=true;if(!print(fromRaw(o.id)||o,true))enqueue(o);inFlight=false;}
});
renderJournal();msg('Automaatne printimine: '+(prefs.auto?'sees':'väljas')+'. Printer valitakse brauseris.');
})();
