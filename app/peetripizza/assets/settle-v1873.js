/* Peetri Pizza 18.73 — cards settle in ONE frame (owner 12.12: «чтобы ничего друг другу не мешало, все ровно»).
 * Why: a card is drawn by app-core, then ~10 layers decorate it (sizes, numbers, buttons, sauces…). Each layer
 * watches #ordersPage with a MutationObserver and decorates in requestAnimationFrame. Layer B only notices layer A's
 * change after A ran, and a rAF asked for from inside a frame waits for the NEXT frame. So after every Võta vastu /
 * Valmis / LIVE change a card was painted 4–5 times in a row, half-decorated (old look for ~80 ms, longer on a slow
 * tablet) while it was sliding to its column.
 * What this does: a rAF that a MutationObserver asks for while the browser is already inside a frame runs in that same
 * frame, before paint (a microtask of the same rendering step); the same right after a redraw (pp145:orders).
 * So the chain A→B→C finishes before anything is painted. Layers on short timers are run at the end of the chain.
 * Safe by design:
 *  - a rAF asked for from INSIDE a rAF callback (animation loops, timers) is untouched: it still waits for the next frame;
 *  - at most HOPS rounds per frame, the rest goes to the next frame as before (no endless loop even if two layers fight);
 *  - errors in one callback do not stop the others (same as the browser does);
 *  - cancelAnimationFrame works for both kinds of ids.
 * Talks to no server, changes no data. Load before every other script. Kill switch: localStorage pp1873-off=1. */
(function(){
 'use strict';
 if(window.PP1873)return;
 try{if(localStorage.getItem('pp1873-off')==='1')return;}catch(_){}
 const nativeRAF=window.requestAnimationFrame&&window.requestAnimationFrame.bind(window);
 const nativeCancel=window.cancelAnimationFrame&&window.cancelAnimationFrame.bind(window);
 if(!nativeRAF||!nativeCancel||typeof queueMicrotask!=='function')return;
 const HOPS=8;
 let inFrame=false,inCallback=false,frameTs=0,hops=0,closeQueued=false;
 let queue=[],flushQueued=false,seq=0;
 const cancelled=new Set();
 const stats={sameFrame:0,deferred:0};
 // The rendering step is over once any task runs; a zero-delay message is the earliest such task.
 const mc=typeof MessageChannel==='function'?new MessageChannel():null;
 const closeFrame=()=>{closeQueued=false;inFrame=false;hops=0;};
 if(mc)mc.port1.onmessage=closeFrame;
 function queueClose(){if(closeQueued)return;closeQueued=true;if(mc)mc.port2.postMessage(0);else setTimeout(closeFrame,0);}
 function run(cb,ts){
  const was=inCallback;inCallback=true;
  try{cb(ts);}catch(e){setTimeout(()=>{throw e},0);}
  finally{inCallback=was;}
 }
 function flush(){
  flushQueued=false;
  if(!inFrame||!queue.length){queueMicrotask(afterChain);return;}
  hops++;
  const list=queue;queue=[];
  for(const it of list){if(cancelled.delete(it.id))continue;run(it.cb,frameTs);}
  queueMicrotask(afterChain);
 }
 /* Layers that wait a few ms after a redraw (setTimeout 0…60 after pp145:orders) instead of watching the DOM.
  * They are run once more right here, after every watcher is done, so their part is in the same picture too.
  * Every one of them also runs on its own timer; running it early changes nothing but the moment. */
 const AFTER=[['PP1734','tick'],['PP1736','tick'],['PP1740','decorate'],['PP1722','countTick'],['PP1722','liveTick'],['PP1723','emptyTick'],['PP1745','tick']];
 let pending=false;
 function afterChain(){
  if(!pending||queue.length||flushQueued)return; // a watcher still has work: the flush after it calls us again
  pending=false;
  for(const [o,f] of AFTER){const m=window[o]&&window[o][f];if(typeof m==='function')run(()=>m.call(window[o]),frameTs);}
 }
 // A redraw of the cards (app-core fires pp145:orders right after it) opens a "frame": the watchers' rAFs run in
 // microtasks right after it, so the browser never paints the half-decorated cards.
 window.addEventListener('pp145:orders',()=>{
  if(!inFrame){inFrame=true;hops=0;frameTs=performance.now();queueClose();}
  pending=true;queueMicrotask(afterChain);
 });
 window.requestAnimationFrame=function(cb){
  if(typeof cb!=='function')return nativeRAF(cb);
  // Inside a frame, but not inside a rAF callback = a MutationObserver/promise reacting to this frame's changes.
  if(inFrame&&!inCallback&&hops<HOPS){
   const id=-(++seq);queue.push({id,cb});stats.sameFrame++;
   if(!flushQueued){flushQueued=true;queueMicrotask(flush);}
   return id;
  }
  if(inFrame&&!inCallback)stats.deferred++;
  return nativeRAF(ts=>{inFrame=true;frameTs=ts;queueClose();run(cb,ts);});
 };
 window.cancelAnimationFrame=function(id){
  if(typeof id==='number'&&id<0){cancelled.add(id);if(cancelled.size>500)cancelled.clear();return;}
  return nativeCancel(id);
 };
 window.PP1873={stats,version:'18.73.0'};
})();
