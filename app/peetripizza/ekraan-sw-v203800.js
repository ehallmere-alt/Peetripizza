/* Peetri Pizza v20.38 — keeps a pizzeria screen (tv.php) going without the internet, also after the power was off: the page, the pictures and
   the videos of its kava are stored on the screen. Only files the player names; nothing else of the site goes through here. */
'use strict';
const BOX='pp-ekraan-1';
const own=u=>{const x=new URL(u,self.registration.scope);return x.origin===self.location.origin?x.href:'';};
const isPage=u=>/\/tv\.php$/.test(u.pathname)&&!u.searchParams.has('j')&&!u.searchParams.has('m')&&!u.searchParams.has('f')&&!u.searchParams.has('nr')&&!u.searchParams.has('eel');
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
self.addEventListener('message',e=>{
  const L=e.data&&e.data.failid;if(!Array.isArray(L))return;const want=L.map(own).filter(Boolean);
  e.waitUntil(caches.open(BOX).then(c=>c.keys().then(K=>{
    const have=K.map(r=>r.url),old=K.filter(r=>!isPage(new URL(r.url))&&want.indexOf(r.url)<0);
    let p=Promise.all(old.map(r=>c.delete(r)));
    want.filter(u=>have.indexOf(u)<0).forEach(u=>{p=p.then(()=>fetch(u,{credentials:'omit'}).then(r=>r.status===200?c.put(u,r):null).catch(()=>null));});
    return p;
  })));
});
const piece=(req,res)=>{
  const m=/^bytes=(\d+)-(\d*)$/.exec(req.headers.get('range')||'');if(!m)return res;
  return res.blob().then(b=>{const a=+m[1],z=m[2]?Math.min(+m[2],b.size-1):b.size-1;if(a>z)return new Response('',{status:416,headers:{'Content-Range':'bytes */'+b.size}});
    return new Response(b.slice(a,z+1),{status:206,headers:{'Content-Type':res.headers.get('Content-Type')||'','Content-Range':'bytes '+a+'-'+z+'/'+b.size,'Content-Length':String(z-a+1),'Accept-Ranges':'bytes'}});});
};
self.addEventListener('fetch',e=>{
  const r=e.request,u=new URL(r.url);if(r.method!=='GET'||u.origin!==self.location.origin)return;
  if(isPage(u)){
    e.respondWith(Promise.race([fetch(r),new Promise((ok,no)=>setTimeout(()=>no(new Error('aeg')),12000))])
      .then(x=>{if(x.status===200&&u.searchParams.has('c')){const y=x.clone();e.waitUntil(caches.open(BOX).then(c=>c.keys().then(K=>Promise.all(K.filter(k=>isPage(new URL(k.url))&&k.url!==r.url).map(k=>c.delete(k)))).then(()=>c.put(r.url,y))));}
        if(x.status>=500)throw new Error('server');return x;})
      .catch(err=>caches.open(BOX).then(c=>c.match(r.url).then(h=>h||(u.searchParams.has('c')?null:c.keys().then(K=>{const k=K.filter(k=>isPage(new URL(k.url)))[0];return k?c.match(k):null;}))).then(h=>{if(h)return h;throw err;}))));
    return;
  }
  if(u.searchParams.has('m')||u.searchParams.has('f')||/\/assets\//.test(u.pathname))e.respondWith(caches.open(BOX).then(c=>c.match(r.url)).then(h=>h?piece(r,h):fetch(r)));
});
