/* v20.2 Robinsoni OS login: «Näita» / «Peida» for the typed password. Without JS the button stays hidden. */
(function(){'use strict';
 var i=document.getElementById('opw'),b=document.getElementById('opw-show');if(!i||!b)return;
 b.hidden=false;
 b.addEventListener('click',function(){var s=i.type==='password';i.type=s?'text':'password';b.textContent=s?'Peida':'Näita';b.setAttribute('aria-pressed',s?'true':'false');i.focus();});
 if(i.form)i.form.addEventListener('submit',function(){i.type='password';}); // the browser offers to save a password only from a password field
})();
