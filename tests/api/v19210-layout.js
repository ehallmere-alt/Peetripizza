// 19.21: used by tests/api/v19210.py. Opens every Robinsoni OS tab on 5 screen sizes and prints one line per problem:
// "<size> <tab> OVERLAP|OFFSCREEN|PAGE WIDER …". Text in a block that scrolls sideways on purpose is fine.
// 20.1: .jump201 («Teine pitseeria») is a list that opens over the page on purpose, so it stays closed here.
const {chromium,devices}=require('playwright');
const BASE='http://127.0.0.1:8097/peetripizza/os/';
const views='punktid,punktid&c=7,aruanne,aruanne&p=30,tooted,tainas,kohad,pitseeriad,kuu,brand,veel,koht&id=47,video'.split(',');
const sizes={phone:devices['iPhone 13'],phoneS:devices['Galaxy S8'],tablet:devices['iPad Mini'],tabletL:devices['iPad Mini landscape'],desktop:{viewport:{width:1440,height:900}}};
(async()=>{const b=await chromium.launch();let total=0;
await Promise.all(Object.keys(sizes).map(async sz=>{const ctx=await b.newContext({...sizes[sz],deviceScaleFactor:1});const p=await ctx.newPage();
 await p.goto(BASE);await p.fill('input[name=password]','omanik-test-123');await Promise.all([p.waitForNavigation(),p.press('input[name=password]','Enter')]);await p.waitForLoadState('networkidle');
 if(await p.$('body.locked')){console.log('LOGIN FAILED');process.exit(2);}
 for(const v of views){await p.goto(BASE+'?v='+v,{waitUntil:'networkidle'});await p.waitForTimeout(2600);
  await p.evaluate(()=>document.querySelectorAll('details:not(.confirm):not(.jump201):not(.d30)').forEach(d=>d.open=true));await p.waitForTimeout(300);
  const r=await p.evaluate(()=>{
   const vis=el=>{for(let d=el.closest('details:not([open])');d;d=d.parentElement&&d.parentElement.closest('details:not([open])')){const sm=d.querySelector(':scope>summary');if(!sm||!sm.contains(el))return false;}
    for(let e=el;e&&e!==document.body;e=e.parentElement){const s=getComputedStyle(e);if(s.display==='none'||s.visibility==='hidden'||s.opacity==='0')return false;}return true;};
   const items=[];const tw=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);let n;
   while(n=tw.nextNode()){if(!n.textContent.trim())continue;const el=n.parentElement;if(!el||!vis(el)||el.closest('svg,script,style,.sr,noscript'))continue;
    let fx=false,clip=null;for(let e=el;e&&e!==document.body;e=e.parentElement){const s=getComputedStyle(e);if(s.position==='fixed'){fx=true;break;}if(!clip&&s.overflowX==='hidden'&&s.textOverflow==='ellipsis')clip=e.getBoundingClientRect();}if(fx)continue;
    const rg=document.createRange();rg.selectNodeContents(n);
    for(const q of rg.getClientRects()){let l=q.left,r=q.right;if(clip){l=Math.max(l,clip.left);r=Math.min(r,clip.right);}if(r-l<2||q.height<2)continue;items.push({el,t:n.textContent.trim().slice(0,30),x:l+scrollX,y:q.top+scrollY,w:r-l,h:q.height});}}
   const bad=[];
   for(let i=0;i<items.length;i++)for(let j=i+1;j<items.length;j++){const a=items[i],c=items[j];if(a.el===c.el)continue;
    const ix=Math.min(a.x+a.w,c.x+c.w)-Math.max(a.x,c.x),iy=Math.min(a.y+a.h,c.y+c.h)-Math.max(a.y,c.y);
    if(ix>3&&iy>Math.min(a.h,c.h)*0.35)bad.push('OVERLAP "'+a.t+'" × "'+c.t+'"');}
   const W=document.documentElement.clientWidth;
   for(const a of items){if(a.x+a.w>W+1||a.x<-1){let sc=false;for(let e=a.el;e;e=e.parentElement){const s=getComputedStyle(e);if(/auto|scroll/.test(s.overflowX)&&e.scrollWidth>e.clientWidth){sc=true;break;}}if(!sc)bad.push('OFFSCREEN "'+a.t+'"');}}
   if(innerWidth>W+1)bad.push('PAGE WIDER '+innerWidth+'>'+W);
   return [...new Set(bad)];});
  total+=r.length;r.forEach(x=>console.log(sz+' '+v+' '+x));}
 await ctx.close();}));
await b.close();console.log('TOTAL',total);})();
