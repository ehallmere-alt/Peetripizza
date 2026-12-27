/* Peetri Pizza v21.0.7 — login: a device that never used the Peetri / Pappa switch, but last logged in to a point of the other
 * brand, opens that brand once (its point is not in this list any more). Without this script the two links work the same. */
(function(){
 'use strict';
 const nav=document.getElementById('pl2107-brand');if(!nav||!nav.dataset.other)return;
 try{
  const last=localStorage.getItem('pp-login-place-v175')||'';
  if(!last||!nav.dataset.other.split(',').includes(last)||sessionStorage.getItem('pp2107-auto'))return;
  sessionStorage.setItem('pp2107-auto','1'); // once: with cookies blocked it must not go round and round
  const to=nav.querySelector('a:not([aria-current])');if(to)location.replace(to.href);
 }catch(_){}
})();
