/* Peetri Pizza v20.38 — the parts of a kava as ready pictures (tv.php?…&failid=1) for a screen system that takes only files, such as
   Wiscreen. Runs in the browser of the owner: every part is drawn by the same HTML and CSS as on the screen, exactly 1920×1080 or 1080×1920. */
(()=>{'use strict';
const B=document.body,q=new URLSearchParams(location.search),tall=q.get('pysti')==='1',W=tall?1080:1920,H=tall?1920:1080,list=document.getElementById('failid'),all=document.getElementById('koik'),say=document.getElementById('seis');
const data=async u=>{const r=await fetch(u);if(!r.ok)throw new Error(u);const b=await r.blob();return await new Promise((ok,no)=>{const f=new FileReader();f.onload=()=>ok(f.result);f.onerror=no;f.readAsDataURL(b);});};
const load=u=>new Promise((ok,no)=>{const i=new Image();i.onload=()=>ok(i);i.onerror=no;i.src=u;});
const seen={};const cached=u=>seen[u]=seen[u]||data(u);
let css='';
const style=async()=>{let t=await (await fetch('assets/ekraan-v203800.css?v=20.82.0')).text();for(const m of [...t.matchAll(/url\(([^)"]+)\)/g)])t=t.replace(m[0],'url('+await cached('assets/'+m[1])+')');return t.replace(/([\d.]+)rem/g,(x,n)=>n*10+'px')+'.kiht{transition:none!important}';};
const canvas=()=>{const c=document.createElement('canvas');c.width=W;c.height=H;return c;};
const draw=async(html,br)=>{
  const d=document.implementation.createHTMLDocument('').createElement('div');d.innerHTML=html;
  for(const i of d.querySelectorAll('img')){try{i.setAttribute('src',await cached(i.getAttribute('src')));}catch{i.remove();}}
  for(const i of d.querySelectorAll('image')){const h=i.getAttribute('href')||i.getAttribute('xlink:href');if(h&&!h.startsWith('data:'))i.setAttribute('href',await cached(h));}
  const x=new XMLSerializer().serializeToString(d);
  const svg='<svg xmlns="http://www.w3.org/2000/svg" width="'+W+'" height="'+H+'"><foreignObject width="'+W+'" height="'+H+'"><div xmlns="http://www.w3.org/1999/xhtml" class="'+br+(tall?' pysti':'')+'" style="position:relative;width:'+W+'px;height:'+H+'px;font:800 16px Montserrat,Arial,sans-serif;color:#161616"><style>'+css.replace(/&/g,'&amp;').replace(/</g,'&lt;')+'</style><div class="kiht leht on">'+x.replace(/^<div[^>]*>/,'').replace(/<\/div>$/,'')+'</div></div></foreignObject></svg>';
  const im=await load('data:image/svg+xml;charset=utf-8,'+encodeURIComponent(svg)),c=canvas(),g=c.getContext('2d');
  /* Safari shows the pictures inside only on a later drawing */
  for(let i=0;i<3;i++){g.drawImage(im,0,0);await new Promise(r=>setTimeout(r,i?120:40));}
  g.drawImage(im,0,0);return c;
};
const jpg=c=>new Promise((ok,no)=>c.toBlob(b=>b?ok(b):no(new Error('jpg')),'image/jpeg',.93));
const add=(url,name,video)=>{const li=document.createElement('li'),a=document.createElement('a');a.href=url;a.download=name;const p=document.createElement(video?'video':'img');p.src=url;if(video){p.muted=true;p.preload='metadata';}else p.alt='';const s=document.createElement('span');s.textContent='Laadi alla';a.append(p,s);li.append(a);list.append(li);return a;};
(async()=>{
  try{
    const f=await (await fetch('tv.php?j=1&eel=2&c='+B.dataset.c+'&id='+B.dataset.id)).json();css=await style();let n=0,bad=0;const links=[];
    for(const s of f.l){n++;say.textContent='Teen pilte: '+n+' / '+f.l.length;const no=String(n).padStart(2,'0'),nm=B.dataset.nimi+'-'+no;
      try{
        if(s.u){const t=await fetch(s.u,{method:'HEAD'}),x=(t.headers.get('Content-Type')||'').split('/')[1];if(!t.ok)throw new Error('fail');links.push(add(s.u,nm+'.'+(x==='jpeg'?'jpg':x),!!s.v));}
        else if(s.r){const c=canvas();await window.PPReklaam.ready(s.r);window.PPReklaam.draw(c,s.r,tall?'pusti':'ekraan');links.push(add(URL.createObjectURL(await jpg(c)),nm+'.jpg'));}
        else links.push(add(URL.createObjectURL(await jpg(await draw(s.h,f.br))),nm+'.jpg'));
      }catch(e){bad++;}
    }
    say.textContent=!links.length?'Kava on tühi või pitseeria menüüd ei saanud lugeda.':'Valmis: '+links.length+(links.length===1?' fail':' faili')+'.'+(bad?' '+bad+' jäi tegemata, laadi leht uuesti.':'');
    if(links.length){all.disabled=false;all.addEventListener('click',async()=>{all.disabled=true;for(const a of links){a.click();await new Promise(r=>setTimeout(r,450));}all.disabled=false;});}
  }catch(e){say.textContent='Pilte ei saanud teha. Laadi leht uuesti või ava see Chrome’is.';}
})();
})();
