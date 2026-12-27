/* Peetri Pizza v18.71 — Robinsoni OS → Uus pitseeria → «Lisa mitu korraga»: «Vali kõik» and the «N valitud» counter.
   Without JS the checkboxes still work one by one. No animation. */
(()=>{'use strict';
 const form=document.querySelector('form.many71');if(!form)return;
 const all=form.querySelector('[data-pp1871-all]'),cnt=form.querySelector('[data-pp1871-count]');
 const boxes=()=>[...form.querySelectorAll('input[name="ids[]"]')];
 function update(){const b=boxes(),n=b.filter(x=>x.checked).length;
  if(cnt)cnt.textContent=n+' valitud';if(all){all.checked=n>0&&n===b.length;all.indeterminate=n>0&&n<b.length;}
  for(const x of b)x.closest('li')?.classList.toggle('on71',x.checked);}
 all?.addEventListener('change',()=>{for(const x of boxes())x.checked=all.checked;update();});
 form.addEventListener('change',e=>{if(e.target instanceof HTMLInputElement&&e.target.name==='ids[]')update();});
 form.addEventListener('submit',e=>{if(!boxes().some(x=>x.checked)){e.preventDefault();if(cnt)cnt.textContent='Vali vähemalt üks';}});
 update();
})();
