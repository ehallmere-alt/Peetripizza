/* Robinsoni OS 20.15 (1): «Esitlus partnerile» as slides. The page itself is not changed: every part is copied into an overlay. */
(function(){
  'use strict';
  var btn=document.querySelector('[data-sl15]'),art=document.querySelector('.es480');if(!btn||!art)return;
  var box=null,S=[],i=0,lock=null,x0=null,moved=false;
  function el(t,c,txt){var n=document.createElement(t);if(c)n.className=c;if(txt)n.textContent=txt;return n;}
  function build(){
    box=el('div','sl15');box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');box.setAttribute('aria-label','Esitlus slaididena');box.tabIndex=-1;
    var cur=null;
    Array.prototype.forEach.call(art.children,function(c){
      var n=c.cloneNode(true);n.querySelectorAll('.es480-more').forEach(function(m){m.remove();});n.querySelectorAll('img').forEach(function(m){m.loading='eager';});
      if(c.classList.contains('es480-nums')&&cur){cur.appendChild(n);return;}
      cur=el('section','es480 s15'+(c.tagName==='HEADER'||c.tagName==='FOOTER'?' dark15':''));cur.appendChild(n);box.appendChild(cur);S.push(cur);
    });
    var bar=el('div','bar15'),p=el('button','','‹'),c=el('span'),n=el('button','','›'),x=el('button','x15','Sulge');
    p.type=n.type=x.type='button';p.setAttribute('aria-label','Eelmine slaid');n.setAttribute('aria-label','Järgmine slaid');
    p.onclick=function(e){e.stopPropagation();go(i-1);};n.onclick=function(e){e.stopPropagation();go(i+1);};x.onclick=function(e){e.stopPropagation();close();};
    bar.append(p,c,n,x);box.appendChild(bar);box._c=c;box._p=p;box._n=n;
    box.addEventListener('click',function(e){if(moved){moved=false;return;}if(e.target.closest('a,button'))return;go(e.clientX<innerWidth/3?i-1:i+1);});
    box.addEventListener('touchstart',function(e){x0=e.touches.length===1?[e.touches[0].clientX,e.touches[0].clientY]:null;moved=false;},{passive:true});
    box.addEventListener('touchend',function(e){if(!x0)return;var t=e.changedTouches[0],dx=t.clientX-x0[0],dy=t.clientY-x0[1];x0=null;
      if(Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.5){go(dx<0?i+1:i-1);e.preventDefault();}else if(Math.abs(dy)>12)moved=true;});
  }
  function go(k){i=Math.max(0,Math.min(S.length-1,k));S.forEach(function(s,j){s.classList.toggle('on15',j===i);s.setAttribute('aria-hidden',j===i?'false':'true');});
    S[i].scrollTop=0;box._c.textContent=(i+1)+' / '+S.length;box._p.disabled=i===0;box._n.disabled=i===S.length-1;}
  function key(e){
    if(e.altKey||e.ctrlKey||e.metaKey)return;var k=e.key;
    if(k===' '&&e.target.closest&&e.target.closest('button'))return;
    if(k==='ArrowRight'||k==='ArrowDown'||k==='PageDown'||k===' ')go(i+1);
    else if(k==='ArrowLeft'||k==='ArrowUp'||k==='PageUp')go(i-1);
    else if(k==='Home')go(0);else if(k==='End')go(S.length-1);else if(k==='Escape')close();else return;
    e.preventDefault();
  }
  function fs(){if(!document.fullscreenElement&&box&&box.isConnected&&box._f)close();}
  function open(){
    if(!box)build();document.body.appendChild(box);document.documentElement.classList.add('on-sl15');document.addEventListener('keydown',key);document.addEventListener('fullscreenchange',fs);
    box._f=false;go(0);box.focus();
    if(box.requestFullscreen)box.requestFullscreen().then(function(){box._f=true;}).catch(function(){});
    if(navigator.wakeLock)navigator.wakeLock.request('screen').then(function(l){if(box.isConnected)lock=l;else l.release();}).catch(function(){});
  }
  function close(){
    if(!box||!box.isConnected)return;box._f=false;document.removeEventListener('keydown',key);document.removeEventListener('fullscreenchange',fs);document.documentElement.classList.remove('on-sl15');
    if(document.fullscreenElement)document.exitFullscreen().catch(function(){});if(lock){lock.release().catch(function(){});lock=null;}
    box.remove();btn.focus();
  }
  btn.hidden=false;btn.addEventListener('click',open);
})();
