/* Peetri Pizza v19.13 — Robinsoni OS → Köögile «Kellele» (owner 16.12 «не так громоздко»).
   One line «Kõik pitseeriad (N)» / «M valitud»; Kõik / Mitte ühtegi; a form with nobody chosen is not sent
   (the server reads «nobody» as «everybody», so the button would surprise). Only touches .to13 fieldsets. */
(function(){
  'use strict';
  function count(fs){
    var boxes=fs.querySelectorAll('input[type=checkbox]'),on=0,i;for(i=0;i<boxes.length;i++)if(boxes[i].checked)on++;
    var c=fs.querySelector('.c13');if(c){var all=+c.getAttribute('data-all')||boxes.length;
      c.textContent=on===all?'Kõik pitseeriad ('+all+')':(on===0?'Vali vähemalt üks':on+' / '+all+' valitud');
      c.classList.toggle('none13',on===0);}
    return on;
  }
  function init(){
    var list=document.querySelectorAll('fieldset.to13');
    Array.prototype.forEach.call(list,function(fs){
      if(fs.getAttribute('data-i13'))return;fs.setAttribute('data-i13','1');count(fs);
      fs.addEventListener('change',function(){count(fs);});
      fs.addEventListener('click',function(ev){var b=ev.target.closest&&ev.target.closest('[data-pick13]');if(!b)return;ev.preventDefault();
        var v=b.getAttribute('data-pick13')==='1';Array.prototype.forEach.call(fs.querySelectorAll('input[type=checkbox]'),function(x){x.checked=v;});count(fs);});
      var f=fs.form||fs.closest('form');
      if(f)f.addEventListener('submit',function(ev){if(count(fs)===0){ev.preventDefault();var d=fs.querySelector('details');if(d)d.open=true;}});
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
  // the page body is swapped on live refresh / tab slide: pick up new fieldsets
  new MutationObserver(function(){if(document.querySelector('fieldset.to13:not([data-i13])'))init();}).observe(document.documentElement,{childList:true,subtree:true});
})();
