/* Peetri Pizza v20.69 — Partnerid: the mail link follows the letter (292); everything for a new pizzeria in one ZIP (293).
   Sheets are the pages of Trükised, made by window.PPTrykk (os-trykikoda-v204500.js). Nothing is sent. */
(()=>{'use strict';
 const lim=ms=>window.AbortSignal&&AbortSignal.timeout?AbortSignal.timeout(ms):undefined; // v21.0.46: an answer that never comes does not hold the page
 const $=id=>document.getElementById(id),s=$('ks69'),b=$('kb69'),m=$('km69');
 if(s&&b&&m){const up=()=>{m.href='mailto:'+encodeURIComponent(m.dataset.to)+'?subject='+encodeURIComponent(s.value)+'&body='+encodeURIComponent(b.value.replace(/\r?\n/g,'\r\n'));};s.addEventListener('input',up);b.addEventListener('input',up);}

 const box=$('pk69'),go=$('go69'),say=$('sa69'),K=window.PPTrykk;if(!box||!go||!K||!K.take)return;
 const slug=t=>t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')||'pitseeria';
 const get=async u=>{const r=await fetch(u,{credentials:'same-origin',signal:lim(60000)});if(!r.ok)throw new Error('fail');return r.blob();};
 go.addEventListener('click',async()=>{
  const L=[...box.querySelectorAll('input')],on=L.filter(x=>x.checked);if(!on.length){say.textContent='Vali vähemalt üks osa.';return;}
  const d=box.dataset,name=(d.b==='pappa'?'pappa':'peetri')+'-pizza-'+slug(d.n),F=[],got=[],miss=[];
  const mark=(x,t,bad)=>{const e=x.closest('li').querySelector('em');e.textContent=t;e.className=bad?'bad69':'';};
  go.disabled=true;L.forEach(x=>{x.disabled=true;mark(x,'');});let n=0;
  for(const x of on){
   const t=x.closest('label').textContent.trim();say.textContent='Teen pakki: '+(++n)+' / '+on.length+'. Ära sulge lehte.';mark(x,'teen…');
   try{
    if(x.value==='raamat')F.push(['standardite-raamat.html',await get('./?v=votjad&osa=pakk&fail=raamat&b='+d.b)]);
    else if(x.value==='logod'){
     const A=JSON.parse(d.f),R=[];for(let i=0;i<A.length;i+=8)R.push(...await Promise.all(A.slice(i,i+8).map(async([u,f])=>['brand/'+f,await get(u)])));
     F.push(...R,['brand/varvid.txt',new Blob(['\ufeff'+d.c.replace(/\n/g,'\r\n')+'\r\nLogo ümber jäta vaba ruumi. Logo värve ja kuju ära muuda.\r\n'],{type:'text/plain'})]);
    }else{
     const S=await K.take('v=trykised&osa='+x.value+'&id='+d.id+(x.value==='retseptid'?'&joon=1':''),x.dataset.c,$('tm69'));if(!S.length)throw new Error('tühi');
     F.push([(x.value==='retseptid'?'kook/':'trykised/')+x.dataset.f+'.pdf',await K.pdf(await K.sheets(S,1,x.value==='retseptid'?200:300),true)]);
    }
    got.push(t);mark(x,'✓');
   }catch(_){miss.push(t);mark(x,'jäi välja',true);}
  }
  $('tm69').textContent='';
  if(F.length){
   F.push(['loe-mind.txt',new Blob(['\ufeff'+[(d.b==='pappa'?'Pappa Pizza':'Peetri Pizza')+', '+d.n,new Date().toLocaleDateString('et-EE'),'','Pakis on:',...got.map(t=>'- '+t),'','Alusta failist standardite-raamat.html: see avaneb brauseris ka ilma internetita.','Lehed kaustades trykised ja kook prindi 100% suuruses.','','Robinsoni Restoranid',''].join('\r\n')],{type:'text/plain'})]);
   K.save(await K.zip(F.map(([f,x])=>[name+'/'+f,x])),name+'.zip');
   say.textContent='Fail '+name+'.zip on allalaadimistes.'+(miss.length?' Jäi välja: '+miss.join(', ')+'.':'');
  }else say.textContent='Pakki ei saanud teha. Ava leht arvutis Chrome’is.';
  go.disabled=false;L.forEach(x=>{x.disabled=false;});
 });
})();
