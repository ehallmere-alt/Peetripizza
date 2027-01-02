/* Peetri Pizza v21.0.92 (301): the button «Vaata oma laual» of m.php. iPhone: Quick Look, Android: Scene Viewer, both open the file of laud.php
   themselves. A phone that can not do it keeps the picture with both sizes. Nothing is sent, the camera is never opened by this page. */
(()=>{'use strict';
const b=document.getElementById('laud92');if(!b||document.body.dataset.vana)return;
const a=document.createElement('a'),ios=!!(a.relList&&a.relList.supports&&a.relList.supports('ar')),android=/Android/i.test(navigator.userAgent)&&location.protocol==='https:';
if(!ios&&!android||location.hash==='#ei')return; // #ei: Android came back, it has no Scene Viewer
addEventListener('hashchange',()=>{if(location.hash==='#ei'){b.hidden=true;document.getElementById('abi92').hidden=true;document.getElementById('ei92').hidden=false;}});
b.hidden=false;document.getElementById('abi92').hidden=false;document.getElementById('ei92').hidden=true;
b.addEventListener('click',()=>{
  if(ios){ // Quick Look wants a link with a picture inside; the size can not be changed with the fingers, it is the real one
    const l=document.createElement('a');l.rel='ar';l.href=new URL(b.dataset.i,location.href).href+'#allowsContentScaling=0';l.append(document.createElement('img'));l.click();return;
  }
  const f=new URL(b.dataset.a,location.href).href;
  location.href='intent://arvr.google.com/scene-viewer/1.0?file='+encodeURIComponent(f)+'&mode=ar_preferred&resizable=false&title='+encodeURIComponent(b.dataset.n)
    +'#Intent;scheme=https;package=com.google.android.googlequicksearchbox;action=android.intent.action.VIEW;S.browser_fallback_url='+encodeURIComponent(location.href.split('#')[0]+'#ei')+';end;';
});
})();
