/* Peetri Pizza 21.0.40 — what the server refuses is said in Estonian and does not stop the page. «Üleandmist ei salvestatud:
 * invalid_transition» stood in a browser window that froze the tablet (new orders, timers) until somebody pressed OK.
 * PP2140.why(code) = words for a code; PP2140.tell(text) = the red message of live-status-v155 (6 s, no question). */
(()=>{'use strict';
if(window.PP2140)return;
const WHY={invalid_csrf:'leht on vana, ava rakendus uuesti',authentication_required:'sessioon aegus, logi uuesti sisse',pizzeria_required:'sessioon aegus, logi uuesti sisse',
 status_conflict:'teine töötaja muutis tellimust',invalid_transition:'tellimus on juba edasi liikunud',lock_unavailable:'server on hõivatud',storage_unavailable:'server ei saa salvestada',
 storage_corrupt:'serveri andmed on vigased, helista omanikule',write_failed:'server ei saa salvestada',encode_failed:'server ei saa salvestada',invalid_input:'vigased andmed',body_too_large:'liiga pikk tekst'};
const why=v=>{const s=String(v||'').trim();if(WHY[s])return WHY[s];
 if(/failed to fetch|networkerror|load failed|network ?error|aborted/i.test(s))return 'internet puudub';
 const h=s.match(/^HTTP (\d+)$/);if(h)return Number(h[1])>=500?'server ei vasta':'server keeldus ('+h[1]+')';
 return /^[a-z0-9]+(?:_[a-z0-9]+)+$/.test(s)?'server keeldus':s;};
let timer=0;
const tell=text=>{let b=document.getElementById('pp18463-msg');
 if(!b){b=document.createElement('div');b.id='pp18463-msg';b.setAttribute('role','alert');document.body.appendChild(b);}
 b.textContent=text;b.hidden=false;clearTimeout(timer);timer=setTimeout(()=>{if(b.textContent===text)b.hidden=true;},6000);};
window.PP2140={why,tell};
})();
