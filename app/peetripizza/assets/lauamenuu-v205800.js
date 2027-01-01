/* Peetri Pizza v20.58 (227): «Saada menüü sõbrale» in m.php. Opens the share sheet of the phone, else copies the link. Nothing is sent or kept by us.
   v21.0.86 (300): the menu stays in the phone for the next time without the internet (menuu-sw-v218600.js). */
(()=>{'use strict';
const b=document.getElementById('saada'),s=document.getElementById('saadetud');
if(b&&(navigator.share||(navigator.clipboard&&navigator.clipboard.writeText))){
  const url=new URL(b.dataset.u,location.href).href,text=b.dataset.t;
  b.hidden=false;
  b.addEventListener('click',async()=>{
    s.textContent='';
    if(navigator.share){try{await navigator.share({title:text,text,url});return;}catch(e){if(e&&e.name==='AbortError')return;}}
    try{await navigator.clipboard.writeText(url);s.textContent=b.dataset.ok;}catch{s.textContent=url;}
  });
}
/* only pictures already on the screen are saved, so no extra data is used; the saved page carries a language and is not counted as an opening */
if(b&&'serviceWorker' in navigator&&window.isSecureContext&&!document.body.dataset.vana&&!/[?&]eel=/.test(location.search))window.addEventListener('load',async()=>{
  try{
    await navigator.serviceWorker.register('menuu-sw-v218600.js',{scope:'./m.php'});
    const g=await navigator.serviceWorker.getRegistration('./m.php'),w=g&&(g.active||g.waiting||g.installing);if(!w)return;
    const F=[...document.querySelectorAll('link[rel=stylesheet],script[src]')].map(x=>x.href||x.src).concat([...document.images].filter(i=>i.complete&&i.naturalWidth).map(i=>i.src),performance.getEntriesByType('resource').map(r=>r.name).filter(n=>/\.woff2$/.test(n)));
    w.postMessage({leht:new URL(b.dataset.u,location.href).href,failid:[...new Set(F)]});
  }catch(_){}
});
})();
