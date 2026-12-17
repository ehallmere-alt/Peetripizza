/* Peetri Pizza v19.36 — Robinsoni OS «Pildista»: the camera picture is made smaller (max 1400 px JPEG, like os-recipes-v19250)
   and the small form is sent at once. Without JS the form has its own «Salvesta foto» button. */
(function(){
 'use strict';
 document.addEventListener('change',function(ev){
  var inp=ev.target;if(!(inp instanceof HTMLInputElement)||!inp.hasAttribute('data-pp19360-snap'))return;
  var form=inp.form;var f=inp.files&&inp.files[0];if(!form||!f)return;
  var lab=inp.closest('label');if(lab){lab.classList.add('busy360');var s=lab.querySelector('span');if(s)s.textContent='Salvestan…';}
  var send=function(){try{form.submit();}catch(e){}};
  if(!/^image\//.test(f.type)||typeof DataTransfer!=='function'){send();return;}
  var img=new Image();var rd=new FileReader(); // data: URL — the page CSP allows data: images, not blob:
  img.onerror=send;
  img.onload=function(){
   var k=Math.min(1,1400/Math.max(img.naturalWidth,img.naturalHeight));if(k>=1&&f.size<1500000){send();return;}
   var c=document.createElement('canvas');c.width=Math.round(img.naturalWidth*k);c.height=Math.round(img.naturalHeight*k);
   var g=c.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.drawImage(img,0,0,c.width,c.height);
   c.toBlob(function(b){if(b){try{var dt=new DataTransfer();dt.items.add(new File([b],'foto.jpg',{type:'image/jpeg'}));inp.files=dt.files;}catch(e){}}send();},'image/jpeg',0.85);
  };
  rd.onload=function(){img.src=String(rd.result);};rd.onerror=send;
  rd.readAsDataURL(f);
 });
})();
