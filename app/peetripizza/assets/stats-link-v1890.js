/* Peetri Pizza v18.90 — one Statistika: Halduskeskus opens dashboard.php#statistika, this opens the kitchen's own Statistika page
 * (the same as the header button) once the board is ready, then removes the hash. */
(function(){
 'use strict';
 if(location.hash!=='#statistika')return;
 let n=0;
 const open=()=>{
  const b=document.querySelector('#drawer [data-page="statistics"]');
  if(!b||!document.getElementById('ordersPage')){if(++n<40)setTimeout(open,150);return;}
  b.click();
  try{history.replaceState(null,'',location.pathname+location.search);}catch(_){}
 };
 window.addEventListener('load',()=>setTimeout(open,200),{once:true});
})();
