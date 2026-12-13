/* Peetri Pizza v18.81 — Robinsoni OS design: Seaded rows open by #p<id> (after a switch the page comes back to that
   pizzeria, so it opens by itself). Nothing else; no animation. */
(()=>{'use strict';
 const open=()=>{const h=location.hash;if(!/^#p\d+$/.test(h))return;const s=document.getElementById(h.slice(1));
  const d=s&&s.querySelector('details.d81');if(d&&!d.open){d.open=true;s.scrollIntoView({block:'start'});}};
 open();window.addEventListener('hashchange',open);
})();
