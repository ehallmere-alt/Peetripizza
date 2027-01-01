/* Peetri Pizza v21.0.72 — Robinsoni OS «Kes toob»: «Ei too» and a courier can not stand together. Without this script the server refuses such a pair. */
(function(){
 'use strict';
 document.addEventListener('change',function(e){
  var b=e.target;if(!b||b.type!=='checkbox'||!b.checked||!b.closest)return;
  var g=b.closest('.c72');if(!g)return;
  g.querySelectorAll('input').forEach(function(x){if(x!==b&&(b.value==='n'||x.value==='n'))x.checked=false;});
 });
})();
