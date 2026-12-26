/* Peetri Pizza v20.61 (238) — raske.php: print button and the language this device chose last time (the same memory as Köögi juhend). */
(function(){
 'use strict';
 const KEY='pp-juhend-lang-v1846',b=document.getElementById('abi-print'),here=document.body.dataset.lang||'et',q=new URLSearchParams(location.search);
 if(b)b.addEventListener('click',()=>window.print());
 try{
  if(q.get('lang')){localStorage.setItem(KEY,here);return;}
  const saved=localStorage.getItem(KEY);
  if(saved&&saved!==here&&/^(et|ru|en)$/.test(saved)){q.set('lang',saved);location.replace('?'+q+location.hash);}
 }catch(_){}
})();
