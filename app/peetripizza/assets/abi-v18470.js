/* Peetri Pizza v18.47 — "Kui midagi ei tööta": print button, and the language this device chose last time
 * (same memory as Köögi juhend, so a Russian-speaking cook gets Russian on both). */
(function(){
 'use strict';
 const KEY='pp-juhend-lang-v1846';
 const b=document.getElementById('abi-print');
 if(b)b.addEventListener('click',()=>window.print());
 const here=document.body.dataset.lang||'et';
 const asked=new URLSearchParams(location.search).get('lang');
 try{
  if(asked){localStorage.setItem(KEY,here);return;}
  const saved=localStorage.getItem(KEY);
  if(saved&&saved!==here&&/^(et|ru|en)$/.test(saved))location.replace('?lang='+saved+(new URLSearchParams(location.search).get('brand')==='pappa'?'&brand=pappa':'')+location.hash);
 }catch(_){}
})();
