/* Peetri Pizza v18.84 — login (owner 13.12, items 1 and 3). Only the look; nothing is sent anywhere.
 * 1. The points set up on this server come first; the site's other pizzerias wait behind «Näita kõiki pitseeriaid».
 *    The chosen point and the one used last on this device always stay visible.
 * 3. A Pappa Pizza point chosen: tab title, tab icon, home-screen icon and the browser bar colour are Pappa's too. */
(function(){
 'use strict';
 const list=document.getElementById('pl-places');
 if(list){
  const labels=[...list.querySelectorAll('.pl-place')];
  const own=labels.filter(l=>l.dataset.own==='1');
  let last='';try{last=localStorage.getItem('pp-login-place-v175')||'';}catch(_){}
  const keep=l=>{const r=l.querySelector('input[name="pizzeria_id"]');return !!r&&(r.checked||r.value===last);};
  const more=own.length?labels.filter(l=>l.dataset.own!=='1'&&!keep(l)):[];
  if(more.length){
   more.forEach(l=>l.classList.add('pl1884-more'));
   list.classList.add('pl1884-short');
   const b=document.createElement('button');
   b.type='button';b.className='pl1884-all';b.textContent='Näita kõiki pitseeriaid ('+more.length+')';
   b.addEventListener('click',()=>{list.classList.remove('pl1884-short');b.remove();(more[0]||list).scrollIntoView({block:'nearest'});});
   list.append(b);
  }
 }
 const root=document.documentElement;
 const q=s=>document.querySelector(s);
 const fav=q('link[rel="icon"]'),apple=q('link[rel="apple-touch-icon"]'),man=q('link[rel="manifest"]'),theme=q('meta[name="theme-color"]');
 const peetri={title:document.title,fav:fav&&fav.getAttribute('href'),apple:apple&&apple.getAttribute('href'),man:man&&man.getAttribute('href'),theme:theme&&theme.getAttribute('content')};
 const pappa={title:document.title.replace('Peetri Pizza','Pappa Pizza'),fav:'assets/icon30-pappa-192-v1851.png',apple:'assets/icon30-pappa-180-v1851.png',man:'assets/manifest-pappa-v1851.json',theme:'#b5121b'};
 const set=(el,attr,val)=>{if(el&&val&&el.getAttribute(attr)!==val)el.setAttribute(attr,val);};
 function brand(){
  const b=root.classList.contains('pl1848-pappa')?pappa:peetri;
  if(document.title!==b.title)document.title=b.title;
  set(fav,'href',b.fav);set(apple,'href',b.apple);set(man,'href',b.man);set(theme,'content',b.theme);
 }
 new MutationObserver(brand).observe(root,{attributes:true,attributeFilter:['class']});
 brand();
})();
