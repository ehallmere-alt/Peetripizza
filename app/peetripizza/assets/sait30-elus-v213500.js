/* 21.0.35: runs inside the concept «Peetri 3.0» before its own script; pp213500_live() puts the data in. S, PT, P, X, t, hm, NOW, pt, wait, nearest are of the concept. */
const OS21=(()=>{'use strict';
const D=/*DATA*/null,t0=Date.now(),low=s=>String(s).trim().toLowerCase();
const of=p=>D.p[(p.pappa?'pappa/':'peetri/')+p.slug];
// hours of a day in minutes, i = -1 yesterday … 7; without OS the week of the concept
const day=(p,i)=>{const o=of(p);if(o&&o.d)return o.d[i+1]||0;if(i<0)return 0;const h=p.h[(D.w+i)%7];return h?[h[0]*60,h[1]*60]:0};
const now=()=>D.m+Math.floor((Date.now()-t0)/60000);
const cur=p=>{if(p.closed)return 0;const m=NOW(),y=day(p,-1),d=day(p,0);if(y&&m+1440<y[1])return [y[0]-1440,y[1]-1440];return d&&m>=d[0]&&m<d[1]?d:0};
const next=p=>{const m=NOW(),d=day(p,0);if(d&&m<d[0]&&!p.closed)return [d,0];for(let i=1;i<8;i++){const x=day(p,i);if(x)return [x,i]}return 0};
const WD=[['esmaspäeval','teisipäeval','kolmapäeval','neljapäeval','reedel','laupäeval','pühapäeval'],['в понедельник','во вторник','в среду','в четверг','в пятницу','в субботу','в воскресенье'],['on Monday','on Tuesday','on Wednesday','on Thursday','on Friday','on Saturday','on Sunday']];
const word=i=>[0,1,2].map(l=>i===0?['täna','сегодня','today'][l]:i===1?['homme','завтра','tomorrow'][l]:WD[l][(D.w+i)%7]);
const line=p=>{if(p.closed)return t('closed');const c=cur(p);if(c)return t('till',{t:hm(c[1])});const n=next(p);if(!n)return t('shut');const w=word(n[1])[S.lang],h=hm(n[0][0]);return ['Kinni, avame '+w+' kell '+h,'Закрыто, откроемся '+w+' в '+h,'Closed, we open '+w+' at '+h][S.lang]};
// hours for the list of times: at least one time while it is open
const h=(p,n)=>{const c=n?(next(p)||[0])[0]:cur(p);if(!c)return 0;return [Math.ceil(c[0]/15)/4,(n?c[1]:Math.max(c[1],Math.ceil((NOW()+wait()+5)/15)*15))/60]};
// «tomorrow» of the concept is the day the pizzeria really opens
const k=x=>{if(x!=='tom'&&x!=='preT')return x;const n=next(pt()),w=word(n?n[1]:1);X.osT=x==='tom'?w:['Vali aeg ja pitsa ootab sind '+w[0]+'.','Выбери время, и пицца будет ждать '+w[1]+'.','Pick a time and your pizza will be waiting '+w[2]+'.'];return 'osT'};
const ex=e=>{const o=of(pt());return !o||!o.t.includes(low(e[0]))};
const has=i=>!(pt().out||[]).includes(i); // Otsas is not offered in the wheel, in «the same again» and as a half
const star=(i,n,a)=>has(i)||!a.some(has); // an empty wheel would break the page
// 21.0.36: what the owner chose in Koduleht → Avaleht
const own=()=>D.x[(pt().pappa?'pappa/':'peetri/')+pt().slug]||{},he=s=>String(s).replace(/[&"<>]/g,c=>'&#'+c.charCodeAt(0)+';');
const first=l=>{const n=own().hp;return n&&pt().menu.some(i=>P[i].n===n&&P[i].img&&IMG[P[i].img]&&has(i))?[n,...l.filter(x=>x!==n)]:l};
// 21.0.37: the pizza of the campaign costs what the campaign says, in its size, with the thin base, on its hours; a half of it does not
const deal=(p,s)=>{const b=own().b;if(!b||!b.c||s!==b.s||low(p.n)!==low(b.n))return 0;const m=NOW();return b.h&&(m<b.h[0]||m>=b.h[1])?0:b.c/100};
const was=p=>{const s=sz(p,S.size),a=deal(p,s),x=a?base(p,s,1):0;return x>a?' <s class="os-was">'+eur(x)+'</s>':''};
const top=()=>{const x=own(),b=x.b,o=[];
  if(x.tx)o.push('<p class="os-tx" role="status">'+he(x.tx[S.lang]||x.tx[0])+'</p>');
  if(b){const i=b.n&&pt().menu.find(j=>low(P[j].n)===low(b.n)&&has(j)),h='<span><b>'+he(b.t)+'</b><small>'+he(b.w)+'</small></span>'+(b.p?'<strong>'+he(b.p)+(b.was?' <s>'+he(b.was)+'</s>':'')+'</strong>':'');
    o.push(i?'<button class="os-bn" data-a="open:'+i+'">'+h+'</button>':'<div class="os-bn">'+h+'</div>')}
  return o.length?'<div class="os-tp n'+o.length+'">'+o.join('')+'</div>':''};
// prices of the site; it gives the smallest size only, the bigger ones move by the same sum
const price=(p,m)=>{const M=l=>new Map(l.map(x=>[low(x[0]),x])),z=M(m.z),g=M(m.g),k=M(m.k);
  p.menu.forEach(i=>{const q=P[i],x=z.get(low(q.n));if(!x||q.free||!q.c)return;const d=x[1]-q.c;if(!d)return;q.c=x[1];if(q.b)q.b=q.b.map(v=>v+d)});
  for(const n in p.groups)p.groups[n].forEach(y=>{const x=g.get(low(y[0]));if(x)y[2]=x[1]});
  (p.combos||[]).forEach(y=>{const x=k.get(low(y.n));if(x){y.c=x[1];if(x[2])y.was=x[2]}})};
const go=()=>{let some=0,all=1;
  for(const id in PT){const p=PT[id],o=of(p),w=D.x[(p.pappa?'pappa/':'peetri/')+p.slug];if(w&&w.m)price(p,w.m);if(!o){all=0;continue}some=1;
    p.closed=o.c;if(o.w)p.w=o.w;
    p.out=p.menu.filter(i=>o.p.includes(low(P[i].n))||P[i].t.some(x=>o.t.includes(low(x))));
    // half and half starts with these two
    if(p.out.some(i=>/^(Pepperoni|Margherita)$/.test(P[i].n)))p.menu.forEach(i=>{if(P[i].hh&&!p.out.includes(i))p.out.push(i)});
    if(o.d){const w=[0,1,2,3,4,5,6].map(i=>[(D.w+i)%7,o.d[i+1]]);if(w.every(x=>!x[1]||x[1][0]%60+x[1][1]%60===0))w.forEach(([i,x])=>{p.h[i]=x?[x[0]/60,x[1]/60]:0})}
    for(const g in p.groups){p.groups[g]=p.groups[g].filter(x=>!o.p.includes(low(x[0])));if(!p.groups[g].length)delete p.groups[g]}
  }
  if(pt().closed){const i=nearest();if(i)S.pt=i}
  X.pre=['Telli ette','Предзаказ','Order ahead'];X.dDay=['Demo: tagasi päris kella','Демо: вернуть настоящее время','Demo: back to the real time'];
  const L=['Lahtiolek, ooteaeg ja otsas on päris','Часы, ожидание и «нет» настоящие','Hours, waiting time and sold out are real'],E=[', osal pitseeriatest näidis',', у части пиццерий пример',', some pizzerias are an example'];
  if(some)X.concept=X.concept.map((s,l)=>s+' '+L[l]+(all?'':E[l])+' ('+D.at+').');
};
return {deal,was,first,top,has,star,now,cur,line,h,k,ex,go}})();
