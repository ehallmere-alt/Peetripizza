'use strict';
const $ = id => document.getElementById(id);
const now = Date.now();
// v19.0.1 owner 14.12: «Демо данные устарели» — the OFFLINE example orders look like today's LIVE ones:
// full number YYMMDD-N (today), kuller with address and note, «+ X» / «2x X» / «− sibul», dip and drinks as own lines,
// kebabirull / kebabitasku (RULL/TASKU), gluteenivaba, juustuäär. Same item text format as api/live-normalize-v150.php.
const pp1901Day=()=>{try{const k=new Date().toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});if(/^\d{4}-\d\d-\d\d$/.test(k))return k.slice(2).replace(/-/g,'');}catch(_){}const d=new Date();return String(d.getFullYear()%100).padStart(2,'0')+String(d.getMonth()+1).padStart(2,'0')+String(d.getDate()).padStart(2,'0');};
const pp1901Num=n=>pp1901Day()+'-'+n;
const DEFAULT_ORDERS = [
 {id:'demo-201',number:pp1901Num(14),status:'new',customerName:'Mari Tamm',customerPhone:'+372 5123 4567',customerAddress:'Sõle 25-12, Tallinn',addressNote:'2. trepikoda, kood 45',note:'Uksekell ei tööta, palun helistage',items:[['Peetri Pepperone (large) — Põhi: thin; Ilma: sibul; Lisandid: 2x pepperoni, jalapeno',1],['Margherita (small) — Põhi: thick; Äär: juustuäär',1],['Dipikaste Küüslauk',2],['Coca-Cola 0,5l',2]],amount:38.80,created:now-2*60000,minutes:20,serving:'delivery',payment:'card'},
 {id:'demo-202',number:pp1901Num(13),status:'active',customerName:'Jaan',customerPhone:'+372 5555 0101',items:[['Mafioso (family) — Põhi: thin; Juust: Pehme mozzarella; Lisandid: Šampinjonid',1],['Margherita (large) — Põhi: gluten free',1],['Kebabirull veisega suur',1],['Fanta 0,5l',1]],amount:41.70,created:now-10*60000,minutes:20,serving:'takeAway',payment:'card'},
 {id:'demo-203',number:pp1901Num(12),status:'done',customerName:'Liis',customerPhone:'+372 5333 2211',items:[['Pepperoni (large) — Põhi: thick',1],['Kebabitasku kanaga',1],['Dipikaste Ranch',1],['Vesi 0,5l',1]],amount:27.40,created:now-18*60000,completed:now-3*60000,minutes:20,serving:'takeAway',payment:'online'}
];
const safeLoad=(key,fallback)=>{try{const v=JSON.parse(localStorage.getItem(key));return v??fallback}catch{return fallback}};
let filter='all';
let orderQuery='';
let orderSort='urgent';
let compact=!!safeLoad('pp-compact-v11',false);
let showHistory=false;
let urgentOnly=false;
let historyQuery='';
let historySort='newest';
let overviewExpanded=!!safeLoad('pp-overview-expanded-v22',false);
let focusMode=!!safeLoad('pp-focus-v15',false);
// v18.18: exactly one DEMO order in each status, independent of LIVE/JSON.
const demoKey='pp-demo-showcase-v1901'; // v19.0.1: new key so tablets drop the old example orders. Before: v18.46.1: example names without the DEMO tag (owner: offline). v18.46: new key so tablets get the new example orders
let orders=safeLoad(demoKey,structuredClone(DEFAULT_ORDERS));
// v18.20: cheese crust (juustuäär) exists only on thick dough — fix DEMO orders saved by 18.18/18.19.
if(Array.isArray(orders))for(const o of orders)if(o&&Array.isArray(o.items))o.items=o.items.map(it=>Array.isArray(it)&&/juustuäär/i.test(String(it[0]))?[String(it[0]).replace(/Põhi:\s*(thin|whole grain)/i,'Põhi: thick'),it[1]]:it);
let demoSequence=Number(safeLoad('pp-demo-seq-v1818',0))||0;
function keepDemoThree(preferredId=''){
 const statuses=['new','active','done'];
 const chosen=[];
 for(const status of statuses){
  const match=orders.find(o=>o&&o.status===status&&o.id===preferredId)||orders.find(o=>o&&o.status===status&&o.id!==preferredId);
  if(match){chosen.push(match);continue;}
  const base=DEFAULT_ORDERS.find(o=>o.status===status);
  const serial=++demoSequence;
  const offset=status==='new'?2:status==='active'?10:18;
  chosen.push({...structuredClone(base),id:'demo-show-'+serial,number:pp1901Num(serial+14),created:Date.now()-offset*60000,...(status==='done'?{completed:Date.now()-3*60000}:{})});
 }
 orders=chosen;
 try{localStorage.setItem('pp-demo-seq-v1818',JSON.stringify(demoSequence))}catch(_){}
}
keepDemoThree();
// v18.46.5: example orders saved on an earlier day showed "HILJA +947 min" in OFFLINE. Orders older than 25 min (would show HILJA) move to now (same order, fresh times).
{const t=Date.now(),off={new:2,active:10,done:18};
 for(const o of orders){if(!o||!/^demo-/.test(String(o.id))||!(Number(o.created)<t-25*60000))continue;
  let d=(t-(off[o.status]||5)*60000)-Number(o.created);
  // v18.46.7: a ready example must not get a ready time in the future (showed "VALMIS 15:37" at 15:34)
  if(Number(o.completed)>0&&Number(o.completed)+d>t-3*60000)d-=Number(o.completed)+d-(t-3*60000);
  for(const k of ['created','completed','deadline','due','readyAt','acceptedAt'])if(Number(o[k])>0)o[k]=Number(o[k])+d;}}
// v19.0.1: an example number from an earlier day gets today's date (261213-14 → 261214-14).
for(const o of orders)if(o&&/^demo-/.test(String(o.id))&&/^\d{6}-\d+$/.test(String(o.number)))o.number=pp1901Day()+String(o.number).slice(6);
try{localStorage.setItem(demoKey,JSON.stringify(orders))}catch(_){}
let previewOrders=null;
const shownOrders=()=>previewOrders===null?orders:previewOrders;
// DEMO data is available for the short Valmis accessory reminder without exposing LIVE data.
window.PP1825GetDemo=id=>!document.body.classList.contains('live-active')&&previewOrders===null?orders.find(o=>String(o.id)===String(id)):null;
const isPreview=()=>previewOrders!==null;
let minutes=Math.max(5,Math.min(120,Number(safeLoad('pp-minutes-v1',20))||20));
let sound=!!safeLoad('pp-sound-v1',false);
let couriers=safeLoad('pp-couriers-v1',['Kuller 1','Kuller 2']);
// Toodete saadavus is local demo state; none of these entries update the upstream menu.
/* v18.1: product names of the public Peetri Pizza menu (the site uses one menu for every pizzeria, Kolde Selver included;
   names checked 17.11.2026). Toppings are menu ingredients, not a live add-on feed. All toggles stay LOCAL ONLY. */
const PRODUCT_CATALOG=[
 ['Pitsad',"Margherita"],
 ['Pitsad',"Pepperoni"],
 ['Pitsad',"Peetri Pizza"],
 ['Pitsad',"Mafioso"],
 ['Pitsad',"Cananas"],
 ['Pitsad',"Primavera Verde"],
 ['Pitsad',"Macho Pizza"],
 ['Pitsad',"Crazy Pepperoni"],
 ['Pitsad',"Oma Pizza"],
 ['Pitsad',"Francescana"],
 ['Pitsad',"Margherita singiga"],
 ['Pitsad',"Investor Pets"],
 ['Pitsad',"Laste eine"],
 ['Pitsad',"Fitlap Pizza tuunikalaga"],
 ['Pitsad',"Fitlap Pizza rostbiifiga"],
 ['Pitsad',"Fitlap Pizza kanaga"],
 ['Pitsad',"Marcello Pizza"],
 ['Pitsad',"Vegetariana"],
 ['Pitsad',"Pizza Picante"],
 ['Pitsad',"Topolino"],
 ['Pitsad',"Romana"],
 ['Pitsad',"Peetri Pepperone"],
 ['Pitsad',"Kebab"],
 ['Pitsad',"Hawaij Pizza"],
 ['Pitsad',"Frutti Di Mare"],
 ['Pitsad',"Bolognese"],
 ['Pitsad',"Siciliana"],
 ['Pitsad',"Americana"],
 ['Pitsad',"Al Tonno"],
 ['Pitsad',"Pool Cananas pool Margherita"],
 ['Lisandid',"Juust"],
 ['Lisandid',"Mozzarella"],
 ['Lisandid',"Pepperoni"],
 ['Lisandid',"Sink"],
 ['Lisandid',"Peekon"],
 ['Lisandid',"Šampinjonid"],
 ['Lisandid',"Ananass"],
 ['Lisandid',"Jalapeno"],
 ['Lisandid',"Sibul"],
 ['Lisandid',"Paprika"],
 ['Lisandid',"Oliivid"],
 ['Lisandid',"Suitsukana"],
 ['Lisandid',"Rukola"],
 ['Lisandid',"Kirsstomat"],
 ['Lisandid',"Hakkliha"],
 ['Lisandid',"Salaami"],
 ['Lisandid',"Krevetid"],
 ['Lisandid',"Tuunikala"],
 ['Lisandid',"Rostbiif"],
 ['Lisandid',"Brokkoli"],
 ['Lisandid',"Küüslauk"],
 ['Lisandid',"Sinihallitusjuust"],
 ['Lisandid',"Pehme mozzarella"],
 ['Lisandid',"Päikesekuivatatud tomat"],
 ['Lisandid',"Marineeritud sibul"],
 ['Lisandid',"Hapukurk"],
 ['Lisandid',"Mais"],
 ['Lisandid',"Kitsejuust"],
 ['Lisandid',"Tex-mex kaste"],
 ['Lisandid',"Valge kaste"],
 ['Joogid',"Coca Cola"],
 ['Joogid',"Coca-Cola Zero"],
 ['Joogid',"Fanta"],
 ['Joogid',"Fuzetea Lemon"],
 ['Joogid',"Fuzetea Peach"],
 ['Joogid',"Fuzetea green"],
 ['Joogid',"Neptunas mulliga"],
 ['Joogid',"Neptunas mullita"],
 ['Joogid',"Red Bull"],
 ['Joogid',"Sprite"],
 ['Joogid',"Vesi"]
];
const oldProductState=safeLoad('pp-products-v1',[]);
const savedProducts=Array.isArray(oldProductState)?oldProductState:[];
// v18.1: same name can be a pizza and a topping (Pepperoni) — match category + name; names used before 18.1 keep their state.
const PRODUCT_OLD_NAMES={'Hawaij Pizza':'Hawaii','Šampinjonid':'Seened','Jalapeno':'Jalapeño','Coca Cola':'Coca-Cola 0,5 l','Coca-Cola Zero':'Coca-Cola Zero 0,5 l','Fanta':'Fanta 0,5 l','Sprite':'Sprite 0,5 l','Vesi':'Vesi 0,5 l'};
let products=PRODUCT_CATALOG.map(([category,name])=>{
 const was=category==='Lisandid'&&name==='Pepperoni'?'Pepperoni lisand':(PRODUCT_OLD_NAMES[name]||name);
 const old=savedProducts.find(p=>p&&p.category===category&&p.name===name)||savedProducts.find(p=>p&&typeof p.name==='string'&&p.name===was&&(p.category===undefined||p.category===category));
 return {category,name,available:old?!!old.available:true};
});
// v18.2: Tooted opens on the last chosen category (first time: Pitsad), so the list is not 71 tiles long.
let productCategory=(()=>{const v=safeLoad('pp-products-cat-v182','Pitsad');return ['Kõik','Pitsad','Fit Lap','Pastad','Kebabirull','Kebabitasku','Lisandid','Kastmed','Magus','Joogid'].includes(v)?v:'Pitsad'})();
let productQuery='';
let productStatus='Kõik';
let productUndo=null;
let productUndoTimer=null;
const saveProducts=()=>localStorage.setItem('pp-products-v1',JSON.stringify(products));
const save=()=>localStorage.setItem(demoKey,JSON.stringify(orders));
// One-step reversible demo workflow. Never applies to imported JSON or a remote system.
let lastDemoChange=null;
let undoTimeout=null;
function clearUndo(){lastDemoChange=null;clearTimeout(undoTimeout);const bar=$('undoBar');if(bar)bar.hidden=true;}
function offerUndo(order,before,label){
 clearUndo();
 lastDemoChange={id:order.id,before:{...before},afterStatus:order.status,snapshot:before.snapshot};
 $('undoText').textContent=label+' · 15 sek jooksul saab tagasi võtta';
 $('undoBar').hidden=false;
 undoTimeout=setTimeout(clearUndo,15000);
}
function undoDemoChange(){
 if(!lastDemoChange||isPreview())return clearUndo();
 const record=lastDemoChange;
 const current=orders.find(o=>o.id===record.id);
 if(!current||current.status!==record.afterStatus)return clearUndo();
 if(Array.isArray(record.snapshot))orders=record.snapshot;
 else Object.assign(current,record.before);
 keepDemoThree();save();clearUndo();renderOrders();renderAux();toast('Viimane muudatus tühistatud');
}

const pad=n=>String(n).padStart(2,'0');
const timeString=d=>window.PPHM?PPHM(d):`${pad(d.getHours())}:${pad(d.getMinutes())}`;
const money=n=>new Intl.NumberFormat('et-EE',{style:'currency',currency:'EUR'}).format(n);
function escapeHtml(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
function toast(text){$('toast').textContent=text;$('toast').classList.add('show');clearTimeout(toast.timer);toast.timer=setTimeout(()=>$('toast').classList.remove('show'),2500)}
function beep(){if(!sound)return;window.PPSound?.play('new')}
function updateSourceUI(){if(document.body.classList.contains('live-active')){$('returnDemo').hidden=false;$('demoAdd').style.display='none';$('kitchenTip').textContent='LIVE: tellimused pärinevad API-st. Köögis muudetud olekud EI JÕUA kliendini ega ametlikku süsteemi.';return;}const p=isPreview();if(p&&lastDemoChange)clearUndo();$('modePill').textContent=p?'JSON EELVAADE':'DEMO';$('connectionText').textContent=p?'JSON eelvaade':'Demorežiim';$('dataSourceLabel').textContent=p?'● KOHALIK JSON · AINULT LUGEMISEKS':'● DEMOANDMED';$('returnDemo').hidden=!p;$('demoAdd').style.display=p?'none':'';$('bottomMessage').textContent=p?'Kohalik JSON eelvaade, mitte reaalajas API':'Demorežiim aktiivne';$('kitchenTip').textContent=p?'Kohalik JSON-fail: üksnes vaatamiseks. Algset süsteemi ei muudeta.':'Demo: tellimuste olek muutub ainult selles brauseris.';document.querySelector('#statisticsPage .help').textContent=p?'Statistika põhineb ainult imporditud JSON-andmetel, mitte reaalajas API-l.':'Statistika põhineb demoandmetel ning selle brauseri tegevusel.';}
const filtered=list=>list.filter(o=>(filter==='all'||o.serving===filter)&&(!urgentOnly||remaining(o).late||orderDeadline(o)-Date.now()<5*60000)&&(!orderQuery||String(o.number).toLocaleLowerCase('et-EE').includes(orderQuery)||o.items.some(i=>String(i[0]).toLocaleLowerCase('et-EE').includes(orderQuery))));
function sortedOrders(list){return [...list].sort((a,b)=>orderSort==='newest'?b.created-a.created:orderSort==='oldest'?a.created-b.created:(a.created+a.minutes*60000)-(b.created+b.minutes*60000));}
function updateLateNotice(){const late=shownOrders().filter(o=>(o.status==='new'||o.status==='active')&&remaining(o).late).length;const el=$('lateNotice');if(!el)return;el.textContent=late?`${late} hilinenud tellimust`:'Kõik graafikus';el.classList.toggle('has-late',late>0);}

const pending=()=>shownOrders().filter(o=>o.status==='new');const active=()=>shownOrders().filter(o=>o.status==='active');
function countMetrics(){const n=pending().length,a=active().length,done=shownOrders().filter(o=>o.status==='done').length;$('metricNew').textContent=n;$('metricActive').textContent=a;$('metricDone').textContent=done;$('metricAvg').innerHTML=`${minutes} <em>min</em>`;$('newCount').textContent=n;$('activeCount').textContent=a;$('navCount').textContent=n;}
function orderDeadline(o){const exact=Number(o.deadline);return Number.isFinite(exact)&&exact>0?exact:(o.created+o.minutes*60000);}
function remaining(o){const target=orderDeadline(o);const delta=Math.max(0,Math.ceil((target-Date.now())/1000)); // v18.69 owner: no lateness anywhere; past the time the timer stays at 00:00
 return {text:`${pad(Math.floor(delta/60))}:${pad(delta%60)}`,late:false}}
// Safe kitchen presentation: notes are displayed as text, never executable HTML.
function kitchenNote(o){
 const value=o.note??o.notes??o.comment??o.customerNote??'';
 return typeof value==='string'?value.trim().slice(0,1000):'';
}
function kitchenQty(q){const n=Number(q);return Number.isFinite(n)&&n>=0?Math.min(n,999):0;}
// v17.8: one parser for card, print, Väljastus and Statistika (window.PPOrderInfo).
function pp178Parse(raw){
 const text=String(raw||'').trim();
 const cut=text.indexOf(' — ');
 const main=cut<0?text:text.slice(0,cut);
 const details=cut<0?'':text.slice(cut+3);
 const segments=details.split(';').map(v=>v.trim()).filter(Boolean);
 const extras=segments.filter(v=>/^Lisandid\s*:/i.test(v)).map(v=>v.replace(/^Lisandid\s*:/i,'').trim()).flatMap(x=>x.split(',')).map(x=>x.trim()).filter(Boolean);
 const specs=segments.filter(v=>!/^Lisandid\s*:/i.test(v));
 // Codes are assigned only when BOTH size and dough type are explicit.
 const sizeMatch=main.match(/\((large|small|family|medium)\)\s*$/i);
 const size=sizeMatch?sizeMatch[1].toLowerCase():null;
 const base=specs.find(v=>/^Põhi\s*:/i.test(v));
 const dough=base?base.replace(/^Põhi\s*:/i,'').trim().toLowerCase():null;
 const codes={large:{thin:'SÕ',thick:'SP'},small:{thin:'VÕ',thick:'VP'},family:{thin:'Pere Õ',thick:'Pere P'},medium:{thin:'KÕ',thick:'KP'}}; // v17.14/17.15: pere (family) = "Pere Õ" / "Pere P" (owner's wording), keskmine = KÕ/KP
 const fit=!!dough&&/whole[\s_-]*grain|wholegrain|täistera|fitlap/i.test(dough); // v17.34: whole grain = "Fitlap": size code only, FITLAP chip stays
 const gf=!!dough&&/glut|gluteen/i.test(dough); // v18.46 owner: gluten-free is only large — shown like whole grain: "Suur gluteenivaba"
 const code=(codes[size]&&codes[size][dough])||((fit||gf)&&size?{large:'S',small:'V',family:'Pere',medium:'K'}[size]||null:null);
 const name0=code?main.replace(/\s*\((large|small|family|medium)\)\s*$/i,'').trim():main;
 const name=/^kana[\s-]*pesto$/i.test(name0)?'Fit Lap Kanaga':name0; // v17.55: owner's name for Kana-pesto
 const badge=gf&&size?'Gluteenivaba':fit&&size?{large:'Suur täistera',small:'Väike täistera',family:'Pere täistera',medium:'Keskmine täistera'}[size]||null:null; // v17.55: card badge for whole grain
 const words={large:'suur',small:'väike',family:'pere',medium:'keskmine',thin:'õhuke',thick:'panni'}; // v18.20 owner: thick dough is called "panni"
 const codeTitle=code?(gf?'gluteenivaba':fit?`${words[size]||size} · fitlap`:`${words[size]||size} · ${words[dough]||dough}`):'';
 // Show only what differs from the standard pizza; "regular" adds nothing for the cook.
 const mods=[];
 for(const v of (code&&!fit&&!gf?specs.filter(v=>!/^Põhi\s*:/i.test(v)):specs)){
  const m=v.match(/^([^:]+):\s*(.*)$/);const label=m?m[1].trim():'';const val=(m?m[2]:v).trim();const low=val.toLowerCase();
  if(!val||/^(regular|tavaline|normal|standard|default)$/i.test(low))continue;
  if(label==='½'){mods.push(['½ '+val,'info pp19210-half']);continue;} // v19.21: one half of a «Half and half» pizza (api/live-normalize)
  if(/^juust$/i.test(label)){
   if(/^(none|no|without|ilma|0)$/.test(low)){mods.push(['ILMA JUUSTUTA','warn']);continue;}
   if(/^(extra|double|topelt|lisa|more)$/.test(low)){mods.push(['JUUST','warn']);continue;}
   if(/^(light|less|vähe|vähem)$/.test(low)){mods.push(['VÄHEM JUUSTU','warn']);continue;}
  }
  if(/^põhi$/i.test(label)&&/glut|gluteen/i.test(low)){if(!code)mods.push(['GLUTEENIVABA','warn']);continue;} // v18.47 owner: gluten-free dough as its own yellow chip
  if(/^põhi$/i.test(label)){if(fit&&code)continue;mods.push([fit?'TÄISTERA':(words[low]||val)+' põhi','info']);continue;} // v17.55: whole grain is in the badge // v17.34: owner calls whole grain dough "Fitlap"
  if(/^äär$/i.test(label)){mods.push([/^(cheese|juust|juustu)\b/i.test(low)?'Juustuäär':val.charAt(0).toUpperCase()+val.slice(1),'warn']);continue;} // v18.20 owner: site sends "Äär: Cheese" = juustuäär // v17.35: "Äär: juustuäär" -> "Juustuäär"
  if(/^pakend$/i.test(label)){mods.push([/brand|bränd/i.test(val)?'Brändikarp':'Pakend: '+val,/brand|bränd/i.test(val)?'info pp1760-brand':'info']);continue;}
  mods.push([label?label+': '+val:val,'warn']);
 }
 const pack=(text.match(/Pakend\s*:\s*([^;]+)/i)||[])[1]||'';
 const boxLabel={small:'VÄIKE',medium:'KESKMINE',large:'SUUR',family:'PERE'}[size]||null;
 // v19.92: a kebab roll / pocket / pasta is not a pizza — no pizza box for it (the site sends its size too, so it got «KARBID 1× SUUR»)
 const box=!boxLabel||(!code&&/kebab\w*\s*-?\s*(rull|tasku)|pasta/i.test(main))||/^(none|no|ilma|puudub|ei)$/i.test(pack.trim())?null:(/brand|bränd/i.test(pack)?'BRÄNDI '+boxLabel:boxLabel);
 return {name,code,codeTitle,mods,extras,size,box,badge,gf};
}
const PP178_BOX_ORDER=['VÄIKE','KESKMINE','SUUR','PERE','BRÄNDI VÄIKE','BRÄNDI KESKMINE','BRÄNDI SUUR','BRÄNDI PERE'];
// [[label,count],...] sorted; [] when no pizza boxes; null when eaten in the pizzeria.
function pp178BoxCounts(o){
 if(o&&o.dineIn)return null;
 const count=new Map();
 for(const it of (Array.isArray(o?.items)?o.items:[])){const [raw,qty]=Array.isArray(it)?it:[it?.name,it?.quantity];const b=pp178Parse(raw).box;if(b)count.set(b,(count.get(b)||0)+kitchenQty(qty??1));}
 return [...count].sort((a,b)=>PP178_BOX_ORDER.indexOf(a[0])-PP178_BOX_ORDER.indexOf(b[0]));
}
// v18.76 owner 12.12: «Кебаби руль тоже сделай как пиццы» — kebab roll / kebab pocket / pasta get a short code chip
// (RULL / TASKU / PASTA, size word under it) and stay a product line like a pizza. Not a pizza: no pizza count, no box.
function pp1876Food(raw){
 const main=String(raw||'').split(' — ')[0].trim();
 if(!main||pp178Parse(raw).code)return null;
 if(/dip|kaste|sauce|cola|pepsi|vesi|water|mahl|juice|jook/i.test(main))return null;
 const code=/kebab\w*\s*-?\s*rull/i.test(main)?'RULL':/kebab\w*\s*-?\s*tasku/i.test(main)?'TASKU':/pasta/i.test(main)?'PASTA':null;
 if(!code)return null;
 // v19.70 owner 20.12 «Rull тоже есть маленький и большой»: the site's size comes as «(small)» / «(large)» (live-normalize adds it
 // in brackets) — the brackets go too, so the name is no longer «Kebabirull kanaga ()». medium = KESKMINE.
 const sz=main.match(/\(?\s*\b(suur|väike|vaike|keskmine|large|small|medium)\b\s*\)?/i);
 const title=sz?(/^(suur|large)$/i.test(sz[1])?'SUUR':/^(keskmine|medium)$/i.test(sz[1])?'KESKMINE':'VÄIKE'):'';
 let name=sz?main.replace(sz[0],' '):main; // the size is in the chip; the name stays as the site writes it
 name=name.replace(/\s{2,}/g,' ').replace(/^[\s,–-]+|[\s,–-]+$/g,'')||main;
 return {code,title,name};
}
// v21.0 owner 27.12: «сначала по списку там где много, потом по одной» — one order of lines for every card and the ticket:
// pizzas first, the biggest quantity on top, then (as since 17.34) big before small and by name. The order's own data is not touched.
function pp2100Rank(it){
 const raw=Array.isArray(it)?it[0]:it?.name,n=Number(Array.isArray(it)?it[1]:it?.quantity),p=pp178Parse(raw);
 return [p.size||p.code?0:1,-(Number.isFinite(n)&&n>0?n:1),{family:0,large:1,medium:2,small:3}[p.size]??9,String(p.name||raw||'').toLowerCase()];
}
function pp2100Cmp(x,y){for(let i=0;i<x.length;i++){if(x[i]<y[i])return -1;if(x[i]>y[i])return 1;}return 0;}
function pp2100Order(items){return (Array.isArray(items)?items:[]).map((it,i)=>[[...pp2100Rank(it),i],it]).sort((a,b)=>pp2100Cmp(a[0],b[0])).map(x=>x[1]);}
window.PPOrderInfo={rank:pp2100Rank,cmp:pp2100Cmp,order:pp2100Order,parse:pp178Parse,boxes:pp178BoxCounts,boxOrder:PP178_BOX_ORDER,food:pp1876Food};
function kitchenProductLabel(raw){
 const {name,code,codeTitle,mods,extras,badge,gf}=pp178Parse(raw);
 const food=code?null:pp1876Food(raw);
 // v19.92: kebab / pasta keep their changes on the screen too («− tomat», «+ juust», «⇄ kaste»): before only the ticket had them.
 // Their dough is not a choice, so «õhuke põhi» is not shown.
 const own=food?mods.filter(([t])=>!/ põhi$/i.test(t)):mods;
 const changes=`${own.length?`<span class="pp94-specs pp177-mods">${own.map(([t,k])=>`<em class="pp177-mod pp177-mod-${k}">${escapeHtml(t)}</em>`).join('')}</span>`:''}${extras.length?`<span class="pp94-extras pp177-extras"><b>+ LISA</b>${extras.map(x=>`<em>${escapeHtml(x)}</em>`).join('')}</span>`:''}`;
 if(food)return `<strong class="pp94-pizza"><span class="pp1876-code" data-food="${food.code}"${food.title?'':' data-one="1"'}><b>${escapeHtml(food.code)}</b>${food.title?`<small>${escapeHtml(food.title)}</small>`:''}</span> <span class="pp177-name">${escapeHtml(food.name)}</span></strong>${changes}`;
 return `<strong class="pp94-pizza">${code?`<span class="pp119-code pp177-code${badge?' pp1755-fit':''}${gf?' pp1846-gf':''}${gf&&badge?' pp19250-gfcode':''}" data-size="${code[0]}" data-dough="${gf?'G':code.slice(-1)}" title="${escapeHtml(codeTitle+' põhi')}"><b>${gf&&badge?escapeHtml(code):escapeHtml(badge||code)}</b><small>${escapeHtml(codeTitle)}</small>${gf&&badge?'<i class="pp19250-gf">GLUTEENIVABA</i>':''}</span> `:''}<span class="pp177-name">${escapeHtml(name)}</span></strong>${changes}`;
}
// v17.7: which pizza boxes this order needs (from pizza size + "Pakend" in the order).
function pp177Boxes(o,items){
 const list=pp178BoxCounts({...o,items});
 if(list===null)return '<div class="pp177-boxes pp177-dinein"><b>🍽 KOHAPEAL</b><span>karpi pole vaja</span></div>';
 if(!list.length)return '';
 return `<div class="pp177-boxes"><b>📦 KARBID</b>${list.map(([k,n])=>`<em data-box="${escapeHtml(k)}"><strong>${n}×</strong> ${escapeHtml(k)}</em>`).join('')}</div>`;
}
function card(o){
 const timer=remaining(o),remainingMs=orderDeadline(o)-Date.now();
 const totalMs=Math.max(1,o.minutes*60000),progress=Math.max(0,Math.min(100,100-remainingMs/totalMs*100));
 const urgency=timer.late?'late':remainingMs<5*60000?'soon':'normal';
 const serving=o.serving==='delivery'?'KULLERIGA':'KAASA';
 const note=kitchenNote(o);
 const customerName=typeof o.customerName==='string'?o.customerName.trim().slice(0,90):'';
 const phone=typeof o.customerPhone==='string'?o.customerPhone.replace(/[^0-9+ -]/g,'').trim().slice(0,20):'';
 const items=Array.isArray(o.items)?o.items:[];
 const dueTime=timeString(new Date(orderDeadline(o)));
 const dueCaption=o.deadlineSource==='official'?'Valmimisaeg':'Hinnanguline aeg';
 const stage=o.status==='new'?'pp118-new':'pp118-active';
 const urgencyLabel=timer.late?'⏱ HILJA':urgency==='soon'?'⏱ KIIRE':'⏱ JÄÄNUD';
 return `<article class="ordercard card-v15 pp110-card pp117-ticket pp118-ticket ${stage} urgency-${urgency} ${o.status==='new'?'urgent':''}" data-order-id="${escapeHtml(o.id)}">
  <div class="cardtop pp117-ticket-header">
   <div class="orderid pp117-ticket-identity">
    <strong class="pp92-customer pp120-customer-first ${customerName?'':'pp111-name-missing'}">${customerName?escapeHtml(customerName):'Nimi puudub'}</strong>
    <div class="pp117-identity-line"><span class="order-number" title="Tellimuse number Peetri Pizza süsteemis">#${escapeHtml(o.number)}</span><span class="pp118-serving ${o.serving==='delivery'?'pp118-delivery':'pp118-takeaway'}">${o.dineIn?'🍽 KOHAPEAL':(o.serving==='delivery'?'🚗 ':'🛍 ')+serving}</span><small class="pp110-order-meta pp118-order-time" title="Tellimus saabus">saabus ${timeString(new Date(o.created))}</small>${phone?`<a class="pp177-phone" href="tel:${escapeHtml(phone.replace(/ /g,''))}" title="Kliendi telefon">📞 ${escapeHtml(phone)}</a>`:''}<span class="pp177-count">${items.reduce((n,i)=>n+kitchenQty(i[1]),0)} toodet</span>${o.internalStatus?`<span class="pp153-internal-badge">KÖÖGI OLEK · EI JÕUA KLIENDINI</span>`:''}</div>
   </div>
   <div class="prep-meter pp117-countdown" style="--pp117-fill:${progress.toFixed(1)}%" aria-label="Tellimuse järelejäänud aeg">
    <div class="prep-label"><span>${urgencyLabel}</span><strong data-timer="${escapeHtml(o.id)}" class="timer ${timer.late?'overdue':''}">${timer.text}</strong><small class="pp117-due" title="${dueCaption}">${dueTime}</small></div>
    <div class="prep-track" aria-hidden="true"><div class="prep-progress" data-progress="${escapeHtml(o.id)}" style="width:${progress.toFixed(1)}%"></div></div>
   </div>
  </div>
  ${pp177Boxes(o,items)}
  <div class="carditems pp117-ticket-items">${note?`<div class="customer-note pp118-important-note"><strong>⚑ KLIENDI MÄRKUS</strong><p>${escapeHtml(note)}</p></div>`:''}${items.length?'':`<div class="pp96-missing-items" role="alert">⚠ Tooted puuduvad — kontrolli originaaltellimust!</div>`}
   ${items.map(([name,qty])=>`<div class="product-line${kitchenQty(qty)>1?' pp177-multi':''}"><strong class="product-qty">${kitchenQty(qty)}×</strong><span class="product-name">${kitchenProductLabel(name)}</span></div>`).join('')}
  </div>
  <div class="cardfoot pp117-ticket-footer"><span class="price" aria-label="Tellimuse summa">${money(o.amount)}</span><button type="button" class="details" data-action="details" data-id="${escapeHtml(o.id)}" aria-label="Ava tellimuse #${escapeHtml(o.number)} detailid">Detailid</button>
   ${isPreview()?(document.body.classList.contains('live-active')?`<button type="button" class="pp153-local-btn" title="Muudab köögi olekut selles rakenduses. Peetri Pizza kodulehele see ei lähe." data-kitchen-action="${o.status==='new'?'active':'done'}" data-id="${escapeHtml(o.id)}" ${window.PPKitchenStatus?.ready()?'':'data-pp18463-wait="1" title="Ühendan köögiserveriga…"'}>${o.status==='new'?'Võta vastu':'✓ Valmis'}</button>`:'<span class="readonly-tag">🔒 Ainult vaatamiseks</span>'):`<button type="button" class="${o.status==='new'?'accept':'done'}" data-action="${o.status==='new'?'accept':'done'}" data-id="${escapeHtml(o.id)}">${o.status==='new'?'Võta vastu':'✓ Valmis'}</button>`}</div>
 </article>`;
}
function pp145Notify(){
 // Local-only UI event; no external requests. Dataset is already visible to this signed-in browser.
 const snapshot={
   source:window.pp150LiveConnecting?'LIVE_CONNECTING':document.body.classList.contains('live-active')?'LIVE':isPreview()?'JSON':'DEMO',
   orders:shownOrders().map(o=>({id:String(o.id),status:o.status,number:o.number,created:Number(o.created)||0,completed:Number(o.completed)||0,minutes:Number(o.minutes)||20,deadline:Number(o.deadline)||0,deadlineSource:o.deadlineSource||'estimated',dineIn:!!o.dineIn,amount:Number(o.amount)||0,items:Array.isArray(o.items)?o.items.map(x=>[String(x[0]),Number(x[1])||0]):[]}))
 };
 window.pp145LatestSnapshot=snapshot;
 window.dispatchEvent(new CustomEvent('pp145:orders',{detail:snapshot}));
}
// v17.4: remember exactly which data the cards on screen were rendered from.
let pp174LastFp='';
const pp174Fp=()=>{try{return (document.body.classList.contains('live-active')?'L':'D')+(window.PPKitchenStatus?.ready()?'R':'N')+JSON.stringify(shownOrders())}catch(_){return String(Math.random())}};
// v17.16: keep the card of an order whose data did not change (same DOM node: no flicker, a tap is never lost).
// Only a card with changed data is rebuilt; timers keep ticking via refreshTimers(). Set html.pp1716-full-render to go back to the old way.
// v17.17: allergy / "without" words in the customer note and in product lines are marked red (card, print).
// Only shows what the order already says; nothing is guessed or sent anywhere.
const PP1717_RE=/(allerg\w*|gluteen\w*|gluten\w*|laktoos\w*|lactose\w*|piimavaba\w*|munavaba\w*|pähke?l\w*|maapähke?l\w*|vegan\w*|vegetaar\w*|ilma\s+(?!(?:helista|koputa|kella|uksekella|uksekoputuse|kontakti|kotita|kilekot|salvräti|sularaha|noa|kahvli|nõude|kiiru|звон|стук|контакт|сдач|пакет|прибор|проблем|пробк|спеш|call|ring|knock|contact|bag|cash|problem))[\p{L}-]{2,}|without\s+(?!(?:helista|koputa|kella|uksekella|uksekoputuse|kontakti|kotita|kilekot|salvräti|sularaha|noa|kahvli|nõude|kiiru|звон|стук|контакт|сдач|пакет|прибор|проблем|пробк|спеш|call|ring|knock|contact|bag|cash|problem))[\p{L}-]{2,}|аллерг\p{L}*|глютен\p{L}*|лактоз\p{L}*|без\s+(?!(?:helista|koputa|kella|uksekella|uksekoputuse|kontakti|kotita|kilekot|salvräti|sularaha|noa|kahvli|nõude|kiiru|звон|стук|контакт|сдач|пакет|прибор|проблем|пробк|спеш|call|ring|knock|contact|bag|cash|problem))[\p{L}-]{2,}|орех\p{L}*|арахис\p{L}*|целиак\p{L}*|ts[öo]liaak\p{L}*|co?eliac\p{L}*|\b(?:pea)?nuts?\b|\bno\s+(?!(?:need|problem|rush|hurry|worries|thanks|thank|one|more|contact|call|ring|knock|bell|door|cash|bag|plastic|cutlery|napkin|matter|idea|comment|change|longer|later|way|stress|receipt|doubt)\w*)[\p{L}-]{3,})/giu;
// v21.0.57: «без звонка», «ilma helistamata» are not food, tsöliaakia and nuts are; «allergiaid ei ole» is not an allergy.
const PP2157_NONE=/(?:allerg\p{L}*\s+(?:ei\s+ole|pole|puudu\p{L}*)|(?:ei\s+ole|pole)\s+allerg\p{L}*|(?:нет|без)\s+аллерг\p{L}*|аллерг\p{L}*\s+нет|no\s+(?:known\s+)?allerg\p{L}*)/giu;
function pp1717Find(text){const out=[];const seen=new Set();for(const m of String(text||'').replace(PP2157_NONE,' ').matchAll(PP1717_RE)){const k=m[0].toLocaleLowerCase('et-EE');if(!seen.has(k)){seen.add(k);out.push(m[0])}}return out}
function pp1717Mark(root){
 if(!root||!root.querySelectorAll)return;
 root.querySelectorAll('.ordercard').forEach(card=>{
  if(card.dataset.pp1717)return;card.dataset.pp1717='1';
  const found=[];
  card.querySelectorAll('.customer-note p,.product-name').forEach(el=>{
   const walker=document.createTreeWalker(el,NodeFilter.SHOW_TEXT);const nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
   for(const t of nodes){
    if(t.parentElement?.closest('.pp119-code,mark.pp1717'))continue;
    const txt=t.nodeValue;if(!pp1717Find(txt).length)continue;PP1717_RE.lastIndex=0;if(!PP1717_RE.test(txt))continue;PP1717_RE.lastIndex=0;
    const frag=document.createDocumentFragment();let last=0;
    for(const m of txt.matchAll(PP1717_RE)){frag.append(txt.slice(last,m.index));const mk=document.createElement('mark');mk.className='pp1717';mk.textContent=m[0];frag.append(mk);found.push(m[0]);last=m.index+m[0].length}
    frag.append(txt.slice(last));t.replaceWith(frag);
   }
  });
  if(!found.length)return;
  card.classList.add('pp1717-alert');
  const line=card.querySelector('.pp117-identity-line');
  if(line&&!line.querySelector('.pp1717-badge')){const b=document.createElement('span');b.className='pp1717-badge';b.textContent='⚠ '+([...new Set(found.map(x=>x.toLocaleUpperCase('et-EE')))].slice(0,3).join(' · '));b.title='Allergia või "ilma" tellimuses — kontrolli';line.prepend(b)}
 });
}
window.PPAlert={find:pp1717Find,mark:pp1717Mark,none:t=>String(t||'').replace(PP2157_NONE,' ')};
let pp1716Built=0;window.pp1716BuiltCards=()=>pp1716Built;
function pp1716Patch(box,list,emptyTitle){
 if(!box)return;
 if(!list.length||document.documentElement.classList.contains('pp1716-full-render')){box.innerHTML=list.length?list.map(card).join(''):empty(emptyTitle,'Selle filtri jaoks tellimusi ei ole.');pp1717Mark(box);return;}
 const ctx=(isPreview()?'P':'D')+(document.body.classList.contains('live-active')?'L':'-')+(window.PPKitchenStatus?.ready()?'R':'N')+(compact?'C':'-');
 const old=new Map();for(const el of box.children)if(el.__pp1716&&el.dataset.orderId)old.set(el.dataset.orderId,el);
 const tpl=document.createElement('template');
 const nodes=list.map(o=>{const sig=ctx+JSON.stringify(o),prev=old.get(String(o.id));if(prev&&prev.__pp1716===sig){old.delete(String(o.id));return prev}
  tpl.innerHTML=card(o).trim();pp1717Mark(tpl.content);const el=tpl.content.firstElementChild;el.__pp1716=sig;pp1716Built++;return el});
 const keep=new Set(nodes);for(const el of [...box.children])if(!keep.has(el))el.remove();
 nodes.forEach((el,i)=>{const at=box.children[i];if(at!==el)box.insertBefore(el,at||null)});
}
function renderOrders(){
 pp174LastFp=pp174Fp();
 pp145Notify();
 updateSourceUI(); countMetrics();const p=sortedOrders(filtered(pending())),a=sortedOrders(filtered(active()));updateLateNotice();
 pp1716Patch($('newOrders'),p,'Uusi tellimusi pole');
 pp1716Patch($('activeOrders'),a,'Kõik on valmis');
 const done=shownOrders().filter(o=>o.status==='done'&&(!historyQuery||String(o.number).toLocaleLowerCase('et-EE').includes(historyQuery)||o.items.some(i=>String(i[0]).toLocaleLowerCase('et-EE').includes(historyQuery)))).sort((x,y)=>historySort==='oldest'?(x.completed||0)-(y.completed||0):historySort==='amount'?y.amount-x.amount:(y.completed||0)-(x.completed||0));
 $('doneCount').textContent=shownOrders().filter(o=>o.status==='done').length;
 $('historyShown').textContent=done.length+' tellimust';
 $('visibleOrderCount').textContent=shownOrders().filter(o=>o.status!=='done').length+' aktiivset tellimust';
 $('urgentOnly').checked=urgentOnly;
 $('doneOrders').innerHTML=done.length?done.map(o=>{
  const finished=o.completed?timeString(new Date(o.completed)):'—';
  const customer=typeof o.customerName==='string'?o.customerName.trim().slice(0,90):'';
  const products=pp2100Order(o.items);
  const items=products.map(([name,qty])=>`<li class="pp112-product${kitchenQty(qty)>1?' pp177-multi':''}"><span class="pp112-qty">${kitchenQty(qty)}×</span><div class="pp112-product-text">${kitchenProductLabel(name)}</div></li>`).join('');
  const amount=Number(o.amount)||0,note=kitchenNote(o); // v21.0 owner 27.12: the ready card had no customer note at all
  const pp178Box=pp178BoxCounts(o);
  return `<article class="pp112-done-card" data-order-id="${escapeHtml(o.id)}" data-phone="${escapeHtml(String(o.customerPhone||'').replace(/[^0-9+ -]/g,'').slice(0,20))}" data-boxes="${escapeHtml(pp178Box===null?'KOHAPEAL':pp178Box.map(([k,n])=>n+'× '+k).join(' · '))}" data-ready-at="${o.completed&&Number.isFinite(Number(o.completed))?Number(o.completed):''}" aria-label="Valmis tellimus ${escapeHtml(o.number)}"><div class="pp112-card-top"><div class="pp112-card-identity"><span class="pp112-check" aria-hidden="true">✓</span><div><strong class="pp112-customer pp121-customer-first ${customer?'':'pp112-name-missing'}">${customer?escapeHtml(customer):'Nimi puudub'}</strong><span class="pp112-number">#${escapeHtml(o.number)}</span></div></div><div class="pp112-completed"><span>VALMIS</span><strong>${finished}</strong>${o.internalStatus?`<span class="pp153-local-ready">Valmis ainult köögis</span>`:''}</div></div>${note?`<div class="customer-note pp1732-note pp2100-note"><strong><span class="pp1725-ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4"/><path d="M5 4h12l-2.5 4L17 12H5"/></svg></span>KLIENDI MÄRKUS</strong><p>${escapeHtml(note)}</p></div>`:''}<div class="pp112-card-body"><ul class="pp112-products">${items||'<li>Tooted puuduvad</li>'}</ul></div>${pp1859Rating(o)}<div class="pp112-card-footer"><span>${products.length} ${products.length===1?'tooterida':'tooterida'}</span><strong>${money(amount)}</strong>${o.internalStatus&&o.officialStatus!=='done'?`<button type="button" class="pp153-local-btn" data-kitchen-action="active" data-id="${escapeHtml(o.id)}">↶ Tühista valmis</button>`:''}</div></article>`;
 }).join(''):empty('Valmis tellimusi pole','Valmis tellimused ilmuvad siia.');
 document.body.classList.toggle('compact',compact);
 $('compactMode').checked=compact;$('compactSetting').checked=compact;
 document.querySelectorAll('[data-filter]').forEach(b=>b.classList.toggle('active',b.dataset.filter===filter));
 $('doneOrders').hidden=!showHistory;$('historyTools').hidden=!showHistory;$('toggleHistory').setAttribute('aria-expanded',String(showHistory));
 $('toggleHistory').textContent=showHistory?'↑ Peida valmis ('+$('doneCount').textContent+')':'✓ Valmis ('+$('doneCount').textContent+')';
}

// v18.59: customer's stars (peetripizza.ee feedback) on a finished card. Static, one line.
function pp1859Rating(o){const r=o&&o.rating;if(!r||typeof r!=='object')return '';
 const parts=[['taste','Maitse'],['service','Teenindus'],['process','Tellimine']].filter(([k])=>Number(r[k])>=1&&Number(r[k])<=5);if(!parts.length)return '';
 const avg=parts.reduce((s,[k])=>s+Number(r[k]),0)/parts.length;
 return `<div class="pp1859-rating" aria-label="Kliendi hinnang ${avg.toFixed(1)} / 5"><strong>★ ${avg.toFixed(1).replace('.',',')}</strong><span>${parts.map(([k,l])=>l+' '+String(Number(r[k])).replace('.',',')).join(' · ')}</span></div>`;}
function empty(title,msg){return `<div class="empty"><div class="empty-illustration">✓</div><strong>${title}</strong><p>${msg}</p></div>`}
function refreshTimers(){
 const list=shownOrders();
 const byId=new Map(list.map(o=>[String(o.id),o]));
 document.querySelectorAll('#ordersPage .ordercard[data-order-id]').forEach(card=>{
  const o=byId.get(card.dataset.orderId);if(!o)return;
  const remainingMs=orderDeadline(o)-Date.now();
  const time=remaining(o),urgent=time.late?'late':remainingMs<300000?'soon':'normal';
  card.classList.toggle('urgency-late',urgent==='late');
  card.classList.toggle('urgency-soon',urgent==='soon');
  card.classList.toggle('urgency-normal',urgent==='normal');
  const timer=card.querySelector('[data-timer]');if(timer){timer.textContent=time.text;timer.classList.toggle('overdue',time.late);timer.classList.toggle('timer-soon',urgent==='soon');}
  const label=card.querySelector('.prep-label>span');if(label)label.textContent=urgent==='late'?'⏱ HILJA':urgent==='soon'?'⏱ KIIRE':'⏱ JÄÄNUD';
  const priority=card.querySelector('[data-pp110-priority]');if(priority){priority.hidden=urgent==='normal';priority.textContent=urgent==='late'?'● HILINENUD':'● KIIRE';priority.classList.toggle('is-late',urgent==='late');priority.classList.toggle('is-soon',urgent==='soon');}
  const progress=card.querySelector('[data-progress]');if(progress){const p=100-remainingMs/Math.max(1,o.minutes*60000)*100;const percent=Math.min(100,Math.max(0,p)).toFixed(1)+'%';progress.style.width=percent;card.querySelector('.pp117-countdown')?.style.setProperty('--pp117-fill',percent);}
 });
}
function showDetails(o){$('detailTitle').textContent=`Tellimus #${o.number}`;const entries=[['Kliendi nimi',o.customerName||'—'],['Telefon',o.customerPhone||'—'],['Staatus',o.status==='new'?'Uus':o.status==='active'?'Valmistamisel':'Valmis'],['Tellitud',timeString(new Date(o.created))],['Teenindus',o.serving==='delivery'?'Kohaletoimetamine':'Kaasa'],['Makse',o.payment],['Aeg',o.minutes+' min'],['Summa',money(o.amount)],['Tellimuse ID',o.id]];const note=kitchenNote(o);if(o.officialStatus&&o.officialStatus!==o.status)entries.push(['Ametlik Peetri Pizza staatus',o.officialStatus==='new'?'Uus':o.officialStatus==='active'?'Valmistamisel':'Valmis'],['Hoiatus','Köögis muudetud olekut ei saadeta kliendile']);$('detailBody').innerHTML=`<div class="detail-list">${entries.map(([k,v])=>`<div><span>${k}</span><strong>${escapeHtml(v)}</strong></div>`).join('')}</div><h3>Tooted</h3><div class="detail-list">${o.items.map(([name,qty])=>`<div><span>${escapeHtml(name)}</span><strong>${Number(qty)}×</strong></div>`).join('')}</div>${note?`<div class="customer-note"><strong>⚑ KLIENDI MÄRKUS</strong><p>${escapeHtml(note)}</p></div>`:''}<div class="modal-note">${isPreview()?'LIVE — ainult vaatamiseks. Kontrolli toodete andmeid originaaltellimusega.':'Näidistellimus. Ühtegi muudatust Peetri Pizza originaalsüsteemi ei saadeta.'}</div>`;$('orderDialog').showModal();window.dispatchEvent(new CustomEvent('pp168:details-opened',{detail:{id:String(o.id),number:String(o.number),customer:String(o.customerName||''),customerName:String(o.customerName||''),customerPhone:String(o.customerPhone||''),dineIn:!!o.dineIn,status:String(o.status),serving:String(o.serving||''),deadline:Number(o.deadline)||0,note:kitchenNote(o),created:Number(o.created)||0,items:o.items.map(v=>[String(v[0]),Number(v[1])||0])}}))}
function onOrdersClick(e){
 const btn=e.target.closest('[data-action]');if(!btn)return;
 const o=shownOrders().find(x=>x.id===btn.dataset.id);if(!o)return;
 const action=btn.dataset.action;
 if(action==='details'){showDetails(o);return;}
 if(isPreview())return;
 if(action!=='accept'&&action!=='done')return;
 if(action==='accept'&&o.status!=='new')return;
 if(action==='done'&&o.status!=='active')return;
 if(action==='done'&&!window.PP1825Reminder?.consume(o.id)&&!confirm(`Kas tellimus #${o.number} on valmis?`))return;
 const before={status:o.status,accepted:o.accepted,completed:o.completed,minutes:o.minutes,snapshot:structuredClone(orders)};
 if(action==='accept'){o.status='active';o.accepted=Date.now();o.minutes=minutes;}
 else{o.status='done';o.completed=Date.now();}
 keepDemoThree(o.id);
 save();renderOrders();renderAux();
 offerUndo(o,before,`Tellimus #${o.number}: ${action==='accept'?'vastu võetud':'valmis'}`);
 toast(action==='accept'?'Tellimus vastu võetud':'Tellimus märgitud valmis');
}

function addDemo(){
 if(isPreview()){toast('JSON eelvaade on ainult lugemiseks');return;}
 // Refresh the NEW fixture, never create a fourth demo order.
 orders=orders.filter(o=>o.status!=='new');
 keepDemoThree();save();renderOrders();renderAux();beep();toast('Uus näidistellimus lisatud');
}

const pages={orders:['Tellimuste ülevaade','Kiire ja selge köögi töölaud.'],couriers:['Kullerite haldus','Meeskond ja tarneülevaade.'],products:['Toodete saadavus','Hallake demo toodete saadavust.'],statistics:['Statistika','Tellimuste tulemused ühes kohas.'],settings:['Seaded','Kohandage oma töölauda.']};
function showPage(page){if(!pages[page])return;document.body.classList.toggle('pp-orders-view',page==='orders');document.querySelectorAll('.page').forEach(el=>el.classList.toggle('active',el.id===page+'Page'));document.querySelectorAll('[data-page]').forEach(el=>el.classList.toggle('active',el.dataset.page===page));$('pageTitle').innerHTML=pages[page][0]+'<span class="period">.</span>';$('pageSubtitle').textContent=pages[page][1];$('overview').style.display=page==='orders'?'':'none';$('demoAdd').style.display=page==='orders'&&!isPreview()&&!document.body.classList.contains('live-active')?'':'none';renderAux();if(typeof renderPerformance==='function')renderPerformance();closeMenu();window.scrollTo({top:0,behavior:'smooth'})}
function openMenu(){$('drawer').classList.add('open');$('drawer').setAttribute('aria-hidden','false');$('backdrop').hidden=false;$('menuBtn').setAttribute('aria-expanded','true')}
function closeMenu(){$('drawer').classList.remove('open');$('drawer').setAttribute('aria-hidden','true');$('backdrop').hidden=true;$('menuBtn').setAttribute('aria-expanded','false')}

// v10.5 — report strictly from orders currently available in the chosen data source.
function renderDailyReport(){
 const box=$('pp105-summary');if(!box)return;
 const day=new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Tallinn',year:'numeric',month:'2-digit',day:'2-digit'});
 const dateKey=ms=>{const n=Number(ms);return Number.isFinite(n)&&n>0?day.format(new Date(n)):'';};
 const today=dateKey(Date.now());
 const list=shownOrders().filter(o=>dateKey(o.created)===today);
 const done=list.filter(o=>o.status==='done');
 const open=list.filter(o=>o.status==='new'||o.status==='active');
 const finishedToday=done.filter(o=>dateKey(o.completed)===today);
 const times=finishedToday.filter(o=>Number(o.completed)>Number(o.created)).map(o=>(o.completed-o.created)/60000).filter(n=>n>=0&&n<1440);
 const avg=times.length?(times.reduce((a,b)=>a+b,0)/times.length).toFixed(1)+' min':'—';
 const sum=finishedToday.reduce((n,o)=>n+(Number(o.amount)||0),0);
 const metric=(label,value)=>`<div><small>${label}</small><strong>${value}</strong></div>`;
 $('pp105-date').textContent=new Date().toLocaleDateString('et-EE',{timeZone:'Europe/Tallinn'});
 box.innerHTML=metric('Täna saabunud',list.length)+metric('Valmis (tänased tellimused)',done.length)+metric('Pooleli',open.length)+metric('Täna lõpetatud',finishedToday.length)+metric('Lõpetatud tellimuste summa',money(sum))+metric('Keskmine valmimisaeg',avg);
 const takeaway=list.filter(o=>o.serving==='takeAway').length;
 const delivery=list.filter(o=>o.serving==='delivery').length;
 $('pp105-services').textContent=`Kaasa: ${takeaway}  ·  Kohaletoimetamine: ${delivery}`;
 const live=document.body.classList.contains('live-active');
 $('pp105-disclaimer').textContent=live?'LIVE · Aruanne põhineb ainult praegu API-st laaditud tellimustel. See ei pruugi sisaldada kõiki päeva tellimusi ega ole ametlik käibearuanne.':isPreview()?'JSON eelvaade · Aruanne põhineb ainult imporditud tellimustel.':'DEMO · Näidisandmed, mitte tegelik müük.';
}
// v14.0: explicitly local product availability; no upstream writes and no inventory semantics.
const PRODUCT_CATEGORY_ICONS={
 Pitsad:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21 11 2c4.8 1.4 8.2 4.8 10 9.5L3 21Z"/><circle cx="11" cy="12" r="1.2"/><circle cx="16" cy="10" r="1.2"/><path d="M7 17h4"/></svg>',
 Lisandid:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20M2 12h20M5 5l14 14M19 5 5 19"/><circle cx="12" cy="12" r="3"/></svg>',
 Joogid:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5h14l-2 16H7L5 5ZM4 5h16M10 5V2h5"/><path d="M8 13h8"/></svg>',
 // v18.48.1: own tabs for dips and Fit Lap
 Kastmed:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11h18a9 9 0 0 1-18 0Z"/><path d="M9 7c0-2 2-2 2-4M14 7c0-2 2-2 2-4"/></svg>',
 Pastad:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18a9 9 0 0 1-18 0Z"/><path d="M8 12c0-4 3-4 3-8M12 12c0-4 3-4 3-8"/></svg>',
 Magus:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16l-2-9H6l-2 9Z"/><path d="M7 11a5 5 0 0 1 10 0M12 3v3"/></svg>',
 // v18.54: kebab rolls and pockets get their own tabs
 Kebabirull:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 17 17 4a3 3 0 0 1 3 3L7 20a3 3 0 0 1-3-3Z"/><path d="M9 15l-2-2M13 11l-2-2"/></svg>',
 Kebabitasku:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9h18l-2 10H5L3 9Z"/><path d="M6 9c1-3 3-4 6-4s5 1 6 4"/></svg>',
 'Fit Lap':'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19C5 10 11 5 20 4c-1 9-6 15-15 15Z"/><path d="M5 19 13 11"/></svg>'
};
function renderProductsV140(){
 const box=$('productList');if(!box)return;
 const all=products.map((p,i)=>({...p,i}));
 const visible=all.filter(p=>(productCategory==='Kõik'||p.category===productCategory)&&
   (productStatus==='Kõik'||(productStatus==='Saadaval'&&p.available)||(productStatus==='Otsas'&&!p.available))&&
   (!productQuery||p.name.toLocaleLowerCase('et-EE').includes(productQuery)));
 visible.sort((a,b)=>Number(a.available)-Number(b.available)||a.name.localeCompare(b.name,'et-EE'));
 box.innerHTML=visible.map(p=>{
   const state=p.available?'Saadaval':'Otsas';
   const action=p.available?'Märgi otsas':'Märgi saadavaks';
   return `<article class="pp140-card ${p.available?'is-available':'is-out'}" data-product-card="${p.i}">
    <div class="pp140-card-main"><span class="pp140-product-icon pp140-icon-${p.category.toLowerCase()}" aria-hidden="true">${PRODUCT_CATEGORY_ICONS[p.category]||''}</span>
     <div class="pp140-card-details"><span class="pp140-product-category">${escapeHtml(p.category)}</span><h4>${escapeHtml(p.name)}</h4></div></div>
    <div class="pp140-card-bottom"><span class="pp140-pill ${p.available?'pp140-pill-ok':'pp140-pill-out'}"><span class="pp140-pill-dot"></span>${state}</span>
     <button type="button" class="pp140-product-action ${p.available?'':'pp140-restore-action'}" data-product="${p.i}" aria-label="${action}: ${escapeHtml(p.name)}"><span>${action}</span><span class="pp140-action-icon" aria-hidden="true">${p.available?'−':'+'}</span></button></div>
    </article>`;
 }).join('')||'<div class="pp140-empty"><span aria-hidden="true">⌕</span><strong>Tooteid ei leitud</strong><p>Proovi teist otsingut või vali muu filter.</p></div>';
 const metrics=[['pp140-total',products.length],['pp140-available',products.filter(p=>p.available).length],['pp140-out',products.filter(p=>!p.available).length]];
 for(const [id,value] of metrics){const el=$(id);if(el)el.textContent=String(value)}
 const counter=$('pp137-visible-count');if(counter)counter.textContent=`Näidatud ${visible.length} / ${products.length} toodet`;
 document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(btn=>{
   const selected=btn.dataset.category===productCategory;
   btn.classList.toggle('active',selected);btn.setAttribute('aria-pressed',String(selected));
   const badge=btn.querySelector('[data-category-count]');if(badge)badge.textContent=String(all.filter(p=>btn.dataset.category==='Kõik'||p.category===btn.dataset.category).length);
 });
 document.querySelectorAll('#pp140-status-tabs [data-status]').forEach(btn=>{
  const selected=btn.dataset.status===productStatus;btn.classList.toggle('active',selected);btn.setAttribute('aria-pressed',String(selected));
 });
 const clear=$('pp140-search-clear');if(clear)clear.hidden=!productQuery;
 const undo=$('pp140-undo');if(undo)undo.hidden=!productUndo;
}
function toggleProductV140(index){
 if(!Number.isInteger(index)||index<0||index>=products.length)return;
 const p=products[index];const previous=p.available;
 const state=previous?'Otsas':'Saadaval';
 if(!confirm(`Kas märkida „${p.name}” olekuks „${state}”? Muudatus kehtib ainult selles seadmes.`))return;
 p.available=!p.available;
 try{
   saveProducts();
   const check=JSON.parse(localStorage.getItem('pp-products-v1')||'null');
   if(!Array.isArray(check)||check.find(x=>x&&x.category===p.category&&x.name===p.name)?.available!==p.available)throw Error('storage_mismatch');
 }catch{
   p.available=previous;
   try{saveProducts()}catch(_){/* The previous durable value is unchanged on storage failure. */}
   toast('Salvestamine ebaõnnestus. Toote olekut ei muudetud.');return;
 }
 productUndo={index,previous};
 clearTimeout(productUndoTimer);
 productUndoTimer=setTimeout(()=>{productUndo=null;const bar=$('pp140-undo');if(bar)bar.hidden=true},10000);
 const label=$('pp140-undo-label');if(label)label.textContent=`${p.name}: ${p.available?'Saadaval':'Otsas'} · salvestatud selles seadmes`;
 renderAux();toast(`${p.name}: ${p.available?'Saadaval':'Otsas'} · salvestatud selles seadmes`);
 const focus=$('productList').querySelector(`[data-product="${index}"]`);if(focus)focus.focus({preventScroll:true});
}
function undoProductV140(){
 if(!productUndo)return;
 const {index,previous}=productUndo;
 if(!products[index])return;
 products[index].available=previous;
 try{saveProducts()}catch{toast('Taastamist ei saanud salvestada');return}
 clearTimeout(productUndoTimer);productUndo=null;renderAux();toast('Muudatus võeti tagasi');
}
function renderAux(){$('minuteSetting').textContent=minutes+' min';$('soundToggle').checked=sound;$('soundBtn').textContent=sound?'🔊':'🔇';$('soundBtn').setAttribute('aria-pressed',String(sound));$('soundBtn').title=sound?'Heli sees':'Heli väljas';$('courierList').innerHTML=couriers.map((c,i)=>`<div class="listrow"><div><strong>↗ ${escapeHtml(c)}</strong><small>Demo kuller</small></div><button data-delete-courier="${i}">Eemalda</button></div>`).join('')||'<p class="help">Kullereid pole lisatud.</p>';renderProductsV140();const displayed=shownOrders();const complete=displayed.filter(o=>o.status==='done');$('statsData').innerHTML=`<div><small>Tellimusi kokku</small><strong>${displayed.length}</strong></div><div><small>Valmis</small><strong>${complete.length}</strong></div><div><small>${isPreview()?'JSON summa (eelvaade)':'Demo käive'}</small><strong>${money(complete.reduce((s,o)=>s+o.amount,0))}</strong></div>`;renderDailyReport()}
$('orderSearch').addEventListener('input',e=>{orderQuery=e.target.value.trim().toLocaleLowerCase('et-EE');renderOrders();});
$('orderSort').addEventListener('change',e=>{orderSort=e.target.value;renderOrders();});
document.querySelectorAll('[data-filter]').forEach(b=>b.addEventListener('click',()=>{filter=b.dataset.filter;renderOrders()}));
function changeCompact(value){compact=!!value;localStorage.setItem('pp-compact-v11',JSON.stringify(compact));renderOrders()}
$('compactMode').addEventListener('change',e=>changeCompact(e.target.checked));
$('compactSetting').addEventListener('change',e=>changeCompact(e.target.checked));
$('toggleHistory').addEventListener('click',()=>{showHistory=!showHistory;renderOrders()});
$('menuBtn').addEventListener('click',openMenu);$('closeDrawer').addEventListener('click',closeMenu);$('backdrop').addEventListener('click',closeMenu);document.querySelectorAll('[data-page]').forEach(b=>b.addEventListener('click',()=>showPage(b.dataset.page)));document.querySelectorAll('[data-go]').forEach(b=>b.addEventListener('click',()=>showPage(b.dataset.go)));$('demoAdd').addEventListener('click',addDemo);$('newOrders').addEventListener('click',onOrdersClick);$('activeOrders').addEventListener('click',onOrdersClick);$('closeOrder').addEventListener('click',()=>$('orderDialog').close());$('orderDialog').addEventListener('click',e=>{if(e.target===$('orderDialog'))$('orderDialog').close()});$('soundBtn').addEventListener('click',()=>{sound=!sound;localStorage.setItem('pp-sound-v1',JSON.stringify(sound));renderAux();window.PPSound?.sync();if(sound)window.PPSound?.preview()});$('soundToggle').addEventListener('change',e=>{sound=e.target.checked;localStorage.setItem('pp-sound-v1',JSON.stringify(sound));renderAux();window.PPSound?.sync();if(sound)window.PPSound?.preview()});for(const [id,change] of [['minusMinutes',-5],['plusMinutes',5]])$(id).addEventListener('click',()=>{minutes=Math.max(5,Math.min(120,minutes+change));localStorage.setItem('pp-minutes-v1',JSON.stringify(minutes));renderAux();countMetrics()});$('undoAction').addEventListener('click',undoDemoChange);$('resetDemo').addEventListener('click',()=>{if(!confirm('Kas taastada näidistellimused?'))return;clearUndo();orders=structuredClone(DEFAULT_ORDERS).map((o,i)=>({...o,created:Date.now()-(i+2)*4*60000}));keepDemoThree();save();renderOrders();renderAux();toast('Näidisandmed taastatud')});$('addCourier').addEventListener('click',()=>{const name=prompt('Kulleri nimi');if(name&&name.trim()){couriers.push(name.trim().slice(0,60));localStorage.setItem('pp-couriers-v1',JSON.stringify(couriers));renderAux()}});$('courierList').addEventListener('click',e=>{const b=e.target.closest('[data-delete-courier]');if(!b)return;couriers.splice(Number(b.dataset.deleteCourier),1);localStorage.setItem('pp-couriers-v1',JSON.stringify(couriers));renderAux()});$('productList').addEventListener('click',e=>{const b=e.target.closest('[data-product]');if(b)toggleProductV140(Number(b.dataset.product));});document.getElementById('pp137-category-tabs')?.addEventListener('click',e=>{const b=e.target.closest('[data-category]');if(!b)return;productCategory=b.dataset.category;try{localStorage.setItem('pp-products-cat-v182',JSON.stringify(productCategory))}catch(_){}document.querySelectorAll('#pp137-category-tabs [data-category]').forEach(x=>{const on=x===b;x.classList.toggle('active',on);x.setAttribute('aria-pressed',String(on))});renderAux()});document.getElementById('pp137-product-search')?.addEventListener('input',e=>{productQuery=e.target.value.trim().toLocaleLowerCase('et-EE');renderAux()});document.getElementById('pp140-status-tabs')?.addEventListener('click',e=>{const b=e.target.closest('[data-status]');if(!b)return;productStatus=b.dataset.status;renderAux()});document.getElementById('pp140-search-clear')?.addEventListener('click',()=>{const input=$('pp137-product-search');input.value='';productQuery='';renderAux();input.focus()});document.getElementById('pp140-undo-action')?.addEventListener('click',undoProductV140);window.addEventListener('storage',e=>{if(e.key!=='pp-products-v1')return;const saved=safeLoad('pp-products-v1',[]);if(!Array.isArray(saved))return;products=products.map(p=>{const found=saved.find(x=>x&&x.name===p.name);return {...p,available:found?!!found.available:p.available}});productUndo=null;renderAux()});document.addEventListener('keydown',e=>{if(e.key==='Escape')closeMenu()});function clock(){$('clock').textContent=timeString(new Date())}clock();setInterval(clock,15000);setInterval(refreshTimers,1000);renderOrders();renderAux();

// v1.2: safe, read-only local integration preflight (never exposes credentials).
async function checkIntegration(){
 const el=$('connectionReport'),button=$('checkConnection');
 button.disabled=true;el.textContent='Kontrollin cRe Studio serverit…';
 try {
  const res=await fetch('api/status.php',{cache:'no-store',credentials:'same-origin',headers:{Accept:'application/json'}});
  const data=await res.json();
  if(!res.ok||!data.ok)throw Error('Diagnostika ei ole saadaval');
  el.textContent=`PHP: ${data.php_ready?'valmis':'puudub'} · JSON: ${data.json_ready?'valmis':'puudub'} · Integratsioon: ${data.integration_enabled?'piiratud':'välja lülitatud'} · Reaalajas tellimused: välja lülitatud`;
  el.dataset.state='ok';
 }catch(e){el.textContent='Diagnostika ei ole saadaval. Kontrolli PHP tuge ja faili api/status.php.';el.dataset.state='error'}
 finally{button.disabled=false}
}
$('checkConnection').addEventListener('click',checkIntegration);
$('returnDemo').addEventListener('click',()=>{previewOrders=null;$('importOrders').value='';$('importReport').textContent='Demorežiim taastatud. JSON-faili eelvaate andmed kustutati mälust.';renderOrders();renderAux();toast('Demorežiim aktiivne')});
$('importOrders').addEventListener('change',async e=>{
 const file=e.target.files?.[0];if(!file)return;
 const report=$('importReport');
 if(file.size>2*1024*1024){report.textContent='Fail on liiga suur (maksimaalselt 2 MB).';report.dataset.state='error';e.target.value='';return;}
 try{
  const raw=await file.text();const parsed=JSON.parse(raw);
  // Prevent accidental import of known credential fields anywhere in payload.
  if(/\"(?:x-session-id|websocket_key|authorization|secure_id|customer_email|customer_phone|customer_name|customer_address)\"\s*:/i.test(raw))throw Error('Fail sisaldab tundlikke välju. Eemalda need enne importimist.');
  const adapted=window.PeetriOrderAdapter.normalize(parsed);
  if(!adapted.length)throw Error('Failis pole sobivaid tellimusi.');
  previewOrders=adapted;filter='all';renderOrders();renderAux();showPage('orders');
  report.textContent=`Valmis: ${adapted.length} tellimust. Ainult ajutine eelvaade brauseris. Muudatused ja API-päringud on keelatud.`;
  report.dataset.state='ok';toast('JSON eelvaade avatud');
 }catch(err){report.textContent='JSON import ebaõnnestus: '+(err instanceof SyntaxError?'vigane JSON':err.message);report.dataset.state='error';}
 e.target.value='';
});

// v1.5 kitchen focus: local presentation only. Never contacts original API.
function applyFocusMode(){
 document.body.classList.toggle('focus-kitchen',focusMode);
 $('focusMode').checked=focusMode;$('focusSetting').checked=focusMode;
}
function setFocusMode(next){focusMode=!!next;localStorage.setItem('pp-focus-v15',JSON.stringify(focusMode));applyFocusMode();}
$('focusMode').addEventListener('change',e=>setFocusMode(e.target.checked));
$('focusSetting').addEventListener('change',e=>setFocusMode(e.target.checked));
applyFocusMode();
// Enhance local PHP preflight display; this is NOT an upstream API connection.
$('checkConnection').addEventListener('click',()=>{
 setTimeout(()=>{$('diagLocal').textContent=$('connectionReport').dataset.state==='ok'?'PHP töökorras · ainult lokaalne diagnostika':'Kontroll ebaõnnestus';},350);
});

// v1.6: display-only kitchen controls; no external network or order writes.
const fullBtn=$('fullscreenKitchen');
if(fullBtn){
 fullBtn.addEventListener('click',async()=>{
  try{
   if(document.fullscreenElement){await document.exitFullscreen();}
   else if(document.documentElement.requestFullscreen){await document.documentElement.requestFullscreen();}
   else{toast('Täisekraan ei ole selles brauseris saadaval');}
  }catch{toast('Täisekraani avamine ei õnnestunud');}
 });
 document.addEventListener('fullscreenchange',()=>{fullBtn.textContent=document.fullscreenElement?'⤢ Välju täisekraanist':'⛶ Täisekraan';});
}
function updateDisplayTimestamp(){const el=$('syncClock');if(el)el.textContent='Viimane kuvauuendus: '+timeString(new Date());}
updateDisplayTimestamp();setInterval(updateDisplayTimestamp,30000);

function renderPerformance(){
 const list=shownOrders(),done=list.filter(o=>o.status==='done');
 const prep=done.filter(o=>o.completed&&o.created).map(o=>(o.completed-o.created)/60000).filter(n=>n>=0&&Number.isFinite(n));
 const avg=prep.length?(prep.reduce((a,b)=>a+b,0)/prep.length).toFixed(1):'—';
 const onTime=done.length?Math.round(done.filter(o=>o.completed&&o.completed<=orderDeadline(o)).length/done.length*100)+'%':'—';
 const byService={takeAway:list.filter(o=>o.serving==='takeAway').length,delivery:list.filter(o=>o.serving==='delivery').length};
 $('performanceStats').innerHTML=`<h3>Tellimuste näitajad</h3><div class="performance-grid"><div><small>Keskmine valmimisaeg</small><strong>${avg}${avg==='—'?'':' min'}</strong></div><div><small>Õigeaegselt valmis</small><strong>${onTime}</strong></div><div><small>Kaasa</small><strong>${byService.takeAway}</strong></div><div><small>Kohaletoimetamine</small><strong>${byService.delivery}</strong></div></div><p class="help">Arvutused põhinevad nähtaval andmeallikal, mitte serveri ametlikul statistikal.</p>`;
}
renderPerformance();

// v1.9 — urgency tools, history search, and live visual status. No upstream writes.
$('urgentOnly').addEventListener('change',e=>{urgentOnly=e.target.checked;renderOrders()});
$('historySearch').addEventListener('input',e=>{historyQuery=e.target.value.trim().toLocaleLowerCase('et-EE');renderOrders()});
function renderRush(){
 const open=shownOrders().filter(o=>o.status==='new'||o.status==='active');
 const late=open.filter(o=>remaining(o).late).length;
 const soon=open.filter(o=>!remaining(o).late&&orderDeadline(o)-Date.now()<5*60000).length;
 document.querySelectorAll('.ordercard').forEach(card=>{
  const timer=card.querySelector('[data-timer]');
  if(!timer)return;
  const o=shownOrders().find(x=>String(x.id)===timer.dataset.timer);
  if(!o)return;
  const ms=orderDeadline(o)-Date.now();
  card.classList.toggle('urgency-late',false); // v18.69: no late state
  card.classList.toggle('urgency-soon',ms<5*60000);
 });
}
const oldRenderOrders=renderOrders;
renderOrders=function(){oldRenderOrders();renderRush()};
renderOrders();

// v2.2: compact main screen and richer history without changing the two-column workflow.
function syncOverview(){
 const visible=overviewExpanded&&document.querySelector('#ordersPage').classList.contains('active');
 $('overview').hidden=!visible;
 $('toggleOverview').setAttribute('aria-expanded',String(overviewExpanded));
 $('toggleOverview').textContent=overviewExpanded?'▦ Peida statistika':'▦ Näita statistikat';
}
$('toggleOverview').addEventListener('click',()=>{
 overviewExpanded=!overviewExpanded;
 localStorage.setItem('pp-overview-expanded-v22',JSON.stringify(overviewExpanded));
 syncOverview();
});
$('historySort').addEventListener('change',e=>{historySort=e.target.value;renderOrders()});
const originalShowPage=showPage;
showPage=function(page){originalShowPage(page);syncOverview()};
syncOverview();

// v3.3 Kitchen Focus: visual-only controls; never writes to Peetri Pizza API.
const focusKey='pp-kitchen-focus-v33';
let kitchenFocus=localStorage.getItem(focusKey)==='1';
const focusButton=document.createElement('button');
focusButton.type='button';focusButton.id='kitchenFocus';focusButton.className='secondary';
focusButton.setAttribute('aria-pressed',String(kitchenFocus));
$('toggleOverview').insertAdjacentElement('afterend',focusButton);
function setKitchenFocus(on){
 kitchenFocus=!!on;localStorage.setItem(focusKey,kitchenFocus?'1':'0');
 document.body.classList.toggle('kitchen-focus',kitchenFocus);
 focusButton.textContent=kitchenFocus?'◱ Tavaline vaade':'▣ Köögivaade';
 focusButton.setAttribute('aria-pressed',String(kitchenFocus));
}
focusButton.addEventListener('click',()=>setKitchenFocus(!kitchenFocus));
setKitchenFocus(kitchenFocus);
// Timers can change urgency without receiving new orders. Update card severity every second.
// v11.0: a single timer loop manages progress, countdown and urgency.

// v3.0 LIVE monitor — upstream READ ONLY, no credentials in browser, no upstream writes.
let liveMode=false,liveTimer=null,liveBusy=false,liveEpoch=0,liveFailures=0,liveRequestController=null;
function pp168SchedulePoll(){clearTimeout(liveTimer);liveTimer=null;if(!liveMode||document.hidden)return;const ms=liveFailures?Math.min(30000,2000*Math.pow(2,Math.min(liveFailures-1,4))):10000;liveTimer=setTimeout(()=>refreshLive(),ms);}
window.pp155LiveFreshAt=0;
let liveSeen=new Set(),liveInitialized=false,lastLiveSync=0,liveSoundUnlocked=false;
const liveCacheKey='pp154-live-cache-'+document.querySelector('meta[name="pp-location-id"]').content+'-'+(document.querySelector('meta[name="pp-wait-csrf"]')?.content||'session').slice(0,24);
const LIVE_CACHE_MAX_AGE=15*60*1000;
function saveLiveCache(items){try{const safe=items.slice(0,160);const json=JSON.stringify({at:Date.now(),orders:safe});if(json.length<1200000)sessionStorage.setItem(liveCacheKey,json)}catch(_){}}
function loadLiveCache(){try{const c=JSON.parse(sessionStorage.getItem(liveCacheKey)||'null');if(!c||!Number.isFinite(c.at)||Date.now()-c.at>LIVE_CACHE_MAX_AGE||Date.now()<c.at||!Array.isArray(c.orders)){sessionStorage.removeItem(liveCacheKey);return null}return c}catch(_){return null}}
const liveRecent=new Map();
function decorateNewLiveOrders(){
 const now=Date.now();
 for(const [key,until] of liveRecent)if(until<=now)liveRecent.delete(key);
 // v17.16: cards are kept between polls now, so take the UUS mark off once its 45 s are over.
 document.querySelectorAll('#ordersPage .ordercard.live-just-arrived').forEach(c=>{if(!liveRecent.has(String(c.dataset.orderId||''))){c.classList.remove('live-just-arrived');c.querySelector('.live-new-badge')?.remove();}});
 for(const order of shownOrders()){
  if(!liveRecent.has(liveOrderKey(order)))continue;
  for(const card of document.querySelectorAll('.ordercard.card-v15')){
   const timer=card.querySelector('[data-timer]');
   if(timer&&String(timer.dataset.timer)===String(order.id)){
    card.classList.add('live-just-arrived');
    if(!card.querySelector('.live-new-badge')){
     const badge=document.createElement('span');badge.className='live-new-badge';badge.textContent='UUS';badge.title='Just saabunud';
     card.querySelector('.cardtop')?.appendChild(badge);
    }
   }
  }
 }
}

const liveButton=document.createElement('button');
liveButton.type='button';liveButton.className='secondary';liveButton.textContent='↻ Reaalsed tellimused';
liveButton.setAttribute('aria-label','Laadi päris tellimused ainult lugemiseks');
$('toggleOverview').parentNode.insertBefore(liveButton,$('toggleOverview'));
const liveInfo=document.createElement('div');
liveInfo.className='live-monitor';liveInfo.setAttribute('role','status');liveInfo.setAttribute('aria-live','polite');
liveInfo.textContent='LIVE pole käivitatud';
liveButton.insertAdjacentElement('afterend',liveInfo);
const liveEscape=t=>String(t).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function liveStatus(message,kind='normal'){
 liveInfo.dataset.state=kind;
 liveInfo.textContent=message;
}
function liveStop(){
 window.pp155LiveFreshAt=0;
 liveMode=false;window.pp153RawLiveOrders=null;window.pp150LiveConnecting=false;document.body.classList.remove('live-active');liveEpoch++;clearInterval(liveTimer);liveTimer=null;
 // Abort an outstanding request before a subsequent LIVE session is allowed to start.
 if(liveRequestController){liveRequestController.abort();liveRequestController=null;}
 liveBusy=false;
 liveSeen.clear();liveRecent.clear();liveInitialized=false;liveFailures=0;
 window.dispatchEvent(new Event('pp150:live-stopped'));
 liveButton.textContent='↻ Reaalsed tellimused';
 liveStatus('LIVE peatatud');delete liveInfo.dataset.lastSuccess;document.body.classList.remove('live-connection-error');
}
$('returnDemo').addEventListener('click',()=>{liveStop();});
function liveOrderKey(o){
 // v15: server-normalized stable identity; mutable confirmation times must not trigger an alert.
 return String(o.id??o.number??'');
}
function liveNotify(count){
 if(!count)return;
 if(sound)beep()
 if('vibrate' in navigator)try{navigator.vibrate([180,90,180])}catch(_){}
 toast(count===1?'Saabus uus tellimus!':`Saabus ${count} uut tellimust!`);
}
const PP19190_GRACE=Number(window.PP19190_GRACE_MS)||20000;let pp19190ShownAt=0,pp19190Timer=0;
const pp19190Quiet=()=>document.hidden||(pp19190ShownAt>0&&Date.now()-pp19190ShownAt<PP19190_GRACE);
function pp19190Resume(on){clearTimeout(pp19190Timer);pp19190Timer=0;document.body.classList.toggle('pp19190-resuming',on);
 if(on)pp19190Timer=setTimeout(function check(){if(document.hidden||pp19190Quiet()){pp19190Timer=setTimeout(check,1000);return;}pp19190Resume(false);},1000);}
async function refreshLive(){
 if(!liveMode||liveBusy)return;
 clearTimeout(liveTimer);liveTimer=null;
 liveBusy=true;const epoch=liveEpoch;let quiet=false;
 const controller=new AbortController();liveRequestController=controller;
 const requestStarted=performance.now();
 const timeout=setTimeout(()=>controller.abort(),12000);
 try{
  liveStatus('LIVE · Sünkroonimine…');
  const r=await fetch('api/live.php',{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});
  if(!r.ok)throw Error('HTTP '+r.status);
  const data=await r.json();
  const requestMs=Math.round(performance.now()-requestStarted);
  if(!data.ok||!Array.isArray(data.orders))throw Error('Vigane vastus');
  if(!liveMode||epoch!==liveEpoch)return;
  // Defense in depth: even a nonconforming API response cannot display duplicate order IDs.
  const known=new Set();const incoming=[];
  for(const order of data.orders){const id=String(order?.id||'');if(!/^live-[a-f0-9]{24}$/.test(id)||known.has(id))continue;known.add(id);incoming.push(order);}
  saveLiveCache(incoming);
  const current=new Set(incoming.filter(o=>o.status==='new').map(liveOrderKey));
  const freshKeys=liveInitialized?[...current].filter(id=>!liveSeen.has(id)):[];
  const fresh=freshKeys.length;
  for(const id of freshKeys)liveRecent.set(id,Date.now()+45000);
  // Remember identities throughout this LIVE session, even if a transient poll omits an order.
  for(const key of current)liveSeen.add(key);
  if(liveSeen.size>3200)liveSeen=new Set([...liveSeen].slice(-2500));
  liveInitialized=true;liveFailures=0;document.body.classList.remove('live-connection-error');if(document.body.classList.contains('pp19190-resuming'))pp19190Resume(false);delete document.body.dataset.pp154CacheAge;lastLiveSync=Date.now();
  window.pp155LiveFreshAt=Date.now();
  window.pp153RawLiveOrders=incoming;
  await Promise.race([window.PPKitchenStatus?.pull(false),new Promise(r=>setTimeout(r,3000))]); // v20.16: a slow status answer never holds back new orders
  if(!liveMode||epoch!==liveEpoch)return;
  previewOrders=incoming.map(o=>window.PPKitchenStatus?.overlay(o)??o);window.pp150LiveConnecting=false;
  // Set LIVE source before render so all subscribers get a consistent LIVE snapshot.
  document.body.classList.add('live-active');
  // v17.4: identical LIVE data -> keep the existing cards (no lost taps, no decorator churn); timers still tick every second.
  if(pp174Fp()!==pp174LastFp){renderOrders();renderAux();}else{const el=$('lateNotice'),late=shownOrders().filter(o=>(o.status==='new'||o.status==='active')&&remaining(o).late).length,txt=late?`${late} hilinenud tellimust`:'Kõik graafikus';if(el&&el.textContent!==txt){el.textContent=txt;el.classList.toggle('has-late',late>0);}}
  decorateNewLiveOrders();
  $('modePill').textContent='LIVE · LUGEMINE';$('connectionText').textContent='Reaalsed tellimused';
  $('dataSourceLabel').textContent='● LIVE · AINULT LUGEMISEKS';
  $('bottomMessage').textContent='Reaalsed tellimused · ainult lugemiseks';
  liveButton.textContent='✓ LIVE · Peata';document.body.classList.add('live-active');
  liveInfo.dataset.lastSuccess=String(lastLiveSync);
  liveStatus('● Ühendatud · '+new Date(lastLiveSync).toLocaleTimeString('et-EE',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit',second:'2-digit'})+' · 10 s (avatud vaates)', 'ok');
  liveNotify(fresh);
  window.dispatchEvent(new CustomEvent('pp150:live-synced',{detail:{ordersCount:incoming.length,newOrders:incoming.filter(o=>o.status==='new').length,activeOrders:incoming.filter(o=>o.status==='active').length,newlyArrived:fresh,lastSuccess:lastLiveSync,requestMs,serverTimestamp:Number(data.updated_at||0)*1000}}));
 }catch(e){
  if(!liveMode||epoch!==liveEpoch)return;
  // v19.19: hidden tab / just came back -> no error on screen, no sound; data is marked not fresh (taps wait), retry soon.
  if(pp19190Quiet()){window.pp155LiveFreshAt=0;quiet=true;return;}
  liveFailures++;window.pp155LiveFreshAt=0;document.body.classList.add('live-connection-error');
  // Last known records are recoverable for this authenticated browser tab only.
  // Never unlock status buttons while showing stale data.
  if(!previewOrders||!previewOrders.length){const cached=loadLiveCache();if(cached){
    window.pp153RawLiveOrders=cached.orders;
    previewOrders=cached.orders.map(o=>window.PPKitchenStatus?.overlay(o)??o);
    renderOrders();renderAux();
    document.body.dataset.pp154CacheAge=String(Math.floor((Date.now()-cached.at)/1000));
  }}
  // Keep previous known orders visible, explicitly marked as stale.
  document.body.classList.add('live-active');$('modePill').textContent='LIVE · VIGA';$('connectionText').textContent='Ühenduse viga';
  $('dataSourceLabel').textContent='● LIVE · ANDMED AEGUNUD';
  $('bottomMessage').textContent='Ühenduse viga. Näidatud andmed võivad olla aegunud.';
  liveButton.textContent='⚠ LIVE · Peata';
  liveStatus('⚠ Ühenduse viga ('+liveEscape(e.message)+') · uus katse automaatselt', 'error');
  window.dispatchEvent(new CustomEvent('pp150:live-failed',{detail:{lastSuccess:lastLiveSync,failures:liveFailures,error:String(e.message).slice(0,80)}}));
 }finally{
  clearTimeout(timeout);
  // An obsolete request must not unset the busy flag of a newer request.
  if(liveRequestController===controller){liveRequestController=null;liveBusy=false;if(liveMode&&epoch===liveEpoch){pp168SchedulePoll();if(quiet&&liveTimer){clearTimeout(liveTimer);liveTimer=setTimeout(()=>refreshLive(),2000);}}}
 }
}
window.pp153UpdateKitchenUI=()=>{
 if(!liveMode||!window.pp153RawLiveOrders)return;
 previewOrders=window.pp153RawLiveOrders.map(o=>window.PPKitchenStatus?.overlay(o)??o);
 renderOrders();renderAux();
};
liveButton.addEventListener('click',async()=>{
 if(liveMode){liveStop();previewOrders=null;updateSourceUI();renderOrders();renderAux();return;}
 liveSoundUnlocked=true;if(sound)window.PPSound?.unlock();liveMode=true;liveEpoch++;liveSeen.clear();liveInitialized=false;
 const sessionEpoch=liveEpoch;liveStatus('LIVE · Ühendamine…','connecting');
 window.pp150LiveConnecting=true;previewOrders=[];document.body.classList.add('live-active');renderOrders();
 await refreshLive();
 // A stop click during the first request must never create a stray polling timer.
 if(liveMode&&liveEpoch===sessionEpoch)pp168SchedulePoll();
});
// v19.19 owner 17.12 «ошибка вылетает, если скрываю окно на кухне»: while the tab is hidden the browser stops or kills
// the LIVE request, so on return the kitchen flashed «Ühenduse viga» / «LIVE-andmed pole N s uuenenud» (+ offline sound).
// Hidden and the first 20 s back = quiet: a failed request just retries in 2 s; a real outage still shows after that.
document.addEventListener('visibilitychange',()=>{
 if(document.hidden)pp19190Resume(true);else pp19190ShownAt=Date.now();
 if(!liveMode)return;if(document.hidden){clearTimeout(liveTimer);liveTimer=null;}else refreshLive()});
// UI refresh action reuses the SAME existing read-only request pipeline; no extra poller.
document.addEventListener('pp:refresh-live',()=>{if(liveMode)refreshLive()});
// Keep the just-arrived marker fresh without creating a second network request.
setInterval(()=>{if(liveMode&&liveRecent.size)decorateNewLiveOrders()},5000);
// LIVE is strictly read-only: even if a UI action is reintroduced by a future refactor, block writes.
// Existing event listeners reference the original function, so enforce the same guard at capture phase.
for(const id of ['newOrders','activeOrders'])$(id).addEventListener('click',e=>{
 if(!liveMode)return;const btn=e.target.closest('[data-action]');
 if(btn&&btn.dataset.action!=='details'){e.stopImmediatePropagation();e.preventDefault();toast('LIVE: ainult lugemiseks');}
},true);


// v3.5: Collapsible search and sorting, without hiding the order columns.
(function(){
 const btn=document.getElementById('toggleKitchenTools');
 const panel=document.getElementById('kitchenTools');
 if(!btn||!panel)return;
 let expanded=false;
 const apply=()=>{panel.classList.toggle('tools-open',expanded);btn.setAttribute('aria-expanded',String(expanded));btn.querySelector('span').textContent=expanded?'⌃':'⌄';};
 btn.addEventListener('click',()=>{expanded=!expanded;apply()});
 apply();
})();

/* v11.1: clearer customer names and finished history; LIVE stays read-only. */
// Print only the visible day report, without touching upstream orders.
document.getElementById('pp105-print')?.addEventListener('click',()=>{renderDailyReport();const section=document.querySelector('.pp105-report');if(!section)return;const w=window.open('','_blank','width=820,height=700');if(!w){(window.PP2140?window.PP2140.tell:alert)('Luba hüpikaknad printimiseks');return;}w.document.write('<!doctype html><html lang="et"><meta charset="utf-8"><title>Peetri Pizza · Päevaaruanne</title><style>body{font:16px system-ui;padding:32px;color:#161616}h3{font-size:26px}.pp105-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}.pp105-grid>div{padding:16px;border:1px solid #ccc;border-radius:8px}small{display:block;color:#555}strong{font-size:24px}.pp105-disclaimer{font-size:12px;color:#555;margin-top:24px}button{display:none}</style>'+section.outerHTML+'</html>');w.document.close();w.focus();setTimeout(()=>w.print(),300);});
