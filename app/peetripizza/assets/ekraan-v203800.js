/* Peetri Pizza v20.38 — player of a pizzeria screen (tv.php). Written in old JavaScript on purpose: the browser of a TV can be 8 years old.
   It asks the server once a minute, changes the picture only between two parts, and goes on with what it has when the internet is gone. */
(function(){
'use strict';
var B=document.body,stage=document.getElementById('lava'),eel=B.getAttribute('data-eel'),code=B.getAttribute('data-c');
var F=null,off=0,cur=null,at=-1,timer=0,run=0,bump=0,born=Date.now(),okAt=0,W=null;
function size(){var w=window.innerWidth||1,h=window.innerHeight||1,t=h>w;document.documentElement.style.fontSize=(t?Math.min(w/108,h/192):Math.min(w/192,h/108))+'px';B.className=B.className.replace(/ ?pysti/,'')+(t?' pysti':'');}
window.addEventListener('resize',size);size();
function keep(v){try{if(v===null){localStorage.removeItem('ppEkraan');localStorage.removeItem('ppEkraanKava');}else if(v)localStorage.setItem('ppEkraan',v);return localStorage.getItem('ppEkraan')||'';}catch(e){return '';}}
function ask(url,post,done){var x=new XMLHttpRequest(),fin=false;function end(j,st){if(fin)return;fin=true;done(j,st);}
  x.open(post?'POST':'GET',url,true);x.timeout=25000;
  x.onload=function(){var j=null;try{j=JSON.parse(x.responseText);}catch(e){}end(j,x.status);};x.onerror=x.ontimeout=x.onabort=function(){end(null,0);};x.send();}

/* a new screen: four digits, the owner types them in Robinsoni OS */
function pair(){
  stage.innerHTML='<section class="pr"><img src="assets/reel-v1883/peetri-logo-green.png" alt=""><p>Ekraani number</p><h1>· · · ·</h1><p>Robinsoni OS → Kampaaniad → Ekraanid → Lisa ekraan</p></section>';
  ask('tv.php?nr=uus',true,function(j){
    if(!j||!j.n){setTimeout(pair,15000);return;}
    stage.querySelector('h1').textContent=j.n;
    (function look(){setTimeout(function(){ask('tv.php?nr='+j.n+'&t='+j.t,true,function(r){
      if(r&&r.c){keep(r.c);location.replace('tv.php?c='+r.c);}else if(r&&r.new)pair();else look();});},4000);})();
  });
}

function two(n){return(n<10?'0':'')+n;}
function fits(s){
  if(eel==='2')return true;
  var d=new Date(Date.now()+off),day=d.getUTCDay(),t=two(d.getUTCHours())+':'+two(d.getUTCMinutes()),a=s.a||'00:00',b=s.b||'24:00';
  if(a>b&&t<b){d=new Date(d.getTime()-864e5);day=d.getUTCDay();} /* 21.0.48: 22:00–02:00 of Saturday goes on after midnight */
  if(s.to&&d.toISOString().slice(0,10)>s.to)return false;
  if(s.d==='er'&&(day===0||day===6)||s.d==='lp'&&day>0&&day<6)return false;
  return a<b?t>=a&&t<b:t>=a||t<b;
}
/* v20.44: F.y = screens side by side: everybody takes the picture of this step of the clock, so all change on the same second */
function rest(s){if(!F||!F.y)return s*1000;var y=F.y*1000;return y-(Date.now()+off)%y+20;}
function grid(L){
  var me=++run,G=[],i,n;for(i=0;i<L.length;i++)if(fits(L[i]))G.push(i);
  if(!G.length){logo();timer=setTimeout(next,rest(20));return;}
  n=G[(Math.floor((Date.now()+off)/(F.y*1000))+bump)%G.length];
  if(cur&&cur.src===L[n]){timer=setTimeout(next,rest(1));return;}
  at=n;open(L[n],me);
}
function next(){
  clearTimeout(timer);if(F&&F.y&&F.l.length){grid(F.l);return;}
  var me=++run,L=F?F.l:[],i,n;
  for(i=1;i<=L.length;i++){n=(at+i)%L.length;if(fits(L[n]))break;}
  if(!L.length||i>L.length){logo();timer=setTimeout(next,20000);return;}
  if(cur&&n===at&&cur.src===L[n]&&!L[n].v&&!L[n].r){timer=setTimeout(next,L[n].s*1000);return;}
  at=n;open(L[n],me);
}
function logo(){if(cur&&cur.src==='logo')return;var el=layer('lg');var im=new Image();im.src=F?F.logo:'assets/reel-v1883/peetri-logo-green.png';el.appendChild(im);show(el,'logo');}
function layer(c){var el=document.createElement('div');el.className='kiht '+c;stage.appendChild(el);return el;}
function show(el,src){
  var old=stage.children,i,gone=[];for(i=0;i<old.length;i++)if(old[i]!==el)gone.push(old[i]);
  cur={el:el,src:src};el.offsetWidth;el.className+=' on';
  setTimeout(function(){for(var k=0;k<gone.length;k++){var v=gone[k].querySelector('video');if(v){v.pause();v.removeAttribute('src');v.load();}if(gone[k].parentNode)gone[k].parentNode.removeChild(gone[k]);}},900);
}
/* v20.58 (223): the Ooteaeg of the kitchen next to the heading. Never kept in the saved kava: without the internet for 3 minutes it goes away. */
function ooteaeg(){
  var H=stage.querySelectorAll('.leht header'),i,m,t=W!==null&&Date.now()-okAt<180000?'Praegu umbes '+W+' min':'';
  for(i=0;i<H.length;i++){m=H[i].querySelector('em');if(!t){if(m)H[i].removeChild(m);continue;}if(!m){m=document.createElement('em');H[i].appendChild(m);}if(m.textContent!==t)m.textContent=t;}
}
setInterval(ooteaeg,20000);
function drop(el){if(el.parentNode)el.parentNode.removeChild(el);}
function skip(el,me){if(me!==run)return;drop(el);clearTimeout(timer);timer=setTimeout(next,F.y?rest(1):F.l.length>1?300:20000);}
function open(s,me){
  if(s.v)return video(s,me);if(s.r)return advert(s,me);
  var el=layer(s.u?'pilt':'leht'),left=1,done=false;
  if(s.u){var im=new Image();im.src=s.u;el.appendChild(im);}else{el.innerHTML=s.h;ooteaeg();}
  function go(){if(done)return;done=true;if(me!==run){drop(el);return;}show(el,s);timer=setTimeout(next,rest(s.s));}
  function one(){if(--left<1)go();}
  var P=el.querySelectorAll('img');
  for(var i=0;i<P.length;i++)if(!P[i].complete){left++;P[i].onload=one;P[i].onerror=s.u?function(){if(!done){done=true;skip(el,me);}}:function(){this.style.visibility='hidden';one();};}
  one();setTimeout(go,8000);
}
function video(s,me){
  var el=layer('pilt'),v=document.createElement('video'),last=-1,still=0,up=false,over=false;
  v.muted=true;v.defaultMuted=true;v.setAttribute('muted','');v.setAttribute('playsinline','');v.setAttribute('webkit-playsinline','');v.preload='auto';v.src=s.u;el.appendChild(v);
  function end(){if(over)return;over=true;clearInterval(w);if(me!==run){if(!up)drop(el);return;}if(up)next();else skip(el,me);}
  v.onplaying=function(){if(!up&&me===run){up=true;show(el,s);if(F.y){v.loop=true;timer=setTimeout(next,rest(1));}}};v.onended=end;v.onerror=end;
  /* a video that stands still for 12 seconds never holds the screen */
  var w=setInterval(function(){if(me!==run){end();return;}if(v.currentTime===last)still++;else still=0;last=v.currentTime;if(still>=6)end();},2000);
  var p=v.play();if(p&&p['catch'])p['catch'](function(){});
}
function advert(s,me){
  var R=window.PPReklaam;if(!R||!window.Promise){skip(layer(''),me);return;}
  var el=layer('pilt'),cv=document.createElement('canvas'),tall=window.innerHeight>window.innerWidth,k=tall?'pusti':'ekraan',t0=0,len=(R.SEC||13),bad=false;
  cv.width=tall?1080:1920;cv.height=tall?1920:1080;el.appendChild(cv);
  function fail(){if(bad)return;bad=true;skip(el,me);}
  try{R.ready(s.r).then(function(){if(me!==run){drop(el);return;}
    function step(ts){if(me!==run||bad)return;if(!t0)t0=ts;var t=(ts-t0)/1000;
      try{R.film(cv,s.r,Math.min(t,len),k);}catch(e){try{R.draw(cv,s.r,k);}catch(e2){fail();}return;}
      if(t<len)requestAnimationFrame(step);}
    try{R.draw(cv,s.r,k);}catch(e){fail();return;}
    show(el,s);requestAnimationFrame(step);timer=setTimeout(next,F.y?rest(1):Math.max(len,s.s)*1000);
  })['catch'](fail);}catch(e){fail();}
}

/* the last kava and the clock stay on the screen, so it starts without the internet too; ekraan-sw-v203800.js keeps the pictures */
function store(){
  if(eel)return;try{localStorage.setItem('ppEkraanKava',JSON.stringify({c:code,off:off,f:F}));}catch(e){}
  try{if(!navigator.serviceWorker)return;
    var L=[],T=JSON.stringify(F),m,re=/(assets\/[^"\\\s)]+|tv\.php\?c=[a-z0-9]+&[mf]=[a-f0-9]+)/g,i,N=document.querySelectorAll('link[rel=stylesheet],script[src]');
    while((m=re.exec(T)))if(L.indexOf(m[1])<0)L.push(m[1]);
    for(i=0;i<N.length;i++)L.push(N[i].getAttribute('href')||N[i].getAttribute('src'));
    L.push('assets/reel-v1883/peetri-logo-green.png','assets/reel-v1883/pappa-logo.jpg','assets/reel-v1883/montserrat-latin-800-normal.woff2','assets/reel-v1883/montserrat-latin-900-normal.woff2');
    navigator.serviceWorker.register('ekraan-sw-v203800.js',{scope:'./tv.php'}).then(function(r){var w=r.active||r.waiting||r.installing;if(w)w.postMessage({failid:L});})['catch'](function(){});
  }catch(e){}
}
function saved(){try{var o=JSON.parse(localStorage.getItem('ppEkraanKava')||'null');if(o&&o.c===code&&o.f&&o.f.l){off=o.off;F=o.f;B.className=B.className.replace(/peetri|pappa/,F.br);next();}}catch(e){}}
function poll(){
  ask('tv.php?j=1&c='+code+(eel?'&eel='+eel+'&id='+B.getAttribute('data-id'):'&w='+window.innerWidth+'&h='+window.innerHeight),false,function(j,st){
    if(j&&j.l){okAt=Date.now();off=j.now*1000-okAt;W=typeof j.o==='number'?j.o:null;delete j.o;
      if(!F||F.v!==j.v){var was=F;F=j;at=-1;B.className=B.className.replace(/peetri|pappa/,j.br);store();if(!was||cur&&cur.src==='logo')next();}
      if(!eel&&okAt-born>72e6&&new Date(okAt+off).getUTCHours()===4){location.reload();return;}
    }else if(st===404&&j&&j.err==='kood'&&!eel){keep(null);location.replace('tv.php');return;}
    else if(!F&&!eel)saved();
    ooteaeg();setTimeout(poll,j&&j.l&&F?60000:15000); /* 21.0.48: no answer = again in 15 s */
  });
}
function wake(){try{if(navigator.wakeLock&&!document.hidden)navigator.wakeLock.request('screen')['catch'](function(){});}catch(e){}}
if(!code){var had=B.getAttribute('data-vale')?'':keep('');if(B.getAttribute('data-vale'))keep(null);if(had)location.replace('tv.php?c='+had);else pair();}
else{
  if(!eel){keep(code);wake();document.addEventListener('visibilitychange',wake);}
  document.addEventListener('click',function(){
    if(eel){bump++;next();return;}
    var d=document.documentElement,f=d.requestFullscreen||d.webkitRequestFullscreen;try{var p=f&&!document.fullscreenElement?f.call(d):null;if(p&&p['catch'])p['catch'](function(){});}catch(e){}
  });
  poll();
}
})();
