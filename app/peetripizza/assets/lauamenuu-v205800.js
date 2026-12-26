/* Peetri Pizza v20.58 (227): «Saada menüü sõbrale» in m.php. Opens the share sheet of the phone, else copies the link. Nothing is sent or kept by us. */
(()=>{'use strict';
const b=document.getElementById('saada'),s=document.getElementById('saadetud');if(!b)return;
const url=new URL(b.dataset.u,location.href).href,text=b.dataset.t;
if(!navigator.share&&!(navigator.clipboard&&navigator.clipboard.writeText))return;
b.hidden=false;
b.addEventListener('click',async()=>{
  s.textContent='';
  if(navigator.share){try{await navigator.share({title:text,text,url});return;}catch(e){if(e&&e.name==='AbortError')return;}}
  try{await navigator.clipboard.writeText(url);s.textContent=b.dataset.ok;}catch{s.textContent=url;}
});
})();
