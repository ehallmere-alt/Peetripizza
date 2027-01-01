/* Peetri Pizza v21.0.72 — Robinsoni OS «Kes toob»: «Ei too» and a courier can not stand together. Without this script the server refuses such a pair. */
(function(){
 'use strict';
 document.addEventListener('change',function(e){
  var b=e.target;if(!b||b.type!=='checkbox'||!b.checked||!b.closest)return;
  var g=b.closest('.c72');if(!g)return;
  g.querySelectorAll('input').forEach(function(x){if(x!==b&&(b.value==='n'||x.value==='n'))x.checked=false;});
 });
 // v21.0.76: the same courier for every pizzeria that is not marked yet. Only ticks, nothing is saved before «Salvesta».
 function all(k){return [].slice.call(document.querySelectorAll('#todo76 input[value="'+k+'"]')).filter(function(x){var n=x.closest('.c72').querySelector('input[value="n"]');return !n||!n.checked;});} // «Ei too» marked by hand stays
 function show(){var f=document.getElementById('koik76');if(!f)return;f.hidden=false;
  [].forEach.call(f.querySelectorAll('button'),function(b){b.setAttribute('aria-pressed',all(b.getAttribute('data-f76')).every(function(x){return x.checked;})&&all('w').length?'true':'false');});}
 document.addEventListener('click',function(e){
  var b=e.target&&e.target.closest?e.target.closest('[data-f76]'):null;if(!b)return;
  var L=all(b.getAttribute('data-f76')),on=!L.every(function(x){return x.checked;});
  L.forEach(function(x){if(x.checked!==on){x.checked=on;x.dispatchEvent(new Event('change',{bubbles:true}));}});show();
 });
 document.addEventListener('change',function(e){if(e.target&&e.target.closest&&e.target.closest('#todo76'))show();});
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',show);else show();
})();
