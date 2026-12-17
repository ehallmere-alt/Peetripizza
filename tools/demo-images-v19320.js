// Peetri Pizza v19.32 — draws the example pictures of Frantsiis «Lisa näidised» (app/peetripizza/assets/demo-v19320/*.jpg).
// Own flat drawings, no photos, no logos. Run: NODE_PATH=$(npm root -g) node tools/demo-images-v19320.js app/peetripizza/assets/demo-v19320
// v19.36: margherita.jpg, pepperoni-pitsa.jpg and kana-pesto.jpg are no longer drawn here: they are the brand's own photos from peetripizza.ee (owner 17.12 «фото пицц щас возьми с сайта»).
const {chromium}=require('playwright');const fs=require('fs');
const OUT=process.argv[2];
let seed=7;const rnd=()=>{seed=(seed*16807)%2147483647;return (seed-1)/2147483646};
const W=1200,H=800;
function bg(c1,c2){return `<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${c1}"/><stop offset="1" stop-color="${c2}"/></linearGradient>
<radialGradient id="crust" cx=".5" cy=".5" r=".5"><stop offset=".86" stop-color="#f0c27a"/><stop offset=".95" stop-color="#d9964a"/><stop offset="1" stop-color="#b8752f"/></radialGradient>
<radialGradient id="sauce" cx=".45" cy=".4" r=".6"><stop offset="0" stop-color="#d9452a"/><stop offset="1" stop-color="#b2301a"/></radialGradient>
<radialGradient id="shadow" cx=".5" cy=".5" r=".5"><stop offset=".7" stop-color="#000" stop-opacity=".35"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>
<filter id="soft"><feGaussianBlur stdDeviation="1.2"/></filter></defs><rect width="${W}" height="${H}" fill="url(#bg)"/>`}
function board(){ // wooden board
 let s=bg('#000','#000')+`<rect width="${W}" height="${H}" fill="#3a2a1f"/>`;for(let i=0;i<14;i++){s+=`<rect y="${i*60}" width="${W}" height="58" fill="${i%2?'#46331f':'#4d3824'}"/>`;}
 for(let i=0;i<60;i++){const y=rnd()*H;s+=`<path d="M0 ${y} Q ${W/2} ${y+(rnd()-.5)*20} ${W} ${y}" stroke="#2e2118" stroke-opacity=".25" fill="none"/>`}return s}
function pizza(cx,cy,r,kind){
 let s=`<circle cx="${cx+10}" cy="${cy+16}" r="${r+18}" fill="url(#shadow)"/><circle cx="${cx}" cy="${cy}" r="${r}" fill="url(#crust)"/>`;
 // char spots on crust
 for(let i=0;i<40;i++){const a=rnd()*6.283,rr=r*(.9+rnd()*.08);s+=`<circle cx="${cx+Math.cos(a)*rr}" cy="${cy+Math.sin(a)*rr}" r="${2+rnd()*5}" fill="#8a5222" opacity="${.3+rnd()*.4}"/>`}
 const ir=r*.84;
 s+=kind==='pesto'?`<circle cx="${cx}" cy="${cy}" r="${ir}" fill="#6f8f2e"/>`:`<circle cx="${cx}" cy="${cy}" r="${ir}" fill="url(#sauce)"/>`;
 // cheese
 for(let i=0;i<70;i++){const a=rnd()*6.283,d=Math.sqrt(rnd())*ir*.92;const x=cx+Math.cos(a)*d,y=cy+Math.sin(a)*d;const rx=ir*(.09+rnd()*.1),ry=rx*(.6+rnd()*.5);
  s+=`<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" transform="rotate(${rnd()*180} ${x} ${y})" fill="${rnd()<.5?'#fff3d1':'#ffe9b0'}" opacity=".93"/>`}
 for(let i=0;i<25;i++){const a=rnd()*6.283,d=Math.sqrt(rnd())*ir*.9;s+=`<circle cx="${cx+Math.cos(a)*d}" cy="${cy+Math.sin(a)*d}" r="${3+rnd()*6}" fill="#e0a54a" opacity=".55"/>`}
 const place=(n,fn)=>{for(let i=0;i<n;i++){const a=rnd()*6.283,d=Math.sqrt(rnd())*ir*.8;fn(cx+Math.cos(a)*d,cy+Math.sin(a)*d)}};
 if(kind==='pepperoni'){place(18,(x,y)=>{const pr=ir*.13;s+=`<circle cx="${x}" cy="${y}" r="${pr}" fill="#a32a19"/><circle cx="${x}" cy="${y}" r="${pr*.8}" fill="#bd3a22"/>`;for(let k=0;k<5;k++)s+=`<circle cx="${x+(rnd()-.5)*pr*1.2}" cy="${y+(rnd()-.5)*pr*1.2}" r="${2+rnd()*2}" fill="#f2c48f" opacity=".8"/>`})}
 if(kind==='margherita'){place(7,(x,y)=>{const a=rnd()*180;s+=`<g transform="rotate(${a} ${x} ${y})"><ellipse cx="${x}" cy="${y}" rx="${ir*.12}" ry="${ir*.055}" fill="#2f7d32"/><path d="M${x-ir*.11} ${y} L${x+ir*.11} ${y}" stroke="#5fae4f" stroke-width="2"/></g>`});
  place(5,(x,y)=>{s+=`<circle cx="${x}" cy="${y}" r="${ir*.1}" fill="#fffaf0"/>`})}
 if(kind==='pesto'){place(14,(x,y)=>{const w=ir*.12,h=ir*.08;s+=`<rect x="${x-w/2}" y="${y-h/2}" width="${w}" height="${h}" rx="8" transform="rotate(${rnd()*180} ${x} ${y})" fill="#e6c08e" stroke="#c99a5e" stroke-width="2"/>`});
  place(9,(x,y)=>{const tr=ir*.07;s+=`<circle cx="${x}" cy="${y}" r="${tr}" fill="#d63a2a"/><circle cx="${x}" cy="${y}" r="${tr*.65}" fill="#f07a5e"/><circle cx="${x}" cy="${y}" r="${tr*.15}" fill="#fbd3a0"/>`});
  place(12,(x,y)=>{s+=`<circle cx="${x}" cy="${y}" r="${4+rnd()*4}" fill="#3e6b1d" opacity=".9"/>`})}
 return s}
function label(t,sub){return `<rect x="40" y="${H-120}" width="${Math.max(360,t.length*26+60)}" height="80" rx="18" fill="#ffffff" fill-opacity=".92"/><text x="70" y="${H-70}" font-family="Inter,system-ui,sans-serif" font-size="40" font-weight="800" fill="#1f3a2a">${t}</text>`}
const imgs={
 'margherita':()=>board()+pizza(600,400,330,'margherita'),
 'pepperoni-pitsa':()=>board()+pizza(600,400,330,'pepperoni'),
 'kana-pesto':()=>board()+pizza(600,400,330,'pesto'),
 'tainas':()=>bg('#f6efe3','#eadbc3')+`<circle cx="360" cy="430" r="190" fill="url(#shadow)"/><ellipse cx="350" cy="400" rx="200" ry="170" fill="#f7e6c4"/><ellipse cx="320" cy="350" rx="110" ry="60" fill="#fff6e2" opacity=".8"/>
  <circle cx="840" cy="400" r="260" fill="none" stroke="#2f8a57" stroke-width="6" stroke-dasharray="18 14"/><circle cx="840" cy="400" r="200" fill="none" stroke="#2f8a57" stroke-width="4" stroke-dasharray="10 12" opacity=".6"/>
  <text x="840" y="392" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="64" font-weight="800" fill="#2f8a57">40 cm</text><text x="840" y="452" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="38" font-weight="700" fill="#6b8a76">30 cm</text>`
  +[0,1,2,3,4,5,6,7,8].map(i=>`<circle cx="${150+i*50}" cy="${650+(i%2)*14}" r="5" fill="#e8d8b8"/>`).join(''),
 'hugieen':()=>bg('#e8f4ee','#d5eadf')+`<rect x="160" y="200" width="380" height="420" rx="40" fill="#ffffff"/><rect x="230" y="120" width="240" height="120" rx="30" fill="#2f8a57"/><rect x="320" y="60" width="60" height="90" rx="14" fill="#2f8a57"/>
  ${[0,1,2,3,4,5].map(i=>`<circle cx="${250+i*40}" cy="${330+(i%3)*60}" r="${26+(i%2)*10}" fill="#bfe3cf" opacity=".9"/>`).join('')}
  <rect x="760" y="120" width="90" height="480" rx="45" fill="#ffffff" stroke="#2f8a57" stroke-width="8"/><rect x="790" y="320" width="30" height="250" rx="15" fill="#3a7bd5"/><circle cx="805" cy="600" r="70" fill="#3a7bd5"/>
  ${[0,1,2,3,4,5,6].map(i=>`<path d="M860 ${170+i*55} h40" stroke="#2f8a57" stroke-width="6"/>`).join('')}<text x="900" y="380" font-family="Inter,system-ui,sans-serif" font-size="46" font-weight="800" fill="#1f3a2a">+2…+6 °C</text>`,
 'tahvel':()=>bg('#eef2ef','#dde6e0')+`<rect x="150" y="110" width="900" height="580" rx="44" fill="#1d2a22"/><rect x="185" y="145" width="830" height="510" rx="18" fill="#f6f8f6"/>
  <rect x="185" y="145" width="830" height="56" rx="18" fill="#2f8a57"/><text x="215" y="183" font-family="Inter,system-ui,sans-serif" font-size="26" font-weight="800" fill="#fff">Ooteaeg 20 min</text>
  ${[0,1,2].map(i=>`<rect x="215" y="${225+i*140}" width="370" height="120" rx="14" fill="#fff" stroke="#e1e8e3" stroke-width="3"/><rect x="235" y="${245+i*140}" width="${180-i*30}" height="22" rx="8" fill="#1f3a2a"/><rect x="235" y="${280+i*140}" width="260" height="14" rx="7" fill="#cfd9d3"/><rect x="455" y="${300+i*140}" width="110" height="30" rx="10" fill="#2f8a57"/>`).join('')}
  ${[0,1].map(i=>`<rect x="615" y="${225+i*140}" width="370" height="120" rx="14" fill="#fff" stroke="#e1e8e3" stroke-width="3"/><rect x="635" y="${245+i*140}" width="${200-i*40}" height="22" rx="8" fill="#1f3a2a"/><rect x="635" y="${280+i*140}" width="240" height="14" rx="7" fill="#cfd9d3"/><rect x="855" y="${300+i*140}" width="110" height="30" rx="10" fill="#e8a23b"/>`).join('')}`,
 'ahi':()=>bg('#f3ece4','#e3d3c2')+`<path d="M200 640 L200 330 Q600 80 1000 330 L1000 640 Z" fill="#b5654a"/>${[0,1,2,3,4,5,6,7].map(i=>`<path d="M${230+i*100} 360 v270" stroke="#9c5038" stroke-width="4" opacity=".5"/>`).join('')}
  <path d="M420 640 L420 470 Q600 360 780 470 L780 640 Z" fill="#2b1a12"/><path d="M520 640 Q560 520 600 600 Q630 480 680 640 Z" fill="#f2a33a"/><path d="M560 640 Q590 570 610 615 Q635 560 650 640 Z" fill="#ffd36a"/>
  <rect x="170" y="630" width="860" height="40" rx="12" fill="#7c4a35"/><rect x="560" y="70" width="80" height="140" fill="#9c5038"/>`,
 'pakkimine':()=>bg('#f4efe6','#e6dccb')+`<path d="M250 330 L600 210 L950 330 L600 450 Z" fill="#d9b98a"/><path d="M250 330 L250 470 L600 590 L600 450 Z" fill="#c49f6c"/><path d="M950 330 L950 470 L600 590 L600 450 Z" fill="#b38d5c"/>
  <path d="M430 330 L600 272 L770 330 L600 388 Z" fill="none" stroke="#2f8a57" stroke-width="8"/><text x="600" y="342" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="40" font-weight="800" fill="#2f8a57" transform="skewX(-10) translate(60 0)">PITSA</text>
  <rect x="820" y="540" width="250" height="130" rx="18" fill="#fff"/><text x="845" y="600" font-family="Inter,system-ui,sans-serif" font-size="30" font-weight="800" fill="#1f3a2a">#1042</text><rect x="845" y="620" width="190" height="14" rx="7" fill="#cfd9d3"/>`,
 'klient':()=>bg('#eef4f8','#dce7ef')+`<rect x="160" y="170" width="520" height="260" rx="40" fill="#fff"/><path d="M260 430 l-30 90 l110 -90 Z" fill="#fff"/>
  ${[0,1,2,3,4].map(i=>`<path transform="translate(${215+i*92} 255) scale(1.6)" d="M24 2 l6.5 13.5 14.5 2 -10.5 10 2.5 14.5 -13-7 -13 7 2.5-14.5 -10.5-10 14.5-2z" fill="${i<4?'#f2b81d':'#e1e6ea'}"/>`).join('')}
  <rect x="560" y="430" width="500" height="200" rx="40" fill="#2f8a57"/><path d="M960 630 l30 80 l-100 -80 Z" fill="#2f8a57"/><rect x="610" y="490" width="380" height="22" rx="11" fill="#bfe3cf"/><rect x="610" y="540" width="280" height="22" rx="11" fill="#bfe3cf"/>`,
 'liha':()=>board()+`<rect x="180" y="200" width="840" height="420" rx="40" fill="#e9dcc8"/>`+(()=>{let s='';for(let i=0;i<21;i++){const x=260+(i%7)*105+(Math.floor(i/7)%2)*40,y=270+Math.floor(i/7)*110;s+=`<circle cx="${x}" cy="${y}" r="50" fill="#a32a19"/><circle cx="${x}" cy="${y}" r="42" fill="#bd3a22"/>`;for(let k=0;k<6;k++)s+=`<circle cx="${x+(rnd()-.5)*60}" cy="${y+(rnd()-.5)*60}" r="${3+rnd()*3}" fill="#f2c48f" opacity=".85"/>`}return s})(),
 'joogid':()=>bg('#e9f2fb','#d3e3f3')+[0,1,2,3,4].map(i=>{const x=230+i*180,c=['#1f5fbf','#2f8a57','#d9452a','#1f5fbf','#e8a23b'][i];return `<rect x="${x}" y="260" width="110" height="380" rx="34" fill="${c}" opacity=".88"/><rect x="${x+30}" y="170" width="50" height="110" rx="12" fill="${c}"/><rect x="${x+24}" y="150" width="62" height="34" rx="8" fill="#1d2a22"/><rect x="${x}" y="380" width="110" height="110" fill="#fff" opacity=".85"/><text x="${x+55}" y="448" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="30" font-weight="800" fill="#1d2a22">0,5 l</text>`}).join('')+`<rect x="120" y="640" width="960" height="30" rx="10" fill="#b8cde2"/>`,
 'jaatis':()=>bg('#fdf0f3','#f6dde4')+[0,1,2].map(i=>{const x=330+i*270;const c=[['#f7d6e0','#e98fa9'],['#fff4d6','#f0d27a'],['#d9c3a5','#8a5a3a']][i];return `<path d="M${x-80} 400 L${x} 680 L${x+80} 400 Z" fill="#e0a65a"/>${[0,1,2,3].map(k=>`<path d="M${x-70+k*35} 410 L${x-20+k*25} 620" stroke="#c2853f" stroke-width="5"/>`).join('')}<circle cx="${x}" cy="340" r="105" fill="${c[0]}"/><path d="M${x-100} 360 Q${x-60} 420 ${x-20} 375 Q${x+20} 430 ${x+60} 378 Q${x+95} 410 ${x+102} 360" fill="${c[0]}"/><circle cx="${x-35}" cy="300" r="22" fill="#fff" opacity=".45"/><circle cx="${x+30}" cy="${240}" r="16" fill="${c[1]}"/>`}).join(''),
};
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:W,height:H}});
for(const [k,f] of Object.entries(imgs)){seed=11+k.length*7;const svg=`<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">${f()}</svg>`;
 await p.setContent(`<html><body style="margin:0">${svg}</body></html>`);await p.screenshot({path:OUT+'/'+k+'.jpg',type:'jpeg',quality:78});}
await b.close()})();
