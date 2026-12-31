/* Peetri Pizza 21.0.38 — every request of the kitchen has a time limit. On weak Wi-Fi an answer sometimes never comes; the button
 * that waited for it stayed grey («Salvestan…») and the lists behind it stopped until the page was opened again. Now such a request
 * fails after 60 s (statuses for the site 90 s: the server itself may wait for Peetri), and the code goes its usual «no connection» way.
 * 21.0.40: when the tablet logged in again in the background, the open page still has the old form token and every button was refused
 * («invalid_csrf») until a reload. Now the page takes a fresh token (api/csrf-v214000.php), only for the same pizzeria, and sends the press once more.
 * Requests with their own limit (signal) are not touched. First in <head>, before the layers that wrap fetch. Nothing is sent from here. */
(function(){
 'use strict';
 // 21.0.57: clock times on the cards are always Tallinn time, also on a tablet set to another time zone (the ticket already did it this way).
 if(!window.PPHM){var hmf=null;try{hmf=new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/Tallinn',hour:'2-digit',minute:'2-digit',hour12:false});}catch(_){}
  window.PPHM=function(t){var d=t instanceof Date?t:new Date(t);if(isNaN(d))return '';var s=hmf?hmf.format(d).replace(/^24/,'00'):'';return /^\d\d:\d\d$/.test(s)?s:('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2);};}
 // «» for today, «Homme», «05.01»: a pre-order for another day must not look like today's.
 if(!window.PPDAY)window.PPDAY=function(t){try{var k=function(x){return new Date(x).toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});},a=k(t),n=Date.now();if(a<=k(n))return '';if(a===k(n+864e5))return 'Homme';return a.slice(8,10)+'.'+a.slice(5,7);}catch(_){return '';}};
 if(window.PP2138||!window.fetch||!window.AbortController)return;
 var F=window.fetch.bind(window),later=window.setTimeout.bind(window),drop=window.clearTimeout.bind(window);
 var loc=(document.currentScript&&document.currentScript.getAttribute('data-loc'))||'',fresh='',asking=null;
 window.PP2138={ms:60000,slow:90000};
 function withToken(init){var o={},h={},k;for(k in init)o[k]=init[k];for(k in init.headers)h[k]=init.headers[k];h['X-CSRF-Token']=fresh;o.headers=h;return o;}
 function renew(){
  if(asking)return asking;
  asking=F('api/csrf-v214000.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}}).then(function(r){return r.json();}).then(function(j){
   if(!j||!j.ok||!loc||String(j.id)!==loc||!/^[a-f0-9]{64}$/.test(j.csrf))return false; // another pizzeria is logged in now: this page must not write
   fresh=j.csrf;var m=document.querySelector('meta[name="pp-wait-csrf"]');if(m)m.content=fresh;return true;
  }).catch(function(){return false;}).then(function(ok){asking=null;return ok;});
  return asking;
 }
 function send(input,init){
  if(!init||!init.headers||!init.headers['X-CSRF-Token'])return F(input,init);
  var used=fresh;
  return F(input,used?withToken(init):init).then(function(r){
   if(r.status!==403)return r;
   return r.clone().json().catch(function(){return null;}).then(function(j){
    if(!j||j.error!=='invalid_csrf')return r;
    return (fresh&&fresh!==used?Promise.resolve(true):renew()).then(function(ok){return ok?F(input,withToken(init)):r;}); // refused = nothing was saved: safe to send again
   });
  });
 }
 window.fetch=function(input,init){
  if(typeof input!=='string'||!/^(?:\.\/)?api\//.test(input))return F(input,init);
  if(init&&init.signal)return send(input,init);
  var c=new AbortController(),o={},k;for(k in init||{})o[k]=init[k];o.signal=c.signal;
  var t=later(function(){c.abort();},/official-status-gateway/.test(input)?window.PP2138.slow:window.PP2138.ms);
  var p=send(input,o);p.catch(function(){drop(t);});return p; // the timer also covers reading the body; after a finished answer it does nothing
 };
})();
