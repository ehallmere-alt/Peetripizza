/* Peetri Pizza v18.46.1 — owner: «Вместо демо сделай offline».
 * Display only: the visible word DEMO becomes OFFLINE. Internal values (data-mode="demo",
 * source 'DEMO', localStorage keys) stay as they are, so nothing else changes.
 * Writes only when the text is still the old one, so it cannot loop with other scripts. */
(()=>{
 const MAP={'DEMO':'OFFLINE','Demorežiim':'Offline-režiim','● DEMOANDMED':'● OFFLINE','Demorežiim aktiivne':'Offline-režiim','DEMO (näidisandmed)':'OFFLINE','Demokeskkond — ei muuda päris tellimusi':'Offline — ei muuda päris tellimusi'};
 const SEL='#modePill,#pp74-settings-mode,#pp145-stats-source,#pp1722-live-t,#pp160-live-chip span,[data-mode="demo"],#connectionText,#dataSourceLabel,#bottomMessage,.drawer-bottom small,.pp1846-mode';
 const fix=()=>{for(const n of document.querySelectorAll(SEL)){
   if(n.children.length&&!n.matches('[data-mode="demo"]'))continue;
   const t=n.textContent.trim();const v=MAP[t];
   if(v){if(n.matches('[data-mode="demo"]')&&n.children.length){for(const c of n.childNodes)if(c.nodeType===3&&c.nodeValue.trim()==='DEMO')c.nodeValue='OFFLINE';}else n.textContent=v;}
   if(n.title&&/DEMO/.test(n.title))n.title=n.title.replace(/DEMO \(näidisandmed\)|DEMO/g,'OFFLINE');}
  for(const d of document.querySelectorAll('[title*="DEMO"]'))d.title=d.title.replace(/DEMO \(näidisandmed\)|DEMO/g,'OFFLINE');};
 const go=()=>{fix();setInterval(fix,1000);};
 document.readyState==='loading'?document.addEventListener('DOMContentLoaded',go):go();
})();
