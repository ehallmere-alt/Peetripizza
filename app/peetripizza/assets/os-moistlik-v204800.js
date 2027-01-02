/* Peetri Pizza v20.48 (173) — «Prindi A4» under every page with numbers. The page is shrunk just enough for one sheet;
   when even 58% is not enough, it prints readable on several sheets. Ctrl+P does the same. */
(function(){
  'use strict';
  var b=document.querySelector('[data-pr48]'),m=document.querySelector('main.in');if(!m)return;
  if(!b){var q=m.querySelector('.qt48');if(q)m.insertBefore(q,m.firstChild);return;} // v21.0.11: a list without the button, only the title for Ctrl+P
  var fold=[],W=718,H=1010; // A4 minus 10 mm margins, CSS px
  function on(){
    if(document.body.classList.contains('pr48on'))return;
    document.body.classList.add('pr48on');
    fold=fold.concat([].filter.call(m.querySelectorAll('.vm98:not([open]),.mr99:not([open])'),function(d){return d.open=true;})); // v21.0.99: «Veel N» of a long list is on the paper too
    var t=m.querySelector('.ph48');if(t&&m.firstChild!==t)m.insertBefore(t,m.firstChild);
    var z=1,k=document.body.classList.contains('v-punktid')?1.35:1.03; // paper is narrower than the screen: the narrow rules make Täna a third taller than measured here
    for(;z>=0.58;z-=0.04){m.style.setProperty('width',Math.floor(W/z)+'px','important');if(m.scrollHeight*z*k<=H)break;}
    if(z<0.58){ // several sheets: as few as possible, letters as big as that allows
      var best=99,bz=0.74,y,n;
      for(y=0.78;y>=0.62;y-=0.04){m.style.setProperty('width',Math.floor(W/y)+'px','important');n=Math.ceil(m.scrollHeight*y*1.03/H);if(n<best){best=n;bz=y;}}
      z=bz;m.style.setProperty('width',Math.floor(W/z)+'px','important');
    }
    m.style.zoom=String(z);
  }
  function off(){fold.forEach(function(d){d.open=false;});fold=[];document.body.classList.remove('pr48on');m.style.zoom='';m.style.removeProperty('width');}
  window.addEventListener('beforeprint',on);window.addEventListener('afterprint',off);
  document.addEventListener('click',function(e){if(!e.target.closest||!e.target.closest('[data-pr48]'))return;on();try{window.print();}catch(_){}setTimeout(off,1500);});
})();
