/* Peetri Pizza 21.0.38 — every request of the kitchen has a time limit. On weak Wi-Fi an answer sometimes never comes; the button
 * that waited for it stayed grey («Salvestan…») and the lists behind it stopped until the page was opened again. Now such a request
 * fails after 60 s (statuses for the site 90 s: the server itself may wait for Peetri), and the code goes its usual «no connection» way.
 * Requests with their own limit (signal) are not touched. First in <head>, before the layers that wrap fetch. Nothing is sent from here. */
(function(){
 'use strict';
 if(window.PP2138||!window.fetch||!window.AbortController)return;
 var F=window.fetch.bind(window),later=window.setTimeout.bind(window),drop=window.clearTimeout.bind(window);
 window.PP2138={ms:60000,slow:90000};
 window.fetch=function(input,init){
  if(typeof input!=='string'||!/^(?:\.\/)?api\//.test(input)||(init&&init.signal))return F(input,init);
  var c=new AbortController(),o={},k;for(k in init||{})o[k]=init[k];o.signal=c.signal;
  var t=later(function(){c.abort();},/official-status-gateway/.test(input)?window.PP2138.slow:window.PP2138.ms);
  var p=F(input,o);p.catch(function(){drop(t);});return p; // the timer also covers reading the body; after a finished answer it does nothing
 };
})();
