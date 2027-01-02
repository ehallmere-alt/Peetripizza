/* Robinsoni OS 19.57: (3) a link to a report inside «Veel aruandeid» opens the fold. */
(function(){
  'use strict';
  function openTo(){
    var h=location.hash;if(!h||h.length<2)return;
    var el=null;try{el=document.getElementById(decodeURIComponent(h.slice(1)));}catch(_){}
    if(!el)return;
    for(var p=el;p&&p!==document.body;p=p.parentElement){if(p.tagName==='DETAILS'&&!p.open)p.open=true;}
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',openTo);else openTo();
  window.addEventListener('hashchange',openTo);
})();
