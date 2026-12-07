/* Peetri Pizza v18.46 — Köögi juhend in EST / РУС / ENG: the device remembers the last language. */
(function(){
 'use strict';
 const KEY='pp-juhend-lang-v1846';
 const q=new URLSearchParams(location.search).get('lang');
 let saved='';try{saved=localStorage.getItem(KEY)||''}catch(_){}
 if(!q&&/^(ru|en)$/.test(saved)){const u=new URLSearchParams(location.search);u.set('lang',saved);location.replace('?'+u);return;} // v18.49: keeps ?brand=pappa
 document.addEventListener('click',e=>{const a=e.target.closest&&e.target.closest('.pp1846-lang a[data-lang]');if(a){try{localStorage.setItem(KEY,a.dataset.lang)}catch(_){}}});
 if(q){try{localStorage.setItem(KEY,q)}catch(_){}}
})();
