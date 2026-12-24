/* Peetri Pizza v18.48 — login: when a Pappa Pizza point is chosen, the big logo on the left is Pappa's. Nothing is sent anywhere. */
(()=>{'use strict';
 const img=document.querySelector('.pl-brand .pl-logo img');if(!img)return;
 const peetri={src:img.getAttribute('src'),alt:img.getAttribute('alt')||'Peetri Pizza'};
 const sync=()=>{const c=document.querySelector('.pl-place input[name="pizzeria_id"]:checked');const pappa=document.documentElement.dataset.brandPage==='pappa'||(!!c&&c.closest('.pl-place')?.dataset.brand==='pappa'); // v19.89: the Pappa page stays red
  document.documentElement.classList.toggle('pl1848-pappa',pappa);
  const g=document.querySelector('a.pl1834-guide');if(g)g.setAttribute('href',pappa?'juhend.php?brand=pappa':'juhend.php'); // v18.49
  const src=pappa?'assets/pappa-logo-v1848.png':peetri.src;if(img.getAttribute('src')!==src){img.setAttribute('src',src);img.setAttribute('alt',pappa?'Pappa Pizza':peetri.alt);}};
 document.addEventListener('change',e=>{if(e.target&&e.target.name==='pizzeria_id')sync();},true);
 sync();setTimeout(sync,400); // login-v1815.js may pre-select the last used point after load
})();
