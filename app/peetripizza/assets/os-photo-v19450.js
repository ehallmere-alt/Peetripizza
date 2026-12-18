/* Peetri Pizza v19.45 — Robinsoni OS «Pildista» (replaces os-photo-v19360.js on the page, that file stays).
   Lessons and offers: as before, the picture is made smaller (max 1400 px JPEG) and the small form is sent at once.
   Pizza photos (rc-photo, mn-snap): cut to a square from the middle (max 1200 px) and the light is evened out a little,
   so every pizza in «Menüü» looks the same. Without JS the form has its own «Salvesta foto» button and the server keeps the picture. */
(function(){
 'use strict';
 // gentle auto levels: the darkest and brightest 1% become ~6 and ~249, at most 1.35× stronger, then mixed 70/30 with the original
 function level(g,w,h){
  var d;try{d=g.getImageData(0,0,w,h);}catch(e){return;}
  var p=d.data,hist=new Uint32Array(256),i,y;
  for(i=0;i<p.length;i+=16){y=(p[i]*299+p[i+1]*587+p[i+2]*114)/1000|0;hist[y]++;}
  var tot=0;for(i=0;i<256;i++)tot+=hist[i];if(!tot)return;
  var lo=0,hi=255,acc=0;
  for(i=0;i<256;i++){acc+=hist[i];if(acc>tot*0.01){lo=i;break;}}
  acc=0;for(i=255;i>=0;i--){acc+=hist[i];if(acc>tot*0.01){hi=i;break;}}
  if(hi-lo<40)return;
  var k=Math.min(1.35,243/(hi-lo));if(k<=1.02&&lo<14&&hi>240)return;
  var lut=new Uint8ClampedArray(256);
  for(i=0;i<256;i++)lut[i]=Math.round(0.3*i+0.7*((i-lo)*k+6));
  for(i=0;i<p.length;i+=4){p[i]=lut[p[i]];p[i+1]=lut[p[i+1]];p[i+2]=lut[p[i+2]];}
  g.putImageData(d,0,0);
 }
 document.addEventListener('change',function(ev){
  var inp=ev.target;if(!(inp instanceof HTMLInputElement)||!inp.hasAttribute('data-pp19360-snap'))return;
  var form=inp.form;var f=inp.files&&inp.files[0];if(!form||!f)return;
  var act=form.querySelector('input[name="action"]');var pizza=!!act&&(act.value==='rc-photo'||act.value==='mn-snap');
  var lab=inp.closest('label');if(lab){lab.classList.add('busy360');var s=lab.querySelector('span');if(s)s.textContent='Salvestan…';}
  var send=function(){try{form.submit();}catch(e){}};
  if(!/^image\//.test(f.type)||typeof DataTransfer!=='function'){send();return;}
  var img=new Image();var rd=new FileReader(); // data: URL — the page CSP allows data: images, not blob:
  img.onerror=send;
  img.onload=function(){
   var W=img.naturalWidth,H=img.naturalHeight,c=document.createElement('canvas'),g,sx=0,sy=0,sw=W,sh=H;
   if(pizza){var sq=Math.min(W,H);sx=Math.round((W-sq)/2);sy=Math.round((H-sq)/2);sw=sh=sq;c.width=c.height=Math.min(sq,1200);}
   else{var k=Math.min(1,1400/Math.max(W,H));if(k>=1&&f.size<1500000){send();return;}c.width=Math.round(W*k);c.height=Math.round(H*k);}
   g=c.getContext('2d');if(!g){send();return;}
   g.fillStyle='#fff';g.fillRect(0,0,c.width,c.height);g.drawImage(img,sx,sy,sw,sh,0,0,c.width,c.height);
   if(pizza)level(g,c.width,c.height);
   c.toBlob(function(b){if(b){try{var dt=new DataTransfer();dt.items.add(new File([b],'foto.jpg',{type:'image/jpeg'}));inp.files=dt.files;}catch(e){}}send();},'image/jpeg',0.86);
  };
  rd.onload=function(){img.src=String(rd.result);};rd.onerror=send;
  rd.readAsDataURL(f);
 });
})();
