/* Peetri Pizza v21.0.86 (300) — the menu behind the QR (m.php) opens again without the internet: the pages the guest has already seen, with their
   own pictures. Only m.php and assets it shows; the newest page always comes from the server first. Nothing about the visitor is kept or sent. */
'use strict';
const BOX='pp-menuu-1',MAX=12;
const isMenu=u=>u.origin===self.location.origin&&/\/m\.php$/.test(u.pathname)&&u.searchParams.has('c')&&!u.searchParams.has('eel');
const isFile=u=>u.origin===self.location.origin&&/\/assets\/.+\.(?:css|js|webp|png|jpg|woff2)$/.test(u.pathname);
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
/* keeps the last pages; a page that is saved again goes to the end */
const keep=async(url,res)=>{
  const c=await caches.open(BOX);await c.delete(url);await c.put(url,res);
  const P=(await c.keys()).filter(r=>isMenu(new URL(r.url)));await Promise.all(P.slice(0,Math.max(0,P.length-MAX)).map(r=>c.delete(r)));
};
/* an old stylesheet or script of the same name makes room for the new version */
const keepFile=async(url,res)=>{
  const c=await caches.open(BOX),u=new URL(url);await c.put(url,res);
  await Promise.all((await c.keys()).filter(r=>{const x=new URL(r.url);return x.pathname===u.pathname&&x.search!==u.search;}).map(r=>c.delete(r)));
};
const saved=async url=>{
  const c=await caches.open(BOX),u=new URL(url);let h=await c.match(url);
  if(!h){const K=(await c.keys()).filter(r=>{const x=new URL(r.url);return isMenu(x)&&x.searchParams.get('c')===u.searchParams.get('c')&&!x.searchParams.has('v')&&(!u.searchParams.has('l')||x.searchParams.get('l')===u.searchParams.get('l'));});
    if(K.length)h=await c.match(K[K.length-1]);}
  if(!h)return null;
  const H=new Headers(h.headers);['content-length','content-encoding'].forEach(x=>H.delete(x)); // the text is already unpacked and longer now
  return new Response((await h.text()).replace('<body ','<body data-vana="1" '),{status:200,headers:H});
};
self.addEventListener('message',e=>{
  const d=e.data||{};if(typeof d.leht!=='string'||!Array.isArray(d.failid))return;
  e.waitUntil((async()=>{
    const u=new URL(d.leht);if(isMenu(u)&&u.searchParams.has('l')){const r=await fetch(u.href,{credentials:'omit'});if(r.status===200)await keep(u.href,r);}
    const c=await caches.open(BOX);
    for(const f of d.failid){const x=new URL(f);if(!isFile(x)||await c.match(x.href))continue;try{const r=await fetch(x.href,{credentials:'omit'});if(r.status===200)await keepFile(x.href,r);}catch(_){}}
  })().catch(()=>{}));
});
self.addEventListener('fetch',e=>{
  const r=e.request,u=new URL(r.url);if(r.method!=='GET')return;
  if(r.mode==='navigate'&&isMenu(u)){
    e.respondWith((async()=>{
      const same=await caches.open(BOX).then(c=>c.match(u.href)).catch(()=>null),back=()=>saved(u.href).catch(()=>null);
      try{
        const net=fetch(r),x=await(same?Promise.race([net,new Promise((_,no)=>setTimeout(()=>no(new Error('aeg')),8000))]):net);
        if(x.status>=500)return await back()||x;
        if(x.status===200){const y=x.clone();e.waitUntil(keep(u.href,y).catch(()=>{}));}
        return x;
      }catch(err){const old=await back();if(old)return old;throw err;}
    })());return;
  }
  if(isFile(u))e.respondWith((async()=>{
    const h=await caches.open(BOX).then(c=>c.match(u.href)).catch(()=>null);if(h)return h;
    const x=await fetch(r);if(x.status===200&&u.searchParams.has('v')||x.status===200&&/\.(?:webp|png|jpg|woff2)$/.test(u.pathname)){const y=x.clone();e.waitUntil(keepFile(u.href,y).catch(()=>{}));}
    return x;
  })());
});
