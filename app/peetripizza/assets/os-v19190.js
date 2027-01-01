/* Peetri Pizza v19.19 — Robinsoni OS → Seaded: one section at a time (owner 17.12 «как в лучшей админке»).
   Computer: menu left, the chosen section right (the first one if none). Phone: the menu, a tap opens the section,
   «‹ Seaded» goes back to the menu. The address keeps #section, so old links (#kontaktid, #lisa…) open the right one.
   Without this script every section simply shows under the menu. Nothing here talks to the server. */
(function(){
  'use strict';
  var box=document.getElementById('st19');if(!box)return;
  var wide=window.matchMedia('(min-width: 900px)');
  var secs=Array.prototype.slice.call(box.querySelectorAll('.st19-sec'));
  var links=Array.prototype.slice.call(box.querySelectorAll('[data-st19]'));
  // v19.85: a section can name its menu key in data-st19-sec when its id is taken by a table inside it
  // (Lülitid: section #lulitid74, menu key «lulitid», the table keeps #lulitid). Without this Lülitid never opened.
  function key(s){return s.getAttribute('data-st19-sec')||s.id;}
  function has(id){for(var i=0;i<secs.length;i++)if(key(secs[i])===id)return true;return false;}
  function show(id){
    if(!has(id))id='';
    if(!id&&wide.matches&&secs.length)id=key(secs[0]);
    secs.forEach(function(s){s.classList.toggle('on',key(s)===id);});
    links.forEach(function(a){var on=a.getAttribute('data-st19')===id;a.classList.toggle('on',on);if(on)a.setAttribute('aria-current','true');else a.removeAttribute('aria-current');});
    box.classList.toggle('has19',!!id);
    return id;
  }
  function fromHash(){var h=(location.hash||'').replace('#','');return has(h)?h:'';}
  box.classList.add('js19');
  show(fromHash()||box.getAttribute('data-open')||'');
  box.addEventListener('click',function(ev){
    var a=ev.target.closest&&ev.target.closest('[data-st19],[data-st19-back]');if(!a)return;
    ev.preventDefault();
    var id=a.hasAttribute('data-st19-back')?'':a.getAttribute('data-st19');
    // v21.0.68: on the phone a section is a step of its own, the phone's «back» returns to the list
    if(!id&&history.state&&history.state.st19){history.back();return;}
    show(id);
    var url=location.pathname+location.search.replace(/([?&])ok=[^&]*&?/,'$1').replace(/[?&]$/,'')+(id?'#'+id:'');
    try{if(id&&!wide.matches)history.pushState({st19:1},'',url);else history.replaceState(null,'',url);}catch(_){}
    if(!wide.matches)window.scrollTo(0,0);
  });
  function follow(){var h=(location.hash||'').replace('#','');if(h&&!has(h))return;show(h);if(h)window.scrollTo(0,0);}
  window.addEventListener('hashchange',follow);window.addEventListener('popstate',follow);
  // v21.0.68: a link with #section opens at the heading; the browser jumped into the middle of Lülitid
  if(fromHash()){var up=function(){window.scrollTo(0,0);};up();window.addEventListener('load',function(){setTimeout(up,0);});}
  var onWide=function(){if(wide.matches&&!box.classList.contains('has19'))show('');};
  if(wide.addEventListener)wide.addEventListener('change',onWide);else if(wide.addListener)wide.addListener(onWide);
})();
