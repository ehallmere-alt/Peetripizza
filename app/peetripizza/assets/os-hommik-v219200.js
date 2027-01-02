/* Peetri Pizza v21.0.92 (304): Hommik minutiga — the lines on top follow the card, «Järgmine», the keys ← →, and «Kuula»: the phone reads the cards
   itself (speechSynthesis), Estonian when it has such a voice, else Russian. Nothing starts by itself and nothing is sent. */
(()=>{'use strict';
const box=document.querySelector('[data-hommik92]');if(!box)return;
const ra=box.querySelector('.ra92'),A=[...ra.querySelectorAll('article')],J=[...box.querySelectorAll('.jo92 a')],back=box.querySelector('[data-tagasi92]'),fwd=box.querySelector('[data-edasi92]'),say=box.querySelector('[data-kuula92]');
const calm=matchMedia('(prefers-reduced-motion:reduce)');let at=0;
const at0=()=>Math.max(0,Math.min(A.length-1,Math.round(ra.scrollLeft/Math.max(1,ra.clientWidth))));
const mark=()=>{at=at0();J.forEach((a,i)=>{a.classList.toggle('on92',i<=at);if(i===at)a.setAttribute('aria-current','true');else a.removeAttribute('aria-current');});back.disabled=at===0;fwd.disabled=at===A.length-1;};
const go=i=>{i=Math.max(0,Math.min(A.length-1,i));ra.scrollTo({left:i*ra.clientWidth,behavior:calm.matches?'auto':'smooth'});};
ra.addEventListener('scroll',mark,{passive:true});addEventListener('resize',mark);mark();
J.forEach((a,i)=>a.addEventListener('click',e=>{e.preventDefault();go(i);}));
back.addEventListener('click',()=>go(at-1));fwd.addEventListener('click',()=>go(at+1));
document.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();go(at+1);}else if(e.key==='ArrowLeft'){e.preventDefault();go(at-1);}});
/* voice */
const S=window.speechSynthesis;if(!S||!window.SpeechSynthesisUtterance)return;
let voice=null,lang='',run=0;
const find=()=>{const V=S.getVoices();for(const l of['et','ru']){const v=V.find(x=>x.lang.toLowerCase().startsWith(l));if(v){voice=v;lang=l;say.hidden=false;return;}}};
find();if(S.addEventListener)S.addEventListener('voiceschanged',find);
const stop=()=>{run++;S.cancel();say.textContent='Kuula';say.setAttribute('aria-pressed','false');};
const next=(i,n)=>{
  if(n!==run)return;while(i<A.length&&!A[i].dataset[lang])i++;if(i>=A.length){stop();return;}
  go(i);const u=new SpeechSynthesisUtterance(A[i].dataset[lang]);u.voice=voice;u.lang=voice.lang;u.onend=()=>next(i+1,n);u.onerror=()=>{if(n===run)stop();};S.speak(u);
};
say.setAttribute('aria-pressed','false');
say.addEventListener('click',()=>{if(say.getAttribute('aria-pressed')==='true'){stop();return;}S.cancel();run++;say.textContent='Peata';say.setAttribute('aria-pressed','true');next(at,run);});
addEventListener('pagehide',()=>{run++;S.cancel();});
})();
