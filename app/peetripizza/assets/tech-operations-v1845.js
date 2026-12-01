/* Peetri Pizza v18.45 — read-only technical operations panel. */
(function(){
 'use strict';
 const page=document.getElementById('settingsPage');
 if(!page||page.querySelector('#pp1845-operations'))return;
 const section=document.createElement('section');
 section.id='pp1845-operations';
 section.className='pp169-health-settings';
 const title=document.createElement('h3');title.textContent='Toimingute kontroll';
 const intro=document.createElement('p');intro.textContent='Näitab tarnijale saatmise ja boonuste operatsioone kõigis selle pizzeria tahvelarvutites. Kliendiandmeid ega tšekkide numbreid ei kuvata.';
 const actions=document.createElement('div');actions.className='pp169-actions';
 const button=document.createElement('button');button.type='button';button.className='secondary';button.textContent='Kontrolli toiminguid';
 const status=document.createElement('p');status.id='pp1845-operations-status';status.setAttribute('role','status');status.setAttribute('aria-live','polite');status.textContent='Kontrollimata.';
 const list=document.createElement('div');list.id='pp1845-operations-list';
 actions.append(button);section.append(title,intro,actions,status,list);
 const anchor=page.querySelector('.pp169-health-settings');
 if(anchor&&anchor.parentNode)anchor.parentNode.insertBefore(section,anchor.nextSibling);else page.append(section);
 const addLine=(parent,text)=>{const p=document.createElement('p');p.textContent=text;parent.append(p);};
 function render(data){
   list.replaceChildren();
   const d=data.dough||{},b=data.bonus||{};
   addLine(list,'Tainas: '+(d.enabled?'saatmine sees':'saatmine väljas')+' · pooleli '+(d.sending||0)+' · kontrolli vajab '+(d.unknown||0));
   addLine(list,'Boonused: '+(b.enabled?'muutmine sees':'muutmine väljas')+' · ootel '+(b.pending||0)+' · kontrolli vajab '+(b.unknown||0));
   for(const item of [...(d.items||[]),...(b.items||[])]){
     addLine(list,(item.state==='sending'?'Tainas ': 'Boonus ')+(item.order||item.operation||'')+' · '+item.state+' · '+(item.at||'aeg teadmata'));
   }
   status.textContent=data.needs_manual_review>0
     ?'Vajab käsitsi kontrolli: '+data.needs_manual_review+'. Ära saada uuesti ega lähtesta toiminguid enne ametliku süsteemi kontrollimist.'
     :'Kontrollitud: lahendamata saatmisi ega boonustoiminguid ei leitud.';
 }
 async function load(){
   button.disabled=true;status.textContent='Kontrollin…';
   try{
     const response=await fetch('api/tech-operations-v1845.php',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
     const data=await response.json();
     if(!response.ok||!data.ok)throw new Error(data.error||('HTTP '+response.status));
     render(data);
   }catch(error){status.textContent='Kontroll ebaõnnestus. Proovi uuesti.';}
   finally{button.disabled=false;}
 }
 button.addEventListener('click',load);
})();
