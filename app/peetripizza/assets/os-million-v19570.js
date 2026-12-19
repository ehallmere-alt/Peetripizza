/* Robinsoni OS 19.57: (3) a link to a report inside «Veel aruandeid» opens the fold; the colour legend takes the bars' own colours. */
(function(){
  'use strict';
  function openTo(){
    var h=location.hash;if(!h||h.length<2)return;
    var el=null;try{el=document.getElementById(decodeURIComponent(h.slice(1)));}catch(_){}
    if(!el)return;
    for(var p=el;p&&p!==document.body;p=p.parentElement){if(p.tagName==='DETAILS'&&!p.open)p.open=true;}
  }
  function legend(){
    var leg=document.querySelectorAll('.pz92 ul.leg570 li');
    for(var i=0;i<leg.length;i++){
      var k=leg[i].className.split(' ')[0];if(!k)continue;
      var sec=leg[i].closest('.pz92'),bar=sec&&sec.querySelector('svg .bar.'+k),dot=leg[i].querySelector('i');
      if(!bar||!dot)continue;
      var f=getComputedStyle(bar).fill;if(f&&f!=='none')dot.style.background=f;
    }
  }
  function go(){openTo();legend();}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();
  window.addEventListener('hashchange',openTo);
})();
