/* Peetri Pizza v18.34 — Köögi juhend: print button; "Tagasi" goes back where the sheet was opened from. */
document.addEventListener('DOMContentLoaded',()=>{
 const p=document.getElementById('pp1834-print');if(p)p.addEventListener('click',()=>{try{window.print()}catch(_){}});
 const b=document.getElementById('pp1834-back');
 if(b&&document.referrer){try{const r=new URL(document.referrer);if(r.origin===location.origin){b.addEventListener('click',e=>{e.preventDefault();history.back();});}}catch(_){}}
});
