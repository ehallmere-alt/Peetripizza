/* Peetri Pizza v19.25 — Robinsoni OS «Retseptid»: a phone photo is made smaller (max 1400 px JPEG) before upload,
   so a 5 MB camera picture fits the server upload limit. The server re-encodes it again. Without JS the original is sent. */
(function(){
 'use strict';
 document.addEventListener('change',function(ev){
  var inp=ev.target;if(!(inp instanceof HTMLInputElement)||!inp.hasAttribute('data-rc251-photo'))return;
  var f=inp.files&&inp.files[0];if(!f||!/^image\//.test(f.type)||typeof DataTransfer!=='function')return;
  var img=new Image();var rd=new FileReader(); // data: URL — the page CSP allows data: images, not blob:
  img.onload=function(){
   var k=Math.min(1,1400/Math.max(img.naturalWidth,img.naturalHeight));if(k>=1&&f.size<1500000)return;
   var c=document.createElement('canvas');c.width=Math.round(img.naturalWidth*k);c.height=Math.round(img.naturalHeight*k);
   var g=c.getContext('2d');g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.drawImage(img,0,0,c.width,c.height);
   c.toBlob(function(b){if(!b)return;try{var dt=new DataTransfer();dt.items.add(new File([b],'foto.jpg',{type:'image/jpeg'}));inp.files=dt.files;}catch(e){}},'image/jpeg',0.85);
  };
  rd.onload=function(){img.src=String(rd.result);};
  rd.readAsDataURL(f);
 });
})();
