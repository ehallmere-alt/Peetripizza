/* Peetri Pizza 18.97 — owner 14.12: «Экран слишком большой на планшете, хоть и стоит самый маленький».
 * Ekraani suurus (Seaded → Köök) now really shrinks the page on a tablet and fits by default.
 * Tablet/phone (Android, iPhone, iPad): the page is scaled with the viewport meta, like a bigger screen. Everything
 *   (fixed menu, dialogs, 100vh, media queries) stays consistent — CSS zoom left the side menu cut at 80 % height.
 * Computer: CSS zoom on <html> as before (17.38). If a browser ignores the viewport meta, we fall back to CSS zoom.
 * No saved value → auto: a tablet gets about the width of a 1440 px screen (1067 px tablet → 70 %).
 * Loaded synchronously in <head>, right after the viewport meta, so the first frame already has the right size. */
(function(){
 'use strict';
 if(window.PP1897)return;
 var KEY='pp1897-zoom',OLD='pp1738-zoom',MIN=50,MAX=130,STEP=5,TARGET=1440;
 var root=document.documentElement;
 var coarse=false;try{coarse=matchMedia('(pointer: coarse)').matches&&(navigator.maxTouchPoints||0)>0;}catch(_){}
 // Android Chrome in „Desktop site“ mode hides „Android“ in the user agent, so a coarse pointer counts too
 var touch=/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent||'')||(/Macintosh/.test(navigator.userAgent||'')&&(navigator.maxTouchPoints||0)>1)||coarse;
 // v21.0.60: iPhone and iPad always take the viewport meta, only late on a slow load. CSS zoom on top of it shrank the page twice
 // (Taigna tellimine: white strip, cut bottom, owner 01.01.2027)
 var ios=/iPhone|iPad|iPod/i.test(navigator.userAgent||'')||(/Macintosh/.test(navigator.userAgent||'')&&(navigator.maxTouchPoints||0)>1);
 var fallback=false,lastMeta='',timer=0;
 function clamp(v){v=Math.round(Number(v)/STEP)*STEP;return Math.min(MAX,Math.max(MIN,v));}
 function num(k){try{var v=Number(localStorage.getItem(k));return v>0?clamp(v):0;}catch(_){return 0;}}
 // screen size at scale 1, in the current orientation
 function devW(){
  var a=screen.width||innerWidth,b=screen.height||innerHeight,land=false;
  try{land=matchMedia('(orientation: landscape)').matches;}catch(_){land=innerWidth>innerHeight;}
  return land?Math.max(a,b):Math.min(a,b);
 }
 function auto(){
  if(!touch)return 100;
  var w=devW();if(w<761)return 100;              // phone: as before
  return Math.min(100,Math.max(60,Math.floor(w/TARGET*100/STEP)*STEP));
 }
 function saved(){
  var v=num(KEY);if(v)return v;
  var o=num(OLD);if(!o)return 0;
  if(!touch||o>100)return o;                     // computer, or someone wanted it bigger: keep
  return Math.min(o,auto());                     // tablet set to the old minimum: the new auto is smaller still
 }
 function meta(){
  var m=document.querySelector('meta[name="viewport"]');
  if(!m){m=document.createElement('meta');m.name='viewport';(document.head||root).appendChild(m);}
  return m;
 }
 function cssZoom(z){
  root.style.zoom=z===100?'':String(z/100);
  root.classList.toggle('pp1897-cz',z!==100);
  if(z===100)root.style.removeProperty('--pp1897-iz');else root.style.setProperty('--pp1897-iz',String(100/z));
 }
 function apply(z){
  z=clamp(z);
  var useMeta=touch&&!fallback,content;
  if(useMeta){
   var w=Math.round(devW()*100/z);
   content=z===100?'width=device-width,initial-scale=1,viewport-fit=cover':'width='+w+',initial-scale='+(z/100)+',minimum-scale='+(z/100)+',viewport-fit=cover';
   if(content!==lastMeta){meta().setAttribute('content',content);lastMeta=content;}
   cssZoom(100);
   clearTimeout(timer);
   if(z!==100&&!ios)timer=setTimeout(function check(){
    if(document.readyState!=='complete'){timer=setTimeout(check,500);return;} // v21.0.60: before the first layout innerWidth is still the old one
    // the browser did not take the viewport meta (e.g. a Windows touch screen): use CSS zoom instead
    if(Math.abs(innerWidth-w)>40){
     fallback=true;meta().setAttribute('content','width=device-width,initial-scale=1,viewport-fit=cover');lastMeta='';cssZoom(z);
    }
   },500);
  }else cssZoom(z);
  root.setAttribute('data-pp1897-zoom',String(z));
  return z;
 }
 function current(){return saved()||auto();}
 function set(v){
  var z=clamp(v);
  try{localStorage.setItem(KEY,String(z));localStorage.removeItem(OLD);}catch(_){}
  return apply(z);
 }
 function reset(){
  try{localStorage.removeItem(KEY);localStorage.removeItem(OLD);}catch(_){}
  return apply(auto());
 }
 apply(current());
 // rotation or split screen: the auto size follows the screen
 var rt=0;
 function again(){clearTimeout(rt);rt=setTimeout(function(){apply(current());},250);}
 window.addEventListener('orientationchange',again);
 if(touch)window.addEventListener('resize',function(){if(devW()&&lastMeta&&lastMeta.indexOf('width='+Math.round(devW()*100/current())+',')!==0&&lastMeta.indexOf('device-width')<0)again();});
 window.PP1897={apply:apply,set:set,reset:reset,get:current,auto:auto,min:MIN,max:MAX,step:STEP,isAuto:function(){return !saved();}};
})();
